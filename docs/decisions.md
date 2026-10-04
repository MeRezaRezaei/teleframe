# Decisions

Self-made decisions, recorded for review instead of an interview. Each entry: what
was decided, the alternatives considered, the why, and what evidence would make it
wrong.

---

## D-001 — Execute the mirror-writer-integrity plan against CORRECTED file targets

**Date:** 2026-10-04 · **Decided by:** orchestrator (L0), at reconciliation
**Status:** executed. Two of its premises were falsified by measurement — see D-002.

### What was decided

`docs/superpowers/plans/2026-10-04-mirror-writer-integrity.md` is executed as
written in intent, but four of its file targets are stale against the tree as of
`9bda44fb`. The plan's tasks kept their meaning; their targets were corrected.

| Plan says | Tree actually has | Corrected target |
| --- | --- | --- |
| `MirrorFactWriter::writeRow()` at `:945`/`:971` | `private placeRow(ConnectionInterface $db, string $table, array $row, array &$keys): ?string` at `src/Schema/Mirror/MirrorFactWriter.php:1114` | `placeRow()` |
| `primaryKeyColumns()` at `:983` | `src/Schema/Mirror/MirrorFactWriter.php:1210` | same name, new line |
| `UNPLACEABLE_KEY_TABLES` in `src/Schema/Mirror/MirrorTableResolver.php` | `tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php:154` | the test, not the resolver |
| `tf_message_medias` DDL in `2026_09_14_200010_create_tf_messages_tables.php` | `2026_09_29_000100_create_tf_mirror_gap_tables.php` | the gap migration |

### Alternatives considered

1. **Execute the plan literally.** Rejected: three tasks would edit files that do
   not contain the named symbols.
2. **Replan from scratch.** Rejected: the plan's diagnosis was sound — the live
   numbers (39 stored / 10 discarded / 20% loss) and the failure text are real
   evidence — and its Task 1 Step 3 discipline (find the mechanism by execution,
   not by reading) is what ultimately falsified two of its own premises.
3. **Execute with corrected targets, and let execution settle every open
   question.** Chosen, and it was the right call: both of the plan's causal
   stories turned out to be wrong, and neither reading would have found that.

### The standing lesson, paid for twice

This entry was **revised twice** because it asserted a mechanism before measuring
it, and each revision was itself wrong:

- Revision 1 claimed `message_media_id` was "a derived name for the ctor's own
  `id`" — read off `mirror-catalog.json`'s `keyFrom` **without reading the code
  that interprets it**.
- Revision 2 claimed the key "resolves to a constant" because a `Dialog` carries
  no media — also asserted, also unmeasured, also wrong.

**Two rules, both now binding on any future claim in this repo:**

1. **A JSON catalogue is not the code that interprets it.** Before trusting any
   claim about what a key column resolves to, read the interpreter
   (`src/Schema/Mirror/MirrorCatalog.php`, `MirrorTableResolver.php`) AND run it.
   The JSON alone said `keyFrom: {"message_media_id": "id"}`, which reads like a
   field of `messageMedia` and is not.
2. **Do not publish a mechanism you have not executed.** Every version of the
   wrong claim above was written the same way — a plausible story, stated as
   fact, before a probe existed. The measured mechanism is in D-002, and it took
   a live MySQL probe to get, because no SQLite fixture can see it.

---

## D-002 — The ten discarded pages had TWO causes, not one, and they are in different files

**Date:** 2026-10-04 · **Decided by:** orchestrator (L0), from two lanes' measurements
**Supersedes:** the causal story in D-001 and the plan's Task 1/Task 3 framing.

The plan presented one defect with two symptoms. There are **two independent
defects**, in different layers, needing different fixes.

### Cause 1 — `updateOrInsert` is a TOCTOU pair under MySQL REPEATABLE READ

Affects `tf_users`, `tf_chats` (2 + 1 of the 10 lost pages). **Fixed in `35ed3d90`.**

`placeRow()` called `$db->table($table)->updateOrInsert($key, $row)`, which is a
*non-locking existence read followed by a locking write*. The page write runs
inside a transaction, and MySQL's default isolation pins a consistent read to the
snapshot taken at the transaction's first statement while the INSERT is a current
read. A row another writer committed after that snapshot is invisible to the
existence check and visible to the INSERT: `SELECT` misses, `INSERT` collides.

Measured on MySQL 8.4.11 (`@@transaction_isolation = REPEATABLE-READ`) — old shape
→ `1062 Duplicate entry '1724372757-5633995061'`, new shape → converged.

**Fix:** `$db->table($table)->upsert([$row], $primary)` — one atomic statement
reusing the same `$primary` as the conflict target. Same call site, same key,
same introspection; only the check-then-write window closes.

**The plan's prescribed fix here was wrong and would have been dead code.** Its
Task 1 Step 4 outline said to "collect the columns of every other UNIQUE index on
the table" — but `getIndexes('tf_users')` returns **exactly one** index, the
PRIMARY. There was no second identity to converge on. The plan diagnosed the
symptom correctly and prescribed a fix for a defect that did not exist.

**Honest limit, and it is load-bearing:** Postgres REPEATABLE READ cannot converge
this way at all — after the fix the same window raises `40001 could not serialize
access due to concurrent update`. Only retrying the *transaction* fixes that, and
the boundary lives in `MirrorIngesterFactory`, outside this slice. Strictly better
than before (retryable rather than fatal), **not** full convergence on Postgres.
And the live-engine gate does not run in CI: `.gitlab-ci.yml` has `postgres:17`
only, no MySQL service, so the MySQL convergence assertion is opt-in via
`TELEFRAME_MYSQL_*` and is skipped in CI. Stated in the test docblock, not glossed.

**Also load-bearing:** a *sequential* SQLite test **cannot** be the RED step for
this defect — SQLite has no MVCC snapshot isolation, and the probe deadlocked with
`database is locked`. The naive single-threaded test passed, which is why the
mechanism had to be found by execution. The gates are therefore split: a
default-engine structural fence that runs everywhere, plus a live-MySQL gate.

### Cause 2 — `tf_message_medias` was keyed too narrowly, not on an unfillable column

Affects 7 of the 10 lost pages. **Fix staged in the worktree, pending independent verification.**

`message_media_id` **is** fillable with a real message id: the enclosing
`message`'s `id` is overlaid onto the nested fact through `context: ["id"]`
(`src/Schema/schema/mirror-catalog.json`). Measured by running the real walker +
decomposer + writer — a `messageMediaPhoto` reached through
`messages.dialogs.messages:Vector<Message>` (`api_full.tl:279`) resolves to a real,
**distinct** message id (`[4242, 958879]` for a page carrying those two messages).
**It is not a constant**, which kills D-001 revision 2's story outright.

The real defect is **under-scoping**: `message#7600b9d3` (`api_full.tl:121`)
numbers `id:int` **per chat**. So `(account_id, message_media_id)` is not an
identity — the same message id in two different chats is two different messages,
and the second one collided.

**Fix:** widen the key to `(account_id, peer_type, peer_id, message_media_id)`,
carried by `scoped_by: ["peer_type","peer_id"]` in the catalogue and `peer_id`
added to the source `context`. The peer scope is on the wire (`message` has
`peer_id:Peer`), so **nothing was invented**.

**The plan's Task 3 premise was right and both of my corrections to it were
wrong.** It said "`message_media_id` is a fabricated column that no constructor
carries" and offered "drop the table" as an outcome. The column is unfillable
*from `messageMedia` itself* — `MirrorCatalog.php:177-185` says exactly that — but
the `context` overlay is a legitimate source, which is why the table is reachable
at all. Dropping it would have destroyed mirrorable facts to fix a scoping bug.

### Consequence for the plan's Task 2

Task 2 asked for a per-row catch so "one bad row costs one row". **That need is
now much narrower than the plan states.** `write()` already classifies four
failure classes and continues; the live duplicate-key failures were Cause 1
(removed by `upsert()`) and Cause 2 (removed by the widened key). Whether a
duplicate-key arm is still worth adding as defence-in-depth is **open**, and is
settled by measurement across the whole shipped schema — not by assertion.

### What evidence would make this decision wrong

- If a duplicate-key raise is still reachable on the covered-key path after
  `upsert()` — e.g. a table declaring a SECOND unique index that a repeat can
  collide on — then Cause 1's fix is incomplete and Task 2's arm is required,
  not optional. `tf_users` was measured to have one index; the other tables were
  not.
- If `message#7600b9d3`'s `id` is actually globally unique in practice, Cause 2's
  under-scoping argument weakens and the widened key is redundant. The TL says
  `id:int`, and Telegram numbers message ids per chat; this was not re-measured
  against live traffic.

### Two stale comments this exposed, still unfixed

1. **`src/Schema/Mirror/MirrorCatalog.php:177-185`** claims
   `tests/Ingest/MirrorDeclaredSourcesPlaceRowTest::test_a_table_whose_key_no_payload_can_fill_is_left_undeclared`
   "pins them as permanently unreachable". It does not — that array holds four
   *other* tables, and `tf_message_medias` was removed from it on 2026-10-03.
2. **`tests/Ingest/MirrorDeclaredSourcesPlaceRowTest.php:467-472`** says "**Two**
   tables now DO carry an edge" while its array holds **one**.

---

## D-003 — The verifier said ANOTHER-PLAN-NEEDED, and named nine defects. Six were real.

**Date:** 2026-10-04 · **Decided by:** orchestrator (L0), from an independent verifier's report
**Plan:** `docs/superpowers/plans/2026-10-04-mirror-writer-integrity.md` · **Verdict rung:** VERIFY (L6)

The three plan tasks are committed (`35ed3d90`, `737d095d`, `7c8498c5`) and the
engineering is sound. An independent verifier — which never executed the plan —
returned **ANOTHER-PLAN-NEEDED** on the strength of one red gate and five false
or unsupported claims.

### What the verifier PROVED, and it stands

- **All three fixes are real fixes.** Reverting each one turns its gate red.
  `upsert()` does not merely move the `updateOrInsert` problem — MySQL's
  `compileUpsert()` discards `$uniqueBy` and emits `on duplicate key update`, so
  the conflict is detected by the INSERT itself and no check-then-write window
  remains.
- **The plan's Step 4 prescription was dead code.** `getIndexes('tf_users')`
  returns exactly one index; there was no second identity to converge on.
- **`message#7600b9d3` numbers `id:int` per chat** — verified against
  `api_full.tl:121` and by exercising the collision (same message number, two
  chats → two rows under the widened key, one duplicate under the old).
- **The duplicate-key arm's justification holds**, and was honestly relabelled:
  the plan's reason (`1062` from `updateOrInsert`) is gone; the reachable path is
  `$primary === null` → bare `insert()`.

### The defect the plan itself created, and did not notice

`737d095d` changed migrations and hand-edited the GENERATED relation graph,
leaving its provenance stamp stale and `RelationGraphIsCurrentTest` red. The very
next commit's message called that failure **"pre-existing"**. It was not — it was
introduced one commit earlier. Fixed by `19f58c86` (regenerate + re-resolve three
shifted citations). **Lesson: a generated artifact changed in the same commit as
its inputs must be regenerated in that same commit, and a red gate may only be
called pre-existing if you have bisected it.**

### Two claims that were false about the *tests themselves*

- The FK-harness docblock claimed "every constraint assertion in this suite is
  inert". Measured: **0 inert assertions** — `RelationIntegrityTest`,
  `MediaMirrorTest`, `MiscMirrorTest`, `StarsBusinessMirrorTest` and
  `MirrorFactWriterParentFirstOrderingTest` all enable the pragma themselves. The
  blind spot is real **at the harness level only**.
- Its companion claim, "three real defects shipped green through that blind spot",
  has **no enumeration anywhere in the repo**. The nearest list names two, and
  both are fixture defects. Causation disclaimed when corrected.

### A gate that was green because of a typo

The FK plan's Task 1 gates on an orphan insert into `tf_messages_reply_markup_rows`
raising. That table has **no foreign key** — it is the parent half, and only the
child `…_buttons` is constrained. Its own row carries `parent_position`, a column
belonging to the buttons table, so the insert raises on `no column named
parent_position` and `expectException(QueryException::class)` is satisfied without
any constraint being consulted. **Both of the plan's tests are green today, for
the wrong reason.** Caught and corrected in `7a59376f`; the plan itself still
needs the example replaced (with `tf_messages_entities`, which is genuinely
constrained).

### One deviation accepted, on the record

`RepeatedEntityConvergesTest` uses `markTestSkipped` behind `TELEFRAME_MYSQL_*`,
which the plan's Global Constraints forbid. It is accepted because the repo must
not carry MySQL credentials and `.gitlab-ci.yml` has `postgres:17` with no MySQL
service — but it means **the plan's full-strength convergence assertion executes
nowhere in CI**, and a structural fence that does run in CI compensates. Recorded
as a deviation, not waved through.

### The forward risk nobody wrote down until the verifier did

MySQL's `on duplicate key update` fires on **any** unique key. Six shipped tables
carry a non-primary unique index (`telegram_accounts`, `telegram_apps`,
`tf_backfill_cursors`, `tf_store_backup_runs`, `tg_update_routing`,
`tl_user_bindings`) — none catalogued today. If one ever is, `upsert()` will
silently **UPDATE** the colliding row instead of raising, converting a detectable
error into a silent wrong write. The duplicate-key arm's justification rests
entirely on "no catalogued table has one", which is true today and must be
enforced, not assumed.

### Still owed, and not yet done

The `fkClues` wart is now load-bearing rather than cosmetic: a UNIQUE violation
is filed into a bucket *named* foreign key, and eight consumers name each bucket
explicitly, so **nothing in the ledger distinguishes a duplicate from a genuinely
missing parent**. A reader debugging a collision is sent to the foreign key.

---

## D-004 — The mirror on-delete family is 53 CASCADE + 1 RESTRICT. The SET NULL is an APP table.

**Date:** 2026-10-04 · **Decided by:** `open_code/DecisionsRecord` (L2), from a fresh measurement
**Corrects:** `docs/superpowers/plans/2026-10-04-foreign-key-structure-plan.md:96-97`
**Numbering note:** the brief asked for this entry as **D-003**. `D-003` was already
taken in this file (line 172 — the verifier's ANOTHER-PLAN-NEEDED report), so this
is filed as **D-004** rather than overwriting a live entry. The content is the one
that was asked for.

### The sentence that is wrong

The plan states, at `:96-97`:

> **On-delete rule:** the existing 54 constraints are 53 `CASCADE` + 1 `RESTRICT` + 1
> `SET NULL`. Match the family.

Two defects in one sentence:

1. **It sums to 55.** 53 + 1 + 1 = 55, but it claims to describe 54 constraints.
   Either a count or a breakdown is wrong; both cannot be right.
2. **It conflates two scopes.** The `CASCADE`/`RESTRICT` pair is the *mirror* family.
   The `SET NULL` is not in that family at all — it is on an APP table.

### Measured, not asserted

Booted all **34** shipped migrations on an in-memory sqlite capsule through
`ShippedStoreSchema::capsuleFor()` (the repo's own "measure, never transcribe"
helper), then read `PRAGMA foreign_key_list` for all **270** created tables
(**266** of them `tf_*`) and **grouped the pragma rows by constraint `id`** —
the grouping `tests/Schema/RelationGraphIsCurrentTest.php:450-455` uses, because
that pragma emits one row per COLUMN of a composite constraint, so an ungrouped
tally would have reported `tf_channel_participants`' two-column key twice.

Probe: `/tmp/codeg-acp/2052-5c739c62/opencode/fk-measure.php` (kept outside the
repo tree; it reads nothing but the shipped migration files).

Real output:

```
migrations executed: 34
tables: 270  (tf_*: 266)

== tf_* MIRROR TABLES ==
  total constraints: 54
  CASCADE    53
  RESTRICT   1

== NON-MIRROR TABLES ==
  total constraints: 1
  SET NULL   1

== EVERY SET NULL SITE ==
  telegram_accounts    app_id    -> telegram_apps    SET NULL

== EVERY NON-CASCADE CONSTRAINT ==
  [other] telegram_accounts    app_id    -> telegram_apps    SET NULL
  [tf_*]  tf_channel_participants  account_id,channel_id  -> tf_channels  RESTRICT
```

### What was decided

The measured breakdown is recorded as the correction, split by scope:

| scope | total | CASCADE | RESTRICT | SET NULL |
| --- | --- | --- | --- | --- |
| `tf_*` mirror tables | **54** | **53** | **1** | 0 |
| everything else | 1 | 0 | 0 | **1** |

- The one mirror non-CASCADE constraint is
  `tf_channel_participants(account_id, channel_id) -> tf_channels` — **RESTRICT**.
- The single **SET NULL** is `telegram_accounts(app_id) -> telegram_apps`.
  `telegram_accounts` is **not** a mirror table; neither is `telegram_apps`.

### Why it matters — stated explicitly, because this is the actual risk

Phase 1 of the plan says new mirror constraints must **"match the family"**. With
`SET NULL` sitting in the same sentence as the mirror's 53 `CASCADE`, the natural
reading is that SET NULL is a *mirror precedent* — an available in-family choice
for a new mirror constraint. **It is not.** An agent executing Phase 1 that reads
it that way copies an **app-table** rule into the mirror, where it has never been
used and where it would silently contradict the one rule the mirror actually
enforces: **a child row must never outlive its parent fact.** `SET NULL` is
precisely the rule that lets a child survive its parent's deletion. So the
defect this corrects is not arithmetic; it is an invitation to write the mirror's
first `SET NULL` from an app table's precedent.

The corrected rule to carry into Phase 1: **the mirror family is
`CASCADE` + `RESTRICT`, and nothing else.** `SET NULL` is outside it.

### Alternatives considered

1. **Just fix the sum (say "54 = 53 CASCADE + 1 SET NULL", dropping RESTRICT).**
   Rejected: it would have been arithmetically consistent and still wrong. The
   RESTRICT is real and measured; deleting it from the record would hide the
   only mirror constraint that is not a CASCADE.
2. **Re-run the count on Postgres instead of sqlite.** Rejected for this entry:
   the on-delete *rule* is declared in the migration DDL and is carried into
   sqlite verbatim, so the breakdown is driver-independent by construction. A PG
   re-run would add cost and no new information about the rule itself.
3. **Ungrouped `PRAGMA` count.** Rejected: it would have reported 55 mirror
   constraints instead of 54, because `tf_channel_participants`' composite key
   spans two columns — which is very likely how the original 55 arose.
4. **Record the corrected sentence without publishing the probe.** Rejected, and
   it is the reason D-001 exists: an unmeasured number in a decision record is
   the exact defect this repo keeps paying for.

### What evidence would make this decision wrong

- If the mirror family genuinely should gain a `SET NULL` for a soft-delete
  parent, this entry is wrong — but then it is wrong as a **decision**, not as a
  measurement, and it must be re-decided explicitly with the soft-delete
  semantics argued. It would not become true retroactively.
- If a `tf_*` constraint is added or dropped before Phase 1 executes, the 54 /
  53 / 1 split is stale and must be **re-measured**, never adjusted by hand. The
  probe is the check; the table above is not.
- If `telegram_accounts` is ever brought under the mirror scope (it is an app
  table today), the scopes merge and the whole split must be redone.

### Provenance of the numbers

Measured 2026-10-04 against `main` at `19f58c86` plus the uncommitted worktree
edits present at the time. The sibling agent's in-flight edit to
`2026_09_29_000100_create_tf_mirror_gap_tables.php` adds **no** foreign key
(verified by diffing that file for `foreign|constrained|references`), so it does
not contribute to any figure above.

## D-005 — The tenant FK cannot be declared as specified. Fix the parent once (A), retarget the six, and treat `tf_accounts` as the eventual target.

**Date:** 2026-10-04 · **Decided by:** `open_code/TenantFkDecision` (L2), from a fresh measurement on MySQL 8.4.11
**Corrects:** `docs/superpowers/plans/2026-10-04-foreign-key-structure-plan.md:62-72` (Phase 0, "reconcile the tenant identity")
**Numbering note:** `D-001`…`D-004` are all taken in this file (`D-003` at line 172, `D-004` at line 260), so this is filed as **D-005**.

### The two blockers, confirmed — not refuted

Both findings of the previous lane were re-measured from scratch on MySQL 8.4.11
(`8.4.11-0ubuntu0.26.04.1`, `sudo -n mysql`, unix-socket auth, scratch databases only,
all dropped afterwards). **Both stand.**

**Blocker 1 — ERROR 3780, signed vs unsigned. CONFIRMED.** With the shapes the migrations
actually ship — `telegram_accounts.user_id` from `$table->bigInteger('user_id')->nullable()`
and `tf_*.account_id` from `$table->unsignedBigInteger('account_id')` — the constraint the
plan specifies cannot be created:

```
=== P1 SHIPPED SHAPES: column types read back from the server ===
+-------------------+-------------+-------------+-----------------+
| TABLE_NAME        | COLUMN_NAME | IS_NULLABLE | COLUMN_TYPE     |
+-------------------+-------------+-------------+-----------------+
| telegram_accounts | id          | NO          | bigint unsigned |
| telegram_accounts | user_id     | YES         | bigint          |
| tf_probe_child    | account_id  | NO          | bigint unsigned |
+-------------------+-------------+-------------+-----------------+
ERROR 3780 (HY000) at line 36: Referencing column 'account_id' and referenced column
'user_id' in foreign key constraint 'account_tenant_fk' are incompatible.
```

Stronger than the previous lane recorded: the constraint cannot even be **created** while
the parent is signed, so the ordering is forced, not merely recommended. Two consequences
measured, not assumed:

- `ALTER TABLE telegram_accounts MODIFY user_id BIGINT UNSIGNED NULL` first, then add the
  FKs — **works**. FK created, valid row inserted, orphan refused `ERROR 1452`, and
  `ON DELETE CASCADE` took the child from 1 row to 0 rows.
- The reverse order is **refused**: reverting the parent while a child FK references it
  gives the same `ERROR 3780`. The ordering is one-way.
- `ERROR 6125 … Missing unique key` is raised once the types agree, so the plan's own
  `UNIQUE(user_id)` prerequisite is genuinely required, not advisory.

**Blocker 2 — six shipped FKs contradict the plan's premise. CONFIRMED, and the six are
exactly these:** `tf_channel_participants`, `tf_channel_updates`, `tf_update_differences`,
`tf_update_routing`, `tf_update_state`, `tf_updates` — all `account_id → telegram_accounts.id`.

Measured by booting all 34 shipped migrations through the repo's own
`ShippedStoreSchema::capsuleFor()` and grouping `PRAGMA foreign_key_list` **by constraint id**
(the grouping D-004 uses; an ungrouped tally miscounts composite keys):

```
tables: 270 (tf_*: 266)
constraints with account_id among child columns: 54
   -> tf_* parent          48
   -> telegram_accounts.id  6
the EXACT tables whose account_id -> telegram_accounts:
  tf_channel_participants / tf_channel_updates / tf_update_differences
  tf_update_routing / tf_update_state / tf_updates      count = 6
```

Each resolves its parent column to `telegram_accounts.**id**`, not `user_id`. On a real
engine, with `id=1, user_id=1724372757`, the engine's actual value is **refused**:

```
ERROR 1452 (23000): Cannot add or update a child row: a foreign key constraint fails
(`tf_scratch_p2`.`tf_disposition_leave`, CONSTRAINT `leave_fk`
 FOREIGN KEY (`account_id`) REFERENCES `telegram_accounts` (`id`) ON DELETE CASCADE)
```

and the **only** value the shipped constraint admits is the app row id `1`. These six are
type-legal on MySQL (both sides `bigint unsigned`, verified: the FK is created) and
semantically wrong. They are dormant only because sqlite ships `PRAGMA foreign_keys = OFF`
— a property the plan itself records at `:104`.

That the mirror carries the **Telegram** id, not the app row id, is stated in four
independent places in `src/`:

| evidence | says |
| --- | --- |
| `src/Laravel/Services/TeleframeClient.php:113` | `@param int\|null $accountId  Telegram user ID` |
| `src/Laravel/Console/BackfillCommand.php:165` | `--account= : Telegram account id (tenant) the history lands under` |
| `src/Teleframe/Vault/Vault.php:11-12` | "`TELEFRAME_DEFAULT_ACCOUNT_ID` is a Telegram user id (numeric) — looked up via `user_id` column" |
| `src/Teleframe/Vault/TelegramAccount.php:147` | "The poller knows the TELEGRAM id (that is the only identity a session carries), **not the vault row id**" |

`src/Laravel/MirrorIngesterFactory.php:160` then writes that value straight into every
mirror row: `$payload['account_id'] = $accountId;`. So **the six shipped constraints
contradict the value the engine writes.** The engine is right; the six FKs are the defect.

### Telegram ids are non-negative — cited, not assumed

The plan never states this, and Candidate A depends on it. The repository's own migration
comments state it explicitly, and the mirror's peer tables state the opposite for the
*peer* space:

- `src/Laravel/Migrations/2026_09_14_200001_create_tf_users_tables.php:15-17` — "id is a
  signed BIGINT (**telegram user ids are positive**, but the peer table must not restrict
  sign — user ids never go negative, chat/channel ids do…)".
- `2026_09_14_200002_create_tf_chats_tables.php:17` — "telegram chat ids are **negative**".
- `2026_09_14_200003_create_tf_channels_tables.php:16` — "telegram channel ids are **negative**".

So the measured split is: **peer** ids may be negative (hence the peer tables are signed);
the **tenant** id is a user id and is positive. `account_id` is only ever the tenant, never
a peer, which is why the 265 `tf_*.account_id` columns are already `unsigned`. The TL
itself (`src/Schema/schema/sources/mtproto.tl:3-4`, `api_full.tl:22` `user_id:long`) is
**signed and proves nothing** — the non-negativity claim rests on the repo's stated
platform knowledge above, not on the wire type.

### Candidates, each executed

Every candidate below was run against MySQL 8.4.11. **None is asserted from reasoning.**

| candidate | verdict | measured cost |
| --- | --- | --- |
| **A — parent unsigned** | **WORKS** | **0.149 s**, one small table |
| **B — 265 children signed** | **REFUTED** (ERROR 3780 on the shipped FKs) | 23.35 s floor, 265 non-atomic ALTERs |
| **C1 — real carrier column** | works, but drifts | silent tenant corruption |
| **C2 — STORED generated column** | **WORKS**, incl. `ON DELETE CASCADE` | one ADD COLUMN + one UNIQUE |
| **D — enforce in the writer** | **REFUTED as a substitute** | n/a — cannot be implemented as-is |

**A — make `telegram_accounts.user_id` unsigned. WORKS.**
`ALTER TABLE telegram_accounts MODIFY user_id BIGINT UNSIGNED NULL` succeeded on a parent
carrying a live `.id` FK; the six-shaped FK survived; the `NULL` bot row was preserved;
cascade through `.id` still worked (1 row → 0). Timed end to end with the `UNIQUE`:
`a_before 10:46:54.066904` → `a_after 10:46:54.215484` = **0.1486 s**.

Hazards, all measured:
- **A duplicate `user_id` blocks the `UNIQUE`**: `ERROR 1062 (23000): Duplicate entry '111'
  for key 'h3_parent.ta_user_id_unique'`. `user_id` carries **no** uniqueness today, so an
  existing install can hold duplicates. This is the one real gate on A — the migration must
  detect duplicates first, not discover them mid-`ALTER`.
- **A negative `user_id` fails the ALTER safely**: `ERROR 1264 (22003): Out of range value
  for column 'user_id' at row 1`, and the row was left **unchanged** (`-1001234567890`
  survived). Under `sql_mode=''` the same `ALTER` **silently clamps to 0**. The migration
  must therefore assert strict mode or pre-check for negatives — otherwise it destroys the
  credential mapping without erroring.
- **Repo precedent**: `->change()` appears **zero** times in `src/`, `tests/`, `bin/`. Four
  additive drift-fix migrations exist (`2026_09_14_000000_add_user_id_to_telegram_accounts_table.php`
  and three siblings), all of which **add** a column via `Schema::table`. So A is
  expressible — as a **new** additive migration, never as an in-place edit of the create
  migration, which would strand existing installs. It would be the first type-altering
  migration in the repo.

**B — make the 265 `tf_*.account_id` columns signed. REFUTED, not merely expensive.**
It cannot be applied to the tables that carry the 48 shipped `account_id`-leading mirror FKs:

```
ERROR 3780 (HY000): Referencing column 'account_id' and referenced column 'account_id'
in foreign key constraint 'tf_messages_media_message_fk' are incompatible.
```

A signed child against an unsigned parent gives the identical error. So B would have to
flip signs across the whole mirror — and it is expressible only as **265 separate,
non-atomic `ALTER` statements** (InnoDB implicit-commits each; a mid-run failure leaves the
schema half-migrated with no rollback). Timed on **empty** tables: 265 ALTERs = **23.35 s**,
a hard floor. On the real tables it is a full rebuild each, and the plan's own `:104`
notes `tf_messages` heading for 165M rows. B buys nothing A does not, at ~157× the cost
plus a broken constraint family.

**C1 — a real `user_id_key BIGINT UNSIGNED` maintained alongside `user_id`. Rejected: it
drifts.** A partial `UPDATE` left `user_id=300` beside `user_id_key=100` — silent drift,
and the FK target then stops identifying the tenant (the same Telegram id can appear under
two keys). Making it safe means a trigger or a double-write on every path: strictly more
machinery than A for a strictly weaker guarantee.

**C2 — a MySQL STORED generated column. WORKS, including `ON DELETE CASCADE`.**
Measured, not assumed:

```
=== C2.2 THE DECISIVE TEST: FK -> generated column WITH ON DELETE CASCADE ===   (accepted)
c2_cascade_fk   c2_child   c2_generated   NO ACTION   CASCADE
c2_upd_fk       c2_child3  c2_generated   CASCADE     CASCADE
```

A FK to a STORED generated column is accepted, a real engine row inserts, an orphan is
refused `ERROR 1452`, and a parent value change is refused `ERROR 1451` (correct RESTRICT).
`VIRTUAL` is refused outright: `ERROR 3733 (HY000): Foreign key 'c2_virtual_fk' uses virtual
column 'user_id_key' which is not supported.` `ON DELETE SET NULL` failed only on the
generic NOT-NULL-child rule (`ERROR 1830`), not on the generated-column rule.

**C2 carries one sharp trap, measured.** The **bare** form refuses a negative —
`ERROR 1264 (22003): Out of range value for column 'user_id_key' at row 1`. The **explicit
CAST** form silently wraps it, *even in strict mode*:

```
| id | user_id        | user_id_key          |
|  1 | -1001234567890 | 18446743072474983726 |
```

18446743072474983726 = 2^64 − 1001234567890. So C2 is safe **only** as
`user_id_key BIGINT UNSIGNED AS (user_id) STORED`, and must never be written as
`AS (CAST(user_id AS UNSIGNED))`.

**C2 is viable but not recommended**, because A reaches the same end with a plain,
already-modelled column and no generated-column semantics to reason about — and because the
carrier's whole purpose is to avoid touching `user_id`, which A touches on **one** table in
0.149 s. C2 is the fallback if A's duplicate-`user_id` gate proves unfixable.

**D — enforce the tenant in the writer. REFUTED as a substitute.** `fkClues` cannot do it,
and the reason is structural. `src/Schema/Mirror/MirrorFactWriter.php:606-613` builds it
**only** by string-matching a database violation:

```php
} catch (QueryException $e) {
    $message = $e->getMessage();
    if (str_contains($message, 'FOREIGN KEY') || str_contains($message, 'foreign key')) {
        $fkClues[] = "{$table}: FK constraint failed — {$message}";
```

`fkClues` is a **reactive ledger of failures the database already caught**. With no tenant
FK there is no SQLSTATE, so there is no clue, so an assertion reading `fkClues` has nothing
to assert on. It is strictly *downstream* of enforcement and can never replace it.

The other half of D — a hand-written assertion — is a real check but a strictly weaker one:
advisory rather than enforced, bypassable by any write path that skips the writer, and it
cannot be a hand-written assertion inside the writer as it stands, because
`MirrorFactWriter::write(ConnectionInterface $db, array $rows)` **has no tenant parameter**
and is never told which account a batch belongs to. Threading one through `write()`,
`placeRow()` and every caller is a real change, not an assertion. One narrow note in D's
favour: `indexSearchRow()` defaults the tenant with `(int) ($row['account_id'] ?? 0)`
(`MirrorFactWriter.php:1054`), so a missing `account_id` lands as tenant `0` — the FK would
catch that, and no code assertion currently does.

**Correction to the prior lane:** `PeerShapeTool` is **not** unverified. It is a real class
at `src/Schema/Eloquent/PeerShapeTool.php` with a real test at
`tests/Schema/Eloquent/PeerShapeToolTest.php` and further exercise in `tests/Pg/DeferredFkTest.php`
and `tests/Pg/FullMirrorPgTest.php`. It is, however, about **peer** shape, not the tenant, so
it does not bear on the tenant FK either way.

### What was decided

1. **Candidate A is the tenant-FK design**, executed as a NEW additive migration
   (`unsignedBigInteger('user_id')->nullable()->change()` + `UNIQUE(user_id)`), never as an
   in-place edit of `2026_09_09_000201` / `2026_09_14_000000`. The parent `ALTER` must land
   **before** any tenant FK; that order is forced (measured) and one-way.
2. **The gate on A is duplicate `user_id`**, which the current schema permits and the
   plan never mentions. Detect and resolve it explicitly.
3. **The six FKs are retargeted to `user_id`**, not dropped and not left. Measured, all three:
   *leave* refuses real engine rows (`ERROR 1452`); *drop* admits orphans (2 rows, one a
   fabricated tenant); *retarget* accepts the real row and refuses the orphan (`ERROR 1452`).
   Retarget is the only disposition that is both correct and enforced — and it depends on A,
   since it needs the unsigned parent.
4. **C2 (STORED generated column) is the recorded fallback** if (2) proves unfixable, with
   the bare-form-only rule attached.
5. **`tf_accounts` is the eventual target, not this cycle's.** `tf_accounts.id` is already
   `unsignedBigInteger` and its primary key, and its own migration says "One row per Telegram
   account_id — NOT auto-increment, **ids come from Telegram**"
   (`2026_09_22_000100_create_tf_accounts_table.php:12,25`). That is exactly the unsigned
   Telegram-id carrier A hand-rolls. **But it is not usable as an FK target today: nothing
   in `src/` ever creates a `TfAccount` row.** Every `TfAccount::` reference in `src/` is a
   read (`DaemonCommand.php:400` `query()`, `Teleframe.php:450` `whereKey()`) or a constant;
   `AccountsController` writes `TelegramAccount`, never `TfAccount`; and neither
   `BackfillCommand` nor `Bus\IngestConsumer` touches the table at all. `AccountLifecycleObserver`
   hooks `TfAccount`'s *own* Eloquent lifecycle, so it reacts to rows a host wrote — it does
   not populate them. Targeting `tf_accounts(id)` today would refuse legitimate mirror rows
   on any install whose host has not populated the registry by hand. Closing that gap (making
   the vault write through to `tf_accounts`) is the real work, and it is far smaller than 265
   `ALTER`s.

**Recommended order of work:** retarget the six (urgent, small) → then A → then the 259
remaining tenant FKs as the plan already sequences them.

### Why A beats the alternatives

A changes **one** column on **one** small table, keeps the plan's stated semantics (target
the Telegram id, no data movement on the mirror side), needs no new table, no trigger, no
generated-column semantics, and no change to the 265 already-correct unsigned child columns.
It is the only candidate that costs less than a second and leaves the 48 shipped `tf_*`-parent
FKs untouched. B is refuted outright, C1 drifts, C2 is a heavier route to the same end, and D
is downstream of the thing it would replace.

### Urgency: Blocker 2 outranks the missing 265

**The six broken FKs are more urgent than the 265 absent ones, and the plan has this
backwards.** An absent constraint is a missing safety net. A *wrong* constraint is an active
hazard: on any host that turns `PRAGMA foreign_keys` on — which the plan itself mandates at
`:104` — those six tables **refuse every real engine row**. That is not a gap in coverage, it
is the ingest path failing, and it fails at the first write. It also means Phase 1 as written
would build 259 new constraints on a schema that already contains six booby-traps, and any
host that adopts the plan's own pragma recommendation trips them immediately. The plan spends
Phase 0 on reconciling the tenant identity and never notices that the reconciliation it
declares is already half-present and half-wrong.

### What evidence would make this decision wrong

- **If `telegram_accounts.user_id` is ever legitimately negative or non-unique**, A is
  wrong and C2 (bare STORED form) becomes the answer. This is the falsifier to test first.
- **If the engine ever starts writing the app row id** into `tf_*.account_id`, both A and the
  retarget are backwards and the six shipped FKs were right. The four citations above are
  what refute it; if `MirrorIngesterFactory.php:160` ever changes to a vault row id, re-decide.
- **If bot accounts legitimately carry a `NULL` `user_id` and still write mirror rows**, then
  a NOT NULL `tf_*.account_id` can never reference them and the tenant model is wrong
  upstream. Measured: two `NULL`-tenant rows coexist under `UNIQUE(user_id)` and deleting one
  does not touch the children — so the FK is safe — but the plan's own Phase 0 risk note
  ("bot and non-user account types may carry a null `user_id`") is still **unresolved** and
  this decision does not settle it.
- **If a host populates `tf_accounts` reliably**, target `tf_accounts(id)` instead and skip A
  entirely. Re-measure by grepping for a `TfAccount` write path, not a read.
- **Any change to the 34 migrations, the 270 tables, or the 55 constraints** makes every
  count in this entry stale. Re-run the probes; do not adjust these numbers by hand.

### Corrections to the plan's own figures

- The plan says **266** `tf_*` tables carry `account_id`. Measured: **265** do.
  `tf_accounts` has none — its own primary key *is* the Telegram id
  (`2026_09_22_000100_create_tf_accounts_table.php:25`). 267 tables carry `account_id`
  in total, the other two being `tg_update_routing` and `tl_user_bindings`.
- Only **211** `account_id` columns are declared directly as `unsignedBigInteger('account_id')`
  in the curated dial; the remaining tables in the 265 receive the column by another route.
  Any generator that keys off the literal string will under-count.
- The plan's tenant-identity section never states that Telegram user ids are non-negative,
  which Candidate A depends on, and never mentions that `user_id` currently lacks a
  `UNIQUE` — which is the actual gate on A.

### Provenance of the numbers

Measured 2026-10-04 against `main` at `3f258a83`. Engine: MySQL
`8.4.11-0ubuntu0.26.04.1`, `sql_mode` =
`ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION`,
default engine InnoDB. All DDL ran in **throwaway databases named `tf_scratch_*`**, all
eleven of which were dropped afterwards; the `teleframe` database was never opened, written
to, or migrated. Probes live outside the repo tree at
`/tmp/codeg-acp/2052-eee7bf6a/opencode/probes/`:

| probe | what it measures |
| --- | --- |
| `p1_blocker1.sql` | Blocker 1, the shipped shapes as-is |
| `p1c_control.sql` | the unsigned-parent control, end to end |
| `p2_blocker2.sql` | Blocker 2 and all three dispositions |
| `p3_candidate_a.sql`, `p3b_candidate_a_hazards.sql` | Candidate A and its hazards |
| `p4_candidate_b.sql` | Candidate B against a shipped FK |
| `p10_candidate_c.sql` | Candidate C1/C2, generated-column rules |
| `p5`–`p9` (PHP) | the 270/266/265/211/55/54/48/6 counts via `ShippedStoreSchema` |
| `cost_b.sql` | the 265-ALTER cost measurement |

No Telegram endpoint was contacted, no `.env` was read, no credential value was printed,
and nothing under `src/` was edited. This entry is a decision; the implementing lane comes
after it.

---

## D-006 — `inserted` counts STATEMENTS PLACED, not rows held. It cannot detect an overwrite.

**Date:** 2026-10-04 · **Decided by:** orchestrator (L0), from a lane's measurement
**Impact: repo-wide, and it is why a whole class of data loss shipped green.**

Measured on the reverted `tf_message_actions` key: the same message id under two
peers, written twice, returns `inserted=2` with **empty** `fkClues` and
**empty** `unmappedClues`, while the table holds **one** row and the first title is
gone. `inserted` counts statements placed, so an overwrite reads as a success.

**CORRECTION (added after independent verification):** the sentence this entry
originally carried here — "every caller that advances a watermark or emits an
event on `inserted` is therefore advancing on a write that may have destroyed a
row" — was **FALSE**, and is retracted.

Verified by an independent lane that never wrote the code: `IngestGateCommand.php:221`
sets `$holds` from `$failed`, the four clue buckets, and the watermark `put()` at
`:241`/`:254` reads those buckets too. **No caller advances a cursor on `inserted`
on any path.** The only action taken on it is `MirrorUpdateIngester.php:86`, which
gates an `UpdateStored` emit on `inserted > 0` — and that emit asserts "a statement
was placed", which is **true**: the row *is* held, carrying the latest value. Turning
`inserted` into a row count would emit *fewer* events for work that did happen, which
is strictly worse.

So the real finding is narrower and sharper than first written: **`inserted` is a
misleading name, not a misleading number.** Nothing is corrupted by it today because
nothing trusts it for progress. The hazard is prospective — the docblock claimed
`inserted` was "what callers advance a watermark and emit an event on", and that
sentence is what would have licensed the next agent to wire one up.

That docblock is now corrected at `MirrorFactWriter.php:519-566`, with the
measurement and its limits.

**Consequence for every gate written since:** a test that asserts `inserted` is
asserting something that cannot fail for this class of defect. The bite tests added
today assert **row count**, never the counter. `MessageActionPeerScopeBiteTest` does
this deliberately and says so.

**What would make this wrong:** if some caller already re-counts rows rather than
trusting `inserted`. Not established — treat every `inserted` consumer as suspect
until checked.

## D-007 — the DDL/resolver column contract is unenforced, and four tables violate it

**Date:** 2026-10-04 · **Decided by:** orchestrator (L0), from a full audit of all 401 resolved tables

Auditing every resolved table against the **executed** dial found the resolver
emits a column the DDL does not declare. `MirrorFactWriter::write()` strips it as
unmapped, and the row is then declined by the sibling column's NOT NULL — so the
row is **dropped twice**, silently, with a clue that describes only the first
cause.

Four violations, one now fixed:

| table | divergence | state |
| --- | --- | --- |
| `tf_saved_star_gifts_collection_id` | DDL said `collection_id`, resolver emits `value` | **fixed** (`c99af7e0`) — 0 rows stored before |
| `tf_saved_star_gifts_gift` | missing `availability_issued`, `host_id_type`, `host_id_id` | open |
| `tf_stars_transactions_stargift` | same three columns | open |
| `tf_messages_replies` | missing `recent_repliers_type/id` | open |
| `tf_todo_lists_title` | missing `text` | open — and `c3bb84f9` claims to have fixed this exact species |

**The generalisable rule, now binding:** a shipped column set is a CONTRACT with
`MirrorTableResolver`'s output, and nothing enforced it. Commit `c3bb84f9` fixed
one instance of this species by hand and its own docblock asserts the pass was
complete — **it was not**, and the same sweep that found it also found four more.
**A hand-fixed instance is evidence the sweep was incomplete, never evidence the
sweep was thorough.** The gate added today (`ScalarVectorChildColumnMatchesShippedDdlTest`)
is written generically over every root's direct children for exactly this reason:
a test named at the table that was just fixed would have caught only that table.

## D-008 — an audit lane correctly reported "not mine" instead of widening scope

Four divergences were found; only one sat in the lane's owned file. The lane fixed
one, reported three, and named the file each belongs to. It also flagged that two
files outside its list had to move or the fix would ship red, and said so plainly
rather than quietly editing them.

That is the behaviour the level contract asks for, and it is worth recording
because the alternative — fixing all four — would have put one agent across four
migrations while another lane was editing two of them.

---

## D-009 — D-007 is CLOSED: the DDL/resolver column contract now has a gate, and the gate is GREEN

**Date:** 2026-10-04 · **Decided by:** orchestrator (L0)
**Closes:** D-007. Gate: `tests/Schema/Mirror/ResolvedColumnsMatchShippedDdlTest.php` → **OK (4 tests, 200 assertions)**, from **86 divergences**.

The journey is the lesson, and it is worth recording because **every step of it was a claim I got wrong before measurement caught it:**

| step | what I claimed | what was measured |
| --- | --- | --- |
| D-007 | 5 tables, missing columns | **9** columns missing, **27** DDL-only, **50** type — **86** total, **3 kinds** |
| fix wave | "all 100 are one pattern from `factKey()`" | **wrong on three counts.** 34 resolver-wrong / 16 DDL-wrong — **opposite fixes**; 8 more come from two inline copies, not `factKey()` |
| `tf_message_entities` | "every entity collapses to one row, silently" | **the table is never written at all**, with **populated** `fkClues`. Its data is stored correctly in `tf_messages_entities` at `position` 0,1,2. **Deleted**, not repaired |

**The 34/16 split is the whole point.** `makeChildPkCols()` hardcoded `BigInt` for a child's copy of a parent key, so a child of a **string**-keyed parent contradicted its own parent. The wire is unambiguous (`starsTransaction.id:string`, `starsSubscription.id:string`, `botInlineResult.id:string`, `businessChatLink.link:string`), so the **resolver** was wrong for those 34 — fixed in `0aeeafc6`. For 16 `tf_saved_star_gifts_*` children the parent key really is `long`, so the **DDL** was wrong — fixed in `e3b601ea` by a **new migration**, because `200040` ships in v1.3.0/1/2 and editing it in place would strand every install.

## D-010 — a hand-fixed instance is evidence the sweep was INCOMPLETE, never that it was thorough

**Date:** 2026-10-04 · **Decided by:** orchestrator (L0)

Three separate passes fixed instances of the same defect class, and each pass **believed it was complete**:

- `737d095d` fixed `tf_message_medias`, and its own header note called the keying settled.
- `32b3c760` fixed `tf_message_actions` in the same shape.
- `tf_message_entities` — the same synthetic-parent-link key, in the same migration, sitting **between** the two — was in neither pass.

**The generalisable rule, now binding on this repo: a test named at the table you just fixed catches only that table.** `c3bb84f9` fixed one species of resolver/DDL column mismatch by hand and asserted the pass was done; the generic gate written afterwards found **86** instances across three kinds, including the very species it had fixed. **A gate's coverage must be a property of the gate, not of the incident that prompted it.**

Corollary that cost real time: the generic gate's own first version shipped a **false measurement** (`DDL_ONLY_COLUMNS = []` when the true count was 27), which would have made it fail on the 28th such column and pass on the 27 real ones. It also has a documented **vacuity incident** in its own history — an `in_array` over values instead of keys turned 14 real divergences green. **A gate that has never been observed failing for the right reason is not a gate.**

## D-011 — a lane that refuses a wrong premise is worth more than one that obeys

**Date:** 2026-10-04 · **Decided by:** orchestrator (L0)

I briefed a lane that `tf_message_entities` silently destroyed formatting entities on ordinary traffic, with empty clue buckets, and told it to write a bite test. It **stopped before writing code** and reported that the premise was wrong in every particular: the table is never written, the drop is loud, the data lives correctly elsewhere, and **the prescribed fix could not work** — `scoped_by` is refused by the catalog and `position` is minted only for vector children.

It also proved a point I had asserted wrongly: I based "silent, empty clue buckets" on a test that **hand-builds rows the shipped decomposer never emits**. Two docblocks had been claiming ordinary-traffic destruction on that basis.

**An agent that pushes back with a reproduction is producing the most valuable output available.** The alternative — a bite test green against a defect that cannot fire — is the exact failure this repo keeps punishing, and it is cheaper to catch now than after it is trusted. The same discipline appeared in a sibling lane that reverted a half-applied refactor rather than leaving it coherent-looking, and in another that discarded its own speculative composition claim and restated only what it measured.

---

## D-012 — a generated file regenerated in a DIRTY tree encodes uncommitted work

**Date:** 2026-10-04 · **Decided by:** orchestrator (L0), after a near-miss
**Fix shipped:** `23dd64e5`

The independent verifier found a red gate on **committed HEAD**:
`RelationGraphIsCurrentTest` failed because the committed graph was stamped
`df2333e9` while HEAD had moved to `f26f7728`. Real defect, worth fixing.

**The near-miss, which is the point.** Running
`php bin/generate-relation-graph.php` in the main worktree produced:

```
wrote docs/schema/mirror-relation-graph.md at commit e3b601ea
  tables 270 (tf_ 266) · with FK 265 · without FK 1 · constraints 313
```

**`with FK 265`** — against **53** for the committed schema. The cause: a
concurrent lane had an **untracked** migration on disk
(`2026_10_04_000700_add_tenant_foreign_keys_to_mirror_tables.php`) adding 212
foreign keys that were never committed. Regenerating in that tree would have
**committed another lane's unfinished work inside a generated file** — where it
is invisible to review, because generated files are not read.

**The rule, now binding: a generated artifact must be regenerated from a CLEAN tree at the commit being stamped.** Concretely, either park every untracked and unstaged input first, or generate in a `git worktree` of the target commit. `git status --short` showing anything other than the file you are about to regenerate is a stop signal.

**Two supporting rules this produced:**

1. **A stale generated stamp is a red gate, and the fix is as cheap as the detection** — one command. It sat unnoticed only because every prior run of that test happened in a tree where a lane had already regenerated over the top of it.
2. **Verify the baseline by parking other lanes' work, not by reading their edits.** `git stash push --include-untracked`, run the suite, `git stash pop`. That produced the clean number this record quotes — **697 tests, 25160 assertions, 2 skipped, 0 failures on committed HEAD** — which no amount of reading a dirty tree could have established.

---

## D-013 — the verifier's verdict was ANOTHER-PLAN-NEEDED, and two commit messages are wrong

**Date:** 2026-10-04 · **Decided by:** orchestrator (L0)
**Verdict:** `DONE-AS-INTENDED` on the engineering, **ANOTHER-PLAN-NEEDED** on the record.

An independent lane — which wrote none of it — reproduced the overwrite on the
shipped DDL, falsified all four gates, and checked every commit message against its
own diff. Its substantive findings hold:

- **The thesis is true.** Write #1 fresh → `inserted=1`, 1 row. Write #2, same key
  differing value → `inserted=1`, still 1 row, the first fact **destroyed**, all four
  buckets empty, and `$r1 == $r2` — **the overwrite is byte-indistinguishable from
  the insert.** Three facts / one shipped key → `inserted=3`, 1 row, no clue.
- **All four gates genuinely bite**: docblock re-injection fails; a bogus
  `DDL_ONLY_COLUMNS` entry fails; reverting `childColumns()` to hardcoded `BigInt`
  produces **exactly 34** failures; holding the 3 migrations aside gives **exactly 9**;
  holding the retype aside gives **exactly 16**. Every number in the messages that
  mattered was reproduced.
- **"NO ASSERTION WEAKENED" is substantively true** — only failure-message text,
  docblocks, and an import refactor changed; assertion *values* are untouched.
- **The docblock narrowing did not overcorrect** — the lesson ("two facts destroyed",
  "indistinguishable from a fresh insert") survives intact, correctly scoped to
  hand-built rows rather than claimed for ordinary traffic.
- **Gate counts at `cf0a7666`**: 697 tests / 25160 assertions / **0 failures** / 2 skipped;
  142 / 656 / 0 failures; phpstan no errors.

### Two commit messages assert things their diffs do not do

1. **`5c02b9e0`** — two lies. (a) It claims a rename `inserted` → `placed`; the word
   `placed` appears **nowhere** in `src/` or `tests/`, `MirrorFactWriter.php:813` is
   still `'inserted' => $inserted`, and `:570` is still `inserted: int`. Only console
   *labels* changed. (b) It claims "five call sites used to advance cursors" — which
   **its own tail refutes** ("No caller does, on any path"). The message contradicts
   itself.
2. **`0aeeafc6`** — quotes "698 tables / 927 cols" as its pre-fix baseline. An
   independent walk gives **401 / 626**. The destructive figure that matters (**34**)
   *was* reproduced; the historical baseline was not, and its methodology is unstated.

### Why they are recorded rather than rewritten

Both commits are **unpushed** and on no remote, so amending is technically possible.
It was still rejected: `5c02b9e0` has **24 commits stacked on it**, the worktree is
shared with live lanes, and rewriting 25 commits to correct two prose paragraphs trades
a durable, greppable, zero-risk record for a rebase that can lose another lane's work.
The **code is correct** in both cases; only the prose around it is wrong.

So the correction lives here, naming both SHAs — which is strictly more findable than
a commit message, because `git log` is read far less often than the decision record.

**The rule this adds: a commit message is not evidence.** It is a claim about a diff,
written by the same agent that wrote the diff, and it is never checked unless someone
is paid to check it. That is exactly why this repo keeps a decisions file at all.
