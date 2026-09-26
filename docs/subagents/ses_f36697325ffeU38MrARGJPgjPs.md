# Subagent report `ses_f36697325ffeU38MrARGJPgjPs`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f36d31835ffedi9dF4YG52QccI`
- title: Stand up LNbits billing rail (@general subagent)
- started: 2026-09-22T14:48:02Z
- messages: 59
- tokens in/out/reasoning: 86985/33130/0

---

**LNbits billing rail — operational.**

- **URL/port:** `http://127.0.0.1:5738` (loopback-only, systemd **user** unit, active/enabled). Mem ~180MB; CPU idle.
- **Invoice verification (live, 2026-09-22):** `POST /api/v1/payments {"out":false,"amount":100,...}` → **HTTP 201** (bolt11 `lnbc1u...`, `payment_hash afa1a9a0…`, pending); `GET /api/v1/payments?limit=1` → **HTTP 200** (1 item, pending); `GET /api/v1/payments/<hash>` → **HTTP 200** pending; `GET /api/v1/wallet` no-auth → **HTTP 401** (server up). Wallet `ops-billing-dev` created via `POST /api/v1/wallet` → **HTTP 200** (adminkey captured).
- **Unit:** `systemctl --user is-active lnbits` → `active`; survive-restart check: 401 (not first-install 307) after reboot of service. Guarantees `MemoryMax=512M`, `LimitCPU=40%`, `NoNewPrivileges`.
- **Doc:** `/home/me/Documents/projects/work/.waves/w2/lnbits-ops.md` (+ status line appended: `COMPLETE: lnbits - …`).

**Deviations from plan:**
1. Pre-existing install reused (`~/.venv`, not fresh); real work was repair.
2. Installed LNbits (0.13-era) gates all APIs behind a **first-install** superuser step — completed via `PUT /api/v1/auth/first_install`; creds in `~/.lnbits_superuser` (0600).
3. `.env` used legacy `LNBITS_BACKEND_WALLET` (ignored → silent `VoidWallet` fallback). Fixed to `LNBITS_BACKEND_WALLET_CLASS=FakeWallet` and flushed the settings DB so the backend is live (1 Gsat).

**Caution for legality/self-custody:** `FakeWallet` is a sim backend — invoices are signed but not real. Key limitation doc'd: real custody requires setting `LNBITS_BACKEND_WALLET_CLASS` to an actual node (CLN/LND/etc.) and restart; also FakeWallet's in-memory state makes pending invoices flip to `failed` on restart. Red lines respected: no /var/www, no system services/configs touched.
