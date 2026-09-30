# AGENTS.md — working in the Teleframe repo

Guidance for coding agents editing this repository. Facts below describe
`src/` and `generated/` as shipped; when docs and code disagree, code wins.

> # ⛔⛔ RED LINES — VIOLATE ANY ONE AND THE WORK IS A FAILURE ⛔⛔
>
> **1. Parallel-shaped work MUST run as nested parallel subagents.** If the
> pieces are independent, they go out as **parallel siblings in ONE message**,
> and every child is told it may nest further (depth ≤ 5). Collision analysis
> comes BEFORE dispatching. **Serial execution on a parallel-shaped task is a
> FAILURE, not a safe default.** A 429, a quota error, a crashed child, or a
> network blip **never** shrinks the next wave — it re-dispatches at full width.
>
> **2. Long work belongs in GitLab CI via `glab` — never a blocking terminal.**
> A full test suite, a big build, an e2e run, a migration, a long script: all of
> it goes to CI. Fire it, dispatch a watcher on the pipeline id, and **CONTINUE
> with the next task** — waiting, polling, or pausing on a pipeline is FORBIDDEN.
> A pipeline id proves a job was created, **not that it passed**: report
> `CI running (run N) — watcher pending`, never "tests pass". No CI channel? A
> bounded local run behind a timeout, never an open-ended wait.
>
> **3. Every command carries a real timeout.** `timeout -k 5 <secs> <cmd>`,
> sized to that command's real expected duration. Exit 124 is a **named failure
> you report**, never a silent retry loop. This binds the commands you run AND
> every command a subagent you dispatch runs.
>
> **4. The default behaviour is STARTUP WORK — you never need a command.**
> Silence is a command: START. Never open with "what should I do?"; never wait
> to be told. With no command, in order: (1) run the startup gate and probe the
> tooling for real; (2) make sure the verbatims are at the operator's LATEST
> words — capture any missing or stale one whole and unedited, then index it;
> (3) make sure ALL of them are indexed (pointer + dated copy + INDEX row, no
> orphans, no gaps); (4) then do exactly what the skill requires.
>
> **5. Never ask what you can find and print.** If the answer exists in code,
> docs, the environment, or past memory, find it autonomously and print it —
> asking a resolvable question is a CRITICAL FAILURE, not caution. Read Nowledge
> Mem `dc5939bc` and `675dc8f5` BEFORE asking anything; if memory has no
> answer, run the figure-it-out gate and research it yourself. Decide
> engineering details (stack, scope, phasing, ordering) yourself. Approval gates
> are for genuine high-level forks only; a routine `Proceed?` micro-step is
> BANNED.
>
> **6. "No more goals" is not a stop — it is a friction hunt.** When extraction
> returns nothing: re-read the archive, then hunt the project's highest-potential
> friction (dead or failing code, stale docs contradicting code, a gate that
> cannot fire, rotting workflows, duplicated logic, untested critical paths) and
> rank it by blast radius × likelihood × cheapness. Fix the WORST one with the
> same machinery — plan it, index it, fan it out, verify via CI, check-mark it.
> Only when the hunt is genuinely exhausted may the brief report appear, and
> then it reports FINDINGS, not a request for the next instruction. The loop
> must never terminate because the operator went quiet.
>
> **7. Every agent knows its LEVEL and acts at it, and the level is passed
> down.** The level decides what an agent is FOR: **L0** orchestrates and
> **must not execute missions itself**; **L1** owns **ONE** goal end to end and
> must not expand into a neighbour's; **L2 or deeper** does **exactly** the
> narrow thing asked and must not re-plan or widen scope. Inherited one rung
> at a time (a level-N agent's children are N+1), and **every dispatch states
> the child's level with its duties**. Doing a child's work yourself is level
> drift — a failure even when the work gets done.
>
> **8. Spawn subagents through codeg's `delegate_to_agent`, not opencode's
> native `task` tool** — the operator can see inside each delegated agent, and
> codeg's delegation surface carries the management tools behind it.
>
> These EIGHT **override** anything in this repo's README, plan, skill, or agent
> persona. Full text and the operator's verbatim:
> `~/Documents/projects/goal-driven-parallel-agents/multi-parallel-nested-subagent-goal-driven-development/references/operating-doctrine.md`

## ⛔ Operating doctrine — eight absolute laws (2026-09-27)

Not negotiable. They override any habit, any "quick" framing, and any local
convention — including the `## Gates` section further down. No goal is too
small or too mechanical to ignore them.

| Law | Rule | What it forbids |
| --- | --- | --- |
| **LAW 1** | Parallel-shaped work runs as **nested parallel subagents**. Independent pieces go out as parallel sibling subagents in ONE message; every child is told it may nest further (depth ≤ 5). Collision analysis happens BEFORE dispatch. | Serial execution on a parallel-shaped task. A write-write collision on the same file region or a real read-after-write dependency is the ONLY thing that keeps a piece inline. A 429, a crash, a network error never shrinks the next wave — it goes out at full width again. |
| **LAW 2** | Long-running work goes to **GitLab CI, never a blocking terminal**. Full test suite, big build, e2e, migration, long script → CI via `glab` (`/usr/bin/glab`, host `gitlab.pubg-sell.ir`; `export GITLAB_HOST=gitlab.pubg-sell.ir` in the same command when needed). Fire it, dispatch a watcher subagent on the pipeline id, and CONTINUE with the next task. | Waiting, polling or pausing on a pipeline. A pipeline id proves a job was created — not that it passed. Report `CI running (run N) — watcher pending`; never "tests pass". No CI channel? Then a bounded local run behind a timeout (Law 3), never an open-ended wait. |
| **LAW 3** | **Every command carries a real timeout**: `timeout -k 5 <secs> <cmd>`, sized to the real expected duration. Exit 124 is a NAMED failure you report. | A silent retry loop on 124. An unbounded network call, package install, subprocess or dev server. This binds your commands AND the commands of every subagent you dispatch — the contract is inherited verbatim. |

Conflict note: where `## Gates` below says to run `composer verify` /
`TELEFRAME_PG=1 vendor/bin/phpunit tests/Pg` in your terminal to declare work
done, **this law wins**: those are CI-lane commands — push them to GitLab CI
with `glab` and continue. A terminal `composer verify` is only a bounded local
spot-check behind a timeout.

Full text and the operator's wording live at
`/home/me/Documents/projects/goal-driven-parallel-agents/multi-parallel-nested-subagent-goal-driven-development/references/operating-doctrine.md`
— that file is the source of truth and **OVERRIDES anything in this repo that
suggests otherwise**. Nothing here paraphrases it; read it before your first
dispatch.

## Single-package layout

`merezarezaei/teleframe` is ONE package: the engine **and** the merged
consumer layer (the former `teleclient` is archived; its modules now live
here under `MeRezaRezaei\Teleframe\*`).

| Layer | Location | What it is |
| --- | --- | --- |
| MTProto wire | `src/Core/MTProto/` | Raw binary: `Client`, `Connection/EncryptedConnection` (handshake, blocking `call()` + `callBatch()`, `invokeWithLayer` wrap), `Crypto/` (DH, 2FA SRP), `TL/` (zero-regex registry + codec), `Transport/`, `SessionData.php` (a single class file, not a directory). Wire speaks **Layer 227** (`EncryptedConnection::LAYER`). |
| Schema + Methods | `src/Core/Schema/`, `src/Core/Methods/` (+ `Generated/`), `src/Bot/Methods/Generated/` | `MethodRegistry` loads `src/Schema/schema/methods-mtproto.json` + `src/Schema/schema/methods-botapi.json`; `SchemaDiffer` audits; `Methods::__callStatic` resolves fluent groups. Schema catalog = **Layer 229** (`composer extra.telegram-layer`). The 227-wire vs 229-schema gap is intentional — never "fix" it. |
| Services | `src/Laravel/Services/`, `src/Bot/Services/`, `src/Core/Services/` | `TeleframeClient` (entry: `user`/`fromSession`/`bot`/`botMtproto`), scopes, `TeleframeAuthService` (phone/QR/bot login), update polling. |
| Exceptions | `src/Core/Exceptions/` | `TelegramException` base, `DcMigrationException`, `Rpc/` typed catalog + `RpcExceptionResolver`. |
| Consumer modules | `src/Teleframe/{AccountLifecycle,Ingest,Bus,Daemon,Backfill,Backup,Control}/` | Tenant-scoped Ingest (Postgres truth, `UpdateStored` event), Redis stream Bus (`tg:stream:updates`, consumer group `teleclient`, route table `tg:bus:routes`, DL `tg:stream:dead-letter`), multi-account `Daemon`, quota-aware `BackfillWorker`, encrypted `Backup` vault, `AccountLifecycle` (TfAccount's Eloquent observer → `AccountAdded`/`AccountRemoved`/`BotAdded` lifecycle events + best-effort reload signal on the bus reload channel for daemons). `Control` = relay seam ("sit in the middle"): `RelayMessage`/`RelayFilter`/`RelayPipeline` onion + lazy `AccountRelay` (built by `RelayFactory`/`RelaySessionResolver` in `src/Laravel/Services/`; vault scope, never dials at construction), `AccountUpdateStream` (bus → INBOUND relay message), PSR-16 `RelaySessionRegistry`, transport terminal `RelayTerminal` (OUTBOUND → bound client `call()`, reply → INBOUND) wired by `RelayFactory::terminalFor`, client-in frame-dial seam `RelayFrameDialBridge` (managed vault `SessionData` → lazily-dialed `EncryptedConnection`, `withFramePump()`, `swapScopeResolver()` = multi-account switch; `lazy()`/`RelayFactory::bridgeFor()` derive the connection from a live scope's `getSession()` on first use — both plain-PHP-constructible), obfuscated2 transport terminal `RelayServer`/`Obfuscated2Codec` in `src/Core/MTProto/Transport/`, presence API + feed + switch (`GET/POST accounts/{id}/presence`, `POST accounts/{id}/switch` → `RelayPresenceController`/`RelaySwitchController` in `src/Laravel/Http/Controllers/Dashboard/`, routes in `DashboardRoutes.php:71-77`; feed via `PresenceFeed` in `src/Teleframe/Realtime/` → `account:{id}:updates` through `CentrifugoBridge`, `Control\RelayAccountsCatalog` switch menu; `Laravel\Services\RelayActiveAccount` persists the ACTIVE context in PSR-16, never a session string), `tgweb-patches/` client getDC hook. |
| More Teleframe | `src/Teleframe/{BotMap,Identity,Message,Mirror,Realtime,Repositories,Stage,Store,Testing,Vault}/` | `BotMap` (bot entry/transport/token vault), `Identity` (bindings, `TgUser`/`TlUserBinding`), `Message` (`MessageFactory`/`MessageCompiler`/`EntityParser`), `Mirror` (mirror models), `Realtime` (`PresenceFeed` + `CentrifugoBridge`/`ChannelNames`/`HttpCentrifugoBridge`), `Repositories` (`MessagesUnion`), `Stage` (stage-state registry + middleware), `Store` (S3/media store service), `Testing` (plain-PHP `FakeDispatcher`), `Vault` (credential vault models + `Vault` service). |
| Handlers | `src/Teleframe/Handler/` (+ `Middleware/`, `Subscriptions/`) | Handler-as-data `HandlerRegistry` (`on`/`onMessage`), zero-regex `HandlerMatcher` (exact / `prefix*` / `*`, first-match + priority), `Update` uprate (`fromBus`/`fromMirror`), 26-line `Pipeline` onion, `UpdateDispatcher` (DI-flavored invoke, lazy model hydration), `EchoEliminator` (Q2d send-time PSR-16 registry, `onOwn` escape hatch), `HandlerSink`/`UpdateStoredHandler` (both intake rows → one pipeline), faked-transport dispatcher in `Teleframe/Testing/` (`FakeDispatcher`). |
| Console | `src/Laravel/Console/` | `teleframe:login`, `teleframe:poll`, `teleframe:doctor`, `teleframe:schema-audit`, `teleframe:schema-update`, `teleframe:regenerate`, `teleframe:ingest`, `teleframe:ingest:gate`, `teleframe:backfill`, `teleframe:backup`, `teleframe:relay`, `teleframe:daemon`, `teleframe:tstore`, `teleframe:vault-add-account`, `teleframe:vault-add-app`, `teleframe:vault-list`, `teleframe:vault-use-default` (17 commands; one class per file under `src/Laravel/Console/`). |
| Faces | `src/Teleframe/Teleframe.php`, `src/Teleframe/Teleclient.php` | `Teleframe` = one-class compose-not-own facade (also `docs/handlers.md`); `Teleclient` = ingest-only face, byte-stable. |
| Laravel glue | `src/Laravel/` | `TeleframeServiceProvider` (delegate-container wiring only), `Route::telegramWebhook` macro, `tg.miniapp` middleware, `TF`/`Teleframe` facades, config key `teleframe` (env `TELEFRAME_*`). |
| More Laravel | `src/Laravel/{Events,Http,Media,Models,Realtime,Store,Stubs}/` + `src/Laravel/{config,resources}/` | `Events` (`TelegramUpdateReceived`/`TelegramResynced`/`TelegramGapDetected`), `Http` (`Controllers/Dashboard/` incl. `DashboardRoutes.php` + relay/presence controllers; `Middleware/` `tg.miniapp`), `Media` (`StorageMedia`), `Models` (routing rules), `Realtime` (bus listeners, e.g. `UpdateStoredCentrifugoListener` — distinct from `Teleframe\Realtime`), `Store` (S3 gateway + hot cache), `Stubs` (`miniapp` stub), `config/` (published `teleframe.php`), `resources/` (views). |

## Generated artifacts — never hand-edit

Carry `@generated` markers; overwritten by the schema pipeline:

- `src/Schema/schema/methods-*.json`, `src/Schema/schema/sources/*.tl` — update
  via `php artisan teleframe:schema-update` (diff + regenerate + stamp, NO
  migrate).
- `src/Schema/Generated/**` (models, data, factories) + `src/Laravel/Migrations/`
  (curated ship dial) — `php artisan teleframe:regenerate [--ship]` /
  `php bin/regenerate`.
- `src/{Core,Bot}/Methods/Generated/*.php` — regenerate after editing
  `src/Schema/config/curated-methods.json`.
- `src/Schema/skills/telegram-methods/*.md` — generated from the catalog
  (`bin/generate-skill-files.php`, 30 files, `<!-- @generated -->` stamped).
- `src/Core/Exceptions/Rpc/RpcErrorCatalog.php` — regenerated from the
  committed `errors.json`.

## Hard rules

- **Zero regex in `src/` outside the allow-list**: `preg_*()` is banned
  (phpstan `disallowedFunctionCalls`); allowed only in `src/Laravel/*`,
  `src/Schema/*`, `src/Bot/*`. `src/Teleframe/Handler/*` and `src/Core/*` are
  strictly zero-regex (`sscanf`, string funcs, TL tokenizer).
- **Session strings are credentials**: `.env` (with session values) must never
  be committed; tests never require real credentials; live gates are opt-in.
  Enforced by `php bin/scan-credentials.php` (first step of `composer verify`),
  which scans the working tree TRACKED **AND UNTRACKED**, binary files (to a
  prefix), fragmented runs, and git history from every ref. Its summary line
  states on every run what it did NOT reach. History hits whose blob SHA is in
  the committed `.credential-guard-baseline` print as `ACCEPTED … still
  reachable` and do not fail the gate — that file is a receipt for this repo's
  own un-purged SEC-1 exposure (SEC-3, user-gated), not a suppression list;
  never add a line to silence a NEW finding.
- **The verbatim archive is byte-for-byte**: `docs/verbatim.md` +
  `docs/verbatim/*.md` store the user's raw words unmodified, so
  `.gitattributes` marks them `-whitespace` — never "fix" trailing spaces or
  reflow them, and never paraphrase. Regenerate only with
  `python3 bin/build-verbatim-teleframe.py` (idempotent; it redacts
  credential-shaped runs on write). `.brain/` is the canonical skill-facing
  surface (symlinks over the same `docs/` files) — see `.brain/ENTRYPOINT.md`.
- **Redis wire keys are opaque state**: do not rename
  `tg:stream:updates` / group `teleclient` / `tg:bus:routes` / DL / reload
  channel (forward compat with the archived teleclient).
- **Public bind keys stay fixed**: `teleclient.backfill.scope-resolver`,
  `teleclient.backfill.ingester`, `teleclient.backup.vault-factory`.

## Gates

Run before declaring work done (from repo root):

```bash
composer verify        # credential guard + phpunit + phpstan (level 5, src only); regeneration idempotence is a separate regen gate
php bin/scan-credentials.php   # exit 0 = no session string in the tree or history, no committed .env (first step of composer verify; 1 = findings, 2 = usage, 3 = scan incomplete)
php bin/standalone-smoke.php   # exit 0 = every module plain-PHP-constructible
TELEFRAME_PG=1 vendor/bin/phpunit tests/Pg   # Postgres truth track (unix-socket peer auth)
```

Live gates (real credentials) are opt-in and never part of CI.

Notes: LSP "Undefined type" diagnostics are stale-autoload noise — final
authority is `composer verify`. `composer.lock` is gitignored. `tests/`
mirrors `src/` by coverage area, one test class per file (not a literal
directory tree — e.g. Ingest/Bus/etc. suites sit flat under `tests/`, only
Control/Daemon/Realtime nest under `tests/Teleframe/`).

## Known gaps / limitations (2026-09-09 audit)

- **Logging seam delivered — PSR-3, silent by default (2026-09-09).** The
  engine logs through `Psr\Log\LoggerInterface` (resolved by the provider:
  host binding wins → `teleframe.logging.logger` FQCN → `NullLogger`).
  `UpdateDispatcher` logs handler failures, `TeleframeClient` logs RPC/batch
  failures at `error` level and ALWAYS rethrows — logging never swallows.
  Unconfigured, the engine is byte-for-byte silent (NullLogger). Deep MTProto
  transport internals (`Core\MTProto`) are PSR-3 wired too (2026-09-16):
  `Client`, `PlainConnection`/`EncryptedConnection`, `StreamSocket`,
  `FrameCodec`, and `AuthKeyFactory` all accept an optional
  `Psr\Log\LoggerInterface`; the provider still resolves to `NullLogger` by
  default, so silence is preserved.
- **StreamSocket proxy tunneling implemented (2026-09-16/18).** `StreamSocket`
  supports SOCKS5 and HTTP/S CONNECT proxy hops (`connectViaProxy`,
  `httpTunnel`, `socks5Tunnel`), with TLS applied to the tunneled stream, not
  the proxy hop; a proxy entry missing host/port falls back to direct.
- **PSR-7/17 not used** (by design): `illuminate/http` is the HTTP seam inside
  Laravel; MTProto is raw TCP. PSR-17 becomes relevant only if raw HTTP
  handling is added outside Laravel.
- **Schema artifacts catalogue Layer 229 while the wire speaks Layer 227** —
  intentional, never "fix" it (see the Schema + Methods row above).

## Specs and plans

Design specs live in `docs/superpowers/specs/`, implementation plans in
`docs/superpowers/plans/` (dated filenames), roadmap in
`docs/superpowers/plans/2026-09-07-master-roadmap.md`. Read the relevant spec
before touching the wire layer, the schema pipeline, or the handler
substrate; the zero-regex and generated-artifact rules come from there.