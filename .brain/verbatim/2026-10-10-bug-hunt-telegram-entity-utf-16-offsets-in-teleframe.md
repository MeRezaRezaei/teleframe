You are an L4 read-only bug-hunt child in the Teleframe repo at /home/me/Documents/projects/teleframe (git branch main). The working tree is DIRTY and ~25 other agent lanes are actively editing it concurrently.

## ABSOLUTE RULES (violating any fails the task)
- NEVER edit, create, write, append, stage, commit, revert, stash or checkout ANY file. Not even a scratch file. Read-only means read-only. Do NOT write to /tmp either if avoidable; if you must write output, keep it inside your own memory and print to stdout.
- NEVER run migrations. NEVER run `php artisan teleframe:*`. NEVER write to any database.
- NEVER run `bin/regenerate` or `bin/generate-*.php` in write mode.
- Every command MUST be bounded: `timeout -k 5 <secs> <cmd>` where <secs> is between 10 and 40. Exit code 124 is a NAMED FAILURE you must report explicitly.
- You MAY run read-only PHP one-liners that only READ files and print, e.g. `timeout -k 5 30 php -r '...'`.

## YOUR SLICE: Telegram MessageEntity OFFSET/LENGTH UNITS
Per https://core.telegram.org/api/entities, entity `offset` and `length` are measured in **UTF-16 code units** — NOT bytes, NOT Unicode codepoints. This is because Telegram clients are mostly JavaScript/Java and index by UTF-16 code unit.

The wire schema is `src/Schema/schema/sources/api_full.tl` (layer 227). Find the `MessageEntity` constructor and quote it with file:line as the spec basis. Look for something like:
`messageEntityBold#bd610bc9 offset:int length:int = MessageEntity;`

### Find EVERY place entity offsets/lengths are PRODUCED or CONSUMED in PHP.
Start from these known areas and expand from there:
- `src/Teleframe/Message/` — MessageFactory, MessageCompiler, EntityParser
- HTML/markdown rendering or conversion of entities to text
- `src/Teleframe/Mirror/` — mirroring to DB
- search indexing / tokenization / full-text search (there is a `tf_message_search` table and `tf_message_entities` table)
- any `substr()`, `mb_substr()`, `mb_strlen()`, `strlen()`, `str_split()`, `preg_split`, `mb_strpos`, `grapheme_*` call applied to an entity offset or length, or used to slice a message text at an entity offset
- the migrations `2026_09_14_200011_create_tf_message_entities_tables.php` and `2026_09_29_000300_create_tf_message_search_table.php` — what column types are offset/length?

### Specifically determine:
1. Is any code treating an entity offset as a **BYTE offset into a UTF-8 string**? (i.e. using `strlen`/`substr`/`str_split`/`strpos` on UTF-8 text where UTF-16 code units are meant). This silently corrupts ANY message with non-ASCII (emoji, CJK, Persian/Arabic).
2. Is any code treating it as a **CODEPOINT offset**? (i.e. `mb_strlen` with UTF-8). Also wrong for astral-plane chars: one codepoint = 2 UTF-16 units, so an emoji is miscounted.
3. Is there a correct UTF-16 conversion function somewhere in the codebase (e.g. a helper that converts byte offset -> UTF-16 offset via `mb_convert_encoding($s,'UTF-16LE','UTF-8')` and dividing length by 2, or `iconv_strlen($s,'UTF-16LE')`)? If yes, report it with file:line and report which call sites use it and which do NOT.

### METHOD — mandatory
- For EVERY finding: quote the .tl/spec basis AND the PHP line, both with file:line.
- REFUTE each suspicion before reporting it. A suspicion you checked and disproved goes in your RULES OUT with the evidence (e.g. "a test at tests/... asserts this and passes", or "the code slices via iconv_strlen at file:line").
- Distinguish CONFIRMED (you actually ran it / read the whole function) from SUSPECTED (static reasoning only).
- Do NOT pad with speculation. Real refuted findings beat a padded list.
- Actively try to REFUTE: it is entirely plausible this codebase handles UTF-16 correctly and you will find nothing. If so, that is a valuable answer — report it clearly with the evidence of how you verified it.

### RETURN FORMAT (your final message, exact structure)
1. `GROUND TRUTH` — the MessageEntity .tl constructor(s) with file:line; the spec statement about UTF-16 code units and where you verified it; how many distinct code sites produce/consume offsets.
2. `FINDINGS` — numbered. Each: severity (CRITICAL/HIGH/MEDIUM/LOW), `file:line`, the defect, a concrete trigger (e.g. "message '🎉' with entity offset 0 length 1"), confidence, and the refutation check you ran.
3. `RULES OUT` — suspicions REFUTED, with evidence.

I'll start by orienting myself in the repo and finding the spec basis.

Found a strong lead in `MessageSearchIndexer`. Let me read the key consumers.

Now let me run runtime probes and the actual tests.

Both producers emit correct UTF-16. Now hunting for **consumers** that slice text at entity offsets.

Now let me probe the remaining suspicions: consumer-side validation, and the trailing-newline spec rule.

Key probes done. Let me finish with a consumer sweep and confirm the pre-block trailing-newline behavior.

Critical check: does text truncation happen BEFORE entities are computed?

I have complete evidence. Writing the report.

---

## 1. GROUND TRUTH

**The `.tl` constructors (layer 227)** — `src/Schema/schema/sources/api_full.tl:725-749`. Every one carries the identical pair; 25 constructors total:

```
725: messageEntityUnknown#bb92ba95 offset:int length:int = MessageEntity;
731: messageEntityBold#bd610bc9   offset:int length:int = MessageEntity;
734: messageEntityPre#73924be0    offset:int length:int language:string = MessageEntity;
735: messageEntityTextUrl#76a6d327 offset:int length:int url:string = MessageEntity;
746: messageEntityFormattedDate#904ac7c7 … offset:int length:int date:int = MessageEntity;
```

The same union is mirrored in `src/Core/MTProto/TL/Schema/UserScopeSchema.php:377-393`.

**The spec statement.** Fetched `https://core.telegram.org/api/entities` live. Verbatim, under *Entity length*:

> "Special care must be taken to consider the length of strings when generating message entities as the number of **UTF-16 code units**, even if the message itself must be encoded using UTF-8."
>
> "UTF-16 is used when computing the length and offsets of entities in the MTProto and bot APIs, by counting the number of UTF-16 code units (not code points)."
>
> "Code points in the BMP (U+0000 to U+FFFF) count as 1… Code points in all other planes count as 2, because they are encoded into two UTF-16 code units (also called surrogate pairs)."

The doc also names the exact algorithm this codebase implements: *"converting the text to UTF-16, and then taking the byte length divided by 2."* A secondary rule on the same page: *"the length of an entity must not include the length of trailing newlines or whitespaces, rtrim entities before computing their length."*

**Code sites producing or consuming offsets — exhaustive count: 4 classes, 0 slicing consumers.**

| Role | Site | Correct? |
|---|---|---|
| Primitive | `src/Core/Entities/EntityParser.php:395-400` | ✅ correct |
| Producer (HTML) | `EntityParser.php:344,346,351,358` (`traverseDomNode`) | ✅ |
| Producer (MD) | `EntityParser.php:89,118,148,185,233,266,278,303,315,325` | ✅ |
| Consumer (validation only) | `MarkdownEntityParser.php:181-186` | ✅ |
| Consumer (structural only) | `MessagePlanValidator.php:132-138` | ⚠️ see F1 |
| Pass-through | `NotificationSender.php:210`, `UserScopeTransport.php:270-272` | ✅ verbatim |
| Storage | `2026_09_14_200011…php:37-38`, `TfMessageEntity.php:33-34` | ✅ plain `integer` |
| **Slicing a message at an entity offset** | **none exist** | n/a |

---

## 2. FINDINGS

### F1 — `MessagePlanValidator` accepts codepoint/byte-offset entities with no bounds check · **MEDIUM** · CONFIRMED (executed)

`src/Teleframe/Message/MessagePlanValidator.php:132-138` checks only `is_int` and non-negative:

```php
132:  $offset = $entity['offset'] ?? null;
133:  $length = $entity['length'] ?? null;
134:  if (! is_int($offset) || $offset < 0) { … }
137:  if (! is_int($length) || $length < 1) { … }
```

No `getUtf16Length`, no `strlen`, no `mb_strlen` appears anywhere in the file. Executed proof:

```
ACCEPTED codepoint-offset plan: [{"_":"messageEntityBold","offset":1,"length":3}]   // text "😀abc"
ACCEPTED wildly-OOB plan:     [{"_":"messageEntityBold","offset":0,"length":9999}]  // text "abc"
```

**Trigger:** a host builds a plan by hand as `['text' => '😀abc', 'entities' => [['_'=>'messageEntityBold','offset'=>1,'length'=>3]]]` thinking in codepoints. Validator passes. Telegram receives offset 1 (the high surrogate of 🎉) and bolds the wrong span — or rejects with `ENTITY_BOUNDS_INVALID` (`RpcErrorCatalog.php:251`).

**Why MEDIUM and not CRITICAL:** the library's own entry point `MarkdownEntityParser::spans()` *does* validate (`:181-186`) and byte-offset callers are caught by it (probe below). This validator is the second gate, on the path used by `NotificationSender::plan()` (`NotificationSender.php:133-140`) and any host writing plans directly — and it is the gate that is supposed to catch exactly this.

**Refutation check I ran:** I tried to find *any* path where this validator is the sole guard against a byte offset. `MarkdownEntityParser::spans('😀abc', [offset 4, length 3])` **threw** `Span [messageEntityBold] @4+3 exceeds text length (5 UTF-16 units).` — so the template path is guarded. The unguarded path is a hand-built plan array, which `TypecheckTest.php:79` shows is a supported shape (`['type'=>'bold','offset'=>0,'length'=>1]` at the factory layer). Not reachable from the built-in parsers; reachable from any consumer.

---

### F2 — MD/HTML `<b>bold</b>  ` entity length includes trailing whitespace, violating the rtrim rule · **LOW** · CONFIRMED (executed)

Spec: *"the length of an entity must not include the length of trailing newlines or whitespaces, rtrim entities before computing their length."*

`EntityParser.php:266` and `:303` compute the span length as the raw running delta:

```php
266:  $lenUnits = $utf16Offset - $entry['start_offset'];
```

Executed:

```
md "**bold**  " → text='bold  '  entity=[{"offset":0,"length":4}]
md "```\nx\n```" → text="\nx\n"   entity=[{"offset":0,"length":3}]   // trailing \n inside the length
```

The bold entity covers `"bold "` — 4 units where the marked text is 4 chars +2 trailing spaces is wrong; the entity swallows a trailing space it was not asked to mark. The pre block includes the trailing newline.

**Why LOW:** the units are correct (4 IS the right UTF-16 count for the span the delimiter actually encloses); this is a spec-conformance nit about *which* characters the span covers, not a unit error. Telegram is tolerant here in practice. A pre block's trailing `\n` is also arguably part of the fenced block. I flag it because it is a real, reproducible divergence from a rule stated on the same page I verified units against.

**Refutation check I ran:** I checked whether this is intentional — no comment at `:263-273` or `:300-310` mentions rtrim, and no test asserts the trailing-space case. `tests/Core/EntityParserTest.php` asserts only ASCII clean cases (offsets 0/6/12, lengths 3/5/8). So it is unconsidered, not deliberate.

---

## 3. RULES OUT

**R1 — "Any code treats an entity offset as a BYTE offset into UTF-8."** REFUTED. Exhaustive sweep for `substr`/`mb_substr`/`mb_strlen`/`strlen`/`str_split`/`mb_strpos`/`strpos`/`preg_split` co-occurring with an entity offset returns **nothing**. Every `substr($…, $offset, …)` hit in `src/` is MTProto framing (`TLSerializer.php:61`, `TLDecoder.php:98`, `EncryptedConnection.php:611`, `WebSocketFrameCodec.php:255`) or S3/store chunking (`StoreService.php:1564`, `Backup/Chunker.php:29`) — byte offsets into binary, which is correct. The *only* byte arithmetic on entity-adjacent text is `strlen($utf16) / 2` at `EntityParser.php:399`, which is byte arithmetic on a **deliberately-converted UTF-16LE buffer**, exactly as the spec prescribes.

**R2 — "Any code treats an offset as a CODEPOINT offset."** REFUTED for all library-produced offsets. `getUtf16Length()` measured directly:

```
emoji 🎉   bytes=4  codepoints=1  utf16=2   ← codepoint≠UTF-16, and the code returns 2
cjk    你好  bytes=6  codepoints=2  utf16=2
fa     سلام  bytes=8  codepoints=4  utf16=4
```

Executed end-to-end through both parsers on text where the three units all diverge:

```
htmlToEntities("<b>🎉</b> tail")   → length 2   (byte-count would be 4, codepoint-count 1)
markdownToEntities("a🎉**b**")     → offset 3, length 1   (byte offset would be 5)
htmlToEntities("<b>a🎉</b>")       → length 3 where text is 5 bytes / 3 units
```

Correct on every axis. The only codepoint-offset acceptance is F1, which is a *missing validation*, not a computation.

**R3 — "Is there a correct UTF-16 conversion helper, and is it used consistently?"** YES, and consistently. **`src/Core/Entities/EntityParser.php:395-400`**:

```php
public static function getUtf16Length(string $text): int
{
    $utf16 = mb_convert_encoding($text, 'UTF-16LE', 'UTF-8');
    return strlen($utf16) / 2;
}
```

This is the spec's own "simple, but not very efficient" algorithm, verbatim. It is `public static` and used at **all 12 producer sites** in the class (`:89,118,148,185,233,266,278,303,315,325,344,358`) plus the one external call site, `MarkdownEntityParser.php:181`. Grep for `getUtf16Length|utf16` across `src/` and `tests/` returns nothing outside these two files — **there is no parallel, non-UTF-16 implementation anywhere in the repo**, so there is no site that could drift from it. `grep -rn "iconv"` across `src/` returns zero hits; the `mb_convert_encoding` route is the sole conversion.

**R4 — "A UTF-16→byte/codepoint slice consumer exists (HTML rendering of entities, a `toHtml()`, an entity-text extractor)."** REFUTED — **no such consumer exists in this repo at all.** `grep` for `entitiesToHtml|toHtml|entitiesTo|renderEntit|parseEntities|sliceText|entityText` across `src/` and `tests/`: zero matches. Entities are produced and shipped; they are never re-rendered to markup in PHP here. `HtmlAttachment.php:74` escapes with `htmlspecialchars($value, ENT_QUOTES|ENT_SUBSTITUTE, 'UTF-8')` and never sees an offset. The two directionally-related files, `MessageFactory.php` and `MessageCompiler.php`, contain `entities` only in docblocks and return-type annotations — no offset arithmetic.

**R5 — "`MessageSegmenter`/`NotifyService` truncate text with `strlen`/`substr`, corrupting entity offsets."** REFUTED, and worth stating because it was my strongest prior suspicion. `MessageSegmenter.php:107-118` does byte-slice with `strlen`/`substr` and a manual non-ASCII back-off loop; `NotifyService.php:411-424` uses `mb_substr`. Neither ever sees an entity. The ordering is correct: `NotificationSender.php:208` calls `$this->plan($text, $label)` on the **already-truncated** `$text`, so entities are computed against the final string that goes on the wire — never against a pre-truncation version. Truncating after building entities would be the bug; the code does the opposite. (These paths emit plain-text notifications with `entities === []` anyway.)

**R6 — "Search indexing miscounts entity offsets."** REFUTED. `MessageSearchIndexer::tokenize()` (`MessageSearchIndexer.php:266`) takes a raw `string $text` and never reads `entities` at all — grep for `offset` in that file hits only comments about token-count bounds (`:209-237`). `tf_message_search` has no `offset`/`length` column; the migration's own header (`:22-78`) is entirely about FULLTEXT-vs-tsvector and `string('token',255)`. The tokenizer is also independently UTF-8-careful, using `mb_strcut` over bytes with the reasoning spelled out at `:601-611` — a *different* concern from entity units, correctly handled.

**R7 — "The migrations store offsets in a unit-unsafe column type."** REFUTED. `2026_09_14_200011_create_tf_message_entities_tables.php:37-38` — `$table->integer('offset'); $table->integer('length');` — signed32-bit integers, matching the .tl `offset:int`. Cast to `'integer'` on the models (`TfMessageEntity.php:33-34`, `TfBusinessChatLinkEntity.php:31`, `TfDialogFilterTitleEntities.php:34`) and `'int'` on the generated models. Max UTF-16 units in a 4096-char message is 8192 — three orders of magnitude inside the range. Unit-agnostic storage of an already-correct unit is correct. Note `tf_message_entities` (singular) was **retired** — its facts live in `tf_messages_entities`, per the note at `2026_09_29_000100_create_tf_mirror_gap_tables.php:17-45`.

**R8 — "Mirroring re-writes or transforms offsets."** REFUTED. The mirror path is pure pass-through: `MirrorFactDecomposer`/`MirrorFieldDecomposer`/`MirrorChunkDecomposer` contain **zero** `offset` hits outside comments. `tests/Backfill/MultiEndpointHistoryLandsCases.php:301-313` is notable — it explicitly asserts *"the stored message text must be the one the entity offsets were computed against"* and *"the bold entity must index into the stored text: offset/length are meaningless"* — i.e. the suite already guards the text/entity coherence invariant, in the one place it could break.

**Test evidence:** `vendor/bin/phpunit tests/Core/EntityParserTest.php tests/Message/ tests/Notify/UserScopeSenderTest.php` → **OK (79 tests, 227 assertions)**, exit 0. `MarkdownEntityParserTest.php:82-89` (`test_utf16_bounds_are_enforced`) asserts precisely the astral-plane case: `spans('😀 hi', [offset 3, length 2])` is accepted — 3 units is correct because 😀 is 2 units, and a codepoint-thinking implementation would have rejected it. `UserScopeSenderTest.php:95` asserts the transport forwards `offset` verbatim.

**Commands:** all24 were `timeout -k 5` bounded (10–40 s); none timed out, no exit 124. Read-only throughout — no file, migration, generator, or database write. `git status --short` shows only the 5 pre-existing dirty files from other lanes, none of them mine.
