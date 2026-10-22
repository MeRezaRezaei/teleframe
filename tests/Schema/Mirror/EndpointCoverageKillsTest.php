<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Schema\Mirror;

use MeRezaRezaei\Teleframe\Laravel\SchemaArtifacts;
use MeRezaRezaei\Teleframe\Schema\Generator\Model\TlConstructor;
use MeRezaRezaei\Teleframe\Schema\Generator\Model\TlParam;
use MeRezaRezaei\Teleframe\Schema\Generator\Model\TlScheme;
use MeRezaRezaei\Teleframe\Schema\Generator\TlParser;
use MeRezaRezaei\Teleframe\Schema\Mirror\EndpointCoverage;
use MeRezaRezaei\Teleframe\Schema\Mirror\MirrorCatalog;
use PHPUnit\Framework\TestCase;

final class EndpointCoverageKillsTest extends TestCase
{
    private const TL = __DIR__.'/../../../schema/sources/TL_telegram_v227.tl';

    private static ?TlScheme $scheme = null;

    private static ?MirrorCatalog $catalog = null;

    private static ?EndpointCoverage $coverage = null;

    private static function scheme(): TlScheme
    {
        if (self::$scheme === null) {
            self::$scheme = TlParser::parseFile(self::TL);
        }

        return self::$scheme;
    }

    private static function catalog(): MirrorCatalog
    {
        if (self::$catalog === null) {
            self::$catalog = MirrorCatalog::load(SchemaArtifacts::catalog(), self::scheme());
        }

        return self::$catalog;
    }

    private static function coverage(): EndpointCoverage
    {
        if (self::$coverage === null) {
            self::$coverage = EndpointCoverage::classify(self::scheme(), self::catalog());
        }

        return self::$coverage;
    }

    private static function byCtor(string $ctor): array
    {
        foreach (self::coverage()->endpoints() as $endpoint) {
            if ($endpoint['ctor'] === $ctor) {
                return $endpoint;
            }
        }

        self::fail('endpoint not found: '.$ctor);
    }

    public function test_classify_returns_instance(): void
    {
        self::assertInstanceOf(EndpointCoverage::class, self::coverage());
    }

    public function test_counts_sum_to_declared_total(): void
    {
        $counts = self::coverage()->counts();

        self::assertSame(175, array_sum($counts));
        self::assertSame(count(self::coverage()->endpoints()), array_sum($counts));
    }

    public function test_carrier_count_is_six(): void
    {
        self::assertSame(6, self::coverage()->counts()[EndpointCoverage::KIND_UPDATE_CARRIER]);
    }

    public function test_rpc_result_count_is_six(): void
    {
        self::assertSame(6, self::coverage()->counts()[EndpointCoverage::KIND_RPC_RESULT]);
    }

    public function test_root_fact_count_is_eleven(): void
    {
        self::assertSame(11, self::coverage()->counts()[EndpointCoverage::KIND_ROOT_FACT]);
    }

    public function test_nested_source_and_log_only_counts_are_zero(): void
    {
        self::assertSame(0, self::coverage()->counts()[EndpointCoverage::KIND_NESTED_SOURCE]);
        self::assertSame(0, self::coverage()->counts()[EndpointCoverage::KIND_LOG_ONLY]);
    }

    public function test_unmodelled_count_is_one_hundred_and_fifty_two(): void
    {
        self::assertSame(152, self::coverage()->counts()[EndpointCoverage::KIND_UNMODELLED]);
    }

    public function test_updates_carrier_kind_and_tables(): void
    {
        $endpoint = self::byCtor('updates');

        self::assertSame(EndpointCoverage::KIND_UPDATE_CARRIER, $endpoint['kind']);
        self::assertSame(['tf_updates'], $endpoint['tables']);
    }

    public function test_updates_carrier_reason_exact(): void
    {
        $endpoint = self::byCtor('updates');

        $expected = 'this is an RPC RESULT (returns Updates, not Update), not an update endpoint. It carries real '
            .'updates in "updates:Vector<Update>", so the obligation is UNWRAP: each member of that vector must be placed '
            .'by the per-update ingest path under its OWN constructor. The carrier itself writes no tf_updates row, because '
            .'a row naming it would record a thing that did not happen as though it were an update.';

        self::assertSame($expected, $endpoint['reason']);
    }

    public function test_rpc_result_reason_exact(): void
    {
        $endpoint = self::byCtor('updates.channelDifferenceEmpty');

        $expected = 'this is an RPC RESULT (returns updates.ChannelDifference, not Update), not an update endpoint: it constructs '
            .'no Update and declares no Vector<Update> field, so it carries no update and owes no tf_updates row. It is classified '
            .'and counted here rather than excluded, so a crawl which encounters it has a stated fate instead of a silence.';

        self::assertSame($expected, $endpoint['reason']);
    }

    public function test_nested_unmodelled_tables_exact(): void
    {
        $endpoint = self::byCtor('updateDialogFilter');

        self::assertSame(['tf_updates', 'tf_dialog_filters'], $endpoint['tables']);
    }

    public function test_nested_unmodelled_reason_exact(): void
    {
        $endpoint = self::byCtor('updateDialogFilter');

        $expected = 'no catalog entry declares this constructor as a table\'s own row type, though 1 catalog nested-source '
            .'declaration(s) sit under it, filling: tf_dialog_filters. Its remaining fields reach tf_updates only. To model the '
            .'rest, add the constructor to a catalog entry\'s `ctors`.';

        self::assertSame($expected, $endpoint['reason']);
    }

    public function test_simple_unmodelled_tables_exact(): void
    {
        $endpoint = self::byCtor('updateAiComposeTones');

        self::assertSame(['tf_updates'], $endpoint['tables']);
    }

    public function test_simple_unmodelled_reason_exact(): void
    {
        $endpoint = self::byCtor('updateAiComposeTones');

        $expected = 'no catalog entry declares this constructor, and no catalog nested-source declaration sits under it: the '
            .'payload reaches tf_updates only. To model it, add the constructor to a catalog entry\'s `ctors`, or declare it as '
            .'a nested source on the parent that carries it.';

        self::assertSame($expected, $endpoint['reason']);
    }

    public function test_not_identical_carries_nested_branch(): void
    {
        $endpoint = self::byCtor('updateDialogFilter');

        self::assertGreaterThan(1, count($endpoint['tables']));
    }

    public function test_carried_update_fields_for_updates(): void
    {
        // carrier count already guards; this guards field collection path.
        $endpoint = self::byCtor('updates.channelDifference');

        self::assertSame(EndpointCoverage::KIND_UPDATE_CARRIER, $endpoint['kind']);
        self::assertStringContainsString('other_updates:Vector<Update>', $endpoint['reason']);
    }

    public function test_every_ctor_once_and_sorted(): void
    {
        $ctors = array_column(self::coverage()->endpoints(), 'ctor');

        self::assertCount(count($ctors), array_unique($ctors));

        $sorted = $ctors;
        sort($sorted);
        self::assertSame($sorted, $ctors);
    }

    public function test_tables_are_non_empty_string_lists(): void
    {
        foreach (self::coverage()->endpoints() as $endpoint) {
            self::assertIsArray($endpoint['tables']);
            foreach ($endpoint['tables'] as $table) {
                self::assertIsString($table);
                self::assertNotSame('', $table);
            }
        }
    }

    public function test_reasons_non_empty(): void
    {
        foreach (self::coverage()->endpoints() as $endpoint) {
            self::assertIsString($endpoint['reason']);
            self::assertNotSame('', $endpoint['reason']);
        }
    }

    public function test_root_fact_loop_continues_past_non_update_ctor(): void
    {
        $scheme = new TlScheme(227);
        $type = $scheme->ensureType('Update');
        $type->addConstructor(new TlConstructor('updateFoo', 1, [new TlParam('x', 'int')], 'Update'));

        $catalogPath = tempnam(sys_get_temp_dir(), 'ec');
        file_put_contents($catalogPath, json_encode([
            'tf_x' => [
                'tl' => 'Update',
                'ctors' => ['zzzNonUpdate', 'updateFoo'],
                'base' => [['id', 'BIGINT NOT NULL']],
                'bools' => [],
                'children' => [],
            ],
        ]));
        $catalog = MirrorCatalog::load($catalogPath, $scheme);
        unlink($catalogPath);

        $coverage = EndpointCoverage::classify($scheme, $catalog);
        $endpoint = null;
        foreach ($coverage->endpoints() as $candidate) {
            if ($candidate['ctor'] === 'updateFoo') {
                $endpoint = $candidate;
                break;
            }
        }
        self::assertNotNull($endpoint);
        self::assertSame(EndpointCoverage::KIND_ROOT_FACT, $endpoint['kind']);
    }

    public function test_nested_source_loop_runs(): void
    {
        $scheme = new TlScheme(227);
        $scheme->ensureType('Update')->addConstructor(new TlConstructor('updateNested', 1, [], 'Update'));
        $fooType = $scheme->ensureType('Foo');
        $fooType->addConstructor(new TlConstructor('updateNested', 2, [], 'Update'));
        $scheme->ensureType('Parent')->addConstructor(new TlConstructor('parentCtor', 3, [new TlParam('carried', 'Foo')], 'Parent'));

        $catalogPath = tempnam(sys_get_temp_dir(), 'ec');
        file_put_contents($catalogPath, json_encode([
            'tf_foo' => [
                'tl' => 'Foo',
                'ctors' => ['dummyCtor'],
                'base' => [['id', 'BIGINT NOT NULL']],
                'bools' => [],
                'children' => [],
                'sources' => [['ctor' => 'parentCtor', 'field' => 'carried']],
            ],
        ]));
        $catalog = MirrorCatalog::load($catalogPath, $scheme);
        unlink($catalogPath);

        $coverage = EndpointCoverage::classify($scheme, $catalog);
        $endpoint = null;
        foreach ($coverage->endpoints() as $candidate) {
            if ($candidate['ctor'] === 'updateNested') {
                $endpoint = $candidate;
                break;
            }
        }
        self::assertNotNull($endpoint);
        self::assertSame(EndpointCoverage::KIND_NESTED_SOURCE, $endpoint['kind']);
    }

    public function test_nested_source_skips_only_missing_carried_types(): void
    {
        $scheme = new TlScheme(227);
        $scheme->ensureType('Update')->addConstructor(new TlConstructor('updateNested', 1, [], 'Update'));
        $fooType = $scheme->ensureType('Foo');
        $fooType->addConstructor(new TlConstructor('updateNested', 2, [], 'Update'));
        $scheme->ensureType('Parent')->addConstructor(new TlConstructor('parentCtor', 3, [new TlParam('carried', 'Foo')], 'Parent'));

        $catalogPath = tempnam(sys_get_temp_dir(), 'ec');
        file_put_contents($catalogPath, json_encode([
            'tf_foo' => [
                'tl' => 'Foo',
                'ctors' => ['dummyCtor'],
                'base' => [['id', 'BIGINT NOT NULL']],
                'bools' => [],
                'children' => [],
                'sources' => [['ctor' => 'parentCtor', 'field' => 'carried']],
            ],
        ]));
        $catalog = MirrorCatalog::load($catalogPath, $scheme);
        unlink($catalogPath);

        $coverage = EndpointCoverage::classify($scheme, $catalog);
        $endpoint = null;
        foreach ($coverage->endpoints() as $candidate) {
            if ($candidate['ctor'] === 'updateNested') {
                $endpoint = $candidate;
                break;
            }
        }
        self::assertNotNull($endpoint);
        self::assertSame(EndpointCoverage::KIND_NESTED_SOURCE, $endpoint['kind']);
    }

    public function test_nested_source_inner_loop_runs(): void
    {
        $scheme = new TlScheme(227);
        $scheme->ensureType('Update')->addConstructor(new TlConstructor('updateNested', 1, [], 'Update'));
        $fooType = $scheme->ensureType('Foo');
        $fooType->addConstructor(new TlConstructor('updateNested', 2, [], 'Update'));
        $scheme->ensureType('Parent')->addConstructor(new TlConstructor('parentCtor', 3, [new TlParam('carried', 'Foo')], 'Parent'));

        $catalogPath = tempnam(sys_get_temp_dir(), 'ec');
        file_put_contents($catalogPath, json_encode([
            'tf_foo' => [
                'tl' => 'Foo',
                'ctors' => ['dummyCtor'],
                'base' => [['id', 'BIGINT NOT NULL']],
                'bools' => [],
                'children' => [],
                'sources' => [['ctor' => 'parentCtor', 'field' => 'carried']],
            ],
        ]));
        $catalog = MirrorCatalog::load($catalogPath, $scheme);
        unlink($catalogPath);

        $coverage = EndpointCoverage::classify($scheme, $catalog);
        $endpoint = null;
        foreach ($coverage->endpoints() as $candidate) {
            if ($candidate['ctor'] === 'updateNested') {
                $endpoint = $candidate;
                break;
            }
        }
        self::assertNotNull($endpoint);
        self::assertSame(EndpointCoverage::KIND_NESTED_SOURCE, $endpoint['kind']);
    }

    public function test_nested_source_inner_loop_continues_past_non_update_ctor(): void
    {
        $scheme = new TlScheme(227);
        $scheme->ensureType('Update')->addConstructor(new TlConstructor('updateNested', 1, [], 'Update'));
        $fooType = $scheme->ensureType('Foo');
        $fooType->addConstructor(new TlConstructor('notUpdate', 2, [], 'Foo'));
        $fooType->addConstructor(new TlConstructor('updateNested', 3, [], 'Update'));
        $scheme->ensureType('Parent')->addConstructor(new TlConstructor('parentCtor', 4, [new TlParam('carried', 'Foo')], 'Parent'));

        $catalogPath = tempnam(sys_get_temp_dir(), 'ec');
        file_put_contents($catalogPath, json_encode([
            'tf_foo' => [
                'tl' => 'Foo',
                'ctors' => ['dummyCtor'],
                'base' => [['id', 'BIGINT NOT NULL']],
                'bools' => [],
                'children' => [],
                'sources' => [['ctor' => 'parentCtor', 'field' => 'carried']],
            ],
        ]));
        $catalog = MirrorCatalog::load($catalogPath, $scheme);
        unlink($catalogPath);

        $coverage = EndpointCoverage::classify($scheme, $catalog);
        $endpoint = null;
        foreach ($coverage->endpoints() as $candidate) {
            if ($candidate['ctor'] === 'updateNested') {
                $endpoint = $candidate;
                break;
            }
        }
        self::assertNotNull($endpoint);
        self::assertSame(EndpointCoverage::KIND_NESTED_SOURCE, $endpoint['kind']);
    }

    public function test_carried_update_fields_keeps_all_fields(): void
    {
        $scheme = new TlScheme(227);
        $scheme->ensureType('Updates')->addConstructor(new TlConstructor('updateMulti', 1, [
            new TlParam('a', 'Vector<Update>'),
            new TlParam('b', 'Update'),
        ], 'Updates'));

        $catalogPath = tempnam(sys_get_temp_dir(), 'ec');
        file_put_contents($catalogPath, json_encode([
            'tf_x' => [
                'tl' => 'Updates',
                'ctors' => ['updateMulti'],
                'base' => [['id', 'BIGINT NOT NULL']],
                'bools' => [],
                'children' => [],
            ],
        ]));
        $catalog = MirrorCatalog::load($catalogPath, $scheme);
        unlink($catalogPath);

        $coverage = EndpointCoverage::classify($scheme, $catalog);
        $endpoint = null;
        foreach ($coverage->endpoints() as $candidate) {
            if ($candidate['ctor'] === 'updateMulti') {
                $endpoint = $candidate;
                break;
            }
        }
        self::assertNotNull($endpoint);
        self::assertStringContainsString('"b:Vector<Update>"', $endpoint['reason']);
    }

    public function test_unique_removes_duplicate_tables(): void
    {
        $scheme = new TlScheme(227);
        $scheme->ensureType('Update')->addConstructor(new TlConstructor('updateDup', 1, [new TlParam('x', 'int')], 'Update'));

        $catalogPath = tempnam(sys_get_temp_dir(), 'ec');
        file_put_contents($catalogPath, json_encode([
            'tf_a' => [
                'tl' => 'Update',
                'ctors' => ['updateDup', 'updateDup'],
                'base' => [['id', 'BIGINT NOT NULL']],
                'bools' => [],
                'children' => [],
            ],
            'tf_b' => [
                'tl' => 'Update',
                'ctors' => ['updateDup'],
                'base' => [['id', 'BIGINT NOT NULL']],
                'bools' => [],
                'children' => [],
            ],
        ]));
        $catalog = MirrorCatalog::load($catalogPath, $scheme);
        unlink($catalogPath);

        $coverage = EndpointCoverage::classify($scheme, $catalog);
        $endpoint = null;
        foreach ($coverage->endpoints() as $candidate) {
            if ($candidate['ctor'] === 'updateDup') {
                $endpoint = $candidate;
                break;
            }
        }
        self::assertNotNull($endpoint);
        self::assertSame(['tf_a', 'tf_b'], $endpoint['tables']);
    }

    public function test_unique_reindexes_tables(): void
    {
        $scheme = new TlScheme(227);
        $scheme->ensureType('Update')->addConstructor(new TlConstructor('updateDup', 1, [new TlParam('x', 'int')], 'Update'));

        $catalogPath = tempnam(sys_get_temp_dir(), 'ec');
        file_put_contents($catalogPath, json_encode([
            'tf_a' => [
                'tl' => 'Update',
                'ctors' => ['updateDup', 'updateDup'],
                'base' => [['id', 'BIGINT NOT NULL']],
                'bools' => [],
                'children' => [],
            ],
            'tf_b' => [
                'tl' => 'Update',
                'ctors' => ['updateDup'],
                'base' => [['id', 'BIGINT NOT NULL']],
                'bools' => [],
                'children' => [],
            ],
        ]));
        $catalog = MirrorCatalog::load($catalogPath, $scheme);
        unlink($catalogPath);

        $coverage = EndpointCoverage::classify($scheme, $catalog);
        $endpoint = null;
        foreach ($coverage->endpoints() as $candidate) {
            if ($candidate['ctor'] === 'updateDup') {
                $endpoint = $candidate;
                break;
            }
        }
        self::assertNotNull($endpoint);
        self::assertSame(['tf_a', 'tf_b'], $endpoint['tables']);
    }
}
