# Subagent report `ses_f229dc99cffe9k4o7ttTX7JkmR`

- agent: `explore`
- model: `{"id":"oc/space-bunny-free","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f229e9d49ffeDTQMD52KXGxvpT`
- title: Audit destructive config paths (@explore subagent)
- started: 2026-09-26T11:03:16Z
- messages: 46
- tokens in/out/reasoning: 91249/17981/12434

---

Audit complete. Here is the full report.

---

# SECURITY AUDIT — destructive behaviour reachable from config or untrusted input
**Target:** `/home/me/Documents/projects/teleframe` (read-only; **no file was modified**)

## HEADLINE

**No CRITICAL or HIGH finding.** Nothing destructive is reachable from an HTTP request parameter or a Telegram-supplied payload. There is **zero** `DROP`/`TRUNCATE`/raw `DELETE FROM`/`DB::statement`/`DB::unprepared`/`exec`/`shell_exec`/`system`/`passthru`/`popen`/`posix_kill`/`pcntl_fork`/`eval`/`create_function`/`yaml_parse` anywhere in `src/`. The only confirmed issues are **MEDIUM: config/CLI-gated**, and **LOW: by-design**.

---

## 1. COMPLETE HIT INVENTORY

### 1.1 SQL DESTRUCTIVE

| # | file:line | quoted code | origin trace | severity |
|---|---|---|---|---|
| S1 | — | `DROP TABLE`, `DROP `, `TRUNCATE`, `DELETE FROM`, `->truncate(`, `DB::statement(`, `DB::unprepared(`, `selectRaw`, `orderByRaw`, `havingRaw`, `dropIfExists`, `Schema::drop`, `dropColumn` | **ZERO HITS anywhere in `src/`.** | NONE |
| S2 | `src/Teleframe/Notify/MessageSegmenter.php:38` | `private const TRUNCATED_MARKER = '… [truncated]';` | Hardcoded string constant; a UI ellipsis, not SQL. Only `TRUNCATE` token match in `src/`. | NONE |
| S3 | `src/Laravel/Migrations/*.php` (142 hits) | `$table->text('phone_number')->default(DB::raw("('')"));` | `DB::raw` occurs **only** in generated migrations; every argument is the hardcoded literal `('')`. `rg 'DB::raw' src/ -g '!src/Laravel/Migrations/**'` returns **empty**. | LOW / by-design |
| S4 | `src/Teleframe/Ingest/Queries/UserQuery.php:30` | `$builder = $this->whereRaw('LOWER(username) = LOWER(?)', [$username]);` | **The only `whereRaw` in `src/`.** `$username` is a bound `?` parameter, not interpolated. | LOW — solid |
| S5 | `src/Teleframe/Ingest/SafeDelete.php:38-41` | `$deleted = DB::table('tf_messages')->where('account_id', $accountId)->whereIn('id', $messageIds)->delete();` | Table hardcoded; fully `WHERE`-scoped; `$messageIds` typed `list<int>`. Driven by the account's own authenticated `updateDeleteMessages`. | LOW — solid |
| S6 | `src/Teleframe/Ingest/TtlJanitor.php:24-29` | `private const TTL_TABLES = [ /* deliberately empty */ ];` | `TTL_TABLES` is **empty** — sweep is a no-op. `sweep()`'s `DB::table($table)` never executes. | LOW / dead code |
| S7 | `src/Teleframe/Ingest/UpdateIngestor.php:436-440` | `DB::table($table)->where('account_id',…)->where('seq',…)->where('position',…)->delete();` | `$table` from hardcoded `self::UPDATE_CHILD_TABLES`; triple-`WHERE`-scoped. | LOW — solid |
| S8 | `src/Teleframe/Store/Index/EloquentStoreIndex.php:55, 110, 148`; `EloquentBackupRunIndex.php:73`; `Backfill/EloquentCursorStore.php:109` | `DB::table('tf_store_buckets')->where('account_id',…)->where('bucket',…)->delete();` | All 5: hardcoded table name + `WHERE` clauses. **No unbounded DELETE anywhere.** | LOW — solid |
| S9 | `src/Laravel/Http/Controllers/Dashboard/Concerns/ConcernsScopesVault.php:32, 42` | `->when($user === null, fn (Builder $q): Builder => $q->whereKey(0));` | Fail-closed tenant scoping (see **C1**). | LOW — solid |

> **No `TRUNCATE`/`DROP`/bulk-`DELETE` is config-driven or CLI-flag-driven anywhere.** Migrations under `src/Laravel/Migrations/` that would legitimately drop tables contain **no drop statements at all**.

### 1.2 SHELL / PROCESS SPAWN

| # | file:line | quoted code | origin trace | severity |
|---|---|---|---|---|
| P1 | `src/Teleframe/Supervisor/SystemProcessSpawner.php:51` | `$resource = @proc_open($spec->command, $descriptors, $pipes, null, $env);` | `$spec->command` is `list<string>` (argv array ⇒ **no shell**). Origin traced in **C4**. | MEDIUM (config-gated) |
| P2 | `src/Teleframe/Store/Backup/PostgresDumper.php:159` | `$proc = proc_open($argv, $descriptors, $pipes, $cwd, $env);` | `$argv = array_merge([self::BINARY], $target->argc())`; `BINARY` hardcoded const; no shell. | LOW (config→argv injection, see C6) |
| P3 | `src/Teleframe/Store/Backup/MysqlDumper.php:154` | `$proc = proc_open($argv, $descriptors, $pipes, $cwd, $env);` | Same shape. | LOW |
| P4 | `src/Teleframe/Store/Backup/MysqlDumper.php:240` | `$proc = proc_open([$binary, '--version'], $descriptors, $pipes, $this->cwd());` | `$binary` from `resolveBinary()` — PATH-walk with `is_executable()` gate, `BINARY` const. | LOW |
| P5 | `src/Teleframe/Store/Backup/DatabaseRestorer.php:169` | `$proc = proc_open($argv, $descriptors, $pipes, $cwd, $env);` | Same shape; password via `getenv()`, never argv. | LOW |
| P6 | `src/Laravel/Console/SchemaAuditCommand.php:212` | `$proc = proc_open($command, [0=>['pipe','r'],…], $pipes, $cwd);` | `$command` = `[PHP_BINARY, "{$root}/bin/{$generator}", $outDir]`; `root()` = `dirname(__DIR__, 3)`. Dev-only, hardcoded bin names. | LOW |
| P7 | `src/Laravel/Console/SchemaUpdateCommand.php:52` | `$result = SchemaAuditCommand::runProcess(['curl', '-fsSL', '--max-time', '120', $fetch['url'], '-o', $tmpDest], $root);` | `$fetch['url']` from hardcoded `private const FETCHES` (line 33-39); `$tmpDest = $sourcesDir.'/'.basename($fetch['dest'])`. No shell (array argv). | LOW |
| P8 | `src/Laravel/Console/SchemaUpdateCommand.php:119` | `$result = SchemaAuditCommand::runProcess([PHP_BINARY, $step['bin']], $root);` | `$step['bin']` from `SchemaAuditCommand::pipelineSteps()` — 6 hardcoded `bin/*.php` paths. | LOW |
| P9 | `src/Teleframe/Supervisor/SystemProcessSpawner.php:105, 115` | `@proc_terminate($entry['resource']);` / `@proc_terminate($entry['resource'], 9); // SIGKILL: last resort, then reap.` | **Resource-scoped**, not PID-scoped. See **C4**. | LOW — solid |
| P10 | `src/Teleframe/Store/Backup/MysqlDumper.php:220`, `PostgresDumper.php:225`, `DatabaseRestorer.php:378` | `proc_terminate($proc);` | Local `$proc` from the immediately preceding `proc_open`. | LOW — solid |
| P11 | `src/Teleframe/Supervisor/ProcessSpawnerContract.php:13` | `* the Supervisor itself never calls proc_open / pcntl_fork / posix_kill: it` | **Comment only.** `rg 'posix_kill\|pcntl_fork\|pcntl_exec\|pcntl_wait' src/` matches **this comment and nothing else** — those four functions are absent from the codebase. | NONE |
| P12 | `Daemon.php:326-327`, `IngestCommand.php:84-85`, `RelayCommand.php:247-248`, `PollCommand.php:38`, `DaemonCommand.php:200-201, 759-762`, `SuperviseCommand.php:274-275` | `pcntl_signal(SIGTERM, $halt);` / `pcntl_signal(SIGINT, fn () => $daemon->stop());` | Self-signal only (the process signals *itself* to stop gracefully). All guarded by `function_exists('pcntl_signal')`. | LOW — solid |

### 1.3 FILESYSTEM

| # | file:line | quoted code | origin trace | severity |
|---|---|---|---|---|
| F1 | `src/Teleframe/Store/StoreService.php:173` | `@unlink($job->sourcePath);` | `$job = UploadJob::fromArray($payload)` — `$payload` is a **queue message**. `UploadJob.php:61` accepts `is_string($sourcePath)` with **no path constraint**. See **C2**. | **MEDIUM** |
| F2 | `src/Leleframe/../Teleframe/Store/StoreService.php:173` | *(same line, second occurrence)* | — | — |
| F3 | `src/Teleframe/Notify/NotifyService.php:206-208` | `$path = (string) ($attachment['path'] ?? '');`<br>`if ($path !== '' && is_file($path)) { unlink($path); }` | `$attachment = $job->attachment` from `handle(NotificationJob $job)` — a **queue message**. Same shape as F1. See **C2**. | **MEDIUM** |
| F4 | `src/Schema/Generator/SchemaRegenerator.php:230` | `unlink($file);` | Inside `shipMigrations()`; only reached when `pruneStaleGenerated` (i.e. `--ship --prune`) AND the file contains `self::GENERATED_BANNER`. `$dir = $outputDir.'/src/Laravel/Migrations'`. See **C5**. | LOW (CLI-gated) |
| F5 | `src/Schema/Generator/SchemaRegenerator.php:393` | `unlink($manifest);` | `$manifest = $outputDir.'/src/Schema/Generated/schema-manifest.json'` — fixed suffix on `--out=`. | LOW |
| F6 | `src/Schema/Generator/SchemaRegenerator.php:418, 420, 423` | `unlink($item->getPathname());` / `rmdir($item->getPathname());` / `rmdir($dir);` | `removeTree()` over a **hardcoded 7-name list** (line 388). `CHILD_FIRST` + `SKIP_DOTS` + `$item->isLink() || ! $item->isDir()` → symlinks unlinked, never traversed. | LOW — solid |
| F7 | `src/Laravel/Console/SchemaAuditCommand.php:239, 242` | `unlink($path);` / `rmdir($dir);` | `$dir = sys_get_temp_dir().'/teleframe-schema-audit-'.bin2hex(random_bytes(6))`; only 2 hardcoded filenames deleted. | LOW — solid |
| F8 | `src/Laravel/Console/SchemaUpdateCommand.php:55` | `unlink($tmpDest);` | `$tmpDest = $dest.'.fetching'` where `$dest = $sourcesDir.'/'.basename($fetch['dest'])` (hardcoded const). | LOW |
| F9 | `src/Laravel/Console/SchemaUpdateCommand.php:152, 155` | `unlink($file);` / `rmdir($dir);` | `cleanupScratch()`: `glob($dir.'/*')` non-recursive + `is_file` gate; `$dir` = `sys_get_temp_dir().'/teleframe-schema-update-'.bin2hex(random_bytes(6))`. | LOW — solid |
| F10 | `src/Teleframe/Store/Backup/DumpWorkspace.php:124` | `@unlink($entry['path']);` | `$entry['path']` always from `tempnam($dir, 'tfbk-')` (line 78) or `track()` (test seam). **`$dir` is config-driven** (`teleframe.store.backup.spool_dir` → `env('TELEFRAME_STORE_BACKUP_SPOOL_DIR')`) and unvalidated — but only `tfbk-*` tempnam files are ever touched. | LOW-MEDIUM (config points anywhere) |
| F11 | `src/Teleframe/Store/StoreService.php:654, 673, 691` | `@unlink($job->sourcePath);` / `@unlink($path);` | `discardJobSource()` returns early for caller-supplied paths (line 650-652); `materializeSource()` paths are `tempnam(sys_get_temp_dir(),'tfstore-')` (line 666). | LOW — solid |
| F12 | `src/Teleframe/Store/StoreService.php:491` | `$deleted = (bool) $unlink($disk, $path);` | A **callable seam**, not a raw unlink. Default policy `ReferencePolicy::retainLocal()` never touches disk (line 421-435); `$dryRun` supported; refuses without proven-durable index row. | LOW — very solid |
| F13 | `src/Teleframe/Backup/Restorer.php:71, 74` | `if (file_put_contents($destination, $content) === false) {…}` / `@chmod($destination, 0600);` | Hostile-manifest write path — guarded by `assertSafeRelativePath()` (rejects absolute/NUL/any `..` segment) **and** `assertWriteTargetSafe()` (walks every component, `is_link` reject). See **C7**. | LOW — very solid |
| F14 | `src/Teleframe/Notify/HtmlAttachment.php:56` | `if (@file_put_contents($path, $this->document($title, $context, $body), LOCK_EX) === false) {` | `$name` from `slug($title)` which **replaces `/` and `\`** (line 203) ⇒ no traversal. `$dir` = `config('teleframe.notify.attachment_dir')` → `env('TELEFRAME_NOTIFY_ATTACHMENT_DIR')`, unvalidated. | LOW-MEDIUM (config dir) |
| F15 | `src/Core/Support/EnvFile.php:41` | `file_put_contents($path, implode("\n", $lines) . "\n");` | `$path` is always `base_path('.env')` at the two call sites. See **C8**. | MEDIUM (unescaped value) |
| F16 | `src/Laravel/Console/TstoreCommand.php:179` | `file_put_contents($out, $bytes);` | `$out = (string) ($this->option('out') ?? '')` — a **CLI flag with ZERO path validation**. See **C3**. | **MEDIUM** |
| F17 | `src/Teleframe/Passport/PassportKeyLoader.php:90` | `$pem = @file_get_contents($this->path);` | `$this->path` = `config('teleframe.passport.private_key_path')` = `env('TELEFRAME_PASSPORT_PRIVATE_KEY')`. Read-only, and `loadFromDisk()` **enforces owner-only perms** first (line 82-88). | LOW (config read) |
| F18 | `src/Laravel/Console/SchemaAuditCommand.php:51, 153`; `SchemaUpdateCommand.php:98, 132` | `file_put_contents("{$schemaDir}/audit-report.md", $report."\n");` | `$schemaDir = self::root().'/src/Schema/schema'` — package-internal. | LOW |
| F19 | `src/Schema/Generator/SchemaRegenerator.php:144, 224, 252, 432`; `MirrorIngesterFactory.php:154`; `SchemaRegenerator.php:58, 79, 83, 220, 336`; `SchemaUpdateCommand.php:150` | `file_put_contents($file, $migFiles[$name]);` / `glob($dir.'/*.tl')` | All under package-owned `src/Schema/**`; `glob` targets are hardcoded relative paths. | LOW |
| F20 | `src/Teleframe/Store/TelegramStoreChannel.php:269`, `StoreService.php:625, 685, 827, 843`, `DumpWorkspace.php:83`, `MysqlDumper.php:176`, `PostgresDumper.php:181`, `DatabaseRestorer.php:194`, `*Transport/*.php` (`fwrite($socket,…)`) | `fwrite($handle, $bytes);` / `@fwrite($socket, substr($bytes, $written));` | `php://temp` streams, dump spools, or relay sockets. No path surface. | LOW |

### 1.4 DYNAMIC CODE

| # | file:line | quoted code | origin trace | severity |
|---|---|---|---|---|
| D1 | `src/Teleframe/Backup/BackupRunner.php:252` | `$connection->eval(self::RELEASE_SCRIPT, 1, self::LOCK_KEY_PREFIX.$setId, $token);` | **Redis Lua, not PHP `eval`.** `RELEASE_SCRIPT` (line 46-51) is a non-interpolating `<<<'LUA'` heredoc; `$setId`/`$token` are passed as KEYS/ARGV **bindings**. | LOW — solid |
| D2 | `src/Laravel/Services/RelayTicketBroker.php:157, 159` | `$raw = $connection->eval(self::REDEEM_SCRIPT, 1, $key);` | Same: `REDEEM_SCRIPT` is a `<<<'LUA'` heredoc const (line 40-46), `$key` bound. | LOW — solid |
| D3 | `src/Teleframe/Message/MessageCompiler.php:179` | `return include $path;` | `$path = $this->templatesDir.'/'.$name.'.php'` (line 83). `$templatesDir` is a **constructor param**, default `dirname(__DIR__,3).'/resources/views/telegram'` (line 51) — **not config**. `$name` guarded by `assertTemplateName()` (line 195): rejects `/`, `\`, `..`-prefix, empty. | LOW — solid, no traversal |
| D4 | `src/Laravel/Providers/TeleframeServiceProvider.php:119-122` | `$class = (string) $config->get('teleframe.logging.logger', '');`<br>`if ($class !== '' && class_exists($class)) {`<br>`    $logger = new $class;` | **Config-driven dynamic instantiation.** `new` runs *before* the `instanceof LoggerInterface` check (line 124). See **C9**. | **MEDIUM** |
| D5 | `src/Laravel/StoreBackupServiceProvider.php:344-349` | `$registryClass = 'MeRezaRezaei\\Teleframe\\Store\\Backup\\PeerTargetRegistry';`<br>`… return new $registryClass($rows);` | `$registryClass` is a **hardcoded string literal** ("on purpose", per the comment at 340-341). Only `$rows` is config data. | LOW — solid |
| D6 | `src/Laravel/MirrorIngesterFactory.php:153-160` | `$dir = dirname(__DIR__, 1).'/Teleframe/Mirror/Models';`<br>`foreach (glob($dir.'/*.php') ?: [] as $file) {`<br>`    $class = 'MeRezaRezaei\Teleframe\Mirror\Models\\'.basename($file, '.php');`<br>`    … $model = new $class;` | `$dir` package-owned, class name **namespace-locked** to the package's own model dir. | LOW — solid |
| D7 | `src/Teleframe/Stage/StageFormRequest.php:41` | `$instance = new $class();` | Guarded at line 32: `if (! is_subclass_of($class, self::class)) { throw … }` — only `StageFormRequest` subclasses. `$class` comes from host application code (`StageSet::submit(Foo::class)`), not config/HTTP. | LOW — solid |
| D8 | `src/Core/Support/TerminalQr.php:35` | `$qr->addSegment(new $dataInterface($text));` | phpseclib QR segment types. | NONE |
| D9 | `assert(` with string, `create_function`, `${` variable-variable, `preg_replace` with `/e` | — | **ZERO HITS** in any `.php` under `src/`. The 3 `${` matches are in `src/Schema/schema/sources/extracted.json` (Telegram API doc text) and one PHP comment (`TeleframeSchemeLoader.php:276`). | NONE |

### 1.5 DESERIALIZATION

| # | file:line | quoted code | origin trace | severity |
|---|---|---|---|---|
| X1 | `src/Teleframe/Message/FilesystemCache.php:189` | `$decoded = unserialize((string) $this->filesystem->get($path), ['allowed_classes' => false]);` | `allowed_classes => false` ⇒ **no object injection**. `assertKey()` (line 215) rejects `{}()/\@:` ⇒ no traversal in the filename. `set()` refuses objects/resources outright (line 67-73). | LOW — very solid |
| X2 | `src/Teleframe/Message/FilesystemCache.php:19` | `* Values are serialized arrays (`unserialize(..., allowed_classes: false)` —` | Docblock restating X1. | NONE |
| X3 | `yaml_parse`, `__wakeup`, `ObjectManager`, `igbinary` | — | **ZERO HITS.** | NONE |
| X4 | `json_decode` feeding something executable | — | All 30+ `json_decode` sites decode **data artifacts** (schema JSON, `composer.json`, audit reports) or queue payloads into arrays — none feed `eval`/`include`/`call_user_func`. | NONE |

### 1.6 CONSOLE DESTRUCTIVE FLAGS

| # | file:line | quoted code | confirmation gate? | severity |
|---|---|---|---|---|
| C1 | `src/Laravel/Console/RegenerateCommand.php:16, 20, 30` | `{--force : Bypass the ±30% constructor-count sanity gate}`<br>`{--prune : …}`<br>`$out = (string) ($this->option('out') ?: $packageRoot);` | **No prompt.** `wipe()` runs unconditionally on every `regenerate()`. See **C5**. | LOW (dev CLI) |
| C2 | `src/Laravel/Console/TstoreCommand.php:70, 329-338, 355-379` | `{--prune= : … (0 = delete all)}`<br>`$prune = (string) $this->option('prune');` … `$pruned = $this->pruneRuns($report->bucket, (int) $prune);` | **No interactive confirmation.** Guarded by `ctype_digit` (line 331) and `mayPruneTarget($bucket)` post-rights check (line 365-369). Delete set = the package's own run-ledger rows. | LOW — by design |
| C3 | `src/Laravel/Console/TstoreCommand.php:177-179` | `$out = (string) ($this->option('out') ?? '');`<br>`if ($out !== '') { file_put_contents($out, $bytes);` | **No path validation, no confirmation.** See **C3** in findings. | **MEDIUM** |
| C4 | `src/Laravel/Console/LoginCommand.php:302-303` | `if ($this->confirm("Would you like to save this session to your .env file as {$envKey}?", true)) {`<br>`    EnvFile::upsert(base_path('.env'), $envKey, $sessionString);` | **`confirm()` present but defaults to `true`** — pressing Enter writes the credential. | LOW |
| C5 | `src/Laravel/Console/VaultUseDefaultCommand.php:35, 52` | `EnvFile::upsert(base_path('.env'), 'TELEFRAME_DEFAULT_ACCOUNT_ID', $envValue);` | **No confirmation gate.** See **C8**. | LOW-MEDIUM |
| C6 | — | `--force`, `--purge`, `--fresh`, `--hard`, `--drop` | **No `--fresh`/`--drop`/`--hard` flags exist.** Only `--force` (bypasses a ctor-drift *sanity* gate, not a destructive gate) and `--prune`. | — |

---

## 2. CONFIRMED FINDINGS (ranked by real exploitability)

### 🔴 MEDIUM-1 — Unvalidated `--out` = arbitrary file write (`TstoreCommand`)

**`src/Laravel/Console/TstoreCommand.php:179`**
```php
$out = (string) ($this->option('out') ?? '');
if ($out !== '') {
    file_put_contents($out, $bytes);
```
1. **Origin:** `$out` is a raw **CLI argument** (`--out=`), with *no* validation, normalisation, or namespace check. `$bytes` is a **decrypted store object** whose content may be Telegram-supplied in a relay/multi-tenant deployment.
2. **Namespace constraint:** **None.** Nothing constrains `$out` to a package or storage dir. It can be `/etc/cron.d/x`, `vendor/autoload.php`, `.env`, an SSH `authorized_keys`, etc.
3. **Traversal:** Not traversal per se — it's a fully attacker/operator-specified absolute path.
4. **Supervisor:** N/A.
5. **Table/DELETE:** N/A.
6. **Confirmation gate:** **None.** `teleframe:tstore get <bucket> <name> --out=PATH` writes immediately.

**Verdict:** MEDIUM. Not HTTP-reachable, and the operator must supply the flag — but in a third-party install any wrapper/automation that interpolates a value into `--out` becomes a write-what-where primitive with attacker-influenced content (→ RCE via `vendor/*.php`, or persistence via cron/authorized_keys). **Recommend:** require the path to sit under a configured base dir, or at minimum refuse paths outside `base_path()`/`storage_path()` and refuse existing `.php` files.

---

### 🟠 MEDIUM-2 — Queue-payload-derived `unlink` (two sites, same shape)

**`src/Teleframe/Store/StoreService.php:173`**
```php
$job = UploadJob::fromArray($payload);
if (! is_file($job->sourcePath)) {
    throw new RuntimeException('upload job source is not a readable file: '.$job->sourcePath);
}
$handle = fopen($job->sourcePath, 'rb');
…
    @unlink($job->sourcePath);
```
**`src/Teleframe/Notify/NotifyService.php:205-209`**
```php
$attachment = $job->attachment;
…
if ($attachment !== null) {
    $path = (string) ($attachment['path'] ?? '');
    if ($path !== '' && is_file($path)) {
        unlink($path);
    }
}
```
1. **Origin:** Both `$payload`/`$job` come from a **queue message**, not from config. `UploadJob::fromArray()` validates only *types*:
   ```php
   // src/Teleframe/Store/Queue/UploadJob.php:61
   || ! is_string($sourcePath)
   ```
   — **no path-namespace check whatsoever.** The notify job's `attachment.path` is equally unvalidated (`NotificationJob.php:35` docblock: `array{name?, path?, …}`).
2. **Namespace constraint:** **None.** A crafted payload naming `/app/storage/…`, `/home/user/.ssh/authorized_keys`, or another tenant's file is accepted.
3. **Traversal:** The path is fully specified, not concatenated — no traversal needed.
4. **Supervisor:** N/A.
5. **Reachability:** The producer is package code (`StoreService::put` → `tempnam()`, `NotifyService::report` → `HtmlAttachment::render`), so under the default `sync` driver this is unreachable. Under `amqp` (`AmqpUploadQueue`, default creds **`guest`/`guest`** at `AmqpUploadQueue.php:162-168`, no TLS) or a Redis notify queue, **anyone with broker write access** gets **arbitrary local file read** (`StoreService` uploads the bytes to a Telegram channel) **+ arbitrary local file delete** on the worker host.
6. **Confirmation gate:** N/A (background worker).

**Verdict:** MEDIUM — a genuine queue-trust-boundary weakness (arbitrary file read+delete), but gated behind compromise of a separate broker/queue, not HTTP or Telegram input. **Recommend:** constrain `source_path` / `attachment.path` to a registered temp-prefix (`sys_get_temp_dir()`, `tfbk-`, `tfstore-`, `report-`) and/or HMAC-sign the job payload.

---

### 🟠 MEDIUM-3 — Config-driven dynamic class instantiation

**`src/Laravel/Providers/TeleframeServiceProvider.php:116-129`**
```php
$this->app->singleton(LoggerInterface::class, static function ($app): LoggerInterface {
    $config = $app->make('config');
    $class = (string) $config->get('teleframe.logging.logger', '');

    if ($class !== '' && class_exists($class)) {
        $logger = new $class;

        if ($logger instanceof LoggerInterface) {
            return $logger;
        }
    }

    return new NullLogger;
});
```
1. **Origin:** `config('teleframe.logging.logger')` = `env('TELEFRAME_LOGGER', '')` (`src/Laravel/config/teleframe.php:150`) — **env/config driven**, no allow-list. `class_exists()` autoloads, then `new $class` runs **the constructor of any autoloadable class**, and only *afterwards* is the `instanceof LoggerInterface` check applied.
2. **Namespace constraint:** None — any Composer-autoloadable class name.
3. **Not HTTP/Telegram reachable:** requires `.env`/config write.

**Verdict:** MEDIUM per the stated rubric (config-file-reachable). Practical impact is bounded because a config/env writer normally already has code execution, but it *is* an unvalidated instantiation primitive, and the `instanceof` check is in the wrong order to be a guard. **Recommend:** `is_subclass_of($class, LoggerInterface::class)` **before** `new`.

---

### 🟠 MEDIUM-4 — Config value can point the file server anywhere on the host

**`src/Laravel/Http/Controllers/TelegramWebController.php:188-202`**
```php
private function resolveDistPath(): ?string
{
    $override = config('teleframe.telegram_web.dist_path');

    if ($override !== null && $override !== '' && is_dir($override)) {
        return realpath($override);
    }
```
served at line 84-98:
```php
$resolved = realpath($distPath.DIRECTORY_SEPARATOR.$requested);

if ($resolved !== false && str_starts_with($resolved, $distPath) && is_file($resolved)) {
    …
    return $this->serveFile($resolved);
}
```
1. **Origin:** `dist_path` = `env('TELEGRAM_WEB_DIST')`. **It is the only `config()` value in the entire `src/` tree that becomes a filesystem path.**
2. **Namespace constraint:** **None.** `dist_path=/` makes any readable file with a known extension (`/etc/passwd`, the host app's `.env`, another tenant's storage) servable. There is no "must be under the package's `tgweb/dist`" constraint when the override is set.
3. **Traversal:** Blocked in the *request* dimension — line 80 `if (str_contains($requested, '..')) return 404;` and `ltrim('/')` mean a request can never climb out. The prefix check `str_starts_with($resolved, $distPath)` is a *string prefix*, not a path-component boundary (a `dist-evil` sibling would pass), but that is **not reachable** given the `..` ban.
4. **Mitigation that lowers this:** the route is auth-gated by default — `src/Laravel/Providers/TeleframeServiceProvider.php:657-659`:
   ```php
   return $router->get($uri.'/{path?}', TelegramWebController::class)
       ->middleware(['tg.auth', 'tg.readonly'])
   ```
   and `enabled` defaults to `false` (`env('TELEGRAM_WEB_ENABLED', false)`).

**Verdict:** MEDIUM (config-gated, auth-gated, opt-in, disabled by default; **read**-only, no destructive primitive).

---

### 🟡 MEDIUM-5 — Unescaped value into `.env` (`EnvFile::upsert`)

**`src/Core/Support/EnvFile.php:34, 39, 41`**
```php
$lines[$i] = $key . '="' . $value . '"';
…
$lines[] = $key . '="' . $value . '"';
file_put_contents($path, implode("\n", $lines) . "\n");
```
1. **Origin:** Two callers. `LoginCommand.php:303` passes a package-generated session string (gated by `confirm()`). **`VaultUseDefaultCommand.php:52` has NO gate** and passes `$envValue`, which falls back to the raw CLI argument:
   ```php
   $envValue = $userId !== null ? (string) $userId : $idOrLabel;
   EnvFile::upsert(base_path('.env'), 'TELEFRAME_DEFAULT_ACCOUNT_ID', $envValue);
   ```
2. **Namespace constraint:** `$path` is always `base_path('.env')` — the host app's own `.env`. Not the package's namespace, but that is the intended target.
3. **Injection:** `$value` is **not escaped** for `"` or `\n`. A value containing `"\nAPP_KEY=…` appends a new env directive.
4. **Mitigating:** `VaultUseDefaultCommand:27` gates the numeric path with `ctype_digit`, and at line 52 the else-branch only runs when `$userId` is null; the value must also have matched an existing `label` in the vault (`TelegramAccount`), which is operator-set at login time — **not Telegram-supplied**.

**Verdict:** MEDIUM-LOW. Self-inflicted by the operator at worst; a foot-gun rather than a remote vector. **Recommend:** escape `"`, `\` and reject newlines in `upsert()`.

---

### 🟡 LOW-1 — `--out=` is unvalidated on the regenerator (bounded blast radius)

**`src/Schema/Generator/SchemaRegenerator.php:388-389, 393, 407-423`**
```php
foreach (['migrations', 'Models', 'Data', 'Factories', 'Validators', 'Requests', 'Events'] as $dir) {
    self::removeTree($outputDir.'/src/Schema/Generated/'.$dir);
}
$manifest = $outputDir.'/src/Schema/Generated/schema-manifest.json';
if (is_file($manifest)) {
    unlink($manifest);
}
```
`$outputDir` = `--out=` (`RegenerateCommand.php:30`). Answering **Q2/Q5**: the destructive target is *always* `<out>/src/Schema/Generated/{7 hardcoded names}` + `schema-manifest.json` — so even `--out=/` can only remove `/src/Schema/Generated/migrations` etc. if those exist. `shipMigrations()` (line 220-230) additionally only deletes files carrying `self::GENERATED_BANNER`, and only under `--ship --prune`; unrecognised files are warned and left (line 238-243). `removeTree()` is symlink-safe (line 417: `$item->isLink() || ! $item->isDir()`). **Dev-only, console-gated, `runningInConsole()` only. LOW.**

---

### 🟢 GENUINELY SOLID — do not re-audit

These were checked hard and are correct; noted so they are not re-examined:

1. **The Supervisor kills only its own children, and cannot be pointed at an arbitrary PID.** `SystemProcessSpawner::kill()` acts on the `proc_open` **resource**, never a PID:
   ```php
   // SystemProcessSpawner.php:97-105
   $entry = $this->processes[$handle->id] ?? null;
   if ($entry === null || $entry['running'] === false) { return; }
   $this->status($entry['resource']);
   @proc_terminate($entry['resource']);
   ```
   Child tracking is `$this->processes[$handle->id]`, populated **only** inside `spawn()` (line 66-72) — an id allocated from a private counter (`private int $nextId = 1`, line 28). `posix_kill` does not exist in the codebase. `__destruct()` (line 191-211) reaps, guarded by `$entry['running'] !== true`. **No PID-ownership check is even needed**, because `proc_terminate` is structurally bound to the resource. ✅
2. **Supervisor commands are config-gated but not injectable.** `proc_open` receives a `list<string>` ⇒ no shell. The shipped argv is `ProcessCatalog::SHIPPED`, a hardcoded const (`ProcessCatalog.php:32-37`: `['daemon'=>['teleframe:daemon'], 'ingest'=>['teleframe:ingest'], 'tstore-work'=>['teleframe:tstore','work'], 'relay'=>['teleframe:relay']]`). `SuperviseCommand::catalog()` (line 222-227) passes **no `overrides`** — the shipped CLI cannot even express a custom command. `--process=` / `config('teleframe.supervisor.processes')` select only *names*, and an unknown name throws `UnknownProcessException` (loud, not skipped) at `ProcessCatalog::commandFor()`. `$phpBinary = PHP_BINARY` (hardcoded); `artisanPath()` is `is_file()`-checked. The only host extension point is the explicit `teleclient.supervisor.specs` container binding. Config *can* inject env vars into children via `teleframe.supervisor.env` — operator-gated. ✅
3. **`Restorer` is the strongest defensive code in the repo.** Hostile-manifest path is defended twice: `assertSafeRelativePath()` (absolute / NUL / any `..` segment) and `assertWriteTargetSafe()` (walks every component, rejects `is_link` at any depth → no symlink write-through; rejects an existing directory at the destination). Directories created `0700`, files `chmod 0600`. A `path` of `.` is caught by the `is_dir` check. ✅
4. **Dashboard destructive endpoints fail closed even with broken middleware.** `DELETE teleframe/accounts/{id}` (`AccountsController.php:45`) and `DELETE teleframe/apps/{id}` (`AppsController.php:77`) are scoped by `ConcernsScopesVault`:
   ```php
   ->when($user !== null, fn (Builder $q): Builder => $q->where('owner_type', $user::class)->where('owner_id', (int) $user->getKey()))
   ->when($user === null,  fn (Builder $q): Builder => $q->whereKey(0));
   ```
   `$user === null` ⇒ `whereKey(0)` ⇒ **zero rows** ⇒ 404. So even if a host sets `teleframe.dashboard.middleware` to `[]`, unauthenticated deletion is impossible. `->whereNumber('id')` forces an int. Note `tg.readonly` does **not** block these DELETEs (it only opens a `ReadOnlyScope` frame for the *vault terminal* RPC dispatch) — but the tenant scope is the actual guard, and it is sound. ✅
5. **Every `->delete()` in `src/` is `WHERE`-scoped with a hardcoded table** (10 sites, listed S5/S7/S8). No unbounded delete exists.
6. **All `proc_open` call sites use argv arrays** ⇒ no shell metacharacter interpretation anywhere in `src/`. DB passwords are passed via `getenv()` (`PGPASSWORD`/`MYSQL_PWD`), never argv (documented at `store-backup.php:18-21`).
7. **Both Redis Lua scripts are non-interpolating heredoc constants** with dynamic values bound as KEYS/ARGV — no Lua injection.
8. **`FilesystemCache` is safe**: `allowed_classes => false`, `set()` rejects objects, key charset guard blocks `/`.
9. **`TtlJanitor` is a no-op** — `TTL_TABLES` is deliberately empty.
10. **No migrations drop tables**; all 142 `DB::raw` calls are `default(DB::raw("('')"))` in generated files.

---

## 3. UNPROVEN SUSPICIONS (could not be proven either way)

1. **`DatabaseTarget` argument injection into `pg_dump`/`mysqldump`.** `DatabaseTarget::argc()` (lines 69, 111, 141) places **unprefixed, unvalidated** config values into argv positions: `$args[] = $this->database;` and `$args[] = (string) $table;` (mysql). A value beginning with `--` becomes a *flag* (e.g. `mysqldump --result-file=…`). I could not determine whether the provider validates these before constructing the `DatabaseTarget` — I traced the config keys (`TELEFRAME_STORE_BACKUP_DB_*`, `tables`) but did not read the full `StoreBackupServiceProvider` target-construction block. No shell is involved, so this is argument injection, not command injection. **Config-gated ⇒ MEDIUM-LOW if unvalidated.** Verify by reading the `DatabaseTarget::class` binding in `StoreBackupServiceProvider.php`.
2. **Multi-tenant blast radius of the `Spool_dir` / `attachment_dir` config values.** `DumpWorkspace::$dir` and `HtmlAttachment::render($dir)` accept any directory with no namespace check, so `TELEFRAME_STORE_BACKUP_SPOOL_DIR=/etc` or `TELEFRAME_NOTIFY_ATTACHMENT_DIR=/var/spool/cron` is accepted. I confirmed the *filenames* are always package-generated (`tempnam` prefix / `report-<ts>-<slug>.html`), so no arbitrary-file delete — but the **directory** is genuinely unconstrained, which is exactly the Q2 property. Whether any deployment would ever point these outside a temp/storage dir is a deployment question I cannot answer from the code.
3. **`AmqpUploadQueue` / notify queue broker trust.** I confirmed there is **no** HMAC, signature, or shared-secret check on queue payloads (`AmqpUploadQueue::consume()` line 69-71 just `json_decode`s and calls the handler; default creds are `guest`/`guest` over plaintext). Whether MEDIUM-2 is reachable depends entirely on the deployment's broker exposure and ACLs, which I cannot see. If a host runs RabbitMQ with the default `guest/guest` reachable off-host, MEDIUM-2 becomes **HIGH**.
4. **`AuthKeyFactory.php:410` — `file_get_contents(self::RESOURCE_PATH)`.** `self::RESOURCE_PATH` looked like a constant, but I did not read the class body to confirm it is a package-internal resource path rather than something env-derived. Almost certainly a hardcoded `__DIR__`-relative path; flagged only because I did not verify it directly.
5. **`MirrorIngesterFactory:159` (`new $class` from a `glob`)** and **`MessageCompiler:179` (`include $path`)** are both safe *as shipped* (namespace-locked / constructor-seam). I did not audit whether any host-facing documentation encourages pointing `templatesDir` at a shared or upload directory, which would convert the `include` into an RCE if an attacker can drop a `.php` file there. Nothing in `src/` does this.

---

## 4. BOTTOM LINE

- **CRITICAL: 0 · HIGH: 0 · MEDIUM: 5** (all config/CLI-gated; none HTTP- or Telegram-reachable) **· LOW: ~20** (all by-design) **· Unproven: 5**
- The two surfaces a third-party install is most likely to get wrong are **`TstoreCommand --out=` (MEDIUM-1)** and the **unvalidated queue-payload paths (MEDIUM-2)**. Both are one-line fixes (base-dir containment / temp-prefix allow-list).
- The **Supervisor is sound** and was the specific thing you asked me to check carefully: it forks nothing, `posix_kill`/`pcntl_fork` are absent from the codebase entirely, kills are bound to `proc_open` resources rather than PIDs, and its command set is a hardcoded constant the shipped CLI cannot extend.
