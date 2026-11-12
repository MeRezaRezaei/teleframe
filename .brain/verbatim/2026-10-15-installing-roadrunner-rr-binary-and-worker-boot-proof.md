You are lane `env-roadrunner` (FIX lane) in repo `/home/me/Documents/projects/teleframe` (PHP/Laravel package, HEAD c26b61ab, branch main).

Your full lane spec (fence, NOT-list, evidence path, quality bar) is in `.brain/plans/2026-10-15-v1-full-friction-close-worktree.md` — read it first and obey it exactly. Background: `.brain/evidence/v1-live-reachability.md` recommended installing RoadRunner but the recommendation was never executed; at HEAD `command -v rr` is empty.

Task: install/prove a working RoadRunner (`rr` binary at `/usr/local/bin/rr` or `~/.local/bin/rr`), prove the worker boots and serves, and record how a host app runs it.

Rules:
- Every claim needs pasted command output. Evidence precedes claims.
- Every command carries `timeout -k 5 <secs> <cmd>` (give network installs a realistic budget, e.g. `timeout -k 5 180 ...`).
- Never edit files under `src/` — you own only `.brain/evidence/2026-10-15-env-roadrunner.md`, `/usr/local/bin/rr` or `~/.local/bin/rr`, and scratch under `/tmp/tf-worker-probe-*`.
- Never print `.env` values (only `grep -c` key presence); never dial a real Telegram account; never touch a live app; never run the full test suite or `composer verify`.
- Clean up any worker/temp process you start (leave no listening sockets behind).
- Keep turn outputs small — the parent 400s on large payloads. Write progress to your evidence file rather than to chat.

Output: `.brain/evidence/2026-10-15-env-roadrunner.md` with: install path + version (pasted), boot proof (pasted worker log/health output), exact host-install runbook snippet, and any residual friction. Reply with ONLY: installed? (yes/no), version, one line of boot proof.
