# ENTRYPOINT — teleframe `.brain/`

This directory is the **canonical skill-facing surface** of the project. The
user's raw words are the fixed point of the work; everything else is a derived
copy adjusted to it.

## What lives here

Every path is a symlink to the one real file under `docs/`, so the skill's
canonical paths and the repo's existing documentation paths resolve to the
same bytes. There is no duplication and therefore no copy drift.

| Skill path | Real file | What it is |
|---|---|---|
| `.brain/verbatim.md` | `.brain/verbatim.md` | **The cumulative archive.** Index, then every day's full raw user text in chronological order. Never replaced by a newer day. |
| `.brain/verbatim/` | `.brain/verbatim/` | 31 dated snapshot files — 21 generated day files + 10 curated. The same bytes as the aggregate, split for reading. |
| `.brain/verbatim-goals.md` | `.brain/verbatim-goals.md` | The goals index. Every goal extracted from the verbatim, check-marked when done, with evidence. **This file IS the extracted-vs-completed half of the management report.** |
| `.brain/verbatim-coverage.md` | `.brain/verbatim-coverage.md` | The coverage ledger: verbatim chunk → `done` / `in-progress` / `remaining` / `deferred` + the ruling. Curated by the main agent, never regenerated. |
| `.brain/verbatim-report.md` | `.brain/verbatim-report.md` | The report deliverable. |

`.brain/verbatim/.agent-text-review.md` is written by
`bin/build-verbatim-teleframe.py` on every run: every `role=user` part the
extractor dropped as machine/agent-authored, with its reason. **The user's
words are never dropped silently** — a false positive is visible there on the
next run.

## The rules that cannot bend

1. **Store and index on arrival.** Every verbatim the user gives is archived raw
   and gets its index entry the moment it arrives.
2. **Read ALL of it at every goal-making point** — end to end, raw, never only
   the last one (the last is often just "continue") and never a brief. The
   meaning is in the whole archive read against what the project actually is.
3. **Meaning lives only in the verbatim.** Mission plans, index entries,
   coverage rulings and reports are *ingestions* — partial by construction, and
   never a substitute for the raw text.
4. **The goal plugin holds ONE static infinite goal** (the anti-stop guard). It
   is not re-derived per goal. Dynamic goals live in `verbatim-goals.md`.
5. **A completed goal is a check mark, not a stop.** Re-read the archive,
   extract the next goal, append it, continue.
6. **The end is a gate, not a close.** Three consecutive empty extraction
   rounds → deliver the brief management report and WAIT for the user.

## The cycle

1. Startup gate: confirm the goal plugin holds the static infinite goal.
2. Re-read the whole archive, end to end.
3. Re-derive the goal: `verbatim intent + reality so far` (ledger, git, gates).
4. Extract the next concrete goal into `verbatim-goals.md`.
5. Do it, verify it, check it off with evidence.
6. Compare planned vs done vs how-done, against the mission and the goal.
7. Back to 2.

## This project specifically

- **Extraction is reproducible.** `python3 bin/build-verbatim-teleframe.py`
  regenerates the day files and the aggregate from the opencode chat store, and
  it is idempotent (regenerate into a temp dir and diff). It redacts
  credential-shaped runs on the way out, so a regeneration can never re-commit a
  session string.
- **Sessions are credentials.** Never commit a session string or a `.env` with
  values. `php bin/scan-credentials.php` is the first step of `composer verify`
  and of the GitLab `guard` stage.
- **CI is the self-hosted GitLab** at `gitlab.pubg-sell.ir`, driven through the
  `glab` CLI and the codeg `gitlab` MCP — not GitHub Actions.
