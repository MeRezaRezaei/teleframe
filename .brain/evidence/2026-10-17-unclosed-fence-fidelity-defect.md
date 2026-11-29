# The unclosed-fence fidelity defect, and the survivors that found it

Date: 2026-10-17
Source: closing the 54 remaining `EntityParser` mutation survivors
File changed: `src/Core/Entities/EntityParser.php` (one branch added)
Tests added: `tests/Core/EntityDelimiterStackBoundaryTest.php` (36 tests)

## The defect

`markdownToEntities()` advanced the scan index past the three backticks of a fence
opener **before** proving a closing fence existed:

```php
if ($c === '`' && $i + 2 < $len && $chars[$i + 1] === '`' && $chars[$i + 2] === '`') {
    $i += 3;                                  // <-- consumed, not yet justified
    $lang = '';
    $closePos = null;
    for ($j = $i; $j + 2 < $len; $j++) { /* find ``` */ }
    if ($closePos !== null) { /* ... */ }
    // no else: fell through having already eaten three characters
```

Measured, before the fix:

| input | output | verdict |
|---|---|---|
| `"```abc"` (6) | `` "`bc" `` (3) | **3 characters deleted** |
| `"```x\ny"` (6) | `` "`\ny" `` (3) | **3 characters deleted** |
| `"```"` (3) | `` "`" `` (1) | **2 characters deleted** |
| `` "````" `` (4) | `` "`" `` (1) | **3 characters deleted** |

## Why it is a defect and not a pin

Three rules govern this parser, and the third is the one that decides it:

1. **TOTAL** — a truncated message must not throw or read past the end.
2. **FIDELITY** — the plain text is the input, character for character. The caller
   asked to *parse*, not to *sanitise*. Silently deleting a backtick changes the
   message that gets sent.
3. **NO PARTIAL ENTITY** — an unclosed construct stays literal and emits nothing.

Telegram's server **rejects** an unclosed fence outright. So the alternatives are
"keep it literal" (what every other malformed construct already does here) or
"refuse the message". Silently eating two backticks and the first body character
is neither. It is a third behaviour that matches no contract.

The other malformed constructs confirm the intended rule — the same input shape,
one construct over:

```
"`abc"    -> "`abc"    SAME     unclosed inline code: literal
"[abc"    -> "[abc"    SAME     unclosed link: literal
"![abc"   -> "![abc"   SAME     unclosed emoji: literal
"```abc"  -> "`bc"     LOSS     unclosed fence: NOT literal   <-- the odd one out
```

## The fix

```php
if ($closePos === null) {
    $runEnd = $fenceStart;
    while ($runEnd < $len && $chars[$runEnd] === '`') {
        $runEnd++;
    }
    $run = implode('', array_slice($chars, $fenceStart, $runEnd - $fenceStart));
    $plainText .= $run;
    $utf16Offset += self::getUtf16Length($run);
    $i = $runEnd;

    continue;
}
```

## The wrong fix I wrote first, and what caught it

My first attempt restored `$i = $fenceStart + 1` and appended a literal `'```'`.
Its comment claimed that at `$fenceStart + 1` the three-character probe could not
match, so the fence branch could not re-enter.

**That claim was false, and a test caught it immediately:** on a run of four or more
backticks, the position after the first backtick *still* satisfies the probe. So
`` "````" `` came out as `` "`````` `` — six characters from four. I had traded a
deletion bug for a duplication bug.

Consuming the whole run in one step fixes both: fidelity holds, and resuming past
the run is what guarantees forward progress.

Lesson recorded because it is general: a comment asserting "this cannot re-enter"
is a claim about control flow, and control flow is exactly what a mutation test
checks. The comment was the defect.

## A test premise that was also wrong

I asserted `` "``````" `` (six backticks) should survive as literal text. It does
not, and **the parser is right**: six backticks open a fence at 0 and close one at
3, so it *is* a well-formed fence whose content is empty. The zero-length entity is
then rejected — Telegram answers `ENTITY_BOUNDS_INVALID` — and `text=""` is
faithful, because the block genuinely held nothing.

The test now asserts that, and says why, so a later reader does not "fix" it into
literal text. Two of my three claims in this file were wrong on first write and the
tests caught both.

## Proof

Fix reverted to `HEAD`:

```
Tests: 4, Assertions: 4, Failures: 4.
```

Fix restored:

```
OK (36 tests, 77 assertions)
```

Targeted plants, each reverted after:

| plant | result |
|---|---|
| `$plainText = $run` (append → assign) | **RED** — `test_an_unclosed_fence_appends_to_the_text_already_scanned` |
| run scan stops after 3 | **RED** — `test_the_run_scan_consumes_every_backtick_in_the_run` |
| `$utf16Offset = …` (accumulate → assign) | **RED** — 2 tests, *after* the fix below |

The `+=` plant is a subtlety worth keeping: with the fence as the first thing in
the input, `$utf16Offset` is already `0`, so assigning and adding agree and the
mutant is invisible. It only becomes observable mid-message, which is why the two
accumulation tests put an emoji (2 UTF-16 units, 1 character) and a letter in front
of the run:

```
😀````*b*   →  2 + 4          = 6     (assign would read 4)
x````😀*b*  →  1 + 4 + 2      = 7     (assign would read 6)
```

## Gates

```
tests/Core + tests/Message    OK (565 tests, 8735 assertions)   56.8s — no regression
phpstan level 5 src/Core/Entities                            [OK] No errors
credential-guard                                               exit 0, clean
src/Core/Entities/EntityParser.php                            0 preg_* calls (zero-regex rule)
```

PHPStan initially rejected the fix as `notIdentical.alwaysTrue` on the surviving
`if ($closePos !== null)`, correctly: after the new branch `continue`s, that test is
always true. Replaced with a bare block and a comment saying why reintroducing the
check would be dead code.

## Mutation score

Same scope, same command, `--with-timeouts`:

| stage | killed | escaped | covered MSI |
|---|---|---|---|
| baseline | 264 | 137 | 65.35% |
| after the three test lanes | 347 | 54 | 85% |
| + delimiter-stack tests | 357 | 51 | 85% |
| + the offset-accumulation tests | **361** | **47** | **85%** |

The score is flat at 85% across the last two stages because each `src` fix adds its
own mutants: my new branch generated 12, and the new tests killed 10 of them. MSI is
a ratio, so closing survivors on one block can hold the percentage while the absolute
count falls. **The escaped count is the honest metric here** — 137 → 47, a 66% drop.
