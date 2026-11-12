READ-ONLY VERIFICATION TASK in the PHP repo at /home/me/Documents/projects/teleframe (branch `main`).

HARD RULES (violating these fails the task):
- Do NOT modify, create, or delete ANY file. Do NOT run any git command that writes. `git show`, `git diff`, `git log`, grep, and file reads are fine.
- Do NOT run the full test suite, `vendor/bin/phpunit`, or `composer verify`. Another agent is working in this tree right now, so a test run would report THEIR in-flight changes, not the code under review. Reason from source only.
- Every bash command must be bounded: `timeout -k 5 <secs> <cmd>`.
- You MAY spawn your own subagents if the work splits further (depth limit 5); they inherit all these rules.

CONTEXT: Eleven commits landed claiming to close specific defects. Your slice is ONE commit, and it is the SECURITY-CRITICAL one, because a fail-open here DELETES A HOST'S DATA.

=== COMMIT eb623778 ===
`fix(store): reclaim proved a DOCUMENT was addressable, not that the BYTES were it`

The cold-copy posture shipped able to delete a host's local file. The original proof of deletability was REFERENCE-SHAPED, not CONTENT-SHAPED: `content_sha256` was written as `null` and NEVER READ ANYWHERE in the class, and the actual proof was `file_reference` non-empty plus `doc_id > 0` — i.e. "document 777 is addressable", not "these bytes are document 777".

The SETTLED TRUST MODEL is a FOUR-CLAUSE CONJUNCTION. Verify EACH clause is genuinely checked, not merely asserted:
  C1. The caller names `(bucket, msg_id)`.
  C2. The RESOLVED row must be addressable.
  C3. The authority must be RE-CONSULTED THIS CALL rather than served from cache.
  C4. The bytes at the path must hash to the bytes the remote actually holds.

The commit claims these five cases previously failed OPEN, now closed:
 1. A different hash than the file being deleted — `reclaimLocal` now hashes `$path` (streamed) and compares to the sha256 of the document Telegram actually holds, derived from a FRESH download. `content_sha256` is read and cross-checked; a conflict is its own refusal token.
 2. A stale remote — `findMedia()` is no longer a proof, it is a cache. Under the cold posture the tier is asked about that exact msg id, on that call, via a new `RemoteTierContract::durableMediaFor()`. Absent -> `remote-document-gone`; identity differs from the cached row -> `reference-drift`. The cache is still written back as a performance fact, read by no proof.
 3. An ATTACKER-AUTHORED row — `archiveMessageMedia` writes `tf_store_media` straight from a live update, so a stranger's document in a declared data channel could have authorised freeing the host's file. Two independent mechanisms: `content_sha256` is `null` in every message-authored row and cannot be otherwise (the writer never saw the bytes) -> `no-content-proof`; and even a genuinely live, addressable stranger document fails the content comparison -> `content-mismatch`. The claim at `TelegramTier.php:42` that "a local row is not attacker-writable" was true for `tf_store_objects` and FALSE for `tf_store_media` — the docblock said so and is now corrected.
 4. A CALLER-SUPPLIED row — decided rather than patched: a bare `$expect` is a claim about BYTES, not about an OBJECT. `bucket` + `msg_id` are now REQUIRED, and `doc_id`/`file_reference` inside `$expect` are IGNORED — the store resolves the row. A row with `access_hash === 0` is refused locally too, matching a rule that previously existed only on the remote path.
 5. NARROWED, NOT CLOSED, and labelled that way: TOCTOU. A local swap before the deleter is now caught (hash after the slow remote walk, re-hash immediately pre-unlink). A swap INSIDE the deleter CANNOT be closed here — the deleter is the last call. It is closed at the seam instead: the verified hash is passed to the deleter.

Files: src/Teleframe/Store/{ReclaimOutcome,ReferencePolicy,RemoteTierContract,StoreService,TelegramTier}.php, and tests tests/Store/{ColdCopyConfigWiringTest,ColdCopyPublishDeleteTest,ColdCopyReclaimTest,ReclaimDurabilityAttackTest,StoreServiceReclaimTest}.php (ReclaimDurabilityAttackTest is new, 970 lines).

YOUR VERIFICATION TASKS:

A. CLAUSE-BY-CLAUSE. For each of C1-C4, read the CURRENT src/Teleframe/Store/StoreService.php `reclaimLocal` (and its helpers) and determine whether that clause is GENUINELY ENFORCED, or only nominally present (a field checked that proves something weaker, a cache read where a live call is claimed, a comparison that can trivially pass). Quote the enforcing lines with file:line. A conjunction is only as strong as its weakest clause — call out any clause that is weaker than advertised.

B. THE THREE UNREPORTED PATHS you were specifically asked to check — these were NOT in the commit's own list, so they are the highest-value part of your task:
   B1. A ROW FOR A DIFFERENT BUCKET. What happens if a caller names `(bucket_A, msg_id)` but the store resolves a row that belongs to a different bucket, or a row whose bucket does not match the named one? Is bucket identity cross-checked against the resolved row, or is the named bucket merely used as a lookup key with no verification that the resolved row is the row the caller meant? Trace the actual lookup.
   B2. TWO RECLAIMS RACING. Read how concurrency is handled. Is there a lock, a compare-and-swap, an atomic claim, or a delete-then-verify ordering? Consider: reclaim #1 verifies the hash, then reclaim #2 modifies the file (or re-uploads), then reclaim #1 unlinks. Does anything prevent reclaim #2 from succeeding on a file reclaim #1 has already decided to delete, or from a double-free leaving a deleted row? Look for the atomicity boundary and state plainly whether racing is closed, narrowed, or absent.
   B3. A DELETER THAT REPORTS SUCCESS WITHOUT UNLINKING. Trace the deleter contract. If a deleter implementation returns success but does not actually unlink (a buggy host adapter, a no-op deleter, a deleter that swallows an error), does the reclaim path detect it, or does it report the file as reclaimed? Also consider the reverse: does the verified hash actually get PASSED to the deleter as the commit claims, and does the deleter interface make use of it, or is it accepted and ignored? Check whether `ReclaimOutcome` records what actually happened vs what was intended.

C. IS `REASON_CONTENT_CHANGED` UNTESTED RATHER THAN TESTED-AND-PASSING? Locate the `REASON_CONTENT_CHANGED` refusal token. Grep the whole tests/ tree for it. Report definitively: zero references (untested), or referenced (and then say whether the referencing test is genuine or self-confirming). An untested refusal token in a security-critical fail-open path is a real finding — but report it accurately as "untested", not as "broken".

D. IS THE TEST ABLE TO FAIL? Read tests/Store/ReclaimDurabilityAttackTest.php and the reclaim tests in StoreServiceReclaimTest.php and ColdCopyReclaimTest.php. For each security claim, is there a test that would go RED if the check were removed? Distinguish genuine tests (exercise the real StoreService against fakes and assert the refusal token) from self-confirming ones (assert the source contains a string, or assert a fake's own value). Note especially whether any test actually proves the CONTENT comparison (C4) rather than just the reference/addressability checks (C2).

E. IS THE REMAINING LIMIT STATED WHERE AN OPERATOR WOULD READ IT? The TOCTOU narrowing is explicitly acknowledged in the commit as NOT closed. Verify it is labelled as a known gap in a place an operator/maintainer reads — the source docblock, docs/store.md, or CHANGELOG.md — not only in the commit message. Also verify the claim that the TelegramTier.php:42 docblock about attacker-writability was actually corrected.

REPORT BACK in exactly this structure:
- VERDICT: VERIFIED / PARTLY VERIFIED / NOT VERIFIED
- C1: enforced / not enforced — file:line
- C2: enforced / not enforced — file:line
- C3: enforced / not enforced (specifically: is the authority genuinely re-consulted on this call, or can a cached value satisfy it?) — file:line
- C4: enforced / not enforced — file:line
- B1 (different bucket): what actually happens — file:line, and whether it is a fail-open
- B2 (racing): the atomicity boundary, or its absence — file:line
- B3 (deleter lies / hash ignored): what actually happens — file:line
- `REASON_CONTENT_CHANGED` test coverage: untested / tested (and genuine or not)
- Test able to fail: per-claim, with file:line
- Limit documented where an operator reads it: file:line
- What must change (if anything), precisely, with file:line

Be specific and proportionate. A MEDIUM finding must be a real inconsistency, not a stylistic preference. If a claim holds, say so briefly in one line and move on — a pass that invents problems is as useless as one that misses them. Reason from source; do not run the test suite.

I'll start by reading the commit and the source files.

Core source read. Now fanning out the independent sub-tasks in parallel.

While those run, I'll trace the lookup path (B1) and the helper functions myself.

Own trace complete. Collecting the parallel sub-tasks.
