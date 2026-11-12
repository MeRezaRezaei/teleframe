You are gathering EVIDENCE for a requirements inventory about Telegram rate limits, FloodWait, quotas and ban risk, for an automated Telegram client library author.

WORKING DIRECTORY: /home/codeh/Documents/projects/teleframe

TOOLING: the `firecrawl` CLI is already authenticated. Use `firecrawl scrape "<url>" -o .firecrawl/<name>.md --only-main-content` and `firecrawl search "<query>" -o .firecrawl/<name>.json --json`. Also useful: `firecrawl developer "<query>"` for library-source evidence. Always QUOTE URLs. Wrap commands in `timeout -k 5 200 ...`.

YOUR LANE: **FILE UPLOAD LIMITS, PREMIUM, FILE REFERENCES, AND THE 429 / RETRY-AFTER WIRE CONTRACT.**

PRIMARY SOURCES to scrape (all exist on core.telegram.org — verify each and note if 404):
- https://core.telegram.org/api/files  (already partially known: FLOOD_PREMIUM_WAIT_X on upload/download speed; the general flood-handling guidance)
- https://core.telegram.org/api/files#general-considerations
- https://core.telegram.org/api/files#uploading-files
- https://core.telegram.org/method/messages.sendMedia
- https://core.telegram.org/type/InputMediaUploadedDocument and other InputMedia constructors
- https://core.telegram.org/api/premium  (Premium limits — what Premium actually raises: upload size, speed, FLOOD_PREMIUM_WAIT)
- https://core.telegram.org/bots/api  (Bot API sendDocument/sendPhoto/sendVideo limits; getFile 20MB; send limits) — NOTE it is a huge page, save it and grep it rather than reading all of it
- https://core.telegram.org/bots/features (file handling / how to send files)
- https://core.telegram.org/bots/payments-premium if it exists

QUESTIONS, each with URL + verbatim quote:
1. The EXACT documented file size caps: Bot API upload cap, Bot API download cap (getFile), MTProto userbot upload cap, and how Premium changes them. Give the numbers and cite exactly where each is written. Distinguish "official documented" from "inferred".
2. `FLOOD_PREMIUM_WAIT_X` — what exactly triggers it, what is written about it, and what a client is supposed to do.
3. The official guidance on handling FLOOD_WAIT: what does core.telegram.org actually tell you to do? (Find the "See here »" target linked from https://core.telegram.org/api/errors#420-flood and quote the flood-handling instructions.) Does the doc recommend honouring the exact number, and does it say anything about not retrying early?
4. The HTTP 429 + `retry_after` contract on the Bot API: find the exact error format (`{"ok":false,"error_code":429,"parameters":{"retry_after":N}}`) in https://core.telegram.org/bots/api#making-requests and the response_parameters type docs. Quote it.
5. Does the Bot API ever return `migrate_to_chat_id` / `retry_after` for anything else? What other machine-readable fields exist on errors?
6. `FILE_REFERENCE_EXPIRED` / expired file references — what is the documented rule, how long do refs live, and what must a client do? Also `FILE_PART_TOO_BIG`, `IMAGE_PROCESS_FAILED`, `MEDIA_EMPTY`, `WEBPAGE_CURL_FAILED`.
7. DC migration errors (FILE_MIGRATE_X, PHONE_MIGRATE_X, NETWORK_MIGRATE_X, USER_MIGRATE_X) — what must a client do, and how does that interact with retry logic?
8. Evidence about bulk/thundering-herd failure: any source describing what happens when many clients retry the same second. Look for exponential backoff + jitter write-ups applied to Telegram specifically (blogs are fine, LABEL them blogs), and any Telegram-specific statement about bursts ("We may allow short bursts").
9. Slowmode: SLOWMODE_WAIT_X — what is it, when does it fire, and how does a library surface it differently from FLOOD_WAIT?
10. Anything documented about `messages.sendBroadcast` (the MTProto broadcast method for non-bot accounts) — find the real URL (it may be https://core.telegram.org/method/messages.sendBroadcast or https://core.telegram.org/api/messages.sendBroadcast) and what it says about limits.

OUTPUT: write ONE markdown file at `.brain/evidence/LANE-files-limits-premium.md`. Numbered EVIDENCE ITEMS; each with claim, source URL, verbatim quote (<=40 words), and a LABEL `[official-docs]` / `[library-docs]` / `[blog]` / `[forum]`. Mark unsourced `UNSOURCED`. Aim for at least 20 items. Include a table at the end: "Documented numeric limits" with columns Limit | Value | Surface (Bot API / MTProto) | Official? | URL.

HARD CONSTRAINTS:
- Do NOT modify ANY file except that one output file. No git operations. Nothing outside .firecrawl/ and that one file.
- Do not run composer/phpunit/test suites.
- Never invent a URL or a quote. 404s are findings — record them as "page does not exist, X is the closest real page".

Return (as your final message): the count of evidence items, the list of officially documented numeric limits you confirmed, and the 5 best source URLs.

I'll start by setting the goal, then fan out the scraping work.

Now fanning out the primary-source scrapes in parallel.

Key 404s recorded. Now grepping the big sources.

Found the FLOOD_PREMIUM_WAIT_X sections. Extracting exact text.

Found the flood guidance. Reading the full FAQ section.
