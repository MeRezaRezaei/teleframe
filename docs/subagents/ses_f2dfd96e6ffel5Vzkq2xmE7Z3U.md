# Subagent report `ses_f2dfd96e6ffel5Vzkq2xmE7Z3U`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f2dfe2056ffeDoM4jqvYyJmq77`
- title: Read test conventions (@explore subagent)
- started: 2026-09-24T06:02:48Z
- messages: 6
- tokens in/out/reasoning: 16285/2404/0

---

Investigation complete. Findings:

**1. What exists** — `tests/Feature/BillingFrontendTest.php` (pricing→checkout→verify UI flow), `PaymentFlowTest.php` (checkout/verify/reset contracts, Zarinpal via `Http::fake`), `TrialLifecycleTest.php` (register→trial provisioning), `BillingSchemaTest.php`, `PlanSeederTest.php`, `PlansSurfaceTest.php`. Most relevant pair: **BillingFrontendTest** (rendering + full verify) and **PaymentFlowTest** (billing contracts).

**2. Canonical setup** — `final class … extends TestCase { use RefreshDatabase; setUp(): config()->set('lawsearch.payments.driver', 'mock'); }`. No `WithoutMiddleware`, no CSRF bypass — users are **factory-created** (`User::factory()->create()`) then `actingAs($user)`. Real registration exists only in TrialLifecycleTest: `postJson('/api/v1/auth/register', [...])->assertCreated()` (provisions trialing Subscription). Plans via `$this->seed(PlanSeeder::class)` (idempotent per slug; pro = `monthly_irr 4_000_000`).

**3. Flow** — `from(route('prices:index'))->post(route('checkout', ['plan'=>'pro']))` → asserts redirect to `payment.verify` with `Payment::query()->sole()->authority`; then `get(route('payment.verify', ['Authority'=>$payment->authority, 'Status'=>'OK']))` → redirects `payment.result?status=success`. Verify is an **HTTP GET**, no `Http::fake` needed under mock driver. Assertions: `assertSee('Pro')`, `assertSee('400,000')`, `assertSee('تومان / ماه')`; then `$payment->refresh(); assertSame(PaymentStatus::Paid, $payment->status)` and `Subscription::query()->sole()` → `assertSame(SubscriptionStatus::Active, ...)`, `assertSame('pro', $subscription->plan->slug)`, `assertSame('pro', (new QuotaService)->resolvePlanFor($user)->slug)`.

**4. Factories** — UserFactory is stock (name/email/password, no plan_id/paid_at; User has `trial_ends_at` datetime cast + `$fillable` including `trial_ends_at`). SubscriptionFactory has `->active()`, `->canceled()`; **no `->withPlan()`/`->trial()`** on User. PlanFactory defaults `search_quota_daily: 100`, `is_active: true`. PaymentFactory has `paid()`/`failed()`.

**5. Time travel** — no `Carbon::setTestNow`; uses `now()->addDays(14)` + `assertEqualsWithDelta(..., 5*60)`; `TokenExpiryTest` uses `$this->travel(31)->days()`; TrialLifecycleTest seeds `trial_ends_at => now()->subDay()` for expiry.

**6. DB** — sqlite `:memory:` (`DB_DATABASE=:memory:` in phpunit.xml), `RefreshDatabase` re-migrates each test; env pins `LAWSEARCH_TRIAL_ENABLED/DAYS=14/PLAN_SLUG=pro`. Base TestCase is empty.

---

**Pattern to mirror (~150 tokens):**
```php
final class XTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config()->set('lawsearch.payments.driver', 'mock');
    }

    public function test_flow(): void
    {
        $this->seed(PlanSeeder::class);
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from(route('prices:index'))
            ->post(route('checkout', ['plan' => 'pro']))
            ->assertRedirect(route('payment.verify', ['Authority' => Payment::query()->sole()->authority]));

        $payment = Payment::query()->sole();
        $this->actingAs($user)
            ->get(route('payment.verify', ['Authority' => $payment->authority, 'Status' => 'OK']))
            ->assertRedirect(route('payment.result', ['status' => 'success']));

        $this->assertSame(PaymentStatus::Paid, $payment->refresh()->status);
        $subscription = Subscription::query()->sole();
        $this->assertSame(SubscriptionStatus::Active, $subscription->status);
        $this->assertSame('pro', (new QuotaService)->resolvePlanFor($user)->slug);
    }
}
```
**Canonical template: `tests/Feature/BillingFrontendTest.php`** (full frontend+verify; PaymentFlowTest for gateway-specific edge cases).
