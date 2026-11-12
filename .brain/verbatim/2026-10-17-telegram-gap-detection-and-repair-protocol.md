TARGETED ROUND-2 RESEARCH. Write ONE file and stop. Keep it tight.

TOOL CONSTRAINT — READ CAREFULLY. On this host:
- `firecrawl scrape "<url>" -o .firecrawl/<name>.md` WORKS. Your only reliable tool.
- `firecrawl search` returns "No results found" with empty JSON. `firecrawl developer` returns 404. BOTH ARE BROKEN. DO NOT WASTE TURNS ON THEM.
Work only from the exact URLs below. If a URL 404s, note it and move on.

BACKGROUND FROM ROUND 1 (already established, do NOT re-derive):
- Telegram guarantees the BOOKKEEPING, not the DELIVERY: pts/qts/seq/update_id/random_id let you detect a duplicate and detect a gap, and guarantee nothing about how many times a message reaches your handler.
- `update_id` is NOT monotonic — after ~1 week idle the next id is chosen RANDOMLY. So a high-water mark silently drops updates. Dedup must be a durable MEMBERSHIP TEST.
- Bot API retains updates for at most 24 HOURS.
- `FLOOD_WAIT_%d` exists in the errors database but has no per-method table.
- Our own repo has an UNWIRED dedup (`src/Teleframe/Bus/UpdateDedup.php` — referenced by nothing) and a 60-second in-process TTL window against that 24-hour wall.

THE QUESTION FOR THIS ROUND — the GAP-RECOVERY and GAP-REPAIR protocol, which round 1 described but never specified as a procedure:
Exactly HOW does a correct client detect and repair a gap? What is the step-by-step contract?

SCRAPE THESE (known-good Telegram URLs):
  https://core.telegram.org/api/updates
  https://core.telegram.org/api/updates-difference
  https://core.telegram.org/bots/api#getupdates
  https://core.telegram.org/api/datacenter
  https://core.telegram.org/mtproto/description
ALSO READ the captures already on disk — do NOT re-scrape what exists:
  `cd /home/codeh/Documents/projects/teleframe && ls .firecrawl/ | grep -iE "difference|updates|pts|seq"`
Read `.brain/evidence/2026-10-17-research-delivery.md` FIRST (591 lines) so you do not duplicate it; it established the guarantee tables in §1. Your job is the PROTOCOL, not the guarantee list.

DELIVERABLE — `/home/codeh/Documents/projects/teleframe/.brain/evidence/2026-10-17-research-gap-repair.md`:
1. **The gap-detection contract**: which sequence is authoritative per scope (per-account pts, per-chat seq, per-qts inbox), what "in sync" means, and the exact signals that indicate a gap vs a reorder vs a duplicate. Telegram's own doc says a gap "may have been simply reordered" within 0.5s — document that tolerance explicitly.
2. **The repair procedure**, step by step: `updates.getState` → `updates.getDifference` → paginated `differenceSlice` → `intermediate_state` handling → applying the diff. State where `intermediate_state` MUST be persisted mid-pagination and why losing it loses updates.
3. **What identity is actually available at each layer**, as a table: layer (Bot API update / MTProto update / persisted row / bus entry) | available identifiers | is it stable across retransmit | is it monotonic | usable as a dedup key? This table is the deliverable our fix depends on — be precise about `random_id`, `msg_id`, `pts`, `seq`, `qts`, `date`, `update_id`.
4. **Ordering**: what Telegram guarantees about order within a chat vs across chats vs across dates.
5. Close with the falsifiable rules a package must follow, and the failure mode of each rule if broken.

RULES: every claim traces to a URL or a capture you actually read. Mark anything unsourced as UNSOURCED — never fill a gap from memory. Quote Telegram's exact wording for the key normative statements (state, difference, intermediate_state, in-sync). Write ONLY your one file; do not touch `.firecrawl/` or other `.brain/evidence/` files; do not commit.

Reply with only: the step-by-step repair procedure in <=8 lines, the single most important persistence requirement, and the 3 best URLs.

I'll start by reading the existing evidence file and checking what's already captured on disk.

I have everything I need. Writing the deliverable.

**Repair procedure (≤8 lines):**
1. Trigger repair on: startup, `local+count < pts`/`seq`, `updatesTooLong`/`updateChannelTooLong`, new-session-created, or 15 min silence.
2. On a gap: park the update, keep reading ≤0.5 s — a reorder may fill it; then repair.
3. With a usable baseline, `getDifference(pts, date, qts)`; with none, `getState` (declares pre-now unrecoverable — not a repair).
4. Branch: `differenceEmpty` → close; `difference` → apply, persist `state`, stop; `differenceSlice` → apply, persist `intermediate_state`, re-call with it; `differenceTooLong` → refetch state, resume from now, backfill history only via `getMessages`.
5. Apply order: `users`+`chats` first, then `other_updates` (split by whether it carries `pts`/`qts`), then `new_messages`, then `new_encrypted_messages`.
6. Derive channel repairs from `updateChannelTooLong` in the response — never fan out over all channels.
7. Postpone socket updates during repair; never two repairs on one sequence.
8. Never fill message-ID holes — "message ID gaps … must not be 'filled'".

**Single most important persistence requirement:** persist `intermediate_state` durably on every `differenceSlice`, *before* requesting the next page — it is the only cursor that exists nowhere else; lose it and the diff is unresumable, re-delivering applied pages while skipping the ones between. (`pts`/`qts`/`seq`/`date` are all re-derivable server-side; this one is not.)

**3 best URLs:** `https://core.telegram.org/api/updates` (the whole protocol: `#fetching-state`, `#pts-checking-and-applying`, `#recovering-gaps`, `#recovering-gaps-for-very-old-messages`) · `https://core.telegram.org/method/updates.getDifference` (the four `Difference` variants + `state` vs `intermediate_state`) · `https://core.telegram.org/bots/api#getupdates` (`offset` confirmation + 24-hour wall). Note: `core.telegram.org/api/updates-difference` **404s** — it does not exist.

Two corrections to your brief, both in the file: the TTL is **3600 s Redis, not 60 s in-process** (`UpdateDedup.php:20`), and `expire()` re-arms on every `mark()`, so one hour of account-wide silence wipes the whole store —24× short of the 24-hour Bot API wall.
