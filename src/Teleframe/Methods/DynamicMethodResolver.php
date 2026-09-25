<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Methods;

use MeRezaRezaei\Teleframe\Core\MTProto\Connection\EncryptedConnection;
use MeRezaRezaei\Teleframe\Core\MTProto\TL\TLRegistry;

/**
 * Derives MTProto method reachability from the constructors TLRegistry
 * actually parsed, instead of a hand-curated list of names.
 *
 * A curated list is a boundary, not a capability: anything the registry
 * loaded is reachable, whether or not someone remembered to list it. Reach
 * here means exactly one thing — TLRegistry knows this constructor and has
 * its official id. No crc is computed or guessed in this class; the number
 * always comes back out of the registry, so a claim of reachability can be
 * checked against the wire.
 *
 * HONEST LIMIT: the registry indexes constructors and does not separate
 * functions from types, so a TYPE (e.g. `userProfilePhoto`) is reported as
 * reachable too. That is a superset of the callable methods. Narrowing it
 * would need a second .tl parser — the very duplication this class removes.
 *
 * Zero-regex, static, no container, nothing dials: every lookup is a pure
 * function of the already-loaded registry.
 */
final class DynamicMethodResolver
{
    private function __construct() {}

    /**
     * Is this constructor reachable on the wire?
     */
    public static function isReachable(string $method): bool
    {
        // TLRegistry::id() THROWS for an unknown name (it does not return 0),
        // so a throw IS the "not reachable" answer.
        try {
            return TLRegistry::id($method) !== 0;
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Describe a reachable constructor, or null when it is not reachable.
     *
     * @return array{id: string, layer: int, source: string, crc32: int}|null
     */
    public static function describe(string $method): ?array
    {
        try {
            $crc32 = TLRegistry::id($method);
            $source = TLRegistry::signature($method);
        } catch (\Throwable) {
            return null;
        }

        if ($crc32 === 0) {
            return null;
        }

        return [
            'id' => $method,
            'layer' => EncryptedConnection::LAYER,
            'source' => $source,
            'crc32' => $crc32,
        ];
    }
}
