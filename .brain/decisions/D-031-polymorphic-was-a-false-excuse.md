# D-031 — `polymorphic` was a FALSE EXCUSE, not a class: the eight edges are single-parent obligations

- **Lane:** goal 46.90 (FK DEFECTs, continuation of Cycle 32)
- **Date:** 2026-10-23
- **Status:** decided and landed (`src/Schema/Mirror/MirrorRelationPlan.php`,
  `src/Laravel/Migrations/2026_10_23_000100_constrain_dialog_and_message_payload_families.php`)

---

## 1. The decision

`MirrorRelationPlan` no longer files any derived edge as `polymorphic` on the
shipped dial. The eight relations it used to excuse are `singleParent` and
`2026_10_23_000100` ships one composite FOREIGN KEY for each.

## 2. The measurement that decides it

`MirrorRelationPlan::fromConnection()` on the executed shipped dial (SQLite,
63 migration files), MEASURED 2026-10-23:

| before | after |
| --- | --- |
| `singleParent` 198 · `polymorphic` 8 · `unconstrained` 0 · `sibling` 1 | `singleParent` **206** · `polymorphic` **0** · `unconstrained` **0** · `sibling` **1** |

Population total is unchanged at 207 edges: the eight were already derived and
already counted — they were counted in a bucket that **excused them from the
constraint obligation**. Nothing was added or removed by this correction.

The eight, with the legs each one actually carries:

| child | parent | legs |
| --- | --- | --- |
| `tf_dialogs_draft` | `tf_dialogs` | `account_id, peer_type, peer_id` |
| `tf_dialogs_folder` | `tf_dialogs` | `account_id, peer_type, peer_id` |
| `tf_dialogs_folder_id` | `tf_dialogs` | `account_id, peer_type, peer_id` |
| `tf_dialogs_notify_settings` | `tf_dialogs` | `account_id, peer_type, peer_id` |
| `tf_dialogs_pts` | `tf_dialogs` | `account_id, peer_type, peer_id` |
| `tf_dialogs_ttl_period` | `tf_dialogs` | `account_id, peer_type, peer_id` |
| `tf_message_actions_users` | `tf_message_actions` | `account_id, peer_type, peer_id, message_action_id` |
| `tf_message_medias_ttl_seconds` | `tf_message_medias` | `account_id, peer_type, peer_id, message_media_id` |

Every leg set is the parent's **whole primary key**. A composite FOREIGN KEY
over the full key names exactly one parent row; there is no `type` int left for
a constraint to branch on. The `peer_type`/`peer_id` pair is part of the
parent's own identity and appears on both sides of the key.

## 3. Why the old rule mis-filed them

The guard was `! in_array('id', $legs)`. That is a proxy that only holds while
every parent key contains a column literally named `id`. `tf_dialogs`,
`tf_message_actions` and `tf_message_medias` are keyed
`(account_id, peer_type, peer_id, …)` and carry no `id`, so their children's
key coverage was never tested at all — the discriminator short-circuited them
into `polymorphic`.

The replacement predicate is:

```
$pinsOneParent = array_diff($parentKey, $legs) === []
    || (in_array('id', $parentKey, true) && in_array('id', $legs, true));
```

Both halves are load-bearing:

- the **first** half handles the `id`-less composite families above;
- the **second** half handles `tf_messages_reply_markup_rows_buttons`, whose
  legs are the parent key with `position` substituted by `parent_position`
  (so full coverage is false) but which carries the parent's `id`, which
  already pins one row. With only the first half, that relation regressed to
  `polymorphic` and its shipped `tf_reply_markup_buttons_row_fk` became an
  orphaned verdict — the exact false positive `D-017.7` fixed.

## 4. What this does NOT say

- It does not say the peer pair is not polymorphic. `tf_messages.peer_id` and
  `tf_dialogs.peer_id` still resolve across `tf_users` / `tf_chats` /
  `tf_channels`, and `tf_peers` still does not exist. That is a property of the
  PARENT rows (67 tables carry a `{base}_type` + `{base}_id` pair), not of
  these child edges. The `tf_peers` gate
  (`PolymorphicRelationsResolveThroughTfPeersTest`) is unaffected in its
  verdict; only its count sentence was corrected.
- It does not say the `polymorphic` classification is dead code that should be
  deleted. It is retained as the guard for a *future* `reflect()` that can
  derive a partial leg set (e.g. if the parent-key-subset rule changes). What
  changes today is that its population is asserted **empty**, so a regression
  of the predicate fails a gate instead of silently excusing an obligation.

## 5. Evidence

- `tests/Schema/Mirror/MirrorRelationPlanKillsTest.php` — counts 206/0/0/1 and
  `test_polymorphic_population_is_empty_and_the_eight_families_are_single_parent`
  pins each of the eight with parent and legs.
- `tests/Schema/Mirror/EveryFkableRelationHasAConstraintTest.php` — the
  former "excused with a mechanism" test is now
  `test_no_relation_is_excused_as_polymorphic`.
- `tests/Schema/Mirror/TfMessagesServiceIsNotAChildTest.php` — population pin
  199 → 207 (206 singleParent + 1 sibling), fold history retained.
- `TELEFRAME_MYSQL=1 vendor/bin/phpunit tests/MySql/CuratedDialMigratesOnMysqlTest.php`
  — the migration applies on MySQL 8.4.11 with no 6125/1059.
- `docs/schema/mirror-relation-graph.md` regenerated; `--check` fresh.
