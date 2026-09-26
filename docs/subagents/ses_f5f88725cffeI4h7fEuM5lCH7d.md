# Subagent report `ses_f5f88725cffeI4h7fEuM5lCH7d`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f6114b979ffeCCjJ6TC8PVZi2f`
- title: Research ECG-AI landscape evidence (@general subagent)
- started: 2026-09-14T15:09:44Z
- messages: 25
- tokens in/out/reasoning: 175849/27889/795

---

Written to `/home/me/Documents/projects/ahmadi/prime-shiraz-site/interview-prep/14-accupulse-landscape.md`.

## 25-Line Summary

```
ACCUPLUME LANDSCAPE — 2026-09-14
═══════════════════════════════════════════════════════════════

IRANIAN COMPARABLES (3-5 named products):
1. NBZ Tech / نبض هوشمند سلامت — Mobile 6-lead ECG (NH1) + Nabz Ava app
   nabzgroup.com · AI arrhythmia detection, PDF export, 30s recording
2. Pouyandegan-e Rah-e Sa'adat — Continuous vital signs monitoring (ECG+multi-param)
   ana.ir/en/news/7105 · MD: Yaqoubzadeh · exports to EU/Asia/Africa
3. Avecinna (اوسینا) — Traditional ECG hardware, stress test, Holter
   avecinna.com · No AI layer; potential hardware platform for AccuPulse
4. PMcardio (Slovak, available in Iran) — AI ECG interpretation app, 37+ conditions
   play.google.com · Direct competitor to consumer AI ECG market
5. Modarres Univ. heart-sound AI — CNN+wavelet classifier (99.2% accuracy)
   Heart sound (not ECG); shows Iranian cardiac ML capability

SCIENTIFIC BASELINE:
6. PTB-XL: 21,801 12-lead ECGs, 71 labels, 1282 citations — gold standard
   doi.org/10.1038/s41597-020-0495-6 · Wagner et al. 2020
7. MIT-BIH (109K beats), Chapman-Shaozhou (45K records), MIMIC-IV ECG (2.3M)
8. Industry standard: 10-12 arrhythmia classes + ischemia + ST-elevation

SHIRAZ ECG PAPERS (OpenAlex):
9. "AFib Detection with NAS+GAN" — Shiraz MedSci, 2023, doi:10.21203/rs.3.rs-2485416/v1
10. "AI in Early Detection of Ischemic Heart Disease" — 2026, doi:10.1097/ms9.0000000000004812
11. "AI in Cardiac Imaging Review" — 2024, doi:10.3390/jimaging10080193 (20 cites)

VIDEO/DEMO:
12. NO public video exists — Aparat (422), YouTube (0 videos), Telegram (unsearchable)
13. PRIME YouTube: 2 subs, 0 uploads · Aparat: @prime_shiraz1 (hidden)
14. Ceremony photos only: IRIB 55675891_201.jpg · No broadcast recorded

ACCUPLUME FEATURE MATRIX:
15. ✅ 12-lead DICOM input (dicom-ecg-plot repo confirms)
16. ✅ Arrhythmia + ischemia + early MI classification (PRIME catalog)
17. ✅ PDF report output (dicom-ecg-plot → PDF/PNG/JPG)
18. ✅ Go/PyTorch/PostgreSQL backend (Mousavi Nezhad CV)
19. ✅ React dashboard, Persian RTL UI
20. ⚠️ HIS/PACS integration likely (SUMS partnership + PDASH precedent)
21. ❓ Dataset size unknown ("thousands of labeled ECGs" = likely 5K-50K)
22. ❓ Model architecture unknown (PyTorch confirmed; CNN/ResNet/Transformer?)
23. ❓ Sensitivity/specificity not published
24. ❓ Regulatory status unknown (IMOIR certification not mentioned)

POSITION:
25. AccuPulse = hospital-grade AI-ECG (like PulseAI/Cardiologs) for Iranian market
    NBZ = consumer wearable · Pouyandegan = monitoring · Avecinna = hardware
    Closest Iranian peers: NBZ (different tier), PMcardio (foreign competitor)
    Key gap: no public demo, no published metrics, no video, no published paper
```
