READ-ONLY task in the PHP repo /home/me/Documents/projects/teleframe (branch main). You MUST NOT modify, create or delete ANY file, and must not run any git command that writes (no add/commit/checkout/stash). `git show`/`git log`/`git diff` and file reads are fine. Do NOT run the test suite, vendor/bin/phpunit, or composer verify — reason from source only. Every bash command must be bounded: `timeout -k 5 <secs> <cmd>`.

TASK: Judge whether the reclaim security tests are ABLE TO FAIL, i.e. genuinely load-bearing, or self-confirming.

Read these three files in full:
- /home/me/Documents/projects/teleframe/tests/Store/ReclaimDurabilityAttackTest.php (~970 lines, new in commit eb623778)
- /home/me/Documents/projects/teleframe/tests/Store/StoreServiceReclaimTest.php
- /home/me/Documents/projects/teleframe/tests/Store/ColdCopyReclaimTest.php

The code under review is `StoreService::reclaimLocal` in src/Teleframe/Store/StoreService.php lines 651-898. The four trust clauses are: (a) IDENTITY — $expect must name bucket+msg_id (lines 708-715); (b) ADDRESSABILITY — resolved row must have file_reference, doc_id>0, access_hash>0 (lines 750-776); (c) FRESHNESS — under the cold posture the remote tier is re-consulted this call via RemoteTierContract::durableMediaFor (lines 780-814); (d) CONTENT — the local file's hash is compared with the remote's freshly-downloaded sha256 (lines 851-864).

For EACH of these claims produce a per-claim verdict, with file:line of the test that enforces it:
1. IDENTITY: is there a test proving a bare $expect (no bucket/msg_id) is REJECTED (throws), and that doc_id/file_reference supplied inside $expect are IGNORED (the store resolves the row itself)? Genuine or self-confirming?
2. ADDRESSABILITY: tests for empty file_reference, doc_id<=0, access_hash===0.
3. FRESHNESS: is there a test that a CACHED local row (findMedia returns a row) does NOT by itself satisfy the proof — i.e. the fake RemoteTierContract's durableMediaFor() is actually invoked on that call, and returns null (→ `remote-document-gone`) or a different identity (→ `reference-drift`)? CRUCIALLY: report whether the test would go RED if the `durableMediaFor` call at StoreService.php:781 were removed. To judge that you must check whether the fake tier COUNTS its invocations and whether a returning-null fake would change the outcome.
4. CONTENT: is there a test that proves the CONTENT comparison at StoreService.php:859 actually runs — i.e. a temp file whose bytes DIFFER from the fake remote's declared content_sha256, asserting `content-mismatch`? This is the single most important question: does any test prove C4, or do all tests only exercise reference/addressability (C2)? Distinguish clearly. Also report whether the fake tier's `content_sha256` and the temp file's real hash are computed independently in the test, or whether the test simply copies the same value into both (which would make the comparison tautological and the test unable to fail).
5. TOCTOU narrowing: is there a test that swaps the file between the two hashes and asserts a refusal? Which token does it assert?
6. Delete-in-progress / idempotence: tests for `already-gone` and `deleter-declined`.

Method: for each test, classify it as GENUINE (drives the real StoreService object with injected fakes and a real temp file, asserting the returned ReclaimOutcome token) or SELF-CONFIRMING (asserts source text contains a string; asserts a fake's own property; asserts a constant equals itself; or sets the fake's expected value to the very value the assertion checks).

Also flag any test whose assertion would still pass if the corresponding guard were deleted.

Report concisely: a per-claim table (claim → verdict → test method + file:line → genuine/self-confirming), then a short list of any specific test you believe is UNABLE TO FAIL with the reason.

I'll start by reading the three test files and the code under review.

Read all three files plus `StoreService::reclaimLocal` (651-898), `TelegramTier::durableMediaFor`, `TelegramStoreChannel::findMessageById/fetchDocument`, and `FakeStoreApi`. Verdict below.

## Per-claim table

| Claim | Verdict | Test + file:line | Class |
|---|---|---|---|
| **C1 IDENTITY** — bare `$expect` throws | GENUINE | `StoreServiceReclaimTest.php:501`, `:563`; `ColdCopyReclaimTest.php:527`; `ReclaimDurabilityAttackTest.php:753` | runtime exception, real file, asserts deleter log empty |
| **C1 IDENTITY** — `doc_id`/`file_reference` in `$expect` ignored | GENUINE (strongest form) | `StoreServiceReclaimTest.php:535` (indexed row = empty ref, caller row healthy ⇒ `empty-file-reference`; believing caller ⇒ `reclaimed` ⇒ red) | real `MemoryStoreIndex` + real service |
| **C1** — inverted form (caller junk, store row wins) | GENUINE | `ReclaimDurabilityAttackTest.php:792` (junk `doc_id=0`/`file_reference='   '` ⇒ `freedBytes()`) | real service + real file |
| **C2** — empty `file_reference` | GENUINE | `ReclaimDurabilityAttackTest.php:372`; `StoreServiceReclaimTest.php:312` | exact token, and the fallback token (`remote-document-gone` / deleted) differs ⇒ discriminating |
| **C2** — `doc_id <= 0` | GENUINE | `ReclaimDurabilityAttackTest.php:396`; `StoreServiceReclaimTest.php:331` | idem |
| **C2** — `access_hash === 0` | GENUINE | `ReclaimDurabilityAttackTest.php:422`; `StoreServiceReclaimTest.php:362` | idem |
| **C2** — remote-tier twin (`TelegramTier` validation) | **NOT LOAD-BEARING** | `ReclaimDurabilityAttackTest.php:298`; `ColdCopyReclaimTest.php:559` | see unable-to-fail #4 |
| **C3 FRESHNESS** — cached row ≠ proof, `durableMediaFor` invoked, returns null | GENUINE (counter is the only pin) | `ColdCopyReclaimTest.php:326` (`$calls` counter, `:364`); `ReclaimDurabilityAttackTest.php:623` (`historyCalls`, `:655`) | real `TelegramTier` over a counted wire |
| **C3** — cached row, remote returns a *different* identity | GENUINE (best test in the set) | `ColdCopyReclaimTest.php:388` ⇒ `reference-drift`; substitute is a real downloadable doc with **byte-identical** content, so identity is the only guard | |
| **C3** — local posture never walks the wire | GENUINE | `StoreServiceReclaimTest.php:685` (counter wired via `store([...])` at `:688`) | |
| **C4 CONTENT** — `StoreService.php:859` actually runs | **GENUINE, and proven 4× over** | `ColdCopyReclaimTest.php:283`; `ReclaimDurabilityAttackTest.php:588`, `:667`; `StoreServiceReclaimTest.php:617` | see below |
| **C5 TOCTOU** — swap during the remote walk refused | GENUINE | `ReclaimDurabilityAttackTest.php:846`, asserts `content-mismatch` (`:874`) | swap injected in the wrapped `historyPage`; red if hash hoisted above the consult (would yield `content-changed`) or if `:859` removed |
| **C5** — residual inside the deleter, declared green | GENUINE | `ReclaimDurabilityAttackTest.php:896` (freed), `:930` (`deleter-declined`) | honest, not decoration |
| **C6** — `already-gone` | GENUINE | `ColdCopyReclaimTest.php:664`; `StoreServiceReclaimTest.php:442` | deleting `:694` falls to `content-unreadable` ⇒ red |
| **C6** — `deleter-declined` | GENUINE | `ColdCopyReclaimTest.php:703`; `StoreServiceReclaimTest.php:467`; `ReclaimDurabilityAttackTest.php:495`, `:930` | |

## The two critical answers

**Q3 — would removing `StoreService.php:781` turn the test red?** Yes, but *only* via the call counter. With 781 gone, `$live` stays `null` (row is cached, so `:725` is skipped), `:782` returns the **same** `remote-document-gone` token, no deleter is reached, and the file survives — every outcome assertion still holds. The sole breaker is `assertGreaterThan(0, $calls)` / `assertGreaterThan(0, $this->historyCalls)`. I verified both tests really wire the counter (`service(..., countedApi())` at `ColdCopyReclaimTest.php:331` and `ReclaimDurabilityAttackTest.php:626`) and that it observes a real wire closure (`historyPage` is what `findMessageById` calls, `TelegramStoreChannel.php:878`) — not a fake property. It also uniquely attributes the call to line 781. `ColdCopyReclaimTest.php:388` pins the same clause *without* a counter (token alone goes red). So C3 is genuinely load-bearing, but its primary evidence is a tripwire, not an outcome difference.

**Q4 — is C4 proven, or only C2?** C4 is genuinely proven. `content-mismatch` is reachable in these flows **only** from `:859/864`: at `:842` `$expected = $contentHash` (cold) makes that comparison a tautology, and in the local posture there is no `$contentHash` at all. So `assertSame(REASON_CONTENT_MISMATCH)` is a direct pin on the byte comparison.

The two sides are computed **independently** — no value is copied into both. `FakeStoreApi` has no `content_sha256` field at all; it stores raw byte strings (`uploadDocument`, `FakeStoreApi.php:285`) and the hash is derived at `TelegramTier.php:209` from the bytes `getFile` actually serves (`FakeStoreApi.php:237-247`), while `StoreService::hashLocalFile` (`:1122-1137`) streams the real temp file. In the cold tests the two byte strings are *deliberately different strings*. In the local-posture test (`:617`) the row declares a 64-`a` decoy against a real file whose hash is computed in `setUp()` from the bytes actually written, with the divergence asserted as a precondition at `:619`. No tautology.

## Unable to fail

1. **`ReclaimDurabilityAttackTest.php:558`** `test_a_row_declaring_a_different_hash_than_the_file_holding_is_no_longer_a_proof` — its docblock claims "removing the content check turns this RED". False. No remote document exists at msg 42, so the call is already refused at `:782`; even with `:859` deleted it is refused at `:881` (`content-changed`). It asserts only `isRefused()` + no unlink + file present — **no token** — so it is green under every content-check mutation. The body comment admits this; the header claim is the error.
2. **`ReclaimDurabilityAttackTest.php:260` and `:775`** — `assertSame(0, $this->historyCalls)` is **vacuous**. Both tests build the service via `cold()` (`:105-108`), which passes `$this->api->apiMap()` raw, never `countedApi()`. The counter cannot increment for those services; the assertion is unconditionally true. The two that carry weight (`:537`, `:655`) do use `countedApi()`.
3. **`ReclaimDurabilityAttackTest.php:824`** `test_the_cold_reclaim_branch_is_decided_by_injection_not_by_reachability` — **self-confirming as a security test**: it never calls `reclaimLocal`. It compares `ReferencePolicy::coldRemoteAuthoritative()->trustsRemote()` and `durabilityProof()` against `ReferencePolicy`'s own constants, plus `new TelegramTier` constructibility. Its docblock also claims "a test binds a fake channel and/or a fake tier" — **no reclaim test injects a fake `RemoteTierContract` at all**; all three suites use the real `TelegramTier` over `FakeStoreApi`.
4. **`ReclaimDurabilityAttackTest.php:298` and `ColdCopyReclaimTest.php:559`** — the "remote document that cannot address Telegram" pair. Both seed document id `5`, for which the fake holds no bytes, so `durableMediaFor` bails at `TelegramTier.php:203` (`$bytes === ''` → null) *independently* of its `access_hash`/`file_reference`/`doc_id` validation. Deleting that validation leaves both green; the "FALSIFIED" docblocks are unbacked. (The local-row twins at `:422` /
