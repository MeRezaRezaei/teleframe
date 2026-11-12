You are an L3 read-only code-audit agent in the PHP repo at /home/me/Documents/projects/teleframe (branch `main`, DIRTY tree shared with ~25 other agents).

## ABSOLUTE RULES (violating any is a total failure of your task)
- NEVER edit, create, write, stage, commit, revert, stash, or check out ANY file.
- NEVER run database migrations, NEVER run `php artisan teleframe:*`, NEVER write to any database.
- READ ONLY. Only read commands (ls, cat, sed -n, grep, wc, find, git show, diff, php -l for syntax only).
- BOUND every command: `timeout -k 5 <secs> <cmd>`, secs between 10 and 40. Exit 124 = NAMED FAILURE to report, not silent retry.

## YOUR SLICE — three areas

### (1) `src/Schema/WireSchemaCoverage.php`
Read it completely. This is the measurement that presumably reports how much of the Telegram wire schema the engine covers.

HUNT — the question is not "is the code clean", it is **"can this measurement be trivially satisfied while a real gap exists?"**:
- What EXACTLY does it measure? Quote the core predicate/comparison with file:line.
- Is it a PERCENTAGE, a NAME-MATCH, a string comparison, a count, or a genuine STRUCTURAL check (does the wire constructor's field types match the engine's decoder/model)? A name-match (e.g. "does a method with this name exist?") is trivially satisfiable: a stub, a `throw new NotImplemented`, an empty body, or a method that returns null all "cover" a name.
- **Trivially-satisfiable check, hunt for:** for each thing it counts as covered, find at least one where the "covered" entry is a stub / empty body / throws / returns null / returns a hardcoded value / is `markSkipped`ped. Count how many of the "covered" items are real implementations. That ratio IS the finding.
- Does it count a capability as present when the runtime path that would reach it is unreachable? Look for capabilities reported present that are only reachable from a disabled/unwired path.
- Is the denominator right? If the denominator is "what we chose to implement" rather than "what the wire actually sends", coverage is 100% by construction. Check how the denominator is built.
- Does it read the LIVE schema catalog (`src/Schema/schema/*.json`, layer 229) or a hardcoded snapshot? If the catalog advances and coverage still reports 100%, the check is stale-by-construction.
- Are there exclusions/filters that silently drop real gaps (a skip list, a `continue`, a `return true` default)?

### (2) `src/Teleframe/Notify/CapabilityTable.php` and `src/Teleframe/Notify/CapabilityCheck.php`
Read both completely. These are the "capability" reporters.
- What is a "capability" here, how is one declared, and what does it cost to declare one? (Any one-line entry = trivially satisfiable.)
- **Is any capability reported as PRESENT that is actually UNREACHABLE at runtime?** Trace at least these three end to end: is the capability's code path wired into the service provider / container / route / command? Is it gated behind a flag defaulting to off? Does the class exist but nothing constructs it? Grep for the capability's class name across `src/` and count construction sites.
- Is the check a REAL structural verification (does it instantiate/exercise the capability) or a NAME/EXISTENCE check (`class_exists`, `method_exists`, a count of declarations)? This is the core question — quote the predicate.
- Can a capability be declared covered while its underlying method throws `NotImplementedException` or returns a hardcoded stub? Find every such case.

### (3) `src/Laravel/Models/` — routing rules and tenant scoping
Three files: `TfAccount.php`, `TfIngestClue.php`, `UpdateRoutingRule.php`. Also look for a `DashboardRoutes.php` and any controller that binds these.
HUNT:
- **Request-influenced routing/table resolution.** Can a tenant id, account id, or table name be taken from request input (route param, query string, header, body, a `Model::resolveRouteBinding()` override, or a dynamic `setTable()`)? If a caller can influence which table a model resolves to, that is a tenant-escape / injection surface. Trace each one to its HTTP entry point.
- **`resolveRouteBinding` that does not scope by owner.** If `resolveRouteBinding` / `resolveChildRouteBinding` is overridden, check whether it constrains by owner/tenant, or whether a route like `/accounts/{account}/messages/{message}` would let account A's `message_id` resolve under account B. Find the routes (grep `src/Laravel/Http/Controllers/Dashboard/` and `DashboardRoutes.php`) and check every `{param}` binding against the owning column.
- Mass assignment on these three models (`$fillable` / `$guarded`) — can an HTTP payload set `account_id`, `owner_id`, or a `type` discriminator?
- Any raw query where a tenant predicate is missing.

## METHOD — REFUTE EVERYTHING
For each finding you must (a) quote the declaration with file:line, (b) construct the CONCRETE input that triggers it, (c) say whether the path is reachable from a real entry point (HTTP route, console command, ingest), and (d) state your refutation attempt and its outcome. If the path is dead code / never called / opt-in, say so — that lowers severity and must be stated. Distinguish REAL-AND-REACHABLE from SHAPE-BUT-INERT.
Check for a `@generated` marker on any file you flag; if generated, say whether the generator preserves the defect (`grep -rn "class CapabilityTable\|WireSchemaCoverage" src/Schema/ src/bin/ bin/ 2>/dev/null` and look for the emitter).

You MAY delegate to your own subagents (you are L3 → children L4, one more level to L5 allowed). Prefer parallel siblings over serial. If you delegate you MUST collect all results before finishing.

## RETURN FORMAT (dense, no preamble)
1. **Numbered findings**: SEVERITY · file:line · quoted code · concrete trigger · reachable-from-where · confidence · refutation attempt + outcome.
2. A precise answer to the THREE core questions: (a) exactly what does `WireSchemaCoverage` measure and can a real gap pass it? (b) what is the capability-presence predicate and is any reported-present capability unreachable? (c) can request input influence model routing/table resolution, and does any `resolveRouteBinding` skip owner scoping?
3. **"RULES OUT"** — suspicions chased and killed, each with the one-line reason.

A few confirmed real defects beat a long list of speculation. Do not pad.

I'll start by reading the core files in my slice.

Both subagents collected (both `completed`). Report:

---

## 1. NUMBERED FINDINGS

### F1 — HIGH · `src/Teleframe/Notify/PendingNotify.php:96-128` + `src/Teleframe/Notify/NotifyService.php:380`
**The fluent `Notify::to()->send()` path executes ZERO capability and ZERO rate checks.**

`PendingNotify::send()` / `queue()` (`PendingNotify.php:96`, `:103`) call `$this->queueContract()->enqueue($job)` directly. `PendingNotify` holds no `CapabilityCheck` and never touches one (`grep -n "Capability\|checker\|guard\|rate" src/Teleframe/Notify/PendingNotify.php` → exit 1, zero hits). `NotifyService::to()` (`NotifyService.php:163-172`) passes only `queue` + `premium`.

- **Rate caps**: `guardBudgets()` is called from exactly one place, `enqueue()` at `NotifyService.php:380`. `PendingNotify` never reaches `enqueue()`. So `send_rate` (30/s), `per_chat_rate` (1/s) and `topic_budget` (60/h) — the three rows the code comments twice claim are "consulted inside NotifyService on every send" (`NotifyService.php:429-434`, `NotifyServiceProvider.php:290-295`) — are **not enforced at all** on this path.
- **Text cap**: `checkText` is called only in `log()` (`:137`) and `report()` (`:196`). `handle()` (`:212`) checks `checkFile` **only when `$attachment !== null`** (`:243`) and applies `truncateTo($text, CAPTION_BUDGET)` **only in that same branch** (`:250`). With no attachment, `$text = composeMessage(...)` goes to `sendWithReceipt()` with no length check whatsoever.

**Concrete trigger** (documented in the facade's own docblock, `src/Laravel/Facades/Notify.php:21-25`):
```php
Notify::to('app.warning', str_repeat('A', 100000))->chat('@ops-log')->send();
```
100 KB brief → `sendMessage` with a 100 KB `text`. Telegram answers `MESSAGE_TOO_LONG`; the package's own text capability, the thing `CapabilityTable` exists to enforce, never runs. Same for rate: a tight loop of `Notify::to('app.info', 'x')->send()` floods at unbounded rate.

**Reachable from**: `Notify::to()` is a declared facade `@method` (`Facades/Notify.php:33`), and on the default/`sync` queue the sync driver runs `NotifyService::handle($job)` inline (`NotifyServiceProvider.php:670-676`). Confirmed live.

**Confidence**: high — verified by call-graph, not inference. **Refutation attempt**: searched for a compensating guard in `NotificationSender::sendWithReceipt()` / `NotificationSender::plan()` / `BotApiTransport` — `grep -n "4096|1024|mb_strlen|strlen"` returns hits only in `MessageSegmenter`, and `sendWithReceipt` has no length validation. **No guard exists.** Note the sibling paths are correct: `log()` and `report()` both gate properly, which is why this reads as an omission rather than a design choice.

---

### F2 — MEDIUM · `src/Teleframe/Notify/NotifyService.php:415-425` (`truncateTo`)
**`truncateTo` compares BYTES against a CHARACTER budget.**

```php
if ($budget <= 0 || strlen($value) <= $budget) { return $value; }   // :415 strlen = BYTES
$room = $budget - strlen($marker);                                   // :420 marker is 15 BYTES / 13 chars
return mb_substr($value, 0, $room).$marker;                          // :425 mb_substr = CHARACTERS
```
`$budget` always originates from `CapabilityTable::effective()` on a `'chars'`-unit row (`text_message` 4096, `caption` 1024). Verified empirically:
```
input 700 Persian CHARS (1400 bytes), caption budget 1024
→ strlen(1400) > 1024 → truncates → mb_substr(0,1009) keeps ALL 700 chars
→ output713 chars ending "… [truncated]"
```
A caption that was never truncated gets a `… [truncated]` marker appended, because bytes exceeded the char budget while the actual content did not. The marker is also counted in bytes (`$room = 1024 − 15`) but emitted in chars (13), so the budget arithmetic mixes units in both directions.

**Reachable from**: `handle()` `:250` (any attachment send) and `report()` `:197` — i.e. every rendered-HTML report. Any non-ASCII brief hits it. **Confidence: high** (reproduced with the exact function body).

**Related, lower confidence**: `checkText`/`checkCaption` use `mb_strlen` (code points) while the Bot API counts **UTF-16 code units**. 4096 emoji = 4096 cp but 8192 UTF-16 units → `checkText` allows, Telegram rejects. I could not verify Telegram's counting rule from the repo, so I flag it as **suspected, unconfirmed**.

---

### F3 — MEDIUM · `src/Teleframe/Notify/NotifyService.php:191`, `:244`
**`file_upload_mtproto` (2 GiB, ×2 premium) is unreachable; the 50 MiB bot cap is hardcoded at both `checkFile` call sites.**

```php
$fileVerdict = $this->checker->checkFile($file->bytes(), $status, 'bot');   // :191
$fileVerdict = $this->checker->checkFile((int)($attachment['bytes'] ?? 0), $status, 'bot'); // :244
```
`'bot'` is a literal in both. `CapabilityCheck::checkFile` (`:75`) accepts `'bot'|'mtproto'` precisely to select the row, and `CapabilityTable.php:26` documents the split as a deliberate design decision ("the design's `effective(string, bool)` has no transport parameter: file_upload_bot (50 MiB ×1) vs file_upload_mtproto (2 GiB ×2)"). But `UserScopeTransport` **is** wired as a shipped driver (`NotifyServiceProvider.php:493-533`, `teleframe.notify.transport = 'user_scope'`), and it carries `sendDocument` (`UserScopeTransport.php:106`) through `MtProtoDocumentUploader`.

**Trigger**: host sets `TELEFRAME_NOTIFY_TRANSPORT=user_scope` + premium; a 1.5 GiB rendered report attachment is **refused** at the 50 MiB bot cap with `NotifyException`. **Reachable** — the transport is a documented config value. **Refutation attempt**: grepped all `checkFile(` call sites — only the two above plus tests (`tests/Notify/CapabilityTest.php:104,112` exercise `'mtproto'` **directly on the checker**, never through `NotifyService`), so the tests confirm the row works and hide that the service never selects it. **Confidence: high.**

**Related — same root cause, capability genuinely dead:** `checkCaption()` (`CapabilityCheck.php:43`) and `checkAlbum()` (`:57`) have **zero call sites anywhere in `src/`**. The `caption` row is declared in `CapabilityTable.php:115` and read only via the hardcoded `CAPTION_BUDGET = 1024` constant (`NotifyService.php:42`), so a host that merges a `caption` row into `teleframe.notify.capabilities` gets **no effect**. `media_album` is inert — there is no album send path in the package. These are SHAPE-BUT-INERT (dead capability rows), lower severity than F3.

---

### F4 — LOW (inert, documented) · `src/Schema/WireSchemaCoverage.php:180-186`
`classify()` returns `CALLABLE` for any name absent from the catalogue index ("treat as callable so a TYPE lookup is not reported as a method failure"). I traced **all five** production call sites (`MethodRegistry.php:103`, `:169`, `Methods.php:148→174`, `SchemaAuditCommand.php:213`, `bin/generate-method-schema.php:158`) — every one is catalogue-keyed or guarded by `MethodRegistry::has()`. **Not reachable** with a free-form name in production. Public-API footgun only. **RULES-OUT-adjacent; not a defect.**

---

### F5 — LOW / latent · `src/Core/MTProto/TL/TLRegistry.php:226-230`
```php
try { self::register($line); }
catch (\Throwable $e) { continue; }  // generic wrapper lines … are hand-built at call sites
```
This is the **only** structural divergence between the registry and `WireSchemaCoverage`. A `.tl` line that `TLSignatureParser` rejects is **silently dropped from the registry** while remaining in `WireSchemaCoverage::wireMirrorIndex()` — reported `CALLABLE` and `isEncodable()===true`, then throwing deep in the encoder. Currently **unreachable**: measured 2442 admissible mirror lines, 0 rejected, 0 divergences between the two indexes. But the comment names the wrong cause (generic wrappers are already excluded by the `{`-filter at `:283`), so a future malformed line becomes a **silent false-CALLABLE**. `methods.searchGlobal` (#4bc6589a mirror vs #6126a43c catalogue) proves ids *do* drift between the two committed snapshots, so the mirror can be re-snapshotted by hand at any time. **Latent, not live.**

---

### F6 — INFO / design-contradiction · `src/Laravel/Models/UpdateRoutingRule.php:43` vs `src/Schema/Generated/Models/TfUpdateRouting.php:22`
Two Eloquent models for two *different* tables (`tg_update_routing` vs `tf_update_routing`) whose names differ by one prefix letter. The migration note at `src/Laravel/Migrations/2026_10_04_000700_add_tenant_foreign_keys_to_mirror_tables.php:98-105` explicitly says `tf_update_routing` "is not one of the `Laravel\Models` set". Confusing but not a defect — different tables, correctly separated.

---

## 2. THE THREE CORE QUESTIONS

**(a) What does `WireSchemaCoverage` measure, and can a real gap pass it?**
It measures **NAME PRESENCE**, not structural decode. The core predicate is:

```php
// src/Schema/WireSchemaCoverage.php:174-197
public static function classify(string $name): string {
    if (isset(self::wireMirrorIndex()[$name])) { return self::CALLABLE; }   // :176
    $entry = self::catalogueIndex()[$name] ?? null;
    if ($entry === null) { return self::CALLABLE; }                         // :183-185
    if (str_contains($entry['line'], '{X:Type}')) { return self::ENVELOPE; }// :188
    if ($entry['role'] === 'service') { return self::SERVICE; }             // :192
    return self::NOT_IN_WIRE_MIRROR;
}
```

`wireMirrorIndex()` is built by parsing **committed `.tl` text files** (`api_full.tl` LAYER 227, `mtproto_full.tl`) and indexing the first whitespace token of every id-bearing, brace-free line (`:365-401`). It **never asks `TLRegistry`**. So `CALLABLE` = "this identifier appears as a line in a committed text file." It is NOT "the encoder holds a signature", and certainly not "field types match the engine's decoder".

**Can a real gap pass it?** Yes in principle, via F5: a line the tokenizer rejects stays in the index but not the registry. **Empirically today: no** — I had a subagent independently build both indexes (2442 names each, symmetric difference 0, `isRegistered()` false for 0 of 2442) and attempt to construct a counterexample three ways; it could not.

The **structural** check exists, but it is *not this class*: `tests/Schema/CataloguedMethodsAreEncodableTest.php:57-107` runs the **real `TLEncoder::encodeObject()`** over every advertised name and asserts zero unencodable and zero unresolvable-argument names. That is the genuine structural gate, and it holds. **The honest summary: the class is a name-existence oracle; the test is the structural oracle; both are present and the test is the one that catches decode gaps.**

**Denominator**: not a percentage anywhere. `SchemaAuditCommand.php:223` renders `count($unsupported).' of '.count($names)` — denominator = names in `methods-mtproto.json` (**823**), current **36 of 823** unsupported. `bin/generate-method-schema.php:188-190` stamps `callable_count: 787 / unsupported_count: 36 / envelope_count: 11 / mirror_layer: 227` against `layer: 229` into the committed artefact. So the denominator is "what the catalogue declares", **not** "what the wire actually sends" — but the numerator is derived from a *different, narrower* committed snapshot, so the number is not 100%-by-construction. **Stale-by-construction**: yes — all four `.tl` files are git-tracked static files with no network fetch; the 23-method `not-in-wire-mirror` family is frozen until a human re-snapshots `api_full.tl`. Coverage tracks the repo, never Telegram.

**Silent exclusions**: the `{`-filter at `:394` (mirrors the loader exactly — intentional), and the "not in catalogue ⇒ CALLABLE" default at `:183` (F4, unreachable).

---

**(b) What is the capability-presence predicate, and is any reported-present capability unreachable?**

**The premise does not hold.** `CapabilityTable`/`CapabilityCheck` are **not capability-presence reporters**. They are *limit* tables. There is no presence predicate, no `class_exists`, no `method_exists`, no declaration count. `effective()` (`:95-110`) is a real arithmetic lookup: `$row['base'] * ($premium ? $row['premiumMultiplier'] : 1.0)` with MiB/GiB→bytes. The docblock's claim "this class contains NO hardcoded numbers" is **true** — all eight rows are data at `CapabilityTable.php:113-122`, and a host merges overrides at `NotifyServiceProvider.php:272`.

So the trivially-satisfiable risk is inverted from the brief: the danger is not a fake "present" stamp, it is a **row that exists and is never consulted**. Confirmed three:

| row | status | evidence |
|---|---|---|
| `file_upload_mtproto` (2 GiB ×2) | **present, never selected** — `'bot'` hardcoded at both call sites | F3 |
| `caption` (1024) | **present, never read** — `checkCaption()` has 0 callers; `CAPTION_BUDGET=1024` hardcoded at `NotifyService.php:42` | F3 |
| `media_album` (10) | **present, never read** — `checkAlbum()` has 0 callers; no album send path exists | inert |

And the largest one is not a row at all: **every row is bypassed on the `PendingNotify` fluent path** (F1).

---

**(c) Can request input influence model routing/table resolution? Does any `resolveRouteBinding` skip owner scoping?**

**No, on both counts — and this is a clean result, not an omission.**

- **Zero** `resolveRouteBinding` / `resolveChildRouteBinding` / `resolveRouteBindingQuery` / `getRouteKeyName` / `Route::model()` / `Route::bind()` anywhere in `src/`. **Zero** `setTable()`, zero dynamic `$this->table`, zero `$connection` overrides. All three models pin a literal table (`TfAccount.php:40`, `TfIngestClue.php:58`, `UpdateRoutingRule.php:43`).
- **Zero** references to these three models under `src/Laravel/Http/`. Every `{id}` route in `DashboardRoutes.php:76-93` binds `int $id` to **`TelegramAccount`** (`src/Teleframe/Vault/TelegramAccount.php:57`, table `telegram_accounts` — a different model), owner-scoped at `ConcernsScopesVault.php:40-42` via `owner_type`/`owner_id`, with the unauthenticated case deliberately resolving to zero rows (`whereKey(0)`).
- **Mass assignment**: `TfAccount::$fillable` includes `id` and `session_ref`; `TfIngestClue` and `UpdateRoutingRule` include `account_id`. **But nothing in `src/` ever creates a `TfAccount` row** (0 write sites — confirmed by the repo's own migration comment at `2026_10_04_000700:103`), and no controller touches any of the three. **Every defect on these models is SHAPE-BUT-INERT over HTTP.** Writes are console-only (`RoutingModeCommand.php:91`, `AccountRouteSeeder.php:61`, `MirrorIngesterFactory.php:492`, `BackfillCommand.php:944`, `IngestGateCommand.php:110`).
- The one raw query touching these tables (`RoutingModeCommand.php:200`) **does** carry the `account_id` predicate.
- Adjacent finding, not on my three: `CluesCommand.php:315-326` reads `tf_ingest_clues` across **all** accounts when `--account` is omitted. Console-only, local-operator surface — not a tenant escape.

---

## 3. RULES OUT

- **Request-influenced table resolution** — killed: no `setTable()`, no dynamic table property, no route-binding override anywhere in the repo. Literal `$table` on all three.
- **Nested-route cross-tenant binding (`/accounts/{a}/messages/{m}`)** — killed: no such route exists; no implicit binding is used anywhere in the package.
- **Generated method stubs / `markSkipped` / `NotImplementedException`** — killed: `src/Methods/Generated/` **does not exist**. Real layout is `src/Core/Methods/Generated/` (6 classes) + `src/Bot/Methods/Generated/` (1 class), 30 `toRequest()` bodies, all `return array_merge(['_'=>…], $this->p)`. `bin/generate-method-builders.php` has one body-emission path (`:184`) and its only `throw` (`:198`) is a required-argument guard. **A stub is structurally unrepresentable.**
- **`WireSchemaCoverage` reports CALLABLE for a name `TLRegistry` lacks** — killed empirically: both indexes are 2442 names, symmetric difference 0, `isRegistered()` true for all 2442. (Residual latent form kept as F5.)
- **"not in catalogue ⇒ CALLABLE" reachable in production** — killed: all five call sites are catalogue-keyed or guarded by `MethodRegistry::has()`.
- **A generated emitter for the capability files** — killed: no `@generated` marker on any of the three files and no emitter writes them. (Inverse risk is real though: `generate-method-schema.php:158` *stamps* `classify()`'s verdicts into the committed `methods-mtproto.json`, so any `classify()` defect is frozen into a hand-inspectable snapshot whose own `wire.note` defers to the live query — fix one without regenerating the other and they tell different stories.)
- **`CLARITY` on severity ordering**: F1 is the only finding I would fix today. F2 is a one-line fix (`strlen` → `mb_strlen`, and compute `$room` in chars). F3 is a config-key read (`$this->sender->transportName()` → transport arg). F4/F5 are documentation-or-hardening, not bugs.
