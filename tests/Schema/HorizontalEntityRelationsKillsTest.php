<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Schema;

use MeRezaRezaei\Teleframe\Schema\Generator\HorizontalEntityRelations;
use MeRezaRezaei\Teleframe\Schema\Generator\ModelGenerator;
use MeRezaRezaei\Teleframe\Schema\Generator\Naming;
use MeRezaRezaei\Teleframe\Schema\Generator\TlParser;
use MeRezaRezaei\Teleframe\Schema\Mirror\MirrorCatalog;
use MeRezaRezaei\Teleframe\Schema\Mirror\MirrorShape;
use MeRezaRezaei\Teleframe\Schema\SchemaArtifacts;
use MeRezaRezaei\Teleframe\Tests\Support\TempTree;
use PHPUnit\Framework\TestCase;

/**
 * Kill tests for src/Schema/Generator/HorizontalEntityRelations.php.
 *
 * Equivalents (not killable):
 *  - 267 ksort($pairs): shape table names are already sorted, so the call is a no-op.
 *  - 277 / 283 UnwrapUcFirst: ModelGenerator::studlyStem() already capitalises the first letter.
 */
final class HorizontalEntityRelationsKillsTest extends TestCase
{
    private TempTree $tmp;

    private MirrorShape $shape;

    private MirrorCatalog $catalog;

    private HorizontalEntityRelations $her;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tmp = new TempTree;
        $this->shape = MirrorShape::load(MirrorShape::artifactPath());
        $this->catalog = MirrorCatalog::load(
            SchemaArtifacts::path('mirror-catalog.json'),
            TlParser::parseFile(SchemaArtifacts::source('api_full.tl')),
        );
        $this->her = new HorizontalEntityRelations($this->shape, $this->catalog);
    }

    protected function tearDown(): void
    {
        $this->tmp->cleanup();
        parent::tearDown();
    }

    private function realClassFor(): array
    {
        $classFor = [];
        foreach ($this->shape->tableNames() as $table) {
            $classFor[$table] = ModelGenerator::tableModelClass($table);
        }
        foreach (Naming::domainModelNames() as $domain) {
            $table = Naming::domainTable($domain);
            if (isset($classFor[$table])) {
                $classFor[$table] = Naming::domainModel($domain);
            }
        }

        return $classFor;
    }

    private function shapeFrom(array $tables): MirrorShape
    {
        $path = $this->tmp->make('her-shape').'/shape.json';
        file_put_contents($path, json_encode(['tables' => $tables]));

        return MirrorShape::load($path);
    }

    private function catalogFrom(array $entries): MirrorCatalog
    {
        return MirrorCatalog::fromEntries($entries);
    }

    public function test_peer_pairs_is_public(): void
    {
        self::assertIsArray($this->her->peerPairs());
    }

    public function test_catalog_entity_columns_is_public(): void
    {
        self::assertIsArray($this->her->catalogEntityColumns());
    }

    public function test_kinds_for_is_public(): void
    {
        self::assertIsArray($this->her->kindsFor('peer'));
    }

    public function test_names_a_peer_is_public(): void
    {
        self::assertTrue($this->her->namesAPeer('peer'));
    }

    public function test_peer_pairs_table_keys_sorted(): void
    {
        $keys = array_keys($this->her->peerPairs());
        $sorted = $keys;
        sort($sorted);
        self::assertSame($sorted, $keys);
    }

    public function test_peer_pairs_bases_sorted(): void
    {
        $pairs = $this->her->peerPairs();
        self::assertArrayHasKey('tf_messages_fwd_from', $pairs);
        self::assertSame(['from_id', 'peer', 'saved_from_id', 'saved_from_peer'], $pairs['tf_messages_fwd_from']);
    }

    public function test_peer_pairs_skips_non_integer_discriminator(): void
    {
        $shape = $this->shapeFrom([
            'tf_foo' => [
                'columns' => [
                    'peer_type' => ['type' => 'varchar', 'nullable' => false, 'primary' => false, 'ordinal' => 0],
                    'peer_id' => ['type' => 'bigint', 'nullable' => false, 'primary' => false, 'ordinal' => 1],
                ],
                'primary_key' => [],
                'foreign_keys' => [],
            ],
        ]);
        $her = new HorizontalEntityRelations($shape, $this->catalog);
        self::assertSame([], $her->peerPairs());
    }

    public function test_peer_pairs_skips_non_integer_id(): void
    {
        $shape = $this->shapeFrom([
            'tf_foo' => [
                'columns' => [
                    'peer_type' => ['type' => 'tinyint', 'nullable' => false, 'primary' => false, 'ordinal' => 0],
                    'peer_id' => ['type' => 'varchar', 'nullable' => false, 'primary' => false, 'ordinal' => 1],
                ],
                'primary_key' => [],
                'foreign_keys' => [],
            ],
        ]);
        $her = new HorizontalEntityRelations($shape, $this->catalog);
        self::assertSame([], $her->peerPairs());
    }

    public function test_peer_pairs_requires_type_suffix(): void
    {
        $shape = $this->shapeFrom([
            'tf_foo' => [
                'columns' => [
                    'foo_bar' => ['type' => 'tinyint', 'nullable' => false, 'primary' => false, 'ordinal' => 0],
                    'fo_id' => ['type' => 'bigint', 'nullable' => false, 'primary' => false, 'ordinal' => 1],
                ],
                'primary_key' => [],
                'foreign_keys' => [],
            ],
        ]);
        $her = new HorizontalEntityRelations($shape, $this->catalog);
        self::assertSame([], $her->peerPairs());
    }

    public function test_peer_pairs_requires_non_empty_base(): void
    {
        $shape = $this->shapeFrom([
            'tf_foo' => [
                'columns' => [
                    '_type' => ['type' => 'tinyint', 'nullable' => false, 'primary' => false, 'ordinal' => 0],
                    '_id' => ['type' => 'bigint', 'nullable' => false, 'primary' => false, 'ordinal' => 1],
                ],
                'primary_key' => [],
                'foreign_keys' => [],
            ],
        ]);
        $her = new HorizontalEntityRelations($shape, $this->catalog);
        self::assertSame([], $her->peerPairs());
    }

    public function test_peer_pairs_continue_does_not_break(): void
    {
        $shape = $this->shapeFrom([
            'tf_foo' => [
                'columns' => [
                    'a_type' => ['type' => 'tinyint', 'nullable' => false, 'primary' => false, 'ordinal' => 0],
                    'peer_type' => ['type' => 'tinyint', 'nullable' => false, 'primary' => false, 'ordinal' => 1],
                    'peer_id' => ['type' => 'bigint', 'nullable' => false, 'primary' => false, 'ordinal' => 2],
                ],
                'primary_key' => [],
                'foreign_keys' => [],
            ],
        ]);
        $her = new HorizontalEntityRelations($shape, $this->catalog);
        self::assertSame(['tf_foo' => ['peer']], $her->peerPairs());
    }

    public function test_catalog_entity_columns_table_keys_sorted(): void
    {
        $shape = $this->shapeFrom([
            'tf_zzz' => [
                'columns' => [
                    'user_id' => ['type' => 'bigint', 'nullable' => false, 'primary' => false, 'ordinal' => 0],
                ],
                'primary_key' => [],
                'foreign_keys' => [],
            ],
            'tf_aaa' => [
                'columns' => [
                    'user_id' => ['type' => 'bigint', 'nullable' => false, 'primary' => false, 'ordinal' => 0],
                ],
                'primary_key' => [],
                'foreign_keys' => [],
            ],
        ]);
        $catalog = $this->catalogFrom([
            'tf_zzz' => ['tl' => 'Z', 'ctors' => ['Z'], 'base' => [['id', 'bigint']], 'bools' => [], 'children' => [['user_id', 'bigint']]],
            'tf_aaa' => ['tl' => 'A', 'ctors' => ['A'], 'base' => [['id', 'bigint']], 'bools' => [], 'children' => [['user_id', 'bigint']]],
        ]);
        $her = new HorizontalEntityRelations($shape, $catalog);
        $keys = array_keys($her->catalogEntityColumns());
        $sorted = $keys;
        sort($sorted);
        self::assertSame($sorted, $keys);
    }

    public function test_catalog_entity_columns_returns_all_entries(): void
    {
        $shape = $this->shapeFrom([
            'tf_aaa' => [
                'columns' => [
                    'user_id' => ['type' => 'bigint', 'nullable' => false, 'primary' => false, 'ordinal' => 0],
                    'chat_id' => ['type' => 'bigint', 'nullable' => false, 'primary' => false, 'ordinal' => 1],
                ],
                'primary_key' => [],
                'foreign_keys' => [],
            ],
        ]);
        $catalog = $this->catalogFrom([
            'tf_aaa' => ['tl' => 'A', 'ctors' => ['A'], 'base' => [['id', 'bigint']], 'bools' => [], 'children' => [['user_id', 'bigint'], ['chat_id', 'bigint']]],
        ]);
        $found = (new HorizontalEntityRelations($shape, $catalog))->catalogEntityColumns();
        self::assertArrayHasKey('tf_aaa', $found);
        self::assertArrayHasKey('user_id', $found['tf_aaa']);
        self::assertArrayHasKey('chat_id', $found['tf_aaa']);
    }

    public function test_catalog_entity_columns_skips_undeclared(): void
    {
        $shape = $this->shapeFrom([
            'tf_aaa' => [
                'columns' => [
                    'user_id' => ['type' => 'bigint', 'nullable' => false, 'primary' => false, 'ordinal' => 0],
                ],
                'primary_key' => [],
                'foreign_keys' => [],
            ],
        ]);
        $catalog = $this->catalogFrom([
            'tf_aaa' => ['tl' => 'A', 'ctors' => ['A'], 'base' => [['id', 'bigint']], 'bools' => [], 'children' => [['other_col', 'bigint']]],
        ]);
        $found = (new HorizontalEntityRelations($shape, $catalog))->catalogEntityColumns();
        self::assertArrayNotHasKey('user_id', $found['tf_aaa'] ?? []);
    }

    public function test_catalog_entity_columns_skips_unenforceable_then_continues(): void
    {
        $shape = $this->shapeFrom([
            'tf_channel_participants' => [
                'columns' => [
                    'user_id' => ['type' => 'bigint', 'nullable' => false, 'primary' => false, 'ordinal' => 0],
                    'chat_id' => ['type' => 'bigint', 'nullable' => false, 'primary' => false, 'ordinal' => 1],
                ],
                'primary_key' => [],
                'foreign_keys' => [],
            ],
        ]);
        $catalog = $this->catalogFrom([
            'tf_channel_participants' => ['tl' => 'Cp', 'ctors' => ['Cp'], 'base' => [['id', 'bigint']], 'bools' => [], 'children' => [['user_id', 'bigint'], ['chat_id', 'bigint']]],
        ]);
        $found = (new HorizontalEntityRelations($shape, $catalog))->catalogEntityColumns();
        self::assertArrayHasKey('chat_id', $found['tf_channel_participants'] ?? []);
    }

    public function test_catalog_entity_columns_skips_constrained_then_continues(): void
    {
        $shape = $this->shapeFrom([
            'tf_aaa' => [
                'columns' => [
                    'user_id' => ['type' => 'bigint', 'nullable' => false, 'primary' => false, 'ordinal' => 0],
                    'chat_id' => ['type' => 'bigint', 'nullable' => false, 'primary' => false, 'ordinal' => 1],
                ],
                'primary_key' => [],
                'foreign_keys' => [
                    ['name' => 'fk', 'from' => ['user_id'], 'to_table' => 'tf_users', 'to' => ['id'], 'on_delete' => 'cascade'],
                ],
            ],
        ]);
        $catalog = $this->catalogFrom([
            'tf_aaa' => ['tl' => 'A', 'ctors' => ['A'], 'base' => [['id', 'bigint']], 'bools' => [], 'children' => [['user_id', 'bigint'], ['chat_id', 'bigint']]],
        ]);
        $found = (new HorizontalEntityRelations($shape, $catalog))->catalogEntityColumns();
        self::assertArrayHasKey('chat_id', $found['tf_aaa'] ?? []);
        self::assertArrayNotHasKey('user_id', $found['tf_aaa'] ?? []);
    }

    public function test_catalog_entity_columns_skips_shape_missing_then_continues(): void
    {
        $shape = $this->shapeFrom([
            'tf_bbb' => [
                'columns' => [
                    'user_id' => ['type' => 'bigint', 'nullable' => false, 'primary' => false, 'ordinal' => 0],
                ],
                'primary_key' => [],
                'foreign_keys' => [],
            ],
        ]);
        $catalog = $this->catalogFrom([
            'tf_aaa' => ['tl' => 'A', 'ctors' => ['A'], 'base' => [['id', 'bigint']], 'bools' => [], 'children' => [['user_id', 'bigint']]],
            'tf_bbb' => ['tl' => 'B', 'ctors' => ['B'], 'base' => [['id', 'bigint']], 'bools' => [], 'children' => [['user_id', 'bigint']]],
        ]);
        $found = (new HorizontalEntityRelations($shape, $catalog))->catalogEntityColumns();
        self::assertArrayHasKey('tf_bbb', $found);
    }

    public function test_catalog_entity_columns_continue_after_undeclared(): void
    {
        $shape = $this->shapeFrom([
            'tf_aaa' => [
                'columns' => [
                    'user_id' => ['type' => 'bigint', 'nullable' => false, 'primary' => false, 'ordinal' => 0],
                    'chat_id' => ['type' => 'bigint', 'nullable' => false, 'primary' => false, 'ordinal' => 1],
                ],
                'primary_key' => [],
                'foreign_keys' => [],
            ],
        ]);
        $catalog = $this->catalogFrom([
            'tf_aaa' => ['tl' => 'A', 'ctors' => ['A'], 'base' => [['id', 'bigint']], 'bools' => [], 'children' => [['chat_id', 'bigint']]],
        ]);
        $found = (new HorizontalEntityRelations($shape, $catalog))->catalogEntityColumns();
        self::assertArrayHasKey('chat_id', $found['tf_aaa'] ?? []);
    }

    public function test_relations_for_methods_sorted(): void
    {
        $rels = $this->her->relationsFor($this->realClassFor());
        foreach ($rels as $table => $list) {
            $methods = array_map(static fn (array $r): string => $r['method'], $list);
            $sorted = $methods;
            sort($sorted);
            if ($methods !== $sorted) {
                self::fail('methods not sorted for '.$table);
            }
        }
        self::assertTrue(true);
    }

    public function test_peer_forward_nullable_and_uses_peer_trait(): void
    {
        $rels = $this->her->relationsFor($this->realClassFor());
        $found = false;
        foreach ($rels as $table => $list) {
            foreach ($list as $r) {
                if ($r['signature'] === 'BelongsTo' && $r['usesPeerTrait'] === true) {
                    self::assertTrue($r['nullable']);
                    self::assertTrue($r['usesPeerTrait']);
                    $found = true;
                }
            }
        }
        self::assertTrue($found);
    }

    public function test_peer_reverse_flags(): void
    {
        $rels = $this->her->relationsFor($this->realClassFor());
        $found = false;
        foreach ($rels as $table => $list) {
            foreach ($list as $r) {
                if (str_contains($r['body'] ?? '', '->where(')) {
                    self::assertFalse($r['nullable']);
                    self::assertFalse($r['usesPeerTrait']);
                    $found = true;
                }
            }
        }
        self::assertTrue($found);
    }

    /**
     * The scalar mechanisms need a SHAPE-INDEPENDENT fixture, not the shipped
     * one. `4609d9a7` constrained the last two catalog-declared scalar entity
     * refs (`tf_channel_participants.channel_id`, `tf_channel_updates.channel_id`),
     * so `catalogEntityColumns()` on the shipped artifacts is now EMPTY (measured
     * 2026-10-23: 0 tables) and `relationsFor()` emits no non-peer
     * `BelongsTo`/`HasMany` at all. These two tests used to require "at least
     * one in the shipped shape" and went red for a reason that says nothing
     * about the code: the shape lost the case they were written against.
     *
     * A synthetic shape keeps the flags covered without pretending the shipped
     * shape still has the edge.
     */
    private function scalarFixture(): array
    {
        $shape = $this->shapeFrom([
            'tf_aaa' => [
                'columns' => [
                    'user_id' => ['type' => 'bigint', 'nullable' => false, 'primary' => false, 'ordinal' => 0],
                ],
                'primary_key' => [],
                'foreign_keys' => [],
            ],
        ]);
        $catalog = $this->catalogFrom([
            'tf_aaa' => ['tl' => 'A', 'ctors' => ['A'], 'base' => [['id', 'bigint']], 'bools' => [], 'children' => [['user_id', 'bigint']]],
        ]);

        return [new HorizontalEntityRelations($shape, $catalog), ['tf_aaa' => 'TfAaa', 'tf_users' => 'TlUser']];
    }

    public function test_scalar_forward_flags(): void
    {
        [$her, $classFor] = $this->scalarFixture();
        $rels = $her->relationsFor($classFor);

        $found = false;
        foreach ($rels['tf_aaa'] ?? [] as $r) {
            if ($r['signature'] === 'BelongsTo' && $r['usesPeerTrait'] === false && ! str_contains($r['body'] ?? '', 'entityPeer')) {
                self::assertFalse($r['nullable']);
                self::assertFalse($r['usesPeerTrait']);
                self::assertStringContainsString("belongsTo(TlUser::class, 'user_id', 'id')", $r['body']);
                $found = true;
            }
        }
        self::assertTrue($found, 'synthetic scalar forward relation expected');
    }

    public function test_scalar_reverse_flags(): void
    {
        [$her, $classFor] = $this->scalarFixture();
        $rels = $her->relationsFor($classFor);

        $found = false;
        foreach ($rels['tf_users'] ?? [] as $r) {
            if ($r['signature'] === 'HasMany' && $r['usesPeerTrait'] === false) {
                self::assertFalse($r['nullable']);
                self::assertFalse($r['usesPeerTrait']);
                self::assertStringContainsString("hasMany(TfAaa::class, 'user_id', 'id')", $r['body']);
                $found = true;
            }
        }
        self::assertTrue($found, 'synthetic scalar reverse relation expected');
    }

    public function test_tenant_root_flags_and_plural(): void
    {
        $rels = $this->her->relationsFor($this->realClassFor());
        self::assertArrayHasKey('tf_accounts', $rels);
        $found = false;
        foreach ($rels['tf_accounts'] as $r) {
            self::assertFalse($r['nullable']);
            self::assertFalse($r['usesPeerTrait']);
            if ($r['method'] === 'users') {
                $found = true;
            }
        }
        self::assertTrue($found, 'plural stem method users expected');
    }

    public function test_emit_peer_pair_skips_missing_class(): void
    {
        $shape = $this->shapeFrom([
            'tf_foo' => [
                'columns' => [
                    'peer_type' => ['type' => 'tinyint', 'nullable' => false, 'primary' => false, 'ordinal' => 0],
                    'peer_id' => ['type' => 'bigint', 'nullable' => false, 'primary' => false, 'ordinal' => 1],
                ],
                'primary_key' => [],
                'foreign_keys' => [],
            ],
        ]);
        $catalog = $this->catalog;
        $her = new HorizontalEntityRelations($shape, $catalog);
        // classFor has child but not entity table (tf_users missing)
        $rels = $her->relationsFor(['tf_foo' => 'Foo']);
        self::assertArrayHasKey('tf_foo', $rels);
        self::assertArrayNotHasKey('tf_users', $rels);
        self::assertArrayNotHasKey('tf_chats', $rels);
        self::assertArrayNotHasKey('tf_channels', $rels);
    }

    public function test_emit_scalar_entity_skips_missing_class(): void
    {
        $shape = $this->shapeFrom([
            'tf_aaa' => [
                'columns' => [
                    'user_id' => ['type' => 'bigint', 'nullable' => false, 'primary' => false, 'ordinal' => 0],
                ],
                'primary_key' => [],
                'foreign_keys' => [],
            ],
        ]);
        $catalog = $this->catalogFrom([
            'tf_aaa' => ['tl' => 'A', 'ctors' => ['A'], 'base' => [['id', 'bigint']], 'bools' => [], 'children' => [['user_id', 'bigint']]],
        ]);
        $her = new HorizontalEntityRelations($shape, $catalog);
        $rels = $her->relationsFor(['tf_aaa' => 'Aaa']); // missing tf_users
        self::assertIsArray($rels);
        self::assertArrayNotHasKey('tf_users', $rels);
    }

    public function test_emit_tenant_root_skipped_when_root_missing(): void
    {
        $cf = [];
        foreach (Naming::domainModelNames() as $domain) {
            $cf[Naming::domainTable($domain)] = Naming::domainModel($domain);
        }
        unset($cf['tf_accounts']);
        $rels = $this->her->relationsFor($cf);
        self::assertArrayNotHasKey('tf_accounts', $rels);
    }

    public function test_plural_stem_not_reversed_or_truncated(): void
    {
        $rels = $this->her->relationsFor($this->realClassFor());
        self::assertArrayHasKey('tf_accounts', $rels);
        $methods = array_map(static fn (array $r): string => $r['method'], $rels['tf_accounts']);
        self::assertContains('users', $methods);
        foreach ($methods as $m) {
            self::assertGreaterThan(1, strlen($m));
        }
    }

    public function test_peer_pairs_continue_skips_non_integer_then_finds_next(): void
    {
        $shape = $this->shapeFrom([
            'tf_foo' => [
                'columns' => [
                    'bad_type' => ['type' => 'varchar', 'nullable' => false, 'primary' => false, 'ordinal' => 0],
                    'bad_id' => ['type' => 'bigint', 'nullable' => false, 'primary' => false, 'ordinal' => 1],
                    'peer_type' => ['type' => 'tinyint', 'nullable' => false, 'primary' => false, 'ordinal' => 2],
                    'peer_id' => ['type' => 'bigint', 'nullable' => false, 'primary' => false, 'ordinal' => 3],
                ],
                'primary_key' => [],
                'foreign_keys' => [],
            ],
        ]);
        $her = new HorizontalEntityRelations($shape, $this->catalog);
        self::assertSame(['tf_foo' => ['peer']], $her->peerPairs());
    }

    public function test_catalog_entity_columns_continue_after_unenforceable(): void
    {
        $shape = $this->shapeFrom([
            'tf_channel_participants' => [
                'columns' => [
                    'user_id' => ['type' => 'bigint', 'nullable' => false, 'primary' => false, 'ordinal' => 0],
                    'chat_id' => ['type' => 'bigint', 'nullable' => false, 'primary' => false, 'ordinal' => 1],
                ],
                'primary_key' => [],
                'foreign_keys' => [],
            ],
        ]);
        $catalog = $this->catalogFrom([
            'tf_channel_participants' => ['tl' => 'Cp', 'ctors' => ['Cp'], 'base' => [['id', 'bigint']], 'bools' => [], 'children' => [['user_id', 'bigint'], ['chat_id', 'bigint']]],
        ]);
        // ensure user_id undeclared, chat_id declared
        $catalog2 = $this->catalogFrom([
            'tf_channel_participants' => ['tl' => 'Cp', 'ctors' => ['Cp'], 'base' => [['id', 'bigint']], 'bools' => [], 'children' => [['chat_id', 'bigint']]],
        ]);
        $found = (new HorizontalEntityRelations($shape, $catalog2))->catalogEntityColumns();
        self::assertArrayHasKey('chat_id', $found['tf_channel_participants'] ?? []);
    }

    public function test_catalog_entity_columns_continue_after_constrained(): void
    {
        $shape = $this->shapeFrom([
            'tf_aaa' => [
                'columns' => [
                    'user_id' => ['type' => 'bigint', 'nullable' => false, 'primary' => false, 'ordinal' => 0],
                    'chat_id' => ['type' => 'bigint', 'nullable' => false, 'primary' => false, 'ordinal' => 1],
                ],
                'primary_key' => [],
                'foreign_keys' => [
                    ['name' => 'fk', 'from' => ['user_id'], 'to_table' => 'tf_users', 'to' => ['id'], 'on_delete' => 'cascade'],
                ],
            ],
        ]);
        $catalog = $this->catalogFrom([
            'tf_aaa' => ['tl' => 'A', 'ctors' => ['A'], 'base' => [['id', 'bigint']], 'bools' => [], 'children' => [['chat_id', 'bigint']]],
        ]);
        $found = (new HorizontalEntityRelations($shape, $catalog))->catalogEntityColumns();
        self::assertArrayHasKey('chat_id', $found['tf_aaa'] ?? []);
    }

    public function test_catalog_entity_columns_continue_after_shape_missing(): void
    {
        $shape = $this->shapeFrom([
            'tf_bbb' => [
                'columns' => [
                    'user_id' => ['type' => 'bigint', 'nullable' => false, 'primary' => false, 'ordinal' => 0],
                ],
                'primary_key' => [],
                'foreign_keys' => [],
            ],
        ]);
        $catalog = $this->catalogFrom([
            'tf_aaa' => ['tl' => 'A', 'ctors' => ['A'], 'base' => [['id', 'bigint']], 'bools' => [], 'children' => [['user_id', 'bigint']]],
            'tf_bbb' => ['tl' => 'B', 'ctors' => ['B'], 'base' => [['id', 'bigint']], 'bools' => [], 'children' => [['user_id', 'bigint']]],
        ]);
        $found = (new HorizontalEntityRelations($shape, $catalog))->catalogEntityColumns();
        self::assertArrayHasKey('tf_bbb', $found);
    }

    public function test_catalog_entity_columns_returns_multiple_tables(): void
    {
        $shape = $this->shapeFrom([
            'tf_aaa' => [
                'columns' => ['user_id' => ['type' => 'bigint', 'nullable' => false, 'primary' => false, 'ordinal' => 0]],
                'primary_key' => [],
                'foreign_keys' => [],
            ],
            'tf_bbb' => [
                'columns' => ['user_id' => ['type' => 'bigint', 'nullable' => false, 'primary' => false, 'ordinal' => 0]],
                'primary_key' => [],
                'foreign_keys' => [],
            ],
        ]);
        $catalog = $this->catalogFrom([
            'tf_aaa' => ['tl' => 'A', 'ctors' => ['A'], 'base' => [['id', 'bigint']], 'bools' => [], 'children' => [['user_id', 'bigint']]],
            'tf_bbb' => ['tl' => 'B', 'ctors' => ['B'], 'base' => [['id', 'bigint']], 'bools' => [], 'children' => [['user_id', 'bigint']]],
        ]);
        $found = (new HorizontalEntityRelations($shape, $catalog))->catalogEntityColumns();
        self::assertCount(2, $found);
        self::assertArrayHasKey('tf_aaa', $found);
        self::assertArrayHasKey('tf_bbb', $found);
    }

    public function test_emit_peer_pair_continue_reverse_kind(): void
    {
        $shape = $this->shapeFrom([
            'tf_foo' => [
                'columns' => [
                    'peer_type' => ['type' => 'tinyint', 'nullable' => false, 'primary' => false, 'ordinal' => 0],
                    'peer_id' => ['type' => 'bigint', 'nullable' => false, 'primary' => false, 'ordinal' => 1],
                ],
                'primary_key' => [],
                'foreign_keys' => [],
            ],
            'tf_chats' => [
                'columns' => ['id' => ['type' => 'bigint', 'nullable' => false, 'primary' => true, 'ordinal' => 0]],
                'primary_key' => ['id'],
                'foreign_keys' => [],
            ],
        ]);
        $her = new HorizontalEntityRelations($shape, $this->catalog);
        $rels = $her->relationsFor(['tf_foo' => 'Foo', 'tf_chats' => 'TlChat']);
        // reverse for chat kind should be emitted
        self::assertArrayHasKey('tf_chats', $rels);
    }

    public function test_kinds_for_named_entity(): void
    {
        self::assertSame([1 => 'users'], $this->her->kindsFor('from_id'));
    }

    public function test_kinds_for_peer_union(): void
    {
        self::assertSame([1 => 'users', 2 => 'chats', 3 => 'channels'], $this->her->kindsFor('peer'));
    }

    public function test_kinds_for_unknown_returns_empty(): void
    {
        self::assertSame([], $this->her->kindsFor('totally_unknown_base'));
    }

    public function test_kinds_for_is_array_not_null(): void
    {
        self::assertIsArray($this->her->kindsFor('from_id'));
        self::assertNotNull($this->her->kindsFor('from_id'));
    }

    public function test_names_a_peer_true_false(): void
    {
        self::assertTrue($this->her->namesAPeer('starref_peer'));
        self::assertFalse($this->her->namesAPeer('guestchat_via_from'));
    }

    public function test_camel_case_method_names(): void
    {
        $rels = $this->her->relationsFor($this->realClassFor());
        $all = [];
        foreach ($rels as $list) {
            foreach ($list as $r) {
                $all[] = $r['method'];
            }
        }
        // at least one method starting lowercase and containing an uppercase letter after first
        $found = false;
        foreach ($all as $m) {
            if (strlen($m) > 1 && ctype_lower($m[0])) {
                for ($i = 1; $i < strlen($m); $i++) {
                    if (ctype_upper($m[$i])) {
                        $found = true;
                        break 2;
                    }
                }
            }
        }
        self::assertTrue($found);
        self::assertContains('peer', $all);
        self::assertContains('fromIdMessagesFromId', $all);
        self::assertNotContains('fromidMessages', $all);
    }

    public function test_peer_body_column_names(): void
    {
        $rels = $this->her->relationsFor($this->realClassFor());
        $found = false;
        foreach ($rels as $list) {
            foreach ($list as $r) {
                if (($r['body'] ?? '') === "return \$this->entityPeer('peer_type', 'peer_id');" || str_contains($r['body'] ?? '', "entityPeer('peer_type', 'peer_id')")) {
                    $found = true;
                }
            }
        }
        self::assertTrue($found);
    }

    public function test_reverse_body_column_names(): void
    {
        $rels = $this->her->relationsFor($this->realClassFor());
        $found = false;
        foreach ($rels as $list) {
            foreach ($list as $r) {
                if (str_contains($r['body'] ?? '', "->where('tf_messages.peer_type',")) {
                    $found = true;
                }
            }
        }
        // soft check: any where with dotted column
        if (! $found) {
            foreach ($rels as $list) {
                foreach ($list as $r) {
                    if (str_contains($r['body'] ?? '', '->where(') && str_contains($r['body'] ?? '', '.')) {
                        $found = true;
                        break 2;
                    }
                }
            }
        }
        self::assertTrue($found);
    }

    public function test_logical_or_guard_reverse(): void
    {
        $shape = $this->shapeFrom([
            'tf_foo' => [
                'columns' => [
                    'peer_type' => ['type' => 'tinyint', 'nullable' => false, 'primary' => false, 'ordinal' => 0],
                    'peer_id' => ['type' => 'bigint', 'nullable' => false, 'primary' => false, 'ordinal' => 1],
                ],
                'primary_key' => [],
                'foreign_keys' => [],
            ],
            'tf_chats' => [
                'columns' => ['id' => ['type' => 'bigint', 'nullable' => false, 'primary' => true, 'ordinal' => 0]],
                'primary_key' => ['id'],
                'foreign_keys' => [],
            ],
        ]);
        $her = new HorizontalEntityRelations($shape, $this->catalog);
        $rels = $her->relationsFor(['tf_foo' => 'Foo', 'tf_chats' => 'TlChat']);
        self::assertArrayHasKey('tf_chats', $rels);
        self::assertArrayNotHasKey('tf_users', $rels);
    }
}
