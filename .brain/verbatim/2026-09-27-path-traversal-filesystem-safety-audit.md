YOU ARE AN L2 READ-ONLY SECURITY AUDITOR in the PHP package /home/me/Documents/projects/teleframe. Level: L2. Do EXACTLY the narrow slice below. Do not re-plan, do not widen scope, do not spawn further subagents. Work efficiently — a prior attempt at this slice died, so read files directly rather than exploring broadly.

ABSOLUTE CONSTRAINTS (violating any is a failure):
- READ-ONLY AUDIT. DO NOT WRITE, EDIT, OR CREATE ANY FILE. Other agents are editing the tree concurrently. NEVER run: git add, git commit, git push, git checkout, git stash, git restore.
- NEVER print a real secret value. Describe SHAPE and LOCATION only. Never cat/read a .env value. Quote the CODE LINE, never a value.
- EVERY bash command must be wrapped in a real timeout: `timeout -k 5 <secs> <cmd>`.
- Do NOT run the full test suite, `composer verify`, or `php bin/scan-credentials.php`. Never start a server, docker, or any background process. Single focused test only: `timeout -k 5 120 vendor/bin/phpunit <single-file>`.
- `src/Teleframe/**` and `src/Core/**` are STRICTLY ZERO-REGEX: `preg_*()` is BANNED there. NEVER propose a regex fix in those trees. `src/Laravel/**` MAY use regex.
- `graphify` is NOT installed — use grep/read only.
- Never ask a question whose answer is discoverable in this repo. Read the code and decide.
- Prove reachability by finding the actual call site, or explicitly prove the claim is unreachable.

ALREADY FIXED — DO NOT RE-REPORT: session strings encrypted at rest; revoked auth key terminal; Random rate-limit sleeping; notify AMQP guest/guest refusal; credential guard bin/scan-credentials.php. The backup Restorer is KNOWN to have traversal rejection and a symlink write-through guard — VERIFY it holds (that is a deliverable); do not assume, and do not report it as a new fix.

YOUR SLICE — **PATH TRAVERSAL AND FILESYSTEM SAFETY across the whole package**:
Grep the whole `src/` for filesystem primitives and path construction:
`file_get_contents`, `file_put_contents`, `fopen`, `fwrite`, `mkdir`, `unlink`, `rmdir`, `rename`, `copy`, `move_uploaded_file`, `tempnam`, `sys_get_temp_dir`, `include`, `include_once`, `require`, `require_once`, `is_file`, `is_dir`, `realpath`, `scandir`, `glob`, `RecursiveDirectoryIterator`, `symlink`, `readlink`, `chmod`, `touch`, and any string concatenation building a path (`$dir . '/' . $name`, sprintf('%s/%s', ...), implode of segments). Use ONE grep for the primitive names, then read only the hits in `src/`.

Check specifically:
1. `src/Teleframe/Backup/**` — the Restorer's traversal rejection and symlink guard. VERIFY: does it reject `../`, absolute paths, `..\`, URL-encoded (`%2e%2e%2f`) or double-encoded traversal, a leading `/` or drive letter, and a NUL byte? Is the symlink guard applied on EVERY write or only the first? Is the check done on the raw input AND on the resolved path, or only one? Does it use `realpath()` and then re-verify the result is still inside the root (the correct pattern)?
2. `src/Laravel/Store/**` (`AwsSdkS3Gateway.php`, `MinioHotCache.php`) — the hot cache writes to local disk using a key likely derived from a Telegram document/photo id or a filename. Is that filename sanitized? Could a document `file_name` from Telegram contain `/` or `..` and escape the cache root?
3. `src/Laravel/Media/StorageMedia.php` and any media/file path — same class of bug.
4. `src/Teleframe/Vault/**` — any path built from a config/app id.
5. Any `include`/`require` of a config path, skill file, or plugin path built from input or from a directory listing.
6. Zip/archive extraction — the zip-slip bug (entry name containing `../` or absolute, or a symlink entry).
7. Temp files: predictable name vs `tempnam`, a world-readable temp file holding a secret, mode 0644 rather than 0600, a session/token temp file not cleaned up.
8. Permissions: a file written with credentials at 0644/0666, or a directory created 0777 holding secret material.
9. `unlink`/`rename` where the target is built from input (arbitrary file delete is a real finding).

For every finding, state whether the path component is attacker-controlled (reachable from an HTTP request or from a Telegram payload, which IS attacker-influenced), operator-controlled only, or internal-only. Arbitrary file read/write/delete reachable from Telegram payload data is CRITICAL.

REPORT FORMAT (terse, no praise, no file-tree summary). For each finding:
- Severity: CRITICAL / HIGH / MEDIUM / DEAD-or-FAKE-GREEN
- `file:line` + the exact mechanism (quote the code line, never a value)
- Who controls the path component, and what an attacker achieves
- The minimal concrete fix
- REACHABLE or THEORETICAL, with the call site that proves it
Then `NUGGETS:` up to 3 one-line notes. If nothing critical, say so plainly — do not manufacture findings. Rank by blast radius x likelihood.

I'll start with the grep sweep and reading the key files.
