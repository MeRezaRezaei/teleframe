READ-ONLY ADVERSARIAL AUDIT of a PHP repo at /home/me/Documents/projects/teleframe (branch main).

HARD CONSTRAINTS — violating any is a failure:
1. Do NOT modify, create, or delete ANY file. No git command that writes. Allowed: `git show`, `git diff`, `git log`, `grep`, `read`, `ls`, `find`.
2. Do NOT run the full `vendor/bin/phpunit`, no `composer verify`. The tree is DIRTY (two other agents working) so a test run reports their noise. Reason from source and read test bodies.
3. EVERY command bounded: `timeout -k 5 <seconds>`. Exit 124 is a named reportable failure.
4. Never ask a question you can answer by reading code.
5. You MAY spawn your own subagents (depth up to 5) and MUST wait for and collect all of them.

YOUR SLICE: three commits about schedule ARMING. The central question is whether a host can arm a schedule and NOTHING HAPPENS, SILENTLY.

Commit 8e6b8c9e "feat(schedules): three schedule seams could select a driver and none of them armed"
Commit 2350ff61 "feat(schedules): a worker, and an honest verdict for every armed schedule"
Commit 9c44f927 "feat(worker): serve the tstore maintenance jobs, and make the empty list stronger"
Commit c536d77b "feat(worker): a tick now reaches the real service method the command reaches"
  Inspect each with `git show <sha>`. Also read the follow-up commits a1d66042 ("docs(schedules): the arming commit made four more statements false") and 0a68041d ("test(schedules): the rule changed, so the assertion had to — to something stronger") — they are the arming commit's own corrections, and the fact that a follow-up had to fix "four more statements" and "the assertion" is itself a signal about the quality of the first commit.

WHAT TO VERIFY, precisely:
1. `--buckets` PRECEDENCE. The claim is the precedence is: `schedule` payload > `--buckets` CLI option > command default. Find the code that resolves buckets for a tick and verify the precedence ACTUALLY implemented is exactly that, in that order, at every call site. Hunt for: a site where the command default wins over `--buckets`; a site where `--buckets` wins over the schedule payload; a site that resolves buckets twice with different precedence; a site where an empty string / empty array from one source is treated as "set" and shadows a lower-priority source. Quote file:line for each resolution site. If there is more than one resolution site, the precedence must be consistent across all of them — check exhaustively.
2. `buckets_source` REPORTING. The claim is it is reported on EVERY tick. Find where `buckets_source` is set and enumerate every path that produces a tick result. Is there any path that emits a result WITHOUT `buckets_source`? Any path that emits it as a wrong/misleading value (e.g. says `default` when the value actually came from the schedule)? Any path where the field is null rather than one of the declared values? Check for an enum/const list of legal values and whether anything can emit a value outside it.
3. THE SILENT NO-OP. Hunt hard for the path where a host arms a schedule and nothing happens with no signal. Candidates to check:
   - an armed schedule whose job type is not in the served list — is it reported as unserved, or silently skipped? (Commit 9c44f927 claims to "make the empty list stronger" — check what the empty list now does: does an empty served-list mean "nothing runs" and is that VISIBLE to the host?)
   - a Temporal worker registered but no task queue polled / no worker actually started;
   - a tick that reaches a "real service method" (c536d77b) — verify the tick actually invokes the same service method the console command invokes. Trace BOTH paths and confirm they converge on the same method. A tick that calls a different (or a no-op) method is a false green.
   - a schedule that arms successfully but whose handler swallows all exceptions, so a failing tick looks identical to a passing one.
   - timezone/clock/lease issues that make a tick a silent no-op.
4. Read `src/Teleframe/.../WorkflowTypeCatalog.php` if it is involved: does `ACKNOWLEDGED_UNSERVED` (an empty set, with gaps recorded through a CONSTRUCTOR MAP) actually make an unserved type VISIBLE, or can a gap be recorded in a way that silently does nothing? Can a new type be added that is neither served nor acknowledged, and would that be caught? Do NOT modify the file — reason about it by reading. If you want to prove it, describe the exact edit that would slip through, do not make it.
5. Read the tests. For each claimed behaviour above, is there a test that would FAIL if the behaviour regressed? Look for tests that assert on a summary/verdict object without ever exercising the resolution path.

REPORT FORMAT:
- Findings: SEVERITY (CRITICAL/HIGH/MEDIUM/LOW) — file:line — what is wrong — evidence (quoted real lines) — what must change.
- One-line verdict per commit (8e6b8c9e, 2350ff61, 9c44f927, c536d77b): true to its message? genuinely wired?
- A direct answer: CAN a host arm a schedule and get silence? If yes, the exact path with file:line. If no, name the strongest thing you tried to make it happen.
- Name the strongest falsification you attempted and its outcome. Clean areas: say so and name what you tried.

I'll start by orienting on the repo state and the six commits in my slice.

Core files read. Now dispatching parallel subagents for the independent read-only slices while I own the precedence/`buckets_source` core.

Four subagents running. I own the `--buckets` precedence and `buckets_source` core. Let me find every resolution site exhaustively.
