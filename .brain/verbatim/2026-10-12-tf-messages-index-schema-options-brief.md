L2 read-only OPTIONS lane in /home/me/Documents/projects/teleframe. You own ONE decision cluster: **index shape and query cost**.

FIRST read: `.brain/evidence/2026-10-11-defect-hunt-full-ledger.md`, section "LANE: Performance (0b3a5721)". The systemic finding: `tf_messages` has exactly ONE index — its PK `(account_id, peer_type, peer_id, id)` (`2026_09_14_200010_create_tf_messages_tables.php:211`). A duplicate index was DELIBERATELY DELETED at `:212-221` because it duplicated the PK. That is correct FOR THE PER-PEER READ PATH, but every query that constrains `account_id + id` WITHOUT the peer legs gets `id` stuck behind two unconstrained PK columns. `tf_messages` is the table the repo's own docs call unbounded. Three reachable faces:
  H1 `src/Laravel/Http/Controllers/Dashboard/TgController.php:234` — `TfMessage::forAccount($accountId)->whereIn('id',$ids)->get()` → every dashboard render scans the account's ENTIRE message history to draw 50 previews.
  H2 `src/Teleframe/Ingest/MessageSearchQuery.php:170-174` — the default (account-wide) path adds no peer predicate, so `id` is unreachable AND not sorted within the account partition, so `ORDER BY id` adds a FILESORT on top of the scan. The docblock at `:31-32` claims "the join back to tf_messages is an index seek per surviving id rather than a scan" — false for the default path.
  H3 `src/Teleframe/Store/SafeDelete.php:240-243` — `tf_message_search` PK is `(account_id, token, peer_type, peer_id, id)`, so `id` is column 5; the secondary `tf_message_search_message_idx (account_id,peer_type,peer_id,id)` also fails because both peer legs are unconstrained. ~2.5M–10M index rows scanned per delete for a 50k-message account.
Also: `MirrorFactWriter`'s three DDL caches are locals of `write()` (F4 in another lane's cluster) causing up to ~90 `information_schema` round trips per message; `MAX_TOKENS=2048` raises the per-message search-row ceiling 64x; `tstore ls` does an unbounded `->get()` plus a per-row manifest `json_decode` (~200-300 MB peak on a modest bucket); whole Telegram files are assembled in RAM by `.=` (2-4 GB at the Premium ceiling).

ABSOLUTE RULES: NEVER edit/create/stage/commit/revert/stash/checkout. NEVER run migrations or `php artisan teleframe:*`. NEVER write to a DB — you CANNOT EXPLAIN or run EXPLAIN. NEVER open a network connection. READ-ONLY. Only read + bounded probes in /tmp. Bound every command `timeout -k 5 <secs> <cmd>`; exit 124 is a named failure.

DELIVERABLE — an OPTIONS BRIEF, not an implementation. This cluster is about a SCHEMA DECISION, so be precise about what each option costs in storage, write cost, and migration risk.

Per finding: (1) 2+ concrete options incl. status quo; (2) feasibility VERIFIED against the actual DDL and query code — quote the Blueprint line and the query; (3) cost — bytes on disk per row, INSERT/UPDATE cost change, whether a backfill/index rebuild is needed on a large existing table (quote any estimate the repo itself makes about row volume — `docs/scaling.md` says none, which is itself a finding); (4) what it makes WORSE (does a wider index slow the hot write path? does it duplicate the PK?); (5) recommendation + the early signal that proves it wrong; (6) interactions.

SPECIFIC QUESTIONS YOU MUST ANSWER WITH EVIDENCE:
- **The central schema decision.** Given the PK MUST be `(account_id, peer_type, peer_id, id)` for correctness (Telegram numbers messages per chat — the old `(account_id,id)` key overwrote 80.98% of a real account's history), what is the RIGHT index set? Options: (a) add `(account_id, id)` as a SECONDARY index (accepting the duplicate-prefix storage); (b) add a covering index `(account_id, id, peer_type, peer_id)`; (c) denormalise a computed natural key; (d) accept the scans. For each: how many bytes per message row does it add (compute from the column widths in the DDL), what does it cost on the per-message INSERT path, and does it actually make H1/H2/H3 seek? Quote the index column widths so the byte estimate is real, not hand-waved.
- **Is a duplicate-prefix index even allowed here?** The repo deleted one deliberately at `2026_09_14_200010:212-221` — READ THE REASON in the docblock before proposing to re-add one. If the deletion was for a real reason (write amplification, size, the MySQL index-prefix rules), your proposal must confront that reason explicitly rather than re-litigate it.
- **H2 specifically.** Is the account-wide search path even a supported use, or is per-chat search the only real consumer? Trace the callers of `MessageSearchQuery` (grep). If no shipped caller uses the account-wide path, the cheapest fix may be to require a peer rather than add an index — say so if that is what you find, and verify it.
- **H3.** Reachability was confirmed: `UpdateIngestor.php:923-924` nulls the peer when `PeerShapeTool::normalize()` yields 0. What is the correct index for a peer-less delete? Is `(account_id, id)` enough, or does the delete also need `token`?
- **The no-volume-estimate problem.** `docs/scaling.md` declares NO row volume, NO growth rate, NO retention window — which the hunt recorded as a finding in itself. Options: measure it from the live/deployed database (is one reachable? probably not), add a documented estimation procedure, or state bounds. Which is the honest first step, and what would you measure?

RETURN: an options brief per finding in the format above, plus a table of every proposed index with its computed per-row byte cost and the queries it makes seek vs scan. Where you had to estimate rather than measure, SAY SO and show the arithmetic. Mark UNVERIFIED claims explicitly.

I'll start by reading the evidence ledger section for this lane, then verify every claim against the actual DDL and query code.

Working tree has other lanes' uncommitted work — I'll stay strictly read-only and not touch it. Reading the ledger section for my lane.

Now I have the lane's findings. Let me verify every claim against the actual DDL — starting with the migration and the deliberate index deletion.

Critical confirmation: the deleted index was `(account_id,peer_type,peer_id,id)` — an **exact** duplicate of the PK, deleted for *write amplification*, not for prefix-overlap. That distinction drives the whole recommendation. Let me verify the rest.

H1 confirmed verbatim. Now H2 — the search query, its docblock, and critically, **its callers**.

Two discrepancies already: the path is `Ingest/Queries/` not `Ingest/`, and `search()` appears to have **no `src/` caller**. Let me verify both rigorously.

Important: `MessageSearchQuery` may have **zero production callers**. Let me verify exhaustively before drawing a conclusion.

Confirmed: `search()` has **zero `src/` callers** — only tests. Let me make that airtight and then verify H3.

`MessageSearchQuery::search()` has **zero production callers** — tests only. Now H3's real path and the `tf_message_search` DDL.

H3 confirmed, and note the migration explicitly references "the old `(account_id,id)` index" — direct evidence the repo once had exactly what I'd propose. Let me gather the column widths for byte math.

Now let me verify reachability of H1, the model scope, the DB engines in play, and the volume figures' provenance.

Both MySQL and PostgreSQL are supported engines — that materially affects index byte math. Let me verify `forAccount`, the PG track's index behavior, and confirm no live DB is reachable.

Binaries exist but no `.env` — and I must not open a connection, so live measurement is out. Let me check git history for the *original* `(account_id, id)` index — decisive evidence for the proposal.

Decisive: git history shows the PK **was** `(account_id,id)` and the deleted index was `(account_id,peer_type,peer_id,id)` — never a duplicate `(account_id,id)` secondary. Let me verify the plan-test regex claim and the volume figures' provenance.

Now let me verify the remaining sub-findings and compute byte costs from the actual column widths.

`MAX_TOKENS=2048` was a deliberate correctness fix, not a careless raise — important nuance. Let me locate MirrorFactWriter and confirm the cache-scope finding, plus check token byte widths.

Let me verify the H3 peer-null reachability precisely — whether search rows actually carry 0/0, which would change the right fix.

Critical finding: `forgetMany` with only *one* peer leg produces the same index gap. Let me verify that and check `docs/scaling.md`.

Major lead: in H1 the ids are per-dialog `top_message`, so `whereIn('id',...)` is ambiguous by construction. Let me verify the call site.

H1 has a **latent correctness bug** beyond the performance issue. Let me verify and check migration precedent for large-table index adds.

Let me confirm the correct-column-index precedent (tf_users PK `(account_id,id)`) and compute the byte arithmetic precisely.

Key correction found: option (b) as specified is **not** covering for H1/H2 (they select all columns incl. `message`). Let me verify the engine-difference and the plan-test regex.

Let me empirically verify the regex-crossing-`|` claim rather than assert it.

My probe revealed something more fundamental than the `|` claim. Let me verify precisely.

Let me verify the write path (what an added index costs per message) and the remaining sub-findings.

I have everything verified. Let me do a final check on the PG vs MySQL index difference and the SafeDelete peer-gap count.

All claims verified. Writing the brief.

Read-only confirmed: the repo working tree is byte-identical to session start (14 entries, same as the initial `git status` — my earlier "13" was a miscount of my own list). All probes confined to `/tmp/tfprobe/`.

## OPTIONS BRIEF delivered — `/tmp/tfprobe/OPTIONS-BRIEF-index-shape.md`

**Six corrections to the brief as issued**, all verified against source:

1. **Two paths were wrong**: `MessageSearchQuery` is in `Ingest/Queries/`, `SafeDelete` in `Ingest/`, not the paths given.
2. **The H2 plan-test flaw is worse than reported.** The brief blames the regex `.` crossing `|`. True but secondary — **`id=` is a substring of `account_id=`**. Probe-verified: the exact plan the defect predicts (`SEARCH tf_messages … (account_id=?) | USE TEMP B-TREE FOR ORDER BY`) **passes** `MessageSearchPlanTest.php:155`. The test cannot fail while the leg is account_id-only.
3. **H1 hides a correctness bug.** `keyBy('id')` + index-back-by-`top_message` collapses dialogs sharing an id — and the repo's own measurement says 136 dialogs hold `id=1`. Two dialogs render **each other's message text**. An index makes this *faster*, not fixed.
4. **H2's account-wide path has zero shipped callers** — no `use`, no `new`, no container binding; every `src/` hit is a docblock. Only tests execute it.
5. **H3's gap is 3-of-4 combinations, not 1** — `forgetMany` applies peer clauses independently, and `UpdateIngestor:923-924` nulls each leg independently.
6. **`MAX_TOKENS=2048` was a deliberate correctness fix** (silently truncated queries returned *wrong answers*). Flag, don't "fix".

**The central schema answer.** The deliberate deletion at `:212-221` is **not** precedent against option (a) — it removed an *exact* PK duplicate with zero read benefit. `(account_id, id)` is a different column order serving a different access path. Git history proves the repo **once had exactly this index — as the PK**. Re-adding it as a *non-unique secondary* restores reads without touching uniqueness, which stays in the PK. **Computed from verified Blueprint widths** (8/4/1/8 = 21 B PK): ~30 B/row amortised, **~28.6 MB per 1M messages** (PG ~22 MB, cheaper — it stores a TID, not the PK).

**Option (b) is rejected on a false premise**: InnoDB already carries the PK in every secondary, so (b) costs **Δ0 vs (a)** — and it isn't covering anyway, since H1/H2 `get()` all columns including `message` TEXT.

**The most important number the brief missed:** H3's equivalent index lands on a table with **50–200 rows per message**, so it costs **~10–50× more** than H1/H2's — on the hottest write path.

**Honest first step on volume:** no DB is reachable (binaries present, **no `.env`**, connections forbidden). And the repo's only figure —204,138,975 — is a **ceiling** (`sum(top_message)`), not a row count. Sizing an index from it over-provisions by orders of magnitude.

**Net: 4 of 5 headline findings need no new index.** The index the framing centres on ranks last.
