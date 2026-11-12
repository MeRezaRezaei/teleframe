READ-ONLY narrow audit, child level L2, in /home/me/Documents/projects/teleframe. SCOPE: ONE file only — `src/Core/MTProto/Crypto/AuthKeyFactory.php`. Be fast: read the file, answer, report. Do not read anything else except `grep -n` over `src/Core/MTProto/`. Do NOT write or edit any file. Do NOT run git write commands. Do NOT spawn subagents. Do NOT run composer verify or the full test suite. Every shell command: `timeout -k 5 20 <cmd>`. Never open a socket or dial anything.

Rules: `src/Core/**` is STRICTLY ZERO-REGEX (`preg_*` banned) — any `preg_` hit is a finding. auth_key/nonce/key material are SECRETS — never print a real value, never propose logging key material. Never hand-edit any `@generated` file.

ANSWER THESE, each with `file:line` + the LITERAL quoted source line:
1. AUTH KEY DERIVATION. MTProto req_DH_inner: temp_auth_key_id = 0; temp_key = SHA1(new_nonce + server_nonce), OR — for the mod-0 case — SHA1(SHA1(new_nonce+server_nonce) + SHA1(key_fingerprint) + 0x01) + 0x01; then aux_hash = SHA1(temp_key + 0x01); then key = SHA1(aux_hash + temp_key + new_nonce + server_nonce) + 0..15 (partial trailing block of the SHA1 stream). Walk the code and state EXACTLY which of these steps are present, which are absent, and quote each. Is the mod-0 key-fingerprint aux-hash branch implemented or silently ignored? Is the partial trailing block (bytes 0..15) appended? Is the byte concatenation order right?
2. AUTH KEY ID. MTProto's auth_key_id = low 64 bits of SHA1(auth_key), read little-endian as a SIGNED 64-bit int. Find the code that builds the key id. Is the byte REVERSAL present? What unpack format character is used (`P`, `q`, `J`, `Q`, or manual shifts)? Quote it. State what the resulting sign is and whether it matches the wire convention.
3. 2f FACTOR. req_pq_multi gives nonce + pq; req_DH_inner gives p,q,public_key_fingerprints. The DH secret is `d = 2 + (n mod 4)` where n is the byte of the matching public_key_fingerprint. Is `2 + (n mod 4)` used, or a fixed multiplier / fixed `rand(1,1000)`? Quote it.
4. RANDOMNESS. Every source of randomness in this file: `random_bytes`, `openssl_random_pseudo_bytes`, `mt_rand`, `rand`, `uniqid`, `random_int`? Quote each call site with its line.
5. COMPARISONS + LEAKS. Any secret/MAC compared with `==`/`===` where `hash_equals` is required? Any exception message or log line that interpolates a key, nonce, salt, p, q, or a SessionData field? Quote.

OUTPUT: terse, no praise. `CRITICAL:` (file:line + quoted line + precise mechanism + the concrete triggering condition + one-sentence minimal fix), `HIGH:`, `NUGGETS:` (max 3 one-liners). If nothing critical, write `CRITICAL: none found`. Do not manufacture findings. Mark anything uncertain as UNSURE with the lines quoted.

I'll read the file.

# Audit — `src/Core/MTProto/Crypto/AuthKeyFactory.php`

## 1. AUTH KEY DERIVATION
**Absent entirely.** The file has no `req_DH_inner` key-derivation path — that is the SERVER side (`src/Core/MTProto/Crypto/ServerDhHandshake.php`, out of scope). This file only *consumes* `server_DH_inner_data`. The derivation at :269 is the plain DH shared secret, not the temp-key/aux-hash recipe:
- :269 `$authKey = self::bigToBytes($gA->modPow($b, $dhPrime));` — correct DH, no temp_auth_key_id / aux_hash / partial trailing block, as expected for a client.
- The mod-0 fingerprint aux-hash branch and the bytes 0..15 partial block are **not applicable here** — not a finding, the client never derives `temp_key`.
- Client-side verify of the *server's* derivation is present and correct: :278 `hash_equals(self::newNonceHash1($newNonce, $authKey), (string) $authObj['new_nonce_hash1'])` with :102-104 aux-hash taken from `substr(sha1($authKey, true), 0, 8)` and hash1 from `substr(..., 4, 16)` — matches spec (low 64 aux, low 128 of new_nonce||0x01||aux).
- `tmpAesKey`/`tmpAesIv` (:313, :324) concatenation order matches the spec transcript.

## 2. AUTH KEY ID
**Not built in this file.** Built in `PacketCodec::computeAuthKeyId`:
- `src/Core/MTProto/Crypto/PacketCodec.php:20` `return substr(hash('sha1', $authKey, true), 12, 8);`
- No `unpack` at all, no format character. Byte order is native: `sha1(auth_key)[12..19]` returned as raw bytes and written straight onto the wire. MTProto's `auth_key_id` is *defined* as the low 64 bits of SHA1 in that exact little-endian wire byte order, so no reversal is needed here — this is correct, and it is the client→server direction. Result is a raw 8-byte string, never cast to a signed PHP int, so there is no sign to get wrong.

## 3. 2-FACTOR `d = 2 + (n mod 4)`
**Absent — not a client-side concern.** The client sends `g_b = g^b mod p` (:246, :251) and has no `server_nonce`-derived multiplier; the factor choice belongs to the server handshake (`ServerDhHandshake.php`), which is out of scope. Nothing here uses a fixed multiplier or `rand(1,1000)`.

## 4. RANDOMNESS
All CSPRNG (`random_bytes`), no weak sources:
- :156 `$nonce = random_bytes(16);`
- :157 `$newNonce = random_bytes(32);`
- :245 `$b = new BigInteger(random_bytes(256), 256);`
- :255 `$clientInner .= $padLen > 0 ? random_bytes($padLen) : '';`
- :368 `$dataWithPadding = $innerData.random_bytes(192 - strlen($innerData));`
- :372 `$tempKey = random_bytes(32);`
No `mt_rand` / `rand` / `uniqid` / `openssl_random_pseudo_bytes` / `random_int`. Zero `preg_*` in `src/Core/MTProto/` — zero-regex rule holds.

## 5. COMPARISONS + LEAKS
- All secret comparisons use `hash_equals`: :71 (dh_prime), :87, :90 (nonces), :278 (new_nonce_hash1), :340 (SHA1 prefix). No `==`/`===` on a secret/MAC.
- No exception or log line interpolates a key, nonce, p, q, salt, or SessionData field. Messages carry only the offending *field name* (:69 `%d` of `g`, :88/:91 `$context`, :187, :210, :265 `$serverDhObj['_']`). Log context at :214-217 and :272-275, :288-291 carries only `dc`, `key_fingerprint`, `key_length`. The catch-all at :298-302 logs `$e::class` only.

---

**CRITICAL: none found.**

**HIGH: none found in this file.**

**NUGGETS:**
1. :242-244 range-checks `g_a` against `[1, p-1]` — correct, and the only validation on the server's DH value; worth keeping as-is.
2. :371-381 RSA-PAD retries 16× on `payload >= n` then throws — bounded, correct, and the loop re-derives `temp_key` each attempt so the payload is not reused.
3. UNSURE (out of scope, flagged not audited): `ServerDhHandshake.php:145,176` round-trips a fingerprint wire value; if the server side does not mask the sign bit the way :178 does, the two sides will disagree on fingerprints whose top bit is set.
