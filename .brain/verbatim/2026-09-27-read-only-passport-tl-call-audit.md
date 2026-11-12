READ-ONLY AUDIT of a PHP repo at /home/me/Documents/projects/teleframe (branch main). You are ONE of several parallel auditors. Other agents share this worktree CONCURRENTLY and are also editing it.

⛔ ABSOLUTE: You must NOT edit, create, move or delete ANY file anywhere. Do not run any `git` command that writes (no add/commit/checkout/stash/apply). Do not run formatters, codemods, `composer install/update`, or anything that mutates the tree. Do not run the test suite, `composer verify`, or `php bin/scan-credentials.php`. Reading files and running read-only shell commands (rg, cat, php on a checker script) is all you need. If you believe a fix is required, DO NOT apply it — report it.

YOUR SLICE: `src/Teleframe/Passport/**` ONLY.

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
`--list` prints every declared field with position and type. The 2nd form prints DECLARED or UNDECLARED per key. Exit 3 = method not in TLRegistry AT ALL (report separately as a distinct, possibly worse defect). The tool prints a harmless PHP Warning about `$signature` — expected, ignore it.

KNOWN SITES in your slice (from an initial grep — verify each AND find the rest):
- src/Teleframe/Passport/AuthorizationImporter.php:70  `$this->wire->call(PassportWireContract::METHOD_IMPORT_AUTHORIZATION, [...])`
- src/Teleframe/Passport/AuthorizationExporter.php:38  `$this->wire->call(PassportWireContract::METHOD_EXPORT_AUTHORIZATION, [...])`
- src/Teleframe/Passport/AuthorizationFormService.php:57  METHOD_AUTHORIZATION_FORM ; :97  METHOD_ACCEPT_AUTHORIZATION
- src/Teleframe/Passport/PassportProfileFetcher.php:40  METHOD_PASSPORT_CONFIG
- src/Teleframe/Passport/PasswordConfirmer.php:68 `$scope->call('account.getPassword')` ; :71 `$scope->call('auth.checkPassword', [...])`
- src/Teleframe/Passport/UserScopePassportWire.php:60 `$scope->call($method, $params)` (passthrough to the real MTProto client)
- src/Teleframe/Passport/MemoryPassportWire.php:53 records dispatched calls — check whether it feeds anything real.

CRITICAL STEP: those method names are CLASS CONSTANTS (`PassportWireContract::METHOD_*`). You MUST resolve each constant to its literal string value by finding and reading the PassportWireContract class (search for it — it may live outside src/Teleframe/Passport/), then check that string with tlcheck.php. If a constant cannot be resolved, report it UNRESOLVED with file:line — do not guess. Also determine whether these passport method names are actually MTProto (dotted, in the MTProto registry) or Bot API, and confirm what `UserScopePassportWire::call()` forwards to. If the method names are NOT in TLRegistry (exit 3), that is a major finding — report it loudly.

Sweep the WHOLE `src/Teleframe/Passport/` directory for any other TL invocation: `->call(`, `->callMany(`, `['method' => ..., 'params' => ...]`, `->invoke(`, `->request(`, `->send(`, and any `$params = [...]` array literal later passed to a call. Do not limit yourself to the grep list.

ALSO: methods such as `account.getPassportElements`, `account.authorizationForm`, `passport.*`, `account.importAuthorization`, `account.exportAuthorization`, `account.acceptAuthorization` — check each against the registry. Several take complex object params (e.g. `InputCheckPasswordSRP` with an `srp_id` field) — a top-level key like `srp_id` must be DECLARED; a nested value that is a type string like `inputCheckPasswordSRP` is fine and is NOT a key.

REPORT BACK, precisely:
1. COVERAGE AS A NUMBER: exact count of TL constructor call sites you enumerated in your slice, and how many distinct methods.
2. MISMATCHES: file:line, method (with the resolved literal string), key sent, key that IS declared, the RAW tlcheck.php output as evidence, and the failure mode (silently dropped / throws with that exact message / harmless).
3. CLEAN: methods whose keys all checked out, with counts.
4. UNRESOLVED: anything you could not trace (especially unresolvable class constants or spread/array_merge keys), with file:line and why.
5. METHODS NOT IN TLRegistry AT ALL (exit 3), with the exact tlcheck exit code and output.

Be exhaustive and exact. Report findings; do NOT fix anything.

I'll start by exploring the slice and resolving the constants.

Now let me check the forwarding path and run the checker.

All checks complete. Full sweep of `src/Teleframe/Passport/**` done.

## 1. COVERAGE

**9 TL-invocation sites enumerated; 7 distinct methods** (5 via class constants, 2 via string literals), + 1 generic passthrough seam + 1 offline recorder.

| # | file:line | method (resolved literal) | keys sent |
|---|---|---|---|
| 1 | `AuthorizationImporter.php:70` | `auth.importAuthorization` | `id`, `bytes` |
| 2 | `AuthorizationExporter.php:38` | `auth.exportAuthorization` | `dc_id` |
| 3 | `AuthorizationFormService.php:57` | `account.getAuthorizationForm` | `bot_id`, `scope`, `public_key` |
| 4 | `AuthorizationFormService.php:97` | `account.acceptAuthorization` | `bot_id`, `scope`, `public_key`, `value_hashes`, `credentials` |
| 5 | `PassportProfileFetcher.php:40` | `help.getPassportConfig` | `hash` |
| 6 | `PasswordConfirmer.php:68` | `account.getPassword` | *(none)* |
| 7 | `PasswordConfirmer.php:71` | `auth.checkPassword` | `password` (nested `inputCheckPasswordSRP`) |
| 8 | `UserScopePassportWire.php:60` | *passthrough* `$method` → `$scope->call($method, $params)` | forwarded verbatim |
| 9 | `MemoryPassportWire.php:53` | *recorder only* — `dispatched[]` log; never encodes | n/a |

**Constants resolved** — `PassportWireContract.php:34,37,40,43,46` (interface, in-slice, not elsewhere). All 5 resolved to literal strings; all 5 are MTProto dotted names, present in TLRegistry.

**Dispatch chain confirmed MTProto (not Bot API):** `UserScopePassportWire::call` → `UserAccountScope::call` (`src/Core/Services/UserAccountScope.php:62`) → `Client::call` (`src/Core/MTProto/Client.php:244`) → `assertEncodable($method)` (`:249`, throws `InvalidArgumentException` on unknown ctor) → `TLEncoder::encodeObject($method, $params)` (`:272`). So the drop/throw defect class is live on this path.

## 2. MISMATCHES

**NONE.** Zero undeclared keys, zero missing required fields, zero exit-3 methods.

Raw evidence:

```
=== auth.importAuthorization ===
DECLARED   id : long (pos 0)
DECLARED   bytes : bytes (pos 1)
exit=0
=== auth.exportAuthorization ===
DECLARED   dc_id : int (pos 0)
exit=0
=== help.getPassportConfig ===
DECLARED   hash : int (pos 0)
exit=0
=== account.getAuthorizationForm ===
DECLARED   bot_id : long (pos 0)
DECLARED   scope : string (pos 1)
DECLARED   public_key : string (pos 2)
exit=0
=== account.acceptAuthorization ===
DECLARED   bot_id : long (pos 0)
DECLARED   scope : string (pos 1)
DECLARED   public_key : string (pos 2)
DECLARED   value_hashes : Vector<SecureValueHash> (pos 3)
DECLARED   credentials : SecureCredentialsEncrypted (pos 4)
exit=0
=== account.getPassword ===
signature:            (zero declared fields)
exit=0
=== auth.checkPassword ===
DECLARED   password : InputCheckPasswordSRP (pos 0)
exit=0
```

Near-miss probes I ran to prove the checker discriminates (all correctly flagged UNDECLARED, confirming the tooling is live, not silently passing):
```
=== help.getPassportConfig ... 'hash' 'hashes' ===
DECLARED   hash : int (pos 0)
UNDECLARED hashes  -> TLEncoder drops it silently; ...
=== account.acceptAuthorization ... 'valueHashes' ===
UNDECLARED valueHashes  -> ...
=== auth.checkPassword 'password' 'srp_id' ===
DECLARED   password : InputCheckPasswordSRP (pos 0)
UNDECLARED srp_id  -> ...
```

## 3. CLEAN

All 7 methods, 14 top-level keys, all DECLARED:
- `auth.importAuthorization` — 2/2 keys
- `auth.exportAuthorization` — 1/1
- `help.getPassportConfig` — 1/1
- `account.getAuthorizationForm` — 3/3
- `account.acceptAuthorization` — 5/5
- `account.getPassword` — 0 fields, 0 sent (correct)
- `auth.checkPassword` — 1/1

**Nested check (the `srp_id` case you flagged as risky):** `PasswordConfirmer.php:72` builds `array_merge(['_' => 'inputCheckPasswordSRP'], $srpProof)`. The `_` is a *nested type string*, not a top-level key — correct per spec, and **casing matters and is right**: registry has lowercase `inputCheckPasswordSRP` (exit 0); the PascalCase `InputCheckPasswordSRP` is exit 3. The code uses the lowercase form. `computeSrpProof` (`src/Core/MTProto/Crypto/PasswordCalculator.php:130-134`) returns exactly `srp_id`, `A`, `M1`:
```
=== inputCheckPasswordSRP 'srp_id' 'A' 'M1' ===
DECLARED   srp_id : long (pos 0)
DECLARED   A : bytes (pos 1)
DECLARED   M1 : bytes (pos 2)
exit=0
```
3/3 nested keys match. `srp_id` is **not** sent top-level, which is correct.

## 4. UNRESOLVED

- **`AuthorizationFormService::accept()` :101-102** — `value_hashes` / `credentials` are pure pass-through `array $valueHashes, array $credentials` (`:94-95`). Nothing in the slice constructs them, so no key is authored here and nothing to flag. **Latent risk, host-side, outside this slice's authorship:** the nested constructors are registered lowercase (`secureValueHash` exit 0 / `SecureValueHash` exit 3; same for `secureCredentialsEncrypted`). A host that PascalCases the nested `_` will throw `TLRegistry: unknown constructor`. Declared nested fields are `secureValueHash{type, hash}` and `secureCredentialsEncrypted{data, hash, secret}`.
- **`UserScopePassportWire::call()` :60** — method is dynamic; correctness is entirely inherited from callers #1-#5, all verified above. Nothing to add.

## 5. METHODS NOT IN TLRegistry (exit 3)

**None of the methods dispatched in this slice.** All 7 resolve (exit 0).

Registry-absence found only for **type constructors, not calls** — informational, not a defect since no slice code references them by these strings:
```
METHOD-UNKNOWN account.getPassportElements   (exit 3)
METHOD-UNKNOWN passport.getPassportElements  (exit 3)
METHOD-UNKNOWN account.getPassportData       (exit 3)
METHOD-UNKNOWN SecureValueHash               (exit 3)  → lowercase secureValueHash is registered
METHOD-UNKNOWN SecureCredentialsEncrypted    (exit 3)  → lowercase secureCredentialsEncrypted is registered
METHOD-UNKNOWN InputCheckPasswordSRP         (exit 3)  → lowercase inputCheckPasswordSRP is registered
```

**Bonus — the shipped-code comparison:** `src/Laravel/Services/TeleframeAuthService.php:151-166` is the reference chain `PasswordConfirmer` claims to mirror. `account.getPassword` + `auth.checkPassword` are the only two dotted literals in the slice, and both are registry-clean. No drift found.

**Verdict: `src/Teleframe/Passport/**` is clean for this defect class.** 9 sites swept (7 real constructors + 1 passthrough + 1 recorder), 14 top-level keys + 3 nested keys verified DECLARED, 0 mismatches, 0 exit-3 methods, 0 unresolvable constants. Nothing to fix. Read-only audit; no files touched, no git writes.
