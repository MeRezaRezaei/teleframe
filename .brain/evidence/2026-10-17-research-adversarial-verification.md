# Adversarial verification of round 1's five claims

**Date:** 2026-10-17
**Purpose:** try to REFUTE `docs/decisions/telegram-side-gap-analysis.md` §2 (D1–D5). A finding that
survives this pass is worth promoting; a finding that does not is worth as much as one that does.
**Method:** every verdict below is produced by a command pasted with its real output. Nothing is
argued from a class name. Firecrawl `scrape` worked (two captures, both 200, byte counts below);
`search`/`developer` were not attempted, per the brief.

**Toolchain note for the record:** `/tmp/opencode` is owned by uid `me` and is not writable by the
agent account (`uid=1013(codeh)`), so the first `mkdir /tmp/opencode/tfadv` failed with `EACCES`
and the `firecrawl scrape -o` that followed failed for the same reason. Work was done in `/tmp/tfadv`.
`.firecrawl/` was not touched. Nothing was committed.

**Summary of outcomes:** one claim REFUTED outright (D4, on a false premise), one half-REFUTED and
half-UPHELD (D3), one UPHELD but materially understated (D5), and two WEAKENED to the point of being
misleading as written (D1, D2). Four new defects surfaced, one of them CRITICAL and larger than any
of the five.

| | Claim | Verdict |
|---|---|---|
| D1 | frameless updates keyed on a content hash, so two identical messages overwrite each other | **WEAKENED** |
| D2 | `UpdateDedup` referenced by nothing in `src/` | **WEAKENED** (factually true, materially misleading) |
| D3 | `ReplayDedup` unwired + 60 s TTL vs 24 h + config key absent | **SPLIT — "unwired" REFUTED; key-absent UPHELD; TTL UPHELD as default, overstated as universal** |
| D4 | length measured in codepoints, cap is UTF-16 code units | **REFUTED** (false premise) |
| D5 | payload content hash reused as bus-path forward dedup key | **UPHELD — and materially understated** |

---

## D1 — `contentIdentity()` keys frameless updates on a content hash

**Verdict: WEAKENED.** The code is reachable, so this is not dead code. But the stated harm is a
misdescription, and the code already documents the residual as a deliberate trade that replaced a
strictly worse defect.

### The reachability attack fails — this is genuinely live

`contentIdentity()` is reached only when `$seq === null` **and** `$frameId` is null/empty. The
`ingest()` call sites:

```
$ grep -rn -e "->ingest(" -e "ingestResponse(" -e "ingestBatch(" src/
src/Laravel/Providers/TeleframeServiceProvider.php:333:                        $root = $ingestor->ingest([
src/Teleframe/Bus/RedisStreamSink.php:173:        $root = $committer->ingest($update, $this->accountId, $frame);
src/Teleframe/Teleclient.php:42:        $root = $this->ingestor->ingest($update, $accountId);
src/Teleframe/Teleframe.php:71:        return $this->container->get(UpdateIngestor::class)->ingest($update, $accountId);
```

`src/Teleframe/Bus/RedisStreamSink.php:173` — the bus producer — passes `$frame`, so the frameless
path is not what the bus uses. But `Teleframe.php:71` and `Teleclient.php:42` are **public,
documented facade methods that pass no frame at all**. So `contentIdentity()` is production-
reachable. D1 is not a dead-code claim and should not be filed as one.

### The harm claim fails — two identical *messages* are not byte-identical *payloads*

```
$ php /tmp/tfadv/d1.php
two distinct messages (id/date differ):
  a = payload:eb2a627eb4d0f647d4...
  b = payload:04876acf0d2ff88f21...
  COLLIDE? NO
same message handed in twice:
  a = payload:eb2a627eb4d0f647d4...
  b = payload:eb2a627eb4d0f647d4...
  COLLIDE? YES
```

`contentIdentity()` is `CONTENT_PREFIX . sha256(canonicalJson($payload))` — it hashes the **entire**
payload. A Telegram message payload carries `id`, `peer_id`, `date`, `pts`. Two messages with the
same text differ in exactly those fields, so they hash differently and land on different
`frameKey()`s. The only thing that collides is **the same message arriving twice** — i.e. a
re-delivery — and collapsing a re-delivery is the correct answer, not a defect.

### Three guards the gap analysis does not mention

1. **`frameKey()` is not a bare hash.** `UpdateIngestor.php:1313-1336` probes downward and steps off
   a key held by a *different* constructor, so a genuine hash collision is non-destructive in that
   case.
2. **What it replaced was strictly worse.** `UpdateIngestor.php:1076-1083` states that the previous
   constant `(account_id, 0, 0)` meant "every frameless seq-less update of an account landed on one
   key, and `deleteUpdateChildren()` … then took the previous update's hand-authored children with
   it, on every arrival." That is silent, unbounded fact erasure. The content hash turns "a fact is
   silently erased" into "a duplicate record is collapsed" — the docblock's own words at
   `:1107-1116`, and the correct direction.
3. **It is pinned by tests in both directions, and they pass.**

```
$ vendor/bin/phpunit tests/Ingest/SeqLessFrameKeyedUpdateTest.php
......                                                              6 / 6 (100%)
Time: 00:33.580, Memory: 73.00 MB
OK (6 tests, 34 assertions)

$ grep -n "function test_" tests/Ingest/SeqLessFrameKeyedUpdateTest.php
122:    public function test_a_bus_entry_lands_on_a_negative_seq(): void
193:    public function test_a_redelivered_bus_entry_upserts_onto_one_row(): void
242:    public function test_two_bus_entries_carrying_the_same_payload_are_two_rows(): void
285:    public function test_one_frame_key_over_two_updates_collapses_to_a_single_row(): void
315:    public function test_a_frame_keyed_row_coexists_with_a_real_delivering_seq(): void
337:    public function test_the_same_frame_id_under_two_accounts_is_two_rows(): void
```

Line 242 is the gate against a dropped frame (two byte-identical payloads on the BUS path are two
rows). Line 285 pins the collapse on the frameless path as intended behaviour.

### Corrected statement

> `UpdateIngestor::contentIdentity()` derives the frameless fact key from `sha256` of the
> canonicalised payload. It is reachable through the public `Teleframe::ingest()` /
> `Teleclient::ingest()` faces (`src/Teleframe/Teleframe.php:71`, `src/Teleframe/Teleclient.php:42`),
> which pass no producer frame. Two *different* messages never collide — the hash covers `id`/`date`,
> which differ — so the residual is that a *byte-identical* frameless re-ingest collapses onto one
> row, which is the correct outcome for a re-delivery. This replaced a constant `(account_id, 0, 0)`
> key that destroyed the previous update's ~14 child tables on every arrival. Severity: **not
> operator-visible data loss**; a documented and two-sided-tested design trade, not a defect.

One caveat the code gets wrong about itself — filed as NEW-3 below.

---

## D2 — `src/Teleframe/Bus/UpdateDedup.php` referenced by nothing in `src/`

**Verdict: WEAKENED.** The grep is honest and I reproduce it. The framing — "dedup built, tested and
wired into nothing (DOUBLE-HANDLING)" — misrepresents a decision the operator already took.

### The grep is correct

```
$ grep -rn "UpdateDedup" src/
src/Teleframe/Bus/UpdateDedup.php:18:final class UpdateDedup
```

One hit: the class declaration. Repo-wide (excluding `vendor/`, `.git/`, `.ai/graphify-out/`), the
only other reference is its own test, `tests/Bus/UpdateDedupTest.php:7`. No container binding, no
`new UpdateDedup`, no string-name reference.

### The strongest case that this is *not* a defect: it is a scheduled deletion

```
$ grep -rn "UpdateDedup" .brain/verbatim-goals.md
.brain/verbatim-goals.md:3502:- **`UpdateDedup` (`src/Teleframe/Bus/UpdateDedup.php`) has zero `src/` callers** — **confirmed dead, and correctly so; not a goal.** ... Its docblock claims it *"prevents duplicate processing when … the Redis stream redelivers on consumer crash"*, but Cycle 37's landed upsert at `MirrorFactWriter::placeRow()` (`updateOrInsert` on the introspected primary key) now provides that convergence *at the row*, where it actually matters ... A payload-hash dedup in front of a converging writer would be a second, weaker mechanism with its own TTL window (3600s) and its own key space; **wiring it would risk dropping a legitimate *edit* as a "duplicate" of the pre-edit fact.** It is dead code with a stale rationale, **which is a deletion**, not a goal — and deletion is not what this index is for.

$ grep -rn "UpdateDedup" .brain/evidence/2026-10-12-options-briefs/ci.md
.brain/evidence/2026-10-12-options-briefs/ci.md:38:  UpdateDedup — ... "confirmed dead, and correctly so; not a goal… dead code with a stale rationale, WHICH IS A DELETION". **DELETE. Already adjudicated.**
```

So the same claim round 1 raises as a new defect was already adjudicated — and the adjudication
goes further than "dead": **wiring it is judged harmful**, because a payload-hash gate in front of a
converging writer would suppress a legitimate *edit* of a message as a "duplicate" of its pre-edit
fact. That is the same content-hash hazard this pass independently proves live on the bus path
(NEW-1). Round 1 cites `levlam`'s "most developers ignore even `update_id`" to argue the guard is
missing; the operator's own record argues the *specific* guard in this file is the wrong one.

### Corrected statement

> `UpdateDedup` has zero `src/` callers. This is **already adjudicated as a deletion**, not an
> unwired guard: `.brain/verbatim-goals.md:3502` and `.brain/evidence/2026-10-12-options-briefs/ci.md:38`
> both record "DELETE. Already adjudicated", with the reason that the converging upsert at
> `MirrorFactWriter::placeRow()` supplies the guarantee at the row and that wiring a payload-hash
> gate in front of it would drop legitimate edits. Severity: **hygiene — delete the class, its test
> and its docblock in one change**, and drop it from the defect ledger.

---

## D3 — `ReplayDedup` unwired, 60 s TTL vs 24 h, config key absent

**Verdict: SPLIT.** "Wired into no pipeline" is **REFUTED** — it is the most heavily exercised
component on the bus path, and it is the thing dropping updates. The missing config key is
**UPHELD** and is a real false-doc defect. The TTL argument is **UPHELD as the shipped default but
overstated as universal**, and it is not the reason this code is dangerous.

### REFUTED — it is wired, unconditionally, in the constructor

```
src/Teleframe/Handler/UpdateDispatcher.php:108:        $dedup = new ReplayDedup($sends, $dedupTtl, function (): void {
src/Teleframe/Handler/UpdateDispatcher.php:112:        $this->middleware = [$eliminator, $dedup, ...$middleware];
src/Teleframe/Handler/UpdateDispatcher.php:150:        $runner = $pipeline->then($this->middleware, $terminal);
```

`UpdateDispatcher.php:108` constructs it in the constructor body (not behind a flag, not opt-in),
line 112 puts it second in the onion after `EchoEliminator`, and line 150 runs every `dispatch()`
through it. There is no code path that constructs an `UpdateDispatcher` without it.

### UPHELD — the config key does not exist, and the doc claims it in the present tense

```
$ grep -rn "dedup_ttl" src/ docs/ tests/
src/Teleframe/Handler/Middleware/ReplayDedup.php:18: * own value and a Laravel coordinator reads ``teleframe.handler.dedup_ttl``.
docs/handlers.md:142:Laravel coordinator supplies `teleframe.handler.dedup_ttl`. On the fake

$ grep -rn "config(" src/Laravel/Providers/TeleframeServiceProvider.php | grep -i "dedup\|handler"
(no output)
```

The shipped config has no `handler` section at all — its top-level keys are `bot_token`,
`webhook_secret`, `webhook_require_secret`, `api_id`, `api_hash`, `dc_id`, `live_mode`,
`primary_account_id`, `identity`, `botmap`, `user_session`, `bot_session`, `vault`, `realtime`,
`logging`, `dashboard`, `telegram_web`, `relay`. And the provider supplies **no** TTL at all:

```
$ sed -n '148,161p' src/Laravel/Providers/TeleframeServiceProvider.php
        $this->app->singleton(UpdateDispatcher::class, static function ($app): UpdateDispatcher {
            $sends = $app->bound(CacheInterface::class)
                ? $app->make(CacheInterface::class)
                : new InMemoryCache;

            return new UpdateDispatcher(
                $app->make(HandlerRegistry::class),
                new Pipeline,
                $app,
                $sends,
                logger: $app->make(LoggerInterface::class),
            );
        });
```

`dedupTtl` is absent, so the constructor default `int $dedupTtl = 60` (`UpdateDispatcher.php:99`) is
what ships. **60 seconds is the real shipped value.**

**On the brief's question — is this an intentional extension point rather than a broken promise?**
No. An extension point would be phrased as something a host *may* supply. Both texts use the
present indicative: `ReplayDedup.php:18` "a Laravel coordinator **reads**" and `docs/handlers.md:142`
"a Laravel coordinator **supplies**". Both describe behaviour that does not exist. The genuine
extension point — the constructor parameter — is real and is described correctly one sentence
earlier ("The TTL is constructor-injected (default 60s)"). So this is a false-doc defect of the same
class as the V1.3 refusal finding, just small.

### The TTL/in-process claim is true of the default and overstated as universal

`TeleframeServiceProvider.php:149-151` prefers a host-bound PSR-16 cache and falls back to
`new InMemoryCache`:

```
$ grep -rn "CacheInterface::class" src/Laravel/Providers/TeleframeServiceProvider.php
149:            $sends = $app->bound(CacheInterface::class)
150:                ? $app->make(CacheInterface::class)

$ grep -rn "bind(CacheInterface\|singleton(CacheInterface\|CacheInterface::class," src/
(no output)
```

This package never binds PSR-16 itself, so on a stock host the fallback is used and the window is
genuinely process-scoped — `InMemoryCache.php:19-23` says so in its own docblock ("this class is the
SHIPPED DEFAULT behind `ReplayDedup` whenever the host binds no PSR-16 cache"). But a host that
binds a Redis PSR-16 store gets a durable window. So "in-process, cannot survive the restart" is
**true of the shipped default, false as a general statement**.

### But the 24 h argument is beside the point

Comparing 60 s against the 24 h retention wall is a real observation, and requirement 4 of the
gap analysis's §5 stands. It is however not why this component is dangerous. Measured behaviour is
in D5/NEW-1: the TTL is irrelevant, because the key does not vary.

### Corrected statement

> `ReplayDedup` **is wired** — constructed unconditionally at `UpdateDispatcher.php:108` and run
> second in the onion for every dispatch. The genuine defect is narrower: `ReplayDedup.php:18` and
> `docs/handlers.md:142` both assert in the present tense that a Laravel coordinator reads
> `teleframe.handler.dedup_ttl`, and no such key exists in `src/Laravel/config/teleframe.php` while
> `TeleframeServiceProvider.php:153-160` passes no `dedupTtl` at all — so 60 s is the shipped
> default. Severity: **LOW — a two-sentence documentation correction.** Drop the "unwired"
> sub-claim: it is false, and it inverts the component's role (it is the active dropper).

---

## D4 — length measured with `mb_strlen` (codepoints) while the cap is UTF-16 code units

**Verdict: REFUTED. The premise is false.** The Telegram cap is documented in **characters**, and
`mb_strlen()` counts code points, which is what "characters" means. This is the outcome the brief
flagged as high-value if true, and it is a genuine false positive in round 1.

### The authoritative wording — the cap, verbatim

`https://core.telegram.org/bots/api`, captured to `/tmp/tfadv/botapi.md` (762 355 bytes):

```
$ grep -n "4096" /tmp/tfadv/botapi.md | head -20
5165:| text | String | Yes | Text of the message to be sent, 1-4096 characters after entities parsing |
5902:| text | String | Optional | Text of the message to be sent, 0-4096 characters after entities parsing. Pass an empty text to show a "Thinking…" placeholder. |\
7143:| text | String | Optional | New text of the message, 1-4096 characters after entity parsing; required if _rich\_message_ isn't specified |\
7269:| text | String | Optional | New text of the message, 1-4096 characters after entity parsing; required if _rich\_message_ isn't specified |\
9663:| message\_text | String | Text of the message to be sent, 1-4096 characters |\
10478:| text | String | _Optional_. Brief description of the game or high scores included in the game message. ... 0-4096 characters. |\

$ grep -n "1024" /tmp/tfadv/botapi.md | head -12
2175:| quote | String | _Optional_. ... 0-1024 characters after entities parsing. ...
4768:| caption | String | _Optional_. Caption of the animation to be sent, 0-1024 characters after entities parsing |
4787:| caption | String | _Optional_. Caption of the audio to be sent, 0-1024 characters after entities parsing |
4804:| caption | String | _Optional_. Caption of the document to be sent, 0-1024 characters after entities parsing |
4829:| caption | String | _Optional_. Caption of the live photo to be sent, 0-1024 characters after entities parsing |
4856:| caption | String | _Optional_. Caption of the photo to be sent, 0-1024 characters after entities parsing |
4902:| caption | String | _Optional_. Caption of the video to be sent, 0-1024 characters after entities parsing |
4921:| caption | String | _Optional_. Caption of the voice message to be sent, 0-1024 characters after entities parsing |
5420:| caption | String | Optional | New caption for media, 0-1024 characters after entities parsing. If not specified, the original caption is kept. |\
```

**Every** length cap in the Bot API is worded **"characters"**. The word "UTF-16" appears in this
document *only* on entity fields:

```
$ grep -ni "utf-16\|code unit\|utf16" /tmp/tfadv/botapi.md | head -20
2109:| offset | Integer | Offset in [UTF-16 code units](https://core.telegram.org/api/entities#entity-length)<br> to the start of the entity |
2110:| length | Integer | Length of the entity in [UTF-16 code units](https://core.telegram.org/api/entities#entity-length) |
2127:| position | Integer | Approximate quote position in the original message in UTF-16 code units as specified by the sender |
2178:| quote\_position | Integer | _Optional_. Position of the quote in the original message in UTF-16 code units |
```

Telegram is precise about the distinction *in the same document*: it says "UTF-16 code units" when it
means them and "characters" when it means characters.

### The entities page scopes UTF-16 to a DIFFERENT field — and never mentions the cap

`https://core.telegram.org/api/entities`, captured to `/tmp/tfadv/entities.md` (18 739 bytes):

```
$ sed -n '94,95p' /tmp/tfadv/entities.md
UTF-16 is used when computing the length and offsets of entities in the MTProto and bot APIs, by counting the number of UTF-16 code units (**not** code points).

$ grep -ni "4096\|message length\|maximum.*length" /tmp/tfadv/entities.md
(no output)
```

The UTF-16 rule is scoped to **"the length and offsets of entities"** — the `MessageEntity.offset` /
`.length` pair. The 4096/1024 caps do not appear on that page at all. Round 1 conflated the two, which
is exactly the trap the brief named.

### The root cause is round 1's own limits-lane requirement R42

```
$ sed -n '636,652p' .brain/evidence/2026-10-17-research-limits-bans.md
### R42 — "Characters" means **UTF-16 code units**. This is the most-missed measurement rule.

**What, officially:** *"UTF-16 is used when computing the length and offsets of entities in the
MTProto and bot APIs, by **counting the number of UTF-16 code units (not code points)**."*
...
**Source:** `core-entities.md` (https://core.telegram.org/api/entities#utf-16)
```

R42 quotes the entity rule accurately and then generalises it to the word "characters" — which the
Bot API uses for a *different* quantity. It propagates into requirement 19 (`:1089-1091`) and into
the gap analysis's §5 item 7.

Worth recording: R42's own proposed falsification test is *"a string measured in code points is
accepted, proving the rule is enforced as UTF-16"* (`:1091`). Run live, that test **fails** — you can
send 4096 emoji to Telegram. The gate was authored but never executed, which is why a false premise
survived into the defect report.

### The second sub-claim is also false — nothing is conflated

> gap analysis: *"`text` (1–4096) and `caption` (0–1024) are separate limits with different floors;
> conflating them under-validates captions 4×."*

```
$ sed -n '114,115p' src/Teleframe/Notify/CapabilityTable.php
        'text_message' => ['feature' => 'text_message', 'base' => 4096, 'unit' => 'chars', 'premiumMultiplier' => 1.0],
        'caption' => ['feature' => 'caption', 'base' => 1024, 'unit' => 'chars', 'premiumMultiplier' => 1.0],

$ sed -n '29,50p' src/Teleframe/Notify/CapabilityCheck.php
    public function checkText(string $text, PremiumStatus $premium): CapabilityCheckResult
    {
        $effective = $this->table->effective('text_message', $premium->premium());
        $length = mb_strlen($text);
    ...
    public function checkCaption(string $caption, PremiumStatus $premium): CapabilityCheckResult
    {
        $effective = $this->table->effective('caption', $premium->premium());
        $length = mb_strlen($caption);
```

Two separate table rows, two separate methods, two separate lookups, both declared `'unit' => 'chars'`.
Nothing is conflated and captions are not under-validated 4×. This sub-claim contradicts the gap
analysis's own §3, which correctly praises "`CapabilityTable` correctly separates text and caption".

### Reachability, for completeness

Both methods are live — `NotifyService.php:185`, `:263` (`checkText`), `:309`, `:566` (`checkCaption`),
with the checker built at `src/Laravel/NotifyServiceProvider.php:321`. So the code is reachable; it
is simply correct.

### Corrected statement

> **There is no defect.** The Telegram message-length cap is documented in **characters**
> (`core.telegram.org/bots/api`: "1-4096 characters after entities parsing"; every caption row
> "0-1024 characters"), and `CapabilityCheck::checkText()`/`checkCaption()` measure with
> `mb_strlen()`, i.e. Unicode code points, which is the correct reading of "characters". The UTF-16
> code-unit rule in `core.telegram.org/api/entities` applies to **entity `offset`/`length` only** —
> a different field — and that page never mentions the 4096/1024 caps. Requirement R42 of
> `2026-10-17-research-limits-bans.md` is the defect: it generalises the entity-offset unit to the
> message-length cap. **Delete D4 and R42; do not spend a repair on it.** The gap analysis's §6
> recommendation ("D4 … is the right first repair") should be withdrawn.

This also removes the only item on the gap analysis's "next move" list that was described as
independently verifiable.

---

## D5 — the payload content hash is reused as the bus-path forward dedup key

**Verdict: UPHELD — and materially understated. Round 1 has the mechanism right and the blast radius
wrong by orders of magnitude.**

Round 1 says two *legitimate identical messages* are suppressed as replays of each other. What the
code actually does is suppress **every message of a given constructor**, because the bus path's
`$array` is not a payload at all — it is a one-key stub — and `$ts` is always null.

### The bus path hands the pipeline a one-key identity stub

`src/Teleframe/Bus/IngestConsumer.php:583`:

```
$ sed -n '569,584p' src/Teleframe/Bus/IngestConsumer.php
                if ($this->onRouted !== null) {
                    // The matched entry fans into the handler pipeline too —
                    // one shape, one pipeline (friction I.1). The hook returns
                    // a bool (HandlerSink::handle always true); it is honoured
                    // only as a diagnostic, never as the forward signal —
                    // the entry reached the target stream.
                    //
                    // THE HOOK RECEIVES THE IDENTITY, NOT THE PAYLOAD. This
                    // is the same minimal identity row the event path has
                    // always handed the pipeline (`Update::fromMirror()`:
                    // `['_'] => ctor` and nothing else), so the two intake
                    // rows stay convergent — and a handler that needs payload
                    // fields reads the committed row, which is what S2's
                    // horizontal relations exist to make cheap.
                    $handled = ($this->onRouted)(['_' => $entry['constructor']], $entry['account_id']);
```

This is deliberate (D-039 bus inversion: the v2 entry names the committed row
`(account_id, seq, position)`, per `StreamSchema::CANONICAL_KEYS`). The problem is what happens next
to that stub.

`src/Teleframe/Handler/HandlerSink.php:24` drops `$ts` entirely:

```
        $this->dispatcher->dispatch(Update::fromBus($update, (int) (string) $source));
```

`Update::fromBus(array $update, int $accountId, ?int $ts = null)` — third argument never passed, so
`$ts === null`. And `Update::updateId()` (`Update.php:41-50`) is
`sha1($accountId."\0".$ts."\0".json_encode($array))`.

⇒ **`updateId()` on the bus path is `sha1(accountId . "\0" . "" . "\0" . '{"_":"updateNewMessage"}')`
— a per-(account, constructor) CONSTANT.**

`forwardKey()` returns `'u:'.$update->updateId()` for exactly this shape
(`UpdateDispatcher.php:499-506`), `$this->forwarded` is **never cleared**, `FORWARD_CAP` is 1024
with FIFO eviction, and the dispatcher is a container singleton
(`TeleframeServiceProvider.php:148`). There is **no degeneracy guard on the bus branch** — the
`return null` escape hatch at `UpdateDispatcher.php:486-488` is `source === 'event'` only.

### Proven by execution, against the real dispatcher

```
$ php /tmp/tfadv/d5.php
dispatched: 500
handler ran: 1 times
updateId() of two independent bus frames identical? YES
updateId = e9fd993ed851365a7e5eca81ee4e6376fa9e90c7
seenReplays (ReplayDedup drops) = 499
```

500 dispatches of exactly what `IngestConsumer.php:583` + `HandlerSink.php:24` produce → the handler
ran **once**.

And it is not merely `ReplayDedup`'s 60 s TTL doing the dropping. With `ReplayDedup` neutralised by
an always-miss PSR-16 cache:

```
$ php /tmp/tfadv/d5b.php
ReplayDedup disabled (always-miss cache)
dispatched: 500
handler ran: 1 times
seenReplays = 0  (0 => forwardKey() is the dropper)
```

`forwardKey()` is an **independent second mass-drop**: 499 of 500 dropped with `seenReplays === 0`,
so nothing reached `ReplayDedup`'s counter. Two separate constant-key mechanisms, either one
sufficient.

**Operator-visible consequence:** on the bus path a host handler fires **at most once per
(account, constructor) per process**. The second `updateNewMessage` of an account and every one
after it is silently discarded — no exception, no log, no dead-letter. The event path is guarded
(`UpdateDispatcher.php:405-470` documents exactly this hazard and closes it); the bus path is not.

### Corrected statement

> **CRITICAL.** `UpdateDispatcher::forwardKey()`'s bus branch returns
> `'u:'.$update->updateId()`, and on the bus path `updateId()` is a **per-(account, constructor)
> constant**: `IngestConsumer.php:583` hands the routed hook `['_'] => $entry['constructor']` (a
> one-key identity stub, no payload) and `HandlerSink.php:24` calls `Update::fromBus()` without
> `$ts`, so `Update::updateId()` reduces to `sha1(accountId . "\0" . "" . '{"_":<ctor>"}')`.
> `ReplayDedup` (`UpdateDispatcher.php:108`, keyed on the same `updateId()`) and `forwardKey()`
> therefore each independently drop every bus update after the first of its constructor; `$this->forwarded`
> is never cleared and the dispatcher is a container singleton. Measured: 500 bus dispatches → handler
> runs **once**, via either mechanism alone. This is not duplicate suppression of identical
> messages; it is **total starvation of the bus handler path**. The event path already carries a
> "does this key discriminate?" guard (`UpdateDispatcher.php:405-470`) — the bus path needs the same
> guard, and `IngestConsumer.php:583` needs to publish `seq`/`position` so a discriminating key
> exists at all.

---

## New defects found by this pass that round 1 missed

### NEW-1 — CRITICAL: the bus-path handler mass-drop (the D5 mechanism, at full severity)

Stated in full above under D5. Filed separately because round 1 split it across two claims (D5 as a
duplicate-suppression nuance, D3 as an unwired guard) and neither conveys that the bus handler path
runs **once per constructor per process**. This is the largest defect in the whole exercise and it
should displace D4 as the first repair.

Fix shape, both halves required:
1. `IngestConsumer.php:583` — publish the committed row identity it already holds
   (`seq`/`position` are on `$entry`) rather than a bare constructor stub, and pass `$entry['ts']`.
2. `UpdateDispatcher::forwardKey()` — apply the same "does this key discriminate?" refusal the event
   branch already has, so a degenerate key is forwarded rather than silently deduped.

### NEW-2 — the testing surface and the production surface disagree on the bus frame shape, which is what hid NEW-1

```
$ sed -n '73,84p' src/Teleframe/Testing/FakeDispatcher.php
    /** @param array<mixed> $fixture */
    private function frameFrom(array $fixture): Update
    {
        $update = (array) ($fixture['update'] ?? []);
        $accountId = (int) ($fixture['account_id'] ?? 0);
        $ts = isset($fixture['ts']) ? (int) $fixture['ts'] : null;

        return Update::fromBus($update, $accountId, $ts);
    }

$ sed -n '28,38p' tests/Handler/ReplayDedupTest.php
    public function test_same_payload_dispatched_twice_only_runs_once(): void
    {
        $ran = 0;
        $registry = new HandlerRegistry;
        $registry->onMessage(function (Update $u) use (&$ran): void {
            $ran++;
        });

        $fake = new FakeDispatcher(
            [
                ['update' => ['_' => 'updateNewMessage', 'message' => 'same'], 'account_id' => 7, 'ts' => 1000],
```

`ReplayDedupTest` feeds the bus path a **full payload plus a `ts`** — a shape
`HandlerSink`/`IngestConsumer` **never produce**. Production produces `['_'] => ctor` with `ts ===
null`. The test therefore exercises a code path that does not exist in production, which is why
499-of-500 handler starvation sits behind a green suite. `test_distinct_payloads_never_collide` is
vacuous against real intake for the same reason: it varies `message`, which production never carries.

This is an instance of the repo's own already-recorded failure class ("bug-pinning tests"), and it
should be added to that list. Fix: make `ReplayDedupTest` (and the standalone smoke fixture) use the
production stub shape, and add a test that N distinct entries of the *same* constructor each reach the
handler.

### NEW-3 — `contentIdentity()`'s docblock overstates its own safety

`UpdateIngestor.php:1118-1121` states the frameless collapse is "NOT reachable on the bus, which is
**the only producer that can re-deliver** and the only one where two identical payloads are
genuinely two facts." The first clause is true (the bus mints a frame); the second is false —
`Teleframe::ingest()` (`src/Teleframe/Teleframe.php:71`) and `Teleclient::ingest()`
(`src/Teleframe/Teleclient.php:42`) are public, frame-less, documented faces, and a host calling
either twice re-delivers on the frameless path. The **conclusion is unaffected** (collapsing a
byte-identical re-delivery is right), but the justification is wrong, and a future reader who relies
on "the only producer that can re-deliver" to conclude the residual is unreachable would be misled.

### NEW-4 — round 1's own §0 accounting is internally inconsistent, and two research files are missing from the corpus table

```
$ for f in .brain/evidence/2026-10-17-research-*.md; do printf "%-46s R:%-4s R-:%-4s\n" "$(basename $f)" "$(grep -c "^### R[0-9]" $f)" "$(grep -c "^### R-[0-9]" $f)"; done
2026-10-17-research-appconfig-limits.md        R:0    R-:0
2026-10-17-research-content-media.md           R:52   R-:0
2026-10-17-research-delivery.md                R:0    R-:48
2026-10-17-research-framework-lessons.md       R:0    R-:0
2026-10-17-research-gap-repair.md              R:0    R-:0
2026-10-17-research-limits-bans.md             R:58   R-:0

$ ls .brain/evidence/2026-10-17-research-*.md | xargs -n1 basename
2026-10-17-research-appconfig-limits.md
2026-10-17-research-content-media.md
2026-10-17-research-delivery.md
2026-10-17-research-framework-lessons.md
2026-10-17-research-gap-repair.md
2026-10-17-research-limits-bans.md
```

Two findings:
1. The gap analysis's §0 Total row claims **175 + 17**. Its own table sums to 52 + 58 + 48 =
   **158**. (My first count of `delivery.md` returned 0 because that lane numbers requirements
   `### R-01`; both formats were counted.)
2. **Two research files on disk are absent from the §0 table entirely**: `appconfig-limits.md`
   (387 lines, "does Telegram publish the limits our `CapabilityTable` hardcodes, at runtime, so a
   package can read them instead of hardcoding?") and `gap-repair.md` (412 lines, the gap-detection
   and gap-repair *algorithm*). Neither has ever been triaged against `src/`.

So "175 requirements" is neither the table's own sum nor the corpus on disk.

### NEW-5 — `contentIdentity()`'s own "replaced something worse" argument implies a *new* latent bug that is documented but unguarded

`UpdateIngestor.php:1076-1083` records that the old constant key meant `deleteUpdateChildren()` "took
the previous update's hand-authored children with it, on every arrival." The content hash fixes the
*key*, but `writeUpdate()` still calls `deleteUpdateChildren($key)` then `writeUpdateChildren()`
unconditionally on every arrival (`UpdateIngestor.php:1449-1450`). That is correct for a re-delivery.
The residual the docblock names at `:1298-1302` — a hash collision between two frames whose
**constructor is identical**, which is indistinguishable from a re-delivery — remains unguarded and
requires a 45-bit collision. Not promoted as a defect (negligible probability, self-documented), but
it should be carried forward as a known residual rather than dropped: the gap analysis's §5 item 1
("content hash is banned as an identity") would, if implemented literally, also have to address it.

---

## Round-1 requirements this pass could NOT verify

Recorded so the gap is visible rather than silently trusted. **This pass attacked 5 claims, not 175
requirements.** Everything below remains exactly as trustworthy as it was after round 1 — no better.

**Never examined at all:**

- `2026-10-17-research-delivery.md` — all **48** requirements (`### R-01`–`### R-48`). This is the
  largest untested body and it supplies the governing claim of the whole exercise (§1.3, "Telegram
  guarantees the *bookkeeping*, not the *delivery*") and §5 items 1–6 and 10. Unverified.
- `2026-10-17-research-limits-bans.md` — **56 of 58** requirements. Only R42 (REFUTED above) and R43
  were read. R42 is now known to be unreliable, which lowers prior confidence in its 57 siblings;
  they have not been spot-checked.
- `2026-10-17-research-content-media.md` — **48 of 52**. Only R1–R4 were read in passing, and only as
  the contrast case for D4. Given that R42 in the sibling lane was a false generalisation, the
  content lane's other generalisations are untested.
- `2026-10-17-research-framework-lessons.md` — all **17 lessons**. Zero read this pass.
- `2026-10-17-research-appconfig-limits.md` — **entire file untriaged**, and it is not in the gap
  analysis's table. It asks directly whether `CapabilityTable`'s hardcoded limits can be replaced by
  a runtime `appConfig` read, which bears directly on the (now-refuted) D4 and on the gap analysis's
  §3 praise of `CapabilityTable`. High-value, unverified.
- `2026-10-17-research-gap-repair.md` — **entire file untriaged**, also absent from the table. It
  covers the gap-detection algorithm, which is exactly the subject of the operator's own D2/D3
  reasoning about `ReplayDedup`'s TTL. High-value, unverified.

**Specific unverified claims inside the 5 attacked claims:**

- **`levlam` / `tdlib/telegram-bot-api#126`** — the "most developers ignore even `update_id`" quote,
  used by both the gap analysis §1 and D2. Not re-obtained; `firecrawl search` is broken on this host
  and I did not guess a URL. It is quoted from a capture I did not read.
- **The 24-hour retention wall** (`core.telegram.org/bots/api#getting-updates`, "they will not be kept
  longer than 24 hours") — not re-scraped this pass. It was captured into `/tmp/tfadv/botapi.md`;
  `grep -n "24 hour"` on that capture was not run, so the figure is carried on round 1's authority.
- **`core.telegram.org/api/flood`, `/api/broadcasts`, `/api/messages` "no longer exist"** — not
  re-tested. Given that `firecrawl` returns HTTP 200 with a "Page not found" body rather than a 404
  on this host, "no longer exists" is an inference from body text and is fragile.
- **The "dead captures" claim** (`core-flood.md`, `L3-flood.md`, `core-rate-messages.md`,
  `core-sendBroadcast.md` are 1.2 KB of boilerplate) — **not verifiable under this brief**, which
  forbids touching `.firecrawl/`.
- **The gap analysis §3 "verified-correct" block** — I re-ran the entity-parser suite because it is
  cheap and it passes as claimed (`OK (28 tests, 95 assertions)`, reproduced above). The other three
  §3 items (webhook secret-token verification, error isolation, durable backfill cursor) were **not**
  re-verified; they were read at second hand.

**One thing noticed in passing and deliberately not pursued:** `MirrorUpdateIngester.php:74-92`
carries a long comment stating that `inserted > 0` "can fire on a write that destroyed facts, and
nothing downstream can tell," and that it is "NOT fixed here, deliberately." That is a self-declared
known limitation, not a round-1 finding, and attacking it was out of scope for this pass.

---

## Net effect on the gap analysis's "next move"

The gap analysis §6 nominates D4 as "a real, isolated, provable bug with a small blast radius and a
clear fix … the right first repair." **D4 is refuted.** The repair should be NEW-1 (bus-path handler
starvation), which is larger, independently reproducible in ~15 lines, and is a prerequisite for any
claim that this package delivers updates to a host handler on the bus path. D2 should be closed as an
adjudicated deletion rather than carried as an unwired-guard defect. D3 reduces to a two-sentence doc
fix. D1 should be re-filed as a documented trade with a known residual, not a loss bug.