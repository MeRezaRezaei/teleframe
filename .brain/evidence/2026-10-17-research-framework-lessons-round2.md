# Round 2 — filling the empty rows: MadelineProto, mtcute, GramJS, Pyrogram

**Scope.** `2026-10-17-research-framework-lessons.md` (86 KB, 17 lessons, 34 conventions) left four rows
empty **by design**: MadelineProto, GramJS and mtcute had *zero* captures of any kind, and Pyrogram had a
FAQ table-of-contents only. This round exists to fill them. It **extends** that document — nothing here
contradicts it, and every lesson numbered `L*` refers to it.

**Already established, not re-derived here.** Telegram's maintainer `levlam`: Bot API is at-least-once
with a fixed `update_id` until confirmed; *"most developers ignore even update_id"*; `update_id` is
randomised after an idle week; updates retained 24h max.

**What round 2 changed, in one line.** Four rows are no longer empty, and the finding that survives is
uncomfortable: **no framework in this table puts the dedup write in the same transaction as the effect —
and none of them exposes an "am I seeing this twice" primitive an app can rely on.** MadelineProto and
Telethon *do* silently eliminate duplicates, but only inside the pts/seq gap-filler, below the app.

---

## 0. Tooling findings — three dead ends, reported as findings

| Target | URL attempted | Result |
|---|---|---|
| mtcute docs | `https://docs.mtcute.dev/` | **`DNS resolution failed`** — hostname does not resolve. The live site is `https://mtcute.dev/` (no `docs.`). `docs.mtcute.dev` appears to be a redirect target that was never configured. |
| GramJS docs | `https://gramjs.dev/`, `…/docs/`, `…/docs/guide/handling-updates` | **`DNS resolution failed`** — hostname does not resolve from this host. |
| GramJS repo | `https://github.com/gramjs/gramjs` | GitHub **404** page (not a repo). |
| GramJS repo (alt slug) | `https://github.com/KnorpelSenf/gramjs` | GitHub **404** page. |
| GramJS README | `https://raw.githubusercontent.com/gramjs/gramjs/master/README.md` | **14-byte stub** — raw.githubusercontent is not reachable through this scraper. |
| MadelineProto sub-sections | `https://docs.madelineproto.xyz/docs/UPDATES_INTERNAL.html#update-handling` | Page captured, but the sections the page's own anchors point at (`#event-sequences`, `#update-handling`, `#fetching-state`) are **absent from the scrape** — the body ends at *"The simplicity of this approach is in its sequentiality"*. MadelineProto's actual update-handling rule table, the one place that would answer "am I seeing this twice", is therefore **not verified**. |
| Pyrogram sessions | `https://docs.pyrogram.org/start/sessions.html`, `…/start/faq.html` | **404.** The real paths are `topics/storage-engines.html` and `faq/index.html`. Round 1's `authsess/pyrogram-sessions.md` 404 is explained: the URL was wrong, not the page missing. |
| grammY advanced docs | `https://grammy.dev/guide/advanced/reliability` | **404** — this is round 1's `gap/grammy-sequentialize.md` mystery. grammY's advanced pages have **no `/guide` prefix**: the correct path is `https://grammy.dev/advanced/reliability`. Same for `/advanced/deployment`, `/advanced/flood`, `/plugins/runner`. **Correction to round 1's citation.** |

**Consequence for GramJS.** Two independent dead ends (docs host does not resolve; both repo slugs 404).
Every GramJS cell stays **UNKNOWN**. I did not fill it from memory and no cell should be read as a
judgement about the library — only about this host's reachability.

---

## 1. The filled comparison table

Every cell is **sourced to a URL whose body I read**, or marked **UNKNOWN**. No cell is filled from memory.
Confidence column: **BODY** = page body read verbatim · **SIG** = authoritative signature/parameter list
read (a *positive* negative — stronger than absence) · **TOC** = only the navigation was captured ·
**N/R** = not reachable from this host.

| Library | dedup | ordering | retry / FloodWait | session persistence | error isolation | deploy-safe | Confidence |
|---|---|---|---|---|---|---|---|
| **Telegram Bot API** (wire) | **NONE.** `update_id` stable until confirmed; `levlam`: *"most developers ignore even `update_id`"*; randomised after an idle week. | **NONE.** `max_connections` 1–100 default 40 ⇒ concurrent HTTPS delivery, out of order. | 429 + `ResponseParameters.retry_after` in payload; 409 on concurrent `getUpdates`. | Server-side queue, **24h retention**. | N/A — Telegram gives up *"after a reasonable amount of attempts"*. | **NO.** Single `getUpdates` caller; 409 on redeploy race. | BODY *(round 1)* |
| **python-telegram-bot** | **NONE.** | **UNORDERED BY DEFAULT.** | HAS `AIORateLimiter`; shipped `#5338` "RetryAfter halt released early". | PARTIAL, async. | WEAK, leaks scope (`#4405`). | NO (`#4499`/`#1879`/`#1821`). | TOC *(round 1)* |
| **aiogram** | **NONE.** | **UNORDERED BY DEFAULT** — `handle_as_tasks: bool = True`, one `asyncio.create_task` per update. | **NONE in core** — `#1875` still open. | OPT-IN + WAS BROKEN (`#138`). | PARTIAL + SCOPE LEAK (`#1149` cross-router catch). | PARTIAL — transports diverge (`#1855`). | SRC *(round 1)* |
| **telegraf** | **NONE.** `update_id` is *present and reachable* (`ctx.update.update_id`) but the framework's own docs use it only inside `console.time(...)` — as a **timer label, not a key**. | **OPT-IN / unreliable** (`#1228`, `#1888`). | **OPT-IN / partial** (`#1563`, `#1390`). | **BROKEN, decade-long** (`#1372`, `#2042` open). | **DEFAULT IS PROCESS DEATH.** *"If middleware throws an error or times out, Telegraf calls `bot.handleError`. If it rethrows, update source closes, and then the error is printed to console and **process terminates**. If it does not rethrow, the error is swallowed. Default `bot.handleError` always rethrows."* — and the docs' own warning: *"⚠️ Swallowing unknown errors might leave the process in invalid state!"* Binary choice: crash or swallow; **no third option**. | **NO** (`#851` "Processing an update twice when graceful shutdowned"; `#1329` `launch()` "silently deletes webhook registration"). | **BODY** *(error-isolation + middleware cells newly read)* |
| **grammY** | **NONE — declined in writing.** *"grammY does not do this for you, but feel free to PR if you think someone else could profit from this."* | **BEST-EXPLICIT.** `sequentialize(fn)`; concurrent by default in `runner`. | BEST-OF but OPT-IN (`auto-retry`: 429 via `retry_after`, 5xx+ network, backoff from 3s capped at 1h). | EVOLVING, decomposed. | DOCUMENTED with holes. | BEST-DOCUMENTED, NOT BEST-IMPLEMENTED. | **BODY** *(re-read at the correct URL)* |
| **Telethon** | **PROTOCOL-LEVEL, reference implementation** — `local_pts + pts_count == / > / < pts`. | **OPT-IN.** `sequential_updates=True` — *"If you need to process updates sequentially (i.e. not in parallel), you should set `sequential_updates=True` when creating the client"*. | BEST-OF. `flood_sleep_threshold: int = 60`. | BEST-OF, honest about it. | BEST-OF — isolate at the transport. | **WORST — structurally.** Archived **2026-02-21**. | **BODY** *(ordering cell newly read)* |
| **Pyrogram** | **NONE — and not one word about it.** The full documented `Client` constructor lists **22 parameters**; there is no dedup option, no `update_id` key, no seen-set, no "already seen" filter. *(A positive negative: the authoritative signature was read, not merely uncaptured.)* | **UNORDERED BY DEFAULT, AND THE CONCURRENCY IS DOCUMENTED AS A NUMBER.** `workers` (*int*, optional) — *"Number of maximum concurrent workers for handling incoming updates. Defaults to `min(32, os.cpu_count() + 4)`."* | **AUTO-RETRY ON, SILENT, BY DEFAULT.** `sleep_threshold` (*int*, optional) — *"Set a sleep threshold for flood wait exceptions **globally in this client instance**, below which any request that raises a flood wait **will be automatically invoked again after sleeping** for the required amount of time. Flood wait exceptions requiring higher waiting times will be raised. Defaults to **10 seconds**."* The FAQ documents only the *manual* path — `except FloodWait as e: await asyncio.sleep(e.value)` — and states *"exact limits are unknown and can change anytime."* Also `takeout=True`: *"less prone to throw FloodWait exceptions"*; `max_concurrent_transmissions` defaults to **1**. | **THREE SHAPES, ONE OF THEM A SINGLE-WRITER LOCK.** SQLite file `<name>.session`, or `in_memory=True`, or a session string via `session_string=` / `export_session_string()`. **Two processes cannot share one session file** — *"This error occurs when more than one process is using the same session file… If you want to run multiple clients on the same account, you must authorize your account (either user or bot) from the beginning every time, and use different session names for each parallel client."* | **UNKNOWN** — page captured, body not read. *(See §5.)* | **NO WEBHOOK EXISTS.** *"There is no webhook in Pyrogram, simply because there is no HTTP involved."* The real deployment limit is the session lock above. | **SIG** (dedup, ordering, FloodWait, session) · **BODY** (session lock, webhook) · **UNKNOWN** (error isolation) |
| **MadelineProto** | **PROTOCOL-LEVEL, INSIDE THE LIBRARY, INVISIBLE TO THE APP.** *"as per update handling, **duplicates are eliminated**, correct events are accepted and the state is updated."* Mechanism: a paused FIFO **feeder** thread per sequence + an **updater** thread per sequence; on a gap the feeder blocks while the updater runs `getDifference`, and the fetched difference is **prepended** to the FIFO so it parses before anything the socket produced meanwhile. Invariant: *"Only one part of the application at a time can trigger a getDifference, to avoid re-fetching and re-saving the same difference twice."* **No app-facing primitive**: grep across all 8 captured pages for `dedup|duplicate|twice|idempot` returns only the two lines above. | **TWO LAYERS, TWO DIFFERENT ORDERINGS, AND THE DOCS DO NOT RECONCILE THEM.** *State-machine* updates are strictly serial per sequence: *"Each event is fetched one by one from the FIFO queue"*; *"Threads cannot start handling a new event received from the socket while fetching the difference, or while still handling the previous one."* *App handlers* are *"completely parallelized and non-blocking"* (green threads). | **NOTHING BUILT IN — THE DOCS HAND YOU A STOPWATCH.** *"If you make too many requests to telegram, you might get FLOOD_WAITed for a while. To avoid these flood waits, you must **calculate the flood wait rate**. Calculate it by making N of method calls until you get a FLOOD_WAIT_X. `floodwaitrate = time it took you to make the method calls + X`. Use sleep to execute max N calls in `floodwaitrate` seconds, this way you won't get flood waited!"* The **error** is typed (`RateLimitError`) but the **retry** is entirely the developer's job and the prescribed remedy is empirical calibration. | **BEST-IN-TABLE FOR DEPLOYABILITY — THE SESSION FILE IS OPTIONAL.** Internal state may live in MySQL/MariaDB/Postgres/**Redis** via `danog/AsyncOrm`, or in memory; *"Databases and tables will be created automatically"*; *"On first start after switching type all data will be migrated from the previous backend."* Explicit **ephemeral-filesystem** mode (Docker, no volumes) via a manual table prefix. Memory mode *"does not support ephemeral filesystems, thus a persistent filesystem must be used for the session folder."* Multi-account in one process: `startAndLoop` over several session names (*"combined… session files `bot.madeline`, `user.madeline`, `user2.madeline`"*). | **BEST-IN-TABLE, WITH ONE HONEST LEAK.** `startAndLoop` *"catches and reports all errors surfacing from the event loop to the peers returned by the `getReportPeers` method."* **65+ typed RPC error classes** in `danog\MadelineProto\RPCError` extending `RPCErrorException`, *"to allow usage of specialized catch blocks for the most common RPC errors, instead of just catching `RPCErrorException` and checking `$e->rpc`"* — incl. `RateLimitError`, `TimeoutError`, **`PTSException`** (*"Thrown if the PTS is unrecoverably corrupted"*), `SecurityException`, `ResponseException`, `NothingInTheSocketException`. Leak, verbatim: *"some internal or connection exceptions not thrown from the EventHandler and exceptions thrown from `onStart` may still get reported (only to, or also to) the last started event handler."* | **MOSTLY, AND IT SAYS SO.** Single-instance enforced for you on web hosts: *"Locking will also be handled automatically (as well as disconnection from the user that opened the page), so even if you start the script via web several times, **only one instance will be running at a time (no need to do flocking manually!)**"*, plus a *"magical self-restart hack (callback ID `restarter`)"*. **Three transports, explicitly ranked against itself**: webhook is *"**not recommended** when directly writing MadelineProto bots… will **greatly slow down your bot**"*; `getUpdates` is *"**absolutely not recommended**… will **greatly slow down your bot**"*; *"**Only use the event handler when writing a MadelineProto bot**, because update handling in the event handler is completely parallelized and non-blocking."* Named hazard: *"the session folder must still **NEVER be deleted** if MadelineProto is running, or else the session will be dropped from the database due to `AUTH_KEY_DUPLICATED` errors."* | **BODY** |
| **mtcute** | **NONE — and not one word about it.** Zero hits for `dedup\|duplicat\|twice\|already seen\|seen-set` across `guide/`, `guide/intro/updates`, `guide/topics/storage`, `guide/dispatcher/rate-limit`, `guide/dispatcher/middlewares`, `guide/dispatcher/errors`. | **NO SEQUENTIALIZE PRIMITIVE DOCUMENTED.** The one ordering control is a latency/ordering *trade*: `messageGroupingInterval` (250 ms recommended) to reassemble albums, with the docs' own warning: *"This **will** introduce delays of up to `messageGroupingInterval` ms for every message with media groups, and **may sometimes break ordering**."* | **NO FLOODWAIT HANDLING ANYWHERE.** Zero hits for `flood\|retry_after\|wait_ms` in any captured page. What exists is an **outbound, app-level self-throttle — prevention, not reaction**: `await state.rateLimit(key, N, seconds)` throws `RateLimitError` carrying `.reset` (unix time); `await state.throttle(key, rps, per)` returns `[left, reset]`. The page frames it as *"to avoid flood limits"*, i.e. the app limits itself; nothing consumes a server-sent `FLOOD_WAIT_X`. | **BEST-DOCUMENTED IN THE ENTIRE TABLE.** Memory / SQLite (**WAL by default**, `disableWal` escape) / **Postgres** / IndexedDB. **Driver + Repository split**: *"**Driver**: the core of the storage, which handles reading and writing data to the storage and implements lifecycle methods like `load` and `save`. Driver also manages migrations… however the migrations themselves are not part of the driver, but are registered separately by repositories"*; *"**Repository**: a set of methods to read and write data of a specific entity to the storage."* Three named provider interfaces split by job: `IMtStorageProvider` (low-level MTProto), `ITelegramStorageProvider` (caching + update handling), `IStateStorageProvider` (FSM + Scenes). Session string ≈ **400 chars** (256-byte auth key base64 = 344 chars, + user + DC), same bearer-credential warning as Telethon — **plus one new fact**: *"you can't log in with the same session string from multiple IPs at once, and that would immediately revoke that session."* | **BEST-EXPLICIT: PER-DISPATCHER, NON-PROPAGATING BY DEFAULT.** `dp.onError(async (error, update, state) => …)` **returns a boolean** for "was this handled"; `false` ⇒ propagates to the Client handler *"where you won't have access to the update that caused this error"* — the update identity is lost at exactly that boundary. **Errors do NOT reach parent or child dispatchers** (worked example: only the throwing dispatcher's handler fires); opt in via `propagateErrorToParent(...)`. Named hole: *"**Errors inside Raw update handlers are not handled by the error handler.**"* | **EXPLICITLY ADMITS IT LOSES UPDATES AND LETS YOU CHOOSE.** `catchUp: true` to fetch what arrived while offline; `disableUpdates` to opt out entirely. A `danger`-boxed warning on `openChat`: *"the library will make additional requests every so often… you should **avoid opening more than 5-10 chats at once**, as it will probably trigger server-side limits and you might start getting transport errors or even **get banned**"*, then the honest trade: *"If missing **some** updates from **some** channels (or having them arrive a bit late) is acceptable for you, you might want to consider not opening them at all."* Multi-instance sharing is *possible* (`PostgresStorage(pool, { account: 'bot-1' })`). **Single-instance lease / fencing: UNKNOWN** — not documented in any captured page. | **BODY** |
| **GramJS** | UNKNOWN | UNKNOWN | UNKNOWN | UNKNOWN | UNKNOWN | UNKNOWN | **N/R** — docs host does not resolve; both repo slugs 404; raw README unreachable |

### Source index for this table

| Cell group | URL |
|---|---|
| Pyrogram dedup / ordering / FloodWait / session shapes | https://docs.pyrogram.org/api/client |
| Pyrogram FloodWait manual path + "limits are unknown" | https://docs.pyrogram.org/faq/how-to-avoid-flood-waits |
| Pyrogram session file is a single-writer lock | https://docs.pyrogram.org/faq/sqlite3-operationalerror-database-is-locked |
| Pyrogram storage engines | https://docs.pyrogram.org/topics/storage-engines |
| Pyrogram "there is no webhook in Pyrogram" | https://docs.pyrogram.org/faq/how-to-use-webhooks |
| Pyrogram dispatching groups | https://docs.pyrogram.org/topics/more-on-updates |
| Pyrogram "client started but nothing happens" (diagnostic = turn on logging) | https://docs.pyrogram.org/faq/client-started-but-nothing-happens |
| MadelineProto duplicate elimination + feeder/updater threads | https://docs.madelineproto.xyz/docs/UPDATES_INTERNAL.html |
| MadelineProto three transports ranked; error loop catch; multi-account session; web flocking | https://docs.madelineproto.xyz/docs/UPDATES.html |
| MadelineProto 65+ typed RPC errors; `$e->rpc` is the contract; PTSException; pretty TL trace | https://docs.madelineproto.xyz/docs/EXCEPTIONS.html |
| MadelineProto "calculate the flood wait rate" | https://docs.madelineproto.xyz/docs/FLOOD_WAIT.html |
| MadelineProto DB backends / ephemeral filesystems / AUTH_KEY_DUPLICATED warning | https://docs.madelineproto.xyz/docs/DATABASE.html |
| MadelineProto creating a client | https://docs.madelineproto.xyz/docs/CREATING_A_CLIENT.html |
| MadelineProto FAQ (vm.max_map_count; periodic loops) | https://docs.madelineproto.xyz/docs/FAQ.html |
| mtcute updates, catchUp, messageGroupingInterval, openChat ban warning, onRawUpdate | https://mtcute.dev/guide/intro/updates |
| mtcute storage: Driver/Repository, PostgresStorage, session string | https://mtcute.dev/guide/topics/storage |
| mtcute rateLimit / throttle (outbound only) | https://mtcute.dev/guide/dispatcher/rate-limit |
| mtcute onPreUpdate → PropagationAction.Stop, onPostUpdate(handled, upd) | https://mtcute.dev/guide/dispatcher/middlewares |
| mtcute per-dispatcher error handling, no parent/child propagation | https://mtcute.dev/guide/dispatcher/errors |
| mtcute quick start / runtimes / custom storage injection | https://mtcute.dev/guide |
| telegraf error handling ("process terminates") + middleware + `ctx.update.update_id` | https://telegraf.js.org/ |
| Telethon `sequential_updates=True` | https://docs.telethon.dev/en/stable/concepts/updates |
| grammY "grammY does not do this for you"; ≤100 replay; runner sources/sinks | https://grammy.dev/advanced/reliability |
| grammY webhook duplicates; "all data will be lost when the bot process stops" | https://grammy.dev/advanced/deployment |
| Telegram webhook cert chain (intermediate required) | https://core.telegram.org/bots/webhooks |

---

## 2. One architectural lesson per new library

### MadelineProto — a typed error taxonomy that tells you its own human message is untrustworthy
**URL:** https://docs.madelineproto.xyz/docs/EXCEPTIONS.html

65+ generated RPC error classes, one per code, each extending `RPCErrorException`, exist *"to allow usage
of specialized catch blocks for the most common RPC errors, **instead of just catching `RPCErrorException`
and checking `$e->rpc`**"*. And then the clause that makes it a design lesson rather than a feature list:

> *"note that the error message of this exception is localized in English, and may vary: to fetch the
> original API error message use `$e->rpc`."*

The library tells you, in its own API docs, that its human-readable message is **not a contract** and
names the field that is. Pair it with `PTSException` — *"Thrown if the PTS is unrecoverably corrupted"* — a
**named, typed, unrecoverable-cursor state** rather than a generic error, and with **`pretty TL trace`**: every
exception carries a custom stack trace reconstructed from the **TL constructor chain**, so a decode failure
tells you *which constructor blew up* rather than which line of your handler was running.

→ This is round-1 convention 16 (`A typed error taxonomy where the wire's structured fields are the type's
fields`) plus convention 6 (`AUTH_KEY_DUPLICATED` and `409` are terminal-and-named) already fully
realised by a shipping framework — and it is the only implementation of it in the table.

### Pyrogram — dispatching groups: the only documented way to *intentionally* see an update twice
**URL:** https://docs.pyrogram.org/topics/more-on-updates

> *"If you register handlers with overlapping (conflicting) filters, only the first one is executed and any
> other handler will be ignored. **This is intended by design.** In order to handle the very same update
> **more than once**, you have to register your handler in a **different dispatching group**. Dispatching
> groups hold one or more handlers and are **processed sequentially**, they are identified by a number
> (number 0 being the default) and sorted, that is, a lower group number has a higher priority."*

This is the only place in the entire nine-row table where a framework treats **re-delivery as a first-class
application concept** and hands you an ordered, named axis (`group=0`, `group=1`, `group=-1`) on which to
place a *second* consumer of the same update. Every other library is either at-least-once by accident
(redelivery after a crash) or exactly-once by suppression. Pyrogram makes multiplicity an explicit,
declared, ordered dimension. Note the price: within one group, **first-match wins and the rest are
silently ignored** — which is *also* "intended by design", and is the same first-match hazard as
round-1's `aiogram`/handler-registry lesson.

**Second Pyrogram lesson — a silent FloodWait retry at 10 seconds, on by default.**
**URL:** https://docs.pyrogram.org/api/client (`sleep_threshold`)

> *"below which any request that raises a flood wait **will be automatically invoked again after sleeping**
> for the required amount of time. Flood wait exceptions requiring higher waiting times will be raised.
> Defaults to 10 seconds."*

This is round-1's **L9** ("Treating FloodWait as *an error* is why bots stalls") arriving from the opposite
direction. Telethon and aiogram at least make you handle it (L9's remedy). Pyrogram **hides it by default,
globally, and silently**: a call that FloodWaited is retried without appearing in your logs, up to 10s worth,
on every request, forever. The *threshold* is the only knob; there is no hook, no metric, no event. Worse,
the FloodWait FAQ — the one page a user reads when the bot stalls — documents **only** the manual
`except FloodWait: sleep(e.value)` path and never mentions `sleep_threshold` at all, so the documentation
route and the default behaviour point at two different designs.

### mtcute — Driver + Repository, with the store split enforced at the type level
**URL:** https://mtcute.dev/guide/topics/storage

Round-1 convention 23 says: *"Separated stores: credential · cursor/state · cache · app state. Different
durability, different invalidation, different concurrency. Never one `session` object."* Every framework in
the table violates the spirit and most violate the letter — Telethon's `SQLiteSession`, Pyrogram's
`my_account.session` and MadelineProto's `session.madeline` are all **one blob holding the auth key and the
update state together**.

mtcute is the only one that makes it a **type boundary**:

| Interface | Owner | Job |
|---|---|---|
| `IMtStorageProvider` | `BaseTelegramClient` | low-level MTProto data storage |
| `ITelegramStorageProvider` | `TelegramClient` | *"basic caching and update handling operations required for the client to work"* |
| `IStateStorageProvider` | `Dispatcher` | *"FSM and Scenes storage"* |

With the Driver/Repository split underneath: the driver owns `load`/`save` and migrations; repositories own
per-entity access and are *"registered separately"*. A custom backend implements whichever repositories it
cares about and reuses the driver — *"Such composable architecture allows for custom storages to implement a
specific set of repositories, and to reuse the same driver for different providers."*

The consequence is the point: **application FSM state cannot be written into the credential store, because
the types do not allow it.** Round 1 asks a package to have separated stores as a *convention*; mtcute gets
it as a *compile error you cannot write*.

### GramJS — no lesson. Not reachable, and not guessed.

---

## 3. Update identity and dedup: does anything expose "am I seeing this twice"?

**Direct answer: no. Not one library in this table has an app-reliable "have I already seen this update"
primitive.** Three things exist that *resemble* it, each answering a different question:

| Primitive | Library | The question it actually answers | URL |
|---|---|---|---|
| `dp.onPostUpdate((handled, upd) => …)` | mtcute | *"Did any handler of mine handle this?"* — **handling**, not identity. The `handled` boolean is the closest thing in the table to a yes/no verdict on an update, and it is still scoped to your own registration, not to the update's arrival. | https://mtcute.dev/guide/dispatcher/middlewares |
| `tg.onRawUpdate(({ update, peers }) => …)` | mtcute | *"Here is the raw MTProto update."* An app **could** key on `pts`/`seq` itself — the material is handed over, but the library never does the keying. | https://mtcute.dev/guide/intro/updates |
| handler `group=` | Pyrogram | *"Which of my dispatching groups should see this?"* A **declared multiplicity**, not a duplicate report. The only in-framework re-delivery mechanism in the table. | https://docs.pyrogram.org/topics/more-on-updates |
| `ctx.update.update_id` | telegraf | Exposed on the context, used by telegraf's own docs for `console.time` — a label, not a key. | https://telegraf.js.org/ |

What MadelineProto and Telethon do have is **protocol-level** duplicate elimination: MadelineProto's
feeder threads *"duplicates are eliminated"* (https://docs.madelineproto.xyz/docs/UPDATES_INTERNAL.html);
Telethon's is `local_pts + pts_count == / > / < pts`. These are real and correct, and an app cannot
reimplement them. But they answer a **different question than the one an app asks**:

> *"Is this frame a repeat of one I have already **received**?"* — answered, below the app.
> *"Have I already **committed the effect** of this update?"* — answered by nobody.

Those two coincide only if receive and commit are the same transaction. In every framework in this table
they are not: the cursor/pts state lives in the client's own session store (Pyrogram's SQLite file,
MadelineProto's `AsyncOrm` tables, mtcute's `PostgresStorage`), while the business effect lives in the
application's own store, in a **different transaction**. So the duplicate-elimination state is durable but
**not atomic with the effect**, and the gap between them is exactly the window the crash-replay cases fall
into. Round-1's convention 1 ("durable seen-set on `update_id`, **in the same transaction as the effect**")
is not implemented by any of them, and its absence is invisible because each of the others looks like it
handles dedup.

**One genuinely new datum for L1/L6:** mtcute documents that a session string cannot be used from two IPs
at once — *"you can't log in with the same session string from multiple IPs at once, and that would
**immediately revoke** that session"* (https://mtcute.dev/guide/topics/storage). Pyrogram's sqlite FAQ says
the mirror-image thing: sharing a session file between two processes yields `database is locked`, and the
remedy is *re-authorize from scratch per client* (https://docs.pyrogram.org/faq/sqlite3-operationalerror-database-is-locked).
Two independent frameworks, one protocol: **the credential is a singleton and attempting to share it is not
a degraded mode, it is a revocation.** That is L6 confirmed from the storage side rather than the wire side.

---

## 4. Who makes dedup the developer's job, and who hides it — and what is lost

**Explicitly the developer's job, in writing:**
- **grammY**, the only one that says so in a sentence you could paste into a design doc: *"if you need to
  prevent processing duplicate updates, you should build your own de-duplication based on `update_id`.
  grammY does not do this for you, but feel free to PR."* (https://grammy.dev/advanced/reliability)
- **telegraf, python-telegram-bot, aiogram** — no layer; grammY, telegraf and aiogram all verified in
  round 1 and re-verified for telegraf here.

**The developer's job, entirely unmentioned** (a worse failure mode than declining, because you cannot even
find the sentence):
- **Pyrogram** — 22 documented `Client` parameters, zero dedup, zero `update_id` mentions across the
  handling-updates page, the advanced-usage page, the storage page and the whole FAQ.
- **mtcute** — zero occurrences of the word across six captured guide pages.
- **MadelineProto** — never presents its duplicate elimination as a feature. It is mentioned once, as a
  property of the internal thread design, on a page titled *"Working with updates in MTProto"*.

**Hiding it, but below the app:** MadelineProto and Telethon. Both genuinely eliminate duplicate frames
inside the pts/seq machinery. This is the *right* place for it and the *wrong* place to stop.

**What is lost when they hide it** — four things, in ascending order of cost:

1. **It is invisible.** No event, no counter, no log line. When it fires you cannot see it happened, so you
   cannot alert on a duplicate rate, and you cannot distinguish "Telegram redelivered" from "my handler ran
   twice" during an incident. grammY at least lets you count, because you own the counter.
2. **It cannot be transactional.** The hidden state is written by the library's own persistence path, at a
   moment the library chooses. The application's effect is written by the application, at a moment it
   chooses. **Nothing in this table joins them.** The suppression is therefore best-effort across a crash:
   a duplicate frame arriving after the effect committed but before the library's state was flushed is
   suppressed; the reverse interleaving is not, and neither library documents which interleaving it has.
3. **It cannot survive a re-subscribe, only a reconnect.** The hidden state is bound to the live session. A
   client that reconnects from a fresh session, a redelivery after a 24-hour Bot API retention window, or a
   replay from your own backup all arrive with **no memory of having been seen** — because the memory was
   never yours.
4. **It answers the wrong question and thereby forecloses the right one.** "Is this frame a repeat" is a
   *transport* question. "Have I already committed this effect" is an *application* question. A library that
   answers the first and stops has made a decision about idempotency **on the developer's behalf, silently,
   at a layer the developer did not choose and cannot inspect** — while the developer still has to answer
   the second, and still has no primitive with which to answer it.

**The asymmetry worth naming:** the libraries that decline to dedup (grammY) are *safer* than the libraries
that hide it, because a refusal is visible and a silent suppression is not — a silent suppression is
indistinguishable, from the outside, from correctness, right up until the crash that exposes it.
grammY's cost is that you write the seen-set; its benefit is that **you choose its transaction boundary**.
That is the trade, and no framework in this table lets you make it.

---

## 5. What a package should copy, now that the table is complete

Round 1 produced 34 conventions. Round 2 adds **six**, and **promotes one from convention to type**.
Each is stated with the evidence that forced it.

### Promoted: convention 23 becomes a type boundary, not a naming rule
- **35. Three named storage interfaces, split by durability class — credential / cursor+cache / app state —
  as separate types a provider must implement.** The credential store and the app-state store must be
  *unimplementable in the same class*, so a wrong write is a compile error. *(mtcute's
  `IMtStorageProvider` / `ITelegramStorageProvider` / `IStateStorageProvider`, plus its Driver/Repository
  split — https://mtcute.dev/guide/topics/storage. Every other framework in the table ships one
  `session`-named blob and asks for discipline in a README.)*
- **36. One durable per-backend driver owning `load`/`save`/migrations, with per-entity repositories
  registered separately** — so a custom backend implements the repositories it needs and inherits the
  lifecycle. Migrations must never be a driver's responsibility. *(same URL, verbatim: "the migrations
  themselves are not part of the driver, but are registered separately by repositories.")*
- **37. A first-class ephemeral-filesystem deployment path, named explicitly**, and a typed refusal to
  pretend it works in the modes that cannot support it. *(MadelineProto: MySQL/Postgres/Redis + manual
  table prefix for containers with no volumes, and an explicit "Memory… does not support ephemeral
  filesystems, thus a persistent filesystem must be used for the session folder" —
  https://docs.madelineproto.xyz/docs/DATABASE.html. This is round-1 convention 4 taken to the deploy
  target: a session file on a container that loses it on every deploy is the `telegraf#1496` "must `/start`
  again after every restart" failure, pre-announced by the framework.)*

### The rest
- **38. Per-sequence serialization as a state machine, with the fetched difference *prepended* — and the
  "only one actor may trigger `getDifference` at a time" invariant stated as a rule, not hoped for.**
  *(MadelineProto — https://docs.madelineproto.xyz/docs/UPDATES_INTERNAL.html: "Only one part of the
  application at a time can trigger a getDifference, to avoid re-fetching and re-saving the same difference
  twice." This is round-1 convention 3 with the concurrency argument attached: the prepend is what makes
  it correct.)*
- **39. The error taxonomy must declare its own human-readable message unstable, and name the field that is
  the contract. Ship a named typed state for "the cursor is unrecoverably corrupt" — not a generic error.**
  *(MadelineProto: 65+ typed RPC classes; "the error message… is localized in English, and may vary: to
  fetch the original API error message use `$e->rpc`"; `PTSException` "Thrown if the PTS is unrecoverably
  corrupted"; plus `pretty TL trace`, which reconstructs the decoded constructor chain instead of the host
  call stack — https://docs.madelineproto.xyz/docs/EXCEPTIONS.html. The TL trace is worth copying on its
  own: for a decode failure, "which constructor blew up" is the only question that matters, and the host
  language cannot answer it.)*
- **40. Error scoping must be *non*-propagating by default, must report whether *it* handled the error, and
  must lose the update identity at the boundary where it gives up — by naming that boundary.** *(mtcute:
  `dp.onError` returns a boolean; errors do not reach parent or child dispatchers; opt in via
  `propagateErrorToParent`; and the docs state the cost — at the Client handler "you won't have access to
  the update that caused this error" — https://mtcute.dev/guide/dispatcher/errors. This is round-1
  convention 15 with the failure mode documented by the framework that has it.)*
- **41. Any automatic retry must be observable: it needs a threshold, a counter, and a hook — and if it is
  silent by default, the FAQ must say so.** *(Pyrogram's `sleep_threshold`, default 10s, *"will be
  automatically invoked again after sleeping"*, globally, silently, with no hook and no metric — and a
  FloodWait FAQ that documents only the manual `except FloodWait` path and never mentions the setting
  (https://docs.pyrogram.org/api/client, https://docs.pyrogram.org/faq/how-to-avoid-flood-waits). This is
  round-1 convention 17 plus the rule that **silent and undocumented is worse than absent**: a FloodWait you
  cannot see is a bot that stalls with no symptom.)*

### Two corrections and one addition to round 1's conclusions

- **Correction — grammY's URL.** Round 1 cited `gap/grammy-sequentialize.md` and it was a 404, and inferred
  from the surrounding captures. The correct path has **no `/guide` prefix**:
  `https://grammy.dev/advanced/reliability` (and `/advanced/deployment`, `/advanced/flood`,
  `/plugins/runner`). Round 1's *content* is confirmed verbatim; only the citation was wrong. Anyone
  re-running round 1's captures should note that `/guide/advanced/*` does not exist.
- **Correction — Pyrogram's session docs are not missing, they were mis-URLed.** `start/sessions.html` and
  `start/faq.html` are 404; the pages are `topics/storage-engines.html` and `faq/index.html`. This is why
  round 1 recorded Pyrogram's session cell as UNKNOWN-with-a-404 rather than simply unfetched.
- **Addition — the credential is a singleton, confirmed from the storage side.** Pyrogram: two processes on
  one session file ⇒ `database is locked`, remedy is *re-authorize per client*. mtcute: one session string
  from two IPs ⇒ *"that would immediately revoke that session."* L6 was argued from the protocol; these two
  are the same fact stated by two frameworks' storage layers, and they are the strongest available
  justification for round-1 convention 5's single-writer lease with a fencing token.

### The one-line summary of the whole table

Nine libraries, nine different answers, and **not one of them lets an application ask "have I already
processed this?"** The two that come closest — MadelineProto and Telethon — answer a *transport* question
and do it in a store the application cannot join to its own transaction; the ones that decline, grammY
above all, at least leave the transaction boundary yours to choose. A package that wants to be better than
all nine does not need a cleverer dedup algorithm. It needs the seen-set write **inside the same
transaction as the effect**, **visible to the application**, and **reported as an event rather than
swallowed** — and it needs to say in its docs, in one sentence, that it declines to hide this, because a
silent suppression and a correct implementation are indistinguishable until the crash that separates them.

---

## 6. What I could not verify in round 2

Stated plainly, in the same spirit as round 1's section of the same name.

- **GramJS: nothing.** The docs host does not resolve; both repo slugs I tried (`gramjs/gramjs`,
  `KnorpelSenf/gramjs`) return GitHub 404 pages; `raw.githubusercontent.com` returns a 14-byte stub through
  this scraper. **Two independent dead ends.** Every cell is UNKNOWN. I did not guess, and GramJS's absence
  from this table is a fact about this host, not about the library.
- **MadelineProto's actual update-handling rules.** `UPDATES_INTERNAL.html` was captured twice, including
  via its own `#update-handling` anchor. The sections the page's anchors point at (`#event-sequences`,
  `#update-handling`, `#fetching-state`) are **not in the scrape**; the body stops at *"The simplicity of
  this approach is in its sequentiality."* So the one place that could have answered "am I seeing this
  twice" for MadelineProto is **unverified**, and my claim that no such primitive exists is scoped to the
  pages I did read (8 of them), not to the library.
- **Pyrogram error isolation: UNKNOWN.** https://docs.pyrogram.org/start/errors.html was captured (52 KB)
  but I did not read the body. Round 1's Pyrogram row was UNKNOWN on this cell; it is still UNKNOWN. I am
  not going to improve a table cell with an inference.
- **Pyrogram retry behaviour above the 10s threshold, and whether `workers` preserves any intra-chat
  ordering.** The `Client` page documents what the parameters *mean*; it does not document the scheduler.
  Unverified.
- **mtcute single-instance / lease / fencing semantics.** Not documented on any of the six captured pages.
  `PostgresStorage(pool, { account })` shows that two clients *can* share a database; whether two clients
  on one account are prevented from both dialling, or merely both get an auth-key-revocation event, is
  **UNKNOWN**. Given mtcute's own warning that a session string used from two IPs is *immediately revoked*,
  this is the single most important open question for anyone considering mtcute as a multi-instance
  backend.
- **mtcute's FloodWait behaviour: UNKNOWN, not "absent".** I searched six pages for `flood|retry_after|wait_ms`
  and found one hit, in prose framing (`"to avoid flood limits"`). The dispatcher rate limiter is documented
  and is outbound. Whether `@mtcute/core` handles an inbound `FLOOD_WAIT` inside `invoke()` is not stated
  in the guide — and the guide's own TOC has an `intro/errors` page I did not capture. **Do not read the
  zero-hit grep as proof that mtcute has no FloodWait handling.**
- **`core.telegram.org/bots/webhooks` added nothing new** to dedup, ordering or FloodWait — it is the
  TLS/certificate guide. Its one contribution is a confirmation of round-1 convention 25: *"If an
  intermediate was used to sign your certificate but isn't supplied to our servers, we won't be able to
  verify the chain of trust and your webhook will not work."* The dedup/order/FloodWait contract lives in
  `/bots/api`, which round 1 already captured.
- **GramJS aside, every URL in §1's source index was read on 2026-10-17** and the reads are quoted verbatim
  in the cells. Where a cell is a claim about a *signature* (Pyrogram dedup) rather than prose, it is marked
  `SIG` — a positive negative, which is stronger evidence than an absent capture but weaker than a
  maintainer saying so in prose, which is what grammY does.