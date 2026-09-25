<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Laravel;

use RuntimeException;

/**
 * Locates the schema artifacts the mirror pipeline is built from.
 *
 * B3 RULING: these files ship INSIDE the package (schema/sources/*.tl and
 * docs/superpowers/specs/*-telegram-mirror-catalog.json), so they must resolve
 * relative to the package root — never the host application's base_path().
 * A host app installs teleframe under vendor/merezarezaei/teleframe, so
 * base_path() finds nothing there and the mirror seams fataled with
 * "scheme file not found" on a stock install.
 *
 * The base_path() probe is kept only as a dev fallback for running the package
 * as the application root (the package's own test suite does that).
 */
final class SchemaArtifacts
{
    public const TL_RELATIVE = 'schema/sources/TL_telegram_v227.tl';

    public const CATALOG_RELATIVE = 'docs/superpowers/specs/2026-09-11-telegram-mirror-catalog.json';

    /** The package root (the directory holding composer.json). */
    public static function packageRoot(): string
    {
        return dirname(__DIR__, 2);
    }

    public static function tl(): string
    {
        return self::locate(self::TL_RELATIVE);
    }

    public static function catalog(): string
    {
        return self::locate(self::CATALOG_RELATIVE);
    }

    private static function locate(string $relative): string
    {
        $inPackage = self::packageRoot().'/'.$relative;
        if (is_file($inPackage)) {
            return $inPackage;
        }

        // Dev fallback: the package IS the application root.
        if (function_exists('base_path')) {
            $inHost = base_path($relative);
            if (is_file($inHost)) {
                return $inHost;
            }
        }

        throw new RuntimeException(
            'teleframe schema artifact not found: '.$relative
            .' (looked in '.self::packageRoot().' — the package install is incomplete).'
        );
    }
}
