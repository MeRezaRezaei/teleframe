READ-ONLY audit. Repo: /home/me/Documents/projects/teleframe. NEVER write/edit any file. NEVER run `git add/commit/push/checkout/stash`. Other agents are editing this tree. NEVER connect to a database. NEVER run the full suite, `composer verify`, or `php artisan migrate`. Every command MUST have a timeout, e.g. `timeout -k 5 30 grep ...`.

CHILD LEVEL: L2. You do EXACTLY this one slice and nothing else. Do not re-plan, do not widen into migration-file auditing, do not spawn further subagents.

SLICE: **Eloquent models, factories, and index/scale drift.**

Models to audit: `src/Laravel/Models/TfAccount.php`, `src/Laravel/Models/UpdateRoutingRule.php`, plus every model under `src/Schema/Mirror/Models/`, `src/Schema/Eloquent/`, `src/Schema/Generated/Models/`, `src/Teleframe/Mirror/Models/`, `src/Teleframe/Vault/`, `src/Teleframe/Identity/`, `src/Teleframe/BotMap/`. Find them, don't assume the list.

CONTEXT: a recent fix set `$incrementing = false` on `UpdateRoutingRule` because its table column is not an auto-increment id. Your job is to find OTHER models with the same class of mismatch, and more generally model↔schema drift.

For EACH model:
1. `$table` — does the migration set create it? cross-check the create in `src/Laravel/Migrations/`.
2. Every `$fillable` / `$guarded` attribute — is there a real COLUMN for it in the migration that creates the table? List any fillable column with no column. Also any COLUMN the migration creates that no code ever writes or reads (dead column) — grep to prove.
3. Every `casts()` entry — is the attribute a real column? A cast on a virtual/derived attribute is fine (note it); a cast on a nonexistent column causes an SQL error on select in strict setups. Flag missing `$fillable` for a casted column too (mass-assignment silent drop).
4. `protected $primaryKey`, `$incrementing`, `$keyType` — compare against the ACTUAL column type in the migration (`$table->id()` / `bigIncrements` = incrementing true + int keyType; `$table->bigInteger('id')` primary without autoincrement = `$incrementing = false`; a string/UUID primary = `$keyType = 'string'`). List every model whose primary-key declaration contradicts the migration. THIS IS THE HIGH-VALUE CHECK.
5. `encrypted` casts — the project rule is that secret-bearing attributes MUST be `encrypted`. Find every attribute named like a secret (session, session_string, token, api_key, secret, password, auth_key, phone, cookie, key) on any model, and report which are encrypted and which are not. Prove with the model line and the migration line (is the column TEXT or is there a `vault`/`tf_` secrets table?).
6. `$hidden` — is every secret-bearing attribute (from step 5) also in `$hidden` so `toArray()`/JSON never leaks it? Report gaps.
7. `$casts` timestamps/`$timestamps = false` mismatch with the migration's `timestamps()`.
8. Soft deletes: `SoftDeletes` trait + `deleted_at` column present in the migration?
9. FACTORIES: for each model, does a factory exist (`database/factories/`, `src/Schema/Generated/Factories/`, or inline `newFactory()`)? List models with NO factory. Then for each factory that exists, check it produces values the migration's constraints accept: NOT NULL columns with no default that the factory omits, `unique()` columns where the factory uses a constant, `boolean` columns given strings, enum/check constraints, date columns. Quote both lines.
10. INDEXES/SCALE — the ingest hot path. Find the actual lookup queries in `src/Teleframe/Ingest/**` (UpdateIngestor, UpdateRoutingCache, UpdateRouter) and the routing lookup, then check `src/Laravel/Migrations/2026_09_14_000001_create_tg_update_routing_table.php` and the updates/messages tables for an index that supports each `where()`. Report every hot-path `where()` column with NO index. Also: is a UNIQUE constraint present where duplicates are actually possible (e.g. routing rules, backfill cursors, store buckets, account/peer pairs), or missing where required? And is any UNIQUE present on a column that legitimately repeats (a false unique that will break ingest at volume)?

Use `graphify query "<question>"` first where it helps (graphify-out/graph.json exists), then confirm with grep/read. PROVE every finding with a quoted line from BOTH the model/migration and the using code.

REPORT BACK, terse, exactly these sections:
- `CRITICAL` — model/migration mismatch that makes a first real host wrong or a query fail, with file:line, the contradiction, symptom, minimal fix, and whether the fix belongs in a GENERATOR (`src/Schema/Generator/Model/**`, `ModelGenerator.php`, `FactoryGenerator.php`, `MigrationGenerator.php`) or the hand-authored model
- `HIGH` — model/schema drift, missing hot-path index, false/duplicate-able unique
- `DEAD` — model nothing instantiates, column nothing reads (with grep proof)
- `NUGGETS` — 3 one-liners
Say "none found" plainly where there is nothing. Do NOT manufacture findings. No praise.

I'll start by mapping the actual model surface, then audit against migrations.

## Objective
- Conduct a read-only L2 audit of Eloquent models, factories, and index/scale drift in `/home/me/Documents/projects/teleframe`.
- Identify model/schema mismatches—especially incorrect primary-key metadata—plus factory, secret-cast, dead-column, hot-path index, and uniqueness issues.

## Important Details
- NEVER write/edit files or run `git add/commit/push/checkout/stash`; other agents are editing the tree.
- NEVER connect to a database or run the full suite, `composer verify`, or `php artisan migrate`.
- Every command must have a timeout, e.g. `timeout -k 5 30 grep ...`.
- Do not replan, widen scope, audit migration files generally, or spawn subagents.
- Audit `src/Laravel/Models/TfAccount.php`, `src/Laravel/Models/UpdateRoutingRule.php`, and all actual models under `src/Schema/Mirror/Models/`, `src/Schema/Eloquent/`, `src/Schema/Generated/Models/`, `src/Teleframe/Mirror/Models/`, `src/Teleframe/Vault/`, `src/Teleframe/Identity/`, and `src/Teleframe/BotMap/`; find the exact list rather than assume it.
- High-value check: compare every model’s `$primaryKey`, `$incrementing`, and `$keyType` with the creating migration.
- Also check fillable/guarded columns, casts, encrypted/hidden secrets, timestamps, soft deletes, factories/constraints, ingest lookup indexes, required uniqueness, and false uniqueness.
- Use `graphify query "<question>"` first where useful, then confirm with grep/read.
- Every finding needs quoted proof from both model/migration and using code.
- Final report must contain exactly `CRITICAL`, `HIGH`, `DEAD`, and `NUGGETS`; say `none found` plainly where applicable and do not manufacture findings.

## Work State
### Completed
- Began model-surface discovery with a timeout-bounded `find`; output was truncated and included non-model PHP classes.
- Listed `src/Laravel/Migrations/`; confirmed routing and major generated-table migrations, including:
  - `2026_09_14_000001_create_tg_update_routing_table.php`
  - `2026_09_14_200010_create_tf_messages_tables.php`
  - `2026_09_14_200030_create_tf_updates_tables.php`
- No files changed and no findings finalized.

### Active
- Enumerating the exact model set and mapping each `$table` to its creating migration.
- Audit has not yet reached factory, secret-cast, dead-column, or ingest index/scale verification.

### Blocked
- (none)

## Next Move
1. Run focused `graphify query` searches, then use timeout-bounded `grep`/reads to enumerate actual Eloquent model classes and inspect their table, key, fillable/guarded, casts, hidden, timestamps, and soft-delete declarations.
2. Cross-check each model against its migration, then audit factories and `src/Teleframe/Ingest/**` lookup predicates against routing/updates/messages indexes and uniqueness constraints.

## Relevant Files
- `/home/me/Documents/projects/teleframe/src/Laravel/Models/TfAccount.php`: explicitly in-scope hand-authored model.
- `/home/me/Documents/projects/teleframe/src/Laravel/Models/UpdateRoutingRule.php`: explicitly in-scope; recent fix set `$incrementing = false`.
- `/home/me/Documents/projects/teleframe/src/Schema/Mirror/Models/`: in-scope model directory.
- `/home/me/Documents/projects/teleframe/src/Schema/Eloquent/`: contains model bases/helpers found by initial search.
- `/home/me/Documents/projects/teleframe/src/Schema/Generated/Models/`: generated models found by initial search.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Mirror/Models/`: in-scope model directory.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Vault/`: in-scope secret/vault code.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Identity/`: in-scope identity code.
- `/home/me/Documents/projects/teleframe/src/Teleframe/BotMap/`: in-scope bot/secret code.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/`: authoritative table definitions.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_000001_create_tg_update_routing_table.php`: routing schema and indexes.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Ingest/`: hot-path lookup queries to audit.
- `/home/me/Documents/projects/teleframe/database/factories/`: factory search location.
- `/home/me/Documents/projects/teleframe/src/Schema/Generated/Factories/`: generated factory search location.
- `/home/me/Documents/projects/teleframe/src/Schema/Generator/Model/`, `/home/me/Documents/projects/teleframe/src/Schema/Generator/ModelGenerator.php`, `/home/me/Documents/projects/teleframe/src/Schema/Generator/FactoryGenerator.php`, `/home/me/Documents/projects/teleframe/src/Schema/Generator/MigrationGenerator.php`: determine whether fixes belong in generators.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

I'll continue the read-only audit. Let me enumerate the actual model set first.

## Objective
- Conduct a read-only L2 audit of Eloquent models, factories, and index/scale drift in `/home/me/Documents/projects/teleframe`.
- Identify model/schema mismatches—especially incorrect primary-key metadata—plus factory, secret-cast, dead-column, hot-path index, and uniqueness issues.

## Important Details
- NEVER write/edit files or run `git add/commit/push/checkout/stash`; other agents are editing the tree.
- NEVER connect to a database or run the full suite, `composer verify`, or `php artisan migrate`.
- Every command must have a timeout, e.g. `timeout -k 5 30 grep ...`.
- Do not replan, widen scope, audit migration files generally, or spawn subagents.
- Enumerate the exact model set; do not assume all files in a model directory or broad inheritance grep results are actual Eloquent models.
- Audit `src/Laravel/Models/TfAccount.php`, `src/Laravel/Models/UpdateRoutingRule.php`, and actual models under `src/Schema/Eloquent/`, `src/Schema/Generated/Models/`, `src/Teleframe/Mirror/Models/`, `src/Teleframe/Vault/`, `src/Teleframe/Identity/`, and `src/Teleframe/BotMap/`.
- High-value check: compare every model’s `$primaryKey`, `$incrementing`, and `$keyType` with its creating migration.
- Also check fillable/guarded columns, casts, encrypted/hidden secrets, timestamps, soft deletes, factories/constraints, ingest lookup indexes, required uniqueness, and false uniqueness.
- Use `graphify query "<question>"` first where useful, then confirm with grep/read.
- Every finding needs quoted proof from both model/migration and using code.
- Final report must contain exactly `CRITICAL`, `HIGH`, `DEAD`, and `NUGGETS`; say `none found` plainly where applicable and do not manufacture findings.

## Work State
### Completed
- Began read-only model-surface discovery; no files changed and no findings finalized.
- Listed `src/Laravel/Migrations/`, including:
  - `2026_09_14_000001_create_tg_update_routing_table.php`
  - `2026_09_14_200010_create_tf_messages_tables.php`
  - `2026_09_14_200030_create_tf_updates_tables.php`
- Ran timeout-bounded inheritance discovery:
  - `timeout -k 5 30 grep -rln "extends Model\\|extends \\\\Illuminate\\\\Database\\\\Eloquent\\\\Model\\|extends MirrorModel\\|extends TfModel" src/ --include=*.php | sort`
- Initial inheritance candidates include:
  - `src/Laravel/Models/TfAccount.php`
  - `src/Laravel/Models/UpdateRoutingRule.php`
  - `src/Schema/Eloquent/TfMirrorModel.php`
  - `src/Schema/Eloquent/TlAnchorModel.php`
  - `src/Teleframe/Identity/TgUser.php`
  - `src/Teleframe/Identity/TlUserBinding.php`
  - `src/Teleframe/Store/Index/Models/TfStoreBackupRun.php`
  - `src/Teleframe/Store/Index/Models/TfStoreBucket.php`
  - `src/Teleframe/Store/Index/Models/TfStoreMedia.php`
  - `src/Teleframe/Store/Index/Models/TfStoreObject.php`
  - `src/Teleframe/Vault/TelegramAccount.php`
  - `src/Teleframe/Vault/TelegramApp.php`
- Broad grep also returned likely non-model matches such as `src/Teleframe/Passport/SessionIdentityResolver.php` and `src/Teleframe/Vault/Concerns/HasTeleframe.php`; these require classification.
- Confirmed `src/Laravel/Models/` contains `TfAccount.php` and `UpdateRoutingRule.php`.
- Confirmed `src/Teleframe/Mirror/Models/` exists and contains a large model set; listing output was truncated, so the inventory is incomplete.

### Active
- Mapping the exact Eloquent model set and each model’s `$table` to its creating migration.
- Audit has not yet reached factory, secret-cast, dead-column, or ingest index/scale verification.

### Blocked
- (none)

## Next Move
1. Run focused `graphify query` searches, then timeout-bounded class/header inspection across the actual model roots; distinguish models from bases, traits, resolvers, and other false-positive inheritance matches.
2. Cross-check each model against its migration, then audit factories and `src/Teleframe/Ingest/**` lookup predicates against routing/updates/messages indexes and uniqueness constraints.

## Relevant Files
- `/home/me/Documents/projects/teleframe/src/Laravel/Models/TfAccount.php`: explicitly in-scope hand-authored model.
- `/home/me/Documents/projects/teleframe/src/Laravel/Models/UpdateRoutingRule.php`: explicitly in-scope; recent fix set `$incrementing = false`.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Mirror/Models/`: confirmed large in-scope model directory.
- `/home/me/Documents/projects/teleframe/src/Schema/Eloquent/`: contains model bases/helpers found by inheritance search.
- `/home/me/Documents/projects/teleframe/src/Schema/Generated/Models/`: generated-model search location.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Vault/`: in-scope secret/vault code.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Identity/`: in-scope identity code.
- `/home/me/Documents/projects/teleframe/src/Teleframe/BotMap/`: in-scope bot/secret code.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/`: authoritative table definitions.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_000001_create_tg_update_routing_table.php`: routing schema and indexes.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200010_create_tf_messages_tables.php`: message schema and indexes.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200030_create_tf_updates_tables.php`: update schema and indexes.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Ingest/`: hot-path lookup queries to audit.
- `/home/me/Documents/projects/teleframe/database/factories/`: factory search location.
- `/home/me/Documents/projects/teleframe/src/Schema/Generated/Factories/`: generated factory search location.
- `/home/me/Documents/projects/teleframe/src/Schema/Generator/Model/`, `/home/me/Documents/projects/teleframe/src/Schema/Generator/ModelGenerator.php`, `/home/me/Documents/projects/teleframe/src/Schema/Generator/FactoryGenerator.php`, `/home/me/Documents/projects/teleframe/src/Schema/Generator/MigrationGenerator.php`: determine whether fixes belong in generators.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Conduct a read-only L2 audit of Eloquent models, factories, and index/scale drift in `/home/me/Documents/projects/teleframe`.
- Identify model/schema mismatches—especially incorrect primary-key metadata—plus factory, secret-cast, dead-column, hot-path index, and uniqueness issues.

## Important Details
- NEVER write/edit files or run `git add/commit/push/checkout/stash`; other agents are editing the tree.
- NEVER connect to a database or run the full suite, `composer verify`, or `php artisan migrate`.
- Every command must have a timeout, e.g. `timeout -k 5 30 grep ...`.
- Do not replan, widen scope, audit migration files generally, or spawn subagents.
- Enumerate the exact model set; do not assume every file under `src/Teleframe/Mirror/Models/` is an Eloquent model.
- In scope: `src/Laravel/Models/TfAccount.php`, `src/Laravel/Models/UpdateRoutingRule.php`, and actual models under `src/Schema/Eloquent/`, `src/Schema/Generated/Models/`, `src/Teleframe/Mirror/Models/`, `src/Teleframe/Vault/`, `src/Teleframe/Identity/`, and `src/Teleframe/BotMap/`.
- Compare every model’s `$primaryKey`, `$incrementing`, and `$keyType` with its creating migration.
- Also audit fillable/guarded columns, casts, encrypted/hidden secrets, timestamps, soft deletes, factories/constraints, ingest lookup indexes, required uniqueness, and false uniqueness.
- Use `graphify query "<question>"` first where useful, then confirm with grep/read.
- Every finding requires quoted proof from the model, migration, and using code.
- Final report must contain exactly `CRITICAL`, `HIGH`, `DEAD`, and `NUGGETS`; state `none found` plainly where applicable and do not manufacture findings.
- User directive: continue when next steps are clear; ask for clarification only if progression is uncertain.

## Work State
### Completed
- Began read-only model-surface discovery; no files changed and no findings finalized.
- Ran timeout-bounded inheritance discovery:
  - `timeout -k 5 30 grep -rln "extends Model\\|extends \\\\Illuminate\\\\Database\\\\Eloquent\\\\Model\\|extends MirrorModel\\|extends TfModel" src/ --include=*.php | sort`
- Classified initial inheritance candidates requiring header inspection:
  - `src/Laravel/Models/TfAccount.php`
  - `src/Laravel/Models/UpdateRoutingRule.php`
  - `src/Schema/Eloquent/TfMirrorModel.php`
  - `src/Schema/Eloquent/TlAnchorModel.php`
  - `src/Teleframe/Identity/TgUser.php`
  - `src/Teleframe/Identity/TlUserBinding.php`
  - `src/Teleframe/Store/Index/Models/TfStoreBackupRun.php`
  - `src/Teleframe/Store/Index/Models/TfStoreBucket.php`
  - `src/Teleframe/Store/Index/Models/TfStoreMedia.php`
  - `src/Teleframe/Store/Index/Models/TfStoreObject.php`
  - `src/Teleframe/Vault/TelegramAccount.php`
  - `src/Teleframe/Vault/TelegramApp.php`
- Broad inheritance results also included likely non-model matches requiring classification:
  - `src/Teleframe/Passport/SessionIdentityResolver.php`
  - `src/Teleframe/Vault/Concerns/HasTeleframe.php`
- Confirmed `src/Laravel/Models/` contains `TfAccount.php` and `UpdateRoutingRule.php`.
- Confirmed `src/Schema/Eloquent/` contains:
  - `AccountContext.php`
  - `AccountScope.php`
  - `AccountScoped.php`
  - `PeerIdTool.php`
  - `PeerResolution.php`
  - `PeerShapeTool.php`
  - `TfChildModel.php`
  - `TfMirrorModel.php`
  - `TlAnchorModel.php`
- Enumerated exact generated Eloquent candidates:
  - `TlChannel.php`, `TlChannelParticipant.php`, `TlChat.php`, `TlDialog.php`, `TlDocument.php`, `TlMessage.php`, `TlPhoto.php`, `TlStickerSet.php`, `TlStory.php`, `TlUpdate.php`, `TlUser.php`, `TlWallpaper.php`
- Confirmed `src/Teleframe/Mirror/Models/` is a large in-scope directory containing generated/value/model classes; initial listing was truncated around `TfMessageEn.php`, so exact model classification remains incomplete.
- Enumerated `src/Laravel/Migrations/`; 29 migration files are present, including:
  - `2026_09_14_000001_create_tg_update_routing_table.php`
  - `2026_09_14_200010_create_tf_messages_tables.php`
  - `2026_09_14_200030_create_tf_updates_tables.php`
- Confirmed exact generated factory set:
  - `TlChannelFactory.php`, `TlChannelParticipantFactory.php`, `TlChatFactory.php`, `TlDialogFactory.php`, `TlDocumentFactory.php`, `TlMessageFactory.php`, `TlPhotoFactory.php`, `TlStickerSetFactory.php`, `TlStoryFactory.php`, `TlUpdateFactory.php`, `TlUserFactory.php`, `TlWallpaperFactory.php`
- Confirmed `database/factories/` does not exist: `ls: cannot access 'database/factories/': No such file or directory`.

### Active
- Mapping the exact Eloquent model set and distinguishing models from bases, traits, resolvers, DTO/value objects, and generated schema helpers.
- Mapping each confirmed model’s `$table` and key metadata to its creating migration.
- Audit has not yet reached factory contract, secret-cast, dead-column, or ingest index/scale verification.

### Blocked
- (none)

## Next Move
1. Run focused `graphify query` searches, then timeout-bounded class/header inspection across all model roots; complete classification of `src/Teleframe/Mirror/Models/`.
2. Cross-check each confirmed model against its migration, then audit generated factories and `src/Teleframe/Ingest/**` lookup predicates against routing, updates, and messages indexes and uniqueness constraints.

## Relevant Files
- `/home/me/Documents/projects/teleframe/src/Laravel/Models/TfAccount.php`: explicitly in-scope hand-authored model.
- `/home/me/Documents/projects/teleframe/src/Laravel/Models/UpdateRoutingRule.php`: explicitly in-scope; recent fix set `$incrementing = false`.
- `/home/me/Documents/projects/teleframe/src/Schema/Eloquent/`: model bases, scopes, and helpers.
- `/home/me/Documents/projects/teleframe/src/Schema/Generated/Models/`: 12 generated-model candidates.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Mirror/Models/`: large in-scope model/value-object directory; inventory remains incomplete.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Vault/`: in-scope secret and vault models/code.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Identity/`: in-scope identity models/code.
- `/home/me/Documents/projects/teleframe/src/Teleframe/BotMap/`: in-scope bot and secret code.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Index/Models/`: store models found by inheritance discovery.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/`: authoritative table definitions.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_000001_create_tg_update_routing_table.php`: routing schema and indexes.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200010_create_tf_messages_tables.php`: message schema and indexes.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200030_create_tf_updates_tables.php`: update schema and indexes.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Ingest/`: hot-path lookup queries to audit.
- `/home/me/Documents/projects/teleframe/src/Schema/Generated/Factories/`: 12 generated factories.
- `/home/me/Documents/projects/teleframe/database/factories/`: confirmed absent.
- `/home/me/Documents/projects/teleframe/src/Schema/Generator/Model/`: determine whether model fixes belong in generators.
- `/home/me/Documents/projects/teleframe/src/Schema/Generator/ModelGenerator.php`: generated model source.
- `/home/me/Documents/projects/teleframe/src/Schema/Generator/FactoryGenerator.php`: generated factory source.
- `/home/me/Documents/projects/teleframe/src/Schema/Generator/MigrationGenerator.php`: generated migration source.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

Continuing the read-only audit. Bounded commands only, no writes.

## Objective
- Conduct a read-only L2 audit of Eloquent models, factories, and index/scale drift in `/home/me/Documents/projects/teleframe`.
- Identify model/schema mismatches, especially incorrect primary-key metadata, plus factory, secret-cast, dead-column, hot-path index, and uniqueness issues.

## Important Details
- NEVER write/edit files or run `git add/commit/push/checkout/stash`; other agents are editing the tree.
- NEVER connect to a database or run the full suite, `composer verify`, or `php artisan migrate`.
- Every command must have a timeout, e.g. `timeout -k 5 30 grep ...`.
- Do not replan, widen scope, generally audit migration files, or spawn subagents.
- Enumerate the exact model set; do not assume every file under `src/Teleframe/Mirror/Models/` is an Eloquent model.
- In-scope models are under:
  - `src/Laravel/Models/`
  - `src/Schema/Eloquent/`
  - `src/Schema/Generated/Models/`
  - `src/Teleframe/Mirror/Models/`
  - `src/Teleframe/Vault/`
  - `src/Teleframe/Identity/`
  - `src/Teleframe/BotMap/`
- `src/Teleframe/Store/Index/Models/` surfaced during broad discovery but is outside the explicitly listed roots; do not widen into it.
- Compare every model’s `$primaryKey`, `$incrementing`, and `$keyType` with its creating migration.
- Also audit fillable/guarded columns, casts, encrypted/hidden secrets, timestamps, soft deletes, factories/constraints, ingest lookup indexes, required uniqueness, and false uniqueness.
- Use `graphify query "<question>"` first where useful, then confirm with grep/read.
- Every finding requires quoted proof from the model, migration, and using code.
- Final report must contain exactly `CRITICAL`, `HIGH`, `DEAD`, and `NUGGETS`; state `none found` plainly where applicable.
- No files have been changed and no findings have been finalized.
- User directive: continue when next steps are clear; ask for clarification only if progression is uncertain.

## Work State
### Completed
- Confirmed `src/Laravel/Models/` contains `TfAccount.php` and `UpdateRoutingRule.php`; `UpdateRoutingRule.php` reportedly has `$incrementing = false`.
- Confirmed `src/Schema/Eloquent/` contains bases/helpers:
  - `AccountContext.php`
  - `AccountScope.php`
  - `AccountScoped.php`
  - `PeerIdTool.php`
  - `PeerResolution.php`
  - `PeerShapeTool.php`
  - `TfChildModel.php`
  - `TfMirrorModel.php`
  - `TlAnchorModel.php`
- Confirmed these generated Eloquent candidates:
  - `TlChannel.php`
  - `TlChannelParticipant.php`
  - `TlChat.php`
  - `TlDialog.php`
  - `TlDocument.php`
  - `TlMessage.php`
  - `TlPhoto.php`
  - `TlStickerSet.php`
  - `TlStory.php`
  - `TlUpdate.php`
  - `TlUser.php`
  - `TlWallpaper.php`
- Confirmed all 12 generated models extend `TlAnchorModel`; `TlAnchorModel` extends `Model`.
- Ran bounded inheritance discovery and confirmed additional candidates:
  - `src/Teleframe/Identity/TgUser.php`: `abstract class TgUser extends Model`
  - `src/Teleframe/Identity/TlUserBinding.php`: `final class TlUserBinding extends Model`
  - `src/Teleframe/Mirror/Models/MirrorChildModel.php`: extends `TfChildModel`
  - `src/Teleframe/Mirror/Models/TfAdminLogEventAction.php`: extends `TfChildModel`
  - `src/Teleframe/Mirror/Models/TfAdminLogEvent.php`: extends `TfMirrorModel`
- Broad discovery also surfaced:
  - `src/Teleframe/Store/Index/Models/TfStoreBackupRun.php`
  - `src/Teleframe/Store/Index/Models/TfStoreBucket.php`
  - `src/Teleframe/Store/Index/Models/TfStoreMedia.php`
  - `src/Teleframe/Store/Index/Models/TfStoreObject.php`
  - `src/Teleframe/Vault/TelegramAccount.php`
  - `src/Teleframe/Vault/TelegramApp.php`
  - Non-model/classifier candidates `src/Teleframe/Passport/SessionIdentityResolver.php` and `src/Teleframe/Vault/Concerns/HasTeleframe.php`
- Ran a bounded `ls` over `src/Teleframe/Mirror/Models/`; it contains a large generated/value/model set, but tool output was truncated around `TfMessage...`, so exact classification remains incomplete.
- Enumerated `src/Laravel/Migrations/`; 29 migration files are present, including:
  - `2026_09_14_000001_create_tg_update_routing_table.php`
  - `2026_09_14_200010_create_tf_messages_tables.php`
  - `2026_09_14_200030_create_tf_updates_tables.php`
- Confirmed exact generated factory set in `src/Schema/Generated/Factories/`:
  - `TlChannelFactory.php`
  - `TlChannelParticipantFactory.php`
  - `TlChatFactory.php`
  - `TlDialogFactory.php`
  - `TlDocumentFactory.php`
  - `TlMessageFactory.php`
  - `TlPhotoFactory.php`
  - `TlStickerSetFactory.php`
  - `TlStoryFactory.php`
  - `TlUpdateFactory.php`
  - `TlUserFactory.php`
  - `TlWallpaperFactory.php`
- Confirmed `database/factories/` does not exist: `ls: cannot access 'database/factories/': No such file or directory`.
- Enumerated `src/Teleframe/Ingest/`:
  - `AccountRouteSeeder.php`
  - `ChunkFetcher.php`
  - `EntityAggregator.php`
  - `IdentityLock.php`
  - `MediaFlags.php`
  - `MirrorChunkSync.php`
  - `MirrorUpdateIngester.php`
  - `MtprotoChunkFetcher.php`
  - `PayloadWalker.php`
  - `PtsWatermark.php`
  - `RouteIdempotency.php`
  - `RoutingEventGateway.php`
  - `RoutingSettingsObserver.php`
  - `SafeDelete.php`
  - `SelfOriginatedClassifier.php`
  - `TtlJanitor.php`
  - `UpdateIngester.php`
  - `UpdateRouter.php`
  - `UpdateRoutingCache.php`
  - `Events/MessagesDeleted.php`
  - `Events/RoutingSettingsChanged.php`
  - `Events/UpdateStored.php`
  - `Queries/DialogQuery.php`
  - `Queries/MessageQuery.php`
  - `Queries/MessageSearchQuery.php`
  - `Queries/UserQuery.php`

### Active
- Completing exact Eloquent model classification, especially in `src/Teleframe/Mirror/Models/`.
- Mapping each confirmed model’s `$table` and key metadata to its creating migration.
- Auditing fillable/guarded fields, casts, secrets, timestamps, soft deletes, and model/factory contracts.
- Auditing `src/Teleframe/Ingest/**` lookup predicates against routing, update, and message indexes and uniqueness constraints.
- Factory-contract, secret-cast, dead-column, and index/scale verification has not yet begun in depth.

### Blocked
- (none)

## Next Move
1. Run focused `graphify query` searches, then timeout-bounded header inspection to finish exact model classification across all in-scope roots, especially `src/Teleframe/Mirror/Models/`.
2. Cross-check every confirmed model against its migration, then inspect generated factories and ingest lookup predicates for schema, uniqueness, and index drift.

## Relevant Files
- `/home/me/Documents/projects/teleframe/src/Laravel/Models/TfAccount.php`: explicitly in-scope hand-authored model.
- `/home/me/Documents/projects/teleframe/src/Laravel/Models/UpdateRoutingRule.php`: explicitly in-scope; recent fix set `$incrementing = false`.
- `/home/me/Documents/projects/teleframe/src/Schema/Eloquent/`: model bases, scopes, and helpers.
- `/home/me/Documents/projects/teleframe/src/Schema/Generated/Models/`: 12 generated Eloquent models.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Mirror/Models/`: large in-scope generated/value/model directory; exact classification remains incomplete.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Vault/`: in-scope vault and secret models/code.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Identity/`: in-scope identity models/code.
- `/home/me/Documents/projects/teleframe/src/Teleframe/BotMap/`: in-scope bot and secret code.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Index/Models/`: surfaced by broad discovery but outside explicit audit scope.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/`: authoritative table definitions.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_000001_create_tg_update_routing_table.php`: routing schema and indexes.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200010_create_tf_messages_tables.php`: message schema and indexes.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200030_create_tf_updates_tables.php`: update schema and indexes.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Ingest/`: hot-path ingest and lookup code.
- `/home/me/Documents/projects/teleframe/src/Schema/Generated/Factories/`: 12 generated factories.
- `/home/me/Documents/projects/teleframe/database/factories/`: confirmed absent.
- `/home/me/Documents/projects/teleframe/src/Schema/Generator/Model/`: determine whether model fixes belong in generators.
- `/home/me/Documents/projects/teleframe/src/Schema/Generator/ModelGenerator.php`: generated model source.
- `/home/me/Documents/projects/teleframe/src/Schema/Generator/FactoryGenerator.php`: generated factory source.
- `/home/me/Documents/projects/teleframe/src/Schema/Generator/MigrationGenerator.php`: generated migration source.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Conduct a read-only L2 audit of Eloquent models, factories, and index/scale drift in `/home/me/Documents/projects/teleframe`.
- Identify model/schema mismatches, especially incorrect primary-key metadata, plus factory, secret-cast, dead-column, hot-path index, and uniqueness issues.

## Important Details
- NEVER write/edit files or run `git add/commit/push/checkout/stash`; other agents are editing the tree.
- NEVER connect to a database or run the full suite, `composer verify`, or `php artisan migrate`.
- Every command must have a timeout, e.g. `timeout -k 5 30 grep ...`.
- Do not replan, widen scope, generally audit migration files, or spawn subagents.
- Enumerate the exact model set; do not assume every file under `src/Teleframe/Mirror/Models/` is an Eloquent model.
- In-scope roots:
  - `src/Laravel/Models/`
  - `src/Schema/Eloquent/`
  - `src/Schema/Generated/Models/`
  - `src/Teleframe/Mirror/Models/`
  - `src/Teleframe/Vault/`
  - `src/Teleframe/Identity/`
  - `src/Teleframe/BotMap/`
- `src/Teleframe/Store/Index/Models/` surfaced during discovery but is outside the explicit scope; do not widen into it.
- Compare every model’s `$primaryKey`, `$incrementing`, and `$keyType` with its creating migration.
- Also audit fillable/guarded columns, casts, encrypted/hidden secrets, timestamps, soft deletes, factories/constraints, ingest lookup indexes, required uniqueness, and false uniqueness.
- Use `graphify query "<question>"` first where useful, then confirm with timeout-bounded grep/read.
- Every finding requires quoted proof from the model, migration, and using code.
- Final report must contain exactly `CRITICAL`, `HIGH`, `DEAD`, and `NUGGETS`; state `none found` plainly where applicable.
- No files have been changed and no findings have been finalized.
- User directive: continue when next steps are clear; ask for clarification only if progression is uncertain.

## Work State
### Completed
- Counted PHP files in the in-scope roots:
  - `src/Laravel/Models/`: 2
  - `src/Schema/Eloquent/`: 9
  - `src/Schema/Generated/Models/`: 12
  - `src/Teleframe/Mirror/Models/`: 218
  - `src/Teleframe/Vault/`: 5
  - `src/Teleframe/Identity/`: 10
  - `src/Teleframe/BotMap/`: 5
- Ran bounded inheritance discovery and reconfirmed:
  - `src/Laravel/Models/TfAccount.php`
  - `src/Laravel/Models/UpdateRoutingRule.php`
  - `src/Schema/Eloquent/TfChildModel.php`
  - `src/Schema/Eloquent/TfMirrorModel.php`
  - `src/Schema/Eloquent/TlAnchorModel.php`
  - `src/Teleframe/Identity/TgUser.php`: `abstract class TgUser extends Model`
  - `src/Teleframe/Identity/TlUserBinding.php`: `final class TlUserBinding extends Model`
  - `src/Teleframe/Mirror/Models/MirrorChildModel.php`: extends `TfChildModel`
  - `src/Teleframe/Mirror/Models/TfAdminLogEventAction.php`: extends `TfChildModel`
  - `src/Teleframe/Mirror/Models/TfAdminLogEvent.php`: extends `TfMirrorModel`
- The latest bounded grep also surfaced numerous Mirror candidates, including `TfAttachMenuBot*`, `TfBotApp*`, `TfBotInfo*`, `TfBotInlineResult*`, and related classes before output truncation around `TfMessage...`; exact Mirror classification remains incomplete.
- Confirmed generated Eloquent candidates:
  - `TlChannel.php`
  - `TlChannelParticipant.php`
  - `TlChat.php`
  - `TlDialog.php`
  - `TlDocument.php`
  - `TlMessage.php`
  - `TlPhoto.php`
  - `TlStickerSet.php`
  - `TlStory.php`
  - `TlUpdate.php`
  - `TlUser.php`
  - `TlWallpaper.php`
- Confirmed all 12 generated models extend `TlAnchorModel`; `TlAnchorModel` extends `Model`.
- Confirmed `src/Schema/Eloquent/` contains:
  - `AccountContext.php`
  - `AccountScope.php`
  - `AccountScoped.php`
  - `PeerIdTool.php`
  - `PeerResolution.php`
  - `PeerShapeTool.php`
  - `TfChildModel.php`
  - `TfMirrorModel.php`
  - `TlAnchorModel.php`
- Broad discovery also surfaced:
  - `src/Teleframe/Store/Index/Models/TfStoreBackupRun.php` — out of scope
  - `src/Teleframe/Store/Index/Models/TfStoreBucket.php` — out of scope
  - `src/Teleframe/Store/Index/Models/TfStoreMedia.php` — out of scope
  - `src/Teleframe/Store/Index/Models/TfStoreObject.php` — out of scope
  - `src/Teleframe/Vault/TelegramAccount.php`
  - `src/Teleframe/Vault/TelegramApp.php`
  - Non-model/classifier candidates `src/Teleframe/Passport/SessionIdentityResolver.php` and `src/Teleframe/Vault/Concerns/HasTeleframe.php`
- Confirmed `src/Laravel/Models/UpdateRoutingRule.php` reportedly has `$incrementing = false`.
- Enumerated 29 migrations under `src/Laravel/Migrations/`, including:
  - `2026_09_14_000001_create_tg_update_routing_table.php`
  - `2026_09_14_200010_create_tf_messages_tables.php`
  - `2026_09_14_200030_create_tf_updates_tables.php`
- Confirmed exact generated factory set in `src/Schema/Generated/Factories/`:
  - `TlChannelFactory.php`
  - `TlChannelParticipantFactory.php`
  - `TlChatFactory.php`
  - `TlDialogFactory.php`
  - `TlDocumentFactory.php`
  - `TlMessageFactory.php`
  - `TlPhotoFactory.php`
  - `TlStickerSetFactory.php`
  - `TlStoryFactory.php`
  - `TlUpdateFactory.php`
  - `TlUserFactory.php`
  - `TlWallpaperFactory.php`
- Confirmed `database/factories/` does not exist: `ls: cannot access 'database/factories/': No such file or directory`.
- Enumerated `src/Teleframe/Ingest/`, including `MirrorUpdateIngester.php`, `MirrorChunkSync.php`, `UpdateIngester.php`, `UpdateRouter.php`, `RouteIdempotency.php`, `EntityAggregator.php`, and query classes under `Queries/`.

### Active
- Completing exact Eloquent model classification, especially across the 218 files in `src/Teleframe/Mirror/Models/`.
- Mapping each confirmed model’s `$table`, `$primaryKey`, `$incrementing`, and `$keyType` to its creating migration.
- Auditing fillable/guarded fields, casts, secrets, timestamps, soft deletes, and model/factory contracts.
- Auditing `src/Teleframe/Ingest/**` lookup predicates against routing, update, and message indexes and uniqueness constraints.
- Factory-contract, secret-cast, dead-column, and index/scale verification has not begun in depth.
- No findings are finalized.

### Blocked
- Latest inheritance-grep output was truncated around `src/Teleframe/Mirror/Models/TfMessage...`, so it did not provide the complete Mirror model set.

## Next Move
1. Run focused `graphify query` searches and timeout-bounded header inspection to finish exact classification across all in-scope roots, excluding non-model value objects and concerns.
2. Cross-check every confirmed model against its migration, then inspect generated factories and ingest lookup predicates for schema, uniqueness, and index drift.

## Relevant Files
- `/home/me/Documents/projects/teleframe/src/Laravel/Models/TfAccount.php`: in-scope hand-authored model.
- `/home/me/Documents/projects/teleframe/src/Laravel/Models/UpdateRoutingRule.php`: in-scope model with reported non-incrementing key.
- `/home/me/Documents/projects/teleframe/src/Schema/Eloquent/`: model bases, scopes, and helpers.
- `/home/me/Documents/projects/teleframe/src/Schema/Generated/Models/`: 12 generated Eloquent models.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Mirror/Models/`: 218 in-scope files; exact model classification remains incomplete.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Vault/`: in-scope vault and secret models/code.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Identity/`: in-scope identity models/code.
- `/home/me/Documents/projects/teleframe/src/Teleframe/BotMap/`: in-scope bot and secret code.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Store/Index/Models/`: surfaced but explicitly out of scope.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/`: authoritative table definitions.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_000001_create_tg_update_routing_table.php`: routing schema and indexes.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200010_create_tf_messages_tables.php`: message schema and indexes.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200030_create_tf_updates_tables.php`: update schema and indexes.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Ingest/`: hot-path ingest and lookup code.
- `/home/me/Documents/projects/teleframe/src/Schema/Generated/Factories/`: 12 generated factories.
- `/home/me/Documents/projects/teleframe/database/factories/`: confirmed absent.
- `/home/me/Documents/projects/teleframe/src/Schema/Generator/Model/`: determine whether model fixes belong in generators.
- `/home/me/Documents/projects/teleframe/src/Schema/Generator/ModelGenerator.php`: generated model source.
- `/home/me/Documents/projects/teleframe/src/Schema/Generator/FactoryGenerator.php`: generated factory source.
- `/home/me/Documents/projects/teleframe/src/Schema/Generator/MigrationGenerator.php`: generated migration source.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Continue the read-only L2 audit of Eloquent models, factories, schema/key metadata, and index/scale drift in `/home/me/Documents/projects/teleframe`.
- Finalize findings under exactly `CRITICAL`, `HIGH`, `DEAD`, and `NUGGETS`, using `none found` where applicable.

## Important Details
- Read-only only: do not write/edit files or run `git add`, `git commit`, `git push`, `git checkout`, or `git stash`; other agents are editing the tree.
- Do not connect to a database or run the full suite, `composer verify`, or `php artisan migrate`.
- Every shell command must be timeout-bounded, e.g. `timeout -k 5 30 ...`; do not replan, widen scope, generally audit migrations, or spawn subagents.
- In-scope roots: `src/Laravel/Models/`, `src/Schema/Eloquent/`, `src/Schema/Generated/Models/`, `src/Teleframe/Mirror/Models/`, `src/Teleframe/Vault/`, `src/Teleframe/Identity/`, and `src/Teleframe/BotMap/`.
- `src/Teleframe/Store/Index/Models/` is explicitly out of scope.
- Enumerate the exact Eloquent model set; do not assume every PHP file under `src/Teleframe/Mirror/Models/` is a model.
- Compare each model’s `$primaryKey`, `$incrementing`, and `$keyType` with its creating migration.
- Also audit fillable/guarded fields, casts, encrypted/hidden secrets, timestamps, soft deletes, factory constraints, dead columns, ingest lookup indexes, required uniqueness, and false uniqueness.
- Use `graphify query "<question>"` first where useful, then confirm with timeout-bounded grep/read.
- Every finding requires quoted proof from the model, migration, and using code.
- No files have been changed and no findings have been finalized.
- User directive: continue while next steps are clear; ask for clarification only if progression is uncertain.

## Work State
### Completed
- Counted in-scope PHP files: `src/Laravel/Models/` 2, `src/Schema/Eloquent/` 9, `src/Schema/Generated/Models/` 12, `src/Teleframe/Mirror/Models/` 218, `src/Teleframe/Vault/` 5, `src/Teleframe/Identity/` 10, and `src/Teleframe/BotMap/` 5.
- Ran the latest bounded inheritance scan in `/home/me/Documents/projects/teleframe`; it returned `198` candidate paths and wrote them to `/tmp/codeg-acp/1654448-43c7230e/model-list.txt`. The count is not yet a validated exact model set.
- Confirmed or reconfirmed:
  - `src/Laravel/Models/TfAccount.php`
  - `src/Laravel/Models/UpdateRoutingRule.php`
  - `src/Schema/Eloquent/TfChildModel.php`
  - `src/Schema/Eloquent/TfMirrorModel.php`
  - `src/Schema/Eloquent/TlAnchorModel.php`
  - `src/Teleframe/Identity/TgUser.php`: `abstract class TgUser extends Model`
  - `src/Teleframe/Identity/TlUserBinding.php`: `final class TlUserBinding extends Model`
  - `src/Teleframe/Mirror/Models/MirrorChildModel.php`: extends `TfChildModel`
  - `src/Teleframe/Mirror/Models/TfAdminLogEventAction.php`: extends `TfChildModel`
  - `src/Teleframe/Mirror/Models/TfAdminLogEvent.php`: extends `TfMirrorModel`
- Confirmed all 12 generated models extend `TlAnchorModel`, which extends `Model`: `TlChannel.php`, `TlChannelParticipant.php`, `TlChat.php`, `TlDialog.php`, `TlDocument.php`, `TlMessage.php`, `TlPhoto.php`, `TlStickerSet.php`, `TlStory.php`, `TlUpdate.php`, `TlUser.php`, and `TlWallpaper.php`.
- Confirmed the exact generated factory set under `src/Schema/Generated/Factories/`: `TlChannelFactory.php`, `TlChannelParticipantFactory.php`, `TlChatFactory.php`, `TlDialogFactory.php`, `TlDocumentFactory.php`, `TlMessageFactory.php`, `TlPhotoFactory.php`, `TlStickerSetFactory.php`, `TlStoryFactory.php`, `TlUpdateFactory.php`, `TlUserFactory.php`, and `TlWallpaperFactory.php`.
- Confirmed `database/factories/` is absent: `ls: cannot access 'database/factories/': No such file or directory`.
- Enumerated 29 migrations under `src/Laravel/Migrations/`, including:
  - `2026_09_08_000100_create_tl_user_bindings_table.php`
  - `2026_09_09_000200_create_telegram_apps_table.php`
  - `2026_09_09_000201_create_telegram_accounts_table.php`
  - `2026_09_14_000000_add_user_id_to_telegram_accounts_table.php`
  - `2026_09_14_000001_create_tg_update_routing_table.php`
  - `2026_09_14_200001_create_tf_users_tables.php`
  - `2026_09_14_200002_create_tf_chats_tables.php`
  - `2026_09_14_200003_create_tf_channels_tables.php`
  - `2026_09_14_200004_create_tf_dialogs_tables.php`
  - `2026_09_14_200010_create_tf_messages_tables.php`
  - `2026_09_14_200011_create_tf_message_entities_tables.php`
  - `2026_09_14_200012_create_tf_message_medias_tables.php`
  - `2026_09_14_200020_create_tf_documents_tables.php`
  - `2026_09_14_200021_create_tf_photos_tables.php`
  - `2026_09_14_200022_create_tf_web_pages_tables.php`
  - `2026_09_14_200023_create_tf_sticker_sets_tables.php`
  - `2026_09_14_200030_create_tf_updates_tables.php`
  - `2026_09_14_200031_create_tf_channel_participants_tables.php`
  - `2026_09_14_200040_create_tf_stars_business_tables.php`
  - `2026_09_14_200041_create_tf_bots_tables.php`
  - `2026_09_14_200050_create_tf_misc_tables.php`
  - `2026_09_14_299999_create_tf_foreign_keys.php`
  - `2026_09_20_000100_create_tf_store_tables.php`
  - `2026_09_22_000100_create_tf_accounts_table.php`
  - `2026_09_24_000100_create_tf_store_backup_runs_table.php`
  - `2026_09_24_000101_add_peer_type_to_tf_store_buckets_table.php`
  - `2026_09_25_000300_create_tf_backfill_cursors_table.php`
  - `2026_09_26_000100_add_passport_provenance_to_tl_user_bindings_table.php`
  - `2026_09_27_000100_add_revoked_at_to_telegram_accounts_table.php`
- Enumerated `src/Teleframe/Ingest/`, including `MirrorUpdateIngester.php`, `MirrorChunkSync.php`, `UpdateIngester.php`, `UpdateRouter.php`, `RouteIdempotency.php`, `EntityAggregator.php`, and query classes under `Queries/`.
- Recorded out-of-scope discoveries: `src/Teleframe/Store/Index/Models/TfStoreBackupRun.php`, `TfStoreBucket.php`, `TfStoreMedia.php`, and `TfStoreObject.php`; non-model candidates include `src/Teleframe/Passport/SessionIdentityResolver.php` and `src/Teleframe/Vault/Concerns/HasTeleframe.php`.

### Active
- Validate `/tmp/codeg-acp/1654448-43c7230e/model-list.txt` against declarations/imports and produce the exact in-scope Eloquent model set.
- Map every confirmed model’s table, `$primaryKey`, `$incrementing`, and `$keyType` to its creating migration.
- Audit fillable/guarded fields, casts, encrypted/hidden secrets, timestamps, soft deletes, and dead columns.
- Audit generated factory contracts against model and migration constraints.
- Audit `src/Teleframe/Ingest/**` lookup predicates against routing, update, and message indexes and uniqueness constraints.
- Determine whether any model-contract issue originates in `src/Schema/Generator/Model/`, `ModelGenerator.php`, `FactoryGenerator.php`, or `MigrationGenerator.php`; remain read-only.

### Blocked
- Exact Mirror/in-scope model classification is not yet validated. Earlier inheritance output was truncated around `src/Teleframe/Mirror/Models/TfMessage...`; the latest scan stored `198` candidates but only reported the count.
- No `CRITICAL`, `HIGH`, `DEAD`, or `NUGGETS` findings are finalized yet.

## Next Move
1. Read `/tmp/codeg-acp/1654448-43c7230e/model-list.txt`, inspect class declarations/imports by root, and separate Eloquent models from bases, traits, concerns, value objects, and out-of-scope Store classes.
2. For each confirmed model, extract key metadata and schema/cast/factory details, compare them with the targeted creating migration, then inspect ingest query predicates and indexes while collecting quoted evidence.

## Relevant Files
- `/home/me/Documents/projects/teleframe/src/Laravel/Models/TfAccount.php`: in-scope hand-authored model.
- `/home/me/Documents/projects/teleframe/src/Laravel/Models/UpdateRoutingRule.php`: in-scope model; `$incrementing = false` still needs migration confirmation.
- `/home/me/Documents/projects/teleframe/src/Schema/Eloquent/`: model bases, scopes, and helpers, including `TfChildModel.php`, `TfMirrorModel.php`, and `TlAnchorModel.php`.
- `/home/me/Documents/projects/teleframe/src/Schema/Generated/Models/`: 12 generated Eloquent models.
- `/home/me/Documents/projects/teleframe/src/Schema/Generated/Factories/`: 12 generated factories.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Mirror/Models/`: 218 in-scope files; exact model classification remains incomplete.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Vault/`: vault and secret models/code, including `TelegramAccount.php` and `TelegramApp.php`.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Identity/`: identity models/code, including `TgUser.php` and `TlUserBinding.php`.
- `/home/me/Documents/projects/teleframe/src/Teleframe/BotMap/`: bot and secret code.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/`: authoritative table definitions.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_000001_create_tg_update_routing_table.php`: routing schema and indexes.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200010_create_tf_messages_tables.php`: message schema and indexes.
- `/home/me/Documents/projects/teleframe/src/Laravel/Migrations/2026_09_14_200030_create_tf_updates_tables.php`: update schema and indexes.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Ingest/`: hot-path ingest and lookup code.
- `/home/me/Documents/projects/teleframe/src/Schema/Generator/Model/`: model-generation inputs and related generated-model logic.
- `/home/me/Documents/projects/teleframe/src/Schema/Generator/ModelGenerator.php`: generated model source.
- `/home/me/Documents/projects/teleframe/src/Schema/Generator/FactoryGenerator.php`: generated factory source.
- `/home/me/Documents/projects/teleframe/src/Schema/Generator/MigrationGenerator.php`: generated migration source.
- `/tmp/codeg-acp/1654448-43c7230e/model-list.txt`: latest 198-path inheritance candidate list.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

Next steps are clear — I'll establish the exact model set first (all downstream verification depends on it), then fan the per-model audit out in parallel.
