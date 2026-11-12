READ-ONLY ADVERSARIAL AUDIT. Repo: /home/me/Documents/projects/teleframe, branch main. ABSOLUTE CONSTRAINTS: (1) Do NOT modify, create or delete ANY file. No git command that writes. Allowed: `git show`, `git diff`, `git log`, grep, read, ls, find. (2) Do NOT run the full `vendor/bin/phpunit`, no `composer verify` — the tree is DIRTY (two other agents are working) so a suite run reports their noise; reason from source and test bodies. (3) EVERY command bounded with `timeout -k 5 <seconds> <cmd>`. Exit 124 is a named reportable failure — report it, never silently retry. (4) Never ask a question you can answer by reading code.

YOUR SLICE: the WorkflowTypeCatalog honesty mechanism and whether an unserved type can be SILENT.

Read in full: src/Teleframe/Store/Schedules/Worker/WorkflowTypeCatalog.php
Also: src/Teleframe/Store/Schedules/Worker/TemporalWorker.php, src/Teleframe/Store/Schedules/TemporalSchedulePublisher.php, and the tests tests/Store/TemporalWorkerRegistrationTest.php and tests/Store/ScheduleWorkerCoverageTest.php.

DO NOT MODIFY THE FILE. Reason by reading. If you want to prove something, DESCRIBE THE EXACT EDIT THAT WOULD SLIP THROUGH — do not make it.

Answer these precisely with quoted file:line evidence:

A. `ACKNOWLEDGED_UNSERVED` is `private const ... = []` (line 169) and gaps are now recorded through a CONSTRUCTOR map `$unserved` (line 183). Determine:
   1. Is the KNOWN-GAP branch (line 318-327, the `$known === null ? '' : ' KNOWN GAP: '` in verdict()) still reachable in PRODUCTION? Trace every construction site of `new WorkflowTypeCatalog(...)` in src/ and bin/. Is any of them passing a non-empty `$unserved`? If EVERY production construction passes the default `[]`, then the KNOWN-GAP branch is only reachable from tests — say so, and judge whether the docblock's claim ("the branch that renders a KNOWN GAP reason is still reachable ... so the disclosure cannot rot into untested code") is true, partially true, or false.
   2. `producedTypes()` (line 338-347) is a HAND-MAINTAINED list of 5 strings. The docblock claims it is "Every type string in the source tree that reaches SdkTemporalScheduleClient::createOrUpdateSchedule()". Is that claim actually machine-enforced, or is it just a literal array a human edits? Find the test that claims to "enumerate the producers from source" and read exactly what it does: does it PARSE src/ for literal workflow-type strings, or does it merely compare `producedTypes()` against `fixedTypes()`/`typeAliases()`/`appCallType()`? This is the crux — if the test compares two hand-written lists in the same repo, a new producer that arms a brand-new type string would NOT be caught. Prove it either way with quoted test lines.
   3. Name the EXACT EDIT that would slip through the guard: a new spec class that arms a workflow type string nobody serves. Show precisely which tests (if any) would fail. Write it as a description, do not apply it.
   4. `serves()` (line 276-291) checks acknowledged-reason FIRST, then fixedTypes, then typeAliases, then parseAppCall. Is there a type string that is BOTH in fixedTypes and reachable another way with different meaning? Is `parseAppCall` too permissive — e.g. does `parseAppCall('telegram.app.run-call  ')` (trailing spaces) or a type with extra whitespace parse, and what does TemporalWorker then do with it (check `registerAppCallTypes`, line 377-396, and `appCallTypes()`)? Can a well-formed app-call type be `serves()===true` while NO handler is actually registered for it (the docblock at line 266-270 claims the worker serves "the family" — but `TemporalWorker` only registers DECLARED pairs)? That is a potential false "served" verdict: prove it with the publisher's disclosure text.

B. `TemporalSchedulePublisher` — find where `disclosure()`/`verdict()` is called. Is it on EVERY install() and describe() result, per schedule? Is there a code path that prints `armed <type> recurring every <n>s` WITHOUT appending the disclosure sentence? Quote it. Also check `NullSchedulePublisher` — does IT disclose worker coverage, or does a `null`-driver host get no disclosure at all?

REPORT:
- Findings: SEVERITY (CRITICAL/HIGH/MEDIUM/LOW) — file:line — what is wrong — quoted evidence — what must change.
- Direct answer to A.2 and A.3.
- Direct answer: can an unserved armed type be SILENT? exact path with file:line, or name the strongest thing you tried.
- Strongest falsification attempted + outcome.
- Clean areas: say so and name what you tried.

Return this as your final message. Do not modify anything.

I'll start by reading the primary file in full, then the surrounding context.

Tree is only `AGENTS.md` dirty. Reading the primary file in full.

Now the other four files in full, in parallel.

Now tracing construction sites, `producedTypes()` usage, and the null publisher.
