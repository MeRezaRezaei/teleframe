# Subagent report `ses_fb7a2d646ffe3YXJK02UY6cDoo`

- agent: `general`
- model: `{"id":"zai/glm-5.3","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_fbb5c792effe20mIAA0Be0SP8b`
- title: Re-review T7 wrap-up (@general subagent)
- started: 2026-08-28T12:34:20Z
- messages: 8
- tokens in/out/reasoning: 15465/4468/0

---

### Item Verdicts (T7/F2/F3)

**T7 — ADDRESSED.** `dispatch()` at `src/Services/TeleprotoClient.php:44` routes via `MethodRegistry::apiOf()` (mtproto→`user()->call`, else→`bot()->call`), strips `_` before forwarding (`unset` after registry lookup), and unknown names throw `InvalidArgumentException` carrying the method name (`MethodRegistry.php:65`), matching the docblock and test. All three routing behaviors covered by tests (`GeneratedBuildersTest.php:326-373`).

**HttpFactory seam — sound and BC-safe.** `?HttpFactory $http = null` (`TeleprotoClient.php:21-35`) is appended as the last optional, non-promoted param — positional and named callers of the original 7 promoted params are unaffected. It mirrors the pre-existing `BotClient` seam (`BotClient.php:31-33`) and null-delegates to `new HttpFactory()` there, so default behavior is unchanged; it's only reachable via `bot()` (`TeleprotoClient.php:154`). The mtproto path needs no seam (offline stub mode covers it).

**F2 — ADDRESSED.** Multi-slot render fix at `RpcErrorCatalog.php:2366-2367` (`substr_count` + `array_fill` + spread); regression test `ALLOW_PAYMENT_REQUIRED_5` asserts both `charges 5` and `smaller than 5` (`RpcExceptionResolverTest.php:428-438`); generator's `ArgumentCountError` guard removed (`generate-skill-files.php` diff); both skill files regenerated with the real two-slot description (verified in-repo at `messages.forwardMessages.md:43`, `messages.sendMessage.md:44`); `SkillFilesTest` extended with `testMultiPlaceholderTemplateErrorRendersRealDescription`.

**F3 — ADDRESSED.** Missing config → `file_get_contents === false` → `exit(1)` (`generate-skill-files.php:29`); malformed → `exit(1)` (line 35); `PINNED_SEED` deleted entirely; `config/curated-methods.json` exists in-repo, so bootstrap is no longer needed.

### New Breakage in the Fix Diff
None found. Specifics checked:
- **sprintf slot counting:** the catalog's description templates contain only plain `%d` (sole multi-slot entry is `ALLOW_PAYMENT_REQUIRED_%d`, line 45; no `%s`, `%%`, or width specifiers like `%02d` anywhere), so `substr_count` is exact; even an over-count would be harmless (PHP `sprintf` ignores surplus args — only under-count throws, which exact counting precludes).
- **Guard removal:** with the catalog fix, `lookup()` can no longer throw `ArgumentCountError` for any catalog template, so the removed try/catch leaves no gap; other template errors behave as before.
- **Generator fatality:** `file_get_contents` emits a PHP warning before `exit(1)` — cosmetic only, exit code is correct.
- **Registry collision semantics** (bot-http key overwriting mtproto on name clash in `MethodRegistry::load`) pre-date this diff — not new.

### Verdict: **Wrap-up:** All addressed, no new Critical/Important
