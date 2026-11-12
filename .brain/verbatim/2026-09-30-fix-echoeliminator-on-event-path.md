You are an L1 goal-agent. You own ONE goal end to end: make the echo eliminator actually able to fire on the event path. Repo root: /home/me/Documents/projects/teleframe (PHP, Telegram MTProto + Laravel package). You cannot see any other conversation; everything you need is below.

*** HEARTBEAT — DO THIS FIRST, IT IS NOT OPTIONAL ***
Your lane id is: 39e-echo-eliminator
As your very first action, and then roughly every 30-60 seconds for the rest of your run:
    timeout -k 5 10 /tmp/tf-lane/liveness.sh beat 39e-echo-eliminator
A parent polls that file to decide whether you are alive. Silent ~15 minutes and the parent cancels you and discards your work. One cheap command; skipping it loses everything you produce.

CHILD LEVEL: L1. You own this goal and nothing else. Do NOT widen, do NOT re-plan. You MAY spawn AT MOST ONE narrow subagent; keep nesting shallow.

THE DEFECT — verified by an audit agent that executed the real classes:
`EchoEliminator` is STRUCTURALLY INERT on the event path. The pipeline's only route-level loop-prevention guard cannot fire where the loop actually starts.

- `src/Teleframe/Handler/Middleware/EchoEliminator.php:40-43` reads its evidence **only from the frame array**: `$randomId = (string) ($update->array['random_id'] ?? '')` and the same for `msg_id`.
- But `Update::fromMirror()` (`src/Teleframe/Handler/Update.php:111-130`) builds the event array as a minimal identity row — `['_'=>constructor]`, or `[]` — and never copies `random_id`/`msg_id`. Those live on the mirrored model's CHILD columns, not on the array.
- So on the event path both ids are `''`, `lookup()` returns null at `:78-80`, and the eliminator falls straight through to `$next($update)` at `:46` — unconditionally, on every event frame.
- **Executed proof:** the SAME self-send, arriving by two intake routes — bus echo: `fired=0` (eliminated, correct); event row: `fired=1` (NOT eliminated, the guard never ran).
- **Why it matters:** the event path is the SHIPPED DEFAULT intake (`src/Laravel/Providers/TeleframeServiceProvider.php:965` registers `UpdateStoredHandler`). Ingest-side `SelfOriginatedClassifier` catches own sends via the `out` flag and defaults them to `store_only` — but that is exactly where its documented escape hatch lives (`src/Teleframe/Ingest/SelfOriginatedClassifier.php:66-70`, "since some times we need to act on something special"): a peer explicitly ruled `act_on` lets an own send through AS AN INPUT, and then the one route-level loop guard is blind to it. The failure is a feedback loop into the same handlers — the operator's stated nightmare ("we get into a loop until flood wait").
- **The asymmetry is the point:** `ReplayDedup.php:38-53` and `UpdateDispatcher.php` BOTH carry an explicit, reasoned, dated comment explaining their event-path skip. `EchoEliminator` carries NONE — its guard is skipped on one path by ACCIDENT, not by decision, and the reason is nowhere written down. That is the third instance of this exact shape found in one audit, which is why it is worth fixing rather than just documenting.

FILE YOU OWN: src/Teleframe/Handler/Middleware/EchoEliminator.php (+ its docblock).
SECOND FILE, ONLY IF YOUR FIX REQUIRES IT: src/Teleframe/Handler/Update.php — the audit agent's suggestion is that `Update::fromMirror()` should copy the two ids into the identity row, which keeps the substrate's single identity contract intact and is the smaller, more honest fix. **Decide between these two approaches on evidence, implement ONE, and justify it:**
 (A) `Update::fromMirror` copies `random_id` / `msg_id` into the event array, so the existing eliminator works unchanged; or
 (B) `EchoEliminator` falls back to the mirrored model's child columns when the array carries no ids.
Consider: does (A) change `updateId()` for event frames, and does anything else consume that array (check `HandlerMatcher`, `HandlerRegistry`, `ReplayDedup`, and any subscription that reads `$update->array`)? Does (B) reach the columns without a DB round trip on the hot path? Read the code and decide; a wrong choice here re-arms a mass-drop or adds a query per dispatch.
NEW TEST YOU OWN: a new file under tests/Handler/ (e.g. EchoEliminatorEventPathTest.php).
DO NOT touch: UpdateDispatcher.php, InMemoryCache.php, ReplayDedup.php, Pipeline.php, src/Teleframe/Ingest/**, src/Laravel/**, or src/Laravel/Store/** — all owned or committed elsewhere this cycle. If you conclude a file outside your set must change, SAY SO in your report rather than editing it.
ALSO, whichever way you go: **write down the event-path behaviour in the class docblock either way.** If you cannot make it fire, the blind spot must be named in the file rather than left silent — a documented limitation is acceptable, a silent no-op is not.

THE GATE (falsifiable):
 1. Record a send through the existing registry path the class already uses (read it — `Teleframe::send()` and the app runtime are the writers today); dispatch the BUS frame for that send and assert the handler is NOT called. This is the regression half and should already pass.
 2. Dispatch `Update::fromMirror(...)` for the SAME stored row and assert the handler is NOT called. **This is red today** — it is the defect. Prove it red before your fix.
 3. A genuinely NON-echo event frame (a different random_id / msg_id, or no ids at all) must still reach the handler — prove the fix does not over-eliminate. Over-elimination is as bad as the defect.
 4. PROVE falsifiability: revert your hunk, show the suite red, re-apply, show green.

HARD RULES (non-negotiable):
- EVERY command carries a real timeout: `timeout -k 5 <seconds>` sized to the real duration (grep 30, php snippet 60, one test file 200, a directory suite 300). Exit 124 is a NAMED failure you report, never a silent retry loop.
- DO NOT run `composer verify`, the full suite, or any long gate — that belongs to GitLab CI. Bounded targeted runs only: your test file, then tests/Handler/ as a regression check.
- Zero regex in src/ outside src/Laravel, src/Schema, src/Bot — src/Teleframe is STRICTLY zero-regex. `grep -n preg_` must stay clean.
- DO NOT commit, do not push, do not run git add -A, git checkout, git stash or git clean. Stage nothing.
- Never touch .env or a real Telegram session string.
- Never ask a question — find and print the answer. Scratch files only under /tmp.

DELIVERABLE, in full: (a) which approach you chose and the measured reasoning behind it, plus the alternatives you rejected and why, (b) the change with file:line, (c) each gate item with its red-then-green proof, (d) the exact commands and exit codes including the regression run, (e) every honest limit.
