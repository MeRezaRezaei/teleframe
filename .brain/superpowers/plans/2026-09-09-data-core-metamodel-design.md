# Plan — Data-Core Metamodel: declarations → obligations → indications (OO, PHP/Laravel)

> **Date:** 2026-09-24 · **Status:** DESIGN (cycle-9 mission step 2, redispatch — prior run crashed before this file landed)
> **Provenance:** verbatim `docs/verbatim/2026-09-09-app-core-design.md` entries 11:42–16:16 (esp. *"data plus constraints makes the core obligations"*, *"pass from the declaration layer to indication layer"*, *"requests validator events all of them ... can be shape automaticaly"*, *"yamel is wrong the core should be a kind of objective orianted"*, *"the full implementations should be in programming language in this case php laravel"*, *"the condition of done is all aspects of app uses the current core and generates up on it"*); mission contract `docs/verbatim-goals.md` Cycle 9.
> **Parallel spec:** `docs/superpowers/specs/2026-09-09-data-core-gap-analysis.md` (gap writer, separate agent). It did NOT exist while this plan was written; this plan derives directly from the verbatim + the shipped substrate and treats the spec as input if it lands — never as a dependency.
> **Verbatim interaction gate:** the 13:20:30 slice orders "figure out the gaps, write them somewhere safe, and ask me after" — this design doc IS the safe stored artifact; implementation starts only after the user's decision (Cycle-9 mission step 4).

## 0. The problem, restated in this repo's terms

Today the schema pipeline generates `Models/`, `Data/`, `Factories/` (3 hardcoded passes in `src/Schema/Generator/SchemaRegenerator::regenerate()`) from the committed `.tl` mirrors — but validation, requests, and events are hand-written per feature (`Stage/StageFormRequest`, controllers, `Ingest/Events/UpdateStored`). The philosophy under design: **declare data + constraints ⇒ the core obligations ⇒ app logic forms from obligations ⇒ the declaration layer passes to an indication layer** (validators/requests/events) that the rest of the app follows. The done-condition: *every aspect of the app uses the current core and generates upon it.*

## 1. The OO metamodel (not YAML — typed PHP classes)

Namespace note (verified against `composer.json` PSR-4): `MeRezaRezaei\Teleframe\Core\` → `src/Core/` is the **MTProto wire engine** and is taken. The data core lives at **`MeRezaRezaei\Teleframe\DataCore\` → `src/Teleframe/DataCore/`** (explicit, never merged into the wire engine — the 227-wire / 229-schema separation is intentional and untouched).

```
Declaration layer          Obligation layer          Indication layer
DataDeclaration ──┐        Obligation (abstract)     Indication (abstract)
  + Field[]       ├─derive─▶  ValidationObligation ──▶ ValidatorIndication  ──▶ ValidatorGenerator
  + Constraint[]  │         PersistenceObligation ──▶ (MigrationGenerator's  data source)
  (TL mirror +    │         EventObligation       ──▶ EventIndication      ──▶ EventGenerator
   business core) │         RequestObligation     ──▶ RequestIndication    ──▶ RequestGenerator
DeclarationRegistry (name ⇒ DataDeclaration; the knowledge-graph the verbatim asks for)
```

```php
<?php
declare(strict_types=1);
namespace MeRezaRezaei\Teleframe\DataCore\Declaration;

/** Immutable field meta: one column / one wire param / one form key. */
final class Field
{
    /**
     * @param list<Constraint> $constraints
     * @param list<string> $sourceEdges  knowledge-graph edge list, e.g. ['tl:Message.date', 'business:routing']
     */
    public function __construct(
        public readonly string $name,        // 'peer_id' (column / wire / form key verbatim)
        public readonly string $phpType,     // 'int'|'string'|'bool'|'float'|'array'|FQCN of a type DTO
        public readonly array $constraints = [],
        public readonly bool $required = true,
        public readonly array $sourceEdges = [],
    ) {}
}

/** A declared data shape: `name` + `fields` + `entityConstraints`. Concrete, not abstract. */
final class DataDeclaration
{
    /** @param array<string, Field> $fields @param list<Constraint> $entityConstraints */
    public function __construct(
        public readonly string $name,                    // 'User', 'Message', 'UpdateRoutingRule'
        public readonly string $source,                  // 'tl-mirror:User' | 'core:UpdateRoutingRule'
        public readonly string $description,             // the human intent — drives obligation rationale
        public readonly array $fields,
        public readonly array $entityConstraints = [],   // Unique(...), Relation(...) over the record
    ) {}

    public function field(string $name): ?Field
    {
        return $this->fields[$name] ?? null;
    }
}
```

```php
<?php
declare(strict_types=1);
namespace MeRezaRezaei\Teleframe\DataCore\Declaration\Constraint;

/**
 * A constraint is a LIMIT on data that carries the logic itself (verbatim
 * 12:02): a field that is `Enum(['act_on','store_only'])` IS a decision the
 * app must enforce. Derived obligations and generated artifacts are the
 * downstream shapes of the same limit.
 */
abstract class Constraint
{
    abstract public function name(): string;        // 'Required', 'Enum', ...
    /** Human rationale — the "logic exception" trace when the core changes. */
    abstract public function description(): string;
    /** Illuminate validation rules for this limit (single field). */
    public function laravelRules(): array { return []; }
    /** Pure value check (no Laravel) — the standalone-smoke path. */
    public function check(mixed $value): bool { return true; }
}

final class Required extends Constraint
{
    public function name(): string { return 'Required'; }
    public function description(): string { return 'a missing value is a flow shifter: the intake must refuse'; }
    public function laravelRules(): array { return ['required']; }
    public function check(mixed $value): bool { return $value !== null && $value !== ''; }
}

final class Integer extends Constraint
{
    public function __construct(private readonly ?int $min = null, private readonly ?int $max = null) {}
    public function name(): string { return 'Integer'; }
    public function description(): string { return 'peer and telegram ids are 64-bit integers; math limits the meaning'; }
    public function laravelRules(): array
    {
        $r = ['integer'];
        if ($this->min !== null || $this->max !== null) {
            $r[] = 'between:'.($this->min ?? 0).','.($this->max ?? PHP_INT_MAX);
        }
        return $r;
    }
    public function check(mixed $value): bool
    {
        return is_int($value)
            && ($this->min === null || $value >= $this->min)
            && ($this->max === null || $value <= $this->max);
    }
}

final class Enum extends Constraint
{
    /** @param list<string|int> $allowed */
    public function __construct(public readonly array $allowed) {}
    public function name(): string { return 'Enum'; }
    public function description(): string { return 'the field may only be one of the declared words — the \'and\' algebra of the verbatim'; }
    public function laravelRules(): array { return ['in:'.implode(',', array_map('strval', $this->allowed))]; }
    public function check(mixed $value): bool { return in_array($value, $this->allowed, true); }
}

final class StringValue extends Constraint /* min/max length -> 'min:','max:' */
final class DefaultValue extends Constraint /* carries mixed $value -> 'sometimes' semantics */
final class Range extends Constraint  /* numeric band -> 'between:' — decision shaped as a limit */
final class Indexed extends Constraint { public function __construct(public readonly bool $unique = true) {} }
final class Relation extends Constraint
{
    /** target declaration name + the local key; the knowledge-graph edge. */
    public function __construct(public readonly string $target, public readonly string $localKey) {}
}
```

The **three concrete constraint forms** cover the verbatim's gap list verbatim: *types* (`Integer`, `StringValue`, `Relation`), *ranges/enums/requiredness* (`Range`, `Enum`, `Required`), *time/schedule aspects* (`DefaultValue` + a future `Scheduled` — declared as a limit, so a recurring field becomes a schedule obligation, per 12:12:54).

## 2. Declaration sources + the worked example

| Existing artifact | Maps onto | Via |
|---|---|---|
| `src/Schema/schema/sources/*.tl` (mirror declarations, `ctor#id param:type ... = ResultType`) | `DataDeclaration` per TL type | `TlMirrorDeclarationFactory` |
| 2317 type DTOs + 799 method DTOs (`Generated/Data/`) | the *current* generation of the same declarations | `DtoGenerator` (unchanged) |
| 12 `Tl*` models + factories (`Generated/Models|Factories`) | persistence shapes of the same declarations | `ModelGenerator`/`FactoryGenerator` (unchanged) |
| `src/Schema/config/curated-methods.json` (mtproto + bot-http lists) | the request/validation *surface* the new emitters dial on | `Request/ValidatorGenerator` |
| Hand-written business concepts (`UpdateRoutingRule`, `TfAccount`, …) | core `DataDeclaration`s in `src/Teleframe/DataCore/Declarations/` | plain PHP classes |

**Worked example — `UpdateRoutingRule`** (shipped truth: `tg_update_routing`, `Laravel/Models/UpdateRoutingRule`, modes `act_on`/`store_only`, unique `(account_id, peer_type, peer_id)`, `DEFAULT_PEER_TYPE 0` / `DEFAULT_PEER_ID 0`, observer → Redis + `RoutingSettingsChanged` — the shipped behavior already *is* the event obligation):

```php
<?php
declare(strict_types=1);
namespace MeRezaRezaei\Teleframe\DataCore\Declarations;

use MeRezaRezaei\Teleframe\DataCore\Declaration\DataDeclaration;
use MeRezaRezaei\Teleframe\DataCore\Declaration\Field;
use MeRezaRezaei\Teleframe\DataCore\Declaration\Constraint\{DefaultValue, Enum, Integer, Required, Unique};

final class RoutingRuleDeclaration
{
    public static function define(): DataDeclaration
    {
        return new DataDeclaration(
            name: 'UpdateRoutingRule',
            source: 'core:UpdateRoutingRule',
            description: 'classifies one (account, peer) triple as act_on or store_only — loop prevention (vision spec, two-layer separation)',
            fields: [
                'account_id' => new Field('account_id', 'int', [new Required(), new Integer()]),
                'peer_type'  => new Field('peer_type',  'int', [new Required(), new Integer(0, 255)]),
                'peer_id'    => new Field('peer_id',    'int', [new Required(), new Integer()]),
                'mode'       => new Field('mode',       'string', [new Required(), new Enum(['act_on', 'store_only'])]),
                'priority'   => new Field('priority',   'int', [new DefaultValue(0), new Integer(0, 255)]),
            ],
            entityConstraints: [
                new Unique(['account_id', 'peer_type', 'peer_id']),  // -> the migration's unique index AND the upsert semantics
            ],
        );
    }
}
```

Derivation (pure, table-driven — `ObligationFactory`, no I/O):

```php
<?php
declare(strict_types=1);
namespace MeRezaRezaei\Teleframe\DataCore\Obligation;

use MeRezaRezaei\Teleframe\DataCore\Declaration\DataDeclaration;
use MeRezaRezaei\Teleframe\DataCore\Declaration\Constraint\{Enum, Integer, Required, Unique, Relation};

abstract class Obligation
{
    public function __construct(
        public readonly string $kind,          // 'validate' | 'persist' | 'notify' | 'request'
        public readonly string $declaration,   // declaration name — the knowledge-graph edge
        public readonly string $rationale,     // the verbatim's "logic exception" trace to the constraint(s)
    ) {}
}

final class ValidationObligation extends Obligation {}
final class PersistenceObligation extends Obligation {} // derives migration/index shape (Unique, Indexed)
final class EventObligation extends Obligation {}       // changes must notify subscribers (observer pattern)
final class RequestObligation extends Obligation {}     // intake surface exists; validators + FormRequests shape it

final class ObligationFactory
{
    /** @return list<Obligation> — the core of the app, derived, deterministic. */
    public function for(DataDeclaration $d): array
    {
        $out = [];
        $limited = array_filter($d->fields, static fn ($f) => $f->constraints !== []);
        if ($limited !== []) {
            $out[] = new ValidationObligation('validate', $d->name,
                'fields '.implode(', ', array_keys($limited)).' carry limits; a value outside them is a flow shifter and must refuse');
        }
        if ($d->entityConstraints !== []) {
            $out[] = new PersistenceObligation('persist', $d->name,
                'entity limits (Unique/Relation) force index/constraint shapes on the stored truth');
        }
        if ($this->observable($d)) {   // declared => change notification is an obligation, not an app choice
            $out[] = new EventObligation('notify', $d->name,
                'the runtime reacts to this data in real time (daemon re-read, feed push); silence would keep stale truth');
        }
        if ($this->intake($d)) {       // declared entry surface or RPC method
            $out[] = new RequestObligation('request', $d->name,
                'data arrives from a leg (web form or telegram update); one rules() serves both');
        }
        return $out;
    }
}
```

For `UpdateRoutingRule` this derives **all four** obligations (validate ⇒ the rules map in §4; persist ⇒ the shipped `tg_update_routing` schema; notify ⇒ `RoutingSettingsChanged`-shaped event; request ⇒ one FormRequest for web + stage legs). Nothing new is invented — the declaration now *owns* the shapes that hand-written code already produces.

## 3. Regenerator extension: 3 hardcoded passes → N passes

`SchemaRegenerator::regenerate()` (verified, `src/Schema/Generator/SchemaRegenerator.php:95-102`) today:

```php
$modelFiles   = (new ModelGenerator)->generate($combined);
$dtoFiles     = (new DtoGenerator)->generate($combined);
$factoryFiles = (new FactoryGenerator)->generate($combined);
$this->wipe($outputDir);
$this->writeAll($outputDir.'/src/Schema/Generated/Models', $modelFiles);
$this->writeAll($outputDir.'/src/Schema/Generated/Data', $dtoFiles);
$this->writeAll($outputDir.'/src/Schema/Generated/Factories', $factoryFiles);
```

Becomes a pass pipeline (the extension hook is exactly this list):

```php
/** @var list<array{0:class-string,1:string}> pass class => target dir */
$passes = [
    [ModelGenerator::class,    'Models'],
    [DtoGenerator::class,      'Data'],
    [FactoryGenerator::class,  'Factories'],
    [ValidatorGenerator::class,'Validators'],   // NEW — reads DeclarationRegistry + curated dial
    [RequestGenerator::class,  'Requests'],     // NEW — one per RequestObligation
    [EventGenerator::class,    'Events'],       // NEW — plain DTOs per EventObligation
];
$buckets = [];
foreach ($passes as [$class, $dir]) {
    $buckets[$dir] = (new $class($this->declarations($combined)))->generate($combined);
}
$this->wipe($outputDir);                       // wipe() dirs list grows: migrations, Models, Data,
foreach ($buckets as $dir => $files) {         // Factories, Validators, Requests, Events
    $this->writeAll($outputDir.'/src/Schema/Generated/'.$dir, $files);
}
```

Where the new passes read their declarations from: `declarations(TlScheme)` builds one `DeclarationRegistry` = `TlMirrorDeclarationFactory::fromScheme($combined)` (one `DataDeclaration` per shipped TL type: int/long→`Integer`, string/bytes→`StringValue`, `flags.N?`→optional, `Vector<X>`→`array`, ref→`Relation`, name via `Naming::column`) **merged with** hand-written business declarations (auto-discovered `src/Teleframe/DataCore/Declarations/*Declaration::define()`). Emission is dialed by `config/teleframe.php` → `teleframe.data_core.emit` (default: business declarations always; TL-mirror validators for the `curated-methods.json` surface only — never 2300+ validators by default).

**Idempotence stays green** (rules verified against `Manifest::build/hash` + `RegenerationGoldenTest`):
- Every pass returns `array<string,string>` relative-path ⇒ content, `ksort($files)` before return (existing pattern in all 3 generators);
- `wipe()` removes the added dirs before rewrite (no stale files can survive into run-2);
- `Manifest::build()` gains `counts['validators']/['requests']/['events']`; `hash()` already `ksort`s the top level and every nested array via `array_walk_recursive`, so new keys are order-independent and the sha256 stays deterministic;
- The committed manifest pin (`RegenerationGoldenTest::COMMITTED_MANIFEST_SHA256`) **moves once per wave that adds artifacts** — re-pinning is a deliberate commit step (run with `--force` the first time; ctor-count drift gate untouched because `.tl` sources don't change);

**Gate commands (per wave):** `php -l` over every new + generated file; `php bin/regenerate --out=/tmp/a && php bin/regenerate --out=/tmp/b && diff -r /tmp/a/src/Schema/Generated /tmp/b/src/Schema/Generated` (byte-equal trees); `vendor/bin/phpunit tests/Schema` (golden + new DataCore regen test); `composer verify`; `php bin/standalone-smoke.php` (plain-PHP constructibility of the new metamodel classes — no Laravel container).

## 4. Generated artifact shapes (the heart — concrete skeletons)

Generated Validator — **wraps** `StageValidator` (it is `final`; verified):

```php
<?php
// GENERATED — do not edit; run artisan teleframe:regenerate
declare(strict_types=1);
namespace MeRezaRezaei\Teleframe\Schema\Generated\Validators;

use MeRezaRezaei\Teleframe\Stage\StageValidator;

/** Validator for UpdateRoutingRule (derived from core:UpdateRoutingRule by ValidatorGenerator). */
final class UpdateRoutingRuleValidator
{
    /** @return array<string, list<mixed>> — one source, every leg. */
    public static function rules(): array
    {
        return [
            'account_id' => ['required', 'integer'],
            'peer_type'  => ['required', 'integer', 'between:0,255'],
            'peer_id'    => ['required', 'integer'],
            'mode'       => ['required', 'in:act_on,store_only'],
            'priority'   => ['integer', 'between:0,255'],
        ];
    }

    /** @param array<string, mixed> $data @return array<string, mixed> */
    public static function validate(array $data): array
    {
        return (new StageValidator())->data($data, self::rules());
    }
}
```

Generated Request — extends `StageFormRequest`, web + stage share the one `rules()` (`StageFormRequest::validateStageData/stageErrors` use it standalone):

```php
<?php
// GENERATED — do not edit; run artisan teleframe:regenerate
declare(strict_types=1);
namespace MeRezaRezaei\Teleframe\Schema\Generated\Requests;

use MeRezaRezaei\Teleframe\Schema\Generated\Validators\UpdateRoutingRuleValidator;
use MeRezaRezaei\Teleframe\Stage\StageFormRequest;

/** Request for UpdateRoutingRule — web leg and stage leg validate identically. */
final class UpdateRoutingRuleRequest extends StageFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return UpdateRoutingRuleValidator::rules();
    }
}
```

Generated Event — plain DTO in the `UpdateStored` shape (readonly promoted props, zero framework traits; dispatchable through any `Illuminate\Contracts\Events\Dispatcher`):

```php
<?php
// GENERATED — do not edit; run artisan teleframe:regenerate
declare(strict_types=1);
namespace MeRezaRezaei\Teleframe\Schema\Generated\Events;

/** Fired when an UpdateRoutingRule row is written/deleted (EventObligation of core:UpdateRoutingRule). */
final class RoutingRuleChanged
{
    public function __construct(
        public readonly int $accountId,
        public readonly int $peerType,
        public readonly int $peerId,
        public readonly string $mode,
        public readonly string $operation,   // 'upsert' | 'delete'
    ) {}
}
```

Emission contract shared by the three generators: for each declaration, `ObligationFactory::for()` ⇒ keep the obligations whose kind maps to the generator; render via `CodeWriter::phpFile` (BANNER → `declare(strict_types=1)` → namespace → body), `ksort` the file map, return. Determinism is inherited from the existing passes.

## 5. First implementable slice (vertical) — one wave

**Declarations:** `RoutingRuleDeclaration` (above) + `TlMirrorDeclarationFactory` reading the committed `.tl` scheme (dial default: curated-method surface only, e.g. `messages.sendMessage`).
**New code:** `src/Teleframe/DataCore/` (Constraint hierarchy ≈ 8 small classes, `Field`, `DataDeclaration`, `DeclarationRegistry`, `Obligation` ×4 + `ObligationFactory`, `Indication` ×3 + `IndicationFactory`) + 3 emitters in `src/Schema/Generator/` + `SchemaRegenerator` pass-list rewrite + wipe-list + manifest counts.
**Generated:** `src/Schema/Generated/Validators/` (business + curated-method rules), `Requests/`, `Events/` — each file `@generated`-bannered; counts land in the manifest; ship via the existing full-`Generated/` autoload (PSR-4 `MeRezaRezaei\Teleframe\Schema\`), migrations ship-dial untouched (`APP_OWNED_MIGRATIONS` + banner purge rules unchanged).
**Tests:** `tests/DataCore/ConstraintTest.php`, `DeclarationRegistryTest.php`, `ObligationFactoryTest.php` (pure-derivation table); `tests/Schema/DataCoreReGenerationTest.php` (two temp runs byte-identical incl. the 3 new dirs); `RegenerationGoldenTest` extended with bands + re-pin.
**Acceptance (exact):**
```
php -l src/Teleframe/DataCore/*.php src/Schema/Generator/{ValidatorGenerator,RequestGenerator,EventGenerator}.php src/Schema/Generated/Validators src/Schema/Generated/Requests src/Schema/Generated/Events
php bin/regenerate --out=/tmp/dc-a && php bin/regenerate --out=/tmp/dc-b
diff -r /tmp/dc-a/src/Schema/Generated /tmp/dc-b/src/Schema/Generated && echo IDEMPOTENT
vendor/bin/phpunit tests/Schema tests/DataCore
composer verify        # phpunit + phpstan L5
php bin/standalone-smoke.php
```

## 6. Rollout plan → the done-condition

- **Wave 1 (this slice):** metamodel + 3 emitters + routing-rule proof; gates above.
- **Wave 2:** full curated-method surface — generated Validator + Request per `curated-methods.json` entry (both legs: web FormRequests and the Stage leg / uprate routing); `Stage`/`Handler` tests re-pointed at generated classes; hand-written `rules()` removed from those surfaces.
- **Wave 3:** `EventGenerator` for all stored mirror shapes (`Tf*` + `UpdateRoutingRule`) — bus listeners and `UpdateStoredCentrifugoListener`-style consumers receive generated events; `UpdateStored` itself becomes a declared (not hand-written) shape.
- **Wave 4 (done-condition met):** *every intake surface* (web form, stage leg, uprate) validates through generated `rules()`; *every change notification* is a generated event DTO; *every stored shape's* migration is derivable from its declaration via `PersistenceObligation`; the `DeclarationRegistry` is the single knowledge graph an operator edits — a constraint change ⇒ `php artisan teleframe:regenerate` ⇒ idempotent regen + `composer verify` prove exactly which sections were influenced (the manifest diff is that proof). "All aspects of app uses the current core and generates upon it" = zero hand-written `rules()`, zero hand-written event DTOs, zero schema drift outside the declarations.

## 7. Open design decisions + risks

- **Manifest pin moves on first regen** (golden test re-pin) — deliberate commit per wave; risk of forgetting is covered by the golden test failing loudly, and `--force` exists for the intended first run.
- **Hand-edit temptation:** new dirs live under `Generated/` with the BANNER; `RegenerationGoldenTest::test_committed_artifact_files_within_bands_and_marked_generated` extends to the new dirs (asserts BANNER on every file).
- **Layer-227 wire vs 229-schema gap: never touched.** Declarations read the same committed sources the current pipeline reads; the wire layer (`src/Core/MTProto`) is out of scope by construction.
- **Namespace collision:** `MeRezaRezaei\Teleframe\Core` is the wire engine — `DataCore` namespace chosen and recorded (§1); never merged.
- **`StageValidator` is `final`** → generated validators wrap it (static rule holder + delegate), proven shape in §4.
- **Scale:** 2317 type DTOs would mean 2317 validators — the curated dial defaults narrow; a `--all` flag stays a later decision.
- **Session strings are credentials:** generated events carry ids only, never session strings; the declaration fields are the only data a generator may reference.
- **Runtime cost zero:** obligations/indications are compile-time derivations; the only runtime object is the `DeclarationRegistry` (a lightweight map).