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
    | a chat is an operator decision. When enabled, the notification core is
    | bound to the host's exception handler and renders the exception to
    | self-contained, browser-openable HTML (HtmlAttachment).
    */
    'exceptions' => [
        'enabled' => (bool) env('TELEFRAME_NOTIFY_EXCEPTIONS', false),
        'level' => env('TELEFRAME_NOTIFY_EXCEPTIONS_LEVEL', 'error'),
        'topic' => env('TELEFRAME_NOTIFY_EXCEPTIONS_TOPIC', ''),
    ],

    /*
    | Queue choice: 'sync' (inline — the shipped default, zero infra,
    | correct ordering) or 'amqp' (durable tframe.notify, wave 2 — loud
    | without ext-amqp). The sync driver runs the one shared send process
    | in the caller's process.
    */
    'queue' => env('TELEFRAME_NOTIFY_QUEUE', 'sync'),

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
