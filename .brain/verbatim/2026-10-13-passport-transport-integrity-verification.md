Implementing the CORRECT Passport integrity check in /home/me/Documents/projects/teleframe on branch main.

⚠️ SHARED TREE, ~20 agents. YOU OWN:
  src/Teleframe/Passport/**  (all of it)
  tests/Passport/**  (all of it)
DO NOT touch any other directory. NOT UpdateIngestor.php, NOT RoutingEventGateway.php, NOT src/Teleframe/Ingest/** — other lanes own those RIGHT NOW.
DO NOT run `git add`/`git commit`/`git stash`/`git checkout`/`git restore`.
Bound EVERY command `timeout -k 5 <secs> <cmd>` (10-180s); exit 124 is a named failure.
⚠️ AN UPSTREAM FAILURE MAY KILL YOU MID-RUN. That is not a reason to stop or do less — the work is resumed on this same task id. Write files as you go rather than batching to the end.

=== A PRIOR INVESTIGATION JUST FALSIFIED THE PREMISE OF A PREVIOUS "Critical" ===
An earlier lane recorded this repo as having an unfixable Critical: "Passport never verifies the per-element `hash`." That was parked as blocked with the note that the byte layout could not be derived.

**That blocker was wrong.** `/tmp/passport-hash-finding.md` (written by the investigation lane) establishes, from Telegram's own sources:
- `telegram-bot-api/Client.cpp:3680` — the ONLY line in the server producing this field — is `object("hash", td::base64_encode(element_->hash_));`. A base64 **passthrough**.
- Its sole consumer is `get_passport_element_hash()` at `Client.cpp:11754-11759`, whose entire "understanding" of the hash is *it's base64, decode it, echo it back so Telegram can identify the element for `PassportElementErrorUnspecified`*.
- Origin: tdlib `td/telegram/SecureValue.cpp:584-593` copies `value.hash` verbatim — it is the MTProto "Data hash" delivered by Telegram's datacenter.
- `data_check_key` returns ZERO hits across all of GitHub. The ~750 `data_check` hits are a DIFFERENT feature (Mini-App initData / Login Widget). **Do not let that leak in.**
- Four sources agree: the hash is CARRIED, never DERIVED. Nobody computes it, so nobody verifies it.

So `botapi-spec.json:28941` ("Base64-encoded element hash for using in PassportElementErrorUnspecified") is CORRECT, not deficient. There is no missing input. **Do not attempt to verify `EncryptedPassportElement.hash`.**

=== WHAT IS ACTUALLY COMPUTABLE — THE REAL FIX ===
From `core.telegram.org/passport` (note: `bots/passport` 404s; the live page is `/passport`):
> "make sure that the credentials hash is equal to SHA256(credentials_data)"
> "all hashes represent as raw binary data, not hexits"

THREE checks, all bot-computable and byte-exact:
1. `EncryptedCredentials.credentials_hash` == `SHA256(decrypted credentials_data)` — **raw binary**, compare with `hash_equals`, NOT `hash_equals`.
2. Per-element `DataCredentials.data_hash` == `SHA256(decrypted data)`, raw binary.
3. Per-element `FileCredentials.file_hash` == `SHA256(decrypted file bytes)`, raw binary.

THE TRAP YOU MUST AVOID: the vault in this repo probably base64-encodes. If `hash_equals` receives the base64 STRING instead of the raw bytes it fails **every time** — a check that is always false is not a check. Establish from the code whether what you compare is decoded bytes or the string, and prove which, with a probe.

=== YOUR TASK ===
1. Read `src/Teleframe/Passport/` first: the vault, the element decoder, and `PassportAnonymousLoginService::chain()` (which already gates on `bot_id != 0` from commit `91d0b45e`).
2. Add a `PassportCredentialsVerifier` (name it per the module's conventions) that performs all three checks against **raw binary** digests, using constant-time comparison where a digest is compared.
3. Wire it into the login path so a failing check REFUSES the login. Where exactly is your call — inspect and justify.
4. 🚨 Do NOT weaken or delete any existing assertion in `tests/Passport/`. The suite is 367 tests / 1605 assertions and is GREEN today. If an assertion conflicts with your change, read it, state its intent, and preserve the intent.
5. ZERO regex — `preg_*()` banned in `src/Teleframe/**`.

=== STATE THE LIMIT PLAINLY, DO NOT OVERCLAIM ===
This is a TRANSPORT-INTEGRITY check. It authenticates the blob, NOT the identity claim. Only Telegram can do that, via the `updateBotPassportData` sender edge and the one-time-nonce binding the module already has. Say exactly this in the code comment and in your report. Do NOT describe this as "the Critical is fixed" — it is the check the docs specify, and its absence was a real gap, but it is not identity authentication.

=== VERIFY (required) ===
1. `php -l` every file; `grep -c "preg_"` on each src file must be 0.
2. `timeout -k 5 150 php vendor/bin/phpstan analyse src/Teleframe/Passport --level=5 --no-progress` — clean.
3. `timeout -k 5 200 php vendor/bin/phpunit tests/Passport --no-coverage` — green, with counts.
4. A /tmp probe (NOT in the repo) proving: a CORRECT credentials blob passes; a TAMPERED one is REFUSED; and a **negative control** where the same blob hashed with `hex` instead of raw binary is REFUSED (this proves the raw-binary trap is real and you avoided it).
5. Do NOT claim a blanket green `tests/` — it is far too large on this contended tree. Name exactly what you ran.

=== REPORT ===
- Where you wired the verifier and why that point.
- The raw-binary vs base64 question: what the vault yields, proven by probe.
- Every hunk, before/after.
- Verbatim probe output for all three cases.
- Which pre-existing assertions you touched and why (ideally none).
- The residual you are NOT claiming to fix, in your own words.
Do NOT commit. I will review and commit.

I'll start by reading the Passport module and the investigation finding.

Now I have the full picture. Writing the verifier.

Now the test suite for the verifier.

This delegated task was interrupted before completion and is now being resumed. Re-read the original task from the earlier messages in this session, assess what has already been done (partial work may exist on disk), continue from where it stopped, and finish the ORIGINAL task. Do not take on any new work beyond that original scope.
Context on why the run was interrupted / resumed: upstream provider error canceled the run; assess your work against the newly landed commit 9c628c95 (which touched passport documents) and complete the credentials verification.
