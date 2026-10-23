<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Schema;

use MeRezaRezaei\Teleframe\Core\Schema\MethodRegistry;
use MeRezaRezaei\Teleframe\Schema\WireSchemaCoverage;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

/**
 * Kill tests for escaped mutants of WireSchemaCoverage.
 *
 * EQUIVALENT (no observable behaviour on committed data):
 * Coalesce line 143/150 (fallback literal matches the source file for that family).
 * ReturnRemoval catalogueIndex early return (rebuilds identical index).
 * LogicalOr catalogueIndex skip (no duplicate or empty constructor names).
 * ArrayItemRemoval 'file' key (null coalescing fallback reproduces the value).
 * TrueValue wireMirrorIndex value (consumers use isset, not the value).
 * UnwrapTrim mirrorLines (comments filtered by the '#' check).
 * IncrementInteger mirrorLines [0]->[1] (comments still skipped).
 * LogicalOr mirrorLines x2 (comments filtered by the '#' check).
 * UnwrapTrim functionLines (lines already trimmed upstream).
 * IncrementInteger functionLines [0]->[1] (comments still skipped).
 * UnwrapRtrim functionLines (trailing ';' does not affect constructor name).
 * BitwiseOr rawLines flags (downstream filters remove empties).
 * UnwrapLtrim constructorNameOf (input already trimmed).
 * UnwrapSubstr constructorNameOf (hash precedes the first space).
 * Ternary constructorNameOf (no spaceless function lines).
 * ReturnRemoval layerCache early return (rebuilds identical cache).
 * DecrementInteger layer init (max() with the declared layer).
 * UnwrapLtrim layerOf (LAYER lines sit at column 0).
 * DecrementInteger substr offset (leading space still casts to the same int).
 */
final class WireSchemaCoverageKillsTest extends TestCase
{
    protected function setUp(): void
    {
        MethodRegistry::load();
        WireSchemaCoverage::flush();
    }

    protected function tearDown(): void
    {
        WireSchemaCoverage::flush();
    }

    public function test_envelope_reason_exact_string(): void
    {
        $expected = 'invokeWithLayer is a Telegram request ENVELOPE, not a callable endpoint: its .tl line in sources/api.tl declares a generic {X:Type} and a bound query (!X = X), so it exists to wrap some other request. You never dial it by name — the client wraps a request in it for you. Call the method you actually want instead.';
        $this->assertSame($expected, WireSchemaCoverage::reason('invokeWithLayer'));
    }

    public function test_service_reason_exact_string(): void
    {
        $expected = 'req_pq is an MTProto SERVICE request declared in sources/mtproto.tl, not a schema-layer RPC. The connection layer speaks it directly (during the auth handshake, for example) and it is not addressable through the method-call API, so there is nothing for a host to call here.';
        $this->assertSame($expected, WireSchemaCoverage::reason('req_pq'));
    }

    public function test_not_in_wire_mirror_reason_exact_string(): void
    {
        $expected = 'communities.create is declared by the schema catalogue (layer 229, sources/api.tl) but is absent from the wire mirror this client encodes against (layer 227, sources/api_full.tl). Encoding goes through the mirror, so this method can never reach Telegram. It is a layer-229 capability: Telegram servers speaking the older layer do not implement it, and that gap is deliberate here — the wire advertises layer 227 and is not being moved.';
        $this->assertSame($expected, WireSchemaCoverage::reason('communities.create'));
    }

    public function test_is_envelope_true_for_known_envelope(): void
    {
        $this->assertTrue(WireSchemaCoverage::isEnvelope('invokeWithLayer'));
    }

    public function test_is_envelope_false_for_service_method(): void
    {
        $this->assertFalse(WireSchemaCoverage::isEnvelope('req_pq'));
    }

    public function test_is_envelope_false_for_unknown(): void
    {
        $this->assertFalse(WireSchemaCoverage::isEnvelope('definitelyUnknownXYZ'));
    }

    public function test_envelope_reason_null_for_non_envelope(): void
    {
        $this->assertNull(WireSchemaCoverage::envelopeReason('req_pq'));
    }

    public function test_envelope_reason_null_for_unknown(): void
    {
        $this->assertNull(WireSchemaCoverage::envelopeReason('definitelyUnknownXYZ'));
    }

    public function test_envelope_reason_matches_reason_for_envelope(): void
    {
        $this->assertSame(
            WireSchemaCoverage::reason('invokeWithLayer'),
            WireSchemaCoverage::envelopeReason('invokeWithLayer'),
        );
    }

    public function test_catalogue_index_count(): void
    {
        $ref = new ReflectionClass(WireSchemaCoverage::class);
        $m = $ref->getMethod('catalogueIndex');
        $m->setAccessible(true);
        $index = $m->invoke(null);
        $this->assertCount(823, $index);
    }

    public function test_wire_mirror_index_contains_known_method(): void
    {
        $ref = new ReflectionClass(WireSchemaCoverage::class);
        $m = $ref->getMethod('wireMirrorIndex');
        $m->setAccessible(true);
        $index = $m->invoke(null);
        $this->assertArrayHasKey('messages.sendMessage', $index);
    }

    public function test_layer_of_values(): void
    {
        $this->assertSame(229, WireSchemaCoverage::layerOf('api.tl'));
        $this->assertSame(227, WireSchemaCoverage::layerOf('api_full.tl'));
    }

    public function test_classify_callable_for_known_mirror_method(): void
    {
        $this->assertSame(WireSchemaCoverage::CALLABLE, WireSchemaCoverage::classify('messages.sendMessage'));
    }

    public function test_classify_envelope_for_wrapper(): void
    {
        $this->assertSame(WireSchemaCoverage::ENVELOPE, WireSchemaCoverage::classify('invokeWithLayer'));
    }

    public function test_classify_service_for_req_pq(): void
    {
        $this->assertSame(WireSchemaCoverage::SERVICE, WireSchemaCoverage::classify('req_pq'));
    }

    public function test_reason_null_for_callable(): void
    {
        $this->assertNull(WireSchemaCoverage::reason('messages.sendMessage'));
    }
}
