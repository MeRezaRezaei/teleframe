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
// What it checks (tracked files, or a recursive fallback outside git):
//   1. base64-shaped runs >= --min chars (default 200) — MTProto session
//      strings, authKeyB64 blobs, RSA private keys in PEM-adjacent payloads;
//   2. tracked .env files (.env, .env.local, .env.production …) — never
//      committable; .env.example / .env.dist stay allowed.
//
// What it never does: print a matched value. Findings report path, line,
// length and a sha256 prefix only, so a redacted CI log cannot leak the
// secret it just caught.
//
// Usage: php bin/scan-credentials.php [--min=200] [--root=DIR] [--quiet]
//   exit 0 = clean · 1 = findings · 2 = usage error

$root = dirname(__DIR__);
$min = 200;
$quiet = false;

foreach (array_slice($argv, 1) as $arg) {
    if (str_starts_with($arg, '--min=')) {
        $min = (int) substr($arg, 6);
        if ($min < 32) {
            fwrite(STDERR, "--min must be >= 32 (got {$min})\n");
            exit(2);
        }

        continue;
    }
    if (str_starts_with($arg, '--root=')) {
        $root = rtrim(substr($arg, 7), '/');
        if ($root === '') {
            fwrite(STDERR, "--root must not be empty\n");
            exit(2);
        }

        continue;
    }
    if ($arg === '--quiet') {
        $quiet = true;

        continue;
    }
    fwrite(STDERR, "unknown option: {$arg}\n");
    exit(2);
}

if (! is_dir($root)) {
    fwrite(STDERR, "root not a directory: {$root}\n");
    exit(2);
}

/**
 * @return list<string> relative paths, git-tracked when git is usable
 */
$tracked = static function (string $root): array {
    if (! is_dir($root.'/.git')) {
        return [];
    }
    $out = [];
    $parts = ['ls-files', '-z'];
    $proc = proc_open(['git', '-C', $root, ...$parts], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    if (! is_resource($proc)) {
        return [];
    }
    $raw = stream_get_contents($pipes[1]) ?: '';
    fclose($pipes[1]);
    fclose($pipes[2]);
    proc_close($proc);
    foreach (explode("\0", $raw) as $path) {
        if ($path !== '') {
            $out[] = $path;
        }
    }

    return $out;
};

$files = $tracked($root);
$mode = 'git-tracked';

if ($files === []) {
    // Outside a git checkout (tarball, vendor mirror) still guard the tree.
    $mode = 'recursive';
    $skip = ['/.git/', '/vendor/', '/node_modules/', '/tgweb/dist/', '/tgweb/public/build/'];
    $it = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::SELF_FIRST
    );
    /** @var SplFileInfo $file */
    foreach ($it as $file) {
        if (! $file->isFile()) {
            continue;
        }
        $rel = substr($file->getPathname(), strlen($root) + 1);
        foreach ($skip as $frag) {
            if (str_contains('/'.$rel, $frag)) {
                continue 2;
            }
        }
        $files[] = $rel;
    }
    sort($files);
}

$findings = [];
$envFindings = [];

foreach ($files as $rel) {
    $abs = $root.'/'.$rel;

    // .env must never be committed (.env.example / .env.dist are templates).
    $base = basename($rel);
    if ($base === '.env' || (str_starts_with($base, '.env.') && ! str_ends_with($base, '.example') && ! str_ends_with($base, '.dist'))) {
        $envFindings[] = $rel;
    }

    if (! is_file($abs) || ! is_readable($abs)) {
        continue;
    }
    $data = file_get_contents($abs);
    if ($data === false || $data === '') {
        continue;
    }
    if (str_contains(substr($data, 0, 8192), "\0")) {
        continue; // binary
    }

    $pattern = '/[A-Za-z0-9+\/]{'.$min.',}={0,2}/';
    if (preg_match_all($pattern, $data, $m, PREG_OFFSET_CAPTURE) === 0) {
        continue;
    }
    foreach ($m[0] as $hit) {
        [$value, $offset] = $hit;
        $findings[] = [
            'file' => $rel,
            'line' => substr_count(substr($data, 0, $offset), "\n") + 1,
            'length' => strlen($value),
            'sha256' => substr(hash('sha256', $value), 0, 12),
        ];
    }
}

$total = count($findings) + count($envFindings);

if ($total === 0) {
    if (! $quiet) {
        printf("credential-guard: clean (%d %s files scanned, min run %d)\n", count($files), $mode, $min);
    }
    exit(0);
}

fwrite(STDERR, "credential-guard: FAIL — credential-shaped material found\n");
foreach ($envFindings as $rel) {
    fwrite(STDERR, sprintf("  %s: committed env file (rename to .env.example, or git rm --cached %s)\n", $rel, $rel));
}
foreach ($findings as $f) {
    fwrite(STDERR, sprintf(
        "  %s:%d: base64-shaped run, %d chars, sha256:%s (value withheld)\n",
        $f['file'],
        $f['line'],
        $f['length'],
        $f['sha256']
    ));
}
fwrite(STDERR, "credential-guard: rotate the exposed secret, redact the file, then re-run.\n");
exit(1);
