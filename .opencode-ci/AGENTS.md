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

The read job runs with no write secret in scope, and it PROVES that at startup by
refusing to continue if one is visible. If you are the read job and you can see
`GITLAB_TOKEN` or `OMNIROUTE_API_KEY`, stop and report the isolation break — that
is a security defect, not something to work around.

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
