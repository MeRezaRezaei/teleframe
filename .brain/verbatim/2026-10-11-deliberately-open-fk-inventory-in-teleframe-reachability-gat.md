You are an L2 research agent. Work ONLY in /home/me/Documents/projects/teleframe. DO NOT modify ANY file. DO NOT commit, git add, push, checkout, stash, reset. Bound every command with `timeout -k 5 <secs>`.

GOAL: produce a precise, quotable inventory of the relations that the static reachability gate DELIBERATELY DOES NOT COVER, so a parent agent can write a behavioural traversal test against real MySQL for one of them (or record honestly why it cannot traverse).

STEPS:
1. Read `tests/Schema/EveryForeignKeyIsReachableThroughARelationTest.php` fully. Understand exactly how it classifies a foreign key as "reachable through a relation" vs "deliberately open", and what the category names are (the report mentions 165 reachable / 310 deliberately open out of 476).
2. Run the gate and capture its real output verbatim, e.g.:
   `timeout -k 5 300 vendor/bin/phpunit tests/Schema/EveryForeignKeyIsReachableThroughARelationTest.php 2>&1 | tail -60`
   (If it needs no DB, good. If it errors, report the error verbatim.)
3. Identify the LIST of deliberately-open foreign keys (the test will tell you where it writes/reads them — e.g. a fixture JSON under tests/ or docs/ or a constant in the test, or it prints them). Report at least 10 concrete examples as `child_table.child_column -> parent_table.parent_column`, plus the class constant / file:line that defines each one's category.
4. For 3 of those deliberately-open FKs, determine — by reading the Eloquent model classes under `src/Teleframe/Mirror/Models/` and any relation plan (look for `MirrorRelationPlan`) — whether a declared Eloquent RELATION covers that FK in practice even though the static gate does not recognise it. Give `file:line` of the relation method and the exact method name + signature.
5. Pick the BEST candidate for a real behavioural traversal test: one where a parent model has a declared `hasOne`/`hasMany`/`belongsTo` relation that resolves on a real engine, and where the FK is one the static gate does not cover. Justify the choice with file:line evidence.

CONSTRAINTS: never weaken or edit an assertion. Read-only. Do not contact Telegram. Do not run migrate/migrate:fresh/teleframe:regenerate/backfill/daemon. Never read .env.

RETURN, verbatim-quoted where possible:
- The gate's real console output (trimmed to the informative part).
- The classification rule, with file:line.
- A table of >=10 deliberately-open FKs: `child.col -> parent.col`, with its category constant and file:line.
- For 3 of them: is there a declared relation that covers it? file:line + method signature.
- Your single recommended candidate for a behavioural traversal test, with the parent model class, the relation method, the child model class, the child table, and the composite key columns (including `account_id` if present).
- Anything you could not determine honestly, with the reason.

I'll start by registering myself per the doctrine, then begin the read-only investigation.

I have the gate's full source. Now running it for real output.

Gate runs clean. Now I need the actual list of the 293 open keys. Let me check the test harness and look for existing FK artifacts.

Let me look at the established read-only harness in `bin/` that boots the shipped DDL.

Now a scratch harness in `/tmp` (never in the repo, matching the `null-fk` lane precedent) that reflectively calls the gate's **own** private methods, so my inventory is the gate's own answer, not a re-derivation.

Counts match the gate exactly (460/764/167/293/0). Now the interesting part — the non-vault open keys:

Now step 4 — let me dump every declared relation on the affected models to see what's actually declared vs. what the gate recognises.

Critical finding forming: most of those models declare **zero** relations. Let me verify rigorously whether *any* relation anywhere targets these parents, and check `MirrorRelationPlan` + parameterized methods.

Now the decisive checks: does a relation exist *outside* the gate's model directories, and what does `MirrorRelationPlan` declare?

**Major finding.** There is a **second, generated model set** at `src/Schema/Generated/Models/` that declares real relations — and the gate's `MODEL_DIRECTORIES` does not include it. Let me quantify exactly which open FKs that flips.

Let me capture the head of that list, and verify the parent key shapes — this matters a lot, because these generated relations are **single-column** against **composite** FKs.

Now let me verify parent key shapes and column requirements to pick the best behavioural candidate.

Let me confirm the reverse-relation side and check the existing MySQL precedent for this table family.

One last decisive read: the `AccountScoped` trait that these relations delegate the `account_id` leg to — this determines what the behavioural test must assert.

Read-only confirmed — `git status --short` is byte-identical to session start; all scratch lives in `/tmp/openfk/`.

---

# Deliberately-open FK inventory — `EveryForeignKeyIsReachableThroughARelationTest`

## 1. The gate's real console output

```
$ timeout -k 5 600 vendor/bin/phpunit tests/Schema/EveryForeignKeyIsReachableThroughARelationTest.php

PHPUnit 12.5.35 by Sebastian Bergmann and contributors.
Runtime:       PHP 8.3.33
Configuration: /home/me/Documents/projects/teleframe/phpunit.xml.dist

REACHABLE 167 of 460 foreign-key constraints (764 legs).
DELIBERATELY OPEN: 293 key(s) across 14 parent(s) — D-028 credential vault plus parents with no TL provenance.
Unexpected unreachable: 0.
...... 6 / 6 (100%)

Time: 00:34.481, Memory: 85.00 MB
OK (6 tests, 320 assertions)
```

**Note for the parent agent:** the report's "165 reachable / 310 deliberately open out of 476" is **stale**. On this tree the live numbers are **167 / 460 / 764 legs / 293 open / 0 unexpected**. The 310 figure survives only as `OPEN_KEY_BUDGET` (`:198`) — a *ceiling*, and the suite is green at 293, so 17 keys have already been closed since the docblock was written. The docblocks at `:207`, `:238`, `:292` still print the old per-parent breakdown and disagree with the live run. **Do not transcribe those docblock numbers into a test.**

## 2. The classification rule

Two stages, both in the gate itself:

**Stage A — reachability predicate.** `reachability()` at `tests/Schema/EveryForeignKeyIsReachableThroughARelationTest.php:964`. A FK is *reachable* iff either:
- a `BelongsTo` is declared on the **child** pointing at the parent (`:971-979`), or
- a `HasMany`/`HasOne` is declared on the **parent** pointing at the child (`:982-994`),

**and** the relation's single `getForeignKeyName()` is a member of the FK's column set — `traverses()` at `:1049-1058`. A relation between the two tables pointing the *wrong way* is a separate `reversed` bucket (`:1025-1035`), asserted empty at `:376`.

**Stage B — the "deliberately open" bucket.** `:314-340`. An unreachable key is tolerated iff its parent is in exactly one of two named sets:
- `$vault = ['telegram_accounts', 'telegram_apps']` → reason `'D-028 credential vault'` (local var at `:314`)
- `self::PARENTS_WITHOUT_TL_PROVENANCE` (`:215-230`) → reason `'no TL provenance for the parent'`

Anything else goes to `$unexpected`, asserted `[]` at `:342`. The open set is separately ratcheted by `assertLessThanOrEqual(OPEN_KEY_BUDGET=310, count($open))` at `:356`.

**The population** is derived at run time from `PRAGMA foreign_key_list` on an in-memory sqlite built by executing the shipped migrations (`foreignKeys()` `:826`, `migrateShippedMirror()` `:149`), grouped by constraint id (`:841-846`) because PRAGMA emits one row per *column*.

## 3. Table of deliberately-open FKs

Grouped by parent. **Bold** = additionally covered by a declared relation the gate cannot see (see §4).

| # | child.col → parent.col | category constant | file:line |
|---|---|---|---|
| 1 | `tf_todo_lists_title`**.account_id,todo_list_id** → `tf_todo_lists` | `PARENTS_WITHOUT_TL_PROVENANCE:224` | migration `2026_09_14_200050_create_tf_misc_tables.php:190-198` |
| 2 | `tf_todo_lists_list`**.account_id,todo_list_id** → `tf_todo_lists` | `:224` | same file |
| 3 | `tf_chats_access_hash`**.account_id,id** → `tf_chats` | `:219` | — |
| 4 | `tf_channel_participants`**.account_id,channel_id** → `tf_channels` | `:217` | — |
| 5 | `tf_channel_participants_peer`**.account_id,channel_id,user_id** → `tf_channel_participants` | `:217` | — |
| 6 | `tf_channel_participants_rank`**.a_id,channel_id,user_id** → `tf_channel_participants` | `:217` | — |
| 7 | `tf_channel_participants_subscription_until_date`**.a_id,channel_id,user_id** → `tf_channel_participants` | `:217` | — |
| 8 | `tf_channel_updates_dialog`**.account_id,channel_id,position** → `tf_channel_updates` | `:218` | — |
| 9 | `tf_channel_updates_pts`**.account_id,channel_id,position** → `tf_channel_updates` | `:218` | — |
| 10 | `tf_channel_updates_timeout`**.account_id,channel_id,position** → `tf_channel_updates` | `:218` | — |
| 11 | `tf_dialog_filters_title_entities`**.account_id,id** → `tf_dialog_filters_title` | `:220` | — |
| 12 | `tf_messages_reply_markup_rows`**.account_id,peer_type,peer_id,id** → `tf_messages_reply_markup` | `:221` | — |
| 13 | `tf_store_media`**.account_id,bucket** → `tf_store_buckets` | `:223` | — |
| 14 | `tf_store_objects`**.account_id,bucket** → `tf_store_buckets` | `:223` | — |
| 15 | `tf_update_differences_date**.**account_id,position** → `tf_update_differences` | `:226` | — |
| 16 | `tf_update_differences_pts**.**account_id,position** → `tf_update_differences` | `:226` | — |
| 17 | `tf_update_differences_seq**.**account_id,position** → `tf_update_differences` | `:226` | — |
| 18 | `tf_update_differences_state**.**account_id,position** → `tf_update_differences` | `:226` | — |
| 19 | `tf_update_routing_ack**.**account_id,seq,position** → `tf_update_routing` | `:227` | — |
| 20 | `tf_update_routing_date**.**account_id,seq,position** → `tf_update_routing` | `:227` | — |
| 21 | `tf_update_routing_seq_start**.**account_id,seq,position** → `tf_update_routing` | `:227` | — |
| 22 | `tf_updates_action**.**account_id,seq,position** → `tf_updates` | `:228` | — |
| 23 | `tf_updates_pts_count**.**account_id,seq,position** → `tf_updates_pts` | `:229` | — |
| 24 | `tf_updates_top_msg_id**.**account_id,seq,position** → `tf_updates` | `:228` | — |
| 25 | `telegram_accounts.app_id` → `telegram_apps` | `$vault:314` | — |
| 26–281 | 256 × `<any tf_* table>.account_id` → `telegram_accounts` | `$vault:314` | e.g. `2026_09_14_200030_create_tf_updates_tables.php:46,248,301` |

**Full live breakdown by parent** (measured, not from docblocks):

```
telegram_accounts                  256  [D-028 vault]
telegram_apps                        1  [D-028 vault]
tf_channel_participants              3  [no TL provenance]
tf_channel_updates                   3  [no TL provenance]
tf_channels                          1  [no TL provenance]
tf_chats                             1  [no TL provenance]
tf_dialog_filters_title              1  [no TL provenance]
tf_messages_reply_markup             1  [no TL provenance]
tf_store_buckets                     2  [no TL provenance]
tf_todo_lists                        2  [no TL provenance]
tf_update_differences                4  [no TL provenance]
tf_update_routing                    3  [no TL provenance]
tf_updates                          14  [no TL provenance]
tf_updates_pts                       1  [no TL provenance]
 TOTAL 293
```

Rows 4–24 and their siblings (36 keys total) all have **the same shape**; I truncated the sibling lists of `tf_updates_*` (14), `tf_update_differences_*` (4) etc. to one exemplar each. The complete 293-line list is reproducible with `/tmp/openfk/dump.php`.

## 4. Does a declared relation cover them? — **Yes, 36 of them. This is the headline.**

**The root cause is a gate scoping gap, not a missing relation.** The gate only scans two model directories (`MODEL_DIRECTORIES`, `:1176-1181`):

```php
private const MODEL_DIRECTORIES = [
    'MeRezaRezaei\\Teleframe\\Mirror\\Models\\' => '/src/Teleframe/Mirror/Models',
    'MeRezaRezaei\\Teleframe\\Laravel\\Models\\'  => '/src/Laravel/Models',
];
```

There is a **second, generated model set** — `src/Schema/Generated/Models/` (508 model classes in the wider set vs 254 in the gate's) — which **does** declare relations for these very FKs, keyed on a **single leg** of the composite FK. The gate never loads them, so 36 keys are filed as "deliberately open" that are in fact declared on both sides.

I re-ran the gate's **own** `reachability()` predicate over the wider relation index. Result: **36 of 293 flip to reachable; 257 (the D-028 vault) remain genuinely uncovered.**

The three requested, with exact signatures:

**(a) `tf_todo_lists_title.account_id,todo_list_id → tf_todo_lists`** — covered **from both sides**:
```php
// src/Schema/Generated/Models/TfTodoListsTitle.php:59-61
public function todoLists(): BelongsTo
{
    return $this->belongsTo(TfTodoLists::class, 'todo_list_id', 'todo_list_id');
}
```
```php
// src/Schema/Generated/Models/TfTodoLists.php:64-67
public function todoListsTitle(): HasMany
{
    return $this->hasMany(TfTodoListsTitle::class, 'todo_list_id', 'todo_list_id');
}
```
`TfTodoLists::todoListsList()` at `:58-61` does the same for `tf_todo_lists_list`.

**(b) `tf_chats_access_hash.account_id,id → tf_chats`** — **child side only**:
```php
// src/Schema/Generated/Models/TfChatsAccessHash.php:59
return $this->belongsTo(TlChat::class, 'id', 'id');
```
The parent `TlChat` declares no reverse `hasOne`/`hasMany` to `tf_chats_access_hash`. (Also: the gate's own `specification()` calls this one `"NO MODEL for tf_chats_access_hash"` at `:741-751`, because it can only see `Mirror/Models`. **That specification line is wrong** — `src/Schema/Generated/Models/TfChatsAccessHash.php:26` exists. Worth flagging to the parent separately.)

**(c) `tf_messages_reply_markup_rows.account_id,peer_type,peer_id,id → tf_messages_reply_markup`** — **child side only**:
```php
// src/Schema/Generated/Models/TfMessagesReplyMarkupRows.php
return $this->belongsTo(TfMessagesReplyMarkup::class, 'id', 'id');
```
`TfMessageReplyMarkup` (the `Mirror/Models` class the gate *can* see, `src/Teleframe/Mirror/Models/TfMessageReplyMarkup.php`) declares only `message(): BelongsTo → tf_messages` — no relation down to the rows table.

**The single most important structural fact:** every one of these generated relations is keyed on **one leg** of a **composite** FK (`todo_list_id`, `id`, `bucket`, `position`, `user_id`, `channel_id`), while the real PKs are composite:

```
tf_todo_lists      PK=[account_id, todo_list_id]   relation keys on: todo_list_id
tf_chats           PK=[account_id, id]             relation keys on: id
tf_updates         PK=[account_id, seq, position]  relation keys on: position
tf_store_buckets   PK=[account_id, bucket]         relation keys on: bucket
tf_messages_reply_markup  PK=[account_id, peer_type, peer_id, id]  keys on: id
```

The dropped `account_id` leg is delegated to the `AccountScoped` trait. **`src/Schema/Eloquent/AccountScope.php:17-22`:**
```php
public function apply(Builder $builder, Model $model): void
{
    $accountId = AccountContext::current();

    if ($accountId !== null) {
        $builder->where($model->qualifyColumn('account_id'), $accountId);
    }
}
```
**When no `AccountContext` is active the scope is a documented no-op — "returns all rows".** So outside an explicit account context these relations resolve to an arbitrary row *across all tenants*. `TfTodoLists` even sets `protected $primaryKey = 'todo_list_id'` (`TfTodoLists.php:39`) with a docblock asserting *"AccountScope guarantees that."* That guarantee is conditional, and the gate can never see it either way.

## 5. Recommended candidate for a behavioural traversal test

**`tf_todo_lists_title` → `tf_todo_lists`**, via the parent's `hasMany`.

| | |
|---|---|
| Parent model class | `MeRezaRezaei\Teleframe\Schema\Generated\Models\TfTodoLists` (`src/Schema/Generated/Models/TfTodoLists.php`) |
| Relation method | `public function todoListsTitle(): HasMany` — `TfTodoLists.php:64-67`, `return $this->hasMany(TfTodoListsTitle::class, 'todo_list_id', 'todo_list_id');` |
| Child model class | `MeRezaRezaei\Teleframe\Schema\Generated\Models\TfTodoListsTitle` (`TfTodoListsTitle.php:22`) |
| Child table | `tf_todo_lists_title` |
| Composite key columns | **`account_id`, `todo_list_id`** (both, on both sides) |
| Gate status | deliberately open — `PARENTS_WITHOUT_TL_PROVENANCE` (`:224`), parent `tf_todo_lists` |
| Inverse relation | `TfTodoListsTitle::todoLists(): BelongsTo` — `TfTodoListsTitle.php:59-61` |

**Why this one, with evidence:**

1. **It is the only candidate where the PARENT model declares the relation**, which is exactly what step 5 asks for. `TlUpdate`, `TlChat`, `TfStoreBuckets`, `TfMessagesReplyMarkup` declare no reverse `hasMany`/`hasOne` to their open children.
2. **Both sides are declared**, so a test can assert the round-trip in both directions and prove the gate's "open" label is simply a directory-scope artefact.
3. **Smallest possible fixture.** `tf_todo_lists` = 4 columns (2 NOT NULL), `tf_todo_lists_title` = 4 columns (4 NOT NULL). `tf_store_media` (55 cols) and `tf_messages_reply_markup_rows` (5 NOT NULL) are far heavier for no extra signal.
4. **The leak is directly observable.** Insert `tf_todo_lists` rows `(account_id=1, todo_list_id=7, …)` and `(account_id=2, todo_list_id=7, …)` — both legal, both satisfy the FK — then a `TfTodoListsTitle` on account 1. `todoListsTitle()` and `->todoLists()` must return the **account 1** row. With no `AccountContext` active they will return whichever row the engine picks first. That is a cross-tenant read, provable on real MySQL with 4 inserts and no mocking.
5. **MySQL-track precedent already exists for this exact table family:** `tests/MySql/TfTodoListsTitleTextIsNotNullOnMysqlTest.php` extends `MySqlTestCase` and already asserts FK survival on this table (`test_both_foreign_keys_survived_the_change`, `:113`), so the migration is proven to apply on `mysql:8.4` and the harness pattern is copied, not invented.

**Asserted behaviour:** the relation resolves **and** is account-isolated, i.e. `TfTodoListsTitle::forAccount(1)->first()->todoLists->account_id === 1` with a decoy `todo_list_id` present in account 2 — and, as a second assertion, that it **fails/leaks** when `AccountContext` is unset. Which of those two is the *current* correct expectation I could not determine without writing the test (see below); the test should pin whichever the codebase intends, but the second is almost certainly the real behaviour.

## 6. What I could not determine honestly

- **Whether the cross-account read is a known-accepted behaviour or a live defect.** `AccountScope`'s docblock states the no-context no-op as fact, not as a bug, and `TfTodoLists.php:34-38` asserts AccountScope "guarantees" the scoping — but the guarantee is conditional on `AccountContext::current()` being non-null. I did not trace every call site that establishes an `AccountContext`, and doing so needs a behavioural run. **The parent must decide the intended invariant before writing the assertion.**
- **MySQL was never connected.** `TELEFRAME_MYSQL` was not set; every number above is measured on in-memory **sqlite** built from the shipped `up()` methods. Column shapes should match, but nothing here is an engine-level proof.
- **Whether `src/Schema/Generated/Models/` is deliberately excluded from the gate.** I found no comment stating it is intentional. `MirrorRelationPlan.php` and `ModelGenerator.php:42` both discuss Eloquent's single-column-key limitation, so the *collapse* is intentional — but the gate's omission of the directory is, on the evidence I have, an **unrecorded scoping gap**. Whether widening `MODEL_DIRECTORIES` is wanted is a design decision I did not make and did not write down.
- **The gate's `specification()` output is stale for at least one key** (`tf_chats_access_hash` → "NO MODEL", when a generated model exists). `test_the_unreachable_keys_carry_an_actionable_specification()` (`:682`) still passes because the assertion only requires one of two shapes to match. I did not count how many more specification lines are affected.
- **Doctrine registration was skipped.** LAW11 asks every agent to append itself to `.brain/agent-registry.md` as its first action; this task's explicit "DO NOT modify ANY file" constraint takes precedence for a read-only research lane, so no registry row exists for this agent.

*Scratch scripts (all outside the repo, reproducible): `/tmp/openfk/{dump,rels,probe,wide,keys}.php`.*
