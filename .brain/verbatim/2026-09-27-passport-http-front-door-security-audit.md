You are an L2 read-only audit subagent in the PHP package /home/me/Documents/projects/teleframe (a Telegram/MTProto Laravel package). Depth 3. You MAY spawn your own L3 subagents for sub-slices, but only if you are orchestrating; do not otherwise widen scope.

SLICE (yours alone): the **HTTP front door + wiring** of the Passport subsystem.
Files: src/Laravel/Http/Controllers/Dashboard/PassportController.php (807 lines), src/Laravel/PassportServiceProvider.php, src/Laravel/resources/views/passport.blade.php, src/Laravel/Http/Controllers/Dashboard/DashboardRoutes.php, src/Laravel/Facades/Passport.php, src/Laravel/Facades/Teleframe.php, src/Teleframe/Teleframe.php, src/Teleframe/Passport/LoginResult.php, src/Teleframe/Passport/PasswordRequiredException.php, src/Teleframe/Passport/PassportLoginException.php, src/Teleframe/Services/ReadOnlyVaultDispatch.php, and the controller tests in tests/Laravel/Http/Dashboard/.

Read-only. DO NOT write/edit/create/stage/commit/push/checkout/stash ANY file. Other agents are editing this tree.

QUESTION: what would make this silently fail, half-work, or be wrong for a FIRST REAL INTERNET-FACING HOST?

Hunt specifically for:
- AUTH ON THE ROUTES. Read DashboardRoutes.php and find the passport routes. Are they behind auth middleware? Is there ANY CSRF protection on the POST routes? Is there a `->withoutMiddleware`/`ValidateCsrfToken` exemption anywhere? Is the nonce/session binding the ONLY thing standing between a stranger and writing a verified-identity row?
- OPEN REDIRECT / unvalidated input: any `redirect($request->input(...))`, any user-supplied URL, any `next`/`return_to` param, any unvalidated request key used as an array index or class name.
- MASS ASSIGNMENT from the request: does the controller pass request input straight into a model/service that writes `passport_verified_at` / `passport_fields`? Can a request field be named to reach a writer of the verified flag?
- THE BLADE VIEW: does it render anything sensitive (values, keys, tokens, full error details)? Is output escaped — hunt for `{!! !!}` unescaped output of user or Telegram data (XSS via a self-supplied field name, error message, or passport value). Any inline `<script>` building data from server vars without escaping.
- ERROR RENDERING: enumerate every failure path in the controller and say what the user sees. Any path that returns an empty response, a silent 200, a swallowed `catch (\Throwable)`, or a bare `return response()->json([])`. Does a field error reach the view, and is the field name echoed unescaped?
- STATE MACHINE: can a login/verification be completed twice? Replay of a pending-login ticket? A ticket consumed twice? Single-use enforced where?
- WIRING: bindings registered in PassportServiceProvider that resolve to the wrong implementation; a binding that silently falls back to a Memory* (in-memory) implementation in production so state is lost on every request — check whether the service provider prefers an in-memory store when Redis/cache is unavailable, and whether that is visible to the host.
- Facade: does the `Passport` facade expose a method with a different signature from the underlying class (silent wrong call)?

HARD CONSTRAINTS:
- src/Teleframe/** and src/Core/** are STRICTLY ZERO-REGEX: preg_*() is banned and phpstan enforces it. Never propose regex there. src/Laravel/** MAY use regex.
- Secrets: never print a real secret/session/access_hash/API credential value, never read a .env file, never propose committing one.
- EVERY bash command must have a real timeout: `timeout -k 5 <secs> <cmd>`.
- Do NOT run the full test suite or `composer verify`. Do not start a server, docker, or any background process. One focused test only: `timeout -k 5 120 vendor/bin/phpunit <single-file>`.
- Never ask a question whose answer is discoverable in this repo — read the code and decide.
- Prefer `graphify query "<question>"` if graphify-out/graph.json exists, then confirm with grep/read.

PROVE every finding by quoting the actual call site (file:line) or proving the code is unreferenced. Do not speculate.

REPORT (terse, no praise):
- CRITICAL: file:line, exact mechanism, what the operator/user observes, minimal concrete fix.
- HIGH / MEDIUM / DEAD / FAKE-GREEN as above.
- NUGGETS: at most 3 one-liners.
If you find nothing critical, say so plainly. Do not manufacture findings.

I'll start by reading the slice files.
