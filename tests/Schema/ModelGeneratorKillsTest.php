<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Schema;

use MeRezaRezaei\Teleframe\Schema\Generator\Model\TlScheme;
use MeRezaRezaei\Teleframe\Schema\Generator\ModelGenerator;
use MeRezaRezaei\Teleframe\Schema\Generator\TlParser;
use MeRezaRezaei\Teleframe\Schema\Mirror\MirrorCatalog;
use MeRezaRezaei\Teleframe\Schema\Mirror\MirrorShape;
use MeRezaRezaei\Teleframe\Tests\Support\TempTree;
use PHPUnit\Framework\TestCase;

final class ModelGeneratorKillsTest extends TestCase
{
    private TempTree $tree;

    protected function setUp(): void
    {
        $this->tree = new TempTree;
    }

    protected function tearDown(): void
    {
        $this->tree->cleanup();
    }

    /** @return array<string,string> */
    private function genScheme(string $tl): array
    {
        $scheme = TlParser::parseString(
            "---types---\n".$tl,
            0,
            '<kill>',
        );

        return (new ModelGenerator)->generate($scheme);
    }

    private function shapeFromArray(array $tables): MirrorShape
    {
        $dir = $this->tree->make('shape');
        $path = $dir.'/shape.json';
        file_put_contents($path, json_encode(['tables' => $tables], JSON_THROW_ON_ERROR));

        return MirrorShape::load($path);
    }

    private function genShape(array $tables): array
    {
        return (new ModelGenerator($this->shapeFromArray($tables)))
            ->generate(new TlScheme(0));
    }

    // ---------- constructor coalesce ----------

    public function test_constructor_prefers_passed_catalog(): void
    {
        // Shape-independent fixture: `tf_things.user_id` is an integer column
        // that the ENGINE does not constrain, which is exactly the case the
        // catalog exists to decide. Declaring it in the catalog must add the
        // HORIZONTAL belongsTo/hasMany pair; an empty catalog must add nothing.
        //
        // The earlier version of this test loaded the shipped mirror-shape and
        // asserted two catalogs produce different models. 4609d9a7 then declared
        // real FKs for the last unconstrained entity columns, so the catalog
        // path became dormant on that shape and the assertion turned red —
        // a test about the constructor that had quietly become a test about
        // today's DDL. The fixture below asserts the mechanism, not the DDL.
        $tables = [
            'tf_things' => [
                'columns' => [
                    'id' => ['type' => 'bigint', 'nullable' => false, 'primary' => true, 'ordinal' => 1],
                    'user_id' => ['type' => 'bigint', 'nullable' => false, 'primary' => false, 'ordinal' => 2],
                ],
                'primary_key' => ['id'],
                'foreign_keys' => [],
            ],
            'tf_users' => [
                'columns' => [
                    'id' => ['type' => 'bigint', 'nullable' => false, 'primary' => true, 'ordinal' => 1],
                ],
                'primary_key' => ['id'],
                'foreign_keys' => [],
            ],
        ];
        $shape = $this->shapeFromArray($tables);
        $catalog = MirrorCatalog::fromEntries([
            'tf_things' => [
                'tl' => 'Thing',
                'ctors' => ['thing'],
                'base' => [['user_id', 'BIGINT NOT NULL']],
                'bools' => [],
                'children' => [],
            ],
        ]);

        $withCatalog = (new ModelGenerator($shape, $catalog))->generate(new TlScheme(0));
        $withoutCatalog = (new ModelGenerator($shape, MirrorCatalog::fromEntries([])))->generate(new TlScheme(0));

        self::assertStringContainsString('return $this->belongsTo(', $withCatalog['TfThings.php']);
        self::assertStringContainsString("'user_id'", $withCatalog['TfThings.php']);
        self::assertStringContainsString('return $this->hasMany(', $withCatalog['TlUser.php']);
        self::assertStringNotContainsString('belongsTo(', $withoutCatalog['TfThings.php']);
        self::assertStringNotContainsString('hasMany(', $withoutCatalog['TlUser.php']);
    }

    // ---------- castFor ----------

    public function test_cast_for_trims_and_maps_each_family(): void
    {
        self::assertSame('int', ModelGenerator::castFor('  bigint  '));
        self::assertSame('int', ModelGenerator::castFor('bigint  unsigned'));
        self::assertSame('boolean', ModelGenerator::castFor('tinyint(1)'));
        self::assertSame('int', ModelGenerator::castFor('mediumint'));
        self::assertSame('float', ModelGenerator::castFor('float'));
        self::assertSame('float', ModelGenerator::castFor('real'));
        self::assertSame('float', ModelGenerator::castFor('decimal'));
        self::assertSame('float', ModelGenerator::castFor('numeric'));
        self::assertSame('string', ModelGenerator::castFor('tinytext'));
        self::assertSame('string', ModelGenerator::castFor('mediumtext'));
        self::assertSame('string', ModelGenerator::castFor('longtext'));
        self::assertSame('string', ModelGenerator::castFor('char'));
        self::assertSame('string', ModelGenerator::castFor('string'));
        self::assertSame('datetime', ModelGenerator::castFor('datetime'));
        self::assertSame('date', ModelGenerator::castFor('date'));
        self::assertSame('array', ModelGenerator::castFor('json'));
        self::assertSame('string', ModelGenerator::castFor('blob'));
        self::assertNull(ModelGenerator::castFor('frobnicate'));
    }

    // ---------- scheme path ----------

    public function test_types_are_ksorted_before_emission(): void
    {
        $files = $this->genScheme(
            "userStatusOnline#edb93949 expires:int = UserStatus;\n"
            ."userEmpty#d3bc4b7a id:long = User;\n",
        );
        // User and UserStatus are different domains; instead use two types
        // mapping to the same domain via Message/MessageService in mini order.
        $tl = "messageService#00000001 id:int = MessageService;\n"
            ."message#00000002 id:int = Message;\n";
        $files = $this->genScheme($tl);
        $content = $files['TlMessage.php'] ?? null;
        self::assertNotNull($content);
        self::assertStringContainsString('TL types: Message, MessageService', $content);
    }

    public function test_domain_model_doc_comment_is_emitted(): void
    {
        $files = $this->genScheme("userEmpty#cafe0001 id:long = User;\n");
        self::assertArrayHasKey('TlUser.php', $files);
        self::assertStringContainsString('/** Domain model for users (TL types: User). */', $files['TlUser.php']);
    }

    public function test_anchor_model_import_is_emitted(): void
    {
        $files = $this->genScheme("userEmpty#cafe0001 id:long = User;\n");
        self::assertStringContainsString(
            'use MeRezaRezaei\\Teleframe\\Schema\\Eloquent\\TlAnchorModel;',
            $files['TlUser.php'],
        );
    }

    public function test_scheme_output_keys_are_sorted(): void
    {
        $files = $this->genScheme(
            "userEmpty#cafe0001 id:long = User;\n"
            ."message#a8d78486 id:int peer_id:Peer = Message;\n",
        );
        $keys = array_keys($files);
        $sorted = $keys;
        sort($sorted);
        self::assertSame($sorted, $keys);
    }

    // ---------- static naming ----------

    public function test_table_model_class_is_public(): void
    {
        self::assertSame('TfFoo', ModelGenerator::tableModelClass('tf_foo'));
    }

    public function test_studly_stem_strips_tf_prefix(): void
    {
        self::assertSame('Foo', ModelGenerator::studlyStem('tf_foo'));
        self::assertSame('FooBar', ModelGenerator::studlyStem('tf_foo_bar'));
    }

    // ---------- shape path ----------

    public function test_shape_output_keys_are_sorted(): void
    {
        $files = $this->genShape([
            'tf_zeta' => ['columns' => ['id' => ['type' => 'bigint', 'nullable' => false, 'primary' => true, 'ordinal' => 1]], 'primary_key' => ['id'], 'foreign_keys' => []],
            'tf_alpha' => ['columns' => ['id' => ['type' => 'bigint', 'nullable' => false, 'primary' => true, 'ordinal' => 1]], 'primary_key' => ['id'], 'foreign_keys' => []],
        ]);
        $keys = array_keys($files);
        $sorted = $keys;
        sort($sorted);
        self::assertSame($sorted, $keys);
    }

    public function test_one_to_one_emits_has_one(): void
    {
        $files = $this->genShape([
            'tf_foo' => ['columns' => ['id' => ['type' => 'bigint', 'nullable' => false, 'primary' => true, 'ordinal' => 1], 'account_id' => ['type' => 'bigint', 'nullable' => false, 'primary' => false, 'ordinal' => 2]], 'primary_key' => ['id'], 'foreign_keys' => []],
            'tf_bar' => ['columns' => ['foo_id' => ['type' => 'bigint', 'nullable' => false, 'primary' => true, 'ordinal' => 1], 'account_id' => ['type' => 'bigint', 'nullable' => false, 'primary' => false, 'ordinal' => 2]], 'primary_key' => ['foo_id'], 'foreign_keys' => [
                ['name' => 'fk_1', 'from' => ['foo_id'], 'to_table' => 'tf_foo', 'to' => ['id'], 'on_delete' => 'CASCADE'],
            ]],
        ]);
        $found = false;
        foreach ($files as $c) {
            if (str_contains($c, 'hasOne(')) {
                $found = true;
            }
        }
        self::assertTrue($found, 'expected a hasOne relation for a 1:1 constraint');
    }

    public function test_pure_tenant_constraint_emits_no_relation(): void
    {
        $files = $this->genShape([
            'tf_parent' => ['columns' => ['id' => ['type' => 'bigint', 'nullable' => false, 'primary' => true, 'ordinal' => 1]], 'primary_key' => ['id'], 'foreign_keys' => []],
            'tf_child' => ['columns' => ['account_id' => ['type' => 'bigint', 'nullable' => false, 'primary' => true, 'ordinal' => 1]], 'primary_key' => ['account_id'], 'foreign_keys' => [
                ['name' => 'fk_1', 'from' => ['account_id'], 'to_table' => 'tf_parent', 'to' => ['id'], 'on_delete' => 'CASCADE'],
            ]],
        ]);
        foreach ($files as $name => $content) {
            self::assertStringNotContainsString("'account_id',", $content, "relation keyed on account_id in {$name}");
        }
    }

    public function test_self_referencing_constraint_emits_no_relation(): void
    {
        $files = $this->genShape([
            'tf_foo' => ['columns' => ['id' => ['type' => 'bigint', 'nullable' => false, 'primary' => true, 'ordinal' => 1], 'parent_id' => ['type' => 'bigint', 'nullable' => false, 'primary' => false, 'ordinal' => 2], 'account_id' => ['type' => 'bigint', 'nullable' => false, 'primary' => false, 'ordinal' => 3]], 'primary_key' => ['id'], 'foreign_keys' => [
                ['name' => 'fk_1', 'from' => ['parent_id'], 'to_table' => 'tf_foo', 'to' => ['id'], 'on_delete' => 'CASCADE'],
            ]],
        ]);
        foreach ($files as $content) {
            self::assertStringNotContainsString('return $this->', $content);
        }
    }

    public function test_reserved_method_name_gets_tf_prefix(): void
    {
        $files = $this->genShape([
            'tf_save' => ['columns' => ['id' => ['type' => 'bigint', 'nullable' => false, 'primary' => true, 'ordinal' => 1], 'account_id' => ['type' => 'bigint', 'nullable' => false, 'primary' => false, 'ordinal' => 2]], 'primary_key' => ['id'], 'foreign_keys' => []],
            'tf_item' => ['columns' => ['id' => ['type' => 'bigint', 'nullable' => false, 'primary' => true, 'ordinal' => 1], 'save_id' => ['type' => 'bigint', 'nullable' => false, 'primary' => false, 'ordinal' => 2], 'account_id' => ['type' => 'bigint', 'nullable' => false, 'primary' => false, 'ordinal' => 3]], 'primary_key' => ['id'], 'foreign_keys' => [
                ['name' => 'fk_1', 'from' => ['save_id'], 'to_table' => 'tf_save', 'to' => ['id'], 'on_delete' => 'CASCADE'],
            ]],
        ]);
        $found = false;
        foreach ($files as $content) {
            if (str_contains($content, 'function tfSave(')) {
                $found = true;
            }
        }
        self::assertTrue($found, 'expected tfSave method for reserved name');
    }

    public function test_duplicate_constraint_names_are_disambiguated(): void
    {
        $files = $this->genShape([
            'tf_foo' => ['columns' => ['id' => ['type' => 'bigint', 'nullable' => false, 'primary' => true, 'ordinal' => 1], 'account_id' => ['type' => 'bigint', 'nullable' => false, 'primary' => false, 'ordinal' => 2]], 'primary_key' => ['id'], 'foreign_keys' => []],
            'tf_bar' => ['columns' => ['id' => ['type' => 'bigint', 'nullable' => false, 'primary' => true, 'ordinal' => 1], 'foo_id' => ['type' => 'bigint', 'nullable' => false, 'primary' => false, 'ordinal' => 2], 'other_id' => ['type' => 'bigint', 'nullable' => false, 'primary' => false, 'ordinal' => 3], 'account_id' => ['type' => 'bigint', 'nullable' => false, 'primary' => false, 'ordinal' => 4]], 'primary_key' => ['id'], 'foreign_keys' => [
                ['name' => 'fk_a', 'from' => ['foo_id'], 'to_table' => 'tf_foo', 'to' => ['id'], 'on_delete' => 'CASCADE'],
                ['name' => 'fk_b', 'from' => ['other_id'], 'to_table' => 'tf_foo', 'to' => ['id'], 'on_delete' => 'CASCADE'],
            ]],
        ]);
        foreach ($files as $name => $content) {
            $tmp = tempnam(sys_get_temp_dir(), 'tlmdl').'.php';
            file_put_contents($tmp, $content);
            exec('php -l '.escapeshellarg($tmp).' 2>&1', $out, $code);
            unlink($tmp);
            self::assertSame(0, $code, "php -l failed for {$name}: ".implode("\n", $out));
        }
    }

    public function test_timestamps_false_when_only_created_at(): void
    {
        $files = $this->genShape([
            'tf_ts' => ['columns' => ['id' => ['type' => 'bigint', 'nullable' => false, 'primary' => true, 'ordinal' => 1], 'created_at' => ['type' => 'timestamp', 'nullable' => false, 'primary' => false, 'ordinal' => 2], 'account_id' => ['type' => 'bigint', 'nullable' => false, 'primary' => false, 'ordinal' => 3]], 'primary_key' => ['id'], 'foreign_keys' => []],
        ]);
        self::assertStringContainsString('public $timestamps = false;', $files['TfTs.php']);
    }

    public function test_generated_shape_files_are_valid_php(): void
    {
        $files = $this->genShape([
            'tf_foo' => ['columns' => ['id' => ['type' => 'bigint', 'nullable' => false, 'primary' => true, 'ordinal' => 1], 'account_id' => ['type' => 'bigint', 'nullable' => false, 'primary' => false, 'ordinal' => 2]], 'primary_key' => ['id'], 'foreign_keys' => []],
        ]);
        foreach ($files as $name => $content) {
            $tmp = tempnam(sys_get_temp_dir(), 'tlmdl').'.php';
            file_put_contents($tmp, $content);
            exec('php -l '.escapeshellarg($tmp).' 2>&1', $out, $code);
            unlink($tmp);
            self::assertSame(0, $code, "php -l failed for {$name}: ".implode("\n", $out));
        }
    }
}
