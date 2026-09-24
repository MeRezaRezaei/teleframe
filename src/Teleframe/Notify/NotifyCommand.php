<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Notify;

use Illuminate\Console\Command;
use MeRezaRezaei\Teleframe\Handler\InMemoryCache;
use MeRezaRezaei\Teleframe\Laravel\Facades\Notify as NotifyFacade;
use MeRezaRezaei\Teleframe\Store\Schedules\SchedulePublisher;
use Psr\Log\LoggerInterface;
use Psr\SimpleCache\CacheInterface;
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
 *   watch      — wave-2 watchdog: register/status/touch/check
 *                (--register=TOPIC --every=SECS, --touch=TOPIC, --check)
 *   schedules  — wave-2 schedule seam: describe() (default), probe-install
 *                the watchdog check through it (--install)
 *
 * Every dependency comes from the container through the public bind keys
 * below (mirrors TstoreCommand seams). The provider default resolves from
 * teleframe.notify config; hosts rebind any key. The watchdog is built
 * from the container seams here (PSR-16 cache → WatchState, queue →
 * alert sender, optional PSR-3 logger) with the InMemoryCache fallback —
 * no watchdog bind key exists yet (integrator wave wires the provider).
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
        {--max=1 : Job count for work}
        {--register= : Watchdog: watch this topic (needs --every)}
        {--every= : Watchdog: expected heartbeat interval seconds for --register}
        {--touch= : Watchdog: record a heartbeat for this topic as observed now}
        {--check : Watchdog: run the no-show check and print the alerts}
        {--install : Schedules: probe-install the watchdog check through the schedule seam}';

    protected $description = 'Notification/logger core: send (probe), topics (list), work (drain queue), watch (register/status/check), schedules (probe/install)';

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

    /**
     * Wave-2 watchdog surface (design §8): register a watched topic
     * (--register/--every), record a heartbeat (--touch), run the
     * no-show check (--check — alerts land on `{topic}.missing`) and
     * always print the registration status. No options = status only.
     */
    private function watch(): int
    {
        $watchdog = $this->watchdog();

        $register = (string) $this->option('register');
        if ($register !== '') {
            $every = (int) $this->option('every');
            if ($every <= 0) {
                $this->error('--register needs --every=N (expected heartbeat interval in seconds, > 0).');

                return self::FAILURE;
            }
            $watchdog->register($register, $every);
            $this->info("Registered watchdog topic \"{$register}\" (expect a heartbeat every {$every}s — no-show lands on {$register}.missing).");
        }

        $touch = (string) $this->option('touch');
        if ($touch !== '') {
            $watchdog->touch($touch);
            $this->info("Recorded heartbeat for \"{$touch}\" (last-seen = now).");
        }

        if ((bool) $this->option('check')) {
            $alerts = $watchdog->check();
            if ($alerts === []) {
                $this->info('Watchdog check: no no-show alerts — every watched topic is within its expected window.');
            } else {
                $this->table(
                    ['topic', 'expected_every_s', 'last_seen_s', 'age_s'],
                    array_map(static fn (WatchAlert $alert): array => $alert->toRow(), $alerts),
                );
                $this->warn(count($alerts).' no-show alert(s) — emitted at alert level and enqueued on the <topic>.missing topic when a notify queue is wired.');
            }
        }

        return $this->watchStatus($watchdog);
    }

    /**
     * Wave-2 schedule seam (design §8): default = describe() the
     * SchedulePublisher binding (null driver: schedules off); --install
     * probes install() with the watchdog registrations as the schedule
     * payload (interval = min over the rows, activity
     * teleframe.notify.check-no-show) and prints the per-schedule status
     * the publisher returned.
     */
    private function schedules(): int
    {
        $publisher = $this->getLaravel()->make(self::SCHEDULES_KEY);
        if (! $publisher instanceof SchedulePublisher) {
            throw new RuntimeException(self::SCHEDULES_KEY.' must bind a SchedulePublisher.');
        }

        if (! (bool) $this->option('install')) {
            $this->info($publisher->describe());

            return self::SUCCESS;
        }

        $registrations = $this->watchdog()->registrations();
        if ($registrations === []) {
            $this->warn('No watchdog registrations — nothing to install. Register first: teleframe:notify watch --register=backup --every=3600.');

            return self::SUCCESS;
        }

        $intervals = array_map(
            static fn (array $registration): int => (int) $registration['expected_every'],
            $registrations,
        );
        $status = $publisher->install([
            'teleframe.notify.watchdog' => [
                'interval_seconds' => min($intervals),
                'activity' => 'teleframe.notify.check-no-show',
                'registrations' => $registrations,
            ],
        ]);

        $rows = [];
        foreach ($status as $id => $state) {
            $rows[] = ['schedule' => (string) $id, 'status' => (string) $state];
        }
        $this->table(['schedule', 'status'], $rows);

        return self::SUCCESS;
    }

    /**
     * Build the wave-2 watchdog from the container seams (no dedicated
     * bind key yet): PSR-16 cache → WatchState (InMemoryCache fallback,
     * Teleframe.php pattern), the notify queue → alert sender, optional
     * PSR-3 logger. Plain-PHP constructible — no provider change needed.
     */
    private function watchdog(): NoShowWatchdog
    {
        $app = $this->getLaravel();

        $cache = $app->bound(CacheInterface::class) ? $app->make(CacheInterface::class) : null;
        if (! $cache instanceof CacheInterface) {
            $cache = new InMemoryCache;
        }

        $queue = $app->make(self::QUEUE_KEY);
        $notify = $queue instanceof NotificationQueueContract ? $queue : null;

        $logger = $app->bound(LoggerInterface::class) ? $app->make(LoggerInterface::class) : null;
        $logger = $logger instanceof LoggerInterface ? $logger : null;

        return new NoShowWatchdog(
            state: new WatchState($cache),
            notify: $notify,
            logger: $logger,
        );
    }

    /** Print the registration status table (registrations, last-seen, age, state). */
    private function watchStatus(NoShowWatchdog $watchdog): int
    {
        $registrations = $watchdog->registrations();
        if ($registrations === []) {
            $this->info('No watchdog registrations in this process. Register one: teleframe:notify watch --register=backup --every=3600 (the backup heartbeat no-show lands on backup.missing).');

            return self::SUCCESS;
        }

        $now = time();
        $rows = [];
        foreach ($registrations as $topic => $registration) {
            $expected = (int) $registration['expected_every'];
            $lastSeen = $watchdog->lastSeen($topic);
            $elapsed = $lastSeen === null ? null : $now - $lastSeen;
            $rows[] = [
                'topic' => $topic,
                'expect_every_s' => $expected,
                'last_seen' => $lastSeen === null ? 'never (grace)' : date('c', $lastSeen),
                'age_s' => $elapsed === null ? '-' : (string) $elapsed,
                'status' => $lastSeen === null ? 'grace' : ($elapsed > $expected ? 'overdue' : 'ok'),
            ];
        }
        $this->table(['topic', 'expect_every_s', 'last_seen', 'age_s', 'status'], $rows);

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
