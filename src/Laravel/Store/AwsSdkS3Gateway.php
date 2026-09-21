<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Laravel\Store;

use Aws\S3\S3Client;
use RuntimeException;

/**
 * aws/aws-sdk-php backed S3GatewayContract. The SDK ships as a dev
 * dependency, so the client is lazy-initialized on first real use —
 * never in the constructor — and a missing SDK blows up only when the
 * gateway is actually exercised, keeping plain-PHP bootstrap cheap.
 * Always path-style endpoints (MinIO on 127.0.0.1 ignores virtual
 * hosts).
 */
final class AwsSdkS3Gateway implements S3GatewayContract
{
    private ?S3Client $client = null;

    /**
     * @param  array{endpoint: string, region: string, key: string, secret: string, bucket: string, use_path_style: bool}  $config
     */
    public function __construct(private readonly array $config) {}

    public function get(string $key): string|false
    {
        try {
            $result = $this->client()->getObject([
                'Bucket' => $this->config['bucket'],
                'Key' => $key,
            ]);
            $body = $result['Body'] ?? null;
            $bytes = $body === null ? null : (string) $body;

            return $bytes === null ? false : $bytes;
        } catch (\Throwable) {
            return false;
        }
    }

    public function put(string $key, string $bytes): void
    {
        $this->client()->putObject([
            'Bucket' => $this->config['bucket'],
            'Key' => $key,
            'Body' => $bytes,
        ]);
    }

    public function delete(string $key): void
    {
        $this->client()->deleteObject([
            'Bucket' => $this->config['bucket'],
            'Key' => $key,
        ]);
    }

    public function list(): array
    {
        $found = [];
        $paginator = $this->client()->getPaginator('ListObjectsV2', [
            'Bucket' => $this->config['bucket'],
        ]);

        foreach ($paginator as $page) {
            $contents = $page->get('Contents') ?? [];
            foreach ($contents as $object) {
                $found[] = ['key' => (string) $object['Key'], 'size' => (int) ($object['Size'] ?? 0)];
            }
        }

        return $found;
    }

    private function client(): S3Client
    {
        if (! class_exists(S3Client::class)) {
            throw new RuntimeException('aws/aws-sdk-php not installed');
        }

        if ($this->client === null) {
            $this->client = new S3Client([
                'version' => 'latest',
                'region' => $this->config['region'],
                'endpoint' => $this->config['endpoint'],
                'use_path_style_endpoint' => $this->config['use_path_style'],
                'credentials' => [
                    'key' => $this->config['key'],
                    'secret' => $this->config['secret'],
                ],
            ]);
        }

        return $this->client;
    }
}
