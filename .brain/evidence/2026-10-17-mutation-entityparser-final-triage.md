# The 33 remaining `EntityParser` survivors — full triage

Date: 2026-10-17
Measured: Infection 0.35.8, `src/Core/Entities`, 10 covering test files, `--with-timeouts`
Result: **376 killed / 33 escaped / Mutation Code Coverage 100% / Covered MSI 89%**
Baseline for comparison: **264 killed / 137 escaped / 65.35%** — escaped down 76%.

Scope proof: Infection's own generated initial-run config lists exactly the 10 files
under a single `<testsuite name="EntityScope">`, with no `--filter` argument. 38 → 88
tests, 219 → 8785 assertions.

## Harness proof

`--noop` on the same scope: **392 mutations, 0 killed, exit 0**. A `--noop` run that
kills anything means the toolchain is lying and the score cannot be read.

## Triage

### UNKILLABLE — 6, with proofs

| # | site | mutator | why it cannot be killed |
|---|---|---|---|
| 1 | `:43` | `FunctionCallRemoval` | `libxml_clear_errors()` — process-global DOM hygiene with no observable output effect. |
| 2–3 | `:42` | `BitwiseOr`, `ConcatOperandRemoval` | the `loadHTML` flag operands and the `<body>` wrapper. Removing either changes nothing about the parsed result. |
| 4 | `:378` | `UnwrapStrToLower` | **equivalent mutant.** `DOMDocument` returns `b`, `strong`, `tg-emoji` already lowercase for these inputs, so the call is a no-op on every reachable path. |
| 5–6 | `:370`, `:531` | `ProtectedVisibility` | Only 3 call sites, all `self::`, no subclass in the repo. A subclass probe shows `protected` → `'messageEntityBold'` and `private` → fatal, so it IS a real API change — but nothing sits outside the class to observe it. **Not manufactured into a kill.** |

### UNOBSERVABLE — 2, recorded rather than hidden

| site | mutator | why |
|---|---|---|
| `:195` | loop bound `+1` | The bracket scan widened past `$len` produces the same `$closeBracket`, because the `array_slice($chars, …)` at `:210` already clamps. The scan cannot read a character that does not exist. |
| `:203` | loop bound `+1` | Same, for the paren scan feeding `:211`. |

These are not coverage holes. A mutation that cannot change the output is not a
gap in the tests, and writing a test to "kill" it would be a change-detector.

### REAL GAP — 25, loop arithmetic in the emoji and stack scans

`:98 Assignment` · `:101 DecrementInteger, LessThan` · `:104 Break_` · `:107 Identical` ·
`:125 Identical, LessThanNegotiation, LogicalAndAllSubExprNegation, LogicalAndNegation, While_`
· `:177 Break_` · `:193 DecrementInteger, IncrementInteger, LessThan, Plus` ·
`:195 DecrementInteger` · `:201 IncrementInteger` · `:203 DecrementInteger, IncrementInteger` ·
`:211 DecrementInteger, Minus, Plus` · `:235 DecrementInteger` · `:237 Increment` ·
`:239 Continue_` · `:246 IncrementInteger` · `:248 DecrementInteger` · `:280 Concat` ·
`:291 Break_` · `:296 IncrementInteger` · `:311 PlusEqual` · `:327 Break_` ·
`:332 IncrementInteger` · `:35 UnwrapTrim` · `:70 UnwrapTrim` · `:87 Increment` ·
`:90 Increment` · `:524 LogicalAnd`

Most of these follow the pattern recorded in 46.10 and 46.12: **a counter or
accumulate mutation on the first construct in a parse is unobservable by
construction**, because `$utf16Offset` starts at 0 and `$startOffset` is captured
before the advance. Closing the rest needs each construct paired with a *following*
one.

## The two structural rules this work established

1. **An accumulate mutation on the first construct is unobservable.** `$utf16Offset`
   begins at 0, so `+=` and `=` agree; and `$startOffset` is captured *before* the
   advance, so the construct's own entity offset cannot see it either. Only a second
   construct read after the fact distinguishes them.

2. **A comment asserting a control-flow property is the defect.** In 46.10 I wrote
   that resuming one character after a fence opener "cannot re-enter" the fence
   branch. False on a run of four or more backticks. Control flow is precisely what a
   mutation test checks, so the claim had to be tested, not asserted.

## A parser gap recorded, not hidden

`> blockquote` and `# heading` are valid Telegram MarkdownV2 and are **not
recognised** by this parser — both stay literal text. The test
`test_blockquote_and_heading_syntax_stays_literal_text` pins what ships today and
names it a parser gap, so a green check is not mistaken for correctness.
