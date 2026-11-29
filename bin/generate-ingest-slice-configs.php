#!/usr/bin/env php
<?php

declare(strict_types=1);

/**
 * generate-ingest-slice-configs.php — derive one Infection scope per Ingest test slice.
 *
 * WHAT IT DOES
 *   1. Rewrites infection/ingest-sliceNN/phpunit.xml to PORTABLE relative paths
 *      (bootstrap="../../vendor/autoload.php", <file>../../tests/...</file>) and
 *      adds the <source><include> block PHPUnit 12 needs to process coverage.
 *   2. Runs each slice's suite with clover coverage (read-only; never mutates src/).
 *   3. Derives the slice's OWNED source set: files under src/Teleframe/Ingest with
 *      coveredstatements > 0.
 *   4. Writes infection/ingest-sliceNN/infection.json5 with source.directories
 *      (relative) + source.excludes (relative to the source dir) for every
 *      NOT-owned entry.
 *   5. Writes infection/ingest-slice-ownership.md (the map) and
 *      .brain/subagents/ingest-slice-ownership.md (the lane report).
 *
 * THE LAYOUT (MEASURED 2026-10-22, not assumed)
 *   The Infection config file lives INSIDE the scope directory, next to its
 *   phpunit.xml:
 *
 *       infection/ingest-sliceNN/infection.json5
 *       infection/ingest-sliceNN/phpunit.xml
 *
 *   WHY — a relative source.directories entry is resolved against TWO DIFFERENT
 *   bases, and they must agree:
 *
 *     * Infection's mutation source set (the Finder) joins the entry to the
 *       CONFIG FILE's directory:
 *         vendor/infection/infection/src/Configuration/PositionalPathsClassifier.php
 *         -> Path::join(dirname($schema->pathname), $directory), canonicalised
 *     * PHPUnit's coverage include-path joins it to the phpUnit.configDir:
 *         vendor/infection/infection/src/TestFramework/PhpUnit/Config/Path/PathReplacer.php
 *
 *   With the config at infection/<scope>.json5 and the phpunit.xml at
 *   infection/<scope>/phpunit.xml the two bases differ by one directory level
 *   and NO single relative path satisfies both:
 *
 *       "../src/..."     -> Finder OK, coverage include-path = infection/src/... (MISS)
 *       "../../src/..."  -> coverage OK,      Finder = <repo>/../src/...     (MISS)
 *
 *   Both failures were MEASURED, not reasoned about:
 *     "Configured source filter (include-path: .../infection/ingest-slice03-rel/../src/Teleframe/Ingest)
 *      does not match any files, code coverage will not be processed" + "No tests executed!"
 *     The "/home/codeh/Documents/projects/src/Teleframe/Ingest" directory does not exist.
 *
 *   Putting the config INSIDE the scope dir makes both bases the same
 *   directory, so "../../src/..." is correct for BOTH. PROVEN by a full
 *   Infection run in that layout: 297 mutants / 104 killed / 0 skipped /
 *   Covered Code MSI 35% — identical to the absolute-path baseline.
 *
 * WHY RELATIVE AT ALL
 *   Absolute paths were what made the committed scopes measure the WRONG tree
 *   (they hardcoded /home/codeh/Documents/projects/teleframe) — a scope measured
 *   in one worktree silently measured another tree's code.
 *
 * USAGE
 *   php bin/generate-ingest-slice-configs.php [--slice=NN[,NN...]] [--no-run]
 *
 *   --slice=NN  limit to specific slice numbers (default: all)
 *   --no-run    rewrite the phpunit.xml files only; do not run coverage
 *   --reuse-clover  reuse a cached clover file per slice instead of re-running
 *                   the slice's suite (the coverage run is the expensive part)
 */
$repoRoot = dirname(__DIR__);
$srcDir = $repoRoot.'/src/Teleframe/Ingest';
$infectionDir = $repoRoot.'/infection';

$only = [];
$run = true;
$reuseClover = false;
foreach (array_slice($argv, 1) as $arg) {
    if (str_starts_with($arg, '--slice=')) {
        foreach (explode(',', substr($arg, 8)) as $n) {
            $n = trim($n);
            if ($n !== '') {
                $only[] = str_pad($n, 2, '0', STR_PAD_LEFT);
            }
        }
    } elseif ($arg === '--no-run') {
        $run = false;
    } elseif ($arg === '--reuse-clover') {
        $reuseClover = true;
    }
}

// ---------------------------------------------------------------- helpers

function fail(string $msg): never
{
    fwrite(STDERR, "ERROR: {$msg}\n");
    exit(1);
}

/** Every regular file under $dir, relative to $dir, sorted. */
function walk(string $dir, string $prefix = ''): array
{
    $out = [];
    foreach (scandir($dir) ?: [] as $entry) {
        if ($entry === '.' || $entry === '..') {
            continue;
        }
        $rel = $prefix === '' ? $entry : $prefix.'/'.$entry;
        if (is_dir($dir.'/'.$entry)) {
            foreach (walk($dir.'/'.$entry, $rel) as $sub) {
                $out[] = $sub;
            }
        } else {
            $out[] = $rel;
        }
    }
    sort($out);

    return $out;
}

/** Top-level entries (files and directories) of $dir. */
function topEntries(string $dir): array
{
    $out = [];
    foreach (scandir($dir) ?: [] as $entry) {
        if ($entry === '.' || $entry === '..') {
            continue;
        }
        $out[] = $entry;
    }
    sort($out);

    return $out;
}

/**
 * Absolute path of a file inside the source dir -> relative path from the source dir.
 */
function relativeToSource(string $abs): ?string
{
    global $srcDir;
    $real = realpath($abs);
    $base = rtrim((string) realpath($srcDir), '/').'/';
    if ($real === false || ! str_starts_with($real, $base)) {
        return null;
    }

    return substr($real, strlen($base));
}

/** Parse a clover file -> map of relative source path => covered statements. */
function parseClover(string $cloverFile): array
{
    $out = [];
    if (! is_file($cloverFile)) {
        return $out;
    }
    $doc = new DOMDocument;
    $doc->load($cloverFile);
    $xpath = new DOMXPath($doc);
    foreach ($xpath->query('//file') ?: [] as $file) {
        /** @var DOMElement $file */
        $name = $file->getAttribute('name');
        $metrics = $xpath->query('metrics', $file)?->item(0);
        if ($metrics === null) {
            continue;
        }
        $covered = (int) $metrics->getAttribute('coveredstatements');
        $rel = relativeToSource($name);
        if ($rel === null) {
            continue;
        }
        if (! isset($out[$rel])) {
            $out[$rel] = ['covered' => 0, 'statements' => 0];
        }
        $out[$rel]['covered'] += $covered;
        $out[$rel]['statements'] += (int) $metrics->getAttribute('statements');
    }

    return $out;
}

/**
 * old path -> new path for every file git has renamed, read out of the history.
 *
 * MEASURED: `git log --follow --name-status` does NOT report the rename for a
 * path that was renamed inside a MERGE commit; `git log -m --diff-filter=R
 * --name-status --format=` does.
 *
 * @return array<string,string>
 */
function gitRenameMap(string $repoRoot): array
{
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }
    $cache = [];
    $cmd = sprintf('cd %s && git log -m --diff-filter=R --name-status --format= 2>/dev/null', escapeshellarg($repoRoot));
    exec($cmd, $out);
    foreach ($out as $line) {
        $parts = preg_split('/\s+/', trim($line));
        if (count($parts) !== 3 || ! str_starts_with($parts[0], 'R')) {
            continue;
        }
        $cache[$parts[1]] = $parts[2];
    }

    return $cache;
}

// ------------------------------------------------- step 1: portable phpunit.xml

$slices = [];
foreach (glob($infectionDir.'/ingest-slice*/phpunit.xml') ?: [] as $xml) {
    if (! preg_match('/ingest-slice(\d{2})\/phpunit\.xml$/', $xml, $m)) {
        continue;
    }
    $slices[] = ['n' => $m[1], 'xml' => $xml];
}
usort($slices, static fn (array $a, array $b): int => strcmp($a['n'], $b['n']));

if ($slices === []) {
    fail('no infection/ingest-sliceNN/phpunit.xml found');
}

echo 'slices found: '.count($slices)."\n";

$renames = gitRenameMap($repoRoot);

foreach ($slices as $slice) {
    if ($only !== [] && ! in_array($slice['n'], $only, true)) {
        continue;
    }
    $doc = new DOMDocument;
    $doc->preserveWhiteSpace = true;
    $doc->formatOutput = true;
    $doc->load($slice['xml']);
    $xpath = new DOMXPath($doc);
    $root = $xpath->query('/phpunit')?->item(0);
    if ($root === null) {
        fail('no <phpunit> root in '.$slice['xml']);
    }
    /** @var DOMElement $root */
    $root->setAttribute('bootstrap', '../../vendor/autoload.php');
    foreach ($xpath->query('//file') ?: [] as $node) {
        /** @var DOMElement $node */
        $cur = trim($node->textContent);
        $abs = str_starts_with($cur, '/')
            ? $cur
            : $repoRoot.'/'.ltrim($cur, './');
        // The committed files carry the PRIMARY worktree's absolute prefix
        // (/home/codeh/Documents/projects/teleframe/tests/...), which must be
        // re-pointed at THIS tree. Anchor on the tests/ or src/ segment rather
        // than on the repo root, because the two trees have different roots.
        $rel = null;
        foreach (['/tests/', '/src/'] as $marker) {
            $pos = strpos($abs, $marker);
            if ($pos !== false) {
                $rel = ltrim(substr($abs, $pos + 1), '/');
                break;
            }
        }
        if ($rel === null) {
            $rel = ltrim(str_replace($repoRoot.'/', '', $abs), '/');
        }
        // Two hops back to the repo root from infection/<scope>/.
        $node->textContent = '../../'.$rel;

        // A slice may name a test file that was RENAMED after the slice was
        // written. Repair it against git history instead of failing the run:
        // a missing <file> is a PHPUnit WARNING, and these slices run with
        // failOnWarning="true", so it silently costs the whole slice its
        // coverage (MEASURED: rc=1, "Test file ... not found", no clover).
        $target = $repoRoot.'/'.$rel;
        if (! is_file($target) && isset($renames[$rel]) && is_file($repoRoot.'/'.$renames[$rel])) {
            $node->textContent = '../../'.$renames[$rel];
            echo "  slice {$slice['n']}: repaired renamed test file {$rel} -> {$renames[$rel]}\n";
        }
    }

    // PHPUnit 12 refuses to process coverage without a <source> filter
    // ("No filter is configured, code coverage will not be processed"), and
    // failOnWarning="true" turns that warning into a non-zero exit code, so
    // no clover file is written and the slice measures NOTHING.
    $source = $xpath->query('/phpunit/source')?->item(0);
    if (! $source instanceof DOMElement) {
        $source = $doc->createElement('source');
        $root->appendChild($source);
    }
    foreach ($xpath->query('/phpunit/source/include | /phpunit/source/exclude') ?: [] as $child) {
        $source->removeChild($child);
    }
    $include = $doc->createElement('include');
    $directory = $doc->createElement('directory', '../../src/Teleframe/Ingest');
    $include->appendChild($directory);
    $source->appendChild($include);

    $xml = $doc->saveXML();
    // DOMDocument keeps the nodes it created on one line; expand them so the
    // committed artefact stays readable.
    $xml = str_replace(
        [
            '<source><include><directory>',
            '</include></source>',
        ],
        [
            "<source>\n        <include>\n            <directory>",
            "\n        </include>\n    </source>",
        ],
        $xml
    );
    file_put_contents($slice['xml'], $xml);
    echo "rewrote {$slice['xml']} (portable relative paths + coverage source)\n";
}

if (! $run) {
    echo "--no-run: stopped after phpunit.xml rewrite\n";
    exit(0);
}

// ------------------------------------------- step 2-3: coverage -> owned set

$ownership = [];
foreach ($slices as $slice) {
    if ($only !== [] && ! in_array($slice['n'], $only, true)) {
        continue;
    }
    $clover = sys_get_temp_dir().'/ingest-slice'.$slice['n'].'-clover.xml';
    if ($reuseClover && is_file($clover)) {
        echo "slice {$slice['n']}: reusing cached clover\n";
    } else {
        @unlink($clover);

        $cmd = sprintf(
            'cd %s && XDEBUG_MODE=coverage timeout -k 5 900 vendor/bin/phpunit -c infection/ingest-slice%s/phpunit.xml --coverage-clover %s --no-output 2>&1',
            escapeshellarg($repoRoot),
            $slice['n'],
            escapeshellarg($clover)
        );
        echo "slice {$slice['n']}: running coverage...\n";
        // exec() APPENDS to the output array, so it must be reset per slice:
        // otherwise a later slice prints the FAILURE of an earlier one.
        $out = [];
        $rc = 0;
        exec($cmd, $out, $rc);
        if (! is_file($clover)) {
            echo "  slice {$slice['n']}: NO CLOVER (rc={$rc})\n";
            foreach (array_slice($out, -12) as $line) {
                echo '  | '.$line."\n";
            }
            fail('slice '.$slice['n'].' produced no coverage file — a scope that measures '
                .'nothing is exactly the hollow run this generator exists to prevent');
        }
    }
    $cov = parseClover($clover);
    $owned = [];
    foreach ($cov as $rel => $m) {
        if ($m['covered'] > 0) {
            $owned[$rel] = $m;
        }
    }
    ksort($owned);
    if ($owned === []) {
        fail('slice '.$slice['n'].' owns NO source file — refusing to write an empty scope');
    }
    $ownership[$slice['n']] = $owned;
    printf("  slice %s: covers %d source files of %d in scope\n", $slice['n'], count($owned), count($cov));
}

// ------------------------- step 3b: assign every file to exactly ONE slice
//
// Coverage OVERLAPS: a slice's suite exercises shared plumbing, so "covered > 0"
// alone would put UpdateIngestor.php in all 11 scopes and mutate it 11 times.
// The owned sets must be DISJOINT, so each source file is assigned to the ONE
// slice whose suite covers the most of its lines (ties -> lowest slice number).
// That is the slice that exercises the file most and therefore the best
// detector for it.

$padded = [];
foreach ($ownership as $n => $owned) {
    $padded[str_pad((string) $n, 2, '0', STR_PAD_LEFT)] = $owned;
}
ksort($padded);
$ownership = $padded;

$byFile = [];
foreach ($ownership as $n => $owned) {
    foreach ($owned as $rel => $m) {
        $byFile[$rel][$n] = $m['covered'];
    }
}

$assigned = [];
$untested = [];
foreach ($byFile as $rel => $bySlice) {
    $max = max($bySlice);
    $winners = array_keys($bySlice, $max, true);
    sort($winners);
    $n = $winners[0];
    $assigned[$n][$rel] = $ownership[$n][$rel];
}

foreach ($assigned as $n => $files) {
    ksort($files);
    $assigned[$n] = $files;
}
ksort($assigned);

// ------------------------------------- step 4: excludes + json5 per slice

$allEntries = topEntries($srcDir);
$allFiles = walk($srcDir);

$written = [];
foreach ($assigned as $n => $owned) {
    $ownedPaths = array_keys($owned);

    // Top-level entries that contain no owned file -> exclude the DIRECTORY name.
    $excludes = [];
    foreach ($allEntries as $entry) {
        $isDir = is_dir($srcDir.'/'.$entry);
        $hasOwned = false;
        foreach ($ownedPaths as $p) {
            if ($p === $entry || str_starts_with($p, $entry.'/')) {
                $hasOwned = true;
                break;
            }
        }
        if (! $hasOwned) {
            $excludes[] = $entry;           // dir name or file name
        } else {
            // Partial subtree: exclude every unowned member individually.
            foreach ($allFiles as $f) {
                if (str_starts_with($f, $entry.'/') && ! in_array($f, $ownedPaths, true)) {
                    $excludes[] = $f;
                }
            }
        }
    }
    sort($excludes);

    $json5 = buildJson5($n, $owned, $excludes);
    $target = $infectionDir.'/ingest-slice'.$n.'/infection.json5';
    file_put_contents($target, $json5);

    // The old top-level layout is superseded; leaving it would leave two
    // competing configs for the same scope, one of them broken.
    $legacy = $infectionDir.'/ingest-slice'.$n.'.json5';
    if (is_file($legacy)) {
        unlink($legacy);
        echo "  removed superseded {$legacy}\n";
    }

    $written[$n] = ['owned' => $owned, 'excludes' => $excludes];
    printf("wrote %s (owned=%d, excludes=%d)\n", $target, count($owned), count($excludes));
}

// A slice that owns no file must have NO scope config: a leftover config would
// mutate files another slice owns (duplicate measurement) or nothing at all.
foreach ($slices as $slice) {
    if (isset($written[$slice['n']])) {
        continue;
    }
    $stale = $infectionDir.'/ingest-slice'.$slice['n'].'/infection.json5';
    if (is_file($stale)) {
        unlink($stale);
        echo "  removed empty scope {$stale} (slice {$slice['n']} owns no file)\n";
    }
}

// Machine-readable scope manifest for CI: which scopes exist and what each owns.
$manifest = [
    'generated' => '2026-10-22',
    'generator' => 'bin/generate-ingest-slice-configs.php',
    'source_root' => 'src/Teleframe/Ingest',
    'layout' => 'infection/ingest-sliceNN/infection.json5 + phpunit.xml (config inside scope dir; phpUnit.configDir=".")',
    'slices' => [],
];
foreach ($written as $n => $data) {
    $manifest['slices'][] = [
        'slice' => $n,
        'config' => 'infection/ingest-slice'.$n.'/infection.json5',
        'phpunit' => 'infection/ingest-slice'.$n.'/phpunit.xml',
        'files' => array_keys($data['owned']),
        'statements' => array_sum(array_column($data['owned'], 'statements')),
    ];
}
file_put_contents(
    $infectionDir.'/ingest-slices.json',
    json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n"
);
echo "wrote infection/ingest-slices.json (".count($manifest['slices'])." scopes)\n";

// --------------------------------------------- step 5: the ownership map

$map = buildMap($written, $allEntries, $allFiles);
file_put_contents($infectionDir.'/ingest-slice-ownership.md', $map);
file_put_contents($repoRoot.'/.brain/subagents/ingest-slice-ownership.md', $map);

echo "wrote infection/ingest-slice-ownership.md + .brain/subagents/ingest-slice-ownership.md\n";

/**
 * @param  array<string,array{covered:int,statements:int}>  $owned
 * @param  string[]  $excludes
 */
function buildJson5(string $n, array $owned, array $excludes): string
{
    $ownedList = [];
    foreach ($owned as $rel => $m) {
        $pct = $m['statements'] > 0 ? round(100 * $m['covered'] / $m['statements'], 2) : 0.0;
        $ownedList[] = sprintf('        // %-46s %6.2f%%  (%d/%d statements)', $rel, $pct, $m['covered'], $m['statements']);
    }
    $exList = [];
    foreach ($excludes as $e) {
        $exList[] = '            "'.$e.'"';
    }
    $excludeBlock = $exList === [] ? '        "excludes": []' : "        \"excludes\": [\n".implode(",\n", $exList)."\n        ]";
    $ownedBlock = $ownedList === [] ? '        // (no owned file measured)' : implode("\n", $ownedList);

    return <<<JSON5
    {
        "\$schema": "vendor/infection/infection/resources/schema.json",

        // Slice {$n} of src/Teleframe/Ingest.
        //
        // DERIVED BY bin/generate-ingest-slice-configs.php on 2026-10-22 from a
        // clover coverage run of THIS slice's own suite. Owned set = the files
        // whose covered statements are > 0 in that run:
        //
    {$ownedBlock}
        // Excludes are paths RELATIVE to the source directory (Symfony Finder
        // semantics); an absolute pattern does NOT filter a relative pathname.
        // A DIRECTORY name in excludes removes that whole subtree; a partial
        // subtree has its unowned members excluded by relative file path.
        //
        // PATHS ARE RELATIVE AND PORTABLE. This config file lives INSIDE the
        // scope directory, next to its phpunit.xml, and declares
        // phpUnit.configDir="." — so Infection's mutation source set (resolved
        // against the CONFIG FILE's directory) and PHPUnit's coverage
        // include-path (resolved against the phpUnit configDir) share ONE
        // base directory, and exactly TWO hops reach the repo root:
        //
        //     infection/ingest-slice{$n}/  +  ../../src/Teleframe/Ingest
        //       =  <repo>/src/Teleframe/Ingest
        //
        // MEASURED, not assumed: see .brain/subagents/ingest-slice-ownership.md.
        // A config placed at infection/<scope>.json5 CANNOT work — the two
        // bases then differ by one level and no single relative path satisfies
        // both (measured failures are quoted in the generator's header).
        "source": {
            "directories": [
                "../../src/Teleframe/Ingest"
            ],

    {$excludeBlock}
        },

        "timeout": 120,

        // Without this a timed-out mutant is not counted as escaped and is
        // INVISIBLE in the summary — the exact shape of a hollow run.
        "timeoutsAsEscaped": true,

        "logs": {
            "text": "../ingest-slice{$n}-infection.log",
            "summary": "../ingest-slice{$n}-infection-summary.json",
            "json": "../ingest-slice{$n}-infection.json",
            "perMutator": "../ingest-slice{$n}-infection-per-mutator.md"
        },

        "phpUnit": {
            "configDir": "."
        },

        "mutators": {
            "@default": true
        }
    }

    JSON5;
}

/** @param array<string,array{owned:array,excludes:string[]}> $written */
function buildMap(array $written, array $allEntries, array $allFiles): string
{
    $out = "# Ingest slice ownership map\n\n";
    $out .= "Generated by `bin/generate-ingest-slice-configs.php` on 2026-10-22.\n";
    $out .= "Method: each slice's own suite run with clover coverage. Coverage OVERLAPS\n";
    $out .= "— shared plumbing is exercised by many suites — so a source file is assigned\n";
    $out .= "to EXACTLY ONE slice: the one whose suite covers the most of its lines\n";
    $out .= "(ties -> lowest slice number). The owned sets are disjoint, every file is\n";
    $out .= "mutated once, and a slice that owns no file gets no scope config at all.\n";
    $out .= "A file no slice covers is listed below as UNTESTED: a mutation gate cannot\n";
    $out .= "measure it, and it needs tests before it can be gated.\n\n";
    $out .= "LAYOUT (measured, see the generator header):\n\n";
    $out .= "    infection/ingest-sliceNN/infection.json5   <- Infection config, phpUnit.configDir=\".\"\n";
    $out .= "    infection/ingest-sliceNN/phpunit.xml       <- the slice's own suite + <source> filter\n\n";
    $out .= "The Infection config lives INSIDE the scope directory because a relative\n";
    $out .= "source.directories entry is resolved against TWO bases — the config file's\n";
    $out .= "directory (Infection's Finder) and the phpUnit.configDir (PHPUnit's\n";
    $out .= "coverage include-path). With the config outside the scope directory those\n";
    $out .= "bases differ by one level and no single relative path satisfies both.\n\n";
    $out .= 'Source root: `src/Teleframe/Ingest` ('.count($allEntries).' top-level entries, '.count($allFiles)." files).\n\n";

    $owners = [];
    foreach ($written as $n => $data) {
        foreach (array_keys($data['owned']) as $rel) {
            $owners[$rel][] = $n;
        }
    }

    $out .= "## Per-slice owned set\n\n";
    foreach ($written as $n => $data) {
        $out .= "### slice {$n}\n\n";
        if ($data['owned'] === []) {
            $out .= "_no owned file measured_\n\n";

            continue;
        }
        $out .= "| File | Covered % | covered | statements |\n| --- | --- | --- | --- |\n";
        foreach ($data['owned'] as $rel => $m) {
            $pct = $m['statements'] > 0 ? round(100 * $m['covered'] / $m['statements'], 2) : 0.0;
            $out .= sprintf("| `%s` | %.2f | %d | %d |\n", $rel, $pct, $m['covered'], $m['statements']);
        }
        $out .= "\n";
    }

    $out .= "## Files with NO owner\n\n";
    $unowned = array_values(array_diff($allFiles, array_keys($owners)));
    if ($unowned === []) {
        $out .= "_none — every source file is owned by at least one slice._\n\n";
    } else {
        foreach ($unowned as $f) {
            $out .= "- `{$f}`\n";
        }
        $out .= "\n";
    }

    $out .= "## Files owned by more than one slice\n\n";
    $multi = array_filter($owners, static fn (array $s): bool => count($s) > 1);
    if ($multi === []) {
        $out .= "_none — the owned sets are disjoint._\n\n";
    } else {
        $out .= "| File | slices |\n| --- | --- |\n";
        foreach ($multi as $f => $s) {
            $out .= sprintf("| `%s` | %s |\n", $f, implode(', ', $s));
        }
        $out .= "\n";
    }

    return $out;
}
