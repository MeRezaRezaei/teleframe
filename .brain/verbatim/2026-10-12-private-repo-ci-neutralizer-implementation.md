You are a CHILD AGENT at level L1. You OWN exactly TWO new files: `bin/neutralize-ci.php` and `tests/Standalone/NeutralizeCiGateTest.php`. You may nest subagents. Do NOT edit any other file. Do NOT commit or push.

WORKING DIRECTORY: /home/me/Documents/projects/teleframe

## The goal
The operator is splitting one repo into two on GitHub:
- `teleframe-private` (PRIVATE) — long-term storage of EVERYTHING, including `.brain/`, `.ledger/`, `.opencode-ci/`. Its GitHub Actions must NEVER run. But the workflow files themselves must stay tracked, so the CI definition is part of the record.
- `teleframe` (PUBLIC) — a separate repo fed only by the sanitized export (`bin/export-public-repo.sh` + `bin/public-manifest.txt` + `bin/check-public-surface.php`). Its Actions DO run.

`.github/**` is already allowed by the manifest (`bin/public-manifest.txt:110`), so the export already carries the real workflows to the public repo. Your job is the missing half: a tool that makes the private repo's workflows inert **without** damaging what the export publishes.

## The design constraint that decides everything
The exporter must publish the REAL, uncommented workflows. Therefore **you must not create a second copy of a workflow anywhere, and you must not hand-edit the tracked files** — a second source of truth is how the exporter and the gate drift apart, which is exactly the failure this repo already has a name for (see `bin/check-public-surface.php` header). So: **the neutralizer is a build step applied to the private repo's tree at push time, and it is fully reversible.**

`bin/neutralize-ci.php` must:
- take a target directory (default: repo root) and a MODE
- `--mode=disable` rewrite every `.github/workflows/*.yml` and `*.yaml` in place so that GitHub cannot run them, while keeping the original bytes recoverable
- `--mode=enable` restore them byte-identically to the originals
- be idempotent (running disable twice = same result; running enable on an un-disabled tree = no-op, exit 0)
- exit non-zero on any input it cannot handle, never silently skip
- NEVER touch files outside `.github/workflows/`
- never print file contents (they may embed names); report counts and paths only

**Decide the disable mechanism yourself, but these two properties are mandatory:**
1. **Lossless.** After `--mode=enable`, every file is byte-identical to before `--mode=disable`. Prove it, don't assert it.
2. **Inert to GitHub.** Use whichever mechanism is genuinely inert and self-describing. My recommendation, which you may override with a stated reason: rename each file to `*.yml.neutralized` (GitHub only reads `.yml`/`.yaml`), AND prepend a marker comment naming the tool and the command to reverse it. Renaming is better than commenting every line because commenting is lossy and easy to half-undo. Confirm by reasoning that `.yml.neutralized` cannot be picked up by GitHub Actions, and state that reasoning in the file header.

## Tests
`tests/Standalone/NeutralizeCiGateTest.php` must cover at least:
- disable → enable round-trip is byte-identical on a fixture tree with several workflows
- disable twice is idempotent
- enable on a clean tree is a no-op, exit 0
- a file that is neither `.yml` nor `.yaml` in that directory is untouched
- anything OUTSIDE `.github/workflows/` is untouched
- the resulting tree contains no file GitHub would execute as a workflow (assert on the final names/extensions)
Use the repo's existing test style. Look at `tests/Standalone/HostInstallGateTest.php` and `tests/Concerns/ShardPartitionTest.php` for conventions, and check `phpunit.xml` / `composer.json` for how tests are registered. **Every test that asserts a pass must also have a negative control proving the assertion can fail.**

## Verify before reporting
- `timeout -k 5 300 vendor/bin/phpunit tests/Standalone/NeutralizeCiGateTest.php` → exit 0. Report verbatim.
- `timeout -k 5 300 php bin/neutralize-ci.php --mode=disable --dir=<fixture> && timeout -k 5 300 php bin/neutralize-ci.php --mode=enable --dir=<fixture>` round-trip proven byte-identical. Report the command you used to prove it.
- `timeout -k 5 300 php bin/neutralize-ci.php --mode=enable --dir=<repo root>` on the REAL repo must be a clean no-op and exit 0 — the tracked workflows must be untouched right now. Verify and report.
- `timeout -k 5 60 php -l bin/neutralize-ci.php`

## Constraints
- Create ONLY those two files. Do NOT edit `.github/workflows/**`, `bin/export-public-repo.sh`, `bin/check-public-surface.php`, `bin/public-manifest.txt`, `.gitlab-ci.yml`, or any existing test.
- A concurrent swarm is active in this tree. If you see unrelated files changing under you, report it rather than chasing it. Never `git add -A`.
- Never `git add`, `git commit`, `git push`, `git checkout`, `git stash`, `git reset`.
- NEVER read `.env` or any credential file; never print a secret; never contact Telegram.
- Bound EVERY command with `timeout -k 5 <secs>`. On provider/network/429/AI-lost errors: retry the same call every ~10s indefinitely; an external error is never a reason to stop.
- This repo is strictly zero-regex in `src/Teleframe/**` and `src/Core/**` — but `bin/` is exempt. Still prefer string functions.

## Return
1. The disable mechanism you chose and the one-line reasoning that GitHub cannot execute it.
2. How losslessness is guaranteed and how you proved it (the actual command).
3. Verbatim phpunit output, and the real-repo no-op check result.
4. Anything you could not verify, stated plainly.

I'll start by exploring the repo conventions before writing anything.

A concurrent swarm is active (unrelated dirty files). Let me read the conventions I must match.

`tests/Standalone` is already registered — no phpunit edit needed. Now the test conventions:

Now I have everything I need. Writing the tool:

`const MARKER = implode(...)` is not a legal constant expression in PHP. Fixing:

The sed rewrote a string literal inside the marker array. Fixing that and the docblock:

The LSP root cause is `scanDirectory`'s docblock: it says `list<string>` but returns an associative array, so foreach keys infer as `int`.

Let me smoke-test the tool by hand before writing tests.

Bug found: extension comparison included the dot but `substr` returned the dot-stripped form. Fixing:

Path round-trip works. Now a real byte-level proof:

Round-trip is byte-identical including CRLF and no-trailing-newline files. Now the test suite:

Four real findings — two wrong test fixtures, one over-specified assertion, and one genuine gap in the tool (it printed counts but never paths, which the brief asks for). Fixing the tool first:

Three are wrong test fixtures, one is a real gap: the tool never reports paths, which the brief requires. Fixing the tool to report paths:

Now fixing the three wrong test fixtures — they didn't construct the states they claimed:

The `both.yml` and `half.yml` fixtures didn't construct the states they claimed. Rewriting that test to derive real marker bytes from the tool itself:

PHPUnit requires each data set to be an array. Fixing the provider shape:

15/15 green. Now the important part — proving the suite can actually go red. I'll mutate the tool in four ways and confirm tests fail:

Mutations 1, 3, 4 were vacuous — my sed didn't apply (grep confirmed 0 for mutation 1), and mutation 4 only changed a printed count. Redoing properly with verification that each mutation lands:

All five mutations are caught, including the subtle CRLF normalization. Now the required verification battery:

All green. Now checking whether my new test breaks the existing shard-partition gate (a total-partition gate would need the new test registered in shards — and I may not edit that file):

Shard partition still total (exit 0), phpstan only analyses `src`. Final verbatim capture:

`--list` returned 0 matches — I need to confirm whether my test is genuinely covered by a shard or silently uncovered:

`tests/Standalone` is owned by shard-3, so my test is covered by the existing shard config with no edit needed. Confirming the runner agrees:

The shard runner ignores `--filter` and runs the whole shard (1209 tests) — too slow to wait on here. The partition gate already proved coverage arithmetically, so I'll verify directly:

All 15 tests are collected by `tests/Standalone`, which shard-3 owns — so CI will run them with no shard-config edit (which I was not permitted to make anyway).

Done. Both files created, nothing else touched, nothing staged.

## 1. Disable mechanism

**Rename `*.yml` → `*.yml.neutralized`, plus a prepended marker comment.**

I kept your recommendation. The one-line reasoning, stated in the file header: **GitHub Actions discovers workflows by listing `.github/workflows/` and reading only entries whose name ends in `.yml` or `.yaml` — `security.yml.neutralized` ends in `.neutralized`, so Actions never opens it, never parses it, and dispatches nothing from it.**

Renaming beats commenting every line for a reason worth naming: commenting leaves a *live* file whose inertness depends on YAML comment semantics — one uncommented `on:` re-arms the repo, a block scalar can swallow a `#`, and undo is lossy (a commented line has lost its original indentation/quoting). A rename is inert by filename alone, which is the one property a reviewer can check at a glance, and it's exactly reversible because nothing was *rewritten* — only renamed.

## 2. Losslessness, and how I proved it

`enable` drops exactly `strlen($marker)` bytes from the front and restores the name. No other byte is read, written, trimmed, re-encoded, or normalized.

The proof command:

```bash
cp -a "$W" "$B"                      # pristine baseline copy
php bin/neutralize-ci.php --mode=disable --dir="$W"
php bin/neutralize-ci.php --mode=enable  --dir="$W"
diff -r "$B" "$W"                    # → exit 0
```

Fixtures deliberately include the two traps a naive implementation gets wrong: `gamma.yml` with **no trailing newline** and `delta.yaml` with **CRLF** endings. `diff -r` exit 0 on all four.

## 3. Verbatim results

```
PHPUnit 12.5.35 by Sebastian Bergmann and contributors.

Runtime:       PHP 8.3.33
Configuration: /home/me/Documents/projects/teleframe/phpunit.xml.dist

............... 15 / 15 (100%)

Time: 00:03.454, Memory: 32.50 MB

OK (15 tests, 160 assertions)
phpunit exit=0
```

Real-repo no-op check:

```
neutralize-ci: restored 0 workflow(s), 7 untouched
exit=0
REAL REPO UNTOUCHED          # sha256 of all 7 workflows identical before/after
git status --porcelain .github/workflows → (empty)
```

`php -l` on both files: no syntax errors, exit 0.

Full `tests/Standalone` suite: **OK (60 tests, 349 assertions)** — no regression.

**Mutation-tested, not just asserted.** I broke the tool five ways and confirmed the suite goes red, then restored it:

| Mutation | Result |
|---|---|
| restore drops last byte | 3 failures |
| CRLF→LF normalization on restore | 1 failure |
| leave live file beside neutralized one (not inert) | 10 failures |
| refuse the second disable (idempotence) | 14 failures |
| touch a `.yml` outside the workflows dir | 1 failure |

Restored → green. Worth flagging: my first mutation pass was **vacuous** — sed didn't match and I reported on a run that changed nothing. I caught it by grepping that the mutation had landed, and redid the pass with assertions in the mutator.

## 4. What I could not verify, plainly

- **Inertness against a real GitHub runner.** The claim is about GitHub's *documented* discovery rule, tested as a property of final filenames. I did not push to a repo and observe zero runs.
- **The marker is not load-bearing for inertness** — it's documentation. If someone hand-renames a workflow back to `.yml` without stripping the marker, the tool **refuses** on the next run (half-undone state) rather than silently repairing. Tested, but that's a design decision worth your review: it trades a silent auto-repair for a loud stop.
- **A subdirectory inside `.github/workflows/` makes the tool exit 1.** GitHub doesn't read subdirectories, so it's already inert, and I chose fail-loud over fail-quiet per your "never silently skip". Your real workflows dir has none, so this doesn't bite today — but if you'd rather it ignored them, that's a one-line change.
- **`bin/run-phpunit-shard.php` ignores `--filter`** and runs the entire shard (1209 tests); it exceeded my 120s bound, so I verified coverage via `phpunit --list-tests` (15/15 collected under `tests/Standalone`) plus `verify-shard-partition.php` exit 0 instead. `tests/Standalone` is owned by shard-3, so CI picks these up with **no shard-config edit** — which matters, since that file was outside my write-set.
- **Concurrent swarm observed, not chased.** Unrelated dirty files present throughout (`composer.json`, `ReindexSearchCommand.php`, `a.txt`, `f.txt`, `schema/schema`, etc.). I staged/committed nothing. `git status --porcelain bin/ tests/Standalone/` shows exactly my two untracked files.
