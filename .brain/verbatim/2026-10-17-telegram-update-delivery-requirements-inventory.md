REAL WEB RESEARCH with the Firecrawl CLI on the pain domain **update delivery, ordering and exactly-once**. This is professional industry research; produce a requirements inventory a library author can be measured against.

TOOLING — use the `firecrawl` CLI (already authenticated; `firecrawl --status` works). Save raw captures under `.firecrawl/` with `-o`, e.g. `firecrawl search "query" -o .firecrawl/search-x.json --json` then read them. `.firecrawl/` is already gitignored. Quote URLs in shell (quote them so `?` and `&` are safe). Prefer `firecrawl search`, then `scrape` the best sources. You may also use `firecrawl developer` for library-issue evidence. You have a generous credit budget — spend it on depth, not on one query.

THE DOMAIN — everything practitioners get wrong about getting an update to application code exactly once, in order:
- pts / qts / seq / date: what each sequence is, what each guarantees, how gaps are detected and repaired, and what "in order" can even mean across chats and across dates.
- Telegram retransmits, gap recovery, and the notorious "update arrives twice" / "update never arrives" reports. Webhook vs long polling delivery guarantees; webhook retry behaviour, `allowed_updates`, secret tokens, and what a proxy/CDN does to a POST.
- Duplicate suppression in real clients: how telegraf / grammY / python-telegram-bot / aiogram / GramJS and the MTProto libraries handle dedup, and where each of them still leaks.
- At-least-once vs exactly-once: why exactly-once is usually unachievable end-to-end, and what the accepted pattern is instead (idempotent handlers + dedup keys + marking AFTER success). Find real write-ups arguing both sides.
- Ordering guarantees inside one chat vs across chats; whether Telegram guarantees anything at all.
- Flood-wait / 429 interaction with gaps and resumption.

DELIVERABLE — a Markdown file at `.brain/evidence/2026-10-17-research-delivery.md`, structured as a REQUIREMENTS INVENTORY, not an essay. Each requirement: what it is, WHY it exists (cite the concrete failure it prevents), what a correct implementation must do, and a source URL. Then a short section **"What a package must therefore guarantee to a consuming developer"** — the explicit list of promises, each one falsifiable.

RULES:
- Real sources only. Every non-obvious claim carries a URL. If you cannot source something, mark it UNSOURCED rather than asserting it.
- Prefer primary sources: Telegram's own docs (core.telegram.org), library maintainers' issue trackers and design docs, and well-argued engineering write-ups. Blogs are acceptable but label them as such.
- Distinguish what Telegram's docs GUARANTEE from what is merely observed practice. That distinction is the most valuable thing you can bring back.
- Do NOT modify any file outside `.firecrawl/` and your one evidence file. Do not commit.

Reply with only: the number of requirements produced, the single most important guarantee a consuming developer needs that is usually missed, and the 3 best source URLs.

I'll start by verifying the tooling, then fan out across the domain.

Tooling confirmed. Dispatching 4 parallel evidence lanes while I handle the Telegram primary docs myself.

4 lanes running. Now the primary Telegram docs — my own lane.
