# Subagent report `ses_f55b69724ffet7MAbcTUxLzV7m`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f64470526ffe6Uvs6egkdQtsPG`
- title: Worktree hygiene inventory (@general subagent)
- started: 2026-09-16T12:55:32Z
- messages: 5
- tokens in/out/reasoning: 13976/4586/0

---

Here's the full inventory.

---

## Git Worktree Hygiene Report — `pubg-sell.ir`

**Date:** 2026-09-16 | **Repo:** `origin` → `https://github.com/MeRezaRezaei/pubg-sell.ir.git`

### Overview
- **35 total worktrees** (1 main + 34 secondary)
- **1 prunable** (missing directory)
- **Disk total:** ~14 GB (main) + ~8.1 GB (.worktrees) + ~2.1 GB (.worktrees.worktrees) + /tmp (gone)

---

### Bucket A — SAFE-TO-REMOVE (22 worktrees)
Branch fully merged into `origin/main`, zero uncommitted changes.

| Path | Branch | HEAD | Disk |
|---|---|---|---|
| `.worktrees/a-i18n` | `refactor/inner-a-i18n` | `c9ad0a6` | 444M |
| `.worktrees/b-cpu` | `refactor/inner-b-cpu` | `f6ff38a` | 444M |
| `.worktrees/c-notify` | `refactor/inner-c-notify` | `b7c93a5` | 34M |
| `.worktrees/d-storefront` | `refactor/inner-d-storefront` | `de418b3` | 34M |
| `.worktrees/e-finance` | `refactor/inner-e-finance` | `86c16f5` | 444M |
| `.worktrees/f-admin` | `refactor/inner-f-admin` | `5a24763` | 34M |
| `.worktrees/g-hamster` | `refactor/inner-g-hamster` | `58eff23` | 35M |
| `.worktrees/p0-data` | `refactor/inner-p0-data` | `016a04d` | 444M |
| `.worktrees/wave-m1-ucstale` | `wave-m1-ucstale` | `18f7f48` | 457M |
| `.worktrees/wave-m2-redline` | `wave-m2-redline` | `c18c6d1` | 451M |
| `.worktrees/wave-m3-adguard` | `wave-m3-adguard` | `a26cdac` | 450M |
| `.worktrees/wave-m4-pricebook` | `wave-m4-pricebook` | `1c18af6` | 453M |
| `.worktrees/wave-m5-wc2026` | `wave-m5-wc2026` | `23433b5` | 450M |
| `.worktrees/wave-m6-finance` | `wave-m6-finance` | `61c9233` | 456M |
| `.worktrees/wave-m7-bot` | `wave-m7-bot` | `9983535` | 454M |
| `.worktrees/wt-ai` | `wt-ai` | `0882f13` | 481M |
| `.worktrees/wt-auth` | `wt-auth` | `1983d93` | 50M |
| `.worktrees/wt-bot` | `wt-bot` | `23be361` | 85M |
| `.worktrees/wt-content` | `wt-content` | `ad2a52d` | 41M |
| `.worktrees/wt-market` | `wt-market` | `6e9450f` | 525M |
| `.worktrees/wt-pay` | `wt-pay` | `cc36b90` | 62M |
| `.worktrees/wt-ref` | `wt-ref` | `0fb12d7` | 62M |

**Estimated reclaimable from Bucket A: ~6.3 GB**

---

### Bucket B — HAS-UNCOMMITTED-WORK (2 worktrees)
Dirty or untracked files present — review before removing.

**1. Main worktree** (`/home/me/Documents/projects/pubg-sell.ir`)
- Branch: `feature/seed-determinism` (also unmerged — see Bucket C)
- HEAD: `86f274f`
- Dirty files (6 modified):
  ```
   M docs/analysis/app/adminController.md
   M docs/analysis/graphify/OPERATING_GAP_INVENTORY.md
   M docs/archive/legacy-merge-2026-09-09/CHANGELOG_AI.pre-trim.md
   M docs/archive/legacy-merge-2026-09-09/SESSION_STATE.pre-trim.md
   M docs/project_brain/CHANGELOG_AI.md
   M docs/project_brain/SESSION_STATE.md
  ```

**2. `.worktrees/p0-foundation`** (`refactor/inner-p0-foundation`)
- Branch: `refactor/inner-p0-foundation` (merged, but dirty)
- HEAD: `0222b3d`
- Dirty files (1 modified):
  ```
   M contracts/_template.md
  ```

**3. `.worktrees/wt-models`** (`wt-models`)
- Branch: `wt-models` (merged, but dirty)
- HEAD: `b8ccc62`
- Dirty files (1 untracked):
  ```
  ?? bootstrap/.gitignore
  ```

**4. `.worktrees/self-installation-tools`** (`agents/self-installation-tools`)
- Branch: `agents/self-installation-tools` (merged, but dirty)
- HEAD: `0258a36`
- Dirty files (9 modified + 2 untracked):
  ```
   M .agent-data/auto_maintenance_loop.sh
   M .agent-data/auto_resume.sh
   M ai-brain/TEMPLATE/.agent-data/auto_maintenance_loop.sh
   M ai-brain/TEMPLATE/.agent-data/auto_resume.sh
   M docker-compose.agent.yml
   M docker/dev/Dockerfile.agent
   M docs/project_brain/BACKLOG.md
   M docs/project_brain/CHANGELOG_AI.md
   M docs/project_brain/SESSION_STATE.md
  ?? .github/agents/opencode.agent.md
  ?? opencode.json
  ```

---

### Bucket C — UNMERGED-BRANCHES (4 worktrees)
Branch has commits NOT on `origin/main`. These represent unfinished or unintegrated work.

| Path | Branch | HEAD | Dirty? | Disk |
|---|---|---|---|---|
| **Main workdir** | `feature/seed-determinism` | `86f274f` | YES (6 files) | 14 GB |
| `.worktrees/wt-schema` | `wt-schema` | `80618e7` | clean | 450M |
| `.worktrees/wt-uc` | `wt-uc` | `eb56da4` | clean | 51M |
| `.worktrees/wt-wc` | `wt-wc` | `9ea4550` | clean | 466M |

**Note:** The 3 `wt-*` branches (schema, uc, wc) are clean but unmerged — they hold commits not on main. The main worktree's `feature/seed-determinism` is both unmerged and dirty.

---

### Bucket D — PRUNABLE (1 worktree)
Directory missing; git knows it's stale.

| Path | Branch | HEAD | Notes |
|---|---|---|---|
| `/tmp/opencode/madeline-wt` | `legacy/madeline-sidecar` | `f7c0318` | Directory gone; `git worktree prune` will clean the reference |

---

### Also-not-merged branches (no active worktree)
These local branches are unmerged into `origin/main` but have **no worktree checked out** — they exist only as branch refs:

```
dev
feature/db-driven-ddd-refactor
feature/e2e-readiness
feature/laravel-11-upgrade
feature/laravel-13-phpunit-fixes
feature/legacy-coverage-tests
feature/port-legacy-public-app
hybrid-gemma-integration
refactor/legacy-clean
refactor/parity-docs
refactor/parity-mocks
refactor/parity-tests
sync/live-production
```
Plus remote-only: `remotes/origin/feature/laravel-9-upgrade`, `remotes/origin/production`

---

### Recommendation

> **22 worktrees are safe to remove** (merged + clean, ~6.3 GB reclaimable). **4 worktrees hold uncommitted work** — `self-installation-tools` has the most changes (11 files), `p0-foundation` and `wt-models` have 1 each; the main workdir has 6 modified docs. **Review and commit/stash before deleting those.** **4 branches are unmerged** (including the current `feature/seed-determinism` on main) — these need a merge/decision before their worktrees can be safely removed. **1 prunable reference** (`/tmp/opencode/madeline-wt`) can be cleaned with `git worktree prune`. Additionally, **14 orphan branches** have no worktree — consider whether any should be preserved or deleted.
