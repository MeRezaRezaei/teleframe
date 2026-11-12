WRITE-UP TASK — the research for this domain is ALREADY DONE and captured on disk. A previous agent died before writing the file. Read the existing captures and produce the deliverable. Do NOT re-scrape what already exists.

ALREADY CAPTURED in `/home/codeh/Documents/projects/teleframe/.firecrawl/` — the framework evidence is REAL GitHub issue/PR captures:
`github.com-aiogram-aiogram-issues-413.md`, `github.com-python-telegram-bot-python-telegram-bot-issues-{1732,400,4319,5341}.md`, `github.com-LonamiWebs-Telethon-issues-{4557,4625}.md`, `gh-telethon-utf16.json`, `iss-aiogram.txt`, `iss-grammy.txt`, plus everything else in that 300+ file directory matching telegraf / grammy / telethon / pyrogram / madeline / mt-cute / aiogram / python-telegram-bot / gramjs.
Run `ls -la .firecrawl/` for the full list and pick out all library-issue and README captures.

STEP 1 — read the relevant captures properly, not just filenames. STEP 2 — only if a specific gap remains (e.g. one more library's dedup story), run `firecrawl developer` or `firecrawl search` for JUST that. Be surgical; budget goes to write-up quality. `.firecrawl/` is gitignored.

DOMAIN — what mature Telegram libraries got wrong, and the ARCHITECTURAL lessons. Extract the architecture, not the API surface:
- Bot API frameworks (python-telegram-bot, aiogram, telegraf, grammY): update ordering, dedup, retries/FloodWait, session persistence, ERROR ISOLATION (one bad handler must not kill the bot), extensibility.
- MTProto clients (Telethon, Pyrogram, MadelineProto, GramJS, mtcute): sessions, auth keys, DC migration, update dispatch.
- Production systems built ON Telegram (support bots, alerting, AI bots reading chats) and the pains they hit that the libraries did not solve.
- Deployment: surviving restart, redeploy and scale-to-zero; how Telegram validates a webhook endpoint.
- Testing without a real account — and what that hides.

DELIVERABLE — `/home/codeh/Documents/projects/teleframe/.brain/evidence/2026-10-17-research-framework-lessons.md`, structured as ARCHITECTURAL LESSONS. Each: the lesson, the concrete evidence (issue/PR/URL), and the design implication for a package whose whole promise is that the developer writes ONLY their app logic.

Include a COMPARISON TABLE across the libraries — columns: dedup, ordering, retry/FloodWait, session persistence, error isolation, deploy-safe — each cell sourced or marked UNKNOWN.

End with **"Conventions a package should copy so developers do not reinvent them"** — the concrete named patterns worth adopting.

RULES:
- Every claim traces to a capture you read or a URL. Use the real issue/PR captures as primary evidence rather than blog summaries of them. Mark anything unsourced as UNSOURCED.
- Be honest about what you could NOT verify; if a library's behaviour is undocumented, say so rather than guessing.
- Do NOT modify any file outside `.firecrawl/` and your one evidence file. Do not commit.

Reply with only: how many captures you read, the number of architectural lessons produced, the single most important convention to copy, and the 3 best source URLs.

I'll start by surveying the captures directory.

Done. Only the one evidence file was created; nothing committed, nothing else touched.

**Captures read:** 40 (7 full GitHub issue pages, 5 issue-title indices, 4 framework source captures, Telegram protocol/API surfaces, 3 grammY doc pages scraped surgically to fill the one gap — grammY had zero primary captures; 8 further captures were confirmed 404s and treated as absent).

**Architectural lessons produced:** 14 (L1–L14), plus a 10-row comparison table and 26 named conventions.

**Single most important convention to copy:** *the update cursor is durable state that commits in the same transaction as the handler's effect — never process memory, and never a high-water mark.* Telegram's `update_id` doc says the next id "will be chosen randomly instead of sequentially" after a week of idleness, so `update_id <= last_id` silently drops every update after an idle week; and because `getUpdates` confirms an update *the moment the next call carries a higher offset*, any cursor held in RAM dies with the process on redeploy. grammY's own docs state the consequence bluntly: under full concurrency "neither at least once nor at most once processing can be guaranteed."

**3 best sources:**
1. https://grammy.dev/advanced/reliability — the only framework-authored statement that webhooks are at-least-once, that dedup is the user's job, and that concurrent polling trades loss for duplicates.
2. https://core.telegram.org/api/updates — the MTProto cursor state machine (`local_pts + pts_count === / > / < pts`, per-box sequences, `intermediate_state`, the 0.5s gap debounce, the 100000/5000000 message-box walls).
3. https://core.telegram.org/api/datacenter#parallel-sessions — `tmp_sessions` and `AUTH_KEY_DUPLICATED`: one credential is one main session, so MTProto scales by adding accounts, never by adding processes per account.

Two caveats worth your attention: MadelineProto, GramJS and mtcute have **zero** captures on disk (all three repo lookups 404'd), so their rows are empty rather than guessed; and Telethon — the reference implementation for several lessons — was **archived read-only on 2026-02-21**.
