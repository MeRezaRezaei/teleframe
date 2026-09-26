# Subagent report `ses_f30672c6affe7GD1uvR6W6vQPo`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3d1e5e69ffekgIe38cV8yijB3`
- title: Build gmail capability package (@general subagent)
- started: 2026-09-23T18:48:14Z
- messages: 81
- tokens in/out/reasoning: 137992/41159/0

---

GOAL 19 done. Compact return:

**Capability list** (known-stable Gmail surfaces, all `DOM-UNVERIFIED`): `gmail_read_inbox`, `gmail_list_threads` (#label/#search hash routes), `gmail_open_thread`, `gmail_search` (type+Enter in site's own box), `gmail_send` (compose — login-gated by design). Manifest↔dispatch IN-SYNC (5/5).

**Files created**: `capabilities/gmail/{manifest,profile,metadata,session.lock,CAPABILITIES.md,recipes/gmail_*.json (5)}`, `src/capabilities/gmail.ts` (591 lines, real Playwright UI paths + honest auth-wall referee), `/capability/gmail` wired in `src/prompt/http.ts`, gmail added to `test/capability-dispatch.test.ts`, rows in `capabilities/README.md` + `README.md`, GOAL 19 `[x]` + EVIDENCE in `docs/verbatim-goals.md`.

**Observable vs not**: NOTHING observable — measured: bare `mail.google.com` → 301 `/mail/`; `/mail/u/0/`, `/h/`, `/_/scs/` (bundles), `u/1`, `?zx=` → all 302 `accounts.google.com/ServiceLogin` (`content-length:0`, server GSE/ESF, `application/binary`, no JS). 100% auth-walled; no selector statically observable (recorded verbatim in CAPABILITIES.md).

**Live round-trip**: NO seam (no `:9222` attached Chrome, no `data/sessions/mail.google.com*` vault, no cookie file) → **measured blocker, not a fake ok:true**. Ran `gmail_read_inbox` through a real browser anyway: page 302'd → `ok:false`, `method:auth-wall-detect`, `loginGated:true`, `latencyMs:887`, error = the two-step unblock: (1) sign into mail.google.com in the user's real Chrome, (2) `UI2API_ATTACH_PORT=9222` attach (or `ui2api profile add-all --known` / `profile capture`) — Google app-bound-cookie class documented.

**Gates**: `tsc --noEmit` 0, `npm run build` 0, `npm run test:unit` **595/595** (was 581; +14 gmail). One flake seen mid-run was a pre-existing profile-scan/add-all parallel race (re-ran green, files untouched).

**Commits**: `ac0538c` (deliverable) + `2e8ab78` (docs hash finalize).
