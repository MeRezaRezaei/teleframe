# Subagent report `ses_f2dfd0e41ffelDHKAeuZZ4JfPi`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f2e084ee9ffeCecyycvNRQnGHa`
- title: adminController legacy-method audit (@general subagent)
- started: 2026-09-24T06:03:23Z
- messages: 18
- tokens in/out/reasoning: 106917/34431/0

---

Analysis complete. Report: `/tmp/codeg-acp/1585-6ba8c4f0/g62-analysis/section-adminController.md`

**Summary**
- Total public methods: **112** (of 123 funcs; 11 private helpers excluded). Source is `legacy-final/app/Http/Controllers/adminController.php` (task path `app/Controllers/...` didn't exist).
- **MOVED: 89** — shop pages (`/buy`/`/kharid`/`/uc`/`/sell`/`/courses`...) → `PublicController`/`ListingController`/`UCController`/`CourseController`; payments (`pa`/`payba`/`paybuy`/`payback`...) → `PaymentController`/`OrderController`; CMS/admin → `AdminPanelController` (+ Admin/* subcontrollers). `/` legacy `adminController@index` → superseded by `PublicController@index` (web.php:150).
- **DROPPED: 23**

Top 10 DROPPED:
1. `adssendallpm:108` — bulk SMS coupon blast to all phone users
2. `getinformation_old:1060` — old duplicate card-verification flow
3. `getwebservice:1354` — external phone-owner lookup API (route disabled)
4. `openaitranslate:2584` — OpenAI gpt-4 curl translate (hardcoded secret)
5. `postregcourse:645` — admin course-video upload (dead in both trees)
6. `sendvideopost2:3421` — legacy single-file video upload (superseded)
7. `sendimgs:3496` — legacy ad-image page upload
8. `sendimg:3491` — image-upload page
9. `walletBillMsg:2284` — seller-share wallet-bill text builder
10. `sendteltour:2854` — tournament telegram mass-broadcast

All 23 DROPPED verified: no matches in main app/routes/resources (most are dead stubs, commented-out-route endpoints, or superseded helpers — none are live legacy endpoints lost).
