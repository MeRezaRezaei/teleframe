READ-ONLY analysis task. Repo: /home/me/Documents/projects/teleframe. Do NOT edit any file. Do NOT run git commands. PHP 8.3.

We are auditing the artisan console surface for the "reports success, did nothing" defect class: a command that exits 0 having performed no work, when it should have signalled failure.

Analyze EXACTLY these 6 files (read them fully):
- src/Laravel/Console/DoctorCommand.php
- src/Laravel/Console/AppCommand.php
- src/Laravel/Console/PassportCommand.php
- src/Laravel/Console/RoutingModeCommand.php
- src/Laravel/Console/VaultAddAccountCommand.php
- src/Laravel/Console/VaultAddAppCommand.php
- src/Laravel/Console/VaultListCommand.php
- src/Laravel/Console/VaultUseDefaultCommand.php

For EACH command/sub-action, report:
1. `signature` (the artisan name + its sub-actions).
2. The "work seam" — what it calls to actually DO work (service method, DB query, loop).
3. The honest no-op verdict: if the work seam returns an empty result / zero count, what exit code does the command return TODAY, and what SHOULD it return? Classify as one of:
   - HONEST_FAIL (already returns FAILURE/non-zero when nothing was done) — give the line number proving it
   - LEGITIMATE_NOOP (zero work is genuinely correct and success is right) — give the line + a one-line justification
   - DEFECT (returns SUCCESS while having done nothing, where failure is warranted) — give the line number and explain the silent-loss
4. Whether the command can be driven in a test WITHOUT network/Redis/Telegram credentials, or whether it needs live gates. Note the DI injection point that a test would bind/fake (e.g. a container bind key, a method that can be overridden, or a model it queries).

Be precise and cite `file.php:LINE` for every claim. Do not speculate — quote the actual code. Report a compact table plus, for each DEFECT you find, the exact minimal change needed (which line, what it becomes, and the message text to print). Return that report as your final result.

I'll read all 8 files fully.

# Console no-op audit — 8 files, read-only, no edits

## Table

| # | Command / sub-action | Work seam | Today | Verdict |
|---|---|---|---|---|
| 1 | `teleframe:doctor` (`--bot`, `--dc`, `--account`, `--bus-timeout`) — `DoctorCommand.php:34-38` | live MTProto `Client::callToHost()` via `probeConnectivity()` `:158-175`; Redis `ping/xlen/xinfo` via `probeBus()` `:254-306`; `TeleframeAuthService::loginBot()` `:390-391`; `TelegramAccount::query()->find()` `:71` | FAILURE on every "checked nothing" path: `:59` (no api_id/hash, non-interactive), `:76`/`:82`/`:91`/`:103` (`--account` table/row/session/session-string), `:139` (`--bot` no token), `:130` forces1 when the bus probe returns 1, `:173`/`:262`/`:271`/`:302` probe failures, `:224` **bus not bound → 1** | **HONEST_FAIL** — `DoctorCommand.php:224` (`return 1` with `warn` at `:222`), `:59`, `:82`, `:91`, `:139`, `:173`. This file already encodes the rule the audit is looking for |
| 2 | `teleframe:app register` (`AppCommand.php:37-42`, actions `:35`) | `AppRuntime::responder()->install($app)` loop `:73-81` | empty registry → `:83-87` prints "nothing to register", `return self::SUCCESS` | **LEGITIMATE_NOOP** — `AppCommand.php:86`: an empty `teleframe.app.apps` has nothing to install, and the message states the no-op verbatim instead of implying work |
| 3 | `teleframe:app list` | `AppRuntime::registry()->all()` `:97` | `:98-102` empty → SUCCESS | **LEGITIMATE_NOOP** — `:102`: read-only listing; an empty table is the answer, not a failure |
| 4 | `teleframe:app calls` (preview) | `AppCallSpec::installSpec($app)` loop `:140-150` | `:152-156` no rows → SUCCESS | **LEGITIMATE_NOOP** — `:155`: preview of a spec that is legitimately empty |
| 5 | `teleframe:app calls --install` | `AppRuntime::installCalls()` `:127` → `SchedulePublisher::install()` | `:133` prints "Probe-installed N app-call schedule(s)"; `return self::SUCCESS` at `:135` **regardless of N and of every status being `'skipped (null schedule driver)'`** (`NullSchedulePublisher.php:17-23`) | **DEFECT** — `AppCommand.php:135`. Two sub-cases below |
| 6 | `teleframe:app run` | `AppRuntime::runCall($app,$call)` `:174` (throws `AppException` on unknown app/call, `AppRuntime.php:249-260`; rethrows transport failures `:266-278`, caught → FAILURE by `AppCommand.php:62-66`) | `:194` SUCCESS after a completed round-trip | **HONEST_FAIL** on the failure paths (`AppCommand.php:52`, `:65`, `:171`); the success path cannot fire without the transport actually returning |
| 7 | `teleframe:passport status` | config read `:87-88`; seam resolution loop `seamRows()` `:155-168` | `:102` SUCCESS even when **every** seam row is `ERROR …` (`catch` at `:162` records the error into the table, exit code untouched) | **DEFECT (low)** — `PassportCommand.php:102` |
| 8 | `teleframe:passport nonce` | `PassportLoginService::issueNonce()` `:116` + two `consume()` calls `:117-118` | FAILURE at `:123` (consumed ≠ user) and `:129` (replay returned non-null); SUCCESS only at `:140` after both assertions hold | **HONEST_FAIL** — `PassportCommand.php:123`, `:129`. Also `:112` for a missing `--user` |
| 9 | `teleframe:passport flush` | `NonceRegistry::clear('')` `:145` | `:147` "Nonce registry flushed", `return self::SUCCESS` `:149` — **after provably deleting nothing** | **DEFECT** — `PassportCommand.php:149`. Cleanest instance in the set; see D1 |
| 10 | `teleframe:passport import` | `PassportWireLogin::login()` `:213`/`:226`; `laravelUser()` `:320-347`; payload read `:256-289` | FAILURE at `:186`, `:194`, `:202`, `:209`, `:222`, `:230`, `:235`; SUCCESS `:245` only after `$result->tgUserId` is printed | **HONEST_FAIL** — `PassportCommand.php:186-235` |
| 11 | `teleframe:routing {account} --mode --peer --peer-id --account-wide --priority --dry-run` (`RoutingModeCommand.php:36-43`) | `UpdateRoutingRule::query()->updateOrCreate()` `:91-101`; verify via `new UpdateRouter(DB::connection())->mode()` `:118` | dry-run SUCCESS `:87`; write failure `:106`/`:115`; **mismatch `resolved !== $mode` → FAILURE `:136`**; SUCCESS `:141` | **DEFECT** — `RoutingModeCommand.php:141`: the hot-key refresh is silently skipped when no bus Redis is bound, and the command reports success. See D3 |
| 12 | `teleframe:vault-add-account {label}` (`VaultAddAccountCommand.php:19-25`) | `TelegramAccount::query()->updateOrCreate(['label'=>…])` `:77-86` | SUCCESS `:94` after the upsert; re-run with identical values performs no UPDATE (Eloquent `save()` on a clean model) | **LEGITIMATE_NOOP** — `VaultAddAccountCommand.php:94`: an idempotent upsert that leaves the desired row in place is a correct success, and the row is verified by the operator's next `teleframe:vault-list`. Secondary (not exit-code): `:54-57` drops a mistyped `--app` on a bot row **silently** (`$appId = null`, no warning) |
| 13 | `teleframe:vault-add-app {label}` (`VaultAddAppCommand.php:23-26`) | `TelegramApp::query()->updateOrCreate()` `:57-60` | FAILURE `:54` when id/hash empty; SUCCESS `:64` | **LEGITIMATE_NOOP** — `VaultAddAppCommand.php:64`, same idempotent-upsert reasoning. Dead imports at `:9-10` (`TelegramAccount`, `VaultConfig` are never referenced) |
| 14 | `teleframe:vault-list` (`VaultListCommand.php:18`) | `TelegramApp`/`TelegramAccount` queries `:26`, `:38`, `:55`, `:71` | SUCCESS `:79` with two empty tables | **LEGITIMATE_NOOP** — `VaultListCommand.php:79`: an empty vault is the fact being reported; the header set is a published surface (`:44-51`) and must stay stable |
| 15 | `teleframe:vault-use-default {idOrLabel}` (`VaultUseDefaultCommand.php:17-18`) | `TelegramAccount::query()->where('user_id'|'label')` `:28`/`:55` → `EnvFile::upsert(base_path('.env'), …)` `:48`/`:80` | FAILURE `:32`, `:46`, `:59`, `:73`; SUCCESS `:51`/`:83` with **no verification that the write happened** | **LEGITIMATE_NOOP** for the no-op case (rewriting the identical value is correct) — `VaultUseDefaultCommand.php:83`. Secondary: `EnvFile::upsert()` is `void` (`EnvFile.php:39`) and discards `file_put_contents`'s return (`EnvFile.php:54`); on a Laravel host a failed write raises `ErrorException` rather than passing silently (`vendor/laravel/framework/src/Illuminate/Foundation/Bootstrap/HandleExceptions.php:75-76`), so the success claim at `:49`/`:81` is loud-on-failure by accident, not by check |

**Summary: 4 DEFECTs (5 including the D5 secondary), 6 LEGITIMATE_NOOP, 5 HONEST_FAIL.** `teleframe:doctor` is the model the rest of the surface should be measured against — it already returns 1 for "nothing was checked" (`DoctorCommand.php:224`) and refuses to let an MTProto success speak for an unchecked bus (`:126-131`).

---

## Minimal changes for each DEFECT

### D1 — `teleframe:passport flush` reports success having deleted nothing (`PassportCommand.php:143-150`)

Both registries' `clear()` is strictly per-nonce, so `clear('')` cannot match any issued key:
- `MemoryNonceRegistry::clear()` → `unset($this->nonces[$nonce])` — `MemoryNonceRegistry.php:93-96`
- `CacheNonceRegistry::clear()` → `$this->store->delete($this->key($nonce))` — `CacheNonceRegistry.php:90-93`, i.e. it deletes exactly `teleclient.passport.nonce.` and leaves every `…nonce.<hex>` alive

The memory registry is the **shipped default** (`PassportServiceProvider.php:151-153`), so on a default install this action is a guaranteed no-op in a one-shot CLI process.

Replace `PassportCommand.php:143-150` with:

```php
private function flush(): int
{
    $registry = $this->nonces();
    $registry->clear('');

    if ($registry instanceof MemoryNonceRegistry) {
        $this->error(
            'nothing was flushed: the memory nonce registry lives only inside this CLI process '
            .'and held no nonces, and clear() is per-nonce — nothing to sweep. Set '
            .'teleframe.passport.nonce_store to a PSR-16 store for a registry that outlives the process; '
            .'otherwise nonces expire on their own via nonce_ttl.'
        );

        return self::FAILURE;
    }

    $this->error(
        'nothing was flushed: clear("") deletes exactly the key "teleclient.passport.nonce.", which no '
        .'issued nonce can have — every live nonce key is "teleclient.passport.nonce.<hex>" and survives. '
        .'The prefix sweep is not implemented; nonces expire on their own via nonce_ttl.'
    );

    return self::FAILURE;
}
```

(`MemoryNonceRegistry` is already imported — `PassportCommand.php:11`.)

### D2 — `teleframe:app calls --install` exits 0 on a zero-work or all-skipped install (`AppCommand.php:127-136`)

`installCalls()` returns `[]` when no app declares calls (`AppRuntime.php:222-231` → `AppCallSpec::installSpec()` `AppCallSpec.php:49-63`), and the `$rows === []` guard at `:152` is never reached on the `--install` branch. Separately, the default `NullSchedulePublisher::install()` returns `'skipped (null schedule driver)'` for every id (`NullSchedulePublisher.php:17-23`) — the message at `:133` discloses it in prose, but the exit code is 0, so any CI/wrapper check reads "schedules armed".

Replace `AppCommand.php:133-135`:

```php
if ($status === []) {
    $this->error('no app declares calls — no app-call schedule exists, so nothing was installed');

    return self::FAILURE;
}

$allSkipped = $status !== [] && count(array_unique(array_values($status))) === 1
    && array_key_first($status) !== null
    && str_starts_with((string) reset($status), 'skipped');

if ($allSkipped) {
    $this->error(
        'nothing was installed: every schedule came back "skipped (null schedule driver)" — the null '
        .'schedule driver records no schedule, so no job will fire. Arm a real driver '
        .'(teleframe.app.schedules=temporal + teleframe.app.schedules_dsn / _task_queue) and re-run.'
    );

    return self::FAILURE;
}

$this->info('Probe-installed '.count($status).' app-call schedule(s) through the schedule seam.');

return self::SUCCESS;
```

### D3 — `teleframe:routing` reports success when the hot routing key was never refreshed (`RoutingModeCommand.php:141`)

`RoutingSettingsObserver` takes a **nullable** cache and skips refresh with `$this->cache?->refresh(...)` (`RoutingSettingsObserver.php:39`, `:65`), and the provider deliberately nulls it whenever `RedisConnectionContract` cannot be built (`TeleframeServiceProvider.php:173-193`, `catch (Throwable)` at `:180`). The command's own verification at `:118` is DB-only (`new UpdateRouter(DB::connection())`), so on a host with no bus Redis the run prints `hot routing key … / reload channel …` at `:126-127` and returns SUCCESS at `:141` while the daemon's hot table still carries the old mode — the operator turns `act_on` on and dispatch stays dead, which is the exact defect this command exists to fix.

Insert after `RoutingModeCommand.php:137` (before the `$this->info(...)` at `:139`):

```php
try {
    $hot = new UpdateRoutingCache(
        Container::getInstance()->make(\MeRezaRezaei\Teleframe\Bus\RedisConnectionContract::class),
        DB::connection(),
    );
    $hotMode = $hot->mode($accountId, $peerType, $peerId);
} catch (\Throwable $e) {
    $hotMode = null;
    $this->error('hot routing key unreadable — '.$e->getMessage());
}

if ($hotMode !== $mode) {
    $this->error(
        "DB row is {$mode} but hot routing key ".UpdateRoutingCache::KEY.UpdateRoutingCache::FIELD_SEPARATOR
        .$accountId." carries ".($hotMode === null ? 'nothing' : "\"{$hotMode}\"")
        .' — the hot reload did not complete, so a running daemon keeps routing on the old mode. '
        .'Check the bus redis (teleframe:doctor) before trusting the hot path.'
    );

    return self::FAILURE;
}
```

(needs `use Illuminate\Container\Container;`). When the cache is present and correct — the normal case — the added read costs one `HGET` and the command still exits 0 at `:141`.

### D4 — `teleframe:passport status` exits 0 when every seam failed to resolve (`PassportCommand.php:100-102`)

`seamRows()` swallows each resolve failure into a table cell (`catch (\Throwable $e)` at `:162`, row at `:163`). A host with passport enabled and every seam broken therefore gets a table full of `ERROR …` and exit 0. Replace `PassportCommand.php:100-102`:

```php
$rows = $this->seamRows();
$this->table(['seam', 'resolved'], $rows);

if ($rows !== [] && count(array_filter($rows, static fn (array $r): bool => str_starts_with($r[1], 'ERROR '))) === count($rows)) {
    $this->error('no Passport seam resolved — every seam above failed to build; login cannot work.');

    return self::FAILURE;
}

return self::SUCCESS;
```

Keep `SUCCESS` when passport is disabled (`:90`) and when only *some* seams error — those are partial findings, already visible in the table.

### D5 (secondary, not exit-code) — `teleframe:vault-add-account` silently drops a bad `--app` on a bot row

`VaultAddAccountCommand.php:54-57`: `$found === null ? null : …` with no output. Minimal change — replace `:56` with:

```php
$found = TelegramApp::query()->where('label', $appLabel)->first();
if ($found === null) {
    $this->components->warn("--app '{$appLabel}' is not in the vault; storing the account with no app link.");

    $appId = null;
} else {
    $appId = (int) $found->getAttribute('id');
}
```

---

## Test-driveability (no network / Redis / Telegram credentials?)

| Command | Offline? | Bind/fake point a test uses |
|---|---|---|
| `teleframe:doctor` | **Partly.** Bus + bot probes yes; MTProto path no | `probeBus(RedisConnectionContract, float)` `DoctorCommand.php:254` is public — bind a fake `MeRezaRezaei\Teleframe\Bus\RedisConnectionContract` (the command resolves it via `Container::getInstance()` `:213-227`). `probeBotAuth()` `:387` resolves `app(TeleframeAuthService::class)` `:390` → `$this->app->instance(TeleframeAuthService::class, $fake)`. `handle()` itself is **not** injectable: `:111-115` instantiates `new Client(...)` directly and `--account` needs a real socket via `clientForStoredSession()` `:188-200`; DB read at `:71` needs the `telegram_accounts` table. → TCP probe is a live gate |
| `teleframe:app` | **Yes, fully** | Container key `AppSupport::SERVICE_KEY = 'teleclient.app.service'` (`AppSupport.php:32`), consumed at `AppCommand.php:250`. Shipped pattern: `$this->app->config->set('teleframe.app.transport', fn (AppMode $m) => new CliScope)` — `tests/App/AppCommandTest.php:35`; command registered at `:34` |
| `teleframe:passport` | **status/nonce/flush: yes. import: yes, with a faked wire login** | `PassportSupport::SERVICE_KEY` (`PassportSupport.php:36`), `NONCES_KEY` (`:42`), `WIRE_LOGIN_KEY` (`:84`), resolved at `PassportCommand.php:361/371/351`. Existing fakes: `tests/Passport/PassportCommandTest.php:354` (NONCES_KEY), `:118`, `:157`, `:195` (WIRE_LOGIN_KEY). `laravelUser()` `:320-347` reads the bound `auth` provider — stub the guard |
| `teleframe:routing` | **Yes, with sqlite** | `database.connections.testing` sqlite `:memory:` + real migration — `tests/Ingest/RoutingModeWritePathTest.php:64-71`. `DB::connection()` at `:118` and the `tg_update_routing` table at `:200`. Redis is optional (nullable cache); bind a fake `RedisConnectionContract` to exercise D3 |
| `teleframe:vault-add-app` / `-add-account` / `vault-list` | **Yes, fully** | sqlite `:memory:` + the two vault migrations — `tests/Vault/TestCase.php:21-34`. Commands registered by `tests/Vault/VaultTestServiceProvider.php:15-20`; the round trip already exists at `tests/Vault/VaultCommandTest.php:18-36`. Pass `--api-id`/`--api-hash` to skip the prompts (`VaultAddAppCommand.php:39-49`) |
| `teleframe:vault-use-default` | **Awkward but possible** | No path seam: `base_path('.env')` is hardcoded at `:48` and `:80`, so a test must override `getApplicationBasePath()` (Testbench points at the skeleton dir) — the DB half is otherwise sqlite-only. `EnvFile` itself is covered directly by `tests/Core/Support/EnvFileTest.php`; note no existing test drives this command |
