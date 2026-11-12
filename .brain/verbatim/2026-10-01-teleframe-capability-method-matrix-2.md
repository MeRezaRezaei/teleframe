Child level L2. Repo /home/me/Documents/projects/teleframe. Create ONE file: docs/schema/capability-method-matrix.md

WORK FAST AND WRITE EARLY. Two previous attempts at this exact task were killed by an operator interrupt before writing anything. Read ONLY what you need, then write the file, then verify. Do not spend the whole budget reading. If uncertain about a detail, write your best version and mark the uncertainty in your return.

You MAY nest a child (L3) to read the capabilities section while you read the allowlist — up to depth 5. Do not delegate the writing.

READ FIRST (skim, don't study): docs/schema/mtproto-data-shape-map.md is DONE (committed ea613a63). It maps method -> return type and gives a fetcher per referenced type. Build the CAPABILITY dimension on top; do not duplicate or edit it.

Other lanes own docs/schema/model-relation-gap.md, docs/schema/ingest-stage-1-record.md and tests/Laravel/Backfill/HistoryIngestContractTest.php. Edit ONLY your one file.

Purpose (operator): "until this point we can say we know what kind of method needs what models for ingesting and this is the final full map you must make to later on make the ingest and this lets you request for any misiong data while you ingest".

Sources:
- docs/verbatim-goals.md, the "Version One readiness" heading = recorded scores/blockers. Primary input; read this FIRST, it tells you what each capability needs.
- src/Schema/schema/methods-mtproto.json = 823 methods, {id, params, return, errors, wire:{callable,reason}}.
- src/Teleframe/Warm/LiveEndpointPolicy.php = allowlist, exactly SIX: users.getUsers, users.getFullUser, help.getConfig, help.getNearestDc, auth.getPassword, account.getPassword. Analyse, never alter.

Capabilities (operator's milestone "i want the package verson one to be ready as soon as posible"):
V1.1 Notification/logger core; V1.2 Telegram as permanent backup storage; V1.3 Laravel DB auto-dump + hash backup; V1.4 mtproto-all; V1.5 Telegram Passport; V1.6 Bot/user app framework.

Already measured:
- V1.1 blocker: both allowlisted users.* take InputUser, which carries access_hash as INPUT, so they only re-verify a hash already held. Every source of a peer's access_hash (messages.getDialogs, getHistory, updates.getState) is outside the allowlist. Circular, therefore structurally unprovable.
- V1.5 needs auth.sendCode + auth.signIn PLUS an interactive code from a human at a keyboard.
- chats.getChats is NOT in the catalog.
- A live Temporal server exists at 127.0.0.1:7233 dispatching this package's workflow types. No RoadRunner binary, so activity execution cannot run.
- 201 constructors carry at least one reference.

The matrix must contain:
1. A row per capability and method: method, catalog id, wire.callable, inside-allowlist yes/no, why that capability needs it. Cite file:line or the catalog path.
2. Per capability, the ORDERED REQUEST LIST: exact sequence of methods an ingestor calls when it receives an update and finds a dependent row missing. Concrete and ordered.
3. A "blocked by" column with the precise reason, using exactly these five categories: NOT-CATALOGUED / NOT-CALLABLE / NOT-ALLOWLISTED / NEEDS-HUMAN / NEEDS-DEPLOYMENT. Conflating these produced a wrong finding earlier in this project.
4. Escape-hatch analysis: per capability, can it work read-only without widening the allowlist, or is it structurally impossible? V1.1 is structurally impossible (circular). Prove or refute each.
5. Closing summary grouped by who can act: package source change / configuration only / CI deployment / the operator.

Constraints:
- Every command bounded with timeout -k 5 <secs>.
- Do NOT contact Telegram. No live RPC, no warm lane, no prove-real-account.
- Do NOT connect to any database; do NOT read credentials or .env files.
- No full test suite, no composer verify, no phpstan over src.
- Do NOT alter the allowlist. Do not commit or push.
- Cite file:line for every claim. Mark unverified as UNVERIFIED.

Verify before declaring done:
- Doc exists and is substantial.
- Re-verify at least 8 of your own claims, state which.
- git status --short shows exactly one new file, yours.
- Delete any sentence you did not verify.

Return: 1) path + size 2) rows filled, and which capabilities are provably impossible under the current allowlist 3) the ordered request lists 4) what you could not determine and why 5) any real defect (file:line), not fixed.

Evidence before assertions.

I'll start by reading the primary inputs, then write early.

Clean tree. Reading the three primary sources in parallel now.

Good. Now the allowlist and catalog facts.

Important findings. Let me verify the `auth.getPassword` and `chats.*` absences.

Two notable findings. Verifying precisely.

I have enough. Let me verify the InputUser access_hash line and the V1.2/V1.3/V1.6 surfaces quickly, then write.

`auth.getPassword` absence is already recorded in existing evidence. Now writing the file.

Written. Now verification — 8+ of my own claims.

Two corrections needed. Checking precisely.

One imprecise claim found. Fixing it.

Now the final verification sweep, including a check that no unverified claim remains.

One inconsistency left in the V1.2 heading. Fixing, then final check.

Done. The two other untracked paths appeared while I worked — those are the other lanes' files (`ingest-stage-1-record.md`, `tests/Laravel/Backfill/`), not mine.

## 1. Path + size

`docs/schema/capability-method-matrix.md` — **429 lines, 30,096 bytes**, one new file, no other edits (`git diff --stat` empty).

## 2. Rows filled, and what is provably impossible

**39 method rows** across all six capabilities, plus 5 collected ordered chains in §4. Category usage: NOT-ALLOWLISTED ×21, NEEDS-HUMAN ×7, NOT-CATALOGUED ×6, NOT-CALLABLE ×4, NEEDS-DEPLOYMENT ×2.

**Provably impossible read-only under the current allowlist:**
- **V1.1** — proved from `api_full.tl:22`: `access_hash` is an *input* to `inputUser`, so both allowlisted `users.*` methods can only re-verify a hash. Every source of one is denied. Circular.
- **V1.2** (Telegram half) — its 3-method chain is denied; `upload.getFile` verb-denied twice.
- **V1.5** — and widening would *not* help: NEEDS-HUMAN survives any policy change.
- **V1.4** — provably satisfiable, already discharged offline, needs no live call.

**Refuted one of my own inputs:** the brief's "chats.getChats is NOT in the catalog" is true but incomplete — `messages.getChats` (`0x49e9528f`) and `messages.getFullChat` (`0xaeb00b34`) **do** exist, are callable, and the former takes a bare `Vector<long>` — **no `access_hash`**. That makes the chat chain the only one blocked by policy alone rather than by circularity, and it is my top package-source recommendation.

## 3. Ordered request lists

§4 collects five: peer `user` missing (5 steps, **deadlocks at step 3** — step 3 needs what step 4 supplies and step 4 is denied), `chat` missing (4 steps, **policy-only blocked**), dangling `reply_to`/forward (3 steps; step 3 — mark unresolved — is the only step in any list needing no RPC), media (1), backup chunk (3). Each per-capability list is also inline in §2.

## 4. Could not determine

- Whether any of the 36 `callable=false` methods is one V1.4 actually needs — I read the three `wire.reason` *classes*, not all 36 against the 36-dial test.
- Whether `messages.getChats`/`getFullChat` are *substantively* safe reads — catalog + verb check only; the safety case is the owner's call under `LiveEndpointPolicy:20-22`.
- The V1.3 dumper config key — reported the `'null'` default as recorded, not a key I read.
- `PassportConfig::botId()` file:line — behaviour cited to the recorded live response instead.

## 5. Real defects found, not fixed

1. **`src/Teleframe/Warm/LiveEndpointPolicy.php:88-90`** — allowlist entry `auth.getPassword` names a method **absent from the 823-method catalog** (verified by parse). It can never do what its comment claims; an allowlist that cannot fire is a gate that silently does not gate. Not fixed — I may not alter the allowlist. Already noted at `docs/evidence/v1-live-reachability.md:50`.
2. **`docs/schema/mtproto-data-shape-map.md:65`** — the `Chat → chats.getChats (ABSENT)` row omits the existing `messages.getChats`, so the next agent re-derives it. Not fixed — that file is DONE and another lane owns it.
3. **`docs/verbatim-goals.md`, V1.3 row** — "4-GiB chunks" is4×10⁹ bytes; `ChunkPlanner.php:55` is **3.90625 GiB**, and `:53` (1.953125 GiB) is the *default* cap, so a stock install gets half the recorded size.

**Self-correction during verification:** I had written "4 GiB chunks (`ChunkPlanner.php:53-55`)" from the brief. Line-reading showed `:53-55` are two cap constants, not 4 GiB. Corrected in three places rather than left as an inherited error.

**Claims re-verified (10):** `api_full.tl:22` access_hash; all six `LIVE_SAFE` entries at `:76,79,82,85,88,92` and block bounds `:75-95`; `DESTRUCTIVE_VERBS` containing `upload`/`send`/`sign`/`read`/`set`/`edit` at `:59-63`; shape map `:23` (201) and `:142-155`; `TelegramVault.php:916` (loop) and `:935` (`upload.getFile` call); `setPassportDataErrors` zero PHP implementation repo-wide (JSON spec hits only); `ChunkPlanner.php:47` PART_SIZE and `:55` PREMIUM_CAP; evidence `:50` and `:149`.

No live RPC, no warm lane, no database, no credentials, no allowlist change, no commit.
