<?php

declare(strict_types=1);

/**
 * COUNT WHAT THE SHARDS ACTUALLY RAN, AND COMPARE IT WITH WHAT THE SUITE IS.
 *
 * WHY A GREEN PIPELINE IS NOT ENOUGH
 * ----------------------------------
 * `bin/verify-shard-partition.php` proves the shard LIST is a total partition.
 * That is a statement about a JSON file. This is a statement about what happened:
 * it reads the JUnit report each shard published and counts the tests that
 * really ran.
 *
 * The gap it closes is the one this repository has already shipped twice — a gate
 * that was green while checking nothing. A shard whose PHPUnit invocation
 * collected nothing exits 0. Its job is green. Its artifact is missing or empty.
 * Nothing else in the pipeline notices. So the count is compared against the
 * number the suite collects, and a shortfall is a FAILURE here.
 *
 * WHY IT RUNS WHEN A SHARD IS RED
 * -------------------------------
 * Because the interesting sentence — "the shards together ran N of N tests" — is
 * most useful precisely when something is already red, where it separates "a real
 * defect" from "a shard that quietly ran half the suite". It does not soften the
 * shard's verdict: each shard's own exit code is the pipeline status.
 *
 * EXIT CODES
 *   0  the shards ran the whole suite (some of it may still be RED — reported here)
 *   1  the shards did NOT run the whole suite, or no reports were published at all
 *   2  usage error
 */
$root = dirname(__DIR__);
chdir($root);

const EXIT_OK = 0;
const EXIT_SHORT = 1;
const EXIT_USAGE = 2;

if (in_array('--help', $argv, true) || in_array('-h', $argv, true)) {
    fwrite(STDOUT, "usage: php bin/rollup-shard-reports.php\n\n"
        ."Reads phpunit-shard-*.xml and asserts the shards together ran every test the\n"
        ."committed phpunit.xml.dist collects. Exit 0 complete · 1 short · 2 usage\n");

    exit(EXIT_USAGE);
}

/**
 * @return array{tests: int, failures: int, errors: int, skipped: int, files: list<string>}
 */
function readReports(string $root): array
{
    $totals = ['tests' => 0, 'failures' => 0, 'errors' => 0, 'skipped' => 0];
    $files = glob($root.'/phpunit-shard-*.xml') ?: [];

    foreach ($files as $file) {
        $previous = libxml_use_internal_errors(true);
        $document = new DOMDocument;
        $loaded = $document->load($file);
        libxml_use_internal_errors($previous);

        if (! $loaded) {
            fwrite(STDERR, 'WARN  '.$file." is not readable XML — counting it as ZERO tests.\n");

            continue;
        }

        foreach ($document->getElementsByTagName('testcase') as $case) {
            $totals['tests']++;

            // A JUnit <testcase> carries at most one of these, and its presence
            // is the failure. Counting the ELEMENTS rather than trusting an
            // attribute is deliberate: a report that reports its own totals can
            // be wrong in exactly the way this job exists to catch.
            $totals['failures'] += $case->getElementsByTagName('failure')->length;
            $totals['errors'] += $case->getElementsByTagName('error')->length;
            $totals['skipped'] += $case->getElementsByTagName('skipped')->length;
        }
    }

    $totals['files'] = array_map('basename', $files);
    sort($totals['files']);

    return $totals;
}

/**
 * How many tests the committed configuration collects. Collection only, no
 * execution, so this is cheap and safe on a red tree.
 *
 * @param  list<string>  $ownedElsewhere  areas NOT run by shards (see below)
 * @return array{total: int, ownedElsewhere: int}
 */
function collectableTests(string $root, array $ownedElsewhere): array
{
    $descriptors = [1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
    $process = proc_open(
        [PHP_BINARY, '-d', 'memory_limit=1G', $root.'/vendor/bin/phpunit', '--no-coverage', '--list-tests'],
        $descriptors,
        $pipes,
        $root,
    );

    if (! is_resource($process)) {
        fwrite(STDERR, "FATAL: could not list the suite's tests — refusing to certify a count I could not obtain.\n");

        exit(EXIT_USAGE);
    }

    $stdout = (string) stream_get_contents($pipes[1]);
    $stderr = (string) stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $status = proc_close($process);

    if ($status !== 0) {
        fwrite(STDERR, "FATAL: phpunit --list-tests exited {$status}: ".trim($stderr)."\n");

        exit(EXIT_USAGE);
    }

    $all = [];
    $owned = 0;

    foreach (explode("\n", $stdout) as $line) {
        if (! str_starts_with(rtrim($line, "\r"), ' - ')) {
            continue;
        }

        $test = trim(substr(rtrim($line, "\r"), 3));

        if ($test === '') {
            continue;
        }

        $all[] = $test;

        foreach ($ownedElsewhere as $path) {
            if (str_contains($test, $path)) {
                $owned++;

                break;
            }
        }
    }

    // The shards are responsible for the whole suite MINUS the areas declared
    // `owned_elsewhere` in ci/phpunit-shards.json, which belong to the
    // mysql-tests / pg-tests jobs (they need a real engine service). Comparing
    // the shard count against the UNADJUSTED total would make this job fail by
    // exactly the number of owned tests on every pipeline, for ever — a gate
    // that is always red teaches people to ignore it, which is worse than no
    // gate. Those tests are not forgotten: bin/verify-shard-partition.php
    // checks that the job this one names really runs them.
    return ['total' => count($all), 'ownedElsewhere' => $owned];
}

/**
 * The `owned_elsewhere` paths, read from the shard config.
 *
 * @return list<string>
 */
function ownedElsewherePaths(string $root): array
{
    $path = $root.'/ci/phpunit-shards.json';

    if (! is_file($path)) {
        return [];
    }

    $config = json_decode((string) file_get_contents($path), true);
    $paths = [];

    foreach ((array) (is_array($config) ? ($config['owned_elsewhere'] ?? []) : []) as $entry) {
        foreach ((array) ($entry['paths'] ?? []) as $relative) {
            // Match on the namespace, which is what --list-tests prints:
            // `tests/MySql` -> `MeRezaRezaei\Teleframe\Tests\MySql\`.
            $relative = (string) $relative;
            $namespace = str_replace('/', '\\', trim($relative, '/'));

            if (str_starts_with($namespace, 'tests')) {
                $namespace = substr($namespace, strlen('tests'));
                $paths[] = 'Tests'.str_replace('\\', '\\', $namespace);
            }
        }
    }

    return $paths;
}

$ownedElsewhere = ownedElsewherePaths($root);
$collectable = collectableTests($root, $ownedElsewhere);
$expected = $collectable['total'] - $collectable['ownedElsewhere'];
$reports = readReports($root);

fwrite(STDOUT, "=== CI SHARD ROLLUP ===\n\n");
fwrite(STDOUT, sprintf("  shard reports found : %d\n", count($reports['files'])));
fwrite(STDOUT, sprintf("  tests the suite collects : %d\n", $collectable['total']));
fwrite(STDOUT, sprintf("  of those, owned by other jobs (not sharded) : %d\n", $collectable['ownedElsewhere']));
fwrite(STDOUT, sprintf("  so the shards are responsible for : %d\n", $expected));
fwrite(STDOUT, sprintf("  tests the shards RAN     : %d\n", $reports['tests']));
fwrite(STDOUT, sprintf("  failures %d · errors %d · skipped %d\n\n", $reports['failures'], $reports['errors'], $reports['skipped']));

foreach ($reports['files'] as $file) {
    fwrite(STDOUT, '    '.$file."\n");
}

fwrite(STDOUT, "\n");

// ── No reports at all is the failure this whole job exists to catch ──────────
if ($reports['files'] === []) {
    fwrite(STDERR, "FAIL  no shard published a JUnit report.\n"
        ."      Every shard can be green while running nothing — six jobs that each\n"
        ."      collected zero tests is a green pipeline that proved nothing.\n");

    exit(EXIT_SHORT);
}

if ($expected === 0) {
    fwrite(STDERR, "FATAL: the suite collects ZERO tests, so any count would 'match'. Refusing to certify that.\n");

    exit(EXIT_USAGE);
}

// ── The count must MATCH, not merely be non-zero ────────────────────────────
// `>=` would be the tempting comparison and it is the wrong one: a suite that
// grew by 200 tests would keep passing a `>=` check while the shards ran none of
// them. A shard list that has drifted behind the suite must FAIL, because the
// moment it stops matching, the new tests are decoration again — which is how 355
// tests once sat in this repository unregistered and green.
if ($reports['tests'] !== $expected) {
    fwrite(STDERR, sprintf(
        "FAIL  the shards ran %d tests; the suite collects %d. Short by %d.\n"
        ."      A shortfall here means tests exist that no shard executed. That is invisible\n"
        ."      everywhere else in the pipeline, and it is worse than a slow job.\n"
        ."      Re-run bin/verify-shard-partition.php to see whether the shard list has drifted.\n",
        $reports['tests'],
        $expected,
        $expected - $reports['tests'],
    ));

    exit(EXIT_SHORT);
}

fwrite(STDOUT, "OK  the shards together ran every test the suite collects.\n\n");

// ── The honest part: say what the shards found, out loud ────────────────────
if ($reports['failures'] > 0 || $reports['errors'] > 0) {
    fwrite(STDOUT, sprintf(
        "NOTE  %d failure(s) and %d error(s) across the shards. Those are REAL and belong to the\n"
        ."      lanes that own them — reported here, never smoothed over, never skipped to make\n"
        ."      the sharding look successful. Each shard's own exit code is the pipeline verdict.\n\n",
        $reports['failures'],
        $reports['errors'],
    ));
}

exit(EXIT_OK);
