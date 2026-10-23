<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Schema;

use Composer\Autoload\ClassLoader;
use Composer\InstalledVersions;
use MeRezaRezaei\Teleframe\Schema\SchemaArtifacts;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

/**
 * Equivalents (not killable by any assertion):
 * - repo branch UnwrapRtrim: rtrim($root, '/') is a no-op because $root is dirname(__DIR__) (no trailing slash) on that branch.
 * - repo branch UnwrapLtrim: ltrim($file, '/') is a no-op for every accepted input, since leading '/' is rejected at line 30.
 * - vendor branch UnwrapLtrim: ltrim($file, '/') is a no-op for every accepted input, since leading '/' is rejected at line 30.
 */
final class SchemaArtifactsKillsTest extends TestCase
{
    public function test_path_installed_branch_returns_exact_path(): void
    {
        $file = 'methods-mtproto.json';
        $root = InstalledVersions::getInstallPath('merezarezaei/teleframe');
        $expected = rtrim($root, '/').'/src/Schema/schema/'.ltrim($file, '/');
        self::assertSame($expected, SchemaArtifacts::path($file));
        self::assertFileExists(SchemaArtifacts::path($file));
    }

    public function test_path_rejects_leading_slash(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        SchemaArtifacts::path('/methods-mtproto.json');
    }

    public function test_path_rejects_leading_backslash(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        SchemaArtifacts::path('\\methods-mtproto.json');
    }

    public function test_path_rejects_dotdot(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        SchemaArtifacts::path('a/../b.json');
    }

    public function test_path_when_dev_requirement_is_true_uses_installed_branch(): void
    {
        $rc = new ReflectionClass(InstalledVersions::class);
        $prop = $rc->getProperty('installedByVendor');
        $prop->setAccessible(true);

        $vendorDirs = ClassLoader::getRegisteredLoaders();
        $vendorDir = strtr((string) array_key_first($vendorDirs), '\\', '/');

        InstalledVersions::isInstalled('merezarezaei/teleframe', true);
        $original = $prop->getValue();

        $data = $original;
        $data[$vendorDir]['versions']['merezarezaei/teleframe']['dev_requirement'] = true;
        $prop->setValue(null, $data);

        try {
            $file = 'methods-mtproto.json';
            $root = InstalledVersions::getInstallPath('merezarezaei/teleframe');
            $expected = rtrim($root, '/').'/src/Schema/schema/'.ltrim($file, '/');
            self::assertSame($expected, SchemaArtifacts::path($file));
        } finally {
            $prop->setValue(null, $original);
        }
    }

    public function test_path_fallback_branch_when_package_not_installed(): void
    {
        $rc = new ReflectionClass(InstalledVersions::class);
        $prop = $rc->getProperty('installedByVendor');
        $prop->setAccessible(true);

        $vendorDirs = ClassLoader::getRegisteredLoaders();
        $vendorDir = strtr((string) array_key_first($vendorDirs), '\\', '/');

        InstalledVersions::isInstalled('merezarezaei/teleframe', true);
        $original = $prop->getValue();

        $data = $original;
        unset($data[$vendorDir]['versions']['merezarezaei/teleframe']);
        $prop->setValue(null, $data);

        try {
            $file = 'methods-mtproto.json';
            $expected = dirname(__DIR__, 2).'/src/Schema/schema/'.ltrim($file, '/');
            self::assertSame($expected, SchemaArtifacts::path($file));
        } finally {
            $prop->setValue(null, $original);
        }
    }
}
