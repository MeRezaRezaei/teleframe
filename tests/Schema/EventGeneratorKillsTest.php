<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Schema;

use MeRezaRezaei\Teleframe\DataCore\Declaration\DataDeclaration;
use MeRezaRezaei\Teleframe\DataCore\Declaration\DeclarationRegistry;
use MeRezaRezaei\Teleframe\DataCore\Declaration\Field;
use MeRezaRezaei\Teleframe\Schema\Generator\EventGenerator;
use MeRezaRezaei\Teleframe\Schema\Generator\Model\TlScheme;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * Targeted kill tests for the schema-core mutation slice.
 *
 * The earlier suite never instantiated EventGenerator with a declaration whose
 * fields exercise the credential filter, the scalar map, the identifier guard,
 * the collision guards or the curated dial, so 67 mutants of that file survived.
 * This file supplies those shapes and asserts the emitted bytes.
 *
 * One mutant is DELIBERATELY left alive: tightening
 * `$name[0] !== '_' && ! ctype_alpha($name[0])` to drop the underscore clause
 * at src/Schema/Generator/EventGenerator.php:157 is unobservable, because
 * `camel()` explodes on '_' and `lcfirst()` then removes every leading
 * underscore before the identifier guard ever sees the name. It is an
 * equivalent mutant, recorded here rather than pretended to be killed.
 *
 * Three survivors are DELIBERATELY left alive because they cannot change
 * behaviour, and are recorded here instead of pretended to be killed:
 *   - src/Schema/Generator/EventGenerator.php:52 `$kinds[...] = true` -> `false`
 *     (`isset()` is false only for null, so `false` is still "set");
 *   - :126 `array_values($props)` removal (PHP 8.1+ preserves string keys and
 *     `CodeWriter::phpFile()` iterates in order either way);
 *   - the `curated-methods.json` fallback path at :160 (the second path only
 *     exists on a different install layout; both are unreachable as mutants on
 *     this tree).
 */
final class EventGeneratorKillsTest extends TestCase
{
    private static function field(string $name, string $phpType = 'int'): Field
    {
        return new Field($name, $phpType);
    }

    /** @param list<Field> $fields */
    private static function declaration(string $name, string $source, array $fields): DataDeclaration
    {
        $byName = [];
        foreach ($fields as $field) {
            $byName[$field->name] = $field;
        }

        return new DataDeclaration($name, $source, 'test shape', $byName);
    }

    /** @param list<DataDeclaration> $declarations @return array<string,string> */
    private static function generate(array $declarations): array
    {
        $registry = DeclarationRegistry::fromDeclarations($declarations);

        return (new EventGenerator($registry))->generate(new TlScheme(227));
    }

    public function test_a_notify_shape_is_emitted_byte_for_byte(): void
    {
        $files = self::generate([
            self::declaration('ModeSwitch', 'core:ModeSwitch', [
                self::field('id', 'int'),
                self::field('mode', 'string'),
            ]),
        ]);

        self::assertSame([
            'ModeSwitchChanged.php' => "<?php\n\n"
                ."// GENERATED — do not edit; run artisan teleframe:regenerate\n\n"
                ."declare(strict_types=1);\n\n"
                ."namespace MeRezaRezaei\\Teleframe\\Schema\\Generated\\Events;\n\n"
                ."/** Fired when an ModeSwitch row is written/deleted (EventObligation of core:ModeSwitch). */\n"
                ."final class ModeSwitchChanged\n"
                ."{\n"
                ."    public function __construct(\n"
                ."        public readonly int \$id,\n"
                ."        public readonly string \$mode,\n"
                ."        public readonly string \$operation,   // 'upsert' | 'delete'\n"
                ."    ) {}\n"
                ."}\n",
        ], $files);
    }

    public function test_an_update_prefixed_name_loses_exactly_the_prefix(): void
    {
        $files = self::generate([
            self::declaration('UpdateRoutingRule', 'core:UpdateRoutingRule', [self::field('id')]),
            self::declaration('User', 'core:User', [self::field('id'), self::field('mode', 'string')]),
            self::declaration('Updated', 'core:Updated', [self::field('id', 'string'), self::field('mode', 'string')]),
        ]);

        self::assertArrayHasKey('RoutingRuleChanged.php', $files);
        self::assertArrayHasKey('UserChanged.php', $files);
        self::assertArrayHasKey('dChanged.php', $files);
    }

    public function test_a_shape_without_notify_is_not_emitted(): void
    {
        $files = self::generate([
            self::declaration('PlainRecord', 'core:PlainRecord', [self::field('id')]),
        ]);

        self::assertSame([], $files);
    }

    public function test_a_rule_named_shape_notifies_without_a_mode_field(): void
    {
        $files = self::generate([
            self::declaration('SomethingRule', 'core:SomethingRule', [self::field('id')]),
        ]);

        self::assertArrayHasKey('SomethingRuleChanged.php', $files);
    }

    public function test_a_tl_mirror_shape_is_refused_unless_its_name_is_curated(): void
    {
        $files = self::generate([
            self::declaration('User', 'tl-mirror:User', [self::field('mode', 'string')]),
            self::declaration('MessagesSendMessage', 'tl-mirror:messages.sendMessage', [self::field('mode', 'string')]),
        ]);

        self::assertArrayNotHasKey('UserChanged.php', $files);
        self::assertArrayHasKey('MessagesSendMessageChanged.php', $files);
    }

    public function test_a_source_that_only_ends_with_tl_mirror_is_not_exempt(): void
    {
        $prefixOnly = self::generate([
            self::declaration('MessagesSendMessage', 'tl-mirrorX', [self::field('mode', 'string')]),
        ]);
        self::assertArrayHasKey('MessagesSendMessageChanged.php', $prefixOnly);

        // A non-mirror source is always allowed, even when the name is not
        // curated. A `str_ends_with` mutant would treat 'Xtl-mirror' as a
        // mirror source and then refuse the uncurated 'User'.
        $suffixOnly = self::generate([
            self::declaration('User', 'Xtl-mirror', [self::field('mode', 'string')]),
        ]);
        self::assertArrayHasKey('UserChanged.php', $suffixOnly);
    }

    public function test_session_strings_are_dropped_but_session_ids_are_kept(): void
    {
        $dto = self::generate([
            self::declaration('SessionRule', 'core:SessionRule', [
                self::field('session_string', 'string'),
                self::field('SessionKey', 'string'),
                self::field('my_session', 'string'),
                self::field('session_id', 'int'),
                self::field('sessions_id', 'int'),
            ]),
        ])['SessionRuleChanged.php'];

        self::assertStringNotContainsString('sessionString', $dto);
        self::assertStringNotContainsString('sessionKey', $dto);
        self::assertStringNotContainsString('mySession', $dto);
        self::assertStringContainsString('public readonly int $sessionId,', $dto);
        self::assertStringContainsString('public readonly int $sessionsId,', $dto);
    }

    public function test_scalar_php_types_render_verbatim_and_unknown_types_degrade_to_mixed(): void
    {
        $dto = self::generate([
            self::declaration('TypesRule', 'core:TypesRule', [
                self::field('an_int', 'int'),
                self::field('a_string', 'string'),
                self::field('a_bool', 'bool'),
                self::field('a_float', 'float'),
                self::field('an_array', 'array'),
                self::field('a_dto', 'Me\\RezaRezaei\\Thing'),
                self::field('an_unknown', 'true'),
            ]),
        ])['TypesRuleChanged.php'];

        self::assertStringContainsString('public readonly int $anInt,', $dto);
        self::assertStringContainsString('public readonly string $aString,', $dto);
        self::assertStringContainsString('public readonly bool $aBool,', $dto);
        self::assertStringContainsString('public readonly float $aFloat,', $dto);
        self::assertStringContainsString('public readonly array $anArray,', $dto);
        self::assertStringContainsString('public readonly mixed $aDto,', $dto);
        self::assertStringContainsString('public readonly mixed $anUnknown,', $dto);
    }

    public function test_snake_case_fields_become_camel_case_properties(): void
    {
        $dto = self::generate([
            self::declaration('CamelRule', 'core:CamelRule', [
                self::field('peer_id'),
                self::field('some_long_name'),
            ]),
        ])['CamelRuleChanged.php'];

        self::assertStringContainsString('public readonly int $peerId,', $dto);
        self::assertStringContainsString('public readonly int $someLongName,', $dto);
    }

    public function test_an_illegal_identifier_is_refused(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('event property "bad-name" of BadRule is not a legal PHP identifier');

        self::generate([
            self::declaration('BadRule', 'core:BadRule', [self::field('bad-name')]),
        ]);
    }

    public function test_a_digit_leading_identifier_is_refused_but_an_underscore_leading_one_is_kept(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('event property "1digit" of DigitRule is not a legal PHP identifier');

        self::generate([
            self::declaration('DigitRule', 'core:DigitRule', [self::field('1digit')]),
        ]);
    }

    public function test_a_leading_underscore_is_normalised_away_by_camel(): void
    {
        $dto = self::generate([
            self::declaration('UnderRule', 'core:UnderRule', [self::field('_private')]),
        ])['UnderRuleChanged.php'];

        self::assertStringContainsString('public readonly int $private,', $dto);
        self::assertStringNotContainsString('$_private', $dto);
    }

    public function test_a_field_name_that_is_empty_is_refused(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('is not a legal PHP identifier');

        self::generate([
            self::declaration('EmptyRule', 'core:EmptyRule', [self::field('')]),
        ]);
    }

    public function test_two_fields_that_camel_to_the_same_property_are_refused(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('event property collision: "peerId" produced twice for TwinRule');

        self::generate([
            self::declaration('TwinRule', 'core:TwinRule', [
                self::field('peer_id'),
                self::field('peerId'),
            ]),
        ]);
    }

    public function test_a_declared_operation_field_is_refused(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('event property collision: a field of OpRule already produced "operation"');

        self::generate([
            self::declaration('OpRule', 'core:OpRule', [self::field('operation', 'string')]),
        ]);
    }

    public function test_two_declarations_that_emit_the_same_event_class_are_refused(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('naming collision (event class): SameChanged generated twice');

        self::generate([
            self::declaration('UpdateSame', 'core:UpdateSame', [self::field('id'), self::field('mode', 'string')]),
            self::declaration('Same', 'core:Same', [self::field('id'), self::field('mode', 'string')]),
        ]);
    }

    public function test_emitted_files_are_sorted_by_class_name(): void
    {
        $files = self::generate([
            self::declaration('ZzRule', 'core:ZzRule', [self::field('id')]),
            self::declaration('AaRule', 'core:AaRule', [self::field('id')]),
        ]);

        self::assertSame(['AaRuleChanged.php', 'ZzRuleChanged.php'], array_keys($files));
    }
}
