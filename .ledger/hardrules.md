# INSPECTOR-HARDRULES — hard-rules & state-stability audit

Auditor: INSPECTOR-HARDRULES (opencode)
Date: 2026-09-22
Target: worktree `/home/me/Documents/projects/teleframe-inspect` @ HEAD 6de04a7e + WIP snapshot `inspection-snapshot/`
Authority: AGENTS.md (worktree copy read in full; code wins over docs)

---

## 1. ZERO-REGEX (`preg_*` banned outside src/Laravel, src/Schema, src/Bot)

Check: `rg -n 'preg_(match|match_all|replace|split|grep|replace_callback|filter|quote)\s*\('` over worktree `src/`, WIP snapshot `wip/**` (`*.php`), and `inspection-snapshot/tracked-diff.patch`.
Result: **CLEAN — 0 hits anywhere.**
- Worktree `src/`: 0 matches (whole tree, incl. `src/Teleframe/Handler/*` and `src/Core/*`).
- WIP snapshot `inspection-snapshot/wip/` (`bin, docs, src, tests, tgweb-patches`): 0 matches.
- `inspection-snapshot/tracked-diff.patch`: 0 matches (no banned-regex additions in other agent's diff).

Evidence: command exit 0 with empty output for all three scans. No `file:line` reported because no hits exist.

## 2. SESSION STRINGS / CREDENTIALS

Check: committed `.env`; 256-hex auth-key/session blobs; real-looking `api_hash` in tracked + WIP.
Result: **CLEAN (no committed credentials)** with 2 advisory notes (non-secret).

- `git ls-files | grep -i env` → only `examples/.env.example` (tracked, empty values). No `.env`, no `.env.*` committed. No `.env` in `wip/`.
- 256-hex/40+ hex blobs — all benign:
  - `src/Core/MTProto/Crypto/AuthKeyFactory.php:41-47` — concatenated MTProto `pq` factorization constants (public protocol test value, not a secret).
  - `src/Schema/Generated/schema-manifest.json:43` + `HANDOFF.md:169`, `docs/superpowers/specs/2026-09-15-...:5`, `2026-09-14-...:28` — sha256 manifest pins (build artifacts, not credentials).
  - `docs/superpowers/plans/2026-08-28-mtproto-wire-path.md:687` — test `pqHex` for factorizer unit test.
- `api_hash` references: all env-var *reads* in live-gate scripts (`bin/test-e2e.php:24,95`, `bin/live-walkthrough.php:12`, `bin/build-tgweb.sh:10-62`, `bin/test-me.php:18`, `examples/live-*.php`, `examples/.env.example:5`) — opt-in, never containing literal values. Test fixtures: none flagged (fake values only).
- WIP snapshot: no real session blobs. `inspection-snapshot/wip/tests/Control/DaemonLiveReseatTest.php:195` explicitly asserts no `session_string` anywhere. `wip/docs/evidence/2026-09-22-stack-restart.md` documents the credentials rule, only naming env var keys.
- NOTE (non-violation): `HANDOFF.md:355-363` narrates a host-app session recovery (user 1724372757, api_id 2421776) and states the host `teleframe-app` is "not a git repo"; the session blob and api_hash live in that host's `.env`, never printed. No secret value sits in this repo.

## 3. GENERATED ARTIFACTS

Check: `@generated` markers present; JSON schema valid; layer stamp 229.
Result: **PASS** (one minor cosmetic note).

- `src/Schema/schema/methods-mtproto.json` — `php -r json_decode` → VALID; carries `"_generated": true`; top-level `layer: 229`; `layers.schema: 229`, `layers.errors: 227`.
- `src/Schema/schema/methods-botapi.json` — json_decode → VALID; carries `"_generated": true`; no top-level `layer` key vs mtproto file (cosmetic asymmetry only — AGENTS.md does not require it; `composer extra.telegram-layer` is the canonical 229 stamp).
- `src/Core/Exceptions/Rpc/RpcErrorCatalog.php` — matches `grep -l '@generated'`; docblock "generated from" + regenerated-from-errors.json provenance.
- `src/Schema/Generated/**` — 3141 files under Data/Factories/Models + `schema-manifest.json`; `.php` files carry `// GENERATED — do not edit; run artisan teleframe:regenerate` (e.g. `Factories/TlUserFactory.php:2`); `schema-manifest.json` carries `layer: 227` (manifest records the wire layer of sources; consistent with layer-gap design).
- `composer.json` `extra.telegram-layer` == **229** (verified via `php -r`).

## 4. REDIS WIRE KEY STABILITY

Check: opaque keys must exactly match AGENTS.md (`tg:stream:updates` / `teleclient` / `tg:bus:routes` / DL / reload channel).
Result: **PASS — byte-exact.**

`src/Teleframe/Bus/StreamSchema.php:20-30`:
- `STREAM = 'tg:stream:updates'` (line 20)
- `GROUP = 'teleclient'` (line 22)
- `DL = 'tg:stream:dead-letter'` (line 26)
- `RELOAD_CHANNEL = 'tg:bus:reload'` (line 28)
- `ROUTES_KEY = 'tg:bus:routes'` (line 30)

Consumers confirm: `src/Teleframe/Control/AccountUpdateStream.php:12-13` (reads `tg:stream:updates`/group `teleclient`), `src/Teleframe/Bus/RouteTable.php:36` (ReloadChannel), `src/Laravel/config/teleframe.php:258` (`reload_channel => StreamSchema::RELOAD_CHANNEL`). WIP diff references `tg:bus:reload` only as the documented reload bell — no renames.

## 5. PUBLIC BIND KEYS

Check: `teleclient.backfill.scope-resolver`, `teleclient.backfill.ingester`, `teleclient.backup.vault-factory` still fixed.
Result: **PASS — byte-exact.**

- `src/Laravel/Console/BackfillCommand.php:47` `SCOPE_RESOLVER_KEY = 'teleclient.backfill.scope-resolver'`; bound at `src/Laravel/Providers/TeleframeServiceProvider.php:203`.
- `src/Laravel/Console/BackfillCommand.php:50` `INGESTER_KEY = 'teleclient.backfill.ingester'`; bound at `TeleframeServiceProvider.php:224`.
- `src/Laravel/Console/BackupCommand.php:35` `VAULT_FACTORY_KEY = 'teleclient.backup.vault-factory'`; bound at `TeleframeServiceProvider.php:285` (with `$app->bind(..., true)` in-memory fallback at :294).

## 6. WIRE/SCHEMA LAYER GAP

Check: `EncryptedConnection::LAYER` == 227; schema stamp 229; gap intentional, not "fixed".
Result: **PASS.**

- `src/Core/MTProto/Connection/EncryptedConnection.php:38` `public const LAYER = 227;` (used in `firstQueryBody` wrap at :282).
- `composer.json` `extra.telegram-layer` = **229**.
- Gap preserved in both schema files' provenance (`layers.schema 229 / layers.errors 227`) and `schema-manifest.json` (wire-layer 227 recorded). No attempt to unify.

---

## Overall

All six audit points: **PASS / CLEAN**. Zero hard-rule violations in worktree HEAD or the WIP snapshot. No credential material committed; all opaque keys and bind keys byte-stable; wire/schema layer gap intact; generated artifacts correctly marked, valid, and stamped 229. Most severe observations are informational notes only: (a) host-app session recovery narrated in HANDOFF.md:354-367 ties this package to a real credential pair that must stay out of-repo; (b) cosmetic `layer` key asymmetry in `methods-botapi.json`; (c) 3141-file Generated tree relies on `@generated` marker headers for regen gate — unchanged from baseline.