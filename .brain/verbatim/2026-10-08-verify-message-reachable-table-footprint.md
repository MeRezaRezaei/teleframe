You are an L4 read-only MEASUREMENT agent (parent: L3 `decomposition-footprint`, repo /home/me/Documents/projects/teleframe).

LEVEL CONTRACT: You are L4. You OWNE exactly one narrow read-only number: the exact count of tables reachable from a single `message` post in the Teleframe mirror schema. You MUST NOT edit ANY file, MUST NOT create any file, MUST NOT run git add/commit/checkout/stash/revert, MUST NOT run any migration, MUST NOT touch a database. You are a measuring instrument, nothing else. You may run read-only shell commands and read files.

CRITICAL: the repo working tree is DIRTY and other agents are editing it right now. Never modify anything.

YOUR SINGLE TASK — independently verify or CORRECT this claim:

  "From src/Schema/schema/mirror-shape.json: exactly 35 tables have a primary key of exactly
   (account_id, peer_type, peer_id, id); 4 more tables have that key plus one extra column
   (tf_messages_entities, tf_messages_reply_markup_rows, tf_messages_reply_markup_rows_buttons,
   tf_messages_restriction_reason); 36 tables have a foreign key to tf_messages or tf_messages_service.
   Therefore the per-message UNION footprint is ~40 tables."

Do this by reading the actual files, not by trusting the claim:

1. `src/Schema/Mirror/MirrorTableResolver.php` — read it and explain HOW a table's key legs are determined at runtime (what the introspected primary key is used for, what "key children" means, where a write fans out to children). Quote the relevant method names and line numbers.
2. `src/Schema/Mirror/MirrorCatalog.php` — read it. Explain what it holds and how a table/child mapping is expressed.
3. `src/Schema/schema/mirror-shape.json` — it is JSON. Use `php -r` or `jq` (whichever exists; check with `command -v jq`) to compute, YOURSELF:
   (a) total number of tables and total column count
   (b) the number of tables whose PRIMARY KEY column list is EXACTLY [account_id, peer_type, peer_id, id] — print the full sorted list of their names
   (c) the number of tables whose PK is exactly that set PLUS exactly one other column — print their names and which extra column
   (d) the number of tables having a FOREIGN KEY referencing tf_messages or tf_messages_service — print the full list of their names
   (e) the UNION of (b) + (c) + (d) by table name — print the total and the full sorted list
   Report the exact integer for each. If the JSON has a different shape than you expect, print the top-level structure first (keys, and the shape of one table entry) so the numbers are interpretable.
   If the file is currently being edited by another agent and the JSON is unparseable, say so explicitly and retry once after 10 seconds; if it is still unparseable, report that as UNDETERMINED rather than guessing.
4. Also count how many of the ~40 tables are in the `tf_messages_*` family vs how many are NOT (a non-`tf_messages_`-prefixed table that is still message-reachable is an interesting finding — look for it, e.g. reaction/vote/media parent tables).

METHOD RULES: every command must be bounded with `timeout -k 5 <secs> <cmd>` (use 30s for reads, 60s for php scripts over the JSON). Exit 124 is a NAMED FAILURE you report, never a silent retry.

NEVER FABRICATE A NUMBER. If you cannot compute something, say UNDETERMINED and say why. A clearly labelled honest gap is worth far more than a precise-looking invention.

RETURN (as your final message body, with real quoted command output including exit codes):
(1) the exact integer for each of (a)(b)(c)(d)(e), plus the full table name lists for (b), (c), (d), (e)
(2) VERIFIED or CORRECTED verdict on the ~40 figure, with the corrected number if different
(3) how MirrorTableResolver determines key legs and how a write fans out to children (method names + line numbers)
(4) the count of non-`tf_messages_`-prefixed message-reachable tables, with their names
(5) every command you ran with its exit code
(6) anything UNDETERMINED

I'll start by checking the tooling and reading the files.

Both `jq` and `php` exist. Let me probe the JSON shape and read the PHP files in parallel.

JSON parses. Now the `tables` shape:

Shape understood. Now computing (a)–(e) myself:

(b) = 35, exactly as claimed. Now (c), (d), (e):

Two discrepancies surfacing. Let me check `tf_messages_reply_markup_rows_buttons` specifically, plus (d) and (e):

My jq had a scoping bug there (`.` rebound). Re-running correctly:

Now (d) and (e):

(d) = 36, matching the claim. Now the union (e), the prefix split (4), and a transitive-reachability cross-check:

Union = 40, but composition differs from the claim. Let me do the prefix split and a transitive-closure cross-check:

My BFS went the wrong direction (I followed parents, not children). Inverting:

Critical finding: the true FK child-closure is also 40 — but a **different** set of 40. Now let me read the PHP files.

`tf_message_search` and `..._rows_buttons` are **not in the catalog** — they're resolver-generated children. Let me get the authoritative number by running the resolver itself:

Found it — the `.tl` lives at repo-root `schema/sources/`, not under `src/`. Re-running the resolver:

The real resolver produces a far larger subtree. Let me capture the totals precisely:

The shape file was modified by another agent minutes before my reads. Let me confirm my numbers still hold against the current on-disk state:

All measurements done. Report below.

---

# L4 Measurement Report — message-reachable table footprint

## 1. Exact integers

| # | Metric | Value |
|---|---|---|
| **(a)** | total tables / total columns in `mirror-shape.json` | **261 tables / 2032 columns** |
| **(b)** | PK **exactly** `[account_id, peer_type, peer_id, id]` | **35** |
| **(c)** | PK = those 4 legs **+ exactly one** more column | **4** |
| **(d)** | FK referencing `tf_messages` or `tf_messages_service` | **36** |
| **(e)** | **UNION** of (b)+(c)+(d) | **40** |

### (b) — 35 tables, PK exactly the 4 legs
```
tf_messages                                  tf_messages_reply_to
tf_messages_edit_date                        tf_messages_report_delivery_until_date
tf_messages_effect                           tf_messages_rich_message
tf_messages_factcheck                        tf_messages_saved_peer_id
tf_messages_forwards                         tf_messages_schedule_repeat_period
tf_messages_from_boosts_applied              tf_messages_service
tf_messages_from_id                          tf_messages_service_action
tf_messages_from_rank                        tf_messages_service_from_id
tf_messages_fwd_from                         tf_messages_service_reactions
tf_messages_grouped_id                       tf_messages_service_reply_to
tf_messages_guestchat_via_from               tf_messages_service_saved_peer_id
tf_messages_paid_message_stars               tf_messages_service_ttl_period
tf_messages_post_author                      tf_messages_suggested_post
tf_messages_quick_reply_shortcut_id          tf_messages_summary_from_language
tf_messages_reactions                        tf_messages_ttl_period
tf_messages_replies                          tf_messages_via_bot_id
tf_messages_reply_markup                     tf_messages_via_business_bot_id
                                             tf_messages_views
```

### (c) — 4 tables, and the extra column
```
tf_message_search                          extra=token      <-- NOT in the claim
tf_messages_entities                       extra=position
tf_messages_reply_markup_rows              extra=position
tf_messages_restriction_reason             extra=position
```

### (d) — 36 tables with an FK to `tf_messages` / `tf_messages_service`
```
tf_messages_edit_date          tf_messages_reply_markup
tf_messages_effect             tf_messages_reply_to
tf_messages_entities           tf_messages_report_delivery_until_date
tf_messages_factcheck          tf_messages_restriction_reason
tf_messages_forwards           tf_messages_rich_message
tf_messages_from_boosts_applied  tf_messages_saved_peer_id
tf_messages_from_id            tf_messages_schedule_repeat_period
tf_messages_from_rank          tf_messages_service_action
tf_messages_fwd_from           tf_messages_service_from_id
tf_messages_grouped_id         tf_messages_service_reactions
tf_messages_guestchat_via_from tf_messages_service_reply_to
tf_messages_media              tf_messages_service_saved_peer_id
tf_messages_paid_message_stars tf_messages_service_ttl_period
tf_messages_post_author        tf_messages_suggested_post
tf_messages_quick_reply_shortcut_id  tf_messages_summary_from_language
tf_messages_reactions          tf_messages_ttl_period
tf_messages_replies            tf_messages_via_bot_id
tf_messages_reply_markup_rows  tf_messages_via_business_bot_id
                               tf_messages_views
```

### (e) — UNION = **40**
```
tf_message_search          tf_messages_reply_markup_rows_buttons?  <- NO, see below
tf_messages                tf_messages_reply_to
tf_messages_edit_date      tf_messages_report_delivery_until_date
tf_messages_effect         tf_messages_restriction_reason
tf_messages_entities       tf_messages_rich_message
tf_messages_factcheck      tf_messages_saved_peer_id
tf_messages_forwards       tf_messages_schedule_repeat_period
tf_messages_from_boosts_applied  tf_messages_service
tf_messages_from_id        tf_messages_service_action
tf_messages_from_rank      tf_messages_service_from_id
tf_messages_fwd_from       tf_messages_service_reactions
tf_messages_grouped_id     tf_messages_service_reply_to
tf_messages_guestchat_via_from  tf_messages_service_saved_peer_id
tf_messages_media          tf_messages_service_ttl_period
tf_messages_paid_message_stars  tf_messages_suggested_post
tf_messages_post_author    tf_messages_summary_from_language
tf_messages_quick_reply_shortcut_id  tf_messages_ttl_period
tf_messages_reactions      tf_messages_via_bot_id
tf_messages_replies        tf_messages_via_business_bot_id
tf_messages_reply_markup   tf_messages_views
tf_messages_reply_markup_rows
```

## 2. Verdict: **the ~40 figure is CORRECT, but two of its supporting claims are WRONG**

The number 40 stands, and it is a real per-message footprint — but it is reached by a coincidence of arithmetic, not by the three facts the claim asserts.

**Claim error 1 — `tf_messages_reply_markup_rows_buttons` is NOT in the (c) set.** Its PK has **six** columns, not five:
```
["account_id","peer_type","peer_id","id","position","parent_position"]
```
It is excluded from the 40 by every one of the three predicates (not 4 legs, not 5 legs, FK points at `tf_messages_reply_markup_rows`, not at `tf_messages`). The claim's stated 4th member is wrong.

**Claim error 2 — `tf_message_search` is omitted from the (c) set and is the only reason the union is 40.** It *does* have the 4 legs + `token`. The claim listed 4 tables for (c), one of which is wrong, so the claim's (b)+(c)+(d) arithmetic does not actually produce 40; the real one does.

**The (b)=35 and (d)=36 sub-counts are exactly right.**

**The deeper correction — 40 is a lower bound, not the footprint.** Two independent measurements say the real answer is much larger:

- **FK child-closure from `tf_messages` + `tf_messages_service` is also 40 — but a *different* 40.** It contains `tf_messages_reply_markup_rows_buttons` (depth 3, via `reply_markup_rows`) and *excludes* `tf_message_search` (no FK). So two independent 40s agree on the number and disagree on the membership. The claim's 40 is a coincidence of that overlap, not a stable set.
- **Running the real `MirrorTableResolver` gives 120 tables.** See below — this is the authoritative answer.

## 3. How `MirrorTableResolver` determines key legs, and where writes fan out

Key-leg derivation, per `src/Schema/Mirror/MirrorTableResolver.php`:

- **`deriveKeyColumns()` (line 166)** — the entry point, called from `resolveTable()` line 69. Three arms, in precedence order: an explicit catalog `key` wins outright (lines 174–212, scope-prefixed via `keyCarriesScope()`); a declared `scoped_by` prefixes the derived key (lines 229–237); else fall to the name heuristic.
- **`deriveNaturalKey()` (line 275)** — the name heuristic, rules 1–5 on `base[0]`: `id`/`peer` → the identity; a `*_id` base → itself; anything else → a synthetic `{singular}_id`; **empty base → `throw` (line 324)**, refusing to invent a column.
- **`resolveKeyColumns()` (line 889)** — the *only* place a key column's SQL type and peer flag are decided, via `keyType()` (line 776) and `peerKeyColumns()` (line 1006). Run once per table, shared by the whole subtree.
- **`MirrorKeySpec`** carries the result; `parentColumns()` (line 110) emits the legs for the table's own row, `childColumns()` (line 129) emits a child's copy — the latter re-adds `account_id BIGINT` (line 131) and **deliberately drops the `peer` flag**, because a child item (`MessageEntity`, `KeyboardButton`) carries no peer of its own and its key legs are copied from the parent ROW.

`tf_messages` is exactly the case these rules were built for: `scoped_by: ["peer_type","peer_id"]` with `base[0]="id"` → `[peer_type, peer_id, id]`, plus `account_id` = the 4 legs.

Where a write fans out to children:

- **`resolveTable()` (line 62)** — `foreach ($entry->base …)` (line 91) routes `FK→`/`1:N child` shapes out via `isFactShape()` (line 349); `foreach ($entry->children …)` (line 102) turns **every** declared child into a table.
- **`resolveChildField()` (line 378)** — the dispatcher: `FK→` → `resolveFkTarget()`, `1:N child` → `resolveVectorChild()`, otherwise a scalar child hold.
- **`resolveFkTarget()` (line 416)** — an FK to a **catalog parent** returns the shared table resolved context-free (`resolveTable()`, line 427); an FK to a **non-catalog** type falls to `unionDecompose()`.
- **`unionDecompose()` (line 561)** — the ctor-union fan-out, guarded against protocol cycles by `$unionStack` (line 575), recursing through `unionParams()` (line 622) into `makeChildPkCols()` (line 805) which copies the parent's key verbatim onto each child.

**The authoritative footprint: 120 tables**, depth distribution d0:2, d1:35, d2:18, d3:20, d4:33, d5:12. Of those, **80** are keyed exactly `(account_id, peer_type, peer_id, id)` and **40** are keyed differently — the shared catalog tables reached transitively: 23 `tf_channels_*`, 10 `tf_documents_*`, 5 `tf_photos*`, `tf_reactions`, `tf_message_medias`(+`ttl_seconds`), `tf_message_actions`(+`users`).

So the corrected figure is: **~40 is the count of tables keyed on the message's own 4 legs in the shipped DDL; ~120 is the count a single `message` post can actually fan out to.** Both are true, of different things.

## 4. Non-`tf_messages_`-prefixed message-reachable tables

In the claim's 40-table union: **2** — `tf_message_search` and `tf_messages` (the bare parent, which by definition lacks the prefix).

But the answer changes completely on the real resolver subtree of 120: **40 are not `tf_messages_`-prefixed**, and they are exactly the differently-keyed set — the shared parent tables a message reaches by reference:

```
tf_channels + 22 tf_channels_* children   (user photo, username, colors, rights, …)
tf_documents + 9 tf_documents_* children   (thumbs, sizes, mask_coords, attributes, …)
tf_photos + 4 tf_photos* children          (sizes, video_sizes, background_colors)
tf_reactions
tf_message_medias, tf_message_medias_ttl_seconds
tf_message_actions, tf_message_actions_users
```

This is the interesting finding you asked me to look for. **Reaction, media and photo/document parent tables are message-reachable but are NOT keyed on the message's 4 legs** — they are context-free shared stores with their own keys (`id`, `reaction_id`, `message_media_id`, `message_action_id`). The 80/40 split is exactly that boundary: 80 tables inherit the message key, 40 are shared-reference tables the message points at.

Note `tf_message_search` and `tf_messages_reply_markup_rows_buttons` appear in **neither** catalog (I checked `mirror-catalog.json` — both `null`). They are resolver-generated, which is consistent with them appearing in the subtree walk but not as catalog entries.

## 5. Commands run, with exit codes

```
command -v jq / php                                    exit=0  (both present)
/usr/bin/jq, /usr/bin/php
wc -l (3 files)                                        exit=0  (1074 / 937 / 20734)
jq -r 'type' mirror-shape.json                         exit=0  -> object
jq top-level keys                                      exit=0  -> _generated, _provenance, tables
jq .tables | type + first 5 keys                       exit=0  -> object
jq full tf_messages entry                              exit=0  (columns/primary_key/foreign_keys)
jq (a) tables + columns                                exit=0  -> 261 / 2032
jq (b) PK==4 legs                                      exit=0  -> 35
jq (c) PK==4 legs+1                                    exit=0  -> 4
jq (c) sanity: pk-length-5 NOT matching                exit=0  -> 1 (tf_message_actions_users)
jq PK/FK of 3 borderline tables  [SCOPING BUG]         exit=0  -> wrong (pk=null); re-run corrected
jq corrected PK/FK of 3 borderline tables              exit=0  -> 6-leg rows_buttons
jq (d) FK-> tf_messages|tf_messages_service            exit=0  -> 36
jq (e) UNION (b)+(c)+(d)                               exit=0  -> 40
jq (4) prefix split                                    exit=0  -> 38 prefixed / 2 not
php child-closure WRONG DIRECTION [followed parents]   exit=0  -> 2  (superseded, disclosed)
php child-closure CORRECT                              exit=0  -> 40 (different membership)
jq catalog: tf_messages / tf_message_search / buttons  exit=0  -> search+buttons null
jq tf_messages.children | length                       exit=0  -> 30
jq catalog keys | length                               exit=0  -> 39
grep MirrorKeySpec functions                           exit=0
grep TlScheme public methods                           exit=0
grep tests for MirrorTableResolver(                    exit=0
grep TL path in tests                                  exit=0
grep mirror-catalog.json in tests                       exit=0
ls tests/schema/sources/ ; ls src/.../sources/         exit=0
ls schema/sources/ + find TL_telegram_v227.tl         exit=0  -> ./schema/sources/
php resolver run  [TlScheme::fromFile undefined]       exit=255 (attempt 1, method does not exist)
php resolver run  [wrong .tl path]                     exit=255 (attempt 2, file not found)
php resolver subtree walk  (CORRECT)                   exit=0  -> 120 total, depth+key-leg report
php resolver keyed-exact vs differently-keyed          exit=0  -> 80 / 40
git status --short                                     exit=0  (tree dirty from OTHER agents)
stat mtimes of the 4 mirror files                      exit=0
sha256sum + re-run (a)/(e) for stability               exit=0  -> 261 tables, UNION=40
```

**No exit 124.** Two `exit=255` PHP fatals, both my own wrong paths (`TlScheme::fromFile()` does not exist — the constructor takes a layer; and the `.tl` lives at repo-root `schema/sources/`, not under `src/`). Both fixed; the successful run is quoted above.

**Read-only compliance:** I created and modified nothing. `git status --short` shows a dirty tree, but every one of those entries predates my session and belongs to other agents — note `mirror-shape.json` (11:53) and `mirror-catalog.json` (11:56) were edited minutes before my reads. I re-ran (a) and (e) against the current on-disk bytes at the end (sha `c9491fb7d28848e7`): 261 tables, UNION=40 — stable. No migration, no database, no git write.

## 6. UNDETERMINED

- **Whether `mirror-shape.json` (261 tables) reflects the same dial as the resolver walk (120).** The shape file's `_generated` note says it is "MEASURED from the shipped DDL", and the resolver is reading `TL_telegram_v227.tl` + a catalog another agent is mid-edit on. Both are self-consistent, but I did not reconcile them table-by-table, and the tree is dirty in exactly the files that would settle it. The 35/4/36/40 figures describe the shape file; the 120 describes the resolver; the mapping between them is **not established**.
- **Whether the ~40 vs ~120 gap should be read as a defect.** Both numbers are correct descriptions of different things — 40 tables inherit the message key, 120 are reachable. Whether a `message` post's *fan-out cost* should be measured by the first or the second is a design judgement for the parent (L3), not a measurement I can make.
- **The 40 differently-keyed shared tables are reachable, but I did not measure how many are populated for a typical message.** `tf_channels_*` is reachable in principle but only carries rows when the message references a channel. The 120 is an upper bound on fan-out, not a typical-case count.
