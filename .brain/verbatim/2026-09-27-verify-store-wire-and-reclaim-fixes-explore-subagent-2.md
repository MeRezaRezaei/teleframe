READ-ONLY verification task in the PHP repo /home/me/Documents/projects/teleframe (git branch main). HARD RULES: do NOT edit any file, do NOT run any git write command (no add/commit/checkout/reset/stash), do NOT commit. Wrap EVERY bash command in `timeout -k 5 <secs> <cmd>`. Never run the full `vendor/bin/phpunit` or `composer verify` — only short focused suites with a file path filter. Prefer static reading.

FIVE store/wire fixes to verify. The wire-encoder mechanism questions (items 9 and 10) are the MOST IMPORTANT — get exact file:line and verbatim quotes from PRODUCTION code.

## Item 8: commit eb623778 "fix(store): reclaim proved a DOCUMENT was addressable, not that the BYTES were it"
`timeout -k 5 30 git show --stat eb623778`, read the message in full.
1. Enumerate the FIVE fail-opens, with the file:line in the CURRENT tree where each is now closed (or, for TOCTOU, narrowed). The five: (1) a different hash than the file being deleted; (2) a stale remote; (3) an attacker-authored row; (4) a caller-supplied row; (5) TOCTOU.
2. Which FOUR are closed? For each, quote the refusal token / guard code in `src/Teleframe/Store/StoreService.php` and `src/Teleframe/Store/ReclaimOutcome.php`. Look for tokens like `remote-document-gone`, `reference-drift`, `no-content-proof`, `content-mismatch`, `REASON_CONTENT_CHANGED`. file:line each.
3. THE RESIDUAL TOCTOU — most important. State EXACTLY what remains: a swap INSIDE the deleter cannot be closed in the store. The claim is it is "narrowed", and "closed at the seam" because the verified hash is passed to the deleter as a THIRD ARGUMENT, opt-in, nothing enforces it yet. Verify:
   - The third-argument signature on the deleter (name, parameter, type) — file:line.
   - The call site in StoreService.php that passes it — file:line.
   - The docblock/comment saying it is opt-in and unenforced — file:line. THIS QUOTE IS ESSENTIAL.
   - The code that re-hashes immediately pre-unlink (the local-swap catch) — file:line, quote it.
   - State plainly: NARROWED or CLOSED? One-sentence residual exposure.
4. Is `REASON_CONTENT_CHANGED` covered by a test? The message says it is labelled UNTESTED because there is no seam between its two hashes. Verify — grep src/ and tests/ and report whether any test asserts it.
5. Which test files guard these? (tests/Store/ReclaimDurabilityAttackTest.php, tests/Store/StoreServiceReclaimTest.php, tests/Store/ColdCopyReclaimTest.php, tests/Store/ColdCopyConfigWiringTest.php.) Give the class names and 3-4 representative test method names that would fail if a guard were removed.
6. Was the `TelegramTier.php:42` claim "a local row is not attacker-writable" corrected? Quote the current docblock, file:line.

## Item 9: commit cab000e9 "fix(backup): every backup over 10 MB threw, on a key the schema does not declare"
`timeout -k 5 30 git show --stat cab000e9` + the diff.
1. Confirm the mechanism PRECISELY. Read `src/Teleframe/Backup/TelegramVault.php` around `uploadBytes()`. What key did it send (`total_parts`) vs what the constructor declares (`file_total_parts`)? file:line for the params array before and after.
2. Why does the schema not declare it? Read `src/Core/MTProto/TL/TLRegistry.php` and grep `src/Schema/schema/methods-mtproto.json` for `file_total_parts` and `total_parts`. Report which sources declare `file_total_parts` and that NO source declares `total_parts` for that constructor. file:line each.
3. MOST IMPORTANT: What does the wire encoder DO with an undeclared key — silently drop it, or throw? Read `TLEncoder::encodeObject()` in `src/Core/MTProto/TL/` (find the exact file). Quote the loop that iterates the registry's fields and looks each up BY NAME. PROVE that an unknown key in the input array is silently IGNORED (never validated) and that it is the DECLARED-but-absent field that throws. Give file:line for BOTH the iterate-registry-fields loop AND the `missing field` throw. Quote exactly — a Cycle-25 rule will rest on this mechanism.
4. Confirm the >10MB branch: which code path only sets the key for files over 10MB (look for a 10*1024*1024 or similar threshold)? file:line. Confirm backups under 10MB never set it.
5. Test: tests/Backup/TelegramVaultUploadKeyTest.php. Confirm it reads TLRegistry at RUNTIME and round-trips through the real TLEncoder/TLDecoder (not literal-vs-literal). Quote the key assertion, file:line.

## Item 10: commit 442be577 "fix(store): the store channel's two core paths threw on every single call"
`git show --stat 442be577`, read the message in full + the src/ diff.
1. NAME BOTH bugs precisely (the two constructor params that were wrong).
2. For EACH: LOUD (throws) or SILENT (degrades/wrong value/never fires)? file:line of the fix in the current tree.
3. Confirm which file(s) changed — both in `src/Teleframe/Store/TelegramStoreChannel.php`? Give file:line of each corrected key name now.
4. Which test file(s) guard them? Name them and quote one assertion per bug that would fail if reverted. Do the tests read TLRegistry at RUNTIME (like the cab000e9 test) or assert literals?

## Item 11: commit d88e970c "fix(notify): forum-topic notifications were landing in General, silently"
`git show --stat d88e970c`, read the message in full.
1. CONFIRM it was SILENT: messages landed in General instead of the topic, with no error. Quote the code that dropped/ignored the topic id BEFORE the fix (from `git show d88e970c^:<file>`) and the corrected code now. file:line each.
2. Which MTProto method / parameter was involved (e.g. messages.sendMessage with message_thread_id / reply_to)? Name it and file:line.
3. Give the fix file:line in the current tree.
4. Which test guards it? Name the test file and quote the assertion that proves TOPIC ROUTING (not just "something was sent"). Is the test environment-independent?

## Item 12: commit c536d77b "feat(worker): a worker tick now reaches the real service method the command reaches"
`git show --stat c536d77b`, read the message in full + the src/ diff.
1. PROVE the before/after. What did the tick reach BEFORE? What does it reach NOW? Name the exact class, method, and the DI binding. Quote the pre-fix wiring from the parent commit and the post-fix wiring, file:line in both.
2. Why was the before-state wrong — different class, a decorated/fake, a facade, a differently-named method, an unbound interface resolving to a null object? Be precise about the mismatch.
3. REAL production fix or test-only? Which files changed under src/?
4. Which test guards it? Name the test and quote the assertion that distinguishes "reached the real service method" from "reached a stand-in". If the test merely asserts "a tick ran", say so honestly — that would be a WEAK guard, and say so.

Return a compact numbered report: for each item a block with DEFECT / REAL-or-COSMETIC / file:line (absolute paths) / guarded-by-test yes-no with test method names, plus verbatim code quotes for the mechanism questions. Do not speculate — if something cannot be verified, say so explicitly.

I'll verify all five items with focused, read-only investigation.

All five commits found. Now let me dig into the production code.

`REASON_CONTENT_CHANGED` appears only in `src/`, zero test references. Let me read the reclaim path in full.

Now the critical docblock above line 580 and the `TelegramTier.php:42` correction.
