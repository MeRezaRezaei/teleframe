REAL WEB RESEARCH with the Firecrawl CLI on the pain domain **content fidelity, media, and the feature surface that bites**. Professional industry research; produce a requirements inventory a library author can be measured against.

TOOLING — use the `firecrawl` CLI (already authenticated). Save raw captures under `.firecrawl/` with `-o` then read them. `.firecrawl/` is gitignored. Quote URLs in shell. Use `firecrawl search` then `scrape` the best sources; `firecrawl developer` for library-issue evidence. Generous credit budget — spend it on depth.

THE DOMAIN — the parts of "the Telegram side" that a library must handle before a developer can think about their app:
- **Content fidelity**: message entities (bold/italic/code/pre/links/mentions/hashtags), nested entity offsets, UTF-16 vs codepoint offsets (a classic source of silent truncation/corruption), custom emoji, spoilers, blockquotes, and round-tripping formatting losslessly. Quote formatting. Reply and forward metadata. Edited messages and edit-time.
- **Media**: file_id semantics and reuse, the bot-API file_id vs MTProto file reference difference, thumbnails, captions, spoiler flags, album grouping (media group ids), video/audio duration and waveform data, and the fact that a file_id obtained in one context is not valid in another.
- **Structures developers hit hard**: forum supergroup topics (message_thread_id, topic ids, direct_messages_topic_id), general forum vs non-forum, reactions, message reactions and polls, business accounts and business_connection_id, suggested posts, giveaway/paid media, star and fractional currency, and giveaway winners.
- **What simply cannot be done**: what the Bot API cannot reach that MTProto can (history, other users' messages, contacts, exported links), and what neither can do (read messages a bot never received, in private chats not started).
- **Deletion and editability**: delete vs edit windows, what "cannot be edited" means for a consuming app, and how media removal propagates.

DELIVERABLE — Markdown at `.brain/evidence/2026-10-17-research-content-media.md` as a REQUIREMENTS INVENTORY. Each requirement: what it is, WHY it exists (the concrete failure it prevents), what correct behaviour is, and a source URL. End with **"What a package must therefore guarantee to a consuming developer"** — falsifiable promises only.

RULES:
- Real sources with URLs on every non-obvious claim; mark anything you cannot source as UNSOURCED rather than asserting it.
- Prefer primary sources (core.telegram.org Bot API AND MTProto docs, library maintainers' issue trackers). Label blogs as such.
- The **UTF-16 offset** class of bug deserves its own short section if you confirm it — it is the highest-silent-corruption-risk item in this domain.
- Include a short section **"Bot API reaches X that MTProto does not / vice versa"**, because a package claiming to solve the Telegram side of ANY app must state which surface it speaks.
- Do NOT modify any file outside `.firecrawl/` and your one evidence file. Do not commit.

Reply with only: the number of requirements produced, the single highest-risk silent-corruption item you found, and the 3 best source URLs.

I'll start by setting the goal, then run the research.
