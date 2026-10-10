# Subagent report `ses_f36689ae2ffebbjfO4Dvk5pNnU`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3cab5949ffekI0UNi8hsGVg15`
- title: Implement relay fake-auth shim (@general subagent)
- started: 2026-09-22T14:48:57Z
- messages: 11
- tokens in/out/reasoning: 986851/18141/13073

---

## Objective
- Complete the server-side "fake-auth already-authorized" relay shim in `/home/me/Documents/projects/teleframe` per `/tmp/relay-shim-brief.md`: (A) fix root-vector round-trip so a vault-dispatched `Vector<User>` (bare list, no `_`) no longer throws, (B) replace the invalid `auth.* → ['_' => 'boolTrue']` answers with an exact-string local-answer table, (C) preserve real RPC error codes in the dispatch catch, plus extend the loopback test and run phpunit / `composer verify` / smoke gates. The working tree already carries an **uncommitted partial implementation** (vs HEAD `cb626a17`) that must be verified and finished against the spec — not redone from scratch.

## Important Details
- **Defect 1 (CRITICAL):** browser `users.getUsers` (self fetch at hydration) dispatches against the vault → vault returns `Vector<User>` → decodes to a bare PHP list with no `_` → `VaultMtprotoAnswerer::answerMethod()` `src/Core/MTProto/Transport/VaultMtprotoAnswerer.php:216` throws `RuntimeException` ("...must return a decoded result array carrying '_'"). Fix: after dispatch, if `is_array($result)` && `array_is_list($result)`, wrap as `['_' => 'Vector', 'items' => $result]`.
- **Defect 2:** `auth.exportLoginToken` / `auth.importLoginToken` / `auth.signIn` answered `['_' => 'boolTrue']` (invalid ctor) at `VaultMtprotoAnswerer.php:195-199`; fresh login can never complete.
- **Zero-regex constraint:** exact string match / `str_starts_with` / ctor-id ints only, no `preg_*`.
- **DO-NOT touch:** `EncryptedConnection.php`, `RelayCommand.php`, `RelayVaultTerminalFactory.php`, `TLDecoder`, `.env`, no commit/push, no `tgweb/dist` rebuild. Only `VaultMtprotoAnswerer.php`, `MtprotoServerSession.php`, and their test; nothing not strictly needed for the shim.
- **Must STAY on real dispatch (do NOT make local):** `updates.getState` (live proof → makes `checkAuthorization` pass, skips QR), `help.getConfig`, `users.getFullUser` (returns `users.userFull`, has `_`).
- **Tabled local answers (exact key, small private methods):** `auth.exportLoginToken` → `auth.loginToken` {expires ~300, token random 16 bytes}; `auth.importLoginToken` → `auth.loginTokenSuccess` {authorization:{`_`:'auth.authorization', user: fake self user}}; `auth.importAuthorization` → `auth.authorization` {user: fake self user}; `account.registerDevice` → `boolTrue`; `account.getAccountTtl` → `accountDaysTTL` {days ~365}; **any OTHER `auth.*` not tabled → `rpc_error` (code 400, msg `TELEFRAME_METHOD_NOT_IMPLEMENTED`), NOT `boolTrue`**.
- **Fake self user:** `['_' => 'user', 'self' => true, 'id' => 1724372757, 'access_hash' => 0, 'first_name' => 'Ana', 'last_name' => '', 'username' => 'ShareYourLinkManager', 'phone' => '', 'status' => ['_' => 'userStatusOnline']]`; use registered ctor ids, hand-pack via `TLSerializer::packInt`/`packLong`/`packString` when missing, verify ids against what the vendored tgweb gramjs browser expects.
- **Vector encode:** `'_' => 'Vector'` encodes as `TLSerializer::packInt(0x1cb5c415)` + count + `TLEncoder::encodeObject(item['_'], item)`; `VECTOR_CONSTRUCTOR_ID = 0x1cb5c415` confirmed at `TLSerializer.php:16`; `TLSerializer::packVector` presence at ∼:122-130 documented in brief but **NOT yet confirmed in file**; blank/missing `_` items → clear RuntimeException, never a silent corrupt frame.
- **Error-code preservation:** `VaultMtprotoAnswerer.php:201-214` catch should return `['_' => 'rpc_error', 'error_code' => (int), 'error_message' => (string)]` when the throwable is RPC-shaped (`getCode()`/`getMessage()` e.g. 401 NOT_AUTHORIZED, or code/message props); generic fallback otherwise; never log session strings/keys.
- **Confirmed ctor/layer facts (this session):** teleframe-app `TL_telegram_v227.tl` (layer-227 mirror of the registry) holds `user#31774388` with **`self:flags.10?true`** + `flags2:#` and `id:long access_hash:flags.0?long ... status:flags.6?UserStatus` (`:89`); `accountDaysTTL#b8d0afdf` (:630), `auth.exportedAuthorization#b434e2b8` (:235), `auth.loginToken#629f1980` (:1335), `auth.loginTokenMigrateTo#68e9916` (:1336), `auth.loginTokenSuccess#390d5c5e` (:1337). tgweb static `api.tl` has **`user#B1B8CC83`** at `:89` (browser sees a different user ctor). `AllTLObjects.ts:15` says `LAYER = 228` (note: api.tl header says 229 — reconcile only if it matters to the splice test).
- HEAD commit `cb626a17 "relay(ws): vault /apiws terminal — answerer, command wiring, tgweb server-key patch"`; uncommitted worktree diffs vs its parent: `MtprotoServerSession.php` +53, `VaultMtprotoAnswerer.php` +188, `VaultMtprotoAnswererTest.php` +21.
- **Gate outputs to capture:** `vendor/bin/phpunit tests/Core/MTProto/Transport/VaultMtprotoAnswererTest.php` (count), full `composer verify`, `php bin/standalone-smoke.php` (exit 0). Skip `TELEFRAME_PG=1`. Report needs: changed files:line, tabled vs dispatched, exact vector-gap fix, error-code preservation, phpunit count, verbatim gate outputs, ctor-id hand-packs.
- **Unrelated dirty files also in the tree** (docs/verbatim*, bin/build-tgweb.sh, Deleted Laravel migrations, DaemonCommand.php, TelegramWebController.php, phpunit.xml.dist, etc.) — pre-existing, must not be touched or committed.
- Read relevant spec before touching wire/schema/handler substrate: `docs/superpowers/specs/` (teleproto-core-design 2026-08-27, hardening-method-layer 2026-08-28, mtproto-wire-path 2026-08-28) and `docs/superpowers/plans/` (zero-regex-hardening 2026-08-28, master-roadmap 2026-09-07).

## Work State
### Completed
- Read `/tmp/relay-shim-brief.md` in full (wiring map: `RelayCommand.php:70-72` socket→WebSocketRelayServer, :124-148 vault-terminals-only gating, :138-142 answerer construction; dispatch closure `RelayVaultTerminalFactory.php:62-103`; §5 per-method local-answer table; encoding caveats; zero-regex rule).
- Read current `VaultMtprotoAnswerer.php`, `MtprotoServerSession.php`, `VaultMtprotoAnswererTest.php`, `TLSerializer.php` (read truncated at `unpackString`).
- **Discovered working tree ALREADY contains the partial fix (uncommitted):** `git diff HEAD` shows `MtprotoServerSession.php` adds `use TLRegistry` + `encodeResultObject` handling for `'_' => 'Vector'` via `TLSerializer::packVector` and a `'_' => 'preencoded'` escape hatch (browser ctor ids the local registry can't express by name; bare `Vector` 0x1cb5c415 is NOT registered by name).
- Test diff already adds **Assertion D** (users.getUsers root `Vector<User>`, auth.exportLoginToken loginToken, auth.importLoginToken loginTokenSuccess, auth.importAuthorization, account.registerDevice boolTrue, account.getAccountTtl local; **updates.getState stays dispatched**) and reuses the SAME encrypted session for a second request after a `genFile` generation bump (Assertion C).
- **Confirmed layer/ctor landscape:** registry = LAYER 227 (`TLRegistry.php:187-191` loads `api_full.tl` + `mtproto_full.tl`); `src/Schema/schema/sources/api.tl` = LAYER 229 (`user#b1b8cc83` :89, `userStatusOnline#edb93949` :95); `teleframe-app/schema/sources/TL_telegram_v227.tl` mirrors 227 (`user#31774388` :89); tgweb static `api.tl` = `user#B1B8CC83` :89. So the fake self user must be spliced/hand-packed under the **browser's `user#b1b8cc83`** while the forked answerer keeps its layer-227 registry — proven by decoding with an overlaid browser user line (this is the `preencoded`/`_id` splice seam).
- Confirmed registered ctor ids: `auth.auth.loginToken#629f1980` (`TLRegistry.php:114`), `auth.loginTokenSuccess#390d5c5e` (:116), `auth.authorization#2ea2c0d4` (:95), `user#31774388` (:121; mirror `UserScopeSchema.php:611`); `accountDaysTTL#b8d0afdf` + `auth.exportedAuthorization#b434e2b8` present in the v227 tl source (registry registration of these two NOT yet confirmed).

### Active
- **Gap analysis between the uncommitted implementation and the spec is IN PROGRESS** — NOT yet verified against the current file body: (a) does `answerMethod` wrap dispatched `array_is_list($result)` results as `Vector` (vs. still throwing at :216); (b) does the non-tabled `auth.*` fallback return `rpc_error` 400 `TELEFRAME_METHOD_NOT_IMPLEMENTED` or still `boolTrue`; (c) does the catch block at :201-214 preserve RPC code/message or still emit opaque `500 TELEFRAME_RELAY_FAILED`; (d) exact current content of the local-answer `match` table and fake-self-user hand-pack (`_id` splice vs `preencoded`).
- `TLSerializer::packVector` at :122-130 (and the `packLong`/`packString` helpers) NOT yet read/confirmed.
- Registry registration of `accountDaysTTL#b8d0afdf` and `userStatusOnline#edb93949`/`auth.exportedAuthorization#b434e2b8` NOT yet confirmed (hand-pack risk).
- Loopback test harness (from existing file): forked child runs one `WebSocketRelayServer::serveOnce` with answerer seam as real `VaultMtprotoAnswerer`; parent plays the browser (RFC6455 handshake → obfuscated2 → full client DH req_pq_multi→dh_gen_ok → encrypted session); `genFile` bump re-seats vault account B; deadline-guarded reads; Assertions A-D partially written, final test bodies for the 6 required assertions not yet confirmed complete.

### Blocked
- (none confirmed)

## Next Move
1. Re-read the full current `VaultMtprotoAnswerer.php` (`answerMethod` match table, dispatch path, list-wrap after dispatch, catch block :201-214) and diff it against the spec to itemize the concrete remaining gaps.
2. Confirm `TLSerializer::packVector` at TLSerializer.php:122-130 (plus `packLong`/`packString`); if absent, hand-pack `0x1cb5c415` + count + `TLEncoder::encodeObject(item['_'], item)`.
3. Resolve `accountDaysTTL#b8d0afdf`, `userStatusOnline#edb93949`, `auth.exportedAuthorization#b434e2b8` registration in TLRegistry; hand-pack any missing id.
4. Verify the fake-self-user path uses the **browser `user#b1b8cc83`** (layer-229) with `self:flags.10` (per v227 `:89` layout) via the `_id`/`preencoded` splice in `encodeResultObject`, and that the test decodes it with an overlaid browser user line.
5. Ensure all 6 required tests are present in `VaultMtprotoAnswererTest.php` (users.getUsers decode-back round-trip incl. fake self user; updates.getState dispatched untouched; auth.exportLoginToken `token:bytes`; auth.importLoginToken → loginTokenSuccess fake user; account.registerDevice → boolTrue; account.getAccountTtl → accountDaysTTL), then run `vendor/bin/phpunit tests/Core/MTProto/Transport/VaultMtprotoAnswererTest.php`.
6. Run full `composer verify`, then `php bin/standalone-smoke.php` (exit 0); skip `TELEFRAME_PG=1`.
7. Report: changed files:line, tabled vs dispatched answers, exact vector-gap fix, error-code preservation, phpunit count, verbatim gate outputs, and ctor-id hand-packs.

## Relevant Files
- `/tmp/relay-shim-brief.md` — the reference brief (wiring map, §5 local-answer table, encoding caveats, zero-regex rule); fully read.
- `src/Core/MTProto/Transport/VaultMtprotoAnswerer.php` — single per-method interception point; `answerMethod` :195-216 (boolTrue auth answers, missing-`_` RuntimeException at :216, catch block :201-214) — **already modified in tree (partial)**; full current body still needed to close gaps.
- `src/Core/MTProto/Connection/MtprotoServerSession.php` — `encodeResultObject` (brief cites :323-331); diff already adds `'_' => 'Vector'` via `TLSerializer::packVector` and `'_' => 'preencoded'` escape at :319+ — already modified (partial).
- `src/Core/MTProto/TL/TLSerializer.php` — `VECTOR_CONSTRUCTOR_ID = 0x1cb5c415` (:16), `packString`/`unpackString`; `packVector` :122-130 unconfirmed.
- `tests/Core/MTProto/Transport/VaultMtprotoAnswererTest.php` — loopback test (forked child WS relay + parent browser DH + genFile account bump); Assertion D partially added — **modified**, needs final 6 test bodies.
- `src/Core/MTProto/TL/TLRegistry.php` — layer-227 registry (loads `api_full.tl`+`mtproto_full.tl` :187-191); `auth.loginToken#629f1980` :114, `auth.loginTokenSuccess#390d5c5e` :116, `auth.authorization#2ea2c0d4` :95, `user#31774388` :121; `accountDaysTTL#b8d0afdf` absent.
- `src/Core/MTProto/TL/Schema/UserScopeSchema.php` — layer-227 fallback schema (auth ctors :26-35, `user#31774388` :611).
- `src/Schema/schema/sources/api.tl` — LAYER 229 (browser) schema: `user#b1b8cc83` :89, `userStatusOnline#edb93949` :95, `auth.authorization#2ea2c0d4` :238, `auth.exportedAuthorization#b434e2b8` :241, `accountDaysTTL#b8d0afdf` :644.
- `src/Schema/schema/sources/api_full.tl` — LAYER 227 (registry source; `user#31774388`).
- `/home/me/Documents/projects/teleframe-app/schema/sources/TL_telegram_v227.tl` — harness layer-227 canonical: `user#31774388` self:flags.10 :89, `accountDaysTTL#b8d0afdf` :630, `auth.exportedAuthorization#b434e2b8` :235, `auth.loginToken#629f1980`/`loginTokenMigrateTo#68e9916`/`loginTokenSuccess#390d5c5e` :1335-1337.
- `tgweb/src/lib/gramjs/tl/static/api.tl` — vendored GramJS static schema: `user#B1B8CC83` :89 (browser-facing ctor for the fake user splice); `tgweb/src/lib/gramjs/tl/AllTLObjects.ts:15` `LAYER = 228`.
- `tgweb-patches/` — 0001-getdc-host-override.patch, 0002-relay-server-key.patch, 0003-relay-config-channel.patch.
- `docs/superpowers/specs/` + `docs/superpowers/plans/` — read `teleproto-core-design`, `mtproto-wire-path`, `zero-regex-hardening`, `master-roadmap`, phase plans before touching wire/schema layering.
