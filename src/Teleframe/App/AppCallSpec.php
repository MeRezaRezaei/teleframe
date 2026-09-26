<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\App;

/**
 * AppCallSpec (design §2/G4, §5) — builds the SchedulePublisher->install()
 * payload from a declarative app's scheduled calls: one
 * `app-call-{callName}` entry per AppCall, carrying the interval, the
 * activity string the schedule host fires (`telegram.app.run-call
 * {app} {call}` → AppRuntime::runCall) and the app/call names the payload
 * route is keyed on. Mirrors BackupScheduleSpec::installSpec() exactly in
 * posture and return contract; the payload gains `app` and `call` keys on
 * top of the shared `interval_seconds`/`activity` shape so a schedule host
 * can re-dispatch without parsing the activity string.
 *
 * Posture (design §5): schedules ride the existing SchedulePublisher seam
 * — the NullSchedulePublisher default records `skipped` per schedule, and
 * installSpec() is safe to hand to it unconfigured. Config, not
 * construction, decides whether schedules run.
 *
 * `interval_seconds` IS the cadence, and the recurring half of the schedule
 * seam (Store\Schedules\RecurringScheduleClient) reads it: bind that and each
 * call recurs on its own interval. Bind only the one-shot
 * TemporalScheduleClient and the publisher says so in its status rather than
 * implying a cadence it cannot honour. Under the 'null' default neither key is
 * touched.
 *
 * Pure data, no container, plain-PHP constructible (standalone-smoke).
 * Zero regex.
 */
final class AppCallSpec
{
    /**
     * The SchedulePublisher->install() payload for one app:
     * {app-call-{callName} => {interval_seconds, activity, app, call}}.
     *
     * @return array<string, array{interval_seconds: int, activity: string, app: string, call: string}>
     */
    public function installSpec(AppDefinition $app): array
    {
        $spec = [];

        foreach ($app->calls() as $call) {
            $spec[self::callId($app, $call)] = [
                'interval_seconds' => $call->intervalSeconds,
                'activity' => 'telegram.app.run-call '.$app->name.' '.$call->name,
                'app' => $app->name,
                'call' => $call->name,
            ];
        }

        return $spec;
    }

    /**
     * The wire key one scheduled call installs under (design §5):
     * `app-call-{callName}` — the id a schedule host (and
     * AppCommand calls) addresses for this app's call.
     */
    public function callId(AppDefinition $app, AppCall $call): string
    {
        return 'app-call-'.$call->name;
    }
}
