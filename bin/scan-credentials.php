#!/usr/bin/env php
<?php

declare(strict_types=1);

// Credential guard — "session strings are credentials" (AGENTS.md hard rule).
//
// Why this exists: the 2026-09-14 verbatim archive carried a REAL Telegram
// session string twice, inside the `session` column of a pasted SQLSTATE
// INSERT error. It reached git (and the remote) before anyone looked. The
// 2026-09-24 user directive is explicit — "no real telegram session should not
// get into client" — and a rule nobody can run is not a rule.
//
// WHAT IT SCANS (2026-09-26 rewrite; the four bypasses an audit found):
//   1. THE WORKING TREE, TRACKED **AND** UNTRACKED. The file set is
//      `git ls-files --cached --others --exclude-standard`, so an untracked,
//      un-staged file is scanned: the pre-commit window — the exact moment a
//      warning is worth most — used to be invisible. Outside a checkout it
//      falls back to a recursive walk with the same exclusions.
//   2. BASE64-SHAPED RUNS >= --min chars (default 200), CONTIGUOUS *OR*
//      FRAGMENTED. A fragmented run is one whose chunks are separated only by
//      "transparent" characters (whitespace, quotes, brackets, `=`, …); an
//      8 x 150-char split no longer passes. A qualifying fragment must still
//      contain a contiguous chunk of >= max(32, min/2) chars, so a file of
//      many short tokens cannot accumulate into a false positive.
//   3. BINARY FILES ARE SCANNED, up to --binary-prefix bytes (default 1 MiB).
//      They are no longer skipped wholesale, and a binary tail past the
//      prefix is counted and reported rather than quietly ignored.
//   4. GIT HISTORY, UNBOUNDED by default (--history=N to bound it, --history=0
//      to switch it off), reachable from EVERY ref (--history-refs=HEAD to
//      narrow to the current branch). This is the SEC-1 shape: a secret
//      committed once on some branch and only later redacted in the working
//      tree. Both surviving blobs of the 2026-09-14 exposure sit on
//      cycle-9/cycle-10 refs, NOT on main's ancestry — a HEAD-only reach, or a
//      fixed recent window, would miss exactly the case the guard exists for.
//      Unbounded costs 0.6 s more than the last 200 commits per ref on this
//      repo, so completeness is the default. With --history=0 the clean line
//      says history is NOT scanned, out loud.
//   5. THE OBJECT SET ITSELF IS CHECKED FOR COMPLETENESS (2026-09-27).
//      Unbounded reach is a coverage claim, and a claim is only true if the
//      repository actually contains the history it reaches for. Pipeline
//      #206's credential-guard job was GREEN on a `--depth 20` clone while a
//      receipted session sat 84 commits back in the real history, and this
//      guard printed "every commit reachable from all" over that truncated
//      object set — the guard manufacturing the silent omission it exists to
//      prevent. So: a shallow object set is DETECTED (git's own
//      --is-shallow-repository, cross-checked against the .git/shallow
//      marker), the run states how many commits were actually scanned, and
//      the run exits 3, INCOMPLETE. Completeness can also come back UNKNOWN,
//      when git cannot be asked and no marker can be read — UNKNOWN is
//      treated exactly like truncated, because it is. There is no flag to
//      switch this off: it is the guard's ability to tell a pass from a
//      partial look.
//
// WHAT IT STILL DOES NOT COVER — every one of these is printed in the summary
// line, so a "clean" result is never read as more than it is:
//   * .gitignore'd paths (vendor/, tgweb/, .opencode/, .env, composer.lock)
//     unless --include-ignored;
//   * bytes past --binary-prefix in a binary file;
//   * bytes past --max-bytes in any file;
//   * anything past --max-total-bytes — a capped scan exits 3, INCOMPLETE,
//     never 0;
//   * history older than --history commits;
//   * commits before a SHALLOW clone's boundary — they were never fetched, so
//     the count is a lower bound, printed with the boundary sha, exit 3;
//   * dangling objects reachable from no ref.
//
//   HISTORY BASELINE. A history finding whose blob SHA is listed in
//   .credential-guard-baseline (repo root) is reported as ACCEPTED and does not
//   fail the gate. That file exists because this repo's OWN history still holds
//   the 2026-09-14 exposure: purging it is SEC-3 and is user-gated, so a
//   default-on history scan would otherwise be red forever and get disabled.
//   A baseline is a receipt, not a pardon — every accepted hit is printed on
//   every run, and deleting the line makes the gate red again.
//
// WHAT IT NEVER DOES: print a matched value. A finding reports path, line,
// length, shape and a short hash of the *finding identity* — never the matched
// characters — so a redacted CI log cannot leak the secret it just caught. The
// same rule covers the coverage lines: they carry counts, shas and paths, and
// no scanned bytes.
//
// EXIT CODES. 0 = clean · 1 = findings · 2 = usage error · 3 = scan INCOMPLETE.
// "Incomplete" is not a soft pass: a byte cap, a shallow (truncated) object
// set, or an object set whose completeness could not be determined all exit 3,
// never 0, because none of them can rule out a credential outside what was
// reached. A FINDING still exits 1 even on an incomplete run — a caller is
// never handed "incomplete" in place of "there is a problem", and a shallow
// clone with a real hit is a real hit, not a partial one.
//
// Usage: php bin/scan-credentials.php [options]
//   --min=N              minimum credential run length (default 200, >= 32)
//   --root=DIR           tree to scan (default: repo root)
//   --history=N|all      commits of history to scan; 0 = off (default: all)
//   --history-refs=REV   refs the history scan reaches (default "all")
//   --history-baseline=F accepted-history file (default: <root>/.credential-guard-baseline;
//                        "none" to accept nothing, so any history hit fails)
//   --no-fragment        disable the fragmented-run pass (faster, weaker)
//   --binary-prefix=N    bytes of a binary file to scan (default 1048576)
//   --max-bytes=N        per-file byte cap (default 8388608)
//   --max-total-bytes=N  whole-scan byte cap (default 268435456)
//   --include-ignored    also walk .gitignore'd paths (slow, very noisy)
//   --quiet              suppress the clean/summary lines only
//   exit 0 = clean · 1 = findings · 2 = usage error · 3 = scan incomplete

const ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789+/';

/**
 * "Transparent" characters: a fragment boundary that does not break a run for
 * the fragmentation pass — whitespace, quoting, bracketing, separators and
 * base64 padding. Everything else (letters outside the alphabet, control
 * bytes) is a hard break.
 */
const TRANSPARENT = " \t\n\r\v\f\"'`\\,;:()[]{}<>|="
    ."\x00\x01\x02\x03\x04\x05\x06\x07\x0b\x0e\x0f"
    ."\x10\x11\x12\x13\x14\x15\x16\x17\x18\x19\x1a\x1b\x1c\x1d\x1e\x1f\x7f";

/**
 * A fragmented run may be at most this many chunks. A split credential is a
 * handful of pieces; a generated PHP file's use-import block glues 66 of them
 * (class names carrying an embedded crc32, e.g.
 * TlMessagesSearchResultsCalendarSearchReB1534ec0e56fChats) and that must not
 * read as one. Measured on this repo: the real 2026-09-14 exposure is 12
 * chunks, an 8 x 150 split is 8, the generated-model false positive is 66.
 */
const FRAG_MAX_CHUNKS = 24;

/** Directory names never walked, at any depth. */
const SKIP_DIRS = ['.git', 'vendor', 'node_modules', '.opencode', '.ruff_cache', '.phpunit.result.cache'];

$root = dirname(__DIR__);
$min = 200;
$history = -1; // unbounded: see the header; --history=N bounds it, =0 disables
$quiet = false;
$fragment = true;
$binaryPrefix = 1048576;
$maxBytes = 8388608;
$maxTotalBytes = 268435456;
$includeIgnored = false;
$historyRefs = 'all';
$baselineFile = null;

$usage = static function (string $message): void {
    fwrite(STDERR, "scan-credentials: {$message}\n");
    fwrite(STDERR, "usage: php bin/scan-credentials.php [--min=N] [--root=DIR] [--history=N|all] [--no-fragment]\n");
    fwrite(STDERR, "         [--history-refs=all|HEAD] [--history-baseline=F|none] [--binary-prefix=N]\n");
    fwrite(STDERR, "         [--max-bytes=N]\n");
    fwrite(STDERR, "         [--max-total-bytes=N] [--include-ignored] [--quiet]\n");
    exit(2);
};

foreach (array_slice($argv, 1) as $arg) {
    if (str_starts_with($arg, '--min=')) {
        $min = (int) substr($arg, 6);
        if ($min < 32) {
            $usage('--min must be >= 32');
        }

        continue;
    }
    if (str_starts_with($arg, '--root=')) {
        $root = rtrim(substr($arg, 7), '/');
        if ($root === '') {
            $usage('--root must not be empty');
        }

        continue;
    }
    if (str_starts_with($arg, '--history-baseline=')) {
        $baselineFile = substr($arg, 19);
        if ($baselineFile === 'none') {
            $baselineFile = '';

            continue;
        }
        if ($baselineFile === '') {
            $usage('--history-baseline must be a path or "none"');
        }

        continue;
    }
    if (str_starts_with($arg, '--history-refs=')) {
        $historyRefs = substr($arg, 15);
        if ($historyRefs === '') {
            $usage('--history-refs must not be empty ("all" or a rev, e.g. HEAD)');
        }

        continue;
    }
    if (str_starts_with($arg, '--history=')) {
        $raw = substr($arg, 10);
        if ($raw === 'all') {
            $history = -1;

            continue;
        }
        $history = (int) $raw;
        if ($history < 0) {
            $usage('--history must be >= 0 or "all"');
        }

        continue;
    }
    if (str_starts_with($arg, '--binary-prefix=')) {
        $binaryPrefix = (int) substr($arg, 17);
        if ($binaryPrefix < 1) {
            $usage('--binary-prefix must be >= 1');
        }

        continue;
    }
    if (str_starts_with($arg, '--max-bytes=')) {
        $maxBytes = (int) substr($arg, 13);
        if ($maxBytes < 1) {
            $usage('--max-bytes must be >= 1');
        }

        continue;
    }
    if (str_starts_with($arg, '--max-total-bytes=')) {
        $maxTotalBytes = (int) substr($arg, 19);
        if ($maxTotalBytes < 1) {
            $usage('--max-total-bytes must be >= 1');
        }

        continue;
    }
    if ($arg === '--include-ignored') {
        $includeIgnored = true;

        continue;
    }
    if ($arg === '--no-fragment') {
        $fragment = false;

        continue;
    }
    if ($arg === '--quiet') {
        $quiet = true;

        continue;
    }
    $usage("unknown option: {$arg}");
}

if (! is_dir($root)) {
    $usage("root not a directory: {$root}");
}

/** Run a git subcommand, returning stdout ('' on any failure). */
$git = static function (string $root, array $parts): string {
    $proc = proc_open(['git', '-C', $root, ...$parts], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    if (! is_resource($proc)) {
        return '';
    }
    $raw = stream_get_contents($pipes[1]) ?: '';
    fclose($pipes[1]);
    fclose($pipes[2]);
    proc_close($proc);

    return $raw;
};

/** Exactly $n bytes from a stream, or fewer at EOF. */
$read = static function ($handle, int $n): string {
    $buf = '';
    while (strlen($buf) < $n) {
        $chunk = fread($handle, $n - strlen($buf));
        if ($chunk === false || $chunk === '') {
            break;
        }
        $buf .= $chunk;
    }

    return $buf;
};

// ---------------------------------------------------------------------------
// 1. Enumeration — TRACKED + UNTRACKED-NOT-IGNORED.
// ---------------------------------------------------------------------------

$isCheckout = is_dir($root.'/.git');
$trackedFiles = [];
$files = [];
$mode = 'recursive walk (no git checkout)';

if ($isCheckout) {
    $mode = 'git working tree (tracked + untracked)';
    $split = static function (string $raw): array {
        $out = [];
        foreach (explode("\0", $raw) as $path) {
            if ($path !== '') {
                $out[] = $path;
            }
        }

        return $out;
    };
    $trackedFiles = $split($git($root, ['ls-files', '-z', '--cached']));
    $others = $includeIgnored
        ? $split($git($root, ['ls-files', '-z', '--others']))
        : $split($git($root, ['ls-files', '-z', '--others', '--exclude-standard']));
    $files = array_values(array_unique([...$trackedFiles, ...$others]));
    sort($files);
    sort($trackedFiles);
} else {
    $it = new RecursiveIteratorIterator(
        new RecursiveCallbackFilterIterator(
            new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
            static fn ($cur): bool => ! ($cur->isDir() && in_array($cur->getFilename(), SKIP_DIRS, true))
        ),
        RecursiveIteratorIterator::SELF_FIRST
    );
    /** @var SplFileInfo $file */
    foreach ($it as $file) {
        if (! $file->isFile() || ! $file->isReadable()) {
            continue;
        }
        $files[] = substr($file->getPathname(), strlen($root) + 1);
    }
    sort($files);
    $trackedFiles = $files;
}

$trackedLookup = array_flip($trackedFiles);

// ---------------------------------------------------------------------------
// 1a. TRUNCATION — is this object set the WHOLE history, or a slice of it?
//
// Unbounded history reach is a COVERAGE CLAIM, and a claim is only true when
// the repository holds the history it is reached over. A `--depth N` clone is
// a documented, entirely reasonable CI configuration and it is not a
// repository: the commits before the shallow boundary were never fetched.
// Pipeline #206 ran exactly that, and this guard reported "every commit
// reachable from all" over it. Three states, and only three:
//
//   complete — the .git/shallow marker is absent, which is what a full clone
//              looks like. Unbounded reach is then a true claim.
//   shallow  — the marker exists and is non-empty (git's own
//              --is-shallow-repository is consulted first and the marker
//              cross-checks it). History reach is a LOWER BOUND: the run
//              names the count it actually scanned and the boundary it stops
//              at, and exits 3, INCOMPLETE.
//   unknown  — git could not be asked AND no marker could be read. Silence
//              would be a claim. So the run says UNKNOWN and exits 3, the
//              same as truncated, because that is what it is.
//
// The fourth state — "assume complete, it probably is" — is the incident, and
// is deliberately not implemented. Detection is not suppressible by a flag: a
// gate that can be told to stop asking is not a gate.
$truncation = ['state' => 'n/a', 'boundary' => 0, 'oldest' => ''];

if ($isCheckout && $history !== 0) {
    // git's own answer, when the installed git has it (2.15+, 2017).
    $verdict = trim($git($root, ['rev-parse', '--is-shallow-repository']));

    // The marker, resolved the way git resolves it: in a LINKED WORKTREE .git
    // is a file, not a directory, so <root>/.git/shallow is the wrong path
    // there and only --git-path knows the real one.
    $candidates = [];
    $markerResolved = false;
    $gitPath = trim($git($root, ['rev-parse', '--git-path', 'shallow']));
    if ($gitPath !== '') {
        $candidates[] = str_starts_with($gitPath, '/') ? $gitPath : $root.'/'.$gitPath;
        $markerResolved = true;
    }
    if (is_dir($root.'/.git')) {
        $candidates[] = $root.'/.git/shallow';
        $markerResolved = true;
    }
    $marker = null;
    foreach (array_unique($candidates) as $candidate) {
        if (is_file($candidate)) {
            $marker = $candidate;

            break;
        }
    }

    // A shallow marker is non-empty by construction (git writes one sha per
    // cut point). A marker that exists but names nothing is a degenerate state
    // git does not produce, so it is treated as evidence of NOTHING in either
    // direction — an anomaly is not a certificate of completeness.
    $shallow = $verdict === 'true' || ($marker !== null && filesize($marker) > 0);

    // Is there a git here at all? --git-dir predates --is-shallow-repository
    // by a decade, so it answers on a git too old to be asked the real
    // question — and when it answers, the marker's ABSENCE is authoritative
    // (a functional git that reports no cut points has no cut points).
    // Without a git, nothing is authoritative and the state is UNKNOWN.
    $gitWorks = trim($git($root, ['rev-parse', '--git-dir'])) !== '';

    $boundaryShas = [];
    if ($shallow && $marker !== null) {
        foreach (explode("\n", (string) @file_get_contents($marker)) as $line) {
            $line = trim($line);
            if ($line !== '') {
                $boundaryShas[] = $line;
            }
        }
    }

    $truncation = [
        'state' => $shallow
            ? 'shallow'
            : ($verdict === 'false' || ($gitWorks && $marker === null && $markerResolved) ? 'complete' : 'unknown'),
        'boundary' => count($boundaryShas),
        'oldest' => $boundaryShas === [] ? '' : substr($boundaryShas[0], 0, 12),
    ];
}

// ---------------------------------------------------------------------------
// 1b. History baseline — blob SHAs whose history hit is a KNOWN, receipted
//     exposure rather than a new one. See the header for why this exists.
// ---------------------------------------------------------------------------

$baselinePath = $baselineFile ?? $root.'/.credential-guard-baseline';
$baselineLabel = str_starts_with($baselinePath, $root.'/') ? substr($baselinePath, strlen($root) + 1) : $baselinePath;
$baseline = [];
// $baselinePath is a string by construction here: the ?? above defaults it,
// --history-baseline=none sets it to ''. The emptiness test is the real one.
if ($baselinePath !== '' && is_file($baselinePath)) {
    foreach (explode("\n", (string) file_get_contents($baselinePath)) as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) {
            continue;
        }
        $sp = strpos($line, ' ');
        $baseline[$sp === false ? $line : substr($line, 0, $sp)] = $sp === false ? '' : trim(substr($line, $sp + 1));
    }
}

// ---------------------------------------------------------------------------
// 2. The scan — one strspn/strcspn walk, no regex, matched text never retained.
// ---------------------------------------------------------------------------

/**
 * Longest contiguous credential run and longest qualifying fragmented run.
 *
 * A fragmented run is a group of credential chunks joined only by TRANSPARENT
 * characters. It qualifies when the SOLID chunks — those at least $floor long —
 * add up to $min on their own. The floor is what keeps prose out:
 * "getChannel/createChannel/uploadPart/sendDocument/…" joins across 210 chars
 * but not one chunk reaches 50, so nothing solid accumulates and it is not a
 * split credential. An 8 x 150 split contributes 1050 solid chars and is caught,
 * trailing 30-char remainder included. Requiring EVERY chunk to clear the floor
 * would instead reject the same split, because a real session does not divide
 * evenly. Known limit, stated rather than hidden: a run deliberately broken
 * into pieces all shorter than $floor (= max(16, min/4)) still passes — that is
 * the same shape as a run below a lowered --min, and the alternative is a gate
 * that fires on English.
 *
 * @return array{0: int, 1: int, 2: int, 3: int} [contiguous, its offset, fragmented, its offset]
 */
// A >= $floor chunk counts toward a fragmented run only if it contains a
// DIGIT, i.e. it is encoded data rather than an identifier. Measured on this
// repo: without the digit test, generated PHP class names —
// 'ChannelAdminLogEventActionChangeAvailableReactionsData', 51 chars of pure
// letters, dozens per file — accumulate past the threshold and the guard
// fails on src/Schema/Generated/. A base64 run of >= 50 characters contains no
// digit with probability (54/64)^50 ~ 1.4%, and a fragmented run needs several
// such chunks to add up, so the test costs almost no real coverage.
// The chunk is passed to strpbrk and dropped; it is never stored or printed.
$encoded = static fn (string $chunk): bool => strpbrk($chunk, '0123456789') !== false;

$scan = static function (string $data, bool $fragment) use ($min, $encoded): array {
    $len = strlen($data);
    if ($len === 0) {
        return [0, 0, 0, 0];
    }
    $floor = max(16, intdiv($min, 4));
    $contiguous = 0;
    $contiguousAt = 0;
    $frag = 0;
    $fragAt = 0;
    $i = 0;
    while ($i < $len) {
        $run = strspn($data, ALPHABET, $i);
        $groupAt = $i;
        if ($run > $contiguous) {
            $contiguous = $run;
            $contiguousAt = $i;
        }
        $i += $run;
        if ($run === 0) {
            $i++; // hard break byte: skip it, never stall

            continue;
        }
        if (! $fragment) {
            $gap = strcspn($data, ALPHABET, $i);
            $i += $gap > 0 ? $gap : 1;

            continue;
        }
        $group = $run;
        $solid = ($run >= $floor && $encoded(substr($data, $groupAt, $run))) ? $run : 0;
        $prev = $run;
        $chunks = 1;
        while ($i < $len) {
            $seps = strspn($data, TRANSPARENT, $i);
            if ($seps === 0) {
                break;
            }
            // PEM/DER line wrapping is 64 columns. A 64-char base64 line
            // followed by a newline is an armoured public key or certificate
            // block, not somebody's session string cut into pieces — treating
            // it as a split would flag every committed public key.
            if ($prev === 64 && ($seps === 1 ? $data[$i] === "\n" : ($seps === 2 && $data[$i] === "\r" && $data[$i + 1] === "\n"))) {
                break;
            }
            $after = $i + $seps;
            $next = strspn($data, ALPHABET, $after);
            if ($next === 0) {
                break;
            }
            $prev = $next;
            $chunks++;
            $group += $seps + $next;
            if ($next > $contiguous) {
                // a chunk swallowed by the group is still a contiguous run
                $contiguous = $next;
                $contiguousAt = $after;
            }
            if ($next >= $floor && $encoded(substr($data, $after, $next))) {
                $solid += $next;
            }
            $i = $after + $next;
        }
        if ($group > $frag && $solid >= $min && $chunks <= FRAG_MAX_CHUNKS) {
            $frag = $group;
            $fragAt = $groupAt;
        }
        $gap = strcspn($data, TRANSPARENT, $i);
        $i += $gap > 0 ? $gap : 1;
    }

    return [$contiguous, $contiguousAt, $frag, $fragAt];
};

$findings = [];
$envFindings = [];

/**
 * Record at most ONE finding per blob: the longest run's extent only.
 * Nothing from the matched text is kept or printed.
 */
$absorb = static function (string $label, string $data, int $cap, bool $isBinary, string $key = '') use ($scan, $fragment, $min, &$findings): void {
    if (strlen($data) > $cap) {
        $data = substr($data, 0, $cap);
    }
    if ($data === '') {
        return;
    }
    [$contiguous, $contiguousAt, $frag, $fragAt] = $scan($data, $fragment);
    $longest = max($contiguous, $frag);
    if ($longest < $min) {
        return;
    }
    $at = $contiguous >= $frag ? $contiguousAt : $fragAt;
    // The line the run STARTS on. Only the offset is used; the matched bytes
    // are never captured into a variable that could reach the report.
    $line = substr_count(substr($data, 0, $at), "\n") + 1;
    $findings[] = [
        'file' => $label,
        'key' => $key !== '' ? $key : 'path:'.$label,
        'line' => $line,
        'length' => $longest,
        'shape' => $contiguous >= $frag ? 'contiguous' : 'fragmented',
        'binary' => $isBinary,
        'ref' => substr(hash('sha256', $label.':'.$longest.':'.$min), 0, 12),
    ];
};

$scanned = 0;
$totalBytes = 0;
$truncatedFiles = 0;
$binaryFiles = 0;
$truncatedBinary = 0;
$incomplete = null;

/**
 * Record why the run cannot rule out what it did not reach. One reason or
 * several: a byte cap AND a truncated object set are both true at once, and
 * the operator needs to see each of them, not the first one found.
 */
$markIncomplete = static function (string $why) use (&$incomplete): void {
    $incomplete = $incomplete === null ? $why : $incomplete.'; '.$why;
};

foreach ($files as $rel) {
    $abs = $root.'/'.$rel;

    // .env must never be COMMITTED (.env.example / .env.dist are templates).
    // Tracked-only: a developer's own untracked .env is the healthy state.
    if (isset($trackedLookup[$rel])) {
        $base = basename($rel);
        if ($base === '.env' || (str_starts_with($base, '.env.') && ! str_ends_with($base, '.example') && ! str_ends_with($base, '.dist'))) {
            $envFindings[] = $rel;
        }
    }

    if (! is_file($abs) || ! is_readable($abs)) {
        continue;
    }
    $size = filesize($abs);
    if ($size === 0) {
        continue;
    }
    if ($totalBytes + $size > $maxTotalBytes) {
        $markIncomplete("the whole-scan byte cap ({$maxTotalBytes} B) was reached at {$rel}; the rest of the tree was NOT scanned");

        break;
    }
    $totalBytes += $size;

    $data = file_get_contents($abs);
    if ($data === false || $data === '') {
        continue;
    }
    $scanned++;

    $isBinary = str_contains(substr($data, 0, 8192), "\0");
    if ($isBinary) {
        $binaryFiles++;
    }
    $cap = $isBinary ? $binaryPrefix : $maxBytes;
    if (strlen($data) > $cap) {
        $truncatedFiles++;
        if ($isBinary) {
            $truncatedBinary++;
        }
    }
    $absorb($rel, $data, $cap, $isBinary);
}

// ---------------------------------------------------------------------------
// 3. History — bounded recent-reach scan (the SEC-1 shape: committed once,
//    redacted in the tree later, still reachable).
// ---------------------------------------------------------------------------

$historyCount = 0;
$historyBytes = 0;

// The bound this run ASKED for, before the object set has its say. Overwritten
// below whenever the object set turns out to be less than that bound.
$historyDepth = $history < 0
    ? "all reachable from {$historyRefs}"
    : ($history === 0 ? 'none' : "{$history} commits per ref from {$historyRefs}");

if (! $isCheckout || $history === 0) {
    $historyNote = $history === 0
        ? 'NOT SCANNED (--history=0): a credential committed and later redacted in the tree is NOT covered'
        : 'NOT SCANNED (no git checkout at --root)';
    // The depth line must not contradict the note above it: nothing was
    // reached, so nothing is claimed.
    $historyDepth = 'none (history '.$historyNote.'; nothing is claimed)';
} else {
    $revArgs = $historyRefs === 'all' ? ['--all'] : [$historyRefs];
    if ($history >= 0) {
        array_unshift($revArgs, '--max-count='.$history);
    }
    $commits = array_values(array_filter(explode("\n", $git($root, ['rev-list', ...$revArgs]))));
    $scannedCommits = count($commits);

    // How many commits the OBJECT SET holds under the same refs, unbounded by
    // --history. In a complete repository this equals $scannedCommits, which
    // is what makes "479 of 479" a checkable statement rather than a
    // reassurance; in a shallow one it is the whole of what exists locally.
    $presentCommits = (int) trim($git($root, ['rev-list', '--count', ...($historyRefs === 'all' ? ['--all'] : [$historyRefs])]));
    $selected = $history < 0
        ? "every ref ({$historyRefs})"
        : "up to {$history} per ref from {$historyRefs}";

    if ($truncation['state'] === 'shallow') {
        $boundaryWord = $truncation['boundary'] === 1 ? 'boundary' : 'boundaries';
        $at = $truncation['oldest'] === '' ? '' : " (oldest reachable {$truncation['oldest']})";
        $historyNote = sprintf(
            'scanned (%d of %d commits present under %s) — TRUNCATED: this is a SHALLOW clone, the true total is UNKNOWN, and ancestry is cut at %d shallow %s%s; every commit before that boundary was never fetched, so a credential committed there is NOT covered',
            $scannedCommits,
            $presentCommits,
            $selected,
            $truncation['boundary'],
            $boundaryWord,
            $at
        );
        $historyDepth = sprintf(
            'TRUNCATED (SHALLOW object set: %d of %d commits present under %s, true total UNKNOWN, ancestry cut at %d %s%s)',
            $scannedCommits,
            $presentCommits,
            $selected,
            $truncation['boundary'],
            $boundaryWord,
            $at
        );
        $markIncomplete(
            "the object set is TRUNCATED — this is a SHALLOW clone: {$presentCommits} commit(s) are present, the repository's true total is UNKNOWN to this clone, and ancestry is cut at {$truncation['boundary']} shallow {$boundaryWord}{$at}. A credential committed before that boundary is NOT covered. Fetch the full history (git fetch --unshallow, or GIT_DEPTH: \"0\" in CI) and re-run"
        );
    } elseif ($truncation['state'] === 'unknown') {
        $historyNote = sprintf(
            'scanned (%d commit(s)) — object-set completeness UNKNOWN: git could not report whether this clone is shallow and no %s marker could be located, so this count is a LOWER BOUND, not a claim of full coverage',
            $scannedCommits,
            '.git/shallow'
        );
        $historyDepth = 'UNKNOWN (object-set completeness could not be determined; the count above is a lower bound)';
        $markIncomplete(
            'the object set\'s completeness is UNKNOWN — git could not be asked whether this clone is shallow and no .git/shallow marker could be located, so no unbounded-coverage claim is made. Make git >= 2.15 available (and run in an ordinary clone rather than a linked worktree on a pre-2.5 git), then re-run'
        );
    } else {
        // Complete object set: the unbounded claim is TRUE here, and it is
        // stated with the number that makes it checkable.
        $historyNote = $history < 0
            ? sprintf('scanned (every commit reachable from %s; %d of %d commits present, object set COMPLETE — not shallow)', $historyRefs, $scannedCommits, $presentCommits)
            : sprintf('scanned (%d commits, up to %d per ref, from %s; object set COMPLETE — not shallow)', $scannedCommits, $history, $historyRefs);
    }

    if ($commits === []) {
        $historyNote .= ' — no commits reachable';
    } else {
        // (sha, path) for every object reachable from those commits.
        $shaPath = [];
        $shas = [];
        foreach (explode("\n", $git($root, ['rev-list', '--objects', ...$commits])) as $line) {
            if ($line === '') {
                continue;
            }
            $sp = strpos($line, ' ');
            $sha = $sp === false ? $line : substr($line, 0, $sp);
            if (! isset($shaPath[$sha])) {
                $shaPath[$sha] = $sp === false ? '(no path)' : substr($line, $sp + 1);
                $shas[] = $sha;
            }
        }

        // Blobs only. stdin is a temp FILE, not a pipe: writing tens of
        // thousands of SHAs into a pipe while git is blocked writing stdout
        // deadlocks the pair.
        $shaFile = tempnam(sys_get_temp_dir(), 'credscan');
        $blobs = [];
        if ($shaFile === false) {
            $historyNote .= ' — SKIPPED, could not stage the object list';
            $commits = [];
        } else {
            file_put_contents($shaFile, implode("\n", $shas)."\n");
            $check = proc_open(
                ['git', '-C', $root, 'cat-file', '--batch-check'],
                [0 => ['file', $shaFile, 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
                $pipes
            );
            if (is_resource($check)) {
                while (($line = fgets($pipes[1])) !== false) {
                    $parts = explode(' ', rtrim($line, "\n"));
                    if (($parts[1] ?? '') === 'blob') {
                        $blobs[] = $parts[0];
                    }
                }
                fclose($pipes[1]);
                fclose($pipes[2]);
                proc_close($check);
            }

            $batch = proc_open(
                ['git', '-C', $root, 'cat-file', '--batch'],
                [0 => ['file', $shaFile, 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
                $pipes
            );
            if (is_resource($batch)) {
                $hit = 0;
                while (($header = fgets($pipes[1])) !== false) {
                    $header = rtrim($header, "\n");
                    $sp = strpos($header, ' ');
                    if ($sp === false) {
                        continue;
                    }
                    $sha = substr($header, 0, $sp);
                    // header is "<sha> <type> <size>": size is the LAST field.
                    $size = (int) substr($header, (int) strrpos($header, ' ') + 1);
                    $body = $size > 0 ? $read($pipes[1], $size) : '';
                    $read($pipes[1], 1); // git cat-file's per-object trailing newline
                    if ($body === '') {
                        continue;
                    }
                    $historyCount++;
                    $historyBytes += $size;
                    if ($historyBytes > $maxTotalBytes) {
                        $markIncomplete("the whole-scan byte cap ({$maxTotalBytes} B) was reached during the history scan; older blobs were NOT scanned");

                        break;
                    }
                    if ($hit >= 50) {
                        continue; // report a bounded number of findings, keep the walk cheap
                    }
                    $probe = substr($body, 0, $maxBytes);
                    $isBinary = str_contains(substr($probe, 0, 8192), "\0");
                    $cap = $isBinary ? $binaryPrefix : $maxBytes;
                    $before = count($findings);
                    if (getenv('TF_SCAN_DEBUG')) {
                        fwrite(STDERR, sprintf("DBG %s size=%d bin=%d\n", $shaPath[$sha] ?? '?', $size, (int) $isBinary));
                    }
                    $absorb('history@'.$shaPath[$sha], $probe, $cap, $isBinary, $sha);
                    if (count($findings) > $before) {
                        $hit++;
                    }
                }
                fclose($pipes[1]);
                fclose($pipes[2]);
                proc_close($batch);
            }
            @unlink($shaFile);
        }
    }
}

// ---------------------------------------------------------------------------
// 4. Report. Never prints a matched value.
// ---------------------------------------------------------------------------

$summary = sprintf(
    '%d files scanned (%s), min run %d, fragment %s, history %s',
    $scanned,
    $mode,
    $min,
    $fragment ? 'on' : 'OFF (--no-fragment: a split run is NOT detected)',
    $historyNote
);
$coverage = sprintf(
    'coverage: .gitignore paths %s · binary %s (%d file(s), %d truncated at the prefix) · per-file cap %d B · history depth %s',
    $includeIgnored ? 'INCLUDED' : 'not walked',
    $binaryFiles > 0 ? 'scanned' : 'none present',
    $binaryFiles,
    $truncatedBinary,
    $maxBytes,
    $historyDepth
);

// An incomplete run says so on stderr, ALWAYS, before anything else: the
// reason, both coverage lines, and the rule that makes it exit 3. It does NOT
// exit here — a finding found inside a partial scan is still a finding, and
// answering 3 to a caller who needs to know about a live credential would be
// the same class of omission this whole check exists to stop. The exit code
// below resolves in the order FAIL > INCOMPLETE > clean.
if ($incomplete !== null) {
    fwrite(STDERR, "credential-guard: INCOMPLETE — {$incomplete}\n");
    fwrite(STDERR, "  {$summary}\n  {$coverage}\n");
    fwrite(STDERR, "  a PARTIAL scan is not a pass: it cannot rule out a credential outside what it reached, so this run cannot exit 0\n");
}

// Partition: a finding whose key is baselined is a KNOWN exposure — reported
// on every run, but not a new failure. Everything else fails the gate.
$accepted = [];
$failing = [];
foreach ($findings as $f) {
    if (array_key_exists($f['key'], $baseline)) {
        $accepted[] = $f;
    } else {
        $failing[] = $f;
    }
}

if ($failing === [] && $envFindings === []) {
    if ($accepted !== []) {
        // Never a bare "clean": a receipted exposure is still an exposure.
        foreach ($accepted as $f) {
            printf(
                "credential-guard: ACCEPTED (baseline %s) %s:%d: %s run, %d chars, blob %s (value withheld)\n",
                $baselineLabel,
                $f['file'],
                $f['line'],
                $f['shape'],
                $f['length'],
                substr($f['key'], 0, 12),
            );
        }
        // "PASS" is a claim about the whole surface, so it is only printed by
        // a run that reached it. An incomplete run still prints every
        // receipt — that ratchet does not switch off — but it does not get to
        // call itself a pass.
        printf(
            $incomplete === null
                ? "credential-guard: PASS with %d receipted exposure(s) still reachable — purge them (SEC-3), then delete their line from %s\n"
                : "credential-guard: %d receipted exposure(s) still reachable, printed as a receipt — purge them (SEC-3), then delete their line from %s (this run is INCOMPLETE and is NOT a pass)\n",
            count($accepted),
            $baselineLabel
        );
    }
    // "clean" is a claim about the WHOLE surface, so it is only ever printed
    // by a run that reached the whole surface. An incomplete run has already
    // said, in words and in numbers, what it did not reach.
    if (! $quiet && $incomplete === null) {
        printf("credential-guard: clean (%s)\n", $summary);
        printf("credential-guard: %s\n", $coverage);
    }
    exit($incomplete === null ? 0 : 3);
}

fwrite(STDERR, "credential-guard: FAIL — credential-shaped material found\n");
foreach ($envFindings as $rel) {
    fwrite(STDERR, sprintf("  %s: committed env file (rename to .env.example, or git rm --cached %s)\n", $rel, $rel));
}
foreach ($failing as $f) {
    fwrite(STDERR, sprintf(
        "  %s:%d: %s run, %d chars%s, ref sha256:%s (value withheld)\n",
        $f['file'],
        $f['line'],
        $f['shape'],
        $f['length'],
        $f['binary'] ? ', binary prefix scan' : '',
        $f['ref']
    ));
}
foreach ($accepted as $f) {
    fwrite(STDERR, sprintf(
        "  %s:%d: %s run, %d chars, blob %s — ACCEPTED (baseline %s), still reachable\n",
        $f['file'],
        $f['line'],
        $f['shape'],
        $f['length'],
        substr($f['key'], 0, 12),
        $baselineLabel,
    ));
}
fwrite(STDERR, sprintf("credential-guard: %s\n", $summary));
fwrite(STDERR, sprintf("credential-guard: %s\n", $coverage));
fwrite(STDERR, "credential-guard: rotate the exposed secret, redact the file, then re-run.\n");
exit(1);
