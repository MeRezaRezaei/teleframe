# Requirements Inventory — Content Fidelity, Media, and the Feature Surface That Bites

**Date:** 2026-10-17
**Domain:** Telegram content fidelity (entities/offsets), media (file identity & lifecycle), and the structural feature surface (topics, reactions, polls, business, paid/stars).
**Method:** Read-only synthesis of 47 existing captures in `.firecrawl/`. **No page was re-scraped except one surgical gap-fill** (`gap-waveform.md`). Every requirement below traces to a capture I read or to an official `core.telegram.org` URL. Unsourced items are marked **UNSOURCED** rather than asserted.

---

## 0. Provenance note — and a correction to the task brief

The brief flagged `L3-offsets.md` as "the UTF-16 offset item — read this carefully". **It is not.** `L3-offsets.md` is a capture of `core.telegram.org/api/offsets`, which is *pagination* (`limit`, `offset`, `offset_id`, `add_offset`, and the ETag-style `hash` generation algorithm). It contains **nothing** about UTF-16, code units, or message entities. Anyone who trusted that filename would have read the wrong document and concluded the UTF-16 class of bug was unsourced.

The authoritative captures for the offset class are three files the brief did not name:

| Real source | Capture |
| --- | --- |
| `mtproto-entities.md` — §"Entity length" is the normative UTF-16 spec | present, complete |
| `core.telegram.org-bots-api-types-messageentity.md.md` — Bot API `offset`/`length` field docs | present, complete |
| `github.com-LonamiWebs-Telethon-issues-4557.md` — a shipped library getting this wrong in the wild | present, complete |

Also noted: 8 captures in the directory are 55-byte 404 stubs (`core.telegram.org-api-message-entities.md.md`, `-download-files`, `-spoilers`, `-polls`, `-messages`, and the `core.telegram.org-bots-methods-*` set). The content they were meant to hold is present elsewhere (`mtproto-entities.md`, `q-filerefttl.md`, `botapi.md`), so no claim rests on a stub.

---

## 1. The UTF-16 offset class of bug — CONFIRMED, and it is the highest-risk item in this domain

**Confirmed.** This is the one item here that corrupts data **silently**: no exception, no RPC error, no log line. The server sends correct data; the consumer mis-slices; the text renders wrong.

### R1 — Entity `offset` and `length` are counted in **UTF-16 code units**, not code points and not UTF-8 bytes

- **What it is.** Every `MessageEntity` carries `offset` and `length`. The unit is the UTF-16 code unit. Message *text* is transported as UTF-8; entity offsets are **not** in UTF-8 bytes and **not** in Unicode code points.
- **Why it exists (the concrete failure).** The two encodings diverge the moment a non-BMP character appears — any emoji, most CJK extension characters, many musical/astrological/mathematical symbols. On such a message every entity after the first emoji is displaced. The rule, verbatim from `mtproto-entities.md`: code points in the BMP count as 1; code points in all other planes count as **2**, because they encode into surrogate pairs. Note that "UTF-16 is used when computing the length and offsets of entities in the MTProto **and bot** APIs, by counting the number of UTF-16 code units (**not** code points)."
- **Correct behaviour.** Compute UTF-16 length by counting leading bytes of a UTF-8 buffer: a byte marking the start of a 4-byte sequence (`>= 0xf0`) adds **2**; any other non-continuation byte adds **1**. Offsets must be accumulated with that same rule, per entity, not applied to the whole string once.
- **Source.** `mtproto-entities.md` (https://core.telegram.org/api/entities#entity-length); `core.telegram.org-bots-api-types-messageentity.md.md` — "Offset in **UTF-16 code units** to the start of the entity".

### R2 — Substring extraction must slice in UTF-16 space, not in the host language's native string indexing

- **What it is.** Reading `text[offset : offset+length]` is only correct if the host string is a sequence of UTF-16 code units.
- **Why it exists (the concrete failure).** This is not theoretical — it shipped and is documented. Telethon issue #4557: a user printed `test_msg.text[test_ent.offset : test_ent.offset+test_ent.length]` on a message shared from the Xiaohongshu app and got `'slink.com/jZ66hv…'` instead of `'xsslink.com/jZ66hv…'`, `'hevoice #'` instead of `'#thevoice'`, `'oteno'` instead of `'#voteno'`. Every offset was two characters late; the reporter also observed one entity **exceeding the length of the text string** — i.e. silent truncation. The maintainer's reply is the load-bearing evidence: *"Telethon does not modify the incoming message entities in any way. Telegram entity offsets don't work on UTF-8, but on UTF-16, which `Message.get_entities_text` handles."* The wire data was **correct**; only the consumer was wrong.
- **Correct behaviour.** Encode the text to UTF-16 and slice the resulting code-unit array, or use a UTF-16-aware slicing helper. A library must expose entity→text extraction as a first-class operation rather than handing callers raw offsets against a native string.
- **Source.** `github.com-LonamiWebs-Telethon-issues-4557.md` (https://github.com/LonamiWebs/Telethon/issues/4557) — *GitHub issue, not core.telegram.org; used as evidence of real-world occurrence, the normative rule itself is core.telegram.org.*

### R3 — `length` excludes trailing whitespace; `offset` includes leading whitespace. These are different rules.

- **What it is.** The spec, verbatim: *"the **length** of an entity **must not** include the length of trailing newlines or whitespaces, `rtrim` entities before computing their length: however, the next **offset** **must** include the length of newlines or whitespaces that precede it."*
- **Why it exists (the concrete failure).** A naive "count the tag's UTF-16 length" parser that keeps the trailing `\n` inside a `pre` block emits a `length` one unit too long. Telegram then renders the newline as bold/code, or drops the last character of the next entity's visible span. Because the offsets remain self-consistent, the message still sends — so this corrupts quietly.
- **Correct behaviour.** `rtrim` the entity's text before computing `length`; do not `ltrim` or adjust before computing the next `offset`.
- **Source.** `mtproto-entities.md` (https://core.telegram.org/api/entities#entity-length).

### R4 — `quote_position` is also in UTF-16 code units, and the quote entity set is a strict subset

- **What it is.** `ReplyParameters.quote_position` = "Position of the quote in the original message **in UTF-16 code units**". `TextQuote.position` is the same, and is explicitly "**Approximate**". On read-back only seven entity types survive into a quote: `bold`, `italic`, `underline`, `strikethrough`, `spoiler`, `custom_emoji`, `date_time`.
- **Why it exists (the concrete failure).** Computing a quote position in code points shifts the quote start by one per emoji in the preceding text — the quote lands mid-word, and `quote` is validated as *"an exact substring of the message to be replied to… The message will fail to send if the quote isn't found."* That is a **visible** failure at send time, which is better than the entity case, but only if the position is computed in the right unit. Separately, a round-trip that expects `code`, `pre`, `text_link`, `url`, or `mention` to survive quoting will silently lose them.
- **Correct behaviour.** Treat quote position as UTF-16, and treat the surviving-entity list as lossy on purpose — do not attempt to restore the full entity set.
- **Source.** `core.telegram.org-bots-api-types-replyparameters.md.md` (https://core.telegram.org/bots/api#replyparameters); `core.telegram.org-bots-api-types-textquote.md.md` (https://core.telegram.org/bots/api#textquote).

> **This is the highest-risk item in the inventory.** R1–R3 are silent, bidirectional (corrupt on read, corrupt on write), and triggered by ordinary emoji. Everything else in this document fails loudly — with an RPC error, a 400, or a 48-hour-window refusal.

---

## 2. Entity surface and lossless round-tripping

### R5 — Nesting legality is a *containment* rule plus a *type-pair* rule, and both must be enforced before send

- **What it is.** Bot API: *"If two entities have common characters, then one of them is fully contained inside another."* Then: `bold`/`italic`/`underline`/`strikethrough`/`spoiler` may contain and be contained by anything **except** `pre` and `code`; `blockquote` and `expandable_blockquote` **cannot be nested at all**; *"All other entities can't contain each other."* MTProto agrees on `pre`: "Cannot be nested inside other entities," and adds that `messageEntityFormattedDate` also cannot be nested.
- **Why it exists (the concrete failure).** Partially-overlapping entities (two entities sharing characters but neither containing the other) are rejected by the server, so a naive Markdown-to-entity converter that emits adjacent ranges for `<b>a</b><i>b</i>` mis-handled as one range renders as a single garbled entity or fails the send. `blockquote` nesting is a whole class of converter bugs, because blockquotes are naturally recursive.
- **Correct behaviour.** Emit a properly *laminated* entity list — sort by offset, and split any partial overlap into disjoint nested spans before sending.
- **Source.** `core.telegram.org-bots-api-formatting.md.md` (https://core.telegram.org/bots/api#formatting-options); `mtproto-entities.md` (https://core.telegram.org/api/entities).

### R6 — Autogenerated entities are produced **server-side**; a bot must not fabricate them

- **What it is.** `mention`, `hashtag`, `cashtag`, `bot_command`, `url`, `email`, `bank_card` are generated by Telegram from the plain text. MTProto: the server generates them so clients need not autolink.
- **Why it exists (the concrete failure).** A bot that pre-computes `url`/`hashtag` entities itself and *also* lets the server autolink can emit duplicate or overlapping entities for the same span, violating R5's containment rule and failing the send. Worse, the bot's offset calculation may disagree with the server's by an emoji, producing a doubled span.
- **Correct behaviour.** On send, supply only manual entities and let the server autolink. On receive, treat autogenerated entities as read-only facts about the text.
- **Source.** `mtproto-entities.md` (https://core.telegram.org/api/entities#autogenerated-entities).

### R7 — E2E secret chats require the client to add autogenerated entities manually (server cannot)

- **What it is.** *"clients still have to manually add the entities specified above to messages when sending messages to E2E secret chats, since the server cannot inspect and modify messages sent to E2E-encrypted secret chats."*
- **Why it exists (the concrete failure).** A single code path that relies on server autolinking produces, in a secret chat, a message with plain text where every URL and `@mention` is dead — no error, no exception, the message just doesn't link.
- **Correct behaviour.** Any "format and send" helper needs a documented dual path: server-autolink for normal chats, client-generated entities for secret chats.
- **Source.** `mtproto-entities.md` (https://core.telegram.org/api/entities#autogenerated-entities).

### R8 — `custom_emoji` entities must wrap **exactly one** regular emoji, or the server ignores them

- **What it is.** *"the `messageEntityCustomEmoji` entity must wrap exactly one regular emoji (the one contained in `documentAttributeCustomEmoji.alt`) in the related text, **otherwise the server will ignore it**."* A valid emoji must also be supplied as the fallback value (MarkdownV2 `![👍](tg://emoji?id=…)`, HTML `<tg-emoji emoji-id="…">👍</tg-emoji>`).
- **Why it exists (the concrete failure).** An entity with the wrong length — including an off-by-one caused by the UTF-16 class of bug — is **silently dropped**. No error. The user sees a plain emoji with no custom sticker. The failure is invisible to both sender and receiver.
- **Correct behaviour.** Compute the entity length as the UTF-16 length of exactly one emoji character and assert it before sending. Cap at `message_animated_emoji_max` from appConfig.
- **Source.** `core.telegram.org-api-custom-emoji.md.md` (https://core.telegram.org/api/custom-emoji).

### R9 — Custom emoji are a **privilege-gated** feature, not just a schema feature

- **What it is.** Bot API, stated twice: *"Custom emoji entities can only be used by bots that purchased additional usernames on Fragment **or** in the messages directly sent by the bot to private, group and supergroup chats **if the owner of the bot has a Telegram Premium subscription**."*
- **Why it exists (the concrete failure).** The bot sends valid markup, the entity is accepted into the request, and the custom emoji renders as a plain system emoji for everyone. Given R8's "the server will ignore it", the two rules compound into a feature that fails quietly for a large class of bots.
- **Correct behaviour.** Treat custom emoji as best-effort; never assume round-trip fidelity of the rendered form.
- **Source.** `core.telegram.org-bots-api-formatting.md.md` (https://core.telegram.org/bots/api#formatting-options).

### R10 — `date_time` entities carry a hard UTF-16 span limit: **31** with a format flag, **127** without

- **What it is.** A renderable date entity may cover at most 31 UTF-16 code units if any formatting flag is set, else 127. The `date` value must lie in `[0, time()+1098*86400]`. Format flags are mutually exclusive in groups: `relative` combines with nothing; `short_time`/`long_time` cannot combine; `short_date`/`long_date` cannot combine. Render order is `day_of_week` → time → date.
- **Why it exists (the concrete failure).** A client that renders a longer localized date string than the span allows will overflow the entity, and the rendered replacement text is client- and locale-dependent. A locale with a long date format (e.g. a non-Gregorian calendar) silently breaks the invariant.
- **Correct behaviour.** Validate the flag combination and the span before rendering; treat the span as a hard cap, not a hint.
- **Source.** `mtproto-entities.md` (https://core.telegram.org/api/entities#date-entities); format-string grammar `r|w?[dD]?[tT]?` from `core.telegram.org-bots-api-formatting.md.md`.

### R11 — MarkdownV2 `__` is greedily left-to-right, producing `italic underline` ambiguity

- **What it is.** *"In case of ambiguity between `italic` and `underline` entities `__` is always greedily treated from left to right as beginning or end of an `underline` entity, so instead of `___italic underline___` use `___italic underline_\*\*__`, adding an empty bold entity as a separator."*
- **Why it exists (the concrete failure).** A user writing three underscores gets underline where they wanted italic+underline — a silent semantic inversion, not an error. The documented workaround (an empty bold entity as separator) is the canonical lossless fix.
- **Correct behaviour.** Ship the empty-bold separator escape, and never hand-roll a MarkdownV2 parser that treats `_` and `__` symmetrically.
- **Source.** `core.telegram.org-bots-api-formatting.md.md` (https://core.telegram.org/bots/api#formatting-options).

### R12 — `parse_mode` and `entities` are alternative inputs; the legacy `Markdown` mode cannot express half the surface

- **What it is.** `entities` "can be specified **instead of** `parse_mode`". Legacy `Markdown` mode: *"Entities must not be nested"*, and *"There is no way to specify `underline`, `strikethrough`, `spoiler`, `blockquote`, `expandable_blockquote`, `custom_emoji`, and `date_time` entities"*.
- **Why it exists (the concrete failure).** A consumer that silently falls back to `Markdown` for "maximum compatibility" loses nesting and six entity types, with no error and no downgrade signal.
- **Correct behaviour.** Default to `MarkdownV2` or `HTML`; treat `Markdown` as a lossy legacy path and say so.
- **Source.** `core.telegram.org-bots-api-formatting.md.md`; `core.telegram.org-bots-api-methods-sendmessage.md.md`.

### R13 — Character limits are counted **after entity parsing**, not on the raw markup

- **What it is.** Text: *"1-4096 characters after entities parsing"*. Captions, quotes: *"0-1024 characters after entities parsing"*. Poll question: 1-300.
- **Why it exists (the concrete failure).** A consumer that validates the raw string length rejects valid messages (markup overhead counted) and, worse, a consumer that counts **UTF-16 units is required**, but one that counts UTF-8 bytes accepts messages that then fail server-side. Validation must match the server's unit exactly.
- **Source.** `core.telegram.org-bots-api-methods-sendmessage.md.md`; `botapi.md` (captions at lines 4752/4771/4788/4813/4840/4886/4905); `core.telegram.org-bots-api-types-poll.md.md`.

### R14 — Round-tripping is lossy by design, and the package must say where

- **What it is.** Text arrives with entities the sender never supplied (autogenerated, R6). Quotes drop to 7 entity types (R4). Poll `question_entities` accepts **only custom emoji**. `textWithEntities` and the `messageEntityDiff*` family are currently returned only by the AI composer and cannot be used in normal messages.
- **Why it exists (the concrete failure).** "Parse to HTML, re-serialize, send back" pipelines are not identity functions. A package that advertises lossless round-tripping is making a promise the protocol does not support, and the first user who quotes a `text_link` and loses it is the proof.
- **Correct behaviour.** Document the lossy edges explicitly as part of the public API, and provide a distinct operation ("reformat for display") separate from one that claims fidelity.
- **Source.** `mtproto-entities.md` (§Diff entities); `core.telegram.org-bots-api-types-textquote.md.md`; `core.telegram.org-bots-api-types-poll.md.md`.

---

## 3. Media — file identity, reuse, and the two incompatible reference systems

### R15 — A Bot API `file_id` is **per-bot and non-transferable**

- **What it is.** *"**`file_id` is unique for each individual bot and **can't** be transferred from one bot to another."*
- **Why it exists (the concrete failure).** Multi-bot architectures that persist one bot's `file_id` and reuse it under a second bot's token get a hard failure at send time. Any package that stores `file_id` in a shared table without scoping it by bot identity will break the moment a second bot is onboarded.
- **Correct behaviour.** Key every stored `file_id` by (bot identity, file_id). Never treat it as a global identifier.
- **Source.** `botapi.md` §Sending files (https://core.telegram.org/bots/api#sending-files).

### R16 — One file can have **many valid `file_id`s even for the same bot** — so `file_id` is not a dedupe key

- **What it is.** *"`file_id` uniquely identifies a file, but a file can have **different valid `file_id`s** even for the same bot."*
- **Why it exists (the concrete failure).** The obvious dedupe strategy — "same file, same `file_id`, skip the upload" — silently fails to dedupe, because the same bytes arriving via two different paths can carry two different ids. A cache built on `file_id` grows without bound and re-uploads duplicates.
- **Correct behaviour.** Dedupe on **`file_unique_id`**, which is documented as *"supposed to be the same over time and for different bots"* — the only field with that guarantee.
- **Source.** `botapi.md` §Sending files; `core.telegram.org-bots-api-types-photosize.md.md`.

### R17 — `file_unique_id` explicitly **cannot** be used to download or reuse

- **What it is.** *"Unique identifier for this file, which is supposed to be the same over time and for different bots. **Can't be used to download or reuse the file.**"* Repeated identically on `PhotoSize`, `Video`, `Audio`, `Voice`, `Document`, `Sticker`, `Animation`.
- **Why it exists (the concrete failure).** The intuitive — and wrong — move is to normalize on `file_unique_id` everywhere, then try to send or fetch with it. That fails, and the failure looks like a Telegram bug because the field is called "unique id".
- **Correct behaviour.** Enforce the split in the type surface: `file_unique_id` for identity/dedupe, `file_id` for I/O. A type that allows passing `file_unique_id` where `file_id` is required is a bug.
- **Source.** `core.telegram.org-bots-api-types-photosize.md.md` and every media type capture.

### R18 — Media **type** is immutable on resend; thumbnails cannot be resent; photo resend sends *all* sizes

- **What it is.** Three constraints from the same section: *"It is not possible to change the file type when resending by `file_id`. I.e. a video can't be sent as a photo, a photo can't be sent as a document"*; *"It is not possible to resend thumbnails"*; *"Resending a photo by `file_id` will send **all** of its sizes."* And: sending by `file_id` has **no size limits**, unlike URL (5 MB photo / 20 MB other) and upload (10 MB photo / 50 MB other).
- **Why it exists (the concrete failure).** A generic "forward this attachment" helper that picks the outbound method from a file's MIME type will try to convert a video to a photo and fail. Separately, a consumer that expects to forward only the sender's chosen thumbnail will get the full size set or no thumbnail at all.
- **Correct behaviour.** Preserve the original media type on resend; treat `thumbnail` as a display artifact, not a transferable asset.
- **Source.** `botapi.md` §Sending files.

### R19 — `getFile` hands back a **path**, not bytes, and the path expires in ≥1 hour

- **What it is.** *"The file can then be downloaded via the link `https://api.telegram.org/file/bot<token>/<file_path>`… It is guaranteed that the link will be valid for **at least 1 hour**. When the link expires, a new one can be requested by calling `getFile` again."* And critically: *"This function **may not preserve the original file name and MIME type**. You should save the file's MIME type and name (if available) when the File object is received."* Official-server download cap: **20 MB**.
- **Why it exists (the concrete failure).** Persisting `file_path` and fetching it later yields a 404 after an hour. And because `getFile` does not preserve filename/MIME, a consumer that discovers the name only at download time permanently loses it — the download then lands as an extensionless blob. This is a **data-loss** failure disguised as a convenience API.
- **Correct behaviour.** Capture `file_name`/`mime_type` from the media object *at receipt time* and persist them alongside the `file_id`. Treat `file_path` as ephemeral; regenerate per download.
- **Source.** `core.telegram.org-bots-api-methods-getfile.md.md` (https://core.telegram.org/bots/api#getfile); `botapi.md` (File object, line 3299); `bot-features.md` (20 MB official cap, line 1364).

### R20 — Bot API `file_id` and MTProto `id + access_hash + file_reference` are **different systems**; neither is derivable from the other

- **What it is.** Bot API media identity is one opaque string plus `getFile`. MTProto media identity is a structured `InputFileLocation`: `inputDocumentFileLocation{id, access_hash, file_reference, thumb_size}`, `inputPhotoFileLocation{id, access_hash, file_reference, thumb_size}`, `inputFileLocation{volume_id, local_id, secret, file_reference}` — and download is chunked by `upload.getFile{location, offset, limit}`.
- **Why it exists (the concrete failure).** A package that stores "the file reference" in one column and tries to serve both surfaces from it will silently fail on one of them. Converting Bot API ⇄ MTProto media identity is not a documented operation and **UNSOURCED** as to whether any third-party mapping is stable.
- **Correct behaviour.** Keep the two reference systems in separate, explicitly-typed storage. Do not present a single unified "file handle" that only works on one transport.
- **Source.** `q-filerefttl.md` §Downloading files (https://core.telegram.org/api/files); `mtproto-files.md`; `core.telegram.org-bots-api-methods-getfile.md.md`.

### R21 — MTProto `file_reference` **expires**, and multi-media sends signal *which* item expired by index

- **What it is.** *"A file reference **may expire**, in which case it cannot be used in outgoing constructors."* Methods may return `FILE_REFERENCE_EXPIRED` or `FILE_REFERENCE_INVALID` ("which should be treated in the same way"). Critically: *"Methods dealing with multiple media files at the same time like `messages.sendMultiMedia` may also return file reference errors in a slightly different form, as `FILE_REFERENCE_%d_EXPIRED` errors… in this case, the media with the file reference to refresh will be located at index `%d`."* The same indexed form comes from `messages.sendMedia` with `inputMediaPaidMedia` + `extended_media`.
- **Why it exists (the concrete failure).** An album resend that treats `FILE_REFERENCE_EXPIRED` as a generic "retry the whole call" will fail repeatedly, because only one item in the vector is stale. Correct recovery requires **looking up the failing index**, refreshing that one reference, and replaying the call. The documented algorithm requires a file-reference DB (FileId → file_reference, FileId → FileSource) plus `traverseSwapLocation` to find the constructor to rewrite.
- **Correct behaviour.** Parse the `%d` out of the error name and act on that index only. Ship a reference cache or the resend will break in production on any long-lived media.
- **Source.** `core.telegram.org-api-file-references.md.md` (https://core.telegram.org/api/file-references); `mtproto-files.md` (lines 191-197); `q-filerefttl.md`.

### R22 — File references expire, so **preemptive** swapping exists alongside error-driven swapping

- **What it is.** *"It's also possible to preemptively replace the file reference of media method calls by running the following simplified flow for all method calls, without waiting for an RPC error (this can be useful in cases where an expired file reference may be cached in some other database or provided externally, such as via an old `draftMessage` returned by the API)."*
- **Why it exists (the concrete failure).** A cached or user-supplied stale reference fails the send for a reason the caller cannot diagnose from their own state. The escape hatch exists precisely because stale references leak in from outside.
- **Correct behaviour.** Refresh from the local reference table before every outgoing media call, not only on error.
- **Source.** `core.telegram.org-api-file-references.md.md`.

### R23 — Albums: 2–10 items, and documents/audios may only group with their own type

- **What it is.** `sendMediaGroup` media must be *"2-10 items"*, from `InputMediaAudio`, `InputMediaDocument`, `InputMediaLivePhoto`, `InputMediaPhoto`, `InputMediaVideo`. *"Documents and audio files can be only grouped in an album with messages of the **same type**."* On read, `Message.media_group_id` is "The unique identifier inside this chat of a media message group this message belongs to."
- **Why it exists (the concrete failure).** A mixed photo+document album is rejected. And a consumer that trusts send order to reconstruct album membership fails, because membership is keyed by `media_group_id`, not position.
- **Correct behaviour.** Group on `media_group_id` when reading; validate the same-type constraint and the 2–10 bound before sending.
- **Source.** `core.telegram.org-bots-api-methods-sendmediagroup.md.md` (https://core.telegram.org/bots/api#sendmediagroup); `core.telegram.org-bots-api-types-message.md.md`; `core.telegram.org-bots-api-types-inputmedia.md.md`.

### R24 — Captions are a **separate entity surface** with their own limit and their own placement

- **What it is.** Captions apply to animation, audio, document, paid media, photo, video, voice. Each has `caption` (0-1024 after entity parsing), `parse_mode`, `caption_entities`, and `show_caption_above_media`. Caption entities are carried on `Message.caption_entities`, distinct from `Message.entities`.
- **Why it exists (the concrete failure).** A consumer that reads `message.entities` for an image message finds nothing — the entities are on `caption_entities`. Any formatter that emits text entities at `entities` for a photo gets them dropped. Both are UTF-16 (R1), so the offset bug applies twice.
- **Correct behaviour.** Route caption entities through the same UTF-16-correct path as text entities, and expose them as a distinct accessor.
- **Source.** `core.telegram.org-bots-api-types-message.md.md`; `core.telegram.org-bots-api-methods-sendphoto.md.md`.

### R25 — `duration` is **sender-asserted**, and its field name varies by media type

- **What it is.** Across `Video`, `Audio`, `Animation`, `Voice`, `VideoNote`, `duration` is consistently documented as *"as defined by the sender"*. `VideoNote` uses **`length`** for diameter and `duration` for seconds — and `Voice` has no `length` field at all.
- **Why it exists (the concrete failure).** Duration is not measured server-side, so a forwarded or re-uploaded file carries the *original sender's* claim. A consumer computing total media length from `duration` gets the sender's number, not the file's.
- **Source.** `core.telegram.org-bots-api-types-video.md.md`, `-audio`, `-animation`, `-voice`, `-videonote`.

### R26 — Waveform exists **only on the MTProto surface**; the Bot API `Voice` type has no waveform field

- **What it is.** Bot API `Voice` carries only `file_id`, `file_unique_id`, `duration`, `mime_type`, `file_size` — **no waveform**. On MTProto the waveform lives in `documentAttributeAudio.waveform` (`bytes`).
- **Why it exists (the concrete failure).** A voice-message UI with a scrubber that renders waveforms cannot be built on the Bot API. Any package exposing a uniform media abstraction must express "waveform available" as a capability of the *transport*, not a field that is sometimes `null`.
- **Sourcing note.** The official constructor page `https://core.telegram.org/constructor/documentAttributeAudio` shows early layers (23/45) that predate the field. The `waveform` field and its **5-bit bitpacked** encoding are documented on Pyrogram's docs — **third-party library documentation, not core.telegram.org**: https://docs.pyrogram.org/telegram/types/document-attribute-audio (labelled accordingly). Capture: `gap-waveform.md`.

### R27 — Two distinct spoiler mechanisms, on different carriers

- **What it is.** `MessageEntity` type `"spoiler"` hides a **span of text**. Separately, `Message.has_media_spoiler` is *"`True`, if the message media is covered by a spoiler animation"*, set at send time via `has_spoiler`. `ExternalReplyInfo.has_media_spoiler` carries the same for the replied-to message.
- **Why it exists (the concrete failure).** They are independent: a message can have a spoilered caption and unspoilered media. A consumer with a single `is_spoiler` boolean collapses two things and will un-hide content that was deliberately hidden — or hide content that wasn't.
- **Correct behaviour.** Model text-spoiler entities and media-spoiler flags as separate, independently preserved fields.
- **Source.** `core.telegram.org-bots-api-types-messageentity.md.md`; `core.telegram.org-bots-api-types-message.md.md`; `core.telegram.org-bots-api-methods-sendphoto.md.md`.

### R28 — Some media fields are set **for backward compatibility** — a field being present does not mean what it looks like

- **What it is.** Verbatim, three times: `animation` — *"For backward compatibility, when this field is set, the **document** field will also be set"*; `live_photo` — *"when this field is set, the **photo** field will also be set"*; `venue` — *"when this field is set, the **location** field will also be set"*; and `from`/`sender_chat` both populated for on-behalf-of-a-chat sends.
- **Why it exists (the concrete failure).** A type-union consumer that dispatches on "which field is non-null" picks `document` for every GIF and `photo` for every live photo, losing the animation/live-photo semantics and rendering the wrong widget. Likewise `Message.from` may be a fake sender — trusting it misattributes authorship.
- **Correct behaviour.** Dispatch on the specific semantic field first (`animation`, `live_photo`, `venue`, `sender_chat`); treat the duplicated legacy field as a fallback only. Document this in the type surface, because `isset()`-style checks are the natural implementation and the natural implementation is wrong.
- **Source.** `core.telegram.org-bots-api-types-message.md.md`.

---

## 4. Structural features that bite

### R29 — `message_thread_id` is scoped to forum supergroups **and** bot private-chat forum mode — nothing else

- **What it is.** Repeated verbatim across `sendMessage`, `sendPhoto`, `sendMediaGroup`, `copyMessage`: *"Unique identifier for the target message thread (topic) of a forum; **for forum supergroups and private chats of bots with forum topic mode enabled only**."*
- **Why it exists (the concrete failure).** Sending with `message_thread_id` into an ordinary supergroup is not a no-op — it targets a non-existent thread. And in the bot's own private chat, `message_thread_id` is *only* valid when the bot has forum/threaded mode enabled; otherwise topic-less messages must be used.
- **Correct behaviour.** Gate `message_thread_id` on forum capability, and expose "bot private chat in forum mode" as a distinct condition from "supergroup with forums".
- **Source.** `core.telegram.org-bots-api-methods-sendmessage.md.md`; `core.telegram.org-bots-api-methods-sendphoto.md.md`; `core.telegram.org-bots-api-methods-sendmediagroup.md.md`.

### R30 — The "General" topic has **no** `message_thread_id`/`top_msg_id` — topic identity is absent, not zero

- **What it is.** MTProto: *"Messages and updates from forum topics will have the `top_msg_id` flag set and populated with the topic ID (**except for the 'General' topic**)."* Additionally only the General topic may be `hidden`. Bot API marks membership with `Message.is_topic_message` — *"`True`, if the message is sent to a topic in a forum supergroup **or a private chat with the bot**"* — and `message_thread_id` is *Optional*.
- **Why it exists (the concrete failure).** A topic-partitioned consumer that filters on `message_thread_id` as a required field either drops all General-topic messages or fabricates a sentinel thread that collides with a real topic id. Worse, `is_topic_message == true` in a private chat does **not** imply `message_thread_id` is present — the two are not equivalent.
- **Correct behaviour.** Treat absent topic id as a legitimate value meaning "General", never as zero. Do not derive `is_topic_message` from `message_thread_id != null`.
- **Source.** `core.telegram.org-api-forum.md.md` (https://core.telegram.org/api/forum); `core.telegram.org-bots-api-types-message.md.md`.

### R31 — `direct_messages_topic_id` is **required** when sending into a direct messages chat

- **What it is.** *"Identifier of the direct messages topic to which the messages will be sent; **required if the messages are sent to a direct messages chat**."* On read, `Message.direct_messages_topic` carries `topic_id` + creating `user`.
- **Why it exists (the concrete failure).** Omitting it is a hard send failure, not a default. And on read, `topic_id` **is** present on every direct-messages topic message — including the implicit one — so topic partitioning of a DM chat is mandatory, not optional.
- **Source.** `core.telegram.org-bots-api-methods-sendmessage.md.md`; `core.telegram.org-bots-api-types-directmessagestopic.md.md`.

### R32 — Topic and chat identifiers exceed 32 bits and cause **silent** defects in narrow languages

- **What it is.** Twice, near-verbatim: *"This number may have more than 32 significant bits and **some programming languages may have difficulty/silent defects in interpreting it**. But it has at most 52 significant bits, so a 64-bit integer or double-precision float type are safe for storing this identifier."* Applies to `DirectMessagesTopic.topic_id`, `BusinessConnection.user_chat_id`, `Message.migrate_to_chat_id` / `migrate_from_chat_id`. The same warning is repeated for `file_size` on every media type.
- **Why it exists (the concrete failure).** This is the second silent-corruption class in the inventory, and the doc uses the word "silent" itself. A 32-bit id wraps; messages land in the wrong topic and the send succeeds.
- **Correct behaviour.** Type all Telegram ids as 64-bit (or float64) end-to-end, including database columns. `string` ids in the public API are a convenience, not a reason to narrow internally.
- **Source.** `core.telegram.org-bots-api-types-directmessagestopic.md.md`; `core.telegram.org-bots-api-types-businessconnection.md.md`; `core.telegram.org-bots-api-types-message.md.md`; all media type captures.

### R33 — `business_connection_id` opens an **independent chat namespace** that can share a chat id

- **What it is.** *"If non-empty, the message belongs to a chat of the corresponding business account that is **independent from any potential bot chat which might share the same identifier**."* Structurally parallel: `guest_query_id` — *"the chat where the guest bot was summoned, **which may not coincide with other existing bot chats sharing the same identifier**"*; and `ephemeral_message_id` — *"The identifier **may be reused** for another ephemeral message after the message is deleted or expires."*
- **Why it exists (the concrete failure).** **A chat id is not a unique key for a message.** Three separate namespaces — business, guest, ephemeral — can each host a message under an identifier that collides with an ordinary bot chat or with a previous message. Keying a message store on `(chat_id, message_id)` **loses messages** in these three cases. `BusinessConnection.is_enabled` also means the namespace goes away.
- **Correct behaviour.** The durable message key must include the namespace discriminator — `business_connection_id` / `guest_query_id` / ephemeral marker — not just `(chat_id, message_id)`. This is a schema-level requirement, not a handler-level one.
- **Source.** `core.telegram.org-bots-api-types-message.md.md`; `core.telegram.org-bots-api-types-businessconnection.md.md`.

### R34 — Reactions are typed three ways, and the ordering field is a **server-assigned sequence**

- **What it is.** `ReactionType` is one of `ReactionTypeEmoji`, `ReactionTypeCustomEmoji`, `ReactionTypePaid`. MTProto: *"After sending the reaction, the `chosen_order` field of `reactionCount`… will be set for the reaction. The integer value indicates **when** was the reaction added: the bigger the value, the newer the reaction, use this value to appropriately sort the `messages.sendReaction:reaction` vector."* And: *"Reactions should be sent in **ascending order** (new reactions at the end), and when adding more reactions to the same message, **older reactions should be removed** to keep the total within `reactions_user_max_default`/`reactions_user_max_premium`."* `messagePeerReaction` carries `big`, `unread`, `my` flags.
- **Why it exists (the concrete failure).** Sending reactions out of order corrupts the server's ordering model, so the reaction bar renders in the wrong sequence. Failing to prune older reactions exceeds the per-message cap and the send is rejected. Separately, the client that invoked `sendReaction` **does not receive** its own `updateRecentReactions` — it must either make an extra call or recompute the local hash itself.
- **Correct behaviour.** Always sort outgoing reactions by `chosen_order` ascending, prune to the configured cap, and treat the sender's own reaction as a locally-maintained state.
- **Source.** `core.telegram.org-api-reactions.md.md` (https://core.telegram.org/api/reactions); `core.telegram.org-bots-api-types-reactiontype.md.md`.

### R35 — Paid reactions have a privacy model and a leaderboard that are separate state

- **What it is.** `PaidReactionPrivacy` is `Default`, `Anonymous`, or `Peer`. `messages.sendPaidReaction`'s `random_id` has a **non-standard format**: *"must be composed of a 64-bit integer where the lower 32 bits are random, and the higher 32 bits are **equal to the current unixtime**… this differs from the `random_id` format of all other methods in the API, which just take 64 random bits."* The leaderboard arrives as `top_reactors` inside `updateMessageReactions`. `messages.getPaidReactionPrivacy` must be called **on startup** because the update is only sent to online sessions and cannot be fetched via `getDifference`.
- **Why it exists (the concrete failure).** Generating `random_id` like every other method breaks idempotency for paid reactions specifically — and this is a money path. Opting out of the leaderboard must be honoured per-reaction, and the leaderboard must be re-read rather than inferred.
- **Correct behaviour.** Use the time-prefixed `random_id` for `sendPaidReaction` only; fetch reaction privacy at startup; read `top_reactors` from the update.
- **Source.** `core.telegram.org-api-reactions.md.md` (§Paid reactions, §Paid reaction privacy).

### R36 — Poll answers are **conditionally** available; `correct_option_ids` is not general knowledge

- **What it is.** *"Array of 0-based identifiers of the correct answer options. Available **only** for polls in quiz mode which are **closed or were sent (not forwarded) by the bot** or to the private chat with the bot."* Also: `allows_revoting`, `members_only` (membership >24h), `country_codes` (`"FT"` = anonymous numbers), `question_entities` — *"Currently, **only custom emoji entities** are allowed in poll questions"*. Quiz polls can be copied only if the bot already knows `correct_option_ids`.
- **Why it exists (the concrete failure).** A quiz-grade consumer that assumes `correct_option_ids` is present gets a missing field on forwarded and open polls. Copying a forwarded quiz poll fails for the same reason. Passing a `bold` entity in a poll question is rejected.
- **Correct behaviour.** Treat `correct_option_ids` as privilege-scoped, and validate poll-question entities against the custom-emoji-only allowlist.
- **Source.** `core.telegram.org-bots-api-types-poll.md.md` (https://core.telegram.org/bots/api#poll); `core.telegram.org-bots-api-methods-copymessage.md.md`.

### R37 — Stars are a **two-tier** amount: integer XTR and fractional Grams

- **What it is.** *"all invoices and constructors working with currency amounts will use the currency code `XTR`, and the amounts will be in Telegram Stars."* Fractionally, *"a `starsTonAmount` constructor will be used instead of `starsAmount`, specifying an amount of TONs in the smallest unit of the cryptocurrency, currently **nanograms**, `1/1_000_000_000`th (a billionth) of a Gram."* `starsAmount`/`starsTonAmount` are distinct `StarsAmount` variants, so an amount is a **tagged union**, not a number. Related real-money fields: `starref_commission_permille`, `starref_amount:StarsAmount`, `send_paid_messages_stars`, `paid_message_stars:long`, `paid_suggested_post_stars`, `paid_suggested_post_ton`. Refunds are `refund:flags.0?true` on both input and output constructors.
- **Why it exists (the concrete failure).** Modelling a Stars amount as a single integer silently drops the nanogram component on the Grams path — a fractional-value accounting bug on a money path. `per_mille` fields are integer-per-mille, so a naive `/100` yields 0.1% of the true commission.
- **Correct behaviour.** Represent Stars amounts as a tagged union; never collapse `starsAmount` and `starsTonAmount` into one numeric field; compute per-mille divisions at full precision.
- **Source.** `core.telegram.org-api-stars.md.md` (https://core.telegram.org/api/stars).

### R38 — Paid media is priced in stars and cannot be copied

- **What it is.** `PaidMediaInfo.star_count` = *"The number of Telegram Stars that must be paid to buy access to the media"*, plus the `paid_media` array. `copyMessage`: *"Service messages, **paid media** messages, giveaway messages, giveaway winners messages, and invoice messages **can't be copied**."*
- **Why it exists (the concrete failure).** A "save everything" or "duplicate this post" feature silently skips paid content. A package that offers universal copy must exclude these classes or surface the refusal.
- **Source.** `core.telegram.org-bots-api-types-paidmediainfo.md.md`; `core.telegram.org-bots-api-methods-copymessage.md.md`.

### R39 — Suggested posts are a **state machine** with an expiry and an edit lock

- **What it is.** `SuggestedPostInfo.state` ∈ `{"pending","approved","declined"}`. `price` is Optional — *"If the field is omitted, then the post is **unpaid**"*. `send_date` is Optional — *"If the field is omitted, then the post can be published **at any time within 30 days** at the sole discretion of the user or administrator who approves it."* Editing is locked: *"If the message is an approved or declined suggested post, then **it can't be edited**."* Replying with `suggested_post_parameters` to another suggested post **automatically declines** it.
- **Why it exists (the concrete failure).** A pending suggestion is not durable content — it expires after 30 days if nobody approves. Treating it as an ordinary message and editing it later fails. A queue that "sends a reply" can accidentally decline a priced suggestion.
- **Correct behaviour.** Model suggested posts as pending work with an explicit 30-day horizon; refuse edits in `approved`/`declined`; never auto-reply to a priced suggestion.
- **Source.** `core.telegram.org-bots-api-types-suggestedpostinfo.md.md`; `core.telegram.org-bots-api-types-message.md.md`; `core.telegram.org-bots-api-methods-sendmessage.md.md`.

### R40 — A paid post must not be deleted for 24 hours and cannot be edited

- **What it is.** `Message.is_paid_post`: *"Note that such posts **must not be deleted for 24 hours** to receive the payment and **can't be edited**."*
- **Why it exists (the concrete failure).** An edit-in-place workflow that deletes and recreates a message destroys the payment. Deleting early loses the revenue.
- **Source.** `core.telegram.org-bots-api-types-message.md.md`.

### R41 — Bot topics require an admin right, and there are **two** topic systems

- **What it is.** Group forums: only users with `manage_topics` can create/modify/delete. Bot forums: threaded mode via BotFather, gated by `user.bot_forum_view`; users may manage topics only if `user.bot_forum_can_manage_topics` is set (the "Disallow users to create new threads" option), otherwise user creation emits `BOT_FORUM_CREATE_FORBIDDEN`. Topic modification emits **service messages** (`messageActionTopicCreate`/`TopicEdit`), and deletions arrive as ordinary deletion updates — `updateDeleteChannelMessages` for group forums, `updateDeleteMessages` for bot forums.
- **Why it exists (the concrete failure).** Topic lifecycle is *not* delivered as topic updates; it is delivered as messages and deletions. A consumer that watches for `forumTopic` changes and ignores service messages and deletions will hold deleted topics forever. The **update constructor differs by which forum system** the topic lives in.
- **Correct behaviour.** Derive topic existence from service messages + deletion updates, and branch on the deletion-update type by forum system. Re-fetch via `messages.getForumTopicsByID` to confirm, which returns `forumTopicDeleted` for gone topics.
- **Source.** `core.telegram.org-api-forum.md.md`.

---

## 5. What is structurally unreachable

### R42 — `InaccessibleMessage` is a **sentinel**, distinguishable only by `date == 0`

- **What it is.** `MaybeInaccessibleMessage` = `Message` | `InaccessibleMessage`. `InaccessibleMessage` carries `chat`, `message_id`, and `date` — *"**Always 0**. The field can be used to differentiate regular and inaccessible messages."*
- **Why it exists (the concrete failure).** A deleted or no-longer-visible message **still occupies a slot** in `pinned_message` and in `reply_to_message`. A consumer that assumes those fields are always full `Message` objects gets `null` where it expects text and entities — and nulls propagate into renderers as empty quotes and broken pins. Discriminating on `date === 0` is the *documented* mechanism, and it is the only one.
- **Correct behaviour.** Every consumer of `reply_to_message` and `pinned_message` must handle the inaccessible variant and degrade explicitly, not render a blank.
- **Source.** `core.telegram.org-bots-api-types-inaccessiblemessage.md.md` (https://core.telegram.org/bots/api#inaccessiblemessage); `core.telegram.org-bots-api-types-maybeinaccessiblemessage.md.md`.

### R43 — Reply and pin metadata are **one level deep, by design**

- **What it is.** `reply_to_message`: *"the `Message` object in this field will **not contain further `reply_to_message` fields even if it itself is a reply**"*. `pinned_message`: *"the `Message` object in this field will not contain further `reply_to_message` fields even if it itself is a reply."*
- **Why it exists (the concrete failure).** Recursive reply-chain reconstruction **cannot** be done from a single update. A consumer that walks the chain by following `reply_to_message` gets exactly one hop and then silently stops — producing truncated conversation context with no error.
- **Correct behaviour.** Treat one hop as the maximum available; deeper context requires an explicit fetch (and is subject to R42).
- **Source.** `core.telegram.org-bots-api-types-message.md.md`.

### R44 — Cross-chat replies degrade to `external_reply` and **lose the chat id in most cases**

- **What it is.** `external_reply` carries `origin` (`MessageOriginUser`/`HiddenUser`/`Chat`/`Channel`), and `chat`/`message_id` are *"Available **only if the chat is a supergroup or a channel**."* `ReplyParameters.chat_id` is *"**Not supported** for messages sent on behalf of a business account, messages from channel direct messages chats and ephemeral messages."*
- **Why it exists (the concrete failure).** For a private-chat cross-reply there is no `chat` and no `message_id` — only an opaque origin with `MessageOriginHiddenUser`. The replied-to message is **unaddressable**. A consumer that assumes `(chat_id, message_id)` identifies a reply target breaks on private cross-replies.
- **Correct behaviour.** Model the replied-to message as possibly-unaddressable; do not assume a fetchable key.
- **Source.** `core.telegram.org-bots-api-types-externalreplyinfo.md.md`; `core.telegram.org-bots-api-types-replyparameters.md.md`.

### R45 — Privacy mode is the default, and it is a **filter on the stream, not a fetch-time option**

- **What it is.** A bot in a group runs in Privacy Mode by default and sees only: commands explicitly meant for it (`/command@this_bot`); general commands (`/start`) **only if the bot was the last bot to send a message to the group**; inline messages sent via it; replies implicitly or explicitly meant for it. Regardless of mode, all bots receive all service messages, all messages from private chats, and all messages from channels where they are a member. *"Privacy mode is enabled by default for all bots, **except bots that were added to a group as admins** (bot admins always receive all messages)."*
- **Why it exists (the concrete failure).** A group-monitoring bot that is not an admin **silently receives nothing** from ordinary conversation. There is no error and no API call that returns the suppressed messages. Any product promising "reads your Telegram groups" is promising something that requires an admin add or a per-user opt-out.
- **Correct behaviour.** A package must expose whether the bot is an admin, and must not claim full group coverage otherwise.
- **Source.** `bot-features.md` §Privacy Mode (https://core.telegram.org/bots/features#privacy-mode); `core-bot-faq.md`.

### R46 — **Bots cannot see messages from other bots, on any surface, in any mode**

- **What it is.** *"Bots talking to each other could potentially get stuck in unwelcome loops. To avoid this, we decided that **bots will not be able to see messages from other bots regardless of mode**."* Corroborated by the error string `USER_IS_BOT`: *"Bots can't send messages to other bots."*
- **Why it exists (the concrete failure).** This is a hard ceiling on bot-to-bot integration. A bot that expects to observe another bot's output — the obvious design for "bot A triggers bot B" — receives nothing, forever, and no error explains it. `Bot-to-bot messaging` is separately gated by a BotFather setting on both sides (`BOT_TO_BOT_DISABLED`).
- **Correct behaviour.** State this as a structural impossibility, not a configuration knob. Interop must go through a human, an inline query, or a shared external store.
- **Source.** `core-bot-faq.md` §"Why doesn't my bot see messages from other bots?"; `botapi.md` error catalogue (`USER_IS_BOT`, `BOT_TO_BOT_DISABLED`).

### R47 — A single message is available to **only one** privacy-enabled bot

- **What it is.** *"each particular message can only be available to **one** privacy-enabled bot at a time, i.e., a reply to bot A containing an explicit command for bot B or sent via bot C will only be available to bot A. **Replies have the highest priority.**"*
- **Why it exists (the concrete failure).** With two privacy-enabled bots in one group, a message addressed to bot B but containing a reply to bot A goes to **A only**. Neither bot is misbehaving and neither gets an error. Load-balancing a group across several bots by installation therefore produces invisible message loss that depends on reply topology.
- **Correct behaviour.** Do not assume fan-out across bots in a shared group. Where multiple bots must see traffic, one must be an admin.
- **Source.** `core-bot-faq.md`.

### R48 — Some service messages are **unreachable via updates by construction**

- **What it is.** `supergroup_chat_created`: *"This field **can't be received in a message coming through updates**, because bot can't be a member of a supergroup when it is created. It can only be found in `reply_to_message` if someone replies to a very first message in a directly created supergroup."* The same sentence appears verbatim for `channel_chat_created`.
- **Why it exists (the concrete failure).* A consumer waiting for the creation event to initialize chat state waits forever. The event exists only inside a `reply_to_message` of the first message — itself subject to R43's one-hop limit.
- **Correct behaviour.** Initialize chat state lazily from the chat object, not from a creation event.
- **Source.** `core.telegram.org-bots-api-types-message.md.md`.

### R49 — Business messages carry an edit window the bot does not control

- **What it is.** `editMessageText` and friends: *"business messages that were **not sent by the bot** and **do not contain an inline keyboard** can only be edited within **48 hours** from the time they were sent."* Also on `Message`: `sender_business_bot` is *"Available **only for outgoing messages** sent on behalf of the connected business account"*, and `BusinessConnection.rights` is Optional while `is_enabled` reflects the live connection.
- **Why it exists (the concrete failure).** A business-account integration that edits incoming messages beyond 48h fails; the same edit within 48h succeeds. The condition is a conjunction of three clauses, so it is easy to get wrong in either direction.
- **Source.** `core.telegram.org-bots-api-methods-editmessagetext.md.md`; `core.telegram.org-bots-api-types-message.md.md`; `core.telegram.org-bots-api-types-businessconnection.md.md`.

---

## 6. Delete / edit windows and media-removal propagation

### R50 — Delete is bounded at **48 hours** and by a permission matrix, with two asymmetries

- **What it is.** From `deleteMessage`: *"A message can only be deleted if it was sent **less than 48 hours** ago."* Plus: service messages about supergroup/channel/forum-topic **creation** can't be deleted; a dice message in a private chat can only be deleted if sent **more than** 24 hours ago (note the inversion); bots can delete outgoing messages in private chats, groups, supergroups, and (with `can_post_messages`) channels; bots can delete incoming messages in private chats; group admins can delete any message; `can_delete_messages` covers supergroup/channel; `can_manage_direct_messages` covers the channel's direct messages chat.
- **Why it exists (the concrete failure).** An archive-and-delete retention job silently fails past 48 hours, message by message, with a per-message error at best and nothing at all if errors are swallowed. The dice inversion is a genuine trap: the window is *open* after 24h, not before. And the permission set is **asymmetric by direction** — bots delete *incoming* only in private chats, while *outgoing* is broadly allowed.
- **Correct behaviour.** Implement deletion as a bounded, permission-aware, per-item operation that surfaces refusals per message. Do not present an unbounded "delete anything" capability.
- **Source.** `core.telegram.org-bots-api-methods-deletemessage.md.md` (https://core.telegram.org/bots/api#deletemessage); `botapi.md` line 7327.

### R51 — Media removal propagates as an **update**, not as a state you can poll

- **What it is.** Deletions are delivered as ordinary message-deletion updates — `updateDeleteChannelMessages` (group forums) or `updateDeleteMessages` (bot forums) — and the documented recovery is to refetch via `messages.getForumTopicsByID`, which returns `forumTopicDeleted` for gone entities. No "list deleted media" method exists on the Bot API.
- **Why it exists (the concrete failure).** A local mirror that stores media by `file_id` keeps the bytes after the message is deleted. Telegram's storage retention is outside the API's control, so a mirror that relies on `file_id` remaining resolvable accumulates references that stop resolving. **Media deletion is observable only as a message deletion; the underlying file's continued availability is not guaranteed and not observable.**
- **Correct behaviour.** Key mirrored media to its message identity and garbage-collect on deletion updates. Never treat "the `file_id` still resolves" as evidence the message still exists.
- **Source.** `core.telegram.org-api-forum.md.md`; `core.telegram.org-bots-api-types-inaccessiblemessage.md.md`; `botapi.md` method classification (no deletion-list method present).

### R52 — Edits are **flag-based and lossy**, and the edited message arrives as a new revision

- **What it is.** `Message.edit_date` = *"Date the message was **last** edited"* — a single timestamp, not a history. MTProto carries both `edit_date:flags.15?int` and `edit_hide:flags.21?true` (a media-only edit) on `message`.
- **Why it exists (the concrete failure).** "Last edited" cannot reconstruct what the message said before. An audit or diff feature is not buildable from `edit_date`. And `edit_hide` marks an edit that changed only the media — a text-diff view would report "no change" for a message whose media was replaced.
- **Correct behaviour.** Persist message revisions locally if history matters; do not present `edit_date` as a changelog.
- **Source.** `core.telegram.org-bots-api-types-message.md.md`; `core.telegram.org-api-reactions.md.md` (line 18, `message` schema with `edit_date`/`edit_hide`).

---

## 7. "Bot API reaches X that MTProto does not / and vice versa"

A package claiming to solve "the Telegram side of ANY app" must state its surface. The Bot API spec itself ships a machine-readable **method classification** — `bot_only`, `user_only`, `business_supported` — which is the cleanest available statement of the boundary (`botapi.md`, in the schema block near line 20k; also reproduced in the capture set).

### 7a. Bot API reaches what a raw MTProto **user** session does not

| Capability | Evidence |
| --- | --- |
| **Inline mode** (`answerInlineQuery`, `InlineQuery`, `InlineQueryResult*`) | `bot-features.md` §Inline Mode; `bot_only` includes `messages.answerInlineQuery`-class and `messages.setInlineBotResults` |
| **Webhook push delivery** — Telegram POSTs updates to you; MTProto has no server-initiated equivalent | `core-bot-faq.md` §Getting Updates; MTProto is client-initiated `updates.getDifference` polling |
| **The bot-only method namespace** — a long list including `bots.*`, `messages.setBotCallbackAnswer`, `messages.setInlineBotResults`, `messages.setBotShippingResults`, `messages.setBotPrecheckoutResults`, `payments.exportInvoice`, `payments.refundStarsCharge`, `users.setSecureValueErrors`, `help.setBotUpdatesStatus` | `botapi.md` `bot_only` list |
| **Bot-native primitives**: `command`/`scope` bot command registration, menu button, access settings, bot token export | `botapi.md` `bot_only` list (`bots.getBotCommands`, `bots.setBotCommands`, `bots.editAccessSettings`, `bots.exportBotToken`) |
| **Built-in monetization plumbing** (invoices, shipping/precheckout queries, refunds) with server-side enforcement | `botapi.md`; `core.telegram.org/api/stars` |
| **Hosted/local Bot API server** with different limits: **Unlimited** download, 2000 MB upload, HTTP webhook, up to 100000 webhook connections | `bot-features.md` limits table (https://core.telegram.org/bots/api#using-a-local-bot-api-server) |

### 7b. MTProto (as a **user** session) reaches what the Bot API does not

| Capability | Evidence |
| --- | --- |
| **The entire `user_only` method namespace** — everything from `account.setPrivacy` and `messages.getDialogs` through `messages.searchGlobal`, `messages.getHistory`, `channels.getAdminLog`, `contacts.getStatuses`, `users.getFullUser`, `premium.*`, `stories.*`, `chatlists.*`, `payments.getStarsRevenueWithdrawalUrl`, `messages.transcribeAudio`, `messages.translateText`, `messages.summarizeText` | `botapi.md` `user_only` list. A Bot API client literally cannot invoke any of these. |
| **Arbitrary history backfill.** `messages.getHistory` / `channels.readHistory` with `offset_id`/`add_offset` paginate any history the session is entitled to read — not only messages previously pushed to you. | `L3-offsets.md` (https://core.telegram.org/api/offsets) — `messages.getHistory` is the worked example |
| **Batch reads and differential sync**: `messages.getMessages`, `updates.getState` / `updates.getDifference`, and the `hash`-based `*NotModified` short-circuit | `L3-offsets.md` §Hash generation |
| **Voice waveform** (`documentAttributeAudio.waveform`) — absent from Bot API `Voice` | `gap-waveform.md`; Bot API `Voice` capture has no such field |
| **Ungated file size**: chunked `upload.getFile{offset,limit}` over the full `InputFileLocation` union, no 20 MB download cap | `q-filerefttl.md` §Downloading files |
| **File-reference control**: the `FileId → file_reference` / `FileId → FileSource` databases and `FILE_REFERENCE_%d_EXPIRED` recovery — the Bot API hides all of this behind opaque `file_id`s | `core.telegram.org-api-file-references.md.md` |
| **Full reaction internals**: `messages.getUnreadReactions`, `messages.getRecentReactions`, `messages.getMessageReactionsList`, `messages.getTopReactions`, `messages.readReactions`, `messages.getMessagesReactions` + `top_reactors`, `messages.setDefaultReaction`, `messages.getAvailableReactions` | `core.telegram.org-api-reactions.md.md`; these are all `user_only` in `botapi.md` |
| **E2E secret chats** — where the client must build autogenerated entities itself (R7) | `mtproto-entities.md` §Autogenerated entities |
| **Direct access to `MessageEntity` diff entities / `textWithEntities`** (currently AI-composer-only) | `mtproto-entities.md` §Diff entities |
| **Full `Message` flag surface** the Bot API flattens: `MessageReplyHeader`, `MessageFwdHeader`, `restriction_reason:Vector<RestrictionReason>`, `factcheck`, `ttl_period`, `offline`, `from_boosts_applied`, `report_delivery_until_date`, `summary_from_language` | `core.telegram.org-api-reactions.md.md` line 18 (`message#95ef6f2b` schema) |

### 7c. What **neither** surface can do — no package can solve these

1. **See another bot's messages.** *"bots will not be able to see messages from other bots regardless of mode"* — and this is Telegram-wide, not a transport artifact. R46.
2. **Deliver one message to two privacy-enabled bots.** R47.
3. **Read private chats that were never started**, and read messages from private chats before the bot was added. There is no API to enumerate or backfill them.
4. **Recover the pre-edit text** of a message. Only `edit_date` survives. R52.
5. **Reconstruct a reply chain deeper than one hop** from a single update. R43.
6. **Address a cross-chat reply in a private chat** — no `chat`/`message_id` on `ExternalReplyInfo` there. R44.
7. **Know whether a file still exists** after its message is gone. R51.
8. **Observe media deletion directly.** R51.
9. **Read the owner-side business connection state** beyond `BusinessConnection` — e.g. who owns the account.

> **Sourcing honesty:** the `user_only` / `bot_only` / `business_supported` classification is taken from the schema block embedded in the captured `botapi.md`, which reflects a **specific layer snapshot**. Layer drift moves methods between these buckets. Treat it as evidence of the *shape* of the boundary, not a permanent membership list.

---

## 8. What a package must therefore guarantee to a consuming developer

Falsifiable promises only. Each is checkable by a test that can fail.

### Entity / content fidelity

1. **Every entity offset and length the package emits is in UTF-16 code units**, and the package provides a UTF-16-aware `slice(text, offset, length)` that reproduces the entity's text exactly. *Falsified by:* a test asserting `slice("😀 bold", 3, 4) === "bold"` fails, or any emoji-preceded entity round-trips to the wrong span.
2. **No entity ever includes trailing whitespace in its `length`, and no entity `offset` is advanced past leading whitespace.** *Falsified by:* a `pre` block containing a trailing `\n` whose `length` includes it.
3. **The package never emits overlapping non-nested entity ranges**, and rejects at construction time any entity set violating the containment rule or the `pre`/`code`/`blockquote`/`expandable_blockquote`/`date_time` non-nesting rule. *Falsified by:* feeding a deliberately illegal entity set and getting it past validation to the network.
4. **The package does not fabricate autogenerated entities** (`url`, `hashtag`, `mention`, `cashtag`, `bot_command`, `email`) on normal sends, and documents that it cannot in E2E secret chats. *Falsified by:* sending plain `https://t.me/x` with a hand-built `url` entity and observing a duplicate.
5. **`parse_mode` and `entities` are never both applied to the same text**, and `Markdown` mode is documented as unable to express underline, strikethrough, spoiler, blockquote, expandable_blockquote, custom_emoji, and date_time.
6. **The package documents every lossy edge it has** — quote entity reduction to 7 types, `custom_emoji` privilege gating, `date_time` 31/127 UTF-16 span caps — and never describes its format→entity→format pipeline as "lossless".

### Media

7. **`file_id` storage is scoped per bot identity**; no API accepts a `file_unique_id` anywhere a `file_id` is required. *Falsified by:* a type error or a send failure when a `file_unique_id` is passed to send.
8. **The package persists `file_name` and `mime_type` at receipt time**, because `getFile` does not preserve them. *Falsified by:* a downloaded file whose name came from `getFile`.
9. **`file_path` is treated as ephemeral**, valid ≥1 hour, and regenerated per download. *Falsified by:* a cached `file_path` being used after an hour.
10. **The package never changes media type on resend, never resends thumbnails, and accepts that photo resend sends all sizes.** *Falsified by:* attempting video→photo via `file_id`.
11. **The MTProto surface handles `FILE_REFERENCE_%d_EXPIRED` by index**, refreshing only the item at `%d`, and ships a file-reference table. *Falsified by:* an album resend retrying the whole vector on a single stale reference.
12. **Outgoing media refreshes file references preemptively**, not only on error.
13. **Album membership is read from `media_group_id`, never from send order**; album sends validate the 2–10 bound and the same-type constraint for documents and audios.
14. **Caption entities are a separate, UTF-16-correct surface from `text` entities**, with the 1024-after-entity-parsing limit enforced.
15. **The package never claims a voice waveform on the Bot API surface.** *Falsified by:* a `waveform` field appearing on a Bot-API-sourced `Voice`.
16. **Waveform, where offered, is exposed as a transport capability**, not as a nullable field.

### Structure and reachability

17. **All Telegram ids are 64-bit end-to-end**, including database columns; the package documents the silent-defect hazard for narrower types.
18. **Message identity is `(namespace, chat_id, message_id)`**, where namespace distinguishes business (`business_connection_id`), guest (`guest_query_id`), and ephemeral messages. *Falsified by:* two distinct messages colliding in storage.
19. **The package handles `InaccessibleMessage` explicitly**, discriminating on `date === 0`, and degrades renders of deleted-message pins and quotes explicitly rather than showing blanks.
20. **Reply and pin metadata is treated as exactly one hop deep**, and the package does not advertise deeper chain reconstruction from a single update.
21. **`message_thread_id` is only emitted for forum supergroups or bot private chats in forum mode**; absent topic id means "General" and is never coerced to zero; `is_topic_message` is never derived from `message_thread_id != null`.
22. **`direct_messages_topic_id` is required and validated** for any send into a direct messages chat.
23. **Topic existence is derived from service messages plus deletion updates**, branching on `updateDeleteChannelMessages` vs `updateDeleteMessages`, and confirmed by refetch — because no `forumTopic` deletion update exists.
24. **Poll `correct_option_ids` is treated as privilege-scoped**, and poll-question entities are validated against the custom-emoji-only allowlist.
25. **Outgoing reactions are sorted by `chosen_order` ascending and pruned to the configured cap**; the sender's own reaction is locally maintained because no `updateRecentReactions` is delivered to it.
26. **`sendPaidReaction` uses the time-prefixed `random_id` format** (high 32 bits = unixtime), distinct from every other method's `random_id`.
27. **Stars amounts are a tagged union** (`starsAmount` vs `starsTonAmount` in nanograms); per-mille fields are computed at full precision. *Falsified by:* a nanogram component being dropped or a per-mille value rounded to zero.
28. **Suggested posts are modelled as pending work with a 30-day horizon**, are uneditable once approved or declined, and are never auto-declined by a reply.
29. **Paid posts are never edited and never deleted within 24 hours.**
30. **The package states which surface it speaks**, and its feature list contains no capability that exists only on the other surface — no inline mode without a Bot API surface, no history backfill or reaction internals without an MTProto surface.
31. **Deletion is implemented as a bounded (48h), permission-aware, per-message operation** with the dice-message >24h inversion handled, and refusals surfaced rather than swallowed.
32. **Media is garbage-collected on deletion updates**, and the package never infers message existence from `file_id` resolvability.
33. **`edit_date` is never presented as a revision history**, and media-only edits (`edit_hide`) are not reported as no-ops.
34. **The package states plainly** that it cannot see other bots' messages, cannot fan one message out to two privacy-enabled bots, cannot backfill private chats it was never in, cannot recover pre-edit text, and cannot address a private-chat cross-reply. *Falsified by:* a marketing claim that any of these are supported.

---

### Claims left UNSOURCED

- Whether a stable third-party mapping exists between Bot API `file_id` and MTProto `id`/`access_hash`/`file_reference`. No capture documents such a mapping; treat conversion as non-existent.
- The exact bit depth of the MTProto voice waveform (5-bit bitpacked) is from Pyrogram's documentation, not core.telegram.org — labelled as third-party in R26.
- Whether `InaccessibleMessage`'s `date == 0` sentinel is stable across Bot API versions. It is what the current capture states; no capture discusses its history.
- `L3-offsets.md`'s pagination content (limit/offset/offset_id/hash) was read and is used only in §7b for `messages.getHistory` and `updates.getDifference` reachability. It has **no** bearing on entity offsets.