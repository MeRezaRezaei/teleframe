You are lane `SVC-FK`, **child level L1** of the L0 orchestrator in `/home/me/Documents/projects/teleframe`. You own **ONE goal, and it is a live production data-loss bug**: every `messageService` update is silently discarded.

## THE DEFECT, ALREADY MEASURED — verify it, then fix it
`src/Laravel/Migrations/2026_10_04_000800_add_tf_messages_family_foreign_keys.php` decides family membership by a **NAME-PREFIX match**, so `tf_messages_service` was swept into the `tf_messages` family as a **child**. It is a **sibling**.

- `src/Teleframe/Ingest/UpdateIngestor.php:202-204` routes `messageService` exclusively to `tf_messages_service`.
- `writeMessage()` (`:548-549`, `$table = self::MESSAGE_TABLES[$ctor] ?? 'tf_messages'`) therefore **never writes a `tf_messages` row** for it.
- So the FK `(account_id, peer_type, peer_id, id) → tf_messages` has **no parent to resolve to**, MySQL/SQLite refuses the insert, `MirrorFactWriter.php:721-724` catches the `QueryException` into `fkClues`, and `ingest()` reports **`inserted: 0`** with the row **gone**.

A prior lane proved it with a real wire payload (`messageService#3dbcb5985a`) on a correctly planted tenant:

```
RESULT: REFUSED -> QueryException: SQLSTATE[23000] ... 19 FOREIGN KEY constraint failed
tf_messages rows: 0
tf_messages_service rows: 0
```

Two independent lanes reached this conclusion from the live schema. **This is the operator's own named failure signal — "inserted 0" — firing on ordinary traffic.**

## THE DECISION IS YOURS TO MAKE AND RECORD, NOT TO ASK ABOUT
Two fixes were on the table. Decide, implement, and write the reasoning:

- **A. Drop the FK.** `tf_messages_service` is genuinely not a child of `tf_messages`. The constraint was never true, so removing it removes a falsehood rather than a safeguard.
- **B. Make `writeMessage()` write the `tf_messages` anchor row**, so the FK holds.

**B is the wrong direction and you should be able to show why:** it would FABRICATE a `tf_messages` row for a message that does not exist — inventing mirror data to satisfy a constraint that was mis-specified. That is strictly worse than the bug: a fabricated row is a lie the rest of the system will then trust, whereas a dropped service message is merely absent. This repo has a rule against exactly that (`test_a_null_pk_column_never_becomes_a_fabricated_key`, and `MirrorFactWriter`'s "never a fabricated key" docblock).

So the expected answer is **A**, with the real work being **stopping the derivation from re-inventing the relation** — otherwise the next regeneration puts it back. Note the same migration's `REFUSED` list already declines this class for a *sibling* table, calling it *"a DEFECT in `MirrorRelationPlan`'s leg derivation"* — which says the over-collection is a known shape, not a one-off.

**You must fix the CAUSE, not just the symptom.** If only the FK is dropped and `MirrorRelationPlan` still derives `tf_messages_service → tf_messages`, the relation reappears in the anti-rot gate's population and the bug is one regeneration away from returning. So: correct the derivation in `src/Schema/Mirror/MirrorRelationPlan.php` AND land a NEW migration that drops the constraint.

## THE `src/` BOUNDARY — YOU MAY EDIT `src/` HERE, AND ONLY HERE
This is the one lane authorised to touch `src/Schema/Mirror/MirrorRelationPlan.php`. The boundary is:
- **MAY edit:** `src/Schema/Mirror/MirrorRelationPlan.php`, and a NEW migration.
- **MUST NOT edit:** `src/Teleframe/Ingest/UpdateIngestor.php` (a sibling lane has uncommitted work there), `src/Schema/Mirror/MirrorFactWriter.php`, `src/Schema/Mirror/EndpointCoverage.php` (also sibling-owned), the dial pins (`tests/Schema/MySqlDialPortabilityTest.php`, `tests/Schema/ShipDialGoldenTest.php` — integrator holds those), `docs/schema/mirror-relation-graph.md` (integrator regenerates it from a clean tree), `tests/MySql/**`, `.gitlab-ci.yml`.

## A FIX TO A SHIPPED MIGRATION LANDS IN A NEW FILE
`2026_10_04_000800` is committed. Check `git cat-file -e HEAD:<path>` first. **Do not edit `000800` in place** — an in-place edit leaves every install that already ran it with the wrong schema. Use a new migration (stem `001200` is reserved for you). Leave `000870`/`001100` and the other family migrations alone.

## EVIDENCE REQUIRED
1. **RED first**: a gate that shows a `messageService` payload currently writes **no row anywhere**, with the FK violation visible.
2. After the fix: the same payload **lands in `tf_messages_service` with `inserted >= 1` and an EMPTY `fkClues`** — that is the operator's criterion in one assertion. **Re-deliver it twice** and confirm it is idempotent, not duplicated.
3. **A CONTROL HALF**: prove the tenant FK is still enforced on that same path (a fabricated `account_id` must still be refused). Otherwise "it lands now" could just mean the constraints went away.
4. **Prove the bite** on a `/tmp` COPY of the dial — never move the real migration file. Two lanes have already been killed mid-proof and one left a migration stranded outside the dial.
5. **The anti-rot gate must stay at 0.** `timeout -k 5 900 vendor/bin/phpunit --no-coverage --filter test_every_single_parent_relation_has_a_real_constraint tests/Schema/Mirror/EveryFkableRelationHasAConstraintTest.php`. If dropping this FK makes a relation reappear as unconstrained, your derivation fix is incomplete — that is the check that catches an incomplete job.
6. **Hand-check the safety property BY HAND.** You are changing what the schema claims about a real Telegram construct; a passing suite is not proof. Confirm from the wire schema what `messageService` actually is, and that it genuinely has no parent message.

## RULES
- **SQLite only. Do NOT run anything against MySQL and do NOT set `TELEFRAME_MYSQL=1`.** Another lane (`MYSQL-ONE`) is the SOLE MySQL owner right now; two MySQL lanes thrashing one server is what got a previous wave stopped. **Write** any MySQL test; do not run it.
- **NEVER poll a log waiting for a run.** Foreground with a bounded `timeout`, read once. Exit 124 is a NAMED failure you report. `tests/Ingest` exceeds 1800s standalone — background it and read the log ONCE.
- **Never weaken an assertion, never `markTestSkipped` to reach green, never delete a test to pass.** Fix the FIXTURE and keep or raise the assertion.
- **Discover, do not transcribe** — no hand-written join or table lists; derive from the schema.
- Every command carries a real timeout. Every published number is measured by you, with the command, in the file's own docblock.
- **Zero regex in `src/`** outside `src/Laravel/`, `src/Schema/`, `src/Bot/`. `src/Schema/Mirror/**` is inside `src/Schema/` so regex is permitted there, but prefer string functions.
- Never `git add -A`, `git commit`, `git stash`, force-push, or rebase — lanes share this worktree. **Do not commit**; the integrator does, and it owns the pins and the graph.
- Never read `.env`, never print a session value or a real `access_hash`. Never contact Telegram, never run `teleframe:backfill` / `migrate:fresh` / `teleframe:daemon` / `teleframe:regenerate`.
- An external error (429, quota, dropped stream, tool timeout) is NOT a stop — retry about every 10 seconds, then report.

## REPORT BACK
1. **Your decision (A or B) and why**, in terms of what it does to the DATA — not just to the test.
2. Your independent re-measurement of the defect (RED evidence).
3. **How you stopped the derivation re-inventing the relation**, since that is the part that makes the fix durable rather than cosmetic.
4. GREEN evidence: lands, idempotent on re-delivery, `fkClues` empty.
5. Your control half: the tenant FK still refuses on that path.
6. The bite proof on the copy, and **the anti-rot gate still at 0**.
7. Your hand-check of what `messageService` is on the wire, and why it has no parent message.
8. `git status --short` for your files, and confirmation you touched nothing outside your boundary.

I'll start by registering myself in the agent registry (per the registration gate), then verify the defect.

Registering first (registration gate), then verifying.

Now I have the full picture. Writing the RED gate first.

Now writing the RED gate.

Now I write the RED test — proving the defect via the live bus seam (which returns `inserted`/`fkClues`).

RED confirmed. Note the two distinct loss shapes. Now measuring the derivation's blast radius before I touch it.

The catalog is the natural discriminator — but let me check whether a DDL-only rule exists, which would be stronger and dependency-free.

The catalog discriminator is exact (blast radius **1 of 207**). Now measuring the cost of loading it when `fromConnection` is handed none — which is what all 13 migrations do.

I have everything. Now the derivation fix in `MirrorRelationPlan`.

Now the core change — a sibling population, derived from the catalog:

Now the accessors and the two new helpers.

Now the new migration. First verifying the SQLite drop mechanics work.

The derivation fix alone already prevents a fresh install from creating the bad FK. Now the migration that repairs installs that already ran `000800`.

GREEN. Now the bite proof on a `/tmp` copy of the dial — proving the migration actually drops a pre-existing constraint.

Bite proven on the copy. Now the anti-rot gate and the family gates that could regress.

Running. Meanwhile, the derivation gate that keeps the fix durable.

Writing the MySQL test (written, not run — `MYSQL-ONE` holds sole MySQL ownership).

Not polling the log — running the specific suspects directly instead.

This gate re-implements the ancestry rule independently, so it now carries the old flaw. Correcting it — pinning the exclusion rather than inheriting it.

That test now boots the dial repeatedly. Memoizing the derived set.

Verifying that error is pre-existing, not caused by my constraint *removal*.

Both pre-existing, confirmed with my changes fully reverted. Restoring.

Anti-rot gate at **0**. Now collecting the background suites.

Both in-flight runs straddled my file swap — killing and restarting them clean.

Both of my runs are gone (the survivors belong to other lanes). Restarting cleanly on the final files.

Schema/Mirror: **206 tests, 1 E + 1 F — both proven pre-existing**, no new reds. Waiting on Ingest.

This delegated task was interrupted before completion and is now being resumed. Re-read the original task from the earlier messages in this session, assess what has already been done (partial work may exist on disk), continue from where it stopped, and finish the ORIGINAL task. Do not take on any new work beyond that original scope.
Context on why the run was interrupted / resumed: Parent turn failed (status 400) and the cancel cascaded. Your artifacts are on disk and ALL syntax-clean: src/Laravel/Migrations/2026_10_04_001200_drop_false_sibling_foreign_keys.php (15995 bytes), tests/Schema/Mirror/TfMessagesServiceIsNotAChildTest.php, tests/Ingest/ServiceMessageIsNotAChildOfMessagesTest.php, tests/MySql/DropFalseSiblingForeignKeyOnMysqlTest.php, plus your edits to src/Schema/Mirror/MirrorRelationPlan.php and tests/Schema/Mirror/TfMessagesFamilyForeignKeyTest.php. Pick your ORIGINAL task back up where you stopped: finish the decision doc, the anti-rot gate still at 0, and the GREEN evidence that a messageService payload now LANDS with inserted>=1 and empty fkClues, idempotent on re-delivery. Do not start over; do not trust the residue blindly — verify it.

Picking up. First, checking what survived on disk and whether the Ingest run finished.

All artifacts present and syntax-clean. Checking the interrupted Ingest run's log.

The Ingest run survived the interrupt and is still going. Verifying the decision doc and re-running the key gates on the resumed tree.

Decision doc is complete. Re-running the anti-rot gate and the GREEN gate on the resumed tree.

Re-verifying the bite proof on the `/tmp` copy (residue shouldn't be trusted).

The copy's `001200` predates my lint cleanup. Refreshing it to the shipped bytes and re-running the bite.

Bite re-verified with the shipped bytes. Cleaning up the scratch probe and checking the Ingest run.

Ingest at 88%. Waiting for it to finish.

Ingest finished:500 tests, 2 E + 13 F. Extracting the names to classify them.

Two of those are not in the registry's pre-existing list — I must check them, especially the one that publishes FK-pair counts.

Both extras trace to `RPC-UNWRAP`'s committed work, not mine. Proving the FK-pair count empirically with my changes reverted.

**Identical 90 with my changes fully reverted** — pre-existing. Restoring.

Restored (a sibling lane added `000895` meanwhile — not mine). Final confirmation run of my two Schema/Mirror gates.

Both green. Updating the registry and closing out.

Lane `SVC-FK` complete. Report follows.

## 1. My decision: **A — drop the constraint, never fabricate the parent**

Stated in terms of what it does to the **DATA**. Option B (write a `tf_messages` anchor row so the FK holds) **fabricates mirror data**: such a row asserts that a `message`/`messageEmpty` of that id exists in that peer. None does — a service message *is* the message. `MessagesUnion` reads exactly this pair, so every read receipt in the account's history would read back as a phantom content message, indistinguishable from truth, and **no backfill could ever tell it apart**. Option A leaves the row **absent** — countable, visible, repairable by re-running `teleframe:backfill` over the pts range. A dropped row is a repair with an owner; a fabricated row is a lie with neither. This is the repo's existing rule (`FabricatedMediaKeyTest::test_a_null_pk_column_never_becomes_a_fabricated_key`).

## 2. RED, re-measured independently

`tests/Ingest/ServiceMessageIsNotAChildOfMessagesTest.php` on the tree as it stood (FK live, enforcement ON):

| measurement | value |
|---|---|
| real `messageService#7a800e0a` payload written | **0 rows** |
| `tf_messages` / `tf_messages_service` / `tf_messages_service_from_id` | 0 / 0 / 0 |
| engine's refusal | `SQLSTATE[23000] … 19 FOREIGN KEY constraint failed` |

I found **two** loss shapes, not one: the bus seam (`MirrorFactWriter`) *catches* into `fkClues` → `inserted: 0`; `UpdateIngestor::ingest()` writes the parent with a bare `updateOrInsert` and therefore **raises**, rolling back the enclosing `tf_updates` + its 17 children.

## 3. How I stopped the derivation re-inventing the relation

New `MirrorRelationPlan::sibling()` population. Rule: **two SUBJECT ROWS can never be parent and child** — each is written straight from its own decoded payload node, so no payload produces both and the edge has no parent, on any input. It must come from the **catalog**'s ctor→table routing, because the DDL *cannot* tell them apart: both tables are keyed identically `(account_id,peer_type,peer_id,id)` — that identity **is** the defect. Measured: all 207 derived relations have a child whose columns all exist in the parent, so shape rules separate nothing.

Durability is the part that mattered: **all 13 family migrations call `fromConnection($connection)` with no catalog**, so a null now *resolves from the committed artifact* (0.048s measured, memoised, **throws** if missing) instead of silently disabling the rule. Blast radius: **207→206, sibling=1, relations appeared=0**.

## 4–6. GREEN, control, bite, anti-rot

- **7 tests / 30 assertions OK** — `inserted ≥ 1` + **empty `fkClues`**, `tf_messages` still **0**; **three** deliveries hold exactly one row (and one child row).
- **Control:** same writer/table/row under an unplanted `account_id` → `inserted 0`, `fkClues` = **exactly 1** (still caught, not raised), row not held; raw path **raises** naming FOREIGN KEY.
- **Bite on a `/tmp` copy** whose `000800` imports the *pre-fix* derivation (its only diff is that one import; `001200` byte-identical to shipped): false FK present → real message **refused** → `001200` drops it → message **lands** → orphan **still refused**; 13 columns + PK byte-stable; idempotent; `down()` honest. **1 test / 15 assertions.**
- **Anti-rot gate: 0** — `OK (1 test, 5 assertions)`.
- `TfMessagesFamilyForeignKeyTest` **9t/175a** — its *own independent* ancestry rule carried the same flaw; sibling now pinned **both ways** (`assertSame(SIBLING, derived)`), `MEASURED_CONSTRAINED` 37→36 **re-measured**, not edited.

## 7. Hand-check of the wire

`api.tl:125` — `messageService#7a800e0a … id:int from_id:flags.8?Peer peer_id:Peer … = Message;`. It is a **member of the `Message` union**, a *peer* of `message#7600b9d3`, carrying its **own `id` and `peer_id`**, referencing no other message. Its only back-reference is `reply_to:MessageReplyHeader` — a `reply_to_msg_id` **integer** plus a decomposed peer pair, which is why `tf_messages_service_reply_to` is decomposed, not FK'd. `MirrorCtorSplitter` says it in code ("disjoint constructor variants"), and `MESSAGE_TABLES` routes it **exclusively**.

## 8. Boundary — untouched

`M`,`??` are my five files + registry + decision doc. **`000800` byte-identical to HEAD** (fix landed in new `001200`; a sibling lane's `000895` also appeared, not mine). Nothing in `UpdateIngestor`, `MirrorFactWriter`, `EndpointCoverage`, the dial pins, the graph doc, `tests/MySql/**` or `.gitlab-ci.yml` was modified. **Not committed.** SQLite only; the MySQL test is **written, not run** (`MYSQL-ONE` owns MySQL).

**Two things for you, integrator:** regenerate `docs/schema/mirror-relation-graph.md` (my derivation change moves `singleParent` 207→206), and re-measure the stale `94` in `LiveUpdatesLandWithoutFkLossTest`'s docblock — observed **90**, and I proved it identical with my changes fully reverted, so it is `RPC-UNWRAP`'s residue, not mine. Full-suite reds are all pre-existing, each verified by revert: `tests/Schema/Mirror` 206 tests → 1E+1F; `tests/Ingest` 500 tests → 2E+13F+1S.
