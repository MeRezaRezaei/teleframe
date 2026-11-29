# Research: The gap-detection and gap-repair protocol (Round 2)

**Date:** 2026-10-17
**Scope:** the *procedure* — how a correct client detects that it has a hole and fills it. Round 1 (`2026-10-17-research-delivery.md` §1) established the **guarantee tables**; this document establishes the **algorithm**, and the identity table the repair depends on.
**Method:** captures already on disk in `.firecrawl/` plus one targeted gap-fill. Every claim cites a capture filename or a URL. Anything not sourced is marked **UNSOURCED**. Telegram's exact wording is quoted for every normative statement.

---

## 0. Provenance

### 0.1 Read on disk (not re-scraped)

| Capture | Used for |
| --- | --- |
| `.firecrawl/core-updates.md` (60 786 B) | §1, §2, §4. This is the live page — it contains `#fetching-state`, `#pts-checking-and-applying`, `#seq-checking-and-applying`, `#recovering-gaps`, `#recovering-gaps-for-very-old-messages`, `#example-implementations`. |
| `.firecrawl/tg-updates.getState.md` | `updates.state#a56c2a3e pts:int qts:int date:int seq:int unread_count:int = updates.State;` and `updates.getState#edd4882a = updates.State;` |
| `.firecrawl/tg-updates.getDifference.md` | the four `updates.Difference` variants and the `getDifference` parameter table |
| `.firecrawl/L3-updates.md` (= `tg-updates.md`) | `random_id` server-side dedup wording (§3) |
| `.firecrawl/core-datacenter.md` | parallel sessions, `(auth_key_id, session_id)` |
| `.firecrawl/gap/mtproto-description.md` | `msg_id` monotonicity, content-related resend |
| `/tmp/gr-bots-getupdates.md` (762 KB, this round) | Bot API `Update`, `getUpdates`, `setWebhook` |

### 0.2 Gap-fill run this round

| URL | Result |
| --- | --- |
| `https://core.telegram.org/api/updates-difference` | ❌ **404.** Telegram answers HTTP **200** with a `Page not found` body — a status check alone does not catch it. **This page does not exist.** The difference protocol is documented *inside* `api/updates#recovering-gaps`, which is where §2 is sourced from. Noted and moved on. |
| `https://core.telegram.org/bots/api#getupdates` | ✅ 762 KB (whole API page). `getUpdates` is at `#getupdates`. |

`api/datacenter` and `mtproto/description` were **not** re-scraped — `core-datacenter.md` and `gap/mtproto-description.md` already exist and are byte-complete.

### 0.3 One correction to the round-1 brief

The brief states our repo has "a 60-second in-process TTL window". **It does not.** `src/Teleframe/Bus/UpdateDedup.php:20` reads `private const TTL_SECONDS = 3600; // 1 hour`, and the store is **Redis**, not in-process:

```php
$this->redis->hset($key, $updateHash, '1');
$this->redis->expire($key, self::TTL_SECONDS);
```

Two consequences that matter for the repair design, both analysed in §5:

- the class is still **unwired** (`grep -rn UpdateDedup src/` matches only its own declaration), and
- `expire()` is re-armed on **every** `mark()`, so the TTL is refreshed for the whole hash, not per field. Field lifetime = 1 hour of *account-wide* silence, not 1 hour after that field was written. One quiet hour wipes the entire dedup memory atomically.

---

## 1. The gap-detection contract

### 1.1 Which sequence is authoritative per scope

The whole contract is one sentence, and it is the sentence round 1 already quoted (guarantee **A**) — this document takes it as the *premise* and works forward:

> "In order to apply all updates in precise order and to guarantee that no update is missed or applied twice there is `seq` attribute in `Updates` constructors, and `pts` (with `pts_count`) or `qts` attributes in `Update` constructors. The client must use those attributes values in combination with locally stored state to correctly apply incoming updates."
> — `core.telegram.org/api/updates#event-sequences` · `core-updates.md`

The authority tree — Telegram's own list, verbatim:

> "To recap, the client has to take care of the integrity of the following sequences to properly handle updates:
> * Updates sequence (seq)
>   * Common message box sequence (pts)
>   * Secondary event sequence (qts)
>   * Channel message box sequence 1 (pts)
>   * Channel message box sequence 2 (pts)
>   * Channel message box sequence 3 (pts)
>   * and so on..."
> — `api/updates#message-related-event-sequences` · `core-updates.md`

| Scope | Authoritative counter | Increment | Read from | Source |
| --- | --- | --- | --- | --- |
| Whole account | `seq` (with `date`) | `local_seq + 1` | `updates` / `updatesCombined` constructor (`seq_start` … `seq`) | `#updates-sequence` · `core-updates.md` |
| Common message box (all private chats + basic groups of one account) | `pts` (+ `pts_count`) | `local_pts + pts_count` | each `Update` carrying `pts` | `#pts-checking-and-applying` |
| Secondary box (secret chats, certain bot events) | `qts` | `local_qts + 1` | each `Update` carrying `qts` | `#qts-secret-chats-amp-bots` |
| Each channel / supergroup | `pts` (+ `pts_count`) | `local_pts + pts_count` | each `Update` carrying `pts` | `#message-related-event-sequences` |
| Per-chat (basic groups, group calls) | `version` | — | "used similarly to `pts`/`qts` values to deduplicate/update outdated chat information" | `#version-checking-and-applying` |
| e2e conference blockchain | `next_offset` | — | "used similarly to `pts` values to deduplicate incoming blocks" | `#next_offset-checking-and-applying` |

Critical scoping fact, quoted:

> "All boxes are completely independent, and each pts sequence is tied to just one box (see below)."
> — `#message-related-event-sequences` · `core-updates.md`

**Consequence:** a single scalar `pts` is a bug. A correct client holds `pts` per message box — one for the common box, one per channel — plus one `qts` plus one `seq`/`date` pair. A high-water mark on any *other* axis is not a substitute.

### 1.2 What "in sync" means

In sync is defined **per sequence**, by an arithmetic identity, not by a heuristic. Three separate identities:

**`pts` (message box):**
> "If `local_pts + pts_count === pts`, the update can be applied.
> If `local_pts + pts_count > pts`, the update was already applied, and must be ignored.
> If `local_pts + pts_count < pts`, there's an update gap that must be filled."
> — `#pts-checking-and-applying` · `core-updates.md`

The reason the identity holds, stated by Telegram:
> "`pts` indicates the server state **after** the new channel message events are generated
> `pts_count` indicates the number of events in the new channel update
> The server state **before** the new channel message event was generated has to be: `pts_before = pts - pts_count = 131`, which is, in fact, equal to our local state."
> — `#pts-checking-and-applying` · `core-updates.md`

So "in sync" for a message box means: **the counter you hold is exactly the server's counter at the moment before this update's events were generated.** Equality, not `>=`, not "close enough".

**`qts` (secondary):** the identical algorithm, with a simplification:
> "The same algorithm used to apply `pts` updates is also used for secret chats and certain bot updates, but there is a `qts` instead of `pts`, and events are never grouped, so `qts_count` is always equal to 1 (and for this reason, this redundant field is not present in updates)."
> — `#qts-secret-chats-amp-bots` · `core-updates.md`

A client that reads `qts` and adds `1` is correct. A client that looks for `qts_count` on the wire will never find it.

**`seq` (Updates sequence):** four cases, quoted in full:
> "If `seq_start === 0`, the updates can be applied: this is a special case for updates that aren't ordered and should just be applied immediately.
> If `local_seq + 1 === seq_start`, the updates can be applied.
> If `local_seq + 1 > seq_start`, the updates were already applied, and must be ignored.
> If `local_seq + 1 < seq_start`, there's an updates gap that must be filled (updates.getDifference must be used as with common and secret event sequences)."
> — `#seq-checking-and-applying` · `core-updates.md`

and the state write-back, which is easy to miss:
> "If the updates were applied, local _Updates state_ must be updated with `seq` (unless it's 0) and `date` from the constructor.
> For all the other _Updates_ type constructors there is no need to check `seq` or change a local state."
> — `#seq-checking-and-applying` · `core-updates.md`

Two traps in that block: `seq_start === 0` must **not** be treated as a gap and **must not** be written back (a `0` is a sentinel, not a counter); and only `updates` / `updatesCombined` participate — `updateShort`, `updateShortMessage`, `updateShortSentMessage`, `updateShortChatMessage`, `updatesTooLong` do **not** carry `seq` and must not be checked against it.

### 1.3 Gap vs reorder vs duplicate — and the 0.5-second tolerance

The three signals are **distinguished by arithmetic, not by inspection**:

| Signal | Arithmetic | Meaning | Action |
| --- | --- | --- | --- |
| **In sync** | `local + count === pts` (or `local_seq + 1 === seq_start`) | contiguous | apply, then write `pts` / `seq`+`date` |
| **Duplicate** | `local + count > pts` (or `local_seq + 1 > seq_start`) | already applied | **ignore** — do not repair, do not dispatch |
| **Gap** | `local + count < pts` (or `local_seq + 1 < seq_start`) | events missed | **wait ≤0.5 s**, then repair |

Telegram's own words for the duplicate case, because "duplicate" is the one people mis-handle:
> "Since `local_pts + pts_count > pts` (`133 > 132`), the update is skipped because we've already handled this update (in fact, our current `local_pts` was set by this same update, and **it was resent twice** due to network issues or other issues)."
> — `#pts-checking-and-applying` · `core-updates.md`

And for the gap case:
> "Since `local_pts + pts_count < pts` (`137 < 140`), this means that updates were missed, and the gap must be recovered."
> — `#pts-checking-and-applying` · `core-updates.md`

**The reorder tolerance — quoted in full, and it is the load-bearing sentence of this entire document:**

> "Loss of sync: a gap was found in **seq** / **pts** / **qts** / **version** (as described above). Note that it may be useful to wait **up to 0.5 seconds** in this situation, as the missing updates may have been simply reordered by the server, and may arrive shortly after, filling the gap. If the gap is not filled within 0.5 seconds by another incoming update, proceed with the manual gap filling logic."
> — `#recovering-gaps` · `core-updates.md`

Read this precisely, because it is weaker than it looks and round 1 already flagged the weakness:

- Telegram says **"it may be useful to wait"** — a recommendation, not a guarantee, and not a bound on how late a reorder may arrive. There is **no** statement anywhere that no packet is ever delayed past 0.5 s.
- The 0.5 s is a **heuristic deferral window**, not an ordering guarantee. It buys the reordered packet a chance to close the hole so that the common case costs no RPC.
- It is documented for `seq` / `pts` / `qts` / `version` **only**. It is *not* stated for `next_offset`, for channel `pts`, or for the Bot API.

The correct implementation of the tolerance: on detecting `local + count < pts`, **park the offending update and continue reading the socket** for up to 0.5 s. If an update arrives that satisfies `local + count === pts`, the hole was a reorder — resume, and the parked update is now *either* contiguous or already applied. If 0.5 s elapses with the hole still open, run the repair in §2. **Do not block the read loop**, or you will convert a reorder into a real gap by causing a socket backlog. This is the concrete mechanism behind the postponement rule in §2.5.

---

## 2. The repair procedure, step by step

### 2.0 When repair is mandatory — the seven triggers

Telegram enumerates them; quoting the list because "repair on gap" alone under-specifies the job (a client that only repairs on a detected gap still misses every offline period):

> "Manually obtaining updates through the above methods is required in the following situations:
> * **On startup**, _only_ updates.getDifference should be called, to fetch updates received while the client was offline (preferably with some flags to reduce server load, see the method's docs). updates.getChannelDifference does _not_ have to be manually called for all channels on startup. Instead, updates.getChannelDifference will be automatically triggered (only for channels that need catching up) by a set of updateChannelTooLong updates that will be returned by the updates.getDifference call.
> * **Loss of sync**: a gap was found in seq / pts / qts / version (as described above). …
> * **Session loss on the server**: the client receives a new session created notification. This can be caused by garbage collection on the MTProto server or a server reboot.
> * **Incorrect update**: the client cannot deserialize the received data.
> * **Incomplete update**: the client is missing data about a chat/user from one of the shortened constructors, such as updateShortChatMessage, etc.
> * **Long period without updates**: no updates for 15 minutes or longer.
> * **The server requests the client to fetch the difference** using updateChannelTooLong or updatesTooLong."
> — `#recovering-gaps` · `core-updates.md`

Three of these are routinely forgotten and each one is a silent data-loss bug: **startup**, **15 minutes of silence**, and **new-session-created**. The 15-minute rule means an idle consumer must schedule its own resync; there is no incoming packet to tell it.

### 2.1 Establish the baseline — `updates.getState`

Only needed when there is **no** usable local state (first login, `differenceTooLong`, state loss). Signature and return type:

```
updates.getState#edd4882a = updates.State;
updates.state#a56c2a3e pts:int qts:int date:int seq:int unread_count:int = updates.State;
```
— `core.telegram.org/method/updates.getState` · `tg-updates.getState.md`

Telegram's warning about what this is, quoted — it is **not** a history checkpoint:

> "The _common_ update state is represented by the `updates.State` constructor. When the user logs in for the first time, a call to `updates.getState` has to be made to store the latest update state (**which will not be the absolute initial state, just the latest state at the current time**). The common update state can also be fetched from `updates.differenceTooLong`."
> — `#fetching-state` · `core-updates.md`

**Reading that bold clause as the operational rule: `getState` silently declares everything before "now" to be unrecoverable.** It is not a repair — it is a **scope reduction**. Never call it to "fix a gap"; call it only when you have *already* lost the ability to diff, because it converts "I missed updates" into "I will never see updates again."

The same section names where each state lives, and this is the map a client must persist:

> "The _channel update state_ is represented simply by the `pts` of the event sequence: when first logging in, the initial channel state can be obtained from the `dialog` constructor when fetching dialogs, from the full channel info, or it can be received as an updateChannelTooLong update.
> The _secondary update state_ is represented by the `qts` of the secret event sequence, it is contained in the `updates.State` of the _common update state.
> The _Updates sequence state_ is represented by the `date` and `seq` of the _Updates sequence_, it is contained in the `updates.State` of the _common update state."
> — `#fetching-state` · `core-updates.md`

### 2.2 Issue `updates.getDifference`

```
updates.getDifference#19c2f763 flags:# pts:int pts_limit:flags.1?int
    pts_total_limit:flags.0?int date:int qts:int qts_limit:flags.2?int
    = updates.Difference;
```
— `core.telegram.org/method/updates.getDifference` · `tg-updates.getDifference.md`

All of `pts`, `date`, `qts` are **required and non-conditional** — they come straight from the persisted `updates.State`. You cannot diff a channel through this method (that is `getChannelDifference`), and you cannot ask for the `seq`/`date` slice alone. `date` is an input, not a filter: it is the same `date` you stored under §1.2.

Limit guidance, quoted:
> "For performance reasons and for a better user experience, clients can specify the number of updates to be returned by each call during pagination using the `pts_total_limit` parameter of updates.getDifference and `limit` parameter for updates.getChannelDifference.
> It is recommended to use a limit equal to `10-100` for channels and `1000-10000` otherwise."
> — `#recovering-gaps` · `core-updates.md`

`pts_total_limit` is **not** a page size — it is a refusal valve, and its own description is explicit:
> "For fast updating: if provided and `pts + pts_total_limit < remote pts`, updates.differenceTooLong will be returned. Simply tells the server to not return the difference if it is bigger than `pts_total_limit`. If the remote pts is too big (> ~4000000), this field will default to 1000000"
> — `#getdifference` parameters · `tg-updates.getDifference.md`

This is the *manual-refresh* valve (avoid diffing on a 3-million-event backlog), distinct from the automatic `differenceTooLong` of §2.6.

### 2.3 Branch on the result — the four variants

```
updates.differenceEmpty#5d75a138 date:int seq:int = updates.Difference;
updates.difference#f49ca0 new_messages:Vector<Message> new_encrypted_messages:Vector<EncryptedMessage>
    other_updates:Vector<Update> chats:Vector<Chat> users:Vector<User>
    state:updates.State = updates.Difference;
updates.differenceSlice#a8fb1981 new_messages:Vector<Message> new_encrypted_messages:Vector<EncryptedMessage>
    other_updates:Vector<Update> chats:Vector<Chat> users:Vector<User>
    intermediate_state:updates.State = updates.Difference;
updates.differenceTooLong#4afe8f6d pts:int = updates.Difference;
```
— `core.telegram.org/method/updates.getDifference` · `tg-updates.getDifference.md`

The one thing to notice, and it is the structural asymmetry that breaks naive implementations: **`difference` carries `state`; `differenceSlice` carries `intermediate_state`.** They are different fields on different constructors. A client that reads `$result->state` unconditionally gets `null` on every paginated page after the first.

| Variant | Meaning | Next action |
| --- | --- | --- |
| `updates.differenceEmpty` | nothing to catch up on | persist `date` + `seq`; done, loop closed |
| `updates.difference` | complete; carries terminal `state` | apply, persist `state`; **loop ends** |
| `updates.differenceSlice` | truncated; carries `intermediate_state` | apply, persist `intermediate_state`; **re-call with it as the current state**; loop continues |
| `updates.differenceTooLong` | local state predates the box | handle per §2.6 |

### 2.4 Applying the diff — the ordering that is not optional

`new_messages`, `new_encrypted_messages`, `other_updates` arrive as three **separate vectors**, plus `chats` and `users` entity dictionaries. Applying them in the wrong order produces a database that references entities it has not yet stored.

The correct apply order, derived from the constructor layout and the entity dictionaries in `core-updates.md`:

1. **Upsert `users` and `chats` first.** Both vectors are entity dictionaries required to resolve `Message.from_id`, `Message.peer_id`, and `UpdateNewChannelMessage`. Resolving them before they are inserted yields dangling foreign keys or forced placeholder rows.
2. **Apply `other_updates` (non-message-box updates).** Per `#update-handling`, "the client needs to walk through all of the nested Update objects and check if they belong to any of message box sequences (have `pts` or `qts` parameters). **Those updates need to be handled separately** according to corresponding local state." So `other_updates` splits again into two populations: those carrying `pts`/`qts` (§1.2 arithmetic) and those that do not (`updateConfig`, `updateUserTyping`, presence, etc. — no counter, apply unconditionally).
3. **Apply `new_messages`,** then `new_encrypted_messages`. Message `id` is the primary key here, and Telegram says so:
   > "simply storing messages to the DB, using message ID (common message box) or peer ID+message ID (channel message boxes, secret chats) as primary key."
   — `#recovering-gaps` · `core-updates.md`
4. **Advance the local state** to the `state` / `intermediate_state` — and this is the durability boundary, see §2.3 note and §5 R-6.

Order (1) before (3) is not stylistic. `difference` is delivered with entity dictionaries precisely because the messages are not self-contained; a client that applies messages first has no way to hydrate `from_id`.

### 2.5 The postponement rule — and why the repair cannot run on the read loop

> "Implementations also have to take care to **postpone updates received via the socket while filling gaps** in the event and Update sequences, **as well as avoid filling gaps in the same sequence**."
> — `#example-implementations` · `core-updates.md`

Two obligations, both commonly broken:

- **Postpone socket updates during the repair.** The repair is a multi-RPC round trip (§2.3 pagination loop). If the read loop keeps dispatching while the repair runs, the repair's own `state` write-back races with newer passive updates and the state goes **backwards**. The queue must be drained and parked for the duration.
- **Never fill two gaps in the same sequence concurrently.** Two concurrent repairs against one `pts` space both diff from the same stale baseline, and the second write-back discards the first's progress.

Telegram's suggested mechanism is structural rather than locking-based:
> "An interesting and easy way this can be implemented, instead of using various locks, is by running background loops."
> — `#example-implementations` · `core-updates.md`

### 2.6 `differenceTooLong` — when the hole is bigger than the box

`pts` is a bounded ring; when the local state has fallen off the back, the difference is unfetchable and the server refuses rather than lying:

> "The various message boxes (the common message box, channel message boxes, etc) have a fixed `size`: the exact size of message boxes is a server-side implementation detail that clients should not rely on, but it is usually very large, 100000 for channels and 5000000 for the common message box.
> Very old messages with a `pts < (latestPts - size)` will be deleted from a message box and will not be fetchable anymore using updates.getChannelDifference/updates.getDifference: invoking those methods with a `pts < (latestPts - size)` will return an updates.channelDifferenceTooLong/updates.differenceTooLong constructor, and clients have to handle this by **re-fetching the latest state for that message box and re-starting fetching updates from that state**, and filling any gaps in older messages manually by using channels.getMessages and messages.getMessages, if necessary."
> — `#recovering-gaps-for-very-old-messages` · `core-updates.md`

The operational reading: `differenceTooLong` is **unrecoverable loss, and the only correct response is to declare the loss and move forward** — refetch state, resume from "now", and backfill history separately **only if** the consumer actually needs it. Critically, the doc then draws the line that stops a naive client from fabricating data:

> "With the normal gap filling logic with getChannelDifference/getDifference, it's enough to simply store the last known PTS, and request new updates by passing that PTS to getDifference, eventually paginating through updates until the client catches up. … there's no need to worry if gaps in the message ID sequence are encountered in the local message database, as it's guaranteed that getDifference will deliver all relevant updates needed to fill the message database, and **message ID gaps are caused (for example) by deleted messages, and must not be 'filled'**."
> — `#recovering-gaps-for-very-old-messages` · `core-updates.md`

So: **a hole in `pts` is repairable; a hole in message `id` is not a defect and must never be backfilled** unless you have independently proven it came from a `differenceTooLong`. Backfilling on every `id` gap is how you resurrect deleted messages.

### 2.7 The channel variant, in brief

`updates.getChannelDifference` is per-channel and driven by `final`, not by a slice constructor:

> "To fetch the updates difference of a channel, updates.getChannelDifference is used. If the difference is too large to be received in one request, the `final` flag of the result is **not** set … The intermediate status, represented by the **pts**, must be saved on the client and the query must be repeated, using the intermediate status as the current status."
> "Do not re-invoke updates.getChannelDifference if the returned difference is `final`, unless the user has opened the channel/supergroup."
> — `#recovering-gaps` · `core-updates.md`

Two structural differences from the common path: (a) the intermediate marker is a **bare `pts`**, not a full `updates.State`, so only the channel's own counter advances — `seq`/`date`/`qts` are untouched; (b) on startup you do **not** walk all channels. Quote again, because this is where a naive fan-out client burns thousands of RPCs:

> "updates.getChannelDifference does _not_ have to be manually called for all channels on startup. Instead, updates.getChannelDifference will be automatically triggered (only for channels that need catching up) by a set of updateChannelTooLong updates that will be returned by the updates.getDifference call."
> — `#recovering-gaps` · `core-updates.md`

The client must therefore **persist which channels came back `updateChannelTooLong` and schedule a diff for exactly those** — deriving that set from `getDifference`'s response is the whole mechanism.

---

## 3. What identity is actually available, per layer

**This is the table the fix depends on.** "Stable across retransmit" means: if Telegram delivers the same logical event twice, is this identifier identical both times? Only such an identifier can be a dedup key — an identifier that changes on retransmit dedups nothing.

| Layer | Identifier | Stable across retransmit? | Monotonic? | Usable as a dedup key? | Source |
| --- | --- | --- | --- | --- | --- |
| **Bot API update** | `update_id` | ✅ **Yes** — "Bot API guarantees that an update about the same event will be received with a fixed `update_id` until its delivery isn't confirmed" (round-1 guarantee **C**, from `levlam`/`tdlib/telegram-bot-api#126`) | ⚠️ **No.** "Update identifiers start from a certain positive number and increase sequentially… **If there are no updates for at least a week, then identifier of the next update will be chosen randomly instead of sequentially.**" | ✅ **Yes, as a membership test.** ❌ **No as a high-water mark** — `update_id > last_seen` breaks after one idle week | `bots/api#update` · `bots/api#getupdates` · round 1 §1.1 |
| **Bot API update** | `Update` payload hash | ❌ No | ❌ No | ❌ **No** — two genuinely distinct events can hash identically under truncation; two deliveries of one event differ if the envelope changed | derived; **UNSOURCED** as a Telegram property |
| **Bot API message** | `message_id` + `chat_id` | ✅ Yes | ✅ Per chat | ✅ Yes — "Editing a message does not change its ID" | `#message-id-sequences` · `core-updates.md` |
| **MTProto update (common box)** | `pts` (+`pts_count`) | ✅ Yes — it is the event's position, not its content | ✅ Yes, per box | ✅ As a **counter**, not a key. `pts` alone is not unique: `updateDeleteMessages` carries several events in one `pts` window | `#pts-checking-and-applying` · `core-updates.md` |
| **MTProto update (secondary)** | `qts` | ✅ Yes | ✅ Yes | ✅ As a counter. "events are never grouped, so `qts_count` is always equal to 1" — so `qts` **is** unique per event here | `#qts-secret-chats-amp-bots` · `core-updates.md` |
| **MTProto update (seq)** | `seq` | ✅ Yes | ✅ Yes, account-wide | ✅ As a counter | `#seq-checking-and-applying` · `core-updates.md` |
| **MTProto message** | message `id` | ✅ Yes | ⚠️ **Per-sequence only.** Common sequence: "Monotonically increasing, applies to all Message constructors located in private chats and basic groups"; channel: "Each channel/supergroup has its own sequence" | ✅ Excellent PK — **but** common-sequence ids "will **not** be the same for different accounts", so a shared DB needs `(account_id, message_id)` | `#message-id-sequences` · `core-updates.md` |
| **MTProto message** | message `date` | ✅ Yes | ⚠️ Second-resolution, not a sequence — "it's guaranteed that getDifference will deliver all relevant updates", but two events can share a second | ❌ **No.** Round-1 §2: "Not a sequence." | `#message-id-sequences` · `core-updates.md` |
| **Secret chat message** | `random_id` | ✅ Yes | ❌ **Explicitly not:** "**Not** monotonically increasing: each secret chat message … is uniquely identified by its `random_id`, a completely random 64-bit long integer chosen by the sender." | ✅ For secret chats **only** — and ordering comes from `seq_no`, not the id: "ordering of secret chat messages is guaranteed by the sequence number, not the message ID" | `#message-id-sequences` · `core-updates.md` |
| **Outgoing call** | `random_id` | ✅ Yes — server-side, permanent | ❌ Random | ✅ **Server-side only.** "`random_id` is also used by the server to deduplicate method calls… from any session of the current account at any time in the past (**used `random_id`s stored by the server do not expire**)". **A client cannot rely on this for inbound updates** — it dedups *its own* calls | `L3-updates.md:405` |
| **MTProto wire** | `msg_id` | ✅ Yes | ⚠️ **Per session only** — "A (time-dependent) 64-bit number used uniquely to identify a message **within a session**… Client message identifiers must increase monotonically (**within a single session**)" | ⚠️ Only per `(auth_key_id, session_id)`. Never comparable across parallel sessions | `mtproto/description#message-identifier-msg-id` · `gap/mtproto-description.md` |
| **MTProto wire** | `msg_seqno` | ✅ Yes | ⚠️ Per session | ⚠️ Same trap as `msg_id` | `gap/mtproto-description.md` |
| **Persisted row** | `(account_id, seq, position)` | ✅ Yes — it is *our* primary key | ⚠️ `seq` is monotonic **per account**; `position` disambiguates within one `seq` | ✅ **Yes** — and this is the axis the repo already chose (`docs/decisions.md` D-039…D-044: the bus entry carries the row key, not a payload) | `AGENTS.md` hard rules · `docs/decisions.md` |
| **Bus entry** | the row key `(account_id, seq, position)` | ✅ Yes | ⚠️ Inherits `seq`'s scope | ✅ Yes — but **only within one account's stream**. It is not globally unique, so a consumer shared across accounts **must** scope by `account_id` | `AGENTS.md` hard rules |

### 3.1 The two lines that decide the design

1. **`update_id` is the only identifier in the entire stack that Telegram explicitly promises keeps its value across a retransmit** — and it is only monotonic *conditionally*. Every other identifier is either scoped to a session, scoped to a box, explicitly non-monotonic (`random_id` for secret chats), or not a sequence at all (`date`).
2. **On the MTProto side there is no per-event unique key at all for the common box.** `pts` identifies a *position*, and `updateDeleteMessages` packs `pts_count` events behind one `pts`. So MTProto dedup **cannot** be a membership test on an identifier — it must be a membership test on the **counter identity** `(box, pts, pts_count)` combined with the §1.2 arithmetic. This is the structural reason our unwired `UpdateDedup`, keyed on a payload hash, cannot be the fix.

---

## 4. Ordering: what is and is not guaranteed

| Boundary | Guaranteed? | Exact wording / source |
| --- | --- | --- |
| Within one `Updates` packet, message-box updates | ⚠️ **By counter, not by arrival** — order is recoverable from `pts`, not asserted | `#event-sequences` · `core-updates.md` |
| Within one chat | ✅ **Yes, via message ID** — "Message IDs are also used to **order messages in chats** (except for secret chat messages, where the `seqno` is used instead)" | `#message-id-sequences` · `core-updates.md` |
| Within a secret chat | ✅ Yes, but via a **different** field — "ordering of secret chat messages is guaranteed by the [sequence number], not the message ID" | `#message-id-sequences` · `core-updates.md` |
| Across chats / across message boxes | ❌ **No.** "All boxes are completely independent" — no ordering relation between two boxes exists to assert | `#message-related-event-sequences` · `core-updates.md` |
| Across dates / wall-clock | ❌ **No.** `date` is a packet timestamp, not a sequence — round 1 §2: "Not a sequence." Server clock and client clock are independent; **UNSOURCED** whether `date` is server- or client-derived per packet | `#message-id-sequences` · `core-updates.md` |
| Across MTProto sessions | ❌ **No, and worse than unordered** — "each update will be delivered via only **one** of the currently active sessions, **chosen randomly**" | `#event-sequences` · `core-updates.md` |
| Bot API, within a `getUpdates` response | ✅ Yes — the array is the queue in order | `bots/api#getupdates` |
| Bot API, across responses | ⚠️ Sequence is recoverable **by `update_id`**, "should they get out order" — the doc's own phrasing admits they can | `bots/api#update` |
| Bot API, grouped types | ❌ **No, and it is documented as a delay:** `message_reaction_count` — "The updates are grouped and **can be sent with delay up to a few minutes**" | `bots/api#update` |
| Bot API, everything else | ✅ "you will receive JSON-serialized Update objects" — with `allowed_updates` as the only documented filter: "this parameter doesn't affect updates created before the call to getUpdates, so unwanted updates may be received for a short period of time" | `bots/api#getupdates` |

**The headline:** ordering is a property you *reconstruct from counters*, never one you *receive*. And across accounts, across sessions, and across wall-clock, no relation exists at all — so any consumer that assumes "row order = event time" across scopes is wrong.

---

## 5. Falsifiable rules, and the failure mode of each

Each rule is written so that breaking it produces a **specific, observable** wrong behaviour. A rule you cannot break is not a rule.

**R-1 — Persist the counter state (`pts` per box, `qts`, `seq`, `date`) durably, per account, keyed by `(account_id, box_id)`.**
*Breaks as:* on restart the client re-enters with no baseline, calls `getState`, and every update generated while it was down is **permanently unrecoverable** — silently, with no error. Telegram warned about exactly this: `getState` stores "the latest state at the current time".

**R-2 — Treat `update_id` as a membership test, never as `> last_seen`.**
*Breaks as:* after **seven days** with no updates — "identifier of the next update will be chosen randomly instead of sequentially" — a watermark drops every update until the random id passes the old mark. Typically **7 days of total silence for that bot.** This is the single worst failure in the list because it is *undetectable* until someone reports missing messages.

**R-3 — Honour the ≤0.5 s reorder window: on `local + count < pts`, park and keep reading for up to 0.5 s before repairing.**
*Breaks as:* the common case — a merely reordered packet — triggers a full `getDifference` RPC storm. It also corrupts state: a repair whose write-back lands after the reordered packet has already advanced `pts` sets the counter **backwards**, and the next real update is then misread as a duplicate and dropped.

**R-4 — Never repair on the read loop; postpone socket updates for the repair's duration, and never run two repairs against one sequence concurrently.**
*Breaks as:* concurrent repairs race on the state write; the loser overwrites the winner's progress, and the *paginated* loop silently restarts from a stale baseline. Sourced directly: "postpone updates received via the socket while filling gaps … as well as avoid filling gaps in the same sequence."

**R-5 — On `updates.differenceSlice`, persist `intermediate_state` and re-call `getDifference` with it before the next page. Durably — not in memory.**
*Breaks as:* this is the persistence requirement that matters most. `differenceSlice` is the *only* result carrying the cursor for the next page, and the cursor for the *last* page you processed is the difference between "you can resume" and "you cannot". Losing it does **not** produce an error — it produces a diff loop that re-fetches from a stale `pts`, re-delivering pages you already applied (so every message re-fires downstream) *and* skipping the ones between. §5.1 below states this as the single most important persistence requirement.

**R-6 — Read `state` from `updates.difference` and `intermediate_state` from `updates.differenceSlice`. They are different fields on different constructors.**
*Breaks as:* a client reading `->state` unconditionally gets `null` on every page after the first and either crashes or persists `null`, which then reads as a gap on the next packet — an infinite repair loop.

**R-7 — Apply `users` and `chats` before applying `new_messages` / `other_updates`.**
*Breaks as:* dangling `from_id` / `peer_id` references, or placeholder rows that never reconcile. The entity dictionaries are in the same constructor for exactly this reason.

**R-8 — On `updates.differenceTooLong`, re-fetch state, resume from "now", and backfill history only via `messages.getMessages` / `channels.getMessages` — never by filling message-ID holes.**
*Breaks as:* **resurrecting deleted messages.** "message ID gaps are caused (for example) by deleted messages, and must not be 'filled'." A message-`id` hole is not a delivery defect and repairing it corrupts the record.

**R-9 — Derive the channel-repair set from `updateChannelTooLong` updates inside the `getDifference` response. Do not fan out over all channels.**
*Breaks as:* an unbounded RPC burst on startup, one `getChannelDifference` per joined channel, against the exact method Telegram says "does _not_ have to be manually called for all channels on startup".

**R-10 — Schedule your own resync after 15 minutes of silence. Silence is a trigger, not an absence of triggers.**
*Breaks as:* a consumer that only reacts to arriving packets never resyncs a quiet account — and then cannot distinguish "quiet" from "the 15-minute silent gap has become an unrecoverable one." Source: "Long period without updates: no updates for 15 minutes or longer."

**R-11 — Treat `msg_id` as per-`(auth_key_id, session_id)`. Never compare it across sessions.**
*Breaks as:* with parallel sessions, a retransmit on session B carries a `msg_id` unrelated to session A's space, so a global high-water mark drops live traffic. Round 1 §2.1 called this "the single most common MTProto client bug".

**R-12 — On the MTProto side, dedup by counter identity `(box, pts, pts_count)` under the §1.2 arithmetic — never by a payload hash.**
*Breaks as:* a hash-keyed dedup is not a membership test at all. Two distinct events with similar payloads collide and one is **silently dropped**; one event delivered with a differing envelope is delivered **twice**. This is the specific defect in `src/Teleframe/Bus/UpdateDedup.php` — it takes a caller-supplied `string $updateHash` and stores it in a Redis hash, with no reference to `pts`, `qts`, `seq`, or any box identity. On the MTProto common box, **no per-event unique key exists**, so a hash is the only thing a caller can reach for, and it is the wrong thing (§3.1).

**R-13 — A dedup store's retention must exceed the longest possible retransmit interval, not a convenient constant.**
*Breaks as:* dedup memory lapses, and a retransmit after the lapse is re-processed. For Bot API, the wall is **24 hours**: "Incoming updates are stored on the server until the bot receives them either way, but they will not be kept longer than 24 hours" — a webhook that failed for 10 hours and succeeded on retry replays inside that window. **The current `TTL_SECONDS = 3600` is 24× short**, and because `expire()` is re-armed on every `mark()`, the real failure is sharper: one hour of *account-wide* silence wipes the entire store at once — which is precisely the idle-then-retransmit case dedup exists for.

**R-14 — Scope every persisted identity by `account_id`.**
*Breaks as:* two accounts' common-box message `id`s collide — "Message IDs from the common sequence will **not** be the same for different accounts". A single shared consumer silently conflates two tenants' messages.

### 5.1 The single most important persistence requirement

> **Persist `intermediate_state` on every `updates.differenceSlice` — durably, before the next page is requested.**

It is the only cursor in the protocol that exists **nowhere else**. `difference` gives a terminal `state`; `differenceSlice` gives an `intermediate_state` and nothing else. There is no way to recompute it, and no `getDifference` parameter can express "resume page N". Lose it and the repair is not merely slow — it is **unresumable**, and it resumes from a baseline that is now behind both the server *and* whatever you already applied, which duplicates the pages you did apply and skips the pages in between. The rest of the state tuple (`pts`, `qts`, `seq`, `date`) is recoverable from the server on the next `getDifference`. This one is not.

Note the asymmetry with the Bot API, which has no equivalent: `offset` is a single scalar, and "An update is considered confirmed as soon as `getUpdates` is called with an _offset_ higher than its _update_id_" — so a Bot API client holds one resumable cursor, whereas an MTProto client holds a tuple that must be advanced **per slice, mid-pagination**. That asymmetry is why "dedup the payload" was the tempting shortcut and why it is wrong.

---

## 6. What this document does **not** establish

- **UNSOURCED:** whether `date` on `updates`/`updatesCombined` is a server or client wall-clock reading, and therefore whether cross-process date comparison is meaningful. The docs call it only "date".
- **UNSOURCED:** whether the ≤0.5 s reorder window extends to channel `pts` and to `next_offset`. It is documented for "seq / pts / qts / version" only.
- **UNSOURCED:** any per-event unique identifier for the MTProto **common** box (§3.1 states the absence as derived from the constructor list, which is sourced; the absence itself is an inference from that list).
- **UNSOURCED:** behaviour of `intermediate_state` when the client's `date`/`seq` are **not** in step with `pts`/`qts` — the doc treats `updates.State` as one indivisible tuple but never describes a partially-stale tuple, and this is the case a multi-process consumer will actually hit.
- **`core.telegram.org/api/updates-difference` does not exist** (§0.2). Any future brief citing it should be corrected.