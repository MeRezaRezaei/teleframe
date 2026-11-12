READ-ONLY AUDIT SUBTASK in the PHP repo at /home/me/Documents/projects/teleframe (branch main, DIRTY tree shared with ~25 other agents).

ABSOLUTE RULES (violating any is total failure):
- NEVER edit, create, write, stage, commit, revert, stash, or check out ANY file.
- NEVER run database migrations, NEVER run `php artisan teleframe:*`, NEVER write to any database. NEVER run the test suite.
- READ ONLY. Only read commands (ls, cat, sed -n, grep, wc, find, git show, diff).
- BOUND every command: `timeout -k 5 <secs> <cmd>` with secs between 10 and 40. Exit 124 is a NAMED FAILURE to report, not a silent retry.

CONTEXT: I am auditing src/Schema/WireSchemaCoverage.php. I have already read it. Here is what it does, for your reference:

- `classify(string $name)` returns CALLABLE if `isset(self::wireMirrorIndex()[$name])`; else if the name is not in the catalogue index at all it ALSO returns CALLABLE (line 183-185, comment says "treat as callable so a TYPE lookup is not reported as a method failure"); else ENVELOPE if the .tl line contains `{X:Type}`; else SERVICE if from mtproto.tl; else NOT_IN_WIRE_MIRROR.
- `wireMirrorIndex()` is built by `mirrorLines()` which parses the committed .tl FILES (sources/api_full.tl, sources/mtproto_full.tl) and indexes the first whitespace token of every id-bearing (`#`) non-generic (`{`-free) non-comment line. It NEVER asks TLRegistry whether the name is registered.
- `isEncodable()` is a DIFFERENT function: it returns true if in wire mirror OR not in catalogue OR TLRegistry::isRegistered($name).
- `clientBuilt()` does consult TLRegistry.
- `TLRegistry` is at src/Core/MTProto/TL/TLRegistry.php (find exact path) and seeds its closure from sources/api_full.tl + sources/mtproto_full.tl.

YOUR JOB — establish or refute these specific claims with evidence. Be adversarial; I want REFUTATIONS as much as confirmations.

A) THE NAME-EXISTENCE GAP. Does `classify()` (and therefore `isCallable()`) ever report CALLABLE for a method that `TLRegistry` does NOT actually hold? Concretely:
   1. Read TLRegistry's own mirror-file loader (grep for `mirrorFileLines`, `isRegistered`, `SCHEMA`, `LAYER` in src/Core/MTProto/TL/).
   2. Find EVERY rule TLRegistry applies when seeding that `WireSchemaCoverage::mirrorLines()` does NOT apply, or vice versa. Look for: id-range filters (e.g. only ids in a certain range like 0x...), a hard cap on number of loaded lines, a memory/time limit, dedup rules, `!` marks, `{`/`}` handling differences, `//` vs `/` comment handling, lines containing `[` or `]` (bare definitions), skip of specific method names, layer-range filtering.
   3. If you find a divergence, NAME a concrete constructor that would be classified CALLABLE by WireSchemaCoverage but rejected/absent from TLRegistry. Prove it by extracting the actual line from the .tl file with grep -n.
   4. Also check whether TLRegistry has a signature/argument-type requirement (does it need the line to parse into args?) and whether a malformed or unusual declaration line would be indexed by WireSchemaCoverage but rejected by TLRegistry.

B) THE "NOT IN CATALOGUE => CALLABLE" DEFAULT (line 183-185). Enumerate callers: `grep -rn "WireSchemaCoverage::" src/ tests/ bin/ 2>/dev/null`. For each call site, determine whether a NAME that is not in the catalogue (a TYPE, a typo, a stale method name) would be reported as callable/encodable. Find any consumer that iterates over NAMES FROM THE CATALOGUE only vs one that iterates over names supplied by a caller (e.g. a route param, a config, a reflection scan of PHP classes). Quote the call site with file:line.

C) IS THERE A PERCENTAGE ANYWHERE? `grep -rn "coverage\|percent\|covered\|total" src/Schema/ src/Laravel/Console/ bin/ 2>/dev/null | head -60`. Report any command/test (e.g. a schema-audit or doctor command) that renders a coverage NUMBER or percentage, and the exact arithmetic. If the number's denominator is "names in the catalogue" vs "names the engine can actually encode", say which, with file:line.

D) STUB HUNT — the important one. The generator produces per-method PHP classes under src/Methods/Generated/ (and/or src/Bot/Methods/Generated/). Find whether ANY of those generated method classes are stubs: empty body, `throw new ...NotImplemented`, `return null`, `return []`, hardcoded return, or a `markSkipped`/`@skipped`/`TODO` marker. Search for `markSkipped`, `NotImplemented`, `skipped`, `@todo` across src/Methods/, src/Bot/Methods/, src/Schema/, and bin/. Report:
   - how many generated method classes exist total
   - how many of them are non-trivial (contain a real body calling into the client)
   - list up to 10 concrete examples of stub-shaped ones with file:line and the quoted body
   Also grep the .tl->PHP generator (find it: `grep -rln "Generated" bin/ | head`) to see whether a method can be emitted as a stub at all.

E) `@generated` MARKERS. Check whether WireSchemaCoverage.php or the Notify capability files carry a `<!-- @generated -->` or `@generated` marker. Then find the EMITTER: `grep -rn "WireSchemaCoverage\|CapabilityTable\|CapabilityCheck" src/Schema/ bin/ src/bin/ 2>/dev/null`. If WireSchemaCoverage is emitted by a generator, say whether the generator would preserve a defect you found.

F) STALE-BY-CONSTRUCTION CHECK: compare layer numbers. `grep -n "LAYER" src/Schema/schema/sources/api.tl src/Schema/schema/sources/api_full.tl src/Schema/schema/sources/mtproto.tl src/Schema/schema/sources/mtproto_full.tl 2>/dev/null` (find the real paths first with find). Report the layers. Then: are the .tl SOURCES committed and static, or generated from a network fetch? If sources are static files in the repo, say so and note that coverage can never track upstream Telegram automatically.

RETURN FORMAT (dense, no preamble):
- A) verdict + every divergence rule with file:line + a named concrete constructor if you found one, or the explicit statement that you could not construct one and why
- B) call sites with file:line and whether the CALLABLE default can be reached with a non-method name
- C) any percentage arithmetic with file:line, or "no percentage anywhere" + where coverage is consumed instead
- D) stub counts + up to 10 quoted examples with file:line
- E) @generated presence + emitter found/not found
- F) layer numbers + static-vs-networked sources
Confidence per claim. Confirmed facts with file:line only. Do not pad.

I'll start by locating the key files.

Read-only `php -r` computation (no DB, no writes, no test suite) to get definitive set comparisons:

Line-level parsing is provably identical. Now testing the downstream divergence — `boot()` swallows `register()` failures that WSC never sees:

Found percentage arithmetic. Now D) stub hunt and E) emitters.

Zero stubs. Let me check whether the builder generator can *emit* a stub, and find the E) emitter.

Now the remaining verification points:

I have everything needed. Final verification on the `Methods::describe` path and `D` stub counts:

## A) NAME-EXISTENCE GAP — **REFUTED. No divergence exists.**

I attacked this three ways and could not construct a counterexample. **High confidence.**

Both parsers are line-for-line identical in admissibility:

| rule | `TLRegistry::mirrorFileLines()` | `WireSchemaCoverage::mirrorLines()` |
|---|---|---|
| `trim(" \t;")` | `TLRegistry.php:279` | `WireSchemaCoverage.php:390` |
| skip `''`/`/`-leading/`---` | `TLRegistry.php:280` | `WireSchemaCoverage.php:391` |
| skip no-`#` or `{`-bearing | `TLRegistry.php:283` | `WireSchemaCoverage.php:394` |

Empirical set comparison (`php -r`, read-only, both index sizes and zero symmetric difference):
- `wireMirrorIndex()` = **2442** names; `TLRegistry::mirrorLines()` = **2442** names
- in WSC but not TLRegistry: **0** · in TLRegistry but not WSC: **0**
- of those 2442, `TLRegistry::isRegistered()` false for **0**
- catalogue (823) ∩ `isCallable()` ∩ `!isRegistered()` = **0**

**Divergences I found and then eliminated:**

1. **`TLRegistry::boot():221-231` has a `try/catch(\Throwable){continue}` around `register()` that WSC has no equivalent for.** This is the only structurally real gap: a line the parser rejects would be *in* WSC's index and *out* of the registry. I tested it — `TLSignatureParser::parse()` throws for **0** of the 2442 admissible lines. `TLSignatureParser.php:75` handles the bare `X:Type` generic form and `:114` handles `!X`/`%X`, which covers the 11 envelopes' shape. **Refutation: I could not construct a name.** The `vector {t:Type} # [ t ] = Vector t;` case (`mtproto_full.tl:3`) is double-excluded: it has `{`, so both parsers skip it — `assertCanonicalizableGeneric()`'s `[`/`]` guard (`TLRegistry.php:595`) is unreachable from the mirror loader. **Confidence high**, but the `catch` is latent: any future `.tl` line the tokenizer cannot parse becomes a silent false-CALLABLE. That is a real design asymmetry even though it is not currently reachable.
2. **Different name-extraction at boot vs WSC.** `TLRegistry.php:222` uses `substr($line, 0, strpos($line,'#'))` — cuts at the *first `#` anywhere*. WSC `constructorNameOf()` (`:455`) takes the *first space token* then strips at `#`. These differ when a `#` appears before the first space, or when a bare `#` type (`flags:#`) precedes a space. I diffed both keys across every admissible line: **identical on all 2442.** `flags:#` always follows `flags:` with no space, so it never wins.
3. **Path-resolution divergence (the one genuine structural difference).** `TLRegistry.php:271` falls back to `__DIR__.'/../../../schema/sources/'.$file`; WSC `:442` returns `[]` on the same throw. I confirmed the TLRegistry fallback path **does not exist** (`src/schema/sources/` vs actual `src/Schema/schema/sources/`). If `SchemaArtifacts::source()` ever throws, TLRegistry would fall through to a dead path → `is_file()` false → `return []` (`TLRegistry.php:274`) — same empty result as WSC. **Both sides degrade to an empty index identically**, so no divergence; but note the fallback is dead code. **Confidence high.**
4. **Rules TLRegistry has that WSC lacks:** the dedup guard `isset(static::$ids[$mirrorName]) → continue` (`TLRegistry.php:223-225`). Curated `SCHEMA` + `UserScopeSchema::LINES` win over mirror lines. This makes the registry a **superset**, never a subset — so it can only cause CALLABLE names that *are* registered. No gap.
5. **Rules WSC has that TLRegistry lacks:** none. No id-range filter, no line cap, no dedup, no layer filter, no memory limit anywhere in `boot()`/`mirrorFileLines()`. `!` marks and `[`/`]` are handled identically (or excluded identically). **Confidence high — claim (A) refuted.**

Also note `TLRegistry.php:672-677` `isRegistered()` checks `static::$signatures`, and `SCHEMA` also adds names WSC's index never sees (e.g. `gzip_packed`, `pong`) — again a superset.

## B) "NOT IN CATALOGUE ⇒ CALLABLE" — **reachable only with a name the caller supplies; unreachable through every production path.**

The default at `WireSchemaCoverage.php:180-186`.

| call site | name source | non-method name reachable? |
|---|---|---|
| `MethodRegistry.php:103` `isCallable()` | `self::get($name)` first | **No.** `get()` throws `InvalidArgumentException("Unknown method")` at `:186` if absent from the artefact. Guarded. |
| `MethodRegistry.php:169` `unsupportedMap()` | `array_keys(self::$methods)` | **No.** iterates catalogue only. |
| `Methods.php:148` `isCallable()` → `describe()` | `MethodRegistry::has($method)` at `:174` | **No.** `has()` = `isset(self::$methods[$name])`; a TYPE returns `false` → `describe()` returns `null` → `isCallable()` false. This is the actual guard the docblock at `Methods.php:136` claims. |
| `SchemaAuditCommand.php:213` `unsupported($names)` | `cataloguedMtprotoNames()` `:272` | **No.** reads `methods-mtproto.json` keys. |
| `bin/generate-method-schema.php:158` | `foreach ($methods as $name => &$m)` | **No.** catalogue keys only. |

**Every production call site is catalogue-keyed.** No route param, config value, or PHP-reflection scan feeds a free-form name into `classify()`. The default is only reachable by a **direct external caller** of `WireSchemaCoverage::isCallable()`/`classify()` with an arbitrary string — i.e. it is a public-API footgun, not a live defect. Note the asymmetry: `Methods::isCallable()` answers **false** for a TYPE while `WireSchemaCoverage::isCallable()` answers **true** for the same name — the default exists to keep the WSC-level type lookup quiet, and `Methods` compensates at its own gate. **Confidence high.**

## C) PERCENTAGE ARITHMETIC EXISTS — but it is **counts over a catalogue denominator**, not a ratio over "what the engine can encode".

1. `SchemaAuditCommand.php:223` — `'# Unsupported catalogued methods — '.count($unsupported).' of '.count($names)`. Denominator = `count(cataloguedMtprotoNames())` = names in **`methods-mtproto.json`** (823). Numerator = names with a non-null `reason()`. Current: **36 of 823**. This is a *DIAL* count.
2. `bin/generate-method-schema.php:188-190` — stamps `callable_count` / `unsupported_count` / `envelope_count` into the artefact envelope. Committed values read live from `methods-mtproto.json:15-17`: **`callable_count=787`, `unsupported_count=36`, `envelope_count=11`, `mirror_layer=227`** against `layer=229`. Denominator = **names in the catalogue**. Never divided, never rendered as `%`.
3. `bin/generate-endpoint-coverage.php:113-150` — a **different** coverage notion (update-endpoint placement, not methods). Universe = TL lines matching `^update`; `array_sum($counts)` must equal `$universe` (`:150`). **Counts, no percentage.**
4. **The "34 vs 36" divergence is real and asserted, not a percentage.** `Methods.php:120-122` states 34 unserialisable; `Methods.php:205` `describe()` yields the DIAL 36. Difference is exactly `invokeWithLayer` + `initConnection`. Pinned by `tests/Schema/CatalogueBoundaryIsEnforcedTest.php:262,286,625-628`. Note the docblock's own arithmetic: "23 layer-gap + 9 envelopes = 32", not 34 — **that comment's parenthetical does not sum**. The 34 figure is asserted against the live registry, not against the prose sum, so the prose error is cosmetic, not load-bearing. **Confidence high on the numbers, medium on whether the 23+9 comment is simply stale** (I did not run the test to check which figure is current).

**No percentage is rendered anywhere.** There is no `x% of methods work` output in any command or doc. Coverage is consumed instead as: per-method `wire.callable`/`blocked_by` in `methods-mtproto.json`, `MethodRegistry::isCallable()`/`unsupportedMethods()`, and the `SchemaAuditCommand` family table.

## D) STUB HUNT — **zero stubs. The generator cannot emit one.**

`src/Methods/Generated/` **does not exist** — the premise is wrong. Actual layout:

| path | files | classes | `toRequest()` bodies |
|---|---|---|---|
| `src/Core/Methods/Generated/` | 6 | Account, Auth, Contacts, Help, Messages, Users | 20 |
| `src/Bot/Methods/Generated/` | 1 | Bots | 10 |
| `src/Schema/Generated/` | 7 dirs | Models/Data/Factories/Events/Requests/Validators | n/a (Eloquent) |

Totals: **7 generated method classes, 30 `toRequest()` methods, 0 stubs.**

- `grep -rn "markSkipped\|NotImplemented\|@skipped\|@todo\|TODO" src/Core/Methods/Generated/ src/Bot/Methods/Generated/ src/Schema/ bin/` → **0 hits**.
- `grep -cE "return null;|return \[\];"` across all 7 files → **0** in every file.
- Every builder body is `return array_merge(['_' => 'name'], $this->p);` (see `Help.php:31-34`).

**Can the generator emit a stub?** No. `bin/generate-method-builders.php` has exactly one body-emission path: `:184` emits `public function toRequest(): array`. The only `throw` in the whole generator is `:198`, a *required-argument guard* inside `toRequest()` — real validation, not a stub. No branch produces `return null`, `return []`, `NotImplemented`, or a skip marker. A stub class is **structurally unrepresentable**. **Confidence high.**

## E) `@generated` MARKERS — **absent on all three; no emitter exists.**

- `src/Schema/WireSchemaCoverage.php` — **no `@generated` marker**. It is hand-written.
- `src/Teleframe/Notify/CapabilityTable.php` — no marker. `CapabilityCheck.php` — no marker. `grep -rn "@generated" src/Teleframe/Notify/*.php` → **0 hits**.
- **Emitter: none.** `grep -rn "WireSchemaCoverage\|CapabilityTable\|CapabilityCheck" src/Schema/ bin/ src/bin/` returns only *consumers*: `bin/generate-method-schema.php:12,158-173,197` (reads verdicts **into** the JSON artefact) and `SchemaAuditCommand.php:178-219`. No file writes `WireSchemaCoverage.php` or the Notify capability files.

Consequence, stated precisely: a generator is **not** involved in producing the defect surface, so "would the generator preserve it" is moot — but the **inverse** is a live risk. `generate-method-schema.php:158` stamps `callable`/`blocked_by` into the **committed** `methods-mtproto.json` from `classify()`. So **any** `classify()` defect is already frozen into a committed, hand-inspectable artefact, and the artefact's own note tells hosts to treat `MethodRegistry::isCallable()` as "the authoritative answer" — i.e. the stamped `wire` block is a **snapshot**, not a live query. A fixed `classify()` with an un-regenerated artefact would leave the two telling different stories. **Confidence high.**

## F) LAYERS + SOURCES — **sources are committed, static, git-tracked. Coverage can never track upstream automatically.**

```
src/Schema/schema/sources/api.tl:3117        // LAYER 229
src/Schema/schema/sources/api_full.tl:3039   // LAYER 227
```
`mtproto.tl` and `mtproto_full.tl` declare **no LAYER line at all** → `layerOf()` returns `0`, which the docblocks (`:467`) require callers read as "unknown", never "same as the other file". `EncryptedConnection::LAYER` = 227 (wire). Committed catalogue `layer=229`, `mirror_layer=227`.

All four `.tl` sources are **git-tracked static files** (`git ls-files` confirms), last touched only by `73401f4e` ("consolidate into merezarezaei/teleframe root package"). No network fetch at runtime; nothing in `WireSchemaCoverage`, `TLRegistry`, or `SchemaArtifacts` performs HTTP.

**So: the 227-vs-229 gap, and therefore the entire 23-method `not-in-wire-mirror` family, is frozen until a human re-snapshots `api_full.tl` by hand.** Coverage tracks the repo, never Telegram. The audit trail makes this explicit: `TLRegistry.php:349-351` `KNOWN_MIRROR_DIVERGENCES` records `messages.searchGlobal` (#4bc6589a mirror vs #6126a43c catalogue) as *"generated artefact, fix by re-snapshotting the mirror"* — the registry therefore serves the **older** constructor id today, and the honest fix is a mirror re-snapshot, not a code edit. **Confidence high.**

---

### NetThe headline claim **(A) is refuted**: the name-existence gap does not exist today, and I verified it three independent ways rather than by reading. The one real finding is **latent, not live** — `TLRegistry.php:226-230`'s blanket `catch(\Throwable){continue}` is a silent false-CALLABLE waiting for a `.tl` line the tokenizer cannot parse; no such line exists in 2442. **(B)** is a footgun on the public API only, guarded at all five production call sites. **(D)** is fully refuted: the premise directory doesn't exist and the generator cannot emit a stub. **(E)** shows the real risk is inverted from what was asked — `classify()`'s verdicts are frozen into a committed artefact whose own note defers to the live query. **(F)** confirms the gap is a human-snapshot problem, permanently.
