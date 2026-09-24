<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Laravel\Facades;

use Illuminate\Support\Facades\Facade;
use MeRezaRezaei\Teleframe\App\AppCall;
use MeRezaRezaei\Teleframe\App\AppDefinition;
use MeRezaRezaei\Teleframe\App\AppMode;
use MeRezaRezaei\Teleframe\App\AppRuntime;
use MeRezaRezaei\Teleframe\App\AppSupport;
use MeRezaRezaei\Teleframe\App\AppTrigger;

/**
 * TelegramApp facade (design 2026-09-24 §3): THE code face of the bot/user
 * app framework — "just give me a facade in codes to call for what i want
 * from it". Builds declarative apps (name, mode bot|user, chat triggers,
 * scheduled telegram calls) and hands them to the one shared handler
 * pipeline; scheduled calls ride the SchedulePublisher seam
 * (app-call-{name} installSpec, NullSchedulePublisher default).
 *
 *     $respond = AppTrigger::on('updateNewMessage', function (Update $u): void {
 *         if (($u->array['message']['text'] ?? '') === '/ping') {
 *             TelegramApp::service()->sendPong($u->accountId); // host closure owns the send
 *         }
 *     });
 *
 *     TelegramApp::define('echo-bot', AppMode::Bot,
 *         triggers: [$respond],
 *         calls:    [AppCall::every('status-ping', 3600, 'messages.sendMessage', ['peer' => '@ops', 'message' => 'alive'])],
 *     );
 *     TelegramApp::register(TelegramApp::list('echo-bot'));
 *
 *     TelegramApp::calls();                             // installSpec preview: app-call-status-ping
 *     TelegramApp::runCall('echo-bot', 'status-ping');  // invoke the catalog method now (offline probe)
 *
 * Class name safety: this short name is NOT the Vault model
 * `Vault\TelegramApp` (API-app credentials, src/Teleframe/Vault/) — the
 * facade lives in Laravel\Facades, a distinct FQCN and noun (program vs
 * credentials).
 *
 * Unconfigured (no teleframe.app.apps, null schedules): resolves and is
 * callable — the transport throws loud on first use, never silent-drop.
 *
 * @method static AppDefinition define(string $name, AppMode $mode, array $triggers = [], array $calls = [])
 * @method static string register(AppDefinition $app) // → AppRuntime::register
 * @method static array list() // registry rows
 * @method static array calls() // installSpec preview for all registered apps
 * @method static mixed runCall(string $app, string $call) // offline/on-demand scheduled-call probe
 * @method static AppRuntime service()
 *
 * @see AppSupport
 * @see AppRuntime
 */
class TelegramApp extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return AppSupport::SERVICE_KEY;
    }
}
