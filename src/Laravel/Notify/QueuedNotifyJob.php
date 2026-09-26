<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Laravel\Notify;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use MeRezaRezaei\Teleframe\Notify\NotificationJob;
use MeRezaRezaei\Teleframe\Notify\NotifyService;

/**
 * QueuedNotifyJob — the Laravel-queue envelope for one notification send,
 * the transport behind LaravelQueueNotificationQueue (the async default for
 * any host whose `queue.default` is already async: `database` needs a table,
 * not a broker, so the queue-shaped default costs no new infrastructure).
 *
 * WHY A CLASS AND NOT THE RAW PAYLOAD: Laravel's Queue::push() serializes
 * the job OBJECT, so the payload cannot be a bare array (a closure job would
 * carry the send logic across the wire, which is exactly the closure the
 * NotificationJob docblock forbids). This object is the serializable unit and
 * holds nothing but the plain-array wire payload from
 * NotificationJob::toArray() — no session string, no bot token (targets are
 * chat ids / thread ids; the transport resolves credentials at handle time).
 *
 * ATTACHMENT CAVEAT (operator-visible, deliberate): the payload's
 * `attachment.path` is a local filesystem path. A worker on another host (or
 * another container) only finds it if `attachment_dir` is shared storage —
 * configure teleframe.notify.attachment_dir accordingly before running a
 * distributed worker.
 *
 * TWO WORKERS, TWO OWNERS (documented, not accidental):
 *   - the host's `php artisan queue:work` runs handle(): the send happens on
 *     the worker process and a throw propagates, so LARAVEL owns retry/failure
 *     (tries, backoff, failed_jobs) for that path;
 *   - `php artisan teleframe:notify work` calls the driver's consume(), where
 *     the DRIVER owns retry accounting (attempts+1 up to the cap, then
 *     tframe.notify.dl) before deleting the envelope.
 * A dead-letter envelope is inert by construction: handle() returns without
 * sending, so an operator inspecting tframe.notify.dl can never re-send by
 * accident.
 */
final class QueuedNotifyJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;

    /**
     * @param  array<string, mixed>  $payload  NotificationJob::toArray()
     * @param  bool  $deadLetter  true = parked for operator inspection; never sent
     */
    public function __construct(
        public readonly array $payload,
        public readonly bool $deadLetter = false,
    ) {}

    /**
     * The send. NotifyService is injected (CallQueuedHandler resolves it from
     * the container on the worker), and handle() rethrows by contract — the
     * logger never swallows.
     */
    public function handle(NotifyService $service): void
    {
        if ($this->deadLetter) {
            return;
        }

        $service->handle(NotificationJob::fromArray($this->payload));
    }
}
