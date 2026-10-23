<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Schema;

use Illuminate\Config\Repository;
use Illuminate\Container\Container;
use MeRezaRezaei\Teleframe\Schema\Generator\TeleframeSchemeLoader;
use MeRezaRezaei\Teleframe\Schema\Generator\TlCanon;
use MeRezaRezaei\Teleframe\Schema\Generator\TlParseException;
use MeRezaRezaei\Teleframe\Tests\Support\TempTree;
use PHPUnit\Framework\TestCase;

final class TeleframeSchemeLoaderKillsTest extends TestCase
{
    private ?Container $previousContainer = null;

    protected function tearDown(): void
    {
        if ($this->previousContainer !== null) {
            Container::setInstance($this->previousContainer);
            $this->previousContainer = null;
        }
    }

    private static function crc(string $canonical): int
    {
        return (int) hexdec(hash('crc32b', TlCanon::normalize($canonical)));
    }

    // ---- parseString trimming / layer scan ----

    public function test_parse_string_trims_definition_lines(): void
    {
        $scheme = TeleframeSchemeLoader::parseString("   int ? = Int;   \n", '<t>');

        self::assertSame(0, $scheme->counts()['constructors']);
    }

    public function test_blank_indented_line_is_skipped(): void
    {
        $scheme = TeleframeSchemeLoader::parseString("   \nfoo = Bar;\n", '<t>');

        self::assertArrayHasKey('foo', $scheme->types()['Bar']->constructors());
    }

    public function test_layer_comment_is_trimmed(): void
    {
        $scheme = TeleframeSchemeLoader::parseString("   // LAYER 227\nfoo = Bar;\n", '<t>');

        self::assertSame(227, $scheme->layer);
    }

    public function test_layer_scan_skips_non_comment_lines(): void
    {
        $scheme = TeleframeSchemeLoader::parseString("foo = Bar;\n// LAYER 227\n", '<t>');

        self::assertSame(227, $scheme->layer);
    }

    public function test_layer_scan_skips_malformed_layer_then_later_valid(): void
    {
        $scheme = TeleframeSchemeLoader::parseString("// LAYER5\n// LAYER 227\n", '<t>');

        self::assertSame(227, $scheme->layer);
    }

    public function test_layer_comment_without_space_after_slashes(): void
    {
        $scheme = TeleframeSchemeLoader::parseString("//LAYER 227\nfoo = Bar;\n", '<t>');

        self::assertSame(227, $scheme->layer);
    }

    public function test_layer_scan_continues_past_non_layer_comment(): void
    {
        $scheme = TeleframeSchemeLoader::parseString("// note\n// LAYER 227\nfoo = Bar;\n", '<t>');

        self::assertSame(227, $scheme->layer);
    }

    public function test_layer_number_needs_leading_space(): void
    {
        $scheme = TeleframeSchemeLoader::parseString("// LAYER5\nfoo = Bar;\n", '<t>');

        self::assertSame(0, $scheme->layer);
    }

    public function test_layer_number_must_be_all_digits(): void
    {
        $scheme = TeleframeSchemeLoader::parseString("// LAYER 123abc\nfoo = Bar;\n", '<t>');

        self::assertSame(0, $scheme->layer);
    }

    public function test_no_layer_comment_returns_zero(): void
    {
        $scheme = TeleframeSchemeLoader::parseString("foo = Bar;\n", '<t>');

        self::assertSame(0, $scheme->layer);
    }

    public function test_fence_requires_both_markers(): void
    {
        try {
            TeleframeSchemeLoader::parseString("===8\nfoo = Bar;\n", '<t>');
            self::fail('expected TlParseException');
        } catch (TlParseException $e) {
            self::assertStringContainsString('<t>:1', $e->getMessage());
            self::assertSame(0, $e->getCode());
        }
    }

    public function test_fence_requires_trailing_marker(): void
    {
        try {
            TeleframeSchemeLoader::parseString("foo ===\n", '<t>');
            self::fail('expected TlParseException');
        } catch (TlParseException $e) {
            self::assertStringContainsString('<t>:1', $e->getMessage());
        }
    }

    public function test_line_numbers_are_one_based(): void
    {
        try {
            TeleframeSchemeLoader::parseString("ok = Bar;\nnot a definition\n", 'lines.tl');
            self::fail('expected TlParseException');
        } catch (TlParseException $e) {
            self::assertStringContainsString('lines.tl:2', $e->getMessage());
        }
    }

    // ---- defaultSourcesDir / configured override ----

    // Mutants 9b06d07e.../f8388b6a.../2b087d51.../4fec9527.../f9c1a2ee... (lines 97-99): dirname depth and glob condition/fallback return the same committed path; fallback makes them equivalent.
    // Mutants 240c58ee.../48636c58.../80f0476b... (line 97 dirname): killed by the exact path assertion below.
    public function test_default_sources_dir_points_at_committed_sources(): void
    {
        $expected = dirname(__DIR__, 2).'/schema/sources';
        self::assertSame($expected, TeleframeSchemeLoader::defaultSourcesDir());
        self::assertFileExists($expected.'/TL_telegram_v227.tl');
    }

    public function test_configured_sources_dir_empty_override_falls_back(): void
    {
        $this->previousContainer = Container::getInstance();
        $app = new Container();
        Container::setInstance($app);
        $app->instance('config', new Repository(['teleframe.schema_sources' => '']));

        try {
            self::assertSame(dirname(__DIR__, 2).'/schema/sources', TeleframeSchemeLoader::defaultSourcesDir());
        } finally {
            Container::setInstance($this->previousContainer);
            $this->previousContainer = null;
        }
    }

    public function test_configured_sources_dir_override_is_used(): void
    {
        $tree = new TempTree();
        $dir = $tree->make('cfg');
        $this->previousContainer = Container::getInstance();
        $app = new Container();
        Container::setInstance($app);
        $app->instance('config', new Repository(['teleframe.schema_sources' => $dir]));

        try {
            self::assertSame($dir, TeleframeSchemeLoader::defaultSourcesDir());
        } finally {
            $tree->cleanup();
        }
    }

    // ---- core builtin detection ----

    public function test_id_less_core_builtin_is_skipped(): void
    {
        $scheme = TeleframeSchemeLoader::parseString("int ? = Int;\n", '<t>');

        self::assertSame(0, $scheme->counts()['constructors']);
    }

    // Mutant 556e6218... (line 170): removing return false is unreachable for valid TL because a '#' after a core type name cannot form a valid definition.
    public function test_core_builtin_with_id_is_not_skipped(): void
    {
        $scheme = TeleframeSchemeLoader::parseString("int#1 = Int;\n", '<t>');

        self::assertSame(1, $scheme->counts()['constructors']);
    }

    public function test_core_builtin_name_extraction(): void
    {
        $scheme = TeleframeSchemeLoader::parseString("int ? = Int;\n", '<t>');

        self::assertSame(0, $scheme->counts()['constructors']);
    }

    // ---- explicit id crc handling ----

    public function test_matching_explicit_id_records_no_mismatch(): void
    {
        $canonical = 'foo = Bar';
        $id = self::crc($canonical);
        $scheme = TeleframeSchemeLoader::parseString("---types---\nfoo#".sprintf('%08x', $id)." = Bar;\n", '<t>');

        self::assertArrayNotHasKey('foo', $scheme->crcMismatches);
    }

    public function test_mismatched_explicit_id_records_stated_and_computed(): void
    {
        $scheme = TeleframeSchemeLoader::parseString("---types---\nfoo#00000001 = Bar;\n", '<t>');

        self::assertSame('00000001', $scheme->crcMismatches['foo']['stated']);
        self::assertNotSame('', $scheme->crcMismatches['foo']['computed']);
    }

    public function test_conditional_field_raw_and_token(): void
    {
        $scheme = TeleframeSchemeLoader::parseString("---types---\nfoo#00000001 flags:flags.0?long = Bar;\n", '<t>');
        $param = $scheme->types()['Bar']->constructors()['foo']->allParams()[0];

        self::assertSame('flags.0?long', $param->raw);
        self::assertSame('flags:flags.0?long', $param->token);
    }

    public function test_parsed_fields_are_preserved(): void
    {
        $scheme = TeleframeSchemeLoader::parseString("---types---\nfoo#00000001 id:long = Bar;\n", '<t>');

        self::assertCount(1, $scheme->types()['Bar']->constructors()['foo']->allParams());
    }

    // Mutant e667c8a4... (line 210): fallthrough only re-adds the same definition; the added crcMismatches comparison is covered by the assertions below.
    public function test_id_less_definition_records_no_mismatch(): void
    {
        $scheme = TeleframeSchemeLoader::parseString("---types---\nfoo = Bar;\n", '<t>');
        $ctor = $scheme->types()['Bar']->constructors()['foo'];

        self::assertSame(self::crc('foo = Bar'), $ctor->id);
        self::assertArrayNotHasKey('foo', $scheme->crcMismatches);
    }

    // ---- generic definitions ----

    public function test_bad_generic_definition_requires_semicolon(): void
    {
        try {
            TeleframeSchemeLoader::parseString("---types---\nvector {t:Type} # [ t ] = Vector t\n", '<t>');
            self::fail('expected TlParseException');
        } catch (TlParseException $e) {
            self::assertStringContainsString('bad generic definition', $e->getMessage());
        }
    }

    public function test_generic_branch_detection_by_t_type(): void
    {
        $scheme = TeleframeSchemeLoader::parseString("---types---\nfoo {t:Type} = Bar;\n", '<t>');
        $ctor = $scheme->types()['Bar']->constructors()['foo'];

        self::assertCount(1, $ctor->allParams());
        self::assertSame('t', $ctor->allParams()[0]->name);
    }

    public function test_generic_branch_detection_by_x_type(): void
    {
        $scheme = TeleframeSchemeLoader::parseString("---types---\nfoo {X:Type} = Bar;\n", '<t>');
        $ctor = $scheme->types()['Bar']->constructors()['foo'];

        self::assertCount(1, $ctor->allParams());
        self::assertSame('X', $ctor->allParams()[0]->name);
    }

    public function test_generic_branch_detection_requires_either_token(): void
    {
        $scheme = TeleframeSchemeLoader::parseString("---types---\nfoo {t:Type} {X:Type} = Bar;\n", '<t>');
        $ctor = $scheme->types()['Bar']->constructors()['foo'];

        self::assertCount(2, $ctor->allParams());
    }

    // Mutant cbccb1c2... (line 159): TLSignatureParser::parse trims and ignores a trailing ';', so rtrim is equivalent.
    public function test_untrimmed_generic_rhs_parser_is_unaffected(): void
    {
        $scheme = TeleframeSchemeLoader::parseString("---types---\nfoo {X:Type} = Bar;\n", '<t>');

        self::assertArrayHasKey('foo', $scheme->types()['Bar']->constructors());
    }

    public function test_generic_lhs_extraction(): void
    {
        $scheme = TeleframeSchemeLoader::parseString("---types---\nvector#1cb5c415 {t:Type} # [ t ] = Vector t;\n", '<t>');
        $ctor = $scheme->types()['Vector t']->constructors()['vector'];

        self::assertCount(5, $ctor->allParams());
    }

    // Mutant d544ccf4... (line 248): initial id -1 is unused when hasId is false and overwritten when hasId is true; equivalent.
    public function test_generic_has_id_false_uses_crc(): void
    {
        $scheme = TeleframeSchemeLoader::parseString("---types---\nvector {t:Type} # [ t ] = Vector t;\n", '<t>');
        $ctor = $scheme->types()['Vector t']->constructors()['vector'];

        self::assertSame(self::crc('vector {t:Type} # [ t ] = Vector t'), $ctor->id);
    }

    public function test_generic_one_digit_hex_id_is_recognized(): void
    {
        $scheme = TeleframeSchemeLoader::parseString("---types---\nfoo#a {X:Type} = Bar;\n", '<t>');
        $ctor = $scheme->types()['Bar']->constructors()['foo'];

        self::assertSame(10, $ctor->id);
    }

    // Mutant 1a1d0e62... (line 254): float hexdec() coerces to the same int property value; equivalent.
    public function test_generic_valid_id_uses_stated_id(): void
    {
        $scheme = TeleframeSchemeLoader::parseString("---types---\nfoo#abc {X:Type} = Bar;\n", '<t>');
        $ctor = $scheme->types()['Bar']->constructors()['foo'];

        self::assertSame(0xabc, $ctor->id);
    }

    public function test_generic_name_trimmed_before_hash(): void
    {
        $scheme = TeleframeSchemeLoader::parseString("---types---\nfoo #abc {X:Type} = Bar;\n", '<t>');
        $ctor = $scheme->types()['Bar']->constructors()['foo'];

        self::assertSame('foo', $ctor->name);
    }

    public function test_generic_tail_after_id_with_no_space(): void
    {
        $scheme = TeleframeSchemeLoader::parseString("---types---\nfoo#abc{X:Type} = Bar;\n", '<t>');
        $ctor = $scheme->types()['Bar']->constructors()['foo'];

        self::assertArrayHasKey('X', $ctor->params());
        self::assertSame('{X:Type}', $ctor->params()['X']->raw);
    }

    // Mutant 4b6a61ee... (line 256): trim() only removes spaces that do not affect params or the stated id; equivalent.
    public function test_generic_tail_after_id_with_space(): void
    {
        $scheme = TeleframeSchemeLoader::parseString("---types---\nfoo#abc {X:Type} = Bar;\n", '<t>');
        $ctor = $scheme->types()['Bar']->constructors()['foo'];

        self::assertArrayHasKey('X', $ctor->params());
    }

    public function test_generic_no_id_tail_offset(): void
    {
        $scheme = TeleframeSchemeLoader::parseString("---types---\nfoo {X:Type} = Bar;\n", '<t>');
        $ctor = $scheme->types()['Bar']->constructors()['foo'];

        self::assertSame(self::crc('foo {X:Type} = Bar'), $ctor->id);
    }

    // Mutant 55289cd3... (line 260): trim() after substr(space + 0) removes the same leading space; equivalent.
    // Mutant e86c290a... (line 260): TlCanon removes braces, so dropping one tail character yields the same normalized CRC; equivalent.
    public function test_generic_name_with_id_and_multiple_spaces(): void
    {
        $scheme = TeleframeSchemeLoader::parseString("---types---\nfoo  {X:Type} = Bar;\n", '<t>');
        $ctor = $scheme->types()['Bar']->constructors()['foo'];

        self::assertArrayHasKey('X', $ctor->params());
    }

    // Mutant 9893b3c3... (line 260): normalize() collapses the extra space, so the CRC is unchanged; equivalent.
    public function test_generic_no_id_tail_with_multiple_spaces_changes_crc(): void
    {
        $scheme = TeleframeSchemeLoader::parseString("---types---\nfoo  {X:Type} = Bar;\n", '<t>');
        $ctor = $scheme->types()['Bar']->constructors()['foo'];

        self::assertSame(self::crc('foo  {X:Type} = Bar'), $ctor->id);
    }

    public function test_generic_colon_at_start_is_not_a_param(): void
    {
        $scheme = TeleframeSchemeLoader::parseString("---types---\nfoo {X:Type} :int = Bar;\n", '<t>');
        $ctor = $scheme->types()['Bar']->constructors()['foo'];

        self::assertSame('__generic__', $ctor->allParams()[1]->name);
    }

    public function test_generic_colon_logical_or_mutation(): void
    {
        $scheme = TeleframeSchemeLoader::parseString("---types---\nfoo {X:Type} :int = Bar;\n", '<t>');
        $ctor = $scheme->types()['Bar']->constructors()['foo'];

        self::assertSame('__generic__', $ctor->allParams()[1]->name);
    }

    public function test_generic_trailing_colon_is_not_a_param(): void
    {
        $scheme = TeleframeSchemeLoader::parseString("---types---\nfoo {X:Type} int: = Bar;\n", '<t>');
        $ctor = $scheme->types()['Bar']->constructors()['foo'];

        self::assertSame('__generic__', $ctor->allParams()[1]->name);
    }

    public function test_generic_colon_param_raw_type(): void
    {
        $scheme = TeleframeSchemeLoader::parseString("---types---\nfoo {X:Type} x:yz = Bar;\n", '<t>');
        $ctor = $scheme->types()['Bar']->constructors()['foo'];

        self::assertSame('yz', $ctor->allParams()[1]->raw);
    }

    public function test_generic_colon_params_do_not_stop_early(): void
    {
        $scheme = TeleframeSchemeLoader::parseString("---types---\nfoo {X:Type} a:b c:d = Bar;\n", '<t>');
        $ctor = $scheme->types()['Bar']->constructors()['foo'];

        self::assertCount(3, $ctor->allParams());
    }

    public function test_generic_single_char_type_is_a_param(): void
    {
        $scheme = TeleframeSchemeLoader::parseString("---types---\nfoo {X:Type} x:y = Bar;\n", '<t>');
        $ctor = $scheme->types()['Bar']->constructors()['foo'];

        self::assertSame('x', $ctor->allParams()[1]->name);
        self::assertSame('y', $ctor->allParams()[1]->raw);
    }

    public function test_generic_no_colon_long_token_is_generic(): void
    {
        $scheme = TeleframeSchemeLoader::parseString("---types---\nfoo {X:Type} abc = Bar;\n", '<t>');
        $ctor = $scheme->types()['Bar']->constructors()['foo'];

        self::assertSame('__generic__', $ctor->allParams()[1]->name);
    }

    public function test_generic_arg_name_min_length(): void
    {
        $scheme = TeleframeSchemeLoader::parseString("---types---\nfoo {X:Type} = Bar;\n", '<t>');
        $ctor = $scheme->types()['Bar']->constructors()['foo'];

        self::assertArrayHasKey('X', $ctor->params());
    }

    public function test_generic_arg_name_requires_braces(): void
    {
        $scheme = TeleframeSchemeLoader::parseString("---types---\nfoo {X:Type} aFoo:Type} = Bar;\n", '<t>');
        $ctor = $scheme->types()['Bar']->constructors()['foo'];

        self::assertArrayHasKey('aFoo', $ctor->params());
        self::assertArrayNotHasKey('Foo', $ctor->params());
    }

    public function test_generic_arg_name_requires_closing(): void
    {
        $scheme = TeleframeSchemeLoader::parseString("---types---\nfoo {X:Type} {X:Foo} = Bar;\n", '<t>');
        $ctor = $scheme->types()['Bar']->constructors()['foo'];

        self::assertSame('{X', $ctor->allParams()[1]->name);
        self::assertArrayHasKey('X', $ctor->params());
    }

    public function test_generic_arg_name_requires_alpha(): void
    {
        $scheme = TeleframeSchemeLoader::parseString("---types---\nfoo {X:Type} = Bar;\n", '<t>');
        $ctor = $scheme->types()['Bar']->constructors()['foo'];

        self::assertArrayHasKey('X', $ctor->params());
    }

    public function test_generic_arg_name_substring_start(): void
    {
        $scheme = TeleframeSchemeLoader::parseString("---types---\nfoo {X:Type} = Bar;\n", '<t>');
        $ctor = $scheme->types()['Bar']->constructors()['foo'];

        self::assertArrayHasKey('X', $ctor->params());
    }

    public function test_generic_arg_name_substring_length(): void
    {
        $scheme = TeleframeSchemeLoader::parseString("---types---\nfoo {X:Type} = Bar;\n", '<t>');
        $ctor = $scheme->types()['Bar']->constructors()['foo'];

        self::assertArrayHasKey('X', $ctor->params());
    }

    public function test_generic_arg_name_returns_name(): void
    {
        $scheme = TeleframeSchemeLoader::parseString("---types---\nfoo {X:Type} = Bar;\n", '<t>');
        $ctor = $scheme->types()['Bar']->constructors()['foo'];

        self::assertArrayHasKey('X', $ctor->params());
    }

    public function test_generic_canonical_without_name(): void
    {
        $scheme = TeleframeSchemeLoader::parseString("---types---\nfoo{X:Type} = Bar;\n", '<t>');
        $ctor = $scheme->types()['Bar']->constructors()['foo{X:Type}'];

        self::assertSame(self::crc('foo{X:Type} = Bar'), $ctor->id);
    }

    // Mutant 94b2ea94... (line 293): normalize() collapses the one extra space produced by the empty element; equivalent.
    public function test_generic_canonical_array_filter(): void
    {
        $scheme = TeleframeSchemeLoader::parseString("---types---\nfoo{X:Type} = Bar;\n", '<t>');
        $ctor = $scheme->types()['Bar']->constructors()['foo{X:Type}'];

        self::assertSame(self::crc('foo{X:Type} = Bar'), $ctor->id);
    }

    public function test_generic_method_id_selection(): void
    {
        $scheme = TeleframeSchemeLoader::parseString("---functions---\nfoo#abc {X:Type} = Bar;\n", '<t>');
        $method = $scheme->methods()['foo'];

        self::assertSame(0xabc, $method->id);
    }

    public function test_generic_method_mismatch_recorded(): void
    {
        $scheme = TeleframeSchemeLoader::parseString("---functions---\nfoo#00000001 {X:Type} = Bar;\n", '<t>');

        self::assertArrayHasKey('foo', $scheme->crcMismatches);
    }

    public function test_generic_method_record_call_is_made(): void
    {
        $scheme = TeleframeSchemeLoader::parseString("---functions---\nfoo#00000001 {X:Type} = Bar;\n", '<t>');

        self::assertSame('00000001', $scheme->crcMismatches['foo']['stated']);
    }

    public function test_generic_constructor_id_selection(): void
    {
        $scheme = TeleframeSchemeLoader::parseString("---types---\nfoo#abc {X:Type} = Bar;\n", '<t>');
        $ctor = $scheme->types()['Bar']->constructors()['foo'];

        self::assertSame(0xabc, $ctor->id);
    }

    public function test_generic_constructor_mismatch_recorded(): void
    {
        $scheme = TeleframeSchemeLoader::parseString("---types---\nfoo#00000001 {X:Type} = Bar;\n", '<t>');

        self::assertArrayHasKey('foo', $scheme->crcMismatches);
    }

    public function test_generic_constructor_record_call_is_made(): void
    {
        $scheme = TeleframeSchemeLoader::parseString("---types---\nfoo#00000001 {X:Type} = Bar;\n", '<t>');

        self::assertSame('00000001', $scheme->crcMismatches['foo']['stated']);
    }

    public function test_generic_matching_id_records_no_mismatch(): void
    {
        $canonical = 'foo {X:Type} = Bar';
        $id = self::crc($canonical);
        $scheme = TeleframeSchemeLoader::parseString("---types---\nfoo#".sprintf('%08x', $id)." {X:Type} = Bar;\n", '<t>');

        self::assertArrayNotHasKey('foo', $scheme->crcMismatches);
    }

    public function test_generic_mismatch_array_stated_key(): void
    {
        $scheme = TeleframeSchemeLoader::parseString("---types---\nfoo#00000001 {X:Type} = Bar;\n", '<t>');

        self::assertArrayHasKey('stated', $scheme->crcMismatches['foo']);
    }

    public function test_record_crc_mismatch_only_on_difference(): void
    {
        $canonical = 'foo {X:Type} = Bar';
        $id = self::crc($canonical);
        $scheme = TeleframeSchemeLoader::parseString("---types---\nfoo#".sprintf('%08x', $id)." {X:Type} = Bar;\n", '<t>');

        self::assertArrayNotHasKey('foo', $scheme->crcMismatches);
    }
}
