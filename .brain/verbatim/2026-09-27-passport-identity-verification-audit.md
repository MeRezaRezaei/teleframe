You are an L2 read-only audit subagent in the PHP package /home/me/Documents/projects/teleframe (a Telegram/MTProto Laravel package). Depth 3. You MAY spawn your own L3 subagents for sub-slices, but only if you are orchestrating; do not otherwise widen scope.

SLICE (yours alone): **who can assert a verified identity** — every writer of the verified flag and its provenance.
Files: src/Teleframe/Passport/PassportVerifiedClaims.php, PassportProvenanceRecorder.php, EloquentBindingWriter.php, MemoryBindingWriter.php, BindingWriter.php, src/Teleframe/Identity/TlUserBinding.php, src/Teleframe/Identity/Bindings.php, src/Laravel/Migrations/2026_09_26_000100_add_passport_provenance_to_tl_user_bindings_table.php, and every call site (grep the whole src/ + tests/).

Read-only. DO NOT write/edit/create/stage/commit/push/checkout/stash ANY file. Other agents are editing this tree.

QUESTION: `passport_verified_at` is a FACT ABOUT A HUMAN. Can a user assert their own verification status, or forge one?

Hunt specifically for:
- EXHAUSTIVE WRITER LIST. grep every assignment/mutation of `passport_verified_at`, `passport_fields`, and any `->verified` / `hasVerified` / `isVerified` / `requireVerified` state. For EACH writer prove whether it is reachable from a user-controlled input (HTTP request, form field, mass-assignment, request payload, a client-supplied field name). Mass-assignment risk: check `$fillable`/`$guarded` on TlUserBinding and whether passport_* is fillable — could a host app's `update($request->all())` write the flag?
- Can `passport_verified_at` be set to a FUTURE timestamp, or by a caller other than a successful server-side verification? Trace the exact call chain from the verified flag to the DB write.
- `passport_fields` claims: are they names only (no values)? Could a caller inject arbitrary type NAMES (e.g. claim a field is verified when it isn't)? What validates the list against the real Telegram response?
- GATING: everywhere `passport_verified_at` is COMPARED to gate access — null handling, timezone (timestamp vs timestampTz, `now()` vs UTC), inclusive/exclusive boundaries, `>=` vs `>`, string-vs-Carbon comparison, a raw string compare of a datetime column. List every comparison site.
- STATE MACHINE: can the same verification be applied twice / the state advance twice? Any idempotency or replay risk?
- MIGRATION: index on passport_verified_at? column type/nullability? does it match how the app writes it? any MySQL portability hazard (this package ships a MySQL dial).

HARD CONSTRAINTS:
- src/Teleframe/** and src/Core/** are STRICTLY ZERO-REGEX: preg_*() is banned and phpstan enforces it. Never propose regex there. src/Laravel/** may use regex.
- Secrets: never print a real secret/session/access_hash value, never read a .env file, never propose committing one.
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

I'll start by locating the files and building the writer list.

Let me read the core files.

Key candidate found: both passport columns are in `$fillable` (lines 50-51). Let me verify reachability and the writer chain.

Now the mass-assignment and reachability question, plus gating comparison sites.

Zero gating sites found. Let me confirm the flag is write-only, and check the MySQL dial claims.

Provenance green. Now the critical ordering question — is provenance recorded before or after the verification gate succeeds?

Critical branch to close: the HTTP intake reads `passport_data` from the request. Let me check its auth and what it feeds.

Two things to pin down: the controller's claim fabrication, and whether anonymous login can bind to an *existing* account.
