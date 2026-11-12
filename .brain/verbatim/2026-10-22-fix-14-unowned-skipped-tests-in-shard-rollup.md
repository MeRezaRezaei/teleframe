You are a sub-agent lane in /home/codeh/Documents/projects/teleframe-leak-repair (branch fix/public-history-instrument-and-repair, workdir). DO NOT push/commit. Every command carries `timeout -k 5 <secs>`.

CI RED (GitHub run 39749961753, tip 001c693e, job verify-shard-rollup, verbatim header): "FAIL  14 test(s) skipped with NO declared owner in skippedElsewhere(). === CI SHARD ROLLUP === shard reports found : 8 | tests the suite collects : 5795 | of those, owned by other jobs (not sharded) : 95 | so the shards are responsible for : 5700". Some of the unowned list visible: MeRezaRezaei\Teleframe\Tests\Live\LiveAuthFlowTest (5 methods), LivePassportDecryptTest (3), LivePassportSrpTest (1)... — the full list of 14 is in the failed-step log; fetch it:
`timeout -k 5 120 gh run view 39749961753 --repo MeRezaRezaei/teleframe --log-failed > /tmp/rollup-failed.log` (filter lines starting "verify-shard-rollup") and enumerate ALL 14 classes+methods below the FAIL banner.

Task:
1. Read bin/rollup-shard-reports.php (or whatever script `composer rollup` invokes — CI ran `php bin/rollup-shard-reports.php`) and find the skip-owner accounting: the table (likely ci/ or a php array) listing skip-owners like "openssl-cli, ext-posix, pinned-defect, no-host-application, optional-dev-dependency, live-egress-absent, mysql-track, pcntl-signal, redis-service, tgweb-bundle" (the run before showed these as realized or "skipped nothing this run"). Understand the accepted shape EXACTLY (owner → reason → which suites).
2. Classify each of the 14 unowned skips: read each test file's @requires/@markTestSkipped conditions to identify the gate that skips them on CI (e.g. live-egress credentials absent). DO NOT CREATE NEW OWNERS when an existing decl already matches the skip reason; DO NOT declare an owner for a skip the shard could satisfy by installing something (per the gate's own guidance: service container / extension → fix the job instead). The 14 are probably LIVE tests: live-egress-absent likely matches — check why their skip did not map: maybe the skip marker changed (new marker string) or the decl only matches a different suite name.
3. Add the owners minimally under the site the check actually reads.
4. Local proof: run `timeout -k 5 120 php bin/rollup-shard-reports.php` (report what it does locally with no reports; if it exits 0 trivially say so), plus `php -l` every file you touched. If the script has a self-benchmark or test (glob for a rollup test under tests/), run it.
5. If the live tests SHOULD run given a CI service container they need (read their requirements), instead of declaring an owner, ADD the container to the shard job ONLY if it is cheap and certain (e.g. postgres) — otherwise declare the owner and say why.

Constraints: edit ONLY the file(s) the check reads (plus, if the fix IS the job, .github/workflows/verify-php.yml). Never run directories; single files only. Return COMPLETE with the 14-item classification table, the diff, and any local proof outputs.

COMPLETE.

Classification table (14 unowned skips → owner):

| # | Class::method | Skip gate on CI | Owner (existing unless noted) |
|---|---|---|---|
| 1-5 | `Live\LiveAuthFlowTest` (5 methods) | `skipUnlessArmed` → "live lane DISARMED" (TELEFRAME_LIVE_TESTS unset) | `live-telegram` (added) |
| 6-8 | `Live\LivePassportDecryptTest` (3) | same | `live-telegram` (added) |
| 9 | `Live\LivePassportSrpTest` (1) | same | `live-telegram` (added) |
| 10-13 | `Live\LiveWireGateTest` (4) | same | `live-telegram` (added) |
| 14 | `Core\Tests\MTProto\Transport\WebProxyStreamTest::test_write_stream_chunks_large_payload` | hardcoded `markTestSkipped` (socket buffer >1MiB) | `socket-buffer` (new; no existing decl matched) |

Notes: `live-egress-absent` was checked and does NOT match — those skips are "live lane DISARMED", not the egress-success skip in `ClientOfflineContractTest`. WebProxy skip is not satisfiable by installing a service/extension (socket send buffer is a kernel tunable), so declared rather than fixing the job. No service container added.

Diff: `bin/rollup-shard-reports.php` +11 lines (4 classes into `live-telegram`, new `socket-buffer` owner). `php -l` clean. Local run: exits 1 with "no shard published a JUnit report" (expected, no reports locally), unattributed skips = 0. `ShardPartitionTest`: 5/5 pass.
