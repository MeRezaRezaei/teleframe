READ-ONLY verification. Repo: /home/me/Documents/projects/teleframe, branch main, HEAD c536d77b. Report findings; change NOTHING.

HARD CONTRACTS (absolute, inherited):
1. Do NOT modify, create, or delete ANY file. No git write commands. `git show`, `git diff`, `git log`, grep, and file reads are fine.
2. Do NOT run the full `vendor/bin/phpunit` or `composer verify` — another agent is working in this tree, so a local full run would report THEIR in-flight changes.
3. Wrap EVERY command in a real timeout: `timeout -k 5 <secs> <cmd>`, sized to real expected duration. Exit 124 is a reportable failure, never a silent retry.
4. Never ask a question you can answer by reading code, docs, or CI output. Decide and state your reasoning.
5. You may spawn your own parallel subagents (depth <= 5); they inherit this contract verbatim.
Do NOT write any report file — return findings as your final message text only.

YOUR SLICE: GitLab CI evidence for commit 442be577 and the commit immediately after it (c536d77b).

Setup: `export GITLAB_HOST=gitlab.pubg-sell.ir` in the same command when using glab. The remote is `gitlab`. Project path is `MeRezaRezaei/teleframe` (URL-encoded `MeRezaRezaei%2Fteleframe`).

KNOWN: pipeline #265 ran at/near HEAD and its two `verify` jobs FAILED. So CI is NOT a green signal here — do NOT assume tests pass. Your job is to establish exactly what CI says and how it bears on the commit under review (442be577).

TASKS
1. Fetch pipeline #265's jobs and report each job's name, stage, status, and failure reason summary: `timeout -k 5 60 glab api "projects/MeRezaRezaei%2Fteleframe/pipelines/265/jobs"`. Confirm whether a runner was actually attached (`runner.description` present) or whether jobs sat unclaimed.
2. Read the failure output of each failed job (the trace, e.g. via the jobs API `trace` field) and determine: what EXACTLY failed — which test file, which assertion/error, or which gate. Be precise: is the failure in `tests/Store/`, in `tests/Standalone/PlainPhpLoadTest.php`, in phpstan, in the credential guard, or elsewhere? Quote the decisive lines.
3. Determine WHICH commit(s) pipeline #265 covers (compare the commit sha it reports against `442be577` and `c536d77b`, obtained with `timeout -k 5 30 git -C /home/me/Documents/projects/teleframe log --oneline -3` and `git rev-parse`).
4. List the most recent pipelines (`timeout -k 5 60 glab api "projects/MeRezaRezaei%2Fteleframe/pipelines?per_page=10"`) and report id / status / sha / created_at, so the CI trajectory around 442be577 and c536d77b is visible.
5. CRITICAL: the working tree is currently dirty in `AGENTS.md` and `tests/Standalone/PlainPhpLoadTest.php` — another agent is mid-edit. If the CI failure points at `tests/Standalone/PlainPhpLoadTest.php` or `AGENTS.md`, say so explicitly and note that it is the other agent's in-flight work, NOT the commit under review. If the failure points at `tests/Store/` or `src/Teleframe/Store/`, it is directly relevant to 442be577 and you must say so loudly and quote it.
6. If a job trace is not retrievable, say so plainly — do NOT guess its contents.

REPORT BACK: terse bullets. Quote the decisive lines of any failure. State plainly whether CI bears on commit 442be577 or is contaminated by another agent's in-flight work. End with `CHECKS SKIPPED:` for anything you could not retrieve and why.
