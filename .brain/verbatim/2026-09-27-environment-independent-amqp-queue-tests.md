Autonomous slice in the PHP repo /home/me/Documents/projects/teleframe (branch `main`; other agents are working in the SAME worktree concurrently). Read AGENTS.md first and obey it: zero `preg_*` in `src/`, never hand-edit generated artifacts, modules stay plain-PHP constructible, one test class per file.

## YOUR SLICE: GitLab pipeline #206 exposed two environment-shaped amqp tests

You own EXACTLY these paths — touch nothing else:
- `tests/Laravel/BackupQueueDriverTest.php` (this is yours to rewrite)
- `src/Teleframe/Store/Queue/` (EXCLUSIVELY yours — another agent owns the rest of `src/Teleframe/Store/`, so if you need a change elsewhere in Store, DO NOT make it: report it instead)

DO NOT touch `src/Laravel/`, `src/Teleframe/Passport/`, `src/Teleframe/Notify/`, `src/Teleframe/Store/Schedules/`, `CHANGELOG.md`, `docs/verbatim-goals.md`, or any other test file. DO NOT `git add -A`. DO NOT commit. DO NOT run the full `composer verify` — the gate runs on GitLab, and you should not push.

## The failure (read the real evidence yourself)
GitLab pipeline **#206** (https://gitlab.pubg-sell.ir/MeRezaRezaei/teleframe/-/pipelines/206), job `verify:8.3` (id 397), fails with exactly 2 errors:
```
1) Tests\Laravel\BackupQueueDriverTest::test_the_declared_default_defers_to_the_tstore_queue_key
2) Tests\Laravel\BackupQueueDriverTest::test_the_configured_amqp_driver_actually_builds_the_amqp_queue
RuntimeException: tstore.queue.driver=amqp selected but ext-amqp is not loaded — install ext-amqp or switch to the sync queue
  src/Teleframe/Store/Queue/AmqpUploadQueue.php:46
```
The CI image has no `ext-amqp`. Both tests pass locally and fail in CI for a reason that has nothing to do with the code under test.

**The production code is CORRECT.** A loud refusal naming the missing extension is exactly the posture this repo demands — never a silent degrade to `sync`. Do not "fix" it by making the refusal softer.

**The TEST is the defect.** The same class of defect was just fixed in this repo's Temporal tests (commits `ee21e334` and `97413884`): a test must assert against an injected seam, not against whatever extensions the machine happens to have. Read those two commits' messages — they explain the rule.

The user's own words, which is why this path is not optional: *"i prefer rabit mq to be used as queue and temporral for shcduls we have them both installed baremetal in this os"*.

## The goal
Make the amqp upload queue a REAL pin in BOTH environments, so the owner's named requirement is actually proven rather than being a test that only goes green where `ext-amqp` happens to exist. Concretely: assert the behaviour through an injected seam so the assertion is about the code, not the machine. The three properties worth pinning are: (1) the shipped `sync` default defers to the tstore queue key; (2) `driver=amqp` really builds the amqp queue and carries the configured broker/credentials/options through — proven via the seam, without needing the extension to construct a live connection; (3) with the extension absent, the refusal is loud and names the extension — which is the property CI is currently proving BY ACCIDENT, and which should be a deliberate test instead.

## Definition of done (run these yourself, report the output)
1. `php -l` clean on everything you add/change.
2. `vendor/bin/phpunit tests/Laravel/BackupQueueDriverTest.php` green.
3. `vendor/bin/phpstan analyse --level=5 src/Teleframe/Store/Queue/` → `[OK] No errors`.
4. `grep -rn 'preg_' src/Teleframe/Store/Queue/` shows no NEW hits.
5. `php bin/standalone-smoke.php` still exits 0.
6. **Prove the environment-independence you claim.** Temporarily rename your ext-amqp seam so the tests take the "extension absent" branch, run the suite, and show it is STILL green. Then restore. Paste both results. This is the whole point of the slice — a claim of "passes in both environments" that was never run in the second environment is the defect, not the fix.
7. Do NOT delete or skip a test to make this pass. If a test cannot be made environment-independent, say so explicitly and leave it, rather than papering over it.

Report concisely: files changed, the seam you introduced and why it is honest, the two branch results from (6), phpstan/smoke output, and anything you could not fix because it lives outside your slice.

I'll start by reading the repo's rules and the failing code.

Let me read the two precedent commits' messages and the failing code.

Now I have the full picture. Let me write the seam.

Now the class docblock, so the guard's new home is documented where the old one was:

Now the test rewrite — each test pins its branch explicitly:

The LSP caught a real error — the private ctor. Adding named constructors:

Green with the extension present. Now the other environment — genuinely removing ext-amqp from the PHP process:

Now the before/after evidence in the amqp-less environment:

Both branches proven. Now the remaining gates:

All gates green in both environments. Final state of my three files:

## Report

**Files changed (nothing else touched, nothing committed, nothing staged)**
- `src/Teleframe/Store/Queue/AmqpExtension.php` — **new**
- `src/Teleframe/Store/Queue/AmqpUploadQueue.php` — ctor guard now asks a named seam; added `brokerConfig()`
- `tests/Laravel/BackupQueueDriverTest.php` — rewritten, 3 tests → 7

### The seam, and why it is honest
`AmqpExtension` is the one place that answers "can this process speak AMQP?". Resolution order: per-instance `AmqpExtension::present()/absent()` passed to the ctor → ambient `AmqpExtension::declare()` → **detection** (`class_exists(\AMQPConnection::class)`), which is what an undeclared process always gets. `declare()` exists because both provider wirings construct the queue as `new AmqpUploadQueue([...])` from a deferred container closure (`StoreBackupServiceProvider.php:339`, `TeleframeServiceProvider.php:653`) — the container cannot reach a ctor argument, so with the fact computed inline there was literally nowhere to inject one. That static is the honest cost of not being allowed to edit `src/Laravel/`; it is private, has exactly two mutators, is restored in `setUp`/`tearDown`, and one test asserts detection is still the default so a leak is caught rather than inherited. `brokerConfig()` returns the exact map `connection()` dials (it now dedupes that merge), dial-free — that's what lets "the configured broker/credentials carry through" be asserted with no broker and no extension.

**The refusal is unchanged**: same throw, same moment (construction), byte-identical message, no sync degrade anywhere. Proven below in a genuinely amqp-less process.

### (6) The two environments — the point of the slice
Repro: `PHP_INI_SCAN_DIR=<dir with every conf.d symlink except 20-amqp.ini> php …` (verified `extension_loaded('amqp') === false`, and the *undeclared* detection path still throws the exact original message, so production behaviour is provably intact).

| | with ext-amqp | without ext-amqp (CI shape) |
|---|---|---|
| **old** test (from HEAD) | 3 tests, 2 assertions | `Tests: 3, Assertions: 2, Errors: 2` — pipeline #206 reproduced |
| **new** test | `OK (7 tests, 19 assertions)` | `OK (7 tests, 19 assertions)` |
| `tests/Store` + `tests/Laravel` | `722 tests, 2670 assertions, 2 skipped` | `722 tests, 2663 assertions, 9 skipped` |

No test deleted, none skipped: every test declares the branch it pins — the amqp arm runs with *and* without the extension, the refusal arm runs with *and* without it.

### Gates
- `php -l`: clean on all three files
- `phpunit tests/Laravel/BackupQueueDriverTest.php`: `OK (7 tests, 19 assertions)`
- `phpstan analyse --level=5 src/Teleframe/Store/Queue/`: `[OK] No errors`
- `grep -rn 'preg_' src/Teleframe/Store/Queue/`: no hits (was none before)
- `php bin/standalone-smoke.php`: exit 0
- `php bin/scan-credentials.php`: exit 0, clean (only the 2 receipted baseline exposures)

### Outside my slice — reported, not touched
1. **`src/Laravel/StoreBackupServiceProvider.php:339` + `src/Laravel/Providers/TeleframeServiceProvider.php:653`** still construct the queue with no container seam. The correct long-term shape is a container-resolved `AmqpUploadQueueFactory` mirroring `TemporalClientResolver` (`$app->bound(...) ? make() : new …`), which would let the static `declare()` be deleted entirely. One line per wiring; needs an owner of `src/Laravel/`.
2. **`tests/Store/Queue/AmqpUploadQueueTest.php`** (not my file) is env-shaped in the *other* direction: `setUp()` skips the whole class when ext-amqp is absent, so CI skips 5 assertions that run locally. It could now drop the skip and use `AmqpExtension::present()` — its 5 non-broker tests would run in CI too.
3. The `RepositoryGuardTest` receipted-exposure staleness recorded in `97413884` is untouched, as it should be.
