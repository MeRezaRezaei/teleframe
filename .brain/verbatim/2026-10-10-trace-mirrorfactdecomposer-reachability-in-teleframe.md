READ-ONLY investigation in the Laravel PHP package at /home/me/Documents/projects/teleframe.

ABSOLUTE RULES: never edit/create/stage/commit/revert/stash/checkout any file in that repo. Read + static reasoning only. Throwaway probe scripts may go to /tmp ONLY. NEVER run migrations, NEVER run `php artisan teleframe:*`, NEVER write to a DB, NEVER open a network socket. Do NOT composer install, do NOT run the full phpunit suite. Wrap EVERY command: `timeout -k 5 <secs> <cmd>` with 10-40s.

GOAL: Establish, with exact quoted `file:line` evidence, whether `MeRezaRezaei\Teleframe\Schema\Mirror\MirrorFactDecomposer` (file src/Schema/Mirror/MirrorFactDecomposer.php) is on the SHIPPED, DEFAULT-CONFIGURED ingest path.

Trace the FULL call chain from a shipped entry point down to `MirrorFactDecomposer::castValue()` usage (i.e. `decompose()` / `childRow()`). Candidate entry points to investigate:
- the daemon loop (src/Laravel/Console/DaemonCommand.php or Daemon/*)
- src/Laravel/Console/IngestCommand.php (teleframe:ingest)
- the Bus / Redis-stream consumer path (src/Teleframe/Bus/**), including consumer groups and route tables
- src/Laravel/MirrorIngesterFactory.php
- src/Teleframe/Ingest/UpdateIngestor.php, MirrorUpdateIngester.php, MirrorResultIngester.php
- src/Teleframe/Daemon/**
- src/Teleframe/Backfill/**
- anything wired by src/Laravel/TeleframeServiceProvider.php
- any webhook route / macro

For EACH hop, quote the actual source line(s) verbatim with `file:line` so the chain is provable, e.g.:
  src/Teleframe/Ingest/UpdateIngestor.php:761   return self::$decomposer = new MirrorFactDecomposer(new MirrorTableResolver($catalog, $scheme), $catalog);

Also determine and quote:
- whether the mirror ingest path is enabled by DEFAULT or requires a config flag / env var / non-default config (quote the config default in src/Laravel/config/teleframe.php or wherever config lives, and the exact `if`/`match` guard that short-circuits). If there is no guard, say plainly "none found".
- the concrete config keys + the concrete user action (which artisan command, which Telegram account action, which endpoint) that causes a row to actually be decomposed and written.

DELIVERABLE (structured markdown):
1. VERDICT: REACHABLE / UNREACHABLE / REACHABLE-ONLY-WITH-NON-DEFAULT-CONFIG
2. FULL CALL CHAIN as an ordered list, each step with quoted `file:line` + the verbatim code line.
3. GUARDS/feature flags/defaults with quoted evidence, or "none found".
4. CONFIG + concrete user action that triggers it, with quoted file:line.
5. Anything you could NOT establish — name the unproven hop explicitly. Do not speculate; if a hop is unproven, say "could not establish" and explain.

Be rigorous about the "configured by default" part — this is the crux. Quote the actual default value.

I'll start by locating the class and mapping its references.

`IngestCommand` resolves `IngestConsumer` with no args — checking whether the container injects the mirror seam.

Key finding forming: `teleframe:ingest` resolves `IngestConsumer` from the container without the mirror seam. Verifying.

Now confirming exact line numbers and the guard question.

Key insight emerging. Let me verify the `teleframe:ingest` container-resolution path and the guard question.

Now the crucial check: `teleframe:ingest` resolves `IngestConsumer` with no args → `mirrorIngester = null` → falls to the `client->ingest()` branch, which reaches `UpdateIngestor`. Verifying.

All hops verified. Compiling the deliverable.

# MirrorFactDecomposer — Reachability Report

## 1. VERDICT

**REACHABLE** — on the shipped, default-configured path via `php artisan teleframe:ingest`.

No config flag gates it. `MirrorFactDecomposer::castValue()` is reached through **`UpdateIngestor`** (`decomposeChildren()` → `childRow()` → `castValue()`), which is the container singleton bound unconditionally at `src/Laravel/Providers/TeleframeServiceProvider.php:120`. There is **no `if`/config guard** anywhere on that chain.

The `MirrorIngesterFactory` route (`decompose()`, via the `MIRROR_INGESTER_KEY` seam) is a **second, independent** path that also reaches `castValue()` — it requires the daemon to be running with accounts, but that is a separate chain, not a prerequisite for the first.

## 2. FULL CALL CHAIN

### Chain A — default-configured (`teleframe:ingest`)

| # | Hop | Evidence |
|---|---|---|
| 1 | `php artisan teleframe:ingest` resolves the consumer from the container | `src/Laravel/Console/IngestCommand.php:36` — `$consumer = $this->getLaravel()->make(self::CONSUMER_CLASS);`<br>`src/Laravel/Console/IngestCommand.php:21` — `public const CONSUMER_CLASS = 'MeRezaRezaei\Teleframe\Bus\IngestConsumer';` |
| 2 | Container resolves `IngestConsumer` — **no explicit binding exists** (autowired), so `$mirrorIngester` defaults to `null` | `src/Teleframe/Bus/IngestConsumer.php:143` — `?callable $mirrorIngester = null,`<br>`src/Teleframe/Bus/IngestConsumer.php:149` — `$this->mirrorIngester = $mirrorIngester === null ? null : $mirrorIngester(...);`<br>(Verified: `grep "IngestConsumer::class" src/Laravel/Providers/` → **no match**.) |
| 3 | Consumer drains the stream | `src/Teleframe/Bus/IngestConsumer.php:98` — `$batch = $consumer->consumeOnce();` (command loop)<br>`src/Teleframe/Bus/IngestConsumer.php:301` — `if ($this->handleEntry($entryId, $fields, $forwarded, $routes)) {` |
| 4 | **`$mirrorIngester === null`, so the `else` branch runs** | `src/Teleframe/Bus/IngestConsumer.php:465` — `if ($this->mirrorIngester !== null) {`<br>`src/Teleframe/Bus/IngestConsumer.php:471` — `} else {`<br>`src/Teleframe/Bus/IngestConsumer.php:472` — `$root = $this->client->ingest($entry['update'], $entry['account_id']);` |
| 5 | `Teleclient::ingest()` delegates to `UpdateIngestor` | `src/Teleframe/Teleclient.php:42` — `$root = $this->ingestor->ingest($update, $accountId);` |
| 6 | `UpdateIngestor::ingest()` — **no guard**, only a `'_'` presence check | `src/Teleframe/Ingest/UpdateIngestor.php:436` — `$ctor = (string) ($payload['_'] ?? '');`<br>`src/Teleframe/Ingest/UpdateIngestor.php:437` — `if ($ctor === '') {`<br>`src/Teleframe/Ingest/UpdateIngestor.php:443` — `$root = DB::transaction(fn (): ?Model => $this->ingestImpl($payload, $accountId, $ctor));` |
| 7 | `ingestImpl()` routes a `message` ctor to `writeMessage()` | `src/Teleframe/Ingest/UpdateIngestor.php:500` — `if (in_array($ctor, self::MESSAGE_CTORS, true)) {`<br>`src/Teleframe/Ingest/UpdateIngestor.php:501` — `return $this->writeMessage($payload, $accountId, $ctor);`<br>`src/Teleframe/Ingest/UpdateIngestor.php:102` — `private const MESSAGE_CTORS = ['message', 'messageEmpty', 'messageService'];` |
| 8 | `writeMessage()` calls the catalog-driven child writer | `src/Teleframe/Ingest/UpdateIngestor.php:632` — `$this->writeChildrenFromCatalog($table, $accountId, $payload, $fill);` |
| 9 | **The decomposer call** | `src/Teleframe/Ingest/UpdateIngestor.php:693` — `$decomposed = $this->decomposer()->decomposeChildren($table, $accountId, $parentRow, $payload);` |
| 10 | Decomposer built lazily, memoised, **no guard** | `src/Teleframe/Ingest/UpdateIngestor.php:754` — `if (self::$decomposer instanceof MirrorFactDecomposer) {`<br>`src/Teleframe/Ingest/UpdateIngestor.php:761` — `return self::$decomposer = new MirrorFactDecomposer(new MirrorTableResolver($catalog, $scheme), $catalog);` |
| 11 | `decomposeChildren()` → `childRow()` per child | `src/Schema/Mirror/MirrorFactDecomposer.php:304` — `'row' => $this->childRow($child, $accountId, $parentRow, $position, $element, $clues, $payload),`<br>`src/Schema/Mirror/MirrorFactDecomposer.php:313` — `'row' => $this->childRow($child, $accountId, $parentRow, null, is_array($value) ? $value : [$plain => $value], $clues, $payload),` |
| 12 | **`castValue()` reached** | `src/Schema/Mirror/MirrorFactDecomposer.php:526` — `$row[$column->name] = $this->castValue($item[$column->name], $column, $clues, $child->tfName, $column->name);`<br>Declaration: `src/Schema/Mirror/MirrorFactDecomposer.php:619` — `private function castValue(mixed $value, MirrorColumn $column, array &$clues, string $tfName, string $field): int\|string\|null` |

### Chain B — `decompose()` (requires the daemon's mirror seam)

| # | Hop | Evidence |
|---|---|---|
| 1 | `MIRROR_INGESTER_KEY` bound unconditionally by the shipped provider | `src/Laravel/Providers/TeleframeServiceProvider.php:362` — `$this->app->bind(DaemonCommand::MIRROR_INGESTER_KEY, static function ($app): callable {`<br>`src/Laravel/Console/DaemonCommand.php:89` — `public const MIRROR_INGESTER_KEY = 'teleclient.ingest.mirror-ingester';` |
| 2 | Binding body builds `MirrorIngesterFactory::build()` | `src/Laravel/Providers/TeleframeServiceProvider.php:391` — `return MirrorIngesterFactory::build(` |
| 3 | Daemon resolves the seam and passes it to the consumer | `src/Laravel/Console/DaemonCommand.php:301` — `$mirror = app()->bound(self::MIRROR_INGESTER_KEY) ? app(self::MIRROR_INGESTER_KEY) : null;`<br>`src/Laravel/Console/DaemonCommand.php:304-309` — `return new IngestConsumer( … $mirror, );`<br>Same at `src/Laravel/Console/DaemonCommand.php:863` / `:876` for `--ingest-only` |
| 4 | Decomposer constructed | `src/Laravel/MirrorIngesterFactory.php:63` — `$decomposer = new MirrorFactDecomposer($resolver, $catalog);`<br>`src/Laravel/MirrorIngesterFactory.php:67` — `$ingester = new MirrorUpdateIngester(` |
| 5 | **`decompose()` called** | `src/Laravel/MirrorIngesterFactory.php:419` — `$fact_rows = $decomposer->decompose($fact['table'], $accountId, $fact['payload']);`<br>`src/Teleframe/Ingest/MirrorUpdateIngester.php:63` — `$fact = $this->decomposer->decompose($table, $accountId, $payload);` |
| 6 | **`castValue()` reached from `decompose()`** | `src/Schema/Mirror/MirrorFactDecomposer.php:198` — `$row[$column->name] = $this->castValue($value, $column, $clues, $tfName, $column->name);`<br>`src/Schema/Mirror/MirrorFactDecomposer.php:211` — `$row[$column->name] = $this->castValue($value, $column, $clues, $tfName, $column->name);`<br>`src/Schema/Mirror/MirrorFactDecomposer.php:215` — `return $this->decomposeChildren($tfName, $accountId, $row, $payload, $clues);` |

Chain B selects the *mirror* branch at `src/Teleframe/Bus/IngestConsumer.php:465-469` and therefore **does not** reach `UpdateIngestor`. The two chains are mutually exclusive per entry, both live.

## 3. GUARDS / feature flags / defaults

**On Chain A: none found.** No `if`, `match`, config read, or env read between the command and `castValue()`. The only conditionals are functional, not gating:
- `UpdateIngestor.php:437` — `if ($ctor === '') {` (payload validity, raises — does not disable)
- `UpdateIngestor.php:500` — `if (in_array($ctor, self::MESSAGE_CTORS, true)) {` (routing dispatch, not a kill-switch)
- `UpdateIngestor.php:707` — `if ($rows === []) { return; }` (no children to write; `decomposeChildren` already ran)

**The only config that could suppress Chain B** is the daemon account list, whose **default is empty**:

- `src/Laravel/config/teleframe.php:390-398` — `'daemon' => [ 'accounts' => [ /* all entries commented out */ ], ],`
- `src/Laravel/Console/DaemonCommand.php:149-156` — `if ($accounts === []) { … return self::FAILURE; }`

**The one relevant `teleframe.*` policy key is `teleframe.mirror.result_methods`, which has NO default in the shipped config file** (`grep -c "'mirror'" src/Laravel/config/teleframe.php` → `0`). Its fallback is a *permissive* default, not a kill-switch:

- `src/Laravel/MirrorIngesterFactory.php:326-330` — `$configured = config('teleframe.mirror.result_methods'); if (! is_array($configured)) { return MirrorResultPolicy::default(); }`
- `src/Teleframe/Ingest/MirrorResultPolicy.php:107-116` — `public const DEFAULT_METHODS = [ 'users.getFullUser', … ];`

**Supervisor default does include both long-running processes:**
- `src/Laravel/config/teleframe.php:377` — `explode(',', (string) env('TELEFRAME_SUPERVISOR_PROCESSES', 'daemon,ingest'))`

Note `TELEFRAME_LIVE` defaults to `false` (`src/Laravel/config/teleframe.php:87` — `'live_mode' => env('TELEFRAME_LIVE', false),`) but this key is **not read** on either chain.

## 4. CONFIG + concrete user action

**Chain A — no config. Zero setup.**

```bash
php artisan teleframe:ingest # or --once, or via `teleframe:supervise` (default process list includes `ingest`)
```
Requires only a reachable Redis and `illuminate/redis`; see `src/Laravel/Providers/TeleframeServiceProvider.php:261-280`. The bus row must exist on `tg:stream:updates` under group `teleclient`. A row is decomposed and written when an entry carrying a `message`/`messageEmpty`/`messageService` ctor is drained.

**Chain B — `decompose()` path, requires account config:**

```bash
php artisan teleframe:login          # create a session
```
then add an account to `config('teleframe.daemon.accounts')` (default is empty — `src/Laravel/config/teleframe.php:391`) or seed the `tf_accounts` registry (`DaemonCommand.php:322-330`), and run:

```bash
php artisan teleframe:daemon         # or --ingest-only
```

The mirror callable is handed the update at `src/Teleframe/Bus/IngestConsumer.php:469` — `($this->mirrorIngester)($entry['update'], (int) $entry['account_id']);`.

## 5. Not established

- **Hop 2 of Chain A — the exact container-resolution semantics of `make(IngestConsumer::class)`.** I established statically that **no explicit binding for `IngestConsumer::class` exists** in any shipped provider, and that the constructor's `$mirrorIngester` parameter has a `null` default (`IngestConsumer.php:143`). Laravel's autowiring will resolve `RedisConnectionContract` (bound, `:261`) and `Teleclient` (singleton, `:124`) and leave the five optional params at their defaults, so `mirrorIngester` is `null`. I did **not** execute this to confirm — that would need a booted app container. The `else`-branch consequence is proven by `IngestConsumer.php:465-472`, but the resolution itself is static inference.
- **Whether a host rebinding `IngestCommand::CONSUMER_CLASS` changes the outcome** — `IngestCommand.php:14-16` documents the key as a host override point, so a host app *could* redirect it. Nothing shipped does; I found no such rebinding in `src/`.
- **The `MirrorChunkDecomposer` → `$this->facts->decompose()` route** (`src/Schema/Mirror/MirrorChunkDecomposer.php:105,115`) — I confirmed the calls exist but did **not** establish a shipped default-configured caller for it. It is likely backup-related; I did not trace its entry point.
- **`teleframe:backfill`** — reaches `MirrorIngesterFactory::buildResultMirror()` (`src/Laravel/Console/BackfillCommand.php:989`, `:1092`, `:1368`), which is policy-gated per method name but permissive by default. I did not fully trace the command's own entry guards (it needs a real session/account), so I am **not** claiming backfill as a proven default-reachable trigger.
