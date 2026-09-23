<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Schema\Generator;

use FilesystemIterator;
use MeRezaRezaei\Teleframe\Schema\Generator\Model\TlScheme;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/**
 * Regeneration engine (spec §7): loads the metamodel from teleframe's
 * committed schema sources (Task 2 input seam), merges them into one
 * combined scheme (later files win ctor-name collisions), runs all four
 * generators, and writes the deterministic manifest gate.
 */
final class SchemaRegenerator
{
    /** Curated migration dial default (plan Task 4): TL namespaces shipped to src/Laravel/Migrations/. */
    public const DEFAULT_SHIP_NAMESPACES = ['auth', 'messages', 'users', 'channels', 'updates', 'help', 'contacts'];

    private bool $force = false;

    /** @var list<string>|null null = do not ship; list = copy these namespaces' migrations to <out>/src/Laravel/Migrations */
    private ?array $shipNamespaces = null;

    public function force(bool $force = true): self
    {
        $this->force = $force;

        return $this;
    }

    /** @param list<string>|null $namespaces */
    public function shipNamespaces(?array $namespaces): self
    {
        $this->shipNamespaces = $namespaces;

        return $this;
    }

    /**
     * Metamodel from teleframe's committed sources (plan Task 2): the dir
     * defaults to config('teleframe.schema_sources') / the vendored
     * teleframe path and can be overridden explicitly (tests, --schemas).
     */
    public function loadScheme(?string $sourcesDir = null): TlScheme
    {
        $dir = $sourcesDir ?? TeleframeSchemeLoader::defaultSourcesDir();
        if (! is_dir($dir)) {
            throw new TlRegenerateException("teleframe schema sources dir not found: {$dir}");
        }
        $files = glob(rtrim($dir, '/').'/*.tl');
        if ($files === false) {
            throw new TlRegenerateException("failed to read scheme dir: {$dir}");
        }
        sort($files);
        if ($files === []) {
            throw new TlRegenerateException("no .tl scheme files in {$dir}");
        }

        return $this->parseAll($files);
    }

    /**
     * @return array{counts: array{types:int,constructors:int,methods:int,files:int,tables:int,fks:int}, manifest: array, ship?: array{namespaces:list<string>,count:int,dir:string,left:list<string>}}
     */
    public function regenerate(string $schemasDir, string $outputDir): array
    {
        if (! is_dir($schemasDir)) {
            throw new TlRegenerateException("schemas dir not found: {$schemasDir}");
        }

        $files = glob(rtrim($schemasDir, '/').'/*.tl');
        if ($files === false) {
            throw new TlRegenerateException("failed to read schemas dir: {$schemasDir}");
        }
        $tdl = glob(rtrim($schemasDir, '/').'/*.tdl');
        if ($tdl === false) {
            throw new TlRegenerateException("failed to read schemas dir: {$schemasDir}");
        }
        $files = array_merge($files, $tdl);
        sort($files);
        if ($files === []) {
            throw new TlRegenerateException("no .tl/.tdl scheme files in {$schemasDir}");
        }

        $combined = $this->parseAll($files);
        $counts = $combined->counts();
        $counts['files'] = count($files);

        $this->gate($combined, $outputDir);

        $modelFiles = (new ModelGenerator)->generate($combined);
        $dtoFiles = (new DtoGenerator)->generate($combined);
        $factoryFiles = (new FactoryGenerator)->generate($combined);

        $this->wipe($outputDir);
        $this->writeAll($outputDir.'/src/Schema/Generated/Models', $modelFiles);
        $this->writeAll($outputDir.'/src/Schema/Generated/Data', $dtoFiles);
        $this->writeAll($outputDir.'/src/Schema/Generated/Factories', $factoryFiles);

        $counts['tables'] = 0;
        $counts['fks'] = 0;

        $manifest = Manifest::build(
            $combined->layer,
            $counts,
            [],
            0,
            $combined->crcMismatches,
        );
        $manifest['sources'] = array_map('basename', $files);
        $manifest['hash'] = Manifest::hash($manifest);
        file_put_contents($outputDir.'/src/Schema/Generated/schema-manifest.json',
            json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)."\n");

        $result = ['counts' => $counts, 'manifest' => $manifest];
        if ($this->shipNamespaces !== null) {
            $result['ship'] = $this->shipMigrations($combined, [], $outputDir);
        }

        return $result;
    }

    /**
     * Curated migration dial (plan Task 4): copy the per-type migration
     * files whose TL type namespace is on the dial from the freshly
     * generated full set into <out>/src/Laravel/Migrations (byte-identical
     * copies — the publishable surface; provider loadMigrationsFrom).
     * Namespace membership is read from the scheme (TlType::namespace()),
     * never parsed back out of filenames — root-namespace types (User,
     * Chat, Updates, ...) and the cross-namespace route/FK monolith files
     * stay in the full src/Schema/Generated/ set only.
     *
     * @param  array<string,string>  $tableMap  constructor/child/route table => migration filename
     * @param  array<string,string>  $migFiles  migration filename => content
     * @return array{namespaces:list<string>,count:int,dir:string,left:list<string>}
     */
    /** Ship-exempt migrations the owning app checks in (ShipDialGoldenTest
     *  mirrors this contract): the ship purge must NEVER delete them.
     *  Mirrors ShipDialGoldenTest::APP_OWNED_MIGRATIONS plus the W-04
     *  victim tf_accounts migration (W-04 finding e: register the filename
     *  before merge). */
    private const APP_OWNED_MIGRATIONS = [
        '2026_09_08_000100_create_tl_user_bindings_table.php',
        '2026_09_09_000200_create_telegram_apps_table.php',
        '2026_09_09_000201_create_telegram_accounts_table.php',
        '2026_09_14_000000_add_user_id_to_telegram_accounts_table.php',
        '2026_09_14_000001_create_tg_update_routing_table.php',
        '2026_09_22_000100_create_tf_accounts_table.php',
    ];

    /** Substring of CodeWriter::BANNER ('// GENERATED — do not edit; run
     *  artisan teleframe:regenerate') that marks a file as a regenerable
     *  pipeline artifact. A hand-authored migration never carries it and
     *  must never be purged (W-04): unmatched files are warned + left. */
    private const GENERATED_BANNER = 'GENERATED — do not edit';

    private bool $pruneStaleGenerated = false;

    /** W-04: opt-in sweep of stale GENERATED-banner migrations left in the
     *  ship dir. Default (false) never deletes any file outside the ship
     *  set or allow-list — it warns loudly and leaves them in place. */
    public function prune(bool $prune = true): self
    {
        $this->pruneStaleGenerated = $prune;

        return $this;
    }

    /** Safety gate: refuse to wipe the generated tree when the ctor count
     *  drifts by more than this ratio vs. the committed manifest (pass
     *  --force to override). */
    private const MAX_CTOR_DRIFT_RATIO = 0.30;

    private function shipMigrations(TlScheme $combined, array $migFiles, string $outputDir): array
    {
        $dir = $outputDir.'/src/Laravel/Migrations';
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        // Safe purge (W-04): never a wholesale removeTree — classify each
        // existing file: ship-set rewrite > allow-listed preserve > stale
        // generated (banner) unlink ONLY when prune() opted in >
        // unrecognized hand-authored warn+leave. Default: anything unmatched
        // is warned loudly and left in place; nothing outside the ship set
        // or allow-list is ever silently deleted.
        $left = [];
        $existing = glob($dir.'/*.php') ?: [];
        foreach ($existing as $file) {
            $name = basename($file);
            if (isset($migFiles[$name])) {
                file_put_contents($file, $migFiles[$name]);
                unset($migFiles[$name]);
            } elseif (in_array($name, self::APP_OWNED_MIGRATIONS, true)) {
                continue;
            } elseif (str_contains((string) file_get_contents($file), self::GENERATED_BANNER)) {
                if ($this->pruneStaleGenerated) {
                    unlink($file);
                } else {
                    $left[] = $name;
                    error_log(sprintf(
                        '[teleframe][W-04] leaving GENERATED stale migration in place (pass --prune to sweep regenerable artifacts): %s',
                        $name,
                    ), 4);
                }
            } else {
                $left[] = $name;
                error_log(sprintf(
                    '[teleframe][W-04] leaving unrecognized hand-authored migration in place (not in ship set, not allow-listed, no GENERATED banner): %s',
                    $name,
                ), 4);
            }
        }

        // Any freshly shipped entries not already on disk.
        $shipped = [];
        ksort($migFiles);
        foreach ($migFiles as $name => $content) {
            $shipped[$name] = $content;
            file_put_contents($dir.'/'.$name, $content);
        }
        sort($left);

        return [
            'namespaces' => $this->shipNamespaces ?? [],
            'count' => count($shipped),
            'dir' => $dir,
            'left' => $left,
        ];
    }

    /** @param list<string> $files */
    private function parseAll(array $files): TlScheme
    {
        $layer = 0;
        foreach ($files as $file) {
            $layer = max($layer, TeleframeSchemeLoader::layerFromFile($file));
        }
        $combined = new TlScheme($layer);
        foreach ($files as $file) {
            $scheme = TeleframeSchemeLoader::parseFile($file);
            $layer = max($layer, $scheme->layer);
            foreach ($scheme->types() as $type) {
                foreach ($type->constructors() as $ctor) {
                    $existing = $combined->types()[$ctor->resultType] ?? null;
                    if ($existing !== null && isset($existing->constructors()[$ctor->name])) {
                        $combined->removeConstructor($ctor->name);
                    }
                    $combined->addConstructor($ctor);
                }
            }
            foreach ($scheme->methods() as $method) {
                $combined->addMethod($method);
            }
            foreach ($scheme->crcMismatches as $name => $mm) {
                $combined->crcMismatches[$name] = $mm;
            }
        }

        return $combined;
    }

    private function gate(TlScheme $combined, string $outputDir): void
    {
        $manifestPath = $outputDir.'/src/Schema/Generated/schema-manifest.json';
        if ($this->force || ! is_file($manifestPath)) {
            return;
        }
        $prev = json_decode((string) file_get_contents($manifestPath), true);
        $prevCtors = (int) ($prev['counts']['constructors'] ?? 0);
        if ($prevCtors === 0) {
            return;
        }
        $now = $combined->counts()['constructors'];
        if (abs($now - $prevCtors) / $prevCtors > self::MAX_CTOR_DRIFT_RATIO) {
            throw new TlRegenerateException(sprintf(
                'constructor count changed by more than %.0f%% (%d -> %d); pass --force if intentional',
                self::MAX_CTOR_DRIFT_RATIO * 100,
                $prevCtors,
                $now,
            ));
        }
    }

    private function wipe(string $outputDir): void
    {
        foreach (['migrations', 'Models', 'Data', 'Factories'] as $dir) {
            self::removeTree($outputDir.'/src/Schema/Generated/'.$dir);
        }
        $manifest = $outputDir.'/src/Schema/Generated/schema-manifest.json';
        if (is_file($manifest)) {
            unlink($manifest);
        }
        if (! is_dir($outputDir.'/src/Schema/Generated')) {
            mkdir($outputDir.'/src/Schema/Generated', 0775, true);
        }
    }

    /**
     * Shell-free recursive delete (night W4 safety): CHILD_FIRST order
     * unlinks files before their directories rmdir; SKIP_DOTS guards
     * '.'/'..' self-recursion; symlinks unlink, never traverse. The
     * companion mkdirs use 0775 — these are dev-artifact trees:
     * group-writable, not world-writable.
     */
    private static function removeTree(string $dir): void
    {
        if (! is_dir($dir)) {
            return;
        }
        $items = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST,
        );
        foreach ($items as $item) {
            if ($item->isLink() || ! $item->isDir()) {
                unlink($item->getPathname());
            } else {
                rmdir($item->getPathname());
            }
        }
        rmdir($dir);
    }

    /** @param array<string,string> $files */
    private function writeAll(string $dir, array $files): void
    {
        foreach ($files as $name => $content) {
            $path = $dir.'/'.$name;
            @mkdir(dirname($path), 0775, true);
            file_put_contents($path, $content);
        }
    }
}
