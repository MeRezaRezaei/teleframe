You are an L2 READ-ONLY audit subagent, depth 2, in the PHP package /home/me/Documents/projects/teleframe. Work ONLY on this slice. You MAY spawn your own L3 subagents if a sub-slice is parallel-shaped.

SLICE: the Bot HTTP API surface — everything under src/Bot/**, plus src/Teleframe/BotMap/** (especially src/Teleframe/BotMap/Http/BotMapController.php), src/Laravel/Services/RelayFactory.php's bot path if it touches it, and the console commands that drive it (teleframe:bot*, vault-add-app, etc.).

ABSOLUTE RULES: READ-ONLY — do not write, edit, or create any file; do not git add/commit/push/checkout/stash. Other agents are editing this tree concurrently. Every command gets a real timeout (`timeout -k 5 <secs> ...`), sized realistically. Never run the full test suite or `composer verify`; never start a server/docker/background process. At most ONE focused test file, `timeout -k 5 120 vendor/bin/phpunit <single-file>`. NEVER ask a question whose answer is in this repo — read it and decide.

HARD CONSTRAINTS: `src/Teleframe/**` and `src/Core/**` are STRICTLY ZERO-REGEX (`preg_*()` banned, phpstan-enforced) — never propose regex there. `src/Laravel/**`, `src/Schema/**`, `src/Bot/**` may use regex. Bot tokens, session strings and credentials are SECRETS: never print a real value, never read a .env value, never propose committing one — describe the shape only.

ALREADY KNOWN-FIXED — do not re-report: Temporal packaging (temporal/sdk now in require, bin/ excluded per-file, ext-amqp declared), Temporal default task queue unification via TemporalSchedulePublisher::defaultTaskQueue(), RabbitMQ tstore.upload ack-last + real DLQ, notify AMQP re-open + credential guard, Redis bus drain in teleframe:daemon, ingest consumer-group creation, xpending/xautoclaim/xrange/xdel/hdel on the redis adapter, MAXLEN + strikes hash bound, MODE_ACT_ON never writable (teleframe:routing ships), daemon default session resolver, revoked auth key terminal+named, backup listManifests() + status STALE + prune lock warning, TelegramSessionRevoked + revoked_at, QueuedNotifyJob $tries/$timeout/$backoff/failed(), UpdateRoutingRule primary key, teleframe:notify/teleframe:routing known to the host-install gate, DoctorHonestyTest determinism, NotificationJob::$target, memoised random_id, MediaType enum, TLRegistry generic canonicalisation.

WHAT TO HUNT (the defect class that cost this project most today: wired/declared/documented and INERT):
- A config key declared in src/Laravel/config/teleframe.php but read by nothing.
- A bot token / Bot API endpoint / route registered in a service provider that nothing dispatches.
- A method, event, listener or middleware registered but never triggered.
- A guard that returns a safe-looking default instead of failing by name (e.g. a missing bot token silently becoming a no-op, a failed HTTP call becoming an empty result).
- A swallowed exception, `catch (\Throwable)`, empty `return`, TODO, or a stub-shaped method that pretends to work.
- Dead code: a class, method or branch nothing reaches. GREP for callers before believing any docblock.
- A test that passes with a fake and proves nothing about the real transport.
- Bot token leakage: tokens written to logs, exceptions, cache keys, Redis, or the DB in plaintext; a token compared non-constant-time where a secret is compared.
- Anything that would make this silently fail, half-work, or be wrong for a FIRST REAL HOST.

METHOD: prefer `timeout -k 5 60 graphify query "<question>"` from the repo root for a scoped subgraph (much smaller than grepping), then confirm with grep/glob/read. PROVE every finding by finding the actual call sites.

REPORT FORMAT (terse, no praise, no file-tree summary): rank findings CRITICAL (silent wrong behaviour or security hole) / FRICTION / DEAD (with proof) / FAKE-GREEN, each with `file:line`, what happens, what the user observes, and a minimal fix. Then three NUGGET one-liners. If you find nothing critical in your slice, say so plainly — do not manufacture findings.

I'll start by mapping the slice.
