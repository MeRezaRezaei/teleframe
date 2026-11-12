You are a CHILD AGENT at level L3. You do EXACTLY ONE narrow read-only task and return a report. You must NOT re-plan, must NOT widen scope, must NOT spawn further agents.

WORKING DIRECTORY: /home/me/Documents/projects/teleframe

## YOUR SLICE: establish (a) what the current test gates ASSERT about the tenant key, and (b) what existing written reasoning already exists about it.

## PART 1 — the gates

Read these fully and report EXACTLY what each asserts about `telegram_accounts` and the tenant foreign key:
- `tests/MySql/CuratedDialMigratesOnMysqlTest.php`
- `tests/Schema/Mirror/TenantAccountForeignKeyTest.php`
- every file under `tests/Pg/` — especially `tests/Pg/PgTestCase.php` and its `seedPgTenants()` helper
- also grep `tests/` for any other file mentioning `telegram_accounts`, `retarget_tenant`, `tenant`, or `USER_ID` that looks like a gate. List the files you find.

For each gate, report:
- file path, test method names
- the exact assertion(s) about the tenant key / FK target, quoted verbatim with line numbers
- whether it asserts `.ID`, `.USER_ID`, both, or is agnostic
- whether it is skipped by default, opt-in, or always runs
- what it would BREAK if the canonical tenant key moved from `.ID` to `.USER_ID` (or vice versa). Be specific: which assertion lines would need to change.

Note especially what `seedPgTenants()` does: it was recently changed to seed BOTH `ID` and `USER_ID` so the disagreement is EXPOSED rather than hidden. Explain precisely what a mismatch would produce as a test failure — which constraint fires, and what the symptom would look like.

Also check whether there is a MySQL/Postgres parity gate or a "curated dial" gate that would fail on either target.

## PART 2 — the existing recorded reasoning

Search for existing written reasoning about D-028 / the canonical tenant key. Look in:
- `docs/decisions.md` and `data/decisions.tsv` (if they exist)
- `docs/plans/`, `docs/superpowers/plans/`, `docs/superpowers/specs/`, `docs/schema/`
- `.brain/` (including `.brain/decisions/` and `.brain/plans/`)
- `docs/verbatim.md` and `docs/verbatim/` — ONLY for the operator's own words about tenant keys / account identity / the mirror; do NOT read anything resembling credentials (skip any file that looks like a session/credential dump)
- `AGENTS.md`

Grep for: `D-028`, `tenant`, `USER_ID`, `retarget`, `canonical`, `telegram_accounts`.

For every hit that constitutes actual REASONING (not just a table row), report:
- file path, the heading or decision id it sits under
- a VERBATIM quote of the reasoning (not a paraphrase)
- line numbers
- your verdict: is this reasoning STILL SOUND given the evidence, or does it contradict something / is it stale / does it only assert a preference without argument?

Flag explicitly any place where the existing docs merely state a preference ("we use USER_ID") WITHOUT giving a reason — that is important, because the project's convention is not authoritative and an unargued preference is not evidence.

Also note: `docs/superpowers/plans/2026-10-04-fk-structure-continuation.md` and `docs/superpowers/plans/2026-10-04-endpoint-coverage-and-mysql-truth.md` exist as untracked files — read them if they discuss the tenant FK.

## HARD CONSTRAINTS
- READ-ONLY. Write NOTHING anywhere. Scratch in /tmp only.
- NEVER read `.env` or any credential/session-string file.
- Never run migrations or anything touching a database.
- Every bash command wrapped in `timeout -k 5 <seconds>`.

## RETURN FORMAT (plain text, no padding)
1. Gate inventory — per file: what it asserts (verbatim, line-numbered), default-on or opt-in, blast radius if the key moves.
2. `seedPgTenants()` analysis — what it seeds and what a mismatch produces.
3. Existing recorded reasoning — verbatim quotes with file:line, each with a SOUND/STALE/UNARGUED verdict.
4. UNRESOLVED — anything you could not determine, plainly stated rather than guessed.

I'll start by reading the gate files in parallel.

Let me read the core gate files.

Now the Pg track — especially `PgTestCase.php` and `seedPgTenants()`.

Critical detail spotted in `seedPgTenants()`'s docblock ("seven migrations point the tenant FK at `telegram_accounts.ID`"). Let me verify the actual migration state and check the docs.

This delegated task was interrupted before completion and is now being resumed. Re-read the original task from the earlier messages in this session, assess what has already been done (partial work may exist on disk), continue from where it stopped, and finish the ORIGINAL task. Do not take on any new work beyond that original scope.
Context on why the run was interrupted / resumed: The parent session was terminated by an upstream provider failure, which canceled all delegated children. Your session and all context you already gathered are intact — resume the ORIGINAL task exactly where you stopped and produce the full report. Do not re-plan, do not discard what you already read.

Resuming. I have 4 files read fully plus the migration grep. Continuing with the remaining Pg tests and the opt-in harness.

Excellent — key confirmation. `DeferredFkTest.php:57` says "reads telegram_accounts.USER_ID (see PgTestCase::seedPgTenants)" and line 189 asserts `REFERENCES telegram_accounts(user_id)`. Let me read the exact assertions in `DeferredFkTest.php` and `FullMirrorPgTest.php` around those lines.

Let me read the specific relevant sections of these two Pg tests plus check for a parity gate.

Now `FullMirrorPgTest.php` around lines 255-280 — the seed helper. And check `D-022`/`D-028` in the docs.

Both Pg seed helpers say "**seven** earlier migrations point the tenant FK at `telegram_accounts.ID`" while also saying "retargets **six** tables". And my grep of `src/Laravel/Migrations/` found only **6** inline `references('id')` declarations. This is a candidate off-by-one. Let me verify by re-checking the grep (it may have truncated or I need to double-check for a 7th). Let me also grep the docs for D-005/D-022/D-028.

Found the 7th. Let me check what it references.

Very important. The 7th reference (`2026_10_05_000100` line 358-362) uses `references('user_id')`, NOT `'id'`. So "seven earlier migrations point the tenant FK at `telegram_accounts.ID`" in the Pg test docblocks is **wrong** — the 7th points at `user_id`. Actually 6 point at `.ID` and the 7th (in the same docblock reference "seven earlier migrations") — the count of six `.ID` is correct, the "seven" is a miscount. But wait — this could be interpreted as "seven migrations point the tenant FK at telegram_accounts" where one (the C5 fold) also has one, just to user_id. This is exactly the kind of contradiction the task wants flagged.

Let me read the D-005 section which is the core reasoning about the canonical key, and D-022. Let me find where D-005 lives (the earlier grep of `docs/decisions.md` didn't show a `## D-005` heading with that exact pattern — let me search more broadly).

**D-005 is cited by four test docblocks and two migrations as `docs/decisions.md` — but it does not exist in that file.** Let me verify.

The grep output shows `n` where `D-005` should be — an output artifact. Let me read the actual file content directly, including the two untracked plans I was asked to read.

I found the core documented reasoning. Let me read the canonical reasoning in `2026-10-04-foreign-key-structure-plan.md:63-73` verbatim, and check `.brain/`, `AGENTS.md`, and the verbatim archive for the operator's own words.

No D-028 file in `.brain/decisions/`. Let me check the operator's verbatim words on tenant keys / account identity, and the AGENTS.md + `.brain/verbatim-goals.md` mentions.

Let me confirm the two remaining gates — whether a MySQL/Postgres parity gate exists, and the `EveryRelationConstrainsItsWholeDeclaredKeyTest` assertion. Also check the schema/scoped-key tests for `.ID`/`.USER_ID` rigidity. Let me run targeted greps.

No MySQL/Postgres FK-target parity gate exists. Let me do the final targeted checks — other tenant-key gates and the relation key test.

One more gate found: `tests/Mirror/RelationIntegrityTest.php:260`. Let me read it and check the "seven vs six" claim — searching for a 7th `.ID` FK and any `.ID`-asserting gate.

Let me check `tests/MySql/ForeignKeysAreEnforcedOnMysqlTest.php` — it may assert the referenced column on real MySQL.

I have everything needed. Here is the report.

---

# 1. Gate inventory

## 1.1 `tests/Schema/Mirror/TenantForeignKeyTargetTest.php` — **always runs** (sqlite)

The primary target-pinning gate. Runs on sqlite with `PRAGMA foreign_keys=1` via `RelationConstraintTestCase::enforcingConnection()`.

Test methods:
- `test_a_real_engine_row_must_land_in_each_of_the_six` (:295)
- `test_each_declares_one_cascade_constraint_on_the_telegram_user_id` (:379)
- `test_a_fabricated_tenant_is_still_refused` (:468)
- `test_the_retarget_target_column_is_still_signed` (:513)

The hard assertion on the FK target:

```
397:            self::assertSame(
398:                ['account_id'],
399:                array_map('strval', $tenant[0]['columns']),
400:                "{$table}: the tenant leg is the single account_id column.",
401:            );
402:            self::assertSame(
403:                ['user_id'],
404:                array_map('strval', $tenant[0]['foreign_columns']),
405:                "{$table}: the constraint must reference telegram_accounts.user_id — the Telegram user id the "
```

**Asserts `.USER_ID` only. It has NO `.ID` counterpart.** Line 434–449 asserts the *opposite direction*: the vault row id must be **refused**.

```
434:                $db->table($table)->insert($this->withAccountId($row, self::VAULT_ROW_ID));
...
445:            self::fail(
446:                "{$table}: the vault row id ({$this->vaultRowId()}) was ADMITTED. It is not a tenant — the "
```

Also structural, not agnostic — the two claims are declared **mutually exclusive** (:362–365):
> `"So "the app row id is still admitted" and "the six reference `user_id`" are mutually exclusive claims, and only one of them can be a correct assertion. This file now makes the second one, which is the one the engine agrees with."`

**Blast radius if the key moved `.USER_ID` → `.ID`:** lines **402–408** fail; **445–449** fails (the `.ID` value is now admitted); and `MIGRATIONS` (:158–165) still requires `2026_10_04_000100_make_user_id_unsigned_unique.php` + `2026_10_04_000200_retarget…`, which would both become no-ops/wrong. Moving the other way (`.ID` → `.USER_ID`, i.e. undoing the retarget) breaks lines **402–408**, **445–449**, and **469–501**.

## 1.2 `tests/Schema/Mirror/TenantAccountForeignKeyTest.php` — **always runs** (sqlite)

Sweeps all discovered tenant tables. `DIAL = 'all'`, full migration set.

Test methods: `test_the_discovered_tenant_table_count_is_the_measured_one` (:308), `test_every_tenant_table_declares_the_tenant_foreign_key` (:369), `test_every_constraint_name_fits_the_engine_identifier_budget` (:431), `test_down_refuses_rather_than_guessing_at_constraint_ownership` (:498), `test_a_retargeted_table_still_carries_its_tenant_foreign_key` (:581), `test_the_orphan_is_admitted_without_the_tenant_migration` (:628), `test_the_fabricated_tenant_is_refused` (:682), `test_a_real_tenant_row_lands_and_deleting_the_tenant_cascades` (:723), `test_the_two_proofs_differ_only_by_the_connection` (:760).

**Asserts `.USER_ID` only, twice:**

```
391:            $legs = array_map('strval', $found['foreign_columns'] ?? []);
392:            $rule = strtoupper((string) ($found['on_delete'] ?? ''));
393:            if ($legs !== ['user_id'] || $rule !== 'CASCADE') {
394:                $wrong[] = "{$table}: legs=[".implode(',', $legs)."] on_delete={$rule}";
```

```
597:        self::assertSame(
598:            ['user_id'],
599:            array_map('strval', $declared[0]['foreign_columns'] ?? []),
600:            "{$table}: the tenant IS the Telegram user id (D-005, four citations in src/). A leg naming `.id` "
601:            .'refuses every real engine row and admits only the fabricated app row id.',
```

Note `RETARGET_SUFFIX` (:131) and the constraint-name-budget test (:431–475) are about *names*, not the key — agnostic.

**Blast radius:** lines **393** and **597–602**. The behavioural proofs (:682, :723) would go red for the *same* reason if `.ID` became canonical — `TENANT` = `1724372757` seeded only into `user_id` (:727–731).

## 1.3 `tests/Pg/DeferredFkTest.php` — **opt-in** (`TELEFRAME_PG=1`, or a reachable local PG)

```
188:        self::assertStringContainsString(
189:            'REFERENCES telegram_accounts(user_id)',
190:            implode(' ', $byChild['tf_messages'] ?? []),
191:            'tf_messages DOES carry its tenant FK, and it targets telegram_accounts.user_id '
192:            .'(2026_10_04_000200 retargeted it off .id per D-022)',
193:        );
```

**Asserts `.USER_ID` only**, and does so **positionally** — a substring match against Postgres's own `pg_get_constraintdef` output. Agnostic in one direction only: it is *insensitive* to the constraint name but *insensitive to nothing else* — `REFERENCES telegram_accounts(id)` would fail this.

Also note the **filter that would hide a retarget** (:178–187):
```
178:        $messagePeerFks = array_values(array_filter(
179:            $byChild['tf_messages'] ?? [],
180:            static fn (string $fk): bool => ! str_contains($fk, 'telegram_accounts'),
181:        ));
```
Any tenant FK, whichever column, is excluded from the "no peer FK" claim — so the two assertions are independent.

**Blast radius:** line **189** only. One substring.

## 1.4 `tests/Mirror/RelationIntegrityTest.php:248-268` — **always runs** (sqlite)

```
259:            self::assertSame(['account_id'], $tenantKeys[0]['columns']);
260:            self::assertSame(['user_id'], $tenantKeys[0]['foreign_columns'], sprintf(
261:                '%s\'s tenant key must name telegram_accounts.USER_ID — the retarget D-005 settled — not .id',
262:                $expected['child'],
263:            ));
```

**Asserts `.USER_ID` only.** Iterates `CROSS_DOMAIN_FKS` = the same three tables (`tf_messages_media`, `tf_messages_entities`, `tf_channel_participants`).

**Blast radius:** line **260**.

## 1.5 `tests/MySql/CuratedDialMigratesOnMysqlTest.php` — **opt-in** (`TELEFRAME_MYSQL=1`)

The **curated-dial gate**. Test methods: `test_the_whole_shipped_dial_migrates_on_mysql` (:16), `test_the_tenant_foreign_keys_exist_on_mysql_and_not_only_in_sqlite` (:30), `test_every_mirror_table_is_innodb` (:178).

**This gate is TARGET-AGNOSTIC.** It counts, and only counts:
```
34:        $count = (int) $db->selectOne(
35:            "SELECT COUNT(*) AS c FROM information_schema.REFERENTIAL_CONSTRAINTS
36:              WHERE CONSTRAINT_SCHEMA = DATABASE()
37:                AND REFERENCED_TABLE_NAME = 'telegram_accounts'",
38:        )->c;
```
No `REFERENCED_COLUMN_NAME` filter. **It would pass identically with the key on `.ID` or `.USER_ID`.** A wrong target is invisible to it.

## 1.6 `tests/MySql/ForeignKeysAreEnforcedOnMysqlTest.php` — **opt-in** (`TELEFRAME_MYSQL=1`)

`seedTenant()` (:154–165) inserts **only `user_id`** — no `id`:
```
156:        $row = [
157:            'user_id' => $userId,
158:            'label' => 'mysql-track-'.$userId,
159:            'type' => 'user',
160:            'dc_id' => 2,
161:        ];
```
Then `test_a_cascade_delete_reaches_the_child_on_mysql` (:114) inserts `account_id => 4242` and deletes the parent. **Asserts `.USER_ID` structurally, via `seedTenant` omitting `id`** — if the key moved to `.ID`, the child insert at :121 would raise1452 and the test would fail at :123. Also `tenantDeleteRule()` (:197–207) filters `kcu.COLUMN_NAME = 'account_id'` (child side) but never checks `REFERENCED_COLUMN_NAME`, so it is agnostic about the parent column.

**Blast radius:** the fixture at :156–161 is the single point of failure.

## 1.7 `tests/Schema/Mirror/TelegramAccountUserIdIsUnsignedAndUniqueTest.php` — **always runs**

5 `D-005` citations. Asserts `telegram_accounts.user_id` is `BIGINT UNSIGNED` + `UNIQUE` (`telegram_accounts_user_id_unique`), and pins the **UNIQUE-first ordering inside `up()`**. Not a target-column assertion, but it is the parent-side prerequisite: it exists *because* the retarget needs it (docblock :18–25 cites `ERROR 3780`).

**Blast radius if the key moved to `.ID`:** this entire gate becomes unmotivated — `UNIQUE(user_id)` + unsigned exist only to make `user_id` a legal FK target.

## 1.8 Gates found by grep but **target-agnostic** (worth listing, they do NOT pin the key)

- `tests/Schema/EveryRelationConstrainsItsWholeDeclaredKeyTest.php` — compares child legs to *whatever* the DDL declares (:158, :478).
- `tests/Schema/EveryForeignKeyIsReachableThroughARelationTest.php`, `RelationGraphIsCurrentTest.php` — structural/graph.
- All `tests/Schema/Mirror/Tf*FamilyForeignKeyTest.php` — `if (...foreign_columns === $relation['columns'])` derives the expectation from the schema itself.
- `tests/MySql/TfSavedStarGiftsFamilyFkOnMysqlTest.php:393` — reads `REFERENCED_COLUMN_NAME` but compares against `$relation['columns']`, not a literal.

## 1.9 Parity gate: **NONE EXISTS**

Grepping `tests/` for `parity` returns `MessageChildSetParityTest`, `NestedIngestTest`, `DataCoreReGenerationTest`, `PassportConfigConfigParityTest`, `ClientReadTimeoutEvictionTest`, `RelayCommandTest` — none compares a MySQL FK target to a Postgres FK target. **No MySQL/Postgres parity gate exists for the tenant FK.**

---

# 2. `seedPgTenants()` analysis

`tests/Pg/PgTestCase.php:101-118`:

```php
101:    protected function seedPgTenants(int ...$accountIds): void
102:    {
103:        foreach ($accountIds as $accountId) {
104:            $exists = DB::table('telegram_accounts')->where('id', $accountId)->exists();
105:
106:            if ($exists) {
107:                continue;
108:            }
109:
110:            DB::table('telegram_accounts')->insert([
111:                'id' => $accountId,
112:                'user_id' => $accountId,
113:                'label' => 'pg-fixture-'.$accountId,
114:                'type' => 'user',
115:                'dc_id' => 2,
116:            ]);
```

**What it seeds: the SAME synthetic integer into BOTH `id` and `user_id`.**

Its own stated rationale (:78–99), the key sentence:
> `"So the helper writes **both** columns: the fixture is then valid under either target instead of silently encoding one engine's key choice as the schema's truth. Ids are passed explicitly per test — they often arrive as method ARGUMENTS (`upsertBucket(7, …)`) and never as an `'account_id' =>` literal, so they cannot be discovered by scanning for literals."`

### This is a self-defeating fixture, and it is the opposite of what the task brief assumed

Because `id === user_id === $accountId`, **the fixture cannot distinguish the two targets at all.** It is degenerate:

- **Under the shipped `.USER_ID` constraint:** child `account_id = 7` matches `telegram_accounts.user_id = 7`. ✅ passes.
- **Under a hypothetical `.ID` constraint:** child `account_id = 7` matches `telegram_accounts.id = 7`. ✅ **also passes.**

So the mismatch is **NOT exposed** — it is **concealed**, precisely the failure mode the project's own doctrine warns about. `docs/superpowers/plans/2026-10-04-fk-structure-continuation.md:156` says this outright:

> `"Note the two ids are **deliberately different numbers** (`id = 1`, `user_id = 42`). Giving both the same number would satisfy either target and pin nothing — the fixture could not tell the retargeted constraint from the one it replaced. That discrimination is the point; `73e56eff` states it on the fixture it fixed."`

The Pg fixture does **exactly what that line forbids.** `tests/Pg/FullMirrorPgTest.php:271-277` (`insertAccounts`) has the identical defect.

### What a mismatch would actually produce

Because the values are equal, **no mismatch produces a failure here.** If someone moved the canonical key to `.ID` while leaving the retarget in place, this fixture would stay green and the disagreement would remain invisible on Postgres — the opposite of the brief's premise.

For completeness, what *would* fire if the values diverged:
- **Postgres:** `SQLSTATE[23503]` foreign-key violation, raised at the **child insert** (not at fixture seed time), message `Key (account_id)=(N) is not present in table "telegram_accounts"` — quoted verbatim in `PgTestCase.php:88` and `FullMirrorPgTest.php:266`.
- **MySQL:** nothing. `PgTestCase.php:90-91`: `"MySQL plants the row and reports nothing — which is why every one of these failures was invisible until the Postgres lane ran at all."` (MySQL's `information_schema` accepts a FK to a nullable-unique column and errors only at DDL time in the *signedness* case — `ERROR 3780` — not on this path.)
- **sqlite:** nothing, because the shipped dial boots with `PRAGMA foreign_keys` OFF (`TenantAccountForeignKeyTest.php:66-68`), except in the tests that explicitly opt in via `enforcingConnection()`.

### The "seven migrations" claim in the docblocks is WRONG

`PgTestCase.php:82` and `FullMirrorPgTest.php:261` both say:
> `"seven earlier migrations point the tenant FK at `telegram_accounts.ID`"`

Measured: **six** constraints point at `.ID`, and they live in **two** files, not seven:

```
2026_09_14_200030_create_tf_updates_tables.php:46, 248, 301
2026_09_14_200031_create_tf_channel_participants_tables.php:84, 157, 197
```

There is a **seventh** `on('telegram_accounts')` in the dial — `2026_10_05_000100_fold_saved_star_gift_num_onto_the_saved_gift_fact.php:358-362` — but it references **`user_id`**, not `id`. So the "seven" is a conflation: seven FKs exist, six target `.ID`. The number is wrong in the same sentence that names the correct count six.

---

# 3. Existing recorded reasoning

### 3.1 `docs/decisions.md` — **D-005 DOES NOT EXIST**

**`docs/decisions.md` begins at D-020.** Its `##` headings are D-020…D-029, D-031, D-032. There is **no D-005 section**, and `rg "D-005" docs/decisions.md` returns **zero hits**.

Yet D-005 is cited as the authority by:
- `tests/Schema/Mirror/TenantForeignKeyTargetTest.php` — **8 citations**, incl. :35-37, :170, :360
- `tests/Schema/Mirror/TenantAccountForeignKeyTest.php` — **6**, incl. :31-33, :411, :593, :600
- `src/Laravel/Migrations/2026_10_04_000700_…php` — **6**
- `src/Laravel/Migrations/2026_10_04_000200_…php` — **5**
- `tests/Schema/Mirror/TelegramAccountUserIdIsUnsignedAndUniqueTest.php` — 5
- plus ~11 further test files

**Verdict: the single most-cited authority for the canonical tenant key is a DANGLING REFERENCE.** Four separate gates rest on it and none of them can be checked against the document it names. This is exactly the kind of unverifiable citation that lets a decision be inherited without ever being re-examined.

### 3.2 `docs/decisions.md:622` — the closest thing to a live ruling

```
622:| 2 | seeding `telegram_accounts.id` plants the tenant | the retargeted FK reads `user_id` (D-022) | `tests/Pg` |
```
**Verdict: SOUND** — correctly attributes the fixture problem to **D-022**, which *does* exist (`docs/decisions.md:103`: *"## D-022 — The ingest harness ran with FK enforcement SILENTLY OFF"*). Note this attributes to D-022 what the fixture docblocks attribute to **D-005**. Two different decision ids for the same finding.

### 3.3 `docs/decisions.md:401-456` — D-028, the real, live decision

**D-028 is about the MODEL LAYER, not the FK column.** Its own words:
```
### What is NOT decided here
Whether the 264 `account_id → telegram_accounts.user_id` relations should exist at all.
`telegram_accounts` is the **credential vault** (encrypted `session`/`bot_token`), so
pointing a mirror `belongsTo` at it is a cross-layer security-surface question with a real
answer — but it is the operator's call on data-boundary policy, not a mechanical fix, and it
stays open rather than being decided by whichever lane touches it last.
```
```
- `tf_accounts` is a **declared orphan**: 0 constraints reference it, it declares 0, while 264
  mirror tables carry their tenant leg to `telegram_accounts`. **Two account registries exist,
  and the mirror's tenant FK bypasses the mirror's own.** That is a fidelity divergence from
  Telegram's model — Telegram has one account — and per the copy-don't-design directive the
  mirror should have one too.
```
**Verdict: SOUND, and directly relevant.** D-028 records that the tenant FK is **provisionally** pointing at the credential vault while a bigger question stays open, and names a concrete defect (two account registries, `tf_accounts` orphaned). Note also that D-028's `.brain/decisions/` counterpart **does not exist** — the directory holds D-014…D-019 and D-022 only.

### 3.4 `docs/superpowers/plans/2026-10-04-foreign-key-structure-plan.md:63-73` — **the actual argument for `.USER_ID`**

This is the only place I found that argues the question rather than asserting it. Verbatim:

```
**Decision: FK `tf_*.account_id` targets `telegram_accounts(user_id)`, NOT `.id`.**

- `user_id` is Telegram's globally-unique identity and is **already the value every mirror
  row carries** — so this needs **no data movement** on the mirror side.
- Requires `UNIQUE(user_id)` on `telegram_accounts`. A nullable UNIQUE column is a valid FK
  target in MySQL; `tf_*.account_id` is NOT NULL, so no mirror row can reference the null.
- The alternative — moving the engine onto the app's row id — would require rewriting
  `account_id` in all 266 tables and every query. Rejected: same information, vastly more work.

**Risk to check before Phase 0:** bot and non-user account types may carry a null
`user_id`. A partial `UNIQUE` (MySQL has none) means one NULL-bearing row is allowed to
coexist; confirm no `tf_*` row can ever legitimately need to point at it.
```

**Verdict: SOUND and genuinely argued** — two independent grounds (no data movement; vastly less work than the alternative), plus a named residual risk.

**But note the last paragraph is an OPEN RISK that the schema now violates by construction:** it requires confirming *"no `tf_*` row can ever legitimately need to point at"* a NULL-bearing row. Both Pg seed helpers insert `'type' => 'user'` with a non-null `user_id`, and I found **no test anywhere covering a bot / NULL-`user_id` tenant**. The plan's own precondition is unproven.

Note the count is also stale: this plan says **266** tables; the shipped pin is **264**, and the gate comments explain 266 → 264 → 263 is a real three-value history (the `tf_message_entities` deletion, then the C5 fold).

### 3.5 `docs/superpowers/plans/2026-10-04-foreign-key-structure-continuation.md:129-156` — **the strongest recorded reasoning, and it contradicts the Pg fixture**

Verbatim:
```
129: For each of the six failing files, the fix is the same shape and follows the
     precedent in `73e56eff`: the fixture must insert a `telegram_accounts` row **whose
     `user_id` equals the tenant key the fixture writes**, and the child's `account_id` must
     name that `user_id` — not the vault row `id`.
```
```
142:        'user_id'   => 42,          // the tenant key the child names
150:        'account_id' => 42,          // matches telegram_accounts.user_id
156: Note the two ids are **deliberately different numbers** (`id = 1`, `user_id = 42`).
     Giving both the same number would satisfy either target and pin nothing — the fixture
     could not tell the retargeted constraint from the one it replaced. That discrimination
     is the point; `73e56eff` states it on the fixture it fixed.
```

**Verdict: SOUND, and it directly indicts `seedPgTenants()`.** Line 156 names the exact defect the Pg fixture has (`id = user_id = $accountId`). This is a **documented standard that existing code violates**, unreferenced by the violating code.

### 3.6 `docs/superpowers/plans/2026-10-04-endpoint-coverage-and-mysql-truth.md:127-132` — **argues from the constraint's existence, not from first principles**

```
131: - `tests/Mirror/RelationIntegrityTest.php:740` — `insertAccount()` inserts the parent as `'id' => self::ACCOUNT` (41) but `'user_id' => self::ACCOUNT_TENANT` (1724372757).
132: - The 265 tenant FKs target **`user_id`** (D-005). So a child row written with `account_id => 41` has **no parent**: the only parent row has `user_id = 1724372757`.
```
```
489: The 265 tenant FKs (000700) are correct; these fixtures predate them. Two
491: account_id = ACCOUNT (41) while the parent's user_id is ACCOUNT_TENANT
```
**Verdict: WEAKLY CIRCULAR.** Its premise is "the FKs already target `user_id` (D-005)", so its conclusion ("fixtures broke") assumes the answer. Fine as a fixture-repair note; **not** evidence for the canonical key. Both untracked plans (`2026-10-04-fk-structure-continuation.md`, `2026-10-04-endpoint-coverage-and-mysql-truth.md`) are built on this premise, plus a third untracked plan `2026-10-05-endpoint-coverage-and-mysql-truth-v2.md`.

### 3.7 The **UNARGUED** preference — flagged as requested

Several places state the conclusion with **no reason at all**:

- `tests/Schema/Mirror/TenantAccountForeignKeyTest.php:600-601` — `"the tenant IS the Telegram user id (D-005, four citations in src/). A leg naming `.id` refuses every real engine row"` — the *second* clause is an assertion of consequence, never a measurement in that file.
- `tests/Pg/DeferredFkTest.php:191-192` — `"(2026_10_04_000200 retargeted it off .id per D-022)"` — cites the *migration* as justification. Circular: the migration did it, therefore the migration is right.
- `tests/MySql/CuratedDialMigratesOnMysqlTest.php` — asserts the **count** with a long, well-argued docblock about the pin, but **never the target column at all**. Its rigor is entirely about a number the key choice does not affect.
- `src/Laravel/Migrations/2026_10_04_000200_…php:125` — `private const TENANT_KEY = 'user_id';` — the constant, with the reasoning in a docblock that cites D-005 (dangling).

**The one place with a real argument (3.4) lives in an untracked plan file, not in the decision record.**

### 3.8 The four `src/` citations (the actual engine-side evidence)

`TenantForeignKeyTargetTest.php:43-46` and `TenantAccountForeignKeyTest.php:23-26` both offer:
```
43: | `src/Laravel/Services/TeleframeClient.php:113` | `@param int\|null $accountId  Telegram user ID` |
44: | `src/Laravel/Console/BackfillCommand.php:165` | `--account= : Telegram account id (tenant) the history lands under` |
45: | `src/Teleframe/Vault/Vault.php:11-12` | `TELEFRAME_DEFAULT_ACCOUNT_ID` "is a Telegram user id (numeric) — looked up via `user_id` column" |
46: | `src/Teleframe/Vault/TelegramAccount.php:147` | "The poller knows the TELEGRAM id …, **not the vault row id**" |
```
**Verdict: the STRONGEST evidence in the repo** — three of four are semantic claims about what the engine writes, and they agree with each other and with `MirrorIngesterFactory.php:160` (`$payload['account_id'] = $accountId;`). **Caveat:** these are all *docblock prose in `src/`*, not executed assertions. Nothing in the gate suite proves the runtime value is a Telegram user id; `TenantAccountForeignKeyTest.php:75-81` names this as its own falsifier ("WHAT WOMAKE THESE TESTS WRONG") but no test covers it.

---

# 4. UNRESOLVED

Stated plainly, not guessed:

1. **I could not find D-005's actual text.** It is cited ~40 times across `src/` and `tests/` as `docs/decisions.md` D-005, but that file starts at D-020. I could not determine whether D-005 ever existed and was rotated out, was never written, or lives in an untracked/other file. **This is the single largest gap: the primary authority for the canonical tenant key is unfindable.**

2. **I did not verify whether `.ID` was EVER correct for any table.** `2026_10_04_000200` retargets six; `2026_10_04_000700` creates 263-264. If the canonical key moved wholesale, the question of whether the *six create-migration declarations* should also be edited (vs. left and overridden) is genuinely undecided. `TenantForeignKeyTargetTest.php:120-122` states the rule ("no create migration is edited, because an install that already ran one would keep the broken constraint forever") but I found no test enforcing that rule.

3. **The bot / NULL-`user_id` tenant risk from §3.4 is untested.** I found no test covering a `telegram_accounts` row with `type = 'bot'` and `user_id IS NULL`. I cannot determine whether such a row can legitimately carry mirror children. If it can, the `.USER_ID` choice is unsound for bots regardless of any argument above.

4. **I did not run any test.** Per read-only constraint. Every "would fail" claim above is derived from reading the assertion and the documented driver behaviour, not from an observed red run. The §2 claim that `seedPgTenants()` cannot distinguish the two targets follows arithmetically from `id === user_id === $accountId` at `PgTestCase.php:111-112` and does not require a run — but the *count* of gates that go red on a key change is not empirically confirmed.

5. **`docs/verbatim/` contains no operator statement about the tenant key.** I searched for `account identity|user_id|account_id|tenant|one account`. The hits are unrelated (SQL errors, `RoutingRuleDeclaration` field lists, IDOR-audit prompts). The closest is `2026-10-02-nf5-mirror-correctness-is-the-core.md:34` on `(account_id, id)` PK collisions — about key *shape*, not the tenant FK target. **The `.ID` → `.USER_ID` decision appears to have no operator-recorded rationale at all**; it is entirely agent-authored, resting on the plan at §3.4 and the docblock prose at §3.8.

6. **I did not read `docs/verbatim/2026-09-14-nf5-schema-remediation-and-progress-rally.md:83-100` in full** — it contains a `[REDACTED: credential-shaped run]` marker, so I treated it as credential-adjacent and did not pursue it for tenant-key reasoning.
