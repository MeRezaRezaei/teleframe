Repo: /home/me/Documents/projects/teleframe, branch `main`. OTHER AGENTS WORK IN THE SAME WORKTREE. You own EXACTLY ONE FILE: `tests/Store/WorkerSeamBindingsTest.php` (new). Touch nothing else. Do NOT `git add`/`commit`/`push`. Bound every command with `timeout -k 5 <secs>`.

## CONTEXT — what already exists and is already proven
`src/Teleframe/Store/Schedules/Worker/LaravelWorkerBindings.php` is a NEW class (already written, already passing phpstan). It reads a host container and produces a `ContainerResolver` whose factories reach the real services. Its API:

```php
final class LaravelWorkerBindings
{
    public const SEAM_SOURCES;                 // array<string,string>: 5 entries
    public function __construct(private readonly Illuminate\Contracts\Container\Container $container, private readonly ?array $seamSources = null) {}
    public static function seamNames(): array;  // list<string>, sorted, 5
    public function boundSeams(): array;        // list<string>, sorted
    public function unboundSeams(): array;      // list<string>, sorted
    public function resolver(): ContainerResolver;
    public function describe(): string;
}
```
The five seams and the container key each resolves FROM:
- `StoreBackupDumpActivity::TARGET_SEAM` (`teleclient.store.backup.target`) → `DatabaseTarget::class`  ← THE ONLY DERIVATION
- `StoreBackupDumpActivity::SERVICE_SEAM` (`teleclient.store.backup.service`) → itself
- `CheckNoShowActivity::WATCHDOG_SEAM` (`teleclient.notify.watchdog`) → itself
- `RunAppCallActivity::RUNTIME_SEAM` (`teleclient.app.service`) → itself
- `StoreSyncActivity::SERVICE_SEAM` (`teleclient.tstore.service`) → itself

A sibling file `tests/Store/WorkerTickReachabilityTest.php` ALREADY exists and ALREADY passes; it proves all five activities reach a real service through a real SDK worker. **Do not duplicate its tests.** Read it first to avoid overlap. Your file covers the ADAPTER's own contract only.

## THE TESTS TO WRITE (use PHPUnit 12 attributes: `#[Test]`, `use PHPUnit\Framework\TestCase`, `final class`, `declare(strict_types=1)`, namespace `MeRezaRezaei\Teleframe\Tests\Store`, one test class per file)

1. `it_knows_the_five_seams_the_five_registered_activities_need` — `seamNames()` returns exactly the five sorted names, each byte-identical to the corresponding activity's own const. Assert count is 5 and that prune and sync SHARE one seam (that is why it is five and not six). Also assert the set equals the set of distinct seam consts across the five activity classes.

2. `the_target_seam_resolves_from_the_class_keyed_database_target_and_not_from_its_own_name` — THE TRAP, and the most valuable test in your file. No provider in this repo binds `teleclient.store.backup.target`; the only key that IS bound is `DatabaseTarget::class` (`StoreBackupServiceProvider.php:558`), which is what `TstoreCommand.php:488` resolves for the manual dump. Assert: (a) `SEAM_SOURCES[TARGET_SEAM] === DatabaseTarget::class`; (b) in a container that binds `DatabaseTarget::class` but NOT the seam name, the target seam IS bound; (c) in a container that binds the seam NAME `teleclient.store.backup.target` but NOT `DatabaseTarget::class`, the target seam is NOT bound (so a "fix" that made the map self-mapping would silently rebind a scheduled dump away from the config-derived target). Both directions, or the test proves nothing.

3. `an_unbound_seam_is_left_out_of_the_resolver_so_the_workers_own_refusal_fires` — a container binding only 3 of 5. Assert `boundSeams()` and `unboundSeams()` partition the five exactly, and that `$resolver->has()` is false for each unbound seam. Then assert that `resolve()` on an unbound seam throws a `RuntimeException` whose message contains the seam name AND the substring `nothing is bound to it` — i.e. `ContainerResolver`'s OWN refusal, NOT a Laravel `BindingResolutionException`. Assert the message does NOT contain `BindingResolutionException`.

4. `it_resolves_nothing_until_an_activity_asks` — a container whose factories count invocations. After `new LaravelWorkerBindings($c)` and after `resolver()`, the count is 0. After one `resolve()`, it is 1. And a second `resolve()` of the same seam does not re-invoke (the resolver memoises).

5. `a_factory_returning_nothing_is_refused_rather_than_treated_as_a_service` — bind a seam to a closure returning `null` (this is real: `teleclient.notify.watchdog` is an ALIAS whose provider factory catches Throwable and returns null — `StoreBackupServiceProvider.php:238`). Assert `resolve()` throws a `RuntimeException` naming the seam and containing `not an object`. A null must never be handed to an activity as if it were a service.

6. `it_constructs_from_a_bare_container_with_no_laravel_application_booted` — `new LaravelWorkerBindings(new Illuminate\Container\Container)` works, and `LaravelWorkerBindings::seamNames()` works with NO instance at all. Also assert the constructor resolves nothing: a container whose only binding is a closure that throws — constructing + calling `seamsWhere`-equivalent public API (`boundSeams()`/`unboundSeams()`) must not invoke it.

7. `describe_says_what_is_bound_and_what_a_tick_will_refuse_without_ever_claiming_a_tick_will_run` — assert on the TEXT of `describe()`, both when some seams are bound and when none are. It must: name how many of five are bound, name the bound ones, name the NOT-bound ones and say a tick for each refuses BY NAME, and name the entry point `TemporalWorker::ENTRY_POINT`. And it must carry the honest limit — assert the text contains a statement that binding a seam does NOT prove a Temporal server dispatches the tick and does NOT prove a real message was sent (assert on distinctive substrings such as `does NOT prove a Temporal server dispatches the tick` and `live dispatch`). Assert it does NOT contain a claim that a tick can run or a message is sent. When NOTHING is bound, assert it says so unmistakably.

8. `an_empty_container_reports_every_activity_type_failing_on_every_tick` — a container binding none of the five. `boundSeams() === []`, `unboundSeams()` has all five, `describe()` states every one of the five registered activity types fails on every tick. Cross-check the count against `count(TemporalWorker::servedActivities())` so the prose cannot drift from the registry.

## HARD CONSTRAINTS
- **ZERO `preg_*` / regex** in the file. (`str_contains`, `explode`, `trim` are fine.)
- Plain PHPUnit, `PHPUnit\Framework\TestCase` — do NOT extend Orchestra Testbench and do NOT boot a Laravel app. `Illuminate\Container\Container` (a concrete, app-less container) is the tool.
- No mocking of the class under test. Bind real objects/anonymous classes; assert on what came back.
- Do not add tests that duplicate `tests/Store/WorkerTickReachabilityTest.php`.
- PSR-12 / pint clean, and a long WHY docblock in the house voice (this repo explains the defect being killed, cites `file:line`, and states honest limits). Match `tests/Store/StoreMaintenanceWorkerActivityTest.php`'s tone.

## VERIFY (run these, report the REAL output)
1. `timeout -k 5 30 php -l tests/Store/WorkerSeamBindingsTest.php` → no syntax errors.
2. `timeout -k 5 200 vendor/bin/phpunit tests/Store/WorkerSeamBindingsTest.php tests/Store/WorkerTickReachabilityTest.php` → all green. This SHORT focused run is allowed. Do NOT run the full suite, do NOT run `composer verify` — long runs belong to GitLab CI.
3. `timeout -k 5 20 grep -c 'preg_' tests/Store/WorkerSeamBindingsTest.php` → 0.
4. `timeout -k 5 90 vendor/bin/pint --test tests/Store/WorkerSeamBindingsTest.php` → clean (apply pint to THIS FILE ONLY if it reports anything, then re-check).
5. `timeout -k 5 20 git status --short` → confirm you only added your one file.

## REPORT BACK
The test names you wrote, the phpunit and pint output, and anything in the class that surprised you or that you believe is wrong (say it — do not silently work around a defect you find).

I'll start by reading the existing files to understand the class under test and avoid duplicating existing tests.

Citations verified. Now writing the test file.

Fixing two mistakes I introduced (a nonexistent constant and an unqualified `stdClass`):

All 21 green. Now let me strengthen test 2 — proving the trap is real, not just directional, using the class's own public `$seamSources` override (touches nothing else):

That last "sanity" assertion I added is worthless (comparing a constant against `null` is always true) — removing it rather than leaving false confidence in the file:

Now the required checks — regex count, pint, and git status:

One more self-check found a tautology in test 6 (`assertSame(X, X)` proves nothing — same class of defect I just removed). Fixing it to assert something real:

All five verification steps pass. Final audit of every assertion for vacuousness:

One redundant precondition left in test 5 (`boundSeams() !== []` is strictly subsumed by the `assertContains` right after it). Removing:

Done. `tests/Store/WorkerSeamBindingsTest.php` — 8 tests, all eight names as specified.

**Verification output (real):**
```
php -l ................. No syntax errors detected
phpunit (mine + sibling) PHPUnit 12.5.35, PHP 8.3.33
                        .....................  21 / 21 (100%)   Time 00:00.475
                        OK (21 tests, 241 assertions)
grep -c 'preg_' ........ 0
pint --test ............ {"tool":"pint","result":"passed"}
git status --short ..... ?? tests/Store/WorkerSeamBindingsTest.php   (only my file)
```
21 = my 8 + the sibling's 13, so nothing in `WorkerTickReachabilityTest.php` broke. Nothing else touched; no `git add`/commit/push.

**Non-duplication:** the sibling proves the whole tick path through the real SDK. Mine never constructs an activity, a worker, or a `Temporal\` class — it asserts the adapter's own surface (`boundSeams`/`unboundSeams`/`resolver()->has()`/`resolve()`/`describe()`). Where the sibling asserts the same *outcome*, mine asserts the *wiring* and adds what it cannot see: the mirrored-direction target check, `has()` per seam, the partition property, and memoisation. Different 3-of-5 subset too.

**Things I found and did not work around:**

1. **`SEAM_SOURCES` keys the tstore seam off `StorePruneActivity::SERVICE_SEAM`, not `StoreSyncActivity::SERVICE_SEAM`.** The brief said sync. Both constants are the byte-identical string `'teleclient.tstore.service'`, so the map is correct either way — but a reviewer diffing against the brief will see a mismatch. Harmless; noting it so nobody "fixes" it into a sixth entry.

2. **`LaravelWorkerBindings.php:34` cites `TstoreCommand.php:57` for `SERVICE_KEY`; the constant is on line 58** (57 is its docblock). One-line citation drift in a class I don't own. My file cites 58.

3. **Two vacuous assertions I wrote and then removed, reported because the pattern is the real hazard here.** My first pass had `assertSame(SEAM_SOURCES, $reflectionOfAPrivatePropWithNoDefault->getDefaultValue() ?? null)` — a constant compared to `null`, always true — and `assertSame(seamNames(), seamNames())` to prove "works with no instance", also always true. Both deleted; the no-instance property is now carried by the *call itself* (no `$bindings`, no container in scope) asserted against the activities' seam set, and the "sanity" check deleted outright. A tautology in a file whose entire job is being a guard is worse than no test, because it reads as coverage.

4. **Test 2 goes one step past both requested directions.** Using the class's own public `$seamSources` override, I run the self-mapped map against a real host container and assert the target seam is *lost* — so the "harmless tidy-up" is demonstrated to break the nightly dump, not merely described. This needed no edit to `src/`.

5. **`describe()`'s honesty sentence contains the literal substring `a real message was sent`**, inside a negation. A blunt `assertStringNotContainsString('a message was sent', …)` is safe (the `real ` breaks the match) and I used that plus `a message is sent` / `messages are sent` / `a tick can run` / `a tick will run` / `the tick succeeds` — but any future refactor that rewords that sentence to drop "real" would turn a forbidden-phrase assertion into a false failure. That's a brittle coupling worth knowing about; the positive assertions (`does NOT prove a Temporal server dispatches the tick`, `does NOT prove a real message was sent`) are the load-bearing ones.

6. **`describe()`'s `NOT bound here (5 of 5)` line is emitted even when nothing is bound**, duplicating what the first line already says. Not a bug — harmless redundancy in operator output — but test 8 relies on the first line for its parse, so the count is read from there, not from the `NOT bound` line.
