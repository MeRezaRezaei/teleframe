Lane `env-roadrunner` (FIX) in /home/me/Documents/projects/teleframe (PHP package, HEAD c26b61ab).

Read your full spec in `.brain/plans/2026-10-15-v1-full-friction-close-worktree.md`. Context: `.brain/evidence/v1-live-reachability.md` recommended RoadRunner and was never executed; at HEAD `command -v rr` is empty.

Job: install a working `rr` binary (`/usr/local/bin/rr` or `~/.local/bin/rr`), prove the worker boots and serves, and record the exact host-app runbook. You own NO files under `src/` — only `.brain/evidence/2026-10-15-env-roadrunner.md`, the `rr` binary, and scratch at `/tmp/tf-worker-probe-*`.

Rules: pasted output for every claim; every command `timeout -k 5 <n> <cmd>` (network installs: `timeout -k 5 180 ...`); never print `.env` values (only `grep -c` key presence); never dial a real Telegram account; never touch a live app; never run the full suite or `composer verify`; clean up every worker process you start (no listening sockets left).

Write progress to the evidence file, not chat. Reply with ONLY: installed yes/no, version, one line of boot proof.
