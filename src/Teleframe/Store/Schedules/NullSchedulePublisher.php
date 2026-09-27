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

    /**
     * What the operator reads FIRST when a job is not firing. So it names keys
     * THAT EXIST AND ARE READ.
     *
     * It used to say "Set teleframe.tstore.schedules=temporal (Temporal at
     * teleframe.tstore.schedules_dsn…)". Both keys exist in config and NEITHER
     * is read by any code: the tstore seam is hardcoded to this very class
     * (TeleframeServiceProvider binds `teleclient.tstore.schedules` to
     * `new NullSchedulePublisher` in a closure that takes no config), so
     * TELEFRAME_TSTORE_SCHEDULES=temporal changed nothing at all. An
     * instruction an operator can follow to the letter and still get nothing is
     * the dead-config failure in its worst shape, and it was printed by the very
     * class that means "off".
     *
     * The keys listed here are the two this seam is actually selected by, both
     * read by real providers. They are spelled out in FULL, never abbreviated,
     * because SchedulePublisherDescriptionTest extracts every `teleframe.*`
     * token out of this text and proves a provider really reads it: a key that
     * cannot be checked is a key that will drift back into being a lie.
     *
     * `teleframe.tstore.schedules` and `teleframe.notify.schedules` are
     * deliberately NOT named, and the reason has CHANGED since this text was
     * corrected: they were unwired then, and are WIRED now (commit ab1961bc
     * gives both providers the same resolver seam and refusal posture). They
     * are still not named, because on those two seams nothing ever calls
     * install() — `teleframe:tstore schedules` and the notify command only
     * print describe() — so a reader who followed this text would set a driver
     * and still get no job. An honest instruction needs an armed seam behind
     * it; when one exists, the two keys belong in this list.
     *
     * 'temporal' needs the optional temporal/sdk (composer require
     * temporal/sdk); without it the providers REFUSE at resolve time by name
     * rather than degrading to this class.
     */
    public function describe(): string
    {
        return "Schedule driver: null. Nothing is scheduled — no job will fire.\n"
            ."To arm them, set one of the two drivers that are actually read:\n"
            .'  - teleframe.app.schedules=temporal for app calls '
            ."(teleframe.app.schedules_dsn, teleframe.app.schedules_task_queue)\n"
            .'  - teleframe.store.backup.schedule.publisher=temporal for the database backup '
            .'(teleframe.store.backup.schedule.dsn, teleframe.store.backup.schedule.task_queue)'."\n"
            ."'temporal' needs the optional temporal/sdk (composer require temporal/sdk); "
            .'with it absent the provider refuses by name rather than staying off.';
    }
}
