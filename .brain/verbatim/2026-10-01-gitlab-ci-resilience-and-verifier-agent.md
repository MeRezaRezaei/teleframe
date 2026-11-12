You are CHILD LEVEL L2 in a nested agent stack. Repo: /home/me/Documents/projects/teleframe (PHP 8.3/8.4, GitLab CI).

YOUR EXACT JOB (do exactly this, nothing wider):
Make the GitLab CI pipeline survive a degraded runner, and add the verifier-agent job the owner asked for.

YOU OWN EXACTLY THESE FILES. Do not edit any other file in the repo:
- .gitlab-ci.yml
- .opencode-ci/AGENTS.md
- .opencode-ci/opencode.json
No other agent edits these, so you have no collisions. Another agent owns bin/, a third owns tests/. Never touch those.

=== MEASURED FACTS (I verified these; do not re-derive, do not re-litigate) ===
Pipeline 923 (commit c8854461) failed with BOTH jobs failing BEFORE ANY CODE RAN:
- job 2875 `credential-guard`: `E: You don't have enough free space in /var/cache/apt/archives/.` -> exit 100. Its only setup line is `apt-get update -qq && apt-get install -y -qq --no-install-recommends git`.
- job 2881 `opencode-read`: apt failed with `The repository 'http://deb.debian.org/debian bookworm InRelease' is not signed` -> `curl jq git` never installed -> the next line `command -v jq` printed `FATAL jq missing` -> exit 1.
Consequence: verify:8.3, verify:8.4, regen-idempotence, host-install, pg-tests were all SKIPPED, not failed. Nothing about the package was tested. This is an ENVIRONMENT failure wearing the costume of a code failure.
The runner is `pubg-sell baremetal`, a separate host I do not control.

=== YOUR TASK, PART 1: make the cold gates independent of apt ===
The recurring defect: several jobs hard-require `apt-get install` of packages that the base images may already have, and when apt fails (no disk, unsigned repo) the job dies before a single line of the project's own verification runs. A gate that cannot start is not a gate.

Concretely:
1. `credential-guard` needs `git` only because `bin/scan-credentials.php` reads git history. Make the setup not depend on apt succeeding: try apt, and if apt fails, fall back to whatever is already present and CONTINUE, letting the actual script decide. I verified the php:8.4-cli image has NO git by default but `apt-get update` alone works when there is disk. Design the before_script so a missing `git` produces a clear, actionable failure FROM THE SCRIPT rather than a cryptic apt exit 100 — and, better, so the job still runs whatever the script can run without git (the working-tree scan is the part that does not need git).
2. Add `apt-get clean` / use `--no-install-recommends` / avoid caching large archives where it reduces the disk risk. Keep it simple and readable; this file is heavily commented and that style must be preserved.
3. `opencode-read` must NOT hard-depend on `jq` if jq is not present — remove the jq dependency if the script does not actually need it (read the script; if jq is genuinely unused, delete the check rather than installing it). If it IS used, replace the dependency with something already present (node is, since the image is node:22 — use `node -e` for JSON, or python3 if present).
4. Make apt failures non-fatal wherever the job can still do its real work: `apt-get update -qq || true` style, but ONLY where the missing package is genuinely optional. Where it is required, fail with a message that names the package and the reason.

=== YOUR TASK, PART 2: the verifier agent (the owner's explicit request) ===
The owner said, verbatim: "run the verifier as agent after each failed ci to investigate the live codes it see and makes a report on them instead of relaying on ci out puts".

The problem with the CURRENT design is real and you should state it in a comment: `opencode-read` only runs on `main` pushes and decides whether a WARM run is warranted; it is gated behind `OPENCODE_AGENT`/`OPENCODE_ALLOW_PIPELINE` project variables which are off by default, and it has never produced a verdict. Meanwhile failures get diagnosed by humans reading CI output. That is exactly the "relaying on CI outputs" the owner rejected.

Add a job that:
- runs `when: on_failure` (or equivalent) so it fires AFTER a cold gate goes red,
- has NO write secret in scope (mirror the existing `.opencode-agent` isolation pattern; it must PROVE at startup that `GITLAB_TOKEN` is absent, exactly as opencode-read does — reuse that pattern, do not invent a new one),
- is gated behind its own project variable so it costs nothing until the owner turns it on (default OFF),
- runs a read-only opencode prompt that is told to READ THE REPO AND THE JOB LOG and produce a short diagnosis report: what failed, the actual root cause (distinguish "the code is wrong" from "the runner/environment is wrong" — this distinction is the whole point and the current agent layer got it wrong), and a recommended fix. It must NOT modify files and must NOT run anything that talks to Telegram.
- CRITICAL SAFETY: it must be structurally prevented from touching the real Telegram session. Add an explicit guard line and a comment saying why.

Also update `.opencode-ci/AGENTS.md` so the agent's instructions match this new job (it currently describes only the WARM-decision role).

=== HARD CONSTRAINTS ===
- NEVER run, and never instruct anything to run, a command that contacts Telegram. Not `users.getUsers`, not `help.getNearestDc`, not `bin/warm-live-host.php`, not `composer warm`. The real session has ALREADY been invalidated once by AUTH_KEY_DUPLICATED because two places used it at once; do not risk a second one.
- Every command you run must be bounded: `timeout -k 5 <secs> <cmd>`. Choose the seconds to match the real expected duration. Exit 124 is a real, reportable failure, not something to retry in a loop.
- Do NOT push, commit, or trigger any pipeline. Leave changes in the working tree.
- Long-running work does not go in a terminal: do not run `composer verify` or the full phpunit suite. You may run `php -l` on files, and `glab ci status` / `glab api .../jobs/<id>/trace` with a timeout to confirm current pipeline state.
- Preserve the file's existing heavily-commented style. Comments there explain WHY; keep that voice. Do not strip existing comments.
- `.gitlab-ci.yml` must remain valid YAML. Verify with a real parser before you finish: `timeout -k 5 30 php -r '...'` using a YAML parse, or `python3 -c "import yaml,sys;yaml.safe_load(open(\".gitlab-ci.yml\"))"`. A pipeline that fails to lint is worse than the bug you are fixing.

=== VERIFY BEFORE YOU CLAIM DONE ===
- YAML parses clean (show the command and its output).
- `php -l` clean on any PHP you touched.
- `git diff --stat` shown.
- Read your own diff once, end to end, and confirm every change traces to a fact in this brief. If any line does not, remove it.

=== RETURN FORMAT ===
1. `git diff --stat`
2. The exact YAML-parse command + its output
3. A numbered list of what you changed and WHY, one line each, each tied to a measured fact
4. Anything you deliberately did NOT do, and why
5. Your honest assessment: did you fix the measured failures, or only the symptoms you could see?

Do not claim green on anything you did not actually run and observe.

I'll start by reading the files I own and the referenced script.

Facts confirmed: `jq` appears only in its own install + guard lines (never used by any script); `git` IS used by `opencode-read` (`git log`, `git config`); `bin/scan-credentials.php` already degrades to exit 3 / UNKNOWN coverage without git (lines 512–532, 779–780, 1125), so the script — not apt — should own that verdict.

Now the `.opencode-agent` shared setup — dropping the unused `jq` dependency.

Now the verifier job itself — appended after `opencode-write`.

Now `.opencode-ci/AGENTS.md`.

Now verification.

The `!reference` tag is GitLab-specific (pre-existing, not mine). Re-parsing with that tag registered:

Real bug caught — an unescaped apostrophe in two echo strings. Fixing:

Real defect found by the checker: unquoted YAML scalars containing `": "` were parsed as **mappings**, not strings — GitLab would reject these with "script config should be a string". Fixing all four:

Same class of bug in my two remaining install lines — fixing:

GitLab's own linter: **`"valid": true, "errors": [], "warnings": []`**. Now the diff review.
