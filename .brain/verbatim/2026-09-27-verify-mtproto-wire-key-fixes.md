READ-ONLY VERIFICATION TASK in the PHP repo at /home/me/Documents/projects/teleframe (branch `main`).

HARD RULES (violating these fails the task):
- Do NOT modify, create, or delete ANY file. Do NOT run any git command that writes (no checkout, no apply, no stash, no commit). `git show`, `git diff`, `git log`, grep, and file reads are fine.
- Do NOT run the full test suite, `vendor/bin/phpunit`, or `composer verify`. Another agent is working in this tree right now, so a test run would report THEIR in-flight changes, not the code under review. Reason from source only.
- Every bash command must be bounded: use `timeout -k 5 <secs> <cmd>`.
- You MAY spawn your own subagents if the work splits further (depth limit 5), but they inherit all these rules.

CONTEXT: Eleven commits landed claiming to close specific defects. Your slice is two of them, both "wire key name" defects in the MTProto TL layer.

=== COMMIT 1: cab000e9 ===
CLAIM: `TelegramVault::uploadBytes()` sent param key `total_parts` on `upload.saveBigFilePart`, but the constructor declares `file_total_parts`. Because `TLEncoder::encodeObject()` iterates the registry's DECLARED fields and looks each up BY NAME, the undeclared `total_parts` is silently dropped, `file_total_parts` is then absent, and the encode THROWS on the first part. Therefore: EVERY BACKUP OVER 10 MB THREW; backups under 10 MB were fine because that branch never sets the key.
Files: `src/Teleframe/Backup/TelegramVault.php` (12 lines changed), `tests/Backup/TelegramVaultUploadKeyTest.php` (new, 238 lines).

=== COMMIT 2: 442be577 ===
CLAIM W1: `src/Teleframe/Store/TelegramStoreChannel.php` (by-reference publish path, formerly around lines 451-455) sent `document` + `force_file` on `inputMediaDocument`, but the declared constructor is `inputMediaDocument#a8763ab5 flags:# spoiler:flags.2?true id:InputDocument` — `id` at position 2, NON-flag. Both keys sent were undeclared, so the encoder threw `missing field 'id' for inputMediaDocument`. Cause: copy-paste from the adjacent `sendDocument` (around line 336) which correctly uses `inputMediaUploadedDocument` where `force_file` is a valid flags.4 field.
CLAIM W1b (IMPORTANT, this is the subtle half): `id` is typed `InputDocument`, which accepts the `inputDocument` constructor — but the code passed an `inputDocumentFileLocation` value, which is an `InputFileLocation` belonging to `upload.getFile`, NOT an `InputDocument`. The claim is that a RENAME-ONLY FIX (renaming `document`->`id` and keeping the value) would ENCODE CLEANLY and STILL BE REJECTED BY THE SERVER, because the encoder dispatches on the `_` in the constructor id and does not type-check a bare union. So key AND value type are both fixed, and the test suite must PROVE that a rename-only fix would have failed.
CLAIM W2: the same `total_parts` defect as commit 1, on every `putChunk` call in the same file.
CLAIM W3 (negative claim): the other two `total_parts` keys in that file are LEGITIMATE and must NOT be renamed — `putChunk()` passes one to `ResilientCall`, and `dispatchResilient()` reads it back positionally; `ResilientCall::__invoke` only forwards `($this->call)($method, $params)` and never encodes, and the api closure builds its own wire array. Renaming them would break the hand-off.
Files: `src/Teleframe/Store/TelegramStoreChannel.php` (49 lines), `tests/Store/TelegramStoreChannelWireKeyTest.php` (new, 696 lines), plus small edits to `tests/Support/FakeStoreApi.php` and 4 other test files.

WHAT TO VERIFY — for each commit answer three questions with file:line evidence:
1. IS THE CLAIM TRUE OF THE CODE? Read the actual diff (`timeout 30 git show cab000e9`, `timeout 30 git show 442be577`) and then read the CURRENT source. Independently confirm from `src/Core/MTProto/TL/TLRegistry.php` and `src/Schema/schema/methods-mtproto.json` (and the vendored `.tl` sources under `src/Schema/schema/sources/api.tl` and `api_full.tl`) that the declared field name really is `file_total_parts` and that `inputMediaDocument` really declares `id:InputDocument` at position 2 and NOT `document`/`force_file`. Then read `TLEncoder::encodeObject()` and confirm the "iterates declared fields, looks up by name, undeclared key dropped, missing declared field throws" mechanism is real as described. Confirm the current code now sends the correct key.
2. IS THE TEST ABLE TO FAIL? This is the critical half. Read `tests/Backup/TelegramVaultUploadKeyTest.php` and `tests/Store/TelegramStoreChannelWireKeyTest.php` in full. Determine whether they are SELF-CONFIRMING (literal-vs-literal: assert the source contains the string 'file_total_parts' — that only proves the test agrees with itself) or GENUINE (read `TLRegistry` at RUNTIME and round-trip through the real `TLEncoder`/`TLDecoder`). A good test should fail if you mentally revert the fix. CRITICALLY: for commit 2, does the suite contain a test that specifically proves the VALUE TYPE half — i.e. that a rename-only fix which kept the `inputDocumentFileLocation` value would be REJECTED or would be caught? The commit message claims "the suite proves a rename-only fix would have passed" is falsified. Verify that claim honestly. Note if the registry-pin test would still be green under a rename-only fix.
3. IS THE REMAINING LIMIT STATED WHERE AN OPERATOR WOULD READ IT? Check whether the commit's caveats/limits are documented in a place a maintainer would actually look (source docblocks, docs/, CHANGELOG), not only in the commit message. For commit 1: is the >10MB-vs-under-10MB boundary and the "key order in $params is irrelevant because the encoder re-serialises in declared order" note written down in the source? For commit 2: is the deliberate non-rename of the two ResilientCall `total_parts` keys explained in a source comment (the commit says it now cites FUNCTION NAMES rather than line numbers)?

Also check: does commit 442be577's change to `tests/Support/FakeStoreApi.php` and the 4 other test files merely RELAX previously-strict assertions? The project has a stated norm that nothing was relaxed. If any existing assertion was weakened rather than strengthened, that is a MEDIUM-or-higher finding.

REPORT BACK, per commit, exactly this structure:
- VERDICT: VERIFIED / PARTLY VERIFIED / NOT VERIFIED
- Claim 1 (code): holds / does not hold — with file:line evidence
- Claim 2 (test able to fail): holds / does not hold — with file:line evidence, and state plainly whether the test is self-confirming or genuine
- Claim 3 (limit documented where an operator reads it): holds / does not hold — file:line
- What must change (if anything), precisely

Be specific and proportionate. A MEDIUM finding must be a real inconsistency, not a stylistic preference. A pass that invents problems is as useless as one that misses them — if a claim holds, say so briefly in one line and move on. Do not run the test suite; reason from source.

I'll start by reading the two commits and the current source.

Source claims confirmed. Now dispatching parallel verification of the two largest artifacts while I read the vault test myself.

While that agent finishes, I'll verify the ResilientCall chain and the documentation locations myself.
