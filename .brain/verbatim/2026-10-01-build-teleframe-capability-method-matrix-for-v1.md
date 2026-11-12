Child level L2. Repo /home/me/Documents/projects/teleframe. Write one file only: docs/schema/capability-method-matrix.md

Purpose (operator's words): "until this point we can say we know what kind of method needs what models for ingesting and this is the final full map you must make to later on make the ingest and this lets you request for any misiong data while you ingest". Per capability: what MTProto methods does it need, and therefore what must ingest be able to request.

Another lane owns docs/schema/mtproto-data-shape-map.md and docs/schema/model-relation-gap.md. Do not create or edit those. Edit ONLY your one file.

Sources:
- docs/verbatim-goals.md, the "Version One readiness" heading = recorded scores/blockers per capability. Primary input for what each capability needs.
- src/Schema/schema/methods-mtproto.json = 823 methods, each {id, params, return, errors, wire:{callable,reason}}. d['layer']=229, wire mirror 227.
- src/Teleframe/Warm/LiveEndpointPolicy.php = live allowlist, exactly SIX: users.getUsers, users.getFullUser, help.getConfig, help.getNearestDc, auth.getPassword, account.getPassword. A deliberate blast-radius boundary: analyse, never alter.

Capabilities (operator's milestone "i want the package verson one to be ready as soon as posible"):
V1.1 Notification/logger core; V1.2 Telegram as permanent backup storage; V1.3 Laravel DB auto-dump + hash backup; V1.4 mtproto-all ("this app must be able to do whatever telegram activity needed using mtproto call both for user and bot"); V1.5 Telegram Passport; V1.6 Bot/user app framework.

Already measured, build on these:
- V1.1 blocker: both allowlisted users.* methods take InputUser, which carries access_hash as INPUT, so they can only re-verify a hash already held. Every source of a peer's access_hash (messages.getDialogs, messages.getHistory, updates.getState) is outside the allowlist. Circular, therefore structurally unprovable.
- V1.5 additionally needs auth.sendCode + auth.signIn, plus an interactive code entered by a human at a keyboard.
- chats.getChats is NOT in the catalog at all.
- A live Temporal server exists at 127.0.0.1:7233 and dispatches this package's workflow types. There is no RoadRunner binary, so activity execution cannot currently run.
- Read docs/schema/mtproto-data-shape-map.md first: it already maps method to return type and gives a fetcher per referenced type. Do not duplicate it; build the capability dimension on top.

The matrix must contain:
1. A row per capability and method: method name, catalog id, wire.callable, whether inside the six-method allowlist, and why that capability needs it. Cite file:line or the catalog path.
2. Per capability, the ORDERED REQUEST LIST: the exact sequence of methods an ingestor calls when it receives an update and finds a dependent row missing. This is the operator's "request for any missing data while you ingest". Be concrete and ordered.
3. A "blocked by" column with the precise reason, using these five distinct categories: NOT-CATALOGUED / NOT-CALLABLE / NOT-ALLOWLISTED / NEEDS-HUMAN / NEEDS-DEPLOYMENT. Conflating these produced a wrong finding earlier in this project.
4. Escape-hatch analysis: per capability, can it work read-only without widening the allowlist, or is it structurally impossible? V1.1's answer is structurally impossible (circular). Prove or refute each.
5. Closing summary grouped by who can act: package source change / configuration only / CI deployment / the operator. Specific about each.

Constraints:
- Every command bounded with timeout -k 5 <secs>.
- Do NOT contact Telegram. No live RPC, no warm lane, no prove-real-account.
- Do NOT connect to any database and do NOT read credentials or .env files.
- No full test suite, no composer verify, no phpstan over src. Targeted greps and php -l are fine.
- Do NOT alter the allowlist.
- Do not commit or push.
- Cite file:line for every claim. Mark unverified as UNVERIFIED.

Verify before declaring done:
- Doc exists, substantial, every capability row filled or explicitly marked unknown-with-reason.
- Re-verify at least 8 of your own claims and state which.
- git status --short shows exactly one new file, yours.
- Delete any sentence you did not verify.

Return: 1) path + size 2) coverage: rows filled, and which capabilities are provably impossible under the current allowlist 3) the ordered request lists, most valuable part 4) what you could not determine and why 5) any real defect (file:line), reported not fixed.

Evidence before assertions.

I'll start by orienting myself in the repo and reading the primary sources.
