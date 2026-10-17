# F15-1 — the wire contract never reached the two login services

Date: 2026-10-16 · Lane: single focused fix · Status: **fixed, gates green**

## The defect

`PassportServiceProvider::registerWire()` binds `PassportSupport::WIRE_KEY` →
`UserScopePassportWire`, and four family services (`AuthorizationImporter`,
`AuthorizationExporter`, `PassportProfileFetcher`, `AuthorizationFormService`)
do receive it. **The two login services did not.** Both constructors accept
`documents:` and `wire:`, and neither call site passed either, so:

```php
// src/Teleframe/Passport/PassportLoginService.php:380-383
$resolver = $this->documents
    ?? new PassportDocumentResolver(null, $this->wire);   // $this->wire === null
```

and the mirror of the same fallback in `PassportAnonymousLoginService.php:479-480`.

Consequence: `PassportDocumentResolver::download()` (`:362-370`) takes its
`$wire === null` branch and **every §4 FILE slot refuses
`PassportDocumentRefusal::WIRE_UNAVAILABLE`** — "no passport wire seam is
bound, so the file cannot be downloaded (bind teleclient.passport.scope)" —
in an install where the host had bound that scope correctly. The §4 file
half was unreachable from the container, while the four family services and
`PassportWireLogin` (which go through `AuthorizationImporter`) worked. The
refusal was indistinguishable from a host that had configured nothing.

## Path note

The audit cites `src/Laravel/Providers/PassportServiceProvider.php`. That
directory exists but holds only `TeleframeServiceProvider.php`; the file is
**`src/Laravel/PassportServiceProvider.php`**, and its line numbers match the
audit exactly (`registerAnonymousLogin`'s `new PassportAnonymousLoginService`
at :378-402, `registerService`'s `new PassportLoginService` at :413-424). Only
the directory prefix in the audit was stale; the two call sites it names are
the two that were changed.

## The diff

One file, `src/Laravel/PassportServiceProvider.php`, +18 lines, no deletions,
no signature changes — both constructors already accepted the argument.

```diff
@@ registerAnonymousLogin(), the new PassportAnonymousLoginService(...) @@
                 onLogin: self::hostLoginRide($app),
+                // The §4 FILE download seam, so a document slot resolves
+                // instead of refusing WIRE_UNAVAILABLE. Omitting it left the
+                // service's documentCoverage() building
+                // `new PassportDocumentResolver(null, null)` — every file
+                // slot named WIRE_UNAVAILABLE even in an install whose scope
+                // was bound correctly. `documents:` stays null on purpose: the
+                // service's own fallback builds the resolver FROM this wire
+                // and materialises the key per run, so nothing resolves a PEM
+                // at container time.
+                wire: $app->make(PassportSupport::WIRE_KEY),
             );
@@ registerService(), the new PassportLoginService(...) @@
                 onLogin: self::hostLoginRide($app),
+                // The §4 FILE download seam — the SAME reason, and the SAME
+                // shape, as the anonymous service: without it this service's
+                // documentCoverage() builds its resolver with a null wire and
+                // every file slot refuses WIRE_UNAVAILABLE. The wire is inert
+                // by construction — UserScopePassportWire takes a nullable
+                // scope and refuses inside call(), so handing it over cannot
+                // turn a silent failure into a boot failure.
+                wire: $app->make(PassportSupport::WIRE_KEY),
             );
```

**Why `wire:` and not `documents:`.** The service's own fallback —
`$this->documents ?? new PassportDocumentResolver(null, $this->wire)` — is the
shipped per-run construction: it keeps the key materialisation lazy
(`$resolver->withPrivateKey($this->keys->key())` inside the run), and
`PassportDocumentResolver::withPrivateKey()` returns a copy carrying **this**
wire. Injecting a pre-built `documents:` as well would be a second source of
truth for the same seam, able to disagree with `$this->wire`. Passing the wire
is the whole fix; the resolver follows from it by the class's own design.

**Why this cannot turn a silent failure into a boot failure.**
`UserScopePassportWire::__construct()` (`:38-41`) takes
`?UserAccountScope $scope = null` and refuses inside `call()` (`:49-56`), so a
scope-less install resolves the seam and fails loudly **on the first document
call**, which is exactly where the previous `WIRE_UNAVAILABLE` refusal sat. No
new throw is reachable at register/boot: both call sites are inside `singleton`
closures, so the seam is resolved on first use, not at boot.

## Gates

### Required gate 1 — `timeout -k 5 180 vendor/bin/phpunit tests/Passport/`

```
PHPUnit 12.5.35 by Sebastian Bergmann and contributors.

Runtime:       PHP 8.3.33
Configuration: /home/codeh/Documents/projects/teleframe/phpunit.xml.dist

...............................................................  63 / 417 ( 15%)
............................................................... 126 / 417 ( 30%)
............................................................... 189 / 417 ( 45%)
............................................................... 252 / 417 ( 60%)
............................................................... 315 / 417 ( 75%)
............................................................... 378 / 417 ( 90%)
.......................................                         417 / 417 (100%)

Time: 00:09.208, Memory: 63.00 MB

OK (417 tests, 1983 assertions)
EXIT=0
```

`tests/Passport/` exists, so the fallback branch (narrowest single file) was
not needed.

### Required gate 2 — `timeout -k 5 180 vendor/bin/phpstan analyse --level=5 --no-progress src/Laravel/Providers`

```
Note: Using configuration file /home/codeh/Documents/projects/teleframe/phpstan.neon.dist.

 [OK] No errors

EXIT=0
```

That directory contains only `TeleframeServiceProvider.php`, so the changed
file was also analysed on its own, because "green on a directory that does not
contain my change" is not evidence about my change:

```
$ timeout -k 5 180 vendor/bin/phpstan analyse --level=5 --no-progress src/Laravel/PassportServiceProvider.php
Note: Using configuration file /home/codeh/Documents/projects/teleframe/phpstan.neon.dist.

 [OK] No errors

EXIT=0
```

### Gate 3 — the two container-composing flow suites (not requested; the change IS container composition)

```
$ timeout -k 5 180 vendor/bin/phpunit tests/Laravel/Http/Dashboard/PassportLoginFlowTest.php
OK (19 tests, 146 assertions)
EXIT=0

$ timeout -k 5 180 vendor/bin/phpunit tests/Laravel/Http/Dashboard/PassportAnonymousLoginFlowTest.php
OK (27 tests, 305 assertions)
EXIT=0
```

Full suite and `composer verify` were NOT run (AGENTS.md: CI owns them).

## The behaviour gate: a document slot now resolves

A green suite proves nothing was broken; it does not prove the FILE slot
reaches the seam. So the fix was measured, not asserted. A throwaway probe was
written **outside the repo** (`/tmp/f15-1-probe/F15OneWireBindingProbeTest.php`,
nothing added under `tests/`). It boots the real provider on testbench, binds
`teleclient.passport.scope` as documented, seals a real §4 file with
`SpecCredentialFactory` against a per-run RSA keypair, and then:

1. reflects `wire` on both container-resolved login services,
2. drives `PassportLoginService::documentCoverage()` — the exact method the
   audit names — over a `secureFile` front-side fixture,
3. asserts the row is a real `PassportDocument` whose `bytes()` are the
   original JPEG bytes (real `upload.getFile` dispatch through the bound
   scope, real §4 decrypt),
4. runs the **A/B control**: the same coverage through an identically
   composed service with no wire, which must reproduce `WIRE_UNAVAILABLE`.

### Observed failing — pre-fix tree (patch reverted, `git checkout --`)

```
$ timeout -k 5 180 vendor/bin/phpunit /tmp/f15-1-probe/F15OneWireBindingProbeTest.php
PHPUnit 12.5.35 by Sebastian Bergmann and contributors.

Runtime:       PHP 8.3.33
Configuration: /home/codeh/Documents/projects/teleframe/phpunit.xml.dist

F                                                                   1 / 1 (100%)

Time: 00:00.146, Memory: 51.00 MB

There was 1 failure:

1) MeRezaRezaei\Teleframe\Tests\Passport\F15OneWireBindingProbeTest::test_both_login_services_receive_the_wire_and_a_file_slot_resolves
F15-1: PassportLoginService still has wire===null
Failed asserting that null is not null.

/tmp/f15-1-probe/F15OneWireBindingProbeTest.php:105

FAILURES!
Tests: 1, Assertions: 4, Failures: 1.
EXIT=1
```

The gate was watched red, so its green is a measurement rather than a claim.

### Observed passing — fixed tree (patch re-applied)

```
$ timeout -k 5 180 vendor/bin/phpunit /tmp/f15-1-probe/F15OneWireBindingProbeTest.php
PHPUnit 12.5.35 by Sebastian Bergmann and contributors.

Runtime:       PHP 8.3.33
Configuration: /home/codeh/Documents/projects/teleframe/phpunit.xml.dist

.                                                                   1 / 1 (100%)

Time: 00:00.139, Memory: 51.00 MB

OK (1 test, 13 assertions)
EXIT=0
```

All 13 assertions passed, including both `wire` non-null checks, the identity
`assertSame($app->make(PassportSupport::WIRE_KEY), $loginWire)` /
`assertSame($loginWire, $anonWire)`, the byte-for-byte `PassportDocument`
resolution of the front_side FILE, and the A/B control reproducing
`WIRE_UNAVAILABLE` when the wire is withheld.

## Verdict

Both `new PassportLoginService(...)` and `new PassportAnonymousLoginService(...)`
now receive `wire: $app->make(PassportSupport::WIRE_KEY)`, so the container's
existing wire binding reaches the §4 file path. A §4 FILE slot now RESOLVES:
the `passport.front_side` row comes back as a real decrypted
`PassportDocument` carrying the original bytes, where it previously refused
`WIRE_UNAVAILABLE`. One file touched, 18 lines added, no other file in the
repo modified, nothing committed.

## Lane boundary

`src/Teleframe/Bus/**` and `bin/**` were not touched (another lane owns them).
No commit was made. The probe lives in `/tmp`, so it is not part of the tree —
if this behaviour should be pinned permanently, that belongs in
`tests/Passport/` (e.g. an extension of `PassportDocumentCoverageTest` that
composes through the provider), and it is deliberately left un-written here.
