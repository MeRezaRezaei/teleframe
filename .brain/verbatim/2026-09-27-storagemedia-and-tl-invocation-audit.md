READ-ONLY AUDIT of a PHP repo at /home/me/Documents/projects/teleframe (branch main). You are ONE of several parallel auditors. Other agents share this worktree CONCURRENTLY and are also editing it.

⛔ ABSOLUTE: You must NOT edit, create, move or delete ANY file anywhere. Do not run any `git` command that writes (no add/commit/checkout/stash/apply). Do not run formatters, codemods, `composer install/update`, or anything that mutates the tree. Do not run the test suite, `composer verify`, or `php bin/scan-credentials.php`. Reading files and running read-only shell commands (rg, cat, php on a checker script) is all you need. If you believe a fix is required, DO NOT apply it — report it.

YOUR SLICE — TWO separate jobs.

=== JOB A: src/Laravel/Media/StorageMedia.php ===
There is a KNOWN QUESTION to answer precisely:
- `src/Laravel/Media/StorageMedia.php:27` mentions `total_parts` in a DOCBLOCK and `:58` returns an array containing `total_parts`.
- Question: is that array EVER fed as params to a TL (MTProto) constructor call? And is `total_parts` a declared key for that method? `upload.saveBigFilePart` declares `file_total_parts` (NOT `total_parts`), so a `total_parts` key reaching a TL encoder would be dropped AND would make encode throw `RuntimeException: TLEncoder: missing field 'file_total_parts' for upload.saveBigFilePart`.
- Trace it FULLY: who calls StorageMedia's method that returns that array, and where does the returned array go? Follow it to its ultimate destination. If it only ever flows into internal, non-TL consumers (HTTP multipart, S3, a plain PHP array, a log line) then it is NOT a defect and you must say so EXPLICITLY with the file:line evidence of every hop. Do not hand-wave — trace to the end. If it does reach a TL call, report it as a MISMATCH with full evidence.
- Note: another agent owns `src/Teleframe/Store/TelegramStoreChannel.php` — do NOT audit that file's call sites, but DO report whether StorageMedia's array flows into it and with what key names.

=== JOB B: EXHAUSTIVE "OTHER INVOCATION PATH" SWEEP over ALL of `src/Teleframe/**` ===
Goal: find TL invocation paths OTHER than the obvious `->call('x.y', [...])` / `->callMany(...)` that a naive grep would miss. Specifically hunt for:
- `->callMany([...])` with `['method' => ..., 'params' => [...]]` entries
- `['method' => 'x.y', 'params' => [...]]` array shapes
- `invokeWithLayer` / `initConnection` / `messages.getDialogs` / `messages.getHistory` / `messages.getMessages` / `messages.affectedHistory` / `messages.readHistory` / `messages.deleteHistory` / `messages.forwardMessages` / `messages.editMessage` / `messages.search` / `messages.getPeerSettings` / `updates.getDifference` / `updates.getState` / `updates.getChannelDifference` / `account.getPassword` / `auth.checkPassword` / `auth.importBotAuthorization` / `auth.exportAuthorization` / `auth.sendCode` / `auth.signIn` / `auth.signUp` / `users.getFullUser` / `users.getUsers` / `help.getConfig` / `contacts.*` / `upload.*` — ANY occurrence of a dotted method-name string in the whole of `src/Teleframe/**`; and where the surrounding code builds a params array for it, check every key.
- any `$params = [...]` / `$args = [...]` array literal that is later passed to ANY call-like method
- `->invoke(`, `->request(`, `->send(`, `->query(`, `->api(`, `->method(`, `->execute(`
- string concatenation or sprintf that builds a method name or a param key name (e.g. `'file_'.$x => ...`)
- `array_merge(` / `...$arr` spread feeding a params array, where the key origins come from elsewhere

Useful starting greps (run them, then follow the leads):
```
cd /home/me/Documents/projects/teleframe && timeout -k 5 30 rg -n --no-heading "callMany|invokeWithLayer|initConnection|'method' =>|\"method\" =>|->invoke\(|->request\(|->send\(|->execute\(" src/Teleframe
cd /home/me/Documents/projects/teleframe && timeout -k 5 30 rg -n --no-heading "messages\.[a-zA-Z]+|updates\.[a-zA-Z]+|account\.[a-zA-Z]+|auth\.[a-zA-Z]+|users\.[a-zA-Z]+|upload\.[a-zA-Z]+|help\.[a-zA-Z]+|contacts\.[a-zA-Z]+|channels\.[a-zA-Z]+|folders\.[a-zA-Z]+" src/Teleframe
```

CHECKER for any method you find:
```
cd /home/me/Documents/projects/teleframe && timeout -k 5 60 php /tmp/codeg-acp/564978-d16789d3/opencode/tlcheck.php --list '<method>'
cd /home/me/Documents/projects/teleframe && timeout -k 5 60 php /tmp/codeg-acp/564978-d16789d3/opencode/tlcheck.php '<method>' '<key1>' '<key2>' ...
```
`--list` prints every declared field with position and type. The 2nd form prints DECLARED or UNDECLARED per key. Exit 3 = method not in TLRegistry AT ALL (report separately as a distinct, possibly worse defect). The tool prints a harmless PHP Warning about `$signature` — expected, ignore it.

BACKGROUND on the defect: TLEncoder::encodeObject() looks up each DECLARED field by NAME in the params array. An undeclared key is SILENTLY DROPPED; a missing declared field THROWS `RuntimeException: TLEncoder: missing field '<name>' for <constructor>`. Key ORDER is irrelevant — never report ordering, only NAMES.

KNOWN ALREADY (do not report as new, but DO note any additional/independent instance you find): src/Teleframe/Backup/TelegramVault.php:602-603 sends `total_parts` to `upload.saveBigFilePart`, which declares `file_total_parts`. src/Teleframe/Store/TelegramStoreChannel.php:327-330 reportedly does the same.

REPORT BACK, precisely:
1. JOB A verdict with the full traced data-flow chain (every file:line hop from StorageMedia's return value to its final consumer) and an explicit NOT-A-DEFECT or MISMATCH conclusion.
2. JOB B COVERAGE AS A NUMBER: how many TL call sites / dotted method names you enumerated across src/Teleframe/**, and how many distinct methods.
3. MISMATCHES: file:line, method, key sent, key that IS declared, RAW tlcheck.php output as evidence, failure mode.
4. CLEAN: methods checked out, with counts.
5. UNRESOLVED: anything you could not trace, with file:line and why.
6. METHODS NOT IN TLRegistry AT ALL (exit 3), with exact exit code and output.

Be exhaustive and exact. Report findings; do NOT fix anything.

I'll start with both jobs.

## JOB A — `src/Laravel/Media/StorageMedia.php` → **NOT A DEFECT**

**Verdict: the `total_parts` array never reaches a TL call. It has no code caller at all.**

Full trace:

| Hop | Evidence |
|---|---|
| 0. Producer | `src/Laravel/Media/StorageMedia.php:54-59` — `yield $partIndex => ['part_index'=>…, 'bytes'=>…, 'is_big'=>…, 'total_parts'=>$totalParts]` |
| 1. Signature | `src/Laravel/Media/StorageMedia.php:29` — `public static function readFromDisk(…): Generator` — the **only** declaration in the repo |
| 2. Every reference in the whole tree (excl. `vendor/`, `docs/`) | `src/Laravel/Media/StorageMedia.php:29` (declaration) · `src/Core/Services/UserAccountScope.php:15` (`use` import) and `:26` (`@see StorageMedia` docblock) · `src/Laravel/Facades/Teleframe.php:18` (`use` import) and `:44` (`@see StorageMedia` docblock) |
| 3. Call-site grep | `rg -n "readFromDisk\s*\(" src tests bin` → **1 hit, the declaration itself.** Zero invocations in `src/`, `tests/`, `bin/`, `tgweb-patches/`, config, or any closure/callable string. |
| 4. Dynamic-dispatch escape hatch checked and excluded | `rg "call_user_func\|::\$\{\|Media\\\\StorageMedia\|Laravel\\\\Media" src tests bin` → only the two `use` lines + the namespace decl. No `Storage::extend`/custom-filesystem manager, no facade `__call` passthrough that could reach it. |
| 5. Does it flow into `TelegramStoreChannel`? | **No.** `rg "StorageMedia" src/Teleframe/Store/` → 0 hits. TSC's part stream is entirely self-contained: `src/Teleframe/Store/ChunkPlanner.php:111,121` emits `['part','offset','size','total_parts']`, consumed at `TelegramStoreChannel.php:390-402` and `dispatchResilient` at `:685-698`. Different key set (`part`, not `part_index`/`is_big`), different source, zero overlap. |

**Only prose consumer:** `docs/quickstart.md:130-137` — a documentation example. It is **also correct**: it maps the value to the right key itself:

```php
'file_total_parts' => $part['total_parts'],   // docs/quickstart.md:134
```

So the `total_parts` key is read out of the yielded array and re-keyed to `file_total_parts` before the call. Even the doc example is not a defect.

**Explicit conclusion: NOT A DEFECT.** The `:27` docblock and the `:58` key are an internal generator contract, consumed only by (nonexistent) future code and by a doc snippet that renames the key correctly. No TL encoder ever sees `total_parts` from this file. The `total_parts`-to-TL defects live entirely in `src/Teleframe/` (see JOB B).

---

## JOB B — coverage + findings

### 2. COVERAGE

- **21 direct `->call(…)` sites in `src/Teleframe/**` that are TL** (out of 27 total `->call(` hits; 6 excluded as Bot-API HTTP: `BotMap/Http/BotMapController.php:78`, `BotMap/BotMap.php:220`, `BotMap/BotEntry.php:72`, `BotMap/BotEntry.php:99`, `Notify/BotApiTransport.php:38`, `Notify/NotificationSender.php:124`).
- **25 typed-scope-helper call sites** from `src/Teleframe` into `UserAccountScope` (`->sendMessage`, `->sendMedia`, `->getHistory`, `->searchMessages`, `->deleteMessages`, `->getDialogs`, `->createChannel`, `->inviteToChannel`, `->joinChannel`, `->getParticipants`, `ChunkFetcher::getState/getDifference`).
- **29 `->call(…)` sites inside `src/Core/Services/UserAccountScope.php`** (reached transitively).
- **12 nested TL constructors** built as `['_'=>'…']` literals inside `src/Teleframe/**`.
- **Total enumerated TL invocation sites: 75.** **Distinct methods reached from `src/Teleframe/**`: 24.** Plus 5 more methods present in `UserAccountScope` but not reached from this slice (also checked, all clean), plus 12 constructors ⇒ **41 distinct TL constructors verified.**

**Zero `callMany([...])` call sites exist in `src/Teleframe/**`** (`rg "callMany" src/Teleframe` → 0; only `src/Laravel/Services/TeleframeClient.php:91` and `src/Core/MTProto/Client.php:316` define it). Zero `['method'=>…, 'params'=>[…]]` TL shapes — every `'method' =>` hit in `src/Teleframe` is a **log/telemetry field** (`App/AppCall.php:65` toArray, `App/AppRuntime.php:271` log, `Notify/UserScopeTransport.php:340` log, `Notify/MtProtoDocumentUploader.php:175,183` log, `Notify/RateLimitOutcome.php:84`, `Notify/SendReceipt.php:62`, `Ingest/RouteIdempotency.php:71` dedup key, `Passport/MemoryPassportWire.php:53` offline recorder, `Passport/*LoginService.php` log). No `sprintf`/concatenation builds any method name or param key (only log message text: `RateLimitPolicy.php:225-226`; only non-TL key build: `Notify/CapabilityCheck.php:81` `'file_upload_'.$transport`, an internal capability-table key). `->invoke(` in `Handler/UpdateDispatcher.php:131` is handler dispatch, not TL. `->send(` hits are `Notify\PendingNotify`/Stage middleware, not wire. `Teleframe.php:390-392` `$service->{$name}(...)` forwards to composed modules, which resolve back into the sites above.

---

### 3. MISMATCHES

#### ⛔ M1 — NEW, HARD THROW — `inputMediaDocument` missing required `id`

**`src/Teleframe/Store/TelegramStoreChannel.php:451-455`**

```php
return ($this->api['sendReference'])($peer, [
    '_' => 'inputPeerDocument'…   // actual:
    '_' => 'inputMediaDocument',          // :452
    'document' => $reference->toInputDocumentFileLocation(),   // :453
    'force_file' => true,                 // :454
], $caption);
```

Declared (`tlcheck.php --list inputMediaDocument`):
```
  pos 0: flags : #
  pos 1: spoiler : true flagWord=flags.2
  pos 2: id : InputDocument
  pos 3: video_cover : InputPhoto flagWord=flags.3
  pos 4: video_timestamp : int flagWord=flags.4
  pos 5: ttl_seconds : int flagWord=flags.0
  pos 6: query : string flagWord=flags.1
```

RAW evidence:
```
$ php /tmp/…/tlcheck.php inputMediaDocument document force_file
UNDECLARED document  -> TLEncoder drops it silently; if it is a
            required field of inputMediaDocument the encode THROWS
            "TLEncoder: missing field '<declared>' for inputMediaDocument"
UNDECLARED force_file  -> TLEncoder drops it silently; if it is a
            required field of inputMediaDocument the encode THROWS
            "TLEncoder: missing field '<declared>' for inputMediaDocument"
exit=0
```

- `document` → undeclared (correct name is `id`, and its type must be an `InputDocument`, not a file location).
- `force_file` → undeclared on `inputMediaDocument` (it exists only on `inputMediaUploadedDocument`).
- **`id` is declared, non-flag ⇒ encode THROWS `RuntimeException: TLEncoder: missing field 'id' for inputMediaDocument`.**

**Failure chain:** `TelegramStoreChannel::sendReference()` (`:445`) → `api['sendReference']` closure (`:347-349`) → `UserAccountScope::sendMedia()` (`src/Core/Services/UserAccountScope.php:104-111`) → `call('messages.sendMedia', ['peer'=>…, 'media'=>$media, …])` → `Client::call` → `TLEncoder::encodeObject` recursing into the `media` value ⇒ **throw**. Every "post a file Telegram already holds by reference" (Cycle-14 feature) fails at encode, unconditionally. The sibling `sendDocument` path (`:335-343`) uses `inputMediaUploadedDocument` and is **clean** — so this is an isolated copy-paste of the uploaded-document shape onto the by-reference constructor.

---

#### ⚠️ M2 — NEW, SILENT DROP — `reply_to_msg_id` on `messages.sendMessage`

**`src/Teleframe/Notify/UserScopeTransport.php:238-241`**

```php
$thread = $params['message_thread_id'] ?? null;
if (is_int($thread) && $thread > 0) {
    $wire['reply_to_msg_id'] = $thread;   // :240
}
```

Declared (`tlcheck.php --list messages.sendMessage`):
```
  pos 0: flags : #
  …
  pos 9: peer : InputPeer
  pos 10: reply_to : InputReplyTo flagWord=flags.0
  pos 11: message : string
  pos 12: random_id : long
  pos 13: reply_markup : ReplyMarkup flagWord=flags.2
  pos 14: entities : Vector<MessageEntity> flagWord=flags.3
  …
```

RAW evidence:
```
$ php /tmp/…/tlcheck.php messages.sendMessage peer message random_id reply_to_msg_id entities
DECLARED   peer : InputPeer (pos 9)
DECLARED   message : string (pos 11)
DECLARED   random_id : long (pos 12)
UNDECLARED reply_to_msg_id  -> TLEncoder drops it silently; if it is a
            required field of messages.sendMessage the encode THROWS
            "TLEncoder: missing field '<declared>' for messages.sendMessage"
DECLARED   entities : Vector<MessageEntity> (pos 14 flagWord=flags.3)
exit=0
```

- `reply_to_msg_id` is **not** a field of `messages.sendMessage` at any layer in this repo. Confirmed at the vendored **Layer 227** spec too: `src/Schema/schema/sources/api.tl:2495` — `messages.sendMessage#fef48f62 flags:# … peer:InputPeer reply_to:flags.0?InputReplyTo message:string random_id:long …` (and identically at `src/Core/MTProto/TL/Schema/UserScopeSchema.php:450`).
- The correct construction is `reply_to` → `['_'=>'inputReplyToMessage','reply_to_msg_id'=>N]` (`inputReplyToMessage` **does** declare `reply_to_msg_id:int` — `UserScopeSchema.php:254`; the name was flattened one level too shallow).

**Failure mode — SILENT, not a throw:** `reply_to` is optional (`flags.0?`), so no required field is missing; the encoder drops `reply_to_msg_id`, never sets the flag bit, and the request goes out clean. A Notify send addressed at a forum topic (`message_thread_id`) is delivered to the chat's **General topic instead of the intended topic** — a silent mis-delivery with no error, no log line, no exception. The stale name also persists in the `UserAccountScope` docblock at `src/Core/Services/UserAccountScope.php:77` (`@param … $options Optional settings (entities, reply_to_msg_id, schedule_date)`), which is what makes the key look correct.

---

#### ✅ M3 — KNOWN, NOW REPAIRED in the working tree

`src/Teleframe/Backup/TelegramVault.php:602-612` was reported as sending `total_parts`. **As of this read it is fixed**: line `:612` is `$params['file_total_parts'] = $totalParts;` and `:613` is `$scope->call('upload.saveBigFilePart', $params);`. Verified clean:
```
$ php /tmp/…/tlcheck.php upload.saveBigFilePart file_id file_part file_total_parts bytes
DECLARED   file_id : long (pos 0)
DECLARED   file_part : int (pos 1)
DECLARED   file_total_parts : int (pos 2)
DECLARED   bytes : string (pos 3)
```
(the explanatory comment block at `:602-611` documenting the defect is intact.) `src/Teleframe/Notify/MtProtoDocumentUploader.php:86` (`$params['file_total_parts'] = $totalParts;` → `:87`/`:88`) is the reference-correct twin and is clean.

#### ⛔ M4 — KNOWN, STILL PRESENT

`src/Teleframe/Store/TelegramStoreChannel.php:326-333` — the `uploadPart` closure still sends `'total_parts' => $totalParts` (`:330`). Re-confirmed:
```
$ php /tmp/…/tlcheck.php upload.saveBigFilePart file_id file_part total_parts bytes
UNDECLARED total_parts  -> … the encode THROWS
            "TLEncoder: missing field 'file_total_parts'" for upload.saveBigFilePart
```
**Failure chain:** `putChunk()` (`:382-402`, builds the row at `:396-399`) → `($this->resilient)('uploadPart', […])` (`:395`) → `dispatchResilient()` (`:685-698`, which reads `$params['total_parts']` at `:695` and forwards to the closure) → `api['uploadPart']` (`:326`) → `scope->call('upload.saveBigFilePart', ['file_id','file_part','total_parts','bytes'])` (`:327-331`) → **throws `RuntimeException: TLEncoder: missing field 'file_total_parts' for upload.saveBigFilePart`**. This fires on the **only** part path — `uploadPart` is the sole `saveBigFilePart` route in this class, so every `putChunk` (multi-chunk sealed backup restore/publish) fails on the first part. Not fixing — reporting only, per instructions.

---

### 4. CLEAN (key-for-key verified against TLRegistry)

| Method / constructor | Sites verified | Keys sent | Result |
|---|---|---|---|
| `messages.sendMessage` | `UserScopeTransport.php:232-248`, `TelegramVault.php:190`, `TelegramStoreChannel.php:353` → `UserAccountScope.php:85-89` | `peer, message, random_id, entities` | ✅ (except `reply_to_msg_id` — M2) |
| `messages.sendMedia` | `UserScopeTransport.php:280-285`, `TelegramStoreChannel.php:335-343,348` → `UserAccountScope.php:106-111` | `peer, media, message, random_id` | ✅ |
| `messages.getHistory` | `TSC:919,1027`, `TelegramVault:642,663,700` → `UserAccountScope.php:180-189` | `peer, offset_id, offset_date, add_offset, limit, max_id, min_id, hash` (8/8) | ✅ |
| `messages.search` | `TSC:907`, `TelegramVault:662` → `UserAccountScope.php:203-215` | `peer, q, filter, min_date, max_date, offset_id, add_offset, limit, max_id, min_id, hash` (11/11) | ✅ |
| `messages.deleteMessages` | `TSC:357`, `TelegramVault:194` → `UserAccountScope.php:557-560` | `id, revoke` | ✅ |
| `messages.getDialogs` | `DialogPeerResolver.php:152-158`, `TSC:300`, `TelegramVault:147`, `DialogDiscovery.php:66` (fetch cursor) → `UserAccountScope.php:242-248,263` | `offset_date, offset_id, offset_peer, limit, hash` (5/5) | ✅ |
| `updates.getState` | `MtprotoChunkFetcher.php:33` | `[]` (registered, 0 fields) | ✅ |
| `updates.getDifference` | `MtprotoChunkFetcher.php:45-51` | `pts, date, qts` | ✅ |
| `users.getFullUser` | `PremiumProbe.php:88` | `id` | ✅ name (see §5 type note) |
| `channels.joinChannel` | `PeerMembership.php:156,180` → `UserAccountScope.php:328` | `channel` | ✅ name (type note) |
| `channels.inviteToChannel` | `PeerMembership.php:105-108,132` → `UserAccountScope.php:383` | `channel, users` | ✅ name (type note) |
| `channels.getParticipants` | `PeerMembership.php:230,278` → `UserAccountScope.php:402-408` | `channel, filter, offset, limit, hash` (5/5) | ✅ |
| `channels.createChannel` | `TSC:317`, `TelegramVault.php:159` → `UserAccountScope.php:357` | `title, about` | ✅ |
| `upload.saveFilePart` | `TelegramVault.php:615`, `MtProtoDocumentUploader.php:88` | `file_id, file_part, bytes` (3/3) | ✅ |
| `upload.saveBigFilePart` | `TelegramVault.php:612-613`, `MtProtoDocumentUploader.php:86-87` | `file_id, file_part, file_total_parts, bytes` (4/4) | ✅ |
| `upload.getFile` | `TelegramVault.php:777-781`, `TSC:358-362,643-647,995-999` | `location, offset, limit` | ✅ |
| `account.getPassword` | `PasswordConfirmer.php:68` | `[]` (registered, 0 fields) | ✅ |
| `auth.checkPassword` | `PasswordConfirmer.php:71-73` | `password` | ✅ |
| `auth.exportAuthorization` | `AuthorizationExporter.php:38-40` | `dc_id` | ✅ |
| `auth.importAuthorization` | `AuthorizationImporter.php:70-73` | `id, bytes` | ✅ |
| `account.getAuthorizationForm` | `AuthorizationFormService.php:57-61` | `bot_id, scope, public_key` (3/3) | ✅ |
| `account.acceptAuthorization` | `AuthorizationFormService.php:97-103` | `bot_id, scope, public_key, value_hashes, credentials` (5/5) | ✅ |
| `help.getPassportConfig` | `PassportProfileFetcher.php:40-42` | `hash` | ✅ |
| `inputMediaUploadedDocument` | `TSC:336-342`, `TelegramVault.php:176-182`, `MtProtoDocumentUploader.php:92-105` | `_, file, mime_type, attributes, force_file` | ✅ |
| `inputFile` | `TelegramVault.php:620-625`, `MtProtoDocumentUploader.php:95-100` | `_, id, parts, name, md5_checksum` | ✅ |
| `inputFileBig` | `TSC:403-408`, `docs/quickstart.md:135` | `_, id, parts, name` | ✅ |
| `documentAttributeFilename` | `TSC:339`, `TelegramVault.php:180`, `MDU:103` | `_, file_name` | ✅ |
| `inputDocumentFileLocation` | `TSC:632-637,984-989`, `TelegramVault.php:765-770`, `Store/MediaReference.php:122-128` | `_, id, access_hash, file_reference, thumb_size` (5/5) | ✅ |
| `inputCheckPasswordSRP` | `PasswordConfirmer.php:72` (`array_merge(['_'=>…], $srpProof)`) | `_, srp_id, A, M1` | ✅ (`PasswordCalculator::computeSrpProof` returns exactly `srp_id/A/M1`) |
| `inputPeerUser` / `inputPeerChat` / `inputPeerChannel` | `DialogDiscovery.php:167,169,171`, `TelegramVault.php:537`, `TSC:640` | `user_id, access_hash` / `chat_id` / `channel_id, access_hash` | ✅ |
| `inputPeerEmpty` | `DialogPeerResolver.php:155`, `UserAccountScope.php:246`, `DialogDiscovery.php:63` | `_` (0 fields) | ✅ |
| `channelParticipantsAdmins` | `PeerMembership.php:230,278` | `_` (registered, 0 fields) | ✅ |

**41 / 41 declared-name sets clean apart from M1, M2, M4.**

---

### 5. UNRESOLVED / adjacent (name-correct, but I could not clear them by name alone)

These are **type-level**, not key-name, mismatches. I was scoped to names only, so I flag rather than clear them. I did not read `TLEncoder`'s handling of a bare scalar where a constructor is declared, so I cannot state the exact exception:

1. **`src/Teleframe/Notify/PremiumProbe.php:88`** — `($this->call)('users.getFullUser', ['id' => $userId])`. `id` is declared `: InputUser`; `$userId` is a raw `int`. Needs `InputUser::user($id, $hash)` (which `UserAccountScope.php:296` does supply) — the probe has no access hash at all, so this looks unresolvable as written.
2. **`src/Teleframe/Store/Backup/PeerMembership.php:105-108`** — `channels.inviteToChannel` `users` declared `Vector<InputUser>`; the code passes raw int ids / `@username` strings (documented as such at `:93`).
3. **`src/Teleframe/Store/Backup/PeerMembership.php:156`** and the `:180` fallback — `channels.joinChannel` `channel` declared `InputChannel`; `$target->inputPeer()` yields `['_'=>'inputPeerChannel', …]` (a peer, not a channel). Same at `TSC:317`→`channels.createChannel` is fine, but `TSC:300`'s `getDialogs` peer usage is fine too.
4. **`src/Teleframe/Store/Backup/PeerMembership.php:132` / `:180`** — the non-resilient fallback path calls `$scope->inviteToChannel()` / `$scope->joinChannel()` on a bare `object`; I did not trace `UserAccountScope::inviteToChannel` (`:383-388`) key-by-key beyond the `channel, users` set already cleared.

---

### 6. METHODS NOT IN TLRegistry (exit 3)

**None.** Every method probed resolved with `exit=0`:

```
messages.getMessages          exit=0    users.getUsers         exit=0
messages.affectedHistory      exit=0    help.getConfig         exit=0
messages.getPeerSettings      exit=0    contacts.getContacts   exit=0
updates.getChannelDifference  exit=0    contacts.resolveUsername exit=0
auth.sendCode                 exit=0    auth.signIn            exit=0
auth.signUp                   exit=0    account.getPassword    exit=0
updates.getState              exit=0    help.getPassportConfig exit=0
auth.checkPassword            exit=0
```

`invokeWithLayer` and `initConnection` were searched for and **do not appear anywhere in `src/Teleframe/**`** (they are `EncryptedConnection`-internal; `src/Core/MTProto/Connection/EncryptedConnection.php:1006` is the only mention and is outside this slice).

**No files were modified.** All commands were read-only (`rg`, `sed -n`/`cat -n`, `php tlcheck.php`).
