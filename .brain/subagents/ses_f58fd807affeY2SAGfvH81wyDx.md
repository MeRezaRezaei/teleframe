# Subagent report `ses_f58fd807affeY2SAGfvH81wyDx`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f5a472f66ffexZcMla3G7cJmC8`
- title: Re-baseline Ingest Queries tests (@general subagent)
- started: 2026-09-15T21:39:13Z
- messages: 36
- tokens in/out/reasoning: 51328/14386/0

---

Done. Tree clean, commit `35c37147` on `wt/sa4b-queries`.

**Results:** Both target files green — 9 tests / 13 assertions (was 9 errors). phpstan clean on changed src. Report at `/tmp/opencode/briefs/sa4b-queries-report.md`.

**What changed:**
- Re-based both tests off the legacy generated surface (`TlMessage`, `message_id`/`constructor_id`/`tl_data`/`message_text`/`created_at`) onto the curated dial (composite PK `(account_id, id)`, `peer_type`/`peer_id` pair, `date` INTEGER, `message` TEXT), building queries off `TfMessage`.
- Smallest src fixes (proven contract bugs): `MessageQuery` `recent`/`beforeId`/`afterId` now key on `id`; `since()` filters `date` (INTEGER) not `created_at`; `MessageSearchQuery` LIKE fallback searches `message` not `message_text`.

**DEPTH ISSUEs flagged:**
1. `MessageSearchQuery::searchPgsql()` reads a `search_vector` column that doesn't exist in the curated dial (zero tsvector/GIN defined) — PG track corrupt, belongs to SA-5/`tests/Pg`; needs a spec call.
2. `forPeer()` filters only `peer_id`, not the `(peer_type, peer_id)` pair — peer ids aren't unique across kinds.
3. `since()` now means "wire `date` ≥ cutoff", not "ingest-time" — the dial has no ingest-timestamp column.
