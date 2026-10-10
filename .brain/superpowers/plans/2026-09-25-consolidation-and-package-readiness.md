# Consolidation + Package-Readiness Plan

**Goal:** one working app from all current work, and a package that is actually
integrable into ANOTHER Laravel project (the user's stated next requirement).

**State of play (verified 2026-09-25, read-only audit):** `refactor/cycle-15-17-verbatim-loop`
@ `71e06b61` is the **unique commit-level superset**. It already contains
`task/15`/`cycle-10-notify`, `cycle-9-data-core`, `inspection/2026-09-22-senior-test`
and its own 22 commits, and `main` is its ancestor. **Consolidation therefore needs
ZERO merges — only a fast-forward.** That is why this is low-risk.

## Part A — Consolidation (the user: "merge our current works into each other
and deleting worktrees and branches to let us have a final working app")

| # | Command | Why |
|---|---|---|
| A1 | `git fetch --all --prune` | read-only; refreshes refs so A2 is accurate |
| A2 | `for b in main cycle-9-data-core cycle-10-notify task/15 inspection/2026-09-22-senior-test; do git merge-base --is-ancestor $b refactor/cycle-15-17-verbatim-loop && echo "$b contained" \|\| echo "$b NOT-CONTAINED"; done` | read-only proof nothing is orphaned. **If any line says NOT-CONTAINED, STOP** |
| A3 | `git tag backup/pre-consolidation-2026-09-25 <each branch tip>` | makes every tip reachable forever, so a later `-D` is recoverable |
| A4 | `git switch main && git merge --ff-only refactor/cycle-15-17-verbatim-loop` | `--ff-only` REFUSES rather than creating a merge commit. Proven ancestor ⇒ always succeeds, rewrites nothing |
| A5 | `composer verify` + `php bin/standalone-smoke.php` | verify BEFORE any deletion |
| A6 | `git push origin main` then `git push origin refactor/cycle-15-17-verbatim-loop` | remote backup of all 22 commits before deletion |
| A7 | **DESTRUCTIVE — user confirmation:** `git worktree remove ../teleframe-inspect` and `../teleframe-task-15` | only after A1–A6. **never `--force`** |
| A8 | **DESTRUCTIVE — user confirmation:** `git branch -d cycle-9-data-core cycle-10-notify task/15 inspection/2026-09-22-senior-test` | `-d` not `-D`; if it refuses, that refusal is information |
| A9 | `git worktree prune` | stale admin entries only |

**BLOCKING RISK — already mitigated.** `/home/me/Documents/projects/teleframe-inspect`
holds untracked `inspection-snapshot/` (`tracked-diff.patch` 121 KB + `fixes-for-main/`
+ `wip/`) that exists **nowhere else**; `worktree remove --force` would destroy it.
**33 files were copied to `/tmp/codeg-acp/763891-1a47363f/opencode/inspection-snapshot-backup/`
before any deletion was considered.** They must still be committed into the repo
before A7, not just copied to /tmp.

**Also unsafe:** removing a worktree while an agent is live in it. Confirm idle first.

**GitLab:** no `gitlab/*` tracking refs exist in this clone and auth is broken, so
branches that may exist only on GitLab are invisible locally. Do not touch the GitLab
remote. GitHub stays the store; GitLab is the CI/CD channel once auth works.

## Part B — Package readiness (the user: "I need it to get integrated into other project")

**B1 — STOP SHIPPING PRIVATE IP AND THE RAW ARCHIVE (critical).**
`composer.json` has **no `archive.exclude`**, so a `composer require` from VCS ships
all **4,557** tracked files into the consuming project: `.brain/` (6 entries, the
operator's private methodology), `docs/verbatim/` (37 entries, the raw user archive
including the redacted-credential file), `tests/`, `docs/`, `inspection-snapshot/`,
`bin/`, `storage/`, `bootstrap/`. Add an `archive.exclude` so a published package
carries `src/`, `README`, `LICENSE`, `CHANGELOG`, `config` — and **not** `.brain/`,
`docs/verbatim*`, `tests/`, `inspection-snapshot/`, `bin/`.
*This is the single highest-value Part B item: it is a leak, not a nicety.*

**B2 — Install-and-run proof.** A real host project must be able to
`composer require` the package, publish config, run `php artisan teleframe:doctor`,
and boot the facades with no source-tree access. Build a throwaway host under
`examples/` (or a sibling dir) and prove it. A package that has only ever been tested
in-tree has never been proven installable.

**B3 — One-command boot.** `TeleframeServiceProvider` + 4 sibling providers are
auto-discovered; confirm a fresh app needs zero manual provider registration, and
that every provider degrades to inert when unconfigured (the existing
"resolves and is callable, sends throw on first transport use" rule).

**B4 — Version + changelog honesty.** `composer.json` carries no `version`; the
package must be releasable. Set a version, and make `CHANGELOG.md` state what
version one actually contains (per the five declared capabilities) so an integrator
reads the truth.

**B5 — Documented integration contract.** One `docs/usage/` page that shows, for a
**consuming** app: install, publish config, wire a Telegram account, use each facade,
and the credential rules (never a session string in client code). Today `docs/usage/`
documents features, not installation into a host.

**B6 — The declared-but-unreachable.** Any capability the verbatim names that is
partial (e.g. the "whatever telegram activity needed" ceiling, the Passport host
routes) must either be finished or stated as a boundary in the README. An integrator
must not discover a limit by reading source.

## Part C — Two blockers found by the verbatim re-read (2026-09-25)

The full-archive re-read surfaced requirements the ledger had never captured.

**C1 — Redis is a HARD dependency; the user said it must not be.**
`docs/verbatim.md:17892` — *"redis is not there to not get into use in fact its for optimizatin of this big app"*.
Reality: `composer.json` has a redis entry in **`require`**, and **`suggest` is empty**.
So an integrator inherits a hard Redis dependency for something the user explicitly
scoped as an *optimisation*, not a requirement.
**Task:** move redis to `suggest` (or drop it from `require` if a pure-PHP client is
all that is needed), and prove the package boots and passes its full gate with **no
Redis server reachable**. `MemoryCursorStore` / `InMemoryCache` / `MemoryHotCache`
already exist as the offline halves — the wiring must not require the real thing.

**C2 — The last-mile integration blocker is per-user session isolation.**
`docs/verbatim.md:6803` — *"this user of laravel should only have read only acces to this telgram account or that bot account"*;
`:11012` — *"no real telegram session should not get into client we need to make each of our laravel users a seprate new session"*;
`:11249` — *"laravel session is not logied in and that page in this situation should have a auth middleware"*.
This is the user's own *"you cant validate it without me"* constraint made concrete: an
integrating app's users must each get an isolated session, read-only, behind a Laravel
auth middleware. Cycle 8a removed the session-leak paths (verified: zero hits) but the
**read-only authorization posture and the session-bound middleware** are only
half-claimed. This gates any real integration.

**Also newly captured, not yet a goal:** `docs/verbatim.md:2815` — *"there is another
project in parent dir that is the teleframe running laravel you can use it so there is no
guard just add this fact to verbatims"* — a harness fact (a Laravel teleframe app exists
in the parent dir) that belongs in the archive and the setup guidance. It is now stored.

## Execution order (collision-free, three owners)

| Wave | Task | Owner files |
|---|---|---|
| 1 | **A1–A6** consolidation (fetch, prove, tag, ff-only merge, verify, push) | git only |
| 1 | **B1** `archive.exclude` — stop shipping `.brain/`, `docs/verbatim*`, `tests/` | `composer.json` |
| 1 | **C1** redis → optional + prove no-redis boot | `composer.json`, config |
| 2 | **B2** install-and-run proof in a throwaway host app | `examples/` or sibling dir |
| 2 | **B3** zero-config boot + inert-when-unconfigured proof | providers |
| 2 | **B4** version + honest CHANGELOG for version one | `composer.json`, `CHANGELOG.md` |
| 3 | **C2** per-user isolated read-only session + auth middleware | `src/Laravel/Http/Middleware/`, relay/control |
| 3 | **B5** consuming-app integration guide | `docs/usage/` |
| 4 | **B6** state every remaining boundary in the README | `README.md` |
| LAST | **A7–A9** worktree/branch deletion — **only after A1–A6 verified and the user confirms** | destructive |

A7/A8 are the only destructive steps and are gated on both verification and the
user's explicit OK. The dirty `inspection-snapshot/` must be **committed into the
repo** before A7 — the /tmp copy is a safety net, not the destination.

## Codeg board cards (created 2026-09-25)

| # | Card | Wave | Owner |
|---|---|---|---|
| 20 | A1–A6 consolidation: fetch → prove contained → tag → ff-only merge → verify → push | 1 | git only |
| 21 | B1 `archive.exclude` — stop shipping `.brain/` + `docs/verbatim/` | 1 | `composer.json` |
| 22 | C1 Redis optional + prove no-redis boot | 1 | `composer.json` |
| 23 | B2 install-and-run proof in a throwaway host app | 2 | outside the repo |
| 24 | C2 per-user isolated read-only session + auth middleware | 3 | `Http/`, `Control/` |
| 25 | B3+B4 zero-config boot proof + version one + honest CHANGELOG | 2 | providers, `CHANGELOG` |
| 26 | B5+B6 integration guide + README boundaries | 3/4 | docs only |

**A7–A9 (worktree + branch DELETION) is deliberately NOT created as an executable card.**
It is destructive and is gated on THREE conditions, all of which must hold first:
1. Card 20 completed AND its `composer verify` is green with a quoted exit code.
2. The 33 untracked `inspection-snapshot/` files (copied to
   `/tmp/codeg-acp/763891-1a47363f/opencode/inspection-snapshot-backup/`) are
   **committed into the repo**. A /tmp copy is a safety net, not the destination.
3. The user explicitly confirms — this is the one gate the agent cannot satisfy alone.

When those hold, the sequence is exactly A7–A9 from Part A: `git worktree remove`
(never `--force`), `git branch -d` (never `-D`), `git worktree prune`. The
`backup/pre-consolidation-2026-09-25-*` tags from A3 make every tip recoverable, so
even a mistaken delete is reversible.
