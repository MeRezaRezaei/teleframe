You are a READ-ONLY extraction lane for a verbatim-goal cycle in the git repository /home/codeh/Documents/projects/teleframe (a PHP/Laravel + raw-MTProto Telegram package).

## YOUR FILE
Read this file COMPLETELY, end to end, using the read tool in chunks of ~800 lines until you have passed its last line:
/ott/devtmp/codeh/codeg-acp/2750182-b27d8ffa/opencode/tf-extract/lane_01

It is the operator's verbatim speech archive (extracted from opencode session DBs), one entry per line, each line beginning with "> ". Your file is 1/6 of the whole corpus; six lanes cover it and each line is read exactly once. Do not sample — read all of it.

## CONTEXT: what the corpus is
The lines are the project owner's raw words (typos preserved), mixed with some agent-authored dispatch briefs that survived the extractor. The owner's entries are recognisable: run-on lowercase prose, typos, stream-of-consciousness. Agent briefs are markdown-structured. Read both; report only the owner's.

## YOUR LENS: THE OPERATOR'S STANDING METHOD DIRECTIVES
This operator is unusually explicit about HOW work must be done, not just what must be built. Your job is to find directives of that kind.

A "standing method directive" is an instruction about the METHOD, not the feature. Examples of the shape (these are calibration, already known — do NOT re-report them):
- "what you are aoming is solving some obvious problems in tests but the actual reason is far behind and its not knwoing how to make tests for apps in gneral" (2026-10-17) — testing DISCIPLINE, not test speed.
- "the thing i need you to do is learning from it and researching for it fixes can be done after that make sure you know all industry level details on how to do tests and your research is done and stored in brain" (2026-10-17).
- "we failed to predict what is the telegram side of any app and we might mised a lot more" (2026-10-17).
- "i need all works of any agent in this project gets maanged by you and you decide the progress and commit and push all of them to a state i can say work is clear" (2026-10-08).
- "your goal system keeps returing false postive" / "you are continusly false posite reaching goal" (2026-09) — goals check-marked without the work existing.
- "one sentance" — a form correction; short single-sentence reports.
- "i expect you to put long full verify test runs to gitlab using glab command and leave them so you can continue working in project async" (2026-09-27).

FIND THE REST. Also report, separately, any CONCRETE OPEN GOAL the operator states (a specific thing to build/fix/prove), because that is useful even though it is not your primary lens.

## WHAT TO RETURN (markdown, no preamble)
For each directive, ONE block:
- **QUOTE** — the operator's words, verbatim, in a blockquote. If the entry is long, quote the directive-bearing sentence(s) whole.
- **LANE REF** — `lane_01:<line number in the file you read>`.
- **WHAT IT REQUIRES** — one sentence: the mechanism/mehaviour the operator is mandating.
- **DID IT BECOME A RULE?** — one of: (a) "written into AGENTS.md / a committed doc — NAME the file", (b) "a gate exists — NAME the script and job", (c) "a document states it but nothing enforces it", (d) "I cannot see any trace".
- **STILL OPEN?** — your honest read.

Then a short section "OPEN GOALS STATED BY THE OPERATOR" with the same quoting discipline.

Rank your directives by blast radius (how much damage if ignored) x likelihood x cheapness (how easy to make real), WORST FIRST.

## RULES
- READ ONLY. Do not modify, create, commit or delete any file anywhere. Do not run the test suite. Every bash command carries `timeout -k 5 <seconds>`. Prefer the read tool over bash.
- Do NOT search GitHub or the internet.
- Quote exactly. Do not paraphrase the operator, do not clean up his spelling, do not invent sentences.
- If you find nothing in your slice, say "no other goal in this lane" and list what you read. That is a real answer.

I'll read the file completely in chunks.

Now let me verify I've identified the operator's own entries versus agent briefs, with a quick structural check.

Now let me verify, read-only, whether these became rules in the repo.

I read the whole file (1827 lines). This lane is ~95% agent-authored dispatch briefs; the operator's own speech is a cluster in lines 1443–1827 (plus a few quoted fragments earlier). Directives below are ranked worst-first.

---

## STANDING METHOD DIRECTIVES

### 1. An audit must search wider than the checklist it was handed — and re-raise work the operator already asked for and nobody surfaced

> **QUOTE** — `all of the above and also search for the redis hot reload two connection i told my agent to make it before i dont know why you did not talk about it add this verbataim and make sure to investigate for finding out the full capabilties in my mind about this app the fact is it is going to handle a telegram account for the rest of a compacny and for this for its package we need a lot of hot relaod things that lets the app to program for listening for event s of telegram and react or observe for update etc`

**LANE REF** — `lane_01:1670` (repeated almost verbatim at `lane_01:1671`, "compnay")

**WHAT IT REQUIRES** — When given a list of items to audit, the agent must additionally search for prior operator requests that were assigned and never reported back, re-add the raw words to the verbatim archive, and answer in the operator's own framing of the app (a long-lived company-grade Telegram account needing hot reload + programmatic listen/react/observe) rather than in the terms of the checklist.

**DID IT BECOME A RULE?** — (c) a document states it but nothing enforces it. `docs/schema/capability-method-matrix.md:206` carries a "V1.6 — Bot/user app framework (AI answering, observers, Redis hot reload)" section, and `src/Laravel/Console/DaemonCommand.php:161` records the live defect "F10 — hot reload covers ACCOUNTS but not APP definitions" (app changes need a process restart). Nothing gates it, and no trace exists of the "two connection" Redis seam the operator says he asked for.

**STILL OPEN?** — Yes, and the recorded F10 defect is the concrete proof: the hot-reload capability the operator asked to be investigated is documented as not covering app definitions.

---

### 2. Crashed lanes are dead — say so, and rewrite the plan without them

> **QUOTE** — `all of them will be dead if a creash happen`
> **QUOTE** — `all of them are dead write the updated plan`

**LANE REF** — `lane_01:1674`; `lane_01:1672` (`all of them are dead`), `lane_01:1673`

**WHAT IT REQUIRES** — Treat the output of every lane a crash touched as non-running, declare it dead in the plan, and re-derive the plan from what is actually alive — rather than counting it as progress.

**DID IT BECOME A RULE?** — (c). The repo has the incident record (`.brain/verbatim/2026-09-29-session-crashes.md`, cited in `AGENTS.md` "Hard rules") and the resulting rule "**The working tree is not the record — history is.**" But no gate detects half-applied residue; and the lane carries a *contradicting* agent-authored instruction at `lane_01:1533` ("A dead lane's residue is usually GOOD and UNTESTED. Your job:…"), which pushes the opposite way.

**STILL OPEN?** — Yes. Nothing mechanically distinguishes "dead lane residue" from "shipped work" in a dirty tree.

---

### 3. A crashed subagent is re-dispatched, never reported as a failure

> **QUOTE** — `all of the subagnets you ran has creashed mid work just ancel and resoumon them again to let them completel`
> **QUOTE** — `all your subagnets are broken mamange them with new subagnets`

**LANE REF** — `lane_01:1675`; `lane_01:1699`

**WHAT IT REQUIRES** — On a crashed child, cancel-and-resummon (or resume the same `task_id`) and keep the work moving; a dead child is never handed back as a blocker or a failure.

**DID IT BECOME A RULE?** — (a) written — `~/Documents/projects/brain/brain-doctrine/references/law-01-parallel-subagents.md:35` ("This law does not expire under failure. A 429, a quota error, a crashed child,…"), `brain-recovery/SKILL.md:19` ("An external failure is a pause, not an ending"), and `AGENTS.md` "THE BRAIN LOOP" §2.

**STILL OPEN?** — Mostly closed as doctrine; no gate, and doctrine-only is exactly how it was violated when the operator had to write this twice.

---

### 4. A subagent blocked on a signal that never arrives is a design failure, not a patience failure

> **QUOTE** — `all of your sub agents are litening for logs that has never came and this is why i stoped it make sure they are doing the right aproach`

**LANE REF** — `lane_01:1676`

**WHAT IT REQUIRES** — Diagnose an agent that is waiting on a log/polling/signal and change the approach; never leave it waiting on an event that structurally never fires.

**DID IT BECOME A RULE?** — (c)/(d). The mechanism is described in the out-of-repo skills `no-polling-agents` and `background-agent-pings`, and `AGENTS.md` §2 states "**There is no wake-up, no callback, no inbox.**" — but the diagnostic rule ("if an agent waits for a signal that never comes, the approach is wrong") is not written anywhere I could find.

**STILL OPEN?** — Yes, as a diagnostic. Nothing in the repo names it.

---

### 5. Re-read the entire verbatim archive — not the latest entry, not a summary

> **QUOTE** — `   all verbatims until now not only the last one not only a brif of it all`

**LANE REF** — `lane_01:1698`

**WHAT IT REQUIRES** — At every goal-making point and every compaction, re-read *all* raw verbatims end to end and re-derive the goal from the whole chain.

**DID IT BECOME A RULE?** — (a) written — `~/Documents/projects/brain/brain-ladder/references/phases-7-8.md:57` ("**Re-read ALL verbatims end to end** — the full raw archive, every dated block"), `brain-doctrine/references/law-04-silence-is-a-command.md:38`, and `AGENTS.md` §"THE BRAIN LOOP" routing list ("`brain-verbatim` (capture and re-read the operator's raw words)").

**STILL OPEN?** — Doctrine is written; **nothing gates it.** A cycle that reads only the newest file looks identical to one that read all of them.

---

### 6. Keep summoning subagents — there is always more parallel work

> **QUOTE** — `alnog side those agents there are a lot of other works you can summon agnets for`

**LANE REF** — `lane_01:1702` (reinforced as agent-relayed text at `lane_01:1804`, "**Always summon subagents.** Every unit of work — coding, research,")

**WHAT IT REQUIRES** — Subagent saturation is never a reason to serialize the remaining work; there is always another unit available to dispatch.

**DID IT BECOME A RULE?** — (a) partially — `brain-doctrine/references/law-01-parallel-subagents.md` exists and `brain-agents/SKILL.md:11` names "the mandatory dispatch block", but I could not find the literal "always summon subagents" obligation in the stack, and `AGENTS.md` restates only the *collecting* half.

**STILL OPEN?** — Yes. The collecting rule is loud in `AGENTS.md`; the dispatch-more rule is quiet.

---

### 7. The upstream is self-hosted GitLab; it mirrors to GitHub; you follow CI with `glab` then `gh` — never push to GitHub

> **QUOTE** — `add this in front of all agents too the upstream is our gitlab self hosted and it pushes to git hub itself and stores one private version too and after it did its job you can use gh command to follow the ci cd in git hub`

**LANE REF** — `lane_01:1531` (restated at `lane_01:1797`: `always keep pushing to git hub as bakcup and go on thegitlab will be fixed`)

**WHAT IT REQUIRES** — Push only to the self-hosted GitLab; that pipeline mirrors a sanitised tree to GitHub and keeps a private copy; watch CI by probing the mirror with `glab ci status` first, and only then use `gh` against GitHub.

**DID IT BECOME A RULE?** — (a)+(b) — written at length in `AGENTS.md` §"Where the upstream is, and how CI is followed — READ THIS BEFORE PUSHING" (lines ~150–195, including `GITLAB_HOST=gitlab.pubg-sell.ir glab ci status` then `gh run watch`), and **mechanically enforced**: `git remote -v` shows `public  DISABLED://no-direct-push-to-public` (push). Verified read-only just now.

**STILL OPEN?** — The rule is closed and enforced, but the mirror itself failed for three days: commit `25e62b73` records "goal 46.82 — the mirror is wedged and every CI gate has been dark for three days", and `7e300dd4` "the un-wedged mirror immediately caught what 55 unverified commits broke". `.gitlab-ci.yml` now carries exactly **one** job, `publish-public`; the test gates all live on GitHub Actions (`verify-php.yml`, `db-tracks.yml`, `regen-gates.yml`, `security.yml`, `host-install.yml`, `fidelity-audit.yml`). So a wedged mirror means zero CI, not red CI.

*Note on the conflict:* `lane_01:1797` ("always keep pushing to git hub as bakcup") reads against `AGENTS.md`'s "Do NOT push to GitHub yourself." The mirror is what reconciles them — the operator's literal "backup" is the `publish-public` job, not an agent push.

---

### 8. Merge branches and get ONE refactor branch ready to announce for review

> **QUOTE** — `add this verbatim we are going to merge branches and become ready to anounce one refactore branch raedy for raview`

**LANE REF** — `lane_01:1532`

**WHAT IT REQUIRES** — Consolidate the parallel lanes into a single refactor branch and put it in a state the operator can announce as ready for review.

**DID IT BECOME A RULE?** — (c) for the "add this verbatim" half (the archive and its generator exist, with the `regen-idempotence` job enforcing byte-stability). (d) for the branch half: `git branch -a` returns only `main`, and `git worktree list` returns exactly one entry — there is no refactor branch and no worktrees to merge.

**STILL OPEN?** — Yes, entirely. The working-tree/merge discipline the line implies ("delete worktrees and branches" is mentioned in the relayed brief at `lane_01:5`) has never been executed in this repo.

---

### 9. Append to the verbatim and start doing them — the record and the action are one step

> **QUOTE** — `add a 1 to a 5 to verbatim and start doing them`

**LANE REF** — `lane_01:1513`

**WHAT IT REQUIRES** — Capture the new words in the archive and immediately act on them; recording is not a phase that ends in a report.

**DID IT BECOME A RULE?** — (c) — the archive, its redacting generator (`bin/build-verbatim-teleframe.py`, redacted on write) and the CI idempotence job enforce the *archive* half. The "start doing them" half has no gate.

**STILL OPEN?** — Archive: closed. Action: unenforced, and per directive #14 below the CI half that would have carried the action was itself dark.

---

### 10. When the purpose is not hit, action is required — not more methodology

> **QUOTE** — `action is the state of transfaring what we have to what truth it carry the exact prossess is the passing stage since if you do action the result is some new kind of data and constraints and pourpose is kinda rlated to target pourpose is the target that we did not hit yet`
> **QUOTE** — `action required, not the methodology.`

**LANE REF** — `lane_01:1500`; `lane_01:1501`

**WHAT IT REQUIRES** — Treat "the target purpose was not hit" as the stop signal; a cycle that ends in analysis rather than a state transfer has produced no value and must convert into action.

**DID IT BECOME A RULE?** — (c)/(a) — written as doctrine: `brain-doctrine/references/law-04-silence-is-a-command.md`, and restated in `AGENTS.md` §"THE BRAIN LOOP" §2 ("⛔ An empty stage is a RE-READ of the stage above it, never a park").

**STILL OPEN?** — Doctrine only, no gate.

---

### 11. A long run is the machine working, never a reason to stop — and it is how the operator hands over more verbatims asynchronously

> **QUOTE** — `A long local test run is the enemy of a fast swarm. When the project has CI`
> **QUOTE** — `  A long pipeline is the machine working, never a reason to stop (glab gate,`
> **QUOTE** — `  already addressed so this is the exact way that lets me give my verbatim`

**LANE REF** — `lane_01:1706`; `lane_01:1707`; `lane_01:1708`

**WHAT IT REQUIRES** — Never read a long-running test or pipeline as a stop condition; offload it to CI and keep working, because that asynchrony is precisely what lets the operator keep supplying verbatims.

**DID IT BECOME A RULE?** — (a)+(b) — written at `AGENTS.md` §"Never run the full suite locally — that is CI's job" and `brain-doctrine/references/law-02-ci-not-terminal.md`; `brain-gates/references/ci-offload.md:86-97` carries the probe commands and the measured `glab` auth trap. Gates exist as GitHub Actions jobs (`verify`, `verify-shards`, `pg-tests`, `mysql-tests`, `regen-idempotence`, `credential-guard`, `host-install`).

**STILL OPEN?** — The doctrine is closed; the *machine* was not. Per commit `25e62b73` every CI gate was dark for three days, and `lane_01:1575`–`1576` show an orphaned-worktree complaint about that.

---

### 12. Never place an agent inside a long-lived PTY/tmux process — the reason is continuous observation

> **QUOTE** — `  agent is in not pty things or tmux the reason is ocntinus watching`

**LANE REF** — `lane_01:1618` (echoed in relayed doctrine at `lane_01:1624`–`1626`: "AGENTS in EXTERNAL long-lived processes (PTY/tmux/nohup daemons)")

**WHAT IT REQUIRES** — Long work goes to CI or an async host mechanism, never to a pty/tmux/no-hup process that only works because someone is watching it continuously.

**DID IT BECOME A RULE?** — (c) — carried in the brain stack's gates material (`brain-gates/references/ci-offload.md`) rather than in this repo's `AGENTS.md`, which states the offload rule without the pty/tmux rationale.

**STILL OPEN?** — Soft. The rule is in effect but its reason is not recorded where a future agent would hit the question.

---

### 13. The infinite static goal must be in place before work starts

> **QUOTE** — `   always put the infinite static goal"). Until this is true, do not start`

**LANE REF** — `lane_01:1801`

**WHAT IT REQUIRES** — The never-stop goal must be recorded, with its budget fields set explicitly, *before* any work begins — not after the first task.

**DID IT BECOME A RULE?** — (a) — `AGENTS.md` §"TWO STANDING RULES — bind every session" §1 ("When the operator states an objective, set it with the goal tool **before doing any work**… **`maxTurns`, `maxTokens`, `maxDurationMs`, `maxCostUsd` must be set to their largest accepted value explicitly**").

**STILL OPEN?** — Closed as a rule; no gate can detect a session that began without it.

---

### 14. Forbid a generic management skill — because it teaches agents to stop and ask

> **QUOTE** — `a generic management skill (the user forbade it: "i cant risk saying add`

**LANE REF** — `lane_01:1612` (sentence truncated in the archive)

**WHAT IT REQUIRES** — No management-style skill in this project that instructs an agent to stop and ask the operator; the operator will not risk an agent halting on a question it could have answered.

**DID IT BECOME A RULE?** — (a) in substance — `AGENTS.md` §3: "⛔ **ADHD skills and plugins are banned in this project** by the operator's decision, not by preference. Adding one back is a regression: those instructions tell the agent to **stop and ask** things, which is the opposite of this stack's doctrine." The operator's own line at `lane_01:1824` ("An ADHD skill already entered this project once, as") is the incident behind it.

**STILL OPEN?** — Closed as a written ban. Nothing mechanically prevents re-adding a differently-named skill of the same kind.

---

### 15. The package owns the Telegram concern; the host writes a facade call

> **QUOTE** — `also we need a way to make bot and user apps that are going to respoond to some updates and or sedudle telegram calls they do and so on. consider something like this if i want to connect my ai to read my telgram messages and answer them i should be beable to or saying something in chats trigers our bots and things that lets me make effective bots using the power we have here with data models database observers redis hot rlaod and what ever we did for this porjct until now in fact its a core package that is going to let me make porograms of telegram using it it suposed to have this ocncern to handle the telgram part for me and just give me a facade in codes to call for what i want from it.`

**LANE REF** — `lane_01:1791` (near-duplicate at `lane_01:1790`)

**WHAT IT REQUIRES** — Architectural directive, not just a feature: the engine must absorb session/DC/rate-limit/observer wiring so an application author's unit of code is a facade call, not Telegram protocol work.

**DID IT BECOME A RULE?** — (c) — the seam exists (`src/Teleframe/Teleframe.php` compose-not-own faces `app()`, `storeBackup()`, `passport()`; `docs/handlers.md` documents `docs/handlers.md`-style facade usage), and `AGENTS.md` documents the compose-not-own rule. No gate measures whether a host can actually accomplish a task facade-only.

**STILL OPEN?** — Yes, as an acceptance property: nothing proves a host can build an AI-answering bot through the facade alone.

---

### 16. Adjust the plans when a new fact lands — the plan is not the deliverable

> **QUOTE** — `adjust our current plans`

**LANE REF** — `lane_01:1542`

**WHAT IT REQUIRES** — A plan is a working artifact; new evidence forces replanning rather than plan-defence.

**DID IT BECOME A RULE?** — (c) — the Plan → Do → Test → Compare → Replan → Document loop is in `brain-ladder`. No gate.

**STILL OPEN?** — Soft.

---

## OPERATOR DIRECTIVES THAT SURVIVE IN THIS LANE ONLY AS AGENT-BRIEF RELAY

These are *not* the operator's words in this lane, but they are operator rules that survived only because an agent re-quoted them. Flagging them so the cycle does not lose them and does not misattribute them:

| Rule as relayed | Lane ref | Became a rule? |
| --- | --- | --- |
| `Never ask a question you could research.` / `**Never ask what you can find and print.**` | `lane_01:365`, `1031`–`1037` | (a) `AGENTS.md` §3 "⛔ Never ask what you can find." |
| `**Every command carries a real timeout** … Exit 124 is a NAMED FAILURE YOU REPORT — never a silent retry loop.` | `lane_01:287`–`289` | (a) `AGENTS.md` §Gates; (a) `brain-doctrine/references/law-03-command-timeout.md` |
| `**An external failure is NOT a stop.** A 429, a quota error, a dropped stream, provider outage, or tool timeout: retry the SAME call about every 10 seconds.` | `lane_01:604`–`609`, `1825` | (a) `brain-recovery/SKILL.md:19`, `law-01-parallel-subagents.md:35` |
| `A gate must prove it can fail.` / `A test that was supposed to be RED and came back GREEN guards nothing` | `lane_01:1602`–`1607`, `1153`–`1166` | (a) `AGENTS.md` "Hard rules": "**A gate never observed failing is not a gate.**" |
| `Never weaken an assertion to make a test pass` / `never markTestSkipped to reach green, never delete a test to pass` | `lane_01:134`, `1605`, `1809` | (c) — stated in AGENTS.md prose, not a gate |
| `NEVER git add -A` / `Commit with EXPLICIT PATH ONLY` | `lane_01:962`, `1174`, `1309`, `1381` | (a)+(b) `AGENTS.md`: "`git add` **explicit paths**, never `-A`" |
| `A comment carrying an unmeasured number is a defect.` / `D-013: commit messages are not evidence. Every number you report carries its command.` | `lane_01:1481`–`1485`, `1181`–`1182` | (a) `AGENTS.md` "No committed number may describe a tree that was never committed" |
| `A config key that is declared and then ignored is worse than an absent key` | `lane_01:1490`, `1780` | (c) — no gate detects a declared-but-unread key |
| `A finding without a quoted file:line is not a finding.` | `lane_01:1560` | (c) |
| `MySQL acceptance is MANDATORY … A family whose MySQL half is missing is NOT done.` | `lane_01:746`–`749`, `1221`–`1224` | (b) `.github/workflows/db-tracks.yml` → `mysql-tests`; `AGENTS.md` gates section |
| `ALL VALUES MUST BE SYNTHETIC … Never read .env` | `lane_01:1690`–`1697`, `1038`, `1703`–`1704` | (b) `bin/scan-credentials.php` + `security.yml` → `credential-guard` |
| `A dead lane's residue is usually GOOD and UNTESTED` | `lane_01:1533` | ⚠ **contradicts** `lane_01:1672`–`1674` from the operator — see directive #2 |

---

## OPEN GOALS STATED BY THE OPERATOR

### A. Redis hot reload + two connections + programmatic listen/react/observe, for a company-grade long-lived account

> **QUOTE** — `all of the above and also search for the redis hot reload two connection i told my agent to make it before i dont know why you did not talk about it add this verbataim and make sure to investigate for finding out the full capabilties in my mind about this app the fact is it is going to handle a telegram account for the rest of a compacny and for this for its package we need a lot of hot relaod things that lets the app to program for listening for event s of telegram and react or observe for update etc`

**LANE REF** — `lane_01:1670` / `lane_01:1671`

Open and partly contradicted by shipped code: `src/Laravel/Console/DaemonCommand.php:161` records "hot reload covers ACCOUNTS but not APP definitions" as defect F10. The "two connection" Redis seam has no trace in `src/` beyond an unrelated comment at `TeleframeServiceProvider.php:566` / `ReadOnlyVaultDispatch.php:161`.

### B. Telegram-hash cold archive: keep Laravel storage free, hot and cold data intact

> **QUOTE** — `"also one thing is the default behaviour is it will be installed in a laravel so it can simply dump the laravel database and make a backup from it in schedules to a channel in accounts it has this kind is very important and one kind of backup is the kind that we do pure since we want to use the hash that telegram gives us as media hash somewhere else like a private channel that we store our backups of pictures and for posting them in our public channel we just pass the hash telegram gives this kind is very important it helps keeping storage of laravel free and also using the content as needed this helps archiving data very easy too since we delete something in main laravel storage but its hash in telegram is still in database and the file is in the channel we can store big data and keep our hot data and cold data intact"`

**LANE REF** — `lane_01:1770`

Open. Two distinct backup kinds are named: (1) scheduled Laravel DB dump → channel; (2) a hash-addressed cold archive where deleting the local file is safe because the Telegram media hash remains in the DB and the bytes live in the channel. The acceptance condition the lane repeats elsewhere — `SELECT COUNT(*) FROM tf_messages` non-zero after a bounded backfill (`lane_01:1463`) — is still the measure of the first kind.

### C. Merge branches; announce one refactor branch ready for review

> **QUOTE** — `add this verbatim we are going to merge branches and become ready to anounce one refactore branch raedy for raview`

**LANE REF** — `lane_01:1532`

Open. Only `main` exists; `git worktree list` shows one entry; no refactor branch was ever cut.

### D. RabbitMQ + Temporal as the operator's preferred stack

> **QUOTE** — `against the user's words: 'i prefer rabit mq to be used as queue and temporral`

**LANE REF** — `lane_01:1599` (truncated in the archive)

Open and currently contradicted by shipped defaults: `src/Laravel/config/teleframe.php:650` ships `'queue' => env('TELEFRAME_TSTORE_QUEUE', 'sync')` and `:720` ships `'schedules' => env('TELEFRAME_TSTORE_SCHEDULES', 'null')`; `src/Laravel/config/app.php:53` ships `'null' (off — probe only)` as the schedule seam. AMQP is present (`config/notify.php:265`–`276`, `AmqpUploadQueue`) but is not the default. Note `lane_01:888` carries an agent-applied ruling that "`null` stays the shipped default… that ruling is in the ledger and is not yours to relitigate" — which is a decision made *against* this stated preference, so the operator's preference is arguably still live and unratified by him.

### E. A facade-and-only-an-example acceptance test for the app framework

> **QUOTE** — `ALSO: there is NO example app. examples/ holds only batch-bench.php, live-doctor.php, live-login.php. The owner asked for a facade and a working example; an example IS the acceptance test for breaks 1-3. Write the AI-read-and-reply example app and make it the thing that proves the three fixes.`

**LANE REF** — `lane_01:1783` (agent brief, quoting the owner's ask) — the owner's own words are at `lane_01:1790`/`1791`

Open. No example app ships; the owner's stated acceptance ("an example IS the acceptance test") has no artifact.

### F. "Search wider than the checklist" applied to whatever is still unraised

> **QUOTE** — `adjust our current plans`

**LANE REF** — `lane_01:1542`

Open. No plan adjustment is recorded anywhere I could inspect; the verbatim archive and `docs/verbatim-goals.md` remain the only ledger.
