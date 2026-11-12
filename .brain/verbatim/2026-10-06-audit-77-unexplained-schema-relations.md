You are child level L2 of lane FIDELITY2 in the repo /home/me/Documents/projects/teleframe. Your parent is an L1 lane that owns ONE goal: make a schema-fidelity audit trustworthy. You have exactly ONE narrow task. Do NOT re-plan, do NOT widen scope, do NOT edit any file in the repo. You produce ONE answer.

## CONTEXT: why you exist

A schema-fidelity audit tool (`bin/audit-fidelity.php`) reported 255 UNEXPLAINED relations and recommended DROPPING those constraints. That recommendation turned out to be a total inversion: every one of the 255 was a FAITHFUL copy of Telegram, and the tool was proposing deleting 255 correct constraints in one bulk change. The root cause was that the tool looked for a declaration in the wrong place and consulted the wrong authority first.

The tool has since been repaired. Its current run reports **77 UNEXPLAINED** rows, made up of:
- **52** from check C5 ("relations against the TL, then the catalog")
- **25** from check C7 ("primary key against the wire identity")

**Your job is the audit of the auditor.** Nobody may publish those 77 rows until they have been sampled by hand against the source of truth. This session has now TWICE found a plausible-looking mechanical verdict that was inverted. So:

> Independently spot-check AT LEAST 10 of the remaining UNEXPLAINED rows against the TL by hand, and report how many were wrong. If the rate is non-zero, the check still has a systematic bias — find it.

## THE AUTHORITIES, in this order (it is not negotiable)
1. `schema/sources/TL_telegram_v227.tl` — the specification of record. Types, key shapes, nullability, cardinality are the requirement.
2. Real-world relational database-design fact — the external tie-breaker where the wire shape is not directly storable.
3. Our preference is never an authority.

Repo context that matters:
- The goal being served, verbatim: *"telegram has designed a database based on these data, the only thing we should do is doing the same thing… whatever breaks means we did not implement like the telegram side, our job is not designing it, copying."*
- Verdict vocabulary, three and no fourth: **COPYING-GAP** (we differ from Telegram, no storage reason — a defect), **STORAGE-TRANSLATION** (we differ and you name the real-world database-design fact that REQUIRES it — "it's more convenient" is not a fact), **DELIBERATE** (differs on purpose, reason recorded in the file that does it). If you cannot name the fact, it is a COPYING-GAP.
- A TL `Vector<X>` stored as a child table IS a legitimate STORAGE-TRANSLATION — a relational store has no array type. That is per child FAMILY, not per row.

## THE DATA TO SAMPLE
The current tool output is at `/tmp/fid2-after3.json` (JSON; `findings[]` each has `check`, `verdict`, `table`, `subject`, `telegram`, `ours`, `minimal_move`, `fact`). Read it. Sample AT LEAST 10 UNEXPLAINED rows — prefer a mix across both checks and across different table families, and include any row whose `subject` looks suspicious.

## THE MIGRATIONS ARE THE CONTEXT, NOT THE AUTHORITY
`src/Laravel/Migrations/*.php` — many are hand-written and their docblocks are commentary, not authority. Read them to understand what we did, then judge against the TL. Note: `factKey()` in `2026_09_14_200040_create_tf_stars_business_tables.php` is a helper that declares `string($key, 255)`.

## WHAT "VERDICT WAS RIGHT" MEANS
For each sampled row decide, by hand, against the TL:
- Does Telegram actually nest this / declare this identity? (i.e. is the constraint faithful?)
- OR does Telegram genuinely not declare it (a real COPYING-GAP)?
- OR can you not tell, and why not?

Then say plainly whether the tool's UNEXPLAINED verdict for that row was RIGHT, WRONG, or UNDETERMINABLE — and if it was wrong, whether it was wrong in the DANGEROUS direction (i.e. the tool's `minimal_move` recommends something destructive that is actually wrong). Dangerous-direction errors matter far more than benign ones.

## RULES — these are hard
- **Never edit, create or delete any file in `/home/me/Documents/projects/teleframe/`.** Scratch only in `/tmp/fid2sample/`. Clean up your /tmp when done.
- **Never `git commit`.** Never read `.env`. Never print a session value, a real `access_hash`, or a database password. Never contact Telegram. Never run `teleframe:backfill`, `migrate:fresh`, `teleframe:daemon`, or `teleframe:regenerate`.
- **Every command carries a real timeout**: `timeout -k 5 <secs> <cmd>`, sized to that command's real expected duration. Exit 124 is a NAMED FAILURE you report. An external error (429, quota, dropped stream) is not a stop: retry about every 10 seconds.
- The host is under pressure (`/` was 93-98%, RAM tight). Keep scratch SMALL — do not copy the repo anywhere.
- **Never hand-write a verdict.** Every verdict must cite the TL line you read. Quote the actual TL text.

## REPORT BACK (this exact structure)
1. A table of the sampled rows. One row per sample with these columns: table, the tool's verdict, what the TL ACTUALLY says (quote the constructor line), what we do, and RIGHT / WRONG / UNDETERMINABLE — with WRONG marked DANGEROUS or BENIGN.
2. **THE ERROR RATE, stated explicitly as a fraction** (e.g. "3 of 12 wrong = 25%").
3. If the rate is non-zero: name the SYSTEMATIC BIAS, and prove it is systematic rather than incidental by pointing at at least one further row it predicts.
4. If the rate is zero: say so, but ALSO name the check you consider most likely to be wrong next and why.
5. Any row where you could not reach a verdict, and precisely what blocked you.
6. The commands you ran, with exit codes, so each number is reproducible.

Be exact and terse. Quote the TL. Measured facts only. If you cannot measure something, say "NOT MEASURED" — do not estimate.

I'll start by reading the tool output and orienting on the TL source of truth.

Now the decisive structural measurement for the C7 bias:

Cleaned up. Repo untouched by me (`/tmp/fid2sample` was empty when removed; the extra untracked `docs/superpowers/plans/*` + `tests/` entries appeared between my two `git status` calls — another lane is writing concurrently, not me).

# 1. SAMPLED ROWS — 16 of 77 (7 from C5, 9 from C7)

TL is `schema/sources/TL_telegram_v227.tl` (3039 lines) — note the path in the tool's `authorities.tl` field, `src/Schema/sources/…`, **does not exist**; `wc` on it exits 1.

| # | table | tool verdict | what the TL ACTUALLY says (quoted) | what we do | verdict |
|---|---|---|---|---|---|
| 1 | `tf_channel_participants_inviter` | C5 UNEXPLAINED: *"the TL of `tf_channel_participants` (`ChannelParticipant`) declares no nested constructor at ``"* | L767 `channelParticipantSelf#a9478a1a flags:# via_request:flags.0?true user_id:long inviter_id:long date:int subscription_until_date:flags.1?int rank:flags.2?string = ChannelParticipant;` (also L769 `channelParticipantAdmin#34c3bb53 … inviter_id:flags.1?long promoted_by:long …`) | 1:1 child row, PK `(account_id,channel_id,user_id)`, col `inviter_id`, FK→`tf_channel_participants` | **WRONG — BENIGN**. TL declares `inviter_id:long` inside `ChannelParticipant`. `move` = "do NOT drop" |
| 2 | `tf_channels_usernames` | C5 UNEXPLAINED: *"audit holds NO TL type for `tf_channels`"* | L104 `channel#1c32b11c flags:# … usernames:flags2.0?Vector<Username> stories_max_id:flags2.4?RecentStory … = Chat;` | `Vector<Username>` child table, FK `(account_id,id)`→`tf_channels` | **WRONG (label) — BENIGN**. Faithful STORAGE-TRANSLATION; no action needed |
| 3 | `tf_channels_emoji_status` | same | L104 `emoji_status:flags2.9?EmojiStatus` | scalar-ref child row, FK→`tf_channels` | **WRONG (label) — BENIGN** |
| 4 | `tf_bot_infos_description_document` | same (for `tf_bot_infos_description`) | L697 `botInfo#4d8a0299 flags:# has_preview_medias:flags.6?true user_id:flags.0?long description:flags.1?string description_photo:flags.4?Photo description_document:flags.5?Document commands:flags.2?Vector<BotCommand> … = BotInfo;` | `tf_bot_infos_description` = BotInfo (cols `account_id,id,description`); child row FK `(account_id,id)` | **WRONG (label) — BENIGN** |
| 5 | `tf_update_differences_date` | same (for `tf_update_differences`) | L477 `updates.differenceEmpty#5d75a138 date:int seq:int = updates.Difference;` (also L480 `updates.differenceTooLong#4afe8f6d pts:int = updates.Difference;`) | 1:1 child row, col `date`, FK→`tf_update_differences` | **WRONG (label) — BENIGN**. Catalog holds 35 roots, none of them `tf_update_differences`; the TL name is the **dotted** `updates.Difference` |
| 6 | `tf_updates_pts_count` → `tf_updates_pts` | C5 UNEXPLAINED (the one row whose `telegram` field names a resolved TL type) | L334 `updateReadHistoryInbox#9e84bc99 flags:# folder_id:flags.0?int peer:Peer top_msg_id:flags.1?int max_id:int still_unread_count:int pts:int pts_count:int = Update;` — `pts` and `pts_count` are **sibling** fields of `Update`; the TL nests neither inside the other | `tf_updates_pts`(`pts:int`) 1:1 child of `tf_updates`; `tf_updates_pts_count`(`pts_count:int`) 1:1 child **of `tf_updates_pts`** | **WRONG — BENIGN (false negative, but the row is NOT "no action")**. The TL does not declare this edge. I cannot name a database-design fact that *requires* it (`pts_count` could be a sibling 1:1 child of `tf_updates`, exactly as `tf_updates_pts` is). By the stated rule that is a **COPYING-GAP**. This is the one row where the UNEXPLAINED bucket is hiding a real gap |
| 7 | `tf_store_media` → `tf_store_buckets` | C5 UNEXPLAINED | **No TL type exists.** `tf_store_buckets` is an application table (cols `account_id,bucket,kind,channel_id,access_hash,created_at_unix`; `kind: store\|data\|backup`) | FK `(account_id,bucket)`→`tf_store_buckets` | **RIGHT** — the only C5 row where UNEXPLAINED is defensible. Strictly it should be DELIBERATE (the migration does not record "no Telegram counterpart") |
| 8 | `tf_photos_sizes` | C7 UNEXPLAINED: TG identity `[id]`; move = drop `position` | L216 `photo#fb197a65 flags:# has_stickers:flags.0?true id:long access_hash:long file_reference:bytes date:int sizes:Vector<PhotoSize> video_sizes:flags.1?Vector<VideoSize> dc_id:int = Photo;` + L219 `photoSize#75c78e60 type:string w:int h:int size:int = PhotoSize;` — **PhotoSize has no `id`** | PK `(account_id,id,position)`; FK `(account_id,id)`→`tf_photos`, i.e. `id` = **Photo.id (parent)**, `position` = ordinal | **WRONG — DANGEROUS**. TG `[id]` is the *parent's* identity. Following the move collapses s/x/y into one row |
| 9 | `tf_users_usernames` | same shape | L89 `user#31774388 … usernames:flags2.0?Vector<Username> …` + L1642 `username#b4073647 flags:# editable:flags.0?true active:flags.1?true username:string = Username;` — **no `id`** | PK `(account_id,id,position)`; `id` = User.id | **WRONG — DANGEROUS**. Our own docblock, `2026_10_04_000820_add_tf_users_family_foreign_keys.php:60`: *"The extra `position` … is what makes those two relations 1:N, and it stays in the child's key"* |
| 10 | `tf_documents_thumbs` | same shape | L538 `document#8fd4c4d8 flags:# id:long access_hash:long file_reference:bytes date:int mime_type:string size:long thumbs:flags.0?Vector<PhotoSize> video_thumbs:flags.1?Vector<VideoSize> dc_id:int attributes:Vector<DocumentAttribute> = Document;` | PK `(account_id,id,position)`; FK→`tf_documents` | **WRONG — DANGEROUS** |
| 11 | `tf_dialog_filters_include_peers` | same shape | L1367 `dialogFilter#aa472651 flags:# … id:int title:TextWithEntities … pinned_peers:Vector<InputPeer> include_peers:Vector<InputPeer> exclude_peers:Vector<InputPeer> = DialogFilter;` + L12 `inputPeerEmpty#7f3b18ea = InputPeer;` — **InputPeer has no `id`** (discriminators are `chat_id`/`user_id`/`channel_id`) | PK `(account_id,id,position)`; `id` = DialogFilter.id | **WRONG — DANGEROUS**. `[id]` identifies the *filter*, not the peer |
| 12 | `tf_attach_menu_bots_peer_types` | same shape | L1537 `attachMenuBot#d90d8dfe flags:# inactive:flags.0?true has_settings:flags.1?true request_write_access:flags.2?true show_in_attach_menu:flags.3?true show_in_side_menu:flags.4?true side_menu_disclaimer_needed:flags.5?true bot_id:long short_name:string peer_types:flags.3?Vector<AttachMenuPeerType> icons:Vector<AttachMenuBotIcon> = AttachMenuBot;` | PK `(account_id,bot_id,position)`; the **only** payload column is `constructor` | **WRONG — DANGEROUS, worst case in the set**: with5 payload-less ctors, `position` is the *only* thing distinguishing one entry from another |
| 13 | `tf_messages_reply_markup_rows_buttons` | same shape, drops **two** ordinals | L121 `message#7600b9d3 … reply_markup:flags.6?ReplyMarkup …` + L723 `replyInlineMarkup#48a30254 rows:Vector<KeyboardButtonRow> = ReplyMarkup;` + L718 `keyboardButtonRow#77608b83 buttons:Vector<KeyboardButton> = KeyboardButtonRow;` | PK `(account_id,peer_type,peer_id,id,position,parent_position)` | **WRONG — DANGEROUS**. Move removes the ordinal of `rows` **and** of `buttons` |
| 14 | `tf_message_actions_users` | same shape | L145 `messageActionChatCreate#bd47cbad title:string users:Vector<long> = MessageAction;` (also L149 `messageActionChatAddUser#15cefd00 users:Vector<long> = MessageAction;`) | PK `(account_id,peer_type,peer_id,message_action_id,position)`, payload col `value:bigInteger` | **WRONG — DANGEROUS** |
| 15 | `tf_saved_star_gifts_collection_id` | same shape | L2024 `savedStarGift#41df43fc flags:# … saved_id:flags.11?long … collection_id:flags.15?Vector<int> …` | PK `(account_id,id,position)`, payload col `value:int` | **WRONG — DANGEROUS** |
| 16 | `tf_todo_lists_list` | same shape | L2067 `todoList#49b92a26 flags:# others_can_append:flags.0?true others_can_complete:flags.1?true title:TextWithEntities list:Vector<TodoItem> = TodoList;` + L2065 `todoItem#cba9a52f id:int title:TextWithEntities = TodoItem;` | PK `(account_id,todo_list_id,position)`, FK→`tf_todo_lists` | **WRONG — DANGEROUS**. `todo_list_id` is the *list's* id, not the item's |

# 2. ERROR RATE

**15 of 16 wrong = 93.75%.**

- **DANGEROUS: 9** — every C7 sample (rows 8–16). Each `minimal_move` is destructive and wrong.
- **BENIGN: 6** — rows 1–5 (label wrong, "no action" outcome correct) + row 6 (a real COPYING-GAP misfiled as UNEXPLAINED — a false negative).
- **RIGHT: 1** — row 7.

Split by check: C7 **9 of 9 wrong (100%), all dangerous**. C5 **6 of 7 wrong (86%)**, none dangerous.

# 3. THE SYSTEMATIC BIAS

**C7 does not model the vector ordinal. It derives a `Vector<X>` child table's identity from the PARENT's key, then recommends deleting the one column that distinguishes sibling rows.**

The proof that this is systematic and not incidental is structural, and it covers all 25 rows without reading a single TL line:

```
C7 UNEXPLAINED: 25
ours == [account_id] + TGidentity + [position]           : 24
ours == [account_id] + TGidentity + [position,parent_position] : 1
ours == [account_id] + TGidentity                        : 0
any other shape                                          : 0
=> rows whose ONLY excess over the tool-derived identity is VECTOR ORDINAL(S): 25 of 25
```

There is exactly one error mode and it fires on **25 of 25**. The check has no discriminating power: on this input it will report a finding for every `Vector` child table it sees.

The mechanism, and why it is a bias and not a slip: the `minimal_move` text argues about identity columns using exactly one test — *"dropping the tenant column would make the key non-unique across accounts"* — i.e. it reasons only about `account_id`. It has the uniqueness argument in hand and applies it to the tenant column while being structurally blind to the ordinal column, which breaks uniqueness by the identical mechanism. Concretely: `TF tf_photos_sizes` declares **no `id` field at all** (`photoSize#75c78e60 type:string w:int h:int size:int`), so `[id]` cannot be an element identity under any reading — it is `tf_photos.id`, the FK parent key.

**A further row the bias predicts, which I did not sample but which the arithmetic already covers:** `tf_messages_reply_markup_rows` — TG `[peer_type,peer_id,id]` vs ours `[account_id,peer_type,peer_id,id,position]`. L723 `replyInlineMarkup#48a30254 rows:Vector<KeyboardButtonRow>` makes `position` the index into `rows`; without it an inline keyboard with 4 rows stores1. Same verdict, DANGEROUS.

**A second, independent bias (C5, benign but real): the check never reads the TL for these 52 rows.** 51 because the parent is missing from the 35-root catalog (`tf_channels`, `tf_updates`, `tf_update_differences`, `tf_update_routing`, `tf_channel_updates`, `tf_bot_infos_description`, `tf_updates_pts`, `tf_store_buckets`);1 (row 1) because the child-to-TL-type lookup resolved to the **empty string** — it can only ever find *constructor-type* nestings, never *scalar-field* nestings like `inviter_id:long`/`promoted_by:long`. The tool's own remediation on row 1 is self-refuting: it names `ChannelParticipant` as already-resolved while telling you to "establish `tf_channel_participants`'s TL type" — that catalog entry exists (`mirror-catalog.json` → `"tl": "ChannelParticipant"`, `"key": ["channel_id","user_id"]`). The all-52 rows carry a non-destructive `minimal_move` ("do NOT drop"), so this bias inflates the reported deficit without destroying anything.

# 4. NEXT MOST LIKELY TO BE WRONG

Rate is non-zero, so not applicable as stated — but for the queue: **the 16 C7 rows I did not TL-read by hand**. The25-of-25 structural proof covers their shape, but their individual TL parents (`tf_themes_settings`, `tf_star_transactions_extended_media`, `tf_users_restriction_reason`, `tf_dialog_filters_exclude_peers`/`_pinned_peers`/`_title_entities`, `tf_documents_attributes`/`_video_thumbs`, `tf_photos_video_sizes`, `tf_sticker_sets_thumbs`, `tf_bot_infos_commands`, `tf_business_chat_links_entities`, `tf_messages_entities`, `tf_messages_reply_markup_rows`, `tf_messages_restriction_reason`, `tf_attach_menu_bots_icons`) are **NOT MEASURED** by me.

# 5. WHAT I COULD NOT REACH

- **Row 6's FK exists in the executed dial on the tool's word, not on my own probe.** The base migration `2026_09_14_200030:105-116` gives **both** `tf_updates_pts` and `tf_updates_pts_count` `linkChild()` → `tf_updates`. The extra edge `tf_updates_pts_count → tf_updates_pts` appears only in `2026_10_04_000900_…:46` (`| tf_updates_pts | (account_id, seq, position) | 1 | …`) — a **repo-recorded** measurement plus a `grep -oE … | grep -E "→ tf_updates_pts$"` recipe, which I did **not** re-execute against a live dial. Blocked on: I did not build/execute the schema (out of scope for an L2 read-only sample, and the host is at 93% disk).
- **Row 7's strict verdict** (UNEXPLAINED vs DELIBERATE) is blocked on the absence of a recorded reason, not on the TL. `2026_09_20_000100_create_tf_store_tables.php:26` carries `// store|data|backup` — a kind enum, not a "no Telegram counterpart" note.
- **The 3 C5 COPYING-GAP and 2 C3 COPYING-GAP rows** (5 non-UNEXPLAINED findings) were outside the 77 and **NOT MEASURED**.
- **45 C5 UNEXPLAINED rows not sampled: NOT MEASURED.**

# 6. COMMANDS (all `timeout -k 5`, all from `/home/me/Documents/projects/teleframe` unless noted; **no exit 124 occurred, no retry loop was needed**)

| command | exit |
|---|---|
| `mkdir -p /tmp/fid2sample && ls -la /tmp/fid2-after3.json && df -h / && free -m` | 0 |
| `python3 -c "…json.load('/tmp/fid2-after3.json')…"` (counts, per-check dumps, `minimal_move` tallies) | 0 |
| `wc -l bin/audit-fidelity.php src/Schema/sources/TL_telegram_v227.tl` | **1** — path in the tool's `authorities.tl` does not exist |
| `find . -name TL_telegram_v227.tl -not -path '*/vendor/*'` | 0 |
| `git status --short; git log --oneline -3` (before and after) | 0 |
| `rg -n '^channelParticipant\|^channel#' schema/sources/TL_telegram_v227.tl` | 0 |
| `rg -n '^photo#' \| '^user#' \| '^message#' \| '^document#' \| '^stickerSet#' \| …` | 0 |
| `rg -n '^photoSize#' \| '^userName#' …` | 0 |
| `rg -n '^username#' \| '^dialogFilter#' \| '^businessChatLink#' \| '^savedStarGift#' \| '^botCommand#' \| 'attachMenuBot'` | 0 |
| `rg -ni 'difference'` / `rg -n 'updates\.state'` | 0 |
| `rg -n 'ReplyMarkup'` | 0 |
| `rg -n 'replyMarkup\|replyKeyboardButton'` | **1** — no match, wrong casing; real names are `ReplyMarkup` / `keyboardButtonRow` |
| `rg -n 'keyboardButtonRow#' \| '= RestrictionReason;' \| '= InputPeer;'` | 0 |
| `rg -n "Schema::create\('<table>'" -A16 src/Laravel/Migrations/*.php` (13 tables) | 0 |
| `sed -n '1,80p' 2026_09_14_200021_create_tf_photos_tables.php`; `sed -n '1,40p' / '58,110p' / '230,270p' 2026_09_14_200030_…`, `2026_10_04_000900_…`, `sed -n '45,80p' 2026_10_04_000820_…` | 0 |
| `python3 -c "…C7 shape arithmetic…"` (the 25/25 proof) | 0 |
| `rm -rf /tmp/fid2sample` | 0 |

**Bottom line: the 25 C7 rows must not be published, and C7's `minimal_move` must be treated as a defect, not advice. It would delete the ordinal column from 25 `Vector` child tables — collapsing multi-element vectors to one row in each. That is the same inversion as the 255, in a new place: the check looked for the declaration in the wrong place and consulted the wrong authority first.**
