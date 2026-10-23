<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Laravel\Store;

use MeRezaRezaei\Teleframe\Laravel\Store\S3GatewayContract;
use RuntimeException;

/**
 * In-memory S3GatewayContract double for the MinIO hot-cache tests:
 * flat key => bytes map with a failure-injection flag that makes every
 * operation throw, standing in for a sealed/down MinIO (this host runs
 * KES/Vault sealed, so the down path is the one that must stay green).
 */
final class FakeS3Gateway implements S3GatewayContract
{
    /** @var array<string, string> */
    private array $objects = [];

    private bool $failing = false;

    /** @var list<string|null> */
    private array $listPrefixes = [];

    public function get(string $key): string|false
    {
        $this->guard();

        return $this->objects[$key] ?? false;
    }

    public function put(string $key, string $bytes): void
    {
        $this->guard();
        $this->objects[$key] = $bytes;
    }

    public function putIfAbsent(string $key, string $bytes): bool
    {
        $this->guard();

        if (array_key_exists($key, $this->objects)) {
            return false;
        }

        $this->objects[$key] = $bytes;

        return true;
    }

    public function delete(string $key): void
    {
        $this->guard();
        unset($this->objects[$key]);
    }

    public function list(?string $prefix = null): array
    {
        $this->guard();
        $this->listPrefixes[] = $prefix;

        $found = [];
        foreach ($this->objects as $key => $bytes) {
            if ($prefix !== null && $prefix !== '' && ! str_starts_with($key, $prefix)) {
                continue;
            }
            $found[] = ['key' => $key, 'size' => strlen($bytes)];
        }

        return $found;
    }

    /**
     * Tests-only introspection: every prefix `list()` was called with, in
     * order. `null` means an unscoped walk. This is how a test proves a call
     * site pushed its namespace DOWN to the store instead of filtering after
     * the fact — a distinction the returned rows cannot show, because both
     * shapes return the same answer.
     *
     * @return list<string|null>
     */
    public function listPrefixes(): array
    {
        $this->guard();

        return $this->listPrefixes;
    }

    public function failing(bool $failing): void
    {
        $this->failing = $failing;
    }

    /**
     * Tests-only introspection: raw key => bytes map (sidecars included).
     *
     * @return array<string, string>
     */
    public function listAsMap(): array
    {
        $this->guard();

        return $this->objects;
    }

    private function guard(): void
    {
        if ($this->failing) {
            throw new RuntimeException('fake s3 gateway: injected failure');
        }
    }
}
