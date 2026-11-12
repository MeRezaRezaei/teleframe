YOU ARE AN L1 AGENT. You own ONE narrow slice of a read-only code investigation and report facts. You must NOT widen scope, must NOT touch a neighbouring slice, and must NOT spawn further subagents for this slice.

REPO: /home/me/Documents/projects/teleframe (PHP package, single git repo). Read files directly; use grep/glob/read tools.

HARD CONSTRAINTS (non-negotiable):
- READ-ONLY. Do NOT create, edit, or delete any file. Do NOT run tests. Do NOT run `composer verify`. Do NOT run any write-capable git command (no add/commit/checkout/stash/reset).
- EVERY bash command MUST be bounded: `timeout -k 5 <secs> <cmd>`, with <secs> sized to the command's real expected duration. Exit 124 is a named failure you report, never a silent retry loop.
- Do not ask the user anything. Every answer you need is derivable from the code; find it and print it. If a mechanism does not exist, report the literal string `absent`.

SLICE: a complete, untruncated, line-numbered read of the whole `StoreService::reclaimLocal()` method, plus the check-then-act race analysis inside it.

TARGET FILE: /home/me/Documents/projects/teleframe/src/Teleframe/Store/StoreService.php
KNOWN METHOD BOUNDS: the method appears to span roughly lines 560-898. Read the FULL range with a read tool using a wide window so the output is NOT truncated (previous attempts at 600-700 and 700-920 got cut off). If the method starts earlier or ends later than that, read wider — do not guess, confirm the real start line (the `function reclaimLocal` signature) and the real end line.

Do all of this:

1. Report the method's real start and end line numbers.

2. Reproduce the method's control flow as an ordered list of steps. For EVERY branch, give `file:line` for: the branch condition, the state it returns (`ReclaimOutcome::RECLAIMED` / `REFUSED` / whatever the constants are), and the reason string it returns. Include the early refusals, the `dryRun` handling, the two postures (`drop-local-after-index` and `cold-remote-authoritative`), the `no-content-proof` refusal, and the final deleter invocation and cast at lines ~892-896.

3. List EVERY distinct reason constant the method can return, with its string value and the `file:line` of its definition. Cross-check against `src/Teleframe/Store/ReclaimOutcome.php`.

4. RACE ANALYSIS — for each of these four sites, state what is checked, what is acted on, and whether another process could change the checked value in between. Quote the exact lines:
   - `StoreService.php:694`
   - `StoreService.php:851`
   - `StoreService.php:880`
   - `StoreService.php:892`
   Also identify ANY other check-then-act sequence inside the method that I did not list, and report it the same way. For each race, name the concrete interleaving that produces it (which process does what between which two lines), and say whether the outcome is a wrong STATE, a wrong REASON, a lost update, or a double delete.

5. ATOMICITY BOUNDARY: state precisely what the method treats as its atomic unit, and what it does NOT make atomic. Cite the lines that prove the boundary — in particular where the index row is written versus where the file is unlinked, and whether either can succeed while the other fails.

6. Report whether the docblock promises anything the implementation does not do (a contract/impl mismatch), quoting both sides with `file:line`.

RETURN FORMAT: a compact Markdown report, one section per numbered item above, every claim carrying a `file:line` citation. Quote short code snippets (2-8 lines) where they prove a claim. No preamble, no process summary, no offers to do more work. If something is `absent`, write `absent` on its own line with the place you looked.
