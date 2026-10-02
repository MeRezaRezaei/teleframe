<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Ingest;

use MeRezaRezaei\Teleframe\Schema\Generator\TlParser;
use MeRezaRezaei\Teleframe\Schema\Mirror\MirrorCatalog;
use MeRezaRezaei\Teleframe\Schema\Mirror\MirrorFactDecomposer;
use MeRezaRezaei\Teleframe\Schema\Mirror\MirrorFactWriter;
use MeRezaRezaei\Teleframe\Schema\Mirror\MirrorTableResolver;
use MeRezaRezaei\Teleframe\Tests\Store\ShippedStoreSchema;
use PHPUnit\Framework\TestCase;

/**
 * The writer's degradation contract: a row that cannot cover its live PRIMARY
 * KEY loses only ITSELF, and the batch survives.
 *
 * ## Why this file exists, and what it deliberately does NOT assert
 *
 * `MirrorFactWriter::placeRow()` reads the table's real key from the shipped
 * DDL and upserts on it. When the decomposed row does not carry every column of
 * that key it cannot be addressed on a later delivery, so an upsert would be a
 * lie — the writer therefore falls back to a bare INSERT
 * (`src/Schema/Mirror/MirrorFactWriter.php`), and `write()`'s
 * `catch (QueryException $e)` turns whatever the driver says into a per-row
 * CLUE. That is the contract: DEGRADE, never escalate.
 *
 * An earlier version of this file asserted the opposite. It demanded that this
 * condition RAISE, on the theory that a live PK naming a column the row cannot
 * carry is the fingerprint of an under-declared identity. That reasoning is
 * wrong twice over, and both halves are pinned here so it cannot be
 * reintroduced:
 *
 *   1. A row not carrying a PK column under its own name is NORMAL and
 *      already handled. `MirrorFactDecomposer::keyValue()` supplies a key
 *      column from the catalog entry's expressed derivation (`keyFrom`) when
 *      the constructor does not carry it — `tf_bot_infos.id` from `user_id`,
 *      `tf_saved_star_gifts.id` from the nested `gift.id`. A per-row check
 *      cannot tell "the DDL under-declares this identity" from "this payload
 *      did not carry the key", so it guesses — and it guesses WRONG on both of
 *      those healthy tables. `MirrorDerivedKeyPlacesRowTest` proves that path.
 *   2. It fired INSIDE `placeRow()`, which `write()` guards only against
 *      `QueryException`. A `MirrorSchemaException` ESCAPES the loop and aborts
 *      every remaining row in the batch. A guard that kills ingest is strictly
 *      worse than the silent drop it was meant to surface.
 *
 * The static half of the question — "does the shipped DDL under-declare any
 * catalogued table's identity?" — is a fact about the CATALOG and the
 * MIGRATIONS, not about one payload, and it is checked there, in
 * `tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php`.
 *
 * Every test here runs the REAL shipped migrations through
 * `ShippedStoreSchema::capsuleFor()` — never a transcribed DDL, because a
 * transcription is a second copy of the thing that drifts.
 */
final class MirrorFactWriterUnplaceableKeyDegradesTest extends TestCase
{
    /**
     * Channel-participants migration. It ships
     * `tf_channel_participants.primary(['account_id','channel_id','user_id'])`
     * while `channelParticipant` (TL) carries no `channel_id` — the coordinate
     * exists only in the enclosing `channels.channelParticipants` vector. So
     * this table GENUINELY cannot cover its live PK from a constructor payload,
     * which makes it the honest instance of the condition under test. It is
     * named and asserted as an open context gap by
     * `MirrorResolverKeyMatchesShippedDdlTest::test_channel_participants_channel_id_is_an_open_context_gap`.
     */
    private const CHANNEL_PARTICIPANTS_MIGRATION = __DIR__.'/../../src/Laravel/Migrations/2026_09_14_200031_create_tf_channel_participants_tables.php';

    /** Messages migration — ships a table whose PK every row fully carries. */
    private const MESSAGES_MIGRATION = __DIR__.'/../../src/Laravel/Migrations/2026_09_14_200010_create_tf_messages_tables.php';

    private const TL = __DIR__.'/../../schema/sources/TL_telegram_v227.tl';

    private const CATALOG = __DIR__.'/../../src/Schema/schema/mirror-catalog.json';

    /** A channelParticipant exactly as the wire decodes it: no `channel_id`. */
    private const PARTICIPANT_PAYLOAD = [
        '_' => 'channelParticipant',
        'user_id' => 55,
        'date' => 1735689600,
        'via_request' => true,
    ];

    private const ACCOUNT = 7;

    /**
     * The degradation contract itself: the batch RETURNS.
     *
     * A row that cannot cover its live PK must cost that row and nothing else.
     * `write()` returns a result array — the guard under test is that this
     * return HAPPENS. A raise here, of any class, would propagate out of
     * `placeRow()` past `write()`'s `QueryException`-only handler and abort
     * every row queued behind this one.
     */
    public function test_a_row_that_cannot_cover_its_live_primary_key_does_not_abort_the_batch(): void
    {
        $previous = \Illuminate\Container\Container::getInstance();

        try {
            $db = ShippedStoreSchema::capsuleFor(self::CHANNEL_PARTICIPANTS_MIGRATION)->getConnection();
            $fact = $this->decompose('tf_channel_participants', self::PARTICIPANT_PAYLOAD);

            // Precondition, asserted rather than assumed: the key really is
            // unfillable from this payload, and the decomposer really does emit
            // the row anyway (it clues AND emits — the writer, not the
            // decomposer, is the last chance to degrade it gracefully).
            self::assertContains(
                "tf_channel_participants: keying column 'channel_id' missing from payload — cannot place the fact",
                $fact['clues'],
                'this fixture only proves anything if the key really is unfillable',
            );
            self::assertSame(
                ['account_id' => self::ACCOUNT, 'constructor' => 'channelParticipant', 'user_id' => 55, 'date' => 1735689600],
                $this->ownRow($fact, 'tf_channel_participants'),
                'the emitted row must genuinely lack the channel_id its live PK demands',
            );

            // The assertion: this call RETURNS. No exception of any class.
            $write = (new MirrorFactWriter)->write($db, $fact['rows']);

            self::assertSame(0, $write['inserted'], 'an unplaceable row must not be counted as inserted');
            self::assertSame(
                0,
                $db->table('tf_channel_participants')->count(),
                'no row may land for a fact whose identity is incomplete',
            );
            self::assertSame(
                [],
                $write['unmappedClues'],
                'an unplaceable key is a write clue, not an unmapped-column clue',
            );
        } finally {
            ShippedStoreSchema::restoreFacadeApplication($previous);
        }
    }

    /**
     * The two failure modes the guard must not have, asserted as ONE property:
     * a row that cannot place is reported as a CLUE, and the rows queued behind
     * it in the same batch still land.
     *
     * The batch is built by hand rather than decomposed so the survivor is a
     * row the shipped DDL fully satisfies. That is the whole point: a guard
     * that raises would take this row down with the bad one, turning one
     * unplaceable fact into a poisoned batch — which is a strictly worse
     * outcome than the per-row clue the old path already produced.
     *
     * The survivor is `tf_messages_reply_markup_rows`
     * (primary(['account_id','id','position'])), which carries no FK to
     * `telegram_accounts`, so this test measures the KEY behaviour and nothing
     * else.
     */
    public function test_an_unplaceable_row_is_reported_as_a_clue_and_later_rows_still_land(): void
    {
        $previous = \Illuminate\Container\Container::getInstance();

        try {
            $db = ShippedStoreSchema::capsuleFor(
                self::CHANNEL_PARTICIPANTS_MIGRATION,
                self::MESSAGES_MIGRATION,
            )->getConnection();

            $write = (new MirrorFactWriter)->write($db, [
                ['table' => 'tf_channel_participants', 'row' => ['account_id' => self::ACCOUNT, 'constructor' => 'channelParticipant', 'user_id' => 55]],
                ['table' => 'tf_messages_reply_markup_rows', 'row' => ['account_id' => 1, 'id' => 5, 'position' => 0, 'constructor' => 'keyboardButtonRow']],
            ]);

            self::assertSame(
                1,
                $write['inserted'],
                'the correctly-keyed row queued behind the unplaceable one must still place',
            );
            self::assertSame(
                1,
                $db->table('tf_messages_reply_markup_rows')->count(),
                'the surviving row must actually be in the table, not merely counted',
            );
            self::assertCount(
                1,
                $write['fkClues'],
                'the unplaceable row must degrade to exactly one per-row clue',
            );
            self::assertStringContainsString(
                'tf_channel_participants',
                $write['fkClues'][0],
                'the clue must name the row that could not place',
            );
        } finally {
            ShippedStoreSchema::restoreFacadeApplication($previous);
        }
    }

    /**
     * The upsert still converges on redelivery — the writer's one
     * non-negotiable property, which no guard may cost it.
     *
     * The bus is at-least-once, so the same fact arriving twice MUST land once.
     * A guard that fired on the second delivery would convert an ordinary
     * redelivery into an abort, which is the opposite of what this file wants.
     */
    public function test_redelivery_of_a_correctly_keyed_fact_still_converges(): void
    {
        $previous = \Illuminate\Container\Container::getInstance();

        try {
            $db = ShippedStoreSchema::capsuleFor(self::MESSAGES_MIGRATION)->getConnection();
            $row = [
                'table' => 'tf_messages_reply_markup_rows',
                'row' => ['account_id' => 1, 'id' => 5, 'position' => 0, 'constructor' => 'keyboardButtonRow'],
            ];

            $write = (new MirrorFactWriter)->write($db, [$row, $row]);

            self::assertSame(2, $write['inserted'], 'both deliveries must be processed');
            self::assertSame([], $write['fkClues'], 'a converged redelivery must report no clue');
            self::assertSame(
                1,
                $db->table('tf_messages_reply_markup_rows')->count(),
                'the same fact twice must converge on one row, not abort or duplicate',
            );
        } finally {
            ShippedStoreSchema::restoreFacadeApplication($previous);
        }
    }

    /**
     * The healthy derived-key tables still place under their derived key, i.e.
     * a row that does NOT carry its PK column under its own name is NORMAL.
     *
     * This is the exact pair the removed guard false-fired on. Both ship
     * `primary(['account_id','id'])` while neither constructor carries `id`;
     * `MirrorFactDecomposer::keyValue()` supplies it from the entry's `keyFrom`
     * derivation. `MirrorDerivedKeyPlacesRowTest` proves the derivation itself,
     * so what is asserted here is only the writer-level consequence: the write
     * path places them and reports NOTHING. That is the contract a per-row PK
     * guard cannot hold without breaking these two tables.
     */
    public function test_a_key_supplied_by_a_derived_path_places_and_reports_nothing(): void
    {
        $previous = \Illuminate\Container\Container::getInstance();

        try {
            $db = ShippedStoreSchema::capsuleFor(
                __DIR__.'/../../src/Laravel/Migrations/2026_09_14_200041_create_tf_bots_tables.php',
            )->getConnection();

            $fact = $this->decompose('tf_bot_infos', [
                '_' => 'botInfo',
                'user_id' => 777123,
                'has_preview_medias' => true,
                'description' => 'a bot',
            ]);

            self::assertSame(
                [],
                array_values(array_filter(
                    $fact['clues'],
                    static fn (string $c): bool => str_contains($c, 'keying column'),
                )),
                'a derived key must not raise a keying clue',
            );

            $write = (new MirrorFactWriter)->write($db, $fact['rows']);

            self::assertSame([], $write['fkClues'], 'a derived-key row must place with no write clue');
            self::assertSame([], $write['unmappedClues'], 'a derived-key row must place with no unmapped clue');

            $row = $db->table('tf_bot_infos')->where('account_id', self::ACCOUNT)->first();
            self::assertNotNull($row, 'the derived-key row must be present');
            self::assertSame(777123, (int) $row->id, 'the key must carry the value the wire supplied');
        } finally {
            ShippedStoreSchema::restoreFacadeApplication($previous);
        }
    }

    /**
     * Run the real resolver + decomposer for one table and report the fact.
     *
     * @param  array<string, mixed>  $payload
     * @return array{rows: list<array{table: string, row: array<string, int|string|null>}>, clues: list<string>}
     */
    private function decompose(string $tfName, array $payload): array
    {
        $scheme = TlParser::parseFile(self::TL);
        $catalog = MirrorCatalog::load(self::CATALOG, $scheme);
        $resolver = new MirrorTableResolver($catalog, $scheme);

        return (new MirrorFactDecomposer($resolver, $catalog))->decompose($tfName, self::ACCOUNT, $payload);
    }

    /**
     * The row the decomposer emitted for exactly one table, or null.
     *
     * @param  array{rows: list<array{table: string, row: array<string, int|string|null>}>, clues: list<string>}  $fact
     * @return array<string, int|string|null>|null
     */
    private function ownRow(array $fact, string $tfName): ?array
    {
        foreach ($fact['rows'] as $candidate) {
            if ($candidate['table'] === $tfName) {
                return $candidate['row'];
            }
        }

        return null;
    }
}