You are an L2 read-only audit agent. Repo: /home/me/Documents/projects/teleframe (PHP/Laravel package).

SCOPE (only this): the DEAD-CONFIG hunt, cross-checked against the registry.
Files: tests/Config/ConfigKeyRegistry.php, tests/Config/DeadKeyRegressionTest.php, tests/Config/DeclaredKeyCoverageTest.php, src/Laravel/config/teleframe.php (the declared keys), and the tests under tests/Config/.

QUESTION: is there any config key that is DECLARED but READ BY NOTHING, or read under a name/env var that does not match its declaration, in a way that would make a FIRST REAL HOST silently get a default they did not choose?

Concretely:
1. Read tests/Config/ConfigKeyRegistry.php and understand EXACTLY how it classifies a key READ vs DEAD. Then RUN the two config tests with a bounded timeout and report what they actually print: `cd /home/me/Documents/projects/teleframe && timeout -k 5 120 vendor/bin/phpunit tests/Config` — report exit code and the classification output verbatim. If they are green, say green; if red, report the failures verbatim.
2. Independently audit the registry itself for weaknesses that would let a NEW dead key pass: does it grep the WHOLE repo or only src/? Does it follow `config('teleframe.foo')` string form only, missing `env('TELEFRAME_...')`, `Config::get`, `data_get`, `$config['foo']`, or a const indirection? Quote the matching logic.
3. Cross-check the ENVS: for each `env('TELEFRAME_...')` in src/Laravel/config/teleframe.php, grep the whole src/ tree for that exact env name AND for the resulting config key. Report any env var or key that is declared in the config file but never read anywhere. This is the "declared but inert" defect class.
4. Report any key whose default is a SILENT FALLBACK that hides a misconfiguration: e.g. a queue/connection/broker defaulting to something that will "work" but not what the host set. Especially defaults that differ per environment or that depend on `app()->environment()`.
5. Report any key read with a DIFFERENT spelling/case than declared (e.g. `telegram.readonly` vs `telegram.readOnly`) — a case mismatch is silently inert on some filesystems and a real footgun.
6. Check whether the registry's DEAD list is itself a suppression list that someone could add to (i.e. is there a comment or a bypass). Report if a NEW finding could be silenced by adding a line, and whether the test would notice.

METHOD: prefer `cd /home/me/Documents/projects/teleframe && timeout -k 5 30 graphify query "..."` for a scoped subgraph; confirm every claim with grep/read. PROVE each finding by quoting actual lines (file:line). For unreachability, state the grep you ran and that it returned nothing.

HARD CONSTRAINTS: READ-ONLY. Do not write, edit, or create any file. Do not git add/commit/push/checkout/stash. Other agents are editing this tree right now. Every command MUST have a timeout (`timeout -k 5 N ...`). Never run the full test suite or `composer verify`; the ONLY tests you may run are `timeout -k 5 120 vendor/bin/phpunit tests/Config`. Never start a server/docker/background process. NEVER print a real session string, bot token, hash value, or .env value; describe the shape only. `src/Teleframe/**` and `src/Core/**` are STRICTLY ZERO-REGEX — `preg_*()` is banned there (phpstan enforces it); `src/Laravel/**`, `src/Schema/**`, `src/Bot/**` MAY use regex. Never propose regex in src/Teleframe/** or src/Core/**. Never ask a question whose answer is in the repo — read and decide.

ALREADY FIXED — do not re-report: temporal/sdk require+worker in dist tarball; TELEFRAME_TEMPORAL_TASK_QUEUE knob; RabbitMQ upload DLQ; notify AMQP reconnect/guest-guest/auto; daemon Redis bus drain + consumer group; Redis xpending/xautoclaim/xrange/xdel/hdel/MAXLEN; teleframe:routing sole write path; revoked auth key terminal + revoked_at; MediaReference media_type MediaType enum; TLRegistry::register canonicalises before crc32.

RETURN (terse markdown, no praise, no file-tree summary): sections CRITICAL / FRICTION / DEAD / FAKE-GREEN. Each finding: `file:line` — what happens — what a host observes — minimal concrete fix. Ranked by blast radius x likelihood for a FIRST REAL DEPLOYMENT. Include the verbatim phpunit result for tests/Config. If you find nothing critical in your scope, say so plainly — do not manufacture findings.

I'll start by reading the config test files and running the tests.

Tests are green. Now the independent audit — env cross-check first.

Now the core independent check: replicate the registry's reader detection over **all** declared keys (not just DEAD), to find declared-but-unread keys.
