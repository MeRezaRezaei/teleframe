You are lane `NULLFK-DEFERRED`, **child level L2** of lane NULL-FK (L1) in /home/me/Documents/projects/teleframe.

## YOUR EXACT NARROW TASK
For EACH deliberately-unconstrained reference in the mirror, decide: **is its stated excuse still true after a FULL Telegram history ingest?** If the excuse is stale, it is a defect.

Report back ONLY your analysis. Do not write any file. Your entire output is your final report text.

## BACKGROUND — THE OPERATOR'S WORDS, WHICH ARE THE SPEC
> "if we have added all telegram history whatever new update has the previous related data and **we dont need null fk**"
> "it cant ingest because of fk instead of null fk"
> "whatever comes to the system cant be a **surprise of relational data** but we have all of them in advance"

So: after a FULL history ingest, every relation SHOULD have its parent present. A reference that is not FK-constrained on the excuse "the row may be mirror-id or not yet mirrored" is only acceptable if "not yet mirrored" can still genuinely happen after a full ingest. If it cannot, the excuse is STALE and the reference should be constrained.

## THE REFERENCES TO ANALYZE
`src/Laravel/Migrations/2026_09_14_299999_create_tf_foreign_keys.php` has a docblock section titled "Deliberately NOT declared here". Read it (around lines 46-62). It names:
  - the polymorphic `peer_type`/`peer_id` pair on `tf_messages` and `tf_dialogs`
  - `tf_messages_media` → `tf_documents` / `tf_photos`
  - `tf_updates_message` / `tf_updates_messages` `.message_id`
  - the stars `msg_id` refs
Each carries a stated reason. Your job is to judge each reason against the operator's spec.

## FOR EACH, ANSWER
- Location (file:line or table.column).
- The stated excuse, quoted.
- Is it STILL TRUE after a full history ingest? YES / NO / PARTLY.
- If NO or PARTLY: what exactly is stale, and what would have to change.
- Verdict, exactly one of: **LEGITIMATE** (genuinely optional in the domain, say why) / **DEFECT** (the row should always have had its parent — a real gap, name it so it can be fixed) / **BACKLOG** (correct in principle, but the migration has not landed yet).
- Your evidence. MEASURED, not reasoned from the docblock.

## HOW TO GET EVIDENCE
- Find where these columns are actually WRITTEN. Grep `src/Teleframe/` and `src/Laravel/` for the writers (e.g. `MessageFactory`, `MirrorFactWriter`, `UpdateIngestor`, whatever actually populates them). Question: can the writer emit a value whose parent is absent?
- `docs/schema/mirror-relation-graph.md` and `docs/decisions.md` may hold measured context — READ them but re-derive any number yourself; never transcribe.
- `tests/` has live ingest gates that prove which rows a REAL Telegram payload produces. A test that inserts a real forwarded message, or that asserts a stored `(0,0)` sentinel, is direct evidence — find it and read what it asserts.
- Build the real shipped schema on in-memory SQLite if you need column-level truth: `tests/Store/ShippedStoreSchema.php` (`capsuleFor(array $files)` EXECUTES shipped migrations, never transcribe columns). Full migration list via `MeRezaRezaei\Teleframe\Ingest\UpdateIngestor::migrationPaths()`.

## HARD RULES
- **SQLite ONLY.** Never set `TELEFRAME_MYSQL=1`. Never touch MySQL or Postgres. One shared server belongs to the `mysql-tests` CI job on ONE runner — not yours.
- **NEVER poll a log waiting for a run.** Foreground, bounded `timeout -k 5 <secs> <cmd>`, read output ONCE. Exit 124 is a NAMED failure you report, then move on.
- **NEVER edit ANY file in the repo.** No migrations, no src/, no tests/, no docs/. You REPORT; you do not fix. Scratch scripts go in /tmp ONLY.
- Never `git add`, `git commit`, `git stash`, force-push, rebase. Do not commit.
- Never read `.env`. Never print a session value or real credential. Never contact Telegram.
- Do NOT regenerate a generated file from a dirty tree. Verify `git status --short src/Laravel/Migrations/` is empty before relying on shipped DDL.
- Every command MUST carry a real `timeout`.
- An external error (429, quota, dropped stream, tool timeout) is NOT a stop. Retry about every 10 seconds, then report.

## CHILD LEVEL L2 — YOUR CONTRACT
You are **L2**. You do **exactly** the narrow thing asked: the deliberately-unconstrained references. You must NOT re-plan, must NOT widen scope into the general nullable-column or `(0,0)` sentinel questions (sibling lanes own those), must NOT spawn further subagents. If you spot something outside your slice, NOTE it in one line at the end and move on.

## ONE EXTRA FOCUS
The most important question you answer: **"the row may be mirror-id or not yet mirrored" — is that still true after a full history ingest?** A test or writer that PROVES a real payload can still produce an unmirrored reference is the strongest possible evidence FOR the excuse surviving. A writer that always has the parent in hand, or a full-ingest path that mirrors the parent before the child, is the strongest evidence AGAINST it. Find whichever one is true and quote the evidence.

I'll start by reading the migration docblock and orienting in the repo.

Migration dir is clean. Now let me find the writers for each reference.

There's already a later migration arguing about `msg_id`. Let me read the relevant DDL and that migration.

Critical: `tf_updates_message` carries `peer_type`/`peer_id`/`message_id` inline — that IS the full `tf_messages` PK. Let me find the writers and the history-ingest ordering.

Now the critical one — the anti-rot gate's RED list is likely the authoritative inventory.

There's a `polymorphic` bucket in `MirrorRelationPlan` — exactly my slice. Reading both.

Key insight: `MirrorRelationPlan` derives edges by **name-ancestry**, so `tf_updates_message → tf_messages` is never even examined. Let me verify and build real schema truth.

Now let me get column-level truth from the executed shipped DDL.

Now let me build the real shipped schema on in-memory SQLite and get measured column truth.

My scratch file lost a quote. Rewriting it cleanly.

MEASURED. Now the decisive question: does the same ingest that writes `tf_updates_message` also write the `tf_messages` parent?

Major finding: the nested-message parent is written in the SAME call but **after** the child. Let me verify with the live ingest tests and measure the polymorphic set.

`tests/Pg/FullMirrorPgTest.php` and `tests/Pg/DeferredFkTest.php` are exactly on point.

`DeferredFkTest` gives a second, different reason: "out-of-order peer writes still commit inside one transaction". Let me check whether the peer tables are even populated by the live ingest path.

`EntityAggregator` is the peer writer. This is decisive for the peer-triad excuse.

`EntityAggregator` is a **reader** that returns null for absent/deleted peers. Let me find who actually WRITES the peer tables.

Nothing in `src/` writes the peer tables. Let me check the mirror seam (generic writer) and then measure empirically.

Let me measure the polymorphic set and check whether the peer triad is even visible to the anti-rot gate.

The gate's own numbers match the published docblock (207/8/0), and **all four of my slice's refs are invisible to it**. Now the live-ingest evidence.

Direct evidence found. Let me read the sibling assertion and run these live on SQLite.

Now the decisive empirical test: would the FK actually bite, given the writer's order? Let me check the harness.

Now the decisive experiment — rebuild `tf_updates_message` WITH the FK inline (scratch DB only) and run the real ingestor.

The WITH-FK failure is confounded by leftover control state (it fired on the `tf_updates` upsert, not the child insert). Let me split into two independent tests for an unambiguous reading.

Unambiguous: the FK breaks the real ingest on a clean schema and rolls back to 0 rows. Let me characterise precisely why — parent-first ordering test.

My shim bug, not a repo defect — the bare-message payload kept the nested array under `message`. Fixing the probe.

Let me characterise the exact SQLite-level reason rather than guess.

Found the confound: the tenant FK targets `telegram_accounts.user_id`, which my fixture row left NULL. Let me confirm and re-run clean.

The harness confirms SQLite ignores the pragma inside a transaction. My fixture lacked `user_id`, which the tenant FK targets. Patching and re-running.

Decisive. Now the parent-first confirmation.

Parent-first succeeds — so the FK lands green with only a writer reorder. Now the decisive test for the *other* updates ref: a real delete.

Both halves measured. Now: does a **full history** payload populate the peer tables?

`MirrorChunkSync` is the full-history path and it *does* write `tf_users`. Let me measure whether it covers every referenced peer.

There is a live `fkClues` detector — exactly the "parent absent" signal. Let me read it.

`fkClues` only fires on declared-constraint failures — so an unmirrored peer is invisible to it. Final decisive test on the peer triad: a full-history chunk whose peer is absent from `users`/`chats`.

Base-path resolution broke (test lives in /tmp). Pointing it at the repo.

Definitive on the full-history path. Let me settle the stars `msg_id` question.

I have what I need. Verifying I touched nothing in the repo.

The tree is **not** clean — there's an untracked migration and a modified provider (not mine). Let me check whether it affects my measurements.

Analysis complete. Repo untouched; all scratch in `/tmp/nullfk`.

---

# Lane NULLFK-DEFERRED (L2) — "Deliberately NOT declared here" audit

**Verdict summary — 4 named items, 5 actual cases:**

| # | Reference | Verdict |
|---|---|---|
| 1 | `tf_messages`/`tf_dialogs` peer triad → `tf_users`/`tf_chats`/`tf_channels` | **LEGITIMATE** (stated reason false) |
| 2 | `tf_messages_media` → `tf_documents`/`tf_photos` | **BACKLOG** |
| 3a | `tf_updates_message.message_id` | **DEFECT** ← the real gap |
| 3b | `tf_updates_messages.message_id` | **LEGITIMATE** (load-bearing) |
| 4 | stars `msg_id` refs | **LEGITIMATE** (already FK'd on the real leg) |

## The cross-cutting finding, stated first

**All four are invisible to the repo's own anti-rot gate.** Measured via `MirrorRelationPlan::fromConnection()` on the executed shipped DDL: counts `singleParent 207, polymorphic 8, unconstrained 0` — matching the published figures exactly, so the gate is current, not stale. But `reflect()` derives every edge as the **longest surviving table-name prefix** whose PK covers the child. `tf_messages`/`tf_dialogs` have no such ancestor, and `tf_updates_message`'s derived parent is `tf_updates` by name ancestry. So all of these measure **NOT DERIVED**:

```
tf_messages -> tf_users / tf_chats / tf_channels      NOT DERIVED
tf_dialogs  -> tf_users / tf_chats / tf_channels      NOT DERIVED
tf_updates_message -> tf_messages                     NOT DERIVED
tf_messages_media -> tf_documents / tf_photos         NOT DERIVED
tf_*_msg_id -> tf_messages                            NOT DERIVED
```

The 8 real polymorphic relations are `tf_dialogs_{draft,folder,folder_id,notify_settings,pts,ttl_period}`, `tf_message_actions_users`, `tf_message_medias_ttl_seconds` — **not** the triad. So `docs/schema/mirror-relation-graph.md`'s `soft 0` and the gate's `unconstrained 0` are both true and both blind here. This docblock is the only record, and nothing mechanically re-checks it.

---

## 3a. `tf_updates_message.message_id` — **DEFECT**

`2026_09_14_299999_create_tf_foreign_keys.php:57-59`. Excuse, quoted: *"deliberate soft routing links (the row may be mirror-id or not yet mirrored); never FK'd."*

**Still true? NO.** Measured on the executed DDL, `tf_updates_message` is `COLS(6): account_id seq position peer_type peer_id message_id`. **`(account_id, peer_type, peer_id, message_id)` is exactly the `tf_messages` primary key** — measured as `(account_id,peer_type,peer_id,id)`. The FK leg already exists inline. **No schema change is required at all.**

The parent is not merely "mirrored eventually" — it is written by the **same method call, one statement later**. `UpdateIngestor::writeUpdate()` (`src/Teleframe/Ingest/UpdateIngestor.php:688`) calls `writeUpdateChildren()` at line 697, which writes `tf_updates_message` at lines 954/960; only then, at lines 698-701, does it call `writeMessage($nested, …)` on *the same `$nested` array it just read the coordinates from*. So "not yet mirrored" is false: the parent is in hand.

Evidence (repo's own gate, run live on SQLite): `tests/Ingest/UpdateIngestorContractTest::test_update_ctor_writes_updates_row_with_children_and_sibling_message` (lines 105-138) ingests `updateNewMessage` and asserts `tf_updates_message` = (3,900,5) **and** `tf_messages` id 5 → `OK (1 test, 18 assertions)`. `NestedIngestTest` asserts the same pairing at message 1186 / channel 1737473577. My own probe CONTROL: `leg=(3,900,5) parentRows=1 tf_messages_total=1`.

**What is actually stale is the writer's statement order — and it is fixable.** I added the FK to a scratch in-memory schema (rebuilt `tf_updates_message` from its own executed DDL plus one injected clause; no repo file touched) and ran the same real payload:

- **WITH-FK, clean schema:** fails at `insert into "tf_updates_message" (…,peer_type,peer_id,message_id) values (42,0,0,3,900,5)` → `SQLSTATE[23000]: Integrity constraint violation: 19`, rolling back to `tf_updates_message=0, tf_messages=0`.
- **PARENT-FIRST** (message written first, as the history path does): **ingest SUCCEEDED**, `tf_updates_message=1, tf_messages=1`.

So the fix is: move `writeMessage($nested, …)` in `writeUpdate()` to run **before** `writeUpdateChildren()` (swap lines 697 and 698-701), then add the composite FK in a new migration. No column change, no key change.

Two honest caveats. First, `writeUpdate()` has a **third** write branch at line 960 where `$payload['message']` is a *string* and `message_id` comes from `$payload['id'] ?? 0` with the peer from `peer_id|from_id|chat_id` — that branch writes a coordinate for a message it never writes and can emit `message_id=0`. Reordering alone will not green the gate until that branch is dealt with; the sentinel question is a sibling lane's slice and I flag it only as a precondition. Second, MySQL 8.4 has no deferred FKs, so parent-first ordering is mandatory there, not optional — which the repo already documents as the house rule (`MirrorFactWriter::write()` orders parent-first "precisely so a child cannot land before its parent").

## 3b. `tf_updates_messages.message_id` — **LEGITIMATE**

The strongest evidence in the whole slice — a real payload produces a **guaranteed** orphan *by design*. Measured `COLS(5): account_id seq position message_position message_id` — no peer pair, so no FK leg is even constructible (a keying gap, not a constraint gap). But the domain reason is stronger:

History wrote messages 5 and 6 (`tf_messages=2`). Then a real `updateDeleteMessages{messages:[5,6], peer_id:peerChannel(900)}`:

```
tf_messages after delete = 0
tf_updates_messages rows = 2
  recorded message_id=5 pos=0 parentInTfMessages=0
  recorded message_id=6 pos=1 parentInTfMessages=0
```

`writeUpdate()` deliberately runs `applyDeleteSideEffect()` **after** writing the fact row, and its own docblock (lines 728-745) states the `tf_updates_messages` rows "are the audit trail of the delete" and that no row the update just wrote "can be purged by its own side effect". An FK would make deletes un-ingestable and would be semantically wrong: the row exists precisely to record that the parent ceased to exist.

## 1. Peer triad — **LEGITIMATE**, but the stated reason is false

`2026_09_14_299999_create_tf_foreign_keys.php:47-52`. Excuse: *"One composite FK cannot branch on peer_type, and the peer tables disagree in key column count (2 vs the triad's 3). Peer correctness is enforced in app code instead (MirrorFactWriter fkClues + PeerShapeTool)."*

**Still true? PARTLY.** The structural half holds and is primary: three parent tables with different key shapes, no composite FK can branch. Second independent ground, per `DeferredFkTest`: *"so out-of-order peer writes still commit inside one transaction."*

What is **false** is "enforced in app code instead". Measured on the **full-history path** (`MirrorChunkSync` = `updates.getDifference`, the session-register gate) with a chunk whose message references `from_id` peer (1,777777) and chat peer (2,900), and `users:[]`/`chats:[]`:

```
report rows=2 inserted=2 fkClues=0 clues=0     ← reports itself CLEAN
tf_messages=1  tf_users=0  tf_chats=0  tf_channels=0  tf_messages_from_id=1
from_id peer=(1,777777) matching tf_users rows=0
message peer=(2,900)  matching tf_chats rows=0
```

A stored peer reference with no parent, reported as **zero clues**. The claimed enforcement has no detector for the case it claims to cover. Also note the app-code *reader* `EntityAggregator::user()` (`:31-40`) returns null for a `deleted` user "so it behaves as absent" — a null from app code is therefore not evidence the row is missing.

Honest limit: whether Telegram always ships the `user` for every message in a chunk is a protocol question I did **not** settle. The operative fact is that the schema and the detector cannot distinguish "will arrive later" from "never arrives".

## 2. `tf_messages_media` → `tf_documents`/`tf_photos` — **BACKLOG**

`:53-56`. Excuse: *"The curated media table has NO media_document_id / media_photo_id columns (nested Photo/Document objects were deferred by 2026_09_14_200012)."*

**Still true? YES — the factual claim is confirmed.** Measured on the executed DDL: `tf_messages_media` has **57 columns**; probe for `document` → **zero hits**; probe for `photo` → only `live_photo`. There is nothing to constrain. Correct in principle, migration not landed. "Revisit if that changes" is the right instruction. Not a defect.

Adjacent, one line, outside my named list: `tf_messages_entities.document_id` **does** exist (measured) and is unconstrained to `tf_documents` — a real ref to a mirror table that belongs in this same backlog.

## 4. Stars `msg_id` refs — **LEGITIMATE**

Measured: `tf_stars_transactions_msg_id` and `tf_saved_star_gifts_msg_id` are each `COLS(3): account_id id msg_id`, and each **already carries a real FK** on `(account_id,id)` → its parent. So "never FK'd" is misleading — they *are* FK'd; only the `msg_id` payload column is not a leg, correctly. Evidence it must never be the leg: `TfSavedStarGiftsFamilyForeignKeyTest::test_a_same_named_payload_column_is_never_used_as_the_leg` (lines 617-661) asserts `msg_id` is **not** in the legs and that the legs are exactly `['account_id','id']` — *"a gift's msg_id is a message coordinate and not a gift id."* `2026_10_04_000840…:72-76` says the same. Neither table carries a peer column, so a `msg_id → tf_messages` FK is not constructible anyway.

Not in the docblock's list but adjacent: `tf_update_routing.msg_id` (measured `COLS(5): account_id seq position constructor msg_id`) is the **transport envelope id** — `2026_09_14_200030…:29-30`: *"'msg_id' is the transport envelope message id (0 for non-pushed receipts)"* — not a mirror id at all. It is the one place "the row may be mirror-id or not yet mirrored" is a genuine category error.

---

## Disclosures

- **The tree is not clean**, contrary to what I was asked to verify: `git status --short src/Laravel/Migrations/` shows untracked `2026_10_04_001100_widen_tf_dialog_filters_id_to_bigint.php`, and `src/Laravel/Providers/TeleframeServiceProvider.php` is modified. Neither is mine — I edited nothing. I re-ran **every** column-level measurement with that untracked migration excluded; results were identical (it only touches the `tf_dialog_filters` family). The shipped-DDL figures stand, but the tree should not be reported as clean.
- One earlier reading of mine blamed the tenant FK; that was a **fixture artifact** — `tf_messages.account_id → telegram_accounts(user_id)` and my row left `user_id` NULL. Re-run with `user_id` populated gives the clean results above.
- `/tmp/nullfk` is **shared with sibling lanes** (`PROOF*.php`, `bite*.php` present from other lanes); I used distinct filenames.
- SQLite only. No MySQL/Postgres. No repo file edited, nothing staged or committed, no `.env` read, no network. All commands bounded by `timeout -k 5`.

**Out of slice, one line:** `MirrorChunkSync` reporting `fkClues=0` on a chunk that left a peer unmirrored means the app-code "enforcement" the docblock leans on has no detector for the case it claims to cover — a sibling lane should own that gap.
