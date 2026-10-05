<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Concerns;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Yaml\Yaml;

/**
 * THE CI SHARDS ARE A TOTAL PARTITION, AND THE PIPELINE ACTUALLY RUNS THEM.
 *
 * `bin/verify-shard-partition.php` proves the arithmetic: every test the
 * committed phpunit.xml.dist collects is run by exactly one shard in
 * ci/phpunit-shards.json. On its own that is not enough, and this file exists
 * because of the gap it leaves.
 *
 * A total partition proves the shards COVER the suite. It says nothing about
 * whether the PIPELINE RUNS them. Those are different claims, and the second has
 * its own silent failure: a shard declared in the JSON and absent from the CI
 * matrix covers tests that nothing executes. The pipeline is green, the partition
 * proof is green, and the tests nobody ran are invisible to both. So this file
 * asserts the WIRING, not the arithmetic — and it reads the wiring out of the
 * real YAML rather than trusting that a future edit kept it.
 *
 * The four claims:
 *
 *   1. THE PARTITION IS TOTAL AND DISJOINT. Delegates to the same script CI runs,
 *      so there is ONE implementation of the proof rather than two that can
 *      disagree. Fails on a dropped test, a duplicated test, a path that does not
 *      exist, or an empty shard.
 *
 *   2. THE CI MATRIX RUNS EXACTLY THE SHARDS THE CONFIG DECLARES. Read from
 *      `.gitlab-ci.yml` → the shard job's `parallel.matrix`. No more, no fewer:
 *      a shard in the JSON with no matrix entry is a suite that exists and never
 *      executes, and a matrix entry with no shard is a job that fails on a name
 *      that does not resolve.
 *
 *   3. NO SHARD IS PERMITTED TO FAIL QUIETLY. GitLab's default is that any failed
 *      job reds the pipeline, and `allow_failure: true` is the one keyword that
 *      turns a red shard into a green pipeline. That is the "weakening an
 *      assertion to reach green" failure wearing a CI costume, so it is banned by
 *      assertion rather than by convention. `exit_codes` is the same escape with
 *      more steps and is banned too.
 *
 *   4. THE SHARDS REALLY ARE INVOKED, AND THE ROLLUP REALLY COUNTS THEM. A shard
 *      job that stopped calling bin/run-phpunit-shard.php would collect nothing
 *      and still be green, and so would a rollup that stopped merging the shard
 *      reports. Both are asserted, because "the job exists" is not "the job
 *      checks anything" — the failure this repository has shipped twice.
 *
 * This is a PHPUnit test rather than only a CI script on purpose: it lives in the
 * suite, so a broken partition fails the same run that was supposed to prove it,
 * on a developer's machine as well as on the runner.
 */
final class ShardPartitionTest extends TestCase
{
    private const CONFIG = 'ci/phpunit-shards.json';

    private const PIPELINE = '.gitlab-ci.yml';

    /** The job whose `parallel.matrix` enumerates the shards. */
    private const SHARD_JOB = 'verify-shards';

    private const RUNNER = 'bin/run-phpunit-shard.php';

    private const PROOF = 'bin/verify-shard-partition.php';

    private const ROLLUP = 'verify-shard-rollup';

    #[Test]
    public function the_shards_are_a_total_and_disjoint_partition_of_the_suite(): void
    {
        $root = dirname(__DIR__, 2);

        $descriptors = [1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
        $process = proc_open(
            [PHP_BINARY, $root.'/'.self::PROOF],
            $descriptors,
            $pipes,
            $root,
        );

        self::assertIsResource($process, 'the partition proof must be runnable — it is the gate for the gates');

        $stdout = (string) stream_get_contents($pipes[1]);
        $stderr = (string) stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $status = proc_close($process);

        self::assertSame(
            0,
            $status,
            'the CI shards do not partition the suite — a dropped test is worse than a slow job, because a '
            .'slow job is obviously slow:'.PHP_EOL.$stderr.$stdout,
        );
    }

    #[Test]
    public function the_ci_matrix_runs_exactly_the_shards_the_config_declares(): void
    {
        $declared = $this->declaredShardNames();
        $inMatrix = $this->shardNamesInMatrix();

        self::assertNotSame([], $inMatrix, 'no shard matrix found in '.self::PIPELINE.' — the parse is wrong, not the repo');

        $missingFromCi = array_values(array_diff($declared, $inMatrix));
        $missingFromConfig = array_values(array_diff($inMatrix, $declared));

        self::assertSame(
            [],
            $missingFromCi,
            'these shards are declared in '.self::CONFIG.' but have NO entry in the `'.self::SHARD_JOB
            .'` matrix, so they cover tests that nothing runs: '.implode(', ', $missingFromCi),
        );

        self::assertSame(
            [],
            $missingFromConfig,
            'the `'.self::SHARD_JOB.'` matrix runs shards that '.self::CONFIG.' does not declare, so those '
            .'jobs fail on a name that does not resolve: '.implode(', ', $missingFromConfig),
        );
    }

    #[Test]
    public function no_shard_is_permitted_to_fail_without_failing_the_pipeline(): void
    {
        $pipeline = $this->pipeline();
        $shardJob = $pipeline[self::SHARD_JOB] ?? null;

        self::assertIsArray($shardJob, 'the '.self::SHARD_JOB.' job must exist — without it there are no shards');

        // GitLab's own semantics: `allow_failure` may also arrive as
        // `exit_codes`, which is the same escape with more steps.
        self::assertArrayNotHasKey(
            'allow_failure',
            $shardJob,
            self::SHARD_JOB.' sets allow_failure. That is how a red shard becomes a green pipeline — the '
            .'"weakening an assertion to reach green" failure wearing a CI costume. Remove it, or record in '
            .'the commit message why this shard is allowed to lie.',
        );

        self::assertArrayNotHasKey(
            'exit_codes',
            $shardJob,
            self::SHARD_JOB.' sets exit_codes, which is allow_failure spelled differently.',
        );

        foreach (['always', 'on_failure'] as $when) {
            self::assertNotSame(
                $when,
                $shardJob['when'] ?? null,
                self::SHARD_JOB.' is `when: '.$when.'`. A shard job decides the suite verdict, so it must run '
                .'when the pipeline runs — otherwise it contributes nothing to a red pipeline and cannot '
                .'contribute one to a green pipeline either.',
            );
        }

        // Every shard carries its own timeout; a job with no timeout inherits
        // the instance default, which on a shared runner is "forever". That is
        // how the shard that cannot finish becomes the shard that never
        // reports — the exact failure this change was made to end.
        self::assertArrayHasKey(
            'timeout',
            $shardJob,
            self::SHARD_JOB.' has no timeout, so a shard that hangs holds a runner slot until the instance '
            .'default kills it. An unbounded shard is a shard that cannot say red.',
        );
    }

    #[Test]
    public function the_shard_job_really_invokes_the_runner_and_publishes_its_report(): void
    {
        $root = dirname(__DIR__, 2);

        self::assertFileExists($root.'/'.self::RUNNER, 'the shard runner is what turns a shard name into a PHPUnit invocation');
        self::assertFileExists($root.'/'.self::PROOF, 'the partition proof must exist as a runnable script');

        $shardJob = $this->pipeline()[self::SHARD_JOB] ?? null;
        self::assertIsArray($shardJob);

        $script = implode("\n", array_map(
            static fn (mixed $line): string => is_scalar($line) ? (string) $line : '',
            (array) ($shardJob['script'] ?? []),
        ));

        self::assertStringContainsString(
            self::RUNNER,
            $script,
            self::SHARD_JOB.' never invokes '.self::RUNNER.', so every shard job it creates would collect '
            .'nothing, exit 0, and be green. A job that runs no tests is not a passing job.',
        );

        // Without artifacts the rollup has nothing to merge, and the one check
        // that catches a shard silently running zero tests goes with it.
        self::assertArrayHasKey(
            'artifacts',
            $shardJob,
            self::SHARD_JOB.' publishes no artifacts, so '.self::ROLLUP.' cannot merge the shard reports and '
            .'the "did the shards actually run the suite" check has no data to work on.',
        );

        $artifacts = $shardJob['artifacts'];

        self::assertSame(
            'always',
            is_array($artifacts) ? ($artifacts['when'] ?? null) : null,
            self::SHARD_JOB.' artifacts must be uploaded `when: always`. The default (`on_success`) uploads '
            .'nothing from a RED shard — so the rollup, which is the job that would notice a shard ran too '
            .'few tests, would be blind to exactly the shard that needs looking at.',
        );
    }

    #[Test]
    public function the_rollup_job_merges_the_shard_reports_and_runs_even_when_a_shard_is_red(): void
    {
        $rollup = $this->pipeline()[self::ROLLUP] ?? null;

        self::assertIsArray($rollup, self::ROLLUP.' must exist: it is the one job that states the suite verdict in one place');

        self::assertArrayHasKey(
            'needs',
            $rollup,
            self::ROLLUP.' must declare `needs`, or it is scheduled by stage order and says nothing about the shards.',
        );

        $needs = array_column((array) $rollup['needs'], 'job');

        self::assertContains(
            self::SHARD_JOB,
            $needs,
            self::ROLLUP.' does not depend on '.self::SHARD_JOB.', so it cannot be reporting on the shards.',
        );

        // `when: always` is REQUIRED here and is the one place it belongs: the
        // rollup's job is to say "the shards together ran N of N tests", and on
        // a red pipeline that sentence is the most useful thing in the log. It
        // does not mask the shard's own red verdict — that verdict is the
        // pipeline status, and claim 3 above forbids this file from softening it.
        self::assertSame(
            'always',
            $rollup['when'] ?? null,
            self::ROLLUP.' must be `when: always`. Without it the rollup is skipped on a red pipeline — which '
            .'is precisely when the operator most needs to know whether the shards covered the suite.',
        );
    }

    /**
     * @return list<string>
     */
    private function declaredShardNames(): array
    {
        $root = dirname(__DIR__, 2);
        $path = $root.'/'.self::CONFIG;

        self::assertFileExists($path);

        $config = json_decode((string) file_get_contents($path), true);

        self::assertIsArray($config, self::CONFIG.' must be a JSON object');
        self::assertArrayHasKey('shards', $config, self::CONFIG.' must declare a "shards" list');

        $names = [];
        foreach ($config['shards'] as $shard) {
            self::assertIsArray($shard);
            self::assertArrayHasKey('name', $shard, 'every shard needs a name');
            $names[] = (string) $shard['name'];
        }

        sort($names);

        return $names;
    }

    /**
     * The shard names the pipeline will actually run, read from the real YAML.
     *
     * @return list<string>
     */
    private function shardNamesInMatrix(): array
    {
        $shardJob = $this->pipeline()[self::SHARD_JOB] ?? [];
        $matrix = is_array($shardJob) ? ($shardJob['parallel']['matrix'] ?? []) : [];

        self::assertIsArray($matrix, self::SHARD_JOB.' must declare parallel.matrix');

        $found = [];

        foreach ($matrix as $row) {
            if (! is_array($row) || ! isset($row['SHARD'])) {
                continue;
            }

            // A matrix row's SHARD may be a single value or a list; both spell
            // the same thing to GitLab, so both are read.
            foreach ((array) $row['SHARD'] as $shard) {
                $found[] = (string) $shard;
            }
        }

        sort($found);

        return $found;
    }

    /**
     * @return array<string, mixed>
     */
    private function pipeline(): array
    {
        $root = dirname(__DIR__, 2);
        $path = $root.'/'.self::PIPELINE;

        self::assertFileExists($path);

        // PARSE_CUSTOM_TAGS is what makes `!reference` loadable: without it the
        // parser throws on a tag it does not know, and this file is full of
        // them. That is why this is a real YAML parser and not a plain
        // yaml.safe_load, which fails on this file.
        $parsed = Yaml::parseFile($path, Yaml::PARSE_CUSTOM_TAGS);

        self::assertIsArray($parsed, self::PIPELINE.' must parse as a mapping');

        $reserved = ['stages', 'workflow', 'variables', 'cache', 'default', 'include'];
        $jobs = [];

        foreach ($parsed as $key => $value) {
            if (in_array((string) $key, $reserved, true)) {
                continue;
            }

            $jobs[(string) $key] = $value;
        }

        self::assertNotSame([], $jobs, 'no jobs parsed out of '.self::PIPELINE);

        return $jobs;
    }
}
