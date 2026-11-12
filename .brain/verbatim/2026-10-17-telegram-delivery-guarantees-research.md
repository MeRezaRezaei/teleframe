WRITE-UP TASK. Your job is ONLY to write one file. Do not re-scrape; the research is already captured on disk. Read the captures, write the deliverable, stop. Keep it focused so you finish.

TWO FILES TO READ (already written by sibling agents, use them as your starting material):
`/home/codeh/Documents/projects/teleframe/.brain/evidence/2026-10-17-research-content-media.md`
`/home/codeh/Documents/projects/teleframe/.brain/evidence/2026-10-17-research-limits-bans.md`
Read both. They are high quality and already carry the content/media and limits requirements.

CAPTURES available in `/home/codeh/Documents/projects/teleframe/.firecrawl/` — most relevant:
Exactly-once theory: `_kleppmann-index.md`, `b-kleppmann.md`, `b-idempotent-consumer.md`, `a-kafka-docs.md`, `a-kreps-confluent.md`, `a-naef.md`, `a-narkhede.md`, `_msio-index.md`, `aio-1.md` … `aio-5.md`.
Telegram: `x-scrape-test.md` (fresh 762 KB official Bot API scrape — grep it, it has the real method contracts), `api-updates.md` + `api-updates2.md` (in `.firecrawl/authsess/`), `api-webhooks.md`, `core-errors.md`, `L3-tdlib-update.md`, `L3-mtproto-spec.md`.
NOTE: `L3-offsets.md` is PAGINATION, not UTF-16 — ignore it for entities.

IMPORTANT DOMAIN CONTEXT from the sibling lanes that you must NOT contradict:
- `FLOOD_WAIT_%d` is documented in the errors.json database; it exists as an error string but there is NO per-method table for it.
- There is NO officially documented numeric broadcast limit for MTProto user accounts — treat such numbers as folklore.
- Entity offsets/lengths are UTF-16 code units, not codepoints — already covered by the content lane, do not duplicate it.
- text is 1–4096 and caption is 0–1024 as DIFFERENT limits — already covered by the limits lane.

YOUR DOMAIN — update delivery, ordering and exactly-once. Cover ONLY these, do not re-cover the above:
- pts / qts / seq / date: what each sequence is and what it actually guarantees; gap detection and repair; whether "in order" means anything across chats or across dates.
- Retransmits, gap recovery, the "arrived twice" / "never arrived" reports.
- Webhook vs long-polling delivery guarantees; webhook retry behaviour, `allowed_updates`, secret token validation; what a proxy/CDN does to a POST.
- How mature clients dedup and where each still leaks duplicates.
- At-least-once vs exactly-once: why exactly-once end-to-end is usually unachievable, the real arguments both sides, and the ACCEPTED pattern instead — idempotent handler + dedup key + mark AFTER success. Use the Kafka/Kleppmann/idempotent-producer captures for rigorous framing.
- Ordering inside one chat vs across chats; whether Telegram guarantees ordering at all.
- FloodWait/429 interaction with gap detection and resumption.

DELIVERABLE — `/home/codeh/Documents/projects/teleframe/.brain/evidence/2026-10-17-research-delivery.md`. A REQUIREMENTS INVENTORY: each requirement = what it is, WHY it exists (the concrete failure it prevents), what correct behaviour must be, and a source URL or capture filename.

Then TWO closing sections:
- **"GUARANTEED BY TELEGRAM vs OBSERVED PRACTICE"** — keep these strictly separated. This is the highest-value part of your deliverable; a two-column table is ideal.
- **"What a package must therefore guarantee to a consuming developer"** — falsifiable promises only.

RULES: every claim traces to a capture you read or a URL; mark anything unsourced as UNSOURCED rather than asserting it. Prefer core.telegram.org. Label folklore as folklore. Write ONLY your one evidence file — do not touch `.firecrawl/`, do not modify the two sibling evidence files, do not commit.

Reply with only: how many captures you read, the number of requirements, the single most important guarantee usually missed, and the 3 best source URLs.

I'll start by reading the two sibling evidence files, then the relevant captures.

Now let me read the core captures for my domain.
