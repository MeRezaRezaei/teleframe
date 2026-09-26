# Subagent report `ses_f2dfa9074ffeh3x5csCd7MiJmm`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f2dfd0e41ffelDHKAeuZZ4JfPi`
- title: Extract legacy methods B (@general subagent)
- started: 2026-09-24T06:06:06Z
- messages: 3
- tokens in/out/reasoning: 21464/2448/0

---

1060: getinformation_old | public | Reload/verify card-auth info in bulk (reloadall=yes) or per-user via authuserController MatchCardWithNational/MatchNationalWithMobile/GetCardInfo/CardToIban, updates User statusitem/statuscard/bankname/depositNumber/iban/name/family | `statusitem='unknown'`, `statuscard`, `MatchCardWithNational`, `MatchNationalWithMobile`, `GetCardInfo`, `CardToIban`, `noereload`, `valuegetable`, `die("$number of Rows been reloaded...")`
1182: heartuserehraz | public | Decrements User heart by 1 (reduces user's remained auth attempts) and echoes 'success' | `$user->heart = $user->heart - 1`, `heart`, `echo 'success'`
1194: changeusernameuser | public | Bulk-renames a phone number (numberical) from old to new across clash and buy tables | `clash::where(['numberical'...)`, `buy::where(['numberical'...)`, `'change Done for sell and buy'`, `'not complete change for sell/buy'`
1211: verifyrowcms | public | Admin CMS row verification/flags: batch-reject unauthenticated users (reject + SMS), accept/reject/hide rows in clash/user/regprice tables, sends SMS (59856/59857/63697), calls createinput->telgram, walletController::giftauthonce, logs via logsadmincpu; listnumber branch prints regprice HTML table | `authcomment`, `'شماره تماس (سیمکارت) + کد ملی + تاریخ تولد + شماره کارت باید به نام یک شخص باشد'`, table names `clash`/`user`/`regprice`/`listnumber`, `'auth'=>'true'`, `'ss'=>'reject'`, `giftauthonce`, `telgram`, SMS '59856'/'59857'/'63697', `prfuser.php?username=`
1354: getwebservice | public | POSTs a phone number (params number/d_id='22b51ce8315792b8'/time) to external API http://195.201.15.10/api_number/v5/search_num.php and returns concatenated owner Name Family strings | `http://195.201.15.10/api_number/v5/search_num.php?t=`, `'d_id' => '22b51ce8315792b8'`, `$result[0]->data`, `Name . ' ' . Family`
1408: connect | public | Routes external connect pages by namesite param: view('connect') for pubg/pubgen, view('state_connect') for state | `namesite`, `view('connect')`, `view('state_connect')`
1417: newsstate | public | Renders the state news page | `view('newsstate')`
1422: paypalcheckout | public | Empty stub (PayPal checkout placeholder, no logic) | (empty)
1427: paypalcheckoutback | public | Empty stub (PayPal checkout back/callback placeholder, no logic) | (empty)
1432: getsortvalue | static | Maps request sort_by_price/sort_by_lvl params (hightolow/lowtohigh) to SQL order key/value, defaults to id DESC | `sort_by_price`, `sort_by_lvl`, `'hightolow'`, `'lowtohigh'`, `['id','DESC']`, `$key='lvl'`
1456: index | public | Homepage listing: for namesite state renders index with Persian title 'پابجی نیو استیت|...خرید و فروش'; hamsterkey→index_hamsterkey; for pubg/pubgen/callof queries clash rows (ss='no', attr pin or yes/no) with pagination (33) via getsortvalue and renders view('index') | `view('index')`, `view('index_hamsterkey')`, title 'پابجی نیو استیت | خبر گذاری پابجی نیو استیت و خرید و فروش نیو استیت', `clash::where(['ss'=>'no','attr'=>'pin',...])`, `attr`, `account=>'pubg'/'callof'`
1491: buy | public | Buy-page listing for pubg/pubgen/callof clash accounts (ss='no', pin unpinned) paginated 33/36, Persian Call of Duty title 'خرید اکانت کالاف دیوتی موبایل | خرید و فروش اکانت کالاف | کالاف سل', renders view('index') with p='buy' | `clash::where(array('ss'=>'no','attr'=>'pin','account'=>...))`, `'خرید اکانت کالاف دیوتی موبایل | خرید و فروش اکانت کالاف | کالاف سل'`, `'p'=>'buy'`, `texttitlepagebuy`
1519: clan | public | Clan account listing page: clash rows (ss='no', account='clan', attr pin) paginated, renders view('index') with p='clan' | `'account'=>'clan'`, `'p'=>'clan'`, `texttitlepageclan`, `clash::where(array('ss'=>'no',...))`
1534: callof | public | Call of Duty accounts listing (ss='no', account='callof') paginated, renders view('index') with p/bgn='callof' | `'account'=>'callof'`, `'p'=>'callof'`, `'bgn'=>'callof'`, `texttitlepagecallof`, `clash::where(array('ss'=>'no',...))`
1549: about | public | About page: view('abouten') for namesite pubgen else view('about') | `view('abouten')`, `view('about')`
1558: privacypolicy | public | Privacy policy page, always renders view('rulesen') | `view('rulesen')`
1563: rules | public | Rules page: view('rulesen') for pubgen else view('rules') | `view('rulesen')`, `view('rules')`
1572: othergames | public | Other-games accounts listing (ss='no', account='othergames', attr pin) paginated, renders view('index') with p/bgn='othergames' | `'account'=>'othergames'`, `'p'=>'othergames'`, `'bgn'=>'othergames'`, `texttitlepageothergames`, `clash::where(array('ss'=>'no',...))`
1587: channelpage | public | Channel-page accounts listing (ss='no', account='channelpage', attr pin) paginated, renders view('index') with p/bgn='channelpage' | `'account'=>'channelpage'`, `'p'=>'channelpage'`, `'bgn'=>'channelpage'`, `texttitlepagechannelpage`, `clash::where(array('ss'=>'no',...))`
1603: warzone | public | Warzone accounts listing (ss='no', account='warzone', attr pin) paginated, renders view('index') with p/bgn='warzone' | `'account'=>'warzone'`, `'p'=>'warzone'`, `'bgn'=>'warzone'`, `texttitlepagewarzone`, `clash::where(array('ss'=>'no',...))`
1618: sold | public | Sold accounts listing: clash rows ss='yes' paginated, renders view('index') with p='sold' | `clash::where(array('ss'=>'yes'))`, `'p'=>'sold'`, `texttitlepagesold`
1631: uctorow | public | Parses maneguc var_infor string ('key:label,key:label') and returns label for matching $uc key, else null | `$reg->var_infor['maneguc']`, `explode(',', ...)`, `explode(':', ...)`
1645: uc | public | Renders UC page | `view('uc2')`
1650: uc2 | public | Renders UC (second) page | `view('uc3')`
1655: cpusendcode | public | Sends login SMS code: dies 'okey' if already authed; else validates phone via createinput::normalizePhone + regex /^09[0-9]{9}$/ ('invalid' otherwise), sends code SMS pattern '28971' via $this->sms, echoes 's' | `Auth::check()`, `die('okey')`, `createinput::normalizePhone`, `/^09[0-9]{9}$/`, `'invalid'`, `'28971'`
1672: getlinklogin | public | Returns auto-login URL https://pubg-sell.ir/loginkey?username=X&id=Y&password=Z for a given username from User table, else 'NULL' | `"https://pubg-sell.ir/loginkey?username=...&id=...&password=..."`, `loginkey`, `User::where(['username'=>...])`, `'NULL'`
1682: price | public | Renders the authenticated-dashboard price-registration page | `view('auth.dashboard.price')`
1687: regprice | public | Price-registration checkout flow: requires Auth (redirect '/price' with Persian error 'برای ثبت قیمت گذاری وارد پنل کاربری بشید'), validates comment length 5–10000 ('حداقل/حداکثر تعداد کاراکتر...'), charges 2000 wallet (walletController::cpu 'پرداخت ثبت درخواست | قیمت گزاری', session keys pgsl_refidWallet/pgsl_e575e8ys/pgsl_jvhesrlh/pgsl_LinkAPriceWallet/pgsl_LinkAWallet='regprigevkhlajerfihg3'), redirects to bahamta/sbpay(pay '11584453'/'6104320') or '/post/price/reg/payback' | `redirect('/price')`, 'برای ثبت قیمت گذاری وارد پنل کاربری بشید', 'حداقل تعداد کاراکتر های فیلد توضیح قیمت گذاری باید 5 تا باشد', `$pricepay = 2000`, `walletController::cpu`, `bahamtaController()->pay`, `sbpay("11584453", "6104320"`, `'/post/price/reg/payback'`, `pgsl_LinkAWallet`, `$reg->var_infor['coursesport']`
