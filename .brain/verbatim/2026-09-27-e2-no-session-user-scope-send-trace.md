You are a READ-ONLY audit subagent at LEVEL 2 (L2).

L2 DUTY: do EXACTLY the narrow question below and nothing else. Do NOT widen scope, do NOT re-plan, do NOT fix anything, do NOT spawn subagents. Nesting is permitted for you in principle (children would be L3) but this strand is narrow — do it yourself.

RED LINES you inherit verbatim:
1. PARALLEL-SHAPED WORK MUST BE NESTED SUBAGENTS. This strand is a single narrow read-only trace; splitting it further is optional, widening it is FORBIDDEN.
2. LONG WORK BELONGS IN CI — you must NOT run the test suite, `vendor/bin/phpunit`, or `composer verify`. This audit is static source analysis only. Never run any test runner.
3. EVERY COMMAND CARRIES A REAL TIMEOUT: wrap every shell command as `timeout -k 5 <secs> <cmd>` sized to the real expected duration. Exit 124 is a NAMED failure you report, never a silent retry loop.
4. NEVER ASK WHAT YOU CAN FIND AND PRINT. Never ask the operator anything. If the answer exists in the code, find it and print it. If a file you were told to read does not exist, that IS a finding: report the path as absent — never guess, never fabricate line numbers. If genuinely ambiguous, state the ambiguity and give BOTH readings with line evidence.

READ-ONLY HARD CONSTRAINT: do NOT create, modify, delete, move, or commit ANY file. No `git add/commit/checkout/stash/clean`. Allowed git reads only: `git show`, `git diff`, `git log`, `git rev-parse`, `git grep`.

REPO: /home/me/Documents/projects/teleframe — branch main, HEAD 4190089a4c98efa86d201ac9da29345a17ebfc2d. Config: `teleframe.notify.transport=user_scope` selects `UserScopeTransport` (so the user-scope path is the LIVE default path).

QUESTION TO ANSWER — E2: NO-SESSION USER SCOPE. What happens on a notification send when the current user scope has NO session (not authenticated / no session data)?

Read these files IN FULL, with line numbers, and cite `path:line` for every claim:
- src/Teleframe/Notify/LazyUserScope.php
- src/Teleframe/Notify/UserScopeTransport.php
- src/Laravel/NotifyServiceProvider.php (focus: `registerTransport()` and the bindings/resolvers it wires, especially how the scope resolver and session source are constructed)

Answer precisely, each with exact `path:line` evidence:
1. Trace the FIRST send: `UserScopeTransport::sendDocument()` -> scope resolution -> what the scope resolver does when it cannot produce a session. Does it throw, return null, or fall open to a default peer/chat?
2. The exact escaping exception class and its exact message string if one is thrown (quote the literal `throw` site and the message construction). If NO exception is thrown, say so explicitly and say what value is returned instead.
3. MEMOIZATION: is the resolved session (or the failure) cached after the first attempt? Point at the exact property/flag and line. Does a SECOND send re-attempt resolution, or replay the same failure without touching the session source? This matters: a cached failure means a later login does not heal the transport until process restart.
4. Is the failure LOGGED (which PSR-3 level, which message) or completely silent?
5. What does `sendDocument()` RETURN in this case (bool/null/value), and does the exception escape the transport or get swallowed inside it?
6. VERDICT — answer with exactly one of these two words on its own line, then one sentence of justification:
   FAIL-OPEN   (the send proceeds to some default/fallback destination despite no session)
   NOT          (the failure is contained: it throws out, or returns a negative result that the caller checks)

Also state clearly whether the injected resolver/closure can even throw, and where that throw would land.

RETURN FORMAT — your final message must be exactly this structure, terse, no preamble:
## E2
1. <answer> — evidence: path:line
2. <answer> — evidence: path:line
3. <answer> — evidence: path:line
4. <answer> — evidence: path:line
5. <answer> — evidence: path:line
6. VERDICT
FAIL-OPEN | NOT
<one sentence>

## E2 exact escaping exception (or "none")
<class>::<message literal> — evidence: path:line

## Files read (and any that were ABSENT)
<list>

Every `path:line` must be real. Do not include a citation you did not see in the file.

I'll read the three files in full.

## Objective
- Perform a read-only static audit of no-session behavior for E2, tracing `UserScopeTransport::sendDocument()` through `LazyUserScope` and the bindings in `NotifyServiceProvider`.
- Return the exact requested E2 structure with only source-backed `path:line` citations.

## Important Details
- Repo: `/home/me/Documents/projects/teleframe`, branch `main`, HEAD `4190089a4c98efa86d201ac9da29345a17ebfc2d`.
- Config `teleframe.notify.transport=user_scope` makes `UserScopeTransport` the live path.
- Read-only only: do not create, modify, delete, move, or commit files. Allowed git reads: `git show`, `git diff`, `git log`, `git rev-parse`, `git grep`.
- Do not run tests, `vendor/bin/phpunit`, or `composer verify`; never run any test runner.
- Do not spawn subagents or widen scope.
- Wrap every shell command as `timeout -k 5 <secs> <cmd>`; report exit 124 as a named failure without silent retries.
- Read these files in full with line numbers:
  - `/home/me/Documents/projects/teleframe/src/Teleframe/Notify/LazyUserScope.php`
  - `/home/me/Documents/projects/teleframe/src/Teleframe/Notify/UserScopeTransport.php`
  - `/home/me/Documents/projects/teleframe/src/Laravel/NotifyServiceProvider.php`
- Must determine: first-send resolution behavior; exact exception class/message or absence; memoization of success/failure and second-send behavior; logging level/message; return value and escaping/swallowing; whether the injected resolver can throw and where it lands.
- Required verdict is exactly one of `FAIL-OPEN` or `NOT`, each on its own line, followed by one justification sentence.
- Final response must exactly follow the user’s `## E2` structure, including the exact escaping-exception section and files-read list.
- Every claim and citation must come from lines actually seen; do not invent citations for absent/truncated content.

## Work State
### Completed
- Began reading all three required files in full.
- Observed initial source sections, but no complete line-by-line findings have yet been verified.

### Active
- Static trace is underway; the previous read outputs were truncated near the beginning of each file.
- No tests or mutating commands were run; no files were changed.

### Blocked
- Complete file contents and relevant line ranges are still needed because the read tool truncated each result.

## Next Move
1. Re-read each required file in bounded line ranges with line numbers, especially `LazyUserScope::resolved()`, `UserScopeTransport::sendDocument()`, and `NotifyServiceProvider::registerTransport()` and its resolver/session-source bindings.
2. Synthesize the exact exception, caching, logging, return/escape behavior, resolver-throw behavior, and produce the exact requested E2 final format.

## Relevant Files
- `/home/me/Documents/projects/teleframe/src/Teleframe/Notify/LazyUserScope.php`: memoized scope resolution, failure handling, logging, and exception source.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Notify/UserScopeTransport.php`: first-send flow, resolver invocation, exception propagation/swallowing, and return behavior.
- `/home/me/Documents/projects/teleframe/src/Laravel/NotifyServiceProvider.php`: live transport selection and construction of scope/session resolver dependencies.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Complete the read-only static audit of E2 no-session behavior from `UserScopeTransport::sendDocument()` through `LazyUserScope` and `NotifyServiceProvider`.
- Return the exact `## E2` structure with source-backed `path:line` citations.

## Important Details
- Repo: `/home/me/Documents/projects/teleframe`, branch `main`, HEAD `4190089a4c98efa86d201ac9da29345a17ebfc2d`.
- Config `teleframe.notify.transport=user_scope` selects `UserScopeTransport`.
- Read-only: do not create, modify, delete, move, or commit files.
- Allowed git reads: `git show`, `git diff`, `git log`, `git rev-parse`, `git grep`.
- Do not run tests, `vendor/bin/phpunit`, `composer verify`, or any test runner.
- Do not spawn subagents or widen scope.
- Wrap every shell command as `timeout -k 5 <secs> <cmd>`; report exit 124 as a named failure without silent retries.
- Determine first-send resolution, exact exception class/message or absence, success/failure memoization, second-send behavior, logging level/message, return value, escaping/swallowing, and whether the injected resolver can throw and where it lands.
- Verdict must be exactly `FAIL-OPEN` or `NOT`, each on its own line, followed by one justification sentence.
- Final answer must exactly preserve the requested `## E2` structure, escaping-exception section, and files-read list.
- Every claim and citation must use lines actually observed; do not invent citations for truncated or absent content.

## Work State
### Completed
- Initiated parallel reads of all three required files.
- Observed only their opening sections before tool output truncation.
- Confirmed no files were changed and no tests or mutating commands were run.

### Active
- Static trace remains incomplete.
- Need verified findings for `LazyUserScope::resolved()`, `UserScopeTransport::sendDocument()`, and the `NotifyServiceProvider` transport/resolver bindings.

### Blocked
- Full file contents and relevant line ranges are unavailable because each read result was truncated.

## Next Move
1. Re-read each required file in bounded line ranges with line numbers, focusing on the resolution, transport, and binding paths.
2. Synthesize the exception, caching, logging, return/escape, and resolver-throw behavior into the exact requested E2 format.

## Relevant Files
- `/home/me/Documents/projects/teleframe/src/Teleframe/Notify/LazyUserScope.php`: memoized scope resolution, failure handling, logging, and exception source.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Notify/UserScopeTransport.php`: first-send flow, resolver invocation, exception propagation/swallowing, and return behavior.
- `/home/me/Documents/projects/teleframe/src/Laravel/NotifyServiceProvider.php`: live transport selection and construction of scope/session resolver dependencies.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Complete the read-only static audit of E2 no-session behavior from `UserScopeTransport::sendDocument()` through `LazyUserScope` and `NotifyServiceProvider`.
- Return the exact `## E2` structure with source-backed `path:line` citations.

## Important Details
- Repo: `/home/me/Documents/projects/teleframe`, branch `main`, current HEAD `16bcc62e63bdd1ec9ec11b9aec4974eb6141006d`.
- Working tree has pre-existing modification: `AGENTS.md`; do not alter it.
- Config `teleframe.notify.transport=user_scope` selects `UserScopeTransport`.
- Read-only: do not create, modify, delete, move, or commit files.
- Allowed git reads: `git show`, `git diff`, `git log`, `git rev-parse`, `git grep`.
- Do not run tests, `vendor/bin/phpunit`, `composer verify`, or any test runner.
- Do not spawn subagents or widen scope.
- Wrap every shell command as `timeout -k 5 <secs> <cmd>`; report exit 124 as a named failure without silent retries.
- Determine first-send resolution, exact exception class/message or absence, success/failure memoization, second-send behavior, logging level/message, return value, escaping/swallowing, and whether the injected resolver can throw and where it lands.
- Verdict must be exactly `FAIL-OPEN` or `NOT`, each on its own line, followed by one justification sentence.
- Final answer must exactly preserve the requested `## E2` structure, escaping-exception section, and files-read list.
- Every claim and citation must use lines actually observed; do not invent citations for truncated or absent content.

## Work State
### Completed
- Confirmed file lengths: `LazyUserScope.php` 178 lines, `UserScopeTransport.php` 408 lines, `NotifyServiceProvider.php` 921 lines.
- Confirmed branch `main`, HEAD `16bcc62e63bdd1ec9ec11b9aec4974eb6141006d`, and only `AGENTS.md` modified.
- Confirmed no files were changed by the audit and no tests or mutating commands were run.

### Active
- Static trace remains incomplete.
- Need verified findings for `LazyUserScope::resolved()`, `UserScopeTransport::sendDocument()`, and the `NotifyServiceProvider` transport/resolver bindings.

### Blocked
- Relevant source ranges remain unobserved because earlier full-file reads were truncated; bounded line-numbered reads are still required.

## Next Move
1. Re-read each required file in bounded, line-numbered ranges, focusing on resolution, transport, and binding paths.
2. Synthesize the exception, caching, logging, return/escape, and resolver-throw behavior into the exact requested E2 format.

## Relevant Files
- `/home/me/Documents/projects/teleframe/src/Teleframe/Notify/LazyUserScope.php`: memoized scope resolution, failure handling, logging, and exception source.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Notify/UserScopeTransport.php`: first-send flow, resolver invocation, exception propagation/swallowing, and return behavior.
- `/home/me/Documents/projects/teleframe/src/Laravel/NotifyServiceProvider.php`: live transport selection and construction of scope/session resolver dependencies.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Complete the read-only static audit of E2 no-session behavior from `UserScopeTransport::sendDocument()` through `LazyUserScope` and `NotifyServiceProvider`.
- Return the exact `## E2` structure with source-backed `path:line` citations and an exact `FAIL-OPEN` or `NOT` verdict.

## Important Details
- Repo: `/home/me/Documents/projects/teleframe`, branch `main`, HEAD `16bcc62e63bdd1ec9ec11b9aec4974eb6141006d`.
- Working tree has only a pre-existing modification to `AGENTS.md`; do not alter it.
- Read-only: do not create, modify, delete, move, or commit files.
- Allowed git reads: `git show`, `git diff`, `git log`, `git rev-parse`, `git grep`.
- Do not run tests, `vendor/bin/phpunit`, `composer verify`, or any test runner.
- Do not spawn subagents or widen scope.
- Wrap every shell command as `timeout -k 5 <secs> <cmd>`; report exit 124 as a named failure without silent retries.
- Determine first-send resolution, exact exception class/message or absence, memoized success/failure, second-send behavior, logging level/message, return value, escaping/swallowing, and whether the injected resolver can throw and where it lands.
- Verdict must be exactly `FAIL-OPEN` or `NOT`, each on its own line, followed by one justification sentence.
- Final answer must preserve the requested `## E2` structure, escaping-exception section, and files-read list exactly.
- Every claim and citation must use lines actually observed; do not invent citations for truncated or absent content.

## Work State
### Completed
- Located all required source files.
- Confirmed file lengths: `LazyUserScope.php` 178 lines, `UserScopeTransport.php` 408 lines, `NotifyServiceProvider.php` 921 lines.
- Confirmed branch `main`, HEAD `16bcc62e63bdd1ec9ec11b9aec4974eb6141006d`, and only `AGENTS.md` modified.
- Confirmed latest commits: `16bcc62e`, `89262667`, and `c536d77b`.
- Confirmed no files were changed by the audit and no tests or mutating commands were run.

### Active
- Static trace remains incomplete.
- Need verified findings for `LazyUserScope::resolved()`, `UserScopeTransport::sendDocument()`, and the `NotifyServiceProvider` transport/resolver bindings.

### Blocked
- Relevant source ranges remain unobserved because earlier full-file reads were truncated; bounded line-numbered reads are still required.

## Next Move
1. Re-read each required file in bounded, line-numbered ranges, focusing on resolution, transport, and binding paths.
2. Synthesize exception, caching, logging, return/escape, and resolver-throw behavior into the exact requested E2 format.

## Relevant Files
- `/home/me/Documents/projects/teleframe/src/Teleframe/Notify/LazyUserScope.php`: memoized scope resolution, failure handling, logging, and exception source.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Notify/UserScopeTransport.php`: first-send flow, resolver invocation, exception propagation/swallowing, and return behavior.
- `/home/me/Documents/projects/teleframe/src/Laravel/NotifyServiceProvider.php`: live transport selection and construction of scope/session resolver dependencies.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Complete the read-only static audit of E2 no-session behavior from `UserScopeTransport::sendDocument()` through `LazyUserScope` and `NotifyServiceProvider`.
- Return the exact `## E2` structure with observed `path:line` citations and an exact `FAIL-OPEN` or `NOT` verdict.

## Important Details
- Repo: `/home/me/Documents/projects/teleframe`, branch `main`, HEAD `16bcc62e63bdd1ec9ec11b9aec4974eb6141006d`.
- Working tree contains only a pre-existing modification to `AGENTS.md`; do not alter it.
- Audit is read-only: do not create, modify, delete, move, or commit files.
- Allowed git reads: `git show`, `git diff`, `git log`, `git rev-parse`, `git grep`.
- Do not run tests, `vendor/bin/phpunit`, `composer verify`, or any test runner.
- Do not spawn subagents or widen scope.
- Wrap every shell command as `timeout -k 5 <secs> <cmd>`; treat exit 124 as a named failure without silent retries.
- Determine first-send resolution, exact exception class/message or absence, memoized success/failure, second-send behavior, logging level/message, return value, escaping/swallowing, and where an injected resolver throw lands.
- The verdict must be exactly `FAIL-OPEN` or `NOT`, each on its own line, followed by one justification sentence.
- Preserve the requested `## E2` structure, escaping-exception section, and files-read list exactly.
- Cite only lines actually observed; do not invent citations for truncated or absent content.

## Work State
### Completed
- Located all required source files.
- Confirmed lengths: `LazyUserScope.php` 178 lines, `UserScopeTransport.php` 408 lines, `NotifyServiceProvider.php` 921 lines.
- Confirmed branch `main` and that `git status --short` reports only ` M AGENTS.md`.
- Confirmed latest commits: `16bcc62e`, `89262667`, and `c536d77b`.
- Confirmed the audit has changed no files and has run no tests or mutating commands.

### Active
- Static trace remains incomplete.
- Need verified findings for `LazyUserScope::resolved()`, `UserScopeTransport::sendDocument()`, and the `NotifyServiceProvider` transport/resolver bindings.

### Blocked
- Relevant source ranges remain unobserved because earlier full-file reads were truncated; bounded line-numbered reads are still required.

## Next Move
1. Re-read each required file in bounded, line-numbered ranges, focusing on resolution, transport, and binding paths.
2. Synthesize exception, caching, logging, return/escape, and resolver-throw behavior into the exact requested E2 format.

## Relevant Files
- `/home/me/Documents/projects/teleframe/src/Teleframe/Notify/LazyUserScope.php`: memoized scope resolution, failure handling, logging, and exception source.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Notify/UserScopeTransport.php`: first-send flow, resolver invocation, exception propagation/swallowing, and return behavior.
- `/home/me/Documents/projects/teleframe/src/Laravel/NotifyServiceProvider.php`: live transport selection and construction of scope/session resolver dependencies.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Complete the read-only static audit of E2 no-session behavior from `UserScopeTransport::sendDocument()` through `LazyUserScope` and `NotifyServiceProvider`.
- Return the exact `## E2` structure with observed `path:line` citations and an exact `FAIL-OPEN` or `NOT` verdict.

## Important Details
- Repo: `/home/me/Documents/projects/teleframe`, branch `main`, HEAD `16bcc62e63bdd1ec9ec11b9aec4974eb6141006d`.
- Working tree contains only a pre-existing modification to `AGENTS.md`; do not alter it.
- Audit is read-only: do not create, modify, delete, move, or commit files.
- Allowed git reads: `git show`, `git diff`, `git log`, `git rev-parse`, `git grep`.
- Do not run tests, `vendor/bin/phpunit`, `composer verify`, or any test runner.
- Do not spawn subagents or widen scope.
- Wrap every shell command as `timeout -k 5 <secs> <cmd>`; treat exit 124 as a named failure without silent retries.
- Determine first-send resolution, exact exception class/message or absence, memoized success/failure, second-send behavior, logging level/message, return value, escaping/swallowing, and where an injected resolver throw lands.
- The final verdict must be exactly `FAIL-OPEN` or `NOT`, each on its own line, followed by one justification sentence.
- Preserve the requested `## E2` structure, escaping-exception section, and files-read list exactly.
- Cite only lines actually observed; do not invent citations for truncated or absent content.

## Work State
### Completed
- Located all required source files.
- Confirmed lengths: `LazyUserScope.php` 178 lines, `UserScopeTransport.php` 408 lines, `NotifyServiceProvider.php` 921 lines.
- Confirmed branch `main` and that `git status --short` reports only ` M AGENTS.md`.
- Confirmed latest commits: `16bcc62e`, `89262667`, and `c536d77b`.
- Confirmed the audit has changed no files and has run no tests or mutating commands.
- Observed documentation at `LazyUserScope.php:11-35` describing one memoized resolver shared by transport/uploader seams and resolution intended only on first use.
- Observed `UserScopeTransport.php:210-215`: a scope without `call(string, array)` throws `NotifyException` with message `teleframe.notify: the bound MTProto user scope %s does not expose call(string, array) — refusing the send.`
- Observed `UserScopeTransport.php:217-225`: `send()` dispatches only `sendMessage` versus all other methods to `sendDocument()`, while `describe()` returns `mtproto:user-scope (unconfigured)` when unresolved and `mtproto:user-scope` otherwise.
- Observed `UserScopeTransport.php:234-253`: `sendMessage()` builds the `messages.sendMessage` payload and returns `dial()` directly.
- Observed the start of `sendDocument()` at `UserScopeTransport.php:256`; its implementation remains truncated.

### Active
- Static trace remains incomplete.
- Need verified implementation findings for `LazyUserScope::resolved()`, `UserScopeTransport` resolution and `sendDocument()`, and the `NotifyServiceProvider` transport/resolver bindings.
- Need determine whether resolver failures are memoized, whether a second send retries, and whether exceptions escape to the caller.

### Blocked
- `LazyUserScope.php:40-178` has not been observed due output truncation.
- `UserScopeTransport.php:40-209` and `256-408` remain unavailable due output truncation.
- No focused `NotifyServiceProvider.php` binding excerpt has been observed; the attempted grep returned a broad 95-match tree output rather than verified provider lines.

## Next Move
1. Re-read `LazyUserScope.php:40-178`, `UserScopeTransport.php:40-209` and `256-408`, then locate and read focused `NotifyServiceProvider.php` binding ranges.
2. Synthesize exception, caching, logging, return/escape, and resolver-throw behavior into the exact requested `## E2` format.

## Relevant Files
- `/home/me/Documents/projects/teleframe/src/Teleframe/Notify/LazyUserScope.php`: memoized scope resolution, failure handling, logging, and exception source.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Notify/UserScopeTransport.php`: first-send flow, resolver invocation, `sendDocument()`, exception propagation/swallowing, and return behavior.
- `/home/me/Documents/projects/teleframe/src/Laravel/NotifyServiceProvider.php`: live transport selection and construction of scope/session resolver dependencies.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

Continuing the E2 audit — reading the remaining implementation sections.

## Objective
- Complete the read-only static audit of E2 no-session behavior from `UserScopeTransport::sendDocument()` through `LazyUserScope` and `NotifyServiceProvider`.
- Return the exact `## E2` structure with observed `path:line` citations and an exact `FAIL-OPEN` or `NOT` verdict.

## Important Details
- Repo: `/home/me/Documents/projects/teleframe`, branch `main`, HEAD `16bcc62e63bdd1ec9ec11b9aec4974eb6141006d`.
- Working tree contains only a pre-existing modification to `AGENTS.md`; do not alter it.
- Audit is read-only: do not create, modify, delete, move, or commit files.
- Allowed git reads: `git show`, `git diff`, `git log`, `git rev-parse`, `git grep`.
- Do not run tests, `vendor/bin/phpunit`, `composer verify`, or any test runner.
- Do not spawn subagents or widen scope.
- Wrap every shell command as `timeout -k 5 <secs> <cmd>`; treat exit 124 as a named failure without silent retries.
- Determine first-send resolution, exact exception class/message or absence, memoized success/failure, second-send behavior, logging level/message, return value, escaping/swallowing, and where an injected resolver throw lands.
- The final verdict must be exactly `FAIL-OPEN` or `NOT`, each on its own line, followed by one justification sentence.
- Preserve the requested `## E2` structure, escaping-exception section, and files-read list exactly.
- Cite only lines actually observed; do not invent citations for truncated or absent content.

## Work State
### Completed
- Located all required source files.
- Confirmed lengths: `LazyUserScope.php` 178 lines, `UserScopeTransport.php` 408 lines, `NotifyServiceProvider.php` 921 lines.
- Confirmed branch `main` and that `git status --short` reports only ` M AGENTS.md`.
- Confirmed latest commits: `16bcc62e`, `89262667`, and `c536d77b`.
- Confirmed the audit has changed no files and has run no tests or mutating commands.
- Observed `LazyUserScope.php:11-35` documentation describing one memoized resolver shared by transport/uploader seams and resolution intended only on first use.
- Observed `LazyUserScope.php:43-45` noting that tests use a recording double and do not open a socket.
- Observed `LazyUserScope.php:49-56` declaring nullable resolver, `resolved`, nullable scope, and resolution counter state.
- Observed `LazyUserScope.php:58-73` constructor documentation/declaration: nullable `scopeResolver`, nullable `LoggerInterface`, documented unconfigured first-use refusal, and documented error logging plus rethrow.
- Observed `UserScopeTransport.php:40-59` documentation: missing/invalid peer resolution must throw `NotifyException`; missing uploader must throw rather than lose an attachment; only `sendMessage` and `sendDocument` are supported.
- Observed `UserScopeTransport.php:61-68` payload translation documentation, including `chat_id` → `peer` and `message_thread_id` → `inputReplyToMessage{reply_to_msg_id}`.
- Observed `UserScopeTransport.php:210-215`: a scope without `call(string, array)` throws `NotifyException` with message `teleframe.notify: the bound MTProto user scope %s does not expose call(string, array) — refusing the send.`
- Observed `UserScopeTransport.php:217-225`: `send()` dispatches only `sendMessage` versus all other methods to `sendDocument()`, while `describe()` returns `mtproto:user-scope (unconfigured)` when unresolved and `mtproto:user-scope` otherwise.
- Observed `UserScopeTransport.php:234-253`: `sendMessage()` builds the `messages.sendMessage` payload and returns `dial()` directly.
- Observed only the start of `sendDocument()` at `UserScopeTransport.php:256`.

### Active
- Static trace remains incomplete.
- Need verified implementation findings for `LazyUserScope` resolution/failure behavior and `UserScopeTransport::sendDocument()`.
- Need focused `NotifyServiceProvider` transport/resolver binding ranges.
- Need determine whether resolver failures are memoized, whether a second send retries, and whether exceptions escape to the caller.

### Blocked
- The reads of `LazyUserScope.php:40-178` and `UserScopeTransport.php:40-209` were truncated; only lines through `LazyUserScope.php:73` and `UserScopeTransport.php:68` were observed.
- `LazyUserScope.php:74-178`, including `resolved()` and exception/logging behavior, remains unobserved.
- `UserScopeTransport.php:69-209` and `256-408`, including full `sendDocument()` behavior, remain unobserved.
- No focused `NotifyServiceProvider.php` binding excerpt has been observed; the attempted grep returned a broad 95-match tree output rather than verified provider lines.

## Next Move
1. Re-read the unobserved portions of `LazyUserScope.php:74-178` and `UserScopeTransport.php:69-209,256-408` in smaller bounded ranges.
2. Locate and read focused `NotifyServiceProvider.php` binding ranges, then synthesize exception, caching, logging, return/escape, and resolver-throw behavior into the exact requested `## E2` format.

## Relevant Files
- `/home/me/Documents/projects/teleframe/src/Teleframe/Notify/LazyUserScope.php`: memoized scope resolution, failure handling, logging, and exception source.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Notify/UserScopeTransport.php`: first-send flow, resolver invocation, `sendDocument()`, exception propagation/swallowing, and return behavior.
- `/home/me/Documents/projects/teleframe/src/Laravel/NotifyServiceProvider.php`: live transport selection and construction of scope/session resolver dependencies.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Complete the read-only static audit of E2 no-session behavior from `UserScopeTransport::sendDocument()` through `LazyUserScope` and `NotifyServiceProvider`.
- Return the exact `## E2` structure with observed `path:line` citations and an exact `FAIL-OPEN` or `NOT` verdict.

## Important Details
- Repo: `/home/me/Documents/projects/teleframe`, branch `main`, HEAD `16bcc62e63bdd1ec9ec11b9aec4974eb6141006d`.
- Working tree contains only a pre-existing modification to `AGENTS.md`; do not alter it.
- Audit is read-only: do not create, modify, delete, move, or commit files.
- Allowed git reads: `git show`, `git diff`, `git log`, `git rev-parse`, `git grep`.
- Do not run tests, `vendor/bin/phpunit`, `composer verify`, or any test runner.
- Do not spawn subagents or widen scope.
- Wrap every shell command as `timeout -k 5 <secs> <cmd>`; treat exit 124 as a named failure without silent retries.
- Determine first-send resolution, exact exception class/message or absence, memoized success/failure, second-send behavior, logging level/message, return value, escaping/swallowing, and where an injected resolver throw lands.
- The final verdict must be exactly `FAIL-OPEN` or `NOT`, each on its own line, followed by one justification sentence.
- Preserve the requested `## E2` structure, escaping-exception section, and files-read list exactly.
- Cite only lines actually observed; do not invent citations for truncated or absent content.

## Work State
### Completed
- Located all required source files and confirmed lengths: `LazyUserScope.php` 178 lines, `UserScopeTransport.php` 408 lines, `NotifyServiceProvider.php` 921 lines.
- Confirmed branch `main` and that `git status --short` reports only ` M AGENTS.md`.
- Confirmed latest commits: `16bcc62e`, `89262667`, and `c536d77b`.
- Confirmed the audit has changed no files and has run no tests or mutating commands.
- Observed `LazyUserScope.php:11-35` describing one memoized resolver shared by transport/uploader seams and resolution intended only on first use.
- Observed `LazyUserScope.php:43-45` noting that tests use a recording double and do not open a socket.
- Observed `LazyUserScope.php:49-73` defining nullable resolver/scope state, resolution counter, constructor behavior, documented unconfigured refusal, and documented error logging plus rethrow.
- Observed `LazyUserScope.php:74-75` storing the resolver through `Closure::fromCallable()`.
- Observed `LazyUserScope.php:77-94` exposing `resolved()` and `resolutions()`.
- Observed `LazyUserScope.php:96-116`: `scope()` invokes `resolve()` only while `$resolved` is false, then sets `$resolved = true`; a thrown resolution prevents that assignment.
- Observed the start of `LazyUserScope.php:118-122`, documenting that each resolution failure becomes a named refusal and leaves the holder unresolved for retry.
- Observed `UserScopeTransport.php:40-68` documenting loud peer/uploader failures, supported methods, `chat_id` → `peer`, and `message_thread_id` → `inputReplyToMessage{reply_to_msg_id}`.
- Observed `UserScopeTransport.php:69-97` documenting MTProto rate-limit handling, lazy plain-PHP construction, and test limitations.
- Observed `UserScopeTransport.php:210-225`: an invalid scope throws `NotifyException`; `send()` dispatches only `sendMessage` versus all other methods to `sendDocument()`; unresolved `describe()` returns `mtproto:user-scope (unconfigured)`.
- Observed `UserScopeTransport.php:234-253`: `sendMessage()` builds the `messages.sendMessage` payload and returns `dial()` directly.
- Observed `UserScopeTransport.php:256-292`: `sendDocument()` refuses a missing uploader with `NotifyException`, calls the uploader as `callable(path, mime, name): InputMedia`, refuses an empty/non-array result, and returns `dial()` for `messages.sendMedia` with `peer`, `reply_to`, `media`, `message`, and `random_id`.
- Exact missing-uploader error: `teleframe.notify: an MTProto attachment send needs an uploader seam (callable(path, mime, name): InputMedia) — the rendered report would be lost without it, so the send is refused rather than reduced to its caption.`
- Exact invalid-uploader-result error: `teleframe.notify: the MTProto uploader seam returned no media — refusing the attachment send.`
- Grep verified provider references at `NotifyServiceProvider.php:503,511-518`, including an unconfigured transport fallback and construction of `LazyUserScope` plus a resolver closure.

### Active
- Trace the remaining `LazyUserScope::resolve()` implementation to verify exact logging level/message, exception normalization, and rethrow behavior.
- Inspect the unobserved middle of `UserScopeTransport.php` to connect the public `send()` path to scope resolution and determine exception escaping/swallowing.
- Inspect the remainder of `UserScopeTransport.php:294-408` for `replyTo()`, `peer()`, `dial()`, and any outer catch/finally behavior.
- Read focused `NotifyServiceProvider.php:450-525` and the implementation of `userScopeResolver()` to establish exact live binding behavior.
- Determine whether first-send success is memoized, first-send failure is retried on a second send, and what return value or exception reaches the caller.

### Blocked
- `LazyUserScope.php:74-178` was only observed through approximately line 122; the full `resolve()` implementation and exact logging/rethrow lines remain unread.
- `UserScopeTransport.php:69-209` was only observed through line 97; resolver invocation, public send flow, peer handling, and `dial()` remain unread.
- `UserScopeTransport.php:256-408` was only observed through the start of `replyTo()` around line 296; later helper behavior remains unread.
- The provider grep exposed references but not enough contiguous implementation to support final provider citations or conclusions.
- No final `FAIL-OPEN` or `NOT` verdict is yet justified.

## Next Move
1. Re-read smaller ranges: `LazyUserScope.php:118-178`, `UserScopeTransport.php:98-255,294-408`, and focused `NotifyServiceProvider.php:450-525` plus `userScopeResolver()`.
2. Synthesize verified first-send, failure/retry, memoization, logging, return, and exception-propagation behavior into the exact requested `## E2` format and verdict.

## Relevant Files
- `/home/me/Documents/projects/teleframe/src/Teleframe/Notify/LazyUserScope.php`: memoized scope resolution, failure handling, logging, and exception source.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Notify/UserScopeTransport.php`: first-send flow, resolver invocation, `sendDocument()`, exception propagation/swallowing, and return behavior.
- `/home/me/Documents/projects/teleframe/src/Laravel/NotifyServiceProvider.php`: live transport selection and construction of scope/session resolver dependencies.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Complete the read-only static audit of E2 no-session behavior from `UserScopeTransport::sendDocument()` through `LazyUserScope` and `NotifyServiceProvider`.
- Return the exact `## E2` structure with observed `path:line` citations and an exact `FAIL-OPEN` or `NOT` verdict.

## Important Details
- Repo: `/home/me/Documents/projects/teleframe`, branch `main`, current HEAD `7df504d7fe1ae96f11e55eb9bbeee3614c91c68e`.
- Earlier observations were made at HEAD `16bcc62e63bdd1ec9ec11b9aec4974eb6141006d`; revalidate source ranges after the HEAD change.
- Working tree currently contains only pre-existing ` M AGENTS.md`; do not alter it.
- Audit is read-only: do not create, modify, delete, move, or commit files.
- Allowed git reads: `git show`, `git diff`, `git log`, `git rev-parse`, `git grep`.
- Do not run tests, `vendor/bin/phpunit`, `composer verify`, or any test runner.
- Do not spawn subagents or widen scope.
- Wrap every shell command as `timeout -k 5 <secs> <cmd>`; treat exit 124 as a named failure without silent retries.
- Determine first-send resolution, exact exception class/message or absence, memoized success/failure, second-send behavior, logging level/message, return value, escaping/swallowing, and where an injected resolver throw lands.
- Final verdict must be exactly `FAIL-OPEN` or `NOT`, each on its own line, followed by one justification sentence.
- Preserve the requested `## E2` structure, escaping-exception section, and files-read list exactly.
- Cite only lines actually observed; do not invent citations for truncated or absent content.

## Work State
### Completed
- Confirmed current branch `main`, HEAD `7df504d7fe1ae96f11e55eb9bbeee3614c91c68e`, and status showing only ` M AGENTS.md`.
- Confirmed exact source paths:
  - `/home/me/Documents/projects/teleframe/src/Teleframe/Notify/LazyUserScope.php`
  - `/home/me/Documents/projects/teleframe/src/Teleframe/Notify/UserScopeTransport.php`
  - `/home/me/Documents/projects/teleframe/src/Laravel/NotifyServiceProvider.php`
- Previously measured source lengths: `LazyUserScope.php` 178 lines, `UserScopeTransport.php` 408 lines, `NotifyServiceProvider.php` 921 lines.
- At the earlier HEAD, observed `LazyUserScope.php:11-35` describing one memoized resolver shared by transport/uploader seams and resolution only on first use.
- At the earlier HEAD, observed `LazyUserScope.php:49-75` defining nullable resolver/scope state, resolution counter, constructor behavior, unconfigured refusal, error logging plus rethrow documentation, and storage through `Closure::fromCallable()`.
- At the earlier HEAD, observed `LazyUserScope.php:77-116` exposing `resolved()` and `resolutions()`, with `scope()` calling `resolve()` only while unresolved; a throw prevents `$resolved = true`.
- At the earlier HEAD, observed `LazyUserScope.php:118-122` documenting that each resolution failure leaves the holder unresolved for retry.
- At the earlier HEAD, observed `UserScopeTransport.php:210-253`: invalid scope throws `NotifyException`; `send()` dispatches `sendMessage` versus all other methods to `sendDocument()`; unresolved `describe()` returns `mtproto:user-scope (unconfigured)`; `sendMessage()` returns `dial()` directly.
- At the earlier HEAD, observed `UserScopeTransport.php:256-292`: `sendDocument()` refuses a missing uploader, invokes it as `callable(path, mime, name): InputMedia`, rejects an empty/non-array result, and returns `dial()` for `messages.sendMedia`.
- Exact missing-uploader error: `teleframe.notify: an MTProto attachment send needs an uploader seam (callable(path, mime, name): InputMedia) — the rendered report would be lost without it, so the send is refused rather than reduced to its caption.`
- Exact invalid-uploader-result error: `teleframe.notify: the MTProto uploader seam returned no media — refusing the attachment send.`
- Current-HEAD grep located provider references at `src/Laravel/NotifyServiceProvider.php:503,511-518,544`, including resolver invocation, an unconfigured transport fallback, `LazyUserScope` construction, and `userScopeResolver()`.

### Active
- Re-read relevant ranges at current HEAD before relying on earlier line observations.
- Trace `LazyUserScope::resolve()` for exact logging level/message, exception normalization, and rethrow behavior.
- Inspect `UserScopeTransport.php` to connect public send flow to scope resolution and determine return and exception propagation.
- Read focused provider ranges around `450-525` and the full `userScopeResolver()` implementation to establish live binding behavior.
- Determine whether first-send success is memoized, first-send failure retries on a second send, and what reaches the caller.

### Blocked
- No final `FAIL-OPEN` or `NOT` verdict is justified yet.
- Full `LazyUserScope::resolve()` implementation remains unread.
- Resolver invocation and `dial()`/outer catch behavior in `UserScopeTransport.php` remain unread.
- Contiguous provider implementation and final provider citations remain unread.
- Earlier source observations must be revalidated because HEAD changed.

## Next Move
1. Re-read `LazyUserScope.php:118-178`, `UserScopeTransport.php:98-255,294-408`, and `NotifyServiceProvider.php:450-525,544-...` at current HEAD.
2. Synthesize verified first-send, failure/retry, memoization, logging, return, and exception-propagation behavior into the exact requested `## E2` format and verdict.

## Relevant Files
- `/home/me/Documents/projects/teleframe/src/Teleframe/Notify/LazyUserScope.php`: memoized scope resolution, retry behavior, logging, and exception source.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Notify/UserScopeTransport.php`: first-send flow, resolver invocation, `sendDocument()`, return behavior, and exception propagation.
- `/home/me/Documents/projects/teleframe/src/Laravel/NotifyServiceProvider.php`: live transport selection and construction of scope/session resolver dependencies.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Complete the read-only static audit of E2 no-session behavior from `UserScopeTransport::sendDocument()` through `LazyUserScope` and `NotifyServiceProvider`.
- Return the exact `## E2` structure with observed `path:line` citations and an exact `FAIL-OPEN` or `NOT` verdict plus one justification sentence.

## Important Details
- Repo: `/home/me/Documents/projects/teleframe`, branch `main`, current HEAD `7df504d7fe1ae96f11e55eb9bbeee3614c91c68e`.
- Working tree contains only pre-existing ` M AGENTS.md`; do not alter it.
- Audit is read-only: do not create, modify, delete, move, or commit files.
- Allowed git reads: `git show`, `git diff`, `git log`, `git rev-parse`, `git grep`.
- Do not run tests, `vendor/bin/phpunit`, `composer verify`, or any test runner.
- Do not spawn subagents or widen scope.
- Wrap every shell command as `timeout -k 5 <secs> <cmd>`; treat exit 124 as a named failure without silent retries.
- Determine first-send resolution, exact exception class/message or absence, memoized success/failure, second-send behavior, logging level/message, return value, escaping/swallowing, and where an injected resolver throw lands.
- Final verdict must be exactly `FAIL-OPEN` or `NOT`, each on its own line, followed by one justification sentence.
- Preserve the requested `## E2` structure, escaping-exception section, and files-read list exactly.
- Cite only lines actually observed; do not invent citations for truncated or absent content.
- Earlier implementation observations were made at HEAD `16bcc62e63bdd1ec9ec11b9aec4974eb6141006d` and remain provisional until revalidated at current HEAD.
- Earlier observed missing-uploader error: `teleframe.notify: an MTProto attachment send needs an uploader seam (callable(path, mime, name): InputMedia) — the rendered report would be lost without it, so the send is refused rather than reduced to its caption.`
- Earlier observed invalid-uploader-result error: `teleframe.notify: the MTProto uploader seam returned no media — refusing the attachment send.`

## Work State
### Completed
- Confirmed current branch `main`, HEAD `7df504d7fe1ae96f11e55eb9bbeee3614c91c68e`, and status showing only ` M AGENTS.md`.
- Re-read current-HEAD portions of all three target files directly without spawning subagents.
- Current-HEAD `LazyUserScope.php:11-27` documents one memoized MTProto user-account scope shared by transport and uploader seams, with constructor-time callable storage and no invocation until use.
- Current-HEAD `LazyUserScope.php:29-36` documents loud `NotifyException` failures for missing/invalid resolver results, including error logging and rethrow.
- Current-HEAD `UserScopeTransport.php:90-101` documents that tests use stubs and do not prove live Telegram behavior.
- Current-HEAD `UserScopeTransport.php:103-119` confirms the final transport class, supported methods `sendMessage` and `sendDocument`, nullable resolver/uploader closures, and memoized resolved/scope state.
- Current-HEAD `NotifyServiceProvider.php:457-474` confirms the `teleframe.notify.transport` switch, with `bot` as default and `user_scope` selecting `UserScopeTransport` plus `DialogPeerResolver`.

### Active
- Re-read the unresolved implementation ranges at current HEAD before relying on earlier line observations.
- Trace `LazyUserScope::resolve()` for exact logging level/message, exception normalization, rethrow behavior, and retry state.
- Inspect `UserScopeTransport` resolver invocation, `dial()`, outer catches, public return behavior, and exception propagation.
- Read the contiguous provider binding and full `userScopeResolver()` implementation to establish shipped-install behavior.
- Determine whether first-send success is memoized and first-send failure retries on a second send.

### Blocked
- No final `FAIL-OPEN` or `NOT` verdict is justified yet.
- The current-HEAD `LazyUserScope` read was truncated before `resolve()`.
- The current-HEAD `UserScopeTransport` read was truncated before the send, resolver, `dial()`, and catch implementations.
- The current-HEAD provider read was truncated before the complete binding and `userScopeResolver()` implementation.
- Earlier source citations cannot be used until their corresponding current-HEAD ranges are observed.

## Next Move
1. Read focused ranges: `LazyUserScope.php:118-178`, `UserScopeTransport.php:98-255,294-408`, and `NotifyServiceProvider.php:450-525,544-...`.
2. Synthesize verified first-send, failure/retry, memoization, logging, return, and exception-propagation behavior into the exact requested `## E2` format and verdict.

## Relevant Files
- `/home/me/Documents/projects/teleframe/src/Teleframe/Notify/LazyUserScope.php`: memoized scope resolution, retry behavior, logging, and exception source.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Notify/UserScopeTransport.php`: first-send flow, resolver invocation, `sendDocument()`, return behavior, and exception propagation.
- `/home/me/Documents/projects/teleframe/src/Laravel/NotifyServiceProvider.php`: live transport selection and construction of scope/session resolver dependencies.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Complete the read-only static audit of E2 no-session behavior from `UserScopeTransport::sendDocument()` through `LazyUserScope` and `NotifyServiceProvider`.
- Return the exact `## E2` structure with observed `path:line` citations and an exact `FAIL-OPEN` or `NOT` verdict plus one justification sentence.

## Important Details
- Repo: `/home/me/Documents/projects/teleframe`, branch `main`, current HEAD `7df504d7fe1ae96f11e55eb9bbeee3614c91c68e`.
- Working tree contains only pre-existing ` M AGENTS.md`; do not alter it.
- Audit is read-only: do not create, modify, delete, move, or commit files.
- Allowed git reads: `git show`, `git diff`, `git log`, `git rev-parse`, `git grep`.
- Do not run tests, `vendor/bin/phpunit`, `composer verify`, or any test runner.
- Do not spawn subagents or widen scope.
- Wrap every shell command as `timeout -k 5 <secs> <cmd>`; treat exit 124 as a named failure without silent retries.
- Determine first-send resolution, exact exception class/message or absence, memoized success/failure, second-send behavior, logging level/message, return value, escaping/swallowing, and where an injected resolver throw lands.
- Final verdict must be exactly `FAIL-OPEN` or `NOT`, each on its own line, followed by one justification sentence.
- Preserve the requested `## E2` structure, escaping-exception section, and files-read list exactly.
- Cite only lines actually observed; do not invent citations for truncated or absent content.
- Earlier implementation observations were made at HEAD `16bcc62e63bdd1ec9ec11b9aec4974eb6141006d` and remain provisional until revalidated at current HEAD.
- Earlier observed missing-uploader error: `teleframe.notify: an MTProto attachment send needs an uploader seam (callable(path, mime, name): InputMedia) — the rendered report would be lost without it, so the send is refused rather than reduced to its caption.`
- Earlier observed invalid-uploader-result error: `teleframe.notify: the MTProto uploader seam returned no media — refusing the attachment send.`

## Work State
### Completed
- Confirmed current branch `main`, HEAD `7df504d7fe1ae96f11e55eb9bbeee3614c91c68e`, and status showing only ` M AGENTS.md`.
- Current-HEAD `LazyUserScope.php:104-115` proves successful resolution is memoized: resolution occurs only while `$resolved` is false, then `$resolved` becomes true before returning `$scope`.
- Current-HEAD `LazyUserScope.php:106-110` also proves a thrown resolution leaves `$resolved` false, permitting a later retry.
- Current-HEAD `LazyUserScope.php:128-133` proves a missing resolver logs at `error` and throws `NotifyException` with: `teleframe.notify: no MTProto user scope bound — inject a resolver that returns a live UserAccountScope (e.g. fn () => app(TeleframeClient::class)->user()). Refusing rather than silently dropping the notification.`
- Current-HEAD `LazyUserScope.php:136-143` proves every attempt increments `$resolutions`; an injected `NotifyException` is logged at `error` as `teleframe.notify: the MTProto user-scope resolver failed` and rethrown unchanged.
- Current-HEAD `UserScopeTransport.php:90-101` documents that tests use stubs and do not prove live Telegram behavior.
- Current-HEAD `UserScopeTransport.php:103-119` confirms the final transport class, supported methods `sendMessage` and `sendDocument`, nullable resolver/uploader closures, and memoized resolved/scope state.
- Current-HEAD `NotifyServiceProvider.php:457-474` confirms the `teleframe.notify.transport` switch, with `bot` as default and `user_scope` selecting `UserScopeTransport` plus `DialogPeerResolver`.
- No files were changed.

### Active
- Read the remainder of `LazyUserScope::resolve()` to verify non-`NotifyException` normalization, exact logging, and rethrow behavior.
- Inspect the full `UserScopeTransport` send path for resolver invocation, `dial()`, outer catches, return behavior, and exception propagation.
- Read the complete provider binding and `userScopeResolver()` implementation to establish shipped-install behavior.
- Determine the exact second-send result after first-send success and after first-send failure.

### Blocked
- No final `FAIL-OPEN` or `NOT` verdict is justified yet.
- The latest `LazyUserScope` read was truncated inside the `Throwable` catch beginning at line 144.
- The latest `UserScopeTransport` read was truncated in constructor documentation before the send, resolver, `dial()`, and catch implementations.
- The provider read did not include the complete binding or `userScopeResolver()` implementation.
- Earlier uploader-error observations cannot be cited until their current-HEAD ranges are observed.

## Next Move
1. Read focused remaining ranges: `LazyUserScope.php:144-end`, `UserScopeTransport.php:126-255` and `256-408`, then `NotifyServiceProvider.php:450-525` and `544-end`.
2. Synthesize verified first-send, failure/retry, memoization, logging, return, and exception-propagation behavior into the exact requested `## E2` format and verdict.

## Relevant Files
- `/home/me/Documents/projects/teleframe/src/Teleframe/Notify/LazyUserScope.php`: memoized scope resolution, retry behavior, logging, and exception source.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Notify/UserScopeTransport.php`: first-send flow, resolver invocation, `sendDocument()`, return behavior, and exception propagation.
- `/home/me/Documents/projects/teleframe/src/Laravel/NotifyServiceProvider.php`: live transport selection and construction of scope/session resolver dependencies.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Complete the read-only static audit of E2 no-session behavior from `UserScopeTransport::sendDocument()` through `LazyUserScope` and `NotifyServiceProvider`.
- Return the exact `## E2` structure with observed `path:line` citations, the escaping-exception section, files-read list, and an exact `FAIL-OPEN` or `NOT` verdict plus one justification sentence.

## Important Details
- Repo: `/home/me/Documents/projects/teleframe`, branch `main`, HEAD `7df504d7fe1ae96f11e55eb9bbeee3614c91c68e`.
- Working tree contains only pre-existing ` M AGENTS.md`; do not alter it.
- Audit is read-only: do not create, modify, delete, move, or commit files.
- Allowed git reads: `git show`, `git diff`, `git log`, `git rev-parse`, `git grep`.
- Do not run tests, `vendor/bin/phpunit`, `composer verify`, or any test runner.
- Do not spawn subagents or widen scope.
- Wrap every shell command as `timeout -k 5 <secs> <cmd>`; treat exit 124 as a named failure without silent retries.
- Determine first-send resolution, exact exception class/message or absence, memoized success/failure, second-send behavior, logging level/message, return value, escaping/swallowing, and where an injected resolver throw lands.
- Final verdict must be exactly `FAIL-OPEN` or `NOT`, each on its own line, followed by one justification sentence.
- Cite only lines actually observed; do not invent citations for truncated or absent content.
- Earlier implementation observations at HEAD `16bcc62e63bdd1ec9ec11b9aec4974eb6141006d` remain provisional until revalidated at current HEAD.
- Earlier uploader-error observations cannot be cited until their current-HEAD ranges are observed.

## Work State
### Completed
- Confirmed branch `main`, HEAD `7df504d7fe1ae96f11e55eb9bbeee3614c91c68e`, and status showing only ` M AGENTS.md`.
- Current-HEAD `LazyUserScope.php:104-115` proves successful resolution is memoized: resolution occurs only while `$resolved` is false, then `$resolved` becomes true before returning `$scope`.
- Current-HEAD `LazyUserScope.php:106-110` proves a failed resolution leaves `$resolved` false, permitting a later retry.
- Current-HEAD `LazyUserScope.php:128-133` proves a missing resolver logs at `error` and throws `NotifyException`: `teleframe.notify: no MTProto user scope bound — inject a resolver that returns a live UserAccountScope (e.g. fn () => app(TeleframeClient::class)->user()). Refusing rather than silently dropping the notification.`
- Current-HEAD `LazyUserScope.php:136-143` proves an injected `NotifyException` increments `$resolutions`, logs at `error` as `teleframe.notify: the MTProto user-scope resolver failed`, and is rethrown unchanged.
- Current-HEAD `LazyUserScope.php:144-152` proves any other `Throwable` is logged at `error` with the exception and wrapped in `NotifyException` with the previous exception; message format: `teleframe.notify: no MTProto user scope bound — the resolver threw <class>: <message>. Refusing rather than silently dropping the notification.`
- Current-HEAD `LazyUserScope.php:154-163` proves a non-object resolution logs at `error` and throws `NotifyException`: `teleframe.notify: the MTProto user-scope resolver returned <type>, not an object — refusing the send.`
- Current-HEAD `LazyUserScope.php:165-176` proves an object without `call` logs at `error` and throws `NotifyException`: `teleframe.notify: the bound MTProto user scope <class> does not expose call(string, array) — refusing the send.`; otherwise the object is returned.
- Current-HEAD `UserScopeTransport.php:90-101` documents that tests use stubs and do not prove live Telegram behavior.
- Current-HEAD `UserScopeTransport.php:103-119` confirms nullable resolver/uploader closures and memoized resolved/scope state.
- Current-HEAD `NotifyServiceProvider.php:450-454` confirms notification wiring failures are silently tolerated so an opt-in feature does not prevent application boot.
- Current-HEAD `NotifyServiceProvider.php:457-474` confirms the `teleframe.notify.transport` switch: `bot` is default; `user_scope` selects `UserScopeTransport` with `DialogPeerResolver`.
- No files were changed.

### Active
- Inspect the full `UserScopeTransport` send path for resolver invocation, `dial()`, outer catches, return behavior, and exception propagation.
- Read the complete provider binding and `userScopeResolver()` implementation to establish shipped-install behavior.
- Determine the exact second-send result after first-send success and after first-send failure.
- Reconstruct the requested `## E2` report after all cited ranges are observed.

### Blocked
- No final `FAIL-OPEN` or `NOT` verdict is justified yet.
- `UserScopeTransport.php:126-end` remains unread; the earlier output was truncated in constructor documentation.
- The provider read was truncated after line 479 and did not include the complete binding or `userScopeResolver()` implementation.

## Next Move
1. Read `UserScopeTransport.php:126-255` and `256-end` in focused chunks.
2. Read the remaining `NotifyServiceProvider.php:470-525` and `544-end`, then synthesize the exact `## E2` report and verdict.

## Relevant Files
- `/home/me/Documents/projects/teleframe/src/Teleframe/Notify/LazyUserScope.php`: memoized resolution, retry behavior, validation, logging, wrapping, and exception messages.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Notify/UserScopeTransport.php`: first-send flow, resolver invocation, `sendDocument()`, return behavior, and exception propagation.
- `/home/me/Documents/projects/teleframe/src/Laravel/NotifyServiceProvider.php`: live transport selection and construction of scope/session resolver dependencies.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Complete the read-only static audit of E2 no-session behavior from `UserScopeTransport::sendDocument()` through `LazyUserScope` and `NotifyServiceProvider`.
- Return the exact `## E2` structure with observed `path:line` citations, the escaping-exception section, files-read list, and an exact `FAIL-OPEN` or `NOT` verdict plus one justification sentence.

## Important Details
- Repo: `/home/me/Documents/projects/teleframe`, branch `main`, HEAD `7df504d7fe1ae96f11e55eb9bbeee3614c91c68e`.
- Working tree contains only pre-existing ` M AGENTS.md`; do not alter it.
- Audit is read-only: do not create, modify, delete, move, or commit files.
- Allowed git reads: `git show`, `git diff`, `git log`, `git rev-parse`, `git grep`.
- Do not run tests, `vendor/bin/phpunit`, `composer verify`, or any test runner.
- Do not spawn subagents or widen scope.
- Wrap every shell command as `timeout -k 5 <secs> <cmd>`; treat exit 124 as a named failure without silent retries.
- Determine first-send resolution, exact exception class/message or absence, memoized success/failure, second-send behavior, logging level/message, return value, escaping/swallowing, and where an injected resolver throw lands.
- Final verdict must be exactly `FAIL-OPEN` or `NOT`, each on its own line, followed by one justification sentence.
- Cite only lines actually observed; do not invent citations for truncated or absent content.
- Earlier implementation observations at HEAD `16bcc62e63bdd1ec9ec11b9aec4974eb6141006d` remain provisional until revalidated at current HEAD.
- Earlier uploader-error observations cannot be cited until their current-HEAD ranges are observed.

## Work State
### Completed
- Confirmed branch `main`, HEAD `7df504d7fe1ae96f11e55eb9bbeee3614c91c68e`, and status showing only ` M AGENTS.md`.
- Current-HEAD `LazyUserScope.php:104-115` proves successful resolution is memoized: resolution occurs only while `$resolved` is false, then `$resolved` becomes true before returning `$scope`.
- Current-HEAD `LazyUserScope.php:106-110` proves failed resolution leaves `$resolved` false, permitting a later retry.
- Current-HEAD `LazyUserScope.php:128-133` proves a missing resolver logs at `error` and throws `NotifyException`: `teleframe.notify: no MTProto user scope bound — inject a resolver that returns a live UserAccountScope (e.g. fn () => app(TeleframeClient::class)->user()). Refusing rather than silently dropping the notification.`
- Current-HEAD `LazyUserScope.php:136-143` proves an injected `NotifyException` increments `$resolutions`, logs at `error` as `teleframe.notify: the MTProto user-scope resolver failed`, and is rethrown unchanged.
- Current-HEAD `LazyUserScope.php:144-152` proves any other `Throwable` is logged at `error` with the exception and wrapped in `NotifyException` with the previous exception; message format: `teleframe.notify: no MTProto user scope bound — the resolver threw <class>: <message>. Refusing rather than silently dropping the notification.`
- Current-HEAD `LazyUserScope.php:154-163` proves a non-object resolution logs at `error` and throws `NotifyException`: `teleframe.notify: the MTProto user-scope resolver returned <type>, not an object — refusing the send.`
- Current-HEAD `LazyUserScope.php:165-176` proves an object without `call` logs at `error` and throws `NotifyException`: `teleframe.notify: the bound MTProto user scope <class> does not expose call(string, array) — refusing the send.`; otherwise the object is returned.
- Current-HEAD `UserScopeTransport.php:90-101` documents that tests use stubs and do not prove live Telegram behavior.
- Current-HEAD `UserScopeTransport.php:103-119` confirms nullable resolver/uploader closures and memoized resolved/scope state.
- Current-HEAD `UserScopeTransport.php:121-140` documents the production dependencies and confirms construction converts supplied callables to `Closure`s without resolving the account scope.
- Current-HEAD `UserScopeTransport.php:143-150` confirms `resolved()` reports whether the account scope has already been resolved.
- Current-HEAD `NotifyServiceProvider.php:450-454` confirms notification wiring failures are silently tolerated so an opt-in feature does not prevent application boot.
- Current-HEAD `NotifyServiceProvider.php:457-474` confirms the `teleframe.notify.transport` switch: `bot` is default; `user_scope` selects `UserScopeTransport` with `DialogPeerResolver`.
- Current-HEAD `NotifyServiceProvider.php:470-484` documents that both real MTProto seams are supplied, an unavailable host scope leaves the transport unconfigured so the first send throws, and no configuration makes this key a no-op.
- Current-HEAD `NotifyServiceProvider.php:489-497` confirms `registerTransport()` normalizes the configured driver and returns `BotApiTransport` for an empty value or `bot`.
- No files were changed.

### Active
- Inspect the remainder of `UserScopeTransport` for resolver invocation, `dial()`, outer catches, return behavior, exception propagation, and exact second-send behavior.
- Read the complete `user_scope` provider branch and `userScopeResolver()` implementation to establish shipped-install behavior.
- Reconstruct the requested `## E2` report after all cited ranges are observed.

### Blocked
- No final `FAIL-OPEN` or `NOT` verdict is justified yet.
- `UserScopeTransport.php` remains unread after the observed `resolved()` implementation at line 150.
- The latest provider output was truncated at line 499 and does not include the complete `user_scope` binding or `userScopeResolver()` implementation.

## Next Move
1. Read `/home/me/Documents/projects/teleframe/src/Teleframe/Notify/UserScopeTransport.php` from line 151 through EOF in focused chunks.
2. Read the remaining `/home/me/Documents/projects/teleframe/src/Laravel/NotifyServiceProvider.php` binding and resolver implementation, then synthesize the exact `## E2` report and verdict.

## Relevant Files
- `/home/me/Documents/projects/teleframe/src/Teleframe/Notify/LazyUserScope.php`: memoized resolution, retry behavior, validation, logging, wrapping, and exact exception messages.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Notify/UserScopeTransport.php`: dependency construction, first-send flow, resolver invocation, `sendDocument()`, return behavior, and exception propagation.
- `/home/me/Documents/projects/teleframe/src/Laravel/NotifyServiceProvider.php`: transport selection and construction of live scope/session resolver dependencies.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Complete the read-only static audit of E2 no-session behavior from `UserScopeTransport::sendDocument()` through `LazyUserScope` and `NotifyServiceProvider`.
- Return the required `## E2` report with observed `path:line` citations, escaping-exception analysis, files-read list, and an exact standalone `FAIL-OPEN` or `NOT` verdict plus one justification sentence.

## Important Details
- Repo: `/home/me/Documents/projects/teleframe`, branch `main`, HEAD `7df504d7fe1ae96f11e55eb9bbeee3614c91c68e`.
- Working tree contains only pre-existing ` M AGENTS.md`; do not alter it.
- Audit is read-only: do not create, modify, delete, move, or commit files.
- Allowed git reads: `git show`, `git diff`, `git log`, `git rev-parse`, `git grep`.
- Do not run tests, `vendor/bin/phpunit`, `composer verify`, or any test runner.
- Do not spawn subagents or widen scope.
- Wrap every shell command as `timeout -k 5 <secs> <cmd>`; treat exit 124 as a named failure without silent retries.
- Determine first-send resolution, exact exception class/message or absence, memoized success/failure, second-send behavior, logging level/message, return value, escaping/swallowing, and where an injected resolver throw lands.
- Final verdict must be exactly `FAIL-OPEN` or `NOT`, each on its own line, followed by one justification sentence.
- Cite only lines actually observed; do not invent citations for truncated or absent content.
- Earlier implementation observations at HEAD `16bcc62e63bdd1ec9ec11b9aec4974eb6141006d` remain provisional until revalidated at current HEAD.
- Earlier uploader-error observations cannot be cited until their current-HEAD ranges are observed.

## Work State
### Completed
- Confirmed branch `main`, HEAD `7df504d7fe1ae96f11e55eb9bbeee3614c91c68e`, and status showing only ` M AGENTS.md`.
- Current-HEAD `LazyUserScope.php:104-115` proves successful resolution is memoized: resolution occurs only while `$resolved` is false, then `$resolved` becomes true before returning `$scope`.
- Current-HEAD `LazyUserScope.php:106-110` proves failed resolution leaves `$resolved` false, permitting a later retry.
- Current-HEAD `LazyUserScope.php:128-133` proves a missing resolver logs at `error` and throws `NotifyException`: `teleframe.notify: no MTProto user scope bound — inject a resolver that returns a live UserAccountScope (e.g. fn () => app(TeleframeClient::class)->user()). Refusing rather than silently dropping the notification.`
- Current-HEAD `LazyUserScope.php:136-143` proves an injected `NotifyException` increments `$resolutions`, logs at `error` as `teleframe.notify: the MTProto user-scope resolver failed`, and is rethrown unchanged.
- Current-HEAD `LazyUserScope.php:144-152` proves any other `Throwable` is logged at `error` with the exception and wrapped in `NotifyException` with the previous exception; message format: `teleframe.notify: no MTProto user scope bound — the resolver threw <class>: <message>. Refusing rather than silently dropping the notification.`
- Current-HEAD `LazyUserScope.php:154-163` proves a non-object resolution logs at `error` and throws `NotifyException`: `teleframe.notify: the MTProto user-scope resolver returned <type>, not an object — refusing the send.`
- Current-HEAD `LazyUserScope.php:165-176` proves an object without `call` logs at `error` and throws `NotifyException`: `teleframe.notify: the bound MTProto user scope <class> does not expose call(string, array) — refusing the send.`; otherwise the object is returned.
- Current-HEAD `UserScopeTransport.php:90-101` documents that tests use stubs and do not prove live Telegram behavior.
- Current-HEAD `UserScopeTransport.php:103-119` confirms nullable resolver/uploader closures and memoized resolved/scope state.
- Current-HEAD `UserScopeTransport.php:121-140` documents production dependencies and confirms construction converts supplied callables to `Closure`s without resolving the account scope.
- Current-HEAD `UserScopeTransport.php:143-150` confirms `resolved()` reports whether the account scope has already been resolved.
- Current-HEAD `UserScopeTransport.php:160-180` confirms `scope()` resolves lazily on first use, throws `NotifyException` when no resolver is bound, invokes the resolver, rejects non-objects, then memoizes the object by assigning `$scope` and setting `$resolved = true`.
- Current-HEAD `UserScopeTransport.php:163-166` proves the transport-level missing-resolver exception message: `teleframe.notify: no MTProto user scope bound — inject a scope resolver that returns a live UserAccountScope (e.g. fn () => app(TeleframeClient::class)->user()), or bind a bot transport instead. Refusing rather than silently dropping the notification.`
- Current-HEAD `UserScopeTransport.php:171-176` proves a non-object resolver result throws `NotifyException` with format `teleframe.notify: the MTProto user-scope resolver returned <type>, not an object — refusing the send.`
- Current-HEAD `NotifyServiceProvider.php:450-454` confirms notification wiring failures are silently tolerated so an opt-in feature does not prevent application boot.
- Current-HEAD `NotifyServiceProvider.php:457-474` confirms the `teleframe.notify.transport` switch: `bot` is default; `user_scope` selects `UserScopeTransport` with `DialogPeerResolver`.
- Current-HEAD `NotifyServiceProvider.php:470-484` documents that both real MTProto seams are supplied, an unavailable host scope leaves the transport unconfigured so the first send throws, and no configuration makes this key a no-op.
- Current-HEAD `NotifyServiceProvider.php:489-497` confirms `registerTransport()` normalizes the configured driver and returns `BotApiTransport` for an empty value or `bot`.
- Current-HEAD `NotifyServiceProvider.php:498-500` confirms any driver other than `user_scope` throws `RuntimeException` with `unknown notify transport "<driver>" — expected bot|user_scope.`
- Current-HEAD `NotifyServiceProvider.php:502-503` obtains an optional `LoggerInterface` and builds `$scopeResolver` through `userScopeResolver($app)`.
- Current-HEAD `NotifyServiceProvider.php:505-513` confirms a null scope resolver returns an unconfigured `new UserScopeTransport(logger: $logger)`, withholding other seams so the first send fails loudly.
- Current-HEAD `NotifyServiceProvider.php:515-518` confirms a non-null resolver is wrapped in `new LazyUserScope($scopeResolver, $logger)` and passed into `UserScopeTransport`; the remaining constructor arguments were truncated.
- No files were changed.

### Active
- Inspect the remainder of `UserScopeTransport` after line 182 for resolver invocation context, `dial()`, outer catches, return behavior, exception propagation, and exact second-send behavior.
- Read the remainder of the provider’s `UserScopeTransport` construction and the complete `userScopeResolver()` implementation to establish shipped-install behavior.
- Reconstruct the required `## E2` report after all cited ranges are observed.

### Blocked
- No final `FAIL-OPEN` or `NOT` verdict is justified yet.
- `UserScopeTransport.php` remains unread after line 182, including the remainder of `scope()` and all send behavior.
- The latest provider output was truncated at line 518 and does not include the complete constructor call or `userScopeResolver()` implementation.

## Next Move
1. Read `/home/me/Documents/projects/teleframe/src/Teleframe/Notify/UserScopeTransport.php` from line 181 through EOF in focused chunks.
2. Read the remaining `/home/me/Documents/projects/teleframe/src/Laravel/NotifyServiceProvider.php` constructor call and resolver implementation, then synthesize the exact `## E2` report and verdict.

## Relevant Files
- `/home/me/Documents/projects/teleframe/src/Teleframe/Notify/LazyUserScope.php`: memoized resolution, retry behavior, validation, logging, wrapping, and exact exception messages.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Notify/UserScopeTransport.php`: dependency construction, first-send flow, resolver invocation, `sendDocument()`, return behavior, and exception propagation.
- `/home/me/Documents/projects/teleframe/src/Laravel/NotifyServiceProvider.php`: transport selection and construction of live scope/session resolver dependencies.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Complete the read-only static audit of E2 no-session behavior from `UserScopeTransport::sendDocument()` through `LazyUserScope` and `NotifyServiceProvider`.
- Return the required `## E2` report with observed `path:line` citations, escaping-exception analysis, files-read list, and an exact standalone `FAIL-OPEN` or `NOT` verdict followed by one justification sentence.

## Important Details
- Repo: `/home/me/Documents/projects/teleframe`, branch `main`, HEAD `7df504d7fe1ae96f11e55eb9bbeee3614c91c68e`.
- Working tree contains only pre-existing ` M AGENTS.md`; do not alter it.
- Audit is read-only: do not create, modify, delete, move, or commit files.
- Allowed git reads: `git show`, `git diff`, `git log`, `git rev-parse`, `git grep`.
- Do not run tests, `vendor/bin/phpunit`, `composer verify`, or any test runner.
- Do not spawn subagents or widen scope.
- Wrap every shell command as `timeout -k 5 <secs> <cmd>`; treat exit 124 as a named failure without silent retries.
- Determine first-send resolution, exact exception class/message or absence, memoized success/failure, second-send behavior, logging level/message, return value, escaping/swallowing, and where an injected resolver throw lands.
- Final verdict must be exactly `FAIL-OPEN` or `NOT`, each on its own line, followed by one justification sentence.
- Cite only lines actually observed; do not invent citations for truncated or absent content.
- Earlier implementation observations at HEAD `16bcc62e63bdd1ec9ec11b9aec4974eb6141006d` remain provisional until revalidated at current HEAD.
- Earlier uploader-error observations cannot be cited until their current-HEAD ranges are observed.

## Work State
### Completed
- Confirmed branch `main`, HEAD `7df504d7fe1ae96f11e55eb9bbeee3614c91c68e`, and status showing only ` M AGENTS.md`.
- Current-HEAD `LazyUserScope.php:104-115` proves successful resolution is memoized: resolution occurs only while `$resolved` is false, then `$resolved` becomes true before returning `$scope`.
- Current-HEAD `LazyUserScope.php:106-110` proves failed resolution leaves `$resolved` false, permitting a later retry.
- Current-HEAD `LazyUserScope.php:128-133` proves a missing resolver logs at `error` and throws `NotifyException`: `teleframe.notify: no MTProto user scope bound — inject a resolver that returns a live UserAccountScope (e.g. fn () => app(TeleframeClient::class)->user()). Refusing rather than silently dropping the notification.`
- Current-HEAD `LazyUserScope.php:136-143` proves an injected `NotifyException` increments `$resolutions`, logs at `error` as `teleframe.notify: the MTProto user-scope resolver failed`, and is rethrown unchanged.
- Current-HEAD `LazyUserScope.php:144-152` proves any other `Throwable` is logged at `error` with the exception and wrapped in `NotifyException` with the previous exception; message format: `teleframe.notify: no MTProto user scope bound — the resolver threw <class>: <message>. Refusing rather than silently dropping the notification.`
- Current-HEAD `LazyUserScope.php:154-163` proves a non-object resolution logs at `error` and throws `NotifyException`: `teleframe.notify: the MTProto user-scope resolver returned <type>, not an object — refusing the send.`
- Current-HEAD `LazyUserScope.php:165-176` proves an object without `call` logs at `error` and throws `NotifyException`: `teleframe.notify: the bound MTProto user scope <class> does not expose call(string, array) — refusing the send.`; otherwise the object is returned.
- Current-HEAD `UserScopeTransport.php:90-101` documents that tests use stubs and do not prove live Telegram behavior.
- Current-HEAD `UserScopeTransport.php:103-119` confirms nullable resolver/uploader closures and memoized resolved/scope state.
- Current-HEAD `UserScopeTransport.php:121-140` documents production dependencies and confirms construction converts supplied callables to `Closure`s without resolving the account scope.
- Current-HEAD `UserScopeTransport.php:143-150` confirms `resolved()` reports whether the account scope has already been resolved.
- Current-HEAD `UserScopeTransport.php:160-185` confirms `scope()` resolves lazily on first use, throws `NotifyException` when no resolver is bound, invokes the resolver, rejects non-objects, memoizes successful objects, and returns the memoized scope.
- Current-HEAD `UserScopeTransport.php:163-166` proves the transport-level missing-resolver exception message: `teleframe.notify: no MTProto user scope bound — inject a scope resolver that returns a live UserAccountScope (e.g. fn () => app(TeleframeClient::class)->user()), or bind a bot transport instead. Refusing rather than silently dropping the notification.`
- Current-HEAD `UserScopeTransport.php:171-176` proves a non-object resolver result throws `NotifyException` with format `teleframe.notify: the MTProto user-scope resolver returned <type>, not an object — refusing the send.`
- Current-HEAD `UserScopeTransport.php:188-196` documents `call(string $method, array $params = []): array`, its relevant throws, and the first check rejecting methods absent from `self::CARRIED`; the displayed result truncated while entering that throw.
- Current-HEAD `NotifyServiceProvider.php:450-454` confirms notification wiring failures are silently tolerated so an opt-in feature does not prevent application boot.
- Current-HEAD `NotifyServiceProvider.php:457-474` confirms the `teleframe.notify.transport` switch: `bot` is default; `user_scope` selects `UserScopeTransport` with `DialogPeerResolver`.
- Current-HEAD `NotifyServiceProvider.php:470-484` documents that both real MTProto seams are supplied, an unavailable host scope leaves the transport unconfigured so the first send throws, and no configuration makes this key a no-op.
- Current-HEAD `NotifyServiceProvider.php:489-497` confirms `registerTransport()` normalizes the configured driver and returns `BotApiTransport` for an empty value or `bot`.
- Current-HEAD `NotifyServiceProvider.php:498-500` confirms any driver other than `user_scope` throws `RuntimeException` with `unknown notify transport "<driver>" — expected bot|user_scope.`
- Current-HEAD `NotifyServiceProvider.php:502-503` obtains an optional `LoggerInterface` and builds `$scopeResolver` through `userScopeResolver($app)`.
- Current-HEAD `NotifyServiceProvider.php:505-513` confirms a null scope resolver returns an unconfigured `new UserScopeTransport(logger: $logger)`, withholding other seams so the first send fails loudly.
- Current-HEAD `NotifyServiceProvider.php:515-518` confirms a non-null resolver is wrapped in `new LazyUserScope($scopeResolver, $logger)` and passed into `UserScopeTransport`; the remaining constructor arguments were truncated.
- No files were changed.

### Active
- Inspect `UserScopeTransport.php` after the observed `call()` guard for `dial()`, outer catches, `sendDocument()`, return behavior, exception propagation, logging, and exact second-send behavior.
- Read the remainder of the provider’s `UserScopeTransport` constructor call and the complete `userScopeResolver()` implementation to establish shipped-install behavior.
- Reconstruct the required `## E2` report after all cited ranges are observed.

### Blocked
- No final `FAIL-OPEN` or `NOT` verdict is justified yet.
- `UserScopeTransport.php` remains unread beyond the truncated start of the uncarried-method throw, including the rest of `call()`, `dial()`, and send behavior.
- The provider’s displayed constructor call and `userScopeResolver()` implementation are incomplete.

## Next Move
1. Read `/home/me/Documents/projects/teleframe/src/Teleframe/Notify/UserScopeTransport.php` from line 194 through EOF in focused chunks.
2. Read the remaining `/home/me/Documents/projects/teleframe/src/Laravel/NotifyServiceProvider.php` constructor call and resolver implementation, then synthesize the exact `## E2` report and verdict.

## Relevant Files
- `/home/me/Documents/projects/teleframe/src/Teleframe/Notify/LazyUserScope.php`: memoized resolution, retry behavior, validation, logging, wrapping, and exact exception messages.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Notify/UserScopeTransport.php`: dependency construction, first-send flow, resolver invocation, `sendDocument()`, return behavior, and exception propagation.
- `/home/me/Documents/projects/teleframe/src/Laravel/NotifyServiceProvider.php`: transport selection and construction of live scope/session resolver dependencies.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Complete the read-only static audit of E2 no-session behavior from `UserScopeTransport::sendDocument()` through `LazyUserScope` and `NotifyServiceProvider`.
- Produce the required `## E2` report with observed `path:line` citations, escaping-exception analysis, files-read list, and an exact standalone `FAIL-OPEN` or `NOT` verdict followed by one justification sentence.

## Important Details
- Repo: `/home/me/Documents/projects/teleframe`, branch `main`, HEAD `7df504d7fe1ae96f11e55eb9bbeee3614c91c68e`.
- Working tree has only pre-existing ` M AGENTS.md`; do not alter it.
- Audit is read-only: do not create, modify, delete, move, or commit files.
- Allowed git reads: `git show`, `git diff`, `git log`, `git rev-parse`, `git grep`.
- Do not run tests, `vendor/bin/phpunit`, `composer verify`, or any test runner.
- Do not spawn subagents or widen scope.
- Wrap every shell command as `timeout -k 5 <secs> <cmd>`; treat exit 124 as a named failure without silent retries.
- Determine first-send resolution, exact exception class/message or absence, memoized success/failure, second-send behavior, logging level/message, return value, escaping/swallowing, and where an injected resolver throw lands.
- Final verdict must be exactly `FAIL-OPEN` or `NOT`, each on its own line, followed by one justification sentence.
- Cite only lines actually observed; do not invent citations for truncated or absent content.
- Earlier implementation observations at HEAD `16bcc62e63bdd1ec9ec11b9aec4974eb6141006d` remain provisional until revalidated at current HEAD.
- Earlier uploader-error observations cannot be cited until their current-HEAD ranges are observed.
- No files have been changed.

## Work State
### Completed
- Confirmed branch `main`, HEAD `7df504d7fe1ae96f11e55eb9bbeee3614c91c68e`, and status showing only ` M AGENTS.md`.
- Confirmed file sizes: `UserScopeTransport.php` has 408 lines; `NotifyServiceProvider.php` has 921 lines.
- Current-HEAD `LazyUserScope.php:104-115` proves successful resolution is memoized: resolution occurs only while `$resolved` is false, then `$resolved` becomes true before returning `$scope`.
- Current-HEAD `LazyUserScope.php:106-110` proves failed resolution leaves `$resolved` false, permitting a later retry.
- Current-HEAD `LazyUserScope.php:128-133` proves a missing resolver logs at `error` and throws `NotifyException`: `teleframe.notify: no MTProto user scope bound — inject a resolver that returns a live UserAccountScope (e.g. fn () => app(TeleframeClient::class)->user()). Refusing rather than silently dropping the notification.`
- Current-HEAD `LazyUserScope.php:136-143` proves an injected `NotifyException` increments `$resolutions`, logs at `error` as `teleframe.notify: the MTProto user-scope resolver failed`, and is rethrown unchanged.
- Current-HEAD `LazyUserScope.php:144-152` proves any other `Throwable` is logged at `error` with the exception and wrapped in `NotifyException` with the previous exception; message format: `teleframe.notify: no MTProto user scope bound — the resolver threw <class>: <message>. Refusing rather than silently dropping the notification.`
- Current-HEAD `LazyUserScope.php:154-163` proves a non-object resolution logs at `error` and throws `NotifyException`: `teleframe.notify: the MTProto user-scope resolver returned <type>, not an object — refusing the send.`
- Current-HEAD `LazyUserScope.php:165-176` proves an object without `call` logs at `error` and throws `NotifyException`: `teleframe.notify: the bound MTProto user scope <class> does not expose call(string, array) — refusing the send.`; otherwise the object is returned.
- Current-HEAD `UserScopeTransport.php:90-101` documents that tests use stubs and do not prove live Telegram behavior.
- Current-HEAD `UserScopeTransport.php:103-119` confirms nullable resolver/uploader closures and memoized resolved/scope state.
- Current-HEAD `UserScopeTransport.php:121-140` documents production dependencies and confirms construction converts supplied callables to `Closure`s without resolving the account scope.
- Current-HEAD `UserScopeTransport.php:143-150` confirms `resolved()` reports whether the account scope has already been resolved.
- Current-HEAD `UserScopeTransport.php:160-185` confirms `scope()` resolves lazily on first use, throws `NotifyException` when no resolver is bound, invokes the resolver, rejects non-objects, memoizes successful objects, and returns the memoized scope.
- Current-HEAD `UserScopeTransport.php:163-166` proves the transport-level missing-resolver exception message: `teleframe.notify: no MTProto user scope bound — inject a scope resolver that returns a live UserAccountScope (e.g. fn () => app(TeleframeClient::class)->user()), or bind a bot transport instead. Refusing rather than silently dropping the notification.`
- Current-HEAD `UserScopeTransport.php:171-176` proves a non-object resolver result throws `NotifyException` with format `teleframe.notify: the MTProto user-scope resolver returned <type>, not an object — refusing the send.`
- Current-HEAD `UserScopeTransport.php:194-225` confirms `call(string $method, array $params = []): array`, rejects methods absent from `self::CARRIED`, resolves the scope before peer/attachment work, rejects scopes without `call`, dispatches `sendMessage` versus `sendDocument`, and provides `describe()` with an `unconfigured` label.
- Current-HEAD `NotifyServiceProvider.php:450-454` confirms notification wiring failures are silently tolerated so an opt-in feature does not prevent application boot.
- Current-HEAD `NotifyServiceProvider.php:457-474` confirms the `teleframe.notify.transport` switch: `bot` is default; `user_scope` selects `UserScopeTransport` with `DialogPeerResolver`.
- Current-HEAD `NotifyServiceProvider.php:470-484` documents that both real MTProto seams are supplied, an unavailable host scope leaves the transport unconfigured so the first send throws, and no configuration makes this key a no-op.
- Current-HEAD `NotifyServiceProvider.php:489-497` confirms `registerTransport()` normalizes the configured driver and returns `BotApiTransport` for an empty value or `bot`.
- Current-HEAD `NotifyServiceProvider.php:498-500` confirms any driver other than `user_scope` throws `RuntimeException` with `unknown notify transport "<driver>" — expected bot|user_scope.`
- Current-HEAD `NotifyServiceProvider.php:502-503` obtains an optional `LoggerInterface` and builds `$scopeResolver` through `userScopeResolver($app)`.
- Current-HEAD `NotifyServiceProvider.php:505-513` confirms a null scope resolver returns an unconfigured `new UserScopeTransport(logger: $logger)`, withholding other seams so the first send fails loudly.
- Current-HEAD `NotifyServiceProvider.php:515-518` confirms a non-null resolver is wrapped in `new LazyUserScope($scopeResolver, $logger)` and passed into `UserScopeTransport`; remaining constructor arguments were not yet observed.

### Active
- Inspect `UserScopeTransport.php` from after line 225 through EOF for `dial()`, outer catches, `sendDocument()`, return behavior, exception propagation, logging, and exact second-send behavior.
- Read the remainder of the provider’s `UserScopeTransport` constructor call and the complete `userScopeResolver()` implementation to establish shipped-install behavior.
- Reconstruct the required `## E2` report after all cited ranges are observed.

### Blocked
- No final `FAIL-OPEN` or `NOT` verdict is justified yet.
- `UserScopeTransport.php` remains unread beyond the observed range ending at line 225, including the rest of `call()`, `dial()`, and send behavior.
- The provider’s displayed constructor call and `userScopeResolver()` implementation are incomplete.

## Next Move
1. Read `/home/me/Documents/projects/teleframe/src/Teleframe/Notify/UserScopeTransport.php` from line 226 through EOF in focused chunks.
2. Read the remaining `/home/me/Documents/projects/teleframe/src/Laravel/NotifyServiceProvider.php` constructor call and resolver implementation, then synthesize the exact `## E2` report and verdict.

## Relevant Files
- `/home/me/Documents/projects/teleframe/src/Teleframe/Notify/LazyUserScope.php`: memoized resolution, retry behavior, validation, logging, wrapping, and exact exception messages.
- `/home/me/Documents/projects/teleframe/src/Teleframe/Notify/UserScopeTransport.php`: dependency construction, first-send flow, resolver invocation, `sendDocument()`, return behavior, and exception propagation.
- `/home/me/Documents/projects/teleframe/src/Laravel/NotifyServiceProvider.php`: transport selection and construction of live scope/session resolver dependencies.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.
