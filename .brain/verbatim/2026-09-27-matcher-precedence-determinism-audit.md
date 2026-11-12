You are an L2 audit subagent. READ-ONLY. Repo /home/me/Documents/projects/teleframe. Surface: THE MATCHER — precedence totality and determinism.

Read fully: src/Teleframe/Handler/HandlerMatcher.php, HandlerMatch.php, HandlerRegistry.php, Handler.php, and src/Teleframe/Stage/ (StageMiddleware + the stage-state registry), and src/Teleframe/Handler/Keyboard/MenuRouter.php.

The matcher is zero-regex BY DESIGN (exact / `prefix*` / `*`, first-match + priority). Do NOT report "it should use regex" — that is a wrong finding. Find a REAL defect in precedence instead.

Answer definitively, each with file:line:
1. TOTALITY: is precedence between two candidates ALWAYS decided? Enumerate the ordering key(s) actually used. Specifically: (a) two handlers of EQUAL priority — which wins, and is that decision STABLE (registration order) or UNSTABLE (PHP array/hash iteration order that could differ between processes/PHP versions)? (b) a `prefix*` vs a `*` — which wins and by what rule? (c) an exact match vs a `prefix*` for the same event name? (d) a `prefix*` that is a longer prefix vs a shorter one?
2. DETERMINISM ACROSS PROCESSES: if the winner among equal-priority handlers is decided by PHP array key iteration order, is that order stable for a given insertion sequence in all PHP versions? Name the container used (array? SplPriorityQueue? SplObjectStorage?) and quote the iteration/comparison code. A SplPriorityQueue with a comparison function that returns 0 for ties is a known instability — check for exactly that and report it as CRITICAL if the tie-break is not explicit.
3. Is priority even settable by a host, and what is the DEFAULT priority? If default priority is identical for all `onMessage` registrations, then every multi-handler host depends entirely on the tie-break in (1a). State the practical consequence for a production host.
4. Does the matcher stop at the FIRST match, or can multiple handlers fire for one update? (AGENTS.md claims "first-match + priority" — verify against code.) A stop-at-first-match is correct only if a host expecting two handlers for the same event is not silently dropped — is that documented or surprising?
5. STAGE PRECEDENCE: StageMiddleware sits somewhere in the onion. Does a stage that does not match silently DROP the update for every handler below it, or pass it through? Quote the return.
6. DEAD: any matching mode / wildcard / priority constant nothing reaches.

METHOD: grep -rn + read. Prove every claim by quoting the line.

CONSTRAINTS: read-only, no edits, no git add/commit/stash. Never read or print .env values or session strings. NEVER run the full suite or composer verify; one focused test at most, `timeout -k 5 120 vendor/bin/phpunit <single-file>` (tests/Stage/PrecedenceTest.php is the obvious one — you may run JUST that). Every command needs a timeout. Never ask a question whose answer is in the repo — read and decide.

REPORT (terse, no praise): DETERMINISM (definitive: stable across processes yes/no + the proving line) / TIE-BREAK (exactly what happens with two equal-priority handlers) / PREFIX-VS-STAR / PREFIX-LENGTH / STOP-OR-COLLECT / STAGE DROP / DEAD / NUGGETS (3 one-liners). Rank by blast radius × likelihood.

I'll read the files first.
