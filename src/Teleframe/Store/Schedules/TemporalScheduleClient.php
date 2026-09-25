<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Store\Schedules;

/**
 * The Temporal boundary (Task 3, Cycle 19), kept as a seam so schedule logic
 * is testable without a Temporal server and constructible without a container.
 */
interface TemporalScheduleClient
{
    public function startWorkflow(string $workflow, string $taskQueue, array $args): string;
}
