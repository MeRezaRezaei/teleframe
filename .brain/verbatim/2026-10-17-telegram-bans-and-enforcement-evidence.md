You are gathering EVIDENCE for a requirements inventory about Telegram bans, account restrictions, and Terms-of-Service enforcement risk, for an automated Telegram client library author.

WORKING DIRECTORY: /home/codeh/Documents/projects/teleframe

TOOLING: the `firecrawl` CLI is already authenticated. Use `firecrawl search "<query>" -o .firecrawl/<name>.json --json` then `firecrawl scrape "<url>" -o .firecrawl/<name>.md --only-main-content`. Always QUOTE URLs in shell (they contain ? and &). Wrap commands in `timeout -k 5 200 ...`.

YOUR LANE: **BANS, RESTRICTIONS AND ENFORCEMENT REALITY.**

QUESTIONS TO ANSWER, each with a source URL and a verbatim quote:
1. What is the MTProto mechanism by which an account gets restricted or banned? Find `messages.reportSpam`, `account.reportPeer`, `channels.toggleSignatures`, and any documented "restricted" peer state. Does the API ever *tell* the client it was banned? Look for `auth.restart` / session termination docs and any page on how bans are signalled. Try https://core.telegram.org/api/report and https://core.telegram.org/method/messages.reportSpam and any page containing "account.restrict" / "PeerBanned" / "CHANNELS_TOO_MUCH".
2. What does `messages.getPeerRestrictions` (or similar) return? Find the constructor docs. What bans are Telegram-side only (invisible to the API)?
3. REAL ENFORCEMENT STORIES. Search Telegram forums (forum.telegram.org / t.me), Reddit (r/Telegram, r/TelegramBots), Stack Overflow and library issue trackers for people who were banned, restricted, or "flood-locked" and reported the trigger. Look specifically for: mass messaging to non-contacts, unsolicited DMs, scraping/collecting members, "third-party client" bans, too many failed QR/password logins, session hijack/duplicate-session bans, new-account + bulk action patterns.
4. The specific folklore triggers people cite, and whether each is DOCUMENTED anywhere official. E.g. "sending messages to users who never started the conversation", "new accounts get flood-banned", "Telegram bans if you send 100 messages to strangers", "your session gets kicked if you run two clients at once".
5. Find any OFFICIAL statement about spam / unsolicited messages: https://telegram.org/tos and its spam-report flow, https://telegram.org/faq (why was I banned), and the "Spam" / "Report" abuse reporting docs. Also check https://core.telegram.org/api/spam or similar.
6. Find Telegram's own FAQ statement about what gets accounts banned/deactivated: search `telegram.org/faq` for "banned", "deactivated", "reported".
7. Evidence about what a *third-party client* (MTProto userbot, not Bot API) risks: ToS clauses, the "I am not a spammer" stance, Telethon/Pyrogram docs disclaimers, and any documented enforcement.

OUTPUT: write ONE markdown file at `.brain/evidence/LANE-bans-enforcement.md`. Numbered EVIDENCE ITEMS; each with claim, source URL, verbatim quote (<=40 words), and a LABEL: `[official-docs]`, `[telegram-forum]`, `[reddit]`, `[stackoverflow]`, `[library-issue]`, or `[blog]` — the folklore/official split is a specific deliverable, so the label matters. Mark unsourced claims `UNSOURCED`. Aim for at least 20 items. End with two clearly separated sections: "OFFICIALLY DOCUMENTED TRIGGERS" and "FOLKLORE / UNVERIFIED CLAIMS".

HARD CONSTRAINTS:
- Do NOT modify ANY file except that one output file. No git operations. Nothing outside .firecrawl/ and that one file.
- Do not run composer/phpunit/test suites.
- Never invent a URL or quote. If you cannot source it, write UNSOURCED.
- Reddit/Telegram-forum posts are anecdotal — label them as such and quote them verbatim.

Return (as your final message): the count of evidence items, the split between official vs folklore, the 5 best source URLs, and the single most concrete enforcement trigger you could source.

I'll start by setting up the working directory and running the first searches.

Firecrawl is authenticated. Let me start scraping the official MTProto docs in parallel.

Now let me read those and start searches in parallel.

Now let me scrape the constructor/method pages for restrictions in parallel.

Now let me read the auth + peerSettings results while more scrape.

Search returns nothing. Let me test alternate search paths.

Excellent vein. Let me scrape the highest-value official sources.

Now let me read the key official sources.

The ToS came back in German. Let me get the English version.
