# Subagent report `ses_f32d0c1ccffeegqtKBnwIOZzbm`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3d2341a4ffed4K5LS3DRIShR9`
- title: Extract next goal from verbatim (@general subagent)
- started: 2026-09-23T07:33:40Z
- messages: 8
- tokens in/out/reasoning: 79704/5452/0

---

GOAL 18 — Statute-aware chunking probe (hermetic, before any corpus job)

**Objective:** Prove or falsify the only remaining documented lever (verbatim #3 "proven end-to-end"; GOAL 17's residual = 1 chunking-ceiling top-5 fail + 9 top-1 misses). Add a config-gated statute-aware strategy to `PersianPhraseSplitter` (article/section identity prefix + short-phrase merge so statute identity recurs), re-chunk ONLY the ~6 kernel statutes (civil-code, civil-procedure, commercial-code, labor, penal-code, penal-code-1392) — reconstituted from truth chunk rows, no source re-fetch, zero writes to truth or live stores — into ONE throwaway 1024-d collection.

**Measurable success:** kernel-run on the affected anchors fixes ≥5/9 prior top-1 misses and holds top-5 ≥95% (thresholds never weakened); parity 29,808/7,081 unchanged. If genuinely falsified, record the new surface and stop — no full-corpus job.

**Why now:** all ranking levers disproven/exhausted; the probe is small, eval-gated, and avoids burning multi-hours re-embedding on a disproven strategy.

**Red line:** single running bf16 :8082 stream, OMP/EMBEDDER_THREADS≤4, one PHP worker, ~8k bounded writes to a throwaway collection, `uptime` check before/during. Full-corpus re-chunk (GOAL 19, GOAL 8 discipline) opens only if this proves the lever.
