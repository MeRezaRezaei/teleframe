Repo: /home/me/Documents/projects/teleframe, branch `main`. OTHER AGENTS ARE WORKING IN THE SAME WORKTREE CONCURRENTLY. You own EXACTLY ONE FILE, listed below. Touch nothing else. Do NOT `git add`, `git commit`, or `git push`. Every command you run must be bounded with `timeout -k 5 <secs>`.

## YOUR FILE (the only one you may create or edit)
`src/Teleframe/Store/Schedules/Worker/LaravelWorkerBindings.php` (new file)

## WHY THIS FILE EXISTS (the gap you are closing)
`bin/teleframe-worker` builds `new TemporalWorker($taskQueue, $pairs)`, which gets the default `ContainerResolver::refusing()`. So all five registered activities fail on EVERY tick with "needs the `<seam>` seam and nothing is bound to it". The worker registers five activities and can execute NONE of them. Four of the five seams ARE already bound by Laravel providers in this package; nothing in the tree ever hands those bindings to the worker. This class is the missing adapter: it reads a host's container and produces a `ContainerResolver` whose factories reach the real services.

## READ FIRST (context, do not edit)
- `src/Teleframe/Store/Schedules/Worker/ContainerResolver.php` — the resolver you produce. Read it fully. `resolve()` throws a NAMED RuntimeException for an unbound seam and for a factory that returns a non-object. `bind(string $seam, Closure $factory): self`, `seams(): list<string>`, `has(string $seam): bool`.
- The five activities, for their seam-name constants: `StoreBackupDumpActivity` (SERVICE_SEAM, TARGET_SEAM), `CheckNoShowActivity` (WATCHDOG_SEAM), `RunAppCallActivity` (RUNTIME_SEAM), `StorePruneActivity` (SERVICE_SEAM), `StoreSyncActivity` (SERVICE_SEAM). NOTE prune and sync share ONE seam (`teleclient.tstore.service`), so there are FIVE distinct seams, not six.

## THE EXACT API YOU MUST IMPLEMENT (the orchestrator fixed this; other agents are coding against it — do not rename anything)

```php
namespace MeRezaRezaei\Teleframe\Store\Schedules\Worker;

use Illuminate\Contracts\Container\Container;
use MeRezaRezaei\Teleframe\Store\Backup\DatabaseTarget;

final class LaravelWorkerBindings
{
    /** @var array<string, string> */
    public const SEAM_SOURCES = [ /* the five seams => container key, see below */ ];

    /**
     * @param  Container  $container  the host's container; NOTHING is resolved in this constructor
     * @param  null|array<string, string>  $seamSources  seam => container key override (tests); null = self::SEAM_SOURCES
     */
    public function __construct(
        private readonly Container $container,
        private readonly ?array $seamSources = null,
    ) {}

    /** Every seam this class knows how to bind, sorted. @return list<string> */
    public static function seamNames(): array;

    /** The seams this host's container HAS a binding for, sorted. @return list<string> */
    public function boundSeams(): array;

    /** The seams it does NOT, so those keep the refusing default. @return list<string> */
    public function unboundSeams(): array;

    /** A resolver binding ONE LAZY FACTORY PER BOUND SEAM ONLY. Never resolves anything itself. */
    public function resolver(): ContainerResolver;

    /** One honest paragraph for `bin/teleframe-worker --describe`. */
    public function describe(): string;
}
```

`SEAM_SOURCES` maps each seam to the container key it resolves FROM:

| seam | container key | note |
| --- | --- | --- |
| `StoreBackupDumpActivity::TARGET_SEAM` (`teleclient.store.backup.target`) | `DatabaseTarget::class` | **the only derivation — see below** |
| `StoreBackupDumpActivity::SERVICE_SEAM` (`teleclient.store.backup.service`) | itself | |
| `CheckNoShowActivity::WATCHDOG_SEAM` (`teleclient.notify.watchdog`) | itself | |
| `RunAppCallActivity::RUNTIME_SEAM` (`teleclient.app.service`) | itself | |
| `StoreSyncActivity::SERVICE_SEAM` (`teleclient.tstore.service`) | itself | |

Build the map from the activity constants (not string literals) so the seam names cannot drift. `DatabaseTarget::class` is a `use`d class name.

## THE ONE DERIVATION, and why it is not an invention
No provider in this repo binds the seam name `teleclient.store.backup.target`; that is why the target seam needs a source that IS bound. `src/Laravel/StoreBackupServiceProvider.php:558` binds `DatabaseTarget::class` from `teleframe.store.backup.database.*` config, and `src/Laravel/Console/TstoreCommand.php:488` resolves the backup target with exactly `$container->make(DatabaseTarget::class)` — the same call `php artisan teleframe:tstore backup` makes. So the scheduled dump and the manual dump reach the SAME DatabaseTarget object. Document this in the class docblock, citing both file:line facts.

## THE HONESTY HINGE — the single most important behaviour in this file
`resolver()` MUST bind a factory for a seam **only when `$this->container->bound($seamSource)` is true**. A seam the host has NOT bound is left unbound in the returned `ContainerResolver`, so the tick hits `ContainerResolver::resolve()`'s OWN named refusal — the same message a container-free worker produces. Do NOT bind a factory that calls `make()` unconditionally for an unbound seam: that would convert the worker's own honest, actionable refusal into a raw host `BindingResolutionException`, and the operator would be told to fix a container binding that does not exist. THIS IS THE PROPERTY THE WHOLE SLICE EXISTS TO PROTECT. State it in the docblock.

Also note: `Illuminate\Container\Container::bound()` returns TRUE for an alias, which is how `teleclient.notify.watchdog` is registered (`StoreBackupServiceProvider.php:238` does `$this->app->alias(BackupSupport::WATCHDOG_KEY, FacadeSupport::WATCHDOG_KEY)`). So the watchdog seam IS bound in a real host. That provider's factory can return `null` (it catches Throwable); let that null reach `ContainerResolver`, which already refuses a non-object by name — do not pre-check it, do not add a fallback, and do not invent a substitute watchdog.

The factory per bound seam must be a `Closure` that calls `$this->container->make($source)` when invoked (NOT at `resolver()` time, NOT at construction). Give it NO return type declaration, so a `null` from the host container reaches `ContainerResolver`'s own `is_object` check rather than a TypeError.

## `describe()` requirements
Must state, in plain text: the number of seams bound, the bound names, and — for every UNBOUND seam — that a tick for it will refuse by name and what the operator must do (pass a host container that binds it; the entry point is `TemporalWorker::ENTRY_POINT`, which is `php bin/teleframe-worker`). When NOTHING is bound, say so unmistakably and say that every one of the five activity types will fail on every tick. It must NEVER claim a tick can run just because the seams are bound — no live Temporal server exists in this repo. It must state the honest limit: binding the seams makes a tick REACH a real service method; it does not prove a Temporal server dispatches the tick, and it does not prove a real message was sent.

## HARD CONSTRAINTS (violating any of these fails the slice)
- **ZERO `preg_*` / regex** anywhere in the file. Not even in comments. No `preg_match`, `str_contains` is fine, `explode`/`trim` are fine.
- **No `Temporal\` (SDK) class in any signature, property, or import.** The SDK is require-DEV; the file must load with it absent. `use Illuminate\Contracts\Container\Container;` is fine — `laravel/framework` is a HARD require of this package, and PHP resolves parameter types only at call time, so the class still loads and its static methods work with no container.
- **Nothing dials, resolves, or instantiates a service in the constructor.** `resolver()` may call `bound()` (cheap, no service instantiation) and build closures. It must NOT call `make()`.
- Plain-PHP constructible with no booted Laravel app: `new LaravelWorkerBindings(new Illuminate\Container\Container)` must work, and a plain `Illuminate\Container\Container` is available (laravel/framework is a hard require).
- `declare(strict_types=1);`, `final class`, PSR-12 style, and the house docblock voice: this codebase explains WHY in long prose docblocks that name the defect being killed, cite `file:line` facts, and state honest limits. Match that density and honesty. Look at `ContainerResolver.php` and `TemporalWorker.php` for the voice.
- The class must pass `vendor/bin/phpstan analyse --level=5 src/Teleframe/Store/Schedules/` with `[OK] No errors`. Config is `phpstan.neon.dist`.

## VERIFY BEFORE YOU REPORT (run these yourself, report the real output)
1. `timeout -k 5 30 php -l src/Teleframe/Store/Schedules/Worker/LaravelWorkerBindings.php` → no syntax errors.
2. A short throwaway script (write it to `/tmp/codeg-acp/564978-24f114ce/opencode/probe-bindings.php`, NOT into the repo) that: builds a plain `Illuminate\Container\Container`, binds 3 of the 5 seams with anonymous classes, asserts `boundSeams()` returns exactly 3 sorted names and `unboundSeams()` the other 2, asserts `$resolver->has('teleclient.tstore.service')` is true and `$resolver->has('teleclient.app.service')` is false, asserts `$resolver->resolve('teleclient.tstore.service')` returns the bound object, and asserts `resolve()` on the unbound one throws a RuntimeException whose message contains the seam name. Delete the probe afterwards.
3. `timeout -k 5 180 vendor/bin/phpstan analyse -c phpstan.neon.dist --level=5 src/Teleframe/Store/Schedules/` → `[OK] No errors`.
4. `timeout -k 5 20 grep -n 'preg_' src/Teleframe/Store/Schedules/Worker/LaravelWorkerBindings.php` → no hits.
5. `timeout -k 5 20 grep -rn 'Temporal' src/Teleframe/Store/Schedules/Worker/LaravelWorkerBindings.php` → only the honest-limit prose sentence, no `use` statement and no type.

DO NOT run the full phpunit suite and DO NOT run `composer verify` — the long runs belong to GitLab CI. Do not edit any test file; the orchestrator is writing the tests.

## REPORT BACK
The file's final API surface, the two verify outputs, your probe's assertions and results, and any place where you had to make a judgement call I should know about.

I'll start by reading the context files.

Now I have everything. Writing the file.

Now the verifications.

Now the probe script and phpstan.

All 35 assertions pass. Now phpstan and a printed sample of `describe()`.

Now the SDK-absent load check, then cleanup.

Done. One file created, nothing else touched.

## Final API surface

`src/Teleframe/Store/Schedules/Worker/LaravelWorkerBindings.php` — `declare(strict_types=1)`, `final class`, 3 imports only (`Closure`, `Illuminate\Contracts\Container\Container`, `MeRezaRezaei\Teleframe\Store\Backup\DatabaseTarget`).

```php
public const SEAM_SOURCES;                       // array<string,string>, 5 entries
public function __construct(Container $container, ?array $seamSources = null);
public static function seamNames(): array;       // list<string>, sorted, 5
public function boundSeams(): array;             // list<string>, sorted
public function unboundSeams(): array;           // list<string>, sorted
public function resolver(): ContainerResolver;   // lazy, bound seams only
public function describe(): string;
// private: seamSources(): array, seamsWhere(Closure $matches): array
```

`SEAM_SOURCES` built from the activity constants — `StoreBackupDumpActivity::TARGET_SEAM => DatabaseTarget::class`, and the other four self-mapping. Reflection confirms the only typed parameters in the whole class are the constructor's `Container` / `?array` and the private helper's `Closure`.

## Verify output

```
$ php -l …/LaravelWorkerBindings.php
No syntax errors detected

$ vendor/bin/phpstan analyse -c phpstan.neon.dist --level=5 src/Teleframe/Store/Schedules/
 [OK] No errors          (22/22 files, 0 errors)

$ grep -n 'preg_' …        → no hits (exit 1)
$ grep -rn 'Temporal' …    → 10 hits, all prose + `TemporalWorker::` (this package's own
                             same-namespace class, same pattern as ContainerResolver.php:97).
                             No `use` for any Temporal\ SDK class; zero SDK types in any
                             signature, property, or import.
```

## Probe results — 35/35 pass, deleted

Required assertions, all green:
- `boundSeams()` returned exactly 3 sorted names: `teleclient.notify.watchdog`, `teleclient.store.backup.target`, `teleclient.tstore.service`
- `unboundSeams()` the other 2: `teleclient.app.service`, `teleclient.store.backup.service`
- `has('teleclient.tstore.service')` **true**; `has('teleclient.app.service')` **false**
- `resolve('teleclient.tstore.service')` returned the bound object (and is memoised)
- `resolve('teleclient.app.service')` threw `RuntimeException`, message contains the seam name **and** the substring `nothing is bound to it` — i.e. `ContainerResolver`'s own refusal, not a host `BindingResolutionException`

Additional properties I checked, because they're the ones that could regress silently:
- **The honesty hinge holds on the derived seam too.** Binding `teleclient.store.backup.target` under its *own* name leaves the target seam **unbound**, because its source is `DatabaseTarget::class`. The class did not treat a seam name as its own source key.
- **Laziness:** a counting binding showed `make()` calls = 0 after `resolver()`, = 1 after one `resolve()`.
- **A host `null` is refused, not a TypeError:** the untyped factory returned `null`, and `resolve()` raised `RuntimeException` with `not an object` naming the seam — the seam still counted as bound first, exactly as specified.
- `seamNames()` is 5, not 6; prune and sync share one seam.
- `describe()`: prints `0 of 5` on an empty container and states every one of the 5 activity types fails on every tick; the honest-limit line is emitted in **both** branches, never claims a tick can run, and always names `php bin/teleframe-worker`.
- Plain-PHP constructible with a bare `new Illuminate\Container\Container`; `seamNames()` works with no container instance at all.

## Judgement calls worth knowing

1. **The target seam is a real trap, and I documented it as one.** My first probe bound `teleclient.store.backup.target` by name and the target seam stayed unbound — the class was right, my probe was wrong. This is now an explicit assertion in the probe and a paragraph in the class docblock, because a reader who "fixes" the map to make that name self-mapping would silently rebind the target away from the config-derived `DatabaseTarget`.
2. **`describe()` uses `count(TemporalWorker::servedActivities())` rather than hardcoding 5.** It's the same-directory package class, not the SDK, and it means the sentence stays true if an activity is added. It does mean `describe()` reads five class constants — all in this package, all SDK-free.
3. **`$total` is `count($this->seamSources())`, not `count(self::SEAM_SOURCES)`,** so a test-supplied override describes itself accurately. Identical (5) in the default case.
4. **The honest-limit sentence is unconditional.** The spec only demanded it where seams are bound, but I moved it outside the branch — a host with nothing bound is exactly the operator most likely to over-read a green `--describe`.
5. **I did not pre-check the watchdog alias's `null`.** Confirmed by probe that `bound()` is true for it while the object may be absent, and the `null` is refused by `ContainerResolver` by name. Documented as the same refusal with better forensics, not a different one.
6. Other agents edited `StoreSyncActivity.php` and `TemporalWorker.php` while I worked. I re-ran phpstan after those landed: still `[OK] No errors`. `git status` shows my only change is the new untracked `LaravelWorkerBindings.php` — no `add`/`commit`/`push`.
