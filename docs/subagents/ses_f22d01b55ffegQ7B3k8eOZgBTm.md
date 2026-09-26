# Subagent report `ses_f22d01b55ffegQ7B3k8eOZgBTm`

- agent: `general`
- model: `{"id":"oc/space-bunny-free","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f290a62f0ffeczQswq0mHB8HfO`
- title: Extract next goal B (@general subagent)
- started: 2026-09-26T10:08:18Z
- messages: 20
- tokens in/out/reasoning: 38376/3978/9194

---

**Goal 114 — Close the five holes in the goal index (78, 86, 95, 104, 111) and add a gate so a hole can never pass green again**

**Verbatim evidence (quoted)**
- `docs/verbatim/2026-09-21-goal-index.md:78-81` — "it must write down a goal in the index of goals file and after doing one it should check mark them and extract the next to the index of goals file"
- `docs/verbatim.md:704` (note 39, 35th verbatim) — "when it wants to extarct goal from a verbatim it must read **all goals that has been done** … each extraction will be a new mission"

**Why not done (verified by running, not inferred)**
- `data/goals.tsv` holds 108 goal rows over ids 1–113; ids **[78, 86, 95, 104, 111] are absent**. Same five holes in `docs/verbatim-goals.md`, `docs/goals-one-line.md`, `docs/verbatim-report.md`.
- Two of them are **committed missions with no ledger row anywhere**: `75b065e mission 78: the brief management report is a REPORT again` (+666/−581, created `docs/verbatim-report-detail.md` and the brief-shape gate) and `aa89aee the publisher is a SPLIT, not a mirror (mission 104)` (new `scripts/publish.sh`, 94 lines, + 57-line `.gitlab-ci.yml` rewrite, gate 7k). `docs/verbatim-goals.md:631` row 110 → `:637` row 112 skips straight over 104.
- `docs/verbatim-goals.md:643` (row #113) asserts the M4 bug "is the SAME greedy `-last` split that **mission 111** fixed in the harvester" — but `git log --oneline -- scripts/harvest-verbatims.py` returns exactly two commits, `f26ce54` (mission 110) and `c5dc0e2` (mission 112). Mission 111 exists in no commit, no row, no worktree node, no coverage chunk: a ledger row citing a mission that resolves to nothing.
- **No gate covers it, which is why the suite is GREEN 127.** M2 asserts "108/108 carry evidence" — it counts rows, never the id *sequence*. M7's "0 stale citations" is scoped to AUTHORED text (`docs/pita.md`, the report pain line); the 111 citation lives in the GENERATED full log, so M7 is structurally blind to it. W6's grandfathered set is derived from check-marked goals, so a *missing* goal is invisible to it.
- This is a **regression of a gap already closed once**: row 64 (`docs/verbatim-goals.md:404`) did exactly this repair for missions 46-59 — "insert the executed-but-unindexed missions … into all three ledgers" — and shipped no gate, so it reopened.

**Concrete acceptance command** (fails now, `exit=1`, must be `exit=0` after):
```
python3 -c "import csv;ids={int(r[0]) for r in csv.reader(open('data/goals.tsv'),delimiter='\t') if r and r[0].strip().isdigit()};m=[i for i in range(min(ids),max(ids)+1) if i not in ids];print('goal-id holes:',m);raise SystemExit(1 if m else 0)" && python3 scripts/brain-query.py meaningful && bash scripts/smoke.sh
```
Today it prints `goal-id holes: [78, 86, 95, 104, 111]`, exit 1. The fix must (a) restore real rows for 78 and 104 from git history, (b) either restore or explicitly record why 86, 95 and 111 were consumed, (c) correct row 113's unresolvable "mission 111" citation, and (d) land the check **inside** `brain-query.py meaningful` — a hole detected only by an ad-hoc one-liner is the same disease mission 64 shipped.
