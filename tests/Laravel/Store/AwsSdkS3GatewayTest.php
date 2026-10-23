<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Laravel\Store;

use Aws\Command;
use Aws\Exception\AwsException;
use Aws\MockHandler;
use Aws\Result;
use Aws\S3\S3Client;
use GuzzleHttp\Psr7\Response;
use MeRezaRezaei\Teleframe\Laravel\Store\AwsSdkS3Gateway;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * Direct unit tests for the real S3 driver AwsSdkS3Gateway (TStore hot
 * cache). The gateway lazy-news its own S3Client on first use and never
 * in the constructor, so tests pre-bind an already-built client through
 * the withClient() test seam. The bound client is a REAL Aws\S3\S3Client
 * driven by the SDK's own MockHandler queue — real command plumbing,
 * zero network. Covers the put/get/delete roundtrip, the
 * swallowed-Throwable->false read contract (why a down gateway reads as
 * a cold cache and the API falls through to Telegram), the write
 * propagation contract, and list() page flattening. The missing-SDK
 * branch (class_exists gate inside client()) is env-blocked here:
 * aws/aws-sdk-php ships as a loaded dev dependency, so that gate can
 * never be false in the test environment.
 */
final class AwsSdkS3GatewayTest extends TestCase
{
    private function gateway(S3Client $client): AwsSdkS3Gateway
    {
        return (new AwsSdkS3Gateway([
            'endpoint' => 'http://127.0.0.1:9000',
            'region' => 'us-east-1',
            'key' => 'test-key',
            'secret' => 'test-secret',
            'bucket' => 'tf-test',
            'use_path_style' => true,
        ]))->withClient($client);
    }

    private function client(MockHandler $handler, int $retries = 3): S3Client
    {
        return new S3Client([
            'version' => 'latest',
            'region' => 'us-east-1',
            'endpoint' => 'http://127.0.0.1:9000',
            'use_path_style_endpoint' => true,
            'credentials' => [
                'key' => 'test-key',
                'secret' => 'test-secret',
            ],
            'retries' => $retries,
            'handler' => $handler,
        ]);
    }

    public function test_put_and_get_roundtrip(): void
    {
        $mock = new MockHandler([
            new Result([]),
            new Result(['Body' => 'hello bytes']),
        ]);
        $gateway = $this->gateway($this->client($mock));

        $gateway->put('sha/chunk-0', 'hello bytes');

        $this->assertSame('hello bytes', $gateway->get('sha/chunk-0'));
    }

    public function test_get_missing_object_returns_false(): void
    {
        $mock = new MockHandler([new Result([])]);
        $gateway = $this->gateway($this->client($mock));

        $this->assertFalse($gateway->get('sha/missing'));
    }

    public function test_get_swallows_throwable_and_returns_false(): void
    {
        $mock = new MockHandler([]);
        $mock->appendException(new RuntimeException('s3 down'));
        $gateway = $this->gateway($this->client($mock));

        $this->assertFalse($gateway->get('sha/chunk-0'));
    }

    public function test_put_propagates_client_failure(): void
    {
        $mock = new MockHandler([]);
        $mock->appendException(new RuntimeException('s3 down'));
        $gateway = $this->gateway($this->client($mock));

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('s3 down');

        $gateway->put('sha/chunk-0', 'bytes');
    }

    public function test_delete_roundtrip(): void
    {
        $mock = new MockHandler([new Result([])]);
        $gateway = $this->gateway($this->client($mock));

        $gateway->delete('sha/chunk-0');

        $this->assertSame('DeleteObject', $mock->getLastCommand()->getName());
    }

    public function test_delete_propagates_client_failure(): void
    {
        $mock = new MockHandler([]);
        $mock->appendException(new RuntimeException('s3 down'));
        $gateway = $this->gateway($this->client($mock));

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('s3 down');

        $gateway->delete('sha/chunk-0');
    }

    public function test_list_flattens_objects_across_pages(): void
    {
        $mock = new MockHandler([
            new Result(['Contents' => [
                ['Key' => 'sha/one', 'Size' => 3],
                ['Key' => 'sha/two', 'Size' => 0],
            ], 'NextContinuationToken' => 'tok2']),
            new Result(['Contents' => [], 'NextContinuationToken' => 'tok3']),
            new Result(['Contents' => [['Key' => 'sha/three', 'Size' => 5]]]),
        ]);
        $gateway = $this->gateway($this->client($mock));

        $this->assertSame([
            ['key' => 'sha/one', 'size' => 3],
            ['key' => 'sha/two', 'size' => 0],
            ['key' => 'sha/three', 'size' => 5],
        ], $gateway->list());
    }

    public function test_list_empty_bucket_returns_empty(): void
    {
        $mock = new MockHandler([new Result([])]);
        $gateway = $this->gateway($this->client($mock));

        $this->assertSame([], $gateway->list());
    }

    /**
     * The scope must reach S3 as `Prefix=`, not be applied to the rows here.
     * A paginated bucket walk is the single most expensive call in this seam
     * (55.6 ms measured at 50 000 objects), so a local filter after the fact
     * is a performance bug wearing a correct answer.
     */
    public function test_list_sends_the_prefix_down_to_the_store(): void
    {
        $mock = new MockHandler([
            new Result(['Contents' => [['Key' => 'set-a/chunks/x', 'Size' => 4]]]),
        ]);
        $gateway = $this->gateway($this->client($mock));

        $this->assertSame(
            [['key' => 'set-a/chunks/x', 'size' => 4]],
            $gateway->list('set-a/chunks/'),
        );

        $command = $mock->getLastCommand();
        $this->assertSame('ListObjectsV2', $command->getName());
        $this->assertSame('set-a/chunks/', $command['Prefix']);
    }

    public function test_list_without_a_prefix_asks_for_the_whole_bucket(): void
    {
        $mock = new MockHandler([new Result([])]);
        $gateway = $this->gateway($this->client($mock));

        $gateway->list();

        $command = $mock->getLastCommand();
        $this->assertFalse(
            $command->hasParam('Prefix'),
            'an empty scope must not become Prefix="" by accident; null is the explicit whole-bucket walk',
        );
    }

    public function test_put_if_absent_sends_the_conditional_header_and_reports_a_win(): void
    {
        $mock = new MockHandler([new Result([])]);
        $gateway = $this->gateway($this->client($mock));

        $this->assertTrue($gateway->putIfAbsent('sha/chunk-0', 'bytes'));
        $this->assertSame('PutObject', $mock->getLastCommand()->getName());
        $this->assertSame('*', $mock->getLastCommand()['IfNoneMatch']);
    }

    /**
     * The one answer that means "someone else owns this key". S3 says it with
     * 412 PreconditionFailed, and mapping it to `false` is what lets the
     * manifest claim yield a slot instead of overwriting the winner.
     */
    public function test_put_if_absent_maps_precondition_failed_to_false(): void
    {
        $mock = new MockHandler([]);
        $mock->appendException(new AwsException(
            'Precondition failed',
            new Command('PutObject'),
            ['response' => new Response(412), 'code' => 'PreconditionFailed'],
        ));
        $gateway = $this->gateway($this->client($mock));

        $this->assertFalse($gateway->putIfAbsent('sha/chunk-0', 'bytes'));
    }

    /**
     * And the contract's other half: a store that is DOWN is not a store that
     * is OCCUPIED. Swallowing this into `false` would make every caller walk
     * away from a write that never happened, which is the fail-open shape
     * this gateway already refuses for `put()`.
     */
    public function test_put_if_absent_propagates_a_failure_that_is_not_a_taken_slot(): void
    {
        $mock = new MockHandler([]);
        $mock->appendException(new AwsException(
            'Internal error',
            new Command('PutObject'),
            ['response' => new Response(500), 'code' => 'InternalError'],
        ));
        // Retries are OFF for this one: a 5xx is retryable, and the SDK would
        // consume the queued failure and then blame an empty mock queue. The
        // first failure is the one under test.
        $gateway = $this->gateway($this->client($mock, 0));

        $this->expectException(AwsException::class);
        $this->expectExceptionMessage('Internal error');

        $gateway->putIfAbsent('sha/chunk-0', 'bytes');
    }

    public function test_with_client_returns_same_instance(): void
    {
        $gateway = $this->gateway($this->client(new MockHandler));

        $this->assertSame($gateway, $gateway->withClient($this->client(new MockHandler)));
    }
}
