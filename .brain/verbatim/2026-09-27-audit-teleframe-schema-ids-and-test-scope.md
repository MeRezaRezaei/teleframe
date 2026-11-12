READ-ONLY audit in the PHP repo /home/me/Documents/projects/teleframe. Another agent works in this tree: DO NOT create/modify/delete any file, DO NOT run any git write command, DO NOT run the test suite. Reason from source only. Wrap EVERY bash command in `timeout -k 5 <secs> <cmd>`. grep and file reads are fine.

TASK A — schema ground truth. In src/Schema/schema/sources/api.tl (and api_full.tl if present), find and report VERBATIM, with the exact line numbers:
  1. the `messages.sendMessage` line — quote the FULL line, and report its declared constructor id (is it fef48f62?).
  2. the `inputReplyToMessage` line — quote the FULL line and report its declared constructor id. Is it 3bd4b7c2? State the actual value you find, and whether the claimed value matches.
  3. the `messages.sendMedia` line — quote the FULL line, its id, and confirm whether it declares `reply_to:flags.0?InputReplyTo`.
  4. all `inputReplyTo*` constructors with their ids and their required fields (so we can confirm the claim that inputReplyToMessage is the only variant whose REQUIRED field is a bare message id).
  5. Do the same id check against src/Schema/schema/methods-mtproto.json (grep for "inputReplyToMessage" and report the id recorded there, and the "reply_to" field's flag annotation for messages.sendMessage).
  Quote real lines with `grep -n` output. If the claimed ids do NOT match, say so loudly — that is the key finding.

TASK B — locate the fake scope used by the new wire test. `tests/Notify/UserScopeTopicWireTest.php` uses a class `FakeUserScope` in namespace MeRezaRezaei\Teleframe\Tests\Notify. Find where it is defined (grep for "class FakeUserScope" under tests/ and src/). Read it and report, with file:line:
  - its `resolver()`, `onlyParams()`, `methods()` methods
  - whether `onlyParams()` returns EXACTLY the array the transport handed to the scope call() (i.e. no post-processing, no renaming, no filtering)
  - whether the resolver's scope captures params by reference such that a mutation after the call would be visible in onlyParams()
This matters: a test is only as strong as the seam between the transport and the encoder.

Return a compact bullet report with file:line and short verbatim quotes. Flag anything that does not match the description.

I'll run both audits in parallel via subagents... actually these are quick greps, let me just do them directly.

## TASK A — schema ground truth

**1. `messages.sendMessage` — id `fef48f62` ✅ CONFIRMED**
- `src/Schema/schema/sources/api.tl:2495` and `api_full.tl:2439` — identical:
```
messages.sendMessage#fef48f62 flags:# no_webpage:flags.1?true ... peer:InputPeer reply_to:flags.0?InputReplyTo message:string random_id:long reply_markup:flags.2?ReplyMarkup entities:flags.3?Vector<MessageEntity> ... = Updates;
```
No top-level `reply_to_msg_id`. ✅ The defect premise in the test docblock is real.

**2. `inputReplyToMessage` — id `3bd4b7c2` ✅ CONFIRMED (claimed value matches)**
- `api.tl:1734` / `api_full.tl:1731`:
```
inputReplyToMessage#3bd4b7c2 flags:# reply_to_msg_id:int top_msg_id:flags.0?int reply_to_peer_id:flags.1?InputPeer quote_text:flags.2?string quote_entities:flags.3?Vector<MessageEntity> quote_offset:flags.4?int monoforum_peer_id:flags.5?InputPeer todo_item_id:flags.6?int poll_option:flags.7?bytes = InputReplyTo;
```
- Third copy, byte-identical: `src/Core/MTProto/TL/Schema/UserScopeSchema.php:254` (a vendored `LINES` mini-schema). All three agree.

**3. `messages.sendMedia` — id `330e77f` ✅ `reply_to:flags.0?InputReplyTo` CONFIRMED**
- `api.tl:2496` / `api_full.tl:2440`: `... peer:InputPeer reply_to:flags.0?InputReplyTo media:InputMedia message:string random_id:long ... = Updates;`

**4. All `inputReplyTo*` constructors**
| ctor | id | required (non-flag) fields | file:line |
|---|---|---|---|
| `inputReplyToMessage` | `3bd4b7c2` | `reply_to_msg_id:int` | api.tl:1734 |
| `inputReplyToStory` | `5881323a` | `peer:InputPeer`, `story_id:int` | api.tl:1735 |
| `inputReplyToMonoForum` | `69d66c45` | `monoforum_peer_id:InputPeer` | api.tl:1736 |
| `inputReplyToEphemeralMessage` | `4119b95e` | `id:int` | **api.tl:1737 only** |

⚠️ **FLAG — the "only variant whose required field is a bare message id" claim is only true by accident of a stale mirror.** `inputReplyToEphemeralMessage#4119b95e id:int = InputReplyTo;` is also a variant whose sole required field is a bare message id. It is absent from `api_full.tl` (which stops at MonoForum, api_full.tl:1731-1733) and absent from `UserScopeSchema.php`. The claim holds for the *live registry* only because the registry reads a mirror that predates that constructor.

**5. `src/Schema/schema/methods-mtproto.json` — the id is NOT recorded there**
- `grep -c "inputReplyToMessage"` → **0**. `grep -n "3bd4b7c2"` → **0 hits**. The catalogue has 823 entries under `methods` and **no type constructors at all** (top-level keys: `_generated, api(str), layer, layers, source, wire, methods`). So the claimed `3bd4b7c2` cannot be corroborated from the JSON — only from the `.tl` sources and `UserScopeSchema`.
- `messages.sendMessage` **is** there (`"id": "0xfef48f62"`, line 22310), and its `reply_to` field annotation is `{"name":"reply_to","type":"InputReplyTo","flag_word":"flags","bit":0}` — ✅ matches `flags.0?InputReplyTo`.
- 10 `InputReplyTo` occurrences total = type *references* from methods, not definitions.

⚠️ **FLAG — the runtime registry reads `api_full.tl`, not `api.tl`.** `TLRegistry.php:239` `MIRROR_FILES = ['api_full.tl','mtproto_full.tl']`; `:271` loads from `schema/sources/`. So the test's `api.tl:2495` / `api.tl:1734` citations in docblocks (test:67,92,93) point at a file the registry does **not** parse — the real source at runtime is `api_full.tl:2439` / `:1731`. Ids are identical, so the assertions are sound, but the line references are documentation-only, and `TLRegistry.php:335-350` already documents one constructor (`messages.searchGlobal`) where `api_full.tl` has genuinely diverged from `api.tl`.

## TASK B — `FakeUserScope`

**Definition: `tests/Notify/FakeUserScope.php:24`** — `final class FakeUserScope`, namespace `MeRezaRezaei\Teleframe\Tests\Notify` (`:5`). The test file is in the same namespace with **no `use` import** (test:5-13), so it resolves to this one. ⚠️ There is a **second, unrelated** `class FakeUserScope extends UserAccountScope` at `tests/Support/FakeUserScope.php:21` — used by Backup/Daemon/Console/Store tests. Different class, not in play here.

- **`resolver()` — `:60-67`**
  ```php
  public function resolver(): \Closure
  {
      return function (): self { $this->resolutions++; return $this; };
  }
  ```
  Zero-arg closure, increments `$resolutions`, returns the same instance. Matches the real `AccountRelay::scope()` seam.
- **`onlyParams()` — `:91-98`** — returns `$this->calls[0]['params']` verbatim; the only guard is a `count($this->calls) !== 1` throw (`:93-95`).
- **`methods()` — `:85-88`** — `array_map(fn($call) => $call['method'], $this->calls)`.

**Does `onlyParams()` return EXACTLY the array handed to `call()`? ✅ YES.**
`call()` at `:73-82` does `$this->calls[] = ['method' => $method, 'params' => $params];` — a straight store, no rename, no filter, no normalisation. And the transport side is clean too: `UserScopeTransport::dial()` at `src/Teleframe/Notify/UserScopeTransport.php:382-387` does `$scope->call($method, $params)` with `$params` untouched, then only shapes the *return* value. The `$wire` array built in `sendMessage()` (`:236-253`) / `sendDocument()` (`:285-291`) is what lands verbatim. The seam is faithful in both directions.

**Does the resolver capture params by reference? ❌ NO — and it does not need to.** The resolver takes **no parameters at all**; it is a no-arg scope supplier. Params never pass through it, so by-reference capture is inapplicable. Because PHP arrays are value types and `call()` copies `$params` into `$this->calls`, a later mutation of the caller's array variable is **not** visible in `onlyParams()` — which is the correct isolation for this assertion (the test wants the state *at call time*). Nested **objects** inside the params are shared by handle, so an in-place object mutation after the call *would* be visible; no test depends on that.

⚠️ **One gap worth flagging (not a defect in the fake).** `sendDocument()` at `:287` unconditionally sets `'reply_to' => $this->replyTo(...)` — i.e. the key is present with a **`null` value** when there is no topic, unlike `sendMessage()` which guards with `if ($replyTo !== null)` (`:244-246`). The wire tests only exercise `sendDocument` **with** a topic (test:160,160→7; test:197→7), so the `'reply_to' => null` path is never encoded through `TLEncoder`. Whether a null-valued `reply_to` sets `flags.0` is therefore unproven here. The file's own `assertAllDeclared()` guard (test:182-203) only checks *key names*, and `reply_to` is a legal declared key, so it would not catch a null-value flag-set either.
