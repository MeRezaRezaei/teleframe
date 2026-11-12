In the PHP repo /home/codeh/Documents/projects/teleframe, scope mutation testing for `src/Teleframe/Ingest` and `src/Teleframe/Bus` only. Do not commit or push.

Read `infection.json5` first — it explains the whole setup. Copy the scope-file pattern from `infection/entity/phpunit.xml`: one directory per scope, explicit file list, docblock with the measured score.

Facts that matter:
- `--with-timeouts` is mandatory; without it hung mutants are invisible.
- `tests/Ingest` is SLOW. NEVER run it with no path argument. Run single files. Every command needs `timeout -k 5 <secs>`.
- An incomplete scope looks exactly like a weak suite and manufactures false work. Before concluding anything is untested, grep ALL of tests/ for it — coverage is spread across flat test dirs, not under a matching directory name.

Steps, for each of the two sub-namespaces:
1. `grep -rl "Teleframe\\\\Ingest\\\\" tests/` and the same for Bus. Report the counts. Do not assume tests/Ingest/ is the only place.
2. Write `infection/ingest/phpunit.xml` and `infection/bus/phpunit.xml` with explicit file lists.
3. Verify green: `vendor/bin/phpunit -c infection/<name>/phpunit.xml`
4. Measure each with a config pointing at that one sub-directory, `-j4 --with-timeouts --min-msi=0 --min-covered-msi=0 --no-progress`. Run TWICE on an unchanged scope; if runs disagree, report the variance.
5. Once each, run without `--with-timeouts` and report how many extra mutants escape.

Report per namespace: covering test files with grep evidence, exact commands, full counts from the summary JSON (Total/Killed/Escaped/Timed Out/Not Covered), whether two runs agreed, the no-timeouts delta, and top escaping mutants as file:line + mutator. For the top 5 give a verdict: genuine gap, unobservable (with the argument), or untriaged. State precisely what you did not cover.

Evidence only. Never state a number you did not see in command output.

I'll start by reading `infection.json5` and the existing scope-file pattern.

Now let me build the Bus scope config first and calibrate runtime.

Bus scope green: 276 tests, 13 skips (all environmental — no authenticated Redis). Now the Ingest scope.

16 cores, 61 GB. Note: `infection/schema/` appeared at 09:54 — a concurrent lane is active; I'll use area-prefixed log names to avoid clobbering.

Bus scope config written. Run 1 of2 (with timeouts):

Measured defect: `configDir` resolves relative to **the config file's own directory**, so `infection/bus.json5` + `configDir: "infection/bus"` → `infection/infection/bus`. Fixing to a sibling-relative path:

Run 1 complete — and it surfaced the exact hazard `infection.json5` warns about. Let me read the durable summary JSON.

This is the mechanism that matters — `takingTooLong()` **skips before running**, it is not a mutant timeout. Let me check whether SKIPPED counts in the MSI denominator.

Decisive arithmetic from source: `getTestedMutantsCount() = total - skipped - ignored`, so **SKIPPED mutants leave the MSI denominator entirely**. Let me verify the no-timeouts path.

Both the calculator and the reporter read the **same** `timeoutsAsEscaped` config value. So omitting the CLI flag may not disable it — I must verify before trusting any "without timeouts" number.

Confirmed from source — `ConfigurationFactory.php:398`:

```php
return $timeoutsAsEscaped || ($schema->timeoutsAsEscaped ?? false);
```

A logical OR. The CLI flag and schema key are **not** independent; once either is true it cannot be turned off. So dropping `--with-timeouts` from a config that sets the key does **not** produce a no-timeouts run. I need a separate config.

Now Bus run 2 (unchanged scope, reproducibility check) followed by the no-timeouts run:
