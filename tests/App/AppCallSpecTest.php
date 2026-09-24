<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\App;

use MeRezaRezaei\Teleframe\App\AppCall;
use MeRezaRezaei\Teleframe\App\AppCallSpec;
use MeRezaRezaei\Teleframe\App\AppDefinition;
use MeRezaRezaei\Teleframe\App\AppMode;
use MeRezaRezaei\Teleframe\App\AppTrigger;
use MeRezaRezaei\Teleframe\Handler\Update;
use PHPUnit\Framework\TestCase;

/**
 * AppCallSpec (design §2/G4, §5) — the declarative-app → SchedulePublisher
 * payload composer: one `app-call-{callName}` entry per AppCall, carrying
 * interval_seconds, the activity string the schedule host fires
 * (`telegram.app.run-call {app} {call}`), and the app/call names the
 * payload route is keyed on. callId() is the wire key form.
 */
final class AppCallSpecTest extends TestCase
{
    private AppCallSpec $spec;

    protected function setUp(): void
    {
        $this->spec = new AppCallSpec;
    }

    private static function handler(): \Closure
    {
        return static function (Update $u): void {};
    }

    private function app(array $calls = []): AppDefinition
    {
        return AppDefinition::define('echo-bot', AppMode::User, [
            AppTrigger::on('updateNewMessage', self::handler()),
        ], $calls);
    }

    public function test_install_spec_builds_one_app_call_payload_entry_per_call(): void
    {
        $spec = $this->spec->installSpec($this->app([
            AppCall::every('status-ping', 3600, 'messages.sendMessage', ['message' => 'alive']),
            AppCall::every('health', 60, 'messages.sendMessage', ['message' => 'ok']),
        ]));

        self::assertSame(['app-call-status-ping', 'app-call-health'], array_keys($spec));
        self::assertSame([
            'interval_seconds' => 3600,
            'activity' => 'telegram.app.run-call echo-bot status-ping',
            'app' => 'echo-bot',
            'call' => 'status-ping',
        ], $spec['app-call-status-ping']);
        self::assertSame([
            'interval_seconds' => 60,
            'activity' => 'telegram.app.run-call echo-bot health',
            'app' => 'echo-bot',
            'call' => 'health',
        ], $spec['app-call-health']);
    }

    public function test_call_id_is_the_app_call_wire_key(): void
    {
        $app = $this->app([AppCall::every('status-ping', 3600, 'messages.sendMessage')]);
        $call = $app->calls()[0];

        self::assertSame('app-call-status-ping', $this->spec->callId($app, $call));
        // The id is a call-name key — two apps with the same call name collide on purpose.
        self::assertSame('app-call-status-ping', $this->spec->callId(
            AppDefinition::define('other-bot', AppMode::User, calls: [AppCall::every('status-ping', 10, 'sendMessage')]),
            AppCall::every('status-ping', 10, 'sendMessage'),
        ));
    }

    public function test_install_spec_with_no_calls_yields_an_empty_payload(): void
    {
        self::assertSame([], $this->spec->installSpec($this->app()));
    }
}
