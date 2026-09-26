# Subagent report `ses_f7425a75effe6JsNKhuQqCOMFU`

- agent: `explore`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f7425d444ffeTB8jBwV055Blea`
- title: Explore payment models (@explore subagent)
- started: 2026-09-10T15:05:37Z
- messages: 5
- tokens in/out/reasoning: 57289/8784/0

---

Here is the complete report of all files found and their full contents.

---

## Directory Listing: `app/Models/P3/` (33 files)

```
BotDmState.php
BotGroupChat.php
BotMessage.php
BotOffer.php
BotSetting.php
BotSubgroup.php
BotUser.php
CmsAdmin.php
Comment.php
Course.php
CoursePurchase.php
GatewayTransaction.php
GatewayTransactionLog.php
InformationSetting.php
Listing.php
Nav.php
Page.php
PgwPartner.php
PgwPayment.php
PgwSettlement.php
Purchase.php
Receipt.php
Referral.php
ReferralLog.php
RegPrice.php
SBPayment.php
Slider.php
Tag.php
Tournament.php
TournamentMatch.php
TournamentParticipant.php
UcProduct.php
User.php
```

---

## PAYMENT DOMAIN MODELS (7 files)

### 1. `/home/me/Documents/projects/pubg-sell.ir/app/Models/P3/SBPayment.php`

```php
<?php

namespace App\Models\P3;

use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Morilog\Jalali\Jalalian;

class SBPayment extends Model
{
    use HasFactory;

    protected $table = 'sb_payments';

    protected $fillable = [
        'res_num',
        'ref_num',
        'amount',
        'status',
        'callback_url',
        'user_id',
        'ip',
        'bank',
        'payload',
    ];

    protected $casts = [
        'amount' => 'integer',
        'status' => PaymentStatus::class,
        'payload' => 'array',
    ];

    public function getJalaliCreatedAtAttribute(): ?Jalalian
    {
        return $this->created_at ? Jalalian::fromCarbon($this->created_at) : null;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
```

---

### 2. `/home/me/Documents/projects/pubg-sell.ir/app/Models/P3/GatewayTransaction.php`

```php
<?php

namespace App\Models\P3;

use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Morilog\Jalali\Jalalian;

class GatewayTransaction extends Model
{
    use HasFactory;

    protected $table = 'gateway_transactions';

    protected $fillable = [
        'gateway',
        'merchant',
        'amount',
        'currency',
        'status',
        'user_id',
        'payload',
        'ref_num',
    ];

    protected $casts = [
        'amount' => 'integer',
        'status' => PaymentStatus::class,
        'payload' => 'array',
    ];

    public function getJalaliCreatedAtAttribute(): ?Jalalian
    {
        return $this->created_at ? Jalalian::fromCarbon($this->created_at) : null;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function logs(): HasMany
    {
        return $this->hasMany(GatewayTransactionLog::class, 'transaction_id');
    }
}
```

---

### 3. `/home/me/Documents/projects/pubg-sell.ir/app/Models/P3/GatewayTransactionLog.php`

```php
<?php

namespace App\Models\P3;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GatewayTransactionLog extends Model
{
    use HasFactory;

    protected $table = 'gateway_transaction_logs';

    protected $fillable = [
        'transaction_id',
        'method',
        'url',
        'request',
        'response',
        'referer',
        'ip',
    ];

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(GatewayTransaction::class, 'transaction_id');
    }
}
```

---

### 4. `/home/me/Documents/projects/pubg-sell.ir/app/Models/P3/Receipt.php`

```php
<?php

namespace App\Models\P3;

use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Morilog\Jalali\Jalalian;

class Receipt extends Model
{
    use HasFactory;

    protected $table = 'receipts';

    protected $fillable = [
        'user_id',
        'key',
        'status',
        'amount',
        'ref_num',
        'card_number',
        'bank',
        'ip',
        'note',
    ];

    protected $casts = [
        'amount' => 'integer',
        'status' => PaymentStatus::class,
    ];

    public function getJalaliCreatedAtAttribute(): ?Jalalian
    {
        return $this->created_at ? Jalalian::fromCarbon($this->created_at) : null;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
```

---

### 5. `/home/me/Documents/projects/pubg-sell.ir/app/Models/P3/PgwPartner.php`

```php
<?php

namespace App\Models\P3;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PgwPartner extends Model
{
    use HasFactory;

    protected $table = 'pgw_partners';

    protected $fillable = [
        'name',
        'api_key',
        'commission',
        'status',
    ];

    protected $casts = [
        'commission' => 'integer',
    ];

    public function payments(): HasMany
    {
        return $this->hasMany(PgwPayment::class, 'partner_id');
    }
}
```

---

### 6. `/home/me/Documents/projects/pubg-sell.ir/app/Models/P3/PgwPayment.php`

```php
<?php

namespace App\Models\P3;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Morilog\Jalali\Jalalian;

class PgwPayment extends Model
{
    use HasFactory;

    protected $table = 'pgw_payments';

    protected $fillable = [
        'partner_id',
        'amount',
        'currency',
        'status',
        'ref_num',
        'payload',
        'user_id',
    ];

    protected $casts = [
        'amount' => 'integer',
        'status' => 'integer',
        'payload' => 'array',
    ];

    public function getJalaliCreatedAtAttribute(): ?Jalalian
    {
        return $this->created_at ? Jalalian::fromCarbon($this->created_at) : null;
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(PgwPartner::class, 'partner_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function settlements(): HasMany
    {
        return $this->hasMany(PgwSettlement::class, 'payment_id');
    }
}
```

---

### 7. `/home/me/Documents/projects/pubg-sell.ir/app/Models/P3/PgwSettlement.php`

```php
<?php

namespace App\Models\P3;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PgwSettlement extends Model
{
    use HasFactory;

    protected $table = 'pgw_settlements';

    protected $fillable = [
        'payment_id',
        'amount',
        'status',
        'ref_num',
        'settled_at',
    ];

    protected $casts = [
        'amount' => 'integer',
        'status' => 'integer',
        'settled_at' => 'datetime',
    ];

    public function payment(): BelongsTo
    {
        return $this->belongsTo(PgwPayment::class, 'payment_id');
    }
}
```

---

## NON-PAYMENT DOMAIN MODELS (26 files) -- Patterns and Conventions Reference

### 8. `/home/me/Documents/projects/pubg-sell.ir/app/Models/P3/User.php`

```php
<?php

namespace App\Models\P3;

use App\Enums\UserStatus;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Morilog\Jalali\Jalalian;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'username', 'password', 'name', 'family', 'email',
        'wallet_balance', 'barcode', 'gift_status', 'user_type',
        'referral_code', 'referral_sell_count', 'referral_buy_count',
        'referral_uc_count', 'national_code', 'card_number', 'iban',
        'birth_date', 'remember_token', 'social_token',
        'social_refresh_token', 'social_avatar', 'sms_attempts', 'status',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected $casts = [
        'wallet_balance' => 'integer',
        'barcode' => 'integer',
        'referral_sell_count' => 'integer',
        'referral_buy_count' => 'integer',
        'referral_uc_count' => 'integer',
        'sms_attempts' => 'integer',
        'status' => UserStatus::class,
        'birth_date' => 'datetime',
    ];

    public function getCreatedAtFaAttribute(): ?Jalalian { ... }
    public function getUpdatedAtFaAttribute(): ?Jalalian { ... }

    public function listings(): HasMany { ... }
    public function purchases(): HasMany { ... }
    public function comments(): HasMany { ... }
    public function referrals(): HasMany { ... }

    public function scopeActive($query) { ... }
    public function scopeBanned($query) { ... }
    public function scopePending($query) { ... }
    public function scopeMembers($query) { ... }

    public static function findByUsername(string $username): ?self { ... }
    public static function findBySocialId(string $token): ?self { ... }
    public static function topSellers(int $limit = 20): Collection { ... }
    public static function members(int $limit = 50): Collection { ... }
}
```

### 9. `/home/me/Documents/projects/pubg-sell.ir/app/Models/P3/Listing.php`

```php
<?php

namespace App\Models\P3;

use App\Enums\Game;
use App\Enums\ListingStatus;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Morilog\Jalali\Jalalian;

class Listing extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id', 'name', 'name_en', 'level', 'map_image',
        'serial_number', 'price', 'price_en', 'register_price',
        'discount_preset', 'member_count', 'status', 'account',
        'video_url', 'seen_count', 'comment_text', 'comment_en',
        'referral_code', 'is_pin', 'is_english', 'payment_type',
    ];

    protected $casts = [
        'level' => 'integer', 'price' => 'integer', 'price_en' => 'integer',
        'register_price' => 'integer', 'discount_preset' => 'integer',
        'member_count' => 'integer', 'seen_count' => 'integer',
        'is_pin' => 'boolean', 'is_english' => 'boolean',
        'status' => ListingStatus::class,
    ];

    public function getCreatedAtFaAttribute(): ?Jalalian { ... }
    public function getUpdatedAtFaAttribute(): ?Jalalian { ... }

    public function user(): BelongsTo { ... }
    public function purchases(): HasMany { ... }
    public function comments(): HasMany { ... }
    public function regPrices(): HasMany { ... }

    public function scopeActive($query) { ... }
    public function scopePinned($query) { ... }
    public function scopeEnglish($query) { ... }
    public function scopePublic($query) { ... }

    public static function latestActive(int $limit = 20): Collection { ... }
    public static function pinned(int $limit = 20): Collection { ... }
    public static function pinPrecedence(int $limit = 20): Collection { ... }
    public static function forGame(Game $game): Collection { ... }
    public static function english(int $limit = 20): Collection { ... }
    public static function byUser(int $userId): Collection { ... }
    public static function byReferralCode(string $code): Collection { ... }
    public static function popular(int $limit = 20): Collection { ... }
    public static function findPublic(int $id): ?self { ... }
}
```

### 10. `/home/me/Documents/projects/pubg-sell.ir/app/Models/P3/Purchase.php`

```php
<?php

namespace App\Models\P3;

use App\Enums\PurchaseStatus;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Morilog\Jalali\Jalalian;

class Purchase extends Model
{
    use HasFactory;

    protected $fillable = [
        'listing_id', 'user_id', 'status', 'ip', 'serial_number',
        'card_number', 'reference_number', 'price', 'wallet_amount',
        'wallet_reference', 'discount_code', 'type', 'payment_channel',
        'seller_key', 'account', 'details',
    ];

    protected $casts = [
        'price' => 'integer',
        'wallet_amount' => 'decimal:0',
        'details' => 'array',
        'status' => PurchaseStatus::class,
    ];

    public function getCreatedAtFaAttribute(): ?Jalalian { ... }
    public function getUpdatedAtFaAttribute(): ?Jalalian { ... }

    public function listing(): BelongsTo { ... }
    public function user(): BelongsTo { ... }

    public function scopePending($query) { ... }
    public function scopePaid($query) { ... }
    public function scopeRefunded($query) { ... }
    public function scopeFailed($query) { ... }

    public static function paid(int $limit = 50): Collection { ... }
    public static function forUser(int $userId): Collection { ... }
    public static function forListing(int $listingId): Collection { ... }
    public static function latestByUser(int $userId, int $limit = 20): Collection { ... }
}
```

### 11. `/home/me/Documents/projects/pubg-sell.ir/app/Models/P3/Comment.php`

```php
<?php

namespace App\Models\P3;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Comment extends Model
{
    use HasFactory;

    protected $fillable = ['listing_id', 'user_id', 'body', 'status', 'parent_id'];

    protected $casts = ['status' => 'integer'];

    public function listing(): BelongsTo { ... }
    public function user(): BelongsTo { ... }
    public function parent(): BelongsTo { ... }
    public function replies(): HasMany { ... }

    public function scopePublic($query) { ... }
    public function scopeHidden($query) { ... }
}
```

### 12. `/home/me/Documents/projects/pubg-sell.ir/app/Models/P3/Course.php`

```php
<?php

namespace App\Models\P3;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Course extends Model
{
    use HasFactory;

    protected $guarded = [];

    public function purchases(): HasMany { ... }
}
```

### 13. `/home/me/Documents/projects/pubg-sell.ir/app/Models/P3/CoursePurchase.php`

```php
<?php

namespace App\Models\P3;

use App\Enums\CoursePurchaseStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CoursePurchase extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'status' => CoursePurchaseStatus::class,
            'purchased_at' => 'datetime',
        ];
    }

    public function course(): BelongsTo { ... }
    public function user(): BelongsTo { ... }
}
```

### 14. `/home/me/Documents/projects/pubg-sell.ir/app/Models/P3/Referral.php`

```php
<?php

namespace App\Models\P3;

use App\Enums\ReferralStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Morilog\Jalali\Jalalian;

class Referral extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id', 'code', 'username', 'sell_count', 'buy_count',
        'uc_count', 'click_count', 'status',
    ];

    protected $casts = [
        'sell_count' => 'integer', 'buy_count' => 'integer',
        'uc_count' => 'integer', 'click_count' => 'integer',
        'status' => ReferralStatus::class,
    ];

    public function getCreatedAtFaAttribute(): ?Jalalian { ... }
    public function getUpdatedAtFaAttribute(): ?Jalalian { ... }

    public function user(): BelongsTo { ... }
    public function logs(): HasMany { ... }

    public function scopeActive($query) { ... }
}
```

### 15. `/home/me/Documents/projects/pubg-sell.ir/app/Models/P3/ReferralLog.php`

```php
<?php

namespace App\Models\P3;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReferralLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id', 'referral_id', 'kindof', 'target', 'buyer', 'ref_id', 'ip',
    ];

    protected $casts = [];

    public function user(): BelongsTo { ... }
    public function referral(): BelongsTo { ... }
}
```

### 16. `/home/me/Documents/projects/pubg-sell.ir/app/Models/P3/UcProduct.php`

```php
<?php

namespace App\Models\P3;

use App\Enums\UcProductStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UcProduct extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['status' => UcProductStatus::class, 'in_stock' => 'boolean'];
    }
}
```

### 17. `/home/me/Documents/projects/pubg-sell.ir/app/Models/P3/Tournament.php`

```php
<?php

namespace App\Models\P3;

use App\Enums\TournamentStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tournament extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'status' => TournamentStatus::class,
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'media' => 'array',
        ];
    }

    public function matches(): HasMany { ... }
    public function participants(): HasMany { ... }
}
```

### 18. `/home/me/Documents/projects/pubg-sell.ir/app/Models/P3/TournamentMatch.php`

```php
<?php

namespace App\Models\P3;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TournamentMatch extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['details' => 'array'];
    }

    public function tournament(): BelongsTo { ... }
}
```

### 19. `/home/me/Documents/projects/pubg-sell.ir/app/Models/P3/TournamentParticipant.php`

```php
<?php

namespace App\Models\P3;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TournamentParticipant extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['verified_at' => 'datetime'];
    }

    public function tournament(): BelongsTo { ... }
    public function user(): BelongsTo { ... }
}
```

### 20. `/home/me/Documents/projects/pubg-sell.ir/app/Models/P3/BotUser.php`

```php
<?php

namespace App\Models\P3;

use App\Enums\BotUserStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Morilog\Jalali\Jalalian;

class BotUser extends Model
{
    use HasFactory;

    protected $fillable = [
        'chat_id', 'user_id', 'username', 'first_name',
        'last_name', 'status', 'joined_at',
    ];

    protected $casts = [
        'chat_id' => 'integer',
        'status' => BotUserStatus::class,
        'joined_at' => 'datetime',
    ];

    public function getJalaliJoinedAtAttribute(): ?Jalalian { ... }

    public function user(): BelongsTo { ... }
    public function offers(): HasMany { ... }
    public function messages(): HasMany { ... }

    public function scopeActive($query) { ... }
}
```

### 21. `/home/me/Documents/projects/pubg-sell.ir/app/Models/P3/BotOffer.php`

```php
<?php

namespace App\Models\P3;

use App\Enums\BotOfferStatus;
use App\Enums\Game;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Morilog\Jalali\Jalalian;

class BotOffer extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id', 'category_id', 'game', 'price', 'price_en',
        'name', 'status', 'posted_at',
    ];

    protected $casts = [
        'game' => Game::class,
        'price' => 'integer',
        'price_en' => 'integer',
        'status' => BotOfferStatus::class,
        'posted_at' => 'datetime',
    ];

    public function getJalaliPostedAtAttribute(): ?Jalalian { ... }

    public function user(): BelongsTo { ... }
    public function category(): BelongsTo { ... }

    public function scopeActive($query) { ... }

    public static function getAvailableByType(int $type) { ... }
}
```

### 22. `/home/me/Documents/projects/pubg-sell.ir/app/Models/P3/BotDmState.php`

```php
<?php

namespace App\Models\P3;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BotDmState extends Model
{
    use HasFactory;

    protected $fillable = ['user_id', 'chat_id', 'state', 'context'];

    protected $casts = [
        'chat_id' => 'integer',
        'context' => 'array',
    ];

    public function user(): BelongsTo { ... }
}
```

### 23. `/home/me/Documents/projects/pubg-sell.ir/app/Models/P3/BotGroupChat.php`

```php
<?php

namespace App\Models\P3;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Morilog\Jalali\Jalalian;

class BotGroupChat extends Model
{
    use HasFactory;

    protected $fillable = [
        'chat_id', 'title', 'type', 'status', 'last_activity_at',
    ];

    protected $casts = [
        'chat_id' => 'integer',
        'status' => 'integer',
        'last_activity_at' => 'datetime',
    ];

    public function getJalaliLastActivityAtAttribute(): ?Jalalian { ... }

    public function scopeActive($query) { ... }
}
```

### 24. `/home/me/Documents/projects/pubg-sell.ir/app/Models/P3/BotMessage.php`

```php
<?php

namespace App\Models\P3;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Morilog\Jalali\Jalalian;

class BotMessage extends Model
{
    use HasFactory;

    protected $fillable = [
        'chat_id', 'user_id', 'direction', 'body', 'status', 'error', 'sent_at',
    ];

    protected $casts = [
        'chat_id' => 'integer',
        'sent_at' => 'datetime',
    ];

    public function getJalaliSentAtAttribute(): ?Jalalian { ... }

    public function user(): BelongsTo { ... }

    public function scopeInbound($query) { ... }
    public function scopeOutbound($query) { ... }
    public function scopeFailed($query) { ... }
}
```

### 25. `/home/me/Documents/projects/pubg-sell.ir/app/Models/P3/BotSetting.php`

```php
<?php

namespace App\Models\P3;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BotSetting extends Model
{
    use HasFactory;

    protected $fillable = ['key', 'value', 'group'];

    public static function getValue(string $key, ?string $group = 'general'): ?string { ... }
    public static function setValue(string $key, ?string $value, string $group = 'general'): static { ... }
}
```

### 26. `/home/me/Documents/projects/pubg-sell.ir/app/Models/P3/BotSubgroup.php`

```php
<?php

namespace App\Models\P3;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BotSubgroup extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'parent_id', 'sort_order', 'status'];

    protected $casts = [
        'sort_order' => 'integer',
        'status' => 'integer',
    ];

    public function parent(): BelongsTo { ... }
    public function children(): HasMany { ... }
    public function offers(): HasMany { ... }
}
```

### 27. `/home/me/Documents/projects/pubg-sell.ir/app/Models/P3/CmsAdmin.php`

```php
<?php

namespace App\Models\P3;

use App\Enums\AdminRole;
use Illuminate\Database\Eloquent\Model;

class CmsAdmin extends Model
{
    protected $fillable = ['name', 'username', 'password', 'role', 'last_login_at'];

    protected $hidden = ['password'];

    protected $casts = [
        'role' => AdminRole::class,
        'last_login_at' => 'datetime',
    ];

    public function markLoggedIn(): void { ... }
}
```

### 28. `/home/me/Documents/projects/pubg-sell.ir/app/Models/P3/InformationSetting.php`

```php
<?php

namespace App\Models\P3;

use Illuminate\Database\Eloquent\Model;

class InformationSetting extends Model
{
    protected $fillable = ['key', 'value', 'group'];

    protected $casts = ['value' => 'nullable'];

    public static function getValue(string $key, ?string $default = null): ?string { ... }
    public static function getGroup(string $group): array { ... }
}
```

### 29. `/home/me/Documents/projects/pubg-sell.ir/app/Models/P3/RegPrice.php`

```php
<?php

namespace App\Models\P3;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Morilog\Jalali\Jalalian;

class RegPrice extends Model
{
    use HasFactory;

    protected $fillable = [
        'listing_id', 'user_id', 'price', 'comment', 'status', 'hidden',
    ];

    protected $casts = [
        'status' => 'integer',
        'hidden' => 'boolean',
    ];

    public function getCreatedAtFaAttribute(): ?Jalalian { ... }
    public function getUpdatedAtFaAttribute(): ?Jalalian { ... }

    public function listing(): BelongsTo { ... }
    public function user(): BelongsTo { ... }

    public function scopeVisible($query) { ... }
}
```

### 30. `/home/me/Documents/projects/pubg-sell.ir/app/Models/P3/Nav.php`

```php
<?php

namespace App\Models\P3;

use App\Enums\ContentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Nav extends Model
{
    protected $fillable = ['title', 'slug', 'body', 'sort_order', 'status', 'parent_id'];

    protected $casts = ['status' => ContentStatus::class];

    public function parent(): \Illuminate\Database\Eloquent\Relations\BelongsTo { ... }
    public function children(): HasMany { ... }

    public function scopePublished($query) { ... }
}
```

### 31. `/home/me/Documents/projects/pubg-sell.ir/app/Models/P3/Page.php`

```php
<?php

namespace App\Models\P3;

use App\Enums\ContentStatus;
use Illuminate\Database\Eloquent\Model;

class Page extends Model
{
    protected $fillable = [
        'title', 'slug', 'body', 'meta_title', 'meta_description',
        'sort_order', 'status',
    ];

    protected $casts = ['status' => ContentStatus::class];

    public function scopePublished($query) { ... }
}
```

### 32. `/home/me/Documents/projects/pubg-sell.ir/app/Models/P3/Slider.php`

```php
<?php

namespace App\Models\P3;

use App\Enums\ContentStatus;
use Illuminate\Database\Eloquent\Model;

class Slider extends Model
{
    protected $fillable = ['title', 'slug', 'body', 'sort_order', 'status'];

    protected $casts = ['status' => ContentStatus::class];

    public function scopePublished($query) { ... }
}
```

### 33. `/home/me/Documents/projects/pubg-sell.ir/app/Models/P3/Tag.php`

```php
<?php

namespace App\Models\P3;

use App\Enums\ContentStatus;
use Illuminate\Database\Eloquent\Model;

class Tag extends Model
{
    protected $fillable = ['title', 'slug', 'body', 'sort_order', 'status'];

    protected $casts = ['status' => ContentStatus::class];

    public function scopePublished($query) { ... }
}
```

---

## Summary of Coding Conventions Observed

**Namespace & Structure:**
- All models live in `App\Models\P3`
- No `$table` is set on most models (Laravel convention: snake_case plural of class name); the payment models explicitly set `$table` (e.g., `'sb_payments'`, `'gateway_transactions'`, `'pgw_payments'`, etc.)

**Two eras of casting style coexist:**
- Older pattern: `protected $casts = [...]` as a property (most payment models, User, Listing, Purchase, Referral, etc.)
- Newer pattern: `protected function casts(): array` as a method (CoursePurchase, UcProduct, Tournament, TournamentMatch, TournamentParticipant)

**Fillable vs. Guarded:**
- Most models use explicit `$fillable` arrays
- Newer/simpler models use `protected $guarded = []` (Course, CoursePurchase, UcProduct, Tournament, TournamentMatch, TournamentParticipant)

**Relationships:**
- Standard Laravel `BelongsTo` / `HasMany` with explicit return types
- Foreign key specified in second argument when non-conventional (e.g., `'transaction_id'`, `'partner_id'`, `'payment_id'`, `'category_id'`)

**Jalali Date Accessors:**
- Pattern: `getJalaliCreatedAtAttribute(): ?Jalalian` using `Jalalian::fromCarbon($this->created_at)`
- Some older models also have `getCreatedAtFaAttribute()` / `getUpdatedAtFaAttribute()` naming

**Scopes:**
- `scopeActive`, `scopePending`, `scopePaid`, `scopePublished`, `scopePublic`, `scopeVisible`, etc.
- Mostly use enum backed values: `UserStatus::Active`, `ListingStatus::Active`, `PaymentStatus::Pending`, etc.

**Static helper methods:**
- `findByUsername()`, `latestActive()`, `pinned()`, `forUser()`, `paid()`, `getValue()`, etc.

**Enums used in payment domain:**
- `App\Enums\PaymentStatus` -- used by SBPayment, GatewayTransaction, Receipt
- PgwPayment and PgwSettlement cast status as `'integer'` (no enum)

**Hidden attributes:**
- User: `['password', 'remember_token']`
- CmsAdmin: `['password']`
- No other models use `$hidden`

**Factory trait:**
- Used on most models; absent from Nav, Page, Slider, Tag, CmsAdmin, InformationSetting
