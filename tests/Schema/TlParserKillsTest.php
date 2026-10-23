<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Schema;

use MeRezaRezaei\Teleframe\Schema\Generator\TlParseException;
use MeRezaRezaei\Teleframe\Schema\Generator\TlParser;
use MeRezaRezaei\Teleframe\Tests\Support\TempTree;
use PHPUnit\Framework\TestCase;

final class TlParserKillsTest extends TestCase
{
    public function test_parse_file_default_layer_from_comment(): void
    {
        $s = TlParser::parseFile(__DIR__.'/fixtures/mini.tl');
        self::assertSame(227, $s->layer);
    }

    public function test_parse_string_default_layer_from_comment(): void
    {
        $s = TlParser::parseString("// LAYER 227\n");
        self::assertSame(227, $s->layer);
    }

    public function test_parse_file_defaults_to_lenient_crc_recording(): void
    {
        $tree = new TempTree;
        try {
            $path = $tree->make('tlparser-kills').'/bogus.tl';
            file_put_contents($path, "---types---\nbogus#00000001 id:long = User;\n");
            $s = TlParser::parseFile($path);
            self::assertArrayHasKey('bogus', $s->crcMismatches);
        } finally {
            $tree->cleanup();
        }
    }

    public function test_definition_line_is_trimmed(): void
    {
        $s = TlParser::parseString("   foo = Bar;\n", 227);
        self::assertArrayHasKey('foo', $s->types()['Bar']->constructors());
    }

    public function test_comment_line_is_trimmed(): void
    {
        $s = TlParser::parseString("   // LAYER 227\n", 0);
        self::assertSame(227, $s->layer);
    }

    public function test_marker_without_trailing_equals_is_not_skipped(): void
    {
        $this->expectException(TlParseException::class);
        TlParser::parseString("===123456\n", 227);
    }

    public function test_valid_section_marker_is_skipped(): void
    {
        $s = TlParser::parseString("===123===\n", 227);
        self::assertSame(0, $s->counts()['constructors']);
    }

    public function test_error_line_number_is_one_based(): void
    {
        try {
            TlParser::parseString("\nbad line\n", 227);
        } catch (TlParseException $e) {
            self::assertStringContainsString(':2:', $e->getMessage());

            return;
        }
        self::fail('expected exception');
    }

    public function test_layer_scan_continues_past_blank_lines(): void
    {
        $s = TlParser::parseString("\n// LAYER 227\n", 0);
        self::assertSame(227, $s->layer);
    }

    public function test_layer_comment_without_space_after_slashes(): void
    {
        $s = TlParser::parseString("//LAYER 227\n", 0);
        self::assertSame(227, $s->layer);
    }

    public function test_layer_requires_space_after_layer_keyword(): void
    {
        $s = TlParser::parseString("// LAYER227\n", 0);
        self::assertSame(0, $s->layer);
    }

    public function test_layer_rejects_trailing_garbage(): void
    {
        $s = TlParser::parseString("// LAYER 227x\n", 0);
        self::assertSame(0, $s->layer);
    }

    public function test_no_layer_comment_defaults_to_zero(): void
    {
        $s = TlParser::parseString('', 0);
        self::assertSame(0, $s->layer);
    }

    public function test_crc_mismatch_lenient_by_default(): void
    {
        $s = TlParser::parseString("---types---\nbogus#00000001 id:long = User;\n", 227);
        self::assertArrayHasKey('bogus', $s->crcMismatches);
    }

    public function test_missing_semicolon_throws(): void
    {
        $this->expectException(TlParseException::class);
        TlParser::parseString("---types---\nfoo = Bar\n", 227);
    }

    public function test_leading_spaces_in_definition_are_trimmed(): void
    {
        $s = TlParser::parseString("  foo = Bar;\n", 227);
        self::assertArrayHasKey('foo', $s->types()['Bar']->constructors());
    }

    public function test_trailing_spaces_in_result_type_are_trimmed(): void
    {
        $s = TlParser::parseString("---types---\nfoo = Bar ;\n", 227);
        self::assertArrayHasKey('foo', $s->types()['Bar']->constructors());
    }

    public function test_bad_param_token_throws_when_not_generic(): void
    {
        $this->expectException(TlParseException::class);
        $this->expectExceptionMessage('bad param token');
        TlParser::parseString("---types---\nfoo xyz = Bar;\n", 227);
    }

    public function test_generic_arg_enables_bare_filler_param(): void
    {
        $s = TlParser::parseString("---types---\nfoo#0 {X:Type} bar = Bar;\n", 227);
        self::assertCount(2, $s->types()['Bar']->constructors()['foo']->allParams());
    }

    public function test_generic_arg_does_not_stop_param_parsing(): void
    {
        $s = TlParser::parseString("---types---\nfoo#0 {X:Type} msg_id:long = Bar;\n", 227);
        self::assertArrayHasKey('msg_id', $s->types()['Bar']->constructors()['foo']->params());
    }

    public function test_param_type_with_colon_is_preserved(): void
    {
        $s = TlParser::parseString("---types---\nfoo p:a:b = Bar;\n", 227);
        $p = $s->types()['Bar']->constructors()['foo']->params()['p'];
        self::assertSame('a:b', $p->baseType());
    }

    public function test_empty_param_name_throws(): void
    {
        $this->expectException(TlParseException::class);
        $this->expectExceptionMessage('bad param token');
        TlParser::parseString("---types---\nfoo :int = Bar;\n", 227);
    }

    public function test_lone_hash_param_is_generic_filler(): void
    {
        $s = TlParser::parseString("---types---\nfoo#0 # = Bar;\n", 227);
        self::assertCount(1, $s->types()['Bar']->constructors()['foo']->allParams());
    }

    public function test_invalid_bare_param_token_throws(): void
    {
        $this->expectException(TlParseException::class);
        $this->expectExceptionMessage('bad param token');
        TlParser::parseString("---types---\nfoo xyz = Bar;\n", 227);
    }

    public function test_filler_param_does_not_stop_parsing(): void
    {
        $s = TlParser::parseString("---types---\nfoo#0 # x:int = Bar;\n", 227);
        self::assertArrayHasKey('x', $s->types()['Bar']->constructors()['foo']->params());
    }

    public function test_idless_constructor_skips_crc_in_strict_mode(): void
    {
        $s = TlParser::parseString("---types---\nfoo = Bar;\n", 227, strict: true);
        self::assertArrayHasKey('foo', $s->types()['Bar']->constructors());
    }

    public function test_constructor_migrates_between_result_types(): void
    {
        $tl = "---types---\nfoo = Bar;\nqux = Baz;\nfoo = Baz;\n";
        $s = TlParser::parseString($tl, 227);
        self::assertArrayNotHasKey('foo', $s->types()['Bar']->constructors());
    }

    public function test_hash_without_hex_id_is_not_parsed_as_id(): void
    {
        $this->expectException(TlParseException::class);
        $this->expectExceptionMessage('missing or bad');
        TlParser::parseString("---types---\nfoo# xyz = Bar;\n", 227);
    }

    public function test_single_char_constructor_name_accepted(): void
    {
        $s = TlParser::parseString("---types---\na = Bar;\n", 227);
        self::assertArrayHasKey('a', $s->types()['Bar']->constructors());
    }

    public function test_constructor_name_first_letter_must_be_lowercase(): void
    {
        $this->expectException(TlParseException::class);
        $this->expectExceptionMessage('missing or bad');
        TlParser::parseString("---types---\nFoo#0 = Bar;\n", 227);
    }

    public function test_result_type_must_start_with_letter(): void
    {
        $this->expectException(TlParseException::class);
        $this->expectExceptionMessage('bad result type');
        TlParser::parseString("---types---\nfoo = 1Bar;\n", 227);
    }

    public function test_vector_result_type_requires_closing_bracket(): void
    {
        $this->expectException(TlParseException::class);
        $this->expectExceptionMessage('bad result type');
        TlParser::parseString("---types---\nfoo = Vector<Bar;\n", 227);
    }

    public function test_vector_result_type_inner_type_name(): void
    {
        $this->expectException(TlParseException::class);
        $this->expectExceptionMessage('bad result type');
        TlParser::parseString("---types---\nfoo = Vector<1Bar>;\n", 227);
    }

    public function test_vector_result_type_single_char_inner(): void
    {
        $s = TlParser::parseString("---types---\nfoo = Vector<X>;\n", 227);
        self::assertArrayHasKey('foo', $s->types()['Vector<X>']->constructors());
    }

    public function test_generic_arg_recognized(): void
    {
        $s = TlParser::parseString("---types---\nfoo#0 {X:Type} = Bar;\n", 227);
        $c = $s->types()['Bar']->constructors()['foo'];
        self::assertArrayHasKey('X', $c->params());
        self::assertSame('generic', $c->params()['X']->kind());
    }

    public function test_non_braced_generic_looking_token_is_not_generic(): void
    {
        $s = TlParser::parseString("---types---\nfoo ABC:Type} = Bar;\n", 227);
        self::assertArrayHasKey('ABC', $s->types()['Bar']->constructors()['foo']->params());
    }

    public function test_generic_arg_requires_closing_type_marker(): void
    {
        $s = TlParser::parseString("---types---\nfoo {X:Type = Bar;\n", 227);
        self::assertArrayHasKey('{X', $s->types()['Bar']->constructors()['foo']->params());
    }

    public function test_layer_scan_stops_on_break_mutation(): void
    {
        $s = TlParser::parseString("// LAYER\n// LAYER 227\n", 0);
        self::assertSame(227, $s->layer);
    }

    public function test_lowercase_only_name_rejects_uppercase_first(): void
    {
        $this->expectException(TlParseException::class);
        $this->expectExceptionMessage('missing or bad');
        TlParser::parseString("---types---\nFoo = Bar;\n", 227);
    }

    // Equivalent / unreachable mutants (no test possible):
    // 753: C || D == C because ctype_digit('') is false, so equivalent.
    // 756: $line !== '' && D == middle !== '' && D because D implies non-empty middle, so equivalent.
    // 770: eq+2 vs eq+3 differs only by a leading space that trim() removes, so equivalent.
    // 772: name empty already throws at isLowerName check before line 113, unreachable.
    // 786,787: hexdec returns int for 8-digit ids, so the (int) cast is redundant, equivalent.
    // 788: +0 vs +1 differs only by a leading space that trim() removes, so equivalent.
    // 789: dropping trim on paramStr leaves only skippable empty tokens, so equivalent.
    // 754,755: offset changes only the redundant !== '' guard; ctype_digit guard already implies non-empty, equivalent.
    // 756: $line !== '' && D == middle !== '' && D because D implies non-empty middle, equivalent.
    // 769: outer trim already removed leading spaces, so lhs trim is redundant, equivalent.
    // 770: eq+2 vs eq+3 differs only by a leading space that trim() removes, equivalent.
    // 772,64646ad: name empty already throws at isLowerName check before line 113, unreachable.
    // 786,787: hexdec returns int for 8-digit ids, so the (int) cast is redundant, equivalent.
    // 788: +0 vs +1 differs only by a leading space that trim() removes, equivalent.
    // 789: dropping trim on paramStr leaves only skippable empty tokens, equivalent.
    // 793: >= 8 vs > 8 only affects length 8 with empty inner, which isTypeName rejects anyway, equivalent.
    // 9e66fee: empty name cannot reach isLowerName because outer trim strips leading spaces, unreachable.
    // ba446af: killed by test_parse_file_defaults_to_lenient_crc_recording (the parseFile default must stay lenient).
    // d30f65f: parseDefinition is private and parseString always passes strict, unreachable.
    // 4eb8042,1909e97: sp+0 vs sp+1 and trim removal only change skippable empty tokens, equivalent.
}
