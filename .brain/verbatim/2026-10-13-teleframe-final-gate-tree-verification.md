FINAL GATE lane. Repo: /home/me/Documents/projects/teleframe, PHP 8.3, deps installed. READ-ONLY verification — do NOT edit, do NOT commit.

Context: many parallel lanes have just landed changes in the working tree. Your job is to prove the tree is green before it gets committed. Run these IN SEQUENCE, quoting exit code + last 4 lines for each.

1. timeout -k 5 300 php bin/scan-credentials.php        (exit 0 = clean; 3 receipted baseline exposures are expected)
2. timeout -k 5 300 php bin/standalone-smoke.php       (exit 0)
3. timeout -k 5 900 vendor/bin/phpstan analyse --level=5 --no-progress   (this is the whole tree now)
4. Zero-regex hard rule: timeout -k 5 60 grep -rn 'preg_' src/Teleframe src/Core --include='*.php'
   Verdict: 0 executable preg_* CALLS. Hits that are only the word inside a comment/docblock are acceptable — read each hit and classify it as CALL or COMMENT. src/Laravel, src/Schema, src/Bot are allow-listed and must NOT appear in your verdict.
5. timeout -k 5 900 vendor/bin/phpunit tests/Schema   — this suite was previously slow; report its wall time explicitly. If it exceeds the bound, report exit 124 as a NAMED FAILURE, do not silently retry.
6. timeout -k 5 900 vendor/bin/phpunit tests/Laravel/Console tests/App tests/Passport
7. timeout -k 5 900 vendor/bin/phpunit tests/Backup tests/Core
8. timeout -k 5 30 git status --short | wc -l

KNOWN AND NOT YOUR PROBLEM: the full tests/Ingest and tests/MySql suites STALL on this machine and do so on clean HEAD too — pre-existing, not caused by these changes. TELEFRAME_MYSQL and TELEFRAME_PG are unset so tests/MySql is not a valid gate here. Do not attempt to fix either. If you have spare time at the end, run the individual Ingest test files that the residue touched instead of the directory: RoutingEventGatewayTest, DeleteUpdateRemovesTheMessageTest, NestedIngestTest, SeqLessUpdateKeyCollisionTest, UpdateIngestorContractTest, MirrorAndBackfillAvoidTheUpdateKeyspaceTest, Queries/MessageSearchNfcNormalisationTest.

Return: one block per command — command, exit code, last 4 lines. Then ONE final line: TREE GREEN or TREE RED, naming exactly which gate failed. No preamble.

I'll run the gates in sequence.

Gate 1 passed. Continuing.

Gate 2 passed. Now phpstan on the whole tree.

Gates 1-3 passed. Now the zero-regex hard rule.

All three hits look like comments, but I must read each to classify. Let me read the context around each.

All three hits are COMMENT-class (docblock prose in two, a `//` comment in one) — zero executable preg_* calls. Now the tests/Schema suite with wall time.
