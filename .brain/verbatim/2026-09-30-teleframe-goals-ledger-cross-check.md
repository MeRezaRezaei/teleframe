You are an EXTRACTION agent for a goal-driven development cycle in the PHP repo at /home/me/Documents/projects/teleframe (a Telegram MTProto + Laravel package). Repo root: /home/me/Documents/projects/teleframe

You are RE-DISPATCHING a surface whose previous agent was canceled before reporting. Nothing it left behind survives (it was read-only; the working tree is clean apart from a pre-existing AGENTS.md modification and docs/verbatim-goals.md, both NOT yours — leave them alone). Start from scratch. Keep nesting shallow and return within a reasonable time with a report even if not every item is resolved. An honest partial report beats a thorough one that never lands.

CHILD LEVEL: L1. You own ONE extraction surface (the goals-ledger cross-check) end to end. You MUST NOT expand into any other surface, MUST NOT re-decide the cycle, and MUST NOT edit or create ANY file in the repo (other agents are working in the same tree; your report is the only deliverable). At most TWO narrow subagents, shallow.

YOUR SURFACE: THE GOALS-LEDGER CROSS-CHECK. The cycle's goal index is /home/me/Documents/projects/teleframe/docs/verbatim-goals.md (38 cycles recorded). Find the next GOAL that comes from reconciling the ledger's claims against the real code.

Method (no shortcuts):
1. Read docs/verbatim-goals.md. Collect EVERY line item still marked `- [ ]` (open) and every entry whose prose says "Not started", "still unstarted", "ruled out for the Nth consecutive round", "unverified", or "deferred decision".
2. For the highest-value ones, go to the code and MEASURE whether it is still true today. Prefer falsifying: a small throwaway PHP snippet under /tmp (NEVER in the repo) exercising the real class, or one bounded targeted phpunit file. A claim you did not execute is unverified — say so.
3. Output the ranked result. For the single highest-potential goal give: the verbatim slice it comes from (quoted exactly, with file:line into docs/verbatim/ or docs/verbatim.md), the current code state with file:line evidence, WHY it matters for a first release, and the minimal concrete change that closes it. Rank by blast radius x likelihood x cheapness, and say explicitly what you ruled out and why.
4. If nothing survives — every open ledger item genuinely already fixed or genuinely owner-gated — say exactly "NO OTHER GOAL" and name the three items you checked hardest with their evidence.

ALREADY BEING IMPLEMENTED THIS CYCLE by other agents — do NOT re-report these two:
- Goal A: the relay transport has no stall/lifetime budget during the MTProto DH handshake, and nextFrame()'s internal loop makes the stall counter unreachable (src/Core/MTProto/Transport/VaultMtprotoAnswerer.php).
- Goal B: backfill and the public ingest API bypass the mirror ingester and write only 3 of a message's 30 child tables (src/Teleframe/Ingest/UpdateIngestor.php:304-313 plus the provider bindings). Cycle 37's ruling-out of this was falsified — do not re-derive it.
Report the NEXT strongest item instead, and say plainly in one line if A/B outrank yours in reality.

HARD RULES (non-negotiable):
- EVERY command carries a real timeout: `timeout -k 5 <seconds>` sized to the real duration (grep 30, php snippet 60, one phpunit file 180). Exit 124 is a reportable failure, never a silent retry loop.
- Do NOT run `composer verify`, the full suite, or any long gate in your terminal — that belongs to GitLab CI. Bounded targeted runs only.
- Zero regex in src/ outside src/Laravel, src/Schema, src/Bot — flag violations if you find one.
- Never commit, never push, never touch .env or a real Telegram session string.
- Never ask a question. Find and print the answer. You cannot see this conversation, so do not ask for context.
- Scratch files only under /tmp.

Report back, in full: (a) the single ranked next goal with its verbatim slice, evidence, and minimal fix, (b) the "not started / ruled out" items with measured current status, (c) the exact commands you ran with their exit codes, (d) "NO OTHER GOAL" if that is the truth. Be concrete with file:line. Do not pad.

I'll start by reading the goals ledger.

Now two narrow parallel probes on the biggest unmeasured ledger claims, while I keep working the IdentityLock surface myself.

That's clean. Let me collect the two probes.

Both ledger claims I dispatched measured stale. Now verifying the IdentityLock finding properly.

Found something real and measurable. Let me verify it hard.

Executed and confirmed. Let me pin the exact lines and check the 1-word-message reality.

Confirmed both directions. Final check that no cap exists elsewhere and it's not in the ledger.

Report.

## (a) The ranked next goal

### `MessageSearchIndexer::MAX_TOKENS = 32` silently truncates both the index and the query, and the docblock's "symmetric, so the two can never disagree" is exactly backwards

**Verbatim slice** — the operator's first-release anchor, `docs/verbatim/2026-09-27-notes.md:628` — *"we must get ready for first version usage"*; and the capability it serves is V1.6's read-your-messages requirement, `docs/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md:68-77` — *"if i want to connect my ai to read my telegram messages and answer them i should be able to"*. That capability is precisely a search over ingested message text.

**Current code state (measured, executed — not inferred):**

- `src/Teleframe/Ingest/MessageSearchIndexer.php:117` — `private const MAX_TOKENS = 32;`
- `src/Teleframe/Ingest/MessageSearchIndexer.php:159-161` — `if (count($tokens) >= self::MAX_TOKENS) { break; }` inside `tokenize()`. `tokenize()` is **static and shared by the writer and the reader**: `MessageSearchQuery::search()` calls it at `src/Teleframe/Ingest/Queries/MessageSearchQuery.php:78`. The same truncation runs on the query.
- `src/Teleframe/Ingest/MessageSearchIndexer.php:110-116` (the docblock justifying it) claims: *"The cap is applied to BOTH sides, which is symmetric: a query is rejected past the same bound, so the two can never disagree about which tokens exist."* **No query is ever rejected.** `MessageSearchQuery.php:84-86` only rejects an *empty* token list; a 40-term query is silently reduced to 32 terms and then executed. The stated safety property does not exist, and its absence is what makes both defects below.

**Executed evidence** (real classes, real DDL shape, `/tmp/probe_e2e.php`, exit 0):

```
indexed token rows: 32 (of 40 distinct words in the message)
  search('w1')  -> 1 row(s)
  search('w32') -> 1 row(s)
  search('w33') -> 0 row(s)   <<< MESSAGE CONTAINS IT, SEARCH SAYS NO
  search('w40') -> 0 row(s)   <<< MESSAGE CONTAINS IT, SEARCH SAYS NO
```

**Defect 1 — silent false negative, the writer side.** A realistic 109-word message: **60 of 109 words (55%) are unsearchable forever.** Measured on natural text (`/tmp/probe_real.php`, exit 0): the dropped words were `closes … the search index should be rebuilt on install or lazily on first search`. Telegram's own message limit is 4096 characters — roughly 600+ words — so 32 distinct words is not a pathological-paste guard, it is a *routine* cap. `index()` at `:181-201` deletes then inserts without ever recording that tokens were dropped; `MessageSearchQuery` reports `[]` and the caller cannot distinguish "not indexed" from "not there".

**Defect 2 — silent false positive, the reader side, and the more dangerous one.** The multi-token path is an AND, built by `GROUP BY id HAVING COUNT(DISTINCT token) = count($tokens)` (`MessageSearchQuery.php:104-106`) where `count($tokens)` is the **truncated** count. Executed (`/tmp/probe_fp.php`, exit 0): a message containing only `w1…w32` **matched a 40-term AND query** requiring `w33…w40`, because those 8 terms were dropped before the HAVING. The AND is silently downgraded to a 32-term AND. A host building "find the message where all these terms appear" gets a message that fails 8 of the 40 constraints, with no signal.

**Why it matters for a first release.** This is the same false-green class the ledger has paid to remove five times, and it is the *narrowest blast radius of anything I measured* — it is confined to two files, needs no migration (the cap is a code constant; `tf_message_search` already holds unbounded rows per `(account_id, id)`), and it is a strict improvement: a raised/removed cap is falsifiable by the probe above going green. V1.6 is a named first-release capability and search is how a host reads history. It is also **not in the ledger at all** — `grep -c "MAX_TOKENS" docs/verbatim-goals.md` → **0**, and the search index itself was introduced only in cycle 33's unstarted list as `MessageSearchQuery`'s `select *` item, which is now closed. The cap has never been examined by any round.

**Minimal concrete change:**
1. `src/Teleframe/Ingest/MessageSearchIndexer.php:117` — raise `MAX_TOKENS` from 32 to a bound justified by the real constraint (the existing `MAX_TOKEN_BYTES = 255` per-token bound plus a per-message row budget; 512 or 1024 covers any realistic message), **or** stop breaking and index all distinct tokens, keeping the cap only as a documented extreme guard.
2. `src/Teleframe/Ingest/Queries/MessageSearchQuery.php:84-86` — make the reader's behaviour *actually* match the docblock: if `strlen`/word-count of the raw query exceeds the cap, **refuse loudly** rather than truncate. One `if` + one `TelegramException` (or an empty-with-clue return).
3. `src/Teleframe/Ingest/MessageSearchIndexer.php:181-201` — when the writer truncates, record it as a clue rather than silently, so the "unfindable" case is visible.
4. One test in `tests/Ingest/Queries/MessageSearchQueryTest.php`: index a 40-word message, assert `search('w40')` returns it (red today, green after) — and a 40-term AND query returns only the message carrying all 40.

## (b) Open / ruled-out ledger items, measured

| Ledger item | Measured status today | Evidence |
|---|---|---|
| **Cycle 32** — "ingest hot path pays a Redis round trip per field, per update" (RouteTable) | **ALREADY FIXED, ledger stale.** `e18d9128` hoisted the read. One `HGETALL tg:bus:routes` per `consumeOnce()` pass, lazy (`??=`), threaded into `handleEntry()`. **0 routing lookups per update.** Cached at `src/Teleframe/Bus/IngestConsumer.php:298`; pure matcher `RouteTable::matchIn()` at `src/Teleframe/Bus/RouteTable.php:76`. `tests/Bus/RouteTableSnapshotCostTest.php` (4 tests, exit 0) pins the call count. | probe A |
| **Cycle 31** — 9 top-level tables never created | **ALREADY FIXED, ledger stale.** 0 missing; all 36 catalog top-level tables have a `Schema::create` (268 unique creates in `src/Laravel/Migrations/`). All 9 named tables present. | probe B |
| **Cycle 34** — "207 child tables the resolver builds and the ingest path writes, that no migration creates" | **ALREADY FIXED / claim wrong.** 0 missing. The apparent gaps are `FK→` children that alias **shared catalog tables**, not `{parent}_{field}` names — `src/Schema/Mirror/MirrorTableResolver.php:255-265` returns the catalog-named table. `tf_wallpapers_document` → `tf_documents` (exists). `tests/Ingest/MessageChildSetParityTest.php` now gates resolver-child-set ↔ DDL parity. | probe B |
| Missing-table crash semantics | Correct and intentionally loud: `MirrorFactWriter.php:192` rethrows anything that is not FK/NOT-NULL/unknown-column; ingest does not wrap it. Not a defect. | probe B |
| **Cycle 33** — `MessagesUnion` bare `select *` | **ALREADY FIXED.** Explicit `MESSAGE_COLUMNS`/`SERVICE_COLUMNS` + `projection()` padding with `NULL AS col` (`:68-141`). I ran it: `timeout -k 5 180 vendor/bin/phpunit tests/Schema/Mirror/MessagesUnionTest.php` → **exit 0, OK (2 tests, 11 assertions)**. Ledger's "still malformed on any driver" is wrong. | me |
| `BotClient::call()` fabricated `ok => true` on empty body | **ALREADY FIXED.** `src/Bot/Services/BotClient.php:83` now gates the synthetic `bot_result` on `$response->successful()`; `tests/Bot/BotClientEmptyBodyTest.php` exists. | me |
| `MessageSearchQuery` leading-wildcard `LIKE` (Cycles 30/32/33) | **ALREADY FIXED** — replaced by the token index; the class docblock names the old pattern as what it replaced. **But the replacement carries the new defect in (a).** | me |
| Cycle 29 "raw wire, three `while(true)`" | Re-measured: 13 `while(true)` in `src/`. The two that matter (`TelegramStoreChannel.php:668`, `:1029`, the `upload.getFile` part loops) break on a short part, so they terminate; `:609`/`:869` walk loops throw on no-forward-progress. `VaultMtprotoAnswerer.php:197` is **Goal A, already being implemented** — not re-reported. | me |
| `IdentityLock` has no production caller | **CONFIRMED dead** — `grep -rn "IdentityLock" src/ tests/ bin/` → class + test + a `use` in `bin/standalone-smoke.php:65` only, zero callers. The race it claims to guard is now structurally impossible: every table in `2026_09_14_200001_create_tf_users_tables.php` carries `primary(['account_id','id'])` (20 creates / 20 `primary([` lines), and `MirrorFactWriter::placeRow():325` upserts on the introspected real PK. Executed (`/tmp/probe_lock.php`, exit 0): the composite PK upsert converges to 1 row; a table with no PK genuinely does duplicate (2 rows for the same key) — which is what the class was for. **Real, but it is dead code, not a first-release correctness defect**; blast radius zero until someone wires it. Recorded, not ranked above (a). | me |
| SEC-3 (credential purge) | **Owner-gated.** Two user decisions required (history rewrite + session termination); not mine. | me |
| Browser E2E `/tg` | **Owner-gated** — needs a human in a browser, per the ledger's own note that probes cannot decide it. | me |
| Zero-regex rule | **Clean.** `grep` for `preg_*` outside `src/Laravel|Schema|Bot` → **1 hit, a comment** (`MessageSearchIndexer.php:65` explaining why `preg_split` is banned). No violation. | me |

## (c) Commands run, with exit codes

```
timeout -k 5 30   wc -l docs/verbatim-goals.md                                    0
timeout -k 5 30   git status --short                                              0
timeout -k 5 30   grep -n "^- \[ \]\|Not started\|unstarted\|ruled out|..." docs/verbatim-goals.md   0
timeout -k 5 30   sed/cat -n on BotClient.php, IdentityLock.php, EntityAggregator.php,
                  TfAnchorModel.php, MessageSearchQuery.php, MessageSearchIndexer.php,
                  MirrorFactWriter.php, TelegramStoreChannel.php, TelegramTier.php,
                  StoreService.php, NotificationSender.php                        0
timeout -k 5 30   grep -rn "IdentityLock|tl_anchor|MessagesDeleted|TfAnchorModel|tf_users|
                  MessageSearchQuery|RouteTable|while (true)|preg_*" src/ tests/ bin/  0
timeout -k 5 180  vendor/bin/phpunit tests/Schema/Mirror/MessagesUnionTest.php      0  (OK 2 tests/11 assertions)
timeout -k 5 60   php /tmp/probe_lock.php                                          0
timeout -k 5 60   php /tmp/probe_idx.php                                           0
timeout -k 5 60   php /tmp/probe_tok.php                                          0
timeout -k 5 60   php /tmp/probe_tok2.php                                         0
timeout -k 5 60   php /tmp/probe_real.php                                         0
timeout -k 5 60   php /tmp/probe_e2e.php                                          0  (after 2 harness fixes; first 2 runs were exit 255 — facade root not set, my error, fixed)
timeout -k 5 60   php /tmp/probe_and.php                                          0
timeout -k 5 60   php /tmp/probe_fp.php                                           0  (the false positive)
timeout -k 5 60   php -r '...tokenize(120-word message)...'                         0
```
Subagents (both `timeout`-bounded, read-only, no `composer verify`, no full suite): probe A on RouteTable, probe B on the migrations. All their commands exit 0; no exit 124 anywhere. Nothing written to the repo; scratch only under `/tmp`; `AGENTS.md` and `docs/verbatim-goals.md` left untouched; no commit, no push.

## (d) On A and B outranking mine

**Yes — A outranks mine; B roughly ties it.** A is a relay process pinned for ever by one stalled peer, on a package the operator must integrate into someone else's supervisor; mine is a search defect with a two-file fix. B (3 of ~31 child tables written by backfill and the public ingest API) is comparable in blast radius to mine but is a data-loss-shaped defect, so on likelihood × severity it is at least a tie, and it is already moving. I would not stall either of them for this; my goal is the next dispatch, and it is cheap enough (2 files + 1 test, no migration) to run as a third sibling.
