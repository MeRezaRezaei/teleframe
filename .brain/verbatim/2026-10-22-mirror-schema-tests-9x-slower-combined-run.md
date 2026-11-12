Forensic timing task in the PHP repo /home/codeh/Documents/projects/teleframe. Do NOT modify any file under src/ or tests/. Read-only investigation; write only to /tmp.

CONTEXT: `tests/Schema/Mirror` contains 509 tests. Run together they take 14m49s, but each individual test file runs in 0-5s. Something makes the combined run 9x slower than the sum of its parts. We need the exact culprit and the mechanism.

STEPS (use absolute paths, wrap every command in `timeout -k 5 <secs> ...`):
1. `cd /home/codeh/Documents/projects/teleframe`
2. Run: `timeout -k 5 1500 .vendor/bin/phpunit tests/Schema/Mirror --log-junit=/tmp/mirror-junit.xml > /tmp/mirror-full.log 2>/tmp/mirror-full.err.log; echo rc=$?`
   (expect roughly 15 minutes and rc=0; if rc != 0 report the tail of /tmp/mirror-full.log)
3. Parse /tmp/mirror-junit.xml for per-test times. Report the 15 slowest `<testcase>` entries as `class::method  seconds`. Use a small python3 script (`xml.etree.ElementTree`), not grep, and write it to /tmp/slow.py.
4. Sum the per-test times and compare with the reported wall clock. Report: total wall seconds, sum of per-testcase seconds, and the share taken by the top 10.
5. Identify the top 1-3 test CLASSES by cumulative time. For each, run that file alone with `--log-junit` and report whether it is slow alone too, or only slow in the combined run.
6. Read the slow test(s) and the production code they touch; state the MECHANISM in one paragraph (e.g. a static cache that grows, a per-test full regeneration, a filesystem sweep, a real sleep, a shared sqlite/temp dir, an autoloader miss, a retry loop). Quote the exact `file:line` of the suspect code.
7. If the mechanism is an obvious fix (e.g. a missing per-class static reset, an unbounded accumulator, a `sys_get_temp_dir()` collision), describe the minimal fix precisely with file:line, but DO NOT apply it.

RETURN a compact report with these sections: RC, WALL_SECONDS, SUM_TEST_SECONDS, TOP15 (list), TOP_CLASSES (with alone-vs-combined), MECHANISM, SUSPECT (file:line), PROPOSED_FIX. Include the numbers verbatim; do not speculate without citing the log lines they came from.
