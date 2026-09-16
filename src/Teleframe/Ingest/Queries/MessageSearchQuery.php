<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Ingest\Queries;

use Illuminate\Support\Facades\DB;

/**
 * LIKE-based search on tf_messages.
 *
 * The curated tf_messages dial ships no tsvector/GIN index, so all drivers
 * (Postgres, SQLite) go through the same LIKE path.
 */
final class MessageSearchQuery
{
    /**
     * Search messages by query string using a LIKE match on the message column.
     *
     * @return array<int, object>
     */
    public function search(int $accountId, string $query, ?int $peerId = null, ?int $peerType = null, int $limit = 50): array
    {
        $builder = DB::table('tf_messages')
            ->where('account_id', $accountId)
            ->where('message', 'LIKE', '%'.$query.'%')
            ->limit($limit);

        if ($peerId !== null && $peerType !== null) {
            $builder->where('peer_type', $peerType)->where('peer_id', $peerId);
        } elseif ($peerId !== null) {
            $builder->where('peer_id', $peerId);
        }

        return $builder->get()->all();
    }
}
