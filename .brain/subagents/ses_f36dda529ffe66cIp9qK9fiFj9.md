# Subagent report `ses_f36dda529ffe66cIp9qK9fiFj9`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f36e27097ffedHDUI2jGZocX9t`
- title: Audit hard rules + credentials (@general subagent)
- started: 2026-09-22T12:41:07Z
- messages: 11
- tokens in/out/reasoning: 70253/6636/35

---

Audit complete. Ledger written to `.ledger/hardrules.md`, status appended.

**Per-point result:**

1. **ZERO-REGEX** — clean. 0 `preg_*` hits in worktree `src/`, WIP `wip/`, or `tracked-diff.patch`. (Aggregate `rg` across all of `src/` returned nothing; Handler/Core zero-reg confirmed.)
2. **CREDENTIALS** — clean. No committed `.env` (only `examples/.env.example`); 256-hex blobs are sha256 manifest pins + MTProto `pq` constants, not secrets; `api_hash` refs are env-reads in opt-in live scripts. WIP `DaemonLiveReseatTest.php:195` asserts no `session_string`.
3. **GENERATED ARTIFACTS** — pass. Both schema JSONs valid, `_generated:true`, mtproto json `layer:229`/`layers.errors:227`; `RpcErrorCatalog.php` + `Generated/**` carry markers; `composer extra.telegram-layer`=229.
4. **REDIS KEYS** — byte-exact: `StreamSchema.php:20-30` → `tg:stream:updates`, `teleclient`, `tg:stream:dead-letter`, `tg:bus:reload`, `tg:bus:routes`.
5. **BIND KEYS** — byte-exact: `BackfillCommand.php:47,50`, `BackupCommand.php:35`, all bound in `TeleframeServiceProvider.php:203/224/285`.
6. **LAYER GAP** — intact: `EncryptedConnection.php:38` LAYER=227, schema 229.

**3 most severe:** none rise to violation. Most notable: (a) `HANDOFF.md:354-367` narrates owner's real session recovery in the host app — informational, no secrets in-repo; (b) `methods-botapi.json` lacks top-level `layer` key vs mtproto file (cosmetic); (c) `schema-manifest.json` records wire-layer 227 (matches design, not drift).
