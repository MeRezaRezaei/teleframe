# Subagent report `ses_fb57cc588ffet4fd7Sz8TQ5G3C`

- agent: `general`
- model: `{"id":"zai/glm-5.3","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_fbb5c792effe20mIAA0Be0SP8b`
- title: P4 final review (@general subagent)
- started: 2026-08-28T22:35:09Z
- messages: 11
- tokens in/out/reasoning: 27272/5828/0

---

**P4 final review — evidence: commits a1c7e88…aa3274d, all 8 src/Backup files + command + config + docs + CHANGELOG read; 300-test/phpstan gates controller-verified.**

**Load-bearing: sound.** Traversal guard real (Restorer.php:85-97, pre-pass, tested w/ `../pwned.txt`); wrong passphrase loud (VaultCrypto.php:110 → `Decryption failed`); verifier keyless-availability semantics honestly documented (docs/backup.md:91-101); scope seam compiles — all 7 scope methods exist, provider wires driver→SCOPE_RESOLVER_KEY→`TelegramVault::forScope`; e2e tmpdir test real (byte-identical restore, dedup=0 second run); determinism via ksort+salt reuse; missing-chunk + corrupt + decoy-name paths tested.

**Fix list:**
- **I1** Plan.md:26 promised a live-gated test (`TELEGRAM_CLIENT_LIVE`); none exists (grep=0 across tests/). Real scopeApi closures — upload part loop (TelegramVault.php:235-263), downloadDocument (:348-383), sentMessageId (:270-287) — have zero execution anywhere; docs/backup.md doesn't disclose this. Fix: add live-gated smoke or document "telegram driver untested beyond wiring" in Limits.
- **I2** Passphrase rotation is a data-loss trap: dedup keys on plaintext hash, not key (BackupRunner.php:87-94), so a new passphrase silently reuses old-key ciphertext; restore then fails wholesale. Docs must mandate "new passphrase ⇒ new set id/channel"; currently unstated.
- **M** Plaintext-hash chunk names let a channel reader confirm guessed content (CAS confirmation leak); fork did the same; severity low (private channel, per-set) — one line in docs/backup.md security notes.
- **M** TelegramVault.php:15 docblock says "ciphertext hash" — names are plaintext hashes (docs/backup.md:19 correct); fix docblock.
- **M** Orphaned chunks (files deleted between runs) are never GC'd — add to Limits.
- **M** Fork `sdd/backup` not fetchable in this repo (`invalid object name`) — port-fidelity rests on task reports; params match plan; note in docs.

**Verdict: fix list** — I1/I2 are docs-and-one-test sized; nothing architectural. Close after those, then P5 gate opens.
