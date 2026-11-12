STEP 2 of brain-test-smells: make failures READABLE, in tests/Core and tests/Mirror. Repo: /home/codeh/Documents/projects/teleframe

STEP 0 and STEP 1 ARE DONE. Do not redo them. Read .brain/evidence/2026-10-17-step0-kill-the-lies.md FIRST — it records the traps, including that `mb_strlen($s,'UTF-16')` does NOT convert and `self::fail()` inside a `catch` adds zero assertions on the green path.

YOUR AREAS: tests/Core and tests/Mirror only. Other lanes own the rest.

THE HEADLINE CASES — the worst assertion counts in the entire suite, all yours:
- tests/Core/MTProto/Transport/VaultMtprotoAnswererTest.php::test_local_auth_table_manufactures_already_authorized_answers — 63 assertions
- tests/Mirror/MirrorStoresWhatTheWireCarriesTest.php::test_a_get_dialogs_page_lands_every_fact_with_its_values — 36
- tests/Mirror/RelationIntegrityTest.php::test_model_relations_resolve_to_the_fk_pairs — 31
- tests/Core/MTProto/Crypto/ServerDhHandshakeTest.php::test_transcript_each_response_constructor_and_independent_key_derivation — 24
- tests/Core/EntityIndependentOraclePropertyTest.php::test_nested_entities_come_out_container_before_content — 19 (this one is MINE and deliberately property-based; do not "fix" it out of existence)
- tests/Core/Wire/EncryptedConnectionTest.php::test_batch_of_two_returns_both_results_keyed_correctly — 16

Suite-wide: 777 test methods contain control flow in the body, 1439 have >3 assertions, 326 have BOTH.

THE CRITICAL DISTINCTION — the corpus calls every `if`/`for`/`while` in a test body "a finding until proven otherwise", and gives FOUR remedies. Classify each hit as exactly one:
1. `if` steering to `fail` -> **Guard Assertion**.
2. A LOOP COMPUTING THE EXPECTED VALUE -> **Production Logic in Test**. THE DANGEROUS ONE: the test recomputes the expectation with the same primitive it checks, so a bug in that primitive passes. This is EXACTLY how our shipped rtrim defect hid, in this very area. Fix by ENUMERATING PRE-CALCULATED expected values; never use the SUT's own formula.
3. A loop searching a collection -> move into a **Custom Assertion** naming what it searched for.
4. A loop over input/expected PAIRS -> **one Test Method per condition** or a data provider. Often legitimate as written — do NOT reflexively "fix" it. Lean DAMP.

A HIGH-ASSERTION-COUNT METHOD IS NOT AUTOMATICALLY WRONG. A property-based test that asserts a property across a corpus is doing its job. The question is only whether a FAILURE would LOCALISE the defect. Judge that, not the number.

RULES: never weaken or delete an assertion to shorten a method; Assertion Roulette's signature is several assertions OF THE SAME KIND with no message where a failure names only the first — fix by giving every assertion past the first of its kind a minimal identifying message.

PROOF — an unobserved fix is not a fix. For each fix: plant the defect, run, PASTE THE RED, restore, paste green. Report honestly for anything you cannot break. `preg_*()` is BANNED in src/Core and must not be introduced into tests.

An editor formatter hook rewrites whole files on save here. Use surgical script patches and re-read your diff.

GATE: cd /home/codeh/Documents/projects/teleframe && timeout -k 5 600 vendor/bin/phpunit tests/Core tests/Mirror --colors=never
Do NOT commit. REPORT: classification counts by case (1/2/3/4), which of the six headline cases were genuine smells vs legitimately dense, red→green evidence.

I'll start by reading the evidence file and orienting on the two test areas.

Baseline green: 540 tests, 27268 assertions. Now the six headline cases.

Now a systematic control-flow census across my two areas.

Now a scanner for the Assertion Roulette signature: same-kind assertions, no message.

Starting the fixes. **Case 4 — ServerDhHandshakeTest** (24 bare assertions, zero control flow, worst roulette in the set).

Now the red proof. Two plants, one per previously-indistinguishable assertion.

Now the same two plants against the **unmodified** test file, to show what the reader lost before.

**Case 6 — EncryptedConnectionTest batch test** (15 bare).

**Case 1 — VaultMtprotoAnswererTest local auth table** (26 bare; three byte-identical `user` blocks).

**Case 3 — RelationIntegrityTest::test_model_relations_resolve_to_the_fk_pairs** (12 bare, inside a case-4 pair loop).

**Case 2 — MirrorStoresWhatTheWireCarriesTest.** First, a sweep for ternaries-in-assertions (case 2 hiding from the `if`/`for` grep).

The only genuine case-2 ternary is MirrorStores:396 — the rest are `??` read-guards or `?` inside TL signature strings.

Now the case-2 red→green proof. Plant the `participants_count` defect and compare before/after.

**Case 5 — EntityIndependentOraclePropertyTest nested-entity test** (12 bare; the property loop stays exactly as written).

All six headline cases done. Census now:

Now the red proof for the Custom Assertion.

Now the red proof for this batch — one plant per file.

Now the UpdatesMirror red proof, then the full gate.

All 14 worst-case methods done. Full gate:

Now the red proof for this batch — one plant per file.
