<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Core\MTProto\Transport;

use MeRezaRezaei\Teleframe\Core\MTProto\Connection\EncryptedConnection;
use MeRezaRezaei\Teleframe\Core\MTProto\SessionData;

/**
 * Wave-C-shape-#2 terminal: the TRUE "connect to our system" path.
 *
 * A patched client's WebSocket/HTTP transport does NOT speak MTProto
 * directly — it speaks frames (WS/HTTP). A managed vault session is NOT
 * a raw dial — it is a vault-bound scope that must be driven into a
 * real encrypted connection. This bridge is the seam that joins those
 * two truths: it pumps an inbound frame stream straight into
 * EncryptedConnection and seats the managed vault session behind it.
 *
 * Multi-account switching is therefore NOT a new mechanism: the scope
 * resolver is the swap point. This bridge resolves the session scope
 * through a callable the RelayCommand/listener already swaps behind the
 * ticket (RelayScopeResolver). Building a bridge never dials; the
 * encrypted socket opens lazily on the first RPC — exactly like
 * EncryptedConnection itself (see its Wave-1 docblock).
 */
final class RelayFrameDialBridge
{
    /**
     * An upstream frame-to-session pump. Receives frames from a patched
     * client's transport and must push them into DialResult::client().
     *
     * @var (callable(EncryptedConnection, mixed): void)|null
     */
    private $framePump = null;

    public function __construct(
        /** The true dial target — what a patched client's transport pumps INTO. */
        private readonly EncryptedConnection $connection,
        private readonly SessionData $vaultSession,
        /**
         * Callsite-injected scope resolver; the multi-account swap point.
         * Deliberately NOT readonly: swapScopeResolver() rewrites it so the
         * same bridge can lease a different managed session.
         */
        private $scopeResolver,
    ) {}

    /**
     * The swap seam behind the ticket. Multi-account switching = swap the
     * resolver the relay sits behind, exactly as the verbatim spells out:
     * "multi-account switching = swap the scope resolver behind the ticket".
     */
    public function swapScopeResolver(mixed $resolver): static
    {
        $this->scopeResolver = $resolver;

        return $this;
    }

    public function surface(): EncryptedConnection
    {
        return $this->connection;
    }

    /**
     * Seat the upstream frame pump: a patched client's WS/HTTP transport
     * hands its inbound frames to this bridge, which pushes them into the
     * dialed connection. Seating never dials — the socket still opens
     * lazily on the first RPC.
     *
     * @param  callable(EncryptedConnection $connection, mixed $frame): void  $pump
     */
    public function withFramePump(callable $pump): static
    {
        $this->framePump = $pump;

        return $this;
    }

    /**
     * Push one inbound frame through the seated pump. A no-op when no pump
     * is seated (the bridge still holds a valid lazily-dialed connection).
     */
    public function pumpFrame(mixed $frame): void
    {
        if ($this->framePump !== null) {
            ($this->framePump)($this->connection, $frame);
        }
    }

    public function lease(): SessionData
    {
        $resolver = $this->scopeResolver;

        if (is_callable($resolver)) {
            $candidate = $resolver();
        } elseif (is_object($resolver)) {
            $candidate = $resolver->session ?? null;
        } else {
            $candidate = null;
        }

        return $candidate instanceof SessionData ? $candidate : $this->vaultSession;
    }
}
