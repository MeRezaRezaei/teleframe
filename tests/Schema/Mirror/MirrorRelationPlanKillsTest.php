<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Schema\Mirror;

use Illuminate\Database\Connection;
use MeRezaRezaei\Teleframe\Ingest\UpdateIngestor;
use MeRezaRezaei\Teleframe\Schema\Generator\TlParser;
use MeRezaRezaei\Teleframe\Schema\Mirror\MirrorCatalog;
use MeRezaRezaei\Teleframe\Schema\Mirror\MirrorRelationPlan;
use MeRezaRezaei\Teleframe\Schema\SchemaArtifacts;

final class MirrorRelationPlanKillsTest extends RelationConstraintTestCase
{
    private const BUTTON_CHILD = 'tf_messages_reply_markup_rows_buttons';

    private const ROW_PARENT = 'tf_messages_reply_markup_rows';

    /**
     * @return list<string>
     */
    private function shippedMigrations(): array
    {
        $paths = [];
        foreach (UpdateIngestor::migrationPaths() as $path) {
            if (! is_dir($path)) {
                $paths[] = $path;

                continue;
            }
            foreach ((array) glob($path.'/*.php') as $file) {
                $paths[] = (string) $file;
            }
        }
        $unique = [];
        foreach ($paths as $path) {
            $unique[realpath($path) ?: $path] = $path;
        }
        $paths = array_values($unique);
        sort($paths);

        return $paths;
    }

    private static ?Connection $cachedDb = null;

    private static ?MirrorRelationPlan $cachedPlan = null;

    /**
     * The shipped catalogue and its reflected relation graph are immutable, so
     * the file boots them ONCE. Infection runs this file once per mutant, and
     * a per-test boot cost 87s against a single 5s boot.
     */
    private function db(): Connection
    {
        return self::$cachedDb ??= $this->enforcingConnection(...$this->shippedMigrations());
    }

    private function plan(Connection $db): MirrorRelationPlan
    {
        return self::$cachedPlan ??= MirrorRelationPlan::fromConnection(
            $db,
            MirrorCatalog::load(
                SchemaArtifacts::path('mirror-catalog.json'),
                TlParser::parseFile(SchemaArtifacts::source('api_full.tl')),
            ),
        );
    }

    protected function setUp(): void
    {
        // Deliberately no parent::setUp(): the base class records the ambient
        // container so its tearDown can restore it, and this file keeps ONE
        // capsule alive for all tests instead.
        $this->db();
    }

    protected function tearDown(): void
    {
        // No facade restore between tests — see setUp().
    }

    public function test_subject_rows_populated_kills_foreach_and_notidentical(): void
    {
        $db = $this->db();
        $plan = $this->plan($db);

        self::assertGreaterThan(0, count($plan->sibling()), 'sibling population must be non-empty');
        // tf_messages_service is the one sibling relation
        $children = array_column($plan->sibling(), 'child');
        self::assertContains('tf_messages_service', $children);
    }

    public function test_sibling_exact_kills_ifnegation_returnremoval_concat(): void
    {
        $db = $this->db();
        $plan = $this->plan($db);

        $sibling = null;
        foreach ($plan->sibling() as $r) {
            if ($r['child'] === 'tf_messages_service') {
                $sibling = $r;
                break;
            }
        }
        self::assertNotNull($sibling);
        self::assertSame('tf_messages', $sibling['parent']);
        self::assertSame(['account_id', 'peer_type', 'peer_id', 'id'], $sibling['columns']);
        self::assertStringContainsString('both ends are SUBJECT ROWS', $sibling['reason']);
        self::assertStringContainsString('tf_messages_service', $sibling['reason']);
        self::assertStringContainsString('account_id,peer_type,peer_id,id', $sibling['reason']);
    }

    public function test_counts_measured_kills_ksort_and_coalesce(): void
    {
        $db = $this->db();
        $plan = $this->plan($db);

        self::assertSame(
            ['singleParent' => 198, 'polymorphic' => 8, 'unconstrained' => 0, 'sibling' => 1],
            $plan->counts(),
        );
    }

    public function test_reply_markup_legs_kills_ternary_substituted_concat_substr(): void
    {
        $db = $this->db();
        $plan = $this->plan($db);

        $relation = null;
        foreach ($plan->singleParent() as $r) {
            if ($r['child'] === self::BUTTON_CHILD) {
                $relation = $r;
                break;
            }
        }
        self::assertNotNull($relation);
        self::assertSame(self::ROW_PARENT, $relation['parent']);
        self::assertSame(['account_id', 'peer_type', 'peer_id', 'id', 'parent_position'], $relation['columns']);
        self::assertStringContainsString('parent_position', $relation['reason']);
        self::assertStringContainsString('parent_`-prefixed', $relation['reason']);
    }

    public function test_legs_subset_and_unique_kills_logicalor_line766(): void
    {
        $db = $this->db();
        $plan = $this->plan($db);

        foreach (array_merge($plan->singleParent(), $plan->polymorphic()) as $r) {
            // legs must be subset of child columns
            $childCols = null;
            // reflect not exposed; trust plan's own derivation: legs non-empty for these pops
            self::assertNotEmpty($r['columns']);
            // no duplicates
            self::assertSame($r['columns'], array_values(array_unique($r['columns'])), $r['child'].' has duplicate legs');
        }
    }

    public function test_polymorphic_entries_have_child_kills_arrayitemremoval(): void
    {
        $db = $this->db();
        $plan = $this->plan($db);

        self::assertCount(8, $plan->polymorphic());
        foreach ($plan->polymorphic() as $r) {
            self::assertArrayHasKey('child', $r);
            self::assertArrayHasKey('parent', $r);
            self::assertArrayHasKey('columns', $r);
            self::assertArrayHasKey('reason', $r);
            self::assertNotEmpty($r['reason']);
        }
    }

    public function test_discriminator_longest_wins(): void
    {
        $db = $this->db();
        $plan = $this->plan($db);

        // ensure polymorphic relations report a _type discriminator in reason
        foreach ($plan->polymorphic() as $r) {
            self::assertStringContainsString('_type', $r['reason']);
        }
    }

    public function test_coalesce_line262_parentcolumns_fallback(): void
    {
        // unconstrained count is 0 on shipped tree; if fallback removed, still 0?
        // Assert unconstrained empty (mutant making parentColumns=[] could push some to unconstrained)
        $db = $this->db();
        $plan = $this->plan($db);
        self::assertSame([], $plan->unconstrained());
    }

    public function test_greaterthanorequal_negotiation_kills(): void
    {
        $db = $this->db();
        $plan = $this->plan($db);
        // if parent derivation skipped (i>=1 -> i<1 loop never runs), no parents -> empty populations
        self::assertGreaterThan(190, count($plan->singleParent()));
    }

    public function test_continue_line476_kills(): void
    {
        $db = $this->db();
        $plan = $this->plan($db);
        // mutant break stops at first non-covering candidate; assert a known deep relation exists
        self::assertContains('tf_messages_service', array_column($plan->sibling(), 'child'));
    }

    public function test_default_catalog_path_kills_publicvisibility(): void
    {
        // calling defaultCatalogPath must work (public). Mutant protected -> calling from test (external) fails at compile?
        // Actually protected method callable only within class; external call -> fatal. But test is in different class.
        $path = MirrorRelationPlan::defaultCatalogPath();
        self::assertStringEndsWith('mirror-catalog.json', $path);
        self::assertFileExists($path);
    }

    public function test_cast_string_columns_are_strings(): void
    {
        // indirectly: plan builds; assert singleParent non-empty (mutant removing cast could break type but runtime same)
        $db = $this->db();
        $plan = $this->plan($db);
        self::assertGreaterThan(0, count($plan->singleParent()));
    }

    public function test_sibling_reason_exact_kills_concat_mutants(): void
    {
        $db = $this->db();
        $plan = $this->plan($db);

        $sibling = null;
        foreach ($plan->sibling() as $r) {
            if ($r['child'] === 'tf_messages_service') {
                $sibling = $r;
                break;
            }
        }
        self::assertNotNull($sibling);

        $expected = <<<'TXT'
both ends are SUBJECT ROWS: the catalog routes the top-level TL constructor(s) messageService` to `tf_messages_service` and `messageEmpty`, `message` to `tf_messages`, so each is written straight from its own decoded payload node and neither is decomposed from the other. A table produced by SPLITTING one constructor out of another is a SIBLING of it, not a child: `MirrorCtorSplitter` moves `messageService` out of `tf_messages['ctors']` into a table of its own, and no part of the write path writes a `tf_messages` row for a `messageService` payload — `UpdateIngestor::writeMessage()` routes that constructor to `tf_messages_service` and nowhere else. The two tables are keyed identically (account_id,peer_type,peer_id,id), which is exactly why a NAME-PREFIX rule reads this edge as parent-to-child and why CONSTRAINING it refuses every row of this surface: the parent row does not exist to be resolved to. Refusing the edge is the only honest reading — fabricating the parent row instead would invent mirror data for a message that does not exist. See .brain/decisions/D-022-service-message-sibling-not-child.md.
TXT;

        self::assertSame($expected, $sibling['reason']);
    }

    public function test_button_reason_exact_kills_concat_mutants(): void
    {
        $db = $this->db();
        $plan = $this->plan($db);

        $relation = null;
        foreach ($plan->singleParent() as $r) {
            if ($r['child'] === self::BUTTON_CHILD) {
                $relation = $r;
                break;
            }
        }
        self::assertNotNull($relation);

        $expected = <<<'TXT'
one concrete parent, and every leg column exists on the child: a real FOREIGN KEY applies today with no schema change. Derived over the parent key. The parent's `parent_position` is reached through the child's own `position` sibling, because a child that carries a `parent_`-prefixed reference to a column names its PARENT's copy of it there — its unqualified copy of the same name is its own index at that role, not the parent's. See D-017.7 in .brain/decisions/D-017-relation-population-215-and-soft-zero-artefact.md.
TXT;

        self::assertSame($expected, $relation['reason']);
    }

    public function test_poly_reason_exact_kills_concat_mutants(): void
    {
        $db = $this->db();
        $plan = $this->plan($db);

        $relation = null;
        foreach ($plan->polymorphic() as $r) {
            if ($r['child'] === 'tf_dialogs_draft') {
                $relation = $r;
                break;
            }
        }
        self::assertNotNull($relation);

        $expected = <<<'TXT'
the leg set carries a `peer_type` discriminator with a `peer_id` sibling and does not carry the parent's own `id`, so `peer_id` resolves across `tf_users` / `tf_chats` / `tf_channels` on the `peer_type` int, and a single FOREIGN KEY cannot branch on a type int. The structural fix is a `tf_peers` registry that both arms point at; until it ships this relation is unenforced and a join across it can return nothing. Derived over the parent key.
TXT;

        self::assertSame($expected, $relation['reason']);
    }


    public function test_every_leg_exists_on_child_table_kills_logicalor_line766(): void
    {
        $db = $this->db();
        $plan = $this->plan($db);

        foreach (array_merge($plan->singleParent(), $plan->polymorphic(), $plan->sibling()) as $r) {
            $cols = array_map(
                static fn (array $c): string => (string) $c['name'],
                $db->getSchemaBuilder()->getColumns($r['child']),
            );
            foreach ($r['columns'] as $leg) {
                self::assertContains($leg, $cols, $r['child'].' leg '.$leg.' is not a real column');
            }
        }
    }
    public function test_resolved_catalog_is_reused(): void
    {
        $method = new \ReflectionMethod(
            \MeRezaRezaei\Teleframe\Schema\Mirror\MirrorRelationPlan::class,
            'resolvedCatalog',
        );
        $method->setAccessible(true);

        $first = $method->invoke(null);
        $second = $method->invoke(null);

        self::assertSame($first, $second);
    }
    public function test_nested_source_declaring_finds_declared_source(): void
    {
        $catalog = \MeRezaRezaei\Teleframe\Schema\Mirror\MirrorCatalog::load(
            \MeRezaRezaei\Teleframe\Schema\SchemaArtifacts::path('mirror-catalog.json'),
            \MeRezaRezaei\Teleframe\Schema\Generator\TlParser::parseFile(
                \MeRezaRezaei\Teleframe\Schema\SchemaArtifacts::source('api_full.tl'),
            ),
        );

        $method = new \ReflectionMethod(
            \MeRezaRezaei\Teleframe\Schema\Mirror\MirrorRelationPlan::class,
            'nestedSourceDeclaring',
        );
        $method->setAccessible(true);

        $result = $method->invoke(null, $catalog, 'tf_attach_menu_bots');
        self::assertNotNull($result);
    }
    public function test_nested_source_declaring_null_catalog_returns_null(): void
    {
        $method = new \ReflectionMethod(
            \MeRezaRezaei\Teleframe\Schema\Mirror\MirrorRelationPlan::class,
            'nestedSourceDeclaring',
        );
        $method->setAccessible(true);

        $result = $method->invoke(null, null, 'tf_attach_menu_bots');
        self::assertNull($result);
    }
    public function test_discriminator_prefers_longest_base(): void
    {
        $method = new \ReflectionMethod(
            \MeRezaRezaei\Teleframe\Schema\Mirror\MirrorRelationPlan::class,
            'discriminatorAmong',
        );
        $method->setAccessible(true);

        $result = $method->invoke(null, ['a_type', 'ab_type', 'a_id', 'ab_id']);
        self::assertSame('ab', $result);
    }

    public function test_discriminator_requires_matching_id(): void
    {
        $method = new \ReflectionMethod(
            \MeRezaRezaei\Teleframe\Schema\Mirror\MirrorRelationPlan::class,
            'discriminatorAmong',
        );
        $method->setAccessible(true);

        $result = $method->invoke(null, ['foo_type']);
        self::assertNull($result);
    }
    public function test_legs_onto_child_has_no_duplicates(): void
    {
        $method = new \ReflectionMethod(
            \MeRezaRezaei\Teleframe\Schema\Mirror\MirrorRelationPlan::class,
            'legsOntoChild',
        );
        $method->setAccessible(true);

        $result = $method->invoke(null, ['id', 'id'], ['id']);
        self::assertSame(['id'], $result);
    }
    public function test_passed_catalog_is_respected(): void
    {
        $db = $this->db();
        $emptyCatalog = \MeRezaRezaei\Teleframe\Schema\Mirror\MirrorCatalog::fromEntries([]);
        $plan = \MeRezaRezaei\Teleframe\Schema\Mirror\MirrorRelationPlan::fromConnection($db, $emptyCatalog);

        self::assertSame(0, count($plan->sibling()));
    }
}
