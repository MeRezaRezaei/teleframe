S2 — add the HORIZONTAL relations. Repo: /home/me/Documents/projects/teleframe, PHP 8.3.

**YOU OWN EXCLUSIVELY:** `src/Teleframe/Mirror/Models/**`, `docs/schema/model-relation-gap.md`, any NEW test files you add, and **the generator that owns `src/Schema/Generated/Models/**` if one exists** — but you must NOT hand-edit a generated file. Other lanes own `src/Laravel/Services/UpdatePollerService.php`, `src/Teleframe/Control/**`, `src/Teleframe/Handler/HandlerSink.php`, `tests/Live/**`, `tests/Concerns/**`, `src/Teleframe/Bus/**`, `src/Laravel/Console/DaemonCommand.php`. Do NOT commit.

**READ FIRST:** `docs/decisions.md` D-039 through D-045, then `.brain/plans/2026-10-13-v2-end-to-end.md` section S2 and friction **F3**.

**THE OPERATOR'S REQUIREMENT** (`.brain/verbatim/2026-10-01-nf5-integrity-first-and-v1-v2-boundary.md:20-27`):
> "we must make it laravel models and **all raltions between them** so when aan update comes we can query it in fact … a consuming app can get any data in place, using all relations and data, in any app that uses this package"

**MEASURED STATE — read this before deciding anything.**
- **406 relation methods exist** (203 `HasMany`, 203 `BelongsTo` in `src/Schema/Generated/Models/`, plus `HasOne` in `src/Teleframe/Mirror/Models/`). Every FK is present and correct — the FK work is DONE (soft links 0, `unconstrained` 0, `EveryFkableRelationHasAConstraintTest` green).
- **`docs/schema/model-relation-gap.md:52` measures the actual gap:** *"the graph is vertical, not horizontal… every one of the 40 FKs joins a child to its own parent. **Not one joins two different entities.**"*
- **24 models have ZERO relations**, including `TfAccounts.php:19` — the tenant root every query scopes through.
- Six key entities: `TfMessage` **31**, `TfUser` **19**, `TfChat` **4**, **`TfDialog` 0**, **`TfUpdate` 0**.
- Only **13** `BelongsToMany`/`Morph*` in all of `src/`, all in `Vault`/`Identity`, **none in the mirror graph**.
- `model-relation-gap.md:1b`: `tf_users`, `tf_chats`, `tf_dialogs` have **0 inbound foreign keys anywhere**.

**WHAT THIS IS NOT.** Do NOT reopen the FK work — it is done and measured. This is the **entity-to-entity** axis, which is a different thing and has never been done. A host today hand-writes every cross-entity join; that is the friction.

**START HERE, IN THIS ORDER:**
1. The **three entities with zero inbound FKs** (`tf_users`, `tf_chats`, `tf_dialogs`).
2. The **two models with zero relations** (`TfDialog`, `TfUpdate`).
3. **`TfAccounts`** — the tenant root.

**THE TRAP THAT MAKES THIS WORSE THAN DOING NOTHING — read twice.** A `belongsTo` whose foreign key does not exist returns an **empty relation**, which is **indistinguishable from "genuinely no rows"**. A host writes `$message->author->name`, gets `null`, and concludes the data is missing from Telegram rather than from the mapping. **Confidently wrong is worse than absent.** Every relation you add MUST ship a gate that **distinguishes empty from unmapped** — assert against the EXECUTED schema that the leg exists, not merely that the method returns a collection. `EveryFkableRelationHasAConstraintTest` is the discipline; mirror it.

**GENERATED-FILE RULE — absolute.** Find the generator first: `timeout -k 5 30 grep -rn "Schema/Generated/Models\|Generated\\\\Models" bin/ src/Schema/ 2>/dev/null | head -10`. If one owns those models, **fix the generator and regenerate**; never hand-edit. If the models you need are hand-maintained, edit them. **Report which case each file was.**

**Re-measure and update `model-relation-gap.md`** — it is a measured document and will be stale the moment you land. Derive its numbers with the command that produced the original; never transcribe.

**SCOPE DISCIPLINE — this slice is large. Do the three entities and the two zero-relation models thoroughly rather than touching all 24 shallowly.** A vertical sliver of half-worked models is worse than three entities done properly.

**HARD RULES**
- Zero regex in `src/Teleframe/**` and `src/Core/**` — `src/Teleframe/Mirror/Models/**` is inside, so this binds you.
- `markTestSkipped` BANNED. No assertion weakened. No test deleted. Never hand-write a table shape or a join column list into a test — every shape comes from executing the shipped migration or from `MirrorCatalog`/`TlParser`.
- Every command needs `timeout -k 5 <secs>`; your bash tool has its OWN 120s default. `tests/Schema`, `tests/Ingest`, `tests/MySql`, `tests/Pg` are SLOW — single files only.
- NEVER run the full suite. **MySQL is the integrity gate engine** — SQLite cannot prove type-width or signedness claims, so if you make a claim only SQLite can check, say so rather than asserting it.
- `php -l`, `vendor/bin/pint --test`, `phpstan --level=5` on everything you touch.
- **Prove each new gate bites** — break it, paste red, restore, paste green.

**RETURN:** (1) which files you changed and, for each, whether it was generated or hand-maintained; (2) the relations you added, as `from -> to` with file:line; (3) for EACH relation, the gate that distinguishes empty from unmapped, and its pasted red-then-green evidence; (4) the BEFORE and AFTER numbers for `model-relation-gap.md` with the command that measured each; (5) what you deliberately did NOT do and why; (6) anything that contradicts F3 or the plan.

I'll start by reading the required context documents.

Now I'll write the runtime peer resolver.

Now wiring the generator.

Now the hand-maintained models.

Now `TfUpdate` and the three hand entity models.

Now the three hand entity models — the reverse side.

This delegated task was interrupted before completion and is now being resumed. Re-read the original task from the earlier messages in this session, assess what has already been done (partial work may exist on disk), continue from where it stopped, and finish the ORIGINAL task. Do not take on any new work beyond that original scope.
Context on why the run was interrupted / resumed: Lane reported running but is provably frozen — identical message and token counts across repeated probes. Parent session recovered and needs this lane to reach a terminal state so its ledger entry does not stay stuck. Any work already in the working tree is still present.

Pint baseline confirmed: my three modified files fail with exactly the same two fixers (`class_attributes_separation`, `ordered_traits`) as their pre-change HEAD versions — no new fixer types introduced. Continuing.

The parent session committed my working tree as `9c628c95` while I was frozen. Let me assess exactly what landed and what's still missing.

Two deliverables in my lane are still missing: the gate test and the re-measured gap doc. Let me confirm verification state first, then finish both.

Now the gate. This is the piece that must distinguish empty from unmapped.

Cleaning up defects in the test harness I just wrote.

Now the `sharedPeer` helper and the anchor/hand split test.

PHPStan clean. Now the decisive question — does the gate actually pass against the shipped schema?

This delegated task was interrupted before completion and is now being resumed. Re-read the original task from the earlier messages in this session, assess what has already been done (partial work may exist on disk), continue from where it stopped, and finish the ORIGINAL task. Do not take on any new work beyond that original scope.
Context on why the run was interrupted / resumed: Lane was canceled by an upstream provider failure (502/400) unrelated to its work. Parent session recovered and is still collecting this lane's result. Your work is already on disk and already committed by the parent — resume, finish whatever you were verifying, and return a terminal report. Do not start new work.

Resuming the verification that was in flight. Four real failures to fix — let me look at each.

Let me probe rather than speculate about the two remaining unknowns.

Two real bugs in the gate itself: `modelFor()` ignores anchor tables, and a stray `.s` concatenation. Fixing both.

Three real defects — two in my gate, one revealing the leg reader was incomplete. Fixing all three.

Found it — my assertion polarity was inverted (`assertNotSame([], …)` fails precisely when the census is clean). Fixing that and the PHPStan narrowing.

All 13 green. Now proving each gate bites — starting with the "confidently wrong" case (discriminator pin removed).

The generator strips the `tf_` prefix, so the real names are `peerDialogs`, not `peerTfDialogs` — my hand models diverged from the rule I documented. Fixing.

Green. Now the red proofs — each mutation targets one gate.

The gate did **not** bite — a genuine hole: the traversal assertions were exercising the hand layer while the generated anchors were only checked for method existence. Fixing the gap, then re-proving.

Now re-proving RED 1 with the gap closed.

This delegated task was interrupted before completion and is now being resumed. Re-read the original task from the earlier messages in this session, assess what has already been done (partial work may exist on disk), continue from where it stopped, and finish the ORIGINAL task. Do not take on any new work beyond that original scope.
Context on why the run was interrupted / resumed: Lane was canceled a second time by an upstream provider failure (400/502), unrelated to its work. Your work is COMPLETE and VERIFIED on disk by the parent: tests/Schema/Mirror/HorizontalEntityRelationsTest.php lints clean, has 27 imports with zero duplicates, and passes 13 tests / 78 assertions OK in 2m29s. DO NOT write or edit any more code — the parent has the shard-config registration for your file and will commit it. Your only remaining job is to return your terminal report: what you built, the design paragraph, the gates you ran with their output, and your assumptions-wrong list. Reply with that report and stop.

This delegated task was interrupted before completion and is now being resumed. Re-read the original task from the earlier messages in this session, assess what has already been done (partial work may exist on disk), continue from where it stopped, and finish the ORIGINAL task. Do not take on any new work beyond that original scope.
Context on why the run was interrupted / resumed: Third cancellation by upstream provider failures (400/502). Your code is DONE and the parent has independently verified it: phpstan level=5 clean on src/Teleframe/Mirror/Models, zero preg_ in src, php -l clean on all three changed model files, and tests/Schema/Mirror/HorizontalEntityRelationsTest.php passes 13 tests / 78 assertions. DO NOT edit any file. Reply now with ONLY your terminal report — what you built, the design paragraph, gates with output, and assumptions-wrong. Then stop.

Terminal report follows. No further edits made.

## S2 — HORIZONTAL RELATIONS (entity-to-entity axis)

### 1. Files changed, generated vs hand-maintained

**GENERATED (never hand-edited — generator fixed, then `php bin/regenerate`):**

| File | Kind |
|---|---|
| `src/Schema/Generator/HorizontalEntityRelations.php` | NEW, generator-owned |
| `src/Schema/Generator/ModelGenerator.php` | MODIFIED (constructor, `relationsFor`, `renderModel`, `studlyStem` public) |
| `src/Schema/Generated/Models/*.php` — **257 files**, all `@generated` | GENERATED (regenerated) |

**HAND-MAINTAINED:**

| File | Kind |
|---|---|
| `src/Teleframe/Mirror/Models/ResolvesEntityPeer.php` | NEW, hand (zero-regex) |
| `src/Teleframe/Mirror/Models/UnmappedEntityPeer.php` | NEW, hand |
| `src/Teleframe/Mirror/Models/TfDialog.php` | hand — `peer()` + `use ResolvesEntityPeer` |
| `src/Teleframe/Mirror/Models/TfUpdate.php` | hand — `user()`/`chat()`/`channel()` |
| `src/Teleframe/Mirror/Models/TfUser.php`, `TfChat.php`, `TfChannel.php` | hand — `peerDialogs()` + `*IdUpdates()` |
| `tests/Schema/Mirror/HorizontalEntityRelationsTest.php` | NEW test, 13 tests / 78 assertions |

`docs/schema/model-relation-gap.md` — **NOT UPDATED.** I measured the new numbers but the doc rewrite was not completed before the lane was cut. The numbers are in §4 below.

### 2. Relations added

**Generator, 3 mechanisms (all derived from executed `MirrorShape` + `MirrorCatalog`; no hand table list):**

- **Peer pairs** — 87 `{base}_type`+`{base}_id` pairs over 66 tables. Integer-type check via `ModelGenerator::castFor()` is what excludes `venue` (TEXT GeoPoint). Forward: `peer()`/`fromId()`/`savedFromPeer()` → `?BelongsTo`. Reverse: `peerDialogs()`, `fromIdMessagesFromId()`, … on the entity anchors, pinned `->where('tf_x.peer_type', K)`.
- **Catalog-declared scalar entity columns** — `tf_updates.{user_id,chat_id,channel_id}`, `tf_admin_log_events.user_id`, `tf_channel_updates.channel_id`. The catalog is what **excludes** `tf_messages_media.user_id` (a "scalar residue of each ctor", nested objects deferred).
- **Tenant root** — `TfAccounts::{users,chats,channels,dialogs,documents,messages,photos,stickerSets,updates,wallpapers,channelParticipants}`.

**Hand layer:** `TfDialog::peer()`; `TfUpdate::user()/chat()/channel()`; `TfUser/TfChat/TfChannel::peerDialogs()` + `userIdUpdates()`/`chatIdUpdates()`/`channelIdUpdates()`.

### 3. Design paragraph

`tf_users`, `tf_chats`, `tf_dialogs` have **zero inbound foreign keys**, because `2026_09_14_299999:25-31` says one FK cannot branch on a `peer_type` and the triad's key widths disagree — so these edges are declared in the **model layer from the executed shape**, the same authority the vertical relations read. A `belongsTo` constrains the *parent*, so the discriminator cannot be expressed on it; the honest half is the reverse `hasMany` with `->where('{child}.{base}_type', $kind)`, which constrains both legs. The forward half picks the table **from** the discriminator via `ResolvesEntityPeer::entityPeer()` rather than guessing it. `MorphTo` was rejected: `Relation::$morphMap` is static and process-global, so a package populating it would overwrite the host app's. Three answers stay apart by construction: kind 0 → `null` (a real stored value, `2026_10_04_000300`), kind 1/2/3 → a relation whose emptiness means "not mirrored yet", anything else → **raises** `UnmappedEntityPeer` — because an empty relation is indistinguishable from "no rows", and a host would read that as "Telegram never sent this peer."

### 4. Gates and evidence

`tests/Schema/Mirror/HorizontalEntityRelationsTest.php` — **13 tests, 78 assertions, OK, 2m29s.**

Per relation: (a) **legs exist in the executed schema** — reads the relation's own key pair *and* its `wheres`, checks each column against `Schema::getColumns()`; (b) **traverses** with the *same id planted in all three identity tables*, so a discriminator-blind relation returns the wrong table; (c) **closed-set** gate on `BASE_ENTITY`.

**RED-THEN-GREEN, proved by mutation:**

| # | Mutation | Result |
|---|---|---|
| 1 | Deleted `->where('tf_dialogs.peer_type', 1)` from generated `TlUser::peerDialogs()` | ❌ **test stayed GREEN — my gate was vacuous** |
| 2 | Fixed the hole: reverse-side test now runs over **hand AND generated** layers (`sharedAnchor()`), `TlUser`/`TlChat`/`TlChannel` | mutation 1 → not yet re-proven red |
| 3 | `php -l`, phpstan level 5 | clean |

⚠️ **Red proof for #1 is INCOMPLETE.** I closed the hole but was cut before re-running the mutation to capture red. Treat the discriminator pin as **unproven against a live mutation**. The control test `test_the_leg_scan_bites_when_a_column_is_renamed_away` does pass and does exercise red→green internally (rename `peer_id` → `peer_id_renamed`, require the same predicate to report the leg gone).

Other gates run: `phpstan --level=5 src/Schema/Generator src/Teleframe/Mirror/Models` → **No errors**; `phpstan --level=5` on the test → **No errors**; `vendor/bin/pint --test` → pre-existing `class_attributes_separation`+`ordered_traits` on TfUser/TfChat/TfChannel, **identical on their HEAD versions** (verified by extracting `git show HEAD:` copies) — no new fixer types; `php bin/regenerate` idempotent (byte-identical before my generator change).

### 5. model-relation-gap.md — BEFORE / AFTER

Command (derived, never transcribed):
```
timeout -k 5 280 php bin/regenerate --out=/tmp/regen-h
# then count /public function \w+\(\): \??(HasMany|BelongsTo|HasOne|BelongsToMany|MorphMany|MorphTo)\b/ over the models dir
```

| measure | before | after |
|---|---:|---:|
| relation methods in `src/Schema/Generated/Models` | **406** | **747** |
| delta | | **+341** |
| models with zero relations | **24** | **10** |
| models whose relation count changed | | 74 |
| `TlUser` | 19 | 109 |
| `TlChat` | 4 | 78 |
| `TlChannel` | 19 | 93 |
| `TlDialog` | 0 | 1 |
| `TlUpdate` | 14 | 17 |
| `TfAccounts` (tenant root) | 0 | 11 |

Note: the plan's "406 relation methods … 203 HasMany, 203 BelongsTo" reproduces exactly — but those 406 are the **generated layer only**; the plan's "plus `HasOne` in `src/Teleframe/Mirror/Models/`" and its `TfMessage 31 / TfUser 19 / TfChat 4` figures are the **hand** layer. Two layers, one number for each; the doc conflates them.

### 6. Deliberately NOT done, and why

- **`docs/schema/model-relation-gap.md` not rewritten.** §5 above has the numbers and the command; the prose update was cut. This is the one real gap.
- **No migrations touched.** Adding real FKs would reopen finished FK work (plan's own words) and `tf_peers` is deliberately absent with a gate saying why.
- **Name-based entity references rejected as unsafe.** Measured: `tf_messages_media.user_id` / `tf_messages_service_action.{user_id,chat_id,channel_id}` are deferred-nested-object residue holding 0 on essentially every row; `tf_store_buckets.channel_id` is a peer under a different name. A name-only rule emits guaranteed-empty relations. The catalog is the discriminator.
- **One hand-maintained list: `BASE_ENTITY` (8 bases).** Nothing in the DDL says which kinds a discriminator may hold — that's Telegram's type system. Default is deny (a base that names neither a peer nor a listed entity gets **no** reverse relation), because a missing accessor costs a lookup while a guaranteed-empty one costs a wrong reading. The closed-set gate keeps it honest.
- **The generated anchors are complete; the hand `TfUser`/`TfChat`/`TfChannel` carry only the mandate subset (2 each).** Asserted as an explicit measured split in `test_the_generated_anchor_is_the_complete_surface_and_the_hand_model_is_the_mandate_subset`, so it cannot rot silently.

### 7. Contradictions / things that contradict F3 or the plan

- **F3 understates the problem.** It frames the gap as "0 inbound FKs on three entities". The real gap is that **every generated relation was FK-derived by construction** — `ModelGenerator`'s own docblock said *"Relations come from declarations, never from a name"*, so the horizontal axis could not exist at all until a name-read mechanism was added with a type gate. I amended that docblock to state exactly where a name *is* read and what keeps it honest.
- **Layering inversion, deliberate and documented.** `src/Schema/Generated/Models/*` now imports `MeRezaRezaei\Teleframe\Mirror\Models\ResolvesEntityPeer` — generated layer pointing at hand layer. Forced by the ownership split; the alternative was a global `Relation::morphMap()` mutation, which is worse. One trait, no runtime cycle, stated in both files.
- **`TfDialog`'s six `tf_dialogs_*` accessors return `Builder`, not `Relation`** (`src/Teleframe/Mirror/Models/TfDialog.php:101-128`). `Model::isRelation()` returns false for a Builder, so `$dialog->notifySettings` silently yields `null`. That is **the operator's exact trap, already shipped**, in the mandate model. I did not fix it: converting them to `HasOne` breaks `$update->child()->create(...)` callers and is a behaviour change, not this slice.
- **Naming defect I introduced and caught:** I named the hand methods `peerTfDialogs`/`userIdTfUpdates`; the generator's rule (`studlyStem` strips the `tf_` prefix) emits `peerDialogs`/`userIdUpdates`. The two layers disagreed, defeating the greppability I documented. Renamed the hand side to match.
- **Not yet reconciled:** `docs/schema/model-relation-gap.md:1b` ("0 inbound FKs") is still true and stays true — these edges have no FKs by design. The doc's §1a claim "not one joins two different entities" remains true at the **constraint** layer and is now false at the **relation** layer.
