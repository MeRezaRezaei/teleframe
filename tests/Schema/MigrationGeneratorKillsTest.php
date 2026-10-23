<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Schema;

use MeRezaRezaei\Teleframe\Schema\Generator\MigrationGenerator;
use MeRezaRezaei\Teleframe\Schema\Generator\TlParser;
use PHPUnit\Framework\TestCase;

/**
 * Kill tests for escaped mutants in src/Schema/Generator/MigrationGenerator.php.
 *
 * Equivalent mutants (not killable):
 *  - line 95 UnwrapArrayReverse (domainMigration): down has a single element, so array_reverse is a no-op.
 */
final class MigrationGeneratorKillsTest extends TestCase
{
    /** @return array<string,string> */
    private static function generateMini(): array
    {
        $scheme = TlParser::parseFile(__DIR__.'/fixtures/mini.tl', 0, strict: true);

        return (new MigrationGenerator)->generate($scheme);
    }

    /** @return array<string,string> */
    private static function generateCustom(string $tl): array
    {
        $scheme = TlParser::parseString($tl);

        return (new MigrationGenerator)->generate($scheme);
    }

    public function test_file_layout_sequence(): void
    {
        $files = self::generateMini();
        self::assertArrayHasKey('2026_08_28_000001_create_tf_users_table.php', $files);
        self::assertArrayHasKey('2026_08_28_000013_create_tf_routes_table.php', $files);
    }

    public function test_stats_returns_tables_map(): void
    {
        $gen = new MigrationGenerator;
        $gen->generate(TlParser::parseFile(__DIR__.'/fixtures/mini.tl', 0, strict: true));
        $stats = $gen->stats();
        self::assertIsArray($stats['tables']);
        self::assertArrayHasKey('tf_users', $stats['tables']);
        self::assertSame(0, $stats['fk_count']);
    }

    public function test_every_domain_table_has_id_column(): void
    {
        $files = self::generateMini();
        foreach ($files as $name => $content) {
            if (str_contains($name, 'route')) {
                continue;
            }
            self::assertStringContainsString("\$table->bigInteger('id');", $content, "{$name} missing id column");
        }
    }

    public function test_route_order_and_down_reverse(): void
    {
        $tl = "// LAYER 227\n---functions---\n"
            ."zzzMethod#bbbbbbbb = User;\n"
            ."aaaMethod#aaaaaaaa = User;\n"
            ."---types---\n"
            ."user#a id:long = User;\n";
        $files = self::generateCustom($tl);
        $routes = null;
        foreach ($files as $name => $content) {
            if (str_contains($name, 'route')) {
                $routes = $content;
            }
        }
        self::assertNotNull($routes);
        $posCreateAaa = strpos($routes, "Schema::create('tl_route_aaa_method'");
        $posCreateZzz = strpos($routes, "Schema::create('tl_route_zzz_method'");
        self::assertNotFalse($posCreateAaa);
        self::assertNotFalse($posCreateZzz);
        self::assertLessThan($posCreateZzz, $posCreateAaa);
        $posDropAaa = strpos($routes, "Schema::dropIfExists('tl_route_aaa_method')");
        $posDropZzz = strpos($routes, "Schema::dropIfExists('tl_route_zzz_method')");
        self::assertNotFalse($posDropAaa);
        self::assertNotFalse($posDropZzz);
        self::assertLessThan($posDropAaa, $posDropZzz);
    }

    public function test_route_skip_types_are_excluded(): void
    {
        $tl = "// LAYER 227\n---functions---\n"
            ."aaaSkip#cccccccc = X;\n"
            ."skipGeneric#dddddddd = Vector<User>;\n"
            ."skipVector#eeeeeeee = Vector t;\n"
            ."keepGood#ffffffff = User;\n"
            ."---types---\n"
            ."user#a id:long = User;\n";
        $files = self::generateCustom($tl);
        $routes = null;
        foreach ($files as $name => $content) {
            if (str_contains($name, 'route')) {
                $routes = $content;
            }
        }
        self::assertNotNull($routes);
        self::assertStringContainsString('tl_route_keep_good', $routes);
        self::assertStringNotContainsString('tl_route_aaa_skip', $routes);
        self::assertStringNotContainsString('tl_route_skip_generic', $routes);
        self::assertStringNotContainsString('tl_route_skip_vector', $routes);
    }

    public function test_route_ux_exact_for_long_name(): void
    {
        $tl = "// LAYER 227\n---functions---\n"
            ."aVeryLongMethodNameThatWillExceedFiftyCharactersTotalInRoute#12345678 = User;\n"
            ."---types---\n"
            ."user#a id:long = User;\n";
        $files = self::generateCustom($tl);
        $routes = null;
        foreach ($files as $name => $content) {
            if (str_contains($name, 'route')) {
                $routes = $content;
            }
        }
        self::assertNotNull($routes);
        $route = 'tl_route_a_very_long_method_name_that_will_exceed_fifty_characters_total_in_route';
        $expectedUx = 'ux_'.substr($route, 0, 50).'_'.substr(md5($route), 0, 4);
        self::assertStringContainsString("unique('route_id', '{$expectedUx}')", $routes);
    }
}
