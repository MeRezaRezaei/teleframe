# MASTER GOAL — Version One, fully friction-closed

**Recorded:** 2026-10-15 · **Agent:** `v1-full-l0` (L0 orchestrator, registered in `.brain/agent-registry.md`)
**Verbatim:** `.brain/verbatim/2026-10-15-v1-what-i-asked-for-version-one.md` (digest `43090c47fb14`)

## The goal, in the operator's words

> read verbatims and tell me what i asked for version one which is using this package indie another
> app of mine?

> just do them full and slove all their frictions using brain methodology

## Mission derived from it

Close **every** recorded friction on the six Version One capabilities
(`.brain/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md:10-77`) until each of
V1.1–V1.6 is **reachable from a real host install with live-run evidence**. V1 exists so the package
can be *"integrated into other project"* (`.brain/verbatim/2026-09-25-notes.md:7794`).

## Stop condition (the only one)

Declared achieved when **both** hold:

- **(a)** three consecutive fan-out extraction rounds, agents launched in **one step in parallel**,
  every agent returned *"no other goal"*, evidenced by round logs; **AND**
- **(b)** the verbatim **compared against reality**, double-checked, working, verified — i.e. each of
  the six capabilities carries live/host-install evidence, or a named operator-gated blocker.

Nothing else ends it: not a finished task, not one empty round, not a passing gate, not a per-mission
completion. An early stop is read as a **broken gate**, diagnosed, and the work continues.

## Boundary — what this goal does not include

- The official Telegram Web view is **V2**, behind `TELEGRAM_WEB_ENABLED`.
- The Layer 229-schema vs Layer 227-wire gap is **intentional** — reported, never "fixed".
- Never widen `src/Teleframe/Warm/LiveEndpointPolicy.php`; never dial the operator's real Telegram
  account; never read `.env` values; never run the full suite locally; never push to GitHub directly.
- The shared Temporal server (`127.0.0.1:7233`, another project's): isolated task queue only, never
  `default`, never delete another owner's schedules.

## Standing operating rules for this goal

1. Every subagent dispatched is **collected** — `get_delegation_status` re-armed until terminal, all
   ids batched, `wait_ms: 30000`. Never end a turn with a lane running.
2. External failures (400/503, `child_rejected`, `parent canceled`) are **pauses**: resume the same
   `task_id`; resume refuses terminal failures, so those are re-dispatched fresh and self-contained.
3. Evidence precedes every claim: pasted command output, with `timeout -k 5 <secs>` on every command.
4. Verification targets the change, never the app: one test file, phpstan level 5 on the changed
   package, `bin/standalone-smoke.php`, `bin/scan-credentials.php`.
5. The judge is never the executor: an independent verify lane reads the tree and the evidence files.
