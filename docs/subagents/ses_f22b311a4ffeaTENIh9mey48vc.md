# Subagent report `ses_f22b311a4ffeaTENIh9mey48vc`

- agent: `general`
- model: `{"id":"oc/space-bunny-free","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f290a62f0ffeczQswq0mHB8HfO`
- title: Extract goal round 2 B (@general subagent)
- started: 2026-09-26T10:40:01Z
- messages: 17
- tokens in/out/reasoning: 67376/5193/4623

---

Two concrete integrity holes, both reproduced by running the gates.

## Goal 116 — The suite is RED, not "GREEN 127"; and the gate that catches it passes silently in CI

**Evidence (exact, reproducible — `bash scripts/smoke.sh` exit 1, run twice, identical md5 `87c82d01…`):**

```
FAIL: the brain family regrew — repo:[] bases:[brain-cycle brain-friction-audit
brain-init brain-resurrection brain-cycle brain-friction-audit brain-init
brain-resurrection ]. Merge them into brain/references.
──
SMOKE: RED (1 failures, 126 ok, 0 skipped)
```

The regrowth is live on disk right now — symlinks created `2026-09-26 12:39`, backing onto `/home/me/ai-now/skills-active/brain-{cycle,friction-audit,init,resurrection}-*`:

```
/home/me/.agents/skills/brain-cycle -> /home/me/ai-now/skills-active/brain-cycle-80709c86
/home/me/.config/opencode/skills/brain-init -> /home/me/ai-now/skills-active/brain-init-78b404c9   (×4 more)
```

**Why not done.** Two layers.

1. `127` is the **total gate count**, not the pass count. 126 pass, 1 fails. The state line "suite GREEN 127" is a total read as a pass count.
2. The guard gate (`scripts/smoke.sh:254-260`, the one mission 106's `w106d` added) is a **silent pass in the only environment that gates merges**. `.gitlab-ci.yml:54-57` runs `bash scripts/smoke.sh --repo-only --allow-skips`; CI has no `~/.agents/skills`, so `BRAINALL` is empty and the gate reports `ok`. It reads all three install bases while ignoring `INSTALL_CHECKS=0`, which violates the file's own contract at `scripts/smoke.sh:7-8`: *"a machine fact that cannot be evaluated off the operator's box is a skip, never a silent pass (G14)."* Proof it ignores the boundary: `bash scripts/smoke.sh --repo-only` still evaluates it (exit 1, 63 ok, 1 fail) instead of skipping. The gate that exists to stop `/brain` competing with its own components cannot see `/brain` competing with its own components on a runner.

**Acceptance:**
```bash
bash scripts/smoke.sh; echo "exit=$?"                                  # must be exit=0
bash scripts/smoke.sh --repo-only 2>&1 | grep -E 'brain family regrew' # must SKIP, never "ok"
grep -rn "126 ok\|127 ok\|GREEN" docs/*.md scripts/*.sh               # no total-count-as-pass-count pin
```

## Goal 117 — 7 mission-115 nodes stuck in `planning` on a `done` mission; 6 of 7 verify commands fail today

**Evidence.** `data/goals.tsv` → `115 done  [x] 2026-09-26`. `data/worktree.tsv` → all 7 mission-115 nodes `status=planning`, `planned_at=2026-09-26T10:20:02+00:00`.

Executing every declared verify command:
```
w115q planning exit=1  test -s docs/evidence/m115-candidates.json      -> MISSING
w115a planning exit=1  test -s /tmp/m115-judge-a.json                  -> MISSING
w115b planning exit=1  test -s /tmp/m115-judge-b.json                  -> MISSING
w115c planning exit=1  test -s /tmp/m115-judge-c.json                  -> MISSING
w115d planning exit=1  test -s /tmp/m115-judge-d.json                  -> MISSING
w115m planning exit=2  python3 scripts/harvest-verbatims.py --check
      stderr: harvest-verbatims.py: error: argument --check: expected one argument
w115g planning exit=1  bash scripts/smoke.sh                            (inherits goal 116's RED)
```

`w115m`'s verify command is **unrunnable as declared** — `--check` is `--check TEXT` (argparse, `scripts/harvest-verbatims.py:130`), so the node that *wrote* the harvest output has a verification string that can never pass. W1 only asserts a verify string *exists*; nothing runs it.

**Why not done.** W4 currently reports `ok … 7 in a planning window` because the window is still open, but it is a dated detonation. Proven against the real function, clock advanced:

```
WINDOW_HOURS = 24 ; expires at 2026-09-27T10:20:02+00:00
clock -> 2026-09-27T11:00Z : expired=True for all 7 (w115q w115a w115b w115c w115d w115m w115g)
clock -> now (0.4h old)    : expired=False
```

W6 passes only because it checks node **presence** (`12 check-marked goals from mission 82 onward must each have >=1 node`), never settlement. So a fully completed, committed mission reports as 7 open planning windows for 23.6 more hours, then hard-fails `W4 STALE PLANNING WINDOW` on a board where every goal reads `[x]`.

**Acceptance:**
```bash
# after settling the 7 nodes to done/abandoned:
python3 scripts/brain-query.py meaningful | grep -c "W4 STALE PLANNING WINDOW"  # must be 0
python3 - <<'PY'
import csv,subprocess,sys
bad=[(r["id"],subprocess.run(r["verify"],shell=True).returncode) for r in
     csv.DictReader(open("data/worktree.tsv"),delimiter="\t") if r["status"]!="done"]
print([x for x in bad if x[1]!=0]); sys.exit(0 if not [x for x in bad if x[1]!=0] else 1)
PY
# and a new gate: every node with status done MUST have a verify command that exits 0
```

**Angles checked and CLEAN (no goal warranted):** the 6-worthy/3-archived accounting in `docs/verbatim-candidates.md` is fully honest — 3 `yes (new)`, and the other 3 carry explicit dispositions (`near-dup of 12`, `dup doctrine (already archived)`, `already (mission 112)`), nothing silently dropped. All 81 archived notes have pointer + dated copy + index row, and all 81 are parseable.
