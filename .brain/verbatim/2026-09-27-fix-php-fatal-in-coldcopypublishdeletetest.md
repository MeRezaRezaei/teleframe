You are fixing a fatal error in ONE test file in the PHP repo /home/me/Documents/projects/teleframe (branch main; other agents work in the SAME worktree concurrently).

## YOU OWN EXACTLY ONE FILE
`tests/Store/ColdCopyPublishDeleteTest.php`

Do NOT edit any other file. Do NOT edit anything under `src/`. If you believe `src/` has a bug, STOP and report it in your final message instead of changing it.

## HARD RULES (from the repo's AGENTS.md)
- Zero `preg_*` in `src/` (and by house style, avoid regex in tests too).
- One test class per file.
- DO NOT run the full `vendor/bin/phpunit` or `composer verify` locally. Long runs go to GitLab CI. Run ONLY your own file.
- DO NOT `git commit`. DO NOT `git push`. DO NOT `git add`. Leave changes in the working tree.
- EVERY command must carry a real timeout: `timeout -k 5 <secs> <cmd>`. Exit 124 is a reported failure, not a silent retry.

## THE PROBLEM
`vendor/bin/phpunit tests/Store/ColdCopyPublishDeleteTest.php` currently dies with:

```
Fatal error: Premature end of PHP process when running
MeRezaRezaei\Teleframe\Tests\Store\ColdCopyPublishDeleteTest::test_the_cold_branch_is_decided_by_the_injected_tier_and_not_by_the_wire.
```

Cause: that test declares an anonymous class `new class implements RemoteTierContract { ... }` (around line 167) that implements only `manifestFor()`, `mediaFor()` and `listObjects()`. The interface `src/Teleframe/Store/RemoteTierContract.php` has just gained a FOURTH method:

```php
/**
 * The media at $msgId together with the sha256 of the bytes Telegram holds for
 * it RIGHT NOW ... one bounded history walk plus a FULL download of the document.
 * @return array{row: array<string, mixed>, content_sha256: string}|null
 */
public function durableMediaFor(TelegramStoreChannel $channel, int $msgId): ?array;
```

An anonymous class that does not implement it is a fatal error (the class is abstract-incomplete), which is what kills the process.

## YOUR JOB
1. Add a `durableMediaFor(TelegramStoreChannel $channel, int $msgId): ?array` implementation to that anonymous class. Make it consistent with the sibling `mediaFor()` stub in the same class: increment a counter, and return `null` (this stub is for the read/publish seam, and nothing in this test exercises the reclaim path) — or return a shape consistent with `mediaFor()`'s row if you judge that better. Say which you chose and why.
2. If the test counts calls on the stub, add a matching counter property in the same style as the existing ones (`manifestCalls`, `mediaCalls`, `listCalls`) only if you actually assert on it; do not add an unused counter.
3. Check the WHOLE file for any other place that assumes the `RemoteTierContract` surface (imports, docblocks that enumerate the interface's methods) and update the prose so it stays truthful — the file's class docblock explicitly narrates which parts are real and which are stubbed.
4. Then run the file and make sure the WHOLE file is green, not just the previously fatal test.

## VERIFY
```
cd /home/me/Documents/projects/teleframe && timeout 300 vendor/bin/phpunit tests/Store/ColdCopyPublishDeleteTest.php --no-coverage
```
Then `timeout 30 php -l tests/Store/ColdCopyPublishDeleteTest.php`.

Also confirm nothing else in `tests/Store/` declares a class implementing `RemoteTierContract` that would now fatal, by running (read-only) and reporting which files those are:
```
cd /home/me/Documents/projects/teleframe && timeout 60 grep -rn "implements RemoteTierContract" tests/
```
Do NOT fix any other file — just report the list, because other agents own those files.

## REPORT BACK
- What you changed and why.
- The final green output of your file.
- The list of any other files declaring `implements RemoteTierContract` (read-only finding).

I'll start by reading the test file and the interface.

Now let me check whether `durableMediaFor` is touched by the paths this test exercises, and scan for other implementers.

Confirmed: `durableMediaFor()` is reached only from `reclaimLocal()` (src/Teleframe/Store/StoreService.php:664,720) — the reclaim path, which this test never touches. Let me reproduce the fatal first.

Reproduced. Now the fix — `durableMediaFor()` returns `null` (the loud refusal), with a counter I do assert on, so it also proves the publish path never quietly detoured into the reclaim/verify path.

Now the assertion and the prose:

Done.

## What I changed (only `tests/Store/ColdCopyPublishDeleteTest.php`)

1. **`durableMediaFor(): ?array` on the anonymous stub** (now at line ~205) — returns `null`, with a comment explaining why. **Why `null` and not a `mediaFor()`-shaped row:** the return shape is `array{row, content_sha256}`, and `content_sha256` can only be produced by a full download of the document, which a stub cannot do. Handing the reclaim path a row without a real hash is precisely the false-green the interface docblock says the split exists to kill (`src/Teleframe/Store/RemoteTierContract.php:58-79`). `null` is the interface's own loud refusal. I verified the call sites: `durableMediaFor()` is reached only from `reclaimLocal()` (`src/Teleframe/Store/StoreService.php:664,720`), and this file never exercises that path.

2. **A `$durableCalls` counter — because I assert on it**, not decoratively. Added `self::assertSame(0, $stub->durableCalls, 'a publish is a read, and a read never buys a content hash')` beside the existing `manifestCalls === 0` assertion. That extends the test's own stated purpose ("the seam, asserted as a seam"): it now also pins that publishing never quietly detoured through the content/reclaim path. Had the new method stayed uncounted, the counter would have been unused state and I would not have added it.

3. **Prose** — the class docblock's "TWO SEAMS" bullet now narrates the full four-method surface: three answered by the stub, `durableMediaFor()` refused, and the fact that every *other* test in the file uses the shipped `TelegramTier` against the fake wire rather than the stub. The anonymous class and its methods had no docblocks enumerating the interface, so no other prose was stale.

## Verification

```
$ timeout -k 5 300 vendor/bin/phpunit tests/Store/ColdCopyPublishDeleteTest.php --no-coverage
.......                                                             7 / 7 (100%)
Time: 00:00.010, Memory: 32.50 MB
OK (7 tests, 27 assertions)        EXIT=0

$ timeout 30 php -l tests/Store/ColdCopyPublishDeleteTest.php
No syntax errors detected          LINT_EXIT=0
```

Whole file green — all 7 tests, not just the previously fatal one.

## Read-only finding: other `RemoteTierContract` implementers

```
$ grep -rn "implements RemoteTierContract" tests/
tests/Store/ColdCopyPublishDeleteTest.php:172:  $stub = new class implements RemoteTierContract
```

**None.** My file was the only one in `tests/` — and the only other implementer anywhere in the repo is the shipped `src/Teleframe/Store/TelegramTier.php:74`, which already implements the fourth method. So no other file fatals from this change and there is nothing for me to report as blocked.

Left unstaged in the working tree as instructed — no `git add`, no commit, no push; `git status --porcelain` shows only ` M tests/Store/ColdCopyPublishDeleteTest.php`. I made no changes under `src/`, and found no `src/` bug to report.
