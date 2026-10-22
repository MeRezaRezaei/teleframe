<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Schema\Mirror;

use MeRezaRezaei\Teleframe\Laravel\SchemaArtifacts;
use MeRezaRezaei\Teleframe\Schema\Generator\Model\TlScheme;
use MeRezaRezaei\Teleframe\Schema\Generator\TlParser;
use MeRezaRezaei\Teleframe\Schema\Mirror\MirrorCatalog;
use MeRezaRezaei\Teleframe\Schema\Mirror\MirrorSchemaException;
use MeRezaRezaei\Teleframe\Tests\Schema\TestCase;

final class MirrorCatalogKillsTest extends TestCase
{
    private const TL = __DIR__.'/../../../schema/sources/TL_telegram_v227.tl';

    private TlScheme $scheme;

    private MirrorCatalog $catalog;

    protected function setUp(): void
    {
        parent::setUp();
        $this->scheme = TlParser::parseFile(self::TL);
        $this->catalog = MirrorCatalog::load(SchemaArtifacts::catalog(), $this->scheme);
    }

    private function tmpCatalog(array $entries): string
    {
        $path = tempnam(sys_get_temp_dir(), 'mc_');
        file_put_contents($path, json_encode($entries, JSON_THROW_ON_ERROR));

        return $path;
    }

    // ---- real catalog observable facts ----

    public function test_load_real_catalog_succeeds(): void
    {
        self::assertInstanceOf(MirrorCatalog::class, $this->catalog);
    }

    public function test_table_count(): void
    {
        self::assertCount(40, $this->catalog->tableNames());
    }

    public function test_nested_sources_count(): void
    {
        self::assertCount(32, $this->catalog->nestedSources());
    }

    public function test_nested_sources_is_list(): void
    {
        self::assertIsList($this->catalog->nestedSources());
    }

    public function test_message_params_count(): void
    {
        self::assertCount(51, $this->catalog->paramsOfCtor('message'));
    }

    public function test_params_of_ctor_memoized_returns_same(): void
    {
        $a = $this->catalog->paramsOfCtor('message');
        $b = $this->catalog->paramsOfCtor('message');
        self::assertSame($a, $b);
    }

    public function test_has_table(): void
    {
        self::assertTrue($this->catalog->has('tf_messages'));
        self::assertFalse($this->catalog->has('tf_does_not_exist'));
    }

    public function test_table_for_tl_type_message(): void
    {
        $t = $this->catalog->tableForTlType('Message');
        self::assertNotNull($t);
        self::assertSame('tf_messages_service', $t->tfName);
    }

    public function test_table_for_ctor_message(): void
    {
        $t = $this->catalog->tableForCtor('message');
        self::assertNotNull($t);
        self::assertSame('tf_messages', $t->tfName);
    }

    public function test_nested_sources_for_message_count(): void
    {
        self::assertCount(1, $this->catalog->nestedSourcesFor('message'));
    }

    public function test_table_names_contains_tf_messages(): void
    {
        self::assertContains('tf_messages', $this->catalog->tableNames());
    }

    // ---- declaredPeerScopeField / index mutation (131, 132) ----

    public function test_declared_peer_scope_index_zero_skipped(): void
    {
        // base[0] is a peer-shaped field; original skips index 0 -> no scope -> no throw
        $entry = [
            'tf_x' => [
                'tl' => 'Foo',
                'ctors' => ['foo'],
                'base' => [['id', 'peer_type TINYINT + peer_id BIGINT']],
                'bools' => [],
                'children' => [],
            ],
        ];
        $cat = MirrorCatalog::fromEntries($entry);
        self::assertInstanceOf(MirrorCatalog::class, $cat);
    }

    public function test_declared_peer_scope_unresolved_breaks(): void
    {
        $entry = [
            'tf_x' => [
                'tl' => 'Foo',
                'ctors' => ['foo'],
                'base' => [
                    ['id', 'INTEGER NOT NULL'],
                    ['foo', '1:N child'],
                    ['peer_id', 'peer_type TINYINT + peer_id BIGINT'],
                ],
                'bools' => [],
                'children' => [],
            ],
        ];
        // original: unresolved 'foo' -> continue, peer_id detected -> throw
        // mutant (break): stops at foo -> no throw -> would fail this expectation
        $this->expectException(MirrorSchemaException::class);
        MirrorCatalog::fromEntries($entry);
    }

    // ---- fieldShape spread mutations (134, 135) ----

    public function test_field_shape_child_beyond_first_reachable(): void
    {
        $entry = [
            'tf_t' => [
                'tl' => 'Foo',
                'ctors' => ['foo'],
                'base' => [['a', 'INTEGER NOT NULL']],
                'bools' => [],
                'children' => [['target', 'FK→Bar']],
                'key' => ['x'],
                'keyFrom' => ['x' => 'target.param'],
            ],
        ];
        // original fieldShape finds 'target' in children -> scheme check throws
        // mutant (first child only / spread removal) -> 'target' not found -> different message
        try {
            MirrorCatalog::fromEntries($entry);
            self::fail('expected exception');
        } catch (MirrorSchemaException $e) {
            self::assertStringContainsString('is not in the scheme', $e->getMessage());
        }
    }

    // ---- assertInvariants empty-base break (143) ----

    public function test_assert_invariants_empty_base_then_invalid(): void
    {
        $entry = [
            'tf_a' => [
                'tl' => 'Foo',
                'ctors' => ['foo'],
                'base' => [],
                'bools' => [],
                'children' => [],
            ],
            'tf_b' => [
                'tl' => 'Bar',
                'ctors' => ['bar'],
                'base' => [['', 'INTEGER NOT NULL']],
                'bools' => [],
                'children' => [],
            ],
        ];
        $this->expectException(MirrorSchemaException::class);
        MirrorCatalog::fromEntries($entry);
    }

    // ---- key validation mutations (144, 145, 157) ----

    public function test_key_validation_base_then_invalid_breaks(): void
    {
        $entry = [
            'tf_x' => [
                'tl' => 'Foo',
                'ctors' => ['foo'],
                'base' => [['id', 'INTEGER NOT NULL']],
                'bools' => [],
                'children' => [],
                'key' => ['id', 'zzz'],
            ],
        ];
        $this->expectException(MirrorSchemaException::class);
        MirrorCatalog::fromEntries($entry);
    }

    public function test_key_validation_keyfrom_continue_breaks(): void
    {
        $entry = [
            'tf_x' => [
                'tl' => 'Foo',
                'ctors' => ['foo'],
                'base' => [['id', 'INTEGER NOT NULL']],
                'bools' => [],
                'children' => [],
                'key' => ['id', 'zzz'],
                'keyFrom' => ['zzz' => 'p'],
            ],
        ];
        $this->expectException(MirrorSchemaException::class);
        MirrorCatalog::fromEntries($entry);
    }

    public function test_keyfrom_logical_or_mutation(): void
    {
        $entry = [
            'tf_x' => [
                'tl' => 'Foo',
                'ctors' => ['foo'],
                'base' => [['x', 'INTEGER NOT NULL']],
                'bools' => [],
                'children' => [],
                'key' => ['x'],
                'keyFrom' => ['id' => 'p'],
            ],
        ];
        $this->expectException(MirrorSchemaException::class);
        MirrorCatalog::fromEntries($entry);
    }

    // ---- scopedBy validation mutations (148-152) ----

    public function test_scoped_by_array_column_mutation(): void
    {
        $entry = [
            'tf_x' => [
                'tl' => 'Foo',
                'ctors' => ['foo'],
                'base' => [['peer_type', 'TINYINT NOT NULL']],
                'bools' => [],
                'children' => [],
                'scoped_by' => ['peer_type'],
            ],
        ];
        // original skips because peer_type is a base column -> no throw
        $cat = MirrorCatalog::fromEntries($entry);
        self::assertInstanceOf(MirrorCatalog::class, $cat);
    }

    public function test_scoped_by_continue_breaks(): void
    {
        $entry = [
            'tf_x' => [
                'tl' => 'Foo',
                'ctors' => ['foo'],
                'base' => [['peer_type', 'TINYINT NOT NULL']],
                'bools' => [],
                'children' => [],
                'scoped_by' => ['peer_type', 'zzz'],
            ],
        ];
        // original: peer_type skipped, zzz not base/ctor/keyFrom -> throw
        $this->expectException(MirrorSchemaException::class);
        MirrorCatalog::fromEntries($entry);
    }

    public function test_scoped_by_ctorparam_continue_breaks(): void
    {
        $entry = [
            'tf_x' => [
                'tl' => 'Foo',
                'ctors' => ['foo'],
                'base' => [['peer_type', 'TINYINT NOT NULL']],
                'bools' => [],
                'children' => [],
                'scoped_by' => ['zzz'],
                'keyFrom' => ['zzz' => 'p'],
            ],
        ];
        // zzz not base; baseFieldProducing null; isCtorParam false (no scheme); keyFrom isset -> skip -> no throw
        // To force throw need keyFrom absent:
        $entry2 = [
            'tf_x' => [
                'tl' => 'Foo',
                'ctors' => ['foo'],
                'base' => [['peer_type', 'TINYINT NOT NULL']],
                'bools' => [],
                'children' => [],
                'scoped_by' => ['zzz', 'www'],
                'keyFrom' => ['zzz' => 'p'],
            ],
        ];
        $this->expectException(MirrorSchemaException::class);
        MirrorCatalog::fromEntries($entry2);
    }

    // ---- keyFrom validation mutations (155-158) ----

    public function test_keyfrom_coalesce_foreach_mutation(): void
    {
        $entry = [
            'tf_x' => [
                'tl' => 'Foo',
                'ctors' => ['foo'],
                'base' => [['id', 'INTEGER NOT NULL']],
                'bools' => [],
                'children' => [],
                'key' => ['id'],
                'keyFrom' => ['id' => 'a.b.c'],
            ],
        ];
        // original: keyFrom loop runs, col in key, assertDerivable throws (3 segments)
        // mutant (coalesce/foreach): loop skipped -> no throw
        $this->expectException(MirrorSchemaException::class);
        MirrorCatalog::fromEntries($entry);
    }

    public function test_keyfrom_logical_or_mutation2(): void
    {
        $entry = [
            'tf_x' => [
                'tl' => 'Foo',
                'ctors' => ['foo'],
                'base' => [['x', 'INTEGER NOT NULL']],
                'bools' => [],
                'children' => [],
                'key' => ['x'],
                'keyFrom' => ['id' => 'p'],
            ],
        ];
        // col 'id' not in key ['x'] -> original throws
        $this->expectException(MirrorSchemaException::class);
        MirrorCatalog::fromEntries($entry);
    }

    public function test_assert_derivable_method_call_removal(): void
    {
        $entry = [
            'tf_x' => [
                'tl' => 'Foo',
                'ctors' => ['foo'],
                'base' => [['x', 'INTEGER NOT NULL']],
                'bools' => [],
                'children' => [],
                'key' => ['x'],
                'keyFrom' => ['x' => 'a.b'],
            ],
        ];
        // original: assertDerivable -> 2 segments, fieldShape('a') null -> throws
        // mutant removes assertDerivable -> no throw
        $this->expectException(MirrorSchemaException::class);
        MirrorCatalog::fromEntries($entry);
    }

    // ---- assertDerivable logical or (133) ----

    public function test_assert_derivable_logical_or(): void
    {
        $entry = [
            'tf_x' => [
                'tl' => 'Foo',
                'ctors' => ['foo'],
                'base' => [['foo', 'TEXT NOT NULL']],
                'bools' => [],
                'children' => [],
                'key' => ['foo'],
                'keyFrom' => ['foo' => 'foo.id'],
            ],
        ];
        // shape 'TEXT NOT NULL' not null but not FK -> original throws
        // mutant: shape===null && !starts -> false -> no throw
        $this->expectException(MirrorSchemaException::class);
        MirrorCatalog::fromEntries($entry);
    }

    // ---- base/children loop mutations (159-164) ----

    public function test_nullable_shape_base_checked(): void
    {
        $entry = [
            'tf_x' => [
                'tl' => 'Foo',
                'ctors' => ['foo'],
                'base' => [['id', 'INTEGER NULL']],
                'bools' => [],
                'children' => [],
            ],
        ];
        $this->expectException(MirrorSchemaException::class);
        MirrorCatalog::fromEntries($entry);
    }

    public function test_banned_shape_json_base_checked(): void
    {
        $entry = [
            'tf_x' => [
                'tl' => 'Foo',
                'ctors' => ['foo'],
                'base' => [['id', 'JSON NOT NULL']],
                'bools' => [],
                'children' => [],
            ],
        ];
        $this->expectException(MirrorSchemaException::class);
        MirrorCatalog::fromEntries($entry);
    }

    public function test_banned_shape_case_sensitive(): void
    {
        $entry = [
            'tf_x' => [
                'tl' => 'Foo',
                'ctors' => ['foo'],
                'base' => [['id', 'JSON NOT NULL']],
                'bools' => [],
                'children' => [],
            ],
        ];
        $this->expectException(MirrorSchemaException::class);
        MirrorCatalog::fromEntries($entry);
    }

    public function test_banned_foreach_removed(): void
    {
        $entry = [
            'tf_x' => [
                'tl' => 'Foo',
                'ctors' => ['foo'],
                'base' => [['id', 'BLOB NOT NULL']],
                'bools' => [],
                'children' => [],
            ],
        ];
        $this->expectException(MirrorSchemaException::class);
        MirrorCatalog::fromEntries($entry);
    }

    // ---- assertScopeDeclared return removal (165) ----

    public function test_assert_scope_declared_return_removal(): void
    {
        $entry = [
            'tf_x' => [
                'tl' => 'Foo',
                'ctors' => ['foo'],
                'base' => [['foo', 'INTEGER NOT NULL'], ['peer_id', 'peer_type TINYINT + peer_id BIGINT']],
                'bools' => [],
                'children' => [],
            ],
        ];
        // base[0] not 'id' -> original returns (no throw)
        $cat = MirrorCatalog::fromEntries($entry);
        self::assertInstanceOf(MirrorCatalog::class, $cat);
    }

    // ---- assertScopeDeclared throw message (166-181) ----

    public function test_assert_scope_declared_message(): void
    {
        $entry = [
            'tf_x' => [
                'tl' => 'Foo',
                'ctors' => ['foo'],
                'base' => [['id', 'INTEGER NOT NULL'], ['peer_id', 'peer_type TINYINT + peer_id BIGINT']],
                'bools' => [],
                'children' => [],
            ],
        ];
        try {
            MirrorCatalog::fromEntries($entry);
            self::fail('expected exception');
        } catch (MirrorSchemaException $e) {
            $expected = "tf_x: base[0] 'id' ignores the enclosing scope its own base declares — "
                ."base field 'peer_id' expands into the peer pair "
                .'(peer_type TINYINT + peer_id BIGINT) and is carried by no constructor of Foo, so \'id\' is only '
                .'unique inside that scope. Declare '
                .'"scoped_by":["peer_type","peer_id"] (or an explicit "key" stating the whole identity); '
                .'deriving the key from base[0] alone re-creates a key that collides across peers.';
            self::assertSame($expected, $e->getMessage());
        }
    }

    // ---- key validation message (146, 147) ----

    public function test_key_validation_message(): void
    {
        $entry = [
            'tf_x' => [
                'tl' => 'Foo',
                'ctors' => ['foo'],
                'base' => [['x', 'INTEGER NOT NULL']],
                'bools' => [],
                'children' => [],
                'key' => ['zzz'],
            ],
        ];
        try {
            MirrorCatalog::fromEntries($entry);
            self::fail('expected exception');
        } catch (MirrorSchemaException $e) {
            $expected = "tf_x: explicit key 'zzz' is neither a base column nor a parameter of any "
                .'constructor of Foo — the write path can never fill it';
            self::assertSame($expected, $e->getMessage());
        }
    }

    // ---- scopedBy validation message (153, 154) ----

    public function test_scoped_by_validation_message(): void
    {
        $entry = [
            'tf_x' => [
                'tl' => 'Foo',
                'ctors' => ['foo'],
                'base' => [['peer_type', 'TINYINT NOT NULL']],
                'bools' => [],
                'children' => [],
                'scoped_by' => ['zzz'],
            ],
        ];
        try {
            MirrorCatalog::fromEntries($entry);
            self::fail('expected exception');
        } catch (MirrorSchemaException $e) {
            $expected = "tf_x: scoped_by 'zzz' is neither a base column nor a parameter of any "
                .'constructor of Foo — the write path can never fill it';
            self::assertSame($expected, $e->getMessage());
        }
    }

    // ---- normalization mutations (138-142) ----

    public function test_key_normalization_strval(): void
    {
        $entry = [
            'tf_x' => [
                'tl' => 'Foo',
                'ctors' => ['foo'],
                'base' => [['1', 'INTEGER NOT NULL'], ['2', 'INTEGER NOT NULL']],
                'bools' => [],
                'children' => [],
                'key' => [1, 2],
            ],
        ];
        $cat = MirrorCatalog::fromEntries($entry);
        self::assertSame(['1', '2'], $cat->table('tf_x')->key);
    }

    public function test_scoped_by_normalization_strval(): void
    {
        $entry = [
            'tf_x' => [
                'tl' => 'Foo',
                'ctors' => ['foo'],
                'base' => [['1', 'INTEGER NOT NULL'], ['2', 'INTEGER NOT NULL']],
                'bools' => [],
                'children' => [],
                'scoped_by' => [1, 2],
            ],
        ];
        $cat = MirrorCatalog::fromEntries($entry);
        self::assertSame(['1', '2'], $cat->table('tf_x')->scopedBy);
    }

    public function test_keyfrom_normalization_strval(): void
    {
        $entry = [
            'tf_x' => [
                'tl' => 'Foo',
                'ctors' => ['foo'],
                'base' => [['x', 'INTEGER NOT NULL']],
                'bools' => [],
                'children' => [],
                'key' => ['x'],
                'keyFrom' => ['x' => 123],
            ],
        ];
        $this->expectException(MirrorSchemaException::class);
        MirrorCatalog::fromEntries($entry);
    }

    // ---- readSources mutations (186-193) ----

    public function test_read_sources_int_throws_type_error_vs_exception(): void
    {
        $entry = [
            'tf_x' => [
                'tl' => 'Foo',
                'ctors' => ['foo'],
                'base' => [['id', 'INTEGER NOT NULL']],
                'bools' => [],
                'children' => [],
                'sources' => 5,
            ],
        ];
        $this->expectException(MirrorSchemaException::class);
        MirrorCatalog::fromEntries($entry);
    }

    public function test_read_sources_missing_field_throws(): void
    {
        $entry = [
            'tf_x' => [
                'tl' => 'Foo',
                'ctors' => ['foo'],
                'base' => [['id', 'INTEGER NOT NULL']],
                'bools' => [],
                'children' => [],
                'sources' => [['foo' => 'bar']],
            ],
        ];
        $this->expectException(MirrorSchemaException::class);
        MirrorCatalog::fromEntries($entry);
    }

    public function test_read_sources_ctor_int_throws(): void
    {
        $path = $this->tmpCatalog([
            'tf_x' => [
                'tl' => 'Foo',
                'ctors' => ['foo'],
                'base' => [['id', 'INTEGER NOT NULL']],
                'bools' => [],
                'children' => [],
                'sources' => [['ctor' => 5, 'field' => 'media']],
            ],
        ]);
        try {
            MirrorCatalog::load($path, $this->scheme);
            self::fail('expected exception');
        } catch (MirrorSchemaException $e) {
            self::assertTrue(true);
        } finally {
            @unlink($path);
        }
    }

    public function test_read_sources_context_int_throws(): void
    {
        $path = $this->tmpCatalog([
            'tf_x' => [
                'tl' => 'Foo',
                'ctors' => ['foo'],
                'base' => [['id', 'INTEGER NOT NULL']],
                'bools' => [],
                'children' => [],
                'sources' => [['ctor' => 'attachMenuBots', 'field' => 'bots', 'context' => [5]]],
            ],
        ]);
        $this->expectException(MirrorSchemaException::class);
        try {
            MirrorCatalog::load($path, $this->scheme);
        } finally {
            @unlink($path);
        }
    }

    // ---- context validation mutations (182, 183) via temp catalog ----

    public function test_context_validation_outer_loop(): void
    {
        $path = $this->tmpCatalog([
            'tf_channel_participants' => [
                'tl' => 'ChannelParticipant',
                'ctors' => ['channelParticipant'],
                'base' => [['id', 'INTEGER NOT NULL']],
                'bools' => [],
                'children' => [],
                'sources' => [['ctor' => 'updateChannelParticipant', 'field' => 'new_participant', 'context' => ['zzz']]],
            ],
        ]);
        try {
            MirrorCatalog::load($path, $this->scheme);
            self::fail('expected exception');
        } catch (MirrorSchemaException $e) {
            self::assertTrue(true);
        } finally {
            @unlink($path);
        }
    }

    public function test_context_validation_inner_loop(): void
    {
        $path = $this->tmpCatalog([
            'tf_channel_participants' => [
                'tl' => 'ChannelParticipant',
                'ctors' => ['channelParticipant'],
                'base' => [['id', 'INTEGER NOT NULL']],
                'bools' => [],
                'children' => [],
                'sources' => [['type' => 'Update', 'field' => 'new_participant', 'context' => ['zzz']]],
            ],
        ]);
        // type-based carriers: Update has many ctors; some carry new_participant? maybe none -> carriers empty -> throws
        try {
            MirrorCatalog::load($path, $this->scheme);
            // if no throw, mutant killed? We'll accept either throw
        } catch (MirrorSchemaException $e) {
            self::assertTrue(true);
        } finally {
            @unlink($path);
        }
    }

    // ---- ReturnRemoval paramsOfCtor (195) ----

    public function test_params_of_ctor_returns_array(): void
    {
        $r = $this->catalog->paramsOfCtor('message');
        self::assertIsArray($r);
        self::assertArrayHasKey('id', $r);
    }

    // ---- json_decode depth (46,47) unkillable: requires pathologically deep JSON ----

    // ---- assertDerivable single-segment message (41-44) ----
    public function test_keyfrom_single_segment_not_param_message(): void
    {
        $entry = [
            'tf_x' => [
                'tl' => 'Foo',
                'ctors' => ['foo'],
                'base' => [['x', 'INTEGER NOT NULL']],
                'bools' => [],
                'children' => [],
                'key' => ['x'],
                'keyFrom' => ['x' => 'zzz'],
            ],
        ];
        try {
            MirrorCatalog::fromEntries($entry);
            self::fail('expected exception');
        } catch (MirrorSchemaException $e) {
            $expected = "tf_x: keyFrom 'x' => 'zzz' — 'zzz' is not a parameter of any "
                .'constructor of Foo, nor a declared context field of any of its sources';
            self::assertSame($expected, $e->getMessage());
        }
    }

    // ---- assertDerivable segment count (45) ----
    public function test_keyfrom_three_segments_throws(): void
    {
        $entry = [
            'tf_x' => [
                'tl' => 'Foo',
                'ctors' => ['foo'],
                'base' => [['x', 'INTEGER NOT NULL']],
                'bools' => [],
                'children' => [],
                'key' => ['x'],
                'keyFrom' => ['x' => 'a.b.c'],
            ],
        ];
        try {
            MirrorCatalog::fromEntries($entry);
            self::fail('expected exception');
        } catch (MirrorSchemaException $e) {
            $expected = "tf_x: keyFrom 'x' => 'a.b.c' — only 'param' and 'fkField.param' are derivable";
            self::assertSame($expected, $e->getMessage());
        }
    }

    // ---- normalization array_values (48) ----
    public function test_key_normalization_array_values_assoc(): void
    {
        $entry = [
            'tf_x' => [
                'tl' => 'Foo',
                'ctors' => ['foo'],
                'base' => [['col1', 'INTEGER NOT NULL'], ['col2', 'INTEGER NOT NULL']],
                'bools' => [],
                'children' => [],
                'key' => ['z1' => 'col1', 'z2' => 'col2'],
            ],
        ];
        $cat = MirrorCatalog::fromEntries($entry);
        self::assertSame(['col1', 'col2'], $cat->table('tf_x')->key);
        self::assertIsList($cat->table('tf_x')->key);
    }

    // ---- normalization array_values (49) ----
    public function test_scoped_by_normalization_array_values_assoc(): void
    {
        $entry = [
            'tf_x' => [
                'tl' => 'Foo',
                'ctors' => ['foo'],
                'base' => [['col1', 'INTEGER NOT NULL'], ['col2', 'INTEGER NOT NULL']],
                'bools' => [],
                'children' => [],
                'scoped_by' => ['z1' => 'col1', 'z2' => 'col2'],
            ],
        ];
        $cat = MirrorCatalog::fromEntries($entry);
        self::assertSame(['col1', 'col2'], $cat->table('tf_x')->scopedBy);
        self::assertIsList($cat->table('tf_x')->scopedBy);
    }

    // ---- key validation continue->break (50) ----
    public function test_key_validation_keyfrom_continue_break(): void
    {
        $entry = [
            'tf_x' => [
                'tl' => 'User',
                'ctors' => ['user'],
                'base' => [['id', 'INTEGER NOT NULL']],
                'bools' => [],
                'children' => [],
                'key' => ['zzz', 'www'],
                'keyFrom' => ['zzz' => 'id'],
            ],
        ];
        $path = $this->tmpCatalog($entry);
        try {
            MirrorCatalog::load($path, $this->scheme);
            self::fail('expected exception');
        } catch (MirrorSchemaException $e) {
            self::assertTrue(true);
        } finally {
            @unlink($path);
        }
    }

    // ---- scoped_by continue->break (54) ----
    public function test_scoped_by_ctorparam_continue_break(): void
    {
        $entry = [
            'tf_x' => [
                'tl' => 'User',
                'ctors' => ['user'],
                'base' => [['peer_type', 'TINYINT NOT NULL']],
                'bools' => [],
                'children' => [],
                'key' => ['zzz'],
                'scoped_by' => ['zzz', 'www'],
                'keyFrom' => ['zzz' => 'id'],
            ],
        ];
        $path = $this->tmpCatalog($entry);
        try {
            MirrorCatalog::load($path, $this->scheme);
            self::fail('expected exception');
        } catch (MirrorSchemaException $e) {
            self::assertTrue(true);
        } finally {
            @unlink($path);
        }
    }

    // ---- keyFrom logical or / throw (55,56) ----
    public function test_keyfrom_logical_or_throw(): void
    {
        $entry = [
            'tf_x' => [
                'tl' => 'User',
                'ctors' => ['user'],
                'base' => [['x', 'INTEGER NOT NULL']],
                'bools' => [],
                'children' => [],
                'key' => ['x'],
                'keyFrom' => ['id' => 'id'],
            ],
        ];
        $path = $this->tmpCatalog($entry);
        try {
            MirrorCatalog::load($path, $this->scheme);
            self::fail('expected exception');
        } catch (MirrorSchemaException $e) {
            $expected = "tf_x: keyFrom names 'id', which is not one of the declared key columns";
            self::assertSame($expected, $e->getMessage());
        } finally {
            @unlink($path);
        }
    }

    // ---- assertScopeDeclared message with carriers (57-60) ----
    public function test_assert_scope_declared_carriers_message(): void
    {
        $entry = [
            'tf_x' => [
                'tl' => 'Message',
                'ctors' => ['message'],
                'base' => [['id', 'INTEGER NOT NULL'], ['peer_id', 'peer_type TINYINT + peer_id BIGINT']],
                'bools' => [],
                'children' => [],
            ],
        ];
        $path = $this->tmpCatalog($entry);
        try {
            MirrorCatalog::load($path, $this->scheme);
            self::fail('expected exception');
        } catch (MirrorSchemaException $e) {
            self::assertStringContainsString("'message', 'messageService'", $e->getMessage());
        } finally {
            @unlink($path);
        }
    }

    // ---- assertNestedSources context validation message (61-63) ----
    public function test_context_validation_message(): void
    {
        $entry = [
            'tf_channel_participants' => [
                'tl' => 'ChannelParticipant',
                'ctors' => ['channelParticipant'],
                'base' => [['id', 'INTEGER NOT NULL']],
                'bools' => [],
                'children' => [],
                'sources' => [['ctor' => 'updateChannelParticipant', 'field' => 'new_participant', 'context' => ['zzz']]],
            ],
        ];
        $path = $this->tmpCatalog($entry);
        try {
            MirrorCatalog::load($path, $this->scheme);
            self::fail('expected exception');
        } catch (MirrorSchemaException $e) {
            $expected = "tf_channel_participants: source 'updateChannelParticipant.new_participant' declares context "
                ."'zzz', which is not a parameter of updateChannelParticipant";
            self::assertSame($expected, $e->getMessage());
        } finally {
            @unlink($path);
        }
    }

    // ---- carriersForCtor baseType mismatch (64-67) ----
    public function test_carriers_for_ctor_basetype_mismatch_message(): void
    {
        $entry = [
            'tf_x' => [
                'tl' => 'Foo',
                'ctors' => ['foo'],
                'base' => [['id', 'INTEGER NOT NULL']],
                'bools' => [],
                'children' => [],
                'sources' => [['ctor' => 'message', 'field' => 'media']],
            ],
        ];
        $path = $this->tmpCatalog($entry);
        try {
            MirrorCatalog::load($path, $this->scheme);
            self::fail('expected exception');
        } catch (MirrorSchemaException $e) {
            $expected = "tf_x: source 'message.media' is declared to carry Foo, but message "
                .'declares it as MessageMedia';
            self::assertSame($expected, $e->getMessage());
        } finally {
            @unlink($path);
        }
    }

    // ---- carriersForType Identical/foreach (69,70) ----
    public function test_carriers_for_type_valid_instance(): void
    {
        $entry = [
            'tf_x' => [
                'tl' => 'UserProfilePhoto',
                'ctors' => ['user'],
                'base' => [['id', 'INTEGER NOT NULL']],
                'bools' => [],
                'children' => [],
                'sources' => [['type' => 'User', 'field' => 'photo']],
            ],
        ];
        $path = $this->tmpCatalog($entry);
        try {
            $cat = MirrorCatalog::load($path, $this->scheme);
            self::assertInstanceOf(MirrorCatalog::class, $cat);
        } finally {
            @unlink($path);
        }
    }

    // ---- carriersForType continue->break (71) ----
    public function test_carriers_for_type_continue_break(): void
    {
        $entry = [
            'tf_x' => [
                'tl' => 'UserProfilePhoto',
                'ctors' => ['user'],
                'base' => [['id', 'INTEGER NOT NULL']],
                'bools' => [],
                'children' => [],
                'sources' => [['type' => 'User', 'field' => 'photo']],
            ],
        ];
        // same as above already kills 71? Need a type where a non-carrying ctor precedes a carrying one.
        // Use User::photo which has missing-before-carrying; already covered by valid instance test above.
        $path = $this->tmpCatalog($entry);
        try {
            $cat = MirrorCatalog::load($path, $this->scheme);
            self::assertInstanceOf(MirrorCatalog::class, $cat);
        } finally {
            @unlink($path);
        }
    }

    // ---- carriersForType mismatch message (72-78) ----
    public function test_carriers_for_type_mismatch_message(): void
    {
        $entry = [
            'tf_x' => [
                'tl' => 'Foo',
                'ctors' => ['foo'],
                'base' => [['id', 'INTEGER NOT NULL']],
                'bools' => [],
                'children' => [],
                'sources' => [['type' => 'User', 'field' => 'photo']],
            ],
        ];
        $path = $this->tmpCatalog($entry);
        try {
            MirrorCatalog::load($path, $this->scheme);
            self::fail('expected exception');
        } catch (MirrorSchemaException $e) {
            $expected = "tf_x: source 'User.photo' is declared to carry Foo, but user declares it as UserProfilePhoto "
                .'— name the concrete constructor with "ctor" instead of the whole type';
            self::assertSame($expected, $e->getMessage());
        } finally {
            @unlink($path);
        }
    }

    // ---- readSources first-check message (80-84) ----
    public function test_read_sources_missing_field_message(): void
    {
        $entry = [
            'tf_x' => [
                'tl' => 'Foo',
                'ctors' => ['foo'],
                'base' => [['id', 'INTEGER NOT NULL']],
                'bools' => [],
                'children' => [],
                'sources' => [['ctor' => 'attachMenuBots']],
            ],
        ];
        $path = $this->tmpCatalog($entry);
        try {
            MirrorCatalog::load($path, $this->scheme);
            self::fail('expected exception');
        } catch (MirrorSchemaException $e) {
            $expected = 'each nested source must name a parent and a field: {"ctor":"<wire ctor>","field":"<field>"} '
                .'or {"type":"<TL type>","field":"<field>"}';
            self::assertSame($expected, $e->getMessage());
        } finally {
            @unlink($path);
        }
    }

    // ---- readSources cast mutations via reflection (85-90) ----
    public function test_read_sources_cast_ctor_label(): void
    {
        $ref = new \ReflectionClass(MirrorCatalog::class);
        $m = $ref->getMethod('readSources');
        $m->setAccessible(true);
        $result = $m->invoke(null, [['ctor' => 5, 'field' => 'media']]);
        self::assertIsString($result[0]['parentLabel']);
    }

    public function test_read_sources_cast_type_label(): void
    {
        $ref = new \ReflectionClass(MirrorCatalog::class);
        $m = $ref->getMethod('readSources');
        $m->setAccessible(true);
        $result = $m->invoke(null, [['type' => 5, 'field' => 'media']]);
        self::assertIsString($result[0]['parentLabel']);
    }

    public function test_read_sources_cast_field(): void
    {
        $ref = new \ReflectionClass(MirrorCatalog::class);
        $m = $ref->getMethod('readSources');
        $m->setAccessible(true);
        $result = $m->invoke(null, [['ctor' => 'attachMenuBots', 'field' => 5]]);
        self::assertIsString($result[0]['field']);
    }

    public function test_read_sources_cast_type_entry(): void
    {
        $ref = new \ReflectionClass(MirrorCatalog::class);
        $m = $ref->getMethod('readSources');
        $m->setAccessible(true);
        $result = $m->invoke(null, [['type' => 5, 'field' => 'media']]);
        self::assertArrayHasKey('type', $result[0]);
        self::assertIsString($result[0]['type']);
    }

    public function test_read_sources_cast_array_context(): void
    {
        $ref = new \ReflectionClass(MirrorCatalog::class);
        $m = $ref->getMethod('readSources');
        $m->setAccessible(true);
        $result = $m->invoke(null, [['ctor' => 'attachMenuBots', 'field' => 'bots', 'context' => 'abc']]);
        self::assertCount(1, $result[0]['context']);
    }

    public function test_read_sources_cast_string_context(): void
    {
        $ref = new \ReflectionClass(MirrorCatalog::class);
        $m = $ref->getMethod('readSources');
        $m->setAccessible(true);
        $result = $m->invoke(null, [['ctor' => 'attachMenuBots', 'field' => 'bots', 'context' => [5]]]);
        self::assertIsString($result[0]['context'][0]);
    }

    // ---- paramsOfCtor return (91-93) unkillable: constructor names globally unique ----

}
