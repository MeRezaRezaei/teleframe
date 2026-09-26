# Subagent report `ses_f38a36b10ffeiQFHB3qzLddhFL`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3c95c0ddffe1crgBtwHsSmH1e`
- title: Audit host_profiles doc drift (@general subagent)
- started: 2026-09-22T04:25:28Z
- messages: 24
- tokens in/out/reasoning: 41192/17063/0

---

Audit complete — output written to `/tmp/goal6-audit-profiles.md`. I made no repo changes (read-only; only wrote the audit file to /tmp). The LSP diagnostics above are pre-existing in `HostsDialog.tsx`, untouched.

**Summary**

Checked **24 claims** across `docs/host_profiles_and_xhttp_algorithm.md` and ROADMAP Phases 3/4 vs code + live DB. **Stale/absent: ~10; fully found: ~9; partial: 5.**

Top 5 stale claims:
1. "Host Deployment Profiles" concept — ABSENT; reality is `security` enum `{inbound_default,none,tls,reality}` (proxy.py:98-102; HostsDialog.tsx:1058-1061). No `pinned_tls` profile; pinning = `allow_certificate`+`certificate_pem` gated on tls.
2. ROADMAP P3 phantom fields `security_profile/xhttp_path/xhttp_extra/include_certificate_chain` — ABSENT (models.py:238-271, DB, grep). Real: `security, xhttp_mode, xhttp_settings, allow_certificate, certificate_pem`; migrations exist at `app/db/migrations/versions/` (no root `alembic/`).
3. ROADMAP P3 "deployment security profiles (`default`,`cdn`,`reality`,`pinned_tls`)" — ABSENT.
4. ROADMAP P4 "pcs … SHA256 **base64**" — STALE; uppercase hex (v2ray.py:42), all chain blocks not leaf.
5. ROADMAP P4 "automatic cert extraction … for matching SNI/domain" — no SNI matching; pin = `certificate_pem` else inbound `certificates[0]` (share.py:395-397).

Real mechanism: share.py:371 (`effective_security`), share.py:242-293 (compose_xhttp_host), xhttp.py:45-70 (merge engine — not "auto-inheritance"), v2ray.py:296-299/423-426/548-551 (pcs).
