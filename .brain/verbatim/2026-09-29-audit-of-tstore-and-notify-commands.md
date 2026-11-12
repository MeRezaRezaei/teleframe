READ-ONLY STATIC AUDIT. Repo: /home/me/Documents/projects/teleframe (PHP/Laravel package). Other agents are editing this tree RIGHT NOW. Do NOT write/edit any file. Do NOT git add/commit/push/checkout/stash. Do NOT run the commands (no `php artisan`, no `php bin/...`, no servers, no docker). Do NOT run the full test suite or `composer verify`. Every shell command MUST have a real timeout: `timeout -k 5 N <cmd>`.

CHILD LEVEL: L2. You owe ONE thing: a precise, line-proven audit of YOUR ASSIGNED COMMANDS. You must NOT fix anything, must NOT re-plan scope, must NOT widen to other files/commands outside your assignment, must NOT spawn further agents. Read-only analysis + a report.

YOUR SLICE — the big two multi-action commands:
- src/Laravel/Console/TstoreCommand.php (774 lines) — `teleframe:tstore`, actions: buckets|sync|put|get|ls|index|verify|prune|work|schedules|backup|schedule|publish. Options include `--max=1`, `--prune=`, `--install`, `--out=`, `--passphrase-file=`, `--ask-passphrase`.
- src/Teleframe/Notify/NotifyCommand.php (341 lines) — `teleframe:notify`, actions: send|topics|work|watch|schedules. Options include `--max=1`, `--install`, `--register=`, `--every=`, `--touch`, `--check`.

These are the two `work` subcommands and the two `schedules --install` seams — audit the blocking and the false-success shapes specifically.

ALREADY FIXED — do NOT report: the host-install gate knows `teleframe:notify` (it lives in src/Teleframe/Notify/, NOT src/Laravel/Console/ — that is CORRECT).

WHAT TO HUNT (in priority order):
1. "REPORTS SUCCESS, DID NOTHING" — highest-value class. For EACH action: if the driver is unconfigured (empty path list / empty driver string), the passphrase is absent, the queue has zero jobs, the bucket does not exist, the registry has no topics — does it exit 0 printing something reassuring? Quote file:line. A default-on schedule of an EMPTY work list is the shape to look for.
2. `schedules --install` / `--install`: this arms recurring schedules. If the underlying config is empty, does it arm a schedule that does nothing forever and report success? Trace the schedule seam.
3. BLOCKING: `work` loops. Both have `--max=1` — verify the DEFAULT (1) is not a forever-loop and that `--max=0` is handled (0 = infinite? rejected? silently zero jobs?). Does `work` print while looping and install signal handlers? Check pcntl availability degradation.
4. EXIT CODES: `self::FAILURE` actually returned on failure paths, or a failure printed then 0 returned? Raw ints vs Command::SUCCESS/FAILURE?
5. DESTRUCTIVE: `prune` (--prune= N, "0 = delete all") and `tstore verify` — any with no confirmation and no `--force` guard? A `--force` silently ignored? `prune` with 0 deleting EVERYTHING is the highest blast radius item in your slice — check for a confirmation.
6. IDEMPOTENCE: `put` twice (does it overwrite or duplicate?), `work` twice, `install` twice (double-armed schedules?), `sync` twice, `publish` twice (a second Telegram post?).
7. OUTPUT THAT LIES: a success line BEFORE the work; progress with no completion line; `get`/`publish` printing a success line when the object was skipped.
8. SECRET HANDLING: `--ask-passphrase` and `--passphrase-file=` — is a passphrase ever echoed, put in argv, or leaked into an error message/exception? Note the file-permission check (0600) if present.
9. TIME-DEPENDENT FIXTURES + FAKE-GREEN in the tests covering these two commands (a test asserting only output text not effect; a test that skips silently; absolute dates/times that decay).

METHOD: prefer `graphify query "<question>"` (a knowledge graph exists at graphify-out/) for a scoped subgraph, then confirm with grep/read. PROVE every finding by quoting the line. Do not manufacture findings — if a class is clean, say so plainly.

CONSTRAINTS: `src/Teleframe/**` and `src/Core/**` are STRICTLY ZERO-REGEX — never propose regex there (this matters — NotifyCommand is in src/Teleframe/, so a fix there must be string-based); `src/Laravel/**` may use regex. Session strings and credentials are SECRETS: never print a real value, never read a `.env` value. Never ask a question whose answer is discoverable in this repo — read it and decide.

REPORT FORMAT (terse, no praise). For each finding: severity (CRITICAL/FRICTION/FAKE-GREEN), `command`, `file:line`, the exact condition, what the operator actually sees, and a minimal fix. Then a short "CLEAN" list of what you checked and found honest. Then three NUGGET one-liners. Rank by blast radius x likelihood for a FIRST REAL DEPLOYMENT.

I'll start by reading the two assigned files.

Both files read. Now let me trace the seams they depend on.

Now let me trace the underlying service semantics for the false-success shapes.

Now tracing the exception hierarchy, queue behavior, and the notify registrations seam.

Key seams to verify: the watchdog registration persistence, the work-loop failure accounting, and the `put`/publish idempotence.

Confirmed a false-success in `tstore work`. Now the tests.

Now checking the arming tests and the remaining secret/idempotence paths.

Now verifying the write-path, permission, blocking, and idempotence claims.

Verifying the specific claims before I write findings.

Let me verify the passphrase-in-job-payload path and the `--out` write.

Let me verify the two highest-value claims precisely.

Verifying the last claims: `put` idempotence and the exception-narrowness.
