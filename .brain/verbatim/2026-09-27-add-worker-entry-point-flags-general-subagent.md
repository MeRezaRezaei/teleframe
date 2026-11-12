Repo: /home/me/Documents/projects/teleframe, branch `main`. OTHER AGENTS ARE WORKING IN THE SAME WORKTREE CONCURRENTLY. You own EXACTLY ONE FILE: `bin/teleframe-worker`. Touch nothing else. Do NOT `git add`, `git commit`, or `git push`. Every command you run must be bounded with `timeout -k 5 <secs>`.

## THE GAP YOU ARE CLOSING
`bin/teleframe-worker` constructs `new TemporalWorker($taskQueue, $pairs)`, which takes the default `ContainerResolver::refusing()`. So every activity tick fails with "needs the `<seam>` seam and nothing is bound to it" — the worker registers five activities and can execute NONE of them. It is a `bin/` script rather than an artisan command precisely so that no provider edit was needed; that was correct, but it left the worker with no route to a container at all.

## THE DECISION YOU ARE IMPLEMENTING (the orchestrator fixed this — implement exactly, do not redesign)
The worker gains an EXPLICIT route to a host container, and **the default stays exactly as it is: the refusing resolver, no flags, refuses by name on every tick.** Do not add auto-discovery that silently boots a host app. An operator must ask for it.

Two mutually exclusive explicit routes, plus a payload default:

1. `--bootstrap=PATH` — boot a real Laravel host. Accept EITHER a directory containing `bootstrap/app.php` OR the `bootstrap/app.php` file itself. Then, mirroring this repo's OWN precedent at `bin/prove-host-install.php:407-412`:
   ```php
   $app = require $bootstrapFile;
   $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
   ```
   `$app` IS the container. Bind via the class another agent is writing right now:
   `$bindings = new LaravelWorkerBindings($app);` then `$resolver = $bindings->resolver();`
2. `--seam-file=PATH` — a host that is NOT Laravel-shaped hands its own resolver. `require` the file; it must RETURN a `MeRezaRezaei\Teleframe\Store\Schedules\Worker\ContainerResolver`. Anything else (a non-object, an object of another class, a file that throws) is a NAMED refusal on stderr and `exit(1)` — never a silent fallback to the refusing default, because a fallback there would be a worker that quietly does nothing.
3. `--buckets=a,b,c` — the operator's optional bucket list for the scheduled registry sweep, forwarded as `TemporalWorker`'s SIXTH constructor argument. Normalise it the way `StoreSyncActivity::buckets()` normalises a payload value: `explode(',', …)`, `trim` each, drop empty strings. Pass it as a NAMED argument: `new TemporalWorker($taskQueue, $pairs, resolver: $resolver, defaultBuckets: $buckets)`.

Giving BOTH `--bootstrap` and `--seam-file` is a named-error `exit(1)` (they are two answers to one question).

## TWO CLASSES YOU ARE CODING AGAINST (another agent is writing the first one right now)
```php
namespace MeRezaRezaei\Teleframe\Store\Schedules\Worker;

final class LaravelWorkerBindings
{
    public const SEAM_SOURCES = [/* … */];
    public function __construct(private readonly Illuminate\Contracts\Container\Container $container) {}
    public static function seamNames(): array;      // list<string>, sorted
    public function boundSeams(): array;            // list<string>, sorted
    public function unboundSeams(): array;          // list<string>, sorted
    public function resolver(): ContainerResolver;  // binds a factory per BOUND seam only
    public function describe(): string;             // one honest paragraph
}
```
`TemporalWorker` also gains `public function defaultBuckets(): array`. Its constructor's SIXTH parameter is `$defaultBuckets` (the fifth stays `$sdkProbe`, because `bin/standalone-smoke.php:686` passes five positional args to it). Also use the existing `TemporalWorker::describe()` and `TemporalWorker::resolver()` accessors.

If `LaravelWorkerBindings` does not exist yet when you test, that is expected — write against the contract above, and verify the parts you can (`--help`, `--describe` with no flags, the named refusals for a missing/invalid `--bootstrap` and a bad `--seam-file`).

## THE HONESTY REQUIREMENTS — these are the point of the slice
- **The no-flag path must behave EXACTLY as it does today**: `ContainerResolver::refusing()`, same `--describe` output plus the new seam lines, same SDK-missing refusal, same polling. No flag may make the worker *quieter* about what it cannot do.
- `--describe` must additionally state the seam posture: which seams are bound from the host container and which are not, and for each UNBOUND one that a tick will refuse by name. With NO `--bootstrap`/`--seam-file`, `--describe` must say unmistakably that no container was given, that all five activity types will fail on every tick, and exactly how to fix it. Get this from `LaravelWorkerBindings::describe()` where you have a container, and write the equivalent sentence by hand for the refusing case.
- The polling banner (the `fwrite(STDERR, …)` before `$worker->run()`) must state the bound seams. When nothing is bound it must say so and point at the two flags.
- Every NEW stderr message must be loud and name the thing that is wrong. Never a deprecation, never exit 0 on a misconfiguration.
- NOTHING NEW may claim a tick will work. This repo has no live Temporal server and no live Telegram run. Your new prose must not imply that binding a seam proves a server dispatches a tick, and must not imply a message was sent. The existing file header already carries that disclaimer — keep it and make sure your additions do not contradict it.

## ALSO UPDATE THE HEADER DOCBLOCK AND `--help`
The header comment block at the top of the file documents usage and WHY THIS EXISTS. Add the new flags to the usage list and add a short section recording, in the same honest voice, (a) that the seams are bound from the host's container at worker boot, (b) that the default refuses by name and why that is deliberate, (c) what `--buckets` is and that a schedule's own payload overrides it. Keep the existing content — do not delete the WHY THIS EXISTS or WHAT THIS DOES NOT PROVE sections.

## HARD CONSTRAINTS
- **ZERO `preg_*` / regex** in the file.
- **No `Temporal\` SDK class in any signature or property** — and note the file already has `use Temporal\WorkerFactory` imported inside `TemporalWorker`, but YOUR file must not import any SDK symbol. `temporal/sdk` is require-DEV; the script must still run its `--help`/`--describe` paths with the SDK absent.
- Keep the existing autoload discovery loop and the existing `getopt` option list style.
- Do not add a `use` for a class you do not reference. Do not create any new file. Do not touch `bin/standalone-smoke.php` or any other `bin/` script.
- `declare(strict_types=1);` and PSR-12 / the repo's pint style.

## VERIFY BEFORE YOU REPORT (run these yourself, report the real output)
1. `timeout -k 5 30 php -l bin/teleframe-worker` → no syntax errors.
2. `timeout -k 5 30 php bin/teleframe-worker --help` → prints the new flags, exit 0.
3. `timeout -k 5 30 php bin/teleframe-worker --describe` → exit 0, and the output states the refusing posture loudly (no container given → five activity types will fail on every tick → how to fix). Paste the actual output.
4. `timeout -k 5 30 php bin/teleframe-worker --bootstrap=/nonexistent/path` → non-zero exit and a stderr message naming the missing path. Paste it.
5. `timeout -k 5 30 php bin/teleframe-worker --bootstrap=/tmp --seam-file=/tmp/x.php` → non-zero exit naming the mutual exclusion. Paste it.
6. Create a throwaway PHP file in `/tmp/codeg-acp/564978-24f114ce/opencode/` that returns something that is NOT a ContainerResolver (e.g. `return 42;`), run `timeout -k 5 30 php bin/teleframe-worker --seam-file=<that file>` → non-zero exit with a message naming what was expected vs what came back. Paste it. Delete the temp files.
7. `timeout -k 5 20 grep -c 'preg_' bin/teleframe-worker` → 0.
8. `timeout -k 5 60 vendor/bin/pint --test bin/teleframe-worker` → clean (run it; if pint reports a fixable issue, apply ONLY to this file with `timeout -k 5 60 vendor/bin/pint bin/teleframe-worker` and re-check).

DO NOT run the full phpunit suite and DO NOT run `composer verify` — long runs belong to GitLab CI. Do not edit any test file; the orchestrator is writing the tests.

## REPORT BACK
The final `--help` text, the actual `--describe` output, the three named-refusal outputs with their exit codes, the pint result, and any judgement call I should know about.

I'll start by reading the file I own and the precedent referenced.

Now let me inspect the contracts I'm coding against.

`LaravelWorkerBindings` doesn't exist yet (as expected). Let me read the contracts.

Let me check whether the concurrent `TemporalWorker` change (sixth param) has landed.

`StoreSyncActivity` has landed; `TemporalWorker` has not yet gained the sixth param. Let me read the new contract.

Now I have the full contract. Writing the file.

`TemporalWorker` gained the sixth param and now prints its own bucket line — my paragraph is a duplicate. Let me check its wording before de-duplicating.

`TemporalWorker::describe()` already discloses buckets and precedence. Removing my duplicate — one source of truth.

Now the three named refusals.

Now the positive seam-file path and `--buckets` normalisation.

`LaravelWorkerBindings` landed and the complement works. Now the `--bootstrap` route against a real Laravel host — testbench ships an app skeleton in vendor.

The testbench app returns a closure, not an app. Let me build a throwaway host that returns a real `Application` with a stubbed kernel.

The `--bootstrap` route works end-to-end with a real `Illuminate\Foundation\Application`. Now the polling banner and a bound-seam case.

Now a host that actually binds seams, to prove the bound branch of the banner.

My enumeration duplicates `LaravelWorkerBindings::describe()`, which already prints the counts, names, and per-seam "refuses BY NAME". Removing the duplicate — one source of truth.

Clean. Now the bound-seam banner (proves the non-refusing branch) and pint.

Banners correct on both routes (the `run()` failure is pre-existing — no RoadRunner here). Applying pint to my file only.

Only intended lines replaced. Final full verification pass on the pint-formatted file.

Now the SDK-absent check, the three required refusals, and cleanup.

My no-SDK harness was broken (copied autoloader lost its paths). Let me build a proper shim that omits `temporal/sdk` entirely.

Both work with the SDK absent. Last check — the SDK-missing refusal on the run path — then cleanup.

Temp files cleaned. `bin/teleframe-worker` is my only modification (the rest are concurrent agents'). Final read-through of the delivered file.

Done. `bin/teleframe-worker` only — no `git add`/`commit`/`push`, all commands bounded.

## 1. `--help` (exit 0)

```
Teleframe Temporal worker

  --task-queue=NAME   The task queue the schedules were armed on (default: default)
  --app=NAME          Serve the telegram.app.run-call workflow type for this app
  --call=NAME         ... and this call. Repeat via repeated --app/--call pairs.
  --bootstrap=PATH    Bind the activity seams from a real Laravel host. PATH is
                      either the host's directory or its bootstrap/app.php. The
                      returned application is the container.
  --seam-file=PATH    Bind the activity seams from a host that is not Laravel-shaped.
                      PATH must be a PHP file that RETURNS a
                      MeRezaRezaei\Teleframe\Store\Schedules\Worker\ContainerResolver.
  --buckets=a,b,c     This worker's FALLBACK bucket list for the scheduled registry
                      sweep. A schedule payload that names its own list wins, even
                      when that list is empty.
  --describe          Print what this worker would register, then exit. No server needed.
  --help              This text.

A schedule armed for a workflow type this worker does not serve will fail on
every tick. --describe tells you which types are served; TemporalSchedulePublisher
prints the same per-schedule answer when it arms one.

THE SEAMS. Every activity resolves its Laravel collaborator through one
ContainerResolver seam, on the tick. With neither --bootstrap nor --seam-file
this worker holds the REFUSING resolver, so all five activity types fail on
every tick, each refusing by name. That default is deliberate and is not
"auto-discovery": nothing here boots a host app on its own. Pass EXACTLY ONE of
the two flags above to bind the seams. Binding a seam is not proof a server
dispatches a tick — this repo has no live Temporal server.
```

## 2. `--describe`, no flags (exit 0)

```
Temporal worker task queue: default
Workflow types served (5): teleclient.notify.check-no-show, teleframe.notify.check-no-show, teleframe:tstore backup, teleframe:tstore prune, teleframe:tstore sync
Activity types served (5): teleframe.app.run-call, teleframe.notify.check-no-show, teleframe.store.backup-dump, teleframe.store.hot-cache-prune, teleframe.store.registry-sweep
Sweep default buckets: none. A teleframe:tstore sync sweep whose schedule payload names no buckets uses none, and sweeps whatever the dialog walk finds. That is the same behaviour as running php artisan teleframe:tstore sync with no --buckets.
No app calls declared: NO telegram.app.run-call workflow type is registered, so a schedule armed for one will tick into a type nothing implements. Declare the (app, call) pairs the worker should serve (bin/teleframe-worker --app=name --call=name).
The Temporal PHP SDK is installed. Nothing above is proof that a server accepts a tick: this repo has no live Temporal server, so live dispatch is untested.

Seam posture: NO CONTAINER WAS GIVEN. This worker holds MeRezaRezaei\Teleframe\Store\Schedules\Worker\ContainerResolver::refusing(), which binds no factory for any seam.
Consequence: ALL 5 activity types above FAIL ON EVERY TICK. Each tick's first seam resolve() throws naming the seam it needs and that nothing is bound to it. Refusing is deliberate: returning null would let a tick report success having done nothing.
How to fix it: pass EXACTLY ONE of
  --bootstrap=PATH   a Laravel host — its directory, or its bootstrap/app.php — whose container binds the seams
  --seam-file=PATH   a PHP file that RETURNS a MeRezaRezaei\Teleframe\Store\Schedules\Worker\ContainerResolver
Then re-run --describe with that flag: it prints which seams the container bound and which a tick will still refuse by name.
```

## 3. The three named refusals

**`--bootstrap=/nonexistent/path`** → exit 1
```
Teleframe worker: --bootstrap=/nonexistent/path does not resolve to a readable PHP file. Expected /nonexistent/path (a host directory) or the bootstrap/app.php inside it. No seam is bound and every activity tick will fail.
```

**`--bootstrap=/tmp --seam-file=/tmp/x.php`** → exit 1
```
Teleframe worker: --bootstrap=/tmp and --seam-file=/tmp/x.php were BOTH given. They are two answers to one question — which container binds the worker activity seams — so exactly one may be passed. Nothing has been bound and no worker has started.
```

**`--seam-file=<file returning 42>`** → exit 1
```
Teleframe worker: --seam-file=/tmp/…/not-a-resolver.php returned int, but it must RETURN a MeRezaRezaei\Teleframe\Store\Schedules\Worker\ContainerResolver. This is NOT downgraded to the refusing resolver: that would be a worker that quietly does nothing.
```

Bonus refusals verified, same shape: `stdClass` returned, a seam file that throws (`RuntimeException: the host blew up`), a non-existent seam file, a directory with no `bootstrap/app.php`, and `--bootstrap`/`--seam-file` given with no value.

## 4. Pint

`vendor/bin/pint --test bin/teleframe-worker` → `{"result":"passed"}`. It first reported `single_quote`, `unary_operator_spaces`, `not_operator_with_successor_space`; I applied pint to this file only and re-checked clean. `php -l` clean, `grep -c 'preg_'` = 0, `grep -c 'Temporal\'` = 0.

## Judgement calls you should know about

**1. I deleted my own `--buckets` paragraph from `--describe` — it was a duplicate.** The concurrent `TemporalWorker` change landed mid-task and its `describe()` now prints `Sweep default buckets: …` including the precedence. I had written an equivalent line; two sources for one fact is exactly how an honest disclosure goes stale (the reasoning `StoreSyncActivity` encodes as "THE PRECEDENCE LIVES HERE AND ONLY HERE"). I also removed my per-seam enumeration on the `--bootstrap` route, because `LaravelWorkerBindings::describe()` already prints the bound count, the bound names, the NOT-bound names, and that each refuses BY NAME. Consequence: on the `--bootstrap` route the detail is *delegated prose*, not a loop I control. It currently satisfies every clause, but if you want a machine-checkable enumeration independent of the other agent's wording, say so and I'll re-add it as data lines.

**2. The hand-written refusing sentence names activity TYPES, not seam names.** The no-flag path cannot depend on `LaravelWorkerBindings` (it may be absent, and it only exists to serve a flag) and I refused to hardcode five seam strings that would drift from `SEAM_SOURCES`. So the default posture says "ALL 5 activity types above FAIL ON EVERY TICK … throws naming the seam it needs", which matches your phrasing, and the actual seam names surface on the `--bootstrap`/`--seam-file` routes.

**3. `--seam-file` enumerates the unbound complement via a guarded `class_exists()`.** No `describe()` exists on that route, so I derive the complement from `LaravelWorkerBindings::seamNames()`. If the catalog can't be loaded, the line says so plainly ("not enumerable on this route") rather than implying a complete list. Verified live: 1 bound → 4 unbound named.

**4. Two refusals are stricter than specified, deliberately.** `--bootstrap` accepting a non-`Container` return and `--seam-file` accepting a non-`ContainerResolver` return are both `exit 1` with no fallback, and the bootstrap file's `require` and `$app->make(Kernel::class)->bootstrap()` are each wrapped so a throwing host produces a named message instead of a stack trace.

**5. I added an `instanceof Container` guard on the bootstrap result** — not in your spec, but `$app->make(Kernel::class)` on a non-container is a fatal with a useless message, and "honest loud naming" beats a fatal.

**6. Verified with the SDK genuinely absent.** `temporal/sdk` is installed in this worktree, so I built a throwaway shim autoloader with no `Temporal\` entry at all (`class_exists('Temporal\WorkerFactory') === false`, `Roadrunner\Goridge\Relay === false`) and confirmed `--help` (0), `--describe` (0, with the SDK-missing refusal line present), and the run path (exit 1, named refusal). Also verified `--bootstrap` end-to-end against a real `Illuminate\Foundation\Application` in a throwaway host: 0-bound and 3-bound cases both print the correct posture, and the banner prints `3 container seam(s) bound: …` plus a separate line naming the 2 unbound seams. All temp files deleted.

**Not run, per your instruction:** `composer verify` and phpunit. The full-suite lane belongs to CI.
