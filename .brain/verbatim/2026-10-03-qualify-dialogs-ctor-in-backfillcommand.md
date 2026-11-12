Child level L2. Repo /home/me/Documents/projects/teleframe.

DO NOT NEST. Work solo. **ONE-LINE-CLASS FIX. I have already proven the root cause and the
proof. Do not re-investigate — verify and fix.**

You own ONE file: `src/Laravel/Console/BackfillCommand.php`
(you may also add a test under `tests/Console/`). Touch NOTHING else.

=== THE DEFECT — I reproduced it live in the app and proved the fix works ===

Against the operator's real app (`/home/me/Documents/projects/teleframe-app`, whose vendor
symlinks straight to this working tree), I built the result route exactly as the command
does and fed it a realistic decoded dialogs page:

    page with '_' => 'dialogs'                → {"inserted":0,"fkClues":[],"unmappedClues":[]}
    page with '_' => 'messages.dialogs'        → {"inserted":4,"fkClues":[],"unmappedClues":[]}

**Same page, same route, one string different. That is the whole bug.**

**Root cause.** `MirrorNestedSourceWalker::walk()` (`src/Schema/Mirror/MirrorNestedSourceWalker.php:68`)
reads `$ctor = (string)($node['_'] ?? '')` and looks up
`$this->catalog->nestedSourcesFor($ctor)`. The catalog declares the edges under the
QUALIFIED ctor (`mirror-catalog.json`: `tf_dialogs <- messages.dialogs::dialogs`,
`tf_chats <- messages.dialogs::chats`, `tf_users <- messages.dialogs::users`). A decoded
`messages.getDialogs` RESULT arrives as the bare type `'dialogs'` — the
`messages.` namespace prefix is not part of the result object. So the lookup misses, the
walker returns zero facts, and the page is silently stored as nothing.

The WORKING path proves the convention: `tests/Ingest/MirrorDeclaredSourcesPlaceRowTest.php:245`
passes `'_' => 'messages.savedDialogs'` — qualified. Every catalog edge is keyed that way.

**Why the page is skipped entirely rather than half-written.** `dialogsPagePersister()`
(~line 1049-1063) guards:
```php
$ctor = (string) ($page['_'] ?? '');
if ($ctor !== 'messages.dialogs' && $ctor !== 'messages.dialogsSlice') {
    return;   // ← this is where every real page dies
}
```
So with a bare `'dialogs'` the guard returns early and NOTHING is ever routed — which is
exactly what I observed live: 103 dialogs discovered and printed, and ZERO
`stored dialogs page` lines, with `tf_dialogs`/`tf_users`/`tf_users_access_hash`/`tf_chats`
all still 0.

=== WHAT TO CHANGE ===

Qualify the ctor before the guard and before routing, so a bare result type is mapped to the
namespace the catalog uses. Requirements:

1. **Map `'dialogs'` → `'messages.dialogs'` and `'dialogsSlice'` → `'messages.dialogsSlice'`.**
   Keep the already-qualified forms working (they are what the tests use, and what
   `getDialogsPage` may return in some decodings).
2. **Do NOT mutate the page's own data.** Build the qualified envelope for the walker
   (e.g. `$route(['_' => $qualified] + $page, $accountId)` — careful with array union order so
   the qualified `_` wins) or pass the qualifier to the route. Whatever you choose, the row
   payloads must be unchanged.
3. **Keep the guard**, but on the QUALIFIED ctor — it is still doing its real job of skipping
   `dialogsNotModified` and any other ctor that provably declares no facts.
4. Match the file's existing style and comment density; explain in a comment WHY the wire
   type is bare and the catalog key is qualified, because that asymmetry is invisible and is
   exactly what caused this.

=== PROOF YOU OWED (verbatim output each) ===

1. **RED first** — the new test fails before your change: a bare-`'_' => 'dialogs'` page
   persists `inserted === 0`.
2. **GREEN** — the same page persists rows, and you assert the VALUE, not just the count:
   `tf_users_access_hash.access_hash` equals the hash the payload carried. A count-only
   assertion would pass with `access_hash = 0`, which is the useless outcome.
3. The already-qualified form still works (regression guard).
4. `test_discover_still_crawls_nothing` in `tests/Console/BackfillDiscoveryPersistTest.php`
   still passes — `--discover` must still write NO messages.
5. `timeout -k 10 900 vendor/bin/phpunit tests/Console tests/Backfill` — green.
6. `timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress` — `[OK] No errors`.
7. `php -l src/Laravel/Console/BackfillCommand.php`; `git diff --stat`.

Read `tests/Console/BackfillDiscoveryPersistTest.php` and `tests/Console/DiscoveryScope.php`
FIRST — they were written minutes ago by another lane and already build a realistic dialogs
page with companion `users`/`chats` vectors. Reuse `DiscoveryScope` for your fixture rather
than inventing a second one, and check whether its page uses a bare or qualified `_` (if bare,
that is why the suite passed while the live run stored nothing — say so).

=== RULES ===
- **DO NOT touch live Telegram. DO NOT read `.env`. DO NOT run any live gate.** I will do
  the live verification myself after you land it.
- Do not commit. Do not push. Leave changes in the working tree.
- Every command carries a timeout: `timeout -k 5 <secs> <cmd>`.
- The operator has ONE real Telegram account and has asked for restraint — smallest correct
  change.

=== RETURN ===
The exact change (quoted), each of the 7 proofs with command + verbatim output tail, and
whether `DiscoveryScope`'s page was bare (which would mean the existing suite had a hole).

I'll start by reading the mandated files.

Confirmed the asymmetry: catalog keys are `messages.dialogs` (mirror-catalog.json:325,329,390,394,1670,1674) while `MirrorNestedSourceWalker::walk()` does an exact `nestedSourcesFor('_')` lookup. Now the RED test first.

RED proven — bare `'dialogs'` stores nothing (`''`), qualified + `dialogsNotModified` already pass. Now the fix.

Now the qualifier itself, plus the docblock that records the asymmetry.

The `$page['_'] = $ctor;` comment is inaccurate (PHP already copies by value). Fixing it to state the real reason.

GREEN. Now the full proofs.

All 7 proofs green. Report:

## The change

**`src/Laravel/Console/BackfillCommand.php`** — three edits, one new const + one new private method + the closure body.

New const (after `COLLECTION_LIMIT`, line ~116):
```php
    private const DIALOGS_CTOR_BY_WIRE_TYPE = [
        'dialogs' => 'messages.dialogs',
        'messages.dialogs' => 'messages.dialogs',
        'dialogsSlice' => 'messages.dialogsSlice',
        'messages.dialogsSlice' => 'messages.dialogsSlice',
    ];
```

New method (immediately after `dialogsPagePersister()`):
```php
    private static function qualifyDialogsCtor(string $ctor): ?string
    {
        return self::DIALOGS_CTOR_BY_WIRE_TYPE[$ctor] ?? null;
    }
```

The closure body, previously:
```php
            $ctor = (string) ($page['_'] ?? '');
            if ($ctor !== 'messages.dialogs' && $ctor !== 'messages.dialogsSlice') {
                return;
            }
            try {
                $written = $route($page, $accountId);
```
now:
```php
            $ctor = self::qualifyDialogsCtor((string) ($page['_'] ?? ''));
            // ... guard comment ...
            if ($ctor === null) {
                return;
            }
            // ... only-`_`-differs comment ...
            $page['_'] = $ctor;

            try {
                $written = $route($page, $accountId);
```
plus one docblock paragraph (`WHY THE CTOR IS QUALIFIED FIRST`) recording that the `messages.` prefix is a TL scheme *namespace* absent from the decoded result object, that `nestedSourcesFor()` has no fallback, and that nothing errors — a page routed to a lookup that cannot match is indistinguishable in the output from a page with no facts.

`$page` arrives **by value**, so `$page['_'] = $ctor` is local to the closure — the caller's page (the one `DialogDiscovery` reads peers and pagination from) keeps the bare wire ctor. No array-union order hazard, row payloads untouched.

## Proofs

**1. RED** — `timeout -k 10 600 vendor/bin/phpunit tests/Console/BackfillBareDialogsCtorTest.php`
```
F..                                                                 3 / 3 (100%)
1) …BackfillBareDialogsCtorTest::test_a_bare_dialogs_page_persists_its_access_hashes
a page the wire spells '_' => 'dialogs' must store the hash the payload carried; …
--- Expected
+++ Actual
-'5512378901644'
+''
```
The other two tests in the same file passed *before* the fix — the qualified form stored, `dialogsNotModified` stored nothing. That contrast is the defect in one run.

**2. GREEN, value asserted** — same command after the change: `OK (3 tests, 12 assertions)`. The assertion is `DiscoveryScope::USER_HASH` (`'5512378901644'`) `=== tf_users_access_hash.access_hash`, plus `tf_dialogs` count 3 and `top_message` 12424 (payloads unchanged).

**3. Regression guard** — `test_the_qualified_page_still_persists` uses `DiscoveryScope::page()` verbatim and asserts the hash **and** `count() === 1` (idempotence: no double write).

**4.** `timeout -k 10 300 vendor/bin/phpunit --filter test_discover_still_crawls_nothing tests/Console/BackfillDiscoveryPersistTest.php` → `OK (1 test, 4 assertions)`.

**5.** `timeout -k 10 900 vendor/bin/phpunit tests/Console tests/Backfill` → `OK (113 tests, 526 assertions)`.

**6.** `timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress` → `[OK] No errors`.

**7.** `php -l` both files → `No syntax errors detected`. `git diff --stat`: `src/Laravel/Console/BackfillCommand.php | 253 +++…` (that count includes the other lane's uncommitted persister + constructor-gate residue already in the tree, not just my hunks), and `?? tests/Console/BackfillBareDialogsCtorTest.php`. Other dirty entries (`mirror-catalog.json`, `MirrorResultPolicy.php`, `BackfillCommandTest.php`, `docs/verbatim-goals.md`, `BackfillDiscoveryPersistTest.php`, `DiscoveryScope.php`) are pre-existing — I touched none. Nothing committed, nothing pushed, no live call, no `.env`.

## Was `DiscoveryScope`'s page bare?

**No — and that is exactly the hole.** `DiscoveryScope::page()` (line 66) returns `'_' => 'messages.dialogs'`, the **qualified**, catalog-style spelling. So the existing suite was green *and* structurally blind: it fed the walker the one spelling the catalog declares, which is the spelling the wire does not produce. The other lane's suite proved "the page goes through the declared-edge walk" — it could not prove "a real page does", because it never built a real page. My new test is that page: `['_' => 'dialogs'] + (new DiscoveryScope)->page()`, so the two fixtures differ by exactly the one string under test and nothing else.

One extra test beyond your four, because the guard had to survive being rewritten: `test_dialogs_not_modified_stores_nothing` pins that `messages.dialogsNotModified` still routes to zero rows — that is what stopped me from using a general `messages.`-prefixer instead of the map.

Live verification is yours. The line to look for is `stored dialogs page account=… {facts:N}` — with the bare wire ctor it never printed; it should now.
