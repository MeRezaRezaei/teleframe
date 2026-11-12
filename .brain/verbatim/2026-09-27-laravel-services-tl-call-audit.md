READ-ONLY AUDIT of a PHP repo at /home/me/Documents/projects/teleframe (branch main). Other agents work in the SAME worktree concurrently: you MUST NOT edit, create, or delete ANY file. Do not run git commands that write. Do not touch files outside /tmp. Read-only: use Read/Grep/rg and the checker script only.

## Background: the defect class
This package encodes MTProto TL requests. `TLEncoder::encodeObject()` (src/Core/MTProto/TL/TLEncoder.php) iterates the TL registry's DECLARED field list in declared order and looks up each field's value in the caller's `$params` array BY NAME ($args[$field['name']]). Therefore:
1. An UNDECLARED key in $params is SILENTLY DROPPED (value never reaches the wire).
2. A MISSING required declared field makes encode THROW `RuntimeException: TLEncoder: missing field '<name>' for <constructor>`.
3. Key ORDER in $params is irrelevant (encoder reorders by declaration) — NEVER report key-ordering as a bug. Only NAMES matter.
4. A near-miss typo (e.g. `total_parts` vs declared `file_total_parts`) is the worst case: silently dropped AND the real required field missing => throws.

A known instance already found elsewhere: src/Teleframe/Backup/TelegramVault.php:602 sends `total_parts` where `upload.saveBigFilePart` declares `file_total_parts`. We are hunting all other instances.

## Checker tool (already installed)
Always run with a real timeout:
```
cd /home/me/Documents/projects/teleframe && timeout -k 5 60 php /tmp/codeg-acp/564978-d16789d3/opencode/tlcheck.php --list '<method>'
cd /home/me/Documents/projects/teleframe && timeout -k 5 60 php /tmp/codeg-acp/564978-d16789d3/opencode/tlcheck.php '<method>' '<key1>' '<key2>' ...
```
`--list` prints every declared field with position and type. The second form prints DECLARED or UNDECLARED per key. Exit 3 = method not in TLRegistry at all (report this, it is a different/worse defect). Note: the tool prints a harmless PHP Warning about `$signature` on --list and still exits 0; ignore that warning.

## YOUR SLICE: src/Laravel/Services/**
Known call sites (verify line numbers yourself):
- src/Laravel/Services/UpdatePollerService.php:205 `$bot->call('getUpdates', [...])`, :310 `$user->call('updates.getState')`, :352 `$user->call('updates.getDifference', [...])`
- src/Laravel/Services/TeleframeAuthService.php:152 `auth.sendCode`, :238 `auth.signIn`, :307 `auth.resendCode`, :394 `account.getPassword` (no params), :397 `auth.checkPassword`, :424 `auth.exportLoginToken`, :486 `auth.exportLoginToken` (second site — check if params differ), :529 `auth.importLoginToken` with `['token' => $token]`
- src/Laravel/Services/TeleframeClient.php:68-69 `$this->user()->call($name, $request)` / `$this->bot()->call($name, $request)` (generic method-name-and-params forwarder — trace where $name/$request come from and whether they are literals anywhere in the class or its callers), :74 `'method' => $name` in a callMany-style request array, :94 `$this->user()->mtproto->callMany($requests)`

IMPORTANT on TeleframeClient: it is a generic dispatcher, so the concrete method names + keys may be supplied by the CALLER rather than literal in that file. Trace its public entry points and, where possible, the in-repo callers in src/Laravel/** for literal method names with literal params arrays. If a key origin cannot be resolved with confidence, report UNRESOLVED with file:line.

Also audit the REST of src/Laravel/Services/** — list the directory and do not assume these three files are all of it. Look for any other TL call shape.

Also relevant: the `getUpdates` call in UpdatePollerService is a Bot-API method on a bot scope; verify whether it is a real TL method in the registry or a Bot-API/HTTP method — if it is not in TLRegistry (exit 3) say so explicitly and explain what that means.

## Method
1. Read each call site in full context (not just the grep line) — the array literal may span many lines, and may be built via `array_merge([...], $extra)` or a `$params = [...]` variable or spread/`...$x`. For array_merge/spread you MUST trace the origin of EVERY key. If you cannot resolve a key's origin with confidence, report UNRESOLVED with file:line and your reason — do NOT guess.
2. For each call site: run `--list '<method>'` to see the full declared field set, then run the key-check form for the keys you send.
3. Judge each key as DECLARED / UNDECLARED / MISSING-REQUIRED, and state the resulting failure mode.

## Rules
- Wrap EVERY command in `timeout -k 5 <secs> <cmd>`, sized to real expected duration. Exit 124 is a reportable named failure, do not retry in a loop.
- Do NOT run vendor/bin/phpunit or composer verify. Do NOT run php bin/scan-credentials.php. Do not commit or push.
- Never ask a question you could answer by reading the code — go find it and report it.

## What to return (be exact and quantitative)
1. COVERAGE AS A NUMBER: exact count of TL constructor call sites you enumerated in this slice, and how many distinct methods.
2. MISMATCHES: for each — exact file:line, method, key sent, key that IS declared, the verbatim relevant tlcheck.php output, and the failure mode (silently dropped / throws with exact message / harmless).
3. CLEAN: methods whose keys all checked out, with counts, so the sweep is not only negatives.
4. UNRESOLVED: anything untraceable, with file:line and why.
5. METHODS NOT IN TLRegistry (exit 3).
Report findings only; fix nothing.

I'll start by exploring the directory structure and reading the call sites.

Directory has 16 files, not just 3. Let me read the primary call sites in full context.

Now UpdatePollerService plus a grep for any other TL call shapes across the rest of the directory.

Complete call-shape picture obtained. Note `ReadOnlyVaultDispatch.php:168` is a second generic dispatcher. Let me read it and start the checker runs in parallel.

ReadOnlyVaultDispatch is a pass-through guard, not a constructor call site. Now let me run the checker across all methods in parallel.

All keychecks clean. Let me sanity-check that the tool actually reports MISSING-REQUIRED, using the known-bad reference case, and verify `getUpdates` is HTTP vs TL.

Tool sanity confirmed (correctly flags UNDECLARED + names declared field). Now tracing `TeleframeClient::dispatch` callers and confirming `BotClient::call` has no TL path.

Confirmed: `BotClient::call` is pure HTTP JSON (no TLEncoder path). Now checking whether `TeleframeClient::dispatch`/`callMany` have any in-repo callers with literal method names.

`dispatch`'s only real callers use generated `Methods::...->toRequest()` builders. Let me check the two literal `callMany` call sites (example + doc) and confirm generated builders are registry-derived.

Generated builders bake in a required-name list (self-validating). Let me verify the two literal `callMany` param sets.

All three literal `callMany` entries are clean. Final sweep: confirm the remaining 11 files in the slice contain no other TL call shape.

Two final validations: does the tool actually report MISSING-REQUIRED, and is `messages.getSearch` (referenced in ReadOnlyVaultDispatch's allow-list) real?

Tool caveat found: it reports only DECLARED/UNDECLARED, **not** MISSING-REQUIRED — so I verified required-field completeness by hand against `--list`. One array_merge origin remains to trace: `compute2faProof` at line 398.

`computeSrpProof` returns exactly `srp_id`, `A`, `M1` — matching `inputCheckPasswordSRP`. Let me confirm the encoder consumes `_` as a nested type marker (not a field).

One last completeness check: `TeleframeAuthService.php:460` `$bot->login()` reaches a TL constructor internally.

Audit complete. No files were modified.

## 1. COVERAGE

**Directory audited:** `src/Laravel/Services/**` = **16 files** (not 3). 11 contained no TL call shape at all.

| Category | Count |
|---|---|
| Literal-param **TL** call sites in slice | **10** (UpdatePollerService 2, TeleframeAuthService 8) |
| Indirect TL site reached from slice (`:460` → `BotAccountScope::login`) | 1 |
| Non-TL (HTTP Bot API) call sites | 1 |
| Generic forwarders in `TeleframeClient` (`:68`, `:69`, `:94`) | 3 |

**Distinct methods: 13** — 12 in TLRegistry + `getUpdates` (not in registry).

## 2. MISMATCHES

**ZERO.** No undeclared key, no near-miss typo, no missing required field in this slice. The `total_parts`/`file_total_parts` class does not recur here.

I validated the checker itself first (it correctly flags the known-bad reference):
```
UNDECLARED total_parts  -> TLEncoder drops it silently; if it is a
            required field of upload.saveBigFilePart the encode THROWS
            "TLEncoder: missing field '<declared>' for upload.saveBigFilePart"
```

⚠️ **Tool caveat affecting confidence:** the key-check form reports only `DECLARED`/`UNDECLARED` for keys you pass — it **never** emits `MISSING-REQUIRED` (verified: `users.getUsers` with zero keys printed no warning). So required-field *completeness* cannot be tool-proven; I verified it by hand against each `--list`, including flag-bit derivation.

## 3. CLEAN (10/10 literal sites, all keys DECLARED)

| Site | Method | Keys sent | Declared set |
|---|---|---|---|
| `UpdatePollerService.php:310` | `updates.getState` | none | none (0 fields) |
| `UpdatePollerService.php:352` | `updates.getDifference` | pts, pts_total_limit, date, qts | flags#, pts, pts_limit(f.1), pts_total_limit(f.0), date, qts, qts_limit(f.2) |
| `TeleframeAuthService.php:152` | `auth.sendCode` | phone_number, api_id, api_hash, settings | all 4 |
| `:238` | `auth.signIn` | phone_number, phone_code_hash, phone_code | flags#, phone_number, phone_code_hash, phone_code(f.0), email_verification(f.1) |
| `:307` | `auth.resendCode` | phone_number, phone_code_hash | flags#, phone_number, phone_code_hash, reason(f.0) |
| `:394` | `account.getPassword` | none | none |
| `:397` | `auth.checkPassword` | password | password |
| `:424` | `auth.exportLoginToken` | api_id, api_hash, except_ids | all 3 |
| `:486` | `auth.exportLoginToken` | api_id, api_hash, except_ids | identical to `:424` |
| `:529` | `auth.importLoginToken` | token | token |

Flag-bearing methods are **correct**: `auth.signIn` sends `phone_code` (bit 0) and omits `email_verification` (bit 1); `auth.resendCode` omits flag `reason`; `updates.getDifference` sets only `pts_total_limit` (bit 0), leaving `pts_limit`/`qts_limit` clear. All required non-flag fields present in every case.

**Traced non-literal origins (2 of them, both clean):**
- `:398` `array_merge(['_' => 'inputCheckPasswordSRP'], $srpProof)` → `PasswordCalculator::computeSrpProof` (`PasswordCalculator.php:136-140`) returns exactly `srp_id`, `A`, `M1` = all 3 declared fields of `inputCheckPasswordSRP`. `_` is consumed as the nested constructor by `TLEncoder.php:70` (`$value['_']`), not encoded as a field.
- `:156` `'settings' => ['_' => 'codeSettings']` → real constructor, all 10 fields flag-gated, so empty = flags 0 is valid.

**`:460` `$bot->login()`** → `BotAccountScope.php:38` sends `flags, api_id, api_hash, bot_auth_token` — all 4 declared, exact names.

**Generic forwarders traced to real in-repo literals.** `TeleframeClient::dispatch`'s only src callers use generated `Methods::…->toRequest()` builders, which bake in a required-name list (`Core/Methods/Generated/Users.php:47-58`) — registry-derived, not hand-written. The literal `callMany` payload is `examples/batch-bench.php:35-39`: `help.getNearestDc` `[]` (0 declared fields), `users.getUsers` `['id'=>…]` (`id` DECLARED), `updates.getState` `[]` (0 fields) — all clean. `docs/scaling.md:134` shows the same three.

## 4. UNRESOLVED

**None.** Every site resolved. The remaining 11 files (EventDispatcherSink, ReadOnlyScope, RelayActiveAccount, RelayDispatchContext, RelayFactory, RelayReadOnlyGrants, RelayScope, RelaySessionResolver, RelayTicketBroker, RelayVaultTerminalFactory, RoutingPeerResolver) contain no TL call shape — the only `call(` hits are Lua `redis.call` in a `RelayTicketBroker.php:41` script and an `'mtproto-user'` label string.

Two things I checked and dismissed as *not* key-naming defects, noted for completeness:
- `ReadOnlyVaultDispatch.php:168 __invoke($method, $params)` is a **pass-through guard** — `$params` is forwarded opaquely to `$this->dispatch`; it never builds params and its 60+ method literals are allow-list *names* compared via `in_array`/`str_starts_with`.
- `ReadOnlyVaultDispatch.php:89` allow-lists `messages.getSearch`, which is confirmed **not in the registry** (exit 3) — its own comment says so. Dead entry in a read-only allow-list, not an encoder risk.

## 5. NOT IN TLRegistry (exit 3)

`getUpdates` — `UpdatePollerService.php:205`. This is **not a defect and not in the encoder's blast radius**:

```
METHOD-UNKNOWN getUpdates
```
It is dispatched on `BotClient` (`$bot->call('getUpdates', ['offset','limit','timeout'])`), and `BotClient::call` (`src/Bot/Services/BotClient.php:43-67`) builds a JSON HTTP POST to `https://api.telegram.org/bot<token>/<method>` — no `TLEncoder`, no binary MTProto container. Keys are Bot-API JSON field names. Only the MTProto user scopes (`UserAccountScope::call` → `Core/Services/UserAccountScope.php:62-64` → `mtproto->call`) reach `TLEncoder`. Exit 3 here means "wrong transport for the registry", not a missing constructor.

**Bottom line: 13/13 sites in this slice are correct; the slice contributes no instance of the defect class.**
