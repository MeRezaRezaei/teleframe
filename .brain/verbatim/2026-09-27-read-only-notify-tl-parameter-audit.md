READ-ONLY AUDIT of a PHP repo at /home/me/Documents/projects/teleframe (branch main). You are ONE of several parallel auditors. Other agents share this worktree CONCURRENTLY and are also editing it.

⛔ ABSOLUTE: You must NOT edit, create, move or delete ANY file anywhere. Do not run any `git` command that writes (no add/commit/checkout/stash/apply). Do not run formatters, codemods, `composer install/update`, or anything that mutates the tree. Do not run the test suite, `composer verify`, or `php bin/scan-credentials.php`. Reading files and running read-only shell commands (rg, cat, php on a checker script) is all you need. If you believe a fix is required, DO NOT apply it — report it.

YOUR SLICE: `src/Teleframe/Notify/**` ONLY. Files known to contain call sites: BotApiTransport.php, DialogPeerResolver.php, MtProtoDocumentUploader.php, NotificationSender.php, UserScopeTransport.php.

BACKGROUND — the defect class being hunted:
`TLEncoder::encodeObject()` (src/Core/MTProto/TL/TLEncoder.php) iterates the registry's DECLARED field list and looks up each value in the caller's `$params` array BY NAME (`$args[$field['name']]`). So:
1. an UNDECLARED key in $params is SILENTLY DROPPED (never reaches the wire);
2. a MISSING required declared field makes encode THROW `RuntimeException: TLEncoder: missing field '<name>' for <constructor>`;
3. key ORDER in $params is irrelevant — the encoder reorders by declaration. DO NOT report key-ordering. Only NAMES matter;
4. a near-miss typo (e.g. `total_parts` vs declared `file_total_parts`) is worst: silently dropped AND the real field is then missing, so it throws.

CHECKER (already installed, use it via bash, always with a timeout):
```
cd /home/me/Documents/projects/teleframe && timeout -k 5 60 php /tmp/codeg-acp/564978-d16789d3/opencode/tlcheck.php --list '<method>'
cd /home/me/Documents/projects/teleframe && timeout -k 5 60 php /tmp/codeg-acp/564978-d16789d3/opencode/tlcheck.php '<method>' '<key1>' '<key2>' ...
```
`--list` prints every declared field with position and type. The 2nd form prints DECLARED or UNDECLARED per key. Exit 3 = method not in TLRegistry AT ALL (report separately as a distinct, possibly worse defect). The tool prints a harmless PHP Warning about `$signature` — expected, ignore it.

KNOWN SITES in your slice (from an initial grep — verify each AND find every other site in the whole directory):
- src/Teleframe/Notify/DialogPeerResolver.php:152  `$scope->call('messages.getDialogs', [...])`
- src/Teleframe/Notify/MtProtoDocumentUploader.php:172  `$this->scope->scope()->call($method, $params)` — HIGH PRIORITY: this is an UPLOAD path. Check very carefully for `total_parts` vs declared `file_total_parts`, and for `file_part`, `file_id`, `bytes`, `parts`, `md5_checksum`, `file_size`. Read the WHOLE file, including how `$params` is built (`$params = [...]`, array_merge, etc.).
- src/Teleframe/Notify/UserScopeTransport.php:335  `$scope->call($method, $params)` (generic passthrough)
- src/Teleframe/Notify/NotificationSender.php:124  `$this->transport->call($method, $params)` ; :135 `$this->messages->media(...)`
- src/Teleframe/Notify/BotApiTransport.php:38  `$this->bot->call($method, $params)` — determine whether this reaches the TLEncoder (MTProto) or the Bot HTTP API. If it is Bot API, say so explicitly with file:line evidence and it is not a TL defect.

NOTE: other agents are concurrently handling findings in `src/Teleframe/Notify/` for OTHER purposes, so be extra precise about your file:line evidence and quote the actual source lines you read.

Sweep the WHOLE `src/Teleframe/Notify/` directory for any other TL invocation: `->call(`, `->callMany(`, `['method' => ..., 'params' => ...]`, `->invoke(`, `->request(`, `->send(`, any `$params = [...]` array literal later passed to a call, and any place a method NAME is constructed as a string. Do not limit yourself to the grep list.

REPORT BACK, precisely:
1. COVERAGE AS A NUMBER: exact count of TL constructor call sites you enumerated in your slice, and how many distinct methods.
2. MISMATCHES: file:line, method, key sent, key that IS declared, the RAW tlcheck.php output as evidence, and the failure mode (silently dropped / throws with that exact message / harmless).
3. CLEAN: methods whose keys all checked out, with counts.
4. UNRESOLVED: anything you could not trace (spread, array_merge, $options, dynamic keys), with file:line and why.
5. METHODS NOT IN TLRegistry AT ALL (exit 3), with the exact tlcheck exit code and output.

Be exhaustive and exact. Report findings; do NOT fix anything.

I'll start by sweeping the whole Notify directory for TL invocations.

Found a likely mismatch. Let me verify against the registry source directly.

My earlier grep used `-r` (ripgrep *replace*) by mistake — redoing it correctly.

Sweep complete. Read-only throughout — no file was modified.

## 1. COVERAGE

**6 TL constructor call sites**, across **5 distinct TL methods** (plus 7 nested-constructor payloads verified as part of those sites).

| # | file:line | method | keys sent |
|---|---|---|---|
| 1 | `DialogPeerResolver.php:152` | `messages.getDialogs` | offset_date, offset_id, offset_peer, limit, hash |
| 2 | `UserScopeTransport.php:248` | `messages.sendMessage` | peer, message, random_id, **reply_to_msg_id**, entities |
| 3 | `UserScopeTransport.php:280` | `messages.sendMedia` | peer, media, message, random_id |
| 4 | `MtProtoDocumentUploader.php:89` | `upload.saveFilePart` | file_id, file_part, bytes |
| 5 | `MtProtoDocumentUploader.php:87` | `upload.saveBigFilePart` | file_id, file_part, **file_total_parts**, bytes |
| 6 | `PremiumProbe.php:88` | `users.getFullUser` | id |

Nested constructors also verified (they go through the same `encodeObject` recursion): `inputPeerEmpty` (`DialogPeerResolver.php:155`), `inputPeerUser`/`inputPeerChannel`/`inputPeerChat` (`DialogPeerResolver.php:242,249,250` via `InputPeer.php:19,32,44`), `inputMediaUploadedDocument`+`inputFile`+`documentAttributeFilename` (`MtProtoDocumentUploader.php:94-105`).

**Not TL — Bot HTTP API.** `BotApiTransport.php:38` `return $this->bot->call($method, $params);` delegates to `MeRezaRezaei\Teleframe\Bot\Services\BotClient` (`use` at line 7). `rg 'TLEncoder|TLRegistry|EncryptedConnection|UserAccountScope' src/Bot/Services/BotClient.php` returns **no matches** — no reachability to the encoder. Same for `NotificationSender.php:124`, which is a transport-dispatch seam, and `RateLimitPolicy.php:157`, a generic passthrough.

## 2. MISMATCHES

### DEFECT A — `reply_to_msg_id` silently dropped (forum-topic routing never reaches the wire)

`src/Teleframe/Notify/UserScopeTransport.php:238-241`:
```php
$thread = $params['message_thread_id'] ?? null;
if (is_int($thread) && is_int($thread) && $thread > 0) {
    $wire['reply_to_msg_id'] = $thread;
}
```
*(actual source, line 238 is `$thread = $params['message_thread_id'] ?? null;`, 239 `if (is_int($thread) && $thread > 0) {`, 240 `$wire['reply_to_msg_id'] = $thread;`)*

tlcheck raw output:
```
DECLARED   reply_to : InputReplyTo (pos 10 flagWord=flags.0)
UNDECLARED reply_to_msg_id  -> TLEncoder drops it silently; if it is a
            required field of messages.sendMessage the encode THROWS
            "TLEncoder: missing field '<declared>' for messages.sendMessage"
```

**Failure mode: SILENTLY DROPPED — and, critically, it does NOT throw.** The declared `reply_to` is optional/flag-gated (`flags.0`), so `TLEncoder.php:38-39` hits `continue` (`bit clear: absent, null, or explicit false`) and the encode *succeeds*. The registry line (`src/Core/MTProto/TL/Schema/UserScopeSchema.php:450`) is:
```
messages.sendMessage#fef48f62 flags:# no_webpage:flags.1?true ... peer:InputPeer reply_to:flags.0?InputReplyTo message:string random_id:long ...
```

**Root cause: a near-miss nesting conflation.** `reply_to_msg_id` *is* a real name — but it is a field of the **nested** `inputReplyToMessage` constructor (`pos 1: reply_to_msg_id : int`, `3bd4b7c2`), not of `messages.sendMessage`. The correct wire shape is `$wire['reply_to'] = ['_' => 'inputReplyToMessage', 'reply_to_msg_id' => $thread];`. The code lifted the inner field name onto the outer method. This is the worst failure mode in the class hierarchy: no exception, no log, no error — the reply-target bit is simply never set, so every forum-topic notification lands in General.

Blast radius extends past Notify: the same name is asserted in three tests (`tests/Notify/UserScopeSenderTest.php:91,279`, `tests/Notify/UserScopeTransportReachabilityTest.php:161` — "the topic id rides as the MTProto reply target"), so the suite currently *locks in* the broken shape via a stub scope that never reaches the encoder. Docs `docs/superpowers/specs/2026-09-27-notify-user-scope-sender-and-rate-limit.md:79,211` state the same wrong shape.

### DEFECT B — `users.getFullUser` sent a bare int where `InputUser` is declared

`src/Teleframe/Notify/PremiumProbe.php:88`:
```php
$response = ($this->call)('users.getFullUser', ['id' => $userId]);
```

tlcheck raw output:
```
  pos 0: id : InputUser
DECLARED   id : InputUser (pos 0)
```
The *name* `id` is declared, so this is a **type** defect, not a name defect — it does not show up as UNDECLARED.

**Failure mode: THROWS** `RuntimeException: TLEncoder: cannot encode InputUser from scalar` (from `TLEncoder.php:71` — `id` is not `Vector<`, matches no scalar arm, and `is_array(int)` is false). `inputUser` requires `user_id : long` + `access_hash : long` (both declared, both required), neither of which a bare id can supply — `PremiumProbe` has no hash source.

Reachability confirmed via the documented wiring, `src/Laravel/config/notify.php:97-100`:
```php
$this->app->bind(NotifyServiceProvider::PREMIUM_TRANSPORT_KEY, fn () =>
    fn (string $method, array $params): array =>
        app(\MeRezaRezaei\Teleframe\Laravel\Services\TeleframeClient::class)
            ->user()->mtproto->call($method, $params));
```
**Impact is masked:** `PremiumProbe::probe()` wraps the call in `catch (Throwable)` at line 91 and returns `PremiumStatus::unknown()` with a `debug`-level log. So the live premium probe is *structurally incapable* of succeeding over MTProto — it degrades to the static config flag forever, with no visible signal. The comment at `notify.php:91-92` ("users.getFullUser is MTProto — a bot token cannot call it") is right about the transport and wrong about the payload.

## 3. CLEAN

| method | keys | result |
|---|---|---|
| `messages.getDialogs` (site 1) | 5/5 | all DECLARED (pos 3-7) |
| `messages.sendMedia` (site 3) | 4/4 | all DECLARED (pos 8,10,11,12) |
| `upload.saveFilePart` (site 4) | 3/3 | all DECLARED (pos 0-2) |
| `upload.saveBigFilePart` (site 5) | 4/4 | all DECLARED (pos 0-3) |
| `messages.sendMessage` (site 2) | 5 sent → **4/5** | see Defect A |

`MtProtoDocumentUploader` is **clean and is the one file that got this right** — the `total_parts` vs `file_total_parts` trap was pre-empted. `MtProtoDocumentUploader.php:86` sends `$params['file_total_parts'] = $totalParts;` and the docblock (lines 24-29) explicitly records that the vault's older `total_parts` key is deliberately not copied. Confirmed: `total_parts` is UNDECLARED on `upload.saveBigFilePart`, and `file_total_parts` is the declared `pos 2`. The `$params` array is a plain literal (`MtProtoDocumentUploader.php:79-83`) with a single conditional key add — no `array_merge`, no spread, fully traceable. The `md5_checksum`/`file_size` keys are also confirmed UNDECLARED on the part methods, and correctly appear only inside the `inputFile` payload (line 100), where all four of `id`/`parts`/`name`/`md5_checksum` are DECLARED.

## 4. UNRESOLVED

- **`UserScopeTransport.php:233` `peer`** — value is `mixed`: either a host-supplied array passthrough (line 298, `if (is_array($chat) && $chat !== []) return $chat;` — the `peer` **key name** is declared, the nested constructor is whatever the host supplies) or the `peerResolver` output (line 308). Name is fine; nested shape is host-dependent and guarded only by a `_`-key existence check (line 310), not by a constructor-name check. Not a defect I can attribute to this slice.
- **`UserScopeTransport.php:245` `entities`** — `Vector<MessageEntity>`; the array is built upstream in `src/Teleframe/Message/`, outside my slice. `array_values()` is applied, so it is a list. Individual `MessageEntity` field names not traced (out of slice).
- **`UserScopeTransport.php:282` `media`** — declared `InputMedia`; the value is the injected uploader's return. I verified the *shipped* uploader (`MtProtoDocumentUploader.php:93-106`, all DECLARED) but the seam is `callable`, so a host uploader is unconstrained.
- **`RateLimitPolicy.php:157`** — `($this->call)($method, $params)` receives Bot-API method names from `NotificationSender.php:206,214` (`'sendDocument'`/`'sendMessage'`). Confirmed *not* a TL site: `UserScopeTransport.php:102` `CARRIED = ['sendMessage' => true, 'sendDocument' => true]` gates it and throws on anything else (line 192-198), so no Bot-API name can reach the encoder.
- **`NotificationSender.php:196-215`** — builds Bot-API-shaped `$params` (`chat_id`, `message_thread_id`, `text`, `entities`, `document`, `mime`, `caption`). Not TL keys; the translation is `UserScopeTransport`'s job. Note the `entities` value *is* threaded through unchanged and relies on the Message pipeline already emitting MTProto constructor names with UTF-16 offsets (asserted at `UserScopeTransport.php:69-72`).

## 5. METHODS NOT IN TLRegistry (exit 3)

**None.** All 14 constructors checked return **exit 0**: `messages.getDialogs`, `messages.sendMessage`, `messages.sendMedia`, `upload.saveFilePart`, `upload.saveBigFilePart`, `users.getFullUser`, `inputPeerEmpty`, `inputPeerUser`, `inputPeerChannel`, `inputPeerChat`, `inputFile`, `inputMediaUploadedDocument`, `documentAttributeFilename`, `inputReplyToMessage`.

---

**Recommendation: fix Defect A first.** It is the only one of the two that is completely invisible in production — no exception, no log, no failed send, just forum replies silently landing in the wrong topic. Defect B is strictly better behaved: it throws and is caught into `unknown()`. Neither was touched, per instructions.
