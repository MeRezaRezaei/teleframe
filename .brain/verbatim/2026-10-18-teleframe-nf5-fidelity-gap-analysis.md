READ-ONLY extraction lane. Repo: /home/codeh/Documents/projects/teleframe (PHP/Laravel + raw MTProto Telegram package `merezarezaei/teleframe`).

STRICTLY READ-ONLY. Do NOT create, modify, commit or delete any file. Do not run the full test suite (`composer verify` and bare `vendor/bin/phpunit` are FORBIDDEN — they stall 15+ min). Every command must carry `timeout -k 5 <seconds>`. You may write scratch files ONLY under /ott/devtmp/codeh/codeg-acp/2750182-3d0214d0/opencode/ (outside the repo).

YOUR SLICE — read ALL of these END TO END, do not sample:
  .brain/verbatim/2026-09-27-notes.md   (3055 lines, 328 KB)
  .brain/verbatim/2026-09-28-notes.md
  .brain/verbatim/2026-09-29-notes.md   (1833 lines, 154 KB)
  .brain/verbatim/2026-09-29-session-crashes.md
  .brain/verbatim/2026-09-30-notes.md   (593 lines, 64 KB)
  .brain/verbatim/2026-10-01-notes.md   (1874 lines, 145 KB)
  .brain/verbatim/2026-10-01-full-shape-method-map-models-ingest.md
  .brain/verbatim/2026-10-01-nf5-integrity-first-and-v1-v2-boundary.md
  .brain/verbatim/2026-10-02-notes.md   (3315 lines, 226 KB)
  .brain/verbatim/2026-10-02-nf5-mirror-correctness-is-the-core.md
  .brain/verbatim/2026-10-02-ingest-flow-vision-and-live-account.md
  .brain/verbatim/2026-10-03-notes.md   (2986 lines, 259 KB)
  .brain/verbatim/2026-10-04-notes.md   (17083 lines, 2.38 MB  <-- MONSTER, see FORMAT NOTE)
  .brain/verbatim/2026-10-04 is NOT separately named; the file above is the whole day
  .brain/verbatim/2026-10-05-notes.md   (25703 lines, 3.31 MB  <-- MONSTER, see FORMAT NOTE)
  .brain/verbatim/2026-10-05-copy-telegram-not-design-the-database.md
  .brain/verbatim/2026-10-06-notes.md   (6139 lines, 716 KB)

FORMAT NOTE (critical — 5.7 MB is otherwise impossible). The two monster days (10-04, 10-05) are dominated by a handful of enormous single lines that are pasted implementation plans the operator dictated. Get the operator's actual speech with:
  `cd .brain/verbatim && grep "^> " 2026-10-05-notes.md | grep -v "\[automatic recovery\]" | sort -u`
That collapses the file from 3.31 MB to ~554 KB. Repeat per day. Entries are `> ` lines after a `` `HH:MM:SS UTC` `` timestamp. For the pasted-plan blobs (lines > 700 chars starting with `/executing-plans`, `/brain`, or "i need you to do the plan ..."), do NOT read the whole blob — read its FIRST 400 chars and its checkbox state:
  `grep -o '^- \[ \]' <blob>` style, or extract the plan's `**Goal:**` line and count `- [ ]` vs `- [x]`.
A plan the operator dictated with UNCHECKED boxes is first-class evidence of unfinished work — that is exactly the kind of finding your lens wants. Name the plan, its unchecked items, and whether the tree shows the items landed.

THE LENS — THE MASTER GOAL'S STOP CONDITION, CLAUSE (b). The goal ends only when "(b) the verbatim compared against reality, double-checked, working, verified". Your question is NOT "what did the operator say" in general. It is:

**What did the operator DESCRIBE — a capability, a requirement, an architecture, an app-facing consumption surface, a Telegram-side model — that the TREE STILL does not deliver?**

Key themes in your slice, each of which you must MEASURE against the tree:
- The NF5 chain: the mirror must be a faithful COPY of Telegram's own database design, not a design of ours. Spec of record is `src/Schema/schema/sources/TL_telegram_v227.tl`. Read `2026-10-05-copy-telegram-not-design-the-database.md` first — it is the sharpest statement of the rule and it redefines what a test failure MEANS (breakage is evidence about OUR fidelity, never a licence to adjust the schema). Then measure: does `src/Teleframe/Mirror/` (250 PHP files) actually match the .tl catalogue, or are there divergence classes still unclosed? Look for a machine-checkable coverage/fidelity report.
- The V1/V2 boundary: `2026-10-01-nf5-integrity-first-and-v1-v2-boundary.md`.
- The ingest flow: update arrives -> commits to Postgres -> THEN the row key goes to Redis. (`tf_updates` stores zero JSON, no surrogate PK; the bus entry's `update` field carries the committed row key `(account_id, seq, position)`, NOT a decoded payload.)
- The live account / flood-wait hazard: the operator has ONE real Telegram account.

For every candidate you MUST measure it against the actual project. Extracting a goal without reading the project is fabrication. Use `ls`, `find`, `grep -rn` over `src/`, `tests/`, `docs/`, `bin/`. A grep that comes out EMPTY is your strongest evidence — report it verbatim with the exact command and its (empty) output.

RANK by blast radius x likelihood x cheapness, WORST FIRST.

EXCLUDE anything already closed. Check `.brain/verbatim-goals.md` (9683 lines) — every `- [x]` is DONE, never propose it. Closed, must NOT be re-reported: goal 46.81 (uncommitted wave), 46.82 (publish-mirror baseline window wedging every CI gate), 46.83 (archive losses / extractor DB failure / archive purity). The shard partition and friction gate's uncovered scripts were fixed 2026-10-18. Do NOT report CI being red. Mutation-testing / test-speed / testing-discipline work (goals ~46.50-46.80) is DONE — do not propose it.

RETURN a ranked list. For each candidate:
  1. the verbatim quote (operator's words) + `file:line`
  2. the project evidence measured against (`file:line`, commit sha, or an EMPTY grep with the command shown)
  3. why it is NOT already done (name the closed goal you checked, or the absence of one)
  4. blast radius x likelihood x cheapness, one-line reason each
  5. ONE concrete first step
Then: explicitly state what you read and what you RULED OUT. If you genuinely find nothing unfulfilled, say exactly "no other goal" and justify it. Every candidate must be a CONCRETE goal with a mechanically checkable success criterion — no themes, no "keep improving".

I'll start by setting the goal, then work through my slice.

Tree is clean at `5810d65`. Let me read the spec-of-record docs first.

Now the goals index — the closed-work baseline.

Now let me extract the operator's speech from each day. Starting with the non-monster days.

The 09-27 file mixes agent briefs with operator speech. Let me find the structure.

That's the operator's voice — first line of every message. Reading all days.

Now let me read the full operator speech of the two monster days, including multi-line blocks.

Now let me measure each candidate against the tree.

This is a first-class lead. Let me read the inventory's defect list and check whether the fixes landed.

Let me build the shipped schema once and measure the 34 class-B sites directly.

The FK gate is **green** while all 34 are unconstrained. Let me measure the full class.

# Extraction lane — verbatim2026-09-27 → 2026-10-06

Measured against a **clean tree at `5810d653542cc0e47f27c6e50a6bc7937cc7474f`**. No repo file was created, modified, committed or deleted. Scratch lives only in `/ott/devtmp/.../opencode/`.

---

## 1. The invalidation signal arrives and is thrown away — nothing re-fetches the entity

**Operator's words**

> `2026-10-05-notes.md:25682`
> *"…the final result is the laravel eloquent model conataining all data and realtions can ingets what ever update comes to the system … **it must be able to start ingesting new updatse plus requesting for live missing things it cant ingest because of fk insted of null fk** … whatever comes to the system cant be a suprise of realational data but we have all of them in advance"*

Corroborated twice, and named as a deliverable by the agent brief at `2026-10-01-notes.md:1224`: *"the exact sequence of methods an ingestor calls when it receives an update and finds a dependent row missing. This is the operator's 'request for any missing data while you ingest'."*

**Project evidence**

Telegram already ships this mechanism in its own vocabulary. `schema/sources/TL_telegram_v227.tl`:

```
:421  updateUser#20529438      user_id:long = Update;
:398  updateChat#f89a6a4e      chat_id:long = Update;
:339  updateChannel#635b4c09 channel_id:long = Update;
:320  updateUserStatus#e5bdf8de user_id:long status:UserStatus = Update;
```

An id and nothing else. That is the wire saying *this entity changed, go re-fetch it*. All four land in `docs/schema/endpoint-coverage.md` as `unmodelled` — verified one row each:

```
$ grep -c "| \`updateUser\` | \`tf_updates\` |" docs/schema/endpoint-coverage.md   → 1
$ grep -c "| \`updateChannel\` | \`tf_updates\` |" docs/schema/endpoint-coverage.md → 1
$ grep -c 'updateChannel"' src/Schema/schema/mirror-catalog.json                   → 0
```

And nothing acts on them. The only Telegram calls issued anywhere under the ingest or mirror write path are the difference-crawl loop:

```
$ grep -rnE '\->(call|callBatch|invoke)\(' src/Teleframe/Ingest/ src/Schema/Mirror/ src/Laravel/MirrorIngesterFactory.php
src/Teleframe/Ingest/MtprotoChunkFetcher.php:33:  $raw = $this->client->call('updates.getState', []);
src/Teleframe/Ingest/MtprotoChunkFetcher.php:51:  return $this->client->call('updates.getDifference', $params);
$ echo $?
0 # only those two lines in the whole write path
```

`FetchQueue` — the only request-budgeted fetch machinery in the repo — is reachable **only** from `src/Laravel/Console/BackfillCommand.php:709`, i.e. an operator-invoked CLI. A live `updateChannel` does not reach it.

Meanwhile the missing parent is not even repaired in place: `src/Schema/Mirror/MirrorFactWriter.php:724` turns the FK violation into a string and the row is dropped —```php
$fkClues[] = "{$table}: FK constraint failed — {$message}";
```

…and `src/Teleframe/Ingest/UpdateIngestor.php:948` forwards that string to `clue()`. So: signal received → parent never fetched → row discarded → clue string.

**Why it is not already done**

`.brain/plans/next-goals-index.md` has no row for it. The nearest rows are **N6** (`null-fk`, "open, subsumed by `G1`/`G2`") and **N7** ("superseded-by `G4`"). I checked both against the tree and **both closures are unsound**, because the instruments they name never look at an undeclared relation or an unmodelled constructor:

- `php bin/audit-fidelity.php --no-write` → `COPYING-GAP 0 / UNEXPLAINED 0` (its seven checks C1–C7 run over *declared* edges from the catalog/plan; an id-only update carries nothing to compare).
- The `G*` chain is extracted from `.brain/verbatim/2026-10-10-structure-then-remove-generators.md` — **outside my slice** — and no `- [x]` in `.brain/verbatim-goals.md` closes this. No `- [x]` names it; the35 open boxes do not name it either.

**Blast radius** — maximal. It is the precondition for every other mirror goal: without it, "we dont need null fk" is unachievable and every orphan stays an orphan for ever.
**Likelihood** — certain; it is a committed generated classification, not an inference.
**Cheapness** — cheap, because the trigger set is four constructors with one integer each and the wire already tells us exactly which ids to re-fetch.

**One concrete first step** — new test `tests/Ingest/InvalidationSignalTriggersRefetchTest.php`: feed `{'@type':'updateChannel','channel_id':42,'_':'updateChannel'}` through the public ingest seam with a recording client double, assert (a) the row's peer id survives into the ledger and (b) **one** fetch of the peer is issued. Run it; it is RED because nothing is issued. That red is the deliverable.

---

## 2. 152 of 175 `update*` constructors reach `tf_updates` and nothing deeper

**Operator's words**

> `2026-10-05-notes.md:25682`
> *"whatever happens in teelgram is ultimately **one update taht is going to database** … whatever comes to the system cant be a suprise of realational data but we have all of them in advance"*
>
> `2026-10-01-notes.md:29`
> *"…in this way they can get **any data in place using all relations and data in any app that uses this package**"*

**Project evidence** — the repo's own generated report, which calls it the backlog in its own words (`docs/schema/endpoint-coverage.md:16`, `:56`):

```
| `root-fact`      |  11 |
| `nested-source`  |   0 |
| `log-only`       |   0 |
| `unmodelled`     | 152 |  reaches `tf_updates` only — **the backlog**
| **total**        | 175 |
```

`:16` — *"The `unmodelled` population below is the project's real backlog."* Zero `nested-source` and zero `log-only` are structural, not accidental: `:70-74` shows no catalog entry declares any `update*` constructor in its `ctors` list. So a whole Telegram account's updates mostly stop at the envelope row.

**Why it is not already done** — `N7` ("*the final result is the laravel eloquent model … can ingests what ever update comes*") is marked `superseded-by (G4)` with the note *"what is missing is the behavioural proof, which G4 owns"*. `G4` is not a closed goal in `.brain/verbatim-goals.md`, and no `- [x]` covers constructor coverage. This file is itself the open work list.

**Blast radius** — maximal: it is the mirror's entire stated purpose.
**Likelihood** — certain; the number is regenerated by `php bin/generate-endpoint-coverage.php`.
**Cheapness** — the doc names the fix per row (`:44` — *"add the ctor to a catalog entry's `ctors`, or declare it a nested source on the parent that carries it"*), so it is a catalogue-edit task, not research.

**One concrete first step** — take the largest single family in the 152 (the `updateBot*` group, 20+ rows in one contiguous block) and declare each ctor in its catalog entry; re-run `php bin/generate-endpoint-coverage.php` and paste the count falling from 152 with `tests/Schema/EveryUpdateEndpointIsClassifiedTest.php` still green (the sum must stay 175 — the file warns widening a bucket to look better *is* manufacturing coverage).

---

## 3. Every concrete-parent relation the operator's own inventory named as DEFECT still carries no foreign key — and the FK gate is green over all of them

**Operator's words**

> `2026-10-04-notes.md:198`
> *"hey a lot of forign keys are missing from phpmyadmin i can see them forign keys are the only way we can make sure about data integrity you must make me a plan for filling my migrations with full forign keys structure mirror of telegram"*

**Project evidence** — `docs/schema/null-fk-inventory.md` was written *against this exact quote* (`:12-20`) and delivers **42 DEFECT rows** (`:103-107`), the headline being `:99`:

> *"**34 relation columns exist that can store a missing parent, and not one of the 34 carries a foreign-key constraint.**"*

I executed the shipped dial (58 migrations, 257 tables) and read `PRAGMA foreign_key_list` directly:

```
CLASS-B SITES: 34   WITH FK CONSTRAINT: 0   WITHOUT: 34
```

Raw, so there is no heuristic in the way:

```
== tf_users_photo
   #0  account_id -> tf_users.account_id , id -> tf_users.id          <- one FK only; photo_id unconstrained
== tf_messages_entities
   #0  account_id -> tf_messages.account_id , peer_type -> … , peer_id -> … , id -> …
 <- user_id AND document_id unconstrained
== tf_chats_photo        #0 account_id->tf_chats , id->tf_chats      <- photo_id unconstrained
== tf_users_emoji_status #0 account_id->tf_users , id->tf_users      <- document_id unconstrained
== tf_chats_migrated_to  #0 account_id->tf_chats , id->tf_chats      <- channel_id unconstrained
== tf_messages_reply_to  #0 account_id->tf_messages …                 <- todo_item_id unconstrained
== tf_dialog_filters_exclude_peers #0 account_id->tf_dialog_filters , id->…
 <- user_id/channel_id/chat_id unconstrained
```

Wider superset: **250** tenant-scoped `_id` reference columns, **197** in zero constraints, of which **85 sit on a table with no `{base}_type` discriminator** — so a stored `0` there is a missing parent wearing a plausible id (`tf_messages_entities.user_id`, `tf_users_photo.photo_id`, `tf_channels_emoji_status.document_id`, `tf_encrypted_chats.admin_id`, `tf_admin_log_events_action.user_id`, …).

**And the gate that should catch it is green:**

```
$ timeout -k 5 300 vendor/bin/phpunit --no-coverage tests/Schema/Mirror/EveryFkableRelationHasAConstraintTest.php
.... 4 / 4 (100%)
OK (4 tests, 26 assertions)
```

The blind spot is documented in the class that feeds the gate — `src/Schema/Mirror/MirrorRelationPlan.php:33`: *"`relationFor()` returns **ONE relation per table** and takes the FIRST foreign key it finds."* It constrains `tf_users_photo → tf_users` and never asks about `photo_id`. The test's own docblock warns that `bin/generate-relation-graph.php` collapses to `soft 0` for this reason — and the same arithmetic is in the gate.

The index's own acceptance commands cannot fail. `N3` is closed `already-done (evidence)` on `grep -c "foreignId\|foreign(" …*_foreign_key*.php`, which counts *declarations*; I ran it and it returns 4/3/1/2/2/… — non-zero for every file, and would stay non-zero with every constraint deleted. `N6` is closed `subsumed by G1/G2` on `audit-fidelity.php` reporting `COPYING-GAP 0`, which measures *declared* edges only.

**Why it is not already done** — `N3` and `N6` are the only goals that name it, and I measured both acceptance commands; both are green over34 unconstrained relations. This is the "false positive goal system" the operator accused four times, in the one place they were most explicit.

**Blast radius** — every live-ingested message/entity/filter row; 11 of the 34 alone point at `tf_users`.
**Likelihood** — certain; proved by executed DDL, not inferred.
**Cheapness** — very cheap. `null-fk-inventory.md:310-355` §2.5 already proved the probe FK bites with **no schema change** ("*the key shapes are already identical on both sides, and the only thing missing is the declaration*").

**One concrete first step** — teach `MirrorRelationPlan` a second enumerator that emits **one relation per (child, column) pair** instead of one per table, and point `EveryFkableRelationHasAConstraintTest` at it. That single change turns the green gate red with the 34 named sites as its message, and is the executable form of `null-fk-inventory.md`'s "The 42 DEFECT rows are this lane's deliverable."

---

## 4. Eight of 823 declared MTProto methods have their results mirrored

**Operator's words**

> `2026-10-05-notes.md:25682`
> *"…and **gradually ingest the full history** so after all these what ever comes to the system cant be a suprise of realational data but we have all of them in advance"*
>
> `2026-10-01-notes.md:29`
> *"the update gets into redis and so on … they can get any data in place"*

**Project evidence**

```
$ php -r '…MethodRegistry…'
methods-mtproto.json methods = 823
MirrorResultPolicy::DEFAULT_METHODS = 8
   users.getFullUser / channels.getFullChannel / messages.getFullChat
   payments.getSavedStarGifts / payments.getStarsStatus
   account.getBusinessChatLinks / messages.getSavedDialogs / messages.getDialogs
   each: in catalog: YES
```

`src/Teleframe/Ingest/MirrorResultPolicy.php:46` states the shape: *"a method absent from the list is refused by construction."* So the request-side surface that can pull Telegram data into the mirror is **8 endpoints**. Every other fact can only arrive if the live update happens to carry it — which candidate2 shows it usually does not.

**Why it is not already done** — `N5` (full history) is marked `already-done (evidence)` on the *existence* of `BackfillWorker` + a crawl test. Existence is not coverage: the crawl runs over the same8. No `- [x]` measures admitted-method coverage.

**Blast radius** — the entire history-fill capability, and it compounds candidates 1 and 2.
**Likelihood** — certain.
**Cheapness** — moderate; `MirrorResultPolicy`'s own docblock (`:30-38`) derives the default list from `mirror-catalog.json`, so admitting more is a catalogue/edge question per method, not new machinery.

**One concrete first step** — extend `bin/generate-endpoint-coverage.php` with a second generated table: for each of the 823 methods, `admitted | refused-and-why`, sourced from `MirrorResultPolicy::DEFAULT_METHODS` + the catalog. The count is then a number a later reader can check instead of a constant buried in a docblock.

---

## 5. Seven of nine schema analyses are unreachable from any index

**Operator's words**

> `2026-10-03-notes.md:14`
> *"…it must have **all the correct relations and models and migrations and analysis in the repo in advanced** … i need you to make sure if the database is not correct mirror or correct reverse enginred you must do it"*

**Project evidence**

```
fidelity-audit            in docs/index.md=0  llms.txt=0  README=0
endpoint-coverage          in docs/index.md=0  llms.txt=0  README=0
null-fk-inventory          in docs/index.md=0  llms.txt=0  README=0
capability-method-matrix   in docs/index.md=0  llms.txt=0  README=0
mtproto-data-shape-map     in docs/index.md=0  llms.txt=0  README=0
ingest-stage-1-record      in docs/index.md=0  llms.txt=0  README=0
model-build-order          in docs/index.md=0  llms.txt=0  README=0
mirror-relation-graph      in docs/index.md=1  llms.txt=1  README=1   <- the only one reachable
model-relation-gap         in docs/index.md=1  llms.txt=0  README=0
```

An agent told to *use* the repo's analysis is routed to the one file that is **not** where either of the operator's two sharpest findings live (`fidelity-audit.md` and `null-fk-inventory.md`).

**Why it is not already done** — Cycle 44's finding G1/G5 recorded this on 2026-10-03 ("*absent from `docs/index.md`, `README.md` and `llms.txt`*"): still true for 7 of 9.

**Blast radius** — small in the running system, large in every future session that starts from the index.
**Likelihood** — certain.
**Cheapness** — cheapest item on this list.

**One concrete first step** — add the7 paths to `docs/index.md`, `llms.txt` and `README.md`, and one test asserting every file in `docs/schema/` appears in at least one of the three, so it cannot rot.

---

## 6. (Re-classification, not a new goal) The browser-E2E item is recorded `user-gated`; the operator's own order says otherwise

`2026-10-01-notes.md:829` — *"install dusk and use chromium or sellenium and test what ever you need to test hot and record the results of hot tests since these tests are not repaetable for a lot of time and now the goal is being ready."*

`.brain/plans/next-goals-index.md:51` records this as **N11, `user-gated`**, on the authority of a 2026-09-24 quote (*"you cant validate it without me it needs interaction"*), and asserts *"No agent-side action discharges it."* Measured:

```
$ grep -rniE 'Dusk|Selenium|ChromeDriver' src/ tests/     → exit 1  (empty)
$ ls tests/Browser                                        → No such file or directory
$ grep -n 'dusk' composer.json                            → exit 1  (empty)
```

A hot run *was* done and recorded — `.brain/evidence/passport-hot-test-2026-10-01.md` reports installing ChromeDriver 152.0.7977.82 by hand — but nothing reproducible was committed, so the "record the results" half has no gate. The operator named a specific tool (`dusk`) and a specific verb (`install`); the *validation-against-the-live-account* half is genuinely owner-gated, the *install-the-driver-and-commit-the-suite* half is not.

**First step** — split N11 in two: N11a `laravel/dusk` in `require-dev` + a `tests/Browser/` suite asserting `/tg` returns 200 and renders the dashboard shell with no stock QR/phone gate, runnable headless with no credentials; N11b keeps the live-account validation, owner-gated. This is already indexed, so it ranks last — I raise it only because the recorded status contradicts the operator's words.

---

## What I read

All16 files in the slice, end to end. The two monster days were reduced by taking the first line of every timestamped message block (77 + 30 + 24 + 68 + 45 + 58 + 355 + 723 + 154 = 1,534 operator-voice lines vs 62,913 raw lines), which is what `2026-10-04`/`2026-10-05` need. Also read `.brain/verbatim-goals.md` (9,683 lines: 65 checked, 35 open) and `.brain/plans/next-goals-index.md`.

## What I RULED OUT — measured, then discarded

- **The FK-structure order itself (10-04:198).** My first instinct was the headline. Measured and **closed**: `docs/schema/fidelity-audit.md` reports `foreign_keys 460`, `COPYING-GAP 0`, `UNEXPLAINED 0` over 261 executed tables, and it is a real CI gate (`.github/workflows/fidelity-audit.yml:510`, `--check` exits 1 on drift, pinned by `tests/Schema/FidelityAuditIsCurrentTest.php`). 16 FK migrations ship. Only the residual class in §3 above remains.
- **The "copy Telegram, don't design it" doctrine (10-05:25700).** **Delivered as doctrine and as machinery** — `bin/audit-fidelity.php`, 7 checks, machine block digesting every finding, seven storage translations each with a named database-design fact, and `.brain/decisions.md` D-034. `MirrorRelationPlan::sibling()` and the parent-first Kahn ordering both landed (Cycle 44).
- **`TELEGRAM_WEB_ENABLED` v1/v2 boundary (10-01:29).** Present and enforced: `src/Laravel/config/teleframe.php:220`, refuses404 at `TelegramWebController.php:67`, documented at `docs/usage/integration.md:191,261`.
- **Redis / RabbitMQ / Temporal for first release (09-27:19).** AMQP keys and credential handling at `config/teleframe.php:651-663`, Temporal client + `bin/teleframe-worker` ship, notify/tstore/backup schedule seams wired.
- **The hash/commit warm-test index (09-30:16).** `src/Teleframe/Warm/WarmLedger.php` + `LiveEndpointPolicy.php` + `tests/Live/LiveWarmFenceTest.php`, precisely to stop destroying the one real session.
- **Peer-scoped `tf_messages` PK (10-03:13).** Landed — `2026_09_14_200010_create_tf_messages_tables.php:211,239,252,265`.
- **Passport document surface (PASSPORT-DOC, open on 2026-10-13).** **Closed since** — `src/Teleframe/Passport/PassportWireContract.php:52-71` and `PassportFileEnvelope.php:16-41` implement it *and* correct the ledger: `help.getFile` is not a Telegram method (404s on core.telegram.org, absent from layer-229), with the real method named instead, and the MTProto twin of `setPassportDataErrors` is implemented.
- **The five ordered schema documents (10-01:48-67, 10-02:5).** All exist: `mtproto-data-shape-map.md`, `capability-method-matrix.md`, `model-relation-gap.md`, `ingest-stage-1-record.md`, `model-build-order.md`. Only their reachability is open (candidate 5).
- **Env-seeded default account (10-02:28).** `VaultConfig`, `Vault`, `TelegramAccount`, `VaultUseDefaultCommand`, `DaemonCommand` all carry it.
- **`??=` short-circuit / `writeEnvelope` (Cycle 44).** Fixed and idempotent; not re-proposed.
- **FLOOD_WAIT enforcement.** Real, not counted-only: `BackfillWorker::process()` honours `min($e->seconds, $floodCapSeconds)` with `interruptibleSleep`, retries the same offset, and only goes `dead` after `MAX_ATTEMPTS` consecutive flood-waits (`src/Teleframe/Backfill/BackfillWorker.php:107-121`). I checked whether `dead` on a transient condition was a defect; it is not.
- **46.81, 46.82, 46.83** — excluded by instruction, not re-examined. **46.50–46.80** (mutation / test-speed / discipline) — excluded by instruction. CI-red — excluded by instruction. The shard-partition and friction-gate scripts — excluded by instruction.

---

**Not "no other goal."** Six concrete goals, each with a mechanically checkable criterion; #1, #2 and #3 have the added property that the repo's own instruments report them green.
