CHILD LEVEL: L2. You do EXACTLY the narrow task below. Do not re-plan, do not widen scope, do not fix anything, do not edit any file under src/. You may spawn NO further subagents.

WORKING DIR: /home/me/Documents/projects/teleframe (PHP repo). HARD RULE: every shell command MUST be wrapped `timeout -k 5 <seconds> <cmd>`. Exit 124 is a reportable failure, never a retry loop.

TASK: produce ONE exhaustive topology report as a markdown file at /tmp/codeg-acp/TOPOLOGY.md (outside the repo — do NOT write into the repo).

CONTEXT / FACTS ALREADY ESTABLISHED (trust these, they are verified):
- The live TL file the catalog loads against is `schema/sources/TL_telegram_v227.tl` (at the PACKAGE ROOT, not under src/). `src/Schema/schema/sources/*.tl` are source-of-record copies. Use the live file for line numbers, and say so.
- The mirror catalog is `src/Schema/schema/mirror-catalog.json`: map tfTable -> {tl: <TL type name>, ctors: [...], base, children, bools, key?, keyFrom?}.
- The ingest route is `src/Laravel/MirrorIngesterFactory.php` ~lines 63-70: it unwraps only 5 update wrappers (UPDATE_FACT_FIELD: updateNewMessage/updateNewChannelMessage/updateEditMessage/updateEditChannelMessage -> field 'message'; updateGroupCall -> field 'call'), then does `$catalog->tableForCtor($ctor)` and RETURNS EARLY if null.
- Second route: `src/Schema/Mirror/MirrorChunkDecomposer.php` decomposes ONLY the getDifference vectors new_messages (Message), users (User), chats (Chat).
- A third partial descent exists: `MirrorFactDecomposer::decomposeChildren()` handles only SAME-PREFIX catalog child tables (child tf name = parent tf name + '_' + wireFieldName) and copies parent key columns into the child. It does NOT descend into foreign-typed fields.

WHAT TO PRODUCE — a markdown table plus supporting detail, covering EVERY tf table in the catalog (there are ~40), classified:

For each tf table: tf table name | TL type | ctors | ROUTE (which of the routes above can reach it today) | NESTED SITES (every place in the scheme where a param's baseType equals the table's TL type, given as `parentCtor:line . fieldName`, with whether the field is a ref (kind=ref) or vector (kind=vector) and whether the field is flag-conditional). Then a final column: REACHABLE TODAY (yes/no) with a one-line reason.

Use the real parser, not regex guesswork:
```php
require 'vendor/autoload.php';
$scheme = MeRezaRezaei\Teleframe\Schema\Generator\TlParser::parseFile('schema/sources/TL_telegram_v227.tl');
$types = $scheme->types();           // 632 types
foreach ($types as $type) { foreach ($type->constructors() as $ctor) {
  foreach ($ctor->params() as $pname => $p) { $p->baseType(); $p->kind(); $p->conditional(); }
}}
```
`TlParam::baseType()` returns the TL TYPE (e.g. 'BotInfo', 'SavedStarGift'), `kind()` returns 'scalar'|'ref'|'vector'|'nat'|'true'|'generic', `conditional()` returns [flagName, bit] or null. TlConstructor has ->name and ->resultType. There is NO ->line() method — build the line-number map yourself by scanning the file lines for `^([A-Za-z0-9_.]+)#[0-9a-f]+\s`.

The reachability judgement must be CONSERVATIVE and HONEST. The important subtlety you must reason about and state explicitly: a ctor can be nested inside a parent that is ITSELF unreachable. E.g. `botInfo` is nested in `userFull.bot_info` (line 263), but `userFull` only ever appears inside `updateUserFull`, whose ctor has no catalog table, so the ingester early-returns and the whole `userFull` subtree is never reached. So classify each table into one of:
  (A) REACHABLE today,
  (B) NESTED under a REACHABLE parent (a genuine "declared nested source would fix this" case),
  (C) NESTED under an UNREACHABLE parent / only in an RPC-result wrapper (fixing the nested source is NOT sufficient — the parent subtree is dark too).
Be explicit about which of B and C each table falls into, and give the reasoning. Most of the catalog will be (C) — say so plainly with the count.

Also specifically resolve and report, with line numbers from the live file:
- every appearance of type BotInfo, SavedStarGift, ChannelParticipant
- the `chats` param of `channels.channelParticipants` (line 782) and `channels.channelParticipant` (line 785) — confirm/refute that this `chats` is a display list, not the per-participant channel id. Show the actual param list of those two constructors.
- whether `savedStarGift` (line 2024) is `Vector`-nested in `payments.savedStarGifts.gifts` (line 2026) and nothing else.

Write the report to /tmp/codeg-acp/TOPOLOGY.md. Keep it factual and dense; no recommendations, no code changes. Then reply with: the (A)/(B)/(C) counts, the full (B) list, the confirmed per-type appearance lines for the three named types, and the confirmation or refutation of the `chats`-is-a-display-list claim.

I'll start by verifying the parser API and the live TL file.

Parser works (632 types), catalog has 36 tables. Now let me verify the three ingest routes from source.

Routes confirmed. Now the full analysis script.

There's a separate `methods()` accessor — the nesting analysis must include method results, not just types.

Now fix the upward-walk so it chains on fully-qualified constructor names, not bare types.

Now the appendix must walk method return types too.

Several corrections needed. First, verify `kind()` is trustworthy and fix the R1 root derivation.

Parser is faithful (`chatFull.bot_info` really is `Vector<BotInfo>`). Now fixing the R1 roots and the B-vs-C rule.

Now let me add the R2 `Chat` note and the BotInfo/ChannelParticipant narrative resolutions, then verify the output.

Two bugs: `methods()` is keyed by short name, and the appendix is polluted with type definitions. Fixing.

The `= Type.Result;` lines parse as **constructors of the result type**, not methods. Correcting that section — and the claim is stronger than stated.

Report written to `/tmp/codeg-acp/TOPOLOGY.md` (208 lines, 68 KB, all 36 catalog tables covered). Nothing written into the repo; no `src/` file touched.

## Counts — (A) 4 · (B) 3 · (C) 29 of 36

- **(A)** `tf_messages`, `tf_users`, `tf_chats`, `tf_group_calls`
- **(C) 29 of 36 — the large majority.** Their ancestor chain terminates in an RPC-result wrapper with no catalog ctor, so R1 early-returns before the parent row is ever written. A declared nested source changes nothing for them.
- Route roots are `Message` (R1+R2), `GroupCall` (R1), `User` (R2), `Chat` (R2). Note the catalog has 36 tables, not ~40.

## Full (B) list — the 3 genuine "one nested source fixes it" cases

| tf table | TL type | reachable parent ctor | line | field | kind | cond |
|---|---|---|---|---|---|---|
| `tf_message_medias` | `MessageMedia` | `Message.message` | 121 | `media` | ref | `flags#9` |
| `tf_message_entities` | `MessageEntity` | `Message.message` | 121 | `entities` | vector | `flags#7` |
| `tf_message_actions` | `MessageAction` | `Message.messageService` | 122 | `action` | ref | — |

The B/C line is deliberately strict: (B) requires the nesting site's **parent constructor** to belong to an (A) table. Multi-hop chains (e.g. `tf_bot_apps` via `MessageMedia.messageMediaBotAllowed`… `Message.message.media`) are (C), because R3 descends only into same-prefix catalog children — a source is needed at *every* hop, not one.

## Confirmed per-type appearance lines

**`BotInfo`** — def `BotInfo.botInfo` **697**; nested at:
- `ChatFull.chatFull` **107** . `bot_info` — **vector**, cond `flags#3` (raw: `bot_info:flags.3?Vector<BotInfo>`)
- `ChatFull.channelFull` **108** . `bot_info` — **vector**, no cond
- `UserFull.userFull` **263** . `bot_info` — **ref**, cond `flags#3`

All three parents come only from RPC results → (C).

**`SavedStarGift`** — def **2024**; exactly one nesting site: `payments.SavedStarGifts.payments.savedStarGifts` **2026** . `gifts` — vector.

**`ChannelParticipant`** — defs at **766–771** (`channelParticipant`, `…Self`, `…Creator`, `…Admin`, `…Banned`, `…Left`); nested at `Update.updateChannelParticipant` **403** . `prev_participant` (ref, `flags#0`) and `. new_participant` (ref, `flags#1`); `channels.channelParticipants` **782** . `participants` (vector); `channels.channelParticipant` **785** . `participant` (ref); admin-log actions **1074, 1075, 1076, 1112**. → (C), because `updateChannelParticipant` is not one of the five wrappers `unwrapUpdate()` strips.

## The `chats` claim: **CONFIRMED, and stronger than stated**

`channels.channelParticipants` (782) has exactly 4 params: `count:int`, `participants:Vector<ChannelParticipant>`, `chats:Vector<Chat>`, `users:Vector<User>`. `channels.channelParticipant` (785) has exactly 3: `participant:ChannelParticipant`, `chats:Vector<Chat>`, `users:Vector<User>`.

**Neither result carries a channel-identity field at all** — no `channel:Peer`, no `channel_id:long`. The channel is implicit in the *request* (these are results of `channels.getParticipants`/`channels.getParticipant`, invoked on an `InputPeer`). So `chats` cannot be the per-participant channel id for two independent reasons: it is a `Vector<Chat>` (a list, never a single id), and no channel id exists in the payload. It is an auxiliary display/related-chat list, the same role `chats` plays across nearly every RPC result here.

One parser note worth carrying: `TlParser` parses the `= channels.ChannelParticipants;`-style result declarations as **constructors of the result type**, not as methods — they do not appear in `methods()`, which is why a naive `$scheme->types()`-only nesting walk silently misses every RPC-result wrapper.
