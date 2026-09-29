<?php

declare(strict_types=1);

namespace MeRezaRezaei\Teleframe\Tests\Bot;

use Illuminate\Http\Client\Factory;
use MeRezaRezaei\Teleframe\Bot\Services\BotClient;
use MeRezaRezaei\Teleframe\Core\Exceptions\TelegramException;
use PHPUnit\Framework\TestCase;

/**
 * AN EMPTY RESPONSE BODY IS NOT A DELIVERED MESSAGE.
 *
 * `BotClient::call()` reported `ok => true` with a synthetic `bot_result`
 * whenever the response body was empty. Laravel's HTTP client does not throw on
 * 5xx, so a gateway 502, a proxy hop that returned nothing, or a TLS read
 * truncated mid-response all arrived with an empty body — and every one of them
 * was reported to the host as a success.
 *
 * The consequences were not cosmetic. `sendMessage` told a caller their message
 * was sent when nothing was delivered, and `UpdatePollerService::pollBot()`
 * advanced its `offset` past an update it never received, so a single 502 could
 * silently drop one update from a bot's whole stream.
 *
 * Telegram answers 200 with a JSON body for every real call, so an empty body
 * on a non-2xx is never a success.
 */
final class BotClientEmptyBodyTest extends TestCase
{
    private const TOKEN = '12345';

    private const SEND = 'https://api.telegram.org/bot12345/sendMessage';

    public function test_a_502_with_an_empty_body_is_not_reported_as_success(): void
    {
        $http = new Factory;
        $http->fake([self::SEND => $http->response('', 502)]);

        $bot = new BotClient(self::TOKEN, http: $http);

        $this->expectException(TelegramException::class);
        $this->expectExceptionMessageMatches('/\[502\]/');

        $bot->sendMessage('@channel', 'this will not be delivered');
    }

    public function test_a_200_with_an_empty_body_still_reports_success(): void
    {
        // The honest reading of the original intent: some deployments answer 200
        // with an empty body, and that must keep working. Gating on the STATUS,
        // not on the body alone, is what separates the two cases — which is why
        // the fix does not simply delete the branch.
        $http = new Factory;
        $http->fake([self::SEND => $http->response('', 200)]);

        $bot = new BotClient(self::TOKEN, http: $http);
        $result = $bot->sendMessage('@channel', 'accepted by the gateway');

        $this->assertTrue($result['ok']);
        $this->assertSame('bot_result', $result['result']['_']);
    }

    public function test_a_normal_200_with_a_body_is_unaffected(): void
    {
        $http = new Factory;
        $http->fake([
            self::SEND => $http->response(
                ['ok' => true, 'result' => ['message_id' => 7]],
                200,
            ),
        ]);

        $bot = new BotClient(self::TOKEN, http: $http);
        $result = $bot->sendMessage('@channel', 'hello');

        $this->assertTrue($result['ok']);
        $this->assertSame(7, $result['result']['message_id']);
    }

    public function test_a_401_still_reports_its_own_code_for_the_poller_to_act_on(): void
    {
        // The terminal-401 policy added to the poller depends on the real code
        // surviving to the exception. Check the seam still carries it.
        $http = new Factory;
        $http->fake([
            self::SEND => $http->response(
                ['ok' => false, 'error_code' => 401, 'description' => 'Unauthorized'],
                401,
            ),
        ]);

        $bot = new BotClient(self::TOKEN, http: $http);

        try {
            $bot->sendMessage('@channel', 'nope');
            $this->fail('a 401 must not be reported as success');
        } catch (TelegramException $e) {
            $this->assertSame(401, $e->getCode(), 'the poller keys its terminal decision off this code');
        }
    }
}
