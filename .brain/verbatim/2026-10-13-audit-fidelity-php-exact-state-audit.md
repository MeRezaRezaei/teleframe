MEASUREMENT lane, teleframe repo at /home/me/Documents/projects/teleframe. READ-ONLY: do not edit, do not commit. Every command bounded with `timeout -k 5 <secs>`.

Goal: establish the EXACT current state of `bin/audit-fidelity.php`, the instrument the whole G1-G10 goal chain depends on.

1. `timeout -k 5 30 php bin/audit-fidelity.php --help 2>&1 | head -60` — then read the script's own argument parsing (`timeout -k 5 30 grep -n "getopt\|argv\|argv\[" bin/audit-fidelity.php | head -20`) and report EVERY flag it accepts verbatim, what each does, and every exit code it can return with what each means.

2. Run it as the goals index specifies and report the real output:
   `timeout -k 5 300 php bin/audit-fidelity.php --no-write 2>&1 | tail -40`
   Report: exit code, and the exact summary lines. Copy them verbatim, do not paraphrase.

3. Run the MySQL engine form and report what happens:
   `timeout -k 5 300 php bin/audit-fidelity.php --engine=mysql --no-write 2>&1 | tail -40`
   Report the exit code and the exact failure/skip message. If it silently SKIPS rather than failing, say so explicitly — a skip that reads like a pass is the failure mode this repo cares about.

4. Report how many CHECKS it performs and their names. `timeout -k 5 30 grep -nE "COPYING-GAP|UNEXPLAINED|check\(|CHECK|private function [a-z]" bin/audit-fidelity.php | head -40`. List each check by name with file:line and one line on what it proves.

5. Report the recorded blind spots: `timeout -k 5 30 grep -rniE "blind (parent|spot)|386 column|4 parents" .brain/decisions.md .brain/decisions/ docs/decisions.md 2>/dev/null | head -20`. Also read `.brain/decisions/D-024*` if present, and report what it says about the audit's own authority handling — quote it.

6. Report the two residual COPYING-GAPs: `timeout -k 5 30 grep -rn "COPYING-GAP" .brain/decisions.md docs/decisions.md 2>/dev/null | head -10` plus surrounding context (`sed -n` around each hit, 10 lines).

Return ONLY those six answers, with verbatim flags, verbatim exit codes, verbatim recorded quotes. No preamble, no summary paragraph.
