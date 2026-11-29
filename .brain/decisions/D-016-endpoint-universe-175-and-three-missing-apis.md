# D-016 — the endpoint universe is 175, not 178, and three plan APIs did not exist

**Level:** L1 (`endpoint-coverage-l1`), 2026-10-04
**Lane:** Phase 2 / Task 2.1 of `docs/superpowers/plans/2026-10-04-endpoint-coverage-and-mysql-truth.md`

Four decisions the plan did not make, each forced by a measurement. Every number below was
measured in this lane, on this tree, with the command shown.

## D-016.1 — the declared universe is 175 constructors, and the plan's 178 is a LINE count

**The plan says** (Phase 2 preamble, and repeated in the Task 2.1 commit message template):

> the layer-227 scheme declares **178** `update*` constructors

**Measured:**

```
$ grep -cE '^update[A-Za-z0-9_.]+' schema/sources/TL_telegram_v227.tl
178
```

That counts LINES. The difference between 178 and the constructor count is **methods**, not
constructors:

```
$ php -r '… walk $scheme->types() and $scheme->methods() …'
TL lines matching ^update          : 178
  of which ctors                   : 175
  of which METHODS                 : 3     updates.getState
                                            updates.getDifference
                                            updates.getChannelDifference
  ctor group: dotted names         : 8     updates.state, updates.difference*, updates.channelDifference*
  ctor group: bare names           : 167
  of which result type `Update`    : 160   (the top-level update type)
  of which result type `Updates`   : 7
```

**Decision:** the gate's declared universe is **175**, being every constructor the parsed
scheme holds whose name starts with `update`. The generated document prints the full
decomposition so the difference from 178 is visible without re-running anything.

**Alternatives considered:**

- *Assert 178 and add the 3 methods to an exclusion list.* Rejected: the brief forbids
  excluding things to make a count agree, and an RPC method is not an endpoint — it is not a
  thing that can ever arrive in an update frame.
- *Assert 167 (bare names only).* Rejected: the plan's own filter is
  `str_starts_with($name, 'update')` over parsed constructor names, and 8 real constructors
  (`updates.state`, `updates.difference`, …) satisfy it. Dropping them would be a second,
  quieter exclusion.
- *Count raw TL lines in the gate.* Rejected: that is precisely the blindness this class
  exists to stop — a text count cannot tell a constructor from an RPC function.

**What would make this wrong:** if the scheme were ever to be walked from a source other
than `TlScheme::types()` — e.g. a future `constructors()` accessor on `TlScheme` that merges
in methods. The gate walks `types()` explicitly and the doc prints both numbers, so a drift
between them becomes visible in the document rather than silent.

## D-016.2 — `TlScheme::constructors()` does not exist; `TlScheme` is in `…\Generator\Model\`

**The plan's** test and class both `use …\Schema\Generator\TlScheme` and call
`$scheme->constructors()` expecting a flat ctor map keyed by name.

**Measured:** `grep -rn 'class TlScheme' src/` →
`src/Schema/Generator/Model/TlScheme.php:8`. Its public surface is `ensureType`, `addType`,
`addConstructor`, `removeConstructor`, `addMethod`, `types()`, `methods()`, `counts()`. There
is no `constructors()`. `TlType::constructors()` exists and IS keyed by ctor name
(`$this->constructors[$c->name] = $c`), and `TlScheme::counts()` itself sums
`constructors()` across types — confirming the flat map is meant to be walked from `types()`.

**Decision:** walk `$scheme->types()` → `array_keys($type->constructors())`. No exclusion
list, no accessor invented.

**Alternatives considered:** adding a `constructors()` method to `TlScheme`. Rejected — it is
a public API change to a class outside this lane's five owned files, and the walk is two
lines.

## D-016.3 — `MirrorCatalog::nestedSources()` returns a flat `list<MirrorNestedSource>`

**The plan's** classifier does:

```php
foreach ($catalog->nestedSources() as $parentCtor => $sources) {
    foreach ((array) $sources as $source) {
        $tl = is_array($source) ? ($source['tl'] ?? null) : $source;
```

**Measured:** `nestedSources(): list<MirrorNestedSource>`. Iterating it as an associative map
yields integer keys and `MirrorNestedSource` objects; `(array) $object` yields its property
array, so `$source['tl']` is always null and the `nested-source` bucket would have been
**silently empty for the wrong reason** — a gate that cannot fail.

A `MirrorNestedSource` carries `tfName`, `parentTlType`, `field`, the resolved `TlParam`, and
`parentCtors()`. It never names the carried object's constructor.

**Decision:** derive the carried ctors from the source's resolved param type — the
constructors of `$source->param->baseType()` in the same scheme.

**Alternatives considered:**

- *Keep the plan's loop.* Rejected: it produces a silent zero (see above) and reads like
  coverage that is real.
- *Treat the nested source's `tfName` as if it named the ctor.* Rejected: `tfName` is a table
  name (`tf_channel_participants`), not a constructor (`channelParticipant`).

## D-016.4 — `root-fact = 0` and `nested-source = 0`, and that is the honest answer

**Measured** from the loaded catalog:

```
rootFact update ctors                        : 0
catalog update-named nested-source declarations: 32 declared nested sources, 0 carrying an update* ctor
```

The plan's Phase 2 preamble cites "**9** are named anywhere in mirror-catalog.json". Measured,
those 9 are:

```
updateChannelParticipant  updateDialogFilter  updateEncryption  updateNewQuickReply
updatePeerWallpaper       updatePhoneCall     updateQuickReplies  updateStory  updateTheme
```

and they are the **parent constructors** of the nested-source declarations whose
`parentTlType` is `Update` — *not* tables' own row types. No catalog entry declares any
`update*` constructor in its `ctors` list, so `root-fact` is genuinely 0.

**Decision:** report 0, 0, 0, 175 and support both zeros with in-document measurements so a
reader cannot mistake them for stubs. The generated doc prints the number of `update*` ctors
found across all entry `ctors` lists (0) and the number of declared nested sources (32).

**Alternatives considered:**

- *Classify the 9 as `nested-source` because the catalog does model something under them.*
  Rejected: the kind is defined as "the constructor appears as a `tl` in some catalog entry's
  `sources` walk" — i.e. the ctor is the CARRIED object. They are the parent. Calling them
  nested-source would overstate coverage in exactly the direction the gate exists to prevent.
- *Widen `log-only` to soak up the difference.* Rejected by the plan and by the brief:
  manufacturing coverage. `log-only` stays 0.
- *Add a fifth kind for "reachable only nested under a non-update parent".* Rejected: the set
  is closed, and no gate may widen a closed set to make numbers look better. The population is
  instead measured (8 ctors: `updates`, `updatesCombined`, `updatesTooLong`, `updateShort`,
  `updateShortMessage`, `updateShortChatMessage`, `updateShortSentMessage`, `updates.state`)
  and recorded in the document's Honest Limits as a Phase 3 question.

## D-016.5 — the plan's generator would have exited 2 on every invocation

**The plan's** generator does `array_diff($argv, ['--check'])` without slicing off `$argv[0]`,
which is this script's own path. Measured before the fix:

```
$ php bin/generate-endpoint-coverage.php
usage: php bin/generate-endpoint-coverage.php [--check]
EXIT=2
```

So the plan's own Step 7 staleness gate could never have passed — the generator rejects
`--check` as an unknown flag.

**Decision:** `array_slice($argv, 1)` first. `EndpointCoverageDocIsCurrentTest` covers this
from both sides: `--check` must exit 0 on a current document, and an unknown flag must exit 2.

## D-016.6 — two gates the plan did not ask for, added because they are the difference between a gate and a formality

1. **Non-vacuity on the converse direction.** `test_the_classification_covers_every_ctor_the_catalog_names`
   measured ZERO iterations on this tree (no entry declares an `update*` ctor), which PHPUnit
   reported as *risky*. Asserting that the scan found ctors at all (`assertGreaterThan(0, …)`)
   proves the loop ran against the real catalog and arms the per-ctor assertions automatically
   the day the catalog grows one. This is not weakening an assertion — the plan's version
   could not fail, which is the failure mode the plan's Global Constraints forbid.
2. **`--check` is read-only.** `test_the_generator_writes_no_file_when_checking` captures the
   document's bytes and mtime around a `--check` run. A `--check` that rewrote what it checks
   would make the staleness assertion self-healing.
3. **The kind set is closed, enforced at runtime.** phpstan flagged `($counts[$e['kind']] ?? 0)`
   as a dead branch (the four literal keys always exist). Rather than delete the guard, it now
   throws a `LogicException` naming the offending ctor — the difference between a closed set
   documented in a comment and a closed set that fails loudly.