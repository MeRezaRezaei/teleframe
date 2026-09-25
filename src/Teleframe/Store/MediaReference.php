<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Store;

use InvalidArgumentException;

/**
 * MediaReference (Cycle 14, verbatim 2026-09-24 "we just pass the hash
 * telegram gives"): a Telegram file_reference promoted to a first-class
 * value object. A document that already lives in Telegram is addressable by
 * (doc_id, access_hash, file_reference) alone — no download, no re-upload,
 * no local copy. This is what lets the hash row in tf_store_media stand in
 * for the bytes: "we delete something in main laravel storage but its hash
 * in telegram is still in database and the file is in the channel".
 *
 * The object is deliberately dumb and total: it never touches a scope, a
 * channel, or the filesystem, it only normalizes and validates. Every
 * refusal is an InvalidArgumentException (the caller passed something that
 * cannot address a document) — never a silent degradation into a re-upload,
 * which would reintroduce exactly the cost this feature removes.
 *
 * Zero-regex: string/type functions only.
 */
final class MediaReference
{
    public const MEDIA_TYPE = 'document';

    public const DEFAULT_MIME = 'application/octet-stream';

    private function __construct(
        private readonly int $docId,
        private readonly int $accessHash,
        private readonly string $fileReference,
        private readonly int $size,
        private readonly string $mime,
        private readonly string $mediaType,
    ) {}

    /**
     * From a tf_store_media row (StoreIndexContract::findMedia shape).
     *
     * @param  array<string, mixed>  $row
     */
    public static function fromIndexRow(array $row): self
    {
        $mediaType = (string) ($row['media_type'] ?? self::MEDIA_TYPE);

        return self::build(
            $row['doc_id'] ?? null,
            $row['access_hash'] ?? null,
            $row['file_reference'] ?? null,
            $row['size'] ?? null,
            (string) ($row['mime'] ?? self::DEFAULT_MIME),
            $mediaType,
        );
    }

    /**
     * From a raw TL `document` object as it arrives on the wire (the shape
     * `media.document` carries in message rows).
     *
     * @param  array<string, mixed>  $document
     */
    public static function fromDocument(array $document): self
    {
        $type = (string) ($document['_'] ?? '');
        if ($type !== self::MEDIA_TYPE) {
            throw new InvalidArgumentException(
                'media reference needs a document object, got '.($type === '' ? 'nothing' : $type),
            );
        }

        return self::build(
            $document['id'] ?? null,
            $document['access_hash'] ?? null,
            $document['file_reference'] ?? null,
            $document['size'] ?? null,
            (string) ($document['mime_type'] ?? self::DEFAULT_MIME),
            self::MEDIA_TYPE,
        );
    }

    public function docId(): int
    {
        return $this->docId;
    }

    public function accessHash(): int
    {
        return $this->accessHash;
    }

    public function fileReference(): string
    {
        return $this->fileReference;
    }

    public function size(): int
    {
        return $this->size;
    }

    public function mime(): string
    {
        return $this->mime;
    }

    public function mediaType(): string
    {
        return $this->mediaType;
    }

    /**
     * The TL location Telegram needs to address the bytes it already holds.
     *
     * @return array<string, mixed>
     */
    public function toInputDocumentFileLocation(): array
    {
        return [
            '_' => 'inputDocumentFileLocation',
            'id' => $this->docId,
            'access_hash' => $this->accessHash,
            'file_reference' => $this->fileReference,
            'thumb_size' => '',
        ];
    }

    private static function build(mixed $docId, mixed $accessHash, mixed $fileReference, mixed $size, string $mime, string $mediaType): self
    {
        $id = is_numeric($docId) ? (int) $docId : 0;
        if ($id <= 0) {
            throw new InvalidArgumentException('media reference needs a positive doc_id');
        }
        $reference = is_string($fileReference) ? $fileReference : '';
        if ($reference === '') {
            throw new InvalidArgumentException('media reference needs a non-empty file_reference');
        }

        return new self(
            $id,
            is_numeric($accessHash) ? (int) $accessHash : 0,
            $reference,
            is_numeric($size) ? (int) $size : 0,
            $mime === '' ? self::DEFAULT_MIME : $mime,
            $mediaType === '' ? self::MEDIA_TYPE : $mediaType,
        );
    }
}
