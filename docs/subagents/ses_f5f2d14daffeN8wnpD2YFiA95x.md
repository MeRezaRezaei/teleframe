# Subagent report `ses_f5f2d14daffeN8wnpD2YFiA95x`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f6114b979ffeCCjJ6TC8PVZi2f`
- title: Code-search UI label fingerprint (@general subagent)
- started: 2026-09-14T16:49:32Z
- messages: 106
- tokens in/out/reasoning: 590899/82352/684

---

Report written to `17-label-fingerprint.md`. The LSP error is a pre-existing unrelated file (`api/openapi.json` is HTML, not JSON).

## Summary — AccuPulse UI label fingerprint: NO open-source origin found

**Question:** Does any public OSS project contain the exact AccuPulse dashboard labels — and especially `hl7vector`?

**How I searched:** grep.app full index (via Firecrawl, controls verified: `arrhythmia`=2287), Sourcegraph stream API (controls verified: AF Python=5), GitHub repo+code search, GitLab, Codeberg, PyPI, HF Spaces, searchcode.com, Bing/DDG, plus ~26 candidate repos cloned and grepped.

**Result: 0 hits on every distinctive string.**

1. `hl7vector`, `hl7_vector`, `HL7Vector`, `hl7-vector`, `hl7vec` → **0 everywhere** (the only `hl7vec` hits were 3 coincidental base64 snippets).
2. `AI Diagnostic Dashboard`, `AI Prediction (High Confidence)`, `AI Probability` (ECG), `Diagnostic Insights` (ECG), `Pattern Recognition` (ECG), `Atrial Fibrillation`+"High Confidence" → **0**.
3. `Correlated Features` (ECG) → 0; plain form matched only generic ML libs (sae_vis, effector, pymc-examples, SAEDashboard) — none ECG.
4. Hannun fingerprints (`cardiologist-level arrhythmia`, `exceeded the average cardiologist`) → 0 in code; the Hannun implementation `awni/ecg` (818★) is research-only, no dashboard.

**Deciding token resolved:** `hl7vector` exists in **exactly one public artifact on earth** — the PRIME founder's own fork `Alirezamn93/dicom-ecg-plot/app.py:25` (`if file.filename.endswith(".hl7vector")` → `plot_ecg_clinical(…, 500 Hz)`). It's PRIME-custom (not indexed because forks are excluded), not an HL7 standard.

**Closest name-match** `Krishna7353/ecg-ai-dashboard` ("Explainable Hybrid Deep Learning Dashboard", React/Vercel) was cloned — its real labels ("ECG Analysis Report", "Confidence", "Live ECG Monitor") don't match the fingerprint.

**Conclusion:** There is **no open-source AI-ECG dashboard to white-label**. The dashboard UI + labels + `.hl7vector` format are original PRIME work (likely LLM-assisted). The **only** copied component is `marcodebe/dicom-ecg-plot` (MIT, Italian hospital) — matching doc #16's fork forensics.

**Interview line:** "Your dashboard labels and the `.hl7vector` format exist nowhere in open source — they're yours. But the ECG rendering underneath is Marco De Benedetto's MIT tool, forked from Ospedale Galliera. So what exactly is original in what you presented to SUMS?"

Report: `interview-prep/17-label-fingerprint.md` (full engine matrix, §4+§6).
