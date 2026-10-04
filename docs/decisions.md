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
