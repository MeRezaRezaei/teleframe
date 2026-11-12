TEST lane (your zone: src/Core/MTProto/Crypto/PacketCodec.php and tests/Core/** only). Repo: /home/me/Documents/projects/teleframe, PHP 8.3, deps installed.

DEFECT (WIRE-MSGKEY): src/Core/MTProto/Crypto/PacketCodec.php implements msg_key derivation, AES key/IV derivation and verification, but NO test drives a mismatched msg_key through decryptPacket(). A regression in the verification branch would be invisible to the entire suite.

Your job is a TEST-FIRST change, not a feature:
1. Read src/Core/MTProto/Crypto/PacketCodec.php and find the exact method and branch that verifies msg_key on decrypt. Record the method name and the failure mode (exception type / return value) on mismatch.
2. Read tests/Core/MtprotoCryptoAndTlTest.php to learn this suite's house style — its construction helpers, how it builds a packet, how it asserts.
3. Write a test in the SAME existing test file (do not create a new test file; the repo is one test class per file) that drives a decryptPacket call whose msg_key does not match the encrypted payload's real key, and asserts the verification branch rejects it. Assert the EXACT failure the code produces — do not guess; make it fail first, read the real error, then assert it.
4. Prove the test is meaningful: temporarily confirm it fails if the verification is bypassed is NOT required — instead state plainly in your report whether this test would have caught a missing verification branch, and why.
5. Verify, quoting real output:
   - timeout -k 5 300 vendor/bin/phpunit tests/Core/MtprotoCryptoAndTlTest.php
   - timeout -k 5 300 vendor/bin/phpunit tests/Core
   - timeout -k 5 300 vendor/bin/phpstan analyse --level=5 --no-progress src/Core

HARD RULES: Zero regex is absolute in src/Core — never write preg_*/preg_* anywhere. One test class per file: extend the existing class, do not add a new file. Do NOT touch src/Teleframe/**, src/Laravel/**, src/Schema/**, composer.json, tests/Ingest/**, tests/Passport/** — other lanes own those. Every command needs `timeout -k 5 <secs>`. Do not commit.

Return: the branch you targeted and its failure mode (1 line), the test method name you added (1 line), then per-command exit code + last 3 lines.

I'll start by reading the source file and the existing test file.

Branch identified: `decryptPacket()` lines 126–130 — `hash_equals($calculatedMsgKey, $msgKey)` → `RuntimeException("MTProto packet integrity check failed: msg_key mismatch.")`.

Now adding the test with a deliberately-wrong assertion first, so I read the real error before pinning it.

Real message captured: `MTProto packet integrity check failed: msg_key mismatch.` Pinning it now.

Now the three verification commands.

All three gates green.

## Branch targeted

`PacketCodec::decryptPacket()` — `src/Core/MTProto/Crypto/PacketCodec.php:126-130`: after AES-IGE decryption, `hash_equals($calculatedMsgKey, $msgKey)` throws `RuntimeException` with message `MTProto packet integrity check failed: msg_key mismatch.`

## Test added

`test_decrypt_packet_rejects_mismatched_msg_key` (plus private helper `craftPacketWithMismatchedMsgKey`) in `tests/Core/MtprotoCryptoAndTlTest.php` — same class, no new file, no `preg_*`.

## Would this have caught a missing verification branch?

Yes, and deliberately so. The naive version of this test — flip a byte in the msg_key header of a real packet — is weak: corrupting the header also corrupts the AES key/IV derivation, so decryption yields garbage and the test would pass on almost any downstream rejection (session_id, message_id, payload-length guards) even with the verification branch deleted. It proves the packet is rejected, not *why*.

So the helper builds a packet that isolates the branch: the AES-IGE ciphertext is encrypted under the **real** msg_key, so decryption succeeds and yields genuine plaintext with genuinely valid header fields — only the 16-byte msg_key header field differs, by one flipped bit. With the `hash_equals` check removed, `decryptPacket()` would walk straight through to a successful return, and the `$this->fail(...)` would fire. Every other guard in the method is passed legitimately. The branch is the sole possible cause.

The exception message was pinned from a real failing run (placeholder assertion → read actual `MTProto packet integrity check failed: msg_key mismatch.`), not guessed. `assertSame` on the full string, not `expectExceptionMessage` substring matching.

## Verification

**`timeout -k 5 300 vendor/bin/phpunit tests/Core/MtprotoCryptoAndTlTest.php`** — exit 0
```
Time: 00:00.576, Memory: 32.50 MB
OK (18 tests, 50 assertions)
```

**`timeout -k 5 300 vendor/bin/phpunit tests/Core`** — exit 0
```
Time: 01:06.431, Memory: 54.50 MB
OK (431 tests, 8267 assertions)
```

**`timeout -k 5 300 vendor/bin/phpstan analyse --level=5 --no-progress src/Core`** — exit 0
```
 [OK] No errors
```

Nothing committed; changes confined to `tests/Core/MtprotoCryptoAndTlTest.php`.
