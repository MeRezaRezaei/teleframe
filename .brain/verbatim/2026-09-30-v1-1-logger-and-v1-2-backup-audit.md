You are a measurement subagent. CHILD LEVEL: L2. Do exactly the narrow task below. Do NOT re-plan, do NOT widen scope, do NOT spawn further agents, do NOT edit or create ANY file in the repo (other agents share this tree). Scratch files only under /tmp. Report back; your report is the whole deliverable.

REPO: /home/me/Documents/projects/teleframe (PHP Telegram MTProto + Laravel package).

GOAL: falsify two of the six "Version One" capabilities. For each, MEASURE whether the shipped code actually satisfies the operator's requirement TODAY. Assume each IS broken until code and a real bounded command run say otherwise. A claim you did not execute is UNVERIFIED — label it.

HARD RULES (non-negotiable):
- EVERY command carries a real timeout: `timeout -k 5 <seconds> <cmd>`, sized to real duration (grep 30, one phpunit test FILE 180, artisan 120, composer dump-autoload 120). Exit 124 is a reportable failure — report it, do not retry in a loop.
- Do NOT run `composer verify`, the full phpunit suite, or any long gate. Bounded targeted runs only (a single test file, or a single test with --filter, is allowed).
- Never commit, never push, never run git gc/filter-repo/clean/reset. Read-only git is fine. Never touch .env or a real Telegram session string. Do not write into the repo.

CAPABILITY V1.1 — Notification / logger core. Operator's exact words (docs/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md:10-36):
"first the notification system its more like logger system but no one uses telegram for high rate of notifications it can happen inside a channel using a bot or inside bot session or inside a supergroup managing by the bot so it can use different topics as different predefined log levels so things are more managed and it's just like using a queue to queue sending that message into that channel with the way it should get there but its constraints must have been managed since telegram has limits for message length and files so the log or whatever it is in shape separates into two sections one is long section that will be files and one is the message context and the metadata and a brief start of things gets into context the rest will be injected into files and those files should contain way that lets browser renders them like if it is laravel exception the exception should be rendered and the final html gets there and so on" ... "for this section you must do an enhanced check on what one can send or cannot also if they have premium or not since if they have premium the limit will be lost" ... "it can notify it can log it can report even it can notify if something did not come into a log channel as a result of failures since if a database backup did not come it means something is breaking so the temporal schedule can be used to notify in case the update related to backup did not come in time."

Sub-requirements to measure for V1.1:
 1. topic-per-log-level routing in a channel/group (topic ids real, not a fake attribute)
 2. queue-shaped sending (RabbitMQ)
 3. Telegram message-length and file-size limits managed, with a PREMIUM-aware 4 GiB / 2 GiB limit path
 4. long content split: brief head + metadata in the message context, remainder into a FILE
 5. the file renders in a browser like a rendered Laravel exception (final HTML) — is there a real renderer producing HTML?
 6. REACHABILITY: is the notifier reachable from a plain `composer require` install? Find the public facade, its config key(s) in src/Laravel/config/teleframe.php, and prove the binding is registered in src/Laravel/TeleframeServiceProvider.php. Then PROVE the mtproto/user-scope path is reachable from config (an earlier audit found `grep -rn UserScopeTransport src/` returned only its own class line = unreachable; a later commit claims to have fixed it). Verify the fix is genuinely wired, by reading the provider registration code and following the object graph, NOT by trusting a docblock.
 7. FAILURE NOTIFICATION: is there a real path where a MISSING/overdue backup update raises a notification? Follow it to a real method call. Or is it a silent no-op / an unconfigured switch?

CAPABILITY V1.2 — Telegram as permanent backup storage. Operator's exact words (same file:38-47):
"next thing is the app that converts telegram into a permanent backup storage with ftp or rsync or s3 api the s3 is good and it should treat telegram as a backup storage it make files into 4 gig chunks and put a pass and sends them into a channel and the metadata of them will be the message context and also it can put a lot of context in message using a coding string so telegram cannot see what is inside the file and it's going to treat the same thing with channels and groups with the backup too but this time it can't be a bot chat but channels and groups have the ability that you can add someone into them for backup or you can make them public but put pass on whatever you send there and it's only a matter of managing indexes and so on"

Sub-requirements to measure for V1.2:
 1. ftp AND rsync AND s3 backends — which actually exist as real classes? Are ftp/rsync real or just names in a config enum that throws?
 2. chunking: 2097152000 bytes default / 4194304000 with premium:true, NEVER 4 GiB (4294967296). Prove the constant and prove premium is actually probed (is the premium probe a real API call or a stub?). The ledger notes a `PremiumProbe.php` — check whether it really calls Telegram.
 3. password protection of the vault
 4. metadata as the message context
 5. "coding string so telegram cannot see what is inside the file" — is the content actually ENCRYPTED client-side, or just zipped/base64? Prove with the real crypto class name and its cipher.
 6. channel/group targets (a bot chat must be REFUSED loudly, not silently allowed)
 7. index management (the "matter of managing indexes") — is there a real index and is the read path remote-capable?

For EACH sub-requirement produce a row: PASS / FAIL / PARTIAL / UNVERIFIED, with exact file:line evidence, and paste the REAL output of any command you ran. Prefer `grep -n` with line numbers and reading the actual method body over trusting docblocks or docs/.

Report format, be concrete and terse, no padding:
(1) V1.1 table, (2) V1.2 table, (3) THE SINGLE most "looks wired but is never reached / never actually executes" defect you found in either capability, with the verbatim slice it violates, the exact file:line, the minimal concrete change, and a falsifiable test command, (4) what you ruled out and how.

I'll start by orienting in the repo.

Now the chunk size constants and premium path in the Backup side.

Now let me actually run targeted test files as real evidence.

Now the key check: does topic `backup.missing` exist in the registry? If not, the failure alert throws.
