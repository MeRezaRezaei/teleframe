WRITE-UP TASK. Your job is ONLY to write one file. Do not re-scrape; the evidence is already captured on disk. Read the captures, write the deliverable, stop. Keep it focused so you finish.

CAPTURES available in `/home/codeh/Documents/projects/teleframe/.firecrawl/`. The framework evidence is REAL GitHub issue/PR captures — read these first:
`github.com-aiogram-aiogram-issues-413.md`, `github.com-python-telegram-bot-python-telegram-bot-issues-1732.md`, `-400.md`, `-4319.md`, `-5341.md`, `github.com-LonamiWebs-Telethon-issues-4557.md`, `-4625.md`, `gh-telethon-utf16.json`, `iss-aiogram.txt`, `iss-grammy.txt`.
Also grep the directory for anything matching: telegraf, grammy, telethon, pyrogram, madeline, mt-cute, aiogram, python-telegram-bot, gramjs.
Run `ls -la .firecrawl/` for the full 300+ list.

ALREADY-WRITTEN SIBLING EVIDENCE — read these, do NOT duplicate their content, cite them where relevant:
`/home/codeh/Documents/projects/teleframe/.brain/evidence/2026-10-17-research-content-media.md` (52 requirements; already covers UTF-16 offsets, file_id semantics, topics, reactions)
`/home/codeh/Documents/projects/teleframe/.brain/evidence/2026-10-17-research-limits-bans.md` (58 requirements; already covers FloodWait, broadcast limits, backoff, ban risk)
Facts already established — do not re-derive: entity offsets are UTF-16 code units not codepoints; text is 1–4096 and caption 0–1024 as different limits; broadcast ~30/s free and 1000/s via allow_paid_broadcast at 0.1 Stars, with TWO official pages CONTRADICTING each other on the Stars threshold (10,000 vs 100,000 + 100,000 MAU) — do not encode either; there is NO officially documented MTProto user-account broadcast limit, so treat those numbers as folklore.

YOUR DOMAIN — what mature Telegram libraries got wrong, and the ARCHITECTURAL lessons. Extract architecture, not API surface:
- Bot API frameworks (python-telegram-bot, aiogram, telegraf, grammY): update ordering, dedup, retries/FloodWait, session persistence, ERROR ISOLATION (one bad handler must not kill the bot), extensibility.
- MTProto clients (Telethon, Pyrogram, MadelineProto, GramJS, mtcute): sessions, auth keys, DC migration, update dispatch.
- Production systems built ON Telegram (support bots, alerting, AI bots reading chats) and the pains they hit that libraries did not solve.
- Deployment: surviving restart, redeploy, scale-to-zero; how Telegram validates a webhook endpoint.
- Testing without a real account — and what that hides.

DELIVERABLE — `/home/codeh/Documents/projects/teleframe/.brain/evidence/2026-10-17-research-framework-lessons.md`, structured as ARCHITECTURAL LESSONS. Each lesson: the lesson, the concrete evidence (issue/PR/URL), and the design implication for a package whose whole promise is that the developer writes ONLY their app logic.

Include a COMPARISON TABLE across the libraries. Columns: dedup, ordering, retry/FloodWait, session persistence, error isolation, deploy-safe. Every cell sourced or marked UNKNOWN — never guess.

End with **"Conventions a package should copy so developers do not reinvent them"** — the concrete named patterns worth adopting.

RULES: every claim traces to a capture you read or a URL; use the real issue/PR captures as primary evidence rather than blog summaries of them; mark anything unsourced as UNSOURCED. Be honest about what you could NOT verify — if a library's behaviour is undocumented, say so rather than guessing. Write ONLY your one evidence file; do not touch `.firecrawl/` or the sibling evidence files; do not commit.

Reply with only: how many captures you read, the number of architectural lessons, the single most important convention to copy, and the 3 best source URLs.

I'll start by reading the captures directory and the sibling evidence files.

Now let me read the primary framework issue captures.

The captures have ~200 lines of GitHub chrome. Let me extract the substantive content.

Critical finding: Telethon was archived Feb 21, 2026. Let me read the larger Telethon capture.

Note: `gh-telethon-utf16.json` is a **failed** capture (422, wrong repo slug). Continuing with grammY's architecture docs.

The grammY reliability page cites `tdlib/telegram-bot-api#126` — and we have that capture. Reading it.

Now let me read the sibling evidence files (to cite, not duplicate) and the Telethon session/auth docs.

`research-framework-lessons.md` already exists (67KB). Let me check what's there.

The existing file lacks `tdlib/telegram-bot-api#126` — the most authoritative source in the domain. Let me read the existing file fully so I build on it.

The existing file is solid but lacks the most authoritative source. Let me verify quotes for my additions.

All quotes verified. Writing the upgraded deliverable with the primary `telegram-bot-api#126` evidence added.

All checks pass: 17 lessons, 34 numbered conventions, uniform 7-column table, and only my one file changed (`git status` shows the other entries as pre-existing).

Done.

**Captures read:** 45 (8 full primary GitHub issue bodies — `tgbotapi-126`, `aiogram-413`, `ptb-400/-1732/-4319/-5341`, `Telethon-4557/-4625`; 5 issue-title indices; 5 grammY design-doc pages; 4 framework source captures; the Telegram protocol surface).

**Architectural lessons:** 17 (L1–L17) — 3 of them new versus what was already on disk: L15 (a parser that trusts an invariant degrades silently — `start > stop` slices return empty rather than raising), L16 (a timeout is not a failure; the send result is genuinely ambiguous), L17 (polling and webhook are different transports — "works on polling" ≠ "works on webhook"). I also promoted L1's evidence from "grammY says so" to `tdlib/telegram-bot-api#126`, where Telegram's own Bot API maintainer `levlam` states the guarantee, names `update_id` as the dedup key, and says *"most developers ignore even `update_id`"*.

**Single most important convention to copy:** a durable seen-set on `update_id`, written **in the same transaction as the handler's effect** — never a high-water mark, never optional (Telegram resets `update_id` to a random value after an idle week, so a high-water mark silently drops updates).

**3 best sources:**
1. `https://github.com/tdlib/telegram-bot-api/issues/126` — the authoritative delivery contract, from Telegram's own maintainer.
2. `https://grammy.dev/advanced/reliability` — the only framework that documents the loss/duplicate trade-off precisely, and openly declines to dedup for you.
3. `https://github.com/python-telegram-bot/python-telegram-bot/issues/5341` — the `start > stop` slice collapse plus the maintainer verdict on synthetic test cases.

One caveat worth flagging: the pre-existing file's "What I could not verify" section was accurate, and I preserved its honesty — MadelineProto, GramJS and mtcute have **zero** captures on disk (their table rows are empty by design, not by judgement), Pyrogram has only a FAQ index, and `gh-telethon-utf16.json` is a failed `422` capture, not a result.
