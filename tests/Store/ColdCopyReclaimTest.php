<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Store;

use LogicException;
use MeRezaRezaei\Teleframe\Store\Cache\MemoryHotCache;
use MeRezaRezaei\Teleframe\Store\Index\MemoryStoreIndex;
use MeRezaRezaei\Teleframe\Store\Queue\SyncUploadQueue;
use MeRezaRezaei\Teleframe\Store\ReclaimOutcome;
use MeRezaRezaei\Teleframe\Store\ReferencePolicy;
use MeRezaRezaei\Teleframe\Store\StoreService;
use MeRezaRezaei\Teleframe\Store\TelegramStoreChannel;
use MeRezaRezaei\Teleframe\Tests\Support\FakeStoreApi;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * RECLAIM under the cold posture (V1.2, 2026-09-27) — the "it helps keeping
 * storage of laravel free" half, proven against a REAL file.
 *
 * The other reclaim suite proves the decision with an injected deleter that
 * records a call. This one writes an actual file to the actual filesystem and
 * hands back a deleter that really unlinks it, so "the local copy is released"
 * is asserted with `is_file()` — the claim the operator actually makes about
 * their disk — and not with a mock's word. A reclaim that reported success
 * while the bytes stayed would pass a recording fake and fail this one.
 *
 * The load-bearing change is the PROOF, not the delete. Before this slice, a
 * reclaim with no local tf_store_media row threw "the local file is the only
 * copy" — correct for a store whose remote tier might be empty, and wrong for
 * a cold copy whose remote tier IS the authority. The cold posture resolves the
 * reference from Telegram instead, and the ordering is unchanged: proven first,
 * deleter reachable second. Every refusal arm here asserts the file is STILL
 * on disk, because a refusal that had already deleted is the one bug this
 * feature must never ship.
 */
final class ColdCopyReclaimTest extends TestCase
{
    private const ACCOUNT = 17;

    private const BUCKET = 'data:reclaim';

    private const CONTENTS = "a real local file's bytes\n";

    private FakeStoreApi $api;

    private MemoryStoreIndex $index;

    private string $path = '';

    /** @var list<array{0: string, 1: string}> */
    private array $unlinked = [];

    protected function setUp(): void
    {
        $this->api = new FakeStoreApi(scope: 'cold-reclaim');
        $this->index = new MemoryStoreIndex;
        $this->unlinked = [];

        $this->path = (string) tempnam(sys_get_temp_dir(), 'tfstore-cold-');
        file_put_contents($this->path, self::CONTENTS);
    }

    protected function tearDown(): void
    {
        if ($this->path !== '' && is_file($this->path)) {
            unlink($this->path);
        }
    }

    /** @param  array<string, callable>  $overrides */
    private function service(ReferencePolicy $policy, array $overrides = []): StoreService
    {
        $map = $overrides + $this->api->apiMap();

        return new StoreService(
            accountId: self::ACCOUNT,
            channelFactory: fn (string $bucket): TelegramStoreChannel => new TelegramStoreChannel($bucket, $map),
            index: $this->index,
            cache: new MemoryHotCache(ttlSeconds: 600, maxBytes: 1024 * 1024),
            queue: new SyncUploadQueue,
            referencePolicy: $policy,
        );
    }

    /** A deleter that really unlinks, and records that it was asked. */
    private function realUnlinker(bool $freed = true): callable
    {
        return function (string $disk, string $path) use ($freed): bool {
            $this->unlinked[] = [$disk, $path];
            if (! is_file($path)) {
                return false;
            }
            if (! $freed) {
                return false;
            }

            return unlink($path);
        };
    }

    /** A document already in the bucket's channel, with NO local media row. */
    private function remoteDocument(string $name = 'cold.jpg', string $bytes = 'jpeg bytes'): int
    {
        $channel = new TelegramStoreChannel(self::BUCKET, $this->api->apiMap());
        $peerId = (int) ($channel->bucketInputPeer()['channel_id'] ?? 0);
        self::assertGreaterThan(0, $peerId);
        $this->api->seedPeerId = $peerId;
        $msgId = $this->api->uploadDocument($name, $bytes);
        $this->index->deleteBucket(self::ACCOUNT, self::BUCKET); // no local truth of any kind

        return $msgId;
    }

    public function test_the_cold_posture_proves_the_reference_from_telegram_and_actually_frees_the_file(): void
    {
        $msgId = $this->remoteDocument();
        $cold = $this->service(ReferencePolicy::coldRemoteAuthoritative());

        self::assertTrue(is_file($this->path), 'precondition: the local copy exists');
        self::assertNull($this->index->findMedia(self::ACCOUNT, self::BUCKET, $msgId), 'precondition: no local media row');

        $outcome = $cold->reclaimLocal(
            'local',
            $this->path,
            ['bucket' => self::BUCKET, 'msg_id' => $msgId],
            null, // the service's own posture decides — this IS the opt-in
            $this->realUnlinker(),
        );

        self::assertTrue($outcome->freedBytes(), implode(' ', [$outcome->state(), $outcome->reason()]));
        self::assertSame(ReclaimOutcome::RECLAIMED, $outcome->state());
        self::assertSame([['local', $this->path]], $this->unlinked);
        self::assertFalse(is_file($this->path), 'the local bytes must actually be gone from the disk');
        self::assertNotNull(
            $this->index->findMedia(self::ACCOUNT, self::BUCKET, $msgId),
            'the reference resolved from Telegram is cached, so a re-run needs no walk',
        );
    }

    public function test_a_reclaimed_file_can_still_be_re_published_by_hash_afterwards(): void
    {
        $msgId = $this->remoteDocument();
        $cold = $this->service(ReferencePolicy::coldRemoteAuthoritative());

        self::assertTrue($cold->reclaimLocal(
            'local',
            $this->path,
            ['bucket' => self::BUCKET, 'msg_id' => $msgId],
            null,
            $this->realUnlinker(),
        )->freedBytes());
        self::assertFalse(is_file($this->path));

        $posted = $cold->publishByReference(
            self::BUCKET,
            $msgId,
            ['_' => 'inputPeerChannel', 'channel_id' => 900, 'access_hash' => 4242],
            'after the reclaim',
        );

        self::assertGreaterThan(0, $posted);
        self::assertSame(0, $this->api->uploadPartCalls, 'the freed file must not be needed, and nothing re-uploaded');
        self::assertCount(1, $this->api->referenceSends);
    }

    public function test_the_retaining_posture_still_keeps_the_file_even_with_a_durable_remote_document(): void
    {
        $msgId = $this->remoteDocument();

        $outcome = $this->service(ReferencePolicy::retainLocal())->reclaimLocal(
            'local',
            $this->path,
            ['bucket' => self::BUCKET, 'msg_id' => $msgId],
            null,
            $this->realUnlinker(),
        );

        self::assertTrue($outcome->isRetained());
        self::assertSame(ReclaimOutcome::REASON_POLICY_RETAINS, $outcome->reason());
        self::assertTrue(is_file($this->path), 'the shipped default must not free anything');
        self::assertSame([], $this->unlinked);
    }

    public function test_a_message_id_that_holds_nothing_keeps_the_file_and_never_reaches_the_deleter(): void
    {
        $this->remoteDocument();
        $cold = $this->service(ReferencePolicy::coldRemoteAuthoritative());

        try {
            $cold->reclaimLocal(
                'local',
                $this->path,
                ['bucket' => self::BUCKET, 'msg_id' => 999_999],
                null,
                $this->realUnlinker(),
            );
            self::fail('a cold reclaim with no durable reference must fail loudly');
        } catch (RuntimeException $e) {
            self::assertStringContainsString('the local file is the only copy', $e->getMessage());
        }

        self::assertSame([], $this->unlinked, 'the deleter must be unreachable until the reference is proven');
        self::assertTrue(is_file($this->path));
    }

    public function test_a_remote_document_that_cannot_address_telegram_keeps_the_file(): void
    {
        // The wire answers with a document that carries no access_hash and no
        // file_reference: hash 0 is the MTProto "unknown peer" sentinel, and
        // there is nothing to name a file with. A reference built from it would
        // be rejected by every publish, so it is NOT durability.
        $cold = $this->service(ReferencePolicy::coldRemoteAuthoritative(), [
            'historyPage' => fn (array $peer, int $limit, int $offsetId): array => [[
                'id' => 7,
                'name' => 'unusable',
                'media' => [
                    '_' => 'messageMediaDocument',
                    'document' => [
                        '_' => 'document',
                        'id' => 5,
                        'access_hash' => 0,
                        'file_reference' => '',
                        'size' => 3,
                    ],
                ],
            ]],
        ]);

        try {
            $cold->reclaimLocal('local', $this->path, ['bucket' => self::BUCKET, 'msg_id' => 7], null, $this->realUnlinker());
            self::fail('an unusable reference is not durability');
        } catch (RuntimeException $e) {
            self::assertStringContainsString('the local file is the only copy', $e->getMessage());
        }

        self::assertSame([], $this->unlinked);
        self::assertTrue(is_file($this->path));
    }

    public function test_a_dry_run_under_the_cold_posture_proves_the_decision_without_freeing_anything(): void
    {
        $msgId = $this->remoteDocument();

        $outcome = $this->service(ReferencePolicy::coldRemoteAuthoritative())->reclaimLocal(
            'local',
            $this->path,
            ['bucket' => self::BUCKET, 'msg_id' => $msgId],
            null,
            $this->realUnlinker(),
            dryRun: true,
        );

        self::assertTrue($outcome->isRefused());
        self::assertSame(ReclaimOutcome::REASON_DRY_RUN, $outcome->reason());
        self::assertFalse($outcome->freedBytes());
        self::assertSame([], $this->unlinked, 'a dry run must not even ask');
        self::assertTrue(is_file($this->path));
    }

    public function test_the_cold_posture_still_refuses_to_free_without_an_injected_deleter(): void
    {
        $msgId = $this->remoteDocument();

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('never reaches a disk directly');

        $this->service(ReferencePolicy::coldRemoteAuthoritative())
            ->reclaimLocal('local', $this->path, ['bucket' => self::BUCKET, 'msg_id' => $msgId]);
    }

    public function test_an_already_freed_path_is_reported_not_fatal(): void
    {
        $msgId = $this->remoteDocument();
        unlink($this->path);

        $outcome = $this->service(ReferencePolicy::coldRemoteAuthoritative())->reclaimLocal(
            'local',
            $this->path,
            ['bucket' => self::BUCKET, 'msg_id' => $msgId],
            null,
            $this->realUnlinker(),
        );

        self::assertTrue($outcome->isRefused());
        self::assertSame(ReclaimOutcome::REASON_ALREADY_GONE, $outcome->reason());
        self::assertFalse($outcome->freedBytes());
        self::assertCount(1, $this->unlinked, 'the deleter was asked, and it said the bytes were already gone');
    }
}
