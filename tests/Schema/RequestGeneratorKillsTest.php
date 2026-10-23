<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Schema;

use MeRezaRezaei\Teleframe\DataCore\Declaration\DataDeclaration;
use MeRezaRezaei\Teleframe\DataCore\Declaration\DeclarationRegistry;
use MeRezaRezaei\Teleframe\DataCore\Declaration\Constraint\Required;
use MeRezaRezaei\Teleframe\DataCore\Declaration\Field;
use MeRezaRezaei\Teleframe\Schema\Generator\Model\TlScheme;
use MeRezaRezaei\Teleframe\Schema\Generator\Naming;
use MeRezaRezaei\Teleframe\Schema\Generator\RequestGenerator;
use MeRezaRezaei\Teleframe\Schema\Generator\TlParser;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * Equivalents (one line each):
 * line 45: $kinds value set to false; consumers use isset on keys, false is non-null so isset stays true.
 * line 108: removing early return recomputes an identical curated set; output unchanged.
 * line 131: curated-methods.json contains only non-empty strings, so || vs && never changes the filtered set.
 * line 134: $set[$name] = false; isset on keys only, value never read.
 * line 135: $set[Naming::pascal($name)] = false; same as above.
 */

final class RequestGeneratorKillsTest extends TestCase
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

        return (new RequestGenerator($registry))->generate(self::scheme());
    }

    private static function biz(string $name, array $fields): DataDeclaration
    {
        $assoc = [];
        foreach ($fields as $f) {
            $assoc[$f->name] = $f;
        }

        return new DataDeclaration($name, 'core:'.$name, 'desc', $assoc);
    }

    private static function tl(string $name, array $fields): DataDeclaration
    {
        $assoc = [];
        foreach ($fields as $f) {
            $assoc[$f->name] = $f;
        }

        return new DataDeclaration($name, 'tl-mirror:'.$name, 'desc', $assoc);
    }

    private static function field(string $name, array $constraints): Field
    {
        return new Field($name, 'int', $constraints, true);
    }

    private static function peerField(): Field
    {
        return new Field('peer_id', 'int', [], true);
    }

    public function test_class_name_and_file_name(): void
    {
        $files = self::generate([self::biz('Foo', [self::peerField(), self::field('x', [new Required])])]);
        self::assertArrayHasKey('FooRequest.php', $files);
        $c = $files['FooRequest.php'];
        self::assertStringContainsString('final class FooRequest', $c);
    }

    public function test_doc_comment_carries_name(): void
    {
        $files = self::generate([self::biz('Foo', [self::peerField(), self::field('x', [new Required])])]);
        $c = $files['FooRequest.php'];
        self::assertStringContainsString('/** Request for Foo — web leg and stage leg validate identically. */', $c);
    }

    public function test_use_validator_statement(): void
    {
        $files = self::generate([self::biz('Foo', [self::peerField(), self::field('x', [new Required])])]);
        $c = $files['FooRequest.php'];
        self::assertStringContainsString('use MeRezaRezaei\\Teleframe\\Schema\\Generated\\Validators\\FooValidator;', $c);
    }

    public function test_extends_stage_form_request(): void
    {
        $files = self::generate([self::biz('Foo', [self::peerField(), self::field('x', [new Required])])]);
        $c = $files['FooRequest.php'];
        self::assertStringContainsString('final class FooRequest extends StageFormRequest', $c);
    }

    public function test_rules_returns_validator_rules(): void
    {
        $files = self::generate([self::biz('Foo', [self::peerField(), self::field('x', [new Required])])]);
        $c = $files['FooRequest.php'];
        self::assertStringContainsString('        return FooValidator::rules();', $c);
    }

    public function test_authorize_true(): void
    {
        $files = self::generate([self::biz('Foo', [self::peerField(), self::field('x', [new Required])])]);
        $c = $files['FooRequest.php'];
        self::assertStringContainsString('        return true;', $c);
    }

    public function test_ksort_output_keys_sorted(): void
    {
        $a = self::biz('Zeta', [self::peerField(), self::field('x', [new Required])]);
        $b = self::biz('Alpha', [self::peerField(), self::field('x', [new Required])]);
        $files = self::generate([$a, $b]);
        $keys = array_keys($files);
        self::assertSame(['AlphaRequest.php', 'ZetaRequest.php'], $keys);
    }

    public function test_more_than_one_file_returned(): void
    {
        $a = self::biz('Alpha', [self::peerField(), self::field('x', [new Required])]);
        $b = self::biz('Beta', [self::peerField(), self::field('x', [new Required])]);
        $files = self::generate([$a, $b]);
        self::assertCount(2, $files);
    }

    public function test_duplicate_class_names_throw(): void
    {
        $this->expectException(RuntimeException::class);
        $a = self::biz('foo_bar', [self::peerField(), self::field('x', [new Required])]);
        $b = self::biz('foo.bar', [self::peerField(), self::field('x', [new Required])]);
        self::generate([$a, $b]);
    }

    public function test_deterministic(): void
    {
        $decl = self::biz('Foo', [self::peerField(), self::field('x', [new Required])]);
        self::assertSame(self::generate([$decl]), self::generate([$decl]));
    }

    // curated / tl-mirror paths

    public function test_curated_mtproto_name_emits_request(): void
    {
        $decl = self::tl('messages.sendMessage', [self::field('x', [new Required])]);
        $files = self::generate([$decl]);
        self::assertArrayHasKey('MessagesSendMessageRequest.php', $files);
    }

    public function test_curated_both_sections_emit_both(): void
    {
        $a = self::tl('messages.sendMessage', [self::field('x', [new Required])]);
        $b = self::tl('sendMessage', [self::field('x', [new Required])]);
        $files = self::generate([$a, $b]);
        self::assertArrayHasKey('MessagesSendMessageRequest.php', $files);
        self::assertArrayHasKey('SendMessageRequest.php', $files);
    }

    public function test_empty_name_not_curated(): void
    {
        $decl = self::tl('', [self::field('x', [new Required])]);
        $files = self::generate([$decl]);
        self::assertArrayNotHasKey('Request.php', $files);
    }

    public function test_disallowed_then_allowed_does_not_break_loop(): void
    {
        $disallowed = self::tl('NotCurated', [self::field('x', [new Required])]);
        $allowed = self::biz('Bar', [self::peerField(), self::field('x', [new Required])]);
        $files = self::generate([$disallowed, $allowed]);
        self::assertArrayHasKey('BarRequest.php', $files);
    }

    public function test_non_first_curated_name_emits(): void
    {
        $decl = self::tl('sendMessage', [self::field('x', [new Required])]);
        $files = self::generate([$decl]);
        self::assertArrayHasKey('SendMessageRequest.php', $files);
    }

    public function test_no_validate_then_allowed_does_not_break_loop(): void
    {
        $noValidate = self::biz('NoValidate', [self::peerField()]);
        $allowed = self::biz('Bar', [self::peerField(), self::field('x', [new Required])]);
        $files = self::generate([$noValidate, $allowed]);
        self::assertArrayHasKey('BarRequest.php', $files);
    }

    public function test_no_request_then_allowed_does_not_break_loop(): void
    {
        $noRequest = self::biz('NoRequest', [self::field('x', [new Required])]);
        $allowed = self::biz('Bar', [self::peerField(), self::field('x', [new Required])]);
        $files = self::generate([$noRequest, $allowed]);
        self::assertArrayHasKey('BarRequest.php', $files);
        self::assertArrayNotHasKey('NoRequestRequest.php', $files);
    }

    public function test_request_only_not_emitted(): void
    {
        $decl = self::biz('RequestOnly', [self::peerField()]);
        $files = self::generate([$decl]);
        self::assertArrayNotHasKey('RequestOnlyRequest.php', $files);
    }

    public function test_curated_two_names_both_emit_for_slice(): void
    {
        $a = self::tl('messages.sendMessage', [self::field('x', [new Required])]);
        $b = self::tl('sendMessage', [self::field('x', [new Required])]);
        $files = self::generate([$a, $b]);
        self::assertArrayHasKey('MessagesSendMessageRequest.php', $files);
        self::assertArrayHasKey('SendMessageRequest.php', $files);
    }
}
