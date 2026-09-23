<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Ingest;

use Illuminate\Database\ConnectionInterface;
use MeRezaRezaei\Teleframe\Laravel\Models\UpdateRoutingRule;

/**
 * Default-route pre-seed for a freshly discovered account (Cycle-5 item 2
 * "daemon auto-registration"): when the daemon seats an account it did not
 * drive before, this writes the account-level default rule — a
 * tg_update_routing row at the catch-all peer (0, 0) with mode store_only —
 * into the DB source of truth and refreshes the account's Redis-2 routing
 * cache, so a route row exists for the account and the UpdateRouter answers
 * for its peers immediately (store_only default, flip-able to act_on in
 * real time for the whole account).
 *
 * Best-effort by design: a host without the routing table (or without a
 * working bus redis) skips a step silently — a missing default row is
 * semantically identical to store_only (the UpdateRouter's own default), so
 * discovery never hard-fails on a missing settings surface.
 */
final class AccountRouteSeeder
{
    public function __construct(
        private readonly ConnectionInterface $db,
        private readonly ?UpdateRoutingCache $cache = null,
    ) {}

    /**
     * Write the account-level default rule row (idempotent) and refresh the
     * account's routing cache so the router answers it without a DB hit.
     *
     * @return int Number of routing rows printed for the account (0 = no
     *             routing surface, the store_only default still applies).
     */
    public function seed(int $accountId): int
    {
        try {
            $this->db->table('tg_update_routing')->updateOrInsert(
                [
                    'account_id' => $accountId,
                    'peer_type' => UpdateRoutingRule::DEFAULT_PEER_TYPE,
                    'peer_id' => UpdateRoutingRule::DEFAULT_PEER_ID,
                ],
                [
                    'mode' => UpdateRoutingRule::MODE_STORE_ONLY,
                    'priority' => 0,
                ],
            );
        } catch (\Exception) {
            // routing table not migrated yet — a missing default row is
            // store_only anyway, so discovery proceeds silently
            return 0;
        }

        return $this->cache?->refresh($accountId) ?? 0;
    }

    /**
     * Drop the account's hot routing cache (best-effort): called when the
     * daemon unseats the account, so no stale listen/ignore state is served
     * for a departed account. The DB rule row is kept intentionally — it is
     * inert history and re-seating the account later simply re-prints it.
     */
    public function forget(int $accountId): void
    {
        if ($this->cache !== null) {
            $this->cache->forget($accountId);
        }
    }
}
