<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Support;

/**
 * A scratch dir under the process temp dir that the owning test removes in
 * tearDown.
 *
 * WHY THIS EXISTS — measured 2026-10-23. `SchemaRegeneratorTest` (70740 KB)
 * and `SchemaFixesW04Test` (56624 KB) each `mkdir` a unique `sys_get_temp_dir()`
 * tree and never remove it. That is invisible per run and fatal per gate run:
 * Infection executes the initial suite once and then the covering subset once
 * per mutant — thousands of executions in a slice whose tests are selected BY
 * COVERAGE — so the leak is multiplied by the mutant count. The schema-core
 * gate died 17 minutes in with `file_put_contents(): Write of 4550 bytes
 * failed with errno=28 No space left on device` after the durable filesystem
 * filled to 0 bytes free; the run had written 61 GB of orphaned scratch trees
 * and produced no summary at all.
 *
 * `TMPDIR` is honoured by {@see sys_get_temp_dir()}, so a gate that sets
 * TMPDIR is measured on the filesystem the gate chose.
 *
 * Nothing here uses `preg_*()` (banned in `src/`; allowed in tests, but the
 * repo convention is to avoid it anyway) — the recursive delete is plain
 * directory iteration.
 */
final class TempTree
{
    /** @var list<string> */
    private array $roots = [];

    /**
     * Create a fresh scratch dir. `$tag` only makes a failure readable; the
     * uniqid suffix guarantees the tree is never shared.
     */
    public function make(string $tag): string
    {
        $dir = sys_get_temp_dir().'/'.$tag.'-'.uniqid();
        if (! mkdir($dir, 0777, true) && ! is_dir($dir)) {
            throw new \RuntimeException("TempTree: cannot create {$dir}");
        }
        $this->roots[] = $dir;

        return $dir;
    }

    /** Remove every tree created by this instance. Safe to call repeatedly. */
    public function cleanup(): void
    {
        foreach ($this->roots as $root) {
            self::remove($root);
        }
        $this->roots = [];
    }

    /** Recursive delete with no shell escape and no recursion into symlinks. */
    public static function remove(string $path): void
    {
        if (is_link($path) || is_file($path)) {
            @unlink($path);

            return;
        }
        if (! is_dir($path)) {
            return;
        }
        foreach (new \DirectoryIterator($path) as $entry) {
            if ($entry->isDot()) {
                continue;
            }
            self::remove($entry->getPathname());
        }
        @rmdir($path);
    }
}
