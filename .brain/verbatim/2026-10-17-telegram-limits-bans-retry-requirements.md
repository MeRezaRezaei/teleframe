WRITE-UP TASK — the research for this domain is ALREADY DONE and captured on disk. Two previous agents died before writing the file. Your job is to read the existing captures and produce the deliverable. Do NOT re-scrape what already exists.

ALREADY CAPTURED in `/home/codeh/Documents/projects/teleframe/.firecrawl/` — the most relevant files:
`core-flood.md`, `L3-flood.md`, `core-errors.md`, `L3-errors.md`, `official-errors.md`, `core-rate-messages.md`, `log-flood.txt`, `log-errors.txt`, `log-rate-messages.txt`, `map-flood.json`, `L3-request.md`, `L3-sendrecv.md`, `L3-transports.md`, `L3-unreliable.md`, `bot-api.md`, `bot-changelog.md`, `bot-features.md`, `api-webhooks.md`, `L3-mtproto-spec.md`, `L3-updates.md`, `L3-tdlib-update.md`.
Run `ls -la .firecrawl/` for the full 300+ list and pick out everything relevant to limits, errors, retries and bans.

STEP 1 — read the relevant captures properly, not just the filenames. The value is in the content.
STEP 2 — if a specific important gap remains (documented numeric broadcast limits, premium limits, or real enforcement stories), run `firecrawl search "…" -o .firecrawl/<name>.md` for JUST that. Be surgical; budget goes to write-up quality. `.firecrawl/` is gitignored.

DOMAIN — rate limits, quotas, FloodWait and ban risk: what triggers FloodWait; the 429 + `retry after` contract and why naive retries worsen it; broadcast and group-send caps and where the real documented numbers live; message-length/caption/entity/media caps and what a library must do instead of letting the user hit them; file-upload limits and premium-raised limits; bans/restrictions and what automation behaviour triggers enforcement; per-chat vs per-account vs global limits; correct backoff (exponential with jitter, respect Retry-After, per-chat budgets, no thundering herd); Bot API vs MTProto limit differences.

DELIVERABLE — `/home/codeh/Documents/projects/teleframe/.brain/evidence/2026-10-17-research-limits-bans.md`, a REQUIREMENTS INVENTORY. Each requirement: what it is, WHY it exists (the concrete failure it prevents), what correct behaviour is, and a source URL or the capture filename.

End with **"What a package must therefore guarantee to a consuming developer"** — falsifiable promises only.

Include TWO named sections, both required deliverables:
- **"Limits people believe but that are not documented"** — separating real constraints from folklore is worth as much as the true ones.
- Where a number is officially documented, say so and cite it; where it is folklore, LABEL IT FOLKLORE.

RULES:
- Every claim traces to a capture you read or an official URL. Mark anything unsourced as UNSOURCED rather than asserting it.
- Prefer core.telegram.org for guarantees; label community/blog claims as such.
- Do NOT modify any file outside `.firecrawl/` and your one evidence file. Do not commit.

Reply with only: how many captures you read, the number of requirements produced, the single most commonly-missed limit-related behaviour, and the 3 best source URLs.

I'll start by setting the goal, then read the existing captures.

Now reading the core captures.

Key finding: several "already captured" files are actually **404 "Page not found"** captures. Let me read the substantive ones and map the real gap.

The flood and broadcasts pages return **200** — the previous agents' captures were failed scrapes. Filling that named gap.

Firecrawl is returning 404 placeholders for core.telegram.org. Using curl directly since the origin serves 200.

Major finding: `/api/flood`, `/api/broadcasts`, `/api/messages` **no longer exist** on core.telegram.org. Checking the archive for the historical documented numbers.

Found the documented broadcast numbers. Now harvesting the numeric caps and the ban error catalogue.

Found a genuine contradiction between two official pages. Verifying, plus the album cap and enforcement stories.

All captures mined. Writing the deliverable.

**31 captures read** (plus 25 verified dead/empty ones inspected, and 3 targeted gap-fills).

**58 requirements** (R1–R58), 15 folklore items, 34 falsifiable guarantees.

**Most commonly-missed behaviour:** counting message length in **UTF-16 code units, not bytes or code points** — and treating text (1–4096) and caption (0–1024) as *different* limits with different floors. Astral-plane emoji count as 2, so a byte-based validator passes a payload the server rejects, and a validator built from `sendMessage` alone under-validates every caption by 4×.

**3 best sources:**
- https://core.telegram.org/api/errors.json — 780 descriptions, layer 227, per-method mapping; `FLOOD_WAIT_%d` has an **empty** method list, proving no method table exists
- https://core.telegram.org/bots/faq#my-bot-is-hitting-limits-how-do-i-avoid-this — the only officially documented broadcast numbers (1/s, 20/min, ~30/s, paid broadcasts)
- https://core.telegram.org/api/entities#utf-16 — the measurement rule behind #1 above

One thing worth flagging: **`core.telegram.org/api/flood`, `/api/broadcasts` and `/api/messages` no longer exist** — they return HTTP 200 with a "Page not found" body, which is why `core-flood.md`, `L3-flood.md`, `core-rate-messages.md` and `core-sendBroadcast.md` on disk are 1.2 KB of 404 boilerplate. That means there is **no officially documented numeric broadcast limit for MTProto user accounts**, and the deliverable labels every such figure folklore rather than inventing a source. Also found a live contradiction between two official pages on Paid Broadcasts eligibility:10,000 Stars (Bot API) vs 100,000 Stars + 100,000 MAU (Bots FAQ) — R19, do not encode either.
