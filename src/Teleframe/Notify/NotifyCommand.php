<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Notify;

use Illuminate\Console\Command;
use MeRezaRezaei\Teleframe\Laravel\Facades\Notify as NotifyFacade;
use RuntimeException;

/**
 * artisan teleframe:notify (design §2, relocated by the assembly plan from
 * Laravel\Console into the Notify module so the bind-key constants live
 * beside FacadeSupport): the CLI shell over NotifyService.
 *
 * Actions:
 *   send       — probe one send through the facade (log path)
 *   topics     — list the topic registry rows
 *   work       — drain the async queue (sync driver: nothing to drain)
 *   watch      — watchdog state + check (wave 2 — loud "not shipped")
 *   schedules  — describe the schedule seam (probe/install, wave 2 install)
 *
 * Every dependency comes from the container through the public bind keys
 * below (mirrors TstoreCommand seams). The provider default resolves from
 * teleframe.notify config; hosts rebind any key.
 */
final class NotifyCommand extends Command
{
    /** Container seam: NotifyService (facade accessor — design §3). */
    public const SERVICE_KEY = FacadeSupport::SERVICE_KEY;

    /** Container seam: NotificationQueueContract. */
    public const QUEUE_KEY = FacadeSupport::QUEUE_KEY;

    /** Container seam: SchedulePublisher (null default). */
    public const SCHEDULES_KEY = FacadeSupport::SCHEDULES_KEY;

    private const ACTIONS = ['send', 'topics', 'work', 'watch', 'schedules'];

    protected $signature = 'teleframe:notify
        {action : send|topics|work|watch|schedules}
        {--brief=teleframe:notify probe : Message text for the send probe}
        {--topic= : Topic override for the send probe (default: level topic)}
        {--level=info : PSR-3 level for the send probe: debug|info|notice|warning|error|critical|alert|emergency}
        {--max=1 : Job count for work}';

    protected $description = 'Notification/logger core: send (probe), topics (list), work (drain queue), watch (wave 2), schedules';

    public function handle(): int
    {
        $action = (string) $this->argument('action');
        if (! in_array($action, self::ACTIONS, true)) {
            $this->error("unknown action \"{$action}\" — expected ".implode('|', self::ACTIONS).'.');

            return self::FAILURE;
        }

        try {
            return match ($action) {
                'send' => $this->send(),
                'topics' => $this->topics(),
                'work' => $this->work(),
                'watch' => $this->watch(),
                'schedules' => $this->schedules(),
            };
        } catch (RuntimeException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
    }

    private function send(): int
    {
        $level = Level::fromPsr3((string) $this->option('level'));
        $topic = (string) $this->option('topic');
        $job = NotifyFacade::log($level, (string) $this->option('brief'), ['source' => 'cli'], $topic !== '' ? $topic : null);
        $this->info("Enqueued notify job {$job} (".$level->value.($topic !== '' ? ", topic {$topic}" : ', topic '.$level->defaultTopic()).').');

        return self::SUCCESS;
    }

    private function topics(): int
    {
        $rows = $this->notifyService()->registry()->topics();
        if ($rows === []) {
            $this->info('No topics registered yet.');

            return self::SUCCESS;
        }

        $this->table(['name', 'level', 'description', 'chat', 'thread_id', 'throttle_per_hour'], array_map(
            static fn (Topic $def): array => $def->toRow(),
            $rows,
        ));

        return self::SUCCESS;
    }

    private function work(): int
    {
        $queue = $this->getLaravel()->make(self::QUEUE_KEY);
        if (! $queue->isAsync()) {
            $this->info('Queue driver is sync — nothing to drain. The amqp driver (wave 2) adds a real broker.');

            return self::SUCCESS;
        }

        $service = $this->notifyService();
        $max = max(1, (int) $this->option('max'));
        $handled = $queue->consume(
            static function (NotificationJob $job) use ($service): void {
                $service->handle($job);
            },
            $max,
        );
        $this->info("Drained {$handled} notify job(s).");

        return self::SUCCESS;
    }

    private function watch(): int
    {
        $this->error('teleframe:notify watch needs the wave-2 watchdog (NoShowWatchdog/WatchState) — not shipped in this slice.');

        return self::FAILURE;
    }

    private function schedules(): int
    {
        $publisher = $this->getLaravel()->make(self::SCHEDULES_KEY);
        $this->info($publisher->describe());

        return self::SUCCESS;
    }

    private function notifyService(): NotifyService
    {
        $service = $this->getLaravel()->make(self::SERVICE_KEY);
        if (! $service instanceof NotifyService) {
            throw new RuntimeException(self::SERVICE_KEY.' must bind a NotifyService.');
        }

        return $service;
    }
}
