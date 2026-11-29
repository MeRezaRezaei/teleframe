# Mission — execution plan: fixing the defect-hunt findings

**Date:** 2026-10-12 · **Mode:** IMPLEMENTATION (the hunt itself was read-only)

Findings: [`2026-10-11-teleframe-defect-hunt-24-lanes.md`](2026-10-11-teleframe-defect-hunt-24-lanes.md)
Options + sequencing: [`2026-10-12-defect-hunt-options-8-lanes.md`](2026-10-12-defect-hunt-options-8-lanes.md)
Per-cluster briefs: [`../evidence/2026-10-12-options-briefs/`](../evidence/2026-10-12-options-briefs/)

## Why this document exists

**This tree is shared with ~23 other concurrent agents.** This file is the claim register: it
says which files are being edited by this effort and why, so nothing is duplicated and nothing
gets clobbered mid-hunk. **If you are another agent and you want one of these files, wait —
or take a different cluster from the briefing below.**

## Wave 1 — the cheap floor, partitioned by FILE OWNERSHIP

Twelve changes from the integrator's floor list. Each agent owns a disjoint set of files, so no
two agents can collide. **None requires a migration, a coordinated deploy, a config key, or an
interface change.**

| Agent | Files owned | Fixes |
|---|---|---|
| BUS | `src/Teleframe/Bus/IngestConsumer.php`, `src/Teleframe/Bus/LaravelRedisAdapter.php`, `tests/Support/ArrayRedis.php` | G1 (CRITICAL): `pendingTotal()` reads the wrong XPENDING slot → `xautoclaim()` never runs, **and** the `COUNT COUNT` argv — **these two must land together**, or the first converts a silent no-op into a per-cycle exception. Plus G2 (HIGH): the routed branch sits outside any try, so one poison entry aborts all three batches and hot-loops the PEL forever. |
| STORE | `src/Teleframe/Store/TelegramStoreChannel.php`, `src/Teleframe/Store/StoreService.php`, one new test in `tests/Store/` | CRITICAL: object read is 100% broken — remove the unused `string $fetchName` at `:964` **and only there**; the Backup subsystem's twins genuinely use the parameter. HIGH: `delete()` over-deletes via a server-side substring match (`"TFSTORE1: foo"` is a substring of `"TFSTORE1: foo-bar"`). Plus an arity reflection test so it cannot regress. |
| MIRROR | `src/Teleframe/Mirror/Models/{TfMirrorModel,TfUpdate}.php`, delete `TfUpdate{Channel,Chat,User}.php`, one new test | HIGH: delete dead relations and classes onto tables a committed migration dropped (zero callers; the generator will not restore them). HIGH/latent: `$keyType='int'` inherited against `varchar(255)` PKs on ~38 generated models — fix by overriding `getKeyType()` ONCE on the base class, deriving from the model's own generated `$casts`, so it **survives regeneration by construction**. Plus a gate that makes both classes of drift impossible. |
| REALTIME | `src/Teleframe/Realtime/HttpCentrifugoBridge.php`, `src/Laravel/Http/Controllers/Dashboard/TgController.php`, `src/Teleframe/Ingest/UpdateIngestor.php` | HIGH: phpcent has **no** timeout — and a hang is not a `Throwable`, so an unreachable Centrifugo is not even a strike; it silently stalls the entire ingest consumer. HIGH: `keyBy('id')` collapses dialogs sharing an id (**136 hold `id=1`**) so two dialogs render each other's message text — key by composite, aiming at the existing PK, no migration. HIGH: make peer-leg nulling atomic so a half-resolved peer cannot fall off the indexed path. |
| CI | `.github/workflows/security.yml`, `bin/rollup-shard-reports.php` | HIGH/security: the baseline self-check uses bare `git diff`, which compares **worktree against index** — identical after checkout by construction, so it cannot detect the edit it exists to prevent, while printing "the receipt is intact". HIGH: the rollup counts SKIPPED tests as RAN (measured 16 of 4520). **Ships with a named-owner allowlist** — a permanently red pipeline teaches people to ignore red. |
| DOCS | `README.md`, `docs/usage/store-backup.md`, `docs/usage/integration.md` | CRITICAL: docs instruct `--passphrase=`, an option **deliberately deleted** because argv leaks into shell history and `ps` — the doc re-opens the exact leak that was closed. The correct text already exists in `docs/backup.md:199`. CRITICAL/security: the README tells integrators to hand-roll Passport routes, which silently drops the **10/min per-IP rate limit** and the nonce/session binding, turning the endpoint into an unthrottled oracle for validating attacker-supplied signed blobs. |

## Deliberately EXCLUDED from wave 1

- **`PinsDeclaredForeignKeyLegs.php` (`??`/`===` precedence).** A concurrent lane already fixed
  it — the parens are present at `:454` with a comment at `:444` recording the bug. **Do not
  duplicate.** This was the one floor item that collided with in-flight work.
- **`TelegramVault.php:833/866`** — same signature as the Store closure, but the Backup subsystem
  genuinely uses the parameter. Changing them breaks `FakeVaultApi::entryOf`.
- **`UpdateIngestor::writeUpdate()` (~:830)** — the `(account_id,0,0)` collision needs a
  migration and a coordinated deploy. It is Phase 4, not the floor.
- **Every migration `down()` fix.** Phase 3, and the **point of no return** — see below.
- **The Passport element-hash hasher.** Gated on re-deriving a byte layout the repo does not
  contain. The cheap 5-line `bot_id != 0` gate is the floor-sized piece of that cluster.
- **Restore-hash verification.** Gated on a pre-flight `verifyWithKey --sample=all` sweep, which
  needs real credentials — the operator's to run.

## Hard ordering constraints discovered by the integrator

These are the ones that bite, and they are the reason the waves are not a flat list:

1. **Crash-reclaim (BUS G1) must land BEFORE the transaction change.** After commit-time
   dispatch lands, a post-commit listener throw redelivers an already-committed entry — and
   crash-reclaim must already work for that to be survivable.
2. **The monotonic-seq fix for `(account_id,0,0)` must land AFTER the transaction change, never
   before.** In the reverse order, every redelivery mints a fresh monotonic seq and passes the
   payload-hash check as a genuinely new row: **lost-write silently becomes row duplication.**
   The Ingest/Bus brief never considered the transaction lane.
3. **The transaction change must be paired with a one-line swallow.** The dead-letter tag already
   fires (`UpdateDispatcher.php:171`); only the rethrow at `:174` is the problem. Without the
   swallow, moving the dispatch converts a lost-write bug into a duplicate-side-effect bug.
4. **The first migration `down()` fix is the point of no return.** It runs in a direction this
   repository has never exercised in any test (`grep "migrate:rollback" tests/` returns nothing).
   The moment it lands, `down()` starts dropping columns it has never dropped, and reverting the
   migration file does **not** restore them. It was survivable only because it was a guaranteed
   silent no-op. **That commit must carry the three rollback tests and an exclusive-creator
   assertion, or it does not ship at all.**

## Verification, and its known ceiling

**CI cannot currently witness this work.** It is four-of-six green, and the failures that remain
are not test failures:

- `verify` is red on **PHPStan 1000+ errors** — no `composer.lock` is committed, so
  `^1.10 || ^2.0` resolves `phpstan 2.3.1` + `laravel v13.35.0`. This is a code-vs-analyser
  incompatibility, not a CI-config problem. **Committing the lock alone would freeze a red
  pipeline**, which is worse than floating.
- **Six of eight shards are red on GitHub artifact-quota exhaustion, not on tests.** Shard-6 ran
  240 tests / 9421 assertions, all green, then failed to create the artifact.

So every change here is verified with **local targeted `phpunit`, scoped `phpstan` on the touched
files, and `php bin/standalone-smoke.php`** — never CI greenness. Restoring CI evidence requires
artifact retention, which is a repository billing setting and **the operator's to change, not an
agent's**.

The tree is **already dirty from other lanes** before this wave began, so pre-existing failures
are real and each agent is required to attribute a failure to itself or to another lane with
evidence rather than guessing.
---

## Phase 2 decision record — the transaction boundary

**Decision (mine, recorded not asked): `UpdateStored` implements
`ShouldDispatchAfterCommit`, paired with a catch at `RoutingEventGateway::emit()`.**

The alternatives were per-listener `ShouldHandleEventsAfterCommit` (three edits that
can drift apart) and moving `emit()` out of the closure (three files, and
`MirrorUpdateIngester`'s `emitted` return becomes an outright lie). The event-level
interface is one file, one interface, and all three listeners at once.

**The one objection did not survive inspection.** `UpdateStored.php:13` declares
"Plain DTO by design (Phase 0): no framework traits" — but line 7 already imports
`Illuminate\Database\Eloquent\Model`, and `RoutingEventGateway` takes a NULLABLE
dispatcher, so a plain-PHP host genuinely exists and the rule was already not
literally true. The rule is being **rewritten to state the new contract honestly**,
not deleted — a comment that contradicts the code is worse than no comment.

**Why the catch becomes safe only now, and why the order is load-bearing.** Once the
event defers, EVERY call site dispatches post-commit: `UpdateIngestor.php:443-446`
and `:475` already dispatch after `DB::transaction()` returns. So a listener throwing
at `emit()` can no longer roll anything back — the exception only escapes into
`IngestConsumer`, which strikes the entry and redelivers work that is already
committed. **That converts a lost-write bug into a duplicate-side-effect bug**, which
is why the catch ships in the SAME change as the deferral, not after it.

`UpdateDispatcher.php:167-171` already dead-letters before rethrowing, and its own
comment says "Still rethrows — the seam is a tag, not a swallow." The dead-letter half
exists; only the swallow was missing.

**Open question flagged, not papered over:** `MirrorUpdateIngester.php:89-91` returns
`true` when the dispatch happened, and `MirrorUpdateIngesterTest.php:191` asserts it.
That contract may become dishonest. It is NOT being changed in this phase — recorded
here so the next session inherits the doubt rather than the assertion.

**The test that is missing and is the real prize:** nothing anywhere exercises
after-commit deferral. All three listener suites construct the listener and call
`__invoke` directly, so they never pass through the dispatcher — which is precisely
why this shipped green. The new test dispatches through a REAL dispatcher inside a
REAL transaction and carries a NEGATIVE CONTROL: without the interface, the listener
must be observed seeing `transactionLevel() == 1`. A gate never seen to go red is not
known to work.
