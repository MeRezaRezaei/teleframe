# Subagent report `ses_fb7519727ffeKqDUdKKfgT7aKl`

- agent: `general`
- model: `{"id":"zai/glm-5.3","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_fbb5c792effe20mIAA0Be0SP8b`
- title: Audit: legacy leftovers (@general subagent)
- started: 2026-08-28T14:03:04Z
- messages: 12
- tokens in/out/reasoning: 24140/6925/0

---

# Audit: teleproto leftover-file report

| Path | Problem | Evidence | Verdict |
|---|---|---|---|
| `.worktrees/mtproto-wire-path/` | Entire pre-hardening tree copy (old `Crypto/DiffieHellman.php`, old Rpc dir, 30 task-brief docs) | `feat/mtproto-wire-path` merged into main, 0 commits ahead; main has 3 newer hardening commits | **DELETE** — `git worktree remove .worktrees/mtproto-wire-path` |
| `config/teleproto.php:36-38,10` | `redis_connection`, `update_stream`, `command_queue_prefix`, `bot_username` keys from Redis-streams era | Zero refs in src/tests/bin (grep: only the config file itself) | **DELETE** keys (BC: note in CHANGELOG) |
| `src/Types/{InputPeer,InputUser,InputChannel,InputContact,InputFile}.php` | Never *called* in prod — only docblocks (`@see`) + tests; `UserAccountScope` duplicates them inline (`:254-258,337-338,409-410`); inconsistent too: Types emit `access_hash` as string, scope as int (registry says `long`) | `rg 'InputPeer::' src/Services src/Methods src/Schema` → 0 hits | **MIGRATE** — make `UserAccountScope` call the helpers (dedupe inline arrays), keep as public DX surface; also drop unused imports at `UserAccountScope.php:9-10` |
| `src/Exceptions/FloodWaitException.php` | Deprecated BC alias; only callers are 2 test lines | `TeleprotoClientTest.php:282`, `UpdatePollerTest.php:68` | **MIGRATE** tests → `Rpc\FloodWaitException`, then **DELETE** alias next release |
| `docs/superpowers/plans/2026-08-28-method-layer-schema-pipeline.md:54` | Refers `bin/extract-botapi-schema.php` — never landed; same doc:263 uses real name `generate-botapi-schema.php` | `ls bin/` | **KEEP** — dated historical plan (immutable record) |

**Verified clean (KEEP):** `InlineKeyboard`/`ReplyKeyboard`/`InputMedia` — real runtime types (`BotClient.php:584,721` instanceof); `MTProto/Client` vs `TeleprotoClient` — wire vs manager, canonical split; `DcMigrationException` — used by `RpcExceptionResolver`+`TeleprotoAuthService`; `UpdateSinkInterface` — 2 implementors; all 5 Console commands registered in provider; `webhook_secret`/`bot_token` used by webhook controller; `bin/live-walkthrough`,`test-me`,`test-e2e`, `examples/` — live dev harnesses.

## Cleanup list (safe-first)
1. `git worktree remove .worktrees/mtproto-wire-path` (+ `git branch -d feat/mtproto-wire-path`)
2. Remove 4 dead keys from `config/teleproto.php`
3. Rewrite 2 test lines to `Rpc\FloodWaitException`; delete `src/Exceptions/FloodWaitException.php`
4. Dedupe `UserAccountScope` inline peer/user arrays → `Types\*` helpers; remove its 2 unused imports
