You are lane `GEN-USAGE`, **child level L2** of L1 lane `ELOC-TENANT` in the PHP repo `/home/me/Documents/projects/teleframe`. You own ONE narrow read-only measurement task. You must NOT edit any file. You must NOT run the full test suite, `teleframe:regenerate`, `migrate:fresh`, `teleframe:daemon`, or contact Telegram. Never read `.env`, never print a session value / access_hash / DB password.

## GOAL
Establish, by measurement, two facts about the GENERATED model layer in `src/Schema/Generated/Models/` (265 files, 422 relation methods) that determine whether a security fix there is even reachable in production:

**FACT 1 — is anything in `src/` (production code) actually CALLING these generated relations?** The hand-written mirror layer's tenant-pin trait documents that "measured: no `->with(` / `->load(` / `whereHas()` over a mirror relation anywhere in `src/`", which is WHY that fix could be applied on the lazy path only. You must establish the equivalent for the GENERATED layer, independently, with commands. Report:
   - every `->with(` / `->withCount(` / `->load(` / `->loadMissing(` / `whereHas(` / `has(` / `orWhereHas(` call site in `src/` that names a class from `MeRezaRezaei\Teleframe\Schema\Generated\Models` or a variable/model that could be one of them;
   - if none, say so explicitly and state which search terms you used (a negative result needs its search terms printed, otherwise it is unfalsifiable).

**FACT 2 — the base-class distribution.** For all 265 generated model files, count how many `extend TfMirrorModel`, how many `extend TlAnchorModel`, and confirm they are the ONLY two base classes used (no third, no hand-written intermediate base). Also confirm which of the 265 are the `Tl*` anchors. Report with the command. This matters because a fix placed on a shared base class reaches the layer only if those are the only bases.

## ADDITIONAL MEASUREMENTS (cheap, same commands)
- **FACT 3** — the relation-kind split of the 422 methods: how many declare return type `HasOne`, `HasMany`, `BelongsTo` (and any other relation return type present, e.g. `MorphTo`, `HasManyThrough`, `BelongsToMany`, `HasOneThrough`). Count with one command and print it.
- **FACT 4** — how many of the 422 bodies are `return $this->belongsTo(...)` vs `return $this->hasMany(...)` vs `return $this->hasOne(...)`, and how many use a key string that is a COMMA-SEPARATED list (a composite key passed as one string). The generator docblock claims "the INVERSE side passes the FULL composite column arrays" while `relationsFor()` actually calls `self::tenantPair()` which returns a SINGLE pair — determine empirically what the emitted code actually contains, since the docblock and the code may disagree. Quote one real emitted method body verbatim as evidence.
- **FACT 5** — does any generated model file contain the literal string `account_id` inside a relation method body or inside a `hasMany(`/`belongsTo(`/`where(` call? Report the count. This tells us whether the tenant leg is pinned ANYWHERE in the emitted layer today.

## HARD RULES
- **Every number, with the exact command.** Never transcribe a number from a docblock, a plan, another lane, or this prompt (the prompt cites 265/422 — re-measure both yourself and say so if they differ).
- **Zero regex inside `src/`** — that rule applies to source edits, not to your throwaway measurement, but if you write any script put it OUTSIDE the repo, e.g. under `/tmp/codeg-acp/1887-7e682277/opencode/`. Do not add files to the repo working tree.
- Every shell command carries a real timeout: `timeout -k 5 <secs> <cmd>`, sized to that command's real expected duration. Exit 124 is a NAMED failure you report.
- Never poll a log waiting for a run.

## CONTRAINTS ON YOUR OUTPUT
- Facts and numbers only. No proposals, no fixes, no code edits.
- If a measurement is impossible, say "NOT MEASURED" and why. An honest gap beats a plausible number.
- End with one line: "generated relations reachable from production `src/` code: YES or NO — because …".

I'll start by measuring the actual state of the generated models directory.

265 files confirmed. Now base-class distribution:

Zero matches — let me check the actual file format before drawing conclusions.

The `final ` keyword broke my `^class` anchor. Redoing:

FACT 2 resolved: exactly 265 declarations, 254 + 11 = 265. Now the anchor names and the relation counts:

422 confirmed, and only two return types. Now FACT 4 — the bodies:

FACT 5 needs disambiguation — `account_id` appears as a column far more often than as a relation. Let me look at real bodies:

The docblock/code disagreement is confirmed. Now the composite-key question and a strict account_id context split:

One line of `account_id` is neither docblock nor casts — let me identify it, then move to FACT 1:

Only 26 hits in all of `src/`. Let me examine every one:

Let me resolve the only two plausible real call sites, and run robustness sweeps to be sure nothing was missed:

Both `->with('app')` sites are on the hand-written `TelegramAccount`, not a generated model. But one production file outside `src/Schema/` imports generated models — checking it:

Now let me check the two runtime-relevant importers and one anomaly I noticed (`TlStoryFactory` has no `TlStory` anchor):

`TfChildModel` exists in the shared Eloquent dir — I must confirm it is NOT a third base used by the 265:

Final verification — the comment/code split, and an independent recount of 422:

One last check — the generator's own docblock claim, to state the disagreement precisely:

Let me confirm the emission path for the `hasMany` side:

All measurements complete. Every number below comes from the command printed above it.

## Prompt cross-check

Both cited figures reproduce. Neither differs.

| Claim | Cited | Measured | Command |
|---|---|---|---|
| model files | 265 | **265** | `find src/Schema/Generated/Models -name '*.php' -type f \| wc -l` |
| relation methods | 422 | **422** | `grep -rh 'public function [a-zA-Z0-9_]*(): *[A-Z]' src/Schema/Generated/Models/ \| wc -l` |

422 confirmed by a second, independent method: `grep -rho 'return \$this->' src/Schema/Generated/Models/ | wc -l` → **422**. Also `grep -rh 'public function '` → 422, i.e. *every* public method in the layer is a relation. 0 non-`.php` files in the dir.

## FACT 1 — is production `src/` calling these relations? **NO.**

Whole-`src/` sweep, one command, all 15 traversal terms:

```
for t in with withCount withTrashed withWhereHas load loadMissing loadCount \
         loadAggregate whereHas orWhereHas doesntHave whereDoesntHave hasAny \
         whereRelation withMorph loadMorph; do
  printf '%-18s %s\n' "\->$t(" "$(grep -rhoF -- "->$t(" src/ | wc -l)"; done
```

Result — **non-zero on exactly two terms**:

| term | occurrences |
|---|---|
| `->with(` | 4 |
| `->load(` | 1 |
| all other 13 terms | **0** |

Of the 5 total occurrences, **3 are comments** and **2 are code**:

```
grep -rnF -- '->with(' src/ | grep -cE ':[0-9]+:\s*(\*|//|/\*)'    →  2
grep -rnF -- '->with(' src/ | grep -vE ':[0-9]+:\s*(\*|//|/\*)'
  src/Laravel/Http/Controllers/Dashboard/TgController.php:121:      ->with('app')
  src/Laravel/Http/Controllers/Dashboard/AccountsController.php:21:  ->with('app')
grep -rnF -- '->load(' src/                                          →  1 (docblock only)
```

The 3 comments are `src/Teleframe/Notify/PendingNotify.php:10`, and `src/Teleframe/Mirror/Models/PinsDeclaredForeignKeyLegs.php:137` (twice — the mirror-layer claim itself).

Both real call sites are on the **hand-written vault model**, not a generated one — `AccountsController` imports `MeRezaRezaei\Teleframe\Vault\TelegramAccount`, and both chain off `$this->scopedAccounts($request)` with `map(fn (TelegramAccount $account) …)`. Both eager-load the relation `'app'` (a BelongsTo on the host app), never a `tf_*`/`tl_*` relation.

Robustness sweeps, all negative: `grep -rn 'with(' src/ | grep -v -- '->with('` (catches static/other forms) → 0 real; `grep -rnE "\->get\('[a-z_]+'\)" src/` → 5 hits, all `$request->session()->get('telegram_session_*')`, no relation `get()`; `grep -rl 'Schema\\Generated\\Models' src/` → 281 files, of which 277 are in `src/Schema/Generated/` itself, 2 are the generators, 1 is `src/Schema/Eloquent/PeerResolution.php` (three `class-string` constants: `TlUser`/`TlChat`/`TlChannel` — instantiated by class-string, never traverses a relation), 1 is `src/Teleframe/Mirror/Models/TfWallpaperSettings.php:10` (imports `TlWallpaper` as a type + a docblock mention, no relation call).

## FACT 2 — base-class distribution: **exactly two, no third.**

```
grep -rh '^\(final \|abstract \)\?class .* extends ' src/Schema/Generated/Models/ \
  | sed -E 's/.* extends ([A-Za-z0-9_]+).*/\1/' | sort | uniq -c | sort -rn
```
```
    254 TfMirrorModel
     11 TlAnchorModel
```
Sum 254+11 = **265**, and the declaration count is also exactly 265 — so every file declares one class, no file has a second or nested class.

The 11 `Tl*` anchors (`grep -rl 'extends TlAnchorModel'`), all `final`:

`TlChannel`, `TlChannelParticipant`, `TlChat`, `TlDialog`, `TlDocument`, `TlMessage`, `TlPhoto`, `TlStickerSet`, `TlUpdate`, `TlUser`, `TlWallpaper`

Cross-check: `grep -rh '^final class Tl' …  | wc -l` → 11, the same set.

**Important nuance, not a third base in this layer:** `src/Schema/Eloquent/TfChildModel.php` *does* exist and `extends TfMirrorModel` — but it is used by **zero** of the 265. Its 172 users are all hand-written, in `src/Teleframe/Mirror/`:

```
grep -rnE 'extends (TfChildModel|TfMirrorModel|TlAnchorModel)\b' src/ | sed -E …
    254   in src/Schema/Generated -> extends TfMirrorModel
    172   in src/Teleframe/Mirror -> extends TfChildModel
     41   in src/Teleframe/Mirror -> extends TfMirrorModel
     11   in src/Schema/Generated -> extends TlAnchorModel
      1   in src/Schema/Generator -> extends TlAnchorModel
      1   in src/Schema/Eloquent -> extends TfMirrorModel
```

So a fix on `TfMirrorModel` or `TlAnchorModel` reaches the generated layer with no intermediate in between.

## FACT 3 — relation-kind split: **two kinds only.**

```
grep -rhn 'public function [a-zA-Z0-9_]*(): *[A-Z]' src/Schema/Generated/Models/ \
  | sed -E 's/.*: *([A-Za-z0-9_\\]+).*/\1/' | sort | uniq -c
```
```
    211 HasMany
    211 BelongsTo
```
**`HasOne`, `MorphTo`, `HasManyThrough`, `BelongsToMany`, `HasOneThrough` are all absent — count 0.** 211+211 = 422.

## FACT 4 — bodies: 211/211, and **zero composite keys.**

```
grep -rho 'return \$this->[a-zA-Z]*(' src/Schema/Generated/Models/ | sort | uniq -c
    211 return $this->hasMany(
    211 return $this->belongsTo(
```
`hasOne`=0, `hasOneThrough`=0, `belongsToMany`=0, `morphTo`=0, `hasManyThrough`=0, `morphMany`=0.

Composite key as one comma-separated string: **0**.

```
grep -rho "return \$this->\(hasMany\|belongsTo\)(K::class, '[^']*', '[^']*')" src/Schema/Generated/Models/ \
  | grep -c "','.*,"     →  0
```

Every one of the 422 is a **single-column** pair, and the local/foreign keys are the same string in 420 of 422 cases:

| emitted shape | hasMany | belongsTo |
|---|---|---|
| `('id','id')` | 166 | 166 |
| `('position','position')` | 28 | 28 |
| `('user_id','user_id')` | 6 | 6 |
| `('todo_list_id','todo_list_id')` | 2 | 2 |
| `('link','link')` | 2 | 2 |
| `('bucket','bucket')` | 2 | 2 |
| `('bot_id','bot_id')` | 2 | 2 |
| `('saved_reaction_tag_id','saved_reaction_tag_id')` | 1 | 1 |
| `('parent_position','position')` | 1 | 1 |
| `('channel_id','id')` | 1 | 1 |

**Emitted body, verbatim** (`src/Schema/Generated/Models/TlMessage.php`):

```php
    /** Declared foreign key (1:N): `tf_messages_edit_date`(account_id, id) -> `tf_messages`(account_id, id), ON DELETE CASCADE. Keyed on `id` = `id`; the `account_id` leg is enforced by AccountScope and the full constraint by the database. */
    public function messagesEditDate(): HasMany
    {
        return $this->hasMany(TfMessagesEditDate::class, 'id', 'id');
    }
```

**The docblock/code disagreement is real, and it is on the inverse side.** `src/Schema/Generator/ModelGenerator.php:45-46` claims:

> the INVERSE side (`hasMany`/`hasOne`) passes the FULL composite column arrays, which Eloquent does support, so it reproduces the constraint exactly

All **211** emitted `hasMany` calls contradict this — every one passes two scalar quoted strings, never an array. The generator's own code contradicts its own header docblock 352 lines later:

- `ModelGenerator.php:397` — `// Eloquent cannot carry a composite key here: 'Model::hasMany()' … an array throws before any query`
- `ModelGenerator.php:410` — `$pair = self::tenantPair($fk['from'], $fk['to']);` computed **once**
- `ModelGenerator.php:419` — inverse side comment, uses that same `$pair`
- `ModelGenerator.php:448` — forward side comment reads *"child belongsTo the parent, **same pair**"*

And `tenantPair()` (`ModelGenerator.php:501-511`) returns `(array) $pairs[count($pairs) - 1]` — the **last** element, i.e. a single pair, after skipping `account_id`. So both sides get the identical single trailing non-tenant leg. The measured asymmetry the docblock promises **does not exist in the emitted layer**.

## FACT 5 — `account_id` in the emitted layer: pinned **nowhere**.

`grep -rh 'account_id' src/Schema/Generated/Models/ | wc -l` → **947 lines** (1791 raw occurrences) across **264** files. Context split:

| context | lines |
|---|---|
| docblock / comment lines | 682 |
| `$casts` array entries (`'account_id' =>`) | 264 |
| `$primaryKey` (1: `TfUpdateState.php:30`) | 1 |
| **inside a `hasMany(` / `belongsTo(` / `where(` call** | **0** |

```
grep -rh 'account_id' src/Schema/Generated/Models/ | grep -cE "return \$this->(hasMany|belongsTo|where)"  →  0
grep -rhoE '\->(where|whereColumn|whereIn|whereHas|orWhereHas)\(' src/Schema/Generated/Models/ | sort | uniq -c  →  (empty)
```

No relation body in the layer contains **any** `where`/`whereColumn`/`whereIn`/`whereHas`. Every occurrence of `account_id` in the generated layer is a column declaration or a prose docblock — the 682 docblock lines all carry the same deferral: *"the `account_id` leg is enforced by AccountScope and the full constraint by the database."*

## One incidental finding (not a measurement I was asked for)

`src/Schema/Generated/Factories/TlStoryFactory.php:14-15` points `$model` at `…Generated\Models\TlStory::class`, but **no `TlStory.php` exists** — the 11 `Tl*.php` models are listed in FACT 2 and `TlStory` is not among them (`ls src/Schema/Generated/Models/Tl*.php | wc -l` → 11). A dangling class reference, flagged only because it touches the anchor inventory.

---

generated relations reachable from production `src/` code: **NO** — because all 422 relation methods are reached only lazily (`$model->relation()`), zero `whereHas`/`load`/`loadMissing`/`withCount`/`loadCount` calls exist anywhere in `src/` (0 across 13 of the 15 traversal terms), and the only 2 real eager-load sites in the entire tree (`TgController.php:121`, `AccountsController.php:21`) are both `->with('app')` on the hand-written `Vault\TelegramAccount`, never on a `Generated\Models` class; and the two shared bases `TfMirrorModel` (254) + `TlAnchorModel` (11) are the only bases the 265 models use, with no hand-written intermediate in between.
