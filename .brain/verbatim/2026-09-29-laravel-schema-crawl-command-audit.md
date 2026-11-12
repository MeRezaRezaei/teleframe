READ-ONLY STATIC AUDIT. Repo: /home/me/Documents/projects/teleframe (PHP/Laravel package). Other agents are editing this tree RIGHT NOW. Do NOT write/edit any file. Do NOT git add/commit/push/checkout/stash. Do NOT run the commands (no `php artisan`, no `php bin/...`, no servers, no docker). Do NOT run the full test suite or `composer verify`. Every shell command MUST have a real timeout: `timeout -k 5 N <cmd>`. If you run ONE focused test file, it must be `timeout -k 5 120 vendor/bin/phpunit <single-file>`.

CHILD LEVEL: L2. You owe ONE thing: a precise, line-proven audit of YOUR ASSIGNED COMMANDS **PLUS the entire cross-command test surface**. You must NOT fix anything, must NOT re-plan scope, must NOT widen beyond these commands and their tests, must NOT spawn further agents. Read-only analysis + a report.

YOUR SLICE — the schema/crawl/routing/poll cluster:
- src/Laravel/Console/SchemaAuditCommand.php (377) — `teleframe:schema-audit`, `--write`
- src/Laravel/Console/SchemaUpdateCommand.php (173) — `--no-fetch`, `--dry-run`
- src/Laravel/Console/RegenerateCommand.php (75) — `--force`, `--schemas=`, `--out=`, `--ship`, `--prune`
- src/Laravel/Console/BackfillCommand.php (503) — `--account=`, `--peer=*`, `--full`, `--discover`, `--state`, `--budget=25`, `--no-persist`, `--restart`
- src/Laravel/Console/PollCommand.php (79) — `--bot=`, `--timeout=30`, `--limit=100`
- src/Laravel/Console/RoutingModeCommand.php (212) — `teleframe:routing`, required `account`, `--mode=act_on`, `--peer=`, `--peer-id=`, `--account-wide`, `--priority=0`

ALREADY FIXED — do NOT report: `teleframe:routing` exists and is registered (that was a past fix).

WHAT TO HUNT (in priority order):
1. "REPORTS SUCCESS, DID NOTHING" — highest-value class. For EACH handle() path: no accounts in DB, no peers given, network fetch skipped, schema dir empty, budget zero, nothing discovered — does it exit 0 while printing something reassuring? `backfill` with NO `--peer` and no `--full`/`--discover` (FIRST DEPLOYMENT: nothing configured) is the dominant case. Quote file:line.
2. DESTRUCTIVE / IRREVERSIBLE:
   - `backfill --restart` — "Forget every durable cursor for this account and crawl from offset 0 again" — any confirmation, any `--force`? A first-release host re-running a deploy script gets this.
   - `regenerate --ship --prune` — "remove stale GENERATED-banner migrations from the ship dir". No confirmation? Deleting migration files unattended?
   - `schema-update` writes into the package source tree (`src/Schema/schema/`, `src/Schema/Generated/**`). Confirm it does not mutate the repo by surprise; check `--dry-run` really is dry.
   - `routing --account-wide` — flips EVERY unmarked peer. It has an `--account-wide` confirm flag; verify the flag is actually REQUIRED for the catch-all (0,0) and cannot be bypassed by passing `--peer=0 --peer-id=0`.
3. `schema-update` network behaviour: does it fetch without a timeout (a hung fetch = a forever-blocked deploy)? Does `--no-fetch` regenerate from committed sources and is that path correct? What happens when the fetch fails — exit non-zero, or a half-regenerated tree reported as success?
4. EXIT CODES: `self::FAILURE` actually returned on failure paths, or a failure printed then 0 returned? Raw ints vs Command::SUCCESS/FAILURE? Pay attention to `schema-audit` which REPORTS findings — does a schema DIVERGENCE exit 0 (an audit that finds drift and says "fine")? That is the classic audit-command lie.
5. IDEMPOTENCE: `regenerate` twice (idempotent regeneration is a stated requirement), `schema-update` twice, `backfill` twice (does a second run duplicate stored messages?), `app register` n/a here.
6. BLOCKING: `backfill --full` crawling an entire history with no `--max`/time bound other than `--budget`; `poll` long-polls. Output while looping?
7. OUTPUT THAT LIES: a success line BEFORE the work; progress with no completion line; `backfill --discover` printing a dialog list then reporting "done" as if it had written.
8. `--peer=*` repeatable and `--budget` headroom rule: what happens at budget exhaustion — a clean stop with exit 0, or an error? Is partial progress persisted (and is that stated)?
9. TIME-DEPENDENT FIXTURES (HIGH PRIORITY, you own the test sweep): audit ALL command-related tests for fixtures pinning ABSOLUTE dates/times that will fail later. A real one was just fixed in tests/Backup/ManifestHistoryTest.php (absolute generations crossed a staleness bound). Search tests/ for absolute date literals (new \DateTimeImmutable('2026-...'), Carbon::parse('202X-...'), '2026-09-27'-style strings) used anywhere a time bound or expiry is consulted. Report every hit with file:line and whether it decays.
10. FAKE-GREEN: a command test asserting only the output string and not the effect; a test that skips without saying so; a test asserting exit 0 where exit 1 is correct.

METHOD: prefer `graphify query "<question>"` (a knowledge graph exists at graphify-out/) for a scoped subgraph, then confirm with grep/read. Build the test inventory MECHANICALLY (glob the test files), do not eyeball it. PROVE every finding by quoting the line. Do not manufacture findings — if a class is clean, say so plainly.

CONSTRAINTS: `src/Teleframe/**` and `src/Core/**` are STRICTLY ZERO-REGEX — never propose regex there; `src/Laravel/**` and `src/Schema/**` may use regex. Session strings and credentials are SECRETS: never print a real value, never read a `.env` value. Never ask a question whose answer is discoverable in this repo — read it and decide.

REPORT FORMAT (terse, no praise). For each finding: severity (CRITICAL/FRICTION/TIME BOMB/FAKE-GREEN), `command`, `file:line`, the exact condition, what the operator actually sees, and a minimal fix. Then a short "CLEAN" list of what you checked and found honest. Then three NUGGET one-liners. Rank by blast radius x likelihood for a FIRST REAL DEPLOYMENT.

I'll start by orienting in the repo and reading my assigned commands.
