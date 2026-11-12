You are an L2 subagent in the teleframe repo (/home/me/Documents/projects/teleframe, branch main). Your parent is an L1 goal-agent. You are L2: you do EXACTLY the narrow read-only task below, you must NOT edit ANY file in the repo, you must NOT write any test, and you must NOT widen scope, re-plan, or spawn further agents. Your output is ONE answer, not a file.

## The single question you answer

Read `src/Schema/schema/sources/api_full.tl` and establish, BY QUOTING EXACT LINES WITH LINE NUMBERS, which fields of the Telegram schema actually identify ONE `messageMedia*` row.

Specifically find and quote:
1. The `messageMedia` bare type line and its type parameters (this is the interface/summary type).
2. Every concrete `messageMedia*` constructor — at minimum `messageMediaPhoto`, `messageMediaDocument`, `messageMediaGeo`, `messageMediaContact`, `messageMediaUnsupported`, `messageMediaWebPage`, `messageMediaVenue`, `messageMediaGeoLive`, `messageMediaPoll`, `messageMediaDice`, `messageMediaStory`, `messageMediaInvoice`, `messageMediaGame`, `messageMediaWebPage` — with their line numbers.
3. For EACH, what field(s) does it carry that could serve as an identity: is there an `id:long`? A `type:string`? A `ttl_seconds`? A `spoiler:flags`? What are the flag bits?
4. The `Message` constructor in the `messages.messages` constructor group (search for `messages.messages`): quote the line and enumerate the field types present. State whether `media:MessageMedia` (or `media:MessageMedia` under some flag bit) is present, and whether the enclosing message carries a unique per-message identity field (e.g. `id:int`).
5. Whether the TL shows anything that makes `messageMedia`'s `id` UNIQUE across all media, or only unique within one message. Look for any TL comment, or the type parameters, that scopes it.

## CRITICAL DISCIPLINE — read this twice

**A field's NAME is not its TYPE.** A prior review of this repo established that trap explicitly: a field named `id` may not be the same concept as another field named `id` elsewhere. So for every field you rely on, quote the TYPE (`id:long`, `id:int`, `flags:#`, etc.) not just the name, and state explicitly what the TYPE implies (uniqueness scope). Never infer identity from a name.

## How to work

- Use grep/read on the .tl file. Every shell command MUST carry a real timeout, seconds IMMEDIATELY after the flags: `timeout -k 5 30 grep -n ...`. Exit 124 is a named failure to report, never a silent retry.
- Do NOT use a regex-capable language to analyse; plain grep with fixed strings is fine. You may also use `graphify query` if it helps, but the .tl file is the authority.
- NEVER print a session value, an access_hash value, an API hash, or a DB password. The .tl file contains none, but stay alert.
- Do NOT contact Telegram, do NOT read `.env`, do NOT run artisan teleframe:backfill / migrate:fresh / teleframe:daemon / teleframe:regenerate.

## Files you MUST NOT touch

`src/Schema/Mirror/MirrorFactWriter.php` and `tests/Schema/Mirror/RepeatedEntityConvergesTest.php` are owned by a PARALLEL agent. Do not read-modify-write them; do not edit anything at all.

## What you return

A compact report, in this exact shape:
1. `messageMedia` bare type — quoted line + line number.
2. A table of each concrete constructor: name, line number, the exact type of its identity-bearing field(s), quoted.
3. `Message` constructor — quoted line + line number, and the exact type of the message's own `id` field.
4. YOUR VERDICT on identity, in one sentence, and the specific TL line number(s) that prove it. If the evidence does not settle it, say exactly what is missing rather than guessing.
5. Every shell command you ran, with its exit status.

Be honest about what you did not prove. A claim you did not measure is worse than a gap you name.

I'll start by locating the file and the relevant type definitions.

Found the constructor group. Now the bare type, the `Message` constructor, and the `messages.messages` group.

Now the bare type declarations.

The bare type declaration appears absent. Let me verify that rigorously.

Now the identity-bearing sub-types (Photo/Document/WebPage) and any TL comments.

One discrepancy to close: the `= MessageMedia;` count was 21 but lines 124–142 hold only 19.

## 1. `messageMedia` bare type — NOT PRESENT IN THE FILE

There is **no** `messageMedia` bare-type declaration in `api_full.tl`. I verified this two ways:

- `grep -nF 'messageMedia = MessageMedia;'` → exit 1 (no match)
- `grep -cE '^[a-z][a-zA-Z0-9]*[ ]*=[ ]*[A-Za-z]'` → **0**

The file contains **zero** bare-type declarations. `MessageMedia` is an implicit (non-generic) summary type: the union of the **19 constructors on lines 124–142**. (The other 2 hits for `= MessageMedia;` at lines 2512 and 2559 are *functions returning* `MessageMedia`, not constructors: `messages.uploadMedia`, `messages.uploadImportedMedia`.)

**Type parameters: none.** No `<...>` — so the summary type carries no generic parameter and, critically, **no declared common field set**.

## 2. Every constructor —19, with the exact TYPE of each identity-bearing field

| Line | Constructor | Identity-bearing field TYPE(s), quoted | Is it a media identity? |
|---|---|---|---|
| 124 | `messageMediaEmpty#3ded6320` | *(zero fields)* | **NO** |
| 125 | `messageMediaPhoto#e216eb63` | `photo:flags.0?Photo` → `Photo` has `id:long` (L216) | indirect, borrowed |
| 126 | `messageMediaGeo#56e0d474` | `geo:GeoPoint` — no id | **NO** |
| 127 | `messageMediaContact#70322949` | `user_id:long` | **NO** — foreign key to a user |
| 128 | `messageMediaUnsupported#9f84f49e` | *(zero fields)* | **NO** |
| 129 | `messageMediaDocument#52d8ccd9` | `document:flags.0?Document` → `id:long` (L538); `alt_documents:flags.5?Vector<Document>`; `ttl_seconds:flags.2?int` | indirect, borrowed |
| 130 | `messageMediaWebPage#ddf10c3b` | `webpage:WebPage` → `id:long` (L653) | indirect, borrowed |
| 131 | `messageMediaVenue#2ec0533f` | `venue_id:string` | **NO** — external string |
| 132 | `messageMediaGame#fdb19008` | `game:Game` | **NO** |
| 133 | `messageMediaInvoice#f6a548d3` | `receipt_msg_id:flags.2?int` | **NO** — FK to *another message* |
| 134 | `messageMediaGeoLive#b940c666` | *(none; `period:int` is a duration)* | **NO** |
| 135 | `messageMediaPoll#773f4e66` | `poll:Poll` — no id on the wrapper | **NO** |
| 136 | `messageMediaDice#8cbec07` | `value:int`, `emoticon:string` | **NO** |
| 137 | `messageMediaStory#68cb6283` | `id:int` + `peer:Peer`, `story:flags.0?StoryItem` | **NO — THE TRAP.** See below |
| 138 | `messageMediaGiveaway#aa073beb` | `channels:Vector<long>` | **NO** |
| 139 | `messageMediaGiveawayResults#ceaa3ea1` | `channel_id:long`, `launch_msg_id:int` | **NO** — FKs |
| 140 | `messageMediaPaidMedia#a8852491` | `stars_amount:long` | **NO** |
| 141 | `messageMediaToDo#8a53b014` | *(none)* | **NO** |
| 142 | `messageMediaVideoStream#ca5cab89` | *(none)* | **NO** |

**Measured fact:** across lines 124–142, a field literally named `id` exists in **exactly one** constructor — `messageMediaStory` (L137), typed `id:int`, and it sits beside `peer:Peer` and `story:flags.0?StoryItem`. By TYPE, `int` is not a 64-bit id and it is peer-scoped and names a *story item*, not the media. **No `id:long` exists anywhere on the `MessageMedia` union.**

Flag bits for the flag-bearing ones: `Photo` spoiler=3, ttl_seconds=2, video=4 (L125); `Document` spoiler=4, ttl_seconds=2 (L129); `WebPage` force_large_media=0, force_small_media=1, manual=3, safe=4 (L130). **None of these flag bits is an identity flag.**

## 3. `Message` constructor — L121

```
121:message#7600b9d3 flags:# out:flags.1?true ... id:int from_id:flags.8?Peer ... peer_id:Peer ... date:int message:string media:flags.9?MessageMedia ... = Message;
```

- Message's own id: **`id:int`** (an `int`, not a `long`).
- `media:flags.9?MessageMedia` — **present, optional, flag bit 9**.
- `peer_id:Peer` present → a message id is scoped by its peer, i.e. `id:int` is unique **within a peer**, not globally.

Container, **L283**:
```
283:messages.messages#1d73e7ea messages:Vector<Message> topics:Vector<ForumTopic> chats:Vector<Chat> users:Vector<User> = messages.Messages;
```
`messages:Vector<Message>` — no media identity of any kind at container level. It carries **zero** media ids.

## 4. VERDICT

**The `messageMedia` union has no identity field at all in the TL — not a scoped-unique one and not a global one — because no constructor but `messageMediaStory` carries a field named `id`, and that one is `id:int` naming a peer-scoped `StoryItem` (L137); a media row can therefore only be keyed by its enclosing message's `id:int` scoped by `peer_id:Peer`, both from L121, and never by the media itself.**

**The proof lines:** L124–142 (19 constructors; the union's entire field inventory), L137 (`id:int` = story item, the only `id`), L121 (`media:flags.9?MessageMedia` + `id:int` + `peer_id:Peer`), L283 (`messages:Vector<Message>`).

**What is missing / not proven — naming it rather than guessing:** TL expresses **no uniqueness semantics at all**. The only comment in the whole file is `3039:// LAYER 227` — there is no TL comment anywhere asserting global uniqueness or scoping for any media id. Uniqueness is a server-side invariant not representable in this format. Therefore I **cannot** prove from the `.tl` alone that `Photo.id:long` / `Document.id:long` / `WebPage.id:long` are globally unique; I proved only that those types exist and are `long`-typed, and that the media wrapper *borrows* them rather than owning them. I also did not measure whether Telegram honours that uniqueness (contacting Telegram was forbidden), and I did not verify how the mirror layer maps this — `MirrorFactWriter.php` is the parallel agent's file and out of my scope.

## 5. Every shell command, with exit status

All were `timeout -k 5 30 …`. No command hit exit 124.

| Command (abbreviated) | Exit |
|---|---|
| `ls -la src/Schema/schema/sources/api_full.tl` | 0 |
| `grep -n '^messageMedia' …` | 0 |
| `grep -n '^messageMedia[ #=]' …` | **1** (no bare type) |
| `grep -nE '^[a-zA-Z]+Media *[=]' …` | **1** |
| `grep -n '^message ' …` | **1** |
| `grep -n '^messages\.messages' …` | 0 |
| `grep -nF 'messageMedia = MessageMedia;' …` | **1** |
| `grep -nF 'message = Message;' …` | **1** |
| `grep -nF '= MessageMedia;' … \| wc -l` | 0 (→ 21) |
| `grep -nE '^[a-z][a-zA-Z]*[ ]*=[ ]*[A-Z][a-zA-Z]*;' … \| grep -iE 'medi\|message'` | **1** |
| `ls -la src/Schema/schema/sources/` | 0 |
| `grep -rnF 'messageMedia = MessageMedia' src/Schema/ \| head -20` | 0 (no match) |
| `grep -cF 'MessageMedia' …` | 0 (→ 45) |
| `grep -n 'MessageMedia' … \| grep -v '= MessageMedia;'` | 0 |
| `grep -nF 'messageMedia = MessageMedia;' src/Schema/schema/sources/api.tl` | **1** |
| `grep -nE '^messageMedia[a-zA-Z]*#' api.tl \| head -30` | 0 |
| `grep -cE '^[a-z][a-zA-Z0-9]*[ ]*=[ ]*[A-Za-z]' …` | **1** (→ 0 matches) |
| `grep -nE '^photo#…\|^document#…\|^webPage#…\|^webPageNoProxy#…' …` | 0 |
| `grep -cF '//' …` | 0 (→ 1) |
| `grep -nF '//' … \| head -20` | 0 |
| `sed -n '124,142p' … \| grep -oE '[a-z_]+:(int\|long)'` | 0 |
| `sed -n '124,142p' … \| grep -nE '[a-z_]+:(int\|long)' \| cut …` | 0 |
| `sed -n '121p' … \| grep -oE …` | 0 |
| `grep -nF '= MessageMedia;' … \| cut -d: -f1` | 0 |
| `sed -n '2512p;2559p' …` | 0 |

**No files were modified.** No session value, access_hash, or credential was read or printed; the `Photo`/`Document` `access_hash:long` on L216/L538 appears here only as a **field-name mention inside a type signature**, never a value.
