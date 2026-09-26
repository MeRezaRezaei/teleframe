# Subagent report `ses_f22b31c5effeAt8U2iyinkda7J`

- agent: `general`
- model: `{"id":"oc/space-bunny-free","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f290a62f0ffeczQswq0mHB8HfO`
- title: Extract goal round 2 A (@general subagent)
- started: 2026-09-26T10:39:58Z
- messages: 23
- tokens in/out/reasoning: 97526/3020/6478

---

**Goal 116 — the release doctrine has no release and no gate: 13 missions (103–115) are committed on `main` and unreleased since `v3.8.0`.**

**Verbatim evidence** (note 79, candidate id 12, one of the 3 verbatims mission 115 just archived — the newest standing rule in the archive; candidate 41 was judged a near-dup: *"standing rule: my agents must be updated to the latest version"*):

> "relase i and make sure our agents too is using the latest vertsion"

**Why it is not done**

- `git rev-list --count v3.8.0..HEAD` = **17 commits**, 15 of them mission-bearing, covering missions 103–115: the ONE-brain-skill merge (106), the harvest per-prompt gate (112), M9/M9b (114), the candidates index (115). `CHANGELOG.md` top entry is still `3.8.0`; `.release-please-manifest.json` says `3.7.0` — the release tooling's own state has drifted one version behind the tag.
- `grep -c unreleased scripts/smoke.sh` = **0**. No gate anywhere requires work to be released. Gate 1 only checks *CHANGELOG top == latest tag* — both are `3.8.0`, so it is GREEN while 17 commits sit unreleased. **A gate passing for the wrong reason, the identical class mission 109 closed for M8.**
- The operator has now stated this same directive at least eight times (verbatim 20, 21, harvest-02, -05, -16, -17, harvest-a-79); it was honoured at missions 70 and 102 and then silently dropped for thirteen consecutive missions.
- The "agents are on the latest version" half is green *by accident*: `install-identity` reports 20 skills byte-identical at all three bases, but it compares base↔**repo**, never base↔**release** — so a stale installed copy and an unreleased tree are both invisible to it.
- Nothing in `docs/pita.md`, the report's blocker line, or any ledger row tracks the missing release as outstanding.

**Acceptance command**

```
bash scripts/smoke.sh --repo-only
```
must exit 0 and print a new `ok:` line of the form `release: 0 unreleased commit(s) since v3.9.0; manifest 3.9.0 == tag v3.9.0` — with `v3.9.0` cut (real CHANGELOG entry + manifest + tag, pushed to **both** remotes per the two-remote rule), and the gate **proven by negative test**: `git commit --allow-empty -m probe` must turn that line `FAIL` with exit 1, then `git reset --hard HEAD~1` restores green.

Runner-up, considered and *not* invented away: candidate 208 (*"i need you to find out skill for making skill in npx and install the best of them"*) has zero record anywhere in the repo — real, but a one-shot research/install action, not a broken standing capability. Candidate 276 (*"set super goal then max parallel nested subagents"*) is already implemented (`brain/SKILL.md` Step 0 holds the canonical master-goal text; missions 12/82/85).
