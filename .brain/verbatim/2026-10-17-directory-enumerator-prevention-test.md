In /home/codeh/Documents/projects/teleframe, build the PREVENTION TEST for a friction class that already caused a production-breaking bug this week.

THE FRICTION CLASS: code enumerates a directory of classes (by glob/Reflection) and applies a guard that looks sufficient but is not. `class_exists()` is FALSE for a trait — which is why trait/concern files get skipped, giving false confidence — but TRUE for an ordinary class. In `src/Laravel/MirrorIngesterFactory.php` the guard was `class_exists($class)`, the directory `src/Teleframe/Mirror/Models/` holds 228 models, 3 traits AND one ordinary class (`UnmappedEntityPeer`, `final class … extends RuntimeException` — an exception parked there on purpose), so the exception was constructed and `$model->getTable()` fataled, taking every mirror write with it. The fix was `is_subclass_of($class, Model::class)`.

That instance is fixed. THE CLASS IS NOT PREVENTED — nothing checks that a directory enumerator's guard actually excludes non-model classes.

BUILD THE PREVENTION TEST. Make it GENERAL, not a one-file assertion about MirrorIngesterFactory:
- Find every place in `src/` that enumerates a directory of PHP classes (look for `glob(` combined with `class_exists`/`ReflectionClass`/`new $class`, and any `scandir`/`DirectoryIterator` + `new $`).
- For each, assert the guard actually discriminates: the classes it would instantiate must all be the KIND the consumer needs (for model directories: Eloquent models). A `class_exists`-only guard over a directory containing any non-model concrete class is the defect this gate exists to catch.
- The check must be able to FAIL, and must be GREEN today only because the real guards are now correct.

PROOF — all three, pasted:
(a) GREEN on the current tree, naming every enumerator it inspected and the guard each one uses. I expect several; report them all rather than the one you were pointed at.
(b) RED against a PLANTED defect: temporarily weaken ONE guard (e.g. change one `is_subclass_of($class, Model::class)` back to `class_exists($class)`), paste the gate flagging it by file:line, then restore and paste green. Do this in a way you can fully revert.
(c) State plainly how many enumerators exist and how many are guarded vs unguarded. If you find an UNGUARDED enumerator that is NOT the Mirror one, that is a real latent defect — report it with file:line and do NOT change prod code unless the fix is a one-line guard; flag it instead.

CONSTRAINTS: every command carries `timeout -k 5 <secs>`. Never run the full suite. `tests/**` may use preg_* (allow-listed) — src/Teleframe/** is strictly zero-regex, so if you ever need a temporary planted edit there keep it to plain PHP. Do not commit.

Own ONLY your new test file under `tests/Mirror/` or `tests/Ingest/` and .brain/evidence/2026-10-16-prevention-directory-enumerators.md.

Reply with only: how many enumerators you found, which are guarded and which are not (file:line each), the green line, and the planted-defect red line.

I'll start by finding every directory enumerator in `src/`.

Now I'll write the prevention test.

The resolver needs to follow same-method variable assignments. Rewriting cleanly:

Now fix the var-assignment resolution to use the most recent assignment:

The simulation must use the guard's *own* predicate (parsed, alias-resolved), not the consumer's need. Rewriting:

Only one enumerator found — my class-name derivation pattern is too narrow. Relaxing it so `substr(basename($file), …)` is recognised:

Found a real bug in my own gate: `assertNotSame([], …)` fails when the array IS empty — inverted. Fixing:

Now wire the class variable and alias resolution into discovery and `needOf`:

Green on both. Now the planted defect — saving a pristine copy first for a verified revert:

Red. Now capturing what the second layer (the actual `new` + `getTable()` proof) hits, with the defect still planted:

Now restoring and verifying the file is byte-identical:

Adding an inventory method so the "how many enumerators exist" claim is machine-checked, not grep-based:

Re-running the planted defect against the final gate version, for proof that matches what ships:

Now the evidence file:

**2 directory-of-classes enumerators in `src/`, both guarded, 0 unguarded** (no latent instance of the class outside the fixed one):

1. `src/Laravel/MirrorIngesterFactory.php:621` — **GUARDED**: `class_exists` + `is_subclass_of($class, Model::class)` — 250 files, 246 admitted, 4 rejected (3 traits + `UnmappedEntityPeer`)
2. `src/Schema/Generator/SchemaRegenerator.php:432`/`:439` — **GUARDED**: `class_exists` + `is_callable([$class, 'define'])`, plus a throwing `instanceof DataDeclaration` refusal — 1 file, 1 admitted

The other 10 directory-source sites (inventory printed by the gate itself) never build a class name, so a weak *class* guard cannot defeat them. No `opendir`/`readdir` in `src/`. Gate: `tests/Mirror/DirectoryEnumeratorGuardsDiscriminateTest.php` (discovers, parses each guard with `use` aliases resolved, simulates it against the real directory, runs the consumer's `new`+`getTable()` on the admitted set; zero-discovery and unresolvable/unmodelled cases fail by name).

**Green line**
```
OK (3 tests, 509 assertions)
```

**Planted-defect red line** (planted: `is_subclass_of($class, Model::class)` → `class_exists($class)` at `src/Laravel/MirrorIngesterFactory.php:635`)
```
…/src/Laravel/MirrorIngesterFactory.php:621: guard exists is EXISTENCE-ONLY over a directory holding 1 concrete class(es) the consumer cannot use — MeRezaRezaei\Teleframe\Mirror\Models\UnmappedEntityPeer.
Failed asserting that false is true.
Tests: 1, Assertions: 3, Failures: 1.
```
Restored byte-identical (`sha256sum -c` OK, phpstan level 5 OK, `php -l` clean); no prod code changed, nothing committed. Evidence + named-but-unchanged config-driven `new $class` sites: `.brain/evidence/2026-10-16-prevention-directory-enumerators.md`.
