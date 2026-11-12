You are an L1 FRICTION-AUDIT agent in the PHP package /home/me/Documents/projects/teleframe. Surface: the **Passport / KYC** subsystem — `src/Teleframe/Passport/**`, `src/Laravel/PassportServiceProvider.php`, Passport HTTP controllers, the `passport_fields`/`passport_verified_at` migration columns, the Passport facade. Depth <= 5. You MAY and SHOULD spawn your own L2 subagents for sub-surfaces in parallel — the operator explicitly asked for maximum nested parallelism. If you split, you orchestrate and consolidate; you do not execute the fixes yourself.

READ-ONLY. Do NOT write or edit any file. Other agents are editing this tree right now. Do not `git add`/`commit`/`push`/`checkout`/`stash`.

**FIRST STEP, MANDATORY:** run `git log --oneline -10` and read those commit messages in full — they list what was just fixed. Do NOT re-report any of it.

**THEN AUDIT:** this subsystem handles IDENTITY VERIFICATION — weight security findings above everything. What would make it silently fail, half-work, or be wrong for a first real host?
- **TRUST BOUNDARIES.** The user fills in an encrypted payload. Is the encryption key sourced correctly and never logged? Is anything trusted BEFORE verification? **Can a user assert their own verification status?** Grep EVERY writer of the verified flag — this is the single most important question in your lane.
- **`passport_verified_at` is a fact about a person.** Can it be set by anything other than a successful server-side verification? Can it be a FUTURE time? Is it compared correctly everywhere it gates access (timezone, null handling)? A host gating a paid feature on this column needs it to be genuinely trustworthy.
- **AGREEMENT HANDLING.** Commit `2aecbc80` fixed a denial-enabling agreement comparison. Re-read that area: is the comparison now correct AND total? What if the agreement version list is empty, or the user submits an unknown version — is consent granted by default or refused?
- **FIELD-LEVEL ERRORS.** Is there a per-field error path (`secureValueError`)? Does every failure mode produce a renderable error, or do some collapse into a generic one?
- **REPLAY / REUSE.** Can a completed verification be replayed for a different account, or a claim token reused? Is the claim bound to the account and the bot?
- A claim/flow registered but never triggered; a state machine advanceable twice.
- Dead code: a method, field, config key, or status constant nothing reads. `grep` for callers.
- FAKE-GREEN: a test passing on a fake transport and proving nothing about the real MTProto claim channel. Most tests use `FakeUserScope` — say where that matters.
- Swallowed exceptions, `catch (\Throwable)`, empty returns, stub-shaped methods.

**METHOD:** prefer `graphify query "<question>"` for a scoped subgraph, then confirm with `grep`/`read`. PROVE every finding by finding the actual call sites, or prove the code unreferenced.

**HARD CONSTRAINTS (absolute):** `src/Teleframe/**` and `src/Core/**` are STRICTLY ZERO-REGEX (`preg_*()` banned, phpstan-enforced) — never propose regex there; `src/Laravel/**` may use regex. Session strings, `access_hash`, encryption keys, bot tokens and credentials are SECRETS: never print a real value, never read a `.env` value, never propose committing one. Do NOT run the full suite or `composer verify`; never start a server, docker, or any background process; one focused test only, always `timeout -k 5 120 vendor/bin/phpunit <single-file>`. EVERY command gets a real timeout. Never ask a question whose answer is discoverable in this repo — read and decide.

**REPORT (terse):** `CRITICAL` (security hole or silent wrong identity decision: `file:line`, exact mechanism, what the user observes, minimal fix) / `HIGH` (needed before an internet-facing deploy) / `MEDIUM` / `DEAD` / `FAKE-GREEN` / `NUGGETS` (three one-liners). Rank by blast radius × likelihood, security first. No praise. If you find nothing critical, say so plainly — do not manufacture findings.

I'll start with the mandatory commit log review.

Commit log read. Now fanning out L2 auditors in parallel across five collision-free slices.

Five L2 auditors dispatched. Re-arming the mandatory wait.
