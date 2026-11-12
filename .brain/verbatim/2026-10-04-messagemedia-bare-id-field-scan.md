You are a Level L2 narrow-check agent in /home/me/Documents/projects/teleframe. You own ONE deliverable: a field-level scan report. You must NOT edit, create, or delete ANY file in the repository. Read-only work only. You may nest further (depth cap L5) but a nested agent must also be read-only.

## Goal
Determine, from the committed TL schema source, exactly which of the 19 `messageMedia*` constructors carry a bare `id` field (a field literally named `id`), and which do not.

## Source of truth
`/home/me/Documents/projects/teleframe/src/Schema/schema/sources/api_full.tl`

The 19 constructors are the lines starting with `messageMedia` at column 0 (lines 124 through 142 in the current file). Do NOT hand-edit any file under `src/Schema/` — read only.

## Method required
Parse each constructor definition by its field list, i.e. everything after the constructor's `#<hash>` token and before ` = MessageMedia;`. Then enumerate EVERY field name in each constructor (strip the `:type` and any `flags.N?` suffix) and report the full field-name list per constructor.

Be rigorous about what counts. These MUST be reported DISTINCTLY from a bare `id`:
- `user_id:long` — contains "id" but is named `user_id`, not `id`
- `venue_id:string` — named `venue_id`
- `receipt_msg_id:flags.2?int` — named `receipt_msg_id`
- `channel_id:long` — named `channel_id`
- `launch_msg_id:int` — named `launch_msg_id`
- `game_outcome`, `game`, etc.

The question is only about a field whose name is EXACTLY `id`.

Use a real command, not eyeballing. A shell loop over the grep output is fine. Every command must be bounded: `timeout -k 5 <secs> <cmd>` with the seconds immediately after the flags. Do not print more than you need.

## Also verify
1. `grep -c '^messageMedia'` returns 19 — report the exact number.
2. `grep -c '^messageMedia#'` — report the exact number (it is expected to be 0, because every constructor's name has a suffix before the `#`, e.g. `messageMediaPhoto#...`). State plainly why it is 0.
3. Confirm that the constructor at the line holding the bare `id` is `messageMediaStory`, and quote that line verbatim.
4. Confirm from `api_full.tl` what the enclosing `message` constructor declares for its media field: find the `message` constructor (around line 121) and report whether it declares exactly one `media` field, with the verbatim line.

## Constraints
- Read-only. No edits anywhere. No writes anywhere. Not even a scratch file inside the repo — if you truly need a temp file use /tmp.
- Never print a session value, an `access_hash` value, an API hash credential, or a DB password. (Note: TL constructor hashes like `messageMediaPhoto#e216eb63` are schema identifiers from a committed public schema file, not credentials — you may quote the schema line you were asked about, but keep any output focused on the field analysis.)
- Do not contact Telegram, do not read `.env`, do not run artisan commands.

## Return format (this is the whole deliverable)
1. Total constructor count, and the exact output of both `grep -c` commands with the reason for the second.
2. A table: constructor name -> full list of field names (bare names only, no types).
3. The definitive list of constructors carrying a field named exactly `id`, and the verbatim TL line for each.
4. The verbatim `message` constructor line(s) showing its media field(s), and your count of how many media fields it declares.
Be concise and factual. Report numbers you actually measured.

**1. Counts**

- `grep -c '^messageMedia'` → **19**
- `grep -c '^messageMedia#'` → **0** (exit 1, no matches). Reason: every constructor in this file carries a type suffix before the hash token — `messageMediaPhoto#…`, `messageMediaGeo#…`, etc. — so no line begins with the literal prefix `messageMedia#`.

**2. Field names per constructor** (`flags` shown where the TL declares the `flags:#` pseudo-field; it is not a bare `id` candidate but is real syntax)

| Constructor | Fields |
|---|---|
| messageMediaEmpty | (none) |
| messageMediaPhoto | flags, spoiler, live_photo, photo, ttl_seconds, video |
| messageMediaGeo | geo |
| messageMediaContact | phone_number, first_name, last_name, vcard, user_id |
| messageMediaUnsupported | (none) |
| messageMediaDocument | flags, nopremium, spoiler, video, round, voice, document, alt_documents, video_cover, video_timestamp, ttl_seconds |
| messageMediaWebPage | flags, force_large_media, force_small_media, manual, safe, webpage |
| messageMediaVenue | geo, title, address, provider, venue_id, venue_type |
| messageMediaGame | game |
| messageMediaInvoice | flags, shipping_address_requested, test, title, description, photo, receipt_msg_id, currency, total_amount, start_param, extended_media |
| messageMediaGeoLive | flags, geo, heading, period, proximity_notification_radius |
| messageMediaPoll | flags, poll, results, attached_media |
| messageMediaDice | flags, value, emoticon, game_outcome |
| messageMediaStory | flags, via_mention, peer, **id**, story |
| messageMediaGiveaway | flags, only_new_subscribers, winners_are_visible, channels, countries_iso2, prize_description, quantity, months, stars, until_date |
| messageMediaGiveawayResults | flags, only_new_subscribers, refunded, channel_id, additional_peers_count, launch_msg_id, winners_count, unclaimed_count, winners, months, stars, prize_description, until_date |
| messageMediaPaidMedia | stars_amount, extended_media |
| messageMediaToDo | flags, todo, completions |
| messageMediaVideoStream | flags, rtmp_stream, call |

**3. Constructors with a field named exactly `id` — exactly one:**

```
messageMediaStory#68cb6283 flags:# via_mention:flags.1?true peer:Peer id:int story:flags.0?StoryItem = MessageMedia;
```

Near-miss names that are NOT `id`: `user_id` (messageMediaContact), `venue_id` (messageMediaVenue), `receipt_msg_id` (messageMediaInvoice), `channel_id` and `launch_msg_id` (messageMediaGiveawayResults).

**4. `message` constructor media field**

Verbatim (line 121, media-relevant portion):

```
message#7600b9d3 flags:# out:flags.1?true mentioned:flags.4?true media_unread:flags.5?true silent:flags.13?true post:flags.14?true from_scheduled:flags.18?true legacy:flags.19?true edit_hide:flags.21?true invert_media:flags.27?true ... media:flags.9?MessageMedia
```

Count of fields named exactly `media`: **1** — `media:flags.9?MessageMedia`. The two other hits (`media_unread:flags.5?true`, `invert_media:flags.27?true`) are distinct flag fields, not `media`.
