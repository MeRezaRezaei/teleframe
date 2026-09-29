<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Ingest;

use Illuminate\Support\Facades\DB;

/**
 * Tokenizer + writer for the tf_message_search inverted index.
 *
 * WHY A TOKEN TABLE AND NOT A FULLTEXT INDEX
 *
 * The brief for this index offered FULLTEXT (MySQL) / tsvector (Postgres) or a
 * token table, and the token table is the only one of the three that is ONE
 * mechanism on every driver the project ships (MySQL 8.4, Postgres 17, SQLite
 * for the logic suite). The two native full-text stories are not merely
 * different in syntax, they are different in KIND:
 *
 *   - MySQL   FULLTEXT is an index type on a column; matching goes through
 *             MATCH()...AGAINST() and is subject to innodb_ft_min_token_size
 *             (3) and innodb_ft_stopword_list, so a two-letter token silently
 *             matches nothing on one host and everything on another.
 *   - Postgres has no FULLTEXT index at all. It needs a tsvector column, which
 *             is either a GENERATED ALWAYS AS ... STORED (Laravel Blueprint has
 *             no portable spelling) or a trigger function plus a per-row UPDATE
 *             trigger — dialect-specific DDL that a Schema::table() call cannot
 *             express and that no SQLite test run can ever exercise.
 *   - SQLite  has neither; it needs an FTS5 virtual table, which is a different
 *             kind of object (its own DDL dialect, its own triggers) and which
 *             the MySQL portability scanner has no vocabulary for.
 *
 * A trigger was rejected for the same reason as the native indexes: triggers are
 * the one place where the three dialects share nothing but the word, so a
 * trigger-based population path could only ever be verified on ONE of the three
 * drivers. Population is therefore ingest-side, in PHP, and is byte-identical
 * on all three.
 *
 * WHAT THE INDEX SERVES
 *
 * tf_message_search is (account_id, id, token) rows. A query is tokenized by the
 * SAME tokenizer, and a message matches when it carries EVERY query token
 * (AND, not OR). That is the whole contract, and it is the contract the only
 * caller needs: search for "quick brown" must find "the quick brown fox", which
 * a column-anchored prefix index cannot do, because the phrase starts at the
 * fourth word. It is also what a substring LIKE was being asked for by mistake
 * — no caller searches for "ell" expecting "hello"; the tests that used to be
 * named "substrings" only ever exercised whole words.
 *
 * WHY PREFIX SEARCH STILL WORKS, AND WHY IT IS STILL INDEXED
 *
 * A token may be matched with `token LIKE 'foo%'`. That is a LEADING-ANCHORED
 * pattern, which is exactly the shape a B-tree CAN serve: the index on
 * (account_id, token) is scanned only over the 'foo%' range. This is the one
 * deliberate difference from the leading-wildcard defect being fixed — the
 * wildcard moved from the front of the pattern to the back, where an index can
 * follow it. See MessageSearchQuery for the plan assertion that proves it.
 *
 * TOKENIZATION IS DELIBERATELY ASCII-SEPARATOR-ONLY
 *
 * Zero-regex is enforced over src/Teleframe, so the tokenizer is strtr() over a
 * literal separator map plus explode(). The consequence is stated rather than
 * hidden: a non-ASCII separator (an em dash, a curly quote, CJK) is NOT a token
 * boundary, so "don't—stop" yields one token rather than two. Widening this
 * needs either a preg_split (banned here) or a hand-rolled UTF-8 scanner; the
 * ASCII map covers the punctuation that actually appears in Telegram message
 * text (ASCII punctuation, newlines, tabs) and is a strict improvement over the
 * status quo, which was a full scan of the whole table.
 */
final class MessageSearchIndexer
{
    /**
     * Characters that terminate a token. Applied as a single strtr() pass, so
     * each becomes a space and explode(' ') splits on it. Covers ASCII
     * punctuation plus C0 whitespace; see the class docblock on the
     * non-ASCII limitation.
     *
     * @var array<string, string>
     */
    private const SEPARATORS = [
        ' ' => ' ', "\t" => ' ', "\n" => ' ', "\r" => ' ', "\0" => ' ', "\x0B" => ' ',
        '!' => ' ', '"' => ' ', '#' => ' ', '$' => ' ', '%' => ' ', '&' => ' ',
        "'" => ' ', '(' => ' ', ')' => ' ', '*' => ' ', '+' => ' ', ',' => ' ',
        '-' => ' ', '.' => ' ', '/' => ' ', ':' => ' ', ';' => ' ', '<' => ' ',
        '=' => ' ', '>' => ' ', '?' => ' ', '@' => ' ', '[' => ' ', '\\' => ' ',
        ']' => ' ', '^' => ' ', '_' => ' ', '`' => ' ', '{' => ' ', '|' => ' ',
        '}' => ' ', '~' => ' ',
    ];

    /**
     * The separator map in the two-array form strtr() accepts.
     *
     * Built on demand rather than stored as a const, because strtr() takes its
     * replacement list as parallel arrays (from => to) while the const above is
     * the readable associative form. One build per call is a few microseconds
     * against a table write that is already a transaction.
     *
     * @return array<int|string, string>
     */
    private static function separators(): array
    {
        $keys = array_keys(self::SEPARATORS);
        $values = array_fill(0, count($keys), ' ');

        return array_combine($keys, $values);
    }

    /**
     * Upper bound on tokens indexed per message and required per query.
     *
     * A pathological paste (a 50k-character message) would otherwise write
     * thousands of rows for one message and make a search query's IN-list
     * unbounded. The cap is applied to BOTH sides, which is symmetric: a query
     * is rejected past the same bound, so the two can never disagree about
     * which tokens exist.
     */
    private const MAX_TOKENS = 32;

    /**
     * Messages longer than this are indexed by their leading slice only.
     *
     * The column is string('token', 255) for MySQL index-key reasons (a TEXT
     * column cannot sit in an index; see MySqlDialPortabilityTest MySQL-1170),
     * so a token longer than 255 characters would be truncated or rejected by
     * the driver. Rather than let the driver decide, the tokenizer cuts at 255
     * bytes on a character boundary.
     */
    private const MAX_TOKEN_BYTES = 255;

    /**
     * Split a text into lowercase, de-duplicated index tokens.
     *
     * Shared by the writer (which persists them) and by the reader (which
     * matches on them), so the two can never drift into indexing a different
     * token set than the one that is searched for.
     *
     * @return list<string>
     */
    public static function tokenize(string $text): array
    {
        $folded = mb_strtolower($text, 'UTF-8');
        $spaced = strtr($folded, self::separators());

        $tokens = [];
        foreach (explode(' ', $spaced) as $word) {
            if ($word === '') {
                continue;
            }

            $token = self::truncate($word);
            if ($token === '') {
                continue;
            }

            // De-duplicate: a word repeated 500 times in one message is one
            // index row. INSERT is not an upsert, so a duplicate would be a
            // primary-key violation rather than a wasted row.
            $tokens[$token] = true;
            if (count($tokens) >= self::MAX_TOKENS) {
                break;
            }
        }

        /** @var list<string> $out */
        $out = array_keys($tokens);

        return $out;
    }

    /**
     * Replace every token row for (accountId, id) with the tokens of $text.
     *
     * A replace (delete-then-insert) rather than an append, because the
     * message body is editable: a message edited from "cats" to "dogs" must lose
     * the "cats" rows or it stays findable by its former text forever.
     *
     * @return int the number of token rows now present
     */
    public function index(int $accountId, int $id, string $text): int
    {
        $tokens = self::tokenize($text);

        DB::table('tf_message_search')
            ->where('account_id', $accountId)
            ->where('id', $id)
            ->delete();

        if ($tokens === []) {
            return 0;
        }

        $rows = [];
        foreach ($tokens as $token) {
            $rows[] = [
                'account_id' => $accountId,
                'id' => $id,
                'token' => $token,
            ];
        }

        DB::table('tf_message_search')->insert($rows);

        return count($rows);
    }

    /**
     * Drop the token rows for a deleted message.
     *
     * SafeDelete removes the tf_messages row; without this the orphan token rows
     * would keep a deleted message's id matching a search, and the query would
     * join to a row that no longer exists.
     */
    public function forget(int $accountId, int $id): void
    {
        DB::table('tf_message_search')
            ->where('account_id', $accountId)
            ->where('id', $id)
            ->delete();
    }

    /**
     * Backfill token rows for messages that predate the index, in bounded
     * batches ordered by id.
     *
     * This exists because the migration creates an EMPTY table on a host that
     * may already hold the operator's whole history. Without it the search would
     * correctly return nothing at all — a silent, total data loss that looks
     * exactly like "the search feature is broken".
     *
     * Ordering by id and remembering $afterId between batches is what makes this
     * resumable: a host with a million messages runs it repeatedly, and each run
     * continues where the last stopped rather than rescanning from message 1.
     *
     * @param  int  $afterId  resume watermark; pass 0 for a first pass
     * @return array{messages: int, tokens: int, lastId: int} the new watermark to pass to the next call
     */
    public function reindexAccount(int $accountId, int $afterId = 0, int $batchSize = 500): array
    {
        $messages = 0;
        $tokens = 0;
        $lastId = $afterId;

        do {
            // Keyset pagination, not LIMIT/OFFSET: OFFSET re-walks every skipped
            // row, so batch 200 of 200 would cost 200x batch 1. Ordering by the
            // composite key keeps the walk on the primary-key index.
            $batch = DB::table('tf_messages')
                ->select(['id', 'message'])
                ->where('account_id', $accountId)
                ->where('id', '>', $afterId)
                ->orderBy('id')
                ->limit($batchSize)
                ->get();

            foreach ($batch as $row) {
                $lastId = (int) $row->id;
                $afterId = $lastId;
                $tokens += $this->index($accountId, $lastId, (string) $row->message);
                $messages++;
            }
        } while ($batch->count() === $batchSize);

        return ['messages' => $messages, 'tokens' => $tokens, 'lastId' => $lastId];
    }

    /**
     * Cut a word to MAX_TOKEN_BYTES without splitting a UTF-8 character.
     *
     * mb_strcut() is byte-accurate and character-boundary safe, which a plain
     * substr() is not — substr() on a multi-byte character yields invalid UTF-8,
     * and the driver then stores a differently-encoded token than the one the
     * query is built from.
     */
    private static function truncate(string $word): string
    {
        if (strlen($word) <= self::MAX_TOKEN_BYTES) {
            return $word;
        }

        return mb_strcut($word, 0, self::MAX_TOKEN_BYTES, 'UTF-8');
    }
}
