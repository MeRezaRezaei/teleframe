You are an L2 READ-ONLY extraction agent. You read a slice of a verbatim archive and report LIVE DEMANDS. You write NO files at all. Return your findings as your final message text.

WORKING DIRECTING: /home/me/Documents/projects/teleframe

## Your slice (10 files, all READ-ONLY)
- .brain/verbatim/2026-09-22-company-account-hot-reload-listen-react.md (3.7 KB)
- .brain/verbatim/2026-09-22-senior-inspection-requirement.md (658 B)
- .brain/verbatim/2026-09-23-fix-wave-completion-merge-and-rescan.md (315 B)
- .brain/verbatim/2026-09-24-ci-gates-via-gh.md (381 B)
- .brain/verbatim/2026-09-24-follow-all-verbatims.md (277 B)
- .brain/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md (4.9 KB)
- .brain/verbatim/2026-09-24-security-directive-no-session-in-client.md (777 B)
- .brain/verbatim/2026-09-24-separation-of-concerns-package-vs-laravel.md (1.3 KB)
- .brain/verbatim/2026-09-25-full-power-review-fix-gitlab-ci-and-verbatim-completeness.md (2.3 KB)
- .brain/verbatim/2026-09-29-session-crashes.md (5 KB)

## Context you need
`.brain/verbatim/` holds the OPERATOR'S OWN raw words, byte-for-byte, spanning 2026-09-03 to 2026-10-10. Most of the archive has already been built. Your job is to find what the operator DEMANDED that is NOT obviously already done.

These curated files are (per `.brain/verbatim-coverage.md` §5) verbatim = user role=text parts only, so they should already be operator words — but CHECK, because some contain agent-authored text.

IMPORTANT KNOWN RULINGS for your slice — the coverage ledger records these as already resolved, so do NOT re-report them as open goals:
- The 2026-09-24 "CI via GitHub" directive was **superseded on 2026-09-25** by the operator's GitHub→GitLab switch (`.gitlab-ci.yml` became the live config, `gitlab.pubg-sell.ir`). It is then FURTHER superseded by the 2026-10-08 decision recorded as **D-035** (GitLab demoted to a private/public split only; all CI moved to GitHub Actions). Report the CI-platform arc accurately with both stages, but do not list "set up CI" as a fresh open goal.
- The 2026-09-24 "follow ALL verbatims" directive is recorded as **done (active)** — it is a process rule, not a deliverable.
- The 2026-09-24 notification/logger + Telegram-as-backup + passport-login + bot-framework release scope is recorded in the ledger as **all landed**, with commit hashes for passport login (`52fdd343`) and backup (`c3435efd`, `9f71e3dc`) and tstore (`506f5bc7`).
- The 2026-09-24 security directive (real Telegram session must never reach the browser) is recorded as **done (active)**, BUT with one item explicitly left open and **user-gated**: "SEC-3" — session revocation in Telegram + history purge of the 2 reachable credential blobs. THAT is a live open demand: report it with the operator's words if you find them in your files, and note it needs a human.
- `2026-09-29-session-crashes.md` is very likely process/orientation material about session crashes and resuming. Report what it actually is; if it yields no deliverable, say so.

## Hard constraints
- READ-ONLY. Write nothing. Create nothing. No edits, no new files, no scratch files in the repo.
- NEVER run `git add`, `git commit`, `git push`, `git checkout`, `git stash`, `git reset`, `git add -A`. A concurrent swarm shares this worktree.
- NEVER read `.env` or any file with credentials/session strings/access hashes. Never print one.
- Do NOT run migrations, `teleframe:regenerate`, `teleframe:backfill`, `teleframe:daemon`, `migrate:fresh`, or `bin/generate-mirror-shape.php`. Do NOT contact Telegram.
- BOUND EVERY COMMAND: `timeout -k 5 <secs> <cmd>`.
- You may run READ-ONLY verification commands (grep, ls, test -f, git log) to check whether a demanded thing was built.

## What to look for
A **live demand** is something the operator asked for that may not be satisfied yet. For each one, report:
1. The **load-bearing quoted phrase** from the operator's own words (verbatim, spelling untouched).
2. Which file (and line number) it came from.
3. Your best reading of whether it is ALREADY DONE or STILL OPEN — and if you claim DONE, name CONCRETE EVIDENCE (a file path under src/, a test file, a commit hash, a config key). If you cannot find evidence, say `open` or `unknown — no evidence found`. DO NOT GUESS.

Things that are NOT goals and must NOT be reported as goals:
- Pure process/orientation remarks ("go on it", "use full power", "resume the session").
- Session-crash bookkeeping that asks only for a resume.
- Things the ledger above already records as DECIDED and settled — reference the ruling, don't re-list them as work.

Also flag any demand that CONTRADICTS another demand or looks like it conflicts with a mainline goal. If unsure whether it conflicts, report it and say you are unsure.

## Output format
Return a markdown list, one entry per demand:

```
### <short slug>
- **Operator's words:** "<exact quote>"
- **Source:** <file>:<line>
- **Status claim:** open | already-done | unknown
- **Evidence (if already-done):** <path(s) or commit(s)>
- **Notes:** <one line, or "—">
```

Then a closing section:
```
## Files read
<one line per file: filename, and if it yielded NO live demand, say so and why>
```

Be honest about uncertainty. Say "unknown" rather than inventing a confidence. Do not manufacture goals to fill space — an empty file result is a legitimate finding.

I'll read all 10 files in my slice.

## Findings

### handler-singleton-hot-load
- **Operator's words:** *"ok listen i forgot to tell you that the handler is a singale ton i dont know if its implemented with single ton design or not but it must be unelsss things will not work properly and also the handler should hot load acocunts and bots and anything codes work with"*
- **Source:** `.brain/verbatim/2026-09-22-company-account-hot-reload-listen-react.md:13`
- **Status claim:** already-done
- **Evidence (if already-done):** `src/Teleframe/Handler/HandlerRegistry.php:35` (`public static function instance(): self`), container binding delegating to it in `src/Laravel/Providers/TeleframeServiceProvider.php`; `tests/Handler/HandlerRegistryTest.php`, `tests/Handler/ObserveApiTest.php`, `tests/Handler/ObserveBotKindTest.php`. Index entry Cycle 4 (`.brain/verbatim-goals.md:200-259`) is `[x]` with per-sub-item proof.
- **Notes:** Same file's Resolution notes are AGENT-authored (lines 24-45), not operator words — the verbatim block is lines 13-22 only.

### redis-two-hot-reload-listen-ignore
- **Operator's words:** *"all of the above and also search for the redis hot reload two connection i told my agent to make it before i dont know why you did not talk about it add this verbataim and make sure to investigate for finding out the full capabilties in my mind about this app the fact is it is going to handle a telegram account for the rest of a compnay and for this for its package we need a lot of hot relaod things that lets the app to program for listening for event s of telegram and react or observe for update etc"*
- **Source:** `.brain/verbatim/2026-09-22-company-account-hot-reload-listen-react.md:16`
- **Status claim:** already-done
- **Evidence (if already-done):** `src/Teleframe/Bus/StreamSchema.php:28` (`RELOAD_CHANNEL = 'tg:bus:reload'`), `src/Teleframe/Ingest/UpdateRoutingCache.php:30` (`KEY = 'tg:routing:rules'`), `src/Teleframe/Ingest/UpdateRouter.php`, `RoutingEventGateway.php`, `RoutingSettingsObserver.php`, `src/Teleframe/Ingest/AccountRouteSeeder.php`, `src/Laravel/Console/DaemonCommand.php:58`. Tests: `tests/Control/DaemonAutoRegistrationTest.php`, `tests/Ingest/HotReloadLiveTest.php` (live-gated), `bin/live-hot-reload-proof.php`.
- **Notes:** —### laravel-user-read-only-scoping
- **Operator's words:** *"we should manage to let it work with laravel user sesssion since after all we are going to use it in laravel and limit it using this like later on i am telling you this user of laravel should only have read only acces to this telgram account or that bot account"*
- **Source:** `.brain/verbatim/2026-09-22-company-account-hot-reload-listen-react.md:19`
- **Status claim:** already-done (code) / live-unproven (browser)
- **Evidence (if already-done):** `src/Laravel/Http/Middleware/ScopeTelegramReadOnly.php`, `src/Laravel/Http/Middleware/RequireTelegramUserSession.php` (deny-by-default, 401 anonymous), `src/Laravel/Services/RelayReadOnlyGrants.php`, `src/Laravel/Services/ReadOnlyVaultDispatch.php`, config keys `TELEFRAME_RELAY_READ_ONLY_*` at `src/Laravel/config/teleframe.php`.
- **Notes:** The index records a hard-won correction (`.brain/verbatim-goals.md:295-360`): the HTTP middleware never ran inside the `teleframe:relay` daemon, so the guard is now armed from the relay ticket grant. No live browser session has yet driven a refused SEND — that half is the operator's own step (see next entry).

### live-validation-needs-the-operator
- **Operator's words:** *"ok wait you cant validate it without me it needs interaction and one security big risk is there"*
- **Source:** `.brain/verbatim/2026-09-24-security-directive-no-session-in-client.md:6-7`
- **Status claim:** open — but owner-gated by the operator's own words
- **Evidence (if already-done):** n/a. The ledger records this exact sentence at `.brain/verbatim-goals.md:2247` as the reason Cycle 8/8a browser E2E stays open.
- **Notes:** No agent-side action can discharge it; it requires the operator in a browser. Do not treat as an autonomous goal.

### no-real-telegram-session-in-the-client
- **Operator's words:** *"its the tg session string gets into client it must not be like this no real telegram session should not get into client we need to make each of our laravel users a separate new session just like what telegram does but the end point is our app"*
- **Source:** `.brain/verbatim/2026-09-24-security-directive-no-session-in-client.md:6-12`
- **Status claim:** already-done
- **Evidence (if already-done):** ruled Cycle 8a in `.brain/verbatim-coverage.md:127`; `src/Laravel/Http/Middleware/RequireTelegramUserSession.php`; `src/Laravel/Services/RelayTicketBroker.php` / `RelaySessionResolver.php` (vault-scope session, never a session string); `src/Laravel/Http/Controllers/Dashboard/RelaySwitchController.php`. `php bin/scan-credentials.php` is the standing guard.
- **Notes:** The **SEC-3 remainder (session revocation in Telegram + history purge of the 2 reachable credential blobs) is NOT stated in any of my 10 files.** I grepped: the words `revok|purge` appear only in `2026-09-14-…`, `2026-09-26-notes.md`, `2026-09-27-notes.md`, `2026-09-29-notes.md`, `2026-10-02-notes.md`, `2026-10-03-notes.md` — i.e. SEC-3's operator wording lives in another slice and must be quoted from there. Its state is `open`, `user-gated` (two owner-only decisions: `git filter-repo` history rewrite, and terminating the session in Telegram), recorded at `.brain/verbatim-goals.md:971`.

### package-vs-laravel-separation-of-concerns
- **Operator's words:** *"the package is limited to pakage ssytem this means the login should happen in app and it passes the thing for package but package usese the universal laravel auth middleware … now what you show me does not have login page and i think you did not seprated these two specific concerns"*
- **Source:** `.brain/verbatim/2026-09-24-separation-of-concerns-package-vs-laravel.md:6-20`
- **Status claim:** already-done
- **Evidence (if already-done):** ruled Cycle 8b in `.brain/verbatim-coverage.md:128` (N5, "done (active)"); `docs/usage/host-install.md` + `docs/usage/integration.md` document the two-app split; `src/Laravel/Http/Middleware/{RequireTelegramUserSession,ScopeTelegramReadOnly}.php` implement "universal Laravel auth middleware + policy layers after the package's MTProto network layer".
- **Notes:** The operator's complaint was literally "does not have login page" — correct resolution is that the *package* must not ship one, so the absence of a package login page is the fix, not a gap.

### notification-logger-with-premium-and-failure-watchdog
- **Operator's words:** *"it can notify if something did not come into a log channel as a result of failures since if a database backup did not come it means something is breaking so the temporal schedule can be used to notify in case the update related to backup did not come in time."* and *"you must do an enhanced check on what one can send or cannot also if they have premium or not since if they have premium the limit will be lost"*
- **Source:** `.brain/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md:32-36` and `:24-26`
- **Status claim:** already-done
- **Evidence (if already-done):** `src/Teleframe/Notify/PremiumProbe.php`, `PremiumStatus.php`, `CapabilityCheck.php`, `CapabilityTable.php`; the failure-watchdog is `src/Teleframe/Notify/NoShowWatchdog.php` + `WatchAlert.php` + `WatchState.php` + `src/Teleframe/Notify/NotifyCommand.php:24-43` (`watch register/status/touch/check`, cadence matching `BackupScheduleSpec`'s backup-watchdog-check). Long-message→file splitting: `MessageSegmenter.php`, `HtmlAttachment.php`, `MtProtoDocumentUploader.php`.
- **Notes:** Ledger already rules this area landed; I am reporting only because I verified the two most specific sub-clauses exist in code.

### telegram-as-backup-store
- **Operator's words:** *"it make files into 4 gig chunks and put a pass and sends them into a channel and the metadata of them will be the message context"* / *"we can simply dump the laravel database and make a backup from it in schedules"*
- **Source:** `.brain/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md:38-60`
- **Status claim:** already-done
- **Evidence (if already-done):** `src/Teleframe/Store/ChunkPlanner.php` (4 GiB cap), `ManifestMac.php`, `ObjectManifest.php`, `MetadataMessage.php`, `TelegramStoreChannel.php`, `src/Teleframe/Store/Backup/{DatabaseDumper,DatabaseBackupService,TemporalBackupScheduler}.php`, commit `506f5bc7` (tstore) per the ledger.
- **Notes:** FTP/rsync intentionally not built — the operator's own words settle it: *"with ftp or rsync or s3 api the s3 is good"*.

### bot-and-user-app-framework
- **Operator's words:** *"we need a way to make bot and user apps that are going to respond to some updates and or schedule telegram calls … in fact it's a core package that is going to let me make programs of telegram using it … just give me a facade in codes to call for what i want from it."*
- **Source:** `.brain/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md:68-77`
- **Status claim:** already-done (with one half host-wired only — already on record)
- **Evidence (if already-done):** `src/Teleframe/App/` (AppDefinition, AppRegistry, AppResponder, AppRuntime, AppCallSpec, AppTrigger, …11 files), facade `TelegramApp` + `Teleframe::app()`, `src/Laravel/Console/AppCommand.php`, commit `723b367c`; `docs/usage/app-framework.md`.
- **Notes:** Ledger correction already records it (`.brain/verbatim-goals.md`, Cycle 12 ⚠): the respond half works; the recurring-schedule half requires a host-bound `TemporalScheduleClient` (`src/Laravel/AppServiceProvider.php:252`, `src/Laravel/config/app.php:63`). The operator said "**and or** schedule", so the closed `[x]` stands.

### redis-set-nx-ex-for-the-backup-lock
- **Operator's words:** *"by the way do your recomandantion redis is not there to not get into use in fact its for optimizatin of this big app"*
- **Source:** `.brain/verbatim/2026-09-25-full-power-review-fix-gitlab-ci-and-verbatim-completeness.md:10-11`
- **Status claim:** already-done
- **Evidence (if already-done):** `src/Teleframe/Backup/BackupRunner.php` (`acquireSetLock`), consumed by `src/Teleframe/Backup/Pruner.php:71-84` ("the SAME key the runner holds for the whole backup", with a documented proceed-without-lock degradation when Redis is unavailable).
- **Notes:** —

### usage-docs
- **Operator's words:** *"Yes, add usage docs"*
- **Source:** `.brain/verbatim/2026-09-25-full-power-review-fix-gitlab-ci-and-verbatim-completeness.md:20`
- **Status claim:** already-done
- **Evidence (if already-done):** `docs/usage/` — README.md, app-framework.md, host-install.md, integration.md, mtproto.md, notify.md, passport.md, store-backup.md.
- **Notes:** —

### ci-platform-arc (reported for accuracy, NOT an open goal)
- **Operator's words (2026-09-24):** *"you mmust put these long tests and such like these things into github ci using gh command … insted of long waits"* → **Operator's words (2026-09-25):** *"change git hub ci to gitlab ci"* + *"the git lab cridits are not avalialbe at the moment you just ocntinue keep those tests for later"* → superseded by **D-035**.
- **Source:** `.brain/verbatim/2026-09-24-ci-gates-via-gh.md:6-8`; `.brain/verbatim/2026-09-25-full-power-review-fix-gitlab-ci-and-verbatim-completeness.md:13-16`
- **Status claim:** already-done (superseded twice)
- **Evidence (if already-done):** `56b40abe` (GitLab switch), then `ddbdef18` "ci: move CI/CD to GitHub Actions; GitLab becomes the private/public split" (the D-035 end state). `.github/workflows/` is live; `.gitlab-ci.yml` retained for the private/public split only.
- **Notes:** Per your ruling — not re-listed as fresh work. GitLab "credits unavailable / keep for later" was a same-day deferral, resolved by the later switch.

## Files read

- `2026-09-22-company-account-hot-reload-listen-react.md` — **4 live demands**, all already-done: handler singleton + hot load; Redis-two hot reload / listen-react; Laravel-session read-only scoping; (its "429 / do full power" line 22 is process). Lines 24-45 are agent-authored Resolution notes, not operator words.
- `2026-09-22-senior-inspection-requirement.md` — **already-done**: report at `.brain/test-reports/2026-09-22-senior-inspection.md` (+ round-2), branch `inspection/2026-09-22-senior-test`, commits `f1e3d648` / `1ada41d0` / `4cd365e9`, merged `c70086ee`. **Stale-path note:** `.brain/verbatim-goals.md:20,448,466,483` still cite `docs/test-reports/…`, which no longer exists — those docs moved to `.brain/test-reports/` in commit `f3ab9489`. Documentation drift, not an operator demand.
- `2026-09-23-fix-wave-completion-merge-and-rescan.md` — **no live demand.** "do the remaining … merge … return to verbatim and scan for weakness" is the friction-cycle process rule; the resulting fix wave landed (`1ada41d0`, `a3a4912a`, `5e7e447c`).
- `2026-09-24-ci-gates-via-gh.md` — **no live demand** (superseded arc, reported above for accuracy only).
- `2026-09-24-follow-all-verbatims.md` — **no live demand.** Process rule, already recorded done (active).
- `2026-09-24-notification-logger-backup-and-bot-framework.md` — **3 live demands**, all already-done: notification/logger core with premium check + failure watchdog; Telegram-as-backup store (4 GiB chunks + scheduled Laravel DB dump); bot/user app framework. Passport login is the 4th area and also landed (`src/Teleframe/Passport/` 20 classes, `docs/usage/passport.md`, `docs/telegram-passport.md`; commit `52fdd343` per the ledger — I verified the tree, not that hash).
- `2026-09-24-security-directive-no-session-in-client.md` — **2 items**: the no-session-in-client rule (already-done), and the operator's own statement that live validation needs him (owner-gated). **SEC-3's wording is not in my slice.**
- `2026-09-24-separation-of-concerns-package-vs-laravel.md` — **1 live demand**, already-done (Cycle 8b / N5).
- `2026-09-25-full-power-review-fix-gitlab-ci-and-verbatim-completeness.md` — **2 live demands**, both already-done: Redis `SET NX EX` backup lock; usage docs. The crash line and the "Fix everything" line are process/review-wave, already discharged (`dc3be188`).
- `2026-09-29-session-crashes.md` — **no deliverable demand, confirmed.** It is explicitly curated, non-verbatim crash bookkeeping (its own header: "NOT extracted from the chat store, and deliberately not merged into the byte-for-byte archive"). Its four quoted directives are resume/full-power/process instructions and are pointers to `2026-09-27-notes.md` and `2026-09-29-notes.md`, which are outside my slice. Its only durable outputs are working practice (`git status` + `php -l` on dirty files after each crash), already applied.

**No contradictions found between demands in my slice and the mainline.** One thing to watch: the read-only guard is code-complete but only unit/integration-proven; its live proof is the Cycle 8 browser E2E, which the operator reserved for himself.
