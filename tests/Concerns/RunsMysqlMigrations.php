<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Concerns;

use PDO;
use RuntimeException;

/**
 * MySQL track plumbing: real connection config, a disposable DATABASE per test
 * class, and the FULL curated dial.
 *
 * ## WHY THIS EXISTS — the gap it closes
 *
 * Every foreign-key claim in this repository, until this trait, was proven on
 * SQLite with `PRAGMA foreign_keys = ON`. That pragma is real, and
 * `tests/Schema/Mirror/RelationConstraintTestCase.php` is right that it must be
 * read back. But SQLite is not the engine that will hold the data, and the two
 * disagree in ways a pragma cannot arbitrate:
 *
 *   - error 3780 — referencing and referenced columns differ in signedness.
 *     SQLite does not model column signedness; MySQL refuses the constraint.
 *   - error 6125 / 1059 — a missing unique key on the parent, or an
 *     auto-generated constraint name above 64 characters.
 *   - error 1170 — a TEXT/BLOB column inside a PRIMARY KEY.
 *   - error 1101 — TEXT NOT NULL DEFAULT ''.
 *
 * All four are catalogued in `tests/Schema/MySqlDialPortabilityTest.php`, and
 * that suite exists precisely because they are "untestable against the default
 * (SQLite) run". It is a SOURCE SCANNER. A source scanner is not a gate: it
 * proves the migration text avoids four known shapes, and proves nothing about
 * whether the resulting schema is accepted by the engine.
 *
 * ## THE DESIGN, and why it defaults to SKIP
 *
 * Mirrors `RunsPostgresMigrations` exactly, including the default-SKIP: a local
 * `composer verify` on a machine without MySQL must stay green, while an opt-in
 * run that cannot reach the database must FAIL rather than skip. A track that
 * silently skips is a track nobody reads.
 *
 * Environment:
 *   TELEFRAME_MYSQL=1              force the track ON
 *   TELEFRAME_MYSQL_HOST           default 127.0.0.1
 *   TELEFRAME_MYSQL_PORT           default 3306
 *   TELEFRAME_MYSQL_DATABASE       default teleframe_mysql_track
 *   TELEFRAME_MYSQL_USER           default teleframe_track
 *   TELEFRAME_MYSQL_PASSWORD       default TrackLocal!2026
 *   TELEFRAME_MYSQL_SKIP           default 0 (set to 1 to skip explicitly)
 *
 * ## WHY THE PASSWORD DEFAULT IS NOT `tracklocalonly`
 *
 * Measured 2026-10-04 on this host: `SHOW VARIABLES LIKE 'validate_password%'`
 * reports `policy=MEDIUM`, `length=8`, `mixed_case_count=1`,
 * `number_count=1`, `special_char_count=1`, so the plan's literal
 * `tracklocalonly` is refused with `ERROR 1819 (HY000)` at CREATE USER. The
 * default is therefore a policy-compliant loopback throwaway. It is still a
 * throwaway on a socket bound to 127.0.0.1, in the same category as the
 * `nf5prooflocal` already committed in bin/prove-mysql-curated-dial.php, and CI
 * never uses it — CI runs as `root` with an empty password. See
 * `.brain/decisions/D-014-mysql-track-scratch-password.md`. No real credential
 * appears here, and `validate_password` was NOT relaxed to make the fixture fit.
 */
trait RunsMysqlMigrations
{
    /** @var array{host:string,port:string,database:string,username:string,password:string}|null */
    protected static ?array $mysqlConfigCache = null;

    /** @return array{host:string,port:string,database:string,username:string,password:string} */
    protected static function mysqlConnectionConfig(): array
    {
        if (self::$mysqlConfigCache !== null) {
            return self::$mysqlConfigCache;
        }

        // WHY THE PASSWORD IS NOT RESOLVED LIKE ITS FOUR NEIGHBOURS.
        //
        // The other four use `?:`, which is correct for them: an empty host, port,
        // database or username is meaningless, so falling back to the local value
        // is the only sane reading. A password is DIFFERENT — an empty password is
        // a REAL, DELIBERATE configuration, and it is exactly what the CI service
        // uses (`mysql:8.4` with MYSQL_ALLOW_EMPTY_PASSWORD=yes gives root no
        // password at all).
        //
        // MEASURED on pipeline 1592, where this bit and produced 56 errors:
        //
        //   PDOException: SQLSTATE[HY000] [1045] Access denied for user
        //   'root'@'2001:db8:1::6' (using password: YES)
        //
        // `getenv()` returns `false` when a variable is UNSET and `''` when it is
        // set to empty. `?:` collapses those two cases together, so CI's
        // `TELEFRAME_MYSQL_PASSWORD: ""` was indistinguishable from "not configured"
        // and was silently replaced by the committed loopback throwaway
        // `TrackLocal!2026`. The harness then presented a local-only credential to a
        // server whose root has none — hence `using password: YES` against an
        // empty-password account.
        //
        // The fix is to distinguish UNSET from EMPTY, which is the only distinction
        // that carries meaning here. `getenv()` returning `false` still selects the
        // local default, so a developer's unconfigured run is unchanged.
        $password = getenv('TELEFRAME_MYSQL_PASSWORD');

        return self::$mysqlConfigCache = [
            'host' => (string) (getenv('TELEFRAME_MYSQL_HOST') ?: '127.0.0.1'),
            'port' => (string) (getenv('TELEFRAME_MYSQL_PORT') ?: '3306'),
            'database' => (string) (getenv('TELEFRAME_MYSQL_DATABASE') ?: 'teleframe_mysql_track'),
            'username' => (string) (getenv('TELEFRAME_MYSQL_USER') ?: 'teleframe_track'),
            'password' => $password === false ? 'TrackLocal!2026' : $password,
        ];
    }

    protected static function mysqlDsn(?string $database = null): string
    {
        $cfg = self::mysqlConnectionConfig();

        return sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            $cfg['host'],
            $cfg['port'],
            $database ?? $cfg['database'],
        );
    }

    /** Fresh PDO outside any testbench app — database lifecycle only. */
    protected static function mysqlLifecyclePdo(): PDO
    {
        $cfg = self::mysqlConnectionConfig();

        // No dbname: a connection whose database was just dropped cannot drop it.
        $dsn = sprintf('mysql:host=%s;port=%s;charset=utf8mb4', $cfg['host'], $cfg['port']);

        return new PDO($dsn, $cfg['username'], $cfg['password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_TIMEOUT => 5,
        ]);
    }

    /**
     * TRUE when the MySQL lane must run.
     *
     * Forced by TELEFRAME_MYSQL=1 — an unreachable database under a forced run
     * is a FAILURE, never a skip, because an opt-in run that silently passes
     * proves nothing. Otherwise the track runs only when the configured server
     * actually answers.
     */
    protected static function mysqlTrackEnabled(): bool
    {
        if ((string) (getenv('TELEFRAME_MYSQL_SKIP') ?: '0') === '1') {
            return false;
        }

        if ((string) (getenv('TELEFRAME_MYSQL') ?: '') === '1') {
            return true;
        }

        try {
            self::mysqlLifecyclePdo()->query('SELECT 1');

            return true;
        } catch (\PDOException) {
            return false;
        }
    }

    /**
     * Drop and recreate the scratch database, so a class never inherits
     * another class's tables. MySQL has no per-class schema the way Postgres
     * uses search_path, so the database IS the disposable unit.
     */
    protected function dropAndCreateMysqlDatabase(?string $database = null): void
    {
        $database ??= self::mysqlConnectionConfig()['database'];

        // Backtick-escaped and validated: this string reaches DDL.
        if (! preg_match('/^[A-Za-z0-9_]+$/', $database)) {
            throw new RuntimeException("refusing to use an unsafe database name: {$database}");
        }

        $pdo = self::mysqlLifecyclePdo();
        $pdo->exec("DROP DATABASE IF EXISTS `{$database}`");
        $pdo->exec("CREATE DATABASE `{$database}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    }
}
