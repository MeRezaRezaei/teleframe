You are a SCOPED RE-REVIEWER for FIX ROUND 1/5 on Task 2.1 of the NF5 mirror-correctness plan, repo /home/me/Documents/projects/teleframe. Verdict each finding ADDRESSED or NOT ADDRESSED, and flag NEW breakage introduced by THIS fix diff only. Do not wander into untouched code and do not re-litigate anything already closed.

Your three inputs:
1. Brief: /home/me/Documents/projects/teleframe/.superpowers/sdd/2026-10-02-nf5-mirror-correctness/task-2.1-brief.md
2. Implementer report — read the "Task 2.1 — ROUND 1 FIX" section at the end: /home/me/Documents/projects/teleframe/.superpowers/sdd/2026-10-02-nf5-mirror-correctness/task-2.1-report.md
3. The fix diff ONLY (1 commit, 1876cdbd..77387935): /home/me/Documents/projects/teleframe/.superpowers/sdd/2026-10-02-nf5-mirror-correctness/review-1876cdbd..77387935.diff

## The findings that were open

**Critical 1** — the `tf_stars_subscriptions` `"scoped_by"` catalog edit was a NEWLY INTRODUCED regression: running the real decomposer+writer against the shipped migration made all four children emit `column 'peer_type' is not in the shipped DDL — field not modelled, skipped`, where the base commit yielded `UNMAPPED: []`. Since Task 1.2 made `unmappedClues` fail the run, this broke `teleframe:ingest:gate` for any account with a `payments.starsStatus`. Required: revert the catalog edit, defer to Task 2.2, and add a test that would have caught it (a `payments.starsStatus` write asserting `unmappedClues === []`).

**Important 2** — `"scoped_by": []` silently silenced the scope gate: a peer-scoped entry with `scoped_by: []` loaded and resolved to a bare `["id"]`, the exact defect the task exists to end, entered through the NEW field. Required: throw `'scoped_by must name at least one column'`, mirroring the existing check.

**Important 3** — the comment "With `scoped_by` set, rule 5 below is unreachable" was wrong (it IS reachable), and the throw told the engineer to declare `scoped_by` when it was already declared. Required: return the declared scope when `base === []`, or branch the message; correct the comment.

**Important 4** — the `$e->children !== []` exemption from the scope gate was unconditional and unpinned, so adding a peer-pair base to `tf_chats`/`tf_users`/`tf_documents` would bypass the gate forever unnoticed. Required: a test pinning the exempt set.

**Minor 6** — `MirrorScopedKeyDeclarationTest.php:29` said "5 of 36" (measured 2) and `:33` said "Both now declare `scoped_by`" (`tf_messages` does not).

**Minor 7** — `MirrorResolverKeyMatchesShippedDdlTest.php:212,237` said "these three" / "the three exempted tables" while the constant held one entry.

**Minor 8** — the scope-gate message hardcoded `(peer_type TINYINT + peer_id BIGINT)` while the trigger is generic, so the message would lie if the curated spelling changed. Required: derive the recommendation from the detected columns.

## What to verify specifically

- **Critical 1's revert must be COMPLETE**: `git diff 3ed4dc5d -- src/Schema/schema/mirror-catalog.json` should be empty (i.e. the catalog is back to its Task-2.1-baseline content for BOTH edited entries — remember the implementer originally edited two entries: `tf_messages` and `tf_stars_subscriptions`; the first was never landed, the second must now be gone).
- **The new stars test must be a real gate.** It claims to assert `unmappedClues === []` on a real `payments.starsStatus` write plus a standing RED control that re-derives the key from the shipped JSON and asserts the per-child gap clues DO appear. Judge whether that genuinely fails if someone re-adds the `scoped_by` edit, and whether the control is self-maintaining or hand-copied (a hand-copied key spelling would rot).
- **Important 4's pinned set**: the implementer measured THREE exempt entries (`tf_messages`, `tf_messages_service`, `tf_stars_subscriptions`), not the ONE this reviewer's earlier note named, arguing the Critical-1 revert puts `tf_stars_subscriptions` back in because it has children. Adjudicate that number yourself against the shipped catalog — it is a measured claim in a file whose whole purpose is carrying correct measurements.
- **Important 3**: verify the `base === []` + declared-scope path now returns the scope and that no path still recommends declaring something already declared.
- Constraints: zero regex outside `src/Laravel/`, `src/Schema/`, `src/Bot/`; no weakened/deleted/skipped assertions; no credential/session/`access_hash`/DB password; dial ratchet still 34 in both pins with 34 migration files on disk.
- `tests/Store/**` and `src/Schema/Mirror/MirrorNestedSourceWalker.php` are other tasks' files — flag only if this diff touched or asserted anything about them.

YOU MUST NOT DISPATCH ANY SUBAGENT and you must NOT edit anything.

If something lives in unchanged code and you cannot verify it from the diff, say "⚠️ Cannot verify from diff" and name it.

OUTPUT FORMAT:
A table: finding | ADDRESSED / NOT ADDRESSED / PARTIAL | evidence with file:line.
Then NEW BREAKAGE IN THIS FIX DIFF: each labelled Critical / Important / Minor, or "none".
Be concise and specific. No praise padding.

I'll start by reading the three inputs and the diff.

Catalog revert verified empty against baseline `3ed4dc5d`. Now the report and the diff.

Now verifying claims independently.

Now measuring the exempt set and the stars gate independently (read-only, `php -r`, nothing written to the repo).

All claims verified independently. Findings:

| # | Finding | Verdict | Evidence |
|---|---|---|---|
| **C1** | `tf_stars_subscriptions` `scoped_by` edit reverted; test added | **ADDRESSED** | Revert complete: `git diff 3ed4dc5d -- mirror-catalog.json` empty, 4 lines removed from the one entry only. Gate is real — I re-ran the RED arm: adding the key back yields **10 clues across 5 tables** while the parent still places (`peer_type=1, peer_id=9002`); reverted catalog yields `[]`. Pair green (17 tests/55 assertions). Control is self-maintaining: `catalogWithScopeDeclaredOn()` mutates the real decoded JSON with one added key, no transcribed spelling. `fkCluesFor()` filters on `$table.':'` so a child clue can't satisfy the parent assertion. |
| **I2** | `scoped_by: []` silences the gate | **ADDRESSED** | `MirrorCatalog.php:412-413` — unconditional throw before the fillability `foreach` and before the `children` exemption; parser maps `isset($e['scoped_by']) ? array_values(...)` (`:289`) so `[]` really reaches it. Tests at `MirrorScopedKeyDeclarationTest.php:389` (refusal) + `:402` (named scope still loads). |
| **I3** | `base === []` path + wrong comment | **ADDRESSED** | `MirrorTableResolver.php:186-194` returns `$entry->scopedBy`. No remaining "declare it again" path: `deriveNaturalKey()` falls to rule 5's throw **only** when `base === []`, exactly the case the new arm intercepts; the gate returns early on `scopedBy !== null`. Comment rewritten (diff 174-185) with a dated measurement. |
| **I4** | `$e->children !== []` exemption unpinned | **ADDRESSED** — reviewer's earlier number was wrong | I re-measured from the shipped catalog: exempt set is exactly `['tf_messages','tf_messages_service','tf_stars_subscriptions']` (37 loaded entries). The test's `declaresPeerPair()` is a faithful twin of `declaredPeerScopeField()` — same index>0 skip, same `->peer` flag, same decomposer — so the pin cannot drift from the real gate. Implementer's three is correct; `tf_messages_service` is load-derived from `tf_messages`. |
| **m6** | "5 of 36" / "Both now declare" | **ADDRESSED** (residual counting nit, below) | Docblock now "2 of 36" and "NEITHER declares `scoped_by`" — accurate against the JSON (36 entries, 2 peer-scoped, neither declaring). |
| **m7** | "these three" vs one-entry constant | **PARTIAL** | `:237`/`:270` genuinely fixed (empty set stated, message says *name the table*, cites the measured mechanism). But `:212` → "the exempted table" is singular while the set is empty (zero), and the call-site comment this diff edited (diff 332-335) still asserts **"Task 2.1 declared the scope"** — false, since that declaration was reverted as a regression and nothing is exempted. |
| **m8** | Hardcoded `(peer_type TINYINT + peer_id BIGINT)` | **ADDRESSED** | `MirrorCatalog.php:547-563` + `peerScopeColumns():577` derive from the same `fromShape()` result that fired the gate, rendered via `MirrorColumn::type->sql()`. Test probes a field named `from_id` and asserts `peer_type` is **absent** — a hardcoded message fails it. |

**NEW BREAKAGE IN THIS FIX DIFF**

- **Critical:** none.
- **Important:** none.
- **Minor — the stars test contradicts its own blast-radius measurement in three places.** `STAR_CHILD_TABLES` is documented as "The four child tables" but holds **five** entries, and `tf_stars_subscriptions_pricing` is not a child at all — it is a base field (`['pricing','FK→StarsSubscriptionPricing']`). The real `children` list is four (`chat_invite_hash`, `title`, `photo`, `invoice_slug`), so the measured blast radius is **five tables**. Consequently the RED control's per-child loop (diff 923) checks `pricing, chat_invite_hash, title, photo` and **omits `invoice_slug`**, which does emit both clues. Not a protection hole — the primary gate's `unmappedClues === []` still covers it — but the control under-asserts by one table while the class docblock says "FOUR" and the report says "five children × two columns".
- **Minor — count basis is ambiguous across the same file.** Class docblock says "2 of 36" (JSON basis) while its own new pin measures three entries (loaded basis, 37). A reader cannot tell which basis either number uses.

**Constraints:** clean. Zero regex in both changed `src/` files. Dial pin `ShipDialGoldenTest.php:135` still `assertLessThanOrEqual(34, …)`; 34 migration files on disk; no migration touched. No assertion, skip, `markTestSkipped`, `@group legacy` or `doesNotPerformAssertions` removed or added — the only removed `assert`-matching lines are prose. `phpstan` level 5 `src`: no errors. `scan-credentials.php`: PASS (2 pre-existing receipted baseline exposures, untouched). `tests/Store/**` and `MirrorNestedSourceWalker.php` not modified — only imported/consumed by the new test, which asserts nothing about them.
