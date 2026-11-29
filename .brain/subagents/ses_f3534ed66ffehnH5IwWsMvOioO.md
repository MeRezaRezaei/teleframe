# Subagent report `ses_f3534ed66ffehnH5IwWsMvOioO`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3cab5949ffekI0UNi8hsGVg15`
- title: Deepen Cycle-3 live wire proof (@general subagent)
- started: 2026-09-22T20:25:01Z
- messages: 18
- tokens in/out/reasoning: 92814/15790/0

---

## Relay extended proof — report

Relay was DOWN on arrival (port 8767 closed); I restarted it with the documented env (`TF_RELAY_PORT / TF_RELAY_VAULT_TERMINAL / TF_RELAY_RSA_KEY`, output → `/tmp/tg-relay.log`). Probe at `/tmp/tg-browser-probe-full.php` (lint-clean), run twice; second run canonicalizes the real-DC variants and is final.

**Per-step (1 connection, browser-shaped: obfuscated2→WS101→DH→encrypted session)**
| step | method | result |
|---|---|---|
| a | help.getConfig | `config` PASS |
| b | updates.getState | `updates.state` PASS (pts=164493, unread=39666) |
| c | users.getUsers | `Vector<User>` id=1724372757 self=true PASS |
| d | users.getFullUser | `users.userFull` PASS |
| e | ping_delay_disconnect | `pong` PASS |
| f | auth.exportLoginToken | `auth.loginToken` 32B PASS |
| 1 | messages.getDialogs | `messages.dialogsSlice` PASS (variant) — count=755, dialogs[11] users[8] chats[18] |
| 2 | messages.getHistory | `messages.channelMessages` PASS (variant) — messages[5] chats[3] users[1]; msg[0] id=431 peerChannel 1562416835 |
| 3 | account.getAccountTtl | **SKIP** — TLEncoder: unknown constructor `account.getAccountTtl` (layer-227 registry gap; wire never offers it) |
| 4 | account.registerDevice | `boolTrue` PASS |
| 5 | contacts.getContacts | `contacts.contacts` PASS (saved_count=0, users[0]) |
| 6 | help.getAppConfig | `help.appConfig` PASS (jsonObject, 225 entries) |
| 7 | updates.getDifference | `updates.differenceTooLong` PASS (pts=164493) |

**Data flow:** real vault dialogs (755), real channel history (5 msgs), live upserting pts — vault data crosses the shimmed relay intact.

**answerer.closed added during probe:** **0** (log still holds only the pre-existing 13:02:18 line).

**Defects:** none owned by the relay. The transient run-1 step-2 500 (`TELEFRAME_RELAY_FAILED`/`RpcErrorException`) was probe-side `access_hash=0`; resolving the real hash (2622741266292074589) read-only from `chats[]` made it clean. Two report curves: `messages.dialogsSlice`/`messages.channelMessages` are the DC's correct truncated-vector/channel responses, not failures. `accountDaysTTL` segment is unreachable until `account.getAccountTtl` is added to the registry.

**Probe tail (final run, last 15 lines):**
```
PASS  step 6 help.getAppConfig -> help.appConfig  (expect help.appConfig, vault dispatch)
      hash=3113047053 config=jsonObject value[225]
PASS  step 7 updates.getDifference -> updates.differenceTooLong  (expect updates.difference*, vault dispatch (any variant))
      variant=updates.differenceTooLong pts=164493 date=NULL new_messages[absent] users[absent]

--- relay log audit (answerer.closed added during probe run) ---
answerer.closed added: 0  (clean — zero, per the shim contract)
--- relay log tail (38 new lines after probe start) ---
  {"ts":"20:31:12","level":"debug","msg":"teleframe.mtproto.connection.call","ctx":{"method":"updates.getDifference","phase":"start"}}
  {"ts":"20:31:12","level":"debug","msg":"teleframe.mtproto.connection.call","ctx":{"method":"updates.getDifference","messages":1,"bytes":104,"ms":126,"phase":"done"}}

done
```
