# 2026-09-23 — Fixwave regeneration idempotence + migration-preservation gate

Gate: `php bin/regenerate --ship` run twice; repo must end byte-identical after
run 2; hand-authored migrations must be untouched. Intentional regenerate
(`--ship` rewrites generated artifacts) — the idempotence check is baseline vs.
post-run-2 working tree.

## Command

```
php bin/regenerate --ship
```

## Exit codes

| Run | Exit code | Notes |
| --- | --- | --- |
| 1 (first) | 0 | `regenerated: 3 files, 664 types, 1685 constructors, 799 methods, 0 tables, 0 deferred FKs (manifest hash 0b5d3c1aa3d0)`; `shipped: 0 curated migrations`; W-04 warnings that unrecognized hand-authored migrations are left in place |
| 2 (second) | 0 | identical tail: same manifest hash `0b5d3c1aa3d0`, same `0 curated migrations` shipped |

## Idempotence diff result

`git status --porcelain` captured at baseline, after run 1, after run 2.

- `diff /tmp/fixwave-status-baseline.txt /tmp/fixwave-status-run2.txt` → **EMPTY**
- `diff /tmp/fixwave-status-run1.txt /tmp/fixwave-status-run2.txt` → identical (empty diff)
- `git diff --stat` after run 1 and after run 2 shows the SAME set (4 pre-existing
  modified files, unchanged by regenerate):

```
 docs/verbatim-goals.md                           | 36 +++++++++++++++++++
 docs/verbatim.md                                 | 18 ++++++++++
 src/Schema/Mirror/MirrorCatalog.php              | 46 +++++++++++++++---------
 tests/Laravel/Http/TelegramWebControllerTest.php |  9 +++++
 4 files changed, 93 insertions(+), 16 deletions(-)
```

Result: **EMPTY** — repo byte-identical after run 2. Regenerate is idempotent.

## Migrations — count + list (hand-authored, preserved)

24 hand-authored migrations. None carry a `@generated` marker. The final find
after run 2 diffs clean against the pre-run baseline list. `git status` shows
**no** `src/Laravel/Migrations/*` file modified by either run. `shipped: 0
curated migrations` on both runs.

```
src/Laravel/Migrations/2026_09_08_000100_create_tl_user_bindings_table.php
src/Laravel/Migrations/2026_09_09_000200_create_telegram_apps_table.php
src/Laravel/Migrations/2026_09_09_000201_create_telegram_accounts_table.php
src/Laravel/Migrations/2026_09_14_000000_add_user_id_to_telegram_accounts_table.php
src/Laravel/Migrations/2026_09_14_000001_create_tg_update_routing_table.php
src/Laravel/Migrations/2026_09_14_200001_create_tf_users_tables.php
src/Laravel/Migrations/2026_09_14_200002_create_tf_chats_tables.php
src/Laravel/Migrations/2026_09_14_200003_create_tf_channels_tables.php
src/Laravel/Migrations/2026_09_14_200004_create_tf_dialogs_tables.php
src/Laravel/Migrations/2026_09_14_200010_create_tf_messages_tables.php
src/Laravel/Migrations/2026_09_14_200011_create_tf_message_entities_tables.php
src/Laravel/Migrations/2026_09_14_200012_create_tf_message_medias_tables.php
src/Laravel/Migrations/2026_09_14_200020_create_tf_documents_tables.php
src/Laravel/Migrations/2026_09_14_200021_create_tf_photos_tables.php
src/Laravel/Migrations/2026_09_14_200022_create_tf_web_pages_tables.php
src/Laravel/Migrations/2026_09_14_200023_create_tf_sticker_sets_tables.php
src/Laravel/Migrations/2026_09_14_200030_create_tf_updates_tables.php
src/Laravel/Migrations/2026_09_14_200031_create_tf_channel_participants_tables.php
src/Laravel/Migrations/2026_09_14_200040_create_tf_stars_business_tables.php
src/Laravel/Migrations/2026_09_14_200041_create_tf_bots_tables.php
src/Laravel/Migrations/2026_09_14_200050_create_tf_misc_tables.php
src/Laravel/Migrations/2026_09_14_299999_create_tf_foreign_keys.php
src/Laravel/Migrations/2026_09_20_000100_create_tf_store_tables.php
src/Laravel/Migrations/2026_09_22_000100_create_tf_accounts_table.php
```

Count: **24** (matches the curated ship dial).

## php -l on regenerated DTOs

```
$ php -l src/Schema/Generated/Models/TlMessage.php
No syntax errors detected in src/Schema/Generated/Models/TlMessage.php
$ php -l src/Schema/Generated/Models/TlChat.php
No syntax errors detected in src/Schema/Generated/Models/TlChat.php
$ php -l src/Schema/Generated/Factories/TlUserFactory.php
No syntax errors detected in src/Schema/Generated/Factories/TlUserFactory.php
```

All 3 pass.

## Verdict

**PASS** — run1 exit 0, run2 exit 0, idempotence diff EMPTY, migrations (24)
untouched, php -l clean. No run-2 diff existed, so nothing to report as divergent.