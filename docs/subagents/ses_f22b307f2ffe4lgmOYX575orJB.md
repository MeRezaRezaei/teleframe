# Subagent report `ses_f22b307f2ffe4lgmOYX575orJB`

- agent: `general`
- model: `{"id":"oc/space-bunny-free","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f290a62f0ffeczQswq0mHB8HfO`
- title: Extract goal round 2 C (@general subagent)
- started: 2026-09-26T10:40:04Z
- messages: 22
- tokens in/out/reasoning: 29318/4359/4561

---

**goal 116** — *Gate the release doctrine: agents must be provably on the latest RELEASED version, not just identical to an unreleased worktree*

**Verbatim evidence** (newest archived doctrine, `docs/verbatim.md:924-927`, note `harvested-a-79`, intent row `data/intents.tsv:363`):

> "relase i and make sure our agents too is using the latest vertsion"

**Why not done — the doctrine is prose, and the gap is measurable right now:**

The gate set has two release-adjacent checks and **neither one compares anything to the release tag's content**:
- `scripts/smoke.sh:37` §1 compares `CHANGELOG` latest to `git describe --tags` — a stale-but-self-consistent pair. Reads `ok: CHANGELOG latest 3.8.0 matches release tag 3.8.0`.
- §8 (`smoke.sh:355`) and §8b `install-identity` compare installed copies to the **working tree**. Read `ok: stack skill identical: brain (…3 bases)` and `ok: install-identity gate: 20 skills byte-identical at all 3 install bases`.

Nothing bridges worktree→tag. So the agents are demonstrably **not** on a released version while both gates are green:

```
17 commits past v3.8.0
13 skill files changed, 1030 insertions, 2 deletions
  (brain/SKILL.md + 6 brain/references + brain/scripts/…, and
   multi-parallel-nested-subagent-goal-driven-development/SKILL.md
   + references/state-and-publishing.md + scripts/publish.sh)
all 3 install bases byte-identical to that UNRELEASED worktree
```

`§1` and `§8` are green, the tag is 17 commits stale, and a subagent loading `/brain` today gets code that has never shipped. The related older verbatim ("*relase and make sure my opencode and codeg has the latest version update installed*", `intents.tsv:320`) and goal 45 gated **install-vs-worktree** only — same blind spot.

**Acceptance command** (currently fails on both halves; must be `ok` in `bash scripts/smoke.sh`):

```bash
TAG=$(git describe --tags --abbrev=0)
git diff --quiet "$TAG"..HEAD -- brain/ multi-parallel-nested-subagent-goal-driven-development/ \
  && echo "no unreleased skill drift" || echo "FAIL: skill drift past $TAG"
for b in ~/.agents/skills ~/.config/opencode/skills ~/.codeg/skills; do
  git archive "$TAG" | tar -x -C /tmp/relcmp && diff -r -q /tmp/relcmp/brain "$b/brain" >/dev/null \
    && echo "$b == $TAG" || echo "$b != $TAG"
done
```

Ship it as a new §7o gate in `smoke.sh` (tag resolved with `git describe`, skill dirs enumerated from the same `case` set §8 already uses, counts derived never pinned, skipped not passed under `--repo-only`), then cut the release so it goes green. Fix the live brain-family RED (`FAIL: the brain family regrew`) in the same wave — the codeg Experts pack re-extracted `brain-cycle brain-friction-audit brain-init brain-resurrection`, and the release half of this goal is exactly what re-asserts them.

*Round-2 doctrine-compliance note, not a separate goal: the max-parallel width doctrine ("*you are suposed to do set super goal and then useing as manay as possible subagent in paralel async nested to maximize speed of the goal*", `docs/verbatim.md:934-937`, intent row 365) is encoded as **pure prose** — `SKILL.md:100-107`, `:156-171`, `:1117-1119`, and all of `references/speed-rules.md` — with no §7 keyword and no measurable assertion behind it. `## The orchestration contract` (§7) is the nearest gate and it covers fan-out-by-default, not width. No goal extracted for it because the falsifiable form is not yet derivable from the doctrine alone; 116 is the concrete one.*
