<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Standalone;

use FilesystemIterator;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

/**
 * The host-install gate's OWN invariants, checked without a network and
 * without building a Laravel host.
 *
 * bin/prove-host-install.php is the real proof: it builds a throwaway host and
 * fails when a provider is not auto-discovered, a publish tag lands nothing,
 * doctor hangs, a facade fatals unconfigured, or a command is missing. It needs
 * the network, so it cannot run on every commit. These are the checks that make
 * the gate itself trustworthy — chiefly that the gate's hardcoded expectations
 * still MATCH composer.json.
 *
 * The failure this exists to prevent: someone adds a seventh provider (or drops
 * one from the composer.json aliases) and the gate keeps asserting the old
 * six, passing forever over a package whose install has changed. A gate whose
 * expectations can drift is worse than no gate, because it is trusted.
 */
final class HostInstallGateTest extends TestCase
{
    private const SCRIPT = __DIR__.'/../../bin/prove-host-install.php';

    /** @return array<string, mixed> */
    private function composer(): array
    {
        $decoded = json_decode((string) file_get_contents(dirname(__DIR__, 2).'/composer.json'), true);
        self::assertIsArray($decoded, 'composer.json must be readable JSON');

        return $decoded;
    }

    /** The PHP const array in the script, read as text (never executed). */
    private function scriptConstArray(string $name): array
    {
        $source = (string) file_get_contents(self::SCRIPT);
        self::assertNotSame('', $source, 'bin/prove-host-install.php must exist');
        $matched = preg_match(
            '/const '.preg_quote($name, '/').' = \[(.*?)\n\];/s',
            $source,
            $matches,
        );
        self::assertSame(1, $matched, 'bin/prove-host-install.php must declare a '.$name.' const array');
        preg_match_all("/'([^']+)'/", $matches[1], $found);

        return $found[1];
    }

    public function test_the_gate_script_exists_and_is_valid_php(): void
    {
        self::assertFileExists(self::SCRIPT);
        $output = [];
        $code = 0;
        exec(escapeshellarg(PHP_BINARY).' -l '.escapeshellarg(self::SCRIPT).' 2>&1', $output, $code);
        self::assertSame(0, $code, "bin/prove-host-install.php must lint:\n".implode("\n", $output));
    }

    /**
     * THE check. A provider removed from composer.json must fail here, without
     * a network, in a second — the fast half of "the gate goes red".
     */
    public function test_every_gate_provider_is_still_declared_in_composer_json(): void
    {
        $declared = $this->composer()['extra']['laravel']['providers'] ?? [];
        self::assertIsArray($declared);

        $gateProviders = $this->scriptConstArray('EXPECTED_PROVIDERS');
        self::assertNotSame([], $gateProviders, 'the gate must assert a provider set');

        $missing = array_values(array_diff($gateProviders, $declared));
        self::assertSame(
            [],
            $missing,
            'provider(s) dropped from composer.json extra.laravel.providers but still '
            ."asserted by the host-install gate: \n  ".implode("\n  ", $missing)
        );
    }

    /** And the reverse drift: a provider added to composer.json is gate drift. */
    public function test_no_provider_is_declared_that_the_gate_has_never_seen(): void
    {
        $declared = $this->composer()['extra']['laravel']['providers'] ?? [];
        $gateProviders = $this->scriptConstArray('EXPECTED_PROVIDERS');
        $ungated = array_values(array_diff($declared, $gateProviders));

        self::assertSame(
            [],
            $ungated,
            'provider(s) in composer.json that bin/prove-host-install.php does not '
            ."cover — a new provider's auto-discovery is UNPROVEN until the gate "
            ."asserts it: \n  ".implode("\n  ", $ungated)
        );
    }

    public function test_every_declared_provider_class_exists_in_src(): void
    {
        $root = dirname(__DIR__, 2);
        foreach ($this->composer()['extra']['laravel']['providers'] ?? [] as $class) {
            $relative = 'src/'.str_replace('\\', '/', (string) preg_replace(
                '/^MeRezaRezaei\\\\Teleframe\\\\/',
                '',
                $class,
            )).'.php';
            self::assertFileExists($root.'/'.$relative, $class.' is declared but its file is missing');
        }
    }

    /** The six facades the gate probes must be declared as host aliases. */
    public function test_every_gated_facade_is_declared_as_an_alias(): void
    {
        $aliases = $this->composer()['extra']['laravel']['aliases'] ?? [];
        foreach (['TF', 'Teleframe', 'TStore', 'Notify', 'StoreBackup', 'TelegramApp', 'Passport'] as $alias) {
            self::assertArrayHasKey(
                $alias,
                $aliases,
                'the '.$alias.' facade must be auto-discovered as a host alias',
            );
        }
    }

    /** Every command the gate requires must exist in a real command class. */
    public function test_every_gated_command_exists_in_src(): void
    {
        $root = dirname(__DIR__, 2);
        $sources = '';
        // Not every command lives under src/Laravel/Console: teleframe:notify
        // is declared by MeRezaRezaei\Teleframe\Notify\NotifyCommand, in the
        // core-ish tree beside the queue drivers it drives. Globbing only the
        // Laravel directory reported that real, registered command as missing,
        // which is the gate lying rather than the command being absent.
        foreach (glob($root.'/src/Laravel/Console/*.php') ?: [] as $file) {
            $sources .= (string) file_get_contents($file);
        }
        foreach (glob($root.'/src/Teleframe/Notify/NotifyCommand.php') ?: [] as $file) {
            $sources .= (string) file_get_contents($file);
        }
        self::assertStringContainsString('$signature', $sources, 'no command classes found — the glob is stale');

        // Most signatures span several lines, so the name ends at the newline,
        // not at a closing quote.
        $signatures = [];
        preg_match_all("/\\\$signature = '([a-z:-]+)/", $sources, $found);
        $signatures = $found[1];
        self::assertNotSame([], $signatures, 'no command signatures parsed — the pattern is stale');

        $missing = array_values(array_diff($this->scriptConstArray('EXPECTED_COMMANDS'), $signatures));
        self::assertSame(
            [],
            $missing,
            "command(s) the host-install gate requires but no Console class declares: \n  "
            .implode("\n  ", $missing),
        );
    }

    /**
     * Every publish tag the gate asserts must be registered by a provider. A
     * dropped publishes() call is the regression the manual install run found
     * and nothing else pinned.
     */
    public function test_every_gated_publish_tag_is_registered_by_a_provider(): void
    {
        $root = dirname(__DIR__, 2);
        // RECURSIVE: TeleframeServiceProvider — the one that owns the
        // teleframe-config tag — lives in src/Laravel/Providers/, one level
        // down. A flat glob misses it and this test silently proves nothing.
        $sources = '';
        $files = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($root.'/src/Laravel', FilesystemIterator::SKIP_DOTS),
        );
        foreach ($files as $file) {
            /** @var SplFileInfo $file */
            if ($file->isFile() && str_ends_with($file->getFilename(), 'ServiceProvider.php')) {
                $sources .= (string) file_get_contents($file->getPathname());
            }
        }
        self::assertStringContainsString('publishes', $sources, 'no provider sources found — the walk is stale');
        self::assertStringContainsString('TeleframeServiceProvider', $sources, 'the main provider was not read');

        // The gate's EXPECTED_PUBLISHES is a tag => destination map; read the
        // tag keys out of the script text.
        $script = (string) file_get_contents(self::SCRIPT);
        $matched = preg_match('/const EXPECTED_PUBLISHES = \[(.*?)\n\];/s', $script, $matches);
        self::assertSame(1, $matched, 'bin/prove-host-install.php must declare EXPECTED_PUBLISHES');
        preg_match_all("/'([a-z0-9-]+)' =>/", $matches[1], $tags);
        self::assertNotSame([], $tags[1], 'EXPECTED_PUBLISHES must be a tag => path map');

        $missing = [];
        foreach ($tags[1] as $tag) {
            if (! str_contains($sources, "'".$tag."'")) {
                $missing[] = $tag;
            }
        }
        self::assertSame(
            [],
            $missing,
            "publish tag(s) the gate asserts but no provider registers: \n  ".implode("\n  ", $missing),
        );
    }

    /**
     * The gate must not be wired into `composer verify` in a way that makes
     * the network-less gates hostage to a machine with no network; and CI must
     * actually run it, or it is a script nobody runs.
     */
    public function test_ci_runs_the_host_install_gate(): void
    {
        $ci = (string) file_get_contents(dirname(__DIR__, 2).'/.gitlab-ci.yml');
        self::assertStringContainsString(
            'bin/prove-host-install.php',
            $ci,
            'the host-install gate must have a job in .gitlab-ci.yml, or it is a script nobody runs',
        );
    }
}
