<?php

/*
|--------------------------------------------------------------------------
| Teleframe Notify — notification/logger core (design 2026-09-24)
|--------------------------------------------------------------------------
| Merged into config under the `teleframe.notify` key by
| NotifyServiceProvider (this package's own provider — registered via
| composer.json extra.laravel.providers). Hosts may publish and override
| any key; the facade resolves `teleclient.notify.service` from these.
|
| Topic = predefined log level: the 8 PSR-3 levels map to the notify chat
| (forum supergroup: each level = one message_thread_id). Rows below are
| the registry seeds merged over the sibling TopicRegistry::defaults() —
| edit level/chat/thread/throttle here without touching the engine.
*/

return [

    /*
    | Default target chat for the topic rows that carry no explicit chat:
    | '@channel' | chat_id | forum supergroup id. '' = unconfigured — the
    | facade stays constructible and callable; sends throw on first
    | transport use (TStore posture), never silent-drop.
    */
    'default_chat' => env('TELEFRAME_NOTIFY_CHAT', ''),

    /* Inline budget (chars) for the brief + metadata block in the message;
       the long body goes to the HTML file attachment instead (§7). */
    'inline_budget' => (int) env('TELEFRAME_NOTIFY_INLINE_BUDGET', 800),

    /* Temp dir seam for rendered attachments ('' = system temp). */
    'attachment_dir' => env('TELEFRAME_NOTIFY_ATTACHMENT_DIR', ''),

    /* Default premium flag — raises capability limits (×2 file, ×4.5
       send-rate rows). Per-send override: PendingNotify::premium(bool). */
    'premium' => (bool) env('TELEFRAME_NOTIFY_PREMIUM', false),

    /*
    | Exception reporting. OFF by default: sending every Laravel exception to
    | a chat is an operator decision, not a package default.
    |
    | When 'enabled' is true the package registers a reportable callback on
    | the HOST's own exception handler
    | (Illuminate\Contracts\Debug\ExceptionHandler::reportable — the seam
    | Sentry/Bugsnag use), so an unhandled exception is rendered to a
    | self-contained, browser-openable HTML file and delivered to the notify
    | chat with no host code. The host's render path, its log line and its
    | dontReport list are untouched: this is a guest on the host's pipeline,
    | never its owner. A notification failure is logged and swallowed — an
    | exception handler that itself throws would REPLACE the exception the
    | host was reporting.
    |
    | What is actually sent is the exception CLASS, a short REDACTED summary,
    | the code and file:line. Never a stack trace, and never an unredacted
    | string — a session string, auth key or bot token quoted inside an
    | exception message is replaced with [redacted] before it leaves the
    | process (ExceptionRedactor).
    |
    | 'topic' empty (default) → the browser-renderable HTML report on the
    | 'report' topic. 'topic' set → a PSR-3 line on that topic row at
    | 'level' ('error' by default), for operators who want exceptions in the
    | same stream as the rest of their log.
    */
    'exceptions' => [
        'enabled' => (bool) env('TELEFRAME_NOTIFY_EXCEPTIONS', false),
        'level' => env('TELEFRAME_NOTIFY_EXCEPTIONS_LEVEL', 'error'),
        'topic' => env('TELEFRAME_NOTIFY_EXCEPTIONS_TOPIC', ''),
    ],

    /*
    |--------------------------------------------------------------------------
    | Queue choice — the notification core is a QUEUE, so the shipped default
    | is queue-shaped (design §5; the owner: "it's just like using a queue to
    | queue sending that message into that channel with the way it should get
    | there"). `auto` is NOT "whatever is easiest" — it is the async posture
    | with a resolvable fallback, so a logger never silently blocks the host's
    | request on a Telegram round-trip.
    |
    |   'auto'    (DEFAULT) — pick the best async transport the host actually
    |             has, in order: (1) ext-amqp loaded → the durable AMQP driver
    |             (tframe.notify, tframe.notify.dl); (2) the host's own queue
    |             connection is async (database/redis/sqs/… — the `database`
    |             driver needs a table, not a broker) → the Laravel-queue
    |             driver; (3) nothing async is configured → the `queue_fallback`
    |             below, WITH a loud one-shot warning. Never a silent inline
    |             block: the warning is the point.
    |   'laravel' — force the host-queue driver (loud if unavailable).
    |   'amqp'    — force the AMQP driver (loud without ext-amqp).
    |   'sync'    — OPT-IN inline delivery: the handler runs in the caller's
    |             process, on the caller's thread. Correct for a CLI probe,
    |             a script, or a host that genuinely wants ordered inline
    |             sends; wrong for a web request's logger, because one slow
    |             Telegram call becomes the request's latency. Existing hosts
    |             pinned to 'sync' are untouched.
    |
    | What the resolved driver IS: `teleframe:notify work` prints it, and the
    | resolved description is bound as `teleclient.notify.queue.report`
    | (['configured' => …, 'resolved' => …, 'async' => bool, 'reason' => …,
    | 'connection' => …, 'queue' => …, 'dead_letter' => …]) so a health/doctor
    | command can show the operator the same answer the container resolved.
    */
    'queue' => env('TELEFRAME_NOTIFY_QUEUE', 'auto'),

    /*
    | Queue connection + queue name for the 'laravel' driver. '' connection =
    | follow the host's `queue.default` (the package never picks an infra the
    | host did not choose). The name is the Laravel queue the host's own
    | `queue:work` (or `teleframe:notify work`) drains; tframe.notify is an
    | opaque wire key, never renamed.
    */
    'queue_connection' => env('TELEFRAME_NOTIFY_QUEUE_CONNECTION', ''),
    'queue_name' => env('TELEFRAME_NOTIFY_QUEUE_NAME', 'tframe.notify'),

    /*
    | What 'auto' does when the host has NO async transport. 'sync' (default)
    | keeps notifications working — inline, plus a loud one-shot warning naming
    | this key — so a fresh install still notifies. 'throw' is the strict
    | opt-in: a host that believes it is queue-shaped gets a RuntimeException
    | at resolve time instead of a silent inline block.
    */
    'queue_fallback' => env('TELEFRAME_NOTIFY_QUEUE_FALLBACK', 'sync'),

    /* AMQP creds for the wave-2 driver (mirrors teleframe.tstore.amqp —
       guest/guest is a local-dev default; production hosts MUST set these). */
    'amqp' => [
        'host' => env('TELEFRAME_NOTIFY_AMQP_HOST', '127.0.0.1'),
        'port' => (int) env('TELEFRAME_NOTIFY_AMQP_PORT', 5672),
        'vhost' => env('TELEFRAME_NOTIFY_AMQP_VHOST', '/'),
        'user' => env('TELEFRAME_NOTIFY_AMQP_USER', 'guest'),
        'password' => env('TELEFRAME_NOTIFY_AMQP_PASSWORD', 'guest'),
    ],

    /*
    | Schedule seam: 'null' (off — probe only) or 'temporal' (wave 2).
    | The gap watchdog (backup heartbeat no-show) lands on this seam.
    */
    'schedules' => env('TELEFRAME_NOTIFY_SCHEDULES', 'null'),
    'schedules_dsn' => env('TELEFRAME_NOTIFY_TEMPORAL_DSN', '127.0.0.1:7233'),

    /*
    | Topic registry seeds (§4) — merged over TopicRegistry::defaults().
    | Level topics default to teleframe.notify.default_chat; a forum
    | supergroup maps each level to its own message_thread_id (1–8).
    | Domain topics: backup (heartbeat), backup.missing (watchdog alert),
    | report (report() lands here). Hosts add/override rows freely.
    */
    'topics' => [
        ['name' => 'app.debug', 'level' => 'debug', 'thread_id' => 1],
        ['name' => 'app.info', 'level' => 'info', 'thread_id' => 2],
        ['name' => 'app.notice', 'level' => 'notice', 'thread_id' => 3],
        ['name' => 'app.warning', 'level' => 'warning', 'thread_id' => 4],
        ['name' => 'app.error', 'level' => 'error', 'thread_id' => 5],
        ['name' => 'app.critical', 'level' => 'critical', 'thread_id' => 6],
        ['name' => 'app.alert', 'level' => 'alert', 'thread_id' => 7],
        ['name' => 'app.emergency', 'level' => 'emergency', 'thread_id' => 8],
        ['name' => 'backup', 'level' => 'info'],
        ['name' => 'backup.missing', 'level' => 'alert'],
        ['name' => 'report', 'level' => 'notice'],
    ],

    /*
    | Capability merge rows (§6) — the built-in table ships in
    | CapabilityTable (text_message 4096, caption 1024, media_album 10,
    | file_upload 50 MiB bot / 2 GiB mtproto ×2, send_rate 30 msg/s ×4.5,
    | per_chat_rate 1 msg/s ×4.5, topic_budget 60 msg/h ×4.5 — enforcement
    | of the rate rows is wave 3). A row IS a decision; merge overrides:
    |   ['feature' => 'file_upload', 'base' => 100, 'unit' => 'MiB',
    |    'premiumMultiplier' => 2.0]
    */
    'capabilities' => [],
];
