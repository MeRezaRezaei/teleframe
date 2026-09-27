<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Store\Schedules\Worker;

use MeRezaRezaei\Teleframe\Store\StoreService;
use Temporal\Activity\ActivityInterface;
use Temporal\Activity\ActivityMethod;
use Temporal\Activity\ActivityOptions;
use Temporal\Common\RetryOptions;

/**
 * StoreSyncActivity — activity type `teleframe.store.registry-sweep`, the work
 * behind the `teleframe:tstore sync` schedule
 * (StoreMaintenanceScheduleSpec's `tstore-registry-sweep` entry).
 *
 * THE REAL WORK IS NOT REINVENTED. This delegates to
 * `StoreService::syncRegistry($configuredBuckets)`, which is exactly what
 * `php artisan teleframe:tstore sync` calls (TstoreCommand::sync() is a thin
 * `$this->info()` shell over exactly this call). The dialog walk, the title
 * classification, the `tf_store_buckets` upserts and the per-bucket
 * `ensureRegistry()` marker all live in that one method, so a scheduled sweep
 * and a manual sweep cannot diverge — which is the only property that makes
 * "recurring" safe here.
 *
 * WHERE THE BUCKET LIST COMES FROM — stated plainly, because it is the one
 * input the command takes from its caller. The command reads it from
 * `--buckets=`; a schedule has no command line, so it reads it from the
 * payload the spec hands through, under `buckets`, accepting either the same
 * comma-separated STRING the option takes or a plain list. When the key is
 * absent — which is what `StoreMaintenanceScheduleSpec::installSpec()` emits
 * today, since the spec is cadence-only — the list is EMPTY, and that is
 * exactly the command's own default: `teleframe:tstore sync` with no
 * `--buckets` passes an empty array and sweeps whatever the dialog walk finds.
 *
 * So this is not a default invented here and a second semantics: it is the
 * command's behaviour with the operator's optional list omitted, and a host
 * that wants the list adds `buckets` to the schedule payload. That is also why
 * the spec's docblock calls the sweep "needs the account's credentials … which
 * is the operator's decision to arm" — the account is reached through the
 * bound StoreService, never through a value this activity carries.
 *
 * THE CONTAINER SEAM. `StoreService` is container-bound as
 * `TstoreCommand::SERVICE_KEY` ('teleclient.tstore.service'), the SAME key
 * TstoreCommand::storeService() makes, so the scope's dialog lister, channel
 * factory and index are the ones the command uses. Resolved HERE, on the tick,
 * never in the constructor: this class constructs with no container and the
 * standalone-smoke gate stays green. With nothing bound, ContainerResolver
 * refuses BY NAME; a sweep reported as "0 walked, 0 upserted" against no
 * service would be a false all-clear on a job whose entire output is a count.
 *
 * `syncRegistry()`'s own `LogicException` for a StoreService with no dialog
 * lister is deliberately NOT caught: `teleframe:tstore sync` lets it through
 * too, and swallowing it here would turn a misconfigured sweep into a tick
 * that reports nothing found.
 *
 * Plain-PHP constructible, no container, zero regex.
 */
#[ActivityInterface]
final class StoreSyncActivity
{
    /** The activity type registered on the worker and stubbed by the workflow. */
    public const TYPE = 'teleframe.store.registry-sweep';

    /**
     * Container seam name, so a host binds it by string and a test asserts it.
     *
     * Byte-identical to `TstoreCommand::SERVICE_KEY` by test, not by a shared
     * `use`: this string is the worker's contract with the host's container,
     * and the Worker directory stays free of a dependency on the Laravel command
     * that declares the same key.
     */
    public const SERVICE_SEAM = 'teleclient.tstore.service';

    /** The payload key the operator's optional bucket list arrives under. */
    public const BUCKETS_KEY = 'buckets';

    public function __construct(
        private readonly ContainerResolver $resolver = new ContainerResolver,
    ) {}

    public static function options(): ActivityOptions
    {
        return ActivityOptions::new()
            // A sweep is a dialog walk against Telegram, so it is bounded by the
            // server's own patience rather than by a local constant.
            ->withStartToCloseTimeout(300)
            ->withRetryOptions(
                RetryOptions::new()
                    // A retried walk upserts the same rows again — the operation
                    // is idempotent but not free, and the cadence is a day away.
                    // One attempt: a second walk buys no correctness.
                    ->withMaximumAttempts(1),
            );
    }

    /**
     * Walk the dialogs, upsert the bucket rows, and report what changed.
     *
     * @param  array<string, mixed>  $payload  the spec entry's payload; may carry `buckets`
     * @return array<string, mixed>
     */
    #[ActivityMethod(name: self::TYPE)]
    public function sync(array $payload): array
    {
        $buckets = $this->buckets($payload);
        $report = $this->store()->syncRegistry($buckets);

        return [
            'requested_buckets' => $buckets,
            'walked' => $report['walked'],
            'upserted' => $report['upserted'],
        ];
    }

    /**
     * The configured-bucket list, normalised exactly the way
     * TstoreCommand::sync() normalises `--buckets`.
     *
     * Same explode/trim/filter, so a comma-separated string and a list reach
     * `syncRegistry()` as the same list the command builds. Anything else is
     * refused by name rather than cast: a bucket list is what a sweep asserts
     * exists in the registry, so guessing one is a false record.
     *
     * @param  array<string, mixed>  $payload
     * @return list<string>
     */
    private function buckets(array $payload): array
    {
        $raw = $payload[self::BUCKETS_KEY] ?? null;

        if ($raw === null) {
            // The command's own default: `teleframe:tstore sync` with no
            // --buckets passes an empty array.
            return [];
        }

        if (is_string($raw)) {
            $raw = explode(',', $raw);
        }

        is_array($raw) or throw new \RuntimeException(sprintf(
            'A %s schedule carried a %s payload key of type %s. The command takes the same list as a '
            .'comma-separated --buckets string (or nothing at all), so a tick cannot be handed a bucket list '
            .'the manual run could not have produced.',
            'teleframe:tstore sync',
            self::BUCKETS_KEY,
            get_debug_type($raw),
        ));

        $buckets = [];

        foreach ($raw as $bucket) {
            is_scalar($bucket) or throw new \RuntimeException(sprintf(
                'A %s schedule carried a %s payload key holding a %s where a bucket name belongs. The command '
                .'takes a comma-separated --buckets string, so every element must be a name; dropping the '
                .'unusable one silently would leave a registry row the operator believes was registered.',
                'teleframe:tstore sync',
                self::BUCKETS_KEY,
                get_debug_type($bucket),
            ));

            $name = trim((string) $bucket);

            if ($name !== '') {
                $buckets[] = $name;
            }
        }

        return $buckets;
    }

    /**
     * The StoreService the command would have made — see StorePruneActivity for
     * why the seam is a literal and why the type is checked.
     */
    private function store(): StoreService
    {
        $service = $this->resolver->resolve(self::SERVICE_SEAM);

        $service instanceof StoreService or throw new \RuntimeException(sprintf(
            'The "%s" seam resolved to %s, which is not a %s. `php artisan teleframe:tstore sync` would fail '
            .'the same way; the worker is not a second, laxer path.',
            self::SERVICE_SEAM,
            $service::class,
            StoreService::class,
        ));

        return $service;
    }
}
