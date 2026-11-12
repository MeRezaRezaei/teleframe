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
- `src/Laravel/**` (Services, Console, Http, Media, Realtime, Store, Models, Events, config)
- `src/Core/Services/**`
- `src/Core/MTProto/**` but EXCLUDING `src/Core/MTProto/TL/**` (that directory is the registry itself; do not audit it as a call site, though you may read it to understand declarations)

Note `UserAccountScope::call()` (src/Core/Services/UserAccountScope.php) forwards to `$this->mtproto->call()` which is the real encoder path, so anything routed through it counts. Also check `src/Laravel/Console/*` commands — several call Telegram methods directly, and a console command that sends a wrong key is a real production failure.

## What to look for
Find every place the code calls a raw Telegram MTProto method with an explicit params array. The patterns that matter:
- `->call('some.method', [ ... ])` — including `$scope->call(...)`, `$this->mtproto->call(...)`, `$client->call(...)`
- `->callMany([...])` with `['method' => ..., 'params' => [...]]` entries
- `['method' => 'x.y', 'params' => [...]]` array shapes
- Any array literal passed as params that is built up in a `$params = [...]` variable and then passed to a call
- `invokeWithLayer` / `initConnection` wrappers
Use grep/rg to enumerate call sites, e.g.:
```
cd /home/me/Documents/projects/teleframe && timeout 30 rg -n --no-heading "\->call\(|->callMany\(|'method' =>" src/Laravel src/Core/Services src/Core/MTProto
```
Then for each call site, extract (a) the method name, (b) the param keys, and check (b) against (a) with tlcheck.php. Params assembled via `array_merge` or spread from a variable need you to trace the origin of the keys; if you cannot resolve a key's origin with confidence, report it as UNRESOLVED with the file:line rather than guessing.

IMPORTANT nuance for `src/Laravel/Media/StorageMedia.php`: its docblock at line 27 and its returned array at line 58 mention `total_parts`. Determine whether that array is ever used as a TL params array (a defect if a key is undeclared) or is purely an internal planner shape that is never sent to `upload.saveBigFilePart` (NOT a defect). Trace it and say plainly which it is.

## Rules you inherit (non-negotiable)
- Wrap EVERY command in `timeout -k 5 <secs> <cmd>`, sized to the command's real expected duration. Exit 124 is a reportable named failure, not something to retry in a loop.
- Do NOT run the full `vendor/bin/phpunit` or `composer verify`. You are not running tests at all for this task.
- Do NOT run `php bin/scan-credentials.php`, do NOT commit, do NOT push.
- You MAY spawn your own subagents (up to depth 5) to parallelize the sweep across subdirectories. This is encouraged: split src/Laravel/ into independent subdirectory slices and dispatch them as parallel siblings if you can. You are explicitly permitted and encouraged to nest.
- Never ask a question you could answer by reading the code — go find it and report it.

## What to return
A precise report containing:
1. **COVERAGE AS A NUMBER**: how many TL constructor call sites you enumerated in your territory, and how many distinct methods those covered. Give the raw counts. Do not claim "audited everything" without a number.
2. **MISMATCHES**: for each one, the exact `file:line`, the method, the key sent, the key that IS declared, the evidence (the tlcheck.php output you got), and the resulting failure mode (silently dropped / throws with that exact message / harmless).
3. **CLEAN**: the methods whose keys all checked out, with counts, so the reader knows the sweep was not only reporting negatives.
4. **UNRESOLVED**: anything you could not trace, with file:line and why.
5. **METHODS NOT IN TLRegistry AT ALL** (exit 3), which would be a different and possibly worse defect.

Be exhaustive and exact within your territory. Report findings; do not fix anything.

I'll start by enumerating all TL call sites in my territory, then dispatch parallel subagents for slices.

82 lines matched (some are comments/log lines). Let me get the full picture, including patterns my first grep may have missed.

Console commands didn't appear — they must use a different call shape. Let me find it.

Console commands are thin delegators — real call sites are in 11 files. Let me verify the checker, then fan out slices in parallel.

Checker works. Now dispatching 4 parallel sibling subagents for the slices.

4 slices dispatched. While they run, let me independently verify the territory-wide enumeration.

Empty `--list` for methods that should have fields — let me calibrate the tool's behavior.

Critical: the checker returned **empty field lists** for `updates.getState`/`account.getAuthorizations`/`account.getPassword` — they'd report every key as UNDECLARED. I must determine if that's a tool artifact or real, or my agents will report false positives.

Confirmed: those 4 methods genuinely have **0 declared fields** (correct per TL schema) — the empty `--list` is real, not a tool bug. Now let me nail `TLEncoder`'s flags/optional semantics, which affects how I read every agent finding.

Note: `InitConnectionData` uses **camelCase** (`apiId`) but the registry declares **snake_case** (`api_id`). Let me find the actual args passed to `buildFirstQueryBody`.

initConnection is **CLEAN** (`proxy`/`params` are flags-conditional, correctly omitted with `flags=0`). Agent A returned but its text is truncated — I need the UNRESOLVED details.

Text is truncated at a fixed length. I'll verify `UserAccountScope.php` myself — the 4 `array_merge` passthroughs and the remaining 14 sites.

Only one in-repo caller passes non-empty `$options` (AppRuntime:191). Let me resolve that and batch-verify the remaining sites myself.

All 20 independently verified DECLARED. `UserAccountScope` is clean. Now collecting the other three slices.

Agent B complete and clean. Waiting on the remaining two slices.

Agent C found one UNDECLARED key (`_id`) and judged it harmless. That's a consequential judgement — let me verify it myself.

All 4 slices complete. Let me independently verify the two consequential claims: the `_id` "harmless" verdict and agent D's cross-territory find.

All four slices are in and I've independently verified the two consequential claims. Here is the report.

---

# TL Params-Key Audit — Territory Report

**Territory:** `src/Laravel/**`, `src/Core/Services/**`, `src/Core/MTProto/**` (excluding `src/Core/MTProto/TL/**`)
**Mode:** strictly read-only. No file edited/created/deleted; no writing git command run.

## 1. COVERAGE AS A NUMBER

| Slice | Scope | Call sites enumerated | Distinct methods |
|---|---|---|---|
| A | `src/Core/Services/**` (1 file, 573 lines) | **29** | 28 |
| B | `src/Laravel/Services/**` (16 files) | **10** literal + 1 indirect + 3 generic forwarders | 13 |
| C | `src/Core/MTProto/**` excl. `TL/` (21 files) | **17** `TLEncoder::encodeObject` + 2 connection `call()` | 22 |
| D | rest of `src/Laravel/**` (102 files, 16 subdirs) | **0** | 0 |

**Totals: 58 literal-params TL call sites + 9 generic forwarder/pass-through sinks = 67 enumerated touch points, covering 62 distinct TL constructors** (plus `getUpdates`, which is Bot-API/HTTP). Slice C alone verified **68 individual keys** against the registry; slice A verified **79 literal keys**.

## 2. MISMATCHES

**Exactly one UNDECLARED key in my territory — and it is harmless by design.**

**`src/Core/MTProto/Transport/VaultMtprotoAnswerer.php:433`** — constructor `user`, key sent `_id`.

```
UNDECLARED _id  -> TLEncoder drops it silently; if it is a
            required field of user the encode THROWS
            "TLEncoder: missing field '<declared>' for user"
```
`user`'s only non-flag required field is `id` (pos 32), which **is** present. `_id` is a marker holding the *browser's* `user#b1b8cc83` id, read back at `MtprotoServerSession.php:387` **after** `encodeObject` returns, to splice the ctor id over the layer-227 wire id. It is deliberately never a wire field. I proved this empirically rather than trusting the docblock:
```
user WITH _id:    ENCODE OK (64 bytes)
user WITHOUT _id: ENCODE OK (64 bytes)  same_bytes=true
```
Byte-identical output ⇒ **failure mode: harmless.** The "silently dropped" symptom occurs but carries no consequence, because the value is consumed post-encode by design.

**Zero defects of the hunted class in my territory.** No near-miss typo, no missing required field.

### Cross-territory find (outside my assignment — reporting, not fixing)

**`src/Teleframe/Store/TelegramStoreChannel.php:330`** is a **genuine second instance of the exact `total_parts` defect**, in the `uploadPart` closure:
```php
return $scope->call('upload.saveBigFilePart', [
    'file_id' => $fileId, 'file_part' => $part,
    'total_parts' => $totalParts,      // declared name is file_total_parts
    'bytes' => $bytes,
]);
```
Failure mode: loud `RuntimeException: TLEncoder: missing field 'file_total_parts' for upload.saveBigFilePart` on the **first part of every store upload** → the store channel is 100% non-functional. Notably `TelegramVault.php:602` carries an explicit 10-line comment warning about precisely this trap; `TelegramStoreChannel` was never given the same fix. (`total_parts` at `:397`/`:695` is only the internal `resilient` closure contract and is fine.)

## 3. CLEAN

- **Slice A — 29/29 sites, 79 literal keys, all DECLARED.** I independently re-verified 20 of them by hand: `channels.createChannel` (`broadcast`/`megagroup`/`for_import` are correctly flag-gated at bits 0/1/3), `contacts.importContacts`→`contacts`, `contacts.deleteContacts`→`id`, `contacts.search`→`q`,`limit`, `account.updateProfile`→`first_name`,`last_name`,`about` (bits 0/1/2), `messages.forwardMessages`→`from_peer`,`to_peer`,`id`,`random_id`, `messages.deleteMessages`→`id`,`revoke`, `channels.getParticipants` (all 5), `channels.inviteToChannel`, `channels.{getFullChannel,joinChannel,leaveChannel}`→`channel`, `contacts.getContacts`→`hash`, `account.{updateUsername,checkUsername}`→`username`, `account.updateStatus`→`offline`, `users.getFullUser`→`id`, `messages.readHistory`→`peer`,`max_id`, `messages.unpinAllMessages`→`peer`, `messages.updatePinnedMessage`→`peer`,`id`,`silent`,`pm_oneside`.
- **Slice B — 10/10 literal sites clean.** `auth.sendCode` (4/4), `auth.signIn`, `auth.resendCode`, `auth.checkPassword`, `auth.exportLoginToken` ×2 (identical), `auth.importLoginToken`→`token`, `updates.getDifference` (4 keys, only `pts_total_limit` bit set — `pts_limit`/`qts_limit` correctly left clear), `updates.getState` + `account.getPassword` + `account.getAuthorizations` + `help.getNearestDc` (0 declared fields, called with no params — correct).
- **Slice C — 22 constructors / 68 keys, all DECLARED and all 22 encode assertions pass.** **The high-value `initConnection` path is CLEAN**: `buildFirstQueryBody` has exactly one caller (`EncryptedConnection.php:309`); all 8 keys declared with correct spellings (`system_lang_code` at pos 5 is right, not a typo), and `proxy`/`params` are `flags` bits 0/1 so omitting them with `flags=0` is correct.
- **Slice D — 0 call sites across 102 files** (four independent sweep patterns). All 20 console commands confirmed as thin delegators; none builds a TL params array. The three flagged lines (`config/app.php:48`, `config/notify.php:100`, `NotifyServiceProvider.php:96`) are confirmed non-executing — `//`-prefixed, inside `/* */`, and inside a `/** */` docblock respectively.
- Flag-bearing methods are handled correctly throughout — flag bits are auto-derived from present args, and no site passes a flag-gated field with its bit clear.

## 4. UNRESOLVED

**Slice A — 4 `array_merge([...literals...], $options)` passthroughs.** The literal base keys are all DECLARED; only the caller-supplied `$options` keys are unresolved *at the call site*: `UserAccountScope.php:85` (`sendMessage`), `:106` (`sendMedia`), `:129` (`sendReaction`), `:203` (`searchMessages`). I traced in-repo callers: only `src/Teleframe/App/AppRuntime.php:191` passes a non-empty `$options`, and its keys come from the declarative app registry — not resolvable inside this package. A host app passing a bad key here would reproduce the defect class. This is an **API-shape observation, not a found defect.**

**Slice C — 5 pass-through sinks** whose key sets are owned by callers in `src/Teleframe` (outside my territory): `Client.php:272`, `Client.php:356`, `EncryptedConnection.php:308`, `MtprotoServerSession.php:368`, `MtprotoServerSession.php:386`. Concrete origin points flagged for whoever owns that slice: `BotMap.php:220`, `BotEntry.php:72,99`, `RelayTerminal.php:119`, `MtprotoChunkFetcher.php:33,51`, `TeleframeClient.php:94`. The known `TelegramVault` defect sits on exactly this kind of boundary.

**Slice D — 2 out-of-territory origins:** `MtprotoChunkFetcher` (reached from `IngestGateCommand.php:141`) and `AppRuntime::runCall` / `AppCallSpec` TL params.

## 5. METHODS NOT IN TLREGISTRY (exit 3)

Three, **all benign — none is a defect**:

- **`getUpdates`** — `UpdatePollerService.php:205`. Dispatched on `BotClient`, which builds a JSON HTTP POST to `api.telegram.org` (`BotClient.php:43-67`). No `TLEncoder`, no MTProto container; keys are Bot-API JSON names. "Wrong transport for the registry," not a missing constructor.
- **`Vector`** — intentional sentinel at `VaultMtprotoAnswerer.php:416`, intercepted at `MtprotoServerSession.php:353` and hand-packed as literal `0x1cb5c415` precisely because it has no registered name.
- **`preencoded`** — escape hatch for raw bodies the registry cannot express; intercepted at `MtprotoServerSession.php:360`, body passed through verbatim.

## The `StorageMedia` question — answered plainly

**NOT A DEFECT.** `src/Laravel/Media/StorageMedia.php`'s `total_parts` (docblock line 27, yielded line 58) is a **pure internal planner/chunk key that is never handed to the encoder**.

Evidence chain: `readFromDisk` has **zero in-repo PHP callers** — a repo-wide `rg readFromDisk` (excluding `vendor/`) returns only the definition at `:29` plus prose in three docs. The only `StorageMedia` references in PHP elsewhere are `use`/docblock/`@see` lines (`Facades/Teleframe.php:18,44`, `UserAccountScope.php:15,26`, a comment at `TelegramVault.php:27`). The single documented consumption, `docs/quickstart.md:132-135`, **re-keys correctly**: `part_index`→`file_part` and `total_parts`→`file_total_parts`, all 4 keys verified DECLARED. And `is_big` is a **method selector in a ternary, never a key**. The name is merely loose relative to the wire key.

## Two tool caveats worth carrying forward

1. **`tlcheck.php` can never emit `MISSING-REQUIRED`.** Its key-check form reports only `DECLARED`/`UNDECLARED` for keys you pass; with zero keys it prints no warning. **Required-field completeness cannot be tool-proven** — it must be checked by hand against `--list`, including flag-bit derivation. Every clean verdict above was hand-verified on that basis.
2. Its empty `--list` for `updates.getState` / `account.getPassword` / `account.getAuthorizations` / `help.getNearestDc` is **real, not a tool bug** — I confirmed via reflection that those four genuinely have 0 declared fields, and the `PHP Warning: ... $signature` plus the empty `signature:` line are cosmetic tool bugs only.

**Bottom line: the `total_parts` defect class does not occur anywhere in my assigned territory** (67 touch points, 62 constructors). The one UNDECLARED key found (`_id`) is provably byte-neutral. The class does recur one directory over, at `src/Teleframe/Store/TelegramStoreChannel.php:330`.
