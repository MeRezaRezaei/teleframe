READ-ONLY verification. Repo: /home/me/Documents/projects/teleframe, branch main. Report findings; change NOTHING.

HARD CONTRACTS (absolute, inherited):
1. Do NOT modify, create, or delete ANY file. No git write commands. `git show`, `git diff`, `git log`, grep, and file reads are fine.
2. Do NOT run the full `vendor/bin/phpunit` or `composer verify` — another agent is working in this tree.
3. Wrap EVERY command in a real timeout: `timeout -k 5 <secs> <cmd>`. Exit 124 is a reportable failure.
4. Never ask a question you can answer by reading code, docs, or git history. Decide and state your reasoning.
5. You may spawn your own parallel subagents (depth <= 5); they inherit this contract verbatim.
Do NOT write any report file — return findings as your final message text only.

YOUR SLICE: three independent sub-questions about commit 442be577. Do all three; they touch different files so you may also fan them out to your own subagents.

A knowledge graph exists at `graphify-out/`; `graphify query "<question>"` gives a scoped subgraph instead of blind grepping.

=== A. The two other `total_parts` keys, and the ResilientCall hand-off ===
The commit claims: "The two other `total_parts` keys in the file were verified legitimate, not assumed. `putChunk()` hands one to `ResilientCall`, and `dispatchResilient()` reads it back positionally; tracing `ResilientCall::__invoke` shows it only forwards `($this->call)($method, $params)` and never encodes, and the api closure builds its own wire array. Renaming them would have broken the hand-off."
- Read `src/Teleframe/Store/TelegramStoreChannel.php` at HEAD and find EVERY remaining occurrence of `total_parts`. Give file:line for each.
- Trace the real hand-off: read `ResilientCall` (find it — likely under `src/Teleframe/` or `src/Laravel/Services/`), read `__invoke` fully, and read `dispatchResilient` fully. Prove (or refute) that these `total_parts` keys are internal hand-off params that are read back POSITIONALLY and NEVER reach the encoder.
- Is the claim true? Would renaming them have broken the hand-off? Give file:line evidence.
- Also check the new comment in the file: the commit says "The comment now cites FUNCTION NAMES rather than line numbers, because the line pointers it originally carried were already stale". Verify the comment as it now stands and whether its claims are accurate.

=== B. tests/Support/FakeStoreApi.php tolerance, and the 5 other edited test files ===
- Read the diff: `timeout -k 5 30 git -C /home/me/Documents/projects/teleframe show 442be577 -- tests/Support/FakeStoreApi.php tests/Store/ColdCopyConfigWiringTest.php tests/Store/ColdCopyPublishDeleteTest.php tests/Store/StoreServiceReclaimTest.php tests/Store/StoreServiceReferenceTest.php tests/Store/TelegramStoreChannelReferenceTest.php`
- Claim: FakeStoreApi was made tolerant BOTH ways (accepting old AND new key shape) rather than switched to the new shape. Verify by reading the resulting file — does it accept both `total_parts` AND `file_total_parts`, and both `document`+`force_file` AND `id`+value? Give file:line.
- Does that tolerance WEAKEN any other test's assertions? i.e. is there now a test that silently passes because the fake accepts anything, where it previously caught a mismatch? Look at how the fake resolves params (array_key_exists vs isset vs ?? with a default) and judge whether a missing key now falls through to a default instead of failing.
- For EACH of the 5 other edited test files: do the edits just FOLLOW the key rename (mechanical), or does any of them WEAKEN an assertion — e.g. a test relaxed to stop asserting the key at all, an assertion loosened from === to a loose compare, a removed assertion, or an expectation replaced with something trivially true? Name each change with file:line and classify it as MECHANICAL or WEAKENED.

=== C. The remaining limit, and whether an operator would read it ===
- Claim: "`MediaReference::fromIndexRow` accepts any `media_type` from the DB and `tf_store_media.media_type` is a free-form `string(32)`, so a `photo` row would publish as `inputMediaDocument` and be rejected. Nothing writes `photo` today, so it is a latent trap."
- Read `MediaReference` (find it, likely `src/Teleframe/Store/`) and `fromIndexRow`. Does it really accept ANY media_type with no validation/whitelist? file:line.
- Find the migration defining `tf_store_media.media_type` — is it really a free-form `string(32)` with no enum/check constraint? file:line. (migrations are under `src/Laravel/Migrations/` or `src/Schema/Generated/`)
- Verify "nothing writes `photo` today": grep the whole `src/` for writes of the literal `photo` into media_type.
- THEN: is this limit stated where an OPERATOR would read it — a docblock on the class or method, a CHANGELOG entry, or a file under `docs/`? Check whether the repo has a CHANGELOG at all (`ls` the repo root and `docs/`). Grep docs/ and CHANGELOG for `media_type`, `fromIndexRow`, and the photo trap. State plainly whether the limit is ONLY in the git commit message (unreachable to an operator) or is documented in the repo.

REPORT BACK: terse bullets, real file:line for EVERY claim, organised as A / B / C. State plainly where a claim does not hold and what must change (name the fix) with severity LOW/MEDIUM/HIGH. Do not manufacture findings; do not soften real ones. End with `CHECKS SKIPPED:` for anything unverifiable and why.

I'll start by orienting on the commit and the graph, then fan out.
