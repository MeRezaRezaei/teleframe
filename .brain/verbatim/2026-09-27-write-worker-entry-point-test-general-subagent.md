Repo: /home/me/Documents/projects/teleframe, branch `main`. OTHER AGENTS WORK IN THE SAME WORKTREE. You own EXACTLY ONE FILE: `tests/Console/WorkerEntryPointTest.php` (new). Touch nothing else — in particular do NOT edit `bin/teleframe-worker`, do NOT edit `bin/standalone-smoke.php`, and do NOT create files inside the repo. Do NOT `git add`/`commit`/`push`. Bound every command with `timeout -k 5 <secs>`.

## CONTEXT
`bin/teleframe-worker` is the package's Temporal worker entry point. Before this slice it constructed `new TemporalWorker($taskQueue, $pairs)` with the default `ContainerResolver::refusing()`, so it registered five activities and could execute NONE of them. It now takes EXPLICIT routes to a host container — and the default is UNCHANGED: no flags means the refusing resolver, and every tick refuses by name. That default is the property this test file protects.

Current flags: `--task-queue=`, `--app=`, `--call=`, `--bootstrap=PATH`, `--seam-file=PATH`, `--buckets=a,b,c`, `--describe`, `--help`.
- `--bootstrap=PATH` — PATH is a host directory or its `bootstrap/app.php`; the file must return an `Illuminate\Contracts\Container\Container`.
- `--seam-file=PATH` — a PHP file that must RETURN a `MeRezaRezaei\Teleframe\Store\Schedules\Worker\ContainerResolver`.
- `--buckets=a,b,c` — the worker's FALLBACK bucket list, normalised by comma-split + trim + drop-empty.
- Passing BOTH `--bootstrap` and `--seam-file` is a named refusal, exit 1.

READ `bin/teleframe-worker` IN FULL FIRST — it is the thing under test, and the exact wording of every message matters.

## WHAT TO TEST — the operator surface, by RUNNING the script
Shell out with `proc_open` (or `shell_exec` with a redirect) so you capture BOTH stdout and stderr AND the exit code. Use `PHP_BINARY`, and resolve the repo root as `dirname(__DIR__, 2)`. ALWAYS pass a `timeout` inside the command string too, so a hung worker can never hang the suite. Never invoke the script WITHOUT `--describe` or `--help` except in the one test that deliberately checks the polling banner refuses to be quiet (see 5).

Use `#[Test]`, `PHPUnit\Framework\TestCase`, `declare(strict_types=1)`, `final class`, namespace `MeRezaRezaei\Teleframe\Tests\Store` — NO, use `MeRezaRezaei\Teleframe\Tests\Console` (it lives in `tests/Console/`, and that suite is already registered in phpunit.xml.dist).

1. `help_exits_zero_and_documents_every_flag` — `--help`: exit 0, and the output names `--bootstrap`, `--seam-file`, `--buckets`, `--describe`, `--task-queue`, `--app`, `--call`, `--help`. Assert the text states that with neither `--bootstrap` nor `--seam-file` the worker holds the REFUSING resolver, and that binding a seam is not proof a server dispatches a tick.

2. `describe_with_no_flags_says_loudly_that_every_tick_will_fail` — THE CENTRAL TEST. `--describe` with no container flag: exit 0, and the output must say all five activity types fail on every tick, must name the refusing resolver, and must tell the operator to pass exactly one of `--bootstrap` / `--seam-file`. Assert distinctive substrings you find in the real output, and cross-check the count against the number of activity types the script prints. ALSO assert it does NOT claim the worker can run a tick: it must contain the sentence that there is no live Temporal server (`no live Temporal server`). This is the honesty assertion — the default must be LOUD, never a quiet success.

3. `describe_reports_the_sweep_bucket_default_the_operator_asked_for` — `--describe --buckets='alpha, beta ,'`: exit 0, output names the normalised `alpha` and `beta` and says a schedule payload that names its own buckets takes precedence. And `--describe` with NO `--buckets` must say the sweep uses no buckets and sweeps whatever the dialog walk finds (the same as `php artisan teleframe:tstore sync` with no `--buckets`).

4. `a_missing_bootstrap_path_is_a_named_refusal_not_a_silent_fallback` — `--describe --bootstrap=/nonexistent/path/xyz`: exit code 1, stderr names the path it could not resolve and states no seam is bound. Assert the output does NOT look like a successful describe.

5. `giving_both_container_routes_is_a_named_refusal` — `--describe --bootstrap=<a real path> --seam-file=<a real path>`: exit 1, stderr says both were given and that exactly one may be passed. You can pass the same harmless existing path twice (e.g. `bin`) since the mutual-exclusion check fires before either path is resolved — VERIFY that ordering by reading the script; if the check fires first, a nonexistent path for BOTH also works. Use whatever you confirm.

6. `a_seam_file_that_returns_something_else_is_refused_rather_than_downgraded` — write THREE throwaway PHP files into `sys_get_temp_dir()` (NOT the repo), each `require`-ing nothing and `return`ing respectively: an int, a `new stdClass`, and a file that `throw`s. For each: exit 1 and stderr naming the expected `ContainerResolver` class and the actual type. Assert the message does NOT quietly fall back to the refusing default (it should say so explicitly). Clean the temp files up in `tearDown()`.

7. `a_seam_file_returning_a_real_resolver_is_accepted_and_reported` — the positive case, and the one that proves `--seam-file` is not just a refusal factory. Write a temp PHP file that returns a `ContainerResolver` with ONE bound seam (an anonymous object bound under the string `teleclient.tstore.service` — the script only needs a `ContainerResolver`, it does not type-check the object). Run `--describe --seam-file=<file>`: exit 0, and the output must say ONE seam is bound, name it, and name the remaining seams as NOT bound / refusing by name. It must still contain the honest-limit sentence. Clean up.

8. `a_seam_file_with_no_seams_bound_is_still_reported_as_nothing_bound` — a temp file returning `ContainerResolver::refusing()`. `--describe --seam-file=<file>`: exit 0, and the output must say NO seam is bound and that every activity tick will fail. The operator must not be able to mistake "a resolver was passed" for "the resolver can serve something". Clean up.

## HARD CONSTRAINTS
- **ZERO `preg_*` / regex** in your test file. (`str_contains`, `explode`, `trim`, `str_starts_with` are fine.) The script under test has none either.
- These are SUBPROCESS tests: keep the total runtime modest and make every invocation bounded. If a run ever hangs, the test must fail rather than hang the suite.
- No mocking. Assert on the real script's real stdout/stderr/exit code.
- PSR-12 / pint clean, with a long WHY docblock in the house voice (this repo explains the defect being killed, cites `file:line`, and states honest limits). Match `tests/Console/BackupCommandTest.php`'s tone.
- Do NOT duplicate: `tests/Store/WorkerTickReachabilityTest.php` (activity reachability) and `tests/Store/WorkerSeamBindingsTest.php` (the adapter class) are being written by others and already cover the in-process behaviour. YOUR file is only the subprocess/operator surface.

## VERIFY (run these, report the REAL output)
1. `timeout -k 5 30 php -l tests/Console/WorkerEntryPointTest.php` → no syntax errors.
2. `timeout -k 5 200 vendor/bin/phpunit tests/Console/WorkerEntryPointTest.php` → all green, and report the WALL-CLOCK time (subprocess tests must not add minutes). This SHORT focused run is allowed. Do NOT run the full suite, do NOT run `composer verify` — long runs belong to GitLab CI.
3. `timeout -k 5 20 grep -c 'preg_' tests/Console/WorkerEntryPointTest.php` → 0.
4. `timeout -k 5 90 vendor/bin/pint --test tests/Console/WorkerEntryPointTest.php` → clean (apply pint to THIS FILE ONLY if needed, then re-check).
5. `timeout -k 5 20 git status --short` → confirm you only added your one file and that no temp files landed in the repo.
6. Confirm no stray temp files: `timeout -k 5 20 ls /tmp/*.php 2>/dev/null | head` — report what is there (other agents may use /tmp too; do NOT delete files you did not create).

## REPORT BACK
The test names, the phpunit output with wall-clock time, the pint result, the actual substrings you assert on, and anything in `bin/teleframe-worker` that you believe is WRONG or misleading — say it, do not silently work around it.

I'll start by reading the script under test in full.

Now let me read the supporting classes and the reference test for tone.

Now let me run the actual script and capture real output.

Now I have everything I need. Writing the test file.

Now the focused phpunit run:

Two real findings. Let me reproduce them precisely before fixing.

Both are real, and one is instructive: `'FQCN'::refusing()` is *valid* PHP (a string literal in class-name position), so case 8 accidentally passed for the right reason, while `new 'FQCN'` is a ParseError. Fixing both.

Done. All gates green.

## Test names (`tests/Console/WorkerEntryPointTest.php`, `#[Test]`, `final`, `declare(strict_types=1)`, ns `…\Tests\Console`, plain `TestCase`)

```
Help exits zero and documents every flag
Describe with no flags says loudly that every tick will fail
Describe reports the sweep bucket default the operator asked for
A missing bootstrap path is a named refusal not a silent fallback
Giving both container routes is a named refusal
A seam file that returns something else is refused rather than downgraded
A seam file returning a real resolver is accepted and reported
A seam file with no seams bound is still reported as nothing bound
```

## VERIFY output (real)

| # | command | result |
|---|---|---|
| 1 | `php -l` | `No syntax errors detected` |
| 2 | `vendor/bin/phpunit tests/Console/WorkerEntryPointTest.php` | `OK (8 tests, 114 assertions)`, `Time: 00:01.161`, **wall clock `real 0m1.406s`** |
| 3 | `grep -c 'preg_'` | `0` |
| 4 | `vendor/bin/pint --test <file>` | `{"tool":"pint","result":"passed"}` |
| 5 | `git status --short` | only `?? tests/Console/WorkerEntryPointTest.php` is mine; the rest is other agents' work (`bin/teleframe-worker`, `TemporalWorker.php`, `tests/Store/WorkerSeamBindingsTest.php`, `…/WorkerTickReachabilityTest.php`, …). No `git add`/`commit`/`push`. |
| 6 | `ls /tmp/*.php` | 10 files, all other agents' (`BriefDemandProbeTest.php`, `DbgTest.php`, `argtest.php`, …) — left alone. My exploration files (`/tmp/wo_*`, `/tmp/wo-seams-*`) deleted; `tearDown()` leaves zero `teleframe-worker-seam-*.php` behind. |

11 subprocess invocations, each `timeout -k 5 15 <PHP_BINARY> …` inside the command string, plus a 25s PHP-side `stream_select` deadline → a hung worker **fails** the test (exit 124 and signal-kill both get named messages), never hangs the suite.

## Substrings asserted (all from real output)

- **help**: `With neither --bootstrap nor --seam-file`, `this worker holds the REFUSING resolver`, `all five activity types fail on`, `each refusing by name`, `Pass EXACTLY ONE of`, `Binding a seam is not proof a server` + `dispatches a tick`, `no live Temporal server`; all 8 flag names; `stderr === ''`.
- **central**: `Seam posture: NO CONTAINER WAS GIVEN.`, `…ContainerResolver::refusing()`, `which binds no factory for any seam`; **`Consequence: ALL 5 activity types above FAIL ON EVERY TICK.`** with `5` parsed out of the run's own `Activity types served (5): …` line and cross-checked against the 5 parsed names (asserted literally); `throws naming the seam it needs`; `returning null would let a tick report success`; `pass EXACTLY ONE of`; `no live Temporal server`; and **not** `seam is bound` anywhere.
- **buckets**: `Sweep default buckets: alpha, beta.` (proves trim+drop-empty), not `beta ,` / `, ,` / `, .`; `a payload that names buckets uses its own instead`; and with no flag `Sweep default buckets: none.` + `sweeps whatever the dialog walk finds` + `running php artisan teleframe:tstore sync with no --buckets`.
- **missing bootstrap**: exit 1, `stdout === ''`, `--bootstrap=/nonexistent/path/xyz`, `does not resolve to a readable PHP file`, `Expected /nonexistent/path/xyz`, `or the bootstrap/app.php inside it`, `No seam is bound and every activity tick will fail.`, and **not** `Seam posture` / `Activity types served`.
- **both routes**: exit 1, `were BOTH given`, `exactly one may be passed`, `Nothing has been bound and no worker has started.` — and **not** either path-resolution refusal, which is what pins the ordering (mutual exclusion at `bin/teleframe-worker:290` sits above both resolutions at `:315`/`:377`). I used two nonexistent paths because that ordering makes them safe.
- **bad seam files**: `returned int`, `returned stdClass`, `threw RuntimeException`, `This is NOT downgraded to the refusing resolver`, `quietly does nothing`, and `it must RETURN a …ContainerResolver` for the two return-value branches.
- **good seam file**: `Seam posture: NO LARAVEL CONTAINER`, `the resolver was handed over by --seam-file=<path>`, `Seams that resolver bound (1): teleclient.tstore.service`, `Seams NOT bound (4): teleclient.app.service, teleclient.notify.watchdog, teleclient.store.backup.service, teleclient.store.backup.target`, `"teleclient.app.service" is unbound: … will REFUSE BY NAME`, `Binding a seam is NOT proof a server dispatches a tick`, `no live Temporal server`.
- **empty seam file**: `Seam posture: NO CONTAINER WAS GIVEN.`, `::refusing()`, `which binds no factory for any seam`, `FAIL ON EVERY TICK`, and **not** `Seams that resolver bound` / `Seams NOT bound` / `1 container seam(s) bound`.

## Things in `bin/teleframe-worker` I believe are WRONG or misleading

1. **A `--seam-file` that returns an empty resolver is described as "NO CONTAINER WAS GIVEN" — false.** The operator *did* give a container route. `tf_worker_seam_report` (`bin/teleframe-worker:116`) branches on `$bindings === null && $resolver->seams() === []`, so the `--seam-file=` path falls into the no-container branch and its output is **byte-identical to `--describe` with no flags at all** — the flag is erased from the report. Safe (nothing is claimed as bound), but the sentence is untrue and it costs the operator the one fact they wanted (`--seam-file` was accepted, and it was empty). A one-line route prefix would fix it.
2. **The throw-branch refusal never names the expected class.** `:388-394` (threw) names the `Throwable`; `:398-404` (wrong type) names `ContainerResolver`. A host author whose seam file explodes gets `threw RuntimeException: …` with **zero** pointer to the type it was supposed to return — the one case where the operator most needs it. I asserted the asymmetry rather than papering over it (the test flips if fixed).
3. **The help text hard-wraps mid-sentence.** `Binding a seam is not proof a server` / `dispatches a tick` (`:239-240`). Not a bug, but it means a single-line substring assertion on a wrapped heredoc sentence is asserting a reflow nobody sees — I split the assertion and said why. Anyone reflowing that heredoc will hit my test.
4. **`--describe` never reaches the polling banner's NO SEAM IS BOUND sentence.** That wording (`bin/teleframe-worker:456-459`) is the loudest disclosure in the file and it is **unproven by any test I could write**, because the bare path blocks on a server this repo doesn't have. The docblock records it as an explicit honest limit rather than leaving it looking covered.
5. Minor, unused today: the `--buckets` normalisation at `:415-421` is correct and matches `StoreSyncActivity`, but `--describe` only reports the *result*, never that the value was a fallback rather than an override — that sentence lives on the other side of the flag boundary in `TemporalWorker::describe()`. Fine, just worth knowing the two facts come from two files.

I did not touch `bin/teleframe-worker`, `bin/standalone-smoke.php`, or anything else in the repo.
