<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Schema;

use MeRezaRezaei\Teleframe\Schema\Generator\SchemaRegenerator;
use MeRezaRezaei\Teleframe\Tests\Support\TempTree;
use PHPUnit\Framework\TestCase;

/**
 * W-04 regression: `regenerate --ship` must NEVER silently delete a
 * hand-authored migration outside the explicit allow-list. Safe default:
 * purge only files whose basename matches the allow-list (nothing is purged
 * by default — matching files are preserved, unmatched ones are warned and
 * left in place); `--prune` sweeps only stale GENERATED-banner regenerable
 * artifacts, never hand-authored files.
 */
final class SchemaFixesW04Test extends TestCase
{
    private const PACKAGE_ROOT = __DIR__.'/../..';

    private const SOURCES = self::PACKAGE_ROOT.'/schema/sources';

    private const HAND_AUTHORED = '2026_09_05_000000_create_fake_widgets_table.php';

    private ?TempTree $tmp = null;

    /** The ship dir is a full regenerated tree (~17 MB); it MUST be removed:
     *  a leak here is multiplied by every mutant the gate runs. */
    private function shipDir(): string
    {
        $this->tmp ??= new TempTree;
        $dir = $this->tmp->make('w04');
        mkdir($dir.'/src/Laravel/Migrations', 0777, true);

        return $dir;
    }

    protected function tearDown(): void
    {
        $this->tmp?->cleanup();
        $this->tmp = null;
    }

    /**
     * The warning is an assertion, not process output: a suite that writes to
     * stderr kills Infection's initial test run, which stops on the first byte
     * of stderr and reports the suite as "exit code of 143".
     *
     * @param  list<string>  $warnings
     */
    private function regenerator(array &$warnings): SchemaRegenerator
    {
        return new SchemaRegenerator(static function (string $message) use (&$warnings): void {
            $warnings[] = $message;
        });
    }

    public function test_hand_authored_migration_survives_default_ship(): void
    {
        $out = $this->shipDir();
        file_put_contents($out.'/src/Laravel/Migrations/'.self::HAND_AUTHORED, '<?php

use Illuminate\Database\Migrations\Migration;

return new class extends Migration {
    public function up(): void {}
    public function down(): void {}
};
');

        $warnings = [];
        $result = $this->regenerator($warnings)
            ->shipNamespaces(['messages'])
            ->regenerate(self::SOURCES, $out);

        self::assertFileExists(
            $out.'/src/Laravel/Migrations/'.self::HAND_AUTHORED,
            'W-04: hand-authored migration must survive regenerate --ship with default semantics',
        );
        self::assertContains(self::HAND_AUTHORED, $result['ship']['left'], 'surviving file is reported as left in place');
        self::assertSame([self::HAND_AUTHORED], $result['ship']['left']);
        self::assertCount(1, $warnings, 'the leave-in-place finding is reported through the sink');
        self::assertStringContainsString('[teleframe][W-04] leaving unrecognized hand-authored migration', $warnings[0]);
        self::assertStringContainsString(self::HAND_AUTHORED, $warnings[0]);
    }

    public function test_hand_authored_migration_survives_prune_opt_in(): void
    {
        $out = $this->shipDir();
        file_put_contents($out.'/src/Laravel/Migrations/'.self::HAND_AUTHORED, '<?php // hand-authored, no banner');

        $warnings = [];
        $result = $this->regenerator($warnings)
            ->shipNamespaces(['messages'])
            ->prune(true)
            ->regenerate(self::SOURCES, $out);

        self::assertFileExists($out.'/src/Laravel/Migrations/'.self::HAND_AUTHORED, '--prune must never touch a hand-authored file');
        self::assertContains(self::HAND_AUTHORED, $result['ship']['left']);
        self::assertCount(1, $warnings, 'even under --prune, the hand-authored leave is reported');
        self::assertStringContainsString('[teleframe][W-04] leaving unrecognized hand-authored migration', $warnings[0]);
    }

    public function test_bare_stale_migration_is_left_not_deleted(): void
    {
        $out = $this->shipDir();
        $stale = '2020_01_01_000000_create_obsolete_table.php';
        file_put_contents($out.'/src/Laravel/Migrations/'.$stale, '<?php // stale, hand-authored');

        $warnings = [];
        $result = $this->regenerator($warnings)
            ->shipNamespaces(['messages'])
            ->regenerate(self::SOURCES, $out);

        self::assertFileExists($out.'/src/Laravel/Migrations/'.$stale, 'unmatched stale file is left, never deleted');
        self::assertContains($stale, $result['ship']['left']);
        self::assertCount(1, $warnings);
        self::assertStringContainsString($stale, $warnings[0]);
    }

    public function test_prune_only_sweeps_generated_banner_artifacts(): void
    {
        $out = $this->shipDir();
        $stale = '2020_01_01_000000_create_obsolete_table.php';
        file_put_contents($out.'/src/Laravel/Migrations/'.$stale, '<?php // GENERATED — do not edit; run artisan teleframe:regenerate');

        $warnings = [];
        $result = $this->regenerator($warnings)
            ->shipNamespaces(['messages'])
            ->prune(true)
            ->regenerate(self::SOURCES, $out);

        self::assertFileDoesNotExist($out.'/src/Laravel/Migrations/'.$stale, '--prune sweeps a stale GENERATED artifact');
        self::assertNotContains($stale, $result['ship']['left']);
        self::assertSame([], $warnings, 'a swept GENERATED artifact emits no warning');
    }
}
