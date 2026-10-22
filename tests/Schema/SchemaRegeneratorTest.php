<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Schema;

use MeRezaRezaei\Teleframe\Schema\Generator\SchemaRegenerator;
use MeRezaRezaei\Teleframe\Schema\Generator\TlRegenerateException;
use MeRezaRezaei\Teleframe\Tests\Support\TempTree;
use PHPUnit\Framework\TestCase;

final class SchemaRegeneratorTest extends TestCase
{
    private const PACKAGE_ROOT = __DIR__.'/../..';

    /** Full committed .tl set — the only scheme that can host the mirror
     *  manifest (the SQL-extraction emitter validates every promoted column
     *  against classified ctors and rejects mini schemes as drift). */
    private const SOURCES = self::PACKAGE_ROOT.'/schema/sources';

    private ?TempTree $tmp = null;

    /** A full regenerated tree lands here (~17 MB per call); it MUST be
     *  removed, because Infection runs this class once per owned mutant. */
    private function tmpDir(string $tag): string
    {
        $this->tmp ??= new TempTree;
        return $this->tmp->make('tlgen-'.$tag);
    }

    protected function tearDown(): void
    {
        $this->tmp?->cleanup();
        $this->tmp = null;
    }

    public function test_regenerate_writes_outputs_and_manifest(): void
    {
        $out = $this->tmpDir('out');
        $result = (new SchemaRegenerator)->regenerate(self::SOURCES, $out);

        self::assertFileExists($out.'/src/Schema/Generated/schema-manifest.json');
        // Migration generation is banned (owner verbatim ruling): regeneration
        // ships models/data/factories + manifest only, never a migrations dir.
        self::assertFileDoesNotExist($out.'/src/Schema/Generated/migrations');
        self::assertFileExists($out.'/src/Schema/Generated/Models/TlUser.php');
        self::assertFileExists($out.'/src/Schema/Generated/Data/Types/TlUserAbstractData.php');
        self::assertFileExists($out.'/src/Schema/Generated/Factories/TlUserFactory.php');
        self::assertGreaterThan(1000, $result['counts']['constructors']);
        self::assertSame(0, $result['counts']['tables'], 'no tables are derived by regeneration anymore');
        $manifest = json_decode((string) file_get_contents($out.'/src/Schema/Generated/schema-manifest.json'), true);
        self::assertSame($result['manifest']['hash'], $manifest['hash']);
    }

    public function test_deterministic(): void
    {
        $a = $this->tmpDir('a');
        $b = $this->tmpDir('b');
        (new SchemaRegenerator)->regenerate(self::SOURCES, $a);
        (new SchemaRegenerator)->regenerate(self::SOURCES, $b);
        self::assertSame(
            sha1_file($a.'/src/Schema/Generated/schema-manifest.json'),
            sha1_file($b.'/src/Schema/Generated/schema-manifest.json'),
        );
        $ita = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($a.'/src/Schema/Generated', \FilesystemIterator::SKIP_DOTS));
        $count = 0;
        foreach ($ita as $fa) {
            if (! $fa->isFile()) {
                continue;
            }
            $rel = substr($fa->getPathname(), strlen($a.'/src/Schema/Generated'));
            self::assertSame(sha1_file($fa->getPathname()), sha1_file($b.'/src/Schema/Generated'.$rel), "differs: {$rel}");
            $count++;
        }
        self::assertGreaterThan(10, $count);
    }

    public function test_regenerate_wipes_stale_outputs(): void
    {
        // Night W4: the wipe path is a shell-free recursive delete; stale
        // files in nested generated trees must not survive a regeneration.
        // The ship dir (src/Laravel/Migrations) is DIFFERENT after W-04:
        // a banner-less file is hand-authored and must never be purged —
        // it is preserved and reported in `left`; only a GENERATED-banner
        // stale migration is swept when prune() is opted in.
        $out = $this->tmpDir('wipe');
        mkdir($out.'/src/Schema/Generated/Models/deep', 0777, true);
        file_put_contents($out.'/src/Schema/Generated/Models/deep/Stale.php', '<?php // stale');
        mkdir($out.'/src/Laravel/Migrations', 0777, true);
        file_put_contents($out.'/src/Laravel/Migrations/stale.php', '<?php // hand-authored');
        file_put_contents($out.'/src/Laravel/Migrations/stale-generated.php', '<?php // GENERATED — do not edit; run artisan teleframe:regenerate');

        $warnings = [];
        $engine = (new SchemaRegenerator(static function (string $message) use (&$warnings): void {
            $warnings[] = $message;
        }))->shipNamespaces(['messages']);
        $result = $engine->regenerate(self::SOURCES, $out);

        self::assertFileDoesNotExist($out.'/src/Schema/Generated/Models/deep/Stale.php');
        self::assertFileDoesNotExist($out.'/src/Schema/Generated/Models/deep');
        self::assertFileExists($out.'/src/Schema/Generated/Models/TlUser.php');
        // W-04 default: banner-less hand-authored migration survives, GENERATED stale is kept (warn, not swept).
        self::assertFileExists($out.'/src/Laravel/Migrations/stale.php');
        self::assertFileExists($out.'/src/Laravel/Migrations/stale-generated.php');
        self::assertContains('stale.php', $result['ship']['left']);
        self::assertContains('stale-generated.php', $result['ship']['left']);
        // Both findings are asserted through the sink, never printed: stderr
        // output makes Infection's initial run stop the child (exit 143).
        self::assertCount(2, $warnings);
        self::assertStringContainsString('leaving GENERATED stale migration', implode("\n", $warnings));
        self::assertStringContainsString('leaving unrecognized hand-authored migration', implode("\n", $warnings));

        // prune() opt-in sweeps only the GENERATED-banner file.
        $warnings = [];
        $engine->prune(true)->regenerate(self::SOURCES, $out);
        self::assertFileExists($out.'/src/Laravel/Migrations/stale.php', 'hand-authored migration must survive even with --prune');
        self::assertFileDoesNotExist($out.'/src/Laravel/Migrations/stale-generated.php');
        self::assertCount(1, $warnings, 'only the surviving hand-authored file warns');
        self::assertStringContainsString('stale.php', $warnings[0]);
    }

    public function test_count_gate_blocks_and_force_bypasses(): void
    {
        $out = $this->tmpDir('gate');
        mkdir($out.'/src/Schema/Generated', 0777, true);
        file_put_contents($out.'/src/Schema/Generated/schema-manifest.json', json_encode([
            'counts' => ['constructors' => 10000],
        ]));

        $engine = new SchemaRegenerator;
        try {
            $engine->regenerate(self::SOURCES, $out);
            self::fail('expected TlRegenerateException');
        } catch (TlRegenerateException $e) {
            self::assertStringContainsString('30%', $e->getMessage());
        }

        $result = $engine->force(true)->regenerate(self::SOURCES, $out);
        self::assertGreaterThan(0, $result['counts']['constructors']);
    }
}
