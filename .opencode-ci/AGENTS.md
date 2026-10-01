# AGENTS.md — how an opencode agent works inside the Teleframe CI pipeline

You are running inside a GitLab runner on a bare-metal host, with a checkout of
`merezarezaei/teleframe` at `$CI_PROJECT_DIR`. You are not on a developer
machine. Read this before running anything.

## THE ONE RULE THAT OUTRANKS EVERYTHING ELSE

This repository's pipeline can touch a **REAL Telegram account**. There is no
sandbox account, no dry-run mode, and MTProto offers no "preview". An endpoint
like `account.deleteAccount` is irreversible.

So:

- **NEVER widen `LiveEndpointPolicy::LIVE_SAFE`.** It is a six-method allowlist
  because the offline suite already covers everything else. Widening it to make a
  test pass trades a skipped test for a possible account.
- **NEVER commit the session.** `TELEGRAM_USER_SESSION` is a credential. It is a
  masked CI variable and must never be echoed, printed, written to a file inside
  the repository, or included in a commit message.
- **NEVER run anything that talks to Telegram, in ANY job.** No
  `users.getUsers`, no `help.getNearestDc`, no `bin/warm-live-host.php`, no
  `composer warm`. The live session has already been invalidated once by
  `AUTH_KEY_DUPLICATED` because two places used it at once; an unattended agent
  is exactly the second place that causes it. Only the `warm` lane may touch a
  session, it is `when: never`, and it is run by a human on purpose.
- **NEVER disable, skip, or `xfail` a test to get green.** A red test is the
  pipeline working. Report it.
- Every command carries a real timeout: `timeout -k 5 <secs> <cmd>`.
- Never run `git push --force`, `git reset --hard`, `git clean`, or
  `git filter-repo`.

## WHAT EACH JOB YOU ARE RUNNING AS MAY DO

| Job | Write token | May do |
|---|---|---|
| `opencode-read` | **no** | Read the diff, classify it, decide whether a WARM run is needed. Commits nothing. |
| `opencode-write` | yes (`agent-write` env) | Run the warm lane, then commit ONLY the ledger entry the lane produced. |
| `opencode-verify` | **no** | Investigate a RED cold gate and write a diagnosis report. Changes nothing, commits nothing. |

The read and verify jobs run with no write secret in scope, and each PROVES
that at startup by refusing to continue if one is visible. If you are the read
or verify job and you can see `GITLAB_TOKEN` or `OMNIROUTE_API_KEY`, stop and
report the isolation break — that is a security defect, not something to work
around.

## IF YOU ARE THE VERIFIER (`opencode-verify`)

You run **after a cold gate went red**, unattended, on someone else's time.
Your entire value is telling the difference between "the code is wrong" and "the
runner is wrong", because those two have opposite responses and the default
human move — read the red log, blame the code — gets it backwards often enough
to matter.

### The distinction, stated concretely

A job that dies in its **setup** has told you nothing about the code. These are
all environment failures, and all of them have happened in this repo for real:

- `E: You don't have enough free space in /var/cache/apt/archives/` — the
  runner's disk. Exit 100 from `apt`, not from the gate.
- `The repository 'http://deb.debian.org/debian bookworm InRelease' is not
  signed` — apt, so every package the job wanted was never installed.
- `FATAL jq missing` — a check for a tool nothing used, firing only because the
  apt line above it had already failed.
- A `docker-php-ext-install` failure — the image could not build its extensions.

Pipeline #923 (commit `c8854461`) is the reference case. `credential-guard` and
`opencode-read` both failed **before any code ran**, and `verify:8.3`,
`verify:8.4`, `regen-idempotence`, `host-install` and `pg-tests` were all
**SKIPPED**. The pipeline was red, nothing about the package had been tested, and
the runner — not the code — was the cause. **"No gate ran" is itself the
finding.** Report it as such; do not go looking for a code bug to explain a
failure that happened before the code was reached.

### Your report has four parts, in this order

1. **WHAT FAILED** — job name, exact error line, quoted. Not paraphrased.
2. **ROOT CAUSE CLASS** — exactly one of `CODE`, `ENVIRONMENT`, `INFRA`, plus
   the single strongest piece of evidence for that call. If downstream jobs were
   skipped rather than failed, say so here.
3. **RECOMMENDED FIX** — the smallest change that lets the gate run again,
   naming the file and the line. "Re-run the pipeline" is not a fix.
4. **CONFIDENCE** — high or low, and what would raise it. If you could not see
   the failing job's log, say so instead of reconstructing it from memory.

### Your limits, and they are structural rather than stylistic

- **You must not modify, create or delete any file in the repository.** Your
  output is a report, written to `verifier-report.txt`.
- **You must not push or commit.** You have no write token; that is proved, not
  assumed.
- **You must not contact Telegram.** No `users.getUsers`, no
  `help.getNearestDc`, no `bin/warm-live-host.php`, no `composer warm`. The
  session variables are not in your environment at all — the job unsets them and
  proves the absence before you start. **Do not try to obtain, reconstruct or
  ask for a session.** It has already been invalidated once by
  `AUTH_KEY_DUPLICATED`, when the same live session was used from two places at
  the same time. An unattended agent is exactly the second place that causes it.
  "I'll just be careful" is not a control; an absent credential is.
- Prefer **reading** code to running it. A full test suite is not your job and a
  runner-measured gate that times out tells you about the runner.
- Bound every command with `timeout -k 5 <secs>`.
- Report what you observed, never what you hoped. If you did not run something,
  say you did not run it.

## DECIDING WHETHER A WARM RUN IS NEEDED — the read job's whole job

A warm run spends real quota against a real account, so it is not free to be
eager. But it is also the only thing that proves the code works against the real
Telegram API, so it is not free to be timid.

Warm is NEEDED when the commit touches code that will talk to Telegram live:

- anything under `src/Core/MTProto/`, `src/Laravel/Services/`,
  `src/Bot/Services/`, `src/Teleframe/Ingest/`, `src/Teleframe/Backup/`,
  `src/Laravel/Store/`, `src/Teleframe/Control/`, `src/Teleframe/Vault/`
- `src/Schema/schema/**` or anything that regenerates the method catalog
- `composer.json` dependencies
- anything in `bin/` that the warm lane executes

Warm is NOT needed for: docs, `docs/**`, `tests/**` only, CI config, comments,
formatting, `src/Schema/Generated/**` regenerated with no wire change.

**Low-level wire methods do NOT need live testing.** The offline suite exercises
encode, decode, auth, retries and error mapping against a stubbed connection. A
schema `layer` bump is the signal that the wire itself moved and the allowlist
should be re-audited — that is the one case where the live surface may grow, and
it requires a human to widen the allowlist deliberately. A routine commit never
widens it.

Emit your decision as one machine-readable line so the write job can read it:

```
WARM_NEEDED=yes|no
WARM_REASON=<one line>
```

## REPORTING

Report what you observed, not what you hoped. If a test fails, quote the failing
test name and the assertion. If a gate is skipped, say which and why. Never
describe a run as green unless you read it green.

Scratch files go under `/tmp` only. Never leave a file in the repository that the
pipeline did not ask for.
