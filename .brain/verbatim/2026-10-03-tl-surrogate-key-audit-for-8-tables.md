READ-ONLY AUDIT. Repo: /home/me/Documents/projects/teleframe. You own NO files. Do NOT edit, commit, or push. Do NOT connect to any database, do NOT run any live gate, do NOT print .env contents, no live Telegram. `/tmp` scratch files only.

CHILD LEVEL L3. You do EXACTLY the narrow task below and nothing else. Do not re-plan, do not widen scope, do not spawn further subagents.

=== TASK ===
Audit the SURROGATE KEYS: 8 tables in this repo declare a primary key on a column (`*_id`) that may not be a real Telegram identifier at all. Your job is to determine, from the TL scheme, whether Telegram actually carries that identifier.

The 8 tables (primary key as shipped, from src/Laravel/Migrations/):
  1. tf_message_entities         -> (account_id, message_entity_id)   [2026_09_29_000100_create_tf_mirror_gap_tables.php:122]
  2. tf_message_actions           -> (account_id, message_action_id)   [same file:150]
  3. tf_message_actions_users     -> (account_id, message_action_id, position)  [same file]
  4. tf_message_medias            -> (account_id, message_media_id)    [same file:132]
  5. tf_message_medias_ttl_seconds-> (account_id, message_media_id)    [same file]
  6. tf_reactions                 -> (account_id, reaction_id)         [same file]
  7. tf_messages_entities         -> (account_id, id, position)        [2026_09_14_200011_create_tf_message_entities_tables.php:22]  (the "old" entities table; note its `position` column)
  8. tf_messages_media            -> (account_id, id)                  [2026_09_14_200012_create_tf_message_medias_tables.php]

Read the TL scheme at `src/Schema/schema/sources/api_full.tl` and find each constructor. Specifically:

- `MessageEntity` — list EVERY constructor (messageEntityBold, messageEntityItalic, messageEntityUrl, messageEntityMention, messageEntityTextUrl, messageEntityPre, ...). State PLAINLY, from the TL definition, whether MessageEntity carries any `id` field. If it does not, then `message_entity_id` is NOT a Telegram identifier — it must be a surrogate the repo invented. Then determine: what IS MessageEntity's real identity? (Look at the fields common to all constructors — I believe type + offset + length, possibly with a per-constructor discriminator. Prove it from the file.)
- `MessageAction` — same question. Does MessageAction have an id? Its constructors are messageActionEmpty, messageActionChatCreate, messageActionChatEditTitle, messageActionChatEditPhoto, messageActionChatDeletePhoto, messageActionChatAddUser, messageActionChatDeleteUser, messageActionChatJoinedByLink, messageActionChannelCreate, messageActionChatMigrateTo, messageActionChannelMigrateFrom, messageActionPinMessage, messageActionHistoryClear, messageActionGameScore, messageActionPayment, messageActionPhoneCall, messageActionScreenshotTaken, messageActionCustomAction, messageActionBotAllowed, messageActionSecureValuesSent, messageActionContactSignUp, messageActionGeoProximityReached, messageActionGroupCall, messageActionSetMessagesTTL, messageActionTopicCreate, messageActionTopicEdit, messageActionSuggestProfilePhoto, messageActionRequestedPeer, messageActionSetChatTheme, messageActionGiftCode, ... Read whatever is actually in the file. Which single TL field is the closest thing to an identity? (`message_id`? `user_id`? nothing?)
- `MessageMedia` — does it carry an id? (I believe messageMediaPhoto has `photo:Photo`, messageMediaDocument has `document:Document`, messageMediaWebPage has `webpage:WebPage`, messageMediaGeo has geo:GeoPoint, messageMediaContact has phone_number/first_name, messageMediaUnsupported, messageMediaVenue, messageMediaGame, messageMediaInvoice has title/description, messageMediaPoll has poll:Poll, messageMediaDice has value.) So what carries identity — the enclosed Photo.id / Document.id / WebPage.id?
- `Reaction` — constructors reactionEmpty, reactionEmoji (emoticon:string), reactionCustomEmoji (document_id:long), reactionPaid. Does Reaction have a global id? How would you key it uniquely?

THEN, for each of the 8 tables, read the matching migration columns in full and read the repo's WRITER to find where `*_id` / `position` is COMPUTED, so you can say whether it is derived from Telegram data or invented:
- `src/Teleframe/Mirror/` — find `MirrorFactWriter`, `MirrorTableResolver`, and any *FactWriter/*Resolver classes. `grep -rn "message_entity_id\|message_action_id\|message_media_id\|reaction_id" src/ tests/`
- Report the exact expression used to compute each surrogate (file:line, quote the code).

CRITICAL QUESTION for #7 and #8: `tf_messages_entities` has a `position` column and PK `(account_id, id, position)`, and `tf_messages_media` has PK `(account_id, id)`. Read `MirrorTableResolver` and report HOW `position` is assigned — is it the array index within the message's entity/media vector? Is it stable across re-ingest of the same message? If position is just a per-vector ordinal, then `(account_id, id, position)` for entities is a defensible real identity ONLY if `id` is the message id; check what `id` is bound to.

=== DELIVER (incrementally: state each table's verdict as soon as you have it, do not hold to the end) ===
For each of the 8 tables:
  - TL constructor(s) and the exact TL line text (quote it) that carries the real identity, or the proof that NO such field exists
  - verdict: is the shipped primary key Telegram's real identity? YES / NO / SYNTHETIC-SURROGATE
  - if wrong: the blast radius — what real Telegram data collides/silently overwrites
  - file:line evidence for every claim

Mark every claim MEASURED (quoted from a file, with file:line) or INFERRED. Quote TL lines verbatim; do not paraphrase the scheme.

Timeout discipline: every command is `timeout -k 5 <seconds> <cmd>`, e.g. `timeout -k 5 20 grep -n "MessageEntity" src/Schema/schema/sources/api_full.tl`. Seconds AFTER the flags.

Zero-regex rule (relevant only if you speculate about fixes): src/Core/* and src/Teleframe/* must stay strictly zero-preg_*.

Report facts only. Do not modify anything.

I'll start by locating the TL scheme and the migrations.

**Table 7 / entities (`message_entity_id`): MEASURED — NO id exists.**25 constructors, every one of them `offset:int length:int` plus optional extras — no `id` field anywhere.

**Table 3 / `message_action_id`: MEASURED — NO id.** 67 constructors, none has an `id:` field. Closest things to identity are per-constructor and inconsistent.

Now the enclosing identity carriers for MessageMedia:

Now the migrations and writers.

Now let me measure the resolver's actual output rather than reason about it.

Now the writer's behaviour with a row whose PK column is absent:

I have everything. Report below.

---

# SURROGATE KEY AUDIT — 8 tables

**All TL quotes below are verbatim from `src/Schema/schema/sources/api_full.tl`.** Every claim is marked MEASURED (quoted/produced by running the repo's own code, with file:line) or INFERRED.

Method note: I ran the repo's own `MirrorCatalog` + `MirrorTableResolver` + `MirrorFactDecomposer` read-only from `/tmp` scripts (no DB, no migrations, no writes). That gave measured rather than inferred answers.

---

## 1. `tf_message_entities` — PK `(account_id, message_entity_id)`

**TL: MessageEntity has NO `id` field. MEASURED.** All 25 constructors (lines 725-749), verbatim:

```
messageEntityUnknown#bb92ba95 offset:int length:int = MessageEntity;
messageEntityMention#fa04579d offset:int length:int = MessageEntity;
messageEntityHashtag#6f635b0d offset:int length:int = MessageEntity;
messageEntityBotCommand#6cef8ac7 offset:int length:int = MessageEntity;
messageEntityUrl#6ed02538 offset:int length:int = MessageEntity;
messageEntityEmail#64e475c2 offset:int length:int = MessageEntity;
messageEntityBold#bd610bc9 offset:int length:int = MessageEntity;
messageEntityItalic#826f8b60 offset:int length:int = MessageEntity;
messageEntityCode#28a20571 offset:int length:int = MessageEntity;
messageEntityPre#73924be0 offset:int length:int language:string = MessageEntity;
messageEntityTextUrl#76a6d327 offset:int length:int url:string = MessageEntity;
messageEntityMentionName#dc7b1140 offset:int length:int user_id:long = MessageEntity;
messageEntityPhone#9b69e34b offset:int length:int = MessageEntity;
messageEntityCashtag#4c4e743f offset:int length:int = MessageEntity;
messageEntityUnderline#9c4e7e8b offset:int length:int = MessageEntity;
messageEntityStrike#bf0693d4 offset:int length:int = MessageEntity;
messageEntityBankCard#761e6af4 offset:int length:int = MessageEntity;
messageEntitySpoiler#32ca960f offset:int length:int = MessageEntity;
messageEntityCustomEmoji#c8cf05f8 offset:int length:int document_id:long = MessageEntity;
messageEntityBlockquote#f1ccaaac flags:# collapsed:flags.0?true offset:int length:int = MessageEntity;
messageEntityFormattedDate#904ac7c7 flags:# … offset:int length:int date:int = MessageEntity;
messageEntityDiffInsert#71777116 offset:int length:int = MessageEntity;
messageEntityDiffReplace#c6c1e5a7 offset:int length:int old_text:string = MessageEntity;
messageEntityDiffDelete#652c1c5 offset:int length:int = MessageEntity;
```

**MessageEntity's real identity: ctor discriminator + `offset` + `length`, scoped to the owning message.** Proven: `offset:int length:int` is present in 25/25 constructors (the only universal pair); the `#<crc32>` literal is the discriminator and is what the repo stores as `constructor`.

**Where `message_entity_id` comes from — MEASURED, INVENTED BY NAME.** `src/Schema/Mirror/MirrorTableResolver.php:168-169`:
```php
$raw = $this->singularizeParentTf($entry->tfName);
return ["{$raw}_id"];
```
Reached because `mirror-catalog.json` `tf_message_entities` has `base: [["offset","INTEGER NOT NULL"],["length","INTEGER NOT NULL"]]` — `base[0]` is `offset`, which is neither `id`, nor `peer`, nor `*_id`, so rule 4 at `MirrorTableResolver.php:131-136` fires ("Any other base[0] → no self-identifying natural key … synthetic `{singular}_id` from the table name"), and `singularizeParentTf` maps `_entities`→`_entity` (`:199`).

**Verdict: SYNTHETIC-SURROGATE.** No Telegram identifier is being carried or lost — Telegram never had one.

**Blast radius: NONE by collision — the table can never receive a row at all.** MEASURED by running the real decomposer:
```
tf_message_entities {"account_id":7,"constructor":"messageEntityBold","offset":0,"length":5}
CLUE tf_message_entities: keying column 'message_entity_id' missing from payload — cannot place the fact
```
And `MirrorFactWriter::placeRow()` (`src/Schema/Mirror/MirrorFactWriter.php:548-553`) refuses to fabricate:
```php
if ($uncovered !== []) {
    return "{$table}: row cannot cover its primary key (".implode(', ', $primary).')'
        …' — row skipped, not stored under a fabricated key';
}
```
So the failure mode is **silent data loss** (fact never stored, clue only), not overwrite. `message_entity_id` has no default (`2026_09_29_000100:124`, bare `bigInteger`) — which is exactly what makes it loud rather than a 0/0 collision. The repo documents this itself at `tests/Ingest/MirrorDeclaredSourcesPlaceRowTest.php:404-406` and `tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php:123-127`.

---

## 2. `tf_message_actions` — PK `(account_id, message_action_id)`

**TL: MessageAction has NO `id` field. MEASURED.** 67 constructors, `api_full.tl:144-210`, none contains `id:`. Representative verbatim:
```
messageActionEmpty#b6aef7b0 = MessageAction;
messageActionChatCreate#bd47cbad title:string users:Vector<long> = MessageAction;
messageActionChatEditTitle#b5a1ce5a title:string = MessageAction;
messageActionPinMessage#94bd38ed = MessageAction;
messageActionHistoryClear#9fbab604 = MessageAction;
messageActionChatDeleteUser#a43f30cc user_id:long = MessageAction;
messageActionPhoneCall#80e11a7f flags:# video:flags.2?true call_id:long reason:flags.0?PhoneCallDiscardReason duration:flags.1?int = MessageAction;
messageActionRequestedPeer#31518e9b button_id:int peers:Vector<Peer> = MessageAction;
```

**Which single TL field is closest to identity? NONE — and there is no uniform candidate.** MEASURED: `message_id` does not exist on MessageAction at all (it lives on the parent `message`/`messageService`, line 122: `… id:int … action:MessageAction …`). `user_id` exists on only 2 of 67; `call_id` on 2 (`messageActionPhoneCall`, `messageActionConferenceCall`); `transaction_id`/`button_id` on a handful. Nothing spans the union.

**What IS MessageAction's real identity? Only the ctor discriminator + the owning `message.id`.** It is a 1:1 field of `messageService` (`api_full.tl:122`, `action:MessageAction`, not a Vector), so its only defensible key is `(account_id, message.id)` — exactly the shape table 8's `tf_messages_service_action` ships.

**Where `message_action_id` comes from — MEASURED, INVENTED BY NAME.** Catalog `tf_message_actions` `base[0]` is `title` → rule 4 → `singularizeParentTf` maps `_actions`→`_action` (`:199`) → `message_action_id`.

**Verdict: SYNTHETIC-SURROGATE.**

**Blast radius: row is never written.** MEASURED:
```
tf_message_actions {"account_id":7,"constructor":"messageActionChatEditTitle","title":"New"}
CLUE tf_message_actions: keying column 'message_action_id' missing from payload — cannot place the fact
```
Compounding this: **the table is unreachable from `tf_messages` altogether.** MEASURED — `mirror-catalog.json` `tf_messages` declares no `action` child (its `children` list has `media`, `reply_markup`, `entities`, `reactions`, … and no `action`), and the only `FK→MessageAction` edge anywhere in the catalog is none. So `tf_messages_service_action` is **also unreachable by the resolver** (see table 8). Both the synthetic parent and the correct 1:1 child are dead; MessageAction data is mirrored nowhere.

---

## 3. `tf_message_actions_users` — PK `(account_id, message_action_id, position)`

Parent of #2, one level down. **MEASURED resolver output:**
```
tf_message_actions  parent=true positioned=false keyColumns=[message_action_id]
  tf_message_actions_users  parent=true positioned=true keyColumns=[message_action_id]
```
`position` is the array index in the `users:Vector<long>` (`api_full.tl:145`) — assigned at `MirrorFactDecomposer.php:291` (`foreach ($items as $position => $item)`) and written at `:347-349` (`if ($column->name === 'position') { $row[$column->name] = $position; }`).

**Verdict: SYNTHETIC-SURROGATE** (both `message_action_id` — same fabricated parent key as #2 — and `position` being an ordinal, not a Telegram id). `value` at `:163` holds the real `long` user id, correctly.

**Blast radius: never written.** It is a child of a parent that never places, so the row dies at the parent. And even if the parent placed, the child PK inherits the un-fillable `message_action_id` (`MirrorFactDecomposer.php:365-371`, parent key travels into child).

---

## 4. `tf_message_medias` — PK `(account_id, message_media_id)`

**TL: MessageMedia has NO `id` field. MEASURED.** `api_full.tl:124-142`, verbatim:
```
messageMediaEmpty#3ded6320 = MessageMedia;
messageMediaPhoto#e216eb63 flags:# spoiler:flags.3?true live_photo:flags.4?true photo:flags.0?Photo ttl_seconds:flags.2?int video:flags.4?Document = MessageMedia;
messageMediaGeo#56e0d474 geo:GeoPoint = MessageMedia;
messageMediaContact#70322949 phone_number:string first_name:string last_name:string vcard:string user_id:long = MessageMedia;
messageMediaUnsupported#9f84f49e = MessageMedia;
messageMediaDocument#52d8ccd9 flags:# … document:flags.0?Document alt_documents:flags.5?Vector<Document> video_cover:flags.9?Photo video_timestamp:flags.10?int ttl_seconds:flags.2?int = MessageMedia;
messageMediaWebPage#ddf10c3b flags:# … webpage:WebPage = MessageMedia;
messageMediaVenue#2ec0533f geo:GeoPoint title:string address:string provider:string venue_id:string venue_type:string = MessageMedia;
messageMediaGame#fdb19008 game:Game = MessageMedia;
messageMediaInvoice#f6a548d3 flags:# … title:string description:string photo:flags.0?WebDocument receipt_msg_id:flags.2?int … = MessageMedia;
messageMediaPoll#773f4e66 flags:# poll:Poll results:PollResults attached_media:flags.0?MessageMedia = MessageMedia;
messageMediaDice#8cbec07 flags:# value:int emoticon:string game_outcome:flags.0?messages.EmojiGameOutcome = MessageMedia;
messageMediaStory#68cb6283 flags:# via_mention:flags.1?true peer:Peer id:int story:flags.0?StoryItem = MessageMedia;
```
Note `messageMediaStory.id:int` (line 137) — that is a **StoryItem** id, not a media id; the repo's own migration already flags this as dropped (`2026_09_14_200012...php:18-19`).

**What carries identity: the enclosed object's id, and it is NOT uniform.** MEASURED:
```
photo#fb197a65 flags:# has_stickers:flags.0?true id:long …        (api_full.tl:216)
document#8fd4c4d8 flags:# id:long …                              (api_full.tl:538)
webPage#e89c45b2 flags:# … id:long url:string …                   (api_full.tl:653)
poll#966e2dbf id:long … (api_full.tl:1269)
photoEmpty#2331b22d id:long / documentEmpty#36f8c871 id:long / webPageEmpty#211a1788 flags:# id:long```
But `messageMediaGeo`→`GeoPoint` has no id (`geoPoint#b2a2f663 flags:# long:double lat:double access_hash:long accuracy_radius:flags.0?int`, `:226`), and `messageMediaVenue` has `venue_id:string` (`:131`) which is a *provider-scoped* string, not a Telegram long. So even the "enclosed id" answer only holds for photo/document/webpage/poll.

**Where `message_media_id` comes from — MEASURED, INVENTED BY NAME, rule 5.** Catalog `tf_message_medias` has `base: []` (empty), so `MirrorTableResolver.php:135-136` applies verbatim: *"Empty base → synthetic `{singular}_id` (tf_message_medias, tf_message_entities — union stores keyed by context, see spec §41)."*

**Verdict: SYNTHETIC-SURROGATE.**

**Blast radius: row is never written.** MEASURED:
```
tf_message_medias {"account_id":7,"constructor":"messageMediaPhoto","spoiler":0,"live_photo":0}
CLUE tf_message_medias: keying column 'message_media_id' missing from payload — cannot place the fact
```
Deeper problem: **the nested real identities are thrown away on the floor.** MEASURED — the decomposed `messageMediaPhoto` row carries only `constructor/spoiler/live_photo`; `Photo.id = 555000111` never reaches the `tf_message_medias` row, because `photo` is declared `FK→Photo` as a *child* (`MirrorCatalog`) and the FK child is skipped when the shared catalog node's own context can't be resolved. Same for `messageMediaWebPage` with `WebPage.id = 424242`. So even a repaired PK on this table would be repairing a table that structurally discards the only real id it had.

---

## 5. `tf_message_medias_ttl_seconds` — PK `(account_id, message_media_id)`

Child of #4, `MirrorTableResolver.php:329` output shows `positioned=false`, `keyColumns=[message_media_id]`. TL source of the value: `messageMediaPhoto#e216eb63 … ttl_seconds:flags.2?int` (`:125`) and `messageMediaDocument#52d8ccd9 … ttl_seconds:flags.2?int` (`:129`).

**Verdict: SYNTHETIC-SURROGATE** — inherits the un-fillable parent key verbatim (`MirrorFactDecomposer.php:365-371`).

**Blast radius: never written.** Same parent-death cascade as #3. Measured resolver shows it appearing 9× as a child of a `tf_message_medias` node that itself never places.

---

## 6. `tf_reactions` — PK `(account_id, reaction_id)`

**TL: Reaction has NO global id. MEASURED.** `api_full.tl:1610-1613`, verbatim — the entire type:
```
reactionEmpty#79f5d419 = Reaction;
reactionEmoji#1b2286b8 emoticon:string = Reaction;
reactionCustomEmoji#8935fc73 document_id:long = Reaction;
reactionPaid#523da4eb = Reaction;
```

**How to key it uniquely — the honest answer: you cannot, standalone.** `reactionCustomEmoji.document_id` is the only Telegram-supplied numeric id and it exists on **1 of 4** constructors. `reactionEmoji.emoticon` is a *string* and is the reaction's identity in Telegram's own model — but the shipped column is `bigInteger` (`2026_09_29_000100:53`), so even the real one could not fit. Correct keys would be `(account_id, emoticon)` for the emoji arm and `(account_id, document_id)` for the custom-emoji arm — i.e. a tagged key, not one column. As shipped, both collapse.

**Where `reaction_id` comes from — MEASURED, INVENTED BY NAME.** Catalog `tf_reactions` `base[0]` is `emoticon`, not `id`/`peer`/`*_id` → rule 4 → `singularizeParentTf` drops the trailing `s` (`:205-207`) → `reaction_id`.

**Verdict: SYNTHETIC-SURROGATE.**

**Blast radius: row is never written — measured, and note the extra data loss on top:**
```
tf_reactions {"account_id":7,"constructor":"reactionEmoji","emoticon":"👍"}
CLUE tf_reactions: keying column 'reaction_id' missing from payload — cannot place the fact

tf_reactions {"account_id":7,"constructor":"reactionCustomEmoji"}
CLUE tf_reactions: keying column 'reaction_id' missing from payload — cannot place the fact
```
The second row shows `reactionCustomEmoji` loses `document_id:998877` entirely — `document_id` is not a catalog column of `tf_reactions`, so the only real Telegram id in that ctor is dropped by the decomposer, not just unkeyed. And the routing is doubly dead: MEASURED, `tf_reactions` appears as a child of `tf_messages_reactions_results` and `tf_messages_reactions_recent_reactions`, but a full `tf_messages` decompose with a populated `reactions` block produced only the `tf_messages_reactions` parent row and **zero** `tf_reactions` rows — because `MirrorFactDecomposer.php:273-275` skips shared catalog nodes (`if ($child->parentTf !== $tfName) { continue; }`).

---

## 7. `tf_messages_entities` — PK `(account_id, id, position)` ← **the one defensible key**

**TL: same as #1 — MessageEntity has no id.** Its identity must be contextual, and the contextual key here IS Telegram's.

**What `id` is bound to: the real Telegram message id.** MEASURED. Catalog `tf_messages` `base[0]` is `["id","INTEGER NOT NULL"]`, and `api_full.tl:121`:
```
message#7600b9d3 flags:# … id:int from_id:flags.8?Peer …
```
`deriveKeyColumns` rule 1 (`MirrorTableResolver.php:152-159`) returns `['id']` — the real field. `entities` is declared `1:N child` in the catalog and TL carries `entities:flags.7?Vector<MessageEntity>` (`api_full.tl:121`), so `resolveVectorFromType` (`:328`) → `unionDecompose(..., positioned: true)` adds the `position` ordinal (`:390-392`).

**MEASURED resolver output:**
```
tf_messages_entities  parent=true positioned=true keyColumns=[id] ctor-col=constructor
```

**MEASURED decomposed rows** — real `id`, real `position`, real payload fields, **zero clues**:
```
tf_messages_entities {"account_id":7,"constructor":"messageEntityBold","id":4242,"position":0,"offset":0,"length":5,…}
tf_messages_entities {"account_id":7,"constructor":"messageEntityTextUrl","id":4242,"position":1,"offset":6,"length":5,"url":"https:\/\/x.test",…}
```

**Is `position` the array index within the entity vector? YES.** MEASURED — `MirrorFactDecomposer.php:291` `foreach ($items as $position => $item)` after `$items = $this->vectorItems($value)` (`:299`, which `array_values()` the list, re-basing it to 0..n-1); written at `:347-349`.

**Is it stable across re-ingest of the same message? Almost certainly yes — INFERRED.** Reasoning: Telegram emits `entities` sorted ascending by `offset` (this is the long-standing Bot API / MTProto convention), so the same message re-fetched yields the same vector in the same order, so index *i* is the same entity. Two caveats I cannot settle from this repo alone: (a) the TL file does **not** state any ordering guarantee — `Vector<MessageEntity>` is an unordered collection at the protocol level, so this is a convention dependency, not a schema guarantee; (b) an **edited** message whose entity vector changes length shifts every index ≥ the insertion point, so re-ingest of an edit rewrites rows at those positions rather than failing. Neither is corruption under `updateOrInsert` (same PK → in-place update), but it does mean the PK encodes *order*, not identity: two distinct entities with identical `constructor+offset+length` in one message would still be distinguishable by position, so the key is at worst redundant, never colliding.

**Verdict: YES — this is Telegram's real identity (context-composed), not a surrogate.** `(account_id, message.id, ordinal-in-message.entities)` is a correct, complete key.

**One adjacent defect I measured while answering the `position` question** (flagging, not fixing — outside my scope to change): the resolver emits `position` as `TinyInt` (`MirrorTableResolver.php:391`, `new MirrorColumn('position', MirrorColumnType::TinyInt)` → `TINYINT` per `Ddl/MirrorColumnType.php:23`), while the hand-authored migration declares `integer('position')` (`2026_09_14_200011_create_tf_message_entities_tables.php:25`). Signed `TINYINT` tops out at 127, so a message with >127 entities overflows. `tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php` compares key column **names** only (`:510-511`), not types, so no gate catches this drift.

---

## 8. `tf_messages_media` — PK `(account_id, id)`

**TL: MessageMedia has no id** (verbatim block in §4 above, `api_full.tl:124-142`).

**What `id` is bound to: the real Telegram message id. MEASURED.** Catalog `tf_messages` `base[0]` = `["id","INTEGER NOT NULL"]` → rule 1 → `['id']`, the real `message.id:int`. And TL carries media as a **1:1 field, not a Vector**: `media:flags.9?MessageMedia` (`api_full.tl:121`). Catalog declares `["media","FK→MessageMedia"]`, so it resolves as a non-positioned 1:1 child.

**Verdict on the key itself: YES — correct.** For a 1:1 union child, `(account_id, message.id)` *is* the real identity; there is nothing else it could be.

**But the table is DEAD — it can never receive a row. MEASURED:**
```
tf_messages_media          *** UNREACHABLE — resolver never emits this name ***
tf_messages_service_action *** UNREACHABLE — resolver never emits this name ***
```
Across `resolveAll()` over all 36 catalog tables the resolver emits **401** distinct table names, and neither of these is among them. The resolver instead routes `MessageMedia` to the catalog parent **`tf_message_medias`** — the synthetic-key table from §4 — and skips it at `MirrorFactDecomposer.php:273-275` because its `parentTf` is its own name, not `tf_messages`.

The same is true of `tf_messages_service_action` (`2026_09_14_200012:89-194`, PK `(account_id, id)` — correct key, same 1:1 reasoning) because the catalog declares no `action` child on `tf_messages`.

**Blast radius: the correctly-keyed tables are inert and the wrongly-keyed ones are unplaceable — so every message's media and every service-message's action is mirrored nowhere.** This is the single worst finding in the set: the DDL that *is* right is unreachable, and the DDL the writer actually reaches is unkeyable. Note the migration's own docblock anticipated exactly this hazard for one sibling table and got it right — `2026_09_14_200012_create_tf_message_medias_tables.php:18-19`: *"messageMediaStory.id collides with the parent FK column id (plain-name collision under the flat path) → dropped, documented defer."*

---

## Summary

| # | Table | Shipped PK | TL carries an id? | Verdict | Places? |
|---|---|---|---|---|---|
| 1 | `tf_message_entities` | `(account_id, message_entity_id)` | **NO** — 25/25 ctors are `offset+length` | SYNTHETIC-SURROGATE | never — clue, row skipped |
| 2 | `tf_message_actions` | `(account_id, message_action_id)` | **NO** — 0/67 ctors have `id` | SYNTHETIC-SURROGATE | never + unreachable from `tf_messages` |
| 3 | `tf_message_actions_users` | `(account_id, message_action_id, position)` | **NO** | SYNTHETIC-SURROGATE | never (parent dies) |
| 4 | `tf_message_medias` | `(account_id, message_media_id)` | **NO** — enclosed `Photo.id`/`Document.id`/`WebPage.id` only, 4 of 19 | SYNTHETIC-SURROGATE | never |
| 5 | `tf_message_medias_ttl_seconds` | `(account_id, message_media_id)` | **NO** | SYNTHETIC-SURROGATE | never (parent dies) |
| 6 | `tf_reactions` | `(account_id, reaction_id)` | **NO** — `document_id` on 1 of 4 only | SYNTHETIC-SURROGATE | never |
| 7 | `tf_messages_entities` | `(account_id, id, position)` | id = real `message.id:int` | **YES — real identity** | **yes,0 clues** |
| 8 | `tf_messages_media` | `(account_id, id)` | id = real `message.id:int` | **YES — real identity** | **never — table unreachable** |

**The headline, which the per-table framing hides:** no table here has a key that *silently collides*. `MirrorFactWriter::placeRow()` (`src/Schema/Mirror/MirrorFactWriter.php:548-553`) deliberately refuses to fabricate a key and skips the row with a clue instead — and that safety is load-bearing, because all six synthetic key columns are declared **without a DDL default** (`2026_09_29_000100:53,124,134,144,152,161`), which is the only reason they drop loudly instead of collapsing to `(account_id, 0)` the way `tf_dialogs` once did (documented at `tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php:96-110`). So the blast radius of all six is **unreported data loss, not corruption** — six tables that have shipped a DDL, a migration, and a model (`TfReaction.php:47` `protected $primaryKey = 'reaction_id'`) and can never hold a row.

The repo already knows and pins this: `tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php:123-127` lists exactly these six as `UNPLACEABLE_KEY_TABLES`, and `tests/Ingest/MirrorDeclaredSourcesPlaceRowTest.php:410-419` keeps their catalog edges undeclared so no future cycle promises rows that cannot land. Both are correct and current — my measurement confirms them.

Two findings that measurement produced and which are **not** covered by any existing gate or comment I found:
- **#8 and its sibling `tf_messages_service_action` are unreachable dead DDL** (401 resolver table names measured, neither present). Correct key, zero rows, no gate.
- **`position` type drift on `tf_messages_entities`**: resolver `TINYINT` vs migration `integer`, unchecked because the parity test compares names only.

Not modified anything; `/tmp/tf-audit/*.php` are the four read-only probe scripts.
