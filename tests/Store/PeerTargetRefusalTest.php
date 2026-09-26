<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Store;

use LogicException;
use MeRezaRezaei\Teleframe\Store\Backup\PeerTarget;
use MeRezaRezaei\Teleframe\Store\TelegramStoreChannel;
use MeRezaRezaei\Teleframe\Tests\Support\FakeStoreApi;
use PHPUnit\Framework\TestCase;

/**
 * A CONFIGURED but unsupported peer target must be REFUSED, not silently
 * redirected.
 *
 * The defect this pins: TelegramStoreChannel::inputPeer() always resolves
 * the bucket's OWN channel, so a host that configured a channel/group
 * target got every upload delivered to the private bucket channel without
 * any signal — a silent wrong-destination bug. Until the upload, index,
 * search, fetch and membership seams are all routed through the target
 * (and the account is proven able to post there), the honest behaviour is
 * to refuse at construction with a message naming the bucket and peer.
 */
final class PeerTargetRefusalTest extends TestCase
{
    public function test_configured_peer_target_is_refused_at_construction(): void
    {
        $api = new FakeStoreApi(scope: 'test');

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('media-pool');

        new TelegramStoreChannel(
            'media-pool',
            $api->apiMap(),
            peerTarget: new PeerTarget(bucket: 'media-pool', peerId: -1001234567890, peerType: 'group'),
        );
    }

    public function test_refusal_names_the_peer_id_and_says_it_is_not_wired(): void
    {
        $api = new FakeStoreApi(scope: 'test');

        try {
            new TelegramStoreChannel(
                'media-pool',
                $api->apiMap(),
                peerTarget: new PeerTarget(bucket: 'media-pool', peerId: -1001234567890, peerType: 'group'),
            );
            $this->fail('a configured peer target must be refused');
        } catch (LogicException $e) {
            $this->assertStringContainsString('-1001234567890', $e->getMessage());
            $this->assertStringContainsString('group', $e->getMessage());
            $this->assertStringNotContainsString('passphrase', strtolower($e->getMessage()));
        }
    }

    public function test_no_target_still_constructs_and_uses_the_bucket_channel(): void
    {
        $api = new FakeStoreApi(scope: 'test');
        $channel = new TelegramStoreChannel('media-pool', $api->apiMap());

        $this->assertSame(100, $channel->channelId());
        $this->assertSame('inputPeerChannel', $channel->inputPeer()['_']);
    }
}
