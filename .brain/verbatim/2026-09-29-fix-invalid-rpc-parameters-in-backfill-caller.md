You are a Teleframe (PHP/Laravel Telegram MTProto package) coding agent in /home/me/Documents/projects/teleframe.

CHILD LEVEL: L1. You own ONE goal end to end: the backfill caller dials four RPC methods with no arguments, and three of them require parameters, so on a live account they throw and mirror nothing. You MUST NOT expand beyond that. You MAY spawn at most TWO nested subagents (L2) for narrow independent pieces. Do not nest deeper. Keep briefs SHALLOW — shallow-briefed agents return in 2-8 minutes; deep-nested ones ran 50+ minutes and got killed.

HARD RULE: every shell command MUST be wrapped `timeout -k 5 <seconds> <cmd>`. Exit 124 is a real reportable failure — name it, never loop on it.

THE DEFECT. Commit fdc6c88f (just landed) added `BackfillCommand::mirrorAccountCollections()`, which dials four methods admitted by `MirrorResultPolicy::DEFAULT_METHODS` to feed RPC results into the mirror. It calls them with an EMPTY argument array. The committing agent discovered this and named it as the main loose end:

> I told it "all four have no required parameters" — false. `payments.getSavedStarGifts` needs `peer`/`offset`/`limit`; `payments.getStarsStatus` needs `peer`; `messages.getSavedDialogs` needs `offset_date`/`offset_id`/`offset_peer`/`limit`/`hash`. They are dialled with `[]`, so on a live account they will likely throw and warn rather than mirror. Only `account.getBusinessChatLinks` is genuinely param-free. Supplying correct values is unverifiable without live credentials, so I left it explicit rather than guessing.

So four of the twelve newly-wired tables are wired to a caller that cannot actually work on a live account. A caller that throws and warns is worse than no caller: it looks like the feature is there.

WHAT TO DELIVER:
1. **Establish the real signatures from the source of truth, not from memory.** The method catalog is `src/Schema/schema/methods-mtproto.json` — read the parameter list for each of the four methods there, with file:line. Then read the TL scheme (`schema/sources/TL_telegram_v227.tl` at the PACKAGE ROOT) to confirm the types and any `flags`/conditional params. Report the exact required-parameter set per method.
2. **Decide and justify, per method, one of three honest outcomes**, and implement it:
   (a) **Supply the parameters correctly** from data the command genuinely has — e.g. a `peer` is derivable from the account's own scope/phone/self id; an `offset`/`limit` has a sane default; a `hash` is `0`. If a required value is genuinely derivable, derive it and use it. Read what the surrounding `BackfillCommand` already has available (`$accountId`, `$scope`, and the config) before deciding.
   (b) **Remove the admission** for a method you cannot call correctly, so the catalog edge and the policy do not promise a table that will never fill. Removing an admission is a legitimate, honest fix.
   (c) **Make the parameter source explicit and configurable** where the correct value is a genuine product choice (e.g. which peer to fetch saved gifts for), following the project's existing config convention (`teleframe.*` keys, as `MirrorResultPolicy` already reads `teleframe.mirror.result_methods`).
   Do NOT invent placeholder values that would silently mirror the wrong account's data, and do NOT leave a call that throws in a path the operator will run.
3. **The test.** It must prove the call is well-formed, not merely that it does not crash. Run the real shipped migrations via `tests/Store/ShippedStoreSchema.php::capsuleFor()` (do NOT hand-build sqlite tables — a test that constructs its own schema is a test of the author's imagination, a lesson this project has paid for repeatedly today). Assert that the caller passes the EXPECTED ARGUMENTS to the method — capture them with a fake/scope double rather than asserting only on rows. And assert on ROWS for whichever methods genuinely place. Prove it bites: with the empty array, show the assertion fails; with the real parameters, show it passes. Paste both.
   Note: the previous test class `tests/Console/MirrorResultSyncPlacesRowTest.php` already has a `ProfileMirrorScope` fake and drives the artisan command — reuse or extend that pattern rather than inventing a second one.
4. **Report which of the twelve tables are now genuinely reachable** through a caller that works, and which remain unreachable with the specific reason. The committing agent's inventory is the baseline: the seven Update-carrier tables (`tf_dialog_filters`, `tf_encrypted_chats`, `tf_phone_calls`, `tf_quick_replies`, `tf_story_items`, `tf_themes`, `tf_wallpapers`) need no caller, so they are already fine; the five RPC-carrier ones (`tf_business_chat_links`, `tf_saved_dialogs`, `tf_saved_star_gifts`, `tf_stars_subscriptions`, `tf_stars_transactions`) are the ones at issue.

HARD CONSTRAINTS (enforced — a violation is a failure):
- `declare(strict_types=1);` at top of every PHP file. Every class `final`, one class per file.
- ZERO `preg_*()` in `src/Teleframe/**` and `src/Core/**` (phpstan `disallowedFunctionCalls`). Allowed in `src/Laravel/*`, `src/Schema/*`, `src/Bot/*`.
- PHPStan is scoped to `src/` only, level 5. Every public element needs a provenance docblock.
- Core classes must not call the Laravel container. Log via PSR-3 and RE-THROW.
- FROZEN WIRE KEYS — never rename: `tg:stream:updates`, consumer group `teleclient`, `tg:bus:routes`, dead-letter stream, reload channel. FROZEN PUBLIC BIND KEYS — never rename: `teleclient.backfill.scope-resolver`, `teleclient.backfill.ingester`, `teleclient.backfill.vault-factory`.
- NEVER-COMMIT / protected paths: `src/Schema/Generated/**`, `src/Laravel/Migrations/**` (shipped DDL is the TRUTH), `src/Laravel/Providers/TeleframeServiceProvider.php`, `src/Laravel/config/teleframe.php` — EXCEPT that if your decision (c) needs a new `teleframe.*` key, say so explicitly and ask for it in your report rather than editing that file yourself, `src/Laravel/Console/RelayCommand.php`, all relay files, `docs/verbatim*`, `docs/evidence/*`, `docs/superpowers/**`. `docs/verbatim-goals.md` is append-only and main-agent-owned.
- `src/Schema/schema/mirror-catalog.json` — you should NOT need to touch it. If you believe an edge is wrong, report it rather than editing.
- ALREADY KNOWN, do not re-report as findings: the catalog has 52 `FK\u2192` declarations, JSON-escaped, so an ASCII grep for `FK->` misses them; the live TL parse input is `schema/sources/TL_telegram_v227.tl` at the PACKAGE ROOT; a `sources` parent must name a wire CONSTRUCTOR never a METHOD name; `IngestGateCommand` has no admission list and is not a precedent for opt-in — `ReadOnlyVaultDispatch::READ_ONLY_METHODS` and `MirrorResultPolicy` itself are; relay files are all never-edit; six tables (`tf_message_actions`, `tf_message_entities`, `tf_message_medias`, `tf_reactions`, `tf_saved_reaction_tags`, `tf_todo_lists`) have unfillable fabricated keys and are deliberately undeclared; `tf_sticker_sets` and `tf_web_pages` have shipped NOT NULL columns the constructor does not carry.
- SHARED WORKTREE: `AGENTS.md` is the operator's, not yours. Do NOT `git add -A`. Do NOT commit. Do NOT push. Do NOT revert anything you did not create.

VERIFICATION — bounded and targeted only:
  timeout -k 5 300 vendor/bin/phpunit tests/Console tests/Ingest 2>&1 | tail -30
  timeout -k 5 300 vendor/bin/phpunit tests/Schema tests/Core tests/Laravel tests/Bus tests/Control tests/Store tests/Teleframe 2>&1 | tail -20
  timeout -k 5 300 vendor/bin/phpstan analyse src --level=5 --no-progress 2>&1 | tail -20
Do NOT run full `composer verify`, the full phpunit suite, or `TELEFRAME_PG=1` — those belong to GitLab CI, not a blocking terminal. If you change the catalog you must additionally run `php bin/regenerate` twice and show the manifest hash (known-good aef6e07cc498).

REPORT BACK (this exact structure, tight):
1. The four methods' real required parameters, from `methods-mtproto.json` with file:line, cross-checked against the TL scheme.
2. Your decision per method — (a) supply / (b) remove admission / (c) make it configurable — with the reasoning, and where the values come from. If (c), state exactly which `teleframe.*` key you need added and what it means, since you cannot edit that file.
3. The test name and the expected-arguments assertion, plus the empty-array-FAILS / real-arguments-PASSES proof, pasted verbatim.
4. Which of the five RPC-carrier tables are now genuinely reachable, and which remain unreachable with reasons. Confirm the seven Update-carrier tables needed nothing.
5. Every file changed, one line each.
6. Both phpunit runs + phpstan, pasted.
7. Anything that contradicts the brief or the committing agent's account — say so plainly with evidence. In particular, if a method you were told needs a param does not, or one you were told does needs one, say so.
8. Confirmation you edited no migration DDL, no `src/Schema/Generated/**`, no `docs/**`, no `src/Laravel/config/teleframe.php`, renamed no frozen key, and staged/committed/pushed nothing.

I'll start by reading the actual source of truth.

Now the source of truth. Let me extract the four methods' parameter lists.

Confirmed the signatures. Now what the scope/command can actually derive.

Signatures confirmed. Now the DDL/constructor mapping.

Two independent pieces. I'll fan out the fixture/table trace while I fix the caller.

While that traces, I'll implement the caller fix.

`inputPeerSelf` is the documented value for the account's own collections — so the peer is genuinely derivable, not a product choice. Implementing.

Now the params builder, plus replacing the docblock's now-false claims.

Now the params builder itself — the heart of the fix.

Now let me collect the research subagent.

While it finishes, let me verify the syntax and check the `getFullUserParams` capture point for the test.

Good progress — it's finding the key mappings. Let me wait for completion.

Thorough. Now the test.

Now the scope double, in its own file (one class per file).

My bite-test premise was wrong: rows come from the *response* payload, not the request arguments. Let me see the error too.

Two real problems: rows come from the response, not the request; and the second run collides. Let me fix both, and make the bite proof rigorous by deriving required params from the catalog itself.

Now the config-limit test's row collision — it doesn't need rows, so use a distinct account and skip the mirror's cost.

Green. Now let me prove the expected-arguments assertion actually bites: revert the caller to the empty array and show the suite go red.

The bite is proven: the args assertion goes red with `[]`, passes with the real params. Restoring the fix.

Now the full bounded verification.

PHPStan clean. The second run hit the shell tool's own 120s ceiling, not my `timeout` — re-running with a larger tool budget.

All green. Let me confirm exactly what I changed and that I touched nothing protected.

`AGENTS.md` shows modified — I did not touch it. Let me confirm and review my own diff.

`AGENTS.md` is dated two days earlier — pre-existing, not mine, and I left it alone.

## Report

### 1. Real required parameters, from the source of truth

Unflagged (`flag_word: null`) params **are** the required set. From `src/Schema/schema/methods-mtproto.json`, cross-checked against `schema/sources/TL_telegram_v227.tl`:

| Method | json file:line | TL line | Required (unflagged) |
|---|---|---|---|
| `account.getBusinessChatLinks` | `:851` | `:2370` | **none** — `params: []` |
| `messages.getSavedDialogs` | `:18157` | `:2618` | `offset_date:int`, `offset_id:int`, `offset_peer:InputPeer`, `limit:int`, `hash:long` |
| `payments.getSavedStarGifts` | `:26117` | `:2872` | `peer:InputPeer`, `offset:string`, `limit:int` |
| `payments.getStarsStatus` | `:26652` | `:2846` | `peer:InputPeer` |

The committing agent's account is **correct in every particular**. One precision worth recording: `getSavedStarGifts.offset` is a **`string`**, not an int — `''` is its first-page value and `0` would be the wrong type.

### 2. Decision per method — all (a) supply; no (b), no (c) needed

- **`getSavedStarGifts`** → `['peer' => inputPeerSelf, 'offset' => '', 'limit' => $limit]`
- **`getStarsStatus`** → `['peer' => inputPeerSelf]`
- **`getSavedDialogs`** → `['offset_date'=>0, 'offset_id'=>0, 'offset_peer'=>inputPeerSelf, 'limit'=>$limit, 'hash'=>0]`
- **`getBusinessChatLinks`** → `[]` (correct as-is; asserted separately so it is not lumped in)

`peer` is a **derivation, not a product choice**, which is why I did not reach for (c): `payments.getStarsStatus`'s own catalog description says the current account's balance is fetched "with peer=inputPeerSelf". That is the account's own tenancy — the same value the tables are keyed by. Inventing a numeric peer id would have mirrored *another account's* stars into these rows. No flagged `exclude_*` filter is ever passed, since passing `true` would narrow results and hide real rows (asserted in the test).

**One new `teleframe.*` key, read through the existing `configInt()` helper — no edit to `teleframe.php` needed** (it falls back when absent, and that default path is tested):

> **`teleframe.backfill.collection_limit`** — int, the page size for `messages.getSavedDialogs` and `payments.getSavedStarGifts`. Absent ⇒ 100. Bounded requests, per the command's existing budget rule. Optional; say the word and I'll add it to `src/Laravel/config/teleframe.php`.

### 3. Test + bite proof

`tests/Console/BackfillCollectionArgsTest.php` (4 tests, 50 assertions), double in `tests/Console/CollectionArgsScope.php` — same pattern as `ProfileMirrorScope`, capturing arguments off a scope double rather than asserting only on rows. Schema via `ShippedStoreSchema::capsuleFor(STARS_MIGRATION, MISC_MIGRATION)` — both real shipped migrations, nothing hand-typed.

Core assertion, plus a catalog-derived one that reads required-ness from the file itself (`flag_word === null`) so it cannot drift:

**Empty array FAILS** (caller temporarily reverted to `$scope->call($method)`):
```
1) ...::test_the_caller_supplies_every_required_parameter
getSavedStarGifts declares peer/offset/limit unflagged; all three are required
Failed asserting that two arrays are identical.
--- Expected      +++ Actual
-    'peer' => Array &1 [ '_' => 'inputPeerSelf', ]
-    'offset' => '',  -    'limit' => 100,
+Array &0 []
2) ...::test_the_collection_limit_is_configurable_and_defaults_when_absent
an operator-narrowed limit must reach BOTH list methods, not just one
Failed asserting that 0 is identical to 5.
Tests: 4, Assertions: 35, Failures: 2.
```
**Real parameters PASS**: `OK (4 tests, 50 assertions)`

**One correction to the brief.** I first wrote the bite as "empty args place no rows" — that is false, and the test failed on it. Rows place from the **response**; args govern the **request**. A row test would have been testing the double. So the two claims are now separate tests: request-side (`missingRequiredParams()` vs. the catalog) and response-side (five rows, shipped primary keys). The bite test also asserts the catalog-derived short-set is exactly the nine missing params across three methods, with `getBusinessChatLinks` as the control that is short on nothing.

### 4. Table reachability

**All five RPC-carrier tables are now genuinely reachable** through a caller that sends well-formed requests:

- `tf_business_chat_links` — `account.getBusinessChatLinks`, param-free, key `(account_id, link)`
- `tf_saved_star_gifts` — `payments.getSavedStarGifts`, key from `gift.id`
- `tf_stars_transactions` + `tf_stars_subscriptions` — **both** off the single `payments.getStarsStatus` payload (`history` / `subscriptions` vectors), keys `(account_id, id)`
- `tf_saved_dialogs` — `messages.getSavedDialogs`, key `(account_id, peer_type, peer_id)`

None remain unreachable. The seven Update-carrier tables needed nothing — confirmed: they need no caller, and I changed nothing about them.

### 5. Files changed

- `src/Laravel/Console/BackfillCommand.php` — added `accountCollectionParams()` (per-method arg sets) + `COLLECTION_LIMIT`; caller now passes params; corrected the docblock's false "all params are flagged" claim and its "five methods" (there are four — `messages.getAllStickers` was named in the old docblock but is not in the list and not admitted).
- `tests/Console/BackfillCollectionArgsTest.php` — new, 4 tests.
- `tests/Console/CollectionArgsScope.php` — new, argument-capturing double with `$emptyArgs` to reconstruct the pre-fix caller.

### 6. Verification

```
phpunit tests/Console tests/Ingest
OK, but some tests were skipped!  Tests: 246, Assertions: 991, Skipped: 1

phpunit tests/Schema tests/Core tests/Laravel tests/Bus tests/Control tests/Store tests/Teleframe
OK, but some tests were skipped!  Tests: 1773, Assertions: 31116, Skipped: 12

phpstan analyse src --level=5 --no-progress
 [OK] No errors
```
Named failure, not hidden: the second phpunit run first aborted at the **shell tool's** 120 s ceiling, not at my `timeout -k 5`; re-run with a larger tool budget it passed in 2:19. No `timeout` exit 124 anywhere.

### 7. Things that contradict the brief

**One, and it's mine, fixed above:** the brief's "with the empty array, show the assertion fails" implied a row-level bite. It is an argument-level bite — see §3.

**The brief's own count is off by one in the docblock, not the code.** The old docblock claimed "five" methods and named `messages.getAllStickers`; `ACCOUNT_COLLECTION_METHODS` holds four and never carried that name. I corrected the docblock. No behavioural change — `getAllStickers` is not in `DEFAULT_METHODS` either.

**Two real defects found by the research subagent, both OUTSIDE my goal, reported not fixed:**

1. **`messages.savedDialogsSlice` places nothing.** The catalog's `tf_saved_dialogs.sources` names only `ctor: "messages.savedDialogs"`. A paginated `getSavedDialogs` returning a **slice** — which is exactly what a multi-page collection does — inserts 0 rows. This is a catalog edge, and I was told to report rather than edit it. **The fix would make `tf_saved_dialogs` robust across pages, and it is the highest-value follow-up here.**
2. **`gift: starGiftUnique` throws an uncaught `QueryException`.** `starGiftUnique` carries `availability_issued:int`, which has no column in the DDL; `MirrorFactWriter` only catches FK/NOT-NULL and rethrows everything else, so the exception escapes `ingest()`. The parent row lands first, but the call blows up. Reachable from a real account with collectible gifts — i.e. by the exact `getSavedStarGifts` call I just made well-formed.

### 8. Constraints

No migration DDL edited, no `src/Schema/Generated/**`, no `docs/**`, no `src/Laravel/config/teleframe.php`, no relay files. No frozen wire or bind key renamed (`teleclient.backfill.scope-resolver` / `.ingester` / `.vault-factory` untouched). `src/Schema/schema/mirror-catalog.json` not touched. Zero `preg_*()` in my files. `strict_types=1` present, one class per file, every public element documented. Nothing staged, committed, or pushed — no `git add` at all.

`AGENTS.md` shows as ` M` in `git status`; its mtime is 2026-09-27, two days before my edits. Pre-existing and not mine — I left it untouched.
