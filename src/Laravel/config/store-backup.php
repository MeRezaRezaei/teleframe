<?php

/*
|--------------------------------------------------------------------------
| Teleframe Store Backup — the DB-dump surface (design 2026-09-24 §7)
|--------------------------------------------------------------------------
| Merged into config under the `teleframe.store.backup` key by
| StoreBackupServiceProvider (this package's OWN provider — registered via
| composer.json extra.laravel.providers, deliberately NOT hooked into
| TeleframeServiceProvider). Hosts may publish and override any key; the
| facade resolves `teleclient.store.backup.service` from these.
|
| The verbatim's default install: a Laravel host dumps its database on a
| schedule into a per-bucket Telegram channel (sealed by default), keeps a
| run ledger, and heartbeats the Notify gap watchdog so a missed dump
| alerts on `backup.missing`.
|
| Runtime posture: DB credentials are env-at-run ONLY (MYSQL_PWD /
| PGPASSWORD in the forked dump process env — ps-safe) — never argv,
| never config, never manifests/index rows/queue payloads/logs. There is
| deliberately NO TELEFRAME_STORE_BACKUP_PASSWORD key, ever.
*/

return [

    /* Master switch: ''/false = the service stays constructible but the
       watchdog registration and schedule install are skipped. */
    'enabled' => (bool) env('TELEFRAME_STORE_BACKUP_ENABLED', true),

    'schedule' => [
        /* Per-schedule switch (design §5: the default install ships it ON
           — the watchdog heartbeat is live from day one, no Temporal
           required). The top-level `enabled` master switch gates the
           whole module; this gates the schedule+watchdog wiring. */
        'enabled' => (bool) env('TELEFRAME_STORE_BACKUP_SCHEDULE_ENABLED', true),
        /* Daily default (verbatim: "backup ... in schedules"). */
        'interval_seconds' => (int) env('TELEFRAME_STORE_BACKUP_INTERVAL', 86400),
        /* SchedulePublisher seam: 'null' (off — probe only) or 'temporal'.
           NULL DEFAULT = the one-line cron posture:
           `0 0 * * * cd $APP && php artisan teleframe:tstore backup`.

           READ THIS BEFORE SETTING IT TO 'temporal'. 'temporal' needs the
           Temporal PHP SDK, an OPTIONAL runtime dependency of this package
           (require-dev here, on purpose). With `composer require
           temporal/sdk` present the package builds its own SDK-backed
           recurring client and arms interval_seconds with no code of yours. An
           app that binds
           MeRezaRezaei\Teleframe\Store\Schedules\RecurringScheduleClient in the
           container WINS over that, verbatim; bind the one-shot
           ...\Schedules\TemporalScheduleClient instead and it can only start a
           single run per install. With neither, the key REFUSES AT BOOT by
           name and never degrades to 'off' — keep 'null' + cron until then. */
        'publisher' => env('TELEFRAME_STORE_BACKUP_SCHEDULES', 'null'),
        /* Frontend address handed to your bound Temporal client. Nothing in
           this package dials it — your TemporalScheduleClient does. */
        'dsn' => env('TELEFRAME_STORE_BACKUP_TEMPORAL_DSN', '127.0.0.1:7233'),
        /* Task queue your bound client posts the schedules to. Read by the
           provider; it was previously read from a key no config file defined,
           so it could only ever have been the default. */
        'task_queue' => env('TELEFRAME_STORE_BACKUP_TEMPORAL_TASK_QUEUE', 'default'),
        /* Watchdog grace: expect-every = interval × this (default one
           missed cycle + grace); floor 3600 s enforced in the provider. */
        'watchdog_expect_multiplier' => (int) env('TELEFRAME_STORE_BACKUP_WATCHDOG_MULT', 2),
    ],

    'target' => [
        /* 0 = reuse teleframe.tstore.account_id (the MTProto account whose
           dialogs host the store buckets). */
        'account_id' => (int) env('TELEFRAME_STORE_BACKUP_ACCOUNT', 0),
        /* Bucket name → the registry title is 'teleframe-backup:'.$bucket
           (ChannelRegistry::PREFIX_BACKUP). */
        'bucket' => env('TELEFRAME_STORE_BACKUP_BUCKET', 'default'),
        /* channel|group — wave-2 non-bot peers; slice 1 = the owned
           broadcast channel. */
        'peer_type' => env('TELEFRAME_STORE_BACKUP_PEER_TYPE', 'channel'),
        /* Sealed default ("put pass on whatever you send there"). */
        'passphrase' => env('TELEFRAME_STORE_BACKUP_PASSPHRASE', ''),
        'mode' => env('TELEFRAME_STORE_BACKUP_MODE', 'sealed'),
        /* Wave 2: int[]|string[] user ids/usernames to invite — never
           session strings. */
        'members' => [],
    ],

    /* Wave 2-D multi-target rows (design §6 channel/group targets). Each
       row is ONE backup destination beyond the singular 'default' target
       above — bucket (registry title suffix, ChannelRegistry::PREFIX_BACKUP
       . $bucket), peer_id + access_hash (the dialed inputPeerChannel),
       peer_type channel|group, mode, the seal passphrase, and members.

       peer_type: 'channel' (owned broadcast channel OR a channel the
       account was added to) | 'group' (supergroup the account joined or
       was invited into) — both dial as inputPeerChannel, so the existing
       send path works unchanged; what differs is membership semantics.

       members: int[]|string[] user ids/usernames to invite via
       PeerMembership::ensureMember (channels.inviteToChannel) — NEVER
       session strings.

       Non-owned peers REQUIRE mode=sealed ("put pass on whatever you send
       there") — a row IS a decision; config-merge refuses raw for them.
       The singular 'target' block stays the back-compat default: when
       'targets' is empty the provider builds the registry from the
       singular block (i.e. the default row), so existing installs are
       untouched. */
    'targets' => [
        // [
        //     'bucket' => 'nightly',
        //     'peer_id' => 0,
        //     'access_hash' => 0,
        //     'peer_type' => 'channel',   // channel|group
        //     'mode' => 'sealed',
        //     'passphrase' => env('TELEFRAME_STORE_BACKUP_TARGET_NIGHTLY_PASSPHRASE', ''),
        //     'members' => [],            // int[]|string[] user ids/usernames to invite
        // ],
    ],

    'database' => [
        /* '' = unconfigured (read the host DB config at run time). The
           provider binds a dumper that still lets the service construct
           and throws loud on first dump() — no silent no-op. */
        'driver' => env('TELEFRAME_STORE_BACKUP_DB_DRIVER', ''),
        'host' => env('TELEFRAME_STORE_BACKUP_DB_HOST', ''),
        'port' => (int) env('TELEFRAME_STORE_BACKUP_DB_PORT', 0),
        'database' => env('TELEFRAME_STORE_BACKUP_DB_DATABASE', ''),
        'user' => env('TELEFRAME_STORE_BACKUP_DB_USER', ''),
        'socket' => env('TELEFRAME_STORE_BACKUP_DB_SOCKET', ''),
        /* Optional table whitelist; [] = whole database. */
        'tables' => [],
        // password: env-only at run time (MYSQL_PWD / PGPASSWORD) — never in config/rows/logs
    ],

    /* '' = storage/framework/teleframe-dumps (host Laravel storage; the
       DumpWorkspace creates it 0700). */
    'spool_dir' => env('TELEFRAME_STORE_BACKUP_SPOOL_DIR', ''),

    /* sync|amqp — the upload queue driver the BACKUP runs on; reuses the
       tstore upload queue seams (there is ONE queue: the backup dump is
       uploaded by the same StoreService the tstore seam builds, so this key
       decides which driver builds the shared teleclient.tstore.queue).
       Read by StoreBackupServiceProvider::registerUploadQueue().

       '' | 'sync' (the default) DEFER to teleframe.tstore.queue — a host's
       existing tstore config is untouched. 'amqp' names a driver and
       overrides it (broker options stay teleframe.tstore.amqp.*). Any other
       value throws LOUD at resolve time — a backup that quietly degrades to
       an inline upload is the failure this key exists to prevent. */
    'queue' => env('TELEFRAME_STORE_BACKUP_QUEUE', 'sync'),
];
