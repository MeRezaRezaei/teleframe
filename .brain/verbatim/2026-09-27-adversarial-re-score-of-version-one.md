READ-ONLY adversarial re-score in the PHP repo /home/me/Documents/projects/teleframe (branch `main`). Other agents are editing the SAME worktree right now — do NOT modify, create or delete ANY file, and do not run any git command that writes. Short read-only commands only.

## GATE DISCIPLINE — the user's standing rule
**The long test runs go to GitLab CI.** Do NOT run the full `vendor/bin/phpunit` or `composer verify`. You may run SHORT focused suites only if in-flight edits by other agents would not make the result misleading — and since the tree IS dirty right now, prefer NOT to run phpunit at all and reason from source plus `glab` job results. If you skip a check, say so explicitly.

## The job
The `Version One` table in `docs/verbatim-goals.md` scores six capabilities V1.1–V1.6 out of 100, and states each one's remaining blocker. **The table is now stale**: eight commits landed after it was written, each aimed squarely at a deduction it records. Your job is to re-derive every score FROM THE CODE, adversarially, and say whether the table should go up, stay, or go DOWN.

Read the table and the `V1.1`–`V1.6` rows, then verify each claim against the current source. The commits to weigh:
- `729452d1` Temporal client · `ee21e334`/`97413884` its test fixes · `164883cb`/`d8afe6cd`/`d9c06226` credential-guard coverage
- `a8b63957` schedule-id collision · `5509458c` amqp tests · `237198e9` notify user-scope sender + rate limits
- `f5628079` cold copy · `068a8829` + `2aecbc80` Passport MTProto claims + sender + agreement
- `bf5db48c` dead config + 355 unregistered tests · `ab1961bc` config wiring · `8e2d1379`/`dc5424d9`/`7312eda7` docs

Use `git show <sha>` and `git show <sha> --stat`, and read the CURRENT source with grep/read.

## For each of V1.1 … V1.6, deliver
1. **The claim in the user's own words** — quote the verbatim line the capability was declared on (the table cites them; verify the citation is accurate).
2. **What the code does NOW**, with file:line evidence. Not what a commit message says it does.
3. **Your score out of 100**, with the reasoning, and whether it moves up, stays, or down.
4. **The strongest thing you could find that argues AGAINST raising it.** For every capability, try to break it. Specifically hunt for:
   - a declared-but-unreachable path (the class of defect this repo keeps producing: a class that exists, a config key that is read, a test that constructs the object, and the capability that is unreachable);
   - a test that lets the ENVIRONMENT pick its branch, so it is green on a laptop and red in CI — the CI image lacks `ext-grpc` and `ext-amqp`;
   - a docblock, config comment or CHANGELOG line that states the opposite of the code;
   - a fixture built from an INVENTED shape rather than the generated schema types (this repo shipped a green test that way before);
   - anything that dials, writes, or resolves at construction, which would break `bin/standalone-smoke.php` with no container.
5. **V1.4's number specifically**: the table says 36 catalogued entries cannot be serialised. A previous correction found a wrong `34` in four places. Derive the number from `src/Schema/` and the wire mirror, or say plainly that you could not and why.

## Also answer these two
- **Is the Version One definition of done met?** It reads: each of V1.1–V1.6 is scored against the code by evidence, anything partial says so, and **the package installs and boots in a fresh Laravel app**. Check the third clause against the `host-install` CI job — read its latest result with `glab api projects/MeRezaRezaei%2Fteleframe/pipelines/<id>/jobs` and, if useful, its trace. Is a passing job the same claim as "installs and boots in a fresh host", or is it a weaker one?
- **What is the single highest-pain unblocked gap now?** Name one, with evidence. This becomes the next extracted goal, so make it concrete and specific, not a theme.

## Report format
One block per capability: claim quote → current behaviour with file:line → score + delta → the strongest counter-argument. Then the two answers. Then a one-line verdict: is the Version One table currently HONEST?
Be harsh. If a score should go DOWN, say so and show the evidence. An audit that only confirms the previous conclusion has not been an audit.

I'll start by reading the table and the repo state.

# Adversarial re-score — Version One V1.1–V1.6

**Method / what I did not run.** Read-only. No file created, modified or deleted; no `git` command that writes. I ran **no** `phpunit`, **no** `composer verify`, **no** `bin/standalone-smoke.php`, **no** `bin/regenerate`. The tree was **clean at my first check and dirty ~15 minutes later** (other agents): `M src/Laravel/Console/TstoreCommand.php`, `M src/Teleframe/Store/Schedules/NullSchedulePublisher.php`, `?? src/Teleframe/Store/Schedules/StoreMaintenanceScheduleSpec.php`, `?? tests/Schema/CatalogueBoundaryIsEnforcedTest.php`, `?? tests/Schema/Support/EncodableBoundary.php`, `?? tests/Store/StoreMaintenanceScheduleSpecTest.php`. So this audit is **as-of HEAD `4bcb3ca6`**, with the six in-flight paths flagged where they matter. Everything below is source + `glab` evidence.

**The brief said "eight commits"; there are 17 SHAs listed, and the cycle actually runs to 20+.** The table was written against pre-`729452d1` code. I weighed all of them plus the three after (`a0889c2b`, `5cdbc56c`, `4bcb3ca6`).

---

## V1.1 — Notification / logger core

**1. Claim (verbatim, verified).** `docs/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md:10-36`. The table's quote *"it's the first thing and it's too important also it's the core"* is at **line 36** — the last line of the `:10-36` range, accurate. Two things the table does not quote, both in range and both load-bearing: *"it can use different topics as different predefined log levels"*, and *"the temporal schedule can be used to notify in case the update related to backup did not come in time"* (line 34-36).

**2. What the code does now.**
- Rate limits are **enforced on both transports**, not only counted: `src/Teleframe/Notify/RateLimitPolicy.php:260` (Bot API `429` by exception code), `:283` → `retryAfterSeconds()` (`:319` reads the "retry after N" wording), `:100` `WIRE_PREFIXES = ['FLOOD_PREMIUM_WAIT_','FLOOD_WAIT_','SLOWMODE_WAIT_']`. The policy is constructed in the sender's ctor and **wraps every send**: `NotificationSender.php:97-105`, called at `:199` (`sendDocument`) and `:207` (`sendMessage`); outcome is on a `SendReceipt` (`:231`) and survives the throwing path (`:213-219`).
- The no-show half **recurs without Temporal at all**: `src/Laravel/StoreBackupServiceProvider.php:642` registers `teleframe:notify watch --check` on Laravel's own scheduler, hourly, gated by `masterEnabled()` — a key that `ab1961bc` fixed from read-and-discarded (`!(A||B) || !B` ≡ `!B`).
- `UserScopeTransport` exists and is a real `NotificationTransportContract` (`UserScopeTransport.php:99`), lazy (`scope()` `:143-176`, `resolved()` `:136`), fails closed (`peer()` refuses a peer with no `_` key, `:322`; refuses on no uploader, `:265`).

**3. Score: 93 → 96 (up 3).** The table's stated blocker — *"the MTProto user-scope sender and rate-limit enforcement are wave-3 items"* — is now code, not a deferral. Capped below 100 for the reason in §4.

**4. Strongest counter-argument (this is a real defect of the class the table names).** `UserScopeTransport` is **declared but unreachable in any shipped install.** `grep -rn "UserScopeTransport" src/` returns exactly one hit: its own `class` line. Nothing in `src/Laravel/NotifyServiceProvider.php` imports it; `src/Laravel/config/notify.php` has **no** `transport` / `peer` / `uploader` / `user_scope` key. The three seams it needs are all null-by-default and **none has a production implementor anywhere in `src/`**:
- `scopeResolver` — host-only;
- `peerResolver` — `grep -rln InputPeer src/` finds only `src/Schema/Generated/**`, `MirrorTableResolver.php` and `src/Laravel/Facades/Teleframe.php`. **No resolver ships**;
- `uploader` (`upload.saveFilePart`) — `grep -rln saveFilePart src/` finds only `TelegramVault.php`, `ChunkPlanner.php`, `UserScopeTransport.php` and generated/schema files. **No uploader ships** for this path.

Its entire evidence base is `tests/Notify/FakeUserScope.php` + `tests/Notify/UserScopeSenderTest.php`. So the headline of `237198e9` ("the MTProto user-scope sender") ships a class + a contract, and the docblock at `NotificationTransportContract.php:36-38` is careful to say the host binds it. That is *honest*, but it is also the exact shape the audit brief asks me to hunt: class exists, contract exists, tests construct it, capability unreachable out of the box. I verified the counter-defence holds though — the Bot API 429 shape **is** honoured (`RateLimitPolicy.php:260`), so the rate-limit claim is not a bot-path illusion.

**Note in the table's favour:** V1.1's own verbatim words are entirely bot-scoped (*"inside a channel using a bot … inside a supergroup managing by the bot"*). The MTProto user scope was the agents' own wave-3 addition, so the table was deducting for a bonus. It should not have been.

---

## V1.2 — Telegram as permanent backup storage

**1. Claim (verbatim, verified).** `:38-47`. The table's chunk figures are re-derivable and **correct**: `src/Teleframe/Store/ChunkPlanner.php:17-18` — `FREE_CAP = 524288*4000 = 2097152000` (1.953125 GiB, the default) and `PREMIUM_CAP = 524288*8000 = 4194304000` (3.90625 GiB, opt-in). Never 4 GiB, as claimed. Wired at `TeleframeServiceProvider.php:758-760`. Channel/group targets real, as the table's correction states.

**2. What the code does now.** The cold posture shipped *and became selectable*: `ReferencePolicy::COLD_REMOTE_AUTHORITATIVE` (`ReferencePolicy.php:70`), `PROOF_REMOTE_DOCUMENT` (`:74`), the remote seam `RemoteTierContract` (read-path questions: `manifestFor`/`mediaFor`/`listObjects`), the shipped impl `TelegramTier` (ctor-less — takes the channel as a **method argument**, `:70`, so `new TelegramTier` at `StoreService.php:100` dials nothing), and `StoreService` reads the posture from config at `TeleframeServiceProvider.php:747-750`. `trustsRemote()` and `reclaims()` stay separate predicates, so "trust the remote" can never imply "delete the local copy".

**3. Score: 84 → 88 (up 4).** The table's blocker was *"a cold copy still depends on the local index and the local file until the reclamation policy is switched"*. Both halves of that are now false as stated: it no longer depends on a local index (`PROOF_REMOTE_DOCUMENT`, no local row involved), **and** the policy is now switchable from config — which it was not when `f5628079` landed. `ab1961bc` W4 exists precisely for this: *"the cold-copy posture was unreachable from config."* The default stays `retain-local` (`teleframe.php:628`), which is a deliberate, documented decision, not a gap.

**4. Strongest counter-argument.** Two things.
- **A committed source docblock states the opposite of the code.** `ReferencePolicy.php:44-53` (at HEAD): *"`teleframe.tstore.reference_policy` / `TELEFRAME_REFERENCE_POLICY` by the Laravel provider, which is outside `src/Teleframe/` **and is therefore the remaining wiring gap**"*. The provider reads it at `TeleframeServiceProvider.php:748`. `8e2d1379` fixed *"two comments ab1961bc made false"* — this is a third one it did not find. A reader auditing V1.2 from the class that defines the posture is told the posture is unreachable.
- **`retain-local` is still the default, and the reclaim path is reachable from a facade, a scheduled command and a reclaim loop** (its own docblock says so, `:40-44`). So out of the box "delete it locally, it's still in Telegram" is still false. I do not think that should cost much — flipping it would be a package that unlinks a stranger's disk on install — but it means **88, not 96**.

---

## V1.3 — Laravel DB auto-dump + hash backup

**1. Claim (verbatim, verified).** `:49-60`. Table's citation `:49-60` correct.

**2. What the code does now.** Everything the table credited still ships: dump → sealed put → run ledger → heartbeat, `StoreService::publishByReference()`, the reclaim half. What changed: the schedule seam is no longer a wall. `TemporalClientResolver` (`TemporalClientResolver.php:88` `resolve()`) → `SdkTemporalScheduleClient` (a real `RecurringScheduleClient`, idempotent `getHandle()->describe()` upsert at `:157-165`, positive-cadence refusal at `:140-145`), wired in `StoreBackupServiceProvider.php:431-448`, default still `'null'` (`:404` region / `teleframe.php:579`).

**3. Score: 91 → 90 (down 1).** Nothing regressed. I am docking because **the table's implied remedy is now demonstrably wrong and the true blocker is larger than recorded.**

**4. Strongest counter-argument (the sharpest finding for this row).** The table says the gap is *"the recurring schedule is not armed — the dump runs when something runs it"*, blocker type **WORDING + a DECISION (bind a Temporal client)**. `729452d1` closed the "bind a client" half. What it did not do is arm anything that fires:

- `SdkTemporalScheduleClient.php:254` — `StartWorkflowAction::new($activity)->withTaskQueue($taskQueue)`. The workflow **type** is the raw artisan-style string.
- `BackupScheduleSpec.php:56` — that string is `'teleframe:tstore backup'`.
- `grep -rln "WorkerFactory|registerWorkflowTypes|addWorkflow|@WorkflowInterface|@ActivityInterface" src/` → **empty. Zero workers, zero workflow classes, zero activity classes in the package.**

So a host that flips `teleframe.tstore.schedules=temporal` and installs `temporal/sdk` now gets a real server-side schedule whose every tick starts a workflow type **nothing implements**. `TemporalSchedulePublisher::describe()` reports `"Recurring schedules are armed through ".RecurringScheduleClient::class` plus a count of what it armed (`:135-146`) — it never mentions the missing worker. `docs/store.md:64-85` and `docs/usage/integration.md:356` never mention it either. That is a *worse* silent outcome than the old refusal: previously the operator got a named `RuntimeException` telling them to bind a client; now they get "armed 1 recurring schedule" and an empty task queue. The old blocker was honest and loud; the replacement is quiet.

---

## V1.4 — mtproto-all

**1. Claim (verbatim, verified).** `:62-63`. The table's quote *"this app must be able to do whatever telegram activity needed using mtproto call both for user and bot"* is exact.

**2. What the code does now.** **Unchanged by any of the 17 commits** — none of them touch `src/Schema/`, `src/Core/Methods/`, or the TL registry. Reachability is still derived, not curated (`Methods.php:133` `isCallable`, `:161` `describe`).

**3. Score: 90 → 89 (down 1).** The capability is flat. The deduction is for the record, see §4 and §5.

**4. Strongest counter-argument — a committed source comment asserts the opposite of the code, on the exact gate that enforces it.** `src/Core/Methods/Methods.php:176-183`, at HEAD:

> *"an encodable signature. **36 catalogued methods have none** … **All 36 fail here, on the same gate `Client::assertEncodable()` applies before it dials.**"*

I derived it (`/tmp`, repo untouched, plain `WireSchemaCoverage` calls): **823 catalogued, 789 encodable, 34 not.** `invokeWithLayer` and `initConnection` are classified `envelope`, are `clientBuilt`, and **are** encodable — they do **not** fail `Client::assertEncodable()`. So the sentence is false by 2, on the gate it names. A second committed comment in the same file, `Methods.php:122-124`, carries the *other* wrong claim: *"34 catalogued entries (`communities.*`, `ephemeral.*`) do not have one"* — 34 is right, but that family list names 17 of 34, omitting `auth.*FirebasePnv*` (3) and `messages.*` (3) and the 9 non-client-built envelopes. This is the "**a `34` and a `communities.* + ephemeral.*`-only composition appeared in four places**" residue the table claims was cleaned: `Methods.php:124` is one of them and it is still there.

### 5. The V1.4 number, derived

**The table is wrong, and the correction replaced one false figure with another.** The table's V1.4 cell reads *"**36 catalogued entries cannot be serialized in any mode**"*.

| Figure | Derivation | Value |
|---|---|---|
| Catalogued mtproto methods | `methods-mtproto.json` | **823** |
| Not host-dialable by name | `WireSchemaCoverage::unsupported()` | **36** |
| — 23 absent from the layer-227 wire mirror | 9 `communities.*`, 8 `ephemeral.*`, 3 `auth.*FirebasePnv*`, 3 `messages.*` | 23 |
| — 11 generic request envelopes | `initConnection`, `invokeAfterMsg/Msgs`, `invokeWithApnsSecret/BusinessConnection/GooglePlayIntegrity/Layer/MessagesRange/ReCaptcha/Takeout`, `invokeWithoutUpdates` | 11 |
| — 2 handshake service requests | `req_pq`, `destroy_auth_key` | 2 |
| **Not serialisable at all** (`isEncodable()===false`) | `TLRegistry` mirror lookup | **34** |

The 23/11/2 composition in the table is **correct** — for the *dial* question. But the predicate attached to it is the *serialise* question, and those are different predicates, differing by exactly `initConnection` + `invokeWithLayer`, which the client hand-builds on every call and therefore **does** serialise. So:

- **"cannot be serialised in any mode" = 34.** The `34` the previous correction declared wrong is the **right** number for the sentence the table actually wrote.
- **"cannot be dialled by name" = 36.**

The repo itself already knows this, and says so in a file that is *currently untracked in another agent's worktree* — `tests/Schema/CatalogueBoundaryIsEnforcedTest.php:60-77`: *"There are TWO honest counts and they are not the same number: 36 … a HOST CANNOT DIAL BY NAME; 34 … NO SERIALISABLE SIGNATURE AT ALL. The difference is exactly `initConnection` and `invokeWithLayer` … Conflating the two is how '34 catalogued but unencodable' came to be read as the whole boundary."* That in-flight test also (a) pins `src/Core/Methods/Methods.php` as *required* to contain the false string `'36 catalogued methods have none'` (`:451`), and (b) keeps `KNOWN_PROSE_DISAGREEMENTS` alive for a known-false sentence in `docs/user-client.md:212`. And `PROSE_SOURCES` (`:185-192`) **does not include `docs/verbatim-goals.md`**, so the table's wrong sentence is unguarded by the very test written to stop this recurring.

**So the V1.4 blocker cell must be rewritten, not just re-scored.** Family composition: correct. Predicate: wrong. Figure attached to that predicate: wrong by 2.

---

## V1.5 — Telegram Passport

**1. Claim (verbatim, verified).** `:65-66`. Exact: *"it must be able to let laravel users login using it when one configures them"*.

**2. What the code does now.** The re-derived block's blocker **#3 is closed**. `SecureValueTraversal.php` ships (the §7 walk, fails closed on an unnameable type, refuses to pick a winner between disagreeing leaves), and it is **reachable from the login chain**: `EncryptedCredentials.php:205` — `PassportVerifiedClaims::fromSecureValues($action['values'] ?? null)` → `PassportVerifiedClaims.php:228-230` → `SecureValueTraversal::fromValues($values)->claims()`. So an MTProto-shaped response now yields the same claim object a Bot API one does, and a field-mode login on it resolves. Blocker **#1 is materially improved**: `tests/Passport/MtprotoPassportClaimsTest.php:22-30` builds every update from the **generated schema types** (`MessageActionSecureValuesSentMeData`, `SecureValueData`, `SecureDataData`, `SecurePlainEmailData`, `SecurePlainPhoneData`, `PeerUserData`, `SecureValueType*Data`), with the wire array written by a `toWire()` typed on those classes — so the invented-shape defect the repo shipped green before cannot recur here. The 2aecbc80 security fix is real: `SenderUserId.php:1-60` single-sources the sender coordinate, reads both spellings (`message.from.id` and `from_id` as a `Peer`), and **refuses a constructor-less Peer** rather than reading a bare key bag.

**3. Score: the table's `70` is superseded and must be replaced → 82 (up).** I am not carrying 70. I am also not going to 100: two of the re-derived block's three blockers are untouched.

**4. Strongest counter-argument.** Both surviving limits are real and are now honestly documented — which is why they cost score but not honesty:
- **No live run, ever.** `docs/usage/passport.md:87` — *"**Nothing has been run against the live Telegram API.** There is no live …"*. There is no `tests/Live`, and no opt-in flag that would fund one. The Bot API fixtures are spec-derived from `src/Schema/schema/sources/botapi-spec.json`; the MTProto ones are derived from generated types. Both are defences against *our own* misreading. Neither is evidence about Telegram.
- **The document surface is not implemented at all.** `docs/usage/passport.md:34-44`: the traversal *"REACHES `front_side`, `reverse_side`, `selfie`, `translation` and `files` and counts them, but it does not download them with `getFile`, does not decrypt them and does not validate them anywhere"*; *"the intake path still never performs the nested `SecureData.data` decryption"*. Also no `setPassportDataErrors` / `users.setSecureValueErrors`. For a *login* claim this is survivable (login needs the verified field, not the document), but a host reading "end-to-end KYC" will be misled, and the doc says so. The docblock `PassportVerifiedClaims.php:52-62` matches the code. Good.

---

## V1.6 — Bot/user app framework

**1. Claim (verbatim, verified).** `:68-77`. All three quotes are exact: *"if i want to connect my ai to read my telegram messages and answer them i should be able to"*, *"its supposed to have this concern to handle the telegram part for me"*, *"just give me a facade in codes"*.

**2. What the code does now.** The read/answer half and the facade are unchanged and real. The schedule half moved a great deal:
- The seam has a **production implementor** (it had only anonymous classes in tests): `TemporalClientResolver` + `SdkTemporalScheduleClient` + provider wiring at `AppServiceProvider.php:223-262`.
- **A genuine data-loss defect was found and fixed.** `a8b63957`: `AppCallSpec::callId()` returned `'app-call-'.$call->name` and never used `$app->name`; two apps each declaring `status-ping` produced the same id. Combined with `AppRuntime::calls()`'s `+=` merge (`:106`, `:227`) app B's call was **deleted entirely**; had it survived, the upsert would have **rewritten app A's cadence in place**. Now `app-call-{app}-{call}-{12-hex sha256(app.NUL.call)}` (`AppCallSpec.php:36`, `DIGEST_LENGTH = 12` at `:40`) — the digest because a join is not injective (`app="a-b",call="c"` vs `app="a",call="b-c"`). `tests/App/AppCallSpecTest.php:71` used to *assert the collision on purpose*.
- A **config lie** was removed: `NullSchedulePublisher::describe()` told every operator to set `teleframe.tstore.schedules=temporal` — a key `TeleframeServiceProvider` does read, but not the one the app/backup seams read. `tests/Store/SchedulePublisherDescriptionTest.php` now extracts every `teleframe.*` token from that prose and fails unless a real `get('…')` reader exists in `src/Laravel/`.
- **Env-shaped test branches eliminated** (see the two answers).

**3. Score: 90 → 88 (down 2).** The respond half and the facade are genuinely done. The schedule half is **not**, and the recorded reason is now wrong in a way that flatters it.

**4. Strongest counter-argument.** The table's blocker was *"an app's scheduled call cannot recur without a host-bound `TemporalScheduleClient`"*, blocker type **CODE (the package ships no schedule driver)**. That blocker is **gone**: the package ships the driver. But look at what the driver does with the schedule, at `SdkTemporalScheduleClient.php:254` — `StartWorkflowAction::new($activity)` — where `$activity` is `AppCallSpec.php:56`'s **`'telegram.app.run-call '.$app->name.' '.$call->name`**: a space-separated artisan-style string used as a **Temporal workflow type**. `grep -rln "WorkerFactory|registerWorkflowTypes|addWorkflow|@WorkflowInterface|@ActivityInterface" src/` returns **nothing**. There is no worker, no workflow class, no activity class, and nothing in `src/` that could serve that type.

So the honest state of *"respond to updates **AND** schedule Telegram calls"* is: **the second half moved from "you must bind a client" to "the client arms a schedule that fires into nothing."** The old failure was a named `RuntimeException` at resolve time — loud. The new one is a green `install()` returning `"armed telegram.app.run-call status-ping recurring every 900s (schedule app-call-…, default@127.0.0.1:7233)"` for a workflow no worker implements. `TemporalSchedulePublisher::armedStatus()` reports the count as a success. **Nothing in `docs/` or the `describe()` text discloses the missing worker.** That is worth 2 points down, not up — a score that credits a hollow arming is exactly the false record this project keeps paying to remove.

**Secondary finding, smaller:** `AppRuntime::calls()` and `installCalls()` still merge with `+=` (`:106`, `:227`). It is now safe *only* because the ids are unique per `(app, call)`; the merge itself would silently drop again for any future id collision. Correct as of today, latent.

---

## The two answers

### Is the Version One definition of done met?

> *"each of V1.1-V1.6 is scored against the code by evidence, not by intent; anything partial says so; and **the package installs and boots in a fresh Laravel app**."*

**Clause 1 (scored by evidence): no.** Four of six cells state a blocker that is stale or false (V1.1 deferral now shipped; V1.2 "unreachable from config" no longer; V1.3/V1.6 "bind a Temporal client" no longer sufficient; V1.4's figure attached to the wrong predicate). One cell (`V1.5 | 70`) is a superseded number left in the table with no replacement beside it. `TestSuiteRegistrationTest` proves this repo can police a number in prose; the V1 table itself is not in `PROSE_SOURCES`, so nothing polices it.

**Clause 2 (partials say so): yes, genuinely.** The docs are unusually good here — `docs/usage/passport.md:34-44` and `:87`, `docs/store.md:64-85`, `SdkTemporalScheduleClient.php:59-62` (*"NOT PROVEN: nothing here has been run against a LIVE Temporal server"*), `UserScopeTransport.php:88-95` all state the limit rather than the claim. **This clause is the strongest thing in the table and it is fully met.**

**Clause 3 (installs and boots in a fresh Laravel app): MET — but 14 commits stale, and not currently re-proven.**

- Job `host-install` **id 408**, pipeline **#208**, sha **`164883cb`** — `success`, 72.6s. I read the trace. It does build a real throwaway host: `composer create-project laravel/laravel` → `composer update` (installs Laravel + this package as a path repo, runs `package:discover`) → `php artisan migrate --force`, then asserts 6/6 providers auto-discovered, every provider class exists in `src/`, 6/6 facade aliases in `composer.json`, every `vendor:publish` tag lands its config, the host still boots with published config, `teleframe:doctor` terminates and fails loudly non-interactive, `php artisan list` carries every command, and all six facades resolve/callable/**throw on first real transport use**. Final line: `RESULT: PASS — the package installs and boots in a fresh Laravel host.`
- **Is a passing job the same claim?** *For the narrow claim, yes* — it is literally `laravel/laravel` from Packagist with this package required, so "installs and boots in a fresh Laravel app" is not being proxied. It is **weaker** in ways the job itself enumerates and I confirm are not hedges but real boundaries: no live Telegram (no session/token/auth key anywhere), **sqlite only** so MySQL/Postgres onboarding is unproven, no queue worker end-to-end (Notify is asserted at the call boundary), no Redis, no second host, no npm/build or dashboard views beyond config publish, and it is **network-dependent** — exit 3 means "no network", never "pass". It also lists 8 integrator-friction steps the package does *not* do for you, including *"there is no umbrella tag, so a host that publishes only the first is missing four configs."*
- **The staleness is the problem.** `164883cb` is **14 commits behind HEAD**. Since then, `ab1961bc` alone rewrote **127 lines of `teleframe.php` + 125 of `store-backup.php` + 88 of the provider** — precisely the config-onboarding surface this job exists to test. **`host-install` has never run on `a8b63957`, `5509458c`, `237198e9`, `f5628079`, `068a8829`, `2aecbc80`, `bf5db48c`, `ab1961bc`, `8e2d1379`, `dc5424d9`, `7312eda7`, `a0889c2b`, `5cdbc56c`, `4bcb3ca6`.** On pipeline #223 (HEAD) the job is id **456, state `created`** — not started.

**Honest statement of the gate landscape, since it bounds every score above:**

| commit | pipeline | outcome |
|---|---|---|
| `164883cb` | #208 | **fully green — the last green pipeline in this run** |
| `97413884` | #206 | failed |
| `5cdbc56c` | #216 | `verify:8.4` **failed** (1 flake: `RestorerTest::test_tampered_chunk_fails_decryption` — the corrupter was a no-op 1 time in 256, fixed by `a0889c2b`); `verify:8.3` **success** (289s) |
| `4bcb3ca6` (HEAD) | #223 | `credential-guard` **success**; `verify:8.3` **running**; `verify:8.4` pending; `regen`/`host-install`/`pg` `created` |

So: **12 of the 17 SHAs in this brief have never been on a green pipeline**, and `phpunit` + `phpstan` + `standalone-smoke` + `host-install` + `pg` are **all unproven at HEAD**. `pipeline #223` did not have a runner on `host-install` at the time I checked, so per the gate rule that is *pending*, not passing. **Every score increase in this report rests on source reading, not on a green gate.**

### The single highest-pain unblocked gap

**There is no Temporal worker, workflow or activity anywhere in this package, and every armed schedule in the package now fires a workflow type that nothing implements.**

Evidence, all at HEAD:
- `src/Teleframe/Store/Schedules/SdkTemporalScheduleClient.php:254` — `StartWorkflowAction::new($activity)->withTaskQueue($taskQueue)`. The workflow type is the raw string `$activity`.
- The three producers that name those strings: `src/Teleframe/App/AppCallSpec.php:56` → `'telegram.app.run-call {app} {call}'`; `src/Teleframe/Store/Backup/BackupScheduleSpec.php:56` → `'teleframe:tstore backup'` and `:62` → `'teleclient.notify.check-no-show'`; `src/Teleframe/Notify/NotifyCommand.php:230` → `'teleframe.notify.check-no-show'`.
- `grep -rln "WorkerFactory|registerWorkflowTypes|addWorkflow|@WorkflowInterface|@ActivityInterface" src/` → **zero files**. Nor is there a `WorkerFactory`, a `temporal/worker` bootstrap, a `#[WorkflowInterface]`, or any `bin/teleframe-worker`-style entry point.
- The success text lies by omission: `TemporalSchedulePublisher.php:105-113` returns `"armed %s recurring every %ds (schedule %s, %s@%s)"`; `:135-146` `describe()` reports the armed count and explicitly says only *"This is not a query of the Temporal server"*, never that no worker exists.
- No doc discloses it. `docs/usage/integration.md:356` says *"for a recurring app call, silently disabling the schedule while the host believes it is armed is the worst available failure"* — which is the exact failure `729452d1` traded for a different one. `docs/store.md:64-85` says nothing. `CHANGELOG.md` `729452d1` says *"with the SDK installed, `temporal` arms a recurring client with no host code"* — true about the client, silent about the worker.

**Why this and not something else:** it is the one gap that is **code, not a decision** (the owner already chose Temporal, twice, in their own words); it silently degrades **three** capabilities at once (V1.3's recurring dump, V1.6's recurring app call, V1.1's temporal no-show check); it is **reachable today** by a single config key a host will reasonably set, so the false-success is live; and the cheapest honest fix is small and non-destructive — either (a) make `install()` refuse unless a host also binds a workflow/worker handle, or (b) make `describe()` and the armed-status line say *"armed on the server; no worker in this package serves the workflow type `<x>`, so every tick will fail until you bind one"*, and register the three type names behind a `#[WorkflowInterface]` on a `bin/teleframe-worker` entry so the string stops being a fiction.

---

## Verdict

**The Version One table is currently NOT honest.** Four of six blocker cells describe a codebase that no longer exists, the V1.5 cell carries a superseded number with no replacement, and the V1.4 cell attaches the correct family composition to the wrong predicate — so the `36` is a *dial* figure described as a *serialisation* figure, while the `34` the previous correction called wrong is the number that sentence actually wants.
