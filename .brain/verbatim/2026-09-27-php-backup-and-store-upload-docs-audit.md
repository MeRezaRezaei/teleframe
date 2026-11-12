READ-ONLY documentation accuracy audit in the PHP repo at /home/me/Documents/projects/teleframe (branch main). Another agent is working in this tree right now.

HARD RULES (violating these fails the task):
- Do NOT modify, create, or delete ANY file. Do NOT run any git command that writes. `git show`, `git diff`, `git log`, `grep`, file reads are fine. No `git add/commit/checkout/stash/restore`.
- Do NOT run the test suite, `vendor/bin/phpunit`, or `composer verify`. Reason from source only.
- Every bash command must be bounded: `timeout -k 5 <secs> <cmd>`.
- Do NOT `git checkout`/`restore`/`stash` any file — another agent's in-flight work is in the tree.

YOUR SLICE: STALE BACKUP / STORE-UPLOAD PROSE. Your level: L2 — do exactly this sweep, nothing else. Do not re-plan, do not widen scope, do not spawn further subagents.

BACKGROUND: commit cab000e9 "fix(backup): every backup over 10 MB threw, on a key the schema does not declare" touched src/Teleframe/Backup/TelegramVault.php and tests/Backup/TelegramVaultUploadKeyTest.php. So: (a) the MTProto upload key used for multi-part uploads was wrong — the schema does not declare that key; (b) consequently every backup/archive over 10 MB threw. Commit 442be577 "fix(store): the store channel's two core paths threw on every single call" touched src/Teleframe/Store/TelegramStoreChannel.php + tests/Support/FakeStoreApi.php. There is also MtProtoDocumentUploader in src/Teleframe/Notify/ (added by 4190089a) which may share the same upload seam.

FIRST establish truth from current code:
- `git show cab000e9` and `git show 442be577` (read the FULL diffs and commit messages — they state the defect precisely).
- Read the CURRENT src/Teleframe/Backup/TelegramVault.php, src/Teleframe/Store/TelegramStoreChannel.php, src/Teleframe/Notify/MtProtoDocumentUploader.php, and any shared upload helper they use.
- Establish: what is the real upload path now? Which key/method does the code use? What are the REAL limits (10MB? part size? part count? total size?)? Which Telegram API surface is used (upload.saveFilePart / upload.saveBigFilePart / documents.saveXxx)? Does the store channel's publish path and the backup path both work now?

THEN hunt in prose (docs/**/*.md, CHANGELOG.md, README.md, AGENTS.md, and DOCBLOCKS in src/) for statements the code now falsifies:
1. Prose about the >10MB backup path / large-file backup / multipart uploads / part counts / part sizes / size limits that the code contradicts.
2. Prose about the store channel's publish path or fetch path that was written when those two core paths threw on EVERY call — i.e. prose describing them as functional when they were dead, or prose describing them as broken after they were fixed.
3. Prose naming the WRONG upload key / method / API surface (the key the schema does not declare) still present anywhere.
4. Any doc that states an upload size ceiling different from what the code enforces, or claims unlimited/streaming where the code chunks, or claims chunking where the code does not.
5. Check the docblocks of the touched src files themselves for stale claims.

A finding must be a REAL inconsistency: a doc stating a number, a capability, a guarantee, a method/key name, or a default that the code contradicts. A wording nit or a missing-but-obvious detail is NOT a finding. Do not manufacture findings. If the docs are accurate, say so briefly.

REPORT BACK a list of findings, each with:
- file:line
- the quoted statement verbatim from the file
- what in the code falsifies it, with the contradicting code file:line
- severity: HIGH (doc tells an operator to do the wrong thing / states a capability or guarantee that does not exist) / MEDIUM (real factual inconsistency: a number, method/key name, capability or default the code contradicts) / LOW (informational)
- what must change

Then a short "WHAT I CHECKED AND FOUND CLEAN" section listing the areas you swept that were accurate, so coverage is auditable. Be specific and proportionate.

I'll start by establishing truth from the commits and current code.

## Objective
- Perform a read-only L2 documentation accuracy audit of stale backup/store-upload prose in `/home/me/Documents/projects/teleframe` on branch `main`.
- Report only real code/prose contradictions with exact lines, quotes, severity, and required changes; list checked-and-clean areas separately.

## Important Details
- Do not modify, create, or delete files; another agent is actively working in the tree.
- Do not run any writing git command: no `git add`, `git commit`, `git checkout`, `git stash`, or `git restore`.
- Do not run tests, `vendor/bin/phpunit`, or `composer verify`; reason from source only.
- Every bash command must be bounded with `timeout -k 5 <secs> <cmd>`.
- Scope is strictly stale backup/store-upload prose; do not widen scope, re-plan, or spawn subagents.
- Audit `docs/**/*.md`, `CHANGELOG.md`, `README.md`, `AGENTS.md`, and relevant `src/` docblocks.
- Required truth sources: full diffs/messages for `cab000e9` and `442be577`; current `TelegramVault.php`, `TelegramStoreChannel.php`, `MtProtoDocumentUploader.php`, and shared upload helpers.
- Determine the actual upload API, key, method, thresholds, part size/count, total-size behavior, and whether backup and store publish/fetch paths now work.
- Findings require a concrete contradiction involving a number, capability, guarantee, method/key/API name, or default—not wording nits or merely omitted detail.
- Severity: HIGH = operator guidance/capability guarantee is wrong; MEDIUM = concrete factual inconsistency; LOW = informational.
- Backup defect confirmed from commit output: `TelegramVault::uploadBytes()` sent undeclared `total_parts` instead of `file_total_parts` to `upload.saveBigFilePart`; `TLEncoder` dropped it and threw `TLEncoder: missing field 'file_total_parts' for upload.saveBigFilePart` on the first part. Thus backups over 10 MB failed while smaller backups bypassed that branch.
- Store publish defect confirmed from commit output: `TelegramStoreChannel.php` sent `document` and `force_file` to `inputMediaDocument`, whose declared shape is `flags:# spoiler:flags.2?true id:InputDocument`; the value was also an `inputDocumentFileLocation` rather than an `InputDocument`. A rename-only fix would encode but still be rejected.
- Store upload also had the same `total_parts`/`file_total_parts` defect on every `putChunk`; remaining commit text was truncated.

## Work State
### Completed
- Inspected the beginning/stat output and commit message for `cab000e9`.
- Inspected the beginning/stat output and commit message for `442be577`.
- Identified schema evidence cited by `cab000e9`: `src/Schema/schema/sources/api.tl:2758`, `src/Schema/schema/sources/api_full.tl:2699`, `src/Core/MTProto/TL/TLRegistry.php:135`, and `src/Schema/schema/methods-mtproto.json:33140`, all declaring `file_total_parts`.
- No files were changed and no tests were run.

### Active
- Full diffs have not yet been read; both `git show` calls used `--stat` and `head -40`.
- Current implementations and shared upload helper have not yet been read.
- Documentation/docblock searches and final findings report remain to be completed.

### Blocked
- (none)

## Next Move
1. Read the complete bounded output of `git show cab000e9` and `git show 442be577`, then inspect current `TelegramVault.php`, `TelegramStoreChannel.php`, `MtProtoDocumentUploader.php`, and their shared upload path to establish exact current behavior and line numbers.
2. Search the specified prose and touched-file docblocks, validate each candidate against code, and produce findings plus a specific “WHAT I CHECKED AND FOUND CLEAN” section.

## Relevant Files
- `/home/me/Documents/projects/teleframe/src/Teleframe/Backup/TelegramVault.php`: current backup upload path and touched docblocks.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/TelegramStoreChannel.php`: current store publish/fetch/upload paths and touched docblocks.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Notify/MtProtoDocumentUploader.php`: sibling uploader potentially sharing the multipart seam.
- `/home/me/Documents/projects/teleframe/tests/Backup/TelegramVaultUploadKeyTest.php`: regression coverage for declared upload encoding.
- `/home/me/Documents/projects/teleframe/tests/Support/FakeStoreApi.php`: store-path regression coverage.
- `/home/me/Documents/projects/teleframe/src/Core/MTProto/TL/TLRegistry.php`: live declared Telegram method fields.
- `/home/me/Documents/projects/teleframe/src/Schema/schema/sources/api.tl`: Telegram schema source.
- `/home/me/Documents/projects/teleframe/src/Schema/schema/sources/api_full.tl`: full Telegram schema source.
- `/home/me/Documents/projects/teleframe/src/Schema/schema/methods-mtproto.json`: generated method metadata.
- `/home/me/Documents/projects/teleframe/docs/**/*.md`, `/home/me/Documents/projects/teleframe/CHANGELOG.md`, `/home/me/Documents/projects/teleframe/README.md`, `/home/me/Documents/projects/teleframe/AGENTS.md`: required prose sweep targets.
- `graphify-out/`: available generated architecture knowledge; focused queries are preferred for broad raw-file searches.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Perform a read-only L2 documentation accuracy audit of stale backup/store-upload prose in `/home/me/Documents/projects/teleframe` on `main`.
- Report concrete code/prose contradictions with exact lines, quotes, severity, and required changes, plus a separate checked-and-clean list.

## Important Details
- Do not modify, create, or delete files; another agent is actively working in the tree.
- Do not run writing git commands: `git add`, `git commit`, `git checkout`, `git stash`, or `git restore`.
- Do not run tests, `vendor/bin/phpunit`, or `composer verify`; reason from source only.
- Bound every bash command with `timeout -k 5 <secs> <cmd>`.
- Scope strictly to stale backup/store-upload prose: `docs/**/*.md`, `CHANGELOG.md`, `README.md`, `AGENTS.md`, and relevant `src/` docblocks.
- Required truth sources: full diffs/messages for `cab000e9` and `442be577`; current `TelegramVault.php`, `TelegramStoreChannel.php`, `MtProtoDocumentUploader.php`, and shared upload helpers.
- Establish exact upload API, keys, method names, thresholds, part size/count, total-size behavior, and whether backup and store publish/fetch paths work.
- Findings require a contradiction involving a number, capability, guarantee, method/key/API name, or default—not wording nits.
- Severity: HIGH = incorrect operator guidance/capability guarantee; MEDIUM = concrete factual inconsistency; LOW = informational.
- Backup defect: `TelegramVault::uploadBytes()` sent undeclared `total_parts` instead of `file_total_parts` to `upload.saveBigFilePart`; `TLEncoder` dropped it and threw `TLEncoder: missing field 'file_total_parts' for upload.saveBigFilePart` on the first part. Backups over 10 MB failed; smaller backups bypassed that branch.
- Store publish defect: `TelegramStoreChannel.php` sent `document` and `force_file` to `inputMediaDocument`, whose declared shape is `flags:# spoiler:flags.2?true id:InputDocument`; the value was an `inputDocumentFileLocation`, not an `InputDocument`. A rename-only fix would encode but still be rejected.
- Store `putChunk()` also had the wire-level `total_parts`/`file_total_parts` defect.
- The other two `total_parts` keys in `TelegramStoreChannel.php` are legitimate internal `ResilientCall` tuple keys: `putChunk()` passes one and `dispatchResilient()` reads it positionally; `ResilientCall::__invoke` forwards parameters to the API closure without encoding.
- The 9-construction-site/8-constructor sweep found no `inputMediaPhoto` use; adjacent `inputMediaUploadedDocument` is correct.
- No files have been changed and no tests have been run.

## Work State
### Completed
- Ran bounded full-diff commands:
  - `timeout -k 5 30 git show --no-color cab000e9 --stat ... git show --no-color cab000e9`
  - `timeout -k 5 30 git show --no-color 442be577 --stat ... git show --no-color 442be577`
- Confirmed schema evidence cited by `cab000e9`: `src/Schema/schema/sources/api.tl:2758`, `src/Schema/schema/sources/api_full.tl:2699`, `src/Core/MTProto/TL/TLRegistry.php:135`, and `src/Schema/schema/methods-mtproto.json:33140` declare `file_total_parts`.
- Located current implementations:
  - `/home/me/Documents/projects/teleframe/src/Teleframe/Backup/TelegramVault.php`
  - `/home/me/Documents/projects/teleframe/src/Teleframe/Store/TelegramStoreChannel.php`
  - `/home/me/Documents/projects/teleframe/src/Teleframe/Notify/MtProtoDocumentUploader.php`

### Active
- Review the complete `442be577` diff saved at `/home/me/.local/share/opencode/tool-output/tool_0e2b24829001Qf6yWU6tVe3I7X`.
- The returned `cab000e9` full output was truncated without a saved-output path, so its complete diff still needs bounded chunked review.
- Read current upload implementations and shared upload helper to establish exact behavior and line numbers.
- Search documentation/docblocks for stale claims about backups, 10 MB, `upload.saveBigFilePart`, `total_parts`, `file_total_parts`, `inputMediaDocument`, `inputMediaUploadedDocument`, `force_file`, document locations, part sizes/counts, and total-size behavior.
- Validate candidates against code and prepare findings plus a specific “WHAT I CHECKED AND FOUND CLEAN” section.

### Blocked
- (none)

## Next Move
1. Consume the saved `442be577` output and rerun `git show cab000e9` in bounded chunks if needed.
2. Read the three current implementations and shared upload path, then sweep the specified prose and report validated findings with exact paths and lines.

## Relevant Files
- `/home/me/Documents/projects/teleframe/src/Teleframe/Backup/TelegramVault.php`: current backup upload path and docblocks.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/TelegramStoreChannel.php`: current store publish/fetch/upload paths and docblocks.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Notify/MtProtoDocumentUploader.php`: sibling multipart uploader.
- `/home/me/.local/share/opencode/tool-output/tool_0e2b24829001Qf6yWU6tVe3I7X`: saved full output for commit `442be577`.
- `/home/me/Documents/projects/teleframe/tests/Backup/TelegramVaultUploadKeyTest.php`: regression coverage for declared upload encoding.
- `/home/me/Documents/projects/teleframe/tests/Support/FakeStoreApi.php`: store-path regression coverage.
- `/home/me/Documents/projects/teleframe/src/Core/MTProto/TL/TLRegistry.php`: live Telegram method fields.
- `/home/me/Documents/projects/teleframe/src/Schema/schema/sources/api.tl`: Telegram schema source.
- `/home/me/Documents/projects/teleframe/src/Schema/schema/sources/api_full.tl`: full Telegram schema source.
- `/home/me/Documents/projects/teleframe/src/Schema/schema/methods-mtproto.json`: generated method metadata.
- `/home/me/Documents/projects/teleframe/docs/**/*.md`: primary documentation sweep target.
- `/home/me/Documents/projects/teleframe/CHANGELOG.md`: release and historical claims.
- `/home/me/Documents/projects/teleframe/README.md`: operator-facing capability claims.
- `/home/me/Documents/projects/teleframe/AGENTS.md`: repository guidance potentially containing stale upload prose.
- `/home/me/Documents/projects/teleframe/graphify-out/`: generated architecture knowledge; use only for focused queries.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

I have clear next steps — continuing the read-only audit.

## Objective
- Complete a read-only L2 documentation accuracy audit of stale backup/store-upload prose in `/home/me/Documents/projects/teleframe` on `main`.
- Report concrete code/prose contradictions with exact lines, quotes, severity, and required changes, plus a separate checked-and-clean list.

## Important Details
- Do not modify, create, or delete files; another agent is actively working in the tree.
- Do not run writing git commands: `git add`, `git commit`, `git checkout`, `git stash`, or `git restore`.
- Do not run tests, `vendor/bin/phpunit`, or `composer verify`; reason from source only.
- Bound every bash command with `timeout -k 5 <secs> <cmd>`.
- Scope: `docs/**/*.md`, `CHANGELOG.md`, `README.md`, `AGENTS.md`, and relevant `src/` docblocks concerning backup/store uploads.
- Truth sources: complete diffs/messages for `cab000e9` and `442be577`; current `TelegramVault.php`, `TelegramStoreChannel.php`, `MtProtoDocumentUploader.php`, and shared upload helpers.
- Findings must involve a number, capability, guarantee, method/key/API name, or default—not wording nits.
- Severity: HIGH = incorrect operator guidance/capability guarantee; MEDIUM = concrete factual inconsistency; LOW = informational.
- Confirmed backup defect: `TelegramVault::uploadBytes()` sends undeclared `total_parts` instead of `file_total_parts` to `upload.saveBigFilePart`; `TLEncoder` drops it and throws `TLEncoder: missing field 'file_total_parts' for upload.saveBigFilePart` on the first part. Backups over 10 MB fail; smaller backups bypass that branch.
- Confirmed store defect: `TelegramStoreChannel.php` sends `document` and `force_file` to `inputMediaDocument`, whose declared shape is `flags:# spoiler:flags.2?true id:InputDocument`; the supplied value is an `inputDocumentFileLocation`, not an `InputDocument`. A rename-only change to `inputMediaUploadedDocument` is required.
- Store `putChunk()` also has the `total_parts`/`file_total_parts` wire defect.
- The other two `total_parts` keys in `TelegramStoreChannel.php` are legitimate internal `ResilientCall` tuple keys: `putChunk()` supplies one and `dispatchResilient()` consumes it positionally; `ResilientCall::__invoke` forwards API parameters without encoding.
- The 9-construction-site/8-constructor sweep found no `inputMediaPhoto` use; adjacent `inputMediaUploadedDocument` is correct.
- `MtProtoDocumentUploader.php:21-29` already says the notify uploader correctly uses `file_total_parts` and describes the vault’s `total_parts` key as older/left untouched, making the vault docblock/path a concrete audit candidate.
- No files have been changed and no tests have been run.

## Work State
### Completed
- Ran bounded full-diff/stat commands for `cab000e9` and `442be577`.
- Saved the complete `442be577` output at `/home/me/.local/share/opencode/tool-output/tool_0e2b24829001Qf6yWU6tVe3I7X`.
- Confirmed `file_total_parts` declarations in:
  - `src/Schema/schema/sources/api.tl:2758`
  - `src/Schema/schema/sources/api_full.tl:2699`
  - `src/Core/MTProto/TL/TLRegistry.php:135`
  - `src/Schema/schema/methods-mtproto.json:33140`
- Located the three current implementation files.
- Began reading all three implementations; initial returned contents were truncated, but their key docblocks were inspected.
- Verified `MtProtoDocumentUploader.php` claims and describes the correct `upload.saveFilePart`/`upload.saveBigFilePart`, 512 KB part, >10 MB big-file, and `file_total_parts` behavior.

### Active
- Review the complete saved `442be577` output.
- Re-run `git show cab000e9` in bounded chunks because its prior full output was truncated without a saved-output path.
- Perform targeted/full reads of `TelegramVault.php`, `TelegramStoreChannel.php`, and `MtProtoDocumentUploader.php` to capture exact implementation lines and totals behavior.
- Inspect the shared upload helper and registry-driven encoding behavior.
- Sweep specified documentation/docblocks for claims about backups, 10 MB, `upload.saveBigFilePart`, `total_parts`, `file_total_parts`, `inputMediaDocument`, `inputMediaUploadedDocument`, `force_file`, document locations, part sizes/counts, and total-size behavior.
- Validate candidate contradictions and prepare findings plus “WHAT I CHECKED AND FOUND CLEAN”.

### Blocked
- (none)

## Next Move
1. Consume `/home/me/.local/share/opencode/tool-output/tool_0e2b24829001Qf6yWU6tVe3I7X` and retrieve `cab000e9` in bounded chunks.
2. Complete targeted source/helper reads and the documentation sweep, then report validated findings with exact paths, lines, quotes, severity, required changes, and checked-clean results.

## Relevant Files
- `/home/me/Documents/projects/teleframe/src/Teleframe/Backup/TelegramVault.php`: current backup upload path and potentially stale docblocks.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/TelegramStoreChannel.php`: current store publish/fetch/upload path and wire defects.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Notify/MtProtoDocumentUploader.php`: sibling multipart uploader and `file_total_parts` reference.
- `/home/me/.local/share/opencode/tool-output/tool_0e2b24829001Qf6yWU6tVe3I7X`: saved full output for commit `442be577`.
- `/home/me/Documents/projects/teleframe/tests/Backup/TelegramVaultUploadKeyTest.php`: regression coverage for declared upload encoding.
- `/home/me/Documents/projects/teleframe/tests/Support/FakeStoreApi.php`: store-path regression coverage.
- `/home/me/Documents/projects/teleframe/src/Core/MTProto/TL/TLRegistry.php`: live Telegram method fields.
- `/home/me/Documents/projects/teleframe/src/Schema/schema/sources/api.tl`: Telegram schema source.
- `/home/me/Documents/projects/teleframe/src/Schema/schema/sources/api_full.tl`: full Telegram schema source.
- `/home/me/Documents/projects/teleframe/src/Schema/schema/methods-mtproto.json`: generated method metadata.
- `/home/me/Documents/projects/teleframe/docs/**/*.md`: primary documentation sweep target.
- `/home/me/Documents/projects/teleframe/CHANGELOG.md`: release and historical claims.
- `/home/me/Documents/projects/teleframe/README.md`: operator-facing capability claims.
- `/home/me/Documents/projects/teleframe/AGENTS.md`: repository guidance potentially containing stale upload prose.
- `/home/me/Documents/projects/teleframe/graphify-out/`: generated architecture knowledge; use only for focused queries.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Complete a read-only L2 documentation accuracy audit of backup/store-upload prose in `/home/me/Documents/projects/teleframe`.
- Report concrete code/prose contradictions with exact lines, quotes, severity, required changes, and a separate checked-and-clean list.

## Important Details
- Do not modify, create, or delete files; another agent is actively changing the tree.
- Do not run writing git commands: `git add`, `git commit`, `git checkout`, `git stash`, or `git restore`.
- Do not run tests, `vendor/bin/phpunit`, or `composer verify`; reason from source only.
- Bound every bash command with `timeout -k 5 <secs> <cmd>`.
- Scope: `docs/**/*.md`, `CHANGELOG.md`, `README.md`, `AGENTS.md`, and relevant `src/` docblocks concerning backup/store uploads.
- Truth sources: complete diffs/messages for `cab000e9` and `442be577`; current upload implementations, shared helpers, and registry/schema declarations.
- Findings must concern a number, capability, guarantee, method/key/API name, or default—not wording nits.
- Severity: HIGH = incorrect operator guidance/capability guarantee; MEDIUM = concrete factual inconsistency; LOW = informational.
- Earlier reads found a vault `total_parts` defect and a store `document`/`force_file` defect, but newer source greps show those lines apparently corrected by concurrent work. Do not report them as current defects without re-baselining and reading surrounding code.
- Current `TelegramVault.php` shows `PART_SIZE = 524288`, `BIG_FILE_THRESHOLD = 10485760`, and `$params['file_total_parts'] = $totalParts` at line 612.
- Current `TelegramStoreChannel.php` shows `'file_total_parts' => $totalParts` at line 347; lines 415 and 423 are documented internal `ResilientCall` tuple keys, not MTProto wire keys.
- Current `TelegramStoreChannel.php` uses `'_' => 'inputMediaDocument'` at line 469; comments at lines 471–473 say the former `document` + `force_file` fields were removed because they are undeclared for that constructor.
- No files have been changed and no tests have been run by this audit.

## Work State
### Completed
- Ran bounded full-diff/stat commands for `cab000e9` and `442be577`.
- Saved the complete 1,078-line `442be577` output at `/home/me/.local/share/opencode/tool-output/tool_0e2b24829001Qf6yWU6tVe3I7X`.
- Checked recent history:
  - `16bcc62e docs(goals): re-score Version One, and two scores went DOWN`
  - `89262667 test(schedules): the smoke gate and its phpunit mirror disagreed, twice`
  - `c536d77b feat(worker): a tick now reaches the real service method the command reaches`
- Confirmed `file_total_parts` declarations in:
  - `src/Schema/schema/sources/api.tl:2758`
  - `src/Schema/schema/sources/api_full.tl:2699`
  - `src/Core/MTProto/TL/TLRegistry.php:135`
  - `src/Schema/schema/methods-mtproto.json:33140`
- Located and began targeted source inspection of all three primary implementations.
- Verified `MtProtoDocumentUploader.php:21-29` describes `upload.saveFilePart`/`upload.saveBigFilePart`, 512 KB parts, the >10 MB big-file path, and correct `file_total_parts` behavior.
- Completed a 9-construction-site/8-constructor sweep; found no `inputMediaPhoto` use, while adjacent `inputMediaUploadedDocument` use is correct.
- Established that `TelegramStoreChannel.php:415` and `:423` are legitimate internal `ResilientCall` tuple fields; `ResilientCall::__invoke` forwards API parameters without encoding them.
- Newer targeted greps show both previously identified wire-key/media-constructor defects are now corrected in the working source, pending exact surrounding reads and revision identification.

### Active
- Establish the exact audited baseline with read-only `git rev-parse`, `git status`, and targeted `git diff` commands because the source changed during the audit.
- Consume `/home/me/.local/share/opencode/tool-output/tool_0e2b24829001Qf6yWU6tVe3I7X`.
- Re-run `git show cab000e9` in bounded chunks because its earlier full output was truncated without a saved-output path.
- Read complete surrounding sections of `TelegramVault.php`, `TelegramStoreChannel.php`, and `MtProtoDocumentUploader.php`, including totals behavior and docblocks.
- Inspect shared upload helpers and registry-driven encoding behavior.
- Sweep specified documentation/docblocks for claims about backups, 10 MB, `upload.saveBigFilePart`, `total_parts`, `file_total_parts`, `inputMediaDocument`, `inputMediaUploadedDocument`, `force_file`, document locations, part sizes/counts, and total-size behavior.
- Validate candidate contradictions and prepare findings plus “WHAT I CHECKED AND FOUND CLEAN”.

### Blocked
- (none)

## Next Move
1. Run bounded read-only revision/status/diff commands, then consume the saved `442be577` output and retrieve `cab000e9` in bounded chunks.
2. Finish source/helper reads and the documentation sweep, then report only currently valid findings with exact paths, lines, quotes, severity, required changes, and checked-clean results.

## Relevant Files
- `/home/me/Documents/projects/teleframe/src/Teleframe/Backup/TelegramVault.php`: backup upload path, 512 KB part constant, >10 MB threshold, and currently corrected `file_total_parts` line.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/TelegramStoreChannel.php`: store publish/fetch/upload path, current multipart keys, and corrected `inputMediaDocument` construction.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Notify/MtProtoDocumentUploader.php`: sibling multipart uploader and correct `file_total_parts` reference.
- `/home/me/.local/share/opencode/tool-output/tool_0e2b24829001Qf6yWU6tVe3I7X`: saved complete output for commit `442be577`.
- `/home/me/Documents/projects/teleframe/tests/Backup/TelegramVaultUploadKeyTest.php`: regression coverage for declared upload encoding.
- `/home/me/Documents/projects/teleframe/tests/Support/FakeStoreApi.php`: store-path regression coverage.
- `/home/me/Documents/projects/teleframe/src/Core/MTProto/TL/TLRegistry.php`: live Telegram method fields.
- `/home/me/Documents/projects/teleframe/src/Schema/schema/sources/api.tl`: Telegram schema source.
- `/home/me/Documents/projects/teleframe/src/Schema/schema/sources/api_full.tl`: full Telegram schema source.
- `/home/me/Documents/projects/teleframe/src/Schema/schema/methods-mtproto.json`: generated method metadata.
- `/home/me/Documents/projects/teleframe/docs/**/*.md`: primary documentation sweep target.
- `/home/me/Documents/projects/teleframe/CHANGELOG.md`: release and historical claims.
- `/home/me/Documents/projects/teleframe/README.md`: operator-facing capability claims.
- `/home/me/Documents/projects/teleframe/AGENTS.md`: repository guidance potentially containing stale upload prose.
- `/home/me/Documents/projects/teleframe/graphify-out/`: generated architecture knowledge; use only for focused queries.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Complete a read-only L2 accuracy audit of backup/store-upload prose in `/home/me/Documents/projects/teleframe`.
- Report only current code/prose contradictions with exact evidence, severity, required changes, and a separate checked-and-clean list.

## Important Details
- Do not modify, create, or delete files; another agent is actively changing the tree.
- Do not run writing git commands: `git add`, `git commit`, `git checkout`, `git stash`, or `git restore`.
- Do not run tests, `vendor/bin/phpunit`, or `composer verify`; reason from source only.
- Bound every bash command with `timeout -k 5 <secs> <cmd>`.
- Remain a narrow L2 agent: continue the read-only audit directly without delegation or scope expansion.
- Scope: `docs/**/*.md`, `CHANGELOG.md`, `README.md`, `AGENTS.md`, and relevant `src/` docblocks concerning backup/store uploads.
- Truth sources: complete diffs/messages for `cab000e9` and `442be577`; current upload implementations, shared helpers, and registry/schema declarations.
- Findings must concern a number, capability, guarantee, method/key/API name, or default—not wording nits.
- Severity: HIGH = incorrect operator guidance/capability guarantee; MEDIUM = concrete factual inconsistency; LOW = informational.
- Current source baseline is `16bcc62e63bdd1ec9ec11b9aec4974eb6141006d` on `main`.
- `git status --short` shows only ` M AGENTS.md`; targeted source files have no working-tree diff. Recheck status before finalizing because the tree may move again.
- Earlier defects must not be reported as current: the vault now uses `file_total_parts`, and the store now constructs `inputMediaDocument` correctly.

## Work State
### Completed
- Checked user feedback; no new feedback was provided.
- Established source baseline:
  - HEAD: `16bcc62e63bdd1ec9ec11b9aec4974eb6141006d`
  - Branch: `main`
  - Status: only ` M AGENTS.md`
  - No diff for `TelegramVault.php`, `TelegramStoreChannel.php`, or `MtProtoDocumentUploader.php`
- Retrieved and saved the complete 1,078-line `442be577` output at `/home/me/.local/share/opencode/tool-output/tool_0e2b24829001Qf6yWU6tVe3I7X`.
- Reviewed `cab000e9ea37cb63dace6a46d1587a9e91261856` metadata and message:
  - Subject: `fix(backup): every backup over 10 MB threw, on a key the schema does not declare`
  - The former vault bug sent `total_parts`; the declared key is `file_total_parts`.
  - `TLEncoder::encodeObject()` drops the undeclared field and throws `TLEncoder: missing field 'file_total_parts' for upload.saveBigFilePart` on the first part.
  - Every backup over 10 MB failed; backups under 10 MB bypassed that branch.
  - Regression coverage reads the live registry and round-trips through real `TLEncoder`/`TLDecoder`.
- Confirmed `file_total_parts` declarations in:
  - `src/Schema/schema/sources/api.tl:2758`
  - `src/Schema/schema/sources/api_full.tl:2699`
  - `src/Core/MTProto/TL/TLRegistry.php:135`
  - `src/Schema/schema/methods-mtproto.json:33140`
- Verified current `TelegramVault.php` uses `PART_SIZE = 524288`, `BIG_FILE_THRESHOLD = 10485760`, and `$params['file_total_parts'] = $totalParts` at line 612.
- Verified current `TelegramStoreChannel.php` uses `'file_total_parts' => $totalParts` at line 347 and `'_' => 'inputMediaDocument'` at line 469; comments at lines 471–473 correctly explain removal of undeclared `document` and `force_file` fields.
- Established `TelegramStoreChannel.php:415` and `:423` are internal `ResilientCall` tuple keys, not MTProto wire keys; `ResilientCall::__invoke` forwards API parameters without encoding tuple keys itself.
- Verified `MtProtoDocumentUploader.php:21-29` correctly documents `upload.saveFilePart`, `upload.saveBigFilePart`, 512 KB parts, the >10 MB path, and `file_total_parts`.
- Completed a 9-construction-site/8-constructor sweep; found no `inputMediaPhoto` use, while adjacent `inputMediaUploadedDocument` use is correct.
- Made no file changes and ran no tests during this audit.

### Active
- Consume `/home/me/.local/share/opencode/tool-output/tool_0e2b24829001Qf6yWU6tVe3I7X` to inspect the complete `442be577` message/diff.
- Re-read `cab000e9` in bounded chunks where earlier output was truncated.
- Read complete surrounding sections of all three primary implementations, including totals behavior and docblocks.
- Inspect shared upload helpers and registry-driven encoding behavior.
- Inspect the working-tree `AGENTS.md` diff without altering it.
- Sweep documentation/docblocks for claims about backups, 10 MB, `upload.saveBigFilePart`, `total_parts`, `file_total_parts`, `inputMediaDocument`, `inputMediaUploadedDocument`, `force_file`, document locations, part sizes/counts, and total-size behavior.
- Validate candidate contradictions against the exact current lines and produce findings plus “WHAT I CHECKED AND FOUND CLEAN”.

### Blocked
- (none)

## Next Move
1. Consume the saved `442be577` output, retrieve `cab000e9` in bounded chunks, and finish source/helper plus documentation reads.
2. Validate currently surviving contradictions, then report exact paths, lines, quotes, severity, required changes, and checked-clean results.

## Relevant Files
- `/home/me/Documents/projects/teleframe/src/Teleframe/Backup/TelegramVault.php`: backup upload path, 512 KB parts, >10 MB threshold, and corrected `file_total_parts`.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/TelegramStoreChannel.php`: store publish/fetch/upload path, multipart keys, and corrected `inputMediaDocument` construction.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Notify/MtProtoDocumentUploader.php`: sibling multipart uploader and correct `file_total_parts` reference.
- `/home/me/.local/share/opencode/tool-output/tool_0e2b24829001Qf6yWU6tVe3I7X`: saved complete output for commit `442be577`.
- `/home/me/Documents/projects/teleframe/tests/Backup/TelegramVaultUploadKeyTest.php`: registry-driven regression coverage for declared upload encoding.
- `/home/me/Documents/projects/teleframe/tests/Support/FakeStoreApi.php`: store-path regression coverage.
- `/home/me/Documents/projects/teleframe/src/Core/MTProto/TL/TLRegistry.php`: live Telegram method fields.
- `/home/me/Documents/projects/teleframe/src/Schema/schema/sources/api.tl`: Telegram schema source.
- `/home/me/Documents/projects/teleframe/src/Schema/schema/sources/api_full.tl`: full Telegram schema source.
- `/home/me/Documents/projects/teleframe/src/Schema/schema/methods-mtproto.json`: generated method metadata.
- `/home/me/Documents/projects/teleframe/docs/**/*.md`: primary documentation sweep target.
- `/home/me/Documents/projects/teleframe/CHANGELOG.md`: release and historical claims.
- `/home/me/Documents/projects/teleframe/README.md`: operator-facing capability claims.
- `/home/me/Documents/projects/teleframe/AGENTS.md`: currently modified repository guidance requiring careful read-only inspection.
- `/home/me/Documents/projects/teleframe/graphify-out/`: generated architecture knowledge; use only for focused queries.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Complete a read-only L2 accuracy audit of backup/store-upload prose in `/home/me/Documents/projects/teleframe`.
- Report only current code/prose contradictions with exact evidence, severity, required changes, and a separate checked-and-clean list.

## Important Details
- Do not modify, create, or delete files; another agent is actively changing the tree.
- Do not run writing git commands: `git add`, `git commit`, `git checkout`, `git stash`, or `git restore`.
- Do not run tests, `vendor/bin/phpunit`, or `composer verify`; reason from source only.
- Bound every bash command with `timeout -k 5 <secs> <cmd>`.
- Remain a narrow L2 agent; continue directly without delegation or scope expansion.
- Scope: `docs/**/*.md`, `CHANGELOG.md`, `README.md`, `AGENTS.md`, and relevant `src/` docblocks concerning backup/store uploads.
- Truth sources: complete diffs/messages for `cab000e9` and `442be577`; current upload implementations, shared helpers, and registry/schema declarations.
- Findings must concern a number, capability, guarantee, method/key/API name, or default—not wording nits.
- Severity: HIGH = incorrect operator guidance/capability guarantee; MEDIUM = concrete factual inconsistency; LOW = informational.
- Current source baseline is `16bcc62e63bdd1ec9ec11b9aec4974eb6141006d` on `main`.
- Latest status check still shows only ` M AGENTS.md`; targeted source files have no working-tree diff. Recheck before finalizing because the tree may move.
- Do not report already-fixed defects as current: the vault now uses `file_total_parts`, and the store now constructs `inputMediaDocument` correctly.
- User directive: continue if next steps are known; ask for clarification only if genuinely unable to proceed.

## Work State
### Completed
- Checked user feedback twice; no new feedback was provided.
- Reconfirmed source baseline and clean targeted implementation files:
  - HEAD: `16bcc62e63bdd1ec9ec11b9aec4974eb6141006d`
  - Branch: `main`
  - Status: only ` M AGENTS.md`
  - No diff for `TelegramVault.php`, `TelegramStoreChannel.php`, or `MtProtoDocumentUploader.php`
- Retrieved and saved the complete 1,078-line `442be577` output at `/home/me/.local/share/opencode/tool-output/tool_0e2b24829001Qf6yWU6tVe3I7X`.
- Reviewed `cab000e9ea37cb63dace6a46d1587a9e91261856` metadata and message:
  - Subject: `fix(backup): every backup over 10 MB threw, on a key the schema does not declare`
  - Former vault bug sent `total_parts`; the declared key is `file_total_parts`.
  - `TLEncoder::encodeObject()` dropped the undeclared field and threw `TLEncoder: missing field 'file_total_parts' for upload.saveBigFilePart` on the first part.
  - Every backup over 10 MB failed; backups under 10 MB bypassed that branch.
  - Regression coverage reads the live registry and round-trips through real `TLEncoder`/`TLDecoder`.
- Confirmed `file_total_parts` declarations in:
  - `src/Schema/schema/sources/api.tl:2758`
  - `src/Schema/schema/sources/api_full.tl:2699`
  - `src/Core/MTProto/TL/TLRegistry.php:135`
  - `src/Schema/schema/methods-mtproto.json:33140`
- Verified current `TelegramVault.php` uses `PART_SIZE = 524288`, `BIG_FILE_THRESHOLD = 10485760`, and `$params['file_total_parts'] = $totalParts` at line 612.
- Verified current `TelegramStoreChannel.php` uses `'file_total_parts' => $totalParts` at line 347 and `'_' => 'inputMediaDocument'` at line 469; comments at lines 471–473 correctly explain removal of undeclared `document` and `force_file` fields.
- Established `TelegramStoreChannel.php:415` and `:423` are internal `ResilientCall` tuple keys, not MTProto wire keys; `ResilientCall::__invoke` forwards API parameters without encoding tuple keys itself.
- Verified `MtProtoDocumentUploader.php:21-29` correctly documents `upload.saveFilePart`, `upload.saveBigFilePart`, 512 KB parts, the >10 MB path, and `file_total_parts`.
- Completed a 9-construction-site/8-constructor sweep; found no `inputMediaPhoto` use, while adjacent `inputMediaUploadedDocument` use is correct.
- Began the documentation keyword sweep, surfacing claims for validation in `docs/backup.md`, `docs/verbatim-report.md`, `docs/reference/telegram-passport-official.md`, and `docs/superpowers/plans/2026-09-20-tstore-resume-handoff.md`.
- Made no file changes and ran no tests.

### Active
- Consume `/home/me/.local/share/opencode/tool-output/tool_0e2b24829001Qf6yWU6tVe3I7X` to inspect the complete `442be577` message/diff.
- Re-read `cab000e9` in bounded chunks where earlier output was truncated.
- Read complete surrounding sections of all three primary implementations, including totals behavior and docblocks.
- Inspect shared upload helpers and registry-driven encoding behavior.
- Inspect the working-tree `AGENTS.md` diff without altering it.
- Finish the documentation/docblock sweep for claims about backups, 10 MB, `upload.saveBigFilePart`, `total_parts`, `file_total_parts`, `inputMediaDocument`, `inputMediaUploadedDocument`, `force_file`, document locations, part sizes/counts, and total-size behavior.
- Validate candidate prose references, including:
  - `docs/backup.md:178`: 512 KB upload-part claim.
  - `docs/verbatim-report.md:339`: reference publishing without download/upload/temp file.
  - `docs/reference/telegram-passport-official.md:138`: files are JPG, max 10 MB.
  - `docs/superpowers/plans/2026-09-20-tstore-resume-handoff.md:80`: `saveBigFilePart`/`inputFileBig` and never buffering over one part.
- Validate surviving contradictions against exact current lines and prepare findings plus “WHAT I CHECKED AND FOUND CLEAN”.

### Blocked
- (none)

## Next Move
1. Consume the saved `442be577` output, retrieve `cab000e9` in bounded chunks, and finish source/helper plus `AGENTS.md` reads.
2. Validate the candidate documentation claims, recheck repository status, then report exact paths, lines, quotes, severity, required changes, and checked-clean results.

## Relevant Files
- `/home/me/Documents/projects/teleframe/src/Teleframe/Backup/TelegramVault.php`: backup upload path, 512 KB parts, >10 MB threshold, and corrected `file_total_parts`.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/TelegramStoreChannel.php`: store publish/fetch/upload path, multipart keys, and corrected `inputMediaDocument` construction.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Notify/MtProtoDocumentUploader.php`: sibling multipart uploader and correct `file_total_parts` reference.
- `/home/me/.local/share/opencode/tool-output/tool_0e2b24829001Qf6yWU6tVe3I7X`: saved complete output for commit `442be577`.
- `/home/me/Documents/projects/teleframe/tests/Backup/TelegramVaultUploadKeyTest.php`: registry-driven regression coverage for declared upload encoding.
- `/home/me/Documents/projects/teleframe/tests/Support/FakeStoreApi.php`: store-path regression coverage.
- `/home/me/Documents/projects/teleframe/src/Core/MTProto/TL/TLRegistry.php`: live Telegram method fields.
- `/home/me/Documents/projects/teleframe/src/Schema/schema/sources/api.tl`: Telegram schema source.
- `/home/me/Documents/projects/teleframe/src/Schema/schema/sources/api_full.tl`: full Telegram schema source.
- `/home/me/Documents/projects/teleframe/src/Schema/schema/methods-mtproto.json`: generated method metadata.
- `/home/me/Documents/projects/teleframe/docs/backup.md`: candidate 512 KB upload-part prose.
- `/home/me/Documents/projects/teleframe/docs/verbatim-report.md`: historical/current media-reference publishing claims.
- `/home/me/Documents/projects/teleframe/docs/reference/telegram-passport-official.md`: candidate JPG and 10 MB prose.
- `/home/me/Documents/projects/teleframe/docs/superpowers/plans/2026-09-20-tstore-resume-handoff.md`: candidate store-upload implementation claims.
- `/home/me/Documents/projects/teleframe/docs/**/*.md`: primary documentation sweep target.
- `/home/me/Documents/projects/teleframe/CHANGELOG.md`: release and historical claims.
- `/home/me/Documents/projects/teleframe/README.md`: operator-facing capability claims.
- `/home/me/Documents/projects/teleframe/AGENTS.md`: currently modified repository guidance requiring careful read-only inspection.
- `/home/me/Documents/projects/teleframe/graphify-out/`: generated architecture knowledge; use only for focused queries.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Complete a read-only L2 accuracy audit of backup/store-upload prose in `/home/me/Documents/projects/teleframe`.
- Report only current code/prose contradictions with exact evidence, severity, required changes, and a separate checked-and-clean list.

## Important Details
- Do not modify, create, or delete files; another agent is actively changing the tree.
- Do not run writing git commands: `git add`, `git commit`, `git checkout`, `git stash`, or `git restore`.
- Do not run tests, `vendor/bin/phpunit`, or `composer verify`; reason from source only.
- Bound every bash command with `timeout -k 5 <secs> <cmd>`.
- Remain a narrow L2 agent; continue directly without delegation or scope expansion.
- Scope: `docs/**/*.md`, `CHANGELOG.md`, `README.md`, `AGENTS.md`, and relevant `src/` docblocks concerning backup/store uploads.
- Truth sources: complete diffs/messages for `cab000e9` and `442be577`; current upload implementations, shared helpers, and registry/schema declarations.
- Findings must concern a number, capability, guarantee, method/key/API name, or default—not wording nits.
- Severity: HIGH = incorrect operator guidance/capability guarantee; MEDIUM = concrete factual inconsistency; LOW = informational.
- Current source baseline is `16bcc62e63bdd1ec9ec11b9aec4974eb6141006d` on `main`.
- Latest status still shows only ` M AGENTS.md`; `AGENTS.md` has 90 added lines. Targeted source files have no working-tree diff. Recheck before finalizing because the tree may move.
- Do not report already-fixed defects as current: the vault now uses `file_total_parts`, and the store now constructs `inputMediaDocument` correctly.
- User directive: continue if next steps are known; ask for clarification only if genuinely unable to proceed.

## Work State
### Completed
- Reconfirmed source baseline and working-tree state:
  - HEAD: `16bcc62e63bdd1ec9ec11b9aec4974eb6141006d`
  - Branch: `main`
  - Status: only ` M AGENTS.md`
  - No diff for `src/Teleframe/Backup/TelegramVault.php`, `src/Teleframe/Store/TelegramStoreChannel.php`, `src/Teleframe/Notify/MtProtoDocumentUploader.php`, `docs/`, `README.md`, or `CHANGELOG.md`
  - `AGENTS.md`: 90 insertions
- Retrieved and saved the complete 1,078-line output for commit `442be5773c1504031be311dea7548b385bd46ba1` at `/home/me/.local/share/opencode/tool-output/tool_0e2b24829001Qf6yWU6tVe3I7X`; read its opening section.
- Confirmed `442be577` fixes two formerly broken store-channel core paths:
  - `inputMediaDocument` used undeclared `document`/`force_file` keys instead of `id`.
  - The replacement value also had the wrong type: it passed an `inputDocumentFileLocation` where `InputDocument`/`inputDocument` was required.
  - The same undeclared `total_parts` defect affected every `putChunk`; corrected code uses `file_total_parts`.
- Reviewed `cab000e9ea37cb63dace6a46d1587a9e91261856` metadata and message:
  - Subject: `fix(backup): every backup over 10 MB threw, on a key the schema does not declare`
  - Former vault bug sent `total_parts`; the declared key is `file_total_parts`.
  - `TLEncoder::encodeObject()` dropped the undeclared field and threw `TLEncoder: missing field 'file_total_parts' for upload.saveBigFilePart` on the first part.
  - Every backup over 10 MB failed; backups under 10 MB bypassed that branch.
  - Regression coverage reads the live registry and round-trips through real `TLEncoder`/`TLDecoder`.
- Confirmed `file_total_parts` declarations in:
  - `src/Schema/schema/sources/api.tl:2758`
  - `src/Schema/schema/sources/api_full.tl:2699`
  - `src/Core/MTProto/TL/TLRegistry.php:135`
  - `src/Schema/schema/methods-mtproto.json:33140`
- Verified current `TelegramVault.php` uses `PART_SIZE = 524288`, `BIG_FILE_THRESHOLD = 10485760`, and `$params['file_total_parts'] = $totalParts` at line 612.
- Verified current `TelegramStoreChannel.php` uses `'file_total_parts' => $totalParts` at line 347 and `'_' => 'inputMediaDocument'` at line 469; comments at lines 471–473 correctly explain removal of undeclared `document` and `force_file` fields.
- Established `TelegramStoreChannel.php:415` and `:423` are internal `ResilientCall` tuple keys, not MTProto wire keys; `ResilientCall::__invoke` forwards API parameters without encoding tuple keys itself.
- Verified `MtProtoDocumentUploader.php:21-29` correctly documents `upload.saveFilePart`, `upload.saveBigFilePart`, 512 KB parts, the >10 MB path, and `file_total_parts`.
- Completed a 9-construction-site/8-constructor sweep; found no `inputMediaPhoto` use, while adjacent `inputMediaUploadedDocument` use is correct.
- Began the documentation keyword sweep, surfacing claims for validation in `docs/backup.md`, `docs/verbatim-report.md`, `docs/reference/telegram-passport-official.md`, and `docs/superpowers/plans/2026-09-20-tstore-resume-handoff.md`.
- Made no file changes and ran no tests.

### Active
- Finish consuming `/home/me/.local/share/opencode/tool-output/tool_0e2b24829001Qf6yWU6tVe3I7X`, especially the remainder of the `442be577` message and diff.
- Re-read `cab000e9` in bounded chunks where earlier output was truncated.
- Read complete surrounding sections of all three primary implementations, including totals behavior and docblocks.
- Inspect shared upload helpers and registry-driven encoding behavior.
- Inspect the 90-line working-tree `AGENTS.md` diff without altering it.
- Finish the documentation/docblock sweep for claims about backups, 10 MB, `upload.saveBigFilePart`, `total_parts`, `file_total_parts`, `inputMediaDocument`, `inputMediaUploadedDocument`, `force_file`, document locations, part sizes/counts, and total-size behavior.
- Validate candidate prose references, including:
  - `docs/backup.md:178`: 512 KB upload-part claim.
  - `docs/verbatim-report.md:339`: reference publishing without download/upload/temp file.
  - `docs/reference/telegram-passport-official.md:138`: files are JPG, max 10 MB.
  - `docs/superpowers/plans/2026-09-20-tstore-resume-handoff.md:80`: `saveBigFilePart`/`inputFileBig` and never buffering over one part.
- Validate surviving contradictions against exact current lines and prepare findings plus “WHAT I CHECKED AND FOUND CLEAN”.

### Blocked
- (none)

## Next Move
1. Consume the remaining `442be577` output, retrieve `cab000e9` in bounded chunks, and finish source/helper plus `AGENTS.md` reads.
2. Validate candidate documentation claims, recheck repository status, then report exact paths, lines, quotes, severity, required changes, and checked-clean results.

## Relevant Files
- `/home/me/Documents/projects/teleframe/src/Teleframe/Backup/TelegramVault.php`: backup upload path, 512 KB parts, >10 MB threshold, and corrected `file_total_parts`.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/TelegramStoreChannel.php`: store publish/fetch/upload path, multipart keys, and corrected `inputMediaDocument` construction.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Notify/MtProtoDocumentUploader.php`: sibling multipart uploader and correct `file_total_parts` reference.
- `/home/me/.local/share/opencode/tool-output/tool_0e2b24829001Qf6yWU6tVe3I7X`: saved complete output for commit `442be577`.
- `/home/me/Documents/projects/teleframe/tests/Backup/TelegramVaultUploadKeyTest.php`: registry-driven regression coverage for declared upload encoding.
- `/home/me/Documents/projects/teleframe/tests/Support/FakeStoreApi.php`: store-path regression coverage.
- `/home/me/Documents/projects/teleframe/src/Core/MTProto/TL/TLRegistry.php`: live Telegram method fields.
- `/home/me/Documents/projects/teleframe/src/Schema/schema/sources/api.tl`: Telegram schema source.
- `/home/me/Documents/projects/teleframe/src/Schema/schema/sources/api_full.tl`: full Telegram schema source.
- `/home/me/Documents/projects/teleframe/src/Schema/schema/methods-mtproto.json`: generated method metadata.
- `/home/me/Documents/projects/teleframe/docs/backup.md`: candidate 512 KB upload-part prose.
- `/home/me/Documents/projects/teleframe/docs/verbatim-report.md`: historical/current media-reference publishing claims.
- `/home/me/Documents/projects/teleframe/docs/reference/telegram-passport-official.md`: candidate JPG and 10 MB prose.
- `/home/me/Documents/projects/teleframe/docs/superpowers/plans/2026-09-20-tstore-resume-handoff.md`: candidate store-upload implementation claims.
- `/home/me/Documents/projects/teleframe/docs/**/*.md`: primary documentation sweep target.
- `/home/me/Documents/projects/teleframe/CHANGELOG.md`: release and historical claims.
- `/home/me/Documents/projects/teleframe/README.md`: operator-facing capability claims.
- `/home/me/Documents/projects/teleframe/AGENTS.md`: currently modified repository guidance requiring careful read-only inspection.
- `/home/me/Documents/projects/teleframe/graphify-out/`: generated architecture knowledge; use only for focused queries.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

Continuing the audit. Consuming the remaining `442be577` output and re-reading `cab000e9` in bounded chunks.

## Objective
- Complete a read-only L2 accuracy audit of backup/store-upload prose in `/home/me/Documents/projects/teleframe`.
- Report only current, evidence-backed code/prose contradictions with severity and required changes, plus a separate checked-and-clean list.

## Important Details
- Do not modify, create, or delete files; another agent is actively changing the tree.
- Do not run writing git commands: `git add`, `git commit`, `git checkout`, `git stash`, or `git restore`.
- Do not run tests, `vendor/bin/phpunit`, or `composer verify`; reason from source only.
- Bound every bash command with `timeout -k 5 <secs> <cmd>`.
- Remain a narrow L2 agent; continue directly without delegation or scope expansion.
- Scope: `docs/**/*.md`, `CHANGELOG.md`, `README.md`, `AGENTS.md`, and relevant `src/` docblocks concerning backup/store uploads.
- Truth sources: complete diffs/messages for `cab000e9ea37cb63dace6a46d1587a9e91261856` and `442be5773c1504031be311dea7548b385bd46ba1`; current upload implementations, shared helpers, and registry/schema declarations.
- Findings must concern a number, capability, guarantee, method/key/API name, or default—not wording nits.
- Severity: HIGH = incorrect operator guidance/capability guarantee; MEDIUM = concrete factual inconsistency; LOW = informational.
- At the last status check, HEAD was `16bcc62e63bdd1ec9ec11b9aec4974eb6141006d` on `main`; only `AGENTS.md` was modified, with 90 added lines. Recheck before finalizing because the tree may move.
- Do not report already-fixed defects as current: the vault now uses `file_total_parts`, and the store now constructs `inputMediaDocument` correctly.
- Commit-message test results are historical claims only; they were not rerun during this audit.

## Work State
### Completed
- Reconfirmed the prior source baseline and working-tree state:
  - HEAD: `16bcc62e63bdd1ec9ec11b9aec4974eb6141006d`
  - Branch: `main`
  - Status: only ` M AGENTS.md`
  - No working-tree diff for `src/Teleframe/Backup/TelegramVault.php`, `src/Teleframe/Store/TelegramStoreChannel.php`, `src/Teleframe/Notify/MtProtoDocumentUploader.php`, `docs/`, `README.md`, or `CHANGELOG.md`
  - `AGENTS.md`: 90 insertions
- Reviewed additional bounded portions of commit `442be5773c1504031be311dea7548b385bd46ba1` from `/home/me/.local/share/opencode/tool-output/tool_0e2b24829001Qf6yWU6tVe3I7X`, including lines 120–340.
- Confirmed `442be577` fixes two formerly broken store-channel core paths:
  - `inputMediaDocument` used undeclared `document`/`force_file` keys instead of `id`.
  - The replacement value also had the wrong type: it passed an `inputDocumentFileLocation` where `InputDocument`/`inputDocument` was required.
  - The same undeclared `total_parts` defect affected every `putChunk`; corrected code uses `file_total_parts`.
- Established that tuple keys in `TelegramStoreChannel.php:415` and `:423` are internal `ResilientCall` keys, not MTProto wire keys; `ResilientCall::__invoke` forwards API parameters without encoding tuple keys itself.
- Completed a 9-construction-site/8-constructor sweep:
  - No `inputMediaPhoto` use exists.
  - Adjacent `inputMediaUploadedDocument` use is correct.
- Verified current `TelegramVault.php` uses:
  - `PART_SIZE = 524288`
  - `BIG_FILE_THRESHOLD = 10485760`
  - `$params['file_total_parts'] = $totalParts` at line 612
- Verified current `TelegramStoreChannel.php` uses:
  - `'file_total_parts' => $totalParts` at line 347
  - `'_' => 'inputMediaDocument'` at line 469
  - Comments at lines 471–473 correctly explain removal of undeclared `document` and `force_file` fields
- Verified `MtProtoDocumentUploader.php:21-29` correctly documents `upload.saveFilePart`, `upload.saveBigFilePart`, 512 KB parts, the >10 MB path, and `file_total_parts`.
- Re-read the beginning and metadata of `cab000e9ea37cb63dace6a46d1587a9e91261856`:
  - Subject: `fix(backup): every backup over 10 MB threw, on a key the schema does not declare`
  - Former vault bug sent `total_parts`; the declared key is `file_total_parts`.
  - `TLEncoder::encodeObject()` dropped the undeclared field and threw `TLEncoder: missing field 'file_total_parts' for upload.saveBigFilePart` on the first part.
  - Every backup over 10 MB failed; backups under 10 MB bypassed that branch.
- Confirmed `file_total_parts` declarations in:
  - `src/Schema/schema/sources/api.tl:2758`
  - `src/Schema/schema/sources/api_full.tl:2699`
  - `src/Core/MTProto/TL/TLRegistry.php:135`
  - `src/Schema/schema/methods-mtproto.json:33140`
- Reviewed `442be577` evidence details:
  - The regression evidence encodes before auditing, reads `TLRegistry` at runtime, cross-checks the vendored `api.tl`, and round-trips through real `TLEncoder`/`TLDecoder`.
  - Commit-message falsification results: reverting `total_parts` caused 1 error and 2 failures; reverting `document`/`force_file` caused 1 error and 1 failure.
  - The commit reports 535 tests/2166 assertions in `tests/Store`, 550 tests across wider `FakeStoreApi` suites, phpstan L5 clean, and smoke exit 0; none were rerun.
- Identified a commit-reported latent issue to validate for audit relevance:
  - `MediaReference::fromIndexRow` accepts any database `media_type`, and `tf_store_media.media_type` is free-form `string(32)`.
  - A hypothetical `photo` row would publish as `inputMediaDocument` and be rejected.
  - Nothing reportedly writes `photo` today.
- Began the documentation keyword sweep, surfacing claims for validation in `docs/backup.md`, `docs/verbatim-report.md`, `docs/reference/telegram-passport-official.md`, and `docs/superpowers/plans/2026-09-20-tstore-resume-handoff.md`.
- Made no file changes and ran no tests.

### Active
- Finish reading `/home/me/.local/share/opencode/tool-output/tool_0e2b24829001Qf6yWU6tVe3I7X` beyond line 340 if further `442be577` evidence is needed.
- Re-read the full `cab000e9` message and diff in bounded chunks; the latest output was truncated near its falsification details.
- Read complete surrounding sections and docblocks for all three upload implementations, including total-size and part-count behavior.
- Inspect shared upload helpers and registry-driven encoding behavior.
- Inspect the 90-line working-tree `AGENTS.md` diff without altering it.
- Finish the documentation/docblock sweep for claims about backups, 10 MB, `upload.saveBigFilePart`, `total_parts`, `file_total_parts`, `inputMediaDocument`, `inputMediaUploadedDocument`, `force_file`, document locations, part sizes/counts, and total-size behavior.
- Validate candidate prose references:
  - `docs/backup.md:178`: 512 KB upload-part claim.
  - `docs/verbatim-report.md:339`: reference publishing without download/upload/temp file.
  - `docs/reference/telegram-passport-official.md:138`: files are JPG, max 10 MB.
  - `docs/superpowers/plans/2026-09-20-tstore-resume-handoff.md:80`: `saveBigFilePart`/`inputFileBig` and never buffering over one part.
- Determine whether the latent `MediaReference::fromIndexRow`/`media_type` behavior is a current L2 prose contradiction or only an informational source concern.
- Recheck repository status, then prepare exact findings and “WHAT I CHECKED AND FOUND CLEAN”.

### Blocked
- (none)

## Next Move
1. Consume any remaining `442be577` and `cab000e9` evidence in bounded chunks, then finish source/helper and `AGENTS.md` inspection.
2. Validate candidate documentation claims against current code, recheck repository status, and report exact paths, lines, quotes, severity, required changes, and checked-clean results.

## Relevant Files
- `/home/me/Documents/projects/teleframe/src/Teleframe/Backup/TelegramVault.php`: backup upload path, 512 KB parts, >10 MB threshold, and corrected `file_total_parts`.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/TelegramStoreChannel.php`: store publish/fetch/upload path, multipart keys, and corrected `inputMediaDocument` construction.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Notify/MtProtoDocumentUploader.php`: sibling multipart uploader and correct `file_total_parts` reference.
- `/home/me/.local/share/opencode/tool-output/tool_0e2b24829001Qf6yWU6tVe3I7X`: saved output for commit `442be577`; lines through 340 have been reviewed.
- `/home/me/Documents/projects/teleframe/tests/Backup/TelegramVaultUploadKeyTest.php`: registry-driven regression coverage for declared upload encoding.
- `/home/me/Documents/projects/teleframe/tests/Store/Evidence/StoreUploadConstructorEvidenceTest.php`: commit-reported runtime-encoding constructor evidence; exact path should be confirmed if cited.
- `/home/me/Documents/projects/teleframe/tests/Support/FakeStoreApi.php`: shared store-path regression support made tolerant of both relevant API shapes.
- `/home/me/Documents/projects/teleframe/src/Core/MTProto/TL/TLRegistry.php`: live Telegram method fields.
- `/home/me/Documents/projects/teleframe/src/Core/MTProto/TL/TLEncoder.php`: drops undeclared object fields and throws for missing required fields.
- `/home/me/Documents/projects/teleframe/src/Schema/schema/sources/api.tl`: Telegram schema source.
- `/home/me/Documents/projects/teleframe/src/Schema/schema/sources/api_full.tl`: full Telegram schema source.
- `/home/me/Documents/projects/teleframe/src/Schema/schema/methods-mtproto.json`: generated method metadata.
- `/home/me/Documents/projects/teleframe/docs/backup.md`: candidate 512 KB upload-part prose.
- `/home/me/Documents/projects/teleframe/docs/verbatim-report.md`: historical/current media-reference publishing claims.
- `/home/me/Documents/projects/teleframe/docs/reference/telegram-passport-official.md`: candidate JPG and 10 MB prose.
- `/home/me/Documents/projects/teleframe/docs/superpowers/plans/2026-09-20-tstore-resume-handoff.md`: candidate store-upload implementation claims.
- `/home/me/Documents/projects/teleframe/docs/**/*.md`: primary documentation sweep target.
- `/home/me/Documents/projects/teleframe/CHANGELOG.md`: release and historical claims.
- `/home/me/Documents/projects/teleframe/README.md`: operator-facing capability claims.
- `/home/me/Documents/projects/teleframe/AGENTS.md`: currently modified repository guidance requiring careful read-only inspection.
- `/home/me/Documents/projects/teleframe/graphify-out/`: generated architecture knowledge; use only for focused queries.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Complete a read-only L2 accuracy audit of backup/store-upload prose in `/home/me/Documents/projects/teleframe`.
- Report only current, evidence-backed contradictions involving numbers, capabilities, guarantees, names, keys, APIs, or defaults, plus a separate checked-and-clean list.

## Important Details
- Do not modify, create, or delete files; another agent is actively changing the tree.
- Do not run writing git commands: `git add`, `git commit`, `git checkout`, `git stash`, or `git restore`.
- Do not run tests, `vendor/bin/phpunit`, or `composer verify`; reason from source only.
- Bound every bash command with `timeout -k 5 <secs> <cmd>`.
- Remain a narrow L2 agent; continue directly without delegation or scope expansion.
- Scope: `docs/**/*.md`, `CHANGELOG.md`, `README.md`, `AGENTS.md`, and relevant `src/` docblocks concerning backup/store uploads.
- Truth sources: complete diffs/messages for `cab000e9ea37cb63dace6a46d1587a9e91261856` and `442be5773c1504031be311dea7548b385bd46ba1`; current upload implementations, shared helpers, and registry/schema declarations.
- Findings must concern a number, capability, guarantee, method/key/API name, or default—not wording nits.
- Severity: HIGH = incorrect operator guidance/capability guarantee; MEDIUM = concrete factual inconsistency; LOW = informational.
- Latest status: HEAD `16bcc62e` (`docs(goals): re-score Version One, and two scores went DOWN`) on `main`; ` M .gitlab-ci.yml` and ` M AGENTS.md`. This supersedes the earlier one-file status and must be rechecked before finalizing.
- Do not report already-fixed defects as current: vault now uses `file_total_parts`; store now constructs `inputMediaDocument` correctly.
- Commit-message test results are historical claims only; none were rerun.

## Work State
### Completed
- Confirmed the original baseline at `16bcc62e63bdd1ec9ec11b9aec4974eb6141006d`; later recheck found the same HEAD but both `.gitlab-ci.yml` and `AGENTS.md` modified.
- Reviewed bounded portions of commit `442be5773c1504031be311dea7548b385bd46ba1` from `/home/me/.local/share/opencode/tool-output/tool_0e2b24829001Qf6yWU6tVe3I7X`, through line 340.
- Confirmed `442be577` fixes:
  - `inputMediaDocument` using undeclared `document`/`force_file` keys instead of `id`.
  - Its earlier replacement passing an `inputDocumentFileLocation` where `InputDocument`/`inputDocument` was required.
  - Every `putChunk` using undeclared `total_parts`; current code uses `file_total_parts`.
- Established tuple keys in `TelegramStoreChannel.php:415` and `:423` are internal `ResilientCall` keys, not MTProto wire keys; `ResilientCall::__invoke` forwards API parameters without encoding tuple keys.
- Completed a 9-construction-site/8-constructor sweep:
  - No `inputMediaPhoto` use exists.
  - Adjacent `inputMediaUploadedDocument` use is correct.
- Verified `TelegramVault.php` uses:
  - `PART_SIZE = 524288`
  - `BIG_FILE_THRESHOLD = 10485760`
  - `$params['file_total_parts'] = $totalParts` at line 612.
- Verified `TelegramStoreChannel.php` uses:
  - `'file_total_parts' => $totalParts` at line 347.
  - `'_' => 'inputMediaDocument'` at line 469.
  - Correct comments at lines 471–473 explaining removal of undeclared `document` and `force_file`.
- Verified `MtProtoDocumentUploader.php:21-29` correctly documents `upload.saveFilePart`, `upload.saveBigFilePart`, 512 KB parts, the >10 MB path, and `file_total_parts`.
- Re-read `cab000e9ea37cb63dace6a46d1587a9e91261856` metadata:
  - Former vault bug sent `total_parts`; declared key is `file_total_parts`.
  - `TLEncoder::encodeObject()` dropped the undeclared field and threw `TLEncoder: missing field 'file_total_parts' for upload.saveBigFilePart` on the first part.
  - Every backup over 10 MB failed; backups under 10 MB bypassed that branch.
- Confirmed `file_total_parts` declarations in:
  - `src/Schema/schema/sources/api.tl:2758`
  - `src/Schema/schema/sources/api_full.tl:2699`
  - `src/Core/MTProto/TL/TLRegistry.php:135`
  - `src/Schema/schema/methods-mtproto.json:33140`
- Reviewed `442be577` evidence details:
  - Regression evidence encodes before auditing, reads `TLRegistry` at runtime, cross-checks vendored `api.tl`, and round-trips through real `TLEncoder`/`TLDecoder`.
  - Reverting `total_parts` produced 1 error and 2 failures; reverting `document`/`force_file` produced 1 error and 1 failure.
  - Commit reports 535 tests/2166 assertions in `tests/Store`, 550 tests across wider `FakeStoreApi` suites, PHPStan L5 clean, and smoke exit 0.
- Identified a latent source issue requiring relevance assessment:
  - `MediaReference::fromIndexRow` accepts any database `media_type`.
  - `tf_store_media.media_type` is free-form `string(32)`.
  - A hypothetical `photo` row would publish as `inputMediaDocument` and fail.
  - Nothing reportedly writes `photo` today.
- Inspected bounded documentation excerpts:
  - `docs/backup.md:1-60,300-420`: current architecture and passphrase-rotation trap; no contradiction identified in the viewed portion.
  - `docs/reference/telegram-passport-official.md:120-160`: “Files are JPG, max 10 MB” refers to Telegram Passport Bot API file credentials, not the backup uploader’s 10 MiB multipart threshold; checked clean for this audit.
  - `docs/superpowers/plans/2026-09-20-tstore-resume-handoff.md:60-110`: explicitly historical/untrusted plan; it says its listed files were not run and describes intended `saveBigFilePart`/`inputFileBig` behavior, not necessarily a current guarantee.
  - `docs/verbatim-report.md:320-360`: security-remediation and historical gate claims, not an upload contradiction. The prior candidate reference to line 339 as “reference publishing without download/upload/temp file” does not match this current excerpt and its line number/quote must be revalidated.
- Made no file changes and ran no tests.

### Active
- Read complete surrounding sections and docblocks for `TelegramStoreChannel.php`, `TelegramVault.php`, and `MtProtoDocumentUploader.php`, including exact total-size and part-count behavior.
- Inspect `MediaReference::fromIndexRow`, `tf_store_media` declarations, and `tests/Support/FakeStoreApi.php` tolerance logic.
- Finish any needed review beyond line 340 of the saved `442be577` output and the remaining `cab000e9` message/diff.
- Inspect the current working-tree diffs for `AGENTS.md` and `.gitlab-ci.yml` without altering them.
- Finish documentation/docblock sweep for:
  - Backup/store size thresholds.
  - 512 KB part size and part counts.
  - `upload.saveBigFilePart`.
  - `total_parts` versus `file_total_parts`.
  - `inputMediaDocument` versus `inputMediaUploadedDocument`.
  - Document constructors and locations.
  - “No download/upload/temp file” and related capability guarantees.
- Revalidate candidate locations, especially the stale `docs/verbatim-report.md:339` reference.
- Decide whether the free-form `media_type`/`photo` behavior is an informational source concern or a current prose contradiction.
- Recheck repository status before reporting.

### Blocked
- (none)

## Next Move
1. Read the remaining upload source, `MediaReference`, `FakeStoreApi`, helper, schema, and working-tree guidance in bounded chunks.
2. Validate all remaining documentation claims and candidate line numbers against current code.
3. Recheck status, then report exact findings by severity and a separate “WHAT I CHECKED AND FOUND CLEAN” list.

## Relevant Files
- `/home/me/Documents/projects/teleframe/src/Teleframe/Backup/TelegramVault.php`: backup upload path, 512 KB parts, >10 MB threshold, and corrected `file_total_parts`.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/TelegramStoreChannel.php`: store publish/fetch/upload path, multipart keys, and corrected `inputMediaDocument`.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Notify/MtProtoDocumentUploader.php`: sibling multipart uploader and correct `file_total_parts` reference.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/MediaReference.php`: candidate unrestricted `media_type` conversion behavior; exact path must be confirmed.
- `/home/me/Documents/projects/teleframe/tests/Support/FakeStoreApi.php`: shared store-path regression support and API-shape tolerance.
- `/home/me/Documents/projects/teleframe/tests/Backup/TelegramVaultUploadKeyTest.php`: registry-driven regression coverage for declared upload encoding.
- `/home/me/Documents/projects/teleframe/tests/Store/Evidence/StoreUploadConstructorEvidenceTest.php`: runtime-encoding constructor evidence; exact path should be confirmed before citation.
- `/home/me/.local/share/opencode/tool-output/tool_0e2b24829001Qf6yWU6tVe3I7X`: saved output for commit `442be577`; reviewed through line 340.
- `/home/me/Documents/projects/teleframe/src/Core/MTProto/TL/TLRegistry.php`: live Telegram method fields.
- `/home/me/Documents/projects/teleframe/src/Core/MTProto/TL/TLEncoder.php`: drops undeclared object fields and throws for missing required fields.
- `/home/me/Documents/projects/teleframe/src/Schema/schema/sources/api.tl`: Telegram schema source.
- `/home/me/Documents/projects/teleframe/src/Schema/schema/sources/api_full.tl`: full Telegram schema source.
- `/home/me/Documents/projects/teleframe/src/Schema/schema/methods-mtproto.json`: generated method metadata.
- `/home/me/Documents/projects/teleframe/docs/backup.md`: backup architecture, rotation warning, and candidate 512 KB prose.
- `/home/me/Documents/projects/teleframe/docs/verbatim-report.md`: historical/current claims; candidate line 339 requires revalidation.
- `/home/me/Documents/projects/teleframe/docs/reference/telegram-passport-official.md`: checked-clean Passport file-size/type claim.
- `/home/me/Documents/projects/teleframe/docs/superpowers/plans/2026-09-20-tstore-resume-handoff.md`: historical store implementation plan.
- `/home/me/Documents/projects/teleframe/docs/**/*.md`: primary documentation sweep target.
- `/home/me/Documents/projects/teleframe/CHANGELOG.md`: release and historical claims.
- `/home/me/Documents/projects/teleframe/README.md`: operator-facing capability claims.
- `/home/me/Documents/projects/teleframe/AGENTS.md`: currently modified repository guidance.
- `/home/me/Documents/projects/teleframe/.gitlab-ci.yml`: newly observed working-tree modification; inspect read-only if relevant.
- `/home/me/Documents/projects/teleframe/graphify-out/`: generated architecture knowledge; use only for focused queries.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Complete a read-only L2 accuracy audit of backup/store-upload prose in `/home/me/Documents/projects/teleframe`.
- Report only current, evidence-backed contradictions involving numbers, capabilities, guarantees, names, keys, APIs, or defaults, plus a separate checked-and-clean list.

## Important Details
- Do not modify, create, or delete files; another agent is actively changing the tree.
- Do not run writing git commands: `git add`, `git commit`, `git checkout`, `git stash`, or `git restore`.
- Do not run tests, `vendor/bin/phpunit`, or `composer verify`; reason from source only.
- Bound every bash command with `timeout -k 5 <secs> <cmd>`.
- Remain a narrow L2 agent; continue directly without delegation or scope expansion.
- Scope: `docs/**/*.md`, `CHANGELOG.md`, `README.md`, `AGENTS.md`, and relevant `src/` docblocks concerning backup/store uploads.
- Truth sources: complete diffs/messages for `cab000e9ea37cb63dace6a46d1587a9e91261856` and `442be5773c1504031be311dea7548b385bd46ba1`; current upload implementations, shared helpers, and registry/schema declarations.
- Findings must concern a number, capability, guarantee, method/key/API name, or default—not wording nits.
- Severity: HIGH = incorrect operator guidance/capability guarantee; MEDIUM = concrete factual inconsistency; LOW = informational.
- Latest observed status: HEAD `7df504d7` (`ci: the suite outgrew composer's 300s process timeout, and the gate went red on machine speed`) on `main`; only ` M AGENTS.md`. This supersedes the earlier `16bcc62e` status and must be rechecked before finalizing because the tree is changing.
- Do not report already-fixed defects as current: vault now uses `file_total_parts`; store now constructs `inputMediaDocument` correctly.
- Commit-message test results are historical claims only; none were rerun.

## Work State
### Completed
- Reviewed bounded portions of commit `442be5773c1504031be311dea7548b385bd46ba1` from `/home/me/.local/share/opencode/tool-output/tool_0e2b24829001Qf6yWU6tVe3I7X`, through line 340.
- Confirmed `442be577` fixes:
  - `inputMediaDocument` using undeclared `document`/`force_file` keys instead of `id`.
  - Its earlier replacement passing an `inputDocumentFileLocation` where `InputDocument`/`inputDocument` was required.
  - Every `putChunk` using undeclared `total_parts`; current code uses `file_total_parts`.
- Established tuple keys in `TelegramStoreChannel.php:415` and `:423` are internal `ResilientCall` keys, not MTProto wire keys; `ResilientCall::__invoke` forwards API parameters without encoding tuple keys.
- Completed a 9-construction-site/8-constructor sweep:
  - No `inputMediaPhoto` use exists.
  - Adjacent `inputMediaUploadedDocument` use is correct.
- Verified `TelegramVault.php` uses:
  - `PART_SIZE = 524288`
  - `BIG_FILE_THRESHOLD = 10485760`
  - `$params['file_total_parts'] = $totalParts` at line 612.
- Verified `TelegramStoreChannel.php` uses:
  - `'file_total_parts' => $totalParts` at line 347.
  - `'_' => 'inputMediaDocument'` at line 469.
  - Correct comments at lines 471–473 explaining removal of undeclared `document` and `force_file`.
- Verified `MtProtoDocumentUploader.php:21-29` correctly documents `upload.saveFilePart`, `upload.saveBigFilePart`, 512 KB parts, the >10 MB path, and `file_total_parts`.
- Re-read `cab000e9ea37cb63dace6a46d1587a9e91261856` metadata:
  - Former vault bug sent `total_parts`; declared key is `file_total_parts`.
  - `TLEncoder::encodeObject()` dropped the undeclared field and threw `TLEncoder: missing field 'file_total_parts' for upload.saveBigFilePart` on the first part.
  - Every backup over 10 MB failed; backups under 10 MB bypassed that branch.
- Confirmed `file_total_parts` declarations in:
  - `src/Schema/schema/sources/api.tl:2758`
  - `src/Schema/schema/sources/api_full.tl:2699`
  - `src/Core/MTProto/TL/TLRegistry.php:135`
  - `src/Schema/schema/methods-mtproto.json:33140`
- Reviewed `442be577` evidence details:
  - Regression evidence encodes before auditing, reads `TLRegistry` at runtime, cross-checks vendored `api.tl`, and round-trips through real `TLEncoder`/`TLDecoder`.
  - Reverting `total_parts` produced 1 error and 2 failures; reverting `document`/`force_file` produced 1 error and 1 failure.
  - Commit reports 535 tests/2166 assertions in `tests/Store`, 550 tests across wider `FakeStoreApi` suites, PHPStan L5 clean, and smoke exit 0.
- Identified a latent source issue requiring relevance assessment:
  - `MediaReference::fromIndexRow` accepts any database `media_type`.
  - `tf_store_media.media_type` is free-form `string(32)`.
  - A hypothetical `photo` row would publish as `inputMediaDocument` and fail.
  - Nothing reportedly writes `photo` today.
- Inspected documentation excerpts:
  - `docs/backup.md:1-60,300-420`: no contradiction identified in the viewed portion.
  - `docs/reference/telegram-passport-official.md:120-160`: “Files are JPG, max 10 MB” concerns Telegram Passport Bot API credentials, not the backup uploader’s 10 MiB multipart threshold; checked clean.
  - `docs/superpowers/plans/2026-09-20-tstore-resume-handoff.md:60-110`: explicitly historical/untrusted; not a current guarantee.
  - `docs/verbatim-report.md:320-360`: no upload contradiction; the alleged line 339 “without download/upload/temp file” claim does not match this excerpt and requires revalidation.
- Located `MediaReference.php` at `/home/me/Documents/projects/teleframe/src/Teleframe/Store/MediaReference.php`.
- Searched documentation for `total_parts|file_total_parts`:
  - `docs/quickstart.md:134,137` correctly uses `file_total_parts` and `inputFileBig`.
  - Other hits are a historical inspection report, a design statement using “total_parts” conceptually, and an internal subagent report; relevance still needs classification.
- Made no file changes and ran no tests.

### Active
- Read complete `MediaReference::fromIndexRow`, `tf_store_media` migration/declarations, and `tests/Support/FakeStoreApi.php` tolerance logic.
- Finish any needed review beyond line 340 of the saved `442be577` output and the remaining `cab000e9` message/diff.
- Inspect the current working-tree diff for `AGENTS.md` read-only.
- Finish documentation/docblock sweep for:
  - Backup/store size thresholds.
  - 512 KB part size and part counts.
  - `upload.saveBigFilePart`.
  - `total_parts` versus `file_total_parts`.
  - `inputMediaDocument` versus `inputMediaUploadedDocument`.
  - Document constructors and locations.
  - “No download/upload/temp file” and related capability guarantees.
- Classify remaining `total_parts` documentation hits and revalidate the stale `docs/verbatim-report.md:339` reference.
- Decide whether the free-form `media_type`/`photo` behavior is an informational source concern or a current prose contradiction.
- Recheck repository status before reporting.

### Blocked
- (none)

## Next Move
1. Read `MediaReference.php`, the `tf_store_media` migration, `FakeStoreApi.php`, and relevant helper/schema sections in bounded chunks.
2. Validate remaining documentation claims, recheck status, then report exact findings by severity and a separate “WHAT I CHECKED AND FOUND CLEAN” list.

## Relevant Files
- `/home/me/Documents/projects/teleframe/src/Teleframe/Backup/TelegramVault.php`: backup upload path, 512 KB parts, >10 MB threshold, and corrected `file_total_parts`.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/TelegramStoreChannel.php`: store publish/fetch/upload path, multipart keys, and corrected `inputMediaDocument`.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Notify/MtProtoDocumentUploader.php`: sibling multipart uploader and correct `file_total_parts` reference.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/MediaReference.php`: unrestricted `media_type` conversion behavior under review.
- `/home/me/Documents/projects/teleframe/tests/Support/FakeStoreApi.php`: shared regression support and API-shape tolerance.
- `/home/me/Documents/projects/teleframe/tests/Backup/TelegramVaultUploadKeyTest.php`: registry-driven upload-encoding regression coverage.
- `/home/me/Documents/projects/teleframe/tests/Store/Evidence/StoreUploadConstructorEvidenceTest.php`: runtime constructor encoding evidence; confirm exact path before citation.
- `/home/me/.local/share/opencode/tool-output/tool_0e2b24829001Qf6yWU6tVe3I7X`: saved `442be577` output reviewed through line 340.
- `/home/me/Documents/projects/teleframe/src/Core/MTProto/TL/TLRegistry.php`: live Telegram method fields.
- `/home/me/Documents/projects/teleframe/src/Core/MTProto/TL/TLEncoder.php`: drops undeclared object fields and throws for missing required fields.
- `/home/me/Documents/projects/teleframe/src/Schema/schema/sources/api.tl`: Telegram schema source.
- `/home/me/Documents/projects/teleframe/src/Schema/schema/sources/api_full.tl`: full Telegram schema source.
- `/home/me/Documents/projects/teleframe/src/Schema/schema/methods-mtproto.json`: generated method metadata.
- `/home/me/Documents/projects/teleframe/docs/backup.md`: backup architecture, rotation warning, and candidate 512 KB prose.
- `/home/me/Documents/projects/teleframe/docs/quickstart.md`: current `file_total_parts`/`inputFileBig` example.
- `/home/me/Documents/projects/teleframe/docs/verbatim-report.md`: candidate line 339 claim requires revalidation.
- `/home/me/Documents/projects/teleframe/docs/reference/telegram-passport-official.md`: checked-clean Passport file-size/type claim.
- `/home/me/Documents/projects/teleframe/docs/superpowers/plans/2026-09-20-tstore-resume-handoff.md`: historical store implementation plan.
- `/home/me/Documents/projects/teleframe/docs/**/*.md`: primary documentation sweep target.
- `/home/me/Documents/projects/teleframe/CHANGELOG.md`: release and historical claims.
- `/home/me/Documents/projects/teleframe/README.md`: operator-facing capability claims.
- `/home/me/Documents/projects/teleframe/AGENTS.md`: currently modified repository guidance.
- `/home/me/Documents/projects/teleframe/graphify-out/`: generated architecture knowledge; use only for focused queries.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Complete a read-only L2 accuracy audit of backup/store-upload prose in `/home/me/Documents/projects/teleframe`.
- Report only current, evidence-backed contradictions involving numbers, capabilities, guarantees, names, keys, APIs, or defaults, plus a separate checked-and-clean list.

## Important Details
- Do not modify, create, or delete files; another agent is actively changing the tree.
- Do not run writing Git commands: `git add`, `git commit`, `git checkout`, `git stash`, or `git restore`.
- Do not run tests, `vendor/bin/phpunit`, or `composer verify`; reason from source only.
- Bound every Bash command with `timeout -k 5 <secs> <cmd>`.
- Scope: `docs/**/*.md`, `CHANGELOG.md`, `README.md`, `AGENTS.md`, and relevant `src/` docblocks concerning backup/store uploads.
- Truth sources: complete diffs/messages for `cab000e9ea37cb63dace6a46d1587a9e91261856` and `442be5773c1504031be311dea7548b385bd46ba1`; current upload implementations, shared helpers, and registry/schema declarations.
- Findings must concern a number, capability, guarantee, method/key/API name, or default—not wording nits.
- Severity: HIGH = incorrect operator guidance/capability guarantee; MEDIUM = concrete factual inconsistency; LOW = informational.
- Do not report already-fixed defects as current: vault now uses `file_total_parts`; store now constructs `inputMediaDocument` correctly.
- Commit-message test results are historical claims only; none were rerun.
- Latest observed status: HEAD `7df504d7` (`ci: the suite outgrew composer's 300s process timeout, and the gate went red on machine speed`) on `main`; only ` M AGENTS.md`. Recheck before finalizing because the tree is changing.
- `MediaReference::fromIndexRow` may accept any database `media_type`; `tf_store_media.media_type` is free-form `string(32)`. A hypothetical `photo` row would publish as `inputMediaDocument` and fail, but no current writer of `photo` is known.

## Work State
### Completed
- Reviewed bounded portions of commit `442be5773c1504031be311dea7548b385bd46ba1` from `/home/me/.local/share/opencode/tool-output/tool_0e2b24829001Qf6yWU6tVe3I7X`, through line 340.
- Confirmed `442be577` fixes:
  - `inputMediaDocument` incorrectly used undeclared `document`/`force_file` keys instead of `id`.
  - An earlier replacement incorrectly passed an `inputDocumentFileLocation` where `InputDocument`/`inputDocument` was required.
  - Every `putChunk` incorrectly used undeclared `total_parts`; current code uses `file_total_parts`.
- Established tuple keys in `TelegramStoreChannel.php:415` and `:423` are internal `ResilientCall` keys, not MTProto wire keys; `ResilientCall::__invoke` forwards API parameters without encoding tuple keys.
- Completed a 9-construction-site/8-constructor sweep:
  - No `inputMediaPhoto` use exists.
  - Adjacent `inputMediaUploadedDocument` use is correct.
- Verified `TelegramVault.php` uses:
  - `PART_SIZE = 524288`
  - `BIG_FILE_THRESHOLD = 10485760`
  - `$params['file_total_parts'] = $totalParts` at line 612.
- Verified `TelegramStoreChannel.php` uses:
  - `'file_total_parts' => $totalParts` at line 347.
  - `'_' => 'inputMediaDocument'` at line 469.
  - Correct comments at lines 471–473 explaining removal of undeclared `document` and `force_file`.
- Verified `MtProtoDocumentUploader.php:21-29` correctly documents `upload.saveFilePart`, `upload.saveBigFilePart`, 512 KB parts, the >10 MB path, and `file_total_parts`.
- Re-read `cab000e9ea37cb63dace6a46d1587a9e91261856` metadata:
  - Former vault bug sent `total_parts`; declared key is `file_total_parts`.
  - `TLEncoder::encodeObject()` dropped the undeclared field and threw `TLEncoder: missing field 'file_total_parts' for upload.saveBigFilePart` on the first part.
  - Every backup over 10 MB failed; backups under 10 MB bypassed that branch.
- Confirmed `file_total_parts` declarations in:
  - `src/Schema/schema/sources/api.tl:2758`
  - `src/Schema/schema/sources/api_full.tl:2699`
  - `src/Core/MTProto/TL/TLRegistry.php:135`
  - `src/Schema/schema/methods-mtproto.json:33140`
- Reviewed `442be577` evidence details:
  - Regression evidence encodes before auditing, reads `TLRegistry` at runtime, cross-checks vendored `api.tl`, and round-trips through real `TLEncoder`/`TLDecoder`.
  - Reverting `total_parts` produced 1 error and 2 failures; reverting `document`/`force_file` produced 1 error and 1 failure.
  - Commit reports 535 tests/2166 assertions in `tests/Store`, 550 tests across wider `FakeStoreApi` suites, PHPStan L5 clean, and smoke exit 0.
- Inspected documentation excerpts:
  - `docs/backup.md:1-60,300-420`: no contradiction identified in the viewed portion.
  - `docs/reference/telegram-passport-official.md:120-160`: “Files are JPG, max 10 MB” concerns Telegram Passport Bot API credentials, not the backup uploader’s 10 MiB multipart threshold; checked clean.
  - `docs/superpowers/plans/2026-09-20-tstore-resume-handoff.md:60-110`: explicitly historical/untrusted; not a current guarantee.
  - `docs/verbatim-report.md:320-360`: no upload contradiction; the alleged line 339 “without download/upload/temp file” claim does not match the excerpt and requires revalidation.
- Located `/home/me/Documents/projects/teleframe/src/Teleframe/Store/MediaReference.php`; a bounded read was started, but displayed output was truncated at line 48, so the complete method remains to be reviewed.
- Searched documentation for `total_parts|file_total_parts`:
  - `docs/quickstart.md:134,137` correctly uses `file_total_parts` and `inputFileBig`.
  - Other hits are a historical inspection report, a design statement using “total_parts” conceptually, and an internal subagent report; relevance still needs classification.
- Made no file changes and ran no tests.

### Active
- Read the complete `MediaReference::fromIndexRow` implementation and relevant docblocks in bounded chunks.
- Read the `tf_store_media` migration/declarations and `tests/Support/FakeStoreApi.php` tolerance logic.
- Inspect the current working-tree diff for `AGENTS.md` read-only.
- Finish any needed review beyond line 340 of the saved `442be577` output and the remaining `cab000e9` message/diff.
- Finish documentation/docblock sweep for:
  - Backup/store size thresholds.
  - 512 KB part size and part counts.
  - `upload.saveBigFilePart`.
  - `total_parts` versus `file_total_parts`.
  - `inputMediaDocument` versus `inputMediaUploadedDocument`.
  - Document constructors and locations.
  - “No download/upload/temp file” and related capability guarantees.
- Classify remaining `total_parts` documentation hits and revalidate the stale `docs/verbatim-report.md:339` reference.
- Decide whether the free-form `media_type`/`photo` behavior is an informational source concern or a current prose contradiction.
- Recheck repository status before reporting.

### Blocked
- (none)

## Next Move
1. Read `MediaReference.php`, the `tf_store_media` migration, `FakeStoreApi.php`, and relevant helper/schema sections in bounded chunks; inspect the `AGENTS.md` diff.
2. Validate remaining documentation claims, recheck status, then report exact findings by severity and a separate “WHAT I CHECKED AND FOUND CLEAN” list.

## Relevant Files
- `/home/me/Documents/projects/teleframe/src/Teleframe/Backup/TelegramVault.php`: backup upload path, 512 KB parts, >10 MB threshold, and corrected `file_total_parts`.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/TelegramStoreChannel.php`: store publish/fetch/upload path, multipart keys, and corrected `inputMediaDocument`.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Notify/MtProtoDocumentUploader.php`: sibling multipart uploader and correct `file_total_parts` reference.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/MediaReference.php`: unrestricted `media_type` conversion behavior and capability docblock under review.
- `/home/me/Documents/projects/teleframe/tests/Support/FakeStoreApi.php`: shared regression support and API-shape tolerance.
- `/home/me/Documents/projects/teleframe/tests/Backup/TelegramVaultUploadKeyTest.php`: registry-driven upload-encoding regression coverage.
- `/home/me/Documents/projects/teleframe/tests/Store/Evidence/StoreUploadConstructorEvidenceTest.php`: runtime constructor encoding evidence; exact path still to be confirmed before citation.
- `/home/me/.local/share/opencode/tool-output/tool_0e2b24829001Qf6yWU6tVe3I7X`: saved `442be577` output reviewed through line 340.
- `/home/me/Documents/projects/teleframe/src/Core/MTProto/TL/TLRegistry.php`: live Telegram method fields.
- `/home/me/Documents/projects/teleframe/src/Core/MTProto/TL/TLEncoder.php`: drops undeclared object fields and throws for missing required fields.
- `/home/me/Documents/projects/teleframe/src/Schema/schema/sources/api.tl`: Telegram schema source.
- `/home/me/Documents/projects/teleframe/src/Schema/schema/sources/api_full.tl`: full Telegram schema source.
- `/home/me/Documents/projects/teleframe/src/Schema/schema/methods-mtproto.json`: generated method metadata.
- `/home/me/Documents/projects/teleframe/docs/backup.md`: backup architecture, rotation warning, and candidate 512 KB prose.
- `/home/me/Documents/projects/teleframe/docs/quickstart.md`: current `file_total_parts`/`inputFileBig` example.
- `/home/me/Documents/projects/teleframe/docs/verbatim-report.md`: candidate line 339 claim requires revalidation.
- `/home/me/Documents/projects/teleframe/docs/reference/telegram-passport-official.md`: checked-clean Passport file-size/type claim.
- `/home/me/Documents/projects/teleframe/docs/superpowers/plans/2026-09-20-tstore-resume-handoff.md`: historical store implementation plan.
- `/home/me/Documents/projects/teleframe/docs/**/*.md`: primary documentation sweep target.
- `/home/me/Documents/projects/teleframe/CHANGELOG.md`: release and historical claims.
- `/home/me/Documents/projects/teleframe/README.md`: operator-facing capability claims.
- `/home/me/Documents/projects/teleframe/AGENTS.md`: currently modified repository guidance.
- `/home/me/Documents/projects/teleframe/graphify-out/`: generated architecture knowledge; use only for focused queries.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Finish the read-only L2 accuracy audit of backup/store-upload prose in `/home/me/Documents/projects/teleframe`.
- Report only current, source-backed contradictions involving numbers, capabilities, guarantees, names, keys, APIs, or defaults, plus a separate checked-and-clean list.

## Important Details
- Do not modify, create, or delete files; another agent is actively changing the tree.
- Do not run writing Git commands: `git add`, `git commit`, `git checkout`, `git stash`, or `git restore`.
- Do not run tests, `vendor/bin/phpunit`, or `composer verify`; reason from source only.
- Bound every Bash command with `timeout -k 5 <secs> <cmd>`.
- Remain a bounded L2 audit and do not spawn further agents.
- Scope: `docs/**/*.md`, `CHANGELOG.md`, `README.md`, `AGENTS.md`, and relevant `src/` docblocks concerning backup/store uploads.
- Truth sources: complete diffs/messages for `cab000e9ea37cb63dace6a46d1587a9e91261856` and `442be5773c1504031be311dea7548b385bd46ba1`; current upload implementations, shared helpers, and registry/schema declarations.
- Findings must concern a number, capability, guarantee, method/key/API name, or default—not wording nits.
- Severity: HIGH = incorrect operator guidance/capability guarantee; MEDIUM = concrete factual inconsistency; LOW = informational.
- Do not report already-fixed defects as current: vault now uses `file_total_parts`; store now constructs `inputMediaDocument` correctly.
- Commit-message test results are historical claims only; none were rerun.
- Last fully observed repository state: HEAD `7df504d7` (`ci: the suite outgrew composer's 300s process timeout, and the gate went red on machine speed`) on `main`, with ` M AGENTS.md`; recheck because the tree is changing.
- `MediaReference::fromIndexRow` may accept any database `media_type`; `tf_store_media.media_type` is free-form `string(32)`. A hypothetical `photo` row would publish as `inputMediaDocument` and fail, but no current writer of `photo` is known.

## Work State
### Completed
- Reviewed the saved output for commit `442be5773c1504031be311dea7548b385bd46ba1` through line 340 at `/home/me/.local/share/opencode/tool-output/tool_0e2b24829001Qf6yWU6tVe3I7X`.
- Confirmed `442be577` fixes:
  - `inputMediaDocument` incorrectly used undeclared `document`/`force_file` keys instead of `id`.
  - An earlier replacement incorrectly passed an `inputDocumentFileLocation` where `InputDocument`/`inputDocument` was required.
  - Every `putChunk` incorrectly used undeclared `total_parts`; current code uses `file_total_parts`.
- Established that tuple keys in `TelegramStoreChannel.php:415` and `:423` are internal `ResilientCall` keys, not MTProto wire keys; `ResilientCall::__invoke` forwards API parameters without encoding tuple keys.
- Completed a 9-construction-site/8-constructor sweep:
  - No `inputMediaPhoto` use exists.
  - Adjacent `inputMediaUploadedDocument` use is correct.
- Verified `TelegramVault.php` uses:
  - `PART_SIZE = 524288`
  - `BIG_FILE_THRESHOLD = 10485760`
  - `$params['file_total_parts'] = $totalParts` at line 612.
- Verified `TelegramStoreChannel.php` uses:
  - `'file_total_parts' => $totalParts` at line 347.
  - `'_' => 'inputMediaDocument'` at line 469.
  - Correct comments at lines 471–473 explaining removal of undeclared `document` and `force_file`.
- Verified `MtProtoDocumentUploader.php:21-29` correctly documents `upload.saveFilePart`, `upload.saveBigFilePart`, 512 KB parts, the >10 MB path, and `file_total_parts`.
- Re-read `cab000e9ea37cb63dace6a46d1587a9e91261856` metadata:
  - Former vault bug sent `total_parts`; declared key is `file_total_parts`.
  - `TLEncoder::encodeObject()` dropped the undeclared field and threw `TLEncoder: missing field 'file_total_parts' for upload.saveBigFilePart` on the first part.
  - Every backup over 10 MB failed; backups under 10 MB bypassed that branch.
- Confirmed `file_total_parts` declarations in:
  - `src/Schema/schema/sources/api.tl:2758`
  - `src/Schema/schema/sources/api_full.tl:2699`
  - `src/Core/MTProto/TL/TLRegistry.php:135`
  - `src/Schema/schema/methods-mtproto.json:33140`
- Reviewed `442be577` evidence details:
  - Regression evidence encodes before auditing, reads `TLRegistry` at runtime, cross-checks vendored `api.tl`, and round-trips through real `TLEncoder`/`TLDecoder`.
  - Reverting `total_parts` produced 1 error and 2 failures; reverting `document`/`force_file` produced 1 error and 1 failure.
  - Commit reports 535 tests/2166 assertions in `tests/Store`, 550 tests across wider `FakeStoreApi` suites, PHPStan L5 clean, and smoke exit 0.
- Inspected documentation excerpts:
  - `docs/backup.md:1-60,300-420`: no contradiction identified in the viewed portion.
  - `docs/reference/telegram-passport-official.md:120-160`: “Files are JPG, max 10 MB” concerns Telegram Passport Bot API credentials, not the backup uploader’s 10 MiB multipart threshold; checked clean.
  - `docs/superpowers/plans/2026-09-20-tstore-resume-handoff.md:60-110`: explicitly historical/untrusted; not a current guarantee.
  - `docs/verbatim-report.md:320-360`: no upload contradiction; line 339 does contain the claim that `publishByReference()` performs no download/upload/temp file.
- Located the migration at `src/Laravel/Migrations/2026_09_20_000100_create_tf_store_tables.php`; `tf_store_media` begins at line 52.
- Read `MediaReference.php` through line 48, including its class-level no-download/no-re-upload claim, constants, private constructor, and the start of `fromIndexRow()`.
- Read the initial portion of `tests/Support/FakeStoreApi.php`, including its peer-partitioned virtual-wire and failure-injection documentation.
- Located current threshold/part documentation:
  - `docs/what-has-been-done.md:62`: 4 GiB premium / 2 GiB free and 512 KiB parts.
  - `docs/quickstart.md:124`: 512 KB parts and automatic big-file path above 10 MB.
  - `docs/store.md:27`: 512 KiB parts and Telegram cap math.
  - `docs/store.md:136`: indexed-file repost “no download, no re-upload”.
  - `docs/store.md:155`: `inputMediaDocument` served from Telegram’s existing copy.
  - `docs/verbatim-report.md:339`: media-hash publish with no download/upload/temp file.
- Made no file changes and ran no tests.

### Active
- Finish reading `MediaReference.php`, especially `fromIndexRow()`, wire-document construction, validation, and exact capability claims.
- Read the full `tf_store_media` migration and `tests/Support/FakeStoreApi.php` tolerance logic.
- Inspect the complete working-tree diff for `AGENTS.md`; only the initial red-lines section was visible.
- Finish review beyond line 340 of the saved `442be577` output and any remaining `cab000e9` message/diff.
- Finish the documentation/docblock sweep for:
  - Backup/store size thresholds.
  - 512 KB part size and part counts.
  - `upload.saveBigFilePart`.
  - `total_parts` versus `file_total_parts`.
  - `inputMediaDocument` versus `inputMediaUploadedDocument`.
  - Document constructors and locations.
  - “No download/upload/temp file” guarantees.
- Classify remaining `total_parts` documentation hits and validate the `docs/verbatim-report.md:339` capability claim against the actual send path.
- Decide whether free-form `media_type`/`photo` behavior is an informational source concern or a current prose contradiction.
- Recheck repository status before reporting.

### Blocked
- (none)

## Next Move
1. Read `MediaReference.php`, `tests/Support/FakeStoreApi.php`, `src/Laravel/Migrations/2026_09_20_000100_create_tf_store_tables.php`, and the complete `AGENTS.md` diff in bounded chunks.
2. Validate the remaining documentation claims, recheck status, then report exact findings by severity and a separate “WHAT I CHECKED AND FOUND CLEAN” list.

## Relevant Files
- `/home/me/Documents/projects/teleframe/src/Teleframe/Backup/TelegramVault.php`: backup upload path, 512 KiB parts, >10 MiB threshold, and corrected `file_total_parts`.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/TelegramStoreChannel.php`: store publish/fetch/upload path, multipart keys, and corrected `inputMediaDocument`.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Notify/MtProtoDocumentUploader.php`: sibling multipart uploader and correct `file_total_parts` reference.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/MediaReference.php`: unrestricted `media_type` conversion behavior and capability docblock under review.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_20_000100_create_tf_store_tables.php`: `tf_store_media` schema and free-form `media_type`.
- `/home/me/Documents/projects/teleframe/tests/Support/FakeStoreApi.php`: shared regression support, peer partitioning, and API-shape tolerance.
- `/home/me/Documents/projects/teleframe/tests/Backup/TelegramVaultUploadKeyTest.php`: registry-driven upload-encoding regression coverage.
- `/home/me/Documents/projects/teleframe/tests/Store/Evidence/StoreUploadConstructorEvidenceTest.php`: runtime constructor encoding evidence; exact path still to be confirmed.
- `/home/me/.local/share/opencode/tool-output/tool_0e2b24829001Qf6yWU6tVe3I7X`: saved `442be577` output reviewed through line 340.
- `/home/me/Documents/projects/teleframe/src/Core/MTProto/TL/TLRegistry.php`: live Telegram method fields.
- `/home/me/Documents/projects/teleframe/src/Core/MTProto/TL/TLEncoder.php`: drops undeclared object fields and throws for missing required fields.
- `/home/me/Documents/projects/teleframe/src/Schema/schema/sources/api.tl`: Telegram schema source.
- `/home/me/Documents/projects/teleframe/src/Schema/schema/sources/api_full.tl`: full Telegram schema source.
- `/home/me/Documents/projects/teleframe/src/Schema/schema/methods-mtproto.json`: generated method metadata.
- `/home/me/Documents/projects/teleframe/docs/backup.md`: backup architecture, rotation warning, and candidate 512 KiB prose.
- `/home/me/Documents/projects/teleframe/docs/quickstart.md`: current `file_total_parts`, `inputFileBig`, 512 KB, and >10 MB examples.
- `/home/me/Documents/projects/teleframe/docs/store.md`: store threshold, repost, and `inputMediaDocument` claims.
- `/home/me/Documents/projects/teleframe/docs/what-has-been-done.md`: current planner and part-size summary.
- `/home/me/Documents/projects/teleframe/docs/verbatim-report.md`: line 339 no-download/no-upload claim.
- `/home/me/Documents/projects/teleframe/docs/reference/telegram-passport-official.md`: checked-clean Passport file-size/type claim.
- `/home/me/Documents/projects/teleframe/docs/superpowers/plans/2026-09-20-tstore-resume-handoff.md`: historical store implementation plan.
- `/home/me/Documents/projects/teleframe/docs/**/*.md`: primary documentation sweep target.
- `/home/me/Documents/projects/teleframe/CHANGELOG.md`: release and historical claims.
- `/home/me/Documents/projects/teleframe/README.md`: operator-facing capability claims.
- `/home/me/Documents/projects/teleframe/AGENTS.md`: currently modified repository guidance.
- `/home/me/Documents/projects/teleframe/graphify-out/`: generated architecture knowledge; use only for focused queries.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Finish the read-only L2 accuracy audit of backup/store-upload prose in `/home/me/Documents/projects/teleframe`.
- Report only current, source-backed contradictions involving numbers, capabilities, guarantees, names, keys, APIs, or defaults, plus a separate checked-and-clean list.

## Important Details
- Do not modify, create, or delete files; another agent is actively changing the tree.
- Do not run writing Git commands: `git add`, `git commit`, `git checkout`, `git stash`, or `git restore`.
- Do not run tests, `vendor/bin/phpunit`, or `composer verify`; reason from source only.
- Bound every Bash command with `timeout -k 5 <secs> <cmd>`.
- Remain a bounded L2 audit and do not spawn further agents.
- Scope: `docs/**/*.md`, `CHANGELOG.md`, `README.md`, `AGENTS.md`, and relevant `src/` docblocks concerning backup/store uploads.
- Truth sources: complete diffs/messages for `cab000e9ea37cb63dace6a46d1587a9e91261856` and `442be5773c1504031be311dea7548b385bd46ba1`; current upload implementations, shared helpers, and registry/schema declarations.
- Findings must concern a number, capability, guarantee, method/key/API name, or default—not wording nits.
- Severity: HIGH = incorrect operator guidance/capability guarantee; MEDIUM = concrete factual inconsistency; LOW = informational.
- Do not report already-fixed defects as current: vault now uses `file_total_parts`; store now constructs `inputMediaDocument` correctly.
- Commit-message test results are historical claims only; none were rerun.
- Latest observed state: HEAD `7df504d7` (`ci: the suite outgrew composer's 300s process timeout, and the gate went red on machine speed`), with only ` M AGENTS.md`; recheck before reporting because the tree is changing.
- `MediaReference::fromIndexRow()` may accept any database `media_type`; `tf_store_media.media_type` is free-form `string(32)`. A hypothetical `photo` row would publish as `inputMediaDocument` and fail, but no current writer of `photo` is known.

## Work State
### Completed
- Reviewed saved output for `442be5773c1504031be311dea7548b385bd46ba1` through line 340 at `/home/me/.local/share/opencode/tool-output/tool_0e2b24829001Qf6yWU6tVe3I7X`.
- Confirmed `442be577` fixes:
  - Invalid `document`/`force_file` keys in `inputMediaDocument`; correct key is `id`.
  - Incorrect `inputDocumentFileLocation`; constructor requires `InputDocument`/`inputDocument`.
  - Incorrect `total_parts`; current code uses `file_total_parts`.
- Established tuple keys in `TelegramStoreChannel.php:415` and `:423` are internal `ResilientCall` keys, not MTProto wire keys; `ResilientCall::__invoke` forwards API parameters without encoding tuple keys.
- Completed a 9-construction-site/8-constructor sweep:
  - No `inputMediaPhoto` use exists.
  - Adjacent `inputMediaUploadedDocument` use is correct.
- Verified `TelegramVault.php` uses:
  - `PART_SIZE = 524288`
  - `BIG_FILE_THRESHOLD = 10485760`
  - `$params['file_total_parts'] = $totalParts` at line 612.
- Verified `TelegramStoreChannel.php` uses:
  - `'file_total_parts' => $totalParts` at line 347.
  - `'_' => 'inputMediaDocument'` at line 469.
  - Correct comments at lines 471–473 explaining removal of undeclared `document` and `force_file`.
- Verified `MtProtoDocumentUploader.php:21-29` correctly documents `upload.saveFilePart`, `upload.saveBigFilePart`, 512 KB parts, the >10 MB path, and `file_total_parts`.
- Re-read `cab000e9ea37cb63dace6a46d1587a9e91261856` metadata:
  - Former vault bug sent `total_parts`; declared key is `file_total_parts`.
  - `TLEncoder::encodeObject()` dropped the undeclared field and threw `TLEncoder: missing field 'file_total_parts' for upload.saveBigFilePart` on the first part.
  - Every backup over 10 MB failed; backups under 10 MB bypassed that branch.
- Confirmed `file_total_parts` declarations in:
  - `src/Schema/schema/sources/api.tl:2758`
  - `src/Schema/schema/sources/api_full.tl:2699`
  - `src/Core/MTProto/TL/TLRegistry.php:135`
  - `src/Schema/schema/methods-mtproto.json:33140`
- Reviewed `442be577` evidence details:
  - Regression evidence encodes before auditing, reads `TLRegistry` at runtime, cross-checks vendored `api.tl`, and round-trips through real `TLEncoder`/`TLDecoder`.
  - Reverting `total_parts` produced 1 error and 2 failures; reverting `document`/`force_file` produced 1 error and 1 failure.
  - Commit reports 535 tests/2166 assertions in `tests/Store`, 550 tests across wider `FakeStoreApi` suites, PHPStan L5 clean, and smoke exit 0.
- Inspected documentation excerpts:
  - `docs/backup.md:1-60,300-420`: no contradiction identified in the viewed portion.
  - `docs/reference/telegram-passport-official.md:120-160`: “Files are JPG, max 10 MB” concerns Telegram Passport Bot API credentials, not the uploader’s 10 MiB multipart threshold; checked clean.
  - `docs/superpowers/plans/2026-09-20-tstore-resume-handoff.md:60-110`: explicitly historical/untrusted; not a current guarantee.
  - `docs/verbatim-report.md:320-360`: no upload contradiction; line 339 claims `publishByReference()` performs no download/upload/temp file.
- Located migration at `src/Laravel/Migrations/2026_09_20_000100_create_tf_store_tables.php`; `tf_store_media` begins at line 52.
- Read the beginnings of `MediaReference.php` and the migration again, including the no-download/no-re-upload claim, private constructor, `fromIndexRow()`, bucket schema, and object schema.
- Rechecked repository status: HEAD remains `7df504d7`; only `AGENTS.md` is modified.
- Made no file changes and ran no tests.

### Active
- Finish reading `MediaReference.php`, especially `fromIndexRow()`, wire-document construction, validation, and exact capability claims; the latest tool output was truncated after line 48.
- Read the complete `tf_store_media` migration and `tests/Support/FakeStoreApi.php` tolerance/failure-injection logic; latest migration output was truncated near line 41.
- Inspect the complete working-tree diff for `AGENTS.md`; only the initial red-lines section was previously visible.
- Finish review beyond line 340 of the saved `442be577` output and any remaining `cab000e9` message/diff.
- Finish the documentation/docblock sweep for:
  - Backup/store size thresholds.
  - 512 KB part size and part counts.
  - `upload.saveBigFilePart`.
  - `total_parts` versus `file_total_parts`.
  - `inputMediaDocument` versus `inputMediaUploadedDocument`.
  - Document constructors and locations.
  - “No download/upload/temp file” guarantees.
- Classify remaining `total_parts` documentation hits and validate the `docs/verbatim-report.md:339` capability claim against the actual send path.
- Decide whether free-form `media_type`/`photo` behavior is an informational source concern or a current prose contradiction.
- Recheck repository status before reporting.

### Blocked
- (none)

## Next Move
1. Read the remaining portions of `MediaReference.php`, `tests/Support/FakeStoreApi.php`, `src/Laravel/Migrations/2026_09_20_000100_create_tf_store_tables.php`, and the complete `AGENTS.md` diff in bounded chunks.
2. Validate remaining documentation claims, recheck status, then report exact findings by severity and a separate “WHAT I CHECKED AND FOUND CLEAN” list.

## Relevant Files
- `/home/me/Documents/projects/teleframe/src/Teleframe/Backup/TelegramVault.php`: backup upload path, 512 KiB parts, >10 MiB threshold, and corrected `file_total_parts`.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/TelegramStoreChannel.php`: store publish/fetch/upload path, multipart keys, and corrected `inputMediaDocument`.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/MediaReference.php`: unrestricted `media_type` conversion and capability docblock under review.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_20_000100_create_tf_store_tables.php`: `tf_store_media` schema and free-form `media_type`.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Notify/MtProtoDocumentUploader.php`: sibling multipart uploader and correct `file_total_parts` reference.
- `/home/me/Documents/projects/teleframe/tests/Support/FakeStoreApi.php`: shared regression support, peer partitioning, and API-shape tolerance.
- `/home/me/Documents/projects/teleframe/tests/Backup/TelegramVaultUploadKeyTest.php`: registry-driven upload-encoding regression coverage.
- `/home/me/Documents/projects/teleframe/tests/Store/Evidence/StoreUploadConstructorEvidenceTest.php`: runtime constructor encoding evidence; exact path still to be confirmed.
- `/home/me/.local/share/opencode/tool-output/tool_0e2b24829001Qf6yWU6tVe3I7X`: saved `442be577` output reviewed through line 340.
- `/home/me/Documents/projects/teleframe/src/Core/MTProto/TL/TLRegistry.php`: live Telegram method fields.
- `/home/me/Documents/projects/teleframe/src/Core/MTProto/TL/TLEncoder.php`: drops undeclared object fields and throws for missing required fields.
- `/home/me/Documents/projects/teleframe/src/Schema/schema/sources/api.tl`: Telegram schema source.
- `/home/me/Documents/projects/teleframe/src/Schema/schema/sources/api_full.tl`: full Telegram schema source.
- `/home/me/Documents/projects/teleframe/src/Schema/schema/methods-mtproto.json`: generated method metadata.
- `/home/me/Documents/projects/teleframe/docs/backup.md`: backup architecture, rotation warning, and candidate 512 KiB prose.
- `/home/me/Documents/projects/teleframe/docs/quickstart.md`: current `file_total_parts`, `inputFileBig`, 512 KB, and >10 MB examples.
- `/home/me/Documents/projects/teleframe/docs/store.md`: store threshold, repost, and `inputMediaDocument` claims.
- `/home/me/Documents/projects/teleframe/docs/what-has-been-done.md`: planner and part-size summary.
- `/home/me/Documents/projects/teleframe/docs/verbatim-report.md`: line 339 no-download/no-upload claim.
- `/home/me/Documents/projects/teleframe/docs/reference/telegram-passport-official.md`: checked-clean Passport file-size/type claim.
- `/home/me/Documents/projects/teleframe/docs/superpowers/plans/2026-09-20-tstore-resume-handoff.md`: historical store implementation plan.
- `/home/me/Documents/projects/teleframe/docs/**/*.md`: primary documentation sweep target.
- `/home/me/Documents/projects/teleframe/CHANGELOG.md`: release and historical claims.
- `/home/me/Documents/projects/teleframe/README.md`: operator-facing capability claims.
- `/home/me/Documents/projects/teleframe/AGENTS.md`: currently modified repository guidance.
- `/home/me/Documents/projects/teleframe/graphify-out/`: generated architecture knowledge; use only for focused queries.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Finish the read-only L2 accuracy audit of backup/store-upload prose in `/home/me/Documents/projects/teleframe`.
- Report only current, source-backed contradictions involving numbers, capabilities, guarantees, names, keys, APIs, or defaults, plus a separate checked-and-clean list.

## Important Details
- User requested autonomous continuation; ask only if genuinely unable to proceed.
- Do not modify, create, or delete files; another agent is actively changing the tree.
- Do not run writing Git commands: `git add`, `git commit`, `git checkout`, `git stash`, or `git restore`.
- Do not run tests, `vendor/bin/phpunit`, or `composer verify`; reason from source only.
- Bound every Bash command with `timeout -k 5 <secs> <cmd>`.
- Remain a bounded L2 audit and do not spawn further agents.
- Scope: `docs/**/*.md`, `CHANGELOG.md`, `README.md`, `AGENTS.md`, and relevant `src/` docblocks concerning backup/store uploads.
- Truth sources: complete diffs/messages for `cab000e9ea37cb63dace6a46d1587a9e91261856` and `442be5773c1504031be311dea7548b385bd46ba1`; current upload implementations, shared helpers, and registry/schema declarations.
- Findings must concern a number, capability, guarantee, method/key/API name, or default—not wording nits.
- Severity: HIGH = incorrect operator guidance/capability guarantee; MEDIUM = concrete factual inconsistency; LOW = informational.
- Do not report already-fixed defects as current: vault uses `file_total_parts`; store constructs `inputMediaDocument` correctly.
- Commit-message test results are historical claims only; none were rerun.
- Latest observed state: HEAD `7df504d7` (`ci: the suite outgrew composer's 300s process timeout, and the gate went red on machine speed`), with only ` M AGENTS.md`; recheck before reporting because the tree is changing.
- The uncommitted `AGENTS.md` diff begins with new red-line agent guidance; only the opening section has been viewed, not the complete diff.
- `MediaReference::fromIndexRow()` may accept any database `media_type`; `tf_store_media.media_type` is free-form `string(32)`. A hypothetical `photo` row would publish as `inputMediaDocument` and fail, but no current writer of `photo` is known.

## Work State
### Completed
- Reviewed saved output for `442be5773c1504031be311dea7548b385bd46ba1` through line 340 at `/home/me/.local/share/opencode/tool-output/tool_0e2b24829001Qf6yWU6tVe3I7X`.
- Confirmed `442be577` fixes:
  - Invalid `document`/`force_file` keys in `inputMediaDocument`; correct key is `id`.
  - Incorrect `inputDocumentFileLocation`; constructor requires `InputDocument`/`inputDocument`.
  - Incorrect `total_parts`; current code uses `file_total_parts`.
- Established tuple keys in `TelegramStoreChannel.php:415` and `:423` are internal `ResilientCall` keys, not MTProto wire keys; `ResilientCall::__invoke` forwards API parameters without encoding tuple keys.
- Completed a 9-construction-site/8-constructor sweep:
  - No `inputMediaPhoto` use exists.
  - Adjacent `inputMediaUploadedDocument` use is correct.
- Verified `TelegramVault.php` uses:
  - `PART_SIZE = 524288`
  - `BIG_FILE_THRESHOLD = 10485760`
  - `$params['file_total_parts'] = $totalParts` at line 612.
- Verified `TelegramStoreChannel.php` uses:
  - `'file_total_parts' => $totalParts` at line 347.
  - `'_' => 'inputMediaDocument'` at line 469.
  - Correct comments at lines 471–473 explaining removal of undeclared `document` and `force_file`.
- Verified `MtProtoDocumentUploader.php:21-29` correctly documents `upload.saveFilePart`, `upload.saveBigFilePart`, 512 KB parts, the >10 MB path, and `file_total_parts`.
- Re-read `cab000e9ea37cb63dace6a46d1587a9e91261856` metadata:
  - Former vault bug sent `total_parts`; declared key is `file_total_parts`.
  - `TLEncoder::encodeObject()` dropped the undeclared field and threw `TLEncoder: missing field 'file_total_parts' for upload.saveBigFilePart` on the first part.
  - Every backup over 10 MB failed; backups under 10 MB bypassed that branch.
- Confirmed `file_total_parts` declarations in:
  - `src/Schema/schema/sources/api.tl:2758`
  - `src/Schema/schema/sources/api_full.tl:2699`
  - `src/Core/MTProto/TL/TLRegistry.php:135`
  - `src/Schema/schema/methods-mtproto.json:33140`
- Reviewed `442be577` evidence details:
  - Regression evidence encodes before auditing, reads `TLRegistry` at runtime, cross-checks vendored `api.tl`, and round-trips through real `TLEncoder`/`TLDecoder`.
  - Reverting `total_parts` produced 1 error and 2 failures; reverting `document`/`force_file` produced 1 error and 1 failure.
  - Commit reports 535 tests/2166 assertions in `tests/Store`, 550 tests across wider `FakeStoreApi` suites, PHPStan L5 clean, and smoke exit 0.
- Inspected documentation excerpts:
  - `docs/backup.md:1-60,300-420`: no contradiction identified in the viewed portion.
  - `docs/reference/telegram-passport-official.md:120-160`: “Files are JPG, max 10 MB” concerns Telegram Passport Bot API credentials, not the uploader’s 10 MiB multipart threshold; checked clean.
  - `docs/superpowers/plans/2026-09-20-tstore-resume-handoff.md:60-110`: explicitly historical/untrusted; not a current guarantee.
  - `docs/verbatim-report.md:320-360`: no upload contradiction; line 339 claims `publishByReference()` performs no download/upload/temp file.
- Located migration at `src/Laravel/Migrations/2026_09_20_000100_create_tf_store_tables.php`; `tf_store_media` begins at line 52.
- Re-read the beginnings of `MediaReference.php` and the migration, including the no-download/no-re-upload claim, private constructor, `fromIndexRow()`, bucket schema, and object schema; outputs were truncated after lines 48 and 41 respectively.
- Rechecked repository status: HEAD remains `7df504d7`; only `AGENTS.md` is modified.
- Made no file changes and ran no tests.

### Active
- Finish reading `MediaReference.php`, especially `fromIndexRow()`, wire-document construction, validation, and exact capability claims.
- Read the complete `tf_store_media` migration and `tests/Support/FakeStoreApi.php` tolerance/failure-injection logic.
- Inspect the complete working-tree diff for `AGENTS.md`; only the initial red-lines section is visible.
- Finish review beyond line 340 of the saved `442be577` output and any remaining `cab000e9` message/diff.
- Finish the documentation/docblock sweep for:
  - Backup/store size thresholds.
  - 512 KB part size and part counts.
  - `upload.saveBigFilePart`.
  - `total_parts` versus `file_total_parts`.
  - `inputMediaDocument` versus `inputMediaUploadedDocument`.
  - Document constructors and locations.
  - “No download/upload/temp file” guarantees.
- Classify remaining `total_parts` documentation hits and validate the `docs/verbatim-report.md:339` capability claim against the actual send path.
- Decide whether free-form `media_type`/`photo` behavior is an informational source concern or a current prose contradiction.
- Recheck repository status before reporting.

### Blocked
- (none)

## Next Move
1. Read the remaining portions of `MediaReference.php`, `tests/Support/FakeStoreApi.php`, `src/Laravel/Migrations/2026_09_20_000100_create_tf_store_tables.php`, and the complete `AGENTS.md` diff in bounded chunks.
2. Validate remaining documentation claims, recheck status, then report exact findings by severity and a separate “WHAT I CHECKED AND FOUND CLEAN” list.

## Relevant Files
- `/home/me/Documents/projects/teleframe/src/Teleframe/Backup/TelegramVault.php`: backup upload path, 512 KiB parts, >10 MiB threshold, and corrected `file_total_parts`.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/TelegramStoreChannel.php`: store publish/fetch/upload path, multipart keys, and corrected `inputMediaDocument`.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/MediaReference.php`: unrestricted `media_type` conversion and capability docblock under review.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_20_000100_create_tf_store_tables.php`: `tf_store_media` schema and free-form `media_type`.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Notify/MtProtoDocumentUploader.php`: sibling multipart uploader and correct `file_total_parts` reference.
- `/home/me/Documents/projects/teleframe/tests/Support/FakeStoreApi.php`: shared regression support, peer partitioning, tolerance, and failure injection.
- `/home/me/Documents/projects/teleframe/tests/Backup/TelegramVaultUploadKeyTest.php`: registry-driven upload-encoding regression coverage.
- `/home/me/Documents/projects/teleframe/tests/Store/Evidence/StoreUploadConstructorEvidenceTest.php`: runtime constructor encoding evidence; exact path still to be confirmed.
- `/home/me/.local/share/opencode/tool-output/tool_0e2b24829001Qf6yWU6tVe3I7X`: saved `442be577` output reviewed through line 340.
- `/home/me/Documents/projects/teleframe/src/Core/MTProto/TL/TLRegistry.php`: live Telegram method fields.
- `/home/me/Documents/projects/teleframe/src/Core/MTProto/TL/TLEncoder.php`: drops undeclared object fields and throws for missing required fields.
- `/home/me/Documents/projects/teleframe/src/Schema/schema/sources/api.tl`: Telegram schema source.
- `/home/me/Documents/projects/teleframe/src/Schema/schema/sources/api_full.tl`: full Telegram schema source.
- `/home/me/Documents/projects/teleframe/src/Schema/schema/methods-mtproto.json`: generated method metadata.
- `/home/me/Documents/projects/teleframe/docs/backup.md`: backup architecture, rotation warning, and candidate 512 KiB prose.
- `/home/me/Documents/projects/teleframe/docs/quickstart.md`: current `file_total_parts`, `inputFileBig`, 512 KB, and >10 MB examples.
- `/home/me/Documents/projects/teleframe/docs/store.md`: store threshold, repost, and `inputMediaDocument` claims.
- `/home/me/Documents/projects/teleframe/docs/what-has-been-done.md`: planner and part-size summary.
- `/home/me/Documents/projects/teleframe/docs/verbatim-report.md`: line 339 no-download/no-upload claim.
- `/home/me/Documents/projects/teleframe/docs/reference/telegram-passport-official.md`: checked-clean Passport file-size/type claim.
- `/home/me/Documents/projects/teleframe/docs/superpowers/plans/2026-09-20-tstore-resume-handoff.md`: historical store implementation plan.
- `/home/me/Documents/projects/teleframe/docs/**/*.md`: primary documentation sweep target.
- `/home/me/Documents/projects/teleframe/CHANGELOG.md`: release and historical claims.
- `/home/me/Documents/projects/teleframe/README.md`: operator-facing capability claims.
- `/home/me/Documents/projects/teleframe/AGENTS.md`: currently modified repository guidance; complete diff pending.
- `/home/me/Documents/projects/teleframe/graphify-out/`: generated architecture knowledge; use only for focused queries.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Finish the read-only L2 accuracy audit of backup/store-upload prose in `/home/me/Documents/projects/teleframe`.
- Report current source-backed contradictions separately from checked-and-clean claims.

## Important Details
- Continue autonomously; ask only if genuinely unable to proceed.
- Do not modify, create, or delete files; another agent is actively changing the tree.
- Do not run writing Git commands: `git add`, `git commit`, `git checkout`, `git stash`, or `git restore`.
- Do not run tests, `vendor/bin/phpunit`, or `composer verify`; reason from source only.
- Bound every Bash command with `timeout -k 5 <secs> <cmd>`.
- Remain a bounded L2 audit; do not spawn further agents.
- Scope: `docs/**/*.md`, `CHANGELOG.md`, `README.md`, `AGENTS.md`, and relevant `src/` docblocks concerning backup/store uploads.
- Truth sources: complete diffs/messages for `cab000e9ea37cb63dace6a46d1587a9e91261856` and `442be5773c1504031be311dea7548b385bd46ba1`; current upload implementations, shared helpers, registry/schema declarations.
- Findings must concern a number, capability, guarantee, method/key/API name, or default—not wording nits.
- Severity: HIGH = incorrect operator guidance/capability guarantee; MEDIUM = concrete factual inconsistency; LOW = informational.
- Do not report already-fixed defects as current: vault uses `file_total_parts`; store constructs `inputMediaDocument` correctly.
- Commit-message test results are historical claims only; none were rerun.
- Latest observed state: HEAD `7df504d7` (`ci: the suite outgrew composer's 300s process timeout, and the gate went red on machine speed`), with only ` M AGENTS.md`; recheck before reporting because the tree is changing.
- The uncommitted `AGENTS.md` diff begins with new red-line agent guidance; only the opening section has been viewed.
- `MediaReference::fromIndexRow()` may accept any database `media_type`; `tf_store_media.media_type` is free-form `string(32)`. A hypothetical `photo` row would publish as `inputMediaDocument` and fail, but no current writer of `photo` is known.

## Work State
### Completed
- Reviewed saved output for `442be5773c1504031be311dea7548b385bd46ba1` through line 340 at `/home/me/.local/share/opencode/tool-output/tool_0e2b24829001Qf6yWU6tVe3I7X`.
- Confirmed `442be577` fixes:
  - Invalid `document`/`force_file` keys in `inputMediaDocument`; correct key is `id`.
  - Incorrect `inputDocumentFileLocation`; constructor requires `InputDocument`/`inputDocument`.
  - Incorrect `total_parts`; current code uses `file_total_parts`.
- Established tuple keys in `TelegramStoreChannel.php:415` and `:423` are internal `ResilientCall` keys, not MTProto wire keys; `ResilientCall::__invoke` forwards API parameters without encoding tuple keys.
- Completed a 9-construction-site/8-constructor sweep:
  - No `inputMediaPhoto` use exists.
  - Adjacent `inputMediaUploadedDocument` use is correct.
- Verified `TelegramVault.php` uses:
  - `PART_SIZE = 524288`
  - `BIG_FILE_THRESHOLD = 10485760`
  - `$params['file_total_parts'] = $totalParts` at line 612.
- Verified `TelegramStoreChannel.php` uses:
  - `'file_total_parts' => $totalParts` at line 347.
  - `'_' => 'inputMediaDocument'` at line 469.
  - Correct comments at lines 471–473 explaining removal of undeclared `document` and `force_file`.
- Verified `MtProtoDocumentUploader.php:21-29` correctly documents `upload.saveFilePart`, `upload.saveBigFilePart`, 512 KB parts, the >10 MB path, and `file_total_parts`.
- Re-read `cab000e9ea37cb63dace6a46d1587a9e91261856` metadata:
  - Former vault bug sent `total_parts`; declared key is `file_total_parts`.
  - `TLEncoder::encodeObject()` dropped the undeclared field and threw `TLEncoder: missing field 'file_total_parts' for upload.saveBigFilePart` on the first part.
  - Every backup over 10 MB failed; backups under 10 MB bypassed that branch.
- Confirmed `file_total_parts` declarations in:
  - `src/Schema/schema/sources/api.tl:2758`
  - `src/Schema/schema/sources/api_full.tl:2699`
  - `src/Core/MTProto/TL/TLRegistry.php:135`
  - `src/Schema/schema/methods-mtproto.json:33140`
- Reviewed `442be577` evidence:
  - Regression evidence encodes before auditing, reads `TLRegistry` at runtime, cross-checks vendored `api.tl`, and round-trips through real `TLEncoder`/`TLDecoder`.
  - Reverting `total_parts` produced 1 error and 2 failures; reverting `document`/`force_file` produced 1 error and 1 failure.
  - Commit reports 535 tests/2166 assertions in `tests/Store`, 550 tests across wider `FakeStoreApi` suites, PHPStan L5 clean, and smoke exit 0.
- Inspected documentation excerpts:
  - `docs/backup.md:1-60,300-420`: no contradiction identified in the viewed portion.
  - `docs/reference/telegram-passport-official.md:120-160`: “Files are JPG, max 10 MB” concerns Passport Bot API credentials, not the uploader’s 10 MiB multipart threshold; checked clean.
  - `docs/superpowers/plans/2026-09-20-tstore-resume-handoff.md:60-110`: explicitly historical/untrusted; not a current guarantee.
  - `docs/verbatim-report.md:320-360`: no upload contradiction; line 339 claims `publishByReference()` performs no download/upload/temp file.
- Located `tf_store_media` at line 52 of `src/Laravel/Migrations/2026_09_20_000100_create_tf_store_tables.php`.
- Began reading `MediaReference.php` and the migration, including the no-download/no-re-upload claim, private constructor, `fromIndexRow()`, bucket schema, and object schema; outputs were truncated after lines 48 and 41.
- Rechecked repository status: HEAD remains `7df504d7`; only `AGENTS.md` is modified.
- Made no file changes and ran no tests.

### Active
- Finish reading `MediaReference.php`, especially `fromIndexRow()`, wire-document construction, validation, and exact capability claims.
- Read the complete `tf_store_media` migration and `tests/Support/FakeStoreApi.php` tolerance/failure-injection logic.
- Inspect the complete working-tree diff for `AGENTS.md`.
- Finish review beyond line 340 of the saved `442be577` output and any remaining `cab000e9` message/diff.
- Finish the documentation/docblock sweep for:
  - Backup/store size thresholds.
  - 512 KB part size and part counts.
  - `upload.saveBigFilePart`.
  - `total_parts` versus `file_total_parts`.
  - `inputMediaDocument` versus `inputMediaUploadedDocument`.
  - Document constructors and locations.
  - “No download/upload/temp file” guarantees.
- Classify remaining `total_parts` documentation hits and validate `docs/verbatim-report.md:339` against the actual send path.
- Decide whether free-form `media_type`/`photo` behavior is an informational source concern or a current prose contradiction.
- Recheck repository status before reporting.

### Blocked
- (none)

## Next Move
1. Read the remaining portions of `MediaReference.php`, `tests/Support/FakeStoreApi.php`, `src/Laravel/Migrations/2026_09_20_000100_create_tf_store_tables.php`, and the complete `AGENTS.md` diff in bounded chunks.
2. Validate remaining documentation claims, recheck status, then report exact findings by severity and a separate “WHAT I CHECKED AND FOUND CLEAN” list.

## Relevant Files
- `/home/me/Documents/projects/teleframe/src/Teleframe/Backup/TelegramVault.php`: backup upload path, 512 KiB parts, >10 MiB threshold, and corrected `file_total_parts`.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/TelegramStoreChannel.php`: store publish/fetch/upload path, multipart keys, and corrected `inputMediaDocument`.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/MediaReference.php`: unrestricted `media_type` conversion and capability docblock under review.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_20_000100_create_tf_store_tables.php`: `tf_store_media` schema and free-form `media_type`.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Notify/MtProtoDocumentUploader.php`: sibling multipart uploader and correct `file_total_parts` reference.
- `/home/me/Documents/projects/teleframe/tests/Support/FakeStoreApi.php`: shared regression support, peer partitioning, tolerance, and failure injection.
- `/home/me/Documents/projects/teleframe/tests/Backup/TelegramVaultUploadKeyTest.php`: registry-driven upload-encoding regression coverage.
- `/home/me/Documents/projects/teleframe/tests/Store/Evidence/StoreUploadConstructorEvidenceTest.php`: runtime constructor encoding evidence; exact path still to be confirmed.
- `/home/me/.local/share/opencode/tool-output/tool_0e2b24829001Qf6yWU6tVe3I7X`: saved `442be577` output reviewed through line 340.
- `/home/me/Documents/projects/teleframe/src/Core/MTProto/TL/TLRegistry.php`: live Telegram method fields.
- `/home/me/Documents/projects/teleframe/src/Core/MTProto/TL/TLEncoder.php`: drops undeclared object fields and throws for missing required fields.
- `/home/me/Documents/projects/teleframe/src/Schema/schema/sources/api.tl`: Telegram schema source.
- `/home/me/Documents/projects/teleframe/src/Schema/schema/sources/api_full.tl`: full Telegram schema source.
- `/home/me/Documents/projects/teleframe/src/Schema/schema/methods-mtproto.json`: generated method metadata.
- `/home/me/Documents/projects/teleframe/docs/backup.md`: backup architecture, rotation warning, and candidate 512 KiB prose.
- `/home/me/Documents/projects/teleframe/docs/quickstart.md`: current `file_total_parts`, `inputFileBig`, 512 KB, and >10 MB examples.
- `/home/me/Documents/projects/teleframe/docs/store.md`: store threshold, repost, and `inputMediaDocument` claims.
- `/home/me/Documents/projects/teleframe/docs/what-has-been-done.md`: planner and part-size summary.
- `/home/me/Documents/projects/teleframe/docs/verbatim-report.md`: line 339 no-download/no-upload claim.
- `/home/me/Documents/projects/teleframe/docs/reference/telegram-passport-official.md`: checked-clean Passport file-size/type claim.
- `/home/me/Documents/projects/teleframe/docs/superpowers/plans/2026-09-20-tstore-resume-handoff.md`: historical store implementation plan.
- `/home/me/Documents/projects/teleframe/docs/**/*.md`: primary documentation sweep target.
- `/home/me/Documents/projects/teleframe/CHANGELOG.md`: release and historical claims.
- `/home/me/Documents/projects/teleframe/README.md`: operator-facing capability claims.
- `/home/me/Documents/projects/teleframe/AGENTS.md`: currently modified repository guidance; complete diff pending.
- `/home/me/Documents/projects/teleframe/graphify-out/`: generated architecture knowledge; use only for focused queries.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.
