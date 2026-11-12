READ-ONLY TASK. Repo: /home/me/Documents/projects/teleframe.

GOAL: exhaustively enumerate EVERY `Schema::create` block in src/Laravel/Migrations/ whose table name starts with `tf_messages_service`, and report each one's full definition.

For each such table report EXACTLY:
1. table name
2. migration file + line number of the `Schema::create`
3. full column list in order, with types
4. the `primary(...)` / unique key declaration verbatim (column order matters), and its line number
5. whether the table is a singular/bare-id holder (no `(x_type, x_id)` peer pair) or a peer-pair holder
6. whether it has a `parent_id`, `position`, or any FK-ish column

ALSO: for tables named `tf_messages_service*`, note any that are NOT created in src/Laravel/Migrations but might be created elsewhere (search the whole repo for `tf_messages_service`).

METHOD: use grep/glob on the migrations dir. Show the real `Schema::create` block text for each table you report (so the answer is verifiable, not inferred). Do NOT infer column counts — read the actual block.

CONSTRAINTS:
- READ-ONLY. Do not create, edit, or delete ANY file. Do not run git commands that mutate state.
- Every bash command must be bounded: `timeout -k 5 60 <cmd>` style. Never an unbounded command.
- Do NOT touch src/Teleframe/Mirror/Models/TfMessage.php or TfMessageService.php (other lanes own those).

RETURN (concise, factual, no preamble):
A markdown list, one block per table, each with the 6 items above plus the verbatim create block.
Then a final one-line count: "SERVICE TABLES FOUND: N".
If you find a table that is created but whose name does NOT start with `tf_messages_service` yet is referenced by a TfMessageService relation, say so explicitly.

I'll search the migrations for these tables.

## `tf_messages_service`

1. **Table:** `tf_messages_service`
2. **Migration + line:** `src/Laravel/Migrations/2026_09_14_200010_create_tf_messages_tables.php:418` (inside private method `createServiceMessages()`)
3. **Columns (in order, 13):** `account_id` unsignedBigInteger · `id` integer · `peer_type` tinyInteger(0) · `peer_id` bigInteger(0) · `constructor` text · `date` integer(0) · `out` boolean(false) · `mentioned` boolean(false) · `media_unread` boolean(false) · `reactions_are_possible` boolean(false) · `silent` boolean(false) · `post` boolean(false) · `legacy` boolean(false)
4. **Key (line 433):** `$table->primary(['account_id', 'id']);` — also a non-unique secondary `$table->index(['account_id', 'peer_type', 'peer_id']);` at line 434
5. **Shape:** peer-pair holder (`peer_type`/`peer_id`), NOT a bare-id holder
6. **`parent_id` / `position` / FK-ish:** none. `account_id` is the only account FK-ish column.

```php
        Schema::create('tf_messages_service', function (Blueprint $table) {
            $table->unsignedBigInteger('account_id');
            $table->integer('id');
            $table->tinyInteger('peer_type')->default(0);
            $table->bigInteger('peer_id')->default(0);
            $table->text('constructor');
            $table->integer('date')->default(0);
            $table->boolean('out')->default(false);
            $table->boolean('mentioned')->default(false);
            $table->boolean('media_unread')->default(false);
            $table->boolean('reactions_are_possible')->default(false);
            $table->boolean('silent')->default(false);
            $table->boolean('post')->default(false);
            $table->boolean('legacy')->default(false);

            $table->primary(['account_id', 'id']);
            $table->index(['account_id', 'peer_type', 'peer_id']);
        });
```

## `tf_messages_service_from_id`

1. **Table:** `tf_messages_service_from_id`
2. **Migration + line:** `2026_09_14_200010_create_tf_messages_tables.php:440` (in `createServiceMessageChildren()`)
3. **Columns (4):** `account_id` unsignedBigInteger · `id` integer · `from_id_type` tinyInteger(0) · `from_id_id` bigInteger(0)
4. **Key (line 445):** `$table->primary(['account_id', 'id']);`
5. **Shape:** peer-pair holder (`from_id_type`/`from_id_id`)
6. **`parent_id` / `position` / FK-ish:** none beyond `account_id`.

```php
        Schema::create('tf_messages_service_from_id', function (Blueprint $table) {
            $table->unsignedBigInteger('account_id');
            $table->integer('id');
            $table->tinyInteger('from_id_type')->default(0);
            $table->bigInteger('from_id_id')->default(0);
            $table->primary(['account_id', 'id']);
        });
```

## `tf_messages_service_saved_peer_id`

1. **Table:** `tf_messages_service_saved_peer_id`
2. **Migration + line:** `2026_09_14_200010_create_tf_messages_tables.php:448`
3. **Columns (4):** `account_id` unsignedBigInteger · `id` integer · `saved_peer_id_type` tinyInteger(0) · `saved_peer_id_id` bigInteger(0)
4. **Key (line 453):** `$table->primary(['account_id', 'id']);`
5. **Shape:** peer-pair holder (`saved_peer_id_type`/`saved_peer_id_id`)
6. **`parent_id` / `position` / FK-ish:** none beyond `account_id`.

```php
        Schema::create('tf_messages_service_saved_peer_id', function (Blueprint $table) {
            $table->unsignedBigInteger('account_id');
            $table->integer('id');
            $table->tinyInteger('saved_peer_id_type')->default(0);
            $table->bigInteger('saved_peer_id_id')->default(0);
            $table->primary(['account_id', 'id']);
        });
```

> Note: **no Eloquent model exists** for this table. `src/Teleframe/Mirror/Models/` has `TfMessageServiceFromId`, `TfMessageServiceReplyTo`, `TfMessageServiceReactions`, `TfMessageServiceTtlPeriod` — but nothing for `saved_peer_id`, and `TfMessageService.php` has no `savedPeerId()` relation (its five relations are `from`, `replyTo`, `action`, `reactions`, `ttlPeriod`). The table is created, wiped by `SafeDelete.php:94`, and written, but unreadable via the model layer.

## `tf_messages_service_reply_to`

1. **Table:** `tf_messages_service_reply_to`
2. **Migration + line:** `2026_09_14_200010_create_tf_messages_tables.php:456`
3. **Columns (17):** `account_id` unsignedBigInteger · `id` integer · `constructor` text · `reply_to_scheduled` boolean(false) · `forum_topic` boolean(false) · `quote` boolean(false) · `reply_to_ephemeral` boolean(false) · `reply_to_msg_id` integer(0) · `reply_to_peer_id_type` tinyInteger(0) · `reply_to_peer_id_id` bigInteger(0) · `reply_to_top_id` integer(0) · `quote_text` text('') · `quote_offset` integer(0) · `todo_item_id` integer(0) · `poll_option` text('') · `peer_type` tinyInteger(0) · `peer_id` bigInteger(0) · `story_id` integer(0) — *read the block: it is 18 lines including `story_id`*
4. **Key (line 475):** `$table->primary(['account_id', 'id']);`
5. **Shape:** mixed — carries **two** peer pairs (`reply_to_peer_id_type`/`_id` and `peer_type`/`peer_id`), so it is a peer-pair holder, not a bare-id holder
6. **`parent_id` / `position` / FK-ish:** no `parent_id`, no `position`. FK-ish message reference: `reply_to_msg_id` integer(0); peer refs via the two type/id
