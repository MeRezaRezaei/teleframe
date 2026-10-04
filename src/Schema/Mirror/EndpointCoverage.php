<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Schema\Mirror;

use LogicException;
use MeRezaRezaei\Teleframe\Schema\Generator\Model\TlScheme;

/**
 * The endpoint inventory: every `update*` constructor the layer-227 scheme
 * declares, classified by what the mirror will actually do with it.
 *
 * ## WHY THIS IS A CLASS AND NOT A DOCUMENT
 *
 * A hand-written list of endpoints is a second copy of the scheme, and the
 * scheme changes every time the schema pipeline runs. `bin/generate-relation-graph.php`
 * exists for the same reason about foreign keys, and its docblock names the
 * failure precisely: a text search cannot see constraints that reach the
 * schema through shared Blueprint helpers, and it cannot see primary keys.
 * The same blindness applies to endpoints — a `grep update` finds constructor
 * names in comments, in migration docblocks, and in test fixtures, and cannot
 * tell which of them the catalog actually claims.
 *
 * So the classification is DERIVED, from the parsed scheme and the loaded
 * catalog, and the document is generated from the class. The gate reads the
 * class; the document is for humans.
 *
 * ## THE FOUR KINDS, AND WHY `unmodelled` IS A FIRST-CLASS ANSWER
 *
 * `unmodelled` is not a failure state to be minimised. It is the honest label
 * for "this endpoint reaches tf_updates and nothing deeper", and this package's
 * purpose — storing the full history so an agent can act on it — makes the
 * population of unmodelled endpoints the project's actual backlog. Labelling
 * them is what turns that backlog from invisible into assignable.
 *
 * What is NOT acceptable is an endpoint with no label at all, which is the state
 * measured at `6ff6f1c7`: 178 declared, 9 named in the catalog.
 *
 * ## MEASURED DIVERGENCES FROM THE PLAN THIS FILE IMPLEMENTS
 *
 * The plan's sketch named two APIs that do not exist. Both were measured, both
 * are corrected here rather than worked around:
 *
 * 1. **`TlScheme::constructors()` DOES NOT EXIST.** `TlScheme` lives in
 *    `...\Schema\Generator\Model\`, not `...\Schema\Generator\`, and exposes
 *    `types()`, `methods()` and `counts()` only — `counts()` itself sums
 *    `constructors()` over every type, so the flat map has to be walked out of
 *    `types()`. `TlType::constructors()` IS keyed by constructor name, so the
 *    per-type walk yields exactly the flat ctor map the plan assumed.
 *
 * 2. **`MirrorCatalog::nestedSources()` RETURNS `list<MirrorNestedSource>`, NOT
 *    `parentCtor => sources`.** The plan iterated it as an associative map and
 *    read `$source['tl']`, which on an object yields its property array and
 *    would silently produce garbage. The real nested source carries `tfName`,
 *    `parentTlType`, `field`, the resolved `TlParam`, and `parentCtors()` — and
 *    crucially it names the tf TABLE and the PARENT constructor, never the
 *    carried object's constructor. The carried ctors are therefore DERIVED here
 *    from the source's resolved param type: the constructors of
 *    `$source->param->baseType()` in the scheme are the objects that field can
 *    carry.
 *
 * **Measured consequence, 2026-10-04, this tree:**
 * `root-fact = 0` and `nested-source = 0`, and `unmodelled = 175` (the whole
 * parsed universe). Both zeros are real, not stubs:
 *
 * - `root-fact = 0` because NO catalog entry declares ANY `update*` constructor
 *   in its `ctors` list. The "9 named in mirror-catalog.json" figure is real but
 *   is a different fact: those 9 (`updateChannelParticipant`,
 *   `updateDialogFilter`, `updateEncryption`, `updateNewQuickReply`,
 *   `updatePeerWallpaper`, `updatePhoneCall`, `updateQuickReplies`,
 *   `updateStory`, `updateTheme`) are the PARENT constructors of catalog
 *   nested-source declarations on the `Update` type — not tables' own row types.
 * - `nested-source = 0` because no declared nested source carries an object
 *   whose constructors are `update*`. Every one of the 32 declared nested
 *   sources carries a plain object type (`ChannelParticipant`, `BotInfo`,
 *   `MessageMedia`, …).
 *
 * A further measured population, recorded because it is a real Phase 3 input and
 * NOT a fifth kind: 8 constructors (`updates`, `updatesCombined`,
 * `updatesTooLong`, `updateShort`, `updateShortMessage`, `updateShortChatMessage`,
 * `updateShortSentMessage`, `updates.state`) are reachable ONLY as a nested
 * field of a non-update constructor — `payments.paymentResult.updates`,
 * `messages.invitedUsers.updates`, `messages.peerDialogs.state` — and the
 * catalog declares NO nested source for any of them. Under the kind definitions
 * they are correctly `unmodelled`: the CATALOG does not model them. This class
 * does not widen a kind to make them look covered.
 */
final class EndpointCoverage
{
    /** Closed set. A constructor with no kind is a bug in this class. */
    public const KIND_ROOT_FACT = 'root-fact';

    public const KIND_NESTED_SOURCE = 'nested-source';

    public const KIND_LOG_ONLY = 'log-only';

    public const KIND_UNMODELLED = 'unmodelled';

    /**
     * @param  list<array{ctor:string,kind:string,tables:list<string>,reason:string}>  $endpoints
     * @param  array<string,int>  $counts
     */
    private function __construct(
        private readonly array $endpoints,
        private readonly array $counts,
    ) {}

    /**
     * Classify every `update*` constructor the scheme declares.
     *
     * ONE factory, ONE object shape. `endpoints()` and `counts()` are instance
     * methods on the returned object — an earlier draft of this plan exposed
     * them as three static methods returning two different types (a list and an
     * array), which the gate test then called as if both were the object. The
     * inconsistency is fixed here rather than left for the implementer.
     */
    public static function classify(TlScheme $scheme, MirrorCatalog $catalog): self
    {
        return self::build($scheme, $catalog);
    }

    /**
     * Every classified endpoint, sorted by constructor name.
     *
     * @return list<array{ctor:string,kind:string,tables:list<string>,reason:string}>
     */
    public function endpoints(): array
    {
        return $this->endpoints;
    }

    /**
     * Constructors per kind. The four keys are always present, even at zero, so
     * the generated document's table has a stable shape.
     *
     * @return array<string,int>
     */
    public function counts(): array
    {
        return $this->counts;
    }

    private static function build(TlScheme $scheme, MirrorCatalog $catalog): self
    {
        // 1. The universe: every constructor the PARSED scheme holds whose name
        //    starts with `update`. `TlScheme` has no `constructors()` of its own;
        //    its flat ctor map is walked out of `types()`, and `TlType::constructors()`
        //    is keyed by ctor name. Nothing is excluded: the partition is total
        //    over this set, and the gate asserts the counts sum to it.
        $updates = [];
        foreach ($scheme->types() as $type) {
            foreach (array_keys($type->constructors()) as $name) {
                $name = (string) $name;
                if (str_starts_with($name, 'update')) {
                    $updates[$name] = true;
                }
            }
        }
        ksort($updates);

        // 2. Which update ctors the catalog claims as a table's OWN row.
        /** @var array<string,list<string>> $rootFact */
        $rootFact = [];
        foreach ($catalog->tableNames() as $tfName) {
            $entry = $catalog->table($tfName);

            foreach ($entry->ctors as $ctor) {
                $ctor = (string) $ctor;
                if (! str_starts_with($ctor, 'update')) {
                    continue;
                }
                $rootFact[$ctor][] = $tfName;
            }
        }

        // 3. Which update ctors a catalogued entry's nested-source walk DECLARES
        //    as the carried object. Read from the CATALOG's edges rather than
        //    inferred from the payload shape — inferring it is how a wrong edge
        //    gets believed.
        //
        //    A `MirrorNestedSource` names the tf table, the parent TL type, the
        //    wire field and the resolved param — never the carried ctor. The
        //    carried objects are the constructors of the param's base type, so
        //    they are derived here against the same scheme.
        /** @var array<string,list<string>> $nestedSource */
        $nestedSource = [];
        foreach ($catalog->nestedSources() as $source) {
            $carried = $source->param->baseType();
            $carriedType = $scheme->types()[$carried] ?? null;
            if ($carriedType === null) {
                continue;
            }

            foreach (array_keys($carriedType->constructors()) as $ctor) {
                $ctor = (string) $ctor;
                if (! str_starts_with($ctor, 'update')) {
                    continue;
                }
                $nestedSource[$ctor][] = $source->describe();
            }
        }

        // 4. Partition. Precedence: root-fact, then nested-source, then
        //    log-only, then unmodelled — and the counts MUST sum to the
        //    universe, which the gate asserts.
        $endpoints = [];
        foreach (array_keys($updates) as $ctor) {
            if (isset($rootFact[$ctor])) {
                $endpoints[] = [
                    'ctor' => $ctor,
                    'kind' => self::KIND_ROOT_FACT,
                    'tables' => self::unique($rootFact[$ctor]),
                    'reason' => 'the mirror catalog declares this constructor as a table\'s own row type',
                ];

                continue;
            }

            if (isset($nestedSource[$ctor])) {
                $endpoints[] = [
                    'ctor' => $ctor,
                    'kind' => self::KIND_NESTED_SOURCE,
                    'tables' => self::unique($nestedSource[$ctor]),
                    'reason' => 'a catalog nested-source declaration carries this constructor under: '
                        .implode(', ', self::unique($nestedSource[$ctor])),
                ];

                continue;
            }

            // Not modelled as a row by any catalog entry. It still reaches
            // tf_updates and the tf_updates_* children — that path is the generic
            // fact log and needs no catalog entry — so the honest label is a
            // reason naming the MISSING artifact, NOT a silent omission.
            //
            // Two mechanisms, because one reason would be false for the nine
            // constructors that ARE the parent of a declared nested source: those
            // nine ARE partly modelled (their nested object lands in a tf_ table)
            // yet no entry declares them as a row. Naming the real mechanism is
            // the difference between an excuse a reader can act on and a phrase.
            $carriesNested = $catalog->nestedSourcesFor($ctor);
            if ($carriesNested !== []) {
                $tables = self::unique(array_map(
                    static fn (MirrorNestedSource $s): string => $s->tfName,
                    $carriesNested,
                ));
                $reason = 'no catalog entry declares this constructor as a table\'s own row type, '
                    .'though '.count($carriesNested).' catalog nested-source declaration(s) sit '
                    .'under it, filling: '.implode(', ', $tables).'. Its remaining fields reach '
                    .'tf_updates only. To model the rest, add the constructor to a catalog '
                    .'entry\'s `ctors`.';

                $endpoints[] = [
                    'ctor' => $ctor,
                    'kind' => self::KIND_UNMODELLED,
                    'tables' => array_merge(['tf_updates'], $tables),
                    'reason' => $reason,
                ];

                continue;
            }

            $endpoints[] = [
                'ctor' => $ctor,
                'kind' => self::KIND_UNMODELLED,
                'tables' => ['tf_updates'],
                'reason' => 'no catalog entry declares this constructor, and no catalog nested-source '
                    .'declaration sits under it: the payload reaches tf_updates only. To model it, '
                    .'add the constructor to a catalog entry\'s `ctors`, or declare it as a nested '
                    .'source on the parent that carries it.',
            ];
        }

        $counts = [
            self::KIND_ROOT_FACT => 0,
            self::KIND_NESTED_SOURCE => 0,
            self::KIND_LOG_ONLY => 0,
            self::KIND_UNMODELLED => 0,
        ];
        foreach ($endpoints as $e) {
            $kind = $e['kind'];
            if (! array_key_exists($kind, $counts)) {
                // The kind set is CLOSED, so an unknown kind can only be a bug
                // in this class — never a data problem. Fail loudly instead of
                // inventing a fifth bucket and reporting a count that lies.
                throw new LogicException(
                    "EndpointCoverage produced the unknown kind '{$kind}' for {$e['ctor']}; the kind set is closed.",
                );
            }
            $counts[$kind]++;
        }

        return new self($endpoints, $counts);
    }

    /**
     * @param  list<string>  $in
     * @return list<string>
     */
    private static function unique(array $in): array
    {
        return array_values(array_unique($in));
    }
}
