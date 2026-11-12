PRE-EMPTIVE-RISK lane, teleframe repo at /home/me/Documents/projects/teleframe. READ-ONLY: do not edit, do not commit. Every command bounded with `timeout -k 5 <secs>`.

A previous plan was written and is being handed to a fresh agent session. Your job is to find what would make it FAIL, so the new plan can name the traps instead of an agent discovering them.

Context: a plan will tell a fresh agent to prove the schema-fidelity invariant on MySQL by running `php bin/audit-fidelity.php --engine=mysql --no-write`, then close the auditor's recorded blind spots, then wire it into CI.

1. Read `bin/audit-fidelity.php` and find every place it could SILENTLY PASS or SILENTLY SKIP rather than fail. Specifically report, with file:line:
   - any check that returns success when the thing it checks is absent
   - any `--engine` branch that falls back to sqlite when mysql is unavailable, or vice versa
   - any try/catch that swallows an exception
   - any check that compares a value to itself, or that diffs a file against a copy of itself
   - any exit path that reaches 0 without having executed every check
   Quote the code for each.

2. Report how the script decides a check is applicable. If a check is skipped because a table or column is absent, does it record that or pass silently? Quote the mechanism.

3. Find whether the auditor's own output is gated by a test anywhere: `timeout -k 5 30 grep -rn "audit-fidelity\|FidelityAudit" tests/ | head -20`. Report whether any test can catch the auditor being wrong.

4. Report the last recorded incident where the audit produced a FALSE reading. `timeout -k 5 60 grep -rniE "audit.*(false|wrong|defect|blind|vacuous)|false measurement|vacuity" .brain/decisions.md .brain/decisions/*.md docs/decisions.md 2>/dev/null | head -20` plus 15 lines of context for the strongest hit. This is the single most important thing you can find — quote it fully.

5. Report what `.brain/verbatim/2026-10-04-notes.md` says about hand-fixing versus sweeping, if anything: `timeout -k 5 60 grep -rn "hand-fix\|hand fix\|sweep was INCOMPLETE\|incomplete" .brain/decisions.md .brain/verbatim/2026-10-04-notes.md 2>/dev/null | head -10` plus 10 lines context.

6. Report the tree's exact cleanliness and HEAD, because a plan that runs a generator or auditor against a dirty tree is a trap: `timeout -k 5 30 git status --short; echo "---"; timeout -k 5 20 git log --oneline -3`.

Return ONLY those six answers, with file:line and verbatim code. No preamble, no summary paragraph.

I'll start by locating the auditor and the referenced files.

Tree is clean. Now the greps and the script.

D-024 is the incident. Let me pull it fully plus the script.

Now the script itself — reading all 2402 lines.

CI wiring already exists — checking it, since the plan's third step assumes it doesn't.

## 1. Silent pass / silent skip sites in `bin/audit-fidelity.php`

**(a) A check that returns success when the thing it checks is absent — the width check compares two nulls to each other.** `bin/audit-fidelity.php:1183-1186`:
```php
if ($childWidth === null || $parentWidth === null) {
    if ($childWidth === $parentWidth) {
        continue;
    }
```
If **both** legs are unmeasurable, `null === null` is true → `continue`, no finding. The tool's own message at `:1193` says "an unmeasurable leg is not a matching leg" — the code does the opposite. This is reached on MySQL whenever both legs are non-integer (text/blob/json FK legs), and it also means `family` is never compared on that path: `$familySame` is computed at `:1177` and then discarded.

**(b) The same shape, but bigger — the C3 width comparison silently passes an unmeasurable column.** `bin/audit-fidelity.php:1553`:
```php
$widthOk = $expect['width'] === null || $ours['width'] === null || $ours['width'] === $expect['width'];
```
`$ours['width']` is `null` for every integer column on SQLite — `canonicalType()` only sets a width on MySQL, `bin/audit-fidelity.php:287-295`:
```php
if (isset($intWidths[$head])) {
    $family = 'int';
    if ($engine === 'mysql') {
        $width = $intWidths[$head];
    } elseif ($head === 'tinyint') {
```
So on SQLite a TL `long` (expect `['family'=>'int','width'=>64]`, `:694`) against our `int` column is `familyOk=true, widthOk=true` → `continue` at `:1559`, silently. **The D-024-class truncation defect is structurally invisible on the default engine**, and the run exits 0.

**(c) `--engine` branch with no fallback — but a different silent-degradation.** `parseOptions` validates the value, `bin/audit-fidelity.php:221-224`, and `bootDialect()` has no mysql→sqlite fallback: `:374-405` either takes sqlite or builds a mysql capsule. If MySQL is unreachable the bare `new PDO(...)` at `:382-387` throws out of a script with **no try/catch anywhere in the file** (verified: zero `try`/`catch`/`finally` in2402 lines). That is a fatal, exit 255 — loud, not silent, but it is *not* a clean 0 either, so a plan that treats any non-zero as "auditor is broken" will mis-triage it. The real silent-degradation is (b) and the next item.

**(d) A check skipped for absent input, where the skip is published but the coverage loss is not.** `bin/audit-fidelity.php:1178-1180`:
```php
if (! $widthKnowable) {
    continue;
}
```
with `$widthKnowable = $options['engine'] === 'mysql' || $options['inject'] !== [];` at `:1155`. C1 publishes `measurable: false` (`:1157`) and the report prints `NOT MEASURABLE ON THIS ENGINE` (`:2173`) — but that is the *whole* C1 verdict set being empty with no per-row record. `--engine=sqlite` produces zero C1 rows and exits 0.

**(e) `--scope` is never validated, and an out-of-scope run is indistinguishable from a clean one.** `bin/audit-fidelity.php:167-175` accepts any string into `$scope`; `:1138-1140`:
```php
$inScope = static function (string $check) use ($options): bool {
    return $options['scope'] === [] || in_array($check, $options['scope'], true);
};
```
`--scope=c1` (lowercase) or `--scope=C1,C8` runs **nothing** the second one silently drops `C8`, exits 0, and prints the same seven-row check table (`:2168-2175`) with no "in scope" indicator.

**(f) Exit path that reaches 0 without having executed every check.** `bin/audit-fidelity.php:2402`:
```php
exit($counts['UNEXPLAINED'] > 0 ? EXIT_DIVERGENCE : EXIT_CLEAN);
```
- **COPYING-GAP never affects the exit code at all**, despite the header at `:64-65` calling it "A DEFECT AND IT IS THE DELIVERABLE". A run with500 COPYING-GAPs exits 0.
- **There is no non-vacuity guard on the foreign-key count.** The only such guard is for primary keys, `:1046-1053`:
```php
$keysRead = count(array_filter($schema['primaryKey'], static fn (array $k): bool => $k !== []));
if ($keysRead === 0) {
    fwrite(STDERR, "the audit read ZERO primary keys on the {$options['engine']} engine.\n" ...);
    exit(EXIT_USAGE);
}
```
`$schema['foreignKeys']` is counted into `measured.foreign_keys` (`:2084`) and **never asserted non-zero**. C1, C2, C5 and C6 all iterate `foreach ($schema['foreignKeys'] as $fk)` (`:1158`, `:1225`, `:1784`, `:1858`) — an empty FK set makes all four vacuous, exit 0, and only C7 (which iterates `$mirrorTables`) still runs.

**(g) Structural-column skip also suppresses the coverage counter.** `bin/audit-fidelity.php:1422-1424`:
```php
if ($resolved === null) {
    return true;
}
```
combined with the order at `:1502-1510`:
```php
$resolved = $resolveColumnParam($table, $column);
if ($structural($table, $column, $resolved)) {
    continue;
}
if ($resolved === null) {
    $unattributed[] = $table.'.'.$column;

    continue;
}
```
A key column with no derivable TL field returns `true` from `$structural` and is therefore skipped **before** it can be counted in `$unattributed`. It is judged by nothing and reported as uncovered by nothing. `:1414` does the same unconditionally for `constructor`, `position`, `constructor_name`.

**(h) C6's 1:1 test silently passes when the child's key was not read.** `bin/audit-fidelity.php:1888-1889`:
```php
$childKeyWire = $splitKey($schema['primaryKey'][$child] ?? [])['wire'];
$oneToOne = $childKeyWire !== [] && $childKeyWire === $fk['columns'];
```
`$childKeyWire === []` → `$oneToOne` false → both findings at `:1898` and `:1909` are unreachable, no row recorded.

**(i) C6 defers to C5, which may be out of scope.** `bin/audit-fidelity.php:1865-1867`:
```php
if (! in_array($parent, $ancestorsOf($child), true)) {
    continue; // C5 owns it; a cardinality verdict on an unauthorised edge is noise
}
```
With `--scope=C6` the deferred edges are covered by **nothing**.

**(j) `showType()` hides the width it could not read.** `bin/audit-fidelity.php:335-337`:
```php
if ($t['width'] === null) {
    return $t['display'];
}
```

**(k) `REFERENTIAL_CONSTRAINTS` rows that do not match are dropped, then defaults are filled in.** `bin/audit-fidelity.php:520-524`:
```php
$key = $r['t'].'/'.$r['cn'];
if (isset($legs[$key])) {
    $legs[$key]['onDelete'] = (string) $r['d'];
    $legs[$onUpdate'] = ...
```
and `:597`: `$g += ['onDelete' => 'NO ACTION', 'onUpdate' => 'NO ACTION'];` — a constraint whose rules could not be read is recorded as `NO ACTION`. No check verdicts `onDelete`/`onUpdate` anywhere, so this is currently latent, not active infidelity.

**(l) Decomposer failure degrades to "no declared shape", silently.** `bin/audit-fidelity.php:1490`:
```php
return MirrorFieldDecomposer::fromShape($shape, $field) ?? [];
```

**(m) A tautological branch.** `bin/audit-fidelity.php:258`:
```php
} elseif (str_contains($lower, ' signed') || true) {
```
`|| true` makes the `signed` check unconditional. Intentional (absence of `unsigned` *is* signed on MySQL) but it means a type word naming neither is asserted signed rather than unmeasurable.

**(n) `--no-write` performs no staleness check at all.** The write/check block is `:2384-2400`:
```php
if ($options['write'] || $options['check']) {
```
`--no-write` sets `$write = false` (`:182`) and never sets `check`, so the entire block is skipped. **The invocation in the plan — `--engine=mysql --no-write` — prints a report and checks nothing about the committed `docs/schema/fidelity-audit.md`.** Only `--check` compares (`:2389-2394`).

## 2. How applicability is decided — and what a skip records

There is **no applicability mechanism**. Skips are bare `continue` statements with no counter and no record:

- `:1159-1161` (C1) and `:1785-1787`, `:1859-1861` (C5/C6): `if (! str_starts_with($fk['child'], 'tf_') || in_array($fk['parent'], $tenantTables, true)) { continue; }` — skipped silently. `$c1['pairs']`/`$c5['edges']`/`$c6['edges']` are incremented only *after* the filter (`:1162`, `:1788`, `:1862`), so they count examined edges, not skipped ones.
- `:1266-1271` is the intended design and the exception:
```php
// A column is compared only when the walk can name the TL field it came from.
// Columns with no derivable provenance are counted and LISTED (authority
// coverage), never silently passed: a column nobody can attribute to a wire
// field is a column nobody has checked against Telegram.
```
…but `:1502-1510` (item1g) breaks it for key columns.
- The one absence that *is* recorded is `$keysRead === 0` (`:1046-1053`), which hard-exits 2.
- Authority-silence in C5 *is* recorded and split, `:1828-1847`, `:2050-2065`, published as `unexplained_audit_blind` vs `unexplained_authorities_read` (`:2130-2131`) — this is the D-024 repair and it is the only absent-vs-absent distinction the tool makes.

So: **a check skipped because a table or column is absent passes silently in every case except the primary-key map.**

## 3. Is the auditor's output gated by a test? Yes, and it is unusually strong

`tests/Schema/FidelityAuditIsCurrentTest.php` (1015 lines) runs the tool as a subprocess and asserts properties, not the tool's own tally (`:43-47`). Assertions found:

| line | assertion |
|---|---|
| `:129` | runs; counts internally consistent; every finding carries exactly one of 4 verdicts |
| `:167` | every UNEXPLAINED row names the minimal move |
| `:223` | the primary key is actually read on this engine (the `$keysRead` non-vacuity gate) |
| `:278` | **no UNEXPLAINED row recommends a destructive action** — the D-024 regression gate |
| `:323` | blind/read residual published and reconciles |
| `:482` | C3 `compared` and C4 `compared` **> 0** — non-vacuity, poison-proven |
| `:594` | a clean scope exits 0 and the same scope with an injected divergence exits 1 — both exit codes proven |
| `:636` | committed report == fresh run, field by field, plus digest, plus a per-row rendered-markdown check |

`tests/MySql/TfTodoListsTitleTextIsNotNullOnMysqlTest.php`, `tests/Schema/Mirror/TfDialogFiltersIdWidenTest.php`, `tests/Schema/Mirror/TfTodoListsTitleTextRequiredTest.php` and `tests/Schema/Mirror/ResolvedColumnsMatchShippedDdlTest.php` reference the auditor as the source of findings C3/C4.

**Gaps the gate cannot catch, which is what matters for the plan:**
- **No MySQL in the sharded suite.** `tests/Schema/FidelityAuditIsCurrentTest.php:801-805`: *"This shard has no MySQL service and no `pdo_mysql` — measured: `.github/workflows/verify-php.yml` … contains zero `services:` blocks, zero `pdo_mysql`, and no occurrence of the string `mysql` at all."* Confirmed: `grep -cE "mysql|pdo_mysql|services:" .github/workflows/verify-php.yml` → `0`.
- When the engine is unreachable the drift test **returns early**, `:667-671`:
```php
if ($fresh === null) {
    $this->driftIsOwnedByAGate($engine);

    return;
}
```
- **Nothing anywhere guards the foreign-key count** — the item-1f hole survives the gate, because the gate pins findings and C3/C4 counts, not `foreign_keys`.
- **Nothing guards `C1['pairs']`, `C2['pairs']`, `C5['edges']`, `C6['edges']` > 0.** Poisoning those to iterate nothing yields zero findings and exit 0 and would be indistinguishable from a clean tree.
- Nothing guards the exit-0-on-COPYING-GAP behaviour (item 1f first bullet), because COPYING-GAP is0 on this tree (`:488`).

## 4. Last recorded FALSE reading — `.brain/decisions.md:193-242`, **D-024**

This is the most important item. Verbatim, `:193-216` and `:229-232`:

> ## D-024 — The fidelity audit's OWN authority handling was defective; its output must not be acted on until fixed
>
> **Date:** 2026-10-05 · **Lane:** `FIDELITY` (tool landed at 76 KB, lane itself failed on a prompt rejection) · **L0 verified before acting**
>
> ### The finding that mattered
> `bin/audit-fidelity.php` produced **2 COPYING-GAP, 0 STORAGE-TRANSLATION, 0 DELIBERATE, 255 UNEXPLAINED**, and its two largest buckets recommended destructive action. **Both buckets are wrong, and acting on either would have moved the mirror AWAY from Telegram** — the precise inversion the copy-don't-design directive exists to prevent.
>
> ### Defect 1 (C5, the 255): the audit looked for descent in the wrong place
> It asked whether the CHILD table is a top-level key in `src/Schema/schema/mirror-catalog.json`, concluded "the catalog declares no path", and proposed **dropping the constraint**. But the catalog declares descent inside the **parent's `base` column spec** as an `FK→Type` marker. Measured:
>
> ```
> $ python3 -c "…d['tf_bot_apps']['base']…"
>   ['photo', 'FK→Photo']
> ```
>
> And the TL — the specification of record — plainly nests it:
>
> ```
> botApp#95fcd1d6 … photo:Photo document:flags.0?Document = BotApp;
> ```
>
> So `tf_bot_apps_photo → tf_bot_apps` is a **faithful copy** of Telegram, and the audit proposed deleting it. Note `document:flags.0?Document` is **conditional** and carries no `FK→` marker, so that one descent genuinely is undeclared in the catalog — a real but minor catalog gap, and a different finding from the one reported.
>
> **This is the same failure shape as `tf_messages_service`**, which the copy directive was written to prevent: a key-shape/column-name heuristic overruling the catalog. Here the audit ran the heuristic *instead of* the catalog, and this time 255 constraints were in scope rather than one.
>
> ### Defect 2 (C7, the key recommendations): tenant and FK-derived columns were stripped twice
> The audit reported `ours: the executed primary key, tenant column aside, is []` and recommended `make the primary key [id] in that order`. Measured:
>
> ```php
> Schema::create('tf_stars_transactions_description', function (Blueprint $table) {
>     self::factKey($table, 'id');
>     $table->text('description');
>     $table->primary(['account_id', 'id']);      // <-- already the key
> });
> ```
>
> The table's key is **already** `(account_id, id)`. The tool strips `account_id` as the tenant column, then strips `id` as an FK-derived column, and finds nothing — concluding "no key". Its recommendation would make the primary key `[id]` **alone**, which is wrong twice over: it is not unique across tenants, and it discards the tenant scoping the whole mirror is built on.
>
> ### The rule this establishes
> **An audit's own authority handling is subject to audit, and an audit that recommends destructive action must have its recommendations verified against the engine before any of them is executed.** A tool that says "255 unexplained, drop these constraints" is a hypothesis about 255 constraints, not a verdict — and this session has now twice found that a plausible-looking mechanical verdict was inverted (`tf_messages_service`, and now the 255).

The rule's three concrete clauses are at `:234-237`, and `:239-242` records what is **not** in doubt — including, critically:

> It also reports **1115 columns with no derivable TL provenance**, which is a coverage statement about the audit rather than a verdict, and must not be read as 1115 defects.

**Two later false readings sit inside the tool's own source comments** and postdate D-024. `bin/audit-fidelity.php:1347-1391` records a **third defect underneath**: the `$structural()` repair that fixed the second defect was itself wrong — it judged the child's `id` against the child's *own* union's `id` field, proposing `ALTER TABLE … MODIFY id BIGINT NOT NULL` on two tables, which MySQL **rejects with 3780** and which, if accepted, would have truncated Telegram's opaque transaction id:

> IT WAS NOT CLOSE, AND IT WAS NOT COSMETIC. MEASURED on the shipped dial on real MySQL 8.4.11 … a rule that separates nineteen identical cases from two, on the strength of a name, is not reading provenance; it is reading a coincidence and calling it evidence.

And `:1314-1326` records the **first** defect: a `static function` closure without `use`, so `$tenantColumn` and `$schema` were undefined — *"Neither raised — PHP emits a warning and carries on — so the effect was not a crash but a SILENTLY DISABLED RULE."* The lesson stated at `:1340-1342`: **"a rule that has never run cannot have been reviewed, and fixing the defect that was hiding it did not reveal a clean rule — it revealed a second defect underneath."** The repair was poison-tested (`tests/Schema/FidelityAuditIsCurrentTest.php:459-481`).

**Residual unfixed instance of the D-024 shape:** `declaredDescent()` now returns `declared => true` from the resolver's own ancestry **first**, `bin/audit-fidelity.php:1664-1675`, and the TL below "can only add to it" — i.e. it is never consulted to *contradict*. Any FK where the resolver happened to parent the child under the same table auto-passes C5 with no cross-check.

## 5. Hand-fixing vs sweeping — `.brain/verbatim/2026-10-04-notes.md:13984`

One hit, in the "THE RULES THAT DECIDE WHETHER THIS FAMILY CAN LAND" block of an FK-family agent dispatch:

> 5. **D-010:** a hand-fixed instance proves the sweep was INCOMPLETE — if you fix one relation by hand, measure the rest.

and rule 4 of the same list, which bears directly on the MySQL step:

> 4. **MySQL acceptance is MANDATORY**, not optional. SQLite cannot express 1452, 3780 (FK column signedness), 6125 (parent key not unique), 1059 (name > 64 chars), 1170 (TEXT in a PRIMARY KEY).

The same dispatch's verification block carries the non-vacuity discipline the plan will need:

> **PROVE THE GATE BITES**: move your migration file aside, re-run your gates, confirm they go RED naming the absent constraints, then move it back. A gate that passes without its migration guards nothing.

and rule 6:

> 6. **D-013:** commit messages are not evidence. Every number you report carries its command.

The MySQL database name is also mandatory and lane-isolated: *"nine sibling lanes run MySQL concurrently and `dropAndCreateMysqlDatabase()` drops whatever name it is given."* The auditor has the same hazard built in — `bin/audit-fidelity.php:388-389` does `DROP DATABASE IF EXISTS` + `CREATE DATABASE` on `TELEFRAME_MYSQL_DATABASE` (default `teleframe_fidelity`), **so a concurrent `--engine=mysql` run in the same database name destroys the other's schema.**

## 6. Tree cleanliness and HEAD

`git status --short` → **empty output: the tree is completely clean.** No dirty or untracked files. Safe to run the auditor or a generator against it.

```
7578e0b8 docs(plan): obligations 4 and 5, planned against measured state rather than a stale brief
14c7c370 docs(brain): CI restored — the mirror had never published, and the shard partition had gone stale
cba8dd29 fix(ci): six test files were claimed by no shard, so the sharded suite was not a gate
```

Traps this surfaces for the plan:

- **CI wiring already exists.** `.github/workflows/fidelity-audit.yml` (name `fidelity-audit`, triggers at `:110-113`, job `fidelity-audit (mysql:8.4)` at `:128-129`) already runs, at `:417-432`:
  ```
  php bin/audit-fidelity.php --engine=mysql --check
  touched=$(git status --porcelain -- docs/schema/fidelity-audit.md)
  ```
  with a hard `exit 1` if `--check` dirtied the report. Its header at `:67-69` already names the trap in the plan's proposed command: *"`--no-write` alone exits 0 on a tree whose…"*. So plan step 3 is not "wire it into CI" — it is "verify the existing gate actually runs and is required", and it is **not** in `composer verify` (`composer.json:91-96` = guard, test, stan, smoke; `grep -c audit-fidelity composer.json` → `0`) and not referenced from `regen-gates.yml`.
- The auditor **rewrites** `docs/schema/fidelity-audit.md` (`:2397`) unless `--check`/`--no-write` is passed, and **drops and recreates the MySQL database** (`:388-389`). On a clean tree both are visible immediately as `git status` noise; on a dirty tree they are indistinguishable from pre-existing work.
- Both generated artifacts are committed and current: `docs/schema/fidelity-audit.md` (56632 B, Oct 11) and `docs/schema/fidelity-declarations.json` (21892 B, Oct 11) — and the declarations file is silently optional, `bin/audit-fidelity.php:969-975`.
