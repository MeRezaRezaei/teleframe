# Subagent report `ses_f2f8ccb62ffemsOSi8K6f5HYIc`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f54d5e1b5ffehTleN7LhuQGW35`
- title: Extract next goal (pass 8) (@explore subagent)
- started: 2026-09-23T22:46:46Z
- messages: 39
- tokens in/out/reasoning: 75292/26899/0

---

All five planes swept. Evidence summary below.

**1. Controller methods (deepest plane).** Extracted 542 lowercase method names from 62 legacy non-NX controllers; checked each against main `app/` (case-insensitive word search, incl. `@method`/string refs). 58 methods absent from main. For each, traced legacy reachability by plane (routes / views / non-controller app):
- **Route-dispatched (19 active)** — every one is ported under a clean rename, URL-for-URL: `posttournomentinstagrami`→TournamentController@postInstagram, `codepost...`→verifyInstagramCode, `getpwd`→AdminPanelController@forceResetPassword, `ajaxphp`(/cms/sendtel)→ListingController@ajaxSendToTelegram, `changeusernameuser`→changeUsername, `course_youtube`→CourseController@youtube, `getimagevedio`→PublicController@getMedia, `getimagevediocourse`→CourseController@getMedia, `groupcpu`→AdminPanelController@triggerMadeline, `kharid`(/r/{row})→PublicController@showListing, `loginpnlcms`→loginCMS, `logsadmincpu`→logsAdmin, `paycoursesback`→CourseController@callbackSecurity, `paycoursesback_youtube`→callbackYoutube, `poahaei`→ListingController@finalizeWithImages, `postcourse_youtube`→buyYoutube, `regtourback`→TournamentController@callback, `sendvideopost`→ListingController@uploadVideo, `sendvideoposttel`→triggerVideoNotification.
- **8 route refs were commented-out** in legacy (chargeback, getwebservice, hunter_pentest, livechatdribble, rapidapitranslate_test, sendpmvideo, postregcourse, sendmoneytogroupadmins) — dead.
- **Rest** (sendimg/sendimgs, uctorow, sendteltour, kasr_old, mflogs, sendpostrequest_*): no route/view/caller in legacy — dead; or private helpers (signSellSession/clearBuySession/clearPaymentSession, checkipiran — which early-returns `'OK'`). No reachable public behavior is missing.

**2. Models.** Focal tables: ry_acc=discount codes → Clean `DiscountCode` (G49 verified, merge 7ff995e8, 11 parity tests); telgroup→BotGroupChat/BotSubgroup (28 `telgroups` refs in main); sbpayment→SbPayment; pgw_partner(s)→PgwPartner; nx_*→Clean NxAi*/NxOnline; regprice (31 refs); clash (261). All covered.

**3. Middleware.** Surface 1:1 — checkdomain/newstatedomincheckdomain/pubgcheckdomain/varibaleInformation/RestorePayContext/TrackVisitor all present in main Kernel with identical aliases (`pubgdomin`, `newstatedomin`, `admin.auth` added); legacy `newstatedomin`(/news, G48) and `pubgdomin` groups mirrored in main routes/web.php:336/340.

**4. Events/listeners/observers.** Empty in legacy AND main; no boot() observers in either — nothing to port.

**5. Re-verified shipped.** G51: merge ca070c7a (19-cmd parity minus non-live PgwCreateViewer, 9 tests, gate 945/4/0); G50: 860d1a9c (giftauthonce + regression test); G49: 7ff995e8; G48: 938a79fe; G47: 22a1584b; G46: 0644b384 (24 PgwApiTest). All committed, gates green.

NO OTHER GOAL — every reachable legacy controller method, model write, middleware, and observer is ported or dead-in-legacy; remaining NX/G40-G41 work is lane-owned; secrets/migration Phases are operator/design-gated per rules.
