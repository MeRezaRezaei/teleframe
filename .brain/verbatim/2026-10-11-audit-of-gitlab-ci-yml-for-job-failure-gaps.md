You are an L3 read-only audit lane. Repo: /home/me/Documents/projects/teleframe (PHP, composer, GitLab CI).

YOUR SCOPE (only this file): .gitlab-ci.yml — 45373 bytes, ~780 lines. Read it ALL, in chunks with the read tool's offset/limit.

ABSOLUTE RULES — violating any is a failure:
- NEVER edit/create/stage/commit/revert/stash/checkout any file. NEVER write to disk. Read-only.
- NEVER run migrations, never `php artisan teleframe:*`, never touch a DB, never trigger a pipeline, never push, never call `glab` to create anything.
- Bound EVERY command: `timeout -k 5 <secs> <cmd>` with 10-40s. Exit 124 is a named failure to report, never silently retried.

CONTEXT ALREADY ESTABLISHED (extend, don't repeat): repo requires laravel/framework ^13.0 (resolved 13.31.0); composer.lock is gitignored. GitHub Actions is the primary CI; GitLab is used only to separate the private repo from the public one — it is NOT a gate (per repo AGENTS.md). So a GitLab CI defect is lower severity than an equivalent GitHub Actions defect, but still a real finding if the file claims to be a gate. State that severity honestly.

HUNT, in priority order:
1. A JOB THAT CANNOT FAIL. For EVERY job and script line in this file: can it pass while the thing it guards is broken? Hunt specifically:
   - `.gitlab-ci.yml:240-241` and `:491-492` — `apt-get clean || true` and `rm -rf /var/lib/apt/lists/* || true`. Benign cleanup, or masking?
   - `.gitlab-ci.yml:319` — a comment says something "had been hiding it behind `|| true`". Find what it refers to and whether the fix is real.
   - `.gitlab-ci.yml:412-425` — `docker-php-ext-install bcmath gmp zip pdo_pgsql sockets intl >/dev/null || true`. THE COMMENT ITSELF SAYS this `|| true` "REMAINS and is still wrong on its own: it masks a failed extension". Verify that reading of the file. Which extensions does the test suite / code hard-require such that a silently-failed `bcmath`, `gmp`, or `intl` makes tests pass vacuously or fail confusingly? Check `composer.json`'s `require`/`suggest` and `phpunit.xml.dist` for extension requirements.
   - `.gitlab-ci.yml:553` `| tee warm-decision.txt`, `:708` `} | tee verifier-report.txt`, `:746` `| tee -a verifier-report.txt`. CRITICAL: in POSIX shell a pipeline's exit status is that of its LAST command, so `something | tee file` returns tee's 0 EVEN IF `something` failed. Verify each of these three: what is the left-hand side, does its failure get lost, and is there a `set -e` / `set -o pipefail` earlier in the same script block that would save it? Report per-instance.
   - `allow_failure: true`, `when: always`, `retry:` masking, jobs with no `needs:`/`dependencies:` that should have them, `rules:`/`only:` conditions that can make a job silently not run.
2. GITHUB-ACTIONS-ONLY COVERAGE: which of these jobs duplicate a GitHub Actions job, and which exist ONLY here? A gate that exists only in GitLab and is not a required check is documentation, not a gate.
3. SECRETS: every `CI_` variable / `$SECRET` / masked variable reference. Any secret in a global or job-level `variables:` block visible to every script line? Any secret passed to a step running untrusted/fork code? Note GitLab's model differs from GitHub's — forked MRs get NO secrets by default too, so confirm rather than assume.
4. IMAGE/CACHE PINNING: is the build image pinned to a mutable tag (e.g. `php:8.3-fpm`, `composer:latest`) or a digest? Is there a `cache:` key that could serve a poisoned dependency artifact across branches (a cache key that does NOT include the lockfile or a branch/commit discriminator is a real supply-chain finding)? Check whether `composer.lock` being gitignored means CI resolves unpinned versions every run — that is a MAJOR supply-chain finding if true: quote composer.json and the install command.

METHOD — CRITICAL:
- This file is DENSELY commented with prose that argues its own safety, and at least one comment openly admits a defect is still present ("`|| true` REMAINS and is still wrong on its own"). Quote those comments and treat them as author claims to be verified, not as evidence. Where a comment admits a defect, that admission IS your finding — quote it exactly.
- Quote the exact line with file:line for every finding.
- Per finding: severity, file:line, defect, the CONCRETE failure it permits (specific scenario), confidence PLUS your best attempt at refuting it. If you cannot construct a concrete failing scenario, drop it or mark low. REFUTE YOURSELF after each.

RETURN: numbered findings (severity, file:line, defect, concrete failure, confidence + refutation), then a table of every job: name, what it runs, what can fail it, whether a GitHub Actions job duplicates it, whether it is a required check. Then "RULES OUT".

I'll start by reading the file in full, in chunks.

File fully read (754 lines). Now verifying the claims against the repo.

Now verifying the critical claims — pipefail semantics, and the `|| true` consequence.

Now verifying the pipefail question empirically against the runner binary.

Verifying the remaining claims: extension requirements, and the "duplicated package name" reference at :319.

Verifying one last claim — the `:319` "duplicated package name removed" reference.

Verifying the last claims — the `WARM_SCHEDULE` variable and `CI_JOB_TOKEN` handling.

Read all 754 lines. Verified claims against the repo (composer.json, `.gitignore`, git history, the installed `gitlab-runner` binary). Findings below.

---

# FINDINGS

### F1 — `opencode-write` is structurally incapable of failing: its producer is `when: never` — **HIGH (structural), LOW effective**

`.gitlab-ci.yml:556-594` defines the job whose header (`:448-452`) says it is *"a second agent WRITES — runs the warm lane and commits the ledger entry it produced."*

The producing lane, `warm-live-host`, is `rules: - when: never` at `:404-405`. It can never run. Therefore `.warm-ledger.json` is never produced, and `opencode-write`'s `else` branch always executes:

```yaml
592:      else
593:        echo "no .warm-ledger.json produced — the lane did not run, so nothing is recorded"
594:      fi
```

Every path through the script exits 0. The job is **green while doing nothing**, and its green is indistinguishable from a successful ledger commit.

**Concrete failure:** the operator flips `OPENCODE_AGENT`, `OPENCODE_ALLOW_PIPELINE`, `OPENCODE_PUSH` to `true`, expecting the documented "five gates, one pair that does the work." Every pipeline goes green. The operator concludes the warm layer is functioning. It has never executed a single line of its intended body, and no log line distinguishes "recorded the ledger" from "did absolutely nothing."

**Confidence: high.** **Refutation attempt:** could the ledger pre-exist? `TF_WARM_LEDGER` is `$CI_PROJECT_DIR/.warm-ledger.json` (`:388`), and the comment at `:386-388` says *"Committed, so a wiped runner cannot forget."* If a ledger file were committed to the repo, the `if [ -f ]` branch would fire. I checked: the file is not in the tree and no commit in the file's 8-entry history introduced it. So the branch is reachable only in principle. **The defect stands** — and the same comment is itself wrong about the ledger being committed. Mitigating: all three switches are off by default.

---

### F2 — No lockfile + `composer install` = unpinned dependency resolution on every run; the cache key degrades to a cross-branch shared key — **HIGH within this file**

Two facts I verified:

```
.gitignore:5:composer.lock
$ git ls-files --error-unmatch composer.lock
error: pathspec 'composer.lock' did not match any file(s) known to git
$ ls -la composer.lock   →  exists locally (462447 bytes), untracked
```

The lockfile exists on disk but **is not in the repository**. The install command is:

```yaml
440:    - composer install --no-interaction --prefer-dist
```

`composer install` with no lockfile does not install pinned versions — it performs a full dependency resolution against the current registry state, exactly as `composer update` would. Every run resolves a *different* dependency graph.

The cache key is written as though a lockfile existed:

```yaml
144:  key:
145:    files:
146:      - composer.lock
147:    prefix: "teleframe"
```

`files:` on a non-existent, gitignored path resolves to nothing, so GitLab falls back to the **static** `prefix`. The file admits this at `:135-139`:

> `This repository is a LIBRARY and .gitignore excludes composer.lock, so the `files:` list resolves to nothing today and GitLab falls back to the static `prefix` — one shared, project-namespaced directory for every branch. That is the intended outcome.`

The first sentence is an accurate diagnosis. **"That is the intended outcome" is the defect.** It converts an accident into policy without addressing what the accident costs.

**Concrete failure:** `laravel/framework: ^13.0`. A new 13.x is published upstream containing a malicious `post-install` script or a compromised dist. The next `composer install` on any branch resolves to it, with no lockfile checksum to reject it, and it executes in the job that holds a live Telegram session. The branch-shared cache amplifies this: a topic-branch job writes `~/.composer/cache/`, and the default-branch job restores that same directory — so a version resolved on an untrusted branch is served to the trusted one with no cross-branch discriminator in the key.

**Confidence: high** on the mechanism (verified by `git ls-files` and `.gitignore`). **Refutation attempt:** `scan-credentials.php` runs at `:439` before the install and would catch a leaked session — but that guard scans the *repository tree*, not fetched vendor code, and does not run at all if the install itself is the attack. The runner is self-hosted and the repo is private, so "untrusted branch" means "contributor with push access," which lowers likelihood but not severity — that is exactly the population an insider or a stolen token targets. **Not refuted.**

*Severity note:* this exact pattern is replicated in all four GitHub Actions workflows (`verify-php.yml:310,514,693`, `db-tracks.yml:355,649`, `regen-gates.yml:323,649`), where it *is* a gate. The GitLab copy is the non-gate shadow of a HIGH finding that lives on the GitHub side.

---

### F3 — Remote installer piped into `php` inside the one job that holds a live Telegram session — **MEDIUM**

```yaml
427:    - curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer --quiet
```

No checksum, no signature verification, no version pin. The `php` process inherits the full job environment, which for this job includes `TELEGRAM_USER_SESSION`, `TELEGRAM_API_ID`, `TELEGRAM_API_HASH` — injected by the `warm-live` environment at `:377-378` and *not* unset anywhere in this job (unlike `opencode-verify`, which unsets them at `:690`).

**Concrete failure:** the installer endpoint, a CDN edge, or a MITM on the runner's network serves modified PHP. It executes with the session in its environment and can exfiltrate it. This is precisely the failure the file's own header at `:294-303` says must never happen:

> `A session that can reach a hosted runner is the exact failure `bin/scan-credentials.php` exists to prevent`

The guard at `:439` runs *after* line 427 and scans the tree, not the process environment.

**Confidence: medium-high.** **Refutation attempt:** the file's threat model (`:294-303`) scopes the danger to *public* GitHub-hosted runners, treating a self-hosted runner as trustworthy. Under that model a compromised installer is out of scope. I rate it MEDIUM rather than HIGH for exactly that reason — but the threat model is inconsistent, because the same file treats a baremetal runner as untrustworthy for a *different* reason at `:472-478` (an unsigned Debian repo took down pipeline #923). **The runner is already modelled as hostile; the installer fetch is inconsistent with that model.**

---

### F4 — `npm install --global opencode-ai` unpinned, in a job that holds the write token — **MEDIUM**

```yaml
502:    - npm install --global opencode-ai
```

No `@version`. No lockfile. Installs `latest` from the public npm registry. This line lives in `.opencode-agent` (`:461-506`), which `opencode-write` inherits via `extends:` (`:557`) and `!reference` (`:567`). `opencode-write` is the job that **requires** `OMNIROUTE_API_KEY` and `GITLAB_TOKEN` to be present (`:569-572`), and it pushes to `main` (`:590`).

**Concrete failure:** the `opencode-ai` package is compromised or its maintainer account is phished. Every pipeline that enables the agent layer installs the attacker's code in a job holding a GitLab write token, one line before the isolation proof at `:569` even runs.

**Confidence: medium.** **Refutation attempt:** all three switches default off, so this requires deliberate enablement. Also, `npm install --global` running before the isolation check is a sequencing smell, not a bypass — the isolation check at `:569` verifies *environment variables*, not installed code, and would report "writer scope OK" while attacker code sits in `/usr/local/lib/node_modules`. **Not refuted**; the isolation proof is environment-scoped and would not catch this.

---

### F5 — The LLM read credential is written to a fixed, shared path on a runner shared with six other projects — **MEDIUM**

```yaml
470:    - export HOME=/tmp/.opencode-home && mkdir -p "$HOME"
547:      printf '{"opencode-omniroute":{"type":"api","key":"%s"}}\n' "${OMNIROUTE_API_KEY_READ:-}" > "$HOME/.local/share/opencode/auth.json"
```

`/tmp/.opencode-home` is a **constant path**, not per-job. The file's own header at `:165-169` states the runner is *"shared with six other projects."*

**Concrete failure:** any job on that baremetal runner — including a job belonging to one of the other six projects, running under a different CI user — can `cat /tmp/.opencode-home/.local/share/opencode/auth.json` between this job's `before_script` and runner cleanup, and exfiltrate the read-scoped model key. Nothing removes the file; no `after_script` exists.

**Confidence: medium-high.** **Refutation attempt:** if the runner uses Docker isolation, `/tmp` is per-container and the finding collapses to LOW. The jobs declare `tags: ["pubg-sell"]` (`:463`) — a **custom tag**, which typically denotes a shell executor on shared baremetal, consistent with the "six other projects" claim at `:167`. I cannot verify the executor type from this repo. **Stated conditionally: HIGH if shell executor, LOW if Docker.** The header's own claim about a shared runner is the best evidence available.

---

### F6 — `needs: []` does the opposite of what the comment claims, for two jobs — **MEDIUM**

```yaml
520:  needs: []          # opencode-read
656:  needs: []          # opencode-verify
```

The comment at `:654-655` states the intent:

> `# NOT `needs: []`-free: no needs at all, so it starts after every cold stage has had its chance, red or green.`

**`needs: []` means the job starts immediately, ignoring stage ordering entirely.** It does not defer a job until prior stages have run — that is what *omitting* `needs` does. `needs: []` is the explicit opt-out from `stage:` sequencing.

The stage comment at `:82-84` repeats the same error: *"`live` comes last so `opencode-verify` … is created only after every other job has had its chance."*

**Concrete failure:** `opencode-verify`'s entire purpose is producing an accurate diagnosis of a red pipeline (`:729-739`: *"WHAT FAILED — the job name and the exact error line"*). With `needs: []` it starts as soon as *one* job fails, concurrently with jobs that are still running and may themselves fail moments later. It reads `/tmp/jobs.json` (`:715-717`) mid-flight, reports one failure, and uploads an artifact with `when: always` (`:751`). The human who reads that report is handed an **incomplete failure list presented as authoritative** — the exact "relying on CI outputs" failure the owner rejected at `:599-601`.

**Confidence: high** on the semantics. **Refutation attempt:** `when: on_failure` (`:659`, repeated in the rule at `:670`) does gate execution on a failure having occurred, which partially compensates — the job will not run on a green pipeline. But "a failure has occurred" ≠ "all jobs have finished"; the ordering guarantee the comment relies on does not exist. `opencode-read` (`:520`) has no such gate at all and will run in parallel with `publish-public`. **Not refuted.**

---

### F7 — `git push origin HEAD:main` with no branch guard — **MEDIUM**

```yaml
564:    - if: '$OPENCODE_AGENT == "true" && $OPENCODE_ALLOW_PIPELINE == "true" && $OPENCODE_PUSH == "true"'
...
590:          git push origin HEAD:main
```

`opencode-write`'s rules check three variables and nothing else. There is **no `$CI_COMMIT_BRANCH == $CI_DEFAULT_BRANCH` guard** — unlike `publish-public`, which correctly has one at `:226`.

**Concrete failure:** a topic branch carrying one commit ahead of `main` triggers a pipeline with the switches on. `opencode-write` runs, and `git push origin HEAD:main` attempts to land the topic commit directly on `main`, bypassing merge-request review entirely. The branch guard that protects `publish-public` (and the comment at `:223-225` explaining *why* it exists: *"a topic branch producing an export that a person then publishes by hand is how a topic branch overwrites main"*) is simply absent from the job that writes to `main`.

**Confidence: medium.** **Refutation attempt:** a protected-branch rule on `main` would reject the push — likely, and it is the reason I rate this MEDIUM rather than HIGH. But the job's own design already *deletes* that protection at `:568-572` by requiring `GITLAB_TOKEN` in scope, and the file's own stated architecture is that this job is the one place a write credential exists (`:560`). Relying on an undeclared server-side setting while the job holds a token that can bypass it is a real gap. All switches default off.

---

### F8 — The `|| true` on `docker-php-ext-install`: the author's own admission, with the impact **narrower than the comment claims** — **LOW-MEDIUM**

The comment admits the defect outright, at `:421-424`:

> `# `|| true` REMAINS and is still wrong on its own: it masks a failed extension build`
> `# exactly like the missing one. Kept for now because removing it is a`
> `# behaviour change to a live-credential lane that cannot be tested without a`
> `# real session — see docs/decisions.md D-035, "named, not fixed".`

And commit `ff1e3052` confirms it in its own message: *"The `|| true` remains and is still wrong on its own."*

```yaml
425:    - docker-php-ext-install bcmath gmp zip pdo_pgsql sockets intl >/dev/null || true
```

**Which extensions are hard-required?** I verified against `composer.json:25-39`:

| Extension | In `require`? | Consequence of silent failure |
|---|---|---|
| `bcmath` | **yes** (`:27`) | `composer install` fails on platform requirement |
| `gmp` | **yes** (`:30`) | `composer install` fails on platform requirement |
| `intl` | **yes** (`:32`) | `composer install` fails on platform requirement |
| `zip` | no | silent — no platform requirement |
| `pdo_pgsql` | no | silent |
| `sockets` | no | silent |

**I must refute the framing in the task brief here.** The hypothesis was that a silently-failed `bcmath`/`gmp`/`intl` makes tests **pass vacuously**. That is wrong: `composer install` at `:440` enforces platform requirements, so a missing `bcmath` produces a **red** job, not a green one. The `|| true` does not hide the failure — it **relabels** it.

**Concrete failure (accurate form):** `docker-php-ext-install` fails on `libgmp-dev`/`libicu-dev` (a missing build dep, a compile error, a disk-full). `|| true` swallows it. `composer install` then dies with `requires ext-gmp * -> it is missing from your system` — an error that reads as a **dependency problem**, sending the operator to debug `composer.json` instead of the apt layer. This is precisely what commit `ff1e3052` says happened *"for months."* The job is **fail-closed but misdiagnosing**, which is the correct severity. `zip`/`pdo_pgsql`/`sockets` fail silently with no composer backstop at all — but this lane runs `bin/warm-live-host.php`, not the test suite, so no test coverage is lost here.

**Dormant:** the lane is `when: never` (`:405`). Effective severity: LOW.

---

### F9 — `curl -sS` without `-f` reports success on an HTTP error — **LOW**

```yaml
715:        curl -sS --header "JOB-TOKEN: ${CI_JOB_TOKEN}" \
716:          "${CI_API_V4_URL}/projects/${CI_PROJECT_ID}/jobs?per_page=100" \
717:          -o /tmp/jobs.json && echo "job list fetched" || echo "job list unavailable (continuing)"
```

`-sS` silences progress and shows errors but **does not fail on HTTP error status**. A `401`, `403`, or `404` writes the JSON error body (`{"message":"401 Unauthorized"}`) into `/tmp/jobs.json` and exits **0**, so the log prints `job list fetched`.

**Concrete failure:** `CI_JOB_TOKEN` is scoped insufficiently (or the project ID path is wrong). The verifier is told the job list was fetched, then reads a one-key error object as if it were the pipeline's job list, and produces a report whose section (1) *"WHAT FAILED — the job name and the exact error line"* is fabricated from an auth error.

**Confidence: high** on the mechanism. **Refutation attempt:** the `|| echo` fallback at `:717` shows the author *intended* graceful degradation, and `:719` handles the no-token case honestly. The defect is narrow — only the HTTP-error path misreports, not the connection-failure path. **Not refuted, but LOW.** Compounded by F6: this list is fetched while other jobs are still running.

---

### F10 — Build images pinned to mutable tags, never a digest — **MEDIUM**

```yaml
209:  image: php:8.4-cli      # publish-public
360:  image: php:8.4-cli      # warm-live-host
462:  image: node:22          # .opencode-agent (all three agent jobs)
```

Three mutable tags, no `@sha256:` digest anywhere in the file.

**Concrete failure:** upstream publishes a rebuilt `php:8.4-cli` (base-image OS CVE fix, or a compromised mirror). Every subsequent job runs different code under the same CI configuration, and a green pipeline from last week is not evidence about today's.

**Confidence: high** on the fact. **Refutation attempt:** these are official Docker Hub images under Docker's publish pipeline, and GitLab records the resolved digest per job in the pipeline metadata — so a given run *is* reproducible after the fact even though the config is not pinned. That is forensic recoverability, not prevention. **Not refuted as a hardening gap**, downgraded from HIGH by the trusted-source status of the images. Note the same unpinned pattern in the GitHub workflows.

---

### F11 — `apt-get clean || true` / `rm -rf /var/lib/apt/lists/* || true` — **RULED OUT as masking**

`:240-241` and `:491-492`. I examined both for the hypothesized masking and found none:

- Both are **cleanup** lines, running *after* the install (`:239`, `:490`) and *before* the named guard (`:243-251`, `:494-500`).
- The guarded tool is `git`, checked by `command -v git >/dev/null 2>&1` with an explicit `exit 1` (`:246-250`, `:497-499`).
- The `|| true` on `apt-get install` at `:239`/`:490` is a *deliberate, documented* downgrade (`|| echo "NOTE — ..."`), and the very next block converts its consequence into a **hard, named failure**.
- These are the **only two** `|| true` occurrences that are genuinely benign. Every other `||` in the file is load-bearing or a real defect.

**This is the one place the file's prose and its code agree.** The pattern at `:242-251` — non-fatal apt, then an explicit `command -v` gate that exits 1 with a diagnostic naming the exact consequence — is the correct shape, and it is reproduced faithfully at `:493-500`.

---

### F12 — `:319` "duplicated package name removed" — **CLAIM VERIFIED TRUE, and the `|| true` it referenced is still present**

The comment at `:316-319` claims one edit was made: *"(b) one duplicated package name removed from a line that had been hiding it behind `|| true`."*

I traced it through git history. Commit `ddbdef18` shows:

```diff
-    - docker-php-ext-install bcmath gmp zip pdo_pgsql sockets bcmath >/dev/null || true
+    - docker-php-ext-install bcmath gmp zip pdo_pgsql sockets >/dev/null || true
```

The trailing duplicate `bcmath` was real and is genuinely gone. **The claim is accurate.**

But the fix was *partial by design*, and the file says so. The `|| true` on that same line survives to this day (`:425`), now carrying a four-line confession (`:421-424`) and a decision reference, `D-035`, labelled **"named, not fixed."**

**This is the honest reading of the file's self-assessment: it knows, it wrote the admission down, and it chose not to fix it** because the lane is `when: never` and carries a live credential. I verified `bin/warm-live-host.php` and `docs/decisions.md` exist. The admission is real and is recorded as **F8**.

---

# JOB TABLE

| Job | Line | Stage | What it runs | What can fail it | GitHub Actions duplicate? | Required check? |
|---|---|---|---|---|---|---|
| `publish-public` | 207 | `publish` | `check-public-surface.php`, `export-public-repo.sh`, prints publish instructions | The two PHP/bash gates (non-zero exit); named `git` absence (`:250`). **Cannot silently pass.** | **No — and correctly so.** The header at `:24-28` explains why: the producer must see the private paths it strips. | Not a status check (produces no external gate); runs on default-branch push only (`:226`) |
| `warm-live-host` | 358 | `live` | apt, `docker-php-ext-install` (`\|\| true`), composer install, `scan-credentials.php`, `bin/warm-live-host.php` | Session-presence checks (`:433-435`, exit 2), credential scan, composer platform reqs. **`docker-php-ext-install` failure is swallowed** (F8). | **No — GitLab-only, by design** (`:292-307`) | **No. `when: never` (`:405`) — never runs.** |
| `opencode-read` | 513 | `live` | Agent verdict on whether a warm run is warranted | Isolation proof (`:534-538`); agent exit — **saved by runner's `set -o pipefail`** (see below). | No | No; gated on2 variables (`:524`), default off |
| `opencode-write` | 556 | `live` | `git add`/commit/`push origin HEAD:main` of `.warm-ledger.json` | Isolation proof (`:568-572`). **Practically cannot fail — see F1.** | No | No; gated on 3 variables (`:564`), default off |
| `opencode-verify` | 651 | `live` | `when: on_failure` agent producing a CI diagnosis report as an artifact | Isolation + Telegram-unset proofs (`:676-697`); agent exit. **No required check.** | No | No; gated on `OPENCODE_VERIFIER` (`:669`), default off |
| `.opencode-agent` | 461 | (template) | apt, `npm i -g opencode-ai`, config copy, `git config safe.directory` | `git` absence (`:499`); `npm install` failure. `curl` absence is **deliberately non-fatal** (`:501`, correct — the agent talks over node) | No | n/a (template) |

**Duplicate-coverage summary:** every gate the file's header claims moved (`:10-21`) is verifiably present in `.github/workflows/` — `security.yml`, `verify-php.yml`, `db-tracks.yml`, `regen-gates.yml` all exist. Nothing in the header is a phantom. Conversely, **no GitLab job duplicates a GitHub job**: the split is clean, and the GitLab side is genuinely just the private/public separation plus the live-credential lanes.

**Required checks:** I cannot determine this from the repository — required status checks are GitLab **server-side** project settings, not committed configuration. What I can state: `publish-public` is the only job that runs on an ordinary default-branch push, and per `AGENTS.md` GitLab is explicitly not a gate. Per the brief's own framing, every finding above is therefore **lower severity in effect than its raw rating** — with one exception: **F2**, whose identical pattern is replicated in all four GitHub workflows, where it *is* load-bearing.

---

# RULED OUT

- **The `tee` hypothesis is REFUTED — do not report it.** I extracted the runner's script-generation prologue directly from the installed binary (`gitlab-runner` 19.3.1):
  ```
  if set -o | grep pipefail > /dev/null; then set -o pipefail; fi; set -o errexit
  ```
  GitLab concatenates `before_script` + `script` into a **single** bash script with `set -eo pipefail` prepended. All three sites are therefore safe:
  - `:553` `opencode run ... | tee warm-decision.txt` — agent failure **does** fail the job.
  - `:708` `{ echo ...; } | tee verifier-report.txt` — left side is a brace group of `echo`s, cannot fail regardless.
  - `:746` `opencode run ... | tee -a verifier-report.txt` — agent failure **does** fail the job; artifacts are `when: always` (`:751`) regardless.

  I found **no `set -e`, `set -o pipefail`, or `shell:` anywhere in the file** — which initially looked like the defect, but the runner injects it. Reporting these three as masking would have been wrong.

- **`apt-get clean || true` / `rm -rf ... || true`** — benign cleanup, not masking. See **F11** for the full analysis. These are the only genuinely harmless `|| true` in the file.

- **`:319` duplicate package name** — claim is **true**, verified via `ddbdef18`. See **F12**. The surviving `|| true` is captured separately as **F8**.

- **Forked-MR secret exposure** — clean. `workflow:rules` includes `merge_request_event` (`:109`), but `publish-public` additionally requires `$CI_PIPELINE_SOURCE == "push"` (`:226`), so a fork MR never triggers it. Every credential-holding job is behind `environment:` (`:377`, `:521`, `:561`, `:663`) *and* a variable gate. GitLab withholds protected variables from fork pipelines by default — the layered design holds.

- **No secrets in any `variables:` block.** I checked all four (`:123`, `:383`, `:464`). Contents are `GIT_DEPTH`, `COMPOSER_PROCESS_TIMEOUT`, `TF_WARM_LEDGER` (a path), `TELEFRAME_WARM`, `GIT_STRATEGY` — no credentials. The header's claim at `:199-206` (*"WHY THIS JOB HAS NO CREDENTIAL"*) is accurate. Secrets arrive only via `environment:` scoping, which is the correct mechanism.

- **No `allow_failure`, no `retry:`, no masking `when: always` on a script.** The single `when: always` (`:751`) is on `artifacts:` — correct and necessary. `when: on_failure` (`:659`) is duplicated inside the rule at `:670` with a comment explaining exactly why (a rule without it would override the job-level value) — **this one is done right** and is the counter-example that makes F6's `needs: []` error more clearly an error rather than a house style.

- **No `dependencies:` misuse.** No job downloads artifacts; nothing to misuse.

- **`publish-public` cannot silently skip.** Its `rules` (`:222-230`) end in `- when: never`, its `resource_group` (`:221`) prevents the concurrent-export race described at `:217-220`, and `interruptible: false` (`:216`) prevents the half-written tree described at `:214-215`. This job is genuinely well-built.

- **`opencode-verify`'s Telegram guard (`:689-697`) is sound.** GitLab concatenates all script blocks into one file, so the `unset` at `:690` genuinely persists into the `script:` section at `:698`. The unset-then-verify pattern is correct.

---

**Top three by effective risk:** **F2** (unpinned resolution + cross-branch shared cache — the only finding whose pattern is also a live gate on the GitHub side), **F1** (a green job that structurally cannot do its job), **F6** (a diagnosis report that can be incomplete while presenting as authoritative).
