You are auditing requirement V1.2 of a Telegram/Laravel package repository. Your job is a READ-ONLY falsifying audit that produces per-sub-requirement verdicts backed by real `file:line` evidence.

## Level contract
You are an L1 agent owning exactly ONE slice (V1.2). You must not expand into V1.3, V1.4, or V1.5 — other agents own those. You must not re-decide what the requirement means; it is quoted below verbatim.

## Repository / constraints
- Working directory: `/home/me/Documents/projects/teleframe` (use it as your cwd).
- STRICTLY READ-ONLY. Do NOT create, edit, or delete any file in the repository. No commits, no pushes, no branch changes, no `git add`. Scratch files go in `/tmp` only if genuinely needed (prefer not to write at all).
- Do NOT read or print `.env` or any real Telegram session string / credential.
- EVERY command must be wrapped: `timeout -k 5 <secs> <cmd>`. Sizes: greps/finds 30s, `php -l` 20s, one PHPUnit file 180s. Exit code 124 is a NAMED FAILURE to report, not something to retry silently.
- DO NOT run `composer verify` and DO NOT run the full PHPUnit suite. Only targeted single-file tests, `php -l`, greps, and counts.
- Do not ask the user anything. Investigate and print findings. Never use `preg_*` reasoning expectations — the repo bans regex in `src/Teleframe/Store`, `src/Teleframe/Backup` and `src/Core`.
- Avoid dumping huge generated files or `graphify-out/` cache AST data; use targeted greps with `--include`.

## The verbatim requirement you are auditing
From `docs/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md`, lines 38-47 (V1.2), the operator's raw words. Read that file yourself with the read tool to confirm exact wording, then audit against it.

Sub-claims to verify or falsify, one verdict each:
1. Backups are actually sent somewhere over the network: FTP, rsync, or S3.
2. Data is chunked during backup.
3. Payload encoding is "coded" (i.e. some encoding of the payload).
4. Backups carry message-context metadata.
5. Backup targets are channels/groups specifically.
6. The channel is protected by added users and/or a password.
7. Storage caps are EXACTLY default `2097152000` bytes and premium `4194304000` bytes — and the surrounding prose must NOT claim "4 gig" chunks.

## What to do
1. Map the implementation: `src/Teleframe/Store/`, `src/Teleframe/Backup/`, any S3/media store service, relevant config (`src/Laravel/config/`, `config/teleframe.php`, env keys like `TELEFRAME_*`), and the published config file.
2. For EACH sub-claim, determine one of: `IMPLEMENTED` (found, with `file:line` for the code that does it), `PRESENT-BUT-UNREACHABLE` (code exists but nothing wires/selects it — e.g. no config key, no container binding, no constructor injection point, no call site; PROVE the missing wiring with a negative grep), `PARTIAL`, or `ABSENT` (with the negative grep you ran as evidence).
   - REACHABILITY IS THE PRIORITY. A prior audit of this repo found a transport class that exists but is selected by no config key. Actively look for that same class of defect here: a transport/driver class, a scheduled job, or a facade never selected anywhere.
3. Verify the cap arithmetic directly: read `tests/Store/ChunkArithmeticTest.php` and the production constant/config that it tests. Report the actual values found and where the default vs premium distinction is made. Check any prose/doc that states the caps and quote the exact sentence — flag it if it says "4 gig"/"4 GB"/"4GB" where the real number is 4194304000 (which is ~3.906 GiB, NOT 4 GiB).
4. Confirm chunk size: find the real part/chunk size constant (512 KiB is claimed in a test name — verify against source).
5. Report whether there is a "document download" API (`front_side`, `reverse_side`, `selfie`, `translation`, `files` via `getFile`) or `SecureData.data` decryption or `setPassportDataErrors` in the Store/Backup area. Expect ABSENT; prove with greps.
6. Run, with timeouts, at most these targeted checks and report their real output: `php -l` on the main Store/Backup classes; `vendor/bin/phpunit tests/Store/ChunkArithmeticTest.php` (180s) if the file needs no live credentials; any other single test file directly covering your slice. If a test needs a live credential, say so and skip it rather than faking it.
7. Actively hunt for the STRONGEST defect in this slice: something that LOOKS shipped and passes casual reading but is dead or wrong in day-one use. Rank by blast radius × likelihood × cheapness to explain. For your best candidate give: the verbatim claim it contradicts (quote it), the day-one third-party impact, the minimal change that would fix it, and a falsifiable test that would prove it wrong today.

## What to return (your final message, be compact and factual)
- A table: sub-claim number → verdict (IMPLEMENTED / PRESENT-BUT-UNREACHABLE / PARTIAL / ABSENT) → `file:line` evidence (or the negative-grep you ran).
- The real cap values + where they are defined + the exact prose sentence about caps (quoted).
- The real chunk size + where defined.
- Exact commands you ran with their exit codes and key output lines.
- Your single strongest defect candidate with the 4 required attributes.
- 2-3 ruled-out alternatives (things that LOOKED like they could be the defect but you proved they are fine), each with the proof.
- Anything you could not verify and exactly why (do not guess).
