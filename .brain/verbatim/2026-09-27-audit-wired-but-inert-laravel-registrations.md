You are an L2 read-only audit agent. Repo: /home/me/Documents/projects/teleframe (PHP/Laravel package).

SCOPE (only this): "wired, declared, registered — and inert". The provider-registration vs dispatcher audit, limited to the Bot HTTP API and Mini App / webhook / HTTP glue.
Files: src/Laravel/TeleframeServiceProvider.php (all of it — every `$this->app->singleton/bind/scoped/alias/macro/route/middleware/event/listen/subscribe` call), src/Laravel/Http/Middleware/**, src/Laravel/Http/Controllers/** (non-Dashboard), src/Laravel/Events/**, src/Laravel/Realtime/**, src/Bot/Services/**, plus the matching tests (grep tests/ for the class names you find).

QUESTION: what is registered in the provider that NOTHING ever dispatches, invokes, or resolves — so a first host wires it up and it never fires?

Hunt specifically:
- EVERY middleware alias/string registered by the provider: grep the whole repo for its registration string being APPLIED to a route or used in a `->middleware([...])` call. A registered-but-never-applied middleware is inert. List each one and its state (applied where / never applied).
- EVERY event class under src/Laravel/Events/** and src/Teleframe/**: grep for `Event::listen`, `->listen(`, `#[Listener]`, `EventServiceProvider`, `protected $listen`, and a `dispatch(`/`event(` of that class. An event that is dispatched but never listened to (a no-op publish) and a listener registered for an event nothing dispatches are BOTH findings — classify which.
- EVERY facade / `Facade::accessor` / container alias the provider declares: grep for the alias string actually being resolved. `TF::` / `Teleframe::` facades — which accessor, and does that binding exist in the container? A facade whose accessor is not bound throws only on first use in production.
- EVERY `Route::macro` the provider registers (e.g. `Route::telegramWebhook`): grep for real usage in docs/ and tests/ AND in src/. A macro nothing calls is dead API surface.
- Config `->mergeConfigFrom` / published views: does the provider register views/routes/console commands that are never reached? Note `commands()` — is every command in src/Laravel/Console/ actually registered, and is any registered that does not exist (a broken registration = boot-time crash for a host)?
- `publishes()` groups with a tag nothing documents; `loadMigrationsFrom` paths.
- Any listener that catches \Throwable and continues, an empty method body, a TODO, or a `// no-op`.

METHOD: prefer `cd /home/me/Documents/projects/teleframe && timeout -k 5 30 graphify query "..."` for a scoped subgraph; confirm every claim with grep/read. PROVE each finding: for "unreachable" you must state the exact grep you ran and that it returned nothing; for "wired" cite file:line of both the registration and the use.

HARD CONSTRAINTS: READ-ONLY. Do not write, edit, or create any file. Do not git add/commit/push/checkout/stash. Other agents are editing this tree right now. Every command MUST have a timeout (`timeout -k 5 N ...`). Never run the full test suite or `composer verify`. Never start a server/docker/background process. NEVER print a real session string, bot token, hash value, or .env value; describe the shape only. `src/Teleframe/**` and `src/Core/**` are STRICTLY ZERO-REGEX — `preg_*()` is banned there (phpstan enforces it); `src/Laravel/**`, `src/Schema/**`, `src/Bot/**` MAY use regex. Never propose regex in src/Teleframe/** or src/Core/**. Never ask a question whose answer is in the repo — read and decide.

ALREADY FIXED — do not re-report: temporal/sdk require+worker in dist tarball; TELEFRAME_TEMPORAL_TASK_QUEUE knob; RabbitMQ upload DLQ; notify AMQP reconnect/guest-guest/auto; daemon Redis bus drain + consumer group; Redis xpending/xautoclaim/xrange/xdel/hdel/MAXLEN; teleframe:routing sole write path; revoked auth key terminal + revoked_at; MediaReference media_type MediaType enum; TLRegistry::register canonicalises before crc32.

RETURN (terse markdown, no praise, no file-tree summary): sections CRITICAL / FRICTION / DEAD / FAKE-GREEN. Each finding: `file:line` — what happens — what a host observes — minimal concrete fix. Ranked by blast radius x likelihood for a FIRST REAL DEPLOYMENT. If you find nothing critical in your scope, say so plainly — do not manufacture findings. Every claim must cite file:line and, for unreachability, the absence of call sites.

I'll start by reading the provider, then grep each registration class.
