<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Laravel\Store;

/**
 * S3 object gateway for the TStore hot cache (verbatim S6): the seam
 * between the hot-cache tier and object storage. Deliberately NOT a
 * Laravel Storage disk — a thin direct-S3 surface so MinIO speaks
 * path-style on 127.0.0.1 without the framework filesystem stack.
 *
 * Keys are flat "bucket/objectSha/chunkN"; the gateway is pointed at a
 * single configured bucket, so the leading "bucket/" segment is the
 * store-bucket namespace inside it. Reads return false on miss/error —
 * a down gateway reads as a cold cache and the API falls through to
 * Telegram.
 *
 * EVERY METHOD HERE IS IMPURE, and says so. This is a REMOTE store: two
 * calls with the same arguments can legitimately return different answers
 * because another host wrote in between. A static analyser that remembers a
 * `get()` miss from one step of an algorithm and reuses it at a later step
 * will declare a live race impossible — which is exactly the shape of the
 * manifest-slot bug the conditional put exists to close, so the annotation is
 * load-bearing rather than decorative.
 */
interface S3GatewayContract
{
    /** @phpstan-impure reads live remote state — a prior miss must not be remembered
     *  @return string|false object bytes, false on miss or error */
    public function get(string $key): string|false;

    /** @phpstan-impure writes remote state */
    public function put(string $key, string $bytes): void;

    /**
     * CONDITIONAL PUT — the only write in this seam that can CLAIM a name
     * rather than overwrite one.
     *
     * `put()` is unconditional, so a read-then-write claim (list, choose the
     * next slot, write) has a window in which two writers choose the same
     * slot and the second silently replaces the first. Reading back what we
     * wrote detects that only AFTER the damage: a loser that verifies first
     * and is overwritten a moment later still reports success for bytes that
     * no longer exist. This method removes the window by making existence
     * part of the write.
     *
     * @phpstan-impure writes remote state, and the answer is the write's outcome
     *
     * @return bool true only when THIS call created the object; false when a
     *              live object already occupied the key (the caller lost the
     *              claim and must choose another name). It must NEVER be
     *              false for "the store is unreachable" — that is an error and
     *              belongs in an exception, because a silent false reads to
     *              every caller as "someone else owns it".
     */
    public function putIfAbsent(string $key, string $bytes): bool;

    /** @phpstan-impure writes remote state */
    public function delete(string $key): void;

    /**
     * @phpstan-impure reads live remote state — a prior listing must not be remembered
     *
     * `$prefix` scopes the walk AT THE STORE (S3 `Prefix=`), not in the
     * caller. An unfiltered listing is an O(bucket) round-trip — measured at
     * 55.6 ms per call against 50 000 objects — and filtering the returned
     * keys in PHP only hides that cost: the request has already paid it.
     * Every caller that knows its namespace (a vault set, a cache bucket)
     * must pass it. `null` means the whole bucket and belongs only to
     * callers whose question genuinely spans it (a GC sweep, totals).
     *
     * Implementations must return ONLY keys that start with `$prefix`; a
     * native `Prefix=` and a PHP-side `str_starts_with` filter are both
     * conforming, the difference is cost, not semantics.
     *
     * @return list<array{key: string, size: int}>
     */
    public function list(?string $prefix = null): array;
}
