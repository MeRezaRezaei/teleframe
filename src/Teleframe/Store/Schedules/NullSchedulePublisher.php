<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Store\Schedules;

/**
 * NullSchedulePublisher (plan W8): the default seam — schedules off.
 * install() records nothing (returns per-schedule 'skipped' state) and
 * describe() explains how to switch on a real scheduler. The store is
 * fully functional without schedules: they are convergence conveniences
 * (registry sweep, cache prune, media index), not correctness gates.
 */
final class NullSchedulePublisher implements SchedulePublisher
{
    public function install(array $schedules): array
    {
        $status = [];
        foreach ($schedules as $id => $spec) {
            $status[$id] = 'skipped (null schedule driver)';
        }

        return $status;
    }

    public function describe(): string
    {
        return "Schedule driver: null. tstore maintenance schedules are off.\n"
            .'Set teleframe.tstore.schedules=temporal (Temporal at teleframe.tstore.schedules_dsn, '
            .'default 127.0.0.1:7233 namespace default) to enable sweeps.';
    }
}
