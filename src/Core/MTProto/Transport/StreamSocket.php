<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Core\MTProto\Transport;

use Psr\Log\LoggerInterface;
use RuntimeException;

/**
 * Standard PHP Stream Socket Transport for Telegram MTProto.
 * Connects directly or tunnels through SOCKS5 / HTTP proxies using standard stream transports.
 *
 * TLS on the tunneled target stream is VERIFIED by default (verify_peer +
 * verify_peer_name, with an optional explicit CA bundle). The
 * TF_INSECURE_TLS=1 environment opt-out keeps proxy-tunneled development
 * working against self-signed endpoints; it is off unless explicitly set.
 * An environment can forbid that opt-out entirely (or force it) by
 * constructing a StreamSocket with a verifyPeer pin (see __construct).
 */
class StreamSocket
{
    /** Recognized truthy values for the TF_INSECURE_TLS opt-out. */
    private const INSECURE_TLS_TRUE = ['1', 'true', 'yes', 'on'];

    /**
     * Process-wide TLS verification pin set by construction; null defers to
     * the TF_INSECURE_TLS env default. Sticky: a later null construction
     * does not undo a pin.
     */
    private static ?bool $defaultVerifyPeer = null;

    /**
     * @param  bool|null  $verifyPeer  Optional process-wide pin for tunneled
     *                                 TLS peer verification: true forbids the
     *                                 TF_INSECURE_TLS=1 env opt-out entirely,
     *                                 false forces verification off. Null
     *                                 (default) preserves the env-based
     *                                 behavior for backward compatibility.
     *                                 Existing static callers are unaffected
     *                                 (all parameters optional).
     */
    public function __construct(?bool $verifyPeer = null)
    {
        if ($verifyPeer !== null) {
            self::$defaultVerifyPeer = $verifyPeer;
        }
    }

    /**
     * Builds the SSL context options for the tunneled target stream.
     *
     * Verified by default: verify_peer + verify_peer_name are on, and the
     * target's chain is checked against $cafile when given, else PHP's
     * default CA store. The TF_INSECURE_TLS=1 opt-out disables both (the
     * proxy-tunneled development path against self-signed endpoints), unless
     * a StreamSocket verifyPeer pin forbids or forces the opt-out.
     *
     * @param  string|null  $cafile  PEM bundle path for the tunneled target's
     *                               certificate chain; null uses PHP's default store
     * @return array{verify_peer: bool, verify_peer_name: bool, cafile?: string}
     */
    public static function tlsContextOptions(?string $cafile = null): array
    {
        if (self::verificationDisabled()) {
            return ['verify_peer' => false, 'verify_peer_name' => false];
        }

        $options = ['verify_peer' => true, 'verify_peer_name' => true];
        if ($cafile !== null && $cafile !== '') {
            $options['cafile'] = $cafile;
        }

        return $options;
    }

    /**
     * Whether TLS peer verification is disabled for the tunneled stream. A
     * true constructor pin forbids the insecure opt-out, a false pin forces
     * it, and no pin falls back to the TF_INSECURE_TLS env default.
     */
    private static function verificationDisabled(): bool
    {
        if (self::$defaultVerifyPeer !== null) {
            return ! self::$defaultVerifyPeer;
        }

        return self::insecureTlsEnabled();
    }

    /**
     * Whether TLS peer verification is disabled for this process
     * (TF_INSECURE_TLS=1/true/yes/on). Defaults to false — verification on.
     */
    public static function insecureTlsEnabled(): bool
    {
        $value = getenv('TF_INSECURE_TLS');

        return is_string($value) && in_array(strtolower($value), self::INSECURE_TLS_TRUE, true);
    }

    /**
     * Connects to a Telegram DC socket directly or via a SOCKS5 / HTTP CONNECT proxy.
     *
     * Supported proxy types:
     * - "http" / "https": HTTP CONNECT tunnel. The proxy hop is always a plain TCP
     *   pipe; "https" is accepted as an alias for "http" (CONNECT over plain TCP).
     * - "socks5": SOCKS5 tunnel (RFC 1928), with RFC 1929 username/password
     *   sub-negotiation when credentials are supplied.
     * Any other type is rejected with a RuntimeException rather than silently
     * falling back to a direct connection. A proxy entry without a host and port is
     * also rejected.
     *
     * @param  string  $host  Target Telegram DC IP
     * @param  int  $port  Target Telegram DC Port (default 443)
     * @param  array{type?: string, host?: string, port?: int, username?: string, password?: string}|null  $proxy
     * @param  float  $timeout  Timeout in seconds
     * @param  bool  $tls  When true, the tunneled stream is upgraded with TLS via
     *                     stream_socket_enable_crypto() after the proxy handshake. TLS
     *                     wraps the tunneled target stream only — the connection to the
     *                     proxy itself always stays plain TCP. The target is VERIFIED
     *                     (verify_peer + verify_peer_name), against $cafile when given,
     *                     unless TF_INSECURE_TLS is set (or the constructor
     *                     verifyPeer pin forces/forbids it). Ignored for direct
     *                     (no-proxy) connections.
     * @param  string|null  $cafile  Explicit PEM CA bundle for the tunneled target's
     *                               chain; null uses PHP's default CA store
     * @param  LoggerInterface|null  $logger  PSR-3 logger for socket.connect (optional, never stored as static state)
     * @return resource Writable stream socket
     */
    public static function createConnection(
        string $host,
        int $port = 443,
        ?array $proxy = null,
        float $timeout = 10.0,
        bool $tls = false,
        ?LoggerInterface $logger = null,
        ?string $cafile = null
    ) {
        $options = [
            'socket' => [
                'tcp_nodelay' => true,
            ],
            'ssl' => self::tlsContextOptions($cafile),
        ];

        $context = stream_context_create($options);
        $remoteSocket = "tcp://{$host}:{$port}";

        if ($proxy === null) {
            $socket = @stream_socket_client(
                $remoteSocket,
                $errno,
                $errstr,
                $timeout,
                STREAM_CLIENT_CONNECT,
                $context
            );

            if (! $socket) {
                $logger?->error('teleframe.mtproto.socket.connect', [
                    'host' => $host,
                    'port' => $port,
                    'error' => $errstr,
                ]);
                throw new RuntimeException("Failed to connect to Telegram DC {$remoteSocket}: {$errstr} ({$errno})");
            }

            stream_set_timeout($socket, (int) $timeout);

            $logger?->debug('teleframe.mtproto.socket.connect', [
                'host' => $host,
                'port' => $port,
            ]);

            return $socket;
        }

        return self::connectViaProxy($host, $port, $proxy, $options, $timeout, $tls);
    }

    /**
     * Establishes a tunnel to $host:$port through the configured proxy.
     *
     * The proxy hop is dialed with plain tcp://; TLS (when requested) is applied to
     * the already-connected tunneled stream, never to the proxy connection itself.
     *
     * @param  array{type?: string, host?: string, port?: int, username?: string, password?: string}  $proxy
     * @param  array{socket: array{tcp_nodelay: bool}, ssl: array{verify_peer: bool, verify_peer_name: bool, cafile?: string}}  $options
     * @return resource Writable stream socket (tunneled through the proxy)
     */
    private static function connectViaProxy(
        string $host,
        int $port,
        array $proxy,
        array $options,
        float $timeout,
        bool $tls,
        ?LoggerInterface $logger = null
    ) {
        $type = strtolower((string) ($proxy['type'] ?? 'socks5'));

        if ($type !== 'http' && $type !== 'https' && $type !== 'socks5') {
            throw new RuntimeException("StreamSocket: unsupported proxy type \"{$type}\" (supported: http, https, socks5)");
        }

        $proxyHost = $proxy['host'] ?? null;
        $proxyPort = $proxy['port'] ?? null;
        if ($proxyHost === null || $proxyHost === '' || $proxyPort === null) {
            throw new RuntimeException('StreamSocket: proxy config requires a host and a port');
        }

        $proxyEndpoint = "tcp://{$proxyHost}:{$proxyPort}";

        $socket = @stream_socket_client(
            $proxyEndpoint,
            $errno,
            $errstr,
            $timeout,
            STREAM_CLIENT_CONNECT,
            stream_context_create($options)
        );

        if (! $socket) {
            $logger?->error('teleframe.mtproto.socket.connect', [
                'host' => $host,
                'port' => $port,
                'error' => $errstr,
            ]);
            throw new RuntimeException("Failed to connect to proxy {$proxyEndpoint}: {$errstr} ({$errno})");
        }

        stream_set_timeout($socket, (int) $timeout);

        if ($type === 'http' || $type === 'https') {
            self::httpTunnel($socket, $host, $port, $proxy);
        } else {
            self::socks5Tunnel($socket, $host, $port, $proxy);
        }

        if ($tls) {
            // The socket already carries the ssl-context options it was created
            // with; enabling crypto wraps the TUNNELED stream (never the proxy hop).
            $enabled = @stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
            if ($enabled !== true) {
                fclose($socket);
                throw new RuntimeException('StreamSocket: TLS upgrade over the proxy tunnel failed');
            }
        }

        $logger?->debug('teleframe.mtproto.socket.connect', [
            'host' => $host,
            'port' => $port,
        ]);

        return $socket;
    }

    /**
     * Perform the HTTP CONNECT handshake on an established plain-TCP connection to
     * the proxy, then leave the stream ready for the tunneled payload.
     *
     * @param  resource  $socket
     * @param  array{type?: string, host?: string, port?: int, username?: string, password?: string}  $proxy
     */
    private static function httpTunnel($socket, string $host, int $port, array $proxy): void
    {
        $username = (string) ($proxy['username'] ?? '');
        $password = (string) ($proxy['password'] ?? '');
        $authLine = '';
        if ($username !== '' || $password !== '') {
            $authLine = 'Proxy-Authorization: Basic '.base64_encode($username.':'.$password)."\r\n";
        }

        self::write($socket, "CONNECT {$host}:{$port} HTTP/1.1\r\nHost: {$host}:{$port}\r\n{$authLine}\r\n");

        $head = self::readProxyHead($socket, "\r\n\r\n", 'the HTTP CONNECT response');
        if (! str_starts_with($head, 'HTTP/1.1 200') && ! str_starts_with($head, 'HTTP/1.0 200')) {
            $lineEnd = strpos($head, "\r\n");
            $statusLine = $lineEnd === false ? trim($head) : trim(substr($head, 0, $lineEnd));
            self::failProxy("StreamSocket: HTTP proxy rejected the CONNECT request: {$statusLine}", $socket);
        }
    }

    /**
     * Perform the RFC 1928 SOCKS5 handshake (with RFC 1929 username/password auth
     * when credentials are given) on an established plain-TCP connection to the proxy,
     * then leave the stream ready for the tunneled payload.
     *
     * @param  resource  $socket
     * @param  array{type?: string, host?: string, port?: int, username?: string, password?: string}  $proxy
     */
    private static function socks5Tunnel($socket, string $host, int $port, array $proxy): void
    {
        $username = (string) ($proxy['username'] ?? '');
        $password = (string) ($proxy['password'] ?? '');

        if ($username !== '' || $password !== '') {
            if (strlen($username) > 255 || strlen($password) > 255) {
                self::failProxy('StreamSocket: SOCKS5 username and password must not exceed 255 bytes', $socket);
            }

            // Greeting offering username/password as the only method.
            self::write($socket, "\x05\x01\x02");
            $greeting = self::readProxyBytes($socket, 2, 'the SOCKS5 greeting reply');
            if ($greeting[0] !== "\x05" || $greeting[1] !== "\x02") {
                self::failSocks5Method($socket, $greeting, 'username/password');
            }

            // RFC 1929 sub-negotiation: VER(1) ULEN(1) UNAME PLEN(1) PASSWD.
            $authRequest = "\x01".chr(strlen($username)).$username.chr(strlen($password)).$password;
            self::write($socket, $authRequest);

            $authReply = self::readProxyBytes($socket, 2, 'the SOCKS5 username/password reply');
            if ($authReply[0] !== "\x01" || $authReply[1] !== "\x00") {
                self::failProxy('StreamSocket: SOCKS5 proxy rejected the username/password credentials', $socket);
            }
        } else {
            // Greeting offering no-authentication as the only method.
            self::write($socket, "\x05\x01\x00");
            $greeting = self::readProxyBytes($socket, 2, 'the SOCKS5 greeting reply');
            if ($greeting[0] !== "\x05" || $greeting[1] !== "\x00") {
                self::failSocks5Method($socket, $greeting, 'anonymous');
            }
        }

        // CONNECT request: VER(5) CMD(1=CONNECT) RSV(0) ATYP(1|3) addr port.
        if (strlen($host) > 255) {
            self::failProxy('StreamSocket: SOCKS5 hostname exceeds 255 bytes for the domain method', $socket);
        }
        self::write($socket, "\x05\x01\x00".self::socks5AddressBlock($host).pack('n', $port));

        // Reply head: VER REP RSV ATYP.
        $reply = self::readProxyBytes($socket, 4, 'the SOCKS5 connect reply');
        if ($reply[0] !== "\x05" || $reply[1] !== "\x00") {
            self::failSocks5Connect($socket, $reply);
        }

        // Consume the variable-length bind address (BND.ADDR + BND.PORT) so the
        // tunneled stream stays aligned for the first payload byte.
        switch ($reply[3]) {
            case "\x01":
                self::readProxyBytes($socket, 4 + 2, 'the SOCKS5 bind address');
                break;
            case "\x04":
                self::readProxyBytes($socket, 16 + 2, 'the SOCKS5 bind address');
                break;
            case "\x03":
                $addrLen = ord(self::readProxyBytes($socket, 1, 'the SOCKS5 bind address'));
                self::readProxyBytes($socket, $addrLen + 2, 'the SOCKS5 bind address');
                break;
            default:
                self::failProxy(
                    'StreamSocket: SOCKS5 proxy returned an unsupported bind address type 0x'.bin2hex($reply[3]),
                    $socket
                );
        }
    }

    /**
     * Builds the SOCKS5 ATYP + address block for $host. Resolves the host locally
     * (gethostbyname) and sends the plain IPv4 when possible, otherwise falls back
     * to the RFC 1928 domain method so the proxy performs the DNS.
     */
    private static function socks5AddressBlock(string $host): string
    {
        $ipv4 = self::resolveIpv4($host);
        if ($ipv4 !== null) {
            return "\x01".inet_pton($ipv4);
        }

        return "\x03".chr(strlen($host)).$host;
    }

    private static function resolveIpv4(string $host): ?string
    {
        $candidates = [];
        $literal = filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4);
        if ($literal !== false) {
            $candidates[] = $literal;
        }
        $resolved = gethostbyname($host);
        if ($resolved !== $host) {
            $candidates[] = $resolved;
        }
        foreach ($candidates as $candidate) {
            $validated = filter_var($candidate, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4);
            if ($validated !== false) {
                return $validated;
            }
        }

        return null;
    }

    /**
     * @param  resource  $socket
     */
    private static function failSocks5Method($socket, string $reply, string $mode): never
    {
        if ($reply[1] === "\xFF") {
            self::failProxy(
                'StreamSocket: SOCKS5 proxy found no acceptable authentication method for '.$mode.' auth',
                $socket
            );
        }

        self::failProxy(
            'StreamSocket: SOCKS5 proxy declined the requested '.$mode.' method (method 0x'.bin2hex($reply[1]).')',
            $socket
        );
    }

    /**
     * @param  resource  $socket
     */
    private static function failSocks5Connect($socket, string $reply): never
    {
        self::failProxy(
            'StreamSocket: SOCKS5 proxy could not connect to the target: '.self::socks5ReplyMeaning($reply[1]),
            $socket
        );
    }

    private static function socks5ReplyMeaning(string $code): string
    {
        return match ($code) {
            "\x01" => 'general SOCKS server failure',
            "\x02" => 'connection not allowed by ruleset',
            "\x03" => 'network unreachable',
            "\x04" => 'host unreachable',
            "\x05" => 'connection refused',
            "\x06" => 'TTL expired',
            "\x07" => 'command not supported',
            "\x08" => 'address type not supported',
            default => 'reply code 0x'.bin2hex($code),
        };
    }

    /**
     * Reads from $socket until $boundary is found and returns everything read.
     *
     * @param  resource  $socket
     */
    private static function readProxyHead($socket, string $boundary, string $what): string
    {
        $data = '';
        while (! str_contains($data, $boundary)) {
            $chunk = @fread($socket, 8192);
            if ($chunk === false || $chunk === '') {
                self::failProxyRead($socket, $what);
            }
            $data .= $chunk;
        }

        return $data;
    }

    /**
     * Reads exactly $length bytes from $socket.
     *
     * @param  resource  $socket
     */
    private static function readProxyBytes($socket, int $length, string $what): string
    {
        $data = '';
        while (strlen($data) < $length) {
            $chunk = @fread($socket, $length - strlen($data));
            if ($chunk === false || $chunk === '') {
                self::failProxyRead($socket, $what);
            }
            $data .= $chunk;
        }

        return $data;
    }

    /**
     * Closes $socket and throws a RuntimeException carrying $message.
     * Guards every handshake failure path so a rejected tunnel never leaks a socket.
     *
     * @param  resource  $socket
     */
    private static function failProxy(string $message, $socket): never
    {
        fclose($socket);
        throw new RuntimeException($message);
    }

    /**
     * Closes $socket and throws a read-failure RuntimeException (distinguishing a
     * proxy time-out from a premature close).
     *
     * @param  resource  $socket
     */
    private static function failProxyRead($socket, string $what): never
    {
        $timedOut = ! empty(stream_get_meta_data($socket)['timed_out']);
        self::failProxy(
            $timedOut
                ? "StreamSocket: proxy timed out while reading {$what}"
                : "StreamSocket: proxy closed the connection while reading {$what}",
            $socket
        );
    }

    public static function write($socket, string $bytes, ?LoggerInterface $logger = null): void
    {
        $total = strlen($bytes);
        $written = 0;
        while ($written < $total) {
            $n = @fwrite($socket, substr($bytes, $written));
            if ($n === false || $n === 0) {
                $logger?->error('teleframe.mtproto.socket.write_failed', [
                    'offset' => $written,
                    'length' => $total,
                ]);
                throw new RuntimeException('StreamSocket: write failed at offset '.$written);
            }
            $written += $n;
        }
    }

    public static function read($socket, int $length, ?LoggerInterface $logger = null): string
    {
        $chunk = @fread($socket, $length);
        if ($chunk === false || $chunk === '') {
            $logger?->error('teleframe.mtproto.socket.read_failed', [
                'length' => $length,
            ]);
            throw new RuntimeException('StreamSocket: EOF while reading');
        }

        return $chunk;
    }

    public static function readExact($socket, int $length, ?LoggerInterface $logger = null): string
    {
        $buffer = '';
        while (strlen($buffer) < $length) {
            $buffer .= self::read($socket, $length - strlen($buffer), $logger);
        }

        return $buffer;
    }
}
