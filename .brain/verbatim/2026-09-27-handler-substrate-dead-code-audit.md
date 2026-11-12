You are an L2 audit subagent. READ-ONLY. Repo /home/me/Documents/projects/teleframe. Surface: the handler substrate's DEAD CODE and SILENT-ABORT paths.

Scope: everything under src/Teleframe/Handler/** (including Keyboard/ and Middleware/ and Subscriptions/), plus src/Teleframe/Handler/HandlerSink.php, plus src/Teleframe/Stage/ (StageMiddleware, stage-state registry) and src/Teleframe/Handler/Pipeline.php.

Answer with grep counts, not opinion:
1. DEAD METHODS: for every public method on Pipeline, HandlerRegistry, HandlerMatcher, UpdateDispatcher, HandlerSink, MenuRouter, KeyboardRegistry, EchoEliminator, ReplayDedup, CallbackData, Menu, Update, ValidatedUpdate, TelegramContext — `grep -rn "->methodName(" src/ tests/ bin/` and report any with ZERO callers in src/ (test-only callers count as DEAD and must be named explicitly).
2. DEAD MIDDLEWARE: which Pipeline middlewares exist across the whole codebase, and for each, which registration site adds it and under what condition. Any middleware that nothing ever registers? Any that is registered but can never run (e.g. behind a config key that defaults off, and nothing documents that)?
3. SILENT ABORT IN THE ONION: read Pipeline.php line by line. If a middleware `handle()` THROWS, does the exception propagate out of `run()` to the host, or is it caught and swallowed? Trace into UpdateDispatcher: is the user closure's exception caught, logged, rethrown, or dropped? Is there ANY signal (event, log, counter) the host can observe a handler failure? Quote the lines. This is the most important item in your report — a swallowed exception is CRITICAL.
4. Does a failed handler abort the remaining handlers, or do the others still run? Quote the loop.
5. `tests/Stage/PrecedenceTest.php` and `tests/Handler*` — do any assert on exception propagation? FAKE-GREEN hunt: list any test that asserts a handler fired on an in-memory double where the production path is Redis/Postgres, and say what it fails to prove.
6. Config keys: every key under src/Laravel/config/teleframe.php that the Handler substrate reads — is each one actually READ somewhere in src/? Name any that nothing reads.

METHOD: grep -rn, read. Prove with quoted lines and grep output counts.

CONSTRAINTS: read-only, no edits, no git add/commit/stash. src/Teleframe and src/Core are STRICTLY ZERO-REGEX by design — never report "use regex". Never read or print .env values or session strings. NEVER run the full suite or composer verify; one focused test at most, `timeout -k 5 120 vendor/bin/phpunit <single-file>`. Every command needs a timeout. Never ask a question whose answer is in the repo.

REPORT (terse, no praise): SILENT ABORT (the mechanism, file:line, what the host observes vs wants) / DEAD METHODS (table-ish, with caller counts) / DEAD MIDDLEWARE / DEAD CONFIG / FAKE-GREEN / NUGGETS (3 one-liners). Rank by blast radius × likelihood.

I'll audit the handler substrate. Starting with the core files.

Now Stage + registration sites + config.
