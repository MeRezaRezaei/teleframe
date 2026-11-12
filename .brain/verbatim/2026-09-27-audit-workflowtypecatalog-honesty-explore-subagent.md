READ-ONLY recon task. Repo: /home/me/Documents/projects/teleframe (PHP, git branch main). You MUST NOT modify, create, or delete ANY file. Do NOT run git commands that write (no add/commit/checkout/stash/reset/clean). Do NOT run the full phpunit suite or `composer verify`. EVERY shell command must be bounded with `timeout -k 5 <seconds>`. Exit 124 is a reportable failure. Never ask a question you can answer by reading code.

CONTEXT: Commits 2350ff61 "feat(schedules): a worker, and an honest verdict for every armed schedule" and 9c44f927 "feat(worker): serve the tstore maintenance jobs, and make the empty list stronger". They introduce a class `WorkflowTypeCatalog` with an empty `ACKNOWLEDGED_UNSERVED` list and a "constructor map" for recording gaps, plus a `TemporalWorker` that registers workflow types. The claim: "an UNSERVED workflow type is caught/visible" and install()/describe() disclose whether a worker in this package serves each armed schedule. I need to know whether this honesty machinery actually holds, or whether it can report a FALSE GREEN.

YOUR SLICE: Area B only.

Investigate and report on:
1. Run `git show 2350ff61` and `git show 9c44f927` (read-only) and summarize what each changed. Then find and read `WorkflowTypeCatalog` in full (search src/ and tests/). Quote real lines with file:line.
2. What EXACTLY is the "constructor map"? What are its keys and values, and how are gaps recorded, and by whom (a human? automatically?)? Quote the code and the docblocks.
3. How are workflow types SERVED? Find `TemporalWorker` and read it in full. Which classes call registerWorkflowTypes / addWorkflow / addActivity? Is the served set derived from the ACTUAL registered types in code, or hand-maintained as a list in the catalog? This distinction is the crux: a hand-maintained "served" set that claims a type is served when the code does not serve it would be a FALSE GREEN.
4. DIRECTION OF FAILURE — answer both explicitly:
   (a) Does an UNSERVED-but-ACKNOWLEDGED type silently pass? If a type is in ACKNOWLEDGED_UNSERVED but the gap note is stale/wrong, does anything catch it?
   (b) Does a type claimed SERVED but actually BROKEN/unregistered pass? Trace: if someone removes a registerWorkflowTypes call but leaves the catalog listing the type as served, or vice versa, what does the test/catalog report? Is there a test that verifies the catalog's served set equals the real registration set?
5. Try to construct a workflow type that is NEITHER served NOR acknowledged. Can it exist? What happens — is it reported? Trace install()/describe() to see what disclosure text is produced for an unknown type. Quote the code that produces the "NOT SERVED by any worker" string and the "KNOWN GAP:" string.
6. Read the tests that cover this (search tests/ for WorkflowTypeCatalog, TemporalWorker, schedule disclosure). Do they assert the catalog matches reality, or do they assert hand-maintained arrays? A test that asserts a hand-maintained array is non-empty/is a fixed set cannot detect a new unserved type. Quote the test bodies.
7. Identify the EXACT EDIT that would slip past: a concrete change that makes the mechanism report green while a schedule is in fact unserved. Be specific about which files/lines. Consider: adding a new schedule type producer; changing a workflow type string in one producer only (the commit itself notes such a drift: `teleframe.notify.check-no-show` vs `teleclient.notify.check-no-show` — check whether CHECK_NO_SHOW_ALIAS actually resolves both or whether a third variant would slip); arming a schedule whose type the catalog claims is served when TemporalWorker does not register it.
8. Check the two producers the commit mentions: NotifyCommand.php and BackupScheduleSpec.php and StoreMaintenanceScheduleSpec — verify the actual emitted type strings and whether they match what the catalog/TemporalWorker use. Report any mismatch still present in the current tree.
9. Verify the claim "grep for WorkerFactory|registerWorkflowTypes|@WorkflowInterface|@ActivityInterface was zero files, now is not" — check that TemporalWorker actually registers the types it claims (4 workflow types), and whether it REFUSES by name when temporal/sdk is absent (register() and run()).

Deliverable: findings list with SEVERITY (CRITICAL/HIGH/MEDIUM/LOW), file:line, quoted real evidence lines, what must change. Also a direct yes/no: "does the WorkflowTypeCatalog actually catch/keep visible an unserved workflow type?" with the decisive file:line. If it is theatre, say so plainly and show why. Name the strongest thing you tried to break it. Quote real code — never paraphrase from memory.

I'll start by examining the two commits and locating the relevant classes.

Now let me read the core files in full.

Now the tests and the producers.

Now the producers and the publisher.

Let me verify the app-call disclosure empirically and read the workflow classes.

Confirmed a false green. Now let me confirm the app-call schedule is actually reachable in production, and read the entry point.
