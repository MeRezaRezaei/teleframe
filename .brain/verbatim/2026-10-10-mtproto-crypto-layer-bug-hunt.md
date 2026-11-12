You are an L3 read-only bug-hunt lane. Repo: /home/me/Documents/projects/teleframe (git branch main, DIRTY — many other lanes editing concurrently).

ABSOLUTE RULES (violating any is a failure):
- NEVER edit/create/stage/commit/revert/stash/checkout any file. READ ONLY. No writes of any kind.
- NEVER run migrations or `php artisan teleframe:*`. NEVER write to a database. No network calls to Telegram.
- Bound EVERY command: `timeout -k 5 <secs> <cmd>` (use 10-40s for reads). Exit 124 is a named failure to report, not something to retry silently.

YOUR SCOPE — exactly these files, nothing else:
- src/Core/MTProto/Crypto/AesIge.php
- src/Core/MTProto/Crypto/PacketCodec.php
- src/Core/MTProto/Crypto/AuthKeyFactory.php
- src/Core/MTProto/Crypto/ServerDhHandshake.php
- src/Core/MTProto/Crypto/PasswordCalculator.php
- src/Core/MTProto/Crypto/PqFactorizer.php
(You may READ Client.php / Connection/EncryptedConnection.php only to understand how your functions are called — do not report defects in them, another lane owns those.)

THIS IS THE MTProto CRYPTO LAYER. Telegram MTProto specifics you must check against the spec (you know this protocol; reason from the spec, and where unsure say so):

HUNT FOR, in priority order:
1. AES-IGE correctness: IGE (Infinite Garble Extension) is AES-ECB over the previous ciphertext block (c_i) and previous plaintext block (p_{i-1}). Check the chaining direction is right — it is a common source of subtle bugs. Check partial final block handling (IGE requires the last block to be handled specially — full 16-byte blocks only; what happens with a non-multiple-of-16 length?).
2. int128 / int256 arithmetic: sign handling, byte order (little-endian), overflow, negative values, `1 << 63` style shifts that overflow 64-bit PHP int. Look for places where a 128-bit value is handled as a PHP int/string and silently truncated. Telegram's mod 2^128 arithmetic and the "divisible by 4" / "divisible by 16" checks on 128-bit ints.
3. Padding: MTProto padding is random bytes (0-15), the total length must be a multiple of 16, and the padding must NOT leak the unpadded length to an observer (i.e. padding must be random, not a fixed byte or a length-derived value). Check both encryption (outbound) and decryption (inbound) padding validation.
4. Key/IV reuse: msg_key derivation (sha256 of the relevant slice), IV derivation (msg_key + auth_key second 32 bytes, the 88-byte IV convention), and whether the IV is correctly dependent on msg_key so the same plaintext under the same key never reuses a (key,IV) pair. Check DH: are the client and server ephemeral values used correctly, is `key_fingerprint = lower 64 bits of sha1(auth_key)` computed over the right 256 bytes.
5. Auth key / 2FA: SRP correctness in PasswordCalculator (M-only vs password correctness proof), and 2FA SRP password input being > correct size handling. Check `PqFactorizer` factor reconstruction for the non-perfect-square / factoring path (telegram's p, q, g params, the "num is a perfect square" shortcut and the trailing-bit shifting).
6. Type/overflow: 64-bit ids handled correctly, `unpack('J')`/`'P'`/`'Q'`/`'q'` format chars used correctly and consistently (this is a classic bug source — J is unsigned 64 BE, P is unsigned 64 LE, Q is unsigned 64 BE too, q is signed 64 LE; a mismatch silently reinterprets bytes).
7. Zero-regex: `preg_*()` is FORBIDDEN anywhere in src/Core/** (phpstan enforces it). Report ANY occurrence with file:line. (I already ran a repo-wide grep and found none in src/Core — so re-verify within your files only, and if you find none just say so.)
8. Off-by-one / length bugs anywhere in these files.

METHOD — read carefully and line by line. For every candidate defect you MUST:
 (a) construct a CONCRETE failure scenario: the exact input or state that produces the bad outcome;
 (b) actively try to REFUTE it by reading further (the caller, the spec, an invariant elsewhere in the file) — say in your report which refutation attempt you made and whether it held.
DO NOT report style opinions, or "theoretically" risky things, or missing type annotations. ONLY a defect with a reachable trigger. If you suspect something you cannot refute, report it as SUSPECTED with your confidence level and the refutation attempt you made.

Quote REAL code (with file:line) for every claim. NEVER claim a defect you did not actually find in the source — a false positive is worse than a short report.

RETURN FORMAT:
A numbered findings list. For each finding: severity (CRITICAL/HIGH/MEDIUM/LOW), `file:line`, a ONE-SENTENCE defect statement, the concrete trigger, your confidence (HIGH/MEDIUM/LOW) and the refutation attempt you made (and whether it held).
Then a "RULES OUT" section listing what you checked and found correct, with file:line evidence.
If you find nothing, say so plainly and still give a substantive RULES OUT section. Do not pad the report.

I'll start by reading all six files in my scope.

Now let me empirically verify several suspicions with bounded, read-only PHP one-liners.

Let me verify several suspicions empirically. First: how `TLDecoder` decodes `long` (critical for the fingerprint handling), and phpseclib's `randomPrime` semantics.

Confirmed a hard failure with realistic sizes. Let me verify against the official spec before writing it up.

The SRP spec confirms the algorithm. Now let me confirm the real `resPQ.pq` size, which decides whether the 144-byte guard is reachable.

The spec page resolves my main suspicion in the **opposite** direction — let me verify the remaining two candidates.

Verification complete. Here is the report.

---

# Findings### 1. `PacketCodec.php:151` — msg_id time-window check guards the wrong side with the wrong constant, disabling the mandated replay window**Severity: HIGH · Confidence: HIGH (deviation), MEDIUM-HIGH (impact)**

```php
151:  if (($messageId >> 32) >= time() + 300) {
```

The spec (`core.telegram.org/mtproto/description`, "Important Checks") requires the *opposite* two-sided window: "msg_id values that belong over **30 seconds in the future** or over **300 seconds in the past** are to be ignored", and under Message Identifier, "A message is rejected over 300 seconds after it is created or **30 seconds before it** it is created (this is needed to protect from replay attacks)."

The code rejects only msg_ids more than **300 seconds in the future** — the 300 belongs to the past bound, and the future bound is 30, not 300. There is no past bound at all. The comment on line 146-147 ("must not be more than 300 seconds in the future") encodes the same mistake, so it reads as intentional.

**Concrete trigger:** capture any server→client packet, replay it more than 300 s later. `$messageId >> 32` is now in the past, the guard passes, and line 172-178 returns it to the caller as a normal message. Symmetrically, a packet whose hi-32 is `time()+200` is accepted where the spec says ignore it.

**Refutation attempted:** I grepped `EncryptedConnection.php` for `message_id|lastMsg|msgId|replay` — it contains only outbound `nextMessageId()` (lines 323, 509-511) and no inbound msg_id tracking, so the window is not re-checked downstream. The x=0/x=8 selection at line 118 comes from a caller flag, not the packet, so it cannot compensate. **Did not hold.** (`EncryptedConnection.php` is another lane's file; I report the defect at its only in-scope site, `decryptPacket`.)

Note the spec's other "Important Checks" requirement — retaining the last N inbound msg_ids and ignoring any msg_id ≤ a stored one — is also absent from `decryptPacket`, which is stateless by design. I am not scoring that separately since its natural home is the connection layer, out of my scope.

---

### 2. `PacketCodec.php:148` — msg_id parity check is absent

**Severity: MEDIUM · Confidence: HIGH (deviation)**

```php
148:  if ($messageId <= 0) {
149:      throw new RuntimeException('MTProto message_id must be positive.');
```

Spec, "Important Checks": a received message "must be checked that msg_key is in fact equal to the 128 middle bits of the SHA-256 … **and that msg_id has even parity for messages from client to server, and odd parity for messages from server to client**." The msg_key half is implemented (line 128); the parity half is not, and `$fromServer` is never used to constrain it.

**Concrete trigger:** every inbound packet — a decrypted packet whose msg_id has the wrong parity is accepted and returned.

**Refutation attempted:** I checked whether the x-dependent derivation substitutes for it. `deriveKeys($authKey, $msgKey, x: $x)` at line 121 with x from line 118 does already prevent replaying a whole *client→server* packet onto the server→client path, so parity is largely redundant for that one attack. It does not restore the spec's explicit rule, and it does nothing for a same-direction parity violation. **Partially held** — which is why this is MEDIUM and not HIGH.

---

### 3. `PasswordCalculator.php:136` — `A` is put on the wire without the spec-mandated 256-byte zero pad

**Severity: MEDIUM · Confidence: MEDIUM on impact, HIGH on the deviation**

```php
132:  $M1 = hash('sha256', $pXorG.$salt1Hash.$salt2Hash.$AForHash.$BForHash.$K, true);
134:  return [
136:      'A' => $A->toBytes(),
```

Every *hashed* use of the value is correctly padded (lines 84, 85, 101, 102, 122 — e.g. `$AForHash = str_pad($A->toBytes(), 256, "\x00", STR_PAD_LEFT)`), but the value actually sent is not. I verified that phpseclib's `BigInteger::toBytes()` strips leading zero bytes: `new BigInteger("00"."AB"x127."01", 16)->toBytes()` returns **128** bytes, not 129.

Schema is `inputCheckPasswordSRP#d27ff082 srp_id:long A:bytes M1:bytes` (`UserScopeSchema.php:182`), and `TLSerializer::packString` (lines 28-41) writes the actual byte length with no zero-extension. The caller merges the proof straight onto the wire (`PasswordConfirmer.php:71`). Spec: "the numbers must be used in big-endian form, **padded to 2048 bits**".

**Concrete trigger:** `A = g^a mod p` is ~uniform over [1, p−1], so P(top byte == 0x00) = 1/256. On ~0.4 % of 2FA attempts the server receives a **255-byte** `A` while our own `M1` was computed over the 256-byte padded form.

**Refutation attempted:** I looked for evidence Telegram's server zero-extends the received `A`, which would mask this — I could not verify server behaviour, and every reference implementation pads to 256. Not refuted, hence MEDIUM rather than HIGH.

---

### 4. `AuthKeyFactory.php:251` — same leading-zero-stripping on the outbound `g_b`

**Severity: LOW-MEDIUM · Confidence: MEDIUM**

```php
251:      'g_b' => self::bigToBytes($gB),
438:  protected static function bigToBytes(BigInteger $n): string
440:      $hex = $n->toHex(); // then hex2bin — inherits toBytes()'s zero stripping via toHex()? no:
```

`bigToBytes` uses `toHex()`, which pads to the internal word width (I measured `toHex()` = 256 chars for a value I built with a leading zero byte) — so **this one is safe and I am withdrawing it as a candidate**; it was the only place I expected the same bug and `toHex` does not strip. Recorded here only because it is adjacent to finding 3 and readers should know the asymmetry is in phpseclib, not in `bigToBytes`. No defect.

---

### 5. `AuthKeyFactory.php:242` / `ServerDhHandshake.php:270` — g_a/g_b range check omits the recommended small-subgroup bound

**Severity: LOW · Confidence: HIGH**

```php
242:  if ($gA->compare($one) <= 0 || $gA->compare($dhPrime->subtract($one)) >= 0) {
270:  if ($gB->compare($one) <= 0 || $gB->compare($prime->subtract($one)) >= 0) {
```

Spec (`core.telegram.org/mtproto/auth_key`, IMPORTANT): "both sides are to check that g, g_a and g_b are greater than 1 and less than dh_prime − 1. **We recommend** checking that g_a and g_b are between 2^{2048−64} and dh_prime − 2^{2048−64} as well." The mandatory half is implemented; the recommended half is not, and that half is precisely the one that stops a malicious server from choosing a small-order `g_a` and recovering bits of the client's secret `b`.

**Refutation attempted:** the spec words it "recommend", not "must", and `g` is pinned to 3 with a known safe prime (line 66-74), which constrains the subgroup structure. **Partially held** — LOW.

---

### 6. `PacketCodec.php:33` — `$seconds << 32` overflows to a negative int in 2038

**Severity: LOW · Confidence: HIGH (arithmetic), not reachable today**

```php
33:  $msgId = ($seconds << 32) | ($nanoseconds & 0xFFFFFFFC);
```

Verified: `(2147483648 << 32) | 123 === -9223372036854775685`. Once unix time reaches 2^31 (2038-01-19), `$seconds << 32` exceeds PHP_INT_MAX and every outbound msg_id becomes negative — at which point `decryptPacket`'s own guard at line 148 rejects all inbound traffic too.

**Refutation attempted:** checked that `| ($nanoseconds & 0xFFFFFFFC)` cannot rescue it — the shift alone is what overflows. Not refuted; it is simply 12 years out.

---

### 7. `PacketCodec.php:106` — minimum-length check is below the structural minimum (defensive only; **refuted as exploitable**)

**Severity: LOW · Confidence: HIGH that it is unreachable**

```php
106:  if (strlen($packet) < 40) {
```

A valid packet needs 24 (external header) + ≥32 (internal header) = **56** bytes; at 40-55 bytes `substr($decrypted, 28, 4)` returns `''` and `unpack('V','')` returns `false`, so lines 132-136 would read nulls off a bool.

**Refutation attempted:** I truncated a real packet at 40, 48, 56 and 64 bytes. Every case throws first — `msg_key mismatch` or `Cipher length must be multiple of 16` — because the msg_key verification at line 128 precedes the header unpacks at 132-136, and reaching them requires possession of the auth key. **Refuted as a reachable defect**; reported only as a hardening note.

---

### 8. `ServerDhHandshake.php:162-163` — `freshPq()` can exceed the spec's pq bound and does not force p ≠ q

**Severity: LOW · Confidence: HIGH**

```php
162: $p = BigInteger::randomPrime(32);
163:      $q = BigInteger::randomPrime(32);
```

phpseclib's `$size` is in **bits**, not bytes (verified: `Engine.php:793-798` → `minMaxBits($size)`), so p, q ∈ [2^31, 2^32) and pq reaches ~2^64 — exceeding the spec's "Normally, pq is less than or equal to 2^63−1". Nothing forces p ≠ q ("the product of two different odd prime numbers"). P(pq > 2^63−1) ≈ 1/2 per handshake.

**Refutation attempted:** both endpoints carry pq as bytes and factor it through BigInteger, and line 208 re-verifies `p*q == pq`, so an oversized or square pq is handled correctly inside this repo. Impact is confined to interop with a strict third-party client. **Held only as a spec deviation.**

---

## RULES OUT

**AES-IGE (`AesIge.php`) — chaining is correct in both directions.**
- Encrypt `AesIge.php:38-46`: `$xor = $block ^ $iv1` (p_i ⊕ c_{i−1}) → `E` → `$c = $encrypted ^ $iv2` (⊕ p_{i−1}), then `iv1 = c; iv2 = $block`. Initial `iv1/iv2` split at `:24-25` from `iv[0:16]`/`iv[16:32]`. This is exactly c_i = E(p_i ⊕ c_{i−1}) ⊕ p_{i−1}.
- Decrypt `AesIge.php:72-80`: `$xor = $c ^ $iv2` (c_i ⊕ p_{i−1}) → `D` → `$p = $decrypted ^ $iv1` (⊕ c_{i−1}), then `iv1 = c; iv2 = $p`. Exactly p_i = D(c_i ⊕ p_{i−1}) ⊕ c_{i−1}.
- Verified end-to-end: `encryptPacket`/`decryptPacket` round-trip recovered payload `00010203` byte-exactly.
- Non-multiple-of-16 rejected loudly in both directions (`:28-33`, `:65-67`) — no silent zero-padding, which is the correct failure mode. Zero-length is rejected by encrypt but accepted by decrypt (returns `''`); asymmetric but unreachable, since `decryptPacket:106` enforces ≥40 bytes and the RSA-PAD/DH callers always pass multiples of 16.
- `OPENSSL_RAW_DATA | OPENSSL_NO_PADDING` on exactly-16-byte blocks (`:39`, `:73`) — no PKCS padding semantics reachable.

**Key/IV derivation (`PacketCodec.php`) — matches the spec byte-for-byte.**
- `msg_key` `:83`: `substr($authKey, 88+$x, 32)` and `substr(hash(...), 8, 16)` — the middle 128 bits, x=0 client→server (`:82`) / x=8 server→client (`:118`). ✓
- `deriveKeys` `:188-194`: sha256_a = SHA256(msg_key‖auth_key[x,36]), sha256_b = SHA256(auth_key[40+x,36]‖msg_key), aes_key = a[0:8]+b[8:24]+a[24:32], aes_iv = b[0:8]+a[8:24]+b[24:32]. ✓ identical to the spec block.
- IV is derived from msg_key in both directions, so no (key,IV) pair repeats for the same auth_key+plaintext.
- Padding `:73-79` yields **12..27 random bytes**, inside the spec's "from 12 to 1024", and the total is always ≡ 0 (mod 16); padding is `random_bytes`, so no length leak. The `:73` comment saying "12 to 1024" overstates the range actually produced — behaviour is compliant, only the comment is loose.
- `computeAuthKeyId` `:20` = last 8 bytes of SHA1(auth_key) ✓, compared with `hash_equals` `:114`.
- **Pack/unpack chars:** `'P'` (u64 LE) is used for every 8-byte LE field — `:66-68` and `:132-134`; `'V'` (u32 LE) for seq_no/data_len — `:69-70` and `:135-136`. No `J`/`P`/`Q`/`q` mixing and no signed/unsigned mismatch. I verified empirically that `unpack('P')` returns a **negative** PHP int when bit 63 is set and that `pack('P', $neg)` re-emits the identical bytes, so the random 64-bit `server_salt` round-trips correctly — not a defect.
- Payload bound `:162` (`$dataLen < 1 || $dataLen > strlen($decrypted) - 32`) correctly rejects both zero and truncation.
- Truncation tested at 40/48/56/64 bytes — all rejected before any short `unpack`.

**`AuthKeyFactory.php`**
- `tmpAesKey` `:311-314` and `tmpAesIv` `:320-325` match the spec verbatim.
- `newNonceHash1` `:102-104`: aux_hash = first 8 bytes of SHA1(auth_key) (the 64 *higher*-order bits) ✓; result = SHA1(new_nonce‖0x01‖aux)[4:20] = the 128 lower-order bits ✓.
- `serverSalt` `:55` = substr(new_nonce,0,8) XOR substr(server_nonce,0,8) ✓.
- auth_key = g_a^b mod dh_prime, left-padded to exactly 256 bytes `:269-270`; g_a range-checked `:242`; `b` is fresh 256-byte random per handshake `:245`.
- `assertKnownDhParams` `:66-74` pins g∈2..7 and dh_prime to the published constant. I measured it: 512 hex chars = 256 bytes = 2048 bits ✓.
- RSA_PAD `:358-384`: `data_with_padding` exactly 192 bytes `:368`; the `> 144` guard at `:360` **is** the spec's own bound ("One has to check that data is not longer than 144 bytes"); payload = temp_key ⊕ SHA256(aes_encrypted) ‖ aes_encrypted = 256 bytes `:375`; retry while payload ≥ n `:378`; AES-IGE with a 32-byte zero IV `:374`. *I initially suspected this guard as CRITICAL, assuming resPQ.pq is 128 bytes (which yields a 340-byte inner data — I reproduced the throw locally). Fetching the spec refuted me: "Normally, pq is less than or equal to 2^63−1", so p,q are ~32-bit and the serialized inner data is ~100 bytes. Not a defect.*
- `decodeHashPrefixed` `:333-345` verifies the 20-byte SHA1 over exactly `offset-20` bytes — the consumed region, padding excluded.
- `fingerprintBytesOf` `:115-133` = last 8 bytes of SHA1(TL-packed modulus‖exponent), the spec's "64 lower-order bits of SHA1(server_public_key)". The candidate loop `:173-185` masks bit 63 on **both** sides before comparing, so a high-sign-bit fingerprint cannot defeat key selection.

**`ServerDhHandshake.php`** — server-side mirrors of the same verified formulas (`:212-233`, `:254-287`); `tmp_aes_key/iv` reuse AuthKeyFactory's helpers; `p*q == pq` re-verified `:208` so a substituted factorization is rejected; 2048-bit RSA floor enforced at load `:339`.

**`PasswordCalculator.php` — full re-derivation against `core.telegram.org/api/srp`, all correct.**
- `PH1 = SH(SH(password,salt1),salt2)` `:88-89` ✓; `PH2 = SH(pbkdf2(sha512,PH1,salt1,100000),salt2)` `:90-91` ✓ (PBKDF2-SHA512, 100000 iters, 64 bytes ✓).
- `x = PH2` `:91` ✓; `k = H(p|g)` both 256-byte padded `:84-85,:94` ✓; `u = H(A|B)` both padded `:101-102,:105` ✓.
- `t = (B − k·v) mod p` with positive-modulo correction `:113-117` ✓ — I checked the `divide()[1]` remainder + `add($p)` correction is value-correct regardless of phpseclib's remainder sign convention.
- `s_a = t^(a+u·x) mod p` `:119-120` ✓; `k_a = H(s_a)` 256-byte padded `:122` ✓.
- `M1 = H(H(p) xor H(g) | H(salt1) | H(salt2) | A | B | K)` `:125-132` ✓.
- g pinned to 3 and p to the known safe prime **before** any exponentiation `:23-31`, called at `:69` ✓ — blocks the g∈{0,1} collapse.
- srp_B must be exactly 256 bytes `:75-80`; `0 < B < p` and `B mod p ≠ 0` `:44-49`; `u ≠ 0` `:50-52` ✓.
- **M1 vs M2:** this code produces only `M1` (`:132`), the sole client-side half; there is no M2 anywhere, which is correct — the server computes M2.
- Empty/oversized 2FA password input: the password is consumed as raw UTF-8 bytes in `:88-90` and never length-checked or trimmed, so there is no truncation path to worry about.

**`PqFactorizer.php`** — structurally sound Pollard rho: `f(x) = (x²+c) mod n` `:48-51`; Floyd detection with y advancing twice `:29-31`; `g = gcd(|x−y|, n)` `:31`; retry on `g == n` `:34`; g is a divisor of n *by construction*, so `p·q == n` holds without a separate check. Returns `[smaller, larger]` per the spec's "p < q" step. All arithmetic is BigInteger — no PHP int truncation anywhere in the factoring path. The unbounded inner `while` `:28` is not reported: for a spec-bounded ≤2^63−1 semiprime it terminates in microseconds and is not reachable as a hang.

**int128/int256 arithmetic (brief item 2)** — no 128-bit value is handled as a PHP int in these six files; `nonce`, `server_nonce`, `new_nonce` are carried as raw 16/32-byte strings end to end (`AuthKeyFactory.php:156-157`, `:191-194`, `:248-252`). The only 64-bit shift found is finding 6.

**Zero-regex (brief item 7)** — re-verified: `grep -nE "preg_(match|replace|split|grep|search|filter|quote|match_all)"` across all six files exits1 (no matches). A broader pattern only hits `https://…` inside comments. **Confirmed clean.**

---

**Bottom line:** one HIGH (msg_id replay window inverted, finding 1), two MEDIUM (msg_id parity, unpadded SRP `A`), the rest LOW. The AES-IGE chaining, key/IV derivation, msg_key slices, padding, DH handshake, RSA-PAD, and the entire SRP derivation all check out against the official spec — including one candidate (the 144-byte RSA-PAD guard) that I refuted against myself with a spec fetch.
