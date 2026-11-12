RESEARCH — write ONE file, stop when done. Be efficient.

TOOL: Firecrawl CLI, authenticated. BOTH `search` and `scrape` WORK.
  firecrawl search "q" -o .firecrawl/s.json --json   → URLs: jq -r '.data.web[].url' .firecrawl/s.json
  firecrawl scrape "<url>" -o .firecrawl/n.md
`.firecrawl/` is gitignored. Do not touch src/, tests/, or other .brain/evidence files. Do not commit.

ALREADY RESEARCHED — read and do NOT duplicate:
  .brain/evidence/2026-10-17-research-testing-discipline.md

YOUR TOPIC — **THE CRAFT OF WRITING AN INDIVIDUAL TEST.** How a competent engineer actually writes one: structure, naming, data, assertions.

FIND AND SCRAPE:
1. **ARRANGE-ACT-ASSERT** (AAA) as the canonical test structure — who defined it, the exact form, and what "one act per test" means. Also **GIVEN-WHEN-THEN** / BDD's contribution, and when each is better.
2. **TEST NAMING** — the conventions industry converged on: name-as-documentation, the "When/Should/It" forms, what makes a test name useful when it FAILS (the failure message is the API).
3. **TEST DATA BUILDERS and the fixture problem** — Meszaros's Test Data Builder pattern, Object Mother, the "Arrangement" refactoring. How teams avoid giant setup blocks and shared mutable fixtures.
4. **ASSERTIONS** — expressive/constraint assertion libraries (Hamcrest, AssertJ, FluentAssertions, Chai), why *custom domain assertions* beat raw compare, and the "assertion carries the diagnosis" rule. Also the anti-pattern of asserting on mock interactions instead of outcomes.
5. **PARAMETERIZED / DATA-DRIVEN TESTS** — data providers, JUnit-style, table-driven tests, and when a loop belongs INSIDE a test vs many tests.
6. **THE ASSERTION-ONE-BEHAVIOUR RULE** — and the real tension: one test with many assertions vs many tests. What industry actually does and why.

DELIVERABLE — `.brain/evidence/2026-10-17-research-test-craft.md`:
1. **THE ANATOMY OF A TEST** — structure (AAA / GWT), with the actual template and source.
2. **NAMING RULES** — the forms, with examples, and the rule about what a failure message must tell you.
3. **DATA & ARRANGEMENT** — the builder/mother patterns, with before/after code, and the rule for when a setup block has grown too large.
4. **ASSERTIONS** — the ladder from raw assert to custom domain assertion, with the diagnostic-quality argument.
5. **PARAMETERIZATION** — when to loop, when to make separate tests.
6. Close with **a template for a new test in a PHP/Laravel package**, with each choice justified by a source.

RULES: every claim carries a URL you actually scraped. UNSOURCED otherwise. Prefer primary sources. Label blogs.
Reply with only: sources scraped, the test template in <=12 lines, the 3 rules that most improve a weak test, 3 best URLs.

I'll start by checking the existing research file and setting up, then research the topic.

All sources gathered. Writing the deliverable.

**Sources scraped** (18 successful): PHPUnit 13.4 `writing-tests-for-phpunit.html` + `testdox.html` + `assertions.html` · Cucumber Gherkin reference · Dan North *Introducing BDD* · Meszaros **Assertion Roulette**, **Obscure Test**, **Creation Method**, **Fixture Setup Patterns**, **Test Smells** (all via Internet Archive — live `xunitpatterns.com` is unreachable) · Fowler **ObjectMother** + **TellDontAsk** · AssertJ docs (custom + soft assertions) · Hamcrest · Chai · pytest parametrize · Laravel Eloquent factories · Laravel testing.

**Test template:**
```php
final class RelaySwitchTest extends TestCase
{
    public function it_switches_the_active_account_to_the_target(): void
    {
        // Arrange — fresh, minimal, only what the assertion depends on
        $manager = $this->fake();
        $target  = Account::factory()->make(['id' => 7]);

        // Act — exactly one call; a second act is a second test
        $active = $manager->switchTo($target);

        // Assert — one cohesive outcome, asserted as a whole so the failure carries the diagnosis
        $this->assertSame(['account_id' => 7, 'switched_at' => $active->switchedAt], $active->toArray());
    }
}
```

**The 3 rules that most improve a weak test:**
1. **The name must be a sentence, and the assertion must carry the diagnosis.** PHPUnit 13.4: *"assert the data structure as a whole using a single assertion… shows all values that differ, not just the first one."* A red test must localize a defect, not merely detect it.
2. **One act per test — split on structure, not on assertion count.** PHPUnit: *"Do not use a data provider when: the cases require different assertions or a different structure."* Nobody credible says "one assertion"; everyone says "one behaviour."
3. **Arrange only what the assertion depends on.** Pass only attributes that *affect the outcome* — if removing it leaves the test green, it was never part of the behaviour.

**3 best URLs:**
- `https://docs.phpunit.de/en/13.4/writing-tests-for-phpunit.html` — AAA, first-failure-only mechanics, explicit data-provider allow/deny lists
- `https://web.archive.org/web/20161130205738/http://xunitpatterns.com/Assertion%20Roulette.html` — the one-vs-many rule, with before/after
- `https://cucumber.io/docs/gherkin/reference/` — one `When` = one event; Background ≤4 lines; assert observable outcomes

Two gaps recorded rather than papered over: Meszaros' **Test Data Builder** and the **AAA origin (Bill Wake)** are unsourced here — the Wayback Machine has no snapshot of the former and searches for the latter returned nothing.

<goal_continuation>
<progress_budget>
turns_remaining: 39
tokens_remaining: 9007199254601370
elapsed_seconds: 351
</progress_budget>
Continue the next concrete step; inspect and repair failures.
Completion format—consecutive plain lines; no Markdown/backticks/blank line:
[goal:evidence] <proof>
[goal:complete]
Need user input? State why before [goal:blocked].
</goal_continuation>
