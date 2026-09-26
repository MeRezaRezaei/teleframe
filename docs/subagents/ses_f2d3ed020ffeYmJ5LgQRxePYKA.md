# Subagent report `ses_f2d3ed020ffeYmJ5LgQRxePYKA`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f2d41d3ddffe6r2bcXsjWg3Evc`
- title: CONTRIBUTING walk vs arapat (@explore subagent)
- started: 2026-09-24T09:31:11Z
- messages: 9
- tokens in/out/reasoning: 38768/19603/0

---

Verification complete. Here is the falsification report.

## Step 1: Analyze the site (static first) — **MISMATCH ← FIRST MISMATCH**

Quote: "Fetch the site's HTML, extract the JS bundle URLs, download the bundles, and scan them for RPC/API paths…" + mapping row "Analysis notes **(static bundles + wire)**" (CONTRIBUTING.md:41,54-55).
araprat reality: `manifest.json:144` `analysisMethod` — "**No bundle analysis, no wire capture**"; `CAPABILITIES.md:81-88` "Wire facts — **None captured** … A proper wire capture (`cli.ts analyse`) should map the real endpoints"; `CAPABILITIES.md:101-104` defers the prescribed `cli.ts analyse` tool to "Next steps (optional hardening)". Analysis was live-DOM verification via attached Chrome — step 1's canonical workflow was not performed and is outstanding.

## Steps 2-10

- **2 Package dir**: MATCHES — all six files present; profile.json ships for this non-chat site as the doc requires ("Every package ships one — capability-only sites too", :90).
- **3 Runner**: MATCHES — `ArapratCapabilities` w/ unknown-default before browser (araprat.ts:147,239-241,247-257). (Side drift: manifest.json:40,49 cite nonexistent `araparat.ts`.)
- **4 Route block**: MISMATCH — doc requires fallback `resolvePackagedProfile("<site>") ?? resolveProfile(...)` (:146-147); araprat block is `idFrom → resolveProfile` only (http.ts:684-686; adapta :716 has the doc shape).
- **5 Builtin profile**: MATCHES — skipped; doc names arapat (:163-164), profile.ts:373 agrees.
- **6 Dispatch entry**: MATCHES (capability-dispatch.test.ts:144-149).
- **7 Session lock**: MISMATCH — doc: anonymous "lock with a `null` snapshot" (:177); araprat lock is `locked:false / awaiting-capture / "SCAFFOLD ONLY … Anti-bot posture unknown"` (session.lock.json:3-11), contradicting its own LIVE-VERIFIED CAPABILITIES.md:3-10.
- **8 Live-verify**: MISMATCH — "a PROOF PASS id/date" (:206) absent (zero `PROOF PASS` grep hits; metadata verified block present).
- **9 Registry/docs**: MATCHES (capabilities/README.md:106, README.md:222).
- **10 Gates**: N/A (read-only; suites claimed green in AGENTS.md).

**THE FIRST MISMATCH: Step 1** — the doc prescribes static-bundle + wire analysis; arapat explicitly records neither (manifest.json:144; CAPABILITIES.md:81-88) and defers the prescribed `cli.ts analyse` to "Next steps" (:101-104).
**Verification**: full read of CONTRIBUTING.md, all 13 arapat package files, src/capabilities/araprat.ts, http.ts:660-699, dispatch test, plus grep probes (PROOF PASS, resolvePackagedProfile, UNLOCK/README rows).
