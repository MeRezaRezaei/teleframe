REPRODUCE + FIX lane. Repo: /home/me/Documents/projects/teleframe, PHP 8.3.

You own CI shard-4 ONLY. Its path list is written at `/tmp/opencode/shard4.txt` (24 paths, one per line).

CI on the public mirror reported shard-4 failing with exactly two assertion failures (the previous run also had ~26 errors from a since-fixed bootstrap/cache defect — those are gone, so what remains is only these):

```
Failed asserting that false is true.
Failed asserting that 1 is identical to 0.
Tests: 282, Assertions: 1280, Errors: 26, Failures: 2, Skipped: 3
```

Note shard-4 is now much smaller than before (282 tests vs 1145), which is consistent with the bootstrap/cache errors being fixed and only these two remaining.

STEP 1 — REPRODUCE, and identify the two failing tests by name.
Run the shard exactly as CI does, in the BACKGROUND with a generous bound, and poll it:
```
cd /home/me/Documents/projects/teleframe
nohup timeout -k 5 1800 php -d memory_limit=1G vendor/bin/phpunit --colors=never --no-coverage $(tr '\n' ' ' < /tmp/opencode/shard4.txt) > /tmp/opencode/shard4.log 2>&1 &
```
Then poll `tail -5 /tmp/opencode/shard4.log` every ~60s until the process exits. **Do NOT run any other heavy suite concurrently** — the machine stalls. Do NOT run it twice.

STEP 2 — Report the two failures VERBATIM from the log: the `1) …Test::test_name` and `2) …` lines, the file:line, the message, and the expected-vs-actual. That is the deliverable if you cannot fix them.

STEP 3 — Only if BOTH failures are contained to ONE test file each, fix them minimally and honestly. Rules:
- A test that asserts on a file the PUBLIC MIRROR deliberately does not publish is the likely shape here (compare: `bin/public-manifest.txt` lines 20 and 58 name `.credential-guard-baseline`, `.brain/`, `docs/agent-registry.md` and others as NEVER published). If a test assumes a private-only artifact exists, do NOT skip it — branch on the artifact's existence and assert the honest invariant for that branch, exactly as was done for `tests/Credentials/RepositoryGuardTest.php`. READ that file first; it is the precedent and it already solved this shape. `markTestSkipped` is BANNED — a skipped gate is indistinguishable from a green one in the CI rollup.
- Never weaken an assertion to make it green. If the test is right and the code is wrong, say so and report instead.
- One test class per file: edit in place.

STEP 4 — Verify ONLY the changed file(s), bounded, plus phpstan on them. Do NOT re-run the whole shard.

HARD RULES: Do NOT touch `bin/`, `.gitlab-ci.yml`, `.github/`, `ci/`, `composer.json`, or `src/Teleframe/Backup/**` — other work owns those and is committed. Zero regex is absolute in src/Teleframe and src/Core. Never hand-edit @generated artifacts. Every command needs `timeout -k 5 <secs>`. Do NOT commit and do NOT push.

Return: both failures verbatim with file:line and expected-vs-actual; what you changed and why (or "no fix attempted" and why); per-command exit code + last 3 lines.

I'll start by reading the shard path list and the precedent test file while the background run kicks off.

The shard path list does not exist, so that launched the full suite — killing it immediately (that is explicitly forbidden).

My spawn is dead (the two "not permitted" pids are another lane's phpunit, not mine — left alone). The shard list is missing, so I have to derive shard-4's real path list myself rather than run the full suite.

The canonical file is `shard-4.txt` (hyphen). Let me verify it against the authoritative `ci/phpunit-shards.json` before running.
