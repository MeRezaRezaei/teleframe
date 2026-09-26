# Subagent report `ses_f5a291434ffeknzoWI8oFv7yN6`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f60c97365ffettDVCBT0gATUMH`
- title: Stealth audit of runtime (@general subagent)
- started: 2026-09-15T16:12:00Z
- messages: 10
- tokens in/out/reasoning: 74684/21613/0

---

Report written to `/tmp/opencode/stealth-audit.md`.

**5-line summary:**
- **8 findings** — **2 high** (#3 input realism: `fill()` single-shot synthetic + fabricated `isTrusted:false` ClipboardEvent; #6 GPU/WebGL: SwiftShader + forced 1024×700 viewport), **4 medium** (#1 `--enable-automation` via Playwright fallback, #4 clockwork waits, #5 light-mode asset aborts, #7 frozen storage replay, #8 process/flag traces), **2 low** (#2 UA/hints, #1 residual).
- **Top 3 quick wins:** attach-by-default as the real-session posture (kills most findings at once), stop image/font aborting in real-profile/headed modes, replace `fill()` with trusted `keyboard.insertText`.
- **Perf conflict:** only human-grade keystroke timing (5–30 ms/char) genuinely costs speed — the report recommends bounded jitter instead; every other fix is free.
- **Verdict: yes** — headed + real-profile (attach especially) is inherently safer than headless: real GPU, real screen/plugins/extensions, real profile storage, zero spawn flags; even `--headless=new` keeps soft tells (outer==inner, no extensions, software GL, cmdline traces).
- Key structural finding: "user's real Chrome" spawn mode actually creates an **incognito** context + injected snapshot — only attach mode truly drives the user's browser.
