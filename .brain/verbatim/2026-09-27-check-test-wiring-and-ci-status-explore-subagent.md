READ-ONLY investigation in the PHP repo at /home/me/Documents/projects/teleframe (branch main, HEAD c536d77b). Change NOTHING. Do not create/edit/delete any file. Do not run any git command that writes. `git show`, `git log`, `git grep`, grep, and file reads are fine. Do NOT run the full `vendor/bin/phpunit` or `composer verify` (another agent is in the tree; long runs belong in CI). You MAY run a SINGLE targeted test file only if it is fast, and only with a timeout, and you must say so. Wrap EVERY command in a real timeout: `timeout -k 5 <secs> <cmd>`. Exit 124 is a reportable failure, never a silent retry. Never ask a question you can answer by reading code.

GOAL: verify the new test file is actually WIRED INTO THE SUITE and would really run, and report the CI status of pipeline #265.

Do all of these:

1. Test-suite wiring. Read `phpunit.xml` / `phpunit.xml.dist` (whichever exists) and `composer.json`'s scripts. Determine: does the PHPUnit config's testsuite include `tests/Notify/UserScopeTopicWireTest.php`? Is the `tests` directory in the suite, or is it filtered/white-listed per-directory or per-suffix? Is the class name / file name / namespace consistent with the project's convention such that the file is discovered? Quote the relevant `phpunit.xml` lines with `file:line`. CRITICALLY: check whether the new test file's dependencies exist — it references `MeRezaRezaei\Teleframe\Tests\Notify\FakeUserScope` (a `FakeUserScope` class used via `new FakeUserScope` and `$scope->resolver()`, `$scope->onlyParams()`). Find that class, give its `file:line`, and confirm it defines `resolver()`, `onlyParams()`, and whatever `call()` on the scope records. Confirm the namespace/PSR-4 autoload mapping in `composer.json` resolves `MeRezaRezaei\Teleframe\Tests\` to `tests/`. If `FakeUserScope` does NOT exist or lacks those methods, the test cannot run — that would be a serious finding; report it loudly.

2. Cross-check the test's own consistency with the class it exercises: read `src/Teleframe/Notify/UserScopeTransport.php` in full. Confirm the constructor signature the test uses is real: `new UserScopeTransport($scope->resolver(), peerResolver: ..., uploader: ...)` — are `peerResolver` and `uploader` real named constructor parameters with those exact names and compatible types (the test passes a closure for uploader returning an array, and in one test omits `uploader` entirely)? Confirm `call('sendMessage', ...)` and `call('sendDocument', ...)` are the real method names this transport handles, and that `sendDocument` is what routes to `messages.sendMedia`. Give `file:line` for the constructor and for the method-name dispatch.

3. CI status. Run exactly this (and only this, for CI):
   `export GITLAB_HOST=gitlab.pubg-sell.ir; timeout -k 5 60 glab api "projects/MeRezaRezaei%2Fteleframe/pipelines/265/jobs"`
   Report each job's `name`, `status`, `stage`, and (if visible) the `failure_reason`. The claim under test is that BOTH `verify` jobs FAILED. Confirm or refute from the API output. If the API call fails, say so plainly with the error; do NOT invent job ids or statuses. If there is a trace (web_url) and a `glab` way to read a short tail of the job log, you MAY try ONE bounded read of the failure output (e.g. `glab api .../jobs/<id>/trace` piped to `tail -60`) to identify WHAT failed — but timebox it and report honestly if it is unavailable or too large. Do not attempt to fix anything.

4. Report whether the failing `verify` jobs could plausibly be caused by commit d88e970c or by the two later commits (442be577, c536d77b), based on job names/stages/timing (pipeline 265 ran at HEAD c536d77b, which is two commits after d88e970c). State what the evidence does and does not let you conclude. Do not speculate beyond the evidence.

REPORT BACK, terse, with `file:line` / exact command output for every claim. State clearly anything you could not verify and why.

I'll start by exploring the repo structure and the key files in parallel.

Both the test file and `FakeUserScope` exist. Let me read the core wiring files.

Wiring looks present. Now the transport class and the CI query in parallel.

Both `verify` jobs failed. Now let me verify the remaining dependencies and get the trace tail.

The failure is a **composer process timeout**, not an assertion. Let me resolve the ambiguity around the one `F` visible in the progress output.
