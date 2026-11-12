REAL WEB RESEARCH with the Firecrawl CLI on the pain domain **rate limits, quotas, FloodWait and ban risk**. Professional industry research; produce a requirements inventory a library author can be measured against.

TOOLING — use the `firecrawl` CLI (already authenticated). Save raw captures under `.firecrawl/` with `-o` then read them. `.firecrawl/` is gitignored. Quote URLs in shell. Use `firecrawl search` then `scrape` the best sources; `firecrawl developer` for library-issue evidence. Generous credit budget — spend it on depth.

THE DOMAIN — the ways an automated Telegram client gets throttled, killed, or banned:
- FloodWait / flood control: what triggers it, the 429 + `retry after` contract, and why naive retries make it worse.
- Broadcast/notification limits: the broadcast restriction, group send rate caps, and per-chat vs per-account limits. What the actual documented numbers are and where they are documented.
- Message-length, entity and formatting limits: the hard caps (message length, caption length, media fields), and what a library must do rather than letting the user hit them.
- File upload limits, premium vs non-premium (the raised limits), and how to detect and react.
- Account bans, restrictions and the ToS risk of automation; what specifically triggers them (mass messaging, unsolicited DMs, scraping, third-party clients). Find real enforcement stories and the rules people cite.
- Per-chat and per-method limits on the Bot API vs MTProto, and how they differ.
- What "backoff" should actually do: exponential with jitter, respect Retry-After, per-chat vs global budgets, and how to avoid a thundering herd.
- Bulk operations and getting yourself rate-limited globally by one bad loop.

DELIVERABLE — Markdown at `.brain/evidence/2026-10-17-research-limits-bans.md` as a REQUIREMENTS INVENTORY. Each requirement: what it is, WHY it exists (the concrete failure it prevents), what correct behaviour is, and a source URL. End with **"What a package must therefore guarantee to a consuming developer"** — falsifiable promises only. Where a number is officially documented, say so and cite it; where it is folklore, label it folklore.

RULES:
- Real sources with URLs on every non-obvious claim; mark anything you cannot source as UNSOURCED rather than asserting it.
- Prefer primary sources (core.telegram.org, official Bot API docs, library maintainer issue trackers). Label blogs and forum folklore as such — the folklore/official split is a specific deliverable here.
- Include a short section **"Limits people believe but that are not documented"** — separating real constraints from myths is worth as much as the true ones.
- Do NOT modify any file outside `.firecrawl/` and your one evidence file. Do not commit.

Reply with only: the number of requirements produced, the single most commonly-missed limit-related behaviour, and the 3 best source URLs.

I'll start by loading the firecrawl skill and checking the environment.

Primary sources landing well. Now fanning out subagent lanes for depth while I continue on primary docs.
