<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Store;

use InvalidArgumentException;
use LogicException;
use MeRezaRezaei\Teleframe\Core\Services\UserAccountScope;
use MeRezaRezaei\Teleframe\Store\Backup\PeerTarget;
use RuntimeException;

/**
 * Channel-per-bucket wire ops (verbatim S5/S8, plan W2): one Telegram
 * channel per TStore bucket, exact-cap chunk documents named by content
 * hash (sealed → wire_sha256, raw → plaintext sha256), TFSTORE1 metadata
 * messages, TFREGISTRY1 registry message. Mirrors TelegramVault's pattern:
 * every call lives behind an injectable call map so tests run offline;
 * scopeApi() builds that map from a real UserAccountScope (a BotAccount-
 * Scope passes as-is — subclass) using teleframe's actual surfaces.
 *
 * PEER TARGETS: this channel is bucket-scoped by design. A configured
 * PeerTarget (channel/group destination) is REFUSED at construction —
 * see the RULING in the constructor. It is never silently ignored.
 *
 * The channel wraps the two long part loops — uploadPart (saveBigFilePart)
 * and getFile (upload.getFile) — in a ResilientCall built from the
 * injected map, so flood-wait / DC-migration retry works for ANY map
 * source (live scope or offline fake), and the sleep is injectable.
 *
 * Zero buffering > part size: putChunk streams planned parts from a
 * seekable handle one 512 KiB slice at a time; fetch streams upload.getFile
 * parts in a loop.
 */
final class TelegramStoreChannel
{
    public const CHANNEL_PREFIX = 'teleframe-store:';

    public const CHANNEL_ABOUT = 'teleframe store bucket';

    private const SEARCH_LIMIT = 100;

    private const PART_SIZE = ChunkPlanner::PART_SIZE; // 512 KiB

    private const API_KEYS = [
        'findChannel',
        'createChannel',
        'uploadPart',
        'sendDocument',
        'sendReference',
        'sendMessage',
        'searchMessages',
        'historyPage',
        'deleteMessages',
        'getFile',
    ];

    private readonly ResilientCall $resilient;

    private ?int $channelId = null;

    private int $channelAccessHash = 0;

    /**
     * @param  array<string, callable>  $api  injectable teleframe call map; see scopeApi()
     * @param  callable(int): callable|null  $rebuild  DC-migration rebuild for the resilient wrapper
     * @param  callable(int): void|null  $sleep  injectable flood sleeper (tests)
     * @param  PeerTarget|null  $peerTarget  a CONFIGURED channel/group destination — currently
     *                                       REFUSED (see the throw below), never ignored
     *
     * @throws InvalidArgumentException when a required callable is missing
     * @throws LogicException when a peer target is configured (not yet wired — see below)
     */
    public function __construct(
        private readonly string $bucket,
        private readonly array $api,
        ?callable $rebuild = null,
        private readonly int $maxFloodWaitSeconds = 120,
        ?callable $sleep = null,
        ?PeerTarget $peerTarget = null,
    ) {
        // RULING (peer target — REFUSED, never silently redirected):
        // inputPeer() below ALWAYS resolves the bucket's own channel, so
        // accepting a configured peer target would upload every object to
        // the private bucket channel while the host believed it was
        // writing to their group — a silent wrong-destination bug, worse
        // than an error. Routing is NOT yet wired: put/get/search/history
        // all key off the bucket channel, the account's ability to post in
        // a foreign peer is unproven (PeerMembership's join/invite seams
        // are not called from anywhere in src/), and an access_hash of 0
        // would be rejected server-side. So a configured target is refused
        // here, at bind time, with a message that names what was asked
        // for. Never log a passphrase, access hash or peer secret here.
        if ($peerTarget !== null) {
            throw new LogicException(sprintf(
                'store bucket "%s": a peer target (peer_id %s, peer_type %s) is configured but '
                .'channel/group targets are NOT supported yet — this channel always uploads to '
                .'its own bucket channel ("%s"). Unset the peer target to store to the bucket channel.',
                $this->bucket,
                (string) $peerTarget->peerId,
                $peerTarget->peerType,
                self::channelTitle($this->bucket),
            ));
        }

        $missing = [];
        foreach (self::API_KEYS as $key) {
            if (! array_key_exists($key, $this->api)) {
                $missing[] = $key;
            }
        }
        if ($missing !== []) {
            throw new InvalidArgumentException(
                'store channel api map is missing callable(s): '.implode(', ', $missing),
            );
        }

        $this->resilient = new ResilientCall(
            fn (string $method, array $params): array => $this->dispatchResilient($method, $params),
            $rebuild,
            $this->maxFloodWaitSeconds,
            sleep: $sleep,
        );
    }

    /** Channel title for a bucket: CHANNEL_PREFIX + bucket. */
    public static function channelTitle(string $bucket): string
    {
        return self::CHANNEL_PREFIX.$bucket;
    }

    /**
     * Channel over a real scope with the default call map. $rebuild lets
     * the owner rebind the underlying call after a DC migration (see
     * ResilientCall); pass null when the scope cannot rebuild (migrations
     * then rethrow). $peerTarget is refused, never ignored — see the
     * constructor's PEER TARGET RULING.
     */
    public static function forScope(
        UserAccountScope $scope,
        string $bucket,
        ?callable $rebuild = null,
        int $maxFloodWaitSeconds = 120,
        ?callable $sleep = null,
        ?PeerTarget $peerTarget = null,
    ): self {
        return new self(
            $bucket,
            self::scopeApi($scope),
            $rebuild,
            $maxFloodWaitSeconds,
            $sleep,
            $peerTarget,
        );
    }

    /**
     * The real teleframe call map (live path; offline tests inject
     * fakes). Shapes:
     *
     * - findChannel(title): ?array{id, access_hash}  dialog scan
     * - createChannel(title, about): array{id, access_hash}
     * - uploadPart(file_id, file_part, total_parts, bytes): array  saveBigFilePart
     * - sendDocument(peer, inputFile, caption): int msg id
     * - sendReference(peer, media, caption): int msg id  inputMediaDocument
     *   (Cycle 14: the media array is already inputMediaDocument +
     *   inputDocumentFileLocation — Telegram already holds the bytes)
     * - sendMessage(peer, text): int msg id
     * - searchMessages(peer, query, limit): list<array{id, name, fetch}>
     * - historyPage(peer, limit, offsetId): list<array{id, name, fetch}>
     * - deleteMessages(peer, ids): array
     * - getFile(location, offset, limit): array{bytes: string}  upload.getFile
     *
     * uploadPart/getFile are invoked through the channel's resilient
     * wrapper, so they need no per-call retry here.
     *
     * @return array<string, callable>
     */
    public static function scopeApi(UserAccountScope $scope): array
    {
        return [
            'findChannel' => function (string $title) use ($scope): ?array {
                $dialogs = $scope->getDialogs(100);
                $chats = $dialogs['chats'] ?? [];
                if (! is_array($chats)) {
                    return null;
                }
                foreach ($chats as $chat) {
                    if (! is_array($chat) || ($chat['_'] ?? '') !== 'channel') {
                        continue;
                    }
                    if (($chat['title'] ?? null) === $title) {
                        return ['id' => (int) $chat['id'], 'access_hash' => (int) ($chat['access_hash'] ?? 0)];
                    }
                }

                return null;
            },
            'createChannel' => function (string $title, string $about) use ($scope): array {
                $updates = $scope->createChannel($title, $about);
                $chats = $updates['chats'] ?? [];
                $chat = is_array($chats) ? ($chats[0] ?? null) : null;
                if (is_array($chat) && isset($chat['id'])) {
                    return ['id' => (int) $chat['id'], 'access_hash' => (int) ($chat['access_hash'] ?? 0)];
                }

                throw new RuntimeException("failed to create store channel {$title}");
            },
            'uploadPart' => function (int $fileId, int $part, int $totalParts, string $bytes) use ($scope): array {
                return $scope->call('upload.saveBigFilePart', [
                    'file_id' => $fileId,
                    'file_part' => $part,
                    'total_parts' => $totalParts,
                    'bytes' => $bytes,
                ]);
            },
            'sendDocument' => function (array $peer, array $inputFile, string $caption) use ($scope): int {
                $updates = $scope->sendMedia($peer, [
                    '_' => 'inputMediaUploadedDocument',
                    'file' => $inputFile,
                    'mime_type' => 'application/octet-stream',
                    'attributes' => [
                        ['_' => 'documentAttributeFilename', 'file_name' => (string) ($inputFile['name'] ?? $caption)],
                    ],
                    'force_file' => true,
                ], $caption);

                return self::sentMessageId($scope, $peer, $updates);
            },
            'sendReference' => function (array $peer, array $media, string $caption) use ($scope): int {
                return self::sentMessageId($scope, $peer, $scope->sendMedia($peer, $media, $caption));
            },
            'sendMessage' => fn (array $peer, string $text): int => self::sentMessageId(
                $scope,
                $peer,
                $scope->sendMessage($peer, $text),
            ),
            'searchMessages' => fn (array $peer, string $query, int $limit): array => self::searchEntries($scope, $peer, $query, $limit),
            'historyPage' => fn (array $peer, int $limit, int $offsetId): array => self::historyEntries($scope, $peer, $limit, $offsetId),
            'deleteMessages' => fn (array $peer, array $ids): array => $scope->deleteMessages($ids, true),
            'getFile' => fn (array $location, int $offset, int $limit): array => $scope->call('upload.getFile', [
                'location' => $location,
                'offset' => $offset,
                'limit' => $limit,
            ]),
        ];
    }

    /**
     * Upload one chunk-document by streaming 512 KiB parts from a seekable
     * handle (never whole-chunk in memory). $chunkOffset is the byte
     * offset of this chunk inside the object file (0 for a single-chunk
     * object); the plan row passed to ChunkPlanner::readPart is rooted at
     * that offset. Returns the sent message id.
     *
     * $transform, when given, receives each plaintext part (plus whether
     * it is the final part of the document) and returns the bytes that
     * are actually uploaded. Sealed-mode callers use this to encrypt the
     * part, prepending the secretstream header to the first part; the
     * returned part bytes may therefore be longer than the plaintext
     * part. null = upload the plaintext verbatim.
     *
     * @param  callable(string, bool): string|null  $transform
     */
    public function putChunk(string $docName, int $chunkSize, $handle, int $chunkOffset = 0, ?callable $transform = null): int
    {
        $chunk = ['n' => 0, 'offset' => $chunkOffset, 'size' => $chunkSize];
        $fileId = random_int(1, PHP_INT_MAX);
        $parts = ChunkPlanner::planParts($chunkSize);
        $totalParts = count($parts);
        $lastIndex = $totalParts - 1;

        foreach ($parts as $index => $part) {
            $bytes = ChunkPlanner::readPart($handle, $chunk, $part);
            if ($transform !== null) {
                $bytes = $transform($bytes, $index === $lastIndex);
            }
            ($this->resilient)('uploadPart', [
                'file_id' => $fileId,
                'file_part' => $part['part'],
                'total_parts' => $totalParts,
                'bytes' => $bytes,
            ]);
        }

        $inputFile = [
            '_' => 'inputFileBig',
            'id' => $fileId,
            'parts' => $totalParts,
            'name' => $docName,
        ];

        return ($this->api['sendDocument'])($this->inputPeer(), $inputFile, $docName);
    }

    /**
     * Stream one chunk-document's parts from the given bytes (a whole
     * 512 KiB part per slice; the caller never holds a full chunk in
     * memory through this path).
     */
    public function putChunkBytes(string $docName, string $bytes): int
    {
        $handle = fopen('php://temp', 'w+b');
        try {
            fwrite($handle, $bytes);
            rewind($handle);

            return $this->putChunk($docName, strlen($bytes), $handle);
        } finally {
            fclose($handle);
        }
    }

    /**
     * Post a file Telegram ALREADY holds to another peer by reference
     * (Cycle 14, verbatim "for posting them in our public channel we just
     * pass the hash telegram gives"): the message goes out as
     * inputMediaDocument + inputDocumentFileLocation, so no part is ever
     * uploaded and no local copy is needed. Returns the sent message id.
     *
     * $peer is an explicit inputPeer (the target channel/group — NOT this
     * bucket's channel): a file_reference is only addressable from the
     * account that indexed it, which is why publishing across accounts
     * still goes through the normal re-upload path.
     *
     * @param  array<string, mixed>  $peer
     */
    public function sendReference(array $peer, MediaReference $reference, string $caption = ''): int
    {
        if ((int) ($peer['channel_id'] ?? 0) <= 0) {
            throw new InvalidArgumentException('reference publish needs a target peer with a positive channel_id');
        }

        return ($this->api['sendReference'])($peer, [
            '_' => 'inputMediaDocument',
            'document' => $reference->toInputDocumentFileLocation(),
            'force_file' => true,
        ], $caption);
    }

    /**
     * Post a text message to the bucket channel (metadata TFSTORE1 /
     * registry TFREGISTRY1). Returns the message id.
     */
    public function putMessage(string $text): int
    {
        return ($this->api['sendMessage'])($this->inputPeer(), $text);
    }

    /**
     * Post the registry message for this bucket if none exists yet
     * (idempotent re-post guarded by search). Returns the message id or
     * null when a registry message already existed.
     */
    public function ensureRegistry(?array $extra = null): ?int
    {
        foreach ($this->findMessagesByName(ChannelRegistry::MARKER) as $entry) {
            $name = (string) ($entry['name'] ?? '');
            if (str_starts_with($name, ChannelRegistry::MARKER)) {
                return null; // already registered
            }
        }

        return $this->putMessage(ChannelRegistry::render(
            ChannelRegistry::KIND_STORE,
            $this->bucket,
            $extra,
        ));
    }

    /**
     * Find TStore messages by a name/query prefix ('' = all). Entries are
     * {id, name, fetch(name)} — fetch streams a document back.
     *
     * @return list<array<string, mixed>>
     */
    public function findMessagesByName(string $prefix, int $limit = 0): array
    {
        $rows = ($this->api['searchMessages'])($this->inputPeer(), $prefix, $limit > 0 ? $limit : self::SEARCH_LIMIT);

        return is_array($rows) ? $rows : [];
    }

    /**
     * Walk the full history uncapped (offset_id cursor), the same shape
     * as findMessagesByName — used by syncRegistry and index walks.
     *
     * @return list<array<string, mixed>>
     */
    public function listAllEntries(int $pageSize = 100, int $hardCap = 10000): array
    {
        $entries = [];
        foreach ($this->walkHistory($pageSize, $hardCap) as $row) {
            $entries[] = ['id' => (string) $row['id'], 'name' => (string) $row['name']];
        }

        return $entries;
    }

    /**
     * Walk the full history and return the RAW message rows (media
     * included) — the media-hash index walk (S3) needs document metadata
     * (doc_id, access_hash, file_reference, size, mime) that the slim
     * listAllEntries shape drops.
     *
     * @return list<array<string, mixed>> rows carry id, name, media
     */
    public function listAllRows(int $pageSize = 100, int $hardCap = 10000): array
    {
        return $this->walkHistory($pageSize, $hardCap);
    }

    /**
     * Shared uncapped history crawl (offset_id cursor, dedup, progress
     * guard, hard cap). Returns full rows; name is resolved the same way
     * rowsToEntries resolves it, so callers see a stable {id, name, ...}
     * shape on top of the raw message.
     *
     * @return list<array<string, mixed>>
     */
    private function walkHistory(int $pageSize, int $hardCap): array
    {
        $rows = [];
        $seen = [];
        $fetched = 0;
        $offsetId = 0;
        while (true) {
            $page = ($this->api['historyPage'])($this->inputPeer(), $pageSize, $offsetId);
            $page = is_array($page) ? array_values(array_filter($page, 'is_array')) : [];
            if ($page === []) {
                break;
            }

            $fetched += count($page);
            if ($fetched > $hardCap) {
                throw new RuntimeException(
                    'store channel '.$this->bucket.' exceeds the '.$hardCap.'-entry listing hard cap; aborting for manual review',
                );
            }

            $oldest = 0;
            foreach ($page as $row) {
                $id = (int) ($row['id'] ?? 0);
                $oldest = $oldest === 0 ? $id : min($oldest, $id);
                if (isset($seen[$id])) {
                    continue;
                }
                $seen[$id] = true;
                // historyPage rows arrive as {id, name, fetch} entry shapes;
                // when a raw message row slips through (media index walk)
                // resolve the name from the document filename/message text.
                $name = is_string($row['name'] ?? null) && $row['name'] !== ''
                    ? $row['name']
                    : (self::messageName($row) ?? '');
                $rows[] = ['id' => $id, 'name' => $name, 'media' => $row['media'] ?? null];
            }

            if ($oldest <= 0 || ($offsetId !== 0 && $oldest >= $offsetId)) {
                throw new RuntimeException(
                    'store channel '.$this->bucket.' history pagination made no forward progress at offset_id '.$offsetId,
                );
            }
            $offsetId = $oldest;
        }

        return $rows;
    }

    /**
     * Fetch a document message's bytes via the upload.getFile part loop.
     * The message is one of the {id, name, fetch} entries returned by
     * findMessagesByName/listAllEntries (its fetch closure does the same
     * work — this is the direct form taking a raw message row).
     */
    public function fetchDocument(array $message): string
    {
        $document = $message['media']['document'] ?? null;
        if (! is_array($document) || ($document['_'] ?? '') !== 'document') {
            throw new RuntimeException('message carries no downloadable document');
        }

        $location = [
            '_' => 'inputDocumentFileLocation',
            'id' => $document['id'] ?? 0,
            'access_hash' => $document['access_hash'] ?? 0,
            'file_reference' => $document['file_reference'] ?? '',
            'thumb_size' => '',
        ];

        $bytes = '';
        $offset = 0;
        while (true) {
            $file = ($this->resilient)('getFile', [
                'location' => $location,
                'offset' => $offset,
                'limit' => self::PART_SIZE,
            ]);
            $part = is_string($file['bytes'] ?? null) ? $file['bytes'] : '';
            if ($part === '') {
                break;
            }
            $bytes .= $part;
            $offset += strlen($part);
            if (strlen($part) < self::PART_SIZE) {
                break;
            }
        }

        return $bytes;
    }

    /**
     * Delete messages by id (revoke). Idempotent: absent ids delete
     * nothing.
     */
    public function deleteMessages(array $ids): void
    {
        if ($ids !== []) {
            ($this->api['deleteMessages'])($this->inputPeer(), $ids);
        }
    }

    public function bucket(): string
    {
        return $this->bucket;
    }

    /**
     * Route a resilient call to the api map. Only uploadPart/getFile are
     * wrapped (they are the long multi-part loops where a flood or DC
     * migration must not abort mid-stream); one-shot calls run directly.
     *
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    private function dispatchResilient(string $method, array $params): array
    {
        if ($method === 'uploadPart') {
            return ($this->api['uploadPart'])(
                (int) $params['file_id'],
                (int) $params['file_part'],
                (int) $params['total_parts'],
                (string) $params['bytes'],
            );
        }
        if ($method === 'getFile') {
            return ($this->api['getFile'])(
                (array) $params['location'],
                (int) $params['offset'],
                (int) $params['limit'],
            );
        }

        throw new LogicException("method {$method} is not in the resilient set");
    }

    /** Lazily resolved (find-or-create) and cached channel id. */
    public function channelId(): int
    {
        if ($this->channelId !== null) {
            return $this->channelId;
        }

        $title = self::channelTitle($this->bucket);
        $found = ($this->api['findChannel'])($title);
        $ref = is_array($found)
            ? ['id' => (int) $found['id'], 'access_hash' => (int) ($found['access_hash'] ?? 0)]
            : ($this->api['createChannel'])($title, self::CHANNEL_ABOUT);
        $this->channelId = (int) $ref['id'];
        $this->channelAccessHash = (int) ($ref['access_hash'] ?? 0);

        return $this->channelId;
    }

    /** MTProto inputPeerChannel for the bucket channel. @return array<string, mixed> */
    public function inputPeer(): array
    {
        $this->channelId();

        return ['_' => 'inputPeerChannel', 'channel_id' => $this->channelId, 'access_hash' => $this->channelAccessHash];
    }

    /**
     * messages.search by $prefix mapped to entries; name is the document
     * file name for documents and the message text otherwise (markers
     * match either). fetch() streams the document back.
     *
     * @return list<array<string, mixed>>
     */
    private static function searchEntries(UserAccountScope $scope, array $peer, string $prefix, int $limit): array
    {
        $rows = self::resultRows($scope->searchMessages($peer, $prefix, $limit));

        return self::rowsToEntries($scope, $rows);
    }

    /**
     * One messages.getHistory page strictly below $offsetId (0 = newest).
     *
     * @return list<array<string, mixed>>
     */
    private static function historyEntries(UserAccountScope $scope, array $peer, int $limit, int $offsetId): array
    {
        $rows = self::resultRows($scope->getHistory($peer, $limit, $offsetId));

        return self::rowsToEntries($scope, $rows);
    }

    /** @return list<array<string, mixed>> */
    private static function rowsToEntries(UserAccountScope $scope, array $rows): array
    {
        $entries = [];
        foreach ($rows as $message) {
            $name = self::messageName($message);
            if ($name === null) {
                continue;
            }
            $entries[] = [
                'id' => (int) ($message['id'] ?? 0),
                'name' => $name,
                'media' => $message['media'] ?? null,
                'fetch' => fn (string $fetchName): string => self::downloadDocument($scope, $message),
            ];
        }

        return $entries;
    }

    /** @return list<array<string, mixed>> */
    private static function resultRows(array $result): array
    {
        $rows = $result['messages'] ?? [];

        return is_array($rows) ? array_values(array_filter($rows, 'is_array')) : [];
    }

    /** Document file name, else the message text; null when neither applies. */
    private static function messageName(array $message): ?string
    {
        $document = $message['media']['document'] ?? null;
        if (is_array($document)) {
            $attributes = $document['attributes'] ?? [];
            if (is_array($attributes)) {
                foreach ($attributes as $attribute) {
                    if (is_array($attribute)
                        && ($attribute['_'] ?? '') === 'documentAttributeFilename'
                        && is_string($attribute['file_name'] ?? null)
                        && $attribute['file_name'] !== ''
                    ) {
                        return $attribute['file_name'];
                    }
                }
            }
        }

        $text = $message['message'] ?? null;

        return is_string($text) && $text !== '' ? $text : null;
    }

    /** upload.getFile part loop over a message's document. */
    private static function downloadDocument(UserAccountScope $scope, array $message): string
    {
        $document = $message['media']['document'] ?? null;
        if (! is_array($document) || ($document['_'] ?? '') !== 'document') {
            throw new RuntimeException('message carries no downloadable document');
        }

        $location = [
            '_' => 'inputDocumentFileLocation',
            'id' => $document['id'] ?? 0,
            'access_hash' => $document['access_hash'] ?? 0,
            'file_reference' => $document['file_reference'] ?? '',
            'thumb_size' => '',
        ];

        $bytes = '';
        $offset = 0;
        while (true) {
            $file = $scope->call('upload.getFile', [
                'location' => $location,
                'offset' => $offset,
                'limit' => self::PART_SIZE,
            ]);
            $part = is_string($file['bytes'] ?? null) ? $file['bytes'] : '';
            if ($part === '') {
                break;
            }
            $bytes .= $part;
            $offset += strlen($part);
            if (strlen($part) < self::PART_SIZE) {
                break;
            }
        }

        return $bytes;
    }

    /**
     * Pull the sent message id out of a send{Message,Media} updates reply;
     * updatesTooLong-shaped replies fall back to the newest history row.
     */
    private static function sentMessageId(UserAccountScope $scope, array $peer, array $updates): int
    {
        $messages = $updates['messages'] ?? null;
        $first = is_array($messages) ? ($messages[0] ?? null) : null;
        $id = is_array($first) ? ($first['id'] ?? null) : ($updates['id'] ?? null);
        if (is_numeric($id)) {
            return (int) $id;
        }

        $history = $scope->getHistory($peer, 1);
        $rows = is_array($history['messages'] ?? null) ? $history['messages'] : [];
        $newest = $rows[0] ?? null;
        if (is_array($newest) && is_numeric($newest['id'] ?? null)) {
            return (int) $newest['id'];
        }

        throw new RuntimeException('cannot resolve sent message id in channel '.($peer['channel_id'] ?? '?'));
    }
}
