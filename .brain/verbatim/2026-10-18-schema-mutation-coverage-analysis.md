In the PHP repo /home/codeh/Documents/projects/teleframe, measure mutation coverage for `src/Schema` only. Do not commit or push.

A working mutation gate already exists. Read `infection.json5` first — its comments explain every setting and why. Two proven examples of a scope file are `infection/entity/phpunit.xml` and `infection/warm/phpunit.xml`. Copy that pattern exactly: one directory per scope, an explicit list of test files (never a directory glob), a docblock recording the measured score.

`tests/Schema` has 543 tests. It is SLOW — a whole-directory run can exceed 15 minutes. NEVER run `vendor/bin/phpunit tests/Schema` with no path. Run single test files instead. Every command needs `timeout -k 5 <secs>`. If something would take more than 8 minutes, shrink the scope and say so rather than letting it get killed.

Facts that will save you time:
- `--with-timeouts` is mandatory; without it hung mutants are invisible.
- An incomplete scope looks identical to a weak suite and manufactures false work. Before concluding code is untested, grep all of tests/ for it.
- Report the FULL breakdown from the summary JSON (Total / Killed / Escaped / Timed Out / Not Covered), not just the console line.

Steps:
1. Find test files covering src/Schema. Write `infection/schema/phpunit.xml` with an explicit file list.
2. Verify green: `vendor/bin/phpunit -c infection/schema/phpunit.xml`
3. Measure with `vendor/bin/infection -c <a config pointing at src/Schema> -j4 --with-timeouts --min-msi=0 --min-covered-msi=0 --no-progress`. Run it TWICE on an unchanged scope; if the runs disagree that is your headline finding.
4. Once, run without `--with-timeouts` and report how many extra mutants escape.

Report: the test files you chose and the grep evidence for each; exact commands; the full counts and whether two runs agreed; the no-timeouts delta; top escaping mutants as file:line + mutator; and for the top 5 your verdict (genuine gap / unobservable-with-argument / untriaged). Say "untriaged" rather than guessing. State precisely what you did not cover.

Evidence only. Never state a number you did not see in command output.

I'll start by reading the existing infection config and the proven scope-file examples.

Now let me write the scope file and time the green run.
