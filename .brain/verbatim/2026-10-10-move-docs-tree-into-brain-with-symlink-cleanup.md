You are an L1 agent. Work in /home/me/Documents/projects/teleframe (shared worktree; one sibling lane edits text elsewhere; the orchestrator edits bin/ — do not touch bin/).

THE OPERATOR'S INSTRUCTION, verbatim: "inside all of those repos the docs must be merged into .brain the docs is the old system and the codeg superpowers default not my brain and not suitable for keeping in project publicly"

GOAL (yours alone): move the AGENT-INTERNAL documentation out of `docs/` and into `.brain/`, so the public repository no longer carries it at all. `.brain/` is already the private strip-set path; `docs/` is the old system being retired.

YOU OWN EXACTLY: the `docs/` tree and the `.brain/` tree. You may `git mv` files between them. You may edit file CONTENTS inside those two trees ONLY to fix a now-wrong relative path. Do NOT touch: `bin/**`, `.github/**`, `.gitattributes`, `.gitignore`, `.gitlab-ci.yml`, `AGENTS.md`, `README.md`, `llms.txt`, or anything outside `docs/` and `.brain/`.

EXACT MOVES (use `git mv` so history follows; report any that fail):

  docs/verbatim.md            -> .brain/verbatim.md
  docs/verbatim/              -> .brain/verbatim/
  docs/verbatim-report.md     -> .brain/verbatim-report.md
  docs/verbatim-coverage.md   -> .brain/verbatim-coverage.md
  docs/verbatim-goals.md      -> .brain/verbatim-goals.md
  docs/verbatims/             -> .brain/verbatims/
  docs/superpowers/           -> .brain/superpowers/
  docs/subagents/             -> .brain/subagents/
  docs/evidence/              -> .brain/evidence/
  docs/test-reports/          -> .brain/test-reports/
  docs/plans/                 -> .brain/plans/
  docs/decisions.md           -> .brain/decisions.md
  docs/agent-registry.md      -> .brain/agent-registry.md
  docs/agent-identities.md    -> .brain/agent-identities.md
  docs/repo-status.md         -> .brain/repo-status.md
  docs/what-has-been-done.md  -> .brain/what-has-been-done.md

CRITICAL — THE SYMLINKS. `.brain/` currently contains SIX SYMLINKS pointing back into `docs/`:
  .brain/verbatim            -> ../docs/verbatim
  .brain/plans               -> ../docs/superpowers/plans
  .brain/verbatim.md         -> ../docs/verbatim.md
  .brain/verbatim-report.md  -> ../docs/verbatim-report.md
  .brain/verbatim-coverage.md-> ../docs/verbatim-coverage.md
  .brain/verbatim-goals.md   -> ../docs/verbatim-goals.md
After the moves above these symlinks are DANGLING and, worse, some would point at themselves (`.brain/verbatim -> ../docs/verbatim` while the real dir is now `.brain/verbatim`). You MUST `rm` each symlink FIRST (they are symlinks, so `rm` removes the link, not the target — verify with `ls -la` before and after), then place the real file/dir at that path. Note `.brain/plans` will receive the contents of `docs/plans/`, while `docs/superpowers/plans/` goes to `.brain/superpowers/plans/` — they are DIFFERENT trees; do not conflate them.
Do NOT delete `.brain/ENTRYPOINT.md` or `.brain/decisions/` or `.brain/SESSION_STATE.md` — they are already native to `.brain/`.

WHAT STAYS IN `docs/` (public, module documentation for users of the package — do NOT move these):
  quickstart.md, index.md, bus.md, ingest.md, identity.md, botmap.md, bot-client.md,
  handlers.md, stages.md, store.md, backup.md, keyboards.md, miniapp.md, scaling.md,
  templates.md, telegram-passport.md, user-client.md
  docs/usage/ (8 files), docs/reference/ (1), docs/schema/ (10), docs/skills/ (1)

THEN FIX BROKEN RELATIVE LINKS inside the two trees you own. After the move, any markdown link or inline path of the form `docs/verbatim...`, `docs/subagents/...`, `docs/superpowers/...`, `docs/evidence/...`, `docs/plans/...`, `docs/test-reports/...`, `docs/decisions.md`, `docs/agent-registry.md`, `docs/agent-identities.md`, `docs/repo-status.md`, `docs/verbatims/...` is now WRONG when it appears in a file under `.brain/` (they should be `.brain/...`) and also when it appears in a file still under `docs/` (they should be `.brain/...`). Find them with grep, fix them with sed, and COUNT how many you fixed. Do NOT fix references inside code fences that are quoting a historical command verbatim — if you are unsure whether a hit is a live link or a quotation, leave it and report it.
Do NOT rewrite prose, do NOT reformat, do NOT reflow, and do NOT "improve" any document. This is a MOVE, not an edit.

CONSTRAINTS: `timeout -k 5 <secs>` on every command. Do NOT run composer, phpunit, composer verify. Do NOT `git commit` or `git push`. Do NOT `git add -A` — stage nothing; the orchestrator stages.

VERIFY BEFORE REPORTING (quote real output):
  timeout -k 5 30 ls -la .brain/            # no dangling symlinks; every entry a real file or dir
  timeout -k 5 30 find .brain -xtype l      # MUST be empty
  timeout -k 5 30 git status --short docs/ .brain/ | head -20
  timeout -k 5 20 git ls-files docs | wc -l  # should be ~45 (was 442)
  timeout -k 5 20 git ls-files .brain | wc -l  # should be ~440
  timeout -k 5 30 grep -rl "docs/verbatim\|docs/subagents\|docs/superpowers\|docs/evidence" docs/ .brain/ | wc -l   # report the residual count

RETURN: the moves performed (and any that failed); the symlink handling, confirmed by `find .brain -xtype l` being empty; the file counts before/after for both trees; the number of in-file path references you fixed; the residual count of still-wrong references with a list of up to 10 examples (path:line) that you deliberately left alone and why.

I'll start by inspecting the current state of both trees.

All 16 sources exist. Now removing the six symlinks first (verified as links above).

All six symlinks removed; `.brain/` now holds only real entries. Performing the 16 `git mv` operations.

All 16 moves succeeded. Verifying tree integrity and counts before touching contents.

The 2 extra lines in `agent-registry.md` are a sibling lane appending rows live — not my change; I'll leave that file's content alone. Now the reference sweep.

5974 hit lines — most are almost certainly historical quotations inside code fences. Sampling before touching anything.

The bulk of hits are inside the verbatim archive (the operator's historical raw record) — those are quotations, not live links. Let me classify carefully, starting with the public `docs/` tree.

Now let me examine the structure of the highest-count files to distinguish live index pointers from historical quotations.

Confirmed: lines 1–66 of `verbatim.md` are a live index; everything after is quoted raw text. Let me classify each file by whether it's navigational or a historical log.

Now checking the navigational (live-pointer) files vs archival ones.

Clear classification emerging. Let me verify no target-in-`docs/` hits sit inside code fences before editing.

Let me inspect ENTRYPOINT.md fully, since its table is now self-referential.

Now I have the classification. Let me check the sibling-lane file's state before deciding on it.

Let me check the ambiguous files' context before deciding.

Classification is now clear. Fixing the **live navigational** files; leaving the verbatim raw archive and dated historical records untouched.

Only paths changed — prose intact. Now the `verbatim.md` index region (lines 1–66) only, leaving the raw archive untouched.

Verifying the boundary was respected — raw archive bytes must be identical to HEAD.

Careful — that diff includes the sibling lane's own concurrent writes. Let me verify properly.

The worktree already differed from HEAD by 58k lines (sibling lane actively appending). My edit was line-bounded; verifying the index region is still coherent.

Index region clean. Now the public `docs/` files — fixing live pointers, skipping the one code-fence quotation.

Now checking residuals and whether public docs have relative markdown links that broke.

Found a relative markdown link I missed. Checking both files before fixing.

`host-install.md` is a tracked public doc with a live link — fixing it. `decomposition-footprint.md` belongs to a running lane, so I'll leave it and report it.

Now the final verification block, exactly as specified.

Counts reconcile exactly. Let me confirm the arithmetic and gather residual examples.

All verification gates pass. Here is the report.

## Moves performed — all 16 succeeded, zero failures

Every listed path existed and moved cleanly via `git mv`:

`docs/verbatim.md` · `docs/verbatim/` · `docs/verbatim-report.md` · `docs/verbatim-coverage.md` · `docs/verbatim-goals.md` · `docs/verbatims/` · `docs/superpowers/` · `docs/subagents/` · `docs/evidence/` · `docs/test-reports/` · `docs/plans/` · `docs/decisions.md` · `docs/agent-registry.md` · `docs/agent-identities.md` · `docs/repo-status.md` · `docs/what-has-been-done.md` → all into `.brain/`.

The two `plans` trees were **not** conflated: `.brain/plans/` received 1 file from `docs/plans/`; `.brain/superpowers/plans/` received 59 files from `docs/superpowers/plans/`.

## Symlink handling

All six links verified as links (`[ -L ]` test) then `rm`'d — links removed, never targets:

```
.brain/plans → .brain/verbatim → .brain/verbatim-coverage.md → .brain/verbatim-goals.md
.brain/verbatim-report.md → .brain/verbatim.md
```

`find .brain -xtype l` returns **empty, exit 0**. `ls -la .brain/` shows all 19 entries as real files/dirs (`-rw-`/`drwx`), no `lrwx`. `.brain/ENTRYPOINT.md`, `.brain/SESSION_STATE.md`, `.brain/decisions/` untouched and intact.

## Counts

| Tree | Before | After |
|---|---|---|
| `docs/` | 442 | **37** |
| `.brain/` | 11 | **411** |

Reconciles exactly: 442 − 405 moved = 37; `.brain` = 6 pre-existing (ENTRYPOINT + 5 decisions) − 5 tracked symlinks + 405 = 411. `docs/` now contains only the 17 public module pages plus `usage/`(9) `reference/`(1) `schema/`(10) `skills/`(1). `docs/decisions/` survives as an **empty untracked directory** — git never tracked it; only the `docs/decisions.md` *file* was in scope.

## Path references fixed: **115**

- 39 in `.brain/` navigational files — `ENTRYPOINT.md` (5), `repo-status.md` (10), `what-has-been-done.md` (5), `verbatim-coverage.md` (19)
- 52 in `.brain/verbatim.md`, **line-bounded to the index region (1–66)**
- 23 in public `docs/` — `store.md`, `botmap.md`, `usage/integration.md`, `schema/capability-method-matrix.md`, `schema/residue-reconcile-verdict.md`, `schema/null-fk-inventory.md`
- 1 relative markdown link in `docs/usage/host-install.md:7` (`../verbatim/…` → verified target exists)

Paths only — no prose, reformatting, or reflowing. `ENTRYPOINT.md` diff is 5 insertions / 5 deletions, all path swaps.

## Residual: 192 files, 5860 lines — all deliberate

I stopped at the line-66 boundary in `verbatim.md` deliberately. The residual is the **raw archive** (the operator's historical words) and dated records. Rewriting paths inside a verbatim archive would corrupt the very fixed point the doctrine names, so those are left for your decision.

| Left alone | Why |
|---|---|
| `.brain/verbatim.md:84` (and ~2151 more) | past line 66 = quoted raw operator/agent text; editing alters recorded history |
| `.brain/verbatim/2026-10-05-notes.md` (1036 hits) | same — verbatim day snapshots are archival, not navigational |
| `.brain/verbatim-goals.md:11` (102 hits) | dated 2026-09-22 inspection-worktree report describing a past cycle |
| `.brain/verbatim-report.md:14` (16 hits) | the dated report deliverable itself |
| `.brain/evidence/2026-09-23-browser-e2e.md:3` (25 files) | dated evidence artifacts quoting their own contemporaneous paths |
| `.brain/agent-registry.md:82` (26 hits) | append-only run ledger; rewriting old rows would falsify the record |
| `.brain/decisions.md:1005` (3 hits) | quotes D-035's own text listing the old private paths — that decision *describes* the pre-move state |
| `docs/reference/telegram-passport-official.md:335` | inside a code fence quoting a source citation verbatim |
| `docs/schema/decomposition-footprint.md:5,331` | untracked, written by a **running sibling lane** (mtime 19:59) — editing it risks clobbering; flagging for you |
| `.brain/subagents/*`, `.brain/superpowers/*`, `.brain/test-reports/*` | session transcripts, dated plans, dated test reports |

Two things need your attention: **`.brain/agent-registry.md` is dirty (`RM`)** — a sibling lane appended2 rows during my run; I did not touch its content. And **`docs/schema/decomposition-footprint.md:5,331`** still links `../decisions.md`, now dangling — that file belongs to the active lane, not me.

Nothing staged, nothing committed, `bin/` and the protected files untouched.
