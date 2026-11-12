READ-ONLY adversarial audit in the PHP repo /home/me/Documents/projects/teleframe (branch `main`). Other agents are editing the SAME worktree right now — do NOT modify, create or delete ANY file, and do not run any git command that writes.

## What to audit
Three consecutive commits that claimed to fix the same defect class:
- `729452d1` — "feat(schedules): ship a real Temporal client, so `temporal` is a door and not a wall"
- `ee21e334` — "fix(schedules): a test must not let the ENVIRONMENT pick the branch"
- `97413884` — "fix(schedules): the second half of the env-shaped test fix, which the first commit missed"
Plus one capability commit: `068a8829` — "feat(passport): the MTProto SecureValue traversal, so Passport login is not Bot-API-only"

Use `git show <sha>` and `git show <sha> --stat`.

## Why you exist
The repo ledger (`docs/verbatim-goals.md`, entry **CR-19**) records a cycle that was marked complete on a wiring that could only ever throw. Then GitLab pipeline #206 caught that the FIRST of these three commits fixed only half of what its own message claimed, and needed a fourth commit. This pattern — a commit that overstates what it did, discovered by a machine that has fewer extensions than the author's laptop — is now the third occurrence. Your job is to decide whether these commits are real, and specifically whether the SECOND and THIRD actually achieved what they claim, or narrowed their own claims to match.

## Attack them on these points
1. **Commit-message truthfulness.** For each of `ee21e334` and `97413884`: does the diff do what the message says? `ee21e334`'s message says "Both provider tests" were pinned; verify whether the diff actually pinned both or one. Quote the evidence.
2. **Is the env-dependence genuinely gone from the Temporal path?** Trace `tests/Laravel/BackupSchedulePublisherTest.php` and `tests/App/AppScheduleDriverTest.php`. Is there ANY remaining assertion whose outcome depends on whether `temporal/sdk` or `ext-grpc` is present? The CI image has neither grpc; a dev laptop often has both. Reason about both environments explicitly.
3. **Can the `temporal` driver still silently do nothing?** Trace every branch in `src/Laravel/StoreBackupServiceProvider.php` and `src/Laravel/AppServiceProvider.php`. Is there ANY path where the driver reports `skipped`/success/an armed-looking status while nothing recurs? Can `temporal` degrade into `NullSchedulePublisher`?
4. **Idempotence and cadence.** Read the describe/upsert logic in `SdkTemporalScheduleClient` and its test. Does the test prove idempotence against the SDK, or against a hand-rolled double of our OWN interface? Construct a scenario where two schedules stack. Is `interval_seconds` honoured END TO END, or dropped between spec producer, publisher and SDK call?
5. **The Passport claim (commit `068a8829`).** It claims MTProto-shaped Passport login now yields verified claims where it previously refused. Can you construct a shape where it still refuses while the commit implies it works? Is the "two disagreeing leaves yield NO claim" rule a real safety property or a silent-availability hole? Does the account-takeover fix from `5cbbde5b` still hold?
6. **Doc honesty after all four commits.** Do `CHANGELOG.md`, `src/Laravel/config/app.php`, `src/Laravel/config/store-backup.php`, `docs/reference/telegram-passport-official.md` and the `src/Teleframe/Store/Schedules/*.php` docblocks now tell the truth? Name every remaining statement that a code reader could be misled by. (Another agent is fixing docs concurrently, so read the committed state via `git show 97413884:<path>`, not the working tree.)
7. **Zero-regex + hard rules.** Any `preg_*` in the new `src/` files? Any GENERATED artifact hand-edited?

You MAY run read-only commands: `git show`, `git diff`, `grep`, `cat`, and `vendor/bin/phpunit` on affected test files ONLY if in-flight edits would not make the result misleading — if in doubt, skip and say so. Do NOT run the full suite. Do NOT write files. Do NOT push.

## Report format
A findings list: SEVERITY (CRITICAL/HIGH/MEDIUM/LOW) — file:line — what is wrong — evidence (command output or quoted line) — what must change. Then a one-line verdict per commit: IS THIS COMMIT TRUE TO ITS MESSAGE, and is the capability genuinely reachable? Be harsh. If you find nothing, say so explicitly and name the two strongest things you tried to break.

I'll start by reading the four commits and the ledger entry.

Read-only audit complete. I did **not** run `phpunit` (other agents are mid-edit in this worktree, so a run would be untrustworthy and it would not have distinguished anything the reading did not). I verified SDK usage by reading the installed `temporal/sdk` v2.19 source in `vendor/`.

---

# FINDINGS

### 1. HIGH — `docs/reference/telegram-passport-official.md:311-323, 358-360` — the reference doc now states the exact opposite of the code, and `068a8829` did not touch it
```
- [ ] **The MTProto claim channel is NOT implemented**, and this is a stated
      limit, not half-support. … an MTProto-shaped update yields NO claim: a
      field-mode or anonymous login on that shape is refused loudly …
      When the `SecureValue` surface lands, `PassportVerifiedClaims`
      gains a second named constructor and nothing else changes.
…
- **No MTProto claim channel** (§6 above): a verified email/phone on the
  MTProto `SecureValue` surface is not read.
```
`git show 068a8829 --stat` lists 8 files; this is not one of them. The capability shipped; the file that documents the capability still says it does not exist. **Must change:** flip both bullets and record the two real remaining limits (`from.id` sender, no decryption).

### 2. HIGH — `src/Teleframe/Passport/EncryptedCredentials.php` (class docblock) and `src/Teleframe/Passport/PassportVerifiedClaims.php:36-56` — claim the login resolves on MTProto; it cannot
Both files were rewritten by `068a8829` to say *"a field-mode login on an MTProto-shaped response resolves exactly as it does on a Bot API one."* The chain cannot get there:
```
src/Teleframe/Passport/PassportLoginService.php:428-441
    $from = $update['message']['from'] ?? null;
    $id = is_array($from) ? ($from['id'] ?? null) : null;
```
and step (i) at `PassportLoginService.php:284-289` throws on `$tgId <= 0`. A real `updateNewMessage` carries `message.from_id` / a `from` **object**, never `message.from.id` → the chain always refuses. The test helper manufactures the Bot-API sender onto an MTProto frame and admits it (`tests/Passport/MtprotoPassportClaimsTest.php:436-439`: *"The `from.id` is present because the login chain resolves the sender from `message.from.id`"*). So the "MTProto shape" under test is a hybrid MTProto never sends. **The commit body admits this; the title and the two docblocks do not.** Must change: the docblocks say what is true (claim channel read; login edge still Bot-API-shaped).

### 3. HIGH — `src/Teleframe/App/AppCallSpec.php:57` — the schedule id is not unique per call, and the upsert is keyed on it
```php
public function callId(AppDefinition $app, AppCall $call): string
{
    return 'app-call-'.$call->name;      // ← $app->name is never used
}
```
Two apps each with a call named `status-ping` both install as `app-call-status-ping`. Against the newly reachable `SdkTemporalScheduleClient`, app B's `install()` `describe()`s the handle, finds app A's schedule, and `update()`s it in place (`SdkTemporalScheduleClient.php:170-175`) — app A's cadence and activity are **silently replaced**, no error, and the pre-existing test pins the colliding id (`AppScheduleDriverTest`: `assertSame('app-call-status-ping', …)`). This is the inverse of the stacking scenario: the schedules **collide**. The id derivation predates these commits, but `729452d1` is the commit that made it reach a real server, and its message claims "re-installing refreshes ONE schedule" without qualifying "per id". Must change: namespace the id by app (`app-call-{app}-{call}`), or state the collision.

### 4. HIGH — `src/Teleframe/Store/Schedules/NullSchedulePublisher.php:28-30` and `BackupScheduleSpec::describe()` — the documented switch path is a dead config key
```
"Set teleframe.tstore.schedules=temporal (Temporal at teleframe.tstore.schedules_dsn, …)"
```
Nothing reads either key. `StoreBackupServiceProvider.php:376` reads `teleframe.store.backup.schedule.publisher`; `AppServiceProvider.php:218` reads `teleframe.app.schedules`; `TeleframeServiceProvider.php:667` hardcodes `new NullSchedulePublisher` for `teleclient.tstore.schedules`. This is the **default-off** text — the first thing every operator reads. `729452d1` explicitly claimed *"Corrected the stale claims this cycle inherited: CHANGELOG capability 3, the two config-file comments, and the 'this package ships no implementor' docblocks"* — it fixed the two config files and left the two `describe()`s beside them.

### 5. MEDIUM — `src/Laravel/config/app.php:64` and `src/Laravel/config/store-backup.php:51` — "REFUSES AT BOOT" is false; the binding is deferred
`StoreBackupServiceProvider.php:370` / `AppServiceProvider.php:216` are `singleton()` closures. Nothing resolves the key at boot, so the refusal fires on first `make()` — possibly never. The provider's own comment 20 lines above says the opposite: *"the binding stays deferred so no container/dial happens at boot."* Self-contradictory inside one file.

### 6. MEDIUM — `src/Teleframe/Store/Schedules/TemporalSchedulePublisher.php` `describe()` — an armed-looking status before anything is armed
```php
$line = "Schedule driver: temporal. tstore maintenance schedules are enabled.\n"
```
Returned unconditionally, before any `install()`, and on the **app** driver too (where "tstore" is wrong outright). This is the "reports an armed-looking status while nothing recurs" shape. `BackupSchedulePublisherTest::test_the_temporal_driver_never_degrades_to_the_null_publisher` asserts `assertStringNotContainsString('skipped', $publisher->describe())` — that passes trivially against this string, so the test does **not** cover the case it names.

### 7. MEDIUM — `tests/Store/SdkTemporalScheduleClientTest.php::test_sdk_availability_is_reported_not_guessed` — the last surviving env-shaped assertion
It branches on `TemporalClientResolver::sdkInstalled()`, which includes `extension_loaded('grpc')`. Every CI run (no ext-grpc) takes the `expectException` arm; only a grpc laptop takes the `assertInstanceOf` arm. Both pass, so it is not a false green — but the **default `buildFromSdk()` path never executes in CI**, and `97413884`'s *"the assertions no longer depend on that environment"* is not true of the delivery as a whole. Must change: bind the factory and assert the refusal unconditionally, or split the two environments into two named tests.

### 8. MEDIUM — `src/Teleframe/Passport/SecureValueTraversal.php` `visitPlainData()` — the §7 type gate is fail-open
```php
$allowed = $typeName === null
    || $typeName === self::PLAIN_EMAIL_TYPE
    || $typeName === self::PLAIN_PHONE_TYPE;
```
`visit()` only requires a non-null `type` **field**; if that node has no `_` and is not a `*Data` class (bare string, int, hand-built array), `constructorOf()` returns null, the gate is skipped, and a `plain_data` is read off a value the class docblock says must not become an identity. The Bot API side has no analogous hole because `$element['type']` is a plain string compared to a constant.

### 9. MEDIUM — same method — the constructor-less fallback covers email only
```php
if ($leaf === null || $leaf === 'securePlainEmail') {
    if ($email !== null) { $this->emails[] = $email; }
    return;                    // ← a phone-only constructor-less leaf is dropped
}
```
Contradicts its own docblock (*"the field name is the fallback for a leaf that arrived without one"*) — true for email, false for phone.

### 10. MEDIUM — `agreeing()` is a real safety property AND a plausible availability hole
`SecureValueTraversal.php` `agreeing()` compares byte-exact (`!==`) and accumulates across the **whole** `values` vector. Any two emails anywhere in the vector differing in case or a trailing dot kills the claim, and both the field-mode chain and the anonymous login are then **refused**. The append-a-second-leaf attack it blocks is real (and correctly mirrored from the Bot API side); the false-negative surface is unprobed — no test explores "same email, different case".

### 11. MEDIUM — `EncryptedCredentials::sentValuesAction()` / `updateCarriesCredentials()` — the security predicate is incomplete in both directions
```php
$constructor = $candidate['_'] ?? null;
if ($constructor !== null && $constructor !== self::ACTION_SENT_ME) { continue; }
…
if (! array_key_exists('values', $candidate)) { continue; }
```
- A **constructor-less** action with `credentials` + `values` is accepted purely on key presence — the class's own *"A COORDINATE THAT LOOKS RIGHT AND IS NOT"* warning, reintroduced in the predicate that guards the 5cbbde5b refusal.
- An MTProto-shaped update carrying `credentials` but **no** `values` key is not recognised at all → `handleUpdate()` returns `null` and the loud session refusal never fires. Not a new hole (the shape was unrecognised before), but the docblock's *"the three documented coordinates … cannot exist twice and drift"* is now a claim about a list that omits a case.

### 12. LOW — `bin/standalone-smoke.php` — the two new classes are not in the smoke gate
```
$ grep -c "Store\\Schedules" bin/standalone-smoke.php   →  1   (only NullSchedulePublisher)
```
`729452d1`'s *"so standalone-smoke still constructs everything containerless"* and the CHANGELOG's *"the lazy/no-dial construction gate"* are true of the publisher, not of `SdkTemporalScheduleClient`/`TemporalClientResolver`. No-dial is covered only by two unit tests.

### 13. LOW — TOCTOU, loud not silent (reported because I could not break it)
`exists()` → `createSchedule()` is a describe-then-create race; two concurrent deploys both see NOT_FOUND and the loser gets a real `ALREADY_EXISTS` `ServiceClientException` out of `install()`. No silent stacking. Also `method_exists($created,'getID')` is a dead branch — the SDK's `ScheduleHandle` has no `getID()`, so it always falls back to `$scheduleId`.

### 14. CLEAN — hard rules
Zero `preg_*` in all six new/changed `src/` files (`grep -c` → 0 for each), and `src/Teleframe/Store/Schedules/**` + `src/Teleframe/Passport/**` are clean. **No GENERATED artifact was hand-edited** — none of the four commits touches `src/Schema/Generated/**`, `src/Schema/schema/*`, or `src/Laravel/Migrations/**`.

---

# ANSWERS TO THE ATTACK POINTS

**1. Message truthfulness.** `ee21e334` is **false**. It says *"The tests bind the resolver: one test with a client, one with a factory returning null … in both suites."* The diff shows `tests/App/AppScheduleDriverTest.php` got the binding on two tests **plus** a new `test_temporal_refuses_by_name_when_the_sdk_is_unavailable`. `tests/Laravel/BackupSchedulePublisherTest.php` got only the **unused private helper** `bindResolverBuilding` and **one** call site — `test_the_temporal_driver_never_degrades_to_the_null_publisher`. Its arms test kept the header `test_the_temporal_driver_now_arms_with_n_o_host_code_because_the_sdk_is_optional_and_installed` and no binding: exactly the test pipeline #204 failed on. One of two tests, one of two suites, and the null-factory arm existed in one suite only. `97413884` is the honest admission and its own diff is truthful.

**2. Env-dependence.** After `97413884` the two provider suites are genuinely clean — every `temporal`-driver test either binds a resolver (both arms) or binds a host `TemporalScheduleClient`. CI: `composer install` (with dev) → `temporal/sdk` present, no `ext-grpc` → `sdkPresent()` true (whole SDK suite runs), `sdkInstalled()` false. Laptop: same suite runs, that one test flips arm. The pipeline-failing shape is dead. The residual is finding 7.

**3. Can `temporal` silently do nothing?** No. I traced every branch of both providers: `null` → honest `'skipped (null schedule driver)'`; `temporal` → host client **wins**, else the resolver, which **never returns null** (`TemporalClientResolver.php:88-95`) — a null factory result becomes the named `RuntimeException`. Unknown driver throws. `install()` either arms a schedule or starts one run and says *"started ONCE, not recurring"*. `temporal` cannot degrade to `NullSchedulePublisher`. The only armed-looking lie is `describe()` (finding 6).

**4. Idempotence and cadence.** The test is **not** a hand-rolled double of our own interface — real `ScheduleClient`, real `ScheduleMapper`, real protobuf marshalling, real `ServiceClientException`; doubled only at the SDK's own `ServiceClientInterface` with stateful server semantics. I verified against `vendor/temporal/sdk` that `getHandle(string, ?string)`, `createSchedule(Schedule, ?ScheduleOptions, ?string)`, `update(Schedule, ?string)`, `describe()` all match as called, and that `ServiceClientException::getCode()` genuinely returns the gRPC status (`vendor/…/ServiceClientException.php:38-42`) — so the `=== 5` NOT_FOUND probe works in production, not just in the double. `interval_seconds` is honoured **end to end**: `installSpec()` → `intervalOf()` → `createOrUpdateSchedule` → `IntervalSpec::new($intervalSeconds)` → asserted back off the proto for 900/1/86400. Nothing dropped. What I *did* break is the schedule **id** (finding 3).

**5. Passport.** See findings 1, 2, 8, 9, 10, 11. The "two disagreeing leaves → no claim" rule is a genuine safety property **and** a real availability hole. The 5cbbde5b fix **still holds**: `login()` takes a non-nullable `int`, `handleUpdate()` refuses null before `chain()`, and the comparison at `PassportLoginService.php:240` is unconditional — and the new MTProto coordinate now also routes through that refusal rather than around it, which *strengthens* it. Finding 11 weakens the loud-refusal guarantee's coverage, not the takeover protection.

**6. Doc honesty.** Not yet. Findings 1, 2, 4, 5, 6, 7, 12 are the misleading statements still present at `97413884`.

---

# VERDICTS

| Commit | True to its message? | Capability genuinely reachable? |
|---|---|---|
| `729452d1` | **No — overstated.** Claims it corrected the stale docblocks; left two dead-config-key `describe()`s. Claims "refreshes ONE schedule"; shipped a non-unique schedule id. | **Yes.** The SDK integration is real and correct against installed v2.19. But a colliding id silently eats a schedule. |
| `ee21e334` | **No.** Pinned **one** of two tests, in **one** of two suites, while saying both. Diagnosis right, execution half-done — the unused private helper in the backup suite is the visible residue. | N/A (seam only). |
| `97413884` | **Yes**, and it genuinely closes what it targeted. One overreach: *"the assertions no longer depend on that environment"* — finding 7. | N/A. |
| `068a8829` | **Body yes, title no.** The body honestly lists both remaining limits; the title ("Passport login is not Bot-API-only"), the two docblocks it rewrote, and the reference doc it left untouched all say the opposite. | **Partly.** `fromSecureValues()` is real and reachable; `PassportLoginService` still cannot complete a chain on a pure MTProto update. |

**If I had found nothing I would have named these as my two strongest attacks — instead both landed:** (1) forcing the CI-vs-laptop branch to reappear (found the surviving `sdkInstalled()` branch in finding 7); (2) breaking the Temporal integration against the real installed SDK source (broke the schedule **id**, not the SDK).
