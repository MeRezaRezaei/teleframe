<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Credentials;

use PHPUnit\Framework\TestCase;

/**
 * The guard as the release gate actually runs it: on THIS repository, with
 * this repository's history and this repository's baseline.
 *
 * CredentialGuardTest pins behaviour in throwaway repos. This file pins the two
 * things that only exist here: that the real tree is clean, and that the two
 * receipted 2026-09-14 exposures are still printed on every run rather than
 * quietly absorbed by the baseline.
 */
final class RepositoryGuardTest extends TestCase
{
    private static function guard(): string
    {
        return dirname(__DIR__, 2).'/bin/scan-credentials.php';
    }

    /**
     * @param  list<string>  $args
     * @return array{code: int, out: string, err: string, all: string}
     */
    /** @var array<string, array{code: int, out: string, err: string, all: string}> */
    private static array $runs = [];

    private static function guard_run(array $args = []): array
    {
        // Memoised: a full scan of this repo (tree + all reachable history) is
        // ~5 s, and the suite needs the same three configurations repeatedly.
        $key = implode(' ', $args);
        if (isset(self::$runs[$key])) {
            return self::$runs[$key];
        }

        $proc = proc_open(
            [PHP_BINARY, self::guard(), ...$args],
            [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes,
            dirname(__DIR__, 2),
        );
        self::assertIsResource($proc, 'the guard must be runnable');
        $out = (string) stream_get_contents($pipes[1]);
        $err = (string) stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);

        return self::$runs[$key] = ['code' => proc_close($proc), 'out' => $out, 'err' => $err, 'all' => $out.$err];
    }

    public function test_this_repository_passes_the_guard(): void
    {
        $r = self::guard_run();

        self::assertSame(0, $r['code'], "the guard must be green on its own repository:\n".$r['all']);
        self::assertStringContainsString('credential-guard: clean', $r['out']);
    }

    public function test_the_guard_states_its_own_coverage_on_every_clean_run(): void
    {
        $r = self::guard_run();

        // The four audited bypasses were each a silent omission. Whatever the
        // configuration, the run must say what it did and did not reach.
        self::assertStringContainsString('tracked + untracked', $r['out'], 'untracked coverage is stated');
        self::assertStringContainsString('fragment', $r['out'], 'fragmentation coverage is stated');
        self::assertStringContainsString('binary', $r['out'], 'binary coverage is stated');
        self::assertStringContainsString('history', $r['out'], 'history coverage is stated');
        self::assertStringContainsString('coverage:', $r['out'], 'the limits line is not optional');
    }

    public function test_the_two_receipted_exposures_are_printed_on_every_run(): void
    {
        // .credential-guard-baseline exists because SEC-3 (revoke + purge) is
        // user-gated and still open. A baseline that silenced the finding
        // instead of printing it would be the exact defect this suite exists to
        // prevent, so it is asserted, not assumed.
        $baseline = dirname(__DIR__, 2).'/.credential-guard-baseline';
        self::assertFileExists($baseline);

        $r = self::guard_run();

        self::assertSame(0, $r['code'], 'receipted exposures do not fail the gate');
        self::assertStringContainsString('ACCEPTED', $r['out']);
        self::assertStringContainsString('still reachable', $r['out']);
        self::assertStringContainsString('SEC-3', $r['out'], 'the debt is named on every run');

        $entries = array_values(array_filter(
            array_map('trim', explode("\n", (string) file_get_contents($baseline))),
            static fn (string $l): bool => $l !== '' && ! str_starts_with($l, '#'),
        ));
        self::assertCount(2, $entries, 'two blobs, as the SEC-1 audit recorded');
        foreach ($entries as $entry) {
            self::assertStringContainsString(substr(explode(' ', $entry)[0], 0, 12), $r['out'], 'each receipt names its blob');
        }
    }

    public function test_dropping_the_baseline_makes_this_repository_fail(): void
    {
        // Proves the two ACCEPTED lines are load-bearing and not decoration:
        // with the baseline refused, the guard is red on this repo.
        $r = self::guard_run(['--history-baseline=none']);

        self::assertSame(1, $r['code'], 'history hits must fail when nothing is receipted');
        self::assertStringContainsString('docs/verbatim/2026-09-14-nf5-schema-remediation-and-progress-rally.md', $r['all']);
        self::assertStringContainsString('(value withheld)', $r['all']);
        self::assertStringNotContainsString('ACCEPTED', $r['all'], 'nothing is receipted, so nothing may claim to be');
    }

    public function test_the_working_tree_alone_is_clean(): void
    {
        $r = self::guard_run(['--history=0']);

        self::assertSame(0, $r['code'], 'the redacted working tree must be clean');
        self::assertStringContainsString('history NOT SCANNED', $r['out'], 'and the omission is stated');
    }

    public function test_the_guard_output_never_contains_a_long_credential_alphabet_run(): void
    {
        // The strongest available statement that nothing leaked: no line of the
        // guard's own output is itself a credential-shaped run.
        foreach ([self::guard_run(), self::guard_run(['--history=0']), self::guard_run(['--history-baseline=none'])] as $r) {
            foreach (explode("\n", $r['all']) as $line) {
                $longest = 0;
                $i = 0;
                $len = strlen($line);
                while ($i < $len) {
                    $n = strspn($line, 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789+/', $i);
                    $longest = max($longest, $n);
                    $i += $n + max(1, strcspn($line, 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789+/', $i));
                }
                self::assertLessThan(64, $longest, 'a guard output line is credential-shaped: '.$line);
            }
        }
    }
}
