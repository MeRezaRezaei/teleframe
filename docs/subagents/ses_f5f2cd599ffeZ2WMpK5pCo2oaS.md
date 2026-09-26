# Subagent report `ses_f5f2cd599ffeZ2WMpK5pCo2oaS`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f6114b979ffeCCjJ6TC8PVZi2f`
- title: Text plagiarism + global ECG-AI originals (@general subagent)
- started: 2026-09-14T16:49:48Z
- messages: 25
- tokens in/out/reasoning: 86076/23119/0

---

Deliverable written to `interview-prep/18-text-provenance.md`. Summary:

**Task A — provenance:** Fetched verbatim abstracts for Hannun 2019, Ribeiro 2020 (corrected reader: year 2020, preprint 2019), PTB-XL 2020 via Semantic Scholar. Side-by-side map shows AccuPulse's four claim paragraphs track **Hannun 2019's headline** ("exceeded that of average cardiologists," F1 0.837 vs 0.780; 91,232 ECGs = "thousands"); Ribeiro 2020 ("2 million labeled exams", "outperform cardio residents") is the 12-lead blueprint; "hidden patterns" is a no-signal marketing idiom; "assistive, not primary" mirrors Hannun's own triage framing.

**Task B:** Built 14-repo catalog from GitHub API — `awni/ecg` (818★, GPL-3.0, official Hannun code) and `antonior92/automatic-ecg-diagnosis` (452★, MIT, official Ribeiro/CODE) lead; PRIME's fork `Alirezamn93/dicom-ecg-plot` (0★, MIT, fork of marcodebe/ 160★) is confirmed as the DICOM-render dependency.

**Task C:** Iranian mirror table (NBZ/NabzAva, Pouyandegan, Avecinna, PMcardio/PulseAI) — no Iranian product publishes the same claim block; copy reads like translated abstract boilerplate, not a validation report.

**Task D — verdict:** HIGH confidence that the claims text paraphrases **Hannun 2019** (via generic AI-ECG marketing language); MEDIUM-HIGH on feature ancestry. Key lever for the interview: AccuPulse markets the headline of a *single-lead* study with no dataset size, validation set, or PTB-XL benchmark published.

**Limitations:** grep.app is behind a Vercel bot-check (code-level phrase search unverified — rerun manually pre-interview); no standalone AHA AI-ECG scientific statement exists in Crossref/Europe PMC (nearest: AHA/ACCF/HRS 2001/2007–09 ECG standardization statements). Five derived interview angles are in the doc.

The pre-existing `api/openapi.json` LSP errors are unrelated (that file is HTML mislabeled as JSON).
