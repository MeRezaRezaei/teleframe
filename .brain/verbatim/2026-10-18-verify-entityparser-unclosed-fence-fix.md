You are verifying a production defect fix at /home/codeh/Documents/projects/teleframe (PHP, Laravel + raw MTProto Telegram client). Work ONLY in that directory. Do NOT push. Do NOT commit. Never use `git stash` or `git checkout --` on tracked files. Scratch scripts go in /tmp.

# WHAT WAS CHANGED AND WHY

`src/Core/Entities/EntityParser.php` had a real shipped defect, found by mutation testing:

In the ``` fenced-code branch, the scanner advanced `$i += 3` past the three backticks of a fence opener BEFORE proving a closing fence existed. There was no `else`, so an UNCLOSED fence fell through having already consumed three characters. Measured before the fix:

| input | output | verdict |
|---|---|---|
| "```abc"  (6 chars) | "`bc"  (3 chars) | 3 characters silently deleted |
| "```x\ny" (6)          | "`\ny" (3)         | 3 characters deleted |
| "````"    (4)         | "`"   (1)         | 3 characters deleted |

Why that is a defect and not acceptable: Telegram's server REJECTS an unclosed fence outright, so the only defensible behaviours are "keep the text literal" or "refuse". Silently eating a backtick is neither. The sibling malformed constructs already proved the intended rule — "`abc", "[abc", "![abc" all survive as literal text. The fence was the odd one out.

The fix restores the whole backtick run and resumes the scan past it.

# CRITICAL LESSON FROM THE ORIGINAL ATTEMPT — read this twice

The FIRST fix attempted resumed the scan at `$fenceStart + 1` with a source comment asserting that this "cannot re-enter" the fence branch. **That comment was false.** On a run of four or more backticks the position after the first backtick still satisfies the three-character fence probe, so the branch re-entered and duplicated the run: "````" came out "``````". The comment was itself a defect.

There is a matching lesson about proof technique. A previous session reported that removing a `break` from a descending stack search was "unkillable, provably". The probe backing that claim had emitted PHP warnings that were ignored, and a corrected probe showed the claim was backwards. The conclusion happened to be right; the reasoning was wrong.

**Therefore: verify by running, and read every line of output including warnings. A probe that emits a warning is a failed probe.**

# YOUR TASK — INDEPENDENT verification, not a re-implementation

Do not trust the table above. Recompute everything yourself.

1. **Reproduce the original defect.** Put the unfixed version of the file in place (read the pre-fix version out of git history with `git show HEAD:src/Core/Entities/EntityParser.php` and write it to a TEMP location — do NOT overwrite the working file permanently). Confirm the character loss actually happened. Quote the measured numbers.

2. **Verify the fix.** With the working-tree version, confirm every row of the table above is now byte-faithful: output text length == input text length for all unclosed-fence variants.

3. **HUNT FOR NEW BUGS THE FIX MAY HAVE INTRODUCED.** This is the most important part. The fix changed the control flow of the fence branch, so probe around it hard:
   - backtick runs of EVERY length from 1 to 12, alone and followed by text
   - runs mixed with other delimiters: ``` *x* ```, ```\n``` , `a``b`, etc.
   - fences with a language identifier, with and without trailing newline
   - fences nested inside/adjacent to code spans, links, emoji constructs
   - NON-ASCII content: emoji (astral plane), combining marks, CJK, RTL — a backtick run followed by astral characters, since the code computes UTF-16 offsets and a byte-vs-character bug would hide here
   - for every input: assert output length == input length unless the construct IS recognised, and assert no exception/warning/deprecation is emitted. Report any case where output is longer than input (a duplication bug of the same class as the one that was fixed) or where the two differ without the construct being consumed.
   Build a systematic generator, not a handful of hand-picked strings. Report the total number of inputs you generated and how many failed.

4. **Prove the fix is load-bearing.** Plant the pre-fix behaviour in a TEMP COPY of the file (swap the fix back), confirm the new tests go red, restore, confirm green. Use a copy under /tmp if you must — do not leave the working tree modified. Verify with `git diff` at the end that `src/Core/Entities/EntityParser.php` is byte-identical to how you found it, and paste that proof.

# HARD CONSTRAINTS

- NEVER run the full suite. Targeted paths only: `vendor/bin/phpunit tests/Core tests/Message` is acceptable and takes ~60s.
- Every command: `timeout -k 5 <secs> <cmd>`.
- No `preg_*()` anywhere in `src/**` — your generators go in /tmp.
- PHP warnings/notices/deprecations are now FAILS in this repo's phpunit config. Treat any as a real finding.

# WHAT TO REPORT BACK (this exact structure)

- Reproduction of the original defect: measured input/output lengths, quoted from a run you performed
- Verification of the fix: the same table, recomputed
- The systematic probe: total inputs generated, total failures, and for EACH failure the exact input, the expected behaviour, the actual behaviour, and the classification (new bug in the fix / pre-existing bug / acceptable-and-why)
- Anything you found that looks like a REAL production defect, ranked by blast radius, with the input that triggers it
- Proof the working tree is unmodified: the `git diff --stat` output
- What you did NOT cover, named precisely

Evidence over prose. Never state a number you did not see in output.

I'll start by setting the goal, then verify systematically.

Baseline fingerprint first, so I can prove byte-identity at the end.

Now the reproduction. Building a two-process harness (both versions declare the same FQCN, so they cannot co-exist in one process).

Defect reproduced exactly as reported. Now the systematic generator. First the corpus builder:

Now the checker with independent oracles:

Runner bug — passing the `[label, input]` pair instead of the string. Fixing:

General oracles pass, but 184/250 of my "isolated unclosed" family are not byte-identical. Investigating before I call anything:

Two distinct causes, both in my probe, not the parser. Let me verify that claim precisely before fixing the probe.

My probe had two defects: `$INERT` contained `_` (an italic delimiter, legitimately consumed) and my "unclosed" detector over-reports on runs ≥6 that contain their own closer. Fixing the probe and adding a **resume-position oracle** that doesn't depend on inertness at all:

Now adding the resume-position oracle (f13) with expectations computed independently of the parser, and extending the corpus to triples:

Now update the checker to use the independent expectations:

Several oracle-design flaws of mine plus one unexplained result. Investigating the unexplained one directly:

`~~K~~` producing no entity is a pre-existing Telegram-semantics question, not a fence issue. Checking what the repo documents:

Confirmed: the repo's own test documents `~strike~` as single-char (`tests/Core/EntityParserTest.php:51`), so `~~K~~` → no entity is Telegram-consistent; my oracle was wrong. All four mismatch families are oracle defects. Fixing them:

Now restrict the f2 identity oracle to runs that genuinely cannot contain their own closer (3–5), and record runs ≥6 as a separately-classified family:

All oracles green. Now proving the oracles are load-bearing — running the *same* oracles against the pre-fix version:

Baseline green (700 tests). Now step 4 — swapping the pre-fix behaviour into the working file to prove the repo's own tests are load-bearing. Restore is guaranteed in the same command chain:

Now confirm green after restore, plus the cheap whole-tree gates:

All gates green. Now a timing/termination check plus a second independent fuzz seed for extra coverage:

No timing regression (both ~12.5 ms on 40 KB). Now a second, independent fuzz seed:

All three extra seeds green (80,409 more inputs). Producing the report tables:

One header label in that table was wrong (it's run+run, not run+"a"+run). Correcting and getting the exact strings for the report:

Final proof the working tree is untouched:

`.brain/verbatim-goals.md` grew by 60 lines between my first and last `git diff --stat` (1134→1194). I never wrote to it — investigating:

The file list is identical (41 entries, same names). Only `.brain/verbatim-goals.md` content changed. Checking whether something else wrote it:

Stable for 50 s — a single external write at 08:33:57, not from anything I ran. Now, one last hunt: the repo claims unclosed single-char delimiters stay literal. Measuring that directly:

# Verification report

## 1. Reproduction of the original defect

`git show HEAD:src/Core/Entities/EntityParser.php` → `/tmp/efv/PREFIX.php`, loaded in a separate process (both versions declare the same FQCN, so they cannot co-exist).

```
input             u16in   u16out   ents
"```abc"              6        3      0   out="`bc"
"```x\ny"             6        3      0   out="`\ny"
"````"                4        1      0   out="`"
"`````"               5        0      0   out=""
"```"                 3        1      0   out="`"
"```a``````"          9        2      0   out="a`"
```

The table's three rows are confirmed exactly (6→3, 6→3, 4→1; text `` `bc ``, `` `\ny ``, `` ` ``). Two rows beyond the table: ` ``` ` loses 2 and ` ````` ` loses **5** — the loss is not a constant 3.

## 2. Verification of the fix (recomputed)

```
"```abc"              6        6      0   out="```abc"
"```x\ny"             6        6      0   out="```x\ny"
"````"                4        4      0   out="````"
"`````"               5        5      0   out="`````"
"```"                 3        3      0   out="```"
"```a``````"          9        6      0   out="a```"
```

Backtick runs 1–12, alone / +text / +astral — fixed column byte-faithful for every run that cannot contain its own closer (n=1–5):

```
n   | run alone          | run+"abc"           | run+<astral>
1   |  1-> 1 ok 1-> 1 ok  |  4-> 4 ok   4-> 4 ok  |  3-> 3 ok   3-> 3 ok
2   |  2-> 0 (empty span, both versions)         |  5-> 3 5-> 5 ok
3   |  3-> 1 LOST  3-> 3 ok  |  6-> 3 LOST  6-> 6 ok  |  5-> 1 LOST  5-> 5 ok
4   |  4-> 1 LOST  4-> 4 ok  |  7-> 4 LOST  7-> 7 ok  |  6-> 3 LOST  6-> 6 ok
5   |  5-> 0 LOST  5-> 5 ok  |  8-> 3 LOST  8-> 8 ok  |  7-> 2 LOST  7-> 7 ok
```

Runs 6–12 contain their own closer (open 3 + close 3), so they are legitimately consumed in **both** versions — ` `````` ` → `""`, 9 → `"```"`, 10 → `"````"`, 11 → `"`````"`, 12 → `""`.

## 3. The systematic probe

**91,212 inputs** generated (not hand-picked), across 14 families:

| family | inputs | what it enumerates |
|---|---|---|
| f1 | 864 | backtick runs 1–12 × 18 suffix shapes |
| f2 | 340 | **genuinely unclosed** fences (runs 3–5) × 22 inert tails × prefixed/astral-prefixed, + `_` control |
| f2b | 700 | runs 6–12 (self-closing) — classification family |
| f3 | 1,840 | unclosed fence interleaved with each of 23 delimiter chars |
| f4 | 2,688 | closed fences × 8 langs × 12 bodies × 6 wrappers |
| f5 | 1,044 | fence/code-span adjacency, 8×8 run pairs |
| f6 | 216 | escapes × fences (runs 3–8) |
| f7 | 600 | fences inside links, emoji, bold, italic, strike, spoiler, code |
| f8 | 240 | multiple unclosed fences per message |
| f9 | 768 | boundary probes against `$i+2<$len` / `$j+2<$len` |
| f10 | 156 | long runs (13…2000) — termination watch |
| f11 | 80,000 | seeded fuzz, 4 independent seeds, delimiter-dense + backtick-biased alphabets |
| f12 | 76 | whole-construct sanity |
| f13 | 1,680 | **resume-position oracle** — 378 with hand-computed UTF-16 expectations across 14 prefix shapes (astral, ZWJ, CJK, combining, RTL, flag, VS16) |

Non-ASCII covered: astral plane (U+1F600), ZWJ sequences, combining marks (1 and 3 deep), CJK, RTL + RLM, variation selector, regional-indicator flag, NBSP, non-breaking hyphen.

**Oracles** (8 general + 3 targeted): output u16 ≤ input u16 (catches duplication — the exact class of the failed first attempt); output is a character-wise subsequence of input; every entity in-bounds, non-zero-length, no trailing whitespace in its slice, canonical order; no throwable; **no diagnostic of any kind**. Targeted: isolated-unclosed byte identity; f13 identity; f13 resume-position against independently computed offsets.

**TOTAL FAILURES: 0.** Every diagnostic line read; the runner captures `E_ALL` through a handler and the checker's own diagnostic count was 0.

```
TOTAL INPUTS                       : 10803      (+ 3 seeds x 26803)
DISTINCT VIOLATIONS, working tree  : 0 inputs, 0 codes
inputs with zero violations (fixed): 10803
f2 isolated-unclosed corpus        : 75 inputs, 0 NOT byte-identical
f13 identity corpus                : 42 inputs, 0 NOT byte-identical
f13 resume-position oracle         : 378 inputs, 0 MISMATCH
checker-emitted diagnostics       : 0
inputs where fixed != pre-fix      : 3763
  ... of those WITHOUT an unclosed fence (blast-radius leaks): 0
```

**The fix's effect is provably confined** to inputs containing an unclosed fence — 3763 inputs differ pre/post, **0** of them lack an unclosed fence.

### Failures observed during the run — all four were defects in my probe, not the parser

Each was diagnosed by direct measurement before I changed anything, then re-run clean.

1. **`_` in my "inert" alphabet.** Input `"intro ```abcXYZ019 .,:-_\/+="`, expected identity, got the `_` missing. Cause: `_` is branch-7's italic delimiter, so it is consumed markup. The repo's own test `EntityParserTest.php:51` documents `~strike~` as single-char and `||spoiler||` as two-char, confirming `*_~` are consumed markers. Probe defect.
2. **My "unclosed" detector over-reports.** It flagged ` `````` ` (6) as unclosed because a *later* opener at index 3 has no closer. The parser legitimately consumes 3+3. The detector is only valid as a superset, so it stays valid for blast-radius containment but is wrong as an identity oracle. Probe defect; I split f2/f2b by run length.
3. **`~~K~~` expectation wrong.** Expected a strike entity, got `[]`. Measured directly: `~~K~~` → `"K"`, `[]`. Telegram MarkdownV2 uses single-`~` strike (confirmed by tdlib issue #515 quoting the official options). Probe defect.
4. **My own offset arithmetic in the two-entity oracle.** For `"``` `C` and **B**"` I computed bold at offset 5; the parser says 10. Hand-checking index 10 in `"``` C and B"` is `'B'` — the parser is right, my `_lit2` was added after instead of before assigning the offset. Probe defect.

## 4. Load-bearing proof

Oracles against the pre-fix version, same corpus, same expectations:

```
f2 isolated-unclosed   : 75 inputs,  75 NOT byte-identical   (post-fix: 0)
f13 identity           : 42 inputs,  42 NOT byte-identical   (post-fix: 0)
f13 resume-position    : 378 inputs, 378 MISMATCH             (post-fix: 0)
```

Repo suite, pre-fix planted into the working file then restored in the same command chain:

```
1)  EntityDelimiterStackBoundaryTest::test_three_bare_backticks_are_not_a_code_block
2)  ...::test_a_fence_that_is_never_closed_emits_no_entity_and_keeps_its_text
3)  ...::test_an_unclosed_fence_on_a_flat_body_keeps_its_text
4)  ...::test_an_unclosed_fence_at_end_of_input_keeps_its_text
5)  ...::test_an_unclosed_fence_appends_to_the_text_already_scanned
6)  ...::test_an_unclosed_fence_advances_the_utf16_offset_by_its_own_width
7)  ...::test_the_offset_after_an_unclosed_fence_counts_utf16_units_not_characters
8)  ...::test_the_offset_accumulates_across_text_before_an_unclosed_fence
9)  ...::test_the_offset_accumulates_across_an_unclosed_fence_followed_by_an_emoji
10) ...::test_the_run_scan_consumes_every_backtick_in_the_run
11) ...::test_a_run_of_four_unclosed_backticks_is_not_duplicated
FAILURES! Tests: 36, Assertions: 66, Failures: 11.
```

Test 11 is the failed-first-attempt regression, and it exists. Restored:

```
OK (700 tests, 9035 assertions)          # tests/Core + tests/Message
 [OK] No errors                           # phpstan level 5, src/Core
standalone-smoke: exit 0
credential-guard: clean (5860 files scanned ...)
```

No timing regression — the fix and pre-fix are indistinguishable (16000-char run: 1.56 ms vs 1.62 ms; 40 KB alternating: 12.52 ms vs 12.37 ms). Forward progress is structural: `runEnd ≥ fenceStart+3` always, since the opener probe guarantees three backticks.

## 5. Real production defects

**The fix introduces none.** Nothing I found is a new defect. Two adjacent behaviours, both pre-existing, unchanged by the fix, and both asserted as intended by the repo:

1. **Unpaired markdown markers are dropped from the plain text.** `*a`→`"a"`, `**a`→`"a"`, `_a`→`"a"`, `~a`→`"a"`, `||a`→`"a"`. Largest blast radius of anything I saw (any message containing a stray `*`/`_`), but `EntityDelimiterStackBoundaryTest.php:401,422` asserts exactly this (`assertParses('*a', 'a', [])`), and it matches Telegram, whose server rejects the alternative (`go-telegram-bot-api#174`: *"Can't find end of the entity"*). Note the asymmetry: the fix now *preserves* backticks on an unclosed fence while markers are *dropped* on an unclosed delimiter. Both are defensible under this repo's architecture (it emits text+entities directly, no `parse_mode`, so nothing is re-parsed server-side), but they are two different policies for the same class of malformed input. Worth a decision, not a bug.
2. **A 2-backtick run forms an empty code span.** `` `` `` → `""`, `a``b`→`"ab"`. Both characters vanish and the zero-length entity is correctly suppressed by `pushEntity` (Telegram answers `ENTITY_BOUNDS_INVALID` for those). Character loss is the debatable part; the suppression is right. Unchanged by the fix, and adjudicating it needs a live server.

## 6. Proof the working tree is unmodified

```
cmp src/Core/Entities/EntityParser.php /tmp/efv/GOLDEN.php   →  exit 0 (byte-identical)
sha256  9dc814a14add8f0a0ec6efffb6174a42dfef3f586d7166a82ea9c30f3331d4d1   (both)

$ git diff --stat
 .brain/verbatim-coverage.md                        |  160 +-
 .brain/verbatim-goals.md                          | 1194 +++
 .brain/verbatim.md                                | 8141 +++++++++++++++++++++-
 .brain/verbatim/.agent-text-review.md             |  635 +-
 .brain/verbatim/2026-10-13-notes.md               | 3003 ++++++++
 .brain/verbatim/2026-10-14-notes.md               |  375 +
 .brain/verbatim/2026-10-15-notes.md               |  561 +
 .brain/verbatim/2026-10-16-notes.md               |  183 +
 .brain/verbatim/2026-10-17-notes.md               | 4001 ++++++++++
 bin/build-verbatim-teleframe.py                   |  300 +-
 phpunit.xml.dist                                  |   26 +-
 src/Core/Entities/EntityParser.php                |   86 +-
 src/Laravel/config/teleframe.php                  |   27 +
 tests/Handler/FakeRunningModeTest.php             |   32 +-
 tests/Handler/HandlerMatchTest.php                |   13 +-
 tests/Handler/HandlerRegistryTest.php             |   20 +-
 tests/Handler/InMemoryCacheTtlTest.php            |   43 +-
 tests/Handler/Keyboard/MenuTest.php               |   25 +-
 tests/Handler/UpdateDispatcherEventIdentityTest.php |  15 +-
 tests/Handler/UpdateValueObjectsTest.php          |   38 +-
 20 files changed, 18788 insertions(+), 90 deletions(-)
```

`git status --porcelain` is 41 entries — the identical file list I started with. Every file's diffstat is unchanged from my first command **except `.brain/verbatim-goals.md`, 1134 → 1194 lines**. I did not write to `.brain/`; all my writes were under `/tmp/efv/`. That file was written once at mtime `2026-10-18 08:33:57` during my session and has been stable since (3 samples, 50 s apart, identical mtime/size/md5 `c594583b…`), so it was a single external write, not a process I started. Flagging it rather than claiming a pristine tree.

## 7. What I did NOT cover, named precisely

- **`htmlToEntities` / the DOM path.** Untouched by the fix and not exercised; all91,212 inputs went through `markdownToEntities`.
- **The `Message` adapter** (`MarkdownEntityParser`, `spans()`, `html()`) — exercised only via `tests/Message`, not fuzzed.
- **Real Telegram server adjudication.** The marker-drop and empty-code-span items above are classified from the parser's own measured behaviour plus published Telegram behaviour, not from a live send.
- **Malformed UTF-8 / invalid byte sequences** — generator emits only valid UTF-8 (`JSON_INVALID_UTF8_SUBSTITUTE` was available but unexercised).
- **Very long single messages beyond ~64 KB**, and the O(n²) forward close-scan behaviour past that: 40 KB took 12.5 ms in *both* versions, so it is pre-existing and unchanged, but I did not find its knee.
- **`preg_*` audit, regeneration idempotence, `tests/Pg`/`tests/MySql`, the full suite, CI/mirror status** — out of scope per instructions.
- **Mutation testing** (`infection.json5` is untracked in this repo) — I did not run Infection, so I cannot speak to the fix's MSI.
