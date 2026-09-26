# Subagent report `ses_fba04acc2ffeg12aaPAMqyinLV`

- agent: `general`
- model: `{"id":"zai/glm-5.3","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_fbb5c792effe20mIAA0Be0SP8b`
- title: Final whole-branch review (@general subagent)
- started: 2026-08-28T01:28:13Z
- messages: 15
- tokens in/out/reasoning: 94245/26285/0

---

# Final Whole-Branch Review — MTProto Wire Path (7ee3302..ca864c2)

I read the plan, spec, and ledger in full; the 3,078-line diff in three passes; and independently recomputed every golden constructor ID, the transcript-pinned crypto recipes (new_nonce_hash1, tmp_aes_key/iv), and the bundled-key fingerprint against the official sample handshake.

### Strengths

- **The offline verification is real, not theater.** I independently reproduced, byte-for-byte: all 15 golden IDs (including the three corrected ones), `newNonceHash1` (aux-hash construction), `tmpAesKey`/`tmpAesIv`, the resPQ wire bytes, the plain-envelope request bytes, and the fingerprint `85fd64de851d9dd0` matching the published transcript key. The "verified against official transcript" claims all check out.
- **Golden-ID corrections were handled exactly as designed** — strings fixed, published IDs kept, provenance documented in `tests/Wire/TLRegistryTest.php:13-24`.
- **Plain-envelope fix (893cd06) is byte-exact** against the transcript's first request (`tests/Wire/PlainConnectionTest.php:26-46`) — the review loop caught a genuine plan omission.
- **Clean layering**, no upward deps: Transport → Connection → Crypto → TL. strict_types everywhere, house style respected, no DTO creep.
- **Test fidelity is high overall**: socketpair + pre-seeded encrypted responses exercise the real PacketCodec/FrameCodec path with no wire mocks; the bad_server_salt test asserts actual salts and strictly-increasing ≡1-mod-4 msg ids *on the wire*; transient-skip, transient-limit, corruption, EOF, and unknown-constructor paths all covered.
- **Security posture good where it counts**: `hash_equals` on msg_key and new_nonce_hash1; random (not zero) 192-byte RSA pad; g_a range check; self-verifying key selection against the server's fingerprint list (rotation-tolerant, no memorized fingerprint); openssl failures now loud in AesIge.
- **Backward compat preserved**: stub path byte-identical with the authKey guard moved inside the non-live branch; constructor additions optional; offline suite touches only 127.0.0.1.
- **PENDING-NETWORK honesty is exemplary**: CHANGELOG caveat, ledger repro commands, and a documented first-debug-axis (RSA PKCS1 vs PAD).

### Issues

#### Critical (Must Fix)

1. **`nearestDc` response constructor is unregistered — the only supported live RPC provably throws on success.**
   `src/MTProto/TL/TLRegistry.php:35-53` registers `help.getNearestDc` (the *request*) but not `nearestDc country:string this_dc:int nearest_dc:int = NearestDc` (id `0x8e1a1775`, which I recomputed). When a real server answers, `TLDecoder::decodeObject` recurses into `rpc_result.result:Object` and throws "unknown constructor id 0x8e1a1775" (`src/MTProto/TL/TLDecoder.php:29`). The doctor's acceptance path — handshake + getNearestDc — can never succeed, and `DoctorCommand.php:55`'s `this_dc`/`nearest_dc` print is dead code. This is masked by the fakes: `cannedRpcResult()` (`tests/Wire/EncryptedConnectionTest.php:271-279`) uses `['_'=>'help.getNearestDc']` — a registered request constructor — as the response payload, and the second-call test answers `help.getConfig` with a fake nearestDc (`:248,251`), which is wire-nonsense. **Fix:** add the `nearestDc` line + golden `0x8e1a1775`, and change at least the gzip/round-trip canned results to use the real `nearestDc` constructor so the success path is honestly simulated.

#### Important (Should Fix)

2. **`live_mode` config / `TELEPROTO_LIVE` env is dead** — `config/teleproto.php:21` defines it; nothing in `src/` reads it (verified by grep; `live` is reachable only via `->live()` or the constructor arg). The spec (`design.md:21`) explicitly promises env-driven opt-in. A user setting `TELEPROTO_LIVE=1` silently stays on the offline stub — exactly the "fake live claim" failure mode the plan guards against, inverted. Wire it (e.g., where services build `Client`, or a `?bool $live = null` sentinel defaulting to config) or remove the key and document `->live()` as the sole switch.
3. **Stale cached `EncryptedConnection` after a failed live call** (ledger deferral #20). `src/MTProto/Client.php:123` — if `$conn->call()` throws RuntimeException (EOF/timeout/unexpected response), `$this->conn` stays cached; the next call writes into a dead socket and surfaces a confusing "write failed at offset 0" instead of reconnecting. This is the public `Client::call()` path a downstream higher-layer package hits first. Cheap fix: evict (`close(); $this->conn = null;`) on RuntimeException in the live branch; `TelegramException` need not evict (connection remains usable).

#### Minor (Nice to Have)

4. Response `session_id`/`server_salt` and `rpc_result.req_msg_id` correlation unvalidated (ledger #18) — hygiene today given single-in-flight; must land with the multi-in-flight/seq work in the higher-layer package.
5. `server_DH_params_fail`, `dh_gen_retry`, `dh_gen_fail` unregistered — handshake rejections surface as "unknown constructor id 0x…" instead of the intended "DH params rejected (…)"/"DH generation failed (…)" messages. Error-message quality only; add 3 schema lines.
6. `PacketCodec::decryptPacket:134-136` doesn't sanity-check `dataLen` against buffer length (silent payload truncation → downstream underflow with misleading offset), and `TLSerializer::unpackString:59` can raise a ValueError from `ord('')` on truncated ≥254-length strings rather than its clean underflow exception (ledger #26).
7. Doctor cosmetics (ledger #22): asks for api_id/hash though the handshake doesn't need them; `--dc=7` silently falls back to DC2; FAIL line lacks exception class.
8. `EncryptedConnection::connect()` is unused by `src/` (Client bypasses it to inject apiId) and silently defaults `apiId=0` → guaranteed `API_ID_INVALID` for downstream callers who use it directly; `lastSessionData()` returns the session without the learned salt (salt is per-connection by design, so it's near-useless as-is). Consider an `apiId` param or a docblock warning.
9. `phpstan/laravel-helpers.php` stubs TypeError if executed outside phpstan (guarded by `function_exists`; dev-only — ledger #26). Pre-existing cosmetic: `PacketCodec:73` comment says padding "12 to 1024" but implements 12–27.

### Deferred-Minor Triage

**Promote to pre-merge:** #20 (stale cached conn → Issue 3 — it's the public API path, not internals) and, strictly a new finding rather than a deferral, the `nearestDc` gap (Issue 1).

**Fix opportunistically with Issue 1's commit:** #18's transient-id duplication and the handshake-rejection constructors (#5 above).

**Legitimately deferrable to the higher-layer package:** multi-in-flight seq_no tracking + response session/salt/req_msg_id validation (#18/#4 — same work item); TLSerializer truncated-read loudness (#26); int128 silent pad and registry test-poisoning (#8, accepted pattern); `read()` EOF/timeout conflation, echo-test short-read shape, receiveMessage guard test (#4); doctor UX (#22); final-ctor semver note (#26); laravel-helpers stubs (#26); proxy tunneling (plan-documented @todo).

**Defer offline but add before declaring live mode working:** dh_prime pinning to the known 2048-bit safe prime (#16) — exploitation requires breaking RSA first, but it's a two-line constant compare; `fingerprintOf` 63-bit int (#16) is fine as-is because `generate()` compares raw bytes; msg-id µs collision (#16) is negligible across RTT-separated handshake messages.

**Ruling spot-checks:** golden-ID corrections — independently verified correct (incl. `dh_gen_ok` rename hashing to the same `0x3bcbf734`); transcript-verified recipes — verified; plain-envelope fix — verified byte-exact; PENDING-NETWORK honesty — verified in CHANGELOG/ledger with no fake live claims. All four load-bearing rulings hold.

### Recommendations

1. Fix Issues 1–3 in one small commit (schema line + golden + honest nearestDc canned response + conn eviction + live_mode wiring-or-removal), then rerun the suite + phpstan.
2. Keep the ledger's PENDING-NETWORK entry open and add "unknown constructor id on success responses" to its first-debug-axis list until the nearestDc fix is live-verified.
3. When the higher-layer package lands, treat seq_no/session/salt validation as the gating hardening item, and add `config`/`nearestDc`-style response constructors as the registry-growth pattern.

### Assessment

**Ready to merge?** With fixes.

**Reasoning:** The architecture, crypto recipes, and offline verification are genuinely strong and every load-bearing ruling held up under independent recomputation — but the branch's single acceptance query provably cannot decode its own success response (unregistered `nearestDc`), the spec-promised `TELEPROTO_LIVE` switch is dead config, and the public live path caches dead connections. All three are small, well-localized fixes; none undermine the branch's design.
