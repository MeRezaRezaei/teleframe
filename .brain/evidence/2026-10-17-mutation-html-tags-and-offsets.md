# Mutation: the HTML-tag and offset gaps in `src/Core/Entities/EntityParser.php`

Lane owner: HTML-tag family + the four individually-named holes.
Date: 2026-10-17. `src/Core/Entities/EntityParser.php` was **not modified** —
sha256 `01616c470ad4dd4b9a215ab98d861f710afe28aec749431aaf65bbee3f5303c4`,
identical before and after, and `git diff -- src/Core/` is empty. Every change
is two new test files. Nothing committed.

```
?? tests/Core/EntityParserHtmlTagMappingTest.php
?? tests/Core/EntityParserMarkdownOffsetTest.php
```

---

## 0. Measurement setup — reproducing the scope before touching anything

The measuring lane's scope gotchas, honoured exactly: config key
`phpUnit.configDir` (NOT `phpUnitConfig`), `source.directories` ABSOLUTE, config
kept in `/tmp`, `--with-timeouts` on every run so the infinite-loop timeouts are
not scored as kills.

`/tmp/inf-entityparser.json`:

```json
{
    "source": { "directories": ["/home/codeh/Documents/projects/teleframe/src/Core/Entities"] },
    "logs": { "text": "/tmp/inf-entityparser.log" },
    "mutators": { "@default": true },
    "minMsi": 0, "minCoveredMsi": 0, "timeout": 10, "threads": 8,
    "testFramework": "phpunit",
    "phpUnit": { "configDir": "/home/codeh/Documents/projects/teleframe" }
}
```

Command (identical for before and after — only the coverage report differs,
because it is generated from the covering test set, which is what changed):

```bash
XDEBUG_MODE=coverage timeout -k 10 3000 vendor/bin/infection \
  --configuration=/tmp/inf-entityparser.json --coverage=/tmp/infcov \
  /home/codeh/Documents/projects/teleframe/src/Core/Entities/EntityParser.php \
  --with-timeouts --threads=8 --no-progress --only-covering-test-cases --skip-initial-tests
```

Coverage is pre-generated from the seven covering test files rather than from a
whole-suite initial run, so the run is scoped and does not occupy the machine:

```bash
XDEBUG_MODE=coverage timeout -k 5 900 vendor/bin/phpunit \
  tests/Core/EntityParserTest.php tests/Core/EntityIndependentOraclePropertyTest.php \
  tests/Core/EntityLengthExcludesTrailingWhitespaceTest.php \
  tests/Message/EntityParserW17Test.php tests/Message/MarkdownEntityParserTest.php \
  tests/Core/EntityParserHtmlTagMappingTest.php tests/Core/EntityParserMarkdownOffsetTest.php \
  --coverage-xml /tmp/infcov2/coverage.xml --log-junit /tmp/infcov2/junit.xml \
  --coverage-filter src/Core/Entities
```

**Baseline reproduced**: 404 mutations generated, 258 killed, 137 escaped,
9 timeouts, Covered Code MSI **63%**. The escaped count (137) matches the
measuring lane exactly and the generated-mutant count (404) matches exactly, so
the scope is the same. Their killed/timeouts split (264/0) differs from mine
(258/9) by six mutants of timeout accounting; every comparison below is a
controlled pair — same config, same command, only the two test files added.

---

## 1. Confirming each site, and one correction to the stated root cause

All eleven `MatchArmRemoval` mutants are reported at
`src/Core/Entities/EntityParser.php:501` — that is the `return match ($tagName)`
expression they rewrite. The individual arms are the lines below, and each
survivor's diff was read out of `/tmp/inf-entityparser.log` before any test was
written.

| # | file:line | mutation | escaped because |
|---|---|---|---|
| 127 | `:502` | `'b', 'strong' => …` → `'b' => …` | no `<strong>` in any test |
| 128 | `:503` | `'i', 'em' => …` → `'i' => …` | no `<em>` in any test |
| 129 | `:504` | `'u', 'ins' => …` → `'u' => …` | no `<ins>` in any test |
| 130 | `:504` | `'u', 'ins' => …` → `'ins' => …` | no `<u>` in any test |
| 131 | `:505` | `'s','strike','del' => …` → `'s','del' => …` | no `<strike>` in any test |
| 132 | `:505` | `'s','strike','del' => …` → `'strike','del' => …` | no `<del>` in any test |
| 133 | `:505` | `'s','strike','del' => …` → `'s','strike' => …` | no `<s>` in any test |
| 134 | `:507` | arm `'pre' => 'messageEntityPre'` deleted | see below |
| 135 | `:508` | arm `'tg-spoiler' => 'messageEntitySpoiler'` deleted | see below |
| 136 | `:512` | `default => null,` deleted | no unmapped element anywhere |
| 137 | `:511` | arm `'tg-emoji' => 'messageEntityCustomEmoji'` deleted | see below |

Also confirmed, and named individually in the brief:

| # | file:line | mutation |
|---|---|---|
| 84 | `:190` | `['document_id' => (int) $emojiId]` → `['document_id' => $emojiId]` |
| 21 | `:125` | `$utf16Offset += self::getUtf16Length($blockContent);` → `$utf16Offset = …` |
| 117 | `:488` | `if ($tagName === 'a' && $element->hasAttribute('href'))` → `\|\|` |
| 115 | `:338` | `ProtectedVisibility` on `traverseDomNode()` |
| 126 | `:499` | `ProtectedVisibility` on `mapTagToEntityType()` |

### The correction, because it changed what the fix had to be

The brief's root cause for 134/135/137 was *"no `<pre>` in HTML at all"*. That
is not what the tree says. `tests/Core/EntityIndependentOraclePropertyTest.php:153-167`
already feeds **all** of `<u>`, `<s>`, `<pre>`, `<a href>`, `<tg-emoji
emoji-id="7">`, `<blockquote>` and `<tg-spoiler>` through a
wrapper × payload × decoration corpus, and `:553-565` already asserts that every
one of the ten entity types is produced.

The measured reason those four arms still survive is sharper, and it is a
property of the **assertion**, not of the corpus:

- the property is `rtrim`-stability **of the entities that came back**
  (`test_no_produced_entity_slice_ends_in_whitespace`, `:603`). Delete an arm and
  *fewer* entities come back; every survivor is still rtrim-stable, so the
  property holds on a reduced output. A property test over a reduced output
  cannot detect the reduction.
- the type-coverage assertion at `:553` is also satisfied from the **markdown**
  side: `__underline__` still produces `messageEntityUnderline`, `~~…~~` still
  produces Strike, the fenced block still produces Pre. So dropping the HTML arm
  for a type the markdown corpus also produces is invisible to that gate too.

Only `strong` / `em` / `ins` / `strike` / `del` were genuinely absent from every
input (verified: `grep -rnoE "<(/?)(strong|em|ins|strike|del|div)\b"` over the five
covering files returned nothing), and only `default => null` had no unmapped
element to hold it down.

The consequence for the fix is the whole design of the new file: **every test
asserts the entity EXISTS — type, offset, length — not a property of it.** The
phrase for this is in the new class docblock so the next agent does not rebuild
a property test here and call it coverage.

---

## 2. The tests

### `tests/Core/EntityParserHtmlTagMappingTest.php` (15 tests, 74 assertions)

| test | kills |
|---|---|
| `test_each_html_tag_alias_emits_its_own_entity_type` (10 data rows) | 127, 128, 129, 130, 131, 132, 133, 134, 135, 137 |
| `test_html_pre_entity_rtrims_its_length_and_later_offsets_still_advance` | 134 (again), and pins `<pre>` geometry |
| `test_unmapped_elements_produce_their_text_and_no_entity` | 136 |
| `test_anchor_without_href_yields_a_text_url_entity_with_no_url` | 117 (attribute half) |
| `test_non_anchor_element_carrying_href_is_not_given_a_url` | 117 (tag half) |
| `test_tg_emoji_document_id_is_an_int_on_the_wire` | 123, 124 |

### `tests/Core/EntityParserMarkdownOffsetTest.php` (2 tests, 13 assertions)

| test | kills |
|---|---|
| `test_markdown_custom_emoji_document_id_is_an_int` | 84, 85 |
| `test_fenced_block_advances_the_offset_over_its_untrimmed_content` | 21 |

Two choices worth naming:

**`assertSame`, not `assertEquals`, on every numeric and type assertion.** Offsets
and lengths are UTF-16 code units, so `7` must be `7` and not `'7'`. A loose
comparison is exactly the comparison that lets the `CastInt` mutations through
unremarked — and it is also the reason `document_id` is probed with a
**leading-zero** id: `(int) '007'` is `7` while an uncast value stays `'007'`.
Against id `7` a loose assertion would have passed with the cast deleted.

**One markdown document pins three distinct bugs at once.** For
`"head\n```\ncode\n  \n```\n*b*"` the plain text is `"head\n\ncode\n  \n\nb"`, and
hand-counted in UTF-16 units:

```
h 0  e 1  a 2  d 3  \n 4  \n 5  c 6  o 7  d 8  e 9  \n 10  ␠ 11  ␠ 12  \n 13  \n 14  b 15
```

The fenced content is units 5-13 — **nine** units including the `"  \n"` tail.

- pre **length = 5**, not 9 → rtrim happened. Reporting 9 renders `"code\n  "`
  inside the code block: the defect this parser was shipped-and-fixed for.
- next entity **offset = 15**, not 11 → the advance covered the UNTRIMMED nine
  units plus the separating newline. Trimming the advance satisfies the rtrim
  rule and shifts every later entity by four units.
- next entity **offset = 15**, not 10 → the advance was an accumulation onto the
  running offset (5 + 9 + 1). `=` instead of `+=` restarts the count at 9.

`test_html_pre_entity_rtrims_its_length_and_later_offsets_still_advance` is the
HTML counterpart of the same rule on the `<pre>` arm, which is why 134 is not
cosmetic in this file: `<pre>` is the exact entity type of the shipped defect.

---

## 3. Red / green, per survivor — planted, run, restored

Harness: `/tmp/tf-prove.py` drives `/tmp/tf-mutations.json`. For each mutant it
copies the pristine file aside, asserts the byte anchor occurs **exactly once**,
plants, runs the two new test files, restores, and asserts the restore is
**sha256-identical** to the pre-run hash. A restore that was not byte-identical
would abort the run.

```
##### 127 MatchArmRemoval 'strong' (line 502) -> RED  [phpunit exit 1]
      <strong>x</strong> must produce exactly ONE entity of type messageEntityBold — a DROPPED match arm produces ZERO entities, which is the whole mutation this test exists to catch
      Failed asserting that actual size 0 matches expected size 1.
      Tests: 17, Assertions: 84, Failures: 1.
      restored byte-identical: True

##### 128 MatchArmRemoval 'em' (line 503) -> RED  [phpunit exit 1]
      <em>x</em> must produce exactly ONE entity of type messageEntityItalic — …
      Failed asserting that actual size 0 matches expected size 1.
      restored byte-identical: True

##### 129 MatchArmRemoval 'ins' (line 504) -> RED  [phpunit exit 1]
      <ins>x</ins> … Failed asserting that actual size 0 matches expected size 1.
      restored byte-identical: True

##### 130 MatchArmRemoval 'u' (line 504) -> RED  [phpunit exit 1]
      <u>x</u> … Failed asserting that actual size 0 matches expected size 1.
      restored byte-identical: True

##### 131 MatchArmRemoval 'strike' (line 505) -> RED  [phpunit exit 1]
      <strike>x</strike> … Failed asserting that actual size 0 matches expected size 1.
      restored byte-identical: True

##### 132 MatchArmRemoval 'del' (line 505) -> RED  [phpunit exit 1]
      <s>x</s> … Failed asserting that actual size 0 matches expected size 1.
      restored byte-identical: True

##### 133 MatchArmRemoval 's' (line 505) -> RED  [phpunit exit 1]
      <del>x</del> … Failed asserting that actual size 0 matches expected size 1.
      restored byte-identical: True

##### 134 MatchArmRemoval 'pre' (line 507) -> RED  [phpunit exit 1]
      <pre>x</pre> … Failed asserting that actual size 0 matches expected size 1.
      Failed asserting that actual size 1 matches expected size 2.
      restored byte-identical: True

##### 135 MatchArmRemoval 'tg-spoiler' (line 508) -> RED  [phpunit exit 1]
      <tg-spoiler>x</tg-spoiler> … Failed asserting that actual size 0 matches expected size 1.
      restored byte-identical: True

##### 137 MatchArmRemoval 'tg-emoji' (line 511) -> RED  [phpunit exit 1]
      <tg-emoji emoji-id="7">x</tg-emoji> … Failed asserting that actual size 0 matches expected size 1.
      Failed asserting that null is identical to 'messageEntityCustomEmoji'.
      restored byte-identical: True

##### 136 MatchArmRemoval default (line 512) -> RED  [phpunit exit 2]
      UnhandledMatchError: Unhandled match case of type string
      Tests: 17, Assertions: 85, Errors: 1.
      restored byte-identical: True

##### 84 CastInt (int) $emojiId (line 190) -> RED  [phpunit exit 1]
      Failed asserting that '007' is identical to 7.
      restored byte-identical: True

##### 85 ArrayItemRemoval document_id (markdown) (line 190) -> RED  [phpunit exit 1]
      Failed asserting that null is identical to 7.
      restored byte-identical: True

##### 123 CastInt (int) emoji-id attr (line 493) -> RED  [phpunit exit 1]
      Failed asserting that '007' is identical to 7.
      restored byte-identical: True

##### 124 ArrayItemRemoval document_id (html) (line 493) -> RED  [phpunit exit 1]
      Failed asserting that null is identical to 7.
      restored byte-identical: True

##### 21 Assignment += -> = at pre block (line 125) -> RED  [phpunit exit 1]
      Failed asserting that 10 is identical to 15.
      restored byte-identical: True

##### 117 LogicalAnd -> LogicalOr at href guard (line 488) -> RED  [phpunit exit 1]
      Failed asserting that an array does not have the key 'url'.
      Failed asserting that an array does not have the key 'url'.
      restored byte-identical: True

##### 115 ProtectedVisibility traverseDomNode (line 338) -> GREEN  [phpunit exit 0]
##### 126 ProtectedVisibility mapTagToEntityType (line 499) -> GREEN  [phpunit exit 0]
      restored byte-identical: True
```

Two of these are worth reading closely rather than skimming:

- **136** is the only one that surfaces as a PHP **error** rather than a failed
  assertion. Deleting `default => null` makes `match` raise
  `UnhandledMatchError` on any unmapped tag, so the `<div>` document turns a
  thrown `Error` into a red test. Infection counts an erroring test as detected;
  the run below confirms 136 is gone from the escaped list.
- **117** kills on BOTH halves of the `&&`, not one. Weakened to `||`,
  `<a>no href</a>` ships `url => ''` (a link to nowhere, because
  `getAttribute()` on a missing attribute returns the empty string) and
  `<b href="…">` ships a `url` on a `messageEntityBold`, which has no `url`
  field on the wire and which Telegram rejects as malformed.

Restored GREEN, all seven covering files, unmutated:

```
$ vendor/bin/phpunit tests/Core/EntityParserHtmlTagMappingTest.php tests/Core/EntityParserMarkdownOffsetTest.php
OK (17 tests, 87 assertions)

$ vendor/bin/phpunit tests/Core/EntityParserTest.php … tests/Core/EntityParserMarkdownOffsetTest.php
OK (55 tests, 306 assertions)
```

---

## 4. `ProtectedVisibility` ×2 — UNKILLABLE, proved rather than assumed

The brief asks for the reachability determination and for proof, not for a
manufactured kill. Three facts, in order.

**1. Both mutants are empirically unkillable.** `protected` → `private` planted
on *both* methods at once, whole covering set, not just the new tests:

```
planted: protected -> private on traverseDomNode() and mapTagToEntityType()
--- whole covering set, both mutants planted
.......................................................           55 / 55 (100%)
OK (55 tests, 306 assertions)
    [exit 0]
restored byte-identical: True
```

**2. Every call site is inside the class.** Whole-repo grep — three call sites,
all `self::`:

```
src/Core/Entities/EntityParser.php:54:   self::traverseDomNode($body, $plainText, $utf16Offset, $entities);
src/Core/Entities/EntityParser.php:356:  self::traverseDomNode($child, $plainText, $utf16Offset, $entities);
src/Core/Entities/EntityParser.php:358:  $entityType = self::mapTagToEntityType($tagName);
```

No subclass anywhere: `grep -rn "extends[[:space:]]\+EntityParser\b" --include=*.php .`
exits 1, no match. `traverseDomNode`'s only other caller is its own recursion.
For every execution path that exists in this package, `private` and `protected`
are the same thing.

**3. …but the mutation is genuinely observable — from outside.** `/tmp/tf-visibility-probe.php`
is a subclass reaching the protected surface, run against the pristine source
and then against the planted mutation:

```
### PRISTINE (protected):
mapTagToEntityType('strong') via subclass = 'messageEntityBold'
   traverseDomNode via subclass -> [{"_":"messageEntityBold","offset":0,"length":1}]
PROBE-OK: the protected surface is reachable from a subclass.

### MUTATED (private):
mapTagToEntityType('strong') via subclass = PHP Fatal error:  Uncaught Error: Call to private method
  MeRezaRezaei\Teleframe\Core\Entities\EntityParser::mapTagToEntityType() from scope TfVisibilityProbe
```

So the honest verdict is not "harmless". It is: **the mutation is a real change
to a live part of the package's subclass API, and no test in this repository can
see it, because nothing in this repository is outside the class.** `EntityParser`
is a published, non-final class in a public package, so `protected` here is a
subclass contract rather than an accident — changing it to `private` would be a
breaking change for a consumer subclass in the wild, which is an argument for
leaving it alone.

Two ways to "kill" these mutants were available and both were declined:

- a reflection change-detector — `(new ReflectionMethod(…))->isProtected()` —
  which asserts the current spelling of the code rather than any behaviour, and
  fails the moment the keyword is rewritten for a good reason;
- inventing a `TfVisibilityProbe` subclass inside `tests/`, which would make the
  mutant observable by *adding the missing caller* rather than by observing the
  one that exists.

Neither was written. **Killed: no. Unkillable: yes, with the proof above.**

A judgement call left for the operator rather than taken unilaterally: flipping
these two to `private` would make Infection generate no `ProtectedVisibility`
mutants at all and lift the number again. That would be a source change with no
behavioural content, made to move a metric — so it is reported, not done.

---

## 5. New covered MSI — old vs new

Same command, same config, same 404 generated mutants; only the covering test
set gained two files.

```
BEFORE  404 mutations were generated:
            258 mutants were killed by Test Framework
            137 covered mutants were not detected
              9 time outs were encountered
        Mutation Code Coverage: 100%
                 Covered Code MSI: 63%

AFTER   404 mutations were generated:
            317 mutants were killed by Test Framework
             79 covered mutants were not detected
              8 time outs were encountered
        Mutation Code Coverage: 100%
                 Covered Code MSI: 78%
```

| | before | after | delta |
|---|---|---|---|
| generated | 404 | 404 | 0 |
| killed | 258 | 317 | **+59** |
| escaped | 137 | 79 | **−58** |
| timeouts | 9 | 8 | −1 |
| covered MSI | 63.86% | 78.46% | **+14.6 points** |

`+59 killed` is `58 escaped + 1 timeout` that stopped hanging once a test
observed it. Set-level diff of the escaped-mutant ID sets:

```
old escaped=137  new escaped=79  died=58  newly escaped=0
```

**Zero newly-escaped mutants.** No test in this lane traded one hole for
another.

Per-mutant, from the same ID diff:

```
KILLED   line 501  127 MatchArmRemoval 'strong'
KILLED   line 501  128 MatchArmRemoval 'em'
KILLED   line 501  129 MatchArmRemoval 'ins'
KILLED   line 501  130 MatchArmRemoval 'u'
KILLED   line 501  131 MatchArmRemoval 'strike'
KILLED   line 501  132 MatchArmRemoval 'del'
KILLED   line 501  133 MatchArmRemoval 's'
KILLED   line 501  134 MatchArmRemoval 'pre'
KILLED   line 501  135 MatchArmRemoval 'tg-spoiler'
KILLED   line 501  136 MatchArmRemoval default
KILLED   line 501  137 MatchArmRemoval 'tg-emoji'
KILLED   line 125   21 Assignment += -> = at pre block
KILLED   line 190   84 CastInt (int) $emojiId
KILLED   line 190   85 ArrayItemRemoval document_id (md)
KILLED   line 493  123 CastInt emoji-id attr
KILLED   line 493  124 ArrayItemRemoval document_id (html)
KILLED   line 488  117 LogicalAnd -> LogicalOr href guard
STILL ESCAPES  line 338  115 ProtectedVisibility traverseDomNode      (unkillable, §4)
STILL ESCAPES  line 499  126 ProtectedVisibility mapTagToEntityType   (unkillable, §4)
```

All eleven `MatchArmRemoval` survivors: **dead**. All four individually-named
holes: **dead**. Two survivors were re-confirmed as unkillable rather than
left as an open hole.

The 79 still-escaping mutants are the markdown scanner's boundary arithmetic —
the `IncrementInteger` / `DecrementInteger` / `LessThan` / `Break_` families at
lines 86-101, 142-145, 161-181, 203-224, 256-264, 292-300 — and are not this
lane's. The 8 remaining timeouts are the infinite-loop mutants and are exactly
why `--with-timeouts` is mandatory on this scope.

---

## 6. Gates run

Every command `timeout -k 5`. Never the full suite.

| gate | command | result |
|---|---|---|
| targeted tests (new) | `vendor/bin/phpunit tests/Core/EntityParserHtmlTagMappingTest.php tests/Core/EntityParserMarkdownOffsetTest.php` | OK (17 tests, 87 assertions) |
| covering set | 7 files, see §0 | OK (55 tests, 306 assertions) |
| whole fast lane | `vendor/bin/phpunit tests/Core` | OK (458 tests, 8499 assertions) |
| sibling area | `vendor/bin/phpunit tests/Message` | OK (55 tests, 127 assertions) |
| phpstan level 5 | `vendor/bin/phpstan analyse --level=5 --no-progress src/Core/Entities` | `[OK] No errors` |
| credential guard | `php bin/scan-credentials.php` | `PASS`, exit 0 (3 pre-existing baselined receipts, untouched) |
| standalone smoke | `php bin/standalone-smoke.php` | pass |
| formatter | `vendor/bin/pint --test <the two new files>` | `{"tool":"pint","result":"passed"}` |
| wall-clock budget | `php bin/check-test-wallclock-budget.php` | `RESULT: PASS` (37/37 areas) |
| orphan reaper | `php bin/reap-orphan-tests.php` | no orphaned processes |

`preg_*()` was not introduced into `tests/` or anywhere else — zero-regex holds.
No `@generated` file touched. **Nothing committed.**

---

## 7. What a next agent should know

1. **`mapTagToEntityType()` is now pinned arm by arm, and the aliases are
   load-bearing.** `strong` / `em` / `ins` / `strike` / `del` are HTML5 and
   deprecated spellings that Telegram's own message-format documentation lists
   alongside the canonical ones. Do not "clean up" the alias list — a test now
   fails for each removal, with the wire format named in the failure message.

2. **The property test in `EntityIndependentOraclePropertyTest` cannot detect a
   MISSING entity, and no amount of adding documents to its corpus changes
   that.** It asserts a property *of what came back*; a smaller output satisfies
   it more easily. This is a live trap for whoever works on that file next, and
   the correction is written into the new class docblock rather than only here.

3. **`<a>` without `href`, and a formatting tag carrying `href`, are not wire
   formats** — they are the only two inputs that can observe the two halves of
   the `&&` at `:488`, and they are pinned deliberately for that reason. If a
   future reviewer reads them as unrealistic, the failure messages state which
   half of which condition each one observes.

4. **Two survivors in this file are permanently unkillable** (§4). Any future
   MSI number for `EntityParser.php` has a floor of roughly 2/404 from them, and
   a reflection test would only move the number while asserting the current
   spelling of a keyword.
