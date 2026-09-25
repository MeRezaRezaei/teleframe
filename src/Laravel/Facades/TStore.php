<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Laravel\Facades;

use Illuminate\Support\Facades\Facade;
use MeRezaRezaei\Teleframe\Laravel\Console\TstoreCommand;
use MeRezaRezaei\Teleframe\Store\StoreService;

/**
 * TStore facade (plan W7): `TStore::put(...)`, `TStore::get(...)`,
 * `TStore::exists(...)`, … — the StoreService bound under
 * TstoreCommand::SERVICE_KEY (a rebindable container seam, default built
 * from teleframe.tstore config by the provider).
 *
 * Unconfigured (no teleframe.tstore.account_id): the service still
 * resolves (memory index + sync queue + channel factory that throws on
 * first use), so scaffolding commands like `teleframe:tstore buckets`
 * work before any real credentials exist.
 *
 * @method static StoreService service()
 * @method static array put(string $bucket, string $name, $source, string $mode = 'raw', ?string $passphrase = null, string $mime = 'application/octet-stream', bool $queued = false)
 * @method static string get(string $bucket, string $name, ?string $passphrase = null)
 * @method static bool exists(string $bucket, string $name)
 * @method static ?int size(string $bucket, string $name)
 * @method static void delete(string $bucket, string $name)
 * @method static array buckets()
 * @method static array objects(string $bucket)
 * @method static array syncRegistry(array $buckets)
 * @method static int indexDataChannel(string $bucket)
 * @method static int publishByReference(string $bucket, int $msgId, array $targetPeer, string $caption = '')
 * @method static \MeRezaRezaei\Teleframe\Store\ReclaimOutcome reclaimLocal(string $disk, string $path, array $expect = [], ?\MeRezaRezaei\Teleframe\Store\ReferencePolicy $policy = null, ?callable $unlink = null, bool $dryRun = false)
 * @method static array verify(string $bucket, string $name, ?string $passphrase = null)
 * @method static int prune()
 *
 * @see TstoreCommand
 */
class TStore extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return TstoreCommand::SERVICE_KEY;
    }
}
