<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Ingest;

use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\Facades\DB;
use MeRezaRezaei\Teleframe\Ingest\Events\MessagesDeleted;

/**
 * TDLib-style explicit delete operations: remove messages from tf_messages
 * by their Telegram message IDs. Fires MessagesDeleted so consumers
 * (Centrifugo, Redis bus, handler pipeline) can react to deletions.
 *
 * Curated dial: tf_messages is keyed (account_id, id) — the Telegram
 * message id IS the `id` column (NATURAL key, not a surrogate). The legacy
 * extracted `message_id` column is gone, so deletes match on `id`.
 */
final class SafeDelete
{
    public function __construct(
        private readonly ?Dispatcher $events = null,
    ) {}

    /**
     * Delete messages by their Telegram IDs.
     *
     * @param  list<int>  $messageIds
     * @return int Number of rows actually deleted
     */
    public function deleteMessages(int $accountId, array $messageIds, ?int $peerId = null): int
    {
        if ($messageIds === []) {
            return 0;
        }

        $deleted = DB::table('tf_messages')
            ->where('account_id', $accountId)
            ->whereIn('id', $messageIds)
            ->delete();

        // Drop the derived search rows too. They are an index over a row that
        // no longer exists, so leaving them behind would let a deleted
        // message's id keep matching a search and join to nothing. Done for the
        // whole $messageIds set rather than the $deleted count, because the
        // token rows are keyed the same way and the two must not disagree about
        // which ids are gone.
        $indexer = new MessageSearchIndexer;
        foreach ($messageIds as $messageId) {
            $indexer->forget($accountId, $messageId);
        }

        if ($deleted > 0) {
            $this->events?->dispatch(new MessagesDeleted(
                $accountId,
                $messageIds,
                $peerId,
            ));
        }

        return $deleted;
    }
}
