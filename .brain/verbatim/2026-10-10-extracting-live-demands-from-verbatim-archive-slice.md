You are an L2 READ-ONLY extraction agent. You read a slice of a verbatim archive and report LIVE DEMANDS. You write NO files at all. Return your findings as your final message text.

WORKING DIRECTORY: /home/me/Documents/projects/teleframe

## Your slice (7 files, all READ-ONLY)
- .brain/verbatim/2026-09-15-mysql-truth-false-positive-fix-and-domain-curation.md (3.5 KB)
- .brain/verbatim/2026-09-16-parallel-subagent-speedup-and-deep-wire-psr3.md (6.2 KB)
- .brain/verbatim/2026-09-17-update-state-backfill-full-history.md (1.5 KB)
- .brain/verbatim/2026-09-18-gap-sweep-queries-depth-and-proxy-tunneling.md (777 B)
- .brain/verbatim/2026-09-19-os-stop-resume.md (770 B)
- .brain/verbatim/2026-09-20-verbatim-history-rebuild-and-control-layer.md (17 KB)
- .brain/verbatim/2026-09-21-harness-app-fact.md (2.4 KB)

## Context you need
`.brain/verbatim/` holds the OPERATOR'S OWN raw words, byte-for-byte, spanning 2026-09-03 to 2026-10-10. Most of the archive has already been built. Your job is to find what the operator DEMANDED that is NOT obviously already done.

SPECIFIC to your slice:
- `2026-09-21-harness-app-fact.md` is headed `NOT VERBATIM — relocated agent note`. Per `.brain/verbatim-coverage.md` §8b it is agent-authored prose that was misfiled inside a verbatim day file, deliberately relocated out. Say so and extract NO goals from it.
- `2026-09-20-verbatim-history-rebuild-and-control-layer.md` contains the "we are sitting in the middle of telegram and world" control-layer/relay directive, and a GDPR/storage directive. Note that the coverage ledger's §2c table already records chunks C1–C8 of the control layer as **done** with commit hashes — use that as a cross-check but verify any DONE claim yourself against the tree.

These curated files are (per `.brain/verbatim-coverage.md` §5) verbatim = user role=text parts only, so they should already be operator words — but CHECK.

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
- Pure process/orientation remarks ("go on it", "resume", "use full power", "why you are running one agent").
- Session-crash bookkeeping.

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

I'll start by reading my slice files.

HAND_OF_THE_KING exists at `/home/me/Documents/projects/HAND_OF_THE_KING` — demand satisfied. Store, Backfill, Control, Daemon all exist. Now let me verify the specific demanded sub-chunks with concrete greps.

I have enough evidence. Compiling findings.

### mysql-mirror-not-app-routes
- **Operator's words:** "its been two days and the teleframe database has more than one tousind tables i am wondring why you are unable to do a simple task… the current tables are all routes of end points of the app not reversed engired database of telgram"
- **Source:** `.brain/verbatim/2026-09-16-parallel-subagent-speedup-and-deep-wire-psr3.md:27` (and the same accusation in its own words at `2026-09-15-…:12`: "the tables in the mysql is still the same shit and you are continusly false posite reaching goal")
- **Status claim:** partially done — built, but the mirror-fidelity line is still the active mainline
- **Evidence (if already-done):** `bin/audit-fidelity.php` (113 KB, reads TL + migrations at run time), `src/Teleframe/Mirror/Models/`, and the closing commits `05e1488d` "feat(mirror): fold six fabricated scalar child tables — COPYING-GAP=0" and `b69a7ce2`/`5cfa93ed`/`3781fb60` (fabricated-scalar-table folding). `.brain/decisions.md:240` still records two standing type-infidelity COPYING-GAPs (`tf_stars_transactions_extended_media.id`, `tf_stars_transactions_stargift.id`).
- **Notes:** This is not a closable one-shot; it is the "copy Telegram, don't design the DB" directive that recurs verbatim on 2026-10-05. Treat as standing mainline, not a fresh goal.

### knowledge-mem-always-used
- **Operator's words:** "my expilicit order is to alswys use memory the knoslwdge mem is not installed here for fun"
- **Source:** `.brain/verbatim/2026-09-16-parallel-subagent-speedup-and-deep-wire-psr3.md:30`
- **Status claim:** already-done
- **Evidence (if already-done):** `~/.nowledge-mem/` exists on disk; the `nowledge_mem_*` tool family is bound in this session; the multi-parallel doctrine mandates `nowledge_mem_context_bundle` at session start, and `.brain/verbatim.md:297` carries the "must check memory, do NOT ask the user for discoverable facts" rule into the archive.
- **Notes:** —

### reverse-engineering-skills-installed
- **Operator's words:** "fire some sub agent to find you the best reverse enginering skills and install them the search must be enhanced and finding some best of reverse enginering skills"
- **Source:** `.brain/verbatim/2026-09-15-mysql-truth-false-positive-fix-and-domain-curation.md:15`
- **Status claim:** already-done
- **Evidence (if already-done):** `~/.agents/skills/ghidra-headless/` and `~/.agents/skills/protocol-reverse-engineering/` both present in the installed skill set.
- **Notes:** —

### clone-hand-of-the-king
- **Operator's words:** "use my gh command and clone my hand of the king repo inside the documents projects dir i need the repo to work on it"
- **Source:** `.brain/verbatim/2026-09-15-mysql-truth-false-positive-fix-and-domain-curation.md:43`
- **Status claim:** already-done
- **Evidence (if already-done):** `/home/me/Documents/projects/HAND_OF_THE_KING/.git` exists, `origin = https://github.com/MeRezaRezaei/HAND_OF_THE_KING.git`.
- **Notes:** Live working dir, outside this repo; nothing in the teleframe tree depends on it that I could find.

### full-account-history-to-message-id-one
- **Operator's words:** "at first work it must make sure to have all updates from number on to the current inserted into database… i need the full acount hsitory in my database to let me work with it"
- **Source:** `.brain/verbatim/2026-09-16-parallel-subagent-speedup-and-deep-wire-psr3.md:63` (restated 6× through the day); `2026-09-17-update-state-backfill-full-history.md` is titled after it.
- **Status claim:** already-done
- **Evidence (if already-done):** `src/Teleframe/Backfill/` — `BackfillWorker.php`, `DialogDiscovery.php`, `FetchQueue.php`, `EloquentCursorStore.php`, `MemoryCursorStore.php`, `CursorStoreContract.php`; tests `tests/Backfill/CrawlReachesMessageIdOneTest.php`, `CrawlToMessageIdOneCases.php`, `MultiEndpointHistoryLandsTest.php`, `ReplayedHistoryPageConvergesTest.php`; CLI `teleframe:backfill`.
- **Notes:** Implemented as a cursor crawl rather than a single "chunk from message 1" call — MTProto has no such call; the demand is met in the only shape the protocol allows.

### live-app-e2e-against-real-situation
- **Operator's words:** "the full live app in use should be tested agains real situation the full sync the full update shit and you are making me angry by being lazy"
- **Source:** `.brain/verbatim/2026-09-16-parallel-subagent-speedup-and-deep-wire-psr3.md:48`
- **Status claim:** partially done — proven live at the time, but never made an automated gate
- **Evidence (if already-done):** `bin/prove-real-account.php`, `bin/live-hot-reload-proof.php`, `.brain/evidence/2026-09-22-cycle3-e2e.md`, `2026-09-23-cycle8-browser-e2e.md`, `2026-09-23-cycle8-tg-render.png`; coverage ledger §2c row C7 records a real `sendMessage`→Saved Messages `message_id=101074` round-trip.
- **Notes:** Contradiction risk with the project's own "live gates are opt-in and never part of CI" rule (AGENTS.md *Gates*). The operator wants standing live proof; the repo ships live proof as opt-in scripts. Flagging as a possible conflict — I am not sure which the operator now prefers.

### telegram-web-version-b-in-the-package
- **Operator's words:** "i need you to install version b of telegram in this packae and let it connect to our system so i can see the accounts in action just like what i see in real teelgram"
- **Source:** `.brain/verbatim/2026-09-17-update-state-backfill-full-history.md:12`
- **Status claim:** partially done — installed, routed, and relaying; the operator-visible half is still open
- **Evidence (if already-done):** `tgweb/` + `tgweb-patches/0001-getdc-host-override.patch` … `0004-relay-ticket-seam.patch`; `src/Laravel/Http/Controllers/TelegramWebController.php` serving `tgweb/dist`; `Route::get('tg', [TgController::class,'show'])` at `src/Laravel/Http/Controllers/Dashboard/DashboardRoutes.php:98`; `src/Core/MTProto/Transport/{RelayServer,WebSocketRelayServer,RelayFrameDialBridge}.php`; commits `8c9f1a6e`, `bb0142eb`.
- **Notes:** The coverage ledger's own C7 row names the open leg verbatim: "browser client `/tg` login still stock (human QR/phone one scan away)". So a human can look at it, but the vault session-injection that would make it show *our* mirrored accounts automatically is not built. This is the single most concrete OPEN leg in my slice.

### control-layer-sit-in-the-middle
- **Operator's words:** "the fact is we are sittign in the middle of telegram an dowrld… we should make those kind of channel that are realted to data… i can just have a telegram web client to show user what is inside our telegram accounts and in the middle we can control what data is passing to the client"
- **Source:** `.brain/verbatim/2026-09-20-verbatim-history-rebuild-and-control-layer.md:298`
- **Status claim:** already-done
- **Evidence (if already-done):** `src/Teleframe/Control/` — `RelayMessage.php`, `RelayFilter.php`, `RelayPipeline.php`, `AccountRelay.php`, `RelayTerminal.php`, `AccountUpdateStream.php`, `RelayAccountsCatalog.php`, `RelaySessionRegistry.php`; `src/Core/MTProto/Transport/{RelayServer,Obfuscated2Codec,WebSocketRelayServer}.php`; `src/Laravel/Services/RelayFactory.php` (`terminalFor`, `bridgeFor`). Commits `c8fd1d38`, `8c9f1a6e`, `531c6a23`, `bb0142eb` all resolve and are present in this repo's history.
- **Notes:** I independently verified all four ledger commit hashes resolve. The observe/modify/filter onion and the transport terminal are real code, not ledger fiction.

### telegram-backed-filesystem-facade
- **Operator's words:** "next i need some facade in laravel for its work just just like we are using laravel filesystem but in backgound it stores in telgram and also i saw the chuncks are not managed since telgram only accepts p to 4 gig and this is the exct sice we should put there"
- **Source:** `.brain/verbatim/2026-09-20-verbatim-history-rebuild-and-control-layer.md:298`
- **Status claim:** already-done, **with one deliberate deviation from the literal wording**
- **Evidence (if already-done):** `src/Laravel/Facades/TStore.php`, `Teleframe::store()` at `src/Teleframe/Teleframe.php:245`, `src/Teleframe/Store/{StoreService,ChunkPlanner,ChannelRegistry,StreamSealer,TelegramStoreChannel}.php`, provider bindings at `src/Laravel/Providers/TeleframeServiceProvider.php:618` and `:756-819` (amqp + temporal drivers), `src/Teleframe/Store/Queue/AmqpUploadQueue.php`, `src/Teleframe/Store/Schedules/TemporalSchedulePublisher.php`, tests `tests/Store/{ChunkPlannerTest,ChunkArithmeticTest,ChannelRegistryTest}.php`, CLI `teleframe:tstore`.
- **Notes:** **Possible conflict, unsure.** The operator said "up to 4 gig and this is the exct size we should put there". `ChunkPlanner` deliberately ships 3.90625 GiB premium / 1.953125 GiB free (`FREE_CAP = 524288 * 4000`, `PREMIUM_CAP = 524288 * 8000`), and documents at lines 17-29 *why* round GiB is unreachable with 512 KiB TDLib parts. I read this as the operator's intent correctly honoured (stay under the cap) rather than violated, but it is not "exactly 4 GiB" and a human may want to confirm.

### minio-per-channel-buckets-seam
- **Operator's words:** "i need to have each channel and deal with it as a bucket storage of min io… but the api is intact and its diffrent from the laravel storage i need it to be diffrent"
- **Source:** `.brain/verbatim/2026-09-20-verbatim-history-rebuild-and-control-layer.md:298`
- **Status claim:** already-done
- **Evidence (if already-done):** `src/Laravel/Store/MinioHotCache.php`, `src/Laravel/Store/S3GatewayContract.php`, `src/Laravel/Store/S3DurableVault.php` (explicitly documented at line 20 as a *replacement* for the engine's `MinioHotCache`, kept deliberately distinct), `src/Teleframe/Store/Cache/{HotCacheContract,EvictionPolicy,MemoryHotCache,NullHotCache}.php`, tests `tests/Store/ColdCopy*.php`.
- **Notes:** —

### session-as-seed-for-recovery
- **Operator's words:** "make sure you know how i orderd to store one of my seesion as seed so you can later on use the sessoin to bring things up"
- **Source:** `.brain/verbatim/2026-09-16-parallel-subagent-speedup-and-deep-wire-psr3.md:45`
- **Status claim:** already-done, **but it conflicts with a hard rule in AGENTS.md**
- **Evidence (if already-done):** `.brain/evidence/2026-09-23-cycle8-session-seed.md` plus its PNGs (`2026-09-23-cycle8-tg-sessionseed.png`, `-retry.png`); `bin/prove-real-account.php`; CLI `teleframe:vault-add-account` / `teleframe:vault-use-default`; config seam `teleframe.php` managed-vault-session contract.
- **Notes:** **Flagging the conflict.** AGENTS.md *Hard rules* states session strings are credentials and `php bin/scan-credentials.php` must find none in tree or history. The operator's "store my session" is satisfiable only via an out-of-repo/env-local path. The seed mechanism exists and the credential guard is green, so I read this as reconciled — but it is worth an explicit note so nobody "fixes" one by breaking the other.

### master-parallel-subagent-skill-published
- **Operator's words:** "ok i need to store the new skill in my npx npm github i dont know somewhere and stores it for later… ok do the github chores for it make a ralse config tech and so on so the thing really becomes somethign and lisence is mit"
- **Source:** `.brain/verbatim/2026-09-20-verbatim-history-rebuild-and-control-layer.md:24` and `:33`
- **Status claim:** already-done
- **Evidence (if already-done):** `/home/me/Documents/projects/goal-driven-parallel-agents/` — `LICENSE` (MIT, "Copyright (c) 2026 MeRezaRezaei"), `.release-please-manifest.json`, `CHANGELOG.md`, `CONTRIBUTING.md`, `ATTRIBUTION.md`, `.gitlab-ci.yml`; installed skill at `~/.config/opencode/skills/multi-parallel-nested-subagent-goal-driven-development/`.
- **Notes:** —

### strip-personal-info-from-the-skill
- **Operator's words:** "its time to use the skill to make sure the skill does not include my personal info it seems you made a lot of them there"
- **Source:** `.brain/verbatim/2026-09-20-verbatim-history-rebuild-and-control-layer.md:60` (repeated 3×)
- **Status claim:** **open** — the demand was made on 2026-09-20 and personal identifiers remain in the shipped skill
- **Evidence (if already-done):** none found — the opposite. Grepping the installed skill returns private-infrastructure and project identifiers: `references/environment-facts.md:5` (`https://gitlab.pubg-sell.ir/api/v4/`, runner `shared-baremetal-runner`), `references/ci-offload.md:59` and `references/operating-doctrine.md:83,85` (`GITLAB_HOST=gitlab.pubg-sell.ir`), `references/operating-doctrine.md:9-10` and `references/state-and-publishing.md:28` (names teleframe / ui2api / pubg-sell.ir as live sessions), `SKILL.md:1165,1836`. `LICENSE` also carries `Copyright (c) 2026 MeRezaRezaei`.
- **Notes:** I have not decided whether this is a real violation or an accepted trade (copyright attribution is conventional; the GitLab host is arguably operator infrastructure, not "personal info"). Reporting the facts, not a verdict. No commit in this repo touches it, and the skill lives outside the worktree, so nothing here can fix it in place.

### remove-openhands-from-repo-and-github
- **Operator's words:** "hey delete the repo on my gh acocunt and racraete it since still the open hand is there as ocntributor"
- **Source:** `.brain/verbatim/2026-09-20-verbatim-history-rebuild-and-control-layer.md:48` (and `:39`)
- **Status claim:** unknown — no evidence found either way
- **Notes:** Verifying this needs the GitHub API (`gh api repos/…/contributors`), which I did not call from a read-only slice. No commit in this repo's 840-commit history mentions openhands or contributor removal, which is consistent with it being a remote-side action only. Not a teleframe goal regardless — belongs to the skill repo.

### verbatim-archive-is-the-source-of-truth
- **Operator's words:** "there should be always a verbatim in docs and the goal of the sysem find meaning only when you read the verbatim… the main agent the one that is cotrolling the rest should always read the verbatim each time a context compaction happens"
- **Source:** `.brain/verbatim/2026-09-20-verbatim-history-rebuild-and-control-layer.md:51`
- **Status claim:** already-done
- **Evidence (if already-done):** `.brain/verbatim.md` (tail + full archive), `.brain/verbatim/` (per-day files), `.brain/verbatim-coverage.md` (208 lines, byte-verified against `~/.local/share/opencode/opencode.db`, extraction reproducible via `bin/build-verbatim-teleframe.py`), `.brain/verbatim-goals.md`; doctrine LAW 10 makes verbatim re-read mandatory post-compaction.
- **Notes:** This demand is what produced the machinery currently running this extraction. Fully discharged.

### goal-chaining-never-stop
- **Operator's words:** "when one goal is done you shold not stop it the verbatim contains the next goal you should only change the goal and ocntinue"
- **Source:** `.brain/verbatim/2026-09-20-verbatim-history-rebuild-and-control-layer.md:91` (and the seven-stage ladder at `:182`)
- **Status claim:** already-done
- **Evidence (if already-done):** `.brain/verbatim-coverage.md:108` records it as the active goal-chaining rule; it is codified as LAW 4/LAW 6/LAW 10 in `~/.config/opencode/skills/multi-parallel-nested-subagent-goal-driven-development/references/operating-doctrine.md`.
- **Notes:** Doctrine, not product code. Listed because it is a durable standing demand, not a task to be closed.

### harness-app-recorded
- **Operator's words:** "we made the other app laravel install for this dont you remember ? store the other laravel app that is getting used for testing this into verbatims so yo udont forget it and it has all things ready i already gave it a telegram sesion of my owne"
- **Source:** `.brain/verbatim/2026-09-20-verbatim-history-rebuild-and-control-layer.md:176`
- **Status claim:** already-done
- **Evidence (if already-done):** recorded in the **relocated** note `.brain/verbatim/2026-09-21-harness-app-fact.md` (`/home/me/Documents/projects/teleframe-app`, composer path-repo, role as client-in terminal) and in coverage ledger §2c row C6 with commit `531c6a23` (verified to resolve).
- **Notes:** Satisfied *by a non-verbatim artifact*. The operator asked for it in verbatim; the archive deliberately keeps verbatim pure of agent-authored prose (coverage §5, §8b). The information survived; the carrier changed. See the note below.

## Explicitly NOT extracted — `2026-09-21-harness-app-fact.md`

Per `.brain/verbatim-coverage.md` §8b and the file's own header, this file is headed `NOT VERBATIM — relocated agent note`. It is **agent-authored continuity prose that was misfiled inside the 2026-09-20 day file and deliberately relocated out** so that day file stays pure DB-derived user text. I extracted **zero goals from it** beyond the single operator demand it *records* (the harness-app note, quoted above, sourced from the 2026-09-20 file at line 176 where the operator's actual words live). Its own body — absolute paths, session-row caveats, sibling-worktree listings — is agent observation, not operator demand. Note it contains no credentials; it states so itself and I did not read any `.env`.

## Two things I could not confirm, stated plainly

1. **No GDPR demand exists in my slice.** I grepped all seven files for `gdpr` (case-insensitive): zero hits. The brief mentioned "a GDPR/storage directive" for 2026-09-20 — what is actually there is the **MinIO/TStore storage directive** at line 298, which I extracted as `telegram-backed-filesystem-facade` and `minio-per-channel-buckets-seam`. The GDPR wording lives in `2026-09-24-security-directive-no-session-in-client.md`, which is **not in my slice** and which I did not read.
2. **Two conflicts flagged rather than resolved** — the exact-4-GiB chunk size (implementation ships 3.90625 GiB with a written justification) and standing-live-e2e vs. the repo's opt-in-live-gates rule. Both are cases where I can see the operator's words and the code disagreeing; neither is mine to adjudicate.

## Files read

- `.brain/verbatim/2026-09-15-mysql-truth-false-positive-fix-and-domain-curation.md` — yielded 4 live demands (mirror-not-app-routes, RE skills, HAND_OF_THE_KING clone, knowledge-mem). The repeated "read the absoulte mode / speed up with paralel sub agents / make a hand off" entries are process, not goals, and are excluded.
- `.brain/verbatim/2026-09-16-parallel-subagent-speedup-and-deep-wire-psr3.md` — yielded 4 live demands (mirror-not-app-routes, knowledge-mem, full-history-to-id-1, live-e2e, plus session-as-seed). "its been two days…" and "your last command seems stucked" / "continue" are orientation, excluded.
- `.brain/verbatim/2026-09-17-update-state-backfill-full-history.md` — yielded 1 live demand, and it is the strongest OPEN leg in the slice: telegram-web-version-b-in-the-package (built and routed, but the operator-visible login/session-injection half is unfinished per ledger C7).
- `.brain/verbatim/2026-09-18-gap-sweep-queries-depth-and-proxy-tunneling.md` — **NO live demand.** The file's entire content is two verbatim entries, both the single character `.`. The filename promises gap-sweep/queries/proxy-tunneling content that is not in the file; that title is not supported by its body.
- `.brain/verbatim/2026-09-19-os-stop-resume.md` — **NO live demand.** One entry: "something stoped the os lets continue again". Session-crash bookkeeping, explicitly out of scope per my brief.
- `.brain/verbatim/2026-09-20-verbatim-history-rebuild-and-control-layer.md` — yielded 7 live demands (control-layer, TStore facade, MinIO buckets, master skill published, strip-personal-info **[open]**, verbatim-as-truth, goal-chaining). The ~40 "ok now jsut contiue the work" / "." / "some intruption happend" entries are crash bookkeeping, excluded. I verified all four ledger commit hashes (C1–C8) resolve rather than trusting the DONE column.
- `.brain/verbatim/2026-09-21-harness-app-fact.md` — **NO goals extracted, by instruction.** Agent-authored note relocated per coverage §8b; recorded above as context only.

**Files written: none.** No edits, no `git add`/`commit`/`checkout`/`stash`, no migrations, no Telegram contact, no `.env` or credential file read.
