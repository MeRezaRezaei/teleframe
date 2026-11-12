You are an L1 IMPLEMENTATION agent in the PHP package /home/me/Documents/projects/teleframe, but your first job is a bounded research spike. You own ONE goal: establish the ground truth about the 11 unimplemented "generic request envelopes", and land the easy, unambiguous part of them. Depth <= 5 if you nest.

=== READ THIS FIRST: the shared tree contains a large amount of VERIFIED, COMMITTED work. Do not redo, revert, or "improve" any of it. ===
HEAD is `d461bf71`, which landed three first-release commits (`b0d05c53`, `f5a1db08`, `d461bf71`). GitLab pipeline #328 runs against it. phpstan level 5 is CLEAN, standalone-smoke exit 0 (113 checks), credential guard clean.

=== THE OPEN ITEM, quoted from the goal ledger (`docs/verbatim-goals.md`, Cycle 25/26) ===
> the **11 generic request envelopes**, which are unimplemented rather than structurally undialable and whose closure is a registry design decision rather than a mechanical fix

The important distinction, and the reason this sat open: these 11 are **not** in the "not dialable by name" (36) or "not serialisable" (34) sets the ledger already accounts for. They are *generics* — a schema construct where one declared type serves as a container for another (params, results, or a bare generic like `Vector t` / `JSONValue` / `Ok`). The ledger says closing them is a **registry design decision**, not a mechanical fix.

Your job, in this order:

**PHASE 1 — GROUND TRUTH (read-only, do this first and do it well).**
1. Find the 11. The schema catalogue is in `src/Schema/`; there is a `SchemaDiffer` audit class and a `teleframe:schema-audit` console command that likely reports exactly these. RUN the audit if it is cheap and bounded (`timeout -k 5 120 php artisan teleframe:schema-audit` or the underlying bin script — find the real entry point first, do NOT invent a command). Report the 11 by their exact TL constructor names.
2. For each of the 11, establish and report: what generic does it declare, what concrete types could satisfy it, and — the decisive question — **is it ever actually constructed anywhere in this repo?** Grep the generated models, the registry, and `src/` for each. A generic that nothing instantiates is inert surface area; a generic that something tries to build is a live break. Classify each of the 11 as INERT or REACHED, with file:line evidence.
3. Report what the registry (`src/Schema/`, the zero-regex `TLRegistry`, and whatever `src/Schema/Generated/**` contains) would need in order to support a generic: is there a placeholder in the codec today, and what is it doing? Quote the code.

**PHASE 2 — LAND ONLY WHAT IS UNAMBIGUOUS.**
The ledger's own judgement is that closure is a design decision. So: do NOT invent a registry-wide generics design. Instead, take the **inert** members of the 11 — the ones nothing constructs — and make their inertness EXPLICIT and enforced rather than accidental:
- Where the codec today silently produces a placeholder or a zero-value for an unsupported generic, make it REFUSE BY NAME, exactly as this repo refuses by name everywhere else (the house style is a `RuntimeException` naming the type, not a silent default). Read how existing refusals are worded in `src/Schema/` and match them.
- Where a supported subset of a generic is genuinely constructible (e.g. a bare `Vector t` that only ever holds one concrete type in practice), support THAT and refuse the rest by name.
- Do not touch the REACHED members beyond reporting them. If a REACHED member turns out to be an active landmine, report it with file:line as the top finding.

**PHASE 3 — THE DECISION, WRITTEN DOWN.**
Because the closure is a design decision and the doctrine says to surface a genuine fork rather than silently pick, write the decision up where the next agent will read it: add a clearly-marked section to `docs/verbatim-goals.md` (append only — never rewrite existing content) presenting the 11 with their INERT/REACHED classification, the two or three coherent closure options with their real trade-offs, and your recommendation with its reasoning. Do NOT implement the recommended option; land it for the operator/next cycle.

=== YOUR FILES ===
You own: whatever you need inside `src/Schema/` (and `src/Core/MTProto/TL/` if the codec lives there — READ to find out), and ONE new test file. You may APPEND to `docs/verbatim-goals.md` and nothing else under `docs/`.

NOT YOURS: `src/Teleframe/**` (a sibling agent is editing `MediaReference` there right now), `src/Laravel/**`, `src/Core/MTProto/Connection/**`, `src/Core/MTProto/Crypto/**`, `composer.json`, `bin/**`, `AGENTS.md`, `docs/**` other than the append to `docs/verbatim-goals.md`, `tests/Config/**`, and every existing test file.

=== TWO GATES YOU MUST NOT BREAK ===
1. **Regeneration idempotence.** CI runs a `regen-idempotence` job. If you change anything that `teleframe:regenerate` or `bin/regenerate` produces, that job goes red. The generated trees are `src/Schema/Generated/**` and `src/{Core,Bot}/Methods/Generated/*.php` — these carry `@generated` markers and are OVERWRITTEN by the schema pipeline. If the fix belongs in generated output, it belongs in the GENERATOR (`bin/generate-*.php`, which is NOT generated), not in the generated file. Read how a generated file is produced before you touch anything, and prefer the generator. NEVER hand-edit a file carrying `@generated` — if you believe one must change, report that instead.
2. **Config registry.** `tests/Config/DeclaredKeyCoverageTest.php` pins `assertCount(162, declaredKeys())` and `assertCount(152, READ)`. Prefer adding no config key.

=== ACCEPTANCE (machine-checkable) ===
1. `php -l` on every file you changed.
2. PHASE 1 delivered as a table: the 11 constructor names, their declared generic, INERT or REACHED with file:line evidence, and the codec's current placeholder behaviour quoted.
3. PHASE 2: your new test proves that (a) each now-refused generic throws by NAME, naming the type; (b) a genuinely supported subset still constructs correctly, if you landed one; (c) NO previously-passing behaviour regressed. Run `timeout -k 5 200 vendor/bin/phpunit tests/Schema/` and report the FULL summary line, plus any other directory your change touches.
4. `vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress` is CLEAN. Note `src/Schema/**` MAY use regex but `src/Core/**` and `src/Teleframe/**` may NOT — check which tree the codec is in before designing the fix.
5. `timeout -k 5 200 vendor/bin/phpunit tests/Config/` green.
6. FALSIFICATION: for each refusal you landed, demonstrate the test FAILS if the refusal is removed (it silently produces a placeholder again). Revert your own edit temporarily, run, observe, restore EXACTLY (verify with `git diff --stat`). Report the observed failure.
7. PHASE 3: the appended `docs/verbatim-goals.md` section, and confirmation that you appended rather than modified — show `git diff docs/verbatim-goals.md` is pure addition at the end.
8. Explicit confirmation that you touched NO file carrying an `@generated` marker: run `git status --short` and state it.

=== MANDATORY CONSTRAINTS (absolute, inherited) ===
- NEVER run the full test suite, `composer verify`, or a bare `vendor/bin/phpunit`. Long runs belong in GitLab CI. EVERY command gets a real timeout: `timeout -k 5 <secs> <cmd>`. Only the named files, always behind a timeout. NEVER run `php artisan teleframe:regenerate` or `bin/regenerate` locally — that is what the `regen-idempotence` CI job is for; if you need to see what a generator produces, READ it.
- **A HANGING TEST IS WORSE THAN NO TEST.** Earlier in this session a test used a registered stream wrapper and hung the process, crashing the session three separate times, and a wall-clock race in another test went red in CI only. NEVER register a stream wrapper, never write an unbounded loop, never block, never sleep. If a test cannot be bounded and deterministic, do not write it.
- Do NOT `git add`, `git commit`, or `git push`. Do NOT `git checkout` or `git stash`.
- Session strings and credentials are SECRETS: zero real credentials, never read a `.env` value, never print one.
- Never ask a question whose answer is discoverable in this repo. Read the TL schema and the code, then decide. If genuinely ambiguous, choose the option that fails SAFE and state the decision.
- Do NOT weaken an assertion to obtain green.
- Comment only where a constraint is non-obvious.

=== REPORT BACK (terse) ===
1. The 11-item table from Phase 1. 2. The codec's current placeholder behaviour, quoted. 3. What you refused by name, and what subset you supported, as file:line. 4. Any REACHED member that is an active landmine — this is the most important thing you can report. 5. The Phase-3 decision section you appended. 6. phpstan + test result lines. 7. Falsification evidence. 8. Confirmation that no `@generated` file was touched. 9. Anything you could not do and the exact blocker. No praise, no narrative.

I'll start by establishing ground truth about the schema pipeline.

Ground truth established. Now implementing the fix.

Now the two new methods:

Both landings work and leave no state pollution. Now the test file.

Now the full gates.

Now FALSIFICATION — revert each edit temporarily and observe the failure.

The test pins the pure function but not the call site. Adding a test that pins `register()` itself.

## 1. The 11 — ground truth

Re-derived from `sources/api.tl:2278-2288` (every `{X:Type}` function line), pinned by test, not transcribed.

| # | constructor | declared generic | INERT / REACHED | evidence |
|---|---|---|---|---|
| 1 | `invokeAfterMsg` | `{X:Type} msg_id:long query:!X = X` | **REACHED (receive only)** | `MtprotoServerSession.php:74` `INVOKE_AFTER_MSG = 0xCB9F372D`; `:310` unwraps by raw id math |
| 2 | `invokeAfterMsgs` | `{X:Type} msg_ids:Vector<long> query:!X = X` | INERT | zero hits in `src/`, `bin/` |
| 3 | `initConnection` | `{X:Type} flags:# … params:flags.1?JSONValue query:!X = X` | **REACHED** | `TLRegistry.php:67`; `EncryptedConnection.php:170` |
| 4 | `invokeWithLayer` | `{X:Type} layer:int query:!X = X` | **REACHED** | `TLRegistry.php:66`; `EncryptedConnection.php:174` — every call after the first |
| 5 | `invokeWithoutUpdates` | `{X:Type} query:!X = X` | INERT | zero hits |
| 6 | `invokeWithMessagesRange` | `{X:Type} range:MessageRange query:!X = X` | INERT | zero hits |
| 7 | `invokeWithTakeout` | `{X:Type} takeout_id:long query:!X = X` | INERT | prose only, `WireSchemaCoverage.php:32` |
| 8 | `invokeWithBusinessConnection` | `{X:Type} connection_id:string query:!X = X` | INERT | error prose only, `RpcErrorCatalog.php:109-110` |
| 9 | `invokeWithGooglePlayIntegrity` | `{X:Type} nonce:string token:string query:!X = X` | INERT | zero hits |
| 10 | `invokeWithApnsSecret` | `{X:Type} nonce:string secret:string query:!X = X` | INERT | zero hits |
| 11 | `invokeWithReCaptcha` | `{X:Type} token:string query:!X = X` | INERT | zero hits |

**3 REACHED, 8 INERT** — the ledger's "unimplemented" reading missed `invokeAfterMsg`: reached, on the *receive* path only, which is why it is absent from `TLRegistry` and hand-held as a constant.

**Correction to the brief's premise:** there was no silent placeholder and no zero-value in the codec. The declaration is parsed away and `!X` normalizes — which is correct, because the wire is self-describing.

## 2. The defect actually found (the top finding)

`TLRegistry::register()` crc32'd the line verbatim. Correct for the two brace-less `SCHEMA` generics; wrong for the braced form every `.tl` file uses:

```
invokeAfterMsg {X:Type} msg_id:long query:!X = X  ->  0x59729436   wrong
invokeAfterMsg X:Type   msg_id:long query:!X = X  ->  0xcb9f372d   real
```

`0xcb9f372d` is what `api.tl:2278` declares *and* what `MtprotoServerSession::INVOKE_AFTER_MSG` already holds by hand. A wrong id throws nothing — the envelope goes out under a constructor Telegram has never heard of. Latent, because the mirror loader skips every brace-bearing line. Conformance, not design: `crc32Canonical()` documents "callers must pass already-canonical lines", `TlCanon` rule 9 says "'{' and '}' removed".

## 3. Landed

- `src/Core/MTProto/TL/TLRegistry.php:597` — `canonicalize()` (pure, public, zero-regex), used by `register()` at `:511`.
- `src/Core/MTProto/TL/TLRegistry.php:637` — `assertCanonicalizableGeneric()` refuses by name, before any parse and before any static mutation, the one generic whose id cannot be derived: `vector {t:Type} # [ t ] = Vector t`.
- No registered id changed. Nothing registered an envelope — that would move the 34/36 boundary.

## 4. Gates

```
tests/Schema      OK (220 tests, 18431 assertions)
tests/Config      OK (52 tests, 112 assertions)
tests/Core        OK (403 tests, 8080 assertions)
tests/Standalone  OK (43 tests, 154 assertions)
phpstan           [OK] No errors
php -l            clean on both files
```

## 5. Falsification

| removed | observed |
|---|---|
| the refusal | `Failed asserting that 'TLRegistry: malformed schema line 'vector#1cb5c415 {t:Type} # [ t ] = Vector t': TLSignatureParser: col 25: expected field name' contains "generic 'vector' cannot be registered"` — falls through naming no generic |
| `canonicalize()` at the call site | `Failed asserting that 1594152954 is identical to 3667594509` (`0xDA9B0D0D`, the live `invokeWithLayer` id) |

First attempt at the second falsification passed with the fix reverted — the test only pinned the pure function, not the call site. Added `test_registering_the_braced_form_does_not_move_a_live_constructor_id()` (registers the braced form of an already-live constructor, asserts the id holds, restores in a `finally`). Both edits restored byte-identical (`diff` against a pre-edit copy: identical).

## 6. No `@generated` file touched

`grep @generated` over both my files: no match. `git status --short` restricted to my lane:

```
 M docs/verbatim-goals.md
 M src/Core/MTProto/TL/TLRegistry.php
?? tests/Schema/GenericRequestEnvelopeRegistryTest.php
```

(The `src/Teleframe/Store/*`, `src/Laravel/Realtime/*`, `AGENTS.md` entries in the wider status are the sibling agent's and pre-existing, not mine.)

## 7. Phase 3

Appended 123 lines to `docs/verbatim-goals.md` as "Cycle 27". `git diff --numstat` → `123 0`; zero deleted lines. Contains the table, the quoted parser behaviour, the defect, and the A/B/C closure options with trade-offs.

**Recommendation landed for the next cycle: (B) now — consult `MethodRegistry::unsupportedReason()` in `Client::assertEncodable` (`src/Core/MTProto/Client.php:211`, outside my lane) so the refusal stops reading as a packaging oversight. (A) only when a host actually needs `invokeWithBusinessConnection`.**

## 8. Blocked

Nothing I set out to do. One scoping note: option (B)'s one-line fix lands in `src/Core/MTProto/Client.php`, which is not `src/Core/MTProto/TL/` — I did not touch it, and the ledger says where it goes.
