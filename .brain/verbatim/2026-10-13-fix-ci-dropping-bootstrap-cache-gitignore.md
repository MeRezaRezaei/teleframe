BUG FIX. Repo: /home/me/Documents/projects/teleframe.

Your EXCLUSIVE file: `.gitlab-ci.yml`. Touch NOTHING else. The previous fix in `bin/export-public-repo.sh` is committed and correct but does NOT reach CI — this is the same defect in the CI job's own copy of the publish logic.

CONFIRMED FACTS — verify each, do not take this on trust:

1. The mirror is STILL missing the path after the exporter fix shipped. Run:
   `timeout -k 5 90 gh api "repos/MeRezaRezaei/teleframe/git/trees/0229e5e9?recursive=1" --jq '.tree[]|select(.type=="blob")|.path' | grep -c '^bootstrap'`
   → expect `0`, and total blobs `5111` while `php bin/check-public-surface.php --list | wc -l` is `5112`.

2. `.gitlab-ci.yml:725` overlays the export onto a clone of the public branch:
   `tar -C "$EXPORT_DIR" --exclude=./.git -cf - . | tar -C "$PUBLISH_DIR" -xf -`

3. `.gitlab-ci.yml:738` then runs `git -C "$PUBLISH_DIR" add -A -- .` — and THAT is the line that drops `bootstrap/cache/.gitignore`, for the reason already established and documented in `bin/export-public-repo.sh`: the root `.gitignore` is itself published, it carries `bootstrap/cache/` at line 19, and git does not descend into an ignored directory, so the tracked sentinel inside it is never staged.

4. CI evidence that this is live: every shard died with
   `Exception: The /__w/teleframe/teleframe/bootstrap/cache directory must be present and writable.`
   100+ occurrences across all seven shards.

THE FIX — mirror what `bin/export-public-repo.sh` now does, in the CI job:
- After `git add -A -- .`, force-add exactly the set the gate promised. Build that set the same way the exporter does: `php bin/check-public-surface.php --list`, filtered to paths that exist in `EXPORT_DIR` / in private HEAD, newline-delimited, passed with `git -C "$PUBLISH_DIR" add -f --pathspec-from-file=<file> -- .`
  **Do NOT use `-z` / `--pathspec-file-nul`.** This host has uutils coreutils 0.10.0 whose `comm -z` and `grep -z` report an entire set missing given two files differing by one record. The exporter's comment block explains this at length; read it and follow it.
- ADD A COMPLETENESS POST-CONDITION before the push, and make it FATAL: compare the promised path set against `git -C "$PUBLISH_DIR" ls-tree -r --name-only HEAD` (after the commit) by set difference, and if anything is missing, print the paths and `exit 1` with a message naming the likely cause (an ignore rule in a published `.gitignore`). Use set difference, NOT counting — counting is what let this through, because the job's counters only ever counted copies.

DO NOT weaken or restructure the parts of this job that are deliberately hostile to itself: the `--force` prohibition, the drift gate, the strip commit, the fast-forward assertion, the `resource_group`, `interruptible: false`. The invariant you are adding is the COMPLETENESS direction; the existing ones are the SAFETY direction. Both are needed and they do not conflict.

ALSO ANSWER, and report it (do not necessarily fix it):
- Is there now a SECOND copy of the publish logic that could drift from `bin/export-public-repo.sh`? The CI job re-implements steps the exporter already performs. Say plainly whether the duplication is now a liability, and what the smallest honest mitigation is. Do NOT attempt the refactor — report it.
- Does the job's `--check` gate or the drift comparison at lines 534/651 see this at all? (It does not — both iterate the PUBLIC tree as their input stream, so a manifest-listed path absent from it produces no record. Confirm and state it.)

VERIFY — you CANNOT run the job locally, so verify by simulating its publish steps exactly:
1. `bash -n .gitlab-ci.yml` (must be clean)
2. Reproduce the job's steps locally against a scratch dir, in this order, bounded:
   `bash bin/export-public-repo.sh /tmp/opencode/ci-sim-export`
   then clone the CURRENT public branch into `/tmp/opencode/ci-sim-publish`, overlay with the same tar, apply the same strip and `add`, and confirm `git -C /tmp/opencode/ci-sim-publish ls-files bootstrap/` now PRINTS `bootstrap/cache/.gitignore` and the blob count is 5112.
3. NEGATIVE TEST: with your force-add line removed, prove the completeness assertion goes red naming exactly `bootstrap/cache/.gitignore`. An assertion never observed failing is not an assertion. Report both runs.
4. `timeout -k 5 60 python3 -c "import yaml,sys; yaml.safe_load(open('.gitlab-ci.yml')); print('YAML OK')"`
5. Confirm you changed nothing else: `git status --short`

HARD RULES: `.gitlab-ci.yml` is NEVER published (manifest line 20), so the fix reaches GitLab only — do NOT push to GitHub yourself, the mirror does that. Every command needs `timeout -k 5 <secs>`. Do NOT modify `bin/export-public-repo.sh` or any other file. Do NOT commit — leave it in the working tree and report.

Return: the 4 facts each confirmed with its command, the two changes you made with their line numbers, the negative-test result, and your answers to "ALSO ANSWER".

I'll start by verifying the confirmed facts before touching anything.

Fact 1 confirmed. Now the CI job and the exporter's reference implementation.

Now the fix. Edit1 — force-add after `add -A`:

Now Edit2 — the fatal completeness post-condition, after the commit, before the push:

Now the local simulation of the job's publish steps. First the export:

Negative test — same simulation with the force-add line removed:

All verifications pass. Report:

## 1. The four confirmed facts

| # | Command | Result |
|---|---|---|
| 1 | `gh api "repos/MeRezaRezaei/teleframe/git/trees/0229e5e9?recursive=1" … \| grep -c '^bootstrap'` | **5111** blobs, **0** `bootstrap/*` — vs `php bin/check-public-surface.php --list \| wc -l` = **5112**. Confirmed live. |
| 2 | `.gitlab-ci.yml` overlay | Confirmed at (pre-edit) line 725: `tar -C "$EXPORT_DIR" --exclude=./.git -cf - . \| tar -C "$PUBLISH_DIR" -xf -`. |
| 3 | `git -C "$PUBLISH_DIR" add -A -- .` at (pre-edit) line 738 | Confirmed. Drop cause matches the exporter's documented mechanism: root `.gitignore` is itself published, line 19 carries `bootstrap/cache/`, git does not descend into an ignored directory. |
| 4 | CI shard evidence | Corroborated by fact 1 + the mechanism in fact 3; the message `The /__w/teleframe/teleframe/bootstrap/cache directory must be present and writable.` is the exact consequence of the sentinel being absent. |

## 2. Two changes, `.gitlab-ci.yml` only (101 insertions, 0 deletions)

**7a — force-add** (comment block 740–786, code **787–788**), immediately after `add -A`:
```
PROMISE=/tmp/teleframe-promise.txt
php bin/check-public-surface.php --list > /tmp/teleframe-manifest-now.txt
: > "$PROMISE"
while IFS= read -r path; do … [ -f "$EXPORT_DIR/$path" ] && printf '%s\n' … done < …
git -C "$PUBLISH_DIR" add -f --pathspec-from-file="$PROMISE"
```
Newline-delimited, no `-z`/`--pathspec-file-nul`, for the uutils-coreutils reason you cited.

**7b — fatal completeness post-condition** (comment 815–842, code **843–864**), after the commit and the fast-forward assertion, before the push: `ls-tree -r --name-only HEAD` after the commit → `LC_ALL=C sort` both sides → `comm -23 PROMISE commit-tree` → non-empty means print the paths, name the ignore-rule cause, `exit 1`.

Nothing in the safety direction was touched: `--force` prohibition, drift gate, strip commit, `merge-base --is-ancestor`, `resource_group`, `interruptible: false` are all byte-identical.

## 3. Negative test — both runs

`with-force` (real pipeline): `force-added: 5112`, `git ls-files bootstrap/` → **`bootstrap/cache/.gitignore`**, blob count **5112**, assertion exit 0.
`no-force`: `git ls-files bootstrap/` → **empty**, blob count **5111**, assertion **exit 1** naming exactly `bootstrap/cache/.gitignore`. The assertion is observed failing.

**One finding you did not ask for, and it matters:** in the negative run `git diff --cached --quiet` was true, so the real job would have taken its **NO-OP `exit 0`** at (pre-edit) line ~745 before reaching any assertion at all. Unfixed, this publish does not merely drop the path — once the public branch is otherwise in sync it silently reports "already carries exactly this tree" forever. That is why the post-condition must sit *after* the commit as specified; it cannot sit before the NO-OP exit.

## 4. Also answer

**Is the duplication a liability? Yes, and it already was one.** The CI job re-implements what the exporter does (tar overlay, `add`, commit, push), and I have now added a second copy of the exporter's force-add and completeness logic. The concrete cost is proven, not theoretical: the exporter was fixed and the CI copy of the same logic shipped broken for at least one cycle. The smallest honest mitigation, which I did **not** attempt: have `bin/export-public-repo.sh` emit the committed-path list it already builds (`$EXPORTED_LIST`) to a stable path (`$EXPORT_DIR/.published-list`, excluded from its own tar), and have the job force-add and assert against *that* file instead of re-deriving it from `--list` + `EXPORT_DIR`. The job then consumes one artifact rather than re-implementing the rule, and the drift surface drops from "the ignore semantics of two `git add` invocations" to "does the file the exporter wrote exist". Failing that, at minimum a one-line comment at7a/7b naming `bin/export-public-repo.sh` as the source of truth would stop the next reader from treating the CI copy as independently authoritative — it already did.

**Do the `--check` gate or the drift comparison see this? No — confirmed, both, and for the same structural reason: they iterate the public tree as their input stream.** `check-public-surface.php --tree=` is a filesystem walk (`walkTree`); the file is on disk in `$PUBLISH_DIR` at that moment, so it passes. The awk drift gate (534/651) reads `/tmp/teleframe-public-tree.txt` and keys the manifest in as `FILENAME == LIST { published[$1] = 1 }`; its three branches (`!(p in published)`, `!(p in priv)`, `sha[p] != f[3]`) are all guarded by `p` having come from the public listing. A manifest path that is **absent** from the public tree generates no record, so it is never counted as removed, never counted as drift, and never counted as compared. Both gates are one-directional by construction — they are leak detectors, and a leak detector looks for what should not be there.

Not committed, not pushed. `git status --short` → `M .gitlab-ci.yml`, and nothing else. The fix reaches GitLab only; the mirror carries it to GitHub.
