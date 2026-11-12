You are auditing the PHP package at /home/me/Documents/projects/teleframe (Laravel + a raw MTProto engine) to find exactly what BLOCKS real first-release use of the BACKUP, NOTIFYING, and SESSION paths. Do NOT write or edit any files. Read-only audit; report findings.

You own ONLY these three surfaces. Investigate and report, with exact file paths and line numbers:
1. BACKUP — `src/Teleframe/Backup/` and its service. Report: what gets backed up, where it writes (S3? local? vault?), whether the upload path is real or stubbed, whether there is a RESTORE path (a backup you cannot restore is not a backup), and whether the `file_total_parts` wire fix from commit `cab000e9` is actually covered by a test.
2. BACKUP CHECKING/VERIFICATION — is there any "check my backup" capability: verify a stored object exists, verify its size/checksum, list backups with age, detect a backup that stopped running? Search for terms like `verify`, `checksum`, `prune`, `listBackups`, `retention`. If there is no verification path at all, say so plainly — that is the single most dangerous gap for a first release.
3. NOTIFYING — `src/Teleframe/**` notify plus the MTProto user-scope transport from commit `237198e9` and the forum-topic fix from `d88e970c`. Report: is rate limiting real (does it actually sleep/back off, or just count?), what is the retry behaviour on a Telegram RPC error, and is there any dedup so one failure cannot produce an infinite retry loop?
4. SESSION — find how MTProto session data is persisted and restored. Is there a real durable store (Redis / database / S3 vault), or is it file-on-disk only? Is there a session rotation/expiry path, and what happens when a session is revoked by the server — does the package detect it and surface a re-auth signal, or does it spin forever?
5. For each of the four: what does a FIRST-TIME USER of the host app actually observe when it fails? Silent, exception, or log line?

HARD CONSTRAINTS (inherit these, they are absolute):
- `src/Teleframe/**` and `src/Core/**` are STRICTLY ZERO-REGEX: `preg_*()` is banned there (phpstan enforces). Never suggest adding regex in those paths. `src/Laravel/**` and `src/Schema/**` and `src/Bot/**` may use regex.
- Session strings and API credentials are SECRETS: never print a real session value, never read `.env` values into your report, never propose committing any. Tests must never require real credentials.
- Do NOT run the full test suite or `composer verify` in your terminal. Never start S3, docker, or any background process. If you need a test, only a single focused file ALWAYS behind a timeout: `timeout -k 5 200 vendor/bin/phpunit <single-file>`.
- Do not `git commit`, `git push`, or `git add` anything. Do not touch AGENTS.md.

Return a compact structured report, per surface (BACKUP / BACKUP-CHECK / NOTIFY / SESSION):
- `WORKS`: genuinely functional, with file:line evidence.
- `DANGEROUS`: the ways a first deployment silently loses data, silently drops a notification, or silently spins on a dead session. Each: file:line, symptom, minimal concrete fix. Rank by blast radius.
- `MISSING`: what a real first release needs that does not exist.
Be specific and terse. No praise.

I'll audit these four surfaces read-only. Starting with structure discovery.

Good — a Restorer, Verifier, and Pruner exist. Reading the BACKUP surface now.

Now the BackupRunner head (truncated above), the Store/Backup service layer, and the console commands.

Two backup systems exist (file-tree and DB-dump), neither S3. Dispatching NOTIFY and SESSION to parallel subagents while I finish BACKUP-CHECK myself.

Both running. Now finishing BACKUP-CHECK: the CLI surface, the `file_total_parts` test, and restore exposure.

`file_total_parts` is covered by a real encoder round-trip test. Now the rest of BackupCommand — the memory-driver guard, verify/status/prune, and the config default.

Now the manifest write path (message-size limit risk), heartbeat wiring, and the Store restore/retention side.

Checking a concrete limit risk: the manifest is posted as a single Telegram **text** message (4096-char cap), and it carries the chunk list twice.

Let me recompute honestly — in reality every ciphertext hash is distinct, so `wire_chunks` has one entry per chunk.

Confirmed and quantified. Now: does the RPC error even reach the operator, and does the **default** DB-backup path (Store) share the same text-message cap?

`TelegramException extends RuntimeException`, so RPC failures do reach the terminal. Last BACKUP-CHECK thread: is the "backup stopped running" watchdog armed by default, and what does it alert?

Backup surface mapped. Collecting the two subagent audits.

While they run: is verification ever *scheduled*, or manual-only?

Confirmed: nothing ever schedules `teleframe:backup run` or `verify`. Collecting the subagent audits now.

NOTIFY in. Waiting on SESSION.

It nested its own subagents — re-arming the wait.

Quiet tree is expected for a read-only audit (no writes). Continuing to wait.

Progress — 2 of its 4 children done.
