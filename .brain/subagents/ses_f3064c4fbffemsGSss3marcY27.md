# Subagent report `ses_f3064c4fbffemsGSss3marcY27`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f30653669ffeqcjClj3wQqu15d`
- title: Probe telegram-tt login gate (@explore subagent)
- started: 2026-09-23T18:50:52Z
- messages: 20
- tokens in/out/reasoning: 26788/5274/0

---

Found the complete gate. Here is the leaf summary.

---

**LOGIN GATE (leaf summary)**

**1. Auth screen** — `src/components/auth/Auth.tsx:56-71`: `switch (renderingAuthState)` renders `<AuthQrCode />` / `<AuthPhoneNumber />` / `<AuthCode />` per `authState`; default `isMobile ? <AuthPhoneNumber/> : <AuthQrCode/>`.

**2. The gate** — `src/components/App.tsx:149-186`:
```
} else if (authState) {
  switch (authState) {
    ...
    case 'authorizationStateWaitQrCode': page='authQrCode'; activeKey=AppScreens.auth;
    ...
    case 'authorizationStateReady': page='main'; activeKey=AppScreens.main;
  }
} else if (hasStoredSession()) { page='main' }
else { page = isMobileOs ? 'authPhoneNumber' : 'authQrCode'; activeKey = AppScreens.auth; }
```

**3. Pre-flight check** — `src/util/sessions.ts:13-35` `hasStoredSession()`: `checkSessionLocked()` → `loadSlotSession(ACCOUNT_SLOT)` → `Boolean(slotData.dcId)` → legacy `localStorage[SESSION_LEGACY_USER_KEY]` → `Boolean(userAuth && userAuth.id && userAuth.dcID)`.

**4. Worker learns authKey exists** — `src/global/actions/api/initial.ts:73` `sessionData: loadStoredSession()` → `src/api/gramjs/methods/client.ts:144-159` `client.start({..., initialMethod: 'qrCode', ...})`. In gramjs, `src/lib/gramjs/client/TelegramClient.ts:1321` `if (await checkAuthorization(this, ...)) return;` — `checkAuthorization` (`src/lib/gramjs/client/auth.ts:99-107`) invokes `updates.getState()`; success skips `authFlow`, so QR/phone callbacks never fire. Then `client.ts:180` `onAuthReady()` → `buildAuthStateUpdate('authorizationStateReady')` (auth.ts:105-107) → `src/global/actions/apiUpdaters/initial.ts:140-144` `updateAuth(global,{state:authState,...}); setGlobal(global)` — this flip re-runs the App.tsx:173 `case 'authorizationStateReady'` → chats.

---

**Verdict:** the gate is client-side, double-keyed: `global.auth.state` (set only by the worker via `updateAuthorizationState`) with `hasStoredSession()` as an optimistic fallback before the worker responds. No hardcoded `authKey` boolean — "session exists" ultimately means `updates.getState()` succeeding in `checkAuthorization`.
