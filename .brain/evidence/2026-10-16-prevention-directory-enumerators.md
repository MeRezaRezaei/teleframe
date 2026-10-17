# 2026-10-16 — Prevention gate: directory-of-classes enumerators and their guards

## The friction class

Code enumerates a directory of classes (glob / scandir / DirectoryIterator), turns
each filename into an FQCN, and applies a guard that reads as sufficient but does
not discriminate.

`class_exists()` is the trap: it is **FALSE for a trait** — which is why trait and
concern files get skipped and the guard *looks* like it filters — but **TRUE for an
ordinary class**.

Live instance (already fixed in the working tree, not by this work):
`src/Laravel/MirrorIngesterFactory.php:616-644`. It enumerates
`src/Teleframe/Mirror/Models/` (250 files: 246 Eloquent models, 3 traits, 1
ordinary class), instantiated every class `class_exists()` admitted, and read
`getTable()` on it. `UnmappedEntityPeer` (`final class … extends RuntimeException`,
parked there on purpose) was constructed and `->getTable()` fataled, taking every
mirror write with it. Fixed by `is_subclass_of($class, Model::class)`.

**The instance is fixed. The class was not prevented** — nothing in `src/` checked
that an enumerator's guard actually excludes non-model classes. This is that check.

## The gate

`tests/Mirror/DirectoryEnumeratorGuardsDiscriminateTest.php` — three tests.

It is **general, not a one-file assertion**. Nothing in it names the Mirror factory
or the models directory. It DISCOVERS every directory-of-classes enumerator in
`src/`, then judges each one:

1. **Discovery** — every `src/**/*.php`, every `foreach` header whose source is a
   directory call (directly, `glob($dir.'/*.php') ?: []`, or through a variable
   assigned one 4 kB earlier, `$files = glob(...); foreach ($files as $f)`), whose
   body builds a class name from the filename and then consumes it.
2. **Guard extraction** — comments are stripped (so an explanatory comment cannot be
   mistaken for code), the guard region is the text before the first consumer call,
   `use` aliases are resolved (`Model::class` → `Illuminate\Database\Eloquent\Model`),
   and existence predicates are kept apart from kind predicates (`is_subclass_of`,
   `is_a`, `instanceof`, `is_callable`, `method_exists`). An `instanceof` is counted
   as a guard on the CLASS only when its operand is the enumerated variable — the
   same keyword applied to a returned value (`$declaration instanceof DataDeclaration`)
   is a contract on the result, not a filter.
3. **Consumer requirement** — derived from the operation the loop body performs on
   the class (`getTable()` / `::query()` / `forceFill()` / `getKey()` → an Eloquent
   model; `::define()` → a declaration contract), **never from the guard**, so the
   check cannot be satisfied by restating the guard.
4. **Simulation** — the guard as written is re-evaluated for real against the real
   directory; the classes it admits are then put through the consumer's operation.
   For a model enumerator that means `new $class` + `getTable()`: the exact pair
   that fataled.
5. **Trip-wires** — (a) an existence-only guard over a directory that holds a
   concrete class the consumer cannot use fails, even while nothing is admitted yet;
   (b) whatever the guard admits must be usable.

**It cannot pass vacuously.** Zero discovered enumerators fails. An unresolvable
directory expression, an unreadable class prefix, an unmodelled consumer operation,
or a directory that yields no files each fail by name: a lookup that did not happen
is never treated as a lookup that found nothing clean.

---

## (a) GREEN on the current tree

```
$ timeout -k 5 180 vendor/bin/phpunit tests/Mirror/DirectoryEnumeratorGuardsDiscriminateTest.php

--- directory-of-classes enumerators in src/ ---
…/src/Laravel/MirrorIngesterFactory.php:621       guard=exists+subclass_of(Illuminate\Database\Eloquent\Model) DISCRIMINATING  dir=Models/*.php                  files=250 admitted=246 rejected=4
…/src/Schema/Generator/SchemaRegenerator.php:439   guard=exists+callable(define)                                    DISCRIMINATING  dir=Declarations/*Declaration.php files=  1 admitted=  1 rejected=0

--- every directory-source call site in src/ (12 total) ---
…/src/Laravel/Console/SchemaUpdateCommand.php:150          file   glob              foreach (glob($dir.'/*') ?: [] as $file) {
…/src/Laravel/MirrorIngesterFactory.php:621               CLASS  glob              foreach (glob($dir.'/*.php') ?: [] as $file) {
…/src/Schema/Generator/SchemaRegenerator.php:60            file   glob              $files = glob(rtrim($dir, '/').'/*.tl');
…/src/Schema/Generator/SchemaRegenerator.php:137           file   glob              $files = glob(rtrim($schemasDir, '/').'/*.tl');
…/src/Schema/Generator/SchemaRegenerator.php:141           file   glob              $tdl = glob(rtrim($schemasDir, '/').'/*.tdl');
…/src/Schema/Generator/SchemaRegenerator.php:316           file   glob              $existing = glob($dir.'/*.php') ?: [];
…/src/Schema/Generator/SchemaRegenerator.php:432           CLASS  glob              $files = glob($dir.'/*Declaration.php');
…/src/Schema/Generator/SchemaRegenerator.php:556           file   glob              $onDisk = count(glob($modelDir.'/*.php') ?: []);
…/src/Schema/Generator/SchemaRegenerator.php:636           file   DirectoryIterator new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS),
…/src/Schema/Generator/TeleframeSchemeLoader.php:98        file   glob              if (glob($packageSources.'/*.tl') !== []) {
…/src/Teleframe/Backup/BackupRunner.php:1025               file   DirectoryIterator new \RecursiveDirectoryIterator($path, \FilesystemIterator::SKIP_DOTS),
…/src/Teleframe/Backup/Restorer.php:186                    file   DirectoryIterator new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS),
.                                                                        3 / 3 (100%)

Time: 00:00.392, Memory: 44.50 MB

OK (3 tests, 509 assertions)
```

Every enumerator it inspected, and the guard each uses:

| # | enumerator | guard | files | admitted | rejected |
|---|------------|-------|-------|----------|----------|
| 1 | `src/Laravel/MirrorIngesterFactory.php:621` (`modelClassFor`) | `class_exists` + `is_subclass_of($class, Model::class)` | 250 | 246 | 4 (3 traits + `UnmappedEntityPeer`) |
| 2 | `src/Schema/Generator/SchemaRegenerator.php:432`/`:439` (`dataDeclarations`) | `class_exists` + `is_callable([$class, 'define'])`, plus a throwing `instanceof DataDeclaration` refusal on the returned object | 1 | 1 | 0 |

509 assertions: 246 models constructed and `getTable()` read, plus 1 declaration
contract checked.

## (b) RED against a PLANTED defect

Temporarily weakened **one** guard — `src/Laravel/MirrorIngesterFactory.php:635`,
`is_subclass_of($class, Model::class)` → `class_exists($class)` — the exact revert
that caused the outage. Plain PHP, no regex, reversible by a single exact
replacement (a pristine copy was taken first, sha256 recorded).

```
$ timeout -k 5 180 vendor/bin/phpunit --filter test_every_directory_enumerator_guard_actually_discriminates tests/Mirror/DirectoryEnumeratorGuardsDiscriminateTest.php

1) …\DirectoryEnumeratorGuardsDiscriminateTest::test_every_directory_enumerator_guard_actually_discriminates
…/src/Laravel/MirrorIngesterFactory.php:621: guard exists is EXISTENCE-ONLY over a directory holding 1 concrete class(es) the consumer cannot use — MeRezaRezaei\Teleframe\Mirror\Models\UnmappedEntityPeer.
  enumerated dir : …/src/Teleframe/Mirror/Models/*.php
  consumer needs : an Eloquent model — the loop body calls ->getTable() on the admitted class
  fix            : guard the KIND (e.g. is_subclass_of($class, Illuminate\Database\Eloquent\Model::class)), not existence.
  why it looked fine: an existence-only guard is FALSE for a trait, so parked traits/concerns are skipped
                           — the trait skip is what read as evidence of filtering.

Failed asserting that false is true.
…/tests/Mirror/DirectoryEnumeratorGuardsDiscriminateTest.php:240

FAILURES!
Tests: 1, Assertions: 3, Failures: 1.
```

The gate names it by `file:line` (`:621`, the enumeration line) and names the exact
class that defeats it.

The production fatal the planted guard restores, reproduced with the same loop shape
(246 model tables written, then):

```
FATAL (production shape, planted guard): Error: Call to undefined method MeRezaRezaei\Teleframe\Mirror\Models\UnmappedEntityPeer::getTable()
```

**Restore, verified:**

```
$ cp /tmp/tf-prevention/MirrorIngesterFactory.php.orig src/Laravel/MirrorIngesterFactory.php
$ sha256sum -c /tmp/tf-prevention/orig.sha256
src/Laravel/MirrorIngesterFactory.php: OK          # 951084c1e5df646b8b8bd72e8ecd09fe0453efa1d3d343d1d1ed354b4b400f1f
$ php -l src/Laravel/MirrorIngesterFactory.php
No syntax errors detected
$ vendor/bin/phpstan analyse --level=5 --no-progress src/Laravel/MirrorIngesterFactory.php
 [OK] No errors
```

**Green again after restore** — same run as (a): `OK (3 tests, 509 assertions)`.

No production code was changed by this work. `src/Laravel/MirrorIngesterFactory.php`
is byte-identical to the tree as found (`sha256sum -c` passes).

## (c) How many enumerators, and how many guarded

**Two directory-of-classes enumerators exist in `src/`. Both are guarded. Zero are
unguarded, so there is no latent instance of this class outside the fixed one.**

1. `src/Laravel/MirrorIngesterFactory.php:621` — GUARDED
   (`class_exists` + `is_subclass_of($class, Model::class)`, the fixed one).
2. `src/Schema/Generator/SchemaRegenerator.php:432`/`:439` — GUARDED
   (`class_exists` + `is_callable([$class, 'define'])`, plus a throwing
   `instanceof DataDeclaration` refusal on the returned object).

The other 10 directory-source call sites (full inventory printed by the gate) are
directory uses that never build a class name, so a weak *class* guard cannot defeat
them: `.tl`/`.tdl` scheme parsing (`SchemaRegenerator.php:60,137,141`), migration
pruning (`:316`), model-count bookkeeping (`:556`), the output-tree wipe
(`:636`), the `.tl` presence probe (`TeleframeSchemeLoader.php:98`), scratch-dir
cleanup (`SchemaUpdateCommand.php:150`), and backup payload walking
(`BackupRunner.php:1025`, `Restorer.php:186`).

Swept and ruled out by hand as non-enumerators:

- **No `opendir` / `readdir` anywhere in `src/`** (`rg` over `src/` — zero hits).
- `src/Teleframe/Message/MessageCompiler.php:179` — `include $path` of a template,
  no class derivation.
- `src/Teleframe/Message/FilesystemCache.php:172` — iterates
  `$this->filesystem->files()`, collecting paths; no class derivation.
- `new $fqcn` at `src/Schema/Eloquent/PeerResolution.php:81`,
  `src/Teleframe/Stage/StageFormRequest.php:41`,
  `src/Laravel/Providers/TeleframeServiceProvider.php:138`,
  `src/Laravel/StoreBackupServiceProvider.php:614`, `src/Core/Methods/Methods.php:265`,
  `src/Core/Support/TerminalQr.php:35`,
  `src/Teleframe/Store/Schedules/Worker/TemporalWorker.php:432-435` — all driven by a
  config value, a hardcoded map or a catalog array, **not** by a directory, so the
  friction class does not apply. (Noted, not changed: several of those use a
  `class_exists`-shaped guard on a *configured* class name. That is a different
  shape from this friction class — the class name comes from an operator-supplied
  config value, not from a file the enumerator chose — so it is flagged here and
  left alone rather than silently folded into this gate.)

## Cost

One test file, `tests/Mirror/` (a registered suite). 3 tests, 509 assertions,
**0.4 s**. It constructs 246 Eloquent models per run (no DB connection) because
that is precisely the operation under test — reading `getTable()` is the only way to
prove the guard admits only something with a table. Every command used
`timeout -k 5`. The full suite was never run.

## Known limits of this gate (stated, not hidden)

- The consumer operations it models are `getTable()`, `::query()`, `forceFill()`,
  `getKey()` and `::define()`. A directory enumerator consuming classes some other
  way **fails by name** ("unmodelled consumer operation") rather than being skipped —
  it will need the vocabulary extended, and that failure is the loud kind.
- A directory expression built from something other than `__DIR__`, `dirname(__DIR__,
  N)`, a literal or a same-method variable is unresolvable and **fails by name**.
- Path resolution scans 4 kB backwards for a variable's assignment; a `$var` assigned
  further away, or from a method parameter, is unresolvable and fails by name.
- A trait/interface/enum parked in an enumerated directory is reported as `rejected`
  and is not flagged — it is the existence-only guard's blindness to traits that
  created the false confidence, not a defect in itself.