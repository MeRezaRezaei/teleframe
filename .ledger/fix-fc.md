# FIX-FC — transport/backup hardening (W-24, W-25, W-26)

Agent: fc (transport lane). Worktree `/home/me/Documents/projects/teleframe-inspect`
(branch `inspection/2026-09-22-senior-test`, HEAD 6de04a7e). Main tree read-only.

## W-24 (security) — StreamSocket TLS peer verification ON by default

- `src/Core/MTProto/Transport/StreamSocket.php`
  - Replaced the hard-coded `verify_peer=false, verify_peer_name=false` ssl
    context with `tlsContextOptions(?string $cafile)` = `verify_peer:true +
    verify_peer_name:true` (+ `cafile` when a PEM bundle is given, else PHP's
    default CA store).
  - Explicit opt-out `TF_INSECURE_TLS=1|true|yes|on` (case-insensitive) keeps
    proxy-tunneled dev against self-signed endpoints; unset/anything-else =
    verified. `createConnection()` gained a trailing `?string $cafile = null`.
  - TLS still wraps only the tunneled target stream
    (`stream_socket_enable_crypto` after the CONNECT/SOCKS5 handshake); the
    proxy hop stays plain TCP.
- Tests: `tests/Core/MTProto/Transport/TransportW24Test.php` — default
  context verified (system store + null cafile), cafile applied when given,
  every truthy opt-out value flips both flags, unrecognized values keep
  verification on, no cross-test env poisoning.

## W-25 (security) — WebSocket frame length capped at the codec

- `src/Core/MTProto/Transport/WebSocketFrameCodec.php`
  - `MAX_FRAME_LENGTH = 16777216` (16 MiB) documented const; a declared
    length > MAX — or a 64-bit field that overflowed to negative/float — is
    rejected from the header alone, **before any body byte is buffered**
    (`WebSocketFrameTooLargeException`, strait-mapped to RFC6455 close code
    1009). `closeFrame()` builds the conformant 1009 close reply.
- Tests: `tests/Core/MTProto/Transport/TransportW25Test.php` — oversized
  declared length (and masked variant) → 1009 with no body byte; 64-bit
  wrap values rejected; boundary (exactly 16 MiB) frame parses; small /
  16-bit-length / masked frames still round-trip; close-frame builder shape +
  out-of-range code rejection.

## W-26 (medium) — backup vault: no plaintext metadata, 0700 restore, symlink-proof writes

- `src/Teleframe/Backup/TelegramVault.php`
  - Manifest posts are now AEAD-SEALED: `TBMANIFEST1:` + base64 of an
    XChaCha20-Poly1305 blob keyed by a channel-scoped domain key
    (`manifestKey()` = generichash over `MANIFEST_STREAM_KEY_CONTEXT` +
    channel access hash). Plaintext JSON (paths/salts) never appears as
    channel text; a fresh ciphertext header per run breaks cross-backup
    correlation. Chunk **file names** stay the content hash (prune-GC
    keep-set depends on it) but the redundant plaintext-hash **caption** is
    dropped for a benign `CHUNK_CAPTION`.
  - `putChunk()/getManifest()` getLatestManifest() decrypt path updated.
- `src/Teleframe/Backup/Restorer.php`
  - `ensureRestoreDir()` creates dirs 0700 (recursive mkdir 0700 + chmod
    0700 on exactly the dirs this restore created); restored files chmod 0600.
  - `assertWriteTargetSafe()` lstat-walks every component from the target
    down, refusing any symlink in the chain and a directory standing where a
    file must land — the pre-existing `..`/abs/NUL traversal rejection
    (:85-97) is kept.
- Tests: `tests/Backup/BackupW26Test.php` — manifest text never contains
  paths/salt/raw JSON and round-trips; two identical manifests differ on
  channel; tampered sealed manifest fails loud; chunk name stays the hash
  while the caption does not; 0700/0600 modes on restore; symlink-as-parent,
  symlink-as-final-destination, and symlink-outside write-through all
  refused; a directory at the write target refused; a pre-existing regular
  file is overwritten (restore semantics).
- `tests/Backup/TelegramVaultTest.php` updated to the sealed-manifest
  contract (marker kept, plaintext never on-channel, caption benign).

## Test wiring (worktree hermeticity)

`vendor/` is a symlink to the **main tree**, so the Composer autoloader maps
`MeRezaRezaei\Teleframe\*` to the main tree's pre-fix src. Each touched test
pins THIS tree's sources before any body autoloads them via the established
shared bootstrapper (`setUpBeforeClass` → `tests/Schema/FixesAutoload.php`,
same pattern as W-01/W-42 suites).

## Evidence

- `vendor/bin/phpunit` on touched tests (W24/W25/W26/TelegramVaultTest):
  **OK 40 tests, 448 assertions** (also each suite in isolation).
- `--testsuite Backup`: OK 108 tests / 617 assert, 1 live-skips.
- `--testsuite Core`: fails ONLY in FB's in-progress W-02/W-08 lanes
  (RelayRsaKeyW08Test, RelayAuthW02Test, VaultMtprotoAnswererTest) — not my
  file set; pre-existing worktree state.
- Regression: `WebSocketFrameCodecTest` OK (12), `tests/Core/Wire/` OK (168).
- `php -l` clean on all 8 touched files.
- `phpstan` level 5 (config `phpstan.neon.dist`): **[OK] No errors** on the 4
  touched src files.
- Zero-regex: `rg preg_` → no hits in `src/Core/`, `src/Teleframe/Handler/`,
  or any touched file.

## File set (contract)

`src/Core/MTProto/Transport/StreamSocket.php`, `WebSocketFrameCodec.php`,
`src/Teleframe/Backup/TelegramVault.php`, `Restorer.php` +
`tests/Core/MTProto/Transport/TransportW24Test.php`,
`TransportW25Test.php`, `tests/Backup/BackupW26Test.php`,
`tests/Backup/TelegramVaultTest.php`. No other files touched.