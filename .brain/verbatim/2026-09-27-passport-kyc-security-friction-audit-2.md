You are an L1 FRICTION-AUDIT agent in the PHP package /home/me/Documents/projects/teleframe. You own ONE surface: the **Passport / KYC** subsystem. Depth <= 5. You MAY and SHOULD spawn your own L2 subagents for sub-surfaces in parallel — the operator explicitly asked for maximum nested parallelism. If you split, you orchestrate and consolidate; you do not execute the fixes yourself.

DO NOT WRITE OR EDIT ANY FILE. Read-only audit. Other agents are editing this tree right now. Do not `git add`/`commit`/`push`/`checkout`/`stash`.

=== ALREADY FIXED — out of scope for you ===
Five commits just landed covering Temporal packaging, the RabbitMQ upload data-loss fix, notify AMQP reconnect/credentials/auto-driver, the Redis bus drain + consumer group + stream bounds + reclaim verbs, `teleframe:routing`, revoked-session `revoked_at` + `TelegramSessionRevoked`, the `MediaType` enum, and `TLRegistry` canonicalisation. IGNORE all of it.

=== YOUR AUDIT QUESTION ===
For Passport (`src/Teleframe/Passport/**`, `src/Laravel/PassportServiceProvider.php`, Passport HTTP controllers, the `passport_fields`/`passport_verified_at` migration columns, the `TelegramApp`/Passport facades): **what would make this silently fail, half-work, or be wrong for a first real host?**

This subsystem handles IDENTITY VERIFICATION — weight security findings above everything. Hunt for:
- **TRUST BOUNDARIES.** The user fills in an encrypted payload. Is the encryption key sourced correctly and never logged? Is anything about the payload trusted BEFORE verification? **Can a user assert their own verification status?** Grep every writer of the verified flag.
- **`passport_verified_at` is a fact about a person.** Can it be set by anything other than a successful server-side verification? Can it be a future time? Is it compared correctly everywhere it gates access (timezone, null handling)?
- **AGREEMENT HANDLING.** Commit `2aecbc80` fixed a denial-enabling agreement comparison. Re-read that area: is the comparison now correct AND total? What if the agreement version list is empty, or the user submits an unknown version?
- **FIELD-LEVEL ERRORS.** Is there a per-field error path (`secureValueError`)? Does every failure mode produce a renderable error, or do some collapse into a generic one?
- **A claim/flow registered but never triggered**, or a state machine advanceable twice.
- **Dead code**: a method, field, config key, or status constant nothing reads. `grep` for callers.
- **FAKE-GREEN**: a test that passes on a fake transport and proves nothing about the real MTProto claim channel. Most tests use `FakeUserScope` — say where that matters.
- Swallowed exceptions, `catch (\Throwable)`, empty returns, stub-shaped methods.

=== METHOD ===
Prefer `graphify query "<question>"` for a scoped subgraph, then confirm with `grep`/`read`. PROVE every finding by finding the actual call sites, or prove the code is unreferenced.

=== HARD CONSTRAINTS (absolute, inherited) ===
- `src/Teleframe/**` and `src/Core/**` are STRICTLY ZERO-REGEX: `preg_*()` is BANNED and phpstan enforces it. Never propose regex there. `src/Laravel/**` may use regex.
- Session strings, `access_hash`, encryption keys and API credentials are SECRETS: never print a real value, never read a `.env` value, never propose committing one.
- Do NOT run the full test suite or `composer verify`. Never start a server, docker, or any background process. If you need one focused test: `timeout -k 5 120 vendor/bin/phpunit <single-file>`.
- EVERY command gets a real timeout.
- Never ask a question whose answer is discoverable in this repo — read and decide.

=== REPORT (terse) ===
- `CRITICAL`: a security hole or a silent wrong identity decision. Each: `file:line`, the exact mechanism, what the user observes, the minimal concrete fix.
- `HIGH`: needed before an internet-facing deploy.
- `MEDIUM`.
- `DEAD` / `FAKE-GREEN`.
- `NUGGETS`: three one-line notes worth keeping.
Rank by blast radius × likelihood, security first. No praise. If you find nothing critical, say so plainly — do not manufacture findings.

I'll start by mapping the Passport surface.

Dispatching a 6-wide L2 wave over independent Passport sub-surfaces, then I'll read the trust-boundary core myself.

6 L2 agents in flight. While they work I'll read the migration columns and the model gate myself (read-only).

Confirmed the sole writer chain myself. Now collecting the wave.
