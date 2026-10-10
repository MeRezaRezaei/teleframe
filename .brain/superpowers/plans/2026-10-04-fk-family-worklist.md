# Phase 4.2 — the FK family work-list

Generated from a MEASURED run of the deliberately-red Phase 4 gate. Every number here
carries the command that produced it. This document is **dispatchable**: one block per
family, each naming the exact files and the exact verification commands.

## Provenance and how this list was measured

```bash
timeout -k 10 900 vendor/bin/phpunit --no-coverage tests/Schema          # 353 tests, 1 failure
timeout -k 5 10 grep -oE "tf_[a-z0-9_]+\([^)]*\) → tf_[a-z0-9_]+" <run-output> | sort -u
```

| measure | value |
|---|---:|
| `tests/Schema` tests | 353 |
| `tests/Schema` failures | **1** (the deliberately-red gate below) |
| relations named by the gate | **129** |
| families those 129 fall into | **22 parent tables** |
| families proposed below | **10 migrations** |

`tests/Schema` was **5 failures** at the plan's baseline. Four were the stale relation
graph (D-012) and are closed by `1ef3e254`. The one remaining failure IS this gate, and
it is red **on purpose**: it is the anti-rot gate that says "we added the FKs we
remembered" is not the same as "we added the FKs". It goes green when the last family
lands.

## What already landed

`2026_10_04_000800_add_tf_messages_family_foreign_keys.php` — the `tf_messages` family,
38 discovered relations, 1 REFUSED, 37 constrained. Committed `9d67f8ba`. Graph
regenerated `1ef3e254`: constraints 313 → 349.

## THE RULES, restated because they decide whether a family can land at all

1. **A hand-written join column list is FORBIDDEN.** Every constraint goes through its
   family's existing Blueprint helper (`linkChild`, `participantLink`, `channelUpdateLink`,
   `differenceLink`, `factKey`) so the join columns and the on-delete rule stay derived
   from one place. A migration that transcribes a column list is a second copy of the
   schema and it drifts. **Verify the helper list by reading the migrations, not prose.**
2. **Never widen or narrow a primary key to make a constraint fit.** A widened parent with
   unwidened children produces children whose `id` resolves to no parent row — a NEW
   inconsistency, worse than the uniform state it replaced.
3. **Both dial pins move together**: `CURATED_DIAL_COUNT` in
   `tests/Schema/MySqlDialPortabilityTest.php:289` and the `assertLessThanOrEqual` in
   `tests/Schema/ShipDialGoldenTest.php:273`. Both are **42** today. Each family adds one
   migration, so each family moves both by one, with the reason written into **EACH**
   test's own comment. **Never delete a pin.**
4. **Every negative assertion ships with a control half** — the same orphan insert run
   through a path where the constraint is absent, required to behave differently.
   `tests/Schema/Mirror/TfMessagesFamilyForeignKeyTest.php` is the template; read it first.
5. **D-010: a hand-fixed instance proves the sweep was INCOMPLETE.** If you fix one
   relation by hand, the remaining ones are still unmeasured — measure them.
6. **D-012: never regenerate `docs/schema/mirror-relation-graph.md` from a dirty tree.**
   The migration is committed FIRST, then the graph is regenerated, then the graph is
   committed. The generator globs the migrations directory.
7. **D-013: commit messages are not evidence.** Every number carries its command.

## MySQL acceptance is MANDATORY per family, not optional

Every FK claim in this repo was, until Phase 1, proven only on SQLite with
`PRAGMA foreign_keys = ON`. SQLite cannot express MySQL error 1452, 3780 (FK column
**signedness** mismatch), 6125 (parent key not unique), 1059 (constraint name over 64
chars), or 1170 (TEXT in a PRIMARY KEY). A family constrained on SQLite and refused by
MySQL is the failure this whole plan exists to make impossible.

Per family, before committing:
```bash
TELEFRAME_MYSQL=1 timeout -k 10 900 vendor/bin/phpunit --no-coverage tests/MySql
```
A family whose MySQL half is missing is NOT done. **Find the scratch credential yourself**
— the value in older plan files is stale. The committed value lives in
`.brain/decisions/D-014-mysql-track-scratch-password.md` and
`tests/Concerns/RunsMysqlMigrations.php`; `sudo mysql` works over the socket and MySQL
8.4.11 answers on 127.0.0.1:3306. **Never read `.env`, never print a real credential.**

## THE FAMILIES

Stems are free because `2026_10_04_000800` is taken. Dispatch order is blast radius ×
likelihood × cheapness — **biggest and cheapest first**.

### 1. `tf_stars_transactions` — 21 relations → `2026_10_04_000810_*.php`
21 children all keying `(account_id, id)` → `tf_stars_transactions`. The single largest
family. Cheapest per relation of any family: one shared helper, one join shape.

### 2. `tf_users` — 19 → `2026_10_04_000820_*.php`
19 children keying `(account_id, id)` → `tf_users`. Same shape as family 1.

### 3. `tf_channels` — 18 → `2026_10_04_000830_*.php`
18 children keying `(account_id, id)` → `tf_channels`. Same shape.

### 4. `tf_saved_star_gifts` + `tf_saved_star_gifts_gift` — 16 → `2026_10_04_000840_*.php`
15 children keying `(account_id, id)` → `tf_saved_star_gifts`, plus 1
`tf_saved_star_gifts_gift(account_id,id) → tf_saved_star_gifts_gift`. **Note the
`tf_saved_star_gifts_message` and `…_from_id` legs** — check they are the gift's own id
and not an unrelated column.

### 5. `tf_bot_*` — 19 → `2026_10_04_000850_*.php`
`tf_bot_infos` (7), `tf_bot_inline_results` (6), `tf_bot_infos_description` (2),
`tf_bot_apps` (2), `tf_attach_menu_bots` (2). All `(account_id, id)` except the two
`tf_attach_menu_bots_*` which key `(account_id, bot_id)`.

### 6. `tf_channel_participants` + `tf_channel_updates` — 9 → `2026_10_04_000860_*.php`
`tf_channel_participants_*` (6) key `(account_id, channel_id, user_id)`;
`tf_channel_updates_*` (3) key `(account_id, channel_id, position)`. **Both are composite
and peer-scoped** — this is the family where `parent_position`-style leg derivation is
most likely to be wrong. Read `participantLink` and `channelUpdateLink` before writing.

### 7. `tf_dialog_filters` + `tf_dialog_filters_title` — 7 → `2026_10_04_000870_*.php`
6 on `(account_id, id)` → `tf_dialog_filters`, plus
`tf_dialog_filters_title_entities(account_id,id) → tf_dialog_filters_title`. **This is a
TWO-LEVEL chain** — a grandchild, so its parent must be constrained first or the leg set
is ambiguous.

### 8. `tf_chats` — 5 → `2026_10_04_000880_*.php`
`tf_chats_access_hash`, `tf_chats_admin_rights`, `tf_chats_default_banned_rights`,
`tf_chats_migrated_to`, `tf_chats_photo` — all `(account_id, id)` → `tf_chats`.

### 9. `tf_stars_subscriptions` — 5 → `2026_10_04_000890_*.php`
All `(account_id, id)`.

### 10. `tf_update_differences` + `tf_updates_pts` + misc — 9 → `2026_10_04_000900_*.php`
`tf_update_differences_*` (4) key `(account_id, position)`;
`tf_updates_pts_count(account_id,seq,position) → tf_updates_pts` (1);
`tf_business_chat_links_*` (2) key `(account_id, link)`;
`tf_saved_reaction_tags_title` (1) keys `(account_id, saved_reaction_tag_id)`;
`tf_wallpapers_settings` (1) keys `(account_id, id)`. **The most heterogeneous family** —
five different join shapes. Split it further if the helpers do not unify.

## THE 129th RELATION — DEFERRED, AND IT IS A DEFECT IN THE PLAN

`tf_messages_reply_markup_rows_buttons(account_id,peer_type,peer_id,id,position) →
tf_messages_reply_markup_rows`

This one is **refused deliberately** by `2026_10_04_000800`, and the refusal is correct:
`2026_09_14_299999` already ships the right constraint
(`tf_reply_markup_buttons_row_fk`), and its own comment says the button's `position`
"must never be joined here". `MirrorRelationPlan`'s leg derivation picks the button's
index *within* the row rather than the row it hangs under, because it does not prefer a
`parent_position` sibling.

**So the remaining work is in `MirrorRelationPlan`, not in a migration.** It gets its own
task with its own RED. Until it is fixed, this relation will keep being reported as
missing, and that report is a false positive — which is worse than silence, because it
teaches you to ignore the gate.

## Honest limits

- **The 129 are named by a gate, not derived by this document.** They come from
  `MirrorRelationPlan::singleParent()` as the gate currently computes it. If family 6 or
  7 reveals that the leg derivation is wrong for composite peer-scoped keys, **the count
  for those families will move** — re-measure rather than editing the number.
- **No family has been verified on MySQL yet**, including `tf_messages`. The SQLite gate
  passed; the engine half has not run. That is a real gap, recorded in `9d67f8ba`'s
  commit message rather than glossed.
- **Migration file names are proposed, not assigned.** If a family splits (see family 10),
  take the next free stem.
- **Nothing here was hand-fixed.** All 129 are unmeasured obligations.