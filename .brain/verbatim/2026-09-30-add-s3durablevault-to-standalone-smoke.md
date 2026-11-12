You are an L1 agent owning ONE tiny, mechanical task. Repo root: /home/me/Documents/projects/teleframe (PHP, Telegram MTProto + Laravel package). You cannot see any other conversation.

CHILD LEVEL: L1. Do this one thing, verify it, report. Do NOT spawn subagents, do NOT widen scope, do NOT refactor anything.

THE TASK: `php bin/standalone-smoke.php` is a repo gate whose stated contract (see AGENTS.md, "Gates") is "exit 0 = every module plain-PHP-constructible". A NEW module was just added this cycle and is NOT registered in that harness:

  src/Laravel/Store/S3DurableVault.php   (class S3DurableVault, namespace MeRezaRezaei\Teleframe\Laravel\Store)

So the gate no longer covers "every module" — it has a hole. Add it to the harness, following EXACTLY the pattern the existing entries use.

METHOD:
1. Read bin/standalone-smoke.php in full first. Find how existing entries are written — how they construct the class, what they assert, how failures are reported and counted, and the final summary format. Match that style precisely; do not invent a new pattern.
2. The class is `MeRezaRezaei\Teleframe\Laravel\Store\S3DurableVault`, constructed as `new S3DurableVault(string $setId, S3GatewayContract $gateway)` — it takes a set id and a gateway. It is deliberately plain-PHP-constructible with NO container and NO secrets. For the gateway, use the in-memory `S3GatewayContract` double this repo ALREADY SHIPS at tests/Laravel/Store/FakeS3Gateway.php — read that file to see its constructor. Do NOT require a real MinIO process, real AWS credentials, or any network. If FakeS3Gateway needs a container or is awkward to use outside tests, say so and write the smallest honest smoke check instead (e.g. asserting the class is loadable / constructible with a trivial gateway stub defined inline the way other entries do) — do NOT fake success.
3. Add the check in the right place, keeping the file's ordering convention.
4. Run `timeout -k 5 60 php bin/standalone-smoke.php` and confirm exit 0 AND that your new check actually appears in the output and reports ✓ (not silently skipped). If the count of checks in the summary line changed, note the old and new totals.
5. Prove the new check is not vacuous: temporarily make it fail (e.g. construct with a deliberately wrong argument type) and confirm the harness reports a FAILURE and a non-zero exit; then restore and confirm green again. Report both outputs. A smoke check that cannot fail is worse than no check.

HARD RULES (non-negotiable):
- EVERY command carries a real timeout: `timeout -k 5 <seconds>` (read 30, smoke 60). Exit 124 is a NAMED failure you report, never a silent retry loop.
- DO NOT run `composer verify` or the full phpunit suite — that belongs to GitLab CI.
- Edit ONLY bin/standalone-smoke.php. Do NOT touch src/, tests/, or any other file — other agents have uncommitted work in those.
- DO NOT commit, do not push, do not run git add -A, git checkout, git stash or git clean. Stage nothing.
- Never ask a question — find and print the answer.

DELIVERABLE, in full: (a) the exact entry you added, with its line reference, (b) the smoke output before/after the deliberate-failure proof, with exit codes, (c) the check totals old vs new, (d) any honest limit.

I'll start by reading the harness and the new module.

Pattern understood. Now adding the double and the check.

Found the bug: an inverted `!` on the exception-probe closure (it returns **true** when the throw happens, so negating it forces false).

Done. Green, and provably non-vacuous.

## (a) What I added — `bin/standalone-smoke.php` only

Three edits, all matching the file's existing idiom:

1. **Line 76-77** — `use` statements, in the existing alphabetical `use` block:
```php
use MeRezaRezaei\Teleframe\Laravel\Services\RelaySessionResolver;
use MeRezaRezaei\Teleframe\Laravel\Store\S3DurableVault;
use MeRezaRezaei\Teleframe\Laravel\Store\S3GatewayContract;
```

2. **`SmokeS3Gateway` double, at line 501** — placed with the file's other inline doubles (`SmokeRedis`, `SmokeDispatcher`, `SmokeSpawner`), immediately before `$ingestor = …`, mirroring `tests/Laravel/Store/FakeS3Gateway.php`'s flat key⇒bytes contract with a `listAsMap()` accessor. **Why inline and not the shipped `FakeS3Gateway`:** it lives in `MeRezaRezaei\Teleframe\Tests\` which is `autoload-dev` only, and this harness explicitly runs with **production dependencies only** (line 8) — requiring a dev-autoload class would break that contract. It needs no container, so an inline double is the honest equivalent.

3. **The check, at lines 1018-1066** — new `// Laravel\Store (Cycle 38 …)` section, placed after the `Store\Backup` block and before `// App`, continuing the file's per-namespace section convention:
```php
// Laravel\Store (Cycle 38 — Goal D): the S3 DURABLE backup tier is
    // plain-PHP constructible with no container, no secret and no MinIO, and
    // its manifest/chunk round-trip works against an in-memory gateway.
    'Laravel\Store\S3DurableVault constructs and round-trips a manifest + chunk offline' => static function (): bool {
        $gateway = new SmokeS3Gateway;
        $vault = new S3DurableVault('smoke-set', $gateway);
        ...
```
It asserts, against the in-memory gateway with no MinIO/network/credentials: construction with no container; the gateway is the injected one; every object key is namespaced `teleframe-backup/smoke-set/`; the chunk object is named by the **ciphertext** hash and the plaintext address never appears in any key basename; `getLatestManifest()` round-trips generation 1; `getChunk(<plaintext address>)` resolves through `wire_chunks` to `'ciphertext'`; and a missing chunk raises `RuntimeException` rather than returning `''`.

## (b) Deliberate-failure proof

Broken — `new S3DurableVault('smoke-set', 12345)`:
```
  ✗ Laravel\Store\S3DurableVault constructs and round-trips a manifest + chunk offline — TypeError: …S3DurableVault::__construct(): Argument #2 ($gateway) must be of type …S3GatewayContract, int given, called in …/bin/standalone-smoke.php on line 1023
EXIT=1
```
Restored:
```
  ✓ Laravel\Store\S3DurableVault constructs and round-trips a manifest + chunk offline
EXIT=0
```
Note the harness caught the `TypeError` through its `catch (Throwable)` path (line 1766), which also proves the loop's failure reporting and non-zero exit work for this entry.

## (c) Check totals

There is **no numeric total in the summary** — the harness prints one line per check and exits `exit($failed ? 1 : 0)`; there is no count line. Counted mechanically:
- **Old: 113 checks** (112 ✓, 0 ✗) — 112 ✓ before, +1 new
- **New: 114 checks** (114 ✓, 0 ✗), exit 0

## (d) Honest limits

- One real bug in my first draft, caught by the gate rather than by reading: I had a stray `!` negating the exception-probe closure, which returns **true** on throw. It made the check permanently false (exit 1). Fixed at line 1057 before the final run — worth noting because it is exactly why step 5 mattered.
- `tests/Standalone/PlainPhpLoadTest.php` is documented at line 12 as needing to stay "in lockstep" with this file. **I did not touch it** — it is under `tests/`, which you scoped out, and other agents have uncommitted work there. That mirror is now drifted for this one check and needs a follow-up by whoever owns `tests/`.
- The check proves plain-PHP constructibility plus the manifest/chunk read-write path offline. It does **not** exercise a real S3/MinIO client, IAM, or the generation-rollback tripwire across two manifest posts (single-generation only).
- Nothing staged, committed, or pushed; `git status --short` shows only `M bin/standalone-smoke.php`.
