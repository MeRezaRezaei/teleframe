L2 read-only bug-hunt lane in /home/me/Documents/projects/teleframe (branch main, DIRTY, ~25 other lanes editing).

ABSOLUTE RULES: NEVER edit/create/stage/commit/revert/stash/checkout. NEVER run migrations or `php artisan teleframe:*`. NEVER write to a DB. Only read. Bound every command `timeout -k 5 <secs> <cmd>` (10-40s); exit 124 is a named failure to report.

YOUR SUBSYSTEM: DOCS-VS-CODE CONTRADICTIONS. This codebase is unusually heavily documented, and several real defects already found were a docblock promising a guarantee the code does not provide. A doc that says "X never happens" is worse than no doc, because a reader relies on it.

ALREADY-CONFIRMED contradictions (do not re-report; use them as the PATTERN to hunt for):
- `docs/store.md:209` and `:44-46` claim "cache failures are soft — never throw-through to the caller" — but `MemoryHotCache.php:51-58` THROWS and no try/catch exists.
- `docs/bus.md:48-53` claims crash recovery works — but `IngestConsumer::pendingTotal()` reads the wrong XPENDING slot, making XAUTOCLAIM dead code, and the 50 000-entry trim deletes pending entries.
- `docs/scaling.md:42` states supervisor child cleanup is guaranteed — but with ext-pcntl absent, both destructor backstops never run and children are orphaned (reproduced).
- `docs/bus.md:258` "dead-letters after 5" — shipped behaviour writes status=dead after ONE bad run.
- `AccountWorker.php:42-44` "survives every restart" — resumeState is always null in production.
- `StoreService.php` docblock "a mislabelled document still fails its hash" — restore does no hash check.
- `MirrorKeySpec.php:55-61` cites tf_saved_star_gifts as a live BIGINT-vs-string mismatch; measured, both sides now agree.
- `2026_09_14_200040:408` cites a table `tf_business_chat_links_message` that does not exist.
- `bin/audit-fidelity.php:1262-1265` says unattributable columns are "counted and LISTED, never silently passed" — but :1421-1423 returns early and 307 PK columns are exempted from both the check and the coverage list.

HUNT, in `docs/`, `AGENTS.md`, `README.md`, `llms.txt`, and every docblock in `src/`:
1. SECURITY/PROCESS CLAIMS that are false: "never dials at construction", "never logs a credential", "never swallows", "transactional", "atomic", "idempotent", "safe", "cannot", "always", "guaranteed", "never happens". For each, VERIFY in code and report only the ones that are FALSE, quoting both sides.
2. The credential guard's own coverage claim: `php bin/scan-credentials.php` prints a summary line "stating on every run what it did not reach". Read what it does NOT reach and report the gap as a documented-vs-real coverage gap.
3. STALE COUNTS and NAMES: any doc stating a table count, column count, method count, command count, or file path that no longer matches the tree. (The schema has 264/261/265 tables depending on which artefact you read, and 17/56/58/59 migrations.) Name the doc, the claimed number, and the measured number.
4. DOC EXAMPLES THAT WOULD NOT RUN: copy-paste examples in docs that reference a non-existent class, method, config key, artisan command, or route. These are read literally by AI agents, so a wrong example is an active defect.
5. Docblock claims contradicted by the SAME FILE's code (e.g. a docblock saying "throws" where the code returns, or "byte-identical" where an ordering differs). Prior wave found `Manifest::hash()`'s order-insensitivity docblock.
6. CONTRADICTIONS BETWEEN DOCS: two docs making opposite claims about the same behaviour (one saying Postgres is truth, another MySQL; one saying a key is TEXT, another varchar).
7. CHANGELOG/README claims about features that are stubbed, disabled, or unreachable (e.g. a documented flag that is never read — prior wave found `--poll-only` on `teleframe:daemon` is inert while the docs describe it).

METHOD: for each, quote the doc line and the contradicting code line. Only report a contradiction you have VERIFIED in both directions — this lane's value is precision, and a false accusation here is costly.

You MAY nest children (L3, depth cap 5) — split docs/*.md | docblocks in src/ | README/AGENTS/llms.txt + examples. Explicitly encouraged.

RETURN: numbered findings (severity, doc file:line, the claim, the contradicting code file:line, why the reader is harmed, confidence+refutation) PLUS a table of the stale counts/names found. Then "RULES OUT" (the doc claims you verified as TRUE are as valuable a deliverable — a maintainer needs to know which guarantees are real).

I'll start by orienting myself in the repo, then fan out read-only child lanes across the doc surface.

Repo mapped. Fanning out 4 read-only child lanes while I handle the credential-guard coverage claim and stale-count measurement myself.

4 children dispatched. Now my own lane: the credential guard's coverage claim and the stale-count measurements.

Confirmed the credential-guard gap. Let me verify it end-to-end.

Strong finding confirmed. Let me quantify the dangling-object gap precisely.

Credential-guard gap fully verified. Now checking `bin/*.php` script header claims — a surface no child lane owns.

Confirmed: `docs/decisions.md` does not exist — D-035 actually lives in `.brain/decisions.md`. A dangling doc pointer in a docblock.

Command count: docs claim 17, tree has 23. Let me collect the children now.

Children still running. Continuing my own lane on `bin/*.php` script self-claims, which no child owns.

All four children still working productively. Continuing my lane meanwhile.

**Definitive:** 268 unreachable objects, zero overlap with the 31172 reachable objects the guard scans. The header promises disclosure; there is none.

No stash exists, so that angle is vacuous — rules out. Continuing to wait on children.

Docblock lane returned — honest, mostly a rules-out list. Continuing collection.

All three remaining lanes are deep in verification. Continuing to wait.

Excellent report. Two lanes remain.

Both remaining lanes are landing substantive findings.

Third lane in with strong findings. Awaiting the last.

Final lane is wrapping up.

All four lanes complete. Consolidating into the final report.

---

# DOCS-vs-CODE CONTRADICTIONS — Consolidated Report

**Lane:** L2 read-only · **Repo:** `teleframe` @ `main` (dirty) · **Method:** 4 nested L3 lanes + own lane on `bin/*.php` and the credential guard. Zero files touched, zero commands timed out (no exit-124).

Every finding below is quoted in **both** directions. Where a lane could not close both quotes, it said so rather than reporting.

---

## A. CRITICAL — a security guarantee inverted into a hazard

### A1. `docs/usage/store-backup.md` documents a `--passphrase=` argv flag the code deliberately deleted

**Doc** — `store-backup.md:97,98,101,109-110,144,145,146` and `integration.md:815` all instruct:
```bash
php artisan teleframe:tstore put media secret.db /tmp/db.sql --mode=sealed --passphrase=…
php artisan teleframe:backup run --set=default --passphrase=…
```

**Code** — `src/Laravel/Console/TstoreCommand.php:61-82` and `BackupCommand.php:59-65`: the only passphrase options are `--passphrase-file=` and `--ask-passphrase`. The removal is deliberate and documented in the very file the doc tells you to contradict, `TstoreCommand.php:761-769`:

> "The object passphrase, **WITHOUT a `--passphrase=` option.** argv is world-readable in /proc and lands in shell history, CI logs and process listings, so a secret passed there is a leaked secret. The sibling `BackupCommand` had the same defect…"

**Harm:** the reader pastes a vault passphrase into shell history and `ps` output — the exact leak that was closed. They also get a hard failure (Laravel rejects unknown options), so the "fix" is to re-add the flag. Confidence: very high, no refutation.

### A2. `README.md:181-183` says the package ships no Passport controller. It ships a 35 KB one and registers four routes.

> "It ships **no Passport HTTP endpoints**. There is no Passport controller anywhere under `src/Laravel/Http/`, and `DashboardRoutes::register()` … contains zero Passport entries. So **you must wire the host routes yourself**"

`src/Laravel/Http/Controllers/Dashboard/PassportController.php` exists (35,335 bytes). `DashboardRoutes.php:116-118` registers `passport`, `passport/start`, `passport/callback`; `:120`+`:163` add a fourth. "The package's only route registrar" is also false — `TeleframeServiceProvider.php:963,979` are `Route::` macros. **Harm:** §4 is titled *"Passport host routes are yours to write"*; an integrator hand-rolls duplicate routes that collide with the shipped ones and lose its nonce/session binding. Confidence: very high. (Routes are conditionally registered — that affects default reachability, not existence.)

### A3. `README.md:94-97` inverts the mirror schema's headline integrity fact> "266 `tf_*` tables, 53 carrying a FOREIGN KEY, **213 carrying none** — so the mirror does not in fact guarantee orphan-free facts"

The generated artefact README cites as its own source, `docs/schema/mirror-relation-graph.md:35-37`: **261 tables, 260 with ≥1 FK, 1 with none.** The generator warns at `:19-24` that a `grep "->foreign("` cannot reproduce this — which is exactly how README's numbers were obtained. **Harm:** an architect deciding whether to add FK enforcement gets the answer backwards; the file is machine-generated and drift-guarded by `RelationGraphIsCurrentTest`, so README simply was never regenerated.

### A4. `docs/schema/endpoint-coverage.md` is stale — and its own gate says so

`endpoint-coverage.md:1` is `<!-- GENERATED FILE … Run: php bin/generate-endpoint-coverage.php -->`. It states `root-fact = 0`, `unmodelled = 163`, and "Measured now, from the loaded catalog: **0** `update*` ctors". Measured through the same `EndpointCoverage::classify()`: **`root-fact = 11`, `unmodelled = 152`, 18 catalog `update*` ctors.** The shipped gate confirms it:

```
$ php bin/generate-endpoint-coverage.php --check
STALE: … does not match a fresh classification.   EXIT=1
```

**Harm:** this is the project's declared backlog instrument — "so an absence is always a LABEL, never a silence" — and it under-reports modelled coverage by 11 ctors. The catalog gained those ctors in `05e1488d`; the doc was never re-run. Confidence: very high, both files clean in `git status` (committed drift, not concurrent).

---

## B. MAJOR — false absence / false guarantee, both directions

### B1. `README.md:219-221` says Notify rate limits are unenforced. They are enforced, `enforceBudgets` defaults `true`.

> "**Rate-limit enforcement for Notify is a later wave.** … the `send_rate` / `per_chat_rate` / `topic_budget` rows are not enforced."

`NotifyService.php:380` calls `guardBudgets()` on the send path; `:429-433` says the rows "**were rows nothing read** … They are consulted here"; `:96` `private readonly bool $enforceBudgets = true`; `NotifyServiceProvider.php:313` defaults from config. **Harm:** it is the *known-limitations* section — the one read before designing production behaviour. The operator skips the config, ships, and hits `NotifyException` at 30 msg/s.

### B2. `docs/backup.md:92` says the backup driver's default is `memory`. It is `telegram`.

> "`driver => 'memory'` (default) is the offline driver: an in-memory vault that persists nothing"

The same file contradicts itself 12 lines earlier at `:80`. Code `src/Laravel/config/teleframe.php:461` — `'driver' => env('TELEFRAME_BACKUP_DRIVER', 'telegram')` — and the shipped config comment at `:440-443` explains *why* memory was removed as default: "A backup that stores nothing must never be the DEFAULT answer." Repeated at `docs/quickstart.md:217`.

### B3. `docs/bus.md:96-100` says the strike counter is per-process in-memory. It is in Redis.

> "The strike counter is **per-process (in-memory on the consumer instance)** … a fresh process restarts the count — which only delays the dead-letter"

`IngestConsumer.php:518-527` uses `hget`/`hset`/`expire` on `StreamSchema::STRIKES_KEY`; the class docblock at `:40-42` says "persists in Redis instead of process memory … a restarted consumer keeps the tally." **Harm:** opposite error direction from the known `bus.md:48-53` bug — here the doc *understates* the guarantee, so a reader believes a restart resets the poison budget.

### B4. `CHANGELOG.md:58-62` calls nine config keys "genuinely-read". Five are read by nothing.

The five `teleframe.tstore.amqp.{heartbeat,connect_timeout,read_timeout,write_timeout,publish_retry_budget_seconds}` are declared at `config/teleframe.php:625-627` but both `AmqpUploadQueue` construction sites (`TeleframeServiceProvider.php:757-762`, `StoreBackupServiceProvider.php:358-363`) pass only `host|port|vhost|user|pass`. The queue falls back to its own literals (`AmqpUploadQueue.php:100-103`). The four `notify` keys *are* read. **Harm:** the operator sets `TELEFRAME_TSTORE_AMQP_READ_TIMEOUT=1` to fix the hang this entry claims to have fixed; it is silently ignored. Aggravating: `tests/Config/ConfigKeyRegistry.php:211-220` lists all five under `READ`, so the honesty gate is seeded wrong.

### B5. `docs/schema/model-build-order.md`'s headline "47" no longer reproduces — it is 16.

Doc `:1,31-34`: 47 unbound tables, with a full work order (`Tally: 47 = 20 (A) + 8 (B) + 3 (C) + 6 (D) + 10 (E)`, "W1 (47 lanes)"). Measured with the document's *own published command*: 265 declared (doc: 264), 252 model files (doc: 218), 249 bound (doc: 217), **16 unbound**. Note the irony: the file is titled "The count is 47, **not 19**" — it exists to stop a stale count being inherited. **Harm:** dispatching 47 build lanes produces 31 that collide with existing models.

### B6. `docs/schema/decomposition-footprint.md:219,334` cites `mirror-shape.json`'s own counts wrong, twice, asserting "all three confirmed".

> "**261 tables, 2032 columns, 467 FKs — all three confirmed**"

The file's own `_provenance` block (generated by the same run) says `sqlite_tables: 258, sqlite_columns: 2023, sqlite_foreign_keys: 461`. Downstream arithmetic inherits it: `261 − 40 = 221` should be `258 − 40 = 218`.

### B7. `docs/usage/integration.md:497-507` invents a defect: calls correct source strings a bug.

> "**The message names the wrong env keys — do not follow it.** … Those two keys are read by **nothing** … The two spellings in the shipped source are wrong"

`DoctorCommand.php:54` says `TELEGRAM_API_ID`/`TELEGRAM_API_HASH`; `:137` says `TELEGRAM_BOT_TOKEN`; `config/teleframe.php:84-85` reads the same. `grep -rn "TELEFRAME_API_ID\|TELEFRAME_API_HASH\|TELEFRAME_BOT_TOKEN" src/` returns nothing. **Harm:** a reader debugging a real credential problem is told to distrust the one diagnostic that is correct.

### B8. `docs/handlers.md:434-435` allow-list block shows `help.*` as a read prefix. The code explicitly refuses it.

> ```php
> help.* updates.*   channels.get*   photos.get*
> auth.export*      contacts.get*
> ```

`ReadOnlyVaultDispatch.php:56-75` lists only `updates./contacts.get/channels.get/photos.get`, with the comment: *"auth.\* is NEVER prefix-whitelisted: the namespace carries `auth.exportLoginToken` / `auth.exportAuthorization`, which mint TRANSFERABLE account tokens — a latent account-takeover primitive"*, and `:106-110` names six `help.*` methods that "MUST NOT be listed". The doc's own prose at `:448-451` states the correct principle, contradicting its own code block. **Harm:** a security-contract section a reader trusts as the literal predicate — `help.editUserInfo` reads as allow-listed; the code refuses it.

### B9. `.github/SUPPORT.md` — wrong repo, wrong binary, wrong PHP floor.

`:5,9` link `MeRezaRezaei/teleproto` (package is `merezarezaei/teleframe`; "Teleproto" appears zero times in `src/`); `:10` `vendor/bin/teleproto doctor` (not installed — real: `php artisan teleframe:doctor`); `:20` "PHP 8.2+" (composer requires `^8.3`) *while asserting* versions "track the CI matrix" (`['8.3','8.4']`) — a false meta-claim.

### B10. `.github/pull_request_template.md:12` gates PRs on `composer analyse`, which does not exist.

`composer.json` scripts: `test, stan, smoke, guard, reap, verify, warm, e2e`. The analyser is `stan`. **Harm:** the one required item every contributor sees is mechanically unsatisfiable — trains box-ticking on the static analyser.

### B11. `.github/ISSUE_TEMPLATE/bug_report.yml:23-27` hands every reporter a class that does not exist.

```php
use MeRezaRezaei\Teleproto\Facades\TP;
$res = TP::bot()->sendMessage(...);
```
No `Teleproto` namespace, no `TP` alias (the 7 aliases are TF, Teleframe, TStore, Notify, StoreBackup, TelegramApp, Passport). Also `:36-38` offers PHP 8.2.

### B12. `AGENTS.md:81-82` says the regeneration gate "is not currently invoked by any workflow". It is.

`.github/workflows/regen-gates.yml:107-110` triggers on bare `push`/`pull_request`, `:140-141` defines `regen-idempotence`, `:343-357` runs the two-run byte-identical diff, no `if:` anywhere. The CI gate is also *stronger* than the documented local one (`:384` diffs against the committed tree; `:510` runs `tests/Schema tests/DataCore`). **Harm:** an accurate-looking *negative* suppresses a live gate.

### B13. `docs/ingest.md:149` — "the full 637-migration generated mirror" does not exist.

`src/Schema/Generated/migrations` is absent. `tests/Pg/PgTestCase.php:136-142` migrates `UpdateIngestor::migrationPaths()` = the 60-file curated dial (`UpdateIngestor.php:383-386`). `migrateFullGeneratedSet()` (`tests/Concerns/RunsPostgresMigrations.php:195`) has **zero callers**.

### B14. `docs/backup.md:30,66` — channel prefix is `teleframe-backup:`, not `teleproto-backup:`.

`TelegramVault.php:45` `CHANNEL_PREFIX = 'teleframe-backup:'`; `grep teleproto-backup src/` → zero hits. Same stale-brand family at `:60-61` (`teleproto:login`, `TeleprotoAuthService`) and `:234` (`../teleproto/.env`; the test reads `../teleframe/.env`, `LiveVaultSmokeTest.php:40`). **Harm:** §"Channel hygiene" tells the operator the vault scans by title and blesses pre-creation — they pre-create a channel the vault will never find.

### B15. `docs/skills/telegram-schema-update/SKILL.md:38-41` points generators at the wrong path.

Doc: `method-schema → schema/methods-mtproto.json`. `bin/generate-method-schema.php:14,180`: `$root = dirname(__DIR__).'/src/Schema'`, writes `{$root}/schema/methods-mtproto.json`. There is no root-level `schema/methods-mtproto.json`. **Harm:** the doc also says "NEVER hand-edit any generated artifact" — an agent may conclude the pipeline is broken and hand-create the file at the wrong location, forking the artifact.

### B16. `docs/schema/model-relation-gap.md:69` and `null-fk-inventory.md:553` give opposite column counts for the same table.

55 vs 57 for `tf_messages_media`. Measured three ways, all **57** (mirror-shape.json, the migration block, and the inventory's own claim). Both docs use "verified independently" / "measured".

---

## C. Credential guard — the coverage claim (my own lane)

### C1. `AGENTS.md:60-63` — "Its summary line states on every run what it did not reach." One of the eight items is neither scanned nor disclosed.

`bin/scan-credentials.php:89-102` promises, under the heading *"WHAT IT STILL DOES NOT COVER — every one of these is printed in the summary line"*:

> `* dangling objects reachable from no ref.`

**It is not printed, and nothing scans it.** `grep -n "dangling"` returns exactly one hit — line 102, the comment itself. `grep -n "fsck\|reflog\|--unreachable"` across `bin/*.php` returns nothing. The summary's coverage string (`:1134-1140`) has exactly five slots: gitignore paths, binary count+truncation, per-file cap, history depth. There is no dangling slot.

**Measured on this repo right now:** 268 objects are unreachable from any ref; the set difference against the 31,172 reachable objects the guard enumerates is **zero overlap**. The live run's coverage line reads:

```
coverage: .gitignore paths not walked · binary scanned (5 file(s), 0 truncated at the prefix) · per-file cap 8388608 B · history depth all reachable from all
```

Nothing about the 268. Confidence: very high — the claim is in the file's own header, the absence is mechanical.

### C2. Same header: "bytes past `--max-bytes` in any file" is not disclosed either.

The coverage line prints the cap value but **no count of how many files hit it** for text files — binary truncation is counted and printed (`:1138` `$truncatedBinary`), text truncation is counted into `$truncatedFiles` (`:830`) and **never read again** (`grep -n '\$truncatedFiles'` → only `:778` init, `:830` increment). *Latent, not active here:* I verified0 walked files exceed the 8 MiB cap, because the large files (`tgweb/`, `graphify-out/`, `storage/logs/`) are all gitignored. So today the gap cannot hide anything — but the guard would silently truncate a large tracked file and print no count.

### C3. Ruled out (checked, found true)
- Exit codes 0/1/2/3 match `AGENTS.md:63` (`:118`, `:229`, `:1200`, `:1232`).
- `.env` tracked-only check is correct and deliberate (`:795-800`).
- Baseline ACCEPTED path works: 3 receipted exposures printed, exit 0.
- History depth `-1` = unbounded; shallow/promisor paths do print with exit 3 (`:950-1008`).
- No stash exists, so "every ref" is vacuously satisfied.

### C4. `bin/check-public-surface.php:23,49,419` cites `docs/decisions.md` for decision D-035. That file does not exist.

`docs/decisions/` is an empty directory; D-035 lives in `.brain/decisions.md:993`. Three citations point a reader at nothing.

---

## D. MINOR

| # | Claim | Reality |
|---|---|---|
| D1 | `docs/store.md:148,179` `php teleframe:tstore` | no `php teleframe:*` binary exists; needs `php artisan` |
| D2 | `docs/store.md:80,69` cite `TeleframeServiceProvider.php:687`, `TstoreCommand.php:380` | actual: `:791`, `:429` (claims true, citations stale) |
| D3 | `docs/templates.md:97` calls `EntityParser::spans(...)` | only `EntityParser` is `src/Core/Entities/` with 3 statics, no `spans`; it's on `Message\MarkdownEntityParser:95` |
| D4 | `docs/keyboards.md:32` "the 9-char token key id" | `Menu.php:100-103` `substr(id,0,8).dechex(version)` → **10 chars** for version ≥16 (constructor allows 1–255) |
| D5 | `docs/handlers.md:434` (see B8) | — |
| D6 | `README.md:199-201` `archive.exclude` drops `schema/` | `/schema` absent from the 36-entry list; `schema/sources/` ships |
| D7 | `README.md:30-31` "five providers" | `composer.json` has **6** (CHANGELOG says 6; README is the outlier) |
| D8 | `AGENTS.md:29-32` "Every path … carries an `@generated` marker" | 3,389 files in `src/Schema/Generated/` carry `// GENERATED — do not edit`; 60 migrations carry **no** marker. The stated mechanical test returns zero hits |
| D9 | `README.md:244` links `docs/superpowers/specs/` | no such directory (and `AGENTS.md:126-134` says specs are deliberately unpublished) |
| D10 | `CHANGELOG.md:733-736` "`.gitlab-ci.yml` ships four stages and five jobs" — "the file is real and complete" | `.gitlab-ci.yml:94-96` has **2** stages (`publish`, `live`); none of the 5 named jobs exists |
| D11 | `docs/scaling.md:96` `## ❄️ Cold Start, Measured## ❄️ Cold Start, Measured` | heading text duplicated; the `~49ms`/`2.3–2.7×` figures cite no script or commit |
| D12 | `docs/usage/app-framework.md:113` "constructor() … `('' on the mirror/event path)`" | `Update::fromMirror()` (`Update.php:172-174`) **populates** `'_'` — a deliberate 2026-09-26 fix; the docblock names this exact old bug |
| D13 | `docs/usage/host-install.md:60` "20 expected commands", "excludes notify/tstore/routing" | `bin/prove-host-install.php:92-118` asserts **22** and asserts all three |
| D14 | `docs/usage/host-install.md:53` "all six facade aliases" | **7** declared; the check loops over 7 (`prove-host-install.php:701`) |
| D15 | `docs/usage/integration.md:374` lists `TELEFRAME_PASSPORT_USER_LOOKUP_FIELD` | `config/passport.php:86-91` documents the key as **deliberately removed** ("read and discarded, so setting it changed nothing and said nothing") |
| D16 | `docs/schema/null-fk-inventory.md:374-375` block "B = 265 / C = 264" | numbers agree here but are unlabelled next to `:404`'s own drift note; `:53` baseline "270 tables, 798 FK legs, 477 groups" is ~60 migrations out of date |
| D17 | `docs/schema/model-relation-gap.md` carries 264 (§5a, §7a),266 (§5a table), 265 (actual) | all three off by 1–2 in one file; §7a declares 264 "DOES NOT SURVIVE" |
| D18 | `StreamSchema.php:13-16` "fixed key order so payloads are byte-identical" | only the 3 top-level keys are fixed; nested `update` passed through preserving caller order (`:50-54`). *Counter-evidence:* `RouteIdempotency::sortedKeys:169-178` **does** recursively ksort and says so — the author knows the distinction |
| D19 | `StreamSchema.php:13-14` "same stable shape {account_id, update, ts}" | DL path appends `reason`/`error` (`IngestConsumer.php:570-577`). Harmless — `decode()` ignores extras (`:88-92`) |
| D20 | `docs/templates.md:155` "48 tests / 95 assertions" | 55 `test*` methods across 5 files (runtime count depends on data providers; not run per constraints) |
| D21 | `docs/index.md:29` "266 tables, 53 with FK, 213 with none" | same inverted numbers as A3 |
| D22 | `CONTRIBUTING.md:7,11,27-31` describes a monorepo (`teleproto-core`, `packages/*/tests/`, pin checks) | single package; no `packages/` dir; `verify` has no pin check; `Teleproto` 404s. `SECURITY.md:11` same brand rot |
| D23 | `examples/ai-read-and-reply.php:24-26` "Credentials come from the ENVIRONMENT only" — `TG_API_ID`, `TG_API_HASH`, `TELEFRAME_SESSION` | file reads only `TG_PEER`; `AppTransportResolver.php:43` falls back to `new TeleframeClient` with `defaultApiId = 0` → throws at `TeleframeClient.php:134`. The three documented vars appear nowhere |

---

## STALE COUNTS & NAMES — which artefact produces which number

The spread in the brief is **not one artefact disagreeing with itself**; it is five different artefacts:

| Artefact | Tables | Columns | FK legs | Migrations |
|---|---|---|---|---|
| `mirror-shape.json` `tables` | **258** | 2023 | 461 | — |
| `mirror-shape.json` `_provenance` (generated, same run) | 258 | 2023 | 461 | — |
| `MirrorCatalog::tableNames()` post-`MirrorCtorSplitter` | **40** (incl. synthesised `tf_messages_service`) | | | |
| `Schema::create('tf_…')` deduped in the dial | **265** (269 incl. `telegram_*`/`tl_*`/`tg_*`) | | | |
| `src/Schema/Generated/Models/*.php` | **258** | | | |
| `src/Teleframe/Mirror/Models/*.php` | **252** | | | |
| Executed DDL at pinned commit `5cfa93ed` | 269 (265 `tf_*`) | | | **56** |
| HEAD | | | | **58** |
| worktree | | | | **60** |

So: 261 ≈ a stale `mirror-shape.json`; 264 ≈ `Schema::create` dedupe on an older tree; 265 = current `Schema::create`; 258 = current `mirror-shape.json`; 270 = the relation-graph's executed-DDL count on a tree with one more table. **The migration counts 17/56/58/59 are all self-labelled and correct for their stated tree** — including 17 = artisan commands, a different quantity entirely.

| Doc | Claimed | Measured | Artefact |
|---|---|---|---|
| `README.md:94-95` / `docs/index.md:29` | 266 tables, 53 FK, **213 none** | 261 / 260 / **1** | `mirror-relation-graph.md:35-37` |
| `endpoint-coverage.md:53,56,63` | `root-fact` 0, `unmodelled` 163, 0 `update*` ctors | **11 / 152 / 18** | fresh `EndpointCoverage::classify()` |
| `decomposition-footprint.md:219,334` | 261 / 2032 / 467 "all three confirmed" | **258 / 2023 / 461** | `mirror-shape.json` `_provenance` |
| `decomposition-footprint.md:233` | `261 − 40 = 221` | **`258 − 40 = 218`** | same |
| `model-build-order.md:1,31-34` | 47 unbound | **16** | doc's own command |
| `model-build-order.md:31-33` | 264 declared / 218 models / 217 bound | **265 / 252 / 249** | |
| `model-relation-gap.md:350,499` | 264, and 264→266 | **265** | `Schema::create` dedupe |
| `model-relation-gap.md:69` vs `null-fk-inventory.md:553` | 55 vs 57 cols | **57** | `mirror-shape.json` + migration |
| `AGENTS.md:24` / `llms.txt:33-39` | 17 commands | **24 registered** (23 classes + `NotifyCommand`) | provider `$this->commands([...])`, 6 providers |
| `CHANGELOG.md:62` | 160 keys / 150 READ | **168 / 158** | `ConfigKeyRegistry.php` |
| `README.md:31` | 5 providers | **6** | `composer.json` |
| `CHANGELOG.md:733` | 4 stages, 5 named jobs | **2 stages**, 5 *different* jobs | `.gitlab-ci.yml:94-96` |
| `CHANGELOG.md:912` | `.github/` holds 3 entries | **+4** `workflows/*.yml` | `find .github -type f` |
| `host-install.md:53,60` | 6 aliases / 20 commands,3 excluded | **7 / 22, 3 asserted** | `prove-host-install.php` |
| `SKILL.md:38-39` | `schema/methods-*.json` | `src/Schema/schema/methods-*.json` | `generate-method-schema.php:14,180` |
| `docs/decisions.md` (cited 3×) | D-035 decision record | **file absent**; it's `.brain/decisions.md:993` | |
| `docs/superpowers/specs/` (README:244) | design specs | **absent** | |
| `README.md:200` | `archive.exclude` drops `schema/` | **not excluded** | `composer.json` |

---

## RULES OUT — guarantees verified TRUE (the maintainer's list)

**`src/` docblocks** (28 verified) — `Handler` readonly + deterministic id; `RelayTicketBroker` Lua GET+DEL redeem-once (and its non-Redis fallback is honestly documented); `ManifestMac` chunk order enforced by `ObjectManifest::assertChunkOrder`; `ExportedAuthorization::toArray()` returns id + strlen only; `Supervisor::__destruct` and `SystemProcessSpawner::__destruct` both swallow; `PresenceFeed::announce()` always attempts + never rethrows; `LazyUserScope`/`DialogPeerResolver`/`RelayFrameDialBridge` never dial at construction; `PasswordConfirmer` logs no password + always rethrows; `MemoryNonceRegistry::consume` unsets before return, no I/O; `Chunker` pure; `DumpWorkspace` no mkdir at construct; `AccountRouteSeeder`/`Pruner`/`EloquentStoreIndex`/`WarmLedger`/`TelegramStoreChannel::ensureRegistry` idempotent; `StoreMaintenanceScheduleSpec::installSpec()` deterministic; `RouteIdempotency::keyFor` stable at any depth (recursive ksort); `ModelGenerator::useLines` + `SchemaRegenerator::businessDeclarations` deterministic; `VaultCrypto` Argon2id params; `TelegramAccount::markRevoked` idempotent; `ContainerResolver::refusing()` always refuses; `MessageSearchIndexer::toNfc` honest fallback.

**Root docs** — zero-regex allow-list is exactly `src/Laravel/*`, `src/Schema/*`, `src/Bot/*` (`phpstan.neon.dist`); all AGENTS.md gate commands exist; `composer.lock` gitignored; `llms.txt:17` "no top-level `generated/`" is true; all 14 docs paths in llms.txt/README resolve; `tgweb/` gitignored; `Route::telegramWeb()` ships `['tg.auth','tg.readonly']`; Passport inert by default; engine silent by default → `NullLogger`; batch limits `1020`/`32768`; the six bus wire keys byte-identical; `bus.md:92-94` dead-letter after 3 throws (contradicting the known `bus.md:258` "after 5" — both were checked independently and only `:258` is wrong); the passphrase-is-never-an-argv rule is correctly stated in `backup.md:99-109` (**and** violated by `usage/store-backup.md` — see A1); `teleframe:schema-update` never runs migrations.

**Counts confirmed correct** — 823 mtproto + 185 bot methods; 20 curated mtproto builders; 30 skill files; 7 facades; 67 polymorphic tables; `tf_accounts`' 7 columns; `LiveEndpointPolicy`'s exactly-6 `LIVE_SAFE`; `EndpointCoverage`'s 178 TL lines / 175 update ctors / 3 methods; `docs/user-client.md`'s 36-not-dialable and 34-unserialisable decompositions (both recompute exactly); `docs/store.md`'s 13 tstore actions.

---

## Assessment

**The defect class has three shapes, and the third is new:**

1. **Stale absolute** — a number or path drifted from an artefact that is still machine-maintained and drift-guarded (`endpoint-coverage.md` vs its own `--check` gate; `model-build-order.md`'s 47; `decomposition-footprint.md` vs `mirror-shape.json`'s `_provenance`). In every case the correct artefact existed and a guard existed; only the prose was never regenerated.

2. **False absence / false presence** — the doc asserts something is missing when it ships, or broken when it is correct. `usage/store-backup.md` (A1) is the sharpest instance in the whole set: it documents as a working example the exact practice the code removed *with a comment explaining the removal*, inverting a security guarantee into a hazard.

3. **Undisclosed coverage in a guard that discloses everything else** (C1/C2) — the credential guard's own header makes a completeness promise, and the one gap in it is silent. It is the only finding in this set about a *verification tool* lying about itself, and it compounds: the guard is the gate other gates trust, and its honesty is enforced by a reader noticing, not by a test.

Highest-value fixes, in order: **A1** (secret leak), **C1** (guard's own blind spot), **A2/A3** (README steering readers away from shipped, correct machinery), **B1/B2/B3** (known-limitations sections that are wrong in both directions).
