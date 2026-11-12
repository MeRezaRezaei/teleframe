READ-ONLY analysis task in the PHP repo at /home/me/Documents/projects/teleframe. You inherit these HARD RULES:
- Do NOT modify, create, or delete ANY file. Do NOT run any git command that writes (no checkout, apply, stash, commit). `git show`/`git diff`/`git log`/grep/file reads are fine.
- Do NOT run the test suite, `vendor/bin/phpunit`, or `composer verify`. Another agent is working in that tree right now.
- Every bash command must be bounded: `timeout -k 5 <secs> <cmd>`.
- You MAY spawn your own subagents (depth limit 5); they inherit these rules.

GOAL: independently confirm/refute three narrow factual claims about the teleframe repo. Reason from source only. Report file:line for EVERY statement.

CLAIM A — the "legitimate internal keys" negative claim of commit 442be577.
Commit 442be577 asserts that two OTHER `total_parts` keys in src/Teleframe/Store/TelegramStoreChannel.php are LEGITIMATE and must NOT be renamed to `file_total_parts`, because:
  A1. `putChunk()` (around line 415) hands a params array containing `'total_parts' => $totalParts` to `($this->resilient)('uploadPart', [...])`.
  A2. `dispatchResilient()` (around line 730) reads it back POSITIONALLY as `(int) $params['total_parts']` and forwards it to `($this->api['uploadPart'])($file_id, $file_part, $total_parts, $bytes)`.
  A3. `ResilientCall::__invoke` only forwards `($this->call)($method, $params)` and NEVER encodes, so the key never reaches the TL encoder; the api-map `uploadPart` closure builds its own wire array (with `file_total_parts`).
Verify all three by reading: src/Teleframe/Store/TelegramStoreChannel.php, and find the class that provides `$this->resilient` (look for `ResilientCall` — likely src/Teleframe/Store/ or src/Teleframe/Backup/ or src/Core/). State for each of A1/A2/A3 whether it HOLDS or DOES NOT HOLD, with file:line. Also confirm there is genuinely no other reader/writer of that internal `total_parts` key in that hand-off chain, and whether any OTHER class (e.g. a retry/queue wrapper) re-serialises or encodes those params.

CLAIM B — where the two fixes are DOCUMENTED for a maintainer.
Commit cab000e9 (backup vault) and 442be577 (store channel) each say the fix's caveat is recorded in a SOURCE COMMENT. Determine, for a maintainer who never reads git log:
  B1. Is the ">10MB path failed, <=10MB path fine" boundary for `TelegramVault::uploadBytes()` written in the SOURCE (docblock or inline comment) or only in the commit message? Give file:line. Note the threshold constant's definition and line.
  B2. Is the "key order in $params is irrelevant because the encoder re-serialises in declared order" note in the SOURCE? file:line.
  B3. Is the deliberate NON-rename of the two ResilientCall `total_parts` keys explained in a SOURCE COMMENT (the commit claims it now cites FUNCTION NAMES not line numbers)? file:line, quote the comment.
  B4. Do docs/ (e.g. docs/CHANGELOG.md, docs/*.md) or any other operator-facing doc mention either of these two wire-key fixes? Search docs/ and the repo root for CHANGELOG and for "file_total_parts" / "inputMediaDocument" mentions outside src/ and tests/. Report which, if any, exist. Do NOT judge — just report what exists and does not.

CLAIM C — blast-radius sweep (context only, bounded).
Search all of src/ for call sites that construct a TL object for the constructors `upload.saveBigFilePart` and `inputMediaDocument` and report EVERY call site with file:line and the keys it sends. Specifically confirm whether any remaining src/ call site sends an undeclared key to either constructor. (Use `timeout -k 5 30 grep -rn "saveBigFilePart\|inputMediaDocument" src/`.) Also report `src/Laravel/Media/StorageMedia.php:58`'s `'total_parts' => $totalParts` — is that key an internal return value or does it reach a TL encode? Trace where StorageMedia's `total_parts` goes.

Report compactly, per claim, with file:line for every statement. No file writes. Do not run the test suite.

I'll start by reading the key files directly.

Now let me read the actual source.

Dispatching parallel subagents for Claims B and C while I verify Claim A directly.

Now verifying Claim A myself by reading the source.

Claim A verified end-to-end. Now collecting the parallel subagents.

C's agent was canceled mid-run. Re-dispatching at full width, split into two narrower independent slices.

C2 slice complete. Waiting on the other two.
