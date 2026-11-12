TARGETED ROUND-2 RESEARCH. Write ONE file and stop. Keep it tight.

TOOL CONSTRAINT — READ CAREFULLY. On this host:
- `firecrawl scrape "<url>" -o .firecrawl/<name>.md` WORKS. Your only reliable tool.
- `firecrawl search` returns "No results found" (empty JSON). `firecrawl developer` returns 404. BOTH BROKEN. DO NOT WASTE TURNS ON THEM.
You have NO discovery tool — so scrape the EXACT URLs below. If one 404s, note it and move on. This round exists to fill libraries that had ZERO captures in round 1.

THE GAP THIS ROUND FILLS: round 1's framework-comparison table had EMPTY ROWS — by design, not judgement — for MadelineProto, GramJS, mtcute, and only a TOC for Pyrogram. Telethon/aiogram/python-telegram-bot were covered. Those empty rows are exactly the libraries a Telegram power user would reach for, so the comparison is unusable as a "what does the industry do" baseline until they are filled.

SCRAPE THESE EXACT URLs (library documentation homepages — navigate from the captured TOC links inside them):
  https://docs.telethon.dev/en/stable/
  https://docs.pyrogram.org/
  https://docs.madelineproto.xyz/
  https://docs.mtcute.dev/
  https://grammy.dev/
  https://telegraf.js.org/
  https://core.telegram.org/bots/webhooks
ALSO read what already exists (do NOT re-scrape):
  `cd /home/codeh/Documents/projects/teleframe && ls .firecrawl/ | grep -iE "telethon|pyrogram|grammy|aiogram|telethon|telegraf|madeline|mtcute|gramjs"`
Read `.brain/evidence/2026-10-17-research-framework-lessons.md` (86 KB, 17 lessons) FIRST so you EXTEND it rather than duplicate it. It already covers python-telegram-bot, aiogram, Telethon, and elevates telegram-bot-api#126 as the authoritative delivery contract.

ALREADY ESTABLISHED — do not re-derive: Telegram's maintainer `levlam` says Bot API is at-least-once with a fixed `update_id` until confirmed, and that "most developers ignore even update_id". `update_id` is randomised after an idle week. Updates are retained 24h max.

FOR EACH LIBRARY fill the same row set: dedup | ordering | retry/FloodWait | session persistence | error isolation | deploy-safe.
- For each cell: a SOURCE URL, or the literal word UNKNOWN. Never guess, never fill from memory. UNKNOWN is a valid and valuable answer.
- Prioritise the libraries with zero coverage: MadelineProto, mtcute, GramJS, Pyrogram. Fill telegraf/gramY/Telethon only where you can add something new.

DELIVERABLE — `/home/codeh/Documents/projects/teleframe/.brain/evidence/2026-10-17-research-framework-lessons-round2.md`:
1. The filled comparison table with sourced-or-UNKNOWN cells, plus a column showing HOW confident each row is (issue body read / docs page read / TOC only / not found).
2. For each NEW library, the one architectural lesson worth copying, with its URL. What we especially want to know: how does each handle update identity and dedup, and does any of them expose a "am I seeing this twice" primitive an app can rely on?
3. A short section: **"Which of these libraries make dedup the developer's job, and which hide it (and what is lost when they hide it)"** — grammY is known to decline to dedup for you; confirm and find others.
4. Close with what a package should copy, now that the table is complete.

RULES: every cell sourced or UNKNOWN. Mark unsourced claims UNSOURCED rather than asserting. Be honest about what you could not reach — a 404 on a docs homepage is a real finding, report it. Write ONLY your one file; do not touch `.firecrawl/` or other `.brain/evidence/` files; do not commit.

Reply with only: how many libraries now have at least one sourced cell, which were still UNKNOWN after scraping, the single best new lesson, and the 3 best URLs.

I'll start by reading the existing lessons file and checking what's already captured.

I have enough. Writing the deliverable.

One file written (the other two untracked files are pre-existing, not mine). Not committed.

**Libraries with ≥1 sourced cell: 7 of 9.** MadelineProto, mtcute, Pyrogram, telegraf, Telethon, grammY — all newly filled to BODY/SIG confidence. Telegraf and Telethon gained only cells round 1 lacked (telegraf's error isolation read as body text; Telethon's `sequential_updates`).

**Still UNKNOWN after scraping: GramJS (all 6 cells).** `gramjs.dev` does not resolve at DNS; `github.com/gramjs/gramjs` and `github.com/KnorpelSenf/gramjs` both return GitHub 404; `raw.githubusercontent.com` returns a 14-byte stub. Two independent dead ends, nothing filled from memory. Three further honest gaps: Pyrogram error isolation (page captured, body unread), MadelineProto's actual `update-handling` rules (its own anchors point at sections absent from the scrape), mtcute's inbound FloodWait behaviour (zero-hit grep across six pages is absence of evidence, not proof).

**Single best new lesson — mtcute's storage split (`https://mtcute.dev/guide/topics/storage`).** It is the only framework in the nine-row table that separates stores by durability class *as a type boundary*: `IMtStorageProvider` (credential/low-level MTProto), `ITelegramStorageProvider` (cursor + cache), `IStateStorageProvider` (app FSM). Round-1 convention 23 asks for separated stores as a naming convention; mtcute makes a wrong write a compile error you cannot write — application state cannot land in the credential store because the types forbid it. Every competitor ships one `session`-named blob. Runner-up worth naming: Pyrogram's handler `group=` — the only documented, intentional, in-framework mechanism for *deliberately* seeing an update twice.

**Three best URLs:**
1. `https://mtcute.dev/guide/topics/storage` — Driver/Repository split, three named provider interfaces, plus the new fact that a session string used from two IPs *immediately revokes that session*.
2. `https://docs.madelineproto.xyz/docs/EXCEPTIONS.html` — 65+ typed RPC error classes, `PTSException`, `pretty TL trace`, and the library telling you its own human-readable message is untrustworthy (`$e->rpc` is the contract).
3. `https://docs.pyrogram.org/api/client` — the authoritative 22-parameter signature: no dedup parameter, `workers` defaulting to `min(32, cpu+4)`, and `sleep_threshold` silently auto-retrying FloodWait globally at 10s.

Also two corrections round 1 needed: grammY's advanced pages have **no `/guide` prefix** (`/advanced/reliability`), which is why its capture 404'd; and Pyrogram's session/FAQ docs were mis-URLed, not missing.
