# Subagent report `ses_f3064d408ffePoLPCQVur8tkKs`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f30653669ffeqcjClj3wQqu15d`
- title: Probe telegram-tt storage layer (@explore subagent)
- started: 2026-09-23T18:50:48Z
- messages: 12
- tokens in/out/reasoning: 84027/3817/0

---

## Session Storage Layer — Findings

**Key strings (config.ts:47-48, 75):** `SESSION_LEGACY_USER_KEY = 'user_auth'`, `SESSION_ACCOUNT_PREFIX = 'account'`, `DC_IDS = [1,2,3,4,5]`.

**Persist:** `storeSession(sessionData)` `src/util/sessions.ts:37` → keys `dcdc{id}_auth_key` (`newSlotData[\`dc${dcId}_auth_key\`] = keys[dcId]` :50) written to `` `${SESSION_ACCOUNT_PREFIX}${slot||1}` `` via `writeSlotSession` `multiaccount.ts:100` (slot `account1`); legacy writes `'user_auth'`/`'dc'`/`dc{n}_auth_key` (:65-73). Worker persist: `CallbackSession._onUpdate` `CallbackSession.ts:95` (fired from `setAuthKey` :72 / `setDC` :61) → `onSessionUpdate` `client.ts:225` → `saveSession` action `api/initial.ts:192`.

**Load:** `loadStoredSession()` `sessions.ts:96` → `loadSlotSession` `multiaccount.ts:75`; `CallbackSession.load()` `CallbackSession.ts:25`; `new sessions.CallbackSession(sessionData, onSessionUpdate)` `client.ts:104`.

**Keying:** NOT dcId+userId string — per-DC `dc{n}_auth_key` map under slot JSON keyed by **slot number**, updated userId via `storeAccountData` `multiaccount.ts:85`. Passcode path (AES-GCM, IDB, not localStorage): keys `'sessionEncrypted'/'globalEncrypted'/'sharedStateEncrypted'` `passcode.ts:30-32`. No `gramjs`/`tgcrypto` localStorage keys (only `baseLogger: 'gramjs'` `TelegramClient.ts:145`). Memory.ts is a no-op stub (`getAuthKey` returns `new AuthKey()` :53-54).
