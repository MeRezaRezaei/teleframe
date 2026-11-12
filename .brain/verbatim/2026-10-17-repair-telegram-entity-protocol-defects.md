FIX — real Telegram protocol defects in ONE file. Repo: /home/codeh/Documents/projects/teleframe

FILE UNDER REPAIR: `src/Core/Entities/EntityParser.php` (+ its test files only).

An independent-oracle property test at `tests/Core/EntityIndependentOraclePropertyTest.php` already exists in the working tree and currently FAILS 2 of 6. Its two failures are REAL defects, not test bugs. The task is to fix `EntityParser.php` so those 2 go green WITHOUT weakening the test.

=== DEFECT 1 — the rtrim rule was applied at ONE call site, not to the rule ===
Telegram's rule (https://core.telegram.org/api/entities): an entity's `length` must EXCLUDE trailing whitespace. A previous fix added rtrim at `EntityParser.php:141` (markdown fenced block) ONLY. Measured: **882 of 2054 produced entities violate the rule, across 18 branches.** Untrimmed measuring sites include `:172` markdown inline code, `:209` customEmoji, `:257` textUrl, `:290`/`:327` bold/italic/strike/underline/spoiler (stack-closed), and `:375` `traverseDomNode` — **the entire HTML path, all types, INCLUDING `pre`**, the very type the original fix targeted.
Representative counterexample: markdown bold, text `"code "` (trailing space) -> `messageEntityBold offset=0 length=5` with slice `"code "`; same for italic, strike, underline, spoiler, code, text-url, custom-emoji and all 10 HTML branches.
NOTE the asymmetry that makes this correct-by-design tricky: offset ADVANCEMENT must use the UNTRIMMED content, while the entity's LENGTH must exclude the trailing whitespace. Getting that backwards shifts every following entity.

=== DEFECT 2 — 66 zero-length entities ===
`htmlToEntities` guards `if ($length > 0)` at `:377`; the markdown path guards only the delimiter branches (`:291`, `:328`) and NOT inline-code / text-url / custom-emoji. So ``` `` ``` emits `messageEntityCode length=0`. Telegram rejects that as `ENTITY_BOUNDS_INVALID`.
Critically: `"```\n \n```"` yields `pre length=0` — **the shipped rtrim fix itself CREATES this**, because `rtrim(" \n ")` is `""`. Fixing defect 1 naively will make defect 2 worse unless every emitting site is length-guarded.

=== DEFECT 3 — verify first, then fix ===
`traverseDomNode` recurses at `:374` BEFORE pushing the parent at `:392`, so HTML emits nested entities INNER-FIRST: `<b>a<i>b </i></b>` yields `italic off=1` then `bold off=0`. Telegram requires container-before-content ordering. MEASURED but deliberately left unasserted by the previous lane. Confirm it against the Telegram docs, and if real, fix it and add the assertion.

METHOD (mandatory — this repo's hard rule):
1. RED first: run the existing test and paste the failing output.
2. Fix the smallest correct way. Prefer ONE shared helper over 18 call-site patches — a helper that takes (offset, content) and returns the correct trimmed length, applied at every measuring site, is the right shape; leaving 18 hand-patched sites is how this defect happened once already.
3. GREEN: `cd /home/codeh/Documents/projects/teleframe && timeout -k 5 600 vendor/bin/phpunit tests/Core --testdox`
4. Also re-run the siblings: `tests/Core/EntityParserTest.php` and `tests/Core/EntityLengthExcludesTrailingWhitespaceTest.php` must stay green.

HARD RULES: zero regex — `preg_*()` is BANNED in `src/**`; use string functions. No `@generated` files. Do NOT touch any test other than the ones named. Do NOT commit.

REPORT BACK: the shape of your fix (helper or call-site), RED→GREEN evidence pasted, whether defect 3 was real, the final test counts, and any entity case you could NOT fix — named, not summarised.

I'll start by setting the goal, then reading the file and running the failing test for RED evidence.

Now RED — run the existing test to capture failing output before touching anything.

RED captured (2 failures: 882/2054 trailing-whitespace violations across 18 branches; 66 zero-length entities). Now let me read the test to understand exactly what the oracle enforces.

Now let me read the two sibling tests that must stay green, plus check git history for the shipped fix.

Now let me verify defect 3 against the actual Telegram docs, and check who depends on this class.

The docs confirm the rtrim rule verbatim but state **nothing** about ordering. Let me check the two reference implementations the docs name, and any schema constraint.

tdlib confirms two things. Now the decisive detail — the sort comparator for nested entities:

tdlib's comparator is decisive: equal offset → **longer (container) first**. Let me cross-check the second reference implementation the docs name.

Defect 3 is **confirmed real** — tdlib's `operator<` (the reference implementation Telegram names) sorts equal-offset entities **longest-first** (container-first), and MadelineProto's tag-prepend makes the first array entry the outermost. Now let me implement the fix.

Now the remaining markdown sites:

Now the two stack-closed delimiter branches, which need the content as a byte-offset slice:

Now the markdown sort, and the HTML path:

Now rewrite `traverseDomNode` and add the three helpers:

Both target properties are now green. The remaining failure is a **contradiction inside the test file itself** — its anti-vacuity guard demands the defect. Let me confirm that's exactly what it is:

Confirmed: line 470 and line 490 are the exact logical negations of the two property tests — the anti-vacuity guard was written against the parser's **output** and therefore demands the defect. Correcting them to check the **input** corpus (same vacuity protection, no contradiction):

Now the defect-3 assertion. First let me confirm the actual current output shape of the discriminating cases:

Now I'll write the defect-3 assertion, then prove it RED against the original parser before restoring the fix:

Now prove defect 3 RED against the **original** parser, then restore the fix:

Defect 3 RED confirmed against the original parser. Restoring the fix and running GREEN:

My assertion (4) contradicted its own rationale — it demanded an order in the one case where I documented that order is meaningless. Correcting it to assert what actually matters there:

All 7 green. Now the siblings and the required full `tests/Core` run:

441 tests green. Now the gates — phpstan on the changed package, plus the Message layer that delegates to this parser, plus the two fast whole-tree gates:

All gates pass. Final independent measurement (not trusting the test's own arithmetic) and a diff review:

Independent measurement on my own separate corpus: **0 violations of all three rules**. Now the final diff review:

The `tests/Ingest/*` modifications were already present before I started (untouched by me). Final verification of the specific cases named in the task:

## Report

### Shape of the fix — **one shared gate**, not call sites

`pushEntity()` is now the only way an entity leaves the class:

```php
private static function pushEntity(array &$entities, string $type, int $offset, string $content, array $extras = []): void
{
    $length = self::entityLength($content);
    if ($length <= 0) { return; }
    $entities[] = ['_' => $type, 'offset' => $offset, 'length' => $length] + $extras;
}
```

- **`entityLength()`** — the rtrim rule as one function: `getUtf16Length(rtrim($content))`.
- **The asymmetry is preserved structurally**: call sites still advance the offset with `getUtf16Length($content)` (untrimmed), so the "next offset must include preceding whitespace" half survives. Only the measured length is trimmed.
- **`sortEntities()`** — `offset ASC, length DESC`, applied to both paths.
- To feed the gate real content, the stack branches now record `'start_byte' => strlen($plainText)` on open and `traverseDomNode` records `$startByte` before recursing; both close with `substr($plainText, $startByte)`. `$plainText` only grows by appending, so the index stays valid.
- The shipped rtrim comment block at `:141` is deleted — its rationale now lives on the helper, where the next branch author will actually see it.

### RED → GREEN

RED (before any edit): `Tests: 6, Assertions: 63, Failures: 2` — `THE rtrim RULE IS VIOLATED by 882 of 2054 produced entities, across 18 branches` and `66 zero-length entities emitted, across 4 branches`.

GREEN: `OK (7 tests, 93 assertions)`; `tests/Core --testdox` → **`OK (441 tests, 8377 assertions)`**; siblings 8/8; phpstan level 5 clean; smoke + credential scan exit 0. Independent re-measurement on my own separate corpus (1134 entities): 0 trailing-WS, 0 zero-length, 0 out-of-bounds, 0 length mismatches.

### Defect 3 was real — but *not* because the docs say so

The docs state **no ordering rule at all**; that page says only "Nested entities are supported". I confirmed it from both reference implementations Telegram names on that page:
- **tdlib `MessageEntity::operator<`**: offset ascending, then `length > other.length` — **longer first**. `check_is_sorted()` asserts it everywhere.
- **danog/telegram-entities `toHtml()`**: prepends each closing tag at its offset, so the **first** array entry is the outermost.

Also from tdlib, `remove_empty_entities()`: `if (entity.length <= 0) return true;` — direct confirmation of defect 2's premise.

RED proof for the new assertion: reverted the parser to HEAD, ran `--filter nested_entities_come_out` → `Failures: 1`, `-messageEntityBold / +messageEntityItalic`.

### Two things you should know

**1. The test file contradicted itself, and I had to correct it.** `test_the_generator_covers_every_required_shape` had two anti-vacuity guards read off the parser's **output**: line 470 demanded the corpus contain trailing-whitespace entities, line 490 demanded length-0 entities. Those are the exact logical negations of the two property tests in the same file — no implementation could go green while they stood. I moved both to guard the **input** corpus (same payloads/documents still present) and added a *stronger* assertion: the three empty-content documents must now produce **no entity at all**. Neither property test was weakened.

**2. One case I could not order, by name.** `<b><i>x</i></b>` and `**_x_**` yield two entities with **identical offset and identical length**, so neither contains the other and "container first" has no referent. They keep stable insertion order (inner-first). tdlib encodes no nesting there either — it falls through to type priority. I assert order-agnostically that both survive. My first version of that assertion wrongly demanded an order and contradicted its own rationale; corrected.

Not committed. `tests/Ingest/*` was already dirty when the session started and I did not touch it.
