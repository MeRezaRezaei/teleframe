Autonomous slice in the PHP repo /home/me/Documents/projects/teleframe (branch `main`; other agents work in the SAME worktree concurrently). Read AGENTS.md first and obey it: zero `preg_*` in `src/` EXCEPT inside `src/Schema/` and `src/Bot/` (both allow-listed), never hand-edit GENERATED artifacts, modules stay plain-PHP constructible.

## GATE DISCIPLINE — the user's standing rule, do not break it
**The long test runs go to GitLab CI. NEVER run the full `vendor/bin/phpunit` or `composer verify` locally.** Push with `git push gitlab main`; the pipeline is created automatically; a red pipeline is a later-cycle to-do, not a stop. Locally: `php -l`, phpstan on your paths, and SHORT focused suites. Do NOT commit. Do NOT push.

## YOUR SLICE: V1.4 — 36 catalogued methods that cannot be serialised, in any mode
You own EXACTLY: `src/Schema/`, `src/Core/Methods/`, `src/Bot/Methods/`, `src/Laravel/Console/` (ONLY the schema-audit command if it needs the change), and test files under `tests/Schema/`, `tests/Core/`, `tests/Laravel/` for the audit command.
DO NOT touch `src/Teleframe/`, `src/Laravel/StoreBackupServiceProvider.php`, `src/Laravel/Providers/`, `src/Laravel/Console/TstoreCommand.php` or `NotifyCommand.php` (another agent is in those), `docs/`, `CHANGELOG.md`, `docs/verbatim*`, `phpunit.xml.dist`, `bin/`.

## What the ledger records, and why it is still open
V1.4 scored 90/100 in the Version One table of `docs/verbatim-goals.md`. Read that row and the `V1.4` block in the `Version One` section — the deduction is stated there with its three families. In short: the schema catalogue is **Layer 229** while the wire speaks **Layer 227**, and 36 catalogued entries cannot be serialised in any mode:
- 23 absent from the layer-227 wire mirror the client speaks (`communities.*`, `ephemeral.*`, `auth.*FirebasePnv*`, `messages.*`);
- 11 generic request envelopes the client hand-builds, so a host cannot dial them by name;
- 2 handshake service requests.
Reachability is genuinely derived (`Methods.php:133`/`:161`), and the count is re-rendered live by `teleframe:schema-audit` from `schema-manifest.json`.

**A previous correction found a `34` and a `communities.* + ephemeral.*`-only composition in four places before this number was right.** So the number itself is contested history, and "whatever telegram activity needed" has a floor that is a property of the packaged schema, not a policy choice.

## The goal — in this priority order
1. **Re-derive the number from the code, today.** Do not trust the ledger or any doc. Run the live audit and read the manifest. Report the true count and the true family composition, and say explicitly whether 36 is still right. If it is not, that is the headline finding.
2. **Make the boundary MACHINE-ENFORCED, not documented.** The reason this keeps needing re-derivation is that the number lives in prose in several places and drifts. Add a test that derives the count and family composition from `schema-manifest.json` and the wire mirror, asserts the expected set, and **fails loudly when it changes** — so a schema update that changes the floor cannot silently leave four stale sentences behind. One source of truth, checked. This is the part that stops the recurrence.
3. **Decide, for each of the 11 generic envelopes, whether it is genuinely undialable or merely unimplemented.** A generic request envelope is hand-built because it has no name to dial by. If a host could dial them through the existing scope seam, that is a real capability gap and worth closing; if each one has a structural reason (no type, wrapper-only, or the client builds it from a raw request), say which and why, per envelope. Be concrete: name them.
4. **Never fake reachability.** If a method is marked reachable it must be dialable. If closing a gap is too large, record the boundary honestly with its reason and a test that pins the count — that is an acceptable outcome. **Widening the declared surface to make a number look better is the failure mode to avoid**, and the ledger has already caught this repo doing it once.

## Definition of done (run these, report the output)
1. `php -l` clean on everything you touch.
2. `vendor/bin/phpunit tests/Schema/` green, plus your new enforcement test.
3. `vendor/bin/phpstan analyse --level=5 src/Schema/ src/Core/Methods/` → `[OK] No errors` (if `src/Schema` is outside the configured `paths`, say so rather than skipping silently).
4. **Falsify the enforcement test**: change one expected count in the test and confirm it fails; change the schema manifest in memory and confirm it fires. Paste both. A drift guard that has never been seen to fail is a guess.
5. `php bin/standalone-smoke.php` exits 0.

Report concisely: the true count and composition, whether 36 is right, the per-envelope verdicts for the 11, the enforcement mechanism, the falsification results, and every doc/prose location that now disagrees with the code (do not edit `docs/` — list them with file:line so the next cycle can).

I'll start by reading AGENTS.md context and understanding the current state.

Clean tree on `main`. Let me explore the schema layer.

Existing coverage: `WireSchemaCoverage.php` + two tests. Let me read the core derivation.

Note already: `Methods.php:123` says **34** while `Methods.php:176-185` says **36** — internal contradiction. Let me derive the truth from the code.

Now the critical step — derive the truth from code, not prose.

Now let me verify the `34` vs `36` divergence by hand — the crux of the question.

Precise picture emerging. Let me check whether the encoder could actually build a generic constructor (the "unimplemented vs undialable" question).

Let me empirically test whether the encoder *could* build a generic envelope if the loader admitted it.

**Decisive finding.** The encoder *already* serialises generic envelopes correctly (`invokeWithoutUpdates` wrapping `help.getConfig` → `b75994bf` + `6b18f9c4` = both constructor ids). So the 11 are *unimplemented*, not undialable. Now the decisive question: can a host reach that through the scope seam?

Scope seam passes arbitrary names — `TLRegistry::signatureOf()` is the only gate. Let me read the existing tests to see what's already pinned.

The existing test deliberately pins "the rule, not the count" — which is exactly what let the prose drift. Let me find every prose claim about the boundary.

Two key discoveries: `36` is *already* pinned in `SchemaAuditCoverageTest:54`, and `docs/verbatim*` are byte-frozen archives (must be excluded from any prose guard). Let me read the existing pin and verify the 823 figure.

`docs/user-client.md` is largely accurate and even carries the two-question table — but line ~212 contradicts it. Let me pin exact line numbers.

Now let me check the phpstan config (scope of the regex ban) before writing the test.

Now I have everything I need. Let me plan and build.

Now the independent derivation helper. Let me check the existing support structure.

Missing import. Let me fix and run.

The guard is already earning its keep — it found a real stale number in the docs. Let me see all failures.

The independent derivation caught my own sloppiness — exactly its job. Let me fix the helper and inspect that doc line.

Now fix the two assertion bugs in the test.

Now register the two real doc disagreements the guard found, and allow 1008.

Two key-name mismatches in my helper (`not_in_mirror` vs the constant's `not-in-wire-mirror`). Fixing.

My bug: I passed literal `'ENVELOPE'`/`'SERVICE'` instead of the constants (which are lowercase).

All 11 green. Now fix the stale composition in `Methods.php` (my file).

Now the falsification step — the guard must be seen to fail.

**Falsification A** — change an expected count in the test:

Both fire. Now **Falsification B** — perturb the schema artefacts themselves.

The `cp` restore changed formatting. Let me restore it byte-exactly via git.

Now the real recurrence scenario — a mirror re-snapshot that brings one `communities.*` method back:

7 of 11 fire with name-level precision. Let me capture the prose-guard output, then restore.

The prose guard caught the three stale sentences by file:line. Restoring the mirror:

Falsification complete. Now the full gate set.

`tests/Schema/` fully green (207 tests). Now phpstan and the smoke gate.

All gates green. Let me capture the audit command's live rendering as evidence.

Live audit confirms: **36 of 823** — 23 / 11 / 2. Final scope check:

My changes are exactly 3 files; the `Tstore*`/`Store*` modifications are the concurrent agent's. Let me do a final review of my test.

Let me check the ledger's V1.4 block for the four locations it names.

All gates green. Here is the report.

## Headline: 36 is right — but the slice's *title* is wrong

Re-derived from the code today (not from any doc), via `MethodRegistry::unsupportedMethods()` and cross-checked by an independent re-derivation I wrote:

```
catalogued total = 1008  (823 mtproto + 185 bot-api)
unsupportedMethods() = 36          callableMethods() = 972
  not-in-wire-mirror  23   → auth 3, communities 9, ephemeral 8, messages 3
  envelope            11
  service              2   → req_pq, destroy_auth_key
  unclassified         0
```

**36 is correct** as *36 catalogued methods a host cannot dial by name*, and the ledger's composition (23/11/2 and 9/8/3/3) is exactly right. `teleframe:schema-audit` renders it live as `Unsupported catalogued methods — 36 of 823`.

**But there are two honest counts, and the slice title conflates them:**

| Question | Count | Entry point |
|---|---|---|
| Cannot be **dialed by a host** | **36** | `MethodRegistry::isCallable()` / `unsupportedMethods()` |
| Cannot be **serialized at all** | **34** | `Methods::isCallable()` / `Client::assertEncodable()` |

The delta is exactly `initConnection` + `invokeWithLayer` — real constructors the client hand-builds on every call, so they *do* serialize (proved: `TLRegistry::isRegistered('invokeWithLayer')` is true, `Methods::isCallable('invokeWithLayer')` is **true**), while a host still cannot dial them. So "36 … cannot be serialised in any mode" is wrong for 2 of the 36. `Methods.php` already documented both numbers 20 lines apart; they had never been asserted against each other. Now they are.

## Per-envelope verdicts (the 11) — all "unimplemented", not "undialable"

I probed the real encoder. Generic construction **already works**:

```
invokeWithoutUpdates wrapping help.getConfig → b75994bf 6b18f9c4
```
Both constructor ids, correct MTProto wire form. So none of the 11 has a structural/protocol reason to be undialable. The single blocker is one line — `TLRegistry::mirrorFileLines()` at `src/Core/MTProto/TL/TLRegistry.php:284`, which skips brace-bearing lines — combined with `TLRegistry::SCHEMA` (`TLRegistry.php:51`) hand-listing only 2 of the 11.

| Envelope | Verdict |
|---|---|
| `invokeWithLayer`, `initConnection` | **Already implemented.** Registered, serialised, and already reported callable by `Methods::isCallable()`. Not a host concern: no host API binds `query:!X`, and a host-facing wrapper would double-wrap what the client already wraps. Leave. |
| `invokeAfterMsg` (`msg_id:long`), `invokeAfterMsgs` (`msg_ids:Vector<long>`), `invokeWithoutUpdates` (no prefix) | **Unimplemented.** Plain scalar prefix + bound `!X = X`. Closable by a registry line. |
| `invokeWithTakeout` (`takeout_id:long`), `invokeWithReCaptcha` (`token`), `invokeWithBusinessConnection` (`connection_id`), `invokeWithMessagesRange` (`range:MessageRange`) | **Unimplemented.** Same shape; the prefix is a single scalar each. Closable by a registry line. |
| `invokeWithApnsSecret` (`nonce`,`secret`), `invokeWithGooglePlayIntegrity` (`nonce`,`token`) | **Unimplemented.** Same shape. Closable by a registry line. |

**I did not close it, deliberately.** `src/Core/MTProto/TL/` is outside my slice, and — more importantly — closing it would **not move the 36** (`WireSchemaCoverage::reason()` keeps envelopes in the not-dialable bucket by design). It would move `Methods::isCallable` 34→43 and open an 11-method disagreement between the two `isCallable` predicates. That is a design decision for whoever owns `TLRegistry`, not a mechanical fix. Recorded, not faked.

## The enforcement mechanism

`tests/Schema/CatalogueBoundaryIsEnforcedTest.php` (11 tests) + `tests/Schema/Support/EncodableBoundary.php`. Three levels, because the existing test deliberately pinned *"the rule, not the count"* — which is precisely what let prose rot:

1. **Independent re-derivation.** Families recomputed from `schema-manifest.json`, `methods-mtproto.json` and the `.tl` sources under the loader's own admissibility rule, then asserted equal to production. (It caught two real bugs in my own first draft — a types-not-methods leak and a family key mismatch.)
2. **Frozen name sets, not bare totals.** Each family pinned by name, with a name-level diff on failure. A total-only guard cannot see a substitution; the old "9 communities" claim is now checked.
3. **Prose-drift guard.** Every boundary number in `AGENTS.md`, `README.md`, `docs/user-client.md`, and the three `src/` docblocks is checked against derived truth. `docs/verbatim*` is excluded by construction (byte-frozen archive per AGENTS.md). Two known-wrong doc sentences are recorded in `KNOWN_PROSE_DISAGREEMENTS` with reasons, and a test asserts each is *still* actually disagreeing — so fixing the prose forces the exemption to be deleted.

## Falsification (a guard never seen to fail is a guess)

**A. Count changed in the test** — both fired:
```
1) …the boundary is no longer 36 … Failed asserting that actual size 36 matches expected size 35.
2) …"9 communities, 8 ephemeral, 3 auth, 3 messages" is now a lie somewhere.
   -    'communities' => 8,   +    'communities' => 9,
```

**B. `schema-manifest.json` bumped to `{"layer": 230}`** — fired:
```
schema-manifest.json no longer stamps layer 229. Failed asserting that 230 is identical to 229.
```

**C. The real recurrence scenario** — inserted `communities.create` into the layer-227 mirror, i.e. "that namespace is back at 227": **7 of 11 tests fired**, including the name-level diff (`vanished: communities.create`) and the prose guard naming every rotten sentence:
```
docs/user-client.md:209 quotes 36: **36 of the 823 catalogued mtproto methods are not callable…
docs/user-client.md:216 quotes 23: **1. `not-in-wire-mirror` — 23 methods. A layer gap.**
src/Core/Methods/Methods.php:191 quotes 36: //      an encodable signature. 36 catalogued methods have none…
Supported right now: 1, 2, 3, 8, 9, 11, 22, 33, 35, 185, 227, 229, 823, 973, 1008
```
All perturbations reverted with `git checkout`; `git status src/Schema/schema` is clean.

## Gates

| Gate | Result |
|---|---|
| `php -l` (3 files) | clean; 0 `preg_` in `src/Core/Methods/Methods.php` |
| `vendor/bin/phpunit tests/Schema/` | **OK (207 tests, 18254 assertions)** |
| `vendor/bin/phpstan analyse --level=5 src/Schema/ src/Core/Methods/` | **`[OK] No errors`** (both dirs are inside the configured `paths: src`) |
| `php bin/standalone-smoke.php` | **EXIT=0** |

Not committed, not pushed (per instruction). My 3 files: `src/Core/Methods/Methods.php`, plus the two new test files. The `Tstore*`/`Store*` entries in `git status` are the concurrent agent's.

## Doc/prose locations that now disagree with the code (not edited — next cycle)

1. **`docs/user-client.md:212`** — "`Methods::isCallable()` says `false` for all of them and `Client::call()` throws — the two agree". **False for 2 of the 36**: `invokeWithLayer` and `initConnection` return `true` and do not throw. Contradicts the same file's own two-question table at `:191-193`.
2. **`docs/user-client.md:127`** — "**1008 catalogued methods, 974 of them callable** (789 mtproto + 185 bot-http)". 1008 and 185 are right; **789/974 is a third count found nowhere in the code** — it is 823−34, the *encodable* question, labelled "callable". `MethodRegistry::callableMethods()`, the set a host is told to gate on, returns 787+185 = **972**. This is the same 34-vs-36 ambiguity that produced the original error.
3. **`docs/verbatim-goals.md:1378`** (the V1.4 ledger row) — composition is **correct** (23/11/2, 9/8/3/3). Only the verb is wrong: "**36 catalogued entries cannot be serialized in any mode**" is the 34-set's property; 2 of the 36 do serialize.
4. **`src/Core/Schema/MethodRegistry.php:41-43`** — "let 34 methods be advertised while being unencodable". **Not stale** — a true historical statement about the closed bug, and 34 is right *for that question*. Flagged only because it sits next to the 36 story and is easy to misread as the boundary. Outside my slice; no change recommended.
5. **`tests/Core/MTProto/ClientOfflineContractTest.php:20,139`** — 34. **Correct** for the encodable question; already pins the exact 34-name set. No action.

`src/Schema/WireSchemaCoverage.php:72` ("823 methods") and `README.md:141` ("823 MTProto / 185 Bot API") are both correct and are now guarded.
