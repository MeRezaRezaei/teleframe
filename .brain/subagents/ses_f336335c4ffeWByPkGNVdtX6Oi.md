# Subagent report `ses_f336335c4ffeWByPkGNVdtX6Oi`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f36e27097ffedHDUI2jGZocX9t`
- title: Fix W-24 W-25 W-26 transport security (@general subagent)
- started: 2026-09-23T04:53:42Z
- messages: 47
- tokens in/out/reasoning: 75558/28516/0

---

All three findings fixed, verified, and recorded.

**W-24 — StreamSocket TLS** (`src/Core/MTProto/Transport/StreamSocket.php`): replaced hard-coded `verify_peer=false` with `tlsContextOptions(?cafile)` = verified default (`verify_peer+verify_peer_name:true`, optional CA bundle), explicit `TF_INSECURE_TLS=1` opt-out (default off); TLS still wraps only the tunneled stream, never the proxy hop.

**W-25 — WS frame cap** (`WebSocketFrameCodec.php`): documented `MAX_FRAME_LENGTH` (16 MiB); oversized/overflowed declared lengths rejected from the header before any body is buffered via `WebSocketFrameTooLargeException` carrying close code 1009; `closeFrame()` emits the conformant 1009 reply.

**W-26 — Backup vault** (`TelegramVault.php`, `Restorer.php`): manifests AEAD-sealed (XChaCha20-Poly1305, channel-scoped key) — plaintext paths/salts never reach the channel, fresh header per run; chunk captions de-hashed; restore mkdir/chmod 0700, files 0600, symlink write-through refused (lstat walk) while traversal rejection kept.

**Verification**: touched tests (TransportW24/25, BackupW26, TelegramVaultTest) OK — 40 tests/448 assertions; Backup suite 108 OK; regression slices clean; `php -l` clean on all 8 files; phpstan level 5 `[OK] No errors`; zero `preg_` in `src/Core`/`src/Teleframe/Handler`. Tests pin the worktree src (vendor symlink) via the shared `FixesAutoload` bootstrapper. Recorded `.ledger/fix-fc.md`; appended `COMPLETE: fc - 2026-09-23`.
