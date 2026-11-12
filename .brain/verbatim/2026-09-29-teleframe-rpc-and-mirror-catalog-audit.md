Repo: /home/me/Documents/projects/teleframe (PHP/Laravel Telegram package). READ-ONLY task. Do NOT edit, write, or create any file. Do NOT run git commands that mutate anything.

Two narrow questions. Use `timeout -k 5 30 <cmd>` on every shell command.

QUESTION 1 — RPC-result availability + accountId at the Laravel seam.
Read src/Laravel/Services/TeleframeClient.php fully. Determine precisely:
- For `dispatch(array $request)`: what Telegram account id (if any) is available at the moment the RPC result comes back? Trace: `dispatch()` calls `$this->user()` with no args, which builds a SessionData with `userId: $accountId` where $accountId is null. So does ANY account id exist on the returned scope / session / mtproto client at that point? Show file:line.
- Also check: does `SessionData` (src/Core/MTProto/SessionData.php) carry a user id getter? file:line.
- Is there any OTHER place in src/Laravel/ that performs an RPC call while a concrete `accountId` (an int, e.g. from TfAccount/TelegramAccount) is in scope? Grep for `->call(`, `->callMany(`, `->dispatch(` inside src/Laravel/ and report each site with file:line and what account id is in scope there. In particular look at src/Laravel/Console/DaemonCommand.php and src/Laravel/Services/UpdatePollerService.php.

QUESTION 2 — the catalog loader's tolerance of new keys.
Read src/Schema/Mirror/MirrorCatalog.php and src/Schema/Mirror/MirrorTableEntry.php and src/Schema/Mirror/MirrorNestedSource.php.
Report:
- Exactly which top-level keys of a catalog entry MirrorTableEntry reads (list them, file:line).
- Does MirrorCatalog::load() REJECT unknown top-level keys in a catalog entry, or silently ignore them? Quote the code.
- Where does `sources` get parsed into MirrorNestedSource objects — give the exact method + file:line, and show the shape of one MirrorNestedSource construction (how parentCtorMap and parentTlType are derived).
- Is `src/Schema/schema/mirror-catalog.json` treated as a GENERATED artifact anywhere? Grep src/Schema/Generator and bin/ and any generator that writes mirror-catalog.json. State plainly whether an agent may hand-edit it.
- List, from the live TL file at the PACKAGE ROOT `schema/sources/TL_telegram_v227.tl`, the exact line numbers and constructor definitions of: `userFull`, `chatFull`, `channelFull`, `botInfo`, `payments.savedStarGifts`, `savedStarGift`, `users.userFull`, `users.getFullUser`, `payments.getSavedStarGifts`.

RETURN a compact factual report with file:line for every claim. No recommendations, no code.

I'll read the files.

## QUESTION 1 — RPC-result availability + accountId at the Laravel seam

### `TeleframeClient::dispatch()` — what account id exists

`src/Laravel/Services/TeleframeClient.php:68` — `$this->user()->call($name, $request)` (mtproto branch); `:69` — `$this->bot()->call(...)` (bot-http branch, no account id at all, ever).

`user()` is called with **no arguments** (`:68`), so `$accountId` defaults to `null` (`:121`). Two branches:

- **`:140-141`** — if `$targetSession` is a string containing `:` (i.e. an exported session), `SessionData::importString()` runs. `src/Core/MTProto/SessionData.php:61` — `userId: (int) $parts[2] !== 0 ? (int) $parts[2] : null`. **A Telegram user id MAY exist here, but it came from the session blob, not from any caller-supplied accountId.**
- **`:143-147`** — otherwise `new SessionData(dcId:…, authKey:…, userId: $accountId)` with `userId: null`. **No account id exists at all.**

So: **no account id is guaranteed at the moment an RPC result comes back from `dispatch()`.** The returned `UserAccountScope` (`:161`, constructed at `src/Core/Services/UserAccountScope.php:30-33`) carries only `MTProtoClient $mtproto` + `SessionData $session` — the sole id source is `$scope->session->userId`, which is `null` on the raw-authkey path. `src/Core/Services/UserAccountScope.php:46-53` — `__get()` returns `null` for any name other than `session`.

### `SessionData` user-id getter

**No getter exists.** `src/Core/MTProto/SessionData.php:20` — the id is a public promoted constructor property `public ?int $userId = null`. Consumers read the property directly (`src/Laravel/Services/UpdatePollerService.php:408`, `:465`; `src/Schema/...` n/a). It also surfaces via `toArray()['user_id']` at `:85`. There is no `getUserId()`, `userId()`, or `accountId()` method on the class.

### RPC call sites inside `src/Laravel/` with an int `accountId` in scope

| file:line | call | account id in scope |
|---|---|---|
| `src/Laravel/Services/TeleframeClient.php:68` | `$this->user()->call($name, $request)` | **none** — `user()` called with no args |
| `src/Laravel/Services/TeleframeClient.php:69` | `$this->bot()->call($name, $request)` | **none** — bot token only |
| `src/Laravel/Services/TeleframeClient.php:94` | `$this->user()->mtproto->callMany($requests)` | **none** — same as :68 |
| `src/Laravel/Console/IngestGateCommand.php:141` | `new MtprotoChunkFetcher($client->user($accountId)->mtproto)` | **YES — a concrete int**; `$accountId` is the fetcher's `int $accountId` param (`:138` signature `static function (int $accountId)`). The RPC itself is deferred: `src/Teleframe/Ingest/MtprotoChunkFetcher.php:33` (`updates.getState`) and `:51` (`updates.getDifference`), both on `$this->client` — the id is baked into the `SessionData` at `TeleframeClient.php:146` but the fetcher never reads it. |
| `src/Laravel/Services/UpdatePollerService.php:219` | `$bot->call('getUpdates', …)` | **none** — `BotClient` in `pollBot(BotClient $bot, …)` (`:212`) |
| `src/Laravel/Services/UpdatePollerService.php:380` | `$user->call('updates.getState')` | **none at the call itself**; `bootstrapFromGetState(UserAccountScope $user)` (`:374`) never touches `userId`. The id is read *after* the call at `:408`/`:413` (`$user->getSession()->userId`) |
| `src/Laravel/Services/UpdatePollerService.php:468` | `$user->call('updates.getDifference', …)` | **read from the session, not in scope**: `:465` — `$accountId = $user->session->userId;` — null when the session never carried an id. This is the closest thing to an id-at-RPC-time in the whole repo, and it is a *Telegram user id from the session*, not a `TfAccount` id. |
| `src/Laravel/Services/TeleframeAuthService.php:152, 238, 307, 394, 397, 424, 486, 529` | `$user->call(…)` | **none** — pre-login; `user(session: $sessionData, …)` with no `accountId` (`:149`, `:421`, `:526`) |
| `src/Laravel/Http/Controllers/Dashboard/TelegramLoginController.php:248-253` | `$client->user(session:…, dcId:…, apiId:…, apiHash:…)` | **none** — no `accountId` named |
| `src/Laravel/Services/RelaySessionResolver.php:122` | `$client->user(session: $session, dcId: $dcId)` | **none** |
| `src/Laravel/NotifyServiceProvider.php:563` | `->user()` (factory, used for the notify client) | **none** |

`src/Laravel/Console/DaemonCommand.php` contains **no RPC call**. All hits for `dispatch(` there are Laravel **event** dispatch, not RPC: `:764` `BotAdded`, `:769` `AccountAdded`, `:790` `AccountRemoved`. `accountId` is a plain config int throughout (`:188`, `:333`, `:341`, `:426`, `:473`, `:758`; sourced from `TfAccount::query()` at `:400-408`, `'account_id' => (int) $row->id` at `:408`). The actual RPC-carrying worker is out of `src/Laravel/`: `src/Teleframe/Daemon/AccountWorker.php:276-278` — `->user(accountId: (int) ($config['account_id'] ?? 0) ?: null, session: $session, dcId: $dc)`. That is the **only** site in the package where a concrete `TfAccount` id is passed into a scope that then performs RPCs.

**Net answer: zero call sites in `src/Laravel/` perform an RPC with a concrete `TfAccount`-derived `accountId` in lexical scope.** The only two sites that read any account id do so from the session object, and that id is `null` on the raw-authkey construction path.

---

## QUESTION 2 — the catalog loader's tolerance of new keys

### Top-level keys `MirrorTableEntry` reads

All read in `MirrorCatalog::fromEntriesInto()`, `src/Schema/Mirror/MirrorCatalog.php:163-179`:

| key | line | how |
|---|---|---|
| `tl` | `:165` | `$e['tl']` |
| `ctors` | `:166` | `$e['ctors']` |
| `base` | `:167` | `$e['base']` |
| `bools` | `:168` | `$e['bools']` |
| `children` | `:169` | `$e['children']` |
| `key` | `:172` | `isset($e['key']) ? array_values(array_map('strval', (array) $e['key'])) : null` |
| `keyFrom` | `:175` | `isset($e['keyFrom']) ? array_map('strval', (array) $e['keyFrom']) : null` |
| `sources` | `:178` | `isset($e['sources']) ? self::readSources($e['sources']) : null` |

The table name itself is the **outer** JSON key (`$tfName`, `MirrorCatalog.php:162`).

### Unknown top-level keys: silently ignored

**Silently ignored. No rejection.** `fromEntriesInto()` (`:160-188`) is a pure read-by-known-name loop — there is no `array_diff_key`, no `array_key_exists` census, no unknown-key branch, and no whitelist anywhere in `MirrorCatalog.php` or `MirrorTableEntry.php`. Quoting the whole body of the reader (`:162-186`):

```php
foreach ($entries as $tfName => $e) {
    $entry = new MirrorTableEntry(
        $tfName,
        $e['tl'],
        $e['ctors'],
        $e['base'],
        $e['bools'],
        $e['children'],
        isset($e['key']) ? … : null,
        isset($e['keyFrom']) ? … : null,
        isset($e['sources']) ? self::readSources($e['sources']) : null,
    );
    …
}
```

Validation is **value-level, not key-level**: `assertEntryInvariants()` (`:248-312`) checks `ctors` non-empty (`:250`), `key` fillability (`:259-283`), `keyFrom` derivability (`:290-297`), nested sources (`:299`), and banned/null column shapes (`:301-311`). `assertInvariants()` (`:232-246`) checks `base[0]`. A new **top-level** key is never seen. By contrast, an unknown key **inside** a `sources` item *is* partly policed: `readSources()` (`:477-513`) requires `field` (`:481`), requires exactly one of `ctor`/`type` (`:490-494`), and defaults `context` to `[]` (`:505`) — but it too ignores any other sibling key.

Also note `MirrorCtorSplitter::apply()` runs before entry construction (`MirrorCatalog.php:142`) and injects a **synthetic `tf_messages_service` entry** (`src/Schema/Mirror/MirrorCtorSplitter.php:71`) built from five hardcoded keys (`:36-69`) — that injected entry has **no** `key`/`keyFrom`/`sources`.

### Where `sources` is parsed into `MirrorNestedSource`

- **JSON → normalized array:** `MirrorCatalog::readSources()` (static), `src/Schema/Mirror/MirrorCatalog.php:477-513`, invoked at `:178`.
- **array → `MirrorNestedSource`:** `MirrorCatalog::assertNestedSources()`, `src/Schema/Mirror/MirrorCatalog.php:384-391`, invoked from `assertEntryInvariants()` at `:299`. The instance is then indexed by every carrying parent ctor at `:392-394`.

**Derivation of `parentTlType` and `parentCtorMap`:**

- `parentLabel` comes straight from the JSON — `readSources()` `:496`: `$label = $hasCtor ? (string) $source['ctor'] : (string) $source['type'];` — and is passed positionally as the 2nd ctor arg at `:386`, landing in `MirrorNestedSource::$parentTlType` (`src/Schema/Mirror/MirrorNestedSource.php:53`). It is the **literal string the author wrote**, not something re-resolved; the scheme lookup that proves it real happens separately in `carriersForCtor()` (`:403-418`) or `carriersForType()` (`:425-451`).
- `parentCtorMap` is derived from the TL scheme, never from the JSON. `:357-361` picks the resolution mode; `carriersForCtor()` returns `[$ctorName => true]` (`:417`) after asserting the field exists (`:407`) and its `baseType()` equals the entry's `tlType` (`:410`); `carriersForType()` returns `$carriers[$ctor->name] = true` (`:447`) for every ctor of the named type that carries the field with a matching `baseType()`. Empty carriers → `MirrorSchemaException` (`:363-368`).
- The `param` arg is `paramFor($carriers, $field, $e->tlType)` (`:388`, defined `:459-471`) — the `TlParam` from the first carrier.

**One construction, as it appears in the live catalog** — `MirrorNestedSource` is built at `:384-391`; the shape it receives for a `payments.savedStarGifts` declaration would be:

```php
$resolved = new MirrorNestedSource(
    'tf_saved_star_gifts',                       // $e->tfName
    'payments.SavedStarGifts',                   // $source['parentLabel']  ← verbatim JSON 'type'
    'gifts',                                     // $source['field']        ← verbatim JSON
    TlParam(kind: 'vector', baseType: 'SavedStarGift'),
    ['savedStarGifts' => true],                  // $carriers, from the scheme
    [],                                          // $source['context'], default []
);
```

`context` is independently re-validated: every field must be a real param of **every** carrier (`:373-382`).

### Is `mirror-catalog.json` a generated artifact?

**No. It is hand-owned, and no generator writes it.**

- `src/Schema/Mirror/MirrorTableEntry.php:8` — `One hand-owned row of 'src/Schema/schema/mirror-catalog.json'`.
- `tests/Schema/MirrorCatalogShipsInMigrationsTest.php:16` — `is the curated, hand-owned source of truth`.
- `src/Laravel/SchemaArtifacts.php:43` — `public const CATALOG_RELATIVE = 'src/Schema/schema/mirror-catalog.json';` — a *locator* constant; the class resolves paths (`:56-60`) and never writes.
- Grep for writers: the only `file_put_contents` calls in the generator tree are `src/Schema/Generator/SchemaRegenerator.php:144, 224, 252, 432` — `schema-manifest.json`, migrations, and generated models. **None targets `mirror-catalog.json`.** No `bin/` script writes it either (`bin/regenerate` mentions the word "mirror" only in the path of the `.tl` sources dir, `bin/regenerate:17`).
- The file carries **no `<!-- @generated -->` / `@generated` marker** — `head -c 900` shows it begins directly with `{` / `"tf_attach_menu_bots"`.

**Plainly: an agent may hand-edit `src/Schema/schema/mirror-catalog.json`.** It is the authored artifact; everything else in `src/Schema/schema/` is pipeline output. Two classes do *augment* it in memory at load without touching the file — `MirrorCtorSplitter` (`MirrorCatalog.php:142`) synthesizes `tf_messages_service`, and `readSources`/`assertNestedSources` normalize `sources` — but neither writes back.

### TL constructors at the package root `schema/sources/TL_telegram_v227.tl`

Line numbers are in the live file (2872+ lines). All are single-line constructor definitions.

| requested | line | definition (condensed) |
|---|---|---|
| `chatFull` | **107** | `chatFull#2633421b flags:# can_set_username:flags.7?true has_scheduled:flags.8?true translations_disabled:flags.19?true id:long about:string participants:ChatParticipants chat_photo:flags.2?Photo notify_settings:PeerNotifySettings exported_invite:flags.13?ExportedChatInvite bot_info:flags.3?Vector<BotInfo> … stargifts… = ChatFull;` |
| `channelFull` | **108** | `channelFull#a04e8d3a flags:# … id:long about:string … bot_info:Vector<BotInfo> … stargifts_available:flags2.19?true … stargifts_count:flags2.18?int … = ChatFull;` |
| `userFull` | **263** | `userFull#6cbe645 flags:# … id:long about:flags.1?string settings:PeerSettings personal_photo:flags.21?Photo profile_photo:flags.2?Photo fallback_photo:flags.22?Photo notify_settings:PeerNotifySettings bot_info:flags.3?BotInfo pinned_msg_id:flags.6?int … stargifts_count:flags2.8?int … = UserFull;` |
| `botInfo` | **697** | `botInfo#4d8a0299 flags:# has_preview_medias:flags.6?true user_id:flags.0?long description:flags.1?string description_photo:flags.4?Photo description_document:flags.5?Document commands:flags.2?Vector<BotCommand> menu_button:flags.3?BotMenuButton privacy_policy_url:flags.7?string app_settings:flags.8?BotAppSettings verifier_settings:flags.9?BotVerifierSettings = BotInfo;` |
| `savedStarGift` | **2024** | `savedStarGift#41df43fc flags:# name_hidden:flags.0?true unsaved:flags.5?true refunded:flags.9?true can_upgrade:flags.10?true pinned_to_top:flags.12?true upgrade_separate:flags.17?true from_id:flags.1?Peer date:int gift:StarGift message:flags.2?TextWithEntities msg_id:flags.3?int saved_id:flags.11?long convert_stars:flags.4?long upgrade_stars:flags.6?long can_export_at:flags.7?int transfer_stars:flags.8?long can_transfer_at:flags.13?int can_resell_at:flags.14?int collection_id:flags.15?Vector<int> prepaid_upgrade_hash:flags.16?string drop_original_details_stars:flags.18?long gift_num:flags.19?int can_craft_at:flags.20?int = SavedStarGift;` |
| `payments.savedStarGifts` | **2026** | `payments.savedStarGifts#95f389b1 flags:# count:int chat_notifications_enabled:flags.1?Bool gifts:Vector<SavedStarGift> next_offset:flags.0?string chats:Vector<Chat> users:Vector<User> = payments.SavedStarGifts;` |
| `users.userFull` | **1508** | `users.userFull#3b6d152e full_user:UserFull chats:Vector<Chat> users:Vector<User> = users.UserFull;` |
| `users.getFullUser` | **2394** | `users.getFullUser#b60f5918 id:InputUser = users.UserFull;` |
| `payments.getSavedStarGifts` | **2872** | `payments.getSavedStarGifts#a319e569 flags:# exclude_unsaved:flags.0?true exclude_saved:flags.1?true exclude_unlimited:flags.2?true exclude_unique:flags.4?true sort_by_value:flags.5?true exclude_upgradable:flags.7?true exclude_unupgradable:flags.8?true peer_color_available:flags.9?true exclude_hosted:flags.10?true peer:InputPeer collection_id:flags.6?int offset:string limit:int = payments.SavedStarGifts;` |

Also relevant and adjacent: **line 291** — `messages.chatFull#e5d7d19c full_chat:ChatFull chats:Vector<Chat> users:Vector<User> = messages.ChatFull;` (a **distinct** TL type from `ChatFull`, so a `sources` declaration naming `ChatFull` as parent type would *not* validate against it — `carriersForType()` at `MirrorCatalog.php:425` only inspects constructors of the named type).
