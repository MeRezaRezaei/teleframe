# Subagent report `ses_f265c46aaffe3gbctMPowuQx6c`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f36d31835ffedi9dF4YG52QccI`
- title: LNbits backend compatibility (@general subagent)
- started: 2026-09-25T17:36:20Z
- messages: 16
- tokens in/out/reasoning: 23589/6148/971

---

Briefing written to `.waves/w2/lnbits-backends.md`; status line appended.

**Backends (24 classes, `lnbits/wallets/__init__.py:8-36`)**
- Custodial/key-only: **Blink**, ZBD, Alby, OpenNode, Strike (alpha), LNPay, LnTips, Spark, Bark, NWC
- Own node: LND gRPC/REST, CLN (socket/runes/REST), Eclair, Boltz, phoenixd, Breez/Breez Liquid (seed), Spark L2 sidecar, plus LNbits-as-funding-source
- Non-functional: `FakeWallet`, `VoidWallet` (default, `settings.py:821`)

**Blink exists — YES.** `lnbits/wallets/blink.py:67` `class BlinkWallet(Wallet)`, docstring `https://dev.blink.sv/`. Full implementation: GraphQL `lnInvoiceCreateOnBehalfOfRecipient`, `lnInvoicePaymentSend`, and a WS subscription for paid invoices (`blink.py:462-517`). Admin UI registers it at `lnbits-admin-funding-sources.js:152`.

**Key-only custodial: yes**, many. Blink needs only `BLINK_TOKEN`; endpoints already default to `https://api.blink.sv/graphql` + `wss://ws.blink.sv/graphql` (`settings.py:626-629`).

**Current .env:** `LNBITS_BACKEND_WALLET_CLASS=FakeWallet`; `LNBITS_ADMIN_KEY` set (secret, 64 chars, redacted); HOST/PORT/DATA_FOLDER set. No funding-source credential present.

**External-invoice-only mode: no.** Invoice creation always delegates to the funding source (`core/services/payments.py:322`); `_pay_external_invoice` (`:804`) is the *outgoing* pay path, not operator-paste mode.

**Simplest real-sats path:** `LNBITS_BACKEND_WALLET_CLASS=BlinkWallet` + `BLINK_TOKEN=<key>`. No node, no IBD.
