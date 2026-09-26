# Subagent report `ses_f31a69680ffexpuuIMhr2n4E00`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3d1e5e69ffekgIe38cV8yijB3`
- title: Extract next goal from verbatim (@general subagent)
- started: 2026-09-23T12:59:21Z
- messages: 9
- tokens in/out/reasoning: 118488/1645/7923

---

NEXT GOAL: Live-verify the 16 remaining wire-mapped/DOM-unverified capabilities on the live-verified packages (tencent-aistudio x9: web_search/deep_think/conversation_crud/image_gen/code_run/file_upload/tts/podcast/translations; duckduckgo x5: model_picker/web_search/file_upload/reasoning/chat_history; kimi_long_context; gemini_search_toggle) so the "full functionality" surface answers ok:true on real pages instead of static "Confirm on a live capture" stubs.

VERBATIM SLICE: "ok for those that i have gave you their local storage and cookie info make sure you extracted the full fucntioanlity of them each of them has diffrances too alsong side dom analyzsis i need the full map to be in registratry repo verifyed end to end owrking using proper prompts and base on functionality test end to end" — 2026-09-19T10:21:29.152Z (reinforced :1978 "make sure things will work smooth we need them all working full map of functions to api to ui").

WHY NOT COVERED BY GOALs 1-14: GOAL 6 only demanded >=1 live smoke per site plus an honest per-site status — it recorded these caps as DOM-unverified but never attempted them. GOAL 7 shipped the FUNCTION-API-UI map and mechanical closure, yet these 16 functions still settle honest ok:false "unverified", which is neither the verbatim's "verified end to end working ... functionality test" nor "all working". GOAL 13 verified duckduckgo_chat only (remaining 5 left honest-unverified by design); GOAL 14 was release/security hygiene. All named sites already have sessions/vaults on this box (tencent headed real-Chrome proven by chat proofs 6916/13717; duckduckgo anonymous headed Xvfb proven; kimi/gemini vault-replay) — none is external-credential blocked like GOAL 4.

SUCCESS CRITERIA (verbatim's terms):
1. Every one of the 16 caps is attempted live through its real runner with real read-back: each returns ok:true with a proof id + date in the ledger, or a freshly MEASURED honest blocker (selector truly absent / feature unavailable to this account) — no cap may remain as a never-attempted "Confirm on a live capture" stub, and never a fabricated ok.
2. The full map carries the result end to end: proven selectors land in the runner dispatch (stub replaced by real path) + recipes/*.json, metadata.json verified.scope extended per capability with via/evidence, CAPABILITIES.md rows updated, and the ui2api-registry package synced — "full map ... verifyed end to end" through daemon /capability smoke over the wire.
3. Gates green and pushed: npx tsc --noEmit, npm run build, npm run test:unit (capability-dispatch + function-api-ui closure still in-sync at 579+), committed + pushed to origin/main; kimi/gemini/tencent/duckduckgo metadata never claims a capability verified without its live round-trip.
