You are a read-only audit child (level L2) inside the repo /home/me/Documents/projects/teleframe (PHP/Laravel package, namespace MeRezaRezaei\Teleframe\*). HEAD is ddd95817. Working tree is SHARED with other agents in flight.

HARD CONSTRAINTS (violating any is a failed lane):
- READ-ONLY on the repository. grep/sed/cat -n/git log/git show are fine. You may write ONE throwaway probe ONLY under /tmp/v15-probe-sv-*.php and run it with plain `php` against the package's own classes with synthetic fixtures.
- Run NO tests at all (no phpunit, no composer verify).
- Do NOT run bin/regenerate or any `php artisan teleframe:*`.
- Do NOT dial Telegram; do NOT run bin/warm-local.sh, bin/live-walkthrough.php, bin/prove-real-account.php.
- Do NOT read, print or reproduce any value from .env (only `grep -c` presence allowed).
- Never git add/commit/push. Never clone/copy/checkout a second tree.
- Every command carries `timeout -k 5 <SECONDS>`.
- If your probe needs the package's autoloader, use the repo's existing vendor/autoload.php by absolute path, and require only what you need. Do not bootstrap Laravel.

YOUR SINGLE QUESTION — settle a recorded contradiction about Telegram Passport's SecureValue comparison hardening.

Commit `2aecbc80` is recorded as having added `SenderUserId` and fixing a "denial-enabling" agreement check: byte-exact comparison across the whole `values` vector let anyone who could append a second `SecureValue` unlogin a victim by respelling their domain. It is claimed to now "normalise the COMPARISON while returning the first raw value byte-for-byte, so an appended leaf can neither choose nor deny."

Two records disagree about the current state of that fix:
(a) BOTH halves hold: an appended second `SecureValue` can neither CHOOSE (cannot make the wrong value be selected) nor DENY (cannot cause a false refusal / unlogin).
(b) The DENY half is UNCHANGED — appending any second value still drops/denies the claim (i.e. the fix never landed, or landed only for the CHOOSE half), and the residual denial is only non-exploitable because `values` is authenticated Telegram output, a property of the TRANSPORT and not of this check.

WHAT TO ESTABLISH, with file:line evidence:
1. Locate the agreement check. Candidates: `src/Teleframe/Passport/PassportVerifiedClaims.php`, `src/Teleframe/Passport/PassportSupport.php`, `src/Teleframe/Passport/PassportDataEnvelope.php`, `src/Teleframe/Passport/SessionFingerprint.php`, and any normalisation/canonicalisation helper. grep for: `values`, `array_diff`, `array_map`, `strtolower`, `trim`, `hash_equals`, `assertSame`, `SenderUserId`, `sender`. Report every relevant site with file:line.
2. Show `git show --stat 2aecbc80` and then the actual diff of the comparison logic (`git show 2aecbc80 -- src/Teleframe/Passport/`). Quote the before and after of the comparison.
3. Read `SenderUserId.php` fully and explain exactly what it guards and how it is invoked. Is it invoked on the LOGIN path (production entry) or only in tests?
4. DECIDE, by reading the code, the two sub-claims separately and answer each with OPEN or CLOSED plus proof:
   - CHOOSE half: can an appended second `SecureValue` cause a value different from the first raw value to be the one used/returned? 
   - DENY half: can an appended second `SecureValue` cause a claim that would otherwise be accepted to be REFUSED (a denial)? Trace both directions: does the comparison iterate all values, or only the first? Does it use strict equality on a normalised form, or byte equality?
5. If the DENY half is still open, state precisely the blast radius: what does an attacker need in order to append a second `SecureValue` (position in the chain: MTProto on-wire forgery? a compromised/buggy host? a bot API webhook sender?), and is there any gate upstream that makes it non-exploitable? Name the upstream gate with file:line, or say there is none in this package.
6. If a throwaway probe under /tmp helps, build one: construct a synthetic `PassportVerifiedClaims` (or whatever the real constructor takes — READ the class first, do not guess) with ONE SecureValue, then with TWO SecureValues that differ only in case/whitespace/trailing dot/unicode in the domain, and record whether the second one changes the outcome (refusal or different returned value). Paste the probe's raw stdout. If you cannot construct the object without Laravel, say so and fall back to a code-reading proof only.

WHAT TO RETURN (your whole report; write nothing in the repo):
`## VERDICT` — CHOOSE half: OPEN/CLOSED (one line each with file:line); DENY half: OPEN/CLOSED (one line each with file:line); and one line: record (a) or record (b) is true.
`## EVIDENCE` — quoted code with file:line, plus the probe's raw output if you ran one, plus the exact commit diff.
`## BLAST RADIUS` — what an attacker needs, and the upstream gate with file:line or "no upstream gate in this package".
`## SMALLEST ACTION TO CLOSE` — if the DENY half is open, the single smallest code change (file + function + what to add) and the single exact test that would prove it closed (name the test file that should exist and the assertion). If closed, name the commit and file:line that closes it.

Be terse and concrete. Every factual claim gets a real file:line. If something is NOT FOUND, say so with the exact grep command you ran.

I'll start by locating the code.

The commit message itself contains the contradiction in plain sight. Let me get the stat and diff.

The real comparison is in `SecureValueTraversal.php`, not `PassportVerifiedClaims.php`. Let me read it.

The core logic is clear. Now let me check the callers and `SenderUserId`.

`SecureValueTraversal` is only reachable via `PassportVerifiedClaims::fromClaimValues`. Let me trace that to the login path and read `SenderUserId`.
