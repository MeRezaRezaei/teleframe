<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Store\Schedules;

use RuntimeException;

/**
 * Temporal-backed SchedulePublisher (Task 3, Cycle 19).
 *
 * Implements the user's stated preference verbatim (2026-09-16): "i prefer
 * rabit mq to be used as queue and temporral for shcduls". RabbitMQ is the
 * queue; this is the schedule side, replacing the shipped NullSchedulePublisher
 * that made the temporal driver a throw.
 *
 * The client is INJECTED and resolved lazily for two reasons: a publisher that
 * dialled Temporal at construction would break the standalone-smoke gate, and a
 * schedule that cannot be faked cannot be tested. install() refuses LOUDLY when
 * no client is available — silently reporting a skipped sweep is how a backup
 * quietly stops happening.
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

    /**
     * Start one workflow per configured schedule. Returns per-schedule status,
     * keyed by schedule id, exactly like the null publisher's shape.
     *
     * @param  array<string, array<string, mixed>>  $schedules
     * @return array<string, string>
     */
    public function install(array $schedules): array
    {
        if ($this->client === null) {
            throw new RuntimeException(
                'No Temporal client configured for teleframe.app.schedules=temporal, '
                .'refusing to silently drop '.count($schedules).' scheduled job(s). '
                .'temporal/sdk is a dependency; a live client must be injected.',
            );
        }

        $status = [];
        foreach ($schedules as $id => $spec) {
            $workflow = (string) ($spec['workflow'] ?? $id);
            $args = (array) ($spec['args'] ?? []);
            $queue = (string) ($spec['task_queue'] ?? $this->taskQueue);
            $workflowId = $this->client->startWorkflow($workflow, $queue, $args);
            $status[(string) $id] = sprintf('started %s (%s@%s)', $workflow, $workflowId, $this->dsn);
        }

        return $status;
    }

    public function describe(): string
    {
        return "Schedule driver: temporal. tstore maintenance schedules are enabled.\n"
            ."Temporal DSN: {$this->dsn}, task queue: {$this->taskQueue}.";
    }
}
