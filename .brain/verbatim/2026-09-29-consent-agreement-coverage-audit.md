You are a READ-ONLY forensic audit subagent. Repo: /home/me/Documents/projects/teleframe

## CHILD LEVEL: L2 (narrow operations)
You OW: producing one analysis — the consent/authorization agreement and its total coverage of the changes that advance verification state. You must NOT re-plan, must NOT widen into other tracks (status writers, claim transport/replay, field errors/pending-login — those are three sibling agents), must NOT propose or write fixes, must NOT edit any file.

## TRACK: consent agreement totality
Reference commit: 2aecbc80 (the consent agreement introduction). Baseline for "changes that advance verification state" is that commit.

Method:
1. Run `timeout -k 5 60 graphify query "passport consent agreement authorization versions fields" 2>&1 | head -80` from the repo root BEFORE any focused grep/read.
2. Inspect `git show 2aecbc80 --stat` and the actual diff for the agreement model:
   `timeout -k 5 30 git show 2aecbc80 -- src | head -300`
3. Then establish the full set of writes that advance a user's verification/authorization state (consent signature, agreement version acceptance, status transition to verified, KYC document submission acceptance, expiry/revocation), and check: is the consent agreement required and TOTAL for ALL of them, or are there state-advancing paths that skip it?
   Candidate commands:
   `timeout -k 5 30 rg -n --no-heading "agreement|consent|version|accept" src/Teleframe/Passport | head -150`
   `timeout -k 5 30 rg -n --no-heading "AuthorizationImporter|AuthorizationExporter|AuthorizationFormService|PassportConfig" src tests | head -100`
4. Check `src/Teleframe/Passport/AuthorizationFormService.php`, `AuthorizationImporter.php`, `AuthorizationExporter.php`, `PassportConfig.php` for: version pinning, per-field consent granularity, whether an older accepted version still authorizes newer required fields, and whether re-consent is forced when the required version advances.
5. For every state-advancing path, state whether consent is TOTAL (all required fields covered) or has a GAP, with file:line.
6. If a suspected gap is actually covered, report `NOT A BUG` with the file:line that covers it.
7. Report anything provably unreferenced by callers as dead (with the grep that shows zero hits).

## HARD CONSTRAINTS (violating any = failed work)
- READ-ONLY. No edits, no writes, no fixes, no `git add`/commit/push/checkout/stash/reset. `git show`/`git log`/`git diff` are read-only and allowed. No new files.
- EVERY command must be wrapped in a real timeout: `timeout -k 5 <secs> <cmd>` with <secs> sized to the real expected duration. Exit 124 is a named failure you report, not retried silently.
- `src/Teleframe/**` and `src/Core/**` are STRICTLY ZERO-REGEX. `preg_*` is banned there. NEVER propose a regex-based fix there.
- NEVER read or print secrets. Do not open `.env`, do not print `access_hash`, session strings, encryption keys, or bot tokens. If a line is credential-shaped, name it and give length only, never the value.
- No `composer verify`, no full test suite. At most ONE focused single-file test if truly decisive: `timeout -k 5 120 vendor/bin/phpunit <single-file>`.
- Do not use the native `task`/subagent tool; you are the delegate.

## RETURN FORMAT (return exactly this, no preamble, no praise)
STATE-ADVANCING PATHS
- <file>:<line> — what state it advances — consent required? yes/no/partial — proof

CONSENT GAPS
- <file>:<line> — the specific uncovered field/version/state, one line

CLEARED (NOT A BUG)
- <file>:<line> — why consent is total there

VERSION HANDLING
- where required agreement version is pinned/enforced, file:line; and whether an old accepted version still authorizes new required fields

PROVEN UNREFERENCED (dead)
- <file>:<line> — grep result showing zero callers

UNPROVEN / GAPS
- what you could not establish and the exact command that failed or was truncated

SEVERITY
- CRITICAL / HIGH / MEDIUM / DEAD for this track only, one line each, with file:line

---
⛔ OPERATING DOCTRINE (absolute, overrides any README/skill/habit):
LAW 1 — parallel-shaped work runs as parallel subagents; you are one narrow slice, do not expand it.
LAW 2 — long work belongs in CI via glab, never a blocking terminal; here the work is short, so bounded local commands only.
LAW 3 — every command carries a real timeout sized to its real expected duration. Exit 124 is a NAMED failure you report.
LAW 4 — silence is a command: start, do not ask for permission.
LAW 5 — never ask what you can find and print; find it in code/docs yourself. Do not surface routine questions; only a genuine high-level fork, with a decision and a recommendation.
LAW 6 — an empty result is a finding, not a stop; report the negative result as `NOT A BUG`/`UNPROVEN` with evidence rather than idling.
LAW 7 — you are L2: do exactly the narrow thing asked, do not re-plan, do not widen scope, do not spawn further work.
LAW 8 — spawn only through codeg's delegate_to_agent, never a native task tool.
IF AN AGENT IS RUNNING YOU MUST NOT END YOUR TURN — collect via get_delegation_status with wait_ms.

I'll start with the required graphify query.

Findings below.

STATE-ADVANCING PATHS
- `src/Teleframe/Passport/PassportLoginService.php:294` — writes the Eloquent identity binding (`fields_verified` provenance + `Auth::` ride at :301/:308) for a Bot-API/MTProto webhook credential — consent required? **no** — chain (a)–(l) has no `AuthorizationFormService`, no `privacy_policy_url` check, no terms check; the only gates are `enabled()` (:170), allow-list (:203), nonce (:208), `require_verified` (:223), session match (:247), 2FA (:263), sender id (:287). Proof: full file read; zero reference to any consent symbol.
- `src/Teleframe/Passport/PassportAnonymousLoginService.php:369` — same bind + provenance + auth ride, on a verified email/phone claim — consent required? **no** — chain (d)–(k) at :305-:388 contains no consent symbol either.
- `src/Teleframe/Passport/PassportWireLogin.php:114` — binds `auth.importAuthorization`'s telegram user id and rides the auth hook — consent required? **partial (broken)** — Telegram's own demand flag is *available* on the imported object and is *never consulted*; see GAPS.
- `src/Laravel/Http/Controllers/Dashboard/PassportController.php:172-209` — issues the nonce and hands the host the exact `requestPassport` argument list (this is where the user is sent to consent) — consent required? **partial** — the response carries `scope`, `bot_id`, `nonce`, `public_key`, `telegram_url`, `bot_command` but **no privacy-policy/consent text**; `rg -i "privacy|consent|terms|agreement"` over `config/passport.php`, `resources/views/passport.blade.php`, `PassportController.php` returns one hit only, and it is the unrelated `rental_agreement` document type (`src/Laravel/config/passport.php:123`).
- `src/Laravel/Http/Controllers/Dashboard/PassportController.php:222-249` (`callback`) — the endpoint that turns credentials into the login at `PassportLoginService` — consent required? **no** — the JSON body carries `data`/`hash`/`secret`/`from_id` and nothing about which form or policy was consented to.
- `src/Teleframe/Passport/AuthorizationFormService.php:90-131` (`accept`, `account.acceptAuthorization#f3ed4c73`) — this *is* the consent-signature write — consent required? **no (totality gap)** — `$valueHashes` is caller-supplied and never checked against the form's `requiredTypes`; the method can and does dispatch with `[]` (`tests/Passport/AuthorizationImporterTest.php:155`, `tests/Passport/AuthorizationFormServiceTest.php:128`).
- `src/Teleframe/Passport/AuthorizationImporter.php:97-104` — installs another party's exported authorization as this session's — consent required? **no** — only `id > 0`, `bytes !== ''`, no sign-up, and a usable user id are checked.

CONSENT GAPS
- `src/Teleframe/Passport/PassportWireLogin.php:112-114` — Telegram returned `terms_of_service` on the imported authorization and `PassportWireLogin::chain()` binds the user and fires `onLogin` **before** any caller can see it; `LoginResult` (:122-127) carries no terms flag, so `ImportedAuthorization::hasTermsOfService()` (`src/Teleframe/Passport/ImportedAuthorization.php:54`) is dropped on this path entirely — "the host owns consent" (`ImportedAuthorization.php:51-52`) is not expressible.
- `src/Teleframe/Passport/AuthorizationFormService.php:90-103` — `accept()` is not bound to any `request()` result: `$scope` and `$publicKey` are free caller parameters, and the set of consented `value_hashes` is never compared with `PassportAuthorizationForm::$requiredTypes` (`src/Teleframe/Passport/PassportAuthorizationForm.php:38`) — partial consent passes as total consent.
- `src/Teleframe/Passport/PassportAuthorizationForm.php:40,83` — `privacyPolicyUrl` defaults to `''` and nothing requires it non-empty; a form with no consent URL is indistinguishable from one with it.
- `src/Laravel/Http/Controllers/Dashboard/PassportController.php:188-209` — the start endpoint emits the consent request without the consent text, so no package surface ever shows the user what they are agreeing to.

CLEARED (NOT A BUG)
- `src/Teleframe/Passport/PassportWireLogin.php:76-80` / `ImportedAuthorization.php:54` — Telegram's ToS flag *is* parsed and exposed; the "surfaced, never acted on" contract is met **at the value-object level** (`toArray()` carries `terms_of_service`, `ImportedAuthorization.php:73`). The defect is confined to `chain()` not propagating it, reported above, not to the parser.
- `src/Teleframe/Passport/PassportValueValidator.php:38-40,73-78` — the one modelled required plain field (`personal_details.first_name`) *is* enforced; there is no field within the §5 catalogue the validator skips. Total for what it models.
- `src/Teleframe/Passport/PassportConfig.php:293-334` (`requestScope`) — the `{"v":1,"data":[…]}` version wrapper is pinned and spec-correct, and the `email`/`phone`-are-not-scope-types correction is intentional per `:311-312`. This is the only "version" in the module and it is a *wire-format* version, not an agreement version.
- `src/Teleframe/Passport/PassportLoginService.php:247-251` — the nonce↔session binding makes consent *unforgeable-by-replay* for the webhook path; the consent question here is totality (nothing shown / nothing recorded), not replay.
- `src/Teleframe/Passport/PassportAuthorizationForm.php:89-92` / `AuthorizationFormService.php:106-112` — per-field refusals are total on the *read* side: every `secureValueError` is raised, on both `request()` and `accept()`.

VERSION HANDLING
- **There is no agreement-version concept anywhere in the package.** The only versioned artefact is the Bot API `requestPassport` scope wrapper, pinned at `src/Teleframe/Passport/PassportConfig.php:293-334` (the `"v" => 1` docblock at `:294`, `:301`), emitted at `src/Laravel/Http/Controllers/Dashboard/PassportController.php:181`. That is a wire-schema version, not a consent version.
- Telegram's actual agreement-version surface — `help.termsOfServiceUpdate#28ecf961 expires:int terms_of_service:help.TermsOfService` — exists in the vendored schema (`src/Schema/schema/sources/api_full.tl:1160`, `api.tl:1163`) but is **read nowhere**: `rg -n "termsOfServiceUpdate|min_age_confirm" src/Teleframe src/Core src/Laravel` → the only hits are unrelated (`inputReplyToStory`, `RelayServer`, `RpcErrorCatalog` token lists). It is also absent from `src/Core/MTProto/TL/Schema/UserScopeSchema.php` (which carries only `auth.authorizationSignUpRequired#44747e9a … terms_of_service` at `:30`).
- Consequence: **an old accepted version always authorizes new required fields.** There is no stored accepted version, no comparison, no re-consent trigger. `required_types` is read from each fresh form but never compared to a prior acceptance, and `PassportLoginService`/`PassportAnonymousLoginService` accept any payload whose types
