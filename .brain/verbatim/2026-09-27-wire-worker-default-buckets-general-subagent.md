Repo: /home/me/Documents/projects/teleframe, branch `main`. OTHER AGENTS ARE WORKING IN THE SAME WORKTREE CONCURRENTLY. You own EXACTLY TWO FILES, listed below. Touch nothing else. Do NOT `git add`, `git commit`, or `git push`. Every command you run must be bounded with `timeout -k 5 <secs>`.

## YOUR FILES (the only two you may edit)
1. `src/Teleframe/Store/Schedules/Worker/StoreSyncActivity.php`
2. `src/Teleframe/Store/Schedules/Worker/TemporalWorker.php`

## THE GAP YOU ARE CLOSING (item 2 of the slice)
`StoreSyncActivity` reads the operator's optional bucket list from `payload['buckets']` (see its `buckets()` method and the `BUCKETS_KEY` const). But a Temporal schedule's payload is fixed server-side by `StartWorkflowAction::new($type)` — there is NO command line at tick time, so a scheduled sweep can never name buckets. A previous agent flagged this and left it.

Temporal's dispatch path is workflow → activity with the payload forwarded verbatim (`StoreSyncWorkflow::run()` yields `$activity->sync($payload)`), and the worker CONSTRUCTS the activity instance. So the only place a bucket list can be introduced for a scheduled tick is WORKER-SIDE, at registration time. That is what you are adding.

## REQUIRED BEHAVIOUR (exact, the orchestrator fixed this)

`StoreSyncActivity`:
- Constructor gains a SECOND optional parameter, AFTER the existing `$resolver`, so the existing single-arg call sites keep working and the class still has ZERO required parameters:
  `public function __construct(private readonly ContainerResolver $resolver = new ContainerResolver, private readonly array $defaultBuckets = []) {}`
  (`getNumberOfRequiredParameters()` must stay 0 — a test asserts the class is plain-PHP constructible.)
- Precedence in `sync()`: the SCHEDULE's payload wins; `$defaultBuckets` is the fallback when the schedule names none; and when both are absent the list is EMPTY, which is the command's own documented default (`php artisan teleframe:tstore sync` with no `--buckets` passes an empty array). Existing behaviour for a schedule that DOES name buckets must be byte-identical to today.
- The fallback list must go through the SAME normalisation the `--buckets` option gets: trim each entry, drop empty strings. Accept the worker default as a comma-separated string OR a plain list, exactly as `buckets()` already does for a payload value — one code path, not two.
- The returned report gains ONE new key alongside the existing ones (`requested_buckets`, `walked`, `upserted`): `buckets_source`, whose value states where the list came from — `'schedule'` when the schedule named it, `'worker-default'` when the worker's `--buckets` supplied it, `'command-default'` when neither did and the empty list is the command's own behaviour. This is the "clearly stated default, not a silent one" requirement: a tick's own output must say which of the three it was.
- Do NOT change the shape or name of any existing report key. A test in `tests/Store/StoreMaintenanceWorkerActivityTest.php` asserts `requested_buckets` exactly; it must still pass.

`TemporalWorker`:
- Constructor gains `private readonly array $defaultBuckets = []` as the **SIXTH** parameter — i.e. appended AFTER the existing `?Closure $sdkProbe = null`, NOT before it. This is a hard constraint: `bin/standalone-smoke.php:686` (a file you may NOT edit) constructs `new TemporalWorker('tstore', [], new ContainerResolver, new WorkflowTypeCatalog, static fn (): bool => false)` with FIVE POSITIONAL arguments, so `$sdkProbe` must remain the fifth parameter or that gate breaks. Put a comment in the constructor docblock saying exactly this and citing the file:line.
- In `register()`, the `StoreSyncActivity` factory closure must pass the list: `fn (): object => new StoreSyncActivity($this->resolver, $this->defaultBuckets)`. Leave the other four activities' registrations untouched.
- Add a small public accessor, `public function defaultBuckets(): array`, so `bin/teleframe-worker` and tests can report the effective default without reflection.
- `describe()` gains ONE line stating the effective sweep default: when `--buckets` was given, name the buckets; when not, say plainly that a sweep which does not name buckets in its schedule payload sweeps whatever the dialog walk finds — the same as `php artisan teleframe:tstore sync` with no `--buckets`. Do not claim more than that. Do not change any existing line of `describe()` — a test asserts its current wording.
- The class docblock's "WHAT THIS REGISTERS" section and the honesty notes must stay accurate; add a sentence recording that the worker-supplied bucket default is a DEFAULT and that a schedule's own payload overrides it.

## HARD CONSTRAINTS (violating any of these fails the slice)
- **ZERO `preg_*` / regex** anywhere, including comments.
- **No `Temporal\` SDK class in any signature or property.** `temporal/sdk` stays require-DEV and these files must load with it absent.
- **Nothing dials or resolves at construction.** The `defaultBuckets` is a plain list, copied in the constructor; no service is touched.
- Plain-PHP constructible with no container; `declare(strict_types=1)`, `final`, PSR-12, and the house docblock voice (long WHY prose naming the defect, citing `file:line`, stating honest limits). Match `TemporalWorker.php`'s existing density.
- Must pass `vendor/bin/phpstan analyse --level=5 src/Teleframe/Store/Schedules/` → `[OK] No errors`.
- Do NOT weaken the honesty machinery. `WorkflowTypeCatalog` is deliberately strong right now (`ACKNOWLEDGED_UNSERVED` is empty, gaps recorded through a constructor `$unserved` map, tests assert every type the tree produces is served). Do not modify `WorkflowTypeCatalog` at all, do not record a gap, do not delete a test.
- `teleclient.store.backup.target`, `teleclient.notify.watchdog`, `teleclient.app.service`, `teleclient.tstore.service`, `teleclient.store.backup.service` are the five seam names. Another agent is writing the class that binds them; you do NOT write that and do not touch `ContainerResolver`.

## VERIFY BEFORE YOU REPORT (run these yourself, report the real output)
1. `timeout -k 5 30 php -l` on both files → no syntax errors.
2. `timeout -k 5 200 vendor/bin/phpunit tests/Store/StoreMaintenanceWorkerActivityTest.php tests/Store/TemporalWorkerRegistrationTest.php` → all green, no failures, no errors. This is a SHORT focused run and is allowed. Do NOT run the whole suite and do NOT run `composer verify`.
3. `timeout -k 5 180 vendor/bin/phpstan analyse -c phpstan.neon.dist --level=5 src/Teleframe/Store/Schedules/` → `[OK] No errors`.
4. `timeout -k 5 20 grep -rn 'preg_' src/Teleframe/Store/Schedules/Worker/StoreSyncActivity.php src/Teleframe/Store/Schedules/Worker/TemporalWorker.php` → no NEW hits (report what you find; there should be none).
5. A throwaway probe in `/tmp/codeg-acp/564978-24f114ce/opencode/probe-buckets.php` (NOT in the repo) proving the three-way precedence with a hand-rolled StoreService double bound through a `ContainerResolver`: schedule payload wins over the worker default; worker default used when the schedule names none; empty list with `buckets_source === 'command-default'` when neither. Delete it afterwards. If you cannot construct a working StoreService double, say so plainly rather than skipping the check — the orchestrator will cover it.
6. `timeout -k 5 20 git -C /home/me/Documents/projects/teleframe status --short` → confirm ONLY your two files show as modified, plus whatever other agents have in flight (do not touch theirs).

DO NOT run the full phpunit suite and DO NOT run `composer verify` — long runs belong to GitLab CI. Do not edit any test file; the orchestrator is writing the tests.

## REPORT BACK
The final constructor signatures, the three-way precedence probe result, the phpunit + phpstan outputs, and any judgement call I should know about.

I'll start by reading my two files and the constraints that bind them.

Now let me read the binding constraints: the tests I must not break, the smoke gate, the workflow, the resolver, and the service.

Now the two hard external constraints: the smoke gate construction and the `describe()` test assertions.

Everything checks out: smoke uses 5 positional args, and `describe()` assertions are substring-based. Let me check remaining call sites and the full-report assertions.

Let me get exact line numbers for the citations I need in the docblocks.

Now I'll write `StoreSyncActivity`. First the docblock section that currently states the two-way rule:

Now the constants and constructor:

Now `sync()` and the two-method precedence/normalisation split:

Now `TemporalWorker`. Constructor with the hard sixth-position constraint:

Now the accessor, the registration closure, and the `describe()` line:

Now the class docblock — the `WHAT THIS REGISTERS` section and the construction-inert enumeration:

Now the verification gates, in order:

Gates 1–4 green. Now the throwaway probe — I need a real `StoreService` shape, so let me check its constructor and the in-memory ports the tests use.

Gates pass. Now the throwaway probe (outside the repo), mirroring the test's real `StoreService` double:

The one FAIL is a bug in my probe's own expectation (I built it with a `['ledger']` default, so `'worker-default'` is the correct value — check 2 already proved that). Fixing the probe line and re-running:

All 15 checks pass. Deleting the probe and confirming the worktree:

My two files, plus other agents' in-flight work untouched. Since `bin/standalone-smoke.php:686` is a hard constraint I can't edit, let me actually verify the gate still passes:

Gate green, and the other agent's `bin/teleframe-worker` already calls `new TemporalWorker(..., resolver: $resolver, defaultBuckets: $buckets)` — the named-arg call works with my signature. Final review of both files:

One formatting fix — the precedence list has a missing space and inconsistent marker alignment:

Done. Two files touched, nothing staged or committed.

## Constructor signatures

```php
// StoreSyncActivity — 2nd param optional, 0 required params preserved
public function __construct(
    private readonly ContainerResolver $resolver = new ContainerResolver,
    private readonly array $defaultBuckets = [],
) {}

// TemporalWorker — SIXTH, after ?Closure $sdkProbe (docblock cites bin/standalone-smoke.php:686)
public function __construct(
    private readonly string $taskQueue = 'default',
    private readonly array $appCalls = [],
    private readonly ContainerResolver $resolver = new ContainerResolver,
    private readonly WorkflowTypeCatalog $types = new WorkflowTypeCatalog,
    ?Closure $sdkProbe = null,
    private readonly array $defaultBuckets = [],
) { $this->sdkProbe = $sdkProbe; }
```

Plus `public function defaultBuckets(): array`, the registration closure `fn (): object => new StoreSyncActivity($this->resolver, $this->defaultBuckets)` (other four untouched), one new `describe()` line, and three source consts (`SOURCE_SCHEDULE`/`SOURCE_WORKER_DEFAULT`/`SOURCE_COMMAND_DEFAULT`).

## Verification (real output)

1. `php -l` both → `No syntax errors detected` ×2.
2. `vendor/bin/phpunit tests/Store/StoreMaintenanceWorkerActivityTest.php tests/Store/TemporalWorkerRegistrationTest.php` → `OK (37 tests, 126 assertions)`, 0 failures, 0 errors.
3. `vendor/bin/phpstan analyse -c phpstan.neon.dist --level=5 src/Teleframe/Store/Schedules/` → `[OK] No errors` (22 files).
4. `grep -rn 'preg_'` on both files → **no hits** (exit 1).
5. Probe (written to `/tmp`, deleted after; 15/15 `ALL CHECKS PASS`): schedule payload `['schedule-bucket']`/`'schedule'` over worker default `['worker-default-bucket']`; worker default used when payload names none; `[]` + `'command-default'` when neither; report key order `['requested_buckets','walked','upserted','buckets_source']`; registration factory yields a real `StoreSyncActivity` carrying the list.
6. `git status --short` → my 2 files + other agents' `AGENTS.md`, `bin/teleframe-worker`, `src/Teleframe/Backup/TelegramVault.php`, `src/Teleframe/Store/Schedules/Worker/LaravelWorkerBindings.php`, two test files. Untouched by me.

## Judgement calls you should know

- **I also ran `php bin/standalone-smoke.php` (exit 0) and `bin/standalone-smoke.php:686` passes** — that gate is the reason the sixth-position constraint exists, so verifying it was in scope. The other agent's `bin/teleframe-worker` already calls `new TemporalWorker($taskQueue, $pairs, resolver: $resolver, defaultBuckets: $buckets)`; the named argument works with this signature.
- **A payload naming an EMPTY list WINS over a worker default** (`buckets: []` → `[]`, source `schedule`). Two reasons: "the schedule wins" is absolute, and it preserves today's behaviour for that input verbatim. It is the only way for a host to say "register nothing extra" on a worker that has a default. Documented in the docblock and probe check 4.
- **The comma-separated-string shape is unreachable through the constructor.** The mandated signature types `$defaultBuckets` as `array`, so a string cannot enter under `strict_types=1`. I read "one code path, not two" as: the shared `buckets(mixed $raw, string $source)` normaliser handles both shapes and all three sources go through it. The worker default therefore gets exactly "trim each entry, drop empty strings" (probe check 5: `[' a ', '', '   ', 'b']` → `['a','b']`), not a per-element explode — exploding a list element would be a second semantics, not one path.
- **Degenerate case:** a worker default of `['  ']` selects `worker-default` but normalises to `[]`. I report the *origin*, not the emptiness, since the spec defines the value as where the list came from.
- **Error-message wording changed slightly** (kept the `buckets` substring the existing test asserts, via `self::BUCKETS_KEY`): the refusal now says the list "came from the <source>" instead of claiming a schedule carried it, which would be untrue on the worker-default path. Unreachable in practice (the param is typed `array`), but the prose no longer lies.
- **I edited two docblock lines that were not strictly new**, because leaving them would have made the honesty notes inaccurate: the "Construction is inert" enumeration now includes the bucket list, and the "WHAT THIS REGISTERS" section gained the default-vs-override paragraph. No `describe()` line was altered.
