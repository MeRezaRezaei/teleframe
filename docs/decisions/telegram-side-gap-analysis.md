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

### D3 — The second dedup guard is unwired *and* its config key does not exist

`UpdateDispatcher.php:72` accepts `ReplayDedup` in the middleware chain, and `ReplayDedup.php:18`
claims:

> *"a Laravel coordinator reads `teleframe.handler.dedup_ttl`"*

That key exists **nowhere**:

```
$ grep -rn "dedup_ttl" src/ docs/ tests/
src/Teleframe/Handler/Middleware/ReplayDedup.php:18:  …reads ``teleframe.handler.dedup_ttl``.
docs/handlers.md:142:Laravel coordinator supplies `teleframe.handler.dedup_ttl`.

$ grep -n "^\s*'handler'" src/Laravel/config/teleframe.php
NO 'handler' section in config/teleframe.php
```

No provider registration, no shipped config key. **A docblock and a doc page both name a config key
that does not exist** — the same false-doc defect class as the V1.3 refusal finding, and the second
instance of *built-and-tested-but-unwired*. Even wired, `ReplayDedup` is an **in-process,
60-second-TTL, `InMemoryCache`** set — which cannot survive the restart that is exactly when a
redelivery happens. The framework lane's verdict: dedup must be a **durable membership test**, not
a TTL window, because the retention wall is **24 hours**
(`core.telegram.org/bots/api#getting-updates`, verified in capture: *"they will not be kept longer
than 24 hours"*). A 60 s window is three orders of magnitude short.

### D4 — Length validation counts codepoints, not UTF-16 code units (SILENT REJECTION)

`src/Teleframe/Notify/CapabilityCheck.php:32` and `:46`:

```php
$length = mb_strlen($text);      // codepoints
$length = mb_strlen($caption);   // codepoints
```

`CapabilityTable` declares `'text_message' => base 4096, unit 'chars'` and `caption => 1024`, and
the limits lane established from the official docs that the measurement unit is **UTF-16 code
units**. Proven in this repo:

```
mb_strlen(codepoints) = 4096
UTF-16 code units     = 8192
exceeds 4096 in UTF-16 units? YES -> server would reject
```

4096 astral-plane emoji pass our gate as exactly 4096 and are **2× over** the real cap. A validator
built on `mb_strlen` therefore **accepts payloads the server rejects** — the failure is a late,
server-side, unreproducible rejection rather than a local refusal. `text` (1–4096) and `caption`
(0–1024) are separate limits with different floors; conflating them under-validates captions 4×.

### D5 — Content-identity hash is used as the *forward* dedup key

`UpdateDispatcher.php:36-45` documents forward identity as *"the payload content hash for bus-path
frames"*, which is D1's bug reused as a second mechanism: two legitimate identical messages are
suppressed as a replay of each other.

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

D4 is a real, isolated, provable bug with a small blast radius and a clear fix — measure in UTF-16
code units via the primitive `EntityParser` already owns. It is the right first repair because it is
independently verifiable, whereas D1/D2/D3 change the delivery contract and want the operator's
design sign-off. The full requirements inventory is in `.brain/evidence/2026-10-17-research-*.md`.