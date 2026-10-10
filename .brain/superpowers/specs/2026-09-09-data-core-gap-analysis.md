# Data-Core Metamodel — Gap Analysis (2026-09-09 verbatim → Cycle 9)

> Mission: Cycle 9 step 1 (REDISPATCH — prior run cancelled mid-work by a session
> crash; nothing landed). Produced per the verbatim's own first instruction:
> *"figure out the gaps and later on write them somewehre and ask me after"*
> (docs/verbatim/2026-09-09-app-core-design.md:131). This file IS the "somewhere
> safe". Every inventory claim below was verified by opening the file (skeptical
> stance — the mission brief's inventory was treated as hypothesis, not truth).
> The user is asked AFTER this lands — Section 6 is the ask.

## 1. Executive summary

The user's 2026-09-09 "million-dollar discovery": every app is built from one
atomic unit — **declare data, declare constraints, and data+constraints produce
core obligations from which the rest of the app is generated**. Declaration →
indication → application are three layers (`docs/verbatim/2026-09-09-app-core-design.md:79,140`);
requests, validators and events "can be shape automaticaly" from the data core
(`:158`); it must be OO PHP/Laravel — *"yamel is wrong the core should be a kind
of objective orianted base on my philosphy"* (`:161`); and *"the condition of
done is all aspects of app uses the current core and generates up on it"* (`:131`).
It was never implemented: not extracted into the goals index until Cycle 9
(`docs/verbatim-goals.md:612-627`), no spec/plan exists for it, and today the
repo generates schema→models/DTOs/factories only — **zero** validator / request /
event auto-generation exists in `src/` (verified by grep, §3). This repo already
owns the single most important ingredient — a full TL data declaration mirror
(664 types / 1685 constructors / 799 methods, `src/Schema/Generated/schema-manifest.json`)
— so the philosophy's first implementable slice is an emitter pass that derives
validators from those declarations, plugged into the existing regenerator's
hardcoded pass list (`src/Schema/Generator/SchemaRegenerator.php:95-97`).

## 2. The philosophy as obligations

Quoted slices (verbatim file line refs):

- **Data + constraints = core obligations** — *"data plus constraints makes the
  core obligations and the app logic forms from core obligations ... we should be
  able to pass from the dexlaration laery to indication laeyr that now the core
  can indicate soemthing that the rest of app either can follow or the logic is
  wrong"* (`:79`).
- **Constraints carry meaning; declaration makes limits** — *"when we diclare we
  make limits ... data having creatin date and data as something that must reapet
  makes shecdules so what we lack is those aspects that therefore indicates the
  meaning of that data bind to it"* (`:64`). *"by declaring data and then
  declaring constraints we have the core of our app and the flow is just the
  composition of those"* (`:70`).
- **The if is only a flow shifter** — *"by applying constraints to data we are
  making decisions since those logical cpmparisions are only some comparisions
  if they dont shift the decision of the flow"* (`:73`).
- **Three layers + action** — *"the data and constraint is declaration and
  obligation is indication maybe some other words in english that ends with ation
  ... like observation"* (`:140`); *"action is the state of transfaring what we
  have to what truth it carry"* (`:149`).
- **Requests/validators/events auto-shaped** — *"the validation of those data
  comes from the very core of the indications of them so it automaticaly knows
  what this data should be and validates it base on it both at input and output
  therefor requests validator events all of them by following this clue can be
  shape automaticaly ... any time a bussines manager comes to me and ask me to
  change a logic the only thing i should do is to chagne the core data and the
  rest drives from it"* (`:158`).
- **OO, PHP, inside THIS app** — *"i have in mind the framework that has classes
  that lets us do it like wwe make some core and those core automaticlay
  generate the rest is that possible?"* (`:155`); *"yamel is wrong ... the only
  condition i can bellive you is you can make it inside this app unless you just
  playing with meanings"* (`:161`); *"the full implementations sohuld be in
  programing laguage in this case php laravel"* (`:140`).
- **Change-impact mapping** — *"if it changed we know exactly what section gets
  influanced by it only by following some logic exception"* (`:61`, from the
  opening 11:42:46 statement).
- **The discovery's storage question** — *"i think the thing we found is more
  related to the semantic gates in the same parent dir but i am not sure still
  aobut where to sotre it"* (`:82`).

## 3. What EXISTS in this repo vs the philosophy

| Philosophy demand | Status | Evidence |
|---|---|---|
| Declare DATA (shapes, types) | **EXISTS, partially aligned** | TL mirror: `src/Schema/schema/sources/{api,api_full,mtproto,mtproto_full}.tl` (4 files) → `TlScheme`/`TlType`/`TlConstructor`/`TlParam` (`src/Schema/Generator/SchemaRegenerator.php:237-265`; model classes `src/Schema/Generator/Model/*.php`). Manifest: 664 types / 1685 constructors / 799 methods (`src/Schema/Generated/schema-manifest.json`). DTOs ARE generated per constructor + per RPC method (2317 type DTOs + 799 method DTOs = 3116 files under `src/Schema/Generated/Data/`; `DtoGenerator` docblock `src/Schema/Generator/DtoGenerator.php:10-14`). ★ The one existing "generate from declaration" precedent — note "request Data classes for RPC methods" already exist. |
| Declare CONSTRAINTS (limiting aspects, meaning) | **MISSING** | No constraint vocabulary anywhere in `src/`: grep for obligation/DataDeclaration/Constraint classes → 0 (only incidental strings: FK/NOT NULL *violation* catches `src/Schema/Mirror/MirrorFactWriter.php:46-48`, an mtime comment `src/Core/Schema/SchemaLayer.php:54`). `TlParam` carries type only — no required/optional semantics beyond TL implicit shape, no peer/unique/time/repeat aspects. |
| data+constraints → core OBLIGATIONS → app logic | **MISSING** | No `Obligation` concept; app logic is hand-written closures + hardcoded rules (`src/Teleframe/Handler/HandlerRegistry.php:61-82`; `ValidatedUpdate::rules()` hardcoded `src/Teleframe/Handler/ValidatedUpdate.php:28-39`). |
| declaration→indication→application layers | **MISSING** | The three-layer model exists only in the verbatim (`:79,:140`) and in the sibling theory doc (see §7). No layer objects in code. |
| Validators auto-shaped from the core | **MISSING** | Validation substrate EXISTS but is hand-written + hardcoded: `StageValidator` wraps standalone `Illuminate\Validation\Factory` (`src/Teleframe/Stage/StageValidator.php:25-29`); `StageFormRequest` = abstract `rules()` + static `rulesFor/validateStageData/stageErrors` (`src/Teleframe/Stage/StageFormRequest.php:20-75`); `ValidatedUpdate` = FormRequest analog with literal guardrails (`src/Teleframe/Handler/ValidatedUpdate.php:28-79`). Zero `FormRequest`/`Validator` code under `src/Schema/` (grep). |
| Requests auto-shaped | **MISSING** | `StageFormRequest extends Illuminate\Foundation\Http\FormRequest` (`StageFormRequest.php:7`) is the seam, but no request class is ever generated from TL. |
| Events auto-shaped | **MISSING** | Event substrate exists: 3 hand-written Laravel events (`src/Laravel/Events/{TelegramUpdateReceived,TelegramResynced,TelegramGapDetected}.php`) + bus events (UpdateStored / AccountAdded / BotAdded per `AGENTS.md`). Zero event generation (grep 0). |
| "all aspects uses the current core and generates up on it" | **FAR** | Today generation = Models (12) + Data (3116) + Factories (12) only, from the 3 hardcoded passes (`SchemaRegenerator.php:95-97`), plus 24 curated ship migrations (`src/Laravel/Migrations/`, 24 files — produced by the Nf5 mirror pipeline, NOT this regenerator; see §5 note on the orphaned `MigrationGenerator`). 218 mirror models exist (`src/Teleframe/Mirror/Models/`, 218 files) but are unrelated to metamodel generation. |
| Change-impact mapping (what section gets influenced) | **MISSING** | `Manifest::build` + sha256 hash (`SchemaRegenerator.php:107-117`) covers the generated tree only; no declaration→consumer dependency index. |

Layer sanity: wire speaks **227** (`EncryptedConnection.php:38` `LAYER = 227`), schema catalog is **229** (`composer.json:94` `telegram-layer`); the Generated manifest reports layer 227 — the 227/229 intentional gap is real and untouched (see §7).

## 4. THE GAPS

**G1 — No constraint-declaration vocabulary (the core demand).**
Evidence: TL mirror declares shapes only; `TlParam` = name+type (`src/Schema/Generator/Model/TlParam.php`); grep "Constraint" → 0 metamodel hits. Why: constraints are the "limiting aspects" that carry meaning (`:64`); without them the DTOs are dead data. Concrete OO: `DataDeclaration` (wraps one `TlType`/`TlConstructor`), `Constraint` (sealed: `Required|Integer|StringType|Bytes|Peer|Unique|Time|Repeat` …), `ConstraintSet`; a `TlDeclarationConverter` that lifts `TlScheme` into declarations and a PHP-attribute/class vocabulary for hand-added constraints (never YAML). Effort M, risk M (must stay zero-regex in `src/Core`/`src/Teleframe`).

**G2 — No Obligation engine (indication layer).**
Evidence: `:79` defines the atom; nothing in `src/` models it. Why: obligations are what the app "either can follow or the logic is wrong". OO: `Obligation` (data + constraint-set + `satisfied(): bool` + `flow(): list<Obligation>`), composed as the verbatim's tree, not a flat list (`:76`). Effort M, risk M.

**G3 — No declaration→indication→application layer pipeline.**
Evidence: layers exist only as words in `:79,:140` and the sibling theory doc (§7). OO: `DeclarationRegistry` (parses TL mirror + curated config) → `ObligationEngine` (derives obligations) → `Application` derivation (validators/requests/events) behind one `Regenerate`-style orchestrator. Effort L-M for the plumbing, but it is the whole point.

**G4 — Validators exist but are hand-written, never derived.**
Evidence: `ValidatedUpdate::rules()` is a literal array (`ValidatedUpdate.php:28-39`); `StageFormRequest::rules()` is abstract + hand-implemented per class (`StageFormRequest.php:20-27`). The metadata to derive rules is already in the scheme (param types: int/long/string/bytes/vector/nested ctor). Why: this is the cheapest, highest-value proof of the philosophy and the only demand with a mechanical mapping today. OO: `ValidatorEmitter` (new generator pass, §5) emitting rule-map classes consumable by both `StageValidator` and `StageFormRequest::rulesFor`. Effort S-M, risk L.

**G5 — Requests are not generated.**
Evidence: FormRequest seam exists (`StageFormRequest`) but only the stage machine author hand-writes requests; the DtoGenerator already emits "request Data classes for RPC methods" (`DtoGenerator.php:14`) — the shape half exists, the validation half does not. OO: `RequestEmitter` → generated `*Request` classes extending `StageFormRequest` with `rules()` derived from the method DTO. Effort M, risk M (touches the same 799 method shapes).

**G6 — Events are not generated and have no declared trigger point.**
Evidence: 3 hand-written events (`src/Laravel/Events/`) + bus events; nothing declares "this obligation satisfied ⇒ this event". OO: `EventEmitter` + a declarative `EventBinding` (obligation → event class + payload shape). Effort M, risk M — placement of firing (intake vs dispatch vs bus) is a user decision (§6 Q3).

**G7 — Constraints never reach the persistence truth layer.**
Evidence: DB constraints exist only as migrated DDL; `MirrorFactWriter` merely *catches* FK/NOT-NULL violations as ingest clues (`MirrorFactWriter.php:46-48`). The 24 curated migrations are hand-dialed. Why: "declare once, generate migration" is the verbatim's own example (`:61` "if you know you need to store user you can make migration"). Risk: **must not** disturb the curated ship dialect / W-04 purge allow-list (`SchemaRegenerator.php:146-153`). Effort M, risk H — defer beyond first slice.

**G8 — No change-impact map.**
Evidence: manifest hash covers the tree (`SchemaRegenerator.php:107-117`); no declaration→consumer index. Why: verbatim `:61` demands "we know exactly what section gets influanced". OO: `DependencyIndex` (declaration → [models, DTOs, validators, requests, events, migrations]) written into the manifest. Effort S (uses existing ksort determinism), risk L.

**G9 — Placement of the metamodel itself is undecided.**
Evidence: `:82` wavers ("more related to the semantic gates … not sure where to store it") vs `:161` ("make it inside this app"). The sibling is a Python project (§7). This is a user decision (§6 Q5) — the spec assumes in-repo, `MeRezaRezaei\Teleframe\DataCore`.

## 5. The first implementable slice

**Smallest vertical that proves the philosophy:** derive validators from the
existing TL mirror declarations, emit them through the regenerator, verify by
regen-idempotence + `composer verify`.

- **Declarations that already exist:** the 4 `.tl` sources + `curated-methods.json`
  (two lists: mtproto method names, bot-http names — `src/Schema/config/curated-methods.json`)
  → merged `TlScheme` (664/1685/799 per manifest). Param types are the constraint seed.
- **Natural hook:** `SchemaRegenerator::regenerate()` hardcodes exactly three
  generator passes at `SchemaRegenerator.php:95-97`. Add a fourth,
  `ValidatorEmitter`, to that list; add `Validators` to the wipe list
  (`SchemaRegenerator.php:291`); write under `src/Schema/Generated/Validators/`
  via the existing `writeAll` + `CodeWriter::BANNER` (`CodeWriter.php:10`).
- **What gets generated (validators first):** per RPC method (matching the 799
  method DTOs — request-type validation) and per Update-relevant constructor: a
  rule-map class (param type → Laravel rule: `int|long → ['required','integer']`,
  `string → ['required','string']`, `bytes → ['required','string']`,
  `flags.X → ['sometimes', …]`, `Vector<T> → ['required','array']`, nested ctor →
  `['required','array']`) consumable by `StageValidator::data()` and
  `StageFormRequest::rulesFor()` — both already static-callable with a class name
  (`StageFormRequest.php:30-59`), so no app container is needed to test.
- **Requests/events where the data core dictates:** the same method shapes give
  `RequestEmitter` (extend `StageFormRequest`) for free; events wait for the
  obligation engine (G2/G6) — explicitly out of the first slice.
- **Idempotence gate:** emitters must ksort (existing pattern, `DtoGenerator.php:48-55`)
  and the pipeline wipes+rewrites the whole tree, so run1==run2 holds by
  construction; the ctor-drift gate (`SchemaRegenerator.php:267-287`) is unaffected.
- **Verification:** `php bin/regenerate` run twice → byte-identical +
  manifest hash unchanged; `composer verify` exit 0; `php bin/standalone-smoke.php`
  exit 0 (the generated rule classes must be plain-PHP-constructible).

## 6. Open questions FOR THE USER (the "ask me after" gate)

1. **First-slice scope:** validators only (recommended), or validators +
   `*Request` FormRequests + the `Obligation` skeleton in one go?
2. **Constraint vocabulary source:** extend the `.tl` parser with a constraint
   dialect (code, not YAML), or hand-added PHP attributes/classes layered on the
   parsed declarations?
3. **Where should obligations/events fire:** at intake (`UpdateStored`), at
   handler dispatch (existing `UpdateDispatcher`/`Pipeline`), or as new Laravel
   events from the bus?
4. **Curated vs wholesale:** replace the hand-written `ValidatedUpdate`/
   `StageFormRequest` rules with generated ones (breaking change to the handler
   surface), or ship generated artifacts alongside (additive, recommended)?
5. **Semantic-gate relationship:** mirror the sibling's vocabulary
   (data+constraint→obligation, `docs/25_core_obligations_theory.md`) verbatim,
   or keep an independent PHP word set? Share code between the Python repo and
   this PHP one, or keep them apart (this spec assumes apart)?
6. **Namespace:** `MeRezaRezaei\Teleframe\DataCore` (recommended, parallel to
   the other consumer modules) vs inside `Schema\` vs a future standalone
   package?
7. **Migration coupling:** should constraint declarations eventually drive
   migration DDL (verbatim `:61` example) even though that risks the curated
   24-migration ship dialect? (Default: no in first slice.)
8. **Impact map (G8):** include the declaration→artifact dependency index in the
   first slice's manifest, or defer?
9. **Uprate vs RPC validation first:** validate the 799 RPC method shapes, or
   the update constructor surface (the uprate/ValidatedUpdate leg)?
10. **227/229 stance:** generated validators will follow the 229 schema catalog —
    confirm that is acceptable (the 227 wire is untouched by definition).

## 7. RISKS + non-goals

- **Never "fix" the Layer-227-wire vs Layer-229-schema gap** (`AGENTS.md`; `EncryptedConnection.php:38` vs `composer.json:94`). The data core derives from the 229 catalog; the wire stays 227.
- **Never break regen idempotence.** New passes join the deterministic sorted + wipe+rewrite pipeline (`SchemaRegenerator.php:99-102`, `DtoGenerator.php:48-55`); no pass may rewrite another pass's bytes; the manifest hash + ctor-drift gate (`:107-117`, `:267-287`) stay authoritative.
- **Never hand-edit generated files** (`CodeWriter::BANNER`); the W-04 purge guard + `APP_OWNED_MIGRATIONS` allow-list (`SchemaRegenerator.php:146-159`) are sacred.
- **Session strings remain credentials** — the metamodel must never touch or emit session material; `ReadOnlyVaultDispatch`/vault scope rules are outside its boundary.
- **Zero-regex hard rule** — emitters and generated code must not use `preg_*` in `src/Core`/`src/Teleframe` (phpstan `disallowedFunctionCalls`); `src/Schema/*` is allowed but avoid it anyway (rule-map = array/string ops).
- **The orphaned `MigrationGenerator`** (`src/Schema/Generator/MigrationGenerator.php:19`, zero references in src/bin/config; `regenerate()` currently ships `[]` migrations at `SchemaRegenerator.php:121`) must NOT be silently wired in — its output could collide with the Nf5-curated 24-migration ship set. Defer G7.
- **Not YAML, not a philosophy doc, not a Python port.** The sibling `/home/me/Documents/projects/semantic-gate` is a **Python** layered-grammar engine (README: "every construct derives absolute meaning from lower layers, proved by truth matrices", 17 constraint slots, layers 0-2 Boolean-derived; `docs/25_core_obligations_theory.md` carries exactly this discovery — *"The Core Obligations Theory: Data + Constraints = App Logic", `DATA + CONSTRAINT → OBLIGATION`*). The user's own words bind us: "make it inside this app" (`:161`), "php laravel" (`:140`). Relationship: **mirror the vocabulary, implement OO PHP here**; sharing code crosses language boundaries for zero benefit.
- **Non-goals for the first slice:** deriving handlers/controllers/views; event + obligation generation (G2/G6); migration DDL coupling (G7); replacing the hand-written Stage/ValidatedUpdate surface.
- **No duplication of `2026-09-07-framework-layers-gap-analysis.md`** — that spec covers the route/identity/keyboard/stage/bot-map layer axis (Phase 5, Q1-Q20 decided); the data-core is the orthogonal meta-layer above them. When the data core ships, generate validators *into* the existing `StageFormRequest`/`ValidatedUpdate` seams it already invented.