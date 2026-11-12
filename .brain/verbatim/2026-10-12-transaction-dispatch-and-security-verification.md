READ-ONLY verification lane. Repo: /home/me/Documents/projects/teleframe (branch main, HEAD 13898639).

HARD RULES: You are READ-ONLY. NEVER edit/create/stage/commit/revert/stash/checkout any file. NEVER run `php artisan teleframe:*`. NEVER run any migration. NEVER connect to or write to any database. NEVER run the test suite (no vendor/bin/phpunit). NEVER trigger CI. Only read. Bound EVERY command with `timeout -k 5 <secs> <cmd>`; exit 124 is a named failure — report it, do not retry blindly.

GOAL: verify or refute six claims about the transaction/dispatch boundary and the security surface. For EACH return: CONFIRMED / REFUTED / PARTLY / UNVERIFIED, with exact file:line and the verbatim quote that settles it.

1. Does any code anywhere set a phpcent/HTTP timeout? Check src/Teleframe/Realtime/HttpCentrifugoBridge.php and run `timeout -k 5 20 grep -rn "setTimeoutOption\|setConnectTimeoutOption\|timeout" src/Teleframe/Realtime/` — report exactly what IS and IS NOT set.

2. In src/Laravel/Providers/TeleframeServiceProvider.php at HEAD (use `git show HEAD:<path>` to be certain you read the COMMITTED file, not a dirty working tree), what is the registration ORDER of these three listeners: UpdateStoredHandler, UpdateStoredCentrifugoListener, UpdateStoredTstoreListener? Give the line numbers on HEAD. Note: `git status` shows this file is MODIFIED in the working tree, so HEAD vs working tree may differ — report BOTH and say whether they differ.

3. In src/Teleframe/Handler/UpdateDispatcher.php: quote the dead-letter seam (claimed around :167 `$this->deadLetter`) and the rethrow (claimed :173). Does the dead-letter call happen BEFORE or AFTER the handler dispatch/throw? This decides whether "swallow-and-dead-letter the post-commit emit" is already half-built.

4. In src/Teleframe/Ingest/UpdateIngestor.php around lines 440-480: quote the shape at :443-446 where the event is dispatched AFTER DB::transaction() returns. This is claimed as the in-repo precedent for "move emit() out of the closure". Confirm it exists at HEAD.

5. In the /ops read model (find the real file — search for `failingIngest` and `deadLetters`): does `deadLetters()` return rows that carry an `account_id` column, and does `failingIngest()` return rows with NO account_id? Quote both method bodies with line numbers. Also state what `backlog()` returns.

6. Security lane claims, verify at HEAD:
   a. In src/Laravel/Services/TeleframeServiceProvider.php or wherever — find `PassportConfig` (search `find src -name PassportConfig.php`) and confirm `passport.enabled` and `passport.anonymous_login` both DEFAULT to false. Quote the two lines + line numbers.
   b. Confirm whether there is ANY validation that `bot_id != 0` or `bot_username != ''` at the anonymous-login gate. Quote the gate.
   c. Find the config-key registry test (claimed tests/Config/ConfigKeyRegistry.php around :144-162) and confirm it pins every teleframe config key — quote the mechanism.
   d. Does `src/Laravel/Http/Controllers/Dashboard/` contain an ops controller, and is any Blade view in src/Laravel/resources/ consuming /ops? Report yes/no with the search you ran.

BONUS (decides a sequencing question): in src/Teleframe/Backup/, find `VaultInterface` and count EVERY implementor in src/ AND in tests/ (class X implements VaultInterface, or a Fake in tests). Report the count and the file list — this decides how bad widening the interface for prune-retention is.

RETURN: a compact numbered list, one block per claim: VERDICT, file:line, verbatim quote, one sentence of consequence. No recommendations — verification only.

I'll verify each claim systematically, starting with the cheapest read-only checks.

Claim 1 grep returned nothing (exit 1). Let me confirm the files exist and read them.

Claim 1 files confirmed to exist; claim 2 registration sites found on HEAD. Reading the actual content now.

The awk mangled indentation; re-reading cleanly. Also checking the working-tree variant.

Listener order confirmed identical at HEAD and worktree. Now claims 3, 4, and the worktree tstore line.

Claim 3 confirmed. Now claim 4 and the /ops read model.

Claim 4 confirmed verbatim at the claimed lines. Now the /ops read model.

Need the `backlog` construction at :85-113. Reading it plus the security lane.

Now the anonymous-login gate body and the two default lines.

Now the `enabled` default line and any `bot_id`/`bot_username` validation.

No bot_id/bot_username guard visible. Verifying the consumers don't validate either, then claims 6c/6d and the bonus.

The registry is a flat key list — need to find what actually enforces coverage.

OpsController exists. Now the Blade-view question and the VaultInterface census.

8 implementors found. Verifying the census is complete and closing the bot_id validation question.

All six claims plus the bonus verified. No edits, no test runs, no DB, no CI. HEAD confirmed `1389863`, working tree was NOT clean (provider modified), so claim 2 was read both ways.

## 1. phpcent / HTTP timeout — CONFIRMED (no timeout is ever set)

`timeout -k 5 20 grep -rn "setTimeoutOption\|setConnectTimeoutOption\|timeout" src/Teleframe/Realtime/` → **exit 1, zero hits.**

The whole class, `src/Teleframe/Realtime/HttpCentrifugoBridge.php:16-19`:
```php
public function __construct(string $url, string $apikey = '', string $secret = '')
{
    $this->client = new Client($url, $apikey, $secret);
}
```
The only two things set are `$url`, `$apikey`, `$secret`. `publish()` at `:23` is `$this->client->publish($channel, $payload);` — no options argument. A repo-wide grep for timeout options hit only MTProto `StreamSocket`/`Client` socket timeouts and schema/RPC error *names*; `phpcent` appears at exactly two lines, both in `HttpCentrifugoBridge.php` (`:7`, `:10`).

Consequence: the Centrifugo publish runs on phpcent's library defaults, so a slow or hung Centrifugo instance is bounded by neither the bridge nor any caller.

## 2. Registration order at HEAD — CONFIRMED, and identical in the working tree

HEAD (`git show HEAD:src/Laravel/Providers/TeleframeServiceProvider.php`):
```
989:            $events->listen(UpdateStored::class, UpdateStoredHandler::class);
995:                $events->listen(UpdateStored::class, UpdateStoredCentrifugoListener::class);
1003:                $events->listen(UpdateStored::class, UpdateStoredTstoreListener::class);
```
HEAD `:994` and `:1001` are the two guards that make #2 and #3 conditional:
```php
if ((string) $this->app->make('config')->get('teleframe.realtime.url', '') !== '') {
if ((bool) $this->app->make('config')->get('teleframe.tstore.listen', false)
```
Working tree shifts all three by exactly +6 (`:995`, `:1001`, `:1009`). **Order does not differ.** The diff is confined to adding `ReindexSearchCommand` (import + `$commands` array entry) and one indentation fix at `:395`; the listener block is untouched.

Consequence: handler-then-realtime-then-tstore is fixed at HEAD, and any emit moved out of the transaction keeps this same order.

## 3. Dead-letter seam — CONFIRMED, at exactly the claimed lines

`src/Teleframe/Handler/UpdateDispatcher.php:152-175`:
```php
try {
    return $runner($update);
} catch (Throwable $e) {
    ...
    if ($this->deadLetter !== null) {
        ($this->deadLetter)($update, self::DEAD_LETTER_REASON, $e->getMessage());
    }

    throw $e;
}
```
`:167` is the comment `// Optional dead-letter seam: tag the entry with the failure`, `:171` is the call, `:174` is `throw $e;` — the rethrow, not `:173`. The comment states it outright at `:168-169`: *"Still rethrows — the seam is a tag, not a swallow."*

Consequence: the DL call fires **after** dispatch has already thrown and **before** the rethrow, and the tag is emitted unconditionally on every failure rather than only when a swallow is chosen — so half of "swallow-and-dead-letter" exists, but the swallow decision does not.

## 4. Post-transaction emit precedent — CONFIRMED at HEAD, verbatim

`src/Teleframe/Ingest/UpdateIngestor.php:443-446`:
```php
$root = DB::transaction(fn (): ?Model => $this->ingestImpl($payload, $accountId, $ctor));
if ($root !== null) {
    $this->events?->dispatch(new UpdateStored($root, $accountId));
}
```
`ingestBatch()` repeats it at `:474-476` — `foreach ($roots as $root) { $this->events?->dispatch(...) }` after `DB::transaction()` closes at `:472`. Docblock `:429` says *"after the write commits and UpdateStored has fired"*.

Consequence: the "move emit() out of the closure" pattern is already the shipped idiom for both ingest paths, in the same file, at HEAD.

## 5. /ops read model — CONFIRMED on all three

Real file is `src/Teleframe/Supervisor/OpsReadModel.php` (a second, unrelated `deadLetters()` lives at `src/Teleframe/Backfill/FetchQueue.php:180`).

`failingIngest()` `:149-174` — derived from a Redis **hash** (`StreamSchema::STRIKES_KEY`), keyed by entry id:
```php
$rows[] = [
    'entry_id' => (string) $entryId,
    'attempts' => $count,
    'failing' => true,
];
```
**No `account_id` key at all.**

`deadLetters()` `:183-211` — from the DL **stream** via `xrevrange`:
```php
'account_id' => (int) ($fields['account_id'] ?? 0),
```
Declared in the docblock `:181`: `@return list<array{id: string, reason: string, error: string, account_id: int, ts: int}>`.

`backlog()` is not a method — it is built inline at `:91-103` as `[STREAM => llen(STREAM), DL => llen(DL)]`, plus `STRIKES_KEY => $failingTotal` appended at `:101-103` only when the strikes hash read succeeded.

Consequence: only `deadLetters()` is account-scopable; `failingIngest()` rows carry no account identity at all, so a per-account view cannot filter them.

## 6a. Both defaults are false — CONFIRMED, twice each

`src/Laravel/config/passport.php:27`:
```php
'enabled' => (bool) env('TELEFRAME_PASSPORT_ENABLED', false),
```
`src/Laravel/config/passport.php:183`:
```php
'anonymous_login' => (bool) env('TELEFRAME_PASSPORT_ANONYMOUS_LOGIN', false),
```
And in the engine's own fallback defaults, `src/Teleframe/Passport/PassportConfig.php:394` `'enabled' => false,` and `:418` `'anonymous_login' => false,`. `enabled()` at `:64` reads `(bool) $this->config['enabled']`.

Consequence: both are false at the config file and in the engine's fallback, so an unconfigured host is inert on both switches.

## 6b. `bot_id`/`bot_username` validation — REFUTED (none exists at the gate)

The gate, `src/Teleframe/Passport/PassportAnonymousLoginService.php:171-182`, checks exactly three things:
```php
if (! $this->config->enabled()) {
if (! $this->config->anonymousLoginEnabled()) {
if (trim($sessionFingerprint) === '') {
```
and `chain()` `:256` re-checks only `! enabled() || ! anonymousLoginEnabled()`. The controller gate `PassportController.php:365-382` checks enabled, anonymous, and session fingerprint — nothing about bot identity.

`botId()` `PassportConfig.php:251-254` returns `(int) ($this->config['bot_id'] ?? 0)` and `botUsername()` `:257-260` returns `ltrim((string) ($this->config['bot_username'] ?? ''), '@')` — pure reads, no validation. Defaults are `'bot_id' => 0` (`:425`) and `'bot_username' => ''` (`:426`). Every call site only echoes them into a response: `PassportController.php:180`, `:192`, `:407`, `:408`, `:411`, and `:418-420` where an empty username degrades to `'telegram_url' => $config->botUsername() === '' ? null : ...`.

Consequence: with both switches on but no bot configured, the gate admits the flow and hands back `bot_id: 0` / `telegram_url: null` rather than refusing.

## 6c. Config-key registry — PARTLY: the mechanism is real but lives in a different file

`tests/Config/ConfigKeyRegistry.php` at `:144-162` is **not a test** — it is a hand-maintained `READ` array of key strings (e.g. `:147` `'teleframe.passport.bot_id',`), and the class is `final class ConfigKeyRegistry` with no `TestCase` and no test methods. Its docblock `:32-36` names the actual enforcement: *"The registry lists every leaf key of every file in src/Laravel/config/ ... A key that exists on disk but not here fails DeclaredKeyCoverageTest."*

The real mechanism is `tests/Config/DeclaredKeyCoverageTest.php:26-46`, a bidirectional set diff:
```php
$unclassified = array_values(array_diff(
    ConfigKeyRegistry::declaredKeys(),
    array_keys($classified),
    $rows,
));
self::assertSame([], $unclassified, ...
```
plus the reverse at `:52-66` (`test_no_classified_key_has_vanished_from_the_config_files`) and a hard count pin at `:157`, `self::assertCount(168, ConfigKeyRegistry::declaredKeys());`.

Consequence: coverage is genuinely pinned in both directions, but the pinned count of 168 means any new config key breaks this test until the registry is updated in the same change.

## 6d. Ops controller and Blade consumer — BOTH YES

`OpsController.php` exists (`public function show(): JsonResponse` at `:29`), routed at `DashboardRoutes.php:103`:
```php
$router->get('ops', [OpsController::class, 'show'])->name('teleframe.ops.index');
```
A Blade view **does** consume it — `src/Laravel/resources/views/dashboard.blade.php:246`:
```javascript
const data = await api('ops');
```
feeding `#ops-summary`, `#ops-procs`, `#ops-failed`. That is the only view of the three (`dashboard.blade.php`, `passport.blade.php`, `tg.blade.php`).

Consequence: `/ops` is already user-reachable through the dashboard Blade, so any change to `OpsReadModel`'s row shapes is a live-render change, not a dormant read model.

## BONUS. `VaultInterface` implementors — 8 total (3 in src, 5 in tests)

Interface: `src/Teleframe/Backup/VaultInterface.php:14`.

In `src/` (3):
- `src/Laravel/Store/S3DurableVault.php:112` — `final class S3DurableVault implements VaultInterface`
- `src/Teleframe/Backup/TelegramVault.php:43` — `final class TelegramVault implements VaultInterface`
- `src/Teleframe/Backup/InMemoryVault.php:18` — `final class InMemoryVault implements VaultInterface`

In `tests/` (5):
- `tests/Backup/PrunerTest.php:180` — `final class SeedableVault implements VaultInterface`
- `tests/Backup/BackupStalenessTest.php:83` — `return new class($manifest, $chunks, $entries) implements VaultInterface` (anonymous class)
- `tests/Backup/VerifierTest.php:252` — `final class SelectiveVault implements VaultInterface`
- `tests/Backup/RestorerTest.php:152` — `final class CorruptingVault implements VaultInterface`
- `tests/Console/BackupCommandTest.php:310` — `final class HalfMissingVault implements VaultInterface`

A completeness sweep over all 79 `VaultInterface` mentions found no other implementor — every remaining hit is a type hint, a factory return, or the interface's own declaration.

Consequence: widening the interface touches **8** classes, 5 of them test fakes including one anonymous class — and the test fakes are the cheaper half, so the real cost is the 3 production implementors across two different packages (`Teleframe\Backup` and `Teleframe\Laravel\Store`).
