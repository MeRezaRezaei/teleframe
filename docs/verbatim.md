# Verbatim — user request (2026-09-22, inspection cycle)

Source: user message to the multi-parallel-nested-subagent-goal-driven-development
conductor. Spelling fixes only, never paraphrased.

> currently a agnet is workin ghere to making things and i need another agent
> to do double check test things a read only way that does not make the other
> one intrupted but since this project is big we need a senior tester agent to
> make a full test report and stores it in project and just make yourself a new
> git work tree and store this verbatim there and start the full inspection
> test to find out wakness of the porject
---

## User request #2 (2026-09-22, fix cycle)

| Date | File | Verbatim entries |
|---|---|---|
| 2026-09-03 | `docs/verbatim/2026-09-03-teleframe-origin.md` | 2 |
| 2026-09-04 | `docs/verbatim/2026-09-04-package-decomposition.md` | 9 |
| 2026-09-05 | `docs/verbatim/2026-09-05-engine-extraction.md` | 3 |
| 2026-09-06 | `docs/verbatim/2026-09-06-teleframe-naming-and-merge.md` | 16 |
| 2026-09-07 | `docs/verbatim/2026-09-07-teleclient-merge.md` | 34 |
| 2026-09-08 | `docs/verbatim/2026-09-08-consolidation.md` | 10 |
| 2026-09-09 | `docs/verbatim/2026-09-09-app-core-design.md` | 53 |
| 2026-09-12 | `docs/verbatim/2026-09-12-telegram-relational-migrations-and-package-structure.md` | 2 |
| 2026-09-13 | `docs/verbatim/2026-09-13-framework-vision-and-skill-seeding.md` | 29 |
| 2026-09-14 | `docs/verbatim/2026-09-14-nf5-schema-remediation-and-progress-rally.md` | 41 |
| 2026-09-15 | `docs/verbatim/2026-09-15-mysql-truth-false-positive-fix-and-domain-curation.md` | 20 |
| 2026-09-16 | `docs/verbatim/2026-09-16-parallel-subagent-speedup-and-deep-wire-psr3.md` | 23 |
| 2026-09-17 | `docs/verbatim/2026-09-17-update-state-backfill-full-history.md` | 1 |
| 2026-09-18 | `docs/verbatim/2026-09-18-gap-sweep-queries-depth-and-proxy-tunneling.md` | 2 |
| 2026-09-19 | `docs/verbatim/2026-09-19-os-stop-resume.md` | 1 |
| 2026-09-20 | `docs/verbatim/2026-09-20-verbatim-history-rebuild-and-control-layer.md` | 37 |
| 2026-09-22 | `docs/verbatim/2026-09-22-company-account-hot-reload-listen-react.md` | 2 |

## Latest verbatim — 2026-09-22 (full copy)

# Verbatim — 2026-09-22 (company-wide account: hot reload + programmatic listen/react)

> Source: user text parts from the live main-agent session in opencode for this
> repo (`/home/me/Documents/projects/teleframe`). Stored byte-for-byte; nothing
> paraphrased or trimmed. Spelling left as the user wrote it.

**Sessions in this day:** 1 · **verbatim entries:** 2 (drivers of Cycle 4)

## Session: handler singleton constraint + company-account vision
- opencode session id: live main-agent session · 2026-09-22

`(23:xx UTC — handler singleton constraint)`
> ok listen i forgot to tell you that the handler is a singale ton i dont know if its implemented with single ton design or not but it must be unelsss things will not work properly and also the handler should hot load acocunts and bots and anything codes work with

`(23:xx UTC — Redis-two hot reload recon + company-account vision)`
> all of the above and also search for the redis hot reload two connection i told my agent to make it before i dont know why you did not talk about it add this verbataim and make sure to investigate for finding out the full capabilties in my mind about this app the fact is it is going to handle a telegram account for the rest of a compnay and for this for its package we need a lot of hot relaod things that lets the app to program for listening for event s of telegram and react or observe for update etc

## Resolution notes (2026-09-22)

- "singale ton" → **HandlerRegistry singleton**: `HandlerRegistry::instance()`
  is the one table per process; Laravel container binding delegates to it;
  `new` kept for tests. Late `on()`/`onMessage()` registrations are hot —
  dispatch-time matchers read the table live. Gates green (composer verify
  1367, smoke exit 0).
- "redis hot reload two connection" → the **Redis-2 routing cache** built from
  the 2026-09-14 verbatim: `tg:bus:reload` channel + `tg:routing:rules:{account}`
  hash, `UpdateRouter` (cache-first, DB fallback), `RoutingEventGateway`
  (store truth, emit `UpdateStored` only for `act_on` peers), and
  `RoutingSettingsObserver` → `RoutingSettingsChanged`. Recon complete; it IS
  the real-time listen/ignore control layer.
- "handle a telegram account for the rest of a compnay" → Cycle 4 goal:
  company-wide single-account processing with programmatic listen/react via the
  hot-reload substrate. Tracked in `docs/verbatim-goals.md` (Cycle 4).

`(17:3x UTC — 429 is an UPSTREAM problem; always full power)`
> the 429 is resolved just do full power. in fact store to verbatim to know the 429 is upstream porblem not yours you must alsways do full power

Resolution: subagent dispatch 429 `rate_limit_exceeded` errors are an UPSTREAM
infrastructure limit (the harness's agent-routing layer), NOT this repo's or
the agent's fault — do not treat them as a blocker, do not reduce parallelism:
retry immediately and always dispatch at full power (one message = as many
parallel Tasks as fit), per the user rule. Recorded so future sessions don't
misdiagnose 429s.

> very good now just use the verbatim you just made and fix them all

The "verbatim you just made" = the full senior test report
`docs/test-reports/2026-09-22-senior-inspection.md` (43 findings W-01..W-43)
produced by the read-only inspection cycle — that report, plus this sentence,
is the requirement for the fix cycle. NOTE: findings that concern the other
agent's WIP-only code (absent from this HEAD checkout) are fixed as patch
files, never by touching the main tree.

---

## User directive (2026-09-22, fix cycle — rate-limit note)

> the 429 is resolved just do full power. in fact store to verbatim to know
> the 429 is upstream porblem not yours you must alsways do full power

Meaning: the 429/500/admission errors seen during dispatch are UPSTREAM
provider problems, NOT an instruction to throttle. The orchestrator MUST
always dispatch at full power (all independent agents in one parallel burst),
and re-dispatch failed dispatches immediately. This directive is part of the
verbatim (fix cycle).

---

## User request #4 (2026-09-24, security directive — no real Telegram session in the client)

> ok wait you cant validate it without me it needs interaction and one security
> big risk is there and its the tg session string gets into client it must not
> be like this no real telegram session should not get into client we need to
> make each of our laravel users a separate new session just like what telegram
> does but the end point is our app and therefore we know exactly what user is
> requesting and therefore we can put the middleware layers to enforce and
> respond as we need this is a new verbatim and is a fix store it and continue
> doing

Meaning (spelling fixed only, words kept):

1. **Validation needs the user.** E2E validation of the browser terminal is
   NOT autonomous — it needs the user's interaction (human in the browser).
   Do not treat headless probes as the deciding validation.
2. **CRITICAL SECURITY: the real Telegram session must NEVER reach the
   client.** The Cycle-8 `sessionBootstrap` design (server emitting the
   vault SessionData authKey to the browser, whether over WS TEXT or an HTTP
   peek endpoint) is a real-credential leak and is REJECTED. Session strings
   are credentials (AGENTS.md hard rule); the vault authKey must stay
   server-side, inside the vault EncryptedConnection, only.
3. **The fix — per-Laravel-user sessions, like Telegram's own model:**
   each Laravel user gets a SEPARATE NEW session established against OUR app
   as the endpoint (the browser↔relay DH already creates a fresh per-
   connection session key — that IS our per-user session). Because our app is
   the endpoint we know exactly which user requests; middleware layers
   enforce and respond as needed (ticket→user binding, ReadOnlyVaultDispatch
   scope, fake-auth-shim authorization). Store this verbatim; implement the
   fix; continue the cycle.

---

## User request #3 (2026-09-23, fix-wave completion + merge + re-scan)

> do the remaining also do the left over work and merge and again after that
> return to verbatim and scan for weakness

Resolution note: complete the six NOT-DONE findings from the senior
inspection Fix Status appendix (W-05, W-19, W-20, W-21, W-22, W-35) with
tests where feasible, run the full gates, commit and push to GitHub
(`MeRezaRezaei/teleframe`), then re-read this verbatim and run a FRESH
weakness scan (round 2) against the project, storing the new report in
`docs/test-reports/` and fixing or explicitly blocking any CRITICAL/HIGH
findings it surfaces. The 429/full-power note above applies. This continues
request #2 ("fix them all"), it does not narrow it. The multi-parallel skill
cycle (static infinite goal in both plugins; dynamic goals in
`docs/verbatim-goals.md`) governs execution.

---

## User request #5 (2026-09-24, separation of concerns — package vs Laravel app)

the user said:

> hey listen these are two apps one is package the other is ral laravel the
> package is limited to pakage ssytem this means the login should happen in
> app and it passes the thing for package but package usese the universal
> laravel auth middleware and therfore permessions and now what you show me
> does not have login page and i think you did not seprated these two
> specific concerns so now i need you to ast at full power and search for
> sepration of concerns and do them so the thing becomes ready in fact the
> pakage is not going to stop users its laravel and the package needs only
> one session like telegram ptproto generated by package for each of laravel
> users or any porupose in fact we are going to use it for it to just let the
> mtproto work and its the way. after that we put our middlewares after
> netwrok layer of our mtproto end points for what ever policy we want to
> enforce like read only like what ever so this is the thing you ocnfused
> aobut and store this message as new berbatim and sue the skil to resolve
> this in full speed

---

## User directive (2026-09-24, follow ALL verbatims — scope correction)

> you suposed to follow all of my verbatims not only the last one

Meaning (spelling fixed only, words kept): the goal-driven cycle's
next-goal extraction must read the FULL verbatim set — `docs/verbatim.md`
AND every historical file under `docs/verbatim/*.md` (all 17 dated
verbatim files, 2026-09-03 … 2026-09-22) — not only the most recent
requests. The previous stop-condition extractions ran against only the
recent requests (#4/#5); they did NOT cover the full set. The three-empty-
extraction stop rule and the verbatim-vs-reality double check must be
re-run against the complete verbatim history before any stop condition can
be claimed.

---

## User directive (2026-09-24, long tests run in GitHub CI via gh — no long waits)

> you mmust put these long tests and such like these things into github ci
> using gh command add this fact into verbatims to let you act correct
> insted of long waits

Meaning (spelling fixed only, words kept):

1. **Long tests / long-running gates go to GitHub CI** (repo
   `MeRezaRezaei/teleframe`, workflow `.github/workflows/run-tests.yml`),
   driven with the `gh` CLI — `gh workflow run` to dispatch, async polling
   of the run — INSTEAD of the orchestrator or sub-agents blocking in long
   synchronous waits.
2. This covers the long gate chain: `composer verify` (phpunit + phpstan +
   smoke), regeneration idempotence (two temp `bin/regenerate` runs,
   byte-identical, plus committed-artifact no-drift check), and the focused
   schema/data-core phpunit suites. Live credential gates stay opt-in and
   never part of CI (AGENTS.md hard rule).
3. The goal-driven cycle must ACT on this: when a gate is long enough to
   make the loop wait, dispatch it to CI and work/poll asynchronously
   instead of sitting in the wait. This directive is part of the verbatim —
   future extractions must read it (per the 2026-09-24 follow-ALL-verbatims
   directive).
