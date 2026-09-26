# Subagent report `ses_f31cc1d90ffekSHS7tPfk9pRPB`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f54d5e1b5ffehTleN7LhuQGW35`
- title: G32 CI audit + advisories (@general subagent)
- started: 2026-09-23T12:18:21Z
- messages: 15
- tokens in/out/reasoning: 135313/8626/14673

---

All done. Report below (deliverables dirty, `docs/verbatim-report.md` untouched, nothing committed).

**Advisories (active affected ranges `|` = OR; installed laravel/framework `8.x-dev`, constraint `^8.75` unchanged):**
1. **GHSA-crmm-hgp2-wgrp** (PKSA-m5cs-t1y6-qpcs, medium) Signed URL Path Confusion, affected `<12.61.1|>=13.0.0,<13.12.0` → **no 8.x fix** → verdict **not-exploitable-with-evidence**: zero signed/temporarySigned/hasValidSignature usage across `routes/ app/ config/`.
2. **GHSA-5vg9-5847-vvmq** (PKSA-3r5d-mb8f-1qw9, high) CRLF in default email rule, affected `<12.60.0|>=13.0.0,<=13.9.0` → **no 8.x fix** → **not-exploitable-with-evidence**: only email rule is ContactMessageRequest:24; its value lands in the dropped `comments` dead table (L12 teardown); `Mail::` usage in app/ = zero.
3. **GHSA-78fx-h6xr-vch4** (PKSA-8qx3-n5y5-vvnd, **CVE-2025-27515**, medium) File Validation Bypass, affected `<10.48.29|...` → **no 8.x fix** → **not-exploitable-with-evidence (residual noted)**: only mimes rule is UploadModelRequest:23, but its routes (web.php:197-198) are commented out/unreachable.

**Strategy:** (a) fails — no patched 8.x exists (fix floors 10.48.29/12.60.0/12.61.1; 8.x EOL). (b) stopped at hard limit: clearing all 3 needs 8→12 (four majors). Chose (c).

**composer.json:** unchanged (`"laravel/framework": "^8.75"`, installed 8.x-dev — 8.x branch tip, EOL).

**ci.yml diff:** added 2 steps after PHP lint: (1) **Security audit (composer audit, allowlist-gated)** — runs `composer audit --format=json`, fails **closed** on any non-allowlisted advisory/abandoned pkg (verified negative control); no blanket `|| true`; (2) **Route list sanity** — `route:list --json` non-empty + `jq length > 0`.

**New files:** `.github/composer-audit-allowlist.json` (3 PKSA ids + 4 abandoned), `docs/project_brain/SECURITY_TRIAGE.md` (per-advisory verdicts + abandoned triage + gate rationale).

**Verification:** audit-as-CI exit **0** (raw audit exit 1 → allowlisted); route:list sanity exit 0, **200 routes**; smoke `CleanBootSmokeTest|EnvContractTest|ControllerStandardsTest` → **OK (5 tests, 43 assertions)**. No PHP touched (no `php -l` needed). `git status`: only ci.yml + 2 new files (+ verbatim-report from other lane).

**Deviations:** none — except no session-brain doc updates (subagent lane; left to orchestrator per AGENTS).
