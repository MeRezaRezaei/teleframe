# Subagent report `ses_f36db7509ffeoM2V0pa6LzR9zn`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3cab5949ffekI0UNi8hsGVg15`
- title: Build browser-shaped wire probe (@general subagent)
- started: 2026-09-22T12:43:30Z
- messages: 36
- tokens in/out/reasoning: 339472/44249/12975

---

The probe ran against the live relay, exit 0. Steps a–f, in order:

```
a. help.getConfig        -> config         PASS   (vault dial to Telegram ok, 240ms)
b. updates.getState      -> updates.state  PASS   (pts=164454 qts=0 seq=402 — checkAuthorization gate open)
c. users.getUsers        -> NO RPC REPLY   ISSUE  relay closed the session after dispatch
d. users.getFullUser     -> users.userFull PASS   (fresh connection)
e. ping_delay_disconnect -> pong           PASS   (bare service pong, ping_id echo ok)
f. auth.exportLoginToken -> boolTrue       PASS   (auth.* local intercept, pre-shim)
```

DH/identity: `resPQ pq=6619237 (=101·65537), server_fp=682211241910461304` — **matches** the vault PEM fingerprint, so the live relay is seated on exactly `/home/me/Documents/projects/teleframe-app/storage/private/relay-vault-key.pem`.

Relay log lines confirming step c's diagnosis (the known encode-gap, now proven live at `VaultMtprotoAnswerer.php:216`):
```
13:02:17  session.decode  users.getUsers
13:02:18  connection.call users.getUsers  ms=131 phase=done      <- vault call SUCCEEDED, vector came back
13:02:18  answerer.closed phase=session exception=RuntimeException <- result list has no "_"; answerMethod threw -> link closed
```
The `users.getUsers` vector DID reach the real account and returned; the relay then killed the session because a root `Vector` decodes to a bare list, and `answerMethod` requires `$result['_']`. That's the current pre-fix behavior; steps d–f were probed on a fresh connection.

One-line conclusion: **the read-only browser-shaped probe confirmed the full /apiws stack works end-to-end (DH identity = vault key, config/state/userFull/pong all live) and isolated exactly one defect — `users.getUsers` and any root-`Vector` reply tears down the session — plus confirmed `auth.exportLoginToken` still returns `boolTrue` (shim not yet merged).**
