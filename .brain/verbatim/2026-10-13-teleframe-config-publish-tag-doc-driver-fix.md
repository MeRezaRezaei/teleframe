S5 — stop the docs prescribing a config value that throws, and add an umbrella config publish tag. Repo: /home/me/Documents/projects/teleframe, PHP 8.3.

**YOU OWN EXCLUSIVELY:** `docs/schema/capability-method-matrix.md`, `src/Laravel/Providers/TeleframeServiceProvider.php` (ONLY the publish-tag block, ~lines 879-887), `bin/prove-host-install.php`, and any NEW test file you add. Other lanes own `DaemonCommand.php`, `IngestConsumer.php`, `src/Laravel/config/store-backup.php`, `NoShowWatchdog.php`, `StoreBackupServiceProvider.php`. Do NOT commit.

**READ FIRST:** `.brain/plans/2026-10-13-v2-end-to-end.md` section S5, and the operator's rule in `.brain/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md`: the package "converts telegram into a permanent backup storage **with ftp or rsync or s3 api the s3 is good**".

**TWO FRICTIONS, both measured.**

**1. The doc's only escape hatch throws.** `docs/schema/capability-method-matrix.md:383` is an **actionable instruction**: *"**Set `teleframe.backup.driver` to `s3`/`ftp`/`rsync`** — this makes V1.3's Telegram-independent half usable immediately and dodges V1.2's impossible chain entirely."* But `src/Laravel/Providers/TeleframeServiceProvider.php:468` accepts **only `memory|telegram|s3`**. Two of the three prescribed values throw `RuntimeException` at bind time. **An operator following the documented recovery path gets a hard crash.**

Also advertising ftp/rsync as working drivers at `:110`, `:134`, `:261`. Measured: `grep -rliE "rsync|\bftp\b|sftp" src/` returns **zero** — the only `src/` hit is the verbatim quoted inside a docblock at `src/Laravel/Store/S3DurableVault.php:14`. `README.md`, `composer.json`, `src/Laravel/config/teleframe.php` and `.github/` are clean — the false advertising is confined to that one doc.

**Fix:** remove or correct the ftp/rsync claims everywhere they appear as available. **Do NOT implement ftp/rsync** — that is a product decision that does not block v2, and the operator named s3 as the good one. Add a one-line note at each corrected location saying the transport was never implemented, so a future reader does not re-add it. Verify with the same grep that no doc still tells a host to set a driver value the provider rejects.

**2. Six config files, three publish tags, no umbrella.** The provider publishes **3** tags (`~879-887`) but there are **6** config files. A host that publishes only the obvious `teleframe-config` tag is **silently missing four configs** — no error, no warning, just defaults it never asked for. Measured: **215 distinct `teleframe.*` keys are genuinely read across `src/`**, so the friction is the publish surface, not the keys.

**Fix:** add ONE umbrella tag (suggest `teleframe-config`) that publishes every config file, and keep the existing per-file tags working. Then make `bin/prove-host-install.php` **assert the count** — that publishing the umbrella yields all N config files, and that no config file is unreferenced by any tag. **A gate that has never been observed failing is not a gate: prove it bites** by temporarily removing one file from the umbrella and showing the assertion goes red, then restore.

**HARD RULES**
- Never add an entry to silence a finding. Never delete a test to pass. `markTestSkipped` BANNED.
- `docs/schema/capability-method-matrix.md` is a **generated-adjacent measured document** — check whether a generator owns it before hand-editing: `timeout -k 5 30 grep -rn "capability-method-matrix" bin/ src/ | head`. If a generator owns it, fix the GENERATOR, not the output.
- Every command needs `timeout -k 5 <secs>`; your bash tool has its OWN 120s default.
- Never run the full suite. `vendor/bin/phpunit --no-coverage <one file>` only.
- `php -l` and `vendor/bin/pint --test` on everything you touch.

**RETURN:** (1) every doc location corrected, with file:line and the replacement wording; (2) the proof that no doc still prescribes a driver the provider rejects, with the grep output; (3) the umbrella tag design, the N you measured, and how `prove-host-install.php` now asserts it; (4) the poison test — paste the red output when a file was removed from the umbrella, then the green after restore; (5) whether `capability-method-matrix.md` is generated, and what you did about that.

I'll start by reading the plan and the verbatim rule, then measure the current state.

No generator owns that doc — safe to hand-edit. Reading the plan section and operator rule.

Now measuring: config file inventory, all doc claims, and the prove script.

Config dir has 5 files but the brief says 6 — let me find the sixth and scope the ftp/rsync grep to real text files.

Brief said 6 config files; I measure 5. Let me find the sixth — likely published by another provider.

Now the real picture: **5** config files, each published by a *different* provider (not 6, and not all from TeleframeServiceProvider). Let me read the prove script.

Now reading the doc's four claim sites.

Confirming what `teleframe.backup.driver` actually accepts in shipped config.

Now I have the full picture. Let me verify the Laravel publish-group API before designing the gate.

Now checking what's available for a fast in-process publish-map computation (needed for both the test and the poison proof).

Testbench is available — I can assert the real publish map. Let me check `config/app.php` and confirm the exact N.

Measured **N=5**, not 6 — and the 3 tags at 879-887 include only *one* config file. Let me confirm the provider's structure before editing.

Full picture measured. Now making the provider change (umbrella tag).

Full picture measured. Now the provider change — one umbrella tag covering all **5** config files.

`php -l` clean; the 3 LSP diagnostics are the stale-autoload noise AGENTS.md documents (`$this->app['config']`), untouched by my edit. Now the gate.

Now adding the publish-surface probe inside the host.

Now the assertions in phase 3.

I dropped that check's body by accident — restoring it, now driven by the single source of truth instead of a duplicated literal.

Now the two new umbrella checks, inserted after the per-tag check.

Now updating the friction list — it currently tells hosts there is no umbrella tag, which my change makes false.

Now the doc corrections — the four claim sites.

I dropped a real fact (the 4-GiB chunk note) — restoring it.

Now the two remaining prose sites (`:134` and `:261`).

Now the proof grep: no doc may still prescribe a driver the provider rejects.

Three remaining mentions are all now "never implemented" notes. Now the fast, network-free test. Checking an existing Testbench test for the pattern.

Path bug — `dirname(__DIR__, 2)` lands on `tests/`, needs 3.

4/4 green. Now the poison test — proving the gate actually bites. Poison A: remove a file from the umbrella.

Poison A bites — and correctly the *unreferenced* test stayed green (that file still has its own provider tag), proving the two assertions are independent. Restoring, then Poison B for the second assertion.

Poison B: a config file on disk that no tag publishes.

Both bite. Removing the poison file and confirming green.

Green after restore. Now checking I haven't broken the existing gate-guard test, and verifying the provider diff.

Other lanes' files appear in that diff (concurrent lanes) — mine are the 3 owned files plus the new test. Running pint and checking whether the host gate is runnable here.

pint passes. But `composer` is not on PATH — let me check whether it exists elsewhere before declaring the host gate unrunnable.

composer exists at `/usr/local/bin` — just not on my shell's PATH. The host gate *is* runnable. Launching it in the background (LAW 2 — never block a terminal on long verification).

Running. While it builds, the definitive driver-claim proof and the doc diff.

Fixing my proof script (README.md isn't a directory) and re-running.

Proof passes: 41 markdown files, 3 `backup.driver` lines, none naming a rejected driver. The host gate is now running my new checks — waiting for it.

The gate caught a **real bug in my own probe**: I used `array_values($paths)` (target paths) where I needed `array_keys($paths)` (source paths), so `store-backup.php` never matched its `config/teleframe/store/backup.php` target. Fixing.

Now the poison test on the **real host gate** itself: remove a file from the umbrella, run, observe red.

Poison test on the real host gate: **RED**, naming the exact missing file. And the `array_keys` fix made the *unreferenced* check correctly green again (the file still has its own provider tag) — confirming both assertions are independent. One honesty wart to fix first: the friction list claims "this run proved all 5 land" even on a failing run.

Restoring the umbrella line and running the final green gate.

Waiting without touching the tree — the gate snapshots `git status` and would report a false dirty-repo if I edit during the run.

Full **PASS** on the real host gate. Final verification sweep.

All green, nothing committed. Final confirmation on the generated-doc question and the exact corrected line numbers.

S5 complete. Everything green, nothing committed.

## 1. Doc locations corrected

All in `docs/schema/capability-method-matrix.md` (the only doc advertising them — `README.md`, `composer.json`, `src/Laravel/config/`, `.github/` were already clean):

| file:line | was | now |
|---|---|---|
| `:110` | `V1.2 — … (ftp / rsync / s3, recorded as "4-GiB chunks")` | `(verbatim names ftp / rsync / s3; **only s3 is implemented**, recorded as "4-GiB chunks")` |
| `:134` | `V1.2's s3/ftp/rsync *other* drivers do not touch Telegram…` | `V1.2's \`s3\` driver does not touch Telegram at all…` |
| `:261-262` | `**Refuted** as to the non-Telegram drivers: \`ftp\`/\`rsync\`/\`s3\`…` | `**Refuted** as to the \`s3\` driver…` + note `ftp`/`rsync` *were never implemented and are not drivers — do not read them into this row* |
| `:384-390` | **Set `teleframe.backup.driver` to `s3`/**`ftp`/**`rsync`** (the actionable instruction) | **Set … to `s3`****, accepted set `memory\|telegram\|s3`, anything else throws `RuntimeException` (`TeleframeServiceProvider.php:468`)**, plus the never-implemented note |

Every corrected site carries the "never implemented, don't re-advertise" note. I did **not** implement ftp/rsync — plan line 376 and the verbatim ("with ftp or rsync or s3 api **the s3 is good**") both say removal discharges it.

**One correction to your brief:** I preserved the "4-GiB chunks" parenthetical at `:110`. My first edit dropped it as noise; the V1.3 table cross-references it, so I restored it rather than lose a measured fact.

## 2. Proof no doc prescribes a rejected driver

```
$ grep -n 'unknown backup driver' src/Laravel/Providers/TeleframeServiceProvider.php
468: ... expected memory|telegram|s3.

markdown files scanned: 41
lines that configure backup.driver: 3
PASS — no doc line pairs backup.driver with a driver the provider rejects (memory|telegram|s3)
```
The 3 remaining `docs/` mentions are all explicitly *"never implemented"* notes.

⚠️ **Adjacent finding I did NOT fix (not my file):** `docs/usage/integration.md:286` documents `backup.driver` as *"telegram … or memory"* — it **omits `s3`**, which *is* valid. Under-claim, not a rejected-driver prescription, so it fails no gate — but it is a lie of omission in the host-facing install doc. Flagging for whoever owns it.

## 3. Umbrella design, N, and the assertion

**N = 5, not 6.** Measured `ls src/Laravel/config/` = `app, notify, passport, store-backup, teleframe`. Two corrections to the brief's framing:
- The 3 tags at `879-887` include only **one** config file (`teleframe-config`); the other two are a blade view and a stub.
- The 5 config files are published by **5 different providers**, none of them all from `TeleframeServiceProvider`. So the tag is genuinely shared-state and the umbrella had to name files owned by four other providers.

Design: `TeleframeServiceProvider` registers **all 5** under the existing `teleframe-config` tag. Per-file tags are untouched and still asserted. Because Laravel publish groups are global, no other provider file had to change — so I stayed inside my ownership boundary.

Two assertions in `prove-host-install.php`, plus `EXPECTED_CONFIG_FILES` which also replaced a duplicated literal in the boot check (that duplication is what let the lists drift before):

- **`publishing the umbrella tag lands ALL 5 config files`** — deletes every target, publishes the tag **once**, all 5 must land.
- **`no config file is unreferenced by any publish tag`** — globs `src/Laravel/config/*.php` from disk, unions every publish group the host booted, fails on any orphan.

New `tests/Laravel/Support/ConfigPublishSurfaceTest.php` runs the same invariants in0.1s without a host, so CI catches drift without the network.

## 4. Poison tests

Fast test, file removed from umbrella:
```
1) ...test_the_umbrella_tag_publishes_every_config_file
the umbrella tag "teleframe-config" does not publish: store-backup.php — a host publishing
only this tag would silently get defaults for them
Tests: 4, Assertions: 13, Failures: 1.
```
Fast test, orphan file added: **2 failures** (both assertions red). Restore → `OK (4 tests, 14 assertions)`.

Real host gate, file removed from umbrella — **red**:
```
✗ publishing the umbrella tag "teleframe-config" lands ALL 5 config files
✓ no config file is unreferenced by any publish tag
✗ the host still boots with the published config in place
  ✗ the umbrella tag "teleframe-config" did NOT land 1 of 5 config files — missing: config/teleframe/store/backup.php
RESULT: FAIL
```
Restored → **17/17 ✓, `RESULT: PASS`**.

Note the *unreferenced* check correctly stayed green in that run — the file still has its own provider tag. The two assertions are independent, not duplicates.

**The gate caught a real bug in my own code.** My first host run went red with `✗ no config file is unreferenced...: store-backup.php` — I had written `array_values($paths)` (host *target* paths) where the check needed `array_keys($paths)` (source paths), so `store-backup.php` never matched its `config/teleframe/store/backup.php` target. Fixed, with a comment naming the trap. My fast test used `array_keys` correctly, which is why it went green and only the host gate saw it.

## 5. Generated?

**No.** `grep -rn "capability-method-matrix" bin/ src/ .github/ composer.json` → zero hits, and no `@generated`/`DO NOT EDIT` marker in the file. Hand-maintained, so I edited the output directly (no generator to fix).

## Gates run
`php -l` on all touched files · `pint --test` passed · `phpstan --level=5 src/Laravel` → **No errors** · `phpunit` on my test + `HostInstallGateTest` → 13 tests / 77 assertions OK · `standalone-smoke` ✓ · `scan-credentials` → PASS. The 3 LSP diagnostics on the provider are the stale-autoload noise AGENTS.md documents (`$this->app['config']`), untouched by my edit.

Two notes: `composer` is at `/usr/local/bin` but **not on the default `PATH`** — the host gate exits 2 without `export PATH="/usr/local/bin:$PATH"`, which may be worth knowing. And `docs/usage/host-install.md` carries the committed copy of the friction list, whose item 2 still says *"there is no umbrella tag"* — now false. It's not my file, so I left it; it needs the same edit.
