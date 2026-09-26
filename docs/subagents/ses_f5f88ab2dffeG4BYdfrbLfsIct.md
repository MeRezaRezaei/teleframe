# Subagent report `ses_f5f88ab2dffeG4BYdfrbLfsIct`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f6114b979ffeCCjJ6TC8PVZi2f`
- title: Hunt AccuPulse technical fingerprints (@general subagent)
- started: 2026-09-14T15:09:30Z
- messages: 57
- tokens in/out/reasoning: 42918/22460/0

---

Report written: `prime-shiraz-site/interview-prep/13-accupulse-fingerprint.md`.

## 20-line summary

1. **SMOKING GUN** — Founder Alireza Mousavi Nezhad's own GitHub Pages résumé lists: "Developed an intelligent ECG system for Shiraz University of Medical Sciences… Technologies: Go, PostgreSQL, Python, AI/ML models" (Dec 2024–Mar 2025).
2. Toolchain corroborated: Go+PostgreSQL REST APIs (JWT, SSO), Python FastAPI + SQLAlchemy + Alembic + APScheduler, React frontend — all in his Prime employment history.
3. `Alirezamn93/dicom-ecg-plot` = PRIME dev's fork of `marcodebe/dicom-ecg-plot` (1 of 74 forks), created 2025-06-07, single squashed commit clocked **+0330 Iran time**, `alirezamn93@gmail.com`.
4. Fork adds a FastAPI `POST /api/image` endpoint (port **4430**), `.hl7vector` ingestion, and a 12-lead `sampling_rate=500` plotter (`plot_ecg_clinical`) — red grid, 300 DPI.
5. DICOM stack: pydicom, numpy, scipy (40 Hz butterworth), matplotlib, requests. **No IP/hostname/TLS leaks** — config is placeholder defaults.
6. `matin1383-1` = 404. `pedramkhademi619` = 19 toy/course repos, no ECG/SUMS.
7. GitHub repo search "accupulse" → 4 hits, all unrelated companies. **Code search → 401** (auth required).
8. **Photos (in `/tmp/opencode/accupulse/`, model can't view images — classified by EXIF/color/OCR):**
   - `product18_0a04e338.jpeg` = **ONLY UI screenshot** — OCR: "AccuPulse AI", "AI Analysis", "AI Prediction (High Confidence)", "Pattern Recognition", dark-navy/teal dashboard.
   - `d515c046-*.jpeg` = scanned paper doc, OCR footer repeatedly "www.shirazu.ac.ir" → SUMS letter/MOU.
   - `39b2a848` + `eb4c348a` = Canon EOS 6D ceremony photos, EXIF **2025:12:24 20:48**.
   - `41c3dd5e` + `68bbcf80` = recompressed ceremony photos (FFmpeg). `561786ea` = teal event banner/poster.
9. Event-17 = AccuPulse unveiling (2025-12-24); product-18 "AccuPulse" is `featured`, category AI, labels ECG/digital-health; marketing copy claims deep-learning detection of arrhythmia/ischemia/MI.
10. Server: fully Cloudflare (no origin IP leaks), Ray `-PRG`, Let's Encrypt cert (SAN `*.prime-shiraz.com`).
11. No FastAPI `/docs`, `/redoc`, `openapi.json` exposed — all return the React SPA index.html (`/docs`/`redoc`/`health` 200 = SPA fallback, `content-type: text/html`).
12. Live API: `/api/v1/products`, `/events` (+`/17`); auth routes exist but 405; `/health` absent.
13. Frontend = React/Vite RTL; admin routes `/panel/login|products|events|users`; Bearer token in `localStorage["prime_admin_token"]`.
14. Wayback: zero `ecg`/`accupulse` snapshots on prime-shiraz.com; `accupulse.com` = unrelated 2001–2016 company; `accupulse.ir` = nothing.
15. Old prime-shiraz.com was WordPress (Astra/codevz); modern site is the React SPA.

Caveat: no public AccuPulse source repo exists (fork is the only artifact), and "PyTorch" is implied (CV says "AI/ML models") — not named publicly. Files ready for your review.
