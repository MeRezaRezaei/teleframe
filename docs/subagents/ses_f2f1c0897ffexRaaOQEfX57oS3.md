# Subagent report `ses_f2f1c0897ffexRaaOQEfX57oS3`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f54d5e1b5ffehTleN7LhuQGW35`
- title: Restore buy wallet leg (G56) (@general subagent)
- started: 2026-09-24T00:49:56Z
- messages: 258
- tokens in/out/reasoning: 1099667/281906/29146

---

Done. Both failures fixed and committed on `g56-buy-wallet`.

## Root causes

**FAILURE 1 — `pgsl_LinkAWallet` null (test 1)**: My paybuy session block set `pgsl_LinkAPriceWallet`/`pgsl_LinkAWalletsingle` but never wrote the buy-flow token key `pgsl_LinkAWallet`. Legacy paybuy always sets `pgsl_LinkAWallet='buy1878787874r'` (legacy:5614) in the buy session in addition to the wallet-single marker. Added it to the shared session block; the redirect assertion then passed since `/msg/buyback` reached the full-wallet branch.

**FAILURE 2 — replay not deduped (test 3)**: Two combo bugs. (a) My already-sold guard hard-refused *any* `Sold` ad — but legacy only refuses when the **same buyer has no purchase row** (`$buygetinfr == []`, legacy:5803); on replay the buyer already owns the purchase, so legacy falls through to the wallet branch where the RefNum dedupe fires. (b) I called `clearOrderSession()` on the success path — legacy does **not** clear after fulfill, so the replay lost `pgsl_rowbuy`/`pgsl_refidWallet` and rendered the blank HTML page. Fixed: guard falls through when `buyerOwnsPurchase()`, and success no longer clears the session — the replayed wallet-only callback now hits `belongsToUser(allowConsumed=true) → kasr (idempotent «این تراکنش قبلا انجام شده») → RefNum=refid → Purchase dedupe «این تراکنش کیف پول قبلاً استفاده شده است»`, balance untouched, 1 purchase row.

## Full suite tail

```
Tests:  4 skipped, 969 passed
Time:   240.98s
```

(963 baseline + 6 new G56 tests; `ControllerStandardsTest` exclusion added for the 14 byte-parity literals, baseline 220→234.)
