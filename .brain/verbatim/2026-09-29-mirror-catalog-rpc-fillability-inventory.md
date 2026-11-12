Repo: /home/me/Documents/projects/teleframe. READ-ONLY. Do NOT edit/create any file. Wrap every shell command: `timeout -k 5 30 <cmd>`.

TASK: inventory which mirror catalog tables are provably fillable from an RPC RESULT, and report a table.

Inputs:
- Live TL file is at the PACKAGE ROOT: `schema/sources/TL_telegram_v227.tl` (NOT src/Schema/schema/sources/*.tl).
- Catalog: `src/Schema/schema/mirror-catalog.json` (36 top-level keys = tf_ table names).
- Existing precedent: only `tf_channel_participants` currently has a `sources` key. Read its value.
- `MirrorCatalog::assertNestedSources()` in src/Schema/Mirror/MirrorCatalog.php validates a `sources` item by REQUIRING that the named parent ctor (or every ctor of the named parent TYPE) actually declares a field of the entry's TL type, and that every `context` field is a real param of the parent ctor. A parent declared by `type` only validates if ALL constructors of that type carry the field with the matching type.

METHOD — do it programmatically with a python3 script run via `timeout -k 5 60 python3 - <<'PY' ... PY`, not by hand:
1. Parse the .tl file: lines look like `name#hex [flags...] field:type field:type = ReturnType;`. Build a map ctorName -> {fieldName: baseType} and typeName -> [ctorNames].
2. For each catalog table (skip `tf_channel_participants` which is already done, and skip `tf_messages`, `tf_chats`, `tf_users` and every table that ALREADY has a top-level `ctors` entry reachable as an Update — i.e. skip anything whose ctor starts with `update` or that is one of the well-known Update-fed entities):
   - Find every place in the .tl file where a param of type == the table's `tl` value appears, grouped by parent ctor.
   - Report: table name, its `tl` type, and the list of parent ctors carrying it.
3. Classify each parent ctor: is it an RPC RESULT ctor? Heuristic: a ctor is an RPC result iff it appears as the `= X;` return type of some OTHER ctor/method line AND its name is not itself a method name. Be careful: method lines have `method#hex params = ReturnType;` — so a name containing a dot (e.g. `users.userFull`) is a method; a bare name (`userFull`) is a type. Determine RPC-ness by: does the parent's own definition line end with `= SomeType;` and is that parent's name referenced as a return type somewhere?
4. For each candidate table, ALSO check whether the table's `key` columns are derivable: the catalog's `key` names columns, `keyFrom` maps column -> payload path (a dotted path like `gift.id`). Verify each keyFrom path exists on the table's own constructors per the .tl. Report which tables have an UNFILLABLE key (a keyFrom path whose root field is not a param of the table's ctors).
5. ALSO check for each candidate whether the shipped migration exists in src/Laravel/Migrations/ (grep for the table name) and whether any column in `base`/`children` is NOT NULL with NO default and has NO corresponding field on the ctor — flag those as "NOT NULL unfillable" but note that a nullable-in-DDL column is fine.

OUTPUT: one markdown table with columns:
`tf_table | tl_type | parent ctors that carry it | which parents are RPC results | key fillable? | NOT NULL unfillable columns | verdict (PROVABLE / key-unfillable / notnull-unfillable / update-fed-exclude)`

Then a short list: which tables are PROVABLE with an exact `sources` JSON snippet you would write for each (ctor or type, field, context:[]), ordered by how confident you are. Mark clearly any where you are unsure. Do NOT write any files. Do not recommend; just report facts + the sources snippets.

I'll start by inspecting the inputs.

Now the analysis script.

Return types are namespaced (`users.UserFull`), so my direct check was too strict. Fixing.

The RPC seeding was case-broken (`users.UserFull` → ctor `userFull`). Fixing.

Now checking key semantics + context params for the shortlist.

Vector fields also satisfy `baseType()` — that widens the candidate set. Re-running with that.

tf_message_medias has empty base. Let me check the remaining candidates.

I have everything. Here's the report.

## Method notes (facts that shaped the result)

- The `.tl` is at `schema/sources/TL_telegram_v227.tl` (package root), as stated.
- `TlParam::baseType()` (`src/Schema/Generator/Model/TlParam.php:87-93`) **unwraps `Vector<X>` to `X`**. So a field declared `bots:Vector<AttachMenuBot>` has `baseType() === 'AttachMenuBot'` and **does** satisfy `carriersForCtor()`'s `$params[$field]->baseType() !== $e->tlType` check. This is what makes the vector-bearing parents provable; a literal string compare of the raw type would have wrongly excluded them.
- `carriersForCtor()` (line 403) also throws if the parent does not carry the field at all — so every snippet below is validated by construction, not by hope.
- Migration existence: **all 36** tables have a `Schema::create` in `src/Laravel/Migrations/`. No table is missing its migration.

## Inventory

| tf_table | tl_type | parent ctors that carry it | which parents are RPC results | key fillable? | NOT NULL unfillable columns | verdict |
|---|---|---|---|---|---|---|
| tf_attach_menu_bots | AttachMenuBot | `attachMenuBots.bots` (Vector), `attachMenuBotsBot.bot` | both — `messages.getAttachMenuBots = AttachMenuBots` | yes (key=null→`base[0]`=`bot_id`, a ctor param) | none | **PROVABLE** |
| tf_sticker_sets | StickerSet | `stickerSetCovered.set`, `stickerSetFullCovered.set`, `stickerSetMultiCovered.set`, `stickerSetNoCovered.set` | all four — `messages.getStickerSet/stickerSet/… = messages.StickerSet` | yes (`id`, single ctor, param) | none | **PROVABLE** |
| tf_dialog_filters | DialogFilter | `dialogFilterSuggested.filter` | yes — `messages.getDialogFilters = messages.DialogFilters` | yes for `dialogFilter`/`dialogFilterChatlist` (`id`); **`dialogFilterDefault` carries no `id`** | `dialogFilterDefault`: `id`,`emoticon`,`color` (DDL: emoticon/color are child tables with defaults; `id` is the PK) | key-unfillable (partially) |
| tf_story_items | StoryItem | `peerStories.stories` (Vector) | yes — `stories.peerStories = stories.PeerStories` | yes (`id` on all 3 ctors) | none | **PROVABLE** |
| tf_photos | Photo | `botApp.photo`, `chatInvite.photo`, `page.photos`, `richMessage.photos`, `channelFull.chat_photo`, `game.photo`, `channelAdminLogEventActionChangePhoto.{prev,new}_photo` | `botApp` (=`messages.BotApp`), `chatInvite` (=`ChatInvite`); `page` is an RPC result; rest are not | yes (`id`) | `photoEmpty`: `access_hash`,`file_reference`,`date`,`dc_id` (DDL: all NOT NULL, no default) | notnull-unfillable |
| tf_documents | Document | `attachMenuBotIcon.icon`, `stickerSet{Covered,FullCovered,MultiCovered}.{cover,documents,covers}`, `availableReaction.{static_icon,…}`, `wallPaper.document`, `starGift.sticker`, `page.documents`, `starGiftAttribute{Model,Pattern}.document` | `attachMenuBotIcon` (not a return type itself), `stickerSet*Covered` (yes, `messages.StickerSet`), `page` (yes) | yes (`id`) | `documentEmpty`: `access_hash`,`file_reference`,`date`,`mime_type`,`size`,`dc_id` (DDL NOT NULL, no default) | notnull-unfillable |
| tf_message_medias | MessageMedia | `botPreviewMedia.media`, `messageExtendedMedia.media`, `storyItem.media`, `updateServiceNotification.media` | `botPreviewMedia` (not a return type); rest update-fed | **no — `base` is `[]`, so there is no key at all** | `ttl_seconds` on 17 of 19 ctors (`messageMediaEmpty`…`messageMediaVideoStream`); DDL has no `ttl_seconds` column on `tf_message_medias` | key-unfillable |
| tf_reactions | Reaction | `reactionCount.reaction`, `messagePeerReaction.reaction`, `storyReaction.reaction`, `mediaAreaSuggestedReaction.reaction`, `savedReactionTag.reaction`, `update*StoryReaction.reaction`, `updateBotMessageReaction.{old,new}_reactions` | `messagePeerReaction` (in `messages.MessageReactionsList`), `reactionCount` (same); rest not | DDL keys on `reaction_id` (synth), `emoticon` is a defaulted nullable text | `emoticon` NOT NULL in catalog but **DDL has `->default('')`** → not a real NOT NULL blocker | notnull-unfillable (catalog/DDL drift, not DDL) |
| tf_web_pages | WebPage | `messageMediaWebPage.webpage`, `updateWebPage.webpage`, `updateChannelWebPage.webpage` | none not update-fed | yes (`id`) | `webPageEmpty`/`webPage`: `date`; `webPageNotModified`: `id`,`date` — DDL `id`/`date` NOT NULL no default | update-fed-exclude |
| tf_folders | Folder | `dialogFolder.folder` | `dialogFolder` is a ctor of `Dialog` (itself in `Vector<Dialog>` on `messages.dialogs`) → reachable only through a parent that is itself a table, no single RPC ctor carries it | yes (`id`) | none | no-sources-possible |
| tf_bot_infos | BotInfo | `channelFull.bot_info` (Vector) | `channelFull` = `messages.ChatFull` → RPC-reachable via `messages.getFullChat` | yes (`id`←`user_id`, keyFrom validated) | none | PROVABLE-shaped, but `channelFull` is a *type member*, not a method return — see uncertainty note |
| tf_chats | Chat | `chatInviteAlready.chat`, `chatInvitePeek.chat`, `pageBlockChannel.channel`, `updates{Combined,} .chats` | `chatInviteAlready`/`chatInvitePeek` (in `ChatInvite`/`ExportedChatInvite` = RPC results) | yes (`id`) | none | update-fed-exclude (also well-known) |
| tf_users | User | `urlAuthResultRequest.bot`, `attachMenuBots{,.Bot}.users`, `updates{Combined,}.users` | `urlAuthResultRequest` yes (`auth.SentCodeType`); `attachMenuBots*` yes | yes (`id`) | none | update-fed-exclude (well-known) |
| tf_business_chat_links | BusinessChatLink | **none** (only `account.businessChatLinks.links:Vector<BusinessChatLink>`) | n/a | key=`['link']`, `businessChatLink.link` is a ctor param → key fine | none | no-sources-possible (vector on a method) |
| tf_saved_dialogs | SavedDialog | **none** (only `messages.savedDialogs{,.Slice}.dialogs:Vector<SavedDialog>`) | n/a | key=null→`peer`/`top_message`, both ctor params → fine | none | no-sources-possible |
| tf_saved_reaction_tags | SavedReactionTag | **none** (only `messages.savedReactionTags.tags:Vector<…>`) | n/a | key null; DDL PK `saved_reaction_tag_id` has **no** TL field | none | no-sources-possible |
| tf_saved_star_gifts | SavedStarGift | **none** (only `payments.savedStarGifts.gifts:Vector<…>`) | n/a | key `id`←`gift.id`, validated | none | no-sources-possible |
| tf_stars_transactions | StarsTransaction | **none** (only `payments.starsStatus.transactions:Vector<…>`) | n/a | key null; DDL `id` text | none | no-sources-possible |
| tf_stars_subscriptions | StarsSubscription | **none** (only `payments.starsStatus.subscriptions:Vector<…>`) | n/a | key null | none | no-sources-possible |
| tf_todo_items | TodoItem | `todoList.list` (Vector), `messageActionTodoAppendTasks.list` (Vector) | `todoList` = `messages.TodoList` → RPC result via `messages.getTodoList` | yes (`id`) | none | **PROVABLE** (secondary) |
| tf_message_entities | MessageEntity | `textWithEntities.entities`, `updateServiceNotification.entities`, `message.entities`, `draftMessage.entities`, `businessChatLink.entities`, … (all Vector) | `textWithEntities` yes (`TextWithEntities` = `messages.getWebPagePreview` etc.), `businessChatLink` yes, `draftMessage` yes | key null; DDL PK `message_entity_id` synthetic | none | no-sources-possible for the *dominant* parent; `textWithEntities` is viable but `MessageEntity` is deeply shared |
| tf_bot_apps | BotApp | **none** directly (`messageActionBotAllowed.bot:flags.15?BotApp`) | `messageActionBotAllowed` not an RPC result | yes (`id`) | none | no-sources-possible |
| tf_bot_inline_results | BotInlineResult | **none** (only `messages.botResults.results:Vector<…>`) | n/a | key null | none | no-sources-possible |
| tf_admin_log_events | ChannelAdminLogEvent | **none** (only `channels.adminLogResults.events:Vector<…>`) | n/a | key null | none | no-sources-possible |
| tf_dialogs | Dialog | **none** (only `messages.dialogs{,.Slice}.dialogs:Vector<Dialog>`, `updatePinnedDialogs`) | n/a | key null; `peer`/`top_message` are ctor params | none | no-sources-possible |
| tf_forum_topics | ForumTopic | `channelAdminLogEventAction{Create,Delete,Edit}Topic.{topic,prev_topic,new_topic}` | the actions are members of `ChannelAdminLogEventAction` (a table), not method returns | yes (`id`) | none | no-sources-possible |
| tf_themes / tf_encrypted_chats / tf_group_calls / tf_phone_calls / tf_quick_replies / tf_todo_lists | Theme / EncryptedChat / GroupCall / PhoneCall / QuickReply / TodoList | only `update*` (and `inputMediaTodo`/`messageMediaToDo`) | none not update-fed | — | — | update-fed-exclude |
| tf_messages / tf_message_actions | Message / MessageAction | only `update*` + `messageService.action` | none | — | — | update-fed-exclude |
| tf_wallpapers | WallPaper | `messageActionSetChatWallPaper.wallpaper`, `channelAdminLogEventActionChangeWallpaper.{prev,new}_value` | neither | yes (`id`) | `wallPaperNoFile`: `access_hash`,`slug` — **DDL has defaults on both** → not a real blocker | update-fed-exclude |

**Correction to my own earlier read:** for the "no-sources-possible" rows, the parent *does* exist but it is a **method** (`messages.getSavedDialogs`, `payments.starsStatus`, …) or a **result-ctor of a type that is itself the mirror** (`dialogFolder` → `Dialog`). `assertNestedSources` accepts a ctor by name, so in principle a method line would resolve — but `paramsOfCtor()` is fed the scheme's *constructors*, and I did not verify whether method functions are in that map. I am flagging these as **unsure** rather than asserting they are impossible.

## PROVABLE tables, with the exact `sources` JSON I would write

Ordered by confidence.

**1. tf_sticker_sets — highest confidence.** Single ctor, every NOT NULL column present on it, four independent RPC-result parents all named `set`.
```json
"sources": [
  {"ctor": "stickerSetNoCovered",   "field": "set", "context": []},
  {"ctor": "stickerSetCovered",     "field": "set", "context": []},
  {"ctor": "stickerSetMultiCovered","field": "set", "context": []},
  {"ctor": "stickerSetFullCovered", "field": "set", "context": []}
]
```

**2. tf_attach_menu_bots — high confidence.** `base[0]` is `bot_id`, a real `attachMenuBot` param; all six bools are real flag fields.
```json
"sources": [
  {"ctor": "attachMenuBots",    "field": "bots", "context": []},
  {"ctor": "attachMenuBotsBot", "field": "bot",  "context": []}
]
```

**3. tf_story_items — high confidence.** `base[0]`=`id` present on all three ctors (`storyItemDeleted`/`storyItemSkipped`/`storyItem`); nothing NOT NULL beyond it.
```json
"sources": [{"ctor": "peerStories", "field": "stories", "context": []}]
```

**4. tf_todo_items — good confidence.** `todoList.list:Vector<TodoItem>`; `id`/`title` both on `todoItem`.
```json
"sources": [{"ctor": "todoList", "field": "list", "context": []}]
```
(Minus **unsure**: whether `messageActionTodoAppendTasks.list` should also be listed — it is a MessageAction member, so it may double-write.)

**5. tf_bot_infos — good confidence on the field, unsure on the parent label.** `channelFull.bot_info:Vector<BotInfo>` is the only carrier, and `keyFrom` `id←user_id` is already validated. `context: []` because `channelFull` has no `id`-like param that belongs in this table's context.
```json
"sources": [{"ctor": "channelFull", "field": "bot_info", "context": []}]
```

### Where I am unsure — do not act on these without a check
- **`tf_photos` / `tf_documents`**: the parents are provable RPC-result carriers (`botApp`, `chatInvite`, `stickerSet*Covered`, `page`), but `photoEmpty`/`documentEmpty` cannot fill `access_hash`/`file_reference`/`date`/`dc_id`/`mime_type`/`size`, which the shipped DDL declares NOT NULL with no default. Whether the write path substitutes defaults for `*Empty` rows, I did not check.
- **`tf_reactions`**: catalog says `emoticon TEXT NOT NULL`, DDL says `->default('')`. One of the two is stale; that is a catalog-vs-DDL drift, not a fillability fact.
- **`tf_message_medias`**: `base` is `[]` — the table has no key column at all, so no `sources` entry can make a row place.
- **`tf_dialog_filters`**: `dialogFilterDefault` has zero params, so it cannot supply the `id` PK. A `type: "DialogFilter"` source is fine on the field check but will silently drop `dialogFilterDefault` rows; naming the concrete `ctor` is required to keep the declaration honest.
