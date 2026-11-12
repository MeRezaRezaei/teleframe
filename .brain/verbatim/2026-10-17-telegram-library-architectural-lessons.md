REAL WEB RESEARCH with the Firecrawl CLI on the pain domain **what mature Telegram libraries got wrong, and their architectural lessons**. This is the "learn from battle scars" lane and is the most directly comparable to a package that claims to solve the Telegram side for any app.

TOOLING — use the `firecrawl` CLI (already authenticated). Save raw captures under `.firecrawl/` with `-o` then read them. `.firecrawl/` is gitignored. Quote URLs in shell. Use `firecrawl search` then `scrape` the best sources, and **`firecrawl developer`** heavily for library issue/PR evidence (it indexes READMEs, issues, merged PRs and docs). Generous credit budget — spend it on depth.

SUBJECTS — study how these actually solved or failed at it, and extract the *architecture* not the API:
- Bot API frameworks: python-telegram-bot, aiogram, telegraf (Node), grammY, and their handling of: update ordering, dedup, retries/FloodWait, session persistence, error isolation so one bad handler does not kill the bot, and extensibility.
- MTProto clients: GramJS / Telethon / Pyrogram / MadelineProto / mtcute — and the hard-won lessons on sessions, auth keys, DC migration, and update dispatch.
- Production frameworks built ON Telegram (chat-ops, support bots, alerting over Telegram, AI bots reading chats) and the pains they hit that the underlying libraries did not solve for them.
- Long-running / serverless deployment: how a bot survives restart, redeploy and scale-to-zero, and how webhook endpoints get verified/validated by Telegram.
- Testing a Telegram app: how people test without a real account, and what that hides.

DELIVERABLE — Markdown at `.brain/evidence/2026-10-17-research-framework-lessons.md`. Structure it as **ARCHITECTURAL LESSONS**, each with: the lesson, the concrete evidence (issue/PR/URL), and the design implication for a package that wants the developer to write ONLY their app logic. Include a comparison table across the libraries (dedup? ordering? retry? session? error isolation? deploy-safe?) with sources.

Then a final section **"Conventions a package should copy so developers do not reinvent them"** — the concrete patterns worth adopting, named.

RULES:
- Real sources with URLs on every claim; use `firecrawl developer` to cite actual issues and merged PRs where possible, not blog summaries of them. Mark anything unsourced as UNSOURCED.
- Be honest about what you could NOT verify. If a library's behaviour is undocumented, say so.
- Do NOT modify any file outside `.firecrawl/` and your one evidence file. Do not commit.

Reply with only: the number of architectural lessons produced, the single most important convention to copy, and the 3 best source URLs.

I'll start by setting the goal, then run the research.
