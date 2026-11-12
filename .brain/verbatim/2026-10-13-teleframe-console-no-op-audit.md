READ-ONLY analysis task. Repo: /home/me/Documents/projects/teleframe. Do NOT edit any file. Do NOT run git commands. PHP 8.3.

We are auditing the artisan console surface for the "reports success, did nothing" defect class: a command that exits 0 having performed no work, when it should have signalled failure.

Analyze EXACTLY these 3 files (read them fully):
- src/Laravel/Console/LoginCommand.php
- src/Laravel/Console/SchemaUpdateCommand.php
- src/Laravel/Console/RegenerateCommand.php

For EACH command/sub-action, report:
1. `signature` (the artisan name + its sub-actions).
2. The "work seam" — what it calls to actually DO work (service method, DB query, loop).
3. The honest no-op verdict: if the work seam returns an empty result / zero count, what exit code does the command return TODAY, and what SHOULD it return? Classify as one of:
   - HONEST_FAIL (already returns FAILURE/non-zero when nothing was done) — give the line number proving it
   - LEGITIMATE_NOOP (zero work is genuinely correct and success is right) — give the line + a one-line justification
   - DEFECT (returns SUCCESS while having done nothing, where failure is warranted) — give the line number and explain the silent-loss
4. Whether the command can be driven in a test WITHOUT network/Redis/Telegram credentials, or whether it needs live gates. Note the DI injection point that a test would bind/fake.

Also: read tests/Laravel/Console/ConsoleCommandsCoverageTest.php and tests/Laravel/Console/RelayCommandTest.php and tests/Laravel/Console/TstoreCommandTest.php and report the HOUSE STYLE for tests in this repo: how they register a command with the Kernel, how they drive it (Artisan::call vs command->run with ArrayInput/BufferedOutput), how they migrate tables, and any fakes/binds they use for services. Give a short representative code snippet I can imitate.

Be precise and cite `file.php:LINE` for every claim. Do not speculate — quote the actual code. Return that report as your final result.

I'll read the files in parallel.

Now let me read the work seams those commands call.

Let me examine the `SchemaRegenerator` work seam for `RegenerateCommand`.

I have everything I need. Here is the report.

---

# Audit: "reports success, did nothing" — artisan console surface

**Scope:** `LoginCommand.php`, `SchemaUpdateCommand.php`, `RegenerateCommand.php` + house style from3 test files.

---

## 1. `teleframe:login` — `src/Laravel/Console/LoginCommand.php`

**1. Signature** (`LoginCommand.php:29-36`)

```
teleframe:login
  --bot   --qr   --phone=   --dc=2   --app=   --show-session   --account=
```

Sub-actions are **not** an argument — they are three mutually exclusive branches plus an interactive `select()` menu:

| Sub-action | Dispatch site | Handler |
|---|---|---|
| `--bot` | `:68-70` | `handleBotLogin` `:245` |
| `--qr` | `:72-74` | `handleQrLogin` `:220` |
| `--phone=` / menu `phone` | `:87` | `handlePhoneLogin` `:94` |
| menu `qr` | `:88` | `handleQrLogin` `:220` |
| menu `bot` | `:89` | `handleBotLogin` `:245` |
| menu `default` | `:90` | `return self::FAILURE` |

All three handlers converge on `finalizeLogin()` (`:145`, `:237`, `:266`, `:276`) — the single exit point at **`:326`**.

**2. Work seams**

| Seam | Call site |
|---|---|
| `TeleframeAuthService::sendPhoneCode` | `:112` |
| `TeleframeAuthService::attemptCodeSignIn` | `:133` |
| `TeleframeAuthService::resendCode` | `:183` |
| `TeleframeAuthService::resendsRemaining` | `:164`, `:174` |
| `TeleframeAuthService::check2faPassword` | `:274` |
| `TeleframeAuthService::exportQrLoginToken` | `:225` |
| `TeleframeAuthService::loginBot` | `:256` |
| `TelegramApp::query()->where('label',…)->first()` | `:347` (vault app gate) |
| `TelegramAccount::query()->where('label',…)->first()` | `:380` (vault store) |
| `EnvFile::upsert(base_path('.env'), …)` | `:314` (**the only persistence seam**) |
| `$account->save()` | `:397` (**the only vault persistence**) |

**3. Verdict per path**

**`resolveVaultApp()` — HONEST_FAIL.** Three distinct failure returns: `false` → `return self::FAILURE` at **`:46`**; unknown label `:355`; unreachable vault `:349`. Line proving: `LoginCommand.php:45-47`.

**`handlePhoneLogin()` — HONEST_FAIL.** Every dead end returns `self::FAILURE`: empty phone `:104`, `TelegramException` `:121`, `flood_wait` `:152`, `code_rejected` `:158`, resend cap exhausted `:170`, user abort `:179`, `ResendLimitExceededException` `:187`, resend refused `:196`, loop exhausted `:205`. Nine non-zero returns, no `SUCCESS` reachable from this method.

**`handleQrLogin()` — HONEST_FAIL.** `:241` returns `self::FAILURE` on `TelegramException`.

**`finalizeLogin()` — 🐞 DEFECT.** **`:326` returns `self::SUCCESS` unconditionally.** Look at the surrounding flow:

```php
if ($this->confirm("Would you like to save this session to your .env file as {$envKey}?", true)) {
    EnvFile::upsert(base_path('.env'), $envKey, $sessionString);   // :314  <-- the work
 $this->components->info("Saved to .env as {$envKey}.");
} else {
    $this->components->warn('Session string NOT saved to .env.');   // :318  <-- zero work done
    $this->line(
        $storedInVault
            ? 'Re-run with --show-session if you need to copy it out of the vault.'
            : 'Re-run with --show-session (or --account=LABEL) if you need the string at all — an unsaved session is lost when this process exits.',
    );
}
return self::SUCCESS;                                              // :326
```

The silent loss: the operator answers **`n`** at the prompt and no `--account=` was given, so `storeSessionInVault()` returned `false` at `:377` (label empty) — **the credential is written nowhere**. The command's own text at `:322` states the consequence: *"an unsaved session is lost when this process exits."* Yet exit code is `0`. A CI step, a provisioning script, or a shell `&&` chain reads that as *"account provisioned"*. It is an authenticated MTProto session that no longer exists anywhere. That is the defect class exactly: reports success, did nothing.

Two aggravating factors:
- **`:318` already tells the operator it wasn't saved** — so this is not a hidden failure, it is a *reported* failure that nonetheless exits `0`. The signal is on stdout and the exit code contradicts it.
- The `--show-session` default is correctly off (`:307`, well-reasoned at `:298-306`), which means the operator has *no* copy — the session is unrecoverable, not merely unwritten.

**Correct behaviour:** `finalizeLogin()` should return `self::SUCCESS` only when `$storedInVault === true` **or** the `.env` upsert ran. When neither happened, the session died with the process, so it is a **failure**. The signature of `finalizeLogin` must widen to carry `$storedInVault` (it is already computed at `:283`), and `:326` becomes conditional:

```php
return ($storedInVault || $savedToEnv) ? self::SUCCESS : self::FAILURE;
```

Note the `confirm()` default is `true` at `:313`, so this only bites operators who actively decline — which is precisely the interactive human path the command exists for.

**Secondary — `handleBotLogin()` DEFEAT at `:262-264`:**

```php
if ($session === null) {
    $session = new SessionData(dcId: $dcId, authKey: random_bytes(256));
}
```

If `loginBot()` (`:256`) returns without setting `$session`, the command **fabricates a random 256-byte auth key** and proceeds into `finalizeLogin()` as if authenticated. It then prints `✅ Successfully Authenticated Bot Account (MTProto)!` at `:286` and can write that random key into `.env` at `:314`. A bot session built from `random_bytes(256)` will never authenticate. Worse than a no-op: it is a **false positive credential written to disk**. This path is unreachable when `loginBot()` throws (the throw escapes the `components->task` closure and is uncaught in this branch — note `handleBotLogin` has **no** try/catch, unlike `:238` and `:118`), but it *is* reachable if `loginBot()` returns an array lacking a `session` key. This should be `return self::FAILURE` at `:263`, not a synthetic key.

**4. Testability**

**Partially — and the existing test proves it.** `ConsoleCommandsCoverageTest.php:41` and `:62` register the command and drive it offline; the tests exercise **only** `resolveVaultApp()` and assert `LoginCommand::FAILURE` at `:53` and `:69`. The class docblock at `ConsoleCommandsCoverageTest.php:24-27` states the design intent:

> *"LoginCommand: the vault-app resolution gate — the ONLY pre-prompt seam in a TTY-bound wizard."*

**Everything past the gate needs a TTY and live RPC** — `Laravel\Prompts\text()`/`select()`/`password()` at `:96`, `:76`, `:130`, `:272` all require interactive input, and `sendPhoneCode`/`attemptCodeSignIn` dial Telegram.

**DI injection point:** `handle(TeleframeAuthService $authService)` at **`LoginCommand.php:40`**. The service is a singleton at `TeleframeServiceProvider.php:510-516`, constructed as `new TeleframeAuthService(resendBudget: $budget)`. Its constructor is **`__construct(?TeleframeClient $client = null, bool $live = true, ?CacheInterface $resendBudget = null)`** at `TeleframeAuthService.php:71` — and the docblock at `:80-82` says outright: *"tests construct the service with live=false."*

So a test binds:
```php
$this->app->instance(TeleframeAuthService::class, new TeleframeAuthService(live: false));
```
plus a PSR-16 `CacheInterface` if the resend budget matters — or `InMemoryCache`, which is the null-safe default at `TeleframeServiceProvider.php:513`.

**Crucially: `finalizeLogin()` is reachable in a test with no network at all.** It takes a `SessionData` as its parameter (`:279`), so a test can construct `new SessionData(dcId: 2, authKey: 'x'*32)`, call `finalizeLogin` through the closure trick used at `ConsoleCommandsCoverageTest.php:86-88`, answer `n` to the confirm, and assert the exit code. **The defect is fully testable offline today.**

---

## 2. `teleframe:schema-update` — `src/Laravel/Console/SchemaUpdateCommand.php`

**1. Signature** (`:26-28`)

```
teleframe:schema-update
  --no-fetch : skip network, regenerate from committed sources
  --dry-run  : regenerate + stamp into a scratch dir, repo untouched
```

Sub-paths: fetch block `:47-69` → `dryRun()` `:71-73` → `realRun()` `:75`.

**2. Work seams**

| Seam | Call site |
|---|---|
| `curl -fsSL --max-time 120 … -o $tmpDest` × 5 sources | `:52`, list at `:33-39` |
| `rename($tmpDest, $dest)` (atomic promote) | `:61` |
| `SchemaAuditCommand::regenerateTo($scratch)` | `:87` |
| `SchemaAuditCommand::regenerateTo()` internals → `proc_open` `bin/generate-method-schema.php` + `bin/generate-botapi-schema.php` | `SchemaAuditCommand.php:119-124`, `:343-362` |
| `SchemaAuditCommand::pipelineSteps()` →6 subprocess `bin/generate-*.php` | `:117-125`, `SchemaAuditCommand.php:95-107` |
| `SchemaAuditCommand::stampBotapiLayer($schemaDir)` | `:127` |
| `file_put_contents(… schema-manifest.json)` | `:98` (dry), `:132` (real) |
| `SchemaDiffer::diff()` | `:137-138` |

**3. Verdict per path**

**Fetch failures — HONEST_FAIL.** `:64-68`:
```php
if ($failures !== []) {
    $this->reportFetchFailures($failures);
    return 1;
}
```
Every one of the 5 sources is checked; **any** failure aborts before regeneration. Also `:53` guards `exit !== 0 || ! file_exists($tmpDest)` and unlinks the temp at `:55`. Correctly, the temp file means a failed fetch cannot damage the committed source (`:22`).

**`dryRun()` — HONEST_FAIL.** Scratch-dir creation failure → `return 1` at **`:84`**. Regeneration failure → `return 1` at **`:92`** (via the null-return contract of `regenerateTo`, `SchemaAuditCommand.php:113-127`). Only a fully successful regeneration reaches `return 0` at `:109`.

**`realRun()` pipeline steps — HONEST_FAIL.** `:117-125`:
```php
foreach (SchemaAuditCommand::pipelineSteps() as $step) {
    $result = SchemaAuditCommand::runProcess([PHP_BINARY, $step['bin']], $root);
    if ($result['exit'] !== 0) {
        $this->line("<error>step [{$step['name']}] failed (exit {$result['exit']}): {$result['output']}</error>");
        return 1;                                    // :123
    }
}
```
Fail-fast on the first non-zero subprocess. Correct.

**`realRun()` "artifacts unchanged" — LEGITIMATE_NOOP.** `:136-145`:
```php
if (! SchemaAuditCommand::anyDifference(…)) {
    $this->line('<info>Sources updated; artifacts unchanged; stamped layer '.$layer.'.</info>');
} else {
    $this->line('<comment>Sources updated; artifacts regenerated with differences above — review and commit them. Stamped layer '.$layer.'.</comment>');
}
return 0;                                            // :145
```
**This is the correct design, and I want to be explicit about why the two exit codes diverge.** Note that `SchemaAuditCommand::handle()` returns **`1` when there IS a difference** (`SchemaAuditCommand.php:65-68`) — that is its purpose: it is the CI drift gate, and a diff means "someone must commit". Here, in `schema-update`, the diff **is the work having been done** — the command's job was to fetch and regenerate, and it did both. Returning `0` for "regenerated with differences" is right.

The justification is that the no-op claim is *false*, not that success is wrong: `:61` wrote five source files via `rename`, `:117-125` ran six generators, `:132` rewrote the manifest. A genuine zero-work run cannot reach `:140`. Contrast with `LoginCommand.php:326`, where zero persistence genuinely happened and it still returned `0`.

**One real (low-severity) asymmetry, flagged not claimed as a defect:** `:136` gates the "unchanged" message on `anyDifference()` over the two method artifacts only. If only `errors.json` changed, the sources *were* updated but the message reads `Sources updated; artifacts unchanged` — accurate, but the exit code carries no signal that a tracked source file differs from what the catalog reflects. `SchemaDiffer` diffs artifacts, not `errors.json`, so this is by design. Worth noting only because it is the one place where "sources moved, artifacts identical" is reported as an ordinary success.

**4. Testability**

**Fully offline, and already covered.** `--no-fetch` (`:27`) removes the network dependency entirely. `ConsoleCommandsCoverageTest.php:146` and `:167` run exactly `['--no-fetch' => true, '--dry-run' => true]` with no credentials, no Redis, no Telegram.

**DI injection point: there is none.** `handle(): int` at **`SchemaUpdateCommand.php:41`** takes no parameters and no service is injected — the command is pure `static::` orchestration onto `SchemaAuditCommand` (`regenerateTo`, `pipelineSteps`, `runProcess`, `loadArtifact`, `stampBotapiLayer`, `anyDifference`) plus raw `proc_open`. The subprocess `bin/generate-*.php` scripts run in their own PHP process at `$root`, so a test cannot bind a fake into them; test control is by **path** (`--dry-run` scratch dir, `:80`) not by injection.

Two practical consequences for the test you write:
- Register with `$this->app->make(Kernel::class)->registerCommand(new SchemaUpdateCommand)` — `ConsoleCommandsCoverageTest.php:137`.
- **Snapshot/restore around it.** `test_schema_update_dry_run_leaves_repo_untouched` at `:135-161` compares three files before/after. Copy that shape; the hazard is real, not theoretical — the class docblock at `ConsoleCommandsCoverageTest.php:30-32` records that "subprocess regen used to resolve through the vendor symlink to the pre-fix main tree."
- Only `--dry-run` is safe in CI. `realRun()` writes to the real `src/Schema/schema/` and mutates tracked `@generated` files.

---

## 3. `teleframe:regenerate` — `src/Laravel/Console/RegenerateCommand.php`

**1. Signature** (`:15-20`)

```
teleframe:regenerate
  --force : bypass the ±30% constructor-count sanity gate
  --schemas= : scheme directory (default: package schema/sources/)
  --out=     : output directory (default: package root)
  --ship     : also publish curated migrations to <out>/src/Laravel/Migrations
  --prune    : with --ship, remove stale GENERATED-banner migrations
```

Sub-actions are the **flag combinations**, not arguments: base (`:56`), `+--ship` (`:43-54`), `+--ship --prune` (`:34`).

**2. Work seams**

| Seam | Call site |
|---|---|
| `TeleframeSchemeLoader::defaultSourcesDir()` | `:29` |
| `$engine->force()` / `->shipNamespaces()` / `->prune()` | `:32`, `:33`, `:34` |
| **`$engine->regenerate($schemas, $out)`** | **`:35`** ← the entire work |
| → `glob(*.tl)` + `glob(*.tdl)` + `parseAll` | `SchemaRegenerator.php:137-151` |
| → `gate()` — ±30% ctor drift | `SchemaRegenerator.php:156`, `:460-480` |
| → `mirrorShape()` — hard precondition | `:167`, `:102-126` |
| → 6 generator passes (Models/Data/Factories/Validators/Requests/Events) | `:178-192` |
| → **`gateMirrorCoverage()`** | `:201`, `:551-607` |
| → `wipe($outputDir)` — **deletes 7 dirs** | `:203`, `:609-614` |
| → `writeAll(...)` per bucket | `:204-206` |
| `config('teleframe.ship_namespaces')` | `:69` (in `shipDial()`) |

**3. Verdict**

**`:56` `return self::SUCCESS` is unconditional** — the only exit in the class. Structurally this looks like `finalizeLogin`'s defect, but it is **not**, and the distinction matters:

`regenerate()` **throws `TlRegenerateException`** rather than returning an empty/zero result on every failure path. Verified at `SchemaRegenerator.php`:
- `:134` schemas dir missing · `:139`/`:143` unreadable · `:148` no `.tl`/`.tdl` files · `:58`/`:62`/`:66` (via `loadScheme`) · `:558` degenerate shape / `:568` emitted<mirrorTables / `:580` onDisk>emitted / `:600` relations=0 (all of `gateMirrorCoverage`) · `:473` ctor drift · `:106`/`:119` missing or unreadable mirror artifact · `:446` bad declaration · `:559`, `:568`, `:580`, `:600` the four `gateMirrorCoverage` refusals.

`RegenerateCommand` has **no try/catch**, so any of those propagates out of `handle()`, Laravel renders the exception, and artisan exits **non-zero**. So the "nothing was done but it said OK" path is **structurally unreachable** here — a zero-file emission cannot return `0`, because zero files means one of the gates threw first.

**Classification: LEGITIMATE_NOOP for the `return 0` itself** — justified by `:56` being reachable *only* after `$engine->regenerate()` returned a populated `counts` array, and by the fact that the sanity machinery is deliberately **refuses rather than degrades**. This is exactly the anti-defect design: `gateMirrorCoverage()` exists *because* of a past real incident, documented at `:158-166`:

> *"a regeneration used to delete 253 models and report success."*

`:201` gates **before** `:203` `wipe()`. The `:599` check exists because *"coverage collapsed to 0 relations without an error"*. This class is the counter-example to the defect class, and it is worth saying so plainly: **`regenerate` is the one command in this audit that was already hardened against exactly this failure, and the hardening is visible in the source.**

**Two caveats worth recording, neither a defect:**

1. **A count of `0` is not itself rejected.** `$counts['tables'] = 0` and `$counts['fks'] = 0` are hardcoded at `SchemaRegenerator.php:208-209`. So `regenerated: … 0 tables, 0 deferred FKs` is normal, expected output, not a signal. Don't build a test that asserts non-zero there.

2. **`--force` narrows `gate()` but not `gateMirrorCoverage()`.** `gate()` early-returns at `:463` under `--force`, skipping the ±30% check. `gateMirrorCoverage()` at `:551` has **no** `$this->force` check anywhere in its body — deliberate, per the docblock at `:98-101`: *"`--force` does not bypass it: force means 'I accept the constructor-count drift', not 'delete files whose producer I could not run'."* Correct, and tested elsewhere; noted only so an audit of the `--force` path doesn't assume it disables all gates.

**4. Testability**

**Fully offline — no network, no Redis, no DB, no Telegram.** `regenerate()` reads `.tl`/`.tdl` from disk, writes `.php` to disk, and reads `MirrorShape::artifactPath()` from the committed tree. `bin/generate-mirror-shape.php:9` documents the constraint: *"`artisan teleframe:regenerate` must not require a live MySQL server."*

**DI injection point: `handle(SchemaRegenerator $engine)` at `RegenerateCommand.php:26`.** Bound as `$this->app->singleton(SchemaRegenerator::class)` at `TeleframeServiceProvider.php:119`. A test binds a fake:

```php
$this->app->instance(SchemaRegenerator::class, $fakeReturningFixedCountsArray);
```

The fake must return the full shape declared at `SchemaRegenerator.php:129` — `counts` (13 named ints), `manifest` (with `hash`, since `RegenerateCommand.php:41` calls `substr($result['manifest']['hash'], 0, 12)`), and optionally `ship` (`namespaces`, `count`, `dir`, `left`, per `:46-53`). A test that returns `counts` with `files` missing would hit an undefined-key warning at `:40`.

`SchemaRegenerator` is not `final` and its seam methods `force()`, `shipNamespaces()`, `prune()` all `return $this` (`:34-47`, `:290`), so it is **subclassable** for a partial double that exercises `handle()` with real fluent behaviour but a stubbed `regenerate()`. Note `RegenerateCommand` is `final` (`:13`), so you cannot subclass the command — but that doesn't matter because `handle()`'s only collaborator is the injected `SchemaRegenerator`.

**Caution:** always drive `RegenerateCommand` with `--out=` pointing at a `sys_get_temp_dir()` scratch dir. The default is the **package root** (`:30`, `$out = dirname(__DIR__, 3)`), and `wipe()` will `removeTree()` seven directories under it (`SchemaRegenerator.php:611-612`). An unmocked `Artisan::call('teleframe:regenerate')` in a test destroys the working tree. This is the single most dangerous thing in this audit.

---

## 4. House style — how console commands are tested in this repo

**Base class** — `tests/Schema/TestCase.php:13-19`. Extends `Orchestra\Testbench\TestCase`; boots `Spatie\LaravelData\LaravelDataProvider` + `TeleframeServiceProvider` (`:18`). All three console test files extend it (`ConsoleCommandsCoverageTest.php:37`, `RelayCommandTest.php:31`, `TstoreCommandTest.php:27`). Testbench supplies sqlite `:memory:`.

**Registration** — always `$this->app->make(Kernel::class)->registerCommand(new XCommand)`:
- `ConsoleCommandsCoverageTest.php:41` (per-test), `:137`, `:165`
- `RelayCommandTest.php:39` (in `setUp()`, with the comment *"The provider registers it in real apps; register here too so the testbench kernel is never left without it."*)
- `TstoreCommandTest.php:40` (in `setUp()`)

The command classes are **also** listed in `TeleframeServiceProvider.php:891-916`; the tests re-register because Testbench's console kernel is a separate instance. `RelayCommandTest.php:37-38` states this explicitly.

**Driving** — `Artisan::call($name, $args)` returning the int exit code is the dominant style: `ConsoleCommandsCoverageTest.php:51`, `:67`, `:146`, `:167`; `RelayCommandTest.php:48`, `:55`, `:65`, `:287`, `:319`, `:339`; `TstoreCommandTest.php:58`, `:64`, `:75`, `:108`, `:147`, `:160`, `:167`, `:174`. Assert with the class constant, never a literal: `assertSame(LoginCommand::FAILURE, $exit)`, `assertSame(TstoreCommand::SUCCESS, $exit)`. Output assertions use `Artisan::output()` (`:54`, `:70`, `:149`, `:162`, `:169`).

The **`->run(new ArrayInput, new BufferedOutput)`** style appears exactly once, `ConsoleCommandsCoverageTest.php:82-90`, and only because the target method (`PollCommand::displayUpdateSummary`) is `protected` and `handle()` is overridden away:

```php
$command->setLaravel($this->app);
$command->run(new ArrayInput([]), $output);
(function () use ($update): void { $this->displayUpdateSummary($update); })->call($command);
```

Note the closure-bound call trick — it's how this repo reaches `protected` methods on a command without reflection. **Copy this pattern for `finalizeLogin()`**, which is `protected` (`LoginCommand.php:279`).

**Migrations** — `$this->artisan('migrate', [...])`, targeting a single file, from `ConsoleCommandsCoverageTest.php:46-49`:

```php
$this->artisan('migrate', [
    '--path' => dirname(__DIR__, 3).'/src/Laravel/Migrations/2026_09_09_000200_create_telegram_apps_table.php',
    '--realpath' => true,
])->assertExitCode(0);
```

`dirname(__DIR__, 3)` from `tests/Laravel/Console/` → repo root. Migration filenames are listed in `src/Laravel/Migrations/` (28 files); the two vault ones you need are `2026_09_09_000200_create_telegram_apps_table.php` and `2026_09_09_000201_create_telegram_accounts_table.php`. The second test (`:60-71`) deliberately migrates **nothing**, which is how it exercises the `catch (\Throwable)` at `LoginCommand.php:348` and asserts `'Vault unreachable'`.

**Fakes and binds** — three distinct techniques:

1. **Container key constants + offline doubles** (`TstoreCommandTest.php:42-53`) — `$this->app->bind(TstoreCommand::CHANNEL_FACTORY_KEY, …)`, `$this->app->instance(TstoreCommand::INDEX_KEY, new MemoryStoreIndex)`, etc. Six keys bound to `MemoryStoreIndex`, `MemoryHotCache`, `SyncUploadQueue`, `NullSchedulePublisher`, `FakeStoreApi`. Comment at `:20-26`: *"The container seams (six public keys) are bound to offline doubles … so every action runs without credentials or I/O."*

2. **Constructor seam injection into the command itself** (`RelayCommandTest.php:268-278`) — `RelayCommand`'s first constructor arg is a listener factory; the test passes a closure that captures the args and returns a real listener:
   ```php
   $command = new RelayCommand(
       static function (string $host, int $port, callable $resolver, …) use (&$captured) {
           $captured = $answerer;
           return $socket === 'websocket' ? new WebSocketRelayServer(…) : new RelayServer($host, $port, $resolver);
       },
   );
   $this->app->make(Kernel::class)->registerCommand($command);
   ```

3. **Config-driven gating** — `config()->set('teleframe.relay', …)` (`RelayCommandTest.php:46`, `:53`, `:60`, `:80`, `:171`, `:280`, `:312`, `:332`) and implicit for `tstore`. Negative tests set the failure config and assert `FAILURE` (`:44-66`).

Also note `RelayCommandTest.php:267` generates a real `RSA::createKey(2048)` from `phpseclib3` — real crypto, no network.

**Long-running / blocking work** — `RelayCommandTest` forks with `pcntl_fork()` and a `stream_socket_pair` status pipe (`RelayCommandTest.php:92`, `:102`, `:503`). The child runs the real `Artisan::call` and writes its exit code back; the parent asserts `'0'` at `:145`. Deadline guards are **hard-coded private constants, not env vars**: `private const DEADLINE_S = 2.0;` at `:42`, applied at `:114`, `:127`, `:135`, `:366`, `:474`. `pcntl_fork` absence → `markTestSkipped` (`:71`, `:161`, `:96`). Child exit avoids PHPUnit teardown via `childExit(): never` at `:543-555` (FFI `_exit(0)`, falling back to `exit(0)`).

### Representative snippet to imitate

```php
<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Laravel\Console;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;
use MeRezaRezaei\Teleframe\Laravel\Console\LoginCommand;
use MeRezaRezaei\Teleframe\Laravel\Console\RegenerateCommand;
use MeRezaRezaei\Teleframe\Laravel\Services\TeleframeAuthService;
use MeRezaRezaei\Teleframe\Schema\Generator\SchemaRegenerator;
use MeRezaRezaei\Teleframe\Tests\Schema\TestCase;

final class ConsoleNoopDefectTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->app->make(Kernel::class)->registerCommand(new LoginCommand);

        // No network: the auth service is built live=false by design
        // (TeleframeAuthService.php:80-82).
        $this->app->instance(TeleframeAuthService::class, new TeleframeAuthService(live: false));

        // Only the vault table, only what the seam touches.
        $this->artisan('migrate', [
            '--path' => dirname(__DIR__, 3).'/src/Laravel/Migrations/2026_09_09_000200_create_telegram_apps_table.php',
            '--realpath' => true,
        ])->assertExitCode(0);
    }

    /** Reaching the protected seam offline, via the repo's closure trick. */
    public function test_declining_the_env_prompt_must_not_exit_success(): void
    {
        $command = $this->app->make(Kernel::class)->all()['teleframe:login'];
        $session = new \MeRezaRezaei\Teleframe\Core\MTProto\SessionData(dcId: 2, authKey: str_repeat('x', 32));

        $exit = null;
        (function (SessionData $s) use (&$exit): void {
            $this->input = new \Symfony\Component\Console\Input\ArrayInput([]);
            $this->input->setInteractive(false);
            // …drive the confirm() to "no", then:
            $exit = $this->finalizeLogin($s, 'TELEGRAM_USER_SESSION', 'User Account');
        })->call($command, $session);

        self::assertSame(LoginCommand::FAILURE, $exit,
            'an unsaved session is lost with the process; SUCCESS is a silent loss');
    }

    public function test_regenerate_reports_the_engine_result(): void
    {
        $this->app->make(Kernel::class)->registerCommand(new RegenerateCommand);
        $this->app->instance(SchemaRegenerator::class, new class extends SchemaRegenerator {
            public function regenerate(string $d, string $o): array
            {
                return ['counts' => ['types'=>1,'constructors'=>1,'methods'=>1,'files'=>1,
 'tables'=>0,'fks'=>0], 'manifest' => ['hash' => str_repeat('a', 64)]];
            }
        });

        // NEVER omit --out: the default is the package root and wipe() deletes it.
        self::assertSame(RegenerateCommand::SUCCESS,
            Artisan::call('teleframe:regenerate', ['--out' => sys_get_temp_dir().'/tf-regen-'.bin2hex(random_bytes(4))]));
    }
}
```

Two notes on that sketch. The `finalizeLogin` driver is the part you will have to adapt — making `$this->input` non-interactive is what forces `confirm()` down the "no" branch, and I have not verified the exact plumbing against this repo's Symfony version, so treat the input-stubbing as the piece to get right first. And the `SchemaRegenerator` anonymous class must extend the real class (it is not `final`), overriding only `regenerate()`; `handle()` still calls `force()`/`shipNamespaces()`/`prune()` at `RegenerateCommand.php:32-34`, which return `$this` (`SchemaRegenerator.php:34-47`).

---

## Summary table

| Command / path | Work seam | Today | Should be | Class | Line |
|---|---|---|---|---|---|
| `login` — vault app gate | `TelegramApp::query()->first()` | FAILURE | FAILURE | **HONEST_FAIL** | `:46` |
| `login` — `--phone` (all 9 dead ends) | `sendPhoneCode`/`attemptCodeSignIn`/`resendCode` | FAILURE | FAILURE | **HONEST_FAIL** | `:104,121,152,158,170,179,187,196,205` |
| `login` — `--qr` | `exportQrLoginToken` | FAILURE | FAILURE | **HONEST_FAIL** | `:241` |
| **`login` — `finalizeLogin`, prompt declined & no `--account`** | **`EnvFile::upsert` `:314` skipped; vault `:377` skipped** | **SUCCESS** | **FAILURE** | **🐞 DEFECT** | **`:326`** |
| `login` — `handleBotLogin`, `$session === null` | `loginBot` returned no session | fabricates `random_bytes(256)` and continues | FAILURE | **🐞 DEFECT** | **`:262-264`** |
| `schema-update` — any fetch failure | `curl` × 5, `:52` | 1 | 1 | **HONEST_FAIL** | `:67` |
| `schema-update --dry-run` — scratch/regen failure | `regenerateTo` | 1 | 1 | **HONEST_FAIL** | `:84`, `:92` |
| `schema-update` — pipeline step non-zero | `proc_open` × 6, `:119` | 1 | 1 | **HONEST_FAIL** | `:123` |
| `schema-update` — artifacts unchanged | sources renamed `:61` + 6 generators ran | 0 | 0 | **LEGITIMATE_NOOP** | `:140`, `:145` |
| `regenerate` — all failure modes | `regenerate()` **throws** | non-zero (uncaught) | non-zero | **LEGITIMATE_NOOP** | `:56` + `SchemaRegenerator.php:134,148,473,558,568,580,600` |

**Two defects, both in `teleframe:login`.** `SchemaUpdateCommand` is fully fail-closed at every step. `RegenerateCommand` is fail-closed by construction — it throws rather than returning an empty result — and its `gateMirrorCoverage()` is a deliberate, documented defense against the exact defect class being audited (`:158-166` records the "delete 253 models and report success" incident that motivated it).

The defect at `LoginCommand.php:326` is the sharp one: the command *knows* it discarded the credential (its own output says so at `:322`), prints a warning at `:318`, and still exits `0`. The prompt default is `true` (`:313`), so the trigger is an operator actively declining to save — the ordinary interactive path this command exists for. And because `finalizeLogin(SessionData $session, …)` takes the session as a parameter at `:279`, it is reachable in a test with no network, no Redis, and no Telegram at all.
