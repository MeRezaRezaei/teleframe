You are an L1 goal-agent. You own ONE goal end to end: stop the message-search index from silently truncating message text and from silently downgrading multi-term AND queries. Repo root: /home/me/Documents/projects/teleframe (PHP, Telegram MTProto + Laravel package). You cannot see any other conversation; everything you need is below.

CHILD LEVEL: L1. You own this goal and nothing else. Do NOT widen into adjacent findings, do NOT re-plan the goal, do NOT touch files outside the two source files and their tests named below. You MAY spawn AT MOST TWO narrow subagents (e.g. one on the writer, one on the reader/test) — keep nesting shallow; a depth-4 chain got killed in a prior session of this project.

THE GOAL (new, found by an extraction agent that executed the real classes; it appears NOWHERE in the 38-cycle goal ledger — `grep -c MAX_TOKENS docs/verbatim-goals.md` returns 0, so no prior round ever examined it).
Operator's anchor: docs/verbatim/2026-09-27-notes.md:628 — "we must get ready for first version usage"; the capability it serves is V1.6, docs/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md:68-77 — "if i want to connect my ai to read my telegram messages and answer them i should be able to". That capability IS a search over ingested message text.

FILES YOU OWN: src/Teleframe/Ingest/MessageSearchIndexer.php and src/Teleframe/Ingest/Queries/MessageSearchQuery.php, plus tests under tests/Ingest/Queries/ (or a new tests/Ingest/ test file).

TWO DEFECTS, already measured end to end:

DEFECT 1 — silent false NEGATIVE, the writer side.
`MessageSearchIndexer.php:117` — `private const MAX_TOKENS = 32;`, enforced at `:159-161` (`if (count($tokens) >= self::MAX_TOKENS) { break; }`) inside `tokenize()`. Measured: a 40-distinct-word message indexes 32 tokens, and `search('w33')` / `search('w40')` return 0 rows for a message that demonstrably contains them. On a realistic 109-word message, 60 of 109 words (55%) are unsearchable forever. `index()` at `:181-201` deletes then inserts and never records that tokens were dropped, so the caller cannot distinguish "not indexed" from "not there". Telegram's own message limit is 4096 characters (~600+ words), so 32 distinct words is not a pathological-paste guard — it is a routine cap.

DEFECT 2 — silent false POSITIVE, the reader side. The more dangerous one.
`tokenize()` is static and SHARED by writer and reader: `MessageSearchQuery::search()` calls it at `src/Teleframe/Ingest/Queries/MessageSearchQuery.php:78`. So the same truncation runs on the QUERY. The multi-token path is an AND built by `GROUP BY id HAVING COUNT(DISTINCT token) = count($tokens)` at `MessageSearchQuery.php:104-106`, where `count($tokens)` is the TRUNCATED count. Measured: a message containing only w1..w32 MATCHED a 40-term AND query requiring w33..w40, because those 8 terms were dropped before the HAVING. The AND is silently downgraded to a 32-term AND — a host building "find the message where all these terms appear" gets a message failing 8 of 40 constraints, with no signal.

AND THE DOCBLOCK THAT IS BACKWARDS — fix this too, because it is the reason the defect survived: `MessageSearchIndexer.php:110-116` claims "The cap is applied to BOTH sides, which is symmetric: a query is rejected past the same bound, so the two can never disagree about which tokens exist." **No query is ever rejected.** `MessageSearchQuery.php:84-86` only rejects an EMPTY token list; a 40-term query is silently reduced to 32 and then executed. The claimed safety property does not exist.

THE FIX (decide the bound on evidence, and write the reasoning down):
1. Raise or remove `MAX_TOKENS` in `MessageSearchIndexer.php:117` — bound it by the real constraint, which is the existing per-token `MAX_TOKEN_BYTES = 255` plus a per-message row budget. `tf_message_search` already holds unbounded rows per `(account_id, id)`, so no migration is needed. 512 or 1024 covers any realistic message; justify whichever you pick.
2. Make the reader actually match the docblock: when the RAW query exceeds the cap, refuse LOUDLY rather than truncating (one guard + a `TelegramException` or a clue-bearing empty result). Decide and state whether it throws or returns empty-with-clue, and make the docblock say the same thing you implemented.
3. When the writer truncates (if it still can), record it as a clue instead of silently — the "unfindable" case must be visible.
4. Rewrite the `:110-116` docblock so the claim matches the code.

THE FALSIFIABLE GATE (this is what "done" means): a test in tests/Ingest/Queries/ that (a) indexes a 40-word message and asserts `search('w40')` returns it — RED today, green after; and (b) asserts a 40-term AND query returns ONLY the message carrying all 40 terms — RED today (a 32-token message wrongly matches), green after. Build against the real shipped migration for `tf_message_search` the way the extraction did, not an ad-hoc in-memory schema. Prove both are red before your fix and green after, by actually running them in both states, and report both outputs.

HARD RULES (non-negotiable):
- EVERY command carries a real timeout: `timeout -k 5 <seconds>` sized to the real duration (grep 30, php 60, one phpunit file 180). Exit 124 is a NAMED failure you report, never a silent retry loop.
- DO NOT run `composer verify`, the full phpunit suite, or any long gate — that belongs to GitLab CI. Bounded targeted runs only: the test file(s) you own, plus tests/Ingest/ as a regression check.
- Zero regex in src/ outside src/Laravel, src/Schema, src/Bot — and note that `MessageSearchIndexer.php:65` carries a comment stating preg_split is BANNED in this file, so the tokenizer must stay regex-free. Do not introduce preg_*.
- DO NOT commit, do not push, do not run git add -A (other agents are working in the same tree). Stage nothing.
- Never touch .env or a real Telegram session string.
- Never ask a question. Find and print the answer.

DELIVERABLE, reported back in full: (a) the bound you chose and why, (b) the changed files with line references and a summary of each change, (c) the new test and the actual red-then-green outputs for both cases, (d) the exact commands and exit codes, (e) every honest limit you could not close.

I'll start by reading the actual files I own.

Now I'll write the test file first, to prove it red.

Now prove it **RED** against the current code.

RED confirmed with exactly the measured signatures. Now the fix — writer first.

That truncation detection is clumsy. Let me simplify — collect all, then slice.

Now the writer's `index()` — record the truncation as a clue.

Now the class docblock — the backwards symmetry claim.

Now the reader.

Now the reader's class docblock, to state the token-budget contract.

GREEN. Now the regression check on `tests/Ingest/`.

Goal closed. Full report:

## (a) The bound I chose, and why

**`MAX_TOKENS = 2048`** (`MessageSearchIndexer.php:157`, was `32`).

It is **derived, not picked**. The cap exists to bound two things: the row budget of one message, and the IN-list of one query. The honest bound is the one Telegram itself imposes:

- A Telegram message is capped at **4096 characters**.
- The cheapest possible packing of *distinct* tokens into text is 1 char + 1 separator (`"a b c"` = 2 chars/token).
- So 4096 characters **cannot carry more than 4096/2 = 2048 tokens**.

2048 is therefore the *provable ceiling* of any message Telegram can deliver, which makes the truncation branch **unreachable for all legitimate data**. That is the property the old value lacked: 32 is not a pathological-paste guard, it is below the word count of an ordinary sentence-and-a-half. No migration is needed — `tf_message_search` already holds unbounded rows per `(account_id, id)`, and the per-token `MAX_TOKEN_BYTES = 255` is untouched.

## (b) Changed files

**`src/Teleframe/Ingest/MessageSearchIndexer.php`**
| Line | Change |
|---|---|
| `:8` | `use Psr\Log\LoggerInterface;` |
| `:60-81` | New class-docblock section **"THE TOKEN BUDGET, AND WHY IT IS NOT SYMMETRIC"** — replaces the backwards claim. States plainly that the two sides are *not* symmetric, and that the old claim ("a query is rejected past the same bound") described code that did not exist. |
| `:157` | `MAX_TOKENS = 2048`, now **`public`**, docblock carries the full derivation + why 32 was wrong. |
| `:193` | `tokenize(string $text, ?int $limit = self::MAX_TOKENS)` — added the limit parameter. Docblock states the two callers use it *differently on purpose*. |
| `:208` | **New** `tokenizeWithReport(): array{tokens, truncated}` — returns the truncation fact, not just the tokens. |
| `:214-231` | The limit is now applied **after** de-duplication (`array_slice`), not as a mid-walk `break`. Two reasons in-comment: a mid-walk break measures the cap in *words seen* not *distinct tokens* (so a repeat-padded message loses real tokens), and it cannot distinguish "reached the limit on the final word" (lossless) from a real drop. |
| `:261` | **New** optional ctor `__construct(?LoggerInterface $logger = null)`. Nullable + silent by default = the package-wide PSR-3 seam, so the class stays plain-PHP constructible at all 3 existing `new MessageSearchIndexer` call sites (`UpdateIngestor:502`, `SafeDelete:174`, `MirrorFactWriter:241`), untouched. |
| `:282-293` | `index()` uses `tokenizeWithReport` and emits `$this->logger?->warning(...)` with `account_id`, `id`, `tokens_indexed`, `max_tokens` when truncated. Return type (`int`) unchanged. |

**`src/Teleframe/Ingest/Queries/MessageSearchQuery.php`**
| Line | Change |
|---|---|
| `:8` | `use ...Core\Exceptions\TelegramException;` |
| `:58-84` | New class-docblock section **"THE TOKEN BUDGET: REFUSED, NOT TRUNCATED"** — explains that the token list *is* the constraint in the `HAVING`, so dropping terms drops predicates, and that a false positive is worse than a miss. |
| `:101-105` | `@throws` documented on `search()`. |
| `:110-118` | Reader now calls `MessageSearchIndexer::tokenize($query, null)` — **unbounded**, with the reason in-comment. |
| `:129-147` | **The loud guard**: past the cap, `throw new TelegramException(...)` naming the token count and the ceiling. |

**Decision — it throws, not empty-with-clue.** Empty-with-clue cannot be distinguished from a genuine zero-result search by the caller, and the whole defect is that a downgraded AND *looks* like a correct answer. An exception is the only outcome that cannot be mistaken for a successful search. Cost: a departure from "rows or `[]`", which is why it is documented in `@throws` and in both docblocks rather than left implicit.

**New file:** `tests/Ingest/Queries/MessageSearchTokenBudgetTest.php` (9 tests) — built on `IngestTestCase` → the **real shipped migration** for `tf_message_search`, not an ad-hoc schema.

## (c) Red → green, actual output

**RED** (`phpunit tests/Ingest/Queries/MessageSearchTokenBudgetTest.php`, exit **2**):
```
There were 3 failures:
1) test_writer_indexes_past_the_old_32_token_cap
   the 40th word of a 40-word message must be searchable
   Failed asserting that actual size 0 matches expected size 1.        <-- DEFECT 1
2) test_multi_term_and_is_not_downgraded_past_the_cap
   a 40-term AND must not match a message failing 8 of its 40 constraints
   --- Expected        +++ Actual
    -    0 => 201,
    +    0 => 200,     <-- DEFECT 2: the false positive, exactly as measured
    +    1 => 201,
3) test_a_realistic_long_message_loses_no_words
   Failed asserting that actual size 0 matches expected size 1.
There were 5 errors:   (private MAX_TOKENS / missing tokenizeWithReport — the new contract)
Tests: 9, Assertions: 4, Errors: 5, Failures: 3.
```

**GREEN** (same command, exit **0**):
```
.........
OK (9 tests, 21 assertions)
```

**Regression** — `phpunit tests/Ingest`: `OK, but some tests were skipped! Tests: 225, Assertions: 835, Skipped: 1` (exit **0**; the skip is pre-existing).

## (d) Commands and exit codes

| Command | Exit |
|---|---|
| `timeout -k 5 180 vendor/bin/phpunit tests/Ingest/Queries/MessageSearchTokenBudgetTest.php` (before fix) | **2** |
| `timeout -k 5 60 php -l` × 2 (both source files) | **0**, **0** |
| `timeout -k 5 180 vendor/bin/phpunit tests/Ingest/Queries/MessageSearchTokenBudgetTest.php` (after fix) | **0** |
| `timeout -k 5 600 vendor/bin/phpunit tests/Ingest` | **0** |
| `timeout -k 5 180 vendor/bin/phpunit tests/Schema/MySqlDialPortabilityTest.php tests/Schema/ShipDialGoldenTest.php` | **0** (12 tests) |
| `timeout -k 5 300 vendor/bin/phpstan analyse --level=5` on the two files | **0**, *No errors* |
| `grep -n "preg_" <both files>` | only a docblock mention of `preg_split`; **no `preg_*` call** |

No commit, no push, **nothing staged**. `src/Teleframe/Ingest/UpdateIngestor.php` and `tests/Ingest/NestedIngestTest.php` are dirty in the tree from *other* agents — I did not touch them.

## (e) Honest limits

1. **All of this is verified on SQLite** (what the logic suite runs on). The bound argument is arithmetic over the 4096-char limit, not driver-dependent, but the `HAVING COUNT(DISTINCT token) = N` and the exception path are only *executed* on SQLite here. Postgres/MySQL belong to CI.
2. **No live end-to-end run against real ingested Telegram messages** — the test writes through the real `MessageSearchIndexer::index()` + the real migration, but the fixtures are synthetic. A real 109-word message was not re-ingested to confirm 55% → 0% loss.
3. **`reindexAccount()` was not run against a populated account.** Raising the cap means an existing host's backfill will now write more rows per message than the old run did — correct, but it is a *storage* change on a table that was previously capped at 32 rows/message. Hosts that already ran the backfill under the old cap need `teleframe:backfill` re-run from watermark 0 to pick up the words they lost. **That is an operational step I did not perform or verify** — it belongs to CI/operator.
4. **The 2048-token guard is only exercised from the test, not from a real caller.** No production call site constructs a >2048-token query; the guard is defence against programmatic input built from over-length text.
5. **I did not run `graphify update .`** — `graphify-out/` is a shared artifact and other agents have in-flight edits in this tree; rewriting it from a partial view risks clobbering their state. That is a deliberate omission, not an oversight.
6. `MessageSearchIndexer` gained a constructor. All three current call sites pass nothing and are unaffected, but it is a signature change for any *future* caller that subclasses or reflects on it.
