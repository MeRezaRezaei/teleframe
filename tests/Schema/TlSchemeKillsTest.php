<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Schema;

use MeRezaRezaei\Teleframe\Schema\Generator\Model\TlConstructor;
use MeRezaRezaei\Teleframe\Schema\Generator\Model\TlMethod;
use MeRezaRezaei\Teleframe\Schema\Generator\Model\TlScheme;
use MeRezaRezaei\Teleframe\Schema\Generator\Model\TlType;
use PHPUnit\Framework\TestCase;

final class TlSchemeKillsTest extends TestCase
{
    public function test_ensure_type_is_public(): void
    {
        self::assertTrue((new \ReflectionMethod(TlScheme::class, 'ensureType'))->isPublic());
        $scheme = new TlScheme(227);
        self::assertSame('foo', $scheme->ensureType('foo')->name);
    }

    public function test_ensure_type_memoizes(): void
    {
        $scheme = new TlScheme(227);
        self::assertSame($scheme->ensureType('foo'), $scheme->ensureType('foo'));
    }

    public function test_add_type_registers_constructors_under_their_result_types(): void
    {
        $scheme = new TlScheme(227);
        $type = new TlType('wrapper');
        $type->addConstructor(new TlConstructor('widget', 1, [], 'Widget'));
        $scheme->addType($type);

        self::assertArrayHasKey('Widget', $scheme->types());
        self::assertArrayHasKey('widget', $scheme->types()['Widget']->constructors());
        self::assertArrayHasKey('wrapper', $scheme->types());
        self::assertSame(2, $scheme->counts()['types']);
    }

    public function test_add_type_merges_into_existing_same_name_type(): void
    {
        $scheme = new TlScheme(227);
        $scheme->ensureType('Shared')->addConstructor(new TlConstructor('first', 1, [], 'Shared'));

        $duplicate = new TlType('Shared');
        $duplicate->addConstructor(new TlConstructor('second', 2, [], 'Shared'));
        $scheme->addType($duplicate);

        self::assertArrayHasKey('first', $scheme->types()['Shared']->constructors());
        self::assertArrayHasKey('second', $scheme->types()['Shared']->constructors());
        self::assertSame(2, $scheme->counts()['constructors']);
    }

    public function test_add_type_with_duplicate_name_keeps_prior_constructors(): void
    {
        $scheme = new TlScheme(227);
        $scheme->ensureType('Shared')->addConstructor(new TlConstructor('first', 1, [], 'Shared'));
        $scheme->ensureType('Other')->addConstructor(new TlConstructor('other', 9, [], 'Other'));

        $duplicate = new TlType('Shared');
        $duplicate->addConstructor(new TlConstructor('second', 2, [], 'Shared'));
        $scheme->addType($duplicate);

        self::assertArrayHasKey('first', $scheme->types()['Shared']->constructors());
        self::assertArrayHasKey('second', $scheme->types()['Shared']->constructors());
        self::assertArrayHasKey('other', $scheme->types()['Other']->constructors());
        self::assertSame(3, $scheme->counts()['constructors']);
    }

    public function test_add_type_propagates_other_result_type_constructors_to_the_named_type(): void
    {
        $scheme = new TlScheme(227);
        $scheme->ensureType('Shared')->addConstructor(new TlConstructor('first', 1, [], 'Shared'));

        $duplicate = new TlType('Shared');
        $second = new TlConstructor('second', 2, [], 'Other');
        $duplicate->addConstructor($second);
        $scheme->addType($duplicate);

        self::assertArrayHasKey('second', $scheme->types()['Shared']->constructors());
        self::assertSame($second, $scheme->types()['Shared']->constructors()['second']);
        self::assertArrayHasKey('second', $scheme->types()['Other']->constructors());
    }

    public function test_add_constructor_does_not_mutate_the_detached_old_type(): void
    {
        $scheme = new TlScheme(227);
        $alpha = $scheme->ensureType('Alpha');
        $scheme->addConstructor(new TlConstructor('dup', 1, [], 'Alpha'));

        $scheme->addConstructor(new TlConstructor('dup', 2, [], 'Alpha'));

        self::assertNotSame($alpha, $scheme->types()['Alpha']);
        self::assertSame(1, $alpha->constructors()['dup']->id);
        self::assertSame(2, $scheme->types()['Alpha']->constructors()['dup']->id);
    }

    public function test_add_constructor_last_wins_on_duplicate_name(): void
    {
        $scheme = new TlScheme(227);
        $scheme->addConstructor(new TlConstructor('dup', 1, [], 'Alpha'));
        $scheme->addConstructor(new TlConstructor('dup', 2, [], 'Alpha'));

        $ctors = $scheme->types()['Alpha']->constructors();
        self::assertCount(1, $ctors);
        self::assertSame(2, $ctors['dup']->id);
    }

    public function test_add_constructor_last_wins_keeps_sibling_constructors(): void
    {
        $scheme = new TlScheme(227);
        $scheme->addConstructor(new TlConstructor('dup', 1, [], 'Alpha'));
        $scheme->addConstructor(new TlConstructor('sibling', 7, [], 'Alpha'));
        $scheme->addConstructor(new TlConstructor('dup', 2, [], 'Alpha'));

        $ctors = $scheme->types()['Alpha']->constructors();
        self::assertSame(['sibling', 'dup'], array_keys($ctors));
        self::assertSame(7, $ctors['sibling']->id);
        self::assertSame(2, $ctors['dup']->id);
    }

    public function test_remove_constructor_drops_it_from_its_result_type(): void
    {
        $scheme = new TlScheme(227);
        $scheme->addConstructor(new TlConstructor('gone', 1, [], 'Alpha'));
        $scheme->addConstructor(new TlConstructor('kept', 2, [], 'Alpha'));
        $scheme->removeConstructor('gone');

        self::assertSame(['kept'], array_keys($scheme->types()['Alpha']->constructors()));
    }

    public function test_remove_constructor_scans_every_type(): void
    {
        $scheme = new TlScheme(227);
        $scheme->addConstructor(new TlConstructor('one', 1, [], 'Alpha'));
        $scheme->addConstructor(new TlConstructor('two', 2, [], 'Beta'));
        $scheme->addConstructor(new TlConstructor('three', 3, [], 'Gamma'));
        $scheme->removeConstructor('two');

        self::assertArrayHasKey('one', $scheme->types()['Alpha']->constructors());
        self::assertSame([], $scheme->types()['Beta']->constructors());
        self::assertArrayHasKey('three', $scheme->types()['Gamma']->constructors());
        self::assertSame(2, $scheme->counts()['constructors']);
    }

    public function test_add_method_registers_method_and_return_type(): void
    {
        $scheme = new TlScheme(227);
        $scheme->addMethod(new TlMethod('doIt', 5, [], 'Result'));

        self::assertArrayHasKey('doIt', $scheme->methods());
        self::assertArrayHasKey('Result', $scheme->types());
        self::assertSame(1, $scheme->counts()['methods']);
    }

    public function test_counts_reports_zero_for_empty_scheme(): void
    {
        self::assertSame(['types' => 0, 'constructors' => 0, 'methods' => 0], (new TlScheme(227))->counts());
    }
}
