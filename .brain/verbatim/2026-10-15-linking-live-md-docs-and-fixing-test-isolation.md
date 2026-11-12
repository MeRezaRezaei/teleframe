Repo: /home/me/Documents/projects/teleframe (Teleframe, PHP 8.3, Laravel package, PHPUnit 12).

DO NOT COMMIT. Two small, independent fixes. IMPORTANT: another agent session is concurrently editing these files — DO NOT TOUCH THEM, they are not yours:
`bin/export-public-repo.sh`, `src/Teleframe/Store/StoreService.php`, `src/Teleframe/Store/TelegramStoreChannel.php`, `tests/Support/FakeStoreApi.php`.
If `git status --short` shows files outside your two below, that is expected — leave them alone.

## FIX 1 — `docs/usage/live.md` is orphaned
A new page `docs/usage/live.md` was just added (the live-test gate: `TELEFRAME_LIVE_TESTS=1`). Read it first so your description matches what the page actually says.

It is NOT linked from `docs/usage/README.md`, nor indexed in `llms.txt` at the repo root. A doc that no index reaches is not documentation.

- Read `docs/usage/README.md`, find how the other `docs/usage/*.md` pages are listed, and add `live.md` in the same style and the same sort position as its siblings (do not invent a new section).
- Read `llms.txt` at the repo root, find the entry list for `docs/usage/*`, and add `live.md` there too, matching the existing format exactly.
- If `llms.txt` entries carry a one-line description, write one that is TRUE of the page — read the page to derive it, do not paraphrase its title.

## FIX 2 — `tests/App/AppReachabilityIntakeTest.php` fails when run alone
Reported symptom: running that file by itself errors because it needs a symbol (`ReachabilityMessage`) that lives in a sibling test file; it passes only when the whole `tests/App` directory runs. That means the file is not independently runnable, which defeats targeted verification.

- Reproduce it: `cd /home/me/Documents/projects/teleframe && timeout -k 5 120 vendor/bin/phpunit --no-coverage tests/App/AppReachabilityIntakeTest.php`
- Find where `ReachabilityMessage` is defined with grep, and why it is not autoloaded when the file runs alone.
- Fix it the SMALLEST correct way: the symbol should be reachable when the file runs in isolation (a proper PSR-4 location, a shared `tests/` support/Concerns file that is autoloaded, or the file requiring what it needs). Do NOT solve it by adding `markTestSkipped`, by removing a test, or by weakening an assertion.
- Prove the fix: paste the RED from step 1, then the GREEN for the same single-file command.

## Gates to run and paste
- `php -l` on anything you touch (PHP only — doc fixes need no lint).
- Re-run the single-file test command above and paste GREEN.
- Confirm you did not break the directory run: `timeout -k 5 200 vendor/bin/phpunit --no-coverage tests/App` — paste the result line.
- If you touched `llms.txt`, check whether any test asserts on its contents (grep for `llms` under `tests/`) and run that test.

## Hard rules
- Every command carries a real `timeout -k 5 <secs>` prefix, sized to the command's real duration.
- NEVER run the full suite (`vendor/bin/phpunit` with no path) and never `composer verify`.
- `src/Teleframe/**` and `src/Core/**` are strictly zero-regex — `preg_*()` is banned and phpstan enforces it. Test files under `tests/` may use regex freely.
- `markTestSkipped` is banned.
- NEVER hand-edit `@generated` files under `src/Schema/Generated/**`.

## Return
Concise report: for FIX 1, the exact lines you added and where, in both files. For FIX 2, the root cause in one sentence, the RED and GREEN paste, and the files you changed. State plainly if either fix turned out to be unnecessary or already done.

I'll start by setting the goal, then work both fixes.

Now `llms.txt`:

Now the gates: directory run, credential guard/smoke are cheap — but let me run the directory test plus verify the docs render sanely.
