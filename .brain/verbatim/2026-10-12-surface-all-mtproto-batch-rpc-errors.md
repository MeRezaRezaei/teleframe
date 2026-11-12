You are a FIX lane in the PHP/Laravel package repo /home/me/Documents/projects/teleframe (teleframe: MTProto/Telegram mirror library). You fix ONE defect in the RAW MTPROTO WIRE layer.

## YOU OWN EXACTLY THIS AREA — touch nothing else
- `src/Core/MTProto/Connection/EncryptedConnection.php`
- tests under `tests/Core/` (new test file is fine)

A SHARED WORKTREE has ~5 other concurrent agents on other subsystems (`src/Teleframe/Notify`, `src/Teleframe/Passport`, `src/Teleframe/App`, `src/Teleframe/Backup`, `src/Laravel/Console`). NEVER `git add -A`, `git commit`, `git stash`, `git checkout`/`git restore`. Scratch files in `/tmp` only.

## THE DEFECT (diagnostic data-loss / silent-wrong)
**In a batch call, every per-item `rpc_error` is collected but only the FIRST is ever surfaced. Errors 2..N vanish with no trace.**

`src/Core/MTProto/Connection/EncryptedConnection.php:585-593` accumulates into `$errors[]`, but only `$errors[0]` is thrown at `:591` (and again referenced at `:707`). It was verified that `$errors` has EXACTLY ONE read site.

Consequence: a batch with two failing items reports ONE. The second failure is dropped with no log, no exception, no return value — the caller cannot know it happened. This is the same silent-loss shape the project has repeatedly paid to remove elsewhere; it survived because no test covers it.

## THE FIX
Before throwing, surface the remaining errors. Prefer a `debug`-level log of `array_slice($errors, 1)` carrying method + code + message for each, so nothing is lost while the primary exception semantics stay unchanged.

**Then check whether a BETTER fix is warranted and argue for it:** the class already has a logger seam (the package logs through PSR-3, and each transport class accepts an optional logger). If a logger is available on the class, log through it; if not, keep it dependency-free. Report which you chose and why.

**Critically: do NOT change the existing throw semantics.** `receiveBatchResults` draining every sibling and throwing `$errors[0]` as a typed `TelegramException` is correct and load-bearing — one failing item must still fail the whole batch loudly, and an `rpc_error` must never be smuggled through as a result. Preserve that. Your change is purely "do not lose the other errors".

## VERIFIED CONTEXT — do NOT "fix" these, they are correct
- Batch does NOT silently drop results: `Client.php:483-489` rethrows without evicting, and the error branch returns BEFORE `$results[$key]` is written (`:697-715`). No `false`/`0`/`null` coercion of failure anywhere.
- `assertEncodable` does not block the client's own handshake: internal wrapping uses `TLEncoder::encodeObject('initConnection', ...)` and `TLRegistry::id('invokeWithLayer')` (`EncryptedConnection.php:170-174`), never `call('invokeWithLayer')`.
- The 227-wire vs 229-catalogue layer gap is INTENTIONAL and triple-pinned, including `MirrorLayerLabelTest.php:53-57` `assertNotSame(...)`. Never reconcile them.

## Tests (falsifiable — must FAIL if you revert)
1. A batch where TWO items fail asserts that the thrown exception is the FIRST error (existing semantics preserved) AND that the SECOND error is now observable (logged / attached / retained).
2. A NEGATIVE CONTROL: revert your change, the assertion in (1) about the second error goes red.
3. A single-failure batch behaves EXACTLY as before (no behaviour change).

## Hard rules
- ZERO regex — `preg_*()` is banned in `src/Core/**` (phpstan `disallowedFunctionCalls`). The tokenizer must stay `strtr()`/`explode()`-based.
- Do NOT hand-edit generated artifacts.
- Bound EVERY command with `timeout -k 5 <secs>` (10-200s). Do NOT run the full suite (~75 min).
- Do not claim a measurement you did not take.

## Gates you must run and report verbatim
- `php -l` on every file you touched
- `grep -c "preg_"` on each touched src file must be 0
- `timeout -k 5 150 php vendor/bin/phpstan analyse <your touched src files> --level=5 --no-progress` — clean
- `timeout -k 5 200 php vendor/bin/phpunit tests/Core` — green INCLUDING your new tests
- `timeout -k 5 90 php bin/standalone-smoke.php` — exit 0

## Return
(1) The change + file:line; (2) whether you used a logger seam or a dependency-free route, and why; (3) each test with its assertion; (4) the NEGATIVE CONTROL, quoted; (5) every command with exit code; (6) anything UNDETERMINED. Confirm you did NOT commit and did NOT touch files outside your list.

I'll start by examining the defect site and surrounding code.

The class has a logger seam (`$this->logger`, line 99, `setLogger` at 112). Let me read the defect region.

Confirmed: `$errors` has exactly one read site (line 591), and `$this->logger->debug(...)` with structured context is already the established pattern at 643/662/677. Let me inspect the exception type to know what to log.

`absorbBatchBody`/`receiveBatchResults` are file-local (no subclass overrides), so signatures are free. Let me check the exception class hierarchy before deciding the design.

Key finding to verify: PHP's `Exception::$previous` has no public setter. Let me confirm, and survey existing test harness + logging conventions.

`$previous` is private with no setter — chaining post-construction is impossible, confirming the logger seam is the only viable route. Now the test harness.

`ArrayLogger` test support exists — ideal for the assertion. Let me read the harness in detail.

This delegated task was interrupted before completion and is now being resumed. Re-read the original task from the earlier messages in this session, assess what has already been done (partial work may exist on disk), continue from where it stopped, and finish the ORIGINAL task. Do not take on any new work beyond that original scope.
Context on why the run was interrupted / resumed: the parent chat turn was interrupted (operator STOP) and the cancellation cascaded to this delegated lane mid-fix

`DcMigrationException extends TelegramException`, **not** `RpcErrorException` — so deriving fields via `instanceof` would lose method/code for MIGRATE errors (a common batch failure). I'll capture context at the wire source instead. No edits on disk yet; implementing now.

Now the throw site — logging siblings without touching the throw:

Expected — now `absorbBatchBody`'s signature and the new method:

Now capture the wire facts at the source, where the raw `rpc_error` fields are still in scope:

Now add the new method after `absorbBatchBody`:

Src is clean (`preg_`=0, `throw $errors[0];` intact at :594). Now the test file:

Now run the new tests:

All 4 pass. Now the **NEGATIVE CONTROL** — back up, revert the fix, confirm it goes red, restore:

Negative control confirmed — precisely the two tests asserting on the second error went red, while the two no-behaviour-change tests stayed green. Restoring:

Restored byte-identical. Now the full gate run:

430 tests green (including my 4). Final gates:

All other modified files belong to the concurrent lanes. Confirming my diff is confined to my two files:

All gates green. Here is the report.

## 1. The change + file:line

`src/Core/MTProto/Connection/EncryptedConnection.php` (+65/−8, one file):

| Site | Change |
|---|---|
| `:550` | `$errorContexts = []` added in `receiveBatchResults()` |
| `:571`, `:582` | both `absorbBatchBody(...)` call sites thread `$errorContexts` through |
| **`:592`** | `$this->logSuppressedBatchErrors($errors, $errorContexts);` added **immediately before** the throw |
| **`:594`** | `throw $errors[0];` — **byte-identical, untouched** (verified by `git diff`, no `-`/`+` on that line) |
| `:634` | new by-ref `array $errorContexts` param on `absorbBatchBody()` (file-local; no subclass overrides it) |
| `:705–724` | `$errorCode`/`$errorMessage` hoisted; `$errorContexts[] = ['method','code','message']` captured at the wire source; `RpcExceptionResolver::resolve()` call rewritten to reuse the hoisted vars — **same args, same order** |
| `:734–774` | new `logSuppressedBatchErrors()` — early-returns when `count($errors) < 2`, else one `debug` record per error in `array_slice($errors, 1)` |

New file `tests/Core/Wire/BatchSuppressedRpcErrorLoggingTest.php` (4 tests, 38 assertions).

## 2. Logger seam vs dependency-free — and the better fix I rejected

**I used the class's existing PSR-3 logger** (`$this->logger`, already defaulted to `NullLogger` at `:107`, already used with the same `kind`-style context at `:643/:662/:677` and the same `debug` level at `:433`). Channel `teleframe.mtproto.connection.batch.rpc_error`, matching the file's dotted convention. Zero new dependencies.

**I checked the better fix — attaching to the exception — and it is not achievable.** Measured, not recalled:

```
previous visibility: private
setPrevious exists: false
```

`Exception::$previous` is private with no setter, so siblings cannot be chained onto the thrown object after construction. The only alternative is re-wrapping into a fresh exception, which **would destroy the typed class** (`FloodWaitException`, `DcMigrationException`, …) that callers branch on — i.e. it would violate your "do not change throw semantics" constraint. Rejected.

**A design detail worth flagging:** I capture method+code at the wire source into a parallel `$errorContexts` array rather than reading them off the exception via `instanceof RpcErrorException`, because `DcMigrationException extends TelegramException` — it is *not* an `RpcErrorException` (verified across all 9 exception classes). An instanceof read at the throw site would silently lose method and code for every MIGRATE error. Test 1 deliberately makes the *second* error a `USER_MIGRATE_4` to pin that.

## 3. Tests and their assertions

| Test | Asserts |
|---|---|
`test_two_failing_items_throw_the_first_and_log_the_second` | thrown is `RpcErrorException` containing `QUERY_TOO_LOUD` + `help.getConfig`, code `400`, and **not** `USER_MIGRATE_4`; **plus** exactly1 debug record on `…batch.rpc_error` with `method=help.getNearestDc`, `code=303`, `message=USER_MIGRATE_4`, `suppressed_index=2`, `batch_error_count=2`, `thrown_index=1`
`test_three_failing_items_log_every_error_after_the_first` | first still thrown (code 400); **2** records, indexes 2 and 3, each carrying its own method — across three different resolved types (RpcError / FloodWait / DcMigration), proving hierarchy-independence
`test_single_failing_item_behaves_exactly_as_before` | same exception, same message/method/code; **zero** new log records
`test_mixed_batch_with_one_failure_still_throws_and_logs_nothing_extra` | one failure among successes still throws (an `rpc_error` is never smuggled through as a result); zero new records

## 4. Negative control (quoted)

Reverted only the `:592` call (commented out), tests unchanged:

```
..FF.. →  FAILURES!
1) …::test_two_failing_items_throw_the_first_and_log_the_second
   exactly one suppressed error for a two-failure batch
   Failed asserting that actual size 0 matches expected size 1.
2) …::test_three_failing_items_log_every_error_after_the_first
   both non-first errors are surfaced
   Failed asserting that actual size 0 matches expected size 2.
Tests: 4, Assertions: 20, Failures: 2.
```

Exit 1. Precisely the two second-error assertions went red; the two no-behaviour-change tests stayed green — proving both falsifiability **and** that the single-failure semantics are independent of the fix. Restored afterwards and verified byte-identical by md5 (`0ab1c0e1f56b64211583cff0ac449858` before and after).

## 5. Commands and exit codes

| Command | Exit |
|---|---|
`php -l src/Core/MTProto/Connection/EncryptedConnection.php` | 0 |
`php -l tests/Core/Wire/BatchSuppressedRpcErrorLoggingTest.php` | 0 |
`grep -c 'preg_'` on **both** files | **0** and **0** |
`phpstan analyse src/Core/MTProto/Connection/EncryptedConnection.php --level=5 --no-progress` | **0** — `[OK] No errors` |
`phpunit tests/Core` | **0** — `OK (430 tests, 8265 assertions)` |
`php bin/standalone-smoke.php` | **0** |
`phpunit tests/Core/Wire/BatchSuppressedRpcErrorLoggingTest.php` | 0 (4 tests, 38 assertions) |
negative control (reverted) | **1** (2 failures) |

## 6. UNDETERMINED

- **Under the default `NullLogger`, errors 2..N are still not observable** — the loss is now a silent *log gap* rather than a total loss, but a default-configured install still sees only the first error. A durable fix needs a `suppressed` array on the exception classes in `src/Core/Exceptions/Rpc/`, which is outside my owned area; I did not touch it. Flagging, not doing.
- I did not run the full suite (~75 min) or `tests/Pg`/`tests/MySql` per your constraint, so I make no claim about them.
- The new channel name `teleframe.mtproto.connection.batch.rpc_error` is my choice, matching the existing dotted convention; if the project has a canonical channel registry elsewhere I did not consult it.

**No commit was made** (I ran only `git status`/`git diff`; never `add`/`commit`/`stash`/`checkout`/`restore`). Scratch work was confined to `/tmp/opencode/tf-negctl/`. `git status` confirms my footprint is exactly two paths: `M src/Core/MTProto/Connection/EncryptedConnection.php` and `?? tests/Core/Wire/BatchSuppressedRpcErrorLoggingTest.php`. Every other modified file in that listing belongs to the concurrent Notify/Passport/App/Backup/Console/Store lanes and I did not touch them.
