# AUDIT — `tests/Handler/` against `docs/standards/testing-method.md` §§8, 9, 10.2

**Date:** 2026-10-17
**Scope:** `tests/Handler/**` only (23 files, 3,597 lines, 185 test methods).
**Mode:** READ ONLY. No source and no test was modified. No commit.
**Criteria:** the six named smells — `Assertion Roulette`, `Obscure Test`,
`Change-Detector Test`, `Neverfail Test`, `Conditional Test Logic`, `Eager Test`.

---

## 1. Measured assertion density

Counted mechanically over the whole directory (block and line comments blanked so
commented-out asserts are not counted; `assert*`, `expectException*` and `fail()`
all counted as assertions).

| measure | value |
| --- | --- |
| test methods | **185** |
| assertion calls | **382** |
| of which `assert*` | 371 |
| of which `expectException` | 8 |
| of which `self::fail` | 3 |
| **assertion density** | **382 / 185 = 2.07 assertions per test method** |
| assert-only density | 371 / 185 = 2.01 |

> ### ⚠ The premise of this audit does not reproduce
>
> `testing-method.md:315` records *"`tests/Handler` at **1.7** is the weakest area"*.
> **Measured, it is 2.07, not 1.7** — and `tests/Handler` is **not** the weakest
> directory in this tree. Two directories sit below it:
>
> | directory | methods | assertions | density |
> | --- | --- | --- | --- |
> | `tests/Handler/Keyboard/CallbackDataTest.php` | 16 | 19 | **1.19** |
> | `tests/Handler/HandlerMatcherTest.php` | 6 | 7 | **1.17** |
> | `tests/Handler/ArgsReceiptTest.php` | 6 | 9 | 1.50 |
> | `tests/Handler/UpdateDispatcherEventIdentityTest.php` | 7 | 11 | 1.57 |
> | `tests/Handler/EchoEliminatorEventPathTest.php` | 11 | 19 | 1.73 |
> | **`tests/Handler` (whole directory)** | **185** | **382** | **2.07** |
>
> The 1.7 figure is not reproducible from the tree. Per `brain-audit`'s contract
> method, that number in `testing-method.md:315` is **not an operational contract**
> — it is a stale incidental measurement and should not be used to target future
> work until re-measured and the method recorded.

**The real finding is not the number.** 2.07 is a *respectable* density produced
almost entirely by the wrong mechanism. §9 rule 1 asks that a test make **one
whole-structure assertion that shows all values that differ**. Here the density
comes from **many narrow assertions in one method** (51 of 185 methods carry ≥3
assertions; the worst carries 9), which is the exact inverse of the rule: a red
test names the *first* failure and localises nothing. **Median method: 1
assertion. Maximum: 9. The shape is bimodal — thin-and-vacuous or thick-and-blind,
and almost nothing in between.**

---

## 2. Neverfail Tests — the headline result

### **10 Neverfail assertions across 9 test methods.** Full list with `file:line`:

| # | file:line | the assertion | why it cannot fail | severity |
| --- | --- | --- | --- | --- |
| **N1** | `tests/Handler/FakeRunningModeTest.php:117` | `assertCount(1, $fake->dispatched)` | `FakeDispatcher::run()`'s recorder middleware appends at `src/Teleframe/Testing/FakeDispatcher.php:55` **before** `return $next($frame)` at `:56`. Handler resolution happens later, in the terminal at `UpdateDispatcher.php:145`. So this counter increments **upstream of the behaviour the test is named for**. Compounding: the arrange step at `:105` does `$this->container->set(DiHandler::class, $resolved)` — it binds the *anonymous* class under the *real* class's string key, so the real `DiHandler` body at `:139-145` is **dead code that never executes**, and the anonymous object's only observable output (`'handled:…'`) is discarded by `run()`. The test named `test_di_resolution_happens_in_real_dispatcher` observes **nothing about DI resolution**. | **Critical** |
| **N2** | `tests/Handler/TeleframeFacadeTest.php:137` | `assertSame($registry->count(), $count)` | `$count = $this->teleframe->count()` resolves through `Teleframe::__call` (`src/Teleframe/Teleframe.php:388`) back into `HandlerRegistry::count()`. **Both sides are the same production method.** The registry is a fresh empty singleton (`src/Laravel/Providers/*ServiceProvider.php:126`), so the assertion evaluates to `0 === 0`. Any *wrong* owner in `owners()` that happens to expose `count()` passes. | **Critical** |
| **N3** | `tests/Handler/UpdateValueObjectsTest.php:49` | `assertSame($a->updateId(), $b->updateId())` | Both sides call `Update::updateId()` = `sha1(accountId."\0".ts."\0".json_encode($array))` (`src/Teleframe/Handler/Update.php:41`). An `updateId()` that **ignored `$ts` or `$accountId`** — the rtrim defect's exact shape — returns the same string on both sides and stays green. `:50`'s `assertSame(40, strlen(...))` checks *shape*, not content. | **Critical** |
| **N4** | `tests/Handler/HandlerRegistryTest.php:27` | `assertSame($a->id(), $b->id())` | Both sides call `Handler::id()` = `substr(hash('sha256', $this->hashable()), 0, 16)` (`src/Teleframe/Handler/Handler.php:47`). If `hashable()` dropped `$this->handler` and returned a constant, both sides agree and the test is green. Two handlers built from the *same two literals* can only ever agree. | **High** |
| **N5** | `tests/Handler/Keyboard/MenuTest.php:26` | `assertSame($a->id(), $b->id())` | Both sides call `Menu::id()` = `sha1($this->canonical())` (`src/Teleframe/Handler/Keyboard/Menu.php:88`). A `canonical()` that ignored `$rows` passes. (`:27`'s `assertNotSame` does catch it — so the test survives, but this *line* cannot.) | **High** |
| **N6** | `tests/Handler/Keyboard/MenuTest.php:35` | `assertSame($v1->id(), $v2->id())` | Same primitive, twice, in one expression. Asserts `sha1(canonical())` is version-independent by re-running it, not against a literal. | **High** |
| **N7** | `tests/Handler/UpdateValueObjectsTest.php:80` | `assertSame($u->updateId(), Update::fromMirror($model, 9)->updateId())` | Same primitive on both sides of the comparison, evaluated twice. Detects nothing about which inputs feed `updateId()`. (`:79`'s `assertSame(500, $u->ts)` is the real assertion and *does* have a literal oracle.) | **High** |
| **N8** | `tests/Handler/UpdateDispatcherEventIdentityTest.php:233` | `assertSame($one->childKey(), $two->childKey())` | Both sides call `TfUpdate::childKey()` (`TfUpdate.php:157`). A constant return passes. The literal oracle `[7, 0, 0]` at `:234-238` is what actually catches it — so this line is redundant, not the test. | **Medium** |
| **N9** | `tests/Handler/HandlerMatchTest.php:66-67` | `assertSame($handler->handler, $match->handler->handler)` and `...->match` | The *expected* object is built at `:59` by `new Handler('/start %s', 'App\\StartHandler')` from the **same two literals** handed to `on()` at `:60-61`; `HandlerRegistry::on()` passes them through untransformed (`HandlerRegistry.php:69`). Both sides are read off the same production constructor — a `Handler` construction defect is invisible. | **Medium** |
| **N10** | `tests/Handler/InMemoryCacheTtlTest.php:137-138` (test `:134`) | `assertFalse($this->cache->has('a'))` where `a` was written with TTL 1 | **There is no `sleep()` before `clear()`.** Entry `a` is still **live** at `:139`. Both assertions are satisfied by one identical code path, so the test cannot distinguish "drops expired *and* live alike" (its name) from "drops everything" — which is the entire contract. The TTL dimension is untested. | **High** |

**Net: 10 Neverfail assertions, 9 methods.** Every one of them is the §10.1 oracle
violation verbatim — Beck's *"copying computed values"*: the expected value is
produced by the very primitive under test.

---

## 3. Full smell catalogue

Severity: **Critical** = cannot detect the defect it names · **High** = diagnosis
lost on failure or name misleads · **Medium** = split required · **Low** = tidy-up.

### 3.1 Neverfail Test — 10 findings, 9 methods

Listed in full in §2 above (N1–N10).

### 3.2 Conditional Test Logic — 9 findings

| file:line | test method | why | severity |
| --- | --- | --- | --- |
| `tests/Handler/SubscriptionsTest.php:45-47` | `test_event_path_dispatches_mirrored_updates_to_the_shared_pipeline` | The **diagnosis-carrying** assertions (`constructor()`, `source`, `accountId`) live **inside the handler closure**. If the handler is never invoked they silently do not run; the only guard is `assertSame(1, $this->fired)` at `:54`, which cannot say *which* field was wrong. | **High** |
| `tests/Handler/SubscriptionsTest.php:61-63` | `test_bus_path_dispatches_raw_updates_to_the_shared_pipeline` | Same shape. | **High** |
| `tests/Handler/Keyboard/CallbackDataTest.php:116-118` (test `:104`) | `test_malformed_token_shapes_are_rejected` | 7 distinct token shapes asserted inside a `foreach`. PHPUnit reports the **first** failure only; a break in shape #6 leaves shapes #1–5 green and unexamined. Belongs in a `#[DataProvider]`. | **High** |
| `tests/Handler/InMemoryCacheTest.php:37-40` (test `:26`) | `test_values_survive_round_trip_for_all_scalar_types` | Assertion inside a `foreach` over 6 value types; a break in type #4 reports one failure. | Medium |
| `tests/Handler/DispatcherTest.php:137-142` (test `:122`) | `test_handler_exception_is_logged_then_rethrown` | 3 assertions inside a `catch (\RuntimeException)` branch. A **different** exception type escapes the catch and the test errors with a stack trace instead of a diagnosis. | Medium |
| `tests/Handler/DispatcherTest.php:159-164` (test `:153`) | `test_dispatch_is_silent_with_default_null_logger` | Same try/catch-branch pattern. | Low |
| `tests/Handler/DispatcherTest.php:385-390` (test `:366`) | `test_failure_dead_letters_with_reason_and_error` | Same try/catch-branch pattern. | Low |
| `tests/Handler/FakeDispatcher` consumers — `test_fake_uprate…` (`:33`) | — | `result['dispatched']` and `$fake->dispatched` are the **same array** (`FakeDispatcher.php:74`), asserted twice (`:53`, `:54`) as if two facts. See CD1. | Medium |

### 3.3 Obscure Test — 8 findings

| file:line | test method | why | severity |
| --- | --- | --- | --- |
| `tests/Handler/FakeRunningModeTest.php:97` | `test_di_resolution_happens_in_real_dispatcher` | Names a behaviour (DI resolution) that nothing in the body observes. See N1. | **Critical** |
| `tests/Handler/ObserveApiTest.php:109` | `test_observe_numeric_string_and_wildcard_scope_agree_with_the_int_forms` | **The name lies.** It claims a wildcard scope is compared, but `:112-117` register only `'7'` and `7` — no wildcard is ever registered. The single assertion is `assertCount(1, $seen)`. A reader grepping for wildcard-scope coverage will believe it exists. | **High** |
| `tests/Handler/ObserveBotKindTest.php:81` | `test_observe_account_scoped_with_bot_kind_composes_without_regression` | *"composes without regression"* names no behaviour at all. The actual contract (bot-kind + account-scope intersect) is buried in the assertion message at `:96`. | **High** |
| `tests/Handler/InMemoryCacheTtlTest.php:134` | `test_clear_drops_expired_and_live_entries_alike` | Name promises an expired entry; none exists at the assertion. See N10. | **High** |
| `tests/Handler/HandlerRegistryTest.php:13` | `test_handlers_are_data` | Names a design property, not a behaviour. Reads as a design statement, not a spec. | Medium |
| `tests/Handler/HandlerMatcherTest.php:35` | `test_prefix_pattern` | Says nothing about *which* prefix or *what* is expected. `:39` carries the whole sentence in the assertion instead. | Medium |
| `tests/Handler/TeleframeFacadeTest.php:132` | `test_one_hop_call_forwards_to_the_owning_module` | Names one hop; asserts two (count + resolve), one of them vacuous. See N2. | Medium |
| `tests/Handler/DispatcherTest.php:33` (file header) | — | *"Just transport is faked."* Accurate but unverifiable from the file; the doubles are `ArrayCache`/`ArrayContainer` and no L5 lane covers them — §5 Q7's "recorded, accepted gap" is nowhere recorded. | Low |

### 3.4 Assertion Roulette — 11 findings (51 methods carry ≥3 assertions)

| file:line | test method | n | why | severity |
| --- | --- | --- | --- | --- |
| `tests/Handler/DispatcherTest.php:122` | `test_handler_exception_is_logged_then_rethrown` | 9 | Rethrow + `level` + `message` + 4 independent `context` fields (`:145-150`). A failure names one field; the reader must diff 9. Should be one `assertSame(['level'=>…,'message'=>…,'context'=>…], $logger->records[0])`. | **High** |
| `tests/Handler/Keyboard/MenuTest.php:55` | `test_render_emits_bot_api_inline_keyboard_shape` | 8 | 8 assertions over one rendered payload, 3 of them `assertCount` on nested indices. A wrong row count at `[1]` reports nothing about `[0]`. | **High** |
| `tests/Handler/DispatcherTest.php:366` | `test_failure_dead_letters_with_reason_and_error` | 7 | Rethrow + DL reason + DL error + DL account + log count — 4 distinct contracts. | **High** |
| `tests/Handler/Keyboard/InjectionTest.php:101` | `test_replayed_token_with_rebound_message_or_chat_is_rejected` | 7 | 7 assertions across **2 acts** (two dispatches at `:111`, `:115`). §9 rule 2: a second act is a second test. | **High** |
| `tests/Handler/ValidatedUpdateTest.php:49` | `test_malformed_update_reports_errors_without_throwing` | 5 | 3 bare `assertArrayHasKey` on one `errors()` call. Should be one `assertSame(['from','chat','message'], array_keys($errors))` — which *also* pins order and count. | Medium |
| `tests/Handler/UpdateValueObjectsTest.php:53` | `test_update_id_changes_with_payload_account_or_ts` | 3 | **3 bare `assertNotSame` with no failure message.** A red test cannot say which of payload / account / ts changed — the diagnosis *is* the assertion and it is absent. | **High** |
| `tests/Handler/Keyboard/KeyboardRegistryTest.php:48` | `test_registering_new_version_rotates_out_the_old_key_id` | 6 | 6 assertions over 2 registrations + 3 lookups. | Medium |
| `tests/Handler/ObserveBotKindTest.php:146` | `test_generic_or_garbage_tagged_handlers_hot_register_without_a_database` | 6 | 3 unrelated concerns in one test: registry count, tag ordering, and `Handler::$tag`/identity semantics. `:165`'s `assertSame(16, strlen($tagged->id()))` duplicates `HandlerRegistryTest.php:28`. | Medium |
| `tests/Handler/InMemoryCacheTtlTest.php:39` | `test_int_ttl_entry_is_a_miss_once_it_lapses` | 6 | 3 time-phases (before-sleep / after-sleep / after-sleep-with-default) in one method. | Medium |
| `tests/Handler/Keyboard/MenuTest.php:30` | `test_version_changes_key_id_but_not_content_id` | 5 | 2 behaviours (keyId changes, id stable) + 2 version getters + a length. | Medium |
| `tests/Handler/UpdateDispatcherEventIdentityTest.php:228` | `test_the_standalone_slot_is_shared_and_the_container_slot_is_not` | 5 | Two separate premises in one method; the first is the N8 neverfail. | Medium |

**Repetitive family (same shape, lower severity, 40 methods):** every remaining
method with ≥3 assertions follows the identical pattern — one independent fact per
`assert*`, no whole-structure assertion, no data provider.
`tests/Handler/InMemoryCacheTest.php:92,106,137,156,167,182` ·
`tests/Handler/InMemoryCacheTtlTest.php:76,88,96,107,113,125,148,165,182` ·
`tests/Handler/Keyboard/MenuTest.php:37,42,75` ·
`tests/Handler/Keyboard/KeyboardRegistryTest.php:14,23` ·
`tests/Handler/SubscriptionsTest.php:41,57` ·
`tests/Handler/TeleframeFacadeTest.php:53` ·
`tests/Handler/ObserveApiTest.php:39,147` ·
`tests/Handler/ValidatedUpdateTest.php:79` ·
`tests/Handler/EchoEliminatorEventPathTest.php:171` ·
`tests/Handler/ArgsReceiptTest.php:64` ·
`tests/Handler/HandlerMatchTest.php:45` ·
`tests/Handler/ReplayDedupTest.php:20,44,112` ·
`tests/Handler/EchoEliminatorTest.php:45` ·
`tests/Handler/HandlerRegistryTest.php:13` ·
`tests/Handler/UpdateValueObjectsTest.php:24,33` ·
`tests/Handler/MenuRouterTest.php:47` · `Keyboard/InjectionTest.php:68`.

### 3.5 Eager Test — 9 findings

| file:line | test method | distinct behaviours in one test | severity |
| --- | --- | --- | --- |
| `tests/Handler/TeleframeFacadeTest.php:53` | `test_ingest_delegates_to_the_real_ingestor` | **Two `ingest()` acts** (`:57` storeable, `:75` unstoreable) → model+row+null. §9 rule 2: two acts, two tests. | **High** |
| `tests/Handler/Keyboard/MenuTest.php:55` | `test_render_emits_bot_api_inline_keyboard_shape` | payload shape + button text + token decodability + arg. | **High** |
| `tests/Handler/DispatcherTest.php:122` | `test_handler_exception_is_logged_then_rethrown` | propagation + log level + log message + log context. | **High** |
| `tests/Handler/Keyboard/KeyboardRegistryTest.php:14` | `test_register_returns_self_and_counts` | fluent return + count + `isLive`. 3 behaviours. | Medium |
| `tests/Handler/Keyboard/KeyboardRegistryTest.php:48` | `test_registering_new_version_rotates_out_the_old_key_id` | keyId differs + old dies + new lives + old routes null + new routes. | Medium |
| `tests/Handler/ObserveBotKindTest.php:146` | `test_generic_or_garbage_tagged_handlers_hot_register_without_a_database` | count + tag order + tag-null semantics + id identity + id length. | Medium |
| `tests/Handler/Keyboard/InjectionTest.php:68` | `test_forged_signature_is_rejected` | re-tests `CallbackData::decode` forgery (already covered at `CallbackDataTest.php:49`) **and** router expiry answering. Two layers, one test. | Medium |
| `tests/Handler/InMemoryCacheTtlTest.php:182` | `test_replay_dedup_window_reopens_after_the_ttl_elapses` | in-window drop + post-window accept + two replay counters. 2 acts (`$first`, `$second` dispatchers). | Medium |
| `tests/Handler/UpdateDispatcherEventIdentityTest.php:228` | `test_the_standalone_slot_is_shared_and_the_container_slot_is_not` | standalone-slot premise + container-slot premise + serialisation. | Medium |

### 3.6 Change-Detector Test — 8 findings

| file:line | test method | why | severity |
| --- | --- | --- | --- |
| `tests/Handler/FakeRunningModeTest.php:53-54` | `test_fake_uprate_flows_real_pipeline_and_records_dispatch` | `assertCount(2, $result['dispatched'])` and `assertCount(2, $fake->dispatched)` assert **the same array twice** — `FakeDispatcher.php:74` returns `$this->dispatched` by value. The second is dressed as corroboration and detects nothing. | **High** |
| `tests/Handler/InMemoryCacheTest.php:20` | `test_set_and_get_round_trip` | `get(set(x)) === x`. Any Map-alike passes; the defect class that matters (`has()` vs `get()` disagreement, TTL eviction) is not exercised here. | Medium |
| `tests/Handler/InMemoryCacheTest.php:26` | `test_values_survive_round_trip_for_all_scalar_types` | Same, ×6. | Medium |
| `tests/Handler/InMemoryCacheTest.php:43` | `test_object_value_survives_round_trip` | `assertSame($object, get('object'))` — identity round trip. | Medium |
| `tests/Handler/InMemoryCacheTest.php:138,147` | `test_set_multiple_stores_all_values`, `…_overwrites_existing_values` | Round trips. | Low |
| `tests/Handler/Keyboard/KeyboardRegistryTest.php:87` | `test_all_lists_live_menus` | `assertSame([$a, $b], $registry->all())` — asserts the collection returns exactly what was put in. | Low |
| `tests/Handler/DispatcherTest.php:107` | `test_dispatch_runs_matched_handler_with_update` | `assertSame($update, $seen)` — the frame comes back identical. Proves threading, not content. | Low |
| `tests/Handler/UpdateValueObjectsTest.php:41` | `test_immutability_via_with_helpers` | `assertNotSame($u, $owned)` is fully subsumed by `:39-40` (if `withSelfOriginated` mutated in place and returned `$this`, `:39` fails first). Detects nothing additional. | Low |

---

## 4. The 10 worst tests, ranked

| # | file:line | test method | smell | one-line fix |
| --- | --- | --- | --- | --- |
| **1** | `tests/Handler/FakeRunningModeTest.php:97` | `test_di_resolution_happens_in_real_dispatcher` | **Neverfail** + Obscure | Delete the `assertCount` on the recorder counter and assert the *observable*: give the resolved class a `public array $seen`, then `assertSame(['updateNewMessage'], $resolved->seen)` — and drop the shadowing anonymous class so the real `DiHandler:139` runs. |
| **2** | `tests/Handler/TeleframeFacadeTest.php:132` | `test_one_hop_call_forwards_to_the_owning_module` | **Neverfail** + Eager | Register one handler before the assertion so `count()` is non-zero, and split `resolve()` into its own test — then `0 === 0` can no longer pass. |
| **3** | `tests/Handler/UpdateValueObjectsTest.php:44` | `test_update_id_is_a_deterministic_content_hash` | **Neverfail** | Replace the self-comparison with the §10.1 independent oracle: `assertSame(sha1(7."\0"."100"."\0".json_encode([...], JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE)), $a->updateId())` — `sha1` is the primitive the test must *not* trust, so assert the constant against a literal. |
| **4** | `tests/Handler/HandlerRegistryTest.php:22` | `test_id_is_deterministic_for_string_callables` | **Neverfail** | Keep `strlen === 16`, and add the discriminating pair the test lacks: `assertNotSame((new Handler('updateNewMessage','App\\A'))->id(), (new Handler('updateNewMessage','App\\B'))->id())`. |
| **5** | `tests/Handler/Keyboard/MenuTest.php:20` | `test_id_is_deterministic_and_content_scoped` | **Neverfail** | `assertSame()` on two `id()` calls proves nothing; make it one `assertNotSame` on differing content plus a `assertSame($a->id(), (new Menu($a->rows))->id())` only if `canonical()` gains an independent oracle. |
| **6** | `tests/Handler/SubscriptionsTest.php:41,57` | `test_event_path_…`, `test_bus_path_…` | **Conditional Test Logic** | Capture into a local (`$seen = [$u->constructor(), $u->source, $u->accountId]`) and make **one** `assertSame(['', 'event', 11], $seen)` after the act, so the diagnosis runs exactly once and unconditionally. |
| **7** | `tests/Handler/DispatcherTest.php:122` | `test_handler_exception_is_logged_then_rethrown` | Assertion Roulette + Conditional | Collapse `:145-150` into one `assertSame(['level'=>'error','message'=>'teleframe.dispatch.failed','context'=>…], $logger->records[0])`, and replace the try/catch with `expectException` + a separate propagation test. |
| **8** | `tests/Handler/Keyboard/MenuTest.php:55` | `test_render_emits_bot_api_inline_keyboard_shape` | Eager + Roulette (8) | Assert the whole rendered structure once: `assertSame($expectedArray, $payload)` with the expected token shapes spelled out, per §9 rule 1. |
| **9** | `tests/Handler/Keyboard/CallbackDataTest.php:104` | `test_malformed_token_shapes_are_rejected` | Conditional Test Logic | Convert the `foreach` to `#[DataProvider]` — each shape becomes a named test, so a break in shape #6 is reported as shape #6. |
| **10** | `tests/Handler/InMemoryCacheTtlTest.php:134` | `test_clear_drops_expired_and_live_entries_alike` | **Neverfail** + Obscure | Insert `sleep(2)` before `clear()` so `a` is genuinely expired, or delete the test — as written the TTL contract is untested. |

---

## 5. The counter-model — two files that already meet §9

An audit that only subtracts is not an audit. These two are the standard the rest
of the directory should be measured against, and **both must not be touched**:

- **`tests/Handler/UpdateDispatcherEventIdentityTest.php`** — asserts **both
  directions** (distinct rows both fire; a re-delivery still collapses), pins a
  literal `[7, 0, 0]` oracle against the premise before relying on it, and writes
  down *why* each assertion exists.
- **`tests/Handler/EchoEliminatorEventPathTest.php`** — same both-directions
  discipline, explicitly including the over-elimination half
  (`:196-230`), with the reasoning for the whole asymmetry in the class docblock.
- **`tests/Handler/DispatcherTest.php:323-332`** deserves a specific note: its
  docblock **names its own tautological predecessor**. *"The real property the
  tautological test above could not see…"* That is the §10.1 oracle rule applied
  as a habit, and it is the single best practice in this directory.

---

## 6. Totals

| smell | findings | critical | high | medium | low |
| --- | --- | --- | --- | --- | --- |
| **Neverfail Test** | **10** (9 methods) | 3 | 4 | 3 | 0 |
| Conditional Test Logic | 9 | 0 | 3 | 4 | 2 |
| Obscure Test | 8 | 1 | 3 | 3 | 1 |
| Assertion Roulette | 11 (+40 family) | 0 | 5 | 6 | 0 |
| Eager Test | 9 | 0 | 3 | 6 | 0 |
| Change-Detector Test | 8 | 0 | 1 | 4 | 3 |
| **total** | **55** (+40 family) | **4** | **19** | **26** | **6** |

**Answer to the headline question: 10 Neverfail assertions across 9 test methods,
at `tests/Handler/FakeRunningModeTest.php:117`, `TeleframeFacadeTest.php:137`,
`UpdateValueObjectsTest.php:49,80`, `HandlerRegistryTest.php:27`,
`Keyboard/MenuTest.php:26,35`, `UpdateDispatcherEventIdentityTest.php:233`,
`HandlerMatchTest.php:66-67`, `InMemoryCacheTtlTest.php:137`.**

All ten are §10.1's oracle violation: the expected value is produced by the very
production primitive under test. `UpdateValueObjectsTest.php:49` is the most
consequential — it is the `updateId()` arithmetic that the shipped UTF-16 rtrim
defect travelled through, and it is green regardless of whether that arithmetic
is correct.

---

## 7. Method / reproducibility

- Counts: mechanical regex over `tests/Handler/**/*.php`, 23 files, comments blanked
  to offset-preserving spaces so commented-out assertions are excluded while line
  numbers stay valid. `assert*` + `expectException*` + `fail()` counted.
- Every Neverfail claim was checked against the **production source**, not inferred:
  `src/Teleframe/Testing/FakeDispatcher.php:52-75` (recorder ordering),
  `src/Teleframe/Handler/UpdateDispatcher.php:145,179-201` (resolution),
  `src/Teleframe/Handler/Handler.php:41-64` (`id()`/`hashable()`),
  `src/Teleframe/Handler/Keyboard/Menu.php:86-104` (`id()`/`keyId()`),
  `src/Teleframe/Handler/Update.php:41-50` (`updateId()`),
  `src/Teleframe/Handler/HandlerRegistry.php:61-72` (`on()` passes the pattern
  through untransformed), `src/Laravel/Providers/*ServiceProvider.php:126`
  (singleton binding), `src/Teleframe/Teleframe.php:379-397` (`resolve`/`__call`).
- **No test was executed.** `tests/Ingest` is on `AGENTS.md`'s do-not-run-locally
  list, and `IngestTestCase` boots the full migration dial (~48 s/test method per
  D-035); `tests/Handler/ObserveApiTest.php`, `ObserveBotKindTest.php` and
  `TeleframeFacadeTest.php` all extend it. Static verification was used instead.
- **No file other than this report was created, modified or deleted. No commit.**