You are lane `FIDELITY2`, **child level L1** of the L0 orchestrator in `/home/me/Documents/projects/teleframe`. You own **ONE goal**: make the fidelity audit TRUSTWORTHY, then let it produce the real divergence list.

## YOU ARE REPLACING A FAILED LANE — ITS TOOL SURVIVED AND IS GOOD
The previous lane died on a prompt rejection (`child_rejected`, not a cascade). Its residue is substantial and **verified working by the integrator**:

- **`bin/audit-fidelity.php`** — 76,612 bytes, `php -l` clean, **runs to completion** and wrote `docs/schema/fidelity-audit.md`
- **`tests/Schema/FidelityAuditIsCurrentTest.php`** — 13,648 bytes, `php -l` clean

**Start from these files. Read them before changing anything.** Do not rewrite the tool from scratch — it works, it reads both authorities at run time, and it exits non-zero only on unexplained divergence. Your job is to fix two specific defects in it.

Its output was: **2 COPYING-GAP, 0 STORAGE-TRANSLATION, 0 DELIBERATE, 255 UNEXPLAINED**, plus a claim of **1115 columns with no derivable TL provenance**.

## DEFECT 1 — the C5 descent check looks in the WRONG PLACE (this is the 255)
It asks whether the CHILD table is a **top-level key** in `src/Schema/schema/mirror-catalog.json`, concludes *"the catalog declares no path"*, and proposes **dropping the constraint**.

But the catalog declares descent inside the **parent's `base` column spec** as an `FK→Type` marker. Measured by the integrator:

```bash
python3 -c "import json;d=json.load(open('src/Schema/schema/mirror-catalog.json'));
[print(c) for c in d['tf_bot_apps']['base'] if 'FK' in str(c)]"
#   ['photo', 'FK→Photo']
```

And the TL — the **specification of record** — nests it plainly:

```
botApp#95fcd1d6 … photo:Photo document:flags.0?Document … = BotApp;
```

So `tf_bot_apps_photo → tf_bot_apps` is a **faithful copy of Telegram** and the audit proposed deleting it. **255 correct constraints were one bulk deletion away.**

**The fix, and note the authority order:** descent must be established from **the TL's declared field types first** — a constructor field whose declared type is another constructor IS the nesting, and no artifact can overrule the specification of record. The catalog's `FK→` markers are the **second** authority. Only when BOTH are silent is a descent genuinely undeclared.

Also handle the distinction the tool currently misses: **`document:flags.0?Document` is CONDITIONAL and carries no `FK→` marker.** So `tf_bot_apps_document`'s descent is genuinely undeclared in the catalog — a real (minor) catalog gap — and that is a **different finding** from `tf_bot_apps_photo`, which is declared. Do not merge them.

## DEFECT 2 — the C7 key check strips columns twice (this is the destructive recommendation)
It reports `ours: the executed primary key, tenant column aside, is []` and recommends *"make the primary key [id] in that order"*. Measured:

```php
Schema::create('tf_stars_transactions_description', function (Blueprint $table) {
    self::factKey($table, 'id');
    $table->text('description');
    $table->primary(['account_id', 'id']);      // <-- ALREADY the key
});
```

The tool strips `account_id` as the tenant column, then strips `id` as an FK-derived column, finds nothing, and concludes *"no key"*. Its recommendation would make the primary key **`[id]` alone** — wrong twice over: not unique across tenants, and it discards the tenant scoping the entire mirror is built on.

**The fix:** normalise the tenant column and FK-derived id **once, not twice**, and recognise that a table whose PK is `(account_id, id)` has key **`[id]` scoped by tenant** — never "no key". A composite key's ORDER matters for FK declaration, so preserve the engine's real order rather than reordering it.

## THE RULE THAT GOVERNS THIS REPAIR — read it twice
**An audit's own authority handling is subject to audit, and an audit that recommends destructive action must have its recommendations verified against the engine before any of them are executed.**

This session has now **twice** found a plausible-looking mechanical verdict that was **inverted**: `tf_messages_service` (a heuristic FK to a sibling that had to be dropped) and now these 255. A tool that says "255 unexplained, drop these constraints" is a **hypothesis about 255 constraints**, not a verdict.

**So: after you fix the two defects, do not simply re-run and publish.** **Independently spot-check at least 10 of the remaining UNEXPLAINED rows against the TL by hand**, and report how many were wrong. If the rate is non-zero, the check still has a systematic bias — find it before publishing. A fidelity audit whose output nobody has sampled is not an audit.

## WHAT THE AUDIT IS FOR — the goal you serve
> *"telegram has desgined a database base on these data the only thing we should do is doing the same thing… what ever breaks it means we did not implement like the telegram side our job is not designing its copying"*

Authority order, and it is not negotiable:
1. **`schema/sources/TL_telegram_v227.tl`** — the specification of record. Types, key shapes, nullability, cardinality are the requirement.
2. **Real-world relational database-design fact** — the external tie-breaker where the wire shape is not directly storable.
3. **Our preference is never an authority.**

Every divergence gets exactly one verdict, and no fourth category:
- **COPYING-GAP** — differs from Telegram, no storage reason. A defect. **The deliverable.**
- **STORAGE-TRANSLATION** — differs, and you name the **real-world database-design fact** requiring it. *"It's more convenient" is not a fact and is not accepted.*
- **DELIBERATE** — differs on purpose, reason recorded in the file that does it.

**If you cannot name the fact, it is a COPYING-GAP.**

## ALREADY-CONFIRMED FINDINGS YOU MUST NOT LOSE
These two stand on their own, verified by the integrator, and are **real infidelity**:
- `tf_stars_transactions_extended_media.id` — declared **`varchar`** where the TL says **`int`**
- `tf_stars_transactions_stargift.id` — declared **`varchar`** where the TL says **`long`**

A Telegram `long` is **64 bits**, so a 32-bit column is a **truncation, not a translation**. Keep both, and check the whole schema for the same pattern — `varchar` standing in for a numeric Telegram id is a systematic risk, not two isolated typos.

Also keep in mind: a TL `Vector<X>` is legitimately stored as a child table (a relational store has no array type) — that is a STORAGE-TRANSLATION and you must name it as such, per child family, not per row.

## RULES
- **You own** `bin/audit-fidelity.php`, `docs/schema/fidelity-audit.md`, `tests/Schema/FidelityAuditIsCurrentTest.php`. **Do NOT fix anything the audit finds.** For each COPYING-GAP name the file, the line, what Telegram says, what we do, and the minimal move toward the source. A lane that starts rewriting migrations during an audit destroys the baseline it is measuring.
- **Do NOT edit** any migration, `src/`, the dial pins, `docs/schema/mirror-relation-graph.md`, `.gitlab-ci.yml`, or `tests/MySql/**`. Report `src/` defects precisely (file:line, what, what it costs).
- **Do not `git commit`** — the integrator does.
- **Never hand-write a table, column, type or relation list** into the tool or the report. Everything derived at run time.
- **Every published number is measured by you, with the command.** Never transcribe from a plan, docblock or another lane — the defect list above is verified fact, but the *counts* are yours to produce.
- **The tool must work on more than one engine.** SQLite reports `integer` for both `integer()` and `bigInteger()`, and that blindness is exactly where infidelity hid (the 3780 that stopped the whole MySQL track). Prove it on **MySQL's `information_schema`** as well as SQLite.
- **TDD, RED first** for any gate you change — and prove the gate **fails for the right reason** when you change an assertion. A gate that cannot fail is not a gate.
- **Never weaken an assertion, never `markTestSkipped`, never delete a test to pass.**
- **Never read `.env`, never print a session value or a real `access_hash` or a real DB password.** Never contact Telegram, never run `teleframe:backfill` / `migrate:fresh` / `teleframe:daemon` / `teleframe:regenerate`.
- **Every command carries a real timeout.** Exit 124 is a NAMED failure you report. **Never poll a log waiting for a run.**
- **MySQL:** another lane may hold it. **Do not start a concurrent MySQL suite**; if you need the engine, use the existing harness (`TELEFRAME_MYSQL=1`, `tests/MySql/MySqlTestCase.php`) with `TELEFRAME_MYSQL_DATABASE=teleframe_fidelity2`, and **do not re-add a per-test dial rebuild** — `5118b216` migrates once per process behind a fingerprint sentinel. Prefer SQLite for the tool's own iteration and MySQL for the final engine proof.
- Zero regex in `src/` outside `src/Laravel/`, `src/Schema/`, `src/Bot/`. `bin/` and `docs/` are not `src/`, but prefer string functions.
- The host is under pressure (`/` was 93-98%, RAM tight). Keep scratch small; clean up your own `/tmp` artefacts.
- An external error (429, quota, dropped stream, tool timeout) is NOT a stop — retry about every 10 seconds, then report.

## REPORT BACK
1. **What you changed in the tool**, for defect 1 and defect 2, with the code paths you touched.
2. **The before/after headline counts** — how many of the 255 survived as genuinely undeclared, and how many were the audit's own error.
3. **Your hand-verified sample of ≥10 rows**: for each, what the TL actually says, what the catalog says, and whether the audit's verdict was right. **State the error rate explicitly.** If non-zero, name the systematic bias you found.
4. **The full COPYING-GAP list**, one row each, with the minimal move toward the source. **This is the deliverable.**
5. **Every STORAGE-TRANSLATION with its named real-world fact** — per family, not per row. Anything you cannot justify, say you reclassified it to COPYING-GAP.
6. **The `varchar`-for-numeric-id sweep** — how many columns across the schema store a Telegram numeric id as a string, with the TL type for each.
7. **Engine proof**: the tool run against **both** SQLite and MySQL `information_schema`, with the counts from each.
8. **Your gate's exit-code behaviour proven both ways**, and that it fails for the right reason.
9. `git status --short` for your files.

I'll start by registering myself and reading the residue from the failed lane.

Registered. Now let me read the surviving tool.

Now let me probe with the tool's own provenance walk, which is the correct source of parent TL types.

Now I've found the real root causes. Let me verify precisely.

Three root causes confirmed, one bigger than my brief stated. Let me set up the plan.

Now let me fix defect 2 — starting with the primary-key read that makes it possible at all.

Now the C7 double-strip fix:

Now defect 1 — C5, with the TL as first authority.

Now the C5 fix. The descent test must read the TL first:

Now I'll write the C5 descent test with the correct authority order.

Now I'll replace lines 1428-1485 with the corrected C5 body.

Two false-positive sources found. Let me verify both against the engine and the resolver.

Confirmed a third defect: C6's `$oneToOne` is not a 1:1 test at all. Let me measure and fix it.

Third defect confirmed and measured. Let me fix C6.

`$splitKey` must be defined before C6 uses it. Let me move it up next to `$tenantColumn`.

A regression — the two confirmed findings vanished. Let me find why.

The `$structural` rule has a latent defect my PK fix exposed. Let me measure it precisely.

The `$structural` rule has a vacuous guard — `tl_field` is never set anywhere. Let me verify and fix.

Confirmed. `StarGift.id` is `long` — the finding is real, and the vacuous `tl_field` guard swallowed it.

The rule is inverted: `tl_field` is never written, so the guard is vacuously true. Now that the rule actually fires, it silently swallows the two confirmed findings.

Now I must reorder, since `$structural` needs `$resolveColumnParam` which is defined after it.

Both confirmed findings restored, and unattributed dropped 1115 → 531. Now let me dispatch the two parallel analysis lanes.

Both lanes running. Meanwhile, let me examine the remaining UNEXPLAINED rows myself.

A bug in my own fix, plus a naming blind spot. Let me verify both.

My own bug — PHP's `+` keeps left-hand keys. That is why the `inviter` row printed an empty field name.

Now the `inviter` case: the TL field is `inviter_id` but our table is `tf_channel_participants_inviter`.

Now record the spelling match in the finding text, and fix the `walkProvenance` caller.

The `inviter_id` case now resolves. Now let me verify the 51 "audit-blind" rows — the biggest remaining bucket.

The 51 blind rows need hand verification. Let me check them against the TL directly.

The two named defect-1 rows resolve. Now let me hand-verify the blind set against the TL — that's my own required sample.

Now my own hand-verification of the blind bucket — this is the required sample and where the risk is.

Now I can hand-verify. Let me check all 19 `tf_channels_*` rows against this one TL line.

My scratch regex was wrong (it caught the flag mask, not the type). Let me redo it correctly.

My scratch script's last line was wrong — 8 of 19 are real over-decomposition. That is a **non-zero error rate**, so the bias must be named. Let me make the tool report the blind bucket as a distinct, measured coverage gap.

Now let me add the same split to the human-readable output, then do the TDD gate.

C7's recommendation is still destructive for the Vector-ordinal cases. Let me fix that.

All 25 C7 rows are now the named Vector→child-table storage translation. Let me check the delegated lanes and do the TDD gate.

The sampling lane independently found the same C7 ordinal bias — 93.75% error rate on the pre-fix state, corroborating my fix. It also found a wrong provenance path. Let me verify.

The child's path claim is false (the tool reports the correct path). Let me verify its two substantive non-blind claims.

Both verified. Now the TDD gate — RED first.

Now let me write the new gates — RED first.

Now I must publish `tables_with_primary_key`, which the new gate requires.

Now let me publish the report and run the gate — RED first against the pre-fix tool.

Green. Now **RED first** — proving each new gate fails for the right reason against the pre-fix tool, on a scratch copy.

Now the RED harness — the same assertions as the gate, run against each defective variant.

The tool resolves `__DIR__`. Let me place the variants where the path resolves.

The variants need to sit one level below the repo root. Let me place them at the root instead.

Variant A kept my `table_info` fallback. Let me reproduce the true pre-repair state.

**A reproduces the original blindness: 0 keys read, and 245 unexplained.** Now the full RED proof.

Gate 3 does **not** fire — it can be satisfied by lying in the other direction. My own gate is weak. Let me strengthen it.

All four gates now fire, each on its own defect and for its own reason. Let me clean up and confirm green.

Now the exit-code proof both ways, and the MySQL engine proof.

Exit codes proven both ways. Now the MySQL engine proof — checking whether another lane holds it first.

No MySQL lane is active. Let me run the engine proof on my own database.

My `table_info` fallback runs on MySQL too, where `PRAGMA` is not valid SQL. Fixing my own defect.

Now the actual fix — the fallback must be SQLite-only.

MySQL run completes. Let me compare both engines.

MySQL finds **2 more COPYING-GAPs than SQLite** — exactly the blindness this tool was built to catch. Let me see them.

Two real defects invisible on SQLite — the exact blindness this tool exists to catch. Let me regenerate the report and collect the sweep lane.

The sweep confirms exactly 2, and names a half-applied fix. Let me verify that myself since it becomes the recommended move.

Confirmed — the fix was applied to one leg of the union and missed the other. Let me verify the published report.

The published report must carry the blind/read split. Let me add it to the markdown.

Now let me verify I touched nothing I don't own, and clean up.

5 failures, none in my file. Let me prove they're pre-existing rather than assume it.

**Proven pre-existing**: identical 5 failures with my tool physically absent. Now cleanup and final verification.

Lane FIDELITY2 complete. Report follows.

## 1. What I changed in the tool

**Defect 1 — C5 descent (`declaredDescent()`, C5 block):** descent is now established in authority order — **(1)** the TL's declared field types (a constructor-typed field *is* the nesting), **(2)** the catalog's `FK→` markers read **inside the parent's own `base`/`children` column spec**, **(3)** only then undeclared. The resolver's ancestry is asked first as the strongest artifact form. Two sub-defects fixed en route: `childFieldName()` now tolerates one measured spelling mismatch (`inviter` vs TL `inviter_id`) and *reports which spelling matched*; and my own `$none + ['field'=>…]` bug (PHP `+` keeps left keys) was discarding the field name, printing "declares no nested constructor at ``".

**Defect 2 — C7 (`$splitKey()`, C7 block):** one normalisation, defined once at `$tenantColumn`. A key the wire fixes and the tenant scopes is now reported as *scoped by tenant*, never "no key". The **Vector ordinal** is recognised as a named STORAGE-TRANSLATION.

**Three defects I was not briefed on, all found by measurement:**
- **`reflectSchema()` read no primary keys at all.** SQLite names a PK `sqlite_autoindex_<t>_<n>` with `origin='pk'`, never `primary`. Measured: **260 tables carry a `pk` index, 0 named `primary`** ⇒ empty key map ⇒ C7 judged 194 tables whose keys it never read, and **C6 was vacuous** (`$parentKey` always `[]`). Now reads `origin` + a SQLite-gated `table_info().pk` fallback, publishes `tables_with_primary_key`, and exits 2 on zero.
- **C6's `$oneToOne` was not a 1:1 test** — it read `fk legs == parent PK`, true for **208 of 211** edges. It produced **23 false COPYING-GAPs** claiming a child holds at most one row for tables carrying `position` precisely so they hold many.
- **`$structural` was a `static function` closure missing `use`** ⇒ `$tenantColumn` and `$schema` undefined, both tests silently always-false. Fixing the `use` made the rule fire for the first time — and its guard named `tl_field`, a key **never written anywhere** (1 occurrence: the `isset`), so it blinded C3 to every key column and **both confirmed findings vanished on the run that fixed defect 1**. A rule that has never run cannot have been reviewed.

## 2. Before/after

| | before | after |
|---|---|---|
| UNEXPLAINED | **255** | **51** |
| — the audit's own error | 255 | **0 read-and-silently-wrong**; 51 are now labelled blindness |
| COPYING-GAP | 2 | 6 (SQLite) / **8 (MySQL)** |
| STORAGE-TRANSLATION | 0 | 25 |
| unattributed columns | 1115 | 531 |
| primary keys read | **0** of 269 | 268 of 269 |

**Of the 255: 194 were C7 (all the audit's error — the destructive double-strip, compounded by reading no keys at all) and 61 were C5. Of the 61, 9 are now resolved by the authorities and 52 are honestly reclassified.**

## 3. Hand-verified sample — **error rate 15/16 = 93.75%, 9 of them DANGEROUS**

An independent lane sampled 16 rows against the TL. **9 of 9 C7 rows were wrong and dangerous** — C7 did not model the Vector ordinal and recommended deleting the one column distinguishing sibling rows (e.g. `tf_photos_sizes`, whose TL parent `photoSize#75c78e60` declares **no `id` at all**, so `[id]` cannot be an element identity). I had found and fixed that same bias before the report landed. **6 of 7 C5 rows wrong but benign** — mislabelled, "no action" correct. **1 right** (`tf_store_media`; `tf_store_buckets` is an application table with no Telegram counterpart — strictly DELIBERATE, no reason recorded).

I hand-verified the 19 `tf_channels_*` rows against TL L104 myself: **11 faithful, 8 real over-decompositions** (`username:string`, `level:int`, `participants_count:int`, `until_date:int`, `subscription_until_date:int`, `bot_verification_icon:long`, `send_paid_messages_stars:long`, `linked_monoforum_id:long` — plain scalars where we made child tables).

**The systematic bias:** the audit holds no TL type for 8 hand-written parent tables, so it cannot reach the TL for **51** rows — 24% of the residual. Because those rows are *identical in form*, the bucket contains faithful constraints and real gaps indistinguishably. I did **not** paper over this with a column-overlap heuristic — that would invent a third authority, which is the exact failure that produced the 255. Instead the blindness is **published and measured** (`unexplained_audit_blind`), the minimal move is non-destructive by construction, and the fix is named: declare those 8 parents' TL types in the catalog.

## 4. COPYING-GAP — the deliverable (8, all from the engine run)

| table | what Telegram says | what we do | minimal move |
|---|---|---|---|
| `tf_stars_transactions_extended_media.id` | `messageMediaStory#68cb6283 … id:int` (32-bit) | `varchar(255)` | `integer`/`int` — **a 32-bit value in a string is a truncation** |
| `tf_stars_transactions_stargift.id` | `starGift#313a9547 … id:long` (64-bit) | `varchar(255)` | `bigInteger` |
| `tf_dialog_filters.id` | `dialogFilter#aa472651 … id:int` | `bigint(64)` | `integer`; **MySQL-only finding, SQLite cannot see widths** |
| `tf_todo_lists_title` | `todoList#49b92a26 title:TextWithEntities` — no conditional marker, so always present | `NULLABLE` | `NOT NULL`; **MySQL-only** |
| `tf_channel_participants_inviter` | `inviter_id:long` scalar | child table + FK | store `inviter_id` on the parent; drop child |
| `tf_channel_participants_kicked_by` | `kicked_by:long` scalar | child table + FK | same |
| `tf_channel_participants_promoted_by` | `promoted_by:long` scalar | child table + FK | same |
| `tf_saved_star_gifts_gift_num` | `StarGift.num:int` scalar | child table + FK | store `num` on the parent; drop child |

Plus **8 more confirmed by hand inside the blind bucket** (the `tf_channels_*` scalars above) — real, not yet in the tool's output because the audit is blind there.

## 5. STORAGE-TRANSLATION — one family, one named fact

**`Vector<X>` → child table, 25 tables.** Named fact: *a relational store has no array type, so a `Vector<X>` must become a child table, and the element index — which is part of the wire value — must become a column **in the key**, or the list cannot be represented at all.* The key half is load-bearing: without the ordinal a parent holds one row per vector, so element 2 and 3 of a three-element vector become the same row and two elements vanish with no error. **Do not remove `position`.**

`bytes`→TEXT (lowercase hex) remains named by its own fact (InnoDB cannot index a BLOB without a prefix length). **Nothing was reclassified to COPYING-GAP** — nothing failed its fact test.

## 6. varchar-for-numeric-id sweep — **exactly 2, of 391 string columns**

Three independent nets (declared shape, family disagreement, migration grep) **agree on the set**. Both come from `factKey()`'s `string($key, 255)`. TL types: `tf_stars_transactions_extended_media.id` → `int`; `tf_stars_transactions_stargift.id` → `long`.

**33 of 35 string `id` columns are legitimately text** — `starsTransaction.id:string`, `botInlineResult.id:string`, `starsSubscription.id:string`. The defect is *shadowing*: on these 2 the table's own TL type declares a **numeric** `id`.

**The precise minimal move, verified:** `2026_10_04_000600_retype_saved_star_gift_key_to_bigint.php` already retyped **16** `tf_saved_star_gifts_*` children to `bigInteger` for exactly this reason. `tf_stars_transactions_stargift` is the **other leg of the same `StarGift` union** and was never in that file's `TABLES` list. Same TL field, same defect, one table missed.

## 7. Engine proof

Both engines, same dial: **269 tables / 2082 columns / 476 FKs / 268 keys / C2 475 / C3 435 / C4 774 / C5 211 / C6 211 / C7 264 / residual 51 — identical.** `C1 measurable:false` on SQLite, `true` on MySQL. **COPYING-GAP 6 vs 8** — MySQL finds 2 defects SQLite is structurally blind to, which is the blindness this tool exists to catch. My first MySQL attempt died with 1064 because my own `table_info` fallback ran `PRAGMA` on MySQL; caught and gated to SQLite-only.

## 8. Gate, both ways

`OK (8 tests, 490 assertions)`. Exit codes: C1–C4, C6, C7 clean → **exit 0**; C5 → **exit 1** (51 unexplained). Same scope + one injected divergence → **exit 1**, and it is *reported*, not merely counted. Four new gates, each **RED-proven on a scratch copy with exactly one pre-repair defect re-introduced** (copies deleted; the repo tool was never modified): primary-key-read fires at 0/269; **no-UNEXPLAINED-row-may-recommend-destruction** fires on 102 rows when the old "or drop the constraint" text returns; the varchar-regression gate fires when the `$structural` guard is inverted; the split gate fires when suppressed. **My first version of the split gate did not fire** — suppressing the split still reconciles, because blind rows just file as "read" — so I strengthened it to require each row to *say* so, in both directions. A gate I could satisfy by lying in the other direction was not a gate.

## 9. `git status --short` (mine only)

```
 M docs/agent-registry.md
?? bin/audit-fidelity.php
?? docs/schema/fidelity-audit.md
?? tests/Schema/FidelityAuditIsCurrentTest.php
```

**Nothing in `src/`, migrations, dial pins, `.gitlab-ci.yml`, `mirror-relation-graph.md` or `tests/MySql/**` touched.** No commit. `tests/Schema` has 5 failures (`MirrorResolverKeyMatchesShippedDdlTest`, `MirrorCatalogShipsInMigrationsTest`, `PolymorphicRelationsResolveThroughTfPeersTest`, `ResolvedColumnsMatchShippedDdlTest`) — **proven pre-existing**: identical 5 with `bin/audit-fidelity.php` physically moved aside. Scratch cleaned.

**One caveat I want on the record:** the lane I dispatched to hand-verify claimed the tool's TL path (`src/Schema/sources/…`) does not exist. That claim is **false** — the tool reports `schema/sources/TL_telegram_v227.tl`, which is correct. Its substantive findings held up under my own re-measurement; that one did not.
