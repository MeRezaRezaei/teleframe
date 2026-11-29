# Subagent report `ses_f360d4406ffe6FNuiB8y7Bq8hC`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3cab5949ffekI0UNi8hsGVg15`
- title: Add relay shim tests + gates (@general subagent)
- started: 2026-09-22T16:28:43Z
- messages: 39
- tokens in/out/reasoning: 237176/41898/19

---

Done. Report follows.

## What I changed
Only `tests/Core/MTProto/Transport/VaultMtprotoAnswererTest.php`. The two implementation files (`VaultMtprotoAnswerer.php`, `MtprotoServerSession.php`) were read to confirm behavior and left untouched; no other file was modified.

The test-method body already sat in the tree but was **non-functional**: it referenced five private helpers that did not exist and `TLRegistry`/`TLSerializer` classes with no imports (fatal `Class not found`), and `readProbeLine()` had no timeout param. I added the missing pieces.

## Test method + line numbers (final file)
- `test_local_auth_table_manufactures_already_authorized_answers` — **line 344**
- `firstQueryBody` **726** · `nextEnvelope` **750** · `readRpcResult` **796** · `decodeRpcWithUserCtorOverlay` **822** · `rpcRoundTrip` **844** · `readProbeLine(…, $timeout)` **972**
- Added imports `TLRegistry`/`TLSerializer` (lines 16–17) and a raw packLong proof at line 438.

## How each assertion was proven
1. **users.getUsers → Vector<User>** — raw-bytes + overlay decode. `readRpcResult` returns the raw decrypted payload; asserted `strpos` of bytes `83 cc b8 b1` present, `0x1CB5C415` (Vector) at −8, count `1` at −4, `pack('P', 1724372757)` at **+12**; then overlay decode gives a 1-element Vector whose `user` has `id === 1724372757` and `self === true`.
2. **updates.getState** — decoded with the stock registry (via `rpcRoundTrip`): result `'_' === 'updates.state'`, `pts === 777`; probe socket recorded exactly one dispatch line with `method === 'updates.getState'`.
3. **auth.exportLoginToken** — decoded `auth.loginToken`, `expires` is int, `token` is a non-empty binary string.
4. **auth.importLoginToken** — overlay decode: `auth.loginTokenSuccess` → `authorization` (`auth.authorization`) → nested `user.id === 1724372757`, `self === true`.
5. **account.registerDevice** — decoded result `['_' => 'boolTrue']`.
6. **account.getAccountTtl** — decoded `accountDaysTTL` with `days === 365`.
- **Never-tears-down**: the frame round-trips and `readRpcResult` asserts the rpc_result arrives and echoes the msg_id (a missing frame / answerer.closed fails the test, no hang). **Dispatch count exactly 1**: one probe line read, then a 0.25 s-deadline second read returns null (no local method leaked to the vault).

## Vector-splice decode technique (1 and 4)
`decodeRpcWithUserCtorOverlay` registers a **parent-process-only** overlay after the fork: `TLRegistry::register('user#b1b8cc83' . substr(TLRegistry::signature('user'), strlen('user#31774388')))` — the identical canonical user field list under the BROWSER ctor id — then decodes with the shared `TLDecoder` (which handles the bare root `Vector` natively). The forked answerer child keeps `user#31774388`, so the splice is proven genuinely on the wire, not masked. Zero regex throughout (`strpos`, `substr`, `strlen`, `unpack`, `pack` only; the decoder uses `TLSerializer::unpackInt/unpackLong/unpackVector`).

## Gate results
```
tests: 3, assertions: 189, OK
```
Verbatim target run:
```
...  3 / 3 (100%)
OK (3 tests, 189 assertions)
```

**composer verify** — phpupunit full-suite tail:
```
Tests: 1408, Assertions: 16008, Errors: 166, Failures: 5, Skipped: 10.
```
All failures are `FileNotFoundException`s / missing-file asserts for `src/Laravel/Migrations/*` — the deleted-migrations state already in the tree (you told me not to touch it). Proven pre-existing: stashing my test file and re-running `tests/Ingest tests/Schema` still yields 99 errors + 5 failures against the HEAD version of the test file. phpstan leg of verify:
```
[OK] No errors
```

**Smoke:** `SMOKE_EXIT=0`.

## Divergences from your description
- **id offset is +12, not +8**: the curated `user#31774388` line carries `flags2:#` between `flags:#` and `id:long`, so the id long follows the spliced ctor at +12 (flags at +4, flags2 at +8). The overlay decode consumes `flags2` correctly; only the raw-bytes offset needed correcting.
- **The harness needs a stateful reader + ack-skip**: the answerer writes a service `msgs_ack` after every `rpc_result`; the old one-shot `readEnvelope` silently dropped it, but the stateful buffers retain it, so `readRpcResult` now skips non-`rpc_result` envelopes. (The step where `rpc2['result']` came back undefined was this stale-ack read.)
- **The method body was not compile-ready** — missing helpers/imports had to be supplied (above).
- `composer verify` cannot be green while the migration deletions are in the tree; everything attributable to my scope is green.
