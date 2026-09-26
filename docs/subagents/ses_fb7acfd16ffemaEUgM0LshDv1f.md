# Subagent report `ses_fb7acfd16ffemaEUgM0LshDv1f`

- agent: `general`
- model: `{"id":"zai/glm-5.3","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_fbb5c792effe20mIAA0Be0SP8b`
- title: Review P2-G3 (2 tasks) (@general subagent)
- started: 2026-08-28T12:23:14Z
- messages: 14
- tokens in/out/reasoning: 30712/8134/0

---

### Task 4: Spec ✅

**Evidence**
- Brief test embedded verbatim (`tests/Schema/GeneratedBuildersTest.php`, 3 tests, incl. `'@ch'` + snake_case `random_id` assertions) — controller-verified green.
- G1 binding honored: `flag_word === null` ⇒ required. Verified against artifact + generated code: `messages.sendMessage` → `['peer','message','random_id']` (Messages.php:227); flag params (`silent`, `reply_to`, …) optional; `auth.importBotAuthorization`'s literal `flags:int` (flag_word `null` in artifact) correctly required (Auth.php:298).
- snake_case wire keys via camel setters (`randomId(int $random_id)` stores `'random_id'`, Messages.php:144-147); `toRequest()` = `array_merge(['_' => <method>], $p)`.
- **Deviation 1 verified real**: seed contains `messages.search` + `contacts.search` (both would flatten to `SearchBuilder` in one shared namespace — fatal redeclaration) and bot `sendMessage` vs `messages.sendMessage` (both → `SendMessageBuilder`). Group-qualified names are the only sound fix; generator also carries a duplicate-FQCN tripwire (generate-method-builders.php:305-317).
- Deviations 2–4 as reported: `int|string` only for `chat_id`/`chat_username`/`sender_chat_id` (Bots.php:105 etc.); zero-required builders check-free (Bots.php:80-82 `getMe`, Account.php:35-37 `getPassword`); facade has all 7 accessors + `__callStatic` that resolves existing groups via `class_exists` and throws `BadMethodCallException` with the config + regen pointer (Methods.php:631-641).
- Config file matches the brief seed byte-for-byte; generator is regex-free, validates before wiping output, exits 1 with itemized errors.

**Issues (T4)**
- M — bin/generate-method-builders.php:41,161: `HEADER_DATE` is a hardcoded constant; regenerating in 2027 silently re-stamps stale dates into docblocks. Deliberate idempotence trade-off; acceptable, but a comment noting the pin date choice would help.
- Nit — generate-method-builders.php:327-331 wipes every `.php` in `Generated/` after validation; fine for a `@generated` dir, just don't hand-place files there (report says as much).

### Task 6: Spec ✅

**Evidence**
- 30 skill files (20 mtproto + 10 bot-http), `<!-- @generated -->` line 1; verified `messages.sendMessage.md`, `getMe.md`, `sendMessage.md`, `messages.forwardMessages.md`.
- Each file carries: H1, docs URL, params table with `*` required markers matching the G1 rule (`| message | string | * |` / `| silent | true |  |`), Returns, byte-sorted Errors with rendered catalog descriptions (`PEER_ID_INVALID — The provided peer id is invalid.`), and the Usage block chaining ≤3 required setters → `toRequest()` → `TeleprotoClient::dispatch($request)`. Zero-required `getMe` renders a clean no-setter usage. Brief test verbatim (plus one additive assertion).
- **`%d` handling verified**: `SLOWMODE_WAIT_%d` → probed with `30`, description rendered (skill file line 109); `ALLOW_PAYMENT_REQUIRED_%d` → guarded message-only (lines 44, forwardMessages:43).
- **RpcErrorCatalog bug confirmed real**: RpcErrorCatalog.php:2363 does `sprintf($descTemplate, $value)` with one value; catalog line 45's description for `ALLOW_PAYMENT_REQUIRED_%d` contains **two** `%d` → `ArgumentCountError` on PHP 8. Reachable in production: `RpcExceptionResolver::resolve()` → `RpcErrorCatalog::lookup()` (RpcExceptionResolver.php:99), and this error family is listed for curated methods (`messages.sendMessage`, `messages.forwardMessages`).
- **Deviation 1 (PINNED_SEED)**: config now exists and the generator prefers it (generate-skill-files.php:392-401); regeneration byte-identical per report. Immediate drift risk: none — config is committed alongside. Residual risk below.

**Issues (T6)**
- M — src/Exceptions/Rpc/RpcErrorCatalog.php:2363: pre-existing `ArgumentCountError` on multi-`%d` templates, guarded only in bin/generate-skill-files.php:516-520, still live via `RpcExceptionResolver::resolve()` on real wire traffic (`ALLOW_PAYMENT_REQUIRED_<n>` → paid-messages flow). Latent before this plan; now documented in the report. Severity: Minor here (narrow trigger, out of brief scope, single template affected) but **needs a follow-up task** — `str_replace`-loop or `sprintf($t, ...array_fill(0, substr_count($t,'%d'), $value))`.
- M — bin/generate-skill-files.php:398-401: fallback to `PINNED_SEED` is a silent success (stderr note, exit 0) while the builders generator hard-fails on missing config (generate-method-builders.php:48-52). If config is ever removed/renamed post-plan, skill files regenerate from a frozen in-bin copy that will drift from the builders with no failing gate. Once the config is committed by the integrator, absence should be fatal (keep the seed only as a documented bootstrap artifact, or drop it).
- Nit — skill type column shows artifact truth (`chat_id | int`) while the builder accepts `int|string`; the description cell carries the "@username" clarification, so acceptable.

### Group assessment: **Approved**

Both briefs met, sanctioned deviations all verified sound, gates green per controller. Conditions carried forward (non-blocking): queue the `RpcErrorCatalog::lookup()` multi-`%d` fix, and tighten the skill generator's missing-config failure mode after integration.
