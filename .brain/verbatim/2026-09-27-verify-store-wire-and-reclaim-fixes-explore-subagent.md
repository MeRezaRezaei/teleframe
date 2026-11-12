READ-ONLY verification task in the PHP repo /home/me/Documents/projects/teleframe (git branch main). HARD RULES: do NOT edit any file, do NOT run any git write command (no add/commit/checkout/reset/stash), do NOT commit. Wrap EVERY bash command in `timeout -k 5 <secs> <cmd>`. Never run the full `vendor/bin/phpunit` or `composer verify` — only short focused suites with a file path filter if you run tests at all. Prefer static reading.

FIVE store/wire fixes to verify. The wire-encoder mechanism questions (items 9 and 10) are the most important — get exact file:line and verbatim quotes from the PRODUCTION code.

## Item 8: commit eb623778 "fix(store): reclaim proved a DOCUMENT was addressable, not that the BYTES were it"
Run `timeout -k 5 30 git show --stat eb623778` and read the message in full.
1. **Enumerate the FIVE fail-opens** the commit message names, with the file:line in the CURRENT tree where each is now closed (or, for TOCTOU, where it is narrowed). The five are: (1) a different hash than the file being deleted; (2) a stale remote; (3) an attacker-authored row; (4) a caller-supplied row; (5) TOCTOU.
2. **Which FOUR are closed?** For each of the four, quote the refusal token / guard code in `src/Teleframe/Store/StoreService.php` (and `ReclaimOutcome.php` for the tokens) with file:line. Look for refusal tokens like `remote-document-gone`, `reference-drift`, `no-content-proof`, `content-mismatch`, `REASON_CONTENT_CHANGED`.
3. **⚠️ THE RESIDUAL TOCTOU — most important.** State EXACTLY what remains: a swap INSIDE the deleter cannot be closed in the store. The claim is it is "narrowed", and "closed at the seam" because the verified hash is passed to the deleter as a THIRD ARGUMENT, opt-in, nothing enforces it yet. Verify:
   - Find the third-argument signature on the deleter (function/method name, parameter, its type) — file:line.
   - Quote the call site in StoreService.php that passes it — file:line.
   - Quote the docblock/comment that says it is opt-in and unenforced — file:line. This quote is essential.
   - Quote the code that re-hashes immediately pre-unlink (the local-swap catch) — file:line.
   - State plainly: NARROWED or CLOSED? And what is the residual exposure in one sentence.
4. Is `REASON_CONTENT_CHANGED` covered by a test? The message says it is labelled UNTESTED because there is no seam between its two hashes. Verify that claim — grep for it in src/ and tests/ and report whether any test mutates/asserts it.
5. Which test files guard these? (tests/Store/ReclaimDurabilityAttackTest.php, tests/Store/StoreServiceReclaimTest.php, tests/Store/ColdCopyReclaimTest.php, tests/Store/ColdCopyConfigWiringTest.php.) Give the test class names and a couple of representative test method names that would fail if a guard were removed.
6. Was the `TelegramTier.php:42` claim "a local row is not attacker-writable" corrected? Quote the current docblock with file:line.

## Item 9: commit cab000e9 "fix(backup): every backup over 10 MB threw, on a key the schema does not declare"
Run `timeout -k 5 30 git show --stat cab000e9` and the diff.
1. Confirm the mechanism PRECISELY. Read `src/Teleframe/Backup/TelegramVault.php` around `uploadBytes()`. What key did it send (`total_parts`) vs what the constructor declares (`file_total_parts`)? Give file:line for the params array before and after.
2. Why does the schema not declare it? Read `src/Core/MTProto/TL/TLRegistry.php` and `src/Schema/schema/methods-mtproto.json` (grep for `file_total_parts` and `total_parts`). Report which sources declare `file_total_parts` and that NO source declares `total_parts` for that constructor. file:line each.
3. **⚠️ What does the wire encoder DO with an undeclared key — does it silently drop it, or throw?** Read `TLEncoder::encodeObject()` in `src/Core/MTProto/TL/` (find the file). Quote the loop that iterates the registry's fields and looks each up BY NAME. Prove that an unknown key in the input array is silently IGNORED (never validated) and the DECLARED-but-absent field is what throws. Give file:line for both the iterate-registry-fields loop and the `missing field` throw. This is the precise mechanism a Cycle-25 rule will rest on — quote it exactly.
4. Confirm the >10MB branch: which code path only sets the key for files over 10MB (look for a 10 * 1024 * 1024 style threshold)? file:line. Confirm that backups under 10MB never set it.
5. The test: tests/Backup/TelegramVaultUploadKeyTest.php. Confirm it reads TLRegistry at RUNTIME and round-trips through the real TLEncoder/TLDecoder (not literal-vs-literal). Quote the key assertion with file:line.

## Item 10: commit 442be577 "fix(store): the store channel's two core paths threw on every single call"
Run `git show --stat 442be577` and read the message in full plus the src/ diff.
1. NAME BOTH bugs precisely (the two constructor params that were wrong).
2. For EACH bug: is it LOUD (throws) or SILENT (degrades/wrong value/never fires)? Give the file:line of the fix in the current tree.
3. Both were in `src/Teleframe/Store/TelegramStoreChannel.php`? Confirm which file(s) changed. Give file:line of each corrected key name now.
4. Which test file(s) guard them? Name them and quote one assertion per bug that would fail if reverted. Do the tests read TLRegistry at RUNTIME (like the cab000e9 test) or assert literals?

## Item 11: commit d88e970c "fix(notify): forum-topic notifications were landing in General, silently"
Run `git show --stat d88e970c` and read the message in full.
1. CONFIRM it was SILENT: messages landed in General instead of the topic, with no error. Quote the code that dropped/ignored the topic id before the fix (from `git show d88e970c^:<file>`), and the corrected code now. file:line each.
2. Which MTProto method / parameter was involved (e.g. messages.sendMessage with message_thread_id / reply_to)? Name it.
3. Give the fix file:line in the current tree.
4. Which test guards it? Name the test file and quote the assertion that proves topic routing (not just that "something was sent"). Is the test environment-independent?

## Item 12: commit c536d77b "feat(worker): a worker tick now reaches the real service method the command reaches"
Run `git show --stat c536d77b` and read the message in full plus the src/ diff.
1. PROVE the before/after. What did the tick reach BEFORE? What does it reach NOW? Name the exact class, method, and the DI binding. Quote the pre-fix wiring from the parent commit and the post-fix wiring, with file:line in both cases.
2. Why was the before-state wrong — e.g. did the worker call a different class, a decorated/fake, a facade, or a differently-named method? Be precise about the mismatch (same method different class? same class different method? an unbound interface resolving to a null object?).
3. Is this a REAL production fix or a test-only change? Which files changed under src/?
4. Which test guards it? Name the test and quote the assertion that distinguishes "reached the real service method" from "reached a stand-in". If the test merely asserts "a tick ran", say so honestly — that would be a weak guard.

Return a compact report: for each item a block with DEFECT / REAL-or-COSMETIC / file:line (absolute paths) / guarded-by-test yes-no with test method names, plus verbatim code quotes for every ⚠️ question. Do not speculate — if something cannot be verified, say so explicitly.
