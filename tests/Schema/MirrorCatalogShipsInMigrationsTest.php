<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Schema;

use MeRezaRezaei\Teleframe\Schema\Generator\TlParser;
use MeRezaRezaei\Teleframe\Schema\Mirror\MirrorCatalog;
use MeRezaRezaei\Teleframe\Schema\Mirror\MirrorTableResolver;
use PHPUnit\Framework\TestCase;

/**
 * Cycle 31 gate: the mirror catalog and the shipped migration set must agree
 * on table NAMES.
 *
 * `src/Schema/schema/mirror-catalog.json` is the curated, hand-owned source
 * of truth for what a TL constructor persists into: `MirrorCatalog::tableForCtor()`
 * resolves a decoded payload ctor straight to a `tf_*` table name, and
 * `MirrorTableResolver` then resolves that name to a DDL graph. Nothing on
 * that path checks that the resolved table is ever CREATED.
 *
 * The failure this catches: a clean `php artisan migrate` returns green, and
 * the first live update carrying a Reaction / ForumTopic / StoryItem /
 * Wallpaper / MessageEntity / MessageMedia / MessageAction / DialogFilter /
 * SavedReactionTag row dies at runtime with a no-such-table error on a host
 * that was told the install succeeded. No migrate-time signal, no startup
 * signal — only the first write.
 *
 * Before this test the catalog declared 36 top-level tables and only 27 had
 * a `Schema::create` anywhere in the shipped set; the nine missing ones were
 * only discoverable by reading both files by hand.
 */
final class MirrorCatalogShipsInMigrationsTest extends TestCase
{
    /** Repo root — this suite is filesystem-only, no Laravel boot needed. */
    private const PACKAGE_ROOT = __DIR__.'/../..';

    private const CATALOG = self::PACKAGE_ROOT.'/src/Schema/schema/mirror-catalog.json';

    private const SHIP_DIR = self::PACKAGE_ROOT.'/src/Laravel/Migrations';

    /**
     * The nine catalog tables no shipped migration created before this cycle.
     * Listed explicitly so the key-shape assertion stays scoped to the gap
     * this cycle closed rather than growing to cover unrelated divergences.
     *
     * @var list<string>
     */
    private const GAP_TABLES = [
        'tf_dialog_filters',
        'tf_forum_topics',
        'tf_message_actions',
        'tf_message_entities',
        'tf_message_medias',
        'tf_reactions',
        'tf_saved_reaction_tags',
        'tf_story_items',
        'tf_wallpapers',
    ];

    /**
     * Every top-level table the catalog declares must be created by a
     * `Schema::create` in the shipped migration set, by EXACT name.
     *
     * The comparison is exact on purpose. The singular/plural split
     * (`tf_message_entities` in the catalog vs `tf_messages_entities` in the
     * message-scoped child migration) is NOT a spelling variant of one
     * table: the catalog parents are context-free, keyed on a synthetic id
     * (`message_entity_id`, `reaction_id`, `saved_reaction_tag_id`,
     * `message_action_id`), while the `tf_messages_*` tables are positioned
     * children of `tf_messages` keyed (account_id, id, position). Renaming
     * one into the other would silently repoint the resolver at the wrong
     * primary key, so the gap is closed by CREATING the catalog tables, not
     * by reconciling names.
     */
    public function test_every_catalog_table_is_created_by_a_shipped_migration(): void
    {
        $catalogTables = $this->catalogTables();
        $shippedTables = $this->shippedTables();

        self::assertNotEmpty($catalogTables, 'mirror-catalog.json declares no tables — the catalog path moved?');
        self::assertNotEmpty($shippedTables, 'no Schema::create found in src/Laravel/Migrations');

        $missing = array_values(array_diff($catalogTables, $shippedTables));
        sort($missing);

        self::assertSame(
            [],
            $missing,
            sprintf(
                "mirror-catalog.json declares %d table(s) that no shipped migration creates: %s.\n"
                .'These resolve to a table name at write time (MirrorCatalog::tableForCtor) and then fail on insert.',
                count($missing),
                $missing === [] ? 'none' : implode(', ', $missing),
            ),
        );
    }

    /**
     * A shipped table under the catalog's exact name must be the SAME table
     * the resolver will write to: same primary key.
     *
     * This is the assertion the singular/plural trap actually needs. The
     * catalog parent `tf_message_entities` and the message-scoped child
     * `tf_messages_entities` are different tables — one is context-free and
     * keyed on a synthetic `message_entity_id`, the other is a positioned
     * child of `tf_messages` keyed (account_id, id, position). A name-only
     * check cannot tell them apart, and reconciling them by renaming would
     * repoint the writer at the wrong key and fail on every insert. Pinning
     * the key shape makes that rename impossible to do by accident.
     *
     * Scoped to the tables this cycle closed the gap on. Four PRE-EXISTING
     * catalog tables already ship under the catalog name with a DIFFERENT
     * primary key than MirrorTableResolver derives. Only one of them was a
     * key-NAMING bug and is fixed: tf_business_chat_links, where the
     * resolver fabricated `business_chat_link_id` because the real
     * constructor param `link` does not end in `_id`. The catalog now
     * declares `"key": ["link"]` explicitly.
     *
     * The other three are NOT naming bugs and no rename or ALTER fixes them,
     * because the value does not exist on the wire: tf_bot_infos and
     * tf_saved_star_gifts ship a designer key (`id`, derived from a nested
     * `StarGift.id` / the bot's `user_id`) while the constructor carries
     * neither; tf_channel_participants ships a stricter key than the
     * constructor supplies, needing a `channel_id` that exists only in the
     * enclosing `channels.channelParticipant.chats` context. Those need
     * key DERIVATION, not a DDL change, and are pinned by name in
     * MirrorResolverKeyMatchesShippedDdlTest so the class cannot grow
     * silently. They are deliberately not asserted as regressions here.
     */
    public function test_gap_tables_ship_with_the_key_the_resolver_writes(): void
    {
        $scheme = TlParser::parseFile(self::PACKAGE_ROOT.'/schema/sources/TL_telegram_v227.tl');
        $catalog = MirrorCatalog::load(self::CATALOG, $scheme);
        $resolver = new MirrorTableResolver($catalog, $scheme);

        $shipped = $this->shippedPrimaryKeys();

        $mismatched = [];
        foreach ($resolver->resolveAll(self::GAP_TABLES) as $table) {
            $expected = array_merge(['account_id'], $table->keyColumns);
            if ($table->positioned) {
                $expected[] = 'position';
            }
            if (! isset($shipped[$table->tfName])) {
                $mismatched[$table->tfName] = ['expected' => $expected, 'shipped' => null];

                continue;
            }
            if ($shipped[$table->tfName] !== $expected) {
                $mismatched[$table->tfName] = ['expected' => $expected, 'shipped' => $shipped[$table->tfName]];
            }
        }

        self::assertSame(
            [],
            $mismatched,
            'gap table(s) ship with a primary key that is not the one MirrorTableResolver writes: '
            .json_encode($mismatched),
        );
    }

    /**
     * Every table name passed to `Schema::create(...)` in the shipped set,
     * mapped to the column list of its `$table->primary([...])` (empty when
     * the block declares no composite primary).
     *
     * @return array<string, list<string>>
     */
    private function shippedPrimaryKeys(): array
    {
        $keys = [];
        foreach (glob(self::SHIP_DIR.'/*.php') ?: [] as $file) {
            $body = (string) file_get_contents($file);
            $offset = 0;
            while (($start = strpos($body, "Schema::create('", $offset)) !== false) {
                $start += strlen("Schema::create('");
                $end = strpos($body, "'", $start);
                if ($end === false) {
                    break;
                }
                $name = substr($body, $start, $end - $start);
                $offset = $end;

                $blockEnd = strpos($body, "Schema::create('", $offset);
                $block = $blockEnd === false ? substr($body, $offset) : substr($body, $offset, $blockEnd - $offset);

                $keys[$name] = $this->primaryKeyColumns($block);
            }
        }

        return $keys;
    }

    /**
     * @return list<string>
     */
    private function primaryKeyColumns(string $block): array
    {
        $marker = '$table->primary(';
        $start = strpos($block, $marker);
        if ($start === false) {
            return [];
        }
        $start += strlen($marker);
        $open = strpos($block, '[', $start);
        $end = strpos($block, ']', $open === false ? $start : $open);
        if ($open === false || $end === false) {
            return [];
        }

        $cols = [];
        foreach (explode(',', substr($block, $open + 1, $end - $open - 1)) as $raw) {
            $col = trim(trim($raw), "'\"");
            if ($col !== '') {
                $cols[] = $col;
            }
        }

        return $cols;
    }

    /**
     * Top-level table names declared by the catalog (the JSON object keys).
     *
     * @return list<string>
     */
    private function catalogTables(): array
    {
        $raw = file_get_contents(self::CATALOG);
        self::assertIsString($raw, 'cannot read '.self::CATALOG);

        $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($decoded, 'mirror-catalog.json must decode to an object of table => entry');

        $names = array_map('strval', array_keys($decoded));
        sort($names);

        return $names;
    }

    /**
     * Every table name passed to `Schema::create(...)` in the shipped set.
     *
     * Regex-free scan: every call site in this repo spells the argument
     * `Schema::create('<table>', function (Blueprint $table) {`, so the
     * literal marker plus the next quote delimits the name exactly.
     *
     * @return list<string>
     */
    private function shippedTables(): array
    {
        $files = glob(self::SHIP_DIR.'/*.php') ?: [];
        self::assertNotEmpty($files, 'no shipped migrations found in '.self::SHIP_DIR);

        $tables = [];
        foreach ($files as $file) {
            $body = (string) file_get_contents($file);
            $offset = 0;
            while (($start = strpos($body, "Schema::create('", $offset)) !== false) {
                $start += strlen("Schema::create('");
                $end = strpos($body, "'", $start);
                if ($end === false) {
                    break;
                }
                $tables[substr($body, $start, $end - $start)] = true;
                $offset = $end;
            }
        }

        $names = array_keys($tables);
        sort($names);

        return $names;
    }
}
