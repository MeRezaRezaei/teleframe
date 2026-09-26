# Subagent report `ses_f2dfda9aaffe3SRjjxm5lNF0jy`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f2dfe2056ffeDoM4jqvYyJmq77`
- title: Trace sell path in code (@explore subagent)
- started: 2026-09-24T06:02:43Z
- messages: 9
- tokens in/out/reasoning: 70711/2588/0

---

**Route chain (routes/web.php):**
- `GET /` `LawWebController@home` → `home` (no auth); `GET /pricing` `LawWebController@pricing` → `prices:index`; `GET/POST /register` (`AuthWebController@registerForm/register`, `guest` group, names `register`); `GET /console` → `AuthWebController@console`, name `console`, `middleware('auth')`.
- Auth group: `POST /checkout/{plan:slug}` → `BillingController@checkout` (`checkout`); `GET /checkout/{plan:slug}` → `show` (`checkout.show`); `POST /pricing/checkout-intent/{plan:slug}` → `intent` (`checkout.intent`); `GET /payment/verify` → `verify` (`payment.verify`); `GET /payment/result` → `result` (`payment.result`). All `auth` + throttle on POSTs.

**BillingController flow:**
- `intent()`: puts session key `billing.checkout_plan` = plan slug, redirects to `checkout.show`. `show()` re-puts it, renders `payment.checkout` (views: `payment.checkout.blade.php`, `payment.result.blade.php`).
- `checkout()`: rejects inactive/`monthly_irr<=0` plans; creates `Payment` (status Pending, gateway=activeDriver), gateway `startPayment()`; redirects `->away(redirectUrl())` or `payment.result?status=failed`.
- `verify()`: resolves pending payment by `?Authority` else latest pending; failure → Payment Failed + `payment.result?status=failed`; success → Paid + `ref_id`, then `activateSubscription()`: closes live subscriptions (status→canceled, ends_at=now), creates `Subscription` (plan_id, status active, starts_at now, ends_at +30d, trial_ends_at null, active_at now).

**MockGateway:** `startPayment` sets `authority=payment->uuid`, redirect URL `route('payment.verify', ['Authority' => $payment->uuid])`. `verify`: reads query `Status` (default `OK`), `OK` → paid with `ref_id = 'mock-ref-'.$uuid`, else failed.

**Schema (migrations):** `payments` (uuid, user_id, plan_id, amount_irr, status pending index, gateway, authority, ref_id); `subscriptions` (plan_id, status, starts_at, ends_at, trial_ends_at, active_at, unique `[user_id, active_at] whereNotNull`); `plans` (+ `monthly_irr`/`yearly_irr` in 2026_09_23_000002).

**Plans source:** `PlanSeeder` (updateOrCreate by slug) — free(0)/pro(4,000,000 IRR)/enterprise(20,000,000); `QuotaService::defaultPlan()` firstOrCreate `free`.

**TrialProvisioner:** on register, if `lawsearch.billing.trial_enabled` & no subscription & trial_days>0: creates trialing Subscription (plan from `trial_plan_slug` default `pro`, `trial_ends_at=now+days`), sets `users.trial_ends_at`.

**/console assertion point (`console.blade.php`):** stat card `data-plan="{{ $plan->slug }}"` with rial name (e.g. "Pro"), trial notice only when `$subscription->trial_ends_at` non-null; payments loop labels paid as `پرداختشده` + `ref_id`. Assert `data-plan="pro"`; new active Subscription status active.
