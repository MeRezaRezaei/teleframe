MEASURE lane V1.2 (Telegram as permanent backup storage). Repo: /home/me/Documents/projects/teleframe. READ-ONLY — do not edit, do not commit. Every command needs `timeout -k 5 <secs>`.

The operator's requirement, verbatim (`.brain/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md:38-47`):
> "next thing is the app that converts telegram into a permanent backup storage with ftp or rsync or s3 api the s3 is good and it should treat telegram as a backup storage it make files into 4 gig chunks and put a pass and sends them into a channel and the metadata of them will be the message context and also it can put a lot of context in message using a coding string so telegram cannot see what is inside the file and it's going to treat the same thing with channels and groups with the backup too but this time it can't be a bot chat but channels and groups have the ability that you can add someone into them for backup or you can make them public but put pass on whatever you send there and it's only a matter of managing indexes and so on"

The operator's requirement for the index/catalog claim (`.brain/verbatim/2026-10-01-notes.md` and the ftp/rsync finding): a recorded audit found "**FINDING 1 — ftp and rsync DO NOT EXIST.** `grep -rli "rsync|\bftp\b|sftp" src/` returns ZERO hits. S3 and Telegram storage are real. So the goal advertises two transports the package has never had."

Break into SIX checkable obligations, each with file:line and verdict BUILT / PARTIAL / ABSENT / **ADVERTISED BUT ABSENT**:
1. ftp transport — does it exist in `src/`? Is it advertised in docs/README/config?
2. rsync transport — same two questions.
3. S3 transport — exists? working?
4. Telegram transport: 4 GiB chunks, PASSWORDED, sent into a CHANNEL (explicitly NOT a bot chat).
5. Metadata carried in the message context + a "coding string" so Telegram cannot read the contents.
6. An INDEX/manifest so chunks and sets can be managed and restored.

HOW TO MEASURE:
- `timeout -k 5 60 grep -rliE "rsync|\bftp\b|sftp" src/ docs/ README.md 2>/dev/null` — confirm zero hits in src, then find EVERY place the capability is ADVERTISED (docs/, README, config keys, class names). That gap is the deliverable.
- `timeout -k 5 30 ls -1 src/Teleframe/Store/ src/Teleframe/Store/Backup/ 2>/dev/null` and `timeout -k 5 30 ls -1 src/Teleframe/Backup/`
- `timeout -k 5 60 grep -rniE "4 ?GiB|4194304|PREMIUM_CAP|chunk_size|chunkSize" src/Teleframe/Backup src/Teleframe/Store | head -25`
- `timeout -k 5 60 grep -rniE "password|encrypt|cipher|coding string|base64|obfuscat" src/Teleframe/Backup src/Teleframe/Store | head -25`
- `timeout -k 5 60 grep -rniE "channel_id|chat_id|peer" src/Teleframe/Backup/BackupRunner.php | head -20` — is a bot chat usable as the destination, which the operator forbade?
- `timeout -k 5 30 ls -1 tests/Backup/` — count and name the test files.

Return: the six-row table, then a separate "ADVERTISED BUT ABSENT" list naming every doc/config/README location that promises ftp or rsync, with file:line. Then one line: the single biggest gap. No preamble.

I'll measure this lane read-only.

One src hit — need to see whether it's real or a substring false positive.

Broad grep hit `tgweb/node_modules`. Re-running scoped to the package's own docs/config.

Now the channel/peer destination question and the S3 driver.

| # | Obligation | Evidence (file:line) | Verdict |
|---|---|---|---|
| 1 | **ftp transport** | Only `src/` match is the verbatim quoted in a docblock: `src/Laravel/Store/S3DurableVault.php:14`. No driver, no class, no config key. Provider whitelist: `memory\|telegram\|s3` — `src/Laravel/Providers/TeleframeServiceProvider.php:468` | **ADVERTISED BUT ABSENT** |
| 2 | **rsync transport** | Identical: zero `src/` occurrences; rejected by the same whitelist `src/Laravel/Providers/TeleframeServiceProvider.php:468` | **ADVERTISED BUT ABSENT** |
| 3 | **S3 transport** | `src/Laravel/Store/S3DurableVault.php:112` `implements VaultInterface`, full `putChunk/getChunk/putManifest/getLatestManifest/listManifests`; bound at `src/Laravel/Providers/TeleframeServiceProvider.php:432-445`; config `src/Laravel/config/teleframe.php:595` (`endpoint`/`region`/`bucket`/`key`/`secret`) | **BUILT** |
| 4 | **4 GiB chunks + PASSWORDED + CHANNEL (not bot chat)** | Chunks: **PARTIAL** — `Store/ChunkPlanner.php:55` `PREMIUM_CAP = 4194304000` (3.90625 GiB, opt-in; default `FREE_CAP`1.953125 GiB), and `Backup/BackupRunner.php:189` `DEFAULT_CHUNK_SIZE = 4 MiB` with the 4-GiB refusal documented deliberately at `:141-158`. Password: **BUILT** — `Backup/VaultCrypto.php`, `Backup/TelegramVault.php:267` `encryptChunk`, sealed manifest at `:262-268`. Channel: **BUILT** — `TelegramVault.php:63` `createChannel`, invoked `:163`/`:720`; `Store/Backup/PeerTargetRegistry.php:119-120` returns `channel`/`group` only; `Store/Backup/PeerMembership.php:99-105` invites extra accounts via `channels.inviteToChannel` | **PARTIAL** (chunk size) |
| 5 | **Metadata in message context + coding string** | `Store/MetadataMessage.php:38` `MARKER = 'TFSTORE1:'` + fenced JSON `:40-42`, render/parse `:47`/`:80`; `TelegramVault.php:268` `base64(AEAD-sealed JSON)` manifest — "the plaintext JSON with its paths and salt never reaches the channel" (`:263`); chunks named by **ciphertext** hash (`:213`) | **BUILT** |
| 6 | **INDEX/manifest** | `Store/Index/{StoreIndexContract,EloquentStoreIndex,MemoryStoreIndex}.php`, `Store/ObjectManifest.php`, `Backup/TelegramVault.php:481-608` (manifest history + `wire_chunks` book), `Backup/{Restorer,Pruner,Verifier}.php`. Tests: `tests/Backup/` 19 files, `tests/Store/Backup/` 13, `tests/Store/Index/` 1 | **BUILT** |

## ADVERTISED BUT ABSENT

- `docs/schema/capability-method-matrix.md:110` — heading "V1.2 — Telegram as permanent backup storage (**ftp** / rsync / s3, recorded as '4-GiB chunks')"
- `docs/schema/capability-method-matrix.md:134` — "V1.2's s3/**ftp**/rsync *other* drivers do not touch Telegram at all and are unaffected"
- `docs/schema/capability-method-matrix.md:261` — "**Refuted** as to the non-Telegram drivers: `ftp`/`rsync**/`s3` need no Telegram method and are unaffected"
- `docs/schema/capability-method-matrix.md:383` — **actionable instruction**: "**Set `teleframe.backup.driver` to `s3`/`ftp`/`rsync`** — this makes V1.3's Telegram-independent half usable immediately and dodges V1.2's impossible chain entirely"

`README.md`, `composer.json`, `src/Laravel/config/teleframe.php`, `.github/`, and `src/Laravel/Console/` are clean — the false advertising is confined to that one doc, but `:383` tells an operator to write a config value that throws.

**Biggest gap:** the documented recovery from V1.2's blocked Telegram read chain is `driver=ftp|rsync|s3` (`capability-method-matrix.md:383`), but the provider accepts only `memory|telegram|s3` (`TeleframeServiceProvider.php:468`) — two of the three prescribed values throw `RuntimeException` at bind time, and the `s3` value reaches `S3DurableVault` only if the same doc's claim about it is right, so the doc's only escape hatch is broken.
