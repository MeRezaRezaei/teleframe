# Subagent report `ses_f32c841c3ffeu13t04eGBnMGWo`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3d2341a4ffed4K5LS3DRIShR9`
- title: GOAL 18 chunking probe (@general subagent)
- started: 2026-09-23T07:42:57Z
- messages: 151
- tokens in/out/reasoning: 688851/76877/1716

---

**GOAL 18 probe complete — MIXED verdict (mechanism proved; not production-ready).**

**Kernel result (30 anchors on the 6 affected statutes):**

| metric | BEFORE (live) | AFTER (probe) |
|---|---|---|
| top-1 | 20/30 (66.7%) | **26/30 (86.7%)** |
| top-5 | 29/30 (96.7%) | 28/30 (93.3%) |

- **Top-1 gate MET:** 8 fixes vs the 9 prior misses — incl. the sole top-5 fail (`بیع از روی نمونه`→مدنی). Fixed: ترکه، دفتر روزنامه، کارفرما، تأمین اجتماعی، ۳ penal. Statute-aware chunking is a real relevance lever.
- **Top-5 gate NOT met (93.3%):** 2 regressions (`وقف`، `شرط صفت`) — root-caused: short-query embedding misaligns with `ماده N؛`-prefixed chunks, amplified by pooling `min_score=0.0`; raw probe retrieval for `وقف` is fine (merged ماده 56 chunk hits 0.62).

**Ship state:** chunking config-gate + splitter + 5 unit tests land in the tree (default `plain` = byte-identical). 5,551 re-chunked, embedded (66 min, batch 24, single job, ONE sidecar). Probe collection deleted; live parity re-verified 29,808/29,808/7,081/29,808/7,081; no processes left. Doc: `docs/dev/relevance-eval.md` §GOAL 18. Full suite 222 (220 pass, 2 skip, 0 fail), pint + phpstan green.

**Full-corpus job NOT started** (per probe rules). Next, GOAL 19 plan: refine pooling floor and/or prefix for short civil fragments, re-probe kernel, then decide corpus re-chunk. No commit (not requested; `docs/verbatim-goals.md` user content left intact).
