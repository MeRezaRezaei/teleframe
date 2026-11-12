You are auditing a PHP repo at /home/me/Documents/projects/teleframe (branch main; other agents are working in the SAME worktree concurrently — you must NOT edit, create, or delete ANY file in the repo. You are strictly READ-ONLY. Do not run git commands that write. Do not touch files outside /tmp either).

## Context: the defect class being hunted
This package encodes MTProto TL requests. `TLEncoder::encodeObject()` (src/Core/MTProto/TL/TLEncoder.php) iterates the **registry's declared field list** in declared order and looks up each field's value in the caller's `$params` array **BY NAME** (`$args[$field['name']]`). Consequences, both real and important:
1. An **undeclared key** in `$params` (a key the TL schema does not declare for that constructor) is **silently dropped** — the value never reaches the wire.
2. A **missing required declared field** makes the encode **THROW** `RuntimeException: TLEncoder: missing field '<name>' for <constructor>`.
3. The ORDER of keys in the `$params` array is IRRELEVANT to the wire (the encoder reorders by declaration) — do not report key-ordering as a bug. Only NAMES matter.
4. A key that is a *near-miss typo* of a declared field (e.g. `total_parts` vs declared `file_total_parts`) is the worst case: it is silently dropped AND the real required field is then missing, so it throws.

We already found one instance of this: `src/Teleframe/Backup/TelegramVault.php:602` sends `total_parts` where `upload.saveBigFilePart` declares `file_total_parts`. We are hunting for every other instance across the codebase.

## A ready-made checker is installed
Run it like this (always with a real timeout, per this repo's rules):
```
cd /home/me/Documents/projects/teleframe && timeout 60 php /tmp/codeg-acp/564978-d16789d3/opencode/tlcheck.php --list '<method>'
cd /home/me/Documents/projects/teleframe && timeout 60 php /tmp/codeg-acp/564978-d16789d3/opencode/tlcheck.php '<method>' '<key1>' '<key2>'
```
`--list` prints every declared field of a method with its position and type. The second form prints DECLARED or UNDECLARED per key. Exit 3 means the method is not in TLRegistry at all (also worth reporting).

## Your assigned territory (only this)
Sweep these directories for TL constructor calls:
- `src/Teleframe/**` (this includes Backup/, Vault/, Store/, Notify/, Daemon/, Ingest/, Bus/, Control/, Backfill/, AccountLifecycle/, Handler/, Message/, Realtime/, etc.)
- `src/Bot/**`

EXCLUDE from your reporting: nothing. But note that findings in `src/Teleframe/Store/` and `src/Teleframe/Notify/` are being handled by OTHER live agents — still REPORT them (they need to hear about it), just be precise.

## What to look for
Find every place the code calls a raw Telegram MTProto method with an explicit params array. The patterns that matter:
- `->call('some.method', [ ... ])` — including `$scope->call(...)`, `$this->mtproto->call(...)`, `$client->call(...)`
- `->callMany([...])` with `['method' => ..., 'params' => [...]]` entries
- `['method' => 'x.y', 'params' => [...]]` array shapes
- Any array literal passed as params that is built up in a `$params = [...]` variable and then passed to a call
- `invokeWithLayer` / `initConnection` wrappers
Note `UserAccountScope::call()` (src/Core/Services/UserAccountScope.php) forwards to `$this->mtproto->call()` which is the real encoder path, so anything routed through it counts.

Use grep/rg to enumerate call sites, e.g.:
```
cd /home/me/Documents/projects/teleframe && timeout 30 rg -n --no-heading "->call\(|->callMany\(" src/Teleframe src/Bot
```
Then for each call site, extract (a) the method name, (b) the param keys, and check (b) against (a) with tlcheck.php. Params assembled via `array_merge` or spread from a variable need you to trace the origin of the keys; if you cannot resolve a key's origin with confidence, report it as UNRESOLVED with the file:line rather than guessing.

## Also check these two known-suspicious items in your territory
- `src/Teleframe/Store/TelegramStoreChannel.php:327-330` calls `upload.saveBigFilePart` and appears to send `total_parts`. Verify and report with evidence.
- `src/Teleframe/Store/TelegramStoreChannel.php:398` — check what method that call targets and whether its keys are declared.
- `src/Laravel/Media/StorageMedia.php:27,58` mentions `total_parts` in a docblock and a returned array — check whether that array is ever fed as params to a TL call and whether `total_parts` is a declared key for that method. A docblock/array key that is internal (never a TL wire key) is NOT a defect — say so explicitly if that's the case.

## Rules you inherit (non-negotiable)
- Wrap EVERY command in `timeout -k 5 <secs> <cmd>`, sized to the command's real expected duration. Exit 124 is a reportable named failure, not something to retry in a loop.
- Do NOT run the full `vendor/bin/phpunit` or `composer verify`. You are not running tests at all for this task.
- Do NOT run `php bin/scan-credentials.php`, do NOT commit, do NOT push.
- You MAY spawn your own subagents (up to depth 5) to parallelize the sweep across subdirectories. This is encouraged: if you can split src/Teleframe/ into independent subdirectory slices and dispatch them as parallel siblings, DO IT. You are explicitly permitted and encouraged to nest.
- Never ask a question you could answer by reading the code — go find it and report it.

## What to return
A precise report containing:
1. **COVERAGE AS A NUMBER**: how many TL constructor call sites you enumerated in your territory, and how many distinct methods those covered. Give the raw counts. Do not claim "audited everything" without a number.
2. **MISMATCHES**: for each one, the exact `file:line`, the method, the key sent, the key that IS declared, the evidence (the tlcheck.php output you got), and the resulting failure mode (silently dropped / throws with that exact message / harmless).
3. **CLEAN**: the methods whose keys all checked out, with counts, so the reader knows the sweep was not only reporting negatives.
4. **UNRESOLVED**: anything you could not trace, with file:line and why.
5. **METHODS NOT IN TLRegistry AT ALL** (exit 3), which would be a different and possibly worse defect.

Be exhaustive and exact within your territory. Report findings; do not fix anything.

I'll start by enumerating the call sites in my territory, then parallelize the deep sweep.

23 files, 68 raw call sites. Dispatching parallel subagents across independent slices now.

`agent_type` only accepts `open_code`. Re-dispatching.

Subagents dispatched. Now I take the Store/Backup slice and the uncovered subdirs myself.

`-rn` was parsed as `--replace n` — my mistake. Re-running correctly.

My slice is complete. Collecting the subagent results.

Slice A (src/Bot) done — 38 sites, 0 mismatches. Waiting on the rest.

Slice C (Notify) found 2 defects. Waiting on Passport, BotMap/Control/Daemon/Ingest/App, and the Store sweep.

All 5 subagents complete. Verifying the two newly-surfaced claims myself before reporting.

All subagents complete; both new claims independently confirmed. Report below.

---

# TL PARAM-KEY AUDIT — `src/Teleframe/**` + `src/Bot/**`

## 1. COVERAGE AS A NUMBER

| Metric | Count |
|---|---|
| Raw `->call(` / `->callMany(` grep hits in territory | **68** |
| Call sites enumerated & adjudicated | **68** (100%) |
| — reaching the MTProto `TLEncoder` | **25** |
| — Bot API over JSON/HTTPS (never reach encoder) | **43** |
| Distinct methods covered | **61** (38 Bot API + 23 MTProto) |
| Distinct MTProto methods whose keys were key-checked | **24** |
| Additional typed-scope-helper sites (→`UserAccountScope`) | **25** |
| Distinct nested TL constructors checked | **13** |
| `callMany()` / `['method'=>,'params'=>]` wire shapes in territory | **0** (every `'method' =>` hit is a log/telemetry/dedup field) |
| `invokeWithLayer` / `initConnection` in territory | **0** |

Slice decomposition: 5 parallel subagents (Bot, Passport, Notify, BotMap/Control/Daemon/Ingest/App, Store-wide + StorageMedia) + I audited Store/Backup and 14 uncovered subdirs directly.

## 2. MISMATCHES — 4 real defects

### 🔴 A. `TelegramStoreChannel.php:330` — `total_parts` — **THROWS** *(the assigned known item: STILL PRESENT)*
```
$ php tlcheck.php 'upload.saveBigFilePart' 'file_id' 'file_part' 'total_parts' 'bytes'
DECLARED   file_id : long (pos 0)
DECLARED   file_part : int (pos 1)
UNDECLARED total_parts  -> TLEncoder drops it silently; ... the encode THROWS
            "TLEncoder: missing field '<declared>' for upload.saveBigFilePart"
DECLARED   bytes : string (pos 3)
```
Declared name is **`file_total_parts`** (pos 2). Chain: `putChunk():395` → `dispatchResilient():695` (reads internal `$params['total_parts']`) → `api['uploadPart']():327` → throws. `uploadPart` is the *only* `saveBigFilePart` route in the class, so every `putChunk` dies on part 0.

**Answer on `TelegramStoreChannel.php:398` (the second assigned item):** it is **not** a TL call. It is a row in the `ResilientCall` payload array, and `total_parts` at :398 is a legitimate **internal** key — consumed at `:695` as `$params['total_parts']` and passed as a positional arg. The same *name* is then reused verbatim at `:330` where it becomes a wire key, and **that** reuse is the defect.

### 🔴 B. `TelegramStoreChannel.php:451-455` — `inputMediaDocument` missing `id` — **THROWS** *(NEW, worst severity)*
```php
'_' => 'inputMediaDocument',
'document' => $reference->toInputDocumentFileLocation(),   // :453
'force_file' => true,                                     // :454
```
```
$ php tlcheck.php --list 'inputMediaDocument'
  pos 0: flags : #      pos 1: spoiler : true flagWord=flags.2
  pos 2: id : InputDocument                               <-- REQUIRED, non-flag
$ php tlcheck.php 'inputMediaDocument' 'document' 'force_file'
UNDECLARED document
UNDECLARED force_file
```
`id` is required and non-flag ⇒ `RuntimeException: TLEncoder: missing field 'id' for inputMediaDocument`. `force_file` exists only on `inputMediaUploadedDocument`. This is a copy-paste of the uploaded-document shape onto the by-reference constructor. **Every "publish a file Telegram already holds" fails unconditionally.** The sibling `sendDocument` path (`:335-343`) is clean.

### 🟠 C. `Notify/UserScopeTransport.php:240` — `reply_to_msg_id` — **SILENTLY DROPPED, does NOT throw** *(NEW)*
```php
$wire['reply_to_msg_id'] = $thread;   // :240
```
`messages.sendMessage` declares `reply_to : InputReplyTo flagWord=flags.0` (pos 10), **not** `reply_to_msg_id`. Because `reply_to` is optional/flag-gated, no required field is missing — the encode **succeeds**, the bit is never set, and every forum-topic notification lands in **General**. No exception, no log. Near-miss nesting conflation: `reply_to_msg_id` is a field of the *nested* `inputReplyToMessage` (pos 1, confirmed declared). Correct shape: `$wire['reply_to'] = ['_' => 'inputReplyToMessage', 'reply_to_msg_id' => $thread]`. Three tests (`tests/Notify/UserScopeSenderTest.php:91,279`, `UserScopeTransportReachabilityTest.php:161`) and `UserAccountScope.php:77`'s docblock assert the **wrong** shape.

### 🟠 D. `Notify/PremiumProbe.php:88` — `users.getFullUser` — **THROWS** *(NEW, type-level)*
```php
$response = ($this->call)('users.getFullUser', ['id' => $userId]);
```
`id` is **declared** (`: InputUser`, pos 0) but `$userId` is a bare `int`; `inputUser` needs `user_id` + `access_hash` and the probe has no hash. Throws `TLEncoder: cannot encode InputUser from scalar`. Masked: `probe()` catches `Throwable` at `:91` → `PremiumStatus::unknown()`, so the probe degrades to the static config flag forever with no visible signal.

**Adjacent type-level suspects** (name-clean, value-shape unproven): `Store/Backup/PeerMembership.php:105-108` (`channels.inviteToChannel` `users` = `Vector<InputUser>`, code passes raw ints/`@usernames`) and `:156,:180` (`channels.joinChannel` `channel` = `InputChannel`, code passes an `inputPeerChannel`).

## 3. CLEAN — verified key-for-key

**MTProto, 24 methods:** `auth.importBotAuthorization` (4/4) · `auth.importAuthorization` (2/2) · `auth.exportAuthorization` (1/1) · `auth.checkPassword` (1/1) · `account.getPassword` (0/0) · `account.getAuthorizationForm` (3/3) · `account.acceptAuthorization` (5/5) · `help.getPassportConfig` (1/1) · `messages.getDialogs` (5/5) · `messages.sendMessage` (3/3 + `entities`) · `messages.sendMedia` (4/4) · `messages.getHistory` (8/8) · `messages.search` (11/11) · `messages.deleteMessages` (2/2) · `users.getUsers` · `updates.getState` (0/0) · `updates.getDifference` (3/3, `flags` auto-computed) · `channels.joinChannel` · `channels.inviteToChannel` · `channels.getParticipants` (5/5) · `channels.createChannel` (2/2) · `upload.saveFilePart` (3/3) · `upload.saveBigFilePart` (4/4 at `TelegramVault.php:612`) · `upload.getFile` (3/3 × 4 sites).

**13 nested constructors:** `inputMediaUploadedDocument`, `inputFile`, `inputFileBig`, `documentAttributeFilename`, `inputDocumentFileLocation` (5/5 × 6 sites), `inputCheckPasswordSRP` (3/3), `inputPeerUser/Chat/Channel/Empty`, `channelParticipantsAdmins`, `inputReplyToMessage`.

**Not TL — proven no encoder reach:** 37 `BotClient.php` sites (`BotClient.php:67` posts `$params` as JSON), `BotMap` ×4, `Notify/BotApiTransport.php:38`, `Notify/NotificationSender.php:124`. `src/Bot/Methods/Generated/Bots.php` (980 lines) dispatches 0 calls.

**Assigned item — ALREADY FIXED, not a finding:** `Backup/TelegramVault.php:612` now reads `$params['file_total_parts']`, with a comment block at `:602-611` documenting the defect. Verified 4/4 DECLARED. `Notify/MtProtoDocumentUploader.php:86` is the correct twin.

**Assigned item — NOT A DEFECT (explicit):** `Laravel/Media/StorageMedia.php:27,58`. `total_parts` is an **internal Generator contract key**, never a wire key. `readFromDisk()` has **zero callers** anywhere in `src/` or `tests/` — only a `use` import + `@see` in `UserAccountScope.php:15,26` and `Facades/Teleframe.php:18,44`. The one prose consumer, `docs/quickstart.md:134`, correctly re-keys it: `'file_total_parts' => $part['total_parts']`. It never reaches `TLEncoder`. (It *is* dead public API + an untested trap, but not this defect.)

## 4. UNRESOLVED

| Site | Why |
|---|---|
| `Control/RelayTerminal.php:119` | `$message->method` originates from an external relayed WebSocket frame. No `MethodRegistry::apiOf()` guard on this path. Unbounded host-input surface — a client typo produces exactly failure mode A. |
| `App/AppRuntime.php:263,266` | `[$transport,'call']($appCall->method, $appCall->params)` — params read verbatim from Laravel config (`teleframe.app.apps[*].calls[*]`). `assertCatalogModeMatches():363-381` validates the **method name** only, never param keys. |
| `App/AppRuntime.php:191` → `UserAccountScope.php:85` | base 3 keys clean; merged `$options` caller-supplied. |
| `Notify/UserScopeTransport.php:233,245,282` | `peer` (host-supplied nested ctor), `entities` (built in `Message/`), `media` (injected `callable` uploader) — seam values, not statically checkable. |
| `Passport/AuthorizationFormService.php:101-102` | `value_hashes`/`credentials` are pure host pass-through; nested `_` must be lowercase (`secureValueHash`, PascalCase = exit 3). |

## 5. METHODS NOT IN TLRegistry (exit 3)

**None that are actually dispatched over MTProto.** All 24 TL methods + 13 nested constructors resolve `exit=0`.

The 38 exit-3 hits are all Bot API names (`getMe`, `sendMessage`, `getMyCommands`, `setWebhook`, …) reached only over JSON/HTTPS. Exit 3 here means *"not a TL constructor"*, which is **correct** — reporting them as defects would demand a field list for a protocol that has none.

---

**Fix priority: B → A → C → D.** B is a hard throw on a whole feature; A throws on every sealed-backup chunk; C is invisible in production (wrong topic, no signal); D is caught and masked. I made no edits.
