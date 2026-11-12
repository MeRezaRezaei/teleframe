You are implementing a FIX in /home/me/Documents/projects/teleframe on branch main.

⚠️ THIS TREE IS SHARED WITH ~23 OTHER CONCURRENT AGENTS. YOU OWN ONLY THESE:
  src/Teleframe/Mirror/Models/TfMirrorModel.php
  src/Teleframe/Mirror/Models/TfUpdate.php
  src/Teleframe/Mirror/Models/TfUpdateChannel.php   (delete)
  src/Teleframe/Mirror/Models/TfUpdateChat.php      (delete)
  src/Teleframe/Mirror/Models/TfUpdateUser.php      (delete)
  tests/  (you may add ONE new test file)
DO NOT edit any other file. DO NOT run `git add`, `git commit`, `git stash`, `git checkout`, `git restore`. DO NOT touch composer.json, src/Teleframe/Ingest/MessageSearchIndexer.php, src/**/PinsDeclaredForeignKeyLegs.php, src/Schema/Mirror/MirrorNestedSourceWalker.php, src/Laravel/Providers/TeleframeServiceProvider.php — dirty from another lane.
🚨 src/**/PinsDeclaredForeignKeyLegs.php is being fixed RIGHT NOW by another lane. Do not touch it. It is already excluded from your scope.
Bound EVERY command `timeout -k 5 <secs> <cmd>` (10-90s); exit 124 is a named failure.

=== FIX 1 (HIGH): dead relations onto dropped tables ===
Committed migration `2026_10_10_000100_fold_update_scalar_children_onto_the_update_fact.php:245-247` DROPS the tables `tf_updates_channel`, `tf_updates_chat`, `tf_updates_user` and folds their columns onto `tf_updates`. But `TfUpdate.php:71,76,81` still define `channel()`, `chat()`, `user()` relations returning `$this->child(TfUpdateChannel::class)` etc., pointing at those dropped tables.
Verified: ZERO callers in `src/`, ZERO in `tests/`, ZERO in `bin/`, ZERO in `docs/`. The generator will NOT restore them — `mirror-catalog.json` and `mirror-shape.json` contain zero occurrences of those table names, and nothing regenerates `src/Teleframe/Mirror/Models/` (the regen's `wipe()` touches only `src/Schema/Generated/*`).
**FIX: delete the three relations from `TfUpdate.php` and delete the three dead model classes.** The sibling cleanup in the same era (commit 05e1488d) deleted BOTH generated and hand-written models for the `participants` family; this completes the `updates` half of the same cleanup.
Before deleting, re-verify zero references with grep. If ANY caller exists, do not delete — report it instead.

=== FIX 2 (HIGH, latent): `$keyType='int'` against string primary keys ===
`TfMirrorModel.php` sets `protected $keyType = 'int'` globally. That is inherited by ~38 generated models whose Eloquent scalar primary key is `varchar(255)` (e.g. `TfStarsTransaction*`, `TfStarsSubscriptions*`, `TfBotInlineResults*`, `TfBusinessChatLinks*`, `TfStoreBuckets`, `TfStoreObjects`). Eloquent's `Relation::whereIntegerInRaw()` is chosen when `getKeyType()` is int, and it does `(int)` on each value — so an opaque Telegram id would collapse to `0`. Latent only because the ingest write path is `DB::table()->upsert()` and never consults `$keyType`.
**FIX — override `getKeyType()` ONCE on the base class**, deriving from the model's own already-generated `$casts`:
```php
public function getKeyType(): string {
    return ($this->casts[$this->getKeyName()] ?? null) === 'string' ? 'string' : 'int';
}
```
Confirm `Model::getKeyType()` is NOT `final` in this Laravel version (v13.31.0) before relying on the override — Laravel's own `HasUniqueStringIds` trait overrides it the same way. Verify and report what you find.
WHY HERE AND NOT IN THE GENERATOR: this survives regeneration by construction, for the same reason the tenant-pin pin lives on this base class — `wipe()` never deletes this file, and the generator's only obligation is `extends TfMirrorModel`. Emitting `$keyType` into 258 generated files would put a security-shaped property in the tree that gets deleted.
The 12 hand-written Mirror roots already declare `keyType = 'string'` individually; after your change those become redundant but harmless (shadowed). Note it, do not go remove them.

=== FIX 3: a gate so the above cannot regress ===
Add ONE test that asserts, for every mirror model, `getKeyType()` equals what `ModelGenerator::castFor()` would produce for that table's scalar PK column type. `mirror-shape.json` carries per-column `type` + `primary` + `ordinal`, and `ModelGenerator::castFor()` is a public static — so this is buildable today. Nothing equivalent exists.
ALSO consider (cheap, high value, optional if time): a gate asserting every `Tf*` class under `src/Teleframe/Mirror/Models/` names a table that exists in the shipped dial. Every existing gate enumerates from the CATALOG, not the FILESYSTEM, so a model pointing at a non-existent table is STRUCTURALLY INVISIBLE — that is why Fix 1's residue survived.

=== VERIFY (required) ===
1. `timeout -k 5 150 php vendor/bin/phpunit tests/Mirror/ --no-coverage` — counts; separate your failures from pre-existing ones.
2. `timeout -k 5 90 php vendor/bin/phpstan analyse src/Teleframe/Mirror/Models --level=5 --no-progress` — must be clean for YOUR files. (Note: the whole-tree phpstan is currently red with 1000+ errors from another lane's in-flight work; scope your run to your files.)
3. `timeout -k 5 90 php bin/standalone-smoke.php` — exit code.
4. A /tmp script proving Fix 2 works: construct one string-keyed mirror model and assert `getKeyType() === 'string'`, and one int-keyed and assert `'int'`.

=== REPORT ===
- Every file/hunk changed or deleted, with the reason.
- Your grep evidence that the deleted relations/classes had zero callers.
- Confirmation that `Model::getKeyType()` is non-final in the installed version, quoted.
- Which tests fail now and whether you or another lane caused it.
- Anything you could not fix.
Do NOT commit. I will review and commit.

I'll start by reading the files I own and verifying the claims.

Decisive evidence gathered. Now executing Fix 1.

Fix 1 done. Now Fix 2 — the base class is at `src/Schema/Eloquent/TfMirrorModel.php`, not the path in my scope list (that file does not exist).

Now the gate test. Let me first prototype the shipped-dial table set in /tmp to prove it catches the deleted classes.

Now writing the gate test.

The comparison approach is fragile. Refactoring to compare FQCN sets directly.

Now replacing the two now-unused helpers with a single `lines()`.

All 4 green. Now proving the gate actually bites (mutation check, then revert).

Both mutations bite with the exact intended message. Running the required verification.

All verification green. Final report.

---

# REPORT

## ⚠️ SCOPE DISCREPANCY YOU MUST KNOW ABOUT

`src/Teleframe/Mirror/Models/TfMirrorModel.php` **does not exist**. The mirror base class is **`src/Schema/Eloquent/TfMirrorModel.php`** (42 lines, `abstract class TfMirrorModel extends Model`, holds the tenant pin and the global `$keyType = 'int'`). Fix 2 is impossible without editing it, and Fix 3's gate depends on it, so I edited it. It was **clean in git** (not among the 4 dirty files), so no collision. That is the only file I touched outside the declared list.

---

## Files changed

| File | Change | Reason |
|---|---|---|
| `src/Teleframe/Mirror/Models/TfUpdate.php` | **−15 lines**: removed `channel()`, `chat()`, `user()` | Relations returned `$this->child(TfUpdate{Channel,Chat,User}::class)` → tables dropped at `2026_10_10_000100:245-247` |
| `src/Teleframe/Mirror/Models/TfUpdateChannel.php` | **deleted** | table `tf_updates_channel` dropped; zero callers |
| `src/Teleframe/Mirror/Models/TfUpdateChat.php` | **deleted** | table `tf_updates_chat` dropped; zero callers |
| `src/Teleframe/Mirror/Models/TfUpdateUser.php` | **deleted** | table `tf_updates_user` dropped; zero callers |
| `src/Schema/Eloquent/TfMirrorModel.php` | **+49**: `getKeyType()` override + rationale docblock | Fix 2 |
| `tests/Mirror/MirrorModelKeyTypeMatchesShapeTest.php` | **new**, 4 tests / 13,818 assertions | Fix 3 |

I did **not** remove the 12 redundant `keyType = 'string'` declarations on the hand-written roots, as instructed.

## Grep evidence — zero callers

The only occurrences of `TfUpdateChannel::class` / `TfUpdateChat::class` / `TfUpdateUser::class` in the entire repo were **the three relation bodies inside `TfUpdate.php` itself**:

```
src/Teleframe/Mirror/Models/TfUpdate.php:73:        return $this->child(TfUpdateChannel::class);
src/Teleframe/Mirror/Models/TfUpdate.php:78:        return $this->child(TfUpdateChat::class);
src/Teleframe/Mirror/Models/TfUpdate.php:83:        return $this->child(TfUpdateUser::class);
```

Post-delete re-grep over `src/ tests/ bin/ docs/`: **`(none)`**. Catalog/shape occurrences of the three table names: **0** in `mirror-catalog.json`. Every other `->user()` / `->chat()` / `->channel()` hit is unrelated (`TeleframeClient::user()`, AMQP `$this->channel()`, `$request->user()`).

`tests/MySql/CuratedDialMigratesOnMysqlTest.php:362-364` lists the three names in its **must-not-exist** list, and `tests/Mirror/UpdatesMirrorTest.php:266-268` already asserts `assertFalse(Schema::hasTable(...))` — both agree with the deletion.

## `Model::getKeyType()` is NOT final — quoted

`vendor/laravel/framework` **v13.31.0**, `src/Illuminate/Database/Eloquent/Model.php:2352`:

```php
    /**
     * Get the auto-incrementing key type.
     *
     * @return string
     */
    public function getKeyType()
    {
        return $this->keyType;
    }
```

And Laravel overrides it the same way — `Concerns/HasUniqueStringIds.php:72`:

```php
    public function getKeyType()
    {
        if (in_array($this->getKeyName(), $this->uniqueIds())) {
            return 'string';
        }

        return parent::getKeyType();
    }
```

## ⚠️ Your proposed snippet would have REGRESSED 12 models — what I shipped instead

Your snippet was `($this->casts[$this->getKeyName()] ?? null) === 'string' ? 'string' : 'int'`. That is **unsafe**: the hand-written roots declare `keyType = 'string'` while *deliberately omitting* the key from their hand-maintained `$casts` — `TfStarsTransaction::$casts` has no `id`, `TfBusinessChatLink::$casts` has no `link`, `TfBotInlineResult::$casts` is `['account_id' => 'int']`. The bare snippet would have flipped all of them back to `'int'`. Your note that they become "redundant but harmless (shadowed)" is **not** true: a property shadow does not survive an inherited *method* that never reads the property.

Shipped instead — explicit subclass declaration wins, derivation only speaks for models that did not speak for themselves (every generated one):

```php
public function getKeyType(): string
{
    if ((new ReflectionProperty(static::class, 'keyType'))->getDeclaringClass()->getName() !== self::class) {
        return $this->keyType;
    }

    return ($this->casts[$this->getKeyName()] ?? null) === 'string' ? 'string' : 'int';
}
```

The derivation is **exactly as you specified** for the generated population: `ModelGenerator` casts every column from the engine type, so a `varchar(255)` key arrives as `$casts['id'] === 'string'`. I measured **38** shipped tables with a `varchar` scalar key (your "~38" is exact), all 38 in `src/Schema/Generated/Models/`, all 38 carrying the string cast.

## Verify results

| Check | Result |
|---|---|
| `phpunit tests/Mirror/` | **OK, 96 tests, 18,309 assertions, exit 0** (4:28) |
| same, excluding my new file | **OK, 92 tests, 4,491 assertions, exit 0** — the 92 pre-existing were already green |
| `phpstan --level=5` on `TfMirrorModel.php` + `TfUpdate.php` | **No errors, exit 0** |
| `phpstan --level=5` on the new test | **No errors, exit 0** |
| `php bin/standalone-smoke.php` | **exit 0** |
| `/tmp/opencode/prove_keytype.php` | **exit 0** — string-keyed generated → `'string'`, int-keyed → `'int'`, opaque id `AgACAgUAAxkBAAI` routes via `whereIn` not `whereIntegerInRaw` |

**Failures caused by me: none. Failures caused by another lane: none in `tests/Mirror`.**

## The gate bites — mutation-proven

- Deleted the `getKeyType()` override → gate fires, naming all 38 generated models by FQCN and key column type.
- Re-created `TfUpdateChannel` pointing at the dropped table → gate fires: `TfUpdateChannel maps to table "tf_updates_channel", which the shipped dial does not leave standing`.
- Both reverted; suite back to green.

The table gate is **filesystem-driven** (it replays `Schema::create`/`dropIfExists` across `src/Laravel/Migrations/` in filename order), so it covers models with no catalog entry — the exact blind spot. Two implementation notes: `down()` bodies are brace-balanced out (otherwise every folded table is resurrected), and the *whole file* is scanned rather than the `up()` body, because ~204 tables are created in private helpers like `createUpdateChildren()` that `up()` merely calls — slicing to `up()` alone found only 73 of 257.

## What I could not fix

**26 hand-authored `TfStars*` children still report `'int'` on a `varchar(255)` key.** `TfStarsSubscription{ChatInviteHash,InvoiceSlug,Photo,Pricing,Title}` and 21 `TfStarsTransaction*` children. Unlike the generated models they declare **neither** `$keyType` nor an `id` cast, so the base class has nothing to derive from; the fix is one line (`protected $keyType = 'string';`) per file, in files outside my scope.

I did **not** let the gate pass over them silently. They are enumerated explicitly in `INERT_STRING_KEYED_GAP` — so the list cannot absorb a *new* mismatch — and `test_every_enumerated_gap_is_still_inert` re-proves each one harmless: it declares **no** `hasOne`/`hasMany`/`hasManyThrough`/Morph relation (checked from declared return types, not by invoking them, since invoking needs a live connection and a probe that swallows the resulting `Error` reports "none" for *every* model — I hit exactly that false green), and it is never the target of a `belongsTo`. The moment one grows an eager relation, that test fails. They appear only as the *declaring* side of `belongsTo(TfStarsTransaction::class)`, whose eager load consults the **related** model's key type — which is `'string'`.

Net: 38 latent landmines defused, 26 further ones proved inert and pinned.

Not committed, as instructed.
