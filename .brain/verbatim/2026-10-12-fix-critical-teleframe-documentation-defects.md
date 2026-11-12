You are implementing DOCS FIXES in /home/me/Documents/projects/teleframe on branch main.

⚠️ THIS TREE IS SHARED WITH ~23 OTHER CONCURRENT AGENTS. YOU OWN ONLY THESE FILES:
  README.md
  docs/usage/store-backup.md
  docs/usage/integration.md
DO NOT edit, create, or delete any other file. DO NOT run `git add`, `git commit`, `git stash`, `git checkout`, `git restore`. DO NOT touch composer.json, docs/schema/**, docs/agent-registry.md (untracked, another lane's), a.txt, f.txt, schema/, or anything under src/ or tests/.
Bound EVERY command `timeout -k 5 <secs> <cmd>` (10-60s); exit 124 is a named failure.

These are the two highest-harm documentation defects found. Both are pure prose edits against SHIPPED code — no behaviour change, no test.

=== FIX 1 (was rated CRITICAL): the docs tell operators to paste a vault passphrase into shell history ===
`docs/usage/store-backup.md` (around lines 97, 98, 101, 109-110, 144, 145, 146) and `docs/usage/integration.md` (~815) instruct readers to run e.g.:
  php artisan teleframe:tstore put media secret.db /tmp/db.sql --mode=sealed --passphrase=…
  php artisan teleframe:backup run --set=default --passphrase=…
**But `--passphrase=` WAS DELETED DELIBERATELY.** The code accepts only `--passphrase-file=` and `--ask-passphrase` (`TstoreCommand.php:61-82`, `BackupCommand.php:59-65`). The removal is documented in the very file the doc tells you to contradict — `TstoreCommand.php:761-769` explains that argv "is world-readable in /proc and lands in shell history, CI logs and process listings, so a secret passed there is a leaked secret", and names the sibling `BackupCommand` as having the same defect.
A reader follows the doc, pastes a VAULT PASSPHRASE into their shell history and `ps` output — re-opening the exact leak that was closed — then gets a hard failure because Laravel rejects the unknown option.
**FIX: replace every `--passphrase=` example with the real options.**
⭐ THE CORRECT TEXT ALREADY EXISTS IN THIS REPO — `docs/backup.md:199` says: "**Passphrase handling**: env `TELEFRAME_BACKUP_PASSPHRASE`, `--passphrase-file=PATH`, or a hidden prompt — NEVER `--passphrase=` (argv is visible in `ps` and in shell history); never logged or echoed." Mirror that wording; you are propagating existing prose, not inventing it.
🚨 CRITICAL DIFFERENCE BETWEEN THE TWO COMMANDS — get this right or you introduce a NEW doc-vs-code contradiction:
  * `tstore` HAS `--ask-passphrase` → use it for the `tstore put` / `tstore get` / `tstore verify` examples.
  * `backup` does NOT — `BackupCommand.php:62` declares only `--passphrase-file=`. Its interactive path is a hidden `secret()` prompt at `BackupCommand.php:567`. So for the `backup run` / `restore` / `verify` examples, use `--passphrase-file=PATH` ONLY. Do NOT add `--ask-passphrase` to the backup examples.
Also delete the now-dangling sentence at ~:109-110 that says the passphrase may come from the env "instead of the flag" — it refers to a flag that no longer exists and is already covered.
`docs/usage/integration.md:815` is a SINGLE SUMMARY TABLE CELL carrying three commands — it needs a compact form, not three separate lines.

=== FIX 2 (was rated CRITICAL, and it is a security finding): the README tells integrators to hand-roll passport routes, which silently removes a rate limit ===
`README.md` (~lines 176-183, §4 "Passport host routes are yours to write") asserts: "There is no Passport HTTP endpoints… no Passport controller anywhere under src/Laravel/Http/, and DashboardRoutes::register() … contains zero Passport entries… So you must wire the host routes yourself."
**All of that is false.** The package ships `src/Laravel/Http/Controllers/Dashboard/PassportController.php` (~35KB) and registers the routes in `src/Laravel/Http/Controllers/Dashboard/DashboardRoutes.php` (~lines 116-118, 120, and the anonymous pair ~163-186). The provider also exposes `Route::telegramWebhook`/`telegramWeb` macros (`src/Laravel/Providers/TeleframeServiceProvider.php:963,979`), so "the package's only route registrar" is false too.
**THIS IS NOT DOCUMENTATION HYGIENE — IT REMOVES A CONTROL.** An integrator who follows §4 and hand-rolls routes gets three things wrong, in ascending severity:
  1. duplicate routes (cosmetic);
  2. **loses the session binding** — the one-time nonce's `sessionUserId` is consumed and checked against the presenting session INSIDE the login service, so calling the facade directly skips the enforcement point, not just the middleware;
  3. **loses the anonymous-login rate limit** — `DashboardRoutes.php:163-185` applies `loginRateLimit()` (default 10/min PER IP) to both anonymous passport routes INCLUDING the nonce-minting one. A hand-rolled pair has NO CEILING, becoming an unthrottled oracle for validating attacker-supplied signed blobs on an endpoint whose entire purpose is to accept exactly that.
**FIX: delete the false claims and replace them with the truth** (~4 lines): the package ships the routes; `DashboardRoutes::register()` registers them; name the route names; and LINK the documentation.
⚠️ DO NOT copy a route table into README. The table already lives at `docs/telegram-passport.md` (§3.2, around lines 96-108) and `docs/usage/passport.md` describes the nonce/session binding. Duplicating the table into README recreates the two-homes problem that made this drift possible in the first place.
⚠️ ALSO: `docs/usage/integration.md` (~723) REPEATS THE SAME FALSE CLAIM. Fix that occurrence too — it is a 3-site fix, not 1.
Delete outright from README: the §4 heading, "no Passport HTTP endpoints", "no Passport controller anywhere under src/Laravel/Http/", "contains zero Passport entries", "the package's only route registrar", and the whole "you must wire the host routes yourself" instruction including its `Passport::issueNonce()` / `Passport::login($update, $sessionUserId)` recipe.

=== VERIFY (required, before you report) ===
1. Re-read every hunk you changed against the SHIPPED code you cited. Specifically confirm: `--ask-passphrase` exists in `TstoreCommand.php`'s option list AND `--ask-passphrase` is ABSENT from `BackupCommand.php`'s; `passphrase-file` is present in both; `DashboardRoutes.php` really registers those routes; and `telegram-passport.md` §3.2 really carries the route table you are linking to.
2. `timeout -k 5 30 grep -rn -- "--passphrase=" --include=*.md .` — after your fix this must return hits ONLY where they are legitimately discussing that the option was REMOVED (i.e. the docs you are quoting), not as an instruction to use it.
3. `timeout -k 5 30 grep -rni "no passport\|zero passport\|wire the host routes" README.md docs/usage/integration.md` — must return nothing.
4. Confirm you changed no file outside your three.

=== REPORT ===
- Every hunk, with before/after text for each changed line and the code line that justifies it.
- The two-ladder substitution table you used (tstore vs backup), showing you did not cross-contaminate them.
- Verbatim output of both greps.
- Anything you found that CONTRADICTS the brief above — say so loudly rather than proceeding; a wrong premise here is worse than an unfinished edit.
- Anything you could not fix.
Do NOT commit. I will review and commit.

I'll start by reading the shipped code to verify the brief's premises before editing.

All premises verified. Now applying FIX 1 to `docs/usage/store-backup.md`.

Now the `backup` block — `--passphrase-file=` only, no `--ask-passphrase`.

Now `docs/usage/integration.md:815` — the single table cell.

FIX 1 done. Now FIX 2 — README §4.

Grep 1 mis-parsed (`--include=*.md` was shell-globbed). Re-running verbatim.

The brief's grep command has an argument-order bug: `--` ends option parsing, so `--include='*.md'` after it is treated as a filename. Re-running with the correct order.

Both fixes applied. All premises in the brief verified against shipped code before editing.

## FIX 1 — the deleted `--passphrase=` option

### Substitution table used (no cross-contamination)

| Command | Option used | Justifying code |
| --- | --- | --- |
| `tstore put/get/verify` | `--ask-passphrase` | `TstoreCommand.php:68` `{--ask-passphrase : Prompt for the object passphrase on a hidden TTY prompt}` |
| `tstore` (options list) | `--passphrase-file=PATH`, `--ask-passphrase` | `TstoreCommand.php:67-68`; ladder at `:772-789` env → file → prompt |
| `backup run/restore/verify` | `--passphrase-file=PATH` **only** | `BackupCommand.php:62` declares `--passphrase-file=` and **no** `--ask-passphrase`; its prompt at `:567` is unconditional on a real TTY |
| `backup` (prose) | env / `--passphrase-file=PATH` / hidden prompt — "NEVER `--passphrase=`" | `BackupCommand.php:542-546` docblock + the error string at `:593-595` |

I did **not** add `--ask-passphrase` to any backup example.

### Hunks

`docs/usage/store-backup.md:97,98,101` — three example lines, `--passphrase=…` → `--ask-passphrase`.
`docs/usage/store-backup.md:109-110` — the dangling sentence deleted (`Options: … --passphrase= …` + "The passphrase may come from env `TELEGRAM_TSTORE_PASSPHRASE` instead of the flag"), replaced with the options list plus the `docs/backup.md:199` wording, adapted to tstore's env var (`TELEGRAM_TSTORE_PASSPHRASE`, confirmed at `TstoreCommand.php:772`) and its `--ask-passphrase`-armed prompt (`:786`).
`docs/usage/store-backup.md:144,145,146` — backup examples → `--passphrase-file=./vault.key`.
`docs/usage/store-backup.md:151` — **beyond the brief's line list**: `- \`--passphrase\` may come from \`TELEFRAME_BACKUP_PASSPHRASE\`` was the same defect (names a flag that doesn't exist), replaced with the same "Passphrase handling" sentence. Flagging it because the brief only listed 144-146.
`docs/usage/integration.md:820` (was 815) — single table cell, compact form.

## FIX 2 — README told integrators to hand-roll Passport routes

Verified: `DashboardRoutes.php:116-118` registers `teleframe.passport.show/.start/.callback`; `:182-185` registers `teleframe.passport.login.start/.login.callback`; `:171-176` attaches `throttle:$limit,1` to the anonymous group where `$limit` = `loginRateLimit()` (default 10/min); `PassportController.php` is 35,335 bytes.

Deleted from README: the §4 heading, "It ships **no Passport HTTP endpoints**", "no Passport controller anywhere under `src/Laravel/Http/`", "the package's only route registrar", "contains zero Passport entries", and the whole "you must wire the host routes yourself" recipe including `Passport::issueNonce()` / `Passport::login($update, $sessionUserId)`. Replaced with 4–8 lines naming both route-name pairs and linking `docs/telegram-passport.md`. **No route table copied** — it already lives at `docs/telegram-passport.md:106-108` (§3.2) and the anonymous pair at `:169-170`.

`docs/usage/integration.md:720` — the same false claim, replaced. That's the third site.

## Greps (verbatim)

```
$ grep -rn --include='*.md' -- "--passphrase=" .
./docs/backup.md:199:  `--passphrase-file=PATH`, or a hidden prompt — NEVER `--passphrase=`
./docs/usage/integration.md:820:| `teleframe:backup {action}` | … `--passphrase-file=` (or env `TELEFRAME_BACKUP_PASSPHRASE` or a hidden prompt — NEVER `--passphrase=`, argv is visible in `ps` and shell history; never logged or echoed) …
./docs/usage/store-backup.md:114:**no** `--passphrase=` option and passing one is a leaked secret, because argv
./docs/usage/store-backup.md:157:  blocks on it) — NEVER `--passphrase=`; argv is visible in `ps` and in shell
.brain/evidence/2026-10-12-options-briefs/docs.md:10,11
.brain/evidence/2026-10-11-defect-hunt-full-ledger.md:372
.brain/missions/2026-10-12-defect-hunt-execution-plan.md:29
```
Every hit is either the pre-existing "NEVER" prose or another lane's `.brain` evidence archives. Zero instructions to use the option.

```
$ grep -rni "no passport\|zero passport\|wire the host routes" README.md docs/usage/integration.md
(no output, exit 1)
```

## Contradictions with the brief

**One, and it is in the verification command, not the premises.** The brief's grep `grep -rn -- "--passphrase=" --include=*.md .` cannot work: `--` terminates option parsing, so `--include=*.md` is consumed as a *filename* and grep exits 2 with `grep: --include=*.md: No such file or directory` (and the shell also glob-expands the unquoted `*.md`). I ran it with the flags first: `grep -rn --include='*.md' -- "--passphrase=" .` → exit 0, output above. Every code premise in the brief checked out exactly as stated.

## Not fixed

Nothing in scope. I touched only the three owned files; `git diff` on those paths shows exactly the hunks above. The other 14 modified files in `git status` belong to concurrent lanes and were not touched by me. Not committed.
