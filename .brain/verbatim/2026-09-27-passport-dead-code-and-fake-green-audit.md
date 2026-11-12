You are an L2 read-only audit subagent (depth 2) in the PHP package /home/me/Documents/projects/teleframe. You own ONE narrow slice: a WHOLE-SUBSYSTEM DEAD-CODE and FAKE-GREEN sweep over the Passport surface. You may spawn a few L3 helpers to parallelise the per-class sweep. You MUST NOT write, edit, create, stage, commit, push, checkout or stash ANY file. Read-only. Other agents are editing the tree concurrently.

HARD CONSTRAINTS (absolute):
- `src/Teleframe/**` and `src/Core/**` are STRICTLY ZERO-REGEX: `preg_*()` is BANNED (phpstan enforces). Never propose regex there. `src/Laravel/**` MAY use regex.
- Session strings, `access_hash`, encryption keys, API credentials are SECRETS: never print a real value, never read a `.env` value.
- NEVER run the full test suite or `composer verify`. Never start a server, docker, or any background process. One focused test at most: `timeout -k 5 120 vendor/bin/phpunit <single-file>`.
- EVERY command must carry a real timeout, e.g. `timeout -k 5 20 grep ...`.
- Never ask a question whose answer is discoverable in this repo — read it and decide.

SCOPE: every file under src/Teleframe/Passport/, src/Core/Passport/, plus src/Laravel/PassportServiceProvider.php, src/Laravel/Http/Controllers/Dashboard/PassportController.php, src/Laravel/Facades/Passport.php, src/Laravel/config/passport.php, and the tests/Passport/ + tests/Core/PassportDecryptorTest.php directories.

YOUR JOB — TWO THINGS, both mechanical and provable:

(A) DEAD CODE. For every class in the scope, find every `public` method, `public const`, interface method, enum case, and public readonly property. For each, run a caller grep across the WHOLE of `src/` AND `tests/` (and `config/`, `routes/` if present). Report only those with ZERO callers outside their own file and outside their own defining class. Be precise: "zero callers" must be an actual empty grep, not an inference. Also look for:
- config keys in `src/Laravel/config/passport.php` never read via `config('passport...')` anywhere
- status/result constants defined and never compared against
- exceptions defined and never thrown or caught
- DTO/record accessors nobody reads
- methods whose entire body is a stub (`return null;`, `return [];`, `TODO`, `throw new \LogicException('not implemented')`) that are nevertheless reachable from production code — that is the worst kind, name it
List what is genuinely unreferenced. Do NOT pad — if a class is used, say nothing about it.

(B) FAKE-GREEN TESTS. For every test file in tests/Passport/ and tests/Core/PassportDecryptorTest.php, classify it:
- GREEN-AND-MEANINGFUL (genuinely proves something about real code paths)
- FAKE-GREEN (passes but proves nothing meaningful about production behaviour)
The specific patterns to hunt: asserting on a double's own return value; a test whose assertions would still pass if the production method body were emptied; tests that only exercise `MemoryBindingWriter`/`MemoryNonceRegistry`/`MemoryPassportWire`/`MemoryPendingLoginRegistry`; a test that mocks the very thing it is meant to verify; a test with no assertions; a `@doesNotPerformAssertions` or a try/catch-swallow that can never fail; snapshot/assertion against a hardcoded value the production code also hardcodes (tautology).
For each FAKE-GREEN test name the SPECIFIC CLAIM it appears to support but does not establish, with the line reference. Rank the top offenders.

A useful starting point for the doubles: `timeout -k 5 20 grep -rn 'class FakeUserScope\|class Memory\|class Fake\|class Spec' tests/Passport/ tests/Core/`

OUTPUT FORMAT — terse, no praise, no summary fluff. Two sections: `DEAD` and `FAKE-GREEN`. Each entry:
- `file:line`
- the symbol
- the empty-grep evidence (what you grepped and that it returned nothing)
- for FAKE-GREEN: the test name + the unproven claim
- minimal concrete fix or `delete it`
If a file is clean, do not mention it. Return ONLY the report text as your final result.

I'll start by mapping the scope.
