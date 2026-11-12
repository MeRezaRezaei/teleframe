You are gathering PRIMARY EVIDENCE for a research report on Telegram update delivery. Your lane is ONE topic: REAL FIELD REPORTS OF TELEGRAM DELIVERY ANOMALIES — "update arrives twice", "update never arrives", gaps, flood-wait 429 interaction, and resumption.

Working directory: /home/codeh/Documents/projects/teleframe
You have the `firecrawl` CLI authenticated:
  mkdir -p .firecrawl
  firecrawl search "your query" --json -o .firecrawl/<slug>.json
  firecrawl scrape "<url>" -o .firecrawl/<slug>.md
Read the files. Exact quotes + URLs are the deliverable.

RULES
- ONLY modify files under .firecrawl/. Do not commit.
- Real sources only. Every claim carries a URL. Mark UNSOURCED rather than asserting.
- PREFER: GitHub issues (telethon, pyrogram, gramjs, grammY, aiogram, telegraf, tdlib, telegram-bot-api), TDLib/Telegram docs, Telegram forum posts with maintainer replies.
- Label blogs as blogs.
- Distinguish ANECDOTE from DOCUMENTED BEHAVIOUR.

FIND, at minimum:
1. "update never arrives" / silent gaps. Best evidence of a real loss-of-update bug or of the pts/seq gap mechanism firing. Any Telegram maintainer or library maintainer explanation.
2. "update arrives twice" / duplicate delivery — the most concrete, well-explained GitHub issue you can find, with maintainer root cause.
3. The `FLOOD_WAIT` / 429 interaction: what happens to resumption/gap-recovery if the resync call itself is rate-limited. Find real write-ups of this. Telegram's own docs on FLOOD_WAIT.
4. `updates.differenceTooLong` / `differenceEmpty` — what they mean, what a client must do, and real reports of clients mishandling it.
5. Telegram's own statements about retransmission / retries on MTProto for MTProto clients (the `msg_id`-based deduplication and retransmission in core.telegram.org/mtproto). Scrape core.telegram.org/mtproto and core.telegram.org/api/offsets and look specifically at: msg_id replay protection, retransmission of unacknowledged requests, and whether Telegram documents any ordering or exactly-once guarantee for updates.
6. Any evidence about the MAX update gap retention (how long updates stay in Telegram's queue before they are lost / "too old" / PERSISTENT_TIMESTAMP_EMPTY) and what a client loses permanently.

DELIVERABLE: write .firecrawl/LANE3-field-anomalies.md, one subsection per numbered item above, each with verbatim quote + URL + a label of ANECDOTE or DOCUMENTED. Then return that same content as your final answer with every URL and quote intact. I cannot see your files.

I'll start by probing the environment and setting up, then fan out across the six evidence targets.

Prior lanes already scraped several core.telegram.org pages. Let me check which are real and which are error stubs.

`mtproto-index.md` is actually the API index, and the FLOOD/media scrapes are 404 stubs. I'll scrape the real protocol pages myself and fan out the GitHub-issue hunt in parallel.

Both real. Now let me read them and use the GitHub-issue index tool in parallel.

`/api/offsets` is **pagination**, not update offsets — the brief's pointer is wrong. The retransmission text also isn't on the `/mtproto` index page. Let me get the real sub-pages and start the GitHub-issue index in parallel.

Developer-search token is dead; falling back to firecrawl CLI. Let me verify the good pages and check for `gh`.

`gh` is authenticated — that gives me real issue text with exact quotes. And **L3-transports.md:132 is the key documented retransmission quote.** Let me harvest GitHub issues directly.

`gh search` ANDs terms too strictly. Let me use the API directly with single-phrase queries and dump full bodies.

Strong leads already. Let me delegate the forum/blog sweep while I keep mining GitHub directly.

Rate-limited. Let me mine what I have, then resume with throttling.

Now let me pull the **full threads with maintainer comments** for the best candidates.

Telethon#808 is a goldmine. Let me read the rest.

Telethon#4235 has a decisive maintainer statement. Let me pull the referenced closing comment and remaining threads.

Found the retention quote: **"if messages stay in the queue for over 10 minutes, the server forgets them."** Now the FLOOD_WAIT lane and the pts/seq mechanism.

The `/api/updates` page is the richest documented source. Let me read its gap-recovery sections in full.

Now the FLOOD_WAIT/resumption lane plus the unfillable-gap logic.
