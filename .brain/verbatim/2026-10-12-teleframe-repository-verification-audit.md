READ-ONLY verification lane. Repo: /home/me/Documents/projects/teleframe (branch main, HEAD 13898639).

HARD RULES: You are READ-ONLY. NEVER edit/create/stage/commit/revert/stash/checkout any file. NEVER run `php artisan teleframe:*`. NEVER run any migration. NEVER connect to or write to any database. NEVER run the test suite (no vendor/bin/phpunit). NEVER trigger CI. Only read. Bound EVERY command with `timeout -k 5 <secs> <cmd>`; exit 124 is a named failure — report it, do not retry blindly.

GOAL: verify or refute seven claims. For EACH return: CONFIRMED / REFUTED / PARTLY / UNVERIFIED, with exact file:line and the verbatim quote that settles it.

CI LANE:
1. In bin/rollup-shard-reports.php: how is `$expected` computed? Quote the code that assigns it (claimed around :68-70 and used at :232). Is it derived from a per-shard expectation FILE (find it — look for ci/phpunit-shards.json or similar) or from a running total? Does ADDING A NEW TEST change the expected number, i.e. must a new test also be registered somewhere? This is decisive for sequencing: quote the answer.
2. Confirm or refute: `timeout -k 5 20 grep -rn "fail-on-skipped" .github/ bin/` returns zero hits, and that bin/rollup-shard-reports.php increments `$totals['tests']` unconditionally per `<testcase>` element (quote those ~5 lines). Also state whether `$totals['skipped']` is used in ANY exit/verdict condition (search the file for every use of 'skipped').
3. In tests/Bus/LaravelRedisAdapterTest.php: confirm there are LIVE-redis tests gated on env vars `TELECLIENT_REDIS_TEST_HOST` / `_PORT` / `_PASSWORD`, that they markTestSkipped when the host is unset, and that NO workflow in .github/workflows/ sets TELECLIENT_REDIS_TEST_HOST or declares a redis service container. Quote the gate and report the search result.
4. In .github/workflows/verify-php.yml: confirm the composer cache key at the two sites and whether it uses `hashFiles('composer.lock')`. Confirm `composer.lock` is NOT tracked by git (`git ls-files composer.lock`) and IS in .gitignore.

ELOQUENT LANE:
5. Find the two copies of the tenant-FK precedence helper (one in src/Teleframe/Mirror/ or src/Teleframe/Models/, one in src/Schema/Mirror/ — search for the buggy `??` / `===` construct). Quote both, with line numbers, showing the missing parentheses and the exact line number in each. Then count how many classes `use` the buggy trait: `timeout -k 5 30 grep -rln "TraitName" src/ | wc -l`.

INDEX LANE:
6. Confirm or refute that `MessageSearchQuery` has ZERO executable references in src/ (run `timeout -k 5 30 grep -rn "MessageSearchQuery" src/ | grep -v "^\S*: *\*" | grep -v "@see\|@link\|docblock"` and report the honest result, listing any real call sites).
7. In src/Laravel/Http/Controllers/Dashboard/TgController.php: quote the `previews()` method and the `keyBy('id')` call (claimed :231-237) and the caller that indexes by top_message alone (claimed :188-197). Confirm whether peer_type/peer_id are carried through `topIds`.

BONUS: does `composer.json`'s `verify` script actually include the phpunit/test step? Quote the script block. (This decides whether locally-run verification covers tests even though CI's verify-php job omits @test.)

RETURN: a compact numbered list, one block per claim: VERDICT, file:line, verbatim quote, one sentence of consequence. No recommendations — verification only.

I'll verify these claims systematically with read-only commands.

All claims verified read-only. No files modified; no migrations, artisan, DB, or test runs.

---

## CI LANE

### 1. How `$expected` is computed — **PARTLY** (right file, wrong line numbers; and the "expectation file" question has a different answer than the claim assumes)

`$expected` is **not** read from any expectation file. It is computed at **runtime** by shelling out to PHPUnit's own collector:

**`bin/rollup-shard-reports.php:191-194`**
```php
$ownedElsewhere = ownedElsewherePaths($root);
$collectable = collectableTests($root, $ownedElsewhere);
$expected = $collectable['total'] - $collectable['ownedElsewhere'];
$reports = readReports($root);
```

`collectableTests()` at **:94-98**:
```php
function collectableTests(string $root, array $ownedElsewhere): array
{
    $descriptors = [1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
    $process = proc_open(
        [PHP_BINARY, '-d', 'memory_limit=1G', $root.'/vendor/bin/phpunit', '--no-coverage', '--list-tests'],
```

**`ci/phpunit-shards.json`** is read, but only for `owned_elsewhere[].paths` (the MySQL/Pg areas other jobs own) — **`:163-189`**, specifically `:174`. It contains no counts and no expected numbers (`grep -n "expected\|count\|total" ci/phpunit-shards.json` returns only prose in `_comment`).

**The decisive answer on sequencing:** `$expected` is a **running total derived from the live suite**, not a stored number, so *adding a new test does automatically change `$expected`* (it is counted by `--list-tests`). **But** the new test must still be **registered in a shard** or the rollup fails — and that is enforced by a *separate* set-equality gate, not by this number.

**`bin/verify-shard-partition.php:22-27`**
```
 *   1. Run `phpunit --list-tests` with NO path arguments. That is the whole
 *      suite as the committed phpunit.xml.dist defines it — the exact set the
 *      un-sharded `composer verify` would have run.
 *   2. Run `phpunit --list-tests <paths...>` once per shard, over the shard's
 *      own paths from ci/phpunit-shards.json.
 *   3. Assert the union of the shard sets EQUALS the whole set, and that the
 *      shards are pairwise DISJOINT.
```

`ci/phpunit-shards.json:165` already covers `tests/Ingest/Queries` as a directory, so new tests *inside* that directory need no shard edit; a new directory or file does.

**Consequence:** the claimed `:68-70`/`:232` are the wrong sites — `:193` assigns, `:231` consumes — and the gate is not "register the count", it is "the path must be covered by a shard or `verify-shard-partition.php` reports DROPPED and the rollup reports a shortfall".

---

### 2. `fail-on-skipped` absent; `tests` incremented unconditionally; `skipped` never in a verdict — **CONFIRMED**

`timeout -k 5 20 grep -rn "fail-on-skipped" .github/ bin/` → **exit 1, zero hits.** No `--fail-on-skipped` flag anywhere.

**`bin/rollup-shard-reports.php:68-78`** — unconditional per `<testcase>`, counted as *elements*, not a report attribute:
```php
        foreach ($document->getElementsByTagName('testcase') as $case) {
            $totals['tests']++;

            // A JUnit <testcase> carries at most one of these, and its presence
            // is the failure. Counting the ELEMENTS rather than trusting an
            // attribute is deliberate: a report that reports its own totals can
            // be wrong in exactly the way this job exists to catch.
            $totals['failures'] += $case->getElementsByTagName('failure')->length;
            $totals['errors'] += $case->getElementsByTagName('error')->length;
            $totals['skipped'] += $case->getElementsByTagName('skipped')->length;
        }
```

Every occurrence of `skipped` in the file (5 sites, exhaustive `grep -n "skipped"`):

| line | text | verdict-bearing? |
|---|---|---|
| 49 | `@return array{tests: int, failures: int, errors: int, skipped: int, ...}` | no — docblock |
| 53 | `$totals = ['tests' => 0, 'failures' => 0, 'errors' => 0, 'skipped' => 0];` | no — init |
| 77 | the accumulator above | no |
| **202** | `fwrite(STDOUT, sprintf("  failures %d · errors %d · skipped %d\n\n", ...))` | **no — print only** |
| 251 | `...never smoothed over, never skipped to make\n` | no — English in a message string |

The four `exit()` sites are `:45`, `:107`, `:119`, `:216`, `:222`, `:242`, `:258`; `:242` is gated on `$reports['tests'] !== $expected` alone, and `:248` is a `NOTE` (no exit) on failures/errors.

**Consequence:** a skipped test counts as a *run* test, so skipped coverage is invisible to every gate in this file — a shard can skip its entire payload and still certify "the shards together ran every test".

---

### 3. Live-redis tests env-gated; nothing in CI sets the host or declares a redis service — **CONFIRMED**

The gate is a single helper, **`:117-149`**:

```php
    private static function liveManager(string $driver, string $prefix = ''): RedisManager
    {
        $explicit = getenv('TELECLIENT_REDIS_TEST_HOST') !== false;
        $host = getenv('TELECLIENT_REDIS_TEST_HOST') ?: '127.0.0.1';
        $port = (int) (getenv('TELECLIENT_REDIS_TEST_PORT') ?: 6379);

        $connection = ['host' => $host, 'port' => $port];

        if (($password = getenv('TELECLIENT_REDIS_TEST_PASSWORD')) !== false && $password !== '') {
```
and the skip/fail branch, **`:142-149`**:
```php
        try {
            $pong = $manager->connection('default')->command('ping', []);
        } catch (Throwable $e) {
            if ($explicit) {
                self::fail("redis at {$host}:{$port} explicitly configured but not usable: {$e->getMessage()}");
            }
            self::markTestSkipped("no usable redis at {$host}:{$port}: {$e->getMessage()}");
        }
```

Three call sites, all `#[DataProvider('driverProvider')]`, 2 drivers each → up to 6 skipped tests: **`:38`**, **`:82`**, **`:99`**.

Searches (all exit 1, zero hits):
- `grep -rn "TELECLIENT_REDIS_TEST" .github/` → 0
- `grep -rn -i "redis" .github/workflows/` → **0 hits in the entire workflows directory**
- `grep -rn "services:" .github/workflows/` → only `fidelity-audit.yml:148` (`mysql:8.4`), `db-tracks.yml:165` (`postgres:17`), `db-tracks.yml:514` (`mysql:8.4`)
- `grep -n -i "redis" .gitlab-ci.yml` → 0

**Consequence:** all three redis adapter tests skip on every CI run, so `LaravelRedisAdapter` has zero executed coverage on both CI systems — the file is a skip counter, not a test.

---

### 4. Cache key uses `hashFiles('composer.lock')`; `composer.lock` untracked and gitignored — **CONFIRMED** (three sites, not two)

The key appears at **`:298`**, **`:512`**, and **`:692`** — all identical:

**`.github/workflows/verify-php.yml:294-300`**
```yaml
      - name: Composer cache (project-namespaced, lockfile-keyed, NOT ref-keyed)
        uses: actions/cache@v4
        with:
          path: ~/.composer/cache
          key: teleframe-composer-${{ runner.os }}-${{ hashFiles('composer.lock') }}
          restore-keys: |
            teleframe-composer-${{ runner.os }}-
```

The workflow itself states the consequence, **`:282-287`**:
```yaml
      # This repository is a LIBRARY and .gitignore excludes composer.lock, so
      # `hashFiles('composer.lock')` resolves to the EMPTY STRING today — the direct
      # equivalent of the `files:` list resolving to nothing and GitLab falling back
      # to the static `prefix`. One shared, project-namespaced directory for every
      # branch is the intended outcome, and the hash is kept so the key starts
      # tracking the real lockfile the moment the project commits one.
```

`git ls-files composer.lock` → **empty (untracked)**. `.gitignore:5` → `composer.lock`; `git check-ignore -v composer.lock` → `.gitignore:5:composer.lock	composer.lock`; `.gitignore` itself is tracked (`git ls-files .gitignore` → `.gitignore`).

**Consequence:** all three cache keys collapse to the single static string `teleframe-composer-Linux-` on every commit, so the cache never invalidates on a dependency change — it is warm by design and permanently stale-capable.

---

## ELOQUENT LANE

### 5. Two copies of `tenantLegName()`; the Mirror copy drops the parentheses — **CONFIRMED**

The trait is `PinsDeclaredForeignKeyLegs`, duplicated in two namespaces:

- `src/Schema/Eloquent/PinsDeclaredForeignKeyLegs.php:5` → `namespace MeRezaRezaei\Teleframe\Schema\Eloquent;`
- `src/Teleframe/Mirror/Models/PinsDeclaredForeignKeyLegs.php:5` → `namespace MeRezaRezaei\Teleframe\Mirror\Models;`

**The correct copy — `src/Schema/Eloquent/PinsDeclaredForeignKeyLegs.php:373-384`:**
```php
    private static function tenantLegName(string $table): ?string
    {
        foreach (self::declaredKeyLegs($table, self::TENANT_PARENT_TABLE, self::TENANT_LEG) as $declared) {
            foreach ($declared['columns'] as $index => $childColumn) {
                if (($declared['foreign_columns'][$index] ?? null) === self::TENANT_KEY) {
                    return $childColumn;
                }
            }
        }

        return null;
    }
```

**The buggy copy — `src/Teleframe/Mirror/Models/PinsDeclaredForeignKeyLegs.php:409-420`**, missing the parentheses on **line 413**:
```php
    private static function tenantLegName(string $table): ?string
    {
        foreach (self::declaredKeyLegs($table, self::TENANT_PARENT_TABLE, self::TENANT_LEG) as $declared) {
            foreach ($declared['columns'] as $index => $childColumn) {
                if ($declared['foreign_columns'][$index] ?? null === self::TENANT_KEY) {
                    return $childColumn;
                }
            }
        }

        return null;
    }
```

`??` binds tighter than `===` in PHP 8, so line 413 parses as `$declared['foreign_columns'][$index] ?? (null === self::TENANT_KEY)` — i.e. `... ?? false`. Demonstrated with `php -r` (no files touched):

```
$ php -r '$d=["foreign_columns"=>["account_id"]]; var_dump($d["foreign_columns"][0] ?? null === "TENANT_KEY");'
string(10) "account_id"
$ php -r '$d=["foreign_columns"=>["account_id"]]; var_dump(($d["foreign_columns"][0] ?? null) === "TENANT_KEY");'
bool(false)
```

With `TENANT_KEY = 'user_id'` (`:110`), **any non-empty `foreign_columns` value returns as the tenant leg** — the predicate never compares.

**Blast radius** — `grep -rln "PinsDeclaredForeignKeyLegs" src/ | wc -l` = **196**. Of those, 194 files contain an actual `use` statement:

| count | location | resolves to |
|---|---|---|
| **192** | `src/Teleframe/Mirror/Models/*` (same-namespace, no import) | **the buggy copy** |
| 2 | `src/Schema/Eloquent/TfMirrorModel.php:33`, `TlAnchorModel.php:39` | the correct copy |

The 192 win over the inherited correct one because they extend `TfMirrorModel` (`TfMessage.php:27`, `TfUser.php:56`) — a class-level trait beats an inherited method, as the trait's own `:81` says: *"the class beats an inherited one, so `Mirror\Models\PinsDeclaredForeignKeyLegs`…"*. `tenantLegName()` is live in both: called at `:392-393` (Mirror) / `:356-357` (Schema).

**Consequence:** the tenant-FK leg is misidentified on all 192 mirror models, which is the entire mirror layer — the copy under `src/Schema/Eloquent/` is the correct reference and shows exactly what the fix is.

---

## INDEX LANE

### 6. `MessageSearchQuery` has zero executable references in `src/` — **CONFIRMED**

The claimed search returns exactly **one** line, the class declaration itself:

```
src/Teleframe/Ingest/Queries/MessageSearchQuery.php:88:final class MessageSearchQuery
```

All other 11 hits in `src/` are docblock prose: `src/Laravel/Migrations/2026_09_29_000300_create_tf_message_search_table.php:12` and `:49`, `src/Teleframe/Ingest/MessageSearchIndexer.php:62,78,84,150,224,261,361`, `src/Teleframe/Mirror/Models/TfMessageSearch.php:20,39` — every one begins with ` * ` or ` *     ` (verified line by line). No `new`, no `::class`, no FQCN import, no DI string binding in `src/`.

It is not fully dead, though: **4 test files instantiate it** (`tests/Ingest/Queries/MessageSearchQueryTest.php`, `MessageSearchPlanTest.php`, `MessageSearchTokenBudgetTest.php`, `MessageSearchNfcNormalisationTest.php` — the last is currently untracked, per `git status`). Its only production consumer is `MessageSearchIndexer` (the writer).

**Consequence:** the search reader is reachable from tests and from nothing in `src/` — there is no production read path, so its behaviour is exercised exclusively by tests that instantiate the class directly.

---

### 7. `previews()` keys by message id; the caller passes only `top_message` — **CONFIRMED**

**`src/Laravel/Http/Controllers/Dashboard/TgController.php:225-244`**
```php
    private function previews(int $accountId, array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        // keyBy, not map: the dialog's `top_message` is the lookup key, so a
        // positional list would silently pair every preview with the wrong
        // chat — a list that still renders, which is worse than none.
        return TfMessage::forAccount($accountId)
            ->whereIn('id', $ids)
            ->get()
            ->keyBy('id')
            ->map(static fn (object $row): array => [
                'message' => (string) $row->message,
                'out' => (bool) $row->out,
                'date' => (int) $row->date,
            ])
            ->all();
    }
```

`keyBy('id')` is at **`:237`** (claimed `:231-237` — the range is right, the key line is the last of it).

**The caller — `:189-198`**:
```php
        $topIds = $dialogs->pluck('top_message')->filter(static fn (mixed $id): bool => is_int($id) && $id > 0)->values();
        $previews = $this->previews($accountId, $topIds->all());
        $titles = $this->titles($accountId, $dialogs);

        $chats = [];
        foreach ($dialogs as $dialog) {
            $peerType = (int) $dialog->peer_type;
            $peerId = (int) $dialog->peer_id;
            $key = $peerType.':'.$peerId;
            $preview = $previews[(int) $dialog->top_message] ?? null;
```

`peer_type`/`peer_id` are **not** carried through `topIds` — `$topIds` is a flat `list<int>` of message ids, and the lookup at `:198` is by `(int) $dialog->top_message` alone. The peer pair is used only for `titles[$key]` at `:191`/`:205`.

**Consequence:** previews are paired to chats positionally-by-message-id only, so a message id reachable under a different peer context cannot be distinguished at this seam — the peer dimension exists in the query but not in the map key.

---

## BONUS

### `composer.json` `verify` **does** include the test step — **CONFIRMED**

**`composer.json:85-96`**
```json
    "scripts": {
        "test": "phpunit",
        "stan": "phpstan.phar analyse -c phpstan.neon.dist",
        "smoke": "php bin/standalone-smoke.php",
        "guard": "@php bin/scan-credentials.php",
        "reap": "@php bin/reap-orphan-tests.php",
        "verify": [
            "@guard",
            "@test",
            "@stan",
            "@smoke"
        ],
        "warm": "@php bin/warm-live-host.php",
        "e2e": "@php bin/test-e2e.php"
    },
```

`@test` is at **`:93`**, so a locally-run `composer verify` **does** execute the suite.

The asymmetry is deliberate and documented on the CI side — **`.github/workflows/verify-php.yml:88-95`**:
```yaml
  # NOTE WHAT IS NOT HERE, and why — this is the source's own comment, carried
  # verbatim in substance because dropping it would make the job look broken:
  # "The phpunit half of `composer verify` now lives in `verify-shards`, one job
  # per shard, all running at once. It is removed here rather than left in
  # because leaving it would mean this job still runs the WHOLE suite serially —
  # which is the thing that could not finish. What stays is everything that is
  # not the suite: the credential guard, phpstan, and the standalone smoke."
```

and the `verify` job's actual body, **`:318-324`**, enumerates the parts rather than calling the script:
```bash
          run_verify() {
            composer validate --strict --no-check-publish &&
            composer install --no-interaction --prefer-dist &&
            composer guard &&
            composer stan &&
            composer smoke
          }
```

**Consequence:** local `composer verify` covers tests; CI's `verify` job deliberately does not (tests live in `verify-shards` + `verify-shard-rollup`), so a locally-green verify and a green `verify` job cover disjoint sets of gates.
