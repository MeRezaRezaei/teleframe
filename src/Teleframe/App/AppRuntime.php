<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\App;

use InvalidArgumentException;
use MeRezaRezaei\Teleframe\Core\Schema\MethodRegistry;
use MeRezaRezaei\Teleframe\Store\Schedules\SchedulePublisher;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * AppRuntime (design §2/§9) — THE orchestrator of the app framework: the
 * program surface a developer composes to register declarative apps
 * (registry + pipeline registration through AppResponder), install their
 * scheduled calls onto the EXISTING SchedulePublisher seam, and run one
 * scheduled call through the per-mode transport at call time. Every seam
 * is constructor-injected and plain-PHP constructible — no container, no
 * facade calls inside (standalone-smoke-green, compose-not-own).
 *
 * Composed chain (design §1/§5):
 *   register()  → AppRegistry::define + AppResponder::install
 *                 (SHIPPED HandlerRegistry, tag 'app:{name}', untouched pipeline)
 *   installCalls() → AppCallSpec::installSpec per registered app
 *                    → SchedulePublisher::install()  (null default → 'skipped')
 *   runCall()   → registry resolve → mode-check (§5/§6 Q4: a call whose
 *                 catalog API mismatches the app's own mode refuses LOUD)
 *                 → AppTransportResolver (mode → scope at call time)
 *                 → transport->call(method, params)  [the catalog surface]
 *                 → PSR-3 error log + ALWAYS rethrow (schedule host owns retry)
 *
 * Failure posture (spec §7): every runCall failure is logged through the
 * PSR-3 logger at `error` and rethrown unchanged — logging never
 * swallows; refuse-loud for unknown apps/calls, mode mismatches and
 * unavailable transports (AppException), never silent-drop.
 *
 * Zero regex.
 */
final class AppRuntime
{
    private readonly AppTransportResolver $transports;

    private readonly AppResponder $responder;

    public function __construct(
        private readonly AppRegistry $registry,
        private readonly SchedulePublisher $schedules,
        ?callable $transport = null,
        private readonly ?LoggerInterface $logger = null,
        private readonly ?\Closure $now = null,
    ) {
        $this->transports = new AppTransportResolver($transport);

        $this->responder = new AppResponder;
    }

    /**
     * Register one declarative app: define it in the registry AND install
     * its triggers onto the shared handler pipeline (AppResponder, tag
     * 'app:{name}'). Returns the app name for chaining/listing.
     */
    public function register(AppDefinition $app): string
    {
        $this->registry->define($app);

        $this->responder->install($app);

        return $app->name;
    }

    /**
     * Install every registered app's scheduled calls onto the scheduled
     * seam: AppCallSpec::installSpec per app → SchedulePublisher::install()
     * → per-schedule status (the NullSchedulePublisher default answers
     * 'skipped (null schedule driver)' — mirrors how BackupScheduleSpec/
     * NotifyCommand install).
     *
     * @return array<string, string> schedule id ⇒ install status
     */
    public function installCalls(): array
    {
        $payload = [];

        foreach ($this->registeredApps() as $app) {
            $payload += (new AppCallSpec)->installSpec($app);
        }

        return $this->schedules->install($payload);
    }

    /**
     * Run ONE scheduled call now (the offline probe / schedule-host
     * fire path): resolve the app, refuse calls whose catalog method
     * mismatches the app's own mode (design §5/§6 Q4), resolve the
     * per-mode transport and invoke the catalog method through the
     * transport's call(string, array) surface. Failures log at `error`
     * and ALWAYS rethrow — the schedule host owns retry.
     *
     * @return mixed the catalog method's result (array for the shipped scopes)
     *
     * @throws AppException unknown app/call, unconfigured or failing
     *                      transport, or a mode-mismatched call
     * @throws Throwable the underlying catalog failure, rethrown unchanged
     */
    public function runCall(string $app, string $call): mixed
    {
        $definition = $this->registry->resolve($app);
        $appCall = $this->callOf($definition, $call);

        $this->assertCatalogModeMatches($definition, $appCall);

        $transport = $this->transports->resolveFor($definition);
        if (! is_object($transport) || ! method_exists($transport, 'call')) {
            throw new AppException(
                "app '{$app}' call '{$call}': resolved transport has no call(string, array) catalog surface"
                .' — expected a UserAccountScope/BotClient-shaped scope.',
            );
        }

        /** @var callable(string, array<string, mixed>): mixed $invoke */
        $invoke = [$transport, 'call'];

        try {
            return $invoke($appCall->method, $appCall->params);
        } catch (Throwable $e) {
            $this->logger?->error('telegram.app.run-call.failed', [
                'app' => $app,
                'call' => $call,
                'method' => $appCall->method,
                'mode' => $definition->mode->value,
                'exception' => $e,
                'at' => $this->now(),
            ]);

            throw $e;
        }
    }

    /** The registry seam (shared with the provider/facade). */
    public function registry(): AppRegistry
    {
        return $this->registry;
    }

    /** The app→pipeline registration bridge (SHIPPED HandlerRegistry). */
    public function responder(): AppResponder
    {
        return $this->responder;
    }

    /** The SchedulePublisher seam the app-call schedules land on. */
    public function schedules(): SchedulePublisher
    {
        return $this->schedules;
    }

    /**
     * Registered rows for listing (Facade/AppCommand list): app name ⇒
     * {name, mode, trigger count, call count}.
     *
     * @return array<string, array{name: string, mode: string, triggers: int, calls: int}>
     */
    public function apps(): array
    {
        $rows = [];

        foreach ($this->registeredApps() as $app) {
            $rows[$app->name] = [
                'name' => $app->name,
                'mode' => $app->mode->value,
                'triggers' => count($app->triggers()),
                'calls' => count($app->calls()),
            ];
        }

        return $rows;
    }

    /**
     * @return list<AppDefinition> the registry rows, definition-typed
     *                             (robust against list or name-keyed shapes)
     */
    private function registeredApps(): array
    {
        $apps = [];

        foreach ($this->registry->all() as $app) {
            $apps[] = $app;
        }

        return $apps;
    }

    /** One call by id within an app; unknown → loud AppException. */
    private function callOf(AppDefinition $app, string $call): AppCall
    {
        foreach ($app->calls() as $appCall) {
            if ($appCall->name === $call) {
                return $appCall;
            }
        }

        throw new AppException("app '{$app->name}' has no scheduled call '{$call}'.");
    }

    /**
     * The §5/§6 Q4 gate: a call's catalog method must belong to the API
     * the app's own mode transports (bot ↔ bot-http BotClient, user ↔
     * mtproto UserAccountScope — the design §6 slice matrix). Unknown
     * methods and mode-mismatched calls refuse LOUD, never silent-drop;
     * per-call transport override is wave 3.
     */
    private function assertCatalogModeMatches(AppDefinition $app, AppCall $call): void
    {
        try {
            $api = MethodRegistry::apiOf($call->method);
        } catch (InvalidArgumentException $e) {
            throw new AppException(
                "app '{$app->name}' call '{$call->name}': unknown catalog method [{$call->method}].",
                $e,
            );
        }

        $expected = $app->mode === AppMode::Bot ? 'bot-http' : 'mtproto';
        if ($api !== $expected) {
            throw new AppException(
                "app '{$app->name}' call '{$call->name}' method [{$call->method}] is a {$api} catalog method"
                .", not usable by a {$app->mode->value}-mode app (design §5/§6 Q4: mode-mismatched calls refuse loud).",
            );
        }
    }

    /** The injected clock, default time() — the §9 test seam. */
    private function now(): int
    {
        return ($this->now ?? static fn (): int => time())();
    }
}
