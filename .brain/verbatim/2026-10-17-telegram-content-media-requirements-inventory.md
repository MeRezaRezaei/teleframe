WRITE-UP TASK — the research for this domain is ALREADY DONE and captured on disk. A previous agent died before writing the file. Your job is to read the existing captures and produce the deliverable. Do NOT re-scrape what already exists.

ALREADY CAPTURED in `/home/codeh/Documents/projects/teleframe/.firecrawl/` — the most relevant files:
`L3-offsets.md` (the UTF-16 offset item — read this carefully, it is the highest silent-corruption risk in this domain), `bot-features.md`, `bot-features2.md`, `core-files.md`, `core-sendMedia.md`, `core.telegram.org-api-download-files.md.md`, `core.telegram.org-api-file-references.md.md`, `core.telegram.org-bots-api-formatting.md.md`, `core.telegram.org-bots-api-methods-getfile.md.md`, `core.telegram.org-bots-api-methods-sendmediagroup.md.md`, `core.telegram.org-bots-api-types-directmessagestopic.md.md`, `core.telegram.org-bots-api-types-forumtopic.md.md`, `bot-api.md`, `bot-changelog.md`, plus everything else in that 300+ file directory that touches entities, media, files, formatting, topics or reactions.

STEP 1 — read the relevant captures properly, not just the filenames.
STEP 2 — if a specific important gap remains, run `firecrawl search "…" -o .firecrawl/<name>.md` for JUST that. Be surgical; budget goes to write-up quality. `.firecrawl/` is gitignored.

DOMAIN — content fidelity, media and the feature surface that bites:
- Message entities (bold/italic/code/pre/links/mentions/hashtags), nested entity offsets, **UTF-16 vs codepoint offsets**, custom emoji, spoilers, blockquotes, quote formatting, reply/forward metadata, edited messages — and lossless round-tripping.
- Media: file_id semantics and reuse, Bot-API file_id vs MTProto file reference differences, thumbnails, captions, album/media-group ids, duration and waveform, and that a file_id from one context is invalid in another.
- Structures that bite: forum supergroup topics (message_thread_id, direct_messages_topic_id), reactions, polls, business accounts and business_connection_id, suggested posts, paid media, stars/fractional currency.
- What is structurally unreachable: what the Bot API cannot reach that MTProto can, and what NEITHER can do (messages a bot never received, private chats not started).
- Delete/edit windows and how media removal propagates.

DELIVERABLE — `/home/codeh/Documents/projects/teleframe/.brain/evidence/2026-10-17-research-content-media.md`, a REQUIREMENTS INVENTORY. Each requirement: what it is, WHY it exists (the concrete failure it prevents), what correct behaviour is, and a source URL or capture filename.

End with **"What a package must therefore guarantee to a consuming developer"** — falsifiable promises only.

TWO named sections are required deliverables:
- **The UTF-16 offset class of bug gets its own short section** if you confirm it — it silently corrupts or truncates formatting and is the highest-risk item here.
- **"Bot API reaches X that MTProto does not / and vice versa"** — a package claiming to solve the Telegram side of ANY app must state which surface it speaks.

RULES:
- Every claim traces to a capture you read or an official URL. Mark anything unsourced as UNSOURCED rather than asserting it.
- Prefer core.telegram.org (Bot API AND MTProto docs). Label blogs as such.
- Do NOT modify any file outside `.firecrawl/` and your one evidence file. Do not commit.

Reply with only: how many captures you read, the number of requirements produced, the single highest-risk silent-corruption item you found, and the 3 best source URLs.

I'll start by probing the captures directory and reading the highest-priority file.

`L3-offsets.md` is about *pagination* offsets, not UTF-16 — the naming was misleading. The real entity-offset captures are elsewhere. Reading the core set now.

Now the media/file-references captures and the real-world UTF-16 failure evidence.

Strong UTF-16 evidence confirmed. Now the feature-surface captures.

Several captures are 404 stubs. Let me identify the empty ones and read the substantive ones.

`botapi.md` is the complete 762KB Bot API spec — including the `bot_only`/`user_only`/`business_supported` method classification. Extracting the decisive bits.

Two named gaps remain unsourced: the MTProto voice **waveform** field, and the MTProto edit/delete window. One surgical search.

All captures read. Writing the deliverable.

Pre-existing (the `.firecrawl/` ignore rule from the prior agent), not mine. My only writes were `.firecrawl/gap-waveform.md` and the one evidence file. Nothing committed.

**Report:**

- **Captures read:** 47 — 37 read in full, 10 examined section-wise (`botapi.md`, `bot-features.md`, `core-bot-faq.md`, `q-filerefttl.md`, `mtproto-files.md`, reactions, stars, forum, changelog, `core-sendMedia.md`). 1 surgical gap-fill (`gap-waveform.md`). 8 captures were 55-byte 404 stubs and were excluded.
- **Requirements produced:** 52, plus 34 falsifiable guarantees.
- **Highest-risk silent-corruption item:** **UTF-16 entity offsets.** Offsets/lengths are UTF-16 code units, not codepoints — so every emoji before a span shifts it. Corrupts silently in both directions and is already shipped broken in the wild (Telethon #4557: `'slink.com/jZ66hv'` for `'xsslink.com/jZ66hv'`, one entity running past end-of-text). The documented rtrim rule (`length` excludes trailing whitespace, next `offset` includes leading whitespace) is a second, independent silent-corruption vector. Runner-up: 32-bit id truncation, which core.telegram.org itself calls "silent defects".
- **Correction worth flagging:** the brief pointed at `L3-offsets.md` as the UTF-16 item. **It is not** — it's `api/offsets`, i.e. *pagination*. The normative UTF-16 source is `mtproto-entities.md` §"Entity length". That mislabel would have produced an unsourced top finding.

**3 best sources:**
1. https://core.telegram.org/api/entities#entity-length — the normative UTF-16 spec, rtrim rule, nesting legality, diff entities
2. https://core.telegram.org/bots/api#sending-files — `file_id` is per-bot and non-transferable; one file has *many* valid `file_id`s; type is immutable on resend
3. https://core.telegram.org/api/file-references — `file_reference` expiry, `FILE_REFERENCE_%d_EXPIRED` index semantics, the two-table reference DB
