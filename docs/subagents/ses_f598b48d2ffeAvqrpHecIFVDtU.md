# Subagent report `ses_f598b48d2ffeAvqrpHecIFVDtU`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f60c97365ffettDVCBT0gATUMH`
- title: Fix gemini composer detection (@general subagent)
- started: 2026-09-15T19:04:22Z
- messages: 12
- tokens in/out/reasoning: 51408/2230/0

---

Done. All verification passed.

**Root cause:** `firstVisible` in `src/prompt/driver.ts` returned `locator.isVisible()` instantly at `domcontentloaded`, before Gemini redirected `https://gemini.google.com/` → `/app` and hydrated the composer, so the composer "wasn't found" and `askOnce` threw the "no composer found" error.

**Diff** (old → new, only `firstVisible` in `src/prompt/driver.ts:156-168`):
- Old: `if (await loc.isVisible()) return sel;` — instant, no wait.
- New: `await loc.waitFor({ state: "visible", timeout: 15000 }); return sel;` — bounded wait per candidate in the same try/catch, keeping multi-candidate iteration order. Only this method changed; nothing else in the file, no other files touched.

**Verification outputs:**
1. `npx tsc --noEmit` → `TSC_EXIT=0`
2. Daemon up on 9797, `/health` → `"ok": true`, pool `warm: 1`
3. `/capability/gemini` → `"ok": true`, `answer: "Gemini said\n\nHello! Hi."` (11 chunks, stable)
   `/prompt` (`site: "gemini"`) → `"ok": true`, `answer: "Gemini said\n\nHello there! How can I help you today?"` (11 chunks, stable)
4. `npm test` tail → `INTEGRATION OK — send_prompt: Echo[default]: hello | search(replay): {}`
5. Daemon killed via `pkill -f 'promptd --port 9797'`; port 9797 confirmed free. Nothing committed.
