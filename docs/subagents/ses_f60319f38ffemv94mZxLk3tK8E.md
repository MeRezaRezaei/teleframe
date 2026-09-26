# Subagent report `ses_f60319f38ffemv94mZxLk3tK8E`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f6114b979ffeCCjJ6TC8PVZi2f`
- title: Search traces of product sites (@general subagent)
- started: 2026-09-14T12:04:57Z
- messages: 78
- tokens in/out/reasoning: 168783/48072/0

---

Report written to `interview-prep/06-product-site-traces.md`. (The `openapi.json` LSP errors are pre-existing, unrelated to my work.)

## 20-line summary

1. **No separate product sites exist publicly.** All 10 products are on one domain: `prime-shiraz.com/products/<2-digit-id>` (React SPA, HTTP 200 each).
2. **سامانه نوبتدهی هوشمند** — page `/products/19` + 2-page Persian PDF catalog. No own site/demo.
3. **سامانه مدیریت اعتبارات (SUMS)** — `/products/17` (featured). Built for SUMS; no public URL (SUMS-internal).
4. **AccuPulse** — `/products/18` (featured), Dec-2025 Shiraz Univ unveiling photos on server. `accupulse.com`/`accupulse.ir` are unrelated companies. Only engineering trace: team repo `dicom-ecg-plot`.
5. **سامانه پشتیبانی هوشمند** — `/products/20`. Nowhere else.
6. **PDASH** — `/products/21`. Name collisions only.
7. **دستیار هوشمند اینترنت و شبکه** — `/products/23`. Nowhere else.
8. **سامانه متمرکز اسناد پزشکی** — `/products/24`; **indirect trace:** SUMS `ictm.sums.ac.ir` hosts a "متمرکز پرونده بیماران برخط" system matching it (unverified, walled).
9. **سامانه محاسبات کارانه** — `/products/22`. Nowhere else.
10. **Prime_Vote** — `/products/25` (marked "در حال تکمیل") + English PDF broc‧ure pointing to `Prime-Shiraz.com/en`. Exhibited at Oman Future Tech Expo + Fars research week. No demo; HTX/Instagram "PrimeVote" are collisions.
11. **سامانه ارجاعات ناباروری (SUMS)** — `/products/16` (featured) + 8-page PDF. SUMS-internal, no public URL.
12. **Public API confirms all 10:** `GET prime-shiraz.com/api/v1/products/` — no URL/demo field exists in any record.
13. **3 PDF brochures hosted:** `prime-shiraz.com/static/catalogs/{8b1519bc…, ef68d341…, ed7aef0d…}.pdf` — all only reference `prime-shiraz.com` / `0937 065 3680`.
14. **`old.prime-shiraz.com`** — the only other site ever: dead WordPress, archived 2023-10 & 2024-02, capabilities-only (فینتک/هوشمصنوعی/بلاکچین…), no product pages archived.
15. **Subdomains: all NXDOMAIN** — `app/demo/accupulse/pdash/vote/primevote/support/login/…` don't resolve.
16. **cert-transparency:** only `prime-shiraz.com` + wildcard ever issued; zero certs for accupulse.ir/pdash.ir/primevote.ir.
17. **Wayback:** no captures of any product domain. **GitHub `prime-shiraz` org: 0 public repos.**
18. **SearXNG+engines:** every Persian/product-exact query returned **0 results**; ambiguous English terms only surface unrelated collisions.
19. **Robots.txt:** Cloudflare-managed, allows search, blocks ClaudeBot/GPTBot — no sitemap.
20. **Final:** treat "each product has its own site" as unverified; interview answers = product pages + PDFs + `old.prime-shiraz.com` + the `ictm.sums.ac.ir` lead, and note accupulse.ir/pdash.ir/primevote.ir were never registered/archived.
