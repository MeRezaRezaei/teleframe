<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Schema;

use MeRezaRezaei\Teleframe\Schema\Generator\SchemaRegenerator;
use MeRezaRezaei\Teleframe\Schema\Generator\TlRegenerateException;
use MeRezaRezaei\Teleframe\Tests\Support\TempTree;
use PHPUnit\Framework\TestCase;

final class SchemaRegeneratorKillsTest extends TestCase
{
    private const PACKAGE_ROOT = __DIR__.'/../..';

    private const SOURCES = self::PACKAGE_ROOT.'/schema/sources';

    private ?TempTree $tmp = null;

    private function tmpDir(string $tag): string
    {
        $this->tmp ??= new TempTree;
        return $this->tmp->make('tlgen-kill-'.$tag);
    }

    protected function tearDown(): void
    {
        $this->tmp?->cleanup();
        $this->tmp = null;
    }

    private function writeShape(string $path, array $tables): void
    {
        file_put_contents($path, json_encode(['tables' => $tables]));
    }

    public function test_force_default_true_bypasses_gate(): void
    {
        $out = $this->tmpDir('force');
        mkdir($out.'/src/Schema/Generated', 0777, true);
        file_put_contents($out.'/src/Schema/Generated/schema-manifest.json', json_encode([
            'counts' => ['constructors' => 10000],
        ]));

        $result = (new SchemaRegenerator)->force()->regenerate(self::SOURCES, $out);
        self::assertGreaterThan(0, $result['counts']['constructors']);
    }

    public function test_prune_default_true_sweeps_generated_stale(): void
    {
        $out = $this->tmpDir('prune');
        mkdir($out.'/src/Laravel/Migrations', 0777, true);
        file_put_contents($out.'/src/Laravel/Migrations/stale-generated.php', '<?php // GENERATED — do not edit; run artisan teleframe:regenerate');

        $warnings = [];
        $engine = new SchemaRegenerator(static function (string $m) use (&$warnings): void {
            $warnings[] = $m;
        });
        $engine->shipNamespaces(['messages'])->prune()->regenerate(self::SOURCES, $out);

        self::assertFileDoesNotExist($out.'/src/Laravel/Migrations/stale-generated.php');
    }

    public function test_load_scheme_missing_dir_throws(): void
    {
        $this->expectException(TlRegenerateException::class);
        (new SchemaRegenerator)->loadScheme('/definitely-not-a-dir-xyz');
    }

    public function test_load_scheme_empty_dir_throws(): void
    {
        $dir = $this->tmpDir('empty');
        $this->expectException(TlRegenerateException::class);
        (new SchemaRegenerator)->loadScheme($dir);
    }

    public function test_mirror_shape_missing_throws_exact(): void
    {
        $out = $this->tmpDir('mshape');
        $path = $out.'/no-shape.json';
        try {
            (new SchemaRegenerator)->mirrorShapePath($path)->regenerate(self::SOURCES, $out);
            self::fail('expected TlRegenerateException');
        } catch (TlRegenerateException $e) {
            self::assertSame(sprintf(
                'refusing to regenerate: the mirror shape artifact is missing (%s).'
                .' The mirror model layer is generated FROM it, and without it this run'
                .' would delete %s and emit only the scheme-only anchor projection.'
                .' Produce it with: php bin/generate-mirror-shape.php --write-models',
                $path,
                'src/Schema/Generated/Models',
            ), $e->getMessage());
        }
    }

    public function test_mirror_shape_zero_tables_throws_exact(): void
    {
        $out = $this->tmpDir('zero');
        $shape = $out.'/shape.json';
        $this->writeShape($shape, []);
        try {
            (new SchemaRegenerator)->mirrorShapePath($shape)->regenerate(self::SOURCES, $out);
            self::fail('expected TlRegenerateException');
        } catch (TlRegenerateException $e) {
            self::assertSame(
                'refusing to regenerate: the mirror shape measures 0 tables.'
                .' A degenerate shape would pass an equality check against an empty'
                .' Models bucket and let the wipe delete the model layer.'
                .' Re-measure with: php bin/generate-mirror-shape.php --write-models',
                $e->getMessage(),
            );
        }
    }

    public function test_wipe_on_disk_greater_emitted_throws_exact(): void
    {
        $out = $this->tmpDir('ondisk');
        $shape = $out.'/shape.json';
        $this->writeShape($shape, [
            'tf_x' => ['columns' => ['id' => ['type' => 'int', 'nullable' => false, 'primary' => true, 'ordinal' => 1]], 'primary_key' => ['id'], 'foreign_keys' => []],
        ]);
        mkdir($out.'/src/Schema/Generated/Models', 0777, true);
        file_put_contents($out.'/src/Schema/Generated/Models/A.php', '<?php');
        file_put_contents($out.'/src/Schema/Generated/Models/B.php', '<?php');

        try {
            (new SchemaRegenerator)->mirrorShapePath($shape)->regenerate(self::SOURCES, $out);
            self::fail('expected TlRegenerateException');
        } catch (TlRegenerateException $e) {
            self::assertSame(sprintf(
                'refusing to wipe: src/Schema/Generated/Models holds %d model file(s) but this run emits only %d.'
                .' Wiping would delete %d file(s) that nothing in this run recreates.'
                .' Re-measure the artifact with: php bin/generate-mirror-shape.php --write-models',
                2,
                1,
                1,
            ), $e->getMessage());
        }
    }

    public function test_wipe_in_layer_relations_throws_exact(): void
    {
        $out = $this->tmpDir('inlayer');
        $shape = $out.'/shape.json';
        $this->writeShape($shape, [
            'tf_x' => [
                'columns' => ['id' => ['type' => 'int', 'nullable' => false, 'primary' => true, 'ordinal' => 1], 'account_id' => ['type' => 'int', 'nullable' => false, 'primary' => false, 'ordinal' => 2]],
                'primary_key' => ['id'],
                'foreign_keys' => [
                    ['name' => 'fk_0', 'from' => ['account_id'], 'to_table' => 'tf_x', 'to' => ['id'], 'on_delete' => 'NO ACTION'],
                ],
            ],
        ]);

        try {
            (new SchemaRegenerator)->mirrorShapePath($shape)->regenerate(self::SOURCES, $out);
            self::fail('expected TlRegenerateException');
        } catch (TlRegenerateException $e) {
            self::assertSame(sprintf(
                'refusing to wipe: the shape declares %d in-layer foreign key(s) but the Models pass emitted 0 relations.'
                .' Relations come only from declared constraints, so a 0 here means the Models pass'
                .' was not driven by the shape.',
                1,
            ), $e->getMessage());
        }
    }

    public function test_gate_missing_constructors_no_throw(): void
    {
        $out = $this->tmpDir('gatemiss');
        mkdir($out.'/src/Schema/Generated', 0777, true);
        file_put_contents($out.'/src/Schema/Generated/schema-manifest.json', json_encode([
            'counts' => [],
        ]));

        $result = (new SchemaRegenerator)->regenerate(self::SOURCES, $out);
        self::assertGreaterThan(0, $result['counts']['constructors']);
    }

    public function test_gate_constructors_string_zero_no_throw(): void
    {
        $out = $this->tmpDir('gatestr');
        mkdir($out.'/src/Schema/Generated', 0777, true);
        file_put_contents($out.'/src/Schema/Generated/schema-manifest.json', json_encode([
            'counts' => ['constructors' => '0'],
        ]));

        $result = (new SchemaRegenerator)->regenerate(self::SOURCES, $out);
        self::assertGreaterThan(0, $result['counts']['constructors']);
    }

    public function test_gate_division_vs_multiplication_no_throw(): void
    {
        $out = $this->tmpDir('gatediv');
        mkdir($out.'/src/Schema/Generated', 0777, true);
        file_put_contents($out.'/src/Schema/Generated/schema-manifest.json', json_encode([
            'counts' => ['constructors' => 1400],
        ]));

        $result = (new SchemaRegenerator)->regenerate(self::SOURCES, $out);
        self::assertGreaterThan(0, $result['counts']['constructors']);
    }

    public function test_gate_message_contains_30_percent(): void
    {
        $out = $this->tmpDir('gate30');
        mkdir($out.'/src/Schema/Generated', 0777, true);
        file_put_contents($out.'/src/Schema/Generated/schema-manifest.json', json_encode([
            'counts' => ['constructors' => 10000],
        ]));

        try {
            (new SchemaRegenerator)->regenerate(self::SOURCES, $out);
            self::fail('expected TlRegenerateException');
        } catch (TlRegenerateException $e) {
            self::assertStringContainsString('30%', $e->getMessage());
        }
    }

    public function test_manifest_fk_count_zero(): void
    {
        $out = $this->tmpDir('fkcount');
        $result = (new SchemaRegenerator)->regenerate(self::SOURCES, $out);
        self::assertSame(0, $result['manifest']['fk_count']);
    }

    public function test_manifest_sources_are_basenames(): void
    {
        $out = $this->tmpDir('srcbase');
        $result = (new SchemaRegenerator)->regenerate(self::SOURCES, $out);
        foreach ($result['manifest']['sources'] as $source) {
            self::assertStringNotContainsString('/', $source);
        }
        self::assertNotEmpty($result['manifest']['crc_mismatches']);
    }

    public function test_manifest_file_trailing_newline(): void
    {
        $out = $this->tmpDir('newline');
        (new SchemaRegenerator)->regenerate(self::SOURCES, $out);
        $content = (string) file_get_contents($out.'/src/Schema/Generated/schema-manifest.json');
        self::assertStringEndsWith("\n", $content);
    }

    public function test_wipe_removes_stale_models_and_migrations_dir(): void
    {
        $out = $this->tmpDir('wipe');
        mkdir($out.'/src/Schema/Generated/Models/deep', 0777, true);
        file_put_contents($out.'/src/Schema/Generated/Models/deep/Stale.php', '<?php // stale');
        mkdir($out.'/src/Schema/Generated/migrations', 0777, true);
        file_put_contents($out.'/src/Schema/Generated/migrations/Stale.php', '<?php // stale');

        (new SchemaRegenerator)->regenerate(self::SOURCES, $out);

        self::assertFileDoesNotExist($out.'/src/Schema/Generated/Models/deep/Stale.php');
        self::assertFileDoesNotExist($out.'/src/Schema/Generated/Models/deep');
        self::assertFileExists($out.'/src/Schema/Generated/Models/TlUser.php');
        self::assertFileDoesNotExist($out.'/src/Schema/Generated/migrations');
    }

    public function test_wipe_preserves_unlisted_file_in_generated_root(): void
    {
        $out = $this->tmpDir('unlisted');
        mkdir($out.'/src/Schema/Generated', 0777, true);
        file_put_contents($out.'/src/Schema/Generated/Custom.txt', 'keep');

        (new SchemaRegenerator)->regenerate(self::SOURCES, $out);

        self::assertFileExists($out.'/src/Schema/Generated/Custom.txt');
    }

    public function test_ship_result_fields(): void
    {
        $out = $this->tmpDir('ship');
        mkdir($out.'/src/Laravel/Migrations', 0777, true);
        file_put_contents($out.'/src/Laravel/Migrations/stale.php', '<?php // hand-authored');
        file_put_contents($out.'/src/Laravel/Migrations/stale-generated.php', '<?php // GENERATED — do not edit; run artisan teleframe:regenerate');

        $warnings = [];
        $engine = new SchemaRegenerator(static function (string $m) use (&$warnings): void {
            $warnings[] = $m;
        });
        $result = $engine->shipNamespaces(['messages'])->regenerate(self::SOURCES, $out);

        self::assertSame(['messages'], $result['ship']['namespaces']);
        self::assertContains('stale.php', $result['ship']['left']);
        self::assertContains('stale-generated.php', $result['ship']['left']);
    }

    public function test_tdl_file_is_loaded(): void
    {
        $out = $this->tmpDir('tdl');
        $dir = $this->tmpDir('tdlsrc');
        $content = (string) file_get_contents(self::SOURCES.'/TL_secret.tl');
        file_put_contents($dir.'/secret.tdl', $content);

        $shape = $out.'/shape.json';
        file_put_contents($shape, json_encode(['tables' => [
            'tf_x' => ['columns' => ['id' => ['type' => 'int', 'nullable' => false, 'primary' => true, 'ordinal' => 1]], 'primary_key' => ['id'], 'foreign_keys' => []],
        ]]));
        $result = (new SchemaRegenerator)->mirrorShapePath($shape)->regenerate($dir, $out);
        self::assertSame(1, $result['counts']['files']);
        self::assertContains('secret.tdl', $result['manifest']['sources']);
    }
    public function test_simple_shape_regenerates_success(): void
    {
        $out = $this->tmpDir('simple');
        $shape = $out.'/shape.json';
        file_put_contents($shape, json_encode(['tables' => [
            'tf_x' => ['columns' => ['id' => ['type' => 'int', 'nullable' => false, 'primary' => true, 'ordinal' => 1]], 'primary_key' => ['id'], 'foreign_keys' => []],
        ]]));
        $result = (new SchemaRegenerator)->mirrorShapePath($shape)->regenerate(self::SOURCES, $out);
        self::assertGreaterThan(0, $result['counts']['constructors']);
    }
}
