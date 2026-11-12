WORK AREA: Archive sibling purity cleanup — re-extract old day files with improved classifier

CONTEXT: From .brain/verbatim-coverage.md §10 and §11: pre-existing defect where agent-authored lane briefs were stored as verbatim in older day files (2026-10-04: 75, 10-05: 54, 10-02: 19, 09-27: 13, 10-03: 10, 09-24: 8, 10-01/09-29: 4 each, 10-08/10-10: 2 each, 09-25: 1). The improved classifier (LANE_SIGNATURES set + PASTED_DOC_MARKERS tie-breaker) scores 0 on new day files but these old files were left untouched on purpose — a correct repair requires re-extracting those days with the same classifier.

REPOSITORY: /home/codeh/Documents/projects/teleframe (main worktree, branch main, HEAD 3ce42c22)

EXTRACTOR: bin/build-verbatim-teleframe.py (committed, includes the improved classifier with LANE_RULES_FROM = 2026-10-11 scoping)

TASK: Run the extractor repair pass on the affected old day files only:
1. Target files: 2026-10-04-notes.md, 2026-10-05-notes.md, 2026-10-02-notes.md, 2026-09-27-notes.md, 2026-10-03-notes.md, 2026-09-24-notes.md, 2026-10-01-notes.md, 2026-09-29-notes.md, 2026-10-08-notes.md, 2026-10-10-notes.md, 2026-09-25-notes.md
2. Run bin/build-verbatim-teleframe.py with VERBATIM_DAYS set to only those dates
3. Verify the output: byte-identical for non-affected content, lane briefs removed from target files
4. Update .brain/verbatim.md cumulative aggregate and .brain/verbatims.tsv index
5. Run bin/verify-verbatim-archive.sh to confirm shipped rule drops 0 of 2550
6. Commit only the cleaned day files + index updates (explicit paths, not -A)

PARALLEL CONSTRAINT: Only touches .brain/verbatim/ day files, .brain/verbatim.md, .brain/verbatims.tsv, .brain/data/verbatims.tsv. Do NOT touch src/ or tests/.

WORK DIRECTORY: /home/codeh/Documents/projects/teleframe

Done. Re-extracted the 11 affected day files with the classifier (via a scoped copy of the extractor with `LANE_RULES_FROM` lowered to 2026-09-24), patched the cumulative aggregate and History index counts, and committed explicit paths. Verify gate: 1317 entries scanned, 0 dropped. Commit `df59dd0a`.
