<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Schema;

use MeRezaRezaei\Teleframe\Schema\Generator\FactoryGenerator;
use MeRezaRezaei\Teleframe\Schema\Generator\TlParser;
use PHPUnit\Framework\TestCase;

/**
 * Kill tests for escaped mutants in FactoryGenerator.
 *
 * Equivalent mutants (not killable by observable output):
 *  - 216 line 28 LogicalOr: a type with no constructors still yields no domains; Vector t is classified null either way.
 *  - 217 line 35 Continue_: null classifications only occur for non-persisted types, whose domain set stays empty.
 *  - 218 line 37 TrueValue: stored boolean is never read, only array_keys/emptiness.
 *  - 219 line 48 ksort: returned files are re-sorted at line 98, so domain order is not observable.
 *  - 232 line 85 UnwrapArrayValues: CodeWriter iterates values, so string keys do not change output.
 *  - 235 line 97 MethodCallRemoval: duplicate factory classes cannot arise from distinct domains.
 */
final class FactoryGeneratorKillsTest extends TestCase
{
    /** @return array<string,string> */
    private static function gen(string $tl): array
    {
        $scheme = TlParser::parseString($tl, 227, '<test>', false);

        return (new FactoryGenerator)->generate($scheme);
    }

    public function test_types_are_sorted_before_processing(): void
    {
        $tl = "messageService#b0000001 id:int text:string = MessageService;\nmessage#a0000001 id:int peer_id:Peer = Message;\n";
        $f = self::gen($tl)['TlMessageFactory.php'];
        self::assertStringContainsString("'peer_id' => 1002,", $f);
        self::assertStringContainsString("'text' => 'text-4',", $f);
    }

    public function test_generic_params_are_skipped(): void
    {
        $tl = "message#a0000001 id:int data:{X:Type} = Message;\n";
        $f = self::gen($tl)['TlMessageFactory.php'];
        self::assertStringNotContainsString("'data' =>", $f);
    }

    public function test_vector_params_are_skipped(): void
    {
        $tl = "message#a0000001 id:int attachments:Vector<int> = Message;\n";
        $f = self::gen($tl)['TlMessageFactory.php'];
        self::assertStringNotContainsString("'attachments' =>", $f);
    }

    public function test_skipped_param_does_not_abort_remaining_params(): void
    {
        $tl = "message#a0000001 attachments:Vector<int> id:int = Message;\n";
        $f = self::gen($tl)['TlMessageFactory.php'];
        self::assertStringContainsString("'tl_id' => 1,", $f);
    }

    public function test_only_first_constructor_params_are_used(): void
    {
        $tl = "userEmpty#d3bc4b7a id:long = User;\nuser#a0000001 id:long first_name:string = User;\n";
        $f = self::gen($tl)['TlUserFactory.php'];
        self::assertStringNotContainsString("'first_name' =>", $f);
    }

    public function test_factory_doc_comment_present(): void
    {
        $tl = "message#a0000001 id:int = Message;\n";
        $f = self::gen($tl)['TlMessageFactory.php'];
        self::assertStringContainsString('/** Factory for TlMessage (domain: messages). */', $f);
    }

    public function test_class_string_doc_comment_present(): void
    {
        $tl = "message#a0000001 id:int = Message;\n";
        $f = self::gen($tl)['TlMessageFactory.php'];
        self::assertStringContainsString('/** @var class-string<\MeRezaRezaei\Teleframe\Schema\Generated\Models\TlMessage> */', $f);
    }

    public function test_all_columns_are_emitted(): void
    {
        $tl = "message#a0000001 id:int peer_id:Peer = Message;\n";
        $f = self::gen($tl)['TlMessageFactory.php'];
        self::assertStringContainsString("'peer_id' => 1002,", $f);
    }

    public function test_factory_class_declaration_present(): void
    {
        $tl = "message#a0000001 id:int = Message;\n";
        $f = self::gen($tl)['TlMessageFactory.php'];
        self::assertStringContainsString('final class TlMessageFactory extends Factory', $f);
    }

    public function test_protected_model_line_present(): void
    {
        $tl = "message#a0000001 id:int = Message;\n";
        $f = self::gen($tl)['TlMessageFactory.php'];
        self::assertStringContainsString('protected $model = \\MeRezaRezaei\\Teleframe\\Schema\\Generated\\Models\\TlMessage::class;', $f);
    }

    public function test_factory_imports_factory_base(): void
    {
        $tl = "message#a0000001 id:int = Message;\n";
        $f = self::gen($tl)['TlMessageFactory.php'];
        self::assertStringContainsString('use Illuminate\\Database\\Eloquent\\Factories\\Factory;', $f);
    }

    public function test_returned_files_are_sorted_by_name(): void
    {
        $tl = "channel#a0000001 id:long = Channel;\nchannelParticipant#b0000001 user_id:long = ChannelParticipant;\n";
        $files = self::gen($tl);
        $keys = array_keys($files);
        $sorted = $keys;
        sort($sorted);
        self::assertSame($sorted, $keys);
        self::assertArrayHasKey('TlChannelParticipantFactory.php', $files);
    }

    public function test_long_param_value(): void
    {
        $tl = "message#a0000001 value:long = Message;\n";
        $f = self::gen($tl)['TlMessageFactory.php'];
        self::assertStringContainsString("'tl_value' => 1001,", $f);
    }

    public function test_true_param_value(): void
    {
        $tl = "message#a0000001 id:int flag:true = Message;\n";
        $f = self::gen($tl)['TlMessageFactory.php'];
        self::assertStringContainsString("'flag' => true,", $f);
    }

    public function test_nat_param_value(): void
    {
        $tl = "message#a0000001 id:int count:# = Message;\n";
        $f = self::gen($tl)['TlMessageFactory.php'];
        self::assertStringContainsString("'count' => 2,", $f);
    }

    public function test_ref_param_value(): void
    {
        $tl = "message#a0000001 id:int peer_id:Peer = Message;\n";
        $f = self::gen($tl)['TlMessageFactory.php'];
        self::assertStringContainsString("'peer_id' => 1002,", $f);
    }

    public function test_int_param_value(): void
    {
        $tl = "message#a0000001 id:int = Message;\n";
        $f = self::gen($tl)['TlMessageFactory.php'];
        self::assertStringContainsString("'tl_id' => 1,", $f);
    }

    public function test_int128_param_value(): void
    {
        $tl = "message#a0000001 value:int128 = Message;\n";
        $f = self::gen($tl)['TlMessageFactory.php'];
        self::assertStringContainsString("'tl_value' => '99999999999999999999999999999999999999',", $f);
    }

    public function test_int256_param_value(): void
    {
        $tl = "message#a0000001 value:int256 = Message;\n";
        $f = self::gen($tl)['TlMessageFactory.php'];
        self::assertStringContainsString("'tl_value' => '99999999999999999999999999999999999999999999999999999999999999999999999999999',", $f);
    }

    public function test_double_param_value(): void
    {
        $tl = "message#a0000001 a:int b:int c:int d:int e:int value:double = Message;\n";
        $f = self::gen($tl)['TlMessageFactory.php'];
        self::assertStringContainsString("'tl_value' => 0.6,", $f);
    }

    public function test_bytes_param_value(): void
    {
        $tl = "message#a0000001 value:bytes = Message;\n";
        $f = self::gen($tl)['TlMessageFactory.php'];
        self::assertStringContainsString("'tl_value' => 'Ynl0ZXMtMQ==',", $f);
    }

    public function test_default_param_value(): void
    {
        $tl = "message#a0000001 value:string = Message;\n";
        $f = self::gen($tl)['TlMessageFactory.php'];
        self::assertStringContainsString("'tl_value' => 'value-1',", $f);
    }
}
