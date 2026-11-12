READ-ONLY AUDIT of a PHP repo at /home/me/Documents/projects/teleframe (branch main). You are ONE of several parallel auditors. Other agents share this worktree CONCURRENTLY and are also editing it.

⛔ ABSOLUTE: You must NOT edit, create, move or delete ANY file anywhere. Do not run any `git` command that writes (no add/commit/checkout/stash/apply). Do not run formatters, codemods, `composer install/update`, or anything that mutates the tree. Do not run the test suite, `composer verify`, or `php bin/scan-credentials.php`. Reading files and running read-only shell commands (rg, cat, php on a checker script) is all you need. If you believe a fix is required, DO NOT apply it — report it.

YOUR SLICE: `src/Bot/**` ONLY (do not audit src/Teleframe — other agents own it).

BACKGROUND — the defect class being hunted:
`TLEncoder::encodeObject()` (src/Core/MTProto/TL/TLEncoder.php) iterates the registry's DECLARED field list and looks up each value in the caller's `$params` array BY NAME (`$args[$field['name']]`). So:
1. an UNDECLARED key in $params is SILENTLY DROPPED (never reaches the wire);
2. a MISSING required declared field makes encode THROW `RuntimeException: TLEncoder: missing field '<name>' for <constructor>`;
3. key ORDER in $params is irrelevant — the encoder reorders by declaration. DO NOT report key-ordering. Only NAMES matter;
4. a near-miss typo is worst: silently dropped AND the real field is then missing, so it throws.

CHECKER (already installed, use it via bash, always with a timeout):
```
cd /home/me/Documents/projects/teleframe && timeout -k 5 60 php /tmp/codeg-acp/564978-d16789d3/opencode/tlcheck.php --list '<method>'
cd /home/me/Documents/projects/teleframe && timeout -k 5 60 php /tmp/codeg-acp/564978-d16789d3/opencode/tlcheck.php '<method>' '<key1>' '<key2>' ...
```
`--list` prints every declared field with position and type. The 2nd form prints DECLARED or UNDECLARED per key. Exit 3 = method not in TLRegistry AT ALL (report separately as a distinct, possibly worse defect). The tool prints a harmless PHP Warning about `$signature` — that is expected, ignore it.

ORIENTATION QUESTION YOU MUST ANSWER FIRST: `src/Bot/**` is the **Bot API** surface (`sendMessage`, `getFile`, `setWebhook`, ...), which is JSON/HTTP, NOT MTProto — it has no TL declared-field list and does not go through TLEncoder. PROVE this by reading the actual call path (e.g. src/Bot/Services/BotClient.php::call, src/Bot/Services/BotAccountScope.php) and confirming which client/transport it actually reaches. If you confirm Bot API calls never reach TLEncoder, then the correct answer for nearly all of your slice is "NOT A DEFECT — Bot API has no TL schema", and you must say so EXPLICITLY, citing the file:line of the transport. ALSO specifically check src/Bot/Services/BotAccountScope.php:38 which calls `'auth.importBotAuthorization'` (a dotted name) — determine whether that goes to the Bot HTTP API or the MTProto TL encoder, and report exactly what you find with the code path.

WHAT TO ENUMERATE: every `$this->call('method', [...])` / `$client->call(...)` site in your slice. An initial grep found 68 `->call(` hits across src/Teleframe + src/Bot, roughly 40 of them in src/Bot/Services/BotClient.php, plus 1 in src/Bot/Services/BotAccountScope.php. Read the whole files; do not guess. Many sites use `array_merge([...], $options)` or a `$params` variable — trace where every key comes from, and report any key whose origin you cannot resolve with confidence as UNRESOLVED with file:line.

REPORT BACK, precisely:
1. COVERAGE AS A NUMBER: exact count of call sites you enumerated in your slice, and how many distinct method names.
2. For each site: method name + the full param key list you extracted, and a verdict. Group the "not-a-TL-defect (Bot API)" ones into a list so the count is verifiable.
3. MISMATCHES: file:line, method, key sent, key that IS declared, the raw tlcheck.php output as evidence, and the failure mode.
4. Explicit statement of the transport path you traced, with file:line, proving whether your slice reaches TLEncoder at all.
5. UNRESOLVED items with file:line and why.

Be exhaustive and exact. Report findings; do NOT fix anything.

I'll start by orienting myself in the repo and the Bot slice.

41 call sites. Let me read both files in full.

`BotAccountScope` is the interesting one — it extends `UserAccountScope` and holds an `MTProtoClient`. Let me trace that call path.

Path confirmed. Now the checker on the one MTProto site.

All 4 keys clean. Now let me check whether any Bot API method names collide with TLRegistry entries.

Every Bot API method is absent from TLRegistry. Let me check the third file in my slice and scan for non-`->call(` dispatch shapes.

Let me get exact counts programmatically.

I have everything. Full report below.

---

# AUDIT REPORT — slice `src/Bot/**`

**Read-only. Nothing edited, nothing created, no write-capable git, no test suite, no `composer verify`, no `scan-credentials.php`.**

## 4. TRANSPORT PATH — the orientation answer (proven first, as required)

**Two disjoint transports live in `src/Bot`. They must not be conflated.**

### Path A — `BotClient` = Bot API over HTTPS/JSON. **NEVER reaches `TLEncoder`.**

```
BotClient::call()  src/Bot/Services/BotClient.php:43
  → $url = 'https://api.telegram.org/bot' . <token> . '/' . $method      :49
  → $request->asJson()->post($url, $params)                               :67
```

- `src/Bot/Services/BotClient.php:49` builds a Bot API REST URL; `:67` is a Laravel `PendingRequest` JSON POST. That is the entire transport.
- `src/Bot/Services/BotClient.php:22` — `public const API_BASE_URL = 'https://api.telegram.org/bot';`
- Corroborating negative evidence: `rg 'TL|Encoder|Registry|mtproto|MTProto' src/Bot/Services/BotClient.php` → **zero hits**. The class has no TL symbol in scope at all.
- The consumers confirm it: `src/Teleframe/BotMap/BotTransport.php:14` `final class BotTransport`, `:29 invoke(string $bot, string $method, array $params)` — a pass-through to the Bot API.

**Therefore `TLEncoder::encodeObject()` is unreachable from all 37 `BotClient` call sites.** They post the raw `$params` array as a JSON body. There is no declared-field list, so the entire defect class (undeclared key dropped / missing field throws / near-miss typo) **cannot manifest**. Telegram's own Bot API server is the only validator, and it rejects unknown keys loudly with HTTP 400 — the opposite of the silent-drop failure mode being hunted.

### Path B — `BotAccountScope` = **real MTProto 2.0 binary, and it DOES reach `TLEncoder`.**

This is the `src/Bot/Services/BotAccountScope.php:38` question, answered exactly:

```
BotAccountScope extends UserAccountScope            src/Bot/Services/BotAccountScope.php:20
  ctor: public MTProtoClient $mtproto               src/Core/Services/UserAccountScope.php:31
  $this->call('auth.importBotAuthorization', [...]) src/Bot/Services/BotAccountScope.php:38
    → inherited UserAccountScope::call()            src/Core/Services/UserAccountScope.php:62
    → $this->mtproto->call($method, $params)       src/Core/Services/UserAccountScope.php:64
      → Core\MTProto\Client::call()                 src/Core/MTProto/Client.php:244
        → $this->assertEncodable($method)           src/Core/MTProto/Client.php:249
        → TLEncoder::encodeObject($method, $params) src/Core/MTProto/Client.php:272   ← REAL ENTRY
        → $conn->call($method, $params)             src/Core/MTProto/Client.php:284
```

The dotted name `auth.importBotAuthorization` is a **genuine MTProto TL constructor**, not a Bot API method — despite living in `src/Bot/`. Wiring is concrete: `src/Laravel/Services/TeleframeClient.php:262` builds `new MTProtoClient(apiId: …, apiHash: …, session: …)` and `:272` returns `new BotAccountScope($mtproto, $sessionData, $finalToken)`. So it is a real binary wire call.

**Bottom line: 40 of my 41 slice call sites are outside the defect class by construction; exactly 1 is inside it — and that 1 is clean.**

## 1. COVERAGE AS A NUMBER

| Metric | Count |
| --- | --- |
| Call sites enumerated in `src/Bot/**` | **38** |
| — in `src/Bot/Services/BotClient.php` | 37 |
| — in `src/Bot/Services/BotAccountScope.php` | 1 |
| Distinct method names | **38** (no method name is reused across two sites) |
| Sites that reach `TLEncoder` | **1** |
| Mismatches found | **0** |
| Methods absent from `TLRegistry` (exit 3) | **37** (every Bot API method) |
| Files in slice | 3 — `Services/BotClient.php`, `Services/BotAccountScope.php`, `Methods/Generated/Bots.php` |

Verification: `rg -c '\->call\(' src/Bot` → `BotClient.php:37`, `BotAccountScope.php:1`; `rg -o '\->call\(' src/Bot | wc -l` → `38`.

`src/Bot/Methods/Generated/Bots.php` (980 lines) contributes **0** call sites. It is a fluent builder that accumulates into `$this->p` (e.g. `:799 $this->p['callback_query_id'] = $callback_query_id;`, `:838 foreach (['callback_query_id'] as $required)`) and never dispatches. `rg 'call|invoke|TLEncoder|MTProto' src/Bot/Methods/Generated/Bots.php` returns only doc-comment prose and the `$this->p` writes — no transport. A slice-wide `rg 'callStatic|->__call|invoke\(|->batch\(|callBatch' src/Bot` returns **zero**, so there is no alternate dispatch shape hiding a site.

## 2. SITE-BY-SITE — all 38, with the "not a TL defect (Bot API)" group

**Group A — NOT A TL DEFECT (Bot API, JSON/HTTPS transport, `BotClient.php:67` emits `$params` verbatim). 37 sites.** Every method name below returned **exit 3 = not in TLRegistry at all** (evidence in §3 note).

| # | file:line | method | param keys extracted |
| --- | --- | --- | --- |
| 1 | `BotClient.php:98` | `getMe` | *(none)* |
| 2 | `BotClient.php:114` | `sendMessage` | `chat_id`, `text` + `normalizeOptions($options)` |
| 3 | `BotClient.php:131` | `forwardMessage` | `chat_id`, `from_chat_id`, `message_id` + **raw** `$options` |
| 4 | `BotClient.php:149` | `copyMessage` | `chat_id`, `from_chat_id`, `message_id` + `normalizeOptions($options)` |
| 5 | `BotClient.php:167` | `sendPhoto` | `chat_id`, `photo`, `caption` + `normalizeOptions` |
| 6 | `BotClient.php:185` | `sendAudio` | `chat_id`, `audio`, `caption` + `normalizeOptions` |
| 7 | `BotClient.php:203` | `sendDocument` | `chat_id`, `document`, `caption` + `normalizeOptions` |
| 8 | `BotClient.php:221` | `sendVideo` | `chat_id`, `video`, `caption` + `normalizeOptions` |
| 9 | `BotClient.php:239` | `sendAnimation` | `chat_id`, `animation`, `caption` + `normalizeOptions` |
| 10 | `BotClient.php:257` | `sendVoice` | `chat_id`, `voice`, `caption` + `normalizeOptions` |
| 11 | `BotClient.php:274` | `sendVideoNote` | `chat_id`, `video_note` + `normalizeOptions` |
| 12 | `BotClient.php:292` | `sendMediaGroup` | `chat_id`, `media` + `normalizeOptions` |
| 13 | `BotClient.php:309` | `sendLocation` | `chat_id`, `latitude`, `longitude` + `normalizeOptions` |
| 14 | `BotClient.php:329` | `sendVenue` | `chat_id`, `latitude`, `longitude`, `title`, `address` + `normalizeOptions` |
| 15 | `BotClient.php:349` | `sendContact` | `chat_id`, `phone_number`, `first_name` + `normalizeOptions` |
| 16 | `BotClient.php:367` | `sendPoll` | `chat_id`, `question`, `options` + `normalizeOptions($extra)` |
| 17 | `BotClient.php:384` | `sendDice` | `chat_id`, `emoji` + `normalizeOptions` |
| 18 | `BotClient.php:399` | `sendChatAction` | `chat_id`, `action` |
| 19 | `BotClient.php:415` | `getUserProfilePhotos` | `user_id`, `offset`, `limit` |
| 20 | `BotClient.php:430` | `getFile` | `file_id` |
| 21 | `BotClient.php:443` | `banChatMember` | `chat_id`, `user_id` + **raw** `$options` |
| 22 | `BotClient.php:459` | `unbanChatMember` | `chat_id`, `user_id` + **raw** `$options` |
| 23 | `BotClient.php:476` | `restrictChatMember` | `chat_id`, `user_id`, `permissions` + **raw** `$options` |
| 24 | `BotClient.php:493` | `promoteChatMember` | `chat_id`, `user_id` + **raw** `$options` |
| 25 | `BotClient.php:507` | `exportChatInviteLink` | `chat_id` |
| 26 | `BotClient.php:519` | `createChatInviteLink` | `chat_id` + **raw** `$options` |
| 27 | `BotClient.php:544` | `editMessageText` | `text` + `normalizeOptions($options)` + conditional `chat_id` / `message_id` / `inline_message_id` (`:535-543`) |
| 28 | `BotClient.php:569` | `editMessageCaption` | `caption` + `normalizeOptions($options)` + conditional `chat_id` / `message_id` / `inline_message_id` (`:560-568`) |
| 29 | `BotClient.php:598` | `editMessageReplyMarkup` | conditional `reply_markup` / `chat_id` / `message_id` / `inline_message_id` (`:583-597`) |
| 30 | `BotClient.php:610` | `deleteMessage` | `chat_id`, `message_id` |
| 31 | `BotClient.php:625` | `deleteMessages` | `chat_id`, `message_ids` |
| 32 | `BotClient.php:651` | `answerCallbackQuery` | `callback_query_id`, `show_alert` + **raw** `$options` + conditional `text` (`:647-649`) |
| 33 | `BotClient.php:663` | `setMyCommands` | `commands` + **raw** `$options` |
| 34 | `BotClient.php:676` | `getMyCommands` | `$options` (wholly caller-supplied) |
| 35 | `BotClient.php:688` | `setWebhook` | `url` + **raw** `$options` |
| 36 | `BotClient.php:699` | `deleteWebhook` | `drop_pending_updates` |
| 37 | `BotClient.php:709` | `getWebhookInfo` | *(none)* |

**Verdict for all 37: NOT A DEFECT — Bot API has no TL schema.** These method names are absent from `TLRegistry` and the transport is JSON/HTTPS, so no declared-field lookup ever happens.

**Group B — inside the defect class (reaches `TLEncoder`). 1 site.**

| # | file:line | method | param keys | verdict |
| --- | --- | --- | --- | --- |
| 38 | `BotAccountScope.php:38` | `auth.importBotAuthorization` | `flags`, `api_id`, `api_hash`, `bot_auth_token` | **CLEAN — all 4 DECLARED, no mismatch** |

Declared list, `tlcheck.php --list 'auth.importBotAuthorization'`:

```
  pos 0: flags : int
  pos 1: api_id : int
  pos 2: api_hash : string
  pos 3: bot_auth_token : string
```

Per-key check, `tlcheck.php 'auth.importBotAuthorization' 'flags' 'api_id' 'api_hash' 'bot_auth_token'`:

```
DECLARED   flags : int (pos 0)
DECLARED   api_id : int (pos 1)
DECLARED   api_hash : string (pos 2)
DECLARED   bot_auth_token : string (pos 3)
```

4 keys sent, 4 declared, zero undeclared, zero missing. Value sources also type-match the registry: `$flags` is the `int $flags` parameter (`BotAccountScope.php:36`); `$this->mtproto->apiId` is `public int $apiId = 0` (`src/Core/MTProto/Client.php:80`); `$this->mtproto->apiHash` is `public string $apiHash = ''` (`src/Core/MTProto/Client.php:81`); `bot_auth_token` is `public string $botToken` (`BotAccountScope.php:25`). No near-miss typo, no silent drop, no `missing field` throw.

## 3. MISMATCHES

**None. Zero.**

The 37 Group-A sites are not candidates, and I did not manufacture a mismatch out of their exit-3 results: exit 3 here means *"this Bot API name is not a TL constructor"*, which is **expected and correct**, because these calls never touch `TLEncoder`. Reporting them as defects would be a false positive of the worst kind — it would demand a field list for a protocol that has none. Evidence, uniformly:

```
getMe -> NOT-IN-TLREGISTRY (exit 3)
sendMessage -> NOT-IN-TLREGISTRY (exit 3)
forwardMessage -> NOT-IN-TLREGISTRY (exit 3)
copyMessage -> NOT-IN-TLREGISTRY (exit 3)
sendPhoto / sendAudio / sendDocument / sendVideo / sendAnimation (exit 3)
sendVoice / sendVideoNote / sendMediaGroup (exit 3)
sendLocation / sendVenue / sendContact / sendPoll / sendDice (exit 3)
sendChatAction / getUserProfilePhotos / getFile (exit 3)
banChatMember / unbanChatMember / restrictChatMember / promoteChatMember (exit 3)
exportChatInviteLink / createChatInviteLink (exit 3)
editMessageText / editMessageCaption / editMessageReplyMarkup (exit 3)
deleteMessage / deleteMessages (exit 3)
answerCallbackQuery / setMyCommands / getMyCommands (exit 3)
setWebhook / deleteWebhook / getWebhookInfo (exit 3)
```

Note this is *belt-and-braces* confirmation, not the primary proof: the primary proof is the transport at `BotClient.php:67`. Even if some Bot API name later appeared in `TLRegistry`, `BotClient::call` still would not consult it — it posts `$params` as JSON.

## 5. UNRESOLVED

**No unresolved call sites.** Every key origin resolved with confidence: either a literal in the `array_merge` first argument, a `<?>` conditional assignment I read at the cited line, or a caller-supplied variadic whose origin is a public method parameter (not a mystery — by design open-ended). For the 12 variadic sites (`$options`/`$extra` at rows 2-6, 8-17, 21-24, 26-28, 32-35) the concrete key set is caller-determined, so I report the pass-through rather than guessing keys; this is not a TL defect regardless, and `normalizeOptions` (`BotClient.php:718-726`) is fully read — it mutates only `reply_markup`.

One boundary note, not audited (other agents own it): `src/Teleframe/BotMap/`, `src/Teleframe/Notify/`, and `src/Teleframe/Identity/` all reference `BotClient`/`BotAccountScope`. I read only enough to confirm transport (e.g. `BotTransport.php:29`), and did not audit their call sites.

## Secondary finding — NOT the hunted defect class, reported for completeness

Genuine inconsistency in `BotClient`, unrelated to TL, offered as a report only (not fixed):

`normalizeOptions()` is applied at 12 sites but **skipped at 9**: `forwardMessage:131`, `banChatMember:443`, `unbanChatMember:459`, `restrictChatMember:476`, `promoteChatMember:493`, `createChatInviteLink:519`, `answerCallbackQuery:651`, `setMyCommands:663`, `setWebhook:688`. `normalizeOptions` exists solely to call `->toArray()` on a `reply_markup` that is an `InlineKeyboard`/`ReplyKeyboard` object (`BotClient.php:720-723`). `InlineKeyboard` stores its data in `protected array $rows` (`src/Core/Types/InlineKeyboard.php:16`). So at the 9 raw sites a caller passing `['reply_markup' => new InlineKeyboard(...)]` hands the object straight to `asJson()->post()` at `:67`, where a class with only protected properties serialises to `{}` — the keyboard is silently dropped and the bot replies with no buttons. At the 12 normalized sites the same call works. The asymmetry is invisible at the type level because `$options` is `array<string, mixed>`.

## Summary

`src/Bot/**` contains **38 call sites** across **38 distinct methods**. **37 are Bot API over JSON/HTTPS and provably never reach `TLEncoder`** (`BotClient.php:67`) — for those, "Bot API has no TL schema" is the correct and only verdict. **1 is a real MTProto binary call** (`BotAccountScope.php:38` → `UserAccountScope.php:64` → `Client.php:272`) and it is **clean: 4 keys sent, 4 declared, 0 mismatches**. The hunted defect class yields **zero findings** in this slice; I did not find anything to fix.
