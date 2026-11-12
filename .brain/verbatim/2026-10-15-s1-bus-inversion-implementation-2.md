Lane `s1-bus-inversion` (FIX) in /home/me/Documents/projects/teleframe (PHP package, HEAD c26b61ab).

Read your full spec in `.brain/plans/2026-10-15-v1-full-friction-close-worktree.md`. Governing decisions: D-039…D-044 in `docs/decisions.md`, S1 section of `.brain/plans/2026-10-13-v2-end-to-end.md`. The RED tests define the contract — read them first.

Job: implement S1 (bus inversion): DB commit becomes the system of record and the Redis stream is written downstream of it; the bus entry carries the committed row key `(account_id, seq, position)` (keep it — do NOT revert to a decoded payload). Own ONLY `src/Teleframe/Bus/**`, `src/Teleframe/Ingest/**`, `tests/Bus/**`, `tests/Ingest/**`, evidence `.brain/evidence/2026-10-15-s1-bus-inversion.md`.

Never rename Redis keys (`tg:stream:updates`, group `teleclient`, `tg:bus:routes`, dead-letter, reload channel). Ordering tests must not use `sqlite :memory:` (`tests/Ingest/IngestTestCase.php:17-24`). Zero regex in `src/Teleframe/**` and `src/Core/**`. Never edit `@generated`; never print `.env`.

WORK IN SMALL STEPS AND CHECKPOINT: right after reading the spec, create `.brain/evidence/2026-10-15-s1-bus-inversion.md` with your plan and update it after every step — if your session is interrupted, your evidence file shows where you were.

Verify with `timeout -k 5 <n>` per command: `vendor/bin/phpunit tests/Bus/<file>.php` / `tests/Ingest/<file>.php` per file touched, `vendor/bin/phpstan analyse --level=5 --no-progress src/Teleframe/Bus src/Teleframe/Ingest`, `php bin/standalone-smoke.php`. NEVER the full suite / `composer verify` / bare `vendor/bin/phpunit`.

Reply with ONLY: one line per gate (command → exit code) + count of files changed.

This delegated task was interrupted before completion and is now being resumed. Re-read the original task from the earlier messages in this session, assess what has already been done (partial work may exist on disk), continue from where it stopped, and finish the ORIGINAL task. Do not take on any new work beyond that original scope.
Context on why the run was interrupted / resumed: Parent HTTP 400/429 turn failure canceled this child; same task, same fence.
