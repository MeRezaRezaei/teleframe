# Subagent report `ses_f3874171dffeEsQnychTPlyn7D`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3cab5949ffekI0UNi8hsGVg15`
- title: Extract next verbatim goal (@general subagent)
- started: 2026-09-22T05:17:10Z
- messages: 6
- tokens in/out/reasoning: 67377/6041/0

---

Based on my review of the sources, here is the extraction.

---

## Next dynamic goal — append to `docs/verbatim-goals.md`

**Browser-render E2E: `/tg` shows the real vault accounts through the relay terminal (Cycle 2 carry-over).**

- **Verbatim slice** (session `ses_f4260557fffeSUyt2I4Ljtn4La` / 2026-09-17, `docs/verbatim/2026-09-17-update-state-backfill-full-history.md:12`): *"so we can just have a telegram web client to show user what is inside our telegram accounts and in the middle we can control what data is passing to the client like we can show all acounts related to one user just by passing them as accounts the peroson can switch between them … i need you to install version b of telegram in this packae and let it connect to our system so i can see the accounts in action just like what i see in real teelgram."*
- **Objective:** complete the staged carry-over (goals-index Cycle 2 entry) — bake `tgweb` WITH the 0002 server-key patch, point the browser at a vault-terminal relay (`TF_RELAY_VAULT_TERMINAL=1` + `TF_RELAY_RSA_KEY`), dispatch real RPCs through `RelayTerminal` against the real vault session, verify account-switch UX via the existing `RelayPresenceController`/`RelaySwitchController` endpoints.
- **Success criteria:** `/tg` renders the vault account's chats with NO stock QR/phone login; wire proof = browser RPCs (e.g. `messages.getDialogs`) decode against the vault EncryptedConnection with key fingerprint `7cdc937b43f4e7a3` (vault RSA, resPQ-proven live 2026-09-22); switching via `POST accounts/{id}/switch` re-seats the terminal (generation bump, `VaultMtprotoAnswererTest` loopback) and `/tg` follows — browser-visible, not just wire.
- **Reality:** commits `cb626a17` + `e6232752` (vault terminal, wiring, patch) and `716e7e48` are pushed; `VaultTerminalLiveTest` exists but is live-gated/skipped; `WebSocketRelayServer` is a pure byte-proxy (`RelayCommand.php:163-172`); harness `teleframe-app` is guard-free per the 2026-09-21 operator directive (`docs/verbatim.md` line 191) with a real managed vault session — the E2E is fully actionable now.
- **Why before the backup/storage directive:** it is the documented "next goal" already carrying the Chain's final unproven link — the user-visible payoff of "sitting in the middle" — while the 2026-09-20 14:30 GDPR backup directive (minio-bucket facade, eviction, 4GB chunking, RabbitMQ/Temporal) is a separate new cycle that must not start mid-chain; the browser-render gap is strictly smaller and everything it needs already exists.
