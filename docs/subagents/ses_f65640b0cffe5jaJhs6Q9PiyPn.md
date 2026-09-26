# Subagent report `ses_f65640b0cffe5jaJhs6Q9PiyPn`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f66f82e6bffeNS49TWdh2ULrk6`
- title: Fix promptd HTTP 500 test (@general subagent)
- started: 2026-09-13T11:51:47Z
- messages: 49
- tokens in/out/reasoning: 39283/37934/0

---

Done. Both tests pass and tsc is clean.

## Root cause
The 500 was not a contract/path bug — it was vaulted over on repeated Chrome deaths. `ChatPool.ensureBrowser()` cached one spawned Chrome forever and handed its corpse to every later `pool.spawn` (`browser.newContext` → "Target page, context or browser has been closed" → http.ts maps to 500). Separately, `ChatDriver.getPage()` served a cached page that had died while standing by, and `firstVisible()` swallowed the transient error, surfacing a non-transient "no composer" that `ask()`'s retry never matched.

## Changes
- `src/prompt/pool.ts:81` — `ensureBrowser()` checks `this.browser.isConnected()` and respawns a dead stand-by Chrome instead of reusing it (spawn + attach branches preserved; pool semantics unchanged).
- `src/prompt/driver.ts:64` — new bounded `pageAlive()` probe (5s hard cap so a wedged page can't hang).
- `src/prompt/driver.ts:72-132` — `getPage()` probes the cached page, reopens a fresh page if it's dead, and wraps browser+context+goto in a 3-attempt retry that drops a dead browser and relaunches (covers the `start()`/spawn path, which previously had no retry).
- `src/prompt/driver.ts:196` — the no-composer branch re-probes the page; a dead page throws a transient error so `ask()` retries on a fresh browser instead of reporting UI rot.

## Verification
- `npx tsc --noEmit` → exit 0
- `node --import tsx test/prompt.test.ts` → exit 0, **3/3 pass** (repro loop 8/8, plus 4 back-to-back clean runs of the suite)

Note: `src/prompt/pool.ts` also carried pre-existing uncommitted attach-mode/`--pool-min` edits (from before this task) that I left intact.
