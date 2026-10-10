# Subagent report `ses_f383daa87ffe6DP9TrFd8q8Of6`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3cab5949ffekI0UNi8hsGVg15`
- title: tgweb patch mechanism docs fix (@general subagent)
- started: 2026-09-22T06:16:36Z
- messages: 14
- tokens in/out/reasoning: 19440/19485/0

---

Done. Documentation-only changes:

**`tgweb-patches/README.md`** — corrected all false "inlined/baked into the worker bundle" claims:
- Flag-resolution sections (0001 & 0002 item 2): build-time bake is ONLY `dist/index.html` bootstrap `<script>` (`globalThis.TELEGRAM_WEB_LIVE_ENDPOINT` / `TELEGRAM_WEB_RELAY_SERVER_KEY`); `import.meta.env` (incorrectly previously called `TG_*`, now `VITE_TELEGRAM_WEB_LIVE_ENDPOINT` / `VITE_TELEGRAM_WEB_RELAY_SERVER_KEY_{FP,N,E}`) never reaches the worker.
- Replaced the fake `0003-relay-json-transport.patch` table row with a real `0003-relay-config-channel.patch` entry (main-thread `collectRelayConfig()` → `args[2]` of `initApi`; `worker.ts` seeds its own `globalThis`; `RelayAwareServerKeys` lazy register on first `get()` at auth time).
- Added a full `### 0003 — relay config channel (4 source files)` section; noted `worker-DkRy9E7g.js` ships only the runtime key gate.
- Corrected "How to build" steps 2/3 + runtime-override paragraph; retitled JSON section as "shelved — distinct from patch 0003"; added the apply-order note (0001→0002→0003 on clean HEAD `9cb10b2`, `git apply --check` ordered by build script).

**`bin/build-tgweb.sh`** — docblock (lines 20-24) only: "baked into the bundle" → "injected into dist/index.html (bootstrap `<script>`)". No script logic touched.

Verification: no PHP/JS changed. Parent repo status shows only `tgweb-patches/README.md` + comment lines (the `.patch` M markers and script logic block predate this session; `0003` patch file untouched). `tgweb/` shows only pre-applied patch state (src modifications are the already-applied 0001-0003 patches) — I made no changes there.
