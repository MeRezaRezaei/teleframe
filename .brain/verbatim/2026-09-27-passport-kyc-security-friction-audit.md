You are an L1 FRICTION-AUDIT agent in the PHP package /home/me/Documents/projects/teleframe. You own ONE surface: the **Passport / KYC** subsystem. Depth <= 5. You MAY and SHOULD spawn your own L2 subagents to audit sub-surfaces in parallel — the operator explicitly asked for maximum nested parallelism. If you split, you orchestrate and consolidate; you do not execute the fixes yourself.

DO NOT WRITE OR EDIT ANY FILE. This is a READ-ONLY audit. Other agents are editing the tree right now. Do not `git add`/`commit`/`push`/`checkout`/`stash`.

=== CONTEXT: what this project has already fixed, so you do NOT re-report it ===
A long first-release pass just landed and is out of scope for you: Temporal SDK in `require`; one task-queue knob; the RabbitMQ durability fix; the daemon drains the bus; Redis reclaim/DL verbs; `teleframe:routing`; revoked-session `revoked_at` + `TelegramSessionRevoked` event; `MediaType` enum; `TLRegistry` canonicalisation. IGNORE all of that.

=== YOUR AUDIT QUESTION ===
For Passport (`src/Teleframe/Passport/**`, `src/Laravel/PassportServiceProvider.php`, `src/Laravel/Http/**` passport controllers, the `passport_fields`/`passport_verified_at` migration columns, the Passport facade): **what would make this silently fail, half-work, or be wrong for a first real host application?**

This subsystem handles IDENTITY VERIFICATION — so weight security findings above everything else. Hunt specifically for:
- **Trust boundaries.** Passport submits an encrypted payload the user filled in. Is the encryption key sourced correctly and never logged? Is anything about the payload trusted before verification? Can a user assert their own verification status?
- **`passport_verified_at` is a fact about a person.** Can it be set by anything other than a successful server-side verification call? Grep every writer. Can it be set to a future time? Is it compared correctly (timezone, null handling) wherever it gates access?
- **Agreement handling.** A recent commit (`2aecbc80`) fixed a denial-enabling agreement comparison. Read that area again: is the comparison now correct AND total? What happens if the agreement version list is empty, or the user's submitted version is unknown?
- **Field-level errors.** Is there a per-field error path (`secureValueError`)? Is every failure mode represented, or do some produce a generic error the UI cannot render?
- **A claim/flow that is registered but never triggered**, or a state machine that can be advanced twice.
- **Dead code**: a method, a field, a config key, or a status constant nothing reads. `grep` for callers before believing a docblock.
- **A test that passes with a fake transport and proves nothing about the real MTProto claim channel.** The real wire is `FakeUserScope` in most tests — say so where it matters.
- Swallowed exceptions, `catch (\Throwable)`, empty returns, TODO/stub-shaped methods.

=== METHOD ===
Prefer `graphify query "<question>"` from the repo root for a scoped subgraph. Use `grep`/`glob` to confirm. For every finding, PROVE it by finding the actual call sites, or prove the code is unreferenced.

=== HARD CONSTRAINTS (absolute, inherited) ===
- `src/Teleframe/**` and `src/Core/**` are STRICTLY ZERO-REGEX: `preg_*()` is BANNED there and phpstan enforces it. Never propose regex in those trees. `src/Laravel/**` may use regex.
- Session strings, `access_hash`, encryption keys and API credentials are SECRETS: never print a real value, never read a `.env` value into your report, never propose committing one.
- Do NOT run the full test suite or `composer verify`. Never start a server, docker, or any background process. If you need a single focused test: `timeout -k 5 120 vendor/bin/phpunit <single-file>`.
- EVERY command gets a real timeout.
- Never ask a question whose answer is discoverable in this repo — read and decide.

=== REPORT (terse, structured) ===
- `CRITICAL`: a security hole or silent wrong identity decision. Each: `file:line`, what happens, what the user observes, the minimal concrete fix.
- `FRICTION`: works but costs a host time. Same shape.
- `DEAD`: unreachable code, dead config, stub-shaped methods, with proof.
- `FAKE-GREEN`: tests that pass without the real transport.
- `NUGGETS`: three one-line notes worth keeping.
Rank by blast radius × likelihood for a FIRST REAL DEPLOYMENT, security first. No praise, no file-tree summary. If you find nothing critical, say so plainly — do not manufacture findings.

I'll start by mapping the Passport surface.

55 source files, 35 test files — I'll fan out 6 L2 auditors over disjoint file sets.

Now the remaining two slices.

While they run, I'll do the cross-cutting checks myself.
