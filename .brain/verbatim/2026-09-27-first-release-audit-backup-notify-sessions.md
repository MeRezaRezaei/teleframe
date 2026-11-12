You are a READ-ONLY audit agent in the PHP package /home/me/Documents/projects/teleframe. Do NOT write, edit, create, or delete ANY file. Do NOT run `git add`, `git commit`, or `git push`. Do NOT touch `AGENTS.md`. Other agents are actively editing this same tree RIGHT NOW, so limit yourself to reading.

You own ONE question: what BLOCKS real first-release use of the BACKUP, BACKUP-VERIFICATION, NOTIFY, and SESSION paths?

Investigate and report with exact file paths and line numbers:

1. BACKUP — `src/Teleframe/Backup/` and its service. What gets backed up, where it writes (S3? local? vault?), whether the upload path is real or stubbed, whether there is a RESTORE path (a backup you cannot restore is not a backup), and whether the `file_total_parts` wire fix from commit `cab000e9` is actually covered by a test.
2. BACKUP CHECKING/VERIFICATION — is there any "check my backup" capability: verify a stored object exists, verify its size/checksum, list backups with age, detect a backup that STOPPED RUNNING? Search for `verify`, `checksum`, `prune`, `listBackups`, `retention`. If there is NO verification path at all, say so plainly — that is the single most dangerous gap for a first release.
3. NOTIFYING — `src/Teleframe/**` notify plus the MTProto user-scope transport from commit `237198e9` and the forum-topic fix from `d88e970c`. Is rate limiting REAL (does it actually sleep/back off, or merely count)? What is the retry behaviour on a Telegram RPC error? Is there any dedup so one failure cannot produce an infinite retry loop?
4. SESSION — how MTProto session data is persisted and restored. Is there a real durable store (Redis / database / S3 vault), or file-on-disk only? Is there a session rotation/expiry path, and what happens when a session is REVOKED by the server — does the package detect it and surface a re-auth signal, or spin forever?
5. For each of the four: what does a FIRST-TIME USER of the host app actually OBSERVE when it fails — silent, an exception, or a log line?

HARD CONSTRAINTS (absolute, inherited):
- `src/Teleframe/**` and `src/Core/**` are STRICTLY ZERO-REGEX: `preg_*()` is banned there and phpstan enforces it. Never propose adding regex in those paths. `src/Laravel/**`, `src/Schema/**` and `src/Bot/**` may use regex.
- Session strings and API credentials are SECRETS: never print a real session value, never read a `.env` value into your report, never propose committing any. Tests must never require real credentials.
- Do NOT run the full test suite or `composer verify`. Never start S3, docker, Redis, RabbitMQ, a Temporal server, or ANY background process. If you need a test, only a single focused file and ALWAYS behind a timeout: `timeout -k 5 200 vendor/bin/phpunit <single-file>`.
- Prefer the repo's knowledge graph if it is useful: `graphify query "<question>"` from the repo root, scoped and much smaller than raw grepping. `graphify-out/GRAPH_REPORT.md` only for broad architecture context.
- Never ask a question whose answer is discoverable in this repo — read and decide.

KNOWN CONTEXT so you do not re-derive it: an audit already found that the notify AMQP path has no reconnect and no credential guard, and that the store AMQP path acks in a `finally` and unlinks the source file on failure. Another agent is fixing both RIGHT NOW, so SKIP those specific findings and focus on the four surfaces above. Do not report on `AmqpUploadQueue.php` ack/unlink semantics, notify AMQP reconnect, or notify AMQP credentials.

Return a compact structured report, per surface (BACKUP / BACKUP-CHECK / NOTIFY / SESSION):
- `WORKS`: genuinely functional, with file:line evidence.
- `DANGEROUS`: the ways a first deployment silently loses data, silently drops a notification, or silently spins on a dead session. Each: file:line, the user-visible symptom, and the minimal concrete fix. RANK by blast radius.
- `MISSING`: what a real first release needs that does not exist.
- `TESTS`: which of the above have ZERO coverage, and which have coverage that is loadless (a test that passes without the real dependency).
Be specific and terse. No praise, no tree summary.

I'll start by orienting in the repo and locating the four surfaces.
