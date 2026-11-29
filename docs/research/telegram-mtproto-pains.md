# Telegram MTProto Client - Industry Research on Common Pains and Pitfalls

**Research Date:** 2026-10-20
**Sources:** Telegram Bot Guidelines, carlosfalai/telegram-bot-best-practices, Telethon, WTelegramClient, TDLib issues, telemt issues, teleproto issues, tdlib/td issues, telegramdesktop issues

---

## Executive Summary

This research documents the common pains, pitfalls, and failure modes encountered when building Telegram MTProto clients and bots in production. The findings are critical for the teleframe project to anticipate and design against these issues proactively.

---

## 1. Connection & Reconnection Issues

### 1.1 Infinite Retries Without Per-Invoke Timeout (Critical)

**Source:** teleproto issue #27, Telethon defaults

**Problem:** 
- Telethon/TelegramBaseClient defaults: `connectionRetries: Infinity`, `reconnectRetries: Infinity`
- Any RPC in-flight during connection drop stalls indefinitely
- No per-invoke timeout/AbortSignal on `client.invoke`
- Promises neither resolve nor reject until connection recovers

**Impact:** Application pipelines (e.g., "build a quote sticker in ≤90s") hang indefinitely during connection drops. An outer `Promise.race / withTimeout` is mandatory on every `client.*` / `msg.*` call.

**Solution:** 
- Implement per-invoke timeout / AbortSignal (most important)
- Document the contract clearly: `client.invoke` / high-level helpers do not apply a per-call deadline
- Applications that need bounded latency must pass `timeoutMs` / `signal` or wrap calls themselves

### 1.2 IPv6 Instability Causing 30-Second Reconnection Loops

**Source:** telemt/telemt issue #114

**Problem:** 
- Telegram client detects unstable IPv6 connection and reconnects every ~30 seconds
- Client automatically disconnects after ~30 seconds, then automatically reconnects in <1 second
- No errors in logs, proxy still works normally

**Solution:** 
- Disable IPv6 in config if server doesn't support IPv6 properly
- Ensure proper IPv6 support on server side
- Configure `Use IPv6 if supported` flag appropriately

### 1.3 Secondary DC Connection Shutdowns

**Source:** WTelegramClient FAQ

**Problem:**
- Main DC = connection during login
- Secondary DC connections (file downloads) established and maintained when downloading files
- DC number indicated with prefix like "2>" on log line
- If Telegram servers shutdown secondary connection, it's "normal" - client re-establishes when needed

**Solution:** 
- Treat secondary DC shutdowns as normal, not errors
- Ensure client re-establishes secondary DC connections when needed for file downloads

### 1.3 Flood Wait & Rate Limit Handling

**Sources:** Telegram Bot Guidelines, teleproto, TDLib

**Key Points:**
- `flood_sleep_threshold` controls auto-sleep on FloodWaitError (e.g., 17s wait with 20s threshold = auto-sleep)
- Must handle 429 Too Many Requests with exponential backoff
- Read `retry_after` from response, wait, then retry
- Rate limits: ~30 messages/second to different chats, ~20 messages/minute to same group

### 1.4 409 Conflict on Duplicate Polling

**Source:** carlosfalai/telegram-bot-best-practices

**Problem:** 
- Second bot instance starting while first is polling throws 409 Conflict: "terminated by other getUpdates request"
- This crashes the process

**Solution:**
- Kill stale instance before starting (PID file approach)
- Handle 409 gracefully: detect and exit cleanly

### 1.5 Connection State Flapping

**Source:** tdlib/td issue #1062

**Problem:**
- Connection state changes between connecting/connected/disconnected continuously
- Can be caused by rate limits, server issues, or network instability
- Results in `updateConnectionState` flapping between `connectionStateUpdating`, `connectionStateReady`, `connectionStateConnecting`

---

## 2. Bot Development Critical Pitfalls

### 2.1 Missing Crash Handlers (Mandatory)

**Source:** carlosfalai/telegram-bot-best-practices

**Problem:** Unhandled promise rejections/uncaught exceptions kill process silently.

**Fix (Mandatory for every bot):**
```javascript
process.on('unhandledRejection', (err) => console.error('Unhandled:', err));
process.on('uncaughtException', (err) => console.error('Uncaught:', err));
```

### 2.2 Group Chat PIN Leakage (Mandatory for PIN-based bots)

**Source:** carlosfalai/telegram-bot-best-practices

**Problem:** 
- PINs typed in groups visible to everyone
- `deleteMessage` silently fails without admin rights

**Fix:** Block all commands outside private chats:
```javascript
bot.use(async (ctx, next) => {
  if (ctx.chat?.type !== 'private') {
    if (ctx.message?.text?.startsWith('/')) {
      await ctx.reply('This bot only works in private messages. DM me directly!');
    }
    return;
  }
  return next();
});
```

### 2.3 No /cancel Command (Mandatory)

**Source:** carlosfalai/telegram-bot-best-practices

**Problem:** Users get stuck in conversations with no way to exit. Grammy conversations don't timeout by default.

**Fix:**
```javascript
bot.command('cancel', async (ctx) => {
  await ctx.conversation.exit();
  await ctx.reply('Cancelled. Use /help to see available commands.');
});
```

### 2.4 Login Rate Limiting (Mandatory for 4-digit PINs)

**Source:** carlosfalai/telegram-bot-best-practices

**Problem:** 4-digit PINs are brute-forceable.

**Fix:** 5 attempts then 15-minute lockout per Telegram ID.

### 2.5 Database Schema Discipline (Mandatory)

**Source:** carlosfalai/telegram-bot-best-practices

**Checklist:**
- [ ] Every INSERT/SELECT column name exists in the CREATE TABLE
- [ ] NOT NULL columns are never inserted as null (especially optional features like photo uploads — make those NULLABLE)
- [ ] Every column SELECTed in command handlers exists in the migration
- [ ] Run the migration BEFORE starting the bot

### 2.6 No Per-Request Deadline on Long-Running RPCs

**Source:** teleproto issue #27

**Problem:** Long-running RPCs (getEntity, getMessages, editMessage, invoke(GetCustomEmojiDocuments)) have no library-level deadline.

**Impact:** An outer `Promise.race / withTimeout` is mandatory on every `client.*` / `msg.*` call. Even then, the underlying sender may keep retrying in the background.

---

## 3. MTProto/Telegram Client Architecture Considerations

### 3.1 Wire Protocol
- **Layer 227** wire protocol (MTProto v2.0)
- Transport obfuscation, protocol security checks
- MTProto v2.0 = more secured than v1, transport obfuscation, protocol security checks

### 3.2 Multiple DC Connections
- Main DC = connection during login
- Secondary DC connections established/maintained when downloading files
- DC number indicated with prefix like "2>" on log line

### 3.3 MTProto Proxy Support
- Obfuscation, Fake TLS
- Since June 5, 2026: Official MTProto proxies (including built-in Fake TLS) fully blocked by DPI in Russia
- Direct connections also fail
- Symptoms: permanent "Connecting...", no media, no messages, calls drop

### 3.4 Long Polling vs Webhooks Tradeoffs

| Aspect | Polling | Webhooks |
|--------|---------|----------|
| Direction | Bot pulls from Telegram | Telegram pushes to bot |
| Connection | Outbound from bot | Inbound to bot's server |
| Infrastructure | No public IP needed | Requires public HTTPS endpoint |
| Latency | Depends on polling interval | Near-instant delivery |
| Resource usage | Higher (repeated requests) | Lower (event-driven) |
| Complexity | Simple to implement | Requires TLS, reverse proxy, port management |
| Development | Ideal for local development | Ideal for production |
| Scaling | Horizontal (multiple polling instances) | Single endpoint (requires load balancing) |

**Recommendation:** Polling for development/small bots. Webhooks for production high traffic.

---

## 4. Regional Blocking (Russia - June 2026)

**Source:** telegramdesktop/tdesktop issue #30788

**Situation (June 5, 2026):**
- Official MTProto proxies (including built-in Fake TLS) fully blocked by DPI
- Direct connections also fail
- Affects all clients (Desktop, Android, iOS) on all major ISPs (Rostelecom, MTS, Beeline)
- Symptoms: permanent "Connecting...", no media, no messages, calls drop

**Implication:** Any production deployment in Russia needs alternative connectivity strategies beyond standard MTProto proxies.

---

## 5. TDLib Specific Issues

**Source:** tdlib/td issue #1062

**Connection Flapping:**
- State changes: `connectionStateUpdating` → `connectionStateReady` → `connectionStateConnecting` continuously
- Can be caused by rate limits (sending too many messages/minute)
- TDLib logs are needed to diagnose real reason
- Bot API doesn't have same limitation for secret chats

---

## 6. Architecture Recommendations for teleframe

Based on this research, teleframe should:

1. **Implement per-request timeouts** on all MTProto RPC calls with configurable deadlines
2. **Add configurable reconnection policies** with max retries (not infinity) and exponential backoff
3. **Implement IPv6 detection and graceful degradation** 
4. **Add secondary DC connection management** with explicit lifecycle
5. **Add FloodWait automatic handling** with configurable threshold
6. **Implement 409 Conflict detection** for duplicate polling
6. **Add crash handlers** as mandatory initialization
7. **Add group chat protection middleware** for bots with sensitive data
8. **Implement /cancel command** for all conversations
9. **Add login rate limiting** for PIN-based auth
10. **Enforce database schema discipline** via migrations
11. **Add per-request deadline abstraction** for all MTProto RPCs
12. **Implement IPv6 detection and disable option**
13. **Add secondary DC connection management**
14. **Add FloodWait automatic handling**
15. **Add 409 Conflict detection and graceful handling**
16. **Add crash handlers as mandatory init**
17. **Add group chat protection middleware**
18. **Implement /cancel command support**
19. **Add login rate limiting**
20. **Enforce schema discipline via migrations**
21. **Add per-request deadline abstraction**

---

## 7. Cross-Reference with teleframe Current Architecture

| Area | Research Finding | teleframe Status | Action Needed |
|------|------------------|------------------|---------------|
| Per-request timeout | Missing in most MTProto clients | Unknown | Audit and implement |
| Infinite retries | Default in Telethon/teleproto | Unknown | Add max retries config |
| IPv6 instability | 30s reconnection loops | Unknown | Add IPv6 detection |
| Secondary DC mgmt | Separate lifecycle needed | Has VaultMtprotoAnswerer | Review |
| FloodWait handling | Auto-sleep threshold | Unknown | Implement |
| 409 Conflict | Duplicate polling crashes | Unknown | Add detection |
| Crash handlers | Mandatory for all bots | Unknown | Add to init |
| Group chat PIN leak | deleteMessage fails silently | Unknown | Add middleware |
| /cancel command | Mandatory for conversations | Unknown | Implement |
| Login rate limit | 5 attempts / 15 min lockout | Unknown | Add |
| Schema discipline | Column existence checks | Has migrations | Verify |
| Per-request deadline | Missing on long RPCs | Unknown | Add abstraction |

---

## Conclusion

The research reveals that **connection management** (timeouts, retries, reconnection policies) is the single largest source of production issues in MTProto clients. The teleframe project must prioritize:

1. **Per-request deadline abstraction** for all MTProto RPCs
2. **Configurable, bounded reconnection policies** (not infinite)
3. **Proper IPv6 handling** with graceful degradation
4. **Secondary DC connection lifecycle management**
5. **FloodWait and rate limit automatic handling**
6. **409 Conflict detection** for multi-instance deployments
7. **Mandatory crash handlers and group chat protection**

These should be designed into the teleframe MTProto layer from the ground up, not bolted on later.

---

*Research compiled 2026-10-20 for teleframe project. Sources include official Telegram documentation, major MTProto client libraries (Telethon, TDLib, WTelegramClient, teleproto, telemt), and production bot best practices repositories.*