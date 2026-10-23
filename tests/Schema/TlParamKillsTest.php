<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Schema;

use MeRezaRezaei\Teleframe\Schema\Generator\Model\TlParam;
use PHPUnit\Framework\TestCase;

/**
 * Equivalents (not killable by any assertion):
 * - line45 GreaterThan/LogicalAnd: mutated condition allows q===0 but inner clause requires a dot in empty left, impossible.
 * - line99 DecrementInteger (start 0) / UnwrapSubstr (whole): colon presence is equivalent for brace-wrapped strings.
 * - isLowerName line126 IncrementInteger ($s[1] > 'z'): a first char > 'z' is never in the allowed span, so the function returns false either way.
 */
final class TlParamKillsTest extends TestCase
{
    public function test_is_filler_true(): void
    {
        $p = new TlParam('__generic__', 'int', 'int');
        self::assertTrue($p->isFiller);
        self::assertSame('generic', $p->kind());
        self::assertSame('int', $p->baseType());
        self::assertSame('int', $p->token);
    }

    public function test_is_filler_false_on_mismatched_token(): void
    {
        $p = new TlParam('__generic__', 'int', 'token');
        self::assertFalse($p->isFiller);
    }

    public function test_token_defaults_and_override(): void
    {
        $a = new TlParam('foo', 'int');
        self::assertSame('foo:int', $a->token);
        $b = new TlParam('foo', 'int', 'CUSTOM');
        self::assertSame('CUSTOM', $b->token);
    }

    public function test_conditional_inner_empty_kills_344_345(): void
    {
        $p = new TlParam('p', 'a.1?');
        self::assertNull($p->conditional());
        self::assertSame('a.1?', $p->raw);
    }

    public function test_conditional_no_dot_kills_346(): void
    {
        $p = new TlParam('p', 'a1?X');
        self::assertNull($p->conditional());
    }

    public function test_any_init_false(): void
    {
        self::assertFalse((new TlParam('x', 'int'))->isAny());
        self::assertFalse((new TlParam('x', 'long'))->isAny());
    }

    public function test_bare_percent_branch(): void
    {
        $p = new TlParam('chat', '%Chat');
        self::assertTrue($p->isBare());
        self::assertFalse($p->isAny());
        self::assertSame('Chat', $p->baseType());
        self::assertSame('ref', $p->kind());
    }

    public function test_generic_outer_relaxed_kills_351(): void
    {
        $p = new TlParam('p', 'AB:Type}');
        self::assertSame('ref', $p->kind());
        self::assertSame('AB:Type}', $p->baseType());
    }

    public function test_generic_starts_brace_not_type_kills_352(): void
    {
        $p = new TlParam('p', '{ABCDEFG}');
        self::assertSame('ref', $p->kind());
        self::assertSame('ABCDEFG', $p->baseType());
    }

    public function test_generic_empty_name_kills_353(): void
    {
        $p = new TlParam('p', '{:Type}');
        self::assertSame('ref', $p->kind());
        self::assertSame('{:Type}', $p->baseType());
    }

    public function test_vector_relaxed_start_kills_354(): void
    {
        $p = new TlParam('p', 'AAAAAAAA>');
        self::assertSame('ref', $p->kind());
        self::assertSame('AAAAAAAA>', $p->baseType());
    }

    public function test_vector_empty_inner_kills_355_357_358(): void
    {
        $p = new TlParam('p', 'Vector<>');
        self::assertSame('ref', $p->kind());
        self::assertSame('Vector<>', $p->baseType());
    }

    public function test_vector_single_inner_kills_356(): void
    {
        $p = new TlParam('p', 'Vector<X>');
        self::assertSame('vector', $p->kind());
        self::assertSame('X', $p->baseType());
    }

    public function test_vector_negation_kills_359(): void
    {
        $p = new TlParam('p', 'Vector<X>');
        self::assertSame('vector', $p->kind());
    }

    public function test_stripped_not_start_brace_kills_360(): void
    {
        $p = new TlParam('p', 'Foo}');
        self::assertSame('ref', $p->kind());
        self::assertSame('Foo}', $p->baseType());
    }

    public function test_stripped_not_end_brace_kills_361(): void
    {
        $p = new TlParam('p', '{Foo');
        self::assertSame('ref', $p->kind());
        self::assertSame('{Foo', $p->baseType());
    }

    public function test_stripped_brace_removal_kills_362_363_364_365(): void
    {
        $p = new TlParam('p', '{#}');
        self::assertSame('nat', $p->kind());
        self::assertSame('#', $p->baseType());
    }

    public function test_is_lower_name_digit_start_kills_367(): void
    {
        $p = new TlParam('p', 'a1.2?int');
        self::assertNotNull($p->conditional());
        self::assertSame(['a1', 2], $p->conditional());
    }

    public function test_is_lower_name_a_boundary_kills_368(): void
    {
        $p = new TlParam('p', 'a.1?int');
        self::assertNotNull($p->conditional());
        self::assertSame(['a', 1], $p->conditional());
    }

    public function test_is_lower_name_digit_first_char_kills_369(): void
    {
        $p = new TlParam('p', '1.2?int');
        self::assertNull($p->conditional());
    }

    public function test_is_lower_name_uppercase_two_chars_kills_370_372(): void
    {
        $p = new TlParam('p', 'A1.2?int');
        self::assertNull($p->conditional());
    }

    public function test_is_lower_name_z_boundary_kills_371(): void
    {
        $p = new TlParam('p', 'z.1?int');
        self::assertNotNull($p->conditional());
        self::assertSame(['z', 1], $p->conditional());
    }

    public function test_conditional_inner_increment_kills(): void
    {
        $p = new TlParam('p', 'a.1?XY');
        self::assertSame(['a', 1], $p->conditional());
        self::assertSame('XY', $p->baseType());
    }

    public function test_bare_init_false_kills(): void
    {
        $p = new TlParam('x', 'int');
        self::assertFalse($p->isBare());
    }

    public function test_any_true_on_bang_kills(): void
    {
        $p = new TlParam('query', '!X');
        self::assertTrue($p->isAny());
        self::assertSame('X', $p->baseType());
    }

    public function test_bang_branch_increment_kills(): void
    {
        $p = new TlParam('query', '!XY');
        self::assertTrue($p->isAny());
        self::assertSame('XY', $p->baseType());
    }

    public function test_non_bang_is_any_false_kills(): void
    {
        $p = new TlParam('chat', 'Chat');
        self::assertFalse($p->isAny());
        self::assertSame('Chat', $p->baseType());
    }

    public function test_generic_kind_kills(): void
    {
        $p = new TlParam('p', '{X:Type}');
        self::assertSame('generic', $p->kind());
        self::assertSame('X', $p->baseType());
    }

    public function test_generic_non_alpha_ref_kills(): void
    {
        $p = new TlParam('p', '{1:Type}');
        self::assertSame('ref', $p->kind());
        self::assertSame('{1:Type}', $p->baseType());
    }
}
