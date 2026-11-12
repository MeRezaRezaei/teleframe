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

You are an L2 research/draft agent for parent lane F-BAI (level L1). You are at depth 2; you MUST NOT spawn any further sub-agents.

WORKING DIR: /home/me/Documents/projects/teleframe (PHP 8.3 repo).

YOUR JOB: produce DRAFT PHP SOURCE TEXT for 4 fixture entries. DO NOT WRITE ANY FILE. Return the text in your final answer only.

The parent owns and writes ONE shared file: tests/Ingest/Concerns/EndpointFixtures/GroupBAI.php. You must NOT create, edit, or touch any file in the repo. Read-only work only.

STEP 1 — Beat: as your very first action run `true` in the repo (cheap shell command) so your parent sees output within 60 seconds. Then run another cheap command every ~40 seconds of work.

STEP 2 — Read the repo conventions:
  timeout -k 5 30 cat tests/Ingest/Concerns/HasNestedUpdateFixtures.php
  timeout -k 5 30 cat tests/Ingest/Concerns/EndpointFixtures/Loader.php
Shape conventions that matter: every constructor node carries `'_' => 'theCtor'`; set-flag bools appear as EXPLICIT keys with value true; `flags` is a bitmask integer like `(1 << 3) | (1 << 7)`; vectors decode to PHP LISTS; peers decode as `['_' => 'peerUser', 'user_id' => N]` / `['_' => 'peerChannel', 'channel_id' => N]`.

STEP 3 — For each of your 4 constructors, read its real declaration and the declaration of every nested type it uses, in schema/sources/TL_telegram_v227.tl. Bounded commands only, e.g.
  timeout -k 5 30 grep -nE '^(updateAiComposeTones|updateAttachMenuBots|updateAutoSaveSettings|updateInlineBotCallbackQuery|InputBotInlineMessageID|inputBotInlineMessageID[A-Za-z]*)#' schema/sources/TL_telegram_v227.tl

YOUR 4 CONSTRUCTORS (exact names):
updateAiComposeTones, updateAttachMenuBots, updateAutoSaveSettings, updateInlineBotCallbackQuery

IMPORTANT for 3 of your 4: updateAiComposeTones, updateAttachMenuBots and updateAutoSaveSettings are PARAMLESS constructors (no fields at all). Their decoded payload is therefore exactly `['_' => 'theCtor']` — one key, no flags, nothing else. Verify this from the TL file rather than assuming; if any of them actually has fields, include them properly.

updateInlineBotCallbackQuery has `msg_id:InputBotInlineMessageID` which is an ABSTRACT type — pick one concrete constructor from the TL for that abstract family and decode it as a nested array with `'_' => 'thatConcreteCtor'`. Name which concrete one you chose and why. It also has flags.0?bytes `data` and flags.1?string `game_short_name` — include BOTH as present with their flag bits set, per the rule below.

RULES FOR YOUR DRAFT:
- Every entry is keyed by its constructor name and its payload MUST contain `'_' => <that exact same name>`. No exceptions.
- Honor the ACTUAL declared field names, types and flag bits. Never invent a field the TL does not declare. Never omit a REQUIRED field.
- INCLUDE flag-gated optional fields as PRESENT wherever the constructor has them: set the relevant `flags` bit AND include the field. A payload that omits every optional field exercises nothing.
- Use inline nested `'_' => ...` arrays, shallow (1-2 levels), small deterministic ids (channel 1737473577, user 501558149, query_id style 64-bit ints).
- ALL VALUES MUST BE SYNTHETIC. Never a real session string, never a real access_hash, never a real bot token, never a real phone number, never a real person. Invent fictional values like 'Bot Fixture'.
- PHP 8.3, `declare(strict_types=1)`, 4-space indent, trailing commas, single quotes.

OUTPUT FORMAT — return EXACTLY this, nothing else:
1. "TL SHAPES": for each of the 4, the exact TL declaration text you read, verbatim.
2. "NESTED TYPE NOTES": each nested type's exact TL declaration, the concrete constructor you chose for InputBotInlineMessageID and why, and the flags you set.
3. "PHP DRAFT": a code block with the 4 entries ONLY, as they would appear inside the `return [ ... ];` of a static method — `'ctorName' => [ ... ],` per constructor, in the order listed. No `<?php`, no namespace, no class wrapper, no helper methods.
4. "UNCERTAIN": anything you were unsure about, how you resolved it, and why. If empty, write "none".

NEVER run a long test suite. NEVER push, rebase, or force anything. NEVER read .env. NEVER contact Telegram. Every shell command must be prefixed `timeout -k 5 <secs>` with the seconds immediately after the flags (e.g. `timeout -k 5 30 grep ...`) — `timeout -k 5 php -l f` is WRONG and makes timeout eat the argument.

If you hit a transport error, 429, or tool timeout: retry the same call again after ~10 seconds. An external failure is never a reason to stop. Continue until you have produced the full draft.

**1. TL SHAPES** (verbatim from `schema/sources/TL_telegram_v227.tl`)

```
469:updateAiComposeTones#8c0f91fb = Update;
410:updateAttachMenuBots#17b7a20b = Update;
422:updateAutoSaveSettings#ec05b097 = Update;
354:updateInlineBotCallbackQuery#691e9052 flags:# query_id:long user_id:long msg_id:InputBotInlineMessageID chat_instance:long data:flags.0?bytes game_short_name:flags.1?string = Update;
```

Confirmed: 3 of 4 are paramless — no fields, so their decoded payload is exactly one key.

**2. NESTED TYPE NOTES**

`InputBotInlineMessageID` (abstract family, layer 227) has exactly TWO concrete constructors:

```
847:inputBotInlineMessageID#890c3d89 dc_id:int id:long access_hash:long = InputBotInlineMessageID;
848:inputBotInlineMessageID64#b6d915d7 dc_id:int owner_id:long id:int access_hash:long = InputBotInlineMessageID;
```

I chose **`inputBotInlineMessageID`**: it is the plain/base form (`dc_id:int id:long access_hash:long`), its `id:long` takes the same 64-bit id domain the surrounding fixture convention uses (`user_id` 501558149 / `channel_id` 1737473577), and it needs no synthetic `owner_id` guess. `inputBotInlineMessageID64` is the 64-bit-id variant used by newer message ids; equally valid, listed so the parent can swap if the group prefers breadth.

Flags set on `updateInlineBotCallbackQuery`: both optional fields included as present → bit 0 (`data`) and bit 1 (`game_short_name`) → `'flags' => (1 << 0) | (1 << 1)`. Required fields `query_id`, `user_id`, `msg_id`, `chat_instance` all present; no invented fields. `bytes` decodes via `TLSerializer::unpackString` (`src/Core/MTProto/TL/TLDecoder.php:82`) → PHP string.

**3. PHP DRAFT**

```php
'updateAiComposeTones' => [
    '_' => 'updateAiComposeTones',
],
'updateAttachMenuBots' => [
    '_' => 'updateAttachMenuBots',
],
'updateAutoSaveSettings' => [
    '_' => 'updateAutoSaveSettings',
],
'updateInlineBotCallbackQuery' => [
    '_' => 'updateInlineBotCallbackQuery',
    // data | game_short_name
    'flags' => (1 << 0) | (1 << 1),
    'query_id' => 7712345678901234567,
    'user_id' => 501558149,
    'msg_id' => [
        '_' => 'inputBotInlineMessageID',
        'dc_id' => 2,
        'id' => 918273645,
        'access_hash' => -4123456789012345678,
    ],
    'chat_instance' => 1101122334455667788,
    'data' => 'Bot Fixture',
    'game_short_name' => 'teleframe_game',
],
```

**4. UNCERTAIN**

- Concrete choice for `InputBotInlineMessageID` — two candidates exist (`inputBotInlineMessageID`, `inputBotInlineMessageID64`); picked the base one, reasoning above. Not resolvable from the TL alone as "the" right one.
- `access_hash`/`query_id`/`chat_instance` values are invented64-bit literals; I checked they are within PHP_INT_MAX on this 64-bit build, but they will overflow if a consumer ever evaluates them on a 32-bit target.
- Letter ownership: index 6 of all four names is `A` (`Ai`, `At`, `Au`) and `I` (`In`) — consistent with `GroupBAI`'s letters per `Loader.php:50-79`. I did not write `letters()` (parent's job, and I am read-only).
- No decision record was written to `.brain/decisions/` — this slice was read-only by instruction; the concrete-ctor choice above is the only judgement call worth persisting if the parent wants it recorded.
