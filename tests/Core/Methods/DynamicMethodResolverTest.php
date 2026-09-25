<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Core\Methods;

use MeRezaRezaei\Teleframe\Core\MTProto\Connection\EncryptedConnection;
use MeRezaRezaei\Teleframe\Core\MTProto\TL\TLRegistry;
use MeRezaRezaei\Teleframe\Methods\DynamicMethodResolver;
use PHPUnit\Framework\TestCase;

/**
 * Task 2: "whatever telegram activity needed using mtproto call both for user
 * and bot" (verbatim 2026-09-24). A curated method list is a boundary, not a
 * capability: a constructor Telegram ships and we do not curate is unreachable.
 * This resolver makes the reachable set DERIVABLE from the loaded schema
 * instead of hand-listed, so the curated list stops being the ceiling.
 *
 * The falsifiability matters more than the convenience: every reachable method
 * must carry the crc32 the registry actually parsed out of the v227 mirror, so a
 * claim of reachability can be checked against the wire instead of trusted.
 */
final class DynamicMethodResolverTest extends TestCase
{
    public function test_a_curated_method_is_reachable(): void
    {
        self::assertTrue(DynamicMethodResolver::isReachable('messages.getHistory'));
    }

    public function test_an_unknown_method_is_not_reachable(): void
    {
        self::assertFalse(DynamicMethodResolver::isReachable('some.methodThatDoesNotExist'));
    }

    public function test_a_reachable_method_describes_itself_with_official_ids(): void
    {
        $described = DynamicMethodResolver::describe('messages.getHistory');

        self::assertNotNull($described);
        self::assertSame('messages.getHistory', $described['id']);
        self::assertNotSame(0, $described['crc32'], 'a reachable method must carry its official crc32');
        self::assertSame(EncryptedConnection::LAYER, $described['layer']);
        self::assertNotSame('', $described['source']);
    }

    public function test_describe_returns_null_for_an_unknown_method(): void
    {
        self::assertNull(DynamicMethodResolver::describe('nope.notAMethod'));
    }

    public function test_the_crc_is_the_registry_own_id_not_a_guess(): void
    {
        // The whole point: the number is DERIVED, never computed here. If these
        // ever diverge, the resolver is lying about the wire.
        $described = DynamicMethodResolver::describe('messages.getDialogs');

        self::assertNotNull($described);
        self::assertSame(TLRegistry::id('messages.getDialogs'), $described['crc32']);
        self::assertSame(0xA0F4CB4F, $described['crc32'], 'the official layer-227 id of messages.getDialogs');
    }

    public function test_reachability_is_derived_not_curated_so_an_uncurated_method_is_reachable(): void
    {
        // The failure mode this class exists to kill: a method the schema
        // knows, that the curated call list never mentioned, must still answer
        // true. If this goes red, a hand-list crept back in as the ceiling.
        $uncurated = [
            'account.getWallPapers',
            'messages.getPeerSettings',
            // phone.getCallLog was here once and is NOT: it does not exist in
            // the layer-227 mirror this wire speaks. Reachability must be
            // derived from the registry, so asserting it proved nothing but the
            // mirror's contents. Replaced with a real uncurated v227 method.
            'account.getNotifySettings',
            'channels.getChannels',
        ];

        foreach ($uncurated as $method) {
            self::assertTrue(
                DynamicMethodResolver::isReachable($method),
                "{$method} is in the loaded schema and must be reachable without being curated",
            );
        }
    }

    public function test_a_constructor_that_is_not_an_rpc_call_still_describes_itself(): void
    {
        // HONEST LIMIT, pinned: the registry indexes constructors, and it does
        // not separate functions from types. So a TYPE is described as
        // reachable too. That is a superset of the callable methods, and the
        // docblock says so; silently narrowing it would need a second .tl
        // parser, which is the duplication this task exists to remove.
        $described = DynamicMethodResolver::describe('userProfilePhoto');

        self::assertNotNull($described);
        self::assertSame(TLRegistry::id('userProfilePhoto'), $described['crc32']);
    }

    public function test_reachability_is_stable_across_repeated_lookups(): void
    {
        $first = DynamicMethodResolver::describe('updates.getState');

        self::assertNotNull($first);
        self::assertSame($first, DynamicMethodResolver::describe('updates.getState'));
        self::assertTrue(DynamicMethodResolver::isReachable('updates.getState'));
    }
}
