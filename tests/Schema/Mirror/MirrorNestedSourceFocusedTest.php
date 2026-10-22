<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Schema\Mirror;

use MeRezaRezaei\Teleframe\Schema\Generator\Model\TlParam;
use MeRezaRezaei\Teleframe\Schema\Mirror\MirrorNestedSource;
use PHPUnit\Framework\TestCase;

/**
 * Focused coverage for src/Schema/Mirror/MirrorNestedSource.php.
 *
 * The class declares one NESTED SOURCE (a table reachable only as a nested
 * field of a parent constructor). Without a direct reference the file is
 * never executed by the schema-mirror slice suite, so Infection books it as
 * "not covered" instead of as a measurable mutant population.
 */
final class MirrorNestedSourceFocusedTest extends TestCase
{
    private function source(string $rawType = 'BotInfo', array $context = []): MirrorNestedSource
    {
        return new MirrorNestedSource(
            tfName: 'tf_bot_infos',
            parentTlType: 'userFull',
            field: 'bot_info',
            param: new TlParam('botInfo', $rawType),
            parentCtorMap: ['userFull' => true, 'user' => true],
            context: $context,
        );
    }

    public function test_it_carries_its_declaration(): void
    {
        $source = $this->source();

        self::assertSame('tf_bot_infos', $source->tfName);
        self::assertSame('userFull', $source->parentTlType);
        self::assertSame('bot_info', $source->field);
        self::assertInstanceOf(TlParam::class, $source->param);
        self::assertSame(['userFull' => true, 'user' => true], $source->parentCtorMap);
        self::assertSame([], $source->context);
    }

    public function test_a_scalar_field_is_not_a_vector(): void
    {
        self::assertFalse($this->source('BotInfo')->isVector());
    }

    public function test_a_vector_field_is_a_vector(): void
    {
        self::assertTrue($this->source('Vector<BotInfo>')->isVector());
    }

    public function test_parent_ctors_are_the_map_keys(): void
    {
        self::assertSame(['userFull', 'user'], $this->source()->parentCtors());
    }

    public function test_describe_names_the_parent_the_field_and_the_table(): void
    {
        self::assertSame(
            'userFull.bot_info → tf_bot_infos',
            $this->source()->describe(),
        );
    }

    public function test_context_is_carried_when_declared(): void
    {
        $source = $this->source('BotInfo', ['channel_id']);

        self::assertSame(['channel_id'], $source->context);
        self::assertSame('userFull.bot_info → tf_bot_infos', $source->describe());
    }
}
