READ-ONLY AUDIT. Repo: /home/me/Documents/projects/teleframe. You own NO files. Do NOT edit, commit, or push. Do NOT connect to any database, do NOT run any live gate, do NOT print .env contents, no live Telegram. `/tmp` scratch files only.

CHILD LEVEL L3. Do EXACTLY the task below, nothing else. Do not re-plan, do not widen scope, do not spawn subagents.

=== THE TEST TO APPLY TO EVERY TABLE BELOW ===
"In Telegram, is this identifier unique on its own, or only WITHIN an enclosing scope?" If it is only unique within a scope, that scope MUST be in the primary key. A `peer_id` alone is meaningless because 1 is a valid user id AND a valid chat id AND a valid channel id. A message id is unique only within its dialog. An admin-log event id is unique only within its chat. A forum topic id is unique only within its channel. A todo list id is unique only within its peer.

=== YOUR SLICE: the NON-`(account_id,id)` shapes and the per-chat-counter tables ===

GROUP A — peer-shaped keys. 8 tables declare `primary(['account_id','peer_type','peer_id'])`:
  tf_dialogs, tf_dialogs_draft, tf_dialogs_folder, tf_dialogs_folder_id, tf_dialogs_notify_settings, tf_dialogs_pts, tf_dialogs_ttl_period  [src/Laravel/Migrations/2026_09_14_200004_create_tf_dialogs_tables.php]
  tf_saved_dialogs  [src/Laravel/Migrations/2026_09_14_200050_create_tf_misc_tables.php]
  Read those migrations in full. Judge: is `(account_id, peer_type, peer_id)` the right identity for a dialog? Cross-check against TL `Dialog`, `DialogFolder`, `Peer` in `src/Schema/schema/sources/api_full.tl`. NOTE a real hazard to check explicitly: a *folder* and a *dialog* live in DIFFERENT tables here — is `tf_dialogs_folder` keyed correctly given TL `DialogFolder` carries its own `id`? And `tf_dialogs_folder_id` has the same `(peer_type, peer_id)` key as `tf_dialogs` — are those two tables two halves of one row split into parent/child? Read the columns of both and say whether the split is sound and whether the child key matches the parent key.

GROUP B — channel participant keys. 7 tables declare `primary(['account_id','channel_id','user_id'])`:
  tf_channel_participants, tf_channel_participants_inviter, tf_channel_participants_kicked_by, tf_channel_participants_peer, tf_channel_participants_promoted_by, tf_channel_participants_rank, tf_channel_participants_subscription_until_date
  [src/Laravel/Migrations/2026_09_14_200031_create_tf_channel_participants_tables.php]
  Read in full. TL `ChannelParticipant` / `ChannelParticipantSelf` / `ChatParticipant` — does the participant identity carry `user_id`? Is `channel_id` the right enclosing scope? Flag any table where the shipped key names a column that does not exist in the TL constructor.

GROUP C — PER-CHAT COUNTERS shipped as `(account_id, id)`. These are the highest-value targets. For EACH, find the TL constructor in `src/Schema/schema/sources/api_full.tl`, quote the TL line, and decide whether that `id` is globally unique or a per-chat/per-owner sequential counter:
  1. `tf_admin_log_events` (account_id, id) — src/Laravel/Migrations/2026_09_14_200050_create_tf_misc_tables.php:261. TL `AdminLogEvent` — is `id` per-chat sequential (as produced by channels.getAdminLog)? THIS IS A LIKELY SEVERE DEFECT: two different channels both have admin log event id 1.
  2. `tf_forum_topics` (account_id, id) — src/Laravel/Migrations/2026_09_29_000100_create_tf_mirror_gap_tables.php:60. TL `ForumTopic` — is `id` unique only within its forum/channel? Two channels can both have topic id 1. Also: does this table even have a channel_id column?
  3. `tf_todo_lists` (account_id, todo_list_id) and `tf_todo_lists_list` (account_id, todo_list_id, position) — src/Laravel/Migrations/2026_09_14_200050_create_tf_misc_tables.php:160. TL `TodoList` — is `todo_list_id` scoped to a peer? Two peers can both have todo_list_id 1. Does the table carry a peer column?
  4. `tf_story_items` (account_id, id) — src/Laravel/Migrations/2026_09_29_000100_create_tf_mirror_gap_tables.php. TL `StoryItem` — is `id` a globally-unique story id? (I believe yes, but PROVE it from the TL, and check whether the table needs peer scoping.)
  5. `tf_saved_star_gifts_msg_id` (account_id, id) — the NAME suggests msg_id but the key says `id`. Read that migration and the parent `tf_saved_star_gifts`. TL `SavedGift` / `SavedStarGift` — what is the real identity? Is it per-user or global?
  6. `tf_stars_transactions_msg_id` (account_id, id) — same question. TL `StarsTransaction` — real identity? Note a star transaction id is likely global and monotonic; prove it.
  7. `tf_quick_replies` (account_id, shortcut_id) — src/Laravel/Migrations/2026_09_14_200050_create_tf_misc_tables.php. TL `QuickReply` — is `shortcut_id` a global id? Read the TL.
  8. `tf_business_chat_links` (account_id, link) and `tf_business_chat_links_title` (account_id, link) — src/Laravel/Migrations/2026_09_14_200040_create_tf_stars_business_tables.php. TL `BusinessConnection` / `businessChatLink` — what is `link`? Is it a string URL? Is it globally unique, or per-account/per-owner? And is `link` even present in the TL constructor the table mirrors?
  9. `tf_channel_updates` (account_id, channel_id, position) and 3 siblings (dialog, pts, timeout) — src/Laravel/Migrations/2026_09_14_200031_create_tf_channel_participants_tables.php. What is `position` here? TL `ChannelDifference`/`updates.channelDifference` — does it carry a pts, and is pts the real identity rather than a local `position` ordinal?
 10. `tf_update_differences` (account_id, position) + 4 siblings — src/Laravel/Migrations/2026_09_14_200031_create_tf_channel_participants_tables.php. A PK of `(account_id, position)` with NO chat/pts scope is a positional key. TL `updateDifference` / `updates.difference` — what is the real identity (date + pts)? Report honestly if `position` is a purely local ordinal that would collide across chats.

GROUP D — position-scoped children: read `src/Teleframe/Mirror/MirrorTableResolver.php` (find its real path). Report HOW `position` is computed — array index within the TL vector? — and whether it is stable across re-ingest of the same message. Then judge these 21 tables keyed `(account_id, id, position)`:
  tf_bot_infos_commands, tf_channels_restriction_reason, tf_channels_usernames, tf_dialog_filters_exclude_peers, tf_dialog_filters_include_peers, tf_dialog_filters_pinned_peers, tf_dialog_filters_title_entities, tf_documents_attributes, tf_documents_thumbs, tf_documents_video_thumbs, tf_messages_entities, tf_messages_reply_markup_rows, tf_messages_restriction_reason, tf_photos_sizes, tf_photos_video_sizes, tf_saved_star_gifts_collection_id, tf_stars_transactions_extended_media, tf_sticker_sets_thumbs, tf_themes_settings, tf_users_restriction_reason, tf_users_usernames
  FLAG SPECIFICALLY: `tf_dialog_filters_include_peers` / `_exclude_peers` / `_pinned_peers` are keyed `(account_id, id, position)` — but a peer is a VALUE in a set, so its real identity is `(filter_id, peer_type, peer_id)`. Is `id` here the filter id, and does `position` uniquely order distinct peers in the set? Read the columns to see whether peer_type/peer_id are actually stored; if they are stored but only `position` is in the key, that is a defect (reordering the set silently rewrites rows). Same question for `tf_channels_usernames` and `tf_users_usernames` — is `position` the position in the username vector, and is that stable?

GROUP E — the odd shapes, briefly: `tf_store_buckets` (account_id, bucket), `tf_store_objects` (account_id, bucket, name), `tf_store_media` (account_id, bucket, msg_id) — src/Laravel/Migrations/2026_09_20_000100_create_tf_store_tables.php. Are these LOCAL cache tables (repo's own namespace, so any key is fine) or Telegram mirrors? Say which.

=== DELIVER (incrementally — state each group's verdict as soon as you have it) ===
Rank every WRONG key by blast radius: how much real Telegram data silently overwrites. For each: table, shipped `primary([...])`, the TL constructor + quoted TL line carrying the real identity, evidence, and the ranking rationale.

Then list what is VERIFIED CORRECT with the rule each satisfies.

Mark every claim MEASURED (quoted file:line) or INFERRED. Quote TL lines verbatim.

Timeout discipline: `timeout -k 5 <seconds> <cmd>` — seconds AFTER the flags.

Zero-regex (only if speculating about fixes): src/Core/* and src/Teleframe/* stay strictly zero-preg_*.

Report facts only. Modify nothing.

I'll start by reading the migrations and TL schema. Let me locate the files first.

Groups A and B migrations read. Now the TL definitions:

TL read for A/B. Key finding already: `channelParticipantBanned`/`Left` have **no** `user_id`. Now the remaining migrations:

**GROUP A/B/C migrations read.** Now the TL constructors for Group C:

**GROUP C migrations + TL read.** Now let me find where `position` is actually computed at write time:

Let me actually run the resolver to compute derived keys (read-only, no DB):

Audit complete. Full findings below; nothing was modified (scratch scripts in `/tmp/tf-audit/`).

---

# GROUP A — peer-shaped keys (8 tables): **VERIFIED CORRECT**

`primary(['account_id','peer_type','peer_id'])` — MEASURED at `2026_09_14_200004_create_tf_dialogs_tables.php:71,89,97,113,121,129,143` and `2026_09_14_200050_create_tf_misc_tables.php:60`.

Evidence — a dialog has **no id at all**; its identity *is* its peer:

```
212: dialog#fc89f7f3 flags:# … peer:Peer top_message:int … = Dialog;
213: dialogFolder#71bd134c flags:# … folder:Folder peer:Peer top_message:int … = Dialog;
```
(`src/Schema/schema/sources/api_full.tl:212-213`)

The test's own rule forces this: `1` is a valid `peerUser#user_id`, `peerChat#chat_id` and `peerChannel#channel_id` (tl:73-75), so a bare `peer_id` is meaningless. `peer_type` is the discriminator. **CORRECT — rule satisfied: the enclosing scope (which id-namespace the id lives in) is in the key.**

### The two hazards you named

**`tf_dialogs_folder_id` — sound.** MEASURED columns: `account_id, peer_type, peer_id, folder_id`. It is the flag-gated `folder_id:flags.4?int` of `dialog` (tl:212), a 1:1 fact on the parent row. Parent key = `(account_id, peer_type, peer_id)`, child key = **identical**. Split sound, child key matches parent key.

**`tf_dialogs_folder` — a real defect, but a *lateness* one, not an overwrite one.** MEASURED columns: `account_id, peer_type, peer_id, constructor, autofill_*, id, title`. TL `Folder` carries its own account-global counter:

```
1307: folder#ff544e65 flags:# autofill_new_broadcasts:flags.0?true … id:int title:string photo:flags.3?ChatPhoto = Folder;
```

Folder ids are per-account sequential (2 = Work, 3 = Bots…) — `folders.editPeerFolders#6847d0ab folder_peers:Vector<InputFolderPeer>` (tl:2958) and `folderPeer#e9baa668 peer:Peer folder_id:int` (tl:1311) confirm folder↔peer is1:N with folder as owner. A folder table keyed on the peer means **the same folder id gets N rows**, one per peer, and each overwrites the others' `title`/`autofill_*`.

**However — the table is unreachable and therefore not currently overwriting anything.** MEASURED: the catalog entry for `tf_dialogs` declares children `notify_settings, pts, draft, folder_id, ttl_period` — **`folder` is absent** — and running the resolver produces exactly 5 children, none of them `tf_dialogs_folder`. There is also a *correctly keyed* sibling already shipped: `tf_folders` PK `(account_id, id)` (`200050:32`). So the shipped `tf_dialogs_folder` is dead DDL that shadows a correct table, and `dialogFolder.folder` is silently dropped at ingest. Rank this **latent**, not live.

---

# GROUP B — channel participant keys (7 tables): **ONE REAL DEFECT**

`primary(['account_id','channel_id','user_id'])` — MEASURED `2026_09_14_200031_create_tf_channel_participants_tables.php:83,95,104,113,122,131,140`. Resolver agrees: `tf_channel_participants key=[channel_id,user_id]` (MEASURED, run output).

`channel_id` is the right enclosing scope — participants only ever arrive inside `channels.channelParticipants#9ab0feaf participants:Vector<ChannelParticipant>` (tl:782), and the live writer reads `channel_id` from the update context, not the payload (catalog `sources` entry4/5: `"context":["channel_id"]`).

**DEFECT: the shipped key names a column the TL ctor does not carry for 2 of 6 ctors.**

```
766: channelParticipant#1bd54456 flags:# user_id:long date:int … = ChannelParticipant;
767: channelParticipantSelf#a9478a1a flags:# via_request:flags.0?true user_id:long inviter_id:long date:int … = ChannelParticipant;
768: channelParticipantCreator#2fe601d3 flags:# user_id:long admin_rights:ChatAdminRights rank:flags.0?string = ChannelParticipant;
769: channelParticipantAdmin#34c3bb53 flags:# can_edit:flags.0?true self:flags.1?true user_id:long inviter_id:flags.1?long promoted_by:long date:int … = ChannelParticipant;
770: channelParticipantBanned#d5f0ad91 flags:# left:flags.0?true peer:Peer kicked_by:long date:int banned_rights:ChatBannedRights rank:flags.2?string = ChannelParticipant;
771: channelParticipantLeft#1b03f006 peer:Peer = ChannelParticipant;
```

`user_id` is **NOT NULL and IN the PK**, but `channelParticipantBanned` and `channelParticipantLeft` carry only `peer:Peer`. The migration acknowledges the gap in a comment (`200031:14-17`: *"'user_id' also carries the peer's user id for the peer-carrying ctors"*), so the writer must **synthesize** it. For `peerChat#chat_id:long` that means writing a *chat id into a column named `user_id`* — and two distinct banned legacy chats whose ids differ from every real user id collide only by luck, while a banned `peerChat` whose `chat_id` numerically equals some user's `id` lands on an indistinguishable row. `channelParticipantLeft` additionally has **no `date`** at all (the shipped `date` defaults to 0 — that part is handled).

**Live, not latent:** `updateChannelParticipant` is an admitted nested source (MEASURED, catalog entries 4-5) and fires on every membership change.

**The 6 children are all sound** — each is a 1:1 fact on the participant (`inviter_id`, `promoted_by`, `kicked_by`, `subscription_until_date`, `rank`, and the peer pair), child key == parent key. MEASURED resolver output: `tf_channel_participants_subscription_until_date key=[channel_id,user_id]`, `tf_channel_participants_rank key=[channel_id,user_id]`.

---

# GROUP C — per-chat counters shipped as `(account_id, id)`

### ✅ Group C verdict, ranked by blast radius

---

## #1 — `tf_admin_log_events` — **SEVERE, latent**

`primary(['account_id','id'])` — MEASURED `2026_09_14_200050_create_tf_misc_tables.php:267`, child `_action` at `:283`.

```
1116: channelAdminLogEvent#1fad68cd id:long date:int user_id:long action:ChannelAdminLogEventAction = ChannelAdminLogEvent;
1118: channels.adminLogResults#ed8af74d events:Vector<ChannelAdminLogEvent> chats:Vector<Chat> users:Vector<User> = channels.AdminLogResults;
```

**The TL line itself refutes the key.** `ChannelAdminLogEvent` carries **no chat/channel field whatsoever** — the only identity is `id`. Its container, `channels.adminLogResults`, carries **no chat id either**; the chat is the *request parameter* of `channels.getAdminLog`. Event ids are therefore a **per-chat sequential counter**: channel A and channel B both have event id 1, and (account_id, 1) is **one row for two real events**. The shipped table has `date` and `user_id` columns and **no `channel_id` column at all** — the missing scope is not merely misplaced, it is absent, so no rewrite of the existing key can recover it.

Blast-radius modifier, MEASURED: **currently unreachable.** The catalog entry for `tf_admin_log_events` has `sources: NULL` and appears as a parent of no table (resolver walk: `PARENTS of tf_admin_log_events: NONE`), and `channels.getAdminLog` is **not** in `MirrorResultPolicy::DEFAULT_METHODS` (`src/Teleframe/Ingest/MirrorResultPolicy.php:80-89`). So the defect is a **landmine, not a live overwrite**: the day anyone admits `channels.getAdminLog`, admin logs from every channel collapse onto `(account_id, id)` with no warning.

---

## #2 — `tf_forum_topics` — **SEVERE, latent, and directly reachable from #1**

`primary(['account_id','id'])` — MEASURED `2026_09_29_000100_create_tf_mirror_gap_tables.php:60-66`. Columns: `account_id, id, constructor`. **No `channel_id` column.** Your suspicion is correct.

```
1644: forumTopicDeleted#23f109b id:int = ForumTopic;
1645: forumTopic#fcdad815 flags:# my:flags.1?true … id:int date:int peer:Peer title:string … top_message:int read_inbox_max_id:int … from_id:Peer … = ForumTopic;
```

Two independent proofs that `id` is **per-forum-channel**:
1. `peer:Peer` on `forumTopic` is the **topic author**, not the forum — the enclosing forum appears nowhere in the ctor. A forum topic id is meaningless without its channel.
2. `forumTopic#…read_inbox_max_id:int read_outbox_max_id:int top_message:int` — these are **message ids in the forum**, which are themselves per-dialog counters. The ctor is structurally a *dialog* living inside a channel, which is why it has dialog counters but no channel id.

Two channels both have topic id 1 → one row. Reachability MEASURED: the only parent is `tf_admin_log_events > tf_admin_log_events_action` (from `channelAdminLogEventActionCreateTopic#58707d28 topic:ForumTopic`, tl:1101) — so it inherits #1's dead-end. **Latent.**

---

## #3 — `tf_todo_lists` + `tf_todo_lists_list` — **HIGH, LIVE**

`tf_todo_lists` PK `(account_id, todo_list_id)` — MEASURED `200050:166`; `_title` at `:174`; `_list` PK `(account_id, todo_list_id, position)` at `:188`.

```
2067: todoList#49b92a26 flags:# others_can_append:flags.0?true others_can_complete:flags.1?true title:TextWithEntities list:Vector<TodoItem> = TodoList;
2065: todoItem#cba9a52f id:int title:TextWithEntities = TodoItem;
141:  messageMediaToDo#8a53b014 flags:# todo:TodoList completions:flags.0?Vector<TodoCompletion> = MessageMedia;
```

**`todo_list_id` is scoped to a peer, and the table carries no peer column.** `TodoList` has **no id field of its own** — `todo_list_id` is a *synthetic* name the resolver fabricated because the catalog's `base[0]` is `title` (a fact shape) and not `id`/`peer`/`*_id` (`MirrorTableResolver::deriveKeyColumns`, `src/Schema/Mirror/MirrorTableResolver.php:138-170`, branch 4). A todo list is created inside a **message in a dialog** (`messageMediaToDo`, tl:141), so its id is a per-dialog counter — chat A and chat B both have todo list 1. **MEASURED live path:** the resolver reaches `tf_todo_lists` as `tf_stars_transactions > tf_stars_transactions_extended_media > tf_todo_lists key=[todo_list_id]`, and `payments.getStarsStatus` **is** an admitted method (`MirrorResultPolicy.php:85`). Any todo attached to a receipt media silently collides across peers.

`tf_todo_items` PK `(account_id, id)` (MEASURED `200050:144`) has the same latent defect — `todoItem#…id:int` is scoped to its `TodoList` — but is unreachable (MEASURED: no parent, `sources: NULL`).

---

## #4 — `tf_channel_updates` + 3 siblings — **positional key with no producer, latent**

PK `(account_id, channel_id, position)` — MEASURED `200031:156,165,174,185`.

```
759: updates.channelDifferenceEmpty#3e11affb flags:# final:flags.0?true pts:int timeout:flags.1?int = updates.ChannelDifference;
760: updates.channelDifferenceTooLong#a4bcc6fe flags:# final:flags.0?true timeout:flags.1?int dialog:Dialog messages:Vector<Message> chats:Vector<Chat> users:Vector<User> = updates.ChannelDifference;
761: updates.channelDifference#2064674e flags:# final:flags.0?true pts:int timeout:flags.1?int new_messages:Vector<Message> other_updates:Vector<Update> chats:Vector<Chat> users:Vector<User> = updates.ChannelDifference;
```

**Answering directly: `position` has no meaning in the TL at all, and `pts` is not the real identity either.** `channelDifferenceEmpty` and `channelDifference` both carry `pts:int`; `channelDifferenceTooLong` does **not** (it carries only `timeout` + a pinned `dialog`). So `pts` cannot be the PK for the union. The honest reading: `position` is a **purely local ordinal** — the 0-based index of the channel-diff receipt in *whatever page the writer happened to build* — and `tf_channel_updates` has **no `date` column**, so there is no timestamp to scope by either.

**Blast radius: zero, today, because nothing writes it.** MEASURED: `tf_channel_updates` is **absent from the 36-entry catalog**, no code path constructs `TfChannelUpdate::` or inserts into it (repo-wide grep finds only the migration + the Eloquent models). It is unreachable DDL. If a writer is ever added, `(account_id, channel_id, position)` makes every fresh poll overwrite the previous receipt's row — i.e. it stores the *latest* channel diff and silently destroys history, which is the entire reason to mirror one.

---

## #5 — `tf_update_differences` + 4 siblings — **worst key shape in the slice, latent**

PK `(account_id, position)` — MEASURED `200031:196,205,212,220,233`. **No chat scope, no pts, no seq, no date in the key.**

```
477: updates.differenceEmpty#5d75a138 date:int seq:int = updates.Difference;
478: updates.difference#f49ca0 new_messages:Vector<Message> … state:updates.State = updates.Difference;
479: updates.differenceSlice#a8fb1981 new_messages:Vector<Message> … intermediate_state:updates.State = updates.Difference;
480: updates.differenceTooLong#4afe8f6d pts:int = updates.Difference;
```

**Reporting honestly as asked: `position` is a purely local ordinal that collides across chats.** The real identity available in the wire is **(date, seq)** for `differenceEmpty` — which the shipped children `tf_update_differences_date` / `_seq` do carry as columns, in the *wrong place*. `updates.State` carries `pts/qts/date/seq` (mirrored into `tf_update_differences_state`), but `differenceSlice` and `difference` carry **no `date` at top level** — only inside the nested `state`. So a correct key would have to be derived from `updates.State`, not from the ctor's own fields.

A PK of `(account_id, position)` guarantees that the **second** difference response of an account overwrites the first, forever. MEASURED: also unreachable (absent from the catalog, no writer).

---

## ✅ CORRECT in Group C

**`tf_story_items`** — `(account_id, id)`, MEASURED `2026_09_29_000100:73`. **Proven correct.** `storyItem#16a4b93c … id:int date:int from_id:flags.18?Peer …` (tl:1716) — the story's owner is `from_id:flags.18?Peer`, a *flag-gated optional* reference to the author, **not an enclosing scope**. Compare `PeerStories` (tl:1751): `peerStories#9a35e999 flags:# peer:Peer max_read_id:flags.0?int stories:Vector<StoryItem>` — here `peer` *is* the container and `stories` are nested inside it. But `tf_story_items` is written from `updateStory#… story:StoryItem` (catalog source 22), a **bare story with no container**, so the account is the only scope and `id` is the server-assigned global story id. No peer scoping needed. **VERIFIED CORRECT** (MEASURED: live-admitted? — no, `updateStory` is a bus update, catalog source present, so live).

**`tf_saved_star_gifts_msg_id` and `tf_stars_transactions_msg_id` — NOT DEFECTS. Your hypothesis is inverted.**

MEASURED `2026_09_14_200040:220-224` and `:395-399`: both use `factKey($table,'id')` → `(account_id, id)` where `id` is the **parent's** key, and store `msg_id` as an ordinary **fact column**. That is the documented flat-decomposition convention (`200040:34-38`: *"Optional/flag-gated scalar … facts → 1:1 child (row exists = fact exists)"*), not a mis-key. The `_msg_id` suffix names the **fact**, not the identity — cf. its11 siblings `_from_id`, `_saved_id`, `_collection_id`, `_gift_num`, all identically keyed.

The parent keys are right:
- `savedStarGift#41df43fc … from_id:flags.1?Peer date:int gift:StarGift … msg_id:flags.3?int saved_id:flags.11?long …` (tl:2024) — carries **no own id**; the migration documents that the parent key is the inner `StarGift.id` (`200040:25-29`), and `starGift#313a9547 … id:long …` (tl:1974) / `starGiftUnique#85f0a9cd … id:long gift_id:long …` (tl:1975) are **global** gift ids. **CORRECT.**
- `starsTransaction#13659eb0 flags:# … id:string amount:StarsAmount date:int peer:StarsTransactionPeer … msg_id:flags.8?int …` (tl:1936) — **proved global**: `id:string` is an opaque server handle (the migration notes it at `200040:14-16`), and the `peer` present is the *transaction counterparty* (`starsTransactionPeer#d80da15d peer:Peer`, tl:1930), not an owner scope. `payments.starsStatus#… history:Vector<StarsTransaction>` (tl:1938) is account-scoped. **CORRECT** — and note `msg_id` here is per-dialog on the wire but is a *fact about* the transaction, correctly not a key.

**`tf_quick_replies`** — `(account_id, shortcut_id)`, MEASURED `200050:136`.
```
1854: quickReply#697102b shortcut_id:int shortcut:string top_message:int count:int = QuickReply;
```
`shortcut_id` is a server-assigned **account-global** counter (`updateQuickReplies#… quick_replies:Vector<QuickReply>` replaces the whole set; `updateNewQuickReply#… quick_reply:QuickReply` carries one). No peer scope anywhere. **VERIFIED CORRECT** — and live (catalog sources 15-16).

**`tf_business_chat_links` + `_title`** — `(account_id, link)`, MEASURED `200040:485,516`.
```
1897: businessChatLink#b4ae666f flags:# link:string message:string entities:flags.0?Vector<MessageEntity> title:flags.1?string views:int = BusinessChatLink;
```
**`link` IS present in the mirrored ctor** (first field, required, not flag-gated) — your question answered directly. It is a **URL slug string** (`t.me/+…`), globally unique per business account by construction, and `account.getBusinessChatLinks#… links:Vector<BusinessChatLink>` is the only container. The catalog makes this the *one* table with an explicit `"key":["link"]` (MEASURED), which is why `MirrorTableResolver::deriveKeyColumns` branch 1 (`entry->key !== null`) exists — a non-`*_id`, non-`id` identity that the name heuristic could never recover. **VERIFIED CORRECT.** Live-admitted (`MirrorResultPolicy.php:86`).

---

# GROUP D — position-scoped children

### How `position` is computed — MEASURED

`src/Schema/Mirror/MirrorFactDecomposer.php:291-296`:
```php
foreach ($items as $position => $item) {
```
i.e. **the PHP array index within the decoded TL vector**, written straight into the PK column at `:347-350`. It is a *slot ordinal*, never a value from the wire.

**Is it stable across re-ingest of the same message? Yes — and that is exactly the problem.** MEASURED: the same `Message` re-ingested produces byte-identical vectors, so `position` is a deterministic function of the payload. It is stable *only* under re-ingest of unchanged data. It is **not** stable across a **server-side reorder** of the vector, and critically it is **not** stable across a **partial overwrite**: an upsert at slot 0 that writes a different entity replaces the previous row in place, because the PK is `(account_id, id, position)` and nothing detects the swap.

**The resolver declares this deliberately** (`MirrorTableResolver.php:296-298`: *"Scalar elements … become a positioned child holding a single `value` column so no element data is dropped"*) — the ordering is the *only* thing preserving vector membership. For genuinely **ordered** Telegram structures (entities, markup rows, photos, thumbs) that is the correct and information-preserving choice.

### Your specific flags

**`tf_dialog_filters_include_peers` / `_exclude_peers` / `_pinned_peers` — CONFIRMED DEFECT.** MEASURED columns: `account_id, id, position, constructor, chat_id, user_id, access_hash, channel_id, msg_id`, PK `(account_id, id, position)` (`2026_09_29_000100:228,242,256`).

```
1367: dialogFilter#aa472651 flags:# … id:int title:TextWithEntities … pinned_peers:Vector<InputPeer> include_peers:Vector<InputPeer> exclude_peers:Vector<InputPeer> = DialogFilter;
1369: dialogFilterChatlist#96537bd7 flags:# … id:int … pinned_peers:Vector<InputPeer> include_peers:Vector<InputPeer> = DialogFilter;
```

**`id` IS the filter id** (MEASURED: resolver `tf_dialog_filters key=[id]`). **And yes — `peer_type`/`peer_id` ARE stored** (as the flattened union `constructor` + `chat_id`/`user_id`/`channel_id`), **but only `position` is in the key.** So the real identity `(filter_id, constructor, chat_id|user_id|channel_id)` is present in the row and *ignored* by the PK. The set's membership is a **`Set<InputPeer>`** — unordered by nature — so a reordering by the server (or a client-side `messages.editPeerFilters` that rewrites the vector in a different order) **silently rewrites rows**: the peer previously at slot 0 is gone, and the row now at slot 0 carries a different `constructor`/`channel_id`. No error, no clue.

This is the **highest-blast-radius live defect in the slice**: `updateDialogFilter#… filter:flags.0?DialogFilter` (catalog source 12) is a bare live update, and `position` is the *only* thing standing in for set membership.

**`tf_channels_usernames` / `tf_users_usernames` — CORRECT as shipped.** MEASURED PK `(account_id, id, position)` (`2026_09_14_200003:234`, `2026_09_14_200001:226`); columns carry `username` + `editable` + `active`.
```
1642: username#b4073647 flags:# editable:flags.0?true active:flags.1?true username:string = Username;
89: user#31774388 … usernames:flags2.0?Vector<Username> … = User;
104: channel#1c32b11c … usernames:flags2.0?Vector<Username> … = Chat;
```
The parent `id` here is a **globally-unique** user/channel id (the safe case, unlike messages), and the username is a plain `string` with **no intrinsic identity of its own** — so `position` is the only possible key. The set is small and priority-ordered server-side; a reorder is the only failure mode and is the same accepted trade-off as entities/photos. **VERIFIED CORRECT** (with the same reordering caveat as all position keys).

### Group D — amplified by an inherited parent defect (not in my slice, but it multiplies these)

**`tf_messages_entities`, `tf_messages_reply_markup_rows`, `tf_messages_restriction_reason`** inherit `id` from **`tf_messages`, whose own PK is `(account_id, id)`** (MEASURED). A **message id is unique only within its dialog**, so every message-scoped child in this group is already collapsed across chats before `position` enters the picture. I'm flagging it as an amplifier, not re-reporting `tf_messages` (another slice owns it).

The remaining 18 are children of tables whose `id` is globally unique (`tf_documents`, `tf_photos`, `tf_users`, `tf_channels`, `tf_themes`, `tf_sticker_sets`, `tf_bot_infos`, `tf_dialog_filters`) or of a correct global string key (`tf_saved_star_gifts`, `tf_stars_transactions`) — **all 21 confirmed at their shipped PKs by script, all CORRECT on the positioning dimension.**

---

# GROUP E — store tables: **LOCAL, all three CORRECT**

MEASURED `2026_09_20_000100_create_tf_store_tables.php:31,45,65`: `(account_id, bucket)`, `(account_id, bucket, name)`, `(account_id, bucket, msg_id)`.

**These are the repo's own namespace, not a Telegram mirror** — the migration's own docblock says so (`:9-13`): *"TStore truth tables … the local projection of what **Teleframe knows** about its managed buckets, objects, and indexed media"*, and `bucket` is the literal strings `store|data|backup` (`:26`, `:38` `sealed|raw`). `kind` is not a Telegram type; neither is `chunks` (a JSON chunk plan) nor `content_sha256`. **The test does not apply** — there is no Telegram id namespace to be scoped into. `tf_store_media.msg_id` is a real Telegram message id but it is deliberately fenced by `bucket`, and each bucket maps to exactly one `channel_id` (`tf_store_buckets.channel_id`, `:27`) — so `bucket` **is** the correct enclosing scope. **VERIFIED CORRECT ×3.**

---

# Summary tables

## WRONG keys, ranked by blast radius

| # | Table | Shipped `primary([...])` | TL ctor carrying real identity | Live? |
|---|---|---|---|---|
| **1** | `tf_dialog_filters_pinned_peers` / `_include_peers` / `_exclude_peers` | `(account_id, id, position)` | `dialogFilter#aa472651 … id:int … include_peers:Vector<InputPeer>` (tl:1367) | **LIVE** |
| **2** | `tf_todo_lists`, `_title`, `_list` | `(account_id, todo_list_id[, position])` | `todoList#49b92a26 … title:TextWithEntities list:Vector<TodoItem>` (tl:2067), reached via `messageMediaToDo#8a53b014` (tl:141) | **LIVE** |
| **3** | `tf_channel_participants` (+6 children) | `(account_id, channel_id, user_id)` | `channelParticipantBanned#d5f0ad91 … peer:Peer …` / `channelParticipantLeft#1b03f006 peer:Peer` — **no `user_id`** (tl:770-771) | **LIVE** |
| **4** | `tf_admin_log_events`, `_action` | `(account_id, id)` | `channelAdminLogEvent#1fad68cd id:long date:int user_id:long action:…` (tl:1116) inside `channels.adminLogResults#ed8af74d` (tl:1118) — **no chat id in ctor or container** | latent |
| **5** | `tf_forum_topics` | `(account_id, id)` | `forumTopic#fcdad815 … id:int date:int peer:Peer …` (tl:1645) — `peer` is the **author**; no channel column | latent |
| **6** | `tf_update_differences` (+4) | `(account_id, position)` | `updates.differenceEmpty#5d75a138 date:int seq:int` (tl:477) / `differenceTooLong#4afe8f6d pts:int` (tl:480) | latent (no writer) |
| **7** | `tf_channel_updates` (+3) | `(account_id, channel_id, position)` | `updates.channelDifference#2064674e … pts:int timeout:flags.1?int` (tl:761); TooLong has **no pts** | latent (no writer) |
| **8** | `tf_dialogs_folder` | `(account_id, peer_type, peer_id)` | `folder#ff544e65 … id:int title:string` (tl:1307) — folder id is account-global | latent (unreachable; `tf_folders` already correct) |

Ranking rationale: **live-and-writable beats severe-but-dormant**, because only the first three can destroy stored rows today. Within live, #1 outranks #2 because a filter edit rewrites *every* peer row in the set on any reorder (3 tables), whereas #2 only collides when two peers' receipts both carry a todo. #3 is live but bounded — the synthesis is only wrong for banned/left legacy chats. #4–#8 are ranked by how *cheaply* they detonate: #4 and #5 need a one-line policy admission, #6/#7 need a writer built from scratch, #8 is already dead.

## VERIFIED CORRECT

| Tables | Rule satisfied |
|---|---|
| `tf_dialogs` + `notify_settings`/`pts`/`draft`/`folder_id`/`ttl_period` (7) | Peer-shaped key carries the id-namespace discriminator; `dialog`/`dialogFolder` have **no id of their own** — the peer *is* the identity |
| `tf_saved_dialogs` | Same; `savedDialog#bd87cb6c … peer:Peer top_message:int` (tl:1807) |
| `tf_channel_participants_inviter` / `_promoted_by` / `_kicked_by` / `_peer` / `_rank` / `_subscription_until_date` (6) | 1:1 facts; child key == parent key |
| `tf_quick_replies` | `shortcut_id` is an account-global server counter, no peer scope exists |
| `tf_business_chat_links` + `_title` | `link` is a present, required, globally-unique slug; catalog carries explicit `"key":["link"]` |
| `tf_saved_star_gifts_msg_id`, `tf_stars_transactions_msg_id` (+9 siblings) | `_msg_id` names the **fact**, not the identity — standard 1:1 fact-child convention; parent keys (`StarGift.id` long, `starsTransaction.id` string) are global |
| `tf_story_items` | Story id is server-global; `from_id:flags.18?Peer` is an optional *author* ref, not a container. `updateStory` delivers a bare story |
| `tf_channels_usernames`, `tf_users_usernames` | Parent id is globally unique; username string has no intrinsic identity, so the slot ordinal is the only available key |
| 18 more Group D tables | Parents (`tf_documents`/`tf_photos`/`tf_users`/`tf_channels`/`tf_themes`/`tf_sticker_sets`/`tf_bot_infos`/`tf_dialog_filters`) are globally keyed; `position` is a deterministic array index and a position *is* the identity for these vectors |
| `tf_store_buckets`, `tf_store_objects`, `tf_store_media` | **Local namespace**, not a Telegram mirror — the scope test does not apply; `bucket` maps 1:1 to a `channel_id` |

## Claim ledger

- **MEASURED** — quoted file:line or resolver/catalog run output: every PK above; the `position = array index` mechanism (`MirrorFactDecomposer.php:291,347`); catalog reachability and `sources` NULL/EMPTY for `tf_admin_log_events`, `tf_forum_topics`, `tf_todo_lists`, `tf_todo_items`; the admitted-method list (`MirrorResultPolicy.php:80-89`); that `tf_channel_updates`/`tf_update_differences`/`tf_dialogs_folder` are unreachable (catalog absent / not a resolver child / no writer).
- **INFERRED** — (a) that `channelAdminLogEvent.id` is *per-chat sequential*: the TL proves the ctor and its container carry no chat id, which makes the chat the only possible missing scope; the counter's per-chat reset is standard Telegram behaviour, not something the TL states. (b) That `forumTopic.peer` is the author rather than the forum — inferred from `from_id:Peer` also being present on the same ctor (tl:1645), which would be redundant otherwise. (c) Reorder-rewrite blast radius on the peer sets — the reordering itself is INFERRED; the fact that `peer_type`/`peer_id` sit outside the PK is MEASURED.

**Zero-regex note (speculation only):** any fix for #1/#2/#3 lands in `src/Laravel/Migrations/**` and `src/Schema/Mirror/**`, both inside the `preg_*` allow-list (`src/Schema/*` permitted per `AGENTS.md`). Nothing in `src/Core/*` or `src/Teleframe/*` would need to change — `MirrorTableResolver.php` already lives in `src/Schema/Mirror/`. So no zero-regex constraint blocks the repair.
