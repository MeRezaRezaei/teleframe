READ-ONLY audit of crypto/seal policy in PHP package /home/me/Documents/projects/teleframe. Work dir: that repo.

SCOPE (read these, do not sweep the repo):
- /home/me/Documents/projects/teleframe/src/Teleframe/Store/StreamSealer.php
- /home/me/Documents/projects/teleframe/src/Teleframe/Store/ManifestMac.php
- /home/me/Documents/projects/teleframe/src/Teleframe/Store/ChannelRegistry.php
- /home/me/Documents/projects/teleframe/src/Teleframe/Store/StoreService.php (grep for assertTargetSealPolicy, seal, passphrase, put, putFromJob, uploadInline, replay, reclaim, prune)
- /home/me/Documents/projects/teleframe/src/Teleframe/Store/Queue/UploadJob.php
- /home/me/Documents/projects/teleframe/src/Teleframe/Store/Queue/AmqpUploadQueue.php

ANSWER, each claim with file:line:
1. `assertTargetSealPolicy` — find its definition and EVERY call site. Is it invoked on EVERY write path (inline upload, queued UploadJob/AMQP worker, replay/resync, reclaim, prune/restore) or only some? List which paths SKIP it. For each skip: can readable plaintext reach a shared group without the check?
2. Passphrase comparison: is it constant-time (hash_equals) or variable-time (===, strcmp)? file:line.
3. Key derivation: real KDF (salt + iteration count, e.g. hash_pbkdf2 / Argon2 / scrypt) or something weak (single hash/md5/sha1 of passphrase, no salt)? Report salt source, whether salt is per-object, iteration count if any. file:line.
4. Does an EMPTY passphrase mean "unencrypted" by design? Is that documented somewhere an operator would actually see (config, doctor command output, README, console command help)? name the file:line where an operator would see it, or say NO SUCH PLACE.
5. Any nonce/IV reuse or reuse of the same derived key/IV across objects or messages in StreamSealer/ManifestMac? file:line.

HARD CONSTRAINTS (absolute):
- READ-ONLY. Do NOT write, edit, create, delete any file. No git add/commit/push/checkout/stash. Do not touch AGENTS.md.
- src/Teleframe/** and src/Core/** are STRICTLY ZERO-REGEX — do not propose regex fixes there.
- Passphrases/key material are SECRETS: never print a real value, never read .env, never write a passphrase anywhere.
- Do NOT run the full test suite or `composer verify`. Do not start S3, any background process, socket, or network call.
- EVERY command must have a real timeout, e.g. `timeout -k 5 30 grep ...`.
- Never ask a question — decide and report.

If a suspicion clears at the call site, SAY SO explicitly (a false positive avoided is a result).

REPORT FORMAT: numbered 1-5, each bullet `file:line` + verdict OK/HIGH/CRITICAL. Then one line: NUGGETS. No praise, no narrative. Be terse.

I'll read the files in scope.

## 1. `assertTargetSealPolicy` — coverage

- Definition: `src/Teleframe/Store/StoreService.php:1590` — only 2 call sites in the whole repo.
- Checked: inline upload via `put()` → `StoreService.php:148` (before source resolve/upload). **OK**.
- Checked: queued worker replay `putFromJob()` → `StoreService.php:197` (explicitly before `uploadInline`, comment names the enqueue-then-configure hole). **OK**.
- Checked: `uploadInline()` itself (`StoreService.php:1333`) does NOT re-check — safe today only because both callers check; a third caller would be unguarded. **LOW** (fragile-by-construction).
- **SKIPPED: `publishByReference()` → `StoreService.php:487`, wire call at `StoreService.php:503`.** It posts an already-stored document to an arbitrary caller-supplied `$targetPeer` with no seal-policy consult. For a raw-mode object the referenced document *is* the readable plaintext (document name = plaintext sha256, `StoreService.php:1404`). **Can readable plaintext reach a shared group without the check? YES.** Reachable from the CLI: `TstoreCommand.php:227` (`teleframe:tstore publish`, `--peer`/`source` arg, no passphrase option at all). **HIGH** — the seal rule the class documents for groups is not enforced on the one path that can deliberately target an arbitrary peer.
- Additional gap in the check itself: `assertTargetSealPolicy` (`StoreService.php:1592`) asks the **bucket's configured** target (`TelegramStoreChannel::peerTarget()`, `TelegramStoreChannel.php:793`), never the actual destination. Fine for `put`/`putFromJob` (destination == configured target, `TelegramStoreChannel.php:767`), wrong for any path taking an explicit peer. **HIGH** (same root cause as above).
- Not applicable / no object bytes written (no plaintext exposure): `reclaimLocal()` `StoreService.php:658` (local unlink only), `prune()` `StoreService.php:1059` (cache evict), `verify()` `StoreService.php:1020`, `syncRegistry()` `StoreService.php:387`, `indexDataChannel()` `StoreService.php:432`, `archiveMessageMedia()` `StoreService.php:956`, `delete()` `StoreService.php:347`. **OK** — nothing skipped that needed it.
- False positive avoided: `AmqpUploadQueue::consume()` (`AmqpUploadQueue.php:115`) does not check the policy itself, but its handler is always `putFromJob` (`TstoreCommand.php:378`), which checks. **OK.**
- False positive avoided: sealed jobs can never ride the queue (`UploadJob.php:137` throws; `toArray()` ships `has_passphrase` only, `UploadJob.php:105`), so a queued job is raw-or-refused and `putFromJob`'s check covers it. **OK.**

## 2. Passphrase comparison

- No passphrase comparison exists anywhere — no `===`/`strcmp` on a passphrase to report. The only secret-derived comparisons are constant-time: `ManifestMac::verify()` → `hash_equals($expected, $actual)` at `ManifestMac.php:141`; whole-object hash at `StoreService.php:1741`. **OK.**
- Note: passphrase equality is decided *indirectly* — a wrong passphrase yields a key that fails the MAC at `ManifestMac.php:141`, which is the intended design.

## 3. Key derivation

- `StoreService.php:93-96` → `VaultCrypto::deriveKey()` → `sodium_crypto_pwhash`, Argon2id13, **opslimit MODERATE (3 passes), memlimit MODERATE (256 MiB)**, 32-byte out: `src/Teleframe/Backup/VaultCrypto.php:63-70`. **OK** — real KDF, no weak hash.
- Salt: `random_bytes(16)` default (`StoreService.php:92`), drawn **per object** at `StoreService.php:1343`, hex-encoded into the manifest (`StoreService.php:1360`); `deriveKey` enforces exactly 16 raw bytes (`VaultCrypto.php:57`). **OK**.
- Key scope: one key per object, reused across that object's chunks — safe because each chunk gets a fresh `StreamSealer` + `init_push` random 24-byte header (`StoreService.php:1453-1459`, `StreamSealer.php:54`). **OK**.
- Weak spot: injected `$keyDeriver`/`$saltProvider` are unvalidated callables (`StoreService.php:84-96`) — a host binding `fn($p,$s) => hash('sha256',$p)` would be silently accepted. Only reachable via host code, not input. **LOW**.
- Weak spot: `keyFor()` at `StoreService.php:1693` passes `$manifest->saltHex() ?? ''`; a hostile manifest with no salt yields `hex2bin('')`→ length-mismatch exception, so it fails closed, but as an `InvalidArgumentException` rather than the RPC-shaped error. **LOW**.

## 4. Empty passphrase ⇒ unencrypted by design

- Not a silent downgrade: `put()` refuses sealed mode with a null/empty passphrase (`StoreService.php:144-146`). Empty passphrase only means "you never asked for sealed", i.e. `--mode raw`, which is the **CLI default** `TstoreCommand.php:66` (`{--mode=raw : raw|sealed}`). **This is the operator-visible place** — and it is the first thing `teleframe:tstore --help` prints.
- Documented for operators: `docs/store.md:33` ("`put --mode raw` posts plaintext chunks; a user who can read the channel can download and reassemble"), `docs/store.md:7-8`, `docs/usage/integration.md:292` ("`''` = raw mode by default"), `docs/usage/store-backup.md:111`. **OK — documented where an operator sees it.**
- Gap: the seal rule for shared groups is documented in config prose (`src/Laravel/config/teleframe.php:518-524`) and `PeerTarget.php:27-28`, but `teleframe:doctor` says nothing about store seal posture (`DoctorCommand.php` has no tstore/seal branch — grep-confirmed). **LOW**.
- Real friction, not just docs: `tstore.passphrase` is documented as the "default object passphrase" (`docs/usage/integration.md:292`) but is read by **nothing** on the put path — it is a legacy alias for the *backup* manifest (`TeleframeServiceProvider.php:1033`), while the put path reads a differently-named env, `TELEGRAM_TSTORE_PASSPHRASE` (`TstoreCommand.php:754`). An operator who sets `TELEFRAME_TSTORE_PASSPHRASE` gets raw-mode puts with no warning. **HIGH** (silent plaintext-to-channel, config/doc drift).

## 5. Nonce / IV / key reuse

- `StreamSealer::startSeal()` → `sodium_crypto_secretstream_xchacha20poly1305_init_push` (`StreamSealer.php:54`) — libsodium generates a fresh random 24-byte header (the nonce+key schedule) per chunk-document; a new `StreamSealer` is constructed per chunk (`StoreService.php:1453`). **No nonce reuse. OK.**
- One object key shared by chunk secretstreams *and* the manifest MAC (`StoreService.php:1367` reuses `$key` from `:1344`) — different primitives, domain-separated by the `'teleframe-store:manifest-mac:v1:'` context prefix (`ManifestMac.php:43`, `:72`). Cross-primitive key reuse without a dedicated subkey is a defensible-but-not-ideal pattern; not exploitable here. **LOW**.
- Raw objects carry **no** MAC (`StoreService.php:1367` guards on sealed; documented at `ManifestMac.php:33-38`), so a raw manifest is self-certifying and its chunk hashes are attacker-chosen. Mitigation is whole-object sha256 (`StoreService.php:1733`) + canonical chunk order — detects inconsistency, does not authenticate the source. Explicitly documented as a limit. **LOW (accepted, documented)**.

NUGGETS: real finding is `publishByReference` (`StoreService.php:487`/`:503`, CLI `TstoreCommand.php:227`) — arbitrary destination peer, zero seal-policy consult, no passphrase option, and for raw objects the referenced document is plaintext; second real finding is `TELEFRAME_TSTORE_PASSPHRASE` vs the `TELEGRAM_TSTORE_PASSPHRASE` actually read (`TstoreCommand.php:754`), so the documented config key silently yields raw puts; also `uploadInline` (`StoreService.php:1333`) has no check of its own and relies on exactly two callers.
