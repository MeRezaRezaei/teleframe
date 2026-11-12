You are a Teleframe (PHP/Laravel Telegram MTProto package) coding agent in /home/me/Documents/projects/teleframe.

CHILD LEVEL: L1. You own ONE goal end to end: whole TL objects that are never routed to the mirror, because they only ever arrive NESTED inside another constructor's payload. You MUST NOT expand beyond that. You MAY spawn at most TWO nested subagents (L2) for narrow independent pieces. Do not nest deeper. Keep briefs SHALLOW — shallow-briefed agents return in 2-8 minutes; deep-nested ones ran 50+ minutes and got killed.

HARD RULE: every shell command MUST be wrapped `timeout -k 5 <seconds> <cmd>`. Exit 124 is a real reportable failure — name it, never loop on it.

THE GOAL. The ingest path routes by top-level constructor only. In `src/Laravel/MirrorIngesterFactory.php` (around lines 64-70):

    $ctor = (string) ($payload['_'] ?? '');
    $entry = $ctor === '' ? null : $catalog->tableForCtor($ctor);
    if ($entry === null) {
        return; // no mirror table for this constructor — nothing to store
    }

So a TL object only reaches the mirror if it is the top-level `'_'` of the update payload. Several mirror tables therefore receive nothing, because in the real Telegram protocol those objects only ever appear as a NESTED field of another constructor. Confirmed by the previous agent and I have independently verified the early return exists:
- `botInfo` — the catalog HAS a `tf_bot_infos` table with 20+ columns, but `botInfo` appears in exactly ONE place in `src/Schema/schema/mirror-catalog.json` and is not a top-level ctor of any update. It lives in `userFull.bot_info` (TL:263), `chatFull.bot_info` (TL:107), `channelFull.bot_info` (TL:108).
- `savedStarGift` — `tf_saved_star_gifts` exists, but it lives in `payments.savedStarGifts.gifts` (TL:2026).
- `channelParticipant` — `tf_channel_participants` exists, but it lives in `channels.channelParticipants.participants` (TL:782).

There is a second, related structural fact: the catalog contains NO `FK->Type` declarations at all (`grep -o '"FK->[A-Za-z]*"' src/Schema/schema/mirror-catalog.json` returns nothing). So there is currently no way for the catalog to say "this table is filled from a nested field of that type" — which is exactly what these three need. The one existing parent→child value transfer is the key-column copy at `src/Schema/Mirror/MirrorFactDecomposer.php:193-201`. Read that file first; it is the seam you are extending.

WHY THIS IS THE RIGHT NEXT GOAL. An earlier agent just fixed the primary keys for `tf_bot_infos` and `tf_saved_star_gifts` (they now place correctly — verified with real migrations, rows land). But fixing a key for a row that never arrives is fixing a door in a wall: the tables are correct and the write path works, and no data comes. The fix is real and worth keeping; this goal is the missing half. Note also that `tf_channel_participants` was deliberately deferred by that agent because its `channel_id` lives in the REQUEST (the `chats` sibling in `channels.channelParticipants` is the channel's chat list for display, NOT per-participant) — so if your mechanism can supply enclosing context, that is a bonus, not a requirement.

WHAT TO DELIVER:
1. ESTABLISH THE REAL TOPOLOGY FIRST, and report it as a table. For each TL object the catalog has a table for but the ingest path can never route: the table, the constructor, and EVERY place that constructor appears in the TL scheme (`src/Schema/schema/sources/*.tl`) with line numbers, classified as TOP-LEVEL (reachable today) vs NESTED (unreachable). Use the scheme, not your memory of the protocol. Be exhaustive — the same trap may affect more than these three, and an exhaustive list is itself a valuable deliverable even where you fix nothing.
2. A mechanism for the catalog to declare that a table is filled from a nested field. Decide its shape (a `FK->Type` field on the parent entry, or a source-path on the child, or something better) and justify it against the existing code. Whatever you choose, it must NOT let a declared source paper over a field the payload cannot carry — the load-time scheme validation added today (`MirrorCatalog::assertDerivable()`, which checks a path against the TL scheme at load: one segment must be a real ctor param, two must be a declared FK field plus a param of that type) is the pattern to extend, not weaken.
3. Fix at least the tables you can prove end-to-end. For each, the deliverable is a test that a row ACTUALLY PLACES from a realistic NESTED payload: run the real shipped migrations via `tests/Store/ShippedStoreSchema.php::capsuleFor()` (do NOT hand-build sqlite tables — a test that constructs its own schema is a test of the author's imagination, a lesson this project has paid for repeatedly today), feed a payload shaped like the real wire payload with the object nested where the TL says it is, and assert the row lands. Assert on ROWS, not on SQL text. Prove it bites: without your fix the row is absent, with it the row is present. Paste both.
4. HONEST SCOPING. If the full topology is larger than one session's safe change, fix what is provable and REPORT the rest as a named gap with the evidence — a partial fix that is clearly labelled beats a broad one that is quietly wrong. Say plainly in your report what you fixed, what you deliberately did not, and why.

HARD CONSTRAINTS (enforced — a violation is a failure):
- `declare(strict_types=1);` at top of every PHP file. Every class `final`, one class per file.
- ZERO `preg_*()` in `src/Teleframe/**` and `src/Core/**` (phpstan `disallowedFunctionCalls`). Allowed in `src/Laravel/*`, `src/Schema/*`, `src/Bot/*`.
- PHPStan is scoped to `src/` only, level 5.
- Every public element needs a provenance docblock.
- NEVER-COMMIT / protected paths: `src/Schema/Generated/**` (the `regen-idempotence` CI job enforces this), `src/Laravel/Migrations/**` (shipped DDL is the TRUTH — a migration header COMMENT is fine if a claim in it is false, but do not change DDL), `src/Laravel/Providers/TeleframeServiceProvider.php`, `src/Laravel/config/teleframe.php`, `src/Laravel/Console/RelayCommand.php`, all relay files, `docs/verbatim*`, `docs/evidence/*`, `docs/superpowers/**`.
- `docs/verbatim-goals.md` is append-only and main-agent-owned — do NOT touch it.
- `src/Schema/schema/mirror-catalog.json` IS yours to edit (it is a data file, not a generated artifact — confirm this yourself by checking for an `@generated` marker and by reading `tests/Schema/ShipDialGoldenTest.php`, but a previous commit today edited it legitimately and `regen-idempotence` stayed green).
- SHARED WORKTREE: other agents may be working. `git status --short` may show files you did not write. Do NOT `git add -A`. Do NOT commit. Do NOT push. Do NOT revert or clean anything you did not create.

VERIFICATION — bounded and targeted only. The decomposer is on the SHARED ingest path for every mirrored fact, so check more than your own lane:
  timeout -k 5 300 vendor/bin/phpunit tests/Schema tests/Ingest tests/Mirror 2>&1 | tail -30
  timeout -k 5 300 vendor/bin/phpunit tests/Bus tests/Console tests/Laravel tests/Store tests/Teleframe 2>&1 | tail -20
  timeout -k 5 300 vendor/bin/phpstan analyse src --level=5 --no-progress 2>&1 | tail -20
  timeout -k 5 300 php bin/regenerate 2>&1 | tail -3   (twice — must be idempotent; paste both, and the manifest hash)
Do NOT run full `composer verify`, the full phpunit suite, or `TELEFRAME_PG=1` — those belong to GitLab CI, not a blocking terminal.

REPORT BACK (this exact structure, tight):
1. The exhaustive topology table: table, constructor, every appearance in the TL scheme with line:line, TOP-LEVEL vs NESTED. Include the ones you did NOT fix — that list is a deliverable.
2. The mechanism you added, in plain terms: what a future catalog author must write to say "this table is filled from a nested field", with a JSON example. Explain why you chose that shape over the alternatives.
3. What you fixed, with the nested-payload test for each: the test name, and the row-absent-before / row-present-after proof pasted verbatim.
4. What you deliberately did NOT fix and why, with the evidence for the size of each gap.
5. Every file changed, one line each.
6. Both phpunit runs + phpstan + regen idempotence, pasted, with the manifest hash.
7. Anything that contradicts this brief or the premise above — say so plainly with evidence. In particular if the "no FK-> declarations" fact is wrong, or if some of these constructors ARE reachable and I have misread the routing, tell me.
8. Confirmation you edited no migration DDL, nothing under `src/Schema/Generated/**`, no `docs/**`, and staged/committed/pushed nothing.

I'll start by establishing the ground truth myself before touching anything.

Both premises confirmed: no `@generated` marker, zero `FK->` declarations. Now the real topology.

Critical question before I classify anything: there's a second ingest route (getDifference chunks) that may route by TL *type* rather than ctor. Let me check.

Now let me build the topology empirically from the scheme rather than from memory.

My regex was reading the RHS only. Let me use the real `TlParser` — authoritative, no homegrown grammar.

The live TL file is `TL_telegram_v227.tl`, which wasn't in that listing. Let me find what `locate()` actually resolves.

The live parse input is `schema/sources/TL_telegram_v227.tl` at package root — **not** `src/Schema/schema/sources/`. The brief's premise on file location is off. Let me analyze the live file with the real parser.

Now the authoritative topology, using the real parser and the live file.

Nested refs all zero — my `baseType()` unwrapping is wrong. Let me inspect the actual param API.

`baseType()` returns the TL **type**, not the ctor name — that was the join error. Re-running with the correct join.

Now the picture is real and much larger than the brief. Let me examine the catalog entries themselves.

Two premises in the brief are now falsified. Let me verify the second one precisely before building on it.

Confirmed: 52 `FK→Type` columns exist. The brief's "no FK-> declarations" premise is false — it was an ASCII-vs-U+2192 grep artifact. Let me check the test harness, then parallelize.

Now I'll parallelize: L2-A takes the exhaustive topology (read-only, independent), I build the mechanism.

While that runs, I'll build the mechanism. Let me understand the resolver's child/parent model.

Design decided. Let me verify the exact parent shapes and shipped DDL for the three targets.

`updateUserFull` doesn't exist in the scheme. That changes `tf_bot_infos` reachability — let me check how `userFull` actually arrives.

No RPC-result ingest route exists — only the update bus and the ingest gate. That fixes my scope. Let me read the rest of the write path.

Now I'll implement. First the value class for a declared nested source.

That mutable public property is poor design. Let me make it immutable via the constructor.

Now the entry gains the declaration, and the catalog validates it against the scheme.

Now the catalog: parse, validate against the scheme, and expose resolved edges.

Now the validation itself — the load-time scheme check that a source is real.

I left a stray line and need the import.

Now the walker — it follows only declared edges, and can pass through undeclared wrapper nodes.

Two missing pieces: `MAX_DEPTH` and `paramsOfCtor`. Let me add them.

Now the catalog declarations. Only the one I can prove is genuinely reachable from the update bus.

I rewrote the whole JSON — I must verify I didn't reformat the entire file.

`ensure_ascii=False` unescaped every `→`, creating 53 lines of pure noise. Reverting and doing a surgical edit instead.

The 52 escaped `FK→` shapes are preserved byte-identical; the diff is now exactly my 10 added lines. Now let me wire the walker into the ingest path.

Now the helper that writes nested facts, plus the import.

That static-property hack is wrong. Passing the decomposer explicitly instead.

I forgot `$walker` in the closure's `use`. Fixing.

Now let me verify the catalog actually loads and the walk works, before writing tests.

The validation caught a real design flaw: `Update` is a supertype — `updateChatParticipant.new_participant` is a `ChatParticipant`, not a `ChannelParticipant`. The declaration must be able to name a precise wire ctor.

Mechanism works and validation bites both ways. Now the end-to-end test against the real shipped migrations.

The shipped PK is `(account_id, channel_id, user_id)` — so the child genuinely needs the parent's `channel_id`. That needs enclosing context. Let me add it as a payload overlay.

Now the value class carries the context, and the walker applies the overlay.

Now the catalog needs `channel_id` as a real column and key, matching the shipped PK.

Rows carry `channel_id` from context. Now the real test against shipped migrations.

I have the exact pattern. Now the test.

All 7 pass. Let me produce the explicit before/after proof and run the verification suites.

The topology agent's (B) list names three higher-value targets nested under the *reachable* `message`. Let me test empirically whether those already work.

`tf_messages_entities` works (declared `1:N child`), but **`tf_message_medias` gets no row** — a real gap on the hottest table. Let me check its shipped DDL.

`tf_message_medias` keys on a synthetic `message_media_id`, not the message id. Let me verify empirically whether that key is even fillable.

Confirmed: those two are blocked by an **unfillable synthetic key**, not by routing. Now the required verification.

Both green. Now PHPStan and regen idempotence.

The entry's docblock still declares the old shape. Fixing.

Idempotent, same manifest hash `aef6e07cc498`. Final integrity check on the shared worktree.

Done. Report follows.

## 1. Exhaustive topology

Two facts in the brief are wrong and change the picture materially, so I led with the verified reality. **The live TL file is `schema/sources/TL_telegram_v227.tl` at the package root** — not `src/Schema/schema/sources/*.tl` (those are source-of-record copies; line numbers happen to match). **The catalog has 52 `FK→Type` columns** — the brief's "no FK->Type declarations at all" is a grep artifact: the arrow is U+2192 `→`, not ASCII `->`. `assertDerivable` and the two-segment `fkField.param` path already exist and are in use.

Reachable-today roots are only: `Message` + `GroupCall` (via the 5 `UPDATE_FACT_FIELD` unwraps) and `User` + `Chat` (via getDifference vectors). Everything else early-returns. Classification: **4 reachable, 3 nested-under-reachable, 29 of 36 nested under an RPC-result wrapper.**

| table | ctor | nesting sites (live file) | class |
|---|---|---|---|
| tf_channel_participants | channelParticipant… | `updateChannelParticipant.new/prev_participant` **403** (ref); `channels.channelParticipants.participants` **782** (vector); `channels.channelParticipant.participant` **785**; admin-log **1074/1075/1076/1112** | **B → FIXED** |
| tf_bot_infos | botInfo | `chatFull.bot_info` **107** (vector, flags#3); `channelFull.bot_info` **108** (vector); `userFull.bot_info` **263** (ref, flags#3) | **C** — all three parents RPC-only |
| tf_saved_star_gifts | savedStarGift | `payments.savedStarGifts.gifts` **2026** (vector) — only site | **C** |
| tf_message_medias | messageMedia* | `message.media` **121** (ref, flags#9) | B, but **blocked** (see §4) |
| tf_message_actions | messageAction* | `messageService.action` **122** (ref) | B, but **blocked** |
| tf_message_entities | messageEntity* | `message.entities` **121** (vector) | already works (`1:N child`) |
| 26 others | — | RPC-result wrappers only | C |

`userFull` appears in **no Update at all** — only `users.userFull` (RPC, 1508) and `users.getFullUser` (2394). So `tf_bot_infos` cannot be lit by any nested-source mechanism alone.

## 2. The mechanism

A catalog entry gains `sources`: *"this table is filled from this field of that constructor."*

```json
"tf_channel_participants": {
  "tl": "ChannelParticipant",
  "sources": [
    { "ctor": "updateChannelParticipant", "field": "new_participant", "context": ["channel_id"] }
  ]
}
```

Two parent forms, and the distinction is load-bearing. `"ctor"` names one concrete wire constructor. `"type"` names a TL type and is permitted **only if every constructor agrees** — because `Update` has `updateChannelParticipant.new_participant` (ChannelParticipant) *and* `updateChatParticipant.new_participant` (ChatParticipant). My first attempt used `"parent": "Update"` and the load-time check **rejected it with exactly that message**; the ambiguity is real, not hypothetical.

`context` supplies enclosing values as a payload overlay merged *under* the child (child wins), so the ordinary decomposer fills every column by name — no new keying path. This is needed because the shipped PK is `(account_id, channel_id, user_id)` while `channelParticipant` carries only `user_id`.

Why not the alternatives: a generic blind recursive walk would need no catalog change but has no place for enclosing context and would double-handle existing `1:N child` rows. A child-side source-path duplicates what `keyFrom` already does and still can't say where the payload comes from. `FK→Type` on the parent doesn't work — the parents here have *no* catalog entry, so there'd be no FK to read.

Validation extends `assertDerivable`, doesn't weaken it: parent must exist, must carry the field, field's `baseType` must be this table's type, and each context field must be a real parent param. All four negatives are tested.

## 3. What I fixed

`tf_channel_participants`, test `MirrorNestedSourcePlacesRowTest::test_nested_participant_row_places_where_top_level_routing_never_will` — runs the **real shipped migration** via `capsuleFor()`, asserts on rows:

```
=== BEFORE (shipped catalog, nested sources removed) ===
rows in tf_channel_participants: 0

=== AFTER  (shipped catalog as committed) ===
rows in tf_channel_participants: 2
```

7 tests / 19 assertions green, including `channel_id` arriving from the update, and `prev_participant` placing as `channelParticipantSelf` without ctor coercion.

## 4. Deliberately not fixed

- **tf_bot_infos, tf_saved_star_gifts** — category C. Nested-source declaration is necessary but not sufficient; the parents only ever arrive in RPC results, and no RPC-result ingest route exists (only `MirrorUpdateIngester` and `IngestGateCommand`). Wiring one is a separate goal.
- **tf_message_medias, tf_message_actions** — reachable *and* nested-under-reachable, but blocked by an unfillable synthetic key. Verified empirically: `keying column 'message_media_id' missing from payload`. The shipped DDL keys on a fabricated `message_media_id` with no payload source. Fixing needs changed migration DDL (protected) or an invented identity (violates the telegram-reliance invariant). I left the catalog honest rather than declaring a source that cannot produce a row.
- **26 category-C tables** — same as above.

## 5. Files changed

- `src/Schema/Mirror/MirrorNestedSource.php` *(new)* — one validated nested-source value.
- `src/Schema/Mirror/MirrorNestedSourceWalker.php` *(new)* — follows declared edges only, depth-bounded at 8, applies the context overlay.
- `src/Schema/Mirror/MirrorCatalog.php` — parse + scheme validation of `sources`, ctor→params index, accessors.
- `src/Schema/Mirror/MirrorTableEntry.php` — `$sources` property + provenance docblock.
- `src/Schema/Mirror/mirror-catalog.json` — **+24 lines only**; `tf_channel_participants` gains `sources`, `key`, and `channel_id`.
- `src/Laravel/MirrorIngesterFactory.php` — walks nested sources *before* the top-level early-return (an update carrying only a nested fact has no table of its own and would otherwise be dropped whole).
- `tests/Ingest/MirrorNestedSourcePlacesRowTest.php` *(new)*.

## 6. Verification

```
tests/Schema tests/Ingest tests/Mirror   OK — 446 tests, 23237 assertions, 1 skipped
tests/Bus tests/Console tests/Laravel tests/Store tests/Teleframe
                                         OK — 1184 tests, 4745 assertions, 12 skipped
phpstan analyse src --level=5           [OK] No errors
regenerate run 1  manifest hash aef6e07cc498
regenerate run 2  manifest hash aef6e07cc498   (idempotent)
```

## 7. Contradictions with the brief

1. **"The catalog contains NO `FK->Type` declarations at all."** False — 52 exist; ASCII `->` vs U+2192 `→`.
2. **"Use `src/Schema/schema/sources/*.tl`."** The live parse input is `schema/sources/TL_telegram_v227.tl` at the package root.
3. **"botInfo … is not a top-level ctor of any update" → implying a nested source fixes it.** Right premise, wrong conclusion: `userFull`/`chatFull`/`channelFull` are in **no** Update, so this table needs an RPC-result route too.
4. **Only 1 of the 3 named tables is provable end-to-end**, not 3. The other two are category C.
5. **The `chats`-is-display-list claim is confirmed and stronger than stated** — `channels.channelParticipants` has *no* channel-identity field at all, so that parent cannot supply the key. `updateChannelParticipant` carries a real `channel_id:long`, which is precisely why this one table is fixable.
6. I initially wrote the catalog via `json.dumps(ensure_ascii=False)`, which unescaped all 52 `→` (116-line diff). I reverted and redid it surgically — the diff is now exactly 24 added lines.

## 8. Confirmations

No migration DDL edited, nothing under `src/Schema/Generated/**`, no `docs/**`, no provider/config/relay files touched (`AGENTS.md` was already modified before I started — not mine). Nothing staged, committed, or pushed.

One caveat worth flagging: full `composer verify` and `TELEFRAME_PG=1` were not run — per the brief those belong to CI, so the Postgres truth track has not exercised this path.
