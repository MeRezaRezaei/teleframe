# Subagent report `ses_f36643560ffeP8UO8i1AslbBUh`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f36688cdaffelWda67OCPXjB70`
- title: Area C security audit (@general subagent)
- started: 2026-09-22T14:53:45Z
- messages: 64
- tokens in/out/reasoning: 354005/42343/1105

---

Audit complete. Report written to `docs/project_brain/reviews/raw-2026-09-22-sr-test/C-security.md`.

## Summary (~200 tokens)

**P0:0 · P1:4 · P2:8 · P3:7 (head f1a30d95, worktree sr-test-2026-09-22)**

**P1:** `GET /increment/coins/hamster` — anonymous, +10 coins to all users, legacy disabled → **re-enabled regression** (web.php:155). Unauthenticated KYC oracle `/10uo97Rw…/authuser/{cpu}/{…}` dynamic-dispatch into ehraz client (web.php:276). MadeLine token `Ge518QtGT4…` still committed config default feeding anonymous + CSRF-exempt `/{token}/MadeLine/*` (madeline.php:11). TrustProxies `*` → ip()/throttle bypass + host-spoof pubgdomin (TrustProxies.php:20).

**P2:** setarchiveuc order mutation; `/admin/referrals*` auth-…only; CMS-login open redirect + no rate limit; bot/webhook no Telegram secret; `withoutVerifying()` on KYC/pay/SMS; migrate guard blocks only `admin_madeline`.

**G5:** admin-gate P0-3, Google key, Bot@2026!, DB creds → **VERIFIED FIXED**. MadeLine token, XFF → **STILL OPEN**.

Red-line guard present (migrate/db:wipe + pre-push deploy-refs), tests match, main push allowed.
