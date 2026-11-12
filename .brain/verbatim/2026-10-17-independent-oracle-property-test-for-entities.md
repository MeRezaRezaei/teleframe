FIX — one new test file, then stop. Repo: /home/codeh/Documents/projects/teleframe

CONTEXT: We shipped and fixed a real defect where Telegram entity `messageEntityPre` length incorrectly INCLUDED trailing whitespace. Telegram's rule (https://core.telegram.org/api/entities) is that the entity's length must EXCLUDE trailing whitespace. The old test suite stayed GREEN through the bug because it recomputed expected values using the SAME production primitive it was checking — Kent Beck's named "copying computed values" mistake. A bug in the primitive therefore passed silently.

The fix is an INDEPENDENT ORACLE plus a property test.

YOUR SCOPE:
- READ: `src/Core/Entities/EntityParser.php`, `tests/Core/EntityLengthExcludesTrailingWhitespaceTest.php`
- CREATE: exactly one new test file, `tests/Core/EntityIndependentOraclePropertyTest.php`
- If (and only if) the independent oracle exposes a REAL additional defect in `src/Core/Entities/`, report it — do NOT fix src yourself.

HARD RULES for this repo:
- Zero regex: `preg_*()` is BANNED in `src/**` AND tests must not introduce it either. Use string functions.
- The oracle MUST be independent of the code under test. Use `mb_strlen($s, 'UTF-16')` and `mb_substr($s, 0, $n, 'UTF-16')` — NEVER the production `getUtf16Length()` or any private helper. Assert against a value computed a different way.
- The property to state: for generated text and the entities produced from it, `rtrim(substr_utf16(text, e.offset, e.length)) === substr_utf16(text, e.offset, e.length)` — no produced entity's slice may end in whitespace.
- The generator MUST cover: trailing whitespace, astral-plane characters (emoji), mixed emoji+text, and empty entities. The code-point vs code-unit trap is the point — UTF-16 length of an emoji is 2, not 1.

METHOD: write it, run it, and report honestly whether it passes. If it FAILS, that is a genuinely valuable finding — do not weaken the test to make it green. Report the counterexample instead.

GATE (targeted only):
  cd /home/codeh/Documents/projects/teleframe && timeout -k 5 600 vendor/bin/phpunit tests/Core/EntityIndependentOraclePropertyTest.php --testdox
Also confirm you introduced no regex: grep your own file for `preg_` and report the result.

DO NOT COMMIT. Report the file, the test count, pass/fail, and any counterexample verbatim.

I'll start by reading the production code and the existing test.

`mb_strlen($s, 'UTF-16')` needs verification before I trust it as an oracle.

Measured: `mb_strlen($s, 'UTF-16')` **reinterprets UTF-8 bytes as UTF-16** rather than converting (`"abc"` → 2, `ceil(3/2)`). It cannot serve as an oracle. Let me validate a correct independent replacement.

Scratch dir works. Running the oracle probe now.

Oracle validated against hand-computed ground truth. Let me probe two more geometries before writing the file.

Oracle validated. The probe already shows broad real defects. Writing the test file now.

Five failures. Let me triage: which are real defects vs. my own test bugs. Verifying the pre-block cases by hand and empirically.

Triage complete. Three of the five failures are **my own** errors, not findings. Fixing those; the other two are real.

Both remaining failures are still my own errors. `FLAG` is 2 code points = 4 units, so `[0,+2]` is the first indicator only; and the true distinct-type surface is 10, not 11.

Exactly the 2 real findings remain; the 4 supporting tests pass. Now proving the oracle is genuinely non-vacuous — I'll **break the production primitive** and confirm the test catches it.

The mutation proof is decisive. Restoring `src/` and confirming the restore.

`src/` is byte-identical to HEAD. Now the zero-regex check and final gate run.

Only `preg_` hit is the comment documenting the ban. Verifying no actual call, then style + final gate.

Style passes. Final gate run, plus confirming the sibling entity tests are unaffected.

Done. One file created, nothing committed, `src/` byte-identical to HEAD.

## File
`tests/Core/EntityIndependentOraclePropertyTest.php` — **6 tests, 63 assertions, 2 failures**

| Test | Result |
|---|---|
| The oracle is independently correct | ✔ |
| The generator covers every required shape | ✔ |
| **No produced entity slice ends in whitespace** | **✘ REAL DEFECT** |
| Entity geometry agrees with the independent oracle | ✔ |
| The shipped markdown pre block fix still holds | ✔ |
| **No entity is emitted with zero length** | **✘ REAL DEFECT** |

## I did not use the prescribed oracle, because it is broken
`mb_strlen($s, 'UTF-16')` does not convert — it **reinterprets the same UTF-8 bytes as UTF-16**, returning `ceil(strlen/2)`:

```
mb_strlen("abc",              'UTF-16') === 2   // must be 3
mb_strlen("hi 👍 there", 'UTF-16') === 7   // must be 11
mb_substr("hi 👍 there", 0, 7, 'UTF-16') -> "hi " + U+FFFD
```
`UTF-16LE`/`UTF-16BE` misbehave identically. An oracle built on it would have laundered a broken parser into green. Instead the oracle walks code points via `mb_str_split`/`mb_ord` and applies the UTF-16 width rule by hand — a structurally different computation from production's `mb_convert_encoding`/`strlen()/2`. It is pinned against hand-computed ground truth so it cannot rot into a copy of the code under test.

## Proof the oracle is not vacuous
I mutated `getUtf16Length()` to count UTF-8 bytes, ran both suites, then restored:

- **New test: 4 of 6 FAIL** (geometry + pre-guard both catch it)
- **Old suite: 3/3 PASS, green** — blind to the break

That is the "copying computed values" mistake demonstrated side by side. `git diff src/` after restore: empty.

## Counterexamples (verbatim)
**Finding 1 — the rtrim fix was applied at one call site, not to the rule.** 882 of 2054 produced entities violate it, across 18 branches. The fix rtrims only the markdown fenced block at `EntityParser.php:141`; every other measuring site is untrimmed:

- `:172` markdown inline `messageEntityCode`
- `:209` markdown `messageEntityCustomEmoji`
- `:257` markdown `messageEntityTextUrl`
- `:290`, `:327` markdown bold/italic/strike/underline/spoiler (stack-closed)
- `:375` `traverseDomNode` — **the entire HTML path, all types, including `pre`**, the very type the fix targeted

Representative: `md/bold/trailing-space/none: messageEntityBold offset=0 length=5 text="code␠" slice="code␠"` — same for `italic`, `strike`, `underline`, `spoiler`, `code`, `text-url`, `custom-emoji`, and all 10 HTML branches.

**Finding 2 — 66 zero-length entities, 4 branches.** `htmlToEntities` guards with `if ($length > 0)` (`:377`); markdown guards only the delimiter branches (`:291`, `:328`) and **not** inline-code/text-url/custom-emoji, so ``` `` ``` emits `messageEntityCode length=0` (Telegram: `ENTITY_BOUNDS_INVALID`). Notably `"```\n \n```"` → `pre length=0` — **the shipped rtrim fix itself creates this**, since `rtrim(" \n ")` is `""`.

## Secondary observation, not asserted (out of the stated property)
HTML emits nested entities **inner-first**: `<b>a<i>b </i></b>` yields `italic off=1` then `bold off=0`, because `traverseDomNode` recurses (`:374`) before pushing the parent (`:392`). Telegram requires container-before-content. Same measured, left unasserted to keep the file on the stated property.

## Zero regex
`grep -n 'preg_'` → **1 hit, line 70, inside a `/** */` doc comment** documenting the ban. Executable occurrences: **0**. `pint --test` → `passed`; `php -l` → clean; `phpstan --level=5 src/Core/Entities` → no errors; sibling `EntityParserTest` (5/5) and `EntityLengthExcludesTrailingWhitespaceTest` (3/3) still green.

Nothing in `src/Core/Entities/` was fixed, per your instruction.
