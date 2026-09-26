# Subagent report `ses_f2d1cf70dffeo2227Cn7DCTzeb`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f2d23eb8fffe1y6xcjzk0qMCN9`
- title: Verify ZaiClient ruling evidence (@general subagent)
- started: 2026-09-24T10:08:09Z
- messages: 10
- tokens in/out/reasoning: 65773/4980/0

---

Evidence summary:

**1. ClaudeSubscription (main) has the full engine — YES.** resolveModel:112, estimateCost:214, PRICES:40-45, looksRateLimited:221 (needles 'rate limit,usage limit,limit reached,too many requests,quota' :224), cost_usd→estimateCost in 2xx:190, 401/403→'ZAI_API_KEY':207-209, rateLimited=429||looksRateLimited:206.

**2. Consume list — YES.** ClaudeSubscription::ask/askWithImages: AiDrafter:101, Distiller:148, PlaybookBuilder:92, AiResponder:266,327,401,444,628, AdGuard:294, AiHealthcheck cmd:59+ctrl:50, NextPanel AiController:73. ZaiClient::ask: only PriceBook:542-543,589.

**3. cost/rate consumers read ClaudeSubscription results — YES.** AdGuard:81-102 reads own res from :294; AdsAiReview→AdGuard::review (126,264); AiHealthcheck res:91/73; AiController:86,88, all from ClaudeSubscription.

**4. AiUsage::log callers — NONE.** Defined AiUsage.php:54; zero callers in app//routes//tests (only AdReviewStore::log, unrelated). AiController:41-97 calls summary()/daily() on the never-written table.

**5. PriceBook reads cost_usd/rate_limited — NO.** Reads only ok/text/error (546-549, 594-596); no cost/rate fields in PriceBook (grep hit only comment:29).

**Conclusion: supports "redesign".** Entire cost/rate-limit surface lives behind ClaudeSubscription (all consumers); sole ZaiClient consumer (PriceBook) ignores those fields, matching main's ZaiClient:288-290 (0.0/429-only) and the g72-cap red annotations (test:101-132).
