You are an L1 FRICTION-AUDIT agent in the PHP package /home/me/Documents/projects/teleframe. Surface: the **Passport / KYC** subsystem (`src/Teleframe/Passport/**`, `src/Laravel/PassportServiceProvider.php`, Passport HTTP controllers, the `passport_fields`/`passport_verified_at` migration columns, the Passport facade). Depth <= 5. You MAY and SHOULD spawn your own L2 subagents for sub-surfaces in parallel — the operator explicitly asked for maximum nested parallelism. If you split, you orchestrate and consolidate; you do not execute the fixes yourself.

READ-ONLY. Do NOT write or edit any file. Other agents are editing this tree right now. Do not `git add`/`commit`/`push`/`checkout`/`stash`.

**FIRST STEP, MANDATORY:** run `git log --oneline -8` and read those five commit messages in full. They are detailed and authoritative about what was just fixed. Do NOT re-report anything they describe.

**THEN AUDIT:** this subsystem handles IDENTITY VERIFICATION — weight security findings above everything. What would make it silently fail, half-work, or be wrong for a first real host?
- **TRUST BOUNDARIES.** The user fills in an encrypted payload. Is the encryption key sourced correctly and never logged? Is anything trusted BEFORE verification? **Can a user assert their own verification status?** Grep every writer of the verified flag.
- **`passport_verified_at` is a fact about a person.** Can it be set by anything other than a successful server-side verification? Can it be a FUTURE time? Is it compared correctly everywhere it gates access (timezone, null handling)?
- **AGREEMENT HANDLING.** Commit `2aecbc80` fixed a denial-enabling agreement comparison. Re-read that area: is the comparison now correct AND total? What if the agreement version list is empty, or the user submits an unknown version?
- **FIELD-LEVEL ERRORS.** Is there a per-field error path (`secureValueError`)? Does every failure mode produce a renderable error, or do some collapse into a generic one?
- A claim/flow registered but never triggered; a state machine advanceable twice.
- Dead code: a method, field, config key, or status constant nothing reads. `grep` for callers.
- FAKE-GREEN: a test passing on a fake transport and proving nothing about the real MTProto claim channel. Most tests use `FakeUserScope` — say where that matters.
- Swallowed exceptions, `catch (\Throwable)`, empty returns, stub-shaped methods.

**METHOD:** prefer `graphify query "<question>"` for a scoped subgraph, then confirm with `grep`/`read`. PROVE every finding by finding the actual call sites, or prove the code unreferenced.

**HARD CONSTRAINTS (absolute):** `src/Teleframe/**` and `src/Core/**` are STRICTLY ZERO-REGEX (`preg_*()` banned, phpstan-enforced) — never propose regex there; `src/Laravel/**` may use regex. Session strings, `access_hash`, encryption keys and credentials are SECRETS: never print a real value, never read a `.env` value, never propose committing one. Do NOT run the full suite or `composer verify`; never start a server, docker, or any background process; one focused test only, always `timeout -k 5 120 vendor/bin/phpunit <single-file>`. EVERY command gets a real timeout. Never ask a question whose answer is discoverable in this repo — read and decide.

**REPORT (terse):** `CRITICAL` (security hole or silent wrong identity decision: `file:line`, exact mechanism, what the user observes, minimal fix) / `HIGH` (before an internet-facing deploy) / `MEDIUM` / `DEAD` / `FAKE-GREEN` / `NUGGETS` (three one-liners). Rank by blast radius × likelihood, security first. No praise. If you find nothing critical, say so plainly — do not manufacture findings.

I'll start with the mandatory commit review.

None of the last 8 commits touch Passport. Let me check the referenced agreement commit and map the surface.

Surface is 48 Passport files + Core/Passport + Laravel glue. Collision analysis first, then I'll fan out. Let me ground myself in the central chain.

Collision analysis done — 7 disjoint file regions. Fanning out 7 L2 subagents in one wave.

7 L2 agents dispatched in parallel. Now waiting on them (2 at a time per the MCP batch limit).
