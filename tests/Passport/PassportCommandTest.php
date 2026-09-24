<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Passport;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;
use MeRezaRezaei\Teleframe\Laravel\Console\PassportCommand;
use MeRezaRezaei\Teleframe\Laravel\PassportServiceProvider;
use MeRezaRezaei\Teleframe\Passport\PassportConfig;
use MeRezaRezaei\Teleframe\Passport\PassportLoginException;
use MeRezaRezaei\Teleframe\Passport\PassportLoginService;
use MeRezaRezaei\Teleframe\Passport\PassportSupport;
use MeRezaRezaei\Teleframe\Tests\Schema\TestCase;

/**
 * `teleframe:passport` — the CLI shell over the passport login surface
 * (design 2026-09-24 §7, NotifyCommand ACTIONS/match pattern): status
 * (config + ordered seams table), nonce (issue/consume replay-guard probe
 * through the SAME registry the webhook uses), flush (clear sweep). Unknown
 * action and RuntimeException → error + FAILURE. Every seam resolves through
 * the REAL PassportServiceProvider via the fixed teleclient.passport.* keys.
 * The unconfigured module (enabled=false) RESOLVES and login() stays loud —
 * never a silent drop (the facade/CLI identity probe).
 */
final class PassportCommandTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->app->make(Kernel::class)->registerCommand(new PassportCommand);
    }

    /** @return list<class-string> */
    protected function getPackageProviders(mixed $app): array
    {
        return [PassportServiceProvider::class];
    }

    public function test_unknown_action_returns_failure(): void
    {
        $exit = Artisan::call('teleframe:passport', ['action' => 'explode']);
        $out = Artisan::output();

        self::assertSame(PassportCommand::FAILURE, $exit);
        self::assertStringContainsString('unknown action "explode"', $out);
        self::assertStringContainsString('status|nonce|flush', $out);
    }

    public function test_status_reports_the_inert_unconfigured_module(): void
    {
        $exit = Artisan::call('teleframe:passport', ['action' => 'status']);
        $out = Artisan::output();

        self::assertSame(PassportCommand::SUCCESS, $exit);
        self::assertStringContainsString('disabled (inert — configure teleframe.passport)', $out);
        self::assertStringContainsString('private key path: (not configured)', $out);
        self::assertStringContainsString('tenant account id: (unset → Identity primary-account rule)', $out);
        self::assertStringContainsString('nonce TTL: 900s (memory registry)', $out);
        self::assertStringContainsString('allowed types: personal_details, email, phone', $out);
        self::assertStringContainsString('2FA confirm: off', $out);
        // the six fixed seams resolve — the module is constructible, not broken
        self::assertStringContainsString(PassportSupport::SERVICE_KEY, $out);
        self::assertStringContainsString(PassportLoginService::class, $out);
    }

    public function test_status_reports_the_configured_module(): void
    {
        config()->set('teleframe.passport.enabled', true);
        config()->set('teleframe.passport.account_id', 3);
        config()->set('teleframe.passport.nonce_ttl', 300);
        config()->set('teleframe.passport.require_password_confirmation', true);

        $exit = Artisan::call('teleframe:passport', ['action' => 'status']);
        $out = Artisan::output();

        self::assertSame(PassportCommand::SUCCESS, $exit);
        self::assertStringContainsString('Passport login: ENABLED', $out);
        self::assertStringContainsString('tenant account id: 3', $out);
        self::assertStringContainsString('nonce TTL: 300s', $out);
        self::assertStringContainsString('2FA confirm: required', $out);
    }

    public function test_nonce_probe_issues_and_consumes_once(): void
    {
        $exit = Artisan::call('teleframe:passport', ['action' => 'nonce', '--user' => '7']);
        $out = Artisan::output();

        self::assertSame(PassportCommand::SUCCESS, $exit);
        self::assertStringContainsString('nonce probe ok', $out);
        self::assertStringContainsString('for user 7', $out);
        self::assertStringContainsString('consumed once, replay refused', $out);
    }

    public function test_nonce_probe_without_user_returns_failure(): void
    {
        $exit = Artisan::call('teleframe:passport', ['action' => 'nonce']);
        $out = Artisan::output();

        self::assertSame(PassportCommand::FAILURE, $exit);
        self::assertStringContainsString('nonce needs --user=', $out);
    }

    public function test_nonce_probe_with_zero_user_returns_failure(): void
    {
        $exit = Artisan::call('teleframe:passport', ['action' => 'nonce', '--user' => '0']);
        $out = Artisan::output();

        self::assertSame(PassportCommand::FAILURE, $exit);
        self::assertStringContainsString('nonce needs --user=', $out);
    }

    public function test_flush_returns_success(): void
    {
        $exit = Artisan::call('teleframe:passport', ['action' => 'flush']);
        $out = Artisan::output();

        self::assertSame(PassportCommand::SUCCESS, $exit);
        self::assertStringContainsString('Nonce registry flushed', $out);
    }

    public function test_unconfigured_service_resolves_and_login_stays_loud(): void
    {
        $service = $this->app->make(PassportSupport::SERVICE_KEY);

        self::assertInstanceOf(PassportLoginService::class, $service);

        try {
            $service->login(['update_id' => 1]);
            self::fail('an unconfigured module must refuse loud on login — never silent-drop');
        } catch (PassportLoginException $e) {
            self::assertStringContainsString('passport login not enabled', $e->getMessage());
        }

        // handleUpdate stays silent ONLY for updates that carry no credentials at all.
        self::assertNull($service->handleUpdate(['update_id' => 1, 'message' => ['text' => 'hi']]));
    }

    public function test_config_defaults_match_design_section_7(): void
    {
        $values = new PassportConfig((array) (config('teleframe.passport') ?? []));

        self::assertFalse($values->enabled());
        self::assertSame('', $values->privateKeyPath());
        self::assertNull($values->primaryAccountId());
        self::assertSame(900, $values->nonceTtl());
        self::assertSame('', $values->nonceStore());
        self::assertSame(['personal_details', 'email', 'phone'], $values->allowedTypes());
        self::assertSame('session', $values->userLookup());
        self::assertSame('email', $values->userLookupField());
        self::assertFalse($values->requirePasswordConfirmation());
    }
}
