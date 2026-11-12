You are an L1 agent owning ONE narrow fix: a FLAKY test assertion that makes correct code look broken. Repo root: /home/me/Documents/projects/teleframe (PHP, Telegram MTProto + Laravel package). You cannot see any other conversation.

*** HEARTBEAT — DO THIS FIRST, IT IS NOT OPTIONAL ***
Your lane id is: 39f-s3-flake
As your very first action, and then roughly every 30-60 seconds for the rest of your run:
    timeout -k 5 10 /tmp/tf-lane/liveness.sh beat 39f-s3-flake
A parent polls that file to decide whether you are alive. Silent ~15 minutes and the parent cancels you and discards your work.

CHILD LEVEL: L1. Do this one thing, verify it, report. No subagents.

THE PROBLEM, already diagnosed by the orchestrator — verify it, then fix it:
File: tests/Laravel/Store/S3DurableTierTest.php, test `test_a_sealed_manifest_is_not_stored_as_plaintext_json` (the assertion block is around lines 355-360). The last line is:
```php
self::assertStringNotContainsString('{', substr($stored, 0, 64), 'the object does not even open like JSON');
```
The stored bytes are random AEAD ciphertext. Over a 64-byte window, the probability of at least one byte equalling 0x7B ('{') is roughly 1 - (255/256)^64 ≈ 22%, and with several such assertions across the file the suite flakes far more often than that. The failure I caught looks like:
`Failed asserting that Binary String: 0xe2322e3c0a2274... [Encoding detection failed] does not contain "{"`

So the assertion is a COIN FLIP, not a property. Correct behaviour reads as a defect roughly a quarter of the time, which is worse than having no assertion.

THE ACTUAL FLAKE RATE I MEASURED (the numbers you must beat):
`vendor/bin/phpunit tests/Laravel/Store/S3DurableTierTest.php` run 6 times: 2 failures. Run 12 more times: failure on run 3. So roughly 1-in-4 to 1-in-6.

THE FIX: replace the coin-flip assertion with a DETERMINISTIC one that proves the same property — that the stored bytes are sealed, not plaintext JSON. Options (pick the best on evidence, do not do all):
 (a) assert the stored bytes do not parse as JSON at all — e.g. `json_decode($stored, true)` returns null AND `json_last_error()` is a syntax error. That is a real property of ciphertext and is deterministic, because a sealed envelope is never valid JSON. Careful: an empty string or a JSON `null` literal decodes without error, so assert on the error code AND that the decoded value is not an array.
 (b) assert the raw bytes differ from the plaintext AND that the first byte is not `{`/the string does not start with `{` — weaker, but if you use it, be honest that it is weaker.
 (c) assert a structural property of THIS vault's envelope instead: read `S3DurableVault::sealManifest()` and assert the stored value matches its actual shape (e.g. a known prefix, or a length consistent with an AEAD tag), which is deterministic and specific.
Prefer (a) or (c). Also AUDIT THE WHOLE FILE for the same anti-pattern — `assertStringNotContainsString` against random ciphertext is a latent flake in any assertion, and this file was just extended with 7 tests. Fix every instance you find the same way, and report each one.

WHATEVER YOU DO, THE GATE MUST NOT GET WEAKER. The property being proven is: with a passphrase configured, the manifest index in the bucket is NOT readable plaintext and does NOT leak the file tree or the generation counter. Keep the existing `assertNotSame($json, $stored)` and the `secret.env` / `"generation"` assertions — those are deterministic and strong. You are replacing ONE unsafe assertion, not loosening the test.

VERIFY, and report the numbers:
 1. Run `timeout -k 5 280 vendor/bin/phpunit tests/Laravel/Store/S3DurableTierTest.php` at least **20 times**, and report the failure count. Zero failures is the bar; "usually green" is not done.
 2. Prove the new assertion is not vacuous: break the sealing deliberately (e.g. construct the vault with a null passphrase so it writes plaintext), show the assertion goes RED with a meaningful message, then restore. Report both outputs.
 3. Run `timeout -k 5 300 vendor/bin/phpunit tests/Laravel/Store/ tests/Backup/ tests/Standalone/` once as a regression check and report the exit code.
 4. Also run the file once under load to be sure the fix is not order- or timing-dependent: e.g. `timeout -k 5 500 vendor/bin/phpunit tests/Laravel/Store/ tests/Handler/ tests/Console/`.

FILES YOU MAY EDIT: tests/Laravel/Store/S3DurableTierTest.php ONLY.
Do NOT touch src/Laravel/Store/S3DurableVault.php or any other src file — the production change it covers was just reviewed and is correct; you are fixing a TEST defect. Do NOT edit tests/Standalone/ or bin/standalone-smoke.php. Do NOT run git add -A, git checkout, git stash, git clean, commit or push — other agents have uncommitted work in this tree. If you conclude a production change is actually needed, SAY SO in your report instead of making it.

HARD RULES (non-negotiable):
- EVERY command carries a real timeout: `timeout -k 5 <seconds>` sized to the real duration (read 30, one test file 280, a multi-directory suite 500). Exit 124 is a NAMED failure you report, never a silent retry loop.
- DO NOT run `composer verify` or the full suite — that belongs to GitLab CI.
- Never ask a question — find and print the answer. Scratch files only under /tmp.

DELIVERABLE, in full: (a) every coin-flip assertion you found, with line numbers and which replacement you chose and why, (b) the 20-run result with the exact failure count, (c) the deliberate-break red/green proof, (d) the regression and loaded-run exit codes, (e) any honest limit.

I'll start with the heartbeat, then look at the file.

Envelope is secretstream: 24-byte random salt header + ciphertext + 16-byte tag. First byte is random (salt), so a "first byte isn't `{`" check is itself a coin flip. Deterministic properties available: exact length, and non-JSON-ness.

Error 5 = `JSON_ERROR_UTF8` — random ciphertext trips the UTF-8 check before the syntax check, deterministically. I'll assert "no successful decode" rather than one specific code.

While the 20-run loop goes, let me build the deliberate-break proof in a scratch file.
