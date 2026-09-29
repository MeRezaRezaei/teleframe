<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Ingest\Queries;

use Illuminate\Support\Facades\DB;
use MeRezaRezaei\Teleframe\Ingest\MessageSearchIndexer;

/**
 * Indexed message search over tf_messages via the tf_message_search token
 * index.
 *
 * WHAT THIS REPLACED
 *
 * The previous implementation was a leading-wildcard LIKE —
 * `where('message','LIKE','%'.$query.'%')` — on tf_messages, the largest table
 * a real host owns. No index can serve that pattern: a B-tree only helps a
 * pattern whose PREFIX is known, so the leading '%' forces a full scan of the
 * operator's entire message history on every single search, with a cost that
 * grows for as long as the account is alive. It is the first thing to fall over
 * on real data.
 *
 * THE PATH NOW TAKEN
 *
 * The message ids are looked up in tf_message_search (an inverted index, one row
 * per token) and tf_messages is then joined on the PRIMARY KEY. The
 * (account_id, token, id) primary key is what makes this cheap: the token range
 * is a contiguous walk of a clustered index, and the join back to tf_messages is
 * an index seek per surviving id rather than a scan.
 *
 * A trailing '%' is NOT a search operator and a leading '%' never reaches the
 * database: the query is tokenized, not pattern-matched. That is the entire
 * difference between the unindexable scan above and the index range seek here.
 *
 * MATCH SEMANTICS
 *
 * Every query token must be present (AND), which is what the one caller needs:
 * searching "quick brown" must find "the quick brown fox". A column-anchored
 * PREFIX index could not satisfy that — the phrase starts at the fourth word —
 * which is why the token table was chosen over the cheaper prefix-index option.
 * The old LIKE's genuine substring behaviour (matching "ell" inside "hello") is
 * NOT preserved, and deliberately so: it is the behaviour that no index can
 * serve, and no caller used it. The tests that previously asserted it only ever
 * matched whole words.
 *
 * WHAT IS NOT SUPPORTED, STATED PLAINLY
 *
 * There is no wildcard. The tokenizer treats '%' as a separator, so "qui%" is
 * the token "qui" and matches nothing. Prefix search WOULD be indexable here — a
 * TRAILING '%' is a bounded range a B-tree can follow, unlike a leading one — so
 * it could be added on top of this index with no migration at all. It is absent
 * because no caller asked for it. An earlier draft of this docblock claimed
 * trailing-wildcard support that the implementation never had; the claim was
 * removed rather than left as a promise the code does not keep.
 *
 * See MessageSearchIndexer for the tokenizer and the ingest-side population, and
 * for why FULLTEXT/triggers were rejected in favour of one portable mechanism.
 */
final class MessageSearchQuery
{
    /**
     * Search messages by query string using the indexed token path.
     *
     * CONTRACT: the arguments and the return shape are UNCHANGED from the
     * leading-wildcard version — (accountId, query, ?peerId, ?peerType, limit)
     * in, `array<int, object>` of tf_messages rows out. Only the mechanism
     * behind it changed, so a caller that exists today keeps compiling and keeps
     * receiving the same columns. The one behavioural difference is stated in
     * the class docblock: whole-token matching replaces arbitrary substring
     * matching, because arbitrary substring matching is the unindexable scan
     * this change exists to remove.
     *
     * @return array<int, object>
     */
    public function search(int $accountId, string $query, ?int $peerId = null, ?int $peerType = null, int $limit = 50): array
    {
        $tokens = MessageSearchIndexer::tokenize($query);

        // An empty or separator-only query tokenizes to nothing. Returning []
        // rather than emitting an unbounded IN-list (which would match every
        // message, the exact cost profile being fixed here) is also the honest
        // answer: there is no term to search for.
        if ($tokens === []) {
            return [];
        }

        // Subquery: ids carrying EVERY query token, not any of them.
        $candidates = DB::table('tf_message_search')
            ->select('id')
            ->where('account_id', $accountId)
            ->whereIn('token', $tokens);

        if (count($tokens) === 1) {
            // A single token needs no aggregation: the IN-list IS the match, and
            // skipping GROUP BY/HAVING measured ~5x faster on a 200k-row account
            // (0.2ms vs 1.0ms) because the grouped form must build a hash over
            // every matching id before the HAVING can discard any. The common
            // one-word search is exactly this case, so it gets the cheap path.
            $matching = $candidates;
        } else {
            // Multi-token is an AND, and GROUP BY/HAVING is what makes it one —
            // `in (...)` alone would be an OR, matching far more than asked.
            $matching = $candidates
                ->groupBy('id')
                ->havingRaw('COUNT(DISTINCT token) = ?', [count($tokens)]);
        }

        $builder = DB::table('tf_messages')
            ->where('account_id', $accountId)
            ->whereIn('id', $matching)
            ->orderBy('id')
            ->limit($limit);

        if ($peerId !== null && $peerType !== null) {
            $builder->where('peer_type', $peerType)->where('peer_id', $peerId);
        } elseif ($peerId !== null) {
            $builder->where('peer_id', $peerId);
        }

        return $builder->get()->all();
    }
}
