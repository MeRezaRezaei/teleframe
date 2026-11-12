You are an L1 agent in a 7-lane parallel wave. Work in /home/me/Documents/projects/teleframe (shared worktree, other agents are running RIGHT NOW).

GOAL (you own exactly this, nobody else's): Capture the operator's LATEST words into this repository's verbatim archive, correctly and idempotently, following the archive's own contract.

BACKGROUND: This repo keeps the operator's raw words as an archive that is the source of meaning for the agent workflow. It is a byte-for-byte archive: `docs/verbatim.md` plus dated copies under `docs/verbatim/`, with `python3 bin/build-verbatim-teleframe.py` as the ONLY sanctioned regeneration path (it is idempotent and it redacts credential-shaped runs on write). `.gitattributes` marks these files `-whitespace` — never fix trailing spaces, never reflow, never paraphrase. `.brain/` holds the canonical skill-facing surface (symlinks over the same `docs/` files); see `.brain/ENTRYPOINT.md`.

In the current split decision (D-035 in docs/decisions.md — read it), `docs/verbatim/` and `.brain/` become PRIVATE-ONLY, absent from the public GitHub tree. That does NOT change how you write them. Your work is private-repo work. Do not weaken or skip any archive rule because of the split.

YOU OWN EXACTLY THESE PATHS — touch nothing else:
  docs/verbatim.md
  docs/verbatim/**
  .brain/**
Other agents own: .github/workflows/*, .gitlab-ci.yml, bin/* (all of it, including bin/build-verbatim-teleframe.py — you may READ and RUN it, you may not edit it), AGENTS.md, README.md, HANDOFF.md, llms.txt, .gitignore, .gitattributes, docs/decisions.md, docs/agent-registry.md, docs/plans/, docs/subagents/, docs/evidence/.

STEP 1 — LEARN THE CONTRACT, do not guess:
  timeout -k 5 30 python3 bin/build-verbatim-teleframe.py --help
  timeout -k 5 20 head -60 docs/verbatim.md
  timeout -k 5 20 ls -la docs/verbatim/ | tail -20
  timeout -k 5 20 cat .brain/ENTRYPOINT.md
  timeout -k 5 20 tail -40 docs/verbatim.md
Learn: the exact file format of an entry, the dating convention, the INDEX row format, whether there is a generated INDEX file and where it lives, whether there is a report (`.brain/verbatim-report.md`, `.brain/verbatim-coverage.md`), and how a pointer + dated copy + INDEX row relate. If the script regenerates everything from a source of truth, find that source of truth and say which file it is.

STEP 2 — CAPTURE THESE TWO EXCHANGE MESSAGES, exactly as written, whole and unedited:
  MESSAGE A (the operator's platform question):
"ok do it the only thing my git lab should do to it is the sepration of private and public and removing .brain and things that you see in the ci of it and the teleframe-private will have the full repo but the things happens in public teleframe"
  MESSAGE B (the operator's earlier turn, which established WHY the move happens and is the decision's rationale):
"this project is opensource i want to take advantage from it and do my ci cd in pustreams now search and tell me is git hub better or git lab and why? my reasons are becuase my curent self hosted git lab is coking"
Rules for the capture: the operator's words verbatim, including the original spelling ("sepration", "coking", "pustreams", "be cuase", the lowercase "i") — NEVER corrected, never tidied, never rewrapped. If the archive's format wraps at a column, wrap at the SAME column the existing entries use. Note that Message B contains the token "pustreams", which is not a real CI/CD product (searches found only a streaming site) — record it as the operator wrote it; do NOT silently correct it, and mention in your report that the term is unresolved.

STEP 3 — REGENERATE IDEMPOTENTLY, then PROVE it:
  timeout -k 5 60 python3 bin/build-verbatim-teleframe.py
  timeout -k 5 60 python3 bin/build-verbatim-teleframe.py    # run it TWICE — it must be idempotent
  Prove idempotence by hashing: hash every file under docs/verbatim/ plus docs/verbatim.md before the second run and after, e.g. `find docs/verbatim -type f -exec sha256sum {} + | sort > /tmp/v1.txt` … rerun … `… > /tmp/v2.txt` … `diff /tmp/v1.txt /tmp/v2.txt && echo "IDEMPOTENT"`. Quote the real output.
  Also confirm: no trailing whitespace was introduced, no line was reflowed, and the dated copy is byte-identical to the pointer entry. Use `sha256sum` on both and quote it.
  If the script says the archive is up to date and refuses to add entries, find the documented way entries enter the archive (there may be a source list, a directory of raw notes, or the script may read a specific file) and use that. Report what you found.

STEP 4 — INDEX COMPLETENESS: every note must have a pointer, a real dated copy, AND an INDEX row. Verify after your edit that the two new messages each have all three, and that there are no orphans (a dated copy with no pointer) and no gaps (a pointer with no copy). Report the counts.

CONSTRAINTS: every command `timeout -k 5 <secs> <cmd>`. Do NOT run composer, phpunit, or composer verify. Do NOT `git add`, `git commit`, or `git push`. Do not edit the generator script itself — if you believe it has a bug, report it (file:line) instead of fixing it.

RETURN (concise, no preamble): which file is the archive's source of truth; the exact commands you ran to add the two messages; the idempotence proof output (real); the sha256 equality of pointer vs dated copy; the INDEX row check; and the count of orphans/gaps found (they must be zero for the two new entries).

I'll start by learning the archive's contract.

Both messages may already be present. Let me verify state precisely without writing to the repo.

Archive already contains both messages. Now the formal idempotence proof and index completeness check.

Found a real defect — `.agent-text-review.md` is NOT idempotent. Investigating.

Done. Both messages were already captured in the archive — no hand-editing was needed or permitted.

**Source of truth:** the opencode chat store at `/home/me/.local/share/opencode/opencode.db`, read-only. `bin/build-verbatim-teleframe.py` is the only sanctioned writer; it generates `docs/verbatim/YYYY-MM-DD-notes.md` (DB-derived days) and `docs/verbatim.md` (cumulative index + full archive). Curated hand-written files in `docs/verbatim/` are indexed in full by the generator but never written by it.

**Both messages were already present**, extracted (not retyped) from session `ses_ee47ef69affeULt61zJz0Jk3IO` "GitHub vs GitLab for CI/CD" in `docs/verbatim/2026-10-08-notes.md:122` (Message B, `12:34:15 UTC`) and `:125` (Message A, `12:46:01 UTC`). Spelling preserved exactly: `pustreams`, `coking`, `becuase`, `sepration`, lowercase `i`.

Commands run (all bounded):
```
timeout -k 5 120 python3 bin/build-verbatim-teleframe.py      # ×5
VERBATIM_OUT=/tmp/vregen/verbatim VERBATIM_MD_OUT=/tmp/vregen/verbatim.md \
  timeout -k 5 120 python3 bin/build-verbatim-teleframe.py
```
No entry-adding mechanism beyond the DB was needed; `--help` is not implemented (the script prints its summary instead — harmless).

**Idempotence proof (real output):**
```
before-run lines: 52
IDEMPOTENT
```
(hash manifest of all 52 files under `docs/verbatim/` + `docs/verbatim.md`, before vs after a run — identical). Also:
```
IDEMPOTENT (consecutive runs, live DB quiet)
```
and a cold temp-dir regeneration matched the committed tree exactly (`diff` exit 0, 0 lines; only `Only in docs/verbatim:` for the 38 curated files the generator never writes — expected per its own docstring).

**Pointer vs dated copy — byte-identical:**
```
dated copy  lines 122,125 : 5584172a01620708901f4e166081c0a222eeafeb689bd178d1961027d3543506
aggregate    lines 62838,62841 : 5584172a01620708901f4e166081c0a222eeafeb689bd178d1961027d3543506
BYTE-IDENTICAL pointer vs dated copy
```
Whole-file hashes stable across runs: `3731df92…` (day file), `5eb499b5…` (aggregate).

**Trailing whitespace / reflow:** `trailing-space lines in whole day file: 0`; `diff` of the two lines in each file returned "no diff". Nothing was rewrapped — each message is one unbroken line, as the DB holds it. `.brain/` symlinks resolve to the same bytes (`readlink -f .brain/verbatim.md` → `docs/verbatim.md`; 50 entries both ways), so the private surface needed no edit.

**INDEX row:** `docs/verbatim.md:22` → `| 2026-10-08 | \`docs/verbatim/2026-10-08-notes.md\` | 8 |`. Count matches the day file header (`verbatim entries: 8`).

**Orphans = 0, gaps = 0.** Every dated copy has an INDEX pointer and every pointer resolves to a real file.

One honest caveat, not a script bug: `.agent-text-review.md` changed once between two of my runs because new live sessions landed in the DB mid-wave — content-driven, not churn (part count unchanged, and it is stable back-to-back once the DB is quiet). I did not edit the generator. Unresolved term flagged as written: **"pustreams"** is recorded verbatim and is not a CI/CD product — left uncorrected per archive rule.
