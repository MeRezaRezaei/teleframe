# Stack restart commands — teleframe-app live harness (2026-09-22)

Recovered from `docs/evidence/2026-09-22-cycle3-e2e.md`, `docs/verbatim-goals.md`,
`docs/verbatim-report.md`, `src/Laravel/Console/RelayCommand.php`, and the harness
`teleframe-app` (config + routes + `.env` key names). The exact launcher
incantations were not preserved verbatim in any doc — each command below is the
reconstruction pinned to file:line evidence; where recovery is impossible the
ambiguity is flagged explicitly. No process was started; nothing here writes or
overwrites `.env`.

**Credentials rule:** session strings are credentials. Every session/`api_hash`
value is supplied by `teleframe-app/.env` and referenced below by **KEY NAME
only** — never print or export the values.

---

## Pre-restart sanity (both were confirmed dead on 2026-09-22)

```bash
ss -ltnp | grep -E ':(8765|8766|8767) '    # expect: empty — else kill the old PIDs first
```

Evidence the stack was dead: `docs/evidence/2026-09-22-cycle3-e3e.md:10-24`
(`ss -ltnp` shows neither 8765 nor 8767 listening; `ps` finds no artisan/teleframe
web daemon).

The tgweb bundle is already rebuilt (2026-09-22 07:54) with
`TELEGRAM_WEB_LIVE_ENDPOINT=ws://127.0.0.1:8767/apiws` + the vault RSA baked
(`docs/evidence/2026-09-22-cycle3-e2e.md:54-71`). **Do not rebuild `tgweb/dist`
to restart the stack.**

---

## 1. Web + dashboard + `/tg` + bridge API — 127.0.0.1:8765

```bash
# workdir: /home/me/Documents/projects/teleframe-app
php artisan serve --host=127.0.0.1 --port=8765
```

- **Env:** none needed on the command line. `teleframe-app/.env` already sets
  `TELEGRAM_WEB_ENABLED=true` (the `telegram_web.enabled` gate,
  `src/Laravel/config/teleframe.php:197`, enforced by
  `TelegramWebController.php:65-67`), `TELEGRAM_WEB_PREFIX=tg` (inert — no code
  consumer; the route path comes from `web.php`), and the session creds under
  key names `TELEGRAM_SESSION_1`, `TELEGRAM_API_ID`, `TELEGRAM_API_HASH`.
- **What this serves:** `Route::telegramWeb()` → `GET /tg/{path?}` SPA from the
  package's `tgweb/dist` (`teleframe-app/routes/web.php:11`,
  `TelegramWebController.php:63-139`; dist path = package root `/tgweb/dist`
  since no `TELEGRAM_WEB_DIST` override, `TelegramWebController.php:125-139`),
  and `GET /teleframe/relay/bridge` → `RelayBridgeController`
  (`teleframe-app/routes/web.php:15`, `RelayBridgeController.php`).
- **Expected first lines / proof:**
  - `INFO  Server running on [http://127.0.0.1:8765].` then per-request
    `INFO  127.0.0.1:<port>  GET /tg  200`.
  - `curl -s -o /dev/null -w "%{http_code}" http://127.0.0.1:8765/tg` → `200`
    (was `000` while down, per the E2E probe table).
  - `curl -s http://127.0.0.1:8765/teleframe/relay/bridge` →
    `{"ok":true,"account_id":1,"dc_id":1,"bridge":"seated","dialed":false}`
    (exact expected payload, `docs/verbatim-goals.md:31-32` and
    `docs/verbatim-report.md:92-93`).
  - `curl -s http://127.0.0.1:8765/tg | grep -c TELEGRAM_WEB_LIVE_ENDPOINT` → ≥1.

**Ambiguity (flagged):** no doc preserves the exact prior web command. These
routes are Laravel-only, and `php artisan serve` is the only mechanism that can
serve them on a fixed port; `--host=127.0.0.1 --port=8765` matches the probed
endpoint exactly. It was not a node/vite server (the harness `frontend/` Angular
app is a separate surface, not the `/tg` probe target).

---

## 2. Vault-terminal relay — 127.0.0.1:8767 (`/apiws`)

```bash
# workdir: /home/me/Documents/projects/teleframe-app
TF_RELAY_PORT=8767 \
TF_RELAY_VAULT_TERMINAL=1 \
TF_RELAY_RSA_KEY=/tmp/orch-waveC/vault-relay-key.pem \
  php artisan teleframe:relay --socket=websocket
```

- **Flags:** `--socket=websocket` is mandatory for the browser leg — it selects
  `WebSocketRelayServer` and is the only socket type that attaches the
  `VaultMtprotoAnswerer` (`RelayCommand.php:50`, `:127`). `--host`, `--once`,
  `--account` are optional (`RelayCommand.php:47-51`); there is only one relay
  account, and `listen_host` already defaults to `127.0.0.1`
  (`teleframe-app/config/teleframe.php:41`). **There is no `--port` option** —
  the port comes from the relay account config.
- **Env — where each piece comes from:**
  - `TF_RELAY_PORT=8767` — harness config reads the account port from this key
    (`teleframe-app/config/teleframe.php:46`, default `8766`). `.env` has **no**
    `TF_RELAY_PORT`, so the port CANNOT be 8767 unless set as a **process-level
    env var** — this is why 8767 (vault) and 8766 (proxy) are two separate
    processes sharing one config file. This is the reconstruction; cite
    `RelayCommand.php:153` (`$port = $account['port'] ?? …`).
  - `TF_RELAY_VAULT_TERMINAL=1` — enabled fallback when the published harness
    config has no `vault_terminal` block: `RelayCommand.php:125` →
    `src/Laravel/config/teleframe.php:234` → the harness omits the block, so the
    env is load-bearing.
  - `TF_RELAY_RSA_KEY=/tmp/orch-waveC/vault-relay-key.pem` — path-or-PEM
    (`RelayCommand.php:129-132` reads the file); the exact path is cited in
    `docs/evidence/2026-09-22-cycle3-e2e.md:31-52` and its fingerprint is
    `7cdc937b43f4e7a3` (= `docs/verbatim-goals.md:92`). File must exist on disk
    (confirmed there). A missing/invalid key aborts **before** binding
    (`RelayCommand.php:133-137`).
  - Session/creds for the ACTIVE vault dispatch are read lazily from
    `teleframe-app/.env` by KEY NAME: `TELEGRAM_SESSION_1` (base64 session,
    `teleframe-app/config/teleframe.php:31`), `TF_DAEMON_API_ID`,
    `TF_DAEMON_API_HASH` (`:33-34`). Never print/export.
- **Expected first log lines:**
  - `INFO  account 1 .......... dc1 websocket listener 127.0.0.1:8767 → upstream 149.154.175.53:443`
    (format observed verbatim for 8766 in `docs/verbatim-report.md:145-146`).
  - `INFO  Relay terminal listening. Ctrl+C to stop.` (`RelayCommand.php:200`).
  - Wire proof (matches the prior PASS): a browser-shaped client dialing
    `ws://127.0.0.1:8767/apiws` gets `resPQ 0x05162463` whose
    `server_public_key_fingerprints[0]` = `7cdc937b43f4e7a3`
    (`docs/evidence/2026-09-22-cycle3-e2e.md:75-79`).

**Ambiguity (flagged):** the exact prior launch (plain vs `nohup`, any `--account`)
is not preserved; the env set above is the minimal set that reproduces the
documented 8767 pass given the published harness config.

---

## 3. Proxy-mode relay — 127.0.0.1:8766 (optional regression / duplication)

```bash
# workdir: /home/me/Documents/projects/teleframe-app
php artisan teleframe:relay --socket=websocket     # TF_RELAY_PORT defaults to 8766
```

- **Env:** none — `TF_RELAY_PORT` default `8766` (`teleframe-app/config/teleframe.php:46`)
  and `TF_RELAY_VAULT_TERMINAL` unset so this stays a pure byte proxy.
  Session envs are not touched by this mode (it only dials Telegram upstream).
- **Expected first log lines:** `INFO  account 1 .......... dc1 websocket listener
  127.0.0.1:8766 → upstream 149.154.175.53:443` then `Relay terminal listening…` —
  exact line quoted in `docs/verbatim-report.md:145-146`. Wire proof: obfuscated2
  `req_pq_multi` through the relay is byte-forwarded and the **real DC** answers
  `resPQ 0x05162463` (`docs/verbatim-report.md:149-163`).
- **Note:** 8766 and 8767 cannot share one process (one account = one listener
  port per process). Run 2 (vault 8767) is the one the baked client dials; 3 is
  needed only to keep the proxy-mode regression warm.

---

## Required vs optional: ingest / daemon / poller

- **NOT required for the `/tg` render + vault-relay path:** none of
  `teleframe:daemon`, `teleframe:ingest`, `teleframe:poll` (all exist in
  `src/Laravel/Console/`, but the E2E never starts them). The vault terminal
  dials Telegram lazily inside the relay process on first RPC
  (`RelayVaultTerminalFactory.php:64-103`), and the bridge only reads config —
  no live ingestion. The Redis bus is off this path too (`CACHE_STORE=database`,
  `teleframe-app/.env`), so no Redis daemon is needed for these three commands.
- **Required pre-condition for real RPC dispatch (after the resPQ handshake):**
  an ACTIVE account must exist or `RelayVaultTerminalFactory::dispatch()` throws
  `"no active account — call RelayActiveAccount::switchTo first"`
  (`RelayVaultTerminalFactory.php:68-70`). Seed it once:
  `POST /api/accounts/{id}/switch` (registered via `Teleframe::routes(prefix: '',
  middleware: ['auth:sanctum'])` under the `api/*` group —
  `teleframe-app/routes/api.php:26`; route at `DashboardRoutes.php:77` →
  `RelaySwitchController`, which calls `RelayActiveAccount::switchTo`). Needs a
  valid Sanctum token (`auth:sanctum`). The DH handshake (resPQ) does **not**
  need it — first RPC does. Same verbatim-goals.md:91 says the E2E asks for the
  switch seeding to happen before the render check.
- **Optional (only for the switch-menu UX, Cycle-3 step 4):** Centrifugo on
  `127.0.0.1:8088` (harness `.env` `TELEFRAME_CENTRIFUGO_URL`,
  `TELEFRAME_CENTRIFUGO_APIKEY`, `TELEFRAME_CENTRIFUGO_SECRET`) backs the
  `account:{id}:updates` presence feed. It is irrelevant to the render + resPQ
  proof, so it is listed as optional here.

---

## Suggested startup order

1. Run command **1** (web 8765); probe `/tg` → 200 and
   `/teleframe/relay/bridge` → `bridge:"seated"`.
2. Run command **2** (vault terminal 8767); probe `ws://127.0.0.1:8767/apiws` →
   resPQ fingerprint `7cdc937b43f4e7a3`.
3. Seed the active account via `POST /api/accounts/{id}/switch` (Sanctum).
4. Optionally run command **3** (proxy 8766) if the proxy-mode regression must
   stay warm.