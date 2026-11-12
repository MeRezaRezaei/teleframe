Fix defects in the App framework at /home/me/Documents/projects/teleframe.

Files you own — do not touch other areas:
- src/Teleframe/App/ and src/Teleframe/Daemon/ (only hot reload reseating logic)
- tests under tests/App/ and tests/Daemon/

Shared worktree. Never git add -A, commit, or checkout. Use /tmp for scratch.

Defects:

1. Every recurring scheduled app call fails every tick while status reports green. AppCallSpec emits app/call as siblings of args; only args is read by the publisher and encoded as workflow input; the workflow reads app/call and the activity throws when both empty. Fix by ensuring app/call reach the encoded workflow input.

2. Workflow catalog reports served for any well-formed type even when the worker was not started with those app/call flags. Make the disclosure state the requirement explicitly.

3. Duplicate call name inside one app overwrites silently. Add uniqueness check in AppDefinition.

4. Two apps with same trigger at same priority: second handler is never reached (first-match wins). Detect and report in AppResponder.

5. Hot reload: changing an account config (e.g. rotated session) does not reseat the worker; planReseat only handles absent/removed. Fix to reseat changed configs.

6. TelegramApp doc example passes accountId where peer is expected. Fix docblock.

Rules: No preg_* in src/Teleframe or src/Core. Each fix needs a test that fails if reverted. Bound commands with timeout. Gates: php -l, phpstan level 5, phpunit on touched tests, standalone-smoke.

I'll start by exploring the codebase structure to understand what I'm working with.

Significant residue exists from a prior wave. Let me establish exactly what state the work is in before deciding anything.

Residue from a prior wave is present. Let me determine what actually passes and fails right now before deciding anything.

Defects 2–6 appear already fixed with tests. Defect 1 has a test that errors. Let me investigate.

The failure is in the test's own SDK decode helper, not in production code. Let me check the SDK API.

The test's own decode helper omits the required converter. Let me verify the production fix is correct before touching the test.

Defect 1's production fix is correct; the test's decode helper omits the required converter. Let me fix that and inspect defect 5's state.

Important: the real decoder returns `stdClass`. I need to check what the workflow actually receives before "fixing" the test to force an array.

The workflow declares `run(array $payload)`. Let me verify whether the SDK converts stdClass → array before invoking it — this determines the correct test helper.
