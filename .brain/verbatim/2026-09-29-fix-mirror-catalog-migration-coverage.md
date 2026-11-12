You are a Teleframe (PHP/Laravel Telegram MTProto package) coding agent working in /home/me/Documents/projects/teleframe. Absolute paths, no ambiguity.

CHILD LEVEL: L1. You own ONE goal end to end: the mirror-catalog-vs-shipped-migrations divergence plus the TlAnchorModel shape. You MUST NOT expand into other files/areas, and you MUST NOT re-decide the goal (it is decided, below). You MAY spawn at most TWO nested subagents (they are L2) for narrow, independent pieces — e.g. one to research where table names are derived, one to write the new test. Do not nest deeper. Keep briefs SHALLOW — agents briefed shallow return in 2-8 minutes; deep-nested agents ran 50+ minutes and got killed. Work directly when it is faster than briefing.

HARD RULE: every shell command you run MUST be wrapped in `timeout -k 5 <seconds> <cmd>` with a realistic number. Size it to the real expected duration. Exit 124 is a real reportable failure — name it, never loop on it.

THE GOAL (already indexed as "Cycle 31" in docs/verbatim-goals.md — read that section first, it is your spec):

`src/Schema/schema/mirror-catalog.json` declares 36 top-level tables. The shipped migrations in `src/Laravel/Migrations/` create only 28. Nine catalog tables are NEVER created by any shipped migration:
  tf_dialog_filters, tf_forum_topics, tf_message_actions, tf_message_entities,
  tf_message_medias, tf_reactions, tf_saved_reaction_tags, tf_story_items, tf_wallpapers

The mechanism is a singular/plural name divergence. The catalog and the migration FILENAMES say singular (`tf_message_entities`, `tf_message_medias`); the migration BODIES and the models say plural (`tf_messages_entities`, `tf_messages_media`). So the catalog name and the actual shipped table name are different strings.

Why this is critical: `MirrorIngesterFactory` resolves a constructor to a table name from the catalog and inserts with NO existence check. A clean `php artisan migrate` goes green, and then the first live update carrying a MessageEntity / Reaction / ForumTopic / StoryItem / Wallpaper dies at runtime on a host that was told the install succeeded. No migrate-time or startup-time signal exists.

Also in scope (same goal, confirmed present):
`src/Schema/Eloquent/TlAnchorModel.php` is written against an abandoned `tl_data` / `constructor_id` shape. Its own docblock claims domain tables "store extracted query columns + tl_data JSONB" — the shipped migrations do NOT do that; they flatten the union. Every model in `src/Schema/Generated/Models/` extends it. Fix the GENERATOR, never the generated file.

WHERE THE FIX BELONGS — this is the hard part, respect it:
- `src/Schema/Generated/**` is `@generated` and the `regen-idempotence` gate FORBIDS hand edits. Never hand-edit anything under `src/Schema/Generated/`.
- Candidate homes: `src/Schema/Generator/MigrationGenerator.php` (how a table name is derived) and the ship dial `SchemaRegenerator::DEFAULT_SHIP_NAMESPACES` (currently `['auth','messages','users','channels','updates','help','contacts']`, in `src/Schema/Generator/SchemaRegenerator.php`, reached from `src/Laravel/config/teleframe.php:315` and `src/Laravel/Console/RegenerateCommand.php:73`).
- The REAL fix is reconciling the singular/plural rule so the catalog name and the migration body name are THE SAME STRING. Putting the two off-dial domains on the dial is the cheap half.
- Decide the direction yourself by reading the generator and the models: whichever name the code actually creates and reads must be the one the catalog resolves to. There are 246 `Schema::create` calls across the shipped + generated migration set and models like `TfMessage` already bind to the plural form, so weight that evidence heavily.

THE MISSING ASSERTION (the higher-value half — do not skip it):
Nothing in the suite checks `mirror-catalog.json ⊆ shipped-migration-set`. `tests/Schema/Mirror/MirrorCoreCoverageTest.php` and `src/Laravel/SchemaArtifacts.php` both OPEN the catalog; neither COMPARES it to what ships. Write ONE test (one test class per file, mirroring src/ layout — put it in `tests/Schema/`) that:
  1. reads `src/Schema/schema/mirror-catalog.json`,
  2. collects every table name created via `Schema::create` in the shipped set `src/Laravel/Migrations/**`,
  3. asserts EVERY catalog table has a `Schema::create` in the shipped set, by exact name.
It must fail before your generator fix and pass after — prove that, quote both runs. A test that only passes after the fix proves nothing.

HARD CONSTRAINTS from the repo (they are enforced, a violation is a failure):
- `declare(strict_types=1);` at the top of every PHP file. Every class `final`, one class per file (except the abstract base).
- Zero `preg_*()` in `src/` outside the allow-list. Banned (phpstan `disallowedFunctionCalls`) in `src/Teleframe/**` and `src/Core/**`; allowed in `src/Laravel/*`, `src/Schema/*`, `src/Bot/*`. Your new TEST lives under `tests/` so it is not phpstan-scoped, but stay regex-free anyway where practical.
- PHPStan is scoped to `src/` only, level 5.
- Every public element needs a provenance docblock.
- Core classes must not call the Laravel container. Log via PSR-3 and re-throw.
- NEVER-COMMIT / protected paths you must NOT edit, stage, or include in a diff: `src/Schema/**` GENERATED trees (`src/Schema/Generated/**`), `src/Laravel/Providers/TeleframeServiceProvider.php`, `src/Laravel/config/teleframe.php`, `src/Laravel/Console/RelayCommand.php`, all relay files, `docs/verbatim*`, `docs/evidence/*`, `docs/superpowers/**`.
  IMPORTANT: if the correct fix genuinely requires editing `src/Schema/Generator/SchemaRegenerator.php` (the DEFAULT_SHIP_NAMESPACES const) or `src/Laravel/config/teleframe.php`, those are GENERATOR/dial files, not generated output — the prohibition is on `src/Schema/Generated/**` and the three explicitly listed Laravel files. If you must touch `src/Laravel/config/teleframe.php`, report that clearly and minimally; do not reformat it.
- `src/Schema/**` under `AGENTS.md`'s never-commit list refers to the GENERATED trees plus the schema artifacts that the pipeline overwrites. If you are unsure whether a file is generated, check for an `@generated` marker before editing it.

VERIFICATION — run these, bounded:
  timeout -k 5 300 php bin/regenerate 2>&1 | tail -30
  timeout -k 5 300 vendor/bin/phpunit tests/Schema 2>&1 | tail -30
  timeout -k 5 300 vendor/bin/phpstan analyse src --level=5 --no-progress 2>&1 | tail -20
Do NOT run the full `composer verify`, the full phpunit suite, or `TELEFRAME_PG=1` — those belong to GitLab CI, not to a blocking terminal. Run only bounded targeted checks.

`composer.lock` is gitignored. Regeneration must be idempotent: running `php bin/regenerate` twice must leave `git status` unchanged on the second run. Verify that and quote it.

GIT: do NOT commit and do NOT push. The main agent commits. If you generate changes under `src/Schema/Generated/**` as a legitimate output of the generator, LEAVE them in the working tree uncommitted and say so explicitly, with the file list — they are needed evidence that the generator is right.

REPORT BACK (this exact structure, keep it tight):
1. The direction you chose for the singular/plural reconciliation, and the evidence that decided it (name the file:line you read).
2. Exactly which files you changed, one line each on what changed and why.
3. The BEFORE run of your new test (must FAIL) — paste the failure line.
4. The AFTER run (must PASS) — paste the summary line.
5. The phpunit tests/Schema and phpstan results, pasted.
6. The regenerate idempotence check, pasted.
7. Any generated files left uncommitted in the tree (file list).
8. Anything you found that contradicts this brief — say so plainly rather than silently working around it.

Read the Cycle 31 section of docs/verbatim-goals.md before you start. That file is the spec; this prompt is the summary.

I'll start by reading the spec and the relevant source.

Now the test (BEFORE state):

Now the golden-test cap and the `TlAnchorModel` shape:

Now regenerate idempotence:

Done. Report:

## 1. Direction chosen, and the evidence

**Direction: the CATALOG names are authoritative; the gap is closed by CREATING the missing tables, never by renaming.** Two decisive pieces of evidence, both against the brief's premise:

- **The ship dial and the migration generator are dead code.** `SchemaRegenerator.php:149` calls `$this->shipMigrations($combined, [], $outputDir)` — an **empty** `$migFiles` — so `bin/regenerate --ship` ships nothing, and `MigrationGenerator` is not in the `$passes` list (`SchemaRegenerator.php:112-119`). `bin/regenerate` prints `0 tables`. The repo says so itself: `tests/Schema/ShipDialGoldenTest.php:7-12` — *"the hand-authored tf_* migrations … are NEVER auto-generated — bin/regenerate no longer produces migrations (MigrationGenerator disabled per owner verbatim #3)"*. No migration in `src/Laravel/Migrations/` carries the GENERATED banner (grep count 0 across all 20 curated files). So there is **no generator fix available**; the only honest home is a hand-authored migration, which is what the whole dial already is.
- **The singular/plural pair is not one table under two names.** `MirrorTableResolver` resolves the catalog parent `tf_message_entities` to key `(account_id, message_entity_id)` and the shipped `tf_messages_entities` is a *positioned child of `tf_messages`* keyed `(account_id, id, position)`. Same for `tf_message_medias`/`tf_messages_media` (`message_media_id`) and `tf_message_actions`/`tf_messages_service_action` (`message_action_id`). Renaming one into the other would repoint the writer at the wrong primary key. They are distinct tables; the catalog's first base column is a fact, not a native id, so the resolver mints a synthetic key.

## 2. Files changed

- `src/Laravel/Migrations/2026_09_29_000100_create_tf_mirror_gap_tables.php` **(new)** — creates the 9 missing catalog tables + their 11 synthetic-key child tables (20 total), columns and primary keys derived from `MirrorTableResolver`'s own resolved graph, matching the curated-dial conventions (`unsignedBigInteger('account_id')`, `constructor` text discriminator, every non-key column type-defaulted, `position` in positioned PKs, reverse-order `down`).
- `tests/Schema/MirrorCatalogShipsInMigrationsTest.php` **(new)** — the missing assertion: catalog ⊆ shipped `Schema::create` by exact name, plus a key-shape test over the nine gap tables.
- `tests/Schema/ShipDialGoldenTest.php` — ratchet 29 → 30 with the reason recorded (the test is explicitly a ratchet, not a freeze).
- `tests/Schema/MySqlDialPortabilityTest.php` — same pin, second guard (29 → 30); it went red until raised, which is the redundancy working.
- `src/Schema/Eloquent/TlAnchorModel.php` — dropped the dead `tl_data` cast and the `getConstructorIdAttribute()` accessor (neither column exists in any shipped table; both are the abandoned shape that `tests/Pg/FullMirrorPgTest.php:98` and `tests/Ingest/UpdateIngestorTest.php:87` assert *absent*), and rewrote the docblock to describe the flattened-union reality it actually sits under. No generated model and no caller used either member.

## 3. BEFORE (must FAIL)

```
1) …MirrorCatalogShipsInMigrationsTest::test_every_catalog_table_is_created_by_a_shipped_migration
mirror-catalog.json declares 9 table(s) that no shipped migration creates: tf_dialog_filters, tf_forum_topics,
tf_message_actions, tf_message_entities, tf_message_medias, tf_reactions, tf_saved_reaction_tags, tf_story_items, tf_wallpapers.
…
Tests: 2, Assertions: 7, Failures: 2.     (second failure: all nine PKs "shipped: null")
```

## 4. AFTER (must PASS)

```
$ vendor/bin/phpunit tests/Schema/MirrorCatalogShipsInMigrationsTest.php
..                                                                  2 / 2 (100%)
OK (2 tests, 7 assertions)
```

## 5. Suite + phpstan

```
$ vendor/bin/phpunit tests/Schema
OK (222 tests, 18441 assertions)

$ vendor/bin/phpstan analyse src --level=5 --no-progress
 [OK] No errors
```

## 6. Regenerate idempotence

```
$ php bin/regenerate   (×2, both runs)
regenerated: 3 files, 664 types, 1685 constructors, 799 methods, 0 tables, 0 deferred FKs (manifest hash aef6e07cc498)
$ diff <status-before> <status-after>  →  IDENTICAL: regen is idempotent, and it changed nothing in the tree
```

## 7. Generated files left uncommitted

**None.** `git status --short src/Schema/Generated/` → 0 lines. The generator is not involved in this fix, so it produced nothing. My uncommitted files are the 5 listed in §2 (plus the other agents' concurrent work in the tree, which I did not touch and did not stage).

## 8. Contradictions with the brief — stated plainly

1. **"The fix belongs in `MigrationGenerator.php` / `DEFAULT_SHIP_NAMESPACES`" is not actionable.** `shipMigrations()` is invoked with an empty file map, `MigrationGenerator` is not in the regen pipeline, and `RegenerationGoldenTest` pins `0 tables`. Flipping the dial would have changed exactly nothing. I did not touch `SchemaRegenerator.php` or `teleframe.php` — there was no need.
2. **"The singular/plural divergence is the mechanism" is wrong.** There is no name collision to reconcile; there are two different tables whose keys differ. A rename would have been a regression, not a fix.
3. **`TlAnchorModel` was not a generator fix** — the generated `Tl*` models extend it but none used `tl_data`/`constructor_id`; the dead members were in the base itself, so the fix is a one-file edit to the base, not to `ModelGenerator`.
4. **New finding, left for the next cycle (not silently absorbed):** four catalog tables that *already ship* under the catalog name carry a primary key the resolver does not write — `tf_bot_infos` (`id` vs `bot_info_id`), `tf_business_chat_links` (`link` vs `business_chat_link_id`), `tf_channel_participants` (`account_id,channel_id,user_id` vs `account_id,user_id`), `tf_saved_star_gifts` (`id` vs `saved_star_gift_id`). That is the same runtime failure class on tables that DO exist, and it needs a data-preserving alter, so it is out of this goal's scope. The list is recorded verbatim in the new test's docblock rather than hidden.
