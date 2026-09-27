<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Credentials;

/**
 * Runs bin/scan-credentials.php the way a gate runs it: as a child process,
 * against a throwaway git checkout, and reports the exit code plus both
 * streams. Nothing here ever puts a matched value into an assertion message.
 *
 * The fake credential is ASSEMBLED AT RUNTIME on purpose. A literal 200+ char
 * base64 run written into this file would itself be a finding in the repo's own
 * tests/ directory — the guard scans the tree it lives in.
 */
final class ScanRunner
{
    public function __construct(
        private readonly string $script,
        private readonly string $sandbox,
    ) {}

    public function script(): string
    {
        return $this->script;
    }

    public function sandbox(): string
    {
        return $this->sandbox;
    }

    /**
     * A fresh throwaway git checkout, isolated from the developer's own git
     * config (no global hooks, no signing, no user identity leaking in).
     */
    public static function repo(string $script): self
    {
        $dir = sys_get_temp_dir().'/credscan-'.bin2hex(random_bytes(6));
        if (! mkdir($dir, 0o777, true) && ! is_dir($dir)) {
            throw new \RuntimeException("could not create sandbox {$dir}");
        }
        $runner = new self($script, $dir);
        $runner->git(['init', '-q', '-b', 'main']);
        $runner->write('.gitignore', "vendor/\n.env\n*.bin\n");

        return $runner;
    }

    /**
     * @param  list<string>  $args
     * @param  list<string>  $git
     */
    public function git(array $git): string
    {
        $env = [
            'PATH' => getenv('PATH') ?: '/usr/bin:/bin',
            'HOME' => $this->sandbox,
            'GIT_CONFIG_GLOBAL' => '/dev/null',
            'GIT_CONFIG_SYSTEM' => '/dev/null',
            'GIT_AUTHOR_NAME' => 'scan-test',
            'GIT_AUTHOR_EMAIL' => 'scan-test@example.invalid',
            'GIT_COMMITTER_NAME' => 'scan-test',
            'GIT_COMMITTER_EMAIL' => 'scan-test@example.invalid',
        ];
        $proc = proc_open(
            ['git', '-C', $this->sandbox, ...$git],
            [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes,
            $this->sandbox,
            $env,
        );
        if (! is_resource($proc)) {
            throw new \RuntimeException('git could not be started');
        }
        $out = (string) stream_get_contents($pipes[1]);
        $err = (string) stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $code = proc_close($proc);
        if ($code !== 0) {
            throw new \RuntimeException('git '.implode(' ', $git)." failed ({$code}): {$err}");
        }

        return $out;
    }

    public function write(string $rel, string $contents): string
    {
        $abs = $this->sandbox.'/'.$rel;
        if (! is_dir(dirname($abs))) {
            mkdir(dirname($abs), 0o777, true);
        }
        file_put_contents($abs, $contents);

        return $abs;
    }

    public function read(string $rel): string
    {
        return (string) file_get_contents($this->sandbox.'/'.$rel);
    }

    /** Unstage a path WITHOUT re-adding it: `commit()` does `git add -A`. */
    public function untrack(string $rel): void
    {
        $this->git(['rm', '-q', '--cached', '--', $rel]);
        $this->git(['commit', '-q', '--no-gpg-sign', '--allow-empty', '-m', 'untrack '.$rel]);
    }

    public function commit(string $message): void
    {
        $this->git(['add', '-A']);
        $this->git(['commit', '-q', '--no-gpg-sign', '--allow-empty', '-m', $message]);
    }

    /**
     * A `--depth N` CLONE of this repository — the shape CI actually runs when
     * GIT_DEPTH is set, and the shape pipeline #206's green credential-guard
     * job had. `file://` is mandatory: git ignores --depth for a plain local
     * path, and a silently-ignored --depth would make this helper build a
     * FULL clone while claiming to be a shallow one — the exact failure mode
     * these tests exist to catch, in the test that proves the catch.
     */
    public function shallowClone(int $depth): self
    {
        $dir = dirname($this->sandbox).'/'.basename($this->sandbox).'-depth'.$depth.'-'.bin2hex(random_bytes(4));
        $this->git(['clone', '--quiet', '--depth', (string) $depth, '--no-tags', 'file://'.$this->sandbox, $dir]);

        $marker = $dir.'/.git/shallow';
        if (! is_file($marker) || trim((string) file_get_contents($marker)) === '') {
            throw new \RuntimeException("the depth-{$depth} clone is not shallow: no non-empty {$marker} — the clone did not honour --depth");
        }

        return new self($this->script, $dir);
    }

    /**
     * @param  list<string>  $args
     * @param  array<string, string>|null  $env  a COMPLETE environment, or null
     *                                           to inherit the current one
     * @return array{code: int, out: string, err: string, all: string}
     */
    public function scan(array $args = [], ?array $env = null): array
    {
        $cmd = array_merge([PHP_BINARY, $this->script, '--root='.$this->sandbox], $args);
        $proc = proc_open($cmd, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, $this->sandbox, $env);
        if (! is_resource($proc)) {
            throw new \RuntimeException('the scanner could not be started');
        }
        $out = (string) stream_get_contents($pipes[1]);
        $err = (string) stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $code = proc_close($proc);

        return ['code' => $code, 'out' => $out, 'err' => $err, 'all' => $out.$err];
    }

    public function destroy(): void
    {
        if (! is_dir($this->sandbox)) {
            return;
        }
        $it = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($this->sandbox, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST,
        );
        /** @var \SplFileInfo $f */
        foreach ($it as $f) {
            $f->isDir() ? @rmdir($f->getPathname()) : @unlink($f->getPathname());
        }
        @rmdir($this->sandbox);
    }

    /**
     * An obviously fake, credential-shaped run long enough to trip the guard.
     * Never a real credential, never written as a literal — assembled at
     * runtime so no 200+ char alphabet run ever lands in this file, which the
     * guard itself scans.
     *
     * Mixed upper/lower/digit on purpose: the guard requires a solid chunk to
     * contain a digit so that long class names do not read as encoded data, so
     * a fake made only of letters would (correctly) not be detected.
     */
    public static function fakeRun(int $chars = 1080): string
    {
        $unit = 'FakeTelegramSession1'; // 19 chars, alphabet-safe, self-documenting
        $out = str_repeat($unit, (int) ceil($chars / strlen($unit)));

        return substr($out, 0, $chars);
    }
}
