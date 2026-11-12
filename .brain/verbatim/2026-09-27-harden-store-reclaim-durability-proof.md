Autonomous slice in the PHP repo /home/me/Documents/projects/teleframe (branch `main`; other agents work in the SAME worktree concurrently). Read AGENTS.md first and obey it: zero `preg_*` in `src/`, never hand-edit GENERATED artifacts, modules stay plain-PHP constructible, one test class per file.

## GATE DISCIPLINE — the user's standing rule, do not break it
**The long test runs go to GitLab CI. NEVER run the full `vendor/bin/phpunit` or `composer verify` locally.** Push with `git push gitlab main`; a red pipeline is a later-cycle to-do, not a stop. Locally: `php -l`, phpstan on your paths, SHORT focused suites. Do NOT commit. Do NOT push.

## THE DEFECT — reclaim can delete a host's file against the WRONG proof
You own EXACTLY: `src/Teleframe/Store/` (all of it), and test files under `tests/Store/` — you MAY edit existing ones now, including `ColdCopy*.php`, `StoreService*Test.php`, `ReclaimDurabilityAttackTest.php`.
DO NOT touch `src/Laravel/` (except READ), `src/Teleframe/Store/Schedules/` unless a seam genuinely requires it, `src/Teleframe/Passport/`, `src/Teleframe/Notify/`, `src/Schema/`, `docs/`, `CHANGELOG.md`, `docs/verbatim*`, `phpunit.xml.dist`, `bin/`.

**Root cause, established by an independent attack pass:** *the durability proof is REFERENCE-SHAPED, not CONTENT-SHAPED.* `content_sha256` is written as `null` at `StoreService.php:447` and `:690` and **never read anywhere in the class**. The proof is `file_reference` non-empty + `doc_id > 0` (`:607-621`) — "document 777 is addressable", NOT "these bytes are document 777".

### The five FAIL-OPEN cases, with the file:line to fix
1. **A DIFFERENT HASH than the file being deleted.** The row declares a sha256, the local file holds unrelated bytes, and the delete proceeds — there is no hash in the proof at all.
2. **A STALE REMOTE.** `StoreService.php:588-591`: `findMedia()` short-circuits `remoteMediaRow()`. After one cold resolve caches the row, revoking the document and reclaiming a *different* file succeeds with **zero wire calls**, while `durabilityProof()` advertises `PROOF_REMOTE_DOCUMENT`. A proof that never re-consults the remote is a cached belief, not a proof.
3. **AN ATTACKER-AUTHORED ROW.** `archiveMessageMedia` (`:655-695`) writes `tf_store_media` straight from a live update. A stranger's document in a declared data channel authors a row, and the host's file is freed against it. So the claim at `TelegramTier.php:42` — "a local row wins *because a chat message is attacker-writable*" — is **true for `tf_store_objects` and FALSE for `tf_store_media`**. The provenance asymmetry is the bug.
4. **TOCTOU** — proof, then injected deleter. The agent recorded this as structurally unclosable at this seam: the strongest in-place guard (hash on entry, re-hash before unlink) stayed GREEN, because the swap happens *inside* the deleter, the last call. **A guard must live in the injected deleter.** Solve it where it can actually be solved, and if it genuinely cannot be, say so and put the limit in the docblock rather than pretending.
5. **Caller-supplied `$expect` row** (`:580`) is used verbatim with no lookup and no wire. Decide whether that is a legitimate caller assertion (in which case document the trust it requires) or a hole.

## The goal
**Every one of these must fail CLOSED**, because a fail-open here DELETES a HOST'S DATA. Concretely:
- Make the proof CONTENT-shaped: hash the local bytes and verify them against the row before any delete. `content_sha256` exists as a column that is written `null` — use it, or explain in the docblock why content-addressing is impossible here.
- The reclaim path must RE-CONSULT the remote for the specific object it is about to delete, not reuse a cached row. A cache hit is a performance fact, never a durability proof.
- Close the provenance asymmetry: a media row authored by a live update must not, by itself, authorise deleting a local file. Distinguish "row this package wrote about our own object" from "row a message claimed".
- **Preserve every property that already works.** The agent confirmed 9 guards already fail closed — a foreign MANIFEST, a document that cannot address Telegram (`access_hash` 0, empty ref, `doc_id` 0), no proof, empty `file_reference`, bad `doc_id`, dry run, no deleter, and "deleter says still there". Those MUST keep passing. Do not regress the `retain-local` default ruling, the public bind keys, or the hash/manifest trust checks.
- **Note the wire-cost tradeoff and state it.** Re-consulting the remote and hashing bytes cost time. That is the right trade against deleting a stranger's file, but say so explicitly rather than hiding it.

## Definition of done (run these, report the output)
1. `php -l` clean on everything you touch.
2. `vendor/bin/phpunit tests/Store/ tests/Laravel/` green (focused, allowed — not the full suite). `ReclaimDurabilityAttackTest` should be **green with each of the five now closed**; its docblock already frames the fail-opens as characterizations, so update that framing honestly.
3. `vendor/bin/phpstan analyse --level=5 src/Teleframe/Store/` → `[OK] No errors`.
4. `grep -rn 'preg_' src/Teleframe/Store/` → no NEW hits (one pre-existing prose hit in `Backup/PeerTarget.php:32`).
5. `php bin/standalone-smoke.php` exits 0.
6. **Falsify EVERY fix and report the counts**: for each of the five, restore the old behaviour and confirm the corresponding test goes RED. A guard you have not watched fail is a guess. The agent also found that a colliding `if ($fetched === null)` anchor and PHPUnit's `test_LIMIT_` → `test_limi_t_` name normalisation both made its tripwires falsely GREEN — check your own tripwires actually match something.
7. State which of the five you closed, which you could only narrow, and which you could not close — with the reason. An honest "four closed, the fifth needs an injected-deleter contract change that is a separate goal, here is the file:line" is a better outcome than five claimed.

Report concisely: per-case verdict and fix, the trust model you settled on, the wire-cost statement, falsification counts, gate output, and everything left.

I'll start by reading AGENTS.md and the relevant source.

Now let me read the supporting classes and the attack test in parallel.

Now let me check the blast radius of the reclaim contract across tests.

Now let me verify a few mechanics before designing the fix.

Now let me check the remaining reclaim call sites in tests.

Design settled pending a mechanics check. Let me verify the download path and the fake.

Design settled. Let me implement the source changes.

Now the remote tier — the fresh, content-shaped consult:

Now the core rewrite — `StoreService::reclaimLocal`:

Now the rewrite:

Now the helpers and the new reason token:

Now the `archiveMessageMedia` docblock — the provenance asymmetry:

PHPStan models `hash_file()` as never-false. Let me use an explicit stream, which is also cleaner:

Source is green. Now let me fan out the disjoint test-file updates in parallel while I take the security-critical attack test myself.

Now the security-critical file — the attack test. This is mine:

Three of my own tripwires are wrong. Let me fix them — each is a real signal, not noise:

All 22 green. Now the falsification pass — I'll restore the **real** pre-fix `reclaimLocal` from git and watch each case go red:

All five cases red under the real pre-fix code. Now per-guard surgical falsification:

All five guards individually falsified. Now the remaining gates while the agents work:

The wiring agent found a real overclaim in my own docblock. Let me correct it:

The agent found a real regression I introduced. Let me check the last agent's status before touching shared state:

All four agents are done. Now let me fix the regression the agents found — the idempotent replay:

Now update the tests that assert the overloaded token, and the policy docblock on `drop-local-after-index` reachability:

Now the operator-facing policy docblock, which the agents correctly flagged as misleading:

Green. Now re-verify the falsification still holds after the last round of src changes:

All five guards falsified across the whole suite. Final gate sweep:

All gates green. Here is the report.

## Per-case verdict

| # | Case | Verdict | Fix |
|---|---|---|---|
| 1 | Different hash than the file being deleted | **CLOSED** | `reclaimLocal` now hashes `$path` (streamed) and compares it to the sha256 of the document **Telegram actually holds**, derived here from a fresh download. `content_sha256` is read, cross-checked, and a conflict is its own refusal token. |
| 2 | Stale remote (`findMedia()` short-circuit) | **CLOSED** | `findMedia()` is no longer a proof. Under the cold posture the tier is asked about *that exact msg id, on that call*, via the new `RemoteTierContract::durableMediaFor()`. Absent → `remote-document-gone`; identity differs from the cached row → `reference-drift`. The cache is still written back — as a performance fact, read by no proof. |
| 3 | Attacker-authored row | **CLOSED** | Two independent mechanisms. (a) `content_sha256` is `null` in every message-authored row and *cannot* be otherwise (the writer never saw the bytes) → `no-content-proof`. (b) Even a genuinely live, addressable stranger document fails the content comparison → `content-mismatch`. `TelegramTier`'s docblock claim that "a local row is not attacker-writable" is corrected — it was true for `tf_store_objects`, false for `tf_store_media`. |
| 4 | TOCTOU | **NARROWED, not closed** | Local swap before the deleter: **closed** (hash after the slow remote walk, re-hash immediately pre-unlink; a swap inside the history walk is caught). Swap **inside** the deleter: unclosable here — the deleter is the last call. Closed *at the seam*: the verified hash is now passed to the deleter as a third argument; a deleter that re-verifies closes the last hop, proven by a test. |
| 5 | Caller-supplied `$expect` row | **CLOSED** | Decided: a bare row is a claim about *bytes*, not about an *object*. `bucket` + `msg_id` are now required (`InvalidArgumentException`), and `doc_id`/`file_reference` in `$expect` are ignored — the store resolves the row. |

Also closed while in there: a row with `access_hash === 0` is now refused locally (`invalid-access-hash`), matching a rule that previously existed only on the remote path.

## Trust model settled

Reclaim is now a **conjunction, every clause checked by the store**: (a) `$expect` *names* an object; (b) the **resolved** row — never the caller's copy — is addressable (`file_reference`, `doc_id`, `access_hash`); (c) freshness — the authority is re-asked this call, a cache never substitutes; (d) content — the bytes at `$path` hash to the bytes Telegram holds. Clause (d) is the provenance fix: a stranger can *nominate* a message id but cannot make the host's bytes match their document.

The irreducible trust, stated: **the host's `(bucket, msg_id)` is a caller claim about identity**; everything after it is verified. `drop-local-after-index` additionally takes its hash from the row or the caller, since it never touches the wire — documented in `ReferencePolicy`, including the honest caveat that no shipped writer populates a local `content_sha256`, so that posture currently refuses everything. `cold-remote-authoritative` needs nothing from the caller.

## Wire cost — stated, not hidden

A cold reclaim now pays **one bounded history walk + one full document download + one streamed local hash** it did not pay before. A dry run pays it too — the dry run is now the *most* expensive branch, not the cheapest, because a dry run that skipped the proof would answer "dry-run" for a file it never checked. That is a real latency regression, paid on purpose: the alternative is a cheaper delete that removes a stranger's file.

## Falsification

Spliced the **real pre-fix `reclaimLocal`** from `HEAD` into the working tree: **10 of 22** attack tests red (9 failures + 1 `ArgumentCountError` proving the deleter contract did not exist), covering all five cases. Then per-guard surgical mutations across the whole `tests/Store` suite:

| Mutation | Red |
|---|---|
| content comparison removed | **6** |
| freshness re-consult removed (cached row wins) | **3** |
| `(bucket,msg_id)` requirement removed | **4** |
| `access_hash` check removed | **2** |
| `no-content-proof` refusal removed | **2** |

**17 distinct tests**, each watched fail, none falsely green. `REASON_CONTENT_CHANGED` (the pre-unlink re-hash) is the one guard I could **not** falsify — there is no seam between the two hashes, so no test can mutate the file in that window. Labelled as untested, not as a guard.

## Gates

```
php -l           10/10 clean
tests/Store/ + tests/Laravel/   OK 859 tests, 3364 assertions, 2 skipped
phpstan level 5 src/Teleframe/Store/   [OK] No errors
grep -rn 'preg_' src/Teleframe/Store/  1 hit, pre-existing prose (Backup/PeerTarget.php:32)
php bin/standalone-smoke.php     exit 0
```
Work fanned out to 4 parallel agents on disjoint files (I kept the security-critical attack test). No commit, no push.

## Left undone

1. **Memory, unfixed:** `fetchDocument()` buffers the whole remote object — reclaiming a 2 GB file transiently holds 2 GB. No size ceiling; documented at `StoreService.php` rather than arbitrarily capped, because a cap would refuse exactly the large files the feature exists for. Streaming it is a change to `TelegramStoreChannel`'s fetch contract — separate goal.
2. **TOCTOU inside the deleter** — needs the deleter to adopt the third-argument contract. Opt-in; nothing enforces it.
3. **`drop-local-after-index` is currently inert** — no writer populates a local `content_sha256`. Documented in `ReferencePolicy::dropLocalAfterIndex()`; needs either a trusted writer or an operator-side hash.
4. **`REASON_NO_CONTENT_PROOF` is dead code under the cold posture** (the download always supplies a hash) — kept because the local posture needs it.
5. **Two overclaims a subagent caught in my own docblock and I corrected:** the re-hash closes *local* swaps only (a remote swap is a liveness limit, not a data-loss one), and a dry run is not the cheap branch.
6. **`publishByReference` still trusts cached rows** (`:486-489`) — same pattern, not a delete, out of scope, untouched.
7. No CI push (per your instruction).
