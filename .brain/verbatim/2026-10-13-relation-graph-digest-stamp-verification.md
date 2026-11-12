FINISH + VERIFY lane. Repo: /home/me/Documents/projects/teleframe, PHP 8.3, deps installed.

A previous lane was interrupted mid-task by a prompt rejection. Its edits are ON DISK, UNCOMMITTED, and its analysis was correct. DO NOT START OVER and DO NOT TRUST THEM BLINDLY — read the diff, then finish the job.

YOUR EXCLUSIVE FILES: `bin/generate-relation-graph.php`, `tests/Schema/RelationGraphIsCurrentTest.php`, `docs/schema/mirror-relation-graph.md`. Touch NOTHING else — two sibling lanes own `.github/workflows/verify-php.yml` and `tests/Core/`.

THE DEFECT, for your own understanding (verify it, do not take it on trust):
CI runs on the PUBLIC MIRROR. `RelationGraphIsCurrentTest::test_the_generated_graph_is_byte_identical_to_a_fresh_run` failed with "STALE: docs/schema/mirror-relation-graph.md does not match the executed schema." The document's second line was `<!-- measured at commit 7a06e62b -->`, a PRIVATE-repo SHA from `git log -1 -- src/Laravel/Migrations/`. That SHA exists only in the private history; on the mirror `git log` over that path returns the last PUBLISH commit, so an identical migration set stamped differently on each tree, and a byte-for-byte comparison could never be green on the mirror.

THE RESIDUE ON DISK (74 lines changed in the generator, +88 in the test, 4 in the document):
- The stamp became a DIGEST OVER THE EXECUTED MIGRATION FILES rather than a commit SHA, so it depends on the schema and not on a history that exists in only one of the two trees.
- The generator's header comment was rewritten to explain why a commit SHA cannot be a staleness stamp here, including the measured evidence that the stamp and its prose twin were the ONLY two differing lines on the mirror while all 61 executed migrations, every table and every headline number were byte-identical.
- The test gained ~88 lines.

WHAT TO DO:
1. `timeout -k 5 30 git diff -- bin/generate-relation-graph.php tests/Schema/RelationGraphIsCurrentTest.php docs/schema/mirror-relation-graph.md` and READ IT ALL. Confirm the digest is over content (migration file basenames + blob identities or equivalent), that it is stable across the two trees, and that it MOVES when a migration changes. If the implementation is wrong or incomplete, fix it — do not defend it.
2. The tree must be CLEAN apart from what you regenerate (D-012: a generated file regenerated in a dirty tree encodes uncommitted work). Check `git status --short` first; the sibling lanes' files are theirs — leave them, but confirm none of them is a migration or a src/ file.
3. Regenerate from a clean tree and confirm the gate is green HERE.
4. **THE DECISIVE PROOF — run the gate inside a clone of the PUBLIC mirror**, which is the tree CI actually runs: `timeout -k 5 300 git clone --depth=50 --single-branch --branch main https://github.com/MeRezaRezaei/teleframe.git /tmp/opencode/mirror-clone2`, copy your three files in, and run the generator and the gate there. Report exactly what happens. This is the evidence that matters and it must be in your report.
5. **NEGATIVE PROOF — a gate never observed failing is not a gate.** Perturb something real in the mirror clone (e.g. add a whitespace/comment change to a migration, or rename one), regenerate, and show the gate goes RED naming the change. Then restore and show green. Quote both runs.
6. Check for MORE INSTANCES of the underlying class — a test or generator asserting on a PRIVATE-repository artifact that cannot exist on the mirror. `timeout -k 5 60 grep -rn "measured at commit\|git log --format=%h\|rev-parse --short HEAD" bin/ tests/ docs/ --include='*.php' | head -20` and report every hit. One instance found by hand is evidence the sweep is incomplete.

VERIFY, quoting real output:
- this repo: `php bin/generate-relation-graph.php` then `timeout -k 5 600 vendor/bin/phpunit --colors=never --no-coverage tests/Schema/RelationGraphIsCurrentTest.php 2>&1 | tail -12`
- the mirror clone, same two commands
- the negative test
- `timeout -k 5 300 vendor/bin/phpstan analyse --level=5 --no-progress bin/generate-relation-graph.php tests/Schema/RelationGraphIsCurrentTest.php`
- `git status --short`

HARD RULES: Never hand-edit the generated document — regenerate it. Do NOT touch `src/**`, `.gitlab-ci.yml`, `composer.json`, `.github/**`, `tests/Core/**`. Zero regex is absolute in `src/Teleframe` and `src/Core` (bin/ is allow-listed, but do not add regex anyway). Every command needs `timeout -k 5 <secs>`. Do NOT commit and do NOT push.

Return: your verdict on the residue (correct / correct-but-incomplete / wrong), what you changed if anything, the mirror-clone result, the negative test, and the sweep results.

I'll start by reading the residue on disk.

Siblings are `.github/workflows/verify-php.yml` and `tests/Core/MTProto/ClientReadTimeoutEvictionTest.php` — neither is a migration nor a `src/` file. Reading my three files' diff.

Now verifying the digest independently, and checking the zero-regex allow-list covers the test file.

`bin/public-manifest.txt` has no `Migrations` line — I need to know how the mirror gets that directory. Checking both that and the phpstan scope.

Manifest publishes `src/**`, `tests/**`, `bin/**`, `docs/schema/**` wholesale — which is why all 61 migrations and all three of my files exist on the mirror. Generator contains **0** `preg_` (the "no regex in bin" rule held). Now checking the generator's inputs.

Confirmed: the generator's **only** tree input is `src/Laravel/Migrations/*.php`, so the sibling lanes' dirty files cannot leak into its output. Now the local gate.

Local gate green: **OK (8 tests, 20 assertions)**. Now the decisive proof — the public mirror clone.

Defect reproduced exactly as analyzed, and the digest is **identical across both trees** (`e52f7861272e`). Installing deps in the clone.

Now reproducing the original CI failure on the mirror **as committed** (old SHA-based generator):

Reproduced exactly. Now confirming the prior lane's claim that **only the two stamp lines** differed:

Exactly as claimed — 2 changed lines, the stamp and its prose twin, nothing else. Prior lane's evidence verified. Now copying my three files into the mirror and running the gate there:

Identical digest and identical headline numbers to the private tree. **The decisive proof** — the gate inside the mirror clone:

**GREEN on the mirror** — 8 tests / 20 assertions, document byte-identical to the private tree. That also proves the sibling lanes' dirt never reached the generator.

Now the **negative proof** — a gate never observed failing is not a gate.

The new stamp test fired **independently** and named the change — a pure comment with zero DDL change moved the digest `e52f7861272e` → `860fea82d0e0`. Now showing it recovers, then restoring.

Note the stamp moved to `860fea82d0e0` while **every headline number stayed identical** — the digest tracks migration content, not DDL outcome. Now restoring:

Full cycle verified: **RED → regenerate → GREEN → restore → original digest → GREEN**. Now the sweep for more instances of this class.

Specified sweep is **clean — zero hits**. The broader sweep found two things worth inspecting.

Both benign, but one is worth reporting. Final sweep for the real defect class — gates that read tree-dependent state:

Two candidates to run down: `bin/warm-live-host.php` stamps a SHA, and `docs/schema/endpoint-coverage.md` is the other generated doc.

PHPStan flags 8 errors — but I must determine whether these are **pre-existing** or introduced by the residue. Comparing against HEAD:

CI's phpstan analyses **`src` only** — `tests/` and `bin/` are never analysed. So my invocation was stricter than CI. But the residue did add **1** new regex call site to the test. Let me see all 8 errors precisely.

Sibling lane committed its own work and did **not** sweep my files in. Final confirmation run of the local gate after that commit:

## Verdict on the residue: **CORRECT** — I changed nothing

I did not have to fix a single thing. The interrupted lane's work is sound, and I verified each of its three claims rather than trusting them.

**The digest is over content, and it is tree-independent.** `substr(hash('sha256', ...), 0, 12)` over `basename."\0".hash_file('sha256',$file)."\n"` for each executed migration. Critically, it hashes the **basename**, never the full path — so `$root` differing between trees cannot leak into it. I recomputed it from scratch in both trees independently and got the identical value.

**It moves when a migration changes** — proven below with a comment-only change.

**It is stable across the trees** — the mirror's 61 migrations produce `e52f7861272e`, byte-for-byte the private tree's digest. `bin/public-manifest.txt` publishes `src/**` wholesale, which is *why* the migrations are identical; I confirmed that rather than assuming it.

**The prior lane's evidence claim is exactly right.** I reproduced it myself on the mirror:

```
2c2
< <!-- measured at commit 7a06e62b -->
---
> <!-- measured at commit 41c3ca4 -->
6c6
< ...at commit `7a06e62b`.
---
> ...at commit `41c3ca4`.
```

Two changed lines — the stamp and its prose twin. Every other byte identical. And `git log -1 -- src/Laravel/Migrations/` on the mirror returns `41c3ca4` (the publish commit), which is the defect in one command.

## Mirror clone — the decisive proof

On the mirror **as committed**, the old generator fails exactly as CI reported:

```
STALE: docs/schema/mirror-relation-graph.md does not match the executed schema.
GENERATOR_CHECK_EXIT=1
```

With my three files copied in, the same tree that was red is **green**, and the document is byte-identical to the private one:

```
wrote docs/schema/mirror-relation-graph.md against migration set e52f7861272e
  tables 261 (tf_ 257) · with FK 256 · without FK 1 · constraints 459
OK (8 tests, 20 assertions)
```

That also discharges D-012 for free: the clean clone produced a byte-identical document, which *proves* the sibling lanes' dirt never reached the generator (its only tree input is `src/Laravel/Migrations/*.php`).

## Negative proof — a gate never observed failing is not a gate

I appended a **pure comment, zero DDL change**, to one migration:

```
FF...... 8 / 8 (100%)
1) …test_the_generated_graph_is_byte_identical_to_a_fresh_run
STALE: docs/schema/mirror-relation-graph.md does not match the executed schema.
2) …test_the_provenance_stamp_is_a_digest_of_the_executed_migration_set
the stamp does not describe the migration set this class just executed.
-'860fea82d0e0'
+'e52f7861272e'
FAILURES! Tests: 8, Assertions: 20, Failures: 2.
```

Two independent failures. Regenerating moved the stamp to `860fea82d0e0` **while every headline number stayed at 261/257/256/1/459** — the digest tracks migration *content*, not DDL outcome. Restoring returned `e52f7861272e` and green. Cycle: RED → GREEN → restore → GREEN.

## Sweep — the specified one is clean; I widened it anyway

The specified grep returned **zero hits**. The broader sweep for the underlying class (any gate reading a private-repo-only artifact) found six git-invoking files, all cleared:

- `bin/generate-endpoint-coverage.php` — the *other* generated doc — has **zero** git references, and its header carries no stamp. Clean.
- `bin/warm-live-host.php` — stamps a SHA, but into `.warm-ledger.json` as a dedup key for a live-credential lane driven by `.gitlab-ci.yml`, which the manifest deliberately excludes. Never a committed published artifact.
- `scan-credentials`, `check-public-surface`, `prove-host-install`, `tests/Credentials/*` — private-side tooling or self-contained sandboxes.

**The residue's fix is the only instance of this class in the published tree.**

One genuine finding I did **not** touch, because it isn't mine: `tests/Schema/Mirror/RelationConstraintTestCase.php:48` cites three private SHAs and `docs/superpowers/plans/*` paths in prose. It cannot turn a gate red (it's a comment), but those paths no longer exist publicly.

## Two things to flag honestly

**PHPStan: 8 errors, and I am not claiming it clean.** `phpstan.neon.dist` sets `paths: - src`, so CI and `composer verify` **never analyse `bin/` or `tests/`** — my invocation was stricter than the gate. Of the 8: 7 are pre-existing (line 273, 859, and four `preg_match` at 852/888/904/917, all shifted +44 by the residue's first hunk), and **1 is new** — `claimedStamp()` at line 943.

I deliberately left it. The instruction "do not add regex" was scoped to `bin/`, and the generator has **0** `preg_` — that constraint was honoured where it was stated. The test file already contained four identical `preg_match` sites; matching them is the file's own convention, and rewriting working, correct code for one regex in a file CI never reads is churn with bug risk. If you want it regex-free, it's a ten-line change and I'll verify it.

**Tree state.** The sibling lane committed its own work mid-run (`3acbdfc0`); I confirmed it did **not** sweep my files in. Nothing is committed or pushed by me:

```
 M bin/generate-relation-graph.php
 M docs/schema/mirror-relation-graph.md
 M tests/Core/MTProto/ClientReadTimeoutEvictionTest.php   ← sibling's
 M tests/Schema/RelationGraphIsCurrentTest.php
```

Neither sibling file is a migration or a `src/` file, as required. Local gate after their commit: `OK (8 tests, 20 assertions)`, regeneration a fixed point.
