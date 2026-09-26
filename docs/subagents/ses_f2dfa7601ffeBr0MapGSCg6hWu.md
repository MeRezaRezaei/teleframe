# Subagent report `ses_f2dfa7601ffeBr0MapGSCg6hWu`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f2dfd0e41ffelDHKAeuZZ4JfPi`
- title: Extract legacy methods C (@general subagent)
- started: 2026-09-24T06:06:13Z
- messages: 4
- tokens in/out/reasoning: 14497/5188/0

---

1755: regpriceback(Request) | public | Payment-return callback for price-registration: wallet-only via walletController::kasr, or gateway verify (bahamtaController::verify / sbpay receiverParams for saman), race-condition guard on RefNum, saves new `regprice` row (ss='wittaaed', datefa via jdf, ip, key1 randcode(10,10)), telegram notify, redirects `/price?regprice=ok` | regprice, session pgsl_e575e8ys/pgsl_refidWallet, 'wittaaed', url('/pay/a'), sbpay, bahamtaController, 'پرداخت توسط خریدار لغو شده', redirect('/price?regprice=ok'), "این کاربر قیمت گزاری ای را با قیمت"

1929: loginpnlcmsregister(Request) | public | Registers a CMS admin: creates new `cms` (random username/password/key1/key2/key3, Hash::make password), echoes secret dashboard URL and printed credentials, die() | cms, '19MW3D7n3355u64zQ583zu5dyonu7ud0042itH0af2f9s1u5TA59y555q2zn/dashboard', 'name: ', 'username: ', 'password: ', randcode(15,15)

1956: check_capcha() | static | Empty stub function (no body) | (none — empty body)

1961: loginpnlcms(Request) | public | CMS admin login: checks cms::where(['username']), Hash::check password, sets 30-day cookies key1/key2/key3/name, logs 'This User Login To CMS Now' via logsadmincpu('welcome'), redirects to secret dashboard; wrong creds die('username And password wrong') | cms, setcookie("key1"/"key2"/"key3"/"name"), 'This User Login To CMS Now', '19MW3D7n3355u64zQ583zu5dyonu7ud0042itH0af2f9s1u5TA59y555q2zn/dashboard', 'username or password are wrong'

1980: regautopanelnumber($numbersub) | public | Auto-registers a User by phone (username=number) if absent: random 6-digit code password (randcode(0,6)), random key1, ip, timesend=time(), saves | User, randcode(0, 6), key1, timesend

2005: groupcpu(Request) | public | Routes MadeLine ad-group creator/close actions by noevalsend: 'creategroup' → UltimateFunction (merges numberbuyer/numbersaller/numberrow + auth), 'closecancel'/'closesuccuss' → After_Deal with noe='cancel'/'success'; die('Not Selected') | MadeLine, UltimateFunction, After_Deal, '63v5554gr6s5gr4es51y778', 'creategroup', 'closecancel', 'closesuccuss', 'Create Groupe Success'

2071: sendpmsell(Request) | public | Sends sell/PM actions by noevalsend: 'rowbuytel' → createinput::telgram, 'rowaccount'/'rowaccountonline'/'rowaccountvideo' → sms templates 38118/40212/38229 to clash numberical, 'billsell'/'billbuy' → self::pmbilltopay, 'billcopy_w' → walletController::cpuadmin settle (fee 7%/0) + BillMessenger::settleWallet, 'saveandsendhi' → MadeLine /api/message 'سلام وقت بخیر', 'sendyoutube' → Youtube::upload to /ott/video/ (title با شماره آگهی); each logsadmincpu + die | clash, sms '38118'/'40212'/'38229', BillMessenger::settleWallet, youtube, '/ott/video/', 'billsell', 'billbuy', 'billcopy_w', 'saveandsendhi', 'سلام وقت بخیر', 'خرید و فروش اکانت پابجی و کالاف پابجی سل', @wintothegod, 'Wallet Charge FAILED'

2177: pmbilltopay($noe,$id,$numberphone=false) | static | Builds and sends payment-receipt (فیش) texts (card/name/adId/price + 24h-payout promise) for billsell (clash pricereg minus seller fee darsad), billbuy (buy pricepay, 'برگشتی'), wallettobill; billsell via BillMessenger::sendBill(KIND_BANK), others via MadeLine /api/message DM + /api/sendMessage channel, results logged to MadelineOutbox with FLOOD_WAIT/PEER_FLOOD detection | '@wintothegod', '@greegrv4esg65e7867ew65t4e68t73er', BillMessenger::sendBill, KIND_BANK, MadelineOutbox, 'برگشتی', 'بابت فروشنده آگهی', 'فیش', 'فیش زده‌نشده', 'مبلغ شما تا 24 ساعت آینده', env('MADELINE_URL').'/api/message'

2284: walletBillMsg($user,$price,$adId) | static | Builds wallet-settlement receipt text: card/name/adId/price + "این مبلغ به کیف پول شما واریز شد." + BillMessenger::PAID_MARK (✅✅✅) — the فیش templates سهم فروشنده | BillMessenger::PAID_MARK, 'این مبلغ به کیف پول شما واریز شد', '$user->cardNumber', '$name <i>$adId</i>'

2299: changeadminedit(Request) | public | Generic admin row editor: DB::table($noetable default clash)->where('id',$numrowa)->update([$noepost=>$postvalue]); if value=='del' also AdApply::deleteTelegram($clash); createinput::telgram + logsadmincpu "Change Information" | DB::table('clash'), 'del', \App\Services\Ai\AdApply::deleteTelegram, "Change Information $numnoe To $postvalue", 'noetable'

2320: changecoursesuc(Request) | public | Updates a single information_setting row field: information_setting::where(['id'=>$numrowa])->update([$noepost=>$postvalue]); die('seccess') | information_setting, 'seccess'

2331: upuuc(Request) | public | UC(pubg uc) order callback: 'noauth' sets uc ss='yes'; 'senduc' guards stale orders via UcStale::shouldCancel + UcStaleCancel::cancel (شماره... بیش از DAYS روز), on success/charge sets charge yes/no, sms 70128/70127, UserNotify::ucCharged/ucRejected, reject refunds wallet 'برگشتی سفارش یوسی', MadeLine::SendMessage when var_infor noechargeuc='persian'; echoes 'اطلاعات ارسالی اشتباه میباشد!' | uc, UcStale, UcStaleCancel, sms '70128'/'70127', UserNotify::ucCharged/ucRejected, 'برگشتی سفارش یوسی با شماره', 'Charge Success UC To', '63v5554gr6s5gr4es51y778', 'سفارش پیدا نشد یا قبلاً پردازش شده است'

2409: ucBuyerVerified($username) | private | Checks UC order buyer is verified in users table: DB::table('users')->where('username')->value('auth') === 'true', false on exception; basis for stale-order guard | DB::table('users'), value('auth') === 'true'

2418: changeadminedituc(Request) | public | Updates UC price in info settings row: information_setting::where(['id'=>$numrowa])->update([$noepost=>$postvalue]); createinput::telgram + logsadmincpu "Change Price UC To"; die('seccess') | information_setting, "Change Price UC To", 'seccess'

2430: forgetme(Request) | public | Password reset: only if a clash row matches numberical=username + id; updates user password via Hash::make, redirects 'login?mach=ok' or 'login?error2=nomach' | clash, user, Hash::make, login?error2=nomach, login?mach=ok

2440: codetakhfifbuyemal(Request) | public | Validates buy discount coupon (کد تخفیف): ry_acc::where(['pwd'=>strtolower, ss='buy', agahi='buy']), checks timeend<=0 and (account=='all' or matches takhfifnoeacc), echoes "s,<darsad>" or "e,<errors>" from var_infor text keys | ry_acc, ss='buy', agahi='buy', textyourcodeisntcorrect, textyourcodewasending, textplsinsertthecode, "s,$raycode->darsad"

2468: sms($code,$number,$TemplateId,$parametr='VerificationCode',$noe=false) | public | Delegates SMS send: instantiates `sms` model and calls sendcode($code,$number,$TemplateId,$parametr,$noe) | sms, sendcode, 'VerificationCode'

2474: receiptprice(Request) | public | Bank-transfer receipt () handler: creates new `receipt` (key1 randcode(50,50), jdate datetimefa, ss='waiting', price), redirect /dashboard/regreceipts.php; or admin ops noecpu remove→delete / hidden→update hidden='yes' / charge→cms cookie auth check, update ss='yes'+admin+chargetimefa and walletController::cpuadmin 'کارت به کارت' | receipt, ss='waiting', ss='yes', 'کارت به کارت', '/19MW3D7n3355u64zQ583zu5dyonu7ud0042itH0af2f9s1u5TA59y555q2zn/dashboard/regreceipts.php', 'You dont Auth'

2531: createcode(Request) | public | Creates/deletes discount codes (کد تخفیف): removecode → ry_acc::delete + 'This ID code OFF deleted'; else creates ry_acc with pwd (codeself or randcode(4,5)), ss='ybm' (+account/taeedie) or ss='buy' with darsad (coderowbuy); logs + redirect createcode.php | ry_acc, ss='ybm', ss='buy', agahi='buy', "This code OFF created", '/19MW3D7n3355u64zQ583zu5dyonu7ud0042itH0af2f9s1u5TA59y555q2zn/dashboard/createcode.php'

2569: loyaltypoints() | public | Renders loyalty-points dashboard view | view('auth.dashboard.loyaltypoints')

2574: rapidapitranslate_test() | static | Test: translates a hardcoded Persian PUBG-skin ad text ('fa'→'en', true) and echoes it via translateController::translate | translateController::translate, 'تا گان آپگریدی یو ام پی مکس کانگ 5سالگی پابجی', 'یوسی', 'اک قدیمی'
