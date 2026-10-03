<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Schema;

use Illuminate\Database\QueryException;
use MeRezaRezaei\Teleframe\Laravel\SchemaArtifacts;
use MeRezaRezaei\Teleframe\Schema\Generator\TlParser;
use MeRezaRezaei\Teleframe\Schema\Mirror\MirrorCatalog;
use MeRezaRezaei\Teleframe\Schema\Mirror\MirrorFactDecomposer;
use MeRezaRezaei\Teleframe\Schema\Mirror\MirrorFactWriter;
use MeRezaRezaei\Teleframe\Schema\Mirror\MirrorTableResolver;
use MeRezaRezaei\Teleframe\Tests\Store\ShippedStoreSchema;
use PHPUnit\Framework\TestCase;

/**
 * `tf_chats_access_hash` — the `access_hash` a CHANNEL carries, stored.
 *
 * THE DEFECT. `Chat` (TL 48) is a five-constructor union: `chatEmpty`,
 * `chat`, `chatForbidden`, `channel`, `channelForbidden`
 * (schema/sources/api.tl:101-105). `access_hash` is NOT one of their shared
 * facts — `channel` carries it as `access_hash:flags.13?long` and
 * `channelForbidden` as an ungated `access_hash:long`, while the three `chat*`
 * constructors do not carry it at all. The catalog therefore admits the
 * `channel` ctor on `tf_chats` (mirror-catalog.json `tf_chats.ctors`) while
 * having nowhere to put the one fact a channel uniquely has: its
 * `children` were `migrated_to` / `admin_rights` / `default_banned_rights`,
 * and none of those is a hash. The `access_hash` column that DOES exist is on
 * `tf_chats_migrated_to` (`2026_09_14_200002_create_tf_chats_tables.php:89`) —
 * a different table, an `FK→InputChannel` reference, not a hash store.
 *
 * `mirrorPeerLookup()` (`src/Laravel/Console/BackfillCommand.php:322-334`)
 * resolved a negative peer id — a channel — against `tf_channels`, and
 * `tf_channels` is NOT a catalog table (`'tf_channels' in mirror-catalog.json`
 * → false) that nothing in `src/` writes. So the read could only ever miss,
 * and the operator's real account was refused `peer_without_access_hash` for
 * `--peer=1232026269` after a live `--discover` had already stored 157 chats,
 * 91 users and 103 dialogs. The last blocked peer type was blocked by a table
 * that does not exist in the model.
 *
 * The fix is a real 1:1 child table, mirroring `tf_users_access_hash`
 * (`2026_09_14_200001_create_tf_users_tables.php:104-107`) exactly: catalog
 * child entry `["access_hash","BIGINT NOT NULL"]` on `tf_chats`, which
 * `MirrorTableResolver::resolveChildField()` materialises as
 * `tf_chats_access_hash` (`{$parentTf}_{$fieldName}`).
 *
 * THE COLUMN IS A SIGNED bigInteger BECAUSE THE VALUE IS A TL `long`, NOT
 * `bytes`. Measured over 200 000 random TL `long`s decoded with `unpack('P')`,
 * 50.0% came out negative, so the signed 64-bit column is correct; hex/TEXT
 * would be wrong twice over — a string compare per lookup, and an index that
 * no longer matches the way `tf_users_access_hash` matches. The negative
 * literal asserted below is exactly that case, and it is asserted as a VALUE:
 * a count-only assertion would pass against a table holding zero rows.
 *
 * The DDL is EXECUTED, never transcribed: `ShippedStoreSchema::capsuleFor()`
 * runs the real shipped migration files, so a column added or dropped in the
 * dial moves this assertion with it. The row asserted here is the row the REAL
 * decomposer produces for a REAL `channel` payload — read out of
 * `MirrorFactDecomposer::decompose()`, not re-typed from the TL definition.
 *
 * Provenance: src/Schema/schema/mirror-catalog.json (`tf_chats` children →
 * `["access_hash","BIGINT NOT NULL"]`);
 * src/Schema/Mirror/MirrorTableResolver.php:224 (`{$parentTf}_{$fieldName}`);
 * src/Laravel/Migrations/2026_09_29_000400_create_tf_chats_access_hash_table.php;
 * src/Laravel/Console/BackfillCommand.php:322-334 (`mirrorPeerLookup`);
 * schema/sources/api.tl:102,105 (`channel#d49f34c6 access_hash:flags.13?long`,
 * `channelForbidden#17d493d5 access_hash:long`);
 * docs/superpowers/specs/2026-09-11-telegram-mirror-schema-nf5-design.md:56,:384
 * (all five Chat ctors belong to `tf_chats`; `tf_channels` appears nowhere).
 */
final class ChatAccessHashChildPlacesRowTest extends TestCase
{
    private const PACKAGE_ROOT = __DIR__.'/../..';

    /**
     * The shipped migrations this row needs: the `tf_chats` domain (which also
     * creates `tf_chats_migrated_to`, the FK column that is NOT a hash store)
     * and the access-hash child added for this defect.
     */
    private const MIGRATIONS = [
        '2026_09_14_200002_create_tf_chats_tables.php',
        '2026_09_29_000400_create_tf_chats_access_hash_table.php',
    ];

    private const ACCOUNT = 7;

    /**
     * A negative channel id, as Telegram assigns: 100-prefixed.
     */
    private const CHANNEL_ID = -1001232026269;

    /**
     * A REAL negative TL `long` — the class of value `tf_chats_access_hash`
     * must hold losslessly. 50% of TL longs decode negative, so a signed
     * 64-bit column is not a nicety here; it is the type.
     */
    private const ACCESS_HASH = -7424575095435594625;

    /**
     * A `channel` payload exactly as the wire decodes it, carrying the one
     * fact only this ctor has.
     *
     * The other four ctors of `Chat` do not carry `access_hash` at all, which
     * is precisely why it is a flag-gated child table rather than a base
     * column: a base column would have to be nullable on four of the five
     * ctors, and `MirrorCatalog::assertEntryInvariants()` bans the nullable
     * shape outright.
     *
     * @var array<string, mixed>
     */
    private const CHANNEL_PAYLOAD = [
        '_' => 'channel',
        'flags' => 8192, // flags.13 = access_hash present
        'flags2' => 0,
        'id' => self::CHANNEL_ID,
        'access_hash' => self::ACCESS_HASH,
        'title' => 'a megagroup',
        'photo' => ['_' => 'chatPhotoEmpty'],
        'date' => 1735689600,
        'participants_count' => 4242,
    ];

    public function test_a_channel_payload_places_its_access_hash_value(): void
    {
        $capsule = ShippedStoreSchema::capsuleFor(...$this->migrationPaths());
        $db = $capsule->getConnection();
        [$resolver, $catalog] = $this->pipeline();

        $result = (new MirrorFactDecomposer($resolver, $catalog))->decompose('tf_chats', self::ACCOUNT, self::CHANNEL_PAYLOAD);
        $written = (new MirrorFactWriter)->write($db, $result['rows']);

        self::assertSame(
            count($result['rows']),
            $written['inserted'],
            'a decomposed row did not land — a raise on the access-hash child aborts the write: '
            .implode(', ', array_column($result['rows'], 'table')).' | fkClues: '.json_encode($written['fkClues']),
        );
        self::assertSame([], $written['unmappedClues'], 'a column the shipped DDL does not have is a modelling gap, not a green write');

        // THE VALUE, not the row count. A count assertion alone would pass
        // against a table holding zero rows, and would pass against a column
        // that stored 0 — which is exactly the value that means "Telegram has
        // not told us", the defect `BackfillCommand::usableHash()` rejects.
        $row = $db->table('tf_chats_access_hash')->where('account_id', self::ACCOUNT)->first();

        self::assertNotNull($row, 'tf_chats_access_hash holds no row for the mirrored channel — the hash cannot resolve a --peer');
        self::assertSame(
            self::ACCESS_HASH,
            (int) $row->access_hash,
            'the signed negative TL long did not survive the round trip losslessly; an unsigned or TEXT column would have failed here',
        );
        self::assertSame(self::CHANNEL_ID, (int) $row->id, 'the child row must carry the PARENT key, so --peer=<id> finds it');
        self::assertNotSame(0, (int) $row->access_hash, 'a zero hash is Telegram\'s "unknown", and looks resolved — worse than absent');
    }

    /**
     * THE RED PROOF, as a control rather than a recollection.
     *
     * The SAME decomposer, writer and payload, against a schema built from the
     * shipped set WITHOUT the access-hash table, raises `no such table` — out
     * of `MirrorFactWriter::write()`. That is what the ingest path did before
     * the migration existed, on a host whose `php artisan migrate` had returned
     * green, and it is why `--peer=<channel>` was refused with the hash
     * genuinely nowhere to be found.
     */
    public function test_without_the_shipped_table_the_same_row_raises_no_such_table(): void
    {
        $without = array_values(array_filter(
            $this->migrationPaths(),
            static fn (string $p): bool => ! str_contains($p, 'access_hash'),
        ));
        self::assertNotSame([], $without, 'the control must still build a real shipped schema');

        $capsule = ShippedStoreSchema::capsuleFor(...$without);
        $db = $capsule->getConnection();
        [$resolver, $catalog] = $this->pipeline();

        $result = (new MirrorFactDecomposer($resolver, $catalog))->decompose('tf_chats', self::ACCOUNT, self::CHANNEL_PAYLOAD);

        // Guard: the control is only meaningful if the decomposer really does
        // emit the row. Without this, a green control would prove nothing.
        self::assertContains(
            'tf_chats_access_hash',
            array_column($result['rows'], 'table'),
            'the decomposer no longer produces a tf_chats_access_hash row — this control and its migration are stale',
        );

        $this->expectException(QueryException::class);
        $this->expectExceptionMessageMatches('/tf_chats_access_hash/');

        (new MirrorFactWriter)->write($db, $result['rows']);
    }

    /**
     * A ctor that does NOT carry `access_hash` must place no hash row — not a
     * zero row, not a defaulted row. Row existence = fact existence, so a
     * basic group correctly stays absent from the hash store.
     */
    public function test_a_chat_ctor_without_the_fact_places_no_hash_row(): void
    {
        $capsule = ShippedStoreSchema::capsuleFor(...$this->migrationPaths());
        $db = $capsule->getConnection();
        [$resolver, $catalog] = $this->pipeline();

        $result = (new MirrorFactDecomposer($resolver, $catalog))->decompose('tf_chats', self::ACCOUNT, [
            '_' => 'chat',
            'flags' => 0,
            'id' => -555000111,
            'title' => 'a basic group',
            'photo' => ['_' => 'chatPhotoEmpty'],
            'participants_count' => 12,
            'date' => 1735689600,
            'version' => 1,
        ]);
        (new MirrorFactWriter)->write($db, $result['rows']);

        self::assertSame(
            0,
            (int) $db->table('tf_chats_access_hash')->where('account_id', self::ACCOUNT)->count(),
            'a chat ctor carries no access_hash on the wire — a row here would claim a hash nobody was told',
        );
    }

    /**
     * THE CATALOG'S OWN VALIDATION, run by the tool that owns the rule.
     *
     * `MirrorCatalog::load()` is the real entry point: it runs
     * `MirrorCtorSplitter`, then `assertEntryInvariants()` per entry (which
     * calls `assertNestedSources()`) and `assertInvariants()` over the whole
     * graph, resolving every declaration against the TL scheme. A malformed
     * edge fails HERE — at the tool that enforces it — rather than at a probe
     * that would pass on a table nobody had written to yet.
     */
    public function test_the_catalog_accepts_the_new_child_entry_through_its_own_validation(): void
    {
        [$resolver, $catalog] = $this->pipeline();

        self::assertSame(
            ['access_hash', 'BIGINT NOT NULL'],
            $catalog->table('tf_chats')->children[0],
            'the catalogued edge no longer reads as the access-hash child the migration creates',
        );

        $resolved = $resolver->resolveAll(['tf_chats']);
        self::assertCount(1, $resolved, 'resolveAll() did not return the one parent asked for');
        $chats = $resolved[0];
        $childNames = array_map(static fn ($c): string => $c->tfName, $chats->children);

        self::assertContains(
            'tf_chats_access_hash',
            $childNames,
            'MirrorTableResolver must synthesize the child name the migration creates, or the write path and the DDL disagree',
        );

        $child = null;
        foreach ($chats->children as $candidate) {
            if ($candidate->tfName === 'tf_chats_access_hash') {
                $child = $candidate;
            }
        }

        self::assertNotNull($child, 'the resolved child table vanished between the two assertions above');
        self::assertSame(
            ['id'],
            $child->keyColumns,
            'the child keys on the PARENT key — tf_chats is keyed on `id`, exactly as tf_users is',
        );
        self::assertSame(
            ['account_id', 'id', 'access_hash'],
            array_map(static fn ($c): string => $c->name, $child->columns),
            'the resolved child columns must be the scoping key, the parent FK, and the signed hash — in the order tf_users_access_hash ships',
        );
    }

    /**
     * @return list<string>
     */
    private function migrationPaths(): array
    {
        return array_map(
            static fn (string $name): string => self::PACKAGE_ROOT.'/src/Laravel/Migrations/'.$name,
            self::MIGRATIONS,
        );
    }

    /**
     * The REAL catalog + TL scheme, resolved through the shipped artifact
     * paths — not a fixture, so the test tracks the wire the package ships.
     *
     * @return array{0: MirrorTableResolver, 1: MirrorCatalog}
     */
    private function pipeline(): array
    {
        $scheme = TlParser::parseFile(SchemaArtifacts::tl());
        $catalog = MirrorCatalog::load(SchemaArtifacts::catalog(), $scheme);

        return [new MirrorTableResolver($catalog, $scheme), $catalog];
    }
}
