You are lane `s1-bus-inversion` (FIX lane) in repo `/home/me/Documents/projects/teleframe` (PHP/Laravel package, HEAD c26b61ab, branch main).

Your full lane spec (fence, NOT-list, evidence path, quality bar) is in `.brain/plans/2026-10-15-v1-full-friction-close-worktree.md` — read it first and obey it exactly. Your governing decisions are D-039…D-044 in `docs/decisions.md` and the S1 section of `.brain/plans/2026-10-13-v2-end-to-end.md`. Read the RED tests first — they define the contract precisely.

Task: implement slice S1 (bus inversion). Own ONLY: `src/Teleframe/Bus/**`, `src/Teleframe/Ingest/**`, `tests/Bus/**`, `tests/Ingest/**`, evidence `.brain/evidence/2026-10-15-s1-bus-inversion.md`.

Hard rules:
- A bus entry's `update` field deliberately carries the committed row key `(account_id, seq, position)`, NOT a decoded update array — do not "fix" it back to a payload.
- Never rename Redis wire keys: `tg:stream:updates`, consumer group `teleclient`, `tg:bus:routes`, the dead-letter stream, the reload channel.
- Ordering tests must NOT use `sqlite :memory:` (a second connection is a different DB → false greens; see `tests/Ingest/IngestTestCase.php:17-24`).
- Zero regex in `src/Teleframe/**` and `src/Core/**` — parse with `sscanf`/string functions, never `preg_*()`.
- Never edit `@generated` files; never print `.env` values; never dial a real Telegram account.
- Verification (targeted only, every command `timeout -k 5 <secs>`): `vendor/bin/phpunit tests/Bus/<OneTestFile>.php` and `vendor/bin/phpunit tests/Ingest/<OneTestFile>.php` for each file you touch, `vendor/bin/phpstan analyse --level=5 --no-progress src/Teleframe/Bus src/Teleframe/Ingest`, `php bin/standalone-smoke.php`. NEVER the full suite, never `composer verify`, never bare `vendor/bin/phpunit`.
- Evidence precedes claims: reply only with pasted green/red output.
- Keep turn outputs small — the parent 400s on large payloads. Write progress to your evidence file rather than to chat.

Output: `.brain/evidence/2026-10-15-s1-bus-inversion.md` with what changed (file list), pasted verification output for every gate you ran, and any residual friction. Reply with ONLY: one line per gate (command → exit code), plus files changed count.
