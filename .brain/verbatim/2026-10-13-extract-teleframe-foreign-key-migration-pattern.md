PATTERN lane, teleframe repo at /home/me/Documents/projects/teleframe. READ-ONLY: do not edit, do not commit. Every command bounded with `timeout -k 5 <secs>`.

Goal: extract the EXACT existing foreign-key migration pattern, so a plan can name real signatures instead of inventing them.

1. `timeout -k 5 30 ls -1 src/Laravel/Migrations/*.php | wc -l` — the current migration count.

2. `timeout -k 5 30 ls -1 src/Laravel/Migrations/` — full list, and identify EVERY migration that adds a foreign key. The ones matching `*_foreign_key*` or `*_add_tf_*` are the family migrations. For EACH one report: its filename, and which parent table it targets.

3. The TEMPLATE migration — read `src/Laravel/Migrations/2026_10_04_000800_add_tf_messages_family_foreign_keys.php` IN FULL and report:
   - the exact Blueprint helper names it calls, and their exact signatures
   - the on-delete rule used and where it is decided
   - how it names its constraints
   - the exact ordering it applies tables in, if any
   Quote the helper signatures verbatim — a plan that paraphrases them is worthless.

4. Find the helper DEFINITIONS. `timeout -k 5 30 grep -rn "function linkChild\|function participantLink\|function channelUpdateLink\|function differenceLink\|function factKey" src/Laravel/Migrations/ src/Schema/` and read the file that defines them. Report: which file defines them, each helper's exact signature, and what each one does. This is the critical question: can a migration for a NEW family reuse an existing helper, or does each family need its own join shape?

5. The two pins that must agree: `timeout -k 5 30 grep -n "CURATED_DIAL_COUNT" tests/Schema/MySqlDialPortabilityTest.php` and `timeout -k 5 30 grep -n "assertLessThanOrEqual" tests/Schema/ShipDialGoldenTest.php`. Report both pins and whether they currently agree with the migration count from step 1.

Return ONLY those five things, with file:line references and verbatim helper signatures. No preamble, no summary paragraph.

I'll gather the exact facts from the repo.

**1. Migration count** — `timeout -k 5 30 ls -1 src/Laravel/Migrations/*.php | wc -l` → **61**

**2. FK-adding migrations** — 34 files call `->foreign(` (`timeout -k 5 30 grep -ln "\->foreign(" src/Laravel/Migrations/*.php`). The *family* migrations are `2026_10_04_0008xx`/`000900` — all derive targets from `MirrorRelationPlan`, not a hand-written table list:

| File | Family root(s) / target parent | Suffix |
| --- | --- | --- |
| `src/Laravel/Migrations/2026_10_04_000700_add_tenant_foreign_keys_to_mirror_tables.php` | every mirror table → `self::TENANT_TABLE` (tenant leg only) | `_acc_tenant_fk` |
| `2026_10_04_000800_add_tf_messages_family_foreign_keys.php:142` | `tf_messages` (+ `tf_messages_` descendants) | `_msg_parent_fk` |
| `2026_10_04_000810_add_tf_stars_transactions_family_foreign_keys.php:127` | `tf_stars_transactions` | `_st_parent_fk` |
| `2026_10_04_000820_add_tf_users_family_foreign_keys.php:127` | `tf_users` | `_usr_parent_fk` |
| `2026_10_04_000830_add_tf_channels_family_foreign_keys.php:154` | `tf_channels` | `_ch_parent_fk` |
| `2026_10_04_000840_add_tf_saved_star_gifts_family_foreign_keys.php:210` | `tf_saved_star_gifts` | `_ssg_parent_fk` |
| `2026_10_04_000850_add_tf_bot_family_foreign_keys.php:182` | `FAMILY_NAMESPACES = ['tf_bot_', 'tf_attach_menu_bots']` | `_bot_parent_fk` |
| `2026_10_04_000860_add_tf_channel_participants_family_foreign_keys.php:212,219` | `FAMILY_ROOTS = ['tf_channel_participants', 'tf_channel_updates']` | `_ch_parent_fk` |
| `2026_10_04_000870_add_tf_dialog_filters_family_foreign_keys.php:251` | `tf_dialog_filters` | `_df_parent_fk` |
| `2026_10_04_000880_add_tf_chats_family_foreign_keys.php:110` | `tf_chats` | `_chat_parent_fk` |
| `2026_10_04_000890_add_tf_stars_subscriptions_family_foreign_keys.php:134` | `tf_stars_subscriptions` | `_stars_parent_fk` |
| `2026_10_04_000900_add_update_differences_misc_family_foreign_keys.php:236` | `FAMILY_ROOTS = [...]` (multi-root) | `_udiff_parent_fk` |
| `2026_10_04_001200_drop_false_sibling_foreign_keys.php` | drops only — no `->foreign(` | — |

Hand-written (pre-family) FK migrations: `2026_09_14_200020` (documents), `…200021` (photos), `…200022` (web_pages), `…200023` (sticker_sets), `…200030` (updates), `…200031` (channel_participants), `…200050` (misc), `2026_09_14_299999_create_tf_foreign_keys.php` (the three message constraints + `restrictOnDelete` to `tf_channels`), `2026_09_20_000100` (store), `2026_09_29_000300` (message_search), `2026_10_02_000500` (ingest_clues), plus `2026_10_04_000200_retarget_tenant_foreign_keys.php` (6 constraints → `telegram_accounts`), and the fold/widen migrations `000300`, `000400`, `000500`, `001100`, `2026_10_05_000100`, `2026_10_08_000100`, `2026_10_08_000200`, `2026_10_10_000100`, `2026_10_11_000100`.

**3. Template — `src/Laravel/Migrations/2026_10_04_000800_add_tf_messages_family_foreign_keys.php`**

Helper (`:278-284`) — the file's only `->foreign(` call site (`:280`):

```php
    private static function messageLink(Blueprint $table, array $relation): void
    {
        $table->foreign($relation['columns'], $relation['child'].self::CONSTRAINT_SUFFIX)
            ->references($relation['columns'])
            ->on($relation['parent'])
            ->cascadeOnDelete();
    }
```

- **On-delete**: `->cascadeOnDelete()`, decided *once* inside `messageLink()` (`:283`) for the whole family — derivation, not per-table choice (docblock `:57-67`).
- **Constraint naming**: `'<child_table>'.self::CONSTRAINT_SUFFIX` (`:280`) → `tf_messages_entities_msg_parent_fk`. Suffix `'_msg_parent_fk'` (14 chars) at `:170`, budgeted against MySQL's 64-char identifier cap (35-char table + 14 = 49; rationale `:146-169`), and chosen not to collide with `_acc_tenant_fk` / the three `2026_09_14_299999` names.
- **Ordering**: none. `up()` (`:206-225`) loops `familyRelations()` (`:304-344`) → `Schema::table($relation['child'], …)`; membership is "parent is root-or-descendant" via `str_starts_with($table, self::FAMILY_PREFIX)` (`:316`), edges from `MirrorRelationPlan::fromConnection($connection)->singleParent()` (`:322`), then filtered by `REFUSED` (`:336`). Legs are the **parent's** key intersected with the child's real columns, never the child's PK (`:47-55`).
- Also in every family file: `existingConstraint()` (`:388-404`, idempotent re-run) and a `down()` that **refuses** when the driver reports no constraint names (`:240-254`).

**4. Helper definitions**

| Helper | Defined at | Signature |
| --- | --- | --- |
| `linkChild` | `src/Laravel/Migrations/2026_09_14_200030_create_tf_updates_tables.php:94` | `private static function linkChild(Blueprint $table): void` |
| `participantLink` | `src/Laravel/Migrations/2026_09_14_200031_create_tf_channel_participants_tables.php:238` | `private static function participantLink(Blueprint $table): void` |
| `channelUpdateLink` | `src/Laravel/Migrations/2026_09_14_200031_create_tf_channel_participants_tables.php:247` | `private static function channelUpdateLink(Blueprint $table): void` |
| `differenceLink` | `src/Laravel/Migrations/2026_09_14_200031_create_tf_channel_participants_tables.php:256` | `private static function differenceLink(Blueprint $table): void` |
| `factKey` | `src/Laravel/Migrations/2026_09_14_200040_create_tf_stars_business_tables.php:559` | `private static function factKey(Blueprint $table, string $key): void` |
| `tenantLink` | `src/Laravel/Migrations/2026_10_04_000700_add_tenant_foreign_keys_to_mirror_tables.php:421` | `private static function tenantLink(Blueprint $blueprint, string $name): void` |
| `messageLink` | `src/Laravel/Migrations/2026_10_04_000800_add_tf_messages_family_foreign_keys.php:278` | `private static function messageLink(Blueprint $table, array $relation): void` |

Bodies verbatim:

```php
    private static function linkChild(Blueprint $table): void
    {
        $table->foreign(['account_id', 'seq', 'position'])
            ->references(['account_id', 'seq', 'position'])
            ->on('tf_updates')
            ->cascadeOnDelete();
    }
```
```php
    private static function participantLink(Blueprint $table): void
    {
        $table->foreign(['account_id', 'channel_id', 'user_id'])
            ->references(['account_id', 'channel_id', 'user_id'])
            ->on('tf_channel_participants')
            ->cascadeOnDelete()
            ->name('fk_participant_link_'.$table->getTable());
    }

    private static function channelUpdateLink(Blueprint $table): void
    {
        $table->foreign(['account_id', 'channel_id', 'position'])
            ->references(['account_id', 'channel_id', 'position'])
            ->on('tf_channel_updates')
            ->cascadeOnDelete()
            ->name('fk_channel_update_'.$table->getTable());
    }

    private static function differenceLink(Blueprint $table): void
    {
        $table->foreign(['account_id', 'position'])
            ->references(['account_id', 'position'])
            ->on('tf_update_differences')
            ->cascadeOnDelete()
            ->name('fk_diff_link_'.$table->getTable());
    }
```
```php
    private static function factKey(Blueprint $table, string $key): void
    {
        $table->unsignedBigInteger('account_id');
        $table->string($key, 255);
    }
```
```php
    private static function tenantLink(Blueprint $blueprint, string $name): void
    {
        $blueprint->foreign(self::TENANT_LEG, $name)
            ->references(self::TENANT_KEY)
            ->on(self::TENANT_TABLE)
            ->cascadeOnDelete();
    }
```

**Critical answer to "reuse or own join shape?"** — **neither the create-migration helpers nor `messageLink()` are reusable, and the existing family files do not reuse them either.** Every one of `linkChild`/`participantLink`/`channelUpdateLink`/`differenceLink` is a `private static` method **inside a single create migration**, with the legs, the parent, and the constraint name **hard-coded** — each exists only because its family's join shape is genuinely different (`(account_id, seq, position)` vs `(account_id, channel_id, user_id)` vs `(account_id, position)`), and each hard-codes one parent. `factKey()` is not a link helper at all (it emits columns, no FK). So a **new family cannot reuse an existing helper**; and crucially, `2026_10_04_000800`'s own docblock `:26-45` states the opposite intent: **"THE JOIN COLUMNS ARE NOT WRITTEN IN THIS FILE — THEY ARE DERIVED"** — the family migrations' helper is `messageLink(Blueprint $table, array $relation)`, which takes legs/parent **from `MirrorRelationPlan`** rather than accepting a hard-coded shape. All twelve family files use that identical derived shape (only `FAMILY_ROOT`/`FAMILY_PREFIX`/`FAMILY_ROOTS`/`FAMILY_NAMESPACES` and `CONSTRAINT_SUFFIX` differ), so a new family means **copy the derived shape, change only those four constants — not a new join shape, and never a new helper**.

**5. The two pins — they DISAGREE with the actual count**

- `tests/Schema/MySqlDialPortabilityTest.php:457` — `private const CURATED_DIAL_COUNT = 60;`, asserted by **exact** `assertCount(60, $files)` at `:462-466`. Its own comment (`:450-456`) names the rule: *"if and when it is committed, this constant goes to 61 in that same commit."*
- `tests/Schema/ShipDialGoldenTest.php:396` — `self::assertLessThanOrEqual(61, $files, 'curated dial must stay under 62 migrations total');` — a **ceiling**, not an exact pin; comment at `:362-395`.

Against the measured **61**: the **golden ceiling passes** (61 ≤ 61), but the **`CURATED_DIAL_COUNT` exact pin fails by one** — 61 files vs a pinned 60. Adding a 62nd migration breaks both; it needs `61 → 62` in `MySqlDialPortabilityTest.php:457` **and** `61 → 62` in `ShipDialGoldenTest.php:396`, in the same commit (the file comments at `:357-361` demand both change together, with the reason in **both** comments).
