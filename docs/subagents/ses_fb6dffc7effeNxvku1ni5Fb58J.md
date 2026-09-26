# Subagent report `ses_fb6dffc7effeNxvku1ni5Fb58J`

- agent: `general`
- model: `{"id":"zai/glm-5.3","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_fbb5c792effe20mIAA0Be0SP8b`
- title: Dig: backup+sync branches (@general subagent)
- started: 2026-08-28T16:07:09Z
- messages: 11
- tokens in/out/reasoning: 22250/3090/0

---

# MadelineProto branch archaeology

Common base for all three: `5981c33` — a big MCP-server/event-bus/daemon/RelationalStore foundation (multi-account MCP, Redis EventBus, Revolt daemon, PG/SQLite migration runner). Each branch adds ~14 unique commits on top.

## 1. `sdd/backup` (+t1..t5, merged via 5 merge commits)
- **Design**: file-level backup → Telegram channels. `BackupRunner` scans configured paths (backup sets, pre_command hook, excludes), stream-chunks files, dedups by content sha256, uploads unique chunks; snapshot **manifest** (salt, channel, file list) posted to the channel last.
- **Storage**: `TelegramVault implements VaultInterface` — one private channel **per backup set** (title `madeline-backup:<setId>`), dedicated storage session; `InMemoryVault` fake for tests. Premium detection for 4GB chunks (default 1.9GB).
- **Crypto**: `Crypto.php` — Argon2id (MODERATE) key from passphrase+16B salt, sodium secretstream XChaCha20-Poly1305 stream encryption per chunk, sha256 everywhere.
- **Restore**: `Restorer` = manifest-first recovery ("no index needed") — download manifest msg, fetch chunks, decrypt, rebuild files; `Verifier` re-downloads + hash-checks random chunks. CLI in `bin/madeline-daemon`: `login/status/run/list/restore/verify`; systemd timer units + example config under `tools/systemd/`.
- **Docs**: none on-branch. **Completeness**: high — ~10 test classes incl. CLI smoke. **Verdict**: carry the design (Vault abstraction + content-addressed chunks + manifest-restore is solid); strip the `danog\MadelineProto` namespaces/daemon coupling for the Laravel package.

## 2. `sdd/sync`
- **Problem solved**: Telegram → SQL mirror for watched peers ("store once, shared"). `UpdateHandler` (live `onAny` updates via `TgUpdateForwarder`) upserts/soft-deletes messages, does exact cache invalidation, re-emits to EventBus; `SyncTargets` = which peers to track; `BackfillWorker` + `FetchQueue` = quota-sliced history backfill (50% headroom rule, dead-letter after 5 attempts, offset_id cursor, FLOOD_WAIT-aware). Daemon wiring + `bin/madeline-backfill` CLI.
- **Completeness**: good (unit + E2E `UpdateFlowE2ETest`), but delete-update shape is TODO-marked. **Verdict**: this is an ingestion engine for *your own teleproto-style DB*, not multi-device sync — redesign around your package's update sink; reuse the quota-slicing/backfill-cursor math.

## 3. `v8` — NOT just a rebase container
Holds unique work absent from sdd branches: (a) session **migrator** tool + MCP ApiClient refactor onto Database settings/RelationalStore (`d225c52`, `8243d09`, E2E test); (b) a **competing backup design** ("Gather", spec at `30ba05e`): whole-archive upload (no chunk dedup, no restore in v1), BotFather-provisioned bot+channel, job state machine, staleness `BackupVerifier` + alerts. Divergent from sdd/backup (~1.4k-line diff in `src/Backup` alone) — treat sdd/backup as the more evolved successor (it has encryption, dedup, restore).

**Overall**: carry sdd/backup's vault design + sdd/sync's quota/backfill ideas into the new package; salvage v8's BotFather provisioner & alert-verifier concepts. License note: all files are AGPLv3 MadelineProto headers.
