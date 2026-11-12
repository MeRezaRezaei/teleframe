WRITE-UP TASK — the research for this domain is ALREADY DONE and captured on disk. A previous agent died before writing the file. Read the existing captures and produce the deliverable. Do NOT re-scrape what already exists.

ALREADY CAPTURED in `/home/codeh/Documents/projects/teleframe/.firecrawl/` — most relevant:
Exactly-once theory: `_kleppmann-index.md`, `b-kleppmann.md`, `b-idempotent-consumer.md`, `a-kafka-docs.md`, `a-kreps-confluent.md`, `a-naef.md`, `a-narkhede.md`, `_msio-index.md`, `aio-1.md` … `aio-5.md`.
Telegram-side: `L3-updates.md`, `L3-tdlib-update.md`, `api-updates.md`, `api-updates2.md` (in `.firecrawl/authsess/`), `api-webhooks.md`, `L3-mtproto-spec.md`, `core-*.md`, `bot-api.md`.
Run `ls -la .firecrawl/` and `.firecrawl/authsess/` for the full 300+ list and pick out everything about delivery, ordering, gaps and duplicates.

STEP 1 — read the relevant captures properly. STEP 2 — only if a specific gap remains, run `firecrawl search "…" -o .firecrawl/<name>.md`. Be surgical; budget goes to write-up quality. `.firecrawl/` is gitignored.

DOMAIN — update delivery, ordering and exactly-once:
- pts / qts / seq / date: what each sequence is, what each actually GUARANTEES, how gaps are detected and repaired, and whether "in order" means anything across chats or across dates.
- Telegram retransmits, gap recovery, the "arrived twice" / "never arrived" reports. Webhook vs long-polling delivery guarantees; webhook retry behaviour, `allowed_updates`, secret tokens, and what a proxy/CDN does to a POST.
- How mature clients dedup (telegraf / grammY / python-telegram-bot / aiogram / GramJS / Telethon / Pyrogram) and where each still leaks duplicates.
- At-least-once vs exactly-once: why exactly-once end-to-end is usually unachievable, the real arguments on both sides, and the ACCEPTED pattern instead — idempotent handler + dedup key + marking AFTER success. Use the Kafka/Kleppmann/idempotent-producer captures for the rigorous framing.
- Ordering inside one chat vs across chats, and whether Telegram guarantees any ordering at all.
- FloodWait/429 interaction with gap detection and resumption.

DELIVERABLE — `/home/codeh/Documents/projects/teleframe/.brain/evidence/2026-10-17-research-delivery.md`, a REQUIREMENTS INVENTORY. Each requirement: what it is, WHY it exists (the concrete failure it prevents), what correct behaviour must be, and a source URL or capture filename.

End with **"What a package must therefore guarantee to a consuming developer"** — falsifiable promises only.

The single most valuable thing you can bring back: a clear, sourced distinction between what Telegram's documentation GUARANTEES and what is merely observed practice. Keep those in separate columns/sections throughout.

RULES:
- Every claim traces to a capture you read or a URL. Mark anything unsourced as UNSOURCED rather than asserting it.
- Prefer core.telegram.org for guarantees; label blogs/folklore as such.
- Do NOT modify any file outside `.firecrawl/` and your one evidence file. Do not commit.

Reply with only: how many captures you read, the number of requirements produced, the single most important guarantee a consuming developer needs that is usually missed, and the 3 best source URLs.

I'll start by orienting: setting the goal, then reading the existing captures.

Many small files are failed captures. Let me read the substantive ones.

Enough research. Writing the deliverable.

**46 captures read for substance** (of ~300 on disk; 25 more checked and found to be 404 bodies, `NoSuchKey` errors, or site chrome — tabulated in §0.2). **4 gap-fills run, 2 succeeded** — the rest failed and are recorded as failures.

**48 requirements produced** at `/home/codeh/Documents/projects/teleframe/.brain/evidence/2026-10-17-research-delivery.md`, each with what it is / why it exists / correct behaviour / source, tagged `[G]` documented guarantee, `[P]` observed practice, `[U]` unsourced.

**The most important guarantee usually missed:** after **a week with no updates**, Telegram states "identifier of the next update will be chosen **randomly** instead of sequentially." `update_id` is therefore *not* monotonic over a bot's lifetime. Any package that dedups or watermarks on `update_id > last_seen` silently discards a whole new range of updates after one idle week — and every mature client ships that shape (grammY literally tells you to dedup on `update_id`, without this caveat).

**3 best sources:**
- `https://github.com/tdlib/telegram-bot-api/issues/126` — `levlam`, a Contributor on the official Bot API repo: *"Bot API guarantees that an update about the same event will be received with a fixed `update_id` until its delivery isn't confirmed… most developers ignore even `update_id`, which allows to deduplicate updates"* and *"these calls can consist from a lot of other calls… any of which may fail."* The single most authoritative statement in the domain.
- `https://core.telegram.org/api/updates` — the whole `pts`/`qts`/`seq` contract, including the explicit duplicate case (*"it was resent twice due to network issues"*), the 0.5 s reorder tolerance, the 15-minute silence trigger, and the `random_id` server-side dedup that never expires.
- `https://grammy.dev/advanced/reliability` — the only framework that documents both failure directions honestly: *"bots cannot guarantee an exactly once execution of your middleware"*, and under concurrency *"neither at least once nor at most once processing can be guaranteed."*

One thing worth flagging for your planning: `core.telegram.org/api/flood` **does not exist** — there is no official FloodWait semantics page. Rate limiting is documented only in fragments (the RPC error database, the Bot API FAQ), which is why Telegram has to *instruct* "do not depend on hardcoded limit values" instead of publishing a table.
