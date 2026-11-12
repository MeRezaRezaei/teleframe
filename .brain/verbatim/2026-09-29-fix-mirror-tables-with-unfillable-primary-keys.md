You are a Teleframe (PHP/Laravel Telegram MTProto package) coding agent in /home/me/Documents/projects/teleframe.

CHILD LEVEL: L1. You own ONE goal end to end: three mirror tables whose shipped primary key the ingest path can never fill. You MUST NOT expand beyond these three tables. You MAY spawn at most TWO nested subagents (L2) for narrow independent pieces. Do not nest deeper. Keep briefs SHALLOW — shallow-briefed agents return in 2-8 minutes; deep-nested ones ran 50+ minutes and got killed.

HARD RULE: every shell command MUST be wrapped `timeout -k 5 <seconds> <cmd>`. Exit 124 is a real reportable failure — name it, never loop on it.

THE GOAL. Three tables ship a primary key that no incoming data can supply, so every row destined for them silently never places. This was established earlier this session by running the real write path, and it is the same failure class as the nine tables that were never created (fixed earlier) — but a subtler one, because the table EXISTS, so nothing complains.

1. `tf_bot_infos` — shipped PK is `(account_id, id)`, per `src/Laravel/Migrations/2026_09_14_200041_create_tf_bots_tables.php:186-191`. But the `botInfo` constructor (TL:697) carries NO `id`. The migration's own comment documents the `id` as a designer key derived from the bot's `user_id`. Decompose emits `keying column 'bot_info_id' missing from payload` and the row is dropped.
2. `tf_saved_star_gifts` — shipped PK is `(account_id, id)`, per `2026_09_14_200040_create_tf_stars_business_tables.php:358-369`. The `savedStarGift` constructor (TL:2024) has no `id`; the real identity is a nested `StarGift.id`.
3. `tf_channel_participants` — shipped PK is `(account_id, channel_id, user_id)`, per `2026_09_14_200031_create_tf_channel_participants_tables.php:72-80`, but the resolver writes `(account_id, user_id)`. Here the `channel_id` exists only in the ENCLOSING context — `channels.channelParticipant.chats` (TL:785) — never in the channelParticipant constructor itself. Dropping `channel_id` from the PK would be data-losing (the same `user_id` legitimately appears in many channels), so this one needs CONTEXT PROPAGATION, not a key rename.

WHAT IS ALREADY KNOWN AND ALREADY RULED OUT — do not redo these:
- A key RENAME or an ALTER cannot fix (1) or (2). The value does not exist on the wire. Renaming a PK to a column that can never be filled is a WORSE defect than the one being fixed. An earlier agent reached this conclusion independently by running the write path.
- The catalog ALREADY has an explicit `"key"` mechanism, added earlier today: `MirrorTableEntry` takes an optional `?array $key`, `MirrorCatalog` reads it and REJECTS at load time any declared key that is neither a base column nor a constructor param, and `MirrorTableResolver::deriveKeyColumns()` honours it. The load-time rejection is deliberate and important: it stops the `key` field being used to paper over a key the payload cannot carry. Keep that invariant working.
- `tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php` already compares resolver key vs shipped PK for ALL 37 catalog tables and pins these three by name so the class cannot grow silently. Extend it, do not duplicate it.

YOUR JOB — establish the ground truth first, then decide:
1. For each of the three, read the actual constructor shape from the TL scheme (`src/Schema/schema/sources/*.tl` or the parsed scheme) and confirm, with file:line evidence, exactly which value is available on the wire and where it lives (top-level param vs nested field vs enclosing context).
2. For (1) and (2): determine what the CORRECT key is. For `tf_bot_infos` the migration comment says `id` derives from the bot's `user_id` — verify that against the constructor and against how the row is actually written. For `tf_saved_star_gifts`, the identity is a nested `StarGift.id` — verify the nesting. Then make the resolver produce that key, by whatever mechanism is honest (an EXPRESSED key DERIVATION — a way for a catalog entry to say "this key is the `id` of the nested `StarGift`" — not a new column invented to hold a value nobody has).
3. For (3): decide whether context propagation is in scope or is its own goal. If it needs a new mechanism threaded through the write path, say so and scope it honestly rather than shipping a partial fix that looks complete. A wrong-but-plausible fix here is worse than a documented deferral, because `channel_id` is load-bearing for tenant isolation.
4. The DELIVERABLE for whatever you fix: a test that a row ACTUALLY PLACES for each table you fix. Execute the real write path against the real shipped migration (use `tests/Store/ShippedStoreSchema.php::capsuleFor()`, which runs real migration files — do NOT hand-build sqlite tables; a test that constructs its own schema is a test of the author's imagination, a lesson this project has paid for repeatedly today). Assert the row is present afterwards, not that the SQL looks right. Prove it bites: with the old broken key, show the row is DROPPED; with your fix, show it lands. Paste both.

HARD CONSTRAINTS (enforced — a violation is a failure):
- `declare(strict_types=1);` at top of every PHP file. Every class `final`, one class per file.
- ZERO `preg_*()` in `src/Teleframe/**` and `src/Core/**` (phpstan `disallowedFunctionCalls`). Allowed in `src/Laravel/*`, `src/Schema/*`, `src/Bot/*`.
- PHPStan is scoped to `src/` only, level 5.
- Every public element needs a provenance docblock.
- NEVER-COMMIT / protected paths: `src/Schema/Generated/**` (the `regen-idempotence` CI job enforces this), `src/Laravel/Migrations/**` (the shipped DDL is the TRUTH — do not change it to make a row place; a migration header COMMENT is acceptable if a claim in it is false), `src/Laravel/Providers/TeleframeServiceProvider.php`, `src/Laravel/config/teleframe.php`, `src/Laravel/Console/RelayCommand.php`, all relay files, `docs/verbatim*`, `docs/evidence/*`, `docs/superpowers/**`.
- `docs/verbatim-goals.md` is append-only and main-agent-owned — do NOT touch it.
- SHARED WORKTREE: other agents may be working. `git status --short` may show files you did not write. Do NOT `git add -A`. Do NOT commit. Do NOT push. Do NOT revert or clean anything you did not create.

VERIFICATION — bounded and targeted only:
  timeout -k 5 300 vendor/bin/phpunit tests/Schema tests/Ingest 2>&1 | tail -30
  timeout -k 5 300 vendor/bin/phpstan analyse src --level=5 --no-progress 2>&1 | tail -20
  timeout -k 5 300 php bin/regenerate 2>&1 | tail -3   (twice — must be idempotent; paste both runs and prove the tree did not change on the second)
Do NOT run full `composer verify`, the full phpunit suite, or `TELEFRAME_PG=1` — those belong to GitLab CI, not a blocking terminal.

REPORT BACK (this exact structure, tight):
1. Per table: the constructor shape from the TL scheme (file:line), what value is available and where it lives (top-level / nested / enclosing), the shipped PK (file:line), and what the resolver writes today.
2. Your decision per table: fix it, or defer it with a named reason. For any deferral, say exactly what mechanism is missing and how big it is.
3. For each one you fixed: the mechanism you added, in plain terms — a reader should be able to tell from your report what a future catalog author must write to key such a table.
4. Every file changed, one line each.
5. The new tests' names, and the row-DROPPED-before / row-LANDS-after proof pasted verbatim.
6. phpunit + phpstan + regen-idempotence results, pasted.
7. Anything that contradicts this brief or the premise above — say so plainly rather than working around it. In particular, if the nested-value or context premise turns out to be wrong, say so with evidence.
8. Confirmation you edited no migration DDL, nothing under `src/Schema/Generated/**`, no `docs/**`, and staged/committed/pushed nothing.

I'll start by establishing ground truth from the code.

Ground truth established. Dispatching two shallow L2 read-only scouts while I implement the mechanism.

Now the mechanism. Adding an expressed key derivation to the catalog.

Now the catalog loader and its load-time guard:

Now the decomposer must fill a key column from its declared source:

Now extending the existing gate test (not duplicating it):

Now `isFillable` must honour the derivation:

Two real findings — including a pre-existing blocker the key fix alone does not resolve. Fixing both:

The duplicate is a test artifact — the before-run legitimately places the child `gift` row (its `id` comes from the union params), so re-writing the same fact collides. Separate schemas for before/after:

Now collecting the two L2 scouts:

Both scouts collected, all verification green. Report:

## 1. Ground truth per table

| table | TL constructor | where the identity lives | shipped PK | resolver wrote (before) |
|---|---|---|---|---|
| `tf_bot_infos` | `botInfo#4d8a0299` — `schema/sources/TL_telegram_v227.tl:697`. **No `id`.** Has `user_id:flags.0?long` | **top-level param** `user_id` (flags-conditional) | `(account_id, id)` — `2026_09_14_200041_create_tf_bots_tables.php:186-191` | `(account_id, bot_info_id)` — fabricated, no such column |
| `tf_saved_star_gifts` | `savedStarGift#41df43fc` — `TL_telegram_v227.tl:2024`. **No `id`.** Has `gift:StarGift` | **nested** — `StarGift.id` (`:1974` starGift / `:1975` starGiftUnique, both carry `id:long`) | `(account_id, id)` — `2026_09_14_200040_…:358-369` | `(account_id, saved_star_gift_id)` — fabricated |
| `tf_channel_participants` | six ctors `TL:766-771`. **No channel id in any.** `channels.channelParticipants` `TL:782` has `participants` + sibling `chats` | **enclosing context only** | `(account_id, channel_id, user_id)` — `2026_09_14_200031_…:72-80` | `(account_id, user_id)` |

The nested premise is **confirmed**: the stars migration's own comment already says *"inner StarGift id is the parent key (documented defer)"* — the DDL author knew, and the resolver never caught up.

## 2. Decisions

- **`tf_bot_infos` — FIXED.** Key is the ctor's own `user_id`.
- **`tf_saved_star_gifts` — FIXED.** Key is nested `StarGift.id`.
- **`tf_channel_participants` — DEFERRED, named.** It needs a `context` argument threaded through `decompose()` / `decomposeChildren()` / `ingest()`: **4 decompose call sites + 2 ingest call sites across 4 files** (`MirrorChunkDecomposer:105,115`, `MirrorUpdateIngester:61`, the gate test, `MirrorIngesterFactory:75`, `MirrorUpdateIngesterTest:159`), **plus** a routing path that does not exist — `channels.channelParticipants` is in no catalog `ctors` array, so `MirrorIngesterFactory:67-70` returns before decomposing. And there is **no existing context mechanism at all**: the only parent→child value transfer is the key-column copy at `MirrorFactDecomposer:193-201`. Worst of all, `chats` in `channels.channelParticipants` is the channel's chat list for display, **not** per-participant — so `channel_id` may not be recoverable from the result payload at all; it lives in the *request*. That is a design question, not a patch. Deferred with the gap now named in the gate test.

## 3. Mechanism added (what a catalog author writes)

An **expressed key derivation**: `key` says which column the shipped DDL keys on; `keyFrom` says where the value genuinely comes from.

```json
"tf_bot_infos":        { "key": ["id"], "keyFrom": {"id": "user_id"} }
"tf_saved_star_gifts": { "key": ["id"], "keyFrom": {"id": "gift.id"} }
```

`MirrorCatalog::assertDerivable()` checks the path against the TL scheme **at load**: one segment must be a real ctor param; two segments must be `fkField.param` where `fkField` is declared `FK→Type` on the entry and `param` is a real param of that type. Anything else throws. The load-time rejection that banned `key` from papering over is preserved — extended, not weakened.

## 4. Files changed

- `src/Schema/Mirror/MirrorTableEntry.php` — `?array $keyFrom` + `keySource()`.
- `src/Schema/Mirror/MirrorCatalog.php` — loads `keyFrom`; `assertDerivable()` + `fieldShape()`; a derived key column is accepted where a bare one is rejected.
- `src/Schema/Mirror/MirrorFactDecomposer.php` — `keyValue()` reads a key from its declared path; **plus an extra defect fixed**: the discriminator was written unconditionally, inserting a `constructor` column the DDL does not have on single-ctor tables (`SQLSTATE… no column named constructor`). Now written only when the table declares it.
- `src/Schema/schema/mirror-catalog.json` — `key`/`keyFrom` on the two tables.
- `tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php` — **extended, not duplicated**: the two tables leave the skip list and are now covered by the general resolver-key-equals-shipped-PK assertion; the unfillable-key test is repurposed as a guard that now expects `[]`; the remaining table is renamed/pinned as a *context* gap.
- `tests/Ingest/MirrorDerivedKeyPlacesRowTest.php` — **new**.

## 5. Tests + before/after proof

`test_bot_info_row_places_under_its_derived_key` · `test_saved_star_gift_row_places_under_its_nested_derived_key` · `test_a_derivation_the_payload_cannot_carry_is_rejected_at_load` · `test_a_deeper_derivation_path_is_rejected_at_load`

Each runs the **real shipped migrations** via `ShippedStoreSchema::capsuleFor()` — the "before" catalog is derived from the real JSON with `key`/`keyFrom` stripped, not hand-written. Proof, verbatim:

```
=========== BEFORE (catalog as it shipped: no key/keyFrom) ===========
tf_bot_infos           rows=0  clues=["tf_bot_infos: keying column 'bot_info_id' missing from payload — cannot place the fact", …]
                       fkClues=["tf_bot_infos: NOT NULL constraint failed … NOT NULL constraint failed: tf_bot_infos.id … insert into "tf_bot_infos" ("account_id", "has_preview_medias") values (7, 1)"]
tf_saved_star_gifts    rows=0  clues=["tf_saved_star_gifts: keying column 'saved_star_gift_id' missing from payload — cannot place the fact", …]
                       fkClues=["tf_saved_star_gifts: NOT NULL constraint failed … NOT NULL constraint failed: tf_saved_star_gifts.id …"]

=========== AFTER  (shipped catalog with the expressed derivation) ===
tf_bot_infos           rows=1  clues=[]  fkClues=[]
tf_saved_star_gifts    rows=1  clues=[…"tf_saved_star_gifts_gift: peer column 'released_by' missing from payload…"…]  fkClues=[]
```

Rows, not SQL. The residual star-gift clues are the union child legitimately missing flag-gated peers of `starGiftUnique`; the test asserts specifically that **no keying clue** appears and asserts the child `tf_saved_star_gifts_gift` row places under `id=9911`.

## 6. Verification

```
tests/Schema tests/Ingest     → Tests: 380, Assertions: 18988, Skipped: 1   OK
tests/Bus tests/Console tests/Laravel → Tests: 565, Skipped: 7   OK   (the constructor fix touches every ingest)
tests/Store tests/Teleframe   → Tests: 619, Skipped: 1   OK
phpstan analyse src --level=5 → [OK] No errors
regen run 1: regenerated: 3 files, 664 types, 1685 constructors, 799 methods, 0 tables, 0 deferred FKs (manifest hash aef6e07cc498)
regen run 2: regenerated: 3 files, 664 types, 1685 constructors, 799 methods, 0 tables, 0 deferred FKs (manifest hash aef6e07cc498)
             diff of `git status --short` between runs → IDENTICAL TREE
credential-guard: PASS (exit 0)
```

(I ran `tests/Bus tests/Console tests/Laravel tests/Store tests/Teleframe` beyond the brief's two dirs because the `constructor` fix is shared-path — flagging that rather than leaving it to CI.)

## 7. Things that contradict the brief

1. **The key was not the only blocker for these two tables.** Independently of the unfillable key, the decomposer wrote a `constructor` column into every parent row, and single-ctor tables (both of these) have no such column in the shipped DDL. The insert died with `no column named constructor` — `MirrorFactWriter` does not catch that, so it *rethrows*. So even with a perfect key these rows would never have placed. Fixed, because "the row actually places" was the deliverable; a deferral here would have made the deliverable a lie.
2. **Fixing the key does not make these facts ARRIVE.** `botInfo` and `savedStarGift` never appear as a top-level `'_'` ctor anywhere in the bus — they live in `userFull.bot_info` (`TL:263`), `chatFull.bot_info` (`TL:107`), `channelFull.bot_info` (`TL:108`), `payments.savedStarGifts.gifts` (`TL:2026`) — and **no catalog entry declares `FK→BotInfo`, `FK→SavedStarGift` or `FK→ChannelParticipant`**. So `MirrorIngesterFactory:67-70` still returns before decomposing any of them. The key is now correct and the write path places the row; the *routing* that delivers these payloads to it is a separate, larger gap (catalog topology + vector unwrapping) that I did not touch — it is outside "three tables whose PK the ingest path cannot fill" and would change which child tables exist. **Name it as the next goal.**
3. `chats` in `channels.channelParticipants` is not per-participant, so the brief's "context propagation" framing for (3) is not sufficient on its own — there may be no `channel_id` in the result payload at all.

## 8. Confirmations

No migration DDL edited. Nothing under `src/Schema/Generated/**`. Nothing under `docs/**`. No relay/provider/config file. Nothing staged, committed or pushed. `git status --short` shows only the six files in §4 plus one new test — `AGENTS.md` was already modified in the worktree before I started and I did not touch it.
