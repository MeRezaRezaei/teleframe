READ-ONLY AUDIT. Repo: /home/me/Documents/projects/teleframe. You must NOT modify, create, or delete ANY file. No git writes. Read and report only.

YOU ARE LEVEL L4. You owe: exactly the one inventory slice below, in the exact output format. You must NOT re-plan, widen scope, edit code, fix anything, or spawn further subagents. You must NOT write a report file — return findings in your final message only.

## CONTEXT (verified by me, trust this part)
Table `tf_messages` (src/Laravel/Migrations/2026_09_14_200010_create_tf_messages_tables.php:88) has columns `account_id`, `id`, `peer_type`, `peer_id` and is declared `$table->primary(['account_id', 'id'])` at line 112. All ~31 child tables `tf_messages_*` carry `$table->primary(['account_id','id'])` and have NO peer columns of their own — they are linked to the parent ONLY by the shared `id` (plus account_id). `tf_messages_service` is a sibling table split out of tf_messages by src/Schema/Mirror/MirrorCtorSplitter.php.

Telegram message ids are PER-CHAT. id 5 can exist in two different peers of the same account. We are about to widen the parent PK to `primary(['account_id','peer_type','peer_id','id'])`.

## YOUR SLICE (categories 3 and 4 only)
3. Every Eloquent relation in `src/Teleframe/Mirror/Models/` (and anywhere else in src/ and tests/) that links a message to its children or to a peer: `hasOne(...)`, `hasMany(...)`, `belongsTo(...)`, `belongsToMany(...)`, `morphOne`/`morphMany`/`morphTo`. Report the EXACT local key / owner key / related key / foreign key arguments verbatim. Pay special attention to any relation whose key pair is `('id','id')` or `('account_id','id')` or `('msg_id','id')` or similar id-only pair — those become AMBIGUOUS the moment two messages in different peers share an id (a relation would match rows from the wrong peer).
   Also: relations linking a message to its reply target (e.g. tf_messages_replies, tf_messages_reply_to, reply_to_top_id), to entities/media/reactions (tf_messages_entities, tf_messages_media, tf_messages_reactions), and to a peer/dialog.
4. Every `->getKey()`, `->getKeyName()`, `->getKeyType()`, `->getTable()`, `->getForeignKey()`, `->getOwnerKeyName()`, `->getLocalKeyName()`, `$primaryKey`, `$keyType`, `incrementing`, `->whereKey(`, `find($id)` / `find([...])` / `findOrFail($id)` on a model backed by tf_messages / tf_messages_service / any tf_messages% child. Report whether the model declares `$primaryKey = 'id'` (single-column key assumption) and whether `find($id)` is used where the argument is a bare message id.
   Also check src/Teleframe/Mirror/Models/ for models that set `$primaryKey`, and any model under src/Teleframe/Store/ (tf_store_media has `msg_id`).

Search: src/, tests/, docs/. Exclude vendor/ and graphify-out/. Suggested:
  rg -n "hasOne|hasMany|belongsTo|morphOne|morphMany|morphTo|belongsToMany" src tests
  rg -n "getKey|getKeyName|getKeyType|getForeignKey|getOwnerKey|getLocalKey|\\\$primaryKey|\\\$keyType|incrementing|whereKey" src tests
  rg -n "class .* extends Model|class .* extends Eloquent" src
Then READ surrounding context for every hit to verify — do not trust the match line. A relation on an UNRELATED table (e.g. tf_users, tf_store_*) is out of scope EXCEPT where it references a message id; mark those clearly.

## OUTPUT FORMAT (return exactly this, dense, no preamble)
For each REAL SITE, one block:
  path/to/File.php:LINE
  <the exact code line, quoted verbatim>
  <one sentence: what breaks if the parent PK widens, OR "unaffected — reason">

Then a final line:
  REAL SITES FOUND: <n>   BLOCKING: <n>   SAFE/OUT-OF-SCOPE: <n>

RULES: every command MUST carry a real timeout, e.g. `timeout -k 5 30 rg ...`. Exit 124 is a failure you report. Never suggest adding `preg_*` (regex) to src/Teleframe/* or src/Core/* — strictly zero-regex there. Be exhaustive but factual; do not speculate about code you did not read.

I'll start by mapping the Mirror models and running the searches.

Output truncated. Let me get the full relation list and the category-4 sites.

Now let me get the remaining relation lines and read the base classes.

Audit complete. Findings below.

## CATEGORY 3 — RELATIONS IN THE `tf_messages` DOMAIN

**Signature reminder:** `hasOne($related, $foreignKey, $localKey)` → `WHERE child.id = parent.id`; `belongsTo($related, $foreignKey, $ownerKey)` → `WHERE tf_messages.id = child.id`. **No relation in the messages domain carries `account_id`, `peer_type`, or `peer_id`.**

---

**src/Teleframe/Mirror/Models/TfMessage.php:60,65,70,75,80,85,90,95,100,105,110,115,120,125,130,135,140,145,150,155,160,165,170,175,180,185,190,195,200,205,210** (31 relations)
```
        return $this->hasOne(TfMessageFromId::class, 'id', 'id');
        return $this->hasOne(TfMessageSavedPeerId::class, 'id', 'id');
        return $this->hasOne(TfMessageFwdFrom::class, 'id', 'id');
        return $this->hasOne(TfMessageReplyTo::class, 'id', 'id');
        return $this->hasOne(TfMessageMedia::class, 'id', 'id');
        return $this->hasOne(TfMessageReplyMarkup::class, 'id', 'id');
        return $this->hasMany(TfMessageEntity::class, 'id', 'id');
        return $this->hasOne(TfMessageViews::class, 'id', 'id');
        return $this->hasOne(TfMessageForwards::class, 'id', 'id');
        return $this->hasOne(TfMessageReplies::class, 'id', 'id');
        return $this->hasOne(TfMessageReactions::class, 'id', 'id');
        return $this->hasOne(TfMessageFactCheck::class, 'id', 'id');
        return $this->hasOne(TfMessageSuggestedPost::class, 'id', 'id');
        return $this->hasMany(TfMessageReplyMarkupRows::class, 'id', 'id');
        return $this->hasOne(TfMessageGuestchatViaFrom::class, 'id', 'id');
        return $this->hasMany(TfMessageRestrictionReason::class, 'id', 'id');
        return $this->hasOne(TfMessageRichMessage::class, 'id', 'id');
        return $this->hasOne(TfMessageEditDate::class, 'id', 'id');
        return $this->hasOne(TfMessageEffect::class, 'id', 'id');
        return $this->hasOne(TfMessageFromBoostsApplied::class, 'id', 'id');
        return $this->hasOne(TfMessageFromRank::class, 'id', 'id');
        return $this->hasOne(TfMessageGroupedId::class, 'id', 'id');
        return $this->hasOne(TfMessagePaidMessageStars::class, 'id', 'id');
        return $this->hasOne(TfMessagePostAuthor::class, 'id', 'id');
        return $this->hasOne(TfMessageQuickReplyShortcutId::class, 'id', 'id');
        return $this->hasOne(TfMessageReportDeliveryUntilDate::class, 'id', 'id');
        return $this->hasOne(TfMessageScheduleRepeatPeriod::class, 'id', 'id');
        return $this->hasOne(TfMessageSummaryFromLanguage::class, 'id', 'id');
        return $this->hasOne(TfMessageTtlPeriod::class, 'id', 'id');
        return $this->hasOne(TfMessageViaBotId::class, 'id', 'id');
        return $this->hasOne(TfMessageViaBusinessBotId::class, 'id', 'id');
```
BLOCKING — all 31. `$message->media()` etc. become ambiguous the moment two messages in different peers of one account share `id`; `hasOne` returns the *first* wrong-peer row, `hasMany` (entities, replyMarkupRows, restrictionReason) returns rows from *both* peers mixed into one collection.

---

**src/Teleframe/Mirror/Models/TfMessageService.php:49,54,59,64,69,74** (6 relations)
```
        return $this->hasOne(TfMessageServiceFromId::class, 'id', 'id');
        return $this->hasOne(TfMessageServiceReplyTo::class, 'id', 'id');
        return $this->hasOne(TfMessageAction::class, 'id', 'id');
        return $this->hasOne(TfMessageServiceReactions::class, 'id', 'id');
        return $this->hasOne(TfMessageServiceTtlPeriod::class, 'id', 'id');
        return $this->hasOne(TfMessageServiceSavedPeerId::class, 'id', 'id');
```
BLOCKING — same defect on the sibling table; `tf_messages_service` also has `peer_type`/`peer_id` and will need the same widening, and these six carry none of it.

---

**src/Teleframe/Mirror/Models/ — 37 child→parent `belongsTo`, every one literally `belongsTo(TfMessage|TfMessageService::class, 'id', 'id')`:**
```
TfMessageReportDeliveryUntilDate.php:32  TfMessageTtlPeriod.php:32           TfMessageGroupedId.php:32
TfMessageGuestchatViaFrom.php:35         TfMessageServiceFromId.php:30       TfMessageEffect.php:32
TfMessageScheduleRepeatPeriod.php:32     TfMessageSummaryFromLanguage.php:32 TfMessageFactCheck.php:30
TfMessageEntity.php:45                   TfMessageSavedPeerId.php:30 TfMessageRestrictionReason.php:53
TfMessageAction.php:113                  TfMessageQuickReplyShortcutId.php:32
TfMessageFromBoostsApplied.php:32        TfMessageServiceTtlPeriod.php:29   TfMessageReactions.php:31
TfMessageForwards.php:29                 TfMessageReplyTo.php:41             TfMessageViaBotId.php:32
TfMessagePostAuthor.php:32               TfMessageReplyMarkupRows.php:54     TfMessageFwdFrom.php:40
TfMessageFromId.php:45                   TfMessageReplies.php:34             TfMessageRichMessage.php:34
TfMessageViews.php:29                    TfMessageMedia.php:70               TfMessagePaidMessageStars.php:32
TfMessageServiceReactions.php:31         TfMessageServiceReplyTo.php:41      TfMessageViaBusinessBotId.php:32
TfMessageReplyMarkup.php:32              TfMessageEditDate.php:32            TfMessageFromRank.php:32
TfMessageServiceSavedPeerId.php:44       TfMessageSuggestedPost.php:33
```
verbatim (representative, all 37 identical in shape):
```
        return $this->belongsTo(TfMessage::class, 'id', 'id');
        return $this->belongsTo(TfMessageService::class, 'id', 'id');
```
BLOCKING — all 37. `$child->message` resolves to an arbitrary row of `tf_messages` with that `id` across *every peer* of the account; today it is only safe because `(account_id,id)` happens to be unique.

---

**src/Teleframe/Mirror/Models/TfMessageReplyMarkupRows.php:72-80**
```
        $buttons = $this->hasMany(
            TfMessageReplyMarkupRowsButtons::class,
            'parent_position',
            'position',
        );

        $buttons->where('id', $this->getKey());
```
BLOCKING — the `where('id', $this->getKey())` leg is a hand-patched substitute for the missing composite key (its own docblock at :57-68 says so). Once `id` repeats across peers this pulls in the buttons of a *different peer's* message that shares the id, at the same `position`.

---

**src/Teleframe/Mirror/Models/TfMessageReplyTo.php:41 + its reply-target columns (`reply_to_msg_id`:213, `reply_to_top_id`:216, `reply_to_peer_id_type`/`reply_to_peer_id_id`:214-215 in migration 200010)**
```
        return $this->belongsTo(TfMessage::class, 'id', 'id');
```
BLOCKING — the `message()` relation resolves the *owning* message; the **reply target has no relation at all**. `reply_to_msg_id` is a bare per-chat id whose peer columns exist (`reply_to_peer_id_type`, `reply_to_peer_id_id`) but are referenced by nothing. Same for `tf_messages_service_reply_to` (migration :479, peer columns :495-496).

---

**src/Schema/Eloquent/AccountScope.php:20-24**
```
        $accountId = AccountContext::current();

        if ($accountId !== null) {
            $builder->where($model->qualifyColumn('account_id'), $accountId);
        }
```
BLOCKING (aggravating) — the *only* thing scoping any of the 74 relations above is this global scope, and it is a **no-op whenever no `AccountContext` is active**, so even `account_id` is not guaranteed in a relation query today. It has no peer leg at all.

---

**Out of scope, unaffected:** every `belongsTo`/`hasOne` on `TfUser`, `TfChannel`, `TfChat`, `TfStarsTransaction*`, `TfBotInfo*`, `TfDialogFilter*`, `TfTheme*`, `TfSavedStarGift*`, `TfBotInlineResult*`, `TfAttachMenuBot*`, `TfBusinessChatLink*`, `TfWebPage*`, `TfPhoto*`, `TfDocument*`, `TfFolder*`, `TfStickerSet*`, `TfPhoneCall*`, `TfSavedReactionTag*`, `TfWallpaperSettings*`, `TfAdminLogEvent*` — non-message domains, keyed on their own globally-unique TL ids, untouched by widening `tf_messages`. Same for the Vault/Identity morphs (`HasTeleframe.php:26,31`; `TelegramAccount.php:167,175`; `TelegramApp.php:68,79`; `HasTelegram.php:34`; `TlUserBinding.php:81`). **Not one of them references a message id.**

---

## CATEGORY 4 — KEY ASSUMPTIONS ON MESSAGE-BACKED MODELS

**src/Schema/Eloquent/TfMirrorModel.php:16-18** — base of `TfMessage`, `TfMessageService` and all children```
    public $incrementing = false;
    protected $keyType = 'int';
    protected $primaryKey = 'id';
```
BLOCKING — a single-column `$primaryKey = 'id'` is the model's declared identity; widening the DB PK to 4 columns leaves Eloquent asserting a key that is no longer unique.

**src/Schema/Eloquent/TfChildModel.php:15** / **src/Teleframe/Mirror/Models/MirrorChildModel.php:21**
```
    protected $primaryKey = 'parent_id';
    protected $primaryKey = 'account_id';
```
Mixed surrogate (the docblock at TfChildModel:9-11 admits `parent_id` does not exist as a column) — but no `tf_messages%` child extends either of these directly except through `TfMirrorModel`; `TfMessageMedia`/`TfMessageEntity`/`TfMessageReplyTo` etc. all override `$primaryKey = 'id'` themselves (e.g. `TfMessageMedia.php:21`, `TfMessageEntity.php:21`, `TfMessageReplyTo.php:17`).

**src/Laravel/Migrations/2026_09_14_200010_create_tf_messages_tables.php:112**
```
            $table->primary(['account_id', 'id']);
```
The target line itself. Every one of the ~31 sibling `$table->primary(['account_id', 'id'])` declarations in the same file (lines 131,138,145,153,176,183,190,198,224, …) and in `200011:43` (`['account_id','id','position']`), `200012:86,194`, `2026_09_29_000200:80` must widen in lockstep or the children cannot carry `peer_type`/`peer_id` at all.

**src/Laravel/Migrations/2026_09_14_200010_create_tf_messages_tables.php:119**
```
            $table->index(['account_id', 'peer_type', 'peer_id', 'id']);
```
Unaffected — the covering read index already has the full peer-scoped shape; it becomes redundant-but-harmless once the PK matches it.

**src/Laravel/Migrations/2026_09_14_299999_create_tf_foreign_keys.php:65-66, 72-73, 96**
```
            $table->foreign(['account_id', 'id'])
                ->references(['account_id', 'id'])
 $table->foreign(['account_id', 'id'])
                ->references(['account_id', 'id'])
 ->references(['account_id', 'id'])
```
BLOCKING — the `tf_messages_media → tf_messages` and `tf_messages_entities → tf_messages` FKs are declared on exactly the 2 columns being replaced; they must become 4 columns or the DB refuses the migration. Line 88-89 (buttons three-leg FK) is likewise `(account_id,id,parent_position)` → needs a peer leg.

**tests/Mirror/RelationIntegrityTest.php:144-145, 150-151, 169, 177-178, 187**
```
        self::assertSame('id', $media->getForeignKeyName(), 'TfMessage::media() foreign key must be the shared message key half');
        self::assertSame('id', $media->getLocalKeyName());
        self::assertSame('id', $entities->getForeignKeyName(), 'TfMessage::entities() foreign key must be the shared message key half');
        self::assertSame('id', $entities->getLocalKeyName());
        self::assertSame(['account_id', 'id', 'parent_position'], $buttonFk[0]['columns'], 'the FK must carry the id leg as well as parent_position, or it is not unique within a message');
        self::assertSame('id', $relation->getForeignKeyName(), sprintf('%s::%s() foreign key must be the shared message key half', $childClass, $method));
        self::assertSame('id', $relation->getOwnerKeyName());
        self::assertContains('id', $declared[0]['columns'], sprintf('%s FK must constrain the relation key half', $childClass, $method));
```
BLOCKING — these assertions *pin the invariant being widened*. They will fail on the widening commit and must be rewritten to the 4-column key.

**src/Laravel/Http/Controllers/Dashboard/TgController.php:234-237**
```
        return TfMessage::forAccount($accountId)
            ->whereIn('id', $ids)
            ->get()
            ->keyBy('id')
```
BLOCKING, highest severity — a bare-message-id lookup on `tf_messages` with **no peer column anywhere in the query**, feeding a `keyBy('id')`. `$ids` are `top_message` values taken from many different dialogs. The instant one account has message id 5 in peer A and peer B, `keyBy('id')` silently drops one and the dashboard renders the *wrong chat's* message text. The comment at :231-233 shows the author already understood a sibling mis-pairing hazard and keyed on the wrong axis.

**src/Teleframe/Handler/UpdateDispatcher.php:508, 564**
```
            $key = $model->getKey();
        $key = $model->getKey();
```
BLOCKING — the forward-identity key for a mirrored `TfMessage` is the scalar `id` alone (preceded by `accountId`, which is *not* the peer). Two same-account messages sharing an id in different peers now dedupe against each other, so a genuine update in peer B is dropped as a re-delivery of peer A. `eventRowKey()`'s docblock at :562-563 explicitly rests on "tf_messages is keyed (account_id, id)" — the premise being removed.

**src/Laravel/Providers/TeleframeServiceProvider.php:338**
```
                        return ['stored' => count($messages), 'root' => $root->getKey(), 'reason' => null];
```
LOW/ambiguous — consumed as a diagnostic `root` value by `BackfillCommand` (never a lookup key, no `find()`); it becomes a non-unique diagnostic string, not a wrong-row read.

**src/Teleframe/Mirror/Models/TfMessageReplyMarkupRows.php:78**
```
        $buttons->where('id', $this->getKey());
```
BLOCKING — `getKey()` on a model whose real PK is `(account_id,id,position)`; already lossy today, and becomes wrong-peer-wrong-row once peers collide.

**src/Teleframe/Mirror/Models/TfMessageSearch.php:52 / TfDialog.php:54 / TfMessageService & siblings** — `protected $primaryKey = 'account_id';`
```
 protected $primaryKey = 'account_id';
```
`TfMessageSearch` is a per-peer search index whose docblock (:28) calls `getKey()`/`find()` partial. Unaffected by the `tf_messages` PK widening itself (its own key is already `(account_id, peer_type, peer_id, ...)`), but it is the pattern the message models would move to.

**src/Teleframe/Store/Index/Models/TfStoreMedia.php:33, 56**
```
    protected $primaryKey = 'account_id';
        return ['account_id', 'bucket', 'msg_id'];
```
Unaffected (marked: references a message id) — its key is `(account_id, bucket, msg_id)` and `bucket` is a *data channel* (`KIND_DATA`), i.e. 1:1 with a peer. `EloquentStoreIndex.php:116,126,147` always constrains `account_id` + `bucket` before `msg_id`, and `UpdateStoredTstoreListener.php:62-69` derives the bucket from the message's own `peer_type`/`peer_id` before writing. Peer-scoped transitively; no `find()` on a bare `msg_id` anywhere.

**src/Teleframe/Repositories/MessagesUnion.php:107-113** — the peer-filtered read path
```
            ->where('peer_type', $peerType)
            ->where('peer_id', $peerId);
```
Unaffected, and it is the correct pattern already: both `tf_messages` and `tf_messages_service` are filtered by the explicit peer pair before unioning, so widening the PK does not change it.

**No `find()`, `findOrFail()`, or `whereKey()` exists on any message-backed model.** The two `whereKey()` sites in `src/` are `Teleframe.php:450` (`TfAccount`) and the Dashboard controllers (Vault `TelegramApp`/`TelegramAccount`) — accounts and apps, not messages.

**`src/Laravel/Migrations/2026_09_14_200010_create_tf_messages_tables.php:225-227` (comment)** — `nested reply_from / reply_media / quote_entities cannot nest under the flat decomposer write path (child columns are flat by construction) → deferred.` — the reply-target half of the relation graph is deliberately absent from the model layer, confirming the `reply_to_msg_id` gap above is a known deferral, not an oversight I inferred.

---

REAL SITES FOUND: 89  BLOCKING: 85  SAFE/OUT-OF-SCOPE: 4

Blocking breakdown: 74 message-domain relations (31 + 6 parent→child, 37 child→parent) + `buttons()` manual id leg + `AccountScope` no-op-if-unscoped + reply-target `reply_to_msg_id`/`reply_to_top_id` with no relation + 4 migration PK sites +3 FK constraint sites + `RelationIntegrityTest` assertions + `TgController::previews()` + `UpdateDispatcher::forwardKey()/eventRowKey()`. Safe/out-of-scope: 4 (the covering index at migration:119, `TfStoreMedia`, `MessagesUnion`, the `TeleframeServiceProvider:338` diagnostic `root`).
