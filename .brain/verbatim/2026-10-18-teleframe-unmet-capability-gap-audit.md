READ-ONLY extraction lane. Repo: /home/codeh/Documents/projects/teleframe (PHP/Laravel + raw MTProto Telegram package `merezarezaei/teleframe`).

STRICTLY READ-ONLY. Do NOT create, modify, commit or delete any file. Do not run the full test suite (`composer verify` and bare `vendor/bin/phpunit` are FORBIDDEN — they stall 15+ min). Every command must carry `timeout -k 5 <seconds>`. You may write scratch files ONLY under /ott/devtmp/codeh/codeg-acp/2750182-3d0214d0/opencode/ (outside the repo).

YOUR SLICE — read ALL of these END TO END, do not sample:
  .brain/verbatim/2026-09-03-teleframe-origin.md
  .brain/verbatim/2026-09-04-package-decomposition.md
  .brain/verbatim/2026-09-05-engine-extraction.md
  .brain/verbatim/2026-09-06-teleframe-naming-and-merge.md
  .brain/verbatim/2026-09-07-teleclient-merge.md
  .brain/verbatim/2026-09-08-consolidation.md
  .brain/verbatim/2026-09-09-app-core-design.md
  .brain/verbatim/2026-09-12-telegram-relational-migrations-and-package-structure.md
  .brain/verbatim/2026-09-13-framework-vision-and-skill-seeding.md
  .brain/verbatim/2026-09-14-nf5-schema-remediation-and-progress-rally.md
  .brain/verbatim/2026-09-15-mysql-truth-false-positive-fix-and-domain-curation.md
  .brain/verbatim/2026-09-16-parallel-subagent-speedup-and-deep-wire-psr3.md
  .brain/verbatim/2026-09-17-update-state-backfill-full-history.md
  .brain/verbatim/2026-09-18-gap-sweep-queries-depth-and-proxy-tunneling.md
  .brain/verbatim/2026-09-19-os-stop-resume.md
  .brain/verbatim/2026-09-20-verbatim-history-rebuild-and-control-layer.md
Also read .brain/verbatims/teleframe-vision.md (one long line, 8460 bytes — read it with `fold -s -w 160`).

These files are the operator's OWN raw words. Curated files quote him; a "## What this says" analysis section is the curator's, not his — when you extract a directive, quote from the operator's block (the `>` lines or the block after `## The operator`), and cite `file:line`.

THE LENS — THE MASTER GOAL'S STOP CONDITION, CLAUSE (b). From .brain/master-goal.md: the goal ends only when "(b) the verbatim compared against reality, double-checked, working, verified". So your question is NOT "what did the operator say" in general. It is:

**What did the operator DESCRIBE — a capability, a requirement, an architecture, an app-facing consumption surface, a Telegram-side model — that the TREE STILL does not deliver?**

For every candidate you surface you MUST measure it against the actual project. Extracting a goal without reading the project is fabrication. Use:
  - `ls`, `find`, `grep -rn` over `src/`, `tests/`, `docs/`, `bin/`, `config/`
  - `git log --oneline -40`, `git log --oneline --all | head -60`
A grep that comes out EMPTY is your strongest evidence — report it verbatim with the exact command and its (empty) output.

RANK by blast radius x likelihood x cheapness, WORST FIRST. A milestone that is 90% built and blocked by ONE thing beats a small thing that is trivially cheap.

EXCLUDE anything already closed. Check `.brain/verbatim-goals.md` (9683 lines) — every `- [x]` entry is DONE, never propose it. These are closed and must NOT be re-reported: goal 46.81 (uncommitted wave), 46.82 (publish-mirror baseline window wedging every CI gate), 46.83 (the verbatim archive losses / extractor DB failure / archive purity gate). The shard partition and the friction gate's uncovered scripts were also fixed 2026-10-18. Do NOT report CI being red.

RETURN a ranked list. For each candidate:
  1. the verbatim quote (operator's words) + `file:line`
  2. the project evidence it is measured against (`file:line`, a commit sha, or an EMPTY grep with the command shown)
  3. why it is NOT already done (name the closed goal you checked, or the absence of one)
  4. blast radius x likelihood x cheapness, with a one-line reason each
  5. ONE concrete first step

Then: explicitly state what you read and what you RULED OUT. If you genuinely find nothing unfulfilled, say exactly "no other goal" and justify it. That is a real answer, not a failure. Do not pad the list with themes, ambitions, or "keep improving" — every candidate must be a CONCRETE goal with a success criterion that could be mechanically checked.

I'll start by reading the assigned verbatim files end to end, then measure each candidate against the actual tree.

Now measuring candidates against the actual tree.

## What I read

End to end, no sampling: `2026-09-03`, `-04`, `-05`, `-06`, `-07`, `-08`, `-09`, `-12`, `-13`, `-14`, `-15`, `-16`, `-17`, `-18`, `-19`, `-20` in `.brain/verbatim/`, plus `.brain/verbatims/teleframe-vision.md` (read via `fold -s -w 160`), plus `.brain/master-goal.md`, `README.md §"What version one does not do yet"`, and `.brain/verbatim-goals.md` (the 35 open `- [ ]` entries and every entry touching my date range).

Note: `-04`, `-06`, `-07` are ~70% pasted superpowers skill text. Only the operator's own `>` prose lines are treated as his words; nothing in `## What this says` was used (these files have none).

## Ranked candidates

---

### 1. The `tf_` prefix is declared the **core-Telegram-facts** namespace; two behaviour-control tables carry it anyway

**1. Verbatim (operator's words):**
> *"first set of tables in this app with tf prefix is the core tegram the rest of the tables on each functuality is going to have diffrent prefix indicating its not a core table but its a behaviour control table"*

`.brain/verbatim/2026-09-14-nf5-schema-remediation-and-progress-rally.md:15` (identical at `:18 :21 :24 :27 :30 :33 :36 :39 :42`)

**2. Project evidence, measured:**
```
$ grep -rhoE "Schema::create\(['\"]+[a-z0-9_]+" src/Laravel/Migrations/ | sed -E "s/.*['\"]//" | grep -v '^tf_'
telegram_accounts
telegram_apps
tg_update_routing
tl_user_bindings
total creates: 271   →  267 carry the `tf_` core prefix
```
The two violators are pure behaviour-control ledgers, mirroring no Telegram fact:
- `src/Laravel/Migrations/2026_09_25_000300_create_tf_backfill_cursors_table.php:36` → `Schema::create('tf_backfill_cursors', …)` (33 references across src/tests)
- `src/Laravel/Migrations/2026_09_24_000100_create_tf_store_backup_runs_table.php:29` → `Schema::create('tf_store_backup_runs', …)` (18 references)

The rule is already honoured once in-tree, which proves it is executable and not a lost cause: `src/Laravel/Migrations/2026_09_14_000001_create_tg_update_routing_table.php:11` uses `tg_`.

**3. Why not already done:** `grep -c -i "behaviour control table|diffrent prefix|different prefix" .brain/verbatim-goals.md` → **0**. No `- [x]` goal, no decision in `docs/decisions.md`, no mention in `README.md`'s honest-gaps list. Never extracted.

**4. Blast radius × likelihood × cheapness**
- Blast radius: **medium-high** — a rename is a host-visible schema change; it reaches the generated model tree (`src/Schema/Generated/Models/TfBackfillCursors.php`, `TfStoreBackupRuns.php`), `ShipDialGoldenTest`, `SchemaRegenerator` inputs, and the MySQL FK dial. Wrong execution breaks the regen + ship-dial gates.
- Likelihood: **high** — it is his own classification rule, stated ten times, never indexed, never decided either way, and the tree already has one precedent honouring it.
- Cheapness: **medium** — 2 renames, but they touch `@generated` artifacts so the fix is `edit source → php bin/regenerate → commit the regenerated tree`, not a sed. Ship-dial ceiling is 32 migrations and the tree is at **61 files**, so the ratchet question must be settled explicitly.

**5. One concrete first step:** decide and record the ruling in `docs/decisions.md` — either (a) rename to per-functionality prefixes (`backfill_cursors`, `store_backup_runs`) via rename migrations + regenerated models, or (b) amend the rule to name `tf_` as "core Telegram facts **plus this closed list**", which is one sentence and makes `tf_backfill_cursors`/`tf_store_backup_runs` conform by definition. Option (b) is ~10 minutes and makes the gate above mechanically checkable either way.

---

### 2. "Usable data" — the tiny/TL shape cached in Redis — does not exist

**1. Verbatim (operator's words):**
> *"after all for the data to be effectivly usable it should be the same as the tiny not nf 5 structure that you saw in codes before but inside redis chace"*

`.brain/verbatim/2026-09-14-nf5-schema-remediation-and-progress-rally.md:15` (identical at `:18 … :42`), and the same paragraph's *"later on fetches in tiny form for developer"*.

**2. Project evidence — three empty greps:**
```
$ grep -rn "Cache::\|remember(\|Redis::hset\|Redis::setex\|->hmset" \
    src/Teleframe/Mirror/ src/Laravel/MirrorIngesterFactory.php src/Schema/Eloquent/
exit=1   (no matches)

$ grep -rn "tlCache\|tinyCache\|mirrorCache\|MirrorCache\|TinySchema" src/ --include=*.php
exit=1   (no matches)

$ grep -rln "Facades\\Redis\|Redis::" src/ --include=*.php
src/Laravel/Console/DaemonCommand.php
src/Teleframe/Bus/LaravelRedisAdapter.php
```
Redis in this package is **only** the bus + hot-reload channel. There is no Redis-backed read surface over mirrored rows, and no TTL'd TL-shaped projection. The *tiny schema itself* does exist (`src/Schema/Generated/Data/Types/*Data.php`, `src/Schema/Eloquent/TfMirrorModel.php`) — the cache that was supposed to make it the default read shape does not.

**3. Why not already done:** `grep -n -i "tiny schema|tiny structure|tl shape|redis cache|read model|denorm" .brain/verbatim-goals.md` → **0 hits**. Not extracted, never indexed, and not disclosed in `README.md`'s "What version one does not do yet" — so it is an unrecorded gap, not a known boundary. The operator reinforced the intent later (*"redis is not there to not get into use in fact its for optimization of this big app"*, recorded at `verbatim-goals.md:852`).

**4. Blast radius × likelihood × cheapness**
- Blast radius: **medium** — a read-path optimisation; wrong TTL/invalidation silently serves stale Telegram facts, so it needs write-side invalidation or it becomes a correctness bug.
- Likelihood: **medium** — stated once inside a paragraph that also says *"for now i am not going to do anything else with the data"*, so it is a live intent never retracted, not a hot demand.
- Cheapness: **high** — off-by-default driver (`teleframe.ingest.mirror_cache: null|redis`), one class, tests with `ArrayRedis` (already the house fake, `tests/Bus/` uses it).

**5. One concrete first step:** write the falsifiable gate first, as `tests/Ingest/MirrorReadCacheTest.php`: seed two `tf_messages` rows, read each through the mirror read model twice, and assert the second read issues **zero** SQL against `tf_messages` and that a `MirrorFactWriter::placeRow()` on the same PK invalidates the entry. It must be **red today** — which is the proof the capability is absent, not merely undocumented.

---

## What I RULED OUT (measured, not assumed)

- **The embedded Telegram Web client (09-17:12).** Delivered as a build recipe + serving route + relay patches: `bin/build-tgweb.sh` clones/patches/builds, `src/Laravel/Http/Controllers/TelegramWebController.php`, four `tgweb-patches/*.patch`, `/tg` route at `DashboardRoutes.php:98`. `git ls-files tgweb` → **0**, `.gitignore:23` ignores `/tgweb/` — but the reason is stated in the script itself: it bakes **the operator's own `TELEGRAM_API_ID`/`API_HASH` and relay endpoint** into `dist/`. Committing it would publish credentials to a public mirror. This is a correct security boundary, disclosed at `README.md:119-127`, and `master-goal.md:34` puts it at V2. **Not a goal; proposing otherwise would be a security regression.**
- **"A front to log in with a Laravel user and manage the app, add api_id/hash, log into a Telegram account" (09-14:51).** Shipped: `DashboardRoutes.php:74-108` (apps CRUD, accounts, phone login start/verify/password), `src/Laravel/resources/views/dashboard.blade.php:41-107` (real inputs for API ID/hash + phone + code + 2FA password), 2358 lines of controllers, 12 dashboard test classes under `tests/Laravel/Http/Dashboard/`. Closed at `verbatim-goals.md:1322`.
- **Full account history (09-16:63/66/69/…).** `BackfillWorker` (quota-sliced, resumable, flood-aware) + `DialogDiscovery` + `EloquentCursorStore`, proven end-to-end on MySQL/InnoDB by `tests/MySql/BackfillCrawlReachesMessageIdOneOnMysqlTest.php`, and the operator's own acceptance ran live: `SELECT COUNT(*) FROM tf_messages → 6 (was 0 for the entire project history)` (`verbatim-goals.md:4443`), with the 80.98% peer-collision data-loss bug found and the PK re-dialled peer-scoped (`2026_09_14_200010…:211+` = `primary(['account_id','peer_type','peer_id','id'])`). Remaining gap is an *operation* (crawl all 103 dialogs), not a capability, and it is operator-gated by AGENTS.md's ban on dialling his account.
- **Every measurable clause of `teleframe-vision.md`**: semi-routes → `HandlerRegistry`/`HandlerMatcher`; loop prevention → `EchoEliminator` + `tests/Handler/Keyboard/InjectionTest.php`; `HasTelegram`/`HasUserTelegram`/`User::findTF()` → `src/Teleframe/Identity/HasTelegram.php:26,64` + `Bindings::findTF():39`; bot-map-as-function → `src/Teleframe/BotMap/` + `docs/botmap.md`; keyboard builder + keyboard-scoped routing → `src/Teleframe/Handler/Keyboard/{Menu,CallbackData}.php` + `MenuRouterTest`; **templates cached in bootstrap-cache like Blade** → `src/Teleframe/Message/MessageCompiler.php:53` (`bootstrap/cache/telegram-templates`) with `SchemaLayer::cacheSalt()` invalidation; stage machine → `src/Teleframe/Stage/` + `docs/stages.md`.
- **09-14 "auto increment … mirror about them"** — superseded by design: Telegram ids are dense per-dialog sequences, the spec was corrected to peer-scoped natural keys (`verbatim-goals.md:4290-4313`), zero `autoIncrement()` in 61 migrations is correct.
- **09-14 "at session register ask telegram for the big update chunk as the schema-correctness proof"** — `teleframe:ingest:gate` (`IngestGateCommand.php:58-62`).
- **09-04/06/13 package-vs-Laravel-app structure** — no stray Laravel install: `ls artisan app database public config routes resources` → all *No such file or directory*; 61 curated migrations, 271 tables, one location.
- **09-20 backup paragraph, clause by clause** — 4 GiB chunking (`ChunkPlanner` `FREE_CAP`/`PREMIUM_CAP`), pretty-printed JSON metadata (`MetadataMessage.php`), per-account channels (`ChannelRegistry.php`), MinIO-backed reclaimable hot cache (`MinioHotCache`/`ReferencePolicy`), a Laravel-filesystem-shaped facade (`src/Laravel/Facades/TStore.php`), RabbitMQ (`Store/Queue/AmqpUploadQueue.php`) and Temporal (`Store/Schedules/TemporalSchedulePublisher.php`). All present.
- **09-09 "put a tag on it"** — 38 tags. **09-09 tenant separation + "which account has messages to user id"** — `AccountScoped::acrossAccounts()` (512 files). **09-09 DataCore** — closed goal (`verbatim-goals.md:711`).
- **Notify rate limits** — README §5's *"the `send_rate`/`per_chat_rate`/`topic_budget` rows are not enforced"* is **stale**: `src/Teleframe/Notify/NotifyService.php:621-648` calls `checkRate()` for both. (README defect, not mine to file.)
- **`composer.json` hard-requires `laravel/framework`** vs 09-07's *"or no framework php app"* — internally contradicted by the same sentence ("we are going to use laravel capabilities inside itself"), and answered by `bin/standalone-smoke.php` (every module plain-PHP-constructible). Re-litigating it would overturn a settled architecture, not close a gap.

## Honest bottom line

My shard is unusually well served. Two prior volume-4 lanes covering **the same date range** returned *"no other goal"* except DataCore (since closed), and my own independent measurement agrees: of ~20 concrete capabilities named across 09-03…09-20, eighteen are measurably shipped. The two above are the residue — one a naming rule he stated ten times and never indexed, one a data-read shape he named once and never retracted. I am **not** claiming "no other goal".
