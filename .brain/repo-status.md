# Repo Status & Path — teleframe

Snapshot: **2026-09-21, management pass** (after several crashed sessions).
HEAD: `main` — see `git log -1` for the exact commit. This file is the
single entry point for "where does this repo stand and what happens next".
Companion docs: `.brain/what-has-been-done.md` (full done-report),
`.brain/verbatim-report.md` (extracted-vs-completed goal ledger),
`.brain/verbatim-coverage.md` (verbatim coverage ledger).

## 1. Repo shape — NOW (one clean lane)

The repo was consolidated to a **single `main` branch, one working tree**.

- Worktrees removed: **20** (`teleframe-audit`, `teleframe-identity`,
  `teleframe-media`, `teleframe-messages`, `teleframe-updates`,
  `teleframe-misc`, `teleframe-stars`, `teleframe-nf5-main`,
  `teleframe-automation-6-run-47`, `teleframe-automation-7-run-48`,
  `teleframe-wt-sa1-seam` … `teleframe-wt-sa6-bus-console`,
  `teleframe-wt-sa11-framecodec`, `teleframe-wt-sa12-plainconn`,
  `teleframe-wt-sa13-authkey`).
- Branches deleted: **24** (all fully merged into `main`; history preserved
  as tags, see §3).
- Dangling crash-stash commits: **11 audited, zero lost work** — every one is
  either byte-identical to `main` content or an intermediate WIP superseded by
  later iterations already in `main` (forensic detail:
  `git show <hash>` against the table in this pass's commit; patches saved to
  `/tmp/lost-work/<short>.patch`, superseded — do not restore).
- `main` re-pushed to `origin/main` (was 3 commits ahead).

## 2. What all of it was (pre-cleanup inventory)

| Branch (archive tag) | Lane / purpose | Content |
|---|---|---|
| `archive/2026-09-21/domain/*` (identity, media, messages, updates) | NF5 mirror domain authoring | `src/Teleframe/Mirror/` per-domain models + `src/Schema/Generated/`; merged via `feat/nf5-mirror-reverse-engineering` |
| `archive/2026-09-21/feat/nf5-mirror-reverse-engineering` | NF5 golden re-baseline feature | mirror models, curated dial, MySQL live-proof |
| `archive/2026-09-21/wt/sa{1-seam,2-phasec,3-task8,4-ingest,4b-queries,5-pg,6-bus-console}` | standalone-audit waves (PSR-3, wire internals, ingest, queries, Postgres, bus console) | deep-wire logging, proxy tunneling, ingest tests, query layer |
| `archive/2026-09-21/wt/sa{11-framecodec,12-plainconn,13-authkey}` | deep wire internals | PSR-3 in FrameCodec/PlainConnection/AuthKeyFactory |
| `archive/2026-09-21/wt/merge-audit` | relay obfuscated2 fix merge | spec-correct obfuscated2 codec |
| `archive/2026-09-21/wt/project-audit`, `archive/2026-09-21/wt/misc`, `archive/2026-09-21/wt/stars-business`, `archive/2026-09-21/tmp-merge-src` | audit quick-wins / misc | audit fixes, stars/business domain scratch |
| `archive/2026-09-21/chore/package-cleanup` | composer/docs cleanup | — |
| `archive/2026-09-21/automation/6/run-47`, `archive/2026-09-21/automation/7/run-48` | codeg automation runs | transient automation worktrees |

Remote branches not touched by this pass (all merged into `origin/main`):
`origin/feat/credential-vault`, `origin/feat/full-schema-nf5`,
`origin/feat/mtproto-wire-path`, `origin/feat/nf5-mirror-reverse-engineering`,
`origin/automation/6/run-47`, `origin/automation/7/run-48`,
`origin/chore/package-cleanup`.

## 3. Recovering a removed branch / worktree (undo)

Every deleted branch is preserved as a tag:

```bash
git checkout -b <branch-name> archive/2026-09-21/<branch-name>   # recreate branch
git worktree add <path> -b <branch-name> archive/2026-09-21/<branch-name>  # recreate worktree
```

`git tag -l 'archive/2026-09-21/*'` lists all 24 archived lanes. Tags were
pushed to `origin` together with `main`.

## 4. Where everything lives (path map)

| Concern | Path |
|---|---|
| Wire engine (Layer 227) | `src/Core/MTProto/` |
| Schema pipeline + catalog (Layer 229) | `src/Core/Schema/`, `src/Schema/schema/` (+ `src/Schema/Generated/`) |
| Methods builders | `src/Core/Methods/Generated/`, `src/Bot/Methods/Generated/` |
| Services / Laravel glue | `src/Laravel/`, `src/Core/Services/`, `src/Bot/Services/` |
| Exceptions + RPC catalog | `src/Core/Exceptions/` |
| Consumer modules | `src/Teleframe/{Ingest,Bus,Daemon,Backfill,Backup,Control,Store}/` |
| Handler substrate | `src/Teleframe/Handler/` |
| Console commands | `src/Laravel/Console/` |
| tgweb patches | `tgweb-patches/`, `bin/build-tgweb.sh` |
| Specs / plans / roadmap | `.brain/superpowers/specs/`, `.brain/superpowers/plans/` (`2026-09-07-master-roadmap.md`) |
| Status / reports | `.brain/repo-status.md` (this), `.brain/what-has-been-done.md`, `.brain/verbatim-report.md` |
| Verbatim fixed-point | `.brain/verbatim.md` + `.brain/verbatim/<day>.md` (byte-preserved) |

## 5. Status of the work (what shipped, what is open)

- **Done** — the full engine (wire + schema + services + exceptions), the
  consumer layer (Ingest/Bus/Daemon/Backfill/Backup/Store), handler substrate,
  control layer C1–C8, storage directive S1–S11, tgweb hooks. Details + commit
  refs: `.brain/what-has-been-done.md`; extracted-vs-completed ledger:
  `.brain/verbatim-report.md`.
- **Gates green today (re-run this pass):** `composer verify` **1335 tests /
  16294 assertions / 8 skipped, PHPStan level 5 clean (526 files)**,
  `php bin/standalone-smoke.php` exit 0. (`composer verify` = `@test` +
  `@stan`; regeneration idempotence is the separate regen gate.)
- **Open (honest)**
  - **C7 — Wave D live bake** (control layer): the only remaining verbatim ask
    ("let it connect to our system… see the accounts in action"). Needs real
    `TELEGRAM_API_ID`/`TELEGRAM_API_HASH` build env + the harness app at
    `/home/me/Documents/projects/teleframe-app`; it is an opt-in live gate,
    never faked. Seam landed (`bb0142eb`), dial not proven.
  - Operator-gated infra (not CI): MinIO `127.0.0.1:9010`, RabbitMQ
    `tstore.upload`, Temporal `127.0.0.1:7233`.
  - `docs/` + `AGENTS.md` stale claims fixed this pass: StreamSocket proxy
    tunneling **is** implemented (SOCKS5 + HTTP CONNECT, 09-16/18), deep
    MTProto **is** PSR-3 wired (09-16), generated-artifact paths corrected to
    `src/Schema/…`.

## 6. Path forward

1. **Live bake (C7)** when credentials are supplied — `bin/build-tgweb.sh`,
   bake dist, verify against the harness, author the second (binary) bridging
   patch, then wire the patched client to `account:{id}:updates` / relay.
2. Keep the goal-chain rule: on each goal completion re-read
   `.brain/verbatim.md`, extract the next goal, update
   `.brain/verbatim-coverage.md` + `.brain/verbatim-report.md`, continue.
3. Re-run gates (`composer verify`, `php bin/standalone-smoke.php`,
   `TELEFRAME_PG=1 vendor/bin/phpunit tests/Pg`) before any merge.
4. Repo hygiene going forward: merge work via short-lived branches, delete
   them at merge time, keep at most one active worktree; push `main` after
   every merged wave.

## 7. How to contribute / resume

New work in this repo: branch off `main`, work topically, run the gates, merge
back, delete the branch, push. Crashed sessions leave dangling stashes — check
`git fsck --no-reflogs` before assuming a crash lost work (this pass proved
the stash WIPs carried superseded intermediates, not ground truth).