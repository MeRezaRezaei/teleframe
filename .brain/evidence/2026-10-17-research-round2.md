# Round-2 research — corrections to round 1, and the defect that matters

**Date:** 2026-10-17
**Why this round existed:** the operator — *"i think its worth repearreating the research using the new info we got again"*. Round 1 produced 175 requirements and a gap analysis with five defects. Repeating it against the new findings was the right call: **one of the five was wrong, one was understated, and a far larger defect was missed entirely.**

**Tooling:** all Firecrawl search paths were dead this round — CLI `search` returned empty JSON, CLI `developer` returned 404, and the MCP developer index returned 401. Only `scrape` worked. Round 2 therefore targeted **known** URLs, which needs no discovery. That constraint was survivable *because round 1's captures were on disk*.

## 1. The headline: the bus path drops messages (NEW-1, CRITICAL)

Round 1's gap analysis missed this entirely. It is worse than every defect it did find.

**The mechanism**, in three steps across two files:

1. `src/Teleframe/Bus/IngestConsumer.php:583` hands the sink an *identity row, not a payload*:
   ```php
   $handled = ($this->onRouted)(['_'] => $entry['constructor']], $entry['account_id']);
   ```
   The code's own comment says so: *"THE HOOK RECEIVES THE IDENTITY, NOT THE PAYLOAD… `['_'] => ctor`
   and nothing else"*. Every `messages.messages` entry therefore carries the **same** array
   `['_'] => 'messages.messages'`.

2. `src/Teleframe/Handler/HandlerSink.php:24` calls
   `Update::fromBus($update, (int) $source)` and **never passes `$ts`**, so it stays `null`.

3. `src/Teleframe/Handler/Update.php:41-50`:
   ```php
   $ts = $this->ts !== null ? (string) $this->ts : '';
   return sha1($this->accountId."\0".$ts."\0".$raw);
   ```

Account is constant, `ts` is `''`, and the payload is a per-constructor constant — so **`updateId()`
is one constant per (account, constructor)**, not per message.

**Proof** (run in this repo, `Update::fromBus` used exactly as `HandlerSink` uses it):

```
500 distinct bus messages -> distinct updateId() values : 1
most common updateId()                                  : 500 times
control: two DISTINCT messages, full payload, same id?  : no
```

Both guards then collapse onto it: `ReplayDedup` (in-process seen-set) and `forwardKey()` (the
dispatcher's process-lifetime forward registry) see one id repeated 500 times. **A handler
registered on the bus path runs once per process lifetime, and 499 legitimate messages are silently
discarded.** The escape hatch — `ReplayDedup` skipping non-event sources — is scoped to
`source === 'event'` only, so it does not apply here.

**Why the suite is green (NEW-2).** `ReplayDedupTest` and `FakeDispatcher` feed a **full payload plus
a `ts`** — a shape production never produces. The test double and the production path disagree, and
that disagreement is precisely what hid this defect behind a green build.

## 2. Corrections to round 1 — including a claim of ours that was WRONG

### D4 — **REFUTED**. My gap analysis was wrong.

Round 1's limits lane reported, and my gap analysis asserted, that the message-length cap is
measured in **UTF-16 code units** and that `mb_strlen` (codepoints) therefore lets a payload through
at 2× over the cap. **The premise is false.** The official Bot API wording is:

> `text | String | Yes | Text of the message to be sent, 1-4096 **characters** after entities parsing`
> — `core.telegram.org/bots/api`, verified in `.firecrawl/x-scrape-test.md:5165`

The UTF-16 rule is scoped to **entity `offset`/`length` only** (`MessageEntity.offset`: *"Offset in
UTF-16 code units"*). Two different fields, two different units, and I conflated them. The
round-2 appConfig lane then found the *third* unit — caps in appConfig are documented as
**UTF-8** (`"The maximum UTF-8 length of media captions"`, `caption_length_limit_default: 1024`).

So `text_message`/`caption`/`file_upload_*`/`media_album` are documented as **characters/bytes**,
`mb_strlen` is at least the right *family* of measurement, and my "4096 emoji = 2× over" table was
an artifact of measuring against the wrong field. **D4 is withdrawn.** The honest residual is much
weaker: an astral-plane emoji may count as 1 or 2 characters depending on which reading Telegram's
server implements, the documentation does not settle it, and a validator should therefore not
silently assume the optimistic reading. That is an open question to probe live — not a proven bug.

### D3 — **SPLIT**.

*"ReplayDedup is wired into no pipeline"* is **REFUTED** — it is wired unconditionally at
`UpdateDispatcher.php:108`. The **config-key half is UPHELD**: `teleframe.handler.dedup_ttl` appears
only in a docblock and in `docs/handlers.md`, and there is no `handler` section in
`config/teleframe.php`. The 60 s TTL is the real shipped default (`ReplayDedup.php:29`), though it is
the constructor default, not necessarily what a host passes.

### D5 — **UPHELD, and badly understated**. It is the same bug as NEW-1.

I wrote that D5 "makes two legitimate identical messages suppress each other". The truth is that on
the bus path the content hash is a per-constructor constant, so **all** messages of that constructor
suppress each other — 499 of 500 dropped, not the occasional duplicate.

### D1 — **WEAKENED**.

Reachable, and `contentIdentity` really does replace a strictly worse shared key, pinned by passing
tests. But "two identical messages" is imprecise: distinct messages have distinct payloads, so the
collision requires the frameless path to receive byte-identical payload arrays. The residual risk is
real but narrower than stated. Also **NEW-3**: `contentIdentity()`'s docblock claims the frameless
path is reachable only via a producer that "can re-deliver" — false, `Teleframe::ingest()` and
`Teleclient::ingest()` are public and frame-less.

### D2 — **WEAKENED**.

The grep is true, but the lane found this was already adjudicated **DELETE** in
`.brain/verbatim-goals.md:3502`, with wiring judged *harmful* in the operator's own words. An
unwired class that the operator deliberately chose to leave unwired is not a defect to quietly
re-wire. It is a **question for the operator**, and the right move is to ask, not to act.

## 3. New defects found by round 2

| ID | Defect | Evidence | Severity |
|---|---|---|---|
| **NEW-1** | Bus-path handler mass-drop: 499/500 messages discarded | proof above; `IngestConsumer.php:583`, `HandlerSink.php:24`, `Update.php:41-50` | **CRITICAL** |
| **NEW-2** | `ReplayDedupTest`/`FakeDispatcher` feed a shape production never emits — why the suite is green | round-2 adversarial lane | HIGH |
| **NEW-4** | Round 1's corpus table sums to 158, not the 175 it claims, and omits two untriaged files | arithmetic on `2026-10-17-research-*.md` §0 | LOW (bookkeeping) |
| **NEW-5** | Same-constructor hash collision remains an unguarded documented residual | follows from NEW-1's shape | MEDIUM |
| **D7** | `UpdateDedup::mark()` calls `expire()` on the **whole hash** every time (`UpdateDedup.php:42`), so the docblock's *"Hash expires after 1 hour"* is not per-update: one hour of account-wide silence wipes the entire store. Verified by reading the method. | `src/Teleframe/Bus/UpdateDedup.php:38-43` | MEDIUM (latent — D2 leaves it unwired) |
| **D6** | `markdownToEntities` emits `messageEntityPre` whose `length` **includes trailing whitespace**, violating the official rtrim rule | proof below | MEDIUM |

### D6 proof

The spec, verbatim from `core.telegram.org/api/entities` (re-scraped and confirmed at
`.firecrawl/verify-entities.md:119`):

> *"the *length* of an entity **must not** include the length of trailing newlines or whitespaces,
> `rtrim` entities before computing their length: however, the next *offset* **must** include the
> length of newlines or whitespaces that precede it."*

It even names the reference implementations: tdlib and MadelineProto.

Ours does the opposite:

```
$ php -r '...EntityParser::markdownToEntities("```\ncode here\n\n```")'
text: "\ncode here\n\n"
messageEntityPre off=0 len=12
   slice="\ncode here\n\n" trailingWS=YES -> VIOLATION of rtrim rule
```

`len=12` covers `"\ncode here\n\n"`, trailing newlines included. This is exactly the "corrupts
quietly" class: the offsets stay self-consistent, so the message still sends, and Telegram renders
the trailing newlines as part of the code block.

## 4. New requirement inventories (round 2)

- `2026-10-17-research-appconfig-limits.md` — **45 limit-bearing appConfig fields**, and the
  complete defaults object Telegram publishes verbatim, with an explicit mandate to fall back to it.
  Of our 8 `CapabilityTable` rows: **3 are readable from config** (`caption` →
  `caption_length_limit_default`; `file_upload_mtproto` → derivable from `upload_max_fileparts_*` ×
  524288, which reproduces our hardcoded 2 GiB ×2 premium *exactly*); `media_album`,
  `file_upload_bot`, `send_rate`, `per_chat_rate` are **HARDCODE-OK** (Telegram documents them as
  absent from appConfig, and a Bot API client has no route to it); `topic_budget` is **UNSOURCED**.
  Critically: **`text_message` has no appConfig key at all** — only `help.Config.message_length_max`.
- `2026-10-17-research-gap-repair.md` — the step-by-step repair protocol. The single most important
  persistence requirement: **`intermediate_state` must be persisted on every `differenceSlice`,
  before requesting the next page.** `pts`/`qts`/`seq`/`date` are all re-derivable server-side;
  `intermediate_state` is not. Lose it and the diff becomes unresumable — already-applied pages
  redeliver while the pages in between are skipped. Also: *"message ID gaps … must not be 'filled'"*.
- `2026-10-17-research-framework-lessons-round2.md` — **7 of 9** libraries now have at least one
  sourced cell (MadelineProto, mtcute, Pyrogram, telegraf, Telethon, grammY all filled). **GramJS
  remains UNKNOWN in all six cells**: `gramjs.dev` does not resolve at DNS and both GitHub slugs 404.
  Left empty rather than filled from memory.

## 5. The finding with the widest blast radius

From mtcute's storage docs, independently corroborated by Pyrogram's SQLite FAQ:

> *"you can't log in with the same session string from multiple IPs at once, and that would
> **immediately revoke** that session"* — `mtcute.dev/guide/topics/storage`
>
> Two processes on one session file ⇒ `database is locked`; the documented remedy is
> **re-authorize from scratch per client** — `docs.pyrogram.org/faq/sqlite3-operationalerror-…`

Two independent frameworks, one protocol: **the session credential is a singleton, and sharing it
is not a degraded mode — it is a revocation.** Teleframe ships a multi-account `Daemon`, an
account-switch seam (`swapScopeResolver()`), and `tf_accounts` rows keyed per account. I found **no
flock, no advisory lock, no single-instance guard** anywhere in `Daemon/`, `Vault/`, or
`src/Laravel/Console/`. Whether that is reachable in practice — two daemons, one account — is
unproven and needs a deliberate check before it is called a defect. But it is the constraint most
likely to bite an operator running this on more than one host, and nothing in the package currently
tells them.

## 6. What the operator should decide, not me

- **NEW-1 is a design decision as much as a fix.** The bus path deliberately hands identity, not
  payload ("a handler that needs payload fields reads the committed row"). That decision is sound —
  but the identity handed must then be *distinct per message*, and it currently is not. Fixing it
  means either threading the committed `(account_id, seq, position)` key the bus **already carries**
  into `fromBus()`, or accepting that bus-path handlers receive one dispatch per constructor.
- **D2** was deliberately left unwired by the operator. Wiring `UpdateDedup` would be me overriding a
  recorded decision.
- **The astral-emoji length question** is genuinely undocumented and needs a live probe; I am not
  going to guess a validator's behaviour around it.