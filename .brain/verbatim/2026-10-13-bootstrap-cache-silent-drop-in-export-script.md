BUG FIX. Repo: /home/me/Documents/projects/teleframe, PHP 8.3, deps installed.

Your exclusive files: `bin/export-public-repo.sh` and `bin/check-public-surface.php`. Touch NOTHING else.

CI is red across EVERY shard with the same error, 100+ occurrences:

```
Exception: The /__w/teleframe/teleframe/bootstrap/cache directory must be present and writable.
  at vendor/laravel/framework/src/Illuminate/Foundation/PackageManifest.php:179
```

ROOT CAUSE — already diagnosed, confirm each link in the chain yourself before fixing:

1. The private repo HAS the directory. `bootstrap/cache/.gitignore` is TRACKED (`git ls-files bootstrap/` → prints it) and its content is the standard Laravel sentinel:
       *
       !.gitignore
2. The gate PUBLISHES it. `php bin/check-public-surface.php --list | grep '^bootstrap/'` prints exactly `bootstrap/cache/.gitignore`, because `bin/public-manifest.txt:88` allowlists `bootstrap/**`.
3. The exporter COPIES it. `bin/export-public-repo.sh:106-116` loops the gate's list and does `git show "HEAD:$path" > "$TARGET/$path"`, so the file lands in the exported tree.
4. **AND THEN `git add -A` THROWS IT AWAY.** The root `.gitignore` IS published (it is in the tree), and `.gitignore:19` contains:
       # orchestral/testbench boots a Laravel app rooted here and requires this cache dir
       bootstrap/cache/
   `bin/export-public-repo.sh` ends with `git init -q -b main` then `git add -A`. **`git add` honours .gitignore**, so the sentinel — the only reason the directory exists at all — is excluded from the publish commit.

PROOF of the current wrong state (do this first):
   `timeout -k 5 90 gh api "repos/MeRezaRezaei/teleframe/git/trees/ed417005?recursive=1" --jq '.tree[].path' | grep '^bootstrap'`
   → expect NO output. The public repo has no `bootstrap/` at all, despite the gate listing it.

THE DEFECT, named: the gate says "published", the exporter says "exported", and `git add` drops the path with nothing reporting it. That is a silent-loss defect of exactly the class this repository exists to hunt — a path that is allowlisted, exported, counted in the summary, and then absent from the commit that is actually pushed. The `EXCLUDED=$((TOTAL - EXPORTED))` counter at line 124 cannot see it, because it counts `git ls-files` against the loop's counter, not what the commit actually contains.

FIX IT. Choose the approach yourself and justify it in one line, then implement:
- (a) make the exporter guarantee every gate-listed path reaches the commit (`git add -f` over PUBLIC_LIST, or equivalent), and/or
- (b) add a POST-CONDITION: after committing, assert every path in PUBLIC_LIST is present in the export commit's tree, and fail loudly naming any that is not.

**Prefer doing (b) as well as (a).** The gate's job is to answer "is the public surface clean"; it currently cannot answer "did everything we promised to publish actually get published". A missing path in a public mirror is not a leak — it is a build that cannot run. Both directions matter.

ALSO CHECK, and report what you find:
- Does `bin/check-public-surface.php --tree=` catch this? It should not, and understanding why is part of the answer.
- `.gitlab-ci.yml` compares the public branch against the private tree with `git ls-tree` (around lines 520-580). Does its comparison see a PUBLISHED-but-ABSENT path? If it cannot, say so — the mirror job reported "exported 5112" and "public surface OK: 5112 tracked files, 0 outside the manifest" while the published tree lacked this path, so something in that chain is blind.

VERIFY, quoting real output:
- `bash bin/export-public-repo.sh /tmp/opencode/export-check` (bounded)
- then prove the sentinel survives: `ls -la /tmp/opencode/export-check/bootstrap/cache/` and `git -C /tmp/opencode/export-check ls-files bootstrap/`
- `php bin/check-public-surface.php --tree=/tmp/opencode/export-check`
- `timeout -k 5 300 vendor/bin/phpstan analyse --level=5 --no-progress bin/` if phpstan covers bin
- and confirm you did NOT change what the gate publishes beyond the fix: `php bin/check-public-surface.php --list | wc -l` before and after

HARD RULES: Never hand-edit @generated artifacts. Do NOT touch src/**, tests/**, composer.json, .github/** — a sibling lane owns src/Teleframe/Backup and MUST NOT be interfered with. Every command needs `timeout -k 5 <secs>`. Do NOT push to GitHub yourself — the mirror does that. Do NOT commit.

Return: the four links in the causal chain each confirmed with its command, the approach you chose and why (1 line), the before/after published-path count, and per-command exit code + last 3 lines.

I'll start by confirming the proof state and each link in the chain before touching anything.

Link 1 confirmed. Public tree at `ed417005` has **no** `bootstrap/` at all. Now links 2 and 3.

Links 1 and 2 confirmed. Now the exporter and the manifest's published status of the root `.gitignore`.

Chain links3 and 4 are visible in the script. Let me confirm the root `.gitignore` is itself published, and reproduce the loss empirically.

`.gitignore` is published, baseline = **5112** paths. Now the empirical reproduction of link 4.

Smoking gun reproduced: file present in the working tree, **absent from the commit**, with `check-ignore` naming `.gitignore:19` exactly. Let me capture what the exporter *claimed* and read the gate.

`--tree` walks the filesystem (`walkTree`, line 238-266) — the file *is* on disk, so the gate sees all 5112. Now the GitLab mirror comparison.

Chain fully confirmed. Both the `--tree` gate and the GitLab `ls-tree` awk are driven by the *actual* published tree, so a manifest-listed path that never arrives produces no record and fires no branch. Now the fix.

Now the summary block — `SKIPPED` is computed at line ~121 but never printed, another computed-then-discarded value in the same class.

Now the verification sequence.

Tool-level120s cap hit (the script itself is bounded by `timeout 300`). Re-running with a larger tool budget and timing it.

The assertion passed — only a summary variable I referenced but never defined. Adding it.

Already correct. Re-running the full export.

`exported 5112` / `in the commit 5112` — was 5111. Now proving the sentinel survives and re-gating.

The sentinel reaches the commit with correct content. Now the negative test — an assertion that never fires is worthless, so let me prove step6 actually catches the regression.

Broken commit reproduced exactly (5111, sentinel absent) and the step-6 pipeline names precisely `bootstrap/cache/.gitignore`. Now proving the real script's **loud failure** fires, using a throwaway copy with `-f` removed.

Negative test fires (exit 2, loud) — but it named *everything* as missing, which means `COMMITTED_LIST` came back empty. That's a bug in my assertion. Investigating.

Commit exists with 5111 files, yet the script counted 5112 missing — so `COMMITTED_LIST` was empty inside the run. Reproducing the exact step-6 pipeline.

`comm` reported "input is not in sorted order" — that warning is the tell. Let me check whether the negative run emitted it.

No `comm` warnings, yet5112 reported missing. Let me faithfully reconstruct the exact inputs and run the identical snippet.

Decisive experiment — testing whether the locale collation is the culprit.

`LC_ALL=C` gives the same result, so it's not collation — and comm claims even `AGENTS.md` is missing, which is impossible if records matched. Checking the raw bytes.

Both start byte-identically and records match, yet comm claims all missing. Testing `comm` itself with identical inputs.

Found it: this box uses **uutils coreutils 0.10.0** (the Rust rewrite), and its `comm -z` is broken — a near-identical pair reports *everything* missing, while identical files report 0. Testing alternatives.

Root cause of my own bug found: **uutils `comm -z` and `grep -z` are both broken here** — they report the entire set missing on any difference. Newline-delimited `comm` is correct (reports exactly 1). Rewriting the assertion to use the working, well-trodden path.

The `-f` add consumed that list with `--pathspec-file-nul`, which no longer matches. Fixing both.

Now re-running both the positive and negative tests with the corrected assertion.

Positive path clean. Now the negative test with the corrected assertion — it must name **exactly one** path.

Negative test now names **exactly one** path and exits 2. Remaining verification.

phpstan reports 161 errors on `bin/` — but I changed zero PHP files, so these must be pre-existing. Confirming.

161 errors with **and** without my change — pre-existing baseline; `check-public-surface.php` has zero. Confirming the blast radius.

Only `bin/export-public-repo.sh` is mine — the other three are the sibling lane's in-flight `Backup` work, untouched by me. Final review of my diff.

Fix is complete and verified.

## The four links, each confirmed

| # | Link | Command | Result |
|---|---|---|---|
| 1 | Private repo **has** it | `git ls-files bootstrap/` | `bootstrap/cache/.gitignore` (exit 0); content is the Laravel sentinel `*` / `!.gitignore` |
| 2 | Gate **publishes** it | `php bin/check-public-surface.php --list \| grep '^bootstrap/'` | `bootstrap/cache/.gitignore` (exit 0); driver is `bin/public-manifest.txt:88` = `bootstrap/**`. The root `.gitignore` is also published (`--list \| grep -x .gitignore` → `.gitignore`) |
| 3 | Exporter **copies** it | `export-public-repo.sh:106-116` `git show "HEAD:$path" > "$TARGET/$path"` | Confirmed in the repro: `ls -la …/bootstrap/cache/` showed the 14-byte file **in the exported working tree** |
| 4 | `git add -A` **throws it away** | `git check-ignore -v bootstrap/cache/.gitignore` | `.gitignore:19:bootstrap/cache/	bootstrap/cache/.gitignore` — and `git ls-files bootstrap/` in the same repo returned **empty**. Git does not descend into an ignored *directory*, so the tracked sentinel inside it vanished. |

Public tree at `ed417005` had no `bootstrap/` at all (`gh api … --jq '.tree[].path' | grep '^bootstrap'` → no output, exit 1). The pre-fix export printed `exported: 5112` and `public surface OK: 5112 tracked files` while the commit held **5111**.

## Approach

Force-add the promised set with `-f`, then assert completeness against the commit's own tree — because `.gitignore` is itself published, the publish must not negotiate with it, and a counter that only ever counts *copies* cannot see a path lost at *commit* time.

## Both questions you asked me to check

- **`--tree=` does not catch it.** `--tree` is a `scandir` walk (`walkTree`, `check-public-surface.php:238-266`) — in that mode the gate never reads git at all. The file *was* on disk, so it counted 5112 and passed. It is a leak-direction check; a missing path is not a leak, so no leak detector will ever see it.
- **`.gitlab-ci.yml` cannot see it either.** Both awk blocks are driven by `/tmp/teleframe-public-tree.txt` (lines 534, 651) as the input stream, and every predicate (`not in published` → REMOVED, `not in priv` → DRIFT, sha/mode) is evaluated on a path *already present* in the published tree. A manifest-listed path absent from that tree yields no record and fires no branch. There is no predicate of the form "in the manifest list but missing from public" anywhere. That is exactly why the job could report `exported 5112` and `0 outside the manifest` while the tree shipped 5111. **I did not edit `.gitlab-ci.yml`** (not my file) — the fix is upstream of it in the exporter, so it cannot recur.

## Verification

| Command | Exit | Last lines |
|---|---|---|
| `bash -n bin/export-public-repo.sh` | 0 | — |
| `bash bin/export-public-repo.sh /tmp/opencode/export-check` | **0** (208s) | `exported : 5112 files` / `in the commit : 5112 files` / `excluded : 543` / `not committed : 0` |
| `ls -la …/bootstrap/cache/` | 0 | `-rw-r--r-- 1 me me 14 … .gitignore` |
| `git -C … ls-files bootstrap/` | 0 | `bootstrap/cache/.gitignore` |
| `git -C … show HEAD:bootstrap/cache/.gitignore` | 0 | `*` / `!.gitignore` |
| `php bin/check-public-surface.php --tree=…` | 0 | `public surface OK: 5112 tracked files, 0 outside the manifest` |
| `php bin/check-public-surface.php --list \| wc -l` | 0 | `5112` — unchanged from baseline; `git diff --stat -- bin/check-public-surface.php` is empty, the gate is untouched |
| `vendor/bin/phpstan analyse --level=5 bin/` | 1 | `Found 161 errors` — **identical with my change stashed**, i.e. pre-existing baseline; `check-public-surface.php` has 0 of them |

**Before/after published-path count:** gate `--list` **5112 → 5112** (unchanged, as required). In the commit: **5111 → 5112**, i.e. `bootstrap/cache/.gitignore` recovered.

Two things worth flagging:

1. **I ran a negative test rather than trusting a green one.** With `-f` removed via a throwaway copy, the script exits 2 and names **exactly** `bootstrap/cache/.gitignore`. My first version of the assertion passed that test *badly* — it named all 5112 paths. The cause: this box has **uutils coreutils 0.10.0**, whose `comm -z` and `grep -z` are broken — given two files differing by one record they report the entire set missing. Newline-delimited `comm -23` is correct and matches what `.gitlab-ci.yml` already assumes. That reasoning is recorded in the code comment, because the next person will reach for `-z` too.
2. **I also made `SKIPPED` visible.** It was computed at line ~121 and never printed — a published path absent from private HEAD is silently not published, the same silent-loss class. It is reported, not fatal (an uncommitted new file is a normal transient state).

`git status` shows my change confined to `bin/export-public-repo.sh`; the other three modified files are the sibling lane's in-flight `Backup` work, which I did not touch. Nothing committed, nothing pushed.
