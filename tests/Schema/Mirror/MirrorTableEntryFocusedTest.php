<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Schema\Mirror;

use MeRezaRezaei\Teleframe\Schema\Mirror\MirrorTableEntry;
use PHPUnit\Framework\TestCase;

/**
 * Focused coverage for src/Schema/Mirror/MirrorTableEntry.php.
 *
 * One hand-owned row of the mirror catalog. Without a direct reference the
 * file is never executed by the schema-mirror slice suite, so Infection books
 * it as "not covered" instead of as a measurable mutant population.
 */
final class MirrorTableEntryFocusedTest extends TestCase
{
    /** @param  array<string,string>|null  $keyFrom */
    private function entry(?array $keyFrom = null, ?array $key = null): MirrorTableEntry
    {
        return new MirrorTableEntry(
            tfName: 'tf_bot_infos',
            tlType: 'botInfo',
            ctors: ['botInfo'],
            base: [['id', 'int'], ['user_id', 'int']],
            bools: ['is_premium'],
            children: [],
            key: $key,
            keyFrom: $keyFrom,
        );
    }

    public function test_it_carries_its_declaration(): void
    {
        $entry = $this->entry();

        self::assertSame('tf_bot_infos', $entry->tfName);
        self::assertSame('botInfo', $entry->tlType);
        self::assertSame(['botInfo'], $entry->ctors);
        self::assertSame([['id', 'int'], ['user_id', 'int']], $entry->base);
        self::assertSame(['is_premium'], $entry->bools);
        self::assertSame([], $entry->children);
        self::assertNull($entry->key);
        self::assertNull($entry->scopedBy);
        self::assertNull($entry->keyFrom);
        self::assertNull($entry->sources);
    }

    public function test_key_source_falls_back_to_the_column_name(): void
    {
        self::assertSame('id', $this->entry()->keySource('id'));
        self::assertSame('user_id', $this->entry()->keySource('user_id'));
    }

    public function test_key_source_prefers_the_declared_derivation(): void
    {
        $entry = $this->entry(['id' => 'bot_info.id']);

        self::assertSame('bot_info.id', $entry->keySource('id'));
    }

    public function test_key_source_uses_the_derivation_only_for_the_named_column(): void
    {
        $entry = $this->entry(['id' => 'bot_info.id']);

        self::assertSame('user_id', $entry->keySource('user_id'));
    }

    public function test_an_explicit_key_is_carried(): void
    {
        $entry = $this->entry(null, ['account_id', 'id']);

        self::assertSame(['account_id', 'id'], $entry->key);
    }
}
