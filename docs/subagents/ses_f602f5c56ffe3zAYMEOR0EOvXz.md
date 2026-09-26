# Subagent report `ses_f602f5c56ffe3zAYMEOR0EOvXz`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f64470526ffe6Uvs6egkdQtsPG`
- title: Business: marketplace + listings (@general subagent)
- started: 2026-09-14T12:07:25Z
- messages: 5
- tokens in/out/reasoning: 83094/8025/0

---

Report written to `docs/BUSINESS-DOMAIN-REPORT.md`. Here's what it covers:

**8 sections, ~450 lines of structured business documentation:**

1. **What is pubg-sell.ir** — Persian game-account marketplace, dual domain (IR/international), core product surfaces
2. **Listing types** — 6 game categories, sell vs buy, VIP gate (20M Toman), legacy "clash" naming explained
3. **Listing lifecycle** — Full state machine diagram: Pending→Active→Sold + Banned, every trigger and transition documented
4. **Fulfillment** — Purchase flow, credential handoff, seller payout (manual, 7% default fee), HMAC integrity
5. **Pricing model** — 13% commission, Presoff 7-tier ladder, exchange rate (60K Toman/USD), UC pricing (2× daily limit), AI PriceBook (GLM-5.3-flash), sell fee (2K Toman)
6. **Storefront** — 8 page types, bilingual FA/EN, regions, sort/filter, no game-account scraper exists (only a kindergarten directory scraper for a side business)
7. **Telegram integration** — 6 channels + 2 Eitaa, auto-posting flow, caption format, edit-on-sell, delete-on-delete, promotion limits
8. **Key business rules** — Image requirements (1 min, 4 max), IP blocking (5 attempts → 24h block), KYC (national code + card), custom requests (500K deposit, 7-day deadline), BNPL gateways, wallet system

Plus an **appendix** with all key configuration values and their defaults.
