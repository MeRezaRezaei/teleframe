# Subagent report `ses_f38197ad9ffeK88h5I9liG471n`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3cab5949ffekI0UNi8hsGVg15`
- title: Stack restart command recon (@general subagent)
- started: 2026-09-22T06:56:08Z
- messages: 23
- tokens in/out/reasoning: 52460/19333/0

---

Delivered: `docs/evidence/2026-09-22-stack-restart.md`. The LSP noise is pre-existing (per AGENTS.md, stale-autoload; I touched no code).

## Summary

Three restart commands, all run from `/home/me/Documents/projects/teleframe-app`:

1. **Web + `/tg` + bridge on 8765** — `php artisan serve --host=127.0.0.1 --port=8765`. No extra env (`TELEGRAM_WEB_ENABLED=true` already in `.env`; `TELEGRAM_WEB_PREFIX` inert). Proof: `/tg` 200 + `/teleframe/relay/bridge` → `bridge:"seated"`.
2. **Vault-terminal relay on 8767** — `TF_RELAY_PORT=8767 TF_RELAY_VAULT_TERMINAL=1 TF_RELAY_RSA_KEY=/tmp/orch-waveC/vault-relay-key.pem php artisan teleframe:relay --socket=websocket`. No `--port` flag exists (RelayCommand.php:153); port is config-driven, so `TF_RELAY_PORT` must be a process env. Proof: listener line for 8767 + resPQ fingerprint `7cdc937b43f4e7a3`.
3. **Proxy relay on 8766 (optional regression)** — same command w/o vault env (`TF_RELAY_PORT` defaults 8766). Separate process from #2.

Not required: daemon/ingest/poll, Redis. Required precondition: seed ACTIVE account via `POST /api/accounts/{id}/switch` before first RPC (`RelayVaultTerminalFactory.php:68-70`).

**Ambiguity flagged:** exact prior incantations aren't preserved anywhere; both web-serve and the 8767 env set are reconstructions pinned to file:line evidence (RelayCommand.php, harness config/teleframe.php:40-50, cycle3-e2e + verbatim-report). Sessions referenced by key name only.
