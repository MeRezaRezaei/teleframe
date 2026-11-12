Repo: /home/me/Documents/projects/teleframe (Teleframe, PHP 8.3, Laravel package, PHPUnit 12).

DO NOT COMMIT. You own exactly ONE file to change: `src/Teleframe/Mirror/Models/TfDialog.php`. You may READ anything. IMPORTANT: another agent session is concurrently editing these — DO NOT TOUCH, not yours: `bin/export-public-repo.sh`, `src/Teleframe/Store/StoreService.php`, `src/Teleframe/Store/TelegramStoreChannel.php`, `tests/Support/FakeStoreApi.php`.

## The shipped defect you must fix
`src/Teleframe/Mirror/Models/TfDialog.php` has six `tf_dialogs_*` accessors that return a `Builder`, not an Eloquent `Relation`. Around lines 101-128.

Laravel's `Model::isRelation()` returns FALSE for a Builder, and `getRelationValue()` returns null for a method that fails `isRelation()`. So code like `$dialog->notifySettings` silently yields `null` instead of the related row. A previous lane measured this and deliberately left it: converting them to `HasOne` was judged a behaviour change because callers may rely on `$update->child()->create(...)`.

That judgement is unproven. Your job is to settle it with evidence, not to accept or reject it by taste.

## Steps
1. Read `TfDialog.php` and find all six accessors returning Builder. Quote them.
2. Find EVERY caller in `src/` and `tests/` that invokes those six methods. grep for each method name across the repo. Report each call site with file:line and the shape of the call (property read `$dialog->x`, method call `$dialog->x()`, `->create(...)`, `->get()`, `->where(...)`, passed to something, etc.).
3. Decide, from the actual call sites, whether returning `HasOne` breaks anything. Concretely: `HasOne` supports `->get()`, property reads, `->create()`, `->with()`, eager loading. It does NOT support `->where(...)` on the relation builder in the same way a Builder does (it does, via the relation's query, but semantics differ slightly), and it changes `Builder` return type in signatures.
4. If NO caller breaks: convert the six to `HasOne`, correctly — `hasOne(Model::class, 'dialog_id')` style against the right FK column. Check the actual column names in the executed schema, do not guess them.
5. If a caller DOES break: do not change the signatures. Instead write a focused test in a NEW file `tests/Teleframe/Mirror/TfDialogRelationsTest.php` that PINS the trap — proving today that `$dialog->notifySettings` yields null and documenting it — and report the exact caller that would break so the operator can decide.

Either way the outcome must be: the trap is either removed, or pinned by a test that would go RED if someone reintroduces it.

## Proof discipline — this is the part that matters
A gate never observed failing is not a gate. You must prove each assertion you add actually bites:
- If you convert to `HasOne`: first paste the RED of your new test against the CURRENT Builder code, then the GREEN after the change.
- If you pin the trap: break the pin deliberately (e.g. assert something false about the relation) and paste the red, then restore and paste green.

## Gates to run and paste
- `php -l src/Teleframe/Mirror/Models/TfDialog.php`
- `timeout -k 5 200 vendor/bin/phpstan analyse --level=5 --no-progress src/Teleframe/Mirror/Models` → must be OK
- `timeout -k 5 90 vendor/bin/pint --test src/Teleframe/Mirror/Models/TfDialog.php` → must pass
- Your new/updated test file, plus `timeout -k 5 200 vendor/bin/phpunit --no-coverage tests/Teleframe/Mirror` if that directory exists.
- `timeout -k 5 200 php bin/standalone-smoke.php` → exit 0

## Hard rules
- `src/Teleframe/**` is STRICTLY ZERO-REGEX. `preg_*()` is banned and phpstan enforces it. Use string functions or `sscanf`.
- NEVER hand-edit `@generated` files under `src/Schema/Generated/**`. `TfDialog.php` in `src/Teleframe/Mirror/Models/` is HAND-maintained, so editing it is correct — but confirm it has no `@generated` marker before you edit, and stop if it does.
- Every command carries a real `timeout -k 5 <secs>` prefix.
- NEVER run the full suite and never `composer verify`.
- `markTestSkipped` is banned. Do not weaken or delete an existing assertion.
- Zero-regex and the above apply to `src/` only; `tests/` may use regex.

## Return
Concise report: the six accessors quoted; the full call-site table (file:line + shape); your decision and the evidence for it; the RED and GREEN paste; the gate results; and anything that surprised you.

I'll start by reading the file and finding all call sites.

Now I'll write the pin test.
