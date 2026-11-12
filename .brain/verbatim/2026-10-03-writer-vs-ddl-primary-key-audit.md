READ-ONLY AUDIT. Repo: /home/me/Documents/projects/teleframe. You own NO files. Do NOT edit, commit, or push. Do NOT connect to any database, do NOT run any live gate, do NOT print .env contents, no live Telegram. `/tmp` scratch files only.

CHILD LEVEL L3. You do EXACTLY the narrow task below and nothing else. Do not re-plan, do not widen scope, do not spawn further subagents.

=== TASK: WRITER-vs-DDL PRIMARY KEY DISAGREEMENT ===
A table whose upsert/insert key in the WRITER differs from the `primary([...])` declared in its MIGRATION is a defect even when both look individually reasonable. Find every such disagreement.

1. ENUMERATE THE WRITERS. Find every class that INSERTs or UPSERTs into a `tf_*` table. Start with:
   - `grep -rln "tf_" src/ | sort`  and narrow to writers (look in src/Teleframe/Mirror/, src/Teleframe/Ingest/, src/Teleframe/Repositories/, src/Teleframe/Store/, src/Laravel/Services/)
   - Read `src/Teleframe/Mirror/MirrorFactWriter.php` and every sibling in that directory.
   - Read `src/Teleframe/Ingest/` — find `UpdateIngestor` (or whatever the update->row ingestor is called).
   - Grep for the actual SQL/DB write surface: `upsert(`, `insert(`, `insertOrIgnore(`, `updateOrInsert(`, `->merge(`, `DB::table(`, `onConflict`, `updateOrCreate`, `firstOrCreate`, `::update(`.
   `grep -rn "upsert(\|onConflict\|updateOrInsert\|insertOrIgnore" src/` is your entry point.

2. For EACH writer, EXTRACT the conflict/identity column list it uses. Typical shapes:
   - Laravel `upsert($rows, $uniqueBy, $update)` — the 2nd arg is the write key. Record it VERBATIM.
   - Raw `INSERT ... ON CONFLICT (a,b) DO UPDATE` — record the ON CONFLICT column list.
   - `updateOrInsert(['k'=>..], [...])` — the 1st arg is the write key.
   - `where(...)->update(...)` — the WHERE columns are the write key.
   Record file:line and the quoted column list for every one.

3. BUILD THE COMPARISON. For each (table, writer-key) pair, compare against the migration's declared primary key. You can extract the DDL with:
   `grep -rn "primary(\[" src/Laravel/Migrations/`
but you must map the primary() to its owning `Schema::create('<table>'` — a primary() belongs to the most recent preceding Schema::create/Schema::table call in the SAME FILE. Beware `Schema::table()` follow-ups.

Produce a table of: table | DDL primary key | writer key(s) | file:line of writer | AGREE or DISAGREE.

4. THE DEFECTS I ALREADY SUSPECT — confirm or refute each with quoted evidence, don't take my word for it:
   a. `tf_messages` — the DDL says `(account_id, id)`. What does the writer upsert on? If it also uses `(account_id, id)` then the writer and DDL AGREE but both are wrong (another lane owns that defect — just confirm agreement, do not re-litigate).
   b. `tf_messages_reactions` — DDL `(account_id, id)`. Reactions are per-(peer,message). What does the writer use? If the writer uses a broader key like (account_id, peer_type, peer_id, message_id, ...) then writer and DDL DISAGREE and the writer is the more correct one.
   c. `tf_update_routing` — DDL is `(account_id, seq, position)` but the migration `2026_09_14_000001_create_tg_update_routing_table.php` declares `tg_update_routing` with NO primary key found by grep. Are there TWO tables (`tf_update_routing` vs `tg_update_routing`) for the same data with different keys? That is a duplicate-table defect — investigate.
   d. `tf_message_search` — DDL `(account_id, token, id)`. A `token` column inside a primary key is suspicious: what is `token`? Where does it come from? Is it a search-query token? If so the PK encodes a per-query ephemeral value and rows for the same message under different queries collide or duplicate. Investigate `src/Laravel/Migrations/2026_09_29_000300_create_tf_message_search_table.php` and its writer.
   e. `tf_update_differences` — DDL `(account_id, position)`. `position` alone as a PK member is a weak/positional key. What does the writer use?

5. ALSO REPORT: any table the WRITER writes that has NO primary key in the DDL at all. Known candidates from the DDL side (no `primary([` found): telegram_accounts, telegram_apps, tf_accounts, tf_backfill_cursors, tf_store_backup_runs, tf_update_state, tg_update_routing, tl_user_bindings. Check whether each of these is (i) a local/app table where a surrogate autoincrement id is fine (then say so, it is CORRECT), or (ii) a mirror of Telegram state where a missing key is a defect.

=== DELIVER (incrementally — report each confirmed disagreement the moment you have it) ===
- The full comparison table (table | DDL PK | writer key | agree/disagree | evidence)
- Every DISAGREEMENT, ranked by blast radius, with quoted file:line evidence for BOTH sides
- Every agreement, briefly, so the picture is complete
- Explicit answers on suspects (a)-(e) above

Mark every claim MEASURED (quoted code, file:line) or INFERRED.

Timeout discipline: every command is `timeout -k 5 <seconds> <cmd>` — seconds AFTER the flags, e.g. `timeout -k 5 20 grep -rn "upsert(" src/`. `timeout -k 5 php -l f` is malformed; it eats the flags.

Report facts only. Modify nothing.

I'll start by enumerating writers and DDL primary keys.

Now let me read the writers.

KEY FINDING #1: `MirrorFactWriter::placeRow()` reads the PK from the live DDL (`getIndexes()`) — it agrees with DDL **by construction**. Disagreements must come from hardcoded keys.

MAJOR FINDING: `MigrationGenerator` appears to have no caller. Verifying.

Let me falsify-check the reactions finding against the test suite.

Let me measure the reactions child-table names directly with a read-only PHP probe.

Audit complete. Full report below.

---

# WRITER-vs-DDL PRIMARY KEY AUDIT — teleframe

**Scope:** read-only. Nothing modified, no DB touched, no live gate run. Two throwaway probes in `/tmp` (`probe_children.php`, `probe2.php`) — both plain-PHP, no container, no DB.

## 0. The structural finding that reframes the whole task

There are exactly **two** writer families for the mirror, and one of them **cannot disagree with the DDL by construction**:

| Writer | Key source | Can it disagree with `primary([...])`? |
|---|---|---|
| `UpdateIngestor` (hand-authored curated surface) | **hardcoded literal arrays** | **YES** |
| `MirrorFactWriter` (all ~230 catalog-driven mirror tables) | **reads the live DDL at runtime** | **NO — impossible** |
| Everything else (`MessageSearchIndexer`, `EloquentStoreIndex`, `EloquentCursorStore`, `EloquentBackupRunIndex`, `RoutingModeCommand`, `TlUserBinding`, `AccountRouteSeeder`, `RouteIdempotency`) | hardcoded literals | YES |

`MirrorFactWriter::placeRow()` — the write key is introspected per table, per process:

```
src/Schema/Mirror/MirrorFactWriter.php:519-555
        if (! isset($keys[$table])) {
            $keys[$table] = $this->primaryKeyColumns($db, $table);
        }
        $primary = $keys[$table];
        ...
        foreach ($primary as $column) {        // <- key = DDL's own PK columns
            if (! array_key_exists($column, $row)) { $uncovered[] = $column; continue; }
            $key[$column] = $row[$column];
        }
        ...
        $db->table($table)->updateOrInsert($key, $row);   // :555
```
```
src/Schema/Mirror/MirrorFactWriter.php:567-588
    private function primaryKeyColumns(ConnectionInterface $db, string $table): ?array
    ...
        $indexes = $db->getSchemaBuilder()->getIndexes($table);
        foreach ($indexes as $index) {
            if ($index['primary'] === true && $index['columns'] !== []) {
                return $index['columns'];
```

**Consequence (MEASURED):** every table written only by `MirrorFactWriter` is *definitionally* AGREE. So the hunt reduces to the hardcoded writers — 9 call sites — plus the DDL-tables-with-no-writer-key question. All confirmed disagreements live in that set.

---

## 1. THE COMPARISON TABLE (every writer key, verbatim)

| table | DDL primary key | writer key (verbatim) | writer file:line | verdict |
|---|---|---|---|---|
| `tf_messages` | `['account_id','id']` | `['account_id' => $accountId, 'id' => $id]` | `UpdateIngestor.php:386` | AGREE |
| `tf_messages_service` | `['account_id','id']` | same literal, table via `MESSAGE_TABLES:139-141` | `UpdateIngestor.php:386` | AGREE |
| `tf_updates` | `['account_id','seq','position']` | `$key = ['account_id'=>…,'seq'=>…,'position'=>…]` | `UpdateIngestor.php:561-563` | AGREE |
| `tf_updates_pts`, `_pts_count`, `_qts`, `_date`, `_max_id`, `_still_unread_count`, `_top_msg_id`, `_folder_id`, `_channel`, `_chat`, `_user` (11) | `['account_id','seq','position']` | `$key` (as above) | `UpdateIngestor.php:761-764` | AGREE |
| `tf_updates_peer`, `tf_updates_from` | `['account_id','seq','position']` | `$key` | `UpdateIngestor.php:772-776` | AGREE |
| `tf_updates_message` | `['account_id','seq','position']` | `$key` | `UpdateIngestor.php:793`, `:799` | AGREE |
| `tf_updates_status` | `['account_id','seq','position']` | `$key` | `UpdateIngestor.php:807` | AGREE |
| `tf_updates_action` | `['account_id','seq','position']` | `$key` | `UpdateIngestor.php:820` | AGREE |
| `tf_updates_messages` | `['account_id','seq','position','message_position']` | `[...$key, 'message_position' => $position]` | `UpdateIngestor.php:782-785` | AGREE |
| **all ~230 remaining `tf_*` mirror tables** (incl. `tf_messages_reactions`, `tf_update_differences`, `tf_update_state`, `tf_channels`, `tf_users`, `tf_forum_topics`, …) | per `primary([...])` | **DDL-derived, verbatim `$key` built from `getIndexes()`** | `MirrorFactWriter.php:555` (+`:519-547`) | AGREE *by construction* |
| `tf_message_search` | `['account_id','token','id']` | insert of `['account_id','id','token']` rows | `MessageSearchIndexer.php:307-314` | AGREE (identical column **set**) |
| `tf_store_buckets` | `['account_id','bucket']` | `['account_id' => $accountId, 'bucket' => $bucket]` | `EloquentStoreIndex.php:24-27` | AGREE |
| `tf_store_objects` | `['account_id','bucket','name']` | `['account_id'=>…,'bucket'=>…,'name'=>…]` | `EloquentStoreIndex.php:62-65` | AGREE |
| `tf_store_media` | `['account_id','bucket','msg_id']` | `['account_id'=>…,'bucket'=>…,'msg_id'=>…]` | `EloquentStoreIndex.php:115-118` | AGREE |
| `tf_backfill_cursors` | `id()` surrogate + `unique(['account_id','peer_key'])` | `['account_id'=>…,'peer_key'=>…]` | `EloquentCursorStore.php:49-50` | AGREE (writer key **is** the unique index) |
| `tf_store_backup_runs` | `id()` surrogate + `unique(['account_id','object_name'])` | `['account_id' => $accountId, 'object_name' => $objectName]` | `EloquentBackupRunIndex.php:28-31` | AGREE |
| `tg_update_routing` | `id()` surrogate + `unique(['account_id','peer_type','peer_id'])` | `['account_id'=>…,'peer_type'=>…,'peer_id'=>…]` | `RoutingModeCommand.php:91-96` | AGREE |
| `tg_update_routing` | (idem) | existence probe on `(account_id, peer_type=0, peer_id=0)` then bare `insert` | `AccountRouteSeeder.php:54-68` | AGREE (unique index backs it; TOCTOU is index-guarded) |
| **`tl_user_bindings`** | `id()` + `unique(['tl_user_id','account_id'])`, **`account_id` is `nullable()`** | treats `account_id = NULL` as a real identity value | `TlUserBinding.php:179`, `:218-224` | **DISAGREE — see D2** |
| **`tl_route_*` (per-method tables)** | **NO DDL EXISTS** | `['id' => $tlId, 'route_id' => $routeId, …]` | `RouteIdempotency.php:135-140` | **DISAGREE — see D1** |
| **`tf_messages`/`tf_dialogs`/`tf_users`/`tf_chats`/`tf_channel_participants` (dead generator dial)** | `primary('id')` + `unique(['peer_id','message_id','account_id'])` | `(account_id, id)` | `MigrationGenerator.php:186,196` vs `UpdateIngestor.php:386` | **DISAGREE — see D3 (dead code)** |

DDL citations: `2026_09_14_200010_…:112` (`tf_messages`), `:345` (`tf_messages_reactions`), `2026_09_14_200030_…:45,108,114,121,128,140,148,155,162,169,178,186,192,198,204,210,221,234,247,256,268,282,300`, `2026_09_20_000100_…:31,45,65`, `2026_09_25_000300_…:37,47`, `2026_09_24_000100_…:30,45`, `2026_09_29_000300_…` (`tf_message_search`), `2026_09_14_000001_…:12,28`, `2026_09_08_000100_…:26,31,33`.

---

## 2. DISAGREEMENTS, ranked by blast radius

### D1 — `tl_route_*`: a live writer with **zero DDL** (highest)

The writer inserts into a family of tables that no migration creates, whose only producer is itself disabled.

Writer (MEASURED):
```
src/Teleframe/Ingest/RouteIdempotency.php:127-140
    public function mark(string $method, string $routeKey, int $accountId, int $tlId): void
    {
        $table = self::tableFor($method);
        $routeId = self::routeId($method, $routeKey, $accountId);
        if (self::routeExists($table, $routeId)) { return; }
        try {
            DB::table($table)->insert([
                'id' => $tlId,
                'route_id' => $routeId,
                ...
```
Its declared DDL source does not exist (MEASURED):
```
src/Teleframe/Ingest/RouteIdempotency.php:46-50
    public static function migrationPaths(): array
    {
        return [
            dirname(__DIR__, 2) . '/Laravel/Migrations/2026_08_28_000013_create_tf_routes_table.php',
        ];
    }
```
- `src/Laravel/Migrations/` contains **no** `2026_08_28_*` file (earliest is `2026_09_08_000100`). MEASURED.
- No committed migration contains the string `tl_route_`. MEASURED.
- The only producer, `MigrationGenerator`, has **no caller outside its own unit test**:
  `grep -rn "MigrationGenerator" src bin tests composer.json` → only `tests/Schema/MigrationGeneratorTest.php`, `tests/Schema/PortSmokeTest.php`, and two doc mentions. MEASURED.
- Deliberately retired on the live path:
```
src/Teleframe/Ingest/UpdateIngestor.php:291-302
     * Ingest a method RESPONSE under a tenant. The legacy route-table
     * dedup (RouteIdempotency) is gone with the tl_route_* tables; a
     * response is a payload like any other ...
    public function ingestResponse(...): ?Model { return $this->ingest($response, $accountId); }
```
**Blast radius (INFERRED):** zero while nothing calls `mark()` — and nothing does on the ingest path. But it is a live trap, not dead weight: `RouteIdempotency` is a public, non-final-state-free class with a `mark()` that raises on `insert` into a nonexistent table, and its own `catch` only swallows the "lost a concurrent mark" case (`RouteIdempotency.php:141-147`). Any future caller reinstates an un-ingestable write with **no migration to fix it** — `migrationPaths()` points at a filename that will never exist.

### D2 — `tl_user_bindings`: the writer's identity is NULL, the DDL's unique index cannot enforce it

DDL (MEASURED) — `account_id` is **nullable**, and the uniqueness is a plain composite unique:
```
src/Laravel/Migrations/2026_09_08_000100_create_tl_user_bindings_table.php:25-33
        Schema::create('tl_user_bindings', function (Blueprint $table) {
            $table->id();
            $table->string('user_type', 255)->nullable();
            $table->bigInteger('user_id')->nullable();
            $table->bigInteger('tl_user_id');
            $table->unsignedBigInteger('account_id')->nullable();
            $table->boolean('contact_lost')->default(false);
            $table->timestamps();
            $table->unique(['tl_user_id', 'account_id']);
```
Writer (MEASURED) — NULL is a first-class member of the identity, both on read and on write:
```
src/Teleframe/Identity/TlUserBinding.php:174-186
    public static function bindingFor(int $tgId, ?int $accountId = null): ?self
    {
        $accountId ??= self::resolveAccountId($tgId);
        if ($accountId === null) {
            return self::query()->where('tl_user_id', $tgId)->where('account_id', null)->first();
        }
        ...
```
```
src/Teleframe/Identity/TlUserBinding.php:213-225
    public static function ensureBinding(int $tgId, ?int $accountId = null, ?Model $user = null): self
    {
        $binding = self::bindingFor($tgId, $accountId);
        if ($binding === null) {
            return self::query()->create([
                'user_type' => $user !== null ? $user::class : null,
                'user_id' => $user?->getKey(),
                'tl_user_id' => $tgId,
                'account_id' => $accountId,          // <- may be NULL
                'contact_lost' => false,
            ]);
```
**The disagreement:** the writer's write key is `(tl_user_id, account_id)` with NULL treated as a value; the DDL's enforcement of that same key is a composite UNIQUE over a **nullable** column. MySQL, PostgreSQL and SQLite all treat NULLs as distinct in a unique index, so the index does **not** constrain the NULL-account rows the writer actually creates (INFERRED from documented SQL semantics — not executed, per the no-DB constraint).

**Blast radius (INFERRED):** `ensureBinding()` is check-then-insert with no lock and no DB-level backstop for the NULL case, so concurrent first-contact on an account-less binding can insert duplicate `(tl_user_id, NULL)` rows; `bindingFor()` then returns only the first, so the second binding's `user_type`/`user_id` back-reference is invisible to the resolver that owns it. This is the **identity/authentication** path (`Bindings::bindLaravelUser`, `TgWebAppGuard`), so a split binding means a Telegram user resolving to no Laravel user or the wrong one.

**Fix shape (for the owning lane):** either `account_id` becomes NOT NULL with a resolved-default write, or the uniqueness moves to a generated/normalized non-null column, or the writer stops treating NULL as an identity member and resolves the default before insert.

### D3 — `MigrationGenerator`'s dial contradicts the shipped PK on `tf_messages`, `tf_dialogs`, `tf_users`, `tf_chats`, `tf_channel_participants`

The repo's only other statement of these tables' identity disagrees with the shipped migrations (MEASURED):
```
src/Schema/Generator/MigrationGenerator.php:169,196   (ddlMessages)
            "    \$table->bigInteger('id');",
            "    \$table->integer('message_id');",
            "    \$table->bigInteger('peer_id');",
            ...
            "    \$table->primary('id');",
            ...
            "    \$table->unique(['peer_id', 'message_id', 'account_id'], 'ux_tf_messages_scope');",
```
versus the shipped dial (`2026_09_14_200010_…:112`):
```
            $table->primary(['account_id', 'id']);
```
Same for `ddlDialogs` (`:208` `primary('id')` + `:220` `unique(['peer_id','account_id'])`) vs shipped `tf_dialogs` `primary(['account_id','peer_type','peer_id'])`, and `ddlUsers/Chats/Channels` (`:121,143`) `primary(['id','account_id'])` vs shipped `primary(['account_id','id'])` (same set, different order — cosmetic), and `ddlChannelParticipants` (`:347` + `:355` `unique(['channel_id','user_id','account_id'])`) vs shipped `primary(['account_id','channel_id','user_id'])`.

**This is the only place in the repo that asserts the true identity of a Telegram message is `(peer_id, message_id, account_id)`** — i.e. per-peer, not per-account. That is exactly the defect suspect (a) describes, recorded in dead code. Its value is diagnostic, not operational.

**Why it is not a live defect (MEASURED):** the generator is deliberately switched off.
```
tests/Schema/ShipDialGoldenTest.php:9-14
 * The hand-authored tf_* migrations live in src/Laravel/Migrations and are
 * NEVER auto-generated — bin/regenerate no longer produces migrations
 * (MigrationGenerator disabled per owner verbatim #3: "i dont want the auto
 * generation any more").
```

---

## 3. AGREEMENTS (the picture is complete)

Every curated mirror write agrees:

- **`tf_messages` / `tf_messages_service`** — writer `['account_id','id']` (MEASURED `UpdateIngestor.php:386`) == shipped `primary(['account_id','id'])`.
- **All 23 `tf_updates*` tables** — writer `(account_id, seq, position)` == shipped, including the one exception `tf_updates_messages` where the writer correctly appends `message_position` to match `primary(['account_id','seq','position','message_position'])`. This is the **one place a hand-authored writer tracks a 4-column PK correctly**, which is the strongest internal evidence that the convention is understood and simply not applied to the messages surface.
- **All ~230 catalog-driven mirror tables** — agree by construction (`MirrorFactWriter.php:555`).
- **`tf_store_buckets` / `_objects` / `_media`** — exact match, including the composite 3-column keys.
- **`tf_backfill_cursors`, `tf_store_backup_runs`, `tg_update_routing`** — surrogate `id()` PK + a UNIQUE index that is *exactly* the writer's key. `updateOrInsert`/`updateOrCreate` resolves against the unique index, so the upserts are atomic and correct. Deliberate and documented:
```
src/Teleframe/Store/Index/EloquentStoreIndex.php:12-16
 * the tables carry composite keys
 * (account_id + bucket[+ name/msg_id]), which Eloquent's Model
 * save()/updateOrCreate() cannot target without a scalar PK.
```
- **`tf_message_search`** — writer supplies `(account_id, id, token)`; the PK is `(account_id, token, id)`. Same set, different order; column order in a PK is index layout, not identity.
- **`tf_update_state`** — `primary('account_id')` (scalar form). Note this form is invisible to a `primary([` grep; I caught it with a second pass on `primary(`. It has no hardcoded writer.

---

## 4. EXPLICIT ANSWERS ON SUSPECTS (a)–(e)

### (a) `tf_messages` — **CONFIRMED: writer and DDL AGREE**
- DDL: `2026_09_14_200010_create_tf_messages_tables.php:112` → `$table->primary(['account_id', 'id']);`
- Writer: `UpdateIngestor.php:386` → `DB::table($table)->updateOrInsert(['account_id' => $accountId, 'id' => $id], $fill);`

Both sides identical, therefore no disagreement to report here. Per instruction I do not re-litigate the correctness of that key — noting only that the correctness question is now answered elsewhere in the repo by D3 above (the dead generator's `unique(['peer_id','message_id','account_id'])`).

### (b) `tf_messages_reactions` — **REFUTED as a writer/DDL disagreement; a different and worse defect found**
- DDL: `:345` → `$table->primary(['account_id', 'id']);` on a 5-column table (`account_id, id, min, can_see_list, reactions_as_tags`), commented at `:336-338` as *"single-ctor messageReactions raised to presence table; results / recent_reactions / top_reactors are vectors of nested objects → deferred"*.
- Writer: there is **no hardcoded writer**. `grep` for `tf_messages_reactions` outside migrations returns only the Eloquent model (`TfMessageReactions.php:15`) and a delete list (`SafeDelete.php:79`). The insert path is `MirrorFactWriter`, whose key is the DDL's own — so agreement is structural.
- The writer does **not** use a broader key, and it does not need to: I measured the resolver's view directly (`/tmp/probe2.php`) — `tf_messages_reactions found=YES key=[id] positioned=no children=3`. A non-positioned 1:1 child, exactly matching the shipped 1:1 DDL. So the shipped PK is **right for the table as shipped**.
- **But its three children have no DDL at all** — see §5. Suspect (b) pointed at the wrong row; the defect is one level down.

### (c) `tf_update_routing` vs `tg_update_routing` — **REFUTED: not a duplicate table**
They are different data with different owners, and the repo documents the split:
```
src/Laravel/Services/RoutingPeerResolver.php:20-26
 * tg_update_routing (a behaviour-control table, 'tg' prefix — NOT part of
 * the core) stores peers as (peer_type, peer_id). Those peers live in
 * the core as facts: tf_users (peer_type 1) and tf_chats (peer_type 2 chat /
 * 3 channel ...
```
| | `tf_update_routing` | `tg_update_routing` |
|---|---|---|
| Kind | NF5 **mirror fact** (a routing receipt from the wire) | **behaviour-control rule** (operator/app config) |
| Columns | `account_id, seq, position, constructor, msg_id` | `account_id, peer_type, peer_id, mode, priority` |
| Key | `primary(['account_id','seq','position'])` + 3 FK children | `id()` + `unique(['account_id','peer_type','peer_id'])` |
| Migration | `2026_09_14_200030_…:241-287` | `2026_09_14_000001_…:11-30` |
| Writer | `MirrorFactWriter` (DDL-derived) | `RoutingModeCommand:91`, `AccountRouteSeeder:61` |

Both keys are internally sound. The `tg_`/`tf_` prefix split is the repo's own convention for "app table" vs "NF5 mirror table". No defect. (Note the `tg_update_routing` migration *does* carry a fixed bug comment at `:15-22` — signed `peer_id` — already correct in the shipped file.)

### (d) `tf_message_search` and `token` — **REFUTED**
`token` is **not** a per-query ephemeral value. It is the **message's own indexed word**, produced once per message by `MessageSearchIndexer::tokenize()`:
```
src/Teleframe/Ingest/MessageSearchIndexer.php:282-316
    public function index(int $accountId, int $id, string $text): int
    ...
        DB::table('tf_message_search')
            ->where('account_id', $accountId)->where('id', $id)->delete();
        ...
        $rows[] = ['account_id' => $accountId, 'id' => $id, 'token' => $token];
        DB::table('tf_message_search')->insert($rows);
```
The PK order `(account_id, token, id)` is deliberate and is a **search-path** decision, not an identity accident:
```
src/Laravel/Migrations/2026_09_29_000300_create_tf_message_search_table.php:41-48
 * COLUMN ORDER IS THE SEARCH PATH
 * The primary key is (account_id, token, id) — token BEFORE id, not the
 * natural (account_id, id, token). This is the whole point of the table: a
 * search becomes an equality on account_id plus a RANGE over the token prefix
```
No collision, no duplication: `index()` is delete-then-insert keyed on `(account_id, id)` (`MessageSearchIndexer.php:296-299`), so a re-index can never leave stale or duplicate tokens, and the writer deliberately dedups repeated words *because* insert is not an upsert (`:225-228`). The one asymmetry worth noting — `tokenize()` caps at `MAX_TOKENS = 2048` on write while the reader refuses a query past that bound — is a documented deliberate asymmetry (`:60-80`), not a key defect.

### (e) `tf_update_differences` — **REFUTED as a disagreement**
- DDL: `2026_09_14_200031_…:196` → `$table->primary(['account_id', 'position']);`
- Writer: no hardcoded writer — `grep` outside migrations returns only `TfUpdateDifference.php:25` (the model) and the `_date`/`_pts`/`_seq`/`_state` sibling models. The write path is `MirrorFactWriter`, DDL-derived. **AGREE by construction.**

On the *weakness* of `position` alone: it is the same shape as its four siblings (`_date`, `_seq`, `_pts`, `_state`, all `(account_id, position)`, `:205,212,220,233`) and it is structurally different from the `tf_updates*` family, which carries `seq` as well. So `position` here is a **differences-batch ordinal**, not an update-slot ordinal, and it is not interchangeable with the `tf_updates` key space. INFERRED (no writer exists to confirm the ordinal's provenance); it is consistent with the shipped dial, so I record it as a naming-collision hazard for a future reader, not a defect.

---

## 5. Item 5 — tables the writer writes with no primary key in the DDL

| table | DDL identity | writer | verdict |
|---|---|---|---|
| `telegram_accounts` | `$table->id()` + `unique(['app_id','label'])` (`2026_09_09_000201:24,35`) | host/vault CRUD | **(i) local app table — CORRECT.** Surrogate autoincrement id is right for a credential registry; `unique(app_id,label)` is the semantic identity. |
| `telegram_apps` | `$table->id()` (`2026_09_09_000200:21`) | host CRUD | **(i) local app table — CORRECT.** |
| `tf_accounts` | `unsignedBigInteger('id')->primary()` (`2026_09_22_000100:25`) — natural PK, not surrogate | host/vault writes; src/ only reads (`DaemonCommand:400`, `Teleframe.php:450`) | **(ii) but not a defect.** It is a *mirror of the vault's account id*, so `id` is a genuine natural key. Declaring it `->primary()` (rather than `->id()`) is the correct, deliberate choice. **CORRECT.** |
| `tf_backfill_cursors` | `id()` + `unique(['account_id','peer_key'])` (`:37,47`) | `EloquentCursorStore.php:50` on exactly `(account_id, peer_key)` | **CORRECT** — surrogate PK for auditability, UNIQUE = the writer key, so the upsert is atomic. Documented at `:20-23`. |
| `tf_store_backup_runs` | `id()` + `unique(['account_id','object_name'])` (`:30,45`) | `EloquentBackupRunIndex.php:29` on exactly that pair | **CORRECT**, same shape. |
| `tf_update_state` | `primary('account_id')` (`2026_09_14_200030:300`) — **scalar form, missed by a `primary([` grep** | DDL-derived only | **CORRECT.** One row per account is the right identity for an `updates.State` projection. |
| `tg_update_routing` | `id()` + `unique(['account_id','peer_type','peer_id'])` | `RoutingModeCommand:91` | **CORRECT**, same shape. |
| `tl_user_bindings` | `id()` + `unique(['tl_user_id','account_id'])`, column nullable | `TlUserBinding.php:179,218` | **DEFECT → D2.** The only (ii)-class table in this list: it is a mirror of Telegram-user→Laravel-user identity, and the NULL hole defeats the constraint the writer depends on. |

I also swept **every** `Schema::create` in `src/Laravel/Migrations/` programmatically: **all ~250 `tf_*` mirror tables declare a `primary([...])`; none lacks an identity.** (The only "no identity" hits were `Schema::table()` follow-up blocks in `2026_09_14_299999_create_tf_foreign_keys.php`, `2026_09_24_000101`, `2026_09_26_000100`, `2026_09_27_000100` — scanner artifacts, correctly ignored.)

---

## 6. ADJACENT FINDING — not a key disagreement, but the highest blast radius I measured, and it is one level below suspect (b)

`MirrorTableResolver` manufactures **child table names** the shipped DDL never creates, and `MirrorFactWriter` deliberately lets the resulting insert error escape unclassified.

I resolved the real tree against the shipped migrations with a read-only probe (`/tmp/probe_children.php`, no DB): **40+ resolved table names under `tf_messages` have NO shipped `Schema::create`**, including:

```
  MISSING  tf_messages_reactions_results          key=[id] positioned=YES
  MISSING  tf_messages_reactions_recent_reactions key=[id] positioned=YES
  MISSING  tf_messages_reactions_top_reactors     key=[id] positioned=YES
  MISSING  tf_messages_reply_markup_rows_buttons_style
  MISSING  tf_messages_reply_to_reply_from
  MISSING  tf_messages_factcheck_text, tf_messages_factcheck_text_entities
  MISSING  tf_messages_suggested_post_price
  MISSING  tf_photos_sizes_sizes, tf_documents_thumbs_sizes, …
  MISSING  tf_messages_rich_message_blocks* (13 tables)
```
Naming rule MEASURED at `MirrorTableResolver.php:312` (`$childTfName = "{$parentTf}_{$fieldName}"`), invoked for every vector param at `:456`. Catalog confirmed to have no `MessageReactions` TL entry (only `Reaction`), so `:274` union-decomposes into `tf_messages_reactions` — the shipped name — and then fans out its vectors into the three missing tables.

The writer's own docblock states it will **not** absorb this:
```
src/Schema/Mirror/MirrorFactWriter.php:286-296
            // An EMPTY listing means the table itself is not in the DDL (Laravel
            // returns [] for an unknown table rather than raising). That is a
            // far bigger defect than an unmodelled field — a whole fact table
            // the schema never created — so the filter is NOT applied: the row
            // goes to the insert and the "no such table" error surfaces, as it
            // always did.
```
and `"no such table"` matches neither unknown-column phrase (`:173`) nor any SQLSTATE arm, so it falls to `throw $e` (`:364`) — **INFERRED**, since I may not touch a DB.

**Reachability is narrower than it looks (INFERRED):** `decomposeChildren` emits one row per vector *element*, so an **empty** vector emits nothing (`MirrorFactDecomposer.php:291-296`). The exposure is therefore data-dependent:
- `tf_messages_reply_markup_rows_buttons_style` — `keyboardButton*.style:flags.10?KeyboardButtonStyle` is present on essentially every modern bot keyboard ⇒ **frequent**.
- `tf_messages_reactions_results` / `_recent_reactions` / `_top_reactors` — fires only when a chat has non-empty reaction results ⇒ **occasional but certain** on any active group.

Both gates that would have caught this iterate **catalog tables only** (`MirrorResolverKeyMatchesShippedDdlTest` → `$catalog->tableNames()`; `MirrorCatalogShipsInMigrationsTest`), and these names are resolver-generated, never catalog entries — which is precisely the blind spot.

**Not my lane to fix and I did not touch it.** Flagging it because it was discovered while answering (b), and because the cheap guard is the same shape as the existing writer: drop rows whose table is absent from the DDL instead of inserting into them.

---

## 7. Claim ledger

**MEASURED** (quoted code + file:line, or executed read-only probe): every writer key and DDL key in §1; `MirrorFactWriter`'s DDL-derived key (`:519-555`, `:567-588`); all suspects (a)–(e); the D1 generator-has-no-caller and no-`2026_08_28`-migration facts; the D2 nullable-column and NULL-identity-writer facts; D3's contradictory keys and the deliberate disabling; the item-5 sweep of every `Schema::create`; the §6 table names and key/positioned flags (probe output).

**INFERRED** (labelled at each use, no DB access): NULL-distinctness defeating the `tl_user_bindings` unique index; duplicate-binding creation under concurrency; `"no such table"` escaping `MirrorFactWriter`'s classification arms; the §6 reachability argument from empty-vector element emission.

**Not attempted, by scope:** no DB, no migrations run, no `.env` read, no live gate, no file created outside `/tmp`.
