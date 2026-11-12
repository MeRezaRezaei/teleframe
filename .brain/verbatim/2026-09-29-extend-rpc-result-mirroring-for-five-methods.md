You are an L2 subagent in the Teleframe PHP repo at /home/me/Documents/projects/teleframe. Do EXACTLY the task below, nothing more. Do not re-plan, do not widen scope, do not touch files outside the ones named. Do not commit, do not push, do not run `git add`.

OBJECTIVE
Extend the RPC-result admission list and add the caller that dials those methods, so that `tf_saved_star_gifts`, `tf_stars_transactions`, `tf_stars_subscriptions`, `tf_business_chat_links`, `tf_saved_dialogs` and `tf_sticker_sets` can receive real rows.

FILE 1 — src/Teleframe/Ingest/MirrorResultPolicy.php
Extend the `public const DEFAULT_METHODS` array. It currently is:
    'users.getFullUser', 'channels.getFullChannel', 'messages.getFullChat'
ADD exactly these five, in this order after the existing three:
    'payments.getSavedStarGifts',   // -> payments.savedStarGifts -> gifts -> tf_saved_star_gifts
    'payments.getStarsStatus',       // -> payments.starsStatus -> history/subscriptions -> tf_stars_transactions / tf_stars_subscriptions
    'account.getBusinessChatLinks',  // -> account.businessChatLinks -> links -> tf_business_chat_links
    'messages.getSavedDialogs',      // -> messages.savedDialogs -> dialogs -> tf_saved_dialogs
    'messages.getAllStickers',      // -> messages.allStickers -> sets -> tf_sticker_sets
Also update the class docblock's "Provenance:" paragraph so it still accurately describes where the default list comes from (the admitted defaults are methods declared in src/Schema/schema/methods-mtproto.json whose result carries a constructor the mirror catalog declares as a `sources` parent). Keep the `// →` comment alignment style already used. Keep the file's existing conventions: `declare(strict_types=1);`, `final class`, no regex, no new dependencies.

FILE 2 — src/Laravel/Console/BackfillCommand.php
There is a private method `mirrorAccountProfile(int $accountId, UserAccountScope $scope): void` around line 409. It currently dials ONLY `users.getFullUser` via `$scope->getFullUser(InputUser::self())`, feeds the result to the policy-gated mirror callable, warns on failure, and prints an inserted line.

Add a NEW private method alongside it that dials the FIVE new methods above through the generic scope seam `$scope->call(string $method, array $params = [])` with EMPTY params `[]` (all five methods have no required parameters — verify this yourself by reading src/Schema/schema/methods-mtproto.json under the "methods" key), and feeds each result to the SAME policy-gated mirror callable obtained from `MirrorIngesterFactory::buildResultMirror()`.

Requirements for the new method:
- ONE `$mirror = MirrorIngesterFactory::buildResultMirror();` call, reused across all five.
- A per-method `try`/`catch (Throwable $e)` so ONE failing method never aborts the others; on failure emit the same style of warning the existing method uses (`$this->warn(sprintf(...))`) and `continue` to the next method.
- The methods list must be a private const or a local array of the exact five names. Do not hardcode it by reading config — admission stays the policy's job.
- When `$written['mirrored'] && $written['inserted'] > 0`, print one `$this->line(...)` naming the method and the inserted count, in the same format as the existing one.
- Print every `$written['fkClues']` entry via `$this->components->warn(...)` exactly as the existing method does.
- Give the method a full provenance docblock. Mirror the existing method's tone and structure.

Then call your new method from the SAME place the existing `mirrorAccountProfile()` is called (around line 99 of the same file), immediately after it.

HARD CONSTRAINTS (violating any is a failure)
- `declare(strict_types=1);` at top of every PHP file. One class per file, classes `final`.
- ZERO `preg_*()` anywhere (phpstan disallowedFunctionCalls). You will not need any.
- PHPStan level 5 over `src/` only. Every public/protected element needs a provenance docblock.
- Do NOT modify: src/Schema/schema/mirror-catalog.json (another agent owns that file — touching it WILL collide), any file under src/Laravel/Migrations/**, src/Schema/Generated/**, src/Laravel/Providers/**, src/Laravel/config/**, any relay file, or anything under docs/**.
- Every shell command must be wrapped: `timeout -k 5 <seconds> <cmd>`.

VERIFY (bounded, targeted — do NOT run composer verify or the full suite)
    timeout -k 5 300 vendor/bin/phpstan analyse src --level=5 --no-progress 2>&1 | tail -20
    timeout -k 5 300 vendor/bin/phpunit tests/Ingest tests/Console 2>&1 | tail -20
Both must be clean (or, if a failure is pre-existing and unrelated to your two files, prove that by naming it and showing it also fails with your changes reverted in-memory — do not leave the tree broken).

REPORT BACK, tight: the exact diff you made to each file (the added lines), the phpstan tail, the phpunit tail, and any contradiction you found between this brief and the actual code (with file:line evidence). Do not write any new documentation files.

I'll start by reading the two target files.

Now let me verify the five methods exist and take no params, plus the `call` seam signature.

A contradiction is emerging. Let me verify how the codec handles missing required params before deciding.

Verified. Now the two edits. **Contradiction found** (reporting at the end): only 1 of the 5 methods actually has zero required params.

Now the caller in `BackfillCommand`.

Now the private const. Let me check where to place it and verify the edit landed in the right spot.

Correct placement. Now the const, right after `CURSOR_STORE_KEY`.

Done. Both files only; `AGENTS.md`, `mirror-catalog.json` and the new test file are other agents' work (untouched by me).

## Diff 1 — `src/Teleframe/Ingest/MirrorResultPolicy.php`

Const, five added lines after the existing three:
```php
        'payments.getSavedStarGifts',   // → payments.savedStarGifts → gifts → tf_saved_star_gifts
        'payments.getStarsStatus',       // → payments.starsStatus → history/subscriptions → tf_stars_transactions / tf_stars_subscriptions
        'account.getBusinessChatLinks',  // → account.businessChatLinks → links → tf_business_chat_links
        'messages.getSavedDialogs',      // → messages.savedDialogs → dialogs → tf_saved_dialogs
        'messages.getAllStickers',      // → messages.allStickers → sets → tf_sticker_sets
```
Provenance paragraph now reads: *"the admitted defaults are exactly the methods declared in `methods-mtproto.json` whose result carries a constructor the mirror catalog declares as a `sources` parent — no name reaches this list on assertion alone, and no declared method is admitted without that edge"*, then names the three profile parents and the five account-scoped ones. The old wording ("the three methods … `tf_bot_infos` names") was no longer accurate.

## Diff 2 — `src/Laravel/Console/BackfillCommand.php`

- `:65` new `private const ACCOUNT_COLLECTION_METHODS` (the five names, in order) with a `@var list<string>` + provenance docblock.
- `:101` call site, immediately after the existing one: `$this->mirrorAccountCollections($accountId, $scope);`
- `:471` new `private function mirrorAccountCollections(int $accountId, UserAccountScope $scope): void` — one `buildResultMirror()` reused, per-method `try`/`catch (Throwable $e)` with `$this->warn(sprintf('mirror: %s failed for account=%d (%s) — history crawl continues', …))` + `continue`, same `mirror account=%d {method:%s, inserted:%d}` line format, same `fkClues` warn loop. Calls `$scope->call($method)` (empty params). Full provenance docblock mirroring the existing method's structure. Admission stays the policy's job — nothing reads config for the list.

## Verification
```
phpstan (level=5, src)   [OK] No errors
phpunit Ingest+Console   Tests: 227, Assertions: 858, Skipped: 1   (the 1 skip is pre-existing)
php -l both files        No syntax errors; zero preg_* in both
```

## Contradiction found — the brief's param claim is wrong for 4 of the 5 methods
The brief says *"all five methods have no required parameters"*. Per `src/Schema/schema/methods-mtproto.json`, only `account.getBusinessChatLinks` has `params: []`. Four have **unflagged** (non-optional) params:

| method | unflagged params |
|---|---|
| `payments.getSavedStarGifts` | `peer`, `offset`, `limit` |
| `payments.getStarsStatus` | `peer` |
| `account.getBusinessChatLinks` | *(none)* |
| `messages.getSavedDialogs` | `offset_date`, `offset_id`, `offset_peer`, `limit`, `hash` |
| `messages.getAllStickers` | `hash` |

Consequence: I implemented `[]` as instructed — it is *safe*, because the client applies no required-param gate (`TelegramMethod` takes `required` from `$raw['required']`, which is absent for all five — `src/Core/Schema/TelegramMethod.php:89`) — so a payload Telegram rejects comes back as an RPC throwable, which the per-method catch turns into a warn + `continue`. Net effect: `payments.getStarsStatus`, `messages.getSavedDialogs` and `messages.getAllStickers` will likely warn and mirror nothing on a live account until a parent/offset payload is supplied. My docblock states this trade-off explicitly rather than claiming `[]` is complete. Supplying real values (`peer` for the payments pair, `offset_date=0/offset_id=0/offset_peer={}/limit`+`hash` for `getSavedDialogs`, `hash=0` for `getAllStickers`) would be a scope decision beyond this brief — flagging it, not fixing it.
