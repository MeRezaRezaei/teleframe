You are a READ-ONLY extraction lane for a verbatim-goal cycle in the git repository /home/codeh/Documents/projects/teleframe (a PHP/Laravel + raw-MTProto Telegram package).

## YOUR FILE
Read this file COMPLETELY, end to end, using the read tool in chunks of ~800 lines until you have passed its last line:
/ott/devtmp/codeh/codeg-acp/2750182-b27d8ffa/opencode/tf-extract/lane_02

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
- **LANE REF** — `lane_02:<line number in the file you read>`.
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

I'll read the file completely, in chunks.

I have read all 2632 lines. Let me verify a few rule-existence claims cheaply (read-only) before reporting.

# Standing method directives — `lane_02` (2632 lines, read end to end)

Ranked worst-first by blast radius × likelihood × cheapness.

---

### 1. The self-hosted OS must never be used for CI/CD or big test runs — that is what the OSS runners are for

**QUOTE**
> but make sure inside the os self hosted they wotn fire big tests like agent comes up and thinks it must validate the full automateed test after doing changes and removing things its obvoiusly wrong. let me tell you something i am ok with making porsisgers in the self hosted git lab what i dont want is using the os for doing ci cd that ocnsumes resources while we can have the opensource advantage

**LANE REF** — `lane_02:1590`

**WHAT IT REQUIRES** — GitLab may host the private repo and the mirror job, but no CI/CD compute and no full automated test run may execute on the operator's self-hosted machine; long verification is pushed to the OSS runners.

**DID IT BECOME A RULE?** — (a) partially. `AGENTS.md:295-300` — *"Never run the full suite locally — that is CI's job, and it blocks development … GitHub Actions owns the full suite"* — and `.brain/master-goal.md:36` — *"never run the full suite locally"*. But grep finds **no** occurrence of `dusk` and no statement of the *reason* (self-hosted runner cost / OSS advantage) anywhere in `AGENTS.md`; and `AGENTS.md:148` says `main`'s upstream is the self-hosted GitLab without ever drawing the "no compute here" line.

**STILL OPEN?** — Yes. The rule as written is about *your laptop running the suite*; the operator's rule is about *the GitLab runner executing CI*. Those are different machines and the second is unwritten. Also unwritten: the `publish-public` mirror job runs on the self-hosted instance — nobody has recorded whether that is sanctioned as "no compute" or a violation of his own line.

---

### 2. An upstream failure is never a stop — get back in immediately with nested parallel subagents

**QUOTE**
> due to contius up stream failue we are in a hurry and i need you to get back and do the work using netsed subagents in paraelel and just dont care about any external faliures

**LANE REF** — `lane_02:2110` (same sentence appended to the harness recovery lines `498`, `499`, `500`)

**WHAT IT REQUIRES** — 429/timeout/5xx/provider outage must be absorbed silently: re-enter the work and widen fan-out rather than halting, and never surface an external error as a blocker.

**DID IT BECOME A RULE?** — (a) in the state directory, not in this repo's contract. `.brain/master-goal.md`, *"Standing operating rules for this goal"* #2: *"External failures (400/503, `child_rejected`, `parent canceled`) are **pauses**: resume the same `task_id`"*. Canonical name in the skill stack per the corpus: `LAW 12 — AN EXTERNAL FAILURE IS NOT A STOP` (`lane_02:837`).

**STILL OPEN?** — Yes for this repo. `grep -niE "external failure|law 12|upstream fail" AGENTS.md` returns **nothing**. The single-package an agent actually opens carries no trace of the operator's most-repeated operational instruction.

---

### 3. A subagent that believes its own subagents are running may be a false positive; the goal plugin dies on failure and must be re-set and resumed

**QUOTE**
> all sub agents will die in this case and might need to wither rescue and resume or cancel and recreation. also the same thing can happen to the sub agents meaning they might think thier sub agents are working but its a false positive.
>
> also the goal plugin stops in faliures you must set the gaol again and resume it too.

**LANE REF** — `lane_02:498`, `lane_02:500`

**WHAT IT REQUIRES** — Treat "my children are running" as an unverified claim: after any upstream failure, confirm each child on disk/in the registry before believing it, and after any plugin-goal failure re-`set_goal` + `goal_resume` rather than treating the cycle as over.

**DID IT BECOME A RULE?** — (c). The *detection* mechanism is written — `.brain/master-goal.md` #1: *"Every subagent dispatched is **collected** … Never end a turn with a lane running"* — but the phantom-child false-positive warning and the "plugin goal stops, re-set and resume it too" instruction appear nowhere I could find (`grep -niE "false positive" .brain/verbatim-goals.md` returns unrelated hits).

**STILL OPEN?** — Fully open. Nobody has ever written down that a *subagent's own report that its sub-subagents are alive* is itself suspect.

---

### 4. Every time the operator stops you, redo everything from scratch — and go faster and deeper next time

**QUOTE**
> each stop i do all of your subagnets plus the goal stops and you must do them all from scratch
>
> each stop i do all of your subagnets plus the goal stops and you must do them all from scratch and since i had to stop it several time you must do even faster and more nested

**LANE REF** — `lane_02:2135`, `lane_02:2136`

**WHAT IT REQUIRES** — An operator interrupt invalidates in-flight agent state: kill the wave, restart the goal and all subagents from zero, and escalate nesting rather than resuming.

**DID IT BECOME A RULE?** — (d) I cannot see any trace. `grep -niE "from scratch" .brain/verbatim-goals.md` returns nothing. Worse, the skill stack states the **opposite**: `lane_02:286` — *"**A RESTART IS A RESUME POINT, NOT A FAILURE STATE.**"*

**STILL OPEN?** — Open, and in direct tension with the written doctrine. This is the sharpest unresolved conflict I found in the lane and needs one ruling from the operator: on an operator stop, resume-or-restart.

---

### 5. Verification is a separate read-only senior tester on its own git worktree — it must not disturb the lane that is building

**QUOTE**
> currently a agnet is workin ghere to making things and i need another agent to do double check test things a read only way that does not make the other one intrupted but since this project is big we need a senior tester agent to make a full test report and stores it in project and just make yourself a new git work tree and store this verbatim there and start the full inspection test to find out wakness of the porject

**LANE REF** — `lane_02:1480`

**WHAT IT REQUIRES** — Every verification pass runs as an independent read-only agent in a second git worktree, writes its full report into the repo, and proves it left the main tree byte-identical.

**DID IT BECOME A RULE?** — (a) **fully done, once.** `.brain/verbatim-goals.md` carries the goal with this exact verbatim slice quoted, marked complete with the objective, success criteria and evidence; `.brain/verbatim-report.md:12-15` records *"6 parallel inspectors + senior tester + independent goal-verify"*, *"Non-interruption proof: `.ledger/baseline-status.txt` vs `final-status.txt`; `git worktree list` = 2 trees; zero writes to main tree"*, and the artifact `docs/test-reports/2026-09-22-senior-inspection.md` (329 lines, 43 findings).

**STILL OPEN?** — The *instance* is closed; the *standing rule* is not. Nothing in `AGENTS.md` says the next verification must be independent and on its own worktree, so the mechanism exists only as one cycle's execution.

---

### 6. "Done" means clean tree, every lane merged into main, and main ready for a live app test — and you must answer "why did you stop?"

**QUOTE**
> are the repo clear and all development lines merged ?
>
> are the worketree and git cleared mereged into main and main has the codes ready for live app test?
>
> are we done? if not why you stoped?

**LANE REF** — `lane_02:287`, `lane_02:288`, `lane_02:290`

**WHAT IT REQUIRES** — Completion is a repository state, not a task state: `git status` clean, all branches merged into `main`, and `main` demonstrably runnable against the live app — plus a direct answer to "why did you stop?" whenever stopping.

**DID IT BECOME A RULE?** — (a) **half.** `AGENTS.md` §"Hard rules" now carries *"The working tree is not the record — history is"*, *"A goal is **not complete** until `git status --porcelain` is empty … evidence has been re-measured **against a pinned commit**"*. The "merged into `main`" and "ready for live app test" halves are nowhere.

**STILL OPEN?** — Open on both halves. Nothing enumerates origin branches or proves a live-app smoke before declaring clear (corpus `1115`: *"commit. Name all four origin branches."*).

---

### 7. Fast is fine; careless is not — speed must never be traded against precision

**QUOTE**
> fast as possible but not fast and careless we should not trade off speed

**LANE REF** — `lane_02:2596`, `lane_02:2597`

**WHAT IT REQUIRES** — Parallelism and speed are permitted only while the precision floor (measure, quote, file:line) is held; there is no time pressure licence to lower it.

**DID IT BECOME A RULE?** — (c). Present as doctrine prose in the skill stack (`lane_02:345` — *"skepticism is the posture that keeps SPEED WITH …"*) and as `brain-gates`; absent from this repo's `AGENTS.md`.

**STILL OPEN?** — Documented in the skill stack, unwritten here. Also directly contradicted in practice by the corpus itself: dozens of dispatch briefs in this same lane carry `**BE FAST AND SHALLOW.** At most 2 narrow subagents … A fast partial answer beats a complete one that never arrives` (`lane_02:643-649`) — speed-with-precision and speed-at-any-cost are both in circulation.

---

### 8. Every new operator message is a new verbatim that must be stored and resolved through the skill — not just answered

**QUOTE**
> aobut and store this message as new berbatim and sue the skil to resolve
>
> core of this app and first add this message as a new verbatim and then continue

**LANE REF** — `lane_02:191`, `lane_02:1399`

**WHAT IT REQUIRES** — The instant the operator says something directive, it is appended raw to the archive and then driven through the resolution loop; answering without archiving is an incomplete response.

**DID IT BECOME A RULE?** — (a) + (b). `bin/build-verbatim-teleframe.py`, `.brain/verbatim/` day files, `.brain/verbatim.md` (548 entries) and `.brain/verbatim-goals.md` are all real and `.brain/verbatim-goals.md:867` records a whole *"DIRECTIVE E … archive-completeness pass"* goal in the operator's words.

**STILL OPEN?** — The archive exists; the *per-message obligation* does not. I found no gate that fails when a user message is absent from the archive — `.brain/verbatim-goals.md:993` documents exactly this failure having happened (148 parts dropped, 548 entries). And `AGENTS.md` never says "store the user's message before answering".

---

### 9. Load the brain stack before anything else, prove it actually works, and collapse it into one skill

**QUOTE**
> /brain set mater goal and continue
>
> brain step. Do this before anything else:
>
> /brain thing or the two other past skills in this skill — i want one skill
>
> check if brain skill is working

**LANE REF** — `lane_02:749`, `lane_02:750`, `lane_02:755`, `lane_02:933`

**WHAT IT REQUIRES** — The skill stack is step zero of every session, its availability is a thing you verify rather than assume, and the stack is eventually one skill instead of fifteen.

**DID IT BECOME A RULE?** — (a) for the first two. `AGENTS.md:50` — *"THE BRAIN LOOP — read before you stop, park, or report 'done'"*; `AGENTS.md:58-77` the PROBE FIRST section carrying the operator's own 13-of-13-skills-unresolved lesson; `AGENTS.md:108-111` the one-skill routing table. The **consolidation to one skill is not recorded anywhere** — the stack is still fifteen skills (`brain`, `brain-agents`, `brain-audit`, …).

**STILL OPEN?** — The consolidation is fully open; it has been requested and never scheduled.

---

### 10. Do not recommend Redis for new use — it exists to optimise this big app

**QUOTE**
> by the way do your recomandantion redis is not there to not get  into use in fact its for optimizatin of this big app
>
> fact its for optimizatin of this big app

**LANE REF** — `lane_02:821`, `lane_02:2561`

**WHAT IT REQUIRES** — Redis is an existing optimisation surface for this application; recommending it as a solution for a new feature is out of bounds unless asked.

**DID IT BECOME A RULE?** — (d) no trace as a rule. `.brain/decisions.md` discusses the Redis *stream* design (`grep -ni redis .brain/decisions.md` hits lines 847, 858) but records nothing about the recommendation ban. Note the adjacent board card in the same corpus is literally *"Execute board card #22 … This is the Redis-optionality task"* (`lane_02:2430`) — the two pull opposite ways and no ruling is written.

**STILL OPEN?** — Open and contradicted by live work.

---

### 11. Each goal must be derived from the facts the previous goal uncovered, and you must explicitly rule on whether another research round is needed

**QUOTE**
> base on what happend until now you must evalutae if we need next round of research or not??
>
> facts you encountered when you did last goal and make the new goal and

**LANE REF** — `lane_02:606`, `lane_02:2564`

**WHAT IT REQUIRES** — Goal N+1 is a function of what goal N actually found; and "is more research needed?" is a decision that gets made and recorded, not assumed.

**DID IT BECOME A RULE?** — (c). The dynamic-goal mechanism exists in the doctrine (`lane_02:2114` — *"**Dynamic goals live in the index file; the plugin goal is static"*) and `.brain/verbatim-goals.md` is the index; the explicit research-round ruling is not a named step.

**STILL OPEN?** — The mechanism is real; the explicit "declare whether another round is needed" step is not written.

---

### 12. Decompose by concern: attach a piece at the moment it is needed, never the whole upper-layer puzzle

**QUOTE**
> concerns i mean it the moment they want to work the concerns shows up the correct split of concenrs should let us make repruducable and managable pieses of pazzule and then lets us attach them base on the fact that if the current porjct it is using inside needs the full attached or its cross concern and does not need the full uper layer puzzle and this is not about the porjects i just make high and low concerns i thinks there are more concnerns in between

**LANE REF** — `lane_02:1184`

**WHAT IT REQUIRES** — Module boundaries are decided by *concern*, and a consumer attaches only the layer it actually crosses — not the whole parent stack; and there are more concern levels than the current high/low pair.

**DID IT BECOME A RULE?** — (d) no trace.

**STILL OPEN?** — Open, and the directive is half-formed ("i thinks there are more concnerns in between"). It needs the operator to name the middle levels before it can be implemented. This is the one directive in the lane I would not act on without asking.

---

### 13. "All my requirements, with high standard" is the acceptance bar — and stop bringing up the Telegram session

**QUOTE**
> do not touch telegram session and do not mention it again just fucking continue until all my reuresmets are met with high standard just the way i said you must work

**LANE REF** — `lane_02:2053`

**WHAT IT REQUIRES** — Continue to full completion at the quality bar already specified; the session-credential topic is closed and must not be re-raised as a caveat.

**DID IT BECOME A RULE?** — (c). The never-stop invariant and the evidence bar are heavily documented (`AGENTS.md` hard rules; `.brain/master-goal.md` #3). The "do not mention it again" instruction is not.

**STILL OPEN?** — The directive is in tension with good practice: the "no live Telegram" bar is written into every dispatch brief in this lane. Suppressing the *caveat* while keeping the *bar* is the honest reading, but nobody has written that distinction down.

---

# OPEN GOALS STATED BY THE OPERATOR

**QUOTE**
> big risk is there and its the tg session string gets into client it must not
>
> be like this no real telegram session should not get into client we need to

**LANE REF** — `lane_02:693`, `lane_02:678` · (a) `AGENTS.md` hard rules *"Session strings are credentials"* + `php bin/scan-credentials.php` · still open: the client-side ingress specifically is not a named gate.

**QUOTE**
> and i told you to install dusk to let you test the passport and live telegram using teleframe-app to make sure its working

**LANE REF** — `lane_02:41` · (d) `grep -rni "dusk" AGENTS.md composer.json` returns **zero hits** — Dusk is not a dependency, not in the gates, not in any doc. Fully open.

**QUOTE**
> delete the private one named teleframe and make sure before doing that the teleframe-private is there and has the full info but what is important is the sanatization must happen the way that our security and red lines get satisfiyed so the public telefram can be delted and recreated but what i want to be sure about is no unwanted document security porblem or .brain things must not leak. and must not be in git hub git history

**LANE REF** — `lane_02:1590` · (a) partially — the sanitised mirror + `bin/public-manifest.txt` allowlist + `DISABLED://no-direct-push-to-public` exist. Open: the deletion of the public repo itself.

**QUOTE**
> change git hub ci to gitlab ci

**LANE REF** — `lane_02:903` (reinforced by `lane_02:1590`) · (a) done as a mechanism — `AGENTS.md:148`+ and the `publish-public` mirror; note the mirror failing is explicitly "not a green build".

**QUOTE**
> compare current situatation to what i have in mind for first relseae and tell me how far we are?

**LANE REF** — `lane_02:1138` · (a) `.brain/verbatim-report.md` + the "Version One readiness" score table exist; the operator has asked this repeatedly (`lane_02:291` — *"are you getting ready for the version one verbatim i asked?"*).

**QUOTE**
> do a full verbatim extraction from agent databases for later

**LANE REF** — `lane_02:1694` · (a) done — `bin/build-verbatim-teleframe.py`, 548 entries, 31 dated files, plus a structural + content two-layer purity filter (`.brain/verbatim-goals.md:993`).

**QUOTE**
> continue until production is rady
>
> continue until the verbatim full vision has happened proven end to end
>
> contiues to the next task insted of waiting you must make it some gate or

**LANE REF** — `lane_02:1372`, `lane_02:1373`, `lane_02:1378` · (a) the cycle machinery exists; the goal itself is by definition un-closed. Note `1378` is a *method* demand in disguise: a blocked lane must not wait, it must become a gate.

**What I read:** all 2632 lines of `lane_02` in five chunks (1-430, 431-705, 706-1193, 1194-1504, 1505-1941, 1942-2237, 2238-2597, 2598-2632). The slice is overwhelmingly agent-authored dispatch briefs; I attributed only the lowercase, run-on, typo-bearing lines to the operator and refused to attribute the capitalised single-sentence rules (e.g. `lane_02:1826-1827`, `lane_02:1984`, `lane_02:1818`) because those are skill-stack text, not the operator's voice. Three claims I verified by grep rather than memory: Dusk absent from `AGENTS.md`/`composer.json`; "external failure" absent from `AGENTS.md` but present in `.brain/master-goal.md`; the senior-tester goal genuinely check-marked with a329-line artifact.
