# The craft of writing an individual test

**Date:** 2026-10-17 · **Scope:** the *single test* — its structure, its name, its data, its assertions,
its parameterization. Not the suite, not the pyramid, not the seam.
**Companion (already researched, not repeated here):** `2026-10-17-research-testing-discipline.md` —
which layers exist and what each proves. This file asks the narrower question: **given that a test must
exist, what does a competent engineer write inside it?**

---

## 0. THE FINDING, stated first

There is **one** structural answer, it has two spellings, and the industry has already frozen both.

- **AAA** is what the *tooling* converged on. PHPUnit's own reference names it literally:
  "**Key Concept: Arrange, Act, Assert**" — "A test that asserts a return value usually follows the
  'Arrange, Act, Assert' structure: **Arrange**: Set up all necessary preconditions and inputs;
  **Act**: Perform the action under test; **Assert**: Verify that the expected results have occurred" —
  <https://docs.phpunit.de/en/13.4/writing-tests-for-phpunit.html>.
- **GIVEN/WHEN/THEN** is what the *vocabulary* converged on, and it contributed the two things AAA lacks:
  a **grammar** for the name, and a **constraint on the number of acts**.

The synthesis that decides almost every argument in this file — *one act, many conditions* — is stated by
**two independent primary sources that also agree about why**:

| Source | The rule | Why |
| --- | --- | --- |
| Dan North, *Introducing BDD* (2009) | "What to call your test is easy: it's **a sentence describing the next behaviour** in which you are interested. **How much to test becomes moot: you can only describe so much behaviour in a single sentence.**" | A sentence is one behaviour. The *name* is the unit, so the name forces the granularity. |
| Meszaros, *Assertion Roulette* | "we break up the test into a suite of **Single Condition Tests** by teasing apart the *Eager Test*" — and "we have just succeeded in **turning one test into two and have improved our Defect Localization**" | A failed test must *localize* a defect, not merely detect it. |
| PHPUnit 13.4 | "**Ideally, each test method should only verify one aspect of the system under test.**" | Same, in the tool's own reference. |

Two load-bearing consequences follow, and they are the reason this file exists:

1. **The failure message is the test's real product.** A test is only as good as the report it emits when
   red. Meszaros names the failure mode *Assertion Roulette* — "**It is hard to tell which of several
   assertions within the same test method caused a test failure**" — and PHPUnit states the mechanics:
   "**An assertion that fails ends the execution of the test method**… The first assertion that fails is
   therefore the only failure that is reported for a test" —
   <https://web.archive.org/web/20161130205738/http://xunitpatterns.com/Assertion%20Roulette.html>,
   <https://docs.phpunit.de/en/13.4/writing-tests-for-phpunit.html>. Every rule below is downstream of that.
2. **The arrangement is part of the test, not scaffolding around it.** A setup block is not free; it is
   read before every assertion. Meszaros' *Obscure Test* is "**difficult to understand the test at a glance**",
   and its root causes include *General Fixture*, *Mystery Guest* and *Irrelevant Information* — all of which
   are things the arrangement block can cause —
   <https://web.archive.org/web/20161028045652/http://xunitpatterns.com/Obscure%20Test.html>.

---

## 1. THE ANATOMY OF A TEST

### 1.1 AAA — the canonical form, verbatim from the tool

PHPUnit 13.4 documents AAA not as folklore but as the shape of its own reference example
(<https://docs.phpunit.de/en/13.4/writing-tests-for-phpunit.html>):

```php
public function testCanBeCreatedFromValidEmail(): void
{
    // Arrange
    $string = 'user@example.org';

    // Act
    $email = Email::fromString($string);

    // Assert
    $this->assertSame($string, $email->asString());
}
```

The docs give the *reason* for one detail that is otherwise habit — hold the input in a variable rather than
repeating the literal:

> **Why**: Using one variable instead of writing the literal twice **makes it impossible for the input and
> the expected value to drift apart**

That is the whole of AAA's "arrange" discipline in one sentence: **the expected value must be derived from
the same symbol the system was fed**, never retyped. It is the cheapest defect class in unit testing
eliminated for free.

### 1.2 GIVEN / WHEN / THEN — what AAA does not carry

The Gherkin reference (Cucumber's own vocabulary spec) defines the three steps precisely, and each definition
is a rule about test code
(<https://cucumber.io/docs/gherkin/reference/>):

| Keyword | Gherkin's definition | What it constrains in code |
| --- | --- | --- |
| `Given` | "used to describe the initial context of the system… The purpose of `Given` steps is to **put the system in a known state**… If you were creating use cases, `Given`s would be your **preconditions**." | Arrange may not contain the behaviour under test. |
| `When` | "used to describe an event, or an _action_. This can be a person interacting with the system, or it can be an event triggered by another system." | **One event.** This is the "one act per test" rule in its sharpest form. |
| `Then` | "used to describe an _expected_ **outcome**, or result… An outcome _should_ be on an **observable output**… not a behaviour deeply buried inside the system (like a record in a database)." | Assert on what came *out*, not on what is inside. |

Two Gherkin clauses do real work and are quoted in full because they are the clearest published statement of
the mock-interaction anti-pattern:

> "While it might be tempting to implement `Then` steps to look in the database - **resist that temptation**!
> You should only verify an outcome that is observable for the user (or external system), and **changes to a
> database are usually not**." — same source.

### 1.3 When each is better

| | AAA | GWT |
| --- | --- | --- |
| Best for | Unit and component tests, where the reader already holds the implementation in their head. | Behaviour the reader does *not* hold — acceptance criteria, wire-level or contract-level outcomes, anything a non-author must be able to read. |
| Strength | One page of prose, no ceremony; the structure is invisible at small N. | The **name becomes a spec**. Gherkin's `Scenario` reads as English; AAA's `testFoo` does not. |
| Weakness | Says nothing about how many things to assert or how to name it. | Three lines of ceremony per test; at unit scale it is noise. |
| Sourced | <https://docs.phpunit.de/en/13.4/writing-tests-for-phpunit.html> | <https://cucumber.io/docs/gherkin/reference/> |

**The convergence is that teams use both, in different registers:** AAA as the physical shape of the method
body, GWT as the shape of the name and the count of acts. North's own account of arriving at GWT is a naming
account: "Then I came across the convention of starting test method names with the word **'should.'** This
sentence template—**The class _should_ do something**" — <https://dannorth.net/blog/introducing-bdd/>.

### 1.4 "One act per test" — what it actually means

It means **one `When`**. Three sourced corollaries, each falsifiable:

1. **Arrange is not the act.** "The purpose of `Given` steps is to **put the system in a known state**
   before the user… starts interacting with the system" — Gherkin, same source. If the arrangement calls
   the method under test, you have two acts.
2. **A second act is a new test, not a new paragraph.** Meszaros: "Sometimes, it is easier to **clone the test
   once for each test condition** and then clean up each Test Method by removing any code that is not required
   for that particular test conditions" — *Assertion Roulette*, same source.
3. **One behaviour per sentence.** North: "**you can only describe so much behaviour in a single sentence**" —
   same source.

---

## 2. NAMING RULES

### 2.1 The forms industry converged on

| Form | Shape | Sourced verdict |
| --- | --- | --- |
| `shouldX` | "The class _should_ do something" | North: "This sentence template… **means you can only define a test for the current class. This keeps you focused. If you find yourself writing a test whose name doesn't fit this template, it suggests the behaviour may belong elsewhere.**" <https://dannorth.net/blog/introducing-bdd/> |
| `testXDoesY` | AAA + the tested unit | PHPUnit/TestDox's default: "removing the `test` prefix… then converting the remainder to a sentence" — <https://docs.phpunit.de/en/13.4/testdox.html> |
| `test_<unit>_<scenario>_<expected>` | sentence-in-method-name | North reports this as his own pain point: "I was writing **increasingly cumbersome test method names** to describe this behaviour, so I considered handing it off to something else" — same source. The *response* was to extract a class, not to lengthen the name. |
| `Given/When/Then` scenario text | a full sentence | <https://cucumber.io/docs/gherkin/reference/> |

**Why the sentence form won: the runner renders it as documentation.** TestDox exists to do exactly this:
"**TestDox renders test method names as human-readable sentences.** When used together with the `--testdox`
CLI option, it provides a **behaviour-driven view of your test suite that reads like documentation**" —
<https://docs.phpunit.de/en/13.4/testdox.html>. It also defines the mechanical conversion, which is the
de-facto naming contract: `testGreetsWithName` → `Greets with name`; class `GreeterTest` → `Greeter`.
A name that does not survive that camel→sentence conversion was not a name.

### 2.2 The rule that matters: what a *failure message* must tell you

This is the only naming rule with teeth, because the name is the only thing printed when the suite is red.
North states the whole operator's procedure, sourced:

> "if I was changing code and caused a test to fail, **I could look at the test method name and identify the
> intended behaviour of the code.** Typically one of three things had happened: … *The intended behaviour was
> still relevant but had moved elsewhere. Solution: Move the test and maybe change it.* … *The behaviour was
> no longer correct; the premise of the system had changed. Solution: _Delete the test._"
> — <https://dannorth.net/blog/introducing-bdd/>

**THE RULE.** *The test name plus the assertion message must be sufficient for a reader who has never seen
the test to (a) know what behaviour broke, (b) know what the code was supposed to do instead, and (c) decide
between "fix the bug", "move the test" and "delete the test" — without opening the test body or reading the
diff.* Falsifier: a failure whose message contains only `Failed asserting that false is true`, or only a
value pair with no behaviour attached.

Meszaros gives the complement, and it is the reason `should` beats `will`/`shall`: "**`Should` implicitly
allows you to challenge the premise of the test: 'Should it? Really?'** This makes it easier to decide whether
a test is failing due to a bug you have introduced or simply because your previous assumptions about the
system's behaviour are now incorrect" — same source.

### 2.3 What makes a name *un*useful — four sourced failure modes

Meszaros' *Obscure Test* — "**It is difficult to understand the test at a glance.**" (also known as Long
Test, Complex Test, Verbose Test) — enumerates the naming-relevant causes
(<https://web.archive.org/web/20161028045652/http://xunitpatterns.com/Obscure%20Test.html>):

| Cause | The defect | Sourced definition |
| --- | --- | --- |
| **Mystery Guest** | the data lives outside the test, so cause→effect is invisible | "The test reader is not able to see the cause and effect between fixture and verification logic **because part of it is done outside the Test Method**." |
| **Hard-Coded Test Data** | literals obscure which input drives which output | "Data values in the fixture, assertions or arguments of the SUT are hard-coded in the Test Method **obscuring cause-effect relationships between inputs and expected outputs**." |
| **Irrelevant Information** | the test exposes details that don't affect the outcome | "The test is exposing a lot of irrelevant details about the fixture **that distract the test reader** from what really affects the behavior of the SUT." |
| **General Fixture** | `setUp()`/`setupStandardX()` used by many tests | "The test is building or referencing **a larger fixture than is needed** to verify the functionality in question." |

And the diagnostic value of *Obscure Test* is not tidiness — it is correctness: "it **may allow bugs to slip
through because of test coding errors hidden in the *Obscure Test***… Furthermore, **a failure of one
assertion in an Eager Test may hide many more errors that simply aren't run** leading to a loss of test
debugging data." Same source. That last clause is the empirical bridge from readability to defect-finding.

---

## 3. DATA & ARRANGEMENT

### 3.1 The ladder — four levels, each one level further from the test

| Level | Form | Cost | Sourced verdict |
| --- | --- | --- | --- |
| 0 | Literals inline in the test | lowest | Legit **when the literal is the thing under test**: hard-coded data "obscurs cause-effect relationships" — *Obscure Test*. |
| 1 | Named locals in the test (AAA Arrange) | free | PHPUnit's own reference example; and the reason to hoist is drift-elimination. <https://docs.phpunit.de/en/13.4/writing-tests-for-phpunit.html> |
| 2 | **Creation Method** — a factory with an intent-revealing name | low | "**Set up the test fixture by calling methods that hide the mechanics of building ready-to-use objects behind Intent Revealing Names.**" <https://web.archive.org/web/20161219160916/http://xunitpatterns.com/Creation%20Method.html> |
| 3 | **Object Mother / factory of standard objects** | medium, with a bill | Fowler: "An object mother is a kind of class used in testing to help create example objects"; "try to **tweak an existing one if you can** - that way the reader of the test will understand quicker" — **but** "Object Mothers do have their faults. In particular there's a **heavy coupling** in that many tests will depend on the exact data in the mothers. As a result it's **tricky should you want to change that standard data for any reason**." <https://martinfowler.com/bliki/ObjectMother.html> |

### 3.2 Before / after — the arrangement refactoring, with real code

**Before** — *General Fixture* + *Irrelevant Information*, from Meszaros' example (same source as §2.3):

```java
public void testAddItemQuantity_severalQuantity_v10() {
    //   Setup Fixture
    Address billingAddress  = createAddress("1222 1st St SW", "Calgary", "Alberta", "T2N 2V2", "Canada");
    Address shippingAddress = createAddress("1333 1st St SW", "Calgary", "Alberta", "T2N 2V2", "Canada");
    Customer customer       = createCustomer(99, "John", "Doe", new BigDecimal("30"), billingAddress, shippingAddress);
    Product  product        = createProduct(88, "SomeWidget", new BigDecimal("19.99"));
    Invoice  invoice        = createInvoice(customer);
    // Exercise SUT
    invoice.addItemQuantity(product, 5);
    // Verify Outcome
    LineItem expected = new LineItem(invoice, product, 5, new BigDecimal("30"), new BigDecimal("69.96"));
    assertContainsExactlyOneLineItem(invoice, expected);
}
```

**After** — the same test, rearranged per *Creation Method* and *Parameterized Creation Method*:

```java
public void testAddItemQuantity_severalQuantity_v10() {
    // Arrange  (mechanics hidden behind intent-revealing names)
    Product product   = aProductPricedAt("19.99");
    Invoice invoice   = anInvoiceFor(aCustomerWithAccountBalanceOf("30.00"));
    // Act
    invoice.addItemQuantity(product, 5);
    // Assert  (one expectation, stated in the test's own vocabulary)
    assertInvoiceContainsExactlyOneLineItemWithTotal(invoice, product, 5, "99.95");
}
```

The change is not cosmetic: **the postcode moved out of the test.** Nobody reading the test needs to know it
was Canadian. Meszaros' diagnosis: "Including all this unnecessary complexity within the fixture setup part
of the test can lead to *Obscure Test* and certainly doesn't help us achieve *Tests as Documentation*" —
<https://web.archive.org/web/20161219160916/http://xunitpatterns.com/Creation%20Method.html>.

### 3.3 THE RULE — when a setup block has grown too large

Three thresholds, each with a source, ordered by how cheap they are to apply:

1. **The 4-line rule (Gherkin).** "**Keep your `Background` section _short_**… The client needs to actually
   remember this stuff when reading the scenarios. **If the `Background` is more than 4 lines long, consider
   moving some of the irrelevant details into higher-level steps.**" And: "**Don't use `Background` to set up
   _complicated states_**, unless that state is actually something the client needs to know." —
   <https://cucumber.io/docs/gherkin/reference/>. A four-line shared arrangement is comprehension; a
   five-line one is not. This is a hard, memorable, and slightly arbitrary number — which is why it survives.
2. **The "more than one test needs it" rule (Meszaros).** "The most common cause of this problem is **a test
   that uses a fixture that is designed to support many tests**. Examples include the use of Implicit Setup or
   a Shared Fixture across many tests with different fixture requirements… The more diverse their needs, the
   more likely we are to creating a *General Fixture*." The prescribed cure is direction, not extraction:
   "**We need to move to a _Minimal Fixture_**… by using a **Fresh Fixture** for each test." —
   <https://web.archive.org/web/20161028045652/http://xunitpatterns.com/Obscure%20Test.html>.
   Note the warning against the cheap fix: "switching to an Immutable Shared Fixture does not fully address
   the core of this problem **since it does not help us determine which parts of the fixture are needed by
   each test**; only the parts that are modified are so identified!"
3. **The "only what affects the outcome" rule (parameterized creation).** "we should **pass only those
   attributes that are expected to affect** (or those we want to demonstrate do not affect) **the test's
   outcome** as otherwise we could be headed down the slippery slope to *Obscure Tests*" — *Creation Method*,
   <https://web.archive.org/web/20161219160916/http://xunitpatterns.com/Creation%20Method.html>.
   This is also the *hardest* and most decisive of the three: it makes the test itself the falsifier —
   remove the postcode; if the test still passes, the postcode was never part of the behaviour.

**Why a *builder* and not a *mother*.** The Object Mother problem Fowler names — "heavy coupling… tricky
should you want to change that standard data" (<https://martinfowler.com/bliki/ObjectMother.html>) — is
exactly what a **fresh, per-test, immutable, default-everything builder** avoids: the defaults live in one
place and are *overridden per call*, so a test that depends on a particular value **states that value at the
call site** instead of inheriting it. In PHP/Laravel this is built in, and its API is literally that:
`definition()` "returns the default set of attribute values", and `state()` "accepts a closure which will
receive the array of raw attributes defined for the factory and should return an array of attributes to
modify" — <https://laravel.com/docs/eloquent-factories>.

```php
// AFTER — defaults live in the factory; the test states only what it depends on.
$product = Product::factory()->make(['price' => '19.99']);   // only price is asserted
$invoice = Invoice::factory()->for($customer)->make();
```

⛔ **UNSOURCED in this file:** Meszaros' **Test Data Builder** pattern itself. `xunitpatterns.com` is
unreachable from here and the Wayback Machine has **no snapshot** of `Test Data Builder.html` (verified via
`archive.org/wayback/available`, which returned `archived_snapshots: {}`). The Test Data Builder is therefore
described here only through its two load-bearing relatives that *were* scraped — *Creation Method*
(Meszaros' own site, archived) and *Object Mother* (Fowler). Do not quote a "Test Data Builder" definition
from this file.

---

## 4. ASSERTIONS

### 4.1 The ladder

| Rung | Form | What you gain | Source |
| --- | --- | --- | --- |
| 0 | `assertTrue($a && $b)` | nothing, and it discards the diagnosis | — |
| 1 | `assertEquals` / `assertSame` | expected/actual reported; **first failure only** | <https://docs.phpunit.de/en/13.4/writing-tests-for-phpunit.html> |
| 2 | `assertSame($string, $email->asString())` — expected first, actual second | the docs are explicit: "**the expected value is the first argument, the actual value is the second**" | same |
| 3 | **Composite/expression assertions** | see below — this is the rung most teams miss | same |
| 4 | **Fluent constraint libraries** | matchers that "**can be combined to create flexible expressions of intent**" — <https://hamcrest.org/> | <https://hamcrest.org/>, <https://www.chaijs.com/> |
| 5 | **Custom domain assertions** | the vocabulary of the domain, in the assertion | <https://assertj.github.io/doc/> |

### 4.2 Rung 3 — the rule that resolves the one-vs-many tension

PHPUnit's own note is the single most useful sentence in this file:

> "When you want to verify **multiple values that belong together, assert the data structure as a whole using
> a single assertion** instead of asserting each value separately. **The failure of such an assertion shows
> all values that differ from what was expected, not just the first one.**"
> — <https://docs.phpunit.de/en/13.4/writing-tests-for-phpunit.html>

So the answer to "one assert or many" is **not** "one". It is: **one assertion over one cohesive subject.**
Asserting an object's whole state in one call gets you *both* multiple checks *and* full diagnosis — the
mechanism that makes Assertion Roulette necessary in the first place (first-failure-only) is bypassed
because there is only one thing to fail.

### 4.3 Rung 5 — why custom domain assertions beat raw compare

AssertJ's own justification is that a custom assertion *is the domain model, in the test*:

> "Creating assertions specific to your own classes is interesting because **these assertions will reflect
> the domain model. It's a way to use Domain Driven Design ubiquitous language in your tests.**"
> — <https://assertj.github.io/doc/#assertj-core-custom-assertions>

Its shape is the ladder made mechanical — `hasName()`, `hasAge()` on a `TolkienCharacterAssert`, each ending
in a `failWithMessage("Expected character's name to be <%s> but was <%s>", …)`. **THE RULE: the assertion
carries the diagnosis** — every assertion must be able to print *what was expected, in the domain's words,
and what was actually there*, without the test author having to add a message. That is the ladder's top rung
and it is also §2.2's naming rule applied to the message half of a failure.

Two consequences worth stating plainly, both sourced:

- **A raw `assertTrue` is a rung-0 defect even when it is correct.** You have made the reader do the
  diagnostic work the library was willing to do.
- **Assertion ≠ mock verification.** Gherkin: a `Then` "should use an _assertion_ to compare the _actual_
  outcome (what the system actually does) to the _expected_ outcome" and the outcome "should be on an
  **observable output**… **not a behaviour deeply buried inside the system**" —
  <https://cucumber.io/docs/gherkin/reference/>. Fowler's Tell-Don't-Ask gives the design-side reason:
  "rather than **asking an object for data and acting on that data**, we should instead **tell an object what
  to do**. This encourages to move behavior into an object to go with the data." —
  <https://martinfowler.com/bliki/TellDontAsk.html>. Asserting `->calledWith(...)` on a collaborator is an
  *ask* — it couples the test to the SUT's internal choreography, and it breaks on a harmless refactor. Assert
  the **result the collaborator produced**.
- **Soft assertions are the escape hatch, not the default.** AssertJ: "With soft assertions AssertJ
  **collects all assertion errors instead of stopping at the first one**… This is especially useful for
  **long tests like end to end tests** as we can fix all reported errors at once and avoid multiple failing
  runs" — <https://assertj.github.io/doc/#assertj-core-soft-assertions>. Note the scope qualifier: the
  library itself scopes soft assertions to *long* tests. That is the sanctioned form of "many asserts in one
  test", and it is reserved for tests that are long because they walk a journey, not for unit tests.

---

## 5. PARAMETERIZATION

### 5.1 The rule, stated by the tool, in two lists

PHPUnit 13.4 answers "loop or many tests" with an explicit allow-list and deny-list
(<https://docs.phpunit.de/en/13.4/writing-tests-for-phpunit.html>):

> **Use a data provider when you want to:** Run the same test logic against many combinations of input and
> expected output · Have **each combination reported, and counted, as a test of its own** · **Add a new case
> by adding data instead of by adding code**
>
> **Do not use a data provider when:** The cases require **different assertions or a different structure** —
> write separate test methods instead · The cases only differ in a value that **has no bearing on the
> behaviour under test** (one test method is enough) · The data would have to be **a service or a large
> object graph**.

And the mechanism, stated as the fix for the assertion problem:

> "When you want **each value to be verified and reported independently, use a data provider. Each data set is
> reported as a separate test, so the failure of one does not hide the result of another.**" — same source.

That is the whole answer, and it is mechanical: **a loop inside a test hides failures; a data provider does
not, because each iteration is a distinct, separately-reported test.** pytest's phrasing is the same shape —
"the `@parametrize` decorator defines three different `(test_input,expected)` tuples so that the `test_eval`
function will **run three times using them in turn**" — <https://docs.pytest.org/en/stable/how-to/parametrize.html>.

### 5.2 The naming rule that makes parameterization pay

A parameterised test with numeric data set keys reports as `testAdd#0`, `#1`. With **string** keys it reports
as `testAdd@one plus one` — "**The name of a data set is the key that the data provider used for it, and
PHPUnit uses this key verbatim**… a data set with a string key is identified by its name" —
<https://docs.phpunit.de/en/13.4/writing-tests-for-phpunit.html>. Gherkin's `Scenario Outline` is the same
idea at spec level: "The `Scenario Outline` keyword can be used to **run the same `Scenario` multiple times,
with different combinations of values**" — <https://cucumber.io/docs/gherkin/reference/>.

**THE RULE: name every data set.** An unnamed parameterisation is an assertion roulette with extra steps —
`#0` tells you nothing about which case failed.

### 5.3 A hard constraint that bites in PHP

> "**All data providers are executed before both the call to a before-class method such as
> `setUpBeforeClass()` and the first call to a before-test method such as `setUp()`.** Because of this, you
> cannot access any properties of the actual test case object within a data provider." And: "**Mock objects
> cannot be created in a data provider method.**" — <https://docs.phpunit.de/en/13.4/writing-tests-for-phpunit.html>

So: data providers may contain scalars, immutable value objects and stubs — never mocks, never
`$this->anything`, never a service.

---

## 6. THE ASSERTION-ONE-BEHAVIOUR RULE — the real tension, resolved

### 6.1 What "one assertion per test" actually claims

It claims one thing: **a red test must localize a defect rather than merely detect it.** Meszaros names the
opposite failure mode and defines it in one line: "**It is hard to tell which of several assertions within
the same test method caused a test failure.**" His *Impact* section makes it a build problem, not a style
one: "When a test fails during an automated Integration Build, it may be hard to tell exactly which assertion
failed. **If the problem cannot be reproduced on a developer's machine** (as may be the case if the problem
is caused by environmental issues…) **fixing the problem may be difficult and time-consuming.**" —
<https://web.archive.org/web/20161130205738/http://xunitpatterns.com/Assertion%20Roulette.html>.

### 6.2 The "just report everything" counter-move, and why it is rejected

One automater's remedy: keep going after a failed assertion so the rest still run. Meszaros records and
dismisses it — automating the symptom, not the cause:

> "Another possible symptom is that the test automater(s) wants to **modify the Test Automation Framework to
> keep going after an assertion has failed so that the rest of the assertions can be executed.**"
> — same source

The structural reason it can't work is in PHPUnit: "**An assertion that fails ends the execution of the test
method**; the statements that follow the failed assertion, including any further assertions, are not
executed. **The first assertion that fails is therefore the only failure that is reported**" —
<https://docs.phpunit.de/en/13.4/writing-tests-for-phpunit.html>. AssertJ's soft assertions are the
industry's *sanctioned* version of this idea — and the library scopes it to long/end-to-end tests
(<https://assertj.github.io/doc/#assertj-core-soft-assertions>, quoted in §4.3).

### 6.3 Why one eager test is *actively* harmful, not just untidy

Two sourced mechanisms, and the second one is the important one:

- It is bad for **debugging data**: "**a failure of one assertion in an Eager Test may hide many more errors
  that simply aren't run** leading to a loss of test debugging data" — *Obscure Test*,
  <https://web.archive.org/web/20161028045652/http://xunitpatterns.com/Obscure%20Test.html>.
- It is caused by the *wrong motivation*: "*Eager Test* is often caused by **trying to minimize the number of
  unit tests** (whether consciously or unconsciously) by verifying many test conditions in a single Test
  Method. **While this is a good practice for manually executed tests that have 'liveware' interpreting the
  results**… **it just doesn't work very well for Fully Automated Tests**" — *Assertion Roulette*, same
  source as above. There is a human reading output when you execute a test manually. There is nobody there
  at 03:00 in CI.

### 6.4 What industry actually does — the three-way resolution

All three rungs are sourced; they are not competing positions, they are a decision procedure.

| If the assertions… | Then | Source |
| --- | --- | --- |
| describe **one behaviour** and vary only in data | **Parameterise.** Each data set reports separately; name every data set. | <https://docs.phpunit.de/en/13.4/writing-tests-for-phpunit.html> |
| describe **one cohesive outcome** (an object, a returned value, a rendered row) | **Assert it as a whole, once.** One assertion, full diagnosis — all differing values reported. | same source |
| describe **different behaviours**, or need different structures | **Split into separate test methods.** Clone-and-clean is the sanctioned move; extract arrangement into a Creation Method. | <https://web.archive.org/web/20161130205738/http://xunitpatterns.com/Assertion%20Roulette.html>, <https://web.archive.org/web/20161219160916/http://xunitpatterns.com/Creation%20Method.html> |

And the doctrine agrees with the mechanics rather than the dogma: North's version has no "assertion" count
at all — "**How much to test becomes moot: you can only describe so much behaviour in a single sentence**"
(<https://dannorth.net/blog/introducing-bdd/>), while PHPUnit's reference — the tool people actually write
against — says only "**Ideally, each test method should only verify one aspect of the system under test**"
(itself an *ideally*, with a documented deviation for constructor happy paths, which it concedes it tolerates).
**Nobody credible says "one assertion". Everyone says "one behaviour", and then uses the assertion count as a
proxy for it.**

---

## 7. THE TEMPLATE — a new test in a PHP/Laravel package

```php
final class RelaySwitchTest extends TestCase                      // class name = the unit (TestDox: drop `Test`)
{
    /** @test */
    public function it_switches_the_active_account_to_the_target(): void   // sentence: unit + behaviour + outcome
    {                                                                       // Dan North: one sentence = one behaviour
        // Arrange (fresh, minimal, only what the assertion depends on)
        $manager = $this->fake();                        // Creation Method / factory default, not a shared fixture
        $target  = Account::factory()->make(['id' => 7]); // state() overrides; the rest of the graph is defaults

        // Act (exactly one call — a second act is a second test)
        $active = $manager->switchTo($target);

        // Assert (one cohesive outcome, asserted as a whole so the failure carries the diagnosis)
        $this->assertSame(['account_id' => 7, 'switched_at' => $active->switchedAt], $active->toArray());
    }
}
```

Every line justified, each by a URL scraped in this session:

| Choice | Justification | Source |
| --- | --- | --- |
| `final class XTest` | "TestDox renders test method names as human-readable sentences… **reads like documentation**" — the class name is half the sentence. | <https://docs.phpunit.de/en/13.4/testdox.html> |
| `it_switches_…_to_the_target` | "it's **a sentence describing the next behaviour** in which you are interested"; `should`-style sentence templates "keep you focused. **If you find yourself writing a test whose name doesn't fit this template, it suggests the behaviour may belong elsewhere.**" | <https://dannorth.net/blog/introducing-bdd/> |
| `// Arrange / // Act / // Assert` | "**Key Concept: Arrange, Act, Assert**" | <https://docs.phpunit.de/en/13.4/writing-tests-for-phpunit.html> |
| `Account::factory()->make([...])` | `definition()` returns "the default set of attribute values"; `state()` "returns an array of attributes to modify" — defaults in one place, dependencies stated at the call site. Avoids the Object Mother's "heavy coupling… tricky should you want to change that standard data". | <https://laravel.com/docs/eloquent-factories>, <https://martinfowler.com/bliki/ObjectMother.html> |
| Only `['id' => 7]` overridden | "we should **pass only those attributes that are expected to affect… the test's outcome** as otherwise we could be headed down the slippery slope to *Obscure Tests*" | <https://web.archive.org/web/20161219160916/http://xunitpatterns.com/Creation%20Method.html> |
| exactly **one** Act call | "**`When` steps are used to describe an event, or an _action_**"; "**you can only describe so much behaviour in a single sentence**" | <https://cucumber.io/docs/gherkin/reference>, <https://dannorth.net/blog/introducing-bdd/> |
| **one** assertion, over a whole object | "**assert the data structure as a whole using a single assertion**… **shows all values that differ from what was expected, not just the first one**" | <https://docs.phpunit.de/en/13.4/writing-tests-for-phpunit.html> |
| assertion over a **returned value / observable output**, not over the fake's calls | a `Then` should be "an **observable output**… not a behaviour deeply buried inside the system"; **"resist that temptation"** re. inspecting internals | <https://cucumber.io/docs/gherkin/reference/> |
| the expected `switched_at` is bound to `$active->switchedAt` | "**makes it impossible for the input and the expected value to drift apart**" | <https://docs.phpunit.de/en/13.4/writing-tests-for-phpunit.html> |
| when the input space is data, add a `#[DataProvider]` with **string keys** | "Add a new case by **adding data instead of by adding code**"; "a data set with a string key is **identified by its name**" | <https://docs.phpunit.de/en/13.4/writing-tests-for-phpunit.html> |

**Variants, and when each replaces the template:**

- **Parameterised** (`#[DataProvider]`) when only the data varies — never when "the cases require different
  assertions or a different structure". Same source as above.
- **Custom domain assertion** (`$this->assertIsSwitchedTo($active, 7)`) once the *same* assertion shape appears
  in three or more tests — "assertions specific to your own classes… **reflect the domain model**… **use
  Domain Driven Design ubiquitous language in your tests**". <https://assertj.github.io/doc/#assertj-core-custom-assertions>
- **Soft assertions** only if the test is genuinely long (a journey): "**collects all assertion errors
  instead of stopping at the first one**… especially useful for **long tests like end to end tests**".
  <https://assertj.github.io/doc/#assertj-core-soft-assertions>
- **`expectException()`** for the unhappy path, not a `try/catch` inside the test — PHPUnit documents
  exception expectations as the mechanism for "Verify the unhappy path of the system under test".
  <https://docs.phpunit.de/en/13.4/writing-tests-for-phpunit.html>

---

## 8. SOURCE LEDGER — every URL in this file was scraped in this session

| Source | Type | Relied on for |
| --- | --- | --- |
| <https://docs.phpunit.de/en/13.4/writing-tests-for-phpunit.html> | primary (official, current 13.4) | **The backbone.** AAA as "Key Concept"; the AAA code template; hoist-the-input rationale; expected-first argument order; first-failure-only mechanics; "assert the data structure as a whole"; "use a data provider… each data set is reported as a separate test"; "One aspect per test"; data-provider use/don't-use lists; data-set naming; providers run before `setUp`/no mocks in providers. |
| <https://docs.phpunit.de/en/13.4/testdox.html> | primary (official) | TestDox renders names as sentences "that reads like documentation"; the camelCase→sentence rule; data-set placeholders. |
| <https://docs.phpunit.de/en/13.4/assertions.html> | primary (official) | The assertion catalogue referenced by the AAA template. |
| <https://cucumber.io/docs/gherkin/reference/> | primary (official spec) | Given/When/Then definitions; **one `When` = one event**; `Then` = observable outcome, "resist that temptation" (no DB-inspection assertions); Background rules (**≤4 lines**, no complicated states); `Scenario Outline` = the spec-level data provider. |
| <https://dannorth.net/blog/introducing-bdd/> | primary (Dan North, 2009) | The `should` sentence template and its "the behaviour may belong elsewhere" rule; **"you can only describe so much behaviour in a single sentence"**; the three-way triage on a red test (fix / move / delete); `should` vs `will`/`shall` and premise-challenging. |
| <https://web.archive.org/web/20161130205738/http://xunitpatterns.com/Assertion%20Roulette.html> | primary (Meszaros, archived) | **The one-vs-many rule.** The definition; Eager Test before-code; "trying to minimize the number of unit tests"; liveware vs Fully Automated Tests; "Single Condition Tests"; clone-per-condition; **Defect Localization**; "keep going after an assertion has failed" rejected; the Assertion Message rule of thumb. |
| <https://web.archive.org/web/20161028045652/http://xunitpatterns.com/Obscure%20Test.html> | primary (Meszaros, archived) | "**difficult to understand the test at a glance**"; the four naming-relevant causes (Mystery Guest, General Fixture, Irrelevant Information, Hard-Coded Test Data); "bugs slip through because of test coding errors hidden in the *Obscure Test*"; **"a failure of one assertion in an Eager Test may hide many more errors"**; *Minimal Fixture* / Fresh Fixture cure; the before-code for Irrelevant Information. |
| <https://web.archive.org/web/20161219160916/http://xunitpatterns.com/Creation%20Method.html> | primary (Meszaros, archived) | "hide the mechanics… behind Intent Revealing Names"; why inline construction → Obscure Test; **"pass only those attributes that are expected to affect… the test's outcome"**; Parameterized/Anonymous Creation Method variants; Fresh Fixture. |
| <https://web.archive.org/web/20161118070229/http://xunitpatterns.com/Fixture%20Setup%20Patterns.html> | primary (Meszaros, archived) | The fixture-setup taxonomy: Fresh Fixture, Shared Fixture, Lazy Setup, Creation Method, Shared Fixture Construction. |
| <https://web.archive.org/web/20161115190951/http://xunitpatterns.com/Test%20Smells.html> | primary (Meszaros, archived) | The Test Smells index that locates *Obscure Test* and *Conditional Test Logic*. |
| <https://martinfowler.com/bliki/ObjectMother.html> | primary (Fowler, 2006) | What an Object Mother is; "tweak an existing one if you can"; **the heavy-coupling fault** — the argument for builders over mothers. |
| <https://martinfowler.com/bliki/TellDontAsk.html> | primary (Fowler, 2013) | Tell-Don't-Ask — the design-side reason to assert results rather than pull collaborator state back out of an object. |
| <https://assertj.github.io/doc/> | primary (official docs) | **Custom Assertions** ("reflect the domain model… Domain Driven Design ubiquitous language"), the `AbstractAssert` shape, `failWithMessage`; **Soft assertions** ("collects all assertion errors instead of stopping at the first one", scoped to long/e2e tests). |
| <https://hamcrest.org/> | primary (official) | The matcher-idiom slogan: "Matchers that can be combined to create flexible expressions of intent". |
| <https://www.chaijs.com/> | primary (official) | BDD-flavoured fluent assertions (cited as an instance of rung 4). |
| <https://docs.pytest.org/en/stable/how-to/parametrize.html> | primary (official) | Independent confirmation that a parametrised test "will **run three times using them in turn**" — i.e. N reportable tests, not a loop. |
| <https://laravel.com/docs/eloquent-factories> | primary (official) | `definition()` defaults; `state()` per-call overrides; `afterMaking`/`afterCreating`. The PHP/Laravel instantiation of "defaults in one place, dependencies at the call site". |
| <https://laravel.com/docs/13.x/testing> | primary (official) | Test-environment isolation and the per-test database setup Laravel provides (context for the Arrange rung). |

### Dead ends — recorded, because a failed lookup is a finding

- **`xunitpatterns.com` is unreachable from here.** Direct scrapes of `http(s)://xunitpatterns.com/Test%20Data%20Builder.html`,
  `/Object Mother.html`, `/Multiple Act.html`, `/Test Template.html` returned **"Not Found"** over `http://` and
  **"All scraping engines failed… [playwright, fetch]"** over `https://`. Every xunitpatterns citation above is
  therefore made through an **Internet Archive snapshot**, and the snapshot timestamps differ per page —
  `Assertion Roulette` = `20161130205738`, `Obscure Test` = `20161028045652`, `Creation Method` =
  `20161219160916`, `Fixture Setup Patterns` = `20161118070229`.
- **Meszaros' *Test Data Builder* is UNSOURCED here and must not be quoted from this file.**
  `http://archive.org/wayback/available?url=…/Test%20Data%20Builder.html` returns
  `"archived_snapshots": {}` — the Wayback Machine has **never** archived that URL. Same empty result for
  `Mock Interaction Test.html`, `Long Setup.html`, `Eager Test.html`, `Asserts and Requires.html`.
  ⛔ **The mock-interaction anti-pattern is therefore argued in §4.3 from Gherkin's `Then`-rule and
  Tell-Don't-Ask instead** — both scraped, both primary, neither about mocks specifically.
- **`Conditional Test Logic`** (the loop-inside-a-test smell) is **UNSOURCED** — `xunitpatterns.com` has no
  snapshot and its only archived copy is a 2026 capture that firecrawl refused
  ("All scraping engines failed… Engines tried: [pdf, document]").
- `https://learn.microsoft.com/en-us/previous-versions/visualstudio/visual-studio-2008/ms536614(v=vs.90)`
  (the classic MSDN *Guidelines for Unit Testing*) — **cookie-consent chrome only, zero article body.**
  Its naming guidance is therefore **not** cited here; §2 rests on North + TestDox instead.
- `https://docs.junit.org/current/user-guide/` and
  `https://junit.org/junit5/docs/current/api/…/ParameterizedTest.html` — **navigation chrome only**, no
  article body (19 KB and 2.4 KB respectively). JUnit's parameterized testing is therefore represented by
  **PHPUnit** (a primary source with an explicit allow/deny list) and **pytest**, not by JUnit.
- `https://docs.phpunit.de/en/11.5/data-providers.html` — **404**. The current release is **13.4**, and its
  data-provider docs live inside `writing-tests-for-phpunit.html`, not in a standalone page (confirmed by
  harvesting `docs.phpunit.de/en/` and extracting the real hrefs).
- `https://assertj.github.io/doc/assertj-core/soft-assertions.html` and `…/creating-custom-assertions.html` —
  **404**. Both sections now live on the single `https://assertj.github.io/doc/` page (617 KB, ~3 700 lines),
  which is what is cited, with anchors.
- `https://www.royosheroff.com/2005/04/21/naming-and-layout-techniques/` — **DNS resolution failed**; the
  domain no longer resolves. The naming rules here are therefore sourced from North + TestDox + Meszaros.
- `https://laravel.com/docs/13.x/assertions` — **navigation chrome only**. Laravel's assertion helpers are
  therefore **not** cited as a source in this file.
- `http://exampler.com` — reachable, but it is **Brian Marick's** site, not Meszaros'. Dead end for the book.
- Firecrawl `search` returned **"No results found"** for 6 of 10 queries in this session (including two on
  Bill Wake). Every finding above therefore comes from **direct scrapes of known URLs**, not search summaries.

### One provenance claim deliberately NOT made

**The origin of AAA.** The common attribution is Bill Wake's 2000 paper *Investigating the Extensibility of
Unit Test Frameworks*. **It was not scraped and is not cited here** — the search for it returned
`No results found` twice and no scrapeable copy was reached. What this file claims about AAA is only what
PHPUnit's own reference claims: that it is the canonical structure, and what each of its three parts is
(<https://docs.phpunit.de/en/13.4/writing-tests-for-phpunit.html>). Do not attribute AAA to a named author
on the strength of this file.