You are gathering EVIDENCE for a requirements inventory about Telegram rate limits, FloodWait, quotas and ban risk, for an automated Telegram client library author.

WORKING DIRECTORY: /home/codeh/Documents/projects/teleframe

TOOLING: the `firecrawl` CLI is already authenticated. Use it. Prefer `firecrawl developer "<query>"` (searches an index of GitHub issues, merged PRs, READMEs and library docs) and `firecrawl scrape "<url>" -o .firecrawl/<name>.md --only-main-content`. Always QUOTE URLs in shell. Always wrap commands in `timeout -k 5 200 ...`.

YOUR LANE: **LIBRARY MAINTAINER EVIDENCE.** How real, maintained Telegram client libraries actually implement flood/rate-limit handling. Target: Telethon, Pyrogram, python-telegram-bot, grammY (JS), MadelineProto, and any other MTProto/Bot API client library with real issue history.

QUESTIONS TO ANSWER WITH CITED EVIDENCE (issue/discussion URL + short quote for each):
1. How does Telethon implement FloodWait handling? What is the exact API (`flood_sleep_threshold`, `FloodWaitError`, `wait_time`, the retry decorator)? Find the source or docs URL and an issue/discussion that shows it.
2. Does Pyrogram have flood handling? (`Client` retries / `FloodWait` / `Connection`?) Find docs or issue URLs.
3. python-telegram-bot: does it retry on 429 automatically? What does the docs say about RetryAfter / rate limits? Any issue where users got banned or hit limits?
4. grammY: `autoRetry` plugin / Bottleneck rate limiter — what does it do, what are its documented knobs (`maxRetry`, `rateLimit`, `jitter`)? Source URL.
5. Any library that documents a *send-rate limiter* with jitter/buckets (e.g. Bottleneck, grammY's, Telethon's). Quote the actual parameters.
6. Find REAL issues/discussions where users report: "my account got banned/flood-locked after I added X", "FloodWait 86400", "too many requests retry after N", "the retry loop made it worse", "global flood across all chats". Quote the user-visible symptom + URL.
7. Any evidence about idempotency/random_id: MTProto `messages.sendMessage` requires a unique `random_id`; find the official wording AND any library issue about duplicate random_id causing MESSAGE_ID_INVALID or duplicate messages.
8. Any evidence that retrying a request that already succeeded (because the response was lost) causes duplicate messages — a case where naive retry is actively harmful.

OUTPUT: write ONE markdown file at `.brain/evidence/LANE-library-libraries.md` (create dirs if needed). Structure it as a list of numbered EVIDENCE ITEMS. Each item: the claim, the exact source URL, and a verbatim quote (<=40 words) from that source. Mark clearly anything you could NOT source as `UNSOURCED`. Label GitHub issues/PRs as `[library-maintainer-evidence]` and docs as `[library-docs]`. Aim for at least 20 evidence items. Include a final section "Sources not found" listing what you searched for and failed to source.

HARD CONSTRAINTS:
- Do NOT modify ANY file except that one output file. Do NOT touch src/, do NOT run git commit, do NOT touch anything outside .firecrawl/ and .brain/evidence/LANE-library-libraries.md.
- Do not run composer, phpunit, or the full test suite.
- If `firecrawl search` returns nothing, try different query phrasings; if `firecrawl developer` returns nothing, try shorter keyword queries like "FloodWaitError telethon".
- Be rigorous: never invent an issue URL or a quote. If unsure, say UNSOURCED.

Return (as your final message): the number of evidence items, the 5 most useful source URLs, and anything you found that CONTRADICTS official Telegram documentation.

I'll start by setting up the output directory and checking the firecrawl CLI status.

Goal set. Now let me start the evidence gathering with parallel searches.

Scrape works but CLI search/developer return nothing. Let me try the dedicated developer-index tool.

Self-hosted Firecrawl only supports scrape. Let me check for `gh` as a discovery path.

`gh` is authenticated — that's a real index with real URLs. Let me fan out.

`gh search issues` works — real index, real URLs. Fanning out across all libraries in parallel.

Code search API is empty; fetching source files directly instead.
