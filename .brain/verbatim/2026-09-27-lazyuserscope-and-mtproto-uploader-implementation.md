You are writing TWO new classes plus ONE new test file in the PHP repo /home/me/Documents/projects/teleframe (branch main). OTHER AGENTS ARE WORKING IN THE SAME WORKTREE CONCURRENTLY — touch ONLY the four files named below. Do not edit any other file. Do NOT run git commit or git push.

## MANDATORY repo rules (read /home/me/Documents/projects/teleframe/AGENTS.md first)
- ZERO `preg_*` anywhere in `src/`. Do not use regex.
- Every bash command MUST be bounded: `timeout -k 5 <secs> <cmd>`. Exit 124 is a named failure you report, never a silent retry loop.
- NEVER run the full `vendor/bin/phpunit` and NEVER run `composer verify` — long runs go to CI, not your terminal. Only run the SHORT focused suites named below.
- Modules stay plain-PHP constructible: the constructor must not touch a container, network, clock, filesystem session, or credential.
- Never log or echo a credential value; no session string anywhere.
- No comments explaining what code obviously does. Docblocks explaining WHY are the house style here (look at src/Teleframe/Notify/UserScopeTransport.php for the exact tone/length convention — match it).

## Files you own (create these, and only these)
1. `src/Teleframe/Notify/LazyUserScope.php`
2. `src/Teleframe/Notify/MtProtoDocumentUploader.php`
3. `tests/Notify/ScopeSeamTest.php`  (ONE test class per file — this name, it holds the tests for BOTH new classes)
4. `tests/Notify/FakeScopeDialer.php`  (a test double, see spec below)

## Shared conventions
Namespace `MeRezaRezaei\Teleframe\Notify` for src, `MeRezaRezaei\Teleframe\Tests\Notify` for tests. `declare(strict_types=1);`. PHP 8.2+. Read `src/Teleframe/Notify/UserScopeTransport.php` and `tests/Notify/FakeUserScope.php` FIRST and match their style exactly (docblock voice, constructor promotion, comment density).

## FILE 1 — `LazyUserScope`
Purpose: the shared, lazy, memoized MTProto USER-account scope holder for the notify module's user-scope sender seams. It exists so that two seams (peer resolution, document upload) share ONE scope resolution instead of each dialling their own.

Exact public surface (do not add or rename anything):
```php
public function __construct(callable $scopeResolver, private readonly ?LoggerInterface $logger = null) {}
public function scope(): object          // resolves on FIRST use, memoizes; throws NotifyException if the resolver is absent/throws/returns a non-object or an object without call(string, array)
public function resolved(): bool        // false straight after construction — the never-dial-at-construction proof, assertable
public function resolutions(): int      // how many times the underlying resolver actually ran (1 after first use, stays 1)
```
- The ctor takes a `callable(): object` resolver and stores it. It MUST NOT invoke it.
- `scope()` must throw `MeRezaRezaei\Teleframe\Notify\NotifyException` (read that class) with a message that contains the phrase `no MTProto user scope bound` when the resolver throws or returns a non-object, and a message containing `does not expose call(string, array)` when the resolved object has no `call` method. Both must be LOUD refusals, never a silent no-op — the notify module's purpose is that a lost alert reaches a human.
- Log at `error` and ALWAYS rethrow when the resolution fails, if a logger is given. Never swallow.

## FILE 2 — `MtProtoDocumentUploader`
Purpose: the PRODUCTION `uploader` seam for the MTProto user-scope notify sender. `UserScopeTransport` declares `callable(string $path, string $mime, string $name): array` returning an InputMedia, and throws when it is absent because "the rendered report would be lost". This class makes it real over `upload.saveFilePart` / `upload.saveBigFilePart`, and this repo ALREADY has the proven part-math in `src/Teleframe/Backup/TelegramVault.php` — READ `uploadBytes()` there (around line 582) and MIRROR IT. Do not edit TelegramVault.

Exact public surface:
```php
public const PART_SIZE = 524288;            // 512 KiB, same as TelegramVault
public const BIG_FILE_THRESHOLD = 10485760; // 10 MB, same as TelegramVault
public function __construct(private readonly LazyUserScope $scope, private readonly ?LoggerInterface $logger = null) {}
public function __invoke(string $path, string $mime, string $name): array
```
`__invoke` must:
1. Refuse LOUDLY with `NotifyException` (never a silent no-op) when: the file does not exist, is not readable, is not a regular file, or is empty. Each message must name the path and the reason.
2. Read the bytes, then run the TelegramVault part loop: `file_id = random_int(1, PHP_INT_MAX)`, `totalParts = max(1, (int) ceil(strlen($bytes) / self::PART_SIZE))`, `isBig = strlen($bytes) > self::BIG_FILE_THRESHOLD`, and per part call `$scope->scope()->call('upload.saveFilePart'|'upload.saveBigFilePart', $params)` with the same param keys TelegramVault uses (`file_id`, `file_part`, `bytes`, plus `total_parts` on the big path — read TelegramVault and match its keys exactly, including the `file_total_parts` vs `total_parts` question: use whatever `upload.saveBigFilePart#de7b673d` in src/Core/MTProto/TL/TLRegistry.php declares, which is `file_total_parts`).
3. Return the `inputMediaUploadedDocument` array: `['_', 'file', 'mime_type', 'attributes']` where `file` is the `inputFile` array (`['_','id','parts','name','md5_checksum']`) from the loop, `mime_type` is the given mime, and `attributes` is `[['_' => 'documentAttributeFilename', 'file_name' => $name]]`. Verify the `inputMediaUploadedDocument#37c9330` constructor in `src/Core/MTProto/TL/TLRegistry.php` (search for it) to confirm the field names you are emitting are real — `file`, `thumb` (optional), `mime_type`, `attributes`, `stickers` (optional).
4. Never construct a scope at construction time, and never upload until `__invoke` runs. Log at `error` and ALWAYS rethrow on a failed part upload.

## FILE 3 — `tests/Notify/FakeScopeDialer.php`
A small recording test double in `MeRezaRezaei\Teleframe\Tests\Notify`, modelled on the EXISTING `tests/Notify/FakeUserScope.php` (read it, match it). It needs:
- `public array $calls = []` recording `['method' => string, 'params' => array]`
- `public int $resolutions = 0`
- `public function resolver(): \Closure` returning a closure that increments `resolutions` and returns `$this`
- `public function call(string $method, array $params = []): array` recording then returning a queued reply (`replyWith(array $reply): self`) or a default
- `public function failWith(\Throwable $t, int $count = 1): self` arming the next N calls to throw
- `public function methods(): array` and `public function onlyParams(): array`
Keep it PLAIN PHP. It is NOT a `UserAccountScope` and does not need to be. It must expose `call(string, array): array` so `LazyUserScope` accepts it.

## FILE 4 — `tests/Notify/ScopeSeamTest.php`
One PHPUnit test class extending `PHPUnit\Framework\TestCase` (NOT Testbench — these are plain-PHP unit tests). Cover, at minimum, and assert each by name:
1. `LazyUserScope` does not invoke the resolver at construction (`resolved()` false, `resolutions()` 0).
2. It resolves lazily once and memoizes (`resolutions()` stays 1 across two `scope()` calls).
3. A resolver that throws → `NotifyException` containing `no MTProto user scope bound`.
4. A resolver returning a non-object → `NotifyException` containing `not an object`.
5. A resolved object without `call()` → `NotifyException` containing `does not expose call(string, array)`.
6. The uploader does not touch the scope at construction.
7. A missing file → `NotifyException` naming the path, and NO calls dialled (`assertSame([], $dialer->calls)`).
8. A small file → exactly ONE `upload.saveFilePart` with the right `file_id`/`file_part`/`bytes`, and the returned media is an `inputMediaUploadedDocument` with the right `mime_type` and a `documentAttributeFilename` attribute carrying the given name.
9. A file just over `BIG_FILE_THRESHOLD` → uses `upload.saveBigFilePart` with the declared `file_total_parts` key, never `upload.saveFilePart`.
10. An empty file → `NotifyException`, no calls.
11. A failed part upload propagates (armed `failWith`) and is NOT swallowed.
Write real assertions with messages explaining the invariant. Do not weaken or delete any existing test file.

## VERIFICATION you must run and report the output of
```
cd /home/me/Documents/projects/teleframe
timeout 60 php -l src/Teleframe/Notify/LazyUserScope.php
timeout 60 php -l src/Teleframe/Notify/MtProtoDocumentUploader.php
timeout 60 php -l tests/Notify/FakeScopeDialer.php
timeout 60 php -l tests/Notify/ScopeSeamTest.php
timeout 180 vendor/bin/phpunit tests/Notify/ScopeSeamTest.php
timeout 180 vendor/bin/phpstan analyse --level=5 src/Teleframe/Notify/LazyUserScope.php src/Teleframe/Notify/MtProtoDocumentUploader.php
timeout 60 grep -rn 'preg_' src/Teleframe/Notify/LazyUserScope.php src/Teleframe/Notify/MtProtoDocumentUploader.php   # must print nothing
```
If phpstan or phpunit is red, FIX YOUR OWN CODE (never loosen a check, never edit phpunit.xml.dist, never edit another agent's file). Do NOT run the full suite.

## Report back, concisely
The exact commands run with their exit codes and the final lines of output, plus: the class/method inventory you shipped, and any honest limit you know (e.g. that no live Telegram session has ever exercised this upload path).

I'll start by reading the required context files.

Now writing the four files.

All green. `DialogPeerResolver.php` is another agent's file — untouched.

## Verification

| Command | Exit | Final output |
| --- | --- | --- |
| `timeout 60 php -l src/Teleframe/Notify/LazyUserScope.php` | 0 | No syntax errors detected |
| `timeout 60 php -l src/Teleframe/Notify/MtProtoDocumentUploader.php` | 0 | No syntax errors detected |
| `timeout 60 php -l tests/Notify/FakeScopeDialer.php` | 0 | No syntax errors detected |
| `timeout 60 php -l tests/Notify/ScopeSeamTest.php` | 0 | No syntax errors detected |
| `timeout 180 vendor/bin/phpunit tests/Notify/ScopeSeamTest.php` | 0 | `OK (14 tests, 116 assertions)` |
| `timeout 180 vendor/bin/phpstan analyse --level=5 …` | 0 | `[OK] No errors` |
| `timeout 60 grep -rn 'preg_' …` | 1 | (no matches — as required) |

Full suite / `composer verify` not run, per instructions.

## Shipped

`src/Teleframe/Notify/LazyUserScope.php` — `__construct(?callable, ?LoggerInterface)`, `scope()`, `resolved()`, `resolutions()`, private `resolve()`.
`src/Teleframe/Notify/MtProtoDocumentUploader.php` — consts `PART_SIZE`/`BIG_FILE_THRESHOLD`, `__construct(LazyUserScope, ?LoggerInterface)`, `__invoke()`, private `read()`/`sendPart()`.
`tests/Notify/FakeScopeDialer.php` — `$calls`, `$resolutions`, `resolver()`, `call()`, `failWith()`, `replyWith()`, `methods()`, `onlyParams()`.
`tests/Notify/ScopeSeamTest.php` — 14 tests: laziness, memoization, unbound/throwing/non-object/no-`call` refusals, uploader-never-dials-at-construction, missing file, directory, empty file, small-file part math + media shape, big-file `file_total_parts` (21 parts, byte-total verified), shared-scope-across-two-uploads, failure not swallowed.

## Decisions and honest limits

- **Signature widening (deliberate):** `LazyUserScope::__construct` takes `?callable $scopeResolver = null`, not a required non-null `callable`. The spec required both "exact surface `callable $scopeResolver`" and "throws when the resolver is absent" — a non-nullable required param makes *absent* unrepresentable. Nullable-first satisfies both readings; name and position unchanged.
- **Key divergence from `TelegramVault`, per your instruction:** it sends `total_parts`; I send `file_total_parts`, which is what `upload.saveBigFilePart#de7b673d` declares in `TLRegistry.php:135`. `TelegramVault` left untouched, and the divergence is documented in the uploader's class docblock — that older key is worth a separate look, but it is not my file.
- **Limits:** nothing here has ever run against a live Telegram user session; the wire shapes are asserted against the TL registry's declarations, which is the strongest offline evidence available. The 10 MB big-file test writes ~10 MB to `sys_get_temp_dir()` per run. No live gate, no session string, no credential anywhere.
