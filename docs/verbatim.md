# Project Verbatim (rolling history) — teleframe

> The user's raw words are the fixed point of the work. Full history lives in `docs/verbatim/YYYY-MM-DD-<slug>.md`. The latest day is copied in full below. See `docs/verbatim-coverage.md` for the source inventory and coverage ledger.

> Repo-side verbatim (pre-dates the chat extraction era): `docs/verbatims/teleframe-vision.md` — the framework vision (Laravel patterns copied into a Telegram framework), committed 2026-09-13 as `6be43eb5`. It is the earliest raw vision; the chat extraction below spans 2026-09-03 → 2026-09-20 (extended 2026-09-20 to the teleframe-origin sessions; see the coverage ledger).

## History index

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