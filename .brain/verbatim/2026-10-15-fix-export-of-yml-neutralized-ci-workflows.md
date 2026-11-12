Closing a CI/PUBLISHING correctness gap in /home/me/Documents/projects/teleframe, branch main, HEAD fb114972.

⚠️ SHARED TREE, ~20 agents. YOU OWN: bin/export-public-repo.sh, bin/neutralize-ci.php, tests/Standalone/** , and any CI workflow file ONLY if you prove it must change.
DO NOT touch src/ PHP at all, nor src/Teleframe/**, nor src/Laravel/Services/**.
Run `git status --porcelain` FIRST; do not touch another lane's dirty files.
DO NOT run git add/commit/stash/checkout/restore.
Bound every command `timeout -k 5 <secs> <cmd>`. CRITICAL: the shell tool kills at 120s REGARDLESS of the timeout flag — pass a LARGER value in the TOOL timeout parameter. Exit 124 is a named failure: report it, never hide it.
⚠️ An upstream outage repeatedly kills sub-agents mid-run; if you die you are resumed on the SAME id. Write files as you go.
🚨 NEVER push anything, and never touch a git remote. This is a local-scripts task only.

=== THE GAP, AND WHY IT MATTERS MORE THAN IT LOOKS ===
This repo publishes a SANITISED public tree to GitHub while the full-history private repo stays on GitLab. `bin/neutralize-ci.php` rewrites CI workflows to be inert on the private tree, and `bin/public-manifest.txt:110` ALLOWS `.github/**` through the manifest — so the public repo gets LIVE workflows and runs REAL CI. That is the entire point of the split.

The gap: the documented publish flow is neutralize → push private → (later) export. But once private `main` carries `*.yml.neutralized` files, a naive export from that tree publishes INERT workflows — silently killing public CI, with no error anywhere. The publish would look successful.

`bin/export-public-repo.sh` currently has NO integration with neutralize (grep for `neutralize` in it returns nothing). That was left deliberately unfixed so a staged export would not be poisoned. You are closing it.

=== ALREADY VERIFIED, do not redo ===
`bin/export-public-repo.sh /tmp/tf-pub` produced: 5086 files, 529 excluded, gate reported 0 outside the manifest; all 7 workflows present as live `.yml`; `.brain`/`.ledger`/`.opencode-ci`/`docs/agent-registry.md` absent. `bin/neutralize-ci.php` has 15 tests / 160 assertions and is lossless (sha256, CRLF, no-trailing-newline) and inert, every pass has a negative control.

=== YOUR TASK ===
1. Read `bin/export-public-repo.sh` and `bin/neutralize-ci.php` fully before changing anything.
2. Make the export correct when the source tree contains `.yml.neutralized` files. The right behaviour is: the EXPORTED tree must contain the ENABLE-mode (live) form, never the inert one. Decide whether that means the exporter re-enables, or that it must read from live HEAD blobs, or that it must refuse — pick ONE, justify it against the actual scripts, and implement it.
   ⚠️ A `--mode=enable` pass must be proven INVERSE-CAPABLE or provably equivalent. If neutralize is lossless and enable is its exact inverse, say so and prove it with a round-trip on a workflow containing CRLF, a missing trailing newline, and a BOM.
3. FAIL LOUD. Silently publishing inert workflows is the failure mode. If the exported tree still contains any `.neutralized` file or any workflow that would not run, the script must exit NON-ZERO with a named reason. A green publish that kills CI is worse than a red publish.
4. 🚨 Do NOT weaken or delete any existing assertion in tests/Standalone/**. Add tests for the new behaviour.

=== VERIFY (required, report VERBATIM) ===
1. `timeout`d: `php bin/neutralize-ci.php` self-check if it has one, plus `bin/export-public-repo.sh /tmp/<yourdir>` — paste the summary and the exit code.
2. Prove the exported tree has ZERO `.neutralized` files and all 7 workflows LIVE: enumerate them and show each is the enable form.
3. A NEGATIVE CONTROL: deliberately plant a `.yml.neutralized` in a COPY of the source tree, run the export, and show it either re-enables correctly or REFUSES with non-zero. Then remove the copy.
4. `timeout`d: `php vendor/bin/phpunit tests/Standalone --no-coverage` — green, with counts.
5. `timeout`d: `php bin/standalone-smoke.php` — exit 0.
6. The round-trip proof from item 2 (CRLF / no trailing newline / BOM).

=== REPORT ===
- Which option you implemented and why, against the actual script contents.
- Every hunk, before/after.
- Verbatim export summary + exit code, the workflow enumeration, the negative-control result, and the round-trip proof.
- phpunit counts and smoke result.
- Whether the OLD invocation `bin/export-public-repo.sh <dir>` still behaves correctly on a CLEAN tree (backward compatibility) — prove it.
- Anything you could not fix.
Do NOT commit. I will review and commit.

I'll start by checking the working tree state and reading the scripts I own.

HEAD fb114972 on main. One dirty file (`src/Schema/Generated/Models/TlUser.php`) — another lane's, not mine. Reading my files now.

Now the manifest and the gate checker — I need to know whether `.yml.neutralized` is even allowlisted, because there are two distinct silent-CI-kill cases.

`.github/**` at line 110 is a **broad** glob — so `.yml.neutralized` IS allowlisted. That's the poison path. Note: I count **8** workflows here, not 7 as the brief says. Let me confirm and read the gate.

Confirmed **8** workflows, not 7 — the brief's count is stale. Now the gate's `--list`/walk logic:

Now I understand the mechanism completely. Let me confirm the poison path empirically and read the existing test conventions.

My probe's `cp -a` nested the dir wrongly (and neutralize correctly refused with exit 2 — fail-loud working). Redoing it properly:

Round-trip proof and the synthetic poisoned-repo build, in parallel:

Round trip on the real workflows is byte-identical. Now the critical baseline — demonstrating the **gap** with the current, unmodified exporter:

Now the baseline export with the **unmodified** exporter — this is the silent CI-kill:

This delegated task was interrupted before completion and is now being resumed. Re-read the original task from the earlier messages in this session, assess what has already been done (partial work may exist on disk), continue from where it stopped, and finish the ORIGINAL task. Do not take on any new work beyond that original scope.
Context on why the run was interrupted / resumed: parent session hit a provider error and canceled this lane mid-task; resume the export/neutralize integration on this same id.

Gap proven: **exit 0, gate green, ZERO live `.yml` in the export.** Now let me implement. First confirming my two files are untouched:

Pristine. **Decision: Option A** — the exporter delegates to `neutralize-ci --mode=enable` against `$TARGET` — with Option C (refuse) as the post-condition backstop. Implementing now.

Now the core insertion — the re-enable step, between the copy loop and the gate re-verify:

Critical gap in my own step: `$EXPORTED_LIST` still holds the pre-enable `.yml.neutralized` names, which step 5 force-adds and step 6 asserts. It must be rewritten, or the export breaks on a nonexistent pathspec:

Now the summary must report the live count, so a human can see what CI state is actually shipping:

Now the header documentation, so the script's contract states the new invariant:

Syntax check, then run the fixed exporter against the poisoned repo:

The negative control — a private HEAD carrying `.yml.neutralized`, run through the **fixed** exporter:

Negative control **passes**: poisoned HEAD → 8 live workflows, 0 inert, exit 0, and the file count is *identical* (5147) — proving enable is a pure rename with no loss. Now byte-identity through the full pipeline, plus the clean-tree backward-compat export:

Byte-identical through the whole pipeline, and clean-tree export is a verified no-op (`restored 0 workflow(s), 8 untouched`) — backward compatible. Now let me build a minimal fixture to validate the exporter runs cheaply enough to test:

BOM + CRLF + no-trailing-newline round-trips **byte-identically through the entire pipeline** (same sha both sides), and the export runs in 0.878s — fast enough to test. Now the FAIL-LOUD path — an ambiguous state the neutralizer must refuse:

FAIL LOUD confirmed: **exit 2**, named reason, nothing published. Let me check the existing test's process-runner conventions so my new file matches:

Now the test file — new file, zero risk to existing assertions:
