# Subagent report `ses_f22d323c7ffeSOqaU9zqtsQzoF`

- agent: `general`
- model: `{"id":"oc/space-bunny-free","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f290a62f0ffeczQswq0mHB8HfO`
- title: Extract next goal A (@general subagent)
- started: 2026-09-26T10:04:59Z
- messages: 30
- tokens in/out/reasoning: 112549/3351/7755

---

**Goal 114 — run the harvest extraction pass the operator's own verbatim defined: produce the stored, sanitized, time-sorted raw index of the operator's unarchived high-level prompts, and archive the ones that qualify.**

**Verbatim evidence** (note 78, `docs/verbatim/2026-09-26-harvest-26-in-fact-verbatim-is-high.md`, the newest verbatim in the archive):
> "in fact verbatim is high level abestract prompt i gave my agent and it is extractable using query to datbase of codeg or opencode and then its just a matter of agent work to spot and extarct and store a extracted raw index for later new extractions and then comes sanitization and each of them shold be sorted by time and gets alnog the rest of work for extracting mission goals etc"

The same gap is the operator's standing complaint: "you seem to not extract index all verbtaims" (24th verbatim) and "read my recent verbatims and validate if all i asked is implemented" (asked three times).

**Why it is not done:** mission 110 found **190 genuine operator prompts** in the session store (of which 78 are archived) and explicitly recorded "NOT APPLIED, deliberately". Mission 112 then removed the DB access and shipped only the plumbing (`--print-query` / `--store` / `--check`) plus `docs/session-db-schema.md`. No ledger row covers the pass itself: the report still names it the open PITA ("190 found, deliberately not applied … which turns are verbatim-worthy is your call, not a length rule") — but this verbatim *is* the operator answering that question (an abstract prompt he gave an agent; the **agent** spots and extracts), so the blocker is stale, not real. Repo check: no candidates/pending table or raw-index file exists (`data/` has no such TSV; `rg 'raw index' docs/ data/` only hits the verbatim copies and intent rows).

**Acceptance check:**
```bash
# 1. the extracted raw index exists, sanitized, one row per judged prompt, time-ascending
test -f docs/verbatim-candidates.md && \
  awk -F'|' 'NR>2 && NF>4 {print $2}' docs/verbatim-candidates.md | sort -c
# every "archived" verdict resolves via the per-prompt gate
python3 scripts/harvest-verbatims.py --check "<each archived prompt>"   # exit 0
# the archive grew and the index regenerated; M4/M6 stay green, suite GREEN
python3 scripts/brain-query.py index && python3 scripts/brain-query.py verify && bash scripts/smoke.sh
# the operator-facing report no longer under-reports the archive (today: "41/41 verbatims" vs 78 notes)
grep -c '^- \[x\] #' docs/verbatim-report.md docs/goals-one-line.md   # both == note count
```

Runners-up, in order, if 114 is refused as the operator's call: (a) 5 committed missions (78 brief-shape gate, 104 split publisher, 111 harvester `-last` fix, + 86/95) have **no ledger/one-line/report row** — the ledger reads "108/108" while ids run to 113, and no gate can see a hole; (b) the last note's intent extraction is polluted by the generated INDEX (note 78 has 19 intent rows vs note 77's 1 — 18 are index-table text mined as operator words).
