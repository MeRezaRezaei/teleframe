# Subagent report `ses_f3c9b0b08ffeimoUbUtypdhn81`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3cab5949ffekI0UNi8hsGVg15`
- title: Reconstruct done-work inventory (@general subagent)
- started: 2026-09-21T09:56:08Z
- messages: 25
- tokens in/out/reasoning: 89765/25717/0

---

Wrote `docs/what-has-been-done.md` (112 lines, sections in required order):

1. Repo at a glance · 2. Done by layer (MTProto wire, Schema+Methods, Services/Laravel, Exceptions, Consumer modules, Handler substrate, Control C1–C8 table, Storage S1–S11, tgweb-patches) · 3. Done by timeline · 4. Verification evidence · 5. Known gaps / not done · 6. Next steps.

Claims I am NOT confident about (verify these):

1. **Proxy tunneling** — `verbatim-report.md` says `StreamSocket` proxy is `@todo`/inert, but commit `f64b3da2` claims SOCKS5 + HTTP CONNECT implemented. One is stale; read `src/Core/MTProto/Transport/StreamSocket.php`.
2. **Deep MTProto PSR-3** — report/handoff says "next extension point, not wired", but 09-16 commits `e531f346`/`54ba2118`/`e8562508`/`0fb20111` claim it wired through Client/EncryptedConnection/StreamSocket/FrameCodec/auth-key. Needs source read.
3. **`composer verify` scope** — docs say it includes regeneration idempotence, but `composer.json` scripts.verify is only `@test` + `@stan`. Idempotence may live in a suite test.
4. **AGENTS.md artifact paths drifted** — it cites `schema/methods-*.json`, `schema/config/…`, `generated/**`; actual files are `src/Schema/schema/`, `src/Schema/config/`, `src/Schema/Generated/`, `src/Teleframe/Mirror/Models/`.
5. **Test numbers** (1335/16294/8, PHPStan 526, smoke 45, Pg 11/144) copied from docs/handoffs — not re-run (forbidden).
6. **Storage W1–W9 ↔ S-number mapping** and "verbatim origin 2026-09-03" taken from the coverage/plan docs, not each re-verified against commits (`git` root is actually 2026-08-27, Teleproto).
7. Branch state verified live: HEAD `1b28bcc9`, `main` is 3 commits ahead of `origin/main` (the older C7 handoff said 5 — since pushed).

No `src/` files touched; only the one new doc written.
