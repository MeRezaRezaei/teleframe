<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Core\MTProto\Transport;

use RuntimeException;

/**
 * Single-connection obfuscated2 relay server — one half of the control
 * layer's transport scaffold (the other, /apiws, serves the browser).
 *
 * Terminates a stock MTProxy-style client: reads the 64-byte obfuscated2
 * header (no secret, "accept" mode), routes on the little-endian int16 DC
 * id at decrypted bytes 60-62 (falling back to the configured default DC
 * when the client wrote none), then
 * pumps a bidirectional byte stream between the client and an upstream TCP
 * peer. Client ciphertext is decrypted with the from-client key pair before
 * it is written upstream; upstream plaintext is encrypted with the
 * to-client pair before it is written back. Framing travels through
 * untouched — the client's chosen abridged/intermediate/secure framing is
 * preserved verbatim on both legs.
 *
 * The upstream peer is resolved by an injected callable (default: the real
 * dc{id}.telegram.org:443 host) so tests can point the relay at a local
 * loopback peer. Silent by design — nothing is logged and invalid clients
 * are simply closed.
 */
class RelayServer
{
    /** @var callable(int, string): resource */
    private readonly mixed $upstreamResolver;

    private readonly ?int $defaultDcId;

    /**
     * @param  string  $listenHost  bind host (loopback by default)
     * @param  int  $port  bind port; 0 asks the OS for an ephemeral port
     * @param  callable(int $dcId, string $protocol): resource|null|null  $upstreamResolver
     *                                                                                       injectable upstream connector (tests supply a loopback peer);
     *                                                                                       null resolves to the real dc{id}.telegram.org:443 host
     * @param  int|null  $defaultDcId  fallback DC for clients that leave bytes
     *                                 60-62 of the header random (the vendored
     *                                 Telegram Web client writes no dc id); null
     *                                 disables the fallback and out-of-range DCs
     *                                 are rejected
     */
    public function __construct(
        private readonly string $listenHost = '127.0.0.1',
        private readonly int $port = 443,
        ?callable $upstreamResolver = null,
        ?int $defaultDcId = null,
    ) {
        $this->upstreamResolver = $upstreamResolver ?? static function (int $dcId, string $protocol) {
            $socket = @stream_socket_client("tcp://dc{$dcId}.telegram.org:443", $errno, $errstr, 3.0);
            if ($socket === false) {
                return null;
            }
            // Terminated client framing must reach the DC as plain abridged
            // (FrameCodec::writeInit parity) — the sole init byte.
            @fwrite($socket, "\xef");

            return $socket;
        };
        $this->defaultDcId = $defaultDcId;
    }

    /** @return resource a listening TCP server socket */
    public function listen()
    {
        $server = @stream_socket_server("tcp://{$this->listenHost}:{$this->port}", $errno, $errstr);
        if ($server === false) {
            throw new RuntimeException("RelayServer: listen failed on {$this->listenHost}:{$this->port}: {$errstr} ({$errno})");
        }

        return $server;
    }

    /**
     * Accept and terminate one client connection to completion. Invalid
     * clients (bad header, refused upstream, premature close) are dropped
     * silently; the loop keeps living.
     *
     * @param  resource  $server  the listening socket from listen()
     * @param  float  $acceptTimeoutSeconds  stream_socket_accept timeout
     *                                       (a short tick lets stop-flag loops poll)
     */
    public function serveOnce($server, float $acceptTimeoutSeconds = 30): void
    {
        $client = @stream_socket_accept($server, $acceptTimeoutSeconds);
        if (! is_resource($client)) {
            return;
        }

        $upstream = null;
        try {
            $header = self::readExact($client, Obfuscated2Codec::HEADER_SIZE);
            $parsed = Obfuscated2Codec::parseHeader($header);

            $dcId = $this->resolveDcId($parsed['dc_id']);
            if ($dcId === null) {
                return;
            }

            $upstream = ($this->upstreamResolver)($dcId, $parsed['protocol']);
            if (! is_resource($upstream)) {
                return;
            }

            $cipher = Obfuscated2Cipher::fromParsedHeader($parsed);
            $this->pump(
                $client,
                static fn (string $bytes): string => $cipher->xcrypt($bytes, true),
                $upstream,
                static fn (string $bytes): string => $cipher->xcrypt($bytes, false),
            );
        } catch (Obfuscated2Exception|RuntimeException) {
            // Invalid or interrupted client; nothing to log by design.
        } finally {
            if (is_resource($upstream)) {
                fclose($upstream);
            }
            if (is_resource($client)) {
                fclose($client);
            }
        }
    }

    /** Serve clients forever until the process is stopped. */
    public function acceptLoop(): void
    {
        $server = $this->listen();
        try {
            for (; ;) {
                $this->serveOnce($server);
            }
        } finally {
            fclose($server);
        }
    }

    /**
     * Header-decoded DC ids out of the accepted range (or absent, when the
     * client left bytes 60-62 random) fall back to the configured default
     * DC; without one, null rejects the connection.
     */
    private function resolveDcId(int $headerDcId): ?int
    {
        if ($headerDcId >= 1 && $headerDcId <= 150) {
            return $headerDcId;
        }

        return $this->defaultDcId;
    }

    /**
     * Bidirectional byte-stream pump between the client and the upstream
     * peer. Uses stream_select with a 1s tick so both halves stay alive
     * while sockets are open; writes are fully drained before returning.
     * On EOF of one side the other side's write half is shut down and the
     * remaining read half is drained until both close.
     *
     * @param  resource  $client  terminated obfuscated2 client socket
     * @param  callable(string): string  $cipherToServer  client → server transform
     * @param  resource  $upstream  already-connected upstream TCP socket
     * @param  callable(string): string  $cipherFromServer  server → client transform
     */
    public function pump($client, callable $cipherToServer, $upstream, callable $cipherFromServer, float $timeoutSeconds = 1.0): void
    {
        stream_set_blocking($client, true);
        stream_set_blocking($upstream, true);

        $clientAlive = true;
        $upstreamAlive = true;

        while ($clientAlive || $upstreamAlive) {
            $read = [];
            if ($clientAlive) {
                $read[] = $client;
            }
            if ($upstreamAlive) {
                $read[] = $upstream;
            }

            $write = null;
            $except = null;
            $ready = @stream_select($read, $write, $except, (int) floor($timeoutSeconds), (int) (($timeoutSeconds - (int) floor($timeoutSeconds)) * 1_000_000));
            if ($ready === false) {
                break;
            }
            if ($ready === 0) {
                continue; // one tick passed with no traffic; keep pumping
            }

            foreach ($read as $socket) {
                if (! $clientAlive && $socket === $client) {
                    continue;
                }
                if (! $upstreamAlive && $socket === $upstream) {
                    continue;
                }

                $data = $socket === $client
                    ? @fread($client, 8192)
                    : @fread($upstream, 8192);

                if ($data === false || $data === '') {
                    if ($socket === $client) {
                        $clientAlive = false;
                        @stream_socket_shutdown($upstream, STREAM_SHUT_WR);
                    } else {
                        $upstreamAlive = false;
                        @stream_socket_shutdown($client, STREAM_SHUT_WR);
                    }

                    continue;
                }

                if ($socket === $client) {
                    self::writeAll($upstream, $cipherToServer($data));
                } else {
                    self::writeAll($client, $cipherFromServer($data));
                }
            }
        }

        fclose($client);
        fclose($upstream);
    }

    /**
     * @param  resource  $socket
     */
    private static function writeAll($socket, string $bytes): void
    {
        $total = strlen($bytes);
        $written = 0;
        while ($written < $total) {
            $n = @fwrite($socket, substr($bytes, $written));
            if ($n === false || $n === 0) {
                throw new RuntimeException('RelayServer: write to peer failed');
            }
            $written += $n;
        }
    }

    /**
     * @param  resource  $socket
     */
    private static function readExact($socket, int $length): string
    {
        $buffer = '';
        while (strlen($buffer) < $length) {
            $chunk = @fread($socket, $length - strlen($buffer));
            if ($chunk === false || $chunk === '') {
                throw new RuntimeException('RelayServer: peer closed before the obfuscated2 header');
            }
            $buffer .= $chunk;
        }

        return $buffer;
    }
}
