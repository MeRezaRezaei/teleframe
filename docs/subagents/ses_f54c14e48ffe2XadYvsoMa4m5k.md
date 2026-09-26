# Subagent report `ses_f54c14e48ffe2XadYvsoMa4m5k`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f5a29e8d6ffeLa8OIW9g6aqvRG`
- title: Real-browser capture: HOTK broken flow (RO) (@general subagent)
- started: 2026-09-16T17:23:27Z
- messages: 111
- tokens in/out/reasoning: 244238/43486/2621

---

Evidence complete. Ledger: `/tmp/hotk_browser_evidence.md` (134 lines) + 10 screenshots in `/tmp/hotk_shot_*.png` (all verified non-zero).

## Terse summary of what actually breaks

**Core loop verdict: REAL APP BROKEN end-to-end; suite green because tests bypass every break.**

1. **SEV-1 BLOCKER** — Clean DB has **0 courses/0 exams/0 questions**. Clicking LEARNING/ASSESSMENT → `Exam::first()` null → silent bounce to /dashboard with flash error the UI never renders. Mode buttons are dead with zero feedback. (Dashboard.vue has no error-prop handling.)

2. **SEV-2 HIGH** — **d3/katex/mermaid/three all fail `Failed to resolve module specifier`** in the real browser — confirmed live via `evaluate` *and* by the app's own `asset_load_failure` telemetry rows (`lab/lab:276`).

3. **SEV-3 HIGH** — Completed a session at 100% (server Inertia props: `score:100`, rank S Sovereign) yet `/debrief/7` renders **"Retention: 0%" forever**. `window.Anime` exists but its update callback never drives `scoreCounter` past 0 (Report.vue:34-43). Pure frontend break.

4. **SEV-4 MEDIUM** — TelemetryController:23 hardcodes fallback `user_id=4`; guest page loads 500 with FK violations 3-5×/page → **2.3MB error log in 20 min**.

5. **SEV-5 MEDIUM** — LOG IN / REGISTER button clicks intermittently fire **no POST at all**; native `requestSubmit()` works. Something in `app.js` boot swallows the click.

6. **SEV-6/7 LOW** — Session dropped mid-flow despite live DB session row; lab answer interaction returns HTTP 200 body `[]` (answer stored, no feedback, question never advances).

7. **SEV-8 INFO** — Only 2 of 6 valid modes have UI buttons (gym/arena/oracle/imprinter unreachable); RTL bilingual content renders correctly.

**Why the green suite can't see it:** RefreshDatabase+seeder seams create exam data (kills #1), per-test session isolation skips telemetry/#4's FK cascade, and HTTP-client tests never execute the browser's ESM loader (#2), Anime animation (#3), or native click handling (#5).
