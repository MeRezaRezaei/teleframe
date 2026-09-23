<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Core\MTProto\Transport;

use MeRezaRezaei\Teleframe\Core\MTProto\Connection\MtprotoServerSession;
use MeRezaRezaei\Teleframe\Core\MTProto\Connection\PlainConnection;
use MeRezaRezaei\Teleframe\Core\MTProto\Crypto\PacketCodec;
use MeRezaRezaei\Teleframe\Core\MTProto\Crypto\ServerDhHandshake;
use MeRezaRezaei\Teleframe\Core\MTProto\TL\TLDecoder;
use MeRezaRezaei\Teleframe\Core\MTProto\TL\TLEncoder;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use RuntimeException;
use Throwable;

/**
 * VaultMtprotoAnswerer — the everglide which plays "Telegram" to a browser-
 * shaped MTProto client over the /apiws WebSocket terminal, so the vault
 * credential never enters the browser.
 *
 * The answerer consumes the WS obfuscated2 plaintext duplex (a
 * WebSocketObfuscated2Link built from the cipher + lead the
 * WebSocketRelayServer solution handed it) and runs two sequential phases:
 *
 *   1. Transparent DH (ServerDhHandshake): req_pq_multi -> resPQ,
 *      req_DH_params -> server_DH_params_ok, set_client_DH_params ->
 *      dh_gen_ok. The browser seats a relay-local auth key while the vault
 *      credential stays server-side. Every transparent message is an
 *      unencrypted envelope (auth_key_id zero || msg_id || length || body)
 *      inside abridged framing, exactly what PlainConnection produces.
 *   2. Encrypted session (MtprotoServerSession): the FIRST encrypted
 *      envelope reveals the browser's session_id (salt is still zero), the
 *      server answers with new_session_created (adopting the browser's
 *      session_id and handing it the real salt), and every subsequent
 *      decoded request is dispatched against the VAULT scope via the
 *      injected dispatch callable `(string $method, array $params): array`;
 *      the result is re-encoded as an rpc_result to the browser. auth.*
 *      methods are answered LOCALLY (never forwarded to the vault), so the
 *      stock QR/phone flow can never mint a token or SMS against the real
 *      account and the vault can never be logged out through the client.
 *
 * The dispatch callable is exactly what RelayVaultTerminalFactory::dispatch()
 * builds for RelayCommand -- so the same WS session re-seats onto whichever
 * vault account is ACTIVE (RelayActiveAccount generation) on the next RPC.
 *
 * Silent by default (NullLogger), PSR-3 metadata only. Zero regex: string
 * functions / unpack only, per the src/Core discipline.
 *
 * Auth (W-02): the answerer only runs the vault session for sockets the
 * WebSocketRelayServer authenticated with a one-shot relay ticket — the 6th
 * invoke argument is the granted account id. `$ticketRequired` defaults to
 * true: an invoke with no granted id (no validator configured on the relay,
 * or a socket that slipped past the gate) is closed immediately as a
 * protocol error, before any DH step or non-auth RPC dispatch can run.
 */
final class VaultMtprotoAnswerer
{
    private const MAX_FRAME = 2 * 1024 * 1024;

    private const READ_TIMEOUT_S = 5;

    /** @var callable(string, array<string, mixed>): array<string, mixed> */
    private $dispatch;

    private LoggerInterface $logger;

    private bool $ticketRequired;

    public function __construct(
        callable $dispatch,
        private readonly string $rsaPrivateKeyPem,
        ?LoggerInterface $logger = null,
        bool $ticketRequired = true,
    ) {
        $this->dispatch = $dispatch;
        $this->logger = $logger ?? new NullLogger;
        $this->ticketRequired = $ticketRequired;
    }

    /**
     * The WebSocketRelayServer answerer seam: terminate one browser client
     * through the DH handshake and the vault-dispatched encrypted session to
     * completion. The client socket is closed by the link on exit.
     *
     * @param  resource  $client  the WebSocket client socket (post-handshake)
     * @param  string  $lead  decrypted-at-64 payload bytes that arrived with
     *                        the 64-byte header
     * @param  int|null  $ticketAccountId  the account id granted by the one-shot
     *                                     relay ticket the relay redeemed at the
     *                                     WS upgrade (null = no validator was
     *                                     configured). When $ticketRequired is
     *                                     true, null closes the socket with a
     *                                     protocol error before anything runs.
     */
    public function __invoke($client, Obfuscated2Cipher $cipher, string $lead, int $dcId, string $protocol, ?int $ticketAccountId = null): void
    {
        if ($this->ticketRequired && ($ticketAccountId === null || $ticketAccountId < 1)) {
            $this->logger->warning('teleframe.mtproto.answerer.refused.unauthenticated');

            return;
        }

        $link = new WebSocketObfuscated2Link($client, $cipher, $lead, $this->logger);
        $buffer = '';
        $phase = 'handshake';

        try {
            $handshake = new ServerDhHandshake($this->rsaPrivateKeyPem, $this->logger);

            while ($handshake->state() !== 'seated') {
                $frame = $this->nextFrame($link, $buffer);
                if ($frame === null) {
                    return;
                }
                $this->serveTransparent($link, $handshake, $frame);
            }

            $authKey = (string) $handshake->authKey();
            $session = null;
            $phase = 'session';

            while (true) {
                $frame = $this->nextFrame($link, $buffer);
                if ($frame === null) {
                    return;
                }

                if ($session === null) {
                    // The browser's first encrypted envelope still carries
                    // salt zero; decrypting it (no expected session id yet)
                    // reveals the session_id the browser generated, which
                    // every server-direction frame MUST echo. New session on
                    // it, hand the client its real salt, then serve the frame.
                    $first = PacketCodec::decryptPacket($frame, $authKey, fromServer: false);
                    $session = new MtprotoServerSession(
                        $authKey,
                        $first['session_id'],
                        self::serverSalt(),
                        $this->logger,
                    );
                    $link->writePlain(FrameCodec::wrapAbridgedPayload($session->serverSessionCreated()));
                }

                $this->serveEncrypted($link, $session, $frame);
            }
        } catch (RuntimeException $e) {
            $this->logger->debug('teleframe.mtproto.answerer.closed', [
                'phase' => $phase,
                'exception' => $e::class,
            ]);
        } finally {
            $link->close();
        }
    }

    /** One DH round-trip: plain envelope in, plain envelope out. */
    private function serveTransparent(WebSocketObfuscated2Link $link, ServerDhHandshake $handshake, string $frame): void
    {
        $body = PlainConnection::parsePlainEnvelope($frame);
        $offset = 0;
        $request = TLDecoder::decodeObject($body, $offset);
        $response = (array) $handshake->handle((object) $request);
        $name = (string) ($response['_'] ?? '');

        $this->logger->debug('teleframe.mtproto.answerer.dh', ['step' => $request['_'] ?? '?']);

        $link->writePlain(FrameCodec::wrapAbridgedPayload(
            PlainConnection::buildPlainEnvelope(
                TLEncoder::encodeObject($name, $response),
                self::transparentServerMessageId(),
            ),
        ));
    }

    /** One encrypted envelope: decode, dispatch, answer; ack the batch. */
    private function serveEncrypted(WebSocketObfuscated2Link $link, MtprotoServerSession $session, string $frame): void
    {
        $requests = $session->decodeRequest($frame);
        $acked = [];

        foreach ($requests as $request) {
            $msgId = $request['original_msg_id'];
            $method = (string) $request['method'];
            $acked[] = $msgId;

            if ($method === 'ping' || $method === 'ping_delay_disconnect') {
                $link->writePlain(FrameCodec::wrapAbridgedPayload($session->encodePong($msgId)));

                continue;
            }

            $link->writePlain(FrameCodec::wrapAbridgedPayload(
                $session->encodeResponse($msgId, $method, $this->answerMethod($method, $request['params'])),
            ));
        }

        if ($acked !== []) {
            $link->writePlain(FrameCodec::wrapAbridgedPayload($session->encodeAck(...$acked)));
        }
    }

    /**
     * Maps one decoded RPC to a decoded result array. auth.* is answered
     * LOCALLY so the browser's stock login flow can never mint a token or
     * SMS against the real account and the vault can never be logged out;
     * everything else goes to the vault dispatch, which is what makes
     * checkAuthorization (updates.getState / users.getUsers) observe the
     * vault identity as already-authenticated. A failed vault dispatch is
     * surfaced as an rpc_error so GramJS handles it instead of hanging.
     *
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    private function answerMethod(string $method, array $params): array
    {
        if (str_starts_with($method, 'auth.')) {
            $this->logger->warning('teleframe.mtproto.answerer.auth.local', ['method' => $method]);

            return ['_' => 'boolTrue'];
        }

        try {
            $result = ($this->dispatch)($method, $params);
        } catch (Throwable $e) {
            $this->logger->error('teleframe.mtproto.answerer.dispatch.failed', [
                'method' => $method,
                'exception' => $e::class,
            ]);

            return [
                '_' => 'rpc_error',
                'error_code' => 500,
                'error_message' => 'TELEFRAME_RELAY_FAILED',
            ];
        }

        if (! is_string($result['_'] ?? null) || $result['_'] === '') {
            throw new RuntimeException(sprintf(
                'VaultMtprotoAnswerer: dispatch of %s must return a decoded result array carrying "_"',
                $method,
            ));
        }

        return $result;
    }

    /**
     * Returns the next complete abridged frame by draining the link's
     * decrypted stream into $buffer, or null when the connection is over.
     *
     * @param  string  $buffer  in/out partial-frame carry
     */
    private function nextFrame(WebSocketObfuscated2Link $link, string &$buffer): ?string
    {
        for (; ;) {
            $payload = $this->parseFrame($buffer);
            if ($payload !== null) {
                return $payload;
            }

            $chunk = $link->readPlain(self::READ_TIMEOUT_S);
            if ($chunk === null) {
                return null;
            }
            if ($chunk === '') {
                continue;
            }
            $buffer .= $chunk;
        }
    }

    /**
     * Parses one abridged frame (varint len/4 prefix + payload) out of
     * $buffer, removing it. Returns null when fewer complete frames are
     * buffered yet.
     *
     * @param  string  $buffer  in/out
     */
    private function parseFrame(string &$buffer): ?string
    {
        if (strlen($buffer) < 1) {
            return null;
        }

        $len4 = ord($buffer[0]);
        $header = 1;
        if ($len4 >= 0x7F) {
            if (strlen($buffer) < 4) {
                return null;
            }
            $len4 = unpack('V', substr($buffer, 1, 3)."\x00")[1];
            $header = 4;
        }

        $len = $len4 << 2;
        if ($len < 1 || $len > self::MAX_FRAME) {
            throw new RuntimeException(sprintf('VaultMtprotoAnswerer: invalid abridged frame length %d', $len));
        }
        if (strlen($buffer) < $header + $len) {
            return null;
        }

        $payload = substr($buffer, $header, $len);
        $buffer = substr($buffer, $header + $len);

        return $payload;
    }

    private static function serverSalt(): int
    {
        return random_int(1, PHP_INT_MAX);
    }

    /**
     * Transparent-message server message_id: odd, ≡ 3 (mod 4) — the plain
     * message convention mirror of the server messages MtprotoServerSession
     * writes (odd, ≡ 1 mod 8 after the & ~7 floor).
     */
    private static function transparentServerMessageId(): int
    {
        return (((int) (microtime(true) * 2 ** 32)) & ~7) | 3;
    }
}
