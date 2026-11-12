You are an L2 investigator, child of L1 `G2BlindParents`. WORKING DIRECTORY: /home/me/Documents/projects/teleframe

**Your level is L2.** You owe ONE narrow thing: an evidence report on the TWO "read-and-silent" UNEXPLAINED rows. You must NOT re-plan, MUST NOT widen scope, MUST NOT edit ANY file. READ-ONLY. Do not commit/push/stage. Every command bounded with `timeout -k 5 <secs>`.

## The question
`php bin/audit-fidelity.php` reports these UNEXPLAINED C5 rows. These are NOT blindness — the audit READ an authority and it stayed silent:

```
C5 | tf_channel_participants | fk:tf_channel_participants->tf_channels
   TL: neither authority states this descent: the TL of `tf_channels` (`Chat`) declares no nested
       constructor at ``, and `tf_channels` declares no `FK→` marker for it in its own column spec

C5 | tf_updates_peer | fk:tf_updates_peer->tf_updates
   TL: neither authority states this descent: the TL of `tf_updates` (`Update`) declares no nested
       constructor at `peer`, and `tf_updates` declares no `FK→` marker for it in its own column spec
```

NOTE: the first row has an EMPTY field name (``) — that is itself a bug signature worth reporting. The second has field `peer`.

Each must end up EITHER attributed (we can prove it is faithful, and say how) OR honestly declared (we can prove it is a gap, and say what it should become). Neither "attributed" nor "declared" is acceptable unless backed by quoted TL evidence.

## Investigate BOTH, same rigour

For EACH of the two:
1. **What is the exact foreign key?** Find it in `src/Laravel/Migrations/`. Quote the FK definition verbatim with file:line, including its columns, target table and target columns.
2. **Why did the audit see an empty field name for the channel-participants row?** Read `bin/audit-fidelity.php`'s `childFieldName()` function and the C5 block (search for `function childFieldName` and `declaredDescent`). Quote `childFieldName()` verbatim with file:line and explain, mechanically, why `tf_channel_participants` -> `tf_channels` yields an EMPTY field while `tf_updates_peer` -> `tf_updates` yields `peer`. Quote the function, do not speculate.
3. **THE DECISIVE QUESTION for `tf_channel_participants -> tf_channels`: is this faithful?**
   - Quote the shipped `tf_channel_participants` DDL (find it: likely `src/Laravel/Migrations/2026_09_14_200031_create_tf_channel_participants_tables.php`, plus later migrations — grep `src/Laravel/Migrations/` for `tf_channel_participants` and read EVERY hit, including `2026_10_08_000100_fold_channel_participant_scalars_onto_the_participant_fact.php`).
   - Its key is `(channel_id, user_id)`. Its FK to `tf_channels` is almost certainly on `channel_id` alone. Is `channel_id` a Telegram field of `ChannelParticipant`? Check the TL: `schema/sources/TL_telegram_v227.tl`, quote EVERY `channelParticipant*` constructor verbatim with line numbers. Does any declare `channel_id`? (Believed answer: NO — the channel context comes from `updateChannelParticipant.channel_id`, which the CATALOG already records as a `sources` entry with `"context": ["channel_id"]`.)
   - So: is the FK `tf_channel_participants.channel_id -> tf_channels.id` a FOREIGN KEY ATTACHMENT on a context column (the participant's channel is a CONTEXT carried by the update, not a member of the participant object), or is it fabricating a nesting?
   - Argue BOTH sides honestly. Look at how OTHER tables in this repo handle a `context` column: read the catalog's `sources` mechanism (`MirrorCatalog.php`, grep for `'context'`) and find a precedent where a `context` column DOES or DOES NOT get a parent FK.
   - Who reads it? grep `src/` for `tf_channel_participants` / `ChannelParticipant` models and note whether the FK is load-bearing for a query.
4. **THE DECISIVE QUESTION for `tf_updates_peer -> tf_updates`: is this faithful?**
   - Quote the shipped DDL (`2026_09_14_200030_create_tf_updates_tables.php`, `tf_updates_peer` block) and the FK.
   - It stores `peer_type TINYINT` + `peer_id BIGINT` — this repo's established storage translation for a `Peer` union.
   - THE CRITICAL CHECK: does ANY `Update` constructor declare a field named `peer`? grep the TL for `update.*peer:` and quote EVERY hit verbatim with line numbers. List which `Update` ctors declare `peer:Peer` (believed: `updateReadHistoryInbox`, `updateReadHistoryOutbox`, `updateReadChannelInbox`, `updateDeleteChannelMessages`, `updateChannelMessageViews`, `updateDialogUnreadMark`, etc.). If MOST or ALL of them declare `peer:Peer`, this is a FAITHFUL storage translation and the audit is producing a false positive because `paramAcrossCtors()` reads only the FIRST catalog-ordered constructor that declares the field — the SAME documented defect that `2026_10_10_000100`'s docblock describes for `from_id` (read that docblock, lines 59-85, it explains the mechanism precisely).
   - PROVE the first-hit mechanism applies here: read `paramAcrossCtors()` in `bin/audit-fidelity.php` and quote it. Then list the `tf_updates` catalog `ctors` array IN ORDER and show that the first ctor declaring `peer` is being consulted rather than a union-wide check.
   - CRITICAL DISTINCTION from the `from_id` case: `2026_10_10_000100` left `tf_updates_from` in place BECAUSE every `Update` ctor declaring `from_id` declares it as `Peer`. Is the same true for `peer`? If YES, `tf_updates_peer` is FAITHFUL and must SURVIVE. Say so with the ctor-by-ctor evidence table.
5. **Is there a precedent for declaring such a row?** Read `docs/schema/fidelity-declarations.json` structure (quote one full entry verbatim). Can a declaration match a C5 subject of the form `fk:child->parent`? Read `bin/audit-fidelity.php`'s declaration matching code and quote it — does the match key include the check id 'C5'? does it include an `fk:` subject? Report YES/NO with proof.

## Return (this exact structure, terse)
- FK EVIDENCE (both, verbatim, file:line)
- WHY THE EMPTY FIELD NAME (quote childFieldName, file:line, mechanical explanation)
- ROW 1 `tf_channel_participants->tf_channels`: TL ctor evidence (verbatim, line numbers), the case FOR and AGAINST faithfulness, YOUR VERDICT (attributed or declared) with the single strongest quote
- ROW 2 `tf_updates_peer->tf_updates`: ctor-by-ctor `peer` evidence table, paramAcrossCtors quote + first-hit proof, YOUR VERDICT with the single strongest quote
- CAN A DECLARATION COVER A C5 `fk:` SUBJECT? (quoted matching code, YES/NO)
- ANYTHING THAT CONTRADICTS YOUR OWN VERDICTS (be adversarial)

I'll start by orienting in the repo and reading the audit script.

Other C5 rows already carry an "absence of evidence in the AUDIT" note; ours two don't. Let me read the audit machinery.

Mechanism for the empty name is clear. Now the FKs and DDL.

Key precedent found. Now the declaration matching code, the `from_id` docblock, and the relation plan.

The docblock's premise differs from the current catalog. Let me verify the ctors list and read the declaration matcher.

The declaration matcher matches on `check` + `table` + `subject` prefix. Let me confirm the rest and check existing declaration entries.

Two precedents may apply. Let me examine them precisely.

Let me directly prove the first-hit mechanism with the audit's own `TlScheme`.

One more adversarial check before I write up — the ingestor reads a different payload field than the TL names.

Tree unchanged (identical to session start). Report follows.

## FK EVIDENCE

**Row 1** — `src/Laravel/Migrations/2026_09_14_299999_create_tf_foreign_keys.php:114-119`
```php
Schema::table('tf_channel_participants', function (Blueprint $table) {
    $table->foreign(['account_id', 'channel_id'])
        ->references(['account_id', 'id'])
        ->on('tf_channels')
        ->restrictOnDelete();
});
```
Its stated reason, same file `:41-44`:
```
*  - tf_channel_participants (account_id, channel_id) → tf_channels
*      (account_id, id) RESTRICT — the participant's channel is a canonical
*      peer ref; RESTRICT (not cascade) keeps a participant channel from
*      being vanished out from under its rows.
```

**Row 2** — `src/Laravel/Migrations/2026_09_14_200030_create_tf_updates_tables.php:174-180` + `:94-100`
```php
Schema::create('tf_updates_peer', function (Blueprint $table) {
    self::factColumns($table);
    $table->tinyInteger('peer_type');
    $table->bigInteger('peer_id');
    $table->primary(['account_id', 'seq', 'position']);
    self::linkChild($table);
});
...
private static function linkChild(Blueprint $table): void
{
    $table->foreign(['account_id', 'seq', 'position'])
        ->references(['account_id', 'seq', 'position'])
        ->on('tf_updates')
        ->cascadeOnDelete();
}
```

## WHY THE EMPTY FIELD NAME

`childFieldName()`, `bin/audit-fidelity.php:808-824`:
```php
function childFieldName(string $childTf, string $parentTf, ?array $parentCtors = null, ?TlSchemeAccess $scheme = null): array
{
    $prefix = $parentTf.'_';
    if (! str_starts_with($childTf, $prefix)) {
        return ['field' => '', 'exact' => false];
    }
    $field = substr($childTf, strlen($prefix));
    ...
```

The whole rule is a **string-prefix test**. I ran it directly:
- `tf_channel_participants` vs prefix `tf_channels_` → `str_starts_with` = **false** (`tf_channel_participants` diverges at char 10: `s` vs `_`). Returns `['', false]`.
- `tf_updates_peer` vs prefix `tf_updates_` → **true**, `substr` → `"peer"`.

So the empty name is not a lost field — it is the function reporting "this child is not name-shaped under its parent", which is **true**: the participants→channels edge is not a nesting, it is a peer reference. The audit then propagates the empty string into a sentence about the TL (`bin/audit-fidelity.php:1757`, `$none['field'] = $field;`), producing the unactionable "declares no nested constructor at ``".

**This is a second, independent bug**: the empty field disables BOTH authorities (`:1697` and `:1734` both gate on `$field !== ''`), so a real gap in the *audit's coverage* was reported as a gap in the *schema*.

## ROW 1 — `tf_channel_participants->tf_channels`

TL, verbatim, `schema/sources/TL_telegram_v227.tl:766-771`:
```
766:channelParticipant#1bd54456 flags:# user_id:long date:int subscription_until_date:flags.0?int rank:flags.2?string = ChannelParticipant;
767:channelParticipantSelf#a9478a1a flags:# via_request:flags.0?true user_id:long inviter_id:long date:int subscription_until_date:flags.1?int rank:flags.2?string = ChannelParticipant;
768:channelParticipantCreator#2fe601d3 flags:# user_id:long admin_rights:ChatAdminRights rank:flags.0?string = ChannelParticipant;
769:channelParticipantAdmin#34c3bb53 flags:# can_edit:flags.0?true self:flags.1?true user_id:long inviter_id:flags.1?long promoted_by:long date:int admin_rights:ChatAdminRights rank:flags.2?string = ChannelParticipant;
770:channelParticipantBanned#d5f0ad91 flags:# left:flags.0?true peer:Peer kicked_by:long date:int banned_rights:ChatBannedRights rank:flags.2?string = ChannelParticipant;
771:channelParticipantLeft#1b03f006 peer:Peer = ChannelParticipant;
```
**No constructor declares `channel_id`.** The channel comes from the enclosing update, `:403`:
```
updateChannelParticipant#985d3abb flags:# via_chatlist:flags.3?true channel_id:long date:int actor_id:long user_id:long prev_participant:flags.0?ChannelParticipant new_participant:flags.1?ChannelParticipant invite:flags.2?ExportedChatInvite qts:int = Update;
```
which the catalog already records (`src/Schema/schema/mirror-catalog.json`, `tf_channel_participants.sources`):
```json
"sources":[{"ctor":"updateChannelParticipant","field":"new_participant","context":["channel_id"]},
           {"ctor":"updateChannelParticipant","field":"prev_participant","context":["channel_id"]}]
```

**FOR faithfulness (context-attachment):** `channel_id` is not fabricated — it is a real `Update` parameter (`api.tl:403`), the catalog declares the `context` overlay that supplies it, and `MirrorCatalog::assertDerivable()` (`src/Schema/Mirror/MirrorCatalog.php:216-220`) already admits exactly this shape as derivable:
```php
foreach ($e->sources ?? [] as $source) {
    if (in_array($segments[0], $source['context'], true)) { return; }
}
```
Precedent both ways in one repo: the *other* two context-overlay tables (`tf_message_medias`, `tf_message_actions`, context `["id","peer_id"]`) carry **no** parent FK, while `tf_channel_participants` does. So the repo is not self-consistent here, which is itself a finding — but it does not make this edge unfaithful.

**AGAINST faithfulness (fabricated nesting):** C5 asks one question — "does Telegram nest this?" — and for `tf_channels`/`Chat` the answer is measurably **no**. I checked all `Chat` constructors: `chatEmpty, chat, chatForbidden, channel, channelForbidden`; `Chat.participant`, `Chat.channel_id`, `Chat.participants` are all `null`. `tf_channels` base/children declare no `FK→` marker for participants. The edge is not name-shaped, not TL-shaped, not catalog-shaped.

**Who reads it:** `src/Schema/Generated/Models/TlChannel.php:87-91` ships `channelParticipants(): HasMany` — the constraint is load-bearing for a real relation and for RESTRICT protection, and `2026_09_14_299999:41-44` states the intent explicitly.

**VERDICT: DECLARED (honest gap in the audit, faithful constraint — it must survive).** Not "attributed" in the audit's vocabulary, because no authority can be made to state this descent: it is a **canonical peer reference**, a category neither authority models. Strongest quote, `2026_09_14_299999_create_tf_foreign_keys.php:42-43`:
> "the participant's channel is a canonical **peer ref**; RESTRICT (not cascade) keeps a participant channel from being vanished out from under its rows."

The catalog's own vocabulary for the alternative is `context` (`MirrorCatalog.php:166-175`, "THIRD derivable shape, added 2026-10-03: `param` supplied by a declared `sources` CONTEXT overlay"), and `channel_id` is exactly that. What it should become: a **context-overlay FK** class the audit can name, not a `DESCENT`-shaped row — plus a `childFieldName()` fix so a non-prefix edge stops reading as an empty TL field.

## ROW 2 — `tf_updates_peer->tf_updates`

Ctor-by-ctor `peer` evidence, all from `schema/sources/TL_telegram_v227.tl` (160 `Update` constructors total):

| count | ctors declaring `peer` | declared type |
|---:|---|---|
| 30 | `updateReadHistoryInbox`(334), `updateReadHistoryOutbox`(335), `updateBotCallbackQuery`(352), `updateDraftMessage`(356), `updateChatDefaultBannedRights`(377), `updatePeerSettings`(379), `updateDeleteScheduledMessages`(382), `updateGeoLiveViewed`(384), `updateMessagePollVote`(386), `updatePinnedMessages`(396), `updatePeerHistoryTTL`(401), `updateBotCommands`(406), `updatePendingJoinRequests`(407), `updateBotChatInviteRequester`(408), `updateMessageReactions`(409), `updateTranscribedAudio`(414), `updateMessageExtendedMedia`(420), `updateStory`(423), `updateReadStories`(424), `updateSentStoryReaction`(427), `updateBotChatBoost`(428), `updatePeerWallpaper`(430), `updateBotMessageReaction`(431), `updateBotMessageReactions`(432), `updateBotDeleteBusinessMessage`(445), `updateNewStoryReaction`(446), `updateStarsRevenueStatus`(449), `updatePinnedForumTopic`(459), `updatePinnedForumTopics`(460), `updateJoinChatWebViewDecision`(470) | `Peer` |
| 3 | `updateDialogPinned`(362), `updateDialogUnreadMark`(375), `updateSavedDialogPinned`(433) | `DialogPeer` |
| 1 | `updateNotifySettings`(330) | `NotifyPeer` |
| 2 | `updateMessagePoll`(376), `updateGroupCall`(400) | `peer:flags.N?Peer` (conditional `Peer`) |
| **124** | remaining ctors | no `peer` at all |

**Zero** of the 36 declare `peer` as a scalar. **Every** one that declares it declares a union/ref. `peer:Peer` and `peer:DialogPeer`/`NotifyPeer` are all nested constructors (`dialogPeer#e56dbf05 peer:Peer = DialogPeer;` `:1149`; `notifyPeer#9fd40bd8 peer:Peer = NotifyPeer;` `:542`).

`paramAcrossCtors()`, `bin/audit-fidelity.php:870-880`:
```php
function paramAcrossCtors(array $ctors, string $field, TlSchemeAccess $scheme): ?TlParam
{
    foreach ($ctors as $ctorName) {
        $params = $scheme->paramsOf($ctorName);
        if (isset($params[$field])) {
            return $params[$field];
        }
    }
    return null;
}
```

**First-hit proof — executed against the audit's own parser, not reasoned:**
```
Update ctor count in TL: 160
catalog ctors count: 11
paramAcrossCtors(catalog ctors,'peer')    = null
paramAcrossCtors(ALL Update ctors,'peer') = ["updateNotifySettings","ref","NotifyPeer"]
paramAcrossCtors(catalog ctors,'from_id') = ["updateChatUserTyping","ref","Peer"]
```
`$provenance['tf_updates']` is the **catalog entry** (`bin/audit-fidelity.php:744-753`), and `tf_updates.ctors` is an **11-constructor curated subset**, not the union. Probe confirms the mechanism: all 11 catalog ctors return `Update` and **none declares `peer`**; so the loop exhausts and returns `null` → Authority 1 silent. Authority 2 also silent: `tf_updates.base`/`children` in the catalog declare no `peer` `FK→` marker (the folded-scalar note even records that `channel_id`/`chat_id`/`user_id` *were* folded and `tf_updates_from` deliberately was not). Result: the "neither authority states this descent" row.

**The defect is the curated `ctors` subset, not first-hit ordering.** Important correction to the hypothesis in my brief: `2026_10_10_000100`'s `from_id` mechanism is *ordering* (a `Updates`-returning ctor shadowing a `Peer` one). Here `paramAcrossCtors` is **first-hit in name order** and would return the right thing on the full union — the catalog simply does not list 149 of the 160 constructors. Reading all 160 yields `ref`/`NotifyPeer`, which is a nested constructor, i.e. declared.

**VERDICT: ATTRIBUTED — faithful, must survive.** Strongest quote, `2026_10_10_000100_fold_update_scalar_children_onto_the_update_fact.php:53-55`:
> "EVERY constructor of `Update` that declares `from_id` declares it as `Peer` … So `tf_updates_from` is FAITHFUL, and it stays."

I verified the analogous claim for `peer` rather than assuming it, and it holds with one qualifier: 30 of 36 declare `peer:Peer`, 3 declare `peer:DialogPeer`, 1 `peer:NotifyPeer`, 2 conditional `Peer`. **All36 are nested unions**, so the storage translation (`peer_type TINYINT + peer_id BIGINT`) is faithful for every case — and the qualifier is a real argument for the declaration's wording to say "declares a nested union" rather than "`Peer`".

## CAN A DECLARATION COVER A C5 `fk:` SUBJECT?

**YES — proven by execution, not inference.** `bin/audit-fidelity.php:1005-1013`:
```php
foreach ($findings as $i => $f) {
    foreach ($declarations as $d) {
        if ($d['check'] !== $f['check'] || $d['table'] !== $f['table']) {
            continue;
        }
        // A subject declaration is a PREFIX match: declaring `column:peer_id`
        // covers the scope pair without transcribing a column list.
        if (! str_starts_with((string) $f['subject'], $d['subject'])) {
            continue;
        }
```
- The match key **includes the check id** (`$d['check'] !== $f['check']`), so `"check": "C5"` works. **It includes the `fk:` subject** as a prefix match, so `"subject": "fk:tf_updates_peer->tf_updates"` works.
- The C5 subject is built as `"fk:{$child}->{$parent}"` with **no column suffix** (`:1836`) — unlike C1, which appends `[cols]`. So a C5 declaration needs no column list.
- Only `STORAGE-TRANSLATION` or `DELIBERATE` are accepted (`:1015-1019`); anything else exits `EXIT_USAGE`.

I ran the exact matcher against the exact subject strings; both rows took their declared verdict. Note the prefix is the *declaration's*, so `"subject": "fk:"` would over-match — each row needs its own exact subject.

## ANYTHING THAT CONTRADICTS MY OWN VERDICTS

1. **Against Row 1's "faithful":** I never proved the ingest path *supplies* `channel_id` — only that the catalog declares a `sources` context and the TL names it on `updateChannelParticipant` (`:403`). `UpdateIngestor::UPDATE_FOLDED_SCALARS` covers `tf_updates`, not participants. If no writer populates `tf_channel_participants.channel_id`, the FK is load-bearing against a column nothing fills. **Unverified — flagging rather than asserting.**
2. **Against Row 1's "not attributable":** C5's own docblock (`:1646-1652`) says it answers *only* "does Telegram nest this?" and must never fuse that with "should the constraint exist?". A declaration must therefore carry `fact` + `cites` for the *peer-ref rationale* (`2026_09_14_299999:41-44`), or it will re-assert nesting rather than declare it.
3. **Against Row 2's "attributed":** my strongest quote is about `from_id`, not `peer` — I borrowed it. The `peer`-specific evidence is my own ctor table, and the honest form of the verdict is weaker than the brief hoped: **36 of 160, not most or all.** 124 constructors do not declare `peer` at all. It is faithful as a *storage translation*, but it is **not** a field every `Update` carries, so a declaration worded like the `from_id` one ("`Peer` on every constructor that declares it") is still accurate — and must not be worded "on every constructor".
4. **Against Row 2's mechanism claim:** the brief predicted a *first-hit ordering* defect. It is not. It is a **curated-ctors-subset** defect (`tf_updates.ctors` = 11 of 160). A union-wide fix would fix `peer`; an ordering fix alone would not. `2026_10_10_000100:71-77` documents the `Updates`-returning-ctor ordering case as "the ONLY catalog entry in the whole file" — that measurement no longer holds (the catalog was trimmed to 11 ctors since), so that docblock's diagnostic has aged.
5. **Against "declared rows are non-destructive":** `2026_09_14_299999:45-53` records that the repo *deliberately* declined FKs on `tf_messages`/`tf_dialogs` peer pairs and enforces them in app code instead. So "a live FK on a peer column" is not automatically right by repo convention — Row 1's FK is the exception, not the norm, and the declaration must say why this one is constrained.
6. **Unverified:** I did not run `composer verify`, phpstan, or the suite — read-only investigation, no tree change (`git status` identical to session start). I also did not confirm whether a writer fills `tf_channel_participants.channel_id` (item 1).
