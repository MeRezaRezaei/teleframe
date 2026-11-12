READ-ONLY verification task in the PHP repo /home/me/Documents/projects/teleframe (git branch main). HARD RULES: do NOT edit any file, do NOT run any git write command (no add/commit/checkout/reset/stash), do NOT commit. Wrap EVERY bash command in `timeout -k 5 <secs> <cmd>`. Never run the full `vendor/bin/phpunit` or `composer verify` — only short focused suites with a file path filter if you run tests at all. Prefer static reading.

Two areas to verify.

## Item 3: commits bf5db48c "fix(config): 17 dead or ignored config keys, and 355 tests the gate never ran" and ab1961bc "fix(config): the keys the audit called dead are now read, and the one it called read was ignored"

Run `timeout -k 5 30 git show --stat bf5db48c` and `git show --stat ab1961bc` and read both commit messages in full (`git show -s --format=%B <sha>`).

Answer precisely:
1. **Was the dead key `store.backup.enabled`?** The claim: `store.backup.enabled` IS read at `src/Laravel/StoreBackupServiceProvider.php:289` and `:608` but then absorbed by `||`, so `!(A||B) || !B` reduces to `!B` and `TELEFRAME_STORE_BACKUP_ENABLED=false` skipped nothing while the comment claimed it "gates the whole module". Verify by reading the CURRENT code in StoreBackupServiceProvider.php — find `masterEnabled()`, find the sites that require it, and give file:line for each. Quote the pre-fix expression from `git show bf5db48c^:src/Laravel/StoreBackupServiceProvider.php` (search for the `||` pattern) so the boolean-reduction claim is provable. Then quote the post-fix code. Is the fix REAL (production code changed) or COSMETIC?
2. **What were the 355 unregistered tests?** Confirm they were tests that EXISTED ON DISK but were never collected, because `composer verify` runs a bare `vendor/bin/phpunit` which collects only the registered <testsuite> directories in phpunit.xml.dist. Name the directories (commit message lists tests/App, tests/Auth, tests/Config, tests/DataCore, tests/Notify, tests/Support, tests/Concerns). Verify by reading the CURRENT phpunit.xml.dist <testsuites> block — quote it with line numbers, and count the entries. Do the counts roughly add up to ~355? (You can count test methods per directory with a bounded grep, e.g. `timeout -k 5 30 grep -rc 'public function test' tests/App` style, or count `function test` occurrences.)
3. **Is there now a registry at `tests/Config/ConfigKeyRegistry.php`?** Read it. What is its structure? How many keys does it declare (commit ab1961bc says 148 -> 149)? Quote the relevant declaration lines with file:line. Is it a *test-side* registry (a file under tests/) rather than production code? — state that clearly, it matters for REAL-vs-COSMETIC.
4. **Are ALL tests registered now?** Read `tests/Concerns/TestSuiteRegistrationTest.php` in full. Quote the assertion that every directory under tests/ appears in phpunit.xml.dist, with file:line. 
5. **Is the registration ENFORCED by a test that would FAIL if a test were dropped?** This is the crux. Distinguish two different things:
   (a) a test that fails if a *directory* is not registered in phpunit.xml.dist (directory-level enforcement), and
   (b) a test that fails if an individual *test file or test method* is dropped/deleted (file-level or method-level enforcement). 
   Report honestly which one(s) exist. For (b), check tests/Config/DeclaredKeyCoverageTest.php and tests/Config/DeadKeyRegressionTest.php — do they enumerate actual test files/methods, or just config keys? Be explicit about the coverage boundary.
6. Quote the `store.backup.enabled` / `TELEFRAME_STORE_BACKUP_ENABLED` config row and any corrected comment in src/Laravel/config/store-backup.php with file:line.
7. Which tests guard the W1 fix? The message says `BackupMasterSwitchInertTest` was RENAMED and INVERTED. Find its current name in the tree, read it, and quote the assertion that fails if the `||` returns. file:line.
8. Also confirm the 5 remaining DEAD keys claim: grep the registry for `bus.stream`, `bus.group`, `bus.reload_channel`, `bus.redis_client`, `tstore.bucket_prefix` and quote the recorded reason they stay dead. file:line.

## Item 4: commit 237198e9 "feat(notify): the MTProto user-scope sender, and a rate limit that is enforced"
Run `git show --stat 237198e9` and read the message in full.
Answer:
1. Is the rate limiter REAL (production code) or COSMETIC? Give file:line of the limiter class/file and the call sites that enforce it.
2. Is it WIRED — i.e. does an actual send path go through the rate limiter? Trace it: what is the entry point, and where is the limiter consulted relative to the send?
3. What rate-limiting algorithm/backoff is used (fixed window, token bucket, sleep, PSR cache, Redis)? Quote the core logic.
4. What config key(s) drive it, and is the key DECLARED in src/Laravel/config/notify.php (check!) — i.e. is it a real config row or an undeclared read? file:line.
5. Is there a sibling commit 4190089a "feat(notify): the MTProto user-scope sender is now reachable from a config value"? Briefly note what it changed and whether it affects whether the sender is reachable. file:line.
6. Which test file(s) guard the rate limiter? Name them and quote one assertion that would fail if the limiter were bypassed. Is the test environment-independent (does it let the ENVIRONMENT pick the branch, which is the anti-pattern the sibling commits ee21e334/97413884 fixed)? Check carefully and say so.

Return a compact report: for each item a block with DEFECT / REAL-or-COSMETIC / file:line (absolute paths) / guarded-by-test yes-no with test names, plus verbatim code quotes for the most important claims. Do not speculate — if something cannot be verified, say so explicitly.

I'll start by gathering the commit information for all four commits in parallel.

Now the notify commits and the key files:

Now reading the key files in parallel:

Confirmed the boolean reduction. Now the config row, registry, and guard tests:

Verification complete. No files were edited; no git write commands were run.

---

# ITEM 3 — `bf5db48c` + `ab1961bc`

## 3.1 Was the dead key `store.backup.enabled`? — **YES. The boolean-reduction claim is provable. The fix is REAL.**

**Pre-fix code** (from `git show bf5db48c^:src/Laravel/StoreBackupServiceProvider.php`), **site 1 — `backupWatchSource()`, lines 289–293**:

```php
            $enabled = (bool) ($config->get('teleframe.store.backup.enabled') ?? false)
                || (bool) ($config->get('teleframe.store.backup.schedule.enabled') ?? false);
            $scheduled = (bool) ($config->get('teleframe.store.backup.schedule.enabled') ?? false);

            if (! $enabled || ! $scheduled) {
                return [];
            }
```

`! $enabled || ! $scheduled` = `!(A||B) || !B` ≡ `!B`. The `A` term is algebraically absorbed. With the shipped `schedule.enabled=true`, the guard never fires. **Site 2 — `scheduleBackupWatchdogCheck()`, lines 608–610**:

```php
        $enabled = (bool) ($config->get('teleframe.store.backup.enabled') ?? false)
            || (bool) ($config->get('teleframe.store.backup.schedule.enabled') ?? false);
        if (! $enabled) {
            return;
        }
```

Site 2's guard is `!(A||B)` = `!A && !B` — not literally the same reduction as the commit's quoted `!B` formula, but the conclusion (A is dominated by B, and B ships `true`) holds identically: `master=false` skipped nothing there either. Stated for precision; the commit's quoted formula matches site 1 exactly.

**Post-fix code — `/home/me/Documents/projects/teleframe/src/Laravel/StoreBackupServiceProvider.php`:**

- **:291-294** — one reader, returns the key's own value:
```php
    private static function masterEnabled(ConfigRepository $config): bool
    {
        return (bool) ($config->get('teleframe.store.backup.enabled') ?? false);
    }
```
- **:312** (site 1, `backupWatchSource`): `if (! self::masterEnabled($config) || ! $scheduled) {`
- **:632** (site 2, `scheduleBackupWatchdogCheck`): `if (! self::masterEnabled($config)) {`

Grep for `masterEnabled` in the file returns exactly 4 hits: the docblock mention at **:278/:283**, the definition at **:291**, and the two call sites **:312** and **:632**. No third site.

**Verdict: REAL.** Production code changed; the `||` is gone; `false` can now independently return at both sites. Not cosmetic. Verified: `vendor/bin/phpunit tests/Config/BackupMasterSwitchTest.php` → **OK (7 tests, 19 assertions)**.

## 3.2 The 355 unregistered tests — **CONFIRMED, mechanism exactly as described. 355 itself not exactly reproducible (stated below).**

- `composer.json:84` — `"test": "phpunit"`; `:88-94` — `verify` = `guard, test, stan, smoke`. So `composer verify` runs a bare `vendor/bin/phpunit` with no `--testsuite`, which collects only registered `<testsuite>` directories.
- `git show bf5db48c^:phpunit.xml.dist` has **28** `<testsuite name=` entries and its `<directory>` list is `tests/{Core,Bot,Laravel,Schema,Ingest,Standalone,Credentials,Pg,Supervisor,Bus,Console,Daemon,Backfill,Backup,Handler,Message,Identity,Stage,BotMap,MiniApp,Realtime,Teleframe,Control,Store,Vault,Mirror,New,Passport}` — **none of App, Auth, Config, DataCore, Notify, Support, Concerns**.
- `/home/me/Documents/projects/teleframe/phpunit.xml.dist:6-122` — the `<testsuites>` block. 28 original entries at **:7-90**, then a comment block at **:91-100**, then the 7 added entries:

```
101:        <testsuite name="App">          102:  <directory>tests/App</directory>
104:        <testsuite name="Auth">         105:  <directory>tests/Auth</directory>
107:        <testsuite name="Config">       108:  <directory>tests/Config</directory>
110:        <testsuite name="DataCore">     111:  <directory>tests/DataCore</directory>
113:        <testsuite name="Notify">       114:  <directory>tests/Notify</directory>
116:        <testsuite name="Support">      117:  <directory>tests/Support</directory>
119:        <testsuite name="Concerns">     120:  <directory>tests/Concerns</directory>
```

**Current total: 35 `<testsuite>` entries** (28 + 7). All seven named directories confirmed absent before, present after.

**Do the counts add up to ~355?** Roughly, yes — but I cannot pin the exact 355 without running PHPUnit at `bf5db48c` (needs a checkout/worktree = a git write, forbidden here). What I measured:

| dir | test methods at `bf5db48c` | executed tests at HEAD (`--list-tests`) |
|---|---|---|
| App | 72 | 77 |
| Auth | 17 | 17 |
| Config | 10 | 52 |
| DataCore | 25 | 40 |
| Notify | 184 | 232 |
| Support | 0 (11 files, all test **doubles** — no `*Test.php`) | 0 |
| Concerns | 1 | 2 |
| **total** | **309 methods** (+21 `yield` sites for data providers) | **420** |

So 309 methods at `bf5db48c`, expanded to an executed count in the 330–360 range once `#[DataProvider]` rows are counted — consistent with 355 but not independently proven. Note `tests/Support` contributes **0** tests (it is `ArrayCache`, `ArrayRedis`, `SleepRecorder`, `FakeUserScope` etc.); it was registered as a directory, not a source of tests.

## 3.3 `tests/Config/ConfigKeyRegistry.php` — **EXISTS. It is a test-side registry.**

- Path: `/home/me/Documents/projects/teleframe/tests/Config/ConfigKeyRegistry.php` (498 lines). Namespace `MeRezaRezaei\Teleframe\Tests\Config` (**:5**). It is **a file under `tests/`, NOT production code** — nothing in `src/` reads it; it is a data table + helpers consumed by the audit tests.
- Structure — four classification classes plus a FILES map:
  - **:48-54** `public const FILES = ['teleframe.app' => 'app.php', 'teleframe.notify' => 'notify.php', 'teleframe.passport' => 'passport.php', 'teleframe.store.backup' => 'store-backup.php', 'teleframe' => 'teleframe.php'];`
  - **:56-62** `CLASS_READ` / `CLASS_READ_BUT_IGNORED` / `CLASS_DEAD` / `CLASS_READ_CONDITIONAL`
  - **:69** `public const READ = [ ... ]` (**:70-219**)
  - **:246-252** `public const DEAD = [...]`
  - **:274** `public const READ_BUT_IGNORED = [];`
  - **:295-301** `public const READ_CONDITIONAL = [...]`
  - **:312-319** `public const ROW_CONTAINERS = [...]`
  - helpers: `classification()` **:322**, `dishonest()` **:342**, `declaredKeys()` **:363**, `flatten()` **:388**
- **Key count: 149 was correct at `ab1961bc`** (pinned at that commit, `tests/Config/DeclaredKeyCoverageTest.php:134-138`: `assertCount(149, declaredKeys())`, `139 READ`, `5 DEAD`, `0 READ_BUT_IGNORED`, `5 READ_CONDITIONAL`). **Current HEAD is 151**, pinned at `/home/me/Documents/projects/teleframe/tests/Config/DeclaredKeyCoverageTest.php:142-146`:
```php
        self::assertCount(151, ConfigKeyRegistry::declaredKeys());
        self::assertCount(141, ConfigKeyRegistry::READ);
        self::assertCount(5, ConfigKeyRegistry::DEAD);
        self::assertCount(0, ConfigKeyRegistry::READ_BUT_IGNORED);
        self::assertCount(5, ConfigKeyRegistry::READ_CONDITIONAL);
```
The +2 came from `4190089a` (notify transport keys), documented in the docblock at **:130-137**. So `ab1961bc`'s 148→149 is **not** stale; it was superseded correctly and the mechanism caught the change.

## 3.4 Are ALL tests registered now? — **Yes at directory level.**

`/home/me/Documents/projects/teleframe/tests/Concerns/TestSuiteRegistrationTest.php:63-69`:
```php
        self::assertSame(
            [],
            $unregistered,
            "these test directories exist but no <testsuite> registers them, so `composer verify` "
            .'never runs them: '.implode(', ', $unregistered)
            .'. Add a <testsuite> entry to phpunit.xml.dist, or the tests in them are decoration.',
        );
```
driven by the loop at **:50-61** over `testDirectoriesOnDisk()` (**:107-120**, `glob($root.'/tests/*', GLOB_ONLYDIR)`) minus `$registered` (parsed at **:87-102** via `DOMDocument`, no regex). Plus a self-check at **:80**: `self::assertContains('tests/Concerns', $this->registeredDirectories($config));`. `tests/Concerns` is exempted from the comparison at **:54-56** so the file cannot fail to find itself — that exemption is deliberate and documented at **:31-34**.

**Guarded by test: yes** — `TestSuiteRegistrationTest` (2 tests). Run: **OK (2 tests, 7 assertions)**.

## 3.5 Is registration ENFORCED? — **(a) YES, (b) NO. Being explicit, because this is the crux.**

- **(a) Directory-level enforcement: EXISTS.** `TestSuiteRegistrationTest::every_test_directory_is_registered_in_the_phpunit_config` (**:39**) fails if any `tests/*` subdirectory is missing from `phpunit.xml.dist`. This is exactly the durable fix the commit claims.
- **(b) File-level / method-level enforcement: DOES NOT EXIST.** I searched `tests/Concerns/`, `tests/Config/`, `tests/Support/` for anything enumerating test files or methods: the only `glob`/`RecursiveDirectoryIterator` hits are `TestSuiteRegistrationTest.php:109` (directories only) and `BackupMasterSwitchTest.php:269` / `DeadKeyRegressionTest.php:277` (which walk **`src/`**, not `tests/`). `ConfigKeyRegistry::declaredKeys()` (**:363**) `require`s **config** files, not test files.
  - `tests/Config/DeclaredKeyCoverageTest.php` — enumerates **config keys**, not test files/methods. Its 5 tests: every declared key classified (**:26**), no classification without a key (**:52**), dishonest key declares itself in its own comment (**:75**), no double classification (**:108**), totals pinned (**:140**). It never touches a `*Test.php`.
  - `tests/Config/DeadKeyRegressionTest.php` — enumerates `ConfigKeyRegistry::DEAD` keys via `deadKeys()` (**:60-65**) and scans `src/` for readers. It never touches a test file.
  - **Coverage boundary:** a test file or a single test method deleted/renamed out of an already-registered directory is **not** detected by any test. The guarantee is exactly "every `tests/` **directory** is registered", nothing finer. The commit message does not overstate this — it says "EVERY directory under tests/ appears in phpunit.xml.dist".

## 3.6 The `store.backup.enabled` config row + corrected comment

`/home/me/Documents/projects/teleframe/src/Laravel/config/store-backup.php`:
- **:60** — the row: `'enabled' => (bool) env('TELEFRAME_STORE_BACKUP_ENABLED', true),`
- **:41-47** — the scope limit, corrected: *"it does not disable the dump, and it does not stop a successful run recording its heartbeat … What stops is the EXPECTATION and the CHECK: nothing looks for a missing dump and nothing polls. This switch governs the watchdog, not the module"*
- **:49-57** — the behaviour-change disclosure: *"this key used to be folded into `master || schedule.enabled` and then gated on `! enabled || ! schedule.enabled`, and that reduces to `! schedule.enabled` — the master term was absorbed, so setting this to false with the shipped schedule.enabled=true skipped NOTHING … A host that set it false was paying for a watchdog it had switched off."*
- **:69-74** — the *sibling* comment corrected: *"This comment used to say it was the only working switch 'because the master `enabled` above is absorbed by the readers' boolean algebra'. That absorption is gone."*

## 3.7 The W1 guard — renamed and inverted, **REAL and behavioural**

- Old file `tests/Config/BackupMasterSwitchInertTest.php` — **deleted** (ab1961bc stat: 128 deletions). Current tree: `/home/me/Documents/projects/teleframe/tests/Config/BackupMasterSwitchTest.php` (303 lines). The inversion is documented at **:14-22**: *"This file used to be BackupMasterSwitchInertTest, and it asserted the opposite … So the guard is inverted here rather than deleted."*
- **The assertion that fails if the `||` returns — truth table, `:137-143`** (row `master=false, schedule=true` from **:152**):
```php
        self::assertSame(
            [],
            $registrations,
            "master={$master} schedule={$schedule} armed the backup watchdog anyway."
            ."\nPre-fix, the 'master off + schedule on' row returned ['backup']: the key"
            ."\nwas read and then absorbed, which is the defect this class exists for.",
        );
```
- **Second site, `:177-183`:**
```php
        self::assertSame(
            [],
            $schedule,
            'with the master switch OFF, `teleframe:notify watch --check` must not be'
            ."\nscheduled. Before the fix it was: the switch was folded into"
            ."\n'master || schedule.enabled', so false could not turn it off.",
        );
```
- Plus a structural guard at **:77-83** (`assertCount(1, $readers)` — exactly one reader of the key) and a comment guard at **:232-239**. **All assertions are behavioural** (drive the real provider method against a real `Schedule`), by explicit design — **:39-48** records that a lexical "no `||`" rule was tried and rejected because it fired on valid De Morgan.

**Guarded by test: yes** — `BackupMasterSwitchTest` (7 tests, 19 assertions, green).

## 3.8 The 5 remaining DEAD keys

`/home/me/Documents/projects/teleframe/tests/Config/ConfigKeyRegistry.php:246-252`:
```php
    public const DEAD = [
        'teleframe.bus.group',
        'teleframe.bus.redis_client',
        'teleframe.bus.reload_channel',
        'teleframe.bus.stream',
        'teleframe.tstore.bucket_prefix',
    ];
```
The recorded reason, **same file :221-245**:
> *"THE FIVE THAT REMAIN ARE A DELIBERATE RULING, NOT AN OVERSIGHT. They name the core layer's Redis wire keys, and AGENTS.md declares those opaque state … A config key here is not a tuning knob, it is a way to make this package speak a DIFFERENT wire protocol to a DIFFERENT broker than every other teleframe process in the same host speaks … So 'just wire it' would be a compatibility break dressed as a feature … Wiring them is the one option that is not on the table without an explicit decision."*

**Guarded by test: yes** — `DeadKeyRegressionTest::test_a_dead_key_is_either_still_unread_or_no_longer_called_dead` (**:30**) fails if a DEAD key gains a reader while its comment still says DEAD. Note this test enforces the *comment/classification* pair, not the deadness itself.

---

# ITEM 4 — `237198e9` "feat(notify): the MTProto user-scope sender, and a rate limit that is enforced"

## 4.1 Is the rate limiter REAL or COSMETIC? — **REAL. Production code.**

- Limiter class: **`/home/me/Documents/projects/teleframe/src/Teleframe/Notify/RateLimitPolicy.php:85`** (`final class RateLimitPolicy`, 337 lines, `__invoke()` at **:145**).
- Companion value objects, all `src/Teleframe/Notify/`: `RateLimitOutcome.php` (93 lines), `SendReceipt.php` (67 lines).
- Call sites that enforce it:
  - **`/home/me/Documents/projects/teleframe/src/Teleframe/Notify/NotificationSender.php:97-104`** — the policy is constructed with the transport dialler as `$call`:
```php
        $this->policy = new RateLimitPolicy(
            fn (string $method, array $params): array => $this->dispatch($method, $params),
            null,
            $maxWaitSeconds,
            $maxAttempts,
            $sleep,
            logger: $this->logger,
        );
```
  - **`NotificationSender.php:206`** — `($this->policy)('sendDocument', $params);`
  - **`NotificationSender.php:214`** — `($this->policy)('sendMessage', $params);`
  - **`RateLimitPolicy.php:157`** — the actual dial: `$response = ($this->call)($method, $params);`
  - **`NotificationSender.php:116-125`** — `dispatch()` is the only thing the policy wraps: `return $this->transport->call($method, $params);`

## 4.2 Is it WIRED? — **Yes. It is not bypassable from the shipped send path.**

Trace, entry point outward-in:

1. `src/Laravel/Console/NotifyCommand` / queue worker → `MeRezaRezaei\Teleframe\Tests\…` no — `src/Teleframe/Notify/NotificationJob.php:28` (the queued unit).
2. **`/home/me/Documents/projects/teleframe/src/Teleframe/Notify/NotifyService.php:211`** — `public function handle(NotificationJob $job): void` (the service entry point; facade at `src/Laravel/Facades/Notify.php:54`).
3. **`NotifyService.php:247`** — `$receipt = $this->sender->sendWithReceipt($text, ['chat' => $chat, 'thread_id' => $def->threadId()], $attachment);`
4. **`NotificationSender.php:186`** — `sendWithReceipt()`.
5. **`NotificationSender.php:214`** (or `:206`) — `($this->policy)('sendMessage', $params)` — **limiter consulted immediately before the send**.
6. **`RateLimitPolicy.php:153-157`** — the retry loop; the transport dial is *inside* it.
7. `NotificationSender::dispatch()` → `transport->call()` (Bot API or `UserScopeTransport`).

Binding: `/home/me/Documents/projects/teleframe/src/Laravel/NotifyServiceProvider.php:298` — `sender: $app->make(NotificationSender::class)`. So the limiter is on the **only** `NotificationSender` the container hands out, and every `send()`/`sendWithReceipt()` in that class routes through `$this->policy`. There is no alternate send path around it. Rate-limit visibility: `NotificationSender.php:225` and `:235` (`SendReceipt` + `lastRateLimit()`), `NotifyService.php:258` (throw path) and `:273` (honour path, at `notice`).

## 4.3 Algorithm / backoff — **bounded sleep-and-retry with a hard in-line cap. NOT a token bucket, NOT a fixed window, no PSR cache, no Redis.**

Core logic, `RateLimitPolicy.php:145-231` — the decisive branches:

```php
145:    public function __invoke(string $method, array $params = []): array
153:        while ($attempts < max(1, $this->maxAttempts)) {
157:                $response = ($this->call)($method, $params);
...
181:                $demanded = self::demandedWait($e);
182:                if ($demanded === null) {
186:                    $demanded = max(0, min($this->unknownWaitSeconds, $this->maxWaitSeconds));
187:                    $knownWait = false;
188:                }
190:                if ($demanded > $this->maxWaitSeconds) {
199:                    throw new NotifyException(sprintf(
200:                        '%s rate limited: Telegram asked for %ds, over the %ds in-line cap — the wait is NOT honoured in-line, defer to the queue/operator (attempts %d, honoured %ds)',
...
209:                $waits[] = $demanded;
210:                ($this->sleep)($demanded);
```

Design, in the docblock **:35-53**. Three demanded-second shapes parsed: typed `FloodWaitException->seconds` (**:275-277**), wire `SLOWMODE_WAIT_x`/`FLOOD_WAIT_x`/`FLOOD_PREMIUM_WAIT_x` (**:294-316**, zero-regex: uppercase `str_starts_with` + `strspn` digit-strict tail + one `sscanf('%d%c')` conversion), Bot API 429 `retry after N` (**:324-336**). Defaults: `maxWaitSeconds=120`, `maxAttempts=3`, `unknownWaitSeconds=30` (**:119-123**). Sleeper is an injected `callable(int):void` defaulting to real `sleep()` (**:127-133**), which is why the tests need no wall clock.

## 4.4 Config keys — **NONE. There is no config key for the rate limiter, so there is nothing to be "undeclared".**

- `RateLimitPolicy` has **no config dependency at all** — its constructor takes scalars/callables (**`:116-134`**).
- `NotificationSender` passes them straight through (**`:83-84`**: `int $maxWaitSeconds = 120, int $maxAttempts = 3`), and `NotifyServiceProvider.php:298` autowires it — so **120 / 3 / 30 are hardcoded constructor defaults in a Laravel install**, not config values.
- `grep -rn 'maxWaitSeconds\|maxAttempts\|max_wait\|max_attempts\|unknownWait' src/` returns **no** config read for the notify limiter (only unrelated `Store\ResilientCall` and `EncryptedConnection` matches).
- `/home/me/Documents/projects/teleframe/src/Laravel/config/notify.php` — I checked the whole file. Rows present include `transport` (**:69**), `user_scope.dialog_limit` (**:75**), `inline_budget` (**:80**), `queue` (**:199**), `budgets.enforce` (**:132**). The `send_rate` / `per_chat_rate` strings that appear (**:39, :86, :114, :126, :293-295**) are inside `/* … */` **comment prose** describing the capability table — per this repo's own standard, a comment is not a read. There is **no** `rate_limit.*` / `max_wait` / `max_attempts` row.
- **So: the limiter is real and enforced, but its three numbers are not operator-tunable.** That is a design gap, not a dead-config defect — and it is a gap the audit registry does not flag (there is no key to classify). I cannot verify whether this was a deliberate choice; the commit message does not mention config for the limiter either way.

## 4.5 Sibling `4190089a` — **yes, and it is a genuine reachability fix for the *sender*, not the limiter**

`/home/me/Documents/projects/teleframe/src/Laravel/NotifyServiceProvider.php:458-499` — the transport switch. Line **:492**:
```php
            $driver = strtolower(trim((string) ($config->get('teleframe.notify.transport') ?? 'bot')));
```
unknown value throws at **:499**. Shipped default stays `'bot'` (`src/Laravel/config/notify.php:69`), so behaviour is unchanged for existing hosts.

What it added: `DialogPeerResolver` (321 lines), `LazyUserScope` (178), `MtProtoDocumentUploader` (191) — production implementors for the three seams that were null-by-default in `237198e9`, plus 3 test files. **Effect on the rate limiter: none.** The limiter is transport-agnostic — it wraps `NotificationSender`'s dialler, and both `BotApiTransport` and `UserScopeTransport` go through it identically. What `4190089a` changed is *which* transport the config selects.

## 4.6 Tests guarding the rate limiter — **19 tests, and YES, they are environment-independent**

- **`/home/me/Documents/projects/teleframe/tests/Notify/RateLimitPolicyTest.php`** — 12 tests / 58 assertions. **Green** (verified).
- **`/home/me/Documents/projects/teleframe/tests/Notify/RateLimitedSendTest.php`** — 7 tests / 32 assertions. **Green** (verified).

**The assertion that fails if the limiter were bypassed** — `RateLimitedSendTest.php:74-79` (end-to-end, through the real `NotificationSender` + `UserScopeTransport`):
```php
        self::assertSame([45], $this->slept, 'exactly the seconds Telegram demanded');
        self::assertSame(['messages.sendMessage', 'messages.sendMessage'], $scope->methods(), 'the retry really re-dialed MTProto');
        self::assertTrue($receipt->rateLimited());
        self::assertSame(45, $receipt->waitedSeconds());
```
and the policy-level twin, `RateLimitPolicyTest.php:50-51`:
```php
        self::assertSame([30], $this->slept, 'exactly the demanded seconds, not a rounded or invented number');
        self::assertSame(2, $this->dials, 'the retry really re-dialed the transport');
```

**Environment-independence: confirmed clean — this is NOT the `ee21e334`/`97413884` anti-pattern.**
- `grep -rn 'getenv\|putenv\|\$_ENV\|\$_SERVER\[' tests/Notify/*.php` → **zero hits** across all Notify tests.
- Both classes `extends PHPUnit\Framework\TestCase` (not `Orchestra\Testbench`), so **no container, no config resolution, no `env()` indirection**.
- Every wait goes through an injected sleeper closure recording into `$this->slept` (`RateLimitedSendTest.php:47`, `RateLimitPolicyTest` likewise) — the class docblock at `RateLimitedSendTest.php:37-42` states the intent: *"a rate-limit test that slept for real would be a test about the machine's patience, not about the policy."*
- Errors are constructed in-test (`new FloodWaitException(30, 'FLOOD_WAIT_30', 420)` at `RateLimitPolicyTest.php:208`), not produced by a missing extension. The literal string shapes are the only environmental bet, and that is a **parser-tolerance** bet (permissive prefix + digit-strict tail, degrading to a bounded fallback wait) rather than a branch-selection bet — the code documents it as unproven against live Telegram at `RateLimitPolicy.php:71-83` and in the commit message's "Honest limits".

---

## Cross-item summary

| Claim | Verdict | Evidence |
|---|---|---|
| `store.backup.enabled` was read-then-absorbed | **TRUE**, provable | pre-fix `:289-290`, `:608-609` vs `StoreBackupServiceProvider.php:291/312/632` |
| W1 fix is production, not cosmetic | **REAL** | `StoreBackupServiceProvider.php:291-294, 312, 632` |
| 7 dirs / 355 tests unregistered | **dirs TRUE**; 28→35 testsuite entries; 355 not exactly reproducible (309 methods at that sha; 420 executed at HEAD) | `phpunit.xml.dist:6-122`; `composer.json:84-94` |
| `tests/Config/ConfigKeyRegistry.php` exists | **YES, test-side only** — nothing in `src/` reads it | `tests/Config/ConfigKeyRegistry.php:45` (ns), `:48-54`, `:246-252` |
| Registry key count 148→149 | **accurate at `ab1961bc`**; now **151** | `DeclaredKeyCoverageTest.php:142-146` |
| Enforcement: directory-level | **EXISTS** | `TestSuiteRegistrationTest.php:63-69` |
| Enforcement: file/method-level | **DOES NOT EXIST** | only `glob('tests/*', ONLYDIR)` at `:109`; `DeclaredKeyCoverageTest`/`DeadKeyRegressionTest` walk `src/` and config only |
| Rate limiter real & wired | **REAL, un-bypassable from the send path** | `RateLimitPolicy.php:85,145,157`; `NotificationSender.php:97,206,214`; `NotifyService.php:247` |
| Limiter config key | **NONE EXISTS** — 120/3/30 are constructor defaults | `NotificationSender.php:83-84`; `NotifyServiceProvider.php:298`; `config/notify.php` has no rate row |
| `4190089a` affects limiter reachability | **No** — it fixes the *sender*'s transport selection | `NotifyServiceProvider.php:492,499`; `config/notify.php:69` |
| Rate-limiter tests env-independent | **YES** — no `getenv`/`putenv`/`$_ENV`, plain `TestCase`, injected sleeper | `RateLimitPolicyTest.php` + `RateLimitedSendTest.php`; 12+7 tests green |

**Could not verify:** the exact `355` figure at `bf5db48c` (requires running PHPUnit at that commit → a checkout/worktree, which is a git write and out of bounds here). My static reconstruction puts it at 309 test methods + 21 data-provider `yield` sites, consistent in magnitude with 355 executed tests but not independently proven.
