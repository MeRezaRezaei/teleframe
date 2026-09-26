# Subagent report `ses_f265c5d14ffeABqs79nR9wy8X7`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f36d31835ffedi9dF4YG52QccI`
- title: Blink account + API research (@general subagent)
- started: 2026-09-25T17:36:15Z
- messages: 12
- tokens in/out/reasoning: 48901/10420/2261

---

**1. IDENTITY** — Blink = formerly Bitcoin Beach Wallet, launched 2020 El Zonte by Nicolas Burtey (Galoy) + Mike Peterson. **Dual-mode**: custodial (multisig cold/hot, full-reserve) *or* non-custodial (Spark/Lightspark L2, your keys). **Operating** — statuspage "All Systems Operational", 0 incidents. Four legal entities: Blink El Salvador S.A. de C.V., Blink LLC (Próspera), Blink US LLC (Wyoming), Blink Technologies LLC. VERIFIED(terms v2.6 / about / statuspage)

**2. ACCOUNT CREATION** — Both. Web signup exists at `dashboard.blink.sv` ("Sign in with Blink" → Register Here → **phone number** → captcha → SMS/WhatsApp OTP → 2FA). App flow: phone + puzzle + SMS. **Email optional.** **No KYC to create** (T&C §2.6 makes ID/liveness discretionary). Apps: iOS `id1531383905` (HTTP 200 verified), Play `com.galoyapp` (200 verified), plus AppGallery/APK/Zapstore. VERIFIED(dev.blink.sv/api/auth; faq.blink.sv)

**3. API** — **Exists, public, not in-app.** GraphQL at `https://api.blink.sv/graphql` (live-probed today). Docs at dev.blink.sv, public reference, Postman, webhooks (Svix), websockets, OAuth2. Key via dashboard → API Keys → `+`, scopes Read/Receive/Write, header `X-API-KEY: blink_...`. No-key invoice creation exists. VERIFIED(live introspection: 68 mutations)

**4. LIGHTNING** — **Yes, real BOLT11.** `lnInvoiceCreate` returns `paymentRequest` "pay it with a lightning wallet". Plus no-key `lnInvoiceCreateOnBehalfOfRecipient`. VERIFIED(dev.blink.sv/api/btc-ln-receive)

**5. DOMAINS** — Confirmed: blink.sv = LE valid, Webflow marketing. **Correction**: www.blink.sv is *Google Trust Services*, not LE. **Confirmed**: `app.blink.sv` still serves the fake K8s ingress cert (curl fails hostname match today) — don't use it. Real app = `dashboard.blink.sv`.

**Most important fact:** the API is **custodial-only and legally unavailable to US persons** (T&C §4.1). Programmatic LN receiving needs a phone-verified custodial account in a non-US jurisdiction; US users get non-custodial app-only, no API.
