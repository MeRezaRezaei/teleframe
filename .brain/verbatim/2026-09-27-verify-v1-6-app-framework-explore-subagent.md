You are doing READ-ONLY evidence verification in the PHP repo /home/me/Documents/projects/teleframe (branch main, worktree is shared — do NOT modify ANY file, do NOT run git write commands, do NOT commit).

GOAL: re-derive, from the CODE ONLY, the honest completion score and CURRENT remaining blocker for "Version One" capability **V1.6 — Bot/user app framework**. The owner's words are in docs/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md:68-77 (READ IT YOURSELF first): apps that respond to updates AND schedule Telegram calls, using data models, database observers, Redis hot reload, so *"if i want to connect my ai to read my telegram messages and answer them i should be able to"*; *"its supposed to have this concern to handle the telegram part for me and just give me a facade in codes"*.

The goals index currently records V1.6 = **90/100** with the blocker: "The app-definition surface, the respond path through the shipped handler pipeline, and the ONE facade (`TelegramApp` / `Teleframe::app()`) all ship. The gap is the **schedule half**: an app's scheduled call cannot recur without a host-bound `TemporalScheduleClient` (see the Cycle 12 and Cycle 19-Task-3 corrections). 'Respond to updates AND schedule Telegram calls' is half met." Blocker type recorded: "CODE (the package ships no schedule driver; a host must bind one) — or a DECISION if the owner would rather the package depend on temporal/sdk directly".

THE AUDIT SAYS THIS BLOCKER IS NOW FALSE AND WAS WORSE THAN RECORDED: there was NO Temporal worker, workflow or activity anywhere, so every armed schedule fired a workflow type nothing implemented — the old loud refusal had been replaced by a SILENT GREEN. Commits 2350ff61, 9c44f927, c536d77b, 8e6b8c9e, a8b63957 (schedule-id collision), 729452d1 (a real Temporal client) address it. The audit proposed 88 — DOWN — because the recorded blocker was wrong.

YOU MUST VERIFY EACH CLAIM AGAINST THE CODE with file:line:

1. Verify the app-definition surface and the ONE facade: `TelegramApp` and `Teleframe::app()` — real, one class, and is it genuinely the single entry? file:line.
2. Verify the respond path: an app that receives an update and answers. Which pipeline handles it? Is it the shipped handler pipeline? file:line from facade to send.
3. The schedule half. An app's scheduled call: trace it end to end. `AppCall` (commit ab1961bc touched src/Teleframe/App/AppCall.php) -> schedule publisher -> Temporal. Is there now a WORKFLOW and ACTIVITY that actually performs an app call, or is there still none? Commit 2350ff61 added `RunAppCallActivity.php` and `AppRunCallWorkflow.php` — read them. Does the activity call a REAL service method, or a stub/no-op? file:line. THIS IS THE CENTRAL QUESTION.
4. `WorkflowTypeCatalog.php` per-schedule "honesty verdict" (added by 2350ff61): what does an unimplemented workflow type do now — LOUD refusal or SILENT green? Quote the deciding lines with file:line. If a workflow type is unknown/unimplemented, what happens to the schedule?
5. Commit a8b63957 "schedule-id collision" — what was the defect (two schedules producing the same id?) and is it fixed? file:line. Does a collision now fail loudly or overwrite silently?
6. Is `TemporalScheduleClient` still host-bound, or does the package now depend on temporal/sdk? What is the config key, where is it read, and what happens if it is UNSET — does the package refuse loudly, or silently accept schedules it cannot run? file:line. This is a gate-that-cannot-fire candidate.
7. Commit 729452d1 "Temporal client" — read it. Is the client real (does it dial a real Temporal server) or a wrapper over a host abstraction? Does it ship without ext-grpc? file:line.
8. Verify the data-models / database-observer / Redis-hot-reload halves the owner named, each with file:line. Are they real, or partly deferred?
9. Find the WORST remaining real defect in the V1.6 surface. Be adversarial: a gate that cannot fire, a path that throws, a config key declared but not read, a workflow registered but whose activity no-ops, a test that does not run.
10. Read `docs/verbatim-goals.md` lines 1332-1460 and report the CURRENT recorded V1.6 score and blocker verbatim-quoted.

HARD RULES: do not edit files. Every bash command wrapped in `timeout -k 5 <secs>`. Never run the full `vendor/bin/phpunit` or `composer verify`. Short focused suites only, e.g. `timeout -k 5 180 vendor/bin/phpunit tests/Store/ScheduleWorkerCoverageTest.php`.

RETURN: a compact report with (a) VERIFIED / PARTIAL / ABSENT per V1.6 sub-claim with file:line; (b) the loud-vs-silent answer for an unimplemented workflow type, with the quoted deciding lines; (c) your proposed score out of 100 and whether it RISES, STAYS or FALLS from 90 — the audit proposed 88 (DOWN) because the recorded blocker was wrong; say whether you agree with that or not and why; (d) the current blocker in one honest sentence plus honest type (CODE / WORDING / DECISION); (e) the residual limits no commit closes (e.g. no live Temporal server in this repo); (f) anything unverified. No file edits.

I'll start by reading the owner's words, then verify each claim against the code.

Now let me map the V1.6 surface. Fanning out parallel verification waves while I own the central question (schedule path).

Subagent 1's result was truncated on Claim 2. I'll take the central schedule question and Claim 2 myself.
