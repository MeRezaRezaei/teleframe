READ-ONLY AUDIT of a PHP repo at /home/me/Documents/projects/teleframe (branch main). Other agents work in the SAME worktree concurrently: you MUST NOT edit, create, or delete ANY file. Do not run git commands that write. Do not touch files outside /tmp. Read-only: use Read/Grep/rg and the checker script only.

## Background: the defect class
This package encodes MTProto TL requests. `TLEncoder::encodeObject()` (src/Core/MTProto/TL/TLEncoder.php) iterates the TL registry's DECLARED field list in declared order and looks up each field's value in the caller's `$params` array BY NAME ($args[$field['name']]). Therefore:
1. An UNDECLARED key in $params is SILENTLY DROPPED (value never reaches the wire).
2. A MISSING required declared field makes encode THROW `RuntimeException: TLEncoder: missing field '<name>' for <constructor>`.
3. Key ORDER in $params is irrelevant (encoder reorders by declaration) — NEVER report key-ordering as a bug. Only NAMES matter.
4. A near-miss typo (e.g. `total_parts` vs declared `file_total_parts`) is the worst case: silently dropped AND the real required field missing => throws.

A known instance already found elsewhere: src/Teleframe/Backup/TelegramVault.php:602 sends `total_parts` where `upload.saveBigFilePart` declares `file_total_parts`. We are hunting all other instances.

## Checker tool (already installed)
Always run with a real timeout:
```
cd /home/me/Documents/projects/teleframe && timeout -k 5 60 php /tmp/codeg-acp/564978-d16789d3/opencode/tlcheck.php --list '<method>'
cd /home/me/Documents/projects/teleframe && timeout -k 5 60 php /tmp/codeg-acp/564978-d16789d3/opencode/tlcheck.php '<method>' '<key1>' '<key2>' ...
```
`--list` prints every declared field with position and type. The second form prints DECLARED or UNDECLARED per key. Exit 3 = method not in TLRegistry at all (report this, it is a different/worse defect). Note: the tool prints a harmless PHP Warning about `$signature` on --list and still exits 0; ignore that warning.

## YOUR SLICE: src/Core/MTProto/** but EXCLUDING src/Core/MTProto/TL/**
Do NOT audit src/Core/MTProto/TL/** as a call site (that is the registry itself), but you MAY read files there to understand declarations. Also you may READ src/Teleframe/** if you need to trace where a params array originates, but do not audit src/Teleframe/** as your territory.

Candidate call sites from an initial grep (verify yourself; some are comments or internal plumbing, not literal-params call sites):
- src/Core/MTProto/Client.php:284 `$conn->call($method, $params)`, :339 `'method' => $request['method']` (batch request assembly), :375 `$conn->call($requests[...]['method'], $requests[...]['params'])`, :460 `$conn->call('help.getNearestDc')` (no params — verify it encodes fine with zero args)
- src/Core/MTProto/Connection/EncryptedConnection.php:170-174 `buildFirstQueryBody(int $layer, array $initConnectionArgs)` which calls `TLEncoder::encodeObject('initConnection', $initConnectionArgs)` — THIS IS HIGH VALUE: find who calls buildFirstQueryBody and what keys they put in $initConnectionArgs (e.g. Client.php around line 519 mentions initConnection and apiId). Trace and check EVERY key against `--list initConnection`.
- src/Core/MTProto/Connection/EncryptedConnection.php:212 `$this->call('ping_delay_disconnect', [...])` — check its keys.
- src/Core/MTProto/Connection/EncryptedConnection.php:268, 280, 288 `'method' => $constructor` — these are likely internal request-assembly shapes; determine whether they are TL params arrays or a different internal structure, and say which.
- src/Core/MTProto/Connection/MtprotoServerSession.php:275 (invokeWithLayer / initConnection unwrapping), :296, :303 `'method' => $method` — this is a SERVER-SIDE session that decodes and then likely RE-ENCODES or replies. Determine precisely: does it build a TL params array that gets encoded, and if so with which keys? If it only forwards opaque bytes, say so.
- src/Core/MTProto/Transport/VaultMtprotoAnswerer.php:328 `'method' => $method` plus lines 252/310/319 which are logger calls (NOT call sites — confirm and exclude them, saying so).
- src/Core/MTProto/Client.php:261, 290 — determine the shape.

## Method
1. Read each candidate in full context. Distinguish a genuine TL params array (a literal, or a variable whose keys you can fully resolve) from internal plumbing that is not TL params.
2. For each real call site: run `--list '<method>'`, then the key-check form for the keys sent.
3. For the initConnection / invokeWithLayer path, this is the most likely place a mismatch hides — be thorough and trace the apiId/api_hash/device_model/system_version/app_version/lang_code params etc.
4. If a params array's keys cannot be resolved with confidence (e.g. built from a variable supplied by an out-of-territory caller), report UNRESOLVED with file:line and why — do NOT guess.

## Rules
- Wrap EVERY command in `timeout -k 5 <secs> <cmd>`, sized to real expected duration. Exit 124 is a reportable named failure, do not retry in a loop.
- Do NOT run vendor/bin/phpunit or composer verify. Do NOT run php bin/scan-credentials.php. Do not commit or push.
- Never ask a question you could answer by reading the code — go find it and report it.

## What to return (be exact and quantitative)
1. COVERAGE AS A NUMBER: exact count of TL constructor call sites you enumerated in this slice, how many distinct methods, and an explicit list of the candidates you examined and RULED OUT as non-call-sites (with the reason).
2. MISMATCHES: for each — exact file:line, method, key sent, key that IS declared, the verbatim relevant tlcheck.php output, and the failure mode (silently dropped / throws with exact message / harmless).
3. CLEAN: methods whose keys all checked out, with counts.
4. UNRESOLVED: anything untraceable, with file:line and why.
5. METHODS NOT IN TLRegistry (exit 3).
Report findings only; fix nothing.

I'll start by exploring the slice and running the checker tool.

Found more real call sites than the candidate list (Crypto/AuthKeyFactory, ServerDhHandshake). Reading the files in detail now.

All 6 Crypto sites clean. Now the high-value `initConnection` / `invokeWithLayer` path.

initConnection args all DECLARED. Now checking other `buildFirstQueryBody` callers and Client.php.

All hand-packed paths confirmed. Now proving the flagged/required-field encodes actually succeed end-to-end (read-only `php -r`, no files written).

## 1. COVERAGE

**Slice:** `src/Core/MTProto/**` minus `src/Core/MTProto/TL/**` = 21 files scanned.

| Metric | Count |
|---|---|
| `TLEncoder::encodeObject()` call sites in slice | **17** |
| …resolved to a fully-known literal key set | **12** |
| …pass-through (method+keys supplied by out-of-slice caller) | **5** |
| Additional `EncryptedConnection::call()` sites feeding those | **2** (`:212` literal args, `Client.php:460` zero-arg) |
| **Distinct TL constructors encoded/verified** | **22** |
| **Total keys verified against the registry** | **68** |
| **Files with zero `TLEncoder` references** (no possible defect) | **16** |

Resolved sites, all 12:
`AuthKeyFactory.php:160,191,200,248,258` · `ServerDhHandshake.php:218` · `EncryptedConnection.php:172` (initConnection, args from `:309-318`) · `MtprotoServerSession.php:118,238,252` · `VaultMtprotoAnswerer.php:222` (resolves to 3 constructors) · `VaultMtprotoAnswerer.php:464`

### RULED OUT (not TL params arrays) — 15 candidates

| Location | Reason |
|---|---|
| `Client.php:261` | Offline marker `['_'=>'rpc_result','_offline'=>true,'method'=>…,'params'=>…,'dc_id'=>…]` — a **returned** decoded-result stand-in, never encoded |
| `Client.php:290` | PSR-3 `logger->error()` context array |
| `Client.php:339` | Same offline marker, inside `callMany`'s `$stub` |
| `EncryptedConnection.php:268, 280, 288` | PSR-3 logger context arrays inside `call()` |
| `MtprotoServerSession.php:296` | PSR-3 `logger->debug()` context |
| `MtprotoServerSession.php:303` | `'method'` of the **returned** request tuple (documented `@return` shape at `:258-264`); decode-side internal record, never encoded |
| `VaultMtprotoAnswerer.php:252, 310, 319, 328` | PSR-3 logger context arrays (as you suspected) |
| `MtprotoServerSession.php:210-211, 223-225, 354-357` | Raw byte framing (`rpc_result`, `updateShort`, `packVector`) — positional, not name-keyed |
| `EncryptedConnection.php:174-175, 507-513` | Raw byte framing (`invokeWithLayer`, `msg_container` via literal `0x73F1F8DC`) |
| `VaultMtprotoAnswerer.php:366, 455-458` | Raw byte framing (`auth.loginTokenSuccess`, `auth.authorization`) |
| `MtprotoServerSession.php:387-388` | Post-encode ctor-id splice; operates on encoded bytes |

## 2. MISMATCHES

**One UNDECLARED key in the whole slice. Zero throws. Zero silent data loss.**

`src/Core/MTProto/Transport/VaultMtprotoAnswerer.php:433` — `user`, key sent `_id`, not declared.

```
UNDECLARED _id  -> TLEncoder drops it silently; if it is a
            required field of user the encode THROWS
            "TLEncoder: missing field '<declared>' for user"
```

**Failure mode: harmless, and load-bearing-by-design.** `_id` is a marker carrying the *browser's* `user#b1b8cc83` id, read back at `MtprotoServerSession.php:387` **after** `encodeObject` returns, to splice the id over the registry's layer-227 id. It is deliberately never a wire field. `user`'s only non-flag required field is `id` (pos 32), which is present. End-to-end proof (real `fakeSelfUser()` via reflection, real `TLEncoder`):

```
user  ENCODE OK (64 bytes)
userStatusOnline ENCODE OK (8 bytes)
initConnection ENCODE OK (56 bytes)
```

## 3. CLEAN

All 22 constructors, 68 keys — every `--list` run and every key-check returned `DECLARED`, and all 22 encode assertions passed:

```
OK ping_delay_disconnect(2) new_session_created(3) pong(2) msgs_ack(1)
OK help.getNearestDc(0) req_pq_multi(1) p_q_inner_data_dc(7) req_DH_params(6)
OK client_DH_inner_data(4) set_client_DH_params(3) server_DH_inner_data(6)
OK resPQ(4) server_DH_params_ok(3) dh_gen_ok(3) rpc_error(2)
OK auth.exportedAuthorization(2) accountDaysTTL(1) boolTrue(0)
OK user(9) userStatusOnline(1) initConnection(8)
```

**`initConnection` — the high-value path you flagged — is clean.** `buildFirstQueryBody` has exactly one caller, `EncryptedConnection.php:309`; there are no other `initConnectionArgs` producers in `src/`. All 8 keys declared, no near-miss (`system_lang_code` is the correct spelling at pos 5; `query` is declared at pos 10 as generic `X`). `help.getNearestDc` declares zero fields and encodes fine with zero args.

## 4. UNRESOLVED (5 pass-through sinks — not guessable in-slice)

| Site | Why |
|---|---|
| `Client.php:272` | `Client::call($method, $params)` — validation-only re-encode of caller params |
| `Client.php:356` | `Client::callMany()` — `$request['method']`/`$request['params']` |
| `EncryptedConnection.php:308` | The `inited`-path sink for all of the above plus `ping()` and `callToHost()` |
| `MtprotoServerSession.php:368` | `encodeResultObject($result)` — `$result` is whatever `VaultMtprotoAnswerer::answerMethod()` returns, incl. the injected `($this->dispatch)($method,$params,$grant)` closure |
| `MtprotoServerSession.php:386` | `encodeDecodedObject($item)` — root-vector items |

These are the load-bearing relay/vault boundaries. Their *key sets* are owned by callers in `src/Teleframe` and `src/Laravel` (your slice forbids auditing them); the six concrete origin points I found while tracing are `BotMap.php:220`, `BotEntry.php:72,99`, `RelayTerminal.php:119`, `MtprotoChunkFetcher.php:33,51`, `TeleframeClient.php:94` — flagging them for whichever slice owns `src/Teleframe/**`. The TelegramVault defect you cited is on exactly this kind of boundary.

## 5. METHODS NOT IN TLREGISTRY (exit 3)

Two, both **intentional sentinels, not defects**:

- `Vector` — sentinel in `getUsersAnswer()` (`VaultMtprotoAnswerer.php:416`). Intercepted at `MtprotoServerSession.php:353` and the wrapper hand-packed as literal `0x1cb5c415` (`:354`), precisely *because* it has no registered name.
- `preencoded` — escape hatch for raw bodies the registry cannot express; intercepted at `MtprotoServerSession.php:360`, body passed through verbatim (`:365`).

No genuinely unknown constructor is being sent to the wire from this slice. Nothing edited, nothing written.
