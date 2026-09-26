# Subagent report `ses_fb7517a1cffe4xb5cteWnucNRm`

- agent: `general`
- model: `{"id":"zai/glm-5.3","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_fbb5c792effe20mIAA0Be0SP8b`
- title: Audit: Madeline parallelism (@general subagent)
- started: 2026-08-28T14:03:12Z
- messages: 13
- tokens in/out/reasoning: 34365/4577/0

---

# MadelineProto parallelism sites → teleproto mapping

| Madeline site | WHAT | Our equivalent | IMPACT | RISK |
|---|---|---|---|---|
| WriteLoop.php:269-425 + Container.php | msg_container batching (≤1020 msgs/32KB) + ack piggyback, one encrypt/send | none; one encrypt+send per call at `EncryptedConnection.php:184` (receive side already parses containers: :300) | **critical** (N RTTs → 1) | low — needs batch API + msg_id→result map, no event loop |
| CallHandler.php:150-214 + ResponseHandler.php:184 | many in-flight RPCs, per-msg_id DeferredFuture resolved by read loop | single in-flight; `call()` blocks in `receiveDecodedResponse()` `EncryptedConnection.php:187,245` | **critical** | **blocked**: blocking fread/fwrite (`StreamSocket.php:67,77`) + "read-until-my-answer" loop require full demux |
| ReadLoop.php + EventLoop::queue (ResponseHandler.php:110,269) | updates decoded/dispatched off request path (Fibers via Revolt) | updates *discarded* as transient (`EncryptedConnection.php:37,264`); MTProto path has no updates at all | **critical** for polling | medium — pure sync demux possible (batch read) |
| DataCenterConnection.php:447-500 | per-DC socket pool, round-robin, media-DC (−dc) | single cached conn (`Client.php:48,176-184`) | moderate (files/migrate later) | low, additive |
| API.php:308,459 async multi-account/IPC | account-level parallelism | none (Laravel process model instead) | moderate | low |
| AuthKeyHandler createAuthKey (sequential even in Madeline; pq via native ext) | login handshake | `Client.php:210-228` AuthKeyFactory | negligible | — |

**(a) Yes** — biggest win without async: batch N independent requests into one msg_container on ONE connection, then synchronously read frames until all N `rpc_result`s arrive (route by `req_msg_id`). Prereqs: stop skipping `msgs_ack` (send acks back), per-request pending map, `bad_server_salt` → resend all. No event loop needed. **(b) Fiber multi-in-flight = full Madeline-style rewrite** (blocking sockets + read-until-answer architecture block it); not incremental. **(c) Yes** — one process per account/bot (Horizon/queue workers, each owning its Client+socket+session_id) is S-effort and scales today; same auth key from multiple session_ids is legal MTProto.

**Ranked investment:**
1. **Sync msg_container batch API** (M) — 10-100× throughput, zero architecture change
2. **Demux receive loop + acks** (M, prerequisite of 1) — also unlocks real MTProto updates
3. **Multi-process fan-out via Horizon/queues** (S) — linear scaling for 1000-chats load today
4. **amphp v3 event-loop rewrite** (L) — only if single-process concurrency is a hard requirement
5. **Per-DC pool / media DC** (M, later — file transfers)
6. **Parallel auth-key gen** (S) — skip, negligible
