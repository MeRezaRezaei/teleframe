# Subagent report `ses_f6031e7d6ffeTjWetCjAbqOrOP`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f6114b979ffeCCjJ6TC8PVZi2f`
- title: Enumerate prime-shiraz subdomains (@general subagent)
- started: 2026-09-14T12:04:39Z
- messages: 25
- tokens in/out/reasoning: 203733/16116/0

---

Recon complete. Report written to `interview-prep/05-subdomains.md`.

**Final findings — prime-shiraz.com:**

- **Live subdomains (4):** `prime-shiraz.com` (React corporate SPA + `/panel` CMS), plus identical **Nex-AI** clones on `www`, `cdn`, `mail`
- **Historical (dead):** `old.prime-shiraz.com` — old WordPress site (Astra/Elementor/**WooCommerce**), now 000
- **~55 other subdomains tested** (api, admin, all product names) — none resolve
- **Company identified:** شرکت پردازش راز ایمن ارم (پـرایم PRIME) — founded 2018 at Shiraz University, registered 2022, incubated at Shiraz Univ. tech campus (پردیس نوآوری و فناوری، واحد ۲۰۹)

**Verdict:** The "10 software products, each with its own site/subdomain" claim is **not supported** — now or historically. All products are CMS entries within the single `/products` SPA; even the old site ran one WordPress install with a store. Wildcard TLS cert hides subdomains from CT logs.
