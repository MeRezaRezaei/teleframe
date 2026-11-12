You are lane `v11a-limits`, a READ-ONLY measurement scout for an audit in the repo /home/me/Documents/projects/teleframe (a PHP/Laravel MTProto package). Do NOT edit any file. Do NOT run the full test suite. Do NOT run git add/commit/push. Every command must be wrapped: `timeout -k 5 <secs> <cmd>`.

GOAL: measure, against HEAD, exactly how the Teleframe notification core handles Telegram's LIMITS. This is one area of a larger audit; return evidence only, do not score the whole thing.

REQUIREMENTS BEING MEASURED (operator's own words, verbatim 2026-09-24):
- "its constraints must have been managed since telegram has limits for message length and files"
- "for this section you must do an enhanced check on what one can send or cannot also if they have premium or not since if they have premium the limit will be lost"

FILES TO READ (all under src/Teleframe/Notify/): CapabilityTable.php, CapabilityCheck.php, RateLimitPolicy.php, PremiumStatus.php, PremiumProbe.php, MessageSegmenter.php, NotifyService.php (only the parts that call capability check / segmenter / premium), MtProtoDocumentUploader.php, AttachmentFile.php.
Also read src/Laravel/NotifyServiceProvider.php for how the capability check and premium probe are built.

MEASURE AND ANSWER, each with a `file:line` citation or a pasted command output:
1. CAPABILITY TABLE FACTS: list every feature row in CapabilityTable with base value, unit, premium multiplier. Then state, as a measured fact, whether each base value matches the real Telegram limit (text 4096 chars, caption 1024, media album 10, bot file upload 50 MB, MTProto file 2000 MB / premium 4000 MB, send rate ~30 msg/s global & 1 msg/s per chat, flood waits). Flag any row whose value contradicts real Telegram behaviour. Cite Telegram's actual limit in your note so a reader can judge.
2. ENFORCEMENT: prove with file:line which of these are ENFORCED on every send vs merely computed/available: text length, caption length, file size, send_rate, per_chat_rate, topic_budget (per-topic throttle), media album count. For each: is over-limit a LOUD exception, a split, an advisory warning, or silently dropped? Quote the branch.
3. SEGMENTING: does MessageSegmenter actually split a too-long message into multiple sendable pieces? What is the split algorithm and the budget? What happens when the body is too long to fit inline (config `inline_budget`, default 800)? Does the remainder become a file? Cite lines.
4. PREMIUM: is the live premium probe (PremiumProbe + users.getFullUser) reachable in a shipped install — which container key does the host bind, and does anything in src/ bind it by default? If the probe fails, what governs? Does a premium result actually RAISE the caps (cite the code path where premiumMultiplier is applied), or is premium only recorded?
5. FILE SIZE: what happens when a file exceeds the computed max? Loud, or silently dropped/truncated? Is there any chunking of a large file, or is oversize a rejection? Cite.
6. ANY DEFECT you can prove by reading (a computed cap nothing consults, a config key nothing reads, a silent drop, an off-by-one in a limit). For each: file:line, why it is a defect, and how you would demonstrate it.

RULES: do not trust comments — verify against the executing code path. If a doc comment claims enforcement, confirm the branch exists. Do not guess Telegram limits you are not sure of: say "unverified against real Telegram" instead. Keep it evidence-dense.

RETURN FORMAT (markdown):
## Limits audit — <area>
### Findings
numbered; each: claim → VERDICT (HOLDS / REFUTED / PARTIAL / UNPROVEN) → evidence `file:line` or pasted command → one-line why.
### Frictions found (defects with names)
### Commands run (exact, with output)

I'll start by setting the goal, then read the files.

Now fixing the probe script (correct helper names) and re-running.

This delegated task was interrupted before completion and is now being resumed. Re-read the original task from the earlier messages in this session, assess what has already been done (partial work may exist on disk), continue from where it stopped, and finish the ORIGINAL task. Do not take on any new work beyond that original scope.
Context on why the run was interrupted / resumed: Parent session HTTP 400 canceled the child mid-run; the limits-audit measurement must be finished for the v11-audit evidence file.

Resuming. Remaining measurements: file-oversize path, PendingNotify attachment handling, RateLimitPolicy honoured/deferred branches, and the sendDocument caption path.
