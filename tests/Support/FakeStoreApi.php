<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Support;

use MeRezaRezaei\Teleframe\Core\Exceptions\Rpc\FloodWaitException;

/**
 * In-memory TelegramStoreChannel api-map double (plan W2): a virtual
 * broadcast channel with monotonically increasing message ids, exact-title
 * dialog scanning, and a message log where every entry is either a document
 * (uploaded part-by-part into the part store, downloaded via a synthetic
 * Telegram document id) or a text post. Search is a name-prefix filter
 * (newest first); history pages by message id.
 *
 * Failure injection: failNextUpload()/failNextDownload() make the next
 * uploadPart/getFile call throw, so the resilient paths inside the channel
 * are exercised offline.
 */
final class FakeStoreApi
{
    /** @var list<array{id: int, name: string, doc_id: int|null, bytes: string|null, text: string|null}> */
    public array $messages = [];

    /** @var array<string, array{id: int, access_hash: int}> title => channel */
    public array $channels = [];

    public int $createChannelCalls = 0;

    public int $uploadPartCalls = 0;

    /**
     * Every reference send (Cycle 14): {peer, media, caption}. A row here
     * with uploadPartCalls still at 0 is the proof that publishing an
     * already-stored file never touched the bytes.
     *
     * @var list<array{peer: array<string, mixed>, media: array<string, mixed>, caption: string}>
     */
    public array $referenceSends = [];

    public int $nextDocumentId = 5000;

    /** When true, historyPage keeps returning the same rows (cursor never advances). */
    public bool $nextHistoryStall = false;

    /** @var array<string, string> "scope|fileId|part" => bytes */
    private array $uploads = [];

    /** @var array<int, string> "docId" => bytes (download store) */
    private array $documents = [];

    private ?int $failNextUploadSeconds = null;

    private ?int $failNextDownloadSeconds = null;

    /** @var list<array<string, mixed>> last historyPage reply, for stall injection */
    private array $historyStallRows = [];

    public function __construct(
        private readonly string $scope = 'default',
        private int $nextId = 1,
        private int $nextChannelId = 100,
    ) {}

    public function apiMap(): array
    {
        return [
            'findChannel' => function (string $title): ?array {
                return $this->channels[$title] ?? null;
            },
            'createChannel' => function (string $title, string $about): array {
                $this->createChannelCalls++;
                $this->channels[$title] = ['id' => $this->nextChannelId++, 'access_hash' => 42];

                return $this->channels[$title];
            },
            'uploadPart' => function (int $fileId, int $part, int $totalParts, string $bytes): array {
                $this->uploadPartCalls++;
                if ($this->failNextUploadSeconds !== null) {
                    $seconds = $this->failNextUploadSeconds;
                    $this->failNextUploadSeconds = null;
                    throw new FloodWaitException($seconds, "FLOOD_WAIT_{$seconds}", 420);
                }
                $this->uploads[$this->scope.'|'.$fileId.'|'.$part] = $bytes;

                return ['_' => 'uploaded', 'file_id' => $fileId, 'part' => $part];
            },
            'sendDocument' => function (array $peer, array $inputFile, string $caption): int {
                $key = $this->scope.'|'.($inputFile['id'] ?? 0);
                $bytes = '';
                $part = 0;
                while (isset($this->uploads[$key.'|'.$part])) {
                    $bytes .= $this->uploads[$key.'|'.$part];
                    $part++;
                }
                $name = (string) ($inputFile['name'] ?? $caption);
                $docId = $this->nextDocumentId++;
                $this->documents[$docId] = $bytes;
                $id = $this->nextId++;
                $this->messages[] = ['id' => $id, 'name' => $name, 'doc_id' => $docId, 'bytes' => $bytes, 'text' => null];

                return $id;
            },
            'sendMessage' => function (array $peer, string $text): int {
                $id = $this->nextId++;
                $this->messages[] = ['id' => $id, 'name' => self::firstLine($text), 'doc_id' => null, 'bytes' => null, 'text' => $text];

                return $id;
            },
            // Cycle 14: inputMediaDocument + inputDocumentFileLocation — a
            // NEW message pointing at an existing document, zero uploads.
            'sendReference' => function (array $peer, array $media, string $caption): int {
                $this->referenceSends[] = ['peer' => $peer, 'media' => $media, 'caption' => $caption];
                $docId = (int) ($media['document']['id'] ?? 0);
                $bytes = $this->documents[$docId] ?? null;
                $id = $this->nextId++;
                $this->messages[] = [
                    'id' => $id,
                    'name' => $caption !== '' ? self::firstLine($caption) : 'ref-'.$docId,
                    'doc_id' => $docId,
                    'bytes' => $bytes,
                    'text' => null,
                ];

                return $id;
            },
            'searchMessages' => function (array $peer, string $query, int $limit): array {
                $found = [];
                foreach (array_reverse($this->messages) as $message) {
                    if ($query !== '' && ! str_contains($message['name'], $query)) {
                        continue;
                    }
                    $found[] = $this->entry($message);
                    if (count($found) >= $limit) {
                        break;
                    }
                }

                return $found;
            },
            'historyPage' => function (array $peer, int $limit, int $offsetId): array {
                $rowCache = $this->historyStallRows;
                if ($this->nextHistoryStall && $rowCache !== []) {
                    return $rowCache; // frozen cursor — never advances
                }
                $found = [];
                foreach (array_reverse($this->messages) as $message) {
                    if ($offsetId !== 0 && (int) $message['id'] >= $offsetId) {
                        continue;
                    }
                    $found[] = $this->entry($message);
                    if (count($found) >= $limit) {
                        break;
                    }
                }
                $this->historyStallRows = $found;

                return $found;
            },
            'deleteMessages' => function (array $peer, array $ids): array {
                $ids = array_map('intval', $ids);
                $this->messages = array_values(array_filter(
                    $this->messages,
                    fn (array $message): bool => ! in_array((int) $message['id'], $ids, true),
                ));

                return ['_' => 'messages.affectedMessages', 'pts' => 0, 'pts_count' => count($ids)];
            },
            'getFile' => function (array $location, int $offset, int $limit): array {
                if ($this->failNextDownloadSeconds !== null) {
                    $seconds = $this->failNextDownloadSeconds;
                    $this->failNextDownloadSeconds = null;
                    throw new FloodWaitException($seconds, "FLOOD_WAIT_{$seconds}", 420);
                }
                $document = $this->documents[(int) ($location['id'] ?? 0)] ?? '';
                $slice = substr($document, $offset, $limit);

                return ['_' => 'upload.file', 'type' => 'document', 'mtime' => 0, 'bytes' => $slice];
            },
        ];
    }

    /** Make the next uploadPart throw (exercises ResilientCall flood path). */
    public function failNextUpload(int $floodSeconds = 2): void
    {
        $this->failNextUploadSeconds = $floodSeconds;
    }

    /** Make the next getFile throw (exercises ResilientCall flood path). */
    public function failNextDownload(int $floodSeconds = 2): void
    {
        $this->failNextDownloadSeconds = $floodSeconds;
    }

    /**
     * Seed a downloadable document message directly on the wire (bypasses
     * the upload part loop — used by the store-service media index tests).
     */
    public function uploadDocument(string $name, string $bytes): int
    {
        $docId = $this->nextDocumentId++;
        $this->documents[$docId] = $bytes;
        $id = $this->nextId++;
        $this->messages[] = ['id' => $id, 'name' => $name, 'doc_id' => $docId, 'bytes' => $bytes, 'text' => null];

        return $id;
    }

    /** Seed a text message directly on the wire. */
    public function sendText(string $text): int
    {
        $id = $this->nextId++;
        $this->messages[] = ['id' => $id, 'name' => self::firstLine($text), 'doc_id' => null, 'bytes' => null, 'text' => $text];

        return $id;
    }

    /**
     * Corrupt the stored document bytes served back for a message by name
     * (verify/StoreService tamper detection tests).
     */
    public function tamperDocument(string $name, string $bytes): void
    {
        foreach ($this->messages as &$message) {
            if ($message['name'] === $name && $message['doc_id'] !== null) {
                $this->documents[$message['doc_id']] = $bytes;
                $message['bytes'] = $bytes;

                return;
            }
        }
    }

    public function channelTitleForBucket(string $bucket): string
    {
        return 'teleframe-store:'.$bucket;
    }

    /**
     * A raw wire message row shaped like the real search/history replies
     * (media.document) for the channel's fetchDocument()/downloadDocument()
     * paths.
     *
     * @return array<string, mixed>
     */
    public function wireMessageRow(string $name): ?array
    {
        foreach (array_reverse($this->messages) as $message) {
            if ($message['name'] === $name && $message['doc_id'] !== null) {
                return [
                    'id' => $message['id'],
                    'message' => '',
                    'media' => [
                        '_' => 'messageMediaDocument',
                        'document' => [
                            '_' => 'document',
                            'id' => $message['doc_id'],
                            'access_hash' => 42,
                            'file_reference' => 'ref-'.$message['doc_id'],
                        ],
                    ],
                ];
            }
        }

        return null;
    }

    /** @return array{id: mixed, name: mixed, fetch: \Closure(): string, media?: array<string, mixed>} */
    private function entry(array $message): array
    {
        $entry = [
            'id' => $message['id'],
            'name' => $message['name'],
            'fetch' => fn (): string => is_string($message['bytes']) ? $message['bytes'] : (string) $message['text'],
        ];
        if ($message['doc_id'] !== null) {
            $entry['media'] = [
                '_' => 'messageMediaDocument',
                'document' => [
                    '_' => 'document',
                    'id' => $message['doc_id'],
                    'access_hash' => 42,
                    'file_reference' => 'ref-'.$message['doc_id'],
                    'size' => is_string($message['bytes']) ? strlen($message['bytes']) : 0,
                    'mime_type' => 'application/octet-stream',
                ],
            ];
        }

        return $entry;
    }

    private static function firstLine(string $text): string
    {
        $newline = strpos($text, "\n");

        return $newline === false ? $text : substr($text, 0, $newline);
    }
}
