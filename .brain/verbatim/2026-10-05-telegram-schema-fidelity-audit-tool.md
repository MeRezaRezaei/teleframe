You are lane `FIDELITY`, **child level L1** of the L0 orchestrator in `/home/me/Documents/projects/teleframe`. You own **ONE goal, and it is the first criterion of the operator's newly-set goal**: produce a MEASURED fidelity audit of the shipped relational schema against Telegram's own data model, with no unexplained divergence.

## THE DIRECTIVE YOU ARE WORKING UNDER — verbatim, and it is binding
> *"it is the clue to fixing this is telegram has desgined a database base on these data the only thing we should do is doing the same thing and we should use the real world facts about database design and use them and what ever breaks it means we did not implement like the telegram sice our job is not designing its copying"*

So, precisely:
- `schema/sources/TL_telegram_v227.tl` is the **specification of record**. Its types, key shapes, nullability and cardinality are the requirement.
- **Real-world relational database-design fact is the second, external authority** — the tie-breaker where the wire shape is not directly storable.
- **Our preference is never an authority.**
- **Breakage is a measurement of infidelity, closed by moving TOWARD the source** — never by relaxing a constraint, widening a key, inventing a parent row, or reinterpreting the schema.

## WHY THIS AUDIT HAS NEVER BEEN DONE, AND WHY IT MATTERS MORE THAN ANYTHING ELSE SO FAR
Everything measured so far measured **our schema against itself**. `MirrorRelationPlan` compares tables to tables. `EveryFkableRelationHasAConstraintTest` asks whether a relation has a constraint, not whether the relation is what Telegram actually says. The anti-rot gate is green at **0 gaps** — and that number says nothing about fidelity to Telegram.

That blind spot produced three real defects this session, each of which a fidelity audit would have caught **immediately**:
1. `tf_messages_service -> tf_messages` — a foreign key invented by a **name-prefix** match between two tables Telegram stores as **siblings**. The catalog's ctor→table routing states the truth; we did not read it.
2. `tf_wallpapers.id` `integer` vs `tf_wallpapers_settings.id` `bigInteger()` — **fourteen lines apart in one shipped file**. Both legs signed; MySQL still refused with 3780. It stopped the entire MySQL track.
3. `updates.difference` / `updates.channelDifference` fetched a `Vector<Update>` and **discarded it**, because a hardcoded `$payload['updates']` read did not match the difference family's `other_updates`.

**None of those is a database-design opinion. All three are infidelity to the source.** Your audit's job is to find the ones we have not found yet.

## WHAT TO PRODUCE
`bin/audit-fidelity.php` (a runnable tool, exit 0 clean / 1 on unexplained divergence) plus `docs/schema/fidelity-audit.md` (the report, generated from the tool so it cannot drift).

### The comparison — both sides read from their AUTHORITY, never transcribed
- **TELEGRAM SIDE:** parse `schema/sources/TL_telegram_v227.tl` via `TlParser::parseFile()`, and read the **committed catalog** for ctor→table routing (`MirrorCatalog` / `MirrorCtorSplitter` — find the real names). That catalog is what states which table each constructor belongs to, and **it is the authority for parent/child and sibling relationships**. A key-shape heuristic is NOT an authority; where the two disagree, the catalog wins and the heuristic is a bug.
- **OUR SIDE:** build the shipped dial and read `information_schema` (MySQL) or `PRAGMA table_info` + `sqlite_master` for column type, nullability, and key shape. **Use the executed schema, never a migration docblock** — this session proved a docblock and the engine can disagree.

### What to check, in priority order
1. **Key width and signedness uniformity per relationship.** A parent and child joined on the same logical key must agree on integer width AND signedness — the defect that cost the whole MySQL track. Sweep EVERY relation, not the one that broke.
2. **Type fidelity per column.** For each stored field: does our column type match the TL's declared type, or is the difference a justified storage translation? `int` vs `int`, `long` vs `bigint`, `int128` vs `decimal(39,0)`, `bytes` vs `blob`, `string` vs `text`/`varchar`. Telegram's `long` is 64-bit — our `integer` for a Telegram id is infidelity, not a translation.
3. **Nullability fidelity.** A TL field is non-nullable unless the schema says otherwise; a `DEFAULT 0` standing in for "absent" is a **translation that must be declared**, and where Telegram stores absence as `(0,0)` we must store `(0,0)` too rather than inventing NULL.
4. **Parent/child and sibling relationships**, derived from the catalog — and specifically: **any relation we constrain that the catalog does not support**, and **any relation the catalog supports that we do not constrain**.
5. **Cardinality.** 1:1 where the TL says one of, 1:N where it says a vector, N:N where neither owns the id.
6. **Key shape.** Does our primary key match the identity Telegram actually uses for that entity, or did we invent one?

### The classification — this is the deliverable, not the count
Every divergence gets EXACTLY ONE verdict, and the verdict must be justified:
- **COPYING-GAP** — we differ from Telegram and there is no storage reason. **This is a defect. It is the deliverable.**
- **STORAGE-TRANSLATION** — we differ, and you can name the **real-world database-design fact** that requires it (e.g. MySQL cannot index a `TEXT` column without a prefix, so `string` → `varchar(255)` + a hash column; a TL `Vector<X>` is stored as a child table because a relational store has no array type). **"It's more convenient" is not a fact and is not accepted.**
- **DELIBERATE** — we differ on purpose, and the reason is recorded in the file that does it.

**No fourth category. No "acceptable". No "minor".** If you cannot name the fact, it is a COPYING-GAP.

## RULES THAT ARE NOT NEGOTIABLE
- **Never weaken an assertion, never `markTestSkipped`, never delete a test to pass.** The audit is a tool, not a test, but the same discipline governs anything you add.
- **Never hand-write a table, column, type or relation list into the report or the tool.** Everything is derived at run time from the TL, the catalog and the executed schema. A transcribed list is the exact defect class you are hunting.
- **TDD, RED first** for any gate you add: confirm it fails for the RIGHT reason before implementing.
- **Every published number is measured by you, with the command**, in the tool's output and the report. Never transcribe a figure from a plan, a docblock, or another lane's report — including the defect list above, which are known instances, **not** the expected output.
- **Do NOT fix anything you find.** This is an audit. For each COPYING-GAP, name the file, the line, what Telegram says, what we do, and the minimal move toward the source. **The integrator decides the fixes**; a lane that starts rewriting migrations during an audit destroys the very baseline it is measuring.
- **You own** `bin/audit-fidelity.php` and `docs/schema/fidelity-audit.md`. You may ADD a gate under `tests/Schema/` (register it in `phpunit.xml.dist` if you add a directory). **Do NOT edit** any migration, `src/`, the dial pins, `docs/schema/mirror-relation-graph.md`, `.gitlab-ci.yml`, or `tests/MySql/**`. Report `src/` defects precisely (file:line, what, what it costs).
- **Do not `git commit`** — the integrator does.
- **SQLite may be used to read the executed schema, but the tool MUST be able to read MySQL's `information_schema` too**, because SQLite reports `integer` for both `integer()` and `bigInteger()` and that blindness is precisely where infidelity hid. Prove the tool works on at least one real engine.
- **Never read `.env`, never print a session value or a real `access_hash` or a real DB password.** Never contact Telegram, never run `teleframe:backfill` / `migrate:fresh` / `teleframe:daemon` / `teleframe:regenerate`.
- **Every command carries a real timeout.** Exit 124 is a NAMED failure you report. **Never poll a log waiting for a run.**
- **You may touch MySQL ONLY through the existing harness** (`TELEFRAME_MYSQL=1`, `tests/MySql/MySqlTestCase.php`), and **only if no other lane holds it** — check with the integrator first by NOT running a concurrent MySQL suite. Use `TELEFRAME_MYSQL_DATABASE=teleframe_fidelity`. **Do not re-add a per-test dial rebuild** — `5118b216` migrates once per process behind a fingerprint sentinel.
- Zero regex in `src/` outside `src/Laravel/`, `src/Schema/`, `src/Bot/`. `bin/` and `docs/` are not `src/`, but prefer string functions anyway.
- The host is under pressure (`/` was 93-98%, RAM tight). Keep scratch small, clean up your own `/tmp` artefacts.
- An external error (429, quota, dropped stream, tool timeout) is NOT a stop — retry about every 10 seconds, then report.

## REPORT BACK
1. **The headline counts**, from your tool's own output: total comparisons, COPYING-GAP, STORAGE-TRANSLATION, DELIBERATE, **unexplained**.
2. **Every COPYING-GAP**, one row each: table, column/relation, what Telegram declares, what we do, and the minimal move toward the source. **This list is the point of the whole exercise — be exhaustive and be precise.**
3. **Every STORAGE-TRANSLATION, with the named real-world database-design fact** that justifies it. If you cannot name the fact, reclassify it as a COPYING-GAP and say you did.
4. **The catalog-vs-heuristic disagreements** you found — relations we constrain that the catalog does not support, and vice versa. This is where defect #1 lived.
5. **The width/signedness sweep result**: how many parent-child key pairs disagree, and whether any would raise 3780/6125 on a real engine.
6. **Your tool's exit-code behaviour proven both ways** — clean run exits 0, and an injected divergence exits 1.
7. Anything in `src/` you found but did not touch, named precisely.
8. `git status --short` for your files.

I'll start by understanding the repo's schema pipeline, the authorities I must read from, and the executed-schema harnesses available.

Dispatching parallel research on the three surfaces I must read from, while I read the catalog shape myself.

Now I have the full picture. TDD RED first — the gate test, before the tool exists.

RED confirmed — the auditor does not exist:

Now the tool. This is the deliverable, so I'm writing it against the measured surfaces, not against a plan.
