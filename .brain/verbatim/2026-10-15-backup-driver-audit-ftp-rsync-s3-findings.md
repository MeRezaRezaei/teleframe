READ-ONLY MEASUREMENT TASK in the PHP/Laravel repo /home/me/Documents/projects/teleframe (HEAD ddd95817). You are gathering evidence for an audit. You MUST NOT modify, create or delete ANY file in that repo. You MUST NOT run any test (no phpunit, no composer verify), MUST NOT run `php artisan teleframe:*`, MUST NOT run bin/regenerate, MUST NOT dial Telegram, MUST NOT print any .env value. Every bash command MUST be wrapped: `timeout -k 5 <SECONDS> <command>`.

CONTEXT: The package promises to turn Telegram into a permanent backup storage. An operator asked for drivers "ftp or rsync or s3 api (the s3 is good)". Commit 9be8a646 removed ftp/rsync from the docs, claiming they were never implemented and that the provider accepts only memory|telegram|s3.

MEASURE AND REPORT, each with an exact file:line or a pasted command output:

1. The EXACT set of legal values for the backup driver today. Find where the driver is validated/bound (expected: src/Laravel/Providers/TeleframeServiceProvider.php around line 468). Quote the validation code. State the full accepted enum with line numbers.

2. Does ANY implementation of an ftp or rsync vault exist anywhere in src/? Search for ftp, rsync, sftp, ssh2_sftp, phpseclib, WebDAV, nextcloud, b2, wasabi, spaces, rclone, curl-based put — in src/ only. Report per-candidate hit/miss with file:line or "0 hits". Be exhaustive: also check composer.json require/require-dev for any SFTP/FTP-capable library.

3. src/Laravel/Store/S3DurableVault.php (714 lines) — read it fully. Report: what S3 API surface it actually uses (which client/class, which verbs), whether it implements the same VaultInterface as the telegram vault, how chunks are named/addressed, and whether it is registered in the provider.

4. src/Teleframe/Backup/TelegramVault.php (1005 lines) — read it fully. Report exactly how it addresses chunks (document name? content address?), how it finds the manifest, and whether it can target a CHANNEL vs a GROUP. Specifically: does it require a bot, or can it work with a user (MTProto) session? Quote the lines that decide.

5. The operator's words require backup into "channels and groups" and explicitly "this time it can't be a bot chat". Determine from the code: which of {channel, group, bot chat} are each actually supported for the BACKUP vault specifically, with file:line. If a channel target requires a bot token but the operator forbade a bot chat, that is a finding — say so plainly.

6. Current state of docs/schema/capability-method-matrix.md around the lines commit 9be8a646 touched (approx :110, :134, :261, :384-390). Quote what the doc now says about ftp/rsync. Then grep the whole docs/ tree for any REMAINING line that pairs teleframe.backup.driver with ftp or rsync as a usable value. Report hits with file:line.

7. Search docs/ for any user-facing page about the backup vault (e.g. docs/usage/store-backup.md, docs/usage/backup*.md, any backup page) and report whether the operator's requirement is documented honestly: i.e. does any doc still claim ftp/rsync support, or is the drop clearly disclosed?

RETURN FORMAT: a numbered list matching 1-7. Every claim MUST carry a file:line or pasted command output. State explicitly when something is absent ("0 hits, grep output below"). Do not editorialize about what should be built — report only what the tree contains. Do not write any file.

I'll start by orienting in the repo and running the searches.

Noisy due to `spaces`/`namespaces`. Refining to word-boundary searches.

Zero implementation hits. Now the provider binding.

Now TelegramVault (1005 lines) — reading fully.
