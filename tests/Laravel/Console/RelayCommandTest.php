<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Laravel\Console;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;
use MeRezaRezaei\Teleframe\Core\MTProto\Transport\Obfuscated2Cipher;
use MeRezaRezaei\Teleframe\Laravel\Console\RelayCommand;
use MeRezaRezaei\Teleframe\Tests\Schema\TestCase;
use RuntimeException;

/**
 * `teleframe:relay` — config-driven obfuscated2 relay terminal.
 *
 * Failure modes are app-level (disabled / no accounts / unmatched account).
 * The happy path is a REAL loopback end-to-end through the command layer: a
 * forked child runs the command (--once, one bounded accept pass); the parent
 * plays the obfuscated2 client AND the fake upstream DC (TCP listener) and
 * asserts the byte round-trip + the child's exit code via a status pipe —
 * reusing the RelayServerTest fork + deadline-guard harness. No external
 * network, no credentials, no real account.
 */
final class RelayCommandTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // The provider registers it in real apps; register here too so the
        // testbench kernel is never left without it.
        $this->app->make(Kernel::class)->registerCommand(new RelayCommand);
    }

    private const NONCE = "\x41\x42\x43\x44\x45\x46\x47\x48\x49\x4A\x4B\x4C\x4D\x4E\x4F\x50"
        ."\x51\x52\x53\x54\x55\x56\x57\x58\x59\x5A\x5B\x5C\x5D\x5E\x5F\x60";

    private const IV = "\x61\x62\x63\x64\x65\x66\x67\x68\x69\x6A\x6B\x6C\x6D\x6E\x6F\x70";

    private const DEADLINE_S = 2.0;

    public function test_disabled_relay_returns_failure(): void
    {
        config()->set('teleframe.relay', ['enabled' => false]);

        self::assertSame(RelayCommand::FAILURE, Artisan::call('teleframe:relay'));
    }

    public function test_no_accounts_returns_failure(): void
    {
        config()->set('teleframe.relay', ['enabled' => true, 'accounts' => []]);

        self::assertSame(RelayCommand::FAILURE, Artisan::call('teleframe:relay'));
    }

    public function test_account_filter_without_match_returns_failure(): void
    {
        config()->set('teleframe.relay', [
            'enabled' => true,
            'accounts' => [['account_id' => 7, 'dc_id' => 5]],
        ]);

        self::assertSame(RelayCommand::FAILURE, Artisan::call('teleframe:relay', ['--account' => '99']));
    }

    public function test_once_mode_roundtrips_through_the_command_layer(): void
    {
        if (! function_exists('pcntl_fork')) {
            self::markTestSkipped('pcntl_fork required for the relay child');
        }

        $listenerPort = $this->freePort();

        $upstream = stream_socket_server('tcp://127.0.0.1:0', $errno, $errstr);
        self::assertIsResource($upstream, "upstream bind failed: {$errstr} ({$errno})");
        [, $upstreamPort] = explode(':', stream_socket_get_name($upstream, false));

        config()->set('teleframe.relay', [
            'enabled' => true,
            'listen_host' => '127.0.0.1',
            'accounts' => [[
                'account_id' => 7,
                'dc_id' => 5,
                'port' => $listenerPort,
                'upstream_host' => '127.0.0.1',
                'upstream_port' => (int) $upstreamPort,
            ]],
        ]);

        [$statusRelay, $statusTest] = stream_socket_pair(STREAM_PF_UNIX, STREAM_SOCK_STREAM, STREAM_IPPROTO_IP);

        $pid = pcntl_fork();
        if ($pid === -1) {
            self::markTestSkipped('pcntl_fork failed');
        }

        if ($pid === 0) {
            // Child: the real command layer — one bounded accept pass.
            fclose($statusTest);
            $exit = Artisan::call('teleframe:relay', ['--once' => true]);
            @fwrite($statusRelay, (string) $exit);
            fclose($statusRelay);
            $this->childExit();
        }

        fclose($statusRelay);
        $client = null;
        $upstreamLeg = null;
        try {
            // The obfuscated2 client connects first (retried until the child's
            // listener is up), which unblocks the child's accept.
            $deadline = microtime(true) + self::DEADLINE_S;
            $client = $this->connectWithRetry($listenerPort, $deadline);
            self::assertIsResource($client, 'client never reached the relay listener');

            $header = $this->syntheticHeader(5, 'intermediate');
            $cipher = Obfuscated2Cipher::fromHeader($header);
            $payload = 'relay-cmd-roundtrip-payload';

            $this->writeAll($client, $header);
            $this->writeAll($client, $cipher->xcrypt($payload, true));

            // The child's upstream resolver now dials the fake upstream DC.
            $upstreamLeg = @stream_socket_accept($upstream, 5);
            self::assertIsResource($upstreamLeg, 'relay child never connected upstream');

            self::assertSame($payload, $this->readExact($upstreamLeg, strlen($payload), $deadline), 'upstream must receive the decrypted payload');

            // Upstream → relay → client: reply, re-encrypted on the client leg.
            $reply = 'relay-cmd-echo-reply';
            $this->writeAll($upstreamLeg, $reply);
            self::assertSame($reply, $cipher->xcrypt($this->readExact($client, strlen($reply), $deadline), false));

            // Close both legs so the child's pump drains fully, serveOnce returns,
            // and the child writes its exit status before we assert on it.
            fclose($client);
            $client = null;
            fclose($upstreamLeg);
            $upstreamLeg = null;

            self::assertSame('0', $this->readStatus($statusTest, $deadline), 'relay command child must exit SUCCESS');
        } finally {
            if (is_resource($client)) {
                fclose($client);
            }
            if (is_resource($upstreamLeg)) {
                fclose($upstreamLeg);
            }
            fclose($upstream);
            fclose($statusTest);
            $this->reapChild($pid);
        }
    }

    /** @return resource|null */
    private function connectWithRetry(int $port, float $deadline)
    {
        while (microtime(true) < $deadline) {
            $socket = @stream_socket_client("tcp://127.0.0.1:{$port}", $errno, $errstr, 0.5);
            if (is_resource($socket)) {
                return $socket;
            }
            usleep(20000);
        }

        return null;
    }

    private function freePort(): int
    {
        $probe = stream_socket_server('tcp://127.0.0.1:0', $errno, $errstr);
        self::assertIsResource($probe, "probe bind failed: {$errstr} ({$errno})");
        [, $port] = explode(':', stream_socket_get_name($probe, false));
        fclose($probe);

        return (int) $port;
    }

    private function syntheticHeader(int $dcId, string $protocol): string
    {
        $tag = $protocol === 'intermediate' ? "\xEF\xEF\xEF\xEF" : "\xEE\xEE\xEE\xEE";
        $protocolByte = $protocol === 'intermediate' ? "\xEF" : "\xEE";

        return substr_replace(substr_replace(
            $tag.str_repeat("\x00", 52).$protocolByte.str_repeat("\x00", 3).chr($dcId).str_repeat("\x00", 3),
            self::NONCE,
            8,
            32,
        ), self::IV, 40, 16);
    }

    /** @param resource $socket */
    private function readExact($socket, int $length, float $deadline): string
    {
        @stream_set_blocking($socket, false);
        $buffer = '';
        while (strlen($buffer) < $length) {
            if (microtime(true) >= $deadline) {
                throw new RuntimeException('RelayCommandTest: timed out reading '.$length.' bytes');
            }
            $chunk = @fread($socket, $length - strlen($buffer));
            if ($chunk === false || $chunk === '') {
                usleep(1000);

                continue;
            }
            $buffer .= $chunk;
        }

        return $buffer;
    }

    /** @param resource $socket */
    private function writeAll($socket, string $bytes): void
    {
        $total = strlen($bytes);
        $written = 0;
        while ($written < $total) {
            $n = @fwrite($socket, substr($bytes, $written));
            if ($n === false || $n === 0) {
                throw new RuntimeException('RelayCommandTest: write failed at offset '.$written);
            }
            $written += $n;
        }
    }

    /** @param resource $socket */
    private function readStatus($socket, float $deadline): string
    {
        @stream_set_blocking($socket, false);
        $data = '';
        while (microtime(true) < $deadline && strlen($data) < 1) {
            $chunk = @fread($socket, 1);
            if ($chunk !== false && $chunk !== '') {
                $data .= $chunk;

                continue;
            }
            usleep(1000);
        }

        return $data;
    }

    private function reapChild(int $pid): void
    {
        $deadline = microtime(true) + 1.0;
        while (microtime(true) < $deadline) {
            $status = null;
            $reaped = pcntl_waitpid($pid, $status, WNOHANG);
            if ($reaped === $pid) {
                self::assertSame(0, pcntl_wexitstatus($status) ?? -1, 'relay command child must exit cleanly');

                return;
            }
            if ($reaped === -1) {
                return;
            }
            usleep(5000);
        }

        @posix_kill($pid, SIGKILL);
        pcntl_waitpid($pid, $status);

        self::fail('relay command child did not exit within the deadline');
    }

    private function childExit(): never
    {
        if (extension_loaded('FFI')) {
            try {
                $libc = \FFI::cdef('void _exit(int status);', 'libc.so.6');
                $libc->_exit(0);
            } catch (\Throwable) {
                // FFI disabled or not glibc — exit normally.
            }
        }

        exit(0);
    }
}
