# Subagent report `ses_f371f7e1bffe9S6xIDx85Ss8OX`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3cab5949ffekI0UNi8hsGVg15`
- title: Trace telegram-tt auth/QR decision (@general subagent)
- started: 2026-09-22T11:29:11Z
- messages: 79
- tokens in/out/reasoning: 174557/40711/570

---

Read-only research done. Brief at `/tmp/auth-decision-brief.md` (190 lines), `COMPLETE: auth-brief` appended to `/tmp/wave-status.txt`. No code changed.

Key finding: the entire login-vs-chats decision collapses to **one MTProto call**.

- **Q1** — UI gate is `global.auth.state` in `src/components/App.tsx:142-186`; only `authorizationStateReady` renders `Main` (line 173-176). On a fresh boot the `else` branch (line 182-185) shows the QR shell before any I/O. No `isAuthorized`/`authReady`/`sessionNotCreated` flag exists (grep = 0 hits). Persisted keys: `localStorage['account1']` + legacy `user_auth`/`dc*`, IndexedDB `tt-data` → `tt-global-state` (`cache.ts:82-91`).
- **Q2** — fresh order: DH handshake → `invokeWithLayer(initConnection(help.getConfig))` → `help.getConfig` → **`updates.getState`** (`checkAuthorization`, `lib/gramjs/client/auth.ts:99-109`). Success ⇒ skips authFlow entirely; any RPC error (≠`'Disconnect'`) ⇒ `auth.exportLoginToken` QR loop. `currentUserId` first set only in `apiUpdaters/initial.ts:316` via `users.getFullUser(self)`.
- **Q3** — the minimal fix is (a): relay returns a valid `updates.State` (ctor `0xa56c2a3e`) for `updates.getState`; then auth state goes Ready, currentUser hydrates from `users.getFullUser`, and `messages.getDialogs` fills the chat list. The observed QR is impossible otherwise, so the relay's current getState reply is an error. (b) Seeding `account1`/`tt-global-state` works only *on top of* (a) — a seeded key sets `shouldThrowIfUnauthorized=true`, so a failing getState now rethrows → `connectionStateBroken` → sign-out. (c) one main-DC key suffices; (d) no usable read-only flag (`IS_MOCKED_CLIENT` is dev-build only).
- **Q4** — "…connection failed attempt" is the retry loop at `MTProtoSender.ts:378-409`; after the 1st WS failure it flip-flops to HTTP long-poll `http://127.0.0.1:8767/apiw1` (relay doesn't serve it), retrying forever. Benign while the WS lives; only key-invalid 404s (`:990-997`) cascade to sign-out.
- **Q5** — boot-to-chats sequence: init → initApi → start → authReady(+saveSession) → updateConnectionState Ready → `sync()` (`api/sync.ts:432-444`) → getDialogs → Main effects. Simulated auth = exactly the `authorizationStateReady` + `connectionStateReady` pair.
