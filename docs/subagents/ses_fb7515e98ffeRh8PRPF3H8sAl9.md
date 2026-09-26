# Subagent report `ses_fb7515e98ffeRh8PRPF3H8sAl9`

- agent: `general`
- model: `{"id":"zai/glm-5.3","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_fbb5c792effe20mIAA0Be0SP8b`
- title: Audit: update semantics (@general subagent)
- started: 2026-08-28T14:03:19Z
- messages: 8
- tokens in/out/reasoning: 28482/3623/0

---

## Facts (from core.telegram.org/api/updates + Madeline source)

**1. Sequence state.** Telegram maintains independent monotonic sequences: `pts`+`pts_count` per message box (one *common* box for PMs/basic groups; one *per channel/supergroup*), `qts` (secret chats/some bot events, always count=1), and `seq`+`date` for the common `Updates` stream. Resync = `updates.getDifference` (common/qts; `differenceSlice`→save `intermediate_state` and repeat; `differenceTooLong`→refetch latest state) and `updates.getChannelDifference` per channel (repeat until `final`). Madeline mirrors this exactly: `UpdatesState::checkPts/checkSeq` (src/MTProtoTools/UpdatesState.php:144,154), `UpdateLoop` runs the diff state machine (UpdateLoop.php:126,194), `FeedLoop`/`SeqLoop` apply pts/seq checks and trigger resync on holes (FeedLoop.php:145,157; SeqLoop.php:128).

**2. Ordering.** NO global order and NO per-chat contiguity: updates for one chat may interleave with others, arrive duplicated (pts too old → drop), or with holes (pts too new → gap-fill; docs advise ~0.5s grace). Only *within one sequence* is order recoverable via pts/seq. "updateSequence/GapDetect" = exactly this checkPts/checkSeq machinery plus `updateChannelTooLong`/`updatesTooLong` signals.

**3. Correlation.** RPC responses are NOT followed by a matching push to you: `messages.sendMessage` *returns* `updateShortSentMessage` (redundant form the client must convert to `updateNewMessage` itself). The only action↔update correlation primitives are `random_id` (dedup + match) and `updateMessageID` (id↔random_id, re-delivered via getDifference if the RPC response was lost). So "answer due to action history" = upper-layer bookkeeping keyed on random_id/pts, not stream ordering.

**4. Madeline split.** Low level: raw Updates in, seq/pts/qts checking, dedup, gap detection, getDifference/getChannelDifference, per-channel state — then `saveUpdate()` emits *raw* update arrays to the upper layer (UpdateHandler.php:1142). Upper layer (EventHandler): handlers, per-chat serialization, filtering. Exactly the layering the user wants.

## Our primitives (UpdatePollerService / sink / event)

Raw passthrough: present (update array reaches sink/event untouched, so pts/qts/random_id fields survive). Missing:

1. **State swallowed**: pollUser keeps pts/date/qts in locals; only reads `diff['state']`. Never reads `intermediate_state` (differenceSlice → refetches same window forever), no `differenceTooLong` reset, drops `new_encrypted_messages` (qts) entirely, no seq, no `getChannelDifference` (channel pts unsequenced). No getPts()/cursor accessor or persistence hook — upper layer can't resume or observe progression.
2. **No gap/resync events**: upper layer can't learn ordering broke → can't invalidate a per-chat await.
3. **No backpressure contract**: `handle(): void` is fire-and-forget; a slow sink silently stalls the loop, a rejected one drops nothing/acknowledges nothing.
4. **Event context thin**: `TelegramUpdateReceived` carries only `update_id`/botToken (Bot-API shape); no account id/source kind, so a user-account update is indistinguishable from a bot's.

## Verdict

Yes — per-chat await, stream ordering, action-history correlation are correctly NOT the low level's job. Minimal additions: (a) expose pts/qts/seq/date + channel_id per emitted update and cursor getters/persist hook; (b) emit GapDetected/Resynced/TooLong events; (c) finish the getDifference state machine (slice, tooLong, qts messages) + channelDifference path or per-channel pts passthrough; (d) ack-returning sink (`handle(): bool`) for explicit backpressure; (e) widen the event with source type/account id. Then the upper layer can build everything Madeline's EventHandler builds.
