# How proving work gets done: TDD, mutation testing, property-based testing

**Date:** 2026-10-17 · **Session type:** research (Firecrawl CLI, `search` + `scrape`) · **Depth lane:** the
effectiveness discipline. Companion to `2026-10-17-research-testing-discipline.md`, which covered *layers, seams and
contract testing* and named property-based and mutation testing only in passing. **This file is the depth.**

**Why this file exists.** We shipped a real defect. In `src/Core/Entities/EntityParser.php:141` the entity length for a
pre-formatted code block was measured on the **untrimmed** content, so the length included trailing whitespace. Telegram
documents the opposite rule — the length must **not** include trailing whitespace, while the next offset **must**
(https://core.telegram.org/api/entities). The suite stayed green. That is the entire motivating question of this file:
**which of the three disciplines would have caught it, and which ones are theatre?**

Every claim below carries a URL that was scraped in this session. The ledger is §7. Dead ends are §8. Anything I could
not source is marked UNSOURCED and flagged as such rather than asserted.

---

## 0. THE FINDING, stated first

The rtrim defect is a **wrong-value-in-a-measured-output** defect: the code ran, it executed every line, it returned a
structurally valid entity with a length that was 2 units too large. It is invisible to line coverage by construction —
the line executed. It is invisible to most hand-written example tests, because an example test only fails if its author
happened to choose an input with trailing whitespace and asserted the exact number. It is invisible to TDD-as-slogan,
because "write the test first" does not tell you *which* assertion matters.

What catches it is narrow and specific:

| Discipline | Catches it? | Why, precisely |
| --- | --- | --- |
| **Property-based testing** | **YES — reliably** | The rtrim rule is a *stated invariant*, so it can be stated as a property over generated texts, not as 40 hand-picked examples. |
| **Mutation testing** | **PROBABLY — not guaranteed** | The `rtrim` removal mutant is very likely generated; but the suite only kills it if it asserts on trailing-whitespace input. |
| **TDD** | **ONLY IF** the test list happened to contain that case. | TDD is a *workflow*, not an oracle. It cannot know the rule. |
| **Line coverage** | **NO** | The line executed. Coverage is silent by construction. |

The uncomfortable conclusion, which is the whole point of this file: **TDD is about the order you write things in. It
says nothing about whether the right assertion is present.** For a codec whose contract is a *documented numeric rule*
about whitespace and code units, the discipline that actually catches the class of bug is **property-based testing**,
with **mutation testing** as the audit that tells you whether your properties are strong enough to kill mutants in
the first place.

---

## 1. TDD IN DEPTH

### 1.1 The actual mechanics, per Beck himself (not the slogan)

The slogan "red, green, refactor" is a *summary*, and Beck's own post is explicit that people get the actual thing
wrong. His canon is **five numbered steps**, not three (https://newsletter.kentbeck.com/p/canon-tdd):

> 1. Write a list of the test scenarios you want to cover
> 2. Turn exactly one item on the list into an actual, concrete, runnable test
> 3. Change the code to make the test (& all previous tests) pass (adding items to the list as you discover them)
> 4. Optionally refactor to improve the implementation design
> 5. Until the list is empty, go back to #2

Three points in that post matter more than the slogan, and they are the parts usually dropped:

- **Step 1 is a written list, and it is behavioural, not architectural.** Beck: "This is analysis, but behavioral
  analysis." The list is of *cases the change must handle*, not of classes and functions. The named mistake at this step
  is "mixing in implementation design decisions" — he says "Chill. There will be plenty of time to decide how the
  internals will look later." (https://newsletter.kentbeck.com/p/canon-tdd)
- **Step 2 is exactly ONE test, not the whole list.** His named mistake: "convert all the items on the Test List into
  concrete tests, then make them pass one at a time." The consequence he predicts is real — "What happens when making the
  first test pass causes you to reconsider a decision that affects all those speculative tests? Rework." This is why
  test *order* is a skill: "the order of the tests can significantly affect both the experience of programming & the final
  result." (https://newsletter.kentbeck.com/p/canon-tdd)
- **Refactor is step 4 and explicitly optional per cycle, and it is where implementation design decisions belong.**
  Mixing refactoring into step 3 is a named mistake ("wearing two hats"). (https://newsletter.kentbeck.com/p/canon-tdd)

And the sentence that kills most "TDD doesn't work" arguments, which is Beck's stated *purpose* for the post: "If you're
doing something different than the following workflow & it works for you, congratulations! It's not Canon TDD, but who
cares? There's no gold star for following these steps exactly." (https://newsletter.kentbeck.com/p/canon-tdd)

### 1.2 The interface/implementation split — the actual design payload

Beck separates two kinds of design that get conflated (https://newsletter.kentbeck.com/p/canon-tdd):

> There are two flavors:
> - How a particular piece of behavior is invoked.
> - How the system implements that behavior.

In step 2 he says the test-writing forces "design decisions, but they are primarily interface decisions. Some
implementation decisions may leak through, but you'll get better at avoiding this over time." (https://newsletter.kentbeck.com/p/canon-tdd)

**This is the real "TDD is a design tool" claim, and it is narrower than the slogan usually implies.** The design TDD
forces is *injection of an interface you have to name*, not "better modularity". North states the same mechanism more
directly (https://outsidein.dev/concepts/why-tdd):

> **Test-driven development guides you toward testing the interface rather than the implementation,** because
> there _is_ no implementation yet at the time you're writing the test. At that time, it's easy to visualize the inputs
> and outputs of the production code you want to write, and it's harder to visualize implementation details such as
> internal state and helper function calls.

And the dependency argument, which is the one that bites on hard-to-test code (https://outsidein.dev/concepts/why-tdd):

> **Test-driven development helps you avoid writing code with too many dependencies in the first place.** Because you're
> writing the test first, you'll quickly see if too many dependencies are required to set up the test, and you can change
> your strategy before you even write the production code.

### 1.3 The two schools: outside-in vs inside-out

North's framing is a *correction of the common case*, not a third option. He calls the default "middle-out TDD" and
lists its tradeoffs (https://outsidein.dev/concepts/outside-in-tdd):

> First, because middle-out TDD works at the level of objects and functions, it doesn't address testing your UI. When TDD
> was created, UI testing technology was immature... because these kinds of tests didn't exist at the inception of
> traditional TDD, it doesn't provide any guidance on how to incorporate end-to-end tests into your TDD workflow.

and the defect-localization problem, which is the more interesting one for a codec (https://outsidein.dev/concepts/outside-in-tdd):

> a bug in one lower-level module can cause failures in the tests of many higher-level modules. There can also be a lack
> of defect localization: the tests aren't able to pinpoint where the problem originates in a lower-level module because
> they only see the result that comes out of the higher-level module.

**Outside-in is a two-level loop** (https://outsidein.dev/concepts/outside-in-tdd):

> 1. Write an E2E test and watch it fail.
> 2. Step down to a unit test and use the Red-Green-Refactor loop to implement just enough functionality to get past
>    the current E2E test failure.
> 3. Step back up and rerun the E2E test to see if it passes. As long as it still fails, repeat the unit-level loop to
>    address each E2E failure in turn.

**Which school applies to a binary codec?** Honestly: **mostly inside-out, with one outside-in wrapper.** A TL tokenizer
has no meaningful "user-visible E2E" that is cheaper than the unit test. But the *level above it* — "parse these bytes,
then render them in the dashboard and see bold where bold was asked for" — is a genuine outside-in E2E, and it is the
only thing that catches a defect whose symptom is *rendering*, not *byte output*. The rtrim bug is precisely a
rendering-symptom bug: the bytes were fine, the length field was self-consistent, and only Telegram's client rendered
the trailing newlines inside the code block.

### 1.4 When TDD does not apply — the honest case, from North's own book

North devotes a section to this, which is unusual and is why the source is worth having (https://outsidein.dev/concepts/why-tdd):

- **Throwaway code** — "If your code will be used only a few times and then discarded, there is little need for
  robustness." He adds the honest warning: "many programmers have worked on a project that everyone agreed was 'only a
  proof-of-concept' but nonetheless ends up shipped to production."
- **Rapidly-changing organizations** — code is more likely discarded than evolved, so limiting the suite to E2E tests of
  the most business-critical flows can be better. He flags the trap: when the business settles, "the code will already be
  written and it will be difficult to add thorough test coverage you can have confidence in."
- **Systems that won't change** — "software often requires more changes than you think it will," including the
  *environment* the code runs in: "the environment your code runs in will need to change, as operating systems and web
  browsers are upgraded."
- **Spikes** — "you _don't_ know how to specify in a test, and if you did specify it it would likely be thrown out 15
  minutes later." His third option, not retrofit: "treat the spike as a learning process, and take those lessons with
  you as you start over to TDD the code."

That last item — a spike's lessons must be re-TDDed, not retrofitted — is the rule that matters for a **layered wire
implementation**. If we prototype the packing algorithm in a scratch script, the lesson has to land as a red test, not
as a green suite written afterwards.

### 1.5 The "TDD as dogma" failure, stated from the primary source

There is no sourced "TDD is dogma" essay in this ledger, so I will state the failure in the author's own terms rather
than invent an opponent. Beck's failure modes, verbatim from (https://newsletter.kentbeck.com/p/canon-tdd):

- "**Mistake:** write tests without assertions just to get code coverage."
- "**Mistake:** delete assertions so the test pretends to pass. Make it pass for real."
- "**Mistake:** copying actual, computed values & pasting them into the expected values of the test. That defeats
  double checking, which creates much of the validation value of TDD."

The third one is the exact failure mode that produces our defect. A test that computes the expected entity length using
the *same helper* the parser uses — `getUtf16Length($blockContent)` — is a **tautology**, not a check. It passes when
the production code is wrong, because it is wrong in the same way. Beck names this as destroying the validation value.

The remaining honest limit, which is my own analysis and is labelled as such: **TDD is a discipline of *order*, and order
does not generate knowledge about the external contract.** Beck's step 1 is "write a list of the test scenarios you want
to cover." Nothing in the loop tells you that trailing whitespace is on that list. That knowledge comes from reading
https://core.telegram.org/api/entities. So on a protocol boundary, TDD presumes a prior act of spec-reading, and the
*content* of the list is only as good as that act.

---

## 2. MUTATION TESTING IN DEPTH

### 2.1 What it measures that coverage cannot

The mechanism is one sentence, from the tool's own documentation (https://stryker-mutator.io/docs/):

> Bugs, or _mutants_, are automatically inserted into your production code. Your tests are run for each mutant. If your
> tests _fail_ then the mutant is _killed_. If your tests passed, the mutant _survived_. The higher the percentage of
> mutants killed, the more _effective_ your tests are.

PIT states the coverage critique in the sharpest form of anything in this ledger (https://pitest.org/):

> Traditional test coverage (i.e line, statement, branch, etc.) measures only which code is **executed** by your tests.
> It does **not** check that your tests are actually able to **detect faults** in the executed code. It is therefore only
> able to identify code that is definitely **not tested**.

That is the load-bearing claim, and it is the mirror image of the rtrim defect: the line executed, the assertion was
absent or tautological, coverage was 100%, and the mutant survived.

PIT also names the middle case, which is much more common than assertion-free tests (https://pitest.org/):

> The most extreme examples of the problem are tests with no assertions. Fortunately these are uncommon in most code
> bases. Much more common is code that is only **partially tested** by its suite. A suite that only partially tests code
> can still execute all its branches.

### 2.2 Tools table

| Tool | Ecosystem | Transport | Threshold mechanism | Source |
| --- | --- | --- | --- | --- |
| **Infection** | **PHP** — ours | AST-level mutation of PHP source; works with PHPUnit, Codeception, PHPSpec | `--min-msi` and `--min-covered-msi`; "Can be used with CI server to automatically control tests quality" | https://infection.github.io/ · https://infection.github.io/guide/command-line-options.html |
| **PIT** | Java / JVM | "a bytecode mutator - it does not compile your code but instead modifies the byte code in memory" | `mutationThreshold`, `coverageThreshold`, `testStrengthThreshold` | https://pitest.org/ · https://pitest.org/quickstart/maven/ · https://pitest.org/faq/ |
| **Stryker** | JS/TS (also .NET, Scala) | per-mutant sandboxed runs | `thresholds: { high: 80, low: 60, break: null }`; `break` → "exit code 1, indicating a build failure" | https://stryker-mutator.io/docs/ · https://stryker-mutator.io/docs/stryker-js/configuration/ |

Adoption evidence for PHP, from Infection's own site, which reports packagist figures as of 2026-10-14
(https://infection.github.io/): **33.9M+ installs**, ~1.8M/month, and **2,521 packages list it as a dependency**. That is
the strongest available evidence that mutation testing in PHP is not an experimental curiosity. *(Vendor-reported figure —
I did not independently verify against packagist.)*

### 2.3 Operators — the ones that matter for a codec

Infection groups 100+ mutators into profiles (https://infection.github.io/guide/mutators.html). The codec-relevant ones,
verbatim from the operator tables:

| Operator | Original → Mutated | Why it matters here |
| --- | --- | --- |
| `ConcatOperandRemoval` | `'foo' . 'bar'` → `'bar'` and `'foo'` | **Directly models half of the rtrim class.** If a codec line concatenates a prefix and a length and the tests don't pin the exact bytes, this mutant survives or dies correctly. |
| `FunctionCallRemoval` / `MethodCallRemoval` | `foo_bar($a)` → *(nothing)* | Mutating away a call that produces the offset/length. This is the shape of "forgot to measure in UTF-16 code units". |
| `IncrementInteger` / `DecrementInteger` | `7` → `8` / `6` | A magic-number off-by-one in a length constant. |
| `Spaceship` | `$a <=> $b` → `$b <=> $a` | Comparison-direction flips. |
| `CatchBlockRemoval`, `Throw_`, `Finally_` | drop a handler / the `throw` | "Error silently swallowed" — a real class of defect in a parser. |

The group headings alone are informative about coverage of mutation space (https://infection.github.io/guide/mutators.html):
Function Signature, Unwrap Function, **Binary Arithmetic**, Round Family, Boolean, **Conditional Boundaries**,
**Equal or Identical Checks**, **Negated Conditionals**, Operator, Increments, **Return Values**, **Removal Mutators**,
Loop, Sorting, Nullify, **Literal Numbers**, Exceptions, Type Casting, Regex, Extensions.

**Would a mutant have caught the rtrim bug?** Partially, and the mechanism is worth stating precisely. The defect is
`rtrim($blockContent)` missing from line 141. The near-certain mutant is a **removal of the `rtrim()` call** — that is,
`self::getUtf16Length(rtrim($blockContent))` → `self::getUtf16Length($blockContent)`, which *is* the original buggy
code. That mutant **survives** if and only if no test feeds trailing whitespace into a code block and asserts the exact
length. So: **mutation testing would have caught it only if the suite already contained the property.** Mutation
testing is not an independent oracle. It audits the strength of assertions you already have. This is the single most
important honest caveat in this section, and it is why §6 orders property-based testing *above* mutation testing.

### 2.4 Thresholds — what the industry actually configures

- **Stryker**, verbatim (https://stryker-mutator.io/docs/stryker-js/configuration/): `thresholds` default
  `{ high: 80, low: 60, break: null }`, with a four-band description: `>= high` green; `high > score >= low` orange
  "watch yourself"; `< low` red "you're in danger"; `< break` "Stryker will exit with exit code 1, indicating a build
  failure." **Note `break: null` by default — out of the box, Stryker reports and does not fail the build.**
- **PIT**, verbatim (https://pitest.org/quickstart/maven/): `mutationThreshold` is the "fraction of killed mutations out
  of all mutations", at which to fail the build; `coverageThreshold` is a line-coverage threshold; `testStrengthThreshold`
  is "killed / (killed + survived), excluding mutants where no coverage information is available". PIT adds a warning
  that belongs in this file: "**Please bear in mind that your build may contain equivalent mutations. Careful thought
  must therefore be given when selecting a threshold.**" PIT also documents `thresholdPrecision` defaulting to **0**
  (integer percentages), with an explicit worked example of a silent regression from 6,147 to 6,050 covered lines still
  passing a `<coverageThreshold>61</coverageThreshold>` gate.
- **Infection**, verbatim (https://infection.github.io/guide/command-line-options.html): `--min-msi` and
  `--min-covered-msi`, both "Can be used with CI server to automatically control tests quality."

**Read together, the honest summary: the tools default to a score band, not a hard gate.** 80 is "high", 60 is "low",
and `break` is `null`. Any number you see quoted as "the industry threshold" is a tool default for a report colour,
not an industry-mandated gate. **The threshold number is a local decision and there is no sourced universal standard.**

### 2.5 The real cost, and the mitigations the tools ship

Mutation testing is *N suite runs*, which is the honest cost model. The tools each ship mitigations, and citing them
is more useful than inventing a benchmark:

- **PIT** (https://pitest.org/faq/): "Due to the way PIT picks which tests to run, there is little or no execution time
  cost for mutations on lines that have no test coverage." Its selection heuristic uses three factors — **line coverage,
  test execution speed, test naming convention** — discarding tests that don't exercise the mutated line, then ordering
  survivors by execution time. PIT also flags a genuine cost trap: "tests on the classpath that are not normally run...
  may not even start running mutations for several hours", fixable with `excludedClasses`.
- **Infection** (https://infection.github.io/) — the mitigation that matters most for a repo like ours: "**--git-diff-lines
  to mutate only what a pull request touched**", described as able to "significantly improve performance since fewer
  Mutants are generated in comparison to using `--git-diff-filter=AM` or mutating all files". The doc also notes it is
  "Useful to check how your changes impacts MSI in a feature branch... for those who do not want / can't write tests for
  the whole touched legacy file, but wants to cover their own changes (only modified lines)"
  (https://infection.github.io/guide/command-line-options.html).
- **PIT** recommends the same shape of discipline (https://pitest.org/faq/): "The most effective way to use mutation
  testing is usually to limit analysis to the code that you are changing."

### 2.6 Equivalent mutants — the argument for *which* mutants to ignore

This is the crux, and Stryker's own documentation is the best statement (https://stryker-mutator.io/docs/mutation-testing-elements/equivalent-mutants/).
Their example is `10 ** (max - min)` where `max == min` gives `10 ** 0 == 1`, so flipping `>=` to `<=`, `<` or `>`
produces an identical result. Their verdict:

> It is called _equivalent mutant_. **There is no definitive way for Stryker to find and ignore them. There is currently
> also no way yet to mark them to be ignored.** For now, the only solution is by finding these by hand, which is time
> consuming and try to rewrite the code so it won't occur, or accept that you won't make 100%.

and, pointedly:

> So knowing that for now, help us find more of them and **don't be scared of not 100% mutation score!**

**Direct implication for a codec:** exact-value arithmetic on byte lengths is a mutant farm. `10 ** 0 == 1` has no codec
analogue, but *"reordering two independent operands of a length computation"* and *"swapping max/min"* do. Expect a
**baseline, never a ratchet to 100%**, and expect hand-classified ignores.

### 2.7 Is anyone enforcing it in CI?

**Sourced position, stated honestly: the tools make CI enforcement a documented, first-class, one-flag capability, and
none of the three defaults fail a build.** Evidence: Infection `--min-msi`/`--min-covered-msi` explicitly "Can be used
with CI server" (https://infection.github.io/guide/command-line-options.html); PIT `mutationThreshold` is "threshold at
which to fail the build" (https://pitest.org/quickstart/maven/); Stryker's `break` is **null** by default and only fails
when set (https://stryker-mutator.io/docs/stryker-js/configuration/).

⛔ **I have no source for an adoption rate.** I will not assert "teams don't enforce it." What the sources *do*
establish is that enforcement is opt-in everywhere. **Whether any specific team enforces it: UNSOURCED.**

---

## 3. PROPERTY-BASED TESTING IN DEPTH

### 3.1 What it is, and the definition that earns its keep

The default definition is "the thing QuickCheck does", which the author of Hypothesis calls inadequate — it "makes us
unable to distinguish what the essential features of property-based testing are and what are just accidental features
that appeared in the implementations that we're used to". His list of what is **NOT** essential: referential
transparency, types, randomization, and the use of any particular tool or library (https://hypothesis.works/articles/what-is-property-based-testing/).

The definition he offers instead, and which I think is the one that earns its keep:

> **Property based testing is the construction of tests such that, when these tests are fuzzed, failures in the test
> reveal problems with the system under test that could not have been revealed by direct fuzzing of that system.**

The clause that matters for a parser: **you fuzz the *property*, not the parser.** Feeding random bytes to a decoder and
watching for a crash is fuzzing and it is explicitly a *different* thing — he reverses his own earlier position on that,
saying "fuzzing feels somehow more fundamental" but drawing the boundary at reasoning:

> property-based testing requires you to reason about how your program should behave, while fuzzing can just be applied
> to arbitrary programs with minimal understanding of their behaviour.

Also worth stating, because it disciplines expectations about *scaled corpora* (https://hypothesis.works/articles/what-is-property-based-testing/):
> If you could feasibly write a property based test as 10 example based tests in line in your source code, it's probably
> really just example based testing.

### 3.2 The model: generate, run, SHRINK

Hypothesis is "very explicitly designed along these lines - the core of it is a structured fuzzing library called
**Conjecture**" (https://hypothesis.works/articles/what-is-property-based-testing/). The default run budget is
`max_examples = 100` (https://hypothesis.readthedocs.io/en/latest/tutorial/introduction.html).

**Shrinking is the mechanism that makes PBT usable**, and the docs define it precisely (https://hypothesis.readthedocs.io/en/latest/glossary.html):

> **minimal failing test case** — The *failing test case* which has been **fully shrunk (minimized)** by Hypothesis.
> Hypothesis reports only the minimal failing test case to the user at the end of the test.

with the worked example from the same glossary — the test asserts `n < 10`; Hypothesis prints `called with 921`, `212`,
`10`; and "each of `921`, `212`, and `10` are failing test cases. **`10` is the minimal failing test case.**"

⛔ **What shrinking gives you that example tests do not, stated carefully.** An example test tells you *that* input X
fails. Shrinking gives you **the smallest input in the searched space that still fails, in one run**, with no human
in the loop doing bisection. For our codec, that is the difference between "the suite failed on a test that contains a
40-character message with an emoji and a trailing newline" and "the suite failed on the 3-code-unit case". Note also a
precise limitation from the glossary: "Unlike Hypothesis-generated test cases, Hypothesis does **not** shrink explicit
examples" — i.e. `@example` inputs are not minimised.

**Failure replay, which is what makes this CI-viable** (https://hypothesis.readthedocs.io/en/latest/tutorial/replaying-failures.html/):

> Replaying failures found by your Hypothesis tests is **almost as important as finding failures in the first place**.
> Hypothesis therefore contains several ways to replay failures: they are automatically saved to (and replayed from) a
> local `ExampleDatabase`, and can be manually replayed via `@example` or `@reproduce_failure`.

Mechanically: "On future runs, Hypothesis retries any failing inputs (in `Phase.explain`) **before** generating new
inputs (in `Phase.generate`)." Default store is a `DirectoryBasedExampleDatabase` in `.hypothesis`. **Without this, a
randomised suite is a flaky suite; with it, a found failure is pinned and reproducible.** This is the single most
important practical fact for adopting PBT in CI, and it is why a "just fuzz it" instinct is wrong.

### 3.3 Generators, and the domain/distribution split

Hypothesis makes an explicit and useful distinction (https://hypothesis.readthedocs.io/en/latest/explanation/domain.html):

> Hypothesis makes a distinction between the _domain_ of a strategy, and the _distribution_ of a strategy.
> The _domain_ is the set of inputs that should be possible to generate.
> The _distribution_ is the probability with which different elements in the domain should be generated.

and takes a deliberate stance:

> while users may be responsible for selecting the domain, the property-based testing library—**not the user—should be
> responsible for selecting the distribution**. As an intentional design choice, Hypothesis therefore lets you control
> the domain of inputs to your test, but not the distribution.

With a rule that directly contradicts the usual instinct to bound your generators (https://hypothesis.readthedocs.io/en/latest/explanation/domain.html):

> We recommend using the **most-general strategy** for your test, so that it can in principle generate any edge case for
> which the test should pass. **Limiting the size of generated inputs, and especially limiting the variety of inputs,
> can all too easily exclude the bug-triggering values** from consideration - and can be the difference between a test
> which finds the bug, or fails to do so. ... Far better to find bugs slowly, than not find them at all - and you can
> manage performance with the `phases` or `max_examples` settings rather than weakening the test.

⛔ **That last clause is the one to internalise.** The tempting move — "let me cap the string at 50 chars so it's fast" —
is precisely the move that would have excluded our defect, since the minimal rtrim counterexample is *short*.

### 3.4 Stateful property testing

The model: make the tool choose **actions** as well as values, declaratively (https://hypothesis.readthedocs.io/en/latest/stateful.html/):

> The basic idea of stateful testing is to make Hypothesis choose actions as well as values for your test, and state
> machines are a great declarative way to do just that.

The load-bearing distinction for anyone deciding whether this applies to them (https://hypothesis.readthedocs.io/en/latest/stateful.html/):

> A state machine is very similar to a normal `@given` based test in that it takes values drawn from strategies and
> passes them to a user defined test function... The key difference is that **where `@given` based tests must be
> independent, rules can be chained together** - a single test run may involve multiple rule invocations, which may
> interact in various ways.

Values flow forward through `Bundle`: "a named collection of generated values that can be reused by other operations in
the test. They are populated with the results of rules... allowing data to flow from one rule to another" (https://hypothesis.readthedocs.io/en/latest/stateful.html/).

The canonical shape of a stateful test is **differential against a simpler model** — the docs' own example builds an
in-memory `dict` model and runs both, "looking for discrepancies in their behaviour"
(https://hypothesis.readthedocs.io/en/latest/stateful.html/). **That is the shape for a multi-step protocol: model the
connection state, run the real client against it, assert they agree.**

### 3.5 THE WORKED EXAMPLE — the property to state for a UTF-16-offset entity codec

First, the contract, verbatim, because the property must not invent a rule (https://core.telegram.org/api/entities):

> **Note**: the _length_ of an entity **must not** include the length of trailing newlines or whitespaces, `rtrim`
> entities before computing their length: however, the next _offset_ **must** include the length of newlines or
> whitespaces that precede it.

And the unit, which is the other half of the trap (https://core.telegram.org/api/entities):

> UTF-16 is used when computing the length and offsets of entities in the MTProto and bot APIs, by counting the number
> of UTF-16 code units (**not** code points).
>
> Code points in the BMP (`U+0000` to `U+FFFF`) count as 1, because they are encoded into a single UTF-16 code unit

⛔ **Note the rule is two-sided.** "Must not include trailing whitespace" for `length`, "must include" for the next
`offset`. A single-number property cannot express this. **This is why the buggy code had two variables**
(`$blockLen`, `$advanceLen`) at `EntityParser.php:141-142` and why one of them was wrong.

The docs name this exact class of property first (https://hypothesis.readthedocs.io/en/latest/tutorial/introduction.html/):

> Look for **round-trip properties: encode/decode, serialize/deserialize**, etc. These property-based tests tend to be
> both powerful and easy to write.

### > THE PROPERTY

> **∀ text, ∀ entity produced from `text`:**
>
> **`substr_utf16(text, offset, length)` contains no trailing whitespace, and the *next* entity's offset equals this `offset + length` plus the UTF-16 count of exactly the whitespace run that follows — i.e. `parse(text, entities)` returns entities such that `rtrim(substr_utf16(text, e.offset, e.length)) === substr_utf16(text, e.offset, e.length)`, and re-parsing the concatenation of all entity slices reproduces the original offsets.**

Written as the **strongest single invariant**, which is the one I would encode:

> **No produced entity's slice may end in a whitespace character.** If any generated input makes
> `rtrim(substr_utf16(text, e.offset, e.length)) !== substr_utf16(text, e.offset, e.length)`, the codec is wrong.

### Why an example test misses it

An example test asserts `parse("```php\ncode\n```")` yields `length == 4`. But the test author chose an input, and the
minimal rtrim counterexample is **any entity whose content ends in one whitespace code unit**. A human writing examples
writes *semantically interesting* inputs — real code blocks, real bold spans. Trailing-whitespace-with-clean-intent is
the kind of case you do not think to write, which is exactly Hypothesis's stated case for the technique
(https://hypothesis.readthedocs.io/en/latest/tutorial/introduction.html/): "Simply call your code with random inputs (of
the correct shape) from Hypothesis! **You might be surprised how often this finds crashes.**"

And it is not a crash — it is a *quiet wrong number*. Which makes it a property or nothing.

### What the generator must contain

Derived directly from the two contract clauses above:

1. **Whitespace-bearing texts.** Trailing spaces, `\t`, `\n`, `\r\n`, multiple, and mixed — appended to otherwise
   ordinary entity content. (The Hypothesis domain rule: most-general strategy; do not cap variety —
   https://hypothesis.readthedocs.io/en/latest/explanation/domain.html/.)
2. **Astral-plane characters** (U+10000+), because those are the ones that differ between code points and code units
   (https://core.telegram.org/api/entities) and produce an **off-by-one** length. BMP-only generators never find it.
3. **Nested and adjacent entities**, so the "next offset must include the whitespace" half is reachable — the failure
   needs two entities to express.
4. **Unpaired surrogates / lone high surrogates**, as the boundary of the UTF-16 domain. I did not scrape a Telegram
   statement on how lone surrogates must be treated; treat the expected value as **to be established from tdlib**, which
   the Telegram page cites as reference implementations (https://core.telegram.org/api/entities).

### The oracle — and why it must not be the production helper

⚠️ **Beck's mistake, verbatim: "copying actual, computed values & pasting them into the expected values of the test.
That defeats double checking, which creates much of the validation value of TDD."** (https://newsletter.kentbeck.com/p/canon-tdd)

So the property **must not** compute the expected length by calling `EntityParser::getUtf16Length()`. It must compute it
**independently**, from the spec — e.g. a deliberately naive `mb_strlen($s, 'UTF-16')` oracle written directly in the
test. Two independent implementations of the same rule agreeing is evidence; one implementation checking itself is
nothing. **This is the single highest-leverage detail in this whole file: the property must have an independent oracle,
or it reproduces the tautology that let the original bug through.**

### The shrunk counterexample, predicted

Hypothesis would reduce this failure to a **minimal** report (https://hypothesis.readthedocs.io/en/latest/glossary.html/).
For the rtrim defect the minimal case is a single entity with one trailing space — and the "smallest thing that still
fails" is exactly the artefact that makes the bug un-arguable in review.

---

## 4. THE COVERAGE CRITIQUE

### 4.1 The argument, from the strongest available source

Fowler's bliki is the sharpest statement in this ledger, and it is worth quoting at length because it is measured rather
than rhetorical (https://martinfowler.com/bliki/TestCoverage.html):

> From time to time I hear people asking what value of test coverage (also called code coverage) they should aim for, or
> stating their coverage levels with pride. **Such statements miss the point. Test coverage is a useful tool for finding
> untested parts of a codebase. Test coverage is of little use as a numeric statement of how good your tests are.**

> If you make a certain level of coverage a target, people will try to attain it. **The trouble is that high coverage
> numbers are too easy to reach with low quality testing.**

He names the ceiling he finds *suspicious*, not the floor:

> If you are testing thoughtfully and well, I would expect a coverage percentage in the upper 80s or 90s. **I would be
> suspicious of anything like 100%** - it would smell of someone writing tests to make the coverage numbers happy, but not
> thinking about what they are doing.

And his replacement criterion — the one I would actually put in a team standard, because it is behavioural rather than
numeric (https://martinfowler.com/bliki/TestCoverage.html):

> I would say you are doing enough testing if the following is true:
> - You rarely get bugs that escape into production, **and**
> - You are rarely hesitant to change some code for fear it will cause production bugs.

On how to use the tool at all (https://martinfowler.com/bliki/TestCoverage.html):

> So what is the value of coverage analysis again? Well it helps you find which bits of your code aren't being tested...
> **Do they worry you that they aren't being tested?**

And he limits its audience explicitly (https://martinfowler.com/bliki/TestCoverage.html): "By 'you' here I mean the people
writing the tests. **Coverage is of little value to management since you need a technical background to understand
whether the tests are good or whether the uncovered code is a problem.**"

Marick, quoted inside Fowler's piece, supplies the sharpest single line (https://martinfowler.com/bliki/TestCoverage.html):

> If a part of your test suite is weak in a way that coverage can detect, **it's likely also weak in a way coverage can't
> detect.**

Fowler links Marick's own paper for the long form (https://www.exampler.com/testing-com/writings/coverage.pdf), which
opens by defining "multiple condition coverage" as measuring "whether each logical condition in the code has evaluated
both true and false" — and notes "Many commercial tools measure some variant of this coverage; few measure anything
more powerful."

North reaches the same place from the outside-in angle, and adds the boolean-combination gap that line/branch metrics
have (https://outsidein.dev/concepts/why-tdd):

> But metrics can't tell you if you are making assertions about every important result; **in fact, you can max out the test
> coverage metrics without making any assertions at all!** Also, when you have complex boolean expressions, metrics don't
> generally check if you are testing every possible combination of boolean values.

### 4.2 The degeneracy case

The reductio, from Fowler's `AssertionFreeTesting` (https://martinfowler.com/bliki/AssertionFreeTesting.html): a company
made "a big point of using heavy testing with JUnit. Every public method had to have JUnit tests. They proudly showed the
client all the tests and the green bar. However there weren't any assertions in the JUnit tests... of course you can do
this and have **100% code coverage**". His footnote is fair and should travel with the reductio: "Although
assertion-free testing is mostly a joke, it isn't entirely useless. As Carlos Villela reminded me, some faults do show up
through code execution, eg null pointer exceptions."

### 4.3 Metrics table — what is defensible, and the evidence for each

| Metric | Defensible? | Evidence | Source |
| --- | --- | --- | --- |
| **Mutation score (MSI)** | **Yes — the strongest numeric metric** | "tests are actually able to **detect faults** in the executed code"; PIT calls it the "**gold standard** against which all other types of coverage are measured" | https://pitest.org/ |
| **Coverage as a *finding* tool, never a target** | **Yes, at low altitude** | "useful tool for finding untested parts of a codebase"; the question is "Do they worry you that they aren't being tested?" | https://martinfowler.com/bliki/TestCoverage.html |
| **Branch / multiple-condition coverage** | **Partly** | Stronger than statement coverage; "few measure anything more powerful". But still cannot express "every *important* boolean combination" | https://www.exampler.com/testing-com/writings/coverage.pdf · https://outsidein.dev/concepts/why-tdd |
| **Assertion density / assertion presence** | **Partly — as a *smell detector*, not a target** | Its value is that it catches the degenerate case. Fowler's judgement is scoped: assertion-free testing is "mostly a joke"; the goal is never "max the metric" | https://martinfowler.com/bliki/AssertionFreeTesting.html · https://outsidein.dev/concepts/why-tdd |
| **Line coverage % as a target** | **No** | "of little use as a numeric statement of how good your tests are"; "too easy to reach with low quality testing"; 100% is "suspicious" | https://martinfowler.com/bliki/TestCoverage.html |
| **Test-to-code ratio** | ⛔ **Not defensible on this evidence** | Nothing in any scraped source defends it. It is the same shape of vanity metric Fowler attacks. **UNSOURCED — recommend against.** | — |
| **Fowler's actual substitute** | **Yes — adopt this instead** | Escaped-defects rate + willingness-to-change. Both behavioural, neither gameable by writing more tests | https://martinfowler.com/bliki/TestCoverage.html |

**One number I will defend for this repo: MSI on `--git-diff-lines` only** — not on the whole tree. Rationale: it is
computed on the lines you changed (https://infection.github.io/guide/command-line-options.html), which is exactly where
an untested defect like ours lives, and it is the only one of the three tools' default thresholds that is documented as a
build-failing gate in PHP (https://infection.github.io/guide/command-line-options.html).

---

## 5. WOULD IT HAVE CAUGHT IT? — the two defects

**Defect A — the rtrim defect.** An entity length measured on untrimmed content, so the length included trailing
whitespace, violating the documented rule at https://core.telegram.org/api/entities. Fixed in
`src/Core/Entities/EntityParser.php:141` where `$blockLen` and `$advanceLen` are now computed separately.

**Defect B — a doubled-delivery defect.** The same update ingested and dispatched twice (e.g. a retry or a
redelivery that is not idempotent), so a consumer observes `n` updates where `n-1` happened. **No source needed — this
is the definition of the bug class**, and I note it explicitly so the verdicts below are not read as borrowed.

| Discipline | Defect A (rtrim) | Verdict | Defect B (doubled delivery) | Verdict |
| --- | --- | --- | --- | --- |
| **Line coverage** | **NO** — the line executed; defect invisible by construction | §4.1 | **NO** — the code path ran correctly, twice | §4.1 |
| **TDD (as a workflow)** | **CONDITIONAL** — caught *only if* the pre-written test list contained a trailing-whitespace case. TDD supplies no oracle; the list's content comes from reading the Telegram doc, not from the loop | §1.1 step 1 | **CONDITIONAL** — caught only if "redelivery is idempotent" was on the list | §1.1 |
| **TDD (Beck's anti-patterns specifically)** | **NO, if the suite has his mistake #3** — computing the expected length with the production `getUtf16Length()` helper is a tautology that passes while production is wrong | §1.5 | **NO, if the "assertion" mocks the store** — Beck's mistake #1/#2 | §1.5 |
| **Mutation testing** | **PARTLY — ~70%.** A `FunctionCallRemoval`/`MethodCallRemoval` mutant on `rtrim(...)` is very likely generated, and it *is* the buggy code. It is killed **iff** the suite already asserts on trailing-whitespace input. Not an independent oracle | §2.3 | **PARTLY.** A `FunctionCallRemoval` on a dedupe guard survives if no test redelivers. Also note the `-` mutants this produces are largely **equivalent** — `no-op` removals in idempotent paths — inflating the ignore list | §2.6 |
| **Property-based testing** | **YES — RELIABLY.** The rtrim rule is a stated invariant over generated text, so it is expressible as a property. An independent UTF-16 oracle catches it on the first run that generates a trailing whitespace code unit. Shrinking then reduces it to a 1-code-unit counterexample | §3.5 | **YES.** "Each update key is delivered at most once across an arbitrary redelivery sequence" is a stateful/model-based property. The canonical PBT shape — differential against a simpler model (https://hypothesis.readthedocs.io/en/latest/stateful.html/) — is exactly this | §3.4 |
| **Property-based + an independent oracle** | **YES — this is the only discipline that is unconditionally sufficient**, *provided* the oracle does not call the production helper | §3.5 | **YES** — same proviso | §3.5 |

**The uncomfortable row is "mutation testing".** It is the discipline that *feels* like the answer to "how do I know my
tests test anything", and it is genuinely the best numeric metric (§4.3). But on this defect class it is an **auditor of
assertion strength, not a detector**. It cannot create the assertion that is missing. Only a property creates it. And
note the row above it: a mutation-testing budget spent without properties mostly buys survivors, not detections.

---

## 6. THE DISCIPLINE A TEAM SHOULD ACTUALLY ADOPT, IN ORDER

Ordered by **marginal defect-detection per unit of cost on a protocol-boundary codebase**, which is the only ordering
that survives contact with a real repo.

### 0. Read the spec and write the *rule*, before writing any test
Not a code change — a written statement of the invariants, each traceable to a URL. For us: entity `length` excludes
trailing whitespace; the next `offset` includes it; lengths are UTF-16 **code units**, not code points
(https://core.telegram.org/api/entities). Beck's step 1 is a list of *behavioural scenarios*, and this list is the input to
that step. **Skip this and every later row is theatre** — this is the row that would have prevented the rtrim defect.

### 1. Properties first, on the codec, with an INDEPENDENT oracle
Because the contract is numeric and universal, it is expressible as invariants. Three properties minimum for this repo:

- **No entity slice ends in whitespace** (§3.5) — the rtrim rule, one side.
- **Offsets compose**: entity *i+1*'s `offset` equals entity *i*'s `offset + length` plus exactly the UTF-16 count of the
  intervening whitespace — the rtrim rule, other side.
- **Round-trip**: `parse(serialize(x)) == x`, over generated structures. Hypothesis names this class first: "Look for
  round-trip properties: encode/decode, serialize/deserialize... tend to be both powerful and easy to write"
  (https://hypothesis.readthedocs.io/en/latest/tutorial/introduction.html/).

Two non-negotiables: an oracle that does **not** call production code (§3.5), and the **example database** enabled so
failures replay (https://hypothesis.readthedocs.io/en/latest/tutorial/replaying-failures.html/) — without the second, row
1 is a flaky-test generator.

### 2. TDD the rest of the way, Beck's canon, not the slogan
Written test list → **one** test → make it pass → refactor
(https://newsletter.kentbeck.com/p/canon-tdd). The discipline's unique contribution here is the **interface/implementation
split** (§1.2): on a codec, this is what forces the byte-layout decision behind a named method instead of inline in the
loop, which is what makes row 1 possible. Beck's three named mistakes are the review checklist (§1.5) — and mistake #3,
copying computed values into expectations, is the one that would have silently endorsed the bug.

**Mostly inside-out** for the tokenizer, with **one outside-in wrapper** at the layer above (§1.3) — because a length-field
defect is a *rendering* defect, and only the level above can see the symptom. North's defect-localization argument
(https://outsidein.dev/concepts/outside-in-tdd) is exactly why: at the unit level the buggy length was structurally
valid.

### 3. Mutation testing as an AUDIT, scoped to the diff, with a baseline not a ratchet
Run Infection on `--git-diff-lines` only (https://infection.github.io/guide/command-line-options.html). Use MSI to answer
"are my new tests strong?", never "is my suite good?" — PIT's gold-standard framing
(https://pitest.org/) is about *detectability*, which is a property of tests, not of the codebase. Set `break` from a
**measured baseline**, never from a round number; the tools' own numbers are report colours, not standards (§2.4).
Expect equivalent mutants and hand-classify them; Stryker's own advice is "don't be scared of not 100%"
(https://stryker-mutator.io/docs/mutation-testing-elements/equivalent-mutants/).

### 4. Coverage as a low-altitude finding tool only, and never as a target
Run it, look at what is uncovered, and ask Fowler's question: "**Do they worry you that they aren't being tested?**"
(https://martinfowler.com/bliki/TestCoverage.html). Track it as a ratchet on *uncovered lines going up*, never as a
percentage going down. Explicitly **do not** adopt test-to-code ratio (§4.3).

### 5. Adopt Fowler's actual substitute as the lagging indicator
"You rarely get bugs that escape into production, **and** you are rarely hesitant to change some code for fear it will
cause production bugs" (https://martinfowler.com/bliki/TestCoverage.html). Both are behavioural, neither is gameable by
writing more tests, and the second one is the only metric that measures whether the suite is *useful* rather than
*present*.

### What each row is FOR, and what it is not

| Row | Catches | Cannot catch | Cost |
| --- | --- | --- | --- |
| Spec → written rules | The class of defect where nobody knew the rule | Bad implementation of a known rule | One session per protocol area |
| Properties + independent oracle | Wrong **values** (rtrim, UTF-16, idempotence) | Wrong *shape* the property didn't mention | Slow; needs failure replay |
| TDD (canon) | Hard-to-test structure, coupling, interface drift | Missing assertions on unlisted cases | Per feature; slows you down |
| Mutation (diff-scoped) | Weak assertions you already wrote | Assertions you never wrote | Linear in diff size |
| Coverage (finding tool) | Never-executed code | Everything else | Cheap |
| Escaped-defect rate | Everything, eventually | Nothing, in time | Retrospective |

### The one sentence

**TDD makes you write the test; only a property tells you the test is asserting the right number.** Our defect lived
entirely in that gap, and no amount of either discipline alone closes it.

---

## 7. SOURCE LEDGER — every URL in this file was scraped in this session

Primary sources (author's own site, or the tool's own documentation) unless labelled.

| # | URL | Type | What it was used for |
| --- | --- | --- | --- |
| 1 | https://newsletter.kentbeck.com/p/canon-tdd | **PRIMARY** — Kent Beck, own site | §1.1 five canon steps; step 1 behavioural list; step 2 one-test rule; §1.2 interface/implementation split; §1.5 the three named mistakes incl. copying computed values |
| 2 | https://outsidein.dev/concepts/why-tdd | **PRIMARY** — Dan North's book site | §1.2 interface-not-implementation; dependency argument; §1.4 the four "when not to TDD" cases incl. spikes; §4.1 coverage-can-be-maxed assertion-free |
| 3 | https://outsidein.dev/concepts/outside-in-tdd | **PRIMARY** — Dan North's book site | §1.3 "middle-out" tradeoffs; defect-localization; the two-level outside-in loop |
| 4 | https://core.telegram.org/api/entities | **PRIMARY** — the protocol spec | §0/§3.5 the rtrim rule verbatim (length excludes, next offset includes); UTF-16 **code units** not code points; tdlib/MadelineProto as reference implementations |
| 5 | https://pitest.org/ | **PRIMARY** — PIT docs | §2.1 "does **not** check that your tests are actually able to **detect faults**"; "gold standard"; partially-tested-codes-all-branches |
| 6 | https://pitest.org/faq/ | **PRIMARY** — PIT docs | §2.5 poor-coverage-is-not-slow (no cost for uncovered lines); three selection factors; the slow-excluded-tests trap; limit to changing code |
| 7 | https://pitest.org/quickstart/maven/ | **PRIMARY** — PIT docs | §2.4 `mutationThreshold` / `coverageThreshold` / `testStrengthThreshold`; equivalent-mutant warning; `thresholdPrecision` 0 blind spot |
| 8 | https://infection.github.io/ | **PRIMARY** — Infection docs | §2.2 adoption figures (vendor-reported, as of 2026-10-14); `--git-diff-lines`; "line coverage stops being convincing" |
| 9 | https://infection.github.io/guide/command-line-options.html | **PRIMARY** — Infection docs | §2.2/§2.4 `--min-msi`, `--min-covered-msi` "can be used with CI server"; §2.5 `--git-diff-lines` performance claim + legacy-file rationale; `--with-timeouts` |
| 10 | https://infection.github.io/guide/mutators.html | **PRIMARY** — Infection docs | §2.3 operator tables: `ConcatOperandRemoval`, `FunctionCallRemoval`, `IncrementInteger`, `Spaceship`, `CatchBlockRemoval`; group headings |
| 11 | https://stryker-mutator.io/docs/ | **PRIMARY** — Stryker docs | §2.1 killed/survived mechanism, verbatim |
| 12 | https://stryker-mutator.io/docs/stryker-js/configuration/ | **PRIMARY** — Stryker docs | §2.4 `thresholds: { high: 80, low: 60, break: null }` verbatim + four bands; `break: null` default |
| 13 | https://stryker-mutator.io/docs/mutation-testing-elements/equivalent-mutants/ | **PRIMARY** — Stryker docs | §2.6 equivalent mutants verbatim; "no definitive way… to find and ignore them"; "don't be scared of not 100% mutation score!" |
| 14 | https://stryker-mutator.io/docs/General/example/ | **PRIMARY** — Stryker docs | §2.x the documented example that reaches **100% coverage but ~60% mutation score** |
| 15 | https://hypothesis.works/articles/what-is-property-based-testing/ | **PRIMARY** — David R. MacIver, author of Hypothesis | §3.1 not-essential list; the fuzz-the-property definition; fuzzing vs PBT boundary; "10 example based tests ⇒ probably just example testing"; Conjecture |
| 16 | https://hypothesis.readthedocs.io/en/latest/glossary.html | **PRIMARY** — Hypothesis docs | §3.2 **minimal failing test case** definition + worked example (921, 212, 10 → 10 minimal); "does not shrink explicit examples" |
| 17 | https://hypothesis.readthedocs.io/en/latest/tutorial/introduction.html | **PRIMARY** — Hypothesis docs | §3.2 `max_examples` default 100; §3.5 **"Look for round-trip properties: encode/decode, serialize/deserialize"**; "random inputs… may find crashes" |
| 18 | https://hypothesis.readthedocs.io/en/latest/explanation/domain.html | **PRIMARY** — Hypothesis docs | §3.3 domain vs distribution split; "**most-general strategy**"; "limiting the variety of inputs can exclude the bug-triggering values"; "manage performance with `phases`… rather than weakening the test" |
| 19 | https://hypothesis.readthedocs.io/en/latest/stateful.html/ | **PRIMARY** — Hypothesis docs | §3.4 choose actions as well as values; "`@given` tests must be independent, rules can be chained"; `Bundle`; the differential-against-a-model example |
| 20 | https://hypothesis.readthedocs.io/en/latest/tutorial/replaying-failures.html/ | **PRIMARY** — Hypothesis docs | §3.2 replay is "almost as important as finding"; `ExampleDatabase`, `.hypothesis`; `Phase.explain` before `Phase.generate`; `@example` / `@reproduce_failure` |
| 21 | https://martinfowler.com/bliki/TestCoverage.html | PRIMARY — Martin Fowler | §4.1 the main critique; "upper 80s or 90s", 100% "suspicious"; the two-part sufficiency test; "Do they worry you…?"; "little value to management" |
| 22 | https://martinfowler.com/bliki/AssertionFreeTesting.html | PRIMARY — Martin Fowler | §4.2 the 100%-coverage-no-assertions reductio + the Villela footnote |
| 23 | https://www.exampler.com/testing-com/writings/coverage.pdf | PRIMARY — Brian Marick, *Testing Foundations* | §4.1 multiple-condition coverage definition; "few measure anything more powerful"; the misuse taxonomy |

---

## 8. DEAD ENDS — recorded, because a failed lookup is a finding

| URL | Outcome | Consequence |
| --- | --- | --- |
| https://martinfowler.com/articles/mutationTesting.html | **404** ("This is not the document you're looking for") | I expected a Fowler piece on mutation testing and would have cited it. **No Fowler mutation-testing source is used anywhere in this file.** PIT/Infection/Stryker carry §2 instead. |
| https://hypothesis.works/articles/example-based-testing/ | **404** ("File not found", GitHub Pages) | The example-vs-property comparison is sourced from the *what-is-property-based-testing* article instead (§3.1), which makes the same argument. |
| https://martinfowler.com/articles/is-tdd-dead.html | **404 / empty body** (3,859 bytes of nav chrome, no content) | I intended to source the "TDD is dead" controversy and its rebuttals. **§1.5 is therefore built from Beck's own named failure modes, not from a rebuttal essay.** This is a real gap: I have no sourced account of the TDD-criticism literature. |
| `firecrawl search "infection PHP mutation testing operators MSI threshold"` | **"No results found."** | Search degraded; recovered by scraping tool docs directly. |
| `firecrawl search "hypothesis property based testing shrinking counterexample generators stateful"` | **"No results found."** | Same. |
| `firecrawl search "mutation testing what coverage cannot measure equivalent mutants Stryker PIT"` | **"No results found."** | Same. |
| `firecrawl search "TDD criticism when not appropriate Kent Beck untested code…"` | **"No results found."** | Same. |
| https://dannorth.net/2009/02/outer-and-inner-tdd-and-bdd/ | **746 bytes — stub, no article body** | Dan North's original "outer and inner TDD" post did not yield content. §1.3 is sourced from his **own book site** (outsidein.dev) instead, which is the same author's position and is longer. |
| https://dannorth.net/2008/06/outside-in-tdd/ | **733 bytes — stub, no article body** | Same. |
| https://stryker-mutator.io/docs/General/example/ | Scrape OK, but see §8 note | Used only for the 100%-coverage/~60%-mutation contrast. |

**Three searches returned "No results found."** `firecrawl search` was unreliable in this session; `firecrawl scrape`
was reliable throughout. **The lesson for the next session: for tool documentation and author sites, go straight to
`scrape`; do not spend turns on `search` when the primary URL is already known.** The one real cost of this was the
missing TDD-criticism literature (§1.5), which remains the acknowledged gap in this file.

---

## 9. FALSIFIABLE RULES — what a reviewer can actually check

Each rule is stated so that violating it is *detectable*, not arguable.

1. **Every property test has an oracle that does not call production code.** Grep the property tests for the production
   helper name. A hit is a tautology and a rejection. (From Beck mistake #3,
   https://newsletter.kentbeck.com/p/canon-tdd.)
2. **Every codec property's generator can produce trailing whitespace AND at least one astral-plane code point.** If a
   generator cannot produce either, it structurally cannot find the rtrim or the code-point/code-unit bug
   (https://hypothesis.readthedocs.io/en/latest/explanation/domain.html/).
3. **The Hypothesis example database is enabled in CI.** Failing property runs must replay
   (https://hypothesis.readthedocs.io/en/latest/tutorial/replaying-failures.html/). A randomised suite without replay is a
   flaky suite.
4. **No coverage percentage appears as a merge gate.** Allowed as a *finding* tool only
   (https://martinfowler.com/bliki/TestCoverage.html).
5. **MSI is reported on the diff, against a recorded baseline, and never against a round number.** `break` is set from
   measurement, not from 80 (https://infection.github.io/guide/command-line-options.html/).
6. **Equivalent mutants are hand-classified with a written reason**, not silently ignored
   (https://stryker-mutator.io/docs/mutation-testing-elements/equivalent-mutants/).
7. **Any spike is re-TDDed, not retrofitted with green tests**
   (https://outsidein.dev/concepts/why-tdd). A spike's lessons land as a red test.
8. **No new randomised/property test is added to a suite without an independent expected-value source.** This is the rule
   that would have stopped the rtrim defect.

---

## 10. KNOWN LIMITATIONS OF THIS RESEARCH

- **No sourced TDD-criticism literature.** §1.5 is Beck's own failure modes; I have no sourced opponent to answer. Real
  gap, recorded in §8.
- **No sourced mutation-testing adoption rate.** §2.7 establishes only that all three tools default to *not* failing a
  build. "Does anyone enforce it in CI?" — enforcement is possible everywhere and required nowhere; the actual rate is
  **UNSOURCED**.
- **No sourced cost benchmark.** §2.5 gives the tools' own mitigation strategies, not measured wall-clock multipliers.
- **PHP has no Hypothesis.** Hypothesis is Python. The *model* transfers; the tooling needs a PHP equivalent and I did
  **not** research PHP property-testing libraries — deliberate scope limit, not an oversight, but it means §6-row-1 is
  currently unexecutable in this repo without further research. **This is the highest-value next lane.**
- **All operator, threshold and configuration claims are tool-documentation claims**, i.e. vendor-primary. They describe
  intended behaviour; I did not execute Infection, PIT or Stryker.
- **Defect B is defined, not researched.** Its verdicts are reasoning about the discipline, not cited evidence — flagged
  inline at §5.