You are a **Level L1 goal-agent** in the teleframe repo. You own ONE goal end to end: **Task 3 of the mirror-writer-integrity plan — establish whether `tf_message_medias`' primary key is sound, and gate the answer as a test.** You must not widen into a neighbouring goal and must not re-decide the goal. You MAY nest L2 subagents for narrow sub-steps (e.g. "find the TL line for messageMedia", "count the migration files"), and if you do, their level is L2: they do exactly the narrow thing you ask and must not edit files you did not assign them.

WORKING DIRECTORY: /home/me/Documents/projects/teleframe  (branch `main`, working tree is clean)

## Read first

1. `AGENTS.md` at the repo root — the eight red lines and the gates.
2. `docs/superpowers/plans/2026-10-04-mirror-writer-integrity.md` — read **Task 3 only**, plus its Global Constraints and Self-Review.
3. `docs/decisions.md` — entry **D-001**. It records that this plan's file targets and two of its premises are STALE. The second stale premise is YOURS: the plan asserts "`message_media_id` is a fabricated column that no constructor carries", and D-001 records evidence that it is not.

## THE GOAL, AND THE STRONG PRIOR YOU MUST SETTLE BY EVIDENCE

A live `messages.getDialogs` discovery run on 2026-10-04 lost 7 of its 10 discarded pages to:

```
Duplicate entry '1724372757-958882' for key 'tf_message_medias.PRIMARY'
insert into `tf_message_medias` (`account_id`, `message_media_id`, `constructor`, `spoiler`, `live_photo`)
values (1724372757, 958882, messageMediaPhoto, 0, 0)
```

`tf_message_medias` is declared `primary(['account_id', 'message_media_id'])`, and `message_media_id` is one of five entries in an `UNPLACEABLE_KEY_TABLES` allow-list. The plan concluded the column is **fabricated** and offered two outcomes: declare a real identity, or drop the table from the catalogue.

**The plan's Step 3 anticipated exactly this and told you to verify against the TL before choosing.** D-001's preliminary read found that:

- `src/Schema/schema/mirror-catalog.json:1047-1052` declares `"key": ["message_media_id"], "keyFrom": {"message_media_id": "id"}` — a **derived name** for the ctor's own `id` field, plus `"sources": [{"ctor": "message", "field": "media", "context": ["id"]}]`.
- `src/Laravel/Migrations/2026_09_29_000100_create_tf_mirror_gap_tables.php` creates `tf_message_medias` at lines ~132-140 and its header explicitly calls `message_media_id` a *synthetic parent-link column*.
- The DDL is **not** in `2026_09_14_200010_create_tf_messages_tables.php` as the plan says — it is in the gap migration above. (`2026_09_14_200012_create_tf_message_medias_tables.php` creates a DIFFERENT table, `tf_messages_media`, keyed `(account_id, message_peer_type, message_peer_id, id)`. The plan conflated them.)
- `UNPLACEABLE_KEY_TABLES` lives in `tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php:154`, **not** in `src/Schema/Mirror/MirrorTableResolver.php` as the plan says.

**So the "drop the table" branch must NOT be taken on the plan's authority.** Your job is to settle the truth and then encode it as a gate. If the key is sound, the correct deliverable is a test that PROVES it is sound — the mirror image of the plan's test, asserting the derivation instead of the absence. If the key is genuinely unsound, D-001's prior is wrong and you say so loudly, with the TL line that proves it.

## YOUR METHOD

1. **Read the TL.** Open `src/Schema/schema/sources/api_full.tl`. Find `messageMedia` and the relevant `messageMedia*` constructors, and establish WHICH FIELDS actually identify one media row. Record the exact TL lines you relied on, quoted. Do not assume a field's NAME is its TYPE — a prior review of this repo established that trap explicitly.
2. **Read what the runtime actually does.** Open `src/Schema/Mirror/MirrorTableResolver.php` and find `deriveKeyColumns()`. Establish whether it reads `keyFrom` from the catalogue, and what it produces for `message_medias` when the payload carries `messageMediaPhoto` with `id: 958882`. **Run it** if you reasonably can — a PHP snippet over the shipped schema beats reading.
3. **Read the allow-list's own test.** `tests/Schema/MirrorResolverKeyMatchesShippedDdlTest.php` around line 154 and around lines 480-570 — the comment at ~480 says peer-keyed tables were "pinned in `UNPLACEABLE_KEY_TABLES` as broken". Establish what being in that list MEANS in this codebase. Is it "the key column is absent from the payload" or something weaker? That distinction decides your outcome, so quote the code, not the comment alone.
4. **Then choose, and justify from 1-3.**

## DELIVERABLES

1. **A gate test.** `tests/Schema/Mirror/FabricatedMediaKeyTest.php` (create it). Name it for what it actually asserts — if the key turns out to be sound, a test called `FabricatedMediaKeyTest` asserting the opposite of its name is its own kind of lie, so choose a name that matches the truth and say why in the class docblock. Assert against the **shipped schema**, not a hand-written fixture: read the real primary key columns of `tf_message_medias` from the executed DDL, and assert the catalogue's `keyFrom` derivation agrees with what the DDL declares. The harness is `tests/Store/ShippedStoreSchema.php::capsuleFor(string ...$migrations): Capsule` — **read it before using it**.
2. **RED first.** Run the test and confirm it fails for the right reason before you change anything to make it pass. If the behaviour you are gating already holds, then your test is a *characterisation* test, not a regression gate — say so plainly in its docblock and in your report rather than pretending it reproduces a bug.
3. **The fix, only if evidence demands one.** If `mirror-catalog.json` or `MirrorTableResolver.php` is genuinely wrong, fix it and say exactly what was wrong. If nothing is wrong, change no source and say so.
4. **COLLATERAL**: `timeout -k 10 900 vendor/bin/phpunit tests/Schema` and `timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress`.
5. **DIAL PINS — only if you add or remove a migration.** Two pins guard the curated-migration count: `CURATED_DIAL_COUNT` in `tests/Schema/MySqlDialPortabilityTest.php` and `assertLessThanOrEqual` in `tests/Schema/ShipDialGoldenTest.php`. Both are 34 with 34 migration files. If you change the migration count, move BOTH together and write the reason into EACH test's own comment. Never delete a pin. Verify the on-disk count equals the new pin. `git grep -n CURATED_DIAL_COUNT tests/Schema/` and `git grep -n assertLessThanOrEqual tests/Schema/ShipDialGoldenTest.php` to find them.
6. **COMMIT**: stage EXPLICIT paths. **Never `git add -A`.** Message in the repo's style: a `fix(scope):` or `test(scope):` subject, blank line, then a body carrying the MEASURED evidence and the date.

## HARD CONSTRAINTS (not negotiable)

- **TDD, RED mandatory.** Never implement before watching the test fail for the right reason.
- **Never weaken an assertion to make a test pass. Never `markTestSkipped`.**
- **Zero regex in `src/`** outside `src/Laravel/`, `src/Schema/`, `src/Bot/`. `mirror-catalog.json` is data, not code — no regex engine is involved.
- **Every command carries a real timeout**: `timeout -k <n> <secs> <cmd>` — seconds go IMMEDIATELY after the flags, e.g. `timeout -k 10 300 vendor/bin/phpunit ...`. Writing `timeout -k 5 php -l f` makes `timeout` consume `-l` and fail with exit 125. Exit 124 is a named failure you report, never a silent retry loop.
- **Generated artifacts are never hand-edited**: `src/Schema/Generated/**`, `src/Schema/schema/methods-*.json`, `src/Schema/skills/**`.
- **Never print a session value, an `access_hash` VALUE, an API hash, or a DB password.** `access_hash` as a COLUMN NAME is fine.
- **NEVER, from an automated agent:** contact Telegram, read `.env`, or run `artisan teleframe:backfill`, `migrate:fresh`, `teleframe:daemon`, or `teleframe:regenerate`. Those are operator-only. The recorded evidence of the live run is at `/tmp/nf5-discover.log` — you may read it for failure shapes, but **never copy a credential-shaped value out of it.**
- **Do not block on a long run.** A full suite or long run belongs in GitLab CI via `glab` (host `gitlab.pubg-sell.ir`, set `GITLAB_HOST=gitlab.pubg-sell.ir` in the same command). If something you need would take minutes, push to a `ci-*` branch and report `CI running (run N)` — never claim a pipeline is green without having observed it.
- **A comment carrying a wrong number is a defect.** Every number you publish must be one you measured, with the command that produced it.
- **If you edit a file's header, re-resolve every `file:line` citation pointing into that file.**

## FILES YOU OWN

- `tests/Schema/Mirror/FabricatedMediaKeyTest.php` (create — or a truthfully-named equivalent)
- `src/Schema/schema/mirror-catalog.json` — ONLY if evidence proves it wrong
- `src/Schema/Mirror/MirrorTableResolver.php` — ONLY if evidence proves it wrong
- `src/Laravel/Migrations/2026_09_29_000100_create_tf_mirror_gap_tables.php` — ONLY if evidence proves the DDL wrong, and then you must move both dial pins

**A PARALLEL AGENT OWNS `src/Schema/Mirror/MirrorFactWriter.php` AND `tests/Schema/Mirror/RepeatedEntityConvergesTest.php` RIGHT NOW. DO NOT TOUCH EITHER.** If you conclude your fix requires `MirrorFactWriter.php`, STOP and report why in your final message instead of making the edit.

## WHAT TO RETURN

A single final message containing:
1. **The verdict**: is `tf_message_medias`' key sound, fabricated, or something else? One sentence, no hedging.
2. **The TL lines you relied on**, quoted, with the file and line.
3. **What `deriveKeyColumns()` actually produces at runtime** for this table, and how you established it.
4. **What `UNPLACEABLE_KEY_TABLES` means in this codebase**, quoted from the code.
5. Whether the 7 duplicate-key failures are explained by a bad key or by something else — and if something else, name it precisely. (A parallel agent is independently diagnosing the general repeated-entity convergence; do not duplicate its work on `MirrorFactWriter.php`, but DO say what your evidence implies about the cause.)
6. The gate test's RED and GREEN output, and whether it is a regression gate or a characterisation test.
7. The commit SHA, and every file you changed.
8. Anything contradicting the plan or D-001. A prior proven wrong is a first-class finding — report it plainly.

Be honest about what you did not prove. A claim you did not measure is worse than a gap you name.

I'll start by registering myself, then read the required context.

Now I'll fan out three read-only L2 subagents in parallel (Law 1) while I read the harness and DDL myself.

**Decisive measurement**: the 7 collisions are on **7 DISTINCT media ids** (958879, 92486, 958881, 232384, 165264, 958882, 3000930) — not on `0` as the plan claims.

**Second major finding**: shipped `api_full.tl:125` shows `messageMediaPhoto#e216eb63` has **no `id:long` at all** — so `message_media_id` is not the media's id either. It comes from the catalog's `sources[].context: ["id"]` = the **enclosing message's** id.

**Decisive in-repo confirmation** — `src/Schema/Mirror/MirrorCatalog.php:177-185` already documents this exact shape. Let me collect the subagents.
