# Subagent report `ses_f37d094e9ffe9xlC6yoHii8ZKQ`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3cab5949ffekI0UNi8hsGVg15`
- title: Externalize relay bootstrap script (@general subagent)
- started: 2026-09-22T08:15:45Z
- messages: 18
- tokens in/out/reasoning: 40050/6385/343

---

All verified. Summary:

**Files changed:** `bin/build-tgweb.sh`, `tgweb/dist/index.html`, `tgweb/dist/relay-bootstrap.js` (new), `tgweb-patches/README.md` (touched — it described the inline bake).

**New line-60 form:** `  <script src="./relay-bootstrap.js"></script><script type="module" crossorigin src="./assets/index-CnXps2Pu.js"></script>`

**Live curl:** `/tg/relay-bootstrap.js` → 200 with both `globalThis.TELEGRAM_WEB_*` lines (values copied verbatim from old line 60; key N not pasted); `/tg/` has no inline `TELEGRAM_WEB_LIVE_ENDPOINT='` (0 matches) and exactly 1 `<script src="./relay-bootstrap.js">` ref.

**Build script:** bake step now writes `dist/relay-bootstrap.js` (only when relay env set) and injects `<script src="./relay-bootstrap.js">` before the module tag, guarded by `grep -q 'relay-bootstrap.js'` so re-runs are no-ops (tested: single injection, rerun injects nothing). `bash -n` and `node --check` pass.

**No files under** `tgweb/src/`, `dist/assets/`, or `docs/verbatim*` touched; nothing committed.
