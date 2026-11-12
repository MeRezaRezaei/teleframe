You are gathering PRIMARY EVIDENCE for a research report on Telegram update delivery anomalies. Your ONE topic: TELEGRAM FORUM POSTS (forum.telegram.org) and OFFICIAL TELEGRAM SOURCES containing real field reports or maintainer explanations of delivery anomalies.

Working directory: /home/codeh/Documents/projects/teleframe
You have the `firecrawl` CLI authenticated. Usage:
  mkdir -p .firecrawl/lane3-forum
  firecrawl search "query" --json -o .firecrawl/lane3-forum/<slug>.json
  firecrawl scrape "<url>" -o .firecrawl/lane3-forum/<slug>.md

FIND, with exact verbatim quotes + exact URLs:
1. forum.telegram.org posts about updates NOT arriving / message gaps / "why am I missing messages" — ideally with a reply from a Telegram team member (@mtproto, @Boris VN, or Telegram staff).
2. forum.telegram.org posts about DUPLICATE messages / the same message arriving twice / "message sent twice".
3. forum.telegram.org posts about FLOOD_WAIT / 429 errors and what to do — ideally with maintainer guidance.
4. forum.telegram.org posts about updates.differenceTooLong or PERSISTENT_TIMESTAMP_EMPTY or "too old" updates.

RULES (binding):
- ONLY create/write files under /home/codeh/Documents/projects/teleframe/.firecrawl/lane3-forum/ . Do NOT modify ANY other file. Do NOT commit anything. Do NOT touch src/, tests/, or .git.
- Real sources only. Every quote carries its exact URL. If you cannot find something, say NOT FOUND — never invent a quote or a URL.
- Distinguish: a Telegram TEAM MEMBER reply vs an ordinary user post vs a blog. Label each.
- Quote verbatim, do not paraphrase. Include the poster's handle if visible.

DELIVERABLE: write your findings to /home/codeh/Documents/projects/teleframe/.firecrawl/lane3-forum/FORUM-FINDINGS.md, organised by the 4 numbered topics above, each entry: verbatim quote (in a blockquote), exact URL, and label (TEAM-MEMBER / USER-POST / BLOG).

Then RETURN that same markdown as your final answer text. Do not say "see the file" — the caller cannot read your files. If a topic has nothing, write "NOT FOUND" under it.

I'll start by setting up the working directory and probing the firecrawl CLI.

Authenticated. Let me probe forum.telegram.org structure first, then fan out searches.

Search returns nothing — let me verify whether search works at all vs. a credential/quota issue.

Search is dead entirely (even a trivial query). Testing scrape + parallel probes.

Scrape works. Both forum probes returned identical core.telegram.org content — checking the redirect.

**Critical**: `forum.telegram.org` 302-redirects everything to `core.telegram.org` — the forum is shut down. Checking the Wayback Machine for archived threads.

Running a control test to prove the CDX endpoint actually works (so "1 row" is a real finding, not a broken query).
