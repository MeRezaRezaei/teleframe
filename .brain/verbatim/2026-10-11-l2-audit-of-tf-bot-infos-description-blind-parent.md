You are an L2 investigator, child of L1 `G2BlindParents`. WORKING DIRECTORY: /home/me/Documents/projects/teleframe

**Your level is L2.** You owe ONE narrow thing: an evidence report on the pair of blind-parent tables `tf_bot_infos_description` (parent) with children `tf_bot_infos_description_photo` and `tf_bot_infos_description_document`. You must NOT re-plan, MUST NOT widen scope, MUST NOT edit ANY file (no src/, no tests/, no docs/, no bin/, no .brain/). You are READ-ONLY. Do not commit/push/stage anything. Every command bounded with `timeout -k 5 <secs>`.

## The question
`php bin/audit-fidelity.php` reports these as UNEXPLAINED C5 rows and calls the PARENT a "blind parent" — meaning the audit holds NO TL type for `tf_bot_infos_description`:

```
C5 | tf_bot_infos_description_document | fk:tf_bot_infos_description_document->tf_bot_infos_description
   TL: this audit holds NO TL type for `tf_bot_infos_description`, so it cannot read what Telegram nests there
C5 | tf_bot_infos_description_photo | fk:tf_bot_infos_description_photo->tf_bot_infos_description
```

## What to establish, with quoted evidence
1. **The shipped DDL.** Read `src/Laravel/Migrations/2026_09_14_200041_create_tf_bots_tables.php` (around lines 184-232) and `src/Laravel/Migrations/2026_10_04_000850_add_tf_bot_family_foreign_keys.php`. Report the exact columns and exact foreign keys of all three tables, with file:line.

2. **The TL, verbatim, with line numbers.** Read `schema/sources/TL_telegram_v227.tl` and quote the `botInfo#...` constructor line verbatim with its line number. Note that line 697 is believed to be the relevant one. State EXACTLY what TL type each of `description`, `description_photo`, `description_document` is (scalar string? bare type? flags-conditional?). Give the base type and the flags mask verbatim.

3. **The catalog.** Read `src/Schema/schema/mirror-catalog.json`, entry `tf_bot_infos` (it has `tl: "BotInfo"`). Quote its `children` array verbatim. CRITICAL QUESTION: does `tf_bot_infos`'s own catalog `children` already declare `description` as a scalar column spec AND `description_photo`/`description_document` as `FK→Photo`/`FK→Document`? Report what you find verbatim.

4. **THE DECISIVE QUESTION — is this a fabricated decomposition of a scalar?**
   The hypothesis under test: `botInfo.description` is a plain `flags.1?string` SCALAR. A single scalar string cannot be decomposed into a parent table `tf_bot_infos_description` holding one row per bot PLUS two child tables hanging off THAT parent. If true, the `tf_bot_infos_description` parent table itself is fabricated (the same class already folded twice in this repo for `tf_saved_star_gifts_gift_num` and `tf_channel_participants_{inviter,kicked_by,promoted_by}` — read `src/Laravel/Migrations/2026_10_08_000100_fold_channel_participant_scalars_onto_the_participant_fact.php` and `src/Laravel/Migrations/2026_10_10_000100_fold_update_scalar_children_onto_the_update_fact.php` to understand the precedent).
   BUT you must also test the OPPOSITE hypothesis: maybe `tf_bot_infos_description_photo`/`_document` are genuinely faithful because `photo:Photo`/`document:Document` at botInfo's top level ARE nested constructors, and the correct home for those children is `tf_bot_infos` NOT `tf_bot_infos_description`. Under that reading the fold target is: move `description_photo`/`description_document` up to `tf_bot_infos` (which already declares FK→Photo/FK→Document for them per the catalog) and drop `tf_bot_infos_description` entirely.
   Report which reading the evidence supports, and say explicitly what it implies for EACH of the three tables (keep / fold / move).

5. **Is the FK `tf_bot_infos_description_{photo,document} -> tf_bot_infos_description` even pointing at the right place today?** Quote the exact foreign key definition and its target table/columns. State whether `tf_bot_infos_description` has any columns that the photo/document children key off, and whether a row can exist in `tf_bot_infos_description_photo` whose `tf_bot_infos_description` parent row does not exist in `tf_bot_infos` (i.e. is the chain broken/duplicated?).

6. **Does the codebase READ these tables?** grep `src/` for `tf_bot_infos_description`, `TfBotInfosDescription`, `bot_infos_description`. Report every hit with file:line. If an Eloquent model exists in `src/Teleframe/Mirror/Models/`, quote its table declaration. This matters: a fold must not orphan live read paths.

## How to quote
Every claim needs `file:line` and the verbatim line. Do NOT paraphrase TL. Do NOT infer from naming conventions alone — read the actual files.

## Return (this exact structure, terse)
- SHIPPED DDL (3 tables, verbatim columns + FKs, file:line)
- TL EVIDENCE (verbatim botInfo line + line number; per-field base type and flags)
- CATALOG EVIDENCE (verbatim tf_bot_infos children array)
- VERDICT: which hypothesis the evidence supports, and per-table disposition
- CODE READERS (every hit, file:line, or "NONE")
- ANYTHING THAT CONTRADICTS THE TWO HYPOTHESES (be adversarial; if you find a third reading, say so)

I'll investigate. Starting with the DDL, TL, and catalog reads in parallel.

`description:flags.1?string` confirmed as a bare scalar. Now the FKs, catalog, and helpers.

Catalog lookup missed — inspecting its shape and the FK migration body.

Catalog is keyed by table name at top level. Pulling `tf_bot_infos` and the FK definitions.

Catalog is decisive on the home. Now: reader paths, the FK-plan derivation, and the fold precedent.

The naming is the crux — `tf_bot_infos_description_photo` could be field-derived, not nesting-derived. Checking how parent is resolved.

Two-hop shortcut in the hand-written models — that's a contradiction worth pinning down. Checking the plan's parent derivation and the shape FKs.

Parent edge is derived by **longest name-prefix match**. Verifying that against the catalog resolver and the audit's blind-parent rule.

Reading the blind-parent detection and the two fold precedents' catalog handling.

Key structural finding forming. Verifying the catalog-key question, the audit's blindness mechanism, and the FK chain.

Decisive evidence is converging. Two final verifications: catalog `Photo`/`Document` resolution, and whether any reader uses these models.

Evidence is complete. One final confirmation batch on the inference collision and the docblock.

I have everything. Here's the report.

## SHIPPED DDL

`src/Laravel/Migrations/2026_09_14_200041_create_tf_bots_tables.php` — `createBotInfos()`, lines 186–221:

```
186:        Schema::create('tf_bot_infos', function (Blueprint $table) {
187:            $table->unsignedBigInteger('account_id');
188:            $table->bigInteger('id');
189:            $table->boolean('has_preview_medias')->default(false);
190:
191:            $table->primary(['account_id', 'id']);
192:        });
```
```
201:        Schema::create('tf_bot_infos_description', function (Blueprint $table) {
202:            $table->unsignedBigInteger('account_id');
203:            $table->bigInteger('id');
204:            $table->text('description');
205:            $table->primary(['account_id', 'id']);
206:        });
207:
208:        Schema::create('tf_bot_infos_description_photo', function (Blueprint $table) {
209:            $table->unsignedBigInteger('account_id');
210:            $table->bigInteger('id');
211:            self::photoUnionColumns($table);
212:            $table->primary(['account_id', 'id']);
213:        });
214:
215:        Schema::create('tf_bot_infos_description_document', function (Blueprint $table) {
216:            $table->unsignedBigInteger('account_id');
217:            $table->bigInteger('id');
218:            self::documentUnionColumns($table);
219:            $table->primary(['account_id', 'id']);
220:        });
```

Helpers — same file, lines 331–350: `photoUnionColumns` = `constructor varchar(64)`, `access_hash`, `file_reference`, `date`, `dc_id`, `has_stickers` (331–339); `documentUnionColumns` = `constructor`, `access_hash`, `file_reference`, `date`, `mime_type`, `size`, `dc_id` (341–350).

**The FKs are NOT in the create migration** — the three tables are created bare. They get constraints later, and *not* from a hand-written list. `src/Laravel/Migrations/2026_10_04_000850_add_tf_bot_family_foreign_keys.php:313-315`:

```
313:            $table->foreign($relation['columns'], $relation['child'].self::CONSTRAINT_SUFFIX)
314:                ->references($relation['columns'])
315:                ->on($relation['parent'])
```

driven by `MirrorRelationPlan::fromConnection($connection)->singleParent()` (line 340). The actual shipped FKs, from `src/Schema/schema/mirror-shape.json`:

| child | FK name | from | → parent | on_delete |
|---|---|---|---|---|
| `tf_bot_infos_description` | `tf_bot_infos_description_bot_parent_fk` | `account_id, id` | `tf_bot_infos (account_id, id)` | CASCADE |
| `tf_bot_infos_description_photo` | `tf_bot_infos_description_photo_bot_parent_fk` | `account_id, id` | `tf_bot_infos_description (account_id, id)` | CASCADE |
| `tf_bot_infos_description_document` | `tf_bot_infos_description_document_bot_parent_fk` | `account_id, id` | `tf_bot_infos_description (account_id, id)` | CASCADE |

## TL EVIDENCE

`schema/sources/TL_telegram_v227.tl:697` — verbatim:

```
697:botInfo#4d8a0299 flags:# has_preview_medias:flags.6?true user_id:flags.0?long description:flags.1?string description_photo:flags.4?Photo description_document:flags.5?Document commands:flags.2?Vector<BotCommand> menu_button:flags.3?BotMenuButton privacy_policy_url:flags.7?string app_settings:flags.8?BotAppSettings verifier_settings:flags.9?BotVerifierSettings = BotInfo;
```

Per field:
- `description:flags.1?string` — base type **`string`**, flags mask **`.1`**, conditional optional. A bare scalar. No `Vector<>`, no constructor.
- `description_photo:flags.4?Photo` — base type **`Photo`**, mask **`.4`**. A union type, genuine object.
- `description_document:flags.5?Document` — base type **`Document`**, mask **`.5`**. A union type, genuine object.

Line 697 was the right guess. Note `bots.botInfo` at line 1706 is a **different** type (`bots.BotInfo`) and not the one at issue.

## CATALOG EVIDENCE

`src/Schema/schema/mirror-catalog.json`, entry `tf_bot_infos` — `"tl": "BotInfo"`, `"base": []`, `children` verbatim:

```json
"children": [
  ["user_id", "BIGINT NOT NULL"],
  ["description", "TEXT NOT NULL"],
  ["description_photo", "FK→Photo"],
  ["description_document", "FK→Document"],
  ["commands", "1:N child"],
  ["menu_button", "FK→BotMenuButton"],
  ["privacy_policy_url", "TEXT NOT NULL"],
  ["app_settings", "FK→BotAppSettings"],
  ["verifier_settings", "FK→BotVerifierSettings"]
]
```

**The answer to your CRITICAL QUESTION is yes, and it is the crux of this whole report.** `description_photo` and `description_document` are declared as **`FK→Photo`** and **`FK→Document` children of `tf_bot_infos` itself** — siblings of `description`, not children of a `description` object. `tf_photos` (`tl: Photo`) and `tf_documents` (`tl: Document`) are both real catalog entries. And critically: `tf_bot_infos_description`, `tf_bot_infos_description_photo`, `tf_bot_infos_description_document` are **not catalog entries at all** (verified: all three `-> catalog entry? False`). They are *generated* children — `MirrorTableResolver::resolveChildField()` builds the name as `"{$parentTf}_{$fieldName}"` (line 412), so field `description_photo` on parent `tf_bot_infos` yields the table name `tf_bot_infos_description_photo`. **The table name is a mechanical concatenation of a valid top-level field name; nothing in the catalog ever declared a `description` parent.**

## VERDICT

**The second hypothesis is right, and there is a third reading underneath it.** Neither hypothesis as posed is quite complete.

`botInfo.description` **is** a plain `flags.1?string` scalar. That part of hypothesis A is factually correct — and it is exactly why `tf_bot_infos_description` is fabricated. But the *stated reason* A gives ("a scalar cannot be decomposed, therefore the two children hanging off it are also wrong") is a non-sequitur, and acting on it would destroy faithful tables. `description_photo:flags.4?Photo` and `description_document:flags.5?Document` are real nested unions on `botInfo`'s top level. They must live somewhere. Hypothesis B identifies their correct home correctly: `tf_bot_infos`, where the catalog already places them.

**The actual root cause of the bad FK is a name-prefix collision, and this is the finding that should drive the fix.** `MirrorRelationPlan` infers parentage by longest-prefix match against existing table names (`src/Schema/Mirror/MirrorRelationPlan.php:464-480`):

```
465:            $parts = explode('_', $table);
466:
467:            for ($i = count($parts) - 1; $i >= 1; $i--) {
468:                $candidate = implode('_', array_slice($parts, 0, $i));
469:
470:                if (! isset($tableSet[$candidate])) {
471:                    continue;
472:                }
...
477:                    $parents[$table] = $candidate;
```

Simulated on the real table name: for `tf_bot_infos_description_photo`, the candidates are tried longest-first and **`tf_bot_infos_description` matches at `$i=4` and wins immediately** — the loop never reaches the correct `tf_bot_infos`. So the child of the field `description_photo` is mis-parented onto the table generated for the *sibling* field `description`, purely because the two table names happen to nest as strings. That single inference produced both the FK and the audit's "blind parent" verdict: the audit reads the parent's TL type via the catalog (`bin/audit-fidelity.php:1833`, `$provenance[$parent]['tlType']`), and `tf_bot_infos_description` has no catalog entry, so `tlType` is null → "holds NO TL type". **The blindness is a downstream symptom of the mis-parenting, not an independent fact.** Note the audit's own guard (line 1828-1832) forbids acting on blind rows, and it also has a precedent for refusing to fold on a mis-derived field (`2026_10_10_000100_fold_update_scalar_children_onto_the_update_fact.php:32-48`, the `tf_updates_from` false positive).

Per-table disposition:
- **`tf_bot_infos_description` — DROP (fold onto `tf_bot_infos`).** Faithful match to the `2026_10_08_000100` and `2026_10_10_000100` precedent: `description:flags.1?string` is one value, the wire nests nothing there, so the table asserts an object the wire does not have. Fold to a `description` TEXT column on `tf_bot_infos` and drop the constraint. Flag-gated, so `NOT NULL DEFAULT ''` follows the house convention used at `2026_09_14_200041_create_tf_bots_tables.php:159` (`$table->text('description')->default(DB::raw("('')"));`).
- **`tf_bot_infos_description_photo` — KEEP, but RE-PARENT to `tf_bot_infos`.** Faithful (a real `Photo` union, correctly flattened by `photoUnionColumns`); only the FK target is wrong. Per catalog it is `FK→Photo` on `tf_bot_infos`.
- **`tf_bot_infos_description_document` — KEEP, but RE-PARENT to `tf_bot_infos`.** Same, `FK→Document`.

Note the cascade interaction: `tf_bot_infos_description` has `CASCADE` children, so dropping it without first re-pointing the two children's FKs will drop their rows too. Order matters.

## CODE READERS

Every hit for `tf_bot_infos_description` / `TfBotInfosDescription` / `bot_infos_description` in `src/`:

- **Migration DDL:** `2026_09_14_200041_create_tf_bots_tables.php:91,92,93` (the `BOT_INFO_CHILDREN` constant), `:201`, `:208`, `:215`
- **FK migration prose only:** `2026_10_04_000850_add_tf_bot_family_foreign_keys.php:17`
- **Generated models** (`src/Schema/Generated/Models/`): `TfBotInfosDescription.php:15,23,27,57,63,64,66,69,70,72`; `TfBotInfosDescriptionPhoto.php:14,22,26,61,62,64`; `TfBotInfosDescriptionDocument.php:14,22,26,62,63,65`; `TfBotInfos.php:68,69,71`
- **Hand-written models** (`src/Teleframe/Mirror/Models/`) — the only place with non-generated `$table` declarations:
  - `TfBotInfoDescription.php:17` → `protected $table = 'tf_bot_infos_description';`
  - `TfBotInfoDescriptionPhoto.php:20` → `protected $table = 'tf_bot_infos_description_photo';`
  - `TfBotInfoDescriptionDocument.php:20` → `protected $table = 'tf_bot_infos_description_document';`
  - `PinsDeclaredForeignKeyLegs.php:292` — prose citing `tf_bot_infos_description*` as one of the three two-hop-shortcut families
- **Shape snapshot:** `src/Schema/schema/mirror-shape.json` (multiple, `generated` artifact)

**No read path.** All three models are declared but referenced nowhere outside the model files themselves — verified `grep -rn "TfBotInfoDescription|TfBotInfosDescription" src/ --include=*.php | grep -v "Mirror/Models/|Schema/Generated/"` → **NONE**. So the fold orphans no live reader. Caveat: six test files reference the tables (`tests/Schema/Mirror/ResolvedColumnsMatchShippedDdlTest.php`, `tests/Schema/EveryRelationConstrainsItsWholeDeclaredKeyTest.php`, `tests/Schema/EveryForeignKeyIsReachableThroughARelationTest.php`, `tests/Ingest/MirrorResultRoutePlacesRowTest.php`, `tests/Console/MirrorResultSyncPlacesRowTest.php`, `tests/Mirror/StarsBusinessMirrorTest.php`) — these are structural/FK gates and will need to follow the fold, as they did for the two precedents. `TfMirrorModel`-derived classes are regenerated by `php bin/regenerate`, so the `src/Schema/Generated/` ones must not be hand-edited.

## ANYTHING THAT CONTRADICTS THE TWO HYPOTHESES

Three things, in ascending order of importance.

1. **Hypothesis A's causal claim is false, and following it would destroy faithful tables.** A's premise ("a scalar cannot be decomposed, therefore the two children are wrong") does not follow: `description_photo`/`description_document` are `flags.4?Photo` / `flags.5?Document`, genuine nested unions on `botInfo`'s top level, and the catalog confirms `FK→Photo`/`FK→Document` under `tf_bot_infos`. Folding all three tables together would be the third instance of a real defect class the repo already flags as destructive. **B is the correct disposition for the two children; A is correct only about the parent.**

2. **The audit's "blind parent" verdict is not an authority finding — it is an artifact of the bug.** `bin/audit-fidelity.php:1833` reads `$provenance[$parent]['tlType'] ?? null`, and `tf_bot_infos_description` has no catalog entry, so the lookup is null by construction. The audit is not reporting that Telegram is silent about `description`; it is reporting that the audit looked up the wrong table. This is exactly the `tf_updates_from` false-positive shape documented in `2026_10_10_000100_fold_update_scalar_children_onto_the_update_fact.php:32-48`, where the fix was to correct the derivation, not to fold a faithful table. **The honest framing is: re-parent the two children so the FK chain becomes `tf_bot_infos ← description_photo/_document`, which simultaneously removes the mis-parenting, makes the parent catalog-resolvable, and eliminates the blind-parent verdict at its source — then the remaining `tf_bot_infos_description` scalar becomes a plain, readable C5 COPYING-GAP that the fold precedent already covers.**

3. **The hand-written models already encode the *correct* hierarchy, contradicting the shipped FKs.** `TfBotInfoDescriptionPhoto.php:33-36` and `TfBotInfoDescriptionDocument.php:33-36` both declare:

```
33:    public function botInfo(): BelongsTo
34:    {
35:        return $this->belongsTo(TfBotInfo::class, 'id', 'id');
36:    }
```

— a direct `BelongsTo` to `TfBotInfo`, i.e. these models treat the photo/document rows as children of **`tf_bot_infos`**, not of `TfBotInfoDescription`. That is the two-hop shortcut `PinsDeclaredForeignKeyLegs.php:285-292` documents, and it is independent corroboration from the codebase that the catalog's `FK→Photo`/`FK→Document` under `tf_bot_infos` is the intended shape. Meanwhile the generated models (`TfBotInfosDescriptionPhoto.php:62-64`) declare `belongsTo(TfBotInfosDescription::class, ...)` — the two model layers **disagree with each other**, and the hand-written layer agrees with the TL and the catalog. That disagreement is independent evidence the FK is the wrong artifact, not the models.

Also worth noting for whoever implements: `tf_bot_infos` currently has **no** `description` column (only `account_id`, `id`, `has_preview_medias`), so the fold adds one; and the two existing precedents both dropped the child table *and* its constraint in the same migration, which is the pattern to follow.
