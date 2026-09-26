# Subagent report `ses_f36cd7f77ffejgI5cgm6iZ2pwZ`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f36d31835ffedi9dF4YG52QccI`
- title: Estimate agent token costs (@general subagent)
- started: 2026-09-22T12:58:45Z
- messages: 5
- tokens in/out/reasoning: 11885/1701/2341

---

**Recommended break-even: $815–$900/month per agent seat** (medium profile).

**Math:** 1M tok/session × $9.5/M blended × 3 sessions/day × 22 days = **$627/mo**; +30% buffer → **$627 × 1.30 = $815/mo** (or $627 ÷ 0.70 = **$896** if the buffer is a true margin — budget to ~$900).

**Range context:** light/cheap = ~$13/mo; heavy/frontier = ~$3,135/mo (up to $4,180 at 4 sessions/day) — profile and model tier dominate all other variables.

**Top cost lever: model tier.** Routing routine/tool-only steps to a cheap tier ($0.95/M vs $9.5/M blended) saves ~90% on the routed slice and 40–60% blended — the single largest delta (~10×). Best no-quality-loss lever is context caching (40–65%), since 60–80% of billed input is re-sent tool-result context; outputs stay expensive at ~4× inputs, so keep context cached and spend output only on new decisions.

Written to `.waves/w1/token-costs.md` (51 lines); status line appended.
