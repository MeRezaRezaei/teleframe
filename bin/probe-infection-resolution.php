<?php

declare(strict_types=1);

/**
 * probe-infection-resolution.php — print how Infection RESOLVES one config.
 *
 * This exists because the resolution base of a relative `source.directories`
 * entry has been measured three different ways in three different places and
 * they disagree. Inference from error messages is not evidence; this asks
 * Infection's own ConfigurationFactory and prints what it resolved.
 *
 * USAGE: php bin/probe-infection-resolution.php <config.json5> [...]
 */

require dirname(__DIR__).'/vendor/autoload.php';

use Infection\Configuration\ConfigurationFactory;
use Infection\Configuration\Schema\SchemaConfigurationFile;
use Infection\Configuration\Schema\SchemaValidator;

$configs = array_slice($argv, 1);
if ($configs === []) {
    $configs = glob(dirname(__DIR__).'/infection/*.json5') ?: [];
}

foreach ($configs as $configPath) {
    $configPath = realpath($configPath) ?: $configPath;
    echo "=== {$configPath}\n";

    try {
        $schema = (new SchemaConfigurationFile($configPath))->getDecodedContents();
        $validator = new SchemaValidator;
        $validator->validate($schema);

        $configuration = (new ConfigurationFactory)->create($schema, false);

        $reflection = new ReflectionObject($configuration);

        $get = static function (string $name) use ($configuration, $reflection): mixed {
            if (! $reflection->hasProperty($name)) {
                return '<<no property '.$name.'>>';
            }
            $p = $reflection->getProperty($name);
            $p->setAccessible(true);

            return $p->getValue($configuration);
        };

        $source = $get('source');
        $phpUnit = $get('phpUnit');

        echo '  source.directories (raw)  : '.json_encode($source?->getDirectories() ?? null)."\n";
        echo '  source.excludeDirectories   : '.json_encode($source?->getExcludeDirectories() ?? null)."\n";
        echo '  source.excludeFiles         : '.json_encode($source?->getExcludeFiles() ?? null)."\n";
        echo '  phpUnit.configPath          : '.json_encode($phpUnit?->getConfigurationFilePath() ?? null)."\n";
        echo '  phpUnit.configDir           : '.json_encode($phpUnit?->getConfigDir() ?? null)."\n";
        echo '  phpUnit.sourcePath          : '.json_encode($phpUnit?->getSourcePath() ?? null)."\n";
    } catch (Throwable $e) {
        echo '  ERROR: '.$e::class.': '.$e->getMessage()."\n";
    }
    echo "\n";
}
