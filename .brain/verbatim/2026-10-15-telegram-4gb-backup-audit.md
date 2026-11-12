READ-ONLY MEASUREMENT TASK in the PHP/Laravel repo /home/me/Documents/projects/teleframe (HEAD ddd95817). You are gathering evidence for an audit. You MUST NOT modify, create or delete ANY file in that repo. You MUST NOT run any test (no phpunit, no composer verify), MUST NOT run `php artisan teleframe:*`, MUST NOT run bin/regenerate, MUST NOT dial Telegram, MUST NOT print any .env value. Every bash command MUST be wrapped: `timeout -k 5 <SECONDS> <command>`.

CONTEXT: The operator's verbatim specification for a "Telegram as a permanent backup storage" capability is this, and it is the spec:

"the app that converts telegram into a permanent backup storage with ftp or rsync or s3 api the s3 is good and it should treat telegram as a backup storage it make files into 4 gig chunks and put a pass and sends them into a channel and the metadata of them will be the message context and also it can put a lot of context in message using a coding string so telegram cannot see what is inside the file and it's going to treat the same thing"

Obligations to measure, each with an exact file:line or pasted command output:

1. "make files into 4 gig chunks" — read src/Teleframe/Backup/Chunker.php (59 lines) and src/Teleframe/Store/ChunkPlanner.php (162 lines) fully. What is the DEFAULT chunk size in bytes? Is it exactly 4 GiB (4*1024^3 = 4294967296) or something else? Quote the constant/default with file:line. Is the size configurable, and where does the config default live (check src/Laravel/config/teleframe.php)? Also check src/Teleframe/Backup/BackupRunner.php for how it calls the chunker.

2. "put a pass and sends them into a channel" — does the code support attaching a passphrase/password to the backup, and where is it carried? Trace: BackupRunner -> VaultCrypto (src/Teleframe/Backup/VaultCrypto.php, 181 lines) -> vault. Report how the passphrase reaches the run, whether it is REQUIRED or optional, and what happens if absent. Quote file:line.

3. "the metadata of them will be the message context" — read src/Teleframe/Backup/BackupRunner.php (981 lines) at least the manifest-building and the send/compose paths. Determine: is file metadata (path, size, mtime, chunk hashes) written into the MESSAGE text/caption, or into a separate manifest document, or into a local database only? Quote the exact code that composes the message context with file:line. Report the literal shape of what a human reading the channel would see about a file (e.g. "path=... size=... sha256=...").

4. "put a lot of context in message using a coding string so telegram cannot see what is inside the file" — measure whether the chunk bytes are actually OPAQUE to Telegram. Read VaultCrypto.php fully and report the cipher used (mode, key derivation, salt/iv handling), and confirm whether the ciphertext is posted as a real Telegram document/media upload (so Telegram sees only ciphertext) or whether plaintext ever touches the wire. Quote file:line.

5. Is the manifest itself stored remotely in the vault (so a cold restore needs no local state) or does it require a local database? Report where the manifest is written and how Restorer::restore() finds it (src/Teleframe/Backup/Restorer.php:48 calls $vault->getLatestManifest()). Trace TelegramVault::getLatestManifest() and report how it locates the manifest remotely, with file:line.

6. Search src/Teleframe/Backup/ and src/Teleframe/Store/ for any "index" concept — the operator said "it's only a matter of managing indexes and so on". Report whether there is an index abstraction (src/Teleframe/Store/Index/*), what it indexes, and whether the Telegram vault's own chunk addressing IS an index or whether a separate index is required to restore. file:line.

7. grep src/ and tests/ for hardcoded Telegram size limits (2000 MB, 2 GB, 4 GB, 2147483648, 4*1024*1024*1024) and report every ceiling the backup path enforces versus the 4 GiB chunk size in (1). A 4 GiB chunk that exceeds what the transport accepts is a finding — quantify.

RETURN FORMAT: a numbered list matching 1-7. Every claim MUST carry a file:line or pasted command output. State explicitly when something is absent ("0 hits, grep output below"). Do not propose fixes. Do not write any file.

I'll start by verifying the repo state and locating the files in scope.

HEAD confirmed `ddd95817`. Note: `.brain/` files already show as modified/untracked — that predates my session; I will not touch them.

Critical early finding: `Chunker::split()` takes `$size` as a required parameter with no default. Let me trace where it comes from.

Major finding already: default backup chunk size is **4 MiB**, explicitly documented as *not* the "4 gig" figure. Let me read the exact code.

Now the manifest-building loop and the per-file metadata shape.

The critical section: `putChunk` uses a **fixed** caption. Let me read that and the manifest transport.

Now the passphrase path and the restorer, plus the Index concept and size-limit grep.

Now the size-limit grep (obligation 7) and the restorer trace.

Zero hits for `4294967296` anywhere. Now the restore path and remote manifest lookup.
