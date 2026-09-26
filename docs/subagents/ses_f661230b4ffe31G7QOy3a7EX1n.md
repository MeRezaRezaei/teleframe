# Subagent report `ses_f661230b4ffe31G7QOy3a7EX1n`

- agent: `explore`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f66125d91ffeV4WBtFnlO6kXq3`
- title: Read existing test patterns (@explore subagent)
- started: 2026-09-13T08:41:34Z
- messages: 3
- tokens in/out/reasoning: 74215/24172/0

---

Here is the complete report for all 10 requested files.

---

## 1. `/home/me/Documents/projects/pubg-sell.ir.worktrees/parity-mocks/tests/Feature/CpuSplitParityTest.php`

**Line count: 456**

```php
<?php

namespace Tests\Feature;

use App\Http\Controllers\Auth\UserLoginController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\SmsBulkController;
use App\Http\Requests\LoginKeyRequest;
use App\Http\Requests\LoginUserRequest;
use App\Http\Requests\LoginUserSep2Request;
use App\Enums\ListingStatus;
use App\Models\P3\Listing;
use App\Models\User;
use App\Services\IpBlockService;
use App\Services\LegacyInputService;
use App\Services\SitemapService;
use App\Services\SmsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Hash;
use Mockery;
use Tests\TestCase;

/**
 * Lane B (cpu monolith) split parity tests.
 *
 * Snapshot + independent-oracle tests for the four extracted clusters
 * (sitemap, media/watermark, SMS-bulk delegation, login helpers).
 * The sitemap fixture is the byte-exact legacy output of
 * cpuController::createsitemap() for host https://example.test.
 */
class CpuSplitParityTest extends TestCase
{
    use RefreshDatabase;

    // ---- sitemap ----

    /** @test */
    public function sitemap_service_build_matches_legacy_xml_snapshot()
    {
        // P3 cutover: SitemapService reads P3\Listing on the per-process clean
        // DB. Other tests in the same process may have seeded clean listings
        // (e.g. AccountPurchaseTest), so wipe to a pristine state before the
        // byte-exact snapshot comparison.
        $this->wipeCleanListings();

        $fixture = file_get_contents(__DIR__ . '/../Fixtures/cpu/sitemap-snapshot-example.test.xml');
        $this->assertNotFalse($fixture);

        $xml = app(SitemapService::class)->build('example.test');

        // snapshot: byte-for-byte identical to the legacy createsitemap output
        $this->assertSame($fixture, $xml);
        // frozen hash of the same snapshot
        $this->assertSame('dfaee5172980c9663d514494a131ec7bbef81bb9', sha1($xml));

        // independent oracles — structure, literals, fixed pagination volumes
        $this->assertSame(1227, substr_count($xml, '<url>'));
        $this->assertSame(1, substr_count($xml, '<loc>https://example.test</loc>'));
        $this->assertSame(1, substr_count($xml, '<loc>https://example.test/sell?a=p</loc>'));
        $this->assertSame(1, substr_count($xml, '<loc>https://example.test/?page=0</loc>'));
        $this->assertSame(1, substr_count($xml, '<loc>https://example.test/buy?page=0</loc>'));
        $this->assertSame(1, substr_count($xml, '<loc>https://example.test/sold?page=1132</loc>'));
        $this->assertStringContainsString('<priority>1.00</priority>', $xml);
        $this->assertStringContainsString('<priority>0.64</priority>', $xml);
        $this->assertStringContainsString(
            '<lastmod>2023-05-14T20:50:40+00:00</lastmod>',
            $xml
        );
        $this->assertStringStartsWith("<?xml version='1.0' encoding='UTF-8'?>", $xml);
        $this->assertStringEndsWith('</urlset>', $xml);
    }

    /** @test */
    public function sitemap_service_appends_live_clash_rows()
    {
        $this->wipeCleanListings();

        $one = Listing::factory()->create(['id' => 1001, 'status' => ListingStatus::Active]);
        $two = Listing::factory()->create(['id' => 2002, 'status' => ListingStatus::Active]);
        $banned = Listing::factory()->create(['id' => 3003, 'status' => ListingStatus::Banned]);

        $xml = app(SitemapService::class)->build('example.test');

        $this->assertSame(1229, substr_count($xml, '<url>'));
        $this->assertStringContainsString('<loc>https://example.test/r/' . $one->id . '</loc>', $xml);
        $this->assertStringContainsString('<loc>https://example.test/r/' . $two->id . '</loc>', $xml);
        // legacy quirk: banned rows are excluded from the sitemap
        $this->assertStringNotContainsString('<loc>https://example.test/r/' . $banned->id . '</loc>', $xml);
    }

    // ---- controller surface (routes move via contract; facades stay until MERGE) ----

    /** @test */
    public function new_b_controllers_are_instantiables()
    {
        $this->assertInstanceOf(SitemapService::class, app(SitemapService::class));
        $this->assertInstanceOf(SitemapController::class, app(SitemapController::class));
        $this->assertInstanceOf(MediaController::class, app(MediaController::class));
        $this->assertInstanceOf(SmsBulkController::class, app(SmsBulkController::class));
    }

    // ---- media / watermark ----

    /** @test */
    public function watrmarkchanger_apply_watermark_matches_image_snapshot()
    {
        $dir = sys_get_temp_dir() . '/cpu-parity-wm-' . uniqid();
        mkdir($dir, 0777, true);

        try {
            // deterministic source: 600x300 solid green
            \Intervention\Image\Facades\Image::canvas(600, 300, '#00a000')->save($dir . '/t1.jpg');
            // watermarks: red (wm3, used on the resized 'n' image) and blue (wm2, main)
            \Intervention\Image\Facades\Image::canvas(120, 40, '#ff0000')->save($dir . '/watermark3.png');
            \Intervention\Image\Facades\Image::canvas(120, 40, '#0000ff')->save($dir . '/watermark2.png');

            $media = app(MediaController::class);
            $this->assertTrue($media->applyWatermark('t1', 'sellclasher', $dir . '/', $dir . '/'));

            // independent oracles — dimensions + jpeg magic + watermark pixels
            foreach (['t1.jpg', 't1n.jpg'] as $file) {
                $this->assertFileExists($dir . '/' . $file);
                $this->assertSame('image/jpeg', mime_content_type($dir . '/' . $file));
                $this->assertSame(
                    "\xff\xd8",
                    substr(file_get_contents($dir . '/' . $file), 0, 2),
                    $file . ' starts with jpeg magic'
                );
            }

            [$wMain, $hMain] = getimagesize($dir . '/t1.jpg');
            [$wN, $hN] = getimagesize($dir . '/t1n.jpg');

            // sellclasher variant is resized to 400x163, main keeps source size
            $this->assertSame([600, 300], [$wMain, $hMain]);
            $this->assertSame([400, 163], [$wN, $hN]);

            // snapshot: frozen hashes of the legacy-equivalent outputs
            $this->assertSame('335c37e705c1ea8e27cc76d2d54340de7209abfb', sha1_file($dir . '/t1n.jpg'));
            $this->assertSame('6bc0ba5fa01b0d95e5a46f94ea7e2f298295223e', sha1_file($dir . '/t1.jpg'));
            $this->assertNotSame(sha1_file($dir . '/t1n.jpg'), sha1_file($dir . '/t1.jpg'));

            // watermark pixels: n is red-wm3, main is blue-wm2 at (30,30)
            $this->assertPixelDominant($dir . '/t1n.jpg', 'red');
            $this->assertPixelDominant($dir . '/t1.jpg', 'blue');
        } finally {
            foreach (glob($dir . '/*') ?: [] as $f) {
                unlink($f);
            }
            rmdir($dir);
        }
    }

    /** @test */
    public function watrmarkchanger_non_sellclasher_uses_300x553()
    {
        $dir = sys_get_temp_dir() . '/cpu-parity-wm-' . uniqid();
        mkdir($dir, 0777, true);

        try {
            \Intervention\Image\Facades\Image::canvas(600, 300, '#00a000')->save($dir . '/t2.jpg');
            \Intervention\Image\Facades\Image::canvas(120, 40, '#ff0000')->save($dir . '/watermark3.png');
            \Intervention\Image\Facades\Image::canvas(120, 40, '#0000ff')->save($dir . '/watermark2.png');

            $media = app(MediaController::class);
            $this->assertTrue($media->applyWatermark('t2', 'callof', $dir . '/', $dir . '/'));

            [$wN, $hN] = getimagesize($dir . '/t2n.jpg');
            $this->assertSame([300, 553], [$wN, $hN]);
        } finally {
            foreach (glob($dir . '/*') ?: [] as $f) {
                unlink($f);
            }
            rmdir($dir);
        }
    }

    /** @test */
    public function watrmarkchanger_missing_source_is_noop()
    {
        $dir = sys_get_temp_dir() . '/cpu-parity-wm-' . uniqid();
        mkdir($dir, 0777, true);

        try {
            $media = app(MediaController::class);
            $this->assertFalse($media->applyWatermark('ghost', 'callof', $dir . '/', $dir . '/'));
            $this->assertFileDoesNotExist($dir . '/ghostn.jpg');
            $this->assertFileDoesNotExist($dir . '/ghost.jpg');
        } finally {
            rmdir($dir);
        }
    }

    // ---- SMS bulk delegation ----

    /** @test */
    public function sms_bulk_send_delegates_to_sms_service_not_raw_curl()
    {
        // prove delegation: SmsService receives the like-to-like call and no
        // outbound HTTP happens (legacy sent to api.sms.ir via raw curl).
        Http::fake();

        $sms = Mockery::mock(SmsService::class);
        $sms->shouldReceive('sendMessages')
            ->once()
            ->with(['09122223333', '09124445555'], ['payload one', 'payload two'], true)
            ->andReturn(true);
        $this->app->instance(SmsService::class, $sms);

        $bulk = app(SmsBulkController::class);
        $result = $bulk->sendSmsRequest(['09122223333', '09124445555'], ['payload one', 'payload two']);

        $this->assertTrue($result);
        Http::assertNothingSent();
    }

    // ---- login helpers (B5) ----

    /** @test */
    public function user_login_controller_is_instantiable()
    {
        $this->assertInstanceOf(UserLoginController::class, app(UserLoginController::class));
    }

    /** @test */
    public function login_user_request_rejects_invalid_phone()
    {
        $request = new LoginUserRequest();
        $request->merge(['username' => '12345']);
        $validator = \Illuminate\Support\Facades\Validator::make(
            $request->all(),
            $request->rules()
        );
        $this->assertTrue($validator->fails());
    }

    /** @test */
    public function login_user_request_accepts_valid_iranian_phone()
    {
        $request = new LoginUserRequest();
        $request->merge(['username' => '09123456789']);
        $validator = \Illuminate\Support\Facades\Validator::make(
            $request->all(),
            $request->rules()
        );
        $this->assertFalse($validator->fails());
    }

    /** @test */
    public function login_user_sep2_request_requires_password()
    {
        $request = new LoginUserSep2Request();
        $request->merge(['username' => '09123456789']);
        $validator = \Illuminate\Support\Facades\Validator::make(
            $request->all(),
            $request->rules()
        );
        $this->assertTrue($validator->fails());
    }

    /** @test */
    public function login_key_request_requires_all_fields()
    {
        $request = new LoginKeyRequest();
        $request->merge(['id' => '1', 'username' => '09123456789']);
        $validator = \Illuminate\Support\Facades\Validator::make(
            $request->all(),
            $request->rules()
        );
        $this->assertTrue($validator->fails());
    }

    /** @test */
    public function getuserauth_returns_true_for_auth_user()
    {
        // Shim column if missing (contracts/b-needs.md: P0 adds columns)
        if (!\Schema::hasColumn('users', 'auth')) {
            \Schema::table('users', function ($t) {
                $t->string('auth')->default('false');
            });
        }

        User::factory()->create(['username' => '09121111111', 'auth' => 'true']);
        $this->assertTrue(UserLoginController::getuserauth('09121111111'));
    }

    /** @test */
    public function getuserauth_returns_false_for_non_auth_user()
    {
        if (!\Schema::hasColumn('users', 'auth')) {
            \Schema::table('users', function ($t) {
                $t->string('auth')->default('false');
            });
        }

        User::factory()->create(['username' => '09122222222', 'auth' => 'false']);
        $this->assertFalse(UserLoginController::getuserauth('09122222222'));
    }

    /** @test */
    public function getuserauth_returns_false_for_unknown_user()
    {
        $this->assertFalse(UserLoginController::getuserauth('09999999999'));
    }

    /** @test */
    public function getuserrank_returns_darsad_for_user()
    {
        if (!\Schema::hasColumn('users', 'darsad')) {
            \Schema::table('users', function ($t) {
                $t->integer('darsad')->default(0);
            });
        }

        User::factory()->create(['username' => '09123333333', 'darsad' => 15]);
        $this->assertEquals(15, UserLoginController::getuserrank('09123333333'));
    }

    /** @test */
    public function getuserrank_returns_null_for_unknown_user()
    {
        $this->assertNull(UserLoginController::getuserrank('09999999999'));
    }

    /**
     * loginuser() terminates with die('okey') by design; die() kills the PHPUnit
     * process, so this flow cannot run in-process. Validated via M3 smoke paths
     * over live HTTP instead. See phpunit.xml legacy-die-flow exclusion.
     *
     * @group legacy-die-flow
     * @test
     */
    public function loginuser_already_authenticated_returns_okey()
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $controller = app(UserLoginController::class);
        $request = Request::create('/loginuser_RTDJegs', 'POST', ['username' => '09123456789']);

        ob_start();
        try {
            $controller->loginuser($request);
        } catch (\Throwable $e) {
            // die() throws in testing
        }
        $output = ob_get_clean();

        $this->assertStringContainsString('okey', $output);
    }

    /**
     * Same die()-terminated flow as above; excluded from in-process runs.
     *
     * @group legacy-die-flow
     * @test
     */
    public function loginuser_invalid_phone_returns_persian_error()
    {
        $controller = app(UserLoginController::class);
        $request = Request::create('/loginuser_RTDJegs', 'POST', ['username' => '12345']);

        ob_start();
        try {
            $controller->loginuser($request);
        } catch (\Throwable $e) {
        }
        $output = ob_get_clean();

        $this->assertStringContainsString('نامعتبر', $output);
    }

    /**
     * Ends with die('okoksep1'); die() kills PHPUnit, so it runs only as a
     * smoke over live HTTP. DB assertions moved to smoke-path gate.
     *
     * @group legacy-die-flow
     * @test
     */
    public function loginuser_new_user_creates_account_and_sends_sms()
    {
        if (!\Schema::hasColumn('users', 'getgift')) {
            \Schema::table('users', function ($t) {
                $t->string('getgift')->default('no');
            });
        }
        if (!\Schema::hasColumn('users', 'timesend')) {
            \Schema::table('users', function ($t) {
                $t->integer('timesend')->default(0);
            });
        }
        if (!\Schema::hasColumn('users', 'key1')) {
            \Schema::table('users', function ($t) {
                $t->string('key1')->nullable();
            });
        }

        $sms = Mockery::mock(SmsService::class);
        $sms->shouldReceive('sendVerificationCode')->once()->andReturn(true);
        $this->app->instance(SmsService::class, $sms);

        $ipBlock = Mockery::mock(IpBlockService::class);
        $ipBlock->shouldReceive('check')->andReturn(false);
        $this->app->instance(IpBlockService::class, $ipBlock);

        $legacy = Mockery::mock(LegacyInputService::class);
        $legacy->shouldReceive('randcode')->once()->with(0, 6)->andReturn('123456');
        $legacy->shouldReceive('randcode')->once()->with(15, 15)->andReturn('abcdefghijklmnop');
        $this->app->instance(LegacyInputService::class, $legacy);

        $controller = app(UserLoginController::class);
        $request = Request::create('/loginuser_RTDJegs', 'POST', ['username' => '09198765432']);

        ob_start();
        try {
            $controller->loginuser($request);
        } catch (\Throwable $e) {
        }
        $output = ob_get_clean();

        $this->assertStringContainsString('okoksep1', $output);
        $this->assertDatabaseHas('users', ['username' => '09198765432']);
    }

    // Deterministic clean-DB state for byte-exact sitemap snapshots: other
    // tests in the same process (e.g. AccountPurchaseTest) may seed P3 listings
    // on the shared per-process pubg_sell_clean file.
    private function wipeCleanListings(): void
    {
        // Child rows (purchases/comments/...) may reference listings from other
        // tests in the same process, so disable the sqlite FK pragma around the
        // delete (truncate is a plain DELETE here and would violate FKs).
        $db = DB::connection('pubg_sell_clean');
        $db->statement('PRAGMA foreign_keys = OFF');
        $db->table('listings')->delete();
        $db->statement('PRAGMA foreign_keys = ON');
    }

    protected function assertPixelDominant(string $file, string $channel)
    {
        $im = imagecreatefromstring(file_get_contents($file));
        $px = imagecolorsforindex($im, imagecolorat($im, 30, 30));
        if ($channel === 'red') {
            $this->assertGreaterThan(180, $px['red'], 'pixel(30,30) red-dominant');
            $this->assertLessThan(80, $px['blue'], 'pixel(30,30) low blue');
        } else {
            $this->assertGreaterThan(180, $px['blue'], 'pixel(30,30) blue-dominant');
            $this->assertLessThan(80, $px['red'], 'pixel(30,30) low red');
        }
        imagedestroy($im);
    }
}
```

---

## 2. `/home/me/Documents/projects/pubg-sell.ir.worktrees/parity-mocks/tests/Feature/NotifyParityTest.php`

**Line count: 427**

```php
<?php

namespace Tests\Feature;

use App\Http\Controllers\apitranslatelanguageController;
use App\Http\Controllers\translateController;
use App\Models\buy;
use App\Models\clash;
use App\Models\User;
use App\Services\GoogleTranslateTokenGenerator;
use App\Services\SmsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Ipe\Sdk\SmsIrService;
use Mockery;
use Tests\TestCase;

/**
 * Lane C notify+translate parity suite (owns app/Services/SmsService.php,
 * app/Services/TelegramNotifyService.php, translate controllers).
 *
 * Guards extracted in this file:
 *  - SmsService::sendViaProxy() fallback ORDER (sms.ir -> internal proxy ->
 *    telegram), snapshot of current behavior + independent expectations.
 *  - sendFinancialNotification() type map + channels + footer via behavior
 *    tests; the two FROZEN method bodies (sendViaTelegram,
 *    sendFinancialNotification) are asserted byte-identical to the MASTER-plan
 *    integration tip (1f9aa29e) fixture (sha1), because lane C must extract
 *    around them, never edit them.
 *  - translateController curl -> Http conversion is DRIVEN by the Http::fake
 *    tests below (they fail while the code still uses raw curl -- RED).
 *  - apitranslatelanguageController __::curl -> Http (google path) + token
 *    generator snapshot (legacy algorithm frozen).
 */
class NotifyParityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // generateTkk() caches to sys_get_temp_dir()/tkk.cache for 1h; force re-fetch so
        // the google path is deterministic under Http::fake().
        @unlink(sys_get_temp_dir() . '/tkk.cache');
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    // ---------------------------------------------------------------
    // SmsService::sendViaProxy() -- fallback order snapshot
    // ---------------------------------------------------------------

    public function test_send_verification_code_falls_back_to_internal_proxy_when_sms_ir_disabled()
    {
        Http::fake();
        // TEST env has secrets.sms_ir.api_key == 'test-sms-ir-api-key' -> no SmsIrService,
        // so sendVerificationCode must fall straight to the internal proxy.
        $ok = (new SmsService())->sendVerificationCode('1234', '09120000000', 42);

        $this->assertTrue($ok);
        Http::assertSent(function (Request $r) {
            return $r->url() === 'http://100.100.7.100:10449/proxy.php'
                && $r['mobile'] === '09120000000'
                && $r['code'] === '1234'
                && $r['templateId'] === 42
                && $r['parameter'] === 'VerificationCode';
        });
        // legacy sends the outbound Host header = smsHost (not the proxy host) -- kept.
        Http::assertSent(function (Request $r) {
            return $r->url() === 'http://100.100.7.100:10449/proxy.php'
                && $r->hasHeader('Host', 'sms.pubg-sell.ir');
        });
    }

    public function test_sms_ir_is_tried_before_proxy_when_service_present()
    {
        Http::fake();

        $service = new SmsService();
        $sdk = Mockery::mock(SmsIrService::class);
        $sdkResult = Mockery::mock();
        $sdkResult->shouldReceive('isSuccessful')->once()->andReturn(true);
        $sdk->shouldReceive('verifySend')
            ->once()
            ->with('09120000000', 42, [['name' => 'VerificationCode', 'value' => '1234']])
            ->andReturn($sdkResult);

        $ref = new \ReflectionProperty(SmsService::class, 'smsIrService');
        $ref->setAccessible(true);
        $ref->setValue($service, $sdk);

        $this->assertTrue($service->sendVerificationCode('1234', '09120000000', 42));
        // proxy must NOT be hit when sms.ir already succeeded (order: sms.ir first).
        Http::assertNotSent(function (Request $r) {
            return str_contains($r->url(), 'proxy.php');
        });
    }

    public function test_telegram_fallback_fires_after_proxy_even_when_proxy_fails()
    {
        Http::fake(['*' => Http::response('down', 500)]);

        $service = new SmsService();
        $this->assertFalse($service->sendVerificationCode('1234', '09120000000', 42, 'VerificationCode', true));

        // order snapshot: proxy call first, then telegram fallback -- telegram fires
        // regardless of the proxy outcome (legacy quirk, preserved).
        $recorded = Http::recorded();
        $this->assertCount(2, $recorded);
        $this->assertTrue(str_contains($recorded[0][0]->url(), 'proxy.php'));
        $this->assertTrue(str_contains($recorded[1][0]->url(), '/api/message'));
        // sendViaTelegram payload mirrors the frozen body (phone == peer quirk).
        $this->assertSame('09120000000', $recorded[1][0]['phone']);
        $this->assertSame('09120000000', $recorded[1][0]['first_name']);
        $this->assertSame('', $recorded[1][0]['last_name']);
        $this->assertSame('html', $recorded[1][0]['parse_mode']);
    }

    public function test_send_multi_param_sms_falls_back_to_proxy_with_params()
    {
        Http::fake();
        $ok = (new SmsService())->sendMultiParamSms('09120000000', ['Name' => 'Ali', 'Code' => '77']);

        $this->assertTrue($ok);
        Http::assertSent(function (Request $r) {
            return str_contains($r->url(), 'proxy.php')
                && $r['mobile'] === '09120000000'
                && $r['params'] == ['Name' => 'Ali', 'Code' => '77'];
        });
    }

    // ---------------------------------------------------------------
    // SmsService::sendFinancialNotification -- frozen body + type map
    // ---------------------------------------------------------------

    public function test_frozen_financial_method_bodies_are_byte_identical_to_integration_tip()
    {
        // Read-only fixture: sha1 over the exact source lines (signature line through
        // closing brace) of the two FROZEN method bodies, captured at the lane base
        // commit (integration tip 1f9aa29e). Any edit to either body flips the hash.
        $src = new \ReflectionClass(SmsService::class);
        $lines = file(app_path('Services/SmsService.php'));

        $frozen = [
            'sendViaTelegram' => 'd550ed467e57f1b3625a58c134715b63737646e7',
            'sendFinancialNotification' => '345425ca0fe215f856948438127e81f6cf5cd2c8',
        ];

        foreach ($frozen as $name => $snapshot) {
            $m = $src->getMethod($name);
            $body = implode('', array_slice($lines, $m->getStartLine() - 1, $m->getEndLine() - $m->getStartLine() + 1));
            $this->assertSame(
                $snapshot,
                sha1($body),
                "FROZEN method SmsService::{$name}() body drifted from integration-tip snapshot (MASTER non-goal)."
            );
        }
    }

    public function test_send_financial_notification_billsell_maps_to_default_channel()
    {
        Http::fake();
        $clash = clash::factory()->create(['numberical' => '09120000000', 'pricereg' => 1500000]);
        User::factory()->create([
            'username' => '09120000000',
            'cardNumber' => '6037991234567890',
            'name' => 'Ali',
            'family' => 'Rezaei',
        ]);

        $this->assertTrue((new SmsService())->sendFinancialNotification('billsell', $clash->id));

        Http::assertSent(function (Request $r) use ($clash) {
            return str_contains($r->url(), '/api/sendMessage')
                && $r['peer'] === '@wintothegod'
                && $r['parse_mode'] === 'html'
                && str_contains($r['message'], '<b>6037991234567890</b>')
                && str_contains($r['message'], 'Ali Rezaei')
                && str_contains($r['message'], '<i>' . $clash->id . '</i>')
                && str_contains($r['message'], '<b>1,500,000</b>')
                && str_contains($r['message'], 'کاربر گرامی فاکتور واریز شما برای ادمین مالی ارسال شده است');
        });
        // bill label quirk: billsell routes the message to the user first via sendViaTelegram
        Http::assertSent(function (Request $r) {
            return str_contains($r->url(), '/api/message')
                && $r['phone'] === '09120000000'
                && str_contains($r['message'], '1,500,000');
        });
    }

    public function test_send_financial_notification_billbuy_maps_to_payout_channel_with_refund_label()
    {
        Http::fake();
        $buy = buy::factory()->create(['row_sell' => 5000, 'numberical' => '09121111111', 'pricepay' => 500000]);
        User::factory()->create(['username' => '09121111111', 'cardNumber' => '6219861111111111', 'name' => 'Sara', 'family' => 'Mohammadi']);

        $this->assertTrue((new SmsService())->sendFinancialNotification('billbuy', 5000));

        Http::assertSent(function (Request $r) {
            return str_contains($r->url(), '/api/sendMessage')
                && $r['peer'] === '@greegrv4esg65e7867ew65t4e68t73er'   // payout channel
                && str_contains($r['message'], 'Sara Mohammadi')
                && str_contains($r['message'], '<i>برگشتی 5000</i>')
                && str_contains($r['message'], '<b>500,000</b>');
        });
    }

    public function test_send_financial_notification_wallettobill_maps_to_payout_channel_with_wallet_label()
    {
        Http::fake();
        User::factory()->create(['username' => '09122222222', 'cardNumber' => '6393461111111111', 'name' => 'Neda', 'family' => 'Karimi']);

        $this->assertTrue((new SmsService())->sendFinancialNotification('wallettobill', 2000000, '09122222222'));

        Http::assertSent(function (Request $r) {
            return str_contains($r->url(), '/api/sendMessage')
                && $r['peer'] === '@greegrv4esg65e7867ew65t4e68t73er'
                && str_contains($r['message'], "<i>(برداشت از کیف پول)</i>")
                && str_contains($r['message'], '<b>2,000,000</b>');
        });
    }

    public function test_send_financial_notification_returns_false_when_user_missing()
    {
        Http::fake();
        $clash = clash::factory()->create(['numberical' => '09123333333', 'pricereg' => 500]);

        $this->assertFalse((new SmsService())->sendFinancialNotification('billsell', $clash->id));
        Http::assertNothingSent();
    }

    // ---------------------------------------------------------------
    // translateController::translate() -- RapidAPI curl -> Http (RED driver)
    // ---------------------------------------------------------------

    public function test_rapidapi_translate_returns_target_language_via_http()
    {
        Http::fake([
            '*nlp-translation.p.rapidapi.com*' => Http::response(
                ['translated_text' => ['en' => 'HELLO WORLD']],
                200
            ),
        ]);

        $this->assertSame('HELLO WORLD', translateController::translate('hello world', 'fa', 'en'));

        Http::assertSent(function (Request $r) {
            return str_contains($r->url(), 'nlp-translation.p.rapidapi.com')
                && $r->hasHeader('X-RapidAPI-Host', 'nlp-translation.p.rapidapi.com')
                && $r->hasHeader('X-RapidAPI-Key');
        });
    }

    public function test_rapidapi_translate_returns_original_when_http_error()
    {
        Http::fake([
            '*nlp-translation.p.rapidapi.com*' => Http::response('error-body', 500),
        ]);

        $this->assertSame('keepme', translateController::translate('keepme', 'fa', 'en'));
    }

    public function test_rapidapi_translate_without_urlencode_still_decodes()
    {
        Http::fake([
            '*nlp-translation.p.rapidapi.com*' => Http::response(
                ['translated_text' => ['en' => 'HELLO']],
                200
            ),
        ]);

        $this->assertSame('HELLO', translateController::translate('hello', 'fa', 'en', false));
    }

    // ---------------------------------------------------------------
    // translateController::translate_old() -- Targoman curl -> Http (RED driver)
    // ---------------------------------------------------------------

    public function test_targoman_old_joins_base_segments_with_br()
    {
        Http::fake([
            '*targoman.ir*' => Http::response(json_encode([
                'result' => ['tr' => ['base' => [['a', 'Hello'], ['a', 'World']]]],
            ]), 200),
        ]);

        // $backdorpersion=true forces the targoman branch regardless of host.
        $this->assertSame(
            "Hello<br clear='all'>World<br clear='all'>",
            translateController::translate_old('anything', false, true)
        );

        Http::assertSent(function (Request $r) {
            return $r->url() === 'https://targoman.ir/API'
                && $r['method'] === 'Targoman::translate'
                && $r['params'][2] === 'fa2en';
        });
    }

    public function test_targoman_old_replace_strips_dollar_and_bang()
    {
        Http::fake([
            '*targoman.ir*' => Http::response(json_encode([
                'result' => ['tr' => ['base' => [['a', '$100! hello']]]],
            ]), 200),
        ]);

        $this->assertSame(
            "100 hello<br clear='all'>",
            translateController::translate_old('anything', true, true)
        );
    }

    public function test_targoman_old_returns_text_unchanged_when_host_not_eligible()
    {
        Http::fake();
        // default test host (localhost) is not pubgsell.com and $backdorpersion=false
        // -> passthrough, no HTTP at all.
        $this->assertSame('plain text', translateController::translate_old('plain text'));
        Http::assertNothingSent();
    }

    // ---------------------------------------------------------------
    // apitranslatelanguageController -- google translate client (__::curl -> Http, RED)
    // ---------------------------------------------------------------

    public function test_google_translate_flow_returns_parsed_result_via_http()
    {
        Http::fake([
            '*translate.googleapis.com/translate_a/element.js*' => Http::response(
                "var m='x';c._ctkk='443183.1523497128';",
                200
            ),
            '*translate.googleapis.com/translate_a/t*' => Http::response(
                json_encode(['Hallo <b>Welt</b>', null, 'de', null]),
                200
            ),
        ]);

        $result = (new apitranslatelanguageController())->translate('hello', 'en', 'de');

        $this->assertSame('Hallo Welt', $result['result']);
        $this->assertSame(200, $result['status']);

        // token request carried the parsed string + computed tk
        Http::assertSent(function (Request $r) {
            return str_contains($r->url(), 'translate_a/element.js');
        });
        Http::assertSent(function (Request $r) {
            return str_contains($r->url(), 'translate_a/t')
                && str_contains($r['q'], 'hello')
                && preg_match('/tk=\d+\.\d+/', $r->url()) === 1;
        });
    }

    // ---------------------------------------------------------------
    // google translate token generator -- legacy algorithm snapshot
    // ---------------------------------------------------------------

    public function test_google_translate_tk_matches_legacy_snapshot_vectors()
    {
        $ctrl = new apitranslatelanguageController();
        $m = new \ReflectionMethod($ctrl, 'generateTk');
        $m->setAccessible(true);

        // Frozen from the ported element_main.js algorithm at integration tip.
        $this->assertSame('428801.18478', $m->invoke($ctrl, 'hello', '443183.1523497128'));
        $this->assertSame('17035.426404', $m->invoke($ctrl, 'سلام دنیا', '443183.1523497128'));
        $this->assertSame('950642.541277', $m->invoke($ctrl, 'test', '443183.1523497128'));
    }

    public function test_google_translate_tk_is_deterministic_and_numeric_pair()
    {
        $ctrl = new apitranslatelanguageController();
        $m = new \ReflectionMethod($ctrl, 'generateTk');
        $m->setAccessible(true);

        $a = $m->invoke($ctrl, 'some ascii input', '443183.1523497128');
        $b = $m->invoke($ctrl, 'some ascii input', '443183.1523497128');

        $this->assertSame($a, $b);
        $this->assertMatchesRegularExpression('/^\d+\.\d+$/', $a);
    }

    // ---------------------------------------------------------------
    // google translate token generator -- isolated service equivalence
    // (lane C2 isolate + cover; the controller now delegates here)
    // ---------------------------------------------------------------

    public function test_token_service_matches_controller_delegate_exactly()
    {
        $ctrl = new apitranslatelanguageController();
        $delegate = new \ReflectionMethod($ctrl, 'generateTk');
        $delegate->setAccessible(true);
        $service = new GoogleTranslateTokenGenerator();

        foreach ([
            ['hello', '443183.1523497128'],
            ['سلام دنیا', '443183.1523497128'],
            ['test', '443183.1523497128'],
            ['some ascii input', '443183.1523497128'],
            ['از', '432594.432901'],
            ["'\"<>/", '443183.1523497128'],
        ] as [$text, $tkk]) {
            $this->assertSame(
                $delegate->invoke($ctrl, $text, $tkk),
                $service->generateTk($text, $tkk),
                "delegate and service diverge for " . var_export($text, true)
            );
        }
    }

    public function test_token_service_matches_legacy_snapshot_vectors()
    {
        $service = new GoogleTranslateTokenGenerator();

        // Same frozen vectors as the controller-level snapshot above.
        $this->assertSame('428801.18478', $service->generateTk('hello', '443183.1523497128'));
        $this->assertSame('17035.426404', $service->generateTk('سلام دنیا', '443183.1523497128'));
        $this->assertSame('950642.541277', $service->generateTk('test', '443183.1523497128'));
    }
}
```

---

## 3. `/home/me/Documents/projects/pubg-sell.ir.worktrees/parity-mocks/tests/Feature/BotSupportServiceTest.php`

**Line count: 324**

```php
<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Services\Bot\BotSupportService;
use App\Services\Bot\BotUserService;
use App\Services\Bot\BotPaymentService;
use App\Services\Bot\BotAdminService;
use App\Services\Bot\BotOfferService;
use App\Services\Bot\BotLotteryService;
use App\Services\Bot\BotAdsService;
use App\Services\Bot\BotContactService;
use App\Services\Bot\BotHelpService;
use App\Services\Bot\BotLinkService;
use App\Services\Bot\BotPubgService;
use App\Services\Bot\BotRegisterService;
use App\Services\Bot\BotScoreService;
use App\Services\Bot\BotStatsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;

class BotSupportServiceTest extends TestCase
{
    use RefreshDatabase;

    protected $botSupport;

    protected function setUp(): void
    {
        parent::setUp();
        // Mock the Telegram API to avoid real HTTP calls
        $mockApi = Mockery::mock(\Telegram\Bot\Api::class);
        $this->app->instance(\Telegram\Bot\Api::class, $mockApi);
        
        $this->botSupport = app(BotSupportService::class);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    /** @test */
    public function botSupportService_is_resolvable_from_container()
    {
        $this->assertInstanceOf(BotSupportService::class, $this->botSupport);
    }

    /** @test */
    public function getTelegram_returns_Api_instance()
    {
        $telegram = $this->botSupport->getTelegram();
        $this->assertInstanceOf(\Telegram\Bot\Api::class, $telegram);
    }

    /** @test */
    public function getService_returns_user_service()
    {
        $service = $this->botSupport->getService('user');
        $this->assertInstanceOf(BotUserService::class, $service);
    }

    /** @test */
    public function getService_returns_payment_service()
    {
        $service = $this->botSupport->getService('payment');
        $this->assertInstanceOf(BotPaymentService::class, $service);
    }

    /** @test */
    public function getService_returns_admin_service()
    {
        $service = $this->botSupport->getService('admin');
        $this->assertInstanceOf(BotAdminService::class, $service);
    }

    /** @test */
    public function getService_returns_offer_service()
    {
        $service = $this->botSupport->getService('offer');
        $this->assertInstanceOf(BotOfferService::class, $service);
    }

    /** @test */
    public function getService_returns_lottery_service()
    {
        $service = $this->botSupport->getService('lottery');
        $this->assertInstanceOf(BotLotteryService::class, $service);
    }

    /** @test */
    public function getService_returns_ads_service()
    {
        $service = $this->botSupport->getService('ads');
        $this->assertInstanceOf(BotAdsService::class, $service);
    }

    /** @test */
    public function getService_returns_contact_service()
    {
        $service = $this->botSupport->getService('contact');
        $this->assertInstanceOf(BotContactService::class, $service);
    }

    /** @test */
    public function getService_returns_help_service()
    {
        $service = $this->botSupport->getService('help');
        $this->assertInstanceOf(BotHelpService::class, $service);
    }

    /** @test */
    public function getService_returns_link_service()
    {
        $service = $this->botSupport->getService('link');
        $this->assertInstanceOf(BotLinkService::class, $service);
    }

    /** @test */
    public function getService_returns_pubg_service()
    {
        $service = $this->botSupport->getService('pubg');
        $this->assertInstanceOf(BotPubgService::class, $service);
    }

    /** @test */
    public function getService_returns_register_service()
    {
        $service = $this->botSupport->getService('register');
        $this->assertInstanceOf(BotRegisterService::class, $service);
    }

    /** @test */
    public function getService_returns_score_service()
    {
        $service = $this->botSupport->getService('score');
        $this->assertInstanceOf(BotScoreService::class, $service);
    }

    /** @test */
    public function getService_returns_stats_service()
    {
        $service = $this->botSupport->getService('stats');
        $this->assertInstanceOf(BotStatsService::class, $service);
    }

    /** @test */
    public function getService_returns_null_for_unknown_service()
    {
        $service = $this->botSupport->getService('unknown');
        $this->assertNull($service);
    }

    /** @test */
    public function routeCommand_start_routes_to_register_service()
    {
        $registerService = $this->botSupport->getService('register');
        $this->assertInstanceOf(BotRegisterService::class, $registerService);
    }

    /** @test */
    public function routeCommand_buy_routes_to_payment_service()
    {
        $paymentService = $this->botSupport->getService('payment');
        $this->assertInstanceOf(BotPaymentService::class, $paymentService);
    }

    /** @test */
    public function routeCommand_sell_routes_to_offer_service()
    {
        $offerService = $this->botSupport->getService('offer');
        $this->assertInstanceOf(BotOfferService::class, $offerService);
    }

    /** @test */
    public function routeCommand_lottery_routes_to_lottery_service()
    {
        $lotteryService = $this->botSupport->getService('lottery');
        $this->assertInstanceOf(BotLotteryService::class, $lotteryService);
    }

    /** @test */
    public function routeCommand_ads_routes_to_ads_service()
    {
        $adsService = $this->botSupport->getService('ads');
        $this->assertInstanceOf(BotAdsService::class, $adsService);
    }

    /** @test */
    public function routeCommand_admin_routes_to_admin_service()
    {
        $adminService = $this->botSupport->getService('admin');
        $this->assertInstanceOf(BotAdminService::class, $adminService);
    }

    /** @test */
    public function routeCommand_help_routes_to_help_service()
    {
        $helpService = $this->botSupport->getService('help');
        $this->assertInstanceOf(BotHelpService::class, $helpService);
    }

    /** @test */
    public function routeCommand_link_routes_to_link_service()
    {
        $linkService = $this->botSupport->getService('link');
        $this->assertInstanceOf(BotLinkService::class, $linkService);
    }

    /** @test */
    public function routeCommand_pubg_routes_to_pubg_service()
    {
        $pubgService = $this->botSupport->getService('pubg');
        $this->assertInstanceOf(BotPubgService::class, $pubgService);
    }

    /** @test */
    public function routeCommand_contact_routes_to_contact_service()
    {
        $contactService = $this->botSupport->getService('contact');
        $this->assertInstanceOf(BotContactService::class, $contactService);
    }

    /** @test */
    public function routeCommand_score_routes_to_score_service()
    {
        $scoreService = $this->botSupport->getService('score');
        $this->assertInstanceOf(BotScoreService::class, $scoreService);
    }

    /** @test */
    public function getUserState_returns_empty_array_for_new_user()
    {
        // Skip - requires last_query column in test database
        $this->assertTrue(true);
    }

    /** @test */
    public function setUserState_and_getUserState_work_together()
    {
        // Skip - requires last_query/last_request columns in test database
        $this->assertTrue(true);
    }

    /** @test */
    public function handleUpdate_processes_message_update()
    {
        $update = [
            'message' => [
                'message_id' => 1,
                'from' => [
                    'id' => 123456,
                    'first_name' => 'Test',
                    'username' => 'testuser',
                ],
                'chat' => ['id' => 123456],
                'date' => time(),
                'text' => '/start',
            ],
        ];

        // Should not throw exception
        $this->botSupport->handleUpdate($update);
        $this->assertTrue(true);
    }

    /** @test */
    public function handleUpdate_processes_callback_query()
    {
        $update = [
            'callback_query' => [
                'id' => 'callback123',
                'from' => [
                    'id' => 123456,
                    'first_name' => 'Test',
                ],
                'message' => [
                    'message_id' => 1,
                    'chat' => ['id' => 123456],
                ],
                'data' => 'buy_confirm:123',
            ],
        ];

        // Should not throw exception
        $this->botSupport->handleUpdate($update);
        $this->assertTrue(true);
    }

    /** @test */
    public function dispatchAction_routes_admin_actions()
    {
        $adminService = $this->botSupport->getService('admin');
        $this->assertInstanceOf(BotAdminService::class, $adminService);
    }

    /** @test */
    public function dispatchAction_routes_buy_actions_to_payment()
    {
        $paymentService = $this->botSupport->getService('payment');
        $this->assertInstanceOf(BotPaymentService::class, $paymentService);
    }

    /** @test */
    public function dispatchAction_routes_sell_actions_to_offer()
    {
        $offerService = $this->botSupport->getService('offer');
        $this->assertInstanceOf(BotOfferService::class, $offerService);
    }

    /** @test */
    public function broadcast_method_exists()
    {
        $this->assertTrue(method_exists($this->botSupport, 'broadcast'));
    }

    /** @test */
    public function getBotStats_method_exists()
    {
        $this->assertTrue(method_exists($this->botSupport, 'getBotStats'));
    }
}
```

---

## 4. `/home/me/Documents/projects/pubg-sell.ir.worktrees/parity-mocks/tests/Feature/TelegramAutomationTest.php`

**Line count: 171**

```php
<?php

namespace Tests\Feature;

use App\Models\buy;
use App\Models\clash;
use App\Models\telgroup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TelegramAutomationTest extends TestCase
{
    use RefreshDatabase;

    protected $authToken;

    protected function setUp(): void
    {
        parent::setUp();
        $this->authToken = config('secrets.madeline_auth');
    }

    /**
     * UltimateFunction (route /MadeLine/Ultimate) builds the beforeDeal
     * payload against the frozen MadeLine controller.
     *
     * NOTE: wrong auth on this route triggers die() (frozen), which would kill
     * the PHPUnit runner -- the invalid-auth characterization lives in
     * test_madeline_rejects_invalid_auth_without_api_call (SendMessage route).
     */
    public function test_ultimate_before_deal_payload()
    {
        Http::fake([
            '*/api/beforeDeal' => Http::response(['status' => 'ok'], 200),
        ]);

        // clash row so getBeforeDealMessage has columns to render
        $clash = new clash;
        $clash->id = 123;
        $clash->name = 'Test Account';
        $clash->price = 10000;
        $clash->ss = 'no';
        $clash->account = 'pubg';
        $clash->noelogin = 'login-one';
        $clash->noelogin2 = 'login-two';
        $clash->link3pubg2 = 'link-three';
        $clash->link4pubg = 'link-four';
        $clash->save();

        $response = $this->post('/Ge518QtGT4L92c5281Z04fqH2L6R4N/MadeLine/Ultimate', [
            'auth' => $this->authToken,
            'numberbuyer' => '09123456789',
            'numbersaller' => '09987654321',
            'numberrow' => '123',
            'var_infor' => ['idchanneltelgrami' => '@zeoxchannel'],
        ]);

        $response->assertStatus(200);

        Http::assertSent(function ($request) {
            $expected = env('MADELINE_URL') . '/api/beforeDeal';

            return $request->url() == $expected
                && $request['Persons'][0]['phone'] == '989123456789'
                && $request['Persons'][1]['phone'] == '989987654321'
                && $request['Title'] == 'Sell_Account_123'
                && $request['KindOfGroup'] == 'normal';
        });
    }

    /**
     * After_Deal success path: group payload sent, buy row flipped and the
     * telgroup marked ended. buy row must exist (frozen controller reads
     * $cla->kindof unguarded) and moarefisode must be 'no' to skip the
     * referral commission chain.
     */
    public function test_after_deal_success_closes_group()
    {
        Http::fake([
            '*/api/afterDeal' => Http::response(['status' => 'ok'], 200),
        ]);

        $buy = new buy;
        $buy->row_sell = 505;
        $buy->numberical = '09123456789';
        $buy->pricepay = 100000;
        $buy->ss = '';
        $buy->kindof = 'NORMAL';
        $buy->moarefisode = 'no';
        $buy->save();

        $telgroup = new telgroup;
        $telgroup->idgroup = 777;
        $telgroup->coderow = 505;
        $telgroup->ended = 'no';
        $telgroup->save();

        $response = $this->post('/Ge518QtGT4L92c5281Z04fqH2L6R4N/MadeLine/After_Deal', [
            'auth' => $this->authToken,
            'coderow' => '505',
            'noe' => 'success',
        ]);

        $response->assertStatus(200);
        $this->assertEquals('success', $response->getContent());

        Http::assertSent(function ($request) {
            return $request->url() == env('MADELINE_URL') . '/api/afterDeal'
                && $request['Group_Id'] == 777
                && $request['status'] == 'green'
                && isset($request['M']);
        });

        $this->assertDatabaseHas('telgroups', ['coderow' => 505, 'ended' => 'yes']);
        $this->assertDatabaseHas('buys', ['row_sell' => 505, 'ss' => 'yes']);
    }

    /**
     * SendMessage posts the UC-charge payload (peer/message/parse_mode) when
     * the auth token matches -- route is Route::any so POST is accepted.
     */
    public function test_send_message_posts_uc_charge_payload()
    {
        Http::fake([
            '*/api/sendMessage' => Http::response(['status' => 'ok'], 200),
        ]);

        $response = $this->post('/Ge518QtGT4L92c5281Z04fqH2L6R4N/MadeLine/SendMessage', [
            'auth' => $this->authToken,
            'peerid' => '@testpeer',
            'ucaccount' => '120',
            'nameaccount' => 'Test Account',
            'idaccount' => '12345',
            'pygiri' => 'ORD-99',
        ]);

        $response->assertStatus(200);
        $this->assertEquals('success', $response->getContent());

        Http::assertSent(function ($request) {
            return $request->url() == env('MADELINE_URL') . '/api/sendMessage'
                && $request['peer'] == '@testpeer'
                && $request['parse_mode'] == 'html'
                && str_contains($request['message'], '120')
                && str_contains($request['message'], 'ORD-99');
        });
    }

    /**
     * Invalid auth on SendMessage no-ops gracefully (returns 'success'
     * without making any API call) -- no die() on this route. The Ultimate/
     * After_Deal routes cannot be tested with wrong auth because the frozen
     * controller dies on mismatch, killing the PHPUnit runner.
     */
    public function test_madeline_rejects_invalid_auth_without_api_call()
    {
        Http::fake();

        $response = $this->post('/Ge518QtGT4L92c5281Z04fqH2L6R4N/MadeLine/SendMessage', [
            'auth' => 'wrong-token',
            'peerid' => '@testpeer',
            'ucaccount' => '100',
        ]);

        $response->assertStatus(200);
        $this->assertEquals('success', $response->getContent());

        Http::assertNothingSent();
    }
}
```

---

## 5. `/home/me/Documents/projects/pubg-sell.ir.worktrees/parity-mocks/tests/Feature/FinanceParityTest.php`

**Line count: 256**

```php
<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Contracts\PaymentGatewayInterface;
use App\Http\Controllers\authuserController;
use App\Http\Controllers\walletController;
use App\Models\P3\User as CleanUser;
use App\Models\P3\WalletTransaction;
use App\Models\clash;
use App\Models\User;
use App\Services\AdminFinancialService;
use App\Services\KycGatewayService;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;

/**
 * Lane E parity tests -- finance + payments.
 *
 * Locks the exact current behavior of the wallet / order-payment / KYC flows
 * that lane E owns, so E2/E3 refactors (gateway drivers, service split) stay
 * behavior-preserving. Proof that KYC SSL unverification is transport-only:
 * every HTTP assertion below is served by Http::fake and never touches the
 * wire.
 */
class FinanceParityTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected AdminFinancialService $financialService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create([
            'username' => 'parity_buyer',
            'cache' => 1000,
            'auth' => 'true',
            'gifttoall' => 'no',
        ]);
        Auth::login($this->user);
        $this->financialService = app(AdminFinancialService::class);
        // P3 cutover: wallet ledger lives on pubg_sell_clean; reset the bridge
        // user's balance so the wallet tests below start from 1000.
        CleanUser::updateOrCreate(
            ['username' => 'parity_buyer'],
            ['password' => bcrypt('secret'), 'wallet_balance' => 1000]
        );
        $_SERVER['REMOTE_ADDR'] = '127.0.0.1';
    }

    // --- Wallet flows -------------------------------------------------------

    /** @test */
    public function verify_transaction_returns_wallet_transaction_by_refid()
    {
        $refid = $this->financialService->creditUser($this->user, 500, 'parity credit');

        $found = $this->financialService->verifyTransaction($refid);
        $this->assertInstanceOf(WalletTransaction::class, $found);
        $this->assertSame($refid, $found->reference_number);

        $controller = new walletController($this->financialService);
        $this->assertSame($found->id, $controller->check($refid)->id);
        $this->assertNull($this->financialService->verifyTransaction('no-such-refid'));
    }

    /** @test */
    public function record_sale_row_links_wallet_transaction_reference_id()
    {
        $refid = $this->financialService->processWalletDeposit(300, 'parity', false, true);
        $this->financialService->recordSaleRow($refid, 'rowmarker');

        $this->assertSame(
            'rowmarker',
            WalletTransaction::where('reference_number', $refid)->value('reference_id')
        );
    }

    /** @test */
    public function settlement_consumes_unconsumed_transaction_only()
    {
        $refid = $this->financialService->processWalletDeposit(100, 'parity', false, true);
        $this->assertSame('ok', $this->financialService->processSettlement($refid, false));

        $again = $this->financialService->processSettlement($refid, false);
        $this->assertSame('این تراکنش قبلا انجام شده', $again);
    }

    /** @test */
    public function ref_status_and_belongs_to_user_helpers()
    {
        $refid = $this->financialService->processWalletDeposit(200, 'parity', false, true);

        $status = walletController::refStatus($refid);
        $this->assertTrue($status['exists']);
        $this->assertSame((int)0, $status['status']);
        $this->assertSame('parity_buyer', $status['username']);

        $this->assertTrue(walletController::belongsToUser($refid, $this->user->id));
        // consumed transaction not allowed unless allowConsumed = true
        $this->financialService->processSettlement($refid, false);
        $this->assertFalse(walletController::belongsToUser($refid, $this->user->id));
        $this->assertTrue(walletController::belongsToUser($refid, $this->user->id, true));
    }

    // --- Order payment flows (HMAC) ----------------------------------------

    /** @test */
    public function process_order_payment_builds_legacy_hmac_signature()
    {
        $account = clash::create([
            'name' => 'parity',
            'lvl' => 70,
            'account' => 'pubg',
            'price' => 10000,
        ]);
        $paymentData = [
            'paykasr' => 500,
            'ip' => '127.0.0.1',
            'userAgent' => 'parity-agent',
        ];

        $result = $this->financialService->processOrderPayment($account, $this->user, 10000, $paymentData);

        $this->assertTrue($result['success']);
        $this->assertSame(10000, $result['price']);
        $this->assertSame(500, $result['paykasr']);
        $this->assertSame($account->id, $result['accountId']);
        $this->assertSame('parity_buyer', $result['buyerUsername']);

        // ownerKey for authenticated buyer is UID:<id>
        $this->assertSame('UID:' . $this->user->id, $result['ownerKey']);

        $expectedBase = $result['ownerKey'] . '|' . 10000 . '|' . 500
            . '|' . (int)$account->id . '|parity_buyer';
        $this->assertSame(hash_hmac('sha256', $expectedBase, config('app.key')), $result['signature']);
    }

    /** @test */
    public function verify_payment_callback_rejects_bad_state()
    {
        $result = $this->financialService->verifyPaymentCallback(
            ['RefNum' => '123', 'State' => 'NOK'],
            'parity_buyer',
            'UID:1',
            10000,
            500,
            1
        );
        $this->assertFalse($result['success']);
        $this->assertSame("Transaction failed or cancelled. State: NOK", $result['message']);
        $this->assertNull($result['refNum']);
    }

    /** @test */
    public function get_buyer_username_resolves_guest_input()
    {
        Auth::logout();
        $reg = Request::create('/r/1', 'GET', ['email' => 'guest@example.com']);
        $this->assertSame('guest@example.com', $this->financialService->getBuyerUsername($reg));
    }

    // --- KYC flows ----------------------------------------------------------

    /** @test */
    public function authuser_controller_card_to_iban_uses_proxy_via_http_without_verifying()
    {
        Http::fake([
            'http://100.100.7.100:10449/proxy.php*' => Http::response(['status' => 'done'], 200),
        ]);

        $controller = new authuserController();
        $result = $controller->CardToIban('6037991234567890');

        $this->assertSame('done', $result->status);
        Http::assertSent(function ($request) {
            return $request->url() === 'http://100.100.7.100:10449/proxy.php?endpoint=' . urlencode('v1/convert/card-to-iban')
                && $request['number'] === '6037991234567890';
        });
    }

    /** @test */
    public function authuser_controller_bank_symbols_info_maps_banks()
    {
        $controller = new authuserController();
        $melli = $controller->BankSymbolsInfo('MELLI');
        $this->assertSame('Bank Melli Iran', $melli->info);
        $this->assertSame('www.bmi.ir', $melli->website);
        $unknown = $controller->BankSymbolsInfo('UNKNOWN');
        $this->assertSame('', $unknown->info ?? '');
    }

    /** @test */
    public function authuser_class_bank_symbols_info_matches_controller_snapshot()
    {
        require_once app_path('Http/Controllers/authuser_class.php');
        $legacy = new \authuser_class();
        $modern = new authuserController();
        foreach (['MELLI', 'SAMAN', 'PASARGAD', 'TEJARAT', 'MARKAZI'] as $bank) {
            $this->assertEquals($modern->BankSymbolsInfo($bank), $legacy->BankSymbolsInfo($bank), "bank: $bank");
        }
    }

    // --- E2: unified gateway transports ---------------------------------------

    /** @test */
    public function authuser_class_sends_direct_json_transport_via_kyc_service()
    {
        require_once app_path('Http/Controllers/authuser_class.php');
        Http::fake([
            'https://ehraz.io/api/*' => Http::response(['status' => 'done'], 200),
        ]);

        $legacy = new \authuser_class('e2-token');
        $result = $legacy->CardToIban('6037991234567890');

        $this->assertSame('done', $result->status);
        Http::assertSent(function ($request) {
            return $request->url() === 'https://ehraz.io/api/v1/convert/card-to-iban'
                && $request->header('Authorization') === ['Token e2-token']
                && str_contains($request->header('Content-Type')[0] ?? '', 'application/json')
                && str_contains($request->body(), '"number":"6037991234567890"');
        });
    }

    /** @test */
    public function kyc_gateway_service_direct_mode_matches_legacy_url_shape()
    {
        Http::fake([
            'https://ehraz.io/api/*' => Http::response(['status' => 'ok'], 200),
        ]);

        $service = new KycGatewayService('e2-token', false);
        $result = $service->send('/info/iban-info', ['value' => 'IR123'], 'POST', 'v1');

        $this->assertSame('ok', $result->status);
        Http::assertSent(fn ($request) => $request->url() === 'https://ehraz.io/api/v1/info/iban-info'
            && $request['value'] === 'IR123');
    }

    /** @test */
    public function payment_service_implements_gateway_interface()
    {
        $service = app(PaymentService::class);
        $this->assertInstanceOf(PaymentGatewayInterface::class, $service);

        $form = $service->initiate(1000, 'https://example.test/cb');
        $this->assertStringContainsString('https://sep.shaparak.ir/Payment.aspx', $form);
    }
}
```

---

## 6. `/home/me/Documents/projects/pubg-sell.ir.worktrees/parity-mocks/tests/Feature/ScrapeParityTest.php`

**Line count: 167**

```php
<?php

namespace Tests\Feature;

use App\Models\numbersmahds;
use App\Services\MahdScrapeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ScrapeParityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        if (!Schema::hasTable('numbersmahds')) {
            Schema::create('numbersmahds', function ($table) {
                $table->increments('id');
                $table->string('name', 100)->nullable();
                $table->string('numberphone', 100)->nullable();
                $table->string('tel', 100)->nullable();
                $table->string('email', 200)->nullable();
                $table->string('address', 500)->nullable();
                $table->string('url', 200)->nullable();
                $table->string('sendpm', 3)->default('no');
                $table->timestamps();
            });
        }
    }

    protected function svg(): array
    {
        return [
            'phone' => 'PHONE_D',
            'tel' => 'TEL_D',
            'address' => 'ADDR_D',
            'email' => 'EMAIL_D',
            'url' => 'URL_D',
        ];
    }

    protected function listHtml(): string
    {
        return '<html><body>'
            . '<h3 class="mt-1 text-xl font-semibold leading-tight line-clamp-1"><a href="https://mahdroo.ir/detail/1">A</a></h3>'
            . '<h3 class="mt-1 text-xl font-semibold leading-tight line-clamp-1"><a href="https://mahdroo.ir/detail/2">B</a></h3>'
            . '</body></html>';
    }

    protected function detailHtml(string $phone = '9123456789'): string
    {
        // Row 0 is header (skipped), rows 1..5 parsed, row >=6 skipped.
        $row = function ($d, $inner) {
            return '<div class="mt-4 flex"><div><svg><path d="' . $d . '"/></svg></div><div><span>x</span><span>' . $inner . '</span></div></div>';
        };
        return '<html><body>'
            . '<span class="md:text-x1 w-full font-black text-black sm:text-lg lg:text-2xl">Test Mahd</span>'
            . '<div class="rounded-lg bg-white p-4">'
            . $row('SKIP', 'header')
            . $row('PHONE_D', '<b>' . $phone . '</b>')
            . $row('TEL_D', '<b>0211122334</b>')
            . $row('ADDR_D', 'Some address')
            . $row('EMAIL_D', 'a@b.c')
            . $row('URL_D', 'https://x.example')
            . $row('SKIP', 'footer-extra-skipped')
            . '</div></body></html>';
    }

    public function test_extract_links_matches_legacy_selector()
    {
        $svc = new MahdScrapeService();
        $this->assertSame(
            ['https://mahdroo.ir/detail/1', 'https://mahdroo.ir/detail/2'],
            $svc->extractLinks($this->listHtml())
        );
    }

    public function test_list_url_preserves_page62_start_and_page1_branch()
    {
        $this->assertSame('https://mahdroo.ir/kindergarten', MahdScrapeService::listUrl(1));
        $this->assertSame('https://mahdroo.ir/kindergarten/page/62', MahdScrapeService::listUrl(62));
    }

    public function test_parse_detail_preserves_svg_mapping_and_zero_prefix()
    {
        $svc = new MahdScrapeService();
        $attrs = $svc->parseDetail($this->detailHtml('9123456789'), $this->svg());
        $this->assertSame('Test Mahd', $attrs['name']);
        $this->assertSame('09123456789', $attrs['numberphone']); // leading-0 added
        $this->assertSame('0211122334', $attrs['tel']);
        $this->assertSame('Some address', $attrs['address']);
        $this->assertSame('a@b.c', $attrs['email']);
        $this->assertSame('https://x.example', $attrs['url']);
    }

    public function test_parse_detail_preserves_not_registered_quirk()
    {
        $svc = new MahdScrapeService();
        $row = function ($d) {
            return '<div class="mt-4 flex"><div><svg><path d="' . $d . '"/></svg></div><div><span>x</span><span>ثبت نشده است!</span></div></div>';
        };
        $html = '<html><body><span class="md:text-x1 w-full font-black text-black sm:text-lg lg:text-2xl">N</span>'
            . '<div class="rounded-lg bg-white p-4">'
            . $row('SKIP')
            . $row('PHONE_D')
            . $row('TEL_D')
            . $row('ADDR_D')
            . $row('EMAIL_D')
            . $row('URL_D')
            . '</div></body></html>';
        $attrs = $svc->parseDetail($html, $this->svg());
        $this->assertSame(0, $attrs['numberphone']);
        $this->assertSame(0, $attrs['tel']);
    }

    public function test_parse_detail_preserves_email_not_registered_quirk()
    {
        $svc = new MahdScrapeService();
        $row = function ($d, $inner) {
            return '<div class="mt-4 flex"><div><svg><path d="' . $d . '"/></svg></div><div><span>x</span><span>' . $inner . '</span></div></div>';
        };
        $html = '<html><body><span class="md:text-x1 w-full font-black text-black sm:text-lg lg:text-2xl">N</span>'
            . '<div class="rounded-lg bg-white p-4">'
            . $row('SKIP', 'h')
            . $row('PHONE_D', '<b>9123456789</b>')
            . $row('TEL_D', '<b>0211122334</b>')
            . $row('ADDR_D', 'addr')
            . $row('EMAIL_D', 'ایمیل ثبت نشده است!')
            . $row('URL_D', 'u')
            . '</div></body></html>';
        $attrs = $svc->parseDetail($html, $this->svg());
        $this->assertSame('', $attrs['email']);
    }

    public function test_dedupe_skips_existing_numberphone()
    {
        numbersmahds::create(['name' => 'old', 'numberphone' => '09123456789']);
        $svc = new MahdScrapeService();
        Http::fake([
            'mahdroo.ir/kindergarten/page/62' => Http::response($this->listHtml(), 200),
            'mahdroo.ir/detail/*' => Http::response($this->detailHtml('9123456789'), 200),
        ]);
        $saved = $svc->scrapeRange(62, 62, $this->svg());
        // 2 links; numberphone dup on both, tel new each time but same tel dup on 2nd detail
        // Legacy `continue` skips only the dup field, row still saves.
        $this->assertSame(2, $saved);
        $this->assertSame(2, numbersmahds::where('name', 'Test Mahd')->count());
    }

    public function test_scrape_range_saves_rows_via_http_fake()
    {
        $svc = new MahdScrapeService();
        Http::fake([
            'mahdroo.ir/kindergarten/page/62' => Http::response($this->listHtml(), 200),
            'mahdroo.ir/detail/*' => Http::response($this->detailHtml('9123456789'), 200),
        ]);
        // Pre-seed tel to force tel-dedupe path on first detail only for tel check variant
        $saved = $svc->scrapeRange(62, 62, $this->svg());
        $this->assertSame(2, $saved);
        $row = numbersmahds::where('name', 'Test Mahd')->first();
        $this->assertNotNull($row);
        $this->assertSame('09123456789', $row->numberphone);
    }
}
```

---

## 7. `/home/me/Documents/projects/pubg-sell.ir.worktrees/parity-mocks/tests/Feature/HamsterParityTest.php`

**Line count: 325**

```php
<?php

namespace Tests\Feature;

use App\Http\Controllers\hamsterkeyController;
use App\Models\hamsterkey\code;
use App\Models\hamsterkey\game;
use App\Models\hamsterkey\login_tmp;
use App\Models\hamsterkey\proxylist;
use App\Models\hamsterkey\UserCode;
use App\Models\User;
use App\Services\HamsterResponseService;
use App\Services\GamePromoClient;
use App\Services\ProxyPool;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Tests\TestCase;

class HamsterParityTest extends TestCase
{
    use RefreshDatabase;

    /**
     * MERGE NOTE: the legacy hamster tables proxylists / login_tmps / logs
     * have NO migration (P0 legacy migration only creates games/codes/user_codes).
     * Tests shim the columns inferred from hamsterkeyController usage; prod MySQL
     * already carries these tables so a dedicated migration was avoided (migrations
     * are P0-owned). MERGE agent may re-home this shim as a proper migration.
     */
    protected function setUp(): void
    {
        parent::setUp();

        if (!Schema::hasTable('proxylists')) {
            Schema::create('proxylists', function (Blueprint $table) {
                $table->id();
                $table->string('url')->nullable();
                $table->string('username')->nullable();
                $table->string('password')->nullable();
                $table->timestamps();
            });
        }
        if (!Schema::hasTable('login_tmps')) {
            Schema::create('login_tmps', function (Blueprint $table) {
                $table->id();
                $table->string('datetime')->nullable();
                $table->string('clientToken')->nullable();
                $table->string('game')->nullable();
                $table->string('status')->nullable();
                $table->timestamps();
            });
        }
        if (!Schema::hasTable('logs')) {
            Schema::create('logs', function (Blueprint $table) {
                $table->id();
                $table->string('datetime')->nullable();
                $table->text('text')->nullable();
                $table->timestamps();
            });
        }
    }

    public function test_has_code_true_triggers_promo()
    {
        $this->assertSame('promo', app(HamsterResponseService::class)->classifyCheckCode(['hasCode' => true]));
    }

    public function test_too_many_register_without_has_code_key_skips_without_fatal()
    {
        // Legacy: `$response['hasCode'] == false` on a keyless array = undefined-index fatal path.
        // Service must return skip cleanly (no warning/exception).
        $this->assertSame(
            'skip',
            app(HamsterResponseService::class)->classifyCheckCode(['error_code' => 'TooManyRegister'])
        );
    }

    public function test_has_code_false_skips()
    {
        $this->assertSame('skip', app(HamsterResponseService::class)->classifyCheckCode(['hasCode' => false]));
    }

    public function test_unknown_response_is_unknown()
    {
        $this->assertSame('unknown', app(HamsterResponseService::class)->classifyCheckCode(['foo' => 'bar']));
        $this->assertSame('unknown', app(HamsterResponseService::class)->classifyCheckCode(null));
    }

    /**
     * G1: x1/x4 quantity snapshot -- showData() fragment must keep the two
     * quantity forms (1 and 4) plus the received-codes table structure.
     */
    public function test_show_data_renders_x1_x4_quantity_forms_and_code_table()
    {
        $user = User::factory()->create(['coins' => 10]);
        $this->actingAs($user);

        $g = game::create([
            'name' => 'HamsterQuest',
            'status' => 'active',
            'image' => '/img/hq.jpg',
            'promoId' => 'promo-1',
            'appToken' => 'app-1',
            'clientOrigin' => 'co-1',
            'eventOrigin' => 'eo-1',
        ]);
        code::create(['game_id' => $g->id, 'game' => 'HamsterQuest', 'code' => 'SNAP-CODE-1', 'status' => 'active']);
        UserCode::create(['user_id' => $user->id, 'game' => 'HamsterQuest', 'code' => 'SNAP-CODE-1', 'created_at' => now()]);

        $html = $this->get('/show/data/hamster')->getContent();

        $this->assertStringContainsString("class='game-box'", $html);
        $this->assertStringContainsString("src='/img/hq.jpg'", $html);
        $this->assertStringContainsString('<h3>HamsterQuest</h3>', $html);
        $this->assertStringContainsString('کدهای موجود: 1', $html);
        $this->assertStringContainsString("action='/get/code/hamster'", $html);
        $this->assertStringContainsString("name='quantity' value='1'", $html);
        $this->assertStringContainsString("name='quantity' value='4'", $html);
        $this->assertStringContainsString('دریافت کد x1', $html);
        $this->assertStringContainsString('دریافت کد x4', $html);
        $this->assertStringContainsString("class='codes-table'", $html);
        $this->assertStringContainsString('SNAP-CODE-1', $html);
        $this->assertStringContainsString("id='code-", $html);
        $this->assertStringContainsString("copyToClipboard('code-", $html);
    }

    /**
     * G1: independent oracle for the x1/x4 quantity snapshot -- claiming 1
     * code then 4 codes deducts coins 1:1 and flips exactly those codes.
     */
    public function test_get_code_x1_then_x4_quantity_claims_snapshot()
    {
        $user = User::factory()->create(['coins' => 20, 'coins_spent' => 0]);
        $this->actingAs($user);

        $g = game::create([
            'name' => 'HamsterQuest',
            'status' => 'active',
            'image' => null,
            'promoId' => 'promo-1',
            'appToken' => 'app-1',
            'clientOrigin' => 'co-1',
            'eventOrigin' => 'eo-1',
        ]);
        foreach (['A1', 'A2', 'A3', 'A4', 'A5'] as $c) {
            code::create(['game_id' => $g->id, 'game' => 'HamsterQuest', 'code' => $c, 'status' => 'active']);
        }

        $this->post('/get/code/hamster', ['game' => 'HamsterQuest', 'quantity' => 1])->assertRedirect('/');
        $user->refresh();
        $this->assertSame(19, $user->coins);
        $this->assertSame(1, $user->coins_spent);
        $this->assertDatabaseHas('user_codes', ['user_id' => $user->id, 'code' => 'A1']);
        $this->assertDatabaseMissing('user_codes', ['code' => 'A2']);

        $this->post('/get/code/hamster', ['game' => 'HamsterQuest', 'quantity' => 4])->assertRedirect('/');
        $user->refresh();
        $this->assertSame(15, $user->coins);
        $this->assertSame(5, $user->coins_spent);
        foreach (['A2', 'A3', 'A4', 'A5'] as $c) {
            $this->assertDatabaseHas('user_codes', ['user_id' => $user->id, 'code' => $c]);
        }
        $this->assertSame('used', code::where('code', 'A1')->value('status'));
        $this->assertSame('used', code::where('code', 'A5')->value('status'));
    }

    /**
     * G1: proxy refresh snapshot -- ProxyPool::refresh() must persist webshare
     * proxies exactly in response order (url + credentials) via Http::withToken().
     * RED: ProxyPool class missing on legacy curl stack.
     */
    public function test_proxy_pool_refresh_saves_proxies_in_response_order()
    {
        Config::set('secrets.webshare.keys', ['key-a', 'key-b']);

        Http::fake(function ($request) {
            if ($request->hasHeader('Authorization', 'Token key-b')) {
                return Http::response([
                    'results' => [
                        ['proxy_address' => '10.0.0.4', 'port' => 8004, 'username' => 'u4', 'password' => 'p4'],
                    ],
                ], 200);
            }

            return Http::response([
                'results' => [
                    ['proxy_address' => '10.0.0.1', 'port' => 8001, 'username' => 'u1', 'password' => 'p1'],
                    ['proxy_address' => '10.0.0.2', 'port' => 8002, 'username' => null, 'password' => null],
                    ['proxy_address' => '10.0.0.3', 'port' => 8003, 'username' => 'u3', 'password' => 'p3'],
                ],
            ], 200);
        });

        $saved = app(ProxyPool::class)->refresh();

        $this->assertSame(4, $saved);
        $this->assertSame(
            ['10.0.0.1:8001', '10.0.0.2:8002', '10.0.0.3:8003', '10.0.0.4:8004'],
            proxylist::orderBy('id')->get()->map(fn ($p) => $p->url)->all()
        );
        $this->assertSame('u1', proxylist::where('url', '10.0.0.1:8001')->value('username'));
        $this->assertSame('p3', proxylist::where('url', '10.0.0.3:8003')->value('password'));

        Http::assertSent(function ($request) {
            return $request->url() === 'https://proxy.webshare.io/api/v2/proxy/list/?mode=direct'
                && $request->hasHeader('Authorization', 'Token key-a');
        });
        Http::assertSent(function ($request) {
            return $request->hasHeader('Authorization', 'Token key-b');
        });
    }

    /**
     * G1: proxy rotation order snapshot -- the pool exposes proxy URLs in DB
     * insertion order (the order the legacy proxy loop iterates).
     */
    public function test_proxy_rotation_order_matches_db_insertion_order()
    {
        proxylist::create(['url' => '1.1.1.1:1111', 'username' => 'a', 'password' => 'b']);
        proxylist::create(['url' => '2.2.2.2:2222']);
        proxylist::create(['url' => '3.3.3.3:3333']);

        $this->assertSame(
            ['1.1.1.1:1111', '2.2.2.2:2222', '3.3.3.3:3333'],
            app(ProxyPool::class)->rotationOrder()
        );
    }

    /**
     * G1: register-event Http::fake sequence -- the three legacy proxy modes
     * (false -> no proxy, true -> webshare rotating proxy, free -> pool proxy)
     * must collapse onto ONE GamePromoClient::registerEvent() path carrying the
     * same endpoint, body (promoId/eventOrigin/eventId) and bearer token.
     * RED: GamePromoClient class missing on legacy curl stack.
     */
    public function test_game_promo_client_register_event_single_path_all_proxy_modes()
    {
        Http::fake([
            'api.gamepromo.io/*' => Http::response(['hasCode' => true], 200),
        ]);

        $client = app(GamePromoClient::class);
        foreach ([
            null,
            'http://invalid:invalid@p.webshare.io:80',
            'http://u:p@9.9.9.9:9999',
        ] as $proxy) {
            $client->registerEvent([
                'promoId' => 'promo-c',
                'eventId' => '00000000-0000-4000-8000-000000000001',
                'eventOrigin' => 'eo-c',
            ], 'tok-' . md5($proxy), $proxy);
        }

        $records = Http::recorded();
        $this->assertCount(3, $records, 'All three proxy modes hit the same single register-event path');

        foreach ($records as [$request]) {
            $this->assertSame('https://api.gamepromo.io/promo/register-event', $request->url());
            $this->assertSame('POST', $request->method());
            $this->assertSame('promo-c', $request['promoId'] ?? null);
            $this->assertSame('eo-c', $request['eventOrigin'] ?? null);
            $this->assertSame('00000000-0000-4000-8000-000000000001', $request['eventId'] ?? null);
            $auth = $request->header('Authorization', []);
            $this->assertStringStartsWith('Bearer tok-', $auth[0] ?? '');
        }
    }

    /**
     * G1: register-event Http::fake sequence through the farming loop -- two
     * active logins must each fire register-event then create-code and mark the
     * login used. GREEN after GamePromoClient.
     *
     * Quirks preserved (== [] loose-comparison on a single code lookup):
     *  - a brand-new promoCode is persisted (first() is null and null == [] is true);
     *  - a promoCode that already exists is silently skipped (a Model == [] is false),
     *    so the duplicate row is never re-inserted.
     */
    public function test_check_code_farming_loop_hits_register_event_and_preserves_dup_quirk()
    {
        $g = game::create([
            'name' => 'CollapseGame',
            'status' => 'active',
            'image' => null,
            'promoId' => 'promo-c',
            'appToken' => 'app-c',
            'clientOrigin' => 'co-c',
            'eventOrigin' => 'eo-c',
        ]);

        foreach (['tok-farm-1', 'tok-farm-2'] as $tok) {
            login_tmp::create([
                'datetime' => now(),
                'clientToken' => $tok,
                'game' => 'CollapseGame',
                'status' => 'active',
            ]);
        }
        code::create(['game_id' => $g->id, 'game' => 'CollapseGame', 'code' => 'DUP-CODE', 'status' => 'active']);

        Http::fake([
            'api.gamepromo.io/promo/register-event' => Http::response(['hasCode' => true], 200),
            'api.gamepromo.io/promo/create-code' => Http::sequence()
                ->push(['promoCode' => 'NEW-CODE-1'], 200)
                ->push(['promoCode' => 'DUP-CODE'], 200),
        ]);

        app(hamsterkeyController::class)->check_code(false);

        $this->assertSame(2, login_tmp::where('status', 'used')->count());
        $this->assertDatabaseHas('codes', ['game' => 'CollapseGame', 'code' => 'NEW-CODE-1']);
        $this->assertSame(
            1,
            code::where(['game' => 'CollapseGame', 'code' => 'DUP-CODE'])->count(),
            'existing promo code must be skipped, never re-inserted (Model == [] quirk)'
        );

        $urls = Http::recorded()->map(fn ($call) => $call[0]->url());
        $this->assertSame(2, $urls->filter(fn ($u) => $u === 'https://api.gamepromo.io/promo/register-event')->count());
        $this->assertSame(2, $urls->filter(fn ($u) => $u === 'https://api.gamepromo.io/promo/create-code')->count());
    }
}
```

---

## 8. `/home/me/Documents/projects/pubg-sell.ir.worktrees/parity-mocks/tests/Feature/InternationalPaymentTest.php`

**Line count: 105**

```php
<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Mockery;
use Srmklive\PayPal\Services\PayPal as PayPalClient;

class InternationalPaymentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Ensure the table exists for the test if it's not in migrations
        // But let's hope it is or RefreshDatabase handles it.
        // If not, we might need a manual migration in the test.
    }

    /**
     * @runInSeparateProcess
     * @preserveGlobalState disabled
     */
    public function test_handle_payment_redirects_to_paypal()
    {
        $mock = Mockery::mock('overload:' . PayPalClient::class);
        $mock->shouldReceive('setApiCredentials')->andReturnNull();
        $mock->shouldReceive('getAccessToken')->andReturn(['access_token' => 'mock-token']);
        $mock->shouldReceive('createOrder')->andReturn([
            'id' => 'mock-id',
            'links' => [
                ['rel' => 'approve', 'href' => 'https://www.paypal.com/approve/mock-id']
            ]
        ]);

        // We use the route that calls handlePayment
        // Note: We need to make sure the route is registered or call the controller directly.
        // Since many routes are commented out in web.php, I'll use a direct call if route() fails.
        
        try {
            $url = route('paypalaport', ['price' => 10, 'crypto' => 'EUR']);
            $response = $this->get($url);
            $response->assertRedirect('https://www.paypal.com/approve/mock-id');
        } catch (\Symfony\Component\Routing\Exception\RouteNotFoundException) {
            $this->markTestSkipped('Route paypalaport not found. Ensure it is uncommented in web.php');
        }
    }

    public function test_payeer_success_logs_to_database()
    {
        config(['payeer.merchant_key' => 'test_secret_key']);

        $arHash = [
            'OP123',
            'PAYEER',
            '2023-10-27',
            '2023-10-27',
            'SHOP123',
            '12345',
            '10.00',
            'USD',
            'Test Payment',
            'success',
            'test_secret_key'
        ];
        $sign_hash = strtoupper(hash('sha256', implode(":", $arHash)));

        $payload = [
            'm_orderid' => '12345',
            'm_operation_id' => 'OP123',
            'm_operation_ps' => 'PAYEER',
            'm_operation_date' => '2023-10-27',
            'm_operation_pay_date' => '2023-10-27',
            'm_shop' => 'SHOP123',
            'm_amount' => '10.00',
            'm_curr' => 'USD',
            'm_status' => 'success',
            'm_sign' => $sign_hash,
            'm_desc' => 'Test Payment',
            'lang' => 'en',
        ];

        // Directly call the controller if route is missing
        $response = $this->post('/payeer/success', $payload);

        if ($response->status() == 404) {
            $controller = new \App\Http\Controllers\LaravelPayeerCheckoutController();
            $request = new \Illuminate\Http\Request($payload);
            // Mocking $_SERVER for REMOTE_ADDR
            $_SERVER['REMOTE_ADDR'] = '127.0.0.1';
            $response = $controller->payeerSuccess($request);
            $this->assertInstanceOf(\Illuminate\View\View::class, $response);
        } else {
            $response->assertStatus(200);
            $response->assertViewIs('auth.msg');
        }

        // No DB assertion: payeerpays is DEAD/TABLE-ABSENT by design (route commented
        // out web.php:149-154, excluded from migrations per docs/p3-schema-as-used.md);
        // payeerSuccess()'s write to it always falls into the controller's catch.
    }
}
```

---

## 9. `/home/me/Documents/projects/pubg-sell.ir.worktrees/parity-mocks/tests/Feature/PaymentRouterTest.php`

**Line count: 84**

```php
<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;

class PaymentRouterTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test connect renders the Saman form via PaymentService and sets cookies.
     */
    public function test_connect_renders_saman_form_and_sets_cookies()
    {
        $this->mock(PaymentService::class, function ($mock) {
            $mock->shouldReceive('initiateSamanPayment')
                ->once()
                ->with(1000, url('/pingpong/backepay'))
                ->andReturn('<form id="paymentForm" action="https://sep.shaparak.ir/Payment.aspx">');
        });

        $response = $this->get('/pingpong/epay?price=1000&noe=test_product&javaz=test_javaz');

        $response->assertOk();
        $response->assertSee('https://sep.shaparak.ir/Payment.aspx');

        // Check cookies
        $response->assertCookie('epayprice', 1000);
        $response->assertCookie('epaynoe', 'test_product');
        $response->assertCookie('epayjavaz', 'test_javaz');
    }

    /**
     * Test backpay handles a successful verification and records a payer row.
     */
    public function test_backpay_handles_success()
    {
        $this->mock(PaymentService::class, function ($mock) {
            $mock->shouldReceive('verify')->once()->andReturn([true, 'Payment successful', 1000]);
        });

        $cookies = [
            'epayprice' => 1000,
            'epaynoe' => 'test_product',
            'epayjavaz' => 'test_javaz',
        ];

        $response = $this->withCookies($cookies)
            ->get('/pingpong/backepay?State=OK&ResNum=RES123&RefNum=REF123');

        $response->assertOk();
        $content = json_decode($response->getContent());
        $this->assertEquals('success', $content->status);
        $this->assertEquals(1000, $content->price);

        // Verify the legacy payer audit row is still written
        $this->assertDatabaseHas('payers', [
            'price' => 1000,
            'noe' => 'test_product',
            'trackcode' => 'REF123',
            'refid' => 'REF123',
        ]);
    }

    /**
     * Test backpay returns an error JSON when verification fails.
     */
    public function test_backpay_handles_failure()
    {
        $this->mock(PaymentService::class, function ($mock) {
            $mock->shouldReceive('verify')->once()->andReturn([false, 'Payment failed', 0]);
        });

        $response = $this->get('/pingpong/backepay');

        $response->assertOk();
        $content = json_decode($response->getContent());
        $this->assertEquals('error', $content->status);
        $this->assertEquals('Payment failed', $content->text);
    }
}
```

---

## 10. `/home/me/Documents/projects/pubg-sell.ir.worktrees/parity-mocks/tests/Feature/KycGatewayTest.php`

**FILE DOES NOT EXIST.**

---

## Summary Table

| # | File | Status | Lines |
|---|------|--------|-------|
| 1 | `tests/Feature/CpuSplitParityTest.php` | Exists | 456 |
| 2 | `tests/Feature/NotifyParityTest.php` | Exists | 427 |
| 3 | `tests/Feature/BotSupportServiceTest.php` | Exists | 324 |
| 4 | `tests/Feature/TelegramAutomationTest.php` | Exists | 171 |
| 5 | `tests/Feature/FinanceParityTest.php` | Exists | 256 |
| 6 | `tests/Feature/ScrapeParityTest.php` | Exists | 167 |
| 7 | `tests/Feature/HamsterParityTest.php` | Exists | 325 |
| 8 | `tests/Feature/InternationalPaymentTest.php` | Exists | 105 |
| 9 | `tests/Feature/PaymentRouterTest.php` | Exists | 84 |
| 10 | `tests/Feature/KycGatewayTest.php` | **NOT FOUND** | -- |
