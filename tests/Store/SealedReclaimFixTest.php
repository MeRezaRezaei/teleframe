<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Store;

use MeRezaRezaei\Teleframe\Store\Cache\MemoryHotCache;
use MeRezaRezaei\Teleframe\Store\Index\MemoryStoreIndex;
use MeRezaRezaei\Teleframe\Store\Queue\SyncUploadQueue;
use MeRezaRezaei\Teleframe\Store\ReclaimOutcome;
use MeRezaRezaei\Teleframe\Store\ReferencePolicy;
use MeRezaRezaei\Teleframe\Store\StoreService;
use MeRezaRezaei\Teleframe\Store\TelegramStoreChannel;
use MeRezaRezaei\Teleframe\Tests\Support\FakeStoreApi;
use PHPUnit\Framework\TestCase;

final class SealedReclaimFixTest extends TestCase
{
    private const ACCOUNT = 99;
    private const BUCKET = 'data:sealed';
    private const PLAINTEXT = "a real local file's bytes\n";
    private const CIPHERTEXT = "sealed-wire-ciphertext-bytes\n";

    private FakeStoreApi $api;
    private MemoryStoreIndex $index;
    private string $path = '';

    protected function setUp(): void
    {
        $this->api = new FakeStoreApi(scope: 'sealed-reclaim');
        $this->index = new MemoryStoreIndex;
        $this->path = (string) tempnam(sys_get_temp_dir(), 'tfstore-sealed-');
        file_put_contents($this->path, self::PLAINTEXT);
    }

    protected function tearDown(): void
    {
        if ($this->path !== '' && is_file($this->path)) {
            unlink($this->path);
        }
    }

    private function service(): StoreService
    {
        return new StoreService(
            accountId: self::ACCOUNT,
            channelFactory: fn (string $bucket): TelegramStoreChannel => new TelegramStoreChannel($bucket, $this->api->apiMap()),
            index: $this->index,
            cache: new MemoryHotCache(ttlSeconds: 600, maxBytes: 1024 * 1024),
            queue: new SyncUploadQueue,
            referencePolicy: ReferencePolicy::coldRemoteAuthoritative(),
        );
    }

    private function seed(): int
    {
        $channel = new TelegramStoreChannel(self::BUCKET, $this->api->apiMap());
        $peerId = (int) ($channel->bucketInputPeer()['channel_id'] ?? 0);
        $this->api->seedPeerId = $peerId;
        $msgId = $this->api->uploadDocument('sealed.bin', self::CIPHERTEXT);

        $docId = null;
        foreach ($this->api->messages as $row) {
            if ((int) $row['id'] === $msgId) {
                $docId = (int) $row['doc_id'];
            }
        }

        // Recorded plaintext sha (seal-time proof) stored in the local row.
        $this->index->upsertMedia(self::ACCOUNT, self::BUCKET, $msgId, [
            'media_type' => 'document',
            'doc_id' => $docId,
            'access_hash' => 42,
            'file_reference' => 'ref-'.$docId,
            'size' => strlen(self::CIPHERTEXT),
            'mime' => 'application/octet-stream',
            'content_sha256' => hash('sha256', self::PLAINTEXT),
            'indexed_at_unix' => time(),
        ]);

        return $msgId;
    }

    public function test_sealed_object_reclaim_succeeds_on_recorded_plaintext(): void
    {
        $msgId = $this->seed();
        $outcome = $this->service()->reclaimLocal(
            'local',
            $this->path,
            ['bucket' => self::BUCKET, 'msg_id' => $msgId],
            null,
            function (string $disk, string $path, string $verifiedHash): bool {
                return true;
            },
        );

        $this->assertSame(ReclaimOutcome::RECLAIMED, $outcome->state(), implode(' ', [$outcome->state(), $outcome->reason()]));
        $this->assertSame(ReclaimOutcome::REASON_DELETED, $outcome->reason());
    }

    public function test_sealed_object_reclaim_refuses_tampered_local(): void
    {
        $msgId = $this->seed();
        file_put_contents($this->path, "tampered bytes\n");

        $outcome = $this->service()->reclaimLocal(
            'local',
            $this->path,
            ['bucket' => self::BUCKET, 'msg_id' => $msgId],
            null,
            function (string $disk, string $path, string $verifiedHash): bool {
                return true;
            },
        );

        $this->assertTrue($outcome->isRefused());
        $this->assertSame(ReclaimOutcome::REASON_CONTENT_MISMATCH, $outcome->reason());
    }
}
