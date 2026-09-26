# Subagent report `ses_f7425aed3ffeRNjXpu9jGSeaTW`

- agent: `explore`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f7425d444ffeTB8jBwV055Blea`
- title: Explore payment migrations (@explore subagent)
- started: 2026-09-10T15:05:35Z
- messages: 5
- tokens in/out/reasoning: 51689/7516/0

---

Here is the complete inventory of every file requested, with full contents and clear file path labels.

---

## MIGRATION FILES (database/migrations_p3/)

---

### FILE: `/home/me/Documents/projects/pubg-sell.ir/database/migrations_p3/2026_09_10_000011_create_sbpayments_table.php`

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sb_payments', function (Blueprint $table) {
            $table->id();
            $table->string('res_num', 50)->unique();
            $table->string('ref_num', 50)->nullable();
            $table->integer('amount');
            $table->tinyInteger('status')->default(0);
            $table->string('callback_url', 255);
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('ip', 200)->nullable();
            $table->string('bank', 20)->default('saman');
            $table->json('payload')->nullable();

            $table->timestamps();

            $table->index('res_num');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sb_payments');
    }
};
```

---

### FILE: `/home/me/Documents/projects/pubg-sell.ir/database/migrations_p3/2026_09_10_000012_create_gateway_transactions_table.php`

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gateway_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('gateway', 50);
            $table->string('merchant', 100)->nullable();
            $table->integer('amount');
            $table->string('currency', 10)->default('IRT');
            $table->tinyInteger('status')->default(0);
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->json('payload')->nullable();
            $table->string('ref_num', 50)->nullable();

            $table->timestamps();

            $table->index('status');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gateway_transactions');
    }
};
```

---

### FILE: `/home/me/Documents/projects/pubg-sell.ir/database/migrations_p3/2026_09_10_000013_create_gateway_transaction_logs_table.php`

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gateway_transaction_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaction_id')->constrained('gateway_transactions')->cascadeOnDelete();
            $table->string('method', 255);
            $table->text('url');
            $table->text('request');
            $table->text('response');
            $table->text('referer')->nullable();
            $table->string('ip', 255)->nullable();

            $table->timestamps();

            $table->index('transaction_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gateway_transaction_logs');
    }
};
```

---

### FILE: `/home/me/Documents/projects/pubg-sell.ir/database/migrations_p3/2026_09_10_000014_create_receipts_table.php`

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('receipts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('key', 30)->unique();
            $table->tinyInteger('status')->default(0);
            $table->integer('amount');
            $table->string('ref_num', 50)->nullable();
            $table->string('card_number', 40)->nullable();
            $table->string('bank', 20)->nullable();
            $table->string('ip', 200)->nullable();
            $table->text('note')->nullable();

            $table->timestamps();

            $table->index('status');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('receipts');
    }
};
```

---

### FILE: `/home/me/Documents/projects/pubg-sell.ir/database/migrations_p3/2026_09_10_000015_create_pgw_partners_table.php`

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pgw_partners', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->string('api_key', 255)->nullable();
            $table->tinyInteger('commission')->default(0);
            $table->tinyInteger('status')->default(0);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pgw_partners');
    }
};
```

---

### FILE: `/home/me/Documents/projects/pubg-sell.ir/database/migrations_p3/2026_09_10_000016_create_pgw_payments_table.php`

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pgw_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('partner_id')->constrained('pgw_partners')->cascadeOnDelete();
            $table->integer('amount');
            $table->string('currency', 10)->default('IRT');
            $table->tinyInteger('status')->default(0);
            $table->string('ref_num', 50)->nullable();
            $table->json('payload')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();

            $table->timestamps();

            $table->index('partner_id');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pgw_payments');
    }
};
```

---

### FILE: `/home/me/Documents/projects/pubg-sell.ir/database/migrations_p3/2026_09_10_000017_create_pgw_settlements_table.php`

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pgw_settlements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_id')->constrained('pgw_payments')->cascadeOnDelete();
            $table->integer('amount');
            $table->tinyInteger('status')->default(0);
            $table->string('ref_num', 50)->nullable();
            $table->timestamp('settled_at')->nullable();

            $table->timestamps();

            $table->index('payment_id');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pgw_settlements');
    }
};
```

---

## ENUM FILES (app/Enums/)

---

### FILE: `/home/me/Documents/projects/pubg-sell.ir/app/Enums/PaymentStatus.php`

```php
<?php

namespace App\Enums;

enum PaymentStatus: int
{
    case Pending = 0;
    case Verified = 1;
    case Failed = 2;
    case Refunded = 3;
    case Expired = 4;

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'در انتظار',
            self::Verified => 'تایید شده',
            self::Failed => 'ناموفق',
            self::Refunded => 'بازپرداخت شده',
            self::Expired => 'منقضی شده',
        };
    }
}
```

---

### FILE: `/home/me/Documents/projects/pubg-sell.ir/app/Enums/PaymentMethod.php`

```php
<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Saman = 'saman';
    case Wallet = 'wallet';
    case Payeer = 'payeer';
    case Gateway = 'gateway';

    public function label(): string
    {
        return match ($this) {
            self::Saman => 'سمنان',
            self::Wallet => 'کیف پول',
            self::Payeer => 'پایر',
            self::Gateway => 'درگاه پرداخت',
        };
    }
}
```

---

### FILE: `/home/me/Documents/projects/pubg-sell.ir/app/Enums/Game.php`

```php
<?php

namespace App\Enums;

/**
 * Storefront game categories (LANE D, task D2).
 *
 * Collapses the duplicated buy/clan/callof/othergames/warzone page code
 * (previously PublicController::buy/clan/callof/othergames/warzone) into a
 * single showCategory(Game $game, $reg) handler. Each case encodes the
 * page-specific bits: the clashes.account value resolved from the requested
 * namesite, the ui p/bgn parameters, the VIP/active slice caps, and the
 * title source (var_infor key, or the hardcoded callof buy title quirk).
 */
enum Game
{
    case Buy;
    case Clan;
    case Callof;
    case Othergames;
    case Warzone;

    /**
     * Route-display slug for this page (also used as the p/bgn value).
     */
    public function slug(): string
    {
        return match ($this) {
            Game::Buy => 'buy',
            Game::Clan => 'clan',
            Game::Callof => 'callof',
            Game::Othergames => 'othergames',
            Game::Warzone => 'warzone',
        };
    }

    /**
     * The clashes.account value queried for this page.
     *
     * Buy is namesite-aware (pubg/pubgen -> pubg, callof -> callof,
     * anything else -> '' so the legacy queries return empty).
     */
    public function account(string $namesite): string
    {
        return match ($this) {
            Game::Buy => match ($namesite) {
                'pubg', 'pubgen' => 'pubg',
                'callof' => 'callof',
                default => '',
            },
            Game::Clan => 'clan',
            Game::Callof => 'callof',
            Game::Othergames => 'othergames',
            Game::Warzone => 'warzone',
        };
    }

    /**
     * bgn view parameter: rendered only on callof/othergames/warzone pages.
     */
    public function bgn(): ?string
    {
        return in_array($this, [Game::Callof, Game::Othergames, Game::Warzone], true)
            ? $this->slug()
            : null;
    }

    /**
     * VIP slice cap (legacy 33 for buy/clan, 36 elsewhere).
     */
    public function vipTake(): int
    {
        return ($this === Game::Buy || $this === Game::Clan) ? 33 : 36;
    }

    /**
     * Active slice cap (36 everywhere on game pages).
     */
    public function acrTake(): int
    {
        return 36;
    }

    /**
     * Page title. Buy resolves from namesite: var_infor key for
     * pubg/pubgen, hardcoded line for callof (legacy quirk), '' otherwise.
     * Remaining pages read their var_infor texttitlepage{slug} key.
     */
    public function title(array $varInfor, string $namesite): string
    {
        if ($this === Game::Buy) {
            return match ($namesite) {
                'pubg', 'pubgen' => $varInfor['texttitlepagebuy'] ?? '',
                'callof' => 'خرید اکانت کالاف دیوتی موبایل | خرید و فروش اکانت کالاف | کالاف سل',
                default => '',
            };
        }

        return $varInfor['texttitlepage' . $this->slug()] ?? '';
    }
}
```

---

### FILE: `/home/me/Documents/projects/pubg-sell.ir/app/Enums/Region.php`

```php
<?php

namespace App\Enums;

/**
 * PUBG region values from legacy listing captions (ex-createinput::telgram()).
 * Maps DB regionpubg strings to the caption labels emitted in the EN caption.
 * Legacy mapping preserved verbatim: only 'گلوبال' and 'کره ای' are known;
 * anything else renders as 'Unknown'.
 */
enum Region: string
{
    case Global = 'گلوبال';
    case Korea = 'کره ای';
    case Unknown = 'unknown';

    public function label(): string
    {
        return match ($this) {
            self::Global => 'Global',
            self::Korea => 'koreie',
            self::Unknown => 'Unknown',
        };
    }

    public static function fromLegacy(?string $value): self
    {
        return match ($value) {
            'گلوبال' => self::Global,
            'کره ای' => self::Korea,
            default => self::Unknown,
        };
    }
}
```

---

### FILE: `/home/me/Documents/projects/pubg-sell.ir/app/Enums/PurchaseStatus.php`

```php
<?php

namespace App\Enums;

enum PurchaseStatus: int
{
    case Pending = 0;
    case Paid = 1;
    case Refunded = 2;
    case Failed = 3;

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'در انتظار',
            self::Paid => 'پرداخت شده',
            self::Refunded => 'بازپرداخت شده',
            self::Failed => 'ناموفق',
        };
    }
}
```

---

### FILE: `/home/me/Documents/projects/pubg-sell.ir/app/Enums/ReferralStatus.php`

```php
<?php

namespace App\Enums;

enum ReferralStatus: int
{
    case Active = 0;
    case Inactive = 1;

    public function label(): string
    {
        return match ($this) {
            self::Active => 'فعال',
            self::Inactive => 'غیرفعال',
        };
    }
}
```

---

### FILE: `/home/me/Documents/projects/pubg-sell.ir/app/Enums/CoursePurchaseStatus.php`

```php
<?php

namespace App\Enums;

enum CoursePurchaseStatus: int
{
    case Active = 0;
    case Refunded = 1;

    public function label(): string
    {
        return match ($this) {
            self::Active => 'فعال',
            self::Refunded => 'بازپرداخت شده',
        };
    }
}
```

---

### FILE: `/home/me/Documents/projects/pubg-sell.ir/app/Enums/UcProductStatus.php`

```php
<?php

namespace App\Enums;

enum UcProductStatus: int
{
    case Active = 0;
    case Disabled = 1;

    public function label(): string
    {
        return match ($this) {
            self::Active => 'فعال',
            self::Disabled => 'غیرفعال',
        };
    }
}
```

---

### FILE: `/home/me/Documents/projects/pubg-sell.ir/app/Enums/ListingStatus.php`

```php
<?php

namespace App\Enums;

enum ListingStatus: int
{
    case Active = 0;
    case Sold = 1;
    case Pending = 2;
    case Banned = 3;

    public function label(): string
    {
        return match ($this) {
            self::Active => 'فعال',
            self::Sold => 'فروخته شده',
            self::Pending => 'در انتظار',
            self::Banned => 'مسدود',
        };
    }
}
```

---

### FILE: `/home/me/Documents/projects/pubg-sell.ir/app/Enums/AdminRole.php`

```php
<?php

namespace App\Enums;

enum AdminRole: int
{
    case SuperAdmin = 0;
    case Operator = 1;
    case Finance = 2;

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'مدیر اصلی',
            self::Operator => 'اپراتور',
            self::Finance => 'مالی',
        };
    }
}
```

---

### FILE: `/home/me/Documents/projects/pubg-sell.ir/app/Enums/TournamentStatus.php`

```php
<?php

namespace App\Enums;

enum TournamentStatus: int
{
    case Registration = 0;
    case Live = 1;
    case Finished = 2;
    case Cancelled = 3;

    public function label(): string
    {
        return match ($this) {
            self::Registration => 'ثبت‌نام',
            self::Live => 'در حال برگزاری',
            self::Finished => 'پایان یافته',
            self::Cancelled => 'لغو شده',
        };
    }
}
```

---

### FILE: `/home/me/Documents/projects/pubg-sell.ir/app/Enums/BotUserStatus.php`

```php
<?php

namespace App\Enums;

enum BotUserStatus: int
{
    case Active = 0;
    case Blocked = 1;
    case Left = 2;

    public function label(): string
    {
        return match ($this) {
            self::Active => 'فعال',
            self::Blocked => 'مسدود',
            self::Left => 'خارج شده',
        };
    }
}
```

---

### FILE: `/home/me/Documents/projects/pubg-sell.ir/app/Enums/BotOfferStatus.php`

```php
<?php

namespace App\Enums;

enum BotOfferStatus: int
{
    case Active = 0;
    case Sold = 1;
    case Paused = 2;

    public function label(): string
    {
        return match ($this) {
            self::Active => 'فعال',
            self::Sold => 'فروخته شده',
            self::Paused => 'متوقف',
        };
    }
}
```

---

### FILE: `/home/me/Documents/projects/pubg-sell.ir/app/Enums/UserStatus.php`

```php
<?php

namespace App\Enums;

enum UserStatus: int
{
    case Active = 0;
    case Banned = 1;
    case Pending = 2;

    public function label(): string
    {
        return match ($this) {
            self::Active => 'فعال',
            self::Banned => 'مسدود',
            self::Pending => 'در انتظار',
        };
    }
}
```

---

### FILE: `/home/me/Documents/projects/pubg-sell.ir/app/Enums/ContentStatus.php`

```php
<?php

namespace App\Enums;

enum ContentStatus: int
{
    case Published = 0;
    case Draft = 1;
    case Archived = 2;

    public function label(): string
    {
        return match ($this) {
            self::Published => 'منتشر شده',
            self::Draft => 'پیش‌نویس',
            self::Archived => 'بایگانی',
        };
    }
}
```

---

## TEST FILES

---

### FILE: `/home/me/Documents/projects/pubg-sell.ir/tests/CleanTestCase.php`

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
            '--path' => 'database/migrations_p3',
            '--force' => true,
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
            'driver' => 'sqlite',
            'database' => $path,
            'prefix' => '',
            'foreign_key_constraints' => true,
        ]]);

        $this->app->useDatabasePath(base_path());
        DB::purge($this->cleanConnection);
    }
}
```

---

### FILE: `/home/me/Documents/projects/pubg-sell.ir/tests/Unit/CleanSchemaNamingTest.php`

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

---

## SUMMARY OF FINDINGS

### Migration Tables (7 tables across 7 files)

| # | Table | Key Columns | Foreign Keys |
|---|-------|------------|--------------|
| 000011 | `sb_payments` | res_num (unique), ref_num, amount, status, callback_url, bank, payload | user_id -> users |
| 000012 | `gateway_transactions` | gateway, merchant, amount, currency (default IRT), status, ref_num, payload | user_id -> users |
| 000013 | `gateway_transaction_logs` | method, url, request, response, referer, ip | transaction_id -> gateway_transactions |
| 000014 | `receipts` | key (unique), status, amount, ref_num, card_number, bank, ip, note | user_id -> users |
| 000015 | `pgw_partners` | name (unique), api_key, commission, status | (none) |
| 000016 | `pgw_payments` | amount, currency (default IRT), status, ref_num, payload | partner_id -> pgw_partners, user_id -> users |
| 000017 | `pgw_settlements` | amount, status, ref_num, settled_at | payment_id -> pgw_payments |

### Key Observation about CleanSchemaNamingTest

The test at line 35-36 declares `ref_num` and `res_num` as **forbidden** legacy column names. However, migrations 000011, 000012, 000014, 000016, and 000017 **all use `ref_num`** (and 000011 uses `res_num`). This means the naming test would currently **fail** against the payment migration tables -- they leak legacy column naming conventions into the clean schema.

### Enums Inventory (15 total)

**Payment-related:** PaymentStatus (int: 0-4), PaymentMethod (string: saman/wallet/payeer/gateway), PurchaseStatus (int: 0-3)

**Domain-related:** Game (unit enum, no backing type), Region (string-backed: Korean labels), ListingStatus, ReferralStatus, CoursePurchaseStatus, UcProductStatus

**Admin/Bot/Content:** AdminRole, BotUserStatus, BotOfferStatus, UserStatus, ContentStatus, TournamentStatus

All enums follow the same pattern: backed enum with an integer or string type, plus a Persian `label()` method for UI display.
