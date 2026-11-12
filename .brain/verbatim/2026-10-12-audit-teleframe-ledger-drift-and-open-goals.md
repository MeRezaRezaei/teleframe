You are a READ-ONLY ledger-drift lane in the PHP/Laravel package repo at /home/me/Documents/projects/teleframe (teleframe: an MTProto/Telegram mirror library for Laravel). Do NOT modify, create, or delete ANY file. Do NOT git add/commit/push/stash/checkout. Instrument ONLY in /tmp.

## Your job
The project's goal ledger `.brain/verbatim-goals.md` contains a ranked list of STILL-OPEN goals (around lines 2237-2250, the table headed "Ranked still-open goals"). Those were written around 2026-09-27. Since then **386 commits** landed. Your job is to determine, for EACH ranked item, whether it is STILL OPEN, ALREADY CLOSED, or CHANGED — against the CURRENT code.

This is a drift check, not a fresh audit. Be precise: "closed" must cite the commit AND/OR the current file:line that closes it.

## The ranked items to check

**#1 — `BotClient::call()` fabricates a SUCCESS for an empty HTTP response body.**
Claimed evidence: `src/Bot/Services/BotClient.php:71-80` — `if ($json === null && $response->body() === '') { return ['ok' => true, ...]; }`; the only other exit at `:83-86` throws. An empty body with a 5xx / dead proxy hop / truncated TLS read returns `ok => true`. Reached by `TeleframeClient::bot()` (`src/Laravel/Services/TeleframeClient.php:210-217`) and `UpdatePollerService::pollBot()` (~:212). `grep -rn bot_result src/ tests/` was 1 hit (its own construction line), zero tests.
→ Check whether that `ok => true` branch still exists, whether a test now pins it, and whether the BotClient is reachable from a shipped install.

**#2 — The 8 inert generic request envelopes stay unregistered, and `Client::assertEncodable()` misattributes the cause.**
Claimed evidence: `src/Core/MTProto/Client.php:212-224` emits "is not encodable — no TL schema signature is registered for it" WITHOUT consulting `MethodRegistry::unsupportedReason()` (`src/Core/Schema/MethodRegistry.php:114`), which already holds the correct sentence. `grep -n 'invokeWithTakeout\|invokeWithBusinessConnection' src/Core/MTProto/TL/TLRegistry.php` was 0 hits.
→ Check current state of both. Is option (B) implemented now?

**#3 — The remaining 6 unaudited surfaces** (Bot HTTP API and Mini App auth were already done): (a) Passport/KYC document surface, (b) the full dashboard route table's per-`{id}` scoping, (c) the console-command "reports success, did nothing" class, (d) the database layer across MySQL/Postgres/SQLite, (e) the raw MTProto wire (IV rotation, unbounded `while(true)`, CONNECT status parsing), (f) Store chunking at real volumes.
Claimed evidence: `src/Teleframe/Passport/SecureValueTraversal.php:33` says "It does NOT decrypt anything"; three `while (true)` remain at `src/Core/MTProto/Connection/EncryptedConnection.php:780`, `MtprotoServerSession.php:273`, `src/Core/MTProto/Transport/VaultMtprotoAnswerer.php:172` (the last is "an unaudited serve loop"); `grep -n 'msg_key\|inner_data' src/Core/MTProto/Connection/PacketCodec.php` was 0 hits so IV/msg_key rotation has never been audited; `tests/Pg/` has only 4 files.
→ For each of the 6: is it now audited/closed, or still open? Name the evidence.

**#4 — No live Telegram run exists in this repo — every fixture is spec-derived.** Claimed: the only live-gated tests are owner-owned `VaultTerminalLiveTest` and `HotReloadLiveTest`, both `skip` by default. NOTE: the operator said on 2026-10-12 (verbatim, now stored in `.brain/verbatim/2026-10-12-notes.md`): *"teleframe does not have any live under bussinees app curently at this time its still under develop and we made the teleframe-app way to let it do real tests so its obvoius do not wory about data loss just make sure the dedicated database user pass is correct and do what ever you need"*. So the data-loss objection is withdrawn. Is there now an opt-in live gate? Has anything changed?

**#5 — SEC-3: purge two receipted SEC-1 blobs + revoke the session at Telegram.** Claimed: `.credential-guard-baseline:25-26` still carries both; `php bin/scan-credentials.php` prints both (`blob 2d807c497cb3`, `blob 9b24568f8d98`); both still reachable (`git rev-list --all --objects` -> 1 hit each).
→ Run `php bin/scan-credentials.php` and report its ACTUAL current output. This is owner-gated/destructive, so you only REPORT, you never purge.

**#6 — Cycle 8 browser-visible E2E (`/tg` renders the real vault account, switch re-seats the terminal).** Claimed owner-gated.

## Also check (the "Also owed, found but not fixed" section at the END of `.brain/verbatim-goals.md`)
Read the tail of that file. It lists: (i) `MirrorDeclaredSourcesPlaceRowTest.php` three falsified numbers (:383 says 21 edges/measured 37 across 29 tables; :26 says 34 tables/measured 36; :440-447 says the actions edge was "REVERTED" — it never was); (ii) `MirrorCatalog::load()` SYNTHESISES `tf_messages_service`, absent from the JSON, so the API reports 37 tables where the JSON declares 36 — every count taken from that API is off by one; (iii) the `fkClues` wart is now load-bearing (a UNIQUE violation is filed under a bucket NAMED foreign key, and eight consumers name each bucket explicitly, so nothing distinguishes a duplicate from a genuinely missing parent); (iv) six shipped tables carry a non-primary unique index — on MySQL `on duplicate key update` fires on ANY unique key, so if one is catalogued, `upsert()` will silently UPDATE the colliding row instead of raising.
→ For each: is it still true, fixed, or changed? These are all REAL DATA-INTEGRITY items, so verify carefully and give file:line.

## Hard rules
- ZERO regex understanding needed, but `preg_*()` is banned in `src/Teleframe/*` and `src/Core/*`.
- Never hand-edit generated artifacts. NEVER purge anything, never rewrite git history, never run a destructive command.
- A claim you did not verify by reading code or running a command is NOT a finding. Distinguish VERIFIED from UNVERIFIED.
- Do NOT run the full test suite (~75 min). Narrow targeted tests only, always `timeout -k 5 <secs>`.

## Return
A table: item -> STILL-OPEN / CLOSED / CHANGED + commit and/or file:line evidence. Then a ranked list of what is STILL OPEN and CODE-fixable (i.e. an agent CAN close it without the owner), ordered by blast radius x likelihood, each with the minimal concrete change. Then explicitly: which items need the OWNER and cannot be closed by an agent. Quote real command output for the credential scan. Never invent a line number.

I'll start by orienting myself in the repo and reading the ledger, then verify each item against current code.

Ledger read. HEAD moved from `1fa52749` (Cycle 29) to `077b65ba`, 895 commits total. Now verifying each item directly against current code, in parallel.

Items #1 and #2 both look closed by commit `5b4417e3`. Verifying in depth, and starting the credential scan plus the remaining items.

Items #1 and #2 confirmed CLOSED (tests green). Item #5 shows **3** exposures, not 2 — a new blob appeared. Now checking reachability, the six audit surfaces, and the tail items.

Key drift signals: `PacketCodec.php` moved, `tests/Pg/` grew 4→5, `while(true)` grew 3→16, and there are **new live gates**. Let me dig into the six surfaces, item #4, and the tail items.

Now the tail items — these are real data-integrity claims, so I'll verify each precisely.

Critical: `MirrorDeclaredSourcesPlaceRowTest.php` no longer exists. Locating it and checking the `fkClues` bucket fix.

Major findings emerging. The test file **moved**, and `tf_message_actions` PK is now peer-scoped. Verifying these carefully.

Now the remaining surfaces and the Cycle 45 "NEXT GOAL". Checking whether its two defects are closed.

Final round — verifying the wire/Store/console surfaces and running targeted tests to confirm the mirror fixes actually hold.

There's a `tests/Live/` directory — directly relevant to item #4.

Let me spot-verify the exact line numbers I'm about to cite.

All evidence gathered and line numbers verified. Here is the drift report.

---

# Ledger-drift report — teleframe `.brain/verbatim-goals.md` Cycle 29 ranked table

**Baseline:** ledger Cycle 29 written against HEAD `1fa52749` (2026-09-29).
**Current HEAD:** `077b65ba`. **895 commits** total — the ledger is 495 commits stale.

---

## 1. Verdict table

| # | Item | Verdict | Evidence |
|---|---|---|---|
| **1** | `BotClient::call()` fabricates success on empty body | **CLOSED** | `5b4417e3` (2026-09-29). `src/Bot/Services/BotClient.php:83` now gates on `$response->successful()`. Test `tests/Bot/BotClientEmptyBodyTest.php` → `OK (6 tests, 11 assertions)` |
| **2** | `assertEncodable()` misattributes cause; 8 envelopes inert | **CLOSED** | Same commit `5b4417e3`. `src/Core/MTProto/Client.php:262` consults `MethodRegistry::unsupportedReason()`, `:267` throws with that reason. Option **(B)** implemented; 34/36 frozen counts untouched |
| **3** | Six unaudited surfaces | **MIXED — 3 substantially advanced, 3 still open** | Per-surface breakdown below |
| **4** | No live Telegram run exists | **CHANGED (materially — an opt-in live gate now exists)** | New fenced live lane `src/Teleframe/Warm/{LiveEndpointPolicy,WarmLedger}.php`; `tests/Live/LiveWarmFenceTest.php` → `OK (15 tests, 49 assertions)`; `tests/Backup/LiveVaultSmokeTest.php` (`TELECLIENT_LIVE=1` + real session) |
| **5** | SEC-3 purge two blobs + revoke session | **STILL OPEN — and GREW from 2 to 3 exposures** | Actual scan output quoted below; all three blobs still reachable |
| **6** | Cycle 8 browser-visible E2E | **STILL OPEN**, owner-gated | `/tg` route exists (`DashboardRoutes.php:95`) but **no** Dusk/Playwright/Selenium/Selenide anywhere in the repo |

### Item #3 — six surfaces, individually

| Surface | Verdict | Evidence |
|---|---|---|
| (a) Passport/KYC documents | **STILL OPEN** | `getFile` appears **only in a comment** — `src/Teleframe/Passport/SecureValueTraversal.php:35`. No `setPassportDataErrors` implementation. Traversal *completeness* is tested (`tests/Passport/SecureValueTraversalTest.php`), but there is no document-download path at all |
| (b) Dashboard `{id}` scoping | **CLOSED** | Every URL-`{id}` controller resolves scoped: `AccountsController.php:39`, `AppsController.php:69`, `RelayPresenceController.php:45,69`, `RelaySwitchController.php:40`, `RelayTicketController.php:50` — all `scopedAccounts(...)->whereKey($id)->first()`. **One unscoped lookup exists:** `RelayTicketController.php:83` `TelegramAccount::query()->whereKey($accountId)`, but `$accountId` comes from a signed ticket, not the URL |
| (c) Console "reports success, did nothing" | **ADVANCED** | `tests/Laravel/DoctorHonestyTest.php` ("teleframe:doctor must not report a healthy install for a broken one") and `tests/Laravel/Console/ConsoleCommandsCoverageTest.php` exist. Not a full audit — coverage is per-command, uneven |
| (d) DB layer MySQL/Postgres/SQLite | **ADVANCED** | `tests/MySql/` grew from a curated-dial-only test to **19 files** (`EveryClassifiedEndpointIngestsOnMysqlTest.php`, per-family FK tests, `ForeignKeysAreEnforcedOnMysqlTest.php`); `tests/Pg/` grew 4 → **5** files |
| (e) Raw MTProto wire | **CHANGED — the ledger's evidence was a PATH ERROR** | `PacketCodec.php` is not at `src/Core/MTProto/Connection/`, it is at **`src/Core/MTProto/Crypto/PacketCodec.php`**, and it *does* implement msg_key derivation + AES key/IV + verification (`PacketCodec.php:81-86, 120-129`). "IV rotation never audited" is **UNVERIFIED/overstated**. `while(true)` grew 3 → **16**; `VaultMtprotoAnswerer.php:186` serve loop still unbounded |
| (f) Store chunking at volume | **ADVANCED (arithmetic)** | `tests/Store/ChunkArithmeticTest.php`, `ChunkPlannerTest.php`, `MessagePeerScopedPrimaryKeyTest.php`, plus a 9-file `ColdCopy*` suite. "Real volumes" (network, large payloads) still unproven |

---

## 2. Item #5 — actual credential scan output

```
credential-guard: ACCEPTED (baseline .credential-guard-baseline) history@tests/MySql/EveryClassifiedEndpointIngestsOnMysqlTest.php:1230: contiguous run, 300 chars, blob 1336458399af (value withheld)
credential-guard: ACCEPTED (baseline .credential-guard-baseline) history@docs/verbatim/2026-09-14-nf5-schema-remediation-and-progress-rally.md:83: contiguous run, 1080 chars, blob 2d807c497cb3 (value withheld)
credential-guard: ACCEPTED (baseline .credential-guard-baseline) history@docs/verbatim/2026-09-14-nf5-schema-remediation-and-progress-rally.md:109: contiguous run, 1080 chars, blob 9b24568f8d98 (value withheld)
credential-guard: PASS with 3 receipted exposure(s) still reachable — purge them (SEC-3), then delete their line from .credential-guard-baseline
credential-guard: clean (5636 files scanned (git working tree (tracked + untracked)), min run 200, fragment on, history scanned (every commit reachable from all; 895 of 895 commits present, object set COMPLETE — not shallow, no object absent))
```
Exit code **0**.

**All three blobs are reachable** — `git rev-list --all --objects | grep -c <sha>` → `1` each for `1336458399af`, `2d807c497cb3`, `9b24568f8d98`.

**Drift:** the ledger says two. The third (`1336458399af`, `.credential-guard-baseline:34`) is receipted as a **false positive** — synthetic300-char filler in a MySQL truncation probe; the working-tree copy is prose (verified: `EveryClassifiedEndpointIngestsOnMysqlTest.php:1228`). So the *real* credential exposure is still the two SEC-1 blobs; the count moved because the gate grew receipted non-credentials alongside it. **Report, not purge** — destructive, owner-gated.

---

## 3. The four "Also owed" tail items

| Tail item | Verdict | Evidence |
|---|---|---|
| **(i)** three falsified numbers in `MirrorDeclaredSourcesPlaceRowTest.php` | **CLOSED (corrected)** | File **moved**: `tests/Schema/Mirror/` → **`tests/Ingest/MirrorDeclaredSourcesPlaceRowTest.php`**. Commit `3b5bf1b7` ("correct four falsified statements", comment-only). `:397` "thirty-seven edges rather than five"; `:412` "**21 IS THE WRONG NUMBER**" with the `grep -c '= MessageMedia;'` trap documented; `:407` "36 tables, 29 edge-bearing, 37 source entries"; the REVERTED claim is now `:445+` "**now OVERCOME rather than ignored**". Suite: `OK (16 tests, 86 assertions)` |
| **(ii)** `MirrorCatalog::load()` synthesises `tf_messages_service` | **STILL OPEN (mechanism unchanged, numbers moved)** | `MirrorCatalog.php:278` still applies `(new MirrorCtorSplitter($scheme))->apply($entries)`; `MirrorCtorSplitter.php:75` does `$out[self::TARGET] = $service`. Verified: `mirror-catalog.json` declares **39** tables and does **not** contain `tf_messages_service` → `tableNames()` (`MirrorCatalog.php:330`) reports **40**. Every count off by one |
| **(iii)** `fkClues` wart is load-bearing | **STILL OPEN — by the code's own written admission** | `MirrorFactWriter.php:186` "A FIFTH axis ... is filed in `fkClues`"; `:190` "RE-MEASURED 2026-10-04, and the answer is that the wart is **COSMETIC** — so no code changed." Actual write at `:878` still lands in `$fkClues`. Mitigations measured, not assumed: no consumer filters on the bucket |
| **(iv)** six shipped tables with non-primary unique index | **VERIFIED TRUE, unenforced** | `grep -rn '\->unique(' src/Laravel/Migrations/*.php` → 7 definitions across **6 distinct tables**: `tl_user_bindings`, `telegram_apps`, `telegram_accounts` (×2: `['app_id','label']` and `user_id`), `tg_update_routing`, `tf_store_backup_runs`, `tf_backfill_cursors`. **None is a mirror-fact table**, which is why `MirrorFactWriter.php:385-388` measures zero for its own scope — the risk is latent, not live |

---

## 4. Bonus finding — the Cycle 45 "⭐ NEXT GOAL" is CLOSED

The ledger's most severe open item (`tf_message_actions`, silent data loss + a fatal) has been fixed in the 495-commit gap:

1. **Silent data loss** — `32b3c760` ("tf_message_actions was keyed inside a scope it never declared"). `2026_09_29_000100_create_tf_mirror_gap_tables.php:247` is now `primary(['account_id','peer_type','peer_id','message_action_id'])`; JSON carries `scoped_by: [peer_type, peer_id]`.
2. **The fatal TypeError** — `9f23260b` ("a Vector<long> element is a scalar, and childRow() demanded an array"). `MirrorFactDecomposer.php:399` `childElement()` shapes scalar elements. `tests/Schema/Mirror/ScalarVectorChildElementTest.php` → `OK (5 tests, 27 assertions)`.

---

## 5. Ranked: still-open and CODE-fixable (no owner needed)

| Rank | Item | Blast × likelihood | Minimal concrete change |
|---|---|---|---|
| **1** | **Off-by-one in every mirror table count** (tail ii) | High × **Certain** — every consumer of `tableNames()` is already wrong by one | `MirrorCtorSplitter` is now a named, tested class. Either emit `tf_messages_service` into `mirror-catalog.json` via regeneration, or have `MirrorCatalog::tableNames()` exclude derived tables (mark `$service['derived'] = true` at `MirrorCtorSplitter.php:75`). **Also fix the stale comment at `MirrorDeclaredSourcesPlaceRowTest.php:401`**, which still says "37 where the file has 36" — the file has 39 |
| **2** | **`MirrorFactWriter` docblock is stale by3 tables** (NEW) | Medium × Certain | `MirrorFactWriter.php:387` states "the **36** tables named by `src/Schema/schema/mirror-catalog.json` were introspected". The JSON now declares **39**. Re-run the `pragma index_list` sweep over 39 and restate — the repo's own standard is *measure, then write down* |
| **3** | **Passport document surface has no implementation** (#3a) | Medium × Medium | `SecureValueTraversal.php:35` points at `help.getFile` as "a different concern" but that concern exists nowhere. Either implement the download path or record an explicit `NotImplemented` in the ledger so it stops reading as an oversight |
| **4** | **`while(true)` serve loop** (#3e) | Medium × Low | `VaultMtprotoAnswerer.php:186` is the only unbounded one not obviously bounded. Add an iteration/time cap matching the pattern already used in `EncryptedConnection.php:780` |
| **5** | **`fkClues` naming** (tail iii) | Low × Low — measured cosmetic three times | Only worth doing alongside rank 1: if the bucket array gains a key, carry it through the eight named consumers the docblock lists (`MirrorIngesterFactory` ×5, `MirrorChunkSync`, `MirrorUpdateIngester`, `MirrorResultIngester`, `UpdateIngestor`, `IngestGateCommand`, `BackfillCommand`, `TfIngestClue::BUCKET_*`) |
| **6** | **`RelayTicketController.php:83` unscoped lookup** (#3b) | Low × Low | Route through `scopedAccounts()` for consistency, even though the id arrives via a signed ticket rather than the URL |

Deliberately **excluded** from the fixable list: tail (iv) — real but unenforced and unreachable until a mirror-fact table gains a unique index; changing it now would be speculative.

---

## 6. Requires the OWNER — cannot be closed by an agent

| Item | Why |
|---|---|
| **#5 SEC-3** | History rewrite + revocation at Telegram. Irreversible, destructive. I reported only. |
| **#6 Browser E2E** | Operator's own words: *"you cant validate it without me it needs interaction"*. No driver exists; installing one would not produce the judgement the item asks for. |
| **#4 live Telegram run** | The **objection is withdrawn** — verbatim confirmed at `.brain/verbatim/2026-10-12-notes.md:84` (*"teleframe does not have any live under bussinees app curently… do not wory about data loss just make sure the dedicated database user pass is correct"*). The fencing infrastructure now exists (`LiveEndpointPolicy` allowlist + `WarmLedger` once-per-SHA). **What remains is a funded account + the dedicated DB user's password** — not an engineering task. An agent can widen the allowlist on review; it cannot supply the credential. |
| **#3(e) CONNECT status parsing / deep wire** | Auditable read-only, but the ledger's headline evidence for it was a **wrong path** and must be re-derived before anyone ranks it. |

---

**Honesty notes.** No line number above is inferred — each was read or `sed`-printed at the stated offset. Three claims in the old ledger are **contradicted by current code** and should not be carried forward: (1) "IV/`msg_key` rotation has never been audited" — wrong path, `Crypto/PacketCodec.php` implements it; (2) "the falsified numbers in `MirrorDeclaredSourcesPlaceRowTest.php`" — the file moved and the numbers were corrected; (3) "two receipted exposures" — there are three lines, two of them real.
