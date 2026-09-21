<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Laravel\Services;

use MeRezaRezaei\Teleframe\Control\AccountRelay;
use MeRezaRezaei\Teleframe\Control\RelayContext;
use MeRezaRezaei\Teleframe\Control\RelayPipeline;
use MeRezaRezaei\Teleframe\Control\RelayTerminal;

/**
 * Builds the control-layer seam for one vault account behind the "sit in
 * the middle" terminal: forAccount() yields the AccountRelay, the filter
 * onion that guards the conversation; terminalFor() yields the transport
 * RelayTerminal that dispatches OUTBOUND calls against the same live
 * scope. In both cases the context is fixed at build time while the scope
 * is a lazy closure over the RelaySessionResolver — so constructing a
 * relay never reads the vault, never builds a client, and never dials.
 * Filters are pushed afterwards via AccountRelay::push().
 */
final class RelayFactory
{
    public function __construct(
        private readonly RelaySessionResolver $resolver,
    ) {}

    public function forAccount(RelayContext $ctx): AccountRelay
    {
        return new AccountRelay(
            $ctx,
            fn (): RelayScope => $this->resolver->forAccount($ctx),
            new RelayPipeline,
        );
    }

    /**
     * The transport terminal for the same account the AccountRelay seam
     * serves: OUTBOUND RelayMessages are dispatched via RelayTerminal's
     * default executor against exactly the scope resolver forAccount()
     * uses, and the RPC reply comes back as the produced INBOUND message.
     * Fully lazy — binding the terminal resolves nothing until the first
     * outbound dispatch (RelayTerminal::__invoke()).
     */
    public function terminalFor(RelayContext $ctx): RelayTerminal
    {
        $relay = $this->forAccount($ctx);

        return new RelayTerminal(
            static fn (): mixed => $relay->scope(),
        );
    }
}
