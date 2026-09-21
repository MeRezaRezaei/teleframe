<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Laravel\Services;

use MeRezaRezaei\Teleframe\Control\AccountRelay;
use MeRezaRezaei\Teleframe\Control\RelayContext;
use MeRezaRezaei\Teleframe\Control\RelayFilter;
use MeRezaRezaei\Teleframe\Control\RelayMessage;
use MeRezaRezaei\Teleframe\Laravel\Services\RelayFactory;
use MeRezaRezaei\Teleframe\Laravel\Services\RelayScope;
use MeRezaRezaei\Teleframe\Laravel\Services\RelaySessionResolver;
use PHPUnit\Framework\TestCase;
use stdClass;

/**
 * RelayFactory: the AccountRelay seam builder. Building a relay must stay
 * lazy (no scope resolution until AccountRelay::scope()), expose the exact
 * RelayContext it was built with, and run pushed filters through the
 * pipeline so messages reach the (default) terminal unchanged.
 */
final class RelayFactoryTest extends TestCase
{
    public function test_for_account_returns_relay_with_matching_context(): void
    {
        $resolver = new RelaySessionResolver(
            vaultLoader: static fn (string $ref, int $dc): ?string => 'ctx-session',
            clientFactory: static fn (string $session, int $dc): object => new stdClass,
        );
        $factory = new RelayFactory($resolver);
        $ctx = new RelayContext(accountId: 11, dcId: 2, label: 'eve', liveEndpoint: 'wss://example.test');

        $relay = $factory->forAccount($ctx);

        self::assertInstanceOf(AccountRelay::class, $relay);
        self::assertSame($ctx, $relay->context(), 'the relay must expose the exact context it was built with');
    }

    public function test_scope_resolves_lazily_through_resolver(): void
    {
        $resolved = 0;
        $resolver = new RelaySessionResolver(
            vaultLoader: static fn (string $ref, int $dc): ?string => 'lazy-session',
            clientFactory: function (string $session, int $dc) use (&$resolved): object {
                $resolved++;

                return new stdClass;
            },
        );
        $factory = new RelayFactory($resolver);
        $relay = $factory->forAccount(new RelayContext(accountId: 3, dcId: 4, label: 'frank'));

        self::assertSame(0, $resolved, 'building the relay must not touch the resolver');
        $scope = $relay->scope();

        self::assertSame(1, $resolved, 'scope() resolves lazily on first call');
        self::assertInstanceOf(RelayScope::class, $scope);
        self::assertSame(4, $scope->dcId);
    }

    public function test_send_runs_filters_and_passes_message_to_terminal(): void
    {
        $resolver = new RelaySessionResolver(
            vaultLoader: static fn (string $ref, int $dc): ?string => 'filter-session',
            clientFactory: static fn (string $session, int $dc): object => new stdClass,
        );
        $factory = new RelayFactory($resolver);
        $relay = $factory->forAccount(new RelayContext(accountId: 3, dcId: 4, label: 'frank'));

        $seen = new RecordingFilter;
        $relay->push($seen);

        self::assertSame([$seen], $relay->filters(), 'pushed filters are exposed by the relay');

        $message = new RelayMessage(RelayMessage::OUTBOUND, 'messages.getDialogs', ['limit' => 10]);
        $result = $relay->send($message);

        self::assertSame($message, $result, 'the default terminal passes the message through unchanged');
        self::assertSame(['messages.getDialogs'], $seen->recorded(), 'every pushed filter sees the in-flight message');
    }

    public function test_terminal_for_account_stays_lazy_until_first_outbound(): void
    {
        $resolved = 0;
        $factory = new RelayFactory(new RelaySessionResolver(
            vaultLoader: static fn (string $ref, int $dc): ?string => 'terminal-session',
            clientFactory: function (string $session, int $dc) use (&$resolved): object {
                $resolved++;

                return new TerminalStubClient;
            },
        ));

        $terminal = $factory->terminalFor(new RelayContext(accountId: 7, dcId: 4, label: 'grace'));

        self::assertFalse($terminal->resolved(), 'terminalFor() must not resolve the scope');
        self::assertSame(0, $resolved, 'building the terminal must never touch the resolver');

        $terminal(new RelayMessage(RelayMessage::OUTBOUND, 'messages.getDialogs', []));

        self::assertSame(1, $resolved, 'the scope resolves lazily exactly once, on the first outbound');
        self::assertTrue($terminal->resolved());
    }

    public function test_terminal_for_account_dispatches_outbound_against_the_same_relay_scope(): void
    {
        $client = new TerminalStubClient;
        $factory = new RelayFactory(new RelaySessionResolver(
            vaultLoader: static fn (string $ref, int $dc): ?string => 'terminal-session',
            clientFactory: static fn (string $session, int $dc): object => $client,
        ));

        $terminal = $factory->terminalFor(new RelayContext(accountId: 7, dcId: 4, label: 'grace'));

        $reply = $terminal(new RelayMessage(RelayMessage::OUTBOUND, 'messages.sendMessage', ['peer' => 1]));

        self::assertSame([['messages.sendMessage', ['peer' => 1]]], $client->calls, 'the terminal dispatches through the bound scope client');
        self::assertSame(RelayMessage::INBOUND, $reply->direction, 'the RPC reply flows back inbound');
        self::assertSame(['_' => 'messages.sendMessage', 'ok' => true], $reply->params);
    }

    public function test_terminal_for_account_passes_inbound_without_resolving_or_dialing(): void
    {
        $resolved = 0;
        $factory = new RelayFactory(new RelaySessionResolver(
            vaultLoader: static fn (string $ref, int $dc): ?string => 'inbound-session',
            clientFactory: function (string $session, int $dc) use (&$resolved): object {
                $resolved++;

                return new TerminalStubClient;
            },
        ));

        $terminal = $factory->terminalFor(new RelayContext(accountId: 7, dcId: 4, label: 'grace'));

        $message = new RelayMessage(RelayMessage::INBOUND, 'update', ['_' => 'updateNewMessage']);

        self::assertSame($message, $terminal($message), 'inbound belongs to the update stream leg, not the terminal');
        self::assertSame(0, $resolved, 'inbound must never dial the bound client');
        self::assertFalse($terminal->resolved());
    }
}

/**
 * RelayFilter spy: records each seen method and hands the message onward,
 * so a send() chain with zero real work can prove filter ordering and
 * terminal passthrough.
 */
final class RecordingFilter implements RelayFilter
{
    /** @var list<string> */
    private array $seen = [];

    public function handle(RelayMessage $message, callable $next): RelayMessage
    {
        $this->seen[] = $message->method;

        return $next($message);
    }

    public function recorded(): array
    {
        return $this->seen;
    }
}

/**
 * Fake relayed user-client: records every call() the RelayTerminal's
 * default executor makes and answers with a canned RPC result, so the
 * factory-bound terminal can be proven end-to-end without a network or
 * any session string.
 */
final class TerminalStubClient
{
    /** @var list<array{0: string, 1: array<string, mixed>}> */
    public array $calls = [];

    /** @param array<string, mixed> $params */
    public function call(string $method, array $params = []): array
    {
        $this->calls[] = [$method, $params];

        return ['_' => $method, 'ok' => true];
    }
}
