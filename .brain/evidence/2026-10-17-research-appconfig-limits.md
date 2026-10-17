# Research: `appConfig` as a runtime limit source — does it replace our hardcoded `CapabilityTable`?

Round-2, targeted. One question: **does Telegram publish the limits our `CapabilityTable`
hardcodes, at runtime, so a package can read them instead of hardcoding?**

## 0. Provenance — every claim traces to a file I read or a URL

**Verdict up front: the hypothesis is CONFIRMED, and it confirmed harder than expected — but
the brief's UTF-16 premise is REFUTED by the same source.** Both facts are load-bearing.

No scraping was needed for this round. Every source already existed on disk:

| Source | File read | Note |
| --- | --- | --- |
| `https://core.telegram.org/api/config` | `.firecrawl/core-config.md` (149 KB, 3045 lines) | **The primary source.** Publishes the *complete* `appConfig` defaults object verbatim. |
| `https://core.telegram.org/api/entities` | `.firecrawl/core-entities.md` | The UTF-16 rule, stated explicitly. |
| `https://core.telegram.org/bots/features` | `.firecrawl/bot-features.md` | Upload-size table. **0 hits** for `appConfig`. |
| `https://core.telegram.org/bots/faq` | `.firecrawl/core-bot-faq.md` | Rate limits, 50 MB cap. **0 hits** for `appConfig`. |
| `https://core.telegram.org/bots/api` | `.firecrawl/botapi.md`, `.firecrawl/core.telegram.org-bots-api-methods-sendmediagroup.md.md` | Album item count. **0 hits** for `appConfig`. |
| Our own code | `src/Teleframe/Notify/CapabilityTable.php:113-122` | The 8 rows under audit. |

Sibling evidence read for de-duplication only, **not re-derived**:
`.brain/evidence/2026-10-17-research-limits-bans.md` (rate limits: R14 single-chat 1/s,
R15 group 20/min, R16 bulk ~30/s, R18 paid 1000/s) and
`.brain/evidence/2026-10-17-research-content-media.md` (UTF-16 entity offsets: R1-R4,
R10 date-entity span limits). This document adds only what appConfig contributes; §2
cross-references rather than repeats those.

Notation: **DOCUMENTED** = Telegram states it in prose. **INFERRED** = my derivation from
documented facts. **UNSOURCED** = not in any capture; stated as a gap, never filled from memory.

---

## 1. THE `appConfig` PUBLICATION CONTRACT (DOCUMENTED)

Before the field table, the mechanism — because it dictates the whole design.

**The object.** `help.appConfig#dd18782e hash:int config:JSONValue = help.AppConfig;`
`.firecrawl/core-config.md:615`. The payload is `JSONValue` — an untyped blob
(`jsonObject`/`jsonArray`/`jsonString`/`jsonNumber`/`jsonBool`/`jsonNull`,
`core-config.md:607-613`). **Consequence: there is no schema for it. The *only* typed
description of these limits in existence is the prose page and its defaults block.**

**How to fetch it.** `help.getAppConfig#61e3f854 hash:int = help.AppConfig;`
`core-config.md:623`. Protocol, DOCUMENTED at `core-config.md:626-641`:

- First call, pass `hash:0`.
- Subsequent calls pass the `hash` from the previous `help.appConfig`.
- If unchanged, the server returns `help.appConfigNotModified` instead — **the config is
  versioned and re-fetchable.**
- `updateConfig` (`.firecrawl/core-config.md:617`) → *"The configuration should be manually
  refreshed immediately upon receival of a `updateConfig` update."* So limits can **change
  mid-session**, without a reconnect.
- **`help.getConfig` is a different object.** `core-config.md:628-631`: *"While help.getConfig
  returns MTProto-specific configuration with information about server-side limitations and
  other MTProto-related things, help.getAppConfig returns configuration parameters useful for
  graphical Telegram clients."*

**The fallback rule is stated by Telegram, not invented by us.** `core-config.md:643-647`,
verbatim:

> *"If any of the configuration keys are not available at runtime, a default value must be
> used. Specifically, the relative value from the default object must be used if
> `help.getAppConfig` was invoked successfully but the desired key is not available in
> `help.appConfig.config`, or if the invocation of `help.getAppConfig` returned an RPC error
> and there is no cached value."*

**And Telegram then publishes that default object in full** — `core-config.md:648-1087`, a
~440-line JSON literal, prefaced *"Here's the full list of defaults that must be used"*. This
is the finding that changes the design: **the correct fallback is a copy of Telegram's own
published defaults, not a number the package invented.** A package that hardcodes `4096` is
not merely stale-prone, it is re-deriving a value the vendor already handed out in copyable form.

**The carve-out that bounds what appConfig can ever do.** `core-config.md:500-510`,
DOCUMENTED:

> *"the API also relies on a number of **API constants**: sets of identifiers and enumerated
> values that are **not** returned by `help.getAppConfig` or `help.getConfig`, but are instead
> **hardcoded into official clients** and change from layer to layer. Examples include client
> configuration key names, Premium features and limits, business features, …"*

The same section shows the machine-readable shape of that constant set
(`core-config.md:542-553`): a `constants` object keyed by section name, each with
`description` / `type` (`map`|`list`) / `entries`, where a `map` is keyed by **entry
identifier** — and the example identifiers given are literally **`message_length_max`**,
`telegram_nft`, `double_limits__channels`. So there is a second, published, machine-readable
tier of limits that appConfig deliberately does *not* carry. Any package claiming "everything
is in appConfig" is wrong, and this page says so.

---

## 2. EVERY LIMIT-BEARING `appConfig` FIELD RELEVANT TO A MESSAGING CLIENT

All rows DOCUMENTED at `.firecrawl/core-config.md`, value and unit from the defaults block at
lines 648-1087 and the prose field descriptions at lines 1088-2500. Source URL for all:
**`https://core.telegram.org/api/config`**.

| # | Field | Type | What it bounds | Default if absent | Source |
| --- | --- | --- | --- | --- | --- |
| 1 | `caption_length_limit_default` | int | Media caption length, non-Premium. Doc: *"maximum **UTF-8** length of media captions sendable by non-Premium users"* | `1024` | `core-config.md:691, 1476-1479` |
| 2 | `caption_length_limit_premium` | int | Media caption length, Premium. **Same UTF-8 wording** | `4096` | `core-config.md:692, 1482-1485` |
| 3 | `about_length_limit_default` | int | Account **bio** length, non-Premium. *"maximum UTF-8 length of bios"* | `70` | `core-config.md:648, 1500-1503` |
| 4 | `about_length_limit_premium` | int | Account bio length, Premium | `140` | `core-config.md:649, 1505-1508` |
| 5 | `story_caption_length_limit_default` | int | Story caption, non-Premium. *"maximum UTF-8 length"* | `200` | `core-config.md:1031, 1632-1635` |
| 6 | `story_caption_length_limit_premium` | int | Story caption, Premium | `2048` | `core-config.md:1032, 1626-1629` |
| 7 | `quote_length_max` | int | Quoted-text span. *"Maximum **UTF-8** length of quoted text"* | `1024` | `core-config.md:853, 1807-1810` |
| 8 | `contact_note_length_limit` | int | Private contact note length | `128` | `core-config.md:713, 2493-2496` |
| 9 | `factcheck_length_limit` | int | Fact-check text length | `1024` | `core-config.md:762` |
| 10 | `group_call_message_length_limit` | int | Group-call service message length | `128` | `core-config.md:787` |
| 11 | `intro_title_length_limit` | int | Business intro title | `32` | `core-config.md:800` |
| 12 | `intro_description_length_limit` | int | Business intro description | `70` | `core-config.md:799` |
| 13 | `bot_verification_description_length_limit` | int | Bot verification blurb | `70` | `core-config.md:672` |
| 14 | `todo_title_length_max` | int | Todo-list title length | `255` | `core-config.md:1041` |
| 15 | `todo_item_length_max` | int | Todo-list item title length | `200` | `core-config.md:1039` |
| 16 | `todo_items_max` | int | Number of items in a todo list | `30` | `core-config.md:1040` |
| 17 | `stargifts_message_length_max` | int | Gift-message length. Doc says only *"maximum length"* — **no unit stated** | `128` | `core-config.md:901, 2059-2062` |
| 18 | `aicompose_tone_prompt_length_max` | int | AI-compose tone prompt | `1024` | `core-config.md:651` |
| 19 | `aicompose_tone_title_length_max` | int | AI-compose tone title | `12` | `core-config.md:655` |
| 20 | **`message_animated_emoji_max`** | int | *"The maximum number of custom emojis that may be present in a message."* | `100` | `core-config.md:803, 1344-1347` |
| 21 | `reactions_uniq_max` | int | Unique reactions on one message. Doc gives a worked 2000/1000 example | `11` | `core-config.md:855, 1300-1302` |
| 22 | `reactions_in_chat_max` | int | Reactions settable as allowed in a chat | `100` | `core-config.md:854, 1305-1307` |
| 23 | `reactions_user_max_default` | int | One user's reactions per message, non-Premium | `1` | `core-config.md:856` |
| 24 | `reactions_user_max_premium` | int | One user's reactions per message, Premium | `3` | `core-config.md:857` |
| 25 | `poll_answers_max` | int | Quiz poll answers | `12` | `core-config.md:813, 2188-2191` |
| 26 | **`upload_max_fileparts_default`** | int | File-part count, non-Premium. Doc: *"the maximum file size can be extrapolated by multiplying this value by **`524288`**, the biggest possible chunk size"* | `4000` | `core-config.md:1055, 1488-1491` |
| 27 | **`upload_max_fileparts_premium`** | int | Same, Premium. **Same ×`524288` formula** | `8000` | `core-config.md:1056, 1494-1497` |
| 28 | `ringtone_size_max` | int | *"maximum post-conversion size **in bytes**"* of uploadable notification sounds | `307200` | `core-config.md:863, 1334-1336` |
| 29 | `ringtone_duration_max` | int | Notification-sound duration | `5` | `core-config.md:861` |
| 30 | `bot_preview_medias_max` | int | Media items in a bot-link preview | `12` | `core-config.md:671` |
| 31 | `stories_album_stories_limit` | int | Stories per story album | `1000` | `core-config.md:1014, 2357-2360` |
| 32 | `stories_albums_limit` | int | Number of story albums | `100` | `core-config.md:1015` |
| 33 | `stories_pinned_to_top_count_max` | int | Pinned stories | `3` | `core-config.md:1019` |
| 34 | `stickers_faved_limit_default` | int | Sticker sets in Favorites, non-Premium | `5` | `core-config.md:1010, 1396-1399` |
| 35 | `stickers_faved_limit_premium` | int | Sticker sets in Favorites, Premium | `10` | `core-config.md:1011` |
| 36 | `stickers_premium_by_emoji_num` | int | Premium stickers suggested per emoji | `0` | `core-config.md:1013` |
| 37 | `stickers_normal_by_emoji_per_premium_num` | int | Normal stickers suggested per emoji (Premium) | `3` | `core-config.md:1012` |
| 38 | `stickers_emoji_cache_time` | int | Validity period (seconds) of local `messages.getStickers` cache | `86400` | `core-config.md:1008` |
| 39 | `quick_replies_limit` | int | Quick replies | `100` | `core-config.md:851` |
| 40 | `quick_reply_messages_limit` | int | Messages per quick reply | `20` | `core-config.md:852` |
| 41 | `large_queue_max_active_operations_count` | int | Concurrent ops on the large queue (uploads) | `2` | `core-config.md:802, 1587-1592` |
| 42 | `small_queue_max_active_operations_count` | int | Concurrent ops on the small queue (downloads) | `5` | `core-config.md:875, 1587-1592` |
| 43 | `conference_call_size_limit` | int | Conference-call participants | `200` | `core-config.md:712` |
| 44 | `groupcall_video_participants_max` | int | Video participants in a group call | `1000` | `core-config.md:795` |
| 45 | `round_video_encoding.max_size` | int | Round-video encoding byte cap (nested object member) | `12582912` | `core-config.md:866-869` |

**Scope note — 4 more present but not message-composition limits:** `freeze_since_date`,
`freeze_until_date`, `freeze_appeal_url` (account freeze, not a client cap);
`premium_promo_order` / `stories_posting` / `stories_entities` (entitlement strings, not
numbers). Excluded as out of scope, not omitted by oversight.

### 2a. TWO limits that live in `help.Config`, NOT in `appConfig` — and this is the important one

`help.Config` is a **typed constructor**, `core-config.md:584`. The message-composition
limits are here, and they are **absent from the appConfig defaults block** — verified by
grepping the whole 440-line defaults object for any `message`-length key, which returns
`message_animated_emoji_max`, `message_typing_draft_ttl`, and various `*_message_*`
(service/UI strings) but **no plain message-text length key**.

| `help.Config` field | Type | Source |
| --- | --- | --- |
| **`message_length_max`** | int | `core-config.md:584` |
| **`caption_length_max`** | int | `core-config.md:584` |
| `chat_size_max` | int | `core-config.md:584` |
| `megagroup_size_max` | int | `core-config.md:584` |
| `forwarded_count_max` | int | `core-config.md:584` |
| `edit_time_limit` | int | `core-config.md:584` |
| `revoke_time_limit`, `revoke_pm_time_limit` | int | `core-config.md:584` |
| **`stickers_recent_limit`** | int | `core-config.md:584` |
| `push_chat_period_ms`, `push_chat_limit` | int | `core-config.md:584` |

**"recent stickers" — answered.** `stickers_recent_limit` is a `help.Config` field, **not**
appConfig. appConfig's sticker fields (#34-38) are about *favorites*, *suggestion counts* and
*cache lifetime*. A client wanting the recent-sticker cap reads `help.Config`.

**Asymmetry to record (DOCUMENTED, and easy to get wrong):** `caption_length_max` exists in
**both** objects (`help.Config` and appConfig `caption_length_limit_*`), but
**`message_length_max` exists only in `help.Config`.** So the caption cap is over-determined and
the message cap is single-sourced. A package that reads *only* `appConfig` will **never find a
message-text limit at all** — which is exactly the trap the current hardcode fell into.

### 2b. NO `appConfig` FIELD EXISTS for three of our rows — measured negatives

DOCUMENTED by absence, which I state as a measured negative rather than a proof:

- **Media-group/album size (10):** not in the appConfig defaults block; not in `help.Config`
  (line 584). Only a Bot API **parameter** doc: `sendMediaGroup.media` — *"must include
  **2-10** items"* (`.firecrawl/core.telegram.org-bots-api-methods-sendmediagroup.md.md:13`).
  It is an **API constant** in the `core-config.md:500-510` sense.
- **Bot file upload (50 MB):** not in appConfig. Static Bot API prose —
  `.firecrawl/core-bot-faq.md:202` (*"files of any type of up to **50 MB** in size"*) and the
  table at `.firecrawl/bot-features.md:1362-1365` (Official 20MB download / **50MB upload**;
  Local Bot API server Unlimited / **2000MB**).
- **Bot send rates (1/s, 30/s):** not in appConfig. Bot FAQ prose,
  `.firecrawl/core-bot-faq.md:217-219, 232` — already covered by sibling evidence R14/R16.

---

## 3. WHICH HARDCODED LIMITS IN OUR `CapabilityTable` SHOULD BECOME `appConfig` READS

Our rows verbatim, `src/Teleframe/Notify/CapabilityTable.php:114-121`. The table's own docblock
already concedes the shape of the problem — *"the checker contains NO hardcoded numbers, it only
reads rows off this table"* (`:10-14`) — i.e. the numbers were centralised but never sourced.

| Row | Our hardcode | Verdict | Field that makes it configurable |
| --- | --- | --- | --- |
| 1 | `text_message` 4096 | **CONFIG-ALREADY-EXISTS** (in `help.Config`) | `help.Config.message_length_max` — `core-config.md:584`. **No appConfig key exists**; a 4096 read from appConfig alone is unreachable. |
| 2 | `caption` 1024 | **CONFIG-ALREADY-EXISTS** (in both) | appConfig `caption_length_limit_default` (1024) **and** `help.Config.caption_length_max`. |
| 3 | `media_album` 10 | **HARDCODE-OK** | No field. Bot API `sendMediaGroup.media` *"2-10 items"*. See §4 rule 3 — the *constants* tier, not appConfig. |
| 4 | `file_upload_bot` 50 MiB | **HARDCODE-OK** | No field. `bots/faq` static cap. Also transport-scoped: the 50 MB is the *hosted* Bot API, the 2000 MB is the *local* server — the real variable is **which endpoint you hold**, which no config expresses. |
| 5 | `file_upload_mtproto` 2 GiB ×2 | **SHOULD-BE-CONFIG** — see the coincidence below | appConfig `upload_max_fileparts_default` (4000) / `_premium` (8000), each × `524288`. |
| 6 | `send_rate` 30 msg/s | **HARDCODE-OK** | No field. Sibling evidence R16/R18. |
| 7 | `per_chat_rate` 1 msg/s | **HARDCODE-OK** | No field. Sibling evidence R14. |
| 8 | `topic_budget` 60 msg/h | **UNSOURCED** | Not in the appConfig defaults block, not in `help.Config`, not in the Bot FAQ captures. **I will not fill this from memory.** Either source it from `https://core.telegram.org/api/forum` (not captured this round) or mark it an engineering heuristic, not a Telegram limit. |

**Row 5 — the numeric coincidence that confirms the hypothesis.** INFERRED, arithmetic on
documented values (`core-config.md:1055-1056, 1488-1497`):

```
upload_max_fileparts_default  4000 × 524288 = 2 097 152 000 B = 1.95 GiB  ≈ our 2   GiB
upload_max_fileparts_premium  8000 × 524288 = 4 194 304 000 B = 3.91 GiB  ≈ our 4   GiB
                                                                                   (2 × 2)
```

Our hardcoded `2 GiB` with `premiumMultiplier 2.0` reproduces **both** tiers of a formula
Telegram publishes in prose. **INFERRED conclusion: our numbers were almost certainly
reverse-engineered from this very formula and then frozen as literals — carrying the staleness
risk the read would have removed.** That is the strongest single piece of evidence for the
hypothesis, and it is also the row where reading config is unambiguously correct.

**Two of our rows are not just stale, they are contradicted by the source:**
- Row 2 `caption`: our `premiumMultiplier` is `1.0`, i.e. we assert Premium captions are
  1024. appConfig says `caption_length_limit_premium: 4096` — **we under-report by 4×**
  (`core-config.md:692`). A Premium user's 2000-character caption is rejected by our gate and
  would have been accepted by Telegram.
- Row 1 `text_message`: our unit `'chars'` is wrong under *both* candidate units (§4), and
  `message_length_max` may differ from 4096 with no way for us to know.

**Also found, and load-bearing for the design:** `CapabilityTable`'s shape has **no slot for a
source**. `normalizeRow()` (`:159-184`) accepts `feature`/`base`/`unit`/`premiumMultiplier` and
rejects anything else; `merge()` (`:76-86`) is the only injection path. A row therefore *cannot*
currently express "base comes from appConfig key X" — **the table must gain a source field
before any of §3's SHOULD-BE-CONFIG rows can be honoured.** `large_queue_max_active_operations_count`
(2, `#41`) and `small_queue_max_active_operations_count` (5, `#42`) are the obvious next
candidates and would be the first rows that need no new arithmetic.

---

## 4. THE UTF-16 UNIT QUESTION — THE BRIEF'S PREMISE IS REFUTED, AND THIS IS THE HEADLINE

The gap analysis stated: *"the real unit is UTF-16 CODE UNITS"*, and *"4096 astral emoji …
are 8192 UTF-16 units = 2x over the real cap."*

**The docs say UTF-8 for the caps. They say UTF-16 for entity offsets. Both statements are
verbatim.** There is no page that says "the message length cap is counted in UTF-16 code units."

| Class of length | Unit per docs | Verbatim source |
| --- | --- | --- |
| `caption_length_limit_default` / `_premium` | **UTF-8** | *"The maximum **UTF-8 length** of media captions sendable by non-Premium users (integer)"* — `core-config.md:1476-1485` |
| `about_length_limit_default` / `_premium` | **UTF-8** | *"The maximum **UTF-8 length** of bios…"* — `core-config.md:1500-1508` |
| `story_caption_length_limit_default` / `_premium` | **UTF-8** | *"The maximum **UTF-8 length** of story captions…"* — `core-config.md:1626-1635` |
| `quote_length_max` | **UTF-8** | *"Maximum **UTF-8 length** of quoted text (integer)"* — `core-config.md:1807-1810` |
| `upload_max_fileparts_*` | **bytes** (via explicit `× 524288`) | `core-config.md:1488-1497` |
| `ringtone_size_max` | **bytes** | *"maximum post-conversion size **in bytes**"* — `core-config.md:1334-1336` |
| Message **text** cap | **NOT STATED ANYWHERE I CAPTURED** | `message_length_max` has a constructor signature (`core-config.md:584`) but no prose description. |
| **Entity `offset` / `length`** | **UTF-16 code units** | *"UTF-16 is used when computing the length and offsets of entities in the MTProto and bot APIs, by counting the number of UTF-16 code units (**not** code points)."* — `.firecrawl/core-entities.md:78` |

Supporting UTF-16 prose, `core-entities.md:40-41`:

> *"Special care must be taken to consider the length of strings when generating message
> entities as the number of UTF-16 code units, even if the message itself must be encoded
> using UTF-8."*

with the exact counting rule at `core-entities.md:83-91` (BMP → 1 unit, other planes → 2, and
the efficient UTF-8-byte-scan alternative: bytes starting `0b11110` count 2, others count 1).

**Where that leaves the defect — it survives, the diagnosis does not:**

| Measurement | 4096 astral emoji | Over a 4096 cap? |
| --- | --- | --- |
| `mb_strlen` — CODE POINTS (**what `CapabilityCheck.php:32,46` does**) | 4096 | 1× — **passes our gate** |
| UTF-16 code units (the brief's claim) | 8192 | 2× |
| **UTF-8 bytes (what the caption/bio/story/quote docs say)** | **16 384** | **4×** |

**Three conclusions, all traceable:**

1. **The defect is REAL.** `mb_strlen` counts code points, which is wrong under *every*
   documented unit. 4096 astral emoji pass our gate and are rejected server-side. Unchanged.
2. **The magnitude in the brief is wrong** — 4×, not 2×, for every cap whose doc says UTF-8.
   Under-reporting the overshoot does not change the verdict, but it changes what a regression
   test should assert, and it changes the correct fix.
3. **The fix is not one function.** There are **two different units in the same send**, and the
   docs are unambiguous that they differ: measure the **cap** in UTF-8 bytes (`strlen()` on a
   validated-UTF-8 string), and measure **entity `offset`/`length`** in UTF-16 code units
   (`core-entities.md:86-91`). A single `mb_strlen`-replacement cannot be correct for both.
   `src/Core/**` and `src/Teleframe/Handler/**` are strictly zero-regex, so the UTF-16 count must
   come from `mb_convert_encoding($s, 'UTF-16LE', 'UTF-8')` + byte-length÷2 — which is the exact
   method `core-entities.md:86` names (*"converting the text to UTF-16, and then taking the byte
   length divided by 2"*) — or the `0b11110` byte scan. No `preg_*` required.

**And the unit of the *message* cap specifically is a documentation hole.** `message_length_max`
is the single most important number for a messaging client and the one number `appConfig` does
not carry — and its only description is a bare `int` in a constructor signature. **UNSOURCED:**
what unit `message_length_max` counts. I am not filling that from memory. It is a real finding,
not a failure of this round.

---

## 5. IS `appConfig` REACHABLE AT RUNTIME, AND WHEN?

**DOCUMENTED, and yes.** `help.getAppConfig` is a plain MTProto method returning a JSON blob,
called on demand with a `hash` cursor and refreshed on `updateConfig`
(`core-config.md:614-641`). Four properties follow, and they are exactly what a library needs:

| Question | Answer | Status | Source |
| --- | --- | --- | --- |
| Does it exist as an RPC? | `help.getAppConfig#61e3f854` | DOCUMENTED | `core-config.md:623` |
| Does it need a round-trip? | Yes, on demand; `hash:0` first | DOCUMENTED | `core-config.md:630` |
| Does it need a reconnect when limits change? | **No** — `updateConfig` mandates a refresh | DOCUMENTED | `core-config.md:636-637` |
| Can limits change mid-session? | **Yes**, by `updateConfig`; `appConfigNotModified` suppresses unchanged refetches | DOCUMENTED | `core-config.md:632-634` |
| What if the key is missing or the call errors? | Use Telegram's published default for that key | DOCUMENTED, verbatim | `core-config.md:643-647` |
| **Does it require an auth key?** | **NOT STATED.** The call can "return an RPC error", which implies it is not unconditional — but auth requirements for `help.getAppConfig` are not documented in any capture. | **UNSOURCED** | — |
| **Does a bot account get it, and do the Premium-differentiated values apply to a bot?** | **NOT STATED.** Page describes appConfig as *"client-specific"* and *"useful for graphical Telegram clients"* (`core-config.md:628-631`). Whether a bot session receives `*_premium` values is undocumented. | **UNSOURCED** | — |

**The measured negative that matters most for this package:** grepping
`.firecrawl/bot-features.md`, `.firecrawl/core-bot-faq.md` and `.firecrawl/botapi.md` for
`appConfig` / `getAppConfig` / `getConfig` returns **zero hits across all three**. **A Bot API
client has no documented route to `appConfig` at all.** So for a `file_upload_bot` /
`send_rate` code path, a config read is not merely unnecessary — it is **impossible**. This
independently justifies HARDCODE-OK on rows 3, 4, 6, 7: the limits are absent from `appConfig`
*and* from the surface a Bot API client can reach, so no design removes the constant.

**INFERRED conclusion.** `appConfig` is reachable at runtime by an **MTProto** client on demand
with a cheap `NotModified` short-circuit and an explicit `updateConfig` refresh trigger, and
Telegram has published both the key set and the mandatory fallback values, so a library can read
every limit Telegram publishes there with **zero** hardcoded numbers of its own. It is **not**
reachable for Bot API clients, is **not** documented as auth-optional, and is **not** the source
for `message_length_max`, album size, or any send-rate cap. Three tiers, not two.

---

## 6. THE FALSIFIABLE RULE A PACKAGE MUST FOLLOW

Five parts. Each is falsifiable — stated so a single test can kill it.

> **R1 — A cap is read from the object that documents it, never invented.**
> For each limit, use this precedence: the runtime value from the config object whose page names
> it (`help.Config` for `message_length_max`; `help.getAppConfig` for `caption_length_limit_*`,
> `about_length_limit_*`, `message_animated_emoji_max`, `upload_max_fileparts_*`) → else
> **Telegram's own published default for that exact key** (`core-config.md:648-1087`) → else a
> number the package declares as an engineering heuristic, loudly, never as a Telegram limit.
> A literal written into the package is a defect unless §6/R3 exempts it.
> *Falsifier:* grep the source for a limit literal that has no appConfig/default citation.

> **R2 — Measure each length in the unit its own documentation names. Two units, not one.**
> Cap fields documented "UTF-8 length" → UTF-8 **bytes**. Entity `offset`/`length` →
> **UTF-16 code units** (`core-entities.md:78`). Never code points. Where the unit is
> undocumented (e.g. `message_length_max`), the package must say so rather than pick silently.
> *Falsifier:* one string of 4096 astral emoji must **fail** the gate; it is 16384 UTF-8 bytes
> and 8192 UTF-16 units, and a code-point count reports 4096. Rejecting at 4096 fails both units
> correctly; accepting is impossible to defend.

> **R3 — Hardcoding is legitimate only for the API-constants tier, and must be labelled as such.**
> Album size (10), hosted-Bot-API upload (50 MB) and send rates are documented by Telegram as
> **not** returned by `help.getAppConfig`/`help.getConfig` (`core-config.md:500-510`). A hardcode
> there is correct **if and only if** it cites that carve-out. A hardcode with no citation is
> indistinguishable from a stale number and is what §3/R1 exists to prevent.
> *Falsifier:* any hardcoded limit that has no cited source and no documented reason it cannot be
> read.

> **R4 — Prefer the config read for arithmetic, not just for the literal.**
> Upload size is not a field; it is `upload_max_fileparts_*` × `524288` (`core-config.md:1488-1497`).
> Carrying the *multiplier* and hardcoding the operand is the same defect one level down.
> *Falsifier:* a package asserting 2 GiB / 4 GiB without reading `upload_max_fileparts_*`.

> **R5 — Read fresh on `updateConfig`; never cache a cap for the life of the process.**
> Telegram mandates manual refresh on `updateConfig` (`core-config.md:636-637`) and returns
> `appConfigNotModified` on a matching `hash`. A cap cached across a config change is a
> correctness bug, not a performance win — and the `hash` cursor makes the re-check nearly free.
> *Falsifier:* a `help.getAppConfig` call site that ignores `updateConfig`.

**What §6 does not settle, and must not be papered over:** the unit of `message_length_max` is
**UNSOURCED**, `topic_budget` (row 8, 60 msg/h) is **UNSOURCED**, and whether `appConfig` is
readable from a bot session is **UNSOURCED**. Three named holes, no memory-filled gaps. Resolving
them needs `https://core.telegram.org/api/forum` (forum slow-mode / topic budget) and a live
`help.getConfig` dump from a real account — which needs credentials and is therefore a live gate,
opt-in, never CI (`AGENTS.md`, "Live gates that need real credentials are opt-in and never part
of CI").
