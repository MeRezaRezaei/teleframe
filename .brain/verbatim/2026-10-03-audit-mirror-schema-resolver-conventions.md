READ-ONLY audit. Repo /home/me/Documents/projects/teleframe. You own NO files. Do NOT edit, commit, or push. /tmp probes only. Every command must be `timeout -k 5 <secs> <cmd>`.

Child level L2: do exactly the narrow sweep below. Do not re-plan, do not widen scope, do not spawn further subagents.

## YOUR SLICE (disjoint from siblings — stay inside it)
`src/Schema/Mirror/MirrorTableResolver.php`, `src/Schema/Mirror/MirrorCatalog.php`, `src/Schema/Mirror/MirrorTable.php`, `src/Schema/Mirror/MirrorTableEntry.php`, and `src/Schema/Mirror/Ddl/MirrorColumn.php` + `src/Schema/Mirror/Ddl/MirrorColumnType.php`. Read those plus what they directly reference.

## THE DEFECT CLASS
Nine defects were found and fixed this cycle. ALL NINE were the same class: **a gate, scanner, resolver, or DOCUMENT faithful to an INTERNAL CONVENTION and blind to the real input.** Already fixed — do NOT re-report these:
1. `scan-credentials.php` alphabet lacked `-`/`_` so url-safe base64 was invisible
2. `StreamSocket::read()` conflated TIMEOUT with EOF
3. `placeRow()` bare-inserted unaddressable rows under `0/0`
4. `PortabilityScanner` understood only one FK-name spelling
5. `MirrorNestedSourceWalker` matched `messages.dialogs` while the wire sends bare `dialogs`
6. the writer's `valueClues` bucket was dropped by consumers
7. `mirrorPeerLookup()` gated channels on `$peerId < 0` while discovery reports them POSITIVE with `peer_type=3`
8. two docblocks claimed a message key of `(account_id, peer_type, peer_id, id)` while DDL + `updateOrInsert` used `(account_id, id)` — silently losing 81% of history
9. MySQL 1048 NOT NULL not classified

## WHAT TO HUNT in your files
- **LYING DOCBLOCKS (highest value).** Any comment/docblock asserting a key, column list, count, threshold, contract, or invariant that the code does not honour. #8 was exactly this, and the resolver is where such a claim would be most load-bearing. Quote the docblock AND the contradicting code side by side with `file:line`.
- **UNREACHABLE BRANCHES.** A condition that can never hold given how the value is actually produced by the caller (e.g. #7 gated on a sign/format the producer never emits).
- **DECLARED-BUT-NEVER-READ / COMPUTED-BUT-NEVER-CONSUMED.** Fields assigned but never read; values built then discarded. PROVE with grep that a symbol has exactly one occurrence (the write).
- **CONVENTION BLINDNESS.** A hand-rolled parser/resolver that understands only one spelling or one shape of a construct where the real source admits another (e.g. a table name, a column name, a type string, a `key:` form).

## PROOF IS THE WHOLE JOB
Per finding: quote the defect at `file:line`, state the SPECIFIC real input it fails on, and DEMONSTRATE it — a `/tmp` PHP probe, or a mutation in a /tmp COPY showing a test stays green. Do not modify the repo.

If you cannot prove a finding, label it INFERRED and say what proof you would run. Label proven findings MEASURED.

Hard constraints: no live Telegram, no DB writes, no printing `.env` contents, no live gates. `src/Teleframe/*` and `src/Core/*` are strictly zero-`preg_*`; note if any fix would need regex there.

Budget your time and DELIVER INCREMENTALLY — return within a reasonable pass. 2-3 PROVEN findings beat 10 suspicions. Do not pad. If you find nothing proven, say plainly the slice is calibrated/clean rather than inventing something.

## RETURN FORMAT
Lead with the single worst finding in your slice. Then the rest, each with: `file:line`, quoted defect, the specific failing input, how you proved it (command + output), blast radius (what ships unnoticed), MEASURED or INFERRED. Be concise.

I'll start by reading the files in my slice.

Now let me examine the referenced files and hunt for the defect class.

Found a strong candidate. Let me verify precisely.

Strong candidate found. Let me verify the FK-field claim and hunt the DDL emitter.

Now let me build a probe to prove the FK/docblock contradiction.

The `.tl` file is gitignored. Let me find how tests resolve it.

MEASURED: all four FK fields are dead. Let me quantify and check the DDL emitter.

**698 tables, all four FK fields dead.** Now the second finding — a lying docblock. Let me check the FK semantics claim in the migration and docblock.

Now let me examine the `deriveKeyColumns` convention blindness against the real catalog — the `_id` heuristic.

Two strong candidates. Let me prove them with /tmp copy mutations.

**MEASURED.** The shipped catalog violates the invariant the code claims to enforce. Let me verify what actually happens at write-time for those two tables.

Now let me trace the write path for those fabricated keys — does the row actually get dropped?

Confirmed the drop. Let me prove it end-to-end with a real payload probe.

My probe payload shape is wrong. Let me find the correct entry point.

Critical: unkeyed rows are emitted. Let me check what the writer does with them.

Now let me prove the end-to-end drop against a real SQLite DB.

**MEASURED end-to-end:0 rows stored.** A real Telegram reaction is permanently unstoreable. Let me count the full blast radius.

Proven with a working control. Let me check one more convention-blindness candidate quickly, then report.

Let me verify the child-side type divergence against the shipped DDL.

Hand-authored DDL is correct; the resolver's `makeChildPkCols` is where the divergence lives. Let me confirm it.

Third finding proven. Let me verify no test guards it and clean up.

Confirmed: the test compares **names only**, never types. All three findings are proven. Cleaning up.

Repo untouched by me (those modifications predate this audit). Findings below.

---

## 1. WORST — `deriveKeyColumns()` fabricates a key column the payload can never carry, permanently dropping 5 tables

**`src/Schema/Mirror/MirrorTableResolver.php:161-169`**

The docblock at `:132-137` is explicit that this is the fallback, but nothing checks the fallback is fillable — while `MirrorCatalog::assertEntryInvariants()` (`MirrorCatalog.php:258-282`) rigorously checks fillability **only for an explicit `key`**. The one path that is not allowed to fail loudly is the one that fails silently.

> `// T5e: a non-generic `*_id` base field (shortcut_id, bot_id, user_id)` … `//4. Any other base[0] → no self-identifying natural key … synthetic `{singular}_id} from the table name.`

**Failing input — real v227 wire payloads:**

| table | base[0] | fabricated key |
|---|---|---|
| `tf_reactions` | `emoticon TEXT NOT NULL` | `reaction_id` |
| `tf_message_entities` | `offset INTEGER NOT NULL` | `message_entity_id` |
| `tf_message_actions` | `title TEXT NOT NULL` | `message_action_id` |
| `tf_saved_reaction_tags` | `reaction FK→Reaction` | `saved_reaction_tag_id` |
| `tf_todo_lists` | `title FK→TextWithEntities` | `todo_list_id` |

`Reaction` (TL) has no id field. Neither does `MessageEntity`, `MessageAction`, `SavedReactionTag`, `TodoList`.

**Proof** (`/tmp/mir/e2e.php`, real shipped DDL on in-memory SQLite):

```
decomposer rows: [{"table":"tf_reactions","row":{"account_id":1,"constructor":"reactionEmoji","emoticon":"👍"}}]
writer out: {"inserted":0,"fkClues":["tf_reactions: row cannot cover its primary key
            (account_id, reaction_id) — uncovered key columns: reaction_id
            — row skipped, not stored under a fabricated key"]}
rows in tf_reactions: 0
```

**Control** (`/tmp/mir/final.php`) — the peer-derived path works, so this is key-derivation-specific, not a payload-shape problem:

```
--- CONTROL tf_dialogs (peer-derived key) ---
  {"table":"tf_dialogs","row":{"account_id":1,"constructor":"dialog","peer_type":1,"peer_id":7,...}}   ← placed
tf_reactions           ROW NOT PLACEABLE
tf_message_entities    ROW NOT PLACEABLE
tf_message_actions     ROW NOT PLACEABLE
tf_saved_reaction_tags ROW NOT PLACEABLE
tf_todo_lists          ROW NOT PLACEABLE
```

**Blast radius.** 5 of 36 catalog tables (14%) accept a perfect payload and store **zero rows**, forever. `tf_reactions` is reachable from `messageService` reactions; `tf_message_entities` from every formatted message. The migration `2026_09_29_000100` docblock explicitly claims these "keyed on a synthetic id … because their own first base column is a fact, not a Telegram native id" — that reasoning is sound for `tf_message_medias` (context-keyed, resolvable) but wrong here, where the parent carries no context key at all. **`MEASURED`.**

Note the related but distinct `FK→`-as-`base[0]` hole in `MirrorCatalog.php:239-244`: the invariant comment claims *"the first base column must be a key — a scalar or peer-pair column"* but the code only rejects `''` and `'1:N child'`, never `FK→`. Mutation-proved in a `/tmp` copy: adding `|| str_starts_with($shape, 'FK→')` makes the shipped catalog fail to load on `tf_saved_reaction_tags`. The guard is stated, written, and blind to a shape the catalog actually uses. **`MEASURED`.**

## 2. `MirrorTable`'s four FK fields are dead — declared, documented, never written, never read

**`src/Schema/Mirror/MirrorTable.php:30-33, 48-51`**

> `@param string|null $fkOn Target parent table for a reference FK (empty = cascade to parentTf)`
> `@param bool $fkRestrict True = ON DELETE RESTRICT (object reference); false = CASCADE (parent child)`

and **`MirrorTableResolver.php:25-26`** asserts it in prose:

> `- FK→T where T is a catalog parent → a 1:1 *reference child* holding only the target's handle + a RESTRICT FK to the target parent.`

**Code side by side.** `resolveFkTarget()` (`MirrorTableResolver.php:256-265`) returns `$this->resolveTable($mirror->tfName)` — the shared catalog node itself. It passes **no** `fkOn`/`fkCols`/`fkToCols`/`fkRestrict`, and `makeChildTable()` (`:609-622`) never passes them either. Both `new MirrorTable(` sites are in this one file, and neither supplies any FK argument.

**Proof** — grep over `src/ tests/ docs/`: `fkOn` 8 hits, `fkCols` 4, `fkToCols` 3, `fkRestrict` 4 — **all in `MirrorTable.php`'s own docblock + constructor, plus prose in `docs/superpowers/extractions/`.** Zero call sites, zero readers. Runtime confirms (`/tmp/mir/fk_probe.php`, all 36 catalog parents, 698 resolved nodes):

```
total tables: 698
any fkOn set: 0
any fkRestrict true: 0
any fkCols non-empty: 0
```

The prose docblock at `:25-26` is *doubly* wrong: it claims a "1:1 reference child holding only the target's handle", but the code returns the target's **entire shared table** as a child node (visible in the probe as `tf_documents` appearing nested under `tf_wallpapers`, `tf_themes`, `tf_message_medias`). `docs/.../2026-09-12-family-messages.md:82` already recorded this correctly as "informational"; the code docblock was never updated to match.

**Blast radius.** A 4-field FK-composition mechanism with a spec, a docblock, and three PASS claims in extraction docs, that has never once fired. The only real referential integrity is the hand-authored `2026_09_14_299999_create_tf_foreign_keys.php`. Anyone trusting `MirrorTableResolver`'s documented contract designs against FKs that do not exist. **`MEASURED`.**

## 3. `makeChildPkCols()` retypes every parent key leg, contradicting the parent's own resolved type

**`src/Schema/Mirror/MirrorTableResolver.php:587-594`**

> `@param list<string> $parentKeyCols` … `$cols[] = new MirrorColumn($col, str_ends_with($col, '_type') ? TinyInt : BigInt);`

A hand-rolled convention: *name ends in `_type` → TinyInt, everything else → BigInt.* `resolveTable()` gets this right for parents — it calls `keyType()` (`:567-581`), which honours the declared base shape. The child path never consults it, so a parent keyed on a `string` or `integer` id hands its children a **`BIGINT`** leg.

**Proof** (`/tmp/mir/pkcols.php`):

```
PARENT tf_stars_transactions keys=["id"]
   parent key col id     => string
 CHILD tf_stars_transactions_amount keys=["id"]   child key col id => bigint
 CHILD tf_stars_transactions_peer keys=["id"]   child key col id => bigint
 ... (all children)
```

13 parent tables carry a non-BigInt key leg (`tf_stars_transactions`, `tf_bot_inline_results`, `tf_business_chat_links` → `string`; `tf_messages`, `tf_folders`, `tf_quick_replies`, … → `integer`), so every one of their children diverges. The shipped DDL is **correct** — `factKey()` at `2026_09_14_200040:522-526` emits `string($key, 255)`, matching the parent — so this is the resolver contradicting itself, not the migration.

**Blast radius.** Silent, and guarded by nothing: `MirrorCatalogShipsInMigrationsTest::shippedPrimaryKeys()` extracts only `$table->primary([...])` **column names** (`:313-335`), so a type divergence is invisible to the one test whose job is exactly this comparison. `string→bigint` also loses ids beyond 2^63 and rejects non-numeric string ids outright. **`MEASURED`.**

---

**Fix would need regex?** No — all three are pure string/enum work inside `src/Schema/` (`preg_*` is allowed there; the zero-regex rule binds `src/Core/*` and `src/Teleframe/*`). #1 needs a fillability assertion symmetric to the existing explicit-`key` check in `MirrorCatalog::assertEntryInvariants()`, applied to the *derived* key.
