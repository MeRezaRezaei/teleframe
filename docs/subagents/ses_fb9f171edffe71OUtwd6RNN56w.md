# Subagent report `ses_fb9f171edffe71OUtwd6RNN56w`

- agent: `general`
- model: `{"id":"zai/glm-5.3","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_fbb5c792effe20mIAA0Be0SP8b`
- title: Re-review final fix wave (@general subagent)
- started: 2026-08-28T01:49:14Z
- messages: 9
- tokens in/out/reasoning: 116964/16901/0

---

### Finding Verdicts

**F1 (Critical) — ADDRESSED, verified correct.** SCHEMA line `'nearestDc country:string this_dc:int nearest_dc:int = NearestDc'` independently crc32s to 0x8e1a1775 and matches the primary source (`nearestDc#8e1a1775` confirmed on core.telegram.org's current Layer schema — externally correct, not merely self-consistent). Golden entry added; `cannedRpcResult(string $constructor)` (which accepted wire-nonsense request names) is deleted, replaced by `nearestDcPayload()`/`cannedNearestDcResult()` across all canned tests. The acceptance RPC's success path now decodes.

**F2 (Important) — ADDRESSED, honest.** `?bool $live = null` tri-state with lazy `isLive()` (`??=` — explicit `false` correctly stays false), `->live()` preserved, `resolveLiveDefault()` guarded by `function_exists('config')`. Verified: `function_exists('config')` is actually `false` in this runtime (ran it), no fake `config()` anywhere in tests (grep clean) — the ReflectionMethod test exercises real logic, no container fakery. Only consumer of the old protected property is Client itself (grep: DoctorCommand uses `->live()` only), so protected→private is safe. Default-offline holds both outside Laravel and under Laravel with unset config (`(bool)null = false`).

**F3 (Important) — ADDRESSED, correct semantics.** `TelegramException extends RuntimeException` (src/Exceptions/TelegramException.php:9); catch order rethrows TelegramException before the evicting RuntimeException catch — RPC errors retain, transport/protocol errors evict (`close()` + null). Stub path returns before the try block, so untouched. Existing tests unaffected: `callToHost` never caches in `$conn`; the transient-limit test calls `EncryptedConnection` directly. Both new pinning tests assert the right invariants (conn NULL after EOF RuntimeException; conn still `EncryptedConnection` after rpc_error 420).

**F4 (fold-in) — MOSTLY addressed; `server_DH_params_fail` registration is wrong.**
- msgs_ack/new_session_created dedupe: **verified correct**. The implementer's crc reasoning holds — `Vector<long>` yields 0x3f4af75a, brace-less `Vector long` reproduces 0x62d6b459 (my computation agrees); this isn't just registry convention, the official auth_key page itself displays resPQ's field as `Vector long`, and the brace-less spelling reproduces both official ids (0x62d6b459 / 0x9ec20908). `TLEncoder::fieldsOf` normalizes `:Vector t` → `:Vector<t>` (TLEncoder.php:75-76), so codec behavior is unchanged; strict `in_array(..., true)` on unpacked ints is sound.
- dh_gen_retry (0x46dc1fb9) / dh_gen_fail (0xa69dae02): **verified correct** — exact field lists and ids per the official auth_key page.
- `server_DH_params_fail nonce:int128 server_nonce:int128 retry:int = Server_DH_Params` (0xc285e6a4): **no such constructor exists**. The current auth_key page defines no server_DH_params_fail at all; the real MTProto constructor (as carried by every major client) is `server_DH_params_fail#79cb045d nonce:int128 server_nonce:int128 new_nonce_hash:int128` — my crc run confirms that spelling reproduces 0x79cb045d. So a genuine fail frame still dies in TLDecoder.php:28-29 with "unknown constructor id 0x79cb045d", the exact failure mode this sub-item existed to fix. The golden `'server_DH_params_fail' => 0xc285e6a4` pins the wrong value and its provenance comment cites a source that doesn't contain it — violating the test file's own "published ID is authoritative — fix the string, not this test" rule. Fix: change the line to the `new_nonce_hash:int128` spelling and pin 0x79cb045d.

### New Breakage in the Fix Diff

- **(a)** No. Eviction sits only in `Client::call()`'s live branch; stub path and `callToHost` unaffected; no existing test asserted post-RuntimeException connection retention through `Client::call()`.
- **(b)** Yes, genuinely container-free and honest (verified live: no `config()` function, no test shim).
- **(c)** No collisions: I computed crc32 for every line of the final 24-entry SCHEMA — all distinct. The guard test does genuinely assert (`nameOf(id($name)) === $name`) for the 6 new + 5 old names; note its coverage is partial (11/24 names — e.g. dh_gen_ok/initConnection aren't in it), but since all ids are verifiably unique, no actual gap.
- **(d)** No weakening. The gzip test is now a stricter full round-trip (encode nearestDc → gzencode(9) → inflate → decode → `assertSame` exact payload, vs. the old 4-byte request-name stub); the byte-pinned TEST_GZIP/420 unwrap assertions are untouched; all wire-format assertions (wrapper id 0xda9b0d0d, seq_no, msg_id ≡ 1 mod 4, salt retry ordering, bare second constructor, raw transient bytes) remain intact.

### Out-of-Scope Observations

- `help.getConfig` has no matching `config#cc1a241e` response constructor registered — same gap class as F1 if `getConfig` is ever called live (`testSecondCallUsesBareConstructorWithoutWrapper` exercises it only on the request side).
- Registered `p_q_inner_data` (0x83c95aec) is the pre-PFC spelling; current servers use `p_q_inner_data_dc` — pre-existing at base, not this fix's doing.
- F3 eviction also discards protocol-level RuntimeException connections (bad_server_salt exhaustion, unexpected response) — conservative and consistent with the finding's directive.

### Verdict
**Fix wave:** Findings remain open — F1/F2/F3 fully addressed; F4 partially: `server_DH_params_fail` registered with a fabricated `retry:int` signature (0xc285e6a4) instead of the real `new_nonce_hash:int128` form (0x79cb045d), leaving the handshake-rejection name-resolution goal unmet for that one constructor and pinning a false golden with an inaccurate provenance comment.
