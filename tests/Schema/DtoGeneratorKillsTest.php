<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Schema;

use MeRezaRezaei\Teleframe\Schema\Generator\DtoGenerator;
use MeRezaRezaei\Teleframe\Schema\Generator\Model\TlConstructor;
use MeRezaRezaei\Teleframe\Schema\Generator\Model\TlMethod;
use MeRezaRezaei\Teleframe\Schema\Generator\Model\TlParam;
use MeRezaRezaei\Teleframe\Schema\Generator\Model\TlScheme;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * Targeted kill tests for the schema-core mutation slice.
 *
 * The slice's earlier suite parsed `tests/Schema/fixtures/mini.tl`, which happens
 * to be sorted, has no zero-constructor type, no `Vector t` type, no duplicate
 * class name and no parameter of several scalar/ref kinds. Those omissions are
 * exactly the 105 survivors the generator dossier lists, so this file states the
 * behaviours with inputs that can distinguish them.
 *
 * Two survivors are DELIBERATELY left alive and are not testable by behaviour:
 * the `ksort($types)` / `ksort($methods)` removals at
 * src/Schema/Generator/DtoGenerator.php:31 and :45. `generate()` re-sorts the
 * final `$files` map by path and dispatch is per type, so neither ordering can
 * be observed in the emitted output. They are equivalent mutants, recorded here
 * rather than pretended to be killed.
 */
final class DtoGeneratorKillsTest extends TestCase
{
    /** @param list<TlParam> $params */
    private static function ctor(string $name, int $id, array $params, string $result): TlConstructor
    {
        return new TlConstructor($name, $id, $params, $result);
    }

    private static function generate(TlScheme $scheme): array
    {
        return (new DtoGenerator)->generate($scheme);
    }

    /** A scheme with one constructible type, so ref params resolve to a DTO class. */
    private static function withUsableType(): TlScheme
    {
        $scheme = new TlScheme(227);
        $scheme->addConstructor(self::ctor('usable', 1, [], 'Usable'));

        return $scheme;
    }

    public function test_a_type_named_vector_t_is_skipped_even_when_it_has_constructors(): void
    {
        $scheme = new TlScheme(227);
        $scheme->addConstructor(self::ctor('vectorT', 1, [], 'Vector t'));
        $scheme->addConstructor(self::ctor('usable', 2, [], 'Usable'));

        $files = self::generate($scheme);

        self::assertArrayNotHasKey('Types/TlVectorTAbstractData.php', $files);
        self::assertArrayHasKey('Types/TlUsableAbstractData.php', $files);
    }

    public function test_a_type_with_no_constructors_is_skipped(): void
    {
        $scheme = new TlScheme(227);
        $scheme->ensureType('EmptyType');
        $scheme->addConstructor(self::ctor('usable', 1, [], 'Usable'));

        $files = self::generate($scheme);

        // `||` must skip a zero-constructor type on its own; `&&` would emit a
        // base class with an empty DISPATCH map.
        self::assertArrayNotHasKey('Types/TlEmptyTypeAbstractData.php', $files);
        self::assertArrayHasKey('Types/TlUsableAbstractData.php', $files);
    }

    public function test_dispatch_entries_are_sorted_by_constructor_name(): void
    {
        $scheme = new TlScheme(227);
        $scheme->addConstructor(self::ctor('zeta', 1, [], 'Ordered'));
        $scheme->addConstructor(self::ctor('alpha', 2, [], 'Ordered'));
        $scheme->addConstructor(self::ctor('mike', 3, [], 'Ordered'));

        $base = self::generate($scheme)['Types/TlOrderedAbstractData.php'];

        $alpha = strpos($base, "'alpha' =>");
        $mike = strpos($base, "'mike' =>");
        $zeta = strpos($base, "'zeta' =>");
        self::assertIsInt($alpha);
        self::assertIsInt($mike);
        self::assertIsInt($zeta);
        self::assertTrue($alpha < $mike && $mike < $zeta, 'DISPATCH must follow ksort($ctors)');
    }

    public function test_a_class_generated_twice_is_refused(): void
    {
        $scheme = new TlScheme(227);
        $scheme->addConstructor(self::ctor('foo.bar', 1, [], 'Foo'));
        $scheme->addMethod(new TlMethod('foo.bar', 2, [], 'Foo'));

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('naming collision (data class): TlFooBarData generated twice');

        self::generate($scheme);
    }

    public function test_every_scalar_and_national_type_maps_to_its_php_type(): void
    {
        $scheme = self::withUsableType();
        $scheme->addConstructor(self::ctor('allParams', 2, [
            new TlParam('integer', 'int'),
            new TlParam('longone', 'long'),
            new TlParam('hashmark', '#'),
            new TlParam('text', 'string'),
            new TlParam('blob', 'bytes'),
            new TlParam('ratio', 'double'),
            new TlParam('small', 'int128'),
            new TlParam('large', 'int256'),
            new TlParam('flag', 'true'),
        ], 'AllParams'));

        $dto = self::generate($scheme)['Types/AllParamsData.php'];

        self::assertStringContainsString('    public int $integer,', $dto);
        self::assertStringContainsString('    public int $longone,', $dto);
        self::assertStringContainsString('    public int $hashmark,', $dto);
        self::assertStringContainsString('    public string $text,', $dto);
        self::assertStringContainsString('    public string $blob,', $dto);
        self::assertStringContainsString('    public float $ratio,', $dto);
        self::assertStringContainsString('    public string $small,', $dto);
        self::assertStringContainsString('    public string $large,', $dto);
        self::assertStringContainsString('    public bool $flag,', $dto);
    }

    public function test_a_vector_param_is_an_array_and_a_conditional_vector_is_nullable(): void
    {
        $scheme = new TlScheme(227);
        $scheme->addConstructor(self::ctor('vec', 1, [
            new TlParam('items', 'Vector<int>'),
            new TlParam('maybe', 'flags.2?Vector<int>'),
        ], 'Vec'));

        $dto = self::generate($scheme)['Types/VecData.php'];

        self::assertStringContainsString('    public array $items,', $dto);
        self::assertStringContainsString('    public ?array $maybe,', $dto);
    }

    public function test_a_ref_param_resolves_only_when_the_target_is_constructible(): void
    {
        $scheme = self::withUsableType();
        $scheme->ensureType('EmptyType');
        $scheme->addConstructor(self::ctor('refs', 2, [
            new TlParam('known', 'Usable'),
            new TlParam('emptyType', 'EmptyType'),
            new TlParam('unknown', 'NotInScheme'),
            new TlParam('object', 'Object'),
            new TlParam('wrapped', 'Vector<Usable>'),
            new TlParam('anything', '!Usable'),
            new TlParam('optional', 'flags.0?Usable'),
        ], 'Refs'));

        $dto = self::generate($scheme)['Types/RefsData.php'];

        self::assertStringContainsString(
            '    public \MeRezaRezaei\Teleframe\Schema\Generated\Data\Types\TlUsableAbstractData $known,',
            $dto
        );
        self::assertStringContainsString('    public mixed $emptyType,', $dto);
        self::assertStringContainsString('    public mixed $unknown,', $dto);
        self::assertStringContainsString('    public mixed $object,', $dto);
        self::assertStringContainsString('    public array $wrapped,', $dto);
        self::assertStringContainsString('    public mixed $anything,', $dto);
        self::assertStringContainsString(
            '    public ?\MeRezaRezaei\Teleframe\Schema\Generated\Data\Types\TlUsableAbstractData $optional,',
            $dto
        );
    }

    public function test_a_ref_param_inside_a_method_is_mixed_because_no_scheme_is_passed(): void
    {
        $scheme = self::withUsableType();
        $scheme->addMethod(new TlMethod('help.thing', 3, [
            new TlParam('target', 'Usable'),
            new TlParam('count', 'int'),
        ], 'Usable'));

        $dto = self::generate($scheme)['Methods/TlHelpThingData.php'];

        self::assertStringContainsString('    public mixed $target,', $dto);
        self::assertStringContainsString('    public int $count,', $dto);
    }

    public function test_generic_filler_and_non_identifier_params_are_not_properties(): void
    {
        $scheme = self::withUsableType();
        $scheme->addConstructor(self::ctor('shape', 2, [
            new TlParam('__generic__', 'T', 'T'),
            new TlParam('bad-name', 'int'),
            new TlParam('1digit', 'int'),
            new TlParam('_leading', 'int'),
            new TlParam('ok9', 'int'),
        ], 'Shape'));

        $dto = self::generate($scheme)['Types/ShapeData.php'];

        self::assertStringContainsString('    public int $leading,', $dto);
        self::assertStringContainsString('    public int $ok9,', $dto);
        self::assertStringNotContainsString('generic', $dto);
        self::assertStringNotContainsString('bad-name', $dto);
        self::assertStringNotContainsString('1digit', $dto);
    }

    public function test_flag_bits_are_emitted_only_for_conditional_true_params(): void
    {
        $scheme = new TlScheme(227);
        $scheme->addConstructor(self::ctor('flagged', 1, [
            new TlParam('hidden', 'flags.3?true'),
            new TlParam('label', 'flags.4?string'),
        ], 'Flagged'));

        $dto = self::generate($scheme)['Types/FlaggedData.php'];

        self::assertStringContainsString("        'hidden' => ['flags', 3],", $dto);
        self::assertStringNotContainsString("'label' =>", $dto);
        self::assertStringContainsString('public ?bool $hidden,', $dto);
        self::assertStringContainsString('public ?string $label,', $dto);
    }

    public function test_bytes_docblock_lists_only_scalar_bytes_params(): void
    {
        $scheme = new TlScheme(227);
        $scheme->addConstructor(self::ctor('bytesShape', 1, [
            new TlParam('data', 'bytes'),
            new TlParam('raw', 'flags.0?bytes'),
            new TlParam('__generic__', 'bytes', 'bytes'),
        ], 'BytesShape'));

        $files = self::generate($scheme);
        $dto = $files['Types/BytesShapeData.php'];

        self::assertStringContainsString(
            ' * bytes params carried as base64 strings: data, raw',
            $dto
        );
        self::assertStringNotContainsString('carried as base64 strings: __generic__', $dto);
    }

    public function test_a_constructor_without_bytes_params_has_no_bytes_docblock_line(): void
    {
        $scheme = self::withUsableType();
        $scheme->addConstructor(self::ctor('plain', 2, [new TlParam('count', 'int')], 'Plain'));

        $dto = self::generate($scheme)['Types/PlainData.php'];

        self::assertStringContainsString('/** DTO for plain of Plain.', $dto);
        self::assertStringNotContainsString('bytes params carried', $dto);
    }

    public function test_snake_case_param_names_become_camel_case_properties(): void
    {
        $scheme = self::withUsableType();
        $scheme->addConstructor(self::ctor('camel', 2, [
            new TlParam('user_id', 'int'),
            new TlParam('chat_id', 'int'),
            new TlParam('id', 'int'),
        ], 'Camel'));

        $dto = self::generate($scheme)['Types/CamelData.php'];

        self::assertStringContainsString('    public int $userId,', $dto);
        self::assertStringContainsString('    public int $chatId,', $dto);
        self::assertStringContainsString('    public int $id,', $dto);
        self::assertStringNotContainsString('$user_id', $dto);
        self::assertStringNotContainsString('$chat_id', $dto);
    }

    public function test_method_request_dto_states_the_crc32_and_return_type(): void
    {
        $scheme = new TlScheme(227);
        $scheme->addMethod(new TlMethod('help.getConfig', 0xC4F9186B, [], 'Config'));

        $files = self::generate($scheme);
        $dto = $files['Methods/TlHelpGetConfigData.php'];

        self::assertStringContainsString(
            '/** Request DTO for RPC method help.getConfig (crc32 c4f9186b), returns Config. */',
            $dto
        );
        self::assertStringContainsString("    public const METHOD = 'help.getConfig';", $dto);
        self::assertStringContainsString('    public static function method(): string', $dto);
        self::assertStringContainsString('        return self::METHOD;', $dto);
    }

    public function test_abstract_base_carries_dispatch_and_the_flag_bit_const(): void
    {
        $scheme = new TlScheme(227);
        $scheme->addConstructor(self::ctor('one', 1, [new TlParam('ok', 'flags.1?true')], 'Union'));

        $base = self::generate($scheme)['Types/TlUnionAbstractData.php'];

        self::assertStringContainsString('abstract class TlUnionAbstractData extends Data', $base);
        self::assertStringContainsString(
            "'one' => \\MeRezaRezaei\\Teleframe\\Schema\\Generated\\Data\\Types\\OneData::class,",
            $base
        );
        self::assertStringContainsString(' * Union DTO base for TL type Union.', $base);
        self::assertStringContainsString("        \$class = static::DISPATCH[\$payload['_']]", $base);
        self::assertStringContainsString(
            "            ?? throw new \\InvalidArgumentException('Unknown constructor ' . \$payload['_'] . ' for Union');",
            $base
        );
        self::assertStringContainsString('            if (array_key_exists($name, $payload)) {', $base);
        self::assertStringContainsString('            $bits = $class::TL_FLAG_BITS[$name] ?? null;', $base);
        self::assertStringContainsString('                $payload[$name] = (bool) ($word >> $bits[1] & 1);', $base);
        self::assertStringContainsString('    private static function tlWireKey(string $name): string', $base);
        self::assertStringContainsString("            \$out .= \$i > 0 && \$ch >= 'A' && \$ch <= 'Z' ? '_' . strtolower(\$ch) : \$ch;", $base);
    }

    public function test_output_is_independent_of_constructor_insertion_order(): void
    {
        $first = new TlScheme(227);
        $first->addConstructor(self::ctor('zeta', 1, [new TlParam('b', 'int')], 'Zz'));
        $first->addConstructor(self::ctor('alpha', 2, [new TlParam('a', 'int')], 'Zz'));
        $first->addConstructor(self::ctor('last', 3, [], 'Aa'));

        $second = new TlScheme(227);
        $second->addConstructor(self::ctor('last', 3, [], 'Aa'));
        $second->addConstructor(self::ctor('alpha', 2, [new TlParam('a', 'int')], 'Zz'));
        $second->addConstructor(self::ctor('zeta', 1, [new TlParam('b', 'int')], 'Zz'));

        self::assertSame(self::generate($first), self::generate($second));
    }
}
