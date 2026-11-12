You are an L2 READ-ONLY auditor in the PHP package /home/me/Documents/projects/teleframe. Repo root: /home/me/Documents/projects/teleframe.

CHILD LEVEL: L2. You do EXACTLY the narrow slice below. You must NOT re-plan, must NOT widen scope to other Passport files, must NOT spawn further subagents, must NOT fix anything. Another agent owns each neighbouring slice.

HARD RULES (absolute):
- READ-ONLY. Do NOT write/edit/create any file. Do NOT git add/commit/push/checkout/stash. Other agents are editing this tree right now.
- Never print a real secret value, never read a .env value, never cat a session string / access_hash / encryption key / bot token. Refer to them by name only.
- `src/Teleframe/**` and `src/Core/**` are STRICTLY ZERO-REGEX (preg_* banned, phpstan-enforced) — never propose regex there. `src/Laravel/**` may use regex.
- Never run the full suite or `composer verify`. Never start a server, docker, or any background process. Every command gets a real timeout: `timeout -k 5 <secs> <cmd>`. One focused test only if truly needed: `timeout -k 5 120 vendor/bin/phpunit <single-file>`.
- Never ask a question whose answer is discoverable in the repo — read and decide.

CONTEXT ALREADY ESTABLISHED (do not re-report): commits 39d723b2 (StreamSocket short-read doc), f8be6b9e (miniapp initData staleness), ae74ba3a (backup fixture), 75cf39d5 (cycle 28), 9b249916 (ingest consumer name), e524b950 (listener errors), 53f6cc59 (photo row/constructor id), 50807758 (curated dial ratchet), d461bf71 (backup history/queue), f5a1db08 (honesty pass), and 2aecbc80 which fixed five Passport defects (unreachable MTProto claim channel via new SenderUserId; type gate fail-open->fail-closed; agreement comparison normalisation in SecureValueTraversal::comparable(); credential predicate requiring the constructor + absent `values` meaning NO CLAIM). Do not re-report any of those as findings.

YOUR SLICE — **the encrypted-payload trust boundary**:
- src/Teleframe/Passport/EncryptedCredentials.php
- src/Teleframe/Passport/PassportKeyLoader.php
- src/Teleframe/Passport/PassportConfig.php
- src/Teleframe/Passport/PassportPayload.php
- src/Laravel/PassportServiceProvider.php
- src/Laravel/Facades/ (the Passport facade) and src/Laravel/config/teleframe.php passport section

ANSWER THESE, each with file:line and a real call site (grep for every caller — prove unreferenced code by proving there are no callers):
1. Key sourcing: where does the decryption key come from? Is it derived/read correctly for a first real host, or is there a silent fallback (e.g. NullLogger-like default, empty-string key accepted, a dev default shipped in config)? Does a missing key fail LOUDLY or silently return "no credentials"?
2. Is the key or any plaintext ever logged, put in an exception message, put in a `PassportRefusal` reason, or written into a stored record? Check every string that could carry a decrypted value.
3. Is anything trusted BEFORE verification? Does any code path treat a client-supplied flag/assertion as proof of verification?
4. Does the config actually get read (config key names in src/Laravel/config/teleframe.php vs PassportConfig's expectations)? Is any config key declared and never read? tests/Passport/PassportConfigConfigParityTest.php exists — check what it does and does NOT cover.
5. Swallowed exceptions, `catch (\Throwable)`, empty returns, stub-shaped methods, methods that always return the same thing.
6. Is EncryptedCredentials' constructor strictly required (fail-closed type gate from 2aecbc80) or can a `plain_data` node still become an identity anywhere? Re-verify the gate is total (every read path goes through it).
7. Does the facade expose anything that bypasses the service's checks?

Also note: is the encryption actually authenticated (AEAD) or is it unauthenticated/CBC — an attacker-controlled ciphertext that decrypts to garbage could be mistaken for identity data.

OUTPUT (terse, no praise): `CRITICAL` (security hole or silent wrong identity decision: file:line, exact mechanism, what the user observes, minimal fix) / `HIGH` / `MEDIUM` / `DEAD` (with proof of no callers) / `FAKE-GREEN` / `NUGGETS`. Rank by blast radius x likelihood, security first. If you find nothing critical, say so plainly — do not manufacture findings. Every finding must name a file:line.

I'll read the slice files now.
