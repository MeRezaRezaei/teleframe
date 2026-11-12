READ-ONLY ADVERSARIAL AUDIT of a PHP repo at /home/me/Documents/projects/teleframe (branch main).

HARD CONSTRAINTS — violating any is a failure:
1. Do NOT modify, create, or delete ANY file. Do NOT run any git command that writes (no add/commit/checkout/stash/restore/reset/apply). Allowed: `git show`, `git diff`, `git log`, `grep`, `read`, `ls`, `find`.
2. Do NOT run the full `vendor/bin/phpunit` and do NOT run `composer verify`. The working tree is DIRTY (two other agents are working in it) so a test run would report their noise. Reason from source. `git show`, `git diff HEAD~1 HEAD -- <path>` and reading files are your tools.
3. EVERY command you run must be bounded: prefix with `timeout -k 5 <seconds>` sized to that command's real expected runtime. Exit 124 is a reportable named failure, not something to retry in a loop.
4. Never ask a question you can answer yourself by reading code — go find it and print it.
5. You MAY spawn your own subagents (depth up to 5) for further parallel slices, and you should if a slice is parallelizable. If you spawn them, you MUST wait for and collect every one before you finish.

YOUR SLICE: two wire-key fixes. Verify the CLAIM is true of the CODE, and — the real question — whether the test is ABLE TO FAIL.

Commit cab000e9 "fix(backup): every backup over 10 MB threw, on a key the schema does not declare"
  Claim: `TelegramVault::uploadBytes()` sent `total_parts` where the declared constructor field is `file_total_parts`, so `TLEncoder::encodeObject()` dropped the undeclared key and then threw `TLEncoder: missing field 'file_total_parts' for upload.saveBigFilePart` on the FIRST part of every backup over 10 MB. Backups under 10 MB were unaffected because that branch never sets the key.
  Files: src/Teleframe/Backup/TelegramVault.php, tests/Backup/TelegramVaultUploadKeyTest.php (238 new lines)
  The commit message claims: the test reads `TLRegistry` at RUNTIME and round-trips through the real `TLEncoder`/`TLDecoder`, not a literal-vs-literal assertion. It also pins the registry's field names against the vendored .tl files.

Commit 442be577 "fix(store): the store channel's two core paths threw on every single call"
  Claim (W1): `src/Teleframe/Store/TelegramStoreChannel.php:451-455` sent `document` + `force_file` to `inputMediaDocument`, but the declared constructor is `inputMediaDocument#a8763ab5 flags:# spoiler:flags.2?true id:InputDocument` — so both keys were undeclared and the encoder threw `missing field 'id'`. Also the VALUE type was wrong (sent `inputDocumentFileLocation` where `inputDocument` is required).
  Claim (W2): the same file's putChunk path sent `total_parts` where the schema declares `file_total_parts`, on every single putChunk.
  Inspect the full diff: `git show 442be577`.

WHAT TO DO — be adversarial, do not confirm by default:
1. Read the ACTUAL diffs and the ACTUAL current code. Determine for each claim whether the code now matches the message.
2. THE CENTRAL QUESTION: is each test ABLE TO FAIL? Specifically hunt for the classic false green:
   - a test that hardcodes the same expected key string on BOTH the input and the assertion side (this proves only that the test agrees with itself);
   - a test that asserts against a hand-written array/schema literal instead of the live `src/Core/MTProto/TL/TLRegistry.php` declarations;
   - a test that would still pass if the fix were reverted (i.e. it never exercises the production call site at all, only a copy of the params array);
   - a test that stubs/fakes the encoder, so the real "missing field" throw is never reachable.
3. Verify the round-trip claim by reading the test: does it actually construct a real `TLEncoder`/`TLDecoder` and real registry, and does it assert the DECLARED field name came back out of the encode?
4. Find the OTHER wire key in the same family. The commit message for cab000e9 claims a sweep found SIX real wire defects across 126 call-site touch points, 86 distinct MTProto constructors, and that "three of the others are in TelegramStoreChannel.php". Grep the whole `src/` tree for MTProto method call sites passing snake_case args and spot-check the declared field names against `src/Core/MTProto/TL/TLRegistry.php`. Report any SIXTH defect the sweep missed, with file:line and the declared-vs-sent mismatch. This is high value.
5. Also verify the "under 10 MB was fine" branch claim by reading the actual branch in TelegramVault::uploadBytes().

REPORT FORMAT — be harsh and specific:
- Findings: SEVERITY (CRITICAL/HIGH/MEDIUM/LOW) — file:line — what is wrong — evidence (quote the real code/test lines) — what must change.
- Then a one-line verdict PER COMMIT: true to its message? is the capability genuinely reachable/enforced?
- Then name the strongest thing you tried to falsify each test, and what happened. If you found nothing wrong in an area, say so explicitly and name what you tried.

Do not modify anything. Report only.

I'll start by reading the actual commits and current code.
