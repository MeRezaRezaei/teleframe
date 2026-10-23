<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Schema;

use MeRezaRezaei\Teleframe\Schema\Generator\TlCanon;
use PHPUnit\Framework\TestCase;

final class TlCanonKillsTest extends TestCase
{
    public function test_colon_bytes_becomes_colon_string(): void
    {
        self::assertSame('foo:string bar', TlCanon::normalize('foo:bytes bar'));
    }

    public function test_semicolon_is_removed(): void
    {
        self::assertSame('ab', TlCanon::normalize('a;b'));
    }

    public function test_outer_whitespace_is_trimmed(): void
    {
        self::assertSame('x', TlCanon::normalize('  x  '));
    }

    public function test_conditional_bytes_becomes_conditional_string(): void
    {
        self::assertSame('foo?string bar', TlCanon::normalize('foo?bytes bar'));
    }

    public function test_braces_are_removed(): void
    {
        self::assertSame('abc', TlCanon::normalize('a{b}c'));
    }

    public function test_angle_brackets_become_spaces(): void
    {
        self::assertSame('a b c', TlCanon::normalize('a<b>c'));
    }

    public function test_hex_id_inserts_separating_space(): void
    {
        self::assertSame('x y', TlCanon::normalize('x#abc y'));
    }

    public function test_valid_hex_id_is_stripped(): void
    {
        self::assertSame('x y', TlCanon::normalize('x #abc y'));
    }

    public function test_hex_id_with_trailing_space_only(): void
    {
        self::assertSame('', TlCanon::normalize('#abc '));
    }

    public function test_hex_id_without_trailing_space_is_not_stripped(): void
    {
        self::assertSame('#abc', TlCanon::normalize('#abc'));
    }

    public function test_hex_id_without_hex_digits_is_not_stripped(): void
    {
        self::assertSame('#', TlCanon::normalize('# '));
    }

    public function test_no_hash_input_is_unchanged(): void
    {
        self::assertSame('abc def', TlCanon::normalize('abc def'));
    }

    public function test_flag_true_param_is_stripped_when_not_first(): void
    {
        self::assertSame('a', TlCanon::normalize('a x:flags.0?true'));
    }

    public function test_flag_true_param_first_token_is_kept(): void
    {
        self::assertSame('x:flags.0?true y', TlCanon::normalize('x:flags.0?true y'));
    }

    public function test_multiple_flag_true_params_break_vs_continue(): void
    {
        self::assertSame('a y', TlCanon::normalize('a x:flags.0?true y z:flags.1?true'));
    }

    public function test_empty_named_flag_param_is_not_stripped(): void
    {
        self::assertSame('a :flags.0?true', TlCanon::normalize('a :flags.0?true'));
    }

    public function test_non_digit_flag_type_is_not_stripped(): void
    {
        self::assertSame('a x:flags.x?true', TlCanon::normalize('a x:flags.x?true'));
    }

    public function test_non_flag_token_return_removal(): void
    {
        self::assertSame('a x:flags.0ZZZZZ', TlCanon::normalize('a x:flags.0ZZZZZ'));
    }

    public function test_invalid_name_flag_param_is_not_stripped(): void
    {
        self::assertSame('a a-b:flags.0?true', TlCanon::normalize('a a-b:flags.0?true'));
    }
}
