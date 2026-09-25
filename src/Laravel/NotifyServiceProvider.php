<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Laravel;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Support\ServiceProvider;
use MeRezaRezaei\Teleframe\Bot\Services\BotClient;
use MeRezaRezaei\Teleframe\Laravel\Notify\ExceptionReporter;
use MeRezaRezaei\Teleframe\Notify\CapabilityCheck;
use MeRezaRezaei\Teleframe\Notify\CapabilityTable;
use MeRezaRezaei\Teleframe\Notify\FacadeSupport;
use MeRezaRezaei\Teleframe\Notify\HtmlAttachment;
use MeRezaRezaei\Teleframe\Notify\Level;
use MeRezaRezaei\Teleframe\Notify\MessageSegmenter;
use MeRezaRezaei\Teleframe\Notify\NotificationJob;
use MeRezaRezaei\Teleframe\Notify\NotificationQueueContract;
use MeRezaRezaei\Teleframe\Notify\NotificationSender;
use MeRezaRezaei\Teleframe\Notify\NotifyCommand;
use MeRezaRezaei\Teleframe\Notify\NotifyService;
use MeRezaRezaei\Teleframe\Notify\SyncNotificationQueue;
use MeRezaRezaei\Teleframe\Notify\Topic;
use MeRezaRezaei\Teleframe\Store\Schedules\NullSchedulePublisher;
use MeRezaRezaei\Teleframe\Store\Schedules\SchedulePublisher;
use RuntimeException;

/**
 * NotifyServiceProvider — self-contained wiring for the notification core
 * (design §2/§9/G9): config merge (teleframe.notify.*), facade accessor
 * binding (FacadeSupport::SERVICE_KEY), queue seam (sync default), null
 * schedule seam, and the CLI command. Registered via composer.json
 * extra.laravel.providers — deliberately NOT hooked into
 * TeleframeServiceProvider (parallel-session ownership, never-commit).
 *
 * All container seams mirror the fixed teleclient.* convention; hosts
 * rebind any key (e.g. a real queue via the async driver, wave 2).
 */
final class NotifyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/config/notify.php', 'teleframe.notify');

        $config = $this->app->make('config');

        $this->registerQueue($config);

        // Exception reporting seam: the renderer (HtmlAttachment) shipped
        // earlier but nothing fed it, so a Laravel exception only reached
        // Telegram when the host called Notify::report() by hand. The reporter
        // is bound here and reads teleframe.notify.exceptions — INERT BY
        // DEFAULT, because auto-sending every exception to a chat is an
        // operator decision, not a package default.
        $this->app->singleton(ExceptionReporter::class, static fn (): ExceptionReporter => new ExceptionReporter(
            enabled: (bool) ($config->get('teleframe.notify.exceptions.enabled') ?? false),
        ));

        // Schedule seam: null by default — probe-only until a host rebinds
        // a real SchedulePublisher (Temporal adapter is wave 2).
        $this->app->singleton(NotifyCommand::SCHEDULES_KEY, static fn (): SchedulePublisher => new NullSchedulePublisher);

        // BotClient is NOT autowirable: its ctor takes a required `string
        // $botToken`, so without this binding `$app->make(NotificationSender
        // ::class)` below throws BindingResolutionException on EVERY
        // install — the Notify facade could not even be resolved, token
        // configured or not. Binding it here keeps the facade callable and
        // inert: an empty token builds a BotClient that only fails when a
        // send actually reaches the transport, matching the package rule
        // "resolves and is callable, sends throw on first transport use".
        $this->app->bind(BotClient::class, static fn ($app): BotClient => new BotClient(
            (string) ($app->make('config')->get('teleframe.bot_token') ?? ''),
        ));

        $this->app->singleton(NotifyCommand::SERVICE_KEY, static function ($app) use ($config): NotifyService {
            $defaultChat = (string) ($config->get('teleframe.notify.default_chat') ?? '');

            // Topic registry: design §4 defaults (shipped by the sibling
            // Topic::defaults()) + host/package seeds merged from
            // teleframe.notify.topics — a row IS a decision. Rows map
            // 1:1 onto Topic::define(): name/level/description/chat/
            // thread_id/throttle_per_hour (threadId/throttle accepted as
            // camel legacy aliases).
            $registry = Topic::defaults();
            foreach ((array) ($config->get('teleframe.notify.topics') ?? []) as $row) {
                if (! is_array($row)) {
                    continue;
                }
                $registry = $registry->define(
                    name: (string) ($row['name'] ?? ''),
                    level: Level::fromPsr3((string) ($row['level'] ?? 'info')),
                    description: (string) ($row['description'] ?? ''),
                    chat: $row['chat'] ?? $defaultChat,
                    threadId: isset($row['thread_id']) ? (int) $row['thread_id'] : ($row['threadId'] ?? null),
                    throttlePerHour: isset($row['throttle_per_hour']) ? (int) $row['throttle_per_hour'] : ($row['throttle'] ?? null),
                );
            }

            // Capability rows: built-in table + host merge rows.
            $table = (new CapabilityTable)->merge((array) ($config->get('teleframe.notify.capabilities') ?? []));

            // MessageSegmenter is NOT autowirable (ctor: HtmlAttachment
            // renderer + string attachmentDir) — construct it explicitly
            // with the config'd temp seam ('' falls back to system temp).
            $segmenter = new MessageSegmenter(
                new HtmlAttachment,
                (string) ($config->get('teleframe.notify.attachment_dir') ?? sys_get_temp_dir()),
            );

            return new NotifyService(
                registry: $registry,
                checker: new CapabilityCheck($table),
                segmenter: $segmenter,
                queue: $app->make(NotifyCommand::QUEUE_KEY),
                sender: $app->make(NotificationSender::class),
                renderer: new HtmlAttachment,
                inlineBudget: (int) ($config->get('teleframe.notify.inline_budget') ?? 800),
                attachmentDir: (string) ($config->get('teleframe.notify.attachment_dir') ?? ''),
                premium: (bool) ($config->get('teleframe.notify.premium') ?? false),
            );
        });
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/config/notify.php' => config_path('teleframe-notify.php'),
            ], 'teleframe-notify-config');

            $this->commands([
                NotifyCommand::class,
            ]);
        }
    }

    private function registerQueue(Repository $config): void
    {
        $this->app->bind(NotifyCommand::QUEUE_KEY, static function ($app) use ($config): NotificationQueueContract {
            $driver = (string) ($config->get('teleframe.notify.queue') ?? 'sync');

            if ($driver === 'sync') {
                // Inline default: enqueue runs the shared handle() path in
                // the caller's process — correct ordering, zero infra. The
                // lazy container resolve breaks the service↔queue cycle.
                // (Statement body: `fn (): void => $expr` is a PHP fatal —
                // an arrow function always returns its body expression.)
                return new SyncNotificationQueue(
                    static function (NotificationJob $job) use ($app): void {
                        $app->make(NotifyCommand::SERVICE_KEY)->handle($job);
                    },
                );
            }

            if ($driver === 'amqp') {
                throw new RuntimeException('teleframe.notify.queue=amqp needs the wave-2 AmqpNotificationQueue (durable tframe.notify) — sync is the shipped default.');
            }

            throw new RuntimeException("unknown notify queue driver \"{$driver}\" — expected sync|amqp.");
        });
    }
}
