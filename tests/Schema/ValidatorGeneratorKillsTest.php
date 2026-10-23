<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Schema;

use MeRezaRezaei\Teleframe\DataCore\Declaration\Constraint\DefaultValue;
use MeRezaRezaei\Teleframe\DataCore\Declaration\Constraint\Integer;
use MeRezaRezaei\Teleframe\DataCore\Declaration\Constraint\Required;
use MeRezaRezaei\Teleframe\DataCore\Declaration\Constraint\StringValue;
use MeRezaRezaei\Teleframe\DataCore\Declaration\DataDeclaration;
use MeRezaRezaei\Teleframe\DataCore\Declaration\DeclarationRegistry;
use MeRezaRezaei\Teleframe\DataCore\Declaration\Field;
use MeRezaRezaei\Teleframe\Schema\Generator\Model\TlScheme;
use MeRezaRezaei\Teleframe\Schema\Generator\TlParser;
use MeRezaRezaei\Teleframe\Schema\Generator\ValidatorGenerator;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class ValidatorGeneratorKillsTest extends TestCase
{
    private static ?TlScheme $scheme = null;

    private static function scheme(): TlScheme
    {
        if (self::$scheme === null) {
            self::$scheme = TlParser::parseFile(__DIR__.'/fixtures/mini.tl', 0, strict: true);
        }

        return self::$scheme;
    }

    /** @param list<DataDeclaration> $declarations */
    private static function generate(array $declarations): array
    {
        $registry = DeclarationRegistry::fromDeclarations($declarations);

        return (new ValidatorGenerator($registry))->generate(self::scheme());
    }

    private static function biz(string $name, array $fields): DataDeclaration
    {
        return new DataDeclaration($name, 'core:'.$name, 'desc', $fields);
    }

    private static function field(string $name, array $constraints): Field
    {
        return new Field($name, 'int', $constraints, true);
    }

    public function test_class_name_and_file_name(): void
    {
        $files = self::generate([self::biz('Foo', [self::field('x', [new Required])])]);
        self::assertArrayHasKey('FooValidator.php', $files);
        $c = $files['FooValidator.php'];
        self::assertStringContainsString('final class FooValidator', $c);
    }

    public function test_doc_comment_carries_name_and_source(): void
    {
        $files = self::generate([self::biz('Foo', [self::field('x', [new Required])])]);
        $c = $files['FooValidator.php'];
        self::assertStringContainsString('/** Validator for Foo (derived from core:Foo by ValidatorGenerator). */', $c);
    }

    public function test_use_stage_validator_statement(): void
    {
        $files = self::generate([self::biz('Foo', [self::field('x', [new Required])])]);
        $c = $files['FooValidator.php'];
        self::assertStringContainsString('use MeRezaRezaei\\Teleframe\\Stage\\StageValidator;', $c);
    }

    public function test_body_contains_validate_method(): void
    {
        $files = self::generate([self::biz('Foo', [self::field('x', [new Required])])]);
        $c = $files['FooValidator.php'];
        self::assertStringContainsString('public static function validate(array $data): array', $c);
    }

    public function test_multi_field_rule_map_all_fields(): void
    {
        $decl = self::biz('Foo', [
            self::field('a', [new Required, new Integer(1, 5)]),
            new Field('bb', 'string', [new Required, new StringValue(2, 10)], true),
            new Field('c', 'int', [], true),
        ]);
        $files = self::generate([$decl]);
        $c = $files['FooValidator.php'];
        self::assertStringContainsString("            'a'  => ['required', 'integer', 'between:1,5'],", $c);
        self::assertStringContainsString("            'bb' => ['required', 'string', 'min:2', 'max:10'],", $c);
        self::assertStringContainsString("            'c'  => [],", $c);
    }

    public function test_default_value_drops_sometimes_keeps_rest(): void
    {
        $decl = self::biz('Foo', [
            new Field('priority', 'int', [new DefaultValue(5), new Integer(0, 255)], true),
        ]);
        $files = self::generate([$decl]);
        $c = $files['FooValidator.php'];
        self::assertStringContainsString("'priority' => ['integer', 'between:0,255'],", $c);
        self::assertStringNotContainsString('sometimes', $c);
    }

    public function test_multi_rule_constraint_keeps_all_rules(): void
    {
        $decl = self::biz('Foo', [
            self::field('x', [new Integer(1, 5)]),
        ]);
        $files = self::generate([$decl]);
        $c = $files['FooValidator.php'];
        self::assertStringContainsString("'x' => ['integer', 'between:1,5'],", $c);
    }

    public function test_empty_constraint_field_returns_empty_rules(): void
    {
        // Already covered by multi-field; this pins fieldRules empty path.
        $decl = self::biz('Foo', [
            new Field('x', 'int', [], true),
        ]);
        // No validate obligation => not emitted. Use a second field with constraints.
        $decl = self::biz('Foo', [
            new Field('x', 'int', [], true),
            new Field('y', 'int', [new Required], true),
        ]);
        $files = self::generate([$decl]);
        self::assertArrayHasKey('FooValidator.php', $files);
        self::assertStringContainsString("'x' => [],", $files['FooValidator.php']);
    }

    public function test_no_constraints_declaration_not_emitted(): void
    {
        $decl = self::biz('Foo', [
            new Field('x', 'int', [], true),
        ]);
        $files = self::generate([$decl]);
        self::assertSame([], $files);
    }

    public function test_duplicate_class_names_throw(): void
    {
        $this->expectException(RuntimeException::class);
        $a = self::biz('foo_bar', [self::field('x', [new Required])]);
        $b = self::biz('foo.bar', [self::field('x', [new Required])]);
        self::generate([$a, $b]);
    }

    public function test_ksort_output_keys_sorted(): void
    {
        $a = self::biz('Zeta', [self::field('x', [new Required])]);
        $b = self::biz('Alpha', [self::field('x', [new Required])]);
        $files = self::generate([$a, $b]);
        $keys = array_keys($files);
        self::assertSame(['AlphaValidator.php', 'ZetaValidator.php'], $keys);
    }

    public function test_more_than_one_file_returned(): void
    {
        $a = self::biz('Alpha', [self::field('x', [new Required])]);
        $b = self::biz('Beta', [self::field('x', [new Required])]);
        $files = self::generate([$a, $b]);
        self::assertCount(2, $files);
    }

    // curated / tl-mirror paths

    public function test_curated_mtproto_name_emits_validator(): void
    {
        $decl = new DataDeclaration('messages.sendMessage', 'tl-mirror:messages.sendMessage', 'desc', [
            new Field('x', 'int', [new Required], true),
        ]);
        $files = self::generate([$decl]);
        self::assertArrayHasKey('MessagesSendMessageValidator.php', $files);
    }

    public function test_curated_both_sections_emit_both(): void
    {
        $a = new DataDeclaration('messages.sendMessage', 'tl-mirror:messages.sendMessage', 'desc', [
            new Field('x', 'int', [new Required], true),
        ]);
        $b = new DataDeclaration('sendMessage', 'tl-mirror:sendMessage', 'desc', [
            new Field('x', 'int', [new Required], true),
        ]);
        $files = self::generate([$a, $b]);
        self::assertArrayHasKey('MessagesSendMessageValidator.php', $files);
        self::assertArrayHasKey('SendMessageValidator.php', $files);
    }

    public function test_empty_name_not_curated(): void
    {
        $decl = new DataDeclaration('', 'tl-mirror:', 'desc', [
            new Field('x', 'int', [new Required], true),
        ]);
        $files = self::generate([$decl]);
        self::assertArrayNotHasKey('Validator.php', $files);
    }

    public function test_disallowed_then_allowed_does_not_break_loop(): void
    {
        $disallowed = new DataDeclaration('NotCurated', 'tl-mirror:NotCurated', 'desc', [
            new Field('x', 'int', [new Required], true),
        ]);
        $allowed = self::biz('Bar', [self::field('x', [new Required])]);
        $files = self::generate([$disallowed, $allowed]);
        self::assertArrayHasKey('BarValidator.php', $files);
    }

    public function test_no_validate_then_allowed_does_not_break_loop(): void
    {
        $noValidate = self::biz('NoValidate', [new Field('x', 'int', [], true)]);
        $allowed = self::biz('Bar', [self::field('x', [new Required])]);
        $files = self::generate([$noValidate, $allowed]);
        self::assertArrayHasKey('BarValidator.php', $files);
    }

    public function test_non_first_curated_name_emits(): void
    {
        $decl = new DataDeclaration('sendMessage', 'tl-mirror:sendMessage', 'desc', [
            new Field('x', 'int', [new Required], true),
        ]);
        $files = self::generate([$decl]);
        self::assertArrayHasKey('SendMessageValidator.php', $files);
    }

    public function test_deterministic(): void
    {
        $decl = self::biz('Foo', [self::field('x', [new Required])]);
        self::assertSame(self::generate([$decl]), self::generate([$decl]));
    }
}
