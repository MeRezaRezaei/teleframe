<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Schema;

use MeRezaRezaei\Teleframe\Schema\Generator\CodeWriter;
use PHPUnit\Framework\TestCase;

/**
 * Byte-exactness of the migration skeleton. Every one of the 13 mutants that
 * survived the schema-core slice lived in migrationFile(): banner placement,
 * `.=` vs `=`, the `'        ' . $line . "\n"` operand order, and the trailing
 * newline. A whole-string assertion kills all of them at once, and a whole
 * string is also the only assertion that can see an operand ORDER change.
 */
final class CodeWriterKillsTest extends TestCase
{
    public function test_migration_file_is_byte_exact(): void
    {
        $expected = <<<'PHP'
<?php

// GENERATED — do not edit; run artisan teleframe:regenerate

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tf_things', function (Blueprint $table) {
            $table->id();

            $table->string('name');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tf_things');
    }
};

PHP;

        $actual = CodeWriter::migrationFile(
            [
                "Schema::create('tf_things', function (Blueprint \$table) {",
                '    $table->id();',
                '',
                "    \$table->string('name');",
                '});',
            ],
            ["Schema::dropIfExists('tf_things');"],
        );

        self::assertSame($expected, $actual);
    }

    public function test_migration_file_honours_a_custom_banner_and_keeps_it_after_the_open_tag(): void
    {
        $actual = CodeWriter::migrationFile(['$x = 1;'], ['$x = 2;'], '// MY BANNER');

        self::assertStringStartsWith("<?php\n\n// MY BANNER\n\nuse Illuminate\\Database\\Migrations\\Migration;", $actual);
        self::assertStringNotContainsString(CodeWriter::BANNER, $actual);
        self::assertSame(1, substr_count($actual, '// MY BANNER'));
    }

    public function test_migration_file_ends_with_a_newline_and_closes_the_class(): void
    {
        $actual = CodeWriter::migrationFile([], []);

        self::assertStringEndsWith("    }\n};\n", $actual);
        self::assertSame(1, substr_count($actual, "return new class extends Migration\n{\n"));
        self::assertSame(1, substr_count($actual, "    public function up(): void\n    {\n"));
        self::assertSame(1, substr_count($actual, "    public function down(): void\n    {\n"));
    }

    public function test_every_body_line_is_indented_once_and_blank_lines_stay_blank(): void
    {
        $actual = CodeWriter::migrationFile(['one', '', 'two'], ['three']);

        self::assertStringContainsString("    {\n        one\n\n        two\n    }\n", $actual);
        self::assertStringContainsString("    {\n        three\n    }\n};\n", $actual);
        self::assertStringNotContainsString('    {        ', $actual);
    }
}
