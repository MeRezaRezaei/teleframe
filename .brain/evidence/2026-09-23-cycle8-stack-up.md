# Cycle-8 stack-up evidence — 2026-09-23

Environment-half of the Cycle-8 goal: the live stack (web `/tg` on 8765 +
vault-terminal relay on 8767) is UP and wire-proven for the browser-visible
E2E. Verdict: **RUNNING**. No code in `src/` was modified; only this evidence
file, `/tmp` probe outputs, and two detached processes.

## Launch commands + prior-artifact reconciliation

Prior `/tmp/orch-waveC/` artifacts (old `vault-relay-key.pem`, probe scripts)
are **gone** — `/tmp/orch-waveC` does not exist anymore. Rediscovered the stack
already partially live and the key relocated:

- Vault RSA key moved to `teleframe-app/storage/private/relay-vault-key.pem`
  (documented in `docs/evidence/2026-09-22-relay-fake-auth-shim.md:74`).
  Public PEM `/tmp/relay-vault-public.pem` **matches** the private key
  (`openssl pkey -pubout` diff = empty). FP = **`682211241910461304`** (LE read
  of `fingerprintBytesOf`), **not** the old `7cdc937b43f4e7a3` from the deleted
  key. The baked client agrees — see bundle check below.
- Relay on 8767 was **already running** (pid 1939814, since Sep 22 16:00:43),
  launched `php artisan teleframe:relay --socket=websocket` with
  `TF_RELAY_PORT=8767`, `TF_RELAY_VAULT_TERMINAL=1`,
  `TF_RELAY_RSA_KEY=…/storage/private/relay-vault-key.pem` (confirmed from
  `/proc/1939814/environ`). Left as-is.
- Web on 8765 was **down**; booted with:
  ```bash
  # workdir: /home/me/Documents/projects/teleframe-app
  setsid nohup php artisan serve --host=127.0.0.1 --port=8765 > /tmp/tgweb-8765.log 2>&1 < /dev/null &
  ```

## tgweb bundle (dist) — current, no rebuild needed

Grepping `dist/index.html` for the baked globals now finds **0** — the build
evolved and moved them into `relay-bootstrap.js`, which `index.html:60` loads
directly. Served bundle check (Sep 22 build, matches live serve):

| Check | Result |
| --- | --- |
| `dist/relay-bootstrap.js:1` | `globalThis.TELEGRAM_WEB_LIVE_ENDPOINT='ws://127.0.0.1:8767/apiws'` |
| `dist/relay-bootstrap.js:2` | `globalThis.TELEGRAM_WEB_RELAY_SERVER_KEY='682211241910461304:…:65537'` |
| live `/tg` body | contains `relay-bootstrap.js` (1 match) |
| live `/tg/relay-bootstrap.js` | same two globals, FP `682211241910461304` |

Client and relay agree on the vault FP, so the bake is internally consistent
and reflects the latest patch set. **No rebuild executed.**

## Live process states

```
667817  1  php artisan serve --host=127.0.0.1 --port=8765       (web wrapper)
667848  parents nohup  /usr/bin/php8.3 -S 127.0.0.1:8765 …       (http listener)
1939814 1  php artisan teleframe:relay --socket=websocket        (vault? 8767, pre-existing)
```

`ss -ltnp`: `127.0.0.1:8765` LISTEN (php8.3), `127.0.0.1:8767` LISTEN (php).

## Web leg — 8765

```bash
curl -s -o /dev/null -w "%{http_code}" -L http://127.0.0.1:8765/tg
```
→ **200** (bare `/tg` 301→`/tg/` is Laravel's normal trailing-slash redirect,
verified with `-L`).

```bash
curl -s http://127.0.0.1:8765/teleframe/relay/bridge
```
→ `{"ok":true,"account_id":1,"dc_id":1,"bridge":"seated","dialed":false}`

## Wire probe — 8767 vault terminal

Probe: `/tmp/tg-browser-probe-shim.php` (browser-shaped GramJS-style
obfuscated2→WS→abridged client; engine bytes, same connection throughout),
run from the engine repo root. Exit **0**. Full output tail:

```
=== tg-browser-probe ===
relay       : ws://127.0.0.1:8767/apiws
expected fp : 682211241910461304  (fingerprintBytesOf(vault public PEM), LE-read)
--- connect + segment DH (browser-shaped) ---
PASS  obfuscated2 header sent (abridged tag, dc id=1)
      resPQ pq=6619237  server_fp=682211241910461304  matches vault PEM (relay identity confirmed)
PASS  tcp+ws/101 upgrade, Sec-WebSocket-Protocol binary echoed
PASS  DH seated (req_pq_multi -> req_DH_params -> set_client_DH_params -> dh_gen_ok, new_nonce_hash1 verified)
      session_id=8988094356210121620, authKey=256 bytes
PASS  step a help.getConfig -> config  (expect config, gateway config)
PASS  step b updates.getState -> updates.state  (expect updates.state, checkAuthorization gate)
      fields: _=updates.state, pts=164538, … unread_count=39711
PASS  step c users.getUsers -> user id=1724372757 self=true  (root Vector<User> round-trips)
PASS  step d users.getFullUser -> users.userFull  (self profile)
PASS  step f auth.exportLoginToken -> auth.loginToken  (expires=…, token=32 bytes)
PASS  step e ping_delay_disconnect -> pong ping_id_echo=ok
done            exit=0
```

**RPC count: 5 real protocol RPCs + 2 service methods** — `req_pq_multi`
(resPQ), `help.getConfig`, `updates.getState` (real vault dispatch, pts=164538),
`users.getUsers`, `users.getFullUser`, `auth.exportLoginToken` (local shim
answer), `ping_delay_disconnect`. Relay log confirms real upstream dispatch on
`help.getConfig`/`updates.getState`/`users.getFullUser` with `connection.call …
phase=done` and local-table answers on `users.getUsers`/`auth.exportLoginToken`.

## Verdict

**RUNNING.** Web `/tg` = 200, bridge = seated, vault terminal answers DH with
the vault RSA FP baked into the served client, and all browser-hydration RPCs
succeed. FP is `682211241910461304` (current key) — the documented
`7cdc937b43f4e7a3` belongs to the deleted `/tmp/orch-waveC` key and is
obsolete. Browser-visible render remains the human-in-browser step; the wire
leg is fully proven. PIDs: web 667848/667817, relay 1939814 (pre-existing).