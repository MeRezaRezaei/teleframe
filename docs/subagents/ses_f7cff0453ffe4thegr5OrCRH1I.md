# Subagent report `ses_f7cff0453ffe4thegr5OrCRH1I`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f948ee367ffey08taryQQ1z2r9`
- title: Phase 5c keyboard objects (@general subagent)
- started: 2026-09-08T21:51:14Z
- messages: 49
- tokens in/out/reasoning: 255052/66095/0

---

## Phase 5c report

**Files**
- `src/Teleframe/Handler/Keyboard/CallbackData.php`, `Menu.php`, `KeyboardRegistry.php`, `MenuRouter.php`
- `tests/Handler/Keyboard/{CallbackDataTest,MenuTest,KeyboardRegistryTest,MenuRouterTest,InjectionTest}.php`
- `docs/keyboards.md`, `docs/superpowers/specs/2026-09-08-keyboard-objects-design.md`, `docs/superpowers/plans/2026-09-08-phase5c-keyboard-objects.md` (ticked)
- No forbidden files touched (5a/5b worker changes shown in `git status` predate this work).

**Rulings + interpretations**
- **Q15:** token `v1:<keyId>:<keyIdx>:<arg>:<sig>`, sig = `hash_hmac('sha256', "keyId:keyIdx:arg\0msgBind\0chatBind", secret, true)` truncated to 10 raw bytes, base64url, compared with `hash_equals`. Colon-split (zero-regex); 64B budget and `:`/NUL guards enforced at encode. `decode` returns null on any mismatch (format, shape, tamper, rebound msg/chat, wrong secret), `route` = key reference `keyId:keyIdx`.
- **Q16:** `Menu::id()` = `sha1` content hash (deploy-stable); `version()` byte (1–255); `keyId()` = `id()[0..7] . dechex(version)`. Re-registering a newer version of the same menu `id()` unseats the old keyId → old tokens stop resolving.
- **Expiry vs MAC:** a signed token cannot self-expire (no timestamp in Q15), so liveness is a registry decision — `MenuRouter` answers `Menu expired` (an injectable `\Closure` wrapping `BotClient::answerCallbackQuery`; `callable` isn't a valid PHP 8.3 property type) when codec mismatch, key version rotated, or key out of range.
- **Pre-send binding:** a token rendered before a message exists binds only the chat (msgId wildcard — the narrowest scoped id the sender knows); the router confirms message-bound strictly, else chat-bound. Message-bound tokens can't be demoted.
- **Routing:** synthetic uprate constructor = `route` + optional `' arg'`, dispatched through the shared `UpdateDispatcher`/`HandlerRegistry` → sscanf `%s` arg receipt identical to `/start %s`. Entry: `on('callback_query', fn (Update $u, MenuRouter $r) => $r->dispatch($u))`.

**Injection vectors (tests/Handler/Keyboard/InjectionTest.php)**
- `test_forged_signature_is_rejected` (codec null + 403-equivalent `Menu expired` answer)
- `test_old_menu_rotated_version_is_rejected_as_expired`
- `test_replayed_token_with_rebound_message_or_chat_is_rejected`
- `test_legit_token_routes_to_the_right_handler`
- `test_a_different_button_of_the_same_menu_routes_separately`

**Proof**
- `composer dump-autoload` → clean
- `vendor/bin/phpunit tests/Handler/Keyboard --no-coverage` → `OK (42 tests, 99 assertions)`
- `vendor/bin/phpstan analyse -c phpstan.neon.dist --no-progress` → `[OK] No errors` (no `preg_*`)
- `composer verify` → `Tests: 711, Assertions: 13495, Skipped: 5 (Pg)` + `[OK] No errors`; `bin/standalone-smoke.php` exit 0

Not committed (coordinator commits). One note: master-roadmap 5c ticks are intentionally left to the coordinator — it's on this worker's do-not-touch list.
