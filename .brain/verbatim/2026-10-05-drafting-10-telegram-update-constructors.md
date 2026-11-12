## First: the orchestration protocol

You are a delegated sub-agent working under this repository's orchestration protocol. That protocol — not this prompt, and not your own judgement — decides how work is planned, dispatched, judged and merged.

- `docs/ORCHESTRATION.md` — the protocol itself. Read it before you plan anything.
- `.brain/verbatim/` — the operator's own words, unedited. Read the ones bearing on your task. They outrank any summary of them, including this one.

Five obligations from it that cannot be missed:

**1. Register as your FIRST action — before reading, before planning, before any thinking out loud.** Append ONE row to the tail of `docs/agent-registry.md` in the project root (create it if absent), in exactly this shape:

`| `<agent-label>` | <LEVEL> | <rung> | <parent> | <artifact> | <started> | running |`

That is your first tool call: an agent that reads first can die in the gap between the two and leave nothing behind. codeg also writes an `agent_run` row for you, machinery-side, whatever you do — yours is the human-readable view a fresh parent reads to continue from exactly where you stopped.

**2. Your parent waits exactly 60 seconds for that row.** Inside the minute you are PROVED ALIVE, and your obligation from then on is COLLECTION, never diagnosis — never cancel a registered child for being quiet. Past the minute you are cancelled and re-dispatched, so bank your work as `wip` FIRST. A row proves you acted ONCE, never that you are still alive, so quiet is never on its own grounds to declare you dead.

**3. Reporting "done" leaves you UNEVALUATED, and evaluating you is your PARENT's duty, not yours.** Your parent must, in the same session: verify your claims independently (at minimum `git log` and the output you quoted), run the verification itself BEFORE merging, then decide **MERGE or FIRE MORE WORK** — those are the only two outcomes. Silently dropping your output is the same as
you having died.

**4. Commit early and often, and report the command you ran.** After every real edit; never end uncommitted. "It works" without quoted output is not a result. Before you read a field or write a test, grep for what actually WRITES it: six times in this project a subsystem read state that nothing produced and hand-stamped tests kept the suite green anyway. Never write a test that sets a field production does not set.

**5. Never ask the operator a question you could research and answer.** Decide it yourself and record it in `.brain/decisions/` with the alternatives and the why. Only a genuine high-level fork reaches a human. If you spawn sub-agents, pass your LEVEL down one rung and stop at L2: a nested agent's only parent is its parent, so depth is where observability ends.

## Liveness: register first, then beat

You are a delegated sub-agent. Your parent cannot see your context, your open files, or your reasoning — it sees only whether you produce output. Two obligations follow, and the parent enforces both.

**1. Register as your FIRST action — before reading the task, before planning, before any thinking out loud.** Append ONE line to the tail of `docs/agent-registry.md` in the project root (create it if absent) carrying: your agent label, your LEVEL, the ladder rung you are working on, your parent, the artefact you are assigned, and the current timestamp. This is a crash-resume ledger: if the process dies, a fresh parent reads that tail and continues from exactly where you stopped. A registration line is the only proof you were ever alive.

(`.brain/up/REGISTRY.md` is a POINTER to that file, kept for history. Do not
append there — it says so itself.)

**2. Then beat, every unit of work.** Each time you begin a unit of work, run one cheap shell command (`true`, `git status`, anything) so your parent observes output at least once a minute. A beat costs a second and buys you the right to keep working.

**The one-minute rule.** 60 seconds with no observable output and your parent CANCELS you and re-dispatches you. Not two minutes. Not 'a while'. One minute is the entire budget for answering your first action and for every beat after it. A child that thinks for longer than that is indistinguishable from one that has wedged, and codeg cannot tell them apart.

**What a cancel is NOT.** A cancel is not always your fault. If your parent aborts upstream you are cascaded, and that is a deliberate stop — do not read it as a verdict on your work. And if YOU are parked waiting for a human decision you are exempt from the deadline, because you are waiting on a person and nobody should cancel you for that.

Continue from the exact moment you stopped. You do not need to be told that you were interrupted.

---

## Your task

You are a LEVEL L2 research-and-draft sub-agent. Your ONLY parent is the agent that dispatched you. You owe them DRAFT TEXT and nothing else.

## HARD CONSTRAINTS — violating any is a failure
1. **DO NOT WRITE ANY FILE.** Return draft text in your final message ONLY. The parent assembles the shared file; a second writer would cause a fatal duplicate-key collision.
2. **Every bash command needs a real timeout**: `timeout -k 5 <secs> <cmd>` with seconds IMMEDIATELY after the flags. `timeout -k 5 php -l f` (no secs) makes timeout eat `-l` and exit 125. Exit 124 is a NAMED FAILURE YOU REPORT, never a silent retry loop.
3. **NEVER ask a question you could research.** Find it and print it.
4. All values SYNTHETIC. Never a real session string, real access_hash, real phone number, or database password.

## WORKING DIR
/home/me/Documents/projects/teleframe

## YOUR SLICE — the 10 `updateNew*` / `updateNotifySettings` constructors
```
updateNewAuthorization      (line 322)
updateNewBotConnection      (line 471)
updateNewChannelMessage     (line 340)
updateNewEncryptedMessage   (line 323)
updateNewMessage            (line 314)
updateNewQuickReply         (line 438)
updateNewScheduledMessage   (line 381)
updateNewStickerSet         (line 345)
updateNewStoryReaction      (line 446)
updateNotifySettings        (line 330)
```

## WHAT TO DO
1. Read each constructor's declaration in `schema/sources/TL_telegram_v227.tl` (grep with line numbers).
2. For EVERY field type referenced by those constructors that you do not already know, read that type's own declaration in the same file and recurse ONE level deeper. You MUST get these exact shapes right — a nested constructor field value decodes to an array with `'_' => 'thatCtor'`.
   Types you will need at minimum: `EncryptedMessage`, `EncryptedChat`, `NotifyPeer`, `PeerNotifySettings`, `QuickReply`, `Reaction`, `InputGroupCall`, `messages.StickerSet`, `messages.EmojiGameInfo`, `Peer` variants, and for the message constructors the `message#7600b9d3` node itself.
3. Respect flag gating EXACTLY: a field declared `foo:flags.N?true` may only be present when bit N is set in `flags`. `flags` itself is a plain int. `flags2` is a SEPARATE int and gates its own bits. Set-flag booleans arrive as EXPLICIT keys (e.g. `'out' => true`), never omitted.
4. Vectors (`Vector<X>`) decode to a PHP **list** (JSON array), never an object.

## THE SHAPE CONVENTION (copy it exactly — read the two truth sources first)
Read BOTH of these before drafting; copy their conventions, invent nothing:
- `/home/me/Documents/projects/teleframe/tests/Ingest/Concerns/HasNestedUpdateFixtures.php`
- `/home/me/Documents/projects/teleframe/tests/Ingest/Concerns/HasEndpointFixtures.php`

Key points: `'_' => '<ctorName>'` on EVERY constructor node. Peers are objects: `['_' => 'peerUser', 'user_id' => N]`, `['_' => 'peerChannel', 'channel_id' => N]`, `['_' => 'peerChat', 'chat_id' => N]`. Vectors are lists.

## THE FOUR DENSE MESSAGE CONSTRUCTORS — CRITICAL REQUIREMENT
`updateNewMessage`, `updateNewChannelMessage` (both carry `message:Message`) plus (in a sibling's slice) `updateEditMessage`, `updateEditChannelMessage` all wrap `message#7600b9d3`, which has ~70 fields with heavy `flags:#` gating.

**For `updateNewMessage` and `updateNewChannelMessage`: the inner `message` node MUST have a NON-ZERO `flags` value AND must include at least one flag-gated optional field AS PRESENT.** A `flags = 0` message payload is a convenience-shape trap that this repo has an explicit gate about — it proves nothing.

For those two, build a message node that exercises AS MANY DISTINCT FEATURES AS PRACTICAL:
- media (flags.9) — pick a real media ctor such as `messageMediaDocument` wrapping a `document`
- entities (flags.7) — a LIST of 2-3 `messageEntity*` constructors
- `reply_to` (flags.3) — nested `messageReplyHeader` shape
- forward info (flags.10) — `messageForwardHeader` shape
- grouped id (flags.17) — `grouped_id` field
- `via_bot_id` (flags.11) if you want it
- `out` (flags.1) as explicit `true`
- `mentioned`/`media_unread` (flags.4/5) as explicit booleans
- `reply_markup` (flags.6) if cheap
Set EVERY flag bit whose field you include, and compute the int from the bit shifts, writing it as an expression like `(1 << 1) | (1 << 7) | (1 << 9)` with a short comment naming which bits those are. Report the decimal value too.

For `updateNewScheduledMessage` (also `message:Message`) do the same — non-zero flags, gated fields present.

## RETURN FORMAT — return EXACTLY this, as draft text, no file writes
1. A line per constructor: `NAME → line number`, plus the verbatim TL declaration line.
2. Then the PHP draft, ready to paste into a `fixtures()` array. Use these EXACT key names in this order, formatted to match repo style:
```php
            'updateNewAuthorization' => [
                '_' => 'updateNewAuthorization',
                ...
            ],
```
3. A short NOTES section listing: any field whose TYPE you could not resolve, any place you had to make a judgement call, and any risk that a payload would not actually decode.
4. Report the exact commands you ran with their output.

Be precise and complete — the parent will paste your text verbatim into a committed file that must pass a gate.

I'll register first, then read the protocol.

Registered. Now reading the protocol and truth sources.

Now the nested types — `message`, `EncryptedMessage`, `NotifyPeer`, `PeerNotifySettings`, `QuickReply`, `Reaction`, `messages.StickerSet`.
