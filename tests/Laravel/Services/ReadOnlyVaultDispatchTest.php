<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Laravel\Services;

use Closure;
use Illuminate\Http\Request;
use MeRezaRezaei\Teleframe\Handler\InMemoryCache;
use MeRezaRezaei\Teleframe\Laravel\Http\Middleware\ScopeTelegramReadOnly;
use MeRezaRezaei\Teleframe\Laravel\Services\ReadOnlyScope;
use MeRezaRezaei\Teleframe\Laravel\Services\ReadOnlyVaultDispatch;
use MeRezaRezaei\Teleframe\Laravel\Services\RelayActiveAccount;
use MeRezaRezaei\Teleframe\Laravel\Services\RelayFactory;
use MeRezaRezaei\Teleframe\Laravel\Services\RelaySessionResolver;
use MeRezaRezaei\Teleframe\Laravel\Services\RelayVaultTerminalFactory;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Cycle 6 — Laravel-session scoped READ-ONLY client. The embedded tgweb
 * client keeps its default standalone behaviour; when a Laravel-user session
 * is present, the relay vault dispatch is wrapped in ReadOnlyVaultDispatch so
 * every state-changing RPC is refused with an rpc_error (400,
 * READONLY_SCOPE_FORBIDDEN). Plain PHP — the underlying dispatch is a
 * recorder closure, the auth check in the middleware is an injected callable,
 * so nothing touches a guard, a session string or the wire.
 */
final class ReadOnlyVaultDispatchTest extends TestCase
{
    public function test_write_method_is_refused_with_rpc_error_in_read_only_scope(): void
    {
        $calls = [];
        $scope = new ReadOnlyScope;
        $dispatch = new ReadOnlyVaultDispatch($this->recorder($calls), $scope);
        $scope->begin();

        $result = $dispatch('messages.sendMessage', ['peer_id' => 1, 'message' => 'hi']);

        self::assertSame([
            '_' => 'rpc_error',
            'error_code' => 400,
            'error_message' => 'READONLY_SCOPE_FORBIDDEN',
        ], $result);
        self::assertSame([], $calls, 'a refused write never reaches the underlying dispatch');
    }

    public function test_read_method_passes_through_to_the_underlying_dispatch(): void
    {
        $calls = [];
        $scope = new ReadOnlyScope;
        $dispatch = new ReadOnlyVaultDispatch($this->recorder($calls), $scope);
        $scope->begin();

        $result = $dispatch('messages.getDialogs', ['limit' => 10]);

        self::assertSame([['messages.getDialogs', ['limit' => 10]]], $calls);
        self::assertSame(['_' => 'messages.getDialogs', 'ok' => true], $result);
    }

    public function test_read_only_prefix_contract_is_allowed(): void
    {
        $calls = [];
        $scope = new ReadOnlyScope;
        $dispatch = new ReadOnlyVaultDispatch($this->recorder($calls), $scope);
        $scope->begin();

        foreach (['updates.getState', 'channels.getChannels', 'photos.getUserPhotos', 'auth.exportLoginToken', 'contacts.getContacts'] as $method) {
            $result = $dispatch($method, []);
            self::assertSame(['_' => $method, 'ok' => true], $result, $method.' rides the allow-list prefix contract');
        }
    }

    public function test_help_namespace_read_shapes_pass_and_writes_are_refused(): void
    {
        $calls = [];
        $scope = new ReadOnlyScope;
        $dispatch = new ReadOnlyVaultDispatch($this->recorder($calls), $scope);
        $scope->begin();

        $result = $dispatch('help.getConfig', []);
        self::assertSame(['_' => 'help.getConfig', 'ok' => true], $result, 'help.getConfig is a catalog read shape and MUST pass');

        foreach (['help.editUserInfo', 'help.saveAppLog', 'help.setBotUpdatesStatus', 'help.acceptTermsOfService', 'help.hidePromoData', 'help.dismissSuggestion'] as $method) {
            $result = $dispatch($method, []);
            self::assertSame('rpc_error', $result['_'], $method.' is a help WRITE and must be refused');
            self::assertSame('READONLY_SCOPE_FORBIDDEN', $result['error_message']);
        }
        self::assertSame([['help.getConfig', []]], $calls, 'no refused help write reaches the underlying dispatch');
    }

    public function test_messages_search_read_shape_passes_through(): void
    {
        $calls = [];
        $scope = new ReadOnlyScope;
        $dispatch = new ReadOnlyVaultDispatch($this->recorder($calls), $scope);
        $scope->begin();

        $result = $dispatch('messages.search', ['peer' => 1, 'q' => 'hello']);

        self::assertSame([['messages.search', ['peer' => 1, 'q' => 'hello']]], $calls, 'messages.search is the catalog read primitive');
        self::assertSame(['_' => 'messages.search', 'ok' => true], $result);
    }

    public function test_contacts_namespace_never_whitelists_its_writes(): void
    {
        $calls = [];
        $scope = new ReadOnlyScope;
        $dispatch = new ReadOnlyVaultDispatch($this->recorder($calls), $scope);
        $scope->begin();

        foreach (['contacts.addContact', 'contacts.importContacts', 'contacts.block', 'contacts.deleteContacts'] as $method) {
            $result = $dispatch($method, []);
            self::assertSame('rpc_error', $result['_'], $method.' is a contacts WRITE and must be refused');
            self::assertSame('READONLY_SCOPE_FORBIDDEN', $result['error_message']);
        }
        self::assertSame([], $calls, 'no refused write reaches the underlying dispatch');
    }

    public function test_default_scope_unchanged_write_dispatches_through(): void
    {
        $calls = [];
        $scope = new ReadOnlyScope;
        $dispatch = new ReadOnlyVaultDispatch($this->recorder($calls), $scope);

        $result = $dispatch('messages.sendMessage', ['peer_id' => 1, 'message' => 'hi']);

        self::assertSame([['messages.sendMessage', ['peer_id' => 1, 'message' => 'hi']]], $calls, 'an unmarked scope keeps standalone full behaviour');
        self::assertSame(['_' => 'messages.sendMessage', 'ok' => true], $result);
    }

    public function test_scope_frame_is_closed_by_end(): void
    {
        $scope = new ReadOnlyScope;
        $scope->begin();
        self::assertTrue($scope->isReadOnly());

        $scope->end();

        self::assertFalse($scope->isReadOnly());
    }

    public function test_operator_pinned_resolver_forces_read_only_outside_request_frames(): void
    {
        $scope = new ReadOnlyScope(static fn (): bool => true);

        self::assertTrue($scope->isReadOnly(), 'a pinned resolver wins before the request-frame counter');
    }

    public function test_middleware_marks_the_request_read_only_when_a_user_session_is_present(): void
    {
        $scope = new ReadOnlyScope;
        $middleware = new ScopeTelegramReadOnly($scope, static fn (): bool => true);

        $response = $middleware->handle(Request::create('http://localhost/tg'), static fn (Request $request): Response => new Response('ok'));

        self::assertTrue($scope->isReadOnly(), 'a Laravel-user session opens the read-only frame for the request');

        $middleware->terminate(Request::create('http://localhost/tg'), $response);

        self::assertFalse($scope->isReadOnly(), 'the frame closes when the request terminates');
    }

    public function test_middleware_leaves_the_scope_full_without_a_user_session(): void
    {
        $scope = new ReadOnlyScope;
        $middleware = new ScopeTelegramReadOnly($scope, static fn (): bool => false);

        $middleware->handle(Request::create('http://localhost/tg'), static fn (Request $request): Response => new Response('ok'));

        self::assertFalse($scope->isReadOnly(), 'no user session → standalone full behaviour, no frame opened');
    }

    public function test_relay_vault_terminal_factory_wraps_dispatch_only_when_a_scope_is_injected(): void
    {
        $factory = new RelayFactory(new RelaySessionResolver(
            vaultLoader: static fn (string $ref, int $dc): ?string => null,
        ));
        $active = new RelayActiveAccount(new InMemoryCache, $factory);

        $raw = (new RelayVaultTerminalFactory($factory, $active))->dispatch();
        self::assertInstanceOf(Closure::class, $raw, 'no scope injected → raw dispatch, standalone unchanged');

        $wrapped = (new RelayVaultTerminalFactory($factory, $active, readOnlyScope: new ReadOnlyScope))->dispatch();
        self::assertInstanceOf(ReadOnlyVaultDispatch::class, $wrapped, 'scope injected → dispatch is the read-only enforcement seam');
    }

    /**
     * @param  list<array{0: string, 1: array<string, mixed>}>  $calls
     * @return callable(string, array<string, mixed>): array<string, mixed>
     */
    private function recorder(array &$calls): callable
    {
        return static function (string $method, array $params) use (&$calls): array {
            $calls[] = [$method, $params];

            return ['_' => $method, 'ok' => true];
        };
    }
}
