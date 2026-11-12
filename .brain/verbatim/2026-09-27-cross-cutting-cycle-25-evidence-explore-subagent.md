You are doing READ-ONLY evidence verification in the PHP repo /home/me/Documents/projects/teleframe (branch main, worktree is shared — do NOT modify ANY file, do NOT run git write commands, do NOT commit).

GOAL: verify the CROSS-CUTTING claims made by a batch of recent commits, so a goals-index rewrite can record them honestly. I need file:line evidence for each, plus a judgement on whether the fix is real or cosmetic.

For EACH of the following, read the commit (`git show --stat <sha>`, then the diff where needed) and the production code it touches, and report: what the defect WAS, whether the fix is REAL (production code) or COSMETIC (a test assertion, a comment, a doc), the file:line of the fix, and whether a test now guards it:

1. `729452d1` "Temporal client" (plus its test fixes `ee21e334`, `97413884`).
2. `164883cb`, `d8afe6cd`, `d9c06226` — credential-guard coverage. What cases were added to `php bin/scan-credentials.php`? SPECIFICALLY: what is the guard's PARTIAL-CLONE count and is it a LOWER BOUND? Find the code and quote the comment or logic that admits the truncation. This limit must be recorded in the rewrite.
3. `bf5db48c` "dead config + 355 unregistered tests" and `ab1961bc` "config wiring". What was the dead key? What were the 355 unregistered tests — were they tests that existed but were never in a suite? Is there now a registry (`tests/Config/ConfigKeyRegistry.php`)? Are all tests registered now? Is the registration enforced by a test that would fail if a test were dropped?
4. `237198e9` "notify user-scope sender + rate limits". Is the rate limiter real and wired?
5. `f5628079` "cold copy" — what did it do for the cold-copy posture?
6. `dc5424d9`, `7312eda7`, `8e6d1379` "docs corrections". What did the docs get wrong, and were the docs or the CODE wrong? If the CODE was wrong and the docs were right, that is a different finding — say which.
7. `8e6b8c9e` "the three schedule seams now ARM". Which three seams, and what does "armed" mean concretely? file:line.
8. `eb623778` "reclaim's five fail-opens (four closed, TOCTOU narrowed)". Enumerate the five fail-opens, say which four are closed, and state EXACTLY what the residual TOCTOU is and where it lives (file:line). Is it narrowed or closed? Quote the code.
9. `cab000e9` "backup `file_total_parts` wire bug — every backup over 10 MB threw, on a key the schema does not declare". Confirm the mechanism: why did it throw, why does the schema not declare the key, and what does the wire encoder do with an undeclared key (silently drop it?). file:line. This supports a Cycle-25 rule about silent wire defects — I need the precise mechanism.
10. `442be577` "two store-channel wire bugs". Name both bugs, loud or silent, and the fix locations.
11. `d88e970c` "SILENT forum-topic misdelivery". Confirm it was silent (messages landed in General instead of the topic) and give the fix file:line.
12. `c536d77b` "a worker tick now reaches the real service method the command reaches". Prove the before/after: what did the tick reach before, what does it reach now, file:line.
13. `5509458c` "amqp tests".

ALSO: read `docs/verbatim-goals.md` lines 1332-1460 (the Version One section) and the last three cycle sections (Cycle 22, 23, 24, roughly lines 1530-1814) so you know what is ALREADY recorded and must not be duplicated. Report in one paragraph what those sections already claim.

HARD RULES: do not edit files. Every bash command wrapped in `timeout -k 5 <secs>`. Never run the full `vendor/bin/phpunit` or `composer verify`. Short focused suites only.

RETURN: a compact numbered report, one block per commit, each with REAL/COSMETIC + file:line + guarded-by-test yes/no. Then the Cycle-22/23/24 summary paragraph. No file edits.

I'll verify each claim against the actual code. Let me start with parallel investigation of the commit history and key files.

Let me gather commit stats in parallel across all the commits in question.

`8e6d1379` doesn't exist in history — let me resolve that, and dispatch parallel evidence-gathering while I read the docs myself.

Two subagents hit capacity — re-dispatching at full width (never narrowing the wave) while I read the goals doc myself.

Schema error on the retry — re-dispatching with `subagent_type` while I continue reading the cycles.
