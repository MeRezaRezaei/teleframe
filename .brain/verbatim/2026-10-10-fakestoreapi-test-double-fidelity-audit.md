You are an L3 READ-ONLY investigator in the repo /home/me/Documents/projects/teleframe (a PHP/Laravel MTProto package called "teleframe").

CONTEXT: A hunt for "test-fidelity defects" — production defects that survived because a TEST DOUBLE lies about the shape of the thing it fakes. Already confirmed, for CONTEXT only: tests/Support/FakeStoreApi.php:386 declares `'fetch' => fn (): string` with ZERO args, while every production producer declares `fn (string $fetchName): string` with ONE REQUIRED arg — so production src/Teleframe/Store/StoreService.php:1518 calls it with zero args and would raise ArgumentCountError on EVERY production document fetch, while tests pass against the fake.

YOUR SLICE (only these — do not wander):
- tests/Support/FakeStoreApi.php (411 lines)
- tests/Laravel/Store/FakeS3Gateway.php
- tests/Support/ScriptedFetch.php
- Every test that consumes these three.
- Production side: src/Teleframe/Store/* (especially StoreService.php), the store/vault interfaces these fakes claim to implement, the S3 gateway interface (vendor/aws/aws-sdk-php and any src gateway), and any 'fetch' callable contract.

METHOD — prove every claim by reading BOTH sides:
1. Enumerate EVERY method and EVERY closure key the fake exposes. For each, find the REAL counterpart (production interface, abstract class, or vendor SDK method) and record its ACTUAL signature — quote it with file:line.
2. Report every divergence: arity mismatch (required/optional params), return-type mismatch, missing method, EXTRA method the fake has that production does not (a test can pass by calling something that does not exist in production!), wrong parameter NAME (matters for named arguments), wrong key name in the closure map, wrong array shape, wrong constant, wrong default, and behavioural differences — especially errors the real thing raises that the fake never raises (AWS NoSuchKey/S3Exception, ChecksumMismatch, missing file, permission denied, network failure, oversized payload).
3. Find TAUTOLOGIES: any fake whose method is a `return true` / `return []` / `return null` default with no way to fail, any catch-all that swallows, any assertion in the consuming tests that is a tautology given the fake's behaviour.
4. Find TESTS THAT PIN A BUG: tests whose expected value encodes the fake's wrong behaviour rather than correct real behaviour. Quote both.

RULES (ABSOLUTE):
- NEVER edit, create, stage, commit, revert, stash, or checkout anything in the repo. NEVER run migrations or `php artisan teleframe:*`. NEVER write to a database. Do NOT run the full test suite — in fact do not run phpunit at all, this is static reading only.
- You MAY write throwaway probe scripts to /tmp/fidelity/ ONLY.
- Bound every command: `timeout -k 5 <secs> <cmd>` with 10-60 secs. Exit 124 is a named failure to report, not a silent retry.

FIRST ACTION (before anything else): append one row to /tmp/fidelity/registry.md with: agent id, level L3, rung EXECUTION, parent L2 test-fidelity lane, assigned artifact, start time. Create the file if needed.

DELIVERABLE: write full findings to `/tmp/fidelity/slice-store.md` as markdown. Then RETURN only: (a) inventory table (class, file:line, what it fakes, verified real signature), (b) numbered divergences with side-by-side quoted snippets and file:line, (c) tautologies and bug-pinning tests, (d) a one-paragraph systemic read. Dense and specific. Quote code. No speculation — mark anything unverified.

I'll start with the registry row, then read both sides.

Registry row written. Now the production side — finding who consumes these fakes and what the real contracts are.

Core divergence confirmed. Now the rest of the surface — other `fetch` callers, the S3 side, and the Backfill contract.

Key finding: the `fetch` contract has **two** call shapes. Let me pin every caller and producer precisely.

Now let me verify the ResilientCall/FloodWait contract, the Backfill fetch contract, and remaining consumer details.

Top-level api-map arities all match. The divergences are in behaviour and in nested shapes. Let me verify the TL `upload.file` real response shape and hunt the empty-prefix / search-semantics dependencies.

The real `upload.file` TL is `type/mtime/bytes` — the fake's `getFile` response shape actually matches. Let me verify `findMessagesByName('')` and its store test.

Critical: empty-prefix search. Let me check whether production ever calls it empty, and pin the S3 side.

The one-arg call site is decisive. Let me read it and confirm the StoreService read path is only ever exercised against the fake.

Let me confirm the PHP arity semantics that make this bug invisible in one direction and fatal in the other.

This is decisive. The PHP arity semantics confirm the defect precisely: `zero->one` (production: fake-shaped caller hits real one-arg closure) **throws ArgumentCountError**, while `one->zero` (test: production-shaped caller hits fake zero-arg closure) **silently succeeds**. The defect only manifests in the production direction. Let me confirm the two callers and write the findings.

Let me verify the exact two call sites and their return-type expectations, and check the `getFile` return consumer.

Let me confirm which double the WireKey test (the one one-arg call site) actually runs against.

I have everything I need. `WireKeyTest` is the **only** test that exercises the real `scopeApi()` one-arg `fetch` producer, and it calls with one arg — so the real producer is never called zero-arg anywhere. That test passing does NOT prove `StoreService`/`TelegramTier` (which call zero-arg) work, because those call sites only ever run against the fake. Let me write the deliverable.

Let me verify I left the repo untouched (the LSP diagnostics are pre-existing autoload noise per AGENTS.md, and I never edited that file).

None of my slice files appear in the dirty list — those modifications are pre-existing from sibling agents sharing the worktree. I edited nothing in the repo.

Findings written to `/tmp/fidelity/slice-store.md`. Registry row is in `/tmp/fidelity/registry.md`.

---

## (a) Inventory| Class / double | File:line | What it fakes | Verified real counterpart |
|---|---|---|---|
| `FakeStoreApi::apiMap()` (10 keys) | `tests/Support/FakeStoreApi.php:122` | `TelegramStoreChannel::scopeApi()` map | `TelegramStoreChannel.php:297` — all 10 keys match name/arity/return |
| `findChannel` / `createChannel` / `uploadPart` / `sendDocument` / `sendMessage` / `sendReference` / `searchMessages` / `historyPage` / `deleteMessages` / `getFile` | fake `:125,128,134,145,161,172,182,197,216,237` | the 10 wire ops | real `:300,317,327,352,368,365,373,374,375,376` — **all match**; `getFile` matches TL `upload.file n#96a18d5 type mtime bytes` |
| **`entry()['fetch']`** | **fake `:386` `fn (): string`** | per-entry document fetch closure | **real producers `fn (string $fetchName): string` — `TelegramStoreChannel.php:964`, `TelegramVault.php:833,866`. ARITY MISMATCH** |
| `FakeS3Gateway` | `tests/Laravel/Store/FakeS3Gateway.php:16` | `S3GatewayContract` | `S3GatewayContract.php:19`; real `AwsSdkS3Gateway.php:18` — all 4 methods match |
| `ScriptedFetch::__invoke` | `:46` `__invoke(int,int):array` | `BackfillWorker` `$fetch` closure | contract `BackfillWorker.php:78`, prod closure `BackfillCommand.php:748` — **match** |

## (b) Divergences

**D1 — `fetch` arity (the confirmed defect, verified).** Fake declares `fn (): string` (`:386`); all three production producers declare one required `string $fetchName`. Call sites split: zero-arg callers `StoreService.php:1518` `$wire = (string) ($entries[0]['fetch'] ?? '')();` and `TelegramTier.php:273` `(string) ($entry['fetch'])()` (would throw against real producer) vs one-arg `TelegramVault.php:228` `($entry['fetch'])($wire)`. PHP is asymmetric — probe confirms extra args are silently ignored, missing required args throw:
```
zero->one THROW: ArgumentCountError: Too few arguments ... exactly 1 expected
one->zero:       FROM_FAKE_ZERO_ARG
```
The StoreService/TelegramTier read+verify surface runs **only** against the fake (built via `channelFactory: ...->apiMap()`), so every cold-copy read is green in CI but raises `ArgumentCountError` on the first real production fetch. The one test that drives the real producer (`TelegramStoreChannelWireKeyTest.php:288`) calls it with one arg, so it validates the producer and never exposes the readers.

**D2 — empty-prefix search (bug-pinning, latent).** Fake `:186` matches all on empty query; production `locate()` (`TelegramStoreChannel.php:830-834`) forwards `q:''` to `messages.search`, which returns nothing. Pinned by `TelegramStoreChannelTest.php:124-125` `findMessagesByName('')` → 3. Marked latent: no store production caller passes empty prefix (the Backup vault that does is served by a different double).

**D3 — cosmetic param name:** fake `query` vs real `prefix` (`TelegramStoreChannel.php:373`); no named-arg call sites.

**D4 — `FakeS3Gateway` extras** `failing()`/`listAsMap()` are test-only, off-contract; never called by production. Failure path funnels through a real `MinioHotCache.php:44-51` `try/catch` — faithful, not a tautology.

**D5/D6 — `ScriptedFetch` and `getFile` response shape are faithful** (DESC cursor, real `FloodWaitException`, exhausted-script canary; `bytes` key matches TL).

## (c) Tautologies / bug-pins
- **T1 (bug-pinning)** `TelegramStoreChannelTest.php:124-125` pins the fake's empty-query-returns-all rule (D2).
- **T2 (uncovered branch, not false-green)** the fake's `findChannel` always misses (its `$channels` starts empty), so the "channel already exists → findChannel hit" branch of `channelId()` (`TelegramStoreChannel.php:745-750`) is never exercised; no test pre-seeds `channels`.
- No pure `return true`/`[]`/`null` tautology found in `FakeS3Gateway` or `ScriptedFetch`.

## (d) Systemic read
The store surface hangs on one large, otherwise-careful double (`FakeStoreApi`, 411 lines, 74 consumers) injected as a whole closure bag. Faithful at the top level — all 10 wire ops match — but **wrong one level down**, in the `entry()['fetch']` closure: fake zero-arg vs production one-arg, while production readers call zero-arg. Because PHP ignores extra args but throws on missing ones, the fake is permissive exactly where production is fatal, so the entire cold-copy read/verify/manifest-listing surface is green in CI and would crash on the first real document fetch. Root cause: `fetch` is an **undeclared structural contract** — a bare array key holding a closure, typed only by a docblock (the fake's own docblock at `:380` records the wrong `\Closure(): string`), so nothing forces the fake and production to agree and the split call-shape stayed invisible. `FakeS3Gateway` and `ScriptedFetch` are clean. Fix direction (not applied — read-only): make `FakeStoreApi::entry()`'s closure `fn (string $fetchName = '')` to match production, which turns the read tests red and surfaces the real production-reader defect.
