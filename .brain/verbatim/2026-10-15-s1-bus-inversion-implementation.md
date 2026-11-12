Lane `s1-bus-inversion` (FIX) in /home/me/Documents/projects/teleframe (PHP package, HEAD c26b61ab).

Read your full spec in `.brain/plans/2026-10-15-v1-full-friction-close-worktree.md`. Governing decisions: D-039…D-044 in `docs/decisions.md` and the S1 section of `.brain/plans/2026-10-13-v2-end-to-end.md`. Read the RED tests first — they define the contract.

Job: implement S1 (bus inversion). Own ONLY `src/Teleframe/Bus/**`, `src/Teleframe/Ingest/**`, `tests/Bus/**`, `tests/Ingest/**`, evidence `.brain/evidence/2026-10-15-s1-bus-inversion.md`.

Hard rules: a bus entry's `update` field deliberately carries the committed row key `(account_id, seq, position)`, NOT a decoded payload — do not revert it. Never rename Redis keys (`tg:stream:updates`, group `teleclient`, `tg:bus:routes`, dead-letter, reload channel). Ordering tests must not use `sqlite :memory:` (`tests/Ingest/IngestTestCase.php:17-24`). Zero regex in `src/Teleframe/**` and `src/Core/**`. Never edit `@generated`; never print `.env`.

Verify with `timeout -k 5 <n>` on each: `vendor/bin/phpunit tests/Bus/<file>.php` and `tests/Ingest/<file>.php` per file touched, `vendor/bin/phpstan analyse --level=5 --no-progress src/Teleframe/Bus src/Teleframe/Ingest`, `php bin/standalone-smoke.php`. NEVER the full suite / `composer verify` / bare `vendor/bin/phpunit`.

Write progress to the evidence file, not chat. Reply with ONLY: one line per gate (command → exit code) + count of files changed.
