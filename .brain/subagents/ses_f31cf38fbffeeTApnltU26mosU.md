# Subagent report `ses_f31cf38fbffeeTApnltU26mosU`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f36e27097ffedHDUI2jGZocX9t`
- title: Next-goal extraction #1 (@general subagent)
- started: 2026-09-23T12:14:58Z
- messages: 5
- tokens in/out/reasoning: 47235/3746/2954

---

NEXT-GOAL: Complete the browser-visible E2E — `/tg` renders the real managed vault account's chats with no stock QR/phone login, and `POST accounts/{id}/switch` visibly re-seats the relay terminal and the browser follows.

VERBATIM-SLICE: "so we can just have a telegram web client to show user what is inside our telegram accounts and in the middle we can control what data is passing to the client like we can show all acounts related to one user just by passing them as accounts the peroson can switch between them … i need you to install version b of telegram in this packae and let it connect to our system so i can see the accounts in action just like what i see in real teelgram" (docs/verbatim/2026-09-17-update-state-backfill-full-history.md)

WHY-NOT-DONE: Cycle 2 and Cycle 3 entries (`/tg` renders real vault accounts) remain `[ ]`. Every server-side prerequisite is shipped and proven (wire resPQ with vault FP `7cdc937b43f4e7a3`, auth-shim, dc_id root-cause fix, dist bootstrap globals), but the browser-VISIBLE render + account-switch UX was always deferred as a "human-in-browser step (browser MCP unavailable this session)" — Cycle 5 item 4 explicitly keeps it outside its `[x]` and Cycle 6's "Remaining: browser SW cleanse + hard reload" is unfollowed.

SUCCESS-CRITERIA:
- A browser (human or live-gated E2E) loads `/tg` against the vault-terminal relay (`TF_RELAY_VAULT_TERMINAL=1` + `TF_RELAY_RSA_KEY`) and sees the vault account's real chats with NO stock QR/phone login screen.
- `POST accounts/{id}/switch` bumps the terminal generation, re-seats via RelayActiveAccount, and the `/tg` browser visibly follows (chats/list refresh) — browser-visible, not only wire-decoded.
- Evidence stored in `docs/evidence/` (screenshot + probe output) with the live stack on 8767/8765, gates green or recorded as opt-in live E2E.

NOTE: Cycle 4 parent (`[ ]`, all sub-items `[x]`) is substantively covered by later cycles (Redis-two live proof `tests/Ingest/HotReloadLiveTest` PASS, daemon live re-seat, auto-registered routes, observe/react surface) — recommend check-marking it; it yields no new actionable work.
