READ-ONLY TASK. Do NOT edit, create, or delete any file. Do NOT run phpunit, phpstan, artisan, or any git command that mutates state. Repo: /home/me/Documents/projects/teleframe (git branch `main`).

GOAL: Measure the real, shipped state of six mirror-catalog table entries and report it exactly. Do not infer — read the artifact.

The artifact is: /home/me/Documents/projects/teleframe/src/Schema/schema/mirror-catalog.json

Use a bounded command such as:
  timeout -k 5 60 php -r '$c=json_decode(file_get_contents("src/Schema/schema/mirror-catalog.json"),true); ...'
(Every command must be `timeout -k <n> <secs> <cmd>`, seconds immediately after the flags. Exit 124 is a named failure to report, not a retry.)

For EACH of these six top-level table keys, report:
  1. Does it have a `sources` key? If yes, print the FULL `sources` array verbatim (JSON).
  2. If it has `keyFrom`, print it verbatim.
  3. If it has `scopedBy`, print it verbatim.
  4. Print its `key` array verbatim.

  - tf_message_medias
  - tf_message_actions
  - tf_message_entities
  - tf_reactions
  - tf_saved_reaction_tags
  - tf_todo_lists

THEN answer these three questions with evidence:

Q1. Exactly how many of those six tables carry a non-null `sources`? Name them.
Q2. Exactly how many carry a null/absent `sources`? Name them.
Q3. Is `tf_message_medias`'s `sources[0].context` the array `["id"]` or the array `["id","peer_id"]`? And is `tf_message_actions` present in the catalog at all with a `sources` edge? Print the raw values you measured.

ALSO: run
  timeout -k 5 60 php -r 'foreach(json_decode(file_get_contents("src/Schema/schema/mirror-catalog.json"),true) as $k=>$v){ if(!empty($v["sources"])) echo $k."\n"; }'
and report the FULL list of every table in the catalog that currently declares a `sources` edge, with the COUNT of that list.

CHILD LEVEL: L2. You owe: exactly the measurement above, reported as raw measured values. You must NOT: edit any file, widen the task, decide design questions, run test suites, or touch the six files' neighbouring logic. Report, do not fix.

RETURN FORMAT: the raw measured values first, then Q1/Q2/Q3 answers each with the command output that proves it, then the full list of tables declaring `sources` with its count. No prose padding.

I'll measure the artifact directly.

## Raw measured values

Catalog: 36 top-level table keys.

### tf_message_medias
- `sources` key: YES (type array, count 1)
```json
[{"ctor":"message","field":"media","context":["id","peer_id"]}]
```
- `keyFrom`: `{"message_media_id":"id"}`
- `scopedBy`: **ABSENT** (field is named `scoped_by` in this artifact): `["peer_type","peer_id"]`
- `key`: `["message_media_id"]`
- all fields: `tl,ctors,key,keyFrom,scoped_by,sources,base,bools,children`

### tf_message_actions
- `sources` key: YES (type array, count 1)
```json
[{"ctor":"messageService","field":"action","context":["id"]}]
```
- `keyFrom`: `{"message_action_id":"id"}`
- `scopedBy`: ABSENT (no `scoped_by` field either)
- `key`: `["message_action_id"]`
- all fields: `tl,ctors,key,keyFrom,sources,base,bools,children`

### tf_message_entities
- `sources` key: **NO (absent)**, not null — key simply not present
- `keyFrom`: ABSENT
- `scopedBy`: ABSENT
- `key`: ABSENT
- all fields: `tl,ctors,base,bools,children`

### tf_reactions
- `sources`: ABSENT · `keyFrom`: ABSENT · `scopedBy`: ABSENT · `key`: ABSENT
- all fields: `tl,ctors,base,bools,children`

### tf_saved_reaction_tags
- `sources`: ABSENT · `keyFrom`: ABSENT · `scopedBy`: ABSENT · `key`: ABSENT
- all fields: `tl,ctors,base,bools,children`

### tf_todo_lists
- `sources`: ABSENT · `keyFrom`: ABSENT · `scopedBy`: ABSENT · `key`: ABSENT
- all fields: `tl,ctors,base,bools,children`

No exit-124s. No file modified.

## Q1
**2 of 6** carry a non-null `sources`: `tf_message_medias`, `tf_message_actions`.

Evidence: `HAS_SOURCES_KEY: YES / sources_IS_NULL: NO / sources_TYPE: array` for those two; `sources_TYPE: ABSENT` for the other four.

## Q2
**4 of 6** carry null/absent `sources`: `tf_message_entities`, `tf_reactions`, `tf_saved_reaction_tags`, `tf_todo_lists`.

Evidence: all four print `HAS_SOURCES_KEY: NO`, `sources_TYPE: ABSENT`, `sources_RAW: ABSENT`. Note: these are **absent keys, not explicit `null`** — `sources_IS_NULL: NO` because `array_key_exists` is false.

## Q3
`tf_message_medias` `sources[0].context` is **`["id","peer_id"]`**:
```
array(2) { [0]=> string(2) "id"  [1]=> string(7) "peer_id" }
```
`tf_message_actions` **is** present in the catalog **with** a `sources` edge:
```
array_key_exists("tf_message_actions", $c) => bool(true)
array_key_exists("sources", $c["tf_message_actions"]) => bool(true)
sources => [{"ctor":"messageService","field":"action","context":["id"]}]
context => array(1) { [0]=> string(2) "id" }
```

## Full list of tables declaring `sources` — COUNT: 29

```
tf_attach_menu_bots, tf_bot_apps, tf_bot_infos, tf_bot_inline_results,
tf_business_chat_links, tf_channel_participants, tf_chats, tf_dialogs,
tf_dialog_filters, tf_documents, tf_encrypted_chats, tf_folders,
tf_forum_topics, tf_message_actions, tf_message_medias, tf_phone_calls,
tf_photos, tf_quick_replies, tf_saved_dialogs, tf_saved_star_gifts,
tf_stars_subscriptions, tf_stars_transactions, tf_sticker_sets,
tf_story_items, tf_themes, tf_todo_items, tf_users, tf_wallpapers, tf_web_pages
```
29 with `sources`, 7 without (`tf_admin_log_events, tf_group_calls, tf_messages, tf_message_entities, tf_reactions, tf_saved_reaction_tags, tf_todo_lists`), total 36.

**Note on naming:** the artifact spells it `scoped_by`, not `scopedBy` — no key named `scopedBy` exists anywhere in the file.
