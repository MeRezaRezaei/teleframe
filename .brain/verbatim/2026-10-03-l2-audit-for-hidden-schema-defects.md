Child level L2. Repo /home/me/Documents/projects/teleframe. **READ-ONLY — produce a REPORT. You may spawn sub-agents (depth 3) for independent sub-reads, each also read-only.**

**You own NO files. Do not edit, commit, or push. `/tmp` probes only.** 5 other lanes run
concurrently on other files; ignore them.

=== THE JOB ===

We just completed a cycle that found and fixed six real, LIVE-proven defects against the
operator's real Telegram account. **Find the NEXT ones.** I want the highest-potential
remaining friction, ranked and proven — not a list.

**Calibration — these are ALREADY FIXED, do not re-report them:**
1. `bin/scan-credentials.php`'s `ALPHABET` was `[A-Za-z0-9+/]`, so url-safe base64 — the shape
   of a real Pyrogram/Telethon `StringSession` — was invisible to the credential guard. Fixed
   (plus a structural discriminator, because the naive fix turned the repo red).
2. `StreamSocket::read()` conflated a read TIMEOUT with EOF. Fixed (three-way classification,
   bounded retry, `isReadTimeout()`).
3. `MirrorFactWriter::placeRow()` bare-inserted unaddressable rows under `0/0` where a key
   column had `->default(0)`. Fixed (skip with a clue).
4. `PortabilityScanner` only understood `foreign([...],'name')` and folded the constraint name
   into the column list. Fixed.
5. `UNPLACEABLE_KEY_TABLES` pinned two healthy tables as broken (the oracle did not model the
   peer-pair key source). Fixed.
6. `MirrorNestedSourceWalker` matched `messages.dialogs` while the wire sends bare `dialogs`.
   Fixed. TL `bytes` into a `TEXT` column. Fixed (bin2hex). Bare defaultless `constructor` on 49
   tables. Fixed.

**The PATTERN to hunt — this is what I actually want.** Every one of the six was the same class:
**a gate, scanner, or resolver that was faithful to an INTERNAL CONVENTION and blind to the
actual input.** Concretely, hunt for:
- a scanner/parser that understands one spelling of a construct when the language allows others
- a resolver/lookup keyed on an internal name (namespace-qualified ctor, symbol name, column
  alias) while the real input uses a different form
- a test fixture that models the internal convention rather than the wire (this one hid a bug
  behind 4 GREEN tests)
- an allow-list, baseline, or gate constant that compares against an internal enumeration and so
  cannot see an external addition
- a declared-but-never-read field, or a computed-but-never-consumed value (e.g. `hexColumns`
  was computed twice and read nowhere — that one was LIVE-proven)
- an error classifier that misses a real driver error (MySQL 1364/1366 were missed because the
  message lacks `NOT NULL`)
- a default/COALESCE/empty-string that silently converts "wrong shape" into "valid-looking row"

**Where to look, in priority order:**
- `src/Schema/Mirror/` — the resolver/decomposer/writer/catalog chain. It is the newest, least
  battle-tested code and it has produced 4 of the 6 defects.
- `src/Schema/Mirror/Ddl/` and `src/Laravel/Migrations/*.php` — the shipped DDL vs the catalog
  vs what the resolver actually writes.
- `bin/*.php` — other scanners (`scan-credentials.php` is fixed; are its other rules as narrow?).
- `src/Teleframe/Ingest/` — the ingest path.
- `src/Core/MTProto/TL/` — the TL registry/codec.

=== HOW TO PROVE A FINDING (this is the part that matters) ===

A suspicion is worthless. For each finding:
- quote the defective code at `file:line`
- state the SPECIFIC input that it fails on
- **demonstrate it**: a `/tmp` probe, or a mutation (copy a test to `/tmp`, break the thing it
  claims to guard, observe whether it goes RED — a test that stays green when you break its
  subject is PROVEN vacuous)
- state the blast radius: what real bug would ship unnoticed

**Prefer 3 PROVEN findings over 15 suspicions.** A short list I can act on beats a long list I
have to verify. If you find nothing beyond calibration, say so plainly — that is a legitimate
result, not a failure. Do not pad.

=== A SPECIFIC LEAD — check this first, it may be the highest-value one ===

The `tf_messages` write path is `UpdateIngestor::writeMessage()`
(`src/Teleframe/Ingest/UpdateIngestor.php:386`) which upserts on
`['account_id','id']`. The docblock at `src/Laravel/Console/BackfillCommand.php:36-38` claims
the key is `(account_id, peer_type, peer_id, id)`. **If that docblock and the code disagree,
that is the same class of defect** — an internal document (or an internal key convention) that
does not describe reality. Another lane is investigating the collision itself; **do not
duplicate it.** Instead, sweep for OTHER docblocks/comments in `src/` that assert a key, a
column list, a count, or a contract that the code does not honour. A lying comment is a defect:
it is what the next agent trusts. Report the 3 worst.

=== HARD CONSTRAINTS ===
- **READ-ONLY. No DB writes. No `.env` content printed. No live Telegram. No live gate.**
- Do not edit, commit, or push. `/tmp` probes only.
- Every command carries a timeout: `timeout -k 5 <secs> <cmd>`.
- Zero-regex: `src/Core/*`, `src/Teleframe/*`, `src/Teleframe/Handler/*` are strictly
  zero-`preg_*`. Flag any recommended fix that would need regex there.

=== RETURN ===
A ranked list of up to ~6 findings, each with: `file:line`, the quoted defect, the specific
failing input, your proof, the blast radius, and the one-line fix. Lead with the worst. Mark
each finding MEASURED or INFERRED. Nothing unsubstantiated.

I'll start by orienting in the repo, then fan out read-only sub-agents for independent sub-reads.

## Objective
- Find and rank up to ~6 new, proven friction defects in `/home/me/Documents/projects/teleframe`, focused on gates/resolvers that trust internal conventions over actual inputs.
- Produce a read-only report with quoted code, concrete failing input, `/tmp` proof, blast radius, one-line fix, and `MEASURED` or `INFERRED` status.

## Important Details
- Strictly read-only: own no files; do not edit, commit, push, perform DB writes, print `.env`, use live Telegram, or run a live gate. `/tmp` probes only.
- Every command must use `timeout -k 5 <secs> <cmd>`.
- May spawn read-only sub-agents to depth 3.
- Ignore five concurrent lanes and existing unrelated working-tree changes.
- Prefer 3 proven findings over suspicions; do not pad. A lying contract/comment counts as a defect.
- Hunt pattern: scanners/parsers supporting only one spelling; resolvers keyed on internal names; fixtures modeling internal rather than wire shapes; baselines/enums unable to see external additions; computed/declared but unused fields; incomplete error classifiers; defaults/COALESCE/empty strings masking wrong-shaped input.
- Priority areas: `src/Schema/Mirror/`, `src/Schema/Mirror/Ddl/`, `src/Laravel/Migrations/*.php`, `bin/*.php`, `src/Teleframe/Ingest/`, `src/Core/MTProto/TL/`.
- Zero-regex constraint: `src/Core/*`, `src/Teleframe/*`, and `src/Teleframe/Handler/*` must contain no `preg_*`; flag any proposed fix requiring regex there.
- Already fixed; do not re-report:
  - `bin/scan-credentials.php` missed URL-safe base64 and needed a structural discriminator.
  - `StreamSocket::read()` conflated timeout with EOF; now has three-way classification, bounded retry, and `isReadTimeout()`.
  - `MirrorFactWriter::placeRow()` wrote unaddressable `0/0` rows.
  - `PortabilityScanner` only handled `foreign([...],'name')` and misparsed columns.
  - `UNPLACEABLE_KEY_TABLES` incorrectly pinned two healthy tables.
  - `MirrorNestedSourceWalker` expected `messages.dialogs` instead of wire-level `dialogs`.
  - Also already fixed: TL `bytes` written into `TEXT` via `bin2hex`; bare defaultless `constructor` on 49 tables.
- Specific lead: `UpdateIngestor::writeMessage()` at `src/Teleframe/Ingest/UpdateIngestor.php:386` upserts on `['account_id','id']`, while `src/Laravel/Console/BackfillCommand.php:36-38` claims `(account_id, peer_type, peer_id, id)`. Another lane owns the collision investigation; do not duplicate it. Instead find the three worst other docblocks/comments under `src/` asserting keys, column lists, counts, or contracts that code does not honor.

## Work State
### Completed
- Confirmed repository branch is `main`; HEAD is `f8b0e869`.
- Observed unrelated concurrent changes:
  - Modified: `docs/verbatim-goals.md`
  - Modified: `src/Schema/schema/mirror-catalog.json`
  - Untracked: `src/Laravel/Migrations/2026_09_29_000400_create_tf_chats_access_hash_table.php`
  - Untracked: `tests/Core/MTProto/Transport/VaultMtprotoAnswererReadTimeoutTest.php`
- Listed `src/Schema/Mirror/`, `src/Schema/Mirror/Ddl/`, and `bin/` contents.
- No defect has yet been quoted, probed, or ranked.

### Active
- Investigation has only oriented in the repository.
- No sub-agent probes or targeted source reads have yet been reported.

### Blocked
- (none)

## Next Move
1. Inspect resolver/decomposer/writer/catalog code and search `src/` for key, column-list, count, and contract claims; exclude the already-owned `tf_messages` collision.
2. For each strong candidate, copy or write only under `/tmp`, break the claimed invariant with a concrete external-shaped input, and record whether the existing guard/test goes red before drafting the ranked report.

## Relevant Files
- `/home/me/Documents/projects/teleframe/src/Schema/Mirror/`: highest-priority resolver/decomposer/writer chain.
- `/home/me/Documents/projects/teleframe/src/Schema/Mirror/Ddl/`: shipped DDL/type modeling.
- `/home/me/Documents/projects/teleframe/src/Schema/schema/mirror-catalog.json`: catalog currently modified by another lane.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/*.php`: migration contracts and keys; another lane owns `2026_09_29_000400_create_tf_chats_access_hash_table.php`.
- `/home/me/Documents/projects/teleframe/bin/*.php`: scanner/gate review; `scan-credentials.php` finding is already fixed.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Ingest/UpdateIngestor.php`: contains `writeMessage()` around line 386; collision itself belongs to another lane.
- `/home/me/Documents/projects/teleframe/src/Laravel/Console/BackfillCommand.php:36-38`: contains the misleading message-key claim.
- `/home/me/Documents/projects/teleframe/src/Core/MTProto/TL/`: TL registry/codec review area; strictly zero-regex.
- `/home/me/Documents/projects/teleframe/src/Teleframe/`: ingest and runtime review area; strictly zero-regex.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Handler/`: review area; strictly zero-regex.
- `/home/me/Documents/projects/teleframe/graphify-out/`: repository knowledge graph; prefer focused `graphify query` over broad `GRAPH_REPORT.md` reads.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Find and rank up to ~6 new friction defects in `/home/me/Documents/projects/teleframe`, prioritizing guards/resolvers that trust internal conventions over actual inputs.
- Deliver a read-only report with quoted claims/code, concrete failing input, `/tmp` proof, blast radius, minimal fix, and `MEASURED` or `INFERRED` status.

## Important Details
- Strictly read-only: do not edit, commit, push, write a real DB, print `.env`, contact live Telegram, or run live gates. Scratch probes only under `/tmp`.
- Every shell command must be wrapped as `timeout -k 5 <secs> <cmd>`.
- Prefer proven findings; do not pad. A lying contract/docblock counts as a defect.
- Hunt: single-spelling scanners/parsers, internal-name keying, internal-shaped fixtures, blind baselines/enums, unused declared fields, incomplete classifiers, and defaults masking malformed input.
- `src/Core/*` and `src/Teleframe/*` are strictly zero-regex; fixes there must use tokenizer/string/`sscanf` approaches.
- Exclude the separately owned `tf_messages` collision: `UpdateIngestor::writeMessage()` uses `['account_id','id']`, while `src/Laravel/Console/BackfillCommand.php:36-38` claims `(account_id, peer_type, peer_id, id)`.
- `src/Teleframe/Handler/` belongs to another lane; do not investigate.
- Do not re-report already fixed defects:
  - `bin/scan-credentials.php` URL-safe base64 coverage.
  - `StreamSocket::read()` timeout/EOF conflation.
  - `MirrorFactWriter::placeRow()` unaddressable `0/0` rows.
  - `PortabilityScanner` `foreign([...],'name')` and column parsing.
  - `UNPLACEABLE_KEY_TABLES` incorrectly pinning healthy tables.
  - `MirrorNestedSourceWalker` expecting `messages.dialogs` rather than wire-level `dialogs`.
  - TL `bytes` written into `TEXT` via `bin2hex`.
  - Bare defaultless `constructor` on 49 tables.
- Repository is branch `main`, HEAD `f8b0e869`.
- Unrelated working-tree changes must not be touched:
  - Modified: `docs/verbatim-goals.md`, `src/Schema/schema/mirror-catalog.json`.
  - Untracked: `src/Laravel/Migrations/2026_09_29_000400_create_tf_chats_access_hash_table.php`, `tests/Core/MTProto/Transport/VaultMtprotoAnswererReadTimeoutTest.php`.

## Work State
### Completed
- Oriented in repository and listed target directories.
- Dispatched five parallel read-only defect-hunting agents:
  - `src/Schema/Mirror/`: `cdd9f024-8587-402f-bb41-77b5d69f3655`.
  - DDL/migrations/catalog/fixtures: `389d8bcf-2892-4137-8af9-c90f58bc2b32`.
  - `bin/*.php`: `ec5415d8-e446-4c41-9b74-ac01498449d7`.
  - `src/Core/MTProto/TL/`: `330e3a59-f7cc-45ff-afbb-61c8db2da50e`.
  - `src/Teleframe/` excluding `Handler/` and `writeMessage()`: `3d08e381-d0b6-41cd-af7c-a45c17c6023c`.
- Each lane was instructed to use `/tmp` probes, enforce command timeouts, report at most three ranked findings, and explicitly list sound areas.

### Active
- Five delegated investigations are running; no results have been collected yet.
- No candidate defect has yet been quoted, probed, or ranked in the parent investigation.

### Blocked
- (none)

## Next Move
1. Call `get_delegation_status` for all five task IDs, optionally with `wait_ms`, and collect their findings and proof outputs.
2. Deduplicate results, exclude owned/already-fixed issues, retain only concrete evidence, and produce the ranked final report with correct `file_path:line` references and `MEASURED`/`INFERRED` labels.

## Relevant Files
- `/home/me/Documents/projects/teleframe/src/Schema/Mirror/`: resolver, registry, writer, and decomposer review area.
- `/home/me/Documents/projects/teleframe/src/Schema/Mirror/Ddl/`: shipped DDL/type modeling.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/*.php`: migration shapes, keys, defaults, and writer compatibility.
- `/home/me/Documents/projects/teleframe/src/Schema/schema/mirror-catalog.json`: read-only catalog currently modified by another lane.
- `/home/me/Documents/projects/teleframe/bin/*.php`: standalone gates/scanners.
- `/home/me/Documents/projects/teleframe/src/Core/MTProto/TL/`: zero-regex TL tokenizer, registry, loaders, and codec.
- `/home/me/Documents/projects/teleframe/src/Schema/config/curated-methods.json`: TL curated-method consumers.
- `/home/me/Documents/projects/teleframe/src/Schema/schema/methods-mtproto.json`: MTProto schema structure.
- `/home/me/Documents/projects/teleframe/src/Schema/schema/methods-botapi.json`: Bot API schema structure.
- `/home/me/Documents/projects/teleframe/src/Teleframe/`: runtime/ingest review area, excluding `Handler/`.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Ingest/UpdateIngestor.php`: `writeMessage()` near line 386 is excluded.
- `/home/me/Documents/projects/teleframe/src/Laravel/Console/BackfillCommand.php:36-38`: excluded misleading message-key claim.
- `/home/me/Documents/projects/teleframe/graphify-out/`: repository knowledge graph; prefer focused `graphify query`.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Find and rank up to ~6 new friction defects in `/home/me/Documents/projects/teleframe`, prioritizing guards/resolvers that trust internal conventions over actual inputs.
- Deliver a read-only report with quoted claims/code, concrete failing input, `/tmp` proof, blast radius, minimal fix, and `MEASURED` or `INFERRED` status.

## Important Details
- Strictly read-only: do not edit, commit, push, write a real DB, print `.env`, contact live Telegram, or run live gates. Scratch probes only under `/tmp`.
- Wrap every shell command as `timeout -k 5 <secs> <cmd>`.
- Prefer proven findings; do not pad. A lying contract/docblock counts as a defect.
- Hunt single-spelling scanners/parsers, internal-name keying, internal-shaped fixtures, blind baselines/enums, unused declared fields, incomplete classifiers, and defaults masking malformed input.
- `src/Core/*` and `src/Teleframe/*` are strictly zero-regex; fixes there must use tokenizer/string/`sscanf` approaches.
- Exclude the separately owned `tf_messages` collision: `UpdateIngestor::writeMessage()` uses `['account_id','id']`, while `src/Laravel/Console/BackfillCommand.php:36-38` claims `(account_id, peer_type, peer_id, id)`.
- Exclude `src/Teleframe/Handler/`.
- Do not re-report fixed defects:
  - `bin/scan-credentials.php` URL-safe base64 coverage.
  - `StreamSocket::read()` timeout/EOF conflation.
  - `MirrorFactWriter::placeRow()` unaddressable `0/0` rows.
  - `PortabilityScanner` `foreign([...],'name')` and column parsing.
  - `UNPLACEABLE_KEY_TABLES` incorrectly pinning healthy tables.
  - `MirrorNestedSourceWalker` expecting `messages.dialogs` rather than wire-level `dialogs`.
  - TL `bytes` written into `TEXT` via `bin2hex`.
  - Bare defaultless `constructor` on 49 tables.
- Repository: branch `main`, HEAD `f8b0e869`.
- Do not touch unrelated working-tree changes:
  - Modified: `docs/verbatim-goals.md`, `src/Schema/schema/mirror-catalog.json`.
  - Untracked: `src/Laravel/Migrations/2026_09_29_000400_create_tf_chats_access_hash_table.php`, `tests/Core/MTProto/Transport/VaultMtprotoAnswererReadTimeoutTest.php`.

## Work State
### Completed
- Oriented in the repository and listed target directories.
- Dispatched five read-only defect-hunting agents with `/tmp` probe, timeout, ranking, and sound-area requirements.
- Collected the termination state of `src/Schema/Mirror/` task `cdd9f024-8587-402f-bb41-77b5d69f3655`; it was canceled after 60,011 ms with `canceled: child session ended without TurnComplete`.

### Active
- Results remain uncollected for:
  - DDL/migrations/catalog/fixtures: `389d8bcf-2892-4137-8af9-c90f58bc2b32`.
  - `bin/*.php`: `ec5415d8-e446-4c41-9b74-ac01498449d7`.
  - `src/Core/MTProto/TL/`: `330e3a59-f7cc-45ff-afbb-61c8db2da50e`.
  - `src/Teleframe/` excluding `Handler/` and `writeMessage()`: `3d08e381-d0b6-41cd-af7c-a45c17c6023c`.
- No candidate defect has yet been quoted, probed, deduplicated, or ranked in the parent investigation.

### Blocked
- The delegated `src/Schema/Mirror/` investigation produced no result because task `cdd9f024-8587-402f-bb41-77b5d69f3655` was canceled.

## Next Move
1. Call `get_delegation_status` for task IDs `389d8bcf-2892-4137-8af9-c90f58bc2b32`, `ec5415d8-e446-4c41-9b74-ac01498449d7`, `330e3a59-f7cc-45ff-afbb-61c8db2da50e`, and `3d08e381-d0b6-41cd-af7c-a45c17c6023c`.
2. Independently inspect `src/Schema/Mirror/`, then deduplicate all evidence, exclude owned/already-fixed issues, and produce the ranked report with exact `file_path:line` references and `MEASURED`/`INFERRED` labels.

## Relevant Files
- `/home/me/Documents/projects/teleframe/src/Schema/Mirror/`: resolver, registry, writer, and decompressor review area; delegated task canceled.
- `/home/me/Documents/projects/teleframe/src/Schema/Mirror/Ddl/`: shipped DDL/type modeling.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/*.php`: migration shapes, keys, defaults, and writer compatibility.
- `/home/me/Documents/projects/teleframe/src/Schema/schema/mirror-catalog.json`: read-only catalog modified by another lane.
- `/home/me/Documents/projects/teleframe/bin/*.php`: standalone gates/scanners.
- `/home/me/Documents/projects/teleframe/src/Core/MTProto/TL/`: zero-regex TL tokenizer, registry, loaders, and codec.
- `/home/me/Documents/projects/teleframe/src/Schema/config/curated-methods.json`: TL curated-method consumers.
- `/home/me/Documents/projects/teleframe/src/Schema/schema/methods-mtproto.json`: MTProto schema structure.
- `/home/me/Documents/projects/teleframe/src/Schema/schema/methods-botapi.json`: Bot API schema structure.
- `/home/me/Documents/projects/teleframe/src/Teleframe/`: runtime/ingest review area, excluding `Handler/`.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Ingest/UpdateIngestor.php`: `writeMessage()` near line 386 is excluded.
- `/home/me/Documents/projects/teleframe/src/Laravel/Console/BackfillCommand.php:36-38`: excluded misleading message-key claim.
- `/home/me/Documents/projects/teleframe/graphify-out/`: repository knowledge graph; prefer focused `graphify query`.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

I have no tools available in this session — no file access, no shell, no `get_delegation_status`. I cannot collect the four pending task IDs (`389d8bcf…`, `ec5415d8…`, `330e3a59…`, `3d08e381…`) or inspect `src/Schema/Mirror/` myself, so continuing would mean guessing.

Please restart with a tool-enabled session (or re-attach the MCP delegation surface) and I'll resume at the next move: collect those four, sweep `src/Schema/Mirror/` directly, then dedupe against the excluded list and produce the ranked report.

## Objective
- Find and rank up to ~6 new friction defects in `/home/me/Documents/projects/teleframe`, prioritizing guards/resolvers that trust internal conventions over actual inputs.
- Deliver a read-only report with quoted claims/code, concrete failing input, `/tmp` proof, blast radius, minimal fix, and `MEASURED` or `INFERRED` status.

## Important Details
- Strictly read-only: do not edit, commit, push, write a real DB, print `.env`, contact live Telegram, or run live gates. Use scratch probes only under `/tmp`.
- Wrap every shell command as `timeout -k 5 <secs> <cmd>`.
- Prefer proven findings; do not pad. A lying contract/docblock counts as a defect.
- Hunt single-spelling scanners/parsers, internal-name keying, internal-shaped fixtures, blind baselines/enums, unused declared fields, incomplete classifiers, and defaults masking malformed input.
- `src/Core/*` and `src/Teleframe/*` are strictly zero-regex; fixes there must use tokenizer/string/`sscanf` approaches.
- Exclude the separately owned `tf_messages` collision: `UpdateIngestor::writeMessage()` uses `['account_id','id']`, while `src/Laravel/Console/BackfillCommand.php:36-38` claims `(account_id, peer_type, peer_id, id)`.
- Exclude `src/Teleframe/Handler/`.
- Do not re-report fixed defects:
  - `bin/scan-credentials.php` URL-safe base64 coverage.
  - `StreamSocket::read()` timeout/EOF conflation.
  - `MirrorFactWriter::placeRow()` unaddressable `0/0` rows.
  - `PortabilityScanner` `foreign([...],'name')` and column parsing.
  - `UNPLACEABLE_KEY_TABLES` incorrectly pinning healthy tables.
  - `MirrorNestedSourceWalker` expecting `messages.dialogs` rather than wire-level `dialogs`.
  - TL `bytes` written into `TEXT` via `bin2hex`.
  - Bare defaultless `constructor` on 49 tables.
- Repository: branch `main`, HEAD `f8b0e869`.
- Do not touch unrelated working-tree changes:
  - Modified: `docs/verbatim-goals.md`, `src/Schema/schema/mirror-catalog.json`.
  - Untracked: `src/Laravel/Migrations/2026_09_29_000400_create_tf_chats_access_hash_table.php`, `tests/Core/MTProto/Transport/VaultMtprotoAnswererReadTimeoutTest.php`.

## Work State
### Completed
- Oriented in the repository and listed target directories.
- Dispatched five read-only defect-hunting agents with `/tmp` probe, timeout, ranking, and sound-area requirements.
- Collected termination state for `src/Schema/Mirror/` task `cdd9f024-8587-402f-bb41-77b5d69f3655`: canceled after 60,011 ms with `canceled: child session ended without TurnComplete`.
- Determined that this session has no executable tool surface; the user was asked to restart with tools or re-attach the MCP delegation surface.

### Active
- Results remain uncollected for:
  - DDL/migrations/catalog/fixtures: `389d8bcf-2892-4137-8af9-c90f58bc2b32`.
  - `bin/*.php`: `ec5415d8-e446-4c41-9b74-ac01498449d7`.
  - `src/Core/MTProto/TL/`: `330e3a59-f7cc-45ff-afbb-61c8db2da50e`.
  - `src/Teleframe/` excluding `Handler/` and `writeMessage()`: `3d08e381-d0b6-41cd-af7c-a45c17c6023c`.
- No candidate defect has yet been quoted, probed, deduplicated, or ranked in the parent investigation.

### Blocked
- Delegated `src/Schema/Mirror/` task `cdd9f024-8587-402f-bb41-77b5d69f3655` was canceled without findings.
- Current session exposes no file, shell, `get_delegation_status`, or MCP tools, so the four pending task IDs cannot be collected and repository evidence cannot be inspected.

## Next Move
1. Restart with a tool-enabled session or re-attach the MCP delegation surface, then call `get_delegation_status` for `389d8bcf-2892-4137-8af9-c90f58bc2b32`, `ec5415d8-e446-4c41-9b74-ac01498449d7`, `330e3a59-f7cc-45ff-afbb-61c8db2da50e`, and `3d08e381-d0b6-41cd-af7c-a45c17c6023c`.
2. Independently inspect `src/Schema/Mirror/`, deduplicate all evidence against excluded/fixed issues, and produce the ranked report with exact `file_path:line` references and `MEASURED`/`INFERRED` labels.

## Relevant Files
- `/home/me/Documents/projects/teleframe/src/Schema/Mirror/`: resolver, registry, writer, and decompressor review area; delegated task canceled.
- `/home/me/Documents/projects/teleframe/src/Schema/Mirror/Ddl/`: shipped DDL/type modeling.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/*.php`: migration shapes, keys, defaults, and writer compatibility.
- `/home/me/Documents/projects/teleframe/src/Schema/schema/mirror-catalog.json`: read-only catalog modified by another lane.
- `/home/me/Documents/projects/teleframe/bin/*.php`: standalone gates/scanners.
- `/home/me/Documents/projects/teleframe/src/Core/MTProto/TL/`: zero-regex TL tokenizer, registry, loaders, and codec.
- `/home/me/Documents/projects/teleframe/src/Schema/config/curated-methods.json`: TL curated-method consumers.
- `/home/me/Documents/projects/teleframe/src/Schema/schema/methods-mtproto.json`: MTProto schema structure.
- `/home/me/Documents/projects/teleframe/src/Schema/schema/methods-botapi.json`: Bot API schema structure.
- `/home/me/Documents/projects/teleframe/src/Teleframe/`: runtime/ingest review area, excluding `Handler/`.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Ingest/UpdateIngestor.php`: excluded `writeMessage()` near line 386.
- `/home/me/Documents/projects/teleframe/src/Laravel/Console/BackfillCommand.php:36-38`: excluded misleading message-key claim.
- `/home/me/Documents/projects/teleframe/graphify-out/`: repository knowledge graph; prefer focused `graphify query`.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Find and rank up to ~6 new friction defects in `/home/me/Documents/projects/teleframe`, prioritizing guards/resolvers that trust internal conventions over actual inputs.
- Deliver a read-only report with quoted claims/code, concrete failing inputs, `/tmp` proofs, blast radius, minimal fixes, and `MEASURED` or `INFERRED` status.

## Important Details
- Strictly read-only: do not edit, commit, push, write a real DB, print `.env`, contact live Telegram, or run live gates. Use scratch probes only under `/tmp`.
- Wrap every shell command as `timeout -k 5 <secs> <cmd>`.
- Prefer proven findings; do not pad. A lying contract/docblock counts as a defect.
- Hunt single-spelling scanners/parsers, internal-name keying, internal-shaped fixtures, blind baselines/enums, unused declared fields, incomplete classifiers, and defaults masking malformed input.
- `src/Core/*` and `src/Teleframe/*` are strictly zero-regex; fixes there must use tokenizer/string/`sscanf` approaches.
- Exclude the separately owned `tf_messages` collision: `UpdateIngestor::writeMessage()` uses `['account_id','id']`, while `src/Laravel/Console/BackfillCommand.php:36-38` claims `(account_id, peer_type, peer_id, id)`.
- Exclude `src/Teleframe/Handler/`.
- Do not re-report fixed defects:
  - `bin/scan-credentials.php` URL-safe base64 coverage.
  - `StreamSocket::read()` timeout/EOF conflation.
  - `MirrorFactWriter::placeRow()` unaddressable `0/0` rows.
  - `PortabilityScanner` `foreign([...],'name')` and column parsing.
  - `UNPLACEABLE_KEY_TABLES` incorrectly pinning healthy tables.
  - `MirrorNestedSourceWalker` expecting `messages.dialogs` rather than wire-level `dialogs`.
  - TL `bytes` written into `TEXT` via `bin2hex`.
  - Bare defaultless `constructor` on 49 tables.
- Repository: branch `main`, HEAD `f8b0e869`.
- Current unrelated working-tree changes must not be touched:
  - Modified: `docs/verbatim-goals.md`, `src/Core/MTProto/Client.php`, `src/Laravel/Console/BackfillCommand.php`, `src/Schema/schema/mirror-catalog.json`.
  - Untracked: `src/Laravel/Migrations/2026_09_29_000400_create_tf_chats_access_hash_table.php`, `tests/Core/MTProto/ClientReadTimeoutEvictionTest.php`, `tests/Core/MTProto/Transport/VaultMtprotoAnswererReadTimeoutTest.php`.

## Work State
### Completed
- Oriented in the repository and listed the principal review areas.
- Dispatched five read-only defect-hunting agents.
- Verified all delegated tasks are canceled without findings:
  - `cdd9f024-8587-402f-bb41-77b5d69f3655` — `src/Schema/Mirror/`.
  - `389d8bcf-2892-4137-8af9-c90f58bc2b32` — DDL/migrations/catalog/fixtures.
  - `ec5415d8-e446-4c41-9b74-ac01498449d7` — `bin/*.php`.
  - `330e3a59-f7cc-45ff-afbb-61c8db2da50e` — `src/Core/MTProto/TL/`.
  - `3d08e381-d0b6-41cd-af7c-a45c17c6023c` — `src/Teleframe/` excluding `Handler/` and `writeMessage()`.
- Confirmed tool access is available, polled all four pending task IDs, checked Git state/HEAD, and listed `src/Schema/Mirror/**/*.php`.

### Active
- Direct inspection of `/home/me/Documents/projects/teleframe/src/Schema/Mirror/` has started; no candidate defect has yet been quoted, probed, deduplicated, or ranked.
- DDL/migrations/catalog/fixtures, `bin/*.php`, `src/Core/MTProto/TL/`, and `src/Teleframe/` still require direct inspection because their delegated tasks produced no results.

### Blocked
- No delegated findings remain available: every child session ended with `canceled: child session ended without TurnComplete`.
- The previous lack of executable tools is resolved; direct repository investigation can continue.

## Next Move
1. Read and trace the resolver, decomposer, writer, catalog, DDL, and migration contracts in `src/Schema/Mirror/`; validate any candidate using a bounded `/tmp` probe.
2. If Mirror yields too few proven defects, inspect `bin/*.php`, `src/Core/MTProto/TL/`, and eligible `src/Teleframe/` files directly, then produce the deduplicated ranked report with exact `file_path:line` evidence.

## Relevant Files
- `/home/me/Documents/projects/teleframe/src/Schema/Mirror/MirrorCatalog.php`: catalog loading and trust boundaries.
- `/home/me/Documents/projects/teleframe/src/Schema/Mirror/MirrorFactWriter.php`: fact placement and row-writing behavior.
- `/home/me/Documents/projects/teleframe/src/Schema/Mirror/MirrorTableResolver.php`: table resolution conventions.
- `/home/me/Documents/projects/teleframe/src/Schema/Mirror/MirrorNestedSource.php`: nested wire-source handling.
- `/home/me/Documents/projects/teleframe/src/Schema/Mirror/MirrorNestedSourceWalker.php`: nested-source traversal; avoid the already-fixed `messages.dialogs` issue.
- `/home/me/Documents/projects/teleframe/src/Schema/Mirror/MirrorFieldDecomposer.php`: field decomposition and malformed-input handling.
- `/home/me/Documents/projects/teleframe/src/Schema/Mirror/MirrorChunkDecomposer.php`: chunk decomposition.
- `/home/me/Documents/projects/teleframe/src/Schema/Mirror/MirrorFactDecomposer.php`: fact decomposition.
- `/home/me/Documents/projects/teleframe/src/Schema/Mirror/MirrorCtorSplitter.php`: constructor splitting.
- `/home/me/Documents/projects/teleframe/src/Schema/Mirror/MirrorTable.php`: table model and claimed invariants.
- `/home/me/Documents/projects/teleframe/src/Schema/Mirror/MirrorTableEntry.php`: table entry parsing/modeling.
- `/home/me/Documents/projects/teleframe/src/Schema/Mirror/MirrorSchemaException.php`: schema error signaling.
- `/home/me/Documents/projects/teleframe/src/Schema/Mirror/Ddl/`: shipped DDL/type modeling.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/*.php`: migration keys, defaults, and writer compatibility.
- `/home/me/Documents/projects/teleframe/src/Schema/schema/mirror-catalog.json`: read-only catalog currently modified by another lane.
- `/home/me/Documents/projects/teleframe/bin/*.php`: standalone gates/scanners.
- `/home/me/Documents/projects/teleframe/src/Core/MTProto/TL/`: zero-regex TL tokenizer, registry, loaders, and codec.
- `/home/me/Documents/projects/teleframe/src/Schema/config/curated-methods.json`: TL curated-method consumers.
- `/home/me/Documents/projects/teleframe/src/Schema/schema/methods-mtproto.json`: MTProto schema structure.
- `/home/me/Documents/projects/teleframe/src/Schema/schema/methods-botapi.json`: Bot API schema structure.
- `/home/me/Documents/projects/teleframe/src/Teleframe/`: runtime/ingest review area, excluding `Handler/`.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Ingest/UpdateIngestor.php`: exclude `writeMessage()` near line 386.
- `/home/me/Documents/projects/teleframe/src/Laravel/Console/BackfillCommand.php:36-38`: exclude the misleading message-key claim.
- `/home/me/Documents/projects/teleframe/graphify-out/`: repository knowledge graph; prefer focused `graphify query`.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Find, prove, and rank up to ~6 new friction defects in `/home/me/Documents/projects/teleframe`, prioritizing guards/resolvers that trust internal conventions over actual inputs.
- Deliver a read-only report with quoted claims/code, concrete failing inputs, `/tmp` proofs, blast radius, minimal fixes, and `MEASURED` or `INFERRED` status.

## Important Details
- Strictly read-only: do not edit, commit, push, write a real DB, print `.env`, contact live Telegram, or run live gates. Use scratch probes only under `/tmp`.
- Wrap every shell command as `timeout -k 5 <secs> <cmd>`.
- Prefer proven findings; do not pad. A lying contract/docblock counts as a defect.
- Hunt single-spelling scanners/parsers, internal-name keying, internal-shaped fixtures, blind baselines/enums, unused declared fields, incomplete classifiers, and defaults masking malformed input.
- `src/Core/*` and `src/Teleframe/*` are strictly zero-regex; fixes there must use tokenizer/string/`sscanf` approaches.
- Exclude the separately owned `tf_messages` collision: `UpdateIngestor::writeMessage()` uses `['account_id','id']`, while `src/Laravel/Console/BackfillCommand.php:36-38` claims `(account_id, peer_type, peer_id, id)`.
- Exclude `src/Teleframe/Handler/`.
- Do not re-report fixed defects:
  - `bin/scan-credentials.php` URL-safe base64 coverage.
  - `StreamSocket::read()` timeout/EOF conflation.
  - `MirrorFactWriter::placeRow()` unaddressable `0/0` rows.
  - `PortabilityScanner` `foreign([...],'name')` and column parsing.
  - `UNPLACEABLE_KEY_TABLES` incorrectly pinning healthy tables.
  - `MirrorNestedSourceWalker` expecting `messages.dialogs` rather than wire-level `dialogs`.
  - TL `bytes` written into `TEXT` via `bin2hex`.
  - Bare defaultless `constructor` on 49 tables.
- Repository is branch `main`, HEAD `f8b0e869`.
- Current unrelated working-tree changes must not be touched:
  - Modified: `docs/verbatim-goals.md`, `src/Core/MTProto/Client.php`, `src/Laravel/Console/BackfillCommand.php`, `src/Schema/schema/mirror-catalog.json`.
  - Untracked: `src/Laravel/Migrations/2026_09_29_000400_create_tf_chats_access_hash_table.php`, `tests/Core/MTProto/ClientReadTimeoutEvictionTest.php`, `tests/Core/MTProto/Transport/VaultMtprotoAnswererReadTimeoutTest.php`, `tests/Ingest/MysqlFaultInjectingConnection.php`.

## Work State
### Completed
- Oriented in the repository and listed the principal review areas.
- Dispatched five read-only defect-hunting agents; all ended canceled without findings:
  - `cdd9f024-8587-402f-bb41-77b5d69f3655` — `src/Schema/Mirror/`.
  - `389d8bcf-2892-4137-8af9-c90f58bc2b32` — DDL/migrations/catalog/fixtures.
  - `ec5415d8-e446-4c41-9b74-ac01498449d7` — `bin/*.php`.
  - `330e3a59-f7cc-45ff-afbb-61c8db2da50e` — `src/Core/MTProto/TL/`.
  - `3d08e381-d0b6-41cd-af7c-a45c17c6023c` — `src/Teleframe/` excluding `Handler/` and `writeMessage()`.
- Confirmed executable tool access, checked Git state/HEAD, and inventoried all 15 PHP files under `src/Schema/Mirror/` and `src/Schema/Mirror/Ddl/` (3152 lines total).

### Active
- Direct inspection of resolver, decomposer, writer, catalog, DDL, and migration contracts in `src/Schema/Mirror/` is underway.
- No candidate defect has yet been quoted, probed, deduplicated, or ranked.
- DDL/migrations/catalog/fixtures, `bin/*.php`, `src/Core/MTProto/TL/`, and eligible `src/Teleframe/` files still require direct inspection because delegated tasks produced no results.

### Blocked
- (none)

## Next Move
1. Read and trace `src/Schema/Mirror/` contracts; validate candidates with bounded `/tmp` probes.
2. If Mirror yields too few proven defects, inspect `bin/*.php`, `src/Core/MTProto/TL/`, and eligible `src/Teleframe/` files, then produce the deduplicated ranked report with exact `file_path:line` evidence.

## Relevant Files
- `/home/me/Documents/projects/teleframe/src/Schema/Mirror/MirrorCatalog.php`: catalog loading and trust boundaries.
- `/home/me/Documents/projects/teleframe/src/Schema/Mirror/MirrorFactWriter.php`: fact placement and row-writing behavior.
- `/home/me/Documents/projects/teleframe/src/Schema/Mirror/MirrorTableResolver.php`: table resolution conventions.
- `/home/me/Documents/projects/teleframe/src/Schema/Mirror/MirrorNestedSource.php`: nested wire-source handling.
- `/home/me/Documents/projects/teleframe/src/Schema/Mirror/MirrorNestedSourceWalker.php`: nested-source traversal; avoid the fixed `messages.dialogs` issue.
- `/home/me/Documents/projects/teleframe/src/Schema/Mirror/MirrorFieldDecomposer.php`: field decomposition and malformed-input handling.
- `/home/me/Documents/projects/teleframe/src/Schema/Mirror/MirrorChunkDecomposer.php`: chunk decomposition.
- `/home/me/Documents/projects/teleframe/src/Schema/Mirror/MirrorFactDecomposer.php`: fact decomposition.
- `/home/me/Documents/projects/teleframe/src/Schema/Mirror/MirrorCtorSplitter.php`: constructor splitting.
- `/home/me/Documents/projects/teleframe/src/Schema/Mirror/MirrorTable.php`: table model and claimed invariants.
- `/home/me/Documents/projects/teleframe/src/Schema/Mirror/MirrorTableEntry.php`: table entry parsing/modeling.
- `/home/me/Documents/projects/teleframe/src/Schema/Mirror/MirrorSchemaException.php`: schema error signaling.
- `/home/me/Documents/projects/teleframe/src/Schema/Mirror/Ddl/`: shipped DDL/type modeling.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/*.php`: migration keys, defaults, and writer compatibility.
- `/home/me/Documents/projects/teleframe/src/Schema/schema/mirror-catalog.json`: read-only catalog currently modified by another lane.
- `/home/me/Documents/projects/teleframe/bin/*.php`: standalone gates/scanners.
- `/home/me/Documents/projects/teleframe/src/Core/MTProto/TL/`: zero-regex TL tokenizer, registry, loaders, and codec.
- `/home/me/Documents/projects/teleframe/src/Schema/config/curated-methods.json`: TL curated-method consumers.
- `/home/me/Documents/projects/teleframe/src/Schema/schema/methods-mtproto.json`: MTProto schema structure.
- `/home/me/Documents/projects/teleframe/src/Schema/schema/methods-botapi.json`: Bot API schema structure.
- `/home/me/Documents/projects/teleframe/src/Teleframe/`: runtime/ingest review area, excluding `Handler/`.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Ingest/UpdateIngestor.php`: exclude `writeMessage()` near line 386.
- `/home/me/Documents/projects/teleframe/src/Laravel/Console/BackfillCommand.php:36-38`: exclude the misleading message-key claim.
- `/home/me/Documents/projects/teleframe/graphify-out/`: repository knowledge graph; prefer focused `graphify query`.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## First: the orchestration protocol

You are a delegated sub-agent working under this repository's orchestration protocol. That protocol — not this prompt, and not your own judgement — decides how work is planned, dispatched, judged and merged.

- `docs/ORCHESTRATION.md` — the protocol itself. Read it before you plan anything.
- `.brain/verbatim/` — the operator's own words, unedited. Read the ones bearing on your task. They outrank any summary of them, including this one.

Five obligations from it that cannot be missed:

**1. Register as your FIRST action — before reading, before planning, before any thinking out loud.** Append ONE row to the tail of `docs/agent-registry.md` in the project root (create it if absent), in exactly this shape:

`| `<agent-label>` | <LEVEL> | <rung> | <parent> | <artifact> | <started> | running |`

That is your first tool call: an agent that reads first can die in the gap between the two and leave nothing behind. codeg also writes an `agent_run` row for you, machinery-side, whatever you do — yours is the human-readable view a fresh parent reads to continue from exactly where you stopped.

**2. Your parent waits exactly 60 seconds for that row.** Inside the minute you are PROVED ALIVE, and your obligation from then on is COLLECTION, never diagnosis — never cancel a registered child for being quiet. Past the minute you are cancelled and re-dispatched, so bank your work as `wip` FIRST. A row proves you acted ONCE, never that you are still alive, so quiet is never on its own grounds to declare you dead.

**3. Reporting "done" leaves you UNEVALUATED, and evaluating you is your PARENT's duty, not yours.** Your parent must, in the same session: verify your claims independently (at minimum `git log` and the output you quoted), run the verification itself BEFORE merging, then decide **MERGE or FIRE MORE WORK** — those are the only two outcomes. Silently dropping your output is the same as
you having died.

**4. Commit early and often, and report the command you ran.** After every real edit; never end uncommitted. "It works" without quoted output is not a result. Before you read a field or write a test, grep for what actually WRITES it: six times in this project a subsystem read state that nothing produced and hand-stamped tests kept the suite green anyway. Never write a test that sets a field production does not set.

**5. Never ask the operator a question you could research and answer.** Decide it yourself and record it in `.brain/decisions/` with the alternatives and the why. Only a genuine high-level fork reaches a human. If you spawn sub-agents, pass your LEVEL down one rung and stop at L2: a nested agent's only parent is its parent, so depth is where observability ends.

## Liveness: register first, then beat

You are a delegated sub-agent. Your parent cannot see your context, your open files, or your reasoning — it sees only whether you produce output. Two obligations follow, and the parent enforces both.

**1. Register as your FIRST action — before reading the task, before planning, before any thinking out loud.** Append ONE line to the tail of `docs/agent-registry.md` in the project root (create it if absent) carrying: your agent label, your LEVEL, the ladder rung you are working on, your parent, the artefact you are assigned, and the current timestamp. This is a crash-resume ledger: if the process dies, a fresh parent reads that tail and continues from exactly where you stopped. A registration line is the only proof you were ever alive.

(`.brain/up/REGISTRY.md` is a POINTER to that file, kept for history. Do not
append there — it says so itself.)

**2. Then beat, every unit of work.** Each time you begin a unit of work, run one cheap shell command (`true`, `git status`, anything) so your parent observes output at least once a minute. A beat costs a second and buys you the right to keep working.

**The one-minute rule.** 60 seconds with no observable output and your parent CANCELS you and re-dispatches you. Not two minutes. Not 'a while'. One minute is the entire budget for answering your first action and for every beat after it. A child that thinks for longer than that is indistinguishable from one that has wedged, and codeg cannot tell them apart.

**What a cancel is NOT.** A cancel is not always your fault. If your parent aborts upstream you are cascaded, and that is a deliberate stop — do not read it as a verdict on your work. And if YOU are parked waiting for a human decision you are exempt from the deadline, because you are waiting on a person and nobody should cancel you for that.

Continue from the exact moment you stopped. You do not need to be told that you were interrupted.

This delegated task was interrupted before completion and is now being resumed. Re-read the original task from the earlier messages in this session, assess what has already been done (partial work may exist on disk), continue from where it stopped, and finish the ORIGINAL task. Do not take on any new work beyond that original scope.
Context on why the run was interrupted / resumed: codeg restarted while this agent was working; continuing the interrupted run

## Objective
- Find, prove, and rank up to ~6 new friction defects in `/home/me/Documents/projects/teleframe`, prioritizing guards/resolvers that trust internal conventions over actual inputs.
- Deliver a read-only report with quoted code/claims, concrete failing inputs, `/tmp` proofs, blast radius, minimal fixes, and `MEASURED` or `INFERRED` status.

## Important Details
- Read-only task: do not edit production files, commit, push, write a real DB, print `.env`, contact live Telegram, or run live gates; use only `/tmp` scratch probes.
- Repository orchestration protocol is mandatory: read `docs/ORCHESTRATION.md` before planning, inspect relevant `.brain/verbatim/` material, and treat operator wording as higher priority than summaries.
- Required first action on resumed run: append one registration row to the tail of `docs/agent-registry.md` (create if absent), before further reading/planning:
  `| `<agent-label>` | <LEVEL> | <rung> | <parent> | <artifact> | <started> | running |`
- Registration must be the first tool call; the parent waits 60 seconds for it. Use a cheap observable command (`true`, `git status`, etc.) at the start of each work unit and at least once per minute.
- After every real edit, commit early and often and report the command/output; do not end uncommitted. Before reading/writing any field, grep for the production writer; do not create tests that hand-stamp fields production does not produce.
- Never ask the operator questions answerable by research; decide independently and record rationale in `.brain/decisions/`. Parent must independently verify claims (`git log` and quoted output) before `MERGE` or `FIRE MORE WORK`.
- If spawning agents, pass `LEVEL` down one rung and stop at L2. Do not cancel registered children merely for being quiet.
- `.brain/up/REGISTRY.md` is only a pointer; register in `docs/agent-registry.md`.
- Strictly exclude `src/Teleframe/Handler/`.
- Strictly exclude the separately owned `tf_messages` collision: `UpdateIngestor::writeMessage()` uses `['account_id','id']`, while `src/Laravel/Console/BackfillCommand.php:36-38` claims `(account_id, peer_type, peer_id, id)`.
- Do not re-report fixed defects:
  - `bin/scan-credentials.php` URL-safe base64 coverage.
  - `StreamSocket::read()` timeout/EOF conflation.
  - `MirrorFactWriter::placeRow()` unaddressable `0/0` rows.
  - `PortabilityScanner` `foreign([...],'name')` and column parsing.
  - `UNPLACEABLE_KEY_TABLES` incorrectly pinning healthy tables.
  - `MirrorNestedSourceWalker` expecting `messages.dialogs` rather than wire-level `dialogs`.
  - TL `bytes` written into `TEXT` via `bin2hex`.
  - Bare defaultless `constructor` on 49 tables.
- Repository is branch `main`, HEAD `f8b0e869`.
- Preserve unrelated existing working-tree changes; do not touch them:
  - Modified: `docs/verbatim-goals.md`, `src/Core/MTProto/Client.php`, `src/Laravel/Console/BackfillCommand.php`, `src/Schema/schema/mirror-catalog.json`.
  - Untracked: `src/Laravel/Migrations/2026_09_29_000400_create_tf_chats_access_hash_table.php`, `tests/Core/MTProto/ClientReadTimeoutEvictionTest.php`, `tests/Core/MTProto/Transport/VaultMtprotoAnswererReadTimeoutTest.php`, `tests/Ingest/MysqlFaultInjectingConnection.php`.
- `src/Core/*` and `src/Teleframe/*` are strictly zero-regex; any fixes there must use tokenizer/string/`sscanf` approaches.
- Prefer proven findings; do not pad. A lying contract/docblock counts as a defect.
- Hunt single-spelling scanners/parsers, internal-name keying, internal-shaped fixtures, blind baselines/enums, unused declared fields, incomplete classifiers, and defaults masking malformed input.
- Original delegated work was interrupted/restarted; assess partial work on disk before continuing and finish the original scope only.

## Work State
### Completed
- Oriented in the repository, checked Git state/HEAD, and confirmed executable tool access.
- Inventoried all 15 PHP files under `src/Schema/Mirror/` and `src/Schema/Mirror/Ddl/`:
  - `MirrorCatalog.php` (570 lines)
  - `MirrorChunkDecomposer.php` (124)
  - `MirrorCtorSplitter.php` (85)
  - `MirrorFactDecomposer.php` (577)
  - `MirrorFactWriter.php` (480)
  - `MirrorFieldDecomposer.php` (129)
  - `MirrorNestedSource.php` (81)
  - `MirrorNestedSourceWalker.php` (185)
  - `MirrorSchemaException.php` (7)
  - `MirrorTableEntry.php` (83)
  - `MirrorTable.php` (53)
  - `MirrorTableResolver.php` (735)
  - `Ddl/MirrorColumn.php` (16)
  - `Ddl/MirrorColumnType.php` (27)
  - Total: 3152 lines.
- Dispatched five read-only defect-hunting agents; all ended canceled without findings:
  - `cdd9f024-8587-402f-bb41-77b5d69f3655` — `src/Schema/Mirror/`.
  - `389d8bcf-2892-4137-8af9-c90f58bc2b32` — DDL/migrations/catalog/fixtures.
  - `ec5415d8-e446-4c41-9b74-ac01498449d7` — `bin/*.php`.
  - `330e3a59-f7cc-45ff-afbb-61c8db2da50e` — `src/Core/MTProto/TL/`.
  - `3d08e381-d0b6-41cd-af7c-a45c17c6023c` — `src/Teleframe/` excluding `Handler/` and `writeMessage()`.
- Began direct inspection of `src/Schema/Mirror/MirrorTableResolver.php`; confirmed its documented invariants:
  - Parents are resolved context-free once.
  - FK→catalog parent produces a 1:1 reference child with target handle and RESTRICT FK.
  - FK→non-catalog type/vector elements use union decomposition plus `constructor` discriminator when needed.
  - Bare `flags`/`flags2` parameters are not materialized.

### Active
- Resumed delegated inspection of `src/Schema/Mirror/` contracts and implementation.
- No candidate defect has yet been quoted, independently probed, deduplicated, or ranked.
- Direct review of DDL/migrations/catalog/fixtures, `bin/*.php`, `src/Core/MTProto/TL/`, and eligible `src/Teleframe/` files remains outstanding because delegated tasks produced no results.

### Blocked
- Exact values for the resumed agent’s `<agent-label>`, `<LEVEL>`, `<rung>`, `<parent>`, `<artifact>`, and `<started>` timestamp were not included in the available context; determine them from orchestration context before registering.
- `MirrorTableResolver.php` read output was truncated during initial inspection; full content still needs review.

## Next Move
1. As the very first tool call, append the required registration row to `docs/agent-registry.md`; then read `docs/ORCHESTRATION.md` and bearing `.brain/verbatim/` files, while emitting a cheap liveness beat within each minute.
2. Finish tracing `MirrorTableResolver.php` and the remaining Mirror classes, grep every candidate field’s actual writer, validate concrete malformed inputs with bounded `/tmp` probes, then inspect the remaining review areas and produce the deduplicated ranked report with exact `file_path:line` evidence.

## Relevant Files
- `/home/me/Documents/projects/teleframe/docs/ORCHESTRATION.md`: mandatory orchestration protocol; read before planning.
- `/home/me/Documents/projects/teleframe/docs/agent-registry.md`: required human-readable registration ledger.
- `/home/me/Documents/projects/teleframe/.brain/verbatim/`: operator wording governing task and protocol.
- `/home/me/Documents/projects/teleframe/.brain/decisions/`: record independently researched decisions and alternatives.
- `/home/me/Documents/projects/teleframe/src/Schema/Mirror/MirrorTableResolver.php`: table resolution conventions and documented invariants; initial read was truncated.
- `/home/me/Documents/projects/teleframe/src/Schema/Mirror/MirrorCatalog.php`: catalog loading and trust boundaries.
- `/home/me/Documents/projects/teleframe/src/Schema/Mirror/MirrorFactWriter.php`: fact placement and row-writing behavior; do not re-report fixed `placeRow()` `0/0` issue.
- `/home/me/Documents/projects/teleframe/src/Schema/Mirror/MirrorNestedSource.php`: nested wire-source handling.
- `/home/me/Documents/projects/teleframe/src/Schema/Mirror/MirrorNestedSourceWalker.php`: nested traversal; avoid fixed `messages.dialogs` issue.
- `/home/me/Documents/projects/teleframe/src/Schema/Mirror/MirrorFieldDecomposer.php`: field decomposition and malformed-input handling.
- `/home/me/Documents/projects/teleframe/src/Schema/Mirror/MirrorChunkDecomposer.php`: chunk decomposition.
- `/home/me/Documents/projects/teleframe/src/Schema/Mirror/MirrorFactDecomposer.php`: fact decomposition.
- `/home/me/Documents/projects/teleframe/src/Schema/Mirror/MirrorCtorSplitter.php`: constructor splitting.
- `/home/me/Documents/projects/teleframe/src/Schema/Mirror/MirrorTable.php`: table model and claimed invariants.
- `/home/me/Documents/projects/teleframe/src/Schema/Mirror/MirrorTableEntry.php`: table entry parsing/modeling.
- `/home/me/Documents/projects/teleframe/src/Schema/Mirror/MirrorSchemaException.php`: schema error signaling.
- `/home/me/Documents/projects/teleframe/src/Schema/Mirror/Ddl/`: shipped DDL/type modeling.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/*.php`: migration keys, defaults, and writer compatibility.
- `/home/me/Documents/projects/teleframe/src/Schema/schema/mirror-catalog.json`: read-only catalog currently modified by another lane.
- `/home/me/Documents/projects/teleframe/bin/*.php`: standalone gates/scanners.
- `/home/me/Documents/projects/teleframe/src/Core/MTProto/TL/`: zero-regex TL tokenizer, registry, loaders, and codec.
- `/home/me/Documents/projects/teleframe/src/Schema/config/curated-methods.json`: TL curated-method consumers.
- `/home/me/Documents/projects/teleframe/src/Schema/schema/methods-mtproto.json`: MTProto schema structure.
- `/home/me/Documents/projects/teleframe/src/Schema/schema/methods-botapi.json`: Bot API schema structure.
- `/home/me/Documents/projects/teleframe/src/Teleframe/`: runtime/ingest review area, excluding `Handler/`.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Ingest/UpdateIngestor.php`: exclude `writeMessage()` near line 386.
- `/home/me/Documents/projects/teleframe/src/Laravel/Console/BackfillCommand.php:36-38`: exclude misleading message-key claim.
- `/home/me/Documents/projects/teleframe/graphify-out/`: repository knowledge graph; prefer focused `graphify query`.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

Registry exists and has a tail of recent rows. Let me append my registration row as the first action.

The printf repeated the format for the 8th argument, producing a malformed second line. Fixing that now.

Registration is banked correctly as the tail row. Now reading the protocol and the verbatims bearing on this task.

`docs/ORCHESTRATION.md` printed nothing — I need to verify whether it exists before assuming the protocol is unavailable.

`docs/ORCHESTRATION.md` does not exist anywhere in the repo — the dispatch prompt cites a protocol file that is absent. Noted as an honest observation; the bearing verbatim (`2026-09-22-senior-inspection-requirement.md`) confirms my read-only senior-inspection scope.

Now the core parser classes.

`MirrorTableEntry` documents `scopedBy` and says `deriveKeyColumns()` consumes it — but the resolver's `deriveKeyColumns()` (lines 138-170) never references it. Verifying whether anything consumes it at all.

My earlier `read` of `MirrorTableResolver.php` disagrees with `grep` on the same path (read showed line 207 inside `singularizeParentTf`; grep shows `scopedBy` logic at 207). Re-checking whether the file changed under me — the tree appears to be churning live.

The tree is being churned live: HEAD moved `f8b0e869` → `b3649e2b`, and `MirrorTableResolver.php` is now 1074 lines (was 735, 29681 B → 48383 B), committed clean at 15:09. My `scopedBy` candidate was based on a stale snapshot and is dead. Re-pinning everything to current HEAD.

Now the real picture: this area is under heavy active development (a new `MirrorKeySpec.php` landed15:09, `MirrorFactWriter.php` grew 480→1575 lines, my summary's "unrelated changes" were all committed away). Checking whether the newly-landed `MirrorKeySpec` is actually wired in or dead.

`MirrorKeySpec` is genuinely wired in (commit `0aeeafc6`), not dead. Reading it plus the resolver's new key-derivation core — the freshest, least-settled code.

This area is being actively hardened right now (commits today, decisions D-006…D-013), so fresh defects here are thin. Pivoting to the untouched areas. Running the cheapest decisive check first — the repo's hard zero-regex rule over `src/Core/*` and `src/Teleframe/*`.

Zero-regex is clean (`src/Core` 0; `src/Teleframe` 3 hits, all inside comments) — no violation, verified rather than assumed. `MessageSearchIndexer.php` is a hand-rolled UTF-8 scanner, the highest-fit archetype. Reading it plus the orphan-test gate.

`forgetMany` applies `$peerType` and `$peerId` as **independent** nullable filters (lines 392-393), so a caller passing only `peerId` deletes across every `peer_type` sharing that number — a leading-discriminator omission, which is data loss, not the "over-broad but safe" direction the comment claims. Grepping the actual call sites to see if it is reachable.

`forgetMany` has exactly one caller (`SafeDelete.php:238`) and **zero test coverage**. Reading that call site to see whether `$peerType`/`$peerId` can arrive independently null.

`forgetMany`'s independent filters turn out to be **monotonically widening** — peerType-only, peerId-only, and both-null all widen, never narrow — so that matches the documented "missing peer must widen" intent at `SafeDelete.php:191-193`. Not a defect; dropping it rather than padding the report.

Testing a real contract violation instead: `$tokens[$token] = true` (line 230) makes PHP silently cast numeric-string token keys to `int`, while line 233 asserts `list<string>` over `array_keys()`.

MEASURED: `tokenize("123 456")` returns `[123, 456]` as **integers**, violating the declared `list<string>` — and the `/** @var list<string> $out */` at line 233 is exactly what hides it from static analysis. Checking the reader half to rate blast radius honestly, plus the orphan-test gate.

Two leads. First, `MessageSearchQuery` is referenced 5× by `MessageSearchIndexer`'s contract but is **not** at that path — locating it. Second, `reap-orphan-tests.php` computes `$repoRoot` (line 40) yet never uses it for the repo-identity check at line 104, which compares against `getmypid()`'s CWD instead. Testing that empirically.

`MessageSearchQuery` does exist — at `src/Teleframe/Ingest/Queries/MessageSearchQuery.php`; the docblock references are short-form, not false. No finding there.

Now the empirical `reap-orphan-tests` test with a real detached orphan.

Fully MEASURED, same instant, same orphan (pid 614012, ppid 1, cwd = repo root):

- from repo root → `STALE pid=614012 … 1 orphaned test process(es) listed`
- from `src/Teleframe/Ingest` → `no orphaned test processes`, exit 0

The reaper's repo-identity check uses `getmypid()`'s CWD, never the `$repoRoot` it already computed. With `--kill` it would silently kill nothing and still exit 0.

Two more probes: the TL signature parser and the catalog's identity handling.

`TLSignatureParser.php:44` does `(int) hexdec($hex)` with no width check, while the docblock promises "Malformed input throws with the exact column and reason." Probing oversized ids.

My probe lines omitted the required constructor name before `#`. Correcting.

MEASURED: over-wide ids silently collapse — `#fffffffffffffffff` (17 hex) → **id 0** with `hasExplicitId=true`, no throw, while `empty#` and `junk#abcdZZZ` *do* throw. Checking whether anything downstream validates the 32-bit width before I rate this.

Downstream check changes my severity rating: `TeleframeSchemeLoader.php:213-217` and `:322-324` verify explicit ids against `crc32b`, so a collapsed id 0 gets flagged as a crc mismatch one layer up. Honest rating is low blast radius, not silent corruption. Marking the registry row done and reporting.

Registered, inspected, and 4 defects proven. Only `docs/agent-registry.md` was written (the mandated row); no source file touched.

## Findings — all MEASURED at commit `b3649e2b`

**1. `bin/reap-orphan-tests.php` — the reaper silently no-ops based on the shell's CWD** (highest value)

Line 40 computes `$repoRoot = dirname(__DIR__)`, but it is used *only* as a `/proc` readlink failure fallback (line 72). The repo-identity check at line 104 compares against `getmypid()`'s CWD:
```php
$cwd = @readlink('/proc/'.$pid.'/cwd');
if ($cwd === false || realpath($cwd) !== realpath($selfCwd)) { continue; }
```
Proved end-to-end with one detached orphan (pid 614012, ppid 1, cwd = repo root), same instant:
- from repo root → `STALE pid=614012 … 1 orphaned test process(es) listed`
- from `src/Teleframe/Ingest` → `no orphaned test processes`

It also prints the repo root it *knows* in the usage line. With `--kill`, a subdirectory invocation kills nothing and exits 0 — `$status` is initialized0 (line 61) and never changed, so no caller can distinguish "reaped" from "did not look". Minimal fix: compare against `realpath($repoRoot)`.

**2. `MessageSearchIndexer::tokenize()` violates its own `list<string>` return**
`$tokens[$token] = true` (line 230) lets PHP cast canonical numeric strings to `int` keys; line 233's `/** @var list<string> $out */` is an unchecked assertion over `array_keys()` that suppresses exactly the signal that would expose it.
```
'123 456'  => tokens=[123,456]  types=["integer","integer"]
'0'        => tokens=[0]        types=["integer"]
'007 bond' => tokens=["007","bond"]
```
Blast radius is currently low — every consumer re-tokenizes identically or writes to a TEXT-affinity column — so this is a lying contract, not corruption. Reported at low severity rather than inflated.

**3. `TLSignatureParser.php:44` — over-wide `#id` silently becomes constructor id 0**
`(int) hexdec($hex)` has no width check, against a docblock promising "Malformed input throws with the exact column and reason":
```
over9#fffffffff            => id=68719476735  (already past CRC32 width, accepted)
over16#fffffffffffffffff => id=0            hasExplicitId=true  (no throw)
empty#                     => THROWS ... expected hex id after '#'
```
**Honest rating: low.** `TeleframeSchemeLoader.php:213-217` and `:322-324` verify explicit ids against `crc32b`, so a collapsed id 0 surfaces downstream as a crc mismatch. This is an observability gap, not a poisoned registry — I checked before rating rather than after.

**4. `docs/ORCHESTRATION.md` does not exist** — `ls` exits 2 and a repo-wide `find` returns nothing. The dispatch protocol cites a file with no content, so the registry/beat obligations it carries have no on-disk source of truth.

## Two things I checked and rejected
- **`forgetMany` independent `$peerType`/`$peerId` filters** (`MessageSearchIndexer.php:392-393`) looked like a leading-discriminator data-loss bug. They are monotonically *widening* in all three combinations, which matches the stated intent at `SafeDelete.php:191-193`. Not a defect.
- **`MessageSearchQuery` "missing"** — referenced5× by short form; it exists at `src/Teleframe/Ingest/Queries/MessageSearchQuery.php`. Not a lying docblock.

Also verified clean, so as not to imply coverage I don't have: zero-regex holds (`src/Core` 0 hits; `src/Teleframe` 3, all comments).

## Caveat the parent must weigh
`src/Schema/Mirror/` is **not** a clean bill of health — it is being actively hardened right now. Between my first and second reads, HEAD moved `f8b0e869` → `b3649e2b`, `MirrorTableResolver.php` went 735 → 1074 lines, `MirrorFactWriter.php` 480 → 1575, and a new `MirrorKeySpec.php` landed. A `scopedBy` defect I was about to report was **pure stale-snapshot artifact** — the code is correct at current HEAD. Any finding pinned to that area needs re-verification against a named commit; `MirrorKeySpec` itself is genuinely wired in (`0aeeafc6`), not the abandoned refactor the registry history suggests.

Awaiting independent verification and a `MERGE` / `FIRE MORE WORK` decision.
