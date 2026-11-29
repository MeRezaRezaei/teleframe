# Work tree — mission `2026-10-15-v1-full-friction-close`

**Produced before the first prompt went out.** Parent: `v1-full-l0` (L0). HEAD at production: `c26b61ab`.
Branch: `main`. Working tree: clean except this mission's own untracked `.brain/` additions.

**Source of the mission:** `.brain/verbatim/2026-10-15-v1-what-i-asked-for-version-one.md` — the operator's
words: *"read verbatims and tell me what i asked for version one which is using this package indie another app of mine?"*
and *"just do them full and slove all their frictions using brain methodology"*.

**Why measurement precedes fixing.** The Version One ledger has been re-scored twice and was stale at
BOTH re-scores. The 2026-10-12 re-score found 3 recorded claims that current code contradicts; the
2026-10-13 cycle then closed 9 further items. A lane dispatched against the ledger's text would be
dispatching against a document already known to be behind the code. Six audit lanes therefore run
FIRST, in parallel, and the fix lanes are dispatched in the SAME wave only where the work is
independent of the audit's outcome.

## The board

| # | id | node | files_owned | verify |
|---|---|---|---|---|
| 1 | `v11-audit` | Re-derive V1.1 notification/logger core state against HEAD | `.brain/evidence/2026-10-15-v1-1-audit.md` | file exists and every claim carries a `file:line` or a pasted command |
| 2 | `v12-audit` | Re-derive V1.2 Telegram-as-backup-storage state | `.brain/evidence/2026-10-15-v1-2-audit.md` | same |
| 3 | `v13-audit` | Re-derive V1.3 Laravel DB auto-dump + hash backup state | `.brain/evidence/2026-10-15-v1-3-audit.md` | same |
| 4 | `v14-audit` | Re-derive V1.4 mtproto-all state | `.brain/evidence/2026-10-15-v1-4-audit.md` | same |
| 5 | `v15-audit` | Re-derive V1.5 Telegram Passport state | `.brain/evidence/2026-10-15-v1-5-audit.md` | same |
| 6 | `v16-audit` | Re-derive V1.6 bot/user app framework state | `.brain/evidence/2026-10-15-v1-6-audit.md` | same |
| 7 | `s1-bus-inversion` | FIX S1 — make the database the system of record again (F1 + F2) | `src/Teleframe/Bus/**`, `src/Teleframe/Ingest/**`, `src/Laravel/Migrations/**`, `tests/Bus/**`, `tests/Ingest/**` | the narrowed phpunit for the files it touched, green |
| 8 | `env-roadrunner` | FIX the environment blocker — install RoadRunner, prove Temporal ACTIVITY execution on the live local server | NO repo file. System-level install + an evidence file | `temporal` activity observed executing on an isolated queue/namespace; no Telegram call |

## Collision analysis — run before the spawn

| Class | Result |
|---|---|
| write-write | **NONE.** Nodes 1-6 each own one distinct evidence file. Node 7 owns four `src/`+`tests/` subtrees no audit lane writes. Node 8 writes no repo file except its own evidence file. |
| read-write | **NONE.** Nodes 1-6 read `src/` while node 7 writes `src/Teleframe/{Bus,Ingest}`. Nodes 1-6 are read-only on the tree, so a read-write overlap is safe; they are told to read, never write, `src/`. |
| shared-resource | **ONE, and it is fenced.** Node 8 talks to a SHARED local Temporal server at `127.0.0.1:7233` that another project uses. It is pinned to an isolated task queue and an isolated namespace, is forbidden from `default`, and is forbidden from deleting, terminating or altering ANY schedule it did not create. |
| git-conflict | **NONE.** No lane may `git add`/`commit`/`push`. One shared worktree, parent stages. |
| depth | Parent is L0, children are L1, depth used is 1 of 5. |

## What each audit lane must NOT do

- Must not score from the ledger. The ledger is an input to be **refuted or confirmed**, never a
  number to carry forward. A lane that restates a recorded score without measuring is a failed lane.
- Must not run anything that touches the operator's real Telegram account. `LiveEndpointPolicy` is
  deliberately narrow (6 methods) and widening it to make a test pass trades a skipped test for a
  possible account. No lane may widen it.
- Must not run the full test suite. `AGENTS.md` forbids it on this machine; `tests/Ingest`,
  `tests/MySql`, `tests/Pg`, `tests/Schema` are named NOT-fast.
- Must not `git add`, `git commit`, or `git push`.

## Fan-in → fan-out

Fan-in on all 8, then: for every friction the audits name, ONE fix lane, dispatched in a second
parallel wave, fenced per file. VERIFY is then a separate independent lane that reads the tree and
the evidence files, never the parent's summary.