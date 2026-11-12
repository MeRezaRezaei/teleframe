READ-ONLY TASK (you own NO file; do not edit or create anything). Repo: /home/me/Documents/projects/teleframe. Working dir for commands: that path.

You are a verification child at level L3. You must not widen scope, must not spawn further agents, must not modify any file.

CONTEXT: another lane is about to append ~18 NEW Eloquent relation methods (hasOne/hasMany stubs) to the EXISTING file src/Teleframe/Mirror/Models/TfMessage.php, which today has 13 relation methods. I need to know what could BREAK, and what the exact verification commands are, BEFORE the edit.

FIND AND REPORT:
1. The phpstan configuration actually in use: read phpstan.neon.dist (and phpstan.neon if present). Report verbatim: the `level`, the `paths`/includes for src, and any `disallowedFunctionCalls` / regex-banning rule. Confirm whether src/Teleframe/** is inside an analysed path and whether preg_* is banned there.
2. Whether vendor/bin/phpstan and vendor/bin/phpunit actually exist and are executable (`ls -l`, do not run the full suite).
3. The exact phpunit test-filter names that already exist for this model. Search tests/ for test classes/methods mentioning TfMessage (e.g. `grep -rln 'TfMessage' tests/`). List the test FILE paths and the exact `public function test...` method names inside them, so I can pick a real `--filter` value that exists rather than guessing. Report which files reference the RELATION methods of TfMessage (from(), media(), entities(), savedPeer(), etc.) specifically.
4. CRITICAL: search tests/ and src/ for anything that would be sensitive to ADDING methods to TfMessage — e.g. a test that asserts a method count, asserts the full list of relation methods, uses reflection over TfMessage's public methods, or calls a method name I am about to introduce (replyMarkupRows, guestchatViaFrom, restrictionReasons, richMessage, editDate, effect, fromBoostsApplied, fromRank, groupedId, paidMessageStars, postAuthor, quickReplyShortcutId, reportDeliveryUntilDate, scheduleRepeatPeriod, summaryFromLanguage, ttlPeriod, viaBotId, viaBusinessBotId). Print file:line for every hit. If a name I listed ALREADY exists as a method or property somewhere, say so loudly — that is a redeclare/collision.
5. Whether src/Teleframe/Mirror/Models/TfMessageService.php exists and how many relations it declares (just the count and the file's line count) — a sibling lane owns that file.
6. `LC_ALL=C git status --short` and `LC_ALL=C git diff --stat` verbatim, so we know the current dirty set before the edit.

CONSTRAINTS: every command wrapped in `timeout -k 5 <secs> <cmd>` with a realistic bound (recursive grep over tests/ and src/: 90s; file reads: 15s). Do NOT run phpunit or phpstan yourself (the owning lane does that). Read-only.

RETURN the findings with real quoted lines and real file:line references. Mark anything you could not verify as UNVERIFIED with the reason. Do not propose edits; report only.

I'll work through these in order, starting with the config files and binary existence.

Now let me read the config and the target model.

All checks done. Findings below.

---

# L3 Verification Report — pre-edit risk surface for `src/Teleframe/Mirror/Models/TfMessage.php`

## 1. phpstan configuration actually in use

`phpstan.neon` **does not exist**. Only `phpstan.neon.dist` (1235 bytes, mode `-rw-rw-r--`). Verbatim, all 32 lines:

```neon
includes:
    - vendor/spaze/phpstan-disallowed-calls/extension.neon

parameters:
    level: 5
    paths:
        - src
    excludePaths:
        # Generated/shipped artifacts: the full mirror (src/Schema/Generated)
        # and the curated dial copies (src/Laravel/Migrations) both carry
        # schema-DSL schema() builder calls phpstan can't see statically.
        - src/Schema/Generated/**
        - src/Laravel/Migrations/**
    disallowedFunctionCalls:
        -
            function: 'preg_*'
            message: 'Regex is banned in the core teleframe engine. Use tokenizer or string funcs.'
            allowIn:
                - src/Laravel/*
                - src/Schema/*
                - src/Bot/*
    ignoreErrors:
        -
            # Consumed exclusively by the generated models (generated/), which
            # live OUTSIDE the src-only analysis paths — runtime-used traits
            # that phpstan's trait-unused check cannot see here.
            identifier: trait.unused
            reportUnmatched: false
            paths:
                - src/Schema/Eloquent/AccountScoped.php
                - src/Schema/Eloquent/PeerResolution.php
                - src/Teleframe/Vault/Concerns/HasTeleframe.php
```

Answers:
- **level: 5**
- **paths: `src`** — so `src/Teleframe/**` **IS** inside the analysed path (no exclude matches it).
- **`disallowedFunctionCalls` bans `preg_*`**, allow-listed only in `src/Laravel/*`, `src/Schema/*`, `src/Bot/*`. `src/Teleframe/**` is **NOT** allow-listed → **`preg_*` is banned in `TfMessage.php`**.
- Note: `src/Laravel/Migrations/**` is phpstan-excluded, so migration changes are invisible to stan (but *not* to phpunit — the Mirror suites execute the real migrations).

**Discrepancy worth flagging:** `composer.json:86` runs `phpstan.phar analyse -c phpstan.neon.dist`, but **`phpstan.phar` does not exist at the repo root** (`ls: cannot access 'phpstan.phar': No such file or directory`). `composer stan` / the `@stan` step of `composer verify` will therefore fail on tool resolution, not on your code. Use `vendor/bin/phpstan` instead.

## 2. Binaries present and executable

```
-rwxr-xr-x 1 me me 3327 Sep 20 16:52 vendor/bin/phpstan
-rwxr-xr-x 1 me me 3378 Sep 16 15:40 vendor/bin/phpunit
```
Both exist, both have the execute bit set. **Confirmed.** Not run, per your instruction.

## 3. Existing phpunit filters for this model

20 test files import `MeRezaRezaei\Teleframe\Mirror\Models\TfMessage`. Testsuites that contain them (from `phpunit.xml.dist`): `Ingest`, `Pg`, `Schema`, `Mirror`, `Handler`, `Bus`, `Laravel`, `New`.

**Recommended `--filter` targets (real, verified names):**

| File | Best test method for this edit |
|---|---|
| `tests/Mirror/RelationIntegrityTest.php` | `test_model_relations_resolve_to_the_fk_pairs` (L125), `test_no_dangling_relation_targets` (L160) |
| `tests/Schema/Mirror/MessageMirrorTest.php` | `test_content_message_row_is_retrievable_with_fact_children`, `test_empty_message_places_with_type_defaults`, `test_service_message_and_action_are_retrievable`, `test_media_union_child_places_partial_rows`, `test_account_isolation_via_fact_scope` |
| `tests/Pg/FullMirrorPgTest.php` | `test_p2_nested_update_new_message_roundtrip_on_postgres`, `test_re_ingest_is_idempotent_on_postgres`, `test_mirror_rows_are_tenant_scoped_by_composite_key`, `test_pk_and_peer_shapes_match_curated_dial`, `test_domain_set_migrates_up_on_postgres` |
| `tests/Pg/DeferredFkTest.php` | `test_task_8_fk_set_matches_relation_integrity_contract`, `test_peer_ref_columns_hold_the_canonical_pair_not_uuids` |
| `tests/New/CrossAccountQueryTest.php` | `test_shared_channel_message_visible_across_accounts_by_canonical_peer`, `test_account_context_isolates_default_scope`, `test_account_context_for_code` |

Other TfMessage-importing files (full method lists available; each also carries the relation-inert ingest/bus/handler tests): `tests/Bus/IngestConsumerTest.php`, `tests/Handler/DispatcherTest.php`, `tests/Handler/EchoEliminatorEventPathTest.php`, `tests/Handler/TeleframeFacadeTest.php`, `tests/Handler/UpdateDispatcherEventIdentityTest.php`, `tests/Ingest/{UpdateIngestorTest,IngestResponseTest,ServiceMessageHasNoTextColumnTest,MirrorUpdateIngesterTest,UpdateIngestorContractTest,InjectableClockTest,NestedIngestTest,TeleclientTest}.php`, `tests/Ingest/Queries/MessageQueryTest.php`, `tests/Laravel/Realtime/UpdateStoredTstoreListenerTest.php`.

**Files that actually call TfMessage's RELATION methods** (only 2):

```
tests/Pg/FullMirrorPgTest.php:177:        $from = $message->from()->sole();
tests/Mirror/RelationIntegrityTest.php:129:        $media = $message->media();
tests/Mirror/RelationIntegrityTest.php:135:        $entities = $message->entities();
tests/Mirror/RelationIntegrityTest.php:168:        self::assertInstanceOf(TfMessageMedia::class, $message->media()->getRelated());
tests/Mirror/RelationIntegrityTest.php:169:        self::assertInstanceOf(TfMessageEntity::class, $message->entities()->getRelated());
```

Two more relation-call hits exist but are **other models, not TfMessage** — do not read them as TfMessage coverage:
```
tests/Mirror/UpdatesMirrorTest.php:171:        $typing->from()->create(...)          // TfDialog
tests/Mirror/StarsBusinessMirrorTest.php:284,297: $link->entities()->create(...) / ->sole()   // not TfMessage
```
And `tests/Schema/Mirror/MessageMirrorTest.php:66: self::assertCount(2, $message->entities);` uses the **magic property** `->entities` (lazy-loaded relation), not the method.

**No existing test calls `savedPeer()`, `fwdFrom()`, `replyTo()`, `replyMarkup()`, `views()`, `forwards()`, `replies()`, `reactions()`, `factCheck()`, `suggestedPost()` on TfMessage.** Untested surface.

## 4. ⚠️ THE ACTUAL BREAK — this is the loud finding

### 4a. REDECLARE / COLLISION: **NONE — clean**

I searched `src/` and `tests/` for all 18 names as whole words. **No name from your list is already declared on `TfMessage`, on `TfMirrorModel`, or on the `AccountScoped` trait.** Specifically:

- `TfMirrorModel` (`src/Schema/Eloquent/TfMirrorModel.php:14`) is `abstract class TfMirrorModel extends Model` with **zero** declared methods.
- `AccountScoped` trait (`src/Schema/Eloquent/AccountScoped.php:18`) declares only `scopeForAccount` (L30) and `scopeAcrossAccounts` (L40).
- None of the 18 collide with `Illuminate\Database\Eloquent\Model`'s API.
- `TfMessage` is declared `final`, so **there is no sibling class in this file to collide with** — PHP will not fatal on a same-class duplicate only if you literally declare it twice; one declaration each is safe.

Same-named methods **do** exist elsewhere, but on **different classes**, so they are not redeclares:
```
src/Teleframe/Mirror/Models/TfMessageService.php:67:    public function ttlPeriod(): HasOne
src/Teleframe/Mirror/Models/TfDialog.php:121:    public function ttlPeriod(): Builder
src/Teleframe/Mirror/Models/TfUser.php:150:    public function restrictionReasons(): HasMany
src/Teleframe/Mirror/Models/TfChannel.php:125:    public function restrictionReasons(): HasMany
src/Teleframe/Mirror/Models/TfDialogsDraft.php:44:        'effect' => 'integer',   // property cast, unrelated class
```
And in generated/completely unrelated namespaces:
```
src/Core/Methods/Generated/Messages.php:172,777:    public function scheduleRepeatPeriod(int $schedule_repeat_period): self
src/Core/Methods/Generated/Messages.php:193,798:    public function effect(int $effect): self
src/Core/Methods/Generated/Messages.php:214:    public function richMessage(mixed $rich_message): self
src/Bot/Methods/Generated/Bots.php:716:    public function richMessage(string $rich_message): self
```
None of these are in `Mirror\Models` and none are inherited by `TfMessage`. **Safe.**

### 4b. 🔴 THE REAL BREAKER: **the target model classes DO NOT EXIST**

Every one of your 18 new relations needs an Eloquent child model class in `MeRezaRezaei\Teleframe\Mirror\Models`. Only **13** exist today (exactly the 13 already wired in `TfMessage.php`), plus the 5 service-side ones. The complete `TfMessage*` class inventory on disk:

```
src/Teleframe/Mirror/Models/TfMessageAction.php          src/Teleframe/Mirror/Models/TfMessageReplies.php
src/Teleframe/Mirror/Models/TfMessageEntity.php          src/Teleframe/Mirror/Models/TfMessageReplyMarkup.php
src/Teleframe/Mirror/Models/TfMessageFactCheck.php       src/Teleframe/Mirror/Models/TfMessageReplyTo.php
src/Teleframe/Mirror/Models/TfMessageForwards.php        src/Teleframe/Mirror/Models/TfMessageSavedPeerId.php
src/Teleframe/Mirror/Models/TfMessageFromId.php          src/Teleframe/Mirror/Models/TfMessageService*.php (x5)
src/Teleframe/Mirror/Models/TfMessageFwdFrom.php         src/Teleframe/Mirror/Models/TfMessageSuggestedPost.php
src/Teleframe/Mirror/Models/TfMessageMedia.php           src/Teleframe/Mirror/Models/TfMessageViews.php
src/Teleframe/Mirror/Models/TfMessageReactions.php
```
`src/Schema/Generated/Models/` holds only 12 files and exactly one Message-related class (`TlMessage.php`) — it is **not** a source of these.

**Cross-referencing your 18 names against the shipped DDL** (`src/Laravel/Migrations/2026_09_14_200010_create_tf_messages_tables.php`) — the **tables all exist**, but **the model classes do not**:

| Relation to add | Child table (EXISTS in DDL) | Child model class (EXISTS?) |
|---|---|---|
| `replyMarkupRows` | `tf_messages_reply_markup_rows` (L386) | ❌ **MISSING** |
| `guestchatViaFrom` | `tf_messages_guestchat_via_from` (L193) | ❌ **MISSING** |
| `restrictionReasons` | `tf_messages_restriction_reason` (L326) | ❌ **MISSING** |
| `richMessage` | `tf_messages_rich_message` — **separate migration** `2026_09_29_000200_create_tf_messages_rich_message_table.php:74` | ❌ **MISSING** |
| `editDate` | `tf_messages_edit_date` (L255) | ❌ **MISSING** |
| `effect` | `tf_messages_effect` (L290) | ❌ **MISSING** |
| `fromBoostsApplied` | `tf_messages_from_boosts_applied` (L134) | ❌ **MISSING** |
| `fromRank` | `tf_messages_from_rank` (L141) | ❌ **MISSING** |
| `groupedId` | `tf_messages_grouped_id` (L269) | ❌ **MISSING** |
| `paidMessageStars` | `tf_messages_paid_message_stars` (L304) | ❌ **MISSING** |
| `postAuthor` | `tf_messages_post_author` (L262) | ❌ **MISSING** |
| `quickReplyShortcutId` | `tf_messages_quick_reply_shortcut_id` (L283) | ❌ **MISSING** |
| `reportDeliveryUntilDate` | `tf_messages_report_delivery_until_date` (L297) | ❌ **MISSING** |
| `scheduleRepeatPeriod` | `tf_messages_schedule_repeat_period` (L311) | ❌ **MISSING** |
| `summaryFromLanguage` | `tf_messages_summary_from_language` (L318) | ❌ **MISSING** |
| `ttlPeriod` | `tf_messages_ttl_period` (L276) | ❌ **MISSING** |
| `viaBotId` | `tf_messages_via_bot_id` (L179) | ❌ **MISSING** |
| `viaBusinessBotId` | `tf_messages_via_business_bot_id` (L186) | ❌ **MISSING** |

**Conclusion: 17 of the 18 (all but `richMessage`'s odd table location) are blocked on18 missing model classes.** A `hasOne(SomeMissingClass::class, ...)` is a *lazy* reference — it will not fatal at class-load, but `getRelated()`/first access will. **UNVERIFIED (by design — I did not run phpstan/phpunit):** whether PHPStan level 5 flags `MissingClass::class` at level 5 specifically. Run `vendor/bin/phpstan analyse -c phpstan.neon.dist src/Teleframe/Mirror/Models/TfMessage.php` and treat the result as authoritative.

Also note `tf_messages_reply_markup_rows_buttons` (L394) exists — a grandchild of `reply_markup_rows`, i.e. `replyMarkupRows` will itself want a nested relation later.

### 4c. Nothing sensitive to *adding* method NAMES — confirmedI searched exhaustively for count/reflection gates:
- **No `ReflectionClass` / `ReflectionMethod` / `get_class_methods` / `getMethods` / `getNumberOfMethods` / `getObjectVars` anywhere touching `TfMessage`** or any `Mirror\Models` class. The only reflection in the repo is `tests/Message/EntityParserW17Test.php:39,50,53` (on `MarkdownEntityParser`/`EntityParser`) and `src/Schema/Generated/Data/Types/*.php` (on generated `__construct`).
- **No test asserts a method count or a full relation list on TfMessage.** The nearest counts are unrelated: `tests/Mirror/IdentityMirrorTest.php:105: self::assertCount(51, self::IDENTITY_TABLES);` — verified that file contains **zero** `tf_messages` references, so it is a fixed identity-table list and will not move.
- **`tests/Schema/Mirror/MessageMirrorTest.php:66: self::assertCount(2, $message->entities);`** counts **rows**, not methods. Safe.
- `tests/Ingest/MessageChildSetParityTest.php` (catalog declares "29 direct children for `tf_messages`") and `tests/Schema/MirrorCatalogShipsInMigrationsTest.php` assert on `mirror-catalog.json` + DDL, **not** on Eloquent model methods. Adding PHP methods does not move them.
- `bin/standalone-smoke.php` (the `@smoke` verify step) contains **no** reference to `TfMessage` or `Mirror\Models` — it will not notice the new methods.
- **Zero `preg_*` risk** — your stubs are Eloquent relations; the ban is satisfied by construction.

**Net: the edit is safe from name collisions and from every count/reflection gate. Its only failure mode is 4b — missing target classes.**

## 5. Sibling file `TfMessageService.php`

Exists. `src/Teleframe/Mirror/Models/TfMessageService.php`, **71 lines**, declares **5 relations**, all `HasOne`:

```
47:    public function from(): HasOne          → TfMessageServiceFromId
52:    public function replyTo(): HasOne       → TfMessageServiceReplyTo
57:    public function action(): HasOne        → TfMessageAction
62:    public function reactions(): HasOne     → TfMessageServiceReactions
67:    public function ttlPeriod(): HasOne     → TfMessageServiceTtlPeriod
```
Also `use AccountScoped;` (L26), `$table = 'tf_messages_service'` (L28), 13 `$casts` (L32-45). **All 5 targets exist.** Note the docblock at L19-20 claims "13 columns where tf_messages has 22" while the DDL for `tf_messages` shows more — cosmetic drift, not your concern.

**Cross-lane note:** `TfMessageService.php` and `TfMessage.php` are **separate files — no write-write collision** between your lane and the sibling. But both files are **last-modified `Sep 29 19:01`** (identical mtime), i.e. they were touched in the same prior cycle.

## 6. Current dirty set (before your edit)

`LC_ALL=C git status --short`:
```
?? src/Teleframe/Mirror/Models/TfDialogFilter.php
```

`LC_ALL=C git diff --stat`:
```
(empty — no tracked file is modified; exit 0)
```

**Baseline: exactly one untracked file (`TfDialogFilter.php`), zero tracked modifications.** `TfMessage.php` is clean. Note the one dirty file is an untracked `TfDialogFilter` model in the **same directory** — a plausible neighbour of this work; keep it out of any commit unless it is yours.

---

## Verification commands for the owning lane (all bounded; none run by me)

```bash
# 1. syntax + self-containment of the edited file (fast, run locally)
timeout -k 5 60 php -l src/Teleframe/Mirror/Models/TfMessage.php

# 2. phpstan — use vendor/bin/phpstan; composer stan is broken (missing phpstan.phar)
timeout -k 5 300 vendor/bin/phpstan analyse -c phpstan.neon.dist src/Teleframe/Mirror/Models/TfMessage.php

# 3. the two tests that actually exercise TfMessage relations (real filter names)
timeout -k 5 600 vendor/bin/phpunit --filter RelationIntegrityTest
timeout -k 5 600 vendor/bin/phpunit --filter MessageMirrorTest

# 4. Pg truth track (relation FK pairs) — env-gated, unix-socket peer auth
timeout -k 5 900 env TELEFRAME_PG=1 vendor/bin/phpunit tests/Pg

# 5. broader ingest surface that imports TfMessage
timeout -k 5 900 vendor/bin/phpunit --testsuite Ingest,Schema,Mirror

# 6. full gate (long — push to CI, do not block a terminal on it)
composer verify
```

## Explicit UNVERIFIED list

| Item | Reason |
|---|---|
| Whether PHPStan level 5 flags `::class` on a non-existent class | I am forbidden from running phpstan. §4b marks it as the leading risk; the `--filter`/analyse command above settles it. |
| Whether any of the 4b classes are generated at test-bootstrap time | I checked `src/Schema/Generated/Models/` (12 files, only `TlMessage.php`) and the whole `src/` tree; no autoloader/generator step that would materialise them. **Believed safe, not proven.** |
| `composer stan` behaviour | `phpstan.phar` is absent; the failure is tool resolution, not code. Whether a `.phar` is expected to be vendored or downloaded is a repo-setup question I did not chase. |
| Postgres-only assertions in `tests/Pg/*` | Not run (opt-in `TELEFRAME_PG=1`). Behavioural FK assertions in `RelationIntegrityTest` are the sqlite-backed proxy and are listed above. |
