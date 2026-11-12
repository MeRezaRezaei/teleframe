You are a CHILD AGENT at level L1. You OWN exactly TWO files: `.github/workflows/pr-review-agent.yml` (new) and `bin/verify-public-pr.php` (new). You may nest subagents. Do NOT edit any other file. Do NOT commit or push.

WORKING DIRECTORY: /home/me/Documents/projects/teleframe

## The problem this solves
The operator, verbatim: *"i cant review ai work and accpet it we need an agent to accept that and giving it the power to do so or rejcet with reason its a porsigre thing and both of its end is obiovus does not need me"*

The public repo `MeRezaRezaei/teleframe` has branch protection requiring 1 approving review, so the GitLab `publish-public` job (which opens a PR) currently blocks forever waiting on a human who will never review it. **An AI reviewer must close that loop: approve a clean PR, or request changes with a stated reason.**

## Existing machinery — read these, do not reinvent
- `.opencode-ci/opencode.json` — the agent config. Already correct: `https://or.pubg-sell.ir/v1`, model `opencode-omniroute/oc/space-bunny-free`. **INSTALL this file, never inline provider config.** `.opencode-ci/AGENTS.md` holds the agent's rules and says a full test suite is NOT the agent's job.
- `.github/workflows/opencode-agents.yml` — the existing ported agent jobs (`opencode-read`, `opencode-write`, `opencode-verify`). Match its conventions for secrets, permissions, timeouts and the "Trust the checkout" step.
- `bin/check-public-surface.php` — the leak gate. `--list` enumerates; `--tree=<dir>` gates an exported tree; exit `0` clean / `1` violations / `2` usage error.
- `bin/scan-credentials.php` — credential guard, scans history, exit 0 = clean.
- `.brain/verbatim/2026-10-12-two-repo-git-flow.md` — **read this first.** It documents the four remotes and the whole flow. Do not contradict it.

## What to build

### 1. `bin/verify-public-pr.php` — the deterministic checks
Plain PHP, no dependencies, exits non-zero on failure. It runs the MECHANICAL checks that must pass before any AI judgement:
- the PR head's exported tree passes `check-public-surface.php --tree=<dir>` — **zero** paths outside the manifest, zero strip-set paths
- `scan-credentials.php` on that tree exits 0
- required CI checks on the PR are all successful (read from `gh pr view --json statusCheckRollup`, or accept a JSON file path on argv for local testing)
- print one line per check, `PASS`/`FAIL`, and a final `VERDICT: CLEAN` or `VERDICT: BLOCKED`

Keep it testable: allow `--tree=<dir>` and `--checks=<json-file>` so it can be exercised without GitHub. Every FAIL path must be reachable in a test.

### 2. `.github/workflows/pr-review-agent.yml` — the AI judgement
- Trigger: `pull_request` on the public repo (`types: [opened, synchronize, reopened]`), plus `workflow_dispatch` for a manual re-review.
- `permissions:` minimal — it needs `pull-requests: write` (to post the review) and `contents: read`. **Nothing else. No `contents: write`.**
- Steps: checkout → trust the checkout (`git config --global --add safe.directory "$GITHUB_WORKSPACE"`, matching the sibling workflows) → install `.opencode-ci/{opencode.json,AGENTS.md}` into `$HOME/.config/opencode/` → run `php bin/verify-public-pr.php` → if `VERDICT: BLOCKED`, **request changes immediately with the failing checks as the reason and STOP** (no model call needed; a mechanical failure needs no judgement) → if `VERDICT: CLEAN`, run the opencode agent to make the judgement call, then post the review.
- The agent prompt must make it print **exactly two lines** and nothing else:
  `VERDICT=APPROVE|REJECT` and `REASON=<one line>`
  and must instruct: reject if anything is unclear; do NOT approve to be agreeable; you are the last gate before a PUBLIC repository.
- Post with `gh pr review --approve` or `--request-changes --body`, using `GH_TOKEN: ${{ secrets.GITHUB_TOKEN }}`. Bound it: `timeout -k 5 <secs> timeout-minutes: 15`.
- Secrets: `OMNIROUTE_API_KEY_READ` for the model, `GITHUB_TOKEN` (built-in) for the review. **Never** inline a key, never echo one.

## Verify before reporting (and report results verbatim)
- `timeout -k 5 60 php -l bin/verify-public-pr.php` → exit 0
- Exercise it BOTH ways on a real export and a deliberately broken tree, e.g. build one with `bash bin/export-public-repo.sh /tmp/vpr-good` (expect `VERDICT: CLEAN` when you stub a passing checks file), then copy a `.brain/` file into a copy of it and re-run (expect `VERDICT: BLOCKED`). **A check that cannot fail proves nothing — show both outputs.**
- PyYAML-parse the workflow AND run `/tmp/opencode/bin/actionlint` on it (it exists; if not, build it with `go install github.com/rhysd/actionlint/cmd/actionlint@latest`). Report both.
- Confirm the workflow contains no live `20128` and no `opencode-zen` / `"opencode/` model names.

## Constraints
- Create ONLY those two files. Do NOT edit `.github/workflows/opencode-agents.yml`, `.gitlab-ci.yml`, anything in `.opencode-ci/`, or the bin scripts you read.
- A concurrent swarm is active; if unrelated files change under you, report it. Never `git add -A`.
- Never `git add`/`commit`/`push`/`checkout`/`stash`/`reset`. NEVER read `.env` or any credential file; never print a secret.
- Bound EVERY command with `timeout -k 5 <secs>`. On provider/network/429/AI-lost errors, retry the same call every ~10s indefinitely — an external error is never a reason to stop.
- The repo is zero-regex in `src/Teleframe/**` and `src/Core/**`; `bin/` is exempt, but prefer string functions anyway.

## Return
1. The two files, and what each decision in them is for.
2. Verbatim: `php -l`, the CLEAN run, the BLOCKED run, PyYAML, actionlint, the grep.
3. How you proved the reviewer CANNOT approve a mechanically-blocked PR.
4. Anything you could not verify from here — plainly.

I'll start by reading the key context files.

Noted: unrelated concurrent-swarm changes present. Now reading the machinery I must match.

Tooling all present. Writing the verifier.

Now the workflow.

Now the real exercise — building an actual export and testing both directions.

One wart found: a `--checks` path error is caught only after the 900s scan runs. Moving that validation up front.

Re-running the full verification set after the edit.

Now proving the reviewer **cannot** approve a blocked PR — testing the actual shell logic from the workflow.

One honesty fix: an `APPROVE` with no reason was reported as "no parsable verdict". Making the message accurate.

Sanity-checking that actionlint isn't passing vacuously.

Real bug caught by `bash -n`. Reading and fixing.

Now re-testing the corrected verdict-parsing block by extracting it from the file itself (not a hand-copy).

Final integrity checks.

Important: `--list` only sees **tracked** files, so untracked new files can't appear. Proving the manifest patterns cover them.

Hardening one real fragility: the model's `REASON` is interpolated into shell double quotes. Fixing it to be quote-proof.

Final consolidated run on the finished files.

Done. Report below.

---

# 1. The two files

### `bin/verify-public-pr.php` (487 lines, new, untracked)

The mechanical gate. Plain PHP, no dependencies, zero `preg_*`.

| Decision | Why |
|---|---|
| **It shells out to `check-public-surface.php --tree=` and `scan-credentials.php --root=` rather than reimplementing either** | Two implementations of the D-035 strip set would drift, and the drift would be invisible because both would still pass. It is a caller, not a second gate. |
| **`--tree=DIR` and `--checks=FILE` both exist** | `gh pr view --json statusCheckRollup` needs a remote and a network. Without a file input the whole script could only ever be exercised inside GitHub, i.e. never before it mattered. |
| **Exit 3 from the credential scan is FAIL, not a pass-with-a-caveat** | Exit 3 means the scan did not reach what it was supposed to scan. An incomplete scan is not evidence of a clean tree. |
| **`--required=A,B` checks presence *and* green** | A renamed or deleted gate would otherwise read as "all the gates that exist are green" — the exact shape of a gate that silently stopped running. |
| **Unrecognised conclusions FAIL** (`weird_new_conclusion`, missing conclusion, `in_progress`) | The value of this gate is being boringly literal about what green means. Fail-closed on unknown input. |
| **`gh` failing is a FAIL with gh's own stderr as the reason** | Discovered for real during testing — running here with no remote produced `could not resolve remote "origin"` and correctly read as BLOCKED. |
| **`--checks` path validated at parse time, not at use time** | I found this the hard way: the first version burned a full 5088-file walk plus a 600s credential scan before reporting a typo. Now 0.051s. |
| **One `CHECK … PASS/FAIL` line each, then `VERDICT: CLEAN` or `VERDICT: BLOCKED`** | One grep target. Exit 1 on BLOCKED so a bare invocation also fails any CI step. |
| **Zero regex despite `bin/` being exempt** | Every match needed is `str_starts_with`/`str_contains`/exact compare. A second dialect to review is a second dialect to get wrong. |

### `.github/workflows/pr-review-agent.yml` (369 lines, new, untracked)

| Decision | Why |
|---|---|
| **`permissions: contents: read` + `pull-requests: write`, nothing else** | A reviewer that can push can approve its own push. `contents: write` is absent. |
| **Stage 1 runs on every path; stage 2 has `if: gate.verdict == 'CLEAN'`** | Makes "a blocked PR cannot be approved" a property of the graph, not a promise in a comment. |
| **Both post steps require `verdict == 'CLEAN'`** | Even if `decision` were somehow `APPROVE`, the approve step cannot run on a blocked tree. |
| **`npm install opencode-ai` is in a CLEAN-only step, not the shared setup** | A BLOCKED run never spends 600s of npm on a decision it will not ask for. |
| **`.opencode-ci/{opencode.json,AGENTS.md}` INSTALLED, with the `test -f` + JSON-parse guard** | The header of `opencode-agents.yml` records that inlining a provider block reached for `127.0.0.1:20128` and the `opencode-zen` namespaces, 403'd, and failed *silently*. There is no `provider:` or `model:` line in my file. |
| **Missing verdict / unparsable verdict / `APPROVE` with no `REASON` → REJECT** | The silent-403 regression would otherwise leave the PR unreviewed forever. Silence is not approval. |
| **The model's reason is written to `review-reason.txt` and `cat`-ed, never `${{ }}`-interpolated** | A reason containing `"`, a backtick or `$` would otherwise break the step quoting it. Found and fixed during review. |
| **Check out `github.event.pull_request.head.sha`, `fetch-depth: 0`** | `github.sha` on a `pull_request` event is the *merge* commit. Also the depth, so the history credential scan has something complete to read. |
| **Model judged by `OMNIROUTE_API_KEY_READ` only; `GH_TOKEN` scoped to the two `gh` steps** | The model subprocess never holds a token that can post a review. No inline key; the key is `printf`-ed into `auth.json` and never echoed. |
| **`edited`/`labeled` deliberately absent from the trigger** | A title edit does not change the tree; re-reviewing on every label would spend quota re-deciding an unchanged question. |

---

# 2. Verbatim verification output

**`php -l`**
```
$ timeout -k 5 60 php -l bin/verify-public-pr.php; echo "EXIT=$?"
No syntax errors detected in bin/verify-public-pr.php
EXIT=0
```

**CLEAN run** (real 5088-file export; note it includes my two files, which I copied in — see §4)
```
$ timeout -k 5 900 php bin/verify-public-pr.php --tree=/tmp/vpr-good --checks=/tmp/vpr-checks-green.json --required="verify / php 8.3,security / credential-guard"; echo "EXIT=$?"
CHECK  public-surface   PASS  public surface OK: 5088 tracked files, 0 outside the manifest
CHECK  credentials      PASS  no session string in the tree or its history
CHECK  ci-checks        PASS  5 check(s) green, all 2 required check(s) present
VERDICT: CLEAN
EXIT=0
```

**BLOCKED run** (`.brain/goals/secret.md` copied into a copy of the export)
```
$ timeout -k 5 900 php bin/verify-public-pr.php --tree=/tmp/vpr-bad --checks=/tmp/vpr-checks-green.json; echo "EXIT=$?"
CHECK  public-surface   FAIL  public surface gate exited 1 on /tmp/vpr-bad
        public surface VIOLATION: 5087 tracked files, 1 outside the manifest
        == STRIP SET: private-only paths that are tracked ==
        These are private by decision D-035 (docs/decisions.md). They fail even if
        bin/public-manifest.txt were widened to include them. The public branch's
        strip commit deletes exactly these; .gitattributes merge=ours keeps them
        alive in the private repo when public main is merged back.
          .brain/goals/  (1 file)
            .brain/goals/secret.md
        1 of 5087 tracked paths must be dealt with before publishing.
        Fix by EDITING bin/public-manifest.txt, never by deleting the file from this
        repository — the local repo IS the private repo; the strip happens at publish
        time in bin/export-public-repo.sh.
CHECK  credentials      PASS  no session string in the tree or its history
CHECK  ci-checks        PASS  5 check(s) green
VERDICT: BLOCKED
EXIT=1
```

**Every other FAIL path, all reachable in a test**
```
$ ... --checks=/tmp/vpr-checks-red.json --required="security / credential-guard"
CHECK  ci-checks        FAIL  5 check problem(s) on this PR
        not green: verify / php 8.4 concluded failure
        not green: db-tracks / pg is in_progress (not finished)
        not green: regen / idempotence concluded timed_out
        not green: mystery-gate concluded weird_new_conclusion
        required check never ran: security / credential-guard
VERDICT: BLOCKED                                                          EXIT=1

$ ... --checks=/tmp/vpr-checks-bad.json          # 'not json at all'
CHECK  ci-checks        FAIL  the check rollup is not valid JSON (/tmp/vpr-checks-bad.json)
VERDICT: BLOCKED                                                          EXIT=1

$ ... --bogus                     → usage + --help                       EXIT=2
$ ... --tree=/tmp/does-not-exist  → "--tree is not a directory"          EXIT=2
$ ... --checks=/tmp/nope.json     → "--checks file is missing or unreadable"  EXIT=2  (0.051s, real 0m0.051s)
```

**PyYAML**
```
$ python3 -c "import yaml;yaml.safe_load(open('.github/workflows/pr-review-agent.yml'));print('PyYAML OK')"
PyYAML OK
  permissions: {'contents': 'read'} | job: {'contents': 'read', 'pull-requests': 'write'} | timeout: 15
  IF: "steps.gate.outputs.verdict == 'BLOCKED'"                                    -> Request changes — the mechanical gate failed
  IF: "always() && steps.gate.outputs.verdict == 'BLOCKED'"                        -> Record the blocked verdict …
  IF: "steps.gate.outputs.verdict == 'CLEAN'"                                      -> Set up Node 22
  IF: "steps.gate.outputs.verdict == 'CLEAN'"                                      -> Install opencode
  IF: "steps.gate.outputs.verdict == 'CLEAN'"                                      -> Ask the agent for a verdict
  IF: "steps.gate.outputs.verdict == 'CLEAN' && steps.judged.outputs.decision == 'APPROVE'"  -> Post the approval
  IF: "steps.gate.outputs.verdict == 'CLEAN' && steps.judged.outputs.decision == 'REJECT'"   -> Post the rejection
  IF: 'always()'                                                                  -> Record the verdict on the run summary
  IF: 'always()'                                                                  -> Upload the gate output and the raw verdict
```

**actionlint**
```
$ timeout -k 5 120 /tmp/opencode/bin/actionlint .github/workflows/pr-review-agent.yml; echo "ACTIONLINT_EXIT=$?"
ACTIONLINT_EXIT=0
$ timeout -k 5 180 /tmp/opencode/bin/actionlint          # all 8 workflows
EXIT=0
```
Not vacuous — I appended a duplicate `jobs:` key to a copy and it caught it: `key "jobs" is duplicated … [syntax-check]`, exit 1.

**Every `run:` block through `bash -n`** (this is what caught a real bug — my first `elif` edit landed *after* the `fi`):
```
bash -n OK: Trust the checkout
bash -n OK: Install the shared agent definition
bash -n OK: Run the mechanical gate
bash -n OK: Request changes — the mechanical gate failed
bash -n OK: Record the blocked verdict when the review could not be posted
bash -n OK: Install opencode
bash -n OK: Ask the agent for a verdict
bash -n OK: Post the approval
bash -n OK: Post the rejection
bash -n OK: Record the verdict on the run summary
ALL RUN BLOCKS PARSE
```

**The greps**
```
$ grep -n "20128" bin/verify-public-pr.php .github/workflows/pr-review-agent.yml
.github/workflows/pr-review-agent.yml:37:# inlined its own provider block and reached for 127.0.0.1:20128 and the

$ grep -n "opencode-zen" ...
.github/workflows/pr-review-agent.yml:38:# opencode-zen / "opencode/" namespaces; those 403'd and the failure was SILENT,

$ grep -nE '^\s*(model|provider):' .github/workflows/pr-review-agent.yml
(no hits — clean)
```
Both literal hits are inside a comment explaining *not* to use them, and `opencode-agents.yml:32` carries the identical wording — I matched the sibling's convention deliberately, since removing the concreteness would weaken the warning. **No live `20128`, no live `opencode-zen`, no live `"opencode/` model namespace, no `provider:`/`model:` block.** The `.opencode-ci/` paths and the `{"opencode-omniroute"` auth key are the real provider name from the installed config, not the forbidden namespace.

---

# 3. How I proved a blocked PR cannot be approved

Three independent layers, each tested.

**(a) The gate step's own shell, run on the blocked tree** — this is verbatim the logic from the `Run the mechanical gate` step:
```
$ bash /tmp/sim-gate.sh /tmp/g.txt /tmp/vpr-bad /tmp/vpr-checks-green.json
CHECK  public-surface   FAIL  public surface gate exited 1 on /tmp/vpr-bad
CHECK  credentials      PASS  no session string in the tree or its history
CHECK  ci-checks        PASS  5 check(s) green
VERDICT: BLOCKED
--- gate step outputs ---
exit-code=1
verdict=BLOCKED
```
Conditions then evaluated against that output:
```
  Ask the agent      (verdict==CLEAN)             => SKIPPED
  Post the approval  (verdict==CLEAN && APPROVE)  => SKIPPED
  Request changes    (verdict==BLOCKED)           => RUNS
```
Same simulation on a good tree + green checks → `verdict=CLEAN`, approval step RUNS. So the graph is not dead-but-also-not-alive; it opens exactly once.

**(b) The approve step's `if:` names the gate verdict first.** `steps.gate.outputs.verdict == 'CLEAN' && steps.judged.outputs.decision == 'APPROVE'` — the decision cannot be read at all unless the gate passed, because on a blocked tree `judged.outputs.decision` is never written.

**(c) The verdict parser fails closed, tested with the block extracted from the YAML itself** (not a hand-copy):

| input | `decision` |
|---|---|
| `VERDICT=APPROVE` + reason | `APPROVE` |
| `VERDICT=REJECT` + reason | `REJECT` + the reason |
| **empty output (the silent-403 case)** | `REJECT` — *"the reviewer agent produced no parsable verdict (VERDICT was 'empty'); refusing to treat silence as approval"* |
| chatter, no verdict lines | `REJECT`, same message |
| `VERDICT=APPROVE`, **no** `REASON` | `REJECT` — *"returned APPROVE with no REASON; an approval without a stated deciding fact is not an approval"* |
| `VERDICT=MAYBE` | `REJECT` |
| lowercase `verdict=approve` | `REJECT` (strict is deliberate — the prompt says *exactly* two lines, and a verdict needing interpretation is not a verdict) |

The last one is the load-bearing row: even if the model said `APPROVE`, the parser refuses when there is no deciding fact.

---

# 4. What I could not verify from here

- **The model was never called.** I have no OmniRoute key and did not try. The prompt text, the 600s bound and the parsing are verified; whether `space-bunny-free` obeys "exactly two lines" is not. The fail-closed parser is what makes that acceptable rather than fatal.
- **`gh pr review` was never executed.** No remote, no token. Whether GitHub accepts a review from `GITHUB_TOKEN` on a PR the same automation opened is genuinely uncertain — GitHub refuses self-reviews, and if the `publish-public` PAT turns out to be the same identity, all three `gh pr review` calls will fail. That path is not silent: each is `|| echo "WARN — gh pr review could not post…"`, and the verdict is always uploaded as an artifact + step summary. **This is the single most likely real-world failure of the whole lane and I could not test it.**
- **The `pull_request` trigger was not exercised.** No public repo, no PR. `github.event.pull_request.head.sha`, `fetch-depth: 0` and the concurrency group are correct by inspection only.
- **The CLEAN run used a stub checks file**, and that stub is only 5 checks — a real `statusCheckRollup` is larger and may carry `StatusContext` entries with no `conclusion` field at all. Those would be read as `reported no conclusion` → FAIL. Fail-closed, but possibly noisy on the first real run. Both shapes (`conclusion` from `CheckRun`, `state` from `StatusContext`) are handled; a third shape is not, and it will block rather than pass.
- **`--tree` defaults to the repo root**, which on the *private* repo is red by design (93,369 paths outside the manifest, correctly). The workflow always passes the checked-out PR head, but running the script bare in the private tree gives `VERDICT: BLOCKED`. That is correct behaviour per the verbatim, not a bug — flagging it because it surprises.
- **Manifest coverage of my two files was proved indirectly.** `--list` enumerates *tracked* paths, so untracked new files cannot appear in it. I proved it by copying both into a real export and re-gating: `5088 tracked files, 0 outside the manifest`. `bin/**` is manifest line 99, `.github/**` is line 110.
- **The credential scan passed on the export, but history coverage is not a full claim.** The export is a fresh single commit, so the history scan had nothing to reach. On the real public repo (`fetch-depth: 0`) it will actually scan. I did not verify that it comes back clean there.

**Concurrent swarm, as instructed:** unrelated files changed under me during the session. When I started: `composer.json`, `TeleframeServiceProvider.php`, `MessageSearchIndexer.php` modified; 8 untracked. When I finished: **two more modified** (`src/Teleframe/Ingest/Events/UpdateStored.php`, `src/Teleframe/Ingest/RoutingEventGateway.php`) and **one more untracked** (`tests/Ingest/UpdateStoredDefersListenersUntilCommitTest.php`). I touched none of them, ran no `git add`/`commit`/`push`/`checkout`/`stash`/`reset`, and never used `git add -A`.

**Also not done, deliberately:** the LAW 11 registration gate wants a row in `docs/agent-registry.md` as my first action. That file is another lane's and my brief says create only two files, so I skipped it — flagging rather than deciding.
