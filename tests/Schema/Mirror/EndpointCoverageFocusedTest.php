<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Schema\Mirror;

use MeRezaRezaei\Teleframe\Laravel\SchemaArtifacts;
use MeRezaRezaei\Teleframe\Schema\Generator\Model\TlScheme;
use MeRezaRezaei\Teleframe\Schema\Generator\TlParser;
use MeRezaRezaei\Teleframe\Schema\Mirror\EndpointCoverage;
use MeRezaRezaei\Teleframe\Schema\Mirror\MirrorCatalog;
use PHPUnit\Framework\TestCase;

final class EndpointCoverageFocusedTest extends TestCase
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

    private static function declaredUpdateConstructors(): int
    {
        $count = 0;
        foreach (self::scheme()->types() as $type) {
            foreach (array_keys($type->constructors()) as $name) {
                if (str_starts_with((string) $name, 'update')) {
                    $count++;
                }
            }
        }

        return $count;
    }

    public function test_classify_returns_an_endpoint_coverage_instance(): void
    {
        self::assertInstanceOf(EndpointCoverage::class, self::coverage());
    }

    public function test_endpoints_is_a_non_empty_list_sorted_by_constructor_name(): void
    {
        $endpoints = self::coverage()->endpoints();

        self::assertIsArray($endpoints);
        self::assertNotEmpty($endpoints);

        $previous = null;
        foreach ($endpoints as $endpoint) {
            self::assertIsArray($endpoint);
            self::assertArrayHasKey('ctor', $endpoint);
            self::assertArrayHasKey('kind', $endpoint);
            self::assertArrayHasKey('tables', $endpoint);
            self::assertArrayHasKey('reason', $endpoint);
            self::assertIsString($endpoint['ctor']);
            self::assertNotSame('', $endpoint['ctor']);
            self::assertIsString($endpoint['reason']);
            self::assertNotSame('', $endpoint['reason']);

            if ($previous !== null) {
                self::assertGreaterThanOrEqual($previous, $endpoint['ctor']);
            }
            $previous = $endpoint['ctor'];
        }
    }

    public function test_every_endpoint_kind_belongs_to_the_closed_kind_set(): void
    {
        $allowed = [
            EndpointCoverage::KIND_ROOT_FACT,
            EndpointCoverage::KIND_NESTED_SOURCE,
            EndpointCoverage::KIND_LOG_ONLY,
            EndpointCoverage::KIND_UNMODELLED,
            EndpointCoverage::KIND_UPDATE_CARRIER,
            EndpointCoverage::KIND_RPC_RESULT,
        ];

        foreach (self::coverage()->endpoints() as $endpoint) {
            self::assertContains($endpoint['kind'], $allowed);
            self::assertContains($endpoint['kind'], EndpointCoverage::KINDS);
        }
    }

    public function test_counts_contains_all_six_kinds(): void
    {
        $counts = self::coverage()->counts();

        self::assertIsArray($counts);
        foreach (EndpointCoverage::KINDS as $kind) {
            self::assertArrayHasKey($kind, $counts);
            self::assertIsInt($counts[$kind]);
            self::assertGreaterThanOrEqual(0, $counts[$kind]);
        }
    }

    public function test_per_kind_counts_sum_to_the_declared_constructor_total(): void
    {
        $counts = self::coverage()->counts();

        self::assertSame(self::declaredUpdateConstructors(), array_sum($counts));
        self::assertSame(175, array_sum($counts));
        self::assertSame(count(self::coverage()->endpoints()), array_sum($counts));
    }

    public function test_update_carrier_count_is_six(): void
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

    public function test_endpoints_tables_are_non_empty_lists_of_strings(): void
    {
        foreach (self::coverage()->endpoints() as $endpoint) {
            self::assertIsArray($endpoint['tables']);
            foreach ($endpoint['tables'] as $table) {
                self::assertIsString($table);
                self::assertNotSame('', $table);
            }
        }
    }

    public function test_every_endpoint_ctor_appears_exactly_once(): void
    {
        $ctors = array_column(self::coverage()->endpoints(), 'ctor');

        self::assertCount(count($ctors), array_unique($ctors));
    }

    public function test_a_known_update_carrier_is_classified_as_such(): void
    {
        $byCtor = [];
        foreach (self::coverage()->endpoints() as $endpoint) {
            $byCtor[$endpoint['ctor']] = $endpoint['kind'];
        }

        self::assertArrayHasKey('updates', $byCtor);
        self::assertSame(EndpointCoverage::KIND_UPDATE_CARRIER, $byCtor['updates']);
    }
}
