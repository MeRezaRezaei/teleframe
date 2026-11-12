You are CHILD LEVEL L1. Repo: /home/me/Documents/projects/teleframe (PHP Telegram MTProto engine + Laravel package). You OWN ONE GOAL: build the definitive CAPABILITY→METHOD dependency matrix, so ingest can REQUEST the data it is missing. Nothing else.

=== WHY (the operator's words) ===
"...until this point we can say we know what kind of method needs what models for ingesting and this is the final full map you must make to later on make the ingest and this lets you request for any misiong data while you ingest"

So your matrix must answer, per capability: **what MTProto methods does this feature need, and therefore what must the ingest pipeline be able to REQUEST?**

=== YOUR ONE FILE ===
docs/schema/capability-method-matrix.md
Create it. Touch NOTHING else — no src/**, no tests/**, no .gitlab-ci.yml. A sibling lane owns docs/schema/mtproto-data-shape-map.md; do NOT create or edit that one. Real bug → REPORT with file:line, do not fix.

=== MEASURED FACTS — do not re-derive ===
- The six capabilities, from the operator's own milestone ("i want the package verson one to be ready as soon as posible"): V1.1 Notification/logger core · V1.2 Telegram as permanent backup storage · V1.3 Laravel DB auto-dump + hash backup · V1.4 mtproto-all ("this app must be able to do whatever telegram activity needed using mtproto call both for user and bot") · V1.5 Telegram Passport · V1.6 Bot/user app framework.
- Their current recorded scores/blockers are in docs/verbatim-goals.md under the "Version One readiness" heading — READ that section; it is your primary input for what each capability actually needs.
- The catalog: src/Schema/schema/methods-mtproto.json, 823 methods, each with `id`, `params`, `return`, `errors`, `wire:{callable, reason}`. Layer 229 catalog vs 227 wire.
- The live policy allowlist — read src/Teleframe/Warm/LiveEndpointPolicy.php and any config that backs it. It is currently SIX methods. Get the exact list.
- Live allowlist currently admitted (verified by me): users.getUsers, users.getFullUser, help.getConfig, help.getNearestDc, auth.getPassword, account.getPassword.
- **Measured blocker for V1.1**: both allowlisted users.* methods take `InputUser`, which CARRIES access_hash as input — so they can only re-verify a hash you already hold. Every source of a peer's access_hash (messages.getDialogs, messages.getHistory, updates.getState) is refused. Circular.
- V1.5 additionally needs auth.sendCode + auth.signIn AND an interactive code at a human keyboard.
- `chats.getChats` is NOT in the catalog at all.
- A live Temporal server exists at 127.0.0.1:7233 and is dispatching this package's workflow types; there is no RoadRunner binary, so ACTIVITY execution cannot run.

=== WHAT THE MATRIX MUST CONTAIN ===
1. **A row per capability × method**: method name, catalog id, `wire.callable`, whether it is in the 6-method allowlist, and WHY that capability needs it. Cite file:line or the catalog path for every claim.
2. **For each capability, the ordered REQUEST list** — the exact sequence of methods an ingestor must call when it receives an update for that capability and finds a dependent row missing. This is the operator's "request for any missing data while you ingest". Be concrete and ordered.
3. **A "blocked by" column** with the precise reason: NOT-CATALOGUED / NOT-CALLABLE / NOT-ALLOWLISTED / NEEDS-HUMAN / NEEDS-DEPLOYMENT (e.g. RoadRunner). These are five genuinely different things and conflating them is what produced a wrong finding earlier in this project.
4. **The escape-hatch analysis**: for each capability, what happens if the allowlist is NOT widened — can the capability work read-only, or is it structurally impossible? V1.1's answer is "structurally impossible" (circular). Prove or refute each.
5. **A summary of what closing the matrix would require**, grouped by who can act: package code / config only / CI deployment / the operator. Be specific about each.

=== HARD CONSTRAINTS ===
- Every command bounded `timeout -k 5 <secs>`.
- NO Telegram contact. No live RPC, no warm lane, no prove-real-account.
- No full test suite / composer verify / phpstan over src. You may run targeted greps and `php -l`.
- Do NOT edit any file except your one doc. Do NOT widen the allowlist — it is a deliberate blast-radius boundary.
- Do NOT push or commit.
- Ground EVERY claim in code you actually read; cite file:line. Mark unverified as UNVERIFIED.

=== VERIFY BEFORE CLAIMING DONE ===
- Doc exists, substantial, and every capability row is filled or explicitly marked unknown-with-reason.
- Re-verify at least 8 claims and list which.
- `git status --short` shows exactly ONE new file (yours).
- Delete any sentence you did not verify.

=== RETURN FORMAT ===
1. Path + size.
2. The capability→method coverage: rows filled, and which capabilities are provably impossible under the current allowlist.
3. The ordered request lists — the most valuable part.
4. What you could NOT determine and why.
5. Any real bug (file:line), not fixed.

Evidence before assertions. A precise "this needs a human at a keyboard" beats a vague blocker.

I'll start by reading the measured facts and the primary inputs.

Working tree clean. Now the primary inputs.
