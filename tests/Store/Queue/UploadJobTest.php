<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Store\Queue;

use InvalidArgumentException;
use MeRezaRezaei\Teleframe\Store\Queue\UploadJob;
use PHPUnit\Framework\TestCase;

/**
 * UploadJob (verbatim S9): the JSON queue payload for one store put.
 * Covers the toArray/fromArray roundtrip (including passphrase and
 * chunk-sha list), the passphrase-less raw variant, and strict rejection
 * of a malformed payload.
 */
final class UploadJobTest extends TestCase
{
    public function test_sealed_job_roundtrips_through_array_form(): void
    {
        $job = new UploadJob(
            accountId: 7,
            bucket: 'media-pool',
            name: 'docs/q3.zip',
            mode: 'sealed',
            sourcePath: '/tmp/tf-upload-xyz',
            size: 1_048_576,
            chunkShas: ['ab'.str_repeat('1', 62), 'cd'.str_repeat('2', 62)],
            passphrase: 'hunter2-secret',
        );

        $array = $job->toArray();
        $restored = UploadJob::fromArray($array);

        $this->assertSame(7, $restored->accountId);
        $this->assertSame('media-pool', $restored->bucket);
        $this->assertSame('docs/q3.zip', $restored->name);
        $this->assertSame('sealed', $restored->mode);
        $this->assertSame('/tmp/tf-upload-xyz', $restored->sourcePath);
        $this->assertSame(1_048_576, $restored->size);
        $this->assertSame(['ab'.str_repeat('1', 62), 'cd'.str_repeat('2', 62)], $restored->chunkShas);
        $this->assertSame('hunter2-secret', $restored->passphrase);
    }

    public function test_raw_job_without_passphrase_roundtrips(): void
    {
        $job = new UploadJob(1, 'media-pool', 'a.txt', 'raw', '/tmp/a.txt', 10);
        $restored = UploadJob::fromArray($job->toArray());

        $this->assertSame('raw', $restored->mode);
        $this->assertNull($restored->passphrase);
        $this->assertSame([], $restored->chunkShas);
    }

    public function test_malformed_payload_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        UploadJob::fromArray(['bucket' => 'media-pool', 'name' => 'a.txt']);
    }
}
