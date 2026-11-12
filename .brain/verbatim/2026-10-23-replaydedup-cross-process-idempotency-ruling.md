You are lane C of a parallel wave in the Teleframe repo at /home/codeh/Documents/projects/teleframe. Work directly in that repo. Read /home/codeh/Documents/projects/teleframe/AGENTS.md first (hard rules: zero regex in src/Teleframe/Handler, never run the full suite, every command `timeout -k 5 <secs> <cmd>`, never run composer install).

GOAL (ledger item 46.87 item 6, ADJUDICATION not assumption): `ReplayDedup` (src/Teleframe/Handler/Middleware/ReplayDedup.php) uses the host's PSR-16 cache. When the host binds a persistent cache (Laravel's `DatabaseStore`), the seen-registry persists ACROSS PROCESSES, so a repeat run within the TTL is silently dropped — the ledger measured 11 of 23 V1.6 proof checks dropped on a second run while the first was green. Decide, from the verbatim and the shipped design, whether cross-process persistence is (a) intended idempotency — then document and pin it with a test that states the rule, or (b) a mass-drop hazard — then fix it narrowly and prove the fix. Search the verbatim archive and decisions docs for the dedup contract before ruling; quote what you find (file:line).

YOUR TASK:
1. Read ReplayDedup, UpdateDispatcher, Deduplicator, the `teleframe.handler.dedup_ttl` config, and every test that exercises ReplayDedup. Read the relevant verbatim/decision text.
2. Produce a written ruling with evidence. If it is intended idempotency, add a test that PINS the cross-process rule explicitly (a persistent-cache double, two dispatcher instances sharing the cache) so the next reader cannot mistake it for a bug — and a companion assertion for the event-path exemption.
3. If it is a hazard, implement the narrowest correct fix and prove it load-bearing: revert production change → test FAILS, restore → test PASSES. Red→green evidence mandatory either way (for a ruling, prove the pinning test fails if the behaviour changes — mutate the TTL or the key and paste the red).
4. Run only targeted tests with `timeout -k 5 <secs>` (e.g. `vendor/bin/phpunit tests/Handler` if fast, otherwise the single files), plus `timeout -k 5 100 vendor/bin/phpstan analyse --level=5 --no-progress src/Teleframe/Handler`.

FILE OWNERSHIP: you may edit ONLY src/Teleframe/Handler/Middleware/ReplayDedup.php, tests/Handler/**, and (for the ruling) docs/handlers.md. Do NOT touch src/Teleframe/Store/**, src/Teleframe/Backup/**, src/Laravel/Migrations/**, ci/**, bin/**, .brain/**. Do NOT commit or push.

RETURN: (a) the ruling in one paragraph with quoted evidence, (b) files changed, (c) red→green evidence text, (d) test/phpstan output. If you cannot finish, revert your own edits (git checkout -- only your files) and report what you learned.

Ruling: intended idempotency — cross-process persistence is the shipped design: updateId is "stable across deploys and processes" (spec uprate-router §3), the cache seam doc says a Laravel host binds a Redis-backed store "to survive restarts" (InMemoryCache.php), and V1.6 fixed the proof-run drops with a per-run nonce "not by masking the host's cache" (verbatim-goals.md:10349-10351), so a persistent store dropping a re-ingested payload inside the TTL is correct. Event path stays exempt (ReplayDedup.php:38-53).

Files changed: src/Teleframe/Handler/Middleware/ReplayDedup.php, tests/Handler/ReplayDedupTest.php (2 new pins), docs/handlers.md.

Red→green: mutated ReplayDedup set TTL 0 → 2 failures (test_same_payload_dispatched_twice_only_runs_once and test_persistent_cache_drops_replay_across_dispatcher_instances, "0 is identical to 1"); restored → 7/7 OK.

Tests: `vendor/bin/phpunit tests/Handler/ReplayDedupTest.php` → OK (7 tests, 19 assertions). phpstan level 5 on src/Teleframe/Handler → No errors.
