In /home/me/Documents/projects/teleframe. TIGHT scope, finish in ONE turn.

Audit V1.4 = "must be able to do whatever telegram activity needed using mtproto call both for user and bot" (verbatim line 62-63), spec at .brain/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md lines 62-63. Read those lines plus the sibling completed audit .brain/evidence/2026-10-15-v1-5-audit.md for expected format.

Do exactly this, nothing more: (1) run `timeout -k 5 120 php bin/standalone-smoke.php` and paste; (2) run `timeout -k 5 120 vendor/bin/phpstan analyse --level=5 --no-progress src/Core/Methods src/Core/Schema` and paste; (3) confirm the user-vs-bot scope symmetry claim by pasting `grep -rn "class BotAccountScope\|class UserAccountScope" src/` with `timeout -k 5 30`; (4) write .brain/evidence/2026-10-15-v1-4-audit.md — SHORT, under 150 lines: score /100, what is measured true (file:line), top 3 frictions (file:line + one-line fix direction); (5) reply with only: score, friction count, top-3 titles.

Never run the full test suite, `composer verify`, or bare `vendor/bin/phpunit`. Do not edit anything under src/. Do not commit. Never read .env values.

Score: **82 / 100** · Frictions: **3**

Top 3:
1. **F14-1** — whole-tree smoke gate is RED; the defect is the stale fixture in `bin/standalone-smoke.php:546-550`, not `src/`
2. **F14-2** — the bot's one distinct call (`auth.importBotAuthorization`) has never been dialed against a real DC (`src/Bot/Services/BotAccountScope.php:36-44`)
3. **F14-3** — wire speaks layer 227 while the catalog is layer 229, so "whatever" is 823 named methods but N dialable
