Child level L2. Repo /home/me/Documents/projects/teleframe. **HIGHEST-SEVERITY TASK IN THIS WAVE.**

DO NOT NEST. Work solo, WRITE EARLY. You own:
  bin/scan-credentials.php
  tests/Credentials/CredentialGuardTest.php   (and/or the sibling test that owns the alphabet oracle)
Touch NOTHING else.

=== THE DEFECT — I HAVE PROVEN IT, YOU DO NOT NEED TO RE-DERIVE IT ===

`bin/scan-credentials.php:126`:

    const ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789+/';

`-` and `_` are absent from `ALPHABET` and absent from `TRANSPARENT` (:134), so they are HARD
BREAKS — identical in kind to a newline. The scanner therefore cannot see a **url-safe base64**
credential.

**Why that is the exact credential this guard exists to catch:** Pyrogram's `StringSession`
and Telethon's `StringSession` both emit `base64.urlsafe_b64encode(...)`. That IS the shape
of a Telegram session string. The script's own header (:6-12) says it exists because a real
session string reached git on 2026-09-14.

**My proof (run it yourself to confirm, in an isolated dir — see REPRO below):** a committed
468-char url-safe base64 blob (351 random bytes) scans as
`credential-guard: clean ... EXIT=0`. The IDENTICAL payload encoded in standard base64 scans
as `credential-guard: FAIL — credential-shaped material found  EXIT=1`. Same guard, same
length, opposite verdict. That is a gate that is structurally green on the credential it was
built for.

REPRO (isolated — do NOT run the guard inside the real repo, it will scan the whole repo):
    rm -rf /tmp/gt3 && mkdir -p /tmp/gt3 && cp bin/scan-credentials.php /tmp/gt3/
    cd /tmp/gt3 && git init -q . && git add -A
    python3 -c "import base64,os;open('leaked.txt','w').write('TELEGRAM_SESSION='+base64.urlsafe_b64encode(os.urandom(351)).decode()+'\n')"
    git -c user.email=t@t -c user.name=t commit -qm init
    php scan-credentials.php --root=/tmp/gt3        # expect: clean, exit 0   <- THE BUG
    # then swap in standard base64 and re-run        # expect: FAIL, exit 1   <- the control
Note the guard takes `--root=`; without it, `$root = dirname(__DIR__)` and it walks `/`.

=== THE FIX ===

Add `-` and `_` to `ALPHABET`. Then check for the knock-on effects and fix them:

1. **`RepositoryGuardTest::test_the_guard_output_never_contains_a_long_credential_alphabet_run`**
   (~line 133) hardcodes the SAME alphabet as its oracle. It must widen in step, or the guard
   will start classifying its own output as credential-shaped. Read it and verify — this is a
   real predicted breakage, not a hypothetical.
2. `CredentialGuardTest` (~line 568) asserts the script contains no `preg_`. Your fix must
   preserve that — a one-character alphabet addition does.
3. Add a `CredentialGuardTest` case using a **url-safe** fixture so this gap cannot return.
   Note most existing fixtures use `ScanRunner::fakeRun()` (~line 342) which is `[A-Za-z0-9]`
   only — check whether a fake-run fixture would even exercise the real path, and make sure
   your new test exercises the REAL scanner, not the fake alphabet.

**Design question you must decide and justify (do not just pick one silently):** adding `-`/`_`
to the ALPHABET widens what counts as a "run". Consider whether that could cause FALSE
POSITIVES — e.g. does a run of `snake_case_identifiers` with underscores now glue into a
longer run and trip the 200-char `$min`? Reason about it concretely, and if there is a real
false-positive risk, say what you did about it. A guard that cries wolf is as bad as one that
is blind, and I want to know which trade you made and why.

=== PROOF YOU OWED (verbatim output for each) ===
1. The isolated REPRO above, before and after: url-safe → FAIL exit 1; standard → FAIL exit 1.
2. A false-positive check: run the guard over the REAL repo (`--root=` the teleframe dir, or
   just `php bin/scan-credentials.php` from the repo root) and show it does NOT newly fire on
   ordinary code. Quote the summary line and the exit code.
3. `timeout -k 5 300 vendor/bin/phpunit tests/Credentials` — green, with the assertion count
   RISING (a new test must add assertions; if it does not, your test is vacuous).
4. A MUTATION check that your new test is load-bearing: temporarily revert the alphabet fix,
   run your new test, show it goes RED, then restore. A test that passes either way is worth
   nothing — this repo has a documented history of exactly that defect.
5. `timeout -k 5 120 php bin/scan-credentials.php` in the real repo — still PASS/clean with the
   two receipted baseline exposures (do NOT touch `.credential-guard-baseline`; those two lines
   are a RECEIPT for this repo's own exposure, never a suppression list, and SEC-3 is still open).
6. `php -l bin/scan-credentials.php`; `git status --short`; `git diff --stat`.
7. `timeout -k 5 500 vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress` — `[OK] No errors`.

=== RULES ===
- **NEVER print a credential value.** Fixtures must be synthetic (random bytes you generate),
  never a real session. The guard itself withholds values — keep it that way.
- **DO NOT touch live Telegram. DO NOT read `.env`. DO NOT run any live gate.**
- Do not commit. Do not push. Leave changes in the working tree.
- Do NOT add lines to `.credential-guard-baseline` to silence anything.
- Every command carries a timeout: `timeout -k 5 <secs> <cmd>`.
- Zero-regex: `bin/` is not in the `src/` allow-list, so `bin/scan-credentials.php` must stay
  regex-free — the script's strspn/strcspn walk is load-bearing, keep it.

=== RETURN ===
The fix, the false-positive reasoning, and each of the 7 proofs with exact command + verbatim
output tail. If you find the `-`/`_` addition causes a real false-positive problem, say so
plainly and propose the alternative rather than shipping a noisy gate.

I'll start by reading the two files I own.

Now let me confirm the defect empirically before touching anything.

Defect confirmed. Now let me measure the false-positive surface empirically before changing anything.

A **real** false positive is predicted. Let me examine it.

The FP is real and razor-thin (203 vs 200). Let me characterise it against a real url-safe chunk.

Root cause of the FP is now precise: line 37's75-char "solid chunk" is the snake_case method name `test_prune_scans_all_250_messages_...` (22 distinct chars) — the widening glued it and it contains digits. Let me apply the fix.

Now the shape test itself:

Proof 2 — false-positive check on the **real** repo, before and after:

Now let me demonstrate the FP is real — widen `ALPHABET` **without** the `IDENTIFIER` fix:

The FP is real and my fix is load-bearing. Now the `RepositoryGuardTest` oracle — measuring first:

Now the `CredentialGuardTest` additions:

Green: **75 tests / 281 assertions** (was 69/253). Now **proof 4 — mutation check**, both directions:

Done. All 7 proofs green.

## The fix

`bin/scan-credentials.php` — three logical changes, all documented in place:

1. **`ALPHABET` gains `-` and `_`** (`:149`). You are right that this is the defect and right about the credential class: `StringSession` in both Pyrogram and Telethon emits `base64.urlsafe_b64encode(...)`, so `-`/`_` are not decoration on a session string, they *are* the encoding of it. Header §2 now records the proof and the coverage arithmetic: random bytes produce `-`/`_` at rate 2/64, so a real 468-char session carries ~14.6 of them and `P(none) = (62/64)^468 ≈ 4.5e-7` — the widening costs no real coverage.

2. **New `IDENTIFIER` const** = `abcdefghijklmnopqrstuvwxyz0123456789_-`, and `$encoded` becomes a two-part test: has a digit (existing) **and** is not purely identifier-shaped. **The naive widening does not work — it makes the real repo red.** Measured, not predicted: with `ALPHABET` widened and nothing else, `php<variant> --root=<repo> --history=0` →

 ```
   credential-guard: FAIL — credential-shaped material found
     tests/Backup/PrunePaginationTest.php:30: fragmented run, 348 chars, ref sha256:a3bcd56ea820 (value withheld)
   EXIT=1
   ```

   Mechanism, so you can judge the trade rather than take it: `test_prune_scans_all_250_messages_and_prunes_orphans_beyond_the_old_100_cap` is75 chars, 22 distinct, and holds digits in `250`/`100`. Before the widening every `_` was a chunk boundary, so that identifier list was **27 chunks** and was rejected by `FRAG_MAX_CHUNKS=24`. With `_` a run character the group collapses to **18 chunks**, gets *under* the ceiling, and its solid chunks sum to 64+64+75 = **203** — three chars over `--min=200`. The ceiling that used to carry the false-positive load was defeated by the alphabet change itself. The old digit test was calibrated to reject pure-letter class names; it says nothing about digit-bearing snake_case.

3. **Why not an entropy/distinct-character test instead** — I measured it and rejected it on purpose. Separation is real (22/75 for the identifier vs 43–50 distinct for a real 64-char chunk), but those gates also reject `FakeTelegramSession1` repeated — the fixture *every* fragmented-run regression pin in `CredentialGuardTest` is built from, and a shape no real credential has. Adopting it means rewriting pins this suite is named for, in a file whose `ScanRunner` I don't own. The structural rule costs `1 - (37/64)^50 ≈ 3e-11` on real chunks; a 50-char base64 chunk contains an uppercase, `+` or `/` essentially always.

One honest limit I did **not** paper over: the rule keys on *absence* of uppercase/`+`/`/`, so an all-lowercase-digit-dash blob (a URL slug, a lowercase-hex token) is not counted as encoded data in the fragmented pass. Cost: `P(a 50-char base64 chunk is all-lowercase+digit) ≈ 1.4e-11`.

The **contiguous** pass I left exactly as it was — no shape test — and measured it: across all 5143 files the longest run the widened alphabet admits is **140** (`AGENTS.md:91`, a hyphenated prose chain), against `--min=200`. Full-repo fragmentation probe after the fix: **0** files fire.

## Knock-on1 — the oracle, and yes it was a real predicted breakage

`RepositoryGuardTest::test_the_guard_output_never_contains_a_long_credential_alphabet_run` hardcoded the old alphabet, and I confirmed it would have gone red rather than merely drifted: measured across all three configurations, the guard's own output contains a **66-char** run — `history@docs/verbatim/2026-09-14-nf5-schema-remediation-and-progress-rally.md` glues into one only because `-` and `/` are both alphabet characters. Against `assertLessThan(64, …)` that fails.

The oracle now **derives** the guard's own `ALPHABET` out of its source (regex-free), because the question is "would the guard classify its own output as a finding?" — which only means anything against the alphabet the guard walks. Threshold **64 → 128**, with the66/200/468 measurement recorded in the comment so the next reader knows it was measured. To stop derivation going vacuous if the alphabet is ever re-narrowed, `test_the_guards_alphabet_admits_the_url_safe_characters` pins `-`, `_`, `+`, `/` **and** no-duplicate-characters literally.

## Knock-on 3 — new tests, and `fakeRun()` could not have caught this

You were right to flag it: `ScanRunner::fakeRun()` is `[A-Za-z0-9]` only, so it can never contain `-` or `_`. A fakeRun fixture does not exercise this path at all — which is precisely how the gap survived a suite full of credential fixtures. New fixtures are assembled at runtime from `random_bytes()` (a literal would itself be a finding in `tests/`), and they hit the **real** scanner via `$repo->scan()`, which execs the script.

Five new tests: url-safe contiguous, url-safe **split 8×150** (proving the fragmented coverage was not traded away — under `-`/`_` still being hard breaks inside that pass, each chunk shatters below the per-chunk floor and the split evades), url-safe in history, the snake_case FP regression pin, and a discriminator check that a genuine url-safe chunk still counts.

## Proofs

| # | Command | Result |
|---|---|---|
| 1 | REPRO in `/tmp/gt3` (pristine) | url-safe `clean … EXIT=0`; std base64 `FAIL … EXIT=1` |
| 1 | REPRO in `/tmp/gt4` (fixed) | url-safe bare `contiguous run, 468`; url-safe split `fragmented run, 497`; std `fragmented run, 485`; `EXIT=1` |
| 2 | `php /tmp/pristine/scan-credentials.php --root=<repo>` | `clean (5143 files scanned … 630 of 630 commits present, object set COMPLETE)` `EXIT=0` |
| 2 | `php bin/scan-credentials.php --root=<repo>` | byte-identical summary, same 5143 files / 630 commits, `EXIT=0` |
| 3 | `vendor/bin/phpunit tests/Credentials` | `OK (75 tests, 281 assertions)` — was `OK (69 tests, 253 assertions)`, **+6 tests / +28 assertions** |
| 4 | revert `ALPHABET`, re-run | **4 failures** — the 3 url-safe tests each `Failed asserting that 0 is identical to 1`, plus the literal `-` pin |
| 4 | drop `IDENTIFIER` test, re-run | FP pin red (`Failed asserting that 1 is identical to 0`); the discriminator test correctly stays green |
| 5 | `php bin/scan-credentials.php` | `PASS with 2 receipted exposure(s) still reachable — purge them (SEC-3)`, `EXIT=0`; `.credential-guard-baseline` untouched (25 lines, empty diff) |
| 6 | `php -l` ×3, `git status --short`, `git diff --stat` | no syntax errors; my 3 files only |
| 7 | `vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress` | `[OK] No errors` |

Also green: `PartialCloneObjectSetTest` (17/61) and `TruncatedObjectSetTest` (16/57), and `grep -c 'preg_' bin/scan-credentials.php` → 0.

Two things you should know rather than discover:

- **A receipted finding's shape label changed.** The two ACCEPTED exposures now report `contiguous run, 1080 chars` where they reported `fragmented run, 1143 chars` — same two blob SHAs, same verdict, same exit0. `_` is now an alphabet character so each exposure glues into one contiguous run. More precise, not less, but it is a visible change in the receipt text.
- **I did not run `composer verify`.** Sibling lanes have uncommitted `src/` edits in the tree (BackfillWorker, MirrorFactWriter, BackfillCommand, the service provider), so a full-suite result right now would be uninterpretable. The commands you scoped me to — the guard, `tests/Credentials`, phpstan — are all green. Nothing committed, nothing pushed, `docs/decisions.md` not written since this is a fix to proven-broken code rather than an open design fork; say the word if you want the trade recorded there too.
