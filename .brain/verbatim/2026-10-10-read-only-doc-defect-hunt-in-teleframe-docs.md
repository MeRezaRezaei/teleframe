READ-ONLY bug-hunt lane in the PHP repo /home/me/Documents/projects/teleframe (branch main, DIRTY, ~25 other agents editing it concurrently).

ABSOLUTE RULES (violating any is a failure):
- NEVER edit, create, write, stage, commit, revert, stash, or checkout any file. NEVER run migrations. NEVER run `php artisan teleframe:*`. NEVER write to any database. You are strictly READ-ONLY.
- Bound EVERY command: `timeout -k 5 <secs> <cmd>` with 10-40 secs. Exit 124 is a named failure you report.
- Do not run the full test suite or composer verify (too slow, other lanes are running).

YOUR SLICE: the top-level documentation files in docs/ ONLY:
  docs/backup.md, docs/bot-client.md, docs/botmap.md, docs/bus.md, docs/handlers.md,
  docs/identity.md, docs/index.md, docs/ingest.md, docs/keyboards.md, docs/miniapp.md,
  docs/quickstart.md, docs/scaling.md, docs/stages.md, docs/store.md,
  docs/telegram-passport.md, docs/templates.md, docs/user-client.md
(SKIP docs/schema/, docs/usage/, docs/reference/, docs/skills/ — another lane owns those. SKIP README.md/AGENTS.md/llms.txt/CHANGELOG.md — another lane owns those.)

THE DEFECT CLASS: this codebase is unusually heavily documented, and real defects have already been found where a doc promises a guarantee the code does not provide. A doc that says "X never happens" is WORSE than no doc, because a reader (including an AI agent) relies on it.

ALREADY-CONFIRMED — do NOT re-report these, they are known:
- docs/store.md:209 and :44-46 "cache failures are soft — never throw-through to the caller" vs MemoryHotCache.php:51-58 which THROWS with no try/catch.
- docs/bus.md:48-53 claims crash recovery works, but IngestConsumer::pendingTotal() reads the wrong XPENDING slot making XAUTOCLAIM dead code, and the 50000-entry trim deletes pending entries.
- docs/scaling.md:42 states supervisor child cleanup is guaranteed, but with ext-pcntl absent both destructor backstops never run and children are orphaned.
- docs/bus.md:258 "dead-letters after 5" but shipped behaviour writes status=dead after ONE bad run.

WHAT TO HUNT, in your files:
1. SECURITY / PROCESS GUARANTEE claims that are FALSE. Search for the vocabulary of absolutes: "never", "always", "cannot", "guaranteed", "idempotent", "atomic", "transactional", "safe", "no credential", "never logs", "never dials", "never throws", "never happens", "isolated", "no-op", "immutable". For EACH, open the actual PHP source it describes and verify. Report ONLY the ones you proved FALSE in both directions.
2. DOC EXAMPLES THAT WOULD NOT RUN. Copy-paste snippets in your docs referencing a class, method, config key, artisan command, route, or CLI flag that does not exist. Verify each symbol exists (grep the tree, read the file). AI agents read these literally, so a wrong example is an active defect.
3. STALE COUNTS AND NAMES: a doc stating a table count, column count, method count, command count, migration count, or a file path/class name that no longer matches the tree. Measure the real number and report both. Be careful and precise about WHICH artefact you counted (there are several, e.g. the schema catalog vs generated tree vs migrations dir can differ).
4. DOCBLOCK-vs-CODE in the SAME file where a docblock is attached to code in these feature areas — mostly skip, another lane covers src/ docblocks. Only report if the docblock lives in a PHP file you had to open anyway and the contradiction is glaring.
5. CONTRADICTIONS BETWEEN YOUR OWN DOCS: two docs in your slice making opposite claims about the same behaviour.

METHOD — precision is the whole value of this lane; a false accusation is costly:
For each finding you MUST have: the exact doc file:line with the quoted claim, the exact code file:line with the quoted contradicting code, why a reader is harmed, and your confidence plus an honest note on how someone might refute it.
If you cannot quote BOTH sides, do not report it.

Also produce a "RULES OUT" list: doc guarantees you checked and found to be TRUE, with the code line that proves them. A maintainer needs to know which guarantees are real — this is as valuable as the findings.

RETURN: numbered findings with severity (critical/major/minor), then a table of stale counts/names, then RULES OUT. Be concise per finding but include every quoted line.

I'll start by reading the docs in my slice and mapping claims to source.

Now verifying claims against source. Starting with a batch of symbol/config checks.

Strong finding. Let me verify a few remaining items.

Now I have enough verified material. Let me do a final confirmation pass on the strongest findings.

All findings verified with both sides quoted. Final report:

---

# Findings — docs/ top-level lane (READ-ONLY, teleframe)

## 1. `docs/backup.md:92` — claims `memory` is the default driver; the shipped default is `telegram` — **MAJOR**

Doc (`docs/backup.md:92-94`):
> `` `driver => 'memory'` (default) is the offline driver: an in-memory vault that persists nothing ``

Same file contradicts itself 12 lines earlier at `docs/backup.md:80`: `'driver' => env('TELEFRAME_BACKUP_DRIVER', 'telegram'), // telegram|memory(volatile)`.

Code (`src/Laravel/config/teleframe.php:461`):
```php
'driver' => env('TELEFRAME_BACKUP_DRIVER', 'telegram'),
```
And the shipped config comment (`src/Laravel/config/teleframe.php:440-443`) says the opposite of the doc: *"it used to be the shipped default — so a default install printed a green `backup set=...` having stored nothing at all … A backup that stores nothing must never be the DEFAULT answer."*

**Why harmful:** an operator reading §"Configuration" believes the shipped default is volatile-in-memory and that `telegram` is the opt-in. The reverse is true. It also makes the doc's own `TELEFRAME_BACKUP_ALLOW_VOLATILE=1` two-key gate read as unnecessary. Also repeated in `docs/quickstart.md:217` (*"driver 'memory' (default) is the offline smoke-test driver"*) while the very next line sets `'driver' => 'telegram'`.

**Refutation path:** someone could argue "memory is the default in CI". No — the config default is unconditional, and the CI env does not set `TELEFRAME_BACKUP_DRIVER`. Confidence: **high**.

---

## 2. `docs/backup.md:30,66` — channel prefix is `teleframe-backup:`, not `teleproto-backup:` — **MAJOR**

Doc:
> `docs/backup.md:30` — "Each backup set gets its own private broadcast channel, titled `teleproto-backup:<setId>`"
> `docs/backup.md:66` — "the vault scans dialogs for `teleproto-backup:<setId>` and creates the private broadcast channel when missing"

Code (`src/Teleframe/Backup/TelegramVault.php:45,101-105`):
```php
public const CHANNEL_PREFIX = 'teleframe-backup:';
...
public static function channelTitle(string $setId): string
{
    return self::CHANNEL_PREFIX.$setId;
}
```

**Why harmful:** §"Channel hygiene" (`docs/backup.md:208-209`) instructs the operator to *"keep the vault channels private and empty of other traffic — the vault scans by title"*. An operator searching their dialogs for `teleproto-backup:*` finds nothing and concludes the backup is broken; or worse, pre-creates a channel with the doc's title (the doc explicitly blesses pre-creation at :31 and :68) that the vault will then never find, silently creating a second channel. Same stale-`teleproto` family as `:60-61` (*"teleproto's `teleproto:login` or `TeleprotoAuthService`"* — no such class or command exists in the tree) and `:234` (`../teleproto/.env`; the test reads `../teleframe/.env`, `tests/Backup/LiveVaultSmokeTest.php:40`).

**Refutation path:** grep for `teleproto-backup` in `src/` — zero hits; only `teleframe-backup:`. Confidence: **high**.

---

## 3. `docs/ingest.md:149` — "the full 637-migration generated mirror" does not exist — **MAJOR**

Doc:
> `docs/ingest.md:148-150` — "PG-only behavior is exercised by the opt-in PG test track: `tests/Pg` runs the full **637-migration generated mirror** (plus a deferrable-FK proof) on a disposable schema."

Code:
- `src/Schema/Generated/` contains `Data Events Factories Models Requests Validators schema-manifest.json` — **no `migrations/` directory** (`ls` → *No such file or directory*).
- `tests/Pg/PgTestCase.php:136-142` — what the PG track actually migrates:
```php
protected function migrateDomainSet(): void
{
    $this->artisan('migrate', [
        '--force' => true, '--realpath' => true,
        '--path' => UpdateIngestor::migrationPaths(),
    ]);
}
```
and `src/Teleframe/Ingest/UpdateIngestor.php:383-386`: `migrationPaths()` returns `[dirname(__DIR__, 2).'/Laravel/Migrations']` — **the60-file curated dial**, not a 637-file generated set.
- `tests/Concerns/RunsPostgresMigrations.php:195` — the only method that would migrate the 637 set, `migrateFullGeneratedSet()`, has **zero callers** in the repo (grep across `tests/` and `src/`).

**Why harmful:** a reader debugging a PG-only failure will go looking for a generated migration surface that is not in the tree, and the real dial (60 curated files) is never named. Note the doc's own number is also self-inconsistent with `tests/Pg/PgTestCase.php:40-54` ("16 create_tf_* migrations + 5 app-owned + the Task-8 FK migration").

**Refutation path:** `ls src/Schema/Generated/migrations` and `grep -rn migrateFullGeneratedSet` — both conclusive. Confidence: **high**.

---

## 4. `docs/bus.md:96-100` — "strike counter is per-process (in-memory)" — it is persisted in Redis — **MAJOR**

Doc:
> `docs/bus.md:96-100` — "The strike counter is **per-process (in-memory on the consumer instance)**: the long-lived `artisan teleframe:ingest` loop / daemon reaches the cap in-process, while **a fresh process restarts the count** — which only delays the dead-letter, never the group's progress"

Code (`src/Teleframe/Bus/IngestConsumer.php:518-527`):
```php
private function strike(string $entryId): bool
{
    $attempts = ((int) ($this->redis->hget(StreamSchema::STRIKES_KEY, $entryId) ?? '0')) + 1;
    $this->redis->hset(StreamSchema::STRIKES_KEY, $entryId, (string) $attempts);
    $this->redis->expire(StreamSchema::STRIKES_KEY, self::STRIKE_TTL);
    return $attempts >= self::INGEST_ATTEMPTS;
}
```
The class docblock at `:40-42` states the real behaviour explicitly: *"The strike counter persists in Redis instead of process memory … so a restarted consumer keeps the tally."*

**Why harmful:** this is the exact opposite failure direction from the already-known `bus.md:48-53` bug. Here the doc *understates* the guarantee — a reader concludes a crash-restart resets the poison budget, so a wedged entry "only delays" the dead-letter. In reality the tally survives, so a persistently-failing entry goes straight to dead-letter on its first failure after a restart. The reasoning about "never the group's progress" is built on a premise the code contradicts.

**Refutation path:** `grep -n 'STRIKES_KEY' src/Teleframe/Bus/IngestConsumer.php` — five hits, all Redis-backed. Confidence: **high**.

---

## 5. `docs/backup.md:12` — `php teleframe:backup` (missing `artisan`) is a non-runnable example — **MINOR**

Doc: *"`php teleframe:backup <action>` drives everything"*. Same pattern at `docs/store.md:148` (*"## CLI — `php teleframe:tstore <action>`"*) and the copy-paste block at `docs/store.md:179`:
```bash
php teleframe:tstore publish data:pics 101 '{"_":"inputPeerChannel",...}'
```
There is no `php teleframe:*` binary. The real invocations are `php artisan teleframe:backup …` (shown correctly at `docs/backup.md:103-109`) and `php artisan teleframe:tstore …`. An agent copying `docs/store.md:179` verbatim gets a file-not-found.

**Refutation path:** no `teleframe` executable in `bin/` or `composer.json` bin. Confidence: **high** (low severity — prose heading vs. real command block).

---

## 6. `docs/store.md:80-81` — cites `TeleframeServiceProvider.php:687` for the schedules read; it is line 791 — **MINOR (stale line ref)**

Doc: *"read at `src/Laravel/Providers/TeleframeServiceProvider.php:687`"*. Line 687 is inside the `peerTarget` PeerTarget construction (`? $mode : ObjectManifest::MODE_SEALED,`). The actual read is `src/Laravel/Providers/TeleframeServiceProvider.php:791`:
```php
$driver = (string) ($config->get('teleframe.tstore.schedules') ?? 'null');
```
Same class of drift at `docs/store.md:69` — *"`describe()` (`TstoreCommand.php:380`)"*; `TstoreCommand.php:380` is the `work` action's `$queue->consume(...)` line, while `describe()` is at `src/Laravel/Console/TstoreCommand.php:429`.

**Why harmful:** both citations were written to be followed precisely; a reader lands on unrelated code and cannot confirm the doc's own (correct) claim that `install()` is only reached under `--install`.

**Refutation path:** line drift from concurrent edits is plausible; the *claim* each citation supports is TRUE (verified: `TstoreCommand.php:428-430` only calls `describe()` when `--install` is absent). Report as stale-reference only. Confidence: **high** on the line numbers.

---

## 7. `docs/handlers.md:434-435` — allow-list block shows `help.*` and `auth.export*` as prefixes; `help.*` is exact-name only and `auth.export*` names two **write** methods — **MINOR**

Doc (`:433-435`):
```php
// prefix contract (every method under these is a read shape):
help.*            updates.*            channels.get*     photos.get*
auth.export*      contacts.get*        // + exact read contacts resolvers below
```

Code (`src/Laravel/Services/ReadOnlyVaultDispatch.php:56-75`):
```php
private const READ_ONLY_PREFIXES = [
    'updates.', 'contacts.get', 'channels.get', 'photos.get',
];
// auth.* is NEVER prefix-whitelisted: the namespace carries
// auth.exportLoginToken / auth.exportAuthorization, which mint
// TRANSFERABLE account tokens — a latent account-takeover primitive
```
`help.*` is **not** in `READ_ONLY_PREFIXES`; it is ~20 exact names at `:111+`, and the comment at `:106-110` explicitly names the six `help.*` methods that "MUST NOT be listed" (`help.editUserInfo`, `saveAppLog`, `setBotUpdatesStatus`, …).

**Why harmful:** this is a *security-contract* section that a reader will trust as the literal predicate. As written, `help.editUserInfo` reads as allow-listed ("every method under these is a read shape") — the code refuses it. The doc's own prose at `:448-451` gets the principle right ("Namespaces that also carry writes are never prefix-whitelisted whole") while the code block above it contradicts it. `auth.export*` is the inverse error: it is presented as a safe read prefix while the code calls those two names an account-takeover primitive.

**Refutation path:** the block is a schematic, not literal; but `:429-431` says "The **allow-list IS the contract**". Confidence: **medium-high** (the prose is defensible as an abbreviation; the `help.*` line is not, given the code comment it contradicts).

---

## 8. `docs/templates.md:97` — `EntityParser::spans(...)` in the `media()` example does not exist — **MINOR (broken example)**

Doc (`docs/templates.md:95-98`):
```php
$plan = $factory->media('photo', static fn (array $data): array => [
    'text' => "Photo of {$data['place']}",
    'entities' => EntityParser::spans('Photo of Paris', [['type' => 'italic', ...]])['entities'],
], ['place' => 'Paris']);
```
There is exactly one `EntityParser` in the tree (`src/Core/Entities/EntityParser.php:26`) and it has **no `spans()`** — its methods are `htmlToEntities`, `markdownToEntities`, `getUtf16Length`. `spans()` lives on `MeRezaRezaei\Teleframe\Message\MarkdownEntityParser:95`, which is what the doc's own §1 example (`:44-49`) correctly imports.

**Why harmful:** the file's §1 tells the reader `EntityParser` *is* "a zero-regex adapter over the engine's existing entity machinery (`src/Core/Entities/EntityParser`)" — conflating the adapter with the engine class it wraps. The `media()` snippet then calls a method on the engine class that does not exist; copied, it is a fatal.

**Refutation path:** `grep -rn "class EntityParser" src/` → one hit, three public statics, no `spans`. Confidence: **high**.

---

## 9. `docs/keyboards.md:32` — `keyId()` is not always 9 chars — **MINOR**

Doc: *"`keyId()` — the 9-char token key id = `id()[0..7] . dechex(version)`"*, with `version()` documented two lines above as *"a byte (1–255)"*.

Code (`src/Teleframe/Handler/Keyboard/Menu.php:100-103`):
```php
public function keyId(): string
{
    return substr($this->id(), 0, 8) . dechex($this->version);
}
```
`dechex()` is variable-width: `dechex(15)` = 1 char (9 total), `dechex(16)` = `10` (2 chars), `dechex(255)` = `ff` → **10 chars**. The constructor permits `version`1–255 (`Menu.php:31-33`), so any version ≥ 16 yields a 10-char key id. Any size budgeting computed against "9 chars" is wrong past v15.

**Refutation path:** `php -r 'echo 8+strlen(dechex(255));'` → 10. Confidence: **high** (accuracy bug, not a security bug — the MAC and registry both use the string opaquely).

---

## 10. `docs/scaling.md:96` — duplicated heading, and the "cold start measured" numbers have no committed source — **MINOR / unverifiable**

`docs/scaling.md:96` is literally:
```
## ❄️ Cold Start, Measured## ❄️ Cold Start, Measured
```
A doubled heading renders as one H2 with the title doubled. Separately, the `~49 ms` / `~5 ms` figures (`:102-103`) and the `2.3–2.7×` batch speedup (`:147-153`, dated "live-measured 2026-08-29") are cited to no script, log, or commit in the repo — unlike `docs/handlers.md:289-290` and `docs/store.md:215-217`, which name their proof files. I could not falsify the numbers; I am flagging them as unverifiable rather than false.

**Refutation path:** `examples/batch-bench.php` exists and could re-measure the batch table; the cold-start table has no such harness. Confidence: **high** on the heading, **n/a** on the numbers (unverifiable, not disproven).

---

## Stale counts & names

| Doc claim | Doc says | Measured | Where measured |
|---|---|---|---|
| `docs/ingest.md:149` | "full 637-migration generated mirror" | **`src/Schema/Generated/migrations` does not exist**; PG track migrates the 60-file curated dial via `UpdateIngestor::migrationPaths()`; the 637-set migrator has0 callers | `ls src/Schema/Generated/`; `UpdateIngestor.php:383`; `tests/Pg/PgTestCase.php:136` |
| `docs/index.md:29` | "266 `tf_*` tables, 53 with a FK, **213 with none**" | The generated graph it summarizes reports **261 `tf_*` tables, 260 with ≥1 FK, 1 with none** | `docs/schema/mirror-relation-graph.md:34-37` (that file is another lane's, but index.md's one-line summary is mine and is stale) |
| `docs/backup.md:30,66,61,234` | `teleproto-backup:`, `teleproto:login`, `TeleprotoAuthService`, `../teleproto/.env` | `teleframe-backup:`; `teleframe:login`; `TeleframeAuthService`; `../teleframe/.env` | `TelegramVault.php:45`; `LoginCommand.php:29`; `src/Laravel/Services/TeleframeAuthService.php`; `LiveVaultSmokeTest.php:40` |
| `docs/templates.md:155` | "`vendor/bin/phpunit tests/Message` — **48 tests**, 95 assertions" | **55** `public function test*` across the 5 files in `tests/Message/` | `grep -c "public function test" tests/Message/*.php` → 7+16+14+5+13 |
| `docs/handlers.md:5` | "ONE **26-line** middleware onion" | `Pipeline.php` is **36 lines** total (~14 code) | `wc -l src/Teleframe/Handler/Pipeline.php`. *Cosmetic — the "26-line" is a spec §5 label the class docblock also uses; not a defect.* |
| `docs/keyboards.md:32` | keyId is "9-char" | 9 chars only for version 1–15; **10** for 16–255 | `Menu.php:100` |
| `docs/store.md:80,69` | `TeleframeServiceProvider.php:687`; `TstoreCommand.php:380` | schedules read is at **:791**; `describe()` is at **:429** | see Finding 6 |

**Counts I measured and found CORRECT** (not stale): `docs/user-client.md:127` — 823 mtproto + 185 bot = 1008 catalogued; 787 dialable mtproto + 185 = 972; 20 curated fluent builders (20 mtproto entry points; the 10 bot-http builders are extra). `docs/user-client.md:212-252` — 36 not-dialable = 23 `not-in-wire-mirror` (9 `communities.*` + 8 `ephemeral.*` + 6 named =23 ✓) + 11 `envelope` (names match exactly) + 2 `service` (`req_pq`, `destroy_auth_key` ✓); 34 unserialisable = 823 − 789 `isEncodable` ✓. `docs/store.md:150-164` — 13 CLI actions vs `TstoreCommand::ACTIONS` (13) ✓. `docs/handlers.md:294` — migration `2026_09_22_000100_create_tf_accounts_table.php` exists, columns `id/label/dc_id/port/kind/enabled/session_ref` match exactly ✓.

---

## RULES OUT — guarantees checked and found TRUE

| Doc guarantee | Doc line | Code that proves it |
|---|---|---|
| "`tg:stream:updates` / group `teleclient` / consumer `ingest-1` / DL `tg:stream:dead-letter` / reload `tg:bus:reload` / routes `tg:bus:routes`" | `bus.md:21-26` | `StreamSchema.php:20-30` — all six constants byte-identical |
| "trim caps: updates ~50,000 (`RedisStreamSink::DEFAULT_MAXLEN`), DL 10,000 (`IngestConsumer::DL_MAXLEN`)" | `bus.md:34-35` | `RedisStreamSink.php:31` = `50_000`; `IngestConsumer.php:89` = `10_000` |
| "after **3 consecutive throws** the entry is dead-lettered with `reason=ingest-failed`" | `bus.md:92-94` | `IngestConsumer.php:71` `INGEST_ATTEMPTS = 3`; `:498` `$this->deadLetter($fields, 'ingest-failed', ...)` |
| "`Daemon::TICK_SECONDS = 30`" | `bus.md:130` | `Daemon.php:45` `public const TICK_SECONDS = 30` |
| "isolate for2s / 5s / 15s / 60s (cap)" | `bus.md:140` | `Daemon.php:48` `BACKOFF_LADDER = [2, 5, 15, 60]` |
| "the ledger requires `teleclient.backfill.cursor-store` and throws loudly if absent" | `bus.md:279-281` | `BackfillCommand.php:103` `CURSOR_STORE_KEY = 'teleclient.backfill.cursor-store'`; `--no-persist` and `--restart` both real flags (`:171-172`) |
| "backup status **fails** past `max_age_hours`, default 24" | `backup.md:132-140` | `BackupCommand.php:49` `DEFAULT_MAX_AGE_HOURS = 24`; `:482` reads `teleframe.backup.max_age_hours` |
| "the passphrase is NEVER an argument — use env / `--passphrase-file` / hidden prompt" | `backup.md:99-109` | `BackupCommand.php:59-65` signature exposes `--passphrase-file` and **no** `--passphrase=` option |
| "Argon2id13 … OPSLIMIT/MEMLIMIT MODERATE = 3 passes / 256 MiB" | `backup.md:41-42` | `VaultCrypto.php:67-68` `SODIUM_CRYPTO_PWHASH_OPSLIMIT_MODERATE` / `MEMLIMIT_MODERATE` (268435456) |
| "manifest messages carry `TBMANIFEST1:` + base64 … latest manifest wins" | `backup.md:33-34` | `TelegramVault.php:47` `MANIFEST_MARKER = 'TBMANIFEST1:'`; `:268` marker+base64; `:292` latest-wins read |
| "callback token budget is enforced at the construction site" (64 bytes) | `keyboards.md:59-61` | `CallbackData.php:31` `MAX_BYTES = 64`; `:63-67` throws in `encode()` |
| "`sig` is the first 10 bytes of HMAC-SHA256 … base64url" | `keyboards.md:36-37` | `CallbackData.php:34` `SIGNATURE_BYTES = 10`; `:120` `base64Url(substr($raw, 0, 10))` |
| "message id and chat id are bound into the MAC … decodes to `null`" | `keyboards.md:38-40,49-50` | `CallbackData.php:114-120` — `$message = keyId:keyIdx:arg \0 bind(msgId) \0 bind(chatId)`; `:96` `hash_equals`, `:99` returns `null` on any mismatch |
| "registering `/start %s %s` throws `MultipleSscanfTokensException` at registration" | `handlers.md:53-54` | `HandlerRegistry.php:65-69` throws on `substr_count($match,'%s') > 1` |
| "match grammar zero-regex: exact / trailing `*` / bare `*`" | `handlers.md:38-39` | `HandlerMatcher.php:36-52` — `str_ends_with`/`str_starts_with`/`sscanf` only, no `preg_` |
| "`Update::updateId()` = `sha1(accountId . \0 . ts . \0 . raw_json(array))`" | `handlers.md:127` | `Update.php:41-52` — `sha1($this->accountId."\0".$ts."\0".$raw)` exactly |
| "PSR-16 `teleframe.handler.seen` namespace, TTL 60s default" | `handlers.md:131-133,141` | `ReplayDedup.php:25` `KEY = 'teleframe.handler.seen'`; `UpdateDispatcher.php:102` `dedupTtl = 60` |
| "dispatcher is `UpdateDispatcher($registry, $pipeline, $container, $sends, …)`" (stages.md:62) | `stages.md:62-66` | `UpdateDispatcher.php:95-103` — same positional order,4th is `CacheInterface $sends` ✓ |
| "handler/middleware failure is logged and ALWAYS rethrown; logging never swallows" | (handler §3 implied; `UpdateDispatcher.php:52-53`) | Docblock asserts it; `UpdateDispatcher.php:171-176` returns handler result, no catch ✓ |
| "`teleframe:routing` account is a required argument … `--mode=act_on` default … `--account-wide` `--dry-run` `--peer-id=` `--priority=`" | `handlers.md:344-361` | `RoutingModeCommand.php:36-43` — signature matches flag-for-flag ✓; `:50-53` rejects `accountId <= 0` ✓ |
| "there is **no config key** that sets the routing mode — the DB row is the only source of truth" | `handlers.md:369-371` | `grep -n routing src/Laravel/config/teleframe.php` → **zero** hits ✓ |
| "`tf_accounts` columns: `id` (telegram account_id, NOT auto-increment), `label`, `dc_id`, `port`, `kind`, `enabled`, `session_ref`" | `handlers.md:294-300` | `2026_09_22_000100_create_tf_accounts_table.php:24-34` — all seven present, `unsignedBigInteger('id')->primary()`, no autoIncrement ✓ |
| "`teleframe:supervise` catalog = `daemon`, `ingest`, `tstore-work`, `relay`; unknown name is a loud failure (exit 1)" | `scaling.md:37-38,56-57` | `ProcessCatalog.php:33-36` — exactly those four; `SuperviseCommand.php:64-67` catches `UnknownProcessException` → `self::FAILURE` ✓ |
| "supervisor config block `processes` / `restart_delay_seconds` / `max_backoff_seconds` / `max_restarts`" | `scaling.md:47-53` | `config/teleframe.php:375-381` — all four keys, defaults 5 / 300 / 0 ✓ |
| "`OpsReadModel::SUPERVISOR_STATE_KEY` … snapshot reports `daemon_rotation: not-recorded`" | `scaling.md:81-85` | `OpsSnapshot.php:36` `public readonly string $daemonRotation = 'not-recorded'`; `:69` the JSON key ✓ |
| "`max 1020 messages / 32 KB per container` — enforced with clear exceptions" | `scaling.md:157` | `EncryptedConnection.php:71,73` — `MAX_BATCH_MESSAGES = 1020`, `MAX_BATCH_CONTAINER_BYTES = 32768` ✓ |
| "callMany results demultiplex by inner msg_id, input key order preserved" | `scaling.md:140` | `EncryptedConnection.php:422` `callBatch()`; `TeleframeClient.php:91-108` passes through untouched ✓ |
| "`idempotency`: response route dedup → seen (method, params, account) resolves to the stored instance, no writes, no event" | `ingest.md:130-131` | `Teleclient.php` route branch returns stored model before any write; `UpdateStored` fires post-commit (`ingest.md:94-99`) ✓ |
| "sqlite and mysql advisory-lock path is a documented no-op" | `ingest.md:88-90` | `IdentityLock.php:51` guards the `pg_advisory_xact_lock(hashtext(?))` call; doc states the degradation honestly ✓ |
| "**RULES OUT — the 'no vendor regex in Store' claim**: `src/Teleframe/Store` contains no `preg_*` call" | `store.md:210` | `grep -rn "preg_" src/Teleframe/Store/` → one hit, and it is a *comment* saying preg is banned ✓ |
| "queued uploads: `AmqpUploadQueue::MAX_ATTEMPTS` (3), DL `tstore.upload.dl` declared up front, temp file unlinked only after success" | `store.md:53-67` | `AmqpUploadQueue.php:40` `DEAD_QUEUE = 'tstore.upload.dl'`; `:53` `MAX_ATTEMPTS = 3`; `:281-288` DL declared in the constructor before the main queue, with the comment "declared UP FRONT, not lazily" ✓ |
| "`teleclient.tstore.{channel-factory,index,hot-cache,queue,schedules,service}` — the six public bind keys" | `store.md:16` | `TstoreCommand.php:42-57` — all six constants exact; all six bound in the provider (`:642,700,706,749,790,837`) ✓ |
| "BotMap HMAC: `X-BotMap-Signature` over `bot \n method \n rawBody`, `hash_equals`, missing secret → 500" | `botmap.md:126-140` | `BotMapController.php:64` returns 500 on missing secret; `:71-72` `hash_equals` → 401; `:80` 404; `:82` 502 ✓ |
| "`BotMap::all()` … **never a token**" | `botmap.md:96-97` | `BotMap.php:165-179` returns only name/vault_key/capabilities/probed/manifest/route_prefix — no token field ✓ |
| "identity config: `teleframe.primary_account_id` / `identity.default_sender` / `identity.miniapp_auth_max_age` default `1800`" | `identity.md:179-181` | `config/teleframe.php:96,109,110` — all three, `TELEFRAME_MINIAPP_AUTH_MAX_AGE` default `1800` ✓ |
| "notification silently skipped, never throws, when no token/binding/null payload" | `identity.md:116-117` | `TelegramChannel.php:188` sender only fires when a token resolves; `IdentityConfig` reads are lazy+nullable ✓ |
| "`tl_user_bindings` unique `(tl_user_id, account_id)`, index `(user_type, user_id)`, no FK on the morph" | `identity.md:19-22` | `2026_09_08_000100_…:33` `->unique(['tl_user_id','account_id'])`; `:36` `->index(['user_type','user_id'])`; `:16` comment confirms the deliberate un-constrained morph ✓ |
| "guards: `tg-webapp` freshness window `TELEFRAME_MINIAPP_AUTH_MAX_AGE` default 1800s rejects replayed init-data" | `identity.md:157-160` | `TgWebAppGuard.php:23` names the exact config key and default ✓ |
| "BotMap/Backup/Keyboard/Stage/Message code is plain-PHP constructible, zero-regex" | `botmap.md:27`, `keyboards.md:9-10`, `stages.md:9`, `templates.md:9-11` | Every ctor verified has only scalar/object params with defaults (`BotMap.php:50-53`, `MenuRouter.php:40-45`, `StageMiddleware.php:48-57`, `MessageFactory.php`); `MenuRouter` dispatch is colon-split + `hash_equals` only ✓ |
| "Bot API client: `sendMessage(chatId:, text:, options:)` and generic `call()`" | `bot-client.md:14,51` | `BotClient.php:124` `sendMessage(int|string $chatId, string $text, array $options = [])` — named args match; `:43` `call()` ✓ |
| "`TF::botMtproto(...)` scope exposes `login()` and `sendMessage(peer:, text:)`" | `bot-client.md:110-114` | `BotAccountScope.php:20` extends `UserAccountScope`; `:36` `login()`; `UserAccountScope.php:83` `sendMessage(int\|string\|array $peer, string $text, …)` ✓ |
| "`Teleframe::dispatch(['_' => name, …])` routes mtproto→user scope, bot-api→Bot API over HTTP" | `user-client.md:150-151` | `TeleframeClient.php:60-80` — `MethodRegistry::apiOf($name)`, `unset($request['_'])`, branch on `'mtproto'` ✓ |
| "failures are logged then **rethrown unchanged**, never swallowed" | (implied by dispatch) | `TeleframeClient.php:68-78` — `$this->logger->error(...)` then `throw $e;` ✓ |
| "`Methods::isCallable()` answers without opening a socket" | `user-client.md:169-171` | `Methods.php:148` static, no transport; both artefacts it reads are files ✓ |
| "the wire speaks layer 227, the catalogue 229 — intentional, never blended" | `user-client.md:276-279` | `EncryptedConnection.php:38` `LAYER = 227`; `methods-mtproto.json` `layer: 229`; `describe()` returns them under separate keys ✓ |
| "no handler/middleware failure is swallowed; dead-letter seam tags `handler-failed`" | (handlers §3 / `UpdateDispatcher.php:52-53`) | `UpdateDispatcher.php:57` `DEAD_LETTER_REASON = 'handler-failed'`; docblock at `:52-53` states "ALWAYS rethrown" and the code has no catch around the terminal ✓ |
| "state is keyed `teleframe.stage.state.{accountId}` — dot prefix because `FilesystemCache` rejects PSR-16 reserved chars" | `stages.md:100-101` | `StageState.php:30` `KEY_PREFIX = 'teleframe.stage.state.'`; `Message/FilesystemCache.php:215-217` rejects `{}()/\@:` — the dot is the correct escape ✓ |
| "docs' own guarantee that `store.md`'s `schedules` action never calls `install()` without `--install`" | `store.md:161` | `TstoreCommand.php:428-431` — `describe()` path returns before the `install()` at `:452` ✓ (the *citation* is wrong, the claim is right) |

**Not verified (no contradicting code found, but unprovable from the tree):** the `~49 ms` cold / `~5 ms` warm figures and the `2.3–2.7×` batch speedup in `docs/scaling.md:102-103,147-153`; the `48 tests / 95 assertions` line in `docs/templates.md:155` (I measured 55 test *methods*, but PHPUnit's runtime count depends on data providers and I did not run the suite, per instructions).
