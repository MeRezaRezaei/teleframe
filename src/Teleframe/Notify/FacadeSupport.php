<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Notify;

use MeRezaRezaei\Teleframe\Laravel\Facades\Notify;

/**
 * FacadeSupport — the plain-PHP bind-key anchor for the Notify module
 * (design §2/G9). Holds the fixed `teleclient.*` container seams so the
 * Laravel facade, the provider and the CLI command all resolve the same
 * keys without the core module depending on an artisan Command class.
 *
 * Keys are opaque wire names (AGENTS.md: fixed `teleclient.*` convention,
 * never renamed): the service key is the facade accessor, the queue key
 * is the NotificationQueueContract seam, the schedules key is the
 * SchedulePublisher-shaped seam (null default — see the provider).
 *
 * @see Notify
 */
final class FacadeSupport
{
    /** Container seam: NotifyService (built by NotifyServiceProvider). */
    public const SERVICE_KEY = 'teleclient.notify.service';

    /** Container seam: NotificationQueueContract (sync default). */
    public const QUEUE_KEY = 'teleclient.notify.queue';

    /** Container seam: SchedulePublisher (null default, Temporal later). */
    public const SCHEDULES_KEY = 'teleclient.notify.schedules';
}
