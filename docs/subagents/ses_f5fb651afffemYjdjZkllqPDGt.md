# Subagent report `ses_f5fb651afffemYjdjZkllqPDGt`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f6114b979ffeCCjJ6TC8PVZi2f`
- title: Check app stores and SUMS site (@general subagent)
- started: 2026-09-14T14:19:38Z
- messages: 62
- tokens in/out/reasoning: 347909/52738/0

---

Report written to `interview-prep/11-deployment-validation.md`. (The openapi.json LSP errors are pre-existing, unrelated.)

## Key findings

- **AccuPulse** — the *only* product with any real fingerprint: press-confirmed unveiling 1404/12/03 (3 sources: akhbarerasaneh.ir/26331, iribnews 5667429, ghatreh) by CEO Bahman Ahmadi at Shiraz Univ, plus a GitHub *fork* (`Alirezamn93/dicom-ecg-plot`) showing a PRIME dev working on ECG/DICOM tooling. No app, no product site, no demo.
- **Prime_Vote** — 0 apps in Café Bazaar API, Google Play, aggregators. Live Telegram usernames (`@PrimeVote_bot`, `@primevote_bot`, etc.) exist as bots, but username squats are unprovable as PRIME's without launching them.
- **نوبتدهی / ارجاعات ناباروری / پشتیبانی هوشمند** — zero traces anywhere.
- **SUMS & Shiraz Univ** — unreachable live (ArvanCloud JS challenge / conn refused); Wayback greps show **no PRIME mentions** at all; `it.shirazu.ac.ir` has 0 archived captures.
- **Bale**: all guessed channels 404 (don't exist). **Telegram**: `AccuPulse_bot`/`prime_shiraz` names are held by user accounts, not bots.
- **News (IRNA/ISNA/Fars)**: no PRIME articles; Mehr only echoed the search term in the title.

Method limits: no browser (can't pass ArvanCloud), SearXNG engines down all session. Full queries/results/evidence per channel are in the report.
