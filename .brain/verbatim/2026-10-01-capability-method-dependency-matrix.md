You are CHILD LEVEL L1. Repo: /home/me/Documents/projects/teleframe (PHP Telegram MTProto engine + Laravel package). You OWN ONE GOAL: build the definitive CAPABILITY→METHOD dependency matrix, so that an ingest pipeline can request the data it is missing. Nothing else.

=== WHY (the operator's words) ===
"until this point we can say we know what kind of method needs what models for ingesting and this is the final full map you must make to later on make the ingest and this lets us request for any misiong data while you ingest"

So your matrix must answer, per capability: what MTProto methods does this feature need, and therefore what must the ingest pipeline be able to REQUEST?

=== YOUR ONE FILE ===
docs/schema/capability-method-matrix.md
Create it. Touch NOTHING else. Two sibling lanes own docs/schema/mtproto-data-shape-map.md and docs/schema/model-relation-gap.md; do not create or edit those. If you find a real defect in the source, report it with a file:line reference rather than changing the code.

=== MEASURED FACTS — build on these, do not re-derive ===
- Six capabilities from the operator's milestone "i want the package verson one to be ready as soon as posible": V1.1 Notification/logger core; V1.2 Telegram as permanent backup storage; V1.3 Laravel DB auto-dump + hash backup; V1.4 mtproto-all ("this app must be able to do whatever telegram activity needed using mtproto call both for user and bot"); V1.5 Telegram Passport; V1.6 Bot/user app framework.
- Their current recorded scores and blockers are in docs/verbatim-goals.md under the "Version One readiness" heading. READ that section; it is your primary input for what each capability actually needs.
- The method catalog: src/Schema/schema/methods-mtproto.json. 823 methods, each with `id`, `params`, `return`, `errors`, `wire:{callable, reason}`. Catalog layer 229, wire mirror layer 227.
- Read src/Teleframe/Warm/LiveEndpointPolicy.php for the live policy allowlist. It currently admits exactly SIX methods: users.getUsers, users.getFullUser, help.getConfig, help.getNearestDc, auth.getPassword, account.getPassword. This is a deliberate blast-radius boundary — your job is to analyse it, never to alter it.
- Measured blocker for V1.1: both allowlisted users.* methods take InputUser, which carries access_hash as an INPUT, so they can only re-verify a hash already held. Every source of a peer's access_hash (messages.getDialogs, messages.getHistory, updates.getState) sits outside the allowlist. Circular, therefore structurally unprovable.
- V1.5 additionally needs auth.sendCode and auth.signIn, plus an interactive code entered by a human at a keyboard.
- `chats.getChats` is absent from the catalog entirely — a naive "fetch the chat" step has no method available.
- A live Temporal server exists at 127.0.0.1:7233 and is dispatching this package's workflow types. There is no RoadRunner binary, so activity execution cannot currently run.

=== WHAT THE MATRIX MUST CONTAIN ===
1. A row per capability and method: method name, catalog id, `wire.callable`, whether it is inside the six-method allowlist, and why that capability needs it. Cite a file:line or the catalog path for every claim.
2. For each capability, the ORDERED REQUEST LIST — the exact sequence of methods an ingestor calls when it receives an update and finds a dependent row missing. This is the operator's "request for any missing data while you ingest". Be concrete and ordered.
3. A "blocked by" column with the precise reason, using these five distinct categories: NOT-CATALOGUED / NOT-CALLABLE / NOT-ALLOWLISTED / NEEDS-HUMAN / NEEDS-DEPLOYMENT. These are genuinely different things and conflating them produced a wrong finding earlier in this project.
4. An escape-hatch analysis: for each capability, can it work read-only without widening the allowlist, or is it structurally impossible? V1.1's answer is structurally impossible (circular). Prove or refute each.
5. A closing summary grouped by who can act: package source change / configuration only / CI deployment / the operator. Be specific about each.

=== HARD CONSTRAINTS ===
- Every command bounded with `timeout -k 5 <secs>`.
- Do not contact Telegram: no live RPC calls, no warm lane, no account probe script.
- Do not run the full test suite, the verify script, or static analysis across src. Targeted greps and `php -l` are fine.
- Do not alter any file except your one document. Do not alter the allowlist.
- Do not commit or push anything.
- Ground every claim in code you actually read, with a file:line reference. Mark anything unverified as UNVERIFIED.

=== VERIFY BEFORE DECLARING DONE ===
- The document exists, is substantial, and every capability row is filled or explicitly marked unknown-with-reason.
- Re-verify at least 8 of your own claims and state which ones.
- `git status --short` shows exactly one new file, yours.
- Remove any sentence you did not verify.

=== RETURN FORMAT ===
1. Path and size.
2. Capability to method coverage: rows filled, and which capabilities are provably impossible under the current allowlist.
3. The ordered request lists (most valuable part).
4. What you could not determine, and why.
5. Any real defect found in the source, with file:line, reported rather than fixed.

Evidence before assertions. A precise "this needs a human at a keyboard" beats a vague blocker.
