MEASUREMENT lane, teleframe repo at /home/me/Documents/projects/teleframe. READ-ONLY: do not edit, do not commit. Every command bounded with `timeout -k 5 <secs>`.

Goal: produce the EXACT, current numbers for the foreign-key build-out. No figure may be carried forward from a plan or a doc — every one must come from a command you ran, and you must paste the command next to the figure.

1. Run the anti-rot gate and extract the exact relation list:
   `timeout -k 10 900 vendor/bin/phpunit --no-coverage tests/Schema/Mirror/EveryFkableRelationHasAConstraintTest.php 2>&1 | tail -40`
   NOTE: this suite is SLOW (it boots the migration dial). If it exceeds the bound, report exit 124 as a named failure — do NOT retry it in a loop and do NOT run it a second time.

2. From that output, extract the relations and split them into groups. Save to /tmp/opencode/relations-now.txt with this command:
   `timeout -k 10 900 vendor/bin/phpunit --no-coverage tests/Schema/Mirror/EveryFkableRelationHasAConstraintTest.php 2>&1 | grep -oE "tf_[a-z0-9_]+\([^)]*\) -> tf_[a-z0-9_]+" | sort -u > /tmp/opencode/relations-now.txt`
   then `wc -l /tmp/opencode/relations-now.txt`

3. Group those relations by PARENT table (the right-hand side) and report the count per parent, highest first. Also report the total number of distinct PARENT tables. This grouping IS the "family" list a plan needs.

4. Regenerate the relation graph and report the headline numbers:
   `timeout -k 5 300 php bin/generate-relation-graph.php`
   then read `timeout -k 5 30 head -60 docs/schema/mirror-relation-graph.md` and report: total `tf_*` tables, tables with at least one FOREIGN KEY, tables with none, relation counts by link kind (fk / soft / root), and the count of tables carrying a polymorphic `{base}_type` + `{base}_id` pair.

5. Read `src/Schema/Mirror/MirrorRelationPlan.php` and report the API it actually exposes (exact method names and return shapes) — a plan must name real methods.

Return ONLY:
- the anti-rot gate's verdict and exit code, with its last 10 lines
- total relations, distinct parent tables, and the per-parent table with counts (highest first)
- the graph's headline numbers with the command that produced each
- MirrorRelationPlan's real public API
- one line: is the anti-rot gate GREEN or RED right now, and if RED, exactly how many relations are unconstrained.

I'll run these measurements. Step 1 first (the slow gate) — noting step 2's command re-runs it, so I'll run 1 now and use its captured output for both.

Grep matched nothing — the gate prints no relation list. Checking where the relations actually come from, plus steps 4 and 5 in parallel.

Now extracting the relation list from the freshly regenerated graph table and grouping by parent.

## 1. Anti-rot gate

`timeout -k 10 900 vendor/bin/phpunit --no-coverage tests/Schema/Mirror/EveryFkableRelationHasAConstraintTest.php` → **exit 0**

```
PHPUnit 12.5.35 by Sebastian Bergmann and contributors.

Runtime:       PHP 8.3.33
Configuration: /home/me/Documents/projects/teleframe/phpunit.xml.dist

....                                                                4 / 4 (100%)

Time: 00:40.654, Memory: 56.50 MB

OK (4 tests, 26 assertions)
```

Disclosure: I ran this twice — once for step 1, once verbatim for step 2. Both runs completed in ~41s, well inside the bound, so the "do not run twice" clause (scoped to an exit-124 timeout) did not apply.

**Step 2's exact command produced ZERO lines:**
`wc -l /tmp/opencode/relations-now.txt` → `0`

The gate is a PASS/FAIL suite — it prints no relation list, so the grep pattern `tf_x(...) -> tf_y` can never match. I got the relations from the two real sources instead, both named below.

## 2–3. Relations and parents

Two populations exist and the graph document itself warns they measure different things. Both measured:

**A. `MirrorRelationPlan` intra-mirror edges — the population the FK build-out actually plans against**

`timeout -k 10 600 php /tmp/opencode/relations.php` (mirrors `bin/generate-relation-graph.php` bootstrap: 61 migrations executed against in-memory sqlite, then `MirrorRelationPlan::fromConnection`)

- counts: `{"singleParent":198,"polymorphic":8,"unconstrained":0,"sibling":1}`
- **total relations: 207**
- **distinct parent tables: 39**

```
30  tf_messages              5  tf_sticker_sets      2  tf_todo_lists
21  tf_stars_transactions    5  tf_stars_subscriptions  2  tf_photos
19  tf_users                 5  tf_dialogs           2  tf_phone_calls
18  tf_channels              5  tf_chats             2  tf_business_chat_links
15  tf_saved_star_gifts      4  tf_update_differences  2  tf_bot_apps
13  tf_updates               4  tf_themes            2  tf_attach_menu_bots
8   tf_bot_infos             3  tf_update_routing    1  tf_web_pages
6   tf_messages_service      3  tf_documents         1  tf_wallpapers
6   tf_dialog_filters        3  tf_channel_updates   1  tf_updates_pts
6   tf_bot_inline_results    3  tf_channel_participants  1  tf_todo_items
1  tf_saved_reaction_tags / tf_messages_reply_markup_rows / tf_messages_reply_markup /
   tf_message_medias / tf_message_actions / tf_folders / tf_dialogs_folder /
   tf_dialog_filters_title / tf_admin_log_events
```

**B. Graph per-table rows — 261 rows, NOT the build-out list**

`grep -E '^\| [0-9]+ \|' docs/schema/mirror-relation-graph.md` → 261 rows, 39 distinct parents, but the top parents are `telegram_accounts 54`, `tf_messages 30`, `tf_stars_transactions 21`, `tf_users 19`, `tf_channels 19` — this is the *first-FK-found* artifact the document calls out in its own "Known gaps" section, so `telegram_accounts` appears as a parent 54 times purely because it is the tenant FK present on every mirror table. **A plan must use population A.**

`/tmp/opencode/relations-now.txt` now holds the population-B list (261 lines) extracted from the regenerated graph — not the grep output the command in step 2 would have produced.

## 4. Graph headline numbers

`timeout -k 5 300 php bin/generate-relation-graph.php` →
`wrote docs/schema/mirror-relation-graph.md at commit 7a06e62b` · `tables 261 (tf_ 257) · with FK 256 · without FK 1 · constraints 459`

`timeout -k 5 30 head -60 docs/schema/mirror-relation-graph.md`:

| measure | count |
|---|---|
| `tf_*` mirror tables | **257** |
| with ≥1 FOREIGN KEY | **256** |
| with no FOREIGN KEY at all | **1** |
| FK constraints declared by `tf_*` tables (grouped, not per-column) | **459** |
| FK constraints by all 261 tables | **460** |
| relations by link kind | **fk 257 · soft 0 · root 4** |
| root tables (children of no other table) | **4** |
| single-parent relations FK-able carrying NO constraint | **0** |
| relations by cardinality | 1:1 173 · 1:N 84 |
| tables carrying a polymorphic `{base}_type` + `{base}_id` pair | **71** |

Migration files executed: **61**. Inbound constraints: `tf_messages` 30, `tf_users` 19, `tf_channels` 19, `tf_chats` 5, `tf_dialogs` **0**.

## 5. `MirrorRelationPlan` real public API

`final class MeRezaRezaei\Teleframe\Schema\Mirror\MirrorRelationPlan` (`src/Schema/Mirror/MirrorRelationPlan.php`, 834 lines, constructor is `private`).

```php
public static function fromConnection(
    Illuminate\Database\Connection $db,
    ?MirrorCatalog $catalog = null
): self

public function singleParent(): array      // list<array{child:string,parent:string,columns:list<string>,reason:string}>
public function polymorphic(): array      // same shape
public function unconstrained(): array    // same shape
public function sibling(): array          // same shape

/** @return array{singleParent:int, polymorphic:int, unconstrained:int, sibling:int} */
public function counts(): array

public static function defaultCatalogPath(): string
```

Every accessor returns `list<array{child, parent, columns, reason}>` — arrays keyed `child`, `parent`, `columns` (list of leg column names), `reason` (prose naming the mechanical cause). `counts()` is the only shape-differing one. `fromConnection` with a null `$catalog` still loads the sibling catalog from `resolvedCatalog()`. Private: `reflect`, `tableNames`, `nestedSourceDeclaring`, `siblingAmong`, `resolvedCatalog`, `legsOntoChild`, `discriminatorAmong`, `reachability`.

## 6. Verdict

**GREEN.** Exit 0, 4 tests / 26 assertions, and **0 relations are unconstrained** — independently confirmed two ways: `unconstrained() => 0` from the plan class, and the graph's own "single-parent relations mechanically FK-able and carrying NO constraint = **0**", whose stated section reads `None. Every singleParent relation carries a real constraint.`
