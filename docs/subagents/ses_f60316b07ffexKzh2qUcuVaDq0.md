# Subagent report `ses_f60316b07ffexKzh2qUcuVaDq0`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f6114b979ffeCCjJ6TC8PVZi2f`
- title: Wayback + catalogs product URLs (@general subagent)
- started: 2026-09-14T12:05:11Z
- messages: 29
- tokens in/out/reasoning: 72682/16732/0

---

Report written to `07-wayback-catalogs.md`. Here's the summary:

**20-Line Summary:**

1. **Wayback CDX returned 52 unique URLs total** across both domains — overwhelmingly static assets (CSS, images, JS), not product pages.
2. **prime-shiraz.com:** Only the homepage was archived (March 2024 capture). Zero subpages (`/prime-evote/`, `/en/`, referral system, archiving) exist in Wayback.
3. **old.prime-shiraz.com:** Only the homepage archived (Oct 2023 + Feb 2024 redirects). Also never archived: `/en/main-page-english/`, `/contact-us/`, `/shop/`.
4. **Old site had a WooCommerce store** (`/shop/`, `/cart/`, `/checkout/`, `/my-account/`) — never archived; unclear what was sold.
5. **Old site listed 8 service-category pages** (Fintech, AI, Crypto, IoT, Smart City, etc.) — also never individually archived.
6. **New site has 4 product sub-pages** now live (`/prime-evote/`, referral system, archiving, medical docs) — all returning HTTP 200, but none in Wayback.
7. **Live site is now a React SPA** (no longer WordPress) — the Wayback snapshots (WP-based) don't reflect the current state at all.
8. **E-voting product** described as "درحال تکمیل" (in progress) on the homepage; catalog references only `Prime-Shiraz.com/en`.
9. **PDF Catalog 1 (نوبتدهی هوشمند):** Lists `prime-shiraz.com` + `info@prime-shiraz.com` + two phone numbers. No demo URL, no product portal.
10. **PDF Catalog 2 (Prime Vote):** English-only; lists only `Prime-Shiraz.com/en` as the domain — confirms e-vote was meant as a main-site sub-page, not a separate domain.
11. **PDF Catalog 3 (_infertility referrals_):** Lists `prime-shiraz.com` + `info@prime_shiraz.com` + `0937 065 3680`. No demo/portal URL.
12. **Cross-reference found zero external product-hosting domains** (no herokuapp, vercel, netlify, github.io, firebase, Azure anywhere).
13. **Only external domain of interest: `atlasrnd.group`** (Atlas R&D Group, linked from both old and new sites) — currently unreachable (DNS resolves but HTTP fails).
14. **`github.com/prime-shiraz`** is a GitHub user account with **zero public repos**; private forks may exist but aren't visible.
15. **DNS check:** Only `www.prime-shiraz.com` resolves as a subdomain. No `vote.`, `app.`, `demo.`, `panel.`, or `nubat.` subdomains found.
16. **External links across both sites are limited to:** social profiles (Instagram, Twitter, LinkedIn, YouTube, Aparat, Telegram), university profiles (Shirazu, SUMS), team LinkedIn pages, and ResearchGate.
17. **Team member profiles found:** Bahman Ahmadi (uni + LinkedIn + ResearchGate + Aparat), Arian Pendkhahi (t.me/ArianPH, Atlas R&D), Alireza Mousavi-Nejad (LinkedIn + Twitter), Mohammad Zare (LinkedIn).
18. **The smart-appointment system** (نوبتدهی هوشمند) is described as a chatbot widget embeddable in client websites — not a standalone hosted app.
19. **Product naming on the live homepage:** electronic-referral (biomedical), prime archiving, medical document system, prime secure e-vote (under construction).
20. **Verdict: No per-product websites exist or have ever been publicly traceable** — all products live as sub-pages of prime-shiraz.com; the most likely candidate for a former external host is `atlasrnd.group` (now dead).
