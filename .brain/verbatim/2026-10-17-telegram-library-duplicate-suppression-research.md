You are gathering PRIMARY EVIDENCE for a research report on Telegram update delivery: duplicates, ordering, exactly-once. Your lane is ONE topic only: HOW EACH CLIENT LIBRARY HANDLES DUPLICATE SUPPRESSION, AND WHERE EACH STILL LEAKS.

Working directory: /home/codeh/Documents/projects/teleframe
You have the `firecrawl` CLI authenticated. Use it. Mandatory pattern:
  mkdir -p .firecrawl
  firecrawl search "your query" --json -o .firecrawl/<slug>.json
  firecrawl scrape "<url>" -o .firecrawl/<slug>.md
Read the saved files with your file-reading tools. Quote exact sentences from issue threads and maintainer answers — exact quotes with URLs are the deliverable.

RULES
- ONLY modify files under .firecrawl/. Do not touch anything else. Do not commit anything.
- Real sources only. Every claim carries a URL. If you cannot find evidence for a library, write "UNSOURCED" for that library — do NOT invent behaviour.
- PREFER: library official docs, maintainer design docs, GitHub/GitLab issue threads (especially maintainer replies), and Telegram core docs.
- Distinguish clearly between (a) what a library DOCUMENTES it does about dedup, and (b) what maintainers SAY in issues about leaks/duplicates.
- Label anything that is a blog/medium/dev.to post as a blog.

LIBRARIES TO COVER (one subsection each):
1. telegraf (JS/TS, grammY sibling ecosystem) — does it dedup? search for "telegraf duplicate update", site issues
2. grammY (TS) — its documented dedup/"sequentialized updates"/"retry on 409 conflict"/`sequentialize` plugin, plus any issue about double delivery
3. python-telegram-bot (PTB) — Application.run_polling's dropped_updates / `allowed_updates` handling, `Request` retry/409, any documented dedup, issues about duplicate updates
4. aiogram (Python asyncio) — dispatcher dedup, issues about duplicate messages
5. GramJS (node telegram) — issues about duplicate updates, `sequentialCalls`
6. BONUS: Telethon and/or Pyrogram — how they handle pts/qts gaps and getDifference, and any issue where the SAME update object was delivered twice or a gap silently produced a duplicate.

For each library produce:
- Documented dedup mechanism (quote + URL), or "no documented dedup" + URL searched
- Concrete evidence of the library LEAKING duplicates (issue URL + quoted text) or "no leak found"
- Whether it marks an update processed AFTER successful handling or before (if discoverable)

ALSO: find the single best example of a Telegram client user reporting "the same update is delivered twice" and the maintainer's root-cause explanation. Quote both sides.

DELIVERABLE: write a single Markdown file to .firecrawl/LANE1-library-dedup.md containing your findings in the 6-section format above with URLs and verbatim quotes. Then return the same content (or a condensed but complete version with every URL and quote intact) as your final answer text. Do not skip the URLs in your final answer — I cannot see your files.

I'll start by setting up the working directory and verifying the firecrawl CLI, then run parallel searches across all six libraries.

Authenticated, `.firecrawl/` already gitignored. Now fanning out searches across all six libraries.

Search returned nothing — let me check the CLI's search flags and available options.

There's a `--categories developer` flag that indexes GitHub issues/PRs/docs — exactly what I need. Retrying.

Search may be failing globally. Testing with a trivial query.

CLI search is a no-op. Let me test scrape and the Firecrawl developer index (GitHub issues/PRs/docs) as the search path.

Key finding: `scrape` works (762KB fetched), but `search` returns empty for every query and the developer index returns 401. Let me diagnose and find a GitHub issue-search path.

`scrape` works but `search` is dead and the developer index 401s. Checking alternative search paths — `gh` CLI for issue threads would be the best primary source here.

`gh` is authenticated and GitHub search works — and it immediately surfaced **telegraf#806 "Processing the same update multiple times"**. That's the flagship example. Let me pull it verbatim.

Body captured. The comments jq failed on array shape — fixing and fetching the maintainer replies.

Excellent — a maintainer root-cause explanation with verbatim text. Let me build a reusable dumper and fan out across all libraries.

Good hits forming. `in:title` is over-filtering and the GramJS repo name needs checking. Broader sweep.

Search API hit its 30/min limit, but the **core** API has a 5000/hr budget. Pivoting to listing issues per repo via the core API and filtering locally.
