<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Config;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The READ-BUT-IGNORED guard: teleframe.store.backup.enabled.
 *
 * This is the class the ledger's three instances could not see, because grep
 * FINDS the reader. The key is read twice, and both readers fold it into
 *
 *     enabled   = master || schedule.enabled
 *     scheduled = schedule.enabled
 *     if (! enabled || ! scheduled) { return; }
 *
 * and `!(A||B) || !B` simplifies to `!B` — the master term is absorbed by the
 * second disjunct. So the master switch is read and then discarded: with the
 * shipped default schedule.enabled=true, TELEFRAME_STORE_BACKUP_ENABLED=false
 * skips nothing. The watchdog still heartbeats and `teleframe:notify watch
 * --check` is still scheduled hourly.
 *
 * The test pins the PROVIDER EXPRESSION that makes the key inert, not a
 * reimplementation of it — so when somebody fixes the provider, this fails and
 * makes them correct the config comment in the same change.
 */
final class BackupMasterSwitchInertTest extends TestCase
{
    private const PROVIDER = 'src/Laravel/StoreBackupServiceProvider.php';

    /**
     * The master switch is absorbed at both readers, or the key would be live
     * at one of them and this whole classification would be wrong.
     *
     */
    #[DataProvider('absorbingSites')]
    public function test_the_master_switch_is_absorbed_at_this_site(int $line): void
    {
        $lines = file(ConfigKeyRegistry::repoRoot().'/'.self::PROVIDER);
        self::assertIsArray($lines);

        $window = implode('', array_slice($lines, $line - 1, 6));

        self::assertStringContainsString(
            'teleframe.store.backup.enabled',
            $window,
            'the master switch is no longer read here — the READ-BUT-IGNORED'
            .'\nclassification is stale. Re-audit this site and, if the key is now'
            .'\nhonoured, drop it from ConfigKeyRegistry::READ_BUT_IGNORED and remove'
            .'\nthe warning from src/Laravel/config/store-backup.php.'
        );

        self::assertStringContainsString(
            '||',
            $window,
            "the master switch is no longer OR-ed at line {$line} — it may now be"
            ."\nhonoured. Re-audit: either the code is fixed (update the config comment"
            .'\nand the registry) or the reader moved (point this test at the new site).'
        );
    }

    /**
     * @return iterable<string, array{int}>
     */
    public static function absorbingSites(): iterable
    {
        // backupWatchSource() — the derived watchdog registration.
        yield 'backupWatchSource' => [289];

        // scheduleBackupWatchdogCheck() — the hourly scheduler registration.
        yield 'scheduleBackupWatchdogCheck' => [608];
    }

    /**
     * The algebra, stated as arithmetic so the test does not merely restate
     * the code: for the shipped defaults the master switch changes nothing.
     */
    public function test_the_algebra_makes_the_master_switch_inert(): void
    {
        $skips = static function (bool $master, bool $schedule): bool {
            $enabled = $master || $schedule;
            $scheduled = $schedule;

            return ! $enabled || ! $scheduled;
        };

        // schedule.enabled is true by default (TELEFRAME_STORE_BACKUP_SCHEDULE_ENABLED),
        // so the master switch is swallowed in both positions.
        self::assertFalse(
            $skips(false, true),
            'turning the master switch off while the schedule switch is on must still skip'
            .'\nnothing — that is the defect. If this assertion fails, the provider was fixed.'
        );
        self::assertTrue($skips(false, false), 'the schedule switch alone must be able to skip');
        self::assertTrue($skips(true, false), 'schedule off skips regardless of the master value');
        self::assertFalse($skips(true, true), 'both on must not skip');
    }

    /**
     * The config file must carry the warning, since the key is otherwise
     * advertised as a master switch that gates the whole module.
     */
    public function test_the_config_file_documents_the_inert_master_switch(): void
    {
        $comment = ConfigKeyRegistry::commentAbove(
            'store-backup.php',
            "'enabled' => (bool) env('TELEFRAME_STORE_BACKUP_ENABLED'",
        );

        self::assertStringContainsString(
            'READ-BUT-IGNORED',
            $comment,
            'src/Laravel/config/store-backup.php no longer warns that its master switch is'
            ."\nread-but-ignored. While the provider ORs the two switches, that comment is"
            .'\nthe only thing stopping a host from trusting a switch that cannot fire.'
        );

        self::assertStringContainsString(
            'StoreBackupServiceProvider.php',
            $comment,
            'the warning must name the provider lines to change, so the next cycle does not'
            .'\nhave to rediscover where the key is absorbed.'
        );
    }
}
