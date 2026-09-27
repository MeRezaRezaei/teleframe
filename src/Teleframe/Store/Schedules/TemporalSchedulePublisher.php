<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Store\Schedules;

use RuntimeException;

/**
 * Temporal-backed SchedulePublisher (Task 3, Cycle 19).
 *
 * Implements the user's stated preference verbatim (2026-09-16): "i prefer
 * rabit mq to be used as queue and temporral for shcduls". RabbitMQ is the
 * queue; this is the schedule side.
 *
 * TWO TRUTHS THIS CLASS USED TO GET WRONG (Cycle 19 audit, both goals marked
 * `[x]` on claims that could not happen):
 *
 *  1. "Client injected and lazy so the smoke gate still constructs it with no
 *     container" was TRUE of the class and FALSE of every production wiring:
 *     both providers built `new TemporalSchedulePublisher(dsn:…, taskQueue:…)`
 *     with NO client, and the publisher never builds one either. The only
 *     implementor of TemporalScheduleClient in the whole tree was an anonymous
 *     class in a test. So driver 'temporal' could ONLY ever reach the
 *     no-client throw — the recurring dump never fired itself. The providers
 *     now refuse at RESOLVE (config) time with a message naming exactly what
 *     the host must bind, instead of throwing deep inside install().
 *
 *  2. The payload contracts disagreed. Producers (BackupScheduleSpec,
 *     AppCallSpec) emit {interval_seconds, activity, …}; this publisher read
 *     `workflow`/`args`/`task_queue` and called startWorkflow ONCE per entry —
 *     so `interval_seconds` was silently DISCARDED and a "recurring schedule"
 *     was a single run. It is now read: given a RecurringScheduleClient the
 *     interval arms a real recurring schedule; given only the one-shot
 *     TemporalScheduleClient the status string SAYS the run is not recurring.
 *
 * The client is INJECTED and nothing dials at construction — a publisher that
 * dialled Temporal in its constructor would break the standalone-smoke gate and
 * would open a queue connection during a Laravel boot.
 *
 * Plain-PHP constructible, zero container, zero regex.
 */
final class TemporalSchedulePublisher implements SchedulePublisher
{
    public function __construct(
        private readonly string $dsn,
        private readonly ?TemporalScheduleClient $client = null,
        private readonly string $taskQueue = 'default',
    ) {}

    public function dsn(): string
    {
        return $this->dsn;
    }

    /** True when this publisher can actually arm a RECURRING schedule. */
    public function armsRecurring(): bool
    {
        return $this->client instanceof RecurringScheduleClient;
    }

    /**
     * Arm one schedule per configured spec entry, recurring when the spec
     * carries a cadence and the client can express one.
     *
     * @param  array<string, array<string, mixed>>  $schedules
     * @return array<string, string>
     */
    public function install(array $schedules): array
    {
        if ($this->client === null) {
            throw new RuntimeException(self::missingClientMessage(count($schedules)));
        }

        $status = [];

        foreach ($schedules as $id => $spec) {
            $id = (string) $id;
            $interval = $this->intervalOf($spec);
            $queue = (string) ($spec['task_queue'] ?? $this->taskQueue);
            $args = (array) ($spec['args'] ?? []);

            // Producers key the work on `activity` (a command/activity string
            // like 'teleframe:tstore backup'); the older surface spelled it
            // `workflow`. Accept both, prefer what the producers emit.
            $activity = (string) ($spec['activity'] ?? $spec['workflow'] ?? $id);

            if ($this->client instanceof RecurringScheduleClient && $interval !== null) {
                $scheduleId = $this->client->createOrUpdateSchedule(
                    $id,
                    $activity,
                    $interval,
                    $queue,
                    $args,
                );

                $status[$id] = sprintf(
                    'armed %s recurring every %ds (schedule %s, %s@%s)',
                    $activity,
                    $interval,
                    $scheduleId,
                    $queue,
                    $this->dsn,
                );

                continue;
            }

            // One-shot fallback. Named honestly: a started workflow runs once
            // and never again. A stated interval_seconds is passed along in the
            // payload rather than dropped; an ABSENT one is not fabricated as 0
            // (a zero cadence is not "no cadence" - it would mean fire forever).
            if ($interval !== null) {
                $args['interval_seconds'] = $interval;
            }

            $workflowId = $this->client->startWorkflow($activity, $queue, $args);

            $status[$id] = $interval === null
                ? sprintf('started ONCE, not recurring (no interval_seconds in spec) %s (%s@%s)', $activity, $workflowId, $this->dsn)
                : sprintf('started ONCE, not recurring — client cannot arm a cadence; interval_seconds=%d was passed in the payload (%s@%s)', $interval, $activity, $this->dsn);
        }

        return $status;
    }

    public function describe(): string
    {
        $line = "Schedule driver: temporal. tstore maintenance schedules are enabled.\n"
            ."Temporal DSN: {$this->dsn}, task queue: {$this->taskQueue}.";

        if ($this->client === null) {
            return $line."\nNo Temporal client is bound — install() will refuse until one is.";
        }

        if (! $this->client instanceof RecurringScheduleClient) {
            return $line."\nWARNING: the bound client is one-shot — schedules run ONCE per install, "
                .'not on a cadence. Bind a '.RecurringScheduleClient::class.' to arm real recurring schedules.';
        }

        return $line."\nRecurring schedules armed via ".RecurringScheduleClient::class.'.';
    }

    /**
     * The positive integer cadence from a spec entry, or null when absent /
     * non-positive. Zero or negative means "no cadence stated" — treating it
     * as a 0-second interval would arm a schedule that fires unthrottled.
     *
     * @param  array<string, mixed>  $spec
     */
    private function intervalOf(array $spec): ?int
    {
        $raw = $spec['interval_seconds'] ?? null;

        if ($raw === null || ! is_numeric($raw)) {
            return null;
        }

        $seconds = (int) $raw;

        return $seconds > 0 ? $seconds : null;
    }

    /**
     * The refusal a host actually needs to read: what is missing, and the one
     * thing it must bind. It does NOT claim temporal/sdk is a dependency of
     * this package — it is an OPTIONAL one (require-dev here), and the package
     * now supplies its own SDK-backed client, so reaching this message means
     * the client really is absent, not merely unset.
     */
    public static function missingClientMessage(int $scheduleCount = 0): string
    {
        return sprintf(
            'Schedule driver "temporal" is configured but no Temporal client is available, '
            .'refusing to silently drop %s. '
            .'Install the optional runtime dependency (composer require temporal/sdk; it is '
            .'require-dev here, on purpose) so the package can build its own SDK-backed '
            .'recurring client, or bind %s in the container yourself — '
            .'implement %s instead to arm RECURRING schedules '
            .'(a plain TemporalScheduleClient can only start a single run). '
            .'Until then use driver "null" with the documented cron line, or your own scheduler.',
            $scheduleCount === 1 ? '1 scheduled job' : $scheduleCount.' scheduled jobs',
            TemporalScheduleClient::class,
            RecurringScheduleClient::class,
        );
    }
}
