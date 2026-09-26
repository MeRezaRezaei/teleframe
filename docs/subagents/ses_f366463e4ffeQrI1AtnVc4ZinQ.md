# Subagent report `ses_f366463e4ffeQrI1AtnVc4ZinQ`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f36688cdaffelWda67OCPXjB70`
- title: Area B static defects audit (@general subagent)
- started: 2026-09-22T14:53:33Z
- messages: 13
- tokens in/out/reasoning: 55983/17671/883

---

Findings written to `docs/project_brain/reviews/raw-2026-09-22-sr-test/B-static.md`.

**Counts: P0=0, P1=12, P2=20, P3=14** (46 findings)

- **php -l: 294/294 pass, 0 fail.**
- P1: 28 live `die()`/`exit()` in routed controllers (UserLoginController ×13, walletController ×6, mahdiController ×3, MadeLine ×3, HomeController ×1) — kill PHPUnit, production request aborts. `CourseService.php:152` bare `exit()`.
- P1: 44 truly empty `catch{}` blocks — payment drivers `BnplGateway.php:266`, `SnappPayDriver.php:166`, `TorobPayDriver.php:126`, LLM clients `ClaudeSubscription.php:330`, `ZaiClient.php:212`, `HomeController.php:131`.
- P1: write routes unvalidated — `ListingController.php:37 sellpost`, `OrderController.php:33 paybuy`, `UCController.php:209 ucbuy` (`$reg->all()` straight to gateway); only 3/59 controllers use any validation.
- P2: orphan code — `old_Jobs/SendSmsJob.php`, 6 `Admin/*Controller`s unrouted, `SiteSettingsComposer`, `TranslationService`, `amarMiddleware`, Auth stub controllers.
- P2: unbounded `->get()` — `SitemapService.php:142`, `SmsBulkController:275/295/311`, `walletController:25`, `BotLotteryService:38`, `PromoService:28/43/107` (N+1 loop).
- P2: magic — `CourseController.php:48` hardcoded `/opt/courses/...`; P3 gateway URLs/sleep literals.
- Shell exec / eval: none (AdGuard `'system'` is a string).
