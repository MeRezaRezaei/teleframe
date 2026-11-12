You are a CHILD AGENT at level L1. You OWN exactly ONE new file: `.github/workflows/opencode-agents.yml`. You may nest subagents (L2/L3). Do NOT edit any other file. Do NOT commit or push.

WORKING DIRECTORY: /home/me/Documents/projects/teleframe

## The operator's ruling (verbatim intent)
> "we use git hub for ci cd since in public projects like teleframe we can take advantege of git hub free ci plans and the git lab is only the one that is going to manage the ci of git hub inside git lab self hosted worker and the ai we made for our ci in git lab the new version of it is also avalbalble so our opencode ai can both be fired inside git lab self hosted and git hub offical"

So the opencode CI agent must run on **GitHub Actions**, using the **same** `.opencode-ci/` agent definition the GitLab pipeline used. A separate lane is stripping those jobs out of `.gitlab-ci.yml` — you are NOT doing that, and you must not edit `.gitlab-ci.yml`.

## The jobs to port — read them from the source of truth
`.gitlab-ci.yml` currently defines, and you must port faithfully:
- the hidden template `.opencode-agent` (its `before_script` installs `.opencode-ci/opencode.json` → `$HOME/.config/opencode/opencode.json` and `.opencode-ci/AGENTS.md` → `$HOME/.config/opencode/AGENTS.md`)
- `warm-live-host` (line ~370)
- `opencode-read` (line ~525) — fires a READER agent that prints exactly two lines, `WARM_NEEDED=yes|no` and `WARM_REASON=<one line>`
- `opencode-write` (line ~568)
- `opencode-verify` (line ~663)

Read the real bodies and port them; do not work from my summary above.

## Non-negotiable details, because getting them wrong breaks the thing silently
1. **Model/endpoint.** `.opencode-ci/opencode.json` already points at `https://or.pubg-sell.ir/v1` with model `opencode-omniroute/oc/space-bunny-free`. **Install that file; do not inline your own provider config and do not reintroduce `127.0.0.1:20128` or the `opencode-zen` / `opencode/` namespaces.** Those are the exact values that previously 403'd and fell back silently. If you find any other 20128 or `opencode-zen` reference in the pipeline, say so.
2. **Credential separation is a security property, not a style choice.** In GitLab the READER job proves it is blind to the write token: it asserts `GITLAB_TOKEN` is absent from its environment and requires a separate read-scoped LLM key, because the LLM key is scoped to `agent-write` and a shared key made the reader unauthenticated. Port that isolation assertion and its reasoning. On GitHub the write-capable tokens are `GITHUB_TOKEN` and any deploy/OmniRoute secrets — the reader must get **neither**. Prove the separation in the workflow itself, not in a comment.
3. **Secrets via the platform, never inlined.** Use GitHub `secrets.*` / `env:` — never a literal key, never an echo of a value. Add a `permissions:` block with the **minimum** each job needs (a reader should be `contents: read`). Declare `opencode-agents` explicitly rather than defaulting to broad write permissions.
4. **Bounded and non-blocking.** Port the GitLab `timeout:`s. A wedged model call must fail visibly, not occupy a runner. Use `timeout-minutes:` sized from the measured durations in the GitLab comments (the reader was measured at 49s once wired), and explain where each number came from.
5. **Triggers.** Decide and justify the `on:` set — the GitLab jobs were rule-gated by `$OPENCODE_AGENT == "true" && $OPENCODE_ALLOW_PIPELINE == "true"` (opt-in, off by default). Preserve the OPT-IN property: these jobs burn model quota and must not run on every push by accident.
6. **Make it usable from BOTH places**, per the operator: the same `.opencode-ci/AGENTS.md` and `opencode.json` must drive it here, so one definition serves GitLab and GitHub. Say plainly if something in the GitLab definition cannot be expressed on Actions.

## Validate before reporting
- Parse the YAML: `timeout -k 5 60 php -r 'require "vendor/autoload.php"; \Symfony\Component\Yaml\Yaml::parseFile(".github/workflows/opencode-agents.yml"); echo "YAML OK\n";'`
- Confirm `.opencode-ci/opencode.json` is valid JSON and that it contains no `20128` and no `opencode-zen` / `"opencode/` model names.
- If `act`, `actionlint`, or `gh workflow validate` is available, use it and report the result honestly; if not available, say so plainly rather than claiming validation you did not do.
- **Do not claim the workflow runs.** You cannot execute GitHub Actions from here. What you CAN honestly prove is that it parses, that its secrets/permissions are as declared, and that the referenced files exist and contain the values you rely on. State that boundary explicitly.

## Constraints
- Create ONLY `.github/workflows/opencode-agents.yml`. Do NOT edit `.gitlab-ci.yml`, `.opencode-ci/**`, `bin/**`, or `docs/**`.
- NEVER read `.env` or any credential file; never print a secret; never hardcode a token.
- Never `git add`, `git commit`, `git push`, `git checkout`, `git stash`, `git reset`; NEVER `git add -A`.
- Bound EVERY command with `timeout -k 5 <secs>`. On provider/network/429/AI-lost errors: RETRY THE SAME CALL every ~10s indefinitely; an external error is NEVER a reason to stop or declare a blocker.
- Append a row to `.brain/agent-registry.md` as your FIRST action.

## Return
1. The `on:` set and why.
2. Each job: what it does, its `permissions:`, its secrets, its `timeout-minutes` and where that number came from.
3. How you proved the READER cannot reach a write credential.
4. Verbatim: YAML parse result, the `20128`/zen grep result, and any actionlint/act/gh result (or why unavailable).
5. What you could NOT verify from here, stated plainly.

I'll start by registering myself, then read the source of truth.

Sources read. `actionlint` installed via `go install` (real validation available). Writing the workflow.

I left a stray line from a draft (`- &name opencode-agents`) — removing it.

Now the real validation.

Two real bugs in my own file: the `npm install --global opencode-ai` line was dropped from all three agent jobs (ported from `.gitlab-ci.yml:514`), and the JSON guard has a dead `php` branch. Fixing both.

Now the same missing install in the write and verify jobs.

`ramsey/composer-install` with `dependency-versions: locked` is wrong here — `composer.lock` is gitignored, and every sibling workflow uses the plain GitLab command. Fixing.

Now full re-validation with shellcheck wired into actionlint.

Clean. Final self-audit — verifying the declared permissions/secrets per job programmatically rather than by eye.

Validated. Full report:

## 1. The `on:` set and why

```yaml
on:
  workflow_dispatch:   # 5 boolean inputs, ALL default false
  workflow_run:        # [verify-php, regen-gates, security, db-tracks,
                       #  fidelity-audit, host-install] types: [completed]
  workflow_call:       # reusable, secrets declared per-call
```

**There is deliberately no `push` and no `pull_request`.** That is the load-bearing decision. GitLab's anti-self-trigger guard (`.gitlab-ci.yml:520-524`: 8 pipelines in 10 minutes, each burning a card) was a *flag* on an automatic trigger. Actions gives a strictly stronger expression: the agent layer simply has no automatic push path at all. Every run starts with `opencode_agent: false`.

Three paths, all opt-in:
- **`workflow_dispatch`** — the port of GitLab's project variables. A human ticks boxes. Default-tick *nothing* and you get four jobs that print one line and exit.
- **`workflow_run`** — this is how `opencode-verify`'s `when: on_failure` becomes honest on Actions (see §2).
- **`workflow_call`** — so another workflow can drive the same agent definition instead of forking it.

`opencode-verify` alone has an automatic path, gated on `vars.OPENCODE_VERIFIER == 'true'` (a repository variable, defaulting to unset → false), *and* `conclusion == 'failure'`. So it costs nothing on a green repository even once enabled.

## 2. Each job

| Job | Does | `permissions:` | Secrets | `timeout-minutes:` | Where the number came from |
|---|---|---|---|---|---|
| `opencode-read` | Reader agent; prints exactly `WARM_NEEDED=yes\|no` + `WARM_REASON=<one line>` | `contents: read` | `OMNIROUTE_API_KEY_READ` **only** | **20** | GitLab's `timeout: 20m` (`:531`). The comment there records the reader measured **49s** once the credential was wired, and the reason for the ceiling: *"a wedged model call must fail visibly rather than occupy the runner until GitLab's 1h default."* 20m ≈ 24× measured. |
| `opencode-write` | Commits **only** `.warm-ledger.json`, if the lane produced one | `contents: write` | `OMNIROUTE_API_KEY_READ` + `OMNIROUTE_API_KEY` | **20** | GitLab's `timeout: 20m` (`:571`), kept faithful. This job makes no model call at all, so the ceiling is very generous — deliberate, not tuned. |
| `opencode-verify` | Investigates a red gate, writes `verifier-report.txt` | `contents: read` | `OMNIROUTE_API_KEY_READ` + `GITHUB_TOKEN` at **one step only** | **20** | GitLab's `timeout: 20m` (`:674`), kept faithful: *"an unattended model call on someone else's red pipeline… bounded hard."* |
| `warm-live-host` | The only job touching a real Telegram session | `contents: read` | `TELEGRAM_USER_SESSION`, `TELEGRAM_API_ID`, `TELEGRAM_API_HASH` | **30** | GitLab's `timeout: 30m` (`:377`), kept faithful with its reasoning: *"generous for six allowlisted read methods… must not be able to sit on a runner past the point where its session is still worth anything."* |

Global `permissions: contents: read`; `opencode-write` opts up to `contents: write`. `concurrency` ports `resource_group: teleframe-warm-live` with `cancel-in-progress: false` (GitLab's `interruptible: false`).

**I added an inner bound GitLab did not have:** `timeout -k 5 900 opencode run …` and `timeout -k 5 600 npm install --global opencode-ai`. GitLab bounded only the job, so a wedged model call burned all 20m. 900s ≈ 18× the measured 49s, so it costs nothing normally and turns a hang into a visible failure with 5 minutes left for artifact upload.

## 3. How the READER is proven blind to a write credential — three layers, not a comment

GitLab's isolation was environment-scoped variables. Actions has no equivalent, so I built it from three mechanisms:

1. **Structural, runner-enforced:** `permissions: contents: read` — `GITHUB_TOKEN` is *minted* read-only. Even if a step referenced it, it could not write.
2. **Structural, filesystem:** `persist-credentials: false` on checkout — the token never lands in `.git/config`, so no agent subprocess can pick it up. Only `opencode-write` sets it `true`.
3. **The ported runtime proof** (`.gitlab-ci.yml:546-551`), extended to the Actions credential set — `GITHUB_TOKEN, GH_TOKEN, GITHUB_PAT, OMNIROUTE_API_KEY, TELEGRAM_USER_SESSION, TELEGRAM_API_ID, TELEGRAM_API_HASH, TELEFRAME_WARM` — aborting by name if any is visible, then requiring the read key.

**The trap I ported verbatim because it bites here too:** the GitLab comment records that asserting on the LLM key *too* made the reader **unauthenticated** — the key was scoped to `agent-write`, so opencode died with "Authentication required" and the reader never read anything. Hence `OMNIROUTE_API_KEY_READ` as the reader's *only* credential, and the assertion covers the **write** key only.

Machine-verified extraction of the actual file:

```
opencode-read:    env = HOME, OMNIROUTE_API_KEY_READ   | permissions {"contents":"read"}
opencode-verify:  env = HOME, OMNIROUTE_API_KEY_READ   | permissions {"contents":"read"}
opencode-write:   env = HOME, _READ, OMNIROUTE_API_KEY  | permissions {"contents":"write"}
warm-live-host:   env = TF_WARM_LEDGER, TELEFRAME_WARM, COMPOSER_PROCESS_TIMEOUT, TELEGRAM_*
```

**One thing I must flag rather than bury:** `opencode-verify` *does* reference `secrets.GITHUB_TOKEN` — at **step** scope only, for one `gh api` call to read the failed job list. GitLab's equivalent used an optional read-only `CI_JOB_TOKEN`, so this is faithful in kind. It is read-scoped by the `permissions:` block, and it is deliberately **not** in the job env — which is what makes the isolation assertion above genuinely check an empty environment. If you would rather the verifier have no token at all, deleting that one step costs only the auto-fetched job list; the agent is instructed to re-run the gate itself.

## 4. Verbatim validation output

```
$ php -r 'require "vendor/autoload.php"; Symfony\Component\Yaml\Yaml::parseFile(".github/workflows/opencode-agents.yml"); echo "YAML OK\n";'
YAML OK — keys: name, on, permissions, jobs | jobs: opencode-read, opencode-write, opencode-verify, warm-live-host

$ grep -n "20128\|opencode-zen\|\"opencode/" .opencode-ci/opencode.json
NONE FOUND (good)
$ node -e "JSON.parse(...)"
JSON OK; model=opencode-omniroute/oc/space-bunny-free
baseURL=https://or.pubg-sell.ir/v1

$ grep -n "20128\|opencode-zen\|provider:\|baseURL" .github/workflows/opencode-agents.yml
32:# for 127.0.0.1:20128 and the opencode-zen / "opencode/" namespaces; those 403'd
34:# are editing this file and you feel the urge to add a `provider:` or a `model:`:
```
Both remaining hits are **comments**, not configuration. There is no `provider:` or `model:` key anywhere in the workflow — the config comes only from `cp .opencode-ci/opencode.json`.

```
$ /tmp/opencode/bin/actionlint -color .github/workflows/opencode-agents.yml
actionlint exit: 0        # zero findings
```
`actionlint` was **not** installed, so I built it (`go install github.com/rhysd/actionlint/cmd/actionlint@latest` → v1.7.12) and separately built ShellCheck v0.10.0, put it on `PATH`, and re-ran actionlint **with shellcheck active** so every `run:` block was shell-linted. Still exit 0, zero findings.

`gh workflow validate` **does not exist** — `gh workflow` has no `validate` subcommand in this version (I was wrong to expect it; the real validators are actionlint and the API). `act` and `yamllint` are not installed.

**Two bugs I found and fixed in my own file before reporting:** (a) I had dropped `npm install --global opencode-ai` from all three agent jobs — the reader would have died at `opencode: command not found`; (b) I had used `ramsey/composer-install` with `dependency-versions: locked`, but `composer.lock` is gitignored (`.gitignore:5`) so there is no lock in any CI checkout — replaced with the plain GitLab command, which is also what all five sibling workflows use.

**Stated deviations, each commented in-file:** `apt-get` lines not ported (they are what killed the GitLab agent layer at pipeline #923; the hosted image already has git+curl — the *fix* is ported, as a fatal-by-name `command -v git`); `docker-php-ext-install` → `shivammathur/setup-php@v2` with the identical extension list, because a `php:8.4-cli` container has no node for `actions/checkout`; and the `|| true` on extension install deliberately **not** carried over (D-035, "named, not fixed").

## 5. What I could NOT verify from here — plainly

- **I cannot claim this workflow runs.** I cannot execute GitHub Actions. No job here has ever been dispatched.
- **`npm install --global opencode-ai` was never executed** — no network fetch of the package was made. The package name is ported verbatim from `.gitlab-ci.yml:514`, so the version resolved is whatever npm serves today.
- **The `workflow_run` → `workflows:` name list is unproven.** Those six names must exactly match the `name:` key in each file. I matched them against the files on disk, but I have not confirmed GitHub's registered names.
- **`vars.OPENCODE_VERIFIER` / `vars.OPENCODE_WARM` do not exist yet** — they must be created as repository variables before those paths can ever fire. Until then the verifier's automatic path and the warm lane are inert, which is the intended state.
- **`workflow_call` cannot raise permissions.** A called workflow may only narrow its caller's, so if a caller's `GITHUB_TOKEN` is broader than `contents: write`, `opencode-write` cannot tighten it. Worth knowing before anyone wires a caller.
- **Branch protection is untested** — the `git push` in `opencode-write` may be refused by a protection rule. I treat that as a deliberate guard, not a bug.
- **The Telegram session path is entirely unexercised.** `warm-live-host` is double-gated and off; I did not and could not test it.

I created exactly one file, `.github/workflows/opencode-agents.yml`, plus one appended row in `.brain/agent-registry.md`. `.gitlab-ci.yml` shows as modified in `git status` — that is another lane's in-flight edit; I only read it.
