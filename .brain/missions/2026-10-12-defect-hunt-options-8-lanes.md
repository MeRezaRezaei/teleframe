# Mission — options for the 24-lane defect hunt

**Date:** 2026-10-12 · **Mode:** READ-ONLY analysis · **8 option-lanes, 7 briefs landed**

Findings this prices: [`../evidence/2026-10-11-defect-hunt-full-ledger.md`](../evidence/2026-10-11-defect-hunt-full-ledger.md)
Per-cluster detail: [`../evidence/2026-10-12-options-briefs/`](../evidence/2026-10-12-options-briefs/)

Every option below was required to **verify feasibility against the actual code** — quote the
vendor source, don't assume an API exists — and to name what each option makes *worse*.
Nothing here was implemented.

---

## ⛔ Read this first: CI is red right now

Not in the ledger. **All six workflows are failing.** Every `verify-php` job dies with:

```
fatal: detected dubious ownership in repository at '/__w/teleframe/teleframe'
##[error]Process completed with exit code 128.
```

`verify` runs in a `php:X-cli` container, so the checkout is written by the runner uid and
read by root; git ≥2.35 refuses. The failing step is the shallow-clone assert
(`git rev-list --count HEAD`), which appears at **9 sites**.

**Cost to fix: 0 CI minutes.** Add
`git config --global --add safe.directory "$GITHUB_WORKSPACE"` before the assert.

It is the *same disease* as the credential-baseline finding — a git invocation whose
semantics nobody checked — except here it fails loudly. **Every change in this document lands
on a red pipeline until it is fixed.** There is no current green baseline to measure CI-minute
deltas against; the last green `verify-php` run is from 2026-09-24, pre-shard layout.

---

## The options wave corrected more than it cost

Nine claims from the hunt did not survive contact with the code. **Any plan built on the
ledger alone would have burned lanes on already-fixed or non-existent work.**

| Ledger claim | Reality |
|---|---|
| "the regen gate is RED today on a stale manifest" | **FALSE at HEAD.** Manifest hash equals the pin; `diff -r` exits 0; `RegenerationGoldenTest` passes 7/7, 3443 assertions. Repaired on 2026-10-10. |
| "`Data/` has zero byte coverage" | **FALSE in CI.** `regen-gates.yml:392` byte-compares the whole tree. The real gap is narrower: PHPUnit compares *fresh-to-fresh*, never *fresh-to-committed*. 3-line fix. |
| "`hash()` canonicalises only the top level" (HIGH) | Right conclusion, wrong proof, **wrong severity** — the top level *is* canonicalised. The defect is one level down, affects only nested maps that are currently empty. **LOW.** |
| "Eloquent: the suite is red on a pristine checkout" | **FALSE.** The fold commit re-pointed the test *in the same commit*. Residual is dead code pointing at a dropped table. **HIGH → MED.** |
| "one of the three UpdateStored listeners throws into the transaction" | **Two cannot.** Both Centrifugo and Tstore `catch (Throwable)`. And the one that *can* throw is registered **first**, so the publish-then-rollback scenario cannot occur in the current order. |
| "the two Store fakes disagree — two wrongs" | **Two rights.** The subsystems are disjoint; each fake mirrors its own. |
| "a separate cache/durable bucket config exists" | **It does not.** |
| "`forget()` has no `str_starts_with` guard" | **It does** (`:88`). Only `evict()`/`stats()` are exposed. |
| "`MAX_TOKENS=2048` should be lowered" | **It was a deliberate correctness fix** — silently truncated queries returned *wrong answers*. |

---

## Ranked by what actually costs you something today

Ordered by *blast radius × likelihood*, not by severity label. **Reachability was adjudicated
by a dedicated triage lane; every row is live on a default install unless stated.**

### 1 · Object read is 100% broken — `StoreService.php:1518`, `TelegramTier.php:273`

The only producer declares one required argument (`TelegramStoreChannel.php:964`); both real
callers pass zero. `ArgumentCountError` is an `Error`, so it **escapes every
`catch (RuntimeException)`** in the subsystem.

**Fix: one line, scoped to `TelegramStoreChannel.php:964` alone — drop the unused
`string $fetchName`.**

The criterion that settles it: this is the *only* fix under which **every** site is valid at
once, with zero changes to either fake. Making the parameter optional is the trap — it silences
the error and makes the *next* arity bug invisible. **Do not over-apply it to
`TelegramVault.php:833/866`;** doing so breaks `FakeVaultApi::entryOf`, which genuinely uses
`$name`. That is the single most likely way to turn a one-line fix into a broken change.

Ship with it a test asserting the *production* arity by reflection. Without that, the next
arity change re-bakes the bug. **Sequencing: this unblocks the next crash** — `fetchChunkPlain`
picks `$entries[0]` by newest, not by exact name match, which is invisible until this lands.

### 2 · Standalone updates collide on `(account_id,0,0)` — `UpdateIngestor.php:830-834`

Every standalone update writes the same key and unconditionally purges the previous one's
**14 child tables**. Triggered by ordinary traffic.

Options are open on the key shape, and the honest answer depends on what the Telegram schema
actually offers for a standalone update (whether `updates.difference` carries `seq`/`pts`/`date`
in the layer-227 mirror). That determination is the substance of this item and the in-flight
lane owns it.

### 3 · Crash-reclaim is dead on two axes — `IngestConsumer.php:593-604`

The wrong XPENDING slot means `pendingTotal()` returns 0, so `xautoclaim()` never runs. Worse
than first reported: the buggy fallback returns 0 for 0 *and 1* consumer, so it fails **precisely**
in the single-crashed-process case.

But there is a second, independent defect: on a real Redis the command is malformed. And the
reason nobody saw either —

> **The test suite has a second, bespoke wire re-implementation.** `BusProductionDrainTest`'s
> `maxlen()` **re-parses positionally the very MAXLEN that predis discards**, so the
> bounded-stream test passes *because the double recovers information the real driver destroys*.

Same class as `ArrayRedis`, one layer over. **This is why the honest-double question is the
central trade-off of this whole document** — see the CI floor below.

### 4 · The whole `UpdateStored` dispatch runs inside the open transaction

`MirrorIngesterFactory.php:117`. `grep afterCommit` over `src/` returns **zero hits**.

**Fix `phpcent` timeouts first (~4 lines, config-backed).** The dominant risk is **not** the
throw — it is the **hang**: no `CURLOPT_TIMEOUT` is ever set, and **a hang is not a `Throwable`,
so `IngestConsumer::479` does not even record a strike.** A hung Centrifugo silently stalls the
entire ingest consumer: transaction never closes, entry never acked, no log, no dead-letter.
One unreachable instance stops the mirror for every account that consumer serves. The listener's
own docblock already promises "failures never throw into the ingest transaction" — the missing
timeout contradicts the contract it was written against.

Then `ShouldDispatchAfterCommit` on the event — **one file, one interface, all three listeners,
no per-listener drift** — *unless* `UpdateStored`'s "plain DTO, no framework traits" rule is
load-bearing, which is a design call to record in `docs/decisions.md`.

**Know what this buys and what it costs:** it *moves* the failure, it does not remove it. A
throwing handler after commit means the rows are committed **and** the entry is redelivered — a
duplicate-side-effect window that does not exist today. Pair it with swallow-and-dead-letter.

### 5 · `/ops` leaks cross-tenant error detail — live on every default install

**The passport "Critical" is opt-in (two flags, both false). `/ops` is medium and live behind
one authenticated login. That is a priority inversion relative to severity.** Sequence `/ops`
first.

It is also **not a 10-line job**, which the severity label hides: `failingIngest()` returns rows
with **no `account_id`** and its Redis key is a flat hash, so scoping it needs a **key-format
change to the writer** — a data migration of live state. `deadLetters()` can be scoped in ~10
lines.

**Gate it behind an operator role now (~20 lines, no migration); scope `deadLetters` next;
treat the rest as separate work.**

### 6 · Passport: the honest answer is **fix**, not remove

The module reads a value it calls "Telegram-verified" and treats it as an authentication
factor, while the only thing tying that value to Telegram is a hash **the caller supplied and
recomputed over their own plaintext**. That is a correctness bug in a security primitive, not a
hardening opportunity — no amount of rate-limiting or session binding changes it.

The fix needs **no new trust boundary**: `config('teleframe.bot_token')` is already read by
`VerifyMiniAppInitData.php:27` for exactly this class of check.

**Two facts that change the option set:**
- The **webhook path has a real trust anchor** (`X-Telegram-Bot-Api-Secret-Token`, fail-closed),
  so "remove anonymous login, keep the verified path" is a stronger fallback than it looked.
- The module **does not require a bot at all** — nothing validates `bot_id != 0`. A host with a
  Passport key and **no bot whatsoever** still serves a live login endpoint. Exploitable in a
  configuration where the feature is useless but running.

**The half-done state is worse than the status quo:** shipping the hasher without the config key
makes every login fail with an opaque refusal. **Key and hasher must land in one change, fail-closed.**

⚠️ **Gated on re-deriving the element-hash byte layout from `core.telegram.org/bots/api-passport`
before any code is written** — the repo's vendored spec *and* its own normative reference
document do not contain it, and `EncryptedPassportElement` has **no `secret` field** in the
shipped spec.

### 7 · Migrations: rollback defects nothing can catch

**`grep -rn "migrate:rollback" tests/` returns 0. Nothing in this repo can catch any rollback
defect, including both criticals.** Three tests already call `->down()` directly and a harness
exists. **Adding those tests is cheaper than every fix in this cluster and is what stops the next
silent void from shipping. It goes first.**

The largest: `2026_10_04_000300/_000400/_000500`'s `down()` is a **guaranteed silent no-op** —
a shared helper whose predicate is inverted for that direction, so it drops a column only when it
is absent. Reproduced against the real shipped file.

**There is no repo pattern for provenance to adopt** — the two migrations that appear to model it
are `hasColumn` state guards wearing a provenance docblock, and adopting them would import the
defect. Worse, **`mirror-shape.json` already lists all nine columns as canonical**, so the moment
the catalog regenerates, a *fixed* `down()` drops another migration's column. **The fix is only
safe if the catalog and the shipped migration are reconciled at the same time** — and the durable
half is a test that asserts exclusive creators.

Also: `--ship` emits 0 migrations **deliberately** (twice-documented, with your own verbatim
quoted in the test). Not a wiring bug. **Delete it — and both CI steps with it.**

### 8 · A trustworthy CI floor

Ordered cheapest-share-of-findings first. Cost model from `ci/shard-timings.md`.

| # | Change | CI min | Catches |
|---|---|---|---|
| 0 | `safe.directory` (9 sites) | **0** | unblocks everything |
| 1 | Rollup counts `tests − skipped` | **0** | skips-as-ran |
| 2 | Baseline `git diff $BASE_SHA HEAD` | **0** | **a live credential exposure** |
| 3 | **Wire-argv test through predis' real command classes** (~40 lines) | **0** | **all 3 production Redis bugs** |
| 4 | Commit `composer.lock` | **0** | floating tree, constant cache key, `phpstan ^1.10\|\|^2.0` major float |
| 5 | Advisory audit as a non-blocking job | +1 | 2 live advisories (1 high) |
| 6 | `redis:7` service in a new job | +12 | 6 already-written skips stay skipped *without* this |
| 7 | + the 3 assertions the live test lacks | +0 | makes #6 catch anything |
| 8 | Concurrent `eval()` test | +0 | the atomicity guarantee itself |
| 9 | PHP 8.3 matrix | **+150** | `^8.3` has never run a test |

**Steps 0–4 cost zero CI minutes and catch all four green-over-unproven findings plus all three
production Redis bugs.** That is the floor: ~10 lines of YAML, one 40-line test, one lock file.

Three findings worth the operator's attention specifically:

- **The baseline check is a security finding, and it is exact.** Bare `git diff` compares
  worktree against *index*, which after checkout are identical by construction. A PR appending
  one blob SHA passes while the log prints "the receipt is intact". Reproduced end-to-end. The
  fix is ~5 lines. **The risk is that someone "fixes" it with `|| true`, restoring the lie while
  looking like a fix.**
- **`composer.lock` — the library objection is real and was settled by experiment.** A committed
  lock in a consumed library produces **no warning and no refusal**; the consumer's lock
  resolves independently and the library's is inert. Cost: one dead file per consuming app.
- **A service alone buys nothing.** The live-Redis tests **already exist** and skip on every
  run; and traced individually, **none of the three bugs would be caught** — the round-trip test
  calls `xadd` with *no* maxlen, never calls `xautoclaim`, and `createGroup()` passes the **bool**
  (correct form) whose comment even quotes the rule. **The service plus three assertions is what
  buys coverage.**

---

## Latent traps — cheap now, expensive after the next careless edit

- **`$keyType = 'int'` against 42 `varchar(255)` primary keys**, inherited by 38 generated
  models. Inert only because the write path is `DB::table()->upsert()` and never consults it.
  **Best fix is one method on the base class** — deriving from the model's own generated `$casts`
  means there is no second place to get out of sync, and it *survives regeneration by
  construction*, for the same documented reason the tenant pin lives there.
- **A `??`/`===` precedence bug where the buggy copy is the live one.** Two files, line-for-line
  identical except two missing parentheses; the correct copy serves 2 classes, the buggy one 192.
  It is inert only because every shipped tenant FK is single-column. **Two characters.** But note:
  *two correct copies are not a contradicting pair of homes* — collapse them for
  drift-resistance, not correctness, and not as a rider on the one-character fix.
- **`ArrayRedis` is a second implementation of the bus verbs.** A double that re-implements a
  library's command semantics is trustworthy only if it re-implements them *by calling that
  library*; this one calls nothing, so every shared property is coincidence. **This is the single
  sentence the whole hunt was really about.**

---

## What I would not do

- **Do not add an index.** The obvious fix **ranks last**: four of the five performance findings
  need no new index at all. The one that does lands on a table with **50–200 rows per message**,
  so it costs ~10–50× more than the others — on the hottest write path. Git history shows the
  repo *once had* this index, as the PK.
- **Do not treat the index as a correctness fix anyway** — a dashboard query has a live
  correctness bug behind it: `keyBy('id')` collapses dialogs sharing an id, and the repo's own
  measurement says **136 dialogs hold `id=1`**. Two dialogs render each other's message text. An
  index makes that *faster*.
- **Do not add `rabbitmq` for the AMQP skips.** Five of the sixteen need a *broker*, not an
  extension, and the retry ladder is unfixable by a gate — the two async doubles have *opposite*
  fidelities. That is a rewrite, not a CI change.
- **Do not enable `--fail-on-skipped` without a named owner per skip.** It converts a silent hole
  into a loud debt, but a permanently red pipeline teaches people to ignore red. That is the
  same reasoning the rollup already applies to `owned_elsewhere`.
- **Do not act on "0 references in `src/`" as a defect predicate.** It correctly flags two
  classes and *misdiagnoses* the other two, which are configuration-selected null objects. A gate
  built on that heuristic produces false positives — and a gate with false positives gets
  disabled, which is how CI went red in the first place.
- **Do not "fix" the bot-token-in-URL finding on the grounds that it is unreachable.** The leak
  path is closed today *because* `throw:false` is there and nobody added `->throw()`. Adding it
  reopens the leak. The fix is one line; make it anyway.

---

## Unverified, and it gates specific recommendations

- **The Passport element-hash byte layout.** Neither the vendored spec nor the repo's own
  normative reference contains it. Re-derive before writing code.
- **How many real deployments carry a mislabelled backup chunk.** This is the entire blast radius
  of adding restore verification. Only `verifyWithKey --sample=all` against live sets answers it —
  **run that pre-flight first.**
- **Whether a real backup set exceeds the 4-hour lock TTL.** The mechanism is proven; the
  frequency is not. The "4 GiB premium" figure in the original ledger belongs to `ChunkPlanner`
  (TStore), **not** `BackupRunner`.
- **`DatabaseTransactionsManager` is a process-wide singleton across connections** — correct with
  one connection (verified: no mirror model overrides `$connection`), unverified for multi-connection
  hosts.
- **The exact CI-side skip count.** The measured 16 is an upper bound; the CI image installs
  neither `ext-amqp` nor `ext-redis`.

## Known limits of this wave

- **7 of 8 briefs landed.** The Ingest/Bus cluster — covering items 2 and 3, two of the four
  ranked above — is still being written by its lane and is not yet priced here.
- Read-only: **nothing was fixed.** These are options with trade-offs, not a plan of record.
- Costs are estimates from `ci/shard-timings.md`; there is no current green baseline to
  calibrate against.