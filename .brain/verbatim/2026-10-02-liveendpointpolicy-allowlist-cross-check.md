You are a read-only cross-check child, level L3. Repo: /home/me/Documents/projects/teleframe. You are the child of an L2 lane that is writing one test file. You MUST NOT edit ANY file. Read-only, report only.

BOUND EVERY COMMAND with `timeout -k 5 <secs>`. Never open .env. Never contact Telegram. Never run the full test suite, composer verify, or phpstan over src. Do not run git commit/push/checkout/stash or any git command that mutates state (`git status`, `git log`, `git diff` are fine). Do not touch src/Teleframe/Mirror/Models/TfMessageFromId.php or docs/schema/model-build-order.md.

TASK — cross-check the LiveEndpointPolicy allowlist against the real method catalog, and report a mismatch table.

1. Read src/Teleframe/Warm/LiveEndpointPolicy.php (full). The relevant constant is LIVE_SAFE (around lines 75-95) and DESTRUCTIVE_VERBS (lines 58-65).

2. Load the catalog src/Schema/schema/methods-mtproto.json with a single bounded `php -r` script (json_decode -> $j['methods']). Report:
   - the exact top-level keys of the JSON document
   - the exact count of entries in $j['methods']
   - the exact key set of ONE representative entry (e.g. $j['methods']['account.getPassword']) — I need to know whether entries carry a 'method' sub-key or only id/params/return/errors/wire, and the exact shape of the 'wire' sub-array
   - whether $j['wire'] (top level, NOT the per-method wire) contains anything relevant to callability

3. Produce a table, one row per LIVE_SAFE allowlist key, with columns: allowlist name | present in catalog? | wire.callable | id | the file:line in LiveEndpointPolicy.php where that entry is declared. Compute the declaration line by scanning the file for the key rather than guessing.

4. Then check for OTHER allowlist names I may have missed: search the whole repo for every reference to LiveEndpointPolicy::LIVE_SAFE, LiveEndpointPolicy::liveSafeMethods, LiveEndpointPolicy::isLiveSafe and LiveEndpointPolicy::refusalReason (grep, bounded). Report every file:line and whether it hardcodes any method name that I would then need to cross-check against the catalog. I only want to KNOW about these; do not fix anything.

5. Independently verify: does the string 'auth.getPassword' appear ANYWHERE in src/Schema/schema/methods-mtproto.json or src/Schema/schema/methods-botapi.json, in any form (as a key, inside a string value, in an 'id' mapping, in a `---functions---` section)? Report exactly what you found, including a negative result if negative. Also report the closest real names containing 'getPassword' and their file:line offsets if you can get them.

6. Check tests/ for any test that already asserts an allowlist entry exists in the catalog (grep tests/ for LIVE_SAFE and for 'auth.getPassword'). I need to know whether another lane already pins this, so I do not duplicate.

RETURN, as compact plain text: (a) the table from step 3; (b) the entry shape answer from step 2; (c) the list of every call-site from step 4 with any hardcoded method names; (d) a clear YES/NO for step 5 with the evidence; (e) a clear YES/NO for step 6 with file:line. No preamble, no summary essay, no praise.

I'll start by reading the policy file and probing the catalog.

(a) TABLE — LIVE_SAFE vs catalog (src/Schema/schema/methods-mtproto.json)

```
name                   inCatalog  wire.callable  id           declLine (LiveEndpointPolicy.php)
users.getUsers         YES        true           0x0d91a548   76
users.getFullUser      YES        true           0xb60f5918   79
help.getConfig         YES        true           0xc4f9186b   82
help.getNearestDc      YES        true           0x1fb33026   85
auth.getPassword       NO         -              -            88   <-- MISMATCH
account.getPassword    YES        true           0x548a30f5   92
```
Decl lines computed by scanning the file with `/^\s*'([a-zA-Z]+\.[a-zA-Z]+)'\s*=>/` — 6 matches total, no extra/missed keys in the const. Sole mismatch: `auth.getPassword` (line 88) is a phantom; `account.getPassword` (line 92) already covers that function, and its docblock at line 93-94 even names `auth.resetPassword` as "a different method" — which is itself also phantom (real name is `account.resetPassword`).

(b) CATALOG ENTRY SHAPE
- Top-level keys, exact order: `_generated, api, layer, layers, source, wire, methods`
- `count($j['methods'])` = **823**
- Per-method entry keys (uniform, 823/823 each, no exceptions): `id, params, return, docs, errors, description, wire`
- **NO `method` sub-key** — entries carrying one: **0**. So the key of `$j['methods']` IS the method name; any code doing `['method'] ?? $method` always falls through to `$method`.
- `wire` sub-array, exact shape (823/823 each): `{ callable: bool, blocked_by: ?string, reason: ?string, envelope: bool, envelope_reason: ?string, client_built: bool }`
- `$j['wire']` (top level) is aggregate-only, carries **nothing per-method callability**: `{ callable_count: 787, unsupported_count: 36, envelope_count: 11, mirror_files: ["api_full.tl","mtproto_full.tl"], mirror_layer: 227, note: "...Ask MethodRegistry::isCallable()/unsupportedReason() for the authoritative answer." }`

(c) CALL SITES (grep, `src tests bin`)
- src/Teleframe/Warm/LiveEndpointPolicy.php:139 — string mention inside a refusal message, not a call.
- tests/Live/LiveWarmFenceTest.php:150 `isLiveSafe($name)`; :159 `refusalReason($name)`; :176 `refusalReason($method)`; :184 `refusalReason('users.getUsers')`; :185 `isLiveSafe('users.getUsers')`; :195 `refusalReason('someNewNamespace.doSomethingInteresting')`; :202 `liveSafeMethods()`; :203 `refusalReason($method)`; :205 `assertArrayHasKey($method, ...LIVE_SAFE)`; :206 reads `LIVE_SAFE[$method]`; :214 `refusalReason('messages.sendMessage')`; :216 `refusalReason('help.getConfig')`; :221 `classify(['users.getUsers','account.deleteAccount'])`
  - hardcoded names: `users.getUsers` (real, callable), `someNewNamespace.doSomethingInteresting` (deliberate synthetic), `messages.sendMessage` (real), `help.getConfig` (real), `account.deleteAccount` (real, excluded), `account.deleteAccount`/`auth.resetAuthorizations`/`auth.logOut` at :174.
- bin/warm-live-host.php:178 `liveSafeMethods()`; :184 `refusalReason($mustDeny)`; :364 `refusalReason($method)`
  - hardcoded names, only one line: `bin/warm-live-host.php:183` → `['account.deleteAccount', 'auth.resetAuthorizations']`, both REAL catalog keys (0x… present, callable). No phantom method names in this file.
- No other file in the repo references any of the four symbols.

(d) STEP 5 — `auth.getPassword` in the catalogs: **NO** (negative, verified two ways)
- `grep -c "auth.getPassword" src/Schema/schema/methods-mtproto.json` → **0**
- `grep -c "auth.getPassword" src/Schema/schema/methods-botapi.json` → **0**
- Byte-offset grep `-o -b "auth\.getPassword"` on both files: zero hits in either. Not present as a key, not inside any string value, not in an id mapping.
- Catalog key dump of all 28 `auth.*` methods confirms no `auth.getPassword` among them (nearest: `auth.checkPassword` 0xd18b4d16, `auth.resetAuthorizations` 0x9fab0d1a, `auth.requestPasswordRecovery` 0xd897bc66).
- Closest real names containing `getPassword`, mtproto json line:byte → `account.getPassword` (1316:53973 key, 1320:54151 docs URL), `account.getPasswordSettings` (1335:54669 key, 1347:55174 docs URL). Botapi json: zero `getPassword` matches at all.
- Other password-ish catalog keys: `account.getTmpPassword` 0x449e0b51, `account.resetPassword` 0x9308ce1b, `account.updatePasswordSettings` 0xa59b102f.

(e) STEP 6 — existing test pinning allowlist↔catalog presence: **NO**
- `tests/Live/LiveWarmFenceTest.php:134` (`test_no_destructive_method_in_the_real_catalog_is_ever_allowed`) iterates the catalog one way only — catalog → policy — so an allowlist key absent from the catalog is invisible to it. It asserts `refusalReason(...)===null` and `count($allowed) < 20`; nothing iterates LIVE_SAFE → catalog.
- `tests/Live/LiveWarmFenceTest.php:201-208` (`test_every_allowlisted_method_carries_a_reason`) iterates `liveSafeMethods()` but only asserts the entry exists and has a non-empty reason string. No catalog lookup, no `MethodRegistry::isCallable()`.
- No test anywhere asserts LIVE_SAFE membership in the catalog; `grep -rn "auth.getPassword" tests/` → **0 hits**. Closest catalog assertions are unrelated: `tests/Core/Schema/MtprotoSchemaTest.php:41,43` (`account.getPasswordSettings`), `tests/Teleframe/Control/RelayTerminalTest.php:160,169` (`account.getPassword`).
- `tests/Live/` contains exactly one file: `LiveWarmFenceTest.php`. No duplication risk from that directory.
- Side note for your lane: `git status --short` is clean — the L2 lane's test file is not on disk yet.
