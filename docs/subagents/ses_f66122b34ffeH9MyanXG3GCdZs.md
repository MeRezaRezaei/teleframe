# Subagent report `ses_f66122b34ffeH9MyanXG3GCdZs`

- agent: `explore`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f66125d91ffeV4WBtFnlO6kXq3`
- title: Read service files for response shapes (@explore subagent)
- started: 2026-09-13T08:41:35Z
- messages: 5
- tokens in/out/reasoning: 67972/10365/0

---

All files read. Here is the complete report.

---

## 1. `/home/me/Documents/projects/pubg-sell.ir.worktrees/parity-mocks/app/Services/SmsService.php`
**Line count: 244 lines**

```php
<?php

namespace App\Services;

use Ipe\Sdk\SmsIrService;
use Ipe\Sdk\Exceptions\SmsException;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SmsService
{
    protected $proxyUrl = "http://100.100.7.100:10449/proxy.php";
    protected $smsHost = "sms.pubg-sell.ir";
    protected $smsIrService;

    public function __construct()
    {
        $apiKey = Config::get('secrets.sms_ir.api_key');
        $baseUri = Config::get('services.sms_ir.base_uri', 'https://api.sms.ir/v1/');
        if ($apiKey && $apiKey !== 'test-sms-ir-api-key') {
            $this->smsIrService = new SmsIrService($apiKey, $baseUri);
        }
    }

    /**
     * Send a verification code via SMS (sms.ir verify API).
     *
     * @param string $code
     * @param string $mobile
     * @param int $templateId
     * @param string $parameterName
     * @param bool $useTelegramFallback
     * @return bool
     */
    public function sendVerificationCode($code, $mobile, $templateId, $parameterName = 'VerificationCode', $useTelegramFallback = false)
    {
        // Try sms.ir verify API first
        if ($this->smsIrService) {
            try {
                $parameters = [
                    ['name' => $parameterName, 'value' => (string)$code]
                ];
                $result = $this->smsIrService->verifySend($mobile, $templateId, $parameters);
                if ($result->isSuccessful()) {
                    return true;
                }
                Log::warning("SMS.ir verifySend failed: " . $result->getMessage());
            } catch (SmsException $e) {
                Log::error("SMS.ir verifySend exception: " . $e->getMessage());
            }
        }

        // Fallback to internal proxy
        $success = $this->sendViaProxy([
            "mobile" => $mobile,
            "code" => $code,
            "templateId" => $templateId,
            "parameter" => $parameterName
        ]);

        if ($useTelegramFallback) {
            $this->sendViaTelegram($mobile, "کد ورود شما به پابجی سل: $code");
        }

        return $success;
    }

    /**
     * Send a multi-parameter SMS using sms.ir verify API.
     */
    public function sendMultiParamSms($mobile, array $params, $templateId = 53112)
    {
        if ($this->smsIrService) {
            try {
                $parameters = [];
                foreach ($params as $name => $value) {
                    $parameters[] = ['name' => $name, 'value' => (string)$value];
                }
                $result = $this->smsIrService->verifySend($mobile, $templateId, $parameters);
                if ($result->isSuccessful()) {
                    return true;
                }
                Log::warning("SMS.ir multi-param failed: " . $result->getMessage());
            } catch (SmsException $e) {
                Log::error("SMS.ir multi-param exception: " . $e->getMessage());
            }
        }

        // Fallback to proxy
        return $this->sendViaProxy([
            "mobile" => $mobile,
            "templateId" => $templateId,
            "params" => $params
        ]);
    }

    /**
     * Send general SMS messages (Bulk or single) using sms.ir API.
     *
     * @param array $mobileNumbers Array of mobile numbers
     * @param array $messages Array of messages (for like-to-like) or single message (for bulk)
     * @param bool $likeToLike If true, uses like-to-like send (each mobile gets its own message)
     * @return bool
     */
    public function sendMessages(array $mobileNumbers, array $messages, $likeToLike = false)
    {
        if (!$this->smsIrService) {
            return false;
        }

        $lineNumber = Config::get('services.sms_ir.line_number', '30005833583311');

        try {
            if ($likeToLike) {
                // Each mobile gets its own message
                $result = $this->smsIrService->likeToLikeSend($lineNumber, $messages, $mobileNumbers);
            } else {
                // Single message to all mobiles
                $messageText = is_array($messages) ? $messages[0] : $messages;
                $result = $this->smsIrService->bulkSend($lineNumber, $messageText, $mobileNumbers);
            }

            return $result->isSuccessful();
        } catch (SmsException $e) {
            Log::error("SMS.ir sendMessages error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Send SMS via internal Iranian proxy (legacy fallback).
     *
     * FALLBACK-ONLY (lane C2): this is the legacy last-resort path used when the
     * sms.ir SDK is unavailable or its call fails. It is intentionally NOT promoted
     * to a primary sender — sms.ir (verifySend / likeToLikeSend / bulkSend) is the
     * live channel and the proxy host 100.100.7.100:10449 is an internal legacy
     * service flagged as deprecated. Kept fallback-only to avoid behavioral drift;
     * do not invert the order in sendVerificationCode/sendMultiParamSms.
     */
    private function sendViaProxy(array $data)
    {
        try {
            $response = Http::withoutVerifying()
                ->withHeaders([
                    'Content-Type: application/json',
                    'Host' => $this->smsHost
                ])
                ->timeout(10)
                ->post($this->proxyUrl, $data);

            return $response->successful();
        } catch (\Exception $e) {
            Log::error("SMS Proxy Error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Send message via MadelineProto Telegram API.
     */
    public function sendViaTelegram($peer, $message)
    {
        $endpoint = env('MADELINE_URL') . '/api/message';
        
        try {
            $response = Http::post($endpoint, [
                'phone' => $peer,
                'first_name' => $peer,
                'last_name' => '',
                'message' => $message,
                'parse_mode' => 'html'
            ]);
            return $response->successful();
        } catch (\Exception $e) {
            Log::error("Telegram Dispatch Error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Send financial payout/bill notification.
     */
    public function sendFinancialNotification($type, $id, $usernameOverride = false)
    {
        $idChannel = '@wintothegod';
        $payoutChannel = '@greegrv4esg65e7867ew65t4e68t73er';
        $textAfter = "";
        $footer = "\n\nکاربر گرامی فاکتور واریز شما برای ادمین مالی ارسال شده است؛ مبلغ شما تا 24 ساعت آینده به حساب شما واریز خواهد شد.";

        if ($type == 'billsell') {
            $cla = \App\Models\clash::find($id);
            $username = $cla->numberical;
            $price = $cla->pricereg;
            $billLabel = $id;
        } elseif ($type == 'billbuy') {
            $buy = \App\Models\buy::where('row_sell', $id)->first();
            $price = $buy->pricepay;
            $username = $buy->numberical;
            $billLabel = "برگشتی $id";
            $idChannel = $payoutChannel;
        } elseif ($type == 'wallettobill') {
            $price = $id;
            $username = $usernameOverride;
            $billLabel = '(برداشت از کیف پول)';
            $idChannel = $payoutChannel;
        }

        $user = \App\Models\User::where('username', $username)->first();
        if (!$user) return false;

        $msg = "<b>{$user->cardNumber}</b>\n\n{$user->name} {$user->family} <i>{$billLabel}</i>\n\n<b>" . number_format($price) . "</b>{$textAfter}{$footer}";

        $this->sendViaTelegram($username, $msg);
        
        // Also send to admin channel
        try {
            Http::post(env('MADELINE_URL') . '/api/sendMessage', [
                'peer' => $idChannel,
                'message' => $msg,
                'parse_mode' => 'html'
            ]);
        } catch (\Exception $e) {}

        return true;
    }

    /**
     * Get SMS credit balance.
     */
    public function getCredit()
    {
        if (!$this->smsIrService) {
            return null;
        }
        try {
            $result = $this->smsIrService->getCredit();
            return $result->isSuccessful() ? $result->getData() : null;
        } catch (SmsException $e) {
            Log::error("SMS.ir getCredit error: " . $e->getMessage());
            return null;
        }
    }
}
```

---

## 2. `/home/me/Documents/projects/pubg-sell.ir.worktrees/parity-mocks/app/Services/PaymentService.php`
**Line count: 191 lines**

```php
<?php

namespace App\Services;

use App\Contracts\PaymentGatewayInterface;
use App\Enums\PaymentStatus;
use App\Models\P3\SBPayment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PaymentService implements PaymentGatewayInterface
{
    protected $merchantID = "11584453";
    protected $password = "6104320";
    protected $proxyUrl = 'https://shaparak.pubg-sell.ir/proxy.php';
    protected $bluePayProxyUrl = 'https://shaparak.pubg-sell.ir/bluepay_token.php';

    /**
     * Initiate a Saman Bank payment.
     *
     * @param int $amount Rial
     * @param string $callbackUrl
     * @return string|null HTML form or null on failure
     */
    public function initiateSamanPayment($amount, $callbackUrl)
    {
        $resNum = $this->generateUniqueResNum();

        try {
            SBPayment::create([
                'reservation_number' => $resNum,
                'amount' => $amount,
                'status' => PaymentStatus::Pending,
                'ip' => request()->ip(),
            ]);

            return $this->generateSamanForm($amount, $resNum, $callbackUrl);
        } catch (\Exception $e) {
            Log::error("Payment Initiation Error: " . $e->getMessage());
            return null;
        }
    }

    /**
     * {@inheritdoc}
     */
    public function initiate($amount, $callbackUrl)
    {
        return $this->initiateSamanPayment($amount, $callbackUrl);
    }

    /**
     * {@inheritdoc}
     */
    public function verify(array $params, $username = null)
    {
        return $this->verifySamanPayment($params, $username);
    }

    /**
     * Verify a Saman Bank payment callback.
     *
     * @param array $params [ResNum, RefNum, State, SecurePan, TRACENO]
     * @param string|null $username
     * @return array [bool $success, string $message, int $verifiedAmount]
     */
    public function verifySamanPayment(array $params, $username = null)
    {
        $resNum = $params['ResNum'] ?? '';
        $refNum = $params['RefNum'] ?? '';
        $state = $params['State'] ?? '';

        if ($state !== 'OK' || empty($resNum) || empty($refNum)) {
            return [false, "Transaction failed or cancelled. State: $state", 0];
        }

        $transaction = SBPayment::byReservationNumber($resNum);

        if (!$transaction) {
            return [false, "Transaction not found.", 0];
        }

        if ($transaction->status === PaymentStatus::Verified) {
            return [false, "tekrari", $transaction->amount];
        }

        // Verify with Bank Proxy
        $verifiedAmount = $this->callBankVerifyProxy($refNum, $this->merchantID);

        if (!is_numeric($verifiedAmount) || $verifiedAmount <= 0) {
            return [false, "Bank verification failed: $verifiedAmount", 0];
        }

        return DB::transaction(function () use ($transaction, $verifiedAmount, $params, $username) {
            $locked = SBPayment::where('id', $transaction->id)->lockForUpdate()->first();
            if ($locked->status === PaymentStatus::Verified) {
                return [false, "tekrari", $locked->amount];
            }

            $locked->update([
                'status' => PaymentStatus::Verified,
                // sb_payments.bank is NOT NULL default 'saman'; a Saman callback
                // without SecurePan must not violate the column contract.
                'bank' => $params['SecurePan'] ?? 'saman',
                'reference_number' => $params['RefNum'],
                'payload' => array_filter([
                    'TRACENO' => $params['TRACENO'] ?? null,
                    'username' => $username,
                ]),
            ]);

            if ($verifiedAmount < $transaction->amount) {
                return [false, "Paid amount ($verifiedAmount) is less than required (" . $transaction->amount . ")", $verifiedAmount];
            }

            return [true, "Payment successful", $verifiedAmount];
        });
    }

    /**
     * Initiate BluePay token request.
     */
    public function initiateBluePay($amount, $callbackUrl)
    {
        $resNum = $this->generateUniqueResNum();

        $response = Http::withoutVerifying()->post($this->bluePayProxyUrl, [
            "action" => "token",
            "TerminalId" => $this->merchantID,
            "Amount" => (int)$amount,
            "ResNum" => $resNum,
            "RedirectUrl" => $callbackUrl,
            "CellNumber" => ""
        ]);

        if ($response->successful()) {
            $data = $response->json();
            if (($data['status'] ?? 0) === 1 && !empty($data['token'])) {
                SBPayment::create([
                    'reservation_number' => $resNum,
                    'amount' => $amount,
                    'status' => PaymentStatus::Pending,
                    'ip' => request()->ip(),
                ]);
                return $data;
            }
        }

        return null;
    }

    private function generateUniqueResNum()
    {
        do {
            $resNum = substr(md5(microtime()), 0, 20);
        } while (SBPayment::where('reservation_number', $resNum)->exists());
        return $resNum;
    }

    private function generateSamanForm($amount, $resNum, $callbackUrl)
    {
        $action = 'https://sep.shaparak.ir/Payment.aspx';
        return "
            <form id='paymentForm' action='$action' method='POST'>
                <input type='hidden' name='Amount' value='$amount'>
                <input type='hidden' name='ResNum' value='$resNum'>
                <input type='hidden' name='MID' value='{$this->merchantID}'>
                <input type='hidden' name='RedirectURL' value='$callbackUrl'>
            </form>
            <script>document.getElementById('paymentForm').submit();</script>
        ";
    }

    private function callBankVerifyProxy($refNum, $merchantID)
    {
        try {
            $response = Http::withoutVerifying()
                ->withHeaders(['x-server-auth' => config('secrets.saman_proxy')])
                ->asForm()
                ->post($this->proxyUrl, [
                    'refNum' => $refNum,
                    'merchantID' => $merchantID
                ]);

            return $response->successful() ? trim($response->body()) : "Proxy Error: " . $response->status();
        } catch (\Exception $e) {
            return "Connection Error: " . $e->getMessage();
        }
    }
}
```

---

## 3. `/home/me/Documents/projects/pubg-sell.ir.worktrees/parity-mocks/app/Services/KycGatewayService.php`
**Line count: 90 lines**

```php
<?php

namespace App\Services;

use App\Contracts\KycGatewayInterface;
use Illuminate\Support\Facades\Http;

/**
 * KYC gateway transport (E2).
 *
 * Unifies the two legacy KYC transports behind one Http::withoutVerifying()
 * client so no raw curl / SSL-disabling code remains in controllers:
 *  - send()     -> proxy-first form POST (authuserController transport)
 *  - sendJson() -> direct JSON POST (legacy authuser_class transport)
 */
class KycGatewayService implements KycGatewayInterface
{
    /** @var string */
    protected $token;

    /** @var bool */
    protected $useProxy;

    /** @var string */
    protected $proxyUrl = 'http://100.100.7.100:10449/proxy.php';

    /** @var string */
    protected $apiBase = 'https://ehraz.io/api/';

    /** @var string */
    protected $proxyHost = 'ehraz.pubg-sell.ir';

    /**
     * @param string|false $token default token when not provided
     * @param bool $useProxy
     */
    public function __construct($token = false, $useProxy = true)
    {
        $this->token = $token ?: "a55fa11346d41b28cb43ad1db4350c23120f175f";
        $this->useProxy = $useProxy;
    }

    public function send(string $endpoint, array $data = [], string $method = 'POST', string $version = 'v1')
    {
        $finalUrl = $this->buildUrl($endpoint, $version);

        $headers = [
            "Authorization" => "Token " . $this->token,
            "Accept" => "application/json",
        ];

        if ($this->useProxy) {
            $headers["Host"] = $this->proxyHost;
        }

        $http = Http::withHeaders($headers)
            ->withoutVerifying()
            ->timeout(30);

        $response = $method === 'GET'
            ? $http->get($finalUrl, $data)
            : $http->post($finalUrl, $data);

        return json_decode($response->body());
    }

    public function sendJson(string $endpoint, array $data, string $version = 'v1')
    {
        $finalUrl = $this->apiBase . $version . $endpoint;

        $response = Http::withHeaders([
            "Authorization" => "Token " . $this->token,
            "Content-Type" => "application/json",
        ])->withoutVerifying()
            ->timeout(30)
            ->withBody(json_encode($data), 'application/json')
            ->post($finalUrl);

        return json_decode($response->body());
    }

    private function buildUrl(string $endpoint, string $version): string
    {
        $targetEndpoint = $version . $endpoint;

        return $this->useProxy
            ? $this->proxyUrl . "?endpoint=" . urlencode($targetEndpoint)
            : $this->apiBase . $targetEndpoint;
    }
}
```

---

## 4. `/home/me/Documents/projects/pubg-sell.ir.worktrees/parity-mocks/app/Services/GamePromoClient.php`
**Line count: 55 lines**

```php
<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

/**
 * Collapsed Http client for api.gamepromo.io — replaces the four legacy
 * sendPostRequest* curl variants (webshare-rotate / without-proxy /
 * free-proxylist / dead ProxyList-loop) behind one code path. An optional
 * Guzzle proxy URL is the only difference between the legacy modes.
 */
class GamePromoClient
{
    public const BURST_BASE = 'https://api.gamepromo.io';

    public function registerEvent(array $data, string $clientToken, ?string $proxy = null): ?array
    {
        return $this->post('/promo/register-event', $data, $clientToken, $proxy);
    }

    public function loginClient(array $data, ?string $proxy = null): ?array
    {
        return $this->post('/promo/login-client', $data, null, $proxy);
    }

    public function createCode(array $data, string $clientToken, ?string $proxy = null): ?array
    {
        return $this->post('/promo/create-code', $data, $clientToken, $proxy);
    }

    public function post(string $path, array $data, ?string $clientToken = null, ?string $proxy = null): ?array
    {
        return $this->send($path, $data, $clientToken, $proxy);
    }

    private function send(string $path, array $data, ?string $clientToken, ?string $proxy): ?array
    {
        $request = Http::withHeaders(['Content-Type' => 'application/json']);

        if ($clientToken !== null) {
            $request = $request->withToken($clientToken);
        }

        if ($proxy !== null) {
            $request = $request->withOptions(['proxy' => $proxy]);
        }

        try {
            return $request->post(self::BURST_BASE . $path, $data)->json();
        } catch (\Throwable $exception) {
            return null;
        }
    }
}
```

---

## 5. `/home/me/Documents/projects/pubg-sell.ir.worktrees/parity-mocks/app/Services/ProxyPool.php`
**Line count: 128 lines**

```php
<?php

namespace App\Services;

use App\Models\hamsterkey\proxylist as Proxylist;
use Illuminate\Support\Facades\Http;

/**
 * Proxy source for the hamster promo farm — replaces the legacy
 * check_webshare / check_webshare_old curl blocks (Http::withToken) and the
 * free-proxylist / webshare-rotate selection logic behind one facade.
 */
class ProxyPool
{
    public const WEBSHARE_LIST_URL = 'https://proxy.webshare.io/api/v2/proxy/list/?mode=direct';

    /**
     * Truncate the pool and re-fetch every WEBSHARE key (modern flow).
     * Returns the number of proxies persisted, in response order.
     */
    public function refresh(): int
    {
        Proxylist::truncate();

        $all = [];
        foreach ($this->apiKeys() as $apiKey) {
            $response = Http::withToken($apiKey, 'Token')->get(self::WEBSHARE_LIST_URL);
            if ($response->failed()) {
                throw new \Exception('Failed to fetch the data from API');
            }
            $data = $response->json();
            if (!isset($data['results'])) {
                throw new \Exception("No 'results' key in the API response for API key: " . $apiKey);
            }
            $all = array_merge($all, $data['results']);
        }

        $saved = 0;
        foreach ($all as $proxy) {
            if (isset($proxy['proxy_address']) && isset($proxy['port'])) {
                $row = new Proxylist();
                $row->url = $proxy['proxy_address'] . ':' . $proxy['port'];
                $row->username = $proxy['username'] ?? null;
                $row->password = $proxy['password'] ?? null;
                $row->save();
                $saved++;
            }
        }

        return $saved;
    }

    /**
     * Legacy single-key webshare refresh (url persisted without credentials).
     */
    public function refreshLegacy(): int
    {
        Proxylist::truncate();

        $response = Http::withToken(
            config('secrets.webshare.legacy_key', 'test-webshare-key'),
            'Token'
        )->get(self::WEBSHARE_LIST_URL);
        $proxies = $response->json()['results'];

        $saved = 0;
        foreach ($proxies as $proxy) {
            $row = new Proxylist();
            $row->url = $proxy['proxy_address'] . ':' . $proxy['port'];
            $row->save();
            $saved++;
        }

        return $saved;
    }

    /**
     * Pool proxies in DB insertion order (the order the legacy loop iterates).
     */
    public function rotationOrder(): array
    {
        return Proxylist::pluck('url')->all();
    }

    public function exists(): bool
    {
        return Proxylist::exists();
    }

    public function random(): ?Proxylist
    {
        return Proxylist::inRandomOrder()->first();
    }

    /**
     * Guzzle proxy URL for a legacy proxy mode:
     * true -> webshare rotating proxy, 'free' -> random pool row, else null.
     */
    public function proxyFor($iswithproxy): ?string
    {
        if ($iswithproxy === true) {
            return $this->webshareRotateProxy();
        }

        if ($iswithproxy === 'free') {
            $proxy = $this->random();

            return $proxy !== null ? $this->proxyUrl($proxy) : null;
        }

        return null;
    }

    public function webshareRotateProxy(): string
    {
        return 'http://' . config('secrets.webshare.rotate_auth', 'test-user:test-pass') . '@p.webshare.io:80';
    }

    public function proxyUrl(Proxylist $proxy): string
    {
        return 'http://' . ($proxy->username ?? '') . ':' . ($proxy->password ?? '') . '@' . $proxy->url;
    }

    private function apiKeys(): array
    {
        return array_values(array_filter(config('secrets.webshare.keys', [])));
    }
}
```

---

## 6. `/home/me/Documents/projects/pubg-sell.ir.worktrees/parity-mocks/app/Services/Finance/FinanceReport.php`
**Line count: N/A — FILE DOES NOT EXIST**

The file does not exist in the `parity-mocks` worktree. I verified this three ways:
- Read attempt returned "File not found"
- Glob for `**/*FinanceReport*` under `app/Services` returned no matches
- `ls` of `app/Services/` shows **no `Finance` directory at all** (`ls: cannot access '.../app/Services/Finance': No such file or directory`)

Note: the `app/Services` directory does contain a related file, `AdminFinancialService.php` (which is imported by `NotificationController` below), but there is no `Finance/FinanceReport.php` in this worktree.

---

## 7. `/home/me/Documents/projects/pubg-sell.ir.worktrees/parity-mocks/app/Http/Controllers/Admin/NotificationController.php`
**Line count: 263 lines**

```php
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\MadeLine;
use App\Http\Requests\Admin\SendPMSellRequest;
use App\Models\buy;
use App\Models\clash;
use App\Models\User;
use App\Services\AdminFinancialService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

/**
 * Admin panel — notifications: PM/SMS sends, Telegram listing refresh,
 * Madeline (group) facade calls and bill receipts.
 *
 * Moved verbatim from AdminPanelController (lane F split, behavior-preserving),
 * except:
 *   - sendPMSell's billcopy_w branch now credits the E service directly
 *     (AdminFinancialService::creditUser) instead of walletController::cpuadmin —
 *     same observable behavior, no PHP-8.3 static-call fatal.
 *   - self::logsAdmin -> AuthController::logsAdmin (static audit-log home).
 *
 * triggerMadeline is FROZEN byte-identical to the integration tip (fixture
 * tests/Feature/fixtures/triggerMadeline_body.txt); do not touch its body.
 */
class NotificationController extends Controller
{
    /**
     * Business data: the reachable noevalsend channel map for sendPMSell.
     * VERIFIED at integration tip = 8 branches / 9 values (billsell + billbuy
     * share branch 5). The sendPMSell body keeps the literal elseif conditions
     * (frozen — AdminParityTest asserts the branch count), this constant only
     * DOCUMENTS the map. Canonical config key requested via contracts/f-needs.md
     * (config('admin.notifications.send_channels')) — P0-owned.
     */
    public const NOEVALSEND_BRANCHES = [
        'rowbuytel',
        'rowaccount',
        'rowaccountonline',
        'rowaccountvideo',
        'billsell',
        'billbuy',
        'billcopy_w',
        'saveandsendhi',
        'sendyoutube',
    ];

    protected $financial;

    public function __construct(AdminFinancialService $financial)
    {
        $this->financial = $financial;
    }

    /**
     * FROZEN (integration tip): manually trigger Madeline group action.
     * The full method text must stay byte-identical to
     * tests/Feature/fixtures/triggerMadeline_body.txt — validated by
     * AdminParityTest::test_triggermadeline_body_is_byte_identical_to_integration_tip.
     */
    public function triggerMadeline(Request $reg)
    {
        $madeline = new MadeLine();
        if ($reg->noevalsend == 'creategroup') {
            $req = new Request(['numberbuyer' => $reg->valsend, 'numbersaller' => $reg->numbersallers, 'numberrow' => $reg->idagahi, 'auth' => config('secrets.madeline_auth')]);
            return $madeline->UltimateFunction($req);
        }
        return 'Invalid action';
    }

    /**
     * Recreate Madeline group.
     */
    public function recreateGroup(Request $reg)
    {
        $madeline = new MadeLine();
        $internalReq = new Request([
            'numberbuyer' => $reg->numberbuyer,
            'numbersaller' => $reg->numbersaller,
            'numberrow' => $reg->numberrow,
            'auth' => config('secrets.madeline_auth'),
            'kindof' => $reg->kindof
        ]);
        return $madeline->UltimateFunction($internalReq);
    }

    /**
     * Send video reminder SMS.
     */
    public function sendVideoReminderSMS($num1, $num2)
    {
        $count = 0;
        $clashes = clash::with('user:username,auth')->whereBetween('id', [$num1, $num2])
            ->where(['ss' => 'no', 'video' => null])
            ->get();

        foreach ($clashes as $cla) {
            app(\App\Services\SmsService::class)->sendVerificationCode($cla->id, $cla->numberical, '38229', 'coderow');
            $count++;
        }
        
        return $count;
    }

    /**
     * L4: legacy adminController::sendpmsell — 8-branch admin send.
     * ex-createinput telgram (deleted 03ecd46c) -> ListingTelegramService::post; sms() -> SmsService;
     * pmbilltopay preserved below; saveandsendhi via MADELINE_URL/api/message.
     * die('...') becomes return '...' (same body).
     */
    public function sendPMSell(SendPMSellRequest $reg)
    {
        try {
            if (isset($reg->noevalsend) && isset($reg->valsend) && $reg->noevalsend == 'rowbuytel') {
                try {
                    $clash = clash::find($reg->valsend);
                    if ($clash) {
                        app(\App\Services\ListingTelegramService::class)->post($clash, true, null, $reg->input('var_infor', []));
                    }
                    AuthController::logsAdmin($reg->valsend, 'Send Account To Tell');
                    return 'Seccess Tel';
                } catch (\Exception $error) {
                    return response($error->getMessage(), 500);
                }
            } elseif (isset($reg->noevalsend) && isset($reg->valsend) && $reg->noevalsend == 'rowaccount') {
                $cla = clash::where(['id' => $reg->valsend])->select('numberical')->first();
                if ($cla) {
                    app(\App\Services\SmsService::class)->sendVerificationCode($reg->valsend, $cla->numberical, '38118', 'coderow');
                }
                AuthController::logsAdmin($reg->valsend, 'Send PM Sell');
                return 'Seccess Sell';
            } elseif (isset($reg->noevalsend) && isset($reg->valsend) && $reg->noevalsend == 'rowaccountonline') {
                $cla = clash::where(['id' => $reg->valsend])->select('numberical')->first();
                if ($cla) {
                    app(\App\Services\SmsService::class)->sendVerificationCode($reg->valsend, $cla->numberical, '40212', 'coderow');
                }
                AuthController::logsAdmin($reg->valsend, 'Send PM Online');
                return 'Seccess Online';
            } elseif (isset($reg->noevalsend) && isset($reg->valsend) && $reg->noevalsend == 'rowaccountvideo') {
                $cla = clash::where(['id' => $reg->valsend])->select('numberical')->first();
                if ($cla) {
                    app(\App\Services\SmsService::class)->sendVerificationCode($reg->valsend, $cla->numberical, '38229', 'coderow');
                }
                AuthController::logsAdmin($reg->valsend, 'Send PM Video');
                return 'Seccess Video';
            } elseif (isset($reg->noevalsend) && isset($reg->valsend) && ($reg->noevalsend == 'billsell' || $reg->noevalsend == 'billbuy')) {
                self::pmBillToPay($reg->noevalsend, $reg->valsend);
                return 'Seccess Send Bill';
            } elseif (isset($reg->noevalsend) && isset($reg->valsend) && $reg->noevalsend == 'billcopy_w') {
                $cla = clash::where(['id' => $reg->valsend])->select('numberical', 'pricereg')->first();
                $varInfor = $reg->input('var_infor', []);
                if (($varInfor['feeselleroff'] ?? null) == 'yes') {
                    $darsadofffee = 0;
                } else {
                    $darsadofffee = 7;
                }
                if ($cla) {
                    $price = $cla->pricereg - (($cla->pricereg * $darsadofffee) / 100);
                    // 000-quirk preserved: truncate last 3 digits, append 000
                    $price = (int) (substr((int) $price, 0, -3) . '000');
                    // E service direct (was: (new walletController($afs))->cpuadmin(...)):
                    // same user-hostile `noe=true` credit; 'User not found' result was discarded anyway.
                    $user = User::where('username', $cla->numberical)->first();
                    if ($user) {
                        $this->financial->creditUser($user, (int) $price, 'بابت فروشنده آگهی ' . $reg->valsend);
                    }
                }
                return 'Seccess Send Bill';
            } elseif (isset($reg->noevalsend) && isset($reg->valsend) && $reg->noevalsend == 'saveandsendhi') {
                $cla = clash::where(['id' => $reg->valsend])->select('numberical')->first();
                if ($cla) {
                    $arr = [
                        'phone' => $cla->numberical,
                        'first_name' => 'فروشنده ' . $reg->valsend,
                        'last_name' => '+',
                        'message' => 'سلام وقت بخیر',
                        'parse_mode' => 'html',
                    ];
                    $endpoint = env('MADELINE_URL') . '/api/message';
                    try {
                        Http::withHeaders(['Content-Type' => 'application/json', 'Accept' => 'application/json'])->post($endpoint, $arr);
                    } catch (\Exception $e) {
                    }
                }
                AuthController::logsAdmin($reg->valsend, 'Save & Send Hi');
                return 'Seccess Save & Send Hi';
            } elseif (isset($reg->noevalsend) && isset($reg->valsend) && $reg->noevalsend == 'sendyoutube') {
                $cla = clash::where(['id' => $reg->valsend])->first();
                if ($cla && class_exists(\Dawson\Youtube\Facades\Youtube::class)) {
                    $url = '/ott/video/' . $cla->video;
                    try {
                        \Dawson\Youtube\Facades\Youtube::upload($url, [
                            'title' => "ویدیو اکانت $cla->account با شماره آگهی $cla->id",
                            'description' => ($cla->comment ?? '') . "\n\nخرید و فروش اکانت پابجی و کالاف پابجی سل",
                        ]);
                    } catch (\Exception $e) {
                    }
                }
                AuthController::logsAdmin($reg->valsend, 'Send Youtube');
                return 'Seccess Youtube';
            }
            return 'Not Selected';
        } catch (\Exception $error) {
            return response($error->getMessage(), 500);
        }
    }

    /**
     * L4: legacy adminController::pmbilltopay — bill receipt message via Madeline HTTP.
     * MadelineOutbox did not exist in current tree; direct Http preserved. 000-quirk preserved.
     */
    public static function pmBillToPay($noe, $id, $numberphone = false)
    {
        $noebill = $username = $idchannel = '@wintothegod';
        $textafterbill = '';
        $afterbill = '<br><br>کاربر گرامی فاکتور واریز شما برای ادمین مالی ارسال شده است؛ مبلغ شما تا 24 ساعت آینده به حساب شما واریز خواهد شد.';
        if ($noe == 'billsell') {
            $cla = clash::where(['id' => $id])->select('numberical', 'pricereg')->first();
            if (!$cla) {
                return;
            }
            $username = $cla->numberical;
            if ((request()->input('var_infor.feeselleroff')) == 'yes') {
                $textafterbill = "\n\n<b>کارمزد کسر نمی شود</b>";
            }
        } elseif ($noe == 'billbuy') {
            $cla = buy::where(['row_sell' => $id])->select('numberical', 'price', 'pricepay')->first();
            if (!$cla) {
                return;
            }
            $price = $cla->pricepay;
            $noebill = "برگشتی $id";
            $username = $cla->numberical;
            $idchannel = '@greegrv4esg65e7867ew65t4e68t73er';
        } elseif ($noe == 'wallettobill') {
            $price = $id;
            $noebill = '(برداشت از کیف پول)';
            $username = $numberphone;
            $idchannel = '@greegrv4esg65e7867ew65t4e68t73er';
        }
        $user = User::where(['username' => $username])->select('username', 'name', 'family', 'cardNumber', 'darsad')->first();
        if ($noe == 'billsell') {
            $darsadofffee = (request()->input('var_infor.feeselleroff') == 'yes') ? 0 : ($user->darsad ?? 7);
            $price = $cla->pricereg - (($cla->pricereg * $darsadofffee) / 100);
            $price = (int) (substr((int) $price, 0, -3) . '000');
            $noebill = $id;
        }
        $msg = "<b>{$user->cardNumber}</b>\n\n{$user->name} {$user->family} <i>$noebill</i>\n\n<b>$price</b>$textafterbill$afterbill";
        try {
            $arr = ['phone' => $username, 'first_name' => $user->name, 'last_name' => $user->family, 'message' => $msg, 'parse_mode' => 'html'];
            Http::withHeaders(['Content-Type' => 'application/json', 'Accept' => 'application/json'])->post(env('MADELINE_URL') . '/api/message', $arr);
        } catch (\Exception $e) {
        }
        try {
            $arr = ['peer' => $idchannel, 'message' => $msg, 'parse_mode' => 'html'];
            Http::withHeaders(['Content-Type' => 'application/json', 'Accept' => 'application/json'])->post(env('MADELINE_URL') . '/api/sendMessage', $arr);
        } catch (\Exception $e) {
        }
    }
}
```

---

## Summary

| # | File | Status | Lines |
|---|------|--------|-------|
| 1 | `app/Services/SmsService.php` | EXISTS | 244 |
| 2 | `app/Services/PaymentService.php` | EXISTS | 191 |
| 3 | `app/Services/KycGatewayService.php` | EXISTS | 90 |
| 4 | `app/Services/GamePromoClient.php` | EXISTS | 55 |
| 5 | `app/Services/ProxyPool.php` | EXISTS | 128 |
| 6 | `app/Services/Finance/FinanceReport.php` | **DOES NOT EXIST** — the `app/Services/Finance/` directory itself is absent from this worktree | N/A |
| 7 | `app/Http/Controllers/Admin/NotificationController.php` | EXISTS | 263 |

All paths are relative to the worktree root `/home/me/Documents/projects/pubg-sell.ir.worktrees/parity-mocks/`.
