# Subagent report `ses_f5fb6a81dffeAqksgdHfx1bg4w`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f6114b979ffeCCjJ6TC8PVZi2f`
- title: Check Iranian official registries (@general subagent)
- started: 2026-09-14T14:19:16Z
- messages: 51
- tokens in/out/reasoning: 161139/39162/0

---

Report written to `interview-prep/10-registry-validation.md`. Summary:

1. **No — the company is NOT verifiable in any official Iranian registry from this network.**
2. **Root cause:** all Iranian state-registry IPs are geo-blocked (TCP timeouts). `daneshbonyan.isti.ir` (194.225.136.49), `api.daneshbonyan.ir` (194.225.136.39), `www.rrk.ir` (46.209.19.211) → timeout. `jroum.ir`, `sabt.gov.ir` → DNS fail. `shirazu.ac.ir`, `fstp.ir`, ISTI subdomains → timeout.
3. **دانشبنیان official list (دبیرخانه):** BLOCKED. Reverse-engineered the live endpoint `POST api.daneshbonyan.ir/kb-co-pub-info/list?page=N&pageSize=25` (via `pub.daneshbonyan.ir/assets/settings.json` + GitHub crawler `yousefr84/crowl`) but cannot execute it from here → status **cannot be confirmed or denied**.
4. **شناسه ملی / شماره ثبت:** **NOT FOUND** — all 9 reachable-third-party mirrors (iranianpedia, bchcode, gooyasabt, shesab, sabtiran, siamc, eghlime, etebasi, sabtfile) are also geo-blocked.
5. **Only reachable directory — کتاب اول / avval.ir:** search "پردازش راز ایمن ارم" → **NO company card**; only a fuzzy match to unrelated "مهندسی کیمیا پردازش شهر راز". Mild negative signal, high confidence.
6. **Balad (maps):** no POI; address is self-reported only.
7. **What IS confirmed (non-registry):** company exists and operates — live site, products, clients (Iranian University of Medical Sciences), and **state media**.
8. **IRIB News (iribnews.ir/5667429):** «دکتر بهمن احمدی (مدیرعامل پردازش راز ایمن ارم)» listed among مدیرعاملان شرکتهای دانشبنیان honored at 1404/10/03 ceremony at Shiraz University (attended by VP). Ghatreh + Akhbar Ersaneh corroborate.
9. This proves a real company + real CEO, but is **event/ceremony evidence, not registry certification**.
10. **Search engines:** Bing (fa) returns **zero** hits for any quoted name variant (dictionary fallback only); SearXNG exact-phrase finds only prime-shiraz.com pages + the media article. No indexed listing anywhere.
11. Company's own site shows **no شناسه ملی / شماره ثبت / گواهی number** on homepage, about page, API payload, or old-site snapshot.
12. **Bottom line:** existence: corroborated yes; registration + دانشبنیان status: **unverified, not disproven** — a hard geo-block, plus mild negative signals (no avval.ir card, zero web listings).
13. **Action to close it:** run the daneshbonyan list API + rrk.ir query from an **Iranian IP/VPN**, or request شناسه ملی + شماره گواهی دانشبنیان directly from the company and match them.
14. All sources, IPs, and query log are recorded in the report with confidence levels per source.
15. I also updated Nowledge Mem with the outcome so future sessions don't redo the blocked attempts.
