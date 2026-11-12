You are a Level L2 read-only analyst in the teleframe repo (/home/me/Documents/projects/teleframe, branch main).

CHILD LEVEL: L2. You owe EXACTLY this narrow reading task and nothing else. You must NOT edit, create, or delete ANY file. You must NOT widen scope, must NOT propose fixes, must NOT spawn further subagents. Your output is an ANSWER with quoted code, not a change.

HARD RULE: every command you run must carry a real timeout, with the seconds IMMEDIATELY after the flags: `timeout -k 5 30 <cmd>`. Never `timeout -k 5 php ...` without seconds. Exit 124 is a named failure you report.

TASK: Read `tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php` in full (it is ~600 lines) and answer precisely, with EXACT line numbers and VERBATIM QUOTED code (quote generously — I need the code's own words, not your paraphrase):

1. The full body of the `UNPLACEABLE_KEY_TABLES` constant declared at line 154, quoted exactly, with its entries (lines ~154-200). Then the docblock/comment immediately ABOVE and BELOW it that explains what membership MEANS.

2. What membership in `UNPLACEABLE_KEY_TABLES` actually DOES in code — i.e. find every place the constant is read (grep for `UNPLACEABLE_KEY_TABLES` and `$allowList` in that file and in `tests/Ingest/EveryCataloguedTableIsReachableTest.php`), and quote the assertion(s) each consumer makes. I need to know precisely: does membership (a) mean "this table is KNOWN BROKEN / must be skipped", (b) mean "this table is exempted from this particular check", or (c) something else? Quote the assert() lines and any messages.

3. Read lines ~390-420 (the method using `$allowList`) and quote the whole method with its name, and explain in one sentence what check it drives.

4. Read lines ~470-580 in full and quote it: the comment about peer-keyed tables and the comment at ~535 ("Every table still in UNPLACEABLE_KEY_TABLES declares its synthetic key..."), plus the loop body. Tell me which tables are currently in the constant and what each one's status is.

5. Also read `tests/Ingest/EveryCataloguedTableIsReachableTest.php` around line 388 and quote the surrounding assertion — it references the allow-list, so tell me exactly what it asserts about those tables.

6. Separately: read `tests/Ingest/MirrorDeclaredSourcesPlaceRowTest.php` and find `test_a_table_whose_key_no_payload_can_fill_is_left_undeclared`. Quote it fully. Tell me precisely what it asserts about `tf_message_medias` — does it assert the table is UNREACHABLE/never placed, or does it assert rows ARE placed? Quote the assertion lines exactly. This is the single most important question in your report.

7. Finally: grep `tests/` and `src/` for any test that asserts a row IS written into `tf_message_medias`, or that constructs a `message_media_id`. Report every hit with file:line and a one-line description. Do not edit anything.

RETURN: a single message with sections 1-7, all quotes verbatim with `file:line` citations. No fixes, no recommendations, no edits. If something is ambiguous, say so explicitly rather than smoothing it over.

I'll read the files and grep for the constants and test names.

Report below. All quotes verbatim, all citations `file:line`. Nothing was edited.

---

## 1. `UNPLACEABLE_KEY_TABLES` — the constant and its surrounding prose

The constant body, `tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php:154-160`:

```php
154:     private const UNPLACEABLE_KEY_TABLES = [
155:         'tf_message_actions' => ['message_action_id'],
156:         'tf_message_entities' => ['message_entity_id'],
157:         'tf_reactions' => ['reaction_id'],
158:         'tf_saved_reaction_tags' => ['saved_reaction_tag_id'],
159:         'tf_todo_lists' => ['todo_list_id'],
160:     ];
```

**Important structural finding:** there are **TWO docblocks stacked** above it. The docblock ending at line 124 (with `@var array<string, list<string>>` at 123) is the docblock for the *previous* constant `CONTEXT_KEY_TABLES` (declared at line 69). The docblock actually attached to `UNPLACEABLE_KEY_TABLES` is the **second** one, lines 125-153, and **it has no `@var` tag**. So:

**Docblock immediately ABOVE (the one attached), `:125-153`:**

```php
125:     /**
126:      * Tables whose shipped primary key a decomposed row cannot cover, with the
127:      * column that is unreachable.
128:      *
129:      * Each entry is a TABLE WHOSE FACTS DEGRADE TO KEYING CLUES AND NEVER
130:      * PLACE. `tf_message_medias` left this list on 2026-10-03: its key column
131:      * `message_media_id` is still not a `MessageMedia` constructor parameter,
132:      * but it is now supplied by the `sources.context: ["id"]` overlay —
133:      * a `message` carries at most one `media`, so the enclosing message's id
134:      * IS the media row's identity. Placement is proven end to end in
135:      * `tests/Ingest/MessageMediaReachesTheWriterTest`.
136:      *
137:      * `tf_message_actions` was MEASURED as parallel — `messageService.action`,
138:      * one action per service message — and its `keyFrom` + `sources` were
139:      * written, load-validated, and then REVERTED, so it correctly sits in this
140:      * list again. `isFillable()` calls `message_action_id` unplaceable: no
141:      * `MessageAction` constructor carries an `id` at all, so only a `context`
142:      * overlay could supply it, and this measurement does not yet model an
143:      * overlay. Declaring an edge nothing can fill is the exact lie this
144:      * allow-list exists to prevent, so the unchanged state is the honest one.
145:      * It becomes placeable when `isFillable()` learns about a context-supplied
146:      * key AND a placement test proves the row lands — both, not one.
147:      *
148:      * What remains are tables whose key names a column NO payload and NO
149:      * overlay can supply: `MessageEntity`, `Reaction`, `SavedReactionTag` and
150:      * `TodoList` constructors carry no id of their own, and a correct key for
151:      * them is `(message identity, position)` — a real design step, not a
152:      * catalog annotation, and the reason this list is not empty by fiat.
153:      */
```

**Docblock immediately BELOW** is not about membership at all — it documents the *next* constant, `SCOPE_AWAITING_MIGRATION` (`:207`), and its last paragraph is the one that draws the boundary against this constant, `:200-203`:

```php
200:      * Distinct from `CONTEXT_KEY_TABLES` (key fillable, PK needs context
201:      * propagation through the write path) and from
202:      * `UNPLACEABLE_KEY_TABLES` (key column absent from the payload): here the
203:      * resolver emits a key the payload DOES carry, and only the migration lags.
```

The other, longer prose that defines membership semantics sits one constant earlier — `:73-124`, the docblock for `CONTEXT_KEY_TABLES`. It is the only place that spells out "what the allow-list is not", and it is stale: `:80-85` still lists **six** entries including `tf_message_medias` (`message_media_id`), and `:100` says "These six declare their synthetic key `NOT NULL`", while the constant now holds **five**.

```php
 73:     /**
 74:      * Tables whose shipped primary key names a coordinate the decomposed row
 75:      * CANNOT carry, so their facts degrade to a per-row keying clue instead of
 76:      * placing. Measured against the shipped catalog on 2026-10-02 and asserted
 77:      * as a CLOSED set by
 78:      * `test_the_set_of_tables_whose_shipped_key_a_row_cannot_cover_is_exactly_the_measured_allow_list`.
 79:      *
 80:      * Every entry is now ONE shape: a union store whose shipped PK names a
 81:      * synthetic id the DDL has and no constructor carries —
 82:      * `tf_message_actions` (`message_action_id`), `tf_message_entities`
 83:      * (`message_entity_id`), `tf_message_medias` (`message_media_id`),
 84:      * `tf_reactions` (`reaction_id`), `tf_saved_reaction_tags`
 85:      * (`saved_reaction_tag_id`), `tf_todo_lists` (`todo_list_id`).
```

and, at `:108-121`:

```php
108:      * The allow-list does not describe that corruption surface, and it is not
109:      * meant to: it describes tables that never PLACE. A table whose key column
110:      * carries a DDL default is not protected by the NOT NULL drop, so any
111:      * future regression in a peer-keyed or default-keyed table surfaces as
112:      * silent 0/0 rows rather than a clue.
...
119:      * Distinct from `CONTEXT_KEY_TABLES`: there the key column IS a real
120:      * base/ctor column and only the ENCLOSING context is missing, so the
121:      * oracle reads it as fillable. Here the column is absent outright.
```

---

## 2. What membership actually DOES in code

Only **three** reads of the constant exist in the whole repo (grep for `UNPLACEABLE_KEY_TABLES` across `tests/` and `src/` returns exactly the declaration, three cross-references in prose, and two code reads):

```
tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php:401:        $allowList = self::UNPLACEABLE_KEY_TABLES;
tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php:558:        foreach (self::UNPLACEABLE_KEY_TABLES as $tfName => $cols) {
tests/Ingest/EveryCataloguedTableIsReachableTest.php:388:  …MirrorResolverKeyMatchesShippedDdlTest::UNPLACEABLE_KEY_TABLES.   ← prose only
```

**Consumer A — equality assertion, `:404-412`:**

```php
404:         self::assertSame(
405:             $allowList,
406:             $unfillable,
407:             'the set of catalog tables whose shipped primary key a decomposed row cannot cover '
408:             .'has changed: a NEW entry means a table whose facts degrade to keying clues and never '
409:             .'place (add an expressed keyFrom derivation, or widen the allow-list with a reason); a '
410:             .'MISSING entry means a table was fixed and should be re-classified rather than left '
411:             .'floating in an allow-list that no longer describes reality.',
412:         );
```

**Consumer B — DDL-default assertion, `:558-566`:**

```php
558:         foreach (self::UNPLACEABLE_KEY_TABLES as $tfName => $cols) {
559:             foreach ($cols as $col) {
560:                 self::assertNull(
561:                     $this->columnDefault($db, $tfName, $col),
562:                     "{$tfName}.{$col} declares a DDL default, so this table is NOT protected by the NOT NULL drop — "
563:                     .'reclassify it: a table with a default can be inserted at a 0/0 key and corrupt silently',
564:                 );
565:             }
566:         }
```

**Consumer C — `EveryCataloguedTableIsReachableTest.php` does NOT read the constant.** It mentions it only inside a prose excuse string (see section 5).

**So, precisely: it is (a) AND (b), and the two consumers assert opposite things about the direction of change.**

- (a) The constant is a **description of a measured fact** — "these tables' facts degrade to keying clues and never place" — pinned by `assertSame` in **both** directions (a new entry is a regression; a missing entry means reclassify). It is not a permission list.
- (b) It *also* exempts those five tables from the `assertNull(columnDefault)` check being scoped to them — i.e. they are the tables expected to have **no** DDL default, and the loop consumes membership as "these must be NOT NULL with no default, so a bare insert raises".

It is **not** a blanket "skip this table" exemption: the check at `:392-397` runs `isFillable()` for **every** catalog table and collects the unfillable ones; the constant is compared to that computed set, not used to filter it. Nothing anywhere tests membership as "therefore this table is fine". The clearest statement of the limits, `:374-378`:

```php
374:      * This set describes tables that never PLACE. It is not a register of every
375:      * key-hazard in the catalog — a table whose key column carries a DDL default
376:      * can be inserted with a 0/0 key and corrupt silently while still placing,
377:      * and no membership here says anything about that. The default-key hazard
378:      * is recorded on the constant itself.
```

Note the claim "the default-key hazard is recorded on the constant itself" is **not** true of the attached docblock (`:125-153` says nothing about DDL defaults); it only appears in the `:73-124` block that belongs to `CONTEXT_KEY_TABLES`. Flagging that as a genuine inconsistency, not smoothing it.

---

## 3. The method at `:383-413` (drives the `$allowList` check)

Full method plus its docblock:

```php
338:     /**
339:      * THE STATIC GATE for the defect class a runtime guard cannot catch.
340:      *
341:      * The claim "the shipped DDL under-declares a table's identity" has two
342:      * independent halves, and only ONE of them is per-row:
343:      *
344:      *   - "the shipped `primary([...])` is not the key the resolver writes" is
345:      *     STATIC — catalog versus migration. Asserted by
346:      *     `test_every_catalog_table_ships_the_key_the_resolver_writes`.
347:      *   - "the row the decomposer builds cannot cover that key" is a fact
348:      *     about the CATALOG entry's key derivation, and it is also static.
349:      *
350:      * Someone once tried to assert the second half inside
351:      * `MirrorFactWriter::placeRow()`, per row, at runtime. It was wrong for two
352:      * measured reasons: it false-fired on `tf_bot_infos` and
353:      * `tf_saved_star_gifts` (whose `id` arrives via an expressed `keyFrom`
354:      * derivation, so a row legitimately lacks `id` under its own name), and it
355:      * threw a non-`QueryException` from inside `write()`'s loop, aborting the
356:      * whole batch instead of degrading to a per-row clue. The runtime
357:      * degradation contract is pinned in
358:      * `tests/Ingest/MirrorFactWriterUnplaceableKeyDegradesTest.php`; this is
359:      * where the STATIC half lives.
360:      *
361:      * So the set below is asserted EQUAL to a closed, measured allow-list.
362:      * That direction is the point: it fails when a table JOINS the set (a new
363:      * unfillable key is a regression) as well as when one leaves it (a fixed
364:      * table must be re-classified rather than silently forgotten).
365:      *
366:      * The list is measured, not guessed. Each entry is a union store whose
367:      * shipped PK names a synthetic id (`message_action_id`, `reaction_id`, …)
368:      * that the constructor does not carry. At runtime these degrade gracefully —
369:      * the decomposer emits a `keying column ... missing from payload` clue and
370:      * the row does not place. That is the documented behaviour of the curated
371:      * dial, NOT a silent drop, and each is a real open gap rather than a
372:      * naming fix.
373:      *
374:      * This set describes tables that never PLACE. It is not a register of every
375:      * key-hazard in the catalog — a table whose key column carries a DDL default
376:      * can be inserted with a 0/0 key and corrupt silently while still placing,
377:      * and no membership here says anything about that. The default-key hazard
378:      * is recorded on the constant itself.
379:      *
380:      * @see self::CONTEXT_KEY_TABLES for the separate class whose key IS
381:      *       fillable by name but whose PK needs context propagation.
382:      */
383:     public function test_the_set_of_tables_whose_shipped_key_a_row_cannot_cover_is_exactly_the_measured_allow_list(): void
384:     {
385:         [$catalog, $resolver, $scheme] = $this->pipeline(withScheme: true);
386: 
387:         $unfillable = [];
388:         foreach ($catalog->tableNames() as $tfName) {
389:             $entry = $catalog->table($tfName);
390:             $table = $resolver->resolveAll([$tfName])[0];
391: 
392:             foreach ($table->keyColumns as $col) {
393:                 if ($this->isFillable($entry, $table, $scheme, $col)) {
394:                     continue;
395:                 }
396:                 $unfillable[$tfName][] = $col;
397:             }
398:         }
399:         ksort($unfillable);
400: 
401:         $allowList = self::UNPLACEABLE_KEY_TABLES;
402:         ksort($allowList);
403: 
404:         self::assertSame(
405:             $allowList,
406:             $unfillable,
407:             'the set of catalog tables whose shipped primary key a decomposed row cannot cover '
408:             .'has changed: a NEW entry means a table whose facts degrade to keying clues and never '
409:             .'place (add an expressed keyFrom derivation, or widen the allow-list with a reason); a '
410:             .'MISSING entry means a table was fixed and should be re-classified rather than left '
411:             .'floating in an allow-list that no longer describes reality.',
412:         );
413:     }
```

**One sentence:** it drives a closed-set equality gate — it recomputes, for every catalogued table, which of its resolver key columns `isFillable()` says no payload can supply, and asserts that computed set is *exactly* the hand-maintained allow-list, in both directions.

---

## 4. `:470-586` — peer-keyed comments, the default-hazard test, and current statuses

The peer-keyed comment at `:478-489` (precedes `test_a_peer_keyed_table_places_its_whole_key_pair_with_no_clue`):

```php
478:     /**
479:      * The regression that motivated the peer branch in `isFillable()`: the two
480:      * peer-keyed tables were pinned in `UNPLACEABLE_KEY_TABLES` as broken when
481:      * they place perfectly. This asserts it end to end — real decomposer, real
482:      * writer, real shipped migration — so a future oracle that forgets the peer
483:      * pair again fails HERE first, with a symptom a reader can believe.
484:      *
485:      * A peer key is two columns from one payload field, so the assertion is on
486:      * BOTH halves landing with the wire's own peer: `peer_type` is the
487:      * canonical enum (1=user, 2=chat, 3=channel) and `peer_id` the id Telegram
488:      * supplied. Zero clues, zero write clues.
489:      */
```

The comment at `:531-548` and the method that reads the constant:

```php
531:     /**
532:      * WHY `tf_dialogs` LEAVING the allow-list is not the same as `tf_dialogs`
533:      * BEING SAFE — the difference is a DDL default, measured here.
534:      *
535:      * Every table still in `UNPLACEABLE_KEY_TABLES` declares its synthetic key
536:      * `NOT NULL` with NO default, so a bare insert fails loudly: the fact is
537:      * dropped and a clue is reported. Bad, but honest. `tf_dialogs` declares
538:      * `peer_type`/`peer_id` with `->default(0)`, so the same bare insert
539:      * SUCCEEDS at `(account_id, 0, 0)` — a dialog fact silently written against
540:      * a peer nobody has. That is the shape of the hazard, asserted so the
541:      * difference cannot be forgotten when the next table is classified.
542:      *
543:      * Deliberately NOT a runtime guard, and deliberately NOT an allow-list
544:      * entry: the behavioural fix belongs in `placeRow()`, which another lane
545:      * owns. This test reads the SHIPPED DDL for the defaults (stable) rather
546:      * than the write path's current behaviour (being changed), so it stays true
547:      * across that fix instead of pinning the bug it is about to remove.
548:      */
549:     public function test_a_peer_keyed_table_with_a_ddl_default_would_corrupt_silently_not_drop_loudly(): void
550:     {
551:         $db = $this->shippedSchema(
552:             self::PACKAGE_ROOT.'/src/Laravel/Migrations/2026_09_14_200004_create_tf_dialogs_tables.php',
553:             self::PACKAGE_ROOT.'/src/Laravel/Migrations/2026_09_14_200050_create_tf_misc_tables.php',
554:             self::PACKAGE_ROOT.'/src/Laravel/Migrations/2026_09_29_000100_create_tf_mirror_gap_tables.php',
555:         );
556: 
557:         // The allow-list's shape: NOT NULL, no default → a bare insert RAISES.
558:         foreach (self::UNPLACEABLE_KEY_TABLES as $tfName => $cols) {
559:             foreach ($cols as $col) {
560:                 self::assertNull(
561:                     $this->columnDefault($db, $tfName, $col),
562:                     "{$tfName}.{$col} declares a DDL default, so this table is NOT protected by the NOT NULL drop — "
563:                     .'reclassify it: a table with a default can be inserted at a 0/0 key and corrupt silently',
564:                 );
565:             }
566:         }
567: 
568:         // tf_dialogs' shape: defaulted on the peer halves → the same insert SUCCEEDS.
569:         self::assertSame(
570:             '0',
571:             $this->columnDefault($db, 'tf_dialogs', 'peer_type'),
572:             'tf_dialogs.peer_type must still default to 0 — that default is the documented hazard',
573:         );
574: 
575:         // And the consequence, measured against the real shipped DDL: a dialog
576:         // row inserted without its peer key lands at (account_id, 0, 0) instead
577:         // of being rejected. Written through a plain insert so the assertion is
578:         // about the DDL, not about placeRow()'s current behaviour.
579:         $db->table('tf_dialogs')->insert(['account_id' => 1, 'constructor' => 'dialog', 'top_message' => 0]);
580:         $corrupt = $db->table('tf_dialogs')->where('account_id', 1)->where('peer_type', 0)->where('peer_id', 0)->first();
581:         self::assertNotNull(
582:             $corrupt,
583:             'tf_dialogs must still accept a key-less row at (account_id,0,0) — if this starts failing the DDL '
584:             .'gained NOT NULL protection and the hazard this documents is gone',
585:         );
586:     }
```

**Current members and each one's status (per the code's own words):**

| Table | Unfillable column | Status per the file |
|---|---|---|
| `tf_message_actions` | `message_action_id` | In the list again by design: `keyFrom` + `sources` were written, load-validated, then **REVERTED** (`:137-146`). Parallel to the media case was measured and confirmed, but `isFillable()` does not model a context overlay, so its edge would be the "exact lie this allow-list exists to prevent". Leaves when `isFillable()` models the overlay **and** a placement test proves the row lands — "both, not one" (`:145-146`). |
| `tf_message_entities` | `message_entity_id` | Genuinely open: `MessageEntity` ctor carries no id; correct key is `(message identity, position)`, "a real design step, not a catalog annotation" (`:148-152`). |
| `tf_reactions` | `reaction_id` | Same as above (`:148-152`). |
| `tf_saved_reaction_tags` | `saved_reaction_tag_id` | Same as above (`:148-152`). |
| `tf_todo_lists` | `todo_list_id` | Same as above (`:148-152`). |

**Not members, mentioned in the prose:** `tf_message_medias` — "left this list on 2026-10-03" (`:130`); `tf_dialogs` / `tf_saved_dialogs` — "were in this list until 2026-10-02 and were WRONG", removed because the peer key IS fillable (`:87-96`).

**Ambiguity worth stating plainly:** `:535` says "Every table still in `UNPLACEABLE_KEY_TABLES` declares its synthetic key `NOT NULL` with NO default". The code asserts only **no default** (`assertNull(columnDefault(...))`). It never asserts `NOT NULL`. The `NOT NULL` claim is not verified anywhere in this file — the migration declares `bigInteger` non-nullable by default in Laravel, so it may hold, but the test does not pin it. Also `:558` iterates `$cols`, so a table with two unfillable columns would be checked twice; no such table exists today.

---

## 5. `EveryCataloguedTableIsReachableTest.php` around line 388

The `:388` hit is the **tail of a prose excuse string** on the `UNREACHABLE` constant, not an assertion:

```php
375:         'tf_saved_reaction_tags' => 'UNREACHABLE BY KEY — same mechanism as `tf_todo_lists`, same '
376:             .'deliberate omission. The edge `messages.savedReactionTags.tags` is ACCEPTED by the real '
377:             .'validator (measured: OK) and walks, but the shipped DDL '
378:             .'(src/Laravel/Migrations/2026_09_29_000100_create_tf_mirror_gap_tables.php:106-112) keys it '
379:             .'`primary([\'account_id\', \'saved_reaction_tag_id\'])`, and nothing carries '
380:             .'`saved_reaction_tag_id`: `TL:1814 savedReactionTag#cb6ff828 flags:# reaction:Reaction '
381:             .'title:flags.0?string count:int` has no id, and its only carrier '
382:             .'TL:1817 messages.savedReactionTags#3259950a tags:Vector<SavedReactionTag> hash:long` has '
383:             .'none either. A tag\'s real identity is its `reaction`, which would make the key '
384:             .'`(account_id, reaction)` — again a MIGRATION change (Task 2.2). This entry is additionally '
385:             .'pinned as undeclared by '
386:             .'tests/Ingest/MirrorDeclaredSourcesPlaceRowTest::test_a_table_whose_key_no_payload_can_fill_is_left_undeclared '
387:             .'and as unplaceable by '
388:             .'tests/Schema/MirrorResolverKeyMatchesShippedDdlTest::UNPLACEABLE_KEY_TABLES.',
```

The excuse map's consumption — the only code that reads `UNREACHABLE`, `:417-433`:

```php
417:         // A table is covered when the walk REACHES it, or when the catalog gives
418:         // it a ctor the top-level route can dispatch. The second arm is not a
419:         // loophole: it is how a top-level entity table is meant to arrive, and
420:         // `tf_messages` is the shipped example.
421:         $uncovered = [];
422:         foreach ($catalog->tableNames() as $table) {
423:             if (isset($walked[$table])) {
424:                 continue;
425:             }
426:             if ($this->routableTopLevel($catalog, $table)) {
427:                 continue;
428:             }
429:             if (isset(self::UNREACHABLE[$table])) {
430:                 continue;
431:             }
432:             $uncovered[] = $table;
433:         }
```

and the gate on the excuses being *needed*, `:464-483`:

```php
464:         foreach (self::UNREACHABLE as $table => $reason) {
465:             self::assertTrue(
466:                 $catalog->has($table),
467:                 "UNREACHABLE names '{$table}', which is not in the catalog — remove the stale excuse",
468:             );
469:             self::assertNotSame(
470:                 '',
471:                 trim($reason),
472:                 "UNREACHABLE['{$table}'] must carry a reason; \"we could not think of one\" is not a reason",
473:             );
474:             self::assertFalse(
475:                 isset($walked[$table]),
476:                 "UNREACHABLE['{$table}'] is now REACHED by the walker (via: "
477:                 .implode(', ', $walked[$table] ?? []).') — delete the excuse so the table is honestly covered',
478:             );
479:             self::assertFalse(
480:                 $this->routableTopLevel($catalog, $table),
481:                 "UNREACHABLE['{$table}'] is routable by its own top-level ctor — delete the excuse",
482:             );
483:         }
```

**What it asserts about those tables:** membership in `UNREACHABLE` is an **excuse**, and it asserts the excuse is (i) a real catalogued table, (ii) carries a non-empty reason, (iii) is **NOT** reached by the walker, and (iv) is **NOT** routable by its own top-level ctor. So it asserts the table is *unreachable as an edge* — it says nothing about whether a row can land. `tf_message_medias` is **not** in `UNREACHABLE`; the four currently carrying an excuse here are `tf_reactions` (reason at `:344-355`), `tf_todo_lists` (`:357-373`), `tf_saved_reaction_tags` (`:375-388`), `tf_admin_log_events` (`:390-401`, refused **by policy** via `MirrorResultPolicy::DEFAULT_METHODS`).

---

## 6. `MirrorDeclaredSourcesPlaceRowTest::test_a_table_whose_key_no_payload_can_fill_is_left_undeclared`

Full docblock and method, `:400-450`:

```php
400:      * payload" has to be MEASURED, not assumed, and two entries left this list
401:      * on 2026-10-03 because their key had become fillable.
402:      *
403:      * The list pins the honest question: an edge is a PROMISE that a row can
404:      * land, and a promise nothing can keep is worse than silence, because it
405:      * reads as fixed. A table's shipped primary key names a column no payload
406:      * carries (`message_entity_id`, `reaction_id`, `saved_reaction_tag_id`,
407:      * `todo_list_id`) — their own constructors have no id, so the row would die
408:      * at the decomposer with "keying column missing from payload".
409:      *
410:      * ## WHY `tf_message_medias` AND `tf_message_actions` LEFT THIS LIST
411:      *
412:      * They were here because their shipped key names a fabricated parent-link
413:      * column (`message_media_id`, `message_action_id`) that no `MessageMedia`
414:      * or `MessageAction` constructor carries. That is still true — and it is
415:      * now OVERCOME rather than ignored. `keyFrom` + `sources.context` express
416:      * what the wire actually means: a `message` carries AT MOST ONE `media`
417:      * (`message#7600b9d3 ... media:flags.9?MessageMedia`) and a
418:      * `messageService` at most one `action`, so each row's identity IS its
419:      * enclosing message's `id`, overlaid by `context: ["id"]`.
420:      *
421:      * The claim is proven rather than asserted by
422:      * `tests/Ingest/MessageMediaReachesTheWriterTest`, which places the row
423:      * against the real shipped migration and pins the discriminator and the
424:      * key.
425:      *
426:      * `tf_message_actions` was MEASURED as the exact parallel — one `action`
427:      * per `messageService` — and its edge was written, validated, and then
428:      * REVERTED. `MirrorResolverKeyMatchesShippedDdlTest::isFillable()` still
429:      * reports `message_action_id` unplaceable, because no `MessageAction`
430:      * constructor carries an `id`; only the overlay supplies it, and that
431:      * test's measurement does not yet model an overlay. An edge whose key
432:      * nothing can fill is the lie this list exists to prevent, so the honest
433:      * state is unchanged. The other four keep their place for the same
434:      * reason: `MessageEntity`, `Reaction`, `SavedReactionTag` and `TodoList`
435:      * constructors carry no id of their own, and their correct key is
436:      * `(message identity, position)` — a real design step, not an annotation.
437:      */
438:     public function test_a_table_whose_key_no_payload_can_fill_is_left_undeclared(): void
439:     {
440:         $catalog = $this->shippedCatalog();
441:         $undeclared = ['tf_message_entities', 'tf_reactions', 'tf_saved_reaction_tags', 'tf_todo_lists'];
442: 
443:         foreach ($undeclared as $table) {
444:             self::assertNull(
445:                 $catalog->table($table)->sources,
446:                 "{$table} keys on a fabricated parent-link column no payload carries — "
447:                 .'declaring an edge for it would promise rows that can never land',
448:             );
449:         }
450:     }
```

### ⚠️ THE ANSWER TO YOUR MOST IMPORTANT QUESTION

**`tf_message_medias` is NOT in that test's array.** The literal is `:441`:

```php
441:         $undeclared = ['tf_message_entities', 'tf_reactions', 'tf_saved_reaction_tags', 'tf_todo_lists'];
```

The assertion therefore says nothing *whatsoever* about `tf_message_medias` — it does **not** assert the table is unreachable, and it does **not** assert rows are placed. It asserts only that **four other tables have `sources === null`**. If you were looking for a test that pins `tf_message_medias` as never-placed, this is not it, and its docblock's headline (`:410`) is historical: it describes `tf_message_medias` as having **left** the list.

**The converse test in the same file is where `tf_message_medias` actually appears, and it asserts the row IS reachable and keyed — `:452-489`:**

```php
452:     /**
453:      * The converse, so the list above cannot rot into "everything is fine".
454:      *
455:      * Two tables now DO carry an edge and DO place a row. If a future change
456:      * removes their edge or breaks their `keyFrom`, the entry silently returns
457:      * to the state this suite was written to catch — so the declaration is
458:      * asserted here as positively as the absence is above.
459:      */
460:     public function test_a_table_whose_key_became_fillable_carries_the_edge_that_fills_it(): void
461:     {
462:         $catalog = $this->shippedCatalog();
463: 
464:         foreach (['tf_message_medias'] as $table) {
465:             $sources = $catalog->table($table)->sources;
466:             self::assertNotNull($sources, "{$table} now has a fillable key and must declare the edge that fills it");
467:             self::assertSame(
468:                 'media',
469:                 $sources[0]['field'],
470:                 "{$table}'s edge must name the real wire field it is filled from",
471:             );
472:             self::assertSame(
473:                 ['id'],
474:                 $sources[0]['context'],
475:                 "{$table}'s key comes from the enclosing message id — the overlay must say so",
476:             );
477:             self::assertSame(
478:                 ['message_media_id' => 'id'],
479:                 $catalog->table($table)->keyFrom,
480:                 "{$table} derives its one key column by the overlay's path and nothing else",
481:             );
482:             self::assertSame(
483:                 'id',
484:                 $catalog->table($table)->keySource($catalog->table($table)->key[0]),
485:                 "{$table}'s KEY COLUMN must be the one the overlay supplies — a keyFrom naming a "
486:                 .'different column would leave the primary key unfilled',
487:             );
488:         }
489:     }
```

Note a **live inconsistency** (reporting, not smoothing): the docblock at `:455` says "**Two** tables now DO carry an edge", but the array at `:464` is `['tf_message_medias']` — one table. `tf_message_actions` is the missing second one, consistent with `:426-433` saying its edge was REVERTED. Also note `:466`'s message text uses `{message_media_id}` where `$table` interpolates — it says "`tf_message_medias now has a fillable key`", which is correct.

---

## 7. Every test asserting a row IS written into `tf_message_medias` / constructing `message_media_id`

Grep for `message_media_id` in `tests/` returns exactly **two code sites** (all other hits are comments), and grep for `tf_message_medias` combined with `insert|count(|first|assert` returns exactly **two**, both in the same file.

**Code hits (assert rows ARE placed):**

| file:line | description |
|---|---|
| `tests/Ingest/MessageMediaReachesTheWriterTest.php:283-287` | `assertSame(1, $db->table('tf_message_medias')->count(), 'exactly one media row must place for a message carrying one media')` — asserts **exactly one row lands**. |
| `tests/Ingest/MessageMediaReachesTheWriterTest.php:289-290` | `$row = $db->table('tf_message_medias')->where('account_id', self::ACCOUNT)->first();` then `assertSame('messageMediaDocument', $row->constructor, 'the discriminator names the real variant')` — asserts the row's discriminator. |
| `tests/Ingest/MessageMediaReachesTheWriterTest.php:291-295` | **the only construction/assertion of a `message_media_id` value in the suite:** `self::assertSame(38826512, (int) $row->message_media_id, 'the media row is keyed by the enclosing message id — a message carries at most one media')`. |
| `tests/Ingest/MessageMediaReachesTheWriterTest.php:278` | `assertSame([], $clues, 'the media fact must decompose with NO write clue')` — the anti-half-truth guard. |
| `tests/Ingest/MessageMediaReachesTheWriterTest.php:227-245` | Asserts the walker reaches `tf_message_medias` and that `$media['id'] === 38826512` from the context overlay ("'the context overlay must supply the ENCLOSING message id — it is the media row's identity'"). |
| `tests/Ingest/MirrorDeclaredSourcesPlaceRowTest.php:478` | `['message_media_id' => 'id']` — the *catalog declaration* of the key mapping, not a row value. |

**Negative/counterfactual hits (rows are asserted NOT to be reached under a mutated catalog):**

| file:line | description |
|---|---|
| `tests/Ingest/MessageMediaReachesTheWriterTest.php:187-192` | `assertNotContains('tf_message_medias', $tables, 'without a declared sources edge the walker must not look at media — otherwise this test would not be proving the edge is what makes the row reachable')` — scoped to a catalog with the edge deleted; `:204-210` then asserts `tf_documents` is *still* found. |
| `tests/Ingest/NestedIngestTest.php:126` | `assertSame(0, DB::table('tf_messages_media')->count())` — note: that is the **`tf_messages_media`** sidecar, **not** `tf_message_medias`; the comment at `:118-125` says media is a shared catalog node skipped by the children walk "it has its own key and its own ingest context". **This is not a statement about `tf_message_medias`.** |

**Prose-only mentions of `tf_message_medias` (no assertion, listed for completeness):** `tests/Ingest/MirrorBusLedgerSurvivesRollbackTest.php:138` (asserts a *clue ledger row* names the table in its `table` column, not that a mirror row lands); `tests/Ingest/NestedEdgePlacesRealValuesTest.php:70,96`; `tests/Ingest/RichMessageChildPlacesRowTest.php:64` (migration path constant); `tests/Ingest/MessageChildSetParityTest.php:93,327`; `tests/Schema/MirrorCatalogShipsInMigrationsTest.php:55,212`; `tests/Schema/MirrorScopedKeyDeclarationTest.php:245`; `tests/Schema/ShipDialGoldenTest.php:78`; `tests/Schema/MySqlDialPortabilityTest.php:73`; `tests/Laravel/Migrations/TextWithEntitiesChildCarriesItsTextTest.php:74-80`; `tests/Mirror/MirrorFactWriterParentFirstOrderingTest.php:90`; `tests/Ingest/DeleteUpdateRemovesTheMessageTest.php:75`; `src/Schema/Mirror/{MirrorCatalog.php:177,179, MirrorFactDecomposer.php:273, MirrorTableResolver.php:145,181,362}`; `src/Teleframe/Ingest/{SafeDelete.php:72, MirrorResultPolicy.php:30}`; migrations `2026_09_29_000100_create_tf_mirror_gap_tables.php:14,30,132-147,288-289` and `2026_09_14_299999_create_tf_foreign_keys.php:83`.

**Bottom line for section 7:** the only place in the repo that proves a `message_media_id` **value** is constructed and asserted is `tests/Ingest/MessageMediaReachesTheWriterTest.php:283-295`, and it asserts the row **IS** placed, carrying the enclosing message's id as its key.

---

### Ambiguities I am flagging rather than resolving

1. **Two docblocks, one constant.** The prose that actually documents the DDL-default hazard and the "these six" count belongs to `CONTEXT_KEY_TABLES` (`:73-124`), while `UNPLACEABLE_KEY_TABLES`'s own docblock (`:125-153`) has no `@var` tag and no default-hazard text — despite `:378` asserting "The default-key hazard is recorded on the constant itself." The attached docblock also contradicts the stale `:80-85` list by omitting `tf_message_medias`.
2. **`NOT NULL` is asserted in prose but not in code** (`:535-537` vs the `assertNull(columnDefault(...))` at `:560`).
3. **`test_a_table_whose_key_no_payload_can_fill_is_left_undeclared` does not mention `tf_message_medias` at all**; its `tf_message_medias`-shaped sibling is `test_a_table_whose_key_became_fillable_carries_the_edge_that_fills_it`, whose docblock says "Two tables" while its array holds one.
4. **`tf_message_actions` is in `UNPLACEABLE_KEY_TABLES` while its key is, per `:410-419`, logically fillable by the same overlay that makes media work** — the stated reason is that `isFillable()` does not model overlays, not that the wire lacks the identity. Two adjacent constants therefore encode two different verdicts on structurally identical situations.
5. I did **not** run the test suite (L2 read-only, and LAW 2 forbids long terminal runs), so every claim above is from source text, not from an observed run. I have no evidence these tests currently pass.
