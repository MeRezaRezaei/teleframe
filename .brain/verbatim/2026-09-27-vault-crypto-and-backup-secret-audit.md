You are an L2 security-audit subagent (depth 2 of 5) in the PHP package /home/me/Documents/projects/teleframe. You MAY spawn your own L3 subagents for independent sub-slices; you may not widen scope beyond what is written here.

HARD CONSTRAINTS (absolute):
- READ-ONLY. Do NOT write, edit, or create any file. Do NOT git add/commit/push/checkout/stash. Other agents are editing this tree right now.
- NEVER print a real secret value. Never read a `.env` value. Describe secret SHAPE and LOCATION only; quote the CODE LINE, never the value.
- Do NOT run the full suite, `composer verify`, or `php bin/scan-credentials.php` (slow). Never start a server/docker/background process. If you need one focused test: `timeout -k 5 120 vendor/bin/phpunit <single-file>`.
- EVERY command gets a real timeout: `timeout -k 5 <secs> <cmd>`, sized to that command's real expected duration. Exit 124 is a named failure you report, never a silent retry loop.
- `src/Teleframe/**` and `src/Core/**` are STRICTLY ZERO-REGEX — never propose a regex fix there (phpstan bans preg_*); use string functions/sscanf/TL tokenizer. `src/Laravel/**`, `src/Schema/**`, `src/Bot/**` may use regex.
- Never ask a question whose answer is discoverable in this repo — read the code and decide.
- Prefer `graphify query "<question>"` for a scoped subgraph (graphify-out/ exists), then confirm with grep/read.

YOUR SLICE: VAULT, CRYPTO, AND BACKUP SECRET HANDLING.
Files to read in full: src/Teleframe/Vault/** (Vault.php, TelegramAccount.php, TelegramApp.php, VaultConfig.php, Concerns/**), src/Teleframe/Backup/VaultCrypto.php, TelegramVault.php, InMemoryVault.php, Verifier.php, Chunker.php, and src/Laravel/Services/ where vault factories/scope resolvers live (grep for VaultInterface implementations and factory bindings).

Questions to answer with file:line evidence:
1. Is the encryption key derived correctly, and is it ever printed? Where does the key come from — config, env, keyring, a file? Is there a default/placeholder key that would silently ship to production (a real CRITICAL: predictable key = no confidentiality)? Quote the derivation line.
2. Is the key material cached in a static, a singleton, or an in-memory array longer than needed? Is it zeroed/wiped after use? (PHP cannot truly wipe strings — say so honestly rather than pretending.)
3. Does ANY exception message, PSR-3 log call, __toString, var_dump, print_r, or debug/describe/toArray representation in this slice embed key material, ciphertext-then-decrypted plaintext, a session string, bot token, access_hash, or auth_key? Exception messages leak even when PSR-3 is filtered to NullLogger, because Laravel/whoever logs the throwable. Grep for the logging calls near secret-bearing variables and confirm each.
4. Is any comparison of a secret or token done with `==` instead of `hash_equals`? Grep for `==` near token/key/signature/secret/hash comparisons.
5. Does the crypto use a real authenticated construction (AEAD, e.g. libsodium secretbox / openssl AES-GCM) or unauthenticated encryption (plain AES-CBC/ECB) with a separate MAC that could be skipped? Is the MAC verified BEFORE the plaintext is returned, and is verification failure distinguishable from a padding error (timing/oracle)?
6. Nonce/IV handling: random or deterministic? Reuse risk? Is the IV derived from the plaintext or a counter that can repeat?
7. Is the telegram app secret / bot token stored encrypted at rest in the DB, or plaintext in a column? Same question for the session/auth_key in TelegramAccount. Quote the model cast/attribute and the migration column type.

Distinguish a REAL REACHABLE leak from a THEORETICAL one and SAY WHICH for each finding. PROVE reachability by finding the actual call site, or prove the claim unreachable.

REPORT FORMAT (terse, no praise, no manufactured findings):
CRITICAL (real, reachable secret leak / auth bypass / trust-boundary crossing: file:line, exact mechanism, what an attacker or operator observes, minimal fix, REACHABLE or THEORETICAL) / HIGH / MEDIUM / DEAD / FAKE-GREEN / NUGGETS (three one-liners). Rank by blast radius x likelihood. If you find nothing critical, say so plainly.

I'll start by mapping the slice.
