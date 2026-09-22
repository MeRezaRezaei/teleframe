# Verbatim Goals Index — teleframe

Dynamic goal chain per the multi-parallel-nested-subagent-goal-driven-development
skill. The goal PLUGIN holds ONE static infinite goal (anti-stop guard); THIS
file tracks the dynamic goals — each entry quotes the verbatim slice it comes
from, and is check marked `[x]` when its criteria are met, with evidence. The
cycle stops only after THREE consecutive empty next-goal extractions + the
verbatim-vs-reality double check (then the final report goes to
`docs/verbatim-report.md`).

Source of truth for the verbatim: `docs/verbatim.md` (+ `docs/verbatim/` by-day
files). Coverage ledger: `docs/verbatim-coverage.md`.

---

## Cycle 1 — Control/relay chain ("sitting in the middle of telegram and world")

- [x] **C1–C8 Relay terminal shipped end-to-end.** Verbatim slice: *"install
      version b of telegram in this package and let it connect to our system so
      i can see the accounts in action just like what i see in real telegram …
      the person can switch between them."* Evidence: commit `716e7e48` pushed
      (main + origin/main) — tgweb rebaked via `tgweb/.env.production` to dial
      `ws://127.0.0.1:8766/apiws` (worker `worker-CjYj1bZI.js` inlines endpoint
      + api creds), `teleframe:relay --socket=websocket` on 8766 upstream real
      DC `149.154.175.53:443`, upstream abridged `0xef` init fix
      (RelayCommand.php:176, RelayServer.php:61, WebSocketRelayServer.php:72),
      genuine engine-built obfuscated2 client → our relay → real DC returned
      `resPQ 0x05162463` with correct to-client decryption — **live re-verified
      2026-09-21: PASS exit 0** (probe via restarted daemon, 101 + binary echo).
      RelayCommandTest 5 tests / 27 assertions OK; standalone-smoke exit 0
      (48 checks). Live stack: web 8765 `/tg` 200, bridge 200
      `{"ok":true,"account_id":1,"dc_id":1,"bridge":"seated","dialed":false}`.

## Cycle 2 — Vault-scope browser terminal ("what is inside our accounts")

- [ ] **Vault-scope `/apiws` session terminal.** Verbatim slice: *"so we can
      just have a telegram web client to show user what is inside our telegram
      accounts and in the middle we can control what data is passing to the
      client like we can show all accounts related to one user just by passing
      them as accounts the person can switch between them."*
      - Objective: terminate `/apiws` into the managed vault scope — the
        `/tg` browser client logs in as the REAL vault account (id 1724372757 /
        Ana) through OUR relay with zero stock QR/phone login; account switch
        re-seats the same terminal (RelayActiveAccount-scoped).
      - Success criteria: `/tg` renders the vault account's chats logged in via
        our relay (no stock login screen); switching accounts re-seats the WS
        terminal and the browser follows; wire proof = browser-shaped session
        frames decode as the vault EncryptedConnection, not fresh anonymous
        auth.
      - Reality it faces: `716e7e48` pushed (transport done); 
        `WebSocketRelayServer` is a pure byte-proxy (RelayCommand.php:163-172);
        `RelaySessionResolver` / `RelayFactory::bridgeFor` /
        `RelayFrameDialBridge::lazy` are built and documented but **unwired to
        any socket**; harness NO-guard directive (2026-09-21) supplies real
        session + creds; build path traced in `docs/verbatim-report.md`
        (browser-visible gap).