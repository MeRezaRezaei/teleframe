# Subagent report `ses_f38a38013ffe6Ivr9uBzAotZKs`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3c95c0ddffe1crgBtwHsSmH1e`
- title: Audit xhttp_knowledge_base.md drift (@general subagent)
- started: 2026-09-22T04:25:23Z
- messages: 19
- tokens in/out/reasoning: 24328/17029/0

---

Audit complete. Report written to `/tmp/goal6-audit-kb.md`.

**Summary** (doc `docs/xhttp_knowledge_base.md`, 23 claims checked):
- **FOUND:** 12 | **STALE:** 3 | **under-specified:** 3 | **unverifiable (Xray-core runtime):** 4 | **advisory:** 1 | **absolutely ABSENT:** 0

Top 5 stale/under-specified claims:
1. `downloadSettings.security` supports `none` → STALE; model restricts to `Literal["tls","reality"]` — app/models/proxy.py:158.
2. `xPaddingBytes`/`scMaxEachPostBytes` "fit within server range / server caps" → STALE; code requires exact string equality, no clamping — app/subscription/xhttp.py:19-21.
3. Mismatch rejected "with HTTP 400/413" → STALE; validator `validate_extra_against_inbound` is dead code (tested only, no router caller) — app/subscription/xhttp.py:11.
4. Auto cert-pinning "computed from inbound chain" → omits `allow_certificate: true` gate (default false) and only-inbound-certs precedence — app/subscription/share.py:394-397, app/models/proxy.py:212.
5. Edge-TLS pinning via `certificate_pem` → missing requirement of `allow_certificate=true`**and** host effective security `tls` — share.py:394-397.

Doc has no false identifiers: no `default`/`cdn`/`reality`/`pinned_tls` profiles, no `security_profile`/`xhttp_path`/`xhttp_extra`/`include_certificate_chain`, no alembic/npm-dashboard claims. No `alembic/` dir exists (only `alembic.ini`).

**Confidence: HIGH** for all Marzban-side claims. Unverifiable here: Xray-core `/p/...` paths, SSE/gRPC-masquerade, xmux zero-defaults trap, header-padding mechanism. `app/xray/v2ray.py` doesn't exist — config gen is `app/xray/config.py`.
