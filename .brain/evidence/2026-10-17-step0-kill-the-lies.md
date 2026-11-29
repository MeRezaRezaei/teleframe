# Step 0 — Kill the lies — applied to Teleframe's suite

Run 2026-10-17, against `brain-test-smells` §2 step 0 (the hub `brain-testing`
routes "is this test any good?" here). This is the first application of the
skill the operator built from this session's Firecrawl research.

## Why step 0 and not step 2

The review procedure is deliberately **unblocking order, not severity order**, and
it says *stop reporting at the first open step*. Step 0 is open: this suite
carries assertions that observe nothing. Until those are gone, no later number is
trustworthy — density, failure counts, "which tests are weak" all measure the
wrong thing. Optimising slow tests (step 5) before this is optimising a number
that is not real.

## The step 0 pass found a false accusation first — mine

A scanner reported **176 test methods as assertion-free**. Reading the first one:

```php
// tests/Backup/BackupStalenessTest.php
public function test_status_fails_and_names_the_age_when_the_manifest_is_stale(): void
{
    $this->useVault(self::manifestAged(40));
    $this->artisan('teleframe:backup', ['action' => 'status'])
        ->expectsOutputToContain('age_hours:40, max_age_hours:24')
        ->expectsOutputToContain('STALE: the newest manifest for set=default is 40 h old, over the 24 h bound')
        ->assertExitCode(1);
}
```

That asserts three things perfectly well. The scanner's pattern was
JS/Python-shaped (`assertEquals`, `pytest.mark`) and missed Laravel's fluent
vocabulary. Adding `expectsOutput|assertExitCode|expectsTable|assertSuccessful|…`
dropped the count to **130**.

**Recorded because this is the second time this session a grep-shaped number was
presented as a finding.** The first was the 1.7 assertion-density figure, which
was a four-file spot check against a real 2.07. Both were caught the same way:
by reading the file instead of trusting the instrument. The corpus says this
itself — the grep pass is *a floor, not a ceiling*, and a suite whose assertions
use another vocabulary reads as assertion-free when it is not.

## The real finding: padded assertions

Verified by reading the source, not inferred from the count.

| pattern | occurrences | files |
|---|---|---|
| `$this->addToAssertionCount(1)` | 11 | 7 |
| `self::assertTrue(true)` | 9 | 7 |
| `assertTrue(1 === 1)` | 0 | — |
| `assertSame($x, $x)` | 39 | (mostly legitimate — two *different* objects' values; see the earlier audit) |

**20 padded assertions.** Both patterns are the same smell in two costumes: a
test inflating its assertion count while observing nothing.

Verified instances:

```php
// tests/Core/Wire/EncryptedConnectionTest.php::test_close_is_idempotent
$conn->close();
$conn->close();
$this->addToAssertionCount(1);   // <- observes nothing
```

This test is not worthless — a throw on the second `close()` would fail it. But
nothing observes the **result** of closing twice, which is the behaviour the name
claims. That is the gap.

```php
// tests/Schema/Mirror/MirrorCoreCoverageTest.php
$this->catalog->assertInvariants();
self::assertTrue(true);          // <- trivially true
```

Here the real assertion is "must not throw", and the trivially-true assert adds
nothing while inflating the density figure.

## Why this class is not pedantry

This repository shipped a real Telegram protocol defect through a green suite:
the `messageEntityPre` length included trailing whitespace, and the tests
recomputed the expected value with the same primitive they were checking — Beck's
*copying computed values*. The suite passed. Padded assertions are the same
failure one level down: **an assertion that cannot fail is an assertion that
never will.** A suite whose assertion count is partly fabricated cannot be used
as evidence, which is the whole question the hub exists to answer.

## Correction this forces on the earlier audit

`.brain/evidence/2026-10-17-audit-handler-tests.md` measured **2.07 assertions
per test method** across 185 methods in `tests/Handler` and concluded the real
defect was **shape** — "many narrow assertions, 51 methods carry three or more" —
rather than count.

That conclusion stands but needs a sharper edge: **some of those 2.07 are fake.**
`tests/Handler/FakeRunningModeTest.php` is on the padded list in spirit — my
earlier audit named `FakeRunningModeTest.php:117` as the worst offender because it
asserts a flag the fake increments *upstream* of the behaviour it claims to
verify. That is the same defect wearing a different name: the count goes up, the
observation does not happen.

So the density number is a *floor on real assertions*, not a measure of them.
Any future density work must subtract the padded assertions first, or it will
optimise the wrong thing.

## Dispositions (per the skill: verdict per test, never a count)

- `assertTrue(true)` after a "must not throw" call → **delete the line.** The
  throw is the assertion.
- `addToAssertionCount(1)` → **replace with a real assertion** about observable
  state. Deletion alone is wrong here, because it would leave a genuinely
  assertion-free test passing silently — converting a lie into a hole.
- A test that cannot be given a real assertion → **report it, do not invent one.**

## Proof obligation

Every replacement must be **observed failing** before it is believed. Plant the
defect, paste the red, restore, paste the green. An assertion that cannot be
made red is another fake one, and this session already caught that trap once — a
trip-wire plant that passed because it was self-defeating was discarded and
rebuilt rather than reported as proof.

## NOT IN CORPUS

The skill lists material it does not hold. Relevant here: **Test Data Builder,
Lazy Test, Long Setup, and Uncommunicative Name** are named but their captures
are dead. Where a review needs one of those, the corpus is silent and the reason
must be argued from the behaviour under its real name, not attributed to a
pattern name the corpus cannot support.