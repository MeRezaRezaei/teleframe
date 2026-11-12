Child level L2. Repo /home/me/Documents/projects/teleframe. **READ-ONLY — produce a REPORT. You may spawn sub-agents (depth 3) for independent sub-reads, each also read-only.**

**You own NO files. Do not edit, commit, or push. Probes under `/tmp` only.** 5 other lanes are
running concurrently; ignore their work.

=== THE SITUATION ===

Live, against the operator's real Telegram account, I ran:

    php artisan teleframe:backfill --account=1724372757 --peer=8329480050 --budget=12

Result:

    8329480050 {messages:0, requests:5, offset_id:0, status:dead, reason:fetch_failed: PEER_ID_INVALID}

So the peer resolved (the hash was found and sent), Telegram reached, and the wire REJECTED it
with `PEER_ID_INVALID`. That peer is a USER — the mirror says `tf_dialogs.peer_type=1,
peer_id=8329480050`, and `tf_users_access_hash` holds its hash.

=== THE QUESTION ===

**Why does Telegram reject this peer, and what is the correct peer shape for a user?**

The shape we sent is built by `src/Laravel/Console/BackfillCommand.php`'s
`mirrorPeerLookup()` (read it, ~:322-380). For a positive id it reads
`tf_users_access_hash.access_hash` and returns an `inputPeerUser` shape. The hash is a
**SIGNED** 64-bit value (e.g. `-7424575095435594625`) — another lane MEASURED that TL `long`
decodes via `unpack('P')` to a signed PHP int, so that is the correct decoding.

=== WHAT TO DETERMINE, with `file:line`, marked MEASURED or INFERRED ===

1. **What exactly went on the wire?** Trace `getHistory()` →
   `src/Core/Services/UserAccountScope.php` (`normalizePeer()` is a documented no-op at ~:569)
   → `EncryptedConnection::call()` → `Client::call()` → `TLEncoder`. What is the final
   `messages.getHistory` request body for `--peer=8329480050`? Write it out field by field.

2. **Is the peer shape wrong?** Compare against `PeerShapeTool` and `DialogDiscovery::entry()`
   (`src/Teleframe/Backfill/DialogDiscovery.php:165-178`), which build `inputPeerUser` /
   `inputPeerChannel` / `inputPeerChat` correctly. Is `mirrorPeerLookup` emitting the same
   shape, or is something missing/wrong — a missing `access_hash` field, a wrongly-named
   field, the id under the wrong key, a `peer` wrapper that should not be there?

3. **THE NEGATIVE-HASH QUESTION — this is the most likely cause.** `access_hash` is signed on
   the wire. We store the signed projection (e.g. `-7424575095435594625`). Two candidate bugs:
   (a) the value is being encoded to the TL int as a SIGNED value when the wire expects the
   UNSIGNED 64-bit bit-pattern (`& 0xFFFFFFFFFFFFFFFF`), so a negative number arrives as a
   different bit-pattern than Telegram sent; or (b) `TLSerializer::packLong` /
   `unpackLong` (around `:97` and `:164`, `pack('P')`/`unpack('P')`) round-trips sign
   inconsistently somewhere in the path.
   **This is the thing to settle.** Read `TLSerializer` and the encoder, and state whether a
   signed PHP int survives the round trip to the same 8 bytes, and whether Telegram's
   `access_hash` (a TL `long`) should be re-expanded with `& 0xFFFFFFFFFFFFFFFF` before
   sending. Cite the code.

4. **Is the id even a user, or a bot/forward identity?** Check the mirror: `tf_users` for
   id 8329480050 (its `constructor`, whether it looks like a real user), and `tf_dialogs` for
   its `peer_type`. **Read-only queries only** on the app DB at
   `/home/me/Documents/projects/teleframe-app` (PDO; read `.env` for the connection only,
   never print the password; **no writes, no live Telegram, no backfill command**).
   Note: the operator has ONE real account — do not spend requests.

5. **Would a CHANNEL work where a USER fails?** `PEER_ID_INVALID` can also mean "this id is
   not a user". If `tf_users` shows the id belongs to a `chatForbidden` or a channel (the
   mirror had `chatForbidden` constructors), the wrong table was read. Cross-check
   `tf_users` vs `tf_chats` vs `tf_dialogs.peer_type` for that id.

6. **The fix, minimal.** Given 2-5, what is the smallest correct change so a resolved USER peer
   is accepted? If it is the sign/unsigned issue, name the exact line and the exact expression.

=== A SECOND QUESTION, IF YOU HAVE ROOM ===

`messages.getHistory` on a USER peer may require `min_id`/`max_id`/`offset_peer` handling and
may legitimately fail for a peer the account cannot see. Is `PEER_ID_INVALID` ever a
*legitimate* response here (i.e. not a bug at all)? Answer honestly — if the account genuinely
cannot read that user's history, then the correct behaviour is a clear clue, not a fix.

=== HARD CONSTRAINTS ===
- **READ-ONLY. No DB writes. No `.env` content printed. No live Telegram. NO `artisan
  teleframe:backfill`.** The operator has one real account and has asked for restraint.
- Do not edit, commit, or push. `/tmp` probes only.
- Every command carries a timeout: `timeout -k 5 <secs> <cmd>`.
- **`src/Core/*` and `src/Teleframe/*` are strictly zero-`preg_*`** — flag it if a fix would
  need regex there.

=== RETURN ===
Answers to 1-6 with `file:line` evidence, each marked MEASURED or INFERRED. Lead with the most
likely cause and your confidence in it. If it is legitimate Telegram behaviour rather than a
bug, say so plainly — a clean negative result is a real result.

I'll start by registering and then reading the key files.

## Objective
- Produce a read-only report explaining why Telegram returns `PEER_ID_INVALID` for user peer `8329480050`, including the exact wire shape, signed/unsigned `access_hash` handling, mirror identity, minimal fix, and whether failure could be legitimate.
- Provide `file:line` evidence marked **MEASURED** or **INFERRED**, leading with the most likely cause and confidence.

## Important Details
- Repo: `/home/me/Documents/projects/teleframe`; child level L2, sub-agents allowed to depth 3 but must also be read-only.
- Own no files: no edits, commits, or pushes; probes only under `/tmp`.
- Five concurrent lanes exist; ignore their work.
- Live result: `php artisan teleframe:backfill --account=1724372757 --peer=8329480050 --budget=12` returned `8329480050 {messages:0, requests:5, offset_id:0, status:dead, reason:fetch_failed: PEER_ID_INVALID}`.
- Known mirror facts: `tf_dialogs.peer_type=1`, `peer_id=8329480050`; `tf_users_access_hash` contains its hash, e.g. signed `-7424575095435594625`.
- Another lane **MEASURED** that TL `long` decoding via `unpack('P')` yields a signed PHP integer; this is reportedly correct.
- Settle whether `pack('P')` preserves the same 8 bytes for signed PHP integers and whether sending requires `& 0xFFFFFFFFFFFFFFFF`.
- App DB: `/home/me/Documents/projects/teleframe-app`; read `.env` only for connection details, never print the password. Read-only PDO queries only.
- Cross-check `tf_users`, `tf_chats`, and `tf_dialogs.peer_type`, including constructor and bot/forward/channel indicators.
- Hard prohibitions: no DB writes, no live Telegram, no `artisan teleframe:backfill`, and no spending further requests on the operator’s single real account.
- Every command must use `timeout -k 5 <secs> <cmd>`.
- `src/Core/*` and `src/Teleframe/*` are strictly zero-`preg_*`; flag any proposed fix requiring regex there.
- Do not spend requests testing whether a channel works.

## Work State
### Completed
- Began source inspection.
- Partially read `src/Laravel/Console/BackfillCommand.php` around `resolvePeerArgument()`; visible comments state resolved arrays must remain untouched and hashless numeric IDs must be resolved, but the requested `mirrorPeerLookup()` section was truncated before inspection.
- Located:
  - `src/Core/MTProto/TL/TLSerializer.php`
  - `src/Core/MTProto/TL/TLEncoder.php`
- Repository emitted a graphify notice: focused questions should use `graphify query`; broad context is in `graphify-out/GRAPH_REPORT.md`.

### Active
- Tracing `getHistory()` through `UserAccountScope.php`, `EncryptedConnection::call()`, `Client::call()`, and `TLEncoder` to reconstruct the exact `messages.getHistory` body.
- Comparing `mirrorPeerLookup()` against `PeerShapeTool` and `DialogDiscovery::entry()`.
- Inspecting `TLSerializer::packLong()`/`unpackLong()` and encoder behavior for signed 64-bit round trips.
- Planning read-only mirror DB queries for peer identity and cross-table consistency.
- No findings have yet been classified **MEASURED** or **INFERRED**, and no fix has been selected.

### Blocked
- No command failure or external blocker.
- Investigation is incomplete.

## Next Move
1. Read the full call chain and peer constructors with numbered lines, using `timeout`; use `/tmp` PHP probes to measure `pack('P')`, `unpack('P')`, and signed-to-unsigned bit-pattern behavior.
2. Perform timeout-bounded, credential-safe read-only PDO queries against `/home/me/Documents/projects/teleframe-app`, then correlate constructor/table data and derive the minimal exact change plus a candid assessment of legitimate Telegram rejection.

## Relevant Files
- `/home/me/Documents/projects/teleframe/src/Laravel/Console/BackfillCommand.php`: `mirrorPeerLookup()` around lines 322-380 and `resolvePeerArgument()`.
- `/home/me/Documents/projects/teleframe/src/Core/Services/UserAccountScope.php`: `getHistory()` path and documented no-op `normalizePeer()` around line 569.
- `/home/me/Documents/projects/teleframe/src/Core/MTProto/TL/TLSerializer.php`: `packLong()` around line 97 and `unpackLong()` around line 164.
- `/home/me/Documents/projects/teleframe/src/Core/MTProto/TL/TLEncoder.php`: final TL request-body encoding.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Backfill/DialogDiscovery.php`: `entry()` around lines 165-178; reference `inputPeerUser`, `inputPeerChannel`, and `inputPeerChat` shapes.
- `PeerShapeTool`: canonical peer normalization/shape implementation; exact path still needs confirmation.
- `EncryptedConnection` and `Client`: request forwarding/call layer; exact paths still need confirmation.
- `/home/me/Documents/projects/teleframe-app`: source app DB configuration and mirror schema.
- `/tmp`: permitted location for isolated serializer/encoder probes.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Produce a read-only report explaining Telegram `PEER_ID_INVALID` for user peer `8329480050`, including exact `messages.getHistory` wire shape, signed/unsigned `access_hash` handling, mirror identity, minimal fix, and whether rejection could be legitimate.
- Support conclusions with `file:line` evidence marked **MEASURED** or **INFERRED**, leading with the most likely cause and confidence.

## Important Details
- Repo: `/home/me/Documents/projects/teleframe`; child level L2, sub-agents allowed to depth 3 but must also be read-only.
- No edits, commits, pushes, DB writes, live Telegram calls, `artisan teleframe:backfill`, or further requests on the operator’s single real account.
- Every command must use `timeout -k 5 <secs> <cmd>`; probes only under `/tmp`.
- Five concurrent lanes exist; ignore their work.
- Live observed result: `php artisan teleframe:backfill --account=1724372757 --peer=8329480050 --budget=12` returned `8329480050 {messages:0, requests:5, offset_id:0, status:dead, reason:fetch_failed: PEER_ID_INVALID}`.
- Mirror facts: `tf_dialogs.peer_type=1`, `peer_id=8329480050`; `tf_users_access_hash` contains signed `-7424575095435594625`.
- Cross-check `tf_users`, `tf_chats`, and `tf_dialogs.peer_type`, including constructor and bot/forward/channel indicators.
- App DB: `/home/me/Documents/projects/teleframe-app`; read `.env` only for connection details, never print password. Use timeout-bounded, read-only PDO queries.
- `src/Core/*` and `src/Teleframe/*` are strictly zero-`preg_*`; flag any proposed fix requiring regex there.
- Do not test whether a channel works.
- **MEASURED:** On this 64-bit little-endian PHP, `pack('P', $negativeInt)` emits the same 8 bytes as `pack('Q', $negativeInt)` and preserves two’s-complement bit patterns. Known hash packs as `7f7459ac499cf698` (`-7424575095435594625`).
- The first probe’s `P($v) === P($v & 0xFFFFFFFFFFFFFFFF)` subcheck produced impossible results such as `1 => NO`; its expression/precedence is faulty. Rerun a clean isolated probe before claiming masking is or is not required.

## Work State
### Completed
- Began source inspection and located `TLSerializer.php` and `TLEncoder.php`.
- Partially read `src/Laravel/Console/BackfillCommand.php` around `resolvePeerArgument()`; comments require resolved arrays to remain untouched and hashless numeric IDs to be resolved.
- Located serializer symbols:
  - `TLSerializer::packLong(int $i)` around line 97, currently `return pack('P', $i);`
  - `TLSerializer::unpackLong(string $data, int &$offset = 0)` around line 164, currently `unpack('P', ...)`.
- Measured `pack('P')`/`pack('Q')` behavior for `-1`, `-2`, `0`, `1`, `127`, `-7424575095435594625`, and `9007199254740993`; outputs matched for every sample.
- Repository emitted a graphify notice: use `graphify query` for focused questions; broad context is in `graphify-out/GRAPH_REPORT.md`.

### Active
- Tracing `getHistory()` through `UserAccountScope.php`, `EncryptedConnection::call()`, `Client::call()`, and `TLEncoder` to reconstruct the exact `messages.getHistory` body.
- Comparing `mirrorPeerLookup()` against `PeerShapeTool` and `DialogDiscovery::entry()`.
- Verifying signed 64-bit decode/encode round trips with a corrected `/tmp` probe, including whether explicit unsigned masking is needed.
- Planning read-only mirror DB queries for peer identity and cross-table consistency.
- No finding is yet fully classified **MEASURED** or **INFERRED**, and no fix has been selected.

### Blocked
- No external blocker.
- Exact source call chain, peer constructors, DB identity, and minimal fix remain unresolved.

## Next Move
1. Read the complete call chain and peer constructors with numbered lines using `timeout`; rerun a clean serializer probe for `pack('P')`, `unpack('P')`, and signed/unsigned bit-pattern round trips.
2. Run credential-safe, read-only PDO queries against `/home/me/Documents/projects/teleframe-app`, correlate constructor/table data, then report the most likely cause, minimal exact change, and candid assessment of legitimate Telegram rejection.

## Relevant Files
- `/home/me/Documents/projects/teleframe/src/Laravel/Console/BackfillCommand.php`: `mirrorPeerLookup()` around lines 322-380 and `resolvePeerArgument()`.
- `/home/me/Documents/projects/teleframe/src/Core/Services/UserAccountScope.php`: `getHistory()` and no-op `normalizePeer()` around line 569.
- `/home/me/Documents/projects/teleframe/src/Core/MTProto/TL/TLSerializer.php`: `packLong()` around line 97 and `unpackLong()` around line 164.
- `/home/me/Documents/projects/teleframe/src/Core/MTProto/TL/TLEncoder.php`: final TL request-body encoding.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Backfill/DialogDiscovery.php`: `entry()` around lines 165-178 and peer constructors.
- `PeerShapeTool`: canonical peer normalization/shape implementation; exact path still needs confirmation.
- `EncryptedConnection` and `Client`: request forwarding/call layer; exact paths still need confirmation.
- `/home/me/Documents/projects/teleframe-app`: source app DB configuration and mirror schema.
- `/tmp`: permitted location for corrected serializer/encoder probes.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Produce a read-only report explaining Telegram `PEER_ID_INVALID` for peer `8329480050`, including the exact `messages.getHistory` wire shape, signed/unsigned `access_hash` handling, mirror identity, minimal fix, and whether rejection could be legitimate.
- Support conclusions with `file:line` evidence marked **MEASURED** or **INFERRED**, leading with the most likely cause and confidence.

## Important Details
- Repo: `/home/me/Documents/projects/teleframe`; child level L2; any depth-3 agents must also remain read-only.
- No edits, commits, pushes, DB writes, live Telegram calls, `artisan teleframe:backfill`, or further requests against the operator’s single real account.
- Every command must use `timeout -k 5 <secs> <cmd>`; probes only under `/tmp`.
- Five concurrent lanes exist; ignore their work.
- Live observed result: `php artisan teleframe:backfill --account=1724372757 --peer=8329480050 --budget=12` returned `8329480050 {messages:0, requests:5, offset_id:0, status:dead, reason:fetch_failed: PEER_ID_INVALID}`.
- Mirror facts: `tf_dialogs.peer_type=1`, `peer_id=8329480050`; `tf_users_access_hash` contains signed `-7424575095435594625`.
- Must cross-check `tf_users`, `tf_chats`, and `tf_dialogs.peer_type`, including constructor, bot, forward, and channel indicators.
- App DB: `/home/me/Documents/projects/teleframe-app`; read `.env` only for connection details and never print the password. Use timeout-bounded, read-only PDO queries.
- `src/Core/*` and `src/Teleframe/*` are strictly zero-`preg_*`; flag any proposed fix requiring regex there.
- Do not test whether a channel works.
- **MEASURED:** On this 64-bit little-endian PHP, direct `pack('P', $v)` and `pack('Q', $v)` samples matched for `-1`, `-2`, `0`, `1`, `127`, `-7424575095435594625`, and `9007199254740993`; the known hash packs as `7f7459ac499cf698`.
- The first probe’s `P($v) === P($v & 0xFFFFFFFFFFFFFFFF)` subcheck had faulty expression/precedence and produced impossible results such as `1 => NO`; rerun cleanly before concluding whether masking is required.
- Repository graphify notice: use `graphify query` for focused questions; broad context is in `graphify-out/GRAPH_REPORT.md`.

## Work State
### Completed
- Located serializer implementations:
  - `TLSerializer::packLong(int $i)` at `src/Core/MTProto/TL/TLSerializer.php:97`, currently `return pack('P', $i);`.
  - `TLSerializer::unpackLong(string $data, int &$offset = 0)` at `src/Core/MTProto/TL/TLSerializer.php:164`, currently uses `unpack('P', ...)`.
- Located account-scope calls:
  - `UserAccountScope::getHistory()` at `src/Core/Services/UserAccountScope.php:178`.
  - It calls `messages.getHistory` at lines 180-181 with `'peer' => $this->normalizePeer($peer)`.
  - `normalizePeer()` is located at line 569 and is reported as a no-op.
- Confirmed relevant backfill and MTProto directories and files exist.
- Measured direct `pack('P')`/`pack('Q')` output equality for the listed values; no valid masking conclusion yet.

### Active
- Tracing `getHistory()` through `EncryptedConnection::call()`, `Client::call()`, and `TLEncoder` to reconstruct the exact request body and serialized wire shape.
- Comparing `BackfillCommand::mirrorPeerLookup()` with `PeerShapeTool` and `DialogDiscovery::entry()` peer constructors.
- Verifying signed 64-bit decode/encode round trips with a corrected `/tmp` probe.
- Planning credential-safe, read-only mirror DB queries to confirm peer identity and cross-table consistency.
- No final finding is yet classified **MEASURED** or **INFERRED**, and no minimal fix has been selected.

### Blocked
- No external blocker.
- Exact source call chain, peer constructors, DB identity, signed/unsigned masking requirement, and legitimate-rejection assessment remain unresolved.

## Next Move
1. Read the complete call chain and peer constructors with numbered lines using `timeout`; run a clean isolated probe for `pack('P')`, `unpack('P')`, and signed/unsigned bit-pattern round trips.
2. Run credential-safe, read-only PDO queries against `/home/me/Documents/projects/teleframe-app`, then report the most likely cause, minimal exact change, confidence, and candid assessment of possible legitimate Telegram rejection.

## Relevant Files
- `/home/me/Documents/projects/teleframe/src/Laravel/Console/BackfillCommand.php`: `mirrorPeerLookup()` around lines 322-380 and `resolvePeerArgument()`.
- `/home/me/Documents/projects/teleframe/src/Core/Services/UserAccountScope.php`: `getHistory()` at line 178 and `normalizePeer()` at line 569.
- `/home/me/Documents/projects/teleframe/src/Core/MTProto/TL/TLSerializer.php`: `packLong()` at line 97 and `unpackLong()` at line 164.
- `/home/me/Documents/projects/teleframe/src/Core/MTProto/TL/TLEncoder.php`: final TL request-body encoding.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Backfill/DialogDiscovery.php`: `entry()` around lines 165-178 and peer constructors.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Backfill/BackfillWorker.php`: observed backfill failure path.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Backfill/FetchQueue.php`: fetch scheduling and failure handling.
- `PeerShapeTool`: canonical peer normalization/shape implementation; exact path still needs confirmation.
- `EncryptedConnection` and `Client`: request forwarding/call layer; exact paths still need confirmation.
- `/home/me/Documents/projects/teleframe-app`: app DB configuration and mirror schema.
- `/tmp`: permitted location for corrected serializer/encoder probes.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Produce a read-only report explaining Telegram `PEER_ID_INVALID` for peer `8329480050`, including the exact `messages.getHistory` wire shape, signed/unsigned `access_hash` handling, mirror identity, minimal fix, and whether rejection could be legitimate.
- Support conclusions with `file:line` evidence labeled **MEASURED** or **INFERRED**, leading with the most likely cause and confidence.

## Important Details
- Repo: `/home/me/Documents/projects/teleframe`; child level L2; any depth-3 agents must remain read-only.
- No edits, commits, pushes, DB writes, live Telegram calls, `artisan teleframe:backfill`, or further requests against the operator’s single real account.
- Every command must use `timeout -k 5 <secs> <cmd>`; probes only under `/tmp`.
- Five concurrent lanes exist; ignore their work.
- Live observed result: `php artisan teleframe:backfill --account=1724372757 --peer=8329480050 --budget=12` returned `8329480050 {messages:0, requests:5, offset_id:0, status:dead, reason:fetch_failed: PEER_ID_INVALID}`.
- Mirror facts: `tf_dialogs.peer_type=1`, `peer_id=8329480050`; `tf_users_access_hash` contains signed `-7424575095435594625`.
- Must cross-check `tf_users`, `tf_chats`, and `tf_dialogs.peer_type`, including constructor, bot, forward, and channel indicators.
- App DB: `/home/me/Documents/projects/teleframe-app`; read `.env` only for connection details and never print the password. Use timeout-bounded, read-only PDO queries.
- `src/Core/*` and `src/Teleframe/*` are strictly zero-`preg_*`; flag any proposed fix requiring regex there.
- Do not test whether a channel works.
- **MEASURED:** On this 64-bit little-endian PHP, direct `pack('P', $v)` and `pack('Q', $v)` matched for `-1`, `-2`, `0`, `1`, `127`, `-7424575095435594625`, and `9007199254740993`; the known hash packs as `7f7459ac499cf698`.
- The first probe’s `P($v) === P($v & 0xFFFFFFFFFFFFFFFF)` check had faulty expression/precedence and produced impossible results such as `1 => NO`; rerun cleanly before deciding whether masking is required.
- Repository graphify notice: use `graphify query` for focused questions; broad context is in `graphify-out/GRAPH_REPORT.md`.

## Work State
### Completed
- Confirmed exact locations:
  - `TLSerializer::packLong()` at `src/Core/MTProto/TL/TLSerializer.php:97`; currently `return pack('P', $i);`.
  - `TLSerializer::unpackLong()` at `src/Core/MTProto/TL/TLSerializer.php:164`; currently uses `unpack('P', ...)`.
  - `UserAccountScope::getHistory()` at `src/Core/Services/UserAccountScope.php:178`; calls `messages.getHistory` at lines 180-181 with `'peer' => $this->normalizePeer($peer)`.
  - `UserAccountScope::normalizePeer()` at `src/Core/Services/UserAccountScope.php:569`; reported as a no-op.
  - `BackfillCommand::resolvePeerArgument()` at `src/Laravel/Console/BackfillCommand.php:303`.
  - `BackfillCommand::mirrorPeerLookup()` at `src/Laravel/Console/BackfillCommand.php:378`.
  - `PeerShapeTool` at `src/Schema/Eloquent/PeerShapeTool.php:31`.
  - `DialogDiscovery::entry()` at `src/Teleframe/Backfill/DialogDiscovery.php:153`.
  - `EncryptedConnection::call()` at `src/Core/MTProto/Connection/EncryptedConnection.php:260`.
  - `Client::call()` at `src/Core/MTProto/Client.php:302`.
- Confirmed `src/Core/MTProto/TL/` contains `TLEncoder.php`, `TLDecoder.php`, `TLRegistry.php`, `TLSerializer.php`, and signature/schema support files.
- Measured direct `pack('P')`/`pack('Q')` equality for all listed values; masking necessity remains unverified.

### Active
- Tracing `getHistory()` through `EncryptedConnection::call()`, `Client::call()`, and `TLEncoder` to reconstruct the exact request body and serialized wire shape.
- Comparing `BackfillCommand::mirrorPeerLookup()` with `PeerShapeTool` and `DialogDiscovery::entry()` peer constructors.
- Verifying signed 64-bit decode/encode round trips with a corrected `/tmp` probe.
- Planning credential-safe, read-only mirror DB queries to confirm peer identity and cross-table consistency.
- No final finding is yet classified **MEASURED** or **INFERRED**, and no minimal fix has been selected.

### Blocked
- No external blocker.
- Exact source call chain, peer constructors, DB identity, signed/unsigned masking requirement, and legitimate-rejection assessment remain unresolved.

## Next Move
1. Read the complete call chain and peer constructors with numbered lines using `timeout`; run a clean `/tmp` probe for `pack('P')`, `unpack('P')`, and signed/unsigned bit-pattern round trips.
2. Run credential-safe, read-only PDO queries against `/home/me/Documents/projects/teleframe-app`, then report the most likely cause, minimal exact change, confidence, and candid assessment of possible legitimate Telegram rejection.

## Relevant Files
- `/home/me/Documents/projects/teleframe/src/Laravel/Console/BackfillCommand.php`: `resolvePeerArgument()` at line 303 and `mirrorPeerLookup()` at line 378.
- `/home/me/Documents/projects/teleframe/src/Core/Services/UserAccountScope.php`: `getHistory()` at line 178 and `normalizePeer()` at line 569.
- `/home/me/Documents/projects/teleframe/src/Core/MTProto/TL/TLSerializer.php`: `packLong()` at line 97 and `unpackLong()` at line 164.
- `/home/me/Documents/projects/teleframe/src/Core/MTProto/TL/TLEncoder.php`: final TL request-body encoding.
- `/home/me/Documents/projects/teleframe/src/Core/MTProto/Connection/EncryptedConnection.php`: `call()` at line 260.
- `/home/me/Documents/projects/teleframe/src/Core/MTProto/Client.php`: `call()` at line 302.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Backfill/DialogDiscovery.php`: `entry()` at line 153 and peer constructors.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Backfill/BackfillWorker.php`: observed backfill failure path.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Backfill/FetchQueue.php`: fetch scheduling and failure handling.
- `/home/me/Documents/projects/teleframe/src/Schema/Eloquent/PeerShapeTool.php`: canonical peer normalization/shape implementation.
- `/home/me/Documents/projects/teleframe-app`: app DB configuration and mirror schema.
- `/tmp`: permitted location for corrected serializer/encoder probes.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Produce a read-only report explaining Telegram `PEER_ID_INVALID` for peer `8329480050`.
- Reconstruct the exact `messages.getHistory` wire shape, verify signed/unsigned `access_hash` handling and mirror identity, identify the minimal fix, and assess whether rejection could be legitimate.
- Label conclusions **MEASURED** or **INFERRED**, leading with the most likely cause and confidence.

## Important Details
- Repo: `/home/me/Documents/projects/teleframe`; child level L2; depth-3 agents must remain read-only.
- No edits, commits, pushes, DB writes, further live Telegram calls, `artisan teleframe:backfill` calls, or additional requests against the operator’s single real account.
- Every command must use `timeout -k 5 <secs> <cmd>`; probes are permitted only under `/tmp`.
- Five concurrent lanes exist; ignore their work.
- Observed command: `php artisan teleframe:backfill --account=1724372757 --peer=8329480050 --budget=12`
- Observed result: `8329480050 {messages:0, requests:5, offset_id:0, status:dead, reason:fetch_failed: PEER_ID_INVALID}`.
- Mirror facts: `tf_dialogs.peer_type=1`, `peer_id=8329480050`; `tf_users_access_hash` contains signed `-7424575095435594625`.
- Cross-check `tf_users`, `tf_chats`, and `tf_dialogs.peer_type`, including constructor, bot, forward, and channel indicators.
- App DB: `/home/me/Documents/projects/teleframe-app`; read `.env` only for connection details and never print the password. Use timeout-bounded, read-only PDO queries.
- `src/Core/*` and `src/Teleframe/*` are strictly zero-`preg_*`; flag any proposed fix requiring regex there.
- Do not test whether a channel works.
- **MEASURED:** On this 64-bit little-endian PHP, direct `pack('P', $v)` and `pack('Q', $v)` matched for `-1`, `-2`, `0`, `1`, `127`, `-7424575095435594625`, and `9007199254740993`; the known hash packs as `7f7459ac499cf698`.
- The first `P($v) === P($v & 0xFFFFFFFFFFFFFFFF)` probe had faulty expression/precedence; rerun cleanly before deciding whether masking is required.
- Repository guidance: use `graphify query` for focused questions; broad context is in `graphify-out/GRAPH_REPORT.md`.

## Work State
### Completed
- Confirmed `TLSerializer::packLong()` at `src/Core/MTProto/TL/TLSerializer.php:97`; currently `return pack('P', $i);`.
- Confirmed `TLSerializer::unpackLong()` at `src/Core/MTProto/TL/TLSerializer.php:164`; currently uses `unpack('P', ...)`.
- Confirmed `UserAccountScope::getHistory()` at `src/Core/Services/UserAccountScope.php:178`; calls `messages.getHistory` at lines 180-181 with:
  ```php
  [
      'peer' => $this->normalizePeer($peer),
      'offset_id' => $offsetId,
      'offset_date' => 0,
      'add_offset' => 0,
      'limit' => $limit,
      'max_id' => 0,
      'min_id' => 0,
      'hash' => 0,
  ]
  ```
- Confirmed `UserAccountScope::normalizePeer()` at `src/Core/Services/UserAccountScope.php:569`; it is a no-op returning the input unchanged.
- Confirmed `BackfillCommand::resolvePeerArgument()` at `src/Laravel/Console/BackfillCommand.php:303` and `BackfillCommand::mirrorPeerLookup()` at line 378.
- Located `PeerShapeTool` at `src/Schema/Eloquent/PeerShapeTool.php:31`, `DialogDiscovery::entry()` at `src/Teleframe/Backfill/DialogDiscovery.php:153`, `EncryptedConnection::call()` at `src/Core/MTProto/Connection/EncryptedConnection.php:260`, and `Client::call()` at `src/Core/MTProto/Client.php:302`.
- Confirmed `src/Core/MTProto/TL/` contains `TLEncoder.php`, `TLDecoder.php`, `TLRegistry.php`, `TLSerializer.php`, and signature/schema support files.
- Direct `pack('P')`/`pack('Q')` equality was measured; masking necessity remains unverified.

### Active
- Trace `getHistory()` through `EncryptedConnection::call()`, `Client::call()`, `TLEncoder`, and the TL schema to reconstruct the exact serialized request body and constructor/key order.
- Compare `BackfillCommand::mirrorPeerLookup()` with `PeerShapeTool` and `DialogDiscovery::entry()` peer constructors.
- Run a corrected `/tmp` probe for `pack('P')`, `unpack('P')`, and signed/unsigned bit-pattern round trips.
- Run credential-safe, read-only PDO queries against `/home/me/Documents/projects/teleframe-app` to confirm peer identity and cross-table consistency.
- Select and justify the minimal exact fix and assess possible legitimate Telegram rejection.

### Blocked
- No external blocker.
- Exact TL wire encoding, peer constructor shape, DB identity, masking requirement, and legitimate-rejection assessment remain unresolved.
- No final finding has yet been classified **MEASURED** or **INFERRED**.

## Next Move
1. Read the complete call chain and peer constructors with numbered lines using `timeout`; run a clean `/tmp` serializer/decoder probe.
2. Run credential-safe, read-only PDO queries, then report the most likely cause, minimal exact change, confidence, and candid assessment of possible legitimate Telegram rejection.

## Relevant Files
- `/home/me/Documents/projects/teleframe/src/Laravel/Console/BackfillCommand.php`: `resolvePeerArgument()` at line 303; `mirrorPeerLookup()` at line 378.
- `/home/me/Documents/projects/teleframe/src/Core/Services/UserAccountScope.php`: `getHistory()` at line 178; `normalizePeer()` at line 569.
- `/home/me/Documents/projects/teleframe/src/Core/MTProto/TL/TLSerializer.php`: `packLong()` at line 97; `unpackLong()` at line 164.
- `/home/me/Documents/projects/teleframe/src/Core/MTProto/TL/TLEncoder.php`: final TL request-body encoding.
- `/home/me/Documents/projects/teleframe/src/Core/MTProto/Connection/EncryptedConnection.php`: `call()` at line 260.
- `/home/me/Documents/projects/teleframe/src/Core/MTProto/Client.php`: `call()` at line 302.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Backfill/DialogDiscovery.php`: `entry()` at line 153 and peer constructors.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Backfill/BackfillWorker.php`: observed backfill failure path.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Backfill/FetchQueue.php`: fetch scheduling and failure handling.
- `/home/me/Documents/projects/teleframe/src/Schema/Eloquent/PeerShapeTool.php`: canonical peer normalization/shape implementation.
- `/home/me/Documents/projects/teleframe-app`: app DB configuration and mirror schema.
- `/tmp`: permitted location for corrected serializer/encoder probes.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Produce a read-only diagnosis of Telegram `PEER_ID_INVALID` for peer `8329480050`, reconstruct the exact `messages.getHistory` wire request, identify and justify the minimal fix, and assess whether rejection could be legitimate.
- Classify conclusions as **MEASURED** or **INFERRED**, leading with the most likely cause and confidence.

## Important Details
- Repo: `/home/me/Documents/projects/teleframe`; current agent level L2; depth-3 agents must remain read-only.
- No edits, commits, pushes, DB writes, further live Telegram calls, `artisan teleframe:backfill` calls, or additional requests against the operator’s single real account.
- Every command must use `timeout -k 5 <secs> <cmd>`; probes are permitted only under `/tmp`.
- Five concurrent lanes exist; ignore their work.
- Observed command: `php artisan teleframe:backfill --account=1724372757 --peer=8329480050 --budget=12`.
- Observed result: `8329480050 {messages:0, requests:5, offset_id:0, status:dead, reason:fetch_failed: PEER_ID_INVALID}`.
- Mirror facts: `tf_dialogs.peer_type=1`, `peer_id=8329480050`; `tf_users_access_hash` contains signed `-7424575095435594625`.
- Cross-check `tf_users`, `tf_chats`, and `tf_dialogs.peer_type`, including constructor, bot, forward, and channel indicators.
- App DB: `/home/me/Documents/projects/teleframe-app`; read `.env` only for connection details and never print the password. Use timeout-bounded, read-only PDO queries.
- `src/Core/*` and `src/Teleframe/*` are strictly zero-`preg_*`; flag any proposed fix requiring regex there.
- Do not test whether a channel works.
- **MEASURED:** On this 64-bit little-endian PHP, direct `pack('P', $v)` and `pack('Q', $v)` matched for `-1`, `-2`, `0`, `1`, `127`, `-7424575095435594625`, and `9007199254740993`; the known hash packs as `7f7459ac499cf698`.
- The earlier `P($v) === P($v & 0xFFFFFFFFFFFFFFFF)` probe had faulty expression/precedence; rerun cleanly before deciding whether masking is required.
- Repository guidance: use `graphify query` for focused questions; broad context is in `graphify-out/GRAPH_REPORT.md`.

## Work State
### Completed
- Confirmed `TLSerializer::packLong()` at `src/Core/MTProto/TL/TLSerializer.php:97`; currently `return pack('P', $i);`.
- Confirmed `TLSerializer::unpackLong()` at `src/Core/MTProto/TL/TLSerializer.php:164`; currently uses `unpack('P', ...)`.
- Confirmed `UserAccountScope::getHistory()` at `src/Core/Services/UserAccountScope.php:178`; calls `messages.getHistory` at lines 180-181 with:
  ```php
  [
      'peer' => $this->normalizePeer($peer),
      'offset_id' => $offsetId,
      'offset_date' => 0,
      'add_offset' => 0,
      'limit' => $limit,
      'max_id' => 0,
      'min_id' => 0,
      'hash' => 0,
  ]
  ```
- Confirmed `UserAccountScope::normalizePeer()` at `src/Core/Services/UserAccountScope.php:569`; it returns the input unchanged.
- Confirmed `BackfillCommand::resolvePeerArgument()` at `src/Laravel/Console/BackfillCommand.php:303` and `BackfillCommand::mirrorPeerLookup()` at line 378.
- Confirmed `resolvePeerArgument()` returns constructed-array peers unchanged, leaves nonnumeric inputs such as `@username` untouched, resolves numeric IDs through `$peerForId($peerId)`, and throws named `self::PEER_UNRESOLVED` when lookup returns no usable constructor.
- Located `PeerShapeTool` at `src/Schema/Eloquent/PeerShapeTool.php:31`, `DialogDiscovery::entry()` at `src/Teleframe/Backfill/DialogDiscovery.php:153`, `EncryptedConnection::call()` at `src/Core/MTProto/Connection/EncryptedConnection.php:260`, and `Client::call()` at `src/Core/MTProto/Client.php:302`.
- Confirmed `Client::call()` invokes `assertEncodable($method)` before mode branching; malformed pre-I/O parameters retain the connection, transport/protocol failures evict it, and a read timeout is retried once on the same cached socket.
- Confirmed `EncryptedConnection::call()` treats `TelegramException` as a typed business outcome without connection-failure logging, while `RuntimeException` is logged as `teleframe.mtproto.connection.failed`.
- Confirmed `src/Core/MTProto/TL/` contains `TLEncoder.php`, `TLDecoder.php`, `TLRegistry.php`, `TLSerializer.php`, and signature/schema support files.
- Direct `pack('P')`/`pack('Q')` equality was measured; masking necessity remains unverified.

### Active
- Trace `getHistory()` through `EncryptedConnection::call()`, `Client::call()`, `TLEncoder`, and the TL schema to reconstruct the exact serialized request body and constructor/key order.
- Compare `BackfillCommand::mirrorPeerLookup()` with `PeerShapeTool::normalize()` and `DialogDiscovery::entry()` peer constructors.
- Run a corrected `/tmp` probe for `pack('P')`, `unpack('P')`, and signed/unsigned bit-pattern round trips.
- Run credential-safe, read-only PDO queries against `/home/me/Documents/projects/teleframe-app` to confirm peer identity and cross-table consistency.
- Select and justify the minimal exact fix and assess possible legitimate Telegram rejection.

### Blocked
- No external blocker.
- Exact TL wire encoding, peer constructor shape, DB identity, masking requirement, and legitimate-rejection assessment remain unresolved.
- No final finding has yet been classified **MEASURED** or **INFERRED**.

## Next Move
1. Read the complete call chain and peer constructors with numbered lines using `timeout`; run a clean `/tmp` serializer/decoder probe.
2. Run credential-safe, read-only PDO queries, then report the most likely cause, minimal exact change, confidence, and candid assessment of possible legitimate Telegram rejection.

## Relevant Files
- `/home/me/Documents/projects/teleframe/src/Laravel/Console/BackfillCommand.php`: `resolvePeerArgument()` at line 303; `mirrorPeerLookup()` at line 378.
- `/home/me/Documents/projects/teleframe/src/Core/Services/UserAccountScope.php`: `getHistory()` at line 178; `normalizePeer()` at line 569.
- `/home/me/Documents/projects/teleframe/src/Core/MTProto/TL/TLSerializer.php`: `packLong()` at line 97; `unpackLong()` at line 164.
- `/home/me/Documents/projects/teleframe/src/Core/MTProto/TL/TLEncoder.php`: final TL request-body encoding.
- `/home/me/Documents/projects/teleframe/src/Core/MTProto/Connection/EncryptedConnection.php`: `call()` at line 260.
- `/home/me/Documents/projects/teleframe/src/Core/MTProto/Client.php`: `call()` at line 302.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Backfill/DialogDiscovery.php`: `entry()` at line 153 and peer constructors.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Backfill/BackfillWorker.php`: observed backfill failure path.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Backfill/FetchQueue.php`: fetch scheduling and failure handling.
- `/home/me/Documents/projects/teleframe/src/Schema/Eloquent/PeerShapeTool.php`: canonical peer normalization/shape implementation.
- `/home/me/Documents/projects/teleframe-app`: app DB configuration and mirror schema.
- `/tmp`: permitted location for corrected serializer/encoder probes.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Produce a read-only diagnosis of Telegram `PEER_ID_INVALID` for peer `8329480050`, reconstruct the exact `messages.getHistory` wire request, identify the minimal justified fix, and assess legitimate-rejection likelihood.
- Classify findings as **MEASURED** or **INFERRED**, leading with the most likely cause and confidence.

## Important Details
- Repo: `/home/me/Documents/projects/teleframe`; current agent level L2; depth-3 agents must remain read-only.
- No edits, commits, pushes, DB writes, further live Telegram calls, `artisan teleframe:backfill` calls, or additional requests against the operator’s single real account.
- Every command must use `timeout -k 5 <secs> <cmd>`; probes are permitted only under `/tmp`.
- Five concurrent lanes exist; ignore their work.
- Observed command: `php artisan teleframe:backfill --account=1724372757 --peer=8329480050 --budget=12`.
- Observed result: `8329480050 {messages:0, requests:5, offset_id:0, status:dead, reason:fetch_failed: PEER_ID_INVALID}`.
- Mirror facts: `tf_dialogs.peer_type=1`, `peer_id=8329480050`; `tf_users_access_hash` contains signed `-7424575095435594625`.
- Cross-check `tf_users`, `tf_chats`, and `tf_dialogs.peer_type`, including constructor, bot, forward, and channel indicators.
- App DB: `/home/me/Documents/projects/teleframe-app`; read `.env` only for connection details and never print the password. Use timeout-bounded, read-only PDO queries.
- `src/Core/*` and `src/Teleframe/*` are strictly zero-`preg_*`; flag any fix requiring regex there.
- Do not test whether a channel works.
- **MEASURED:** On this 64-bit little-endian PHP, direct `pack('P', $v)` and `pack('Q', $v)` matched for `-1`, `-2`, `0`, `1`, `127`, `-7424575095435594625`, and `9007199254740993`; the known hash packs as `7f7459ac499cf698`.
- The earlier `P($v) === P($v & 0xFFFFFFFFFFFFFFFF)` probe had faulty expression/precedence; rerun cleanly before deciding whether masking is required.
- Repository guidance: use `graphify query` for focused questions; broad context is in `graphify-out/GRAPH_REPORT.md`.

## Work State
### Completed
- Confirmed `TLSerializer::packLong()` at `src/Core/MTProto/TL/TLSerializer.php:97`; currently `return pack('P', $i);`.
- Confirmed `TLSerializer::unpackLong()` at `src/Core/MTProto/TL/TLSerializer.php:164`; currently uses `unpack('P', ...)`.
- Confirmed `UserAccountScope::getHistory()` at `src/Core/Services/UserAccountScope.php:178`; calls `messages.getHistory` at lines 180-181 with:
  ```php
  [
      'peer' => $this->normalizePeer($peer),
      'offset_id' => $offsetId,
      'offset_date' => 0,
      'add_offset' => 0,
      'limit' => $limit,
      'max_id' => 0,
      'min_id' => 0,
      'hash' => 0,
  ]
  ```
- Confirmed `UserAccountScope::normalizePeer()` at `src/Core/Services/UserAccountScope.php:569`; returns its input unchanged.
- Confirmed `BackfillCommand::resolvePeerArgument()` at `src/Laravel/Console/BackfillCommand.php:303` and `BackfillCommand::mirrorPeerLookup()` at line 378.
- Confirmed `resolvePeerArgument()` leaves constructed-array peers unchanged, leaves nonnumeric inputs such as `@username` untouched, resolves numeric IDs through `$peerForId($peerId)`, and throws named `self::PEER_UNRESOLVED` when lookup returns no usable constructor.
- Located `PeerShapeTool` at `src/Schema/Eloquent/PeerShapeTool.php:31`, `DialogDiscovery::entry()` at `src/Teleframe/Backfill/DialogDiscovery.php:153`, `EncryptedConnection::call()` at `src/Core/MTProto/Connection/EncryptedConnection.php:260`, and `Client::call()` at `src/Core/MTProto/Client.php:302`.
- Confirmed `Client::call()` invokes `assertEncodable($method)` before mode branching; malformed pre-I/O parameters retain the connection, transport/protocol failures evict it, and a read timeout is retried once on the same cached socket.
- Confirmed `EncryptedConnection::call()` treats `TelegramException` as a typed business outcome without connection-failure logging, while `RuntimeException` is logged as `teleframe.mtproto.connection.failed`.
- Confirmed `src/Core/MTProto/TL/` contains `TLEncoder.php`, `TLDecoder.php`, `TLRegistry.php`, `TLSerializer.php`, and signature/schema support files.
- Direct `pack('P')`/`pack('Q')` equality was measured; masking necessity remains unverified.

### Active
- Trace `getHistory()` through `EncryptedConnection::runCall()`, `Client::call()`, `TLEncoder`, and the TL schema to reconstruct the exact serialized request body and constructor/key order.
- Compare `BackfillCommand::mirrorPeerLookup()` with `PeerShapeTool::normalize()` and `DialogDiscovery::entry()` peer constructors.
- Run a corrected `/tmp` probe for `pack('P')`, `unpack('P')`, and signed/unsigned bit-pattern round trips.
- Run credential-safe, read-only PDO queries against `/home/me/Documents/projects/teleframe-app` to confirm peer identity and cross-table consistency.
- Select and justify the minimal exact fix and assess possible legitimate Telegram rejection.

### Blocked
- No external blocker.
- Exact TL wire encoding, peer constructor shape, DB identity, masking requirement, and legitimate-rejection assessment remain unresolved.
- No final finding has yet been classified **MEASURED** or **INFERRED**.

## Next Move
1. Read the complete call chain and peer constructors with numbered lines using `timeout`; run a clean `/tmp` serializer/decoder probe.
2. Run credential-safe, read-only PDO queries, then report the most likely cause, minimal exact change, confidence, and candid assessment of possible legitimate Telegram rejection.

## Relevant Files
- `/home/me/Documents/projects/teleframe/src/Laravel/Console/BackfillCommand.php`: `resolvePeerArgument()` at line 303; `mirrorPeerLookup()` at line 378.
- `/home/me/Documents/projects/teleframe/src/Core/Services/UserAccountScope.php`: `getHistory()` at line 178; `normalizePeer()` at line 569.
- `/home/me/Documents/projects/teleframe/src/Core/MTProto/TL/TLSerializer.php`: `packLong()` at line 97; `unpackLong()` at line 164.
- `/home/me/Documents/projects/teleframe/src/Core/MTProto/TL/TLEncoder.php`: final TL request-body encoding.
- `/home/me/Documents/projects/teleframe/src/Core/MTProto/Connection/EncryptedConnection.php`: `call()` at line 260 and unread `runCall()` implementation.
- `/home/me/Documents/projects/teleframe/src/Core/MTProto/Client.php`: `call()` at line 302.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Backfill/DialogDiscovery.php`: `entry()` at line 153 and peer constructors.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Backfill/BackfillWorker.php`: observed backfill failure path.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Backfill/FetchQueue.php`: fetch scheduling and failure handling.
- `/home/me/Documents/projects/teleframe/src/Schema/Eloquent/PeerShapeTool.php`: canonical peer normalization/shape implementation.
- `/home/me/Documents/projects/teleframe-app`: app DB configuration and mirror schema.
- `/tmp`: permitted location for corrected serializer/encoder probes.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Produce a read-only diagnosis of Telegram `PEER_ID_INVALID` for peer `8329480050`, reconstruct the exact `messages.getHistory` wire request, identify the minimal justified fix, and assess legitimate-rejection likelihood.
- Classify findings as **MEASURED** or **INFERRED**, leading with the most likely cause and confidence.

## Important Details
- Repo: `/home/me/Documents/projects/teleframe`; current agent level L2; depth-3 agents must remain read-only.
- No edits, commits, pushes, DB writes, further live Telegram calls, `artisan teleframe:backfill` calls, or requests against the operator’s single real account.
- Every command must use `timeout -k 5 <secs> <cmd>`; probes are permitted only under `/tmp`.
- Five concurrent lanes exist; ignore their work.
- App DB: `/home/me/Documents/projects/teleframe-app`; read `.env` only for connection details and never print the password. Use timeout-bounded, read-only PDO queries.
- `src/Core/*` and `src/Teleframe/*` are strictly zero-`preg_*`; flag any fix requiring regex there.
- Do not test whether a channel works.
- Repository guidance: use `graphify query` for focused questions; broad context is in `graphify-out/GRAPH_REPORT.md`.
- Observed command: `php artisan teleframe:backfill --account=1724372757 --peer=8329480050 --budget=12`.
- Observed result: `8329480050 {messages:0, requests:5, offset_id:0, status:dead, reason:fetch_failed: PEER_ID_INVALID}`.
- Mirror facts: `tf_dialogs.peer_type=1`, `peer_id=8329480050`; `tf_users_access_hash` contains signed `-7424575095435594625`.
- **MEASURED:** On this 64-bit little-endian PHP, direct `pack('P', $v)` and `pack('Q', $v)` matched for `-1`, `-2`, `0`, `1`, `127`, `-7424575095435594625`, and `9007199254740993`; the known hash packs as `7f7459ac499cf698`.
- The earlier `P($v) === P($v & 0xFFFFFFFFFFFFFFFF)` probe had faulty expression/precedence; rerun cleanly before deciding whether masking is required.
- No final cause, exact wire encoding, DB identity, masking requirement, or legitimate-rejection assessment is yet classified **MEASURED** or **INFERRED**.

## Work State
### Completed
- Located `EncryptedConnection::runCall()` as a private method at `src/Core/MTProto/Connection/EncryptedConnection.php:305`, called from `EncryptedConnection::call()` at line 273.
- Began inspecting `TLEncoder::encodeObject()`: it packs `TLRegistry::id($constructor)` using `TLSerializer::packInt()`, iterates schema fields in signature order, combines explicit flag words with conditional field bits, and skips conditional fields when absent, `null`, or `false`.
- Confirmed `TLSerializer::packLong()` at `src/Core/MTProto/TL/TLSerializer.php:97`; currently `return pack('P', $i);`.
- Confirmed `TLSerializer::unpackLong()` at `src/Core/MTProto/TL/TLSerializer.php:164`; currently uses `unpack('P', ...)`.
- Confirmed `UserAccountScope::getHistory()` at `src/Core/Services/UserAccountScope.php:178`; calls `messages.getHistory` at lines 180-181 with:
  ```php
  [
      'peer' => $this->normalizePeer($peer),
      'offset_id' => $offsetId,
      'offset_date' => 0,
      'add_offset' => 0,
      'limit' => $limit,
      'max_id' => 0,
      'min_id' => 0,
      'hash' => 0,
  ]
  ```
- Confirmed `UserAccountScope::normalizePeer()` at `src/Core/Services/UserAccountScope.php:569`; returns its input unchanged.
- Confirmed `BackfillCommand::resolvePeerArgument()` at `src/Laravel/Console/BackfillCommand.php:303` and `BackfillCommand::mirrorPeerLookup()` at line 378.
- Confirmed `resolvePeerArgument()` leaves constructed-array peers unchanged, leaves nonnumeric inputs such as `@username` untouched, resolves numeric IDs through `$peerForId($peerId)`, and throws named `self::PEER_UNRESOLVED` when lookup returns no usable constructor.
- Located `PeerShapeTool` at `src/Schema/Eloquent/PeerShapeTool.php:31`, `DialogDiscovery::entry()` at `src/Teleframe/Backfill/DialogDiscovery.php:153`, `EncryptedConnection::call()` at `src/Core/MTProto/Connection/EncryptedConnection.php:260`, and `Client::call()` at `src/Core/MTProto/Client.php:302`.
- Confirmed `Client::call()` invokes `assertEncodable($method)` before mode branching; malformed pre-I/O parameters retain the connection, transport/protocol failures evict it, and a read timeout is retried once on the same cached socket.
- Confirmed `EncryptedConnection::call()` treats `TelegramException` as a typed business outcome without connection-failure logging, while `RuntimeException` is logged as `teleframe.mtproto.connection.failed`.
- Confirmed `src/Core/MTProto/TL/` contains `TLEncoder.php`, `TLDecoder.php`, `TLRegistry.php`, `TLSerializer.php`, and signature/schema support files.
- Made no repository or database changes.

### Active
- Read the complete `EncryptedConnection::runCall()` implementation and remaining `TLEncoder` logic.
- Inspect the `messages.getHistory` TL schema and reconstruct the exact serialized request body, constructor ID, field order, peer shape, and key bytes.
- Compare `BackfillCommand::mirrorPeerLookup()` with `PeerShapeTool::normalize()` and `DialogDiscovery::entry()` peer constructors.
- Run a corrected `/tmp` probe for `pack('P')`, `unpack('P')`, and signed/unsigned bit-pattern round trips.
- Run credential-safe, read-only PDO queries against `/home/me/Documents/projects/teleframe-app` to confirm peer identity and cross-table consistency.
- Select and justify the minimal exact fix, confidence, and possible legitimate Telegram rejection likelihood.

### Blocked
- No external blocker.
- Exact TL wire encoding, peer constructor shape, DB identity, masking requirement, and legitimate-rejection assessment remain unresolved.

## Next Move
1. Read the complete call chain and peer constructors with numbered lines using `timeout`; run a clean `/tmp` serializer/decoder and encoder probe.
2. Run credential-safe, read-only PDO queries, then report the most likely cause, minimal exact change, confidence, and candid assessment of possible legitimate Telegram rejection.

## Relevant Files
- `/home/me/Documents/projects/teleframe/src/Laravel/Console/BackfillCommand.php`: `resolvePeerArgument()` at line 303; `mirrorPeerLookup()` at line 378.
- `/home/me/Documents/projects/teleframe/src/Core/Services/UserAccountScope.php`: `getHistory()` at line 178; `normalizePeer()` at line 569.
- `/home/me/Documents/projects/teleframe/src/Core/MTProto/TL/TLSerializer.php`: `packLong()` at line 97; `unpackLong()` at line 164.
- `/home/me/Documents/projects/teleframe/src/Core/MTProto/TL/TLEncoder.php`: final TL request-body encoding; `encodeObject()` starts at line 12.
- `/home/me/Documents/projects/teleframe/src/Core/MTProto/TL/TLRegistry.php`: constructor IDs and TL signatures.
- `/home/me/Documents/projects/teleframe/src/Core/MTProto/Connection/EncryptedConnection.php`: `call()` at line 260; `runCall()` at line 305.
- `/home/me/Documents/projects/teleframe/src/Core/MTProto/Client.php`: `call()` at line 302.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Backfill/DialogDiscovery.php`: `entry()` at line 153 and peer constructors.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Backfill/BackfillWorker.php`: observed backfill failure path.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Backfill/FetchQueue.php`: fetch scheduling and failure handling.
- `/home/me/Documents/projects/teleframe/src/Schema/Eloquent/PeerShapeTool.php`: canonical peer normalization/shape implementation.
- `/home/me/Documents/projects/teleframe-app`: app DB configuration and mirror schema.
- `/tmp`: permitted location for corrected serializer/encoder probes.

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

[automatic recovery] Your previous turn failed before producing output (status 400). This is attempt 1 of 5. Continue on the same model. Do not apologise and do not restart the task. Re-read your last state and carry on.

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
- Complete a read-only diagnosis of Telegram `PEER_ID_INVALID` for peer `8329480050`, reconstruct the exact `messages.getHistory` wire request, identify the minimal justified fix, and assess legitimate-rejection likelihood.
- Classify findings as **MEASURED** or **INFERRED**, leading with the most likely cause and confidence.

## Important Details
- Repo: `/home/me/Documents/projects/teleframe`; current level L2; depth-3 agents must remain read-only.
- Before continuing, the resumed agent must make registration its first tool call by appending one exact row to `docs/agent-registry.md`, then read `docs/ORCHESTRATION.md` and relevant `.brain/verbatim/` files.
- Run a cheap observable command at least once per minute; registration proves liveness, not ongoing activity.
- No edits, commits, pushes, DB writes, further live Telegram calls, `artisan teleframe:backfill` calls, or requests against the operator’s single real account.
- Every command must use `timeout -k 5 <secs> <cmd>`; probes are permitted only under `/tmp`.
- Five concurrent lanes exist; ignore their work.
- App DB: `/home/me/Documents/projects/teleframe-app`; read `.env` only for connection details and never print the password. Use timeout-bounded, read-only PDO queries.
- `src/Core/*` and `src/Teleframe/*` are strictly zero-`preg_*`; flag any fix requiring regex there.
- Do not test whether a channel works.
- Use `graphify query` for focused questions; broad context is in `graphify-out/GRAPH_REPORT.md`.
- Observed command: `php artisan teleframe:backfill --account=1724372757 --peer=8329480050 --budget=12`.
- Observed result: `8329480050 {messages:0, requests:5, offset_id:0, status:dead, reason:fetch_failed: PEER_ID_INVALID}`.
- Mirror facts: `tf_dialogs.peer_type=1`, `peer_id=8329480050`; `tf_users_access_hash` contains signed `-7424575095435594625`.
- **MEASURED:** On this 64-bit little-endian PHP, direct `pack('P', $v)` and `pack('Q', $v)` matched for `-1`, `-2`, `0`, `1`, `127`, `-7424575095435594625`, and `9007199254740993`; the known hash packs as `7f7459ac499cf698`.
- The earlier `P($v) === P($v & 0xFFFFFFFFFFFFFFFF)` probe had faulty expression/precedence; rerun cleanly before deciding whether masking is required.
- No final cause, exact wire encoding, DB identity, masking requirement, or legitimate-rejection assessment is yet classified **MEASURED** or **INFERRED**.
- If a researchable decision arises, record it under `.brain/decisions/` with alternatives and rationale rather than asking the operator.

## Work State
### Completed
- Located `EncryptedConnection::call()` at `src/Core/MTProto/Connection/EncryptedConnection.php:260` and private `runCall()` at line 305.
- Confirmed `call()` logs successful RPC duration/bytes, rethrows `TelegramException` as a typed business outcome, and logs/rethrows `RuntimeException` as `teleframe.mtproto.connection.failed`.
- Confirmed `runCall()` performs the one-RPC `invokeWithLayer` or bare-constructor round trip and returns `[decoded result, bytes of the last sent packet]` for timing/reporting.
- Began inspecting `TLEncoder::encodeObject()`: it packs `TLRegistry::id($constructor)` using `TLSerializer::packInt()`, iterates schema fields in signature order, combines explicit flag words with conditional field bits, and skips conditional fields when absent, `null`, or `false`.
- Confirmed `TLSerializer::packLong()` at `src/Core/MTProto/TL/TLSerializer.php:97` currently returns `pack('P', $i)`.
- Confirmed `TLSerializer::unpackLong()` at line 164 currently uses `unpack('P', ...)`.
- Confirmed `UserAccountScope::getHistory()` at `src/Core/Services/UserAccountScope.php:178` invokes `messages.getHistory` with `peer`, `offset_id`, `offset_date=0`, `add_offset=0`, `limit`, `max_id=0`, `min_id=0`, and `hash=0`.
- Confirmed `UserAccountScope::normalizePeer()` at line 569 returns its input unchanged.
- Confirmed `BackfillCommand::resolvePeerArgument()` at `src/Laravel/Console/BackfillCommand.php:303` and `mirrorPeerLookup()` at line 378.
- Confirmed `resolvePeerArgument()` leaves constructed-array peers unchanged, leaves nonnumeric inputs such as `@username` untouched, resolves numeric IDs through `$peerForId($peerId)`, and throws `self::PEER_UNRESOLVED` when lookup returns no usable constructor.
- Located `PeerShapeTool` at `src/Schema/Eloquent/PeerShapeTool.php:31`, `DialogDiscovery::entry()` at `src/Teleframe/Backfill/DialogDiscovery.php:153`, and `Client::call()` at `src/Core/MTProto/Client.php:302`.
- Confirmed `Client::call()` invokes `assertEncodable($method)` before mode branching; malformed pre-I/O parameters retain the connection, transport/protocol failures evict it, and a read timeout retries once on the same cached socket.
- Confirmed `src/Core/MTProto/TL/` contains `TLEncoder.php`, `TLDecoder.php`, `TLRegistry.php`, `TLSerializer.php`, and schema/signature support files.
- Made no repository or database changes.

### Active
- Register the resumed L2 agent in `docs/agent-registry.md`, then read the orchestration protocol and task-relevant verbatim operator notes.
- Inspect the complete `messages.getHistory` TL schema and `TLEncoder` implementation to reconstruct constructor ID, field order, peer constructor shape, and exact key bytes.
- Compare `BackfillCommand::mirrorPeerLookup()` with `PeerShapeTool::normalize()` and `DialogDiscovery::entry()` peer constructors.
- Run a corrected `/tmp` probe for `pack('P')`, `unpack('P')`, signed/unsigned bit-pattern round trips, and serializer/decoder behavior.
- Run credential-safe, timeout-bounded, read-only PDO queries against `/home/me/Documents/projects/teleframe-app` to confirm peer identity and cross-table consistency.
- Select and justify the minimal exact fix, confidence, and possible legitimate Telegram rejection likelihood.

### Blocked
- No external blocker.
- Registration status after the latest resumption prompt is unknown and must be checked as the immediate first action.
- Exact TL wire encoding, peer constructor shape, DB identity, masking requirement, and legitimate-rejection assessment remain unresolved.

## Next Move
1. Make the mandatory first tool call: append the resumed agent row to `docs/agent-registry.md`; immediately beat with `git status`, then read `docs/ORCHESTRATION.md` and relevant `.brain/verbatim/` notes.
2. Using timeout-bounded commands, read the complete call chain, schema, and peer constructors; run corrected `/tmp` serializer/encoder probes and credential-safe read-only PDO queries, then report the leading cause, minimal exact change, confidence, and legitimate-rejection likelihood.

## Relevant Files
- `/home/me/Documents/projects/teleframe/docs/ORCHESTRATION.md`: mandatory orchestration protocol.
- `/home/me/Documents/projects/teleframe/docs/agent-registry.md`: required crash-resume liveness ledger.
- `/home/me/Documents/projects/teleframe/.brain/verbatim/`: authoritative unedited operator context.
- `/home/me/Documents/projects/teleframe/src/Laravel/Console/BackfillCommand.php`: `resolvePeerArgument()` at line 303; `mirrorPeerLookup()` at line 378.
- `/home/me/Documents/projects/teleframe/src/Core/Services/UserAccountScope.php`: `getHistory()` at line 178; `normalizePeer()` at line 569.
- `/home/me/Documents/projects/teleframe/src/Core/MTProto/TL/TLSerializer.php`: `packLong()` at line 97; `unpackLong()` at line 164.
- `/home/me/Documents/projects/teleframe/src/Core/MTProto/TL/TLEncoder.php`: final TL request-body encoding; `encodeObject()` starts at line 12.
- `/home/me/Documents/projects/teleframe/src/Core/MTProto/TL/TLRegistry.php`: constructor IDs and TL signatures.
- `/home/me/Documents/projects/teleframe/src/Core/MTProto/Connection/EncryptedConnection.php`: `call()` at line 260; `runCall()` at line 305.
- `/home/me/Documents/projects/teleframe/src/Core/MTProto/Client.php`: `call()` at line 302 and connection retention/eviction behavior.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Backfill/DialogDiscovery.php`: `entry()` at line 153 and peer constructors.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Backfill/BackfillWorker.php`: observed backfill failure path.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Backfill/FetchQueue.php`: fetch scheduling and failure handling.
- `/home/me/Documents/projects/teleframe/src/Schema/Eloquent/PeerShapeTool.php`: canonical peer normalization/shape implementation.
- `/home/me/Documents/projects/teleframe-app`: app DB configuration and mirror schema.
- `/tmp`: permitted location for corrected serializer/encoder probes.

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

I already registered; continuing the diagnosis. Wire body encodes byte-exactly correct. Now the DB verification.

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

Peer 8329480050 and hash −7424575095435594625 are **absent from every mirror table**. Checking for a second DB and how a hashless peer still reached Telegram.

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

Key finding forming: peer absent from mirror (now refused pre-dial), and the recorded "needs `& 0xFFFF…`" hazard looks like a probe artifact. Verifying `pack('P')` sign handling precisely.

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

Registration was already banked as `peer-invalid-diag`. Diagnosis complete.

## `PEER_ID_INVALID` for peer 8329480050 — final### Most likely cause (INFERRED, high confidence)

**A stale/incorrect peer row in the mirror, not a wire-encoding defect.** Telegram rejected the *peer identity*; every byte Teleframe sends is provably correct.

### What is MEASURED (not inferred)

**1. The wire body is byte-exact correct.** Encoding the real args through the real encoder:

```
C5E62344 4CA5E8DD 72C779F0 01000000   <- 0x4423e6c5 getHistory, 0xdde8a54c inputPeerUser
7F7459AC 499CF698 <- user_id 8329480050, access_hash -7424575095...
00000000 00000000 00000000 14000000     <- offset_id 0, offset_date 0, add_offset 0, limit 20
00000000 00000000 0000000000000000 <- max_id 0, min_id 0, hash 0
```
Constructor ids match `methods-mtproto.json` and `api.tl`; field order matches the signature; 56 bytes is the right size.

**2. `pack('P')` is correct for signed hashes — no masking is needed.** Compared against a hand-computed little-endian two's-complement, 11/11 match, including the hash in question:

```
-7424575095435594625  pack=7F7459AC499CF698  expected=7F7459AC499CF698  MATCH
```

This **refutes** the hazard recorded in commit `f8b0e869` ("the stored value is the signed projection, so re-serialising needs `& 0xFFFFFFFFFFFFFFFF`"). That claim came from a faulty probe — `&` in PHP is a signed bitwise op, so `P($v)` and `P($v & 0xFFFF…)` can never be equal for any negative `v`. `pack('P', -1)` already emits `FFFFFFFFFFFFFFFF`. **No encoder fix is justified, and applying a mask would corrupt every hash.**

**3. The peer does not exist in the mirror at all.** Scanned every `tf_*` table, every int/char/text column, for `8329480050`, `-1008329480050`, and `-7424575095435594625`: **0 hits.** Current `tf_dialogs` = 108 rows (106 channel, 1 chat, 1 user); the only `peer_type=1` user is `5727633160`.

**4. At HEAD this command no longer dials at all.** Executing the real code path with a null resolver:

```
REFUSED: peer_without_access_hash: --peer=8329480050 cannot be crawled — this account holds
no access_hash for peer id 8329480050 … No request was spent.
```

### The failing run predates the current data

The `PEER_ID_INVALID` output is quoted in `f8b0e869` (2026-10-03); the refusal gate `resolvePeerArgument()` arrived in `f3f94b68` (2026-10-02 21:58). So when that run happened, the peer **did** resolve and **did** reach the wire — meaning `tf_dialogs` or `tf_chats` then held a row for it. Every mirror table has since been reseeded, and the peer is gone from it.

`PEER_ID_INVALID` is therefore Telegram refusing a peer whose `(id, access_hash, constructor)` triple did not name anything it could read. Two candidates, indistinguishable now that the rows are deleted:

- **user branch** — `inputPeerUser` with a stale hash (access hashes rotate; a month-old row is worthless). Most likely; hashes for users invalidate silently.
- **chat branch** — `inputPeerChat` naming a user id, which is exactly what `PEER_ID_INVALID` means for a chat constructor. Plausible given `tf_chats` now holds channels too.

Both are mirror-data faults. Neither implicates the encoder.

### Minimal justified fix

**None in `src/Core/MTProto/TL/`.** The measured evidence exonerates it. Two data-side items remain, both small:

1. `BackfillWorker` already surfaces the typed wire name — but a peer that resolves and is then rejected by identity should be recorded **terminal** with its own reason, not re-queued, so `--restart` isn't the only way out.
2. A rejected `access_hash` should invalidate that mirror row, so the next `--discover` re-fetches a fresh hash instead of replaying a dead one forever.

### Honest limits

No live call was made, so the user-vs-chat branch is unresolvable from the tree alone — the rows that would settle it were deleted. What is *not* uncertain: the encoder is correct, and the account currently holds no usable hash for this peer, so the correct behaviour today is the refusal the command now prints.
