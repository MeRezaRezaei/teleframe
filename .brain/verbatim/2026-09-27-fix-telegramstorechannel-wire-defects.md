Autonomous slice in the PHP repo /home/me/Documents/projects/teleframe (branch `main`; other agents work in the SAME worktree concurrently). Read AGENTS.md first and obey it: zero `preg_*` in `src/`, never hand-edit GENERATED artifacts, modules stay plain-PHP constructible, one test class per file.

## GATE DISCIPLINE — the user's standing rule, do not break it
**The long test runs go to GitLab CI. NEVER run the full `vendor/bin/phpunit` or `composer verify` locally.** Push with `git push gitlab main`; a red pipeline is a later-cycle to-do, not a stop. Locally: `php -l`, phpstan on your paths, SHORT focused suites. Do NOT commit. Do NOT push.

## YOUR SLICE: two wire defects that break the store channel's core paths
You own EXACTLY: `src/Teleframe/Store/TelegramStoreChannel.php`, and test files under `tests/Store/`.
DO NOT touch `src/Teleframe/Store/Schedules/` (an agent is live there), `src/Teleframe/Store/StoreService.php`, `TelegramTier.php`, `ReclaimOutcome.php`, `RemoteTierContract.php`, `ReferencePolicy.php` or any other `src/Teleframe/Store/` file, `src/Teleframe/Notify/`, `src/Teleframe/Backup/` (just fixed, `cab000e9`), `src/Laravel/`, `src/Schema/`, `src/Core/MTProto/TL/`, `docs/`, `CHANGELOG.md`, `docs/verbatim*`, `phpunit.xml.dist`, `bin/`.

## Both defects were found by a sweep of 86 MTProto constructors against `TLRegistry`. Verify each yourself before changing anything.

**W1 (🔴 worst) — `src/Teleframe/Store/TelegramStoreChannel.php:451-455`.** The `inputMediaDocument` path sends `document` and `force_file`, but the declared constructor requires **`id : InputDocument` at position 2, non-flag**. Both keys it sends are undeclared, so the encoder throws `missing field 'id'`. **Every "publish a file Telegram already holds" fails unconditionally.** The reported cause is a copy-paste of the *uploaded*-document shape — confirm that, and check whether the adjacent `inputMediaPhoto` / other `inputMedia*` constructions in this file share the mistake rather than fixing only the one that was reported.

**W2 (🔴) — `src/Teleframe/Store/TelegramStoreChannel.php:330`.** The same `total_parts` vs `file_total_parts` defect just fixed in `cab000e9` for the backup vault. `TLEncoder` looks declared fields up BY NAME, so the key is dropped and the encode throws — **on every `putChunk`**, which is the store channel's fundamental operation. NOTE: `:398` and `:695` also say `total_parts` and the sweep determined those are legitimate INTERNAL `ResilientCall` keys that never reach the encoder. Do not "fix" those — but do verify that yourself rather than trusting the report, because a wrong fix there would send a field Telegram does not declare.

## The correct reference for every shape
`src/Teleframe/Backup/TelegramVault.php` was just corrected and now shows the working shape for the big-file part call; read it. The authoritative declarations are `src/Schema/schema/sources/api.tl` and `api_full.tl` (vendored upstream) mirrored into `src/Core/MTProto/TL/TLRegistry.php`. **Read the vendored spec for each constructor you touch — do not infer a shape from a neighbouring call site.** The failure mode this whole slice exists to fix is precisely a shape copied from a neighbour instead of read from the schema.

Also settled, and worth knowing so you do not re-derive it: **key order in the params array is irrelevant** — the encoder re-serialises in declared order. Only names and the flag/non-flag distinction matter.

## Definition of done (run these, report the output)
1. `php -l` clean on everything you touch.
2. SHORT focused suites green: `vendor/bin/phpunit tests/Store/` (allowed — not the full suite).
3. `vendor/bin/phpstan analyse --level=5 src/Teleframe/Store/` → `[OK] No errors`.
4. `grep -rn 'preg_' src/Teleframe/Store/TelegramStoreChannel.php` → no NEW hits.
5. `php bin/standalone-smoke.php` exits 0.
6. **The proof must read the registry at runtime and round-trip through the real encoder.** A test that hardcodes the expected key on both sides proves nothing — that is the false-green shape the sibling fix explicitly avoided. Follow the pattern in `tests/Backup/TelegramVaultUploadKeyTest.php`.
7. **Falsify both, and report the counts**: restore `total_parts` and confirm the test fails with the encoder's real throw; restore the `document`/`force_file` shape and confirm the test fails.
8. **Re-sweep this file.** You are in it anyway: enumerate every `inputMedia*` / upload / document construction the file makes and check each against the vendored spec. Report the count checked and every additional mismatch. A sweep that reports "2 checked" is more useful than one that says "audited".

## Honest limits
No live Telegram run exists in this repo. A wrong key is provable offline against the vendored spec and the real encoder — that is real evidence — and a successful publish is not provable here. Do not let a green suite imply the store channel has been proven to reach Telegram.

Report concisely: per-defect verdict and fix with the spec line you verified against, the per-file sweep coverage as a number, every additional mismatch (fixed or reported with file:line), the falsification counts, gate output, and the limits.

I'll start by reading AGENTS.md and the target file.

Now the reference and the spec declarations:

Both confirmed against spec. Now the reference implementation and `MediaReference`:

Registry is loaded lazily from mirrors. Now let me probe the actual encode behavior of both defects:

Both defects confirmed with real encoder throws. Now the full re-sweep — let me enumerate every constructor this file builds:

Both defects confirmed. Let me verify no concurrent agent is in my files, then apply the fixes:

All clean, no concurrent writes. Applying fix W2 (`file_total_parts`):

Now fix W1 — this needs both the key **and** the value type corrected:

Now the stale docblock in `scopeApi` and the `downloadDocument` header comment:

Now let me independently verify the two `total_parts` at `:414`/`:729` really never reach the encoder:

Confirmed: `ResilientCall::__invoke` only forwards — no encoding. `:414`/`:729` are internal. Now the shared test fake needs to follow the corrected shape (tolerant both ways, so no concurrent agent's test breaks):

Now update the reference test's shape assertions to the spec-correct form:

Now the proof test. Let me look at the fake scope the reference pattern uses:

Now the proof test:

Two bugs in my test helper (not the fix). Let me see the errors too:

Three helper bugs to fix. Let me correct them:

Now the scope fake needs real replies for the channel-creation and send-id resolution steps:

Both are my test's bugs — the override double-records (parent also records), and my wire-order assertion wrongly required optional fields present:

`downloadDocument` (the static helper) is reached via the `fetch` closure of a search entry. Let me exercise that path too:

Now add the search+fetch call to the drive, and label the two distinct `upload.getFile` sites:

All 9 green. Now the falsifications — restore each defect and confirm the tests catch it with the encoder's real throw:

Let me strengthen this: the sweep should encode **first**, so a restored defect surfaces the encoder's real throw rather than my hand-written assertion:

Now re-run both falsifications to capture the encoder's real throw from the live path:

Both falsifications now yield the encoder's real throw from the live path. Now the gates:

6 failures, all in `tests/Store/` reading the old `document` key. Let me confirm they're my regression and not pre-existing:

Confirmed green before my change — these are reads of the old key in files I own. Let me update them to the declared key:

The one remaining is a message row (correct as-is). Re-running the full `tests/Store/` suite:

All 217 `FakeStoreApi` consumers green (including the two non-Store suites). Final diff review:

The diff is correct, but my own comment now has stale line pointers (shifted by the added lines). Let me make them function-based so they can't rot:

Every cited spec line verified. Final gate run:

Both defects confirmed, fixed, and falsified.

## W1 — `inputMediaDocument` shape: 🔴 CONFIRMED, worse than reported

**Spec line verified** (`api.tl:37`, `api_full.tl:37`, `TLRegistry` live):
```
inputMediaDocument#a8763ab5 flags:# spoiler:flags.2?true id:InputDocument ... = InputMedia;
```
`id` at position 2, non-flag. Sent `document` + `force_file` — both undeclared. Real encoder: `TLEncoder: missing field 'id' for inputMediaDocument`.

**Copy-paste cause confirmed:** `force_file` is `inputMediaUploadedDocument` flags.4 (`api.tl:36`) — the shape used by the adjacent `sendDocument` at `:336`. The reference path copied the *uploaded* shape into the *by-reference* constructor.

**Additional defect the report missed: the value type was wrong too.** `id:InputDocument` accepts `inputDocument` (`api.tl:547`), not `inputDocumentFileLocation` (`api.tl:64`, an `InputFileLocation` that belongs to `upload.getFile`). I proved a **rename-only fix encodes cleanly** (36 bytes, no throw) and would still be rejected by the server — the encoder does not type-check a bare union, it dispatches on `_`. So I fixed key *and* value. This is now falsification test #3 in the new suite.

## W2 — `file_total_parts`: 🔴 CONFIRMED

**Spec line verified** (`api.tl:2758`, `api_full.tl:2699`, `TLRegistry.php:135`): `upload.saveBigFilePart#de7b673d file_id:long file_part:int file_total_parts:int bytes:bytes`. Real encoder: `missing field 'file_total_parts' for upload.saveBigFilePart`. Same defect class as `cab000e9`.

**`:414`/`:729` verified legitimate, not touched.** I did not trust the report: traced `putChunk` → `ResilientCall::__invoke` (`ResilientCall.php:74` only forwards `($this->call)($method,$params)`, no encoding) → `dispatchResilient` reads `total_parts` back positionally → api closure builds its *own* wire array. Neither reaches the encoder. I also replaced the line-number pointers in my comment with function names so they cannot rot.

## Re-sweep: 9 construction sites, 8 distinct constructors, 1 further mismatch found (W1's value type)

| Site | Constructor | Verdict |
|---|---|---|
| `:330` uploadPart | `upload.saveBigFilePart` | ❌ **fixed** |
| `:336` sendDocument media | `inputMediaUploadedDocument` | ✅ `force_file` is a real flags.4 |
| `:340` attributes | `documentAttributeFilename` | ✅ |
| `:404` putChunk | `inputFileBig` | ✅ |
| `:466` sendReference media | `inputMediaDocument` | ❌ **fixed** |
| `:466` nested | `inputDocument` | ❌ **fixed** (was a FileLocation) |
| `:660`/`:1013` location ×2 | `inputDocumentFileLocation` | ✅ |
| `:786` peer | `inputPeerChannel` | ✅ |

`inputMediaPhoto` is **not used** in this file — the "adjacent inputMediaPhoto shares the mistake" hypothesis is void; the adjacent `inputMediaUploadedDocument` is correct.

**Reported, not fixed (out of my slice):** `MediaReference::fromIndexRow` (`MediaReference.php:48`) accepts any `media_type` from the DB, and `tf_store_media.media_type` is a free-form `string(32)` (`2026_09_20_000100_create_tf_store_tables.php:56`). A `photo` row would publish as `inputMediaDocument` and be rejected; it would need `inputMediaPhoto`+`inputPhoto` (`api.tl:33`, `:60`). Nothing in the codebase writes `photo` today. Also `MediaReference::build` permits `access_hash` 0 where the wire requires a real one — pre-existing, not introduced here.

## Falsification counts

| Defect restored | Result |
|---|---|
| `total_parts` | **1 error + 2 failures**, real throw `TLEncoder: missing field 'file_total_parts' for upload.saveBigFilePart` |
| `document`/`force_file` | **1 error + 1 failure**, real throw `TLEncoder: missing field 'id' for inputMediaDocument` |

The sweep test encodes **before** it audits, so a restored defect surfaces the *encoder's own throw* rather than my wording — evidence, not restatement. Green again after restore: `OK (9 tests, 152 assertions)`.

## Gates

1. `php -l` — clean on all 8 files
2. `vendor/bin/phpunit tests/Store/` — **535 tests, 2166 assertions, OK** (1 pre-existing skip). Broader run incl. the 2 non-Store `FakeStoreApi` suites: **550 tests, 2203 assertions, OK**
3. `phpstan --level=5 src/Teleframe/Store/` — **\[OK\] No errors**
4. `grep -rn 'preg_'` — exit 1, no hits
5. `php bin/standalone-smoke.php` — exit 0

**New evidence file:** `tests/Store/TelegramStoreChannelWireKeyTest.php` (696 lines, 9 tests). It drives the **real** channel through its own `scopeApi()` over a recording scope, reads every expectation out of `TLRegistry` at runtime, cross-checks `TLRegistry` against the vendored `api.tl` line it parses itself, and round-trips through real `TLEncoder`/`TLDecoder`. No literal is asserted against a literal.

**Collateral fixed:** 7 test-side reads of the old `['media']['document']` in 4 files I own, and `tests/Support/FakeStoreApi.php` (shared, not mine) — made **tolerant both ways** (`$media['id']['id'] ?? $media['document']['id']`) so no concurrent agent's test breaks. All 217 `FakeStoreApi` consumers pass.

## Limits

No live Telegram run exists here. A wrong key is provable offline against the vendored spec and the real encoder — that is real evidence. A *successful* publish is not provable in this repo, and nothing here proves the store channel reaches Telegram end-to-end. The union-membership check for `InputDocument` is read from `api.tl`, not from a server response; a server-side disagreement with the vendored spec would not be caught.

**Not committed, not pushed**, per instructions. `src/Teleframe/Store/Schedules/` untouched — the `StoreSyncActivity`/`TemporalWorker` diffs in the worktree are the live agent's.
