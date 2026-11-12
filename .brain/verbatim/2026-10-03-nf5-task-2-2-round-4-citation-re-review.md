You are a SCOPED RE-REVIEWER for FIX ROUND 4/5 on Task 2.2 of the NF5 mirror-correctness plan, repo /home/me/Documents/projects/teleframe. COMMENT-ONLY round. Verdict each finding and flag NEW breakage only. Be brief.

Your inputs:
1. Brief: /home/me/Documents/projects/teleframe/.superpowers/sdd/2026-10-02-nf5-mirror-correctness/task-2.2-brief.md
2. Implementer report — "Round 4 fix" section at the end: /home/me/Documents/projects/teleframe/.superpowers/sdd/2026-10-02-nf5-mirror-correctness/task-2.2-report.md
3. The diff ONLY (1 commit, 9.5 KB, 00a89934..2fb2d3da): /home/me/Documents/projects/teleframe/.superpowers/sdd/2026-10-02-nf5-mirror-correctness/review-00a89934..2fb2d3da.diff

## The findings

**NEW-1 (Important, self-inflicted by round 3).** Round 3's migration-header edit added +7 net lines, moving `->primary([...])` from `:123` to `:130` and breaking three `file:line` citations pointing into that file: `MessageSearchQuery.php:30` (newly authored by round 3, so stale on arrival), `SafeDelete.php:52`, and `TfMessageSearch.php:69` (both correct at `65825ece`, broken by the shift). All three had to read `:130`. Round 3 also corrected `MessageSearchQuery.php`'s header claim that "MessageSearchQuery constrains NO peer — a search is account-wide", which is true only of the `tf_message_search` SUBQUERY (`:150-153`) while `search()` does apply `?peerId`/`?peerType` to `tf_messages` (`:176-179`).

**Mandated beyond the three:** re-resolve EVERY remaining citation pointing into the two files round 3 edited, because two earlier sweeps of this class had missed occurrences by searching for stale CONTENT and never re-resolving POINTERS into the edited file.

## What to check

- **THE CRITICAL PROPERTY: the fix must not re-shift the line numbers it just corrected.** The implementer claims all four files' line counts are unchanged and the diff is comment-lines-only. Verify independently — check the actual line count of `2026_09_29_000300_create_tf_message_search_table.php` before and after, and confirm `:130` is still `->primary([...])` in the post-commit file. A round that fixes three stale citations by shifting them again has achieved nothing.
- **The three named citations now read `:130`** and point at what they claim.
- **The re-resolution sweep.** Implementer reports: 6 references into the migration examined, 3 fixed (all three were stale), the other 3 carry no line number (a filename string in a test assertion is line-independent). On `MessageSearchQuery.php` (+1 net line): 2 dated-archive citations found and left deliberately, described as "states predating the inverted index". Judge both categories — spot-check that the 3 line-number-less ones genuinely need no fix, and that the 2 dated-archive ones are correctly left.
- **The peer-claim scoping clause** now says the no-peer-constraint property belongs to the index path and that `search()` does apply the peer params to `tf_messages`. Verify that is accurate against the method.
- Diff must be comment-only: no `Schema::`, `->index(`, `->primary(`, `DB::`, `$table->`, no `preg_*`. Dial ratchet unmoved (both pins 34, 34 migration files). No credential/session/`access_hash`/DB password.

## PARKED — do not re-raise, and do not "fix"
`docs/schema/model-build-order.md:208`/`:537-541` claiming `tf_message_search` has 3 columns and "no PK declared" — verified false AT CAPTURE DATE (the table had a PK at `:92` from commit `0a61f41b`, and did have 3 columns then), so it is a frozen dated artifact and correcting it would misrepresent its capture. Also parked: `MessageSearchIndexer` 0-default public signature; the `80.98%` / "136 dialogs" figures; `StreamSocketReadTimeoutTest.php:148`'s wall-clock bound.

YOU MUST NOT DISPATCH ANY SUBAGENT and you must NOT edit anything.

OUTPUT FORMAT:
A table: finding | ADDRESSED / NOT ADDRESSED / PARTIAL | evidence with file:line.
Then the sweep adjudication.
Then NEW BREAKAGE: Critical/Important/Minor, or "none".
Be concise. No praise padding.

I'll start by reading the inputs.

Verified independently.

| finding | verdict | evidence |
|---|---|---|
| **CRITICAL PROPERTY** — fix must not re-shift `:130` | **ADDRESSED** | Line counts byte-identical: migration 169→169; `MessageSearchQuery.php` 184→184; `SafeDelete.php` 256→256; `TfMessageSearch.php` 88→88. `git diff --numstat` = 7/7, 1/1, 1/1, 1/1 — every hunk line-neutral (`@@ -39,24 +39,24 @@`, `@@ -107,23 +107,23 @@`). Post-commit `2fb2d3da:migration:130` = `$table->primary(['account_id','token','peer_type','peer_id','id'], 'tf_message_search_pk')`. 169−162=+7 confirms round 3's shift is the sole cause and is now absorbed. No re-shift. |
| **`MessageSearchQuery.php:30` → `:130`** | **ADDRESSED** | `…Query.php:30` cites `:130`; adjacent `:29` names `(account_id, token, peer_type, peer_id, id) primary key` → matches `->primary(` exactly. |
| **`SafeDelete.php:52` → `:130`** | **ADDRESSED** | `SafeDelete.php:52` cites `:130`; docblock argues the peer-scoped key is not a PREFIX of the PK → declaration at `:130` is the target. |
| **`TfMessageSearch.php:69` → `:130`** | **ADDRESSED** | `TfMessageSearch.php:69` cites `:130` under "MEASURED FROM THE DDL" + the5-column key → `->primary(` at `:130`. |
| **Peer-claim scoping** | **ADDRESSED** | `migration:49-52` and `migration:117-119` now scope to the index path. Accurate: `MessageSearchQuery.php:150-153` subquery constrains only `account_id`+token (no peer); `search()` applies `?peerId`/`?peerType` to `tf_messages` at `MessageSearchQuery.php:176-179`. Signature at `:115` confirms both params exist. |
| **Comment-only diff** | **ADDRESSED** | Every `+`/`-` line matches `^[-+]\s*(\*|//|$)`; zero exceptions. Added lines contain no `Schema::`, `->index(`, `->primary(`, `DB::`, `$table->`, `preg_` (the pre-existing occurrences in the file are untouched code). `git diff --check` clean. |
| **Dial ratchet unmoved** | **ADDRESSED** | 34 files in `src/Laravel/Migrations/`; pin `ShipDialGoldenTest.php:135` `assertLessThanOrEqual(34, …)`. No migration added/removed. |
| **No credentials** | **ADDRESSED** | `php bin/scan-credentials.php` → PASS, exit 0; 2 ACCEPTED baseline receipts (pre-existing, no new finding); history COMPLETE 651/651. |

## Sweep adjudication

**Migration file (into `…_create_tf_message_search_table.php`) — COMPLETE and CORRECT.** Repo-wide enumeration on tracked surfaces yields exactly 6 occurrences, matching the report's table1:1. Three line-bearing, all fixed; three line-less and genuinely line-independent — `MySqlDialPortabilityTest.php:85` (filename inside a prose comment), `DeleteUpdateRemovesTheMessageTest.php:57` (docblock path, no anchor), `DeleteUpdateRemovesTheMessageTest.php:78` (filename string in a migration-list constant — the file is loaded *by name*, so a line anchor would be meaningless). The report's "no fourth occurrence exists" holds. `graphify-out/graph.json` carries no line anchors into either edited file — confirmed, the report's note there is accurate.

**`MessageSearchQuery.php` — PARTIAL: right disposition, incomplete enumeration.** The report enumerates **2** line-bearing citations into this file. There are **8**: the 2 listed, plus **6 in `docs/verbatim-goals.md`** — `:2512`, `:2683`, `:2824` (each `MessageSearchQuery.php:26`, "the leading-wildcard LIKE"), `:3523` (`:78` tokenize, `:104-106` GROUP BY/HAVING), `:3524` (`:84-86`). None were examined.

Disposition is nevertheless **correct for all 6**: each describes a pre-inverted-index state that no longer exists (today `:34` states outright that "a leading '%' never reaches the database"; `:78` is now the debunking prose itself), and `docs/verbatim-goals.md` is a tracked dated-archive of exactly the class this repo treats as immutable history — `CatalogueBoundaryIsEnforcedTest.php:165` codifies that the archive's figures are "a record of what was said, not a claim about the present." Re-pointing them would be actively wrong. So: nothing missed *needed* fixing, but the sweep's own stated method — enumerate every pointer, then read the target — was not actually applied to this file, which is the exact failure mode NEW-1 was raised about.

## NEW BREAKAGE — Minor

1. **Style drift, not a gate failure.** `migration:119` is 91 chars; the file's longest *comment* line was 85 before this commit (`MessageSearchQuery.php` held steady at 83). No gate enforces comment width and phpstan is unaffected, but the round deliberately held line *counts* constant while letting a line grow 6 chars wider than the file's established comment width. Cosmetic; rewrapping is free since counts are preserved1:1.

No Critical or Important new breakage. The critical property holds, all three named citations resolve to `->primary(`, and the scoping clause is accurate against the method.
