# Subagent report `ses_f7425a1b5ffeUUY9BrGESKe3Xx`

- agent: `explore`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f7425d444ffeTB8jBwV055Blea`
- title: Explore test infrastructure (@explore subagent)
- started: 2026-09-10T15:05:39Z
- messages: 7
- tokens in/out/reasoning: 10127/7033/0

---

The P3BotApiTest.php file was listed by glob but doesn't exist on disk (likely deleted between the glob scan and the read). The directory listing confirms it is not present.

Here is a complete summary of every file found, with full contents:

---

## File 1: `/home/me/Documents/projects/pubg-sell.ir/tests/CleanTestCase.php`

```php
<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;

/**
 * Shared harness for clean-layer (App\Models\P3) tests.
 *
 * Migrates ONLY database/migrations_p3 into a file-backed sqlite DB so the
 * clean schema (users, listings, ...) can be exercised without colliding
 * with the legacy migration set used by the rest of the suite.
 *
 * Uses a distinct connection name ("clean_test") so it never touches the
 * default sqlite :memory: DB used by legacy tests.
 */
abstract class CleanTestCase extends BaseTestCase
{
    use CreatesApplication;

    protected string $cleanConnection = 'clean_test';

    protected function setUp(): void
    {
        parent::setUp();

        $this->configureCleanConnection();

        $this->artisan('migrate:fresh', [
            '--database' => $this->cleanConnection,
            '--path'      => 'database/migrations_p3',
            '--force'     => true,
        ])->run();
    }

    protected function configureCleanConnection(): void
    {
        $path = storage_path('framework/testing/clean-test-' . md5(getmypid() ?? rand()) . '.sqlite');

        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0777, true);
        }

        if (! file_exists($path)) {
            touch($path);
        }

        config(['database.connections.clean_test' => [
            'driver'                  => 'sqlite',
            'database'                => $path,
            'prefix'                  => '',
            'foreign_key_constraints' => true,
        ]]);

        $this->app->useDatabasePath(base_path());
        DB::purge($this->cleanConnection);
    }
}
```

**Key details:**
- Extends Laravel's `BaseTestCase`, uses `CreatesApplication` trait.
- Creates a **separate SQLite file-backed database** connection named `clean_test` (not `:memory:`), so P3 clean-layer tests never collide with the legacy in-memory DB.
- Runs `migrate:fresh` with `--path database/migrations_p3` on the `clean_test` connection during `setUp()`.
- Each test process gets a unique DB file keyed by `getmypid()`.

---

## File 2: `/home/me/Documents/projects/pubg-sell.ir/tests/Unit/CleanSchemaNamingTest.php`

```php
<?php

namespace Tests\Unit;

use Illuminate\Support\Facades\DB;
use Tests\CleanTestCase;

/**
 * Guards P3-N canonical naming: every clean column must be Laravel-standard.
 * Fails if legacy-leaked names (ref_num, kindof...) reappear in migrations_p3.
 */
class CleanSchemaNamingTest extends CleanTestCase
{
    protected function cleanTables(): array
    {
        $rows = DB::connection($this->cleanConnection)
            ->select("SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%'");

        return array_values(array_diff(
            array_column($rows, 'name'),
            ['migrations']
        ));
    }

    protected function cleanColumns(string $table): array
    {
        $columns = DB::connection($this->cleanConnection)
            ->select("PRAGMA table_info('" . str_replace("'", "''", $table) . "')");

        return array_column($columns, 'name');
    }

    public function test_legacy_column_names_are_absent_from_clean_schema(): void
    {
        $forbidden = ['ref_num', 'res_num', 'kindof', 'getgift', 'typeuser',
            'row_member', 'row_sell', 'image_map', 'wallet_ref'];

        $found = [];

        foreach ($this->cleanTables() as $table) {
            foreach ($this->cleanColumns($table) as $column) {
                if (in_array($column, $forbidden, true)) {
                    $found[] = "$table.$column";
                }
            }
        }

        $this->assertSame([], $found, 'Legacy-leaked column names found in clean schema');
    }

    public function test_no_bare_key_or_group_columns(): void
    {
        $found = [];

        foreach ($this->cleanTables() as $table) {
            foreach ($this->cleanColumns($table) as $column) {
                if (in_array($column, ['key', 'group'], true)) {
                    $found[] = "$table.$column";
                }
            }
        }

        $this->assertSame([], $found, "Bare 'key'/'group' columns found (use setting_key / section)");
    }

    public function test_clean_tables_use_laravel_plural_snake_case(): void
    {
        foreach ($this->cleanTables() as $table) {
            $this->assertTrue(
                str_ends_with($table, 's'),
                "Table '$table' should be plural snake_case"
            );
            $this->assertMatchesRegularExpression(
                '/^[a-z][a-z0-9_]*[a-z0-9]$/',
                $table,
                "Table '$table' must be snake_case"
            );
        }
    }

    public function test_clean_schema_has_expected_table_count(): void
    {
        $this->assertSame(33, count($this->cleanTables()));
    }
}
```

**Key details:**
- Extends `CleanTestCase` (the P3-specific harness).
- 4 tests that validate the P3 clean schema: no legacy column names, no bare `key`/`group` columns, all tables are plural snake_case, and exactly 33 tables exist.
- Queries the SQLite schema directly via `sqlite_master` and `PRAGMA table_info`.

---

## File 3: `/home/me/Documents/projects/pubg-sell.ir/phpunit.xml`

```xml
<?xml version="1.0" encoding="UTF-8"?>
<phpunit xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
         xsi:noNamespaceSchemaLocation="./vendor/phpunit/phpunit/phpunit.xsd"
         bootstrap="vendor/autoload.php"
         colors="true"
>
    <testsuites>
        <testsuite name="Unit">
            <directory suffix="Test.php">./tests/Unit</directory>
        </testsuite>
        <testsuite name="Feature">
            <directory suffix="Test.php">./tests/Feature</directory>
        </testsuite>
    </testsuites>
    <groups>
        <exclude>
            <group>legacy-die-flow</group>
        </exclude>
    </groups>
    <coverage processUncoveredFiles="true">
        <include>
            <directory suffix=".php">./app</directory>
        </include>
    </coverage>
    <php>
        <server name="APP_KEY" value="base64:7565gr4es5gr4es5gr4es5gr4es5gr4es5gr4es5gr4="/>
        <server name="APP_ENV" value="testing"/>
        <server name="BCRYPT_ROUNDS" value="4"/>
        <server name="CACHE_DRIVER" value="array"/>
        <server name="DB_CONNECTION" value="sqlite"/>
        <server name="DB_DATABASE" value=":memory:"/>
        <server name="MAIL_MAILER" value="array"/>
        <server name="QUEUE_CONNECTION" value="sync"/>
        <server name="SESSION_DRIVER" value="array"/>
        <server name="TELESCOPE_ENABLED" value="false"/>
    </php>
</phpunit>
```

**Key details:**
- Two suites: `Unit` and `Feature`, both scanning `./tests/{Unit,Feature}` for `*Test.php`.
- Default DB is **SQLite `:memory:`** -- this is the legacy/default connection. P3 tests override this via `CleanTestCase`.
- Group `legacy-die-flow` is excluded.
- Coverage includes all `.php` files under `./app`.

---

## File 4: `/home/me/Documents/projects/pubg-sell.ir/tests/TestCase.php`

```php
<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

/**
 * Shared test harness contract (P0-F4).
 *
 * - DB: phpunit.xml forces sqlite `:memory:` (DB_CONNECTION=sqlite,
 *   DB_DATABASE=:memory:). DB-backed feature tests MUST use the
 *   RefreshDatabase trait (already the norm in tests/Feature/*).
 * - Models: factories live in database/factories/* — the ONLY build entry
 *   for DB rows in tests. Inventory: BuyFactory, SBPaymentFactory,
 *   MoarefFactory, ClashFactory, UserFactory, UcFactory. Add a factory for
 *   a model before referencing it in a new suite; never hand-insert rows.
 * - Seed: DatabaseSeeder keeps the minimal cms admin row via env placeholders
 *   (no live values). Feature suites that need data create it with factories
 *   inside the test, not by calling seeder.
 * - Live-structure mocks for lane parity tests may use these factories to
 *   shape rows matching legacy schema (see tests/Feature/*ParityTest.php).
 */
abstract class TestCase extends BaseTestCase
{
    use CreatesApplication;
}
```

---

## File 5: `/home/me/Documents/projects/pubg-sell.ir/tests/Unit/ModelRelationTest.php`

```php
<?php

namespace Tests\Unit;

use App\Models\BotOffer;
use App\Models\BotSubgroup;
use App\Models\BotUser;
use App\Models\buy;
use App\Models\clash;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModelRelationTest extends TestCase
{
    use RefreshDatabase;

    public function test_buy_belongs_to_clash_and_user_scopes_exist(): void
    {
        $this->assertTrue(method_exists(\App\Models\buy::class, 'clash'));
        $this->assertTrue(method_exists(\App\Models\clash::class, 'scopeVip'));
    }

    public function test_buy_belongs_to_clash_relation_resolves(): void
    {
        $seller = User::factory()->create(['username' => '09120000001']);
        $ad = clash::factory()->create([
            'numberical' => $seller->username,
            'ss' => 'no',
            'status' => 'active',
        ]);
        $order = buy::factory()->create([
            'row_sell' => $ad->id,
            'numberical' => $seller->username,
        ]);

        $relation = (new buy)->clash();
        $this->assertInstanceOf(BelongsTo::class, $relation);
        $this->assertTrue($order->clash->is($ad));
    }

    public function test_clash_belongs_to_user_relation_resolves(): void
    {
        $seller = User::factory()->create(['username' => '09120000002']);
        $ad = clash::factory()->create(['numberical' => $seller->username]);

        $relation = (new clash)->user();
        $this->assertInstanceOf(BelongsTo::class, $relation);
        $this->assertTrue($ad->user->is($seller));
    }

    public function test_clash_active_pinned_vip_scopes_filter(): void
    {
        $active  = clash::factory()->create(['ss' => 'no', 'attr' => 'pin', 'price' => 25000000]);
        $sold    = clash::factory()->create(['ss' => 'yes', 'attr' => 'pin', 'price' => 25000000]);
        $normal  = clash::factory()->create(['ss' => 'no', 'attr' => 'yes', 'price' => 1000]);

        $this->assertTrue(clash::active()->get()->contains('id', $active->id));
        $this->assertFalse(clash::active()->get()->contains('id', $sold->id));

        $this->assertTrue(clash::pinned()->get()->contains('id', $active->id));
        $this->assertFalse(clash::pinned()->get()->contains('id', $normal->id));

        $this->assertTrue(clash::vip()->get()->contains('id', $active->id));
        $this->assertFalse(clash::vip()->get()->contains('id', $normal->id));
    }

    public function test_clash_ordered_scope_applies_sort(): void
    {
        clash::factory()->create(['price' => 100]);
        clash::factory()->create(['price' => 300]);
        clash::factory()->create(['price' => 200]);

        $this->assertSame([300, 200, 100], clash::ordered('price', 'DESC')->pluck('price')->all());
        $this->assertSame([100, 200, 300], clash::ordered('price', 'ASC')->pluck('price')->all());
        $this->assertSame(3, clash::ordered()->count());
    }

    public function test_bot_user_relations_exist(): void
    {
        $this->assertTrue(method_exists(BotUser::class, 'subgroups'));
        $this->assertTrue(method_exists(BotUser::class, 'referrals'));
        $this->assertTrue(method_exists(BotUser::class, 'offers'));

        $this->assertInstanceOf(HasMany::class, (new BotUser)->subgroups());
        $this->assertInstanceOf(HasMany::class, (new BotUser)->referrals());
        $this->assertInstanceOf(HasMany::class, (new BotUser)->offers());
        $this->assertSame(BotSubgroup::class, get_class((new BotUser)->subgroups()->getRelated()));
        $this->assertSame(BotOffer::class, get_class((new BotUser)->offers()->getRelated()));
    }
}
```

**Key details:**
- Uses `RefreshDatabase` trait + extends `TestCase` (default `:memory:` SQLite).
- Tests **legacy models** (`buy`, `clash`, `User`, `BotUser`, `BotSubgroup`, `BotOffer`) -- these are NOT P3 models.
- Pattern: create via factories, assert relationship types (`BelongsTo`, `HasMany`), assert scope filtering.

---

## File 6: `/home/me/Documents/projects/pubg-sell.ir/tests/Unit/ConfigTest.php`

```php
<?php

namespace Tests\Unit;

use Tests\TestCase;

class ConfigTest extends TestCase
{
    public function test_config_secrets_are_accessible()
    {
        $this->assertEquals('test_madeline_auth_token_12345', config('secrets.madeline_auth'));
        $this->assertEquals('test_sms_ir_api_key_123456', config('secrets.sms_ir.api_key'));
    }

    public function test_canonical_config_keys_exist_without_live_values(): void
    {
        $this->assertNotEmpty(config('sms.templates.verify'));
        $this->assertNotEmpty(config('sms.line_number'));
        $this->assertNotEmpty(config('telegram.channels'));
        $this->assertNotEmpty(config('telegram.peers'));
        $this->assertNotEmpty(config('notifications'));
        $this->assertNotEmpty(config('listing.vip_gate'));
        $this->assertNotEmpty(config('listing.presoff_tiers'));
        $this->assertNotEmpty(config('listing.games'));
        $this->assertNotEmpty(config('listing.sorts'));
        $this->assertNotEmpty(config('site.backlinks.tokens'));
        $this->assertNotEmpty(config('site.contacts'));

        $this->assertStringNotContainsString(
            (string) env('SITE_CONTACT_PHONE_LIVE', 'LIVE-PHONE-SENTINEL-ABSENT'),
            json_encode(config('site'))
        );
    }
}
```

---

## File 7: `/home/me/Documents/projects/pubg-sell.ir/tests/Unit/InputSanitizerTest.php`

```php
<?php

namespace Tests\Unit;

use App\Services\LegacyInputService;
use Tests\TestCase;

// Post-createinput (L2.3g deleted): service is source of truth.
class InputSanitizerTest extends TestCase
{
    public function test_converttoinit_converts_persian_digits_to_english()
    {
        $this->assertEquals('0123456789', LegacyInputService::convertToInit('۰۱۲۳۴۵۶۷۸۹'));
    }

    public function test_randcode_generates_correct_length_and_type()
    {
        $svc = new LegacyInputService();
        $code = $svc->randcode(10, 10);
        $this->assertEquals(20, strlen($code));
        $code = $svc->randcode(0, 6);
        $this->assertEquals(6, strlen($code));
        $this->assertTrue(is_numeric($code));
        $code = $svc->randcode(5, 0);
        $this->assertEquals(5, strlen($code));
        $this->assertMatchesRegularExpression('/^[a-zA-Z]+$/', $code);
    }

    public function test_porsel_codes_logic()
    {
        $this->assertEquals('Not Synced', LegacyInputService::setinfortoen('نشده', true));
        $this->assertEquals('Synced', LegacyInputService::setinfortoen('شده', true));
        $this->assertEquals('Global', LegacyInputService::setinfortoen('گلوبال', true));
    }
}
```

---

## File 8: `/home/me/Documents/projects/pubg-sell.ir/tests/Unit/KycGatewayTest.php`

```php
<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Http\Controllers\authuserController;
use Illuminate\Support\Facades\Http;

class KycGatewayTest extends TestCase
{
    public function test_card_to_iban_payload_and_response()
    {
        $cardNumber = '6037991234567890';
        $mockResponse = [
            'status' => 'done',
            'result' => [
                'iban' => 'IR123456789012345678901234',
                'bank' => 'MELLI'
            ]
        ];

        Http::fake([
            '*proxy.php?endpoint=v1%2Fconvert%2Fcard-to-iban' => Http::response($mockResponse, 200)
        ]);

        $controller = new authuserController();
        $result = $controller->CardToIban($cardNumber);

        $this->assertEquals('done', $result->status);
        $this->assertEquals('IR123456789012345678901234', $result->result->iban);

        Http::assertSent(function ($request) use ($cardNumber) {
            return $request->url() == 'http://100.100.7.100:10449/proxy.php?endpoint=v1%2Fconvert%2Fcard-to-iban' &&
                   $request['number'] === $cardNumber;
        });
    }

    public function test_match_national_with_mobile_payload_and_response()
    {
        $nationalCode = '1234567890';
        $mobileNumber = '09123456789';
        $mockResponse = [
            'status' => 'done',
            'result' => [
                'matched' => true
            ]
        ];

        Http::fake([
            '*proxy.php?endpoint=v1%2Fmatch%2Fnational-with-mobile' => Http::response($mockResponse, 200)
        ]);

        $controller = new authuserController();
        $result = $controller->MatchNationalWithMobile($nationalCode, $mobileNumber);

        $this->assertEquals('done', $result->status);
        $this->assertTrue($result->result->matched);

        Http::assertSent(function ($request) use ($nationalCode, $mobileNumber) {
            return $request->url() == 'http://100.100.7.100:10449/proxy.php?endpoint=v1%2Fmatch%2Fnational-with-mobile' &&
                   $request['nationalCode'] === $nationalCode &&
                   $request['mobileNumber'] === $mobileNumber;
        });
    }

    public function test_get_card_info_payload_and_response()
    {
        $cardNumber = '6037991234567890';
        $mockResponse = [
            'status' => 'done',
            'result' => [
                'bank' => 'MELLI',
                'type' => 'DEBIT'
            ]
        ];

        Http::fake([
            '*proxy.php?endpoint=v1%2Finfo%2Fcard-info' => Http::response($mockResponse, 200)
        ]);

        $controller = new authuserController();
        $result = $controller->GetCardInfo($cardNumber);

        $this->assertEquals('done', $result->status);
        $this->assertEquals('MELLI', $result->result->bank);

        Http::assertSent(function ($request) use ($cardNumber) {
            return $request->url() == 'http://100.100.7.100:10449/proxy.php?endpoint=v1%2Finfo%2Fcard-info' &&
                   $request['number'] === $cardNumber;
        });
    }

    public function test_direct_api_mode()
    {
        Http::fake([
            'https://ehraz.io/api/*' => Http::response(['status' => 'ok'], 200)
        ]);

        $controller = new authuserController('test-token', false);
        $controller->GetCardInfo('1234');

        Http::assertSent(function ($request) {
            return strpos($request->url(), 'https://ehraz.io/api/v1/info/card-info') === 0;
        });
    }
}
```

---

## File 9: `/home/me/Documents/projects/pubg-sell.ir/tests/Unit/WalletControllerTest.php`

```php
<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Models\User;
use App\Models\cachelog;
use App\Services\AdminFinancialService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;

class WalletControllerTest extends TestCase
{
    use RefreshDatabase;

    protected $user;
    protected $financialService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create([
            'username'  => 'test_user',
            'cache'     => 1000,
            'auth'      => 'true',
            'gifttoall' => 'no'
        ]);

        Auth::login($this->user);
        $this->financialService = app(AdminFinancialService::class);

        $_SERVER['REMOTE_ADDR'] = '127.0.0.1';
    }

    public function test_cpu_adds_balance_correctly()
    {
        $price = 500;
        $description = 'Recharge Test';

        $refid = $this->financialService->processWalletDeposit($price, $description, true, true);

        $this->user->refresh();
        $this->assertEquals(1500, $this->user->cache);

        $this->assertDatabaseHas('cachelogs', [
            'refid'      => $refid,
            'username'   => 'test_user',
            'pricepay'   => $price,
            'pricerest'  => 1500,
            'noepay'     => '+',
            'status'     => 1
        ]);
    }

    public function test_cpu_subtracts_balance_correctly()
    {
        $price = 200;
        $description = 'Purchase Test';

        $refid = $this->financialService->processWalletDeposit($price, $description, true, false);

        $this->user->refresh();
        $this->assertEquals(800, $this->user->cache);

        $this->assertDatabaseHas('cachelogs', [
            'refid'      => $refid,
            'username'   => 'test_user',
            'pricepay'   => $price,
            'pricerest'  => 800,
            'noepay'     => '-',
            'status'     => 1
        ]);
    }

    public function test_kasr_finalizes_pending_transaction()
    {
        $price = 300;
        $refid = $this->financialService->processWalletDeposit($price, 'Pending Item', false, false);

        $this->user->refresh();
        $this->assertEquals(1000, $this->user->cache);

        $result = $this->financialService->processSettlement($refid, false);

        $this->assertEquals('ok', $result);
        $this->user->refresh();
        $this->assertEquals(700, $this->user->cache);

        $this->assertDatabaseHas('cachelogs', [
            'refid'     => $refid,
            'status'    => 1,
            'pricerest' => 700
        ]);
    }

    public function test_kasr_prevents_double_spending()
    {
        $refid = $this->financialService->processWalletDeposit(100, 'Double Spend Check', false, false);

        $this->financialService->processSettlement($refid, false);

        $result = $this->financialService->processSettlement($refid, false);

        $this->assertEquals('این تراکنش قبلا انجام شده', $result);
        $this->user->refresh();
        $this->assertEquals(900, $this->user->cache);
    }

    public function test_kasr_denies_access_to_other_users_transaction()
    {
        $refid = $this->financialService->processWalletDeposit(100, 'Other User Transaction', false, false);

        $otherUser = User::factory()->create(['username' => 'hacker']);
        Auth::login($otherUser);

        $result = $this->financialService->processSettlement($refid, false);

        $this->assertEquals('شما دسترسی پرداخت فیش را ندارید', $result);
    }
}
```

---

## Complete `tests/Unit/` directory listing

```
tests/Unit/
  CleanSchemaNamingTest.php    (2632 bytes, Sep 10 17:04) -- P3 schema guard
  ConfigTest.php               (1523 bytes, Sep  9 22:52) -- config key assertions
  InputSanitizerTest.php       (1226 bytes, Sep  9 01:32) -- legacy input service
  KycGatewayTest.php           (3791 bytes, Sep  6 01:01) -- KYC HTTP gateway
  ModelRelationTest.php        (3709 bytes, Sep  9 23:17) -- legacy model relations
  WalletControllerTest.php     (4268 bytes, Sep  9 01:32) -- wallet financial service
```

---

## Test infrastructure summary

| Aspect | Detail |
|---|---|
| **Base test class** | `Tests\TestCase` extends Laravel's `BaseTestCase`, uses `CreatesApplication` |
| **Default DB** | SQLite `:memory:` via `phpunit.xml` env vars |
| **DB-backed tests** | Use `RefreshDatabase` trait (e.g., `ModelRelationTest`, `WalletControllerTest`) |
| **P3-specific harness** | `Tests\CleanTestCase` -- creates a **separate file-backed SQLite** on `clean_test` connection, runs `migrate:fresh --path database/migrations_p3` |
| **P3 test example** | `CleanSchemaNamingTest` -- extends `CleanTestCase`, validates schema naming conventions |
| **Legacy model tests** | `ModelRelationTest` -- tests `buy`, `clash`, `User`, `BotUser` relations (NOT P3 models) |
| **Factory-based** | All DB tests use factories from `database/factories/*`; never hand-insert rows |
| **Excluded group** | `legacy-die-flow` tests are excluded from the default run |
| **No P3 model unit tests yet** | The only P3-layer test (`CleanSchemaNamingTest`) validates schema structure, not model behavior (relations, scopes, mutators). A `P3BotApiTest.php` was listed by glob but does not exist on disk -- it was likely deleted. |
