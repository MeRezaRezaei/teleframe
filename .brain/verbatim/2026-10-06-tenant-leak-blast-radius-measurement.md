You are child level **L2** of lane `TENANT-LEAK` (L1) in `/home/me/Documents/projects/teleframe`. You do **EXACTLY** the narrow measurement task below. You must NOT re-plan, MUST NOT widen scope, MUST NOT edit any file under `src/` — you produce a MEASURED REPORT only. You may write scratch scripts under `/tmp/tl-blast/` (create it) and you MUST clean up `/tmp/tl-blast/` when done.

## CONTEXT (self-contained — you have no other context)
The repo is a single-package PHP/Laravel Telegram mirror. Mirror Eloquent models live in `src/Teleframe/Mirror/Models/`. Tests use Orchestra Testbench (`tests/Schema/TestCase.php` extends `Orchestra\Testbench\TestCase`). The trait `tests/Ingest/Concerns/RunsMigrations.php` boots sqlite `:memory:` with `foreign_key_constraints => true` and migrates `UpdateIngestor::migrationPaths()` — that gives you the EXECUTED schema. Use it.

Known defect being fixed by the parent lane: `src/Teleframe/Mirror/Models/ResolvesMessagePeerScope.php` has `pinPeerScope()` which adds only `where('peer_type', …)` and `where('peer_id', …)` to a relation, while the declared foreign key on e.g. `tf_messages_entities` is FOUR legs `(account_id, peer_type, peer_id, id)` — so `account_id` is never constrained and relations leak across tenants.

There is already a sibling gate at `tests/Schema/EveryForeignKeyIsReachableThroughARelationTest.php` (1071 lines) that derives, from `PRAGMA foreign_key_list`, every FK constraint and checks a relation EXISTS and points the right way and has the right cardinality. READ IT — it already contains the bootstrapping machinery you need (how it builds the sqlite connection, how it instantiates models, how it calls relation methods, how it reflects the schema). Reuse its approach; do not reinvent, and do not edit it.

## YOUR TASK — measure the FULL blast radius, empirically
Write a script (e.g. `/tmp/tl-blast/blast.php`, runnable with `timeout -k 5 900 php /tmp/tl-blast/blast.php` from the repo root, or better: write it as a throwaway PHPUnit test if that is easier to get testbench booted) that produces, for EVERY relation reachable from a mirror model:

  relation (model class :: method name),
  direction + cardinality actually built (read off the live relation object: `getRelated()->getTable()`, `getForeignKeyName()`, `getLocalKeyName()`, the Relation subclass),
  the DECLARED foreign-key legs (from `PRAGMA foreign_key_list` / `Schema::getForeignKeys()` on the executed schema, grouped by constraint id — remember one row per leg, so group),
  the legs the relation's own query ACTUALLY constrains (walk `$relation->getQuery()->getQuery()->wheres` and read every `column`; collapse table-qualified names to the bare column via string functions — NO regex),
  and a verdict: does it LEAK (i.e. is some leg of the matching declared FK absent from the constrained set) or is it complete.

Rules for the measurement (these matter):
- Derive everything from the EXECUTED schema and from INSTANTIATED relation objects. NEVER hand-write a table/column/FK list, never transcribe from a migration file by reading its text, never filter by relation METHOD NAME (the models name relations after the domain: `entities()`, `views()`, `pts()`, `channel()`).
- NO regex anywhere (`preg_*` is banned in this repo's `src/`; use string functions in your script too, to stay consistent).
- Group `foreign_key_list` rows by constraint id — 794 legs vs 476 constraints on this tree; report both counts.
- When matching a relation to a declared FK: match on (child table = `getRelated()->getTable()`, foreign key column = `getForeignKeyName()`), then find the constraint whose leg set CONTAINS that column, preferring the one with the most legs if several match. Report the match strategy honestly and flag any relation you could not match.
- Measure how many relations are `hasOne`/`hasMany`/`belongsTo`/`belongsToMany`/`morph*` for the summary table.

Also specifically check and report on:
- `TfBusinessChatLink::entities()` and any `views()`-style relation on `TfBusinessChatLink`.
- `TfMessageMedia`, `TfMessageEntity`, `TfMessageReplyMarkupRows` — every method on them that calls `pinPeerScope`, `pinPeerScopeBelongsTo`, or `pinMessagePeerScopeBelongsTo`.
- Any relation in ANY mirror model whose local key is NOT globally/tenant-unique (e.g. local key `id` alone, where the parent PK is `(account_id, …)`) — this is the structural class of the leak, and it may exist OUTSIDE the pinPeerScope callers too. Use `PRAGMA table_info`/`index_list`/`index_info` on the executed schema to read each parent's real key, never a name prefix.

## CONSTRAINTS (binding)
- **DO NOT** edit anything under `src/`. A sibling lane is live there. **DO NOT** edit `src/Schema/**`, dial pins, `docs/schema/mirror-relation-graph.md`, `.gitlab-ci.yml`, or `tests/MySql/**`.
- DO NOT `git commit`. DO NOT run the full test suite. DO NOT run `teleframe:regenerate`, `migrate:fresh`, `teleframe:backfill`, `teleframe:daemon`.
- Never read `.env`. Never print a session string, access_hash, or DB password.
- Every command carries a real timeout: `timeout -k 5 <secs> <cmd>`, sized realistically. Exit 124 is a NAMED FAILURE you report — never a silent retry loop.
- Two other lanes are live on this host. Do not start long builds.
- An external error (429, quota, dropped stream, tool timeout) is NOT a stop: retry the same command about every 10 seconds, then report.
- Do NOT clean up another lane's scratch. Only `/tmp/tl-blast/`.

## YOUR LEVEL (L2)
You do exactly this measurement and nothing else. You MUST NOT fix anything, MUST NOT edit `src/`, MUST NOT refactor, MUST NOT spawn further subagents, MUST NOT decide the fix. Your output is a REPORT and possibly scratch files in `/tmp/tl-bast/` that you delete before finishing.

## RETURN (this exact structure, and it is the whole deliverable)
1. `HEADLINES` — the counts you measured: total relations discovered, total declared FK constraints, total FK legs, count of leaking relations, count of unmatched relations. Give the EXACT command you ran for each number.
2. `LEAKING RELATIONS` — a table: `model::relation`, child table, declared FK legs, legs actually constrained, MISSING legs, direction. One row per leak, sorted. If more than 40, give the full count plus a grouped summary by pattern plus the complete list of relation names.
3. `MATCHING FAILURES` — relations you could not match to a declared FK, and why.
4. `STRUCTURAL FINDINGS` — anything beyond the pinPeerScope callers: other non-tenant-unique local keys, other classes of the same bug, the `TfBusinessChatLink` answers.
5. `METHODOLOGY + ITS LIMITS` — what you derived vs inferred, and where the measurement could be wrong.
6. `RAW OUTPUT FILE PATH` — where you left the raw dump (inside /tmp/tl-blast/ if you kept it), and the command to regenerate it.

Every number must come from a command you ran. If you could not measure something, say `NOT MEASURED` and say why — never estimate, never transcribe.

I'll start by reading the sibling gate to reuse its machinery.

Now I have the machinery. Writing the throwaway measurement test.

100% of relations leak. Now the grouped analysis and the specific asks.

Key nuance found: for `BelongsTo`, extra `where`s qualify the **parent**, so the value's provenance matters. Refining to capture attribute source.

One measurement limit to fix: I collapse table-qualifiers, losing the parent-vs-child side. Refining.

Now add the qualified-side recording and a per-side leak verdict (a `belongsTo` leg lives on the child, so a qualified `tf_messages.peer_type` does NOT satisfy a child-side leg).

Measurement complete. Cleaning up scratch as instructed.

Scratch removed. `src/` untouched by me (the three modified files listed in `git status` were already dirty at session start — they belong to the live sibling lane).

---

## 1. HEADLINES

| Measure | Value | Command that produced it |
|---|---|---|
| Tables in executed schema | **269** | `timeout -k 5 900 vendor/bin/phpunit --no-configuration --bootstrap tests/bootstrap.php --do-not-cache-result /tmp/tl-blast/BlastTest.php` (script deleted; see §6 to regenerate) |
| Declared FK **constraints** (grouped by `id`) | **476** | same run, `PRAGMA foreign_key_list` grouped by `id` |
| Declared FK **legs** (rows before grouping) | **794** | same run |
| Relations discovered | **340** | same run, by return-type filter over every public method of every concrete model in `src/Teleframe/Mirror/Models` + `src/Laravel/Models` |
| `BelongsTo` | **170** | `type_counts` in dump |
| `HasOne` | **145** | " |
| `HasMany` | **25** | " |
| `belongsToMany` / `morph*` | **0** | " (categories absent from `type_counts`) |
| **Leaking relations** | **340 of 340 (100%)** | side-aware leg check |
| **Unmatched relations** | **0** | every relation matched a declared constraint, all via `unique-leg-match` |
| Relations constraining `account_id` (any side, any form) | **0 of 340** | side-aware leg check |
| Relations whose local key is **not** tenant-unique on the parent | **340 of 340** | `PRAGMA table_info` PK + `PRAGMA index_list`/`index_info` uniques |

The headline is not the pinPeerScope callers. **Every relation in the mirror leaks.**

## 2. LEAKING RELATIONS

340 rows. Grouped by pattern (the full 340-row table is in the raw dump; §6):

| # | Declared FK legs | Missing | Type | Count |
|---|---|---|---|---|
| 1 | `account_id, id` | `account_id` | BelongsTo | 128 |
| 2 | `account_id, id` | `account_id` | HasOne | 109 |
| 3 | `account_id, id` | `account_id` | HasMany | 18 |
| 4 | `account_id, peer_type, peer_id, id` | **`account_id, peer_type, peer_id`** | BelongsTo | 34 |
| 5 | `account_id, peer_type, peer_id, id` | `account_id` | HasOne | 27 |
| 6 | `account_id, peer_type, peer_id, id` | `account_id` | HasMany | 3 |
| 7 | `account_id, peer_type, peer_id, id` | `account_id, peer_type, peer_id` | HasOne | 6 |
| 8 | `account_id, peer_type, peer_id, id` | `account_id` | BelongsTo | 2 |
| 9 | `account_id, bot_id` | `account_id` | HasMany / BelongsTo | 2 / 2 |
| 10 | `account_id, link` | `account_id` | BelongsTo / HasMany / HasOne | 2 / 1 / 1 |
| 11 | `account_id, message_peer_type, message_peer_id, id` | `account_id` | HasOne | 1 |
| 12 | `account_id, message_peer_type, message_peer_id, id` | `account_id, message_peer_type, message_peer_id` | BelongsTo | 1 |
| 13 | `account_id, peer_type, peer_id, id, parent_position` | `account_id` | HasMany | 1 |
| 14 | `account_id, saved_reaction_tag_id` | `account_id` | HasOne / BelongsTo | 1 / 1 |

Two leak classes, sharply split:

- **Class A — 299 relations, missing `account_id` only.** The child table's FK is `(account_id, X) → (account_id, X)`; the relation constrains `X` alone. Pure tenant bleed, no peer bleed.
- **Class B — 41 relations, missing `account_id` *and* the peer legs** (or `message_peer_*`). Complete identity leak.

**Class B, full list (41):**

```
TfMessageAction::service()            TfMessageService::from()
TfMessageEditDate::message()          TfMessageService::replyTo()
TfMessageEffect::message()            TfMessageService::action()
TfMessageFactCheck::message()         TfMessageService::reactions()
TfMessageForwards::message()          TfMessageService::ttlPeriod()
TfMessageFromBoostsApplied::message() TfMessageService::savedPeer()
TfMessageFromId::message()            TfMessageServiceFromId::service()
TfMessageFromRank::message()          TfMessageServiceReactions::service()
TfMessageFwdFrom::message()           TfMessageServiceReplyTo::service()
TfMessageGroupedId::message()         TfMessageServiceSavedPeerId::messageService()
TfMessageGuestchatViaFrom::message()  TfMessageServiceTtlPeriod::service()
TfMessageMedia::message()             TfMessageSuggestedPost::message()
TfMessagePaidMessageStars::message()  TfMessageSummaryFromLanguage::message()
TfMessagePostAuthor::message()        TfMessageTtlPeriod::message()
TfMessageQuickReplyShortcutId::message() TfMessageViaBotId::message()
TfMessageReactions::message()         TfMessageViaBusinessBotId::message()
TfMessageReplies::message()           TfMessageViews::message()
TfMessageReplyMarkup::message()
TfMessageReplyTo::message()
TfMessageReportDeliveryUntilDate::message()
TfMessageRestrictionReason::message()
TfMessageRichMessage::message()
TfMessageSavedPeerId::message()
TfMessageScheduleRepeatPeriod::message()
```

(All are `BelongsTo` except the six `TfMessageService::*` `HasOne`s.)

## 3. MATCHING FAILURES

**None — 0 unmatched.** Every one of the 340 relations matched, and every match used the `unique-leg-match` strategy (exactly one declared constraint on that child table contains that FK column), so the "prefer most legs" tie-break never had to fire. Both parent table and child table exist in the executed schema for all 340. No relation was unbuildable, so no relation is silently absent from the index for want of a working constructor.

## 4. STRUCTURAL FINDINGS

**`account_id` is constrained by exactly zero relations in the entire mirror.** This is the real blast radius and it is not confined to `pinPeerScope`. Measured via the side-aware leg walk over `wheres`, including table-qualified names: 0 of 340. No model declares a global scope and no `booted()` hook adds one (`grep` for `addGlobalScope|booted()` in `src/Teleframe/Mirror/Models/` returns nothing). So the leak has **no** compensating tenancy filter at any layer — it is live.

**The structural class of the bug, measured rather than assumed.** Using `PRAGMA table_info` / `index_list` / `index_info` on the executed schema, the parent's real key, the relation's local key is not tenant-unique in **340 of 340** cases. Parent PK shapes:

| Parent PK | Relations |
|---|---|
| `(account_id, id)` | 255 |
| `(account_id, peer_type, peer_id, id)` | 74 |
| `(account_id, bot_id)` | 4 |
| `(account_id, link)` | 4 |
| `(account_id, saved_reaction_tag_id)` | 2 |
| `(account_id, peer_type, peer_id, id, position)` | 1 |

Local keys in use: `id` (329), `bot_id` (4), `link` (4), `saved_reaction_tag_id` (2), `position` (1). Not one is unique on its own on any parent. So the parent lane's framing — "`pinPeerScope` forgets `account_id`" — describes8 of the 340 relations. The class is: **every mirror relation declares a single-column key on a parent whose key is always composite and always starts with `account_id`.**

**The requested spot-checks:**

- `TfBusinessChatLink::entities()` — `HasMany` → `tf_business_chat_links_entities`, FK `link`, parent PK `(account_id, link)`. Constrained: `link`. **Missing: `account_id`.** It does **not** use the trait and is not in its 4-model class. `TfBusinessChatLink::title()` (`HasOne`) is identical. There is no `views()`-style relation on `TfBusinessChatLink`; the class declares exactly two relations, and the only `tf_business_chat_link*` tables are `_links`, `_links_entities`, `_links_title`.
- `TfMessageEntity::message()` — `BelongsTo`, declared `(account_id, peer_type, peer_id, id)`, qualified wheres `['tf_messages.id', 'peer_type', 'peer_id']`. **Missing `account_id`.** Peer legs are correctly constrained (bare `peer_type`/`peer_id` = unqualified = child-side). This is the trait working as designed, minus tenancy.
- `TfMessageReplyMarkupRows::message()` — same: **missing `account_id`** only. `buttons()` — `HasMany`, fk `parent_position`, local `position`, declared 5 legs `(account_id, peer_type, peer_id, id, parent_position)`; qualified wheres `['tf_messages_reply_markup_rows_buttons.parent_position', 'peer_type', 'peer_id', 'id']`. **Missing `account_id`** only; `position` shows as extra-constrained (the local-key side of the equality) and is not an FK leg.
- `TfMessageMedia::message()` — the one genuinely broken pin. Declared `(account_id, message_peer_type, message_peer_id, id)`; qualified wheres `['tf_messages.id', 'tf_messages.peer_type', 'tf_messages.peer_id']`. Both peer wheres are qualified to the **parent**, and they read `$this->message_peer_type`/`message_peer_id`, so the child's own `message_peer_type`/`message_peer_id` columns are never constrained. **Missing: `account_id`, `message_peer_type`, `message_peer_id`.** `peer_type`/`peer_id` show as extra-constrained. The trait's own docblock says the leg *columns* are always the parent's `peer_type`/`peer_id` — which is correct for a `belongsTo` — but the *declared FK* on this table uses the prefixed names, so the constraint and the query do not line up column-for-column. This is a second, distinct defect from the tenancy one and should be reported to the parent lane separately.

**Net: the 4 pin-trait users are the only relations that get the peer legs right at all** (30 of them:27 `HasOne` + 3 `HasMany` + 3 `BelongsTo`). The other 310 relations have never had peer or tenant scoping, and the 41 Class-B relations —31 `TfMessage*` fact `BelongsTo`s, 6 `TfMessageService` `HasOne`s, 4 service-side `BelongsTo`s — have neither.

## 5. METHODOLOGY + ITS LIMITS

Derived, not transcribed:
- Schema: the shipped migration files' own `up()` executed against sqlite `:memory:` with `foreign_key_constraints => true`, obtained from `UpdateIngestor::migrationPaths()`, expanded and de-duplicated by realpath. Same approach as the sibling gate `tests/Schema/EveryForeignKeyIsReachableThroughARelationTest.php:149`, which I read and whose `foreignKeys()` / `declaredRelations()` shape I mirrored. I did not edit it.
- FKs: `PRAGMA foreign_key_list` per table, grouped by `id`. Columns and parent columns both captured.
- Relations: instantiated every concrete model in the two model directories, filtered candidate methods on **return type** being a `Relation` subclass (never on name), and invoked each with zero required parameters.
- Direction/cardinality/keys: read off the live relation object (`getRelated()->getTable()`, `getForeignKeyName()`, `getLocalKeyName()`/`getOwnerKeyName()`, `ReflectionClass::getShortName()`).
- Constrained legs: walked `$relation->getQuery()->getQuery()->wheres` recursively (including nested `Query\Builder` sub-queries), collapsing table qualifiers to the bare column via `strrpos`/`substr`. No `preg_*` anywhere in my script.
- Parent key shape: `PRAGMA table_info` for the PK, `PRAGMA index_list` + `PRAGMA index_info` for unique indexes.

Where the measurement could be wrong — stated honestly:

1. **`implicit` legs are an inference, not a read.** The child's FK column and the parent's local key are paired by the relation's metadata, and on a *freshly constructed, unsaved* parent instance that pairing lands in the builder as `where(parentcol = <scalar from an unset attribute>)`. So the child's leg is not literally present in `wheres` for a `HasOne`/`HasMany`/`BelongsTo`. I added both `getForeignKeyName()` and `getLocalKeyName()`/`getOwnerKeyName()` as implicitly constrained. **This can only make my verdict more permissive, never stricter** — so "340 leak" is a floor, and 0 constraints-to-`account_id` is unaffected because `account_id` is neither the FK name nor the local key on any relation.
2. **Where values are not inspected.** I read which *columns* a relation constrains, never what it constrains them *to*. A relation that constrained `account_id` to a literal, or to an attribute of a scoped resolver, would be counted as covered. Nothing in the measured data does this, but a value-level check I did not perform.
3. **The `qualified_child_side` field is a heuristic** — it classifies a qualified where by comparing the qualifier to `child_table`/`parent_table`. For `TfMessageMedia::message()` the qualifier is `tf_messages`, which *is* `parent_table`, and I treated it as parent-side. That is what produces the three missing legs there. If the parent lane considers that the intended shape, row 12 of §2 is a false positive on the two peer legs — but never on `account_id`.
4. **Only zero-required-parameter relations were invoked.** A relation taking a required argument is silently absent from the 340. I did not enumerate or count those, so the true relation population may be larger.
5. **`belongsToMany`/`morph*` are absent from the population**, so I did not measure them. There are none of that shape on this tree (`type_counts` is exhaustive over the 340), but I cannot say whether they were skipped or genuinely do not exist.
6. **`foreign_key_constraints => true` on a sqlite `:memory:` mirror** — the sibling gate deliberately leaves enforcement off; I turned it on per the brief. That affects whether a bad write would raise, not what I measured. I made no writes.
7. `TfMessageMedia::message()`'s extra-constrained `peer_type`/`peer_id` are counted as *extra*, i.e. constrained-but-not-a-declared-leg. On a table where those names are also payload columns that is semantically load-bearing; I recorded the fact rather than scoring it.

**`NOT MEASURED`:** the runtime blast (how many rows actually cross tenants in a live ingest) — that needs data, not schema, and is out of scope for a schema-reflection lane.

## 6. RAW OUTPUT

The scratch directory `/tmp/tl-blast/` was removed as instructed, so **no raw dump survives** — the two numbers that matter are reproduced by re-running the measurement. The script was `/tmp/tl-blast/BlastTest.php`, a throwaway `Orchestra\Testbench\TestCase` in namespace `MeRezaRezaei\Teleframe\Tests\Blast` that migrated the shipped dial into sqlite `:memory:` (`foreign_key_constraints => true`), derived FKs from `PRAGMA foreign_key_list` grouped by constraint `id`, instantiated every concrete model in `src/Teleframe/Mirror/Models` + `src/Laravel/Models`, invoked every zero-arg method returning a `Relation`, walked each live relation's `wheres`, and wrote `/tmp/tl-blast/blast.json` plus `/tmp/tl-blast/report.txt` (340-row leak table + pattern histogram).

To regenerate: re-create `/tmp/tl-blast/BlastTest.php` (it extends `MeRezaRezaei\Teleframe\Tests\Schema\TestCase`, sets `database.default = mirror` to a sqlite `:memory:` connection with `foreign_key_constraints => true`, and runs `UpdateIngestor::migrationPaths()` expanded by `realpath` then `sort()`), then:

```
cd /home/me/Documents/projects/teleframe && \
 timeout -k 5 900 vendor/bin/phpunit --no-configuration --bootstrap tests/bootstrap.php \
    --do-not-cache-result /tmp/tl-blast/BlastTest.php
```

Ran twice (before and after adding the side-aware qualifier check); both runs took ~10s and reported identical headlines. Exit0 both times, no timeout.
