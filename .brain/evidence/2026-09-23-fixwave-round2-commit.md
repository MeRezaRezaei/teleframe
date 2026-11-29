# Evidence — 2026-09-23 round-2 fix-wave commit

## Gates

### `composer verify` — PASS (exit 0)

phpunit: `OK, but some tests were skipped!` — Tests: 1776, Assertions: 29572, Skipped: 10.
phpstan: `[OK] No errors`.

### `php bin/standalone-smoke.php` — PASS (exit 0)

All module plain-PHP constructibility checks green (incl. `ReadOnlyVaultDispatch`, `Obfuscated2Codec`, `ServerDhHandshake`, relay/control seam).

### Postgres truth track (`TELEFRAME_PG=1 vendor/bin/phpunit --do-not-cache-result tests/Pg`) — RUN, PASS (exit 0)

`OK (11 tests, 144 assertions)`.

## Commit

- Hash: `a3a4912a` — "Fix round-2 inspection findings"
- Parent: `5e7e447c`
- 19 files changed, +1453 / −67.

## Remote

- `origin` = https://github.com/MeRezaRezaei/teleframe.git (fetch + push).
- Push: `5e7e447c..a3a4912a main -> main` — **pushed**.

## Post-push status

`git status --porcelain` → empty (no Pg note required; track ran green).