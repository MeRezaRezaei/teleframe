# Subagent report `ses_f74cc4703ffeqeWqDBaUyxzJqs`

- agent: `explore`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f74cc8d36ffept3Z3PhbSOH2Yc`
- title: Find model files referenced (@explore subagent)
- started: 2026-09-10T12:03:37Z
- messages: 3
- tokens in/out/reasoning: 2719/1942/0

---

Here are the full contents of all four model files, followed by a summary.

---

## 1. `/home/me/Documents/projects/pubg-sell.ir/app/Models/buy.php`

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class buy extends Model
{
    use HasFactory;

    protected $fillable = [
        'row_sell',
        'idrow',
        'username_buyer',
        'name',
        'price',
        'pricepay',
        'numberical',
        'status',
        'user',
        'RefNum',
        'datatime',
        'payment',
        'kindof',
    ];

    protected $casts = [
        'row_sell' => 'integer',
        'idrow' => 'integer',
        'price' => 'integer',
        'pricepay' => 'integer',
    ];

    public function clash()
    {
        return $this->belongsTo(clash::class, 'row_sell');
    }

    protected static function newFactory()
    {
        return \Database\Factories\BuyFactory::new();
    }
}
```

| Property | Value |
|---|---|
| **Table** | `buys` (Laravel pluralization of `buy`) |
| **Fillable** | `row_sell`, `idrow`, `username_buyer`, `name`, `price`, `pricepay`, `numberical`, `status`, `user`, `RefNum`, `datatime`, `payment`, `kindof` |
| **Casts** | `row_sell` (int), `idrow` (int), `price` (int), `pricepay` (int) |
| **Relationships** | `clash()` -- belongsTo `clash` via `row_sell` |

---

## 2. `/home/me/Documents/projects/pubg-sell.ir/app/Models/clash.php`

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class clash extends Model
{
    use HasFactory;

    protected $fillable = [
        'username', 'name', 'nameen', 'lvl', 'imgmap', 'numberical',
        'price', 'price_en', 'pricereg', 'rowmember', 'ss', 'attr',
        'status', 'user', 'account', 'keyconvart', 'video', 'seen',
        'seenacc', 'comment', 'comment_en', 'RefNum', 'moarefisode',
        'datatime', 'presoff', 'payment',
    ];

    protected $casts = [
        'price' => 'integer',
        'price_en' => 'integer',
        'pricereg' => 'integer',
        'seen' => 'integer',
        'seenacc' => 'integer',
        'presoff' => 'integer',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'numberical', 'username');
    }

    public function scopeActive($query)
    {
        return $query->where('ss', 'no');
    }

    public function scopePinned($query)
    {
        return $query->where('attr', 'pin');
    }

    public function scopeVip($query)
    {
        return $query->where('price', '>=', (int) config('listing.vip_gate', 20000000));
    }

    public function scopeOrdered($query, $sortBy = null, $dir = null)
    {
        $default = config('listing.sorts.default', ['key' => 'id', 'dir' => 'DESC']);
        $key = $default['key'] ?? 'id';
        $direction = $default['dir'] ?? 'DESC';

        if ($sortBy !== null && in_array($sortBy, ['price', 'lvl'], true)) {
            $key = $sortBy;
        }
        if ($dir !== null && in_array(strtoupper((string) $dir), ['ASC', 'DESC'], true)) {
            $direction = strtoupper((string) $dir);
        }

        return $query->orderBy($key, $direction);
    }

    protected static function newFactory()
    {
        return \Database\Factories\ClashFactory::new();
    }
}
```

| Property | Value |
|---|---|
| **Table** | `clashes` (Laravel pluralization of `clash`) |
| **Fillable** | `username`, `name`, `nameen`, `lvl`, `imgmap`, `numberical`, `price`, `price_en`, `pricereg`, `rowmember`, `ss`, `attr`, `status`, `user`, `account`, `keyconvart`, `video`, `seen`, `seenacc`, `comment`, `comment_en`, `RefNum`, `moarefisode`, `datatime`, `presoff`, `payment` |
| **Casts** | `price` (int), `price_en` (int), `pricereg` (int), `seen` (int), `seenacc` (int), `presoff` (int) |
| **Relationships** | `user()` -- belongsTo `User` via `numberical` -> `username` |
| **Scopes** | `scopeActive` (ss='no'), `scopePinned` (attr='pin'), `scopeVip` (price >= vip_gate), `scopeOrdered` (configurable sort) |

---

## 3. `/home/me/Documents/projects/pubg-sell.ir/app/Models/User.php`

```php
<?php

namespace App\Models;

use App\Models\hamsterkey\UserCode;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public $timestamps = true;

    protected $fillable = [
        'username', 'password', 'status', 'coins', 'coins_spent'
    ];

    public function codes()
    {
        return $this->hasMany(UserCode::class);
    }

    protected $hidden = [
        'password', 'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
    ];
}
```

| Property | Value |
|---|---|
| **Table** | `users` (Laravel default) |
| **Fillable** | `username`, `password`, `status`, `coins`, `coins_spent` |
| **Casts** | `email_verified_at` (datetime) |
| **Hidden** | `password`, `remember_token` |
| **Relationships** | `codes()` -- hasMany `UserCode` |

---

## 4. `/home/me/Documents/projects/pubg-sell.ir/app/Models/numbersmahds.php`

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class numbersmahds extends Model
{
    use HasFactory;
    protected $guarded = [];
}
```

| Property | Value |
|---|---|
| **Table** | `numbersmahds` (Laravel pluralization of `numbersmahds`, but the model name itself already sounds plural, so the actual table name may be `numbersmahdses` depending on migration) |
| **Fillable** | None explicitly defined -- uses `$guarded = []` (all attributes are mass-assignable) |
| **Casts** | None |
| **Relationships** | None defined |

---

## Key Observations

- **`buy` <-> `clash`**: The `buy` model belongs to a `clash` via the `row_sell` foreign key (which references `clashes.id`). This is the buyer-to-listing relationship.
- **`clash` <-> `User`**: The `clash` model belongs to a `User` via `numberical` -> `username`. This is the listing-owner relationship (the seller's phone number links to their username).
- **`User` <-> `UserCode`**: The `User` has many `UserCode` records (from the `hamsterkey` sub-namespace).
- **`numbersmahds`**: Completely bare model -- no fillable, no casts, no relationships. Uses `$guarded = []` which makes all columns mass-assignable (potential security concern).
