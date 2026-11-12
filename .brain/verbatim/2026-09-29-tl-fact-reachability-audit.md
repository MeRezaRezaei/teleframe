READ-ONLY investigation in /home/me/Documents/projects/teleframe. Do NOT write, edit, or create any file. Do NOT run git commands that mutate. Answer questions only.

CHILD LEVEL: L2. You owe ONE narrow thing: a fact report. You MUST NOT propose or implement refactors.

CONTEXT: A PHP Telegram MTProto mirror pipeline. `src/Schema/schema/sources/../sources` and `schema/sources/TL_telegram_v227.tl` is the TL scheme. Three mirror tables (tf_bot_infos, tf_saved_star_gifts, tf_channel_participants) ship a primary key their payload cannot supply. I am fixing two of them; I need evidence about REACHABILITY through the real ingest write path.

The write path is: src/Laravel/MirrorIngesterFactory.php (resolves a decoded update payload -> a tf_ table via `MirrorCatalog::tableForCtor($ctor)` on the CONSTRUCTOR name) -> src/Teleframe/Ingest/MirrorUpdateIngester.php -> src/Schema/Mirror/MirrorFactDecomposer.php -> src/Schema/Mirror/MirrorFactWriter.php. Note MirrorIngesterFactory has a `UPDATE_FACT_FIELD` map and an `unwrapUpdate` that only unwraps 5 named update wrappers; otherwise the payload is passed through and resolved by its own `'_'` ctor name.

ANSWER THESE FOUR QUESTIONS, each with exact `file:line` evidence:

1. In the TL scheme file `schema/sources/TL_telegram_v227.tl`, which TL CONSTRUCTORS carry a `botInfo` value (a `bot_info` param) as a top-level param or inside a Vector? Give the constructor lines. Same for `SavedStarGift` and `ChannelParticipant`. Be exhaustive: grep for `bot_info:`, `saved_gifts:`, `participants:`, `BotInfo`, `SavedStarGift`, `ChannelParticipant` inside param lists.

2. For each of the three, can the constructor name itself be resolved by `MirrorCatalog::tableForCtor()` — i.e. does `mirror-catalog.json` list `botInfo`, `savedStarGift`, `channelParticipant` (or `channels.channelParticipants`) in the `ctors` array of the respective entry? Report the `ctors` array of tf_bot_infos, tf_saved_star_gifts, tf_channel_participants from src/Schema/schema/mirror-catalog.json. Note whether `channels.channelParticipants` is among them.

3. In src/Schema/Mirror/MirrorCtorSplitter.php — what does it do to the `ctors` arrays at load time, and would it strip or alter `channels.channelParticipants`? Quote the relevant lines.

4. Does ANY existing code in src/ carry an "enclosing context" concept for a decomposed fact — e.g. a parent channel_id / chat_id threaded down into a child row, a context array, a `$context` parameter, or anything in src/Schema/Mirror/ or src/Teleframe/Ingest/ that passes a value from an enclosing payload into a nested decomposition? Grep for `channel_id`, `chat_id`, `context`, `enclosing` in src/Schema/Mirror/ and src/Teleframe/Ingest/. Report honestly if there is NO such mechanism.

Every command must be wrapped: `timeout -k 5 30 <cmd>`. Exit 124 is a reportable failure, never a retry loop.

REPORT BACK (tight, no preamble): the four answers with file:line evidence and short quoted lines. Then one line: "EXISTING CONTEXT MECHANISM: yes/no + where". Nothing else.

I'll investigate systematically.

**1. TL constructors carrying the values** (`src/Schema/schema/sources/TL_telegram_v227.tl`)

`bot_info:` — 3 hits, all `bot_info` params on enclosing types, none on a `botInfo` ctor:
- `:107` `chatFull#2633421b … bot_info:flags.3?Vector<BotInfo> … = ChatFull;`
- `:108` `channelFull#a04e8d3a … exported_invite:flags.23?ExportedChatInvite bot_info:Vector<BotInfo> migrated_from_chat_id:flags.4?long …`
- `:263` `userFull#6cbe645 … bot_info:flags.3?BotInfo pinned_msg_id:flags.6?int …`
- `:697` `botInfo#4d8a0299 … user_id:flags.0?long description:flags.1?string …` — **no `bot_info` param**; `user_id` is flags-conditional.

`SavedStarGift` in a Vector:
- `:2024` `savedStarGift#41df43fc … = SavedStarGift;` (the element itself; no `saved_id` in some flag cases, no gift-owning peer id)
- `:2026` `payments.savedStarGifts#95f389b1 flags:# count:int chat_notifications_enabled:flags.1?Bool gifts:Vector<SavedStarGift> next_offset:flags.0?string chats:Vector<Chat> users:Vector<User> = payments.SavedStarGifts;` ← the only Vector<`SavedStarGift`>

`ChannelParticipant`:
- `:766`–`:771` — the six concrete ctors (`channelParticipant`, `…Self`, `…Creator`, `…Admin`, `…Banned`, `…Left`); none carries a channel/parent id.
- `:782` `channels.channelParticipants#9ab0feaf count:int participants:Vector<ChannelParticipant> chats:Vector<Chat> users:Vector<User> = channels.ChannelParticipants;` ← the only place a `Vector<ChannelParticipant>` exists; **the channel id is absent from this constructor entirely**.
- Single-object holders: `:403` `updateChannelParticipant#985d3abb … channel_id:long date:int actor_id:long user_id:long prev_participant:flags.0?ChannelParticipant new_participant:flags.1?ChannelParticipant …` (has `channel_id`); `:785` `channels.channelParticipant#dfb80317 participant:ChannelParticipant chats:Vector<Chat> users:Vector<User> = channels.ChannelParticipant;` (no channel id); `:1074`, `:1075`, `:1076`, `:1112` admin-log actions (no channel id).

**2. `ctors` arrays in `src/Schema/schema/mirror-catalog.json`**

- `tf_bot_infos` (`:80`): `"ctors": ["botInfo"]` — `botInfo` **is** listed.
- `tf_saved_star_gifts` (`:1101`): `"ctors": ["savedStarGift"]` — `savedStarGift` **is** listed.
- `tf_channel_participants` (`:232`): `"ctors": ["channelParticipant","channelParticipantSelf","channelParticipantCreator","channelParticipantAdmin","channelParticipantBanned","channelParticipantLeft"]` — `channels.channelParticipants` is **NOT** among them, nor is `channels.channelParticipant`.

So `MirrorCatalog::tableForCtor()` (`MirrorCatalog.php:198-201`, index built at `:95-97` `foreach ($e['ctors'] as $ctor) { $this->ctorIndex[$ctor] = $tfName; }`) resolves `botInfo` and `savedStarGift` but returns `null` for `channels.channelParticipants` / `channels.channelParticipant`. And since `MirrorIngesterFactory.php:67-70` does `$entry = … $catalog->tableForCtor($ctor); if ($entry === null) { return; }`, any payload whose top-level `'_'` is a `channels.*` constructor is dropped before it ever reaches the decomposer. `savedStarGift`/`botInfo` never appear as a top-level `'_'` in the scheme — only inside the vectors above.

**3. `MirrorCtorSplitter.php`**

It touches only `tf_messages`: `:25` `if ($src === null || !isset($catalog['tf_messages'])) { return $catalog; }`, and `:66` `$out['tf_messages']['ctors'] = array_values(array_filter($parent['ctors'], fn (string $c) => $c !== self::SPLIT_CTOR));` — it removes `messageService` from `tf_messages.ctors` and appends a new `tf_messages_service` (`:34`). It does **not** touch, strip, or alter `tf_bot_infos`, `tf_saved_star_gifts`, or `tf_channel_participants` — and it would not alter `channels.channelParticipants` either even if listed, since the only filter removes the literal `messageService`. No name normalization (no namespace stripping) happens anywhere in it.

**4. Enclosing-context mechanism**

There is **no** mechanism that threads an enclosing payload value into a nested decomposition. What exists:
- `src/Schema/Mirror/MirrorFactDecomposer.php:172-202` `childRow()` — the only value crossing from parent to child: `// Parent key travels into the child row — the FK that links them.` / `$row[$column->name] = $parentRow[$column->name];` restricted to `in_array($column->name, $child->keyColumns, true)`, i.e. a **key-column copy only**, and it copies from the already-decomposed `$parentRow`, never from the parent's raw `$payload` (which is not passed to `childRow` at all).
- `MirrorFactDecomposer.php:60-100` `decompose()` — top-level columns read only from `$payload[$field]`; keying columns are mandatory: `:78` `"{$tfName}: keying column '{$column->name}' missing from payload — cannot place the fact"`.
- `MirrorFieldDecomposer`, `MirrorChunkDecomposer` (`:40 decomposeChunk(int $accountId, array $chunk)`, `:99 decomposeByCtor`) carry only `accountId`.
- `MirrorFactWriter.php:34 write(ConnectionInterface $db, array $rows)` — no context parameter at all.
- `src/Teleframe/Ingest/UpdateIngestor.php:125-126` `'tf_updates_channel' => ['field' => 'channel_id', 'column' => 'channel_id']` is a **flat** field→column rename on one top-level payload, not a nested/child context.
- `MirrorTableResolver.php:23`, `:59`, `:133`, `:261`, `:268` use the word "context" only for FK-resolution recursion/union-stack scoping, and `:129` in the decomposer says `shared catalog node … own context, own key` — i.e. context is explicitly **refused** for shared nodes.

EXISTING CONTEXT MECHANISM: no — nothing in `src/Schema/Mirror/` or `src/Teleframe/Ingest/` passes an enclosing payload value into a nested decomposition; the only parent→child transfer is the parent **key-column** copy at `src/Schema/Mirror/MirrorFactDecomposer.php:193-201`.
