<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Schema\Mirror;

use MeRezaRezaei\Teleframe\Laravel\SchemaArtifacts;
use MeRezaRezaei\Teleframe\Schema\Generator\TlParser;
use MeRezaRezaei\Teleframe\Schema\Mirror\MirrorCatalog;
use MeRezaRezaei\Teleframe\Schema\Mirror\MirrorTable;
use MeRezaRezaei\Teleframe\Schema\Mirror\MirrorTableResolver;
use MeRezaRezaei\Teleframe\Tests\Schema\TestCase;

final class MirrorTableResolverKillsTest extends TestCase
{
    private static ?\MeRezaRezaei\Teleframe\Schema\Generator\Model\TlScheme $scheme = null;
    private static ?MirrorCatalog $catalog = null;
    private static ?MirrorTableResolver $resolver = null;

    /**
     * The parsed scheme and the shipped catalogue are immutable; boot them once
     * per process. Infection runs this file once per mutant, and a per-test
     * parse cost 13s against a single ~1s boot.
     */
    protected function setUp(): void
    {
        parent::setUp();

        self::$scheme ??= TlParser::parseFile(dirname(__DIR__, 3).'/schema/sources/TL_telegram_v227.tl');
        self::$catalog ??= MirrorCatalog::load(SchemaArtifacts::catalog(), self::$scheme);
        self::$resolver ??= new MirrorTableResolver(self::$catalog, self::$scheme);
    }

    private function scheme(): \MeRezaRezaei\Teleframe\Schema\Generator\Model\TlScheme
    {
        return self::$scheme;
    }

    private function catalog(): MirrorCatalog
    {
        return self::$catalog;
    }

    private function resolver(): MirrorTableResolver
    {
        return self::$resolver;
    }

    /** @return list<MirrorTable> */
    private function allTables(): array
    {
        $out = [];
        $walk = null;
        $walk = function (MirrorTable $t) use (&$out, &$walk): void {
            $out[] = $t;
            foreach ($t->children as $c) {
                $walk($c);
            }
        };
        foreach ($this->resolver()->resolveAll($this->catalog()->tableNames()) as $t) {
            $walk($t);
        }
        return $out;
    }

    public function test_duplicate_parent_resolution_returns_same_instance(): void
    {
        $tables = $this->resolver()->resolveAll(['tf_users', 'tf_users']);
        self::assertSame($tables[0], $tables[1]);
    }

    public function test_top_level_parents_are_parent_true(): void
    {
        foreach ($this->resolver()->resolveAll($this->catalog()->tableNames()) as $t) {
            self::assertTrue($t->parent, $t->tfName);
        }
    }

    public function test_child_tables_are_parent_true(): void
    {
        foreach ($this->allTables() as $t) {
            if ($t === $this->resolver()->resolveAll($this->catalog()->tableNames())[0]) {
            }
        }
        foreach ($this->allTables() as $t) {
            // only children (those with parentTf !== '') must be parent true
            if ($t->parentTf !== '') {
                self::assertTrue($t->parent, $t->tfName);
            }
        }
    }

    public function test_no_duplicate_column_names(): void
    {
        foreach ($this->allTables() as $t) {
            $names = array_map(static fn ($c) => $c->name, $t->columns);
            // `constructor` may legitimately appear twice (catalog base field +
            // union discriminator); dedup it before the uniqueness check.
            $filtered = [];
            $seen = ['constructor' => false, 'position' => false];
            foreach ($names as $n) {
                if (isset($seen[$n])) {
                    if ($seen[$n]) {
                        continue;
                    }
                    $seen[$n] = true;
                }
                $filtered[] = $n;
            }
            self::assertSame($filtered, array_values(array_unique($filtered)), $t->tfName);
        }
    }

    public function test_no_flags_columns_materialized(): void
    {
        foreach ($this->allTables() as $t) {
            foreach ($t->columns as $c) {
                self::assertFalse($c->name === 'flags' || (str_starts_with($c->name, 'flags') && ctype_digit(substr($c->name, 5)) && strlen($c->name) > 5), $t->tfName.':'.$c->name);
            }
        }
    }

    public function test_key_columns_for_scoped_entries(): void
    {
        $m = $this->resolver()->resolveAll(['tf_messages'])[0];
        self::assertSame(['peer_type', 'peer_id', 'id'], $m->keyColumns);
        $a = $this->resolver()->resolveAll(['tf_message_actions'])[0];
        self::assertSame(['peer_type', 'peer_id', 'message_action_id'], $a->keyColumns);
        $d = $this->resolver()->resolveAll(['tf_message_medias'])[0];
        self::assertSame(['peer_type', 'peer_id', 'message_media_id'], $d->keyColumns);
    }

    public function test_peer_columns_exact_for_messages(): void
    {
        $m = $this->resolver()->resolveAll(['tf_messages'])[0];
        self::assertSame(
            [['name' => 'peer_type', 'kind' => 'type'], ['name' => 'peer_id', 'kind' => 'id']],
            $m->peerColumns,
        );
    }

    public function test_hex_columns_match_hex_flagged_columns(): void
    {
        foreach ($this->allTables() as $t) {
            $hexCols = array_values(array_map(static fn ($c) => $c->name, array_filter($t->columns, static fn ($c) => $c->hex)));
            self::assertSame($hexCols, array_values($t->hexColumns), $t->tfName);
        }
    }

    public function test_boolean_columns_are_strings(): void
    {
        foreach ($this->allTables() as $t) {
            foreach ($t->booleanColumns as $b) {
                self::assertIsString($b);
            }
        }
    }

    public function test_boolean_columns_exact_for_messages(): void
    {
        $m = $this->resolver()->resolveAll(['tf_messages'])[0];
        self::assertContains('out', $m->booleanColumns);
        self::assertContains('mentioned', $m->booleanColumns);
    }

    public function test_messages_children_exact(): void
    {
        $m = $this->resolver()->resolveAll(['tf_messages'])[0];
        $expected = ["tf_messages_from_id","tf_messages_from_boosts_applied","tf_messages_from_rank","tf_messages_saved_peer_id","tf_messages_fwd_from","tf_messages_via_bot_id","tf_messages_via_business_bot_id","tf_messages_guestchat_via_from","tf_messages_reply_to","tf_message_medias","tf_messages_reply_markup","tf_messages_entities","tf_messages_views","tf_messages_forwards","tf_messages_replies","tf_messages_edit_date","tf_messages_post_author","tf_messages_grouped_id","tf_messages_reactions","tf_messages_restriction_reason","tf_messages_ttl_period","tf_messages_quick_reply_shortcut_id","tf_messages_effect","tf_messages_factcheck","tf_messages_report_delivery_until_date","tf_messages_paid_message_stars","tf_messages_suggested_post","tf_messages_schedule_repeat_period","tf_messages_summary_from_language","tf_messages_rich_message"];
        self::assertSame($expected, array_map(static fn ($c) => $c->tfName, $m->children));
    }

    public function test_no_duplicate_child_tf_names(): void
    {
        foreach ($this->allTables() as $t) {
            $names = array_map(static fn ($c) => $c->tfName, $t->children);
            self::assertSame($names, array_values(array_unique($names)), $t->tfName);
        }
    }

    public function test_scalar_value_column_int(): void
    {
        foreach ($this->allTables() as $t) {
            if ($t->tfName === 'tf_documents_thumbs_sizes') {
                $vals = array_values(array_filter($t->columns, static fn ($c) => $c->name === 'value'));
                self::assertNotEmpty($vals);
                self::assertSame('integer', $vals[0]->type->value);
            }
        }
    }

    public function test_scalar_value_column_bigint(): void
    {
        foreach ($this->allTables() as $t) {
            if ($t->tfName === 'tf_message_actions_users') {
                $vals = array_values(array_filter($t->columns, static fn ($c) => $c->name === 'value'));
                self::assertNotEmpty($vals);
                self::assertSame('bigint', $vals[0]->type->value);
            }
        }
    }

    public function test_extended_media_self_child_positioned(): void
    {
        foreach ($this->allTables() as $t) {
            if ($t->tfName === 'tf_stars_transactions_extended_media_extended_media') {
                self::assertTrue($t->positioned);
            }
        }
    }

    public function test_key_column_types(): void
    {
        $m = $this->resolver()->resolveAll(['tf_messages'])[0];
        foreach ($m->columns as $c) {
            if ($c->name === 'id') {
                self::assertSame('integer', $c->type->value);
            }
            if ($c->name === 'peer_type') {
                self::assertSame('tinyint', $c->type->value);
            }
            if ($c->name === 'peer_id') {
                self::assertSame('bigint', $c->type->value);
            }
        }
    }

    public function test_peer_columns_are_arrays_with_name_and_kind(): void
    {
        foreach ($this->allTables() as $t) {
            foreach ($t->peerColumns as $pc) {
                self::assertIsArray($pc);
                self::assertArrayHasKey('name', $pc);
                self::assertArrayHasKey('kind', $pc);
            }
        }
    }

    public function test_peer_columns_list_is_list(): void
    {
        foreach ($this->allTables() as $t) {
            self::assertSame(array_values($t->peerColumns), $t->peerColumns);
        }
    }

    public function test_colmap_boolean_hex_not_flags(): void
    {
        // ensure a boolean column is not hex
        $m = $this->resolver()->resolveAll(['tf_messages'])[0];
        foreach ($m->columns as $c) {
            if ($c->type->value === 'boolean') {
                self::assertFalse($c->hex, $c->name);
            }
        }
    }


    public function test_key_carries_scope_custom(): void
    {
        $entries = [
            'tf_test_scope' => [
                'tl' => 'User',
                'ctors' => ['user'],
                'base' => [['id', 'INTEGER NOT NULL']],
                'bools' => [],
                'children' => [],
                'key' => ['id', 'id', 'id'],
                'scoped_by' => ['id', 'id'],
            ],
        ];
        $catalog = \MeRezaRezaei\Teleframe\Schema\Mirror\MirrorCatalog::fromEntries($entries);
        $resolver = new \MeRezaRezaei\Teleframe\Schema\Mirror\MirrorTableResolver($catalog, $this->scheme());
        $t = $resolver->resolveAll(['tf_test_scope'])[0];
        self::assertSame(['id', 'id', 'id'], $t->keyColumns);
    }

    public function test_empty_base_throws_original_message(): void
    {
        $entries = [
            'tf_foo_medias' => [
                'tl' => 'User',
                'ctors' => ['user'],
                'base' => [],
                'bools' => [],
                'children' => [],
            ],
        ];
        $catalog = \MeRezaRezaei\Teleframe\Schema\Mirror\MirrorCatalog::fromEntries($entries);
        $resolver = new \MeRezaRezaei\Teleframe\Schema\Mirror\MirrorTableResolver($catalog, $this->scheme());
        try {
            $resolver->resolveAll(['tf_foo_medias']);
            self::fail('expected exception');
        } catch (\MeRezaRezaei\Teleframe\Schema\Mirror\MirrorSchemaException $e) {
            self::assertSame(
                "tf_foo_medias: base is empty and no 'key' or 'scoped_by' is declared, so there is no identity to derive — the heuristic used to invent 'foo_media_id' here, a column no User payload carries. Declare \"key\" (the columns the shipped DDL keys on, with \"keyFrom\" saying where each value comes from) or \"scoped_by\" (the enclosing scope).",
                $e->getMessage()
            );
        }
    }

    public function test_singularize_parent_tf(): void
    {
        $rc = new \ReflectionClass(\MeRezaRezaei\Teleframe\Schema\Mirror\MirrorTableResolver::class);
        $m = $rc->getMethod('singularizeParentTf');
        $m->setAccessible(true);
        $r = new \MeRezaRezaei\Teleframe\Schema\Mirror\MirrorTableResolver($this->catalog(), $this->scheme());
        self::assertSame('foo_media', $m->invoke($r, 'tf_foo_medias'));
        self::assertSame('foo_action', $m->invoke($r, 'tf_foo_actions'));
        self::assertSame('foo_entity', $m->invoke($r, 'tf_foo_entities'));
        self::assertSame('s', $m->invoke($r, 'tf_s'));
        self::assertSame('foo', $m->invoke($r, 'tf_foo'));
    }

    public function test_key_carries_scope_reflection(): void
    {
        $rc = new \ReflectionClass(\MeRezaRezaei\Teleframe\Schema\Mirror\MirrorTableResolver::class);
        $m = $rc->getMethod('keyCarriesScope');
        $m->setAccessible(true);
        $r = new \MeRezaRezaei\Teleframe\Schema\Mirror\MirrorTableResolver($this->catalog(), $this->scheme());
        self::assertTrue($m->invoke($r, ['id', 'id', 'id'], ['id', 'id']));
        self::assertTrue($m->invoke($r, ['id', 'x'], ['id']));
        self::assertFalse($m->invoke($r, ['x'], ['y']));
    }

    public function test_is_bare_flags_mask(): void
    {
        $rc = new \ReflectionClass(\MeRezaRezaei\Teleframe\Schema\Mirror\MirrorTableResolver::class);
        $m = $rc->getMethod('isBareFlagsMask');
        $m->setAccessible(true);
        $r = new \MeRezaRezaei\Teleframe\Schema\Mirror\MirrorTableResolver($this->catalog(), $this->scheme());

        $cases = [
            ['flags', '#', true],
            ['flags2', '#', true],
            ['flags10', '#', true],
            ['flagsX', '#', false],
            ['foo', '#', false],
            ['flags', 'int', false],
        ];
        foreach ($cases as [$name, $bt, $expected]) {
            $param = new \MeRezaRezaei\Teleframe\Schema\Generator\Model\TlParam($name, $bt);
            self::assertSame($expected, $m->invoke($r, $param), $name.' '.$bt);
        }

        // boundary: non-flags-starting, length>5, digit rest -> false originally
        $param = new \MeRezaRezaei\Teleframe\Schema\Generator\Model\TlParam('xxxxx2', '#');
        self::assertFalse($m->invoke($r, $param));
    }

    public function test_scalar_value_column_arms(): void
    {
        $rc = new \ReflectionClass(\MeRezaRezaei\Teleframe\Schema\Mirror\MirrorTableResolver::class);
        $m = $rc->getMethod('scalarValueColumn');
        $m->setAccessible(true);
        $r = new \MeRezaRezaei\Teleframe\Schema\Mirror\MirrorTableResolver($this->catalog(), $this->scheme());
        self::assertSame('double', $m->invoke($r, 'double')->type->value);
        self::assertSame('boolean', $m->invoke($r, 'bool')->type->value);
        self::assertSame('boolean', $m->invoke($r, 'True')->type->value);
        self::assertSame('string', $m->invoke($r, 'string')->type->value);
        self::assertSame('string', $m->invoke($r, 'bytes')->type->value);
        self::assertTrue($m->invoke($r, 'bytes')->hex);
        self::assertSame('string', $m->invoke($r, 'unknown')->type->value);
    }

    public function test_union_decompose_default_allow_input(): void
    {
        $rc = new \ReflectionClass(\MeRezaRezaei\Teleframe\Schema\Mirror\MirrorTableResolver::class);
        $m = $rc->getMethod('unionDecompose');
        $m->setAccessible(true);
        $r = new \MeRezaRezaei\Teleframe\Schema\Mirror\MirrorTableResolver($this->catalog(), $this->scheme());
        $scheme = $this->scheme();
        $tlType = $scheme->types()['PollAnswer'];
        $key = new \MeRezaRezaei\Teleframe\Schema\Mirror\MirrorKeySpec([]);
        // MirrorKeySpec constructor? check
        $table = $m->invoke($r, 'tf_test_pa', $tlType, $key, 'tf_test');
        // constructor should be empty (only one non-input ctor)
        self::assertSame('', $table->constructor);
    }

    public function test_append_child_duplicate(): void
    {
        $rc = new \ReflectionClass(\MeRezaRezaei\Teleframe\Schema\Mirror\MirrorTableResolver::class);
        $m = $rc->getMethod('appendChild');
        $m->setAccessible(true);
        $r = new \MeRezaRezaei\Teleframe\Schema\Mirror\MirrorTableResolver($this->catalog(), $this->scheme());
        $key = new \MeRezaRezaei\Teleframe\Schema\Mirror\MirrorKeySpec([]);
        $child = new \MeRezaRezaei\Teleframe\Schema\Mirror\MirrorTable('tf_x_f', 'T', true, false, 'tf_x', [], [], [], '', [], [], []);
        $children = [];
        $m->invokeArgs($r, ['tf_x', 'f', 'INTEGER NOT NULL', $key, &$children]);
        // second call with a child of same tfName should be skipped
        $before = count($children);
        $m->invokeArgs($r, ['tf_x', 'f', 'INTEGER NOT NULL', $key, &$children]);
        self::assertSame($before, count($children));
    }

    public function test_has_child_reflection(): void
    {
        $rc = new \ReflectionClass(\MeRezaRezaei\Teleframe\Schema\Mirror\MirrorTableResolver::class);
        $m = $rc->getMethod('hasChild');
        $m->setAccessible(true);
        $r = new \MeRezaRezaei\Teleframe\Schema\Mirror\MirrorTableResolver($this->catalog(), $this->scheme());
        $child = new \MeRezaRezaei\Teleframe\Schema\Mirror\MirrorTable('tf_x_f', 'T', true, false, 'tf_x', [], [], [], '', [], [], []);
        self::assertTrue($m->invoke($r, 'tf_x_f', [$child]));
    }

    public function test_merge_child_positioned(): void
    {
        $rc = new \ReflectionClass(\MeRezaRezaei\Teleframe\Schema\Mirror\MirrorTableResolver::class);
        $m = $rc->getMethod('mergeChild');
        $m->setAccessible(true);
        $r = new \MeRezaRezaei\Teleframe\Schema\Mirror\MirrorTableResolver($this->catalog(), $this->scheme());
        $a = new \MeRezaRezaei\Teleframe\Schema\Mirror\MirrorTable('tf_x_f', 'T', true, true, 'tf_x', [], [], [], '', [], [], []);
        $b = new \MeRezaRezaei\Teleframe\Schema\Mirror\MirrorTable('tf_x_f', 'T', true, true, 'tf_x', [new \MeRezaRezaei\Teleframe\Schema\Mirror\Ddl\MirrorColumn('x', \MeRezaRezaei\Teleframe\Schema\Mirror\Ddl\MirrorColumnType::Integer)], [], [], '', [], [], []);
        $children = [$a];
        $m->invokeArgs($r, [$b, &$children]);
        self::assertSame($a, $children[0]);
    }

    public function test_is_bytes_base_field_unknown_type(): void
    {
        $entries = [
            'tf_unknown_type' => [
                'tl' => 'NonexistentType',
                'ctors' => ['foo'],
                'base' => [['id', 'INTEGER NOT NULL']],
                'bools' => [],
                'children' => [],
            ],
        ];
        $catalog = \MeRezaRezaei\Teleframe\Schema\Mirror\MirrorCatalog::fromEntries($entries);
        $resolver = new \MeRezaRezaei\Teleframe\Schema\Mirror\MirrorTableResolver($catalog, $this->scheme());
        // should not throw
        $t = $resolver->resolveAll(['tf_unknown_type'])[0];
        self::assertSame(['id'], $t->keyColumns);
    }

    public function test_peer_key_columns_reflection(): void
    {
        $rc = new \ReflectionClass(\MeRezaRezaei\Teleframe\Schema\Mirror\MirrorTableResolver::class);
        $m = $rc->getMethod('peerKeyColumns');
        $m->setAccessible(true);
        $r = new \MeRezaRezaei\Teleframe\Schema\Mirror\MirrorTableResolver($this->catalog(), $this->scheme());
        // entry with a peer-shaped base field named 'foo' (not peer/peer_id): original skips -> empty
        $entry = new \MeRezaRezaei\Teleframe\Schema\Mirror\MirrorTableEntry(
            'tf_pkc', 'User', ['user'],
            [['id', 'INTEGER NOT NULL'], ['foo', 'peer_type TINYINT + peer_id BIGINT']],
            [], [], null, null, null, null
        );
        $res = $m->invoke($r, $entry);
        self::assertSame([], $res);
        // entry with peer_id field: original processes -> non-empty
        $entry2 = new \MeRezaRezaei\Teleframe\Schema\Mirror\MirrorTableEntry(
            'tf_pkc2', 'User', ['user'],
            [['id', 'INTEGER NOT NULL'], ['peer_id', 'peer_type TINYINT + peer_id BIGINT']],
            [], [], null, null, null, null
        );
        $res2 = $m->invoke($r, $entry2);
        self::assertNotEmpty($res2);
    }

    public function test_fold_peer_param_peer_flag(): void
    {
        // reflection on foldPeerParam
        $rc = new \ReflectionClass(\MeRezaRezaei\Teleframe\Schema\Mirror\MirrorTableResolver::class);
        $m = $rc->getMethod('foldPeerParam');
        $m->setAccessible(true);
        $r = new \MeRezaRezaei\Teleframe\Schema\Mirror\MirrorTableResolver($this->catalog(), $this->scheme());
        // need a TlParam with baseType Peer; find one
        $scheme = $this->scheme();
        $param = null;
        foreach ($scheme->types() as $t) {
            foreach ($t->constructors() as $c) {
                foreach ($c->params() as $p) {
                    if ($p->baseType() === 'Peer') { $param = $p; break 3; }
                }
            }
        }
        $colMap = [];
        $columns = [];
        $m->invokeArgs($r, [$param, &$colMap, &$columns]);
        // id column should be peer
        $idCols = array_values(array_filter($columns, static fn ($c) => str_ends_with($c->name, '_id')));
        self::assertNotEmpty($idCols);
        self::assertTrue($idCols[0]->peer);
    }

    public function test_append_null_child_does_not_error(): void
    {
        // resolve a table with a FK to unknown type as child -> null child, should not throw
        $entries = [
            'tf_null_child' => [
                'tl' => 'User',
                'ctors' => ['user'],
                'base' => [['id', 'INTEGER NOT NULL'], ['ghost', 'FK→GhostType']],
                'bools' => [],
                'children' => [],
            ],
        ];
        $catalog = \MeRezaRezaei\Teleframe\Schema\Mirror\MirrorCatalog::fromEntries($entries);
        $resolver = new \MeRezaRezaei\Teleframe\Schema\Mirror\MirrorTableResolver($catalog, $this->scheme());
        $t = $resolver->resolveAll(['tf_null_child'])[0];
        // ghost child should not be appended (null)
        $names = array_map(static fn ($c) => $c->tfName, $t->children);
        self::assertNotContains('tf_null_child_ghost', $names);
    }

    public function test_is_bytes_base_field_reflection(): void
    {
        $rc = new \ReflectionClass(\MeRezaRezaei\Teleframe\Schema\Mirror\MirrorTableResolver::class);
        $m = $rc->getMethod('isBytesBaseField');
        $m->setAccessible(true);
        $r = new \MeRezaRezaei\Teleframe\Schema\Mirror\MirrorTableResolver($this->catalog(), $this->scheme());
        // unknown entry tlType null -> false (and no error)
        $entries = [
            'tf_ub' => ['tl' => 'NonexistentType', 'ctors' => ['x'], 'base' => [['id', 'INTEGER NOT NULL']], 'bools' => [], 'children' => []],
        ];
        $cat = \MeRezaRezaei\Teleframe\Schema\Mirror\MirrorCatalog::fromEntries($entries);
        $entry = $cat->table('tf_ub');
        self::assertFalse($m->invoke($r, $entry, 'id'));
    }


}
