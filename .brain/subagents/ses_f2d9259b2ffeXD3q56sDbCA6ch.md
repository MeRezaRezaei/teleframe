# Subagent report `ses_f2d9259b2ffeXD3q56sDbCA6ch`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f36e27097ffedHDUI2jGZocX9t`
- title: Revert client seed patch 0005 (@general subagent)
- started: 2026-09-24T07:59:56Z
- messages: 30
- tokens in/out/reasoning: 51194/26972/0

---

All gates green. Files changed (one line): `tgweb-patches/0005-session-bootstrap.patch` **deleted**; `bin/build-tgweb.sh` + `tgweb-patches/README.md` **reverted byte-identical to `81837a6d`** (0005 deltas gone, no bootstrap/session globals).

Apply-check 0001..0004: `APPLY-CLEAN: 0001`, `0002`, `0003`, `0004` (all four, in order, on pristine `9cb10b2` scratch tree) — no 0005 apply exists (patch file absent, exit 128).

`bash -n` → `BASH-SYNTAX-OK`.

`git diff 81837a6d --stat bin/build-tgweb.sh tgweb-patches/README.md` → **empty** (0 lines — only 0005-removal deltas remain, nothing else).

Vendored tree `git -C tgweb status --porcelain` → **NOT clean** (145 entries; src-level 0005 residue present incl. `?? src/api/gramjs/worker/sessionBootstrap.ts`) — vendor working-tree residue only, gitignored/rebuilt-from-series, flagged in evidence as out of scope.

Dial sanity: `_connectSender` `hasAuthKey=false` → `doAuthentication` DH with no stored credential; server now answers `auth.exportLoginToken`→`loginTokenSuccess` authoritatively (`VaultMtprotoAnswerer.php:286,353`). Browser derives its own per-user DH session at our endpoint — no real Telegram credential in any client payload.

Evidence: `docs/evidence/2026-09-23-cycle8-session-seed.md`.
