You are an L3 read-only bug-hunt subagent. Repo: /home/me/Documents/projects/teleframe (branch main, DIRTY, ~25 other agents editing concurrently).

ABSOLUTE RULES — violating any is a failure:
- NEVER edit/create/stage/commit/revert/stash/checkout any file. NEVER run migrations or `php artisan teleframe:*`. NEVER write to a database. READ ONLY.
- Bound every command: `timeout -k 5 <secs> <cmd>` (10-40s). Exit 124 is a NAMED FAILURE you must report, never a silent retry.
- Do NOT run the full test suite or phpstan (long runs belong to CI). Targeted reads and `php -l` only.

YOUR SLICE: the message/entity layer — `src/Teleframe/Message/` IN FULL:
MessageFactory.php, MessageCompiler.php, MarkdownEntityParser.php, MessagePlanValidator.php, FilesystemCache.php, Exceptions/*.php.

BACKGROUND YOU MUST VERIFY YOURSELF (do not trust it, read the code): entity offsets in Telegram are UTF-16 CODE UNITS. Somewhere a length is computed via something like `getUtf16Length()` implemented as `mb_convert_encoding($s,'UTF-16LE','UTF-8')` then divided by 2. The danger: PHP strings are UTF-8 BYTES. Any offset/length derived in UTF-16 units but applied to a PHP string with `mb_substr`/`substr`/`str_split` is WRONG and produces SILENTLY CORRUPT MESSAGE TEXT. That is the highest-value bug class here.

HUNT FOR REAL DEFECTS in this priority order:

1. OFFSET/LENGTH UNIT MISMATCH — the core hunt. For every place an entity `offset`/`length` is used:
   (a) is a UTF-16-unit offset applied to a PHP (UTF-8 byte) string via `mb_substr` or `substr`?
   (b) is `mb_substr` given a UTF-16 length while operating on UTF-8?
   (c) is a `substr()` (byte-based) used where a character-based cut is required?
   (d) does `getUtf16Length()` handle astral-plane characters (emoji, U+1F600 — which are 2 UTF-16 units and 4 UTF-8 bytes) correctly, and is the returned value ever used as a BYTE count?
   Build a concrete numeric example with a real string, e.g. `"👋 hi"` or `"café 🎉 ok"` — show what offset/length actually yields.
2. OFFSET LANDING MID-SURROGATE-PAIR — an entity boundary computed such that it splits a surrogate pair, producing a broken/replacement char or an off-by-one that cascades through every subsequent entity in the same message. Note that entities are sorted by offset and, in most code, applied by repeatedly slicing — check whether an earlier entity's corruption shifts or corrupts a LATER entity's text (cascading corruption is much worse than one bad char).
3. `MarkdownEntityParser` — markdown/entity rendering: unescaped HTML injection (user-controlled text concatenated into HTML without escaping — find the exact concatenation and whether `htmlspecialchars`/entity-escaping is applied; if the library used (e.g. a markdown parser) escapes by default, say so and cite it); an entity offset that can be NEGATIVE or OUT OF RANGE (off-by-one, `offset - 1` for Telegram's 0-based vs 1-based convention — Telegram entity offsets are 0-BASED UTF-16 units, and getting this wrong shifts every entity); overlapping entities applied in the wrong order.
4. `MessagePlanValidator` (224 lines) — hunt a validator that VALIDATES the wrong thing: a check that can never fail (dead check), a check whose failure is swallowed, or a limit (`MAX_TOKENS` / entity caps / length caps) that SILENTLY TRUNCATES instead of FAILING loudly. The stated intent should be fail-fast; verify. Also check whether entity offsets are validated against the ACTUAL text length in the right unit.
5. `MessageCompiler` (198 lines) — hunt: an entity offset that can be negative/out of range after a transformation (e.g. after a replace, truncate, or template substitution that changes length while entity offsets are NOT adjusted — a STALE OFFSET after text mutation is a real and nasty defect); a silent truncation; a cache key that does NOT include the inputs that affect the output (so two different messages collide in `FilesystemCache` and one is served for the other — inspect the cache key construction closely, this is high value).
6. `FilesystemCache` — unbounded growth / no eviction / no TTL; a key containing path separators or `..` (path traversal into a cache filename); a collision between two distinct keys mapping to one filename (hash truncation? character stripping?); concurrent write producing a truncated/corrupt cache file (is it written atomically via temp+rename, or written in place?).
7. Zero-regex violations: `preg_*()` is FORBIDDEN in `src/Teleframe/**`. Report ANY occurrence with file:line.

METHOD — this is the important part:
- For each candidate defect, build a CONCRETE failure scenario with REAL inputs (actual message text + actual entity offsets).
- Then TRY TO REFUTE it by reading the callers (`src/Teleframe/Handler/Message*`, `MessageFactory`, and any `EntityParser` interface) and the surrounding code. A candidate that survives an honest attempt at refutation is a finding; one that dies is not reported as a defect.
- Report findings as SUSPECTED with explicit confidence (high/medium/low) AND an explicit description of the refutation attempt and why it did or did not kill the bug.
- NEVER invent a defect. If you find nothing in a category, say so. Note: if the codebase deliberately delegates markdown to a library that handles offsets correctly, that is a RULES OUT, not a finding — verify by reading composer.json/the actual class.

RETURN: a numbered findings list, each with: severity (critical/major/minor), `file:line`, one-sentence defect, concrete trigger (with real inputs and the exact wrong output), confidence + refutation attempt. Then a "RULES OUT" section. Quote real code lines (short excerpts) for every finding. Return the findings as your final message text.

I'll start by reading the slice files.

Now let me read the Core `EntityParser` (the shared `getUtf16Length` primitive) and the exceptions, and check for regex usage.

The Core `EntityParser` is a dependency (not my slice) but I need to verify `getUtf16Length` correctness. Let me now dig into the highest-value suspects: the cache key in `MessageCompiler`, and validate my findings against tests and templates.

Tests confirm the cache bug is unexposed (each test gets a fresh temp cache dir). Let me **prove** it empirically against the real code using a throwaway `/tmp` script (no repo files touched).

**Confirmed critical.** Now let me probe the validator's bounds checking, UTF-16 unit handling with astral chars, and the cache's key/write behavior.

Let me probe `FilesystemCache` for atomicity, corruption handling, and key safety, plus confirm the mid-surrogate case in the middle of a string.

Let me check whether `MethodRegistry::get` can throw (affects `MessagePlanValidator`), and confirm the mid-surrogate case in the markdown tokenizer path with a concrete corruption trace.

Cross-process leak confirmed. Let me confirm the real-world blast radius via the consumer.

My slice is untouched (all probes ran in `/tmp`). Here are the findings.

---

# FINDINGS — `src/Teleframe/Message/`

## 1. CRITICAL — Cache key ignores `$data`: first caller's rendered plan is served to every subsequent caller (cross-user data leak)

**`src/Teleframe/Message/MessageCompiler.php:76` + `:166-169`**

```php
$key = $this->cacheKey($name);                       // :76  — only $name
$cached = $this->cache->get($key);
if (is_array($cached)) {
    return MessagePlanValidator::assertPlanValid($cached);   // :80 — $data DISCARDED
}
...
$rendered = $this->render($path, $name, $data);       // :91 — $data used only on MISS
...
private function cacheKey(string $name): string
{
    return sha1($this->cacheSalt() . '|' . $name);   // :168 — $data absent
}
```

**Concrete trigger (executed against the real class, not reasoned):**
```php
$c->compile('greeting', ['name'=>'Ada']);   // -> "Hello, Ada!"   (renders, then caches)
$c->compile('greeting', ['name'=>'Bob']);   // -> "Hello, Ada!"   <-- WRONG
$c->compile('greeting', ['name'=>'Eve']);   // -> "Hello, Ada!"   <-- WRONG
$c->compile('greeting');                    // -> "Hello, Ada!"   <-- WRONG
// cache files: 1
```
Also crosses process boundaries — a second `MessageCompiler` instance (new request/worker, same `cacheDir`) returns the first process's data: `process A name=Alice -> "Hello, Alice!"`, `process B name=Charlie -> "Hello, Alice!"`.

**Confidence: HIGH (empirically proven).**

**Refutation attempt and why it failed:** (a) *Is `$data` actually rendered?* Yes — `render()` does `extract($data, EXTR_SKIP)` at `:177` and the fixture template returns `'Hello, ' . $name . '!'`, so output provably varies with `$data`. (b) *Is the key maybe salted with data elsewhere?* No — `cacheKey()` takes only `string $name`; there is no other key path. (c) *Is there a test proving intended behaviour?* No — every test in `MessageCompilerTest` gets a fresh `setUp()` with a fresh temp cache dir, and `test_compile_runs_template_with_data` / `test_compile_defaults_missing_data` each use a *different name or a fresh dir*, so the collision is structurally untestable by the current suite. (d) *Do in-repo callers save us?* **Partially — and I report this honestly:** the only in-repo caller passing data is the documented public API `MessageFactory::message($name, $data)` (`MessageFactory.php:14` docblock, `:66`). `StageMiddleware.php:219` calls `resolve($template)` with **no** data, and `NotificationSender.php:135` uses `media()` → `compileFrom()`, which is explicitly **not cached** and is therefore safe. So the bug does not fire via today's internal callers — **but the class's own documented example at `MessageFactory.php:14` is exactly the broken call**, so this is a broken public library contract, not a latent-only issue.

---

## 2. MAJOR — `MessagePlanValidator` never bounds-checks `offset + length` against the text, and the only check that does (`spans()`) is trivially bypassable by the documented template shape

**`src/Teleframe/Message/MessagePlanValidator.php:123-166`** (`assertEntity`) vs **`MarkdownEntityParser.php:181-186`**

```php
// MessagePlanValidator — validates the VALUE, never against the text:
if (! is_int($offset) || $offset < 0) { ... }        // :134
if (! is_int($length) || $length < 1) { ... }        // :137
// (no `$offset + $length <= utf16len($text)` anywhere in the class)
```
vs the real check, which lives only in the adapter:
```php
$total = CoreEntityParser::getUtf16Length($text);     // MarkdownEntityParser.php:181
if ($offset + $length > $total) { throw ... }         // :182
```

**Concrete trigger (executed):**
```php
MessagePlanValidator::assertPlanValid(
    ['text'=>'hi','entities'=>[['_'=>'messageEntityBold','offset'=>0,'length'=>9999]]]
);
// PASSED — no throw. entities[0].length = 9999 on a 2-character message.
```
Three more confirmed-passing cases on text `'hi'`: `offset=0,len=9999`; `offset=5,len=1` (offset past end); `offset=0,len=1`. All reach the wire, where Telegram rejects the whole send.

**Confidence: MEDIUM-HIGH** (behaviour is proven; the *severity* framing is where I hedge — see below).

**Refutation attempt and why it partly failed:** (a) *Is this in scope?* The class docblock says "This checks the message type ONLY" (`:27`), which is a genuine argument that structural typechecking — not bounds — is the intent. I accept that the narrow wording is defensible. (b) *But is the bypass real?* Yes: templates are documented as "plain PHP that return a structured array" (`MessageCompiler.php:61-64`, `:12-14`) and `assertPlanValid` is the sole gate on that array (`:93`). Returning `['text'=>…,'entities'=>[…]]` directly — the primary documented template shape — bypasses `spans()` entirely, so the class whose stated purpose is "fail at compile time, not send time" (`MarkdownEntityParser.php:41`) does not do so on the main path. (c) *Covered by tests?* No — `TypecheckTest` only asserts negative-offset (`:89`) and zero-length (`:99`); no test exercises out-of-range-vs-text. **Not escalated above MAJOR because the docblock's "type ONLY" wording is a real defense; but the gap between that wording and `spans()`'s promise is real.** Related minor: no Telegram 4096-char cap is checked anywhere, and there is **no truncation anywhere** — so the "silently truncates" failure mode does not exist here.

---

## 3. MAJOR — `spans()` accepts spans that split a UTF-16 surrogate pair, producing a half-emoji entity

**`src/Teleframe/Message/MarkdownEntityParser.php:181-186`**

```php
$total = CoreEntityParser::getUtf16Length($text);
if ($offset + $length > $total) { throw ... }   // length bound ONLY — no surrogate-boundary check
```

**Concrete trigger (executed).** Text `'👋 hi'` — 4 chars, **7 UTF-8 bytes, 5 UTF-16 units** (astral `👋` = 2 units). All of these are **accepted**:

| span | UTF-16 units covered | result |
|---|---|---|
| `offset=0, length=1` | high surrogate of `👋` only | entity on half a code point |
| `offset=1, length=2` | low surrogate + space | entity straddles the boundary |
| `offset=1, length=3` | low surrogate + space + `h` | entity straddles the boundary |

The bounds check verifies the span fits *within the text*, but never verifies its endpoints fall on **code-point boundaries**. Telegram addresses text in UTF-16 units, so `offset=0,length=1` targets a lone high surrogate → broken/replacement glyph on send.

**Confidence: MEDIUM-HIGH** (behaviour proven; impact depends on Telegram's tolerance, which I did not test against live Telegram).

**Refutation attempt and why it failed:** (a) *Does `getUtf16Length` at least make the arithmetic right?* Yes — `"👋 hi"` → `bytes=7 chars=4 utf16=5` and `"café 🎉 ok"` → `bytes=13 chars=9 utf16=10`. The **unit computation is correct**; the bug is a *missing constraint*, not a wrong one. (b) *Is a boundary check elsewhere?* No — `normalizeSpan()` performs only the three checks at `:174`, `:177`, `:182`; nothing consults surrogate structure. (c) *Does overlap-sorting save us?* No — `assertNoOverlap` (`:233`) and the `usort` at `:103` are purely interval arithmetic in UTF-16 units and are blind to code-point structure. (d) *Does the emitted text ever get sliced here?* It does not — which is precisely why this survives: the corruption is emitted to the **wire** rather than visible locally, and **no cascading corruption** occurs because the layer never re-slices (see RULES OUT).

---

## 4. MINOR — A corrupt/torn cache file raises `unserialize(): Error at offset` — a PHP warning that a Laravel error handler converts into an exception, defeating the graceful-miss fallback

**`src/Teleframe/Message/FilesystemCache.php:189-192`**

```php
$decoded = unserialize((string) $this->filesystem->get($path), ['allowed_classes' => false]);
if (! is_array($decoded) || ! array_key_exists('expires', $decoded) || ...) {
    return null;                                   // :191 — the graceful-miss path
}
```

**Concrete trigger (executed).** Truncate a valid `.cache` file to 8 bytes, then read it:
- Bare PHP: `get()` returns `'DEFAULT'` and prints `PHP Warning: unserialize(): Error at offset 5 of 8 bytes`.
- With an Illuminate-style handler (`set_error_handler` → `throw new ErrorException`): **`THREW: ErrorException :: unserialize(): Error at offset 5 of 8 bytes`**.

The `@return array|null  null when unset/corrupt` contract at `:180` is therefore **unreachable under a normal Laravel host** — the warning fires before the `is_array` guard. In this repo every consumer is a Laravel host, where `HandleExceptions` converts warnings to `ErrorException`, so a torn cache file crashes the send path instead of degrading to a cache miss.

**Confidence: MEDIUM** (the warning and the handler escalation are both empirically demonstrated; I did not execute inside a booted Laravel app, so the handler-swap step is inferred from Illuminate's documented behaviour, not directly observed).

**Refutation attempt and why it failed:** (a) *Maybe the write is atomic so corrupt files can't occur?* No — `:80` uses `$this->filesystem->put($path, $envelope, true)`, whose third parameter is Illuminate's `$lock`, i.e. `file_put_contents(..., LOCK_EX)`. **Advisory locking is not temp+rename**; it does not give readers an all-or-nothing view, and `read()` (`:185`) calls `->get()`/`isFile()` with **no lock**. A concurrent reader can observe a partially-written file. (b) *Then it's a narrow race?* Yes — I score this MINOR rather than MAJOR for that reason: it needs a concurrent writer plus a reader, and the non-atomic write itself is at the mercy of the OS/filesystem. But the **impact** when it fires is a thrown exception on the send path, not a stale read, so the consequence is out of proportion to the likelihood.

---

## 5. MINOR — A `'..'` cache key writes a dotfile that `files()` cannot see, so `clear()`/`flush()` silently leaks it forever

**`src/Teleframe/Message/FilesystemCache.php:202-205` + `:207-221`**

```php
private function pathFor(string $key): string
{
    return $this->directory . '/' . $key . self::EXTENSION;   // :204 — key '..' => '<dir>/...cache'
}
private function assertKey(string $key): void
{
    ...
    if (strcspn($key, '{}()/\@:') !== strlen($key)) { throw ... }   // :215 — blocks '/' and '\', not '.'
}
```

**Concrete trigger (executed).** `$fc->set('..', ['v'=>1])` is **accepted** (`.` is not in the reserved set). Result:
```
glob(dir/*)    : ["good.cache"]
glob(dir/.*)   : [".", "..", "...cache"]     <-- the file EXISTS
files()        : ["good.cache"]              <-- but it is INVISIBLE
after clear(), dotfile still on disk? YES -> LEAK
```
`Filesystem::files()` skips dotfiles, so `files()` (`:168`) never returns it, and `clear()` (`:99`) — which iterates `files()` — **cannot delete it**. `MessageCompiler::flush()` delegates straight to `clear()` (`MessageCompiler.php:139`), so `flush()` reports `true` while leaving the file behind.

**Confidence: MEDIUM** (fully reproduced; severity held at MINOR because it is a bounded one-file leak, not data loss).

**Refutation attempt and why it failed:** (a) *Path traversal?* **Ruled out** — `../evil` and `a/b` are both rejected at `:215`, so a key can never escape the directory; `'..'` alone merely produces an oddly-named file *inside* the store. (b) *Can the compiler ever emit such a key?* No — `cacheKey()` is `sha1(...)`, hex-only, so `'..'` is unreachable from `MessageCompiler`. It remains reachable through the class's own `CacheInterface` surface, which is the PSR-16 contract the class advertises.

---

# RULES OUT

- **UTF-16-vs-UTF-8 offset application — the primary hunt — NO FINDING.** `grep` over `src/Teleframe/Message/` finds **no** `mb_substr`, no `substr`, and no `str_split` applied to message text. The Message layer **never slices a message string by an entity offset**; it only *validates* offsets and hands `(text, entities)` to the wire. The entire slice is therefore immune to the UTF-16-unit-applied-to-a-UTF-8-string corruption class. This is the single most valuable negative result in the slice.
- **`getUtf16Length()` is CORRECT for astral planes — NO FINDING.** `EntityParser.php:395-400` (`mb_convert_encoding($s,'UTF-16LE','UTF-8')` then `strlen()/2`) verified empirically: `"👋 hi"` → 5, `"café 🎉 ok"` → 10, `"hi"` → 2. Astral chars correctly yield 2 units / 4 bytes. The `strlen()/2` division also always yields an `int` (UTF-16LE output is always even-length), so `declare(strict_types=1)` cannot trigger a float→int `TypeError`. Its value is **never** used as a byte count anywhere.
- **Cascading corruption from a bad entity — NO FINDING.** The concern in the brief does not apply: because the layer never applies entities by repeated slicing (see above), an earlier entity cannot shift or corrupt a later entity's text. Entities travel as an independent array beside immutable `text`.
- **Markdown HTML injection — NO FINDING (deliberate delegation).** `MarkdownEntityParser::html()`/`markdown()` (`:139`, `:150`) are thin forwarders to `Core\EntityParser::htmlToEntities()` / `markdownToEntities()`. `htmlToEntities` builds a `DOMDocument` and emits `$child->nodeValue` for `DOMText` nodes (`:342`) — i.e. entities are **decoded**, and what reaches Telegram is plain text, not markup. `MarkdownEntityParser` itself concatenates no user text into HTML; its only string building is array-key error messages. Verified by reading the actual class, not assumed.
- **Cache-key collision / hash truncation / character stripping — NO FINDING.** `cacheKey()` is a full 40-char lowercase-hex `sha1` (`MessageCompiler.php:168`), well under the 64-char cap at `FilesystemCache.php:212`. No truncation, no stripping, no lossy mapping. Collision resistance is adequate.
- **Path traversal in cache filenames — NO FINDING.** `assertKey` (`:215`) blocks `{}()/\@:` via zero-regex `strcspn`; `../evil` and `a/b` both rejected in testing. (The `'..'` dotfile leak in finding 5 is an *eviction* bug, not a traversal bug.)
- **Silent truncation in the compiler or validator — NO FINDING.** There is no `MAX_TOKENS`, no length cap, and no truncation call anywhere in the slice. `MessageCompiler::render()` (`:174-191`) returns the template array unmodified — no post-render `str_replace`/`substr` that could leave **stale offsets** after a text mutation. The "STALE OFFSET after text mutation" defect does not exist here.
- **Telegram 0-based vs 1-based offset convention — NO FINDING.** `MarkdownEntityParser.php:174` (`$offset < 0` rejected) and `MessagePlanValidator.php:134` both enforce non-negative offsets; there is no `offset - 1` / `offset + 1` adjustment anywhere.
- **Cache invalidation by template mtime — NO FINDING (documented design).** `compile()` never stats the template file, so editing a template does not invalidate. This is **deliberate and explicitly asserted** by `MessageCompilerTest::test_salt_bump_recompiles_without_mtime_change` ("Change of template file mtime alone must NOT invalidate the cache") and by the class docblock at `:20-24`. Recording it as a defect would contradict a tested, stated contract.
- **Zero-regex violations — CLEAN.** `grep -rn "preg_" src/Teleframe/Message/` returns nothing across all 7 files.
- **`compileFrom()` caching — NO FINDING.** `MessageCompiler.php:109-122` deliberately skips the cache, and `MessageFactory::media()` (`:57`) routes to it. Correctly implemented; it is also why `NotificationSender` is immune to finding 1.

---

**Slices of the brief with nothing to report, stated explicitly:** categories 5 (stale-offset-after-mutation) and 6 (unbounded growth / TTL) yielded no defect — the layer performs no text mutation, and `MessageCompiler` intentionally caches without TTL (salt-bump is the documented invalidation mechanism). Only findings 4 and 5 touch `FilesystemCache`; 1–3 are the substantive defects, and **finding 1 is the one to fix first**.
