# Subagent report `ses_f2738766dffearFoEFuaDAXWD5`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f27397140ffe1j41Y8IXPpL11G`
- title: Audit BotClient declarations (@explore subagent)
- started: 2026-09-25T13:35:50Z
- messages: 22
- tokens in/out/reasoning: 25760/14690/5590

---

I have complete coverage. Here is the audit.

---

# Audit: `src/Bot/Services/BotClient.php`

**File:** `/home/me/Documents/projects/teleframe/src/Bot/Services/BotClient.php` — 727 lines, 25,931 bytes, mtime 2026-09-13.
**Declared shape:** `declare(strict_types=1)` (L3), namespace `MeRezaRezaei\Teleframe\Bot\Services` (L5), non-`final`/non-`abstract` `class BotClient` (L20), no interfaces, no traits, no attributes, no `readonly`, no static members, no enums.

**Totals:** 40 functions = 39 `public` (1 ctor + `call` + 37 typed helpers) + 1 `protected` (`normalizeOptions`). **0 `private`.** **0 `static`.** Every one of the 40 functions declares exactly one return type, and it is `array` in all 40/40 cases.

---

## 1. Constants and properties

| Line | Declaration | Notes |
|---|---|---|
| L22 | `public const API_BASE_URL = 'https://api.telegram.org/bot';` | The **only** constant. No `FILE_BASE_URL` (Bot API file download root `https://api.telegram.org/file/bot<token>/<file_path>` is absent) and no per-method URL map. |
| L24 | `protected HttpFactory $http;` | Held instance property (aliased import `use Illuminate\Http\Client\Factory as HttpFactory;` L7). |
| L27 | `public string $botToken` | Promoted ctor property, mutable, not `readonly`. |
| L28 | `public ?array $proxyConfig = null` | Promoted, `null` default. |
| L29 | `public int $timeout = 30` | Promoted, seconds. |
| L30 | `public int $retries = 3` | Promoted. |
| L31 | `?HttpFactory $http = null` | Deliberately **not** promoted (name/visibility differ) — assigned at L33: `$this->http = $http ?? new HttpFactory();` |
| L26–L34 | `public function __construct(...)` | Returns `array`? No — the ctor is `void` by PHP; the "39/39 `array`" count covers the 39 non-ctor `public function` signatures. |

Hand-written type declarations are 100% native scalar/`array`/object types plus PHPDoc generics (`array<string, mixed>`, `list<int>`, `array{command: string, description: string}`, `list<string|array{text: string}>` at L361, L620, L657, L284, L361).

---

## 2. The generic seam: `call()` — L36–L89

Signature L43: `public function call(string $method, array $params = []): array`
Docblock L36–L42 names `'getMe', 'sendMessage', 'setWebhook'` as examples — **the only place in the file where Bot API method names appear in prose**.

Step-by-step behavior:

| Line | Behavior |
|---|---|
| L45–L47 | `if (empty($this->botToken)) throw new RuntimeException("Telegram Bot token is required.");` — a **plain `RuntimeException`**, not `TelegramException`. The two exception families are therefore not uniformly observable by consumers. |
| L49 | **URL construction:** `$url = self::API_BASE_URL . $this->botToken . '/' . $method;` — raw concatenation, **no `urlencode`/`rawurlencode` on the token or the method**, no query-string form, no per-method routing table. `$method` is interpolated into the path verbatim, so `call()` is a path-injection surface for any caller-supplied method string. |
| L51 | `$request = $this->http->timeout($this->timeout);` — `Factory::__call` (`vendor/.../Http/Client/Factory.php:652-659`) forwards to `createPendingRequest()`, so **a fresh `PendingRequest` (and fresh Guzzle client) is created per `call()`**; no connection/session reuse across calls. `PendingRequest::timeout()` (`:642-647`) sets `options['timeout']`. |
| L53–L55 | `if ($this->retries > 0) $request = $request->retry($this->retries, 100, throw: false);` — `retry(array\|int $times, Closure\|int $sleepMilliseconds = 0, ?callable $when = null, bool $throw = true)` (`PendingRequest.php:671`). The `throw:` named arg is valid. Fixed 100 ms inter-try sleep. `$when === null` ⇒ retry-on-any (`:1088`, `:1123`) i.e. **all** transport exceptions and non-2xx responses are retried, including 4xx. `throw: false` means `call()` never surfaces a `RequestException` from the transport; every failure must be caught by the hand-rolled branch at L82. |
| L57 | Proxy gate: `!empty($this->proxyConfig['host']) && !empty($this->proxyConfig['port'])` — **both** must be non-empty or it silently falls back to a direct connection. No warning, no error. |
| L58 | `$proxyType = strtolower($this->proxyConfig['type'] ?? 'socks5');` — default scheme `socks5` (**not** `socks5h`), so DNS resolves locally, not at the proxy. `type` is an unvalidated free string. |
| L59–L62 | Basic auth is built **only when both** `username` **and** `password` are non-empty; embedded inline, **not** URL-encoded (L61: `"{$user}:{$pass}@"`). |
| L63 | `$proxyUrl = "{$proxyType}://{$auth}{$host}:{$port}";` |
| L64 | `$request->withOptions(['proxy' => $proxyUrl]);` — Guzzle `proxy` option; `PendingRequest::withOptions` (`:687-696`). Proxy is applied **before** `asJson()`, and applies to the HTTPS tunnel (Guzzle handles the CONNECT). |
| L67 | `$response = $request->asJson()->post($url, $params);` — `asJson()` = `bodyFormat('json')->contentType('application/json')` (`PendingRequest.php:325-328`). **JSON request body, not `multipart/form-data`** — so `attach://` file references, which the `sendPhoto` docblock advertises (L160), have no upload channel in this client. |
| L69 | `$json = $response->json();` — `Response::json()` (`Response.php:107-125`) returns `null` for a non-JSON/empty body. |
| L71–L80 | **Empty-body success short-circuit.** `if ($json === null && $response->body() === '')` returns a **fabricated** envelope: `['ok' => true, 'result' => ['_' => 'bot_result', 'method' => $method, 'params' => $params]]`. This is an offline/fake hook: any HTTP response with a literally empty body is reported as success regardless of status code. The sentinel `'_' => 'bot_result'` mirrors the generated builders' convention (`src/Bot/Methods/Generated/Bots.php:978` uses `'_' => 'getUpdates'`). |
| L82–L86 | Error path. `if (!$json \|\| empty($json['ok']))`. `$errorCode = is_array($json) ? ($json['error_code'] ?? $response->status()) : $response->status()` (L83); `$description = is_array($json) ? ($json['description'] ?? 'Telegram Bot API error') : 'Telegram Bot API error'` (L84); `throw new TelegramException("Telegram Bot API [{$errorCode}]: {$description}", (int)$errorCode)` (L85). **The structured `parameters` object is dropped** — `retry_after` and `migrate_to_chat_id` reach consumers only as substrings of `$description`. Confirmed load-bearing: `src/Laravel/Services/UpdatePollerService.php:131-133` documents "Bot API 429 (TelegramException code 429 whose description carries 'retry after N', as thrown by BotClient)" and `parseRetryAfterSeconds()` scrapes the message. `TelegramException` is a bare `extends RuntimeException` (`src/Core/Exceptions/TelegramException.php:10-12`), so `getCode()` is the HTTP-ish `error_code`. |
| L88 | `return $json;` — **the full Bot API envelope is returned, not `$json['result']`.** Declared `@return array<string, mixed>` (L41) with no shape guarantee; every typed helper inherits this. Consumers must unwrap `['result']` themselves. |

---

## 3. Every typed helper — signature, wire string, request field map, normalize behavior

All 37 helpers funnel through `call()`. "Wire" = the literal passed as `$method`. "Fields" = keys the method itself sets. "opt" = trailing `$options` array. "norm" = whether `$options` is routed through `normalizeOptions()`.

| Line (sig) | Method | Wire string | Fields set by the method | opt / norm | Docblock |
|---|---|---|---|---|---|
| 96 | `getMe(): array` | `'getMe'` (L98) | — (no params; L98) | none | 91–95 |
| 112 | `sendMessage(int\|string $chatId, string $text, array $options = [])` | `'sendMessage'` (L114) | `chat_id`, `text` (L115-116) | opt / **norm** | 101–111 |
| 129 | `forwardMessage(int\|string $chatId, int\|string $fromChatId, int $messageId, array $options = [])` | `'forwardMessage'` (L131) | `chat_id`, `from_chat_id`, `message_id` (L132-134) | opt / **RAW** (L135) | 120–128 |
| 147 | `copyMessage(int\|string $chatId, int\|string $fromChatId, int $messageId, array $options = [])` | `'copyMessage'` (L149) | `chat_id`, `from_chat_id`, `message_id` (L150-152) | opt / **norm** (L153) | 138–146 |
| 165 | `sendPhoto(int\|string $chatId, string $photo, string $caption = '', array $options = [])` | `'sendPhoto'` (L167) | `chat_id`, `photo`, **`caption` always** (L168-170) | opt / norm | 156–164 |
| 183 | `sendAudio(..., string $audio, string $caption = '', array $options = [])` | `'sendAudio'` (L185) | `chat_id`, `audio`, **`caption` always** (L186-188) | opt / norm | 174–182 |
| 201 | `sendDocument(..., string $document, string $caption = '', array $options = [])` | `'sendDocument'` (L203) | `chat_id`, `document`, **`caption` always** (L204-206) | opt / norm | 192–200 |
| 219 | `sendVideo(..., string $video, string $caption = '', array $options = [])` | `'sendVideo'` (L221) | `chat_id`, `video`, **`caption` always** (L222-224) | opt / norm | 210–218 |
| 237 | `sendAnimation(..., string $animation, string $caption = '', array $options = [])` | `'sendAnimation'` (L239) | `chat_id`, `animation`, **`caption` always** (L240-242) | opt / norm | 228–236 |
| 255 | `sendVoice(..., string $voice, string $caption = '', array $options = [])` | `'sendVoice'` (L257) | `chat_id`, `voice`, **`caption` always** (L258-260) | opt / norm | 246–254 |
| 272 | `sendVideoNote(int\|string $chatId, string $videoNote, array $options = [])` | `'sendVideoNote'` (L274) | `chat_id`, `video_note` (L275-276) | opt / norm | 264–271 |
| 290 | `sendMediaGroup(int\|string $chatId, array $media, array $options = [])` | `'sendMediaGroup'` (L292) | `chat_id`, `media` (L293-294) | opt / norm | 280–289 |
| 307 | `sendLocation(int\|string $chatId, float $latitude, float $longitude, array $options = [])` | `'sendLocation'` (L309) | `chat_id`, `latitude`, `longitude` (L310-312) | opt / norm | 298–306 |
| 327 | `sendVenue(int\|string $chatId, float $latitude, float $longitude, string $title, string $address, array $options = [])` | `'sendVenue'` (L329) | `chat_id`, `latitude`, `longitude`, `title`, `address` (L330-334) | opt / norm | 316–326 |
| 347 | `sendContact(int\|string $chatId, string $phoneNumber, string $firstName, array $options = [])` | `'sendContact'` (L349) | `chat_id`, `phone_number`, `first_name` (L350-352) | opt / norm | 338–346 |
| 365 | `sendPoll(int\|string $chatId, string $question, array $options, array $extra = [])` | `'sendPoll'` (L367) | `chat_id`, `question`, **`options` ← the positional `$options`** (L368-370) | 2nd arg is the wire list; `$extra` / **norm** (L371) | 356–364 |
| 382 | `sendDice(int\|string $chatId, string $emoji = '🎲', array $options = [])` | `'sendDice'` (L384) | `chat_id`, **`emoji` always**, default `'🎲'` (L385-386) | opt / norm | 374–381 |
| 397 | `sendChatAction(int\|string $chatId, string $action): array` | `'sendChatAction'` (L399) | `chat_id`, `action` (L400-401) | **no `$options` at all** | 390–396 |
| 413 | `getUserProfilePhotos(int $userId, int $offset = 0, int $limit = 100): array` | `'getUserProfilePhotos'` (L415) | `user_id`, **`offset` always**, **`limit` always** (L416-418) | none | 405–412 |
| 428 | `getFile(string $fileId): array` | `'getFile'` (L430) | `file_id` (L430) | none | 422–427 |
| 441 | `banChatMember(int\|string $chatId, int $userId, array $options = [])` | `'banChatMember'` (L443) | `chat_id`, `user_id` (L444-445) | opt / **RAW** (L446) | 433–440 |
| 457 | `unbanChatMember(int\|string $chatId, int $userId, array $options = [])` | `'unbanChatMember'` (L459) | `chat_id`, `user_id` (L460-461) | opt / **RAW** (L462) | 449–456 |
| 474 | `restrictChatMember(int\|string $chatId, int $userId, array $permissions, array $options = [])` | `'restrictChatMember'` (L476) | `chat_id`, `user_id`, `permissions` (L477-479) | opt / **RAW** (L480) | 465–473 |
| 491 | `promoteChatMember(int\|string $chatId, int $userId, array $options = [])` | `'promoteChatMember'` (L493) | `chat_id`, `user_id` (L494-495) | opt / **RAW** (L496) | 483–490 |
| 505 | `exportChatInviteLink(int\|string $chatId): array` | `'exportChatInviteLink'` (L507) | `chat_id` (L507) | none | 499–504 |
| 517 | `createChatInviteLink(int\|string $chatId, array $options = [])` | `'createChatInviteLink'` (L519) | `chat_id` (L519, inline single-line array) | opt / **RAW** (L519) | 510–516 |
| 532 | `editMessageText(string $text, int\|string\|null $chatId = null, ?int $messageId = null, ?string $inlineMessageId = null, array $options = [])` | `'editMessageText'` (L544) | `text` (L534) + **conditionally** `chat_id` (L535-537), `message_id` (L538-540), `inline_message_id` (L541-543) | opt / **norm** (L534) | 522–531 |
| 557 | `editMessageCaption(string $caption = '', int\|string\|null $chatId = null, ?int $messageId = null, ?string $inlineMessageId = null, array $options = [])` | `'editMessageCaption'` (L569) | `caption` **unconditionally, defaulting to `''`** (L559) + same three conditionals (L560-568) | opt / **norm** (L559) | 547–556 |
| 581 | `editMessageReplyMarkup(array\|InlineKeyboard\|null $replyMarkup = null, int\|string\|null $chatId = null, ?int $messageId = null, ?string $inlineMessageId = null)` | `'editMessageReplyMarkup'` (L598) | `reply_markup` only if non-null: `InlineKeyboard` ⇒ `->toArray()` (L584-585), array ⇒ passed through (L586-588) + three conditionals (L589-597) | **no `$options`**; inlines its own keyboard serialization instead of calling `normalizeOptions()` | 572–580 |
| 608 | `deleteMessage(int\|string $chatId, int $messageId): array` | `'deleteMessage'` (L610) | `chat_id`, `message_id` (L611-612) | none | 601–607 |
| 623 | `deleteMessages(int\|string $chatId, array $messageIds): array` | `'deleteMessages'` (L625) | `chat_id`, `message_ids` (L626-627) | none | 616–622 |
| 640 | `answerCallbackQuery(string $callbackQueryId, ?string $text = null, bool $showAlert = false, array $options = [])` | `'answerCallbackQuery'` (L651) | `callback_query_id`, **`show_alert` always** (L643-644) merged with `$options` (L645), then `text` **only if non-null, merged last so it wins** (L647-649) | opt / **RAW** (L645) | 631–639 |
| 661 | `setMyCommands(array $commands, array $options = []): array` | `'setMyCommands'` (L663) | `commands` (L664) | opt / **RAW** (L665) | 654–660 |
| 674 | `getMyCommands(array $options = []): array` | `'getMyCommands'` (L676) | — (`$options` **is** the whole param array, L676) | opt passthrough | 668–673 |
| 686 | `setWebhook(string $url, array $options = []): array` | `'setWebhook'` (L688) | `url` (L688) | opt / **RAW** (L688) | 679–685 |
| 697 | `deleteWebhook(bool $dropPendingUpdates = false): array` | `'deleteWebhook'` (L699) | `drop_pending_updates` **always** (L699) | none | 691–696 |
| 707 | `getWebhookInfo(): array` | `'getWebhookInfo'` (L709) | — | none | 702–706 |
| **718** | **`protected function normalizeOptions(array $options): array`** | — | see §4 | — | 712–717 |

**normalize split:** 13 helpers normalize (`sendMessage`, `copyMessage`, `sendPhoto`, `sendAudio`, `sendDocument`, `sendVideo`, `sendAnimation`, `sendVoice`, `sendVideoNote`, `sendMediaGroup`, `sendLocation`, `sendVenue`, `sendContact`, `sendPoll`, `sendDice`, `editMessageText`, `editMessageCaption` = 17) — the rest (20) pass `$options` **raw**.

---

## 4. `normalizeOptions()` — L712–L726

```php
protected function normalizeOptions(array $options): array
{
    if (isset($options['reply_markup'])) {
        if ($options['reply_markup'] instanceof InlineKeyboard || $options['reply_markup'] instanceof \MeRezaRezaei\Teleframe\Core\Types\ReplyKeyboard) {
            $options['reply_markup'] = $options['reply_markup']->toArray();
        }
    }
    return $options;
}
```

- Scope: **exactly one key**, `reply_markup` (L720). No other key is touched.
- Two accepted types: `InlineKeyboard` (imported, L9) and `ReplyKeyboard` — the latter via **inline FQCN** at L721 rather than a second `use` import, an inconsistency with the rest of the file's import discipline. `ReplyKeyboardMarkup` is **not** accepted even if it exists as a type.
- **No allowlist, no validation, no filtering.** Unknown `$options` keys are passed straight through to the wire; there is no per-method field allowlist anywhere in the file, and no key is stripped or renamed.
- `toArray()` is satisfied by both: `src/Core/Types/InlineKeyboard.php:120-123` returns `['inline_keyboard' => $this->rows]`; `src/Core/Types/ReplyKeyboard.php:167+`.
- The docblock (L713) says "InlineKeyboard and ReplyKeyboard instances" — accurate, matching the code.
- Bypass: `editMessageReplyMarkup` (L584-588) re-implements only the `InlineKeyboard` half inline and is **not** routed through `normalizeOptions()`, so it does not accept `ReplyKeyboard` and has no `$options` path.

---

## 5. Comment-level option "allowlists" (documentation-only, not enforced)

These are the hand-written hints in docblocks. Each was checked against `src/Schema/schema/methods-botapi.json` (Layer **229**, `api: bot-http`, `_generated: true`, 185 methods).

| Line | Docblock claim | Schema (Layer 229) | Verdict |
|---|---|---|---|
| **L361** | `sendPoll` "List of **2-10** answer options" | `options`: "A JSON-serialized list of **1-12** answer options" | **DRIFT** — count range stale (both bounds wrong) |
| **L362** | `$extra` allowlist `(is_anonymous, type, allows_multiple_answers, **correct_option_id**, explanation)` | `correct_option_ids` (**plural**, type `array`) | **DRIFT** — wrong field name *and* wrong arity |
| L360 | `question` "1-300 chars" | "Poll question, 1-300 characters" | match |
| L378 | `sendDice` emoji set `🎲 🎯 🏀 ⚽ 🎳 🎰` | "must be one of "🎲","🎯","🏀","⚽","🎳","🎰"" | match |
| L382 | `sendDice` default `'🎲'` | "Defaults to 🎲" | match |
| L394 | `sendChatAction` actions `typing, upload_photo, record_video, upload_video, record_voice, upload_voice, upload_document, choose_sticker, find_location, record_video_note, upload_video_note` | identical 11-value enumeration | match |
| L409-410 | `getUserProfilePhotos` `$offset`, `$limit`; default `100` | "Values between 1-100 are accepted. Defaults to 100." | match (100 = schema max) |
| L620 | `deleteMessages` "Message IDs to delete (**1-100**)" | "A JSON-serialized list of 1-100 identifiers" | match |
| L324 | `sendVenue` `(foursquare_id, google_place_id, etc.)` | both exist; schema also has `foursquare_type`, `google_place_type` (omitted but "etc." covers it) | match |
| L344 | `sendContact` `(last_name, vcard, etc.)` | both exist | match |
| L304 | `sendLocation` `(horizontal_accuracy, live_period, etc.)` | both exist (also `heading`, `proximity_alert_radius`) | match |
| L269 | `sendVideoNote` `(duration, length, etc.)` | both exist | match |
| L216 | `sendVideo` `(duration, width, height, supports_streaming, etc.)` | all exist | match |
| L180 | `sendAudio` `(duration, performer, title, etc.)` | all exist | match |
| L162 | `sendPhoto` `(parse_mode, reply_markup, has_spoiler, etc.)` | all exist | match |
| L438 | `banChatMember` `(until_date, revoke_messages)` | exactly those 2 | match (exhaustive) |
| L454 | `unbanChatMember` `(only_if_banned)` | exactly that 1 | match (exhaustive) |
| L471 | `restrictChatMember` `(until_date, use_independent_chat_permissions)` | exactly those 2 | match (exhaustive) |
| L488 | `promoteChatMember` `(is_anonymous, can_manage_chat, can_post_messages, can_edit_messages, can_delete_messages, etc.)` | all 5 exist; 16 more exist (`can_manage_video_chats`, `can_manage_tags`, `can_send_welcome_messages`, …) | match, non-exhaustive |
| L514 | `createChatInviteLink` `(name, expire_date, member_limit, creates_join_request)` | exactly those 4 | match (exhaustive) |
| L637 | `answerCallbackQuery` `(url, cache_time)` | exactly those 2 | match (exhaustive) |
| L658/L671 | `setMyCommands`/`getMyCommands` `(scope, language_code)` | exactly those 2 each | match (exhaustive) |
| L683 | `setWebhook` `(ip_address, max_connections, allowed_updates, drop_pending_updates, secret_token)` | schema also has `certificate` (omitted; "etc." covers it) | match |
| L529 | `editMessageText` `(parse_mode, entities, reply_markup)` | all exist; also `link_preview_options`, `rich_message`, `business_connection_id` | match |
| L106 | `sendMessage` `(parse_mode, reply_markup, entities, etc.)` | all exist (schema also adds `link_preview_options`, `allow_paid_broadcast`, `suggested_post_parameters`, `direct_messages_topic_id`, `ephemeral_message_parameters`) | match |

---

## 6. Generated-artifact classification

| Artifact category | Classification | Confidence | Reasoning (grounded markers/structure) |
|---|---|---|---|
| The whole class | **Hand-written** | **Very high (0.98)** | Zero `@generated` / `do not edit` / `auto-generated` markers anywhere in the file. The only `grep` hits for `generated` are the English words "audio" (L175) and "Generates" (L500) in ordinary prose. Contrast `src/Bot/Methods/Generated/Bots.php:9-10`, which carries `@generated 2026-08-28 by bin/generate-method-builders.php from config/curated-methods.json — do not edit by hand.` No such stamp here. The uniform "one method = one `call('literal', …)` with a hand-written `array_merge([...])` field map" shape is template-authored, not emitter-authored. |
| `API_BASE_URL` (L22) | Hand-written | Very high | Single scalar constant; the only one. No generated per-method URL/metadata table exists. |
| The 37 wire-method string literals | Hand-written literals | Very high | Each appears exactly once, as a first argument to `call()` (L98, 114, 131, 149, 167, 185, 203, 221, 239, 257, 274, 292, 309, 329, 349, 367, 384, 399, 415, 430, 443, 459, 476, 493, 507, 519, 544, 569, 598, 610, 625, 651, 663, 676, 688, 699, 709) — 37 unique, no shared table or `match` dispatch. |
| The per-method request field maps (`'chat_id' => …` etc.) | Hand-written | Very high | Inline `array_merge` literals with bespoke defaults (`'🎲'` L386, `100` L418, `false` L699) and bespoke conditional assembly in the three `editMessage*` methods (L534-543, L559-568, L583-597). Not a uniform emitter pattern. |
| `normalizeOptions()` (L718-726) | Hand-written | Very high | Two-type `instanceof` check with an inline FQCN; no generated shape. |
| Docblock prose (all 40 docblocks) | Hand-written | Very high | Free-form English, per-method, with `etc.` hedges and the two stale claims at L361/L362. |
| **Method metadata / catalog-like data** | **ABSENT — the file is not a catalog** | Very high | There is **no** layer number, no `error_code` table, no `required`-flag table, no `returns` map, no `docs:` URL, no param-type registry, no per-method metadata array anywhere in BotClient.php. All of that lives in the generated `src/Schema/schema/methods-botapi.json` and in `src/Bot/Methods/Generated/Bots.php`. The `@see` tags (L16-18, L109-110, L288) point at `Core\Types\{InlineKeyboard,InputMedia}` and `Core\Entities\EntityParser` — hand-written cross-references, not generation markers. |
| Adjacent generated sibling (context only) | **Generated** | Very high | `src/Bot/Methods/Generated/Bots.php` is 980 lines, stamped `@generated 2026-08-28` (L9-10, and per-builder at L62-65, L934+). It exposes 10 curated `bot-http` builders (`getMe`, `sendMessage`, `sendPhoto`, `sendDocument`, `sendMediaGroup`, `editMessageText`, `deleteMessage`, `answerCallbackQuery`, `setWebhook`, `getUpdates`) drawn from `src/Schema/config/curated-methods.json`. |

**`BotClient` does not read, load, or derive anything from `MethodRegistry` / `methods-botapi.json` / `curated-methods.json` / `Bots.php`.** The two surfaces are entirely independent code paths that both happen to talk to `https://api.telegram.org/bot<token>/<method>`.

---

## 7. Direct drift candidates (BotClient vs. the generated catalog)

Checked only far enough to flag candidates; full comparison is out of scope.

**BotClient wire names vs. the 185-method Layer-229 catalog — zero unknown names.** All 37 literals resolve to real catalog entries. **No removed/renamed method.** 148 of 185 catalog methods have no typed helper (reachable only via `call()` or `Bots`).

**Required-parameter coverage — 37/37 satisfied, 0 gaps.** Every method supplies every `required: true` field from the schema, including the two that are easy to miss and are correct: `restrictChatMember` → `permissions` (L479) and `deleteMessages` → `message_ids` (L627).

| # | Line(s) | Category | Finding |
|---|---|---|---|
| D1 | **L361** | Doc drift | `sendPoll` documents "2-10" answer options; catalog says **"1-12"** (`methods-botapi.json` → `sendPoll.params[options].description`). Both bounds stale. |
| D2 | **L362** | Doc drift | `sendPoll` `$extra` allowlist names **`correct_option_id`**; catalog field is **`correct_option_ids`** (plural, `array`). A caller following the docblock sends an unknown key. |
| D3 | **L397** | Reachability gap | `sendChatAction(int\|string $chatId, string $action)` has **no `$options`**, so the catalog's `business_connection_id` and `message_thread_id` params are **unreachable via the typed helper** (only via `call()`). `forwardMessage`/`copyMessage`/`sendMessage` all expose an `$options`; this one does not. |
| D4 | **L135** vs **L153** | Behavioral asymmetry | `forwardMessage` merges **raw** `$options`; `copyMessage` merges **`normalizeOptions($options)`**. The two are the closest siblings in the file and differ. Currently inert (`neither method has a `reply_markup` param in the catalog`) but it is a latent divergence. |
| D5 | **L581-598** | Type-coverage asymmetry | `editMessageReplyMarkup` accepts `array\|InlineKeyboard\|null` and hand-rolls serialization (L584-588), bypassing `normalizeOptions()` and therefore excluding `ReplyKeyboard`, which `normalizeOptions()` (L721) does accept. The keyboard-type contract is inconsistent between the two keyboard-bearing paths. |
| D6 | **L557, L559** | Always-send hazard | `editMessageCaption` sets `caption` **unconditionally**, default `''` (L557 `= ''`, L559 `'caption' => $caption`). A call made solely to change reply markup via this path sends `caption: ""`, which the API rejects (caption min length 1). Contrast `editMessageText` (L534), where `text` is a required parameter and the omission is the caller's fault. |
| D7 | **L413-419** | Always-send | `getUserProfilePhotos` always sends `offset` and `limit`, even when the caller wants the server defaults. Harmless (defaults coincide: offset 0, limit 100) but the wire is noisier than necessary. |
| D8 | **L71-80** | Response/error behavior | The empty-body success short-circuit reports `ok: true` for **any** status code with a literally empty body, including 5xx, and after `retry(..., throw: false)` has exhausted its tries. A proxy that returns empty error bodies (common for CONNECT-tunnel failures) is reported as a successful call. The fabricated envelope (`'_' => 'bot_result'`) is indistinguishable to callers from a real `getMe`/`getFile` result unless they inspect `result._`. |
| D9 | **L85** | Structured error data lost | The catalog's error `parameters` (`retry_after`, `migrate_to_chat_id`) is never extracted. `retry_after` survives only as a substring of `description`, which `src/Laravel/Services/UpdatePollerService.php:131-133, 143-147` depends on by design. |
| D10 | **L46** | Exception-family split | A missing token throws plain `RuntimeException`; every API failure throws `TelegramException`. A single `catch (TelegramException)` in consumer code misses the config error. (`TelegramException extends RuntimeException`, so `catch (RuntimeException)` catches both — the split is only harmful for the narrow catch.) |
| D11 | **L49** | URL construction | Token and `$method` are interpolated unencoded. `$method` is caller-controlled through the public `call()` seam. |
| D12 | **L67** vs **L160** | Transport/capability mismatch | `sendPhoto`'s docblock advertises `attach://` (L160), but the client only ever emits `application/json` (`asJson()`, L67). There is no `attach://`/multipart path in this class; a caller must pre-upload out-of-band. |
| D13 | **L58** | Proxy default | `type` defaults to `socks5` (not `socks5h`), so hostname resolution happens locally and fails for a proxy-only DNS environment. Unvalidated free-string scheme, and `host`+`port` are all-or-nothing (L57) with a silent direct fallback. |
| D14 | **L53-55** | Retry policy | `$when === null` ⇒ retry on every non-2xx including 4xx, 3 tries, 100 ms apart (≈200 ms total worst case) — well below typical Bot API backoff. No `Retry-After`/429 awareness at the transport layer. |
| D15 | L681 (`setWebhook`), L688 | Surface gap | The catalog's `setWebhook` accepts `certificate` (L683 allowlist omits it, "etc." notwithstanding). A CA-bundle upload has no channel: `asJson()` (L67) is JSON-only, so `InputFile`-style binary fields are unreachable through this class. |
| D16 | L160 / L54 | Naming asymmetry | The file is the only Bot-API consumer in `src/` that ships no `getUpdates` typed helper, even though `getUpdates` is **curated** (`src/Schema/config/curated-methods.json`, `bot-http` list) and has a generated builder (`Bots.php:59`, `BotGetUpdatesBuilder` at L934+). The real caller uses the raw seam: `src/Laravel/Services/UpdatePollerService.php:205` `$bot->call('getUpdates', [...])`. |

---

## 8. HTTP/runtime and response-behavior summary

- **Transport:** `Illuminate\Http\Client\Factory` (aliased L7) injected or self-constructed (L33). `Factory` has no `timeout`/`retry`/`withOptions` of its own; all three resolve through `Factory::__call` (`vendor/laravel/framework/src/Illuminate/Http/Client/Factory.php:652-659`) to a **new `PendingRequest` per `call()`** — no connection reuse, no shared middleware stack, no host stubbing from the container.
- **Encoding:** always `application/json` body (`asJson()` L67 ⇒ `PendingRequest.php:325-328`).
- **Retries:** `retry($this->retries, 100, throw: false)` (L54), all-failure retry, 100 ms sleep, non-throwing.
- **Timeouts:** per-request `options['timeout']` (L51 ⇒ `PendingRequest.php:642-647`).
- **Proxy:** Guzzle `proxy` option (L64); `socks5` default; inline basic auth (L61); silent direct fallback (L57).
- **Testability:** `HttpFactory` is constructor-injectable (L31), so `Http::fake()` intercepts it. The `'_' => 'bot_result'` empty-body branch (L71-80) and the `_ => <method>` sentinel in the generated builders (`Bots.php:978`) share a convention. Subclass overrides of `call()` are the established double pattern: `tests/BotMap/Support/RecordingBotClient.php:34-40`, `tests/Notify/FakeBotClient.php`, both matching `call(string $method, array $params = []): array` exactly.
- **Return contract:** the **whole envelope** (`{ok, result, …}`) is returned, never `$json['result']` (L88). No typed `Message`/`User`/`Boolean` shape is ever produced or documented; all 40 docblocks say only `array<string, mixed>`.
- **Error contract:** `TelegramException` with `(int) $errorCode` (L85) and a `"Telegram Bot API [code]: description"` message; no `parameters` passthrough.
- **Zero regex:** no `preg_*` in the file (consistent with the `src/Bot/*` regex allow-list in `AGENTS.md`); all string handling uses `strtolower` (L58), `empty`, and string interpolation.

## 9. Consumers (blast radius of the `call()` contract)

`src/Laravel/Services/TeleframeClient.php:210, 217, 302` (`bot()` / `botFromVault()`); `src/Laravel/Services/UpdatePollerService.php:198, 205` (`pollBot(BotClient $bot, …)` → raw `call('getUpdates', …)`); `src/Teleframe/Notify/NotificationSender.php:50`; `src/Teleframe/Identity/Channels/TelegramChannel.php:188` (`new BotClient($token)` — note: **no proxy config, no timeout/retries override** on this path); `src/Teleframe/BotMap/{BotEntry.php:34,48, BotMap.php:198-209, BotTransport.php}`; `src/Laravel/Facades/Teleframe.php:26-29`; `bin/test-e2e.php:133, 150`. Test coverage is thin: `.ledger/tests.md:42` — "2 (`BotClient`, `BotAccountScope`) | 1 (`tests/Bot`) | ~0.5 | thin: only `BotPackageTest`", and `tests/Bot/BotPackageTest.php` asserts only file location (L14-20) and constructibility (L25-28) — **no test exercises any of the 37 helpers, `call()`'s URL/encoding/retry/proxy/error branches, or `normalizeOptions()`**.
