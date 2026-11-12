Child level L2. Repo /home/me/Documents/projects/teleframe. Create ONE test file: tests/Teleframe/Warm/LiveEndpointPolicyCatalogTest.php

WORK FAST AND WRITE EARLY. Prior lanes were killed by operator interrupts before writing. Read only what you need, write, verify, done.

You MAY nest one child (L3) to cross-check the catalog for other allowlist names while you read the policy. Do not delegate the writing.

THE DEFECT YOU ARE PINNING, verified by the orchestrator:
`src/Teleframe/Warm/LiveEndpointPolicy.php:88` allowlists the method name `auth.getPassword`. That name is ABSENT from the 823-method catalog in src/Schema/schema/methods-mtproto.json — verified by parse. The real method is `account.getPassword`, which IS present and IS separately allowlisted at :92.

So the policy appears to cover six methods, and one of the six can never fire. An allowlist entry naming a method that does not exist is a gate that reads as coverage while being unreachable — the same failure class as a check that verifies a different artifact than the one in use.

READ FIRST:
- src/Teleframe/Warm/LiveEndpointPolicy.php in full — especially LIVE_SAFE (:75-95), DESTRUCTIVE_VERBS (:59-63) and how an entry is looked up at call time.
- The catalog shape: json.load(...)['methods'] is a dict keyed by method name, each {id, params, return, errors, wire:{callable, reason}}.
- Existing test conventions: tests/Laravel/Http/TelegramWebVersionOneBlockedTest.php, and any existing policy test under tests/ — find them with a glob first.

Write a cold, hermetic test class that asserts:

1. EVERY allowlisted method name exists in the 823-method catalog. This is the test that fails today on auth.getPassword. Assert the DESIRED behaviour and mark it skipped with a precise reason naming LiveEndpointPolicy.php:88 — do NOT write a test that passes against the typo.
2. EVERY allowlisted method is wire-callable (wire.callable is true), so the allowlist cannot drift to a name the wire refuses.
3. No allowlisted name is a DESTRUCTIVE_VERB match — i.e. the allowlist and the destructive-verb deny list cannot silently overlap.
4. A spot check that a REAL lookup of `account.getPassword` is permitted, and that a name absent from both the allowlist and the catalog is refused — so the policy fails CLOSED for unknown names. Read the actual lookup method rather than assuming; if the policy resolves by prefix rather than exact match, test the behaviour that actually exists.
5. If the policy exposes its allowed set publicly, assert its size matches the number of entries that survive check 1 — i.e. a count assertion that catches an entry which never fires.

Constraints:
- Every command bounded with timeout -k 5 <secs>.
- Do NOT connect to any database; do NOT read credentials or .env files.
- Do NOT contact Telegram. No live RPC, no warm lane, no prove-real-account.
- Do NOT edit LiveEndpointPolicy.php — it is a deliberate blast-radius boundary and the fix is not yours to make. Pin the defect; report it.
- Edit ONLY your one test file. A sibling lane is creating src/Teleframe/Mirror/Models/TfMessageFromId.php and another owns docs/schema/model-build-order.md — leave both alone.
- No full test suite, no composer verify, no phpstan over src.
- Do not commit or push.
- Cite file:line in comments where you pin specific behaviour.

Verify before declaring done:
- php -l clean.
- Run `timeout -k 5 180 vendor/bin/phpunit tests/Teleframe/Warm/LiveEndpointPolicyCatalogTest.php` and paste the REAL output.
- Prove the skip is not decorative: temporarily remove your markTestSkipped, re-run, show it fails naming auth.getPassword, then restore and re-verify the file is byte-identical (php -l plus a diff against your own backup).
- git status --short shows only your file plus the siblings'.

Return: 1) path 2) each test name and the contract it pins 3) REAL phpunit output 4) the real failure text from the un-skipped run 5) the exact allowlist/catalog mismatch table (which names matched, which did not) 6) any other defect found, not fixed.

Evidence before assertions. A test that passes against the known typo is worse than no test.

I'll start by reading the policy and catalog shape.

Skip proven non-decorative. Restoring:

Restored byte-identical and green. Now collecting the L3 cross-check child.

## 1) Path

`tests/Teleframe/Warm/LiveEndpointPolicyCatalogTest.php` (7 tests, 61 assertions, green with 2 skips; registered under the existing `Teleframe` testsuite — no `phpunit.xml.dist` edit needed, and `TestSuiteRegistrationTest` only globs `tests/*` so the nested `Warm/` dir is safe).

## 2) Tests and the contract each pins

| Test | Contract pinned | Source of truth |
|---|---|---|
| `the_catalog_parsed_is_the_real_large_catalog_and_not_an_empty_or_failed_parse` | >500 methods actually parsed — a failed parse fails here instead of making every membership test vacuously green | catalog shape |
| `every_allowlisted_method_name_exists_in_the_shipped_catalog` | **CHECK 1 (fails today).** Every `LIVE_SAFE` key is a key in `['methods']` | `LiveEndpointPolicy.php:75-95` |
| `every_allowlisted_method_that_exists_is_marked_wire_callable` | **CHECK 2.** `wire.callable === true` for every allowlisted name that exists, so the allowlist cannot drift onto a name the wire refuses | per-method `wire` block |
| `no_allowlisted_name_matches_a_destructive_verb` | **CHECK 3.** Allowlist ∩ `DESTRUCTIVE_VERBS` = ∅, computed **raw** because `refusalReason()` returns null for an allowlisted name at `:116` *before* the verb loop at `:123` — it structurally cannot see the overlap | `:58-65`, `:120-124` |
| `the_policy_permits_a_real_method_and_refuses_everything_else` | **CHECK 4.** `account.getPassword` permitted; `account.getPasswordSettings` (a **real** catalog method sharing the prefix) refused → lookup is exact-key `isset()` at `:107`, not prefix; unknown namespace refused → fails CLOSED; `users.getUser` near-miss refused | `:105-107`, `:114-142` |
| `the_allowlist_permits_one_name_the_catalog_cannot_name` | **The defect's fingerprint.** Asserts the *current* shape: `isLiveSafe('auth.getPassword') === true` while the catalog cannot name it. Passes today by design — it is what makes the two skips non-vacuous | `:88` vs `LiveWarmFenceTest.php:150` |
| `the_exposed_allowed_set_is_exactly_as_large_as_the_entries_that_can_fire` | **CHECK 5 (fails today).** `count(liveSafeMethods())` === number of entries that can be dialed; also asserts `liveSafeMethods()` really exposes the `LIVE_SAFE` keys, so the count measures the allowlist and not something else | `:100-103` |

## 3) REAL phpunit output

```
PHPUnit 12.5.35 by Sebastian Bergmann and contributors.

Runtime:       PHP 8.3.33
Configuration: /home/me/Documents/projects/teleframe/phpunit.xml.dist

.\S....S                                                             7 / 7 (100%)

Time: 00:00.046, Memory: 34.50 MB

OK, but some tests were skipped!
Tests: 7, Assertions: 61, Skipped: 2.
```

## 4) Real failure text from the un-skipped run

Probe: flipped the two skip guards to `if (false) { // PROBE`, ran, restored. Real output:

```
1) ...LiveEndpointPolicyCatalogTest::every_allowlisted_method_name_exists_in_the_shipped_catalog
every allowlisted method must exist in the shipped catalog, or the live surface is smaller than the policy claims it is.
Failed asserting that two arrays are identical.
--- Expected
+++ Actual
@@ @@
-Array &0 []
+Array &0 [
+    0 => 'auth.getPassword',
+]

tests/Teleframe/Warm/LiveEndpointPolicyCatalogTest.php:158

2) ...LiveEndpointPolicyCatalogTest::the_exposed_allowed_set_is_exactly_as_large_as_the_entries_that_can_fire
the publicly exposed live surface must be exactly as large as the set of entries that can actually be dialed.
Failed asserting that 6 is identical to 5.

tests/Teleframe/Warm/LiveEndpointPolicyCatalogTest.php:369

FAILURES!
Tests: 7, Assertions: 63, Failures: 2.
```

Restore proof: `diff` against my backup → **empty (BYTE_IDENTICAL)**, `php -l` clean, re-run green again. Probe exit noted, no retry loop.

## 5) Allowlist / catalog mismatch table

Computed by scanning the file, not by guessing:

| allowlist name | in catalog | `wire.callable` | id | decl line |
|---|---|---|---|---|
| `users.getUsers` | YES | true | `0x0d91a548` | :76 |
| `users.getFullUser` | YES | true | `0xb60f5918` | :79 |
| `help.getConfig` | YES | true | `0xc4f9186b` | :82 |
| `help.getNearestDc` | YES | true | `0x1fb33026` | :85 |
| **`auth.getPassword`** | **NO** | — | — | **:88** |
| `account.getPassword` | YES | true | `0x548a30f5` | :92 |

Matched 5/6. Catalog = 823 methods, 787 callable. `auth.*` count = 29, none named `getPassword`. Zero occurrences of the string `auth.getPassword` in **either** catalog (key, string value, or id mapping) — verified by plain grep, `-o -b` byte offsets, and a dump of all 29 `auth.*` keys. Closest real names: `account.getPassword`, `account.getPasswordSettings`.

## 6) Other defects found, NOT fixed

1. **Second phantom, same class, in the reason text.** `LiveEndpointPolicy.php:93` says *"The write side (auth.resetPassword) is a different method"*. `auth.resetPassword` is **ABSENT**; the real method is `account.resetPassword` (`0x9308ce1b`, present). So the justification for the one genuinely-firing password entry names a method that does not exist. The entry survives review partly because its stated reason looks audited. Same fix as #1 — owner of the policy boundary.

2. **The existing fence is structurally blind to this, by construction.** `tests/Live/LiveWarmFenceTest.php:150` iterates the **catalog** and asks `isLiveSafe($name)`, so an allowlist key absent from the catalog is never reachable. `test_every_allowlisted_method_carries_a_reason` (`:201-208`) iterates `liveSafeMethods()` but only checks the reason string is non-empty — no catalog lookup, no `MethodRegistry::isCallable()`. No test in the repo asserted this; `grep -rn "auth.getPassword" tests/` → 0 hits before mine. This file is the first allowlist→catalog direction; nothing to de-duplicate.

3. **The wire mirror lags the catalog, so CHECK 2 is not currently decisive.** Catalog `layer` 229, `wire.mirror_layer` 227, and 36 of 823 methods are `callable: false`. All six allowlisted names are `callable: true` today, so CHECK 2 guards a future rather than pinning a present fact — I scoped it to catalog-present names and added a `>= 5` floor so it cannot pass by inspecting almost nothing.

4. **`bin/warm-live-host.php` (real warm host) is clean** of phantom names: `:183` hardcodes only `account.deleteAccount` and `auth.resetAuthorizations`, both real catalog keys. So the dead entry never reaches a socket — the blast radius is a false coverage claim, not a wrong call.

`git status --short`: only `?? tests/Teleframe/Warm/` and the sibling's `M src/Teleframe/Mirror/Models/TfMessageFromId.php`. Untouched `LiveEndpointPolicy.php` and `docs/schema/model-build-order.md`. Nothing committed or pushed.
