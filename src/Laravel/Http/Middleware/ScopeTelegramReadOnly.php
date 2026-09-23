<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Laravel\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use MeRezaRezaei\Teleframe\Laravel\Services\ReadOnlyScope;
use Symfony\Component\HttpFoundation\Response;

/**
 * Host-boundary binding of the embedded tgweb client to the Laravel user
 * session: when a Laravel user session is present (Auth::check() against the
 * guard resolved through the service provider — never a concrete user model)
 * mark the current request scope read-only (ReadOnlyScope::begin()); without
 * a user session the scope is left untouched, so the standalone client keeps
 * its default full behaviour. The flag frame is closed in terminate() when
 * the request finishes.
 *
 * Attach to the /tg page route and the relay switch/presence control routes:
 *
 *     Route::telegramWeb()->middleware(['web', 'auth', 'tg.readonly']);
 *
 * (the dashboard switch/presence routes carry it automatically, see
 * DashboardRoutes). The auth check is an injected callable so hosts/tests can
 * drive it without a real login guard; the default resolves Laravel's
 * Auth::check().
 */
final class ScopeTelegramReadOnly
{
    /** @var (Closure(): bool)|null */
    private readonly ?Closure $authResolver;

    public function __construct(
        private readonly ReadOnlyScope $scope,
        ?callable $authResolver = null,
    ) {
        $this->authResolver = $authResolver === null ? null : $authResolver(...);
    }

    public function handle(Request $request, Closure $next): Response
    {
        if ($this->hasUserSession()) {
            $this->scope->begin();
        }

        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        $this->scope->end();
    }

    private function hasUserSession(): bool
    {
        return $this->authResolver !== null
            ? (bool) ($this->authResolver)()
            : Auth::check();
    }
}
