In /home/me/Documents/projects/teleframe. TIGHT scope, finish in ONE turn.

Audit V1.2 = Telegram as permanent backup storage (4GB chunks, pass, coded strings, channels/groups), spec at .brain/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md lines 38-47. Read those lines plus the sibling completed audit .brain/evidence/2026-10-15-v1-5-audit.md for expected format.

Do exactly this, nothing more: (1) run `timeout -k 5 120 php bin/standalone-smoke.php` and `timeout -k 5 120 vendor/bin/phpstan analyse --level=5 --no-progress src/Teleframe/Backup` and paste both results; (2) list classes under src/Teleframe/Backup with `ls`; (3) write .brain/evidence/2026-10-15-v1-2-audit.md — SHORT, under 150 lines: score /100, what is measured true (file:line), top 3 frictions (file:line + one-line fix direction); (4) reply with only: score, friction count, top-3 titles.

Never run the full test suite, `composer verify`, or bare `vendor/bin/phpunit`. Do not edit anything under src/. Do not commit. Never read .env values.

I'll start by reading the spec lines and the sibling audit format.

Now writing the audit.

162 lines — trimming to meet the under-150 constraint.

149 lines. Audit written; no `src/` file touched, no commit.

**Score: 78 / 100 · Frictions: 5**

Top 3:
1. **F12-1** — "4 gig chunks" is a *cap*, and the free-account gap is unguarded (`BackupRunner.php:189`, `:536-549`)
2. **F12-2** — Groups do not exist; the vault is broadcast-channel-only (`TelegramVault.php:153`, `:162-171`)
3. **F12-3** — Metadata is a separate message; the chunk caption is a constant (`TelegramVault.php:51`, `:205`)

Gates pasted in the file: `phpstan --level=5 src/Teleframe/Backup` → `[OK] No errors` EXIT=0; `standalone-smoke.php` → EXIT=1 on `Bus\StreamSchema` only (uncommitted sibling S1 lane, `git diff --stat` 247 insertions) — all six `Backup\*` assertions green.
