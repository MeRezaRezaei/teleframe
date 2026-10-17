# Telegram-side gap analysis — our tree measured against industry research

**Date:** 2026-10-17
**Method:** five parallel research lanes over `.firecrawl/` (313 raw captures), then each requirement measured against `src/`.
**Rule applied:** every claim below is either (a) quoted from an official Telegram source, (b) proven by a command in this repo, or (c) marked UNSOURCED. Nothing is asserted from memory.

## 0. The research corpus

| Lane | File | Requirements | Falsifiable guarantees |
|---|---|---|---|
| Content, entities, media, topics | `2026-10-17-research-content-media.md` | 52 | 34 |
| Rate limits, FloodWait, bans | `2026-10-17-research-limits-bans.md` | 58 | 34 |
| Delivery, ordering, exactly-once | `2026-10-17-research-delivery.md` | 48 | — |
| Framework battle scars | `2026-10-17-research-framework-lessons.md` | 17 lessons | — |
| **Total** | | **175 + 17** | |

The two lanes that re-scrape were killed by `child_rejected` after writing 313 captures; their
write-ups were completed from the captures that survived. Firecrawl **scrape** works on this host;
**search** is degraded (returns "No results found" with empty JSON). Nothing below depends on search.

## 1. The finding that governs the whole exercise

From `2026-10-17-research-delivery.md` §1.3, and it is the sentence the whole package should be
built around:

> **Telegram guarantees the *bookkeeping*, not the *delivery*.** It gives you
> `pts`/`qts`/`seq`/`update_id`/`msg_id`/`random_id` so you can *detect* a duplicate and *detect* a
> gap, and it guarantees that a retransmission keeps the same identifier. It guarantees **nothing**
> about how many times a message reaches your handler, in what order, or how long it will be
> retained. Every exactly-once claim in this space is therefore a claim about **your** code, not
> about Telegram's.

From the framework lane, quoting Telegram's own Bot API maintainer (`levlam`,
`tdlib/telegram-bot-api#126`):

> *"Bot API guarantees that an update about the same event will be received with a fixed `update_id`
> **until its delivery is confirmed** … **most developers ignore even `update_id`, which allows to
> deduplicate updates**."*

So the deduplication this package owes the developer is **not optional polish** — the vendor says
outright that most developers get it wrong. And it is not free: `update_id` is **not monotonic**.

`core.telegram.org/bots/api#update`, verified in the capture:

> *"If there are no new updates for at least a week, then identifier of the next update will be
> chosen randomly instead of sequentially."*

## 2. Confirmed defects in `src/` — proven, not suspected

### D1 — The identity is content-derived (LOSS) · `src/Teleframe/Ingest/UpdateIngestor.php`

`contentIdentity()` returns `CONTENT_PREFIX . sha256(canonicalJson($payload))` for frameless
updates, and `writeUpdate()` `updateOrInsert`s on `(account_id, seq, position)`. Two identical
messages therefore share one key and the second overwrites the first. Recorded in
`docs/decisions/consumption-surface-unsolved.md`.

### D2 — Dedup built, tested, and wired into nothing (DOUBLE-HANDLING)

```
$ grep -rn "UpdateDedup" src/
src/Teleframe/Bus/UpdateDedup.php:18:final class UpdateDedup
```

One hit: the class declaration. `tests/Bus/UpdateDedupTest.php` exercises it; **no production path
calls it.** Telegram's own maintainer names this exact failure.

### D3 — The second dedup guard's config key does not exist · **PARTLY REFUTED 2026-10-17**

**The "unwired" half was wrong.** `ReplayDedup` *is* wired unconditionally at
`UpdateDispatcher.php:108`; the round-2 adversarial lane verified this. It was never connected to a
pipeline by hand, but it is on the dispatch path.

**The config-key half stands.** `ReplayDedup.php:18` claims:

> *"a Laravel coordinator reads `teleframe.handler.dedup_ttl`"*

That key exists **nowhere**:

```
$ grep -rn "dedup_ttl" src/ docs/ tests/
src/Teleframe/Handler/Middleware/ReplayDedup.php:18:  …reads ``teleframe.handler.dedup_ttl``.
docs/handlers.md:142:Laravel coordinator supplies `teleframe.handler.dedup_ttl`.

$ grep -n "^\s*'handler'" src/Laravel/config/teleframe.php
NO 'handler' section in config/teleframe.php
```

A docblock and a doc page both name a config key that does not exist — the same false-doc defect
class as the V1.3 refusal finding.

**The TTL argument still bites, but at NEW-1.** `ReplayDedup` defaults to **60 s**
(`ReplayDedup.php:29`) against a documented **24-hour** retention wall
(`core.telegram.org/bots/api#getting-updates`, verified in capture). That is not a defect on its own
— a 60 s window is a reasonable *replay* window. It becomes catastrophic only because
`updateId()` is constant per constructor, which turns a narrow replay guard into a mass-drop. Fix
`updateId()` first; the TTL becomes a tuning question after that.

### D4 — **WITHDRAWN 2026-10-17**. The premise was wrong; see below.

This section originally claimed the length cap is measured in UTF-16 code units and that
`CapabilityCheck.php:32`'s `mb_strlen` therefore accepts payloads 2× over the cap. **That is false.**

The official Bot API wording (`core.telegram.org/bots/api`, `.firecrawl/x-scrape-test.md:5165`) is:

> `text | String | Yes | Text of the message to be sent, 1-4096 **characters** after entities parsing`

The UTF-16 rule is scoped to **entity `offset`/`length` only** (`MessageEntity.offset`: *"Offset in
UTF-16 code units"*). Two different fields with two different units were conflated here. appConfig
introduces a third: caps are documented as **UTF-8** (`"The maximum UTF-8 length of media captions"`,
`caption_length_limit_default: 1024`).

The honest residual is far weaker and is an open question, not a bug: whether an astral-plane emoji
counts as 1 or 2 characters against the 4096 cap is **not settled by the documentation**, so a
validator should not silently assume the optimistic reading. That needs a live probe.

Full correction trail: `.brain/evidence/2026-10-17-research-round2.md` §2.

### D5 — Content-identity hash is used as the *forward* dedup key

`UpdateDispatcher.php:36-45` documents forward identity as *"the payload content hash for bus-path
frames"*. Round 2 showed this is far worse than stated: on the bus path the "payload" is a
per-constructor constant (`IngestConsumer.php:583` hands `['_'] => $entry['constructor']`), and
`HandlerSink.php:24` never passes `$ts`, so `Update::updateId()` — which hashes
`accountId . "\0" . ts . "\0" . payload` — collapses to **one constant per (account, constructor)**.
Proof in this repo: 500 distinct bus messages produce exactly **1** distinct `updateId()`. This is
the same defect as **NEW-1** and is the single most severe finding of the whole research effort.

## 3. Verified-correct, so the sweep is not one-sided

Not everything is broken. Measured, not assumed:

- **UTF-16 entity offsets are implemented correctly.** `src/Core/Entities/EntityParser.php:52-124`
  maintains a `$utf16Offset` accumulator via `getUtf16Length()` per character, and
  `MarkdownEntityParser` reuses that primitive. The industry lane rated this the single
  highest-risk silent-corruption item and flagged it *"already shipped broken in the wild"*
  (Telethon #4557). Ours is correct.
  ```
  vendor/bin/phpunit tests/Core/EntityParserTest.php \
      tests/Message/MarkdownEntityParserTest.php tests/Message/EntityParserW17Test.php
  OK (28 tests, 95 assertions)
  ```
- **Webhook secret-token verification exists** — `src/Laravel/Http/Controllers/TelegramWebhookController.php`.
- **Error isolation is designed in** — handler failure tags the entry for
  `tg:stream:dead-letter` rather than killing the consumer.
- **Backfill cursor is durable per-peer state** in Postgres
  (`EloquentCursorStore.php:49`), which is the correct *shape* the framework lane asks for
  ("the cursor lives next to the data, not in the process").
- **`CapabilityTable` correctly separates text and caption**, and its `send_rate` 30/msg/s matches
  the officially documented broadcast guidance.

## 4. The contradiction we must not encode

The limits lane found a **live contradiction between two official Telegram pages** on paid-broadcast
eligibility: the Bot API says **10,000 Stars**, the Bots FAQ says **100,000 Stars + 100,000 MAU**.
Recommendation: **encode neither**; treat paid broadcast as unproven and require a live probe.

It also established that `core.telegram.org/api/flood`, `/api/broadcasts` and `/api/messages`
**no longer exist** — they return HTTP 200 with a "Page not found" body. That is why the on-disk
captures `core-flood.md`, `L3-flood.md`, `core-rate-messages.md`, `core-sendBroadcast.md` are
1.2 KB of boilerplate, and why **there is no officially documented numeric broadcast limit for
MTProto user accounts**. Any such figure in this repo is folklore and must be labelled as such.

## 5. What a package must guarantee — the falsifiable list

1. **No silent loss.** Every update has a stable identity derived from producer frame state
   (`seq`/`pts`/`qts`/`date`/`update_id`), never from content. Content hash is banned as an identity.
2. **Refuse, do not guess.** An update with no derivable identity is refused loudly, as
   `AppDefinition::define()` already does for unrepresentable names.
3. **At-least-once + idempotent handler, honestly named.** Mark seen **in the same transaction as
   the handler's effect** — never before. Never claim global exactly-once; it is unachievable without
   distributed transactions (Kafka/Kleppmann captures in `research-delivery.md`).
4. **Durable seen-set, not a TTL window.** At least the 24-hour retention wall; a
   60-second in-process cache is not dedup.
5. **Membership test, never a high-water mark** — `update_id` is randomised after an idle week.
6. **Cursor state beside the data**, transactionally, per scope.
7. **Count length in UTF-16 code units**, text and caption as separate limits, and refuse locally
   rather than let the server reject.
8. **Never swallow.** Log at `error` and rethrow.
9. **Refuse hardcoded flood limits** — Telegram's own words: *"does not depend on hardcoded limit
   values"*.
10. **One-call surface**: a hydrated domain object plus its idempotency key.

## 6. Next move

**Withdrawn 2026-10-17.** This section previously recommended D4 as the first repair. D4 was
refuted — the cap is documented in characters/bytes, not UTF-16 — so it is not a defect at all.

**NEW-1 replaces it.** On the bus path all messages of one constructor share a single `updateId()`,
so both `ReplayDedup` and `forwardKey()` drop them: a bus-path handler runs once per process
lifetime and 499 of 500 legitimate messages are discarded. It is proven by a runnable script, it is
larger than anything round 1 found, and it explains the operator's own pain better than any of the
original five claims.

Fixing NEW-1 is a **design decision, not a patch**: the bus deliberately hands identity rather than
payload, and the identity handed must become distinct per message — most naturally by threading the
committed `(account_id, seq, position)` key the bus already carries into `Update::fromBus()`.

Two further round-2 findings are recorded and unfixed: **D6** (`markdownToEntities` emits a
`messageEntityPre` whose `length` includes trailing whitespace, violating the official rtrim rule —
proven against the spec, which names tdlib and MadelineProto as reference implementations) and
**D7** (`UpdateDedup::mark()` re-arms `expire()` on the whole hash every call, so the store is wiped
by an hour of account-wide silence rather than expiring per update).
## 6a. Corpus index — every research file, and what each one decided

Ten evidence files, all committed and pushed to private storage. Nothing here is
un-synthesised.

| File | Size | Requirements | What it decided |
|---|---|---|---|
| `2026-10-17-research-delivery.md` | 80 KB | 48 | The governing framing: Telegram guarantees the **bookkeeping**, not the **delivery**. Split every claim into DOCUMENTED GUARANTEE vs OBSERVED PRACTICE. |
| `2026-10-17-research-limits-bans.md` | 77 KB | 58 | FloodWait contract, backoff, ban triggers, and a folklore/official split. Found the paid-broadcast contradiction (10,000 vs 100,000 Stars) and that `core.telegram.org/api/flood` no longer exists. |
| `2026-10-17-research-content-media.md` | 73 KB | 52 | Entities, media, file_id semantics, topics, reactions. **R3 is the rtrim rule that became D6.** |
| `2026-10-17-research-auth-session.md` | 114 KB | 57 | Auth keys, DC migration, 2FA, bot tokens, privacy mode, credential-singleton. Closed the last research hole. |
| `2026-10-17-research-framework-lessons.md` | 86 KB | 17 lessons | Battle scars from python-telegram-bot, aiogram, Telethon; elevated `tdlib/telegram-bot-api#126` as the authoritative delivery contract. |
| `2026-10-17-research-framework-lessons-round2.md` | 43 KB | — | Filled 7 of 9 libraries. **GramJS remains UNKNOWN in all six cells** — docs host does not resolve, both repo slugs 404. |
| `2026-10-17-research-appconfig-limits.md` | 29 KB | 45 fields | Which hardcoded limits are readable from config. **`text_message` has no appConfig key at all.** Caps documented as UTF-8. |
| `2026-10-17-research-gap-repair.md` | 43 KB | — | The step-by-step repair protocol. Persist `intermediate_state` on every `differenceSlice` BEFORE the next page — the one cursor not re-derivable server-side. |
| `2026-10-17-research-adversarial-verification.md` | 39 KB | 12 | **Withdrew D4**, split D3, found NEW-1/NEW-2/NEW-5. The lane that tried to refute our own findings. |
| `2026-10-17-research-round2.md` | 12 KB | — | This round's synthesis and corrections. |

**The auth/session headline, which no package in this domain gets right:** a bot's presence in
a group is **not** membership of its message stream. Privacy mode is a server-side filter applied
*before delivery*, on by default, and turning it off requires **re-adding the bot**. So "no update
arrived" is never evidence that a message does not exist.

Confirmed against **our own shipped schema** rather than a blog —
`src/Schema/schema/sources/errors.json` carries Telegram's wording verbatim:

> `AUTH_KEY_DUPLICATED`: *"Concurrent usage of the current session from multiple connections was
> detected, the current session was invalidated by the server for security reasons!"*

That is the credential-singleton constraint, in our own tree, as a first-class error.

**One quality note, stated rather than hidden:** `research-delivery.md` cites 82 bare
`core.telegram.org/...` paths and 146 capture filenames but **zero full-scheme URLs**, unlike its
siblings. The claims are traceable and the paths reconstruct, but the file does not meet the
"every claim carries a URL" bar the other lanes were held to.

## 7. Fix ledger

| ID | Status | Commit | Proof |
|---|---|---|---|
| **NEW-1** bus-path mass-drop | **FIXED** | `482a5007` | red 5→1, green 5→5 distinct ids; `tests/Bus/BusEntryIdentityIsDistinctTest.php` |
| **D6** entity rtrim violation | **FIXED** | `cff36653` | red 12→10 and 7→5, green; `tests/Core/EntityLengthExcludesTrailingWhitespaceTest.php` |
| D4 length unit | **WITHDRAWN** | `9f53a2ca` | premise false — cap is documented in characters, not UTF-16 |
| D3 config key `dedup_ttl` | OPEN | — | named in a docblock and `docs/handlers.md`, absent from `config/teleframe.php` |
| D7 `UpdateDedup` whole-hash TTL | OPEN | — | latent; only matters if D2 is ever wired |
| D1 content identity collision | OPEN (weakened) | — | narrower than first stated |
| D2 `UpdateDedup` unwired | **NOT OURS TO FIX** | — | deliberate recorded decision, `.brain/verbatim-goals.md:3502` |

**What the two fixes have in common.** Neither defect was found by reading more research. Both
were found by asking one question of existing code: *which documented requirement does this line
violate?* NEW-1 violated the "identity must be distinct per update" requirement; D6 violated the
rtrim requirement that had been sitting in `research-content-media.md` R3 since round 1 — **already
written down, and not implemented**. That is the argument for building the requirement-violation
gate: a requirement nobody checks against code is documentation, not a contract.
