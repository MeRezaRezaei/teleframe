Repo: /home/me/Documents/projects/teleframe (PHP 8.3, Laravel 12, PHPUnit 12).

DO NOT COMMIT. Two small independent fixes. Another session owns and is editing `bin/export-public-repo.sh`, `src/Teleframe/Store/*`, `tests/Support/FakeStoreApi.php`, `tests/Teleframe/Mirror/` — do NOT touch those. Write your edits EARLY (a partial correct write beats a perfect unwritten one, since lanes here get cut off constantly).

## FIX 1 — `docs/usage/live.md` is orphaned
A new page `docs/usage/live.md` exists (the opt-in live-test gate, armed by `TELEFRAME_LIVE_TESTS=1`). It is linked from NEITHER `docs/usage/README.md` NOR the root `llms.txt`.

- Read `docs/usage/live.md` first; derive the description from what the page actually says.
- Add it to `docs/usage/README.md` in the same style and sort position as its sibling pages. Do not invent a new section.
- Add it to the `docs/usage/*` entry list in root `llms.txt`, matching the existing format exactly. If entries carry a one-line description, write a TRUE one.
- If any test asserts on `llms.txt` contents (grep `llms` under `tests/`), run it.

## FIX 2 — `tests/App/AppReachabilityIntakeTest.php` does not run standalone
Reported: it errors when run alone because it needs `ReachabilityMessage`, which lives in a sibling test file; it passes only in a whole-directory run. That defeats targeted verification.

- Reproduce: `cd /home/me/Documents/projects/teleframe && timeout -k 5 150 vendor/bin/phpunit --no-coverage tests/App/AppReachabilityIntakeTest.php`
- Locate `ReachabilityMessage` with grep; determine why it is unavailable standalone.
- Fix SMALLEST correct way so the file runs in isolation (proper PSR-4 location, or a shared autoloaded `tests/` support/Concerns file). Do NOT fix it with `markTestSkipped`, by deleting a test, or by weakening an assertion.
- Paste the RED from the reproduce step, then the GREEN from the same single-file command.
- Also confirm you did not break the directory: `timeout -k 5 220 vendor/bin/phpunit --no-coverage tests/App` — paste the result line.

## Gates
- `php -l` on any PHP file you touch.
- The two test commands above.
- If you touched PHP, `timeout -k 5 90 vendor/bin/pint --test <files>`.

## Hard rules
- Every command carries a real `timeout -k 5 <secs>` prefix, sized to real duration.
- NEVER run the full suite; never `composer verify`.
- `src/Teleframe/**` and `src/Core/**` are strictly zero-regex (`preg_*()` banned, phpstan-enforced). `tests/` and `docs/` may use regex freely.
- `markTestSkipped` is banned.
- NEVER hand-edit `@generated` files under `src/Schema/Generated/**`.

## Return
Concise: the exact lines added in each of the two docs files; for FIX 2 the one-sentence root cause plus RED/GREEN; the gate results; and plainly state if either fix was already unnecessary.

I'll start both fixes now, writing edits early.

Both fixes were **already applied and committed** — `450e87de fix(tests): give ReachabilityMessage its own PSR-4 file; index the live gate` is HEAD. Working tree is clean apart from the other lane's untracked `tests/Teleframe/Mirror/`. I made **zero edits**.

## FIX 1 — `docs/usage/live.md` is already indexed

`docs/usage/README.md`, last row of the areas table (after `passport.md`, matching the install-first order; the page title "the six release areas, and the live gate" already accounts for it):

```
| [live.md](live.md) | **LIVE GATE** | The opt-in lane that proves the wire against a real account, armed by `TELEFRAME_LIVE_TESTS=1`: an armed run **fails by name** rather than skipping, the environment each declared step needs, what every step proves — and what it does not prove. Not part of `composer verify`, not part of CI. |
```

Root `llms.txt:81`, in the `## Docs` `docs/usage/*` block, right after the `docs/usage/README.md` line:

```
- `docs/usage/live.md` — the opt-in live-test gate (`TELEFRAME_LIVE_TESTS=1`): an armed run fails loudly by name instead of skipping, the environment each declared step needs, what every step proves against a real account, and what it does not prove. Not part of `composer verify` or CI.
```

Both descriptions are true against the page (sections 2–4 arming/`TELEFRAME_LIVE_TESTS_SKIP`, section 7 "What the gate does NOT prove", section 10 "not part of `composer verify`, not part of CI"). No test asserts on `llms.txt` (`grep llms` over `tests/`, `bin/`, and all workflows: no hits).

## FIX 2 — already fixed, no RED to paste

Root cause *was*: `ReachabilityMessage` used to be declared at the bottom of `AppReachabilityInDaemonProcessTest.php`, so it was only defined once PHPUnit had collected the whole directory — a single-file run died with "Class ReachabilityMessage not found". It now lives at its own PSR-4 path, `tests/App/ReachabilityMessage.php` (`MeRezaRezaei\Teleframe\Tests\App` → `tests/`, per `composer.json` `autoload-dev` and the worktree-first `tests/bootstrap.php`), so both consumers autoload it and each file runs standalone.

There is no RED at HEAD — the exact reproduce command from the task is already GREEN:

```
$ timeout -k 5 150 vendor/bin/phpunit --no-coverage tests/App/AppReachabilityIntakeTest.php
PHPUnit 12.5.35 by Sebastian Bergmann and contributors.
Runtime:       PHP 8.3.33
.... 4 / 4 (100%)
OK (4 tests, 7 assertions)
```

Directory not broken:

```
$ timeout -k 5 220 vendor/bin/phpunit --no-coverage tests/App
...............................................................63 / 116 ( 54%)
.....................................................           116 / 116 (100%)
OK (116 tests, 385 assertions)
```

## Gates

| Gate | Result |
| --- | --- |
| `vendor/bin/phpunit tests/App/AppReachabilityIntakeTest.php` | OK (4 tests, 7 assertions) |
| `vendor/bin/phpunit tests/App` | OK (116 tests, 385 assertions) |
| `php -l tests/App/ReachabilityMessage.php` | No syntax errors detected |
| `vendor/bin/pint --test tests/App/ReachabilityMessage.php` | `{"tool":"pint","result":"passed"}` |

`pint`/`php -l` were run on the FIX2 file for verification only; I touched no PHP. No commits made; nothing outside my two lanes read or written.
