You are a READ-ONLY audit lane in the PHP/Laravel package repo at /home/me/Documents/projects/teleframe (teleframe: an MTProto/Telegram mirror library for Laravel). This is a re-scoring audit of ONE Version-One capability against the CURRENT code. Do NOT modify, create, or delete ANY file. Do NOT git add/commit/push/stash/checkout. Instrument ONLY in /tmp.

## Context
The operator's Version One = SIX capabilities (V1.1-V1.6), recorded in `.brain/verbatim-goals.md` around line 1332-1450. The last scoring was 2026-09-27. Since then 386 commits landed, so the scores are STALE. Your job: determine V1.4's CURRENT honest score.

## Your capability: V1.4 — mtproto-all
Operator's words: "this app must be able to do whatever telegram activity needed using mtproto call both for user and bot".
Ledger claim (scored 90 -> 89 on 2026-09-27, Cycle 25 — went DOWN):
- "36 catalogued entries cannot be serialized in any mode" was FALSE BY TWO. There are TWO honest counts: **36** a host cannot DIAL BY NAME, and **34** that cannot be SERIALISED at all, differing by exactly `initConnection` and `invokeWithLayer` — real constructors the client hand-builds on every call, so they DO serialise while a host still cannot dial them.
- Family composition (23 absent from the 227 mirror = 9 `communities.*`, 8 `ephemeral.*`, 3 `auth.*FirebasePnv*`, 3 `messages.*`; 11 generic envelopes; 2 handshake) was RIGHT; the predicate was wrong. `src/Core/Methods/Methods.php:191` carried the same false sentence. `791d6bcd` fixed both and added a drift guard that derives the families independently, pins them by NAME, and scans the prose.
- The 11 generic envelopes are UNIMPLEMENTED, not structurally undialable — the encoder already handles generic construction. Closing them is a `TLRegistry` schema line each, but it would move `Methods::isCallable` 34 -> 43 and open a disagreement between the two `isCallable` predicates — a design decision, not a mechanical fix. Recorded, not faked.

Relevant code: `src/Core/MTProto/Client.php` (esp. `assertEncodable()` around :212-224), `src/Core/Methods/Methods.php` (`isCallable`), `src/Core/Schema/MethodRegistry.php` (`unsupportedReason()` ~:114), `src/Core/MTProto/TL/TLRegistry.php`, `src/Schema/schema/methods-mtproto.json`, the curated-methods config.

## What to do
1. VERIFY each ledger claim above against CURRENT code. State VERIFIED-STILL-CLOSED / REGRESSED / CHANGED with file:line evidence. Specifically re-measure the two counts (36 dial-by-name vs 34 serialisable) — do NOT trust the ledger's numbers, recompute them.
2. HUNT for NEW defects, in particular:
   - The known open DECISION: `Client::assertEncodable()` still emits "is not encodable — no TL schema signature is registered for it" WITHOUT consulting `MethodRegistry::unsupportedReason()`. Is that still true? The correct sentence is already in the tree per the ledger. Is it still unwired?
   - Are the 8 inert generic envelopes still unregistered? Verify by name.
   - The two `isCallable` predicates (Methods vs the catalogue-boundary test) — do they AGREE today? If they disagree, that is a real defect: a method one says callable and the other says not.
   - Drift: the schema catalogue is Layer 229 but the wire speaks Layer 227 — that gap is INTENTIONAL, never "fix" it. But is there a test that pins BOTH facts so a future change cannot silently collapse them?
   - Reachability of the user-scope and bot-scope clients: can a host actually do arbitrary MTProto calls as BOTH user and bot from a shipped install? Trace the real binding.
   - Any silent-failure shape in the call path: an error swallowed, a wrong type silently coerced, a `call()` that returns success on failure.
   - Batch calls (`callBatch()`): does one failing item fail the whole batch loudly, or silently drop?
4. For each defect: severity, file:line, the falsifiable claim, and the MINIMAL concrete change that closes it.
5. Score V1.4 CURRENTLY 0-100 with reasoning. If lower than 89, say so and why.

## Hard rules
- ZERO regex — `preg_*()` is banned in `src/Teleframe/*` and `src/Core/*`.
- Never hand-edit generated artifacts (`src/Schema/Generated/**`, `src/{Core,Bot}/Methods/Generated/*`, `src/Schema/schema/*.json`).
- The 227-wire vs 229-schema gap is intentional — never propose "fixing" it.
- A claim you did not verify by reading code is NOT a finding. Distinguish VERIFIED from UNVERIFIED.
- Do NOT run the full test suite (~75 min). Narrow targeted tests only, always `timeout -k 5 <secs>`.

## Return
(1) Table: each ledger claim -> VERIFIED/REGRESSED/CHANGED + evidence; (2) your RECOMPUTED 36-vs-34 counts with the method you used; (3) each NEW defect with severity + file:line + minimal fix; (4) CURRENT score out of 100 with reasoning; (5) anything UNDETERMINED. Quote real code, never invent a line number.

I'll start by orienting in the repo and reading the relevant code.

Working tree has uncommitted changes (I'll not touch them). Let me read the core claim sites.

`assertEncodable()` now consults `MethodRegistry::unsupportedReason()` — the "known open decision" appears **wired**. Let me verify the registry side and check when it changed.

Now let me recompute the counts independently with a script in /tmp.

Stray heredoc terminator from my write. Fixing:

Both counts **reproduce exactly**: 36 dial / 34 serialisable, delta = exactly `initConnection` + `invokeWithLayer`. Predicate disagreement is **exactly those 2**. Let me fan out three independent read-only probes while I trace the call path myself.

Three probes running. Meanwhile I'll trace the call path myself — the `isCallable` disagreement and the encode gate.

The prose documents the 2-name disagreement as intentional. But I must verify `assertEncodable` is actually *called* in the live path, and that the new registry-first check doesn't block the client's OWN internal `invokeWithLayer`/`initConnection` wrapping.

Good — internal wrapping uses `TLEncoder::encodeObject` directly, not `call('invokeWithLayer')`. Let me confirm the gate is on the host-supplied name only, and read the batch path.

`assertEncodable` applies to every batch item **before** any I/O — so an unencodable item fails the whole batch loudly. Now the critical part: how per-item `rpc_error`s are handled after the round-trip.

Batch rpc_error is *deferred* by `EncryptedConnection` then rethrown — loud but lossy (siblings' successes are discarded). Let me verify the deferral in `callBatch` directly.

Batch rpc_error is confirmed **loud** — `receiveBatchResults` collects errors and rethrows the first as `TelegramException` after draining all siblings (EncryptedConnection.php:585-593). No silent drop. Now collecting the three probes.

Let me independently verify F1 (the multi-error loss) before I report it.

F1 VERIFIED: `$errors[]` is written at :707, read only at `:585`/`:591` (`throw $errors[0]`), and never logged or attached. A batch with N>1 failures loses errors 2..N entirely. Now collecting the other two probes.

While that runs, let me check whether the2-name `isCallable` disagreement actually reaches any production path (which would make it a real defect rather than a documented split).

F1 independently VERIFIED. The `isCallable` disagreement is test-pinned as intentional (guard test name: "the two honest counts differ by exactly the client_built_envelopes"). Let me nail exact line numbers for the assertEncodable wiring and the Methods prose breakdown.

Confirmed: `assertEncodable` IS wired (Client.php:262 consults the registry; :275 is only the fallback for names in neither artifact) — the ledger's open decision is **CLOSED**. Now the last probe.

All three probes in. Let me independently verify the two most consequential reachability defects (D1 dispatch, D3 token guard).

All probes collected and key claims independently verified. Confirming I left the repo untouched:

Repo untouched — my only artifact is `/tmp/opencode/v14_count.php`. Here is the audit.

---

# V1.4 — mtproto-all: RE-SCORING AUDIT

**Baseline:** 89 (Cycle 25, 2026-09-27) · **Current:** **90**

## 1. Ledger claims → verdict

| # | Ledger claim | Verdict | Evidence |
|---|---|---|---|
| 1 | Two honest counts: **36** dial-by-name vs **34** serialisable | **VERIFIED — REPRODUCED EXACTLY** | Recomputed: 36 and 34, delta = `initConnection`+`invokeWithLayer` only |
| 2 | Family composition (23 layer-gap = 9 `communities.*`, 8 `ephemeral.*`, 3 `auth.*FirebasePnv*`, 3 `messages.*`; 11 envelopes; 2 handshake) | **VERIFIED — EXACT** | All 36 names classified independently; composition matches 1:1 |
| 3 | `Methods.php:191` false sentence fixed; drift guard added | **VERIFIED-STILL-CLOSED** (now `:194-202`) | Prose states the 36-is-DIAL / 34-is-ENCODE split explicitly; guard test passes |
| 4 | 11 envelopes unimplemented, not undialable; closing = design decision | **VERIFIED-STILL-TRUE** | 11 envelopes, 2 client-built (`TLRegistry::isRegistered`), 9 inert |
| 5 | **OPEN DECISION:** `assertEncodable()` does not consult `unsupportedReason()` | **CHANGED → CLOSED** | `Client.php:262` now calls `MethodRegistry::unsupportedReason($method)` **first**; `:267-268` throws the registry reason; `:275` is only the fallback for a name in *neither* artifact |

Claim 5 is the ledger's headline open defect, and it is **fixed**. The correct sentence is no longer merely "in the tree" — it is on the wire.

## 2. Recomputed counts + method

Method: loaded `MethodRegistry`, reflected the private `$methods` map, filtered `api === 'mtproto'` (**823 names**), then derived both sets from the shipped public APIs — `WireSchemaCoverage::unsupported()` for dial, `WireSchemaCoverage::isEncodable()` for serialise. No prose transcribed, no hardcoded lists.

```
A. DIAL-BY-NAME unsupported: 36   (envelope 11, service 2, not-in-wire-mirror 23)
B. NOT SERIALISABLE: 34
DELTA (dial-blocked but encodable): 2  -> initConnection, invokeWithLayer
   both: isEnvelope=true, clientBuilt=true
layers: wire (EncryptedConnection::LAYER)=227, TLRegistry::catalogueLayer()=229
```

**One correction to the brief:** the prompt says "8 inert generic envelopes." It is **9** (11 total − 2 client-built). `Methods.php:126` says9 and is correct.

## 3. New defects

| Sev | File:line | Falsifiable claim | Minimal fix |
|---|---|---|---|
| **MAJOR** | `EncryptedConnection.php:585-593` (+`:707`) | `$errors[]` accumulates every per-item `rpc_error`, but only `$errors[0]` is thrown at `:591`. Errors 2..N are never logged, returned, or attached. A batch with two failures reports one; the other vanishes with no trace. Verified: `$errors` has exactly one read site. | Before the throw, `debug`-log `array_slice($errors, 1)` (method + code + message). |
| LOW-MED | `TeleframeClient.php:67-69` | `dispatch()` binds every mtproto name to `$this->user()` — **always user identity**. Bot-identity MTProto is unreachable via the one generic entry point. | Add an identity selector param; route `'bot'` → `botMtproto()`. |
| LOW-MED | `RelaySessionResolver.php:91` | `if ($account->type !== TYPE_USER) return null;` — a `bot` vault row can never resolve, so `terminalFor()`/`bridgeFor()` are unreachable for bots. | Branch `TYPE_BOT` → `botMtproto(session: …)`. |
| LOW | `TeleframeClient.php:235-238` | `botMtproto()` throws on empty token **before** examining the session (`:244`). A host holding an already-authorized bot `SessionData` still cannot construct the scope without a BotFather token. | Move the guard below session resolution; require only when `authKey` is blank. |
| LOW | `tests/Schema/CatalogueBoundaryIsEnforcedTest.php:652-654` | `supportedNumbers()` blanket-allows `1,2,3` — any boundary sentence quoting those integers escapes the prose check (e.g. "23" silently degraded to "3"). | Replace literals with derived counts. |
| TRIV | `Methods.php:124-126` | Prose says "Those 34 are the 23 layer-gap methods … PLUS the 9 generic request envelopes" = 32, and omits the 2 service requests. Number34 is right; the breakdown is not. | Add "+ the 2 `mtproto.tl` service requests". |
| MIN | `Methods.php:222-227` | Bare `catch (Throwable) { return null; }` makes a TLRegistry failure indistinguishable from "not catalogued" (`:180` also returns null). | Narrow the catch. |

**Explicitly NOT defects** (verified, with code):
- **Batch does not silently drop.** One failing item fails the whole batch loudly. `receiveBatchResults` drains every sibling, then throws `$errors[0]` as a typed `TelegramException`; `Client.php:483-489` rethrows without evicting. `rpc_error` is never smuggled through as a result — the error branch returns *before* `$results[$key]` is written (`:697-715`). No `false`/`0`/`null` coercion of failure anywhere.
- **`assertEncodable` does not block the client's own handshake.** Internal wrapping uses `TLEncoder::encodeObject('initConnection', …)` and `TLRegistry::id('invokeWithLayer')` (`EncryptedConnection.php:170-174`), never `call('invokeWithLayer')`. The gate applies only to the host-supplied name.
- **The two `isCallable` predicates disagree on exactly the 2 client-built envelopes** — and that disagreement is *intentional, documented* (`Methods.php:130-138`) and *test-pinned* (`CatalogueBoundaryIsEnforcedTest.php:537`, named `test_the_two_honest_counts_differ_by_exactly_the_client_built_envelopes`). Neither predicate gates any production call path. Caveat: `Methods::isCallable('invokeWithLayer') === true` while `call()` throws — a host pre-checking with it gets a false green. Fail-loud, not silent; worth knowing.
- **227/229 gap is triple-pinned**, including `MirrorLayerLabelTest.php:53-57` `assertNotSame(...)` — it **fails if anyone reconciles the layers**. Exactly the pin wanted.
- **Zero `preg_*()`** in `src/Core/**` and `src/Teleframe/**` (only prose mentions).
- Guard tests: `OK (20 tests, 4148 assertions)`.

## 4. Reachability (the operator's actual requirement)

| Scope | Arbitrary calls reachable? |
|---|---|
| **USER / MTProto** | **YES** — `Teleframe::user()` → `UserAccountScope::call()` → `Client::call()` → `assertEncodable` → encoder → wire. No allow-list, no curated-list gate. |
| **BOT / Bot API HTTP** | **YES** — `BotClient::call()` posts any name. |
| **BOT / MTProto** | **YES**, but only by naming it explicitly (`botMtproto()`). `BotAccountScope extends UserAccountScope`, so it inherits the identical generic `call()`. `dispatch()` never selects it (see D1). |

Requirement "mtproto call both for user and bot" is **met**.

## 5. Score: **90** (up from 89)

**Why up:** the ledger's single open decision — `assertEncodable()` emitting a blame-the-package message instead of the registry's precise reason — is **fixed and verified wired**. That was the exact defect the 89 was resting on. The36/34 correction is no longer just prose: it is re-derived from source, pinned by name, and the guard suite is green.

**Why not higher:** the MAJOR multi-error-batch loss is a genuine diagnostic hole — loud for the first failure, silent for the rest, with no test covering it (that absence is why it survived). D1/D2/D3 mean bot-over-MTProto is reachable but awkward and not reachable from the generic `dispatch()` or the relay layer.

**Why not lower:** nothing found is capability-blocking. The operator's stated requirement is satisfiable for both identities today; batch fails loudly; the layer gap cannot silently collapse.

## 6. UNDETERMINED

- No live credential exercised — `auth.importBotAuthorization` against production is unverified.
- I did not run `composer verify` or the full suite (~75 min, excluded by instruction), so I cannot say whether anything *outside* the two guard files regresses.
- The guard test's independent re-derivation agreeing with `WireSchemaCoverage` is a **consistency check between two implementations**, not proof either matches `bin/generate-method-schema.php`.
- `BotMap`/`BotTransport` container reachability: no provider binding located; not claimed.
- Whether any `tg_accounts` row can persist a bot MTProto session (persistence call site not traced).
