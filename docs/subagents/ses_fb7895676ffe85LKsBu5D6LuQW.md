# Subagent report `ses_fb7895676ffe85LKsBu5D6LuQW`

- agent: `general`
- model: `{"id":"zai/glm-5.3","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_fbb5c792effe20mIAA0Be0SP8b`
- title: Audit: Laravel adoption (@general subagent)
- started: 2026-08-28T13:02:11Z
- messages: 9
- tokens in/out/reasoning: 11687/3472/0

---

## A) Missed adoptions (illuminate/* already required)

1. `src/Services/UpdatePollerService.php:90,139-144` | Catch-all `sleep(2)` on polling errors ignores `FloodWaitException::$seconds` / Bot API `retry_after` | honor wait hints (retry() helper w/ `when()`+backoff, or sleep(max(2, $seconds))) | **Medium**
2. `src/Services/BotClient.php:54` | `->retry($this->retries, 100)` fixed 100ms backoff, no 429 Retry-After awareness | `->retry(..., retryAfter:)` callback | **Low**
3. `src/Console/LoginCommand.php:83` | hand-rolled phone check (`strspn`/`strlen` chain) in Prompts validate | trivial; regex or `Str::` is no clearer — optional | **Nit**

Already-adopted (verified, no action): Http retry (`BotClient`), Prompts (`LoginCommand`), Dotenv (`EnvFile::read`; writer is documented-deliberate), Event facade w/ graceful fallback (`TelegramUpdateReceived`), Collection not needed (`SchemaDiffer`'s `array_diff_key` is idiomatic; `MethodRegistry` statically memoized so Cache adds nothing).

## B) Contract violations (Laravel types in public API)

None found.

- All `Services/*` public methods return `: array` or package-owned types (`UserAccountScope`, `BotClient`, `SessionData`, `UpdateSinkInterface`) — `TeleprotoClient::dispatch(): array` is clean.
- `Schema/MethodRegistry::get()` returns own `TelegramMethod`; `SchemaDiffer::diff(): array{...}` — clean.
- `Media/StorageMedia.php:__construct(?Filesystem)` — Laravel contract on *input* side ("Laravel in"), returns Generator of arrays — allowed.
- `Http/Controllers/TelegramWebhookController` returns `JsonResponse` — host-Laravel-facing controller, i.e., the Laravel side of the boundary by design — spec-conformant.
- `Facades/Teleproto` resolves to own `TeleprotoClient` — clean.

## Verdict

**Boundary intact.** "Laravel in, arrays out" holds across Services, Schema, Methods, Media, and Events. Only real gap is FloodWait/backoff awareness in the poller (A1) — an adoption-quality issue, not a contract break.
