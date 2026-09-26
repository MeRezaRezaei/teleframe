# Subagent report `ses_fba25685bfferaTjbprnLRjuWo`

- agent: `general`
- model: `{"id":"zai/glm-5.3","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_fbb5c792effe20mIAA0Be0SP8b`
- title: Review Task 9 (spec+quality) (@general subagent)
- started: 2026-08-28T00:52:28Z
- messages: 6
- tokens in/out/reasoning: 24111/8497/0

---

**Verdict: Approved** — spec-complete, all sanctioned deviations honored, offline safety intact.

### Spec Compliance

**src/MTProto/Client.php** (only sanctioned modified file; strict_types preserved)
- Stub byte-identity: removed guard+array re-added verbatim inside `if (!$this->live)` — same exception message (Client.php:111), same key order and `'dc_id' => $this->session->dcId` (Client.php:115-120, not the brief's looser `?->dcId` variant). Sanctioned guard-keeping confirmed.
- Live path really attempts network: live `call()` (Client.php:123) → `ensureConnection()` → `ensureAuthKey()` → `PlainConnection::connect` (Client.php:170) → real `stream_socket_client` (StreamSocket.php:44). Stub return is unreachable when `live=true`.
- Lazy handshake idempotent: `ensureConnection()` short-circuits on cached `$this->conn` (Client.php:132-134); `ensureAuthKey` skips when 256 bytes (Client.php:166). Connects once. ⚠️ reuse untestable offline — correct by construction.
- Failure atomicity: `$this->conn` assigned only after `connectEncrypted` returns (Client.php:137); `$this->session` assigned only after `generate()` returns (Client.php:172). Plain socket closed in `finally` even on handshake throw (Client.php:173-175). ✓
- apiId threaded: `new EncryptedConnection($session, $socket, $this->apiId)` (Client.php:190) — sanctioned deviation; `EncryptedConnection::connect()` (EncryptedConnection.php:53-58) indeed cannot carry apiId and would default it to 0.
- `callToHost` = fresh handshake + one `help.getNearestDc` probe, closed in `finally`, never caches conn (Client.php:146-154). `resolveHost()` matches DC_IPS fallback logic exactly (Client.php:194-198). `close()`/`__destruct` present and safe (`?->`, `@fclose` downstream). Constructor `bool $live = false` backward-compatible.
- Extra beyond brief (both justified in report, behavior-neutral): `setSession()` calls `close()`; `connectEncrypted` re-wraps with `host:port` context.

**tests/Wire/ClientLiveModeTest.php** (only sanctioned new file; strict_types)
- All three required behaviors pinned: stub-unchanged (verbatim), live-fails-fast (verbatim + stronger `expectExceptionMessage('127.0.0.1:1')`), no-half-state (double attempt + reflection on `conn` + `authKey === ''`).
- Only network: 127.0.0.1:1 refused — permitted. Verified the refused-port exception path: `ensureAuthKey` runs before `connectEncrypted` (argument evaluation, Client.php:148), `PlainConnection::connect` throws `"Failed to connect to Telegram DC tcp://127.0.0.1:1: ..."` — message assertion genuinely holds.

**Missing:** none. **Extra:** two justified additions above. **⚠️ Unverifiable:** 87/87 suite claim and TDD red state (not re-run per instructions).

### Strengths
- Byte-identity done right: kept the strict `'dc_id' => $this->session->dcId` (rejecting the brief's `?->` relaxation) and the original guard — the conservative reading that survives any existing caller including the null-session exception case.
- Failure atomicity is exactly the sanctioned shape and pinned by a test that checks both cache slots (conn AND authKey), with the double-attempt proving fresh retry.
- Third-test design choice (reflection over socketpair fake-DC) is sound: smaller, and offline-honest.
- `setSession()` closing the cached conn is a genuinely good catch beyond the brief — prevents cross-session socket reuse.

### Issues

#### Critical (Must Fix)
None.

#### Important (Should Fix)
None.

#### Minor (Nice to Have)
1. **Stale cached conn after failed live `call()`** — if `EncryptedConnection::call()` throws (rpc_error, dead socket), `$this->conn` stays cached (Client.php:123,132) and every retry reuses the dead socket; no reset-on-failure for the cached path. Report acknowledges (reconnect policy deferred). Can't be tested offline; acceptable for this task's scope.
2. **writeInit failure leaves socket to GC** — in `connectEncrypted`, if `FrameCodec::writeInit` throws after `createConnection` succeeds, the stream isn't explicitly closed (Client.php:184-189), unlike the plain path's explicit `finally`. PHP releases the resource on refcount drop, so not a true leak; a `finally { if (isset($socket)) fclose-ish }` would mirror the handshake path's hygiene.
3. **Docblock overbroad** — `callToHost`'s "Never touches cached state" (Client.php:142): it never caches the *connection*, but `ensureAuthKey` does store a freshly generated keyed session on `$this->session` (desirable, matches brief). Reword to "never caches a connection".
4. **Proxy config not honored on live path** — `connectEncrypted` bypasses `openSocket()`/`proxyConfig` (Client.php:185). Plan-level gap (upstream `StreamSocket` `@todo`); correctly flagged in report, not this task's defect.

### Assessment
**Task quality:** Approved
**Reasoning:** All named risks verified against source — stub path byte-identical, live path genuinely attempts the wire, handshake idempotent, failures leave no half-state (test-pinned), apiId reaches initConnection via the sanctioned constructor deviation, and the plain socket is closed on handshake failure. Remaining issues are minor, acknowledged, and correctly deferred.
