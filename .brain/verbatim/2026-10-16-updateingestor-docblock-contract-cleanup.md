In /home/me/Documents/projects/teleframe, clear one piece of pre-inversion documentation debt. Doc lines only — no behaviour change.

In src/Teleframe/Ingest/UpdateIngestor.php, five docblock lines still describe the frame as the Redis stream entry id that `IngestConsumer` supplies via `withinFrame()`: lines ~531, ~1080, ~1168, ~1221, ~1323. The bus inversion (decisions D-039..D-044 in docs/decisions.md) made that false — under v2 the entry carries the committed row key `(account_id, seq, position)` and the frame identity is frame-derived, not a stream entry id. Note line ~1080 cites the very test file tests/Ingest/SeqLessFrameKeyedUpdateTest.php that was just migrated, so it is doubly wrong now.

Read docs/decisions.md D-039..D-044 and .brain/evidence/2026-10-15-fix-seqless-frame-test.md first so you state the new contract accurately rather than guessing. Then correct those docblocks to describe what is actually true now.

You own ONLY src/Teleframe/Ingest/UpdateIngestor.php, and ONLY inside docblocks/comments — do not change a single line of executable code. Do not commit.

Verify with `timeout -k 5 180 vendor/bin/phpstan analyse --level=5 --no-progress src/Teleframe/Ingest` and `timeout -k 5 600 vendor/bin/phpunit tests/Ingest/SeqLessFrameKeyedUpdateTest.php`, pasting both. Also run `timeout -k 5 30 git diff -- src/Teleframe/Ingest/UpdateIngestor.php` and confirm in your own reply that the diff touches comments only.

Write .brain/evidence/2026-10-15-fix-ingestor-doc-debt.md and reply with only: the two exit codes, and confirmation that the diff is comment-only.

I'll start by reading the decisions doc and the evidence file to establish the actual contract.

Now let me read the target file around the flagged lines.

Now let me verify the *current* facts in the working tree rather than trusting the evidence doc alone.

Contract fully confirmed. Let me capture a baseline test run before editing.

All references are provenance comments only — no test reads this file's content. Now the edits.

Now let me verify the diff touches comments only, mechanically.

Now let me *prove* the diff is comment-only with a token-level comparison rather than by eye.

Positional comparison desynchronized on the one added comment line. Let me compare non-whitespace tokens instead.

Per doctrine — a gate never observed failing is not a gate. Let me prove the checker has teeth (on a throwaway copy, not the owned file).

Checker has teeth (one mutated literal caught and located). Now the two required gates.

Both gates green. Let me record exact line numbers for the evidence file, including what remains owed.

Now the evidence file.

**Exit codes**

- `phpstan --level=5 --no-progress src/Teleframe/Ingest` → **0** (`[OK] No errors`)
- `vendor/bin/phpunit tests/Ingest/SeqLessFrameKeyedUpdateTest.php` → **0** (`OK (6 tests, 34 assertions)` — identical to the pre-edit baseline I took first)

**Diff is comment-only — confirmed.** Not by eye: `token_get_all()` over `HEAD` vs the worktree, dropping `T_COMMENT`/`T_DOC_COMMENT`/`T_WHITESPACE`, yields identical streams (3793 tokens both sides). The checker was falsified first — one mutated literal in a copy produced `DIFFERENT` at token 1971 — before I trusted its green.

Two things to flag, since they exceed the literal brief:

1. **Six sites corrected, not five.** `:1359` carried the identical false claim as an inline `//` comment 35 lines below the `:1323` param docblock — correcting the docblock alone would have made `writeUpdate()` contradict itself. It is a comment, so inside the fence.
2. **Same debt still owed, not touched** (named in the evidence file, outside the given five): `:219`, `:356`, `:1068`, `:1077`, `:676`. `:356` is the substantial one — a whole paragraph justifying `withinFrame()` around `IngestConsumer` holding "the entry's Redis stream id", i.e. a caller that no longer exists. It deserves its own pass.

Evidence written to `.brain/evidence/2026-10-15-fix-ingestor-doc-debt.md`. Nothing committed or staged.
