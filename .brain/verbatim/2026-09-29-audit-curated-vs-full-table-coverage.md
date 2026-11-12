READ-ONLY AUDIT. Repo: /home/me/Documents/projects/teleframe (PHP/Laravel package). DO NOT write/edit ANY file. DO NOT git add/commit/push/checkout/stash. DO NOT touch AGENTS.md. NEVER read .env and never print any session string or credential value. DO NOT run the full test suite, `composer verify`, `php artisan migrate`, or connect to any database. Every bash command MUST be wrapped in a real timeout, e.g. `timeout -k 5 30 <cmd>`. Do NOT read the doctrine files. Be fast and shallow — target at most ~15 tool calls, then report. No praise, no narrative.

YOUR SCOPE: **CURATED vs FULL TABLE COVERAGE** only. Do not audit model fillable/casts, and do not audit index coverage of the ingest hot path — another agent does those.

TASK: Does a fresh `php artisan migrate` on a clean database create EVERY table the code actually writes to?
1. Build the SET OF TABLES CREATED by shipped migrations: grep every `Schema::create('<name>'` in src/Laravel/Migrations/ (note: several migration files create many tables each, and `Schema::create` may be called with a variable — check).
2. Build the SET OF TABLES THE CODE WRITES TO. Sources: `DB::table('...')`, `->table('...')`, `->setTable('...')`, `$table`/`protected $table` on models, and critically the MIRROR WRITE PATH — find the mirror/fact table-name derivation in src/Teleframe/Mirror/** (look for a Naming class / table-name builder / CTOR_DOMAIN_OVERRIDES) and figure out what table names that machinery can emit, e.g. `tf_<domain>_<fact>` child tables. If the derivation is programmatic, reason about which `tf_*` table names it can produce and check each against the migration-created set.
3. Report: (a) EVERY table the code writes to that NO shipped migration creates — this is the headline finding; (b) every shipped migration creating a table that nothing in src/ ever reads or writes (orphan table).
Be careful to distinguish genuinely-orphaned tables from tables only reached by the dynamic mirror naming machinery.

METHOD: `timeout -k 5 60 graphify query "mirror table naming write path schema create"` once, then grep/read directly. To get the created set efficiently: `timeout -k 5 30 grep -rhoP "Schema::create\('\K[a-z0-9_]+" src/Laravel/Migrations/ | sort -u`.

CONSTRAINTS: src/Teleframe/** and src/Core/** are STRICTLY ZERO-REGEX — never propose a regex fix there. NEVER propose editing an @generated file (src/Schema/Generated/** and the curated ship-dial migrations under src/Laravel/Migrations/ that are produced by `bin/regenerate`). If a missing table/column belongs in generated output, name the GENERATOR under src/Schema/Generator/ (or the Generator dir wherever it lives) that must change to emit it, rather than editing the migration by hand.

OUTPUT FORMAT: terse. (a) missing tables as a list with `file:line` of the code that writes them and the naming-derivation site, each prefixed CRITICAL/HIGH; (b) orphan tables list, prefixed OK/LOW; then one line: "NUGGETS: ...". No prose.

I'll start with the graphify query and grep the created set in parallel.

Found two candidate misses already (`tf_wallpapers`, `tf_stories`). Now let me diff the full mirror catalog against the created set.

## (a) Missing tables — written to, never created

**CRITICAL — 9 mirror catalog parent tables have NO shipped migration.** A fresh `php artisan migrate` on a clean DB does not create them; the runtime mirror write path reaches them unconditionally.

Write site: `src/Laravel/MirrorIngesterFactory.php:66-73` (`$catalog->tableForCtor($ctor)` → `$entry->tfName`, no existence check) → `src/Schema/Mirror/MirrorTableResolver.php:44` `resolveAll()` → `MirrorFactWriter`/`MirrorFactDecomposer` (`src/Schema/Mirror/MirrorFactDecomposer.php:57`, `:123`).
Naming-derivation site: `src/Schema/schema/mirror-catalog.json` (36 keys) loaded by `src/Schema/Mirror/MirrorCatalog.php:19-27`.

| table | catalog TL type |
|---|---|
| `tf_dialog_filters` | `DialogFilter` |
| `tf_forum_topics` | `ForumTopic` |
| `tf_message_actions` | `MessageAction` |
| `tf_message_entities` | `MessageEntity` |
| `tf_message_medias` | `MessageMedia` |
| `tf_reactions` | `Reaction` |
| `tf_saved_reaction_tags` | `SavedReactionTag` |
| `tf_story_items` | `StoryItem` |
| `tf_wallpapers` | `WallPaper` / `WallPaperSolid` |

**CRITICAL — 8 declared child tables (facts) with NO shipped migration**, derived at `src/Schema/Mirror/MirrorTableResolver.php:86-91` (`foreach ($entry->children …) appendChild()`, comment: *"every one becomes a child table"*):
`tf_dialog_filters_emoticon`, `tf_dialog_filters_color`, `tf_message_medias_photo`, `tf_message_medias_ttl_seconds`, `tf_message_medias_video`, `tf_saved_reaction_tags_title`, `tf_wallpapers_settings`, and **`tf_messages_rich_message`** (parent `tf_messages` — the *live hot path*, union-decomposed `Message`).

**HIGH — 2 domain tables: model exists, migration never shipped.**
`tf_stories` (`src/Schema/Generated/Models/TlStory.php:18`) and `tf_wallpapers` (`src/Schema/Generated/Models/TlWallpaper.php:17`).
Generator: `MigrationGenerator::DOMAIN_BUILDERS` (`src/Schema/Generator/MigrationGenerator.php:47-48`) has `stories`/`wallpapers` and `MigrationGenerator::generate():56-67` emits them — they are simply **not on the ship dial**. Dial gate: `config('teleframe.ship_namespaces')` → `src/Laravel/Console/RegenerateCommand.php:66-70` → `SchemaRegenerator::shipMigrations()` (`src/Schema/Generator/SchemaRegenerator.php:206`). Fix the dial (`src/Laravel/config/teleframe.php:315`), not the migration by hand.

**HIGH — naming collision, not a gap but breaks the join.** Migration filenames say `tf_message_entities` / `tf_message_medias` (`2026_09_14_200011_…`, `2026_09_14_200012_…`) but the bodies create `tf_messages_entities` (`…200011:22`) and `tf_messages_media` (`…200012:25`) — the singular catalog names. The FK/mirror layer will look for the singular names that do not exist. Same divergence is why the singular tables read as "missing".

## (b) Orphan tables

**OK** — no genuine orphan found. The four that look unreferenced are reached dynamically: `tf_backfill_cursors` (`src/Teleframe/Backfill/EloquentCursorStore.php:49`), `tf_messages_reply_markup_rows` / `_buttons` (union child of `replyMarkup`), `tf_messages_service_saved_peer_id` (union child of `MessageService`). Every other created table maps to a `protected $table` in `src/Schema/Generated/Models/**` or `src/Teleframe/Mirror/Models/**`, or to a catalog parent/child.

**LOW** — `tg_update_routing` is created by `2026_09_14_000001` and used, but it duplicates the `tf_update_routing` family naming; both exist in migrations. `telegram_apps` / `telegram_accounts` / `tl_user_bindings` are live (model `$table`) despite being outside the `tf_` mirror dialect.

NUGGETS: the mirror write path is **catalog-driven and unguarded** — it trusts `mirror-catalog.json` to be a subset of the shipped migration set, and nothing asserts that, so every table above fails at runtime on a clean DB, not at migrate time; the missing-9 is a *ship-dial* bug (namespace membership), not a missing `ddl*()` method, and the singular/plural drift between migration filenames and `Schema::create` bodies is the tell that the hand-curated `200011/200012` files were written against a different name generation than the one now shipping.
