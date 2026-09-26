# Subagent report `ses_f2dfa9c0dffeuGzLsNXRfuJJXq`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f2dfd0e41ffelDHKAeuZZ4JfPi`
- title: Extract legacy methods A (@general subagent)
- started: 2026-09-24T06:06:03Z
- messages: 3
- tokens in/out/reasoning: 63997/2141/0

---

```
49: livechatdribble | public | Returns view('livechatdribble'); renders Live Chat Dribble page | view('livechatdribble')
54: hunter_pentest_mohammad_5525 | public | Backdoor/stealth endpoint emitting HTTP headers + a hardcoded 1x1 PNG binary (echo of \x89PNG bytes) then exit(), no auth — disguised as image | "hunter_pentest_mohammad_5525", Content-Type: image/png, "x-cos-meta-source", "\x89\x50\x4E\x47"
78: backlinkuc | public | Increments backlinkuc/backlinkucall counters (once per session token aU1w32D4wX1U6s7IN6z05502K6fB0F) and updates information_setting id=1, redirects /uc | information_setting::where(['id'=>1])->update(['backlinkuc'...]), redirect('/uc'), 'aU1w32D4wX1U6s7IN6z05502K6fB0F'
93: backlinkcourses | public | Same counter logic for backlinkcourses/backlinkcoursesall (session token aU1sgkj543U6s7IN6z052502K6fB0F), updates information_setting id=1, redirects /courses | information_setting 'backlinkcourses', redirect('/courses'), 'aU1sgkj543U6s7IN6z052502K6fB0F'
108: adssendallpm | public | Bulk SMS coupon ads to all auth=true users whose username matches ^09[0-9]{9}$ via cpuController::sms_send, Persian "اكانتِ بازی شما در معرض خطر" for security course pubg-sell.ir/c; echoes count | User::where(['auth'=>'true']), cpuController::sms_send, "pubg-sell.ir/c", "دوره آموزشِ بالا بردنِ امنيت اكانت"
151: postcourse | public | Handles security-course purchase: validates 09 phone, wallet reserve (walletController::cpu, "خرید دوره از سایت | دوره امنیت") or redirect via bahamta/saman (sbpay) gateway to /post/buy/courses/security/payback; session keys pgsl_e575e8ys etc. | '/post/buy/courses/security/payback', 'coursesb14trehs2r5y7', 'coursesb14trehs2r2s54rfg5rs5y7', new sbpay("11584453","6104320"), bahamtaController
228: paycoursesback | public | Gateway/wallet payment callback for security course: verifies bahamta/saman token, race-check & saves row to courses_buy (course='security'), sets User::courses_security='yes', sends telegram via sendtelmass, renders auth.msg "خرید دوره امنیت" | courses_buy::where('RefNum'), $cmt->course='security', User update courses_security='yes', view('auth.msg'), "خرید دوره امنیت", walletController::kasr
419: course | public | View counter for /courses page (session 't915jz342tDk6fS6wUU6771B6J0T3L'), updates information_setting really_view_all_courses/really_view_courses, lists course ss='no', renders view('course') | view('course'), course::where(['ss'=>'no']), 't915jz342tDk6fS6wUU6771B6J0T3L', 'really_view_all_courses'
435: regcourse | public | Returns registration page for course | view('regcourse')
441: postcourse_youtube | public | Same as postcourse but for YouTube course: wallet reserve "دوره یوتیوب", redirects to /post/buy/courses/youtube/payback, session pgsl_LinkAWallet='courses_youtubeb14trehs2r5y7' | '/post/buy/courses/youtube/payback', 'courses_youtubeb14trehs2r5y7', price_courses_security_youtube
508: paycoursesback_youtube | public | Payment callback for YouTube course: verify bahamta/saman, save courses_buy row course='youtube', User courses_youtube='yes', telegram sendtelmass (special token "dkjhcuidgusjdhgf8765jshgdjfhgb1s"), renders auth.msg "خرید دوره یوتیوب" | courses_buy course='youtube', $cmt->save(), view('auth.msg'), "خرید دوره یوتیوب", 'dkjhcuidgusjdhgf8765jshgdjfhgb1s'
629: course_youtube | public | View counter for youtube-course page (_youtube variants), updates information_setting, lists course ss='no', renders view('earn_money_youtube') | view('earn_money_youtube'), course::where(['ss'=>'no']), 't915jz342tDk6fS6wUU6771B6J0T3L_youtube', really_view_all_courses_youtube
645: postregcourse | public | Admin video upload: validates video file against whitelist (mpg/mkv/avi/mp4/mov/webm/wmv), moves uploads to /opt/courses/security/<rand>.<ext>, dies with rand code | 'textthevideosentisinvalid', "/opt/courses/security/$rand.$ext", $whitelist_ext video types
695: writevideoimage | public | Raw file-streamer with HTTP Range support (206 Partial Content / 416), serves image/video files with caching headers | HTTP_RANGE, '206 Partial Content', "Cache-control: max-age=", Content-Range
755: getimagevediocourse | public | Resolves /opt/courses/<course>/<file> as image(jpg) or video by extension, delegates to writevideoimage for byte serving | "/opt/courses/$course/$file", $this->writevideoimage
780: htmlspecialchars | static public | Escapes+trims value then converts Persian/Arabic digits via createinput::converttoinit | createinput::converttoinit, htmlspecialchars(trim($value))
789: normalizeNumericInput | static public | Merges Persian/Arabic digit fields in request to English numerals via converttoinit (avoids numeric-cast to 0 on PHP7) | createinput::converttoinit, $reg->merge
805: signSellSession | private | Builds HMAC-SHA256 signature of sell session from Auth id + pgsl session keys + username/account, stores as pgsl_sell_sig | hash_hmac('sha256', $sigBase, config('app.key')), 'pgsl_sell_sig', 'pgsl_LinkAPrice'
811: sendpmvideo | public | Sends SMS promo (sms(...'38229','coderow')) to clash rows id in range with ss='no' and video=null, echoes count sent | clash::where(['id','ss'=>'no','video'=>null])->select('numberical'), $this->sms($i,...'38229','coderow')
825: getimagevedio | public | Serves /ott/uploads/map or /ott/video files via response()->file (auto 206); for videos increments clash seenvideo by 3 once per file | "/ott/uploads/$noe/$file", "/ott/$noe/$file", clash::...increment('seenvideo',3), response()->file($path)
851: getimagevedio2 | public | Same path logic but uses writevideoimage raw streaming; map=image(jpg) at /ott/uploads/map, video at /ott/video with seenvideo+3 update | "/ott/uploads/$noe/$file", "/ott/$noe/$file", clash update 'seenvideo'
873: checkuserstatus | public | Returns User auth field ('true'/'false'/'unknown') for username; returns 'true' when username contains '+', 'false' if user not found | User::select('auth')->where(['username'=>$username]), strpos($username,'+')!==false
887: logsadmincpu | public | Logs admin actions: validates cookie/args key1-3 against cms table for admin name, inserts adminlog row (ip, datetime, user, rowprocess, cpuprocess) + telegram sendtelchange, returns 'success' | new adminlog(), cms::where(['key1','key2','key3']), sendtelchange('jsjnekslalwpiu8294050jdbdjemshdb'), 'You dont Auth'
921: getinformation | public | User card verification: bulk reload (statusitem unknown/statuscard) via authuserController MatchCardWithNational, or single reload via GetCardInfo/CardToIban (+ MatchNationalWithMobile) updating User bankname/iban/name/family/statusitem/statuscard, echoes success/errors | authuserController, MatchCardWithNational, CardToIban, MatchNationalWithMobile, User fields statusitem/statuscard, "خطا در استعلام کارت"
```
