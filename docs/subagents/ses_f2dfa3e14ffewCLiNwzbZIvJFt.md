# Subagent report `ses_f2dfa3e14ffewCLiNwzbZIvJFt`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f2dfd0e41ffelDHKAeuZZ4JfPi`
- title: Extract legacy methods G (@general subagent)
- started: 2026-09-24T06:06:27Z
- messages: 4
- tokens in/out/reasoning: 27041/2431/0

---

5033: payback | public | Sell-flow payment callback: verifies sell-session HMAC sig (pgsl_sell_sig), validates discount codes, settles payment via wallet kasr/discount or saman(bahamta/PayPal) gateway verify, then inserts clash record (ss='mlgh'/'ntverify', presoff tiered loyalty %, infor1-27 fields, refidwallet, RefNum) and redirects to "/t/{id}" | pgsl_sell_sig, 'sell75s74th897rt', ry_acc::where(['pwd'=>...,'agahi'=>'sell']), clash::where('RefNum',...), $cmt->save(), moarefController::moareflog, redirect("/t/"), view('auth.msg'), درگاه/کیف پول/کد تخفیف

5340: recreate_group | public | Re-creates a delivery group for a sold ad: fetches buy row (optionally by buy_id + row_sell) and clash by idagahi, merges request fields (numberbuyer/numbersaller/numberrow/auth='63v5554gr6s5gr4es51y778'/kindof), and calls MadeLine::UltimateFunction (which ends with die('success')) | '63v5554gr6s5gr4es51y778', buy::where(['row_sell'=>$request->idagahi]), MadeLine, UltimateFunction, response()->json(['error'=>'Data not found'],404)

5383: clearBuySession | private | Forgets all buy-flow session keys including pgsl_e575e8ys, taxAmounte575e8ys, keybuy, rowbuy, jvhesrlh, LinkAPriceWallet, LinkAWallet, refidWallet, g57e875ges, buykindnoe(+price), bnpl_gw/bnpl_key, and security bindings pgsl_buy_user_id/buy_started_at/buy_sig | pgsl_bnpl_gw, pgsl_buy_sig, pgsl_e575e8ys, session()->forget

5399: paybuy | public | Buy step 1: normalizes numeric/phone input, optional guest creation (User, regex 09[0-9]{9}), guards clash ss=='no', applies ry_acc discount (ss='buy', agahi='buy'), BNPL eligibility (\App\Bnpl\BnplGateway) + VAT/vaseteh/presoff pricing, reserves wallet (walletController::reserve), sets buy sessions (LinkAWallet='buy1878787874r') + HMAC pgsl_buy_sig, then redirects to bahamta/saman (sbpay saveStoreInfo) gateway or routes to '/msg/buyback' | 'buy1878787874r', pgsl_g57e875ges, #takhfifemalpm, BnplGateway::initiate, "/msg/buyback", 'خرید اکانت ', redirect("/r/" . $rowacc)

5690: paybuyback | public | Buy step 2 callback: HMAC-verifies pgsl_buy_sig, guards clash + BNPL sessionBound, verifies saman (receiverParams)/bahamta/PayPal, kasr wallet, then inserts buy record (status='completed', pricepay incl. wallet, RefNum, kindof='PubgSell' + kindofprice for واسطه) and sets clash ss='yes', sends SMS texts 38118/26609/78863, moareflog, builds Persian Telegram receipt (خرید اکانت/تخفیف/ولت/نوع معامله/واسطه اختصاصی پابجی‌سِل), defers telgram/sendtelmass + MadeLine::UltimateFunction via app()->terminating | pgsl_buy_sig, buy::where('RefNum',...), $cmt->status='completed', clash::where(...)->update(['ss'=>'yes']), '38118', '26609', '78863', '63v5554gr6s5gr4es51y778', 'خرید اکانت', 'اسکرین صفحه را نگهدارید.', app()->terminating

6270: sendtelpost | public (implicit) | Send-to-Telegram paid flow start: validates rowtel, requires clash ss=='no', fixed price=1000, optional wallet for own ads only (walletController::cpu, desc 'ارسال به تلگرام توسط کاربر | شماره اگهی:'), sets sessions (LinkAWallet='sendtel6t7h89t7et'), then saman sbpay redirect to url('/msg/sendtel') or direct redirect '/msg/sendtel' | 'sendtel6t7h89t7et', pgsl_rowaccsendtel, url('/msg/sendtel'), 'ارسال به تلگرام توسط کاربر | شماره اگهی', $price = 1000

6337: sendtelpostback | public (implicit) | Send-to-Telegram callback: kasr wallet or saman receiverParams verify (RefNum/ResNum/SecurePan/TRACENO), then inserts acc_send_tg row (row_acc, RefNum, datatime, ip) and sends telgram($clash->id) + sendtelmass("$clash->id این شماره اگهی ارسال به تلگرام زده"), renders success receipt msp | acc_send_tg::where('RefNum',...), 'این شماره اگهی ارسال به تلگرام زده', $div->telgram($clash->id), 'اسکرین صفحه را نگهدارید.', view('auth.msg', [... 'noe'=>'s'])
