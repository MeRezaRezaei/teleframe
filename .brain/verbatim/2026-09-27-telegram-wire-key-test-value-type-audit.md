READ-ONLY verification. Repo: /home/me/Documents/projects/teleframe, branch main. Report findings; change NOTHING.

HARD CONTRACTS (absolute, inherited):
1. Do NOT modify, create, or delete ANY file. No git write commands. `git show`, `git diff`, `git log`, grep, and file reads are fine.
2. Do NOT run the full `vendor/bin/phpunit` or `composer verify` — another agent is working in this tree.
3. Wrap EVERY command in a real timeout: `timeout -k 5 <secs> <cmd>`. Exit 124 is a reportable failure.
4. Never ask a question you can answer by reading code. Decide and state your reasoning.
5. You may spawn your own parallel subagents (depth <= 5); they inherit this contract verbatim.
Do NOT write any report file — return findings as your final message text only.

YOUR SLICE: the TEST SUITE. Commit 442be577 added `tests/Store/TelegramStoreChannelWireKeyTest.php` (696 new lines, 9 tests). Its claim: "the value-type half is its own falsification test: the suite proves a rename-only fix would have passed" and "The evidence file encodes BEFORE it audits... every assertion round-trips through real TLEncoder/TLDecoder. Nothing is a literal against a literal."

CRITICAL QUESTION TO ANSWER PLAINLY: does the new test actually DISTINGUISH THE VALUE TYPE (`inputDocument` vs `inputDocumentFileLocation`), or does it only check key STRINGS?

METHOD
- Read the whole file: /home/me/Documents/projects/teleframe/tests/Store/TelegramStoreChannelWireKeyTest.php (696 lines — read all of it).
- Also read the helpers it leans on: the real encoder/decoder (`src/Core/MTProto/TL/TLEncoder.php`, `TLDecoder.php`), the registry (`src/Core/MTProto/TL/TLRegistry.php`), and any fake/test-double HTTP or API seam the test uses (search `tests/Support/` for a fake api/http client the test drives, e.g. FakeStoreApi.php or similar).

WHAT TO DETERMINE (with real file:line for each)
1. For each of the 9 tests, what exactly does it assert? Is it:
   (a) an assertion about a KEY STRING only (e.g. `assertArrayHasKey('id', $body)`), or
   (b) an assertion about the VALUE TYPE / decoded constructor (e.g. it encodes through the real TLEncoder, decodes back, and checks the constructor id and/or the concrete type constructor of the nested field)?
2. THE DECISIVE TEST: could this suite have FAILED if the fix were rename-only — i.e. the code sent key `id` correctly but still passed an `inputDocumentFileLocation` where `inputDocument` is required? Trace the exact assertion path and answer yes/no with file:line. If NO, say so plainly: the suite would NOT have caught the value-type bug, and the commit's claim is false.
   Note the commit's own reasoning: "the encoder dispatches on `_` and does not type-check a bare union" — i.e. `InputDocument` is a union interface, so an `inputDocumentFileLocation` value under a correctly-named `id` key may encode cleanly and only be rejected by the SERVER. Check whether `TLEncoder` actually type-checks constructor arguments against the declared field type (read the encoder). If it does not, then a rename-only fix encodes cleanly — so what, if anything, in the test distinguishes the value?
3. Structure judgement: is the file genuinely "encode BEFORE you audit" (drive the production code path, let the real encoder throw, then assert), or is it literal-vs-literal (assert a string against another string the test itself wrote — which only proves the test agrees with itself)? Count and name examples of each.
4. Does the test read expectations from `TLRegistry` at runtime, and does it cross-check the registry against a `api.tl` line the test parses itself? Verify with file:line — and check whether the cross-check would actually FAIL if a declaration drifted (or whether it is a tautology).
5. Are the falsification claims credible? The commit says `total_parts` -> 1 error + 2 failures with the real throw; `document`/`force_file` -> 1 error + 1 failure. If cheap and safe, you MAY run ONLY that one test file behind a timeout (`timeout -k 5 120 vendor/bin/phpunit tests/Store/TelegramStoreChannelWireKeyTest.php`) — note the working tree is currently dirty only in `AGENTS.md` and `tests/Standalone/PlainPhpLoadTest.php`, so this path is clean of other agents' edits; say explicitly whether you ran it and what it printed. Do NOT run any other test file or the full suite.
6. Sanity: any test in the file that is tautological, self-confirming, or that would pass even with the bug reintroduced? Name it with file:line.

REPORT BACK: terse bullets, real file:line for EVERY claim. Start with a one-line verdict on the critical question (does the suite distinguish value type: YES/NO/PARTLY). State plainly where the commit's claim does not hold. Do not manufacture findings; do not soften real ones. End with `CHECKS SKIPPED:` for anything unverifiable and why.
