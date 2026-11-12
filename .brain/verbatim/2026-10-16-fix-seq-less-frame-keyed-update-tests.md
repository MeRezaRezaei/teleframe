In /home/me/Documents/projects/teleframe, fix the one remaining red test file.

`tests/Ingest/SeqLessFrameKeyedUpdateTest.php` fails 4 of 6 tests. It was verified pre-existing relative to the constructor cleanup, which means it is breakage left over from the in-flight bus-inversion work (decisions D-039..D-044 in docs/decisions.md) and it is still red. Read .brain/evidence/2026-10-15-s1-bus-inversion.md first for the contract and what has already been migrated, then read .brain/evidence/2026-10-15-v1-4-audit.md friction F14-1 for the standing gate expectation.

The contract: a bus entry's `update` field carries the committed row key `(account_id, seq, position)`, NOT a decoded update array. A seq-less frame-keyed update has no `seq`, so it cannot produce that key — decide honestly whether the right answer is (a) the test must construct the row identity the contract requires, (b) the seq-less path needs an explicit defined representation, or (c) this file is asserting a behaviour the contract deliberately removed. Whichever you conclude, say so with evidence. Never delete or skip a test to go green, and never use `sqlite :memory:` in ordering tests.

You own ONLY tests/Ingest/SeqLessFrameKeyedUpdateTest.php. If your conclusion requires changing src/, do NOT change it — report the required src change precisely instead. Do not commit.

Verify with one `timeout -k 5 600 vendor/bin/phpunit tests/Ingest/SeqLessFrameKeyedUpdateTest.php` and paste the full summary including the pass/fail count.

Write .brain/evidence/2026-10-15-fix-seqless-frame-test.md and reply with only: which of (a)/(b)/(c) you concluded, the exit code, and one line on whether src/ needs a change.

I'll start by reading the evidence files and the test file.

Now I have the full picture. Let me apply the fix to the test file.

Now test 1 (the negative-seq gate):

Now test 3 (the new gate) and test 5:

Now the `publish()` helper and the frame helper:

Green. Now the falsification experiment the doctrine requires — prove the new gate is not vacuous (test-only patch, restored immediately):

**(a)** — the test was publishing through the pre-inversion `handle()` face, which under v2 commits nothing and appends a `-1/-1` sentinel naming no row; the fixtures now use the production producer call `handleCommitted()` with a D-041 producer frame. (Not (b): the seq-less representation is already defined — frame-derived negative key via `frameKey()`. Not (c): the key property survives the inversion, relocated from consumer to producer —2 of 6 tests were already green.) I also re-derived the gate: `contentIdentity()` is *also* negative, so the negative-seq assertion alone had gone vacuous; the two-frames test is now the gate and test 1 gained a witness — both observed failing with the frame removed, then restored byte-identical.

**Exit code: 0** — `OK (6 tests, 34 assertions)`, was `Tests: 6, Assertions: 12, Failures: 4`.

**src/ change needed: no behavioural change** — one doc-only debt owed and reported, not touched: five doc lines in `src/Teleframe/Ingest/UpdateIngestor.php` (`:531`, `:1080`, `:1168`, `:1221`, `:1323`) still say the frame is "the Redis stream entry id … `IngestConsumer` supplies via `withinFrame()`", which is pre-inversion; `:1080` cites this very test file. Evidence in `.brain/evidence/2026-10-15-fix-seqless-frame-test.md`.
