<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Laravel\Services;

use MeRezaRezaei\Teleframe\Control\AccountRelay;
use MeRezaRezaei\Teleframe\Control\RelayContext;
use MeRezaRezaei\Teleframe\Control\RelayPipeline;

/**
 * Builds an AccountRelay for one vault account behind the control-layer
 * seam: the context is fixed at build time, while the scope is a lazy
 * closure over the RelaySessionResolver — so constructing a relay never
 * reads the vault, never builds a client, and never dials. Filters are
 * pushed by callers afterwards via AccountRelay::push().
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
}
