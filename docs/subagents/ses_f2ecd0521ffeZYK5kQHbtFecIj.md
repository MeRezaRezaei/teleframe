# Subagent report `ses_f2ecd0521ffeZYK5kQHbtFecIj`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f2ef614d7ffe8Sp0IhDSgSYCgg`
- title: Lock remaining legacy Verify methods (@general subagent)
- started: 2026-09-24T02:16:14Z
- messages: 17
- tokens in/out/reasoning: 100008/25428/0

---

All data gathered. Here is the fact sheet.

---

# FACT SHEET — Legacy NextPanel controllers (`Verify/User/Ads`)

## 0. PROVENANCE — READ FIRST

The paths you gave in `g40-nxctrl` **do not contain** `VerifyController.php` or `UserController.php` — that worktree only has clean `AdsController.php` (fully ported, 803 lines, clean schema). **No trace of `VerifyController`/`UserController` exists in the g40-nxctrl worktree** (verified: directory listing + glob).

The **legacy** files were deleted from the tree and live in git. The definitive legacy snapshot commit is `e603b3c5` `legacy: snapshot live /var/www/pubg-sell.ir as running reference`. I extracted:

- `e603b3c5:app/Http/Controllers/NextPanel/VerifyController.php` — **562 lines**
- `e603b3c5:app/Http/Controllers/NextPanel/UserController.php` — **370 lines**
- `e603b3c5:app/Http/Controllers/NextPanel/AdsController.php` — **712 lines**
- `e603b3c5:app/Http/Controllers/NextPanel/PanelController.php` — **258 lines** (base class: `logAction`, `sendSms`, `applySort`, `urlQuery`, `ok`, `fail`, `faDigits`, `normalizePhone`, `isPhone`, `authorizePanel`, `can`, `canAny`)
- `e603b3c5:config/nxpanel.php:30` → `'per_page' => 50` (identical in `g40-nxctrl/config/nxpanel.php:30`)

**Blocker for 4 of your questions:** the symbols `verifyUsers`, `nx_users`, `circule`, `getCardStatus`, `acceptReload`, `hideReload`, `getUsername`, `getUserByUsername`, `money`, `nclanclash`, `title` **do not exist anywhere in this repo, in any commit, in the worktrees, in the views, or in deploy-backups** (verified via `git log -S` across all paths + `grep -r`). Details per item below.

---

## VERIFYCONTROLLER (legacy, `e603b3c5`, 562 lines)

### O. All public methods
`index` (23), `action` (73), `acceptAllClashes` (155), `hideAll` (186), `reload` (223), `reloadAll` (353), `heart` (548). Private: `apiError` (198).

**There is NO method named `verify` (singular), NO `show`, NO `enUsers`, NO `verifyUsers`, NO `acceptAll`, NO `acceptReload/hideReload`, NO `getUsername/getUserByUsername/getCardStatus`, NO `__construct`.** The main action is **`action()`** (handles accept/reject/hidden for user-or-clash). `reload/reloadAll/acceptAllClashes/hideAll` are **separate public methods**, not handled by `action`.

`acceptedClashes` = `acceptAllClashes` (the "تایید همه آگهیها" button). `authApproved/authRejected` are **not controller methods** — they are `App\Services\UserNotify` calls (see D).

### A. Method bodies verbatim (legacy VerifyController)

**`index` (lines 23–67):**
```php
public function index(Request $request)
{
    $this->authorizePanel('index_verify');

    $mode = $request->input('mode', 'pending'); // pending | all | hidden
    $username = trim((string)$request->input('username', ''));
    if ($username !== '') {
        $normalized = self::normalizePhone($username);
        if (self::isPhone($normalized)) {
            $username = $normalized;
        }
    }

    $query = DB::table('users');
    if ($username !== '') {
        $query->where('username', $username);
        $mode = 'search';
    } elseif ($mode === 'all') {
        $query->where(['auth' => 'true', 'hidden' => 'false']);
    } elseif ($mode === 'hidden') {
        $query->where(['auth' => 'false', 'hidden' => 'true']);
    } else {
        $mode = 'pending';
        $query->where(['ss' => 'wittaaed', 'hidden' => 'false']);
    }

    $users = $query->orderByDesc('statuscard')->orderByDesc('statusitem')->orderByDesc('id')
        ->paginate((int)config('nxpanel.per_page'))
        ->appends(self::urlQuery($request));

    $accounts = collect();
    try {
        $accounts = DB::table('clashes')->where('ss', 'notverify')->orderByDesc('id')->limit(50)->get();
    } catch (Exception $e) {
    }

    // آخرین تصمیم AdGuard برای آگهیهای همین صف — عمداً holdهایی که
    // خودکار تأیید/رد نشدهاند و منتظر نظر ادمیناند
    $aiReviews = \App\Services\Ai\AdReviewStore::latestFor($accounts->pluck('id')->all());

    // اعتبار و یادداشت ادمین برای کاربرانِ این صفحه
    $userMeta = UserMeta::forUsernames(collect($users->items())->pluck('username'));

    return view('nxpanel.verify.index', compact('users', 'accounts', 'mode', 'username', 'userMeta', 'aiReviews'));
}
```
Columns read: `users.username`, `users.auth`, `users.hidden`, `users.ss`, `users.statuscard`, `users.statusitem`, `users.id` (paginate/orderBy). Table `clashes`: `ss`, `id` (pluck → `AdReviewStore`). **No `->select()` anywhere → `select *`** full rows.
> `self::normalizePhone` / `self::isPhone` / `self::urlQuery` resolve to `PanelController` statics (PanelController.php:161/179/140).

**`action` (lines 73–149) — THE main action:**
```php
public function action(Request $request)
{
    $this->authorizePanel('index_verify');
    $request->validate([
        'type' => 'required|in:user,clash',
        'id' => 'required|numeric',
        'action' => 'required|in:accept,reject,hidden',
        'comment' => 'nullable|string|max:1000',
    ]);

    $comment = (string)$request->input('comment', '');

    if ($request->type === 'clash') {
        if ($request->action === 'hidden') {
            return $this->fail('برای آگهی فقط تایید یا رد ممکن است');
        }
        $status = $request->action === 'accept' ? 'no' : 'del';
        if (clash::where(['id' => $request->id])->update(['ss' => $status])) {
            $label = 'Reject';
            if ($request->action === 'accept') {
                try {
                    $inv = new createinput();
                    $inv->telgram($request->id);
                } catch (Exception $e) {
                }
                $label = 'Accept';
            }
            $row = clash::where(['id' => $request->id])->first();
            $this->logAction($row ? $row->numberical : $request->id, "$label a registered Row");
            // خبر به فروشنده در بات — قبلاً فقط در پنلِ کاربری دیده میشد
            if ($row) {
                try {
                    if ($request->action === 'accept') {
                        UserNotify::adApproved($row->numberical, $row->id);
                    } else {
                        UserNotify::adRejected($row->numberical, $row->id, $comment);
                    }
                } catch (Exception $e) {
                }
            }
        }
        Cache::forget('nxpanel_pending_counts');
        return $this->ok(['message' => 'انجام شد']);
    }

    // type === user
    if ($request->action === 'accept') {
        $status = ['auth' => 'true', 'ss' => 'yes', 'authcomment' => $comment, 'hidden' => 'false'];
    } elseif ($request->action === 'reject') {
        $status = ['auth' => 'false', 'ss' => 'reject', 'authcomment' => $comment, 'hidden' => 'false'];
    } else {
        $status = ['hidden' => 'true', 'authcomment' => $comment];
    }

    $user = User::where(['id' => $request->id, 'auth' => 'false'])->first();
    if (User::where(['id' => $request->id])->update($status)) {
        if ($request->action === 'accept' && $user) {
            // همان رفتار قدیمی: ۱۰ هزار تومان هدیه احراز (یکبار در عمر) + پیامک خوشآمد
            walletController::giftauthonce($user->username);
            $this->sendSms($user->name . ' ' . $user->family, $user->username, '59857', 'name');
            $this->logAction($user->username, 'Accept user authentication: ');
            try {
                UserNotify::authApproved($user->username);
            } catch (Exception $e) {
            }
        } elseif ($request->action === 'reject' && $user) {
            $this->sendSms('شماره تماس،شماره کارت،کد ملی و تاریخ تولد', $user->username, '59856', 'information');
            $this->logAction($user->username, 'Reject user authentication: ');
            try {
                UserNotify::authRejected($user->username, $comment);
            } catch (Exception $e) {
            }
        }
    }
    Cache::forget('nxpanel_pending_counts');
    return $this->ok(['message' => 'انجام شد']);
}
```
Columns read: `clashes.ss`, `clashes.id`, `clashes.numberical`; `users.id`, `users.auth`, `users.name`, `users.family`, `users.username`. Writes: `clashes.ss`; `users.auth/ss/authcomment/hidden`.

**`acceptAllClashes` (155–180):**
```php
public function acceptAllClashes(Request $request)
{
    $this->authorizePanel('index_verify');

    $rows = clash::where('ss', 'notverify')->get();
    $total = 0;
    foreach ($rows as $row) {
        if (clash::where(['id' => $row->id])->update(['ss' => 'no'])) {
            $total++;
            try {
                $inv = new createinput();
                $inv->telgram($row->id);
            } catch (Exception $e) {
                // خطای ارسال تلگرام یک آگهی نباید کل عملیات را متوقف کند
            }
            $this->logAction($row->numberical, 'Accept a registered Row (bulk)');
            try {
                UserNotify::adApproved($row->numberical, $row->id);
            } catch (Exception $e) {
            }
        }
    }
    Cache::forget('nxpanel_pending_counts');

    return $this->ok(['message' => "$total آگهی تایید و به تلگرام ارسال شد"]);
}
```
Reads: `clashes.ss`, `clashes.id`, `clashes.numberical`. Writes: `clashes.ss = 'no'`.

**`hideAll` (186–195):**
```php
public function hideAll(Request $request)
{
    $this->authorizePanel('index_verify');

    $count = User::where(['ss' => 'wittaaed', 'hidden' => 'false'])->update(['hidden' => 'true']);
    $this->logAction('hide-all', "Hide all pending users: $count rows");
    Cache::forget('nxpanel_pending_counts');

    return $this->ok(['message' => "$count کاربر مخفی شد"]);
}
```
Writes: `users.hidden = 'true'` where `ss='wittaaed' AND hidden='false'`.

**`apiError` (198–213, private static helper):**
```php
private static function apiError($resp)
{
    if (!$resp) {
        return 'عدم دسترسی به سرویس استعلام';
    }
    if (isset($resp->MessageFromCore->message)) {
        return (string)$resp->MessageFromCore->message;
    }
    if (isset($resp->message)) {
        return (string)$resp->message;
    }
    if (isset($resp->detail)) {
        return (string)$resp->detail;
    }
    return 'پاسخ نامشخص از سرویس';
}
```

**`reload` (223–338) — single-user inquiry (`mode=card|full`):**
```php
public function reload(Request $request)
{
    $this->authorizePanel('index_verify');
    $request->validate([
        'id' => 'required|numeric',
        'mode' => 'required|in:card,full',
    ]);

    $user = User::find($request->id);
    if (!$user) {
        return $this->fail('کاربر پیدا نشد');
    }

    $authuser = new authuserController();
    $errors = [];

    if ($request->mode === 'card') {
        try {
            $cardinfo = $authuser->GetCardInfo($user->cardNumber);
            if ($cardinfo && isset($cardinfo->cardInfo)) {
                // فقط فیلدهای غیرخالیِ پاسخ جایگزین میشوند — پاسخ ناقص چیزی را پاک نمیکند
                if (isset($cardinfo->cardInfo->bank) && $cardinfo->cardInfo->bank !== '') {
                    $user->bankname = $cardinfo->cardInfo->bank;
                }
                if (isset($cardinfo->cardInfo->depositNumber) && $cardinfo->cardInfo->depositNumber !== '') {
                    $user->depositNumber = $cardinfo->cardInfo->depositNumber;
                }
                if (isset($cardinfo->cardInfo->ownerName) && $cardinfo->cardInfo->ownerName !== '') {
                    $user->name = $cardinfo->cardInfo->ownerName;
                }
            } else {
                $errors[] = 'کارت: ' . self::apiError($cardinfo);
            }
        } catch (Exception $e) {
            $errors[] = 'کارت: خطا در استعلام';
        }
    } else {
        // ۱) کارت به شبا — فقط پاسخ موفق جایگزین مقادیر قبلی میشود
        try {
            $cardinfo = $authuser->CardToIban($user->cardNumber);
            if ($cardinfo && isset($cardinfo->ibanInfo)) {
                // فقط فیلدهای غیرخالیِ پاسخ جایگزین میشوند — پاسخ ناقص چیزی را پاک نمیکند
                $info = $cardinfo->ibanInfo;
                if (isset($info->bank) && $info->bank !== '') {
                    $user->bankname = $info->bank;
                }
                if (isset($info->depositNumber) && $info->depositNumber !== '') {
                    $user->depositNumber = $info->depositNumber;
                }
                if (isset($info->iban) && $info->iban !== '') {
                    $user->iban = $info->iban;
                }
                if (isset($info->status) && $info->status !== '') {
                    $user->cardstatus = $info->status;
                }
                if (isset($info->owners[0]->firstName) && $info->owners[0]->firstName !== '') {
                    $user->name = $info->owners[0]->firstName;
                }
                if (isset($info->owners[0]->lastName) && $info->owners[0]->lastName !== '') {
                    $user->family = $info->owners[0]->lastName;
                }
            } else {
                $errors[] = 'شبا: ' . self::apiError($cardinfo);
            }
        } catch (Exception $e) {
            $errors[] = 'شبا: خطا در استعلام';
        }

        // ۲) تطبیق کارت با کد ملی — فقط پاسخ قطعی (matched true/false) ذخیره میشود
        try {
            $match = $authuser->MatchCardWithNational($user->cardNumber, $user->nationalCode, $user->birthDate);
            if (isset($match->matched)) {
                $user->statusitem = $match->matched ? 1 : 0;
            } else {
                $errors[] = 'تطبیق کارت/کدملی: ' . self::apiError($match);
            }
        } catch (Exception $e) {
            $errors[] = 'تطبیق کارت/کدملی: خطا در استعلام';
        }

        // ۳) تطبیق کد ملی با موبایل (شاهکار) — فقط پاسخ قطعی ذخیره میشود
        try {
            $match = $authuser->MatchNationalWithMobile($user->nationalCode, $user->username);
            if (isset($match->matched)) {
                $user->statuscard = $match->matched ? 1 : 0;
            } else {
                $errors[] = 'شاهکار: ' . self::apiError($match);
            }
        } catch (Exception $e) {
            $errors[] = 'شاهکار: خطا در استعلام';
        }
    }

    $changed = $user->isDirty();

    // استعلامِ تازه میتواند ردیفِ در انتظار را واجدِ تأیید خودکار کند —
    // بدون این، ردیف با هر دو استعلامِ سبز تا ابد «احراز نشده» میماند
    $autoApproved = VerifyAutoApprove::eligibleOnRefresh($user);
    if ($autoApproved) {
        VerifyAutoApprove::mark($user, VerifyAutoApprove::FROM_REFRESH);
    }
    $user->save();
    $this->logAction($user->username, 'Reload user inquiry (' . $request->mode . ')' . (count($errors) ? ' with errors' : ''));

    if ($autoApproved) {
        VerifyAutoApprove::reward($user);
        $this->logAction($user->username, 'Accept user authentication: (auto after reload)');
        Cache::forget('nxpanel_pending_counts');
    }

    $auto = $autoApproved ? ' — ✅ هر دو استعلام سبز بود، کاربر خودکار احراز شد (هدیه + پیامک)' : '';
    if (count($errors) > 0) {
        return $this->ok(['message' => ($changed ? 'بخشی ذخیره شد — ' : 'چیزی تغییر نکرد — ') . implode(' | ', $errors) . $auto]);
    }
    return $this->ok(['message' => 'استعلام و ذخیره انجام شد' . $auto]);
}
```
Columns read: `users.cardNumber`, `users.nationalCode`, `users.birthDate`, `users.username`, `users.statusitem`, `users.statuscard`, `users.iban`, `users.bankname` (via Eloquent `User` model, `User::find`). External API calls on `authuserController`: `GetCardInfo`, `CardToIban`, `MatchCardWithNational`, `MatchNationalWithMobile`.

**`reloadAll` (353–545) — batch, cursor `after`, limit 10, 20s budget:** (full body already quoted in the section below §B/D — it reads the same user columns; here are parse-relevant parts.)
> Parsing reference: lines 377–389 build the batch, 415–487 the 3 optional per-row inquiries, 497–508 auto-approve+reward, 522–544 response.

**`heart` (548–561):**
```php
public function heart(Request $request)
{
    $this->authorizePanel('index_verify');
    $request->validate(['id' => 'required|numeric']);

    $user = User::find($request->id);
    if (!$user) {
        return $this->fail('کاربر پیدا نشد');
    }
    $user->heart = $user->heart - 1;
    $user->save();

    return $this->ok(['message' => 'ثبت شد', 'heart' => (int)$user->heart]);
}
```
Read+write: `users.heart` (decrement by 1).

### B. Exact queries per method (VerifyController)
- `index`: `DB::table('users')` → where chains (see A) → `orderByDesc('statuscard')->orderByDesc('statusitem')->orderByDesc('id')` → `paginate((int)config('nxpanel.per_page'))->appends(self::urlQuery($request))`. **No select(), no joins, no limit-on-query.** Secondary: `DB::table('clashes')->where('ss','notverify')->orderByDesc('id')->limit(50)->get()`.
- `action`: `clash::where(['id'=>$id])->update(['ss'=>$status])`; then `clash::where(['id'=>$id])->first()`; then `User::where(['id'=>$id,'auth'=>'false'])->first()`; then `User::where(['id'=>$id])->update($status)`.
- `acceptAllClashes`: `clash::where('ss','notverify')->get()`; per row `clash::where(['id'=>$row->id])->update(['ss'=>'no'])`.
- `hideAll`: `User::where(['ss'=>'wittaaed','hidden'=>'false'])->update(['hidden'=>'true'])`.
- `reload`: `User::find($request->id)` (Eloquent).
- `reloadAll`: 
```php
$base = User::where(['ss' => 'wittaaed', 'hidden' => 'false'])
    ->where(function ($q) {
        $q->whereNotIn('statusitem', ['1', '0'])->orWhereNull('statusitem')
            ->orWhereNotIn('statuscard', ['1', '0'])->orWhereNull('statuscard')
            ->orWhere('iban', '')->orWhereNull('iban')
            ->orWhere('bankname', '')->orWhereNull('bankname');
    });
...
$after = (int)$request->input('after', 0);
$users = (clone $base)->where('id', '>', $after)->orderBy('id')->limit(10)->get();
...
$remaining = (clone $base)->where('id', '>', $lastId)->count();
```
- `heart`: `User::find($request->id)`.
- Wallet preflight: `$wallet = $authuser->WalletBalance();` (line 361) reading `$wallet->wallet_balance` (368), `$balance <= 0` → fail (369–371).

### C. Values assigned per action (VerifyController)
| Method | Write | Value |
|---|---|---|
| `action` clash accept | `clashes.ss` | `'no'` |
| `action` clash reject | `clashes.ss` | `'del'` |
| `action` user accept | `users.auth`, `users.ss`, `users.authcomment`, `users.hidden` | `'true'`, `'yes'`, `$comment`, `'false'` |
| `action` user reject | same 4 | `'false'`, `'reject'`, `$comment`, `'false'` |
| `action` user hidden | `users.hidden`, `users.authcomment` | `'true'`, `$comment` |
| `acceptAllClashes` | `clashes.ss` | `'no'` |
| `hideAll` | `users.hidden` | `'true'` |
| `reload` card | `bankname`,`depositNumber`,`name` | từ API (non-empty only) |
| `reload` full | `bankname`,`depositNumber`,`iban`,`cardstatus`,`name`,`family` | từ API (non-empty only) |
| `reload` full | `statusitem` | `1`/`0` (from `MatchCardWithNational->matched`) |
| `reload` full | `statuscard` | `1`/`0` (from `MatchNationalWithMobile->matched`) |
| `reloadAll` | `statuscard`/`statusitem` | `1`/`0` (only when currently not `'1'`/`'0'`) |
| `reloadAll` | `iban`,`bankname`,`depositNumber`,`cardstatus`,`name`,`family` | from `CardToIban` (non-empty only) |
| `heart` | `users.heart` | `heart - 1` |

### D. Logging / notifications (VerifyController)
| Call | Exact string/args | Line |
|---|---|---|
| `logAction` | `"$label a registered Row"` label=`Accept`/`Reject` | 101 |
| `logAction` | `'Accept user authentication: '` | 133, 329 (auto-after-reload), 506 (`'(auto after reload-all)'`) |
| `logAction` | `'Reject user authentication: '` | 140 |
| `logAction` | `'Accept a registered Row (bulk)'` | 170 |
| `logAction` | `"Hide all pending users: $count rows"` | 191 |
| `logAction` | `'Reload user inquiry (' . $request->mode . ')'` + `' with errors'` | 325 |
| `logAction` | `"Reload batch after=$after: rows=$updatedRows calls=$calls fail=$failedRows skip=$skipped auto=$approved remaining=$remaining balance=$balance"` | 523 |
| `UserNotify::adApproved($row->numberical, $row->id)` | (clash accept) | 106, 172 |
| `UserNotify::adRejected($row->numberical, $row->id, $comment)` | (clash reject) | 108 |
| `UserNotify::authApproved($user->username)` | (user accept) | 135 |
| `UserNotify::authRejected($user->username, $comment)` | (user reject) | 142 |
| `walletController::giftauthonce($user->username)` | gift on accept | 131 |
| `sendSms($user->name.' '.$user->family, $user->username, '59857', 'name')` → `PanelController::sendSms` → `(new sms)->sendcode(...)` | accept SMS | 132 |
| `sendSms('شماره تماس،شماره کارت،کد ملی و تاریخ تولد', $user->username, '59856', 'information')` | reject SMS | 139 |
| `(new createinput())->telgram($request->id)` | telegram repost on clash accept | 95, 166 |

**No `SmsService::`, no `TelegramNotifyService::` in legacy VerifyController.** (Telegram channel for admin logs goes through `PanelController::logAction` → `createinput->sendtelchange("$name | $row : $text", config('nxpanel.log_channel'))`, PanelController.php:211.) `UserNotify::authApproved/authRejected` exist as a *service* — the verify controller is only a caller.

### E. `nx_users` join
**NO.** There is no `verify()`/`verifyUsers()` and **no `nx_users` join anywhere**. `DB::table('users')` (line 36) and Eloquent `User` are the only user sources; `cache`, `heart` etc. are `users` columns read via the model, not aliased with `users.` prefix. `circule` column does not exist.

### P. DB::table vs Eloquent
**Both.** `DB::table('users')` (36), `DB::table('clashes')` (55); Eloquent `clash::` (90,100,159,162), `User::` (127,128,190,231,553). `PanelController::logAction` writes via `adminlog` model (adminlog.php save).

---

## USERCONTROLLER (legacy, `e603b3c5`, 370 lines)

### F. `index` + `enUsers` shape
**No `userShape`/inline select exists** — both use raw `DB::table('users')` = `select *`, no aliasing.

`index` (22–51):
```php
public function index(Request $request)
{
    $this->authorizePanel('index_prfuser');

    $query = DB::table('users');

    $search = trim((string)$request->input('q', ''));
    if ($search !== '') {
        $this->applyAdvancedSearch($query, $search);
    }

    $auth = $request->input('auth', '');
    if (in_array($auth, ['true', 'false'], true)) {
        $query->where('auth', $auth);
    }

    $hasWallet = $request->input('wallet', '');
    if ($hasWallet === 'yes') {
        $query->where('cache', '>', 0);
    }

    $users = $this->applySort($query, $request, self::SORTABLE)
        ->paginate((int)config('nxpanel.per_page'))
        ->appends(self::urlQuery($request));

    // اعتبار و یادداشت ادمین برای کاربرانِ این صفحه
    $userMeta = UserMeta::forUsernames(collect($users->items())->pluck('username'));

    return view('nxpanel.users.index', compact('users', 'search', 'auth', 'hasWallet', 'userMeta'));
}
```
Sortable columns: `const SORTABLE = ['id','username','cache','auth','ss','datatime','created_at','heart'];` (line 20). Where conditions: `auth='true'|'false'`, `cache > 0` when `wallet=yes`. **No `ss='yes'/'wittaaed'` filter here.**

`enUsers` (348–369):
```php
public function enUsers(Request $request)
{
    $this->authorizePanel('index_EnUsers');

    $query = DB::table('users')->where('typeuser', '!=', 'number');

    $search = trim((string)$request->input('q', ''));
    if ($search !== '') {
        $query->where(function ($q) use ($search) {
            $q->where('email', 'like', "%$search%")->orWhere('name', 'like', "%$search%");
        });
    }

    $users = $this->applySort($query, $request, ['id', 'name', 'email', 'typeuser', 'created_at', 'ss'])
        ->paginate((int)config('nxpanel.per_page'))
        ->appends(self::urlQuery($request));

    // اعتبار و یادداشت ادمین برای کاربرانِ این صفحه
    $userMeta = UserMeta::forUsernames(collect($users->items())->pluck('username'));

    return view('nxpanel.users.enusers', compact('users', 'search', 'userMeta'));
}
```
Where: `typeuser != 'number'`. Search: `email LIKE %s% OR name LIKE %s%`. Sortable: `['id','name','email','typeuser','created_at','ss']`. **`covert=`/national-code search filters do NOT exist** — those live in `applyAdvancedSearch` (below).

### Q. `applyAdvancedSearch` — static, quoted verbatim (UserController 60–110)
```php
public static function applyAdvancedSearch($query, $search)
{
    $search = trim(self::faDigits(createinput::converttoinit($search)));

    // شماره موبایل با هر فرمتی: +98 918 545 9998 / 0098… / بدون صفر / ارقام فارسی
    $phone = self::normalizePhone($search);
    if (self::isPhone($phone)) {
        $tail = substr($phone, 1); // بدون صفر اول تا 98… های ذخیرهشده هم پیدا شوند
        $query->where(function ($q) use ($phone, $tail) {
            $q->where('username', $phone)
                ->orWhere('username', 'like', "%$tail%");
        });
        return;
    }

    $digits = preg_replace('/[^0-9]/', '', str_replace([' ', '-', '_'], '', $search));

    // شماره کارت ۱۶ رقمی → تطبیق با نسخههای redacted هم
    if (strlen($digits) === 16) {
        $first6 = substr($digits, 0, 6);
        $last4 = substr($digits, -4);
        $query->where(function ($q) use ($digits, $first6, $last4) {
            $q->where('cardNumber', 'like', "%$digits%")
                ->orWhere('cardNumber', 'like', "$first6%$last4");
        });
        return;
    }

    // فقط رقم (موبایل، کد ملی، بخشی از کارت، آیدی)
    if ($digits !== '' && $digits === $search) {
        $query->where(function ($q) use ($digits) {
            $q->where('username', 'like', "%$digits%")
                ->orWhere('nationalCode', 'like', "%$digits%")
                ->orWhere('cardNumber', 'like', "%$digits%");
            if (strlen($digits) <= 9) {
                $q->orWhere('id', $digits);
            }
        });
        return;
    }

    // متن: هر کلمه باید جایی در نام/فامیل/ایمیل باشد
    $words = preg_split('/\s+/u', $search, -1, PREG_SPLIT_NO_EMPTY);
    foreach ($words as $word) {
        $query->where(function ($q) use ($word) {
            $q->whereRaw("CONCAT(IFNULL(name,''),' ',IFNULL(family,'')) LIKE ?", ["%$word%"])
                ->orWhere('email', 'like', "%$word%")
                ->orWhere('username', 'like', "%$word%");
        });
    }
}
```
Columns touched: `username`, `cardNumber`, `nationalCode`, `id`, `name`, `family`, `email`.

### G. `show` (113–227)
```php
public function show(Request $request, $username)
{
    $this->authorizePanel('index_prfuser');

    $user = User::where(['username' => $username])->first();
    if (!$user) {
        // شاید شماره آگهی وارد شده باشد — از طریق آگهی به کاربر برسیم
        $clash = DB::table('clashes')->where('id', $username)->first();
        if ($clash) {
            return redirect()->route('nxpanel.users.show', $clash->numberical);
        }
        abort(404, 'کاربر پیدا نشد');
    }

    $safe = function ($callback) {
        try {
            return $callback();
        } catch (Exception $e) {
            return collect();
        }
    };

    $clashes = $safe(function () use ($user) {
        return DB::table('clashes')->where('numberical', $user->username)->orderByDesc('id')->limit(100)->get();
    });
    $buys = $safe(function () use ($user) {
        return DB::table('buys')->where('numberical', $user->username)->orderByDesc('id')->limit(100)->get();
    });
    $ucs = $safe(function () use ($user) {
        return DB::table('ucs')->where('username', $user->username)->orderByDesc('id')->limit(100)->get();
    });
    $walletLogs = $safe(function () use ($user) {
        return DB::table('cachelogs')->where('username', $user->username)->orderByDesc('id')->limit(150)->get();
    });
    $receipts = $safe(function () use ($user) {
        return DB::table('receipts')->where('username', $user->username)->orderByDesc('id')->limit(100)->get();
    });
    $regprices = $safe(function () use ($user) {
        return DB::table('regprices')->where('username', $user->username)->orderByDesc('id')->limit(100)->get();
    });
    $payments = $safe(function () use ($user) {
        return DB::table('sbpayments')->where('username', $user->username)
            ->where('ref_num', '!=', 'null')->where('payment', '!=', 0)
            ->orderByDesc('id')->limit(100)->get();
    });

    // وضعیت گروه باز تلگرام برای آگهیهای این کاربر (برای دکمههای اکشن)
    $openGroups = [];
    try {
        $openGroups = DB::table('telgroups')
            ->whereIn('coderow', collect($clashes)->pluck('id'))
            ->where('ended', 'no')
            ->pluck('coderow')->all();
    } catch (Exception $e) {
    }

    // آگهیهایی که خرید دارند (برای آیکون «اطلاعات خریدار»)
    $purchasedAds = AdsController::purchasedAdIds(collect($clashes)->pluck('id'));

    // ─── آمار کلی کاربر برای کارتهای پروفایل ───
    $userStats = [
        'buys_count' => 0, 'buys_sum' => 0,
        'uc_count' => 0, 'uc_sum' => 0,
        'ads_active' => 0, 'ads_sold' => 0, 'ads_total' => 0,
        'gateway_sum' => 0,
        'wallet_in' => 0, 'wallet_out' => 0,
    ];
    try {
        $buyAgg = DB::table('buys')->where('numberical', $user->username)->where('ss', 'yes')
            ->select(DB::raw('COUNT(*) c'), DB::raw('SUM(pricepay) s'))->first();
        $userStats['buys_count'] = $buyAgg ? (int)$buyAgg->c : 0;
        $userStats['buys_sum'] = $buyAgg ? (int)$buyAgg->s : 0;

        $ucAgg = DB::table('ucs')->where('username', $user->username)->where('charge', 'yes')
            ->select(DB::raw('COUNT(*) c'), DB::raw('SUM(pricepay) s'))->first();
        $userStats['uc_count'] = $ucAgg ? (int)$ucAgg->c : 0;
        $userStats['uc_sum'] = $ucAgg ? (int)$ucAgg->s : 0;

        $userStats['ads_total'] = DB::table('clashes')->where('numberical', $user->username)->count();
        $userStats['ads_active'] = DB::table('clashes')->where('numberical', $user->username)->where('ss', 'no')->count();
        $userStats['ads_sold'] = DB::table('clashes')->where('numberical', $user->username)->where('ss', 'yes')->count();

        $userStats['gateway_sum'] = (int)DB::table('sbpayments')->where('username', $user->username)
            ->where('ref_num', '!=', 'null')->where('payment', '!=', 0)->sum('payment');

        $userStats['wallet_in'] = (int)DB::table('cachelogs')->where('username', $user->username)
            ->where('status', '1')->where('noepay', '+')->sum('pricepay');
        $userStats['wallet_out'] = (int)DB::table('cachelogs')->where('username', $user->username)
            ->where('status', '1')->where('noepay', '-')->sum('pricepay');
    } catch (Exception $e) {
    }

    // ─── نمودار روند موجودی کیف پول (آخرین تراکنشها از قدیم به جدید) ───
    $walletChart = ['labels' => [], 'values' => []];
    try {
        $chartRows = collect($walletLogs)->take(60)->reverse()->values();
        foreach ($chartRows as $log) {
            $walletChart['labels'][] = (string)$log->datetime;
            $walletChart['values'][] = (int)$log->pricerest;
        }
    } catch (Exception $e) {
    }

    $canSendUc = $this->canAny(['index_manegeuc', 'index_prfuser']);
    $canActUc = $this->can('reg_senduc');

    // امتیاز اعتماد این کاربر (۱-۱۰، پیشفرض ۵)
    $metaInfo = UserMeta::forUsernames([$user->username]);
    $userTrust = isset($metaInfo[$user->username]) ? (int)$metaInfo[$user->username]['trust'] : UserMeta::DEFAULT_TRUST;

    return view('nxpanel.users.show', compact(
        'user', 'clashes', 'buys', 'ucs', 'walletLogs', 'receipts', 'regprices', 'payments',
        'openGroups', 'purchasedAds', 'canSendUc', 'canActUc', 'userStats', 'walletChart', 'userTrust'
    ));
}
```
User query: `User::where(['username'=>$username])->first()` — **`select *`, no `nixal`/`citytable` joins exist** (those tables are not referenced anywhere in these controllers). Fallback: `DB::table('clashes')->where('id',$username)->first()` then redirect via `$clash->numberical`.
Columns the `show.blade.php` view reads from `$user` (grep of `resources/views/nxpanel/users/show.blade.php`): `auth, authcomment, bankname, birthDate, cache, cardNumber, cardstatus, comment, created_at, datatime, depositNumber, family, heart, iban, id, name, nationalCode, numauth, ss, statuscard, statusitem, username`. (Controller supplies full rows; the view does its own column access.)

### H. `WalletBalance`/wallet usage, verify heartbeat, `applyAdvancedSearch`
- `WalletBalance()` — **only in VerifyController::reloadAll** (line 361) on `authuserController`, reads `->wallet_balance`. Not in UserController.
- UserController wallet: `walletAdjust` (288–345): reads `$user->cache` (308, 338–343), writes via `walletController::cpuadmin($amount, $description, $direction === 'plus', $user->username, false, null, true, true)` (333), and `adminController::pmbilltopay('wallettobill', $amount, $user->username)` (321) for bill-based withdrawals. Also `setNote` writes `users.comment` (274); `walletLogs` read `cachelogs.datetime`, `cachelogs.pricerest` (210–211).
- Heartbeat: **`VerifyController::heart`** (548) is the only heartbeat endpoint (decrements `users.heart`). Also `verify/index.blade.php` renders heart as `str_repeat('♥', min(8, (int)$user->heart))` and posts to `nxpanel.verify.heart` (view lines 58–62).
- `applyAdvancedSearch`: exists, static, quoted verbatim in §Q.

---

## ADSCONTROLLER (two versions)

### Legacy AdsController (`e603b3c5`, 712 lines)
No `listingShape`/`buyShape` — it queries `DB::table('clashes')`/`DB::table('buys')` directly (`select *`). Methods: `index`(34), `details`(130), `toggle`(215), `taeed`(236), `taeedAction`(244), `mlgh`(261), `mlghSeen`(270), `vip`(282), `buys`(291), `buysAction`(330), `refundBuyer`(358), `sendBuyerBill`(412, private), `payMethodLabel`(481, static), `buyStatusLabel`(512, private static), `purchasedAdIds`(525, static), `buyerInfo`(547), `recreateGroup`(621), `lastGroupId`(683, private static), `sendTelegram`(693). **No `telgram` method at all** — it instantiates `createinput` and calls `$inv->telgram(...)` (226, 704).

Legacy `buys` query (295–321): `DB::table('buys')`; if `mode!=='all'` → `where('veiw','!=','yes')`; search → `numberical LIKE %s% OR row_sell=s OR id=s`; sort allowed `['id','datatime','numberical','price','pricepay','row_sell','ss']`; `paginate((int)config('nxpanel.per_page'))`.

Legacy `purchasedAdIds` (525–537):
```php
public static function purchasedAdIds($adIds)
{
    $adIds = collect($adIds)->filter()->values();
    if ($adIds->isEmpty()) {
        return [];
    }
    try {
        return DB::table('buys')->whereIn('row_sell', $adIds)
            ->distinct()->pluck('row_sell')->all();
    } catch (Exception $e) {
        return [];
    }
}
```

Legacy `buysAction` (330–349):
```php
if ($request->action === 'success') {
    DB::table('buys')->where('id', $request->id)->update(['ss' => 'yes', 'veiw' => 'yes']);
} elseif ($request->action === 'cancel') {
    DB::table('buys')->where('id', $request->id)->update(['ss' => 'no', 'veiw' => 'yes']);
} else {
    DB::table('buys')->where('id', $request->id)->update(['veiw' => 'yes']);
}
$this->logAction($request->id, 'Buy request action: ' . $request->action);
```

### I. `listingShape` — this is the **CLEAN** AdsController (`g40-nxctrl/app/Http/Controllers/NextPanel/AdsController.php`, 62–82). Not in legacy. Verbatim:
```php
public static function listingShape()
{
    return DB::connection('pubg_sell_clean')->table('listings')
        ->leftJoin('users', 'listings.user_id', '=', 'users.id')
        ->select(
            'listings.*',
            'users.username as numberical',
            'listings.level as lvl',
            'listings.seen_count as seenacc',
            'listings.register_price as pricereg',
            'listings.member_count as rowmember',
            'listings.created_at as datatime',
            'listings.comment_text as comment',
            'listings.login_username as noelogin',
            'listings.login_password as noelogin2',
            'listings.game_link as link3pubg2',
            'listings.rebuy_link as link4pubg',
            DB::raw("CASE listings.status WHEN 0 THEN 'no' WHEN 1 THEN 'yes' WHEN 3 THEN 'del' ELSE 'mlgh' END as ss"),
            DB::raw("CASE WHEN listings.is_pin = 1 THEN 'pin' ELSE '' END as attr")
        );
}
```
**No `addSelect` used anywhere.** Joins: single `leftJoin('users', 'listings.user_id', '=', 'users.id')`. Details view then accesses legacy-named columns that no longer exist on clean (`uc`, `rank`, `royalpass`, `skinvizhes`, `regionpubg`, `sessenelait`, `sessenmax`, `noeclan`, `viprequest` — null-safe `?? null` via `$row->uc ?? null` at clean AdsController:227–240).

### J. `buyShape` (CLEAN, 85–103) + buy actions
```php
public static function buyShape()
{
    return DB::connection('pubg_sell_clean')->table('purchases')
        ->select(
            'purchases.id',
            'purchases.listing_id as row_sell',
            'purchases.price',
            'purchases.amount_paid as pricepay',
            'purchases.msisdn as numberical',
            'purchases.card_number as numbercard',
            'purchases.reference_number as RefNum',
            'purchases.trace_no as TRACENO',
            'purchases.type as kindof',
            'purchases.ip as ip',
            'purchases.created_at as datatime',
            'purchases.buyer_username as username',
            DB::raw("CASE purchases.status WHEN 0 THEN '' WHEN 1 THEN 'yes' WHEN 2 THEN 'mlgh' ELSE 'no' END as ss")
        );
}
```
CLEAN `purchasedAdIds` (603–615): `DB::connection('pubg_sell_clean')->table('purchases')->whereIn('listing_id', $adIds)->distinct()->pluck('listing_id')->all()`.
CLEAN buy action = `buysAction` (399–417): `success` → `status = PurchaseStatus::Paid`; `cancel` → `PurchaseStatus::Failed`; else log-only (no `veiw` column). There is **no method named `buy`** in either version; the action method is `buysAction` and the list method is `buys`.

### K. `telgram` helper — CLEAN AdsController (795–802, matches your line hint)
```php
/** ارسال/ویرایش پست تلگرام آگهی — معادل createinput::telgram */
private function telgram($id, $edit = false)
{
    try {
        $service = new ListingTelegramService();
        $service->post($id, $edit);
    } catch (Exception $e) {
    }
}
```
Callers in clean: `toggle` (303, `$this->telgram($request->id, true)`), `sendTelegram` (788, `$this->telgram($clashRow->id)`).
**Correction to your note:** the legacy UserController does **not** call `telgram`. Its only reference to AdsController is `AdsController::purchasedAdIds(...)` (legacy UserController:170). In legacy, ad-to-telegram is `(new createinput())->telgram($id[, true])` (legacy VerifyController:95/166, legacy AdsController:226/704).

### L. `clash_id` / `nclanclash` / `wittaaed` in ads queries
- `clash_id`: only in the AdGuard review table — `DB::table('nx_ai_ad_reviews')->where('clash_id', $id)` (legacy AdsController:192; clean AdsController:274). Not a listing query, and in clean it maps to `listings.id`.
- `nclanclash`: **does not exist** anywhere.
- `wittaaed`: **not used in any ads/listing query** (legacy or clean). It appears only on `users` in VerifyController (`index` 46, `hideAll` 190, `reloadAll` 377) — a user `ss` value, never an ad column.

---

## YES/NO answers (M–R)

**M. `money` (or `title`) column:** **NO to both.** Neither legacy UserController::show, nor any verify path, nor any view reads a `money` or `title` column. Wallet balance is read solely as `cache` (users) / `pricepay`+`pricerest` (cachelogs) / `pricerest` (chart). `grep` for `money|title` across `resources/views/nxpanel/users/show.blade.php` + `nxpanel/verify/index.blade.php` and all PHP: zero hits.

**N. heart in legacy verify index, "blue heart"?** **Legacy verify index query has no explicit shape** (`select *`) and orders by `statuscard`/`statusitem`/`id`; `heart` is **not** projected/aliased in the query. The `verify/index.blade.php` view **does read `$user->heart`** and renders it as a count of `♥` characters (line 62: `{{ str_repeat('♥', min(8, (int)$user->heart)) }}`) and posts decrements to `nxpanel.verify.heart` (line 61). It is a **red/char heart, not a "blue heart"** — there is no blue-heart column or logic anywhere.

**O.** Listed above: `index, action, acceptAllClashes, hideAll, reload, reloadAll, heart` (+ private `apiError`). Main action = **`action`**. No `verify` method exists.

**P.** **Both** DB::table and Eloquent are used (see §P list).

**Q.** Yes — quoted verbatim above.

**R.** `per_page` = `(int)config('nxpanel.per_page')` = **50** everywhere: legacy VerifyController:50, legacy UserController:44, 362, legacy AdsController:100, 320, clean AdsController:180, 389, and clean UserController targets same config. (Value confirmed in `config/nxpanel.php:30`, both in legacy snapshot and in `g40-nxctrl`.)

---

## Port-relevant gotchas
- Legacy gateway columns referenced but absent on clean: `veiw` (buys/clashes), `viprequest`, `attr='pin'`, `pricereg`, `seenacc`, `rowmember`, `noeclan`, `na` etc. — clean maps them (see listingShape/buyShape aliases; clean AdsController comment lines 32–43 documents the mapping).
- Legacy user columns written by verify that do NOT exist on clean `users` (canonical migration lacks them): `auth, ss, statuscard, statusitem, authcomment, datatime, bankname, depositNumber, cardstatus, numauth, heart, cache, comment, ip, typeuser, circumflex…` — per `docs/clean-data-layer/surveys/migration-survey.md` and `tests/Feature/CommandsSurfaceParityTest.php:204` (which adds `auth/ss/statuscard/statusitem/authcomment/datatime` at runtime via `Schema::table` for parity tests).
- `VerifyBackfillAutoApprove` (clause `where('statuscard','1')->where('statusitem','1')`, `app/Console/Commands/VerifyBackfillAutoApprove.php:50`) relies on the same legacy verify semantics.
- If your downstream verify signals differ from the snapshot (e.g. you expected `verify`/`verifyUsers`), double-check whether you're targeting the `/var/www/pubg-sell.ir` live code or an older branch — **this repository's git history never contained those symbols.**

Want me to also dump `UserNotify` (`authApproved`/`authRejected`/`adApproved`/`adRejected`) and `VerifyAutoApprove` signatures for the port?
