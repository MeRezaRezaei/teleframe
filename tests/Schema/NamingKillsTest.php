<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Schema;

use MeRezaRezaei\Teleframe\Schema\Generator\Model\TlParam;
use MeRezaRezaei\Teleframe\Schema\Generator\Naming;
use PHPUnit\Framework\TestCase;

/**
 * Kill tests for src/Schema/Generator/Naming.php.
 *
 * Equivalents (not killable):
 *  - dbType MatchArmRemoval 'long'/'#' arms: default arm returns the same value.
 *  - cast MatchArmRemoval 'int'/'long'/'#' arms: default arm returns the same value.
 *  - assertUnique TrueValue ($seen[$n]=false): isset() treats a false value as present.
 */
final class NamingKillsTest extends TestCase
{
    public function test_classify_type_exact_is_public_and_entity(): void
    {
        self::assertSame(
            ['domain' => 'users', 'is_entity' => true],
            Naming::classifyType('User'),
        );
        self::assertSame(
            ['domain' => 'messages', 'is_entity' => true],
            Naming::classifyType('MessageService'),
        );
    }

    public function test_classify_type_namespace_is_not_entity(): void
    {
        self::assertSame(
            ['domain' => 'updates', 'is_entity' => false],
            Naming::classifyType('updates.state'),
        );
        self::assertSame(
            ['domain' => 'stories', 'is_entity' => false],
            Naming::classifyType('stories.item'),
        );
    }

    public function test_classify_type_unknown_returns_null(): void
    {
        self::assertNull(Naming::classifyType('Foo'));
        self::assertNull(Naming::classifyType('updates'));
    }

    public function test_classify_constructor_override(): void
    {
        self::assertSame(
            ['domain' => 'channels', 'is_entity' => true],
            Naming::classifyConstructor('channel', 'Chat'),
        );
        self::assertSame(
            ['domain' => 'channels', 'is_entity' => true],
            Naming::classifyConstructor('channelForbidden', 'Chat'),
        );
    }

    public function test_classify_constructor_falls_through(): void
    {
        self::assertSame(
            ['domain' => 'users', 'is_entity' => true],
            Naming::classifyConstructor('foo', 'User'),
        );
        self::assertSame(
            ['domain' => 'updates', 'is_entity' => false],
            Naming::classifyConstructor('foo', 'updates.bar'),
        );
    }

    public function test_domain_model_names_sorted(): void
    {
        self::assertSame(
            ['channel_participants', 'channels', 'chats', 'dialogs', 'documents', 'messages', 'photos', 'sticker_sets', 'stories', 'updates', 'users', 'wallpapers'],
            Naming::domainModelNames(),
        );
    }

    public function test_domain_model_known_and_fallback(): void
    {
        self::assertSame('TlUser', Naming::domainModel('users'));
        self::assertSame('TlStory', Naming::domainModel('stories'));
        self::assertSame('TlFoo', Naming::domainModel('foo'));
        self::assertSame('TlFooBar', Naming::domainModel('foo_bars'));
    }

    public function test_db_type_exception_message(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('param "p" is a vector/generic — use tl_data JSONB, not a column');
        Naming::dbType(new TlParam('p', 'Vector<UserStatus>'));
    }

    public function test_snake_camel_boundaries(): void
    {
        self::assertSame('b_a', Naming::snake('BA'));
        self::assertSame('a_z', Naming::snake('aZ'));
        self::assertSame('a_b_c', Naming::snake('ABC'));
    }

    public function test_db_type_precision_default(): void
    {
        self::assertSame('numeric', Naming::dbType(new TlParam('p', 'int128')));
        self::assertSame('numeric', Naming::dbType(new TlParam('p', 'int256')));
        self::assertSame('numeric(39,0)', Naming::dbType(new TlParam('p', 'int128'), precision: true));
        self::assertSame('numeric(78,0)', Naming::dbType(new TlParam('p', 'int256'), precision: true));
    }

    public function test_db_type_scalar_does_not_throw(): void
    {
        self::assertSame('integer', Naming::dbType(new TlParam('p', 'int')));
        self::assertSame('bigint', Naming::dbType(new TlParam('p', 'long')));
    }

    public function test_db_types_and_casts(): void
    {
        $map = [
            ['int', 'integer', 'int'],
            ['long', 'bigint', 'int'],
            ['int128', 'numeric', 'string'],
            ['int256', 'numeric', 'string'],
            ['double', 'double', 'float'],
            ['string', 'text', 'string'],
            ['bytes', 'binary', 'string'],
            ['#', 'bigint', 'int'],
            ['true', 'boolean', 'bool'],
        ];
        foreach ($map as [$tl, $db, $cast]) {
            self::assertSame($db, Naming::dbType(new TlParam('p', $tl)), "dbType for {$tl}");
            self::assertSame($cast, Naming::cast(new TlParam('p', $tl)), "cast for {$tl}");
        }
        self::assertSame('numeric(39,0)', Naming::dbType(new TlParam('p', 'int128'), precision: true));
        self::assertSame('numeric(78,0)', Naming::dbType(new TlParam('p', 'int256'), precision: true));
        self::assertSame('bigint', Naming::dbType(new TlParam('p', 'User')));
        self::assertSame('int', Naming::cast(new TlParam('p', 'User')));
    }

    public function test_db_type_unknown_default(): void
    {
        self::assertSame('bigint', Naming::dbType(new TlParam('p', 'User')));
    }

    public function test_cast_unknown_default(): void
    {
        self::assertSame('int', Naming::cast(new TlParam('p', 'User')));
    }
}
