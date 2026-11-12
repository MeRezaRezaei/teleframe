READ-ONLY lane, teleframe repo at /home/me/Documents/projects/teleframe (PHP 8.3, composer deps installed).

Goal: produce a dispatchable work-slice list for "Version One readiness".

Steps (all bounded commands, use `timeout -k 5 <secs> <cmd>`):
1. `timeout -k 5 30 sed -n '1,400p' /home/me/Documents/projects/teleframe/.brain/verbatim-goals.md` and grep the "Version One RE-SCORE" section plus any "Ranked still-open items" section. If .brain/verbatim-goals.md does not exist, say so and instead report the newest 200 lines of .brain/verbatim.md headings.
2. Extract every still-open item that is NOT owner-gated. EXCLUDE these three owner-gated items entirely (they cannot be done by an agent): (a) SEC-3 secret purge + revoke, (b) browser-visible E2E test of /tg, (c) funded live Telegram account for live gates.
3. For each remaining item output EXACTLY: a short id, the requirement in one line, the repo-relative file paths that own it, and the single exact command that would prove it done (e.g. `vendor/bin/phpunit tests/Notify --filter X`, or `vendor/bin/phpstan analyse --level=5`).
4. Order the list by blast radius x likelihood, highest first.

Hard rules: READ-ONLY. Do not edit, do not commit, do not run the full phpunit suite (too slow). Do not hand-edit generated artifacts. Do not ask questions — decide and report.

Return: the ordered list only, in the format above, plus a one-line count. No preamble.

1. **PASSPORT-DOC** — Telegram Passport document surface absent: no `help.getFile` download, no `SecureData`/file-credential decrypt wired into any production path (`SecureValueTraversal` counts only), no `setPassportDataErrors`; the anonymous/verified chain cannot read a document payload at all.
   `src/Teleframe/Passport/SecureValueTraversal.php`, `src/Teleframe/Passport/PassportCredentialsVerifier.php`, `src/Core/Passport/PassportDecryptor.php`, `src/Teleframe/Passport/PassportValueValidator.php`
   `vendor/bin/phpunit tests/Passport`

2. **PASSPORT-HONESTY** — `composer.json` `archive.exclude` drops `/docs`, so the honest disclosure that the document surface is unsupported is unreachable on any stock install; nothing asserts user-facing docs survive packaging.
   `composer.json`, `docs/telegram-passport.md`, `tests/Schema/MirrorCatalogDistPackagingTest.php`
   `vendor/bin/phpunit tests/Schema/MirrorCatalogDistPackagingTest.php`

3. **MIRROR-COUNT** — `MirrorCtorSplitter` synthesises `tf_messages_service`, absent from `mirror-catalog.json` (39 raw keys vs 40 runtime tables); every raw-JSON count reads one short, so the shipped-migration gate never checks that table and published counts disagree with the resolver.
   `src/Schema/Mirror/MirrorCtorSplitter.php`, `src/Schema/schema/mirror-catalog.json`, `tests/Schema/MirrorCatalogShipsInMigrationsTest.php`, `docs/schema/fidelity-audit.md`
   `vendor/bin/phpunit tests/Schema/MirrorCatalogShipsInMigrationsTest.php`

4. **CONSOLE-HONESTY** — the "reports success, did nothing" class is unaudited across 23 console command classes; no test sweeps command-by-command for a success exit that performed no work.
   `src/Laravel/Console/`, `tests/Laravel/Console/ConsoleCommandsCoverageTest.php`
   `vendor/bin/phpunit tests/Laravel/Console`

5. **STORE-VOLUME** — backup/Store chunking is never exercised at real volumes: `ChunkerTest` covers only synthetic boundaries, and `BackupRunner` slurps each file whole then materialises every chunk in RAM (its own docblock says this is not streaming).
   `src/Teleframe/Backup/BackupRunner.php`, `src/Teleframe/Backup/Chunker.php`, `tests/Backup/ChunkerTest.php`
   `vendor/bin/phpunit tests/Backup/ChunkerTest.php`

6. **WIRE-MSGKEY** — `PacketCodec` does implement `msg_key` derivation, AES key/IV and verification, but no test drives a mismatched `msg_key` through `decryptPacket`, so a regression in the verification branch is invisible to the suite.
   `src/Core/MTProto/Crypto/PacketCodec.php`, `tests/Core/MtprotoCryptoAndTlTest.php`, `tests/Core/MTProto/Connection/MtprotoServerSessionTest.php`
   `vendor/bin/phpunit tests/Core/MtprotoCryptoAndTlTest.php`

6 items.

Note: HEAD `8a6a2b28` closes ranked items 1–10; the working tree is dirty with another agent's in-flight WIP (`src/Teleframe/Passport/PassportCredentialsVerifier.php` untracked, plus modified Passport/Ingest files) — item 1 overlaps it, so sequence it after that lane lands.
