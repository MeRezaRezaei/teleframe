READ-ONLY verification task in the PHP repo /home/me/Documents/projects/teleframe (git branch main). HARD RULES: do NOT edit any file, do NOT run any git write command (no add/commit/checkout/reset/stash), do NOT commit. Wrap EVERY bash command in `timeout -k 5 <secs> <cmd>`. Never run the full `vendor/bin/phpunit` or `composer verify` — only short focused suites with a file path filter if you run tests at all. Prefer static reading.

Three areas. Item 6 needs a careful judgement: for each docs commit, determine whether the DOC was wrong or the CODE was wrong.

## Item 5: commit f5628079 "feat(store): a cold copy is actually cold, under a named opt-in posture"
Run `timeout -k 5 30 git show --stat f5628079`, read the message in full, and read the diff of any src/ file.
Answer:
1. What was the defect? What did "cold copy" mean before vs after?
2. What is the "named opt-in posture"? Find the posture name (commit message mentions `cold-remote-authoritative` and a default `retain-local`). Locate the enum/constant that names it — likely `src/Teleframe/Store/ReferencePolicy.php`. Give file:line and quote the cases.
3. Is the posture actually REACHABLE in the production code, or is it declared-but-unselectable? Note: a later commit ab1961bc claims that f5628079 shipped the posture and "no host could select it" because the config key was not declared — so at the time of f5628079 it was NOT reachable from config. VERIFY this by reading the config at f5628079 (`git show f5628079:src/Laravel/config/teleframe.php` — grep for reference_policy) and now. Report both states honestly: was it dead-at-birth in f5628079, and is it wired now?
4. Does the posture change real behaviour (deletes/reclaims local copies) or only a flag? Give file:line of the behavioural branch.
5. Which test guards it? Note the commit added no test file of its own (per --stat) — check whether the posture is covered by tests added later (tests/Store/ColdCopyConfigWiringTest.php from eb623778, or others). Report honestly whether f5628079 itself shipped a guard.

## Item 6: three "docs correction" commits
Run `timeout -k 5 30 git show --stat dc5424d9`, `git show --stat 7312eda7`, `git show --stat 8e2d1379` and read each message in full. (NOTE: the sha `8e6d1379` given in the request does NOT exist in this repo — I believe the intended commit is `8e2d1379` "docs: correct the store's schedule docs, and two comments ab1961bc made false". Verify that 8e6d1379 truly does not exist with `timeout -k 5 20 git cat-file -t 8e6d1379` and report the error. Then treat 8e2d1379 as the third commit. Also check whether `791d6bcd` "docs(schema): there are two honest boundary counts, and the prose had them swapped" and `5fc8f093` "docs(store): the third comment ab1961bc made false" are relevant siblings — brief note only.)
For EACH of the three:
1. What exactly did the docs get WRONG? Quote the corrected before/after text with file:line of the doc that changed.
2. CRITICAL: was the DOC wrong, or was the CODE wrong? The commit message for dc5424d9 says "the reference docs stated the exact opposite of the code". Determine, by reading the production code the doc describes, which one was the defect. If the code was wrong and the doc was right, that is a DIFFERENT finding — say so explicitly and name it.
3. Is the fix REAL (production code) or COSMETIC (doc/comment only)? Be strict: a commit that only edits docs/ and comments is COSMETIC by this definition, but say what the underlying defect's blast radius is.
4. Is the corrected claim now TRUE per the code? Verify at least one corrected sentence against the production code and quote both.

## Item 13: commit 5509458c "fix(queue): the amqp tests asserted against the machine, not against the code"
Run `git show --stat 5509458c`, read the message in full and the diff.
1. What was the defect precisely? (Tests whose pass/fail depended on whether ext-amqp was installed on the machine, rather than on the code's behaviour.)
2. Is the fix REAL or COSMETIC? Which files changed — tests only, or production too?
3. Give file:line of the fix in the current tree. Name the test files.
4. Are those tests now environment-independent — do they pass identically with and without ext-amqp? Show the mechanism (e.g. a skip guard, a bound fake driver, an injected resolver).
5. Is the test suite currently GREEN or SKIPPED when ext-amqp is absent? Check whether ext-amqp is present on this machine (`timeout -k 5 10 php -m | grep -i amqp`) and reason about which path this machine takes. Be explicit that the local result is a machine fact, not a code fact.

Return a compact report: for each item a block with DEFECT / REAL-or-COSMETIC / file:line (absolute paths) / guarded-by-test yes-no. For item 6 be extra explicit about DOC-wrong-vs-CODE-wrong per commit. Do not speculate — if something cannot be verified, say so explicitly.

I'll start by orienting in the repo and pulling the commit data in parallel.

Now the source diffs. Starting with Item 5.

Critical check on the 8e2d1379 doc claim "Nothing calls install()":

All verification complete. Report below.

---

# Item 5 — `f5628079` "feat(store): a cold copy is actually cold, under a named opt-in posture"

**DEFECT.** `ReferencePolicy` had exactly two states and its default freed nothing. `reclaims()` returned `true` only for `drop-local-after-index`, so a shipped install never unlinked a byte — and a local index miss was treated as an *answer* (`findObject(...) === null` ⇒ absent), not as a cache miss. The class could not express "the remote is the authority" at all.

- **Before:** a read required the local index row *and* the local file. Missing row ⇒ `exists()`=false, `size()`=null, `publishByReference()` throws `"index it first"`, `delete()` is a no-op, `reclaimLocal()` throws `"the local file is the only copy and must not be freed"`.
- **After:** the local index is a rebuildable cache. A miss triggers a `TelegramTier` walk (marker search across ordered read peers, or an id-addressed `findMessageById()` history walk), and every resolved answer is written back, so the walk is a once-per-object cost. `objects()` deliberately stays the cheap local projection; `listRemoteObjects()` is the explicit cold twin.

**The "named opt-in posture"** — `/home/me/Documents/projects/teleframe/src/Teleframe/Store/ReferencePolicy.php`:
- `:81` `public const COLD_REMOTE_AUTHORITATIVE = 'cold-remote-authoritative';`
- `:88-92` `private const VALID = [self::RETAIN_LOCAL, self::DROP_LOCAL_AFTER_INDEX, self::COLD_REMOTE_AUTHORITATIVE];`
- `:84`/`:86` `PROOF_LOCAL_ROW = 'local-index-row'` / `PROOF_REMOTE_DOCUMENT = 'remote-document'`
- `:194-198` `reclaims()` → true for `DROP_LOCAL_AFTER_INDEX` **or** `COLD_REMOTE_AUTHORITATIVE`
- `:210-213` `trustsRemote()` → `COLD_REMOTE_AUTHORITATIVE` only
- `:222-225` `durabilityProof()` → the remote token only when `trustsRemote()`

**REACHABILITY — it WAS dead-at-birth in f5628079. `ab1961bc`'s W4 claim is verified, not asserted.**

| | state |
|---|---|
| `git show f5628079:src/Laravel/config/teleframe.php \| grep reference_policy` | **exit 1, no match** — the key did not exist |
| `git grep coldRemoteAuthoritative f5628079 -- ':!tests'` | 3 hits, all non-callers: the definition at `ReferencePolicy.php:116` and two *docblock* mentions in `StoreService.php:33,71` |

So at `f5628079` the posture was constructible only by hand-written PHP or a test. No host could select it.

**Wired NOW** (via `ab1961bc`):
- `/home/me/Documents/projects/teleframe/src/Laravel/config/teleframe.php:628` — `'reference_policy' => env('TELEFRAME_REFERENCE_POLICY', ReferencePolicy::RETAIN_LOCAL),`
- `/home/me/Documents/projects/teleframe/src/Laravel/Providers/TeleframeServiceProvider.php:747-750` — `ReferencePolicy::fromString($config->get('teleframe.tstore.reference_policy'))`, handed in at `:764` `referencePolicy: $referencePolicy`.

**REAL behaviour, not a flag.** The behavioural branch is `/home/me/Documents/projects/teleframe/src/Teleframe/Store/StoreService.php:670` `if (! $policy->reclaims())` → early `RETAINED` return. `reclaims()` is true for cold, so the guard passes, durability is proven from the remote (`:724`, `:780` `if ($policy->trustsRemote())`), and the injected deleter actually runs at **`:892`** `$deleted = (bool) $unlink($disk, $path, $expected);` returning `RECLAIMED`. Supporting gates: `:1050` and `:1085` (remote-walk helpers return null without touching the wire outside cold); `:271`/`:319`/`:350` make `exists()`/`size()`/`delete()` consult the tier.

**guarded-by-test: YES — and the request's premise is wrong.** `f5628079` added **five** test files, not zero:
`tests/Store/ColdCopyNoNetworkTest.php`, `ColdCopyPolicyTest.php`, `ColdCopyPublishDeleteTest.php`, `ColdCopyReadTest.php`, `ColdCopyReclaimTest.php` (35 new tests per the message). `ColdCopyPolicyTest.php:26` `test_the_shipped_default_still_frees_nothing_and_trusts_nothing` is the direct guard.

**The honest gap `f5628079` did NOT ship:** none of those five files references `config(` (verified: 0 occurrences in all five) — they construct `StoreService` directly. Config-reachability was guarded only later by `tests/Config/ReferencePolicyConfigWiringTest.php` (`ab1961bc`) and `tests/Store/ColdCopyConfigWiringTest.php` (`eb623778`). Locally verified green: `phpunit tests/Store/ColdCopyPolicyTest.php tests/Store/ColdCopyConfigWiringTest.php` → `OK (13 tests, 86 assertions)`.

---

# Item 6 — three "docs correction" commits

**`8e6d1379` does not exist.** `git cat-file -t 8e6d1379` → `fatal: Not a valid object name 8e6d1379`, **exit 128**. Treated `8e2d1379` as the third commit, as instructed.

## 6a. `dc5424d9` "docs: the reference docs stated the exact opposite of the code"

**DOC WRONG. The CODE WAS RIGHT.** This is the cleanest case of the three: a shipped capability with documentation that denied it.

Verified at the commit's own tree — both methods existed **before** the commit:
- `git show dc5424d9:src/Teleframe/Passport/SecureValueTraversal.php:146` → `public static function fromValues(mixed $values): self`
- `git show dc5424d9:src/Teleframe/Passport/PassportVerifiedClaims.php:221` → `public static function fromSecureValues(mixed $values): self`

Before → after, `docs/reference/telegram-passport-official.md`:
- `- [ ] **The MTProto claim channel is NOT implemented**` → `+ [x] **The MTProto claim channel is implemented, and it reads the same §6 coordinate the Bot API side reads.**`
- `Full SecureValue surface … is NOT implemented: no front_side … traversal` → `Full SecureValue **document** surface is still NOT implemented` … `the traversal now REACHES front_side, reverse_side, selfie, translation and files and COUNTS them, but it never fetches or decrypts them`
- `docs/usage/passport.md`: `MTProto claim-based login still does not work` → `MTProto claim-based login works on the claim, and is still unproven at the edges`

The `temporal` rows in `docs/usage/integration.md` are also doc-wrong/code-right: verified at `dc5424d9` that `StoreBackupServiceProvider.php:412-420` and `AppServiceProvider.php:248-256` both already used `TemporalClientResolver` + `TemporalSchedulePublisher`, so "wave 2" was stale.

**REAL-or-COSMETIC: COSMETIC.** 4 files, all documentation — `CHANGELOG.md`, `docs/reference/telegram-passport-official.md`, `docs/usage/integration.md`, `docs/usage/passport.md`. Zero `src/`, zero tests. (The "RETRACTED" marker landed in `CHANGELOG.md:558,573,576` as strikethrough, not in the reference doc.) **Blast radius of the underlying defect:** documentation-only — a reader concludes a working capability does not exist and does not use it. No runtime risk. But the blast radius of what it *masked* is real: auditing that prose is what surfaced `2aecbc80` (13 min later), which found the claim channel was genuinely unreachable on a real MTProto update and **the type gate failed OPEN**.

**Is the corrected claim TRUE now?** Yes, verified against current code: `src/Teleframe/Passport/SecureValueTraversal.php:162 fromValues()`, `:114 BRANCH_FRONT_SIDE = 'front_side'`, `:213-216` (branchesVisited docblock), and `src/Teleframe/Passport/PassportVerifiedClaims.php:228 fromSecureValues()`. Note the doc's cited line numbers (146/221) are now **stale** (162/228) after `2aecbc80` shifted them.

## 6b. `7312eda7` "docs(passport): correct two limits this cycle's own commits had already closed"

**DOC WRONG at commit time, CODE RIGHT — but with a finding the commit message does not spell out: the sentence it replaced was TRUE when written, and was describing a real production defect.**

`docs/usage/passport.md`:
- `- **The limits that remain:** the sender telegram id is still read from \`message.from.id\`, which a pure MTProto update does not carry, so the end-to-end chain on that shape is not exercised by anything here`
- `+ The login chain reads the sender from \`message.from_id\` as a \`peerUser\` Peer — the field a real \`updateNewMessage\` carries — and a \`peerChat\` / \`peerChannel\` / unnameable peer refuses loudly rather than guessing.`

**Corrected claim verified TRUE per code:** `/home/me/Documents/projects/teleframe/src/Teleframe/Passport/SenderUserId.php:91-93` reads `from_id`/`fromId` off `message` / `messageService` / `message_service`; the class docblock at `:24` and `:35` states api.tl carries `from_id:flags.8?Peer` and "there is no `from` sub-object at all".

**The distinction vs 6a:** here the *code* was the thing that moved, one minute earlier. `2aecbc80` (10:33) — "The claim channel was unreachable on a real MTProto update… every genuine MTProto login died at `$tgId <= 0`" and "The type gate failed OPEN". So `dc5424d9` documented a real defect; `2aecbc80` fixed the code; `7312eda7` updated the doc. The doc was wrong at `7312eda7`; the code was right. Naming it differently from 6a: there the doc lagged a shipped capability; here the doc was an accurate defect report overtaken by a fix.

**REAL-or-COSMETIC: COSMETIC** — 2 files, `docs/reference/telegram-passport-official.md` and `docs/usage/passport.md`. Zero `src/`, zero tests. **Blast radius:** a stale documented limit; a reader believes a working path is unproven. Zero runtime risk.

## 6c. `8e2d1379` "docs: correct the store's schedule docs, and two comments ab1961bc made false"

**DOC WRONG and COMMENT WRONG; the CODE WAS RIGHT in both cases.** Three sub-fixes, all non-production:

**(a) `docs/store.md:56` region.** Before: "`TemporalSchedulePublisher` (agent D's parallel wave) drives Temporal (127.0.0.1:7233, default namespace) when configured via `TELEFRAME_TSTORE_SCHEDULES=temporal`." After: "**It builds a describable publisher, not an armed job.** Nothing calls `install()` on this seam, so no tstore maintenance schedule fires by setting the key." **Verified true at `8e2d1379`:** `git show 8e2d1379:src/Laravel/Console/TstoreCommand.php` — `private function schedules()` at line 378, body exactly `$this->info($publisher->describe()); return self::SUCCESS;`. It genuinely never called `install()`. The doc was false both before the cycle (key read by nothing) and narrowly false after `ab1961bc`.

**(b) `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Schedules/NullSchedulePublisher.php` docblock.** "declared-but-unwired rows" → "they were unwired then, and are WIRED now (commit ab1961bc…)". The diff is entirely inside a `/** */` block — no executable line changed. `ab1961bc` (the parent, 11:05) did wire both providers, so the comment was false the moment it landed.

**(c) Two tests asserting less than they claimed.** `/home/me/Documents/projects/teleframe/tests/Laravel/BackupSchedulePublisherTest.php` replaced `assertStringNotContainsString('skipped', $publisher->describe())` — which passed trivially because the old text said "enabled", a string containing no "skipped" — with `assertStringNotContainsString('enabled', strtolower($describe))` + `assertStringContainsString('Nothing is armed', $describe)`. Also `tests/Standalone/PlainPhpLoadTest.php` gained 4 `AppCallSpec` cases.

**REAL-or-COSMETIC: COSMETIC for production behaviour** (3 non-test files: 2 docs + 1 comment-only src file), with **real** test strengthening in the other 3 files. **Blast radius of the underlying defect:** an operator reads `docs/store.md`, sets `TELEFRAME_TSTORE_SCHEDULES=temporal`, believes a recurring job is armed, and nothing fires. A silent *operational* failure, not a data-loss one.

**Is the corrected claim TRUE now? Partly — and there is live rot.** `8e6b8c9e` (11:42) added `--install`; current `TstoreCommand.php:427-431` now branches on the flag and **`:451`** calls `$status = $publisher->install($spec->installSpec());`. `docs/store.md:75` was updated by `a1d66042` to say "It is armed by an explicit operator action, not by boot." **But `docs/store.md:56` ("it never calls `install()`, so it is a **probe that arms nothing**") and `docs/store.md:133` (CLI table: "Never calls `install()`, so it arms nothing.") are still false in the current tree.** That is the exact recurrence this commit claims to be correcting — instance #4.

**Relevant siblings (brief, as asked):**
- **`791d6bcd` (11:38)** — different category. Not docs-only: `src/Core/Methods/Methods.php` changed **plus** new `tests/Schema/CatalogueBoundaryIsEnforcedTest.php` (734 lines) and `tests/Schema/Support/EncodableBoundary.php` (277). A docblock correction **with a real enforcement test** — the strongest of this family.
- **`5fc8f093` (11:36)** — purely cosmetic, 1 file, +8/-4, entirely inside the `ReferencePolicy` class docblock. It fixed the sentence **`f5628079` wrote** ("the Laravel provider… is therefore the remaining wiring gap"), which `ab1961bc` falsified 29 minutes later. DOC wrong, CODE right. **This is the receipt for Item 5's dead-at-birth finding**, and it is the cleanest proof the posture was unreachable at `f5628079`.

---

# Item 13 — `5509458c` "fix(queue): the amqp tests asserted against the machine, not against the code"

**DEFECT.** `AmqpUploadQueue::__construct` ran `if (! class_exists(\AMQPConnection::class)) throw new RuntimeException(...)` **inline**, so the constructor's branch was a property of the machine. `tests/Laravel/BackupQueueDriverTest.php` reached that branch twice — `$sentinel = new AmqpUploadQueue;` and the provider's own `new AmqpUploadQueue([...])` — so the pass/fail of a test whose subject was *queue-driver wiring precedence* depended on whether ext-amqp was installed. Green on the author's laptop, error in GitLab pipeline #206 (`verify:8.3`/`verify:8.4`) for a reason unrelated to the code under test.

**REAL — production code changed, not just tests.** 3 files: 2 production + 1 test.
- `src/Teleframe/Store/Queue/AmqpExtension.php` — **new**, 137 lines
- `src/Teleframe/Store/Queue/AmqpUploadQueue.php` — +54/−… (constructor refactor + new `brokerConfig()`)
- `tests/Laravel/BackupQueueDriverTest.php` — 3 tests → 7

The refusal was **not** softened: same `RuntimeException`, same moment (construction), same message — now centralised at `AmqpExtension.php:133 missingMessage()`. What changed is that the answer is a named, injectable seam.

**file:line (current tree):**
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Queue/AmqpExtension.php:51` (class) · `:66 present()` · `:75 absent()` · `:85 detected()` · `:97 declare()` · `:107 detect()` · `:120 assertLoaded()` · `:133 missingMessage()`
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Queue/AmqpUploadQueue.php:59` `__construct(array $config = [], ?AmqpExtension $extension = null)` · `:61` `($extension ?? AmqpExtension::detected())->assertLoaded();` · `:75` `brokerConfig()`
- Test file (the only one): `/home/me/Documents/projects/teleframe/tests/Laravel/BackupQueueDriverTest.php`

**Environment-independent: yes, by four mechanisms.**
1. Per-instance injection — `AmqpExtension::present()` / `absent()` passed to the ctor.
2. Ambient static `AmqpExtension::declare(true|false)`, needed because both provider wirings build the queue as `new AmqpUploadQueue([...])` inside a deferred container closure, so a ctor argument is unreachable.
3. `brokerConfig()` (`AmqpUploadQueue.php:75`) is **dial-free** and returns exactly the map `connection()` dials (the merge was deduped), so "the configured broker and credentials carry through" is assertable with no broker and no extension.
4. Leak guard — `setUp`/`tearDown` both call `AmqpExtension::detect()` (`BackupQueueDriverTest.php:62`, `:67`), so a leaked declaration cannot disable the refusal for every later test in the process. A test at `:207-219` additionally pins that **detection is the default**, so the static cannot silently become the production answer.

Both arms run in both environments: the amqp arm declares `true` at `:150`, the refusal arm declares `false` at `:182`.

**Current state — GREEN, not SKIPPED. `0` occurrences of `markTestSkipped`/`markTestIncomplete` in the file.**
`php -m | grep -i amqp` → **`amqp` present**, exit 0. PHP 8.3.33. `vendor/bin/phpunit tests/Laravel/BackupQueueDriverTest.php` → **`OK (7 tests, 19 assertions)`** — matching the commit's claim exactly, in the with-extension environment.

**Machine fact vs code fact, stated explicitly:** the local result is a *machine* fact. This box has ext-amqp, so the one test that consults the machine — `:213` `self::assertSame(extension_loaded('amqp'), AmqpExtension::detected()->isLoaded())` — takes the **with-extension** branch (it passes either way, by construction). The local run therefore does **not** prove the without-extension path here. It does not need to: the other six tests each declare their own branch and never read the machine, which is precisely the property being claimed. The "7/19 in an amqp-less process" half of the claim rests on the commit author's own report, which I could not reproduce on this box without removing the extension.

---

## Cross-cutting note

All three Item-6 commits name the same recurrence, and the repo is still inside it: **the fourth instance is live right now** at `docs/store.md:56` and `docs/store.md:133`, which still assert `teleframe:tstore schedules` "never calls `install()`" while `TstoreCommand.php:451` calls it behind `--install`. Separately, `dc5424d9`'s file:line anchors (`SecureValueTraversal.php:146`, `PassportVerifiedClaims.php:221`) are now 162 and 228.
