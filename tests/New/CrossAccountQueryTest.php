<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\New;

use Illuminate\Database\Eloquent\Builder;
use MeRezaRezaei\Teleframe\Ingest\UpdateIngestor;
use MeRezaRezaei\Teleframe\Mirror\Models\TfMessage;
use MeRezaRezaei\Teleframe\Schema\Eloquent\AccountContext;
use MeRezaRezaei\Teleframe\Tests\Ingest\Concerns\HasNestedUpdateFixtures;
use MeRezaRezaei\Teleframe\Tests\Ingest\IngestTestCase;

/**
 * Cross-account query patterns over the curated tf_messages dial (plan
 * Task 3.1): the same nested tree ingested into two accounts is queryable
 * across accounts by its canonical peer pair (peer_type/peer_id), while the
 * AccountScoped default keeps each account isolated and AccountContext::for()
 * scopes a block to one tenant. Consumes the canonical
 * HasNestedUpdateFixtures payloads.
 */
final class CrossAccountQueryTest extends IngestTestCase
{
    use HasNestedUpdateFixtures;

    private const ACCOUNT = self::FIXTURE_ACCOUNT;

    private const CHANNEL_ID = self::FIXTURE_CHANNEL_ID;

    /** peerChannel normalizes to peer_type 3 on the curated dial. */
    private const CHANNEL_PEER_TYPE = 3;

    private function ingestTree(int $accountId = self::ACCOUNT): void
    {
        $ingestor = new UpdateIngestor;
        $ingestor->ingest(self::channelPayload(), $accountId);
        $ingestor->ingest(self::userPayload(), $accountId);
        $ingestor->ingest(self::updateNewMessagePayload(), $accountId);
    }

    private function channelMessages(): Builder
    {
        return TfMessage::query()
            ->where('peer_type', self::CHANNEL_PEER_TYPE)
            ->where('peer_id', self::CHANNEL_ID);
    }

    public function test_shared_channel_message_visible_across_accounts_by_canonical_peer(): void
    {
        $this->ingestTree(self::ACCOUNT);
        $this->ingestTree(8);

        $accounts = TfMessage::acrossAccounts()
            ->where('peer_type', self::CHANNEL_PEER_TYPE)
            ->where('peer_id', self::CHANNEL_ID)
            ->distinct()
            ->orderBy('account_id')
            ->pluck('account_id')
            ->all();

        self::assertSame([self::ACCOUNT, 8], $accounts);
    }

    public function test_account_context_isolates_default_scope(): void
    {
        $this->ingestTree(self::ACCOUNT);
        $this->ingestTree(8);

        AccountContext::for(self::ACCOUNT, function (): void {
            self::assertSame(
                1,
                $this->channelMessages()->count(),
                'default scope must hide account 8\'s row',
            );
            self::assertSame(
                1,
                TfMessage::forAccount(8)->where('peer_type', self::CHANNEL_PEER_TYPE)
                    ->where('peer_id', self::CHANNEL_ID)
                    ->count(),
                'forAccount(8) must expose exactly account 8\'s row',
            );
        });
    }

    public function test_account_context_for_code(): void
    {
        $this->ingestTree(self::ACCOUNT);
        $this->ingestTree(8);

        $result = AccountContext::for(self::ACCOUNT, function (): int {
            $message = $this->channelMessages()->sole();

            self::assertSame(self::ACCOUNT, (int) $message->account_id);
            self::assertSame(self::CHANNEL_ID, (int) $message->peer_id);

            return $message->id;
        });

        self::assertSame(1186, $result, 'AccountContext::for must return the callback value');
    }
}
