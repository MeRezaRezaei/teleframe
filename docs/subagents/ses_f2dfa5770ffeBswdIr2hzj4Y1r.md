# Subagent report `ses_f2dfa5770ffeBswdIr2hzj4Y1r`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f2dfd0e41ffelDHKAeuZZ4JfPi`
- title: Extract legacy methods E (@general subagent)
- started: 2026-09-24T06:06:21Z
- messages: 3
- tokens in/out/reasoning: 14231/3055/0

---

3263: handleVideoChunk | private | Chunked upload of ad video: whitelist ext (mp4/mkv/...), chunks in /ott/video/.chunks, verifies clash row by [id,numberical], reassembles to /ott/video/{rand}.{ext}, updates clash rowvideo+1/video, deletes old video, dispatchTranscode, Telegram "$rowtel برای این آگهی الان ویدیو ثبت شده" | clash::where/update, /ott/video/.chunks, textTheofferIDisrequirement, textyourvideoaccountshouldnotbemorethan50MB, 'okok'
3408: rrmdir | private | Recursively unlinks all files in a temp upload dir then rmdir | glob($dir.'/*'), @unlink, @rmdir
3421: sendvideopost2 | public | Legacy single-file video upload (50MB cap, ext+mime whitelist) for a clash ad (matches id+numberical; pubgen uses email), moves to /ott/video/{rand}.{ext}, updates clash rowvideo+1/video, deletes old video, dispatchTranscode, Telegram "$rowtel برای این آگهی الان ویدیو ثبت شده", dies 'okok' | $_FILES['video'], clash::where/update, /ott/video/, textthevideosentisinvalid
3491: sendimg | public | Renders the image-upload view | view('sendimg')
3496: sendimgs | public | Processes uploaded ad image for a clash (by id): resizes q sellclasher 400x163 else 300x553, stamps watermark3 + watermark2, saves /ott/uploads/map/{imgmap}n.jpg & .jpg, redirects /sendimg | clash::where, /ott/uploads/map/, image/watermark3.png, redirect('/sendimg')
3517: imagf | public | Uploads up to AdImageHash::MAX_IMAGES images: EXIF orientate, 450px thumb (watermark3) + ≤1600px big (watermark2) saved as {rand}{vf}.jpg / {rand}{vf}n.jpg to /ott/uploads/map/, deletes old imgmap files, returns $rand | Image::make, image/watermark2.png, /ott/uploads/map/, unlink imgmap
3575: rememberLinkAPayer | private | Persists A-gateway payer identity to session; priority: bot link token 'p' (BotPay::resolveToken + DmIdentity::phoneFor → pgsl_LinkAPayer/pgsl_LinkAPayPending) else Auth username | pgsl_LinkAPayer, pgsl_LinkAPayPending, BotPay::resolveToken, Auth::user()->username
3598: paya2 | public | Initiates A-gateway payment for a price arg: bahamta redirect else saman sbpay("11584453","6104320",url('/pay/a')), saveStoreInfo(price*10) + pgsl_LinkAPrice + sendParams; renders view('pay.paya') | bahamtaController, sbpay, /pay/a, pgsl_LinkAPrice, view('pay.paya'), Aportaway
3625: pa | public | POST variant of A-gateway initiation: normalizeNumericInput(price), rememberLinkAPayer, bahamta redirect or saman sbpay saveStoreInfo(price*10) + pgsl_LinkAPrice + sendParams | normalizeNumericInput, bahamtaController::pay, sbpay, /pay/a, pgsl_LinkAPrice
3651: payba | public | A-gateway callback/verify: bahamta verify (pay_pan, total/10, pay_ref) or saman receiverParams with session payerA; rejects duplicate RefNum via buy::where('RefNum'), handles 'tekrari'/'RefNum تکراری', marks bot link paid (BotPay::markPaidByRef), success view 'auth.msg' "با تشکر , پرداخت مبلغ $price تومان ..." (پرداخت توسط خریدار لغو شده / شماره مرجع قبلاً استفاده شده), Telegram mass on success | bahamtaController::verify, sbpay receiverParams, buy::where RefNum, view('auth.msg'), pgsl_LinkAPayer, sendtelmass
3757: ajaxphp | public | AJAX: sends a clash ad row (by sendacctg id) to Telegram via createinput->telgram; echoes 'PubG In Send Telegram Successful' / 'Not Send , Is Not Record Account For Table Clash' | clash::where id, telgram, table Clash
3770: ajaxchange | public | Panel AJAX: (1) send-to-telegram for clash row (limits attr no/yes/pin rowsendtel, charges 1000 via walletController::cpu, "ارسال به تلگرام توسط کاربر", بررسی ss=='no'); (2) delete ad → ss='yes' + refund 1000 cpuadmin "برگشتی بابت حذف اکانت"; (3) generic column edit with Validator, blocks secret columns (id,keyconvart,key1,key2,datatime,remember_token,image1,ip), pricereg → price +17% & presoff tiers; updates clash | clash::where/update, walletController::cpu/cpuadmin, sendtelchange, rowsendtel, pricereg, presoff, "ارسال به تلگرام", "عدم موجودی", "فروش رفته"
3901: changecalume | public | Maps clash column name → Persian label for change notifications | pricereg→'قیمت', sessenelait→'سیزن الایت', lvl→'لول', mony→'سکه', uc→'یوسی', rank→'بنک', commentclan→'توضیحات کلن'
3951: validateAndRoundQuantity | public | Quantity guard: non-numeric→1, <1→1, else ceil() | is_numeric, ceil
3962: clearPaymentSession | private | Forgets all UC/payment session keys (pgsl_iduseruc, pgsl_uchowmany60uc, pgsl_LinkAPriceWallet, pgsl_refidWallet, pgsl_sig, pgsl_bnpl_gw/key, _uc_msp, _uc_pygiri ...) | session()->forget, pgsl_iduseruc, pgsl_bnpl_gw
3976: ucbuy | public | مرحله اول خرید — UC (یوسی پابجی) order step 1: validates buyer (guest needs 09XXXXXXXXX phone) / فرمول فرم uc rows (id:qty), 60-UC daily limit 2 (user uctimestamp or uc60_guest cookie), BNPL gateway (BnplGateway::eligibleRow/applyPercent/inRange), wallet pay via walletController::cpu "خرید یوسی توسط کاربر", stores pgsl_* session + HMAC pgsl_sig; routes to /uc/buy/back via bahamta/saman gates or wallet_only; errors redirect '/uc' | clash-free; BnplGateway, walletController::cpu, pgsl_pricepayuc, 'pgsl_LinkAWalletsingle'=>'ucw5f48sh7te654', product_name 'خرید یوسی پابجی موبایل', /uc/buy/back, "شما فقط میتوانید روزی 2 بسته 60 تایی خرید کنید"
