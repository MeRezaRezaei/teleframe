<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Store;

use InvalidArgumentException;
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
 * StoreService::reclaimLocal (Cycle 16 W2, verbatim 2026-09-24: "since we
 * delete something in main laravel storage but its hash in telegram is still
 * in database and the file is in the channel we can store big data and keep our
 * hot data and cold data intact").
 *
 * The load-bearing test here is
 * test_republish_still_works_after_the_local_file_is_freed: the whole reason
 * deleting is safe is that the hash row alone can still re-publish the
 * document. If reclaim succeeds and republish then needs the local bytes, the
 * feature destroys data — so that ordering is asserted explicitly rather than
 * inferred.
 *
 * The deleter is an injected callable throughout, so these tests never touch a
 * real disk and the "deleted" claim is exactly the claim the fake recorded.
 */
final class StoreServiceReclaimTest extends TestCase
{
    private const ACCOUNT = 7;

    private const BUCKET = 'data:pics';

    private FakeStoreApi $api;

    private MemoryStoreIndex $index;

    private StoreService $service;

    /** @var list<array{0: string, 1: string}> */
    private array $unlinked = [];

    protected function setUp(): void
    {
        $this->api = new FakeStoreApi(scope: 'svc-reclaim');
        $this->index = new MemoryStoreIndex;
        $this->unlinked = [];
        $this->service = new StoreService(
            accountId: self::ACCOUNT,
            channelFactory: fn (string $bucket): TelegramStoreChannel => new TelegramStoreChannel($bucket, $this->api->apiMap()),
            index: $this->index,
            cache: new MemoryHotCache(ttlSeconds: 600, maxBytes: 1024 * 1024),
            queue: new SyncUploadQueue,
        );
    }

    /**
     * The injected deleter: records the call and reports the bytes as freed.
     */
    private function unlinker(bool $freed = true): callable
    {
        return function (string $disk, string $path) use ($freed): bool {
            $this->unlinked[] = [$disk, $path];

            return $freed;
        };
    }

    private function indexMedia(int $msgId, string $fileReference = 'AQAD-file-reference-bytes', int $docId = 777): void
    {
        $this->index->upsertMedia(self::ACCOUNT, self::BUCKET, $msgId, [
            'media_type' => 'document',
            'doc_id' => $docId,
            'access_hash' => 123456789,
            'file_reference' => $fileReference,
            'size' => 4096,
            'mime' => 'image/jpeg',
            'content_sha256' => null,
            'indexed_at_unix' => 1758000000,
        ]);
    }

    public function test_default_policy_never_touches_the_filesystem(): void
    {
        $this->indexMedia(42);

        $outcome = $this->service->reclaimLocal('local', '/storage/app/pics/42.jpg', ['bucket' => self::BUCKET, 'msg_id' => 42]);

        self::assertTrue($outcome->isRetained());
        self::assertSame(ReclaimOutcome::REASON_POLICY_RETAINS, $outcome->reason());
        self::assertSame([], $this->unlinked, 'the default policy must not even attempt a delete');
    }

    public function test_drop_local_frees_the_file_once_the_row_is_durable(): void
    {
        $this->indexMedia(42);

        $outcome = $this->service->reclaimLocal(
            'local',
            '/storage/app/pics/42.jpg',
            ['bucket' => self::BUCKET, 'msg_id' => 42],
            ReferencePolicy::dropLocalAfterIndex(),
            $this->unlinker(),
        );

        self::assertTrue($outcome->freedBytes());
        self::assertSame(ReclaimOutcome::RECLAIMED, $outcome->state());
        self::assertSame([['local', '/storage/app/pics/42.jpg']], $this->unlinked);
    }

    /**
     * The core safety property: reclaim first, then re-publish. If the local
     * file is gone and publishByReference still needs zero uploads, the hash
     * row really did stand in for the bytes.
     */
    public function test_republish_still_works_after_the_local_file_is_freed(): void
    {
        $this->indexMedia(42);

        $reclaim = $this->service->reclaimLocal(
            'local',
            '/storage/app/pics/42.jpg',
            ['bucket' => self::BUCKET, 'msg_id' => 42],
            ReferencePolicy::dropLocalAfterIndex(),
            $this->unlinker(),
        );
        self::assertTrue($reclaim->freedBytes());

        $msgId = $this->service->publishByReference(
            self::BUCKET,
            42,
            ['_' => 'inputPeerChannel', 'channel_id' => 900, 'access_hash' => 4242],
            'after the local file is gone',
        );

        self::assertGreaterThan(0, $msgId);
        self::assertSame(0, $this->api->uploadPartCalls, 'republish after reclaim must still upload nothing');
        self::assertCount(1, $this->api->referenceSends);
        self::assertSame('AQAD-file-reference-bytes', $this->api->referenceSends[0]['media']['document']['file_reference']);
    }

    public function test_empty_file_reference_is_refused_and_nothing_is_deleted(): void
    {
        $this->indexMedia(42, fileReference: '');

        $outcome = $this->service->reclaimLocal(
            'local',
            '/storage/app/pics/42.jpg',
            ['bucket' => self::BUCKET, 'msg_id' => 42],
            ReferencePolicy::dropLocalAfterIndex(),
            $this->unlinker(),
        );

        self::assertTrue($outcome->isRefused());
        self::assertSame(ReclaimOutcome::REASON_EMPTY_FILE_REFERENCE, $outcome->reason());
        self::assertFalse($outcome->freedBytes());
        self::assertSame([], $this->unlinked, 'an unusable reference means the local file is the only copy');
    }

    public function test_non_positive_doc_id_is_refused_and_nothing_is_deleted(): void
    {
        $this->indexMedia(42, docId: 0);

        $outcome = $this->service->reclaimLocal(
            'local',
            '/storage/app/pics/42.jpg',
            ['bucket' => self::BUCKET, 'msg_id' => 42],
            ReferencePolicy::dropLocalAfterIndex(),
            $this->unlinker(),
        );

        self::assertTrue($outcome->isRefused());
        self::assertSame(ReclaimOutcome::REASON_INVALID_DOC_ID, $outcome->reason());
        self::assertSame([], $this->unlinked);
    }

    public function test_missing_index_row_fails_loudly_rather_than_freeing_the_only_copy(): void
    {
        // Nothing indexed: the local file is the ONLY copy, so this must throw
        // rather than return an outcome a caller could mistake for success.
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('the local file is the only copy');

        $this->service->reclaimLocal(
            'local',
            '/storage/app/pics/never-indexed.jpg',
            ['bucket' => self::BUCKET, 'msg_id' => 99],
            ReferencePolicy::dropLocalAfterIndex(),
            $this->unlinker(),
        );
    }

    public function test_dry_run_decides_without_deleting(): void
    {
        $this->indexMedia(42);

        $outcome = $this->service->reclaimLocal(
            'local',
            '/storage/app/pics/42.jpg',
            ['bucket' => self::BUCKET, 'msg_id' => 42],
            ReferencePolicy::dropLocalAfterIndex(),
            $this->unlinker(),
            dryRun: true,
        );

        self::assertTrue($outcome->isRefused());
        self::assertSame(ReclaimOutcome::REASON_DRY_RUN, $outcome->reason());
        self::assertFalse($outcome->freedBytes(), 'a dry run must never claim it freed bytes');
        self::assertSame([], $this->unlinked);
    }

    public function test_already_deleted_path_is_reported_not_fatal(): void
    {
        $this->indexMedia(42);

        $outcome = $this->service->reclaimLocal(
            'local',
            '/storage/app/pics/42.jpg',
            ['bucket' => self::BUCKET, 'msg_id' => 42],
            ReferencePolicy::dropLocalAfterIndex(),
            $this->unlinker(freed: false),
        );

        self::assertTrue($outcome->isRefused());
        self::assertSame(ReclaimOutcome::REASON_ALREADY_GONE, $outcome->reason());
        self::assertFalse($outcome->freedBytes());
        self::assertCount(1, $this->unlinked, 'the deleter was still asked, and said no');
    }

    public function test_caller_supplied_row_is_used_without_a_second_lookup(): void
    {
        $outcome = $this->service->reclaimLocal(
            'local',
            '/storage/app/pics/42.jpg',
            ['doc_id' => 777, 'file_reference' => 'AQAD-inline-row'],
            ReferencePolicy::dropLocalAfterIndex(),
            $this->unlinker(),
        );

        self::assertTrue($outcome->freedBytes());
        self::assertCount(1, $this->unlinked);
    }

    public function test_empty_path_is_rejected(): void
    {
        $this->indexMedia(42);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('path must not be empty');

        $this->service->reclaimLocal(
            'local',
            '   ',
            ['bucket' => self::BUCKET, 'msg_id' => 42],
            ReferencePolicy::dropLocalAfterIndex(),
            $this->unlinker(),
        );
    }

    public function test_reclaiming_without_a_deleter_is_loud(): void
    {
        $this->indexMedia(42);

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('never reaches a disk directly');

        $this->service->reclaimLocal(
            'local',
            '/storage/app/pics/42.jpg',
            ['bucket' => self::BUCKET, 'msg_id' => 42],
            ReferencePolicy::dropLocalAfterIndex(),
        );
    }

    public function test_expect_without_a_resolvable_row_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('needs either a $expect row');

        $this->service->reclaimLocal(
            'local',
            '/storage/app/pics/42.jpg',
            [],
            ReferencePolicy::dropLocalAfterIndex(),
            $this->unlinker(),
        );
    }
}
