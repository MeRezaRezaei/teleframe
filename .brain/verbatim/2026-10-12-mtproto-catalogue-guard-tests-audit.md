You are a READ-ONLY audit probe. Repo: /home/me/Documents/projects/teleframe (PHP/Laravel MTProto library). You MUST NOT modify, create or delete ANY file in the repo. Do NOT git add/commit/push/stash/checkout. Scratch files only under /tmp/opencode/.

CONTEXT: We audit capability "V1.4 — mtproto-all". There is a DELIBERATE gap in this repo: the wire speaks Telegram MTProto LAYER 227 (EncryptedConnection::LAYER) while the schema catalogue documents LAYER 229 (TLRegistry::catalogueLayer()). This gap is INTENTIONAL and must NEVER be "fixed" — do not propose reconciling it. We only need to know whether it is properly PINNED so a future change cannot silently collapse it.

Also relevant: there are exactly 36 catalogued mtproto methods a host cannot dial by name, and exactly 34 that cannot be serialised at all (the difference being `initConnection` and `invokeWithLayer`).

YOUR SCOPE — audit the GUARD TESTS only:
1. Find and read in full:
   - tests/Schema/CatalogueBoundaryIsEnforcedTest.php
   - tests/Schema/CataloguedMethodsAreEncodableTest.php
   - any other test that asserts the layer numbers 227/229, or the 36/34 boundary, or the "families" (communities.*, ephemeral.*, auth.*FirebasePnv*, messages.*, the 11 generic envelopes, the 2 service/handshake requests).
   Use e.g. `timeout -k 5 30 grep -rln "CatalogueBoundary\|CataloguedMethodsAreEncodable\|catalogueLayer\|LAYER" tests/`
2. For EACH such test, answer:
   a. Does it pin the WIRE layer (227) and the SCHEMA layer (229) as SEPARATE asserted facts? Quote the assertion lines.
   b. Does it pin the family counts/names, or does it just trust prose? Does it RE-DERIVE them from the committed .tl sources independently, or hardcode a number that would silently rot if the schema updated?
   c. Does it pin the 36 vs 34 distinction and the delta (initConnection, invokeWithLayer)? Quote it.
3. Find any place in the TEST SUITE or in src/ prose where the OLD WRONG number (e.g. "36 catalogued entries cannot be serialized", or a bare "36" described as unserialisable) still appears. Search tests/ AND src/ AND docs/:
   `timeout -k 5 40 grep -rn "cannot be serialized\|cannot be serialised\|no TL schema signature" src/ tests/ docs/`
   Report each hit with file:line and whether it is now CORRECT or still WRONG.
4. Verify whether these guard tests actually RUN (are they in the phpunit.xml testsuite? do they have proper assertions, or are they skipped/incomplete/empty?). Quote the test method names and any markTestSkipped.
5. Try running JUST these two test files narrowly with a timeout, e.g.:
   `timeout -k 5 180 vendor/bin/phpunit tests/Schema/CatalogueBoundaryIsEnforcedTest.php tests/Schema/CataloguedMethodsAreEncodableTest.php`
   Report the actual result (pass/fail/error). If they fail, that is a CRITICAL finding — quote the failure.

RULES: A claim you did not verify by reading code is NOT a finding — label unconfirmed items UNVERIFIED. Never invent a line number; quote real code. Do NOT run the full test suite (~75 min) — only the named files.

RETURN: concise findings. (a) is the 227/229 gap pinned? yes/no + evidence. (b) are families re-derived or hardcoded? (c) is 36/34 pinned? (d) any surviving wrong number in prose, file:line. (e) actual phpunit result for the two files. Then defects with severity/file:line/claim/minimal-fix. Then VERIFIED vs UNVERIFIED split.

I'll start by locating the guard tests and the relevant assertions.

Reading the two primary guard tests in full.

Now the supporting test and other layer-asserting tests.

Now the prose sweep for surviving wrong numbers, and the phpunit wiring.

Both pass: **OK (20 tests, 4148 assertions)**. Let me verify the Client.php prose hits carry no wrong number, and confirm no skips in the two guard files.

Both guard files run clean. Here are the findings.

## (a) Is the 227/229 gap pinned as two separate facts? — **YES, three times over**

**Pinned as two separate assertions** — `tests/Schema/CatalogueBoundaryIsEnforcedTest.php:271-272`:
```php
$this->assertSame(229, EncodableBoundary::manifestLayer(), 'schema-manifest.json no longer stamps layer 229.');
$this->assertSame(227, WireSchemaCoverage::layerOf('api_full.tl'), 'The wire mirror is no longer layer 227.');
```

**Pinned as a required *difference*** — `tests/Core/MTProto/MirrorLayerLabelTest.php:53-57`:
```php
self::assertNotSame(
    EncryptedConnection::LAYER,
    TLRegistry::catalogueLayer(),
    'wire and catalogue layers are expected to differ; equality means the deliberate gap was closed somewhere',
);
```
This is the load-bearing one: it fails if anyone reconciles the layers. Backed by physical evidence at `MirrorLayerLabelTest.php:74-76` (asserts the mirror holds the **layer-229** id `#fef48f62` plus 229-only fields, i.e. the "227 mirror" label was the defect), plus `test_the_guard_can_actually_return_a_difference` (`:101`) which falsifies the comparison itself.

**Third pin, rule-level** — `tests/Schema/CataloguedMethodsAreEncodableTest.php:315-320` asserts `assertNotSame($catalogueLayer, $mirrorLayer)`.

## (b) Families: **both re-derived AND hardcoded** — deliberately belt-and-braces

- **Re-derived independently** from committed `.tl` sources: `tests/Schema/Support/EncodableBoundary.php` re-implements the loader's admissibility rule from `sources/api.tl` + `mtproto.tl` vs `api_full.tl` + `mtproto_full.tl`, using string functions only (`:74-84`). Level-1 test `CatalogueBoundaryIsEnforcedTest.php:228` asserts the derivation equals `WireSchemaCoverage`.
- **Hardcoded frozen sets by NAME**: `EXPECTED_ENVELOPES` (11, `:95-107`), `EXPECTED_SERVICE` (2, `:109-112`), `EXPECTED_NOT_IN_MIRROR` grouped by namespace (`:120-152`).
- **Namespace composition pinned**: `:356` → `['auth' => 3, 'communities' => 9, 'ephemeral' => 8, 'messages' => 3]`.
- **Membership re-verified against the mirror file directly**, not the classifier: `:368` `test_every_layer_gap_method_is_genuinely_absent_from_the_wire_mirror`.
- Plus a prose guard (`:432`) so the numbers cannot rot silently in `README.md`, `AGENTS.md`, `docs/user-client.md`, and the three src files.

A hardcoded total here would rot on schema update — that's why the *count* is separately tied to the derived catalogue size (`assertSame(823 - $unsupported, ...)`, `:266`).

## (c) Is 36 vs 34 pinned with the delta named? — **YES**

`CatalogueBoundaryIsEnforcedTest.php:537` `test_the_two_honest_counts_differ_by_exactly_the_client_built_envelopes`:
```php
$this->assertSame(self::CLIENT_BUILT_ENVELOPES, $dialableByMethods);   // :547
$this->assertSame(self::CLIENT_BUILT_ENVELOPES, $serialisable);       // :560
$this->assertSame(34, $notEncodable, 'The "no serialisable signature" figure is no longer 34.');  // :570
$this->assertSame(36, count($unsupported), 'The "cannot be dialed by a host" figure is no longer 36.'); // :574
```
with `private const CLIENT_BUILT_ENVELOPES = ['initConnection', 'invokeWithLayer'];` (`:155`). Both halves are also asserted in `CataloguedMethodsAreEncodableTest.php:213-235` (envelopes classify, stay encodable, stay client-built, stay non-synthesisable by name).

## (d) Surviving wrong numbers — **NONE FOUND**

| file:line | verdict |
|---|---|
| `src/Core/MTProto/Client.php:238-239` | **CORRECT** — "the 34 mtproto entries with no signature" |
| `src/Core/MTProto/Client.php:194-202` | **CORRECT** — explicitly documents the 36-is-DIAL / 34-is-ENCODE split and that an older comment wrongly read them as one |
| `src/Core/Methods/Methods.php:122-138` | **CORRECT** — states the split and calls itself the only place they are told apart |
| `docs/user-client.md:212-225` | **CORRECT** — carries the "One correction" paragraph distinguishing the two |
| `docs/schema/capability-method-matrix.md:169` | **CORRECT** — "the 36-dial / 34-serialise rule" |
| `tests/.../CatalogueBoundaryIsEnforcedTest.php:530,566` | **CORRECT** — guard's own docblock |
| `Client.php:231,250,275` | **CORRECT** — describes a single method's missing signature, no aggregate claim |

## (e) Actual PHPUnit result — **PASS**

```
PHPUnit 12.5.35, PHP 8.3.33, Configuration: phpunit.xml.dist
....................   20 / 20 (100%)
OK (20 tests, 4148 assertions)
```
No skips, no incomplete, no `doesNotPerformAssertions`, no `@group` in either file or in `MirrorLayerLabelTest`. Both live in the `Schema` testsuite (`phpunit.xml.dist` → `<directory>tests/Schema</directory>`), so `composer verify` runs them.

## Defects

**1. LOW — `tests/Schema/CatalogueBoundaryIsEnforcedTest.php:652-654`.** `supportedNumbers()` blanket-allows `1`, `2`, `3`:
```php
$numbers[] = 1;
$numbers[] = 2;
$numbers[] = 3;
```
Any boundary sentence in the six `PROSE_SOURCES` quoting1–3 escapes the level-3 prose check entirely — including a sentence that swapped "23" for "3", or claimed "2 families" when there are three. *Claim:* the prose guard has a 3-integer blind spot. *Minimal fix:* replace the literals with derived values, e.g. `count($families)` (=3), `count(self::CLIENT_BUILT_ENVELOPES)` (=2), `count(self::PROSE_SOURCES)` is wrong — use the actual count of the derivation-produced figures so the allowance cannot outlive the thing it allows.

**2. INFO — `tests/Schema/CatalogueBoundaryIsEnforcedTest.php:191-198`.** `PROSE_SOURCES` does not include `docs/schema/capability-method-matrix.md`, which *does* state the boundary (`:169`). It happens to be correct today, but a future edit there is unguarded. *Minimal fix:* add the path to `PROSE_SOURCES` and add a matching anchor in `$expectations` at `:473`.

**3. INFO (by design, not a defect).** `test_the_catalogue_sizes_the_prose_quotes_are_derived_from` hardcodes `823`, `185`, `229`, `227`. A legitimate schema update fails here by design — the docblock at `:254-258` says so. Confirmed consistent with the brief: this is the pin, not the rot.

## VERIFIED vs UNVERIFIED

**VERIFIED by reading code / running it:** all three layer assertions (a); the re-derivation in `EncodableBoundary` and its level-1 cross-check (b); every frozen family constant, the 9/8/3/3 composition, the mirror-absence check (b); the full 36/34/delta assertions and both `CataloguedMethodsAreEncodableTest` halves (c); all seven prose hits in (d) — I read the surrounding context of each, not just the grep line; testsuite registration and the absence of skips (e); the 20-test green run (e).

**UNVERIFIED:** I did not execute `composer verify` or any suite beyond the two named files (per instruction), so I cannot report whether any *other* test regresses if these numbers move. I did not read `WireSchemaCoverage.php`, `TLRegistry.php`, or `Methods.php` bodies beyond the lines quoted — the classifier's *internal* correctness rests on `EncodableBoundary` agreeing with it, which is a consistency check between two implementations, not proof either matches `bin/generate-method-schema.php`. I did not audit `GenericRequestEnvelopeRegistryTest`, which by filename may carry overlapping envelope claims outside the two files in scope.
