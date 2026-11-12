You are an L2 agent in /home/me/Documents/projects/teleframe, branch `main`. You own ONE narrow, fully-diagnosed fix: **three migrations adding 9 columns the resolver emits and the DDL lacks.** Do not widen it. Do not spawn subagents (you may NOT).

## The defect, already diagnosed — do not re-investigate, apply it

`tests/Schema/Mirror/ResolvedColumnsMatchShippedDdlTest::test_the_columns_the_ddl_declares_but_the_resolver_never_emits_are_exactly_the_measured_set` fails with **9 columns** the resolver emits that the shipped DDL does not declare. Measured, item by item:

| table | missing columns |
|---|---|
| `tf_messages_replies` | `recent_repliers_type`, `recent_repliers_id` |
| `tf_saved_star_gifts_gift` | `availability_issued`, `host_id_type`, `host_id_id` |
| `tf_stars_transactions_stargift` | `availability_issued`, `host_id_type`, `host_id_id` |
| `tf_todo_lists_title` | resolver emits `text`, DDL declares `title` |

**Why each is real (measured, not assumed):**
- `tf_messages_replies` declares *every* field of `messageReplies` **except** the `recent_repliers` pair (`src/Laravel/Migrations/2026_09_14_200010_create_tf_messages_tables.php:405-421`). And the constructor **does** carry it — `messageReplies#83d60fc2 … recent_repliers:flags.1?Vector<Peer> … = MessageReplies;` at `src/Schema/schema/sources/TL_telegram_v227.tl:1418`. So the resolver is right and the DDL is incomplete. (An earlier lane wrongly concluded this constructor was absent from the scheme; that was a bad probe accessor and is REFUTED.)
- The two star-gift tables resolve through a shared `self::starGiftColumns($table)` helper that omits ctor-carried fields. Note there is **no `tf_saved_star_gifts_gift` catalog entry at all** (measured ABSENT) — establish whether one is required or whether the columns are only reachable another way.
- `tf_todo_lists_title`: the catalog's `tf_todo_lists` base declares `["title","FK→TextWithEntities"]`, so the DDL's `title` column name is the outlier.

Each of these currently degrades silently at write time. That is the whole point of the gate.

## Read these first
- `docs/decisions.md` **D-007** — the finding this implements.
- `tests/Schema/Mirror/ResolvedColumnsMatchShippedDdlTest.php` — the gate. **Do not edit it.** It is the specification.
- **Verify each diagnosis yourself before writing the migration.** If the truth differs, trust the code and say so.

## Baseline you must return to
`Tests: 697, Assertions: 25155, Failures: 2`. After your fix: **`Failures: 1`**, that one being only `test_no_write_reachable_column_declares_a_sql_type_family_the_resolver_does_not` — which a **sibling lane is fixing in `src/Schema/Mirror/MirrorTableResolver.php` (concurrently, right now)** by routing `makeChildPkCols()` through `keyType()`. That sibling's fix may change which type families are reported. **Do not touch `MirrorTableResolver.php`.** If your migration changes the sibling's numbers, report it; do not compensate by editing their file.

## Your deliverables
1. **One new additive migration per group** (the plan's convention is one migration per family group) adding the missing columns with types that match what the resolver emits. Follow the repo's existing migration style — read `2026_09_14_200010_create_tf_messages_tables.php` and the star-gift migrations first and match them exactly (naming, index helpers, `down()`).
2. **`down()` must genuinely reverse each `up()`**, and must be idempotent-safe in the repo's established style.
3. **Prove the gate bites**: your migration absent, the gate fails those 9; your migration present, those 9 clear.
4. **Both dial pins moved together**, by the number of migrations you add: `CURATED_DIAL_COUNT` in `tests/Schema/MySqlDialPortabilityTest.php` and the `assertLessThanOrEqual` in `tests/Schema/ShipDialGoldenTest.php`. They are currently 35 with 35 files on disk. Reason in EACH test's OWN comment. Never delete a pin. Verify the on-disk count matches your new pin value. **The sibling lane is NOT adding migrations**, so the count is yours alone — but re-verify, do not assume.
5. **`docs/schema/mirror-relation-graph.md` REGENERATED**: `php bin/generate-relation-graph.php`, then `--check` must pass. Never hand-edit it. Report `fk`/`soft` before and after.

## Rules that decide the outcome
- **Never weaken an assertion.** Never `markTestSkipped`. Never edit the gate to accommodate your change.
- **Never widen or narrow a primary key to make something fit.** Adding columns is in scope; reshaping keys is not. If a key must change, report it as a separate finding.
- **A comment carrying a wrong number is a defect.** Only publish numbers you measured, with the command.
- **If you edit a file's header, re-resolve every `file:line` citation pointing into it.**
- **Every command carries a real timeout**: `timeout -k 5 <secs> <cmd>`, seconds IMMEDIATELY after the flags.
- **Never print a session value, `access_hash` VALUE, API hash, or DB password.**
- **NEVER touch Telegram, never read `.env`, never run `artisan teleframe:backfill` / `migrate:fresh` / `teleframe:daemon` / `teleframe:regenerate`.** Operator-only.
- **Zero regex** outside `src/Laravel/`, `src/Schema/`, `src/Bot/`.
- **Stage explicit paths. NEVER `git add -A`.** Never `git reset`/`checkout`/`stash`/`clean`. Re-check `git status --short` immediately before committing; if `src/Schema/Mirror/` is dirty, that is the sibling's work — leave it and report it.

## WARNING — the tree has been corrupted twice today
An orphaned agent process rewrote `src/Schema/Mirror/**` every ~16s after cancellation, and a half-applied refactor caused 168 errors before being cleaned up. Both are stopped. If a tracked file you did not touch becomes dirty, or `src/Schema/Mirror/` changes under you, **STOP and report it** rather than committing around it. Commit **atomically and complete**.

## Registry gate — FIRST ACTION, before reading anything
Append to `docs/agent-registry.md`: agent id `open_code/MissingDdlColumns`, LEVEL L2, rung execute, parent L0 orchestrator, artifact your migrations, the two pin tests, the graph, start time, timestamp of that first action.

## Verify before committing — quote REAL summary lines
`timeout -k 10 900 vendor/bin/phpunit tests/Schema tests/Mirror tests/Ingest` — **Failures: 1** and name it · `timeout -k 10 900 vendor/bin/phpunit tests/Console tests/Ingest tests/Schema` · `timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress` · `timeout -k 5 120 php bin/standalone-smoke.php` · `timeout -k 5 120 php bin/generate-relation-graph.php --check`

**If the sibling's fix lands while you work, your final count may read `Failures: 0`.** That is fine and expected — report what you actually measured and say which lane cleared which failure.

## Report back
Registry line · per-column confirmation the diagnosis, and any correction · your migration filenames and shapes · the `down()` for each · the bite proof · both pin values + on-disk count · graph `fk`/`soft` before and after · every gate line with the remaining failure named · commit SHA · whether `tf_saved_star_gifts_gift` needs a catalog entry, and your evidence.

I'll start with the registry gate, then read the required files.

Registry done. Now reading the required context.

The gate test file is dirty with someone else's uncommitted comment change. Noting it — I will not touch or stage it. Reading the required context first.

Now let me measure the actual current failure state.

Diagnosis confirmed exactly (9 columns). Now verifying each claim against the code.

Both pins are already36 (my brief's "35" is stale — 36 files on disk). Now reading the migrations I must match.

Now let me probe the resolver directly to see exact emitted names and types.

All four diagnoses confirmed with exact types. Now the star-gift DDL and the catalog question.

Let me find where the resolver derives these columns so I can cite it accurately.

Recording the graph baseline before I change anything.

Baseline recorded. Now writing migration 1 of3.

Let me restructure `up()` to avoid dynamic method dispatch (phpstan-hostile) while keeping one source of truth.

Now migration 2 — the two star-gift tables (one family group, shared `starGiftColumns`).

Now migration 3 — `tf_todo_lists_title.text`.

Now the bite proof — gate must show the counts falling.

The 9 clear. Now the explicit reverse bite proof — migrations absent.

Both pins now, each reasoned in its own test's own comment.

Pre-existing diagnostic, shifted by my comment lines. Now the second pin.

Now the full gate runs.

The other lane's uncommitted edit to the gate was reverted — the file is now clean at 37. Re-measuring.

roots=37 measured — the committed pin is correct and the transient dirty edit to 36 was wrong. Now the mandated gates.

All gates green except the two expected. Committing the migrations and pins now, then regenerating the graph.

Committed. Now regenerate the graph (the stamp keys off the migrations' last commit, so it must come after).

Both commits in. Final verification run of every gate.

Done. Working tree clean, two commits.

## Registry line
`2026-10-04T15:10:19+02:00 | open_code/MissingDdlColumns | L2 | execute | L0 orchestrator | 3 new additive migrations … pins … graph (regenerate only) |` — first action, before any read.

## Per-column confirmation (all measured, not assumed)

Probe: `MirrorCatalog::load()` + `MirrorTableResolver::resolveAll()` over the real scheme, printing the resolved column list. **All four diagnoses confirmed, no correction needed.**

| column | resolver emits | DDL had | verdict |
|---|---|---|---|
| `tf_messages_replies.recent_repliers_type` | `TinyInt` / TINYINT | absent | real |
| `tf_messages_replies.recent_repliers_id` | `BigInt` / BIGINT | absent | real |
| `tf_saved_star_gifts_gift.availability_issued` | `Integer` | absent | real |
| `tf_saved_star_gifts_gift.host_id_type` | `TinyInt` | absent | real |
| `tf_saved_star_gifts_gift.host_id_id` | `BigInt` | absent | real |
| `tf_stars_transactions_stargift.availability_issued` | `Integer` | absent | real |
| `tf_stars_transactions_stargift.host_id_type` | `TinyInt` | absent | real |
| `tf_stars_transactions_stargift.host_id_id` | `BigInt` | absent | real |
| `tf_todo_lists_title.text` | `String` / TEXT | declared as `title` | real |

The REFUTED sub-claim also holds: `schema/sources/TL_telegram_v227.tl:1418` carries `recent_repliers:flags.1?Vector<Peer>`. **One correction to your brief: the path is `schema/sources/…` at repo root, not `src/Schema/schema/sources/…`** (line number and content right). Minted by `MirrorFieldDecomposer::fromShape()` at `src/Schema/Mirror/MirrorFieldDecomposer.php:44-47` — any peer-shaped field not literally `peer_id` expands to `{field}_type` TINYINT + `{field}_id` BIGINT. The star-gift omission is provably an omission, not a deferral: `starGiftColumns()` already declares the structurally identical `owner_id_type/_id`, `theme_peer_type/_id`, `released_by_type/_id`.

## Migrations

| file | shape |
|---|---|
| `2026_10_04_000300_add_recent_repliers_to_tf_messages_replies.php` | `tf_messages_replies`: `tinyInteger('recent_repliers_type')->default(0)`, `bigInteger('recent_repliers_id')->default(0)` |
| `2026_10_04_000400_add_star_gift_host_and_availability_columns.php` | **both** star-gift tables: `integer('availability_issued')->default(0)`, `tinyInteger('host_id_type')->default(0)`, `bigInteger('host_id_id')->default(0)` — one file because both flatten the same union through the same private `starGiftColumns()` helper (`2026_09_14_200040:252`, `:376`) |
| `2026_10_04_000500_add_text_column_to_tf_todo_lists_title.php` | `tf_todo_lists_title`: `text('text')->nullable()` |

`down()` for each: `eachMissingColumn()` walks the **same** `COLUMNS` list and drops each — identical name, identical order, so it cannot drift from `up()`. Guarded on `Schema::hasTable()`/`hasColumn()` in **both** directions (repo precedent: `2026_09_14_000000`, `2026_09_24_000101`, `2026_09_26_000100`, `2026_09_27_000100`), so a re-run of `up()` or a second `down()` is a no-op. `addColumn()` uses `match` with a throwing `default`, so a name listed without a width is loud, not silent. No PK touched, no FK declared.

**One design decision you should know about:** I **added** `text` and left `title` in place rather than renaming. The gate pins `tf_todo_lists_title.title` by name in `DDL_ONLY_COLUMNS` and asserts the set by exact `assertSame` — renaming makes that pinned entry disappear and turns the mirror-image assertion red, which would mean editing the gate. Adding is additive and non-destructive; the rename is **reported as a finding**, not taken. `tf_todo_lists_list` has the same `title`-instead-of-`text` shape, left untouched for the identical reason.

## Bite proof

| state | files on disk | gate result |
|---|---|---|
| 3 migrations moved to `/tmp` | 36 | `Failures: 2` — `9 resolver-emitted column(s)… tf_messages_replies.recent_repliers_type, … tf_todo_lists_title.text` |
| restored | 39 | `Failures: 1` — the 9 gone |

`test_the_columns_the_ddl_declares_but_the_resolver_never_emits_are_exactly_the_measured_set` stayed green throughout: `tf_todo_lists_title.title` survives in the pinned 27, which is what the add-don't-rename decision buys.

## Pins

Both were already **36**, not 35 — your brief was stale; **36 files** on disk at start, measured. Moved 36 → 39 together, each in its own test's own comment (`MySqlDialPortabilityTest.php:219`, `ShipDialGoldenTest.php:221`). On-disk count after: **39** ✓. Both pin tests: `OK (12 tests, 55 assertions)`.

## Graph

`fk 54 · soft 171 · root 45` — **unchanged before and after**, as they must be (columns only; no key, no constraint). Polymorphic `{base}_type`+`{base}_id` also holds at **71**, because the graph records only each table's *first* such pair and all three already had one. Moved: `migration files executed 36 → 39`, and `tf_messages_replies` now reports its first pair as `recent_repliers_type`/`recent_repliers_id`. `--check` → `fresh at commit df2333e9`, exit 0.

## Gates (final, post-commit)

| gate | result |
|---|---|
| `phpunit tests/Schema tests/Mirror tests/Ingest` | `Tests: 697, Assertions: 25159, Failures: 1, Skipped: 2` |
| `phpunit tests/Console tests/Ingest tests/Schema` | `Tests: 705, Assertions: 21145, Failures: 1, Skipped: 2` |
| `phpstan -c phpstan.neon.dist` | `[OK] No errors` |
| `php bin/standalone-smoke.php` | exit 0, 114 ✓ |
| `php bin/generate-relation-graph.php --check` | `fresh at commit df2333e9`, exit 0 |

The single remaining failure in both runs is `ResolvedColumnsMatchShippedDdlTest::test_no_write_reachable_column_declares_a_sql_type_family_the_resolver_does_not` — **16** `tf_saved_star_gifts_*.id` entries, `resolver emits bigint (BIGINT), shipped DDL declares text`. **Sibling lane's file, `MirrorTableResolver.php`, which I did not touch.** It is at `HEAD~2` (`0aeeafc6`, "a child key column takes its parent's RESOLVED type"), already committed — so these 16 are the *output* of that commit, not a pre-existing state. My brief predicted "1 failure remaining, being the sibling's"; measured reality is the same failure, but it is *newly introduced by their commit* and my migrations neither caused nor changed its count (still exactly 16, unchanged with my files held aside and restored).

Baseline reconcile: `Tests: 697` identical to your baseline; `Assertions` 25155 → 25159 (+4, from the gate now iterating 9 more DDL columns); `Failures: 2 → 1`.

## Commits

- `df2333e9` `fix(mirror): add the nine DDL columns the resolver emits and the dial lacks` — 3 migrations, both pin tests, registry
- `fe7178ad` `docs(relation-graph): regenerate for the nine added DDL columns`

Staged explicit paths only, never `git add -A`. `git status --short` re-checked immediately before each commit; clean after.

## Things you should know

1. **The tree corruption did not recur.** `src/Schema/Mirror/` stayed clean throughout — verified at four points. No unexpected file went dirty.
2. **The gate file was dirty when I started and I did not touch it.** Someone had an uncommitted edit changing the root-count assertion `37 → 36` with a long comment claiming the catalog root count was 37 until `tf_message_entities` was deleted. **That edit was wrong** — I measured `roots=37 total=192` directly against the resolver, and the committed `assertSame(37, …)` is correct. The edit disappeared mid-session (reverted by whoever made it), which is why my first runs saw 3 failures and my later ones see 1. If that lane is still alive, it should be told its measurement was off by one before it re-applies it.
3. **Two wrong numbers in your brief**, both corrected above: the TL path prefix, and the pin baseline 35/35 (actually 36/36).
4. **Models are now behind the DDL** — `TfTodoListTitle::$fillable = ['account_id','todo_list_id','title']` and the `$casts` of `TfMessageReplies`, `TfSavedStarGiftGift`, `TfStarsTransactionStargift` do not mention the new columns. Harmless today (the mirror writes through `MirrorFactWriter`'s raw inserts, not Eloquent mass-assignment), so I left them alone rather than widen scope. Flagging it as a real, small drift.
5. `SchemaRegenerator::APP_OWNED_MIGRATIONS` — I deliberately did **not** add my 3 files. Since `bin/regenerate` no longer produces migrations, every `tf_*` domain migration (including `2026_09_14_200010`) already falls into the "unrecognized hand-authored warn+leave" arm, so my files behave identically to the existing 33. Adding them would be inconsistent, not safer. Noted rather than changed.

## `tf_saved_star_gifts_gift` catalog entry — **NO, and none is possible or needed**

Evidence, three independent probes:

1. `python3 -c "… 'tf_saved_star_gifts_gift' in d"` over `src/Schema/schema/mirror-catalog.json` → `False`. The file has **36** top-level keys; neither `tf_saved_star_gifts_gift` nor `tf_stars_transactions_stargift` is one.
2. It is a **synthesized child**, reachable through the parent root's `base` entry: `tf_saved_star_gifts` declares `["gift", "FK→StarGift"]`. The resolver turns a `FK→` base fact into a child table named after the field — `MirrorTableResolver::resolveTable()` routes every `base` entry whose shape `isFactShape()` into `appendChild()`, and `resolveFkTarget()` names it `{parentTf}_{field}`. My probe confirms it: `tf_saved_star_gifts_gift.parentTf === tf_saved_star_gifts`.
3. The gate's own reachability rule walks `$root->children` filtered by `$child->parentTf === $root->tfName` — which is exactly how it reaches this table today. It was audited and found *missing columns*, not *missing from the catalog*.

Adding a top-level `tf_saved_star_gifts_gift` key would be actively wrong: it would make the resolver treat it as a **root** (36 → 37 roots) and emit it twice — once as a root and once as the parent's child — which is precisely the failure shape the sibling's `keyType()` work is about. The columns were reachable the whole time; only the DDL was behind.
