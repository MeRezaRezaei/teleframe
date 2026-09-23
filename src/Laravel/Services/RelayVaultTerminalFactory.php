<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Laravel\Services;

use Closure;
use MeRezaRezaei\Teleframe\Control\AccountRelay;
use MeRezaRezaei\Teleframe\Control\RelayContext;
use MeRezaRezaei\Teleframe\Control\RelayMessage;
use MeRezaRezaei\Teleframe\Control\RelayTerminal;
use Psr\Log\LoggerInterface;
use RuntimeException;

/**
 * Builds the VAULT DISPATCH callable that VaultMtprotoAnswerer consumes:
 * `(string $method, array $params): array`. Each dispatch reads the ACTIVE
 * vault account + its monotonic generation (cheap PSR-16 reads through
 * RelayActiveAccount); when the generation differs from the seated one, the
 * cached AccountRelay/RelayTerminal pair is dropped and re-seated on
 * RelayFactory::forAccount(newCtx) — whose scope resolver is lazy, so a
 * re-seat never reads the vault, never builds a client, and never dials.
 * The outbound RelayMessage then runs the AccountRelay filter onion and is
 * dispatched by the RelayTerminal's default executor against the SAME lazy
 * scope RelayFactory::terminalFor()/bridgeFor() serve; the RPC result array
 * comes back.
 *
 * Never touches a session string; relay-telemetry-only logging (PSR-3,
 * silent by default). Plain-PHP constructible: the config reader is an
 * injected callable (production default: Laravel's config() helper, resolved
 * only when rsaPrivateKey() is actually read).
 *
 * W-09 (tenant-scoped ACTIVE): an optional ``$scope`` namespaces the
 * active-context reads to RelayActiveAccount::currentFor() /
 * currentGenerationFor(), so a factory wired for tenant A re-seats only when
 * A's OWN generation changes — a switch in tenant B writes a different PSR-16
 * key and never pivots this terminal. With no scope (the provider's shared
 * singleton) the factory preserves the legacy global behavior exactly.
 */
final class RelayVaultTerminalFactory
{
    /** @var Closure(string, mixed): mixed */
    private readonly Closure $config;

    private ?AccountRelay $relay = null;

    private ?RelayTerminal $terminal = null;

    private ?int $seatedGeneration = null;

    /**
     * @param  callable(string $key, mixed $default): mixed|null  $config  teleframe config reader (default: config())
     * @param  ReadOnlyScope|null  $readOnlyScope  when injected, dispatch() is wrapped in
     *                                             ReadOnlyVaultDispatch so a read-only scope (Laravel-user
     *                                             session) refuses state-changing RPCs; null keeps the raw
     *                                             dispatch with zero overhead (standalone default)
     * @param  string|null  $scope  optional tenant/peer scope narrowing the
     *                              ACTIVE-context reads (W-09); null keeps the
     *                              legacy global behavior
     */
    public function __construct(
        private readonly RelayFactory $factory,
        private readonly RelayActiveAccount $activeAccount,
        private readonly ?LoggerInterface $logger = null,
        ?callable $config = null,
        private readonly ?ReadOnlyScope $readOnlyScope = null,
        private readonly ?string $scope = null,
    ) {
        $this->config = Closure::fromCallable($config ?? static fn (string $key, mixed $default = null): mixed => config($key, $default));
    }

    /**
     * The ACTIVE account context the dispatch seats, narrowed to the
     * factory's tenant/peer scope when one is set (W-09).
     */
    private function currentContext(): ?RelayContext
    {
        return $this->scope === null
            ? $this->activeAccount->current()
            : $this->activeAccount->currentFor($this->scope);
    }

    /**
     * The ACTIVE generate state the dispatch re-seats on, narrowed to the
     * factory's tenant/peer scope when one is set (W-09) — a switch in the
     * GLOBAL or another tenant's scope does not bump it.
     */
    private function currentGenerationScoped(): int
    {
        return $this->scope === null
            ? $this->activeAccount->currentGeneration()
            : $this->activeAccount->currentGenerationFor($this->scope);
    }

    /**
     * The vault dispatch callable: re-seats on account switch (generation
     * change within THIS factory's scope), then runs the outbound
     * RelayMessage through the onion into the RelayTerminal and hands back
     * the decoded result array. When a ReadOnlyScope was injected, the
     * closure is wrapped in ReadOnlyVaultDispatch — a read-only scope
     * (Laravel-user session) is enforced against the READ-ONLY allow-list,
     * while an unmarked scope passes every RPC through unchanged.
     *
     * @return callable(string $method, array<string, mixed> $params): array<string, mixed>
     */
    public function dispatch(): callable
    {
        $inner = function (string $method, array $params): array {
            $ctx = $this->currentContext();
            $generation = $this->currentGenerationScoped();

            if ($ctx === null) {
                throw new RuntimeException('relay vault terminal: no active account — call RelayActiveAccount::switchFor first');
            }

            if ($generation !== $this->seatedGeneration || $this->terminal === null) {
                $this->relay = $this->factory->forAccount($ctx);
                $this->terminal = $this->factory->terminalFor($ctx);
                $this->seatedGeneration = $generation;

                $this->logger?->info(sprintf(
                    'relay vault terminal: seated account id=%d (dc=%d) at generation %d',
                    $ctx->accountId,
                    $ctx->dcId,
                    $generation,
                ));
            }

            if ($this->relay === null) {
                throw new RuntimeException('relay vault terminal: account relay could not be seated');
            }

            $reply = $this->relay->send(
                new RelayMessage(RelayMessage::OUTBOUND, $method, $params),
                $this->terminal,
            );

            if (! $reply->isInbound()) {
                $this->logger?->warning(sprintf(
                    'relay vault terminal: outbound %s did not produce an inbound reply',
                    $method,
                ));
            }

            return $reply->params;
        };

        if ($this->readOnlyScope === null) {
            return $inner;
        }

        return new ReadOnlyVaultDispatch($inner, $this->readOnlyScope);
    }

    /**
     * The generation stored by RelayActiveAccount — consumers poll it
     * (alongside current()) on every dispatch to detect an account switch
     * within THIS factory's tenant/peer scope (W-09: without a scope this is
     * exactly the legacy GLOBAL generation).
     */
    public function currentGeneration(): int
    {
        return $this->currentGenerationScoped();
    }

    /**
     * The relay's RSA private key (PEM) that identifies this terminal's DH
     * handshake to browsers — config teleframe.relay.vault_terminal.rsa_key.
     *
     * @throws RuntimeException when the key is unset or not a non-empty string
     */
    public function rsaPrivateKey(): string
    {
        $key = ($this->config)('teleframe.relay.vault_terminal.rsa_key', '');

        if (! is_string($key) || trim($key) === '') {
            throw new RuntimeException('relay vault terminal: teleframe.relay.vault_terminal.rsa_key is unset');
        }

        return $key;
    }
}
