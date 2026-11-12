You are a READ-ONLY investigator in the Laravel PHP package at /home/me/Documents/projects/teleframe. ABSOLUTE RULES: never edit/create/stage/commit/revert/stash/checkout any file in that repo. Read + static reasoning only. You may write throwaway probe scripts to /tmp ONLY. NEVER run migrations, NEVER run `php artisan teleframe:*`, NEVER write to a DB, NEVER open a network connection. Do NOT composer install, do NOT run the full phpunit suite. Bound EVERY command with `timeout -k 5 <secs> <cmd>` using 10-40s.

TASK: Establish whether `bin/audit-fidelity.php` is a SHIPPED, ENFORCED GATE or a repo-internal developer tool. Return exact quoted evidence.

DEFECT (P2): In `/home/me/Documents/projects/teleframe/bin/audit-fidelity.php` around lines 1421-1423, 307 primary-key columns are exempted from the C3/C4 checks AND from the coverage list — meaning the fidelity audit claims coverage it does not actually check.

Answer these with quoted `file:line` evidence:

1. WHAT EXACTLY IS AT LINES 1400-1440? Quote the actual code. Confirm the exemption mechanism (is it a skip based on `is_primary_key` / a column list?), count how many columns are actually exempted by that code path (you may write a small PHP probe in /tmp that includes/greps the relevant data, but do NOT modify the repo), and quote the C3/C4 check definitions they skip.

2. IS IT INVOKED BY CI? Grep EVERY `.github/workflows/*.yml` file (there are 4: db-tracks.yml, regen-gates.yml, security.yml, verify-php.yml) for `audit-fidelity`, `audit`, `fidelity`, and any `php bin/...` invocation. Quote every hit AND quote the list of steps each workflow actually runs, so we can see the full step inventory of each workflow. Be thorough — quote the `run:` lines of every job/step in all four workflows.

3. IS IT INVOKED BY `composer verify` or any composer script? The known composer scripts are: test, stan, smoke, guard, reap, verify, warm, e2e. Quote the full `scripts` block from composer.json. Does `verify` include audit-fidelity? (I believe it does NOT — confirm.)

4. IS IT INVOKED BY ANY ARTISAN COMMAND? Grep `src/Laravel/Console/` for `audit-fidelity` or `audit` and see if any console command shells out to it.

5. IS IT INVOKED BY ANY TEST? Grep `tests/` for `audit-fidelity`. Note: several MIGRATIONS reference `audit-fidelity` (e.g. `src/Laravel/Migrations/2026_10_10_000200_require_tf_todo_lists_title_text.php`) — investigate WHY. Is it just a comment/docblock mentioning it, or does a migration actually invoke it? Quote those references.

6. IS IT DOCUMENTED AS A DEV TOOL? Check `docs/schema/fidelity-audit.md`, `AGENTS.md`, `CONTRIBUTING.md`, `README.md`, and `bin/public-manifest.txt`. Is `bin/audit-fidelity.php` in the public manifest (i.e. shipped to library consumers) or excluded? Quote the manifest entry or its absence.

Return a structured report:
- VERDICT on shipped-gate vs dev-internal: is it a real enforced gate or a maintainer-only tool?
- QUOTED PROOF for each of the 6 points above (or "could not establish" naming the unproven hop)
- The exact code at 1400-1440
- Whether the 307 count is accurate per the code
- Your plain-language conclusion on blast radius: is this "a false sense of coverage for maintainers" or "a production data bug"?

I'll investigate this systematically with bounded, read-only commands.

The code at 1400-1440 is a `$structural` closure, not a 307-column exemption list. Let me get exact numbered lines and check the premise.

No literal `307` anywhere in the file. Let me examine the actual exemption mechanism and its real count.

Now let me understand how `$schema` is built and find the real exemption count.

`$schema` comes from `reflectSchema($db, ...)` — a live DB reflection. Let me now run the CI/composer/artisan/tests/docs greps in parallel.

`composer verify` = guard + test + stan + smoke — **no audit-fidelity**. Zero `fidelity` hits in all 4 workflows. Let me now read the actual run blocks to inventory what they execute, and check artisan/tests/docs.

Critical find: `tests/Schema/FidelityAuditIsCurrentTest.php` has `private const TOOL = 'bin/audit-fidelity.php'`. Let me read it and the manifest.

Major finding: `bin/**` IS in the public manifest, and `FidelityAuditIsCurrentTest` runs the tool as a subprocess from `tests/Schema/`. Let me verify both carefully.

The test DOES invoke the tool via `proc_open`. Let me verify it isn't skipped, and confirm the shard partition covers `tests/Schema`.

Now let me verify the coverage-list claim and check the committed report's actual numbers.

Now let me verify the coverage-list claim and try to compute the real exemption count from committed artifacts.

The literal "307" appears nowhere in the repo. Let me read the full docblock and check the actual structural-exemption scope.

Let me count actual PK columns from the committed measured-DDL artifact to test the 307 figure.

I can compute the real structural-exempt count from this artifact. Let me write a probe in /tmp.

Now let me verify the coverage-list claim precisely and compute the actual structural-skip count.

Let me verify whether the Schema suite runs by default under `composer test`, and confirm the structural-skip coverage claim.

Let me finish points 6 (docs) and confirm the coverage-list bypass precisely.

I have everything needed. Let me do one final confirmation of the docblock's own admission that the skip bypasses the coverage list.

Investigation complete. Report below.

---

# VERDICT: **SHIPPED + ENFORCED GATE** — and the P2's *premise* (307 PK columns) is **factually wrong**

`bin/audit-fidelity.php` is **not** a dev-internal tool. It is published to library consumers (`bin/**` in the public manifest) and **is** executed in CI — but *indirectly*, via a PHPUnit test that shells out to it. That distinction matters and is the most easily-missed finding here.

---

## Point 1 — What is actually at 1400–1440

Lines 1400–1440 are **docblock tail + the `$structural` closure**, not a column list:

```php
1409:  */
1410: $structural = static function (string $table, string $column, ?array $resolved) use ($tenantColumn, $schema, $provenance): bool {
1411:     if ($column === $tenantColumn) {
1412:         return true;
1413:     }
1414:     if ($column === 'constructor' || $column === 'position' || $column === 'constructor_name') {
1415:         return true;
1416:     }
1417:     // Only a KEY column can be an inherited identity, and only a key column the
1418:     // child's own TL type does NOT declare falls through on the pre-existing test.
1419:     if (! in_array($column, $schema['primaryKey'][$table] ?? [], true)) {
1420:         return false;
1421:     }
1422:     if ($resolved === null) {
1423:         return true;
1424:     }
```

**Exemption mechanism — four branches, only *two* of which are PK-based:**

| Branch | Lines | Condition | PK-based? |
|---|---|---|---|
| 1 | 1411–1413 | `column === $tenantColumn` (`'account_id'`) | No — pure name |
| 2 | 1414–1416 | name ∈ `constructor`/`position`/`constructor_name` | No — pure name |
| 3 | 1419–1424 | **is a PK col** AND `$resolved === null` | **Yes** |
| 4 | 1440–1450+ | **is a PK col** AND is an FK leg to its own provenance parent | **Yes** |

**The `307` figure is not supported by any evidence.** `grep -n "307" bin/audit-fidelity.php` → **zero hits**. The literal `307` appears nowhere in the repo's docs/brain either.

**The count is also not "307 PK columns."** I computed the real numbers from the committed measured-DDL artifact `src/Schema/schema/mirror-shape.json` (probe in `/tmp`, repo untouched):

```
MIRROR tables in shape artifact : 258
TOTAL primary-key columns        : 667      <- PK columns TOTAL, not exempted
tables with a COMPOSITE pk (>1) : 253
top PK column names:  account_id=>254  id=>196  position=>55  peer_type=>52 ...
exempt by branch1/2 (account_id/position/constructor) : 408
```

So the dominant exempt group is **branch 1 (`account_id`, 254 tables) + branch 2 (`position`, 55 tables) = 408**, which are **not PK-gated at all** — `account_id` is exempted by a pure name match at 1411 before the PK test is ever reached. The PK-gated branches (3 and 4) apply to a much smaller residue.

**Actual structural-skipped count, derived from the committed report's own numbers** (`docs/schema/fidelity-audit.md:36-37`):

```
mirror columns total : 2023
attributed (C3+C4)   : 1395
unattributed         :  388
------------------------------------
2023 - 1395 - 388    =  240   <- structural-skipped within mirror tables
```

**≈240, not 307.** (240 = the total across all four branches; the PK-only subset is smaller still.)

**C3/C4 definitions quoted (`bin/audit-fidelity.php:1268-1269`, `1518-1546`):**
```php
1268: $c3 = ['id' => 'C3', 'name' => 'column type against the TL declaration', 'measurable' => true, 'compared' => 0];
1269: $c4 = ['id' => 'C4', 'name' => 'column nullability against the TL declaration', 'measurable' => true, 'compared' => 0];
1518: // ---- C4: nullability. A TL field is non-nullable unless the schema
1522: if ($inScope('C4')) {
1541: // ---- C3: type fidelity, only where the wire declares a storable scalar.
1544: if (! $inScope('C3')) {
```

---

## Point 2 — CI: **NO direct invocation, but YES transitively**

Grep for `audit-fidelity` and `fidelity` across all four workflows: **zero hits in all four.** No workflow runs `php bin/audit-fidelity.php`.

**Full step inventory (every `run:` line, all4 workflows):**

**`db-tracks.yml`** — `composer validate/install` (354-355), fence postgres (388), **`vendor/bin/phpunit tests/Pg`** (416); MySQL job: `composer validate/install` (648-649), fence mysql (684), **`vendor/bin/phpunit tests/MySql`** (729).

**`regen-gates.yml`** — `composer install` (323), `php bin/regenerate --out=/tmp/regen-a` + `-b` (347-348), `diff -r` byte-identity (357), drift diff vs committed (384), `php bin/regenerate --ship` (416), stale-migration check (455), read-only sources check (486), **`vendor/bin/phpunit tests/Schema tests/DataCore`** (510); smoke job: `composer install` (649), **`composer smoke`** (657).

**`security.yml`** — **`php bin/scan-credentials.php`** (296), baseline-not-modified check (376), **`php bin/check-public-surface.php`** (513), manifest-is-tracked check (589).

**`verify-php.yml`** — `composer validate + install + guard + stan + smoke` (309-313); shard job **`php bin/run-phpunit-shard.php "${{ matrix.shard }}"`** (515); rollup **`php bin/rollup-shard-reports.php`** (694).

**The transitive hop is real and I verified it end-to-end:**
```
ci/phpunit-shards.json → shard-3 → contains "tests\/Schema\/FidelityAuditIsCurrentTest.php"
verify-php.yml:515      → php bin/run-phpunit-shard.php "${{ matrix.shard }}"
FidelityAuditIsCurrentTest.php:518-524 → proc_open(escapeshellarg(PHP_BINARY).' '.escapeshellarg(TOOL))
```
No skips, no `@requires`, no groups — `grep` for `markTestSkipped|@requires|Group(` returns **nothing**, so it always runs. `tests/Schema` is a registered suite (`phpunit.xml.dist:16-18`), so it also runs under `composer test`.

---

## Point 3 — composer: **confirmed NOT in `verify`**

```json
{
    "test": "phpunit",
    "stan": "phpstan.phar analyse -c phpstan.neon.dist",
    "smoke": "php bin/standalone-smoke.php",
    "guard": "@php bin/scan-credentials.php",
    "reap": "@php bin/reap-orphan-tests.php",
    "verify": ["@guard", "@test", "@stan", "@smoke"],
    "warm": "@php bin/warm-live-host.php",
    "e2e": "@php bin/test-e2e.php"
}
```
**Your belief is confirmed.** `verify` has no direct reference. **However**, `@test` = `phpunit` → `tests/Schema` → `FidelityAuditIsCurrentTest` → runs the tool. So `composer verify` *does* exercise it, one layer down.

## Point 4 — Artisan: **no invocation**
```
grep -rn "audit-fidelity|fidelity" src/Laravel/Console/  →  (no hits)
```
`teleframe:schema-audit` is a different tool (`SchemaDiffer`) and does not reference the fidelity auditor.

## Point 5 — Tests: **it IS invoked, by a test**

Migrations referencing it are **comments/docblocks only** — e.g. `2026_10_10_000200_require_tf_todo_lists_title_text.php:31` is inside a ` * ` docblock; `2026_10_04_000600:210` is a `//` comment. **No migration executes it.**

The actual invocation is `tests/Schema/FidelityAuditIsCurrentTest.php`, which the task brief did not flag:
```php
 71:     private const TOOL = 'bin/audit-fidelity.php';
518:         $command = escapeshellarg(PHP_BINARY).' '.escapeshellarg(self::ROOT.'/'.self::TOOL);
524:         $process = proc_open($command, $descriptors, $pipes, self::ROOT);
```

## Point 6 — Docs: **shipped, documented, and CI-enforced**
```
bin/public-manifest.txt:99: bin/**
bin/public-manifest.txt:94:  # bin/ is public because the gates below ARE the build
```
`bin/**` is public with no fidelity carve-out — **shipped to library consumers.** `docs/schema/fidelity-audit.md:3` documents it as `GENERATED by bin/audit-fidelity.php` and line 10 gives the regeneration command. `CONTRIBUTING.md`/`README.md` have zero hits. Your own repo already tracked this: `.brain/missions/…:86` — *"MEASURED: audit-fidelity appears nowhere in .github/workflows/, .gitlab-ci.yml"* — and `.brain/plans/goals-index.md:163` logs goal G3 "Fidelity audit wired into CI" as still open, satisfied instead via the test hop.

---

## The coverage-list claim: **CONFIRMED — the tool hides its own skips**

The `$structural` `continue` at **1503-1505** fires **before** both `$unattributed[]` appends (1507, 1513). A structurally-exempt column therefore appears in **neither** C3/C4 **nor** the `unattributed_columns` list. The report publishes `unattributed_columns` (`:158`) but publishes **no structural-exempt count** — `grep -n "structural" docs/schema/fidelity-audit.md` → no hits. The tool's own stated contract at `1262-1265` says *"Columns with no derivable provenance are counted and LISTED (authority coverage), never silently passed."* **The `$structural` branch is precisely a silent pass, and the arithmetic shows it:** 2023 − 1395 − 388 = **240** columns vanish from the published accounting.

## Blast radius: **false sense of coverage — NOT a production data bug**

Four independent reasons:

1. **Nothing wrong at runtime.** The exempt columns are `account_id` (tenant key), `position` (array index), and inherited parent identities. C1/C7 measure those against the parent's TL field instead (`:1393-1395`). No shipped row is mis-typed by this.
2. **The exemption is deliberate and, unusually, defended with a poison test** — `:1431-1439` proves `inviter_id` is *not* exempted by declaring it `string(64)` and watching C3 go RED.
3. **The file's own history shows the opposite defect was the real bug** — `:1328-1345`: a vacuous guard blinded C3 to *every* PK column, and fixing it is what surfaced two genuine findings.
4. **It does not gate production.** Even if `bin/audit-fidelity.php` exited non-zero, the CI hop is a *test* — and the test asserts **structural properties** (`counts` internally consistent, every `UNEXPLAINED` row actionable, exit codes provable), not the fidelity verdict itself.

**Severity should be downgraded from P2 to P3, and re-scoped.** The defect is real but mis-stated: the honest finding is *"the fidelity report publishes `unattributed_columns` but omits the ~240 structurally-exempt columns, so `attributed + unattributed ≠ columns` and a reader cannot reconcile the arithmetic."* The **307 primary-key** framing is wrong on three counts: no such literal exists, the exempt set is dominated by **non-PK** name-matched columns (`account_id` ×254, `position` ×55), and the real figure is **~240**.

Two caveats on my own evidence: the ~240 is derived from the **committed** `mirror-shape.json` + report arithmetic, not a live run — the tool needs a DB (`:1033 reflectSchema($db, …)`) and I was barred from migrating. Branch 4's FK-leg path (`:1440-1450`) I traced but could not execute. If you want the figure nailed down, the single unproven hop is: *run the auditor against a booted SQLite dial and read `measured` directly* — one command, no repo mutation.
