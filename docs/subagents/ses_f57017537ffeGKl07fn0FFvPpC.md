# Subagent report `ses_f57017537ffeGKl07fn0FFvPpC`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f60c97365ffettDVCBT0gATUMH`
- title: Capture runbook documentation (@general subagent)
- started: 2026-09-16T06:54:09Z
- messages: 14
- tokens in/out/reasoning: 115277/14193/0

---

Created `capabilities/CAPTURE-RUNBOOK.md` (424 lines). No other files touched.

**Real CLI flags found** (from `src/cli.ts` source — there is no per-command `--help`; `analyse --help` → `Invalid URL`, `promptd --help` starts the daemon):
- Capture: `profile capture <url> [--data-dir DIR]` (headed login → cookies + localStorage + sessionStorage + IndexedDB snapshot), `profile ingest <host> [--profile DIR] [--data-dir DIR]` (offline from real Chrome profile DBs), and `analyse <url> --login [--root] [--out] [--llm] [--max-tasks N] [--cookies FILE]`.
- Env: `UI2API_CHROME=1`, `UI2API_CHROME_PATH`, `UI2API_USER_DATA_DIR`, `UI2API_ATTACH_PORT=9222`, `UI2API_HEADED=1`+DISPLAY, `UI2API_DATA_DIR`, `UI2API_PROMPTD_TOKEN`, `UI2API_PROMPTD_PORT`, pool min/max.

**Per-site capture summary**: gemini already locked (23 cookies, sha `2d2095c4…`); google-ai-search needs a `www.google.com` snapshot (`NID`/`SID`/`__Secure-3PSID`); kimi → localStorage `access_token`+`refresh_token`+`msh_user_id` (Bearer vs notilo.kimi.com); hunyuan → `hy_user`/`hy_token` cookies, **headed-only** (X-webdriver/Turing.js/QIMEI); deepseek → localStorage `userToken` + AWS WAF/PoW, SMS/OTP login; venice → `session` cookie→mint (unverified); claude → `sessionKey` cookie, CF+hCaptcha; poe/grok/perplexity → scaffolds, Cloudflare-walled. Order: kimi → hunyuan → google-ai-search → venice/deepseek/claude → poe/grok/perplexity.

**Unverified (flagged "to verify on first capture")**: venice cookie→bearer mint + SSE frames; deepseek model ids/PoW algorithm/password login; claude send-endpoint shape + exact cookie set; poe transport/CSRF `t`/cookie domain; grok real cookie set; perplexity chat wire + focus modes; google-ai-search `AF_initDataCallback` shape + rollout gating.

Verified on disk: `.gitignore` line 1 literally documents "Auth sessions / captured credentials — never commit" with `sites/*/.session/` and `data/` ignored — the snapshot-is-gitignored troubleshooting note is accurate.
