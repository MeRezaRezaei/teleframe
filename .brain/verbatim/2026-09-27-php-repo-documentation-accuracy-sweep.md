READ-ONLY VERIFICATION TASK in the PHP repo at /home/me/Documents/projects/teleframe (branch `main`).

HARD RULES (violating these fails the task):
- Do NOT modify, create, or delete ANY file. Do NOT run any git command that writes. `git show`, `git diff`, `git log`, grep, and file reads are fine.
- Do NOT run the full test suite, `vendor/bin/phpunit`, or `composer verify`. Another agent is working in this tree right now, so a test run would report THEIR in-flight changes, not the code under review. Reason from source only.
- Every bash command must be bounded: `timeout -k 5 <secs> <cmd>`.
- You MAY spawn your own subagents if the work splits further (depth limit 5); they inherit all these rules.

CONTEXT: Eleven commits landed claiming to close specific defects. Your slice is ONE commit, a DOCUMENTATION-ACCURACY SWEEP. Another agent is handling the other commits; you handle whether the prose still matches the code.

=== COMMIT 791d6bcd ===
`fix(schema): there are two honest boundary counts, and the prose had them swapped`

The claim is that a V1.4 ledger cell read "36 catalogued entries cannot be serialized in any mode", which attaches a DIAL figure to a SERIALISATION predicate and is wrong for 2 of the 36. Two honest counts:
  * **36** catalogued methods a HOST CANNOT DIAL BY NAME (`MethodRegistry::unsupportedMethods()`), composed of: 23 absent from the layer-227 wire mirror (9 `communities.*`, 8 `ephemeral.*`, 3 `auth.*FirebasePnv*`, 3 `messages.*`), 11 generic request envelopes the client hand-builds, 2 handshake service requests.
  * **34** catalogued methods that cannot be SERIALISED at all (`Methods::isCallable()`, `Client::assertEncodable()`).
  * The delta is exactly `invokeWithLayer` and `initConnection` — real constructors the client hand-builds on every call, so they serialise fine, while a host still cannot dial them by name.
The commit also corrected a THIRD count: `docs/user-client.md:127` said "974 of them callable (789 mtproto)", which was `823 − 34` — the encodable question labelled "callable". The set a host is told to gate on returns 787 + 185 = 972.
Files changed: `docs/user-client.md`, `src/Core/Methods/Methods.php` (49 lines), new `tests/Schema/CatalogueBoundaryIsEnforcedTest.php` (734 lines) + `tests/Schema/Support/EncodableBoundary.php` (277 lines).

=== YOUR TASK: DOCUMENTATION ACCURACY SWEEP ===

Sweep `docs/`, `CHANGELOG.md`, and the DOCBLOCKS of the files these eleven commits touched, for STATEMENTS THE CODE NOW FALSIFIES. The eleven commits and the files they touched are:

  cab000e9 — src/Teleframe/Backup/TelegramVault.php; tests/Backup/TelegramVaultUploadKeyTest.php
  442be577 — src/Teleframe/Store/TelegramStoreChannel.php; tests/Support/FakeStoreApi.php
  d88e970c — src/Teleframe/Notify/UserScopeTransport.php
  eb623778 — src/Teleframe/Store/{ReclaimOutcome,ReferencePolicy,RemoteTierContract,StoreService,TelegramTier}.php
  4190089a — src/Laravel/NotifyServiceProvider.php; src/Laravel/config/notify.php; src/Teleframe/Notify/{DialogPeerResolver,LazyUserScope,MtProtoDocumentUploader}.php
  791d6bcd — src/Core/Methods/Methods.php; docs/user-client.md
  8e6b8c9e — src/Laravel/Console/TstoreCommand.php; src/Teleframe/Store/Schedules/{NullSchedulePublisher,StoreMaintenanceScheduleSpec}.php
  2350ff61 — CHANGELOG.md; bin/standalone-smoke.php; bin/teleframe-worker; src/Teleframe/Store/Schedules/TemporalSchedulePublisher.php; src/Teleframe/Store/Schedules/Worker/*.php
  9c44f927 — bin/standalone-smoke.php; src/Teleframe/Store/Schedules/Worker/{StorePruneActivity,StorePruneWorkflow,StoreSyncActivity,StoreSyncWorkflow,TemporalWorker,WorkflowTypeCatalog}.php
  c536d77b — bin/teleframe-worker; src/Teleframe/Store/Schedules/Worker/{LaravelWorkerBindings,StoreSyncActivity,TemporalWorker}.php
  89262667 — bin/standalone-smoke.php; tests/Standalone/PlainPhpLoadTest.php

SPECIFIC THINGS TO CHECK FIRST (these are the highest-probability findings, hunt them before doing a general sweep):

A. THE THREE SCHEMA COUNTS. `docs/user-client.md` around lines 127 and 212, and `src/Core/Methods/Methods.php` around line 191. Do the numbers in the CURRENT docs match the counts the current code produces? Is the `823` total, the `787 + 185 = 972` gate set, and the `34`/`36` split all stated consistently everywhere they appear? Grep the whole repo (docs/, CHANGELOG.md, src/, README, AGENTS.md) for the numbers 36, 34, 823, 974, 972, 789, 787, 185 in a schema-count context and report every occurrence with file:line and whether it is consistent. A number in a doc that no longer matches the code is the finding.

B. STALE SCHEDULER/ARMING PROSE. Commit 8e6b8c9e's own message says an earlier `docs/store.md` sentence — "It builds a describable publisher, not an armed job. Nothing calls install() on this seam." — became false. A follow-up commit a1d66042 claims to fix "four more statements" in docs/store.md and docs/usage/integration.md. Verify those are actually fixed now, and hunt for any REMAINING prose that still describes schedules as describe-only, un-armed, or as having no worker, or conversely prose that overstates the worker's coverage. Check docs/store.md, docs/usage/integration.md, and anywhere schedules/Temporal/worker/cron is discussed.

C. STALE NOTIFY PROSE. Check whether docs still describe the MTProto/user-scope sender as unreachable, as a host-only seam, or as existing without a config key. Check docs for `teleframe.notify.transport`, `UserScopeTransport`, `user_scope`, and the forum-topic / `message_thread_id` behaviour — does any doc still describe the OLD (broken) topic behaviour, or fail to mention that topic routing now actually works?

D. STALE RECLAIM/COLD-COPY PROSE. `src/Teleframe/Store/TelegramTier.php` around line 42 previously claimed "a local row is not attacker-writable" — the commit says that was true for `tf_store_objects` and FALSE for `tf_store_media`, and that the docblock is now corrected. Verify the correction is actually in place. Then check docs/store.md and CHANGELOG.md for any prose about reclaim durability that is now wrong — especially prose that describes the proof as being about the DOCUMENT or the REFERENCE rather than the BYTES, or that omits the acknowledged TOCTOU narrowing, or that overstates the guarantee. A doc claiming "reclaim is content-verified" with no mention that a swap inside the deleter is not closable is a finding.

E. STALE BACKUP/STORE UPLOAD PROSE. Check for prose describing the >10MB backup path, the store channel's publish path, or multipart uploads that the wire defects contradicted.

F. CHANGELOG.md ACCURACY. `2350ff61` added 54 lines to CHANGELOG.md describing the worker and the disclosure. Then 9c44f927, c536d77b, 89262667 changed the worker again. Does the CHANGELOG still describe the worker correctly (the served types, the arming, the `--buckets` rule, the disclosure), or does it now contain a statement falsified by the LATER commits? Also: is the backup/store/notify/schema work from cab000e9, 442be577, d88e970c, eb623778, 4190089a, 791d6bcd recorded in the CHANGELOG at all, and if so is it accurate?

G. `docs/verbatim*` IS A BYTE-FROZEN ARCHIVE — READ IT, NEVER WRITE IT, NEVER "FIX" IT. You may read it to check whether a statement there is now false, but note that by project rule it is deliberately frozen and is NOT a documentation defect to correct. If you find something there, report it as informational only, explicitly marked as frozen-archive-by-design.

REPORT BACK as a LIST OF STALE DOCUMENTATION, each entry:
  - file:line
  - the quoted statement (verbatim from the file)
  - what in the code falsifies it (file:line of the contradicting code)
  - severity: HIGH (a doc tells an operator to do the wrong thing / states a security or capability guarantee that does not exist) / MEDIUM (a real factual inconsistency) / LOW (informational)
  - what must change

Then a short section: "WHAT I CHECKED AND FOUND CLEAN" listing the areas you swept that were accurate, so the coverage is auditable.

Be specific and proportionate. A MEDIUM finding must be a REAL inconsistency — a doc saying a number, a capability, a guarantee, or a default that the code contradicts. A stylistic preference, a wording nit, or a missing-but-obvious detail is NOT a MEDIUM finding; do not manufacture findings to look thorough. If the docs are accurate, say so briefly. Reason from source; do not run the test suite.

I'll start by orienting on the commits and the specific high-probability targets.

Let me get ground truth on the counts and dispatch parallel sweeps for the other areas.

Counts confirmed from source. Now dispatching parallel subagents for the other areas while I own A.

Now I'll take slice A (schema counts) and F (CHANGELOG) myself.

Now let me verify the counts empirically from the code and check CHANGELOG claims.

Let me independently derive the counts from the artefacts.

36 confirmed. Now the serialisation count (34) and the 787/185 gate set.

972 = 787 + 185 confirmed. Now the 34 serialisation count.

All slice-A numbers verified against code. Now checking CHANGELOG for the same claim.

Found something. Let me check the anchor test expectations closely.

Found a real gap. Let me verify precisely.

Slice A and F are complete. Let me collect the subagents.

While those run, let me verify a few remaining cross-cutting items myself.

This is important — let me check the reclaim prose against the actual code.

CHANGELOG.md:432-433 is a real finding — the old reference-shaped claim. Let me confirm the store.md coverage.

Slice D confirmed independently. Let me collect the subagents.

Found a likely stale scheduler row in the store.md CLI table. Let me verify against the code.

Confirmed — a genuine stale doc row. Let me pin the exact lines.

HIGH finding confirmed. Let me collect the subagents.

The `transport` key is missing from integration.md's notify table. Let me confirm.

docs/store.md:70-75 is itself now partially stale ("Nothing else calls `install()` on this seam"). Let me verify and collect agents.

Confirmed. Now collecting the remaining agents.
