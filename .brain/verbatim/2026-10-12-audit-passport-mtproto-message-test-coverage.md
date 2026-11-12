READ-ONLY AUDIT. You must NOT modify, create, or delete ANY file in /home/me/Documents/projects/teleframe. No git write commands. Throwaway scripts allowed ONLY under /tmp. Do not run the full test suite — targeted phpunit only with a timeout.

Repo: /home/me/Documents/projects/teleframe — PHP/Laravel MTProto/Telegram library. Module: src/Teleframe/Passport/.

CONTEXT: A previous audit found that the passport test fixtures MANUFACTURED a Bot API sender (`message.from.id`) onto an MTProto frame. That shape is WRONG: a real MTProto `Message` (api.tl schema, `message#...`) has `from_id:flags.8?Peer` and NO `from` field at all; `from` is the Bot API `User`. So a test built on that shape proves nothing about real MTProto logins. The code was later fixed (src/Teleframe/Passport/SenderUserId.php now reads `from_id`/`fromId` peerUser).

YOUR JOB — determine whether the TESTS NOW genuinely cover a real MTProto `Message` shape, or whether they still manufacture the Bot API spelling:

1. Grep tests/Passport/ for EVERY occurrence that builds a message with a `from` key or a `from.id` / `fromId` / `from_id` key. For each hit report file:line and quote the surrounding structure (is `from` a nested `['id' => ...]` object — Bot API — or is `from_id`/`fromId` a Peer-shaped node with a `_` constructor of `peerUser`?).
2. Identify which test files exercise the MTProto path and which exercise the Bot API path. Specifically examine at minimum:
   - tests/Passport/MtprotoPassportClaimsTest.php
   - tests/Passport/SenderUserIdTest.php
   - tests/Passport/PassportLoginServiceTest.php
   - tests/Passport/SecureValueTraversalTest.php
   - tests/Passport/PassportDocsLoginClaimTest.php
3. CRITICAL QUESTION: is there at least one test that constructs a message with `from_id` carrying a real Peer-shaped `peerUser` value and asserts the login/claim path resolves a positive telegram id from it — with NO `from` key present anywhere? Quote it. If NO such test exists, say so LOUDLY and clearly: that means the MTProto login path remains untested for its actual real-world shape.
4. Also check: does any test assert the REFUSAL cases — peerChat, peerChannel, a peer with no constructor, and a Bot-API-only message that has `from` but no `from_id`? Quote them.
5. Run the narrow test files for SenderUserId and the MTProto claims with a timeout, e.g.:
   `cd /home/me/Documents/projects/teleframe && timeout -k 5 180 vendor/bin/phpunit tests/Passport/SenderUserIdTest.php tests/Passport/MtprotoPassportClaimsTest.php`
   and report pass/fail counts.

Return: VERDICT on whether the real MTProto shape is genuinely covered by a test, with file:line + quoted code for every claim, plus the phpunit result. Be explicit about anything you could NOT determine.

I'll audit the passport tests for the real MTProto `Message` shape coverage. Read-only.

Let me read the fixed source and grep the tests in parallel.

Now the critical section — the sender resolution and the shared `update()` helper.

Now the remaining files and the test run in parallel.

# VERDICT: **YES — the real MTProto `Message` shape IS genuinely covered.**

The prior defect is fixed in both the source and the fixtures. The Bot API spelling is no longer manufactured onto MTProto frames in the file that exercises the MTProto path.

---

## 1. Every `from` / `from_id` / `fromId` construction in `tests/Passport/`

**Two structurally different shapes exist. They are cleanly separated by file.**

### Shape A — Bot API (`'from' => ['id' => N]`, nested object, no `_`)

| File:line | Structure | Chain |
|---|---|---|
| `tests/Passport/PassportLoginServiceTest.php:162` | `'from' => ['id' => $fromId]` inside `updateWith()` | Bot API |
| `tests/Passport/PassportIdentityIntakeTest.php:152` | `'from' => ['id' => 4242]` — hand-built **on purpose**, inside `test_an_email_beside_the_credentials_is_not_read` | Bot API |
| `tests/Passport/PassportIdentityIntakeTest.php:764` | `'from' => ['id' => $fromId]` in `update()`; docblock line 749 says *"A REAL Bot API update"* | Bot API |
| `tests/Passport/PassportSessionBindingTest.php:529` | `'from' => ['id' => $fromId]` | Bot API |
| `tests/Passport/PassportProvenanceTest.php:138` | `'from' => ['id' => $fromId]` | Bot API |
| `tests/Passport/PassportRequireVerifiedTest.php:154` | `'from' => ['id' => $fromId]` | Bot API |
| `tests/Passport/EncryptedCredentialsTest.php:26, :63` | `'from' => ['id' => 42]`, `['from' => ['id' => 1], 'text' => 'hello']` | Bot API |
| `tests/Passport/PassportAnonymousLoginServiceTest.php:73, :214, :257` | `'from' => ['id' => …]` (all beside `passport_data`) | Bot API |
| `tests/Passport/PassportNonceConformanceTest.php:259` | `'from' => ['id' => 4242]` beside `passport_data` | Bot API |
| `tests/Passport/MtprotoPassportClaimsTest.php:139` | `'from' => ['id' => 4242]` — **deliberate Bot API side of a two-shape parity assertion** | Bot API (by design) |

All of these are legitimate: they sit beside a real `passport_data` node, which only the Bot API emits. None is bolted onto an MTProto frame.

### Shape B — MTProto (`from_id` carrying a Peer-shaped node)

| File:line | Structure |
|---|---|
| `SenderUserIdTest.php:40` | `['_' => 'peerUser', 'user_id' => 7]` — wire Peer, has `_` |
| `SenderUserIdTest.php:44` | `['_' => 'peerUser', 'user_id' => '7']` — digit string |
| `SenderUserIdTest.php:49` | `new PeerUserData(7)` — generated DTO |
| `SenderUserIdTest.php:54, :57` | under `messageService` / `message_service` |
| `SenderUserIdTest.php:65` | `['fromId' => ['_' => 'peerUser', 'userId' => 7]]` — camel node spelling |
| `SenderUserIdTest.php:138` | both `from` and `from_id` — precedence test |
| `MtprotoPassportClaimsTest.php:400` | `new PeerUserData(self::SENDER_TG_ID)` |
| `MtprotoPassportClaimsTest.php:406` | `['_' => 'peerUser', 'user_id' => (string) …]` |
| `MtprotoPassportClaimsTest.php:448, :463` | refusal cases |
| `MtprotoPassportClaimsTest.php:486, :632` | `new PeerUserData(...)` |

---

## 2. Which file exercises which path

- **MTProto path:** `MtprotoPassportClaimsTest.php` (15 tests) — `updateNewMessage` → `messageService` → `messageActionSecureValuesSentMe`.
- **Both spellings, unit-level:** `SenderUserIdTest.php` (9 tests) — the single-sourced reader.
- **Bot API path:** `PassportLoginServiceTest.php`, `PassportIdentityIntakeTest.php`, `PassportSessionBindingTest.php`, `PassportProvenanceTest.php`, `PassportRequireVerifiedTest.php`, `EncryptedCredentialsTest.php`, `PassportAnonymousLoginServiceTest.php`, `PassportNonceConformanceTest.php`.
- **Sender-agnostic (do not build a message at all):** `SecureValueTraversalTest.php` and `PassportDocsLoginClaimTest.php` — grep for `'from'|from_id|fromId` returns **0 matches** in both. Neither can express a wrong shape; they are not evidence either way.

---

## 3. CRITICAL: a positive-id assertion on a real Peer with NO `from` key — **EXISTS**

This is the answer to your critical question, and it is an **end-to-end login**, not a unit call.

`tests/Passport/MtprotoPassportClaimsTest.php:354-380`:

```php
354:    public function test_the_same_update_logs_in_for_the_session_the_nonce_was_issued_to(): void
355:    {
356:        $nonces = new MemoryNonceRegistry(900);
357:        $writer = new MemoryBindingWriter;
358:        $service = $this->attachService($nonces, $writer);
359:        $nonce = $nonces->issue(42);
360:        MtprotoIntakeUser::$resolved = MtprotoIntakeUser::forId(42);
361:
362:        $result = $service->login($this->update(
363:            $this->seal(['secure_data' => [], 'nonce' => $nonce]),
364:            MtprotoAction::sentMe(['email' => 'ada@example.test']),
365:        ), 42);
366:
367:        self::assertInstanceOf(LoginResult::class, $result);
368:        self::assertSame(
369:            self::SENDER_TG_ID,          // 1724372757
370:            $result->tgUserId,
371:            'the sender came from the MTProto `from_id` peerUser — the update carries no `message.from.id`',
372:        );
```

And its fixture, `$this->update()` at `MtprotoPassportClaimsTest.php:624-638` — I verified by grep that this block contains **zero** `'from'` keys:

```php
626:        return [
627:            '_' => 'updateNewMessage',
628:            'update_id' => 1,
629:            'message' => [
630:                '_' => 'messageService',
631:                'id' => 7,
632:                'from_id' => new PeerUserData(self::SENDER_TG_ID),
633:                'peer_id' => new PeerUserData(self::SENDER_TG_ID),
634:                'date' => 1_757_000_000,
635:                'action' => MtprotoAction::toWire($action, $envelope),
636:            ],
637:        ];
```

`SENDER_TG_ID = 1724372757` (line 78), positive, resolved through the real `PassportLoginService`. The docblock at lines 610-619 documents the exact regression history you described.

Corroborating positive-resolution tests: `SenderUserIdTest.php:39-58` and `MtprotoPassportClaimsTest.php:396-412`.

---

## 4. Refusal cases — **ALL FOUR PRESENT**

**peerChat** — `MtprotoPassportClaimsTest.php:448` (through the real chain, loud exception) and `SenderUserIdTest.php:101`:
```php
448:        $update['message']['from_id'] = ['_' => 'peerChat', 'chat_id' => 12345];
450:        $this->expectException(PassportLoginException::class);
451:        $this->expectExceptionMessage('requires the sender telegram user id');
453:        $service->login($update, 42);
```

**peerChannel** — `SenderUserIdTest.php:75` and `MtprotoPassportClaimsTest.php:424, :463`.

**Peer with no constructor** — `MtprotoPassportClaimsTest.php:427`:
```php
425:            // key presence alone — no constructor at all, so it is not known
426:            // to be a peerUser and must not be read as one
427:            'unnamed' => ['user_id' => 999],
```
also `SenderUserIdTest.php:76` (`'peerUserSpellingButNoConstructor' => ['user_id' => 7]`), `:78-79` (bare string, int), `:90-91` (generated `PeerChatData`/`PeerChannelData`).

**Bot-API-only message, `from` but no `from_id`** — asserted in two ways. Positive side, `SenderUserIdTest.php:32-33`:
```php
32:        self::assertSame(4242, SenderUserId::resolve(['message' => ['from' => ['id' => 4242]]]));
33:        self::assertSame(4242, SenderUserId::resolve(['message' => ['from' => ['id' => '4242']]]));
```
Precedence when both are present, `SenderUserIdTest.php:134-141`:
```php
136:        $update = ['message' => [
137:            'from' => ['id' => 100],
138:            'from_id' => ['_' => 'peerUser', 'user_id' => 200],
139:        ]];
141:        self::assertSame(100, SenderUserId::resolve($update), 'the Bot API spelling is first');
```
Note: this one deliberately carries a `from` key — it is a precedence assertion, not an MTProto fixture, and it asserts `100`, so it cannot mask a broken Peer reader.

**Loud refusal through the chain for a zero sender** — `PassportLoginServiceTest.php:337-350`, `fromId: 0` → `'requires the sender telegram user id'`.

---

## 5. PHPUnit result

```
cd /home/me/Documents/projects/teleframe
timeout -k 5 300 vendor/bin/phpunit tests/Passport/SenderUserIdTest.php tests/Passport/MtprotoPassportClaimsTest.php
```

**OK (24 tests, 136 assertions)** — PHP 8.3.33, PHPUnit 12.5.35, 1.5s, zero failures/errors/skips.

Per file:
- `SenderUserIdTest.php` → **OK (9 tests, 29 assertions)**
- `MtprotoPassportClaimsTest.php` → **OK (15 tests, 107 assertions)**

---

## Notes and limits

- `MtprotoAction` (line 683+) is typed on generated schema classes, so the action fixture cannot express an invented shape — the parity assertion in the file depends on that, and I did not separately re-verify `toWire()`'s body beyond reading its contract.
- I did **not** run the other Passport test files (no need for this question; `composer verify` was out of scope per your instruction).
- **One residual asymmetry worth flagging, not a defect:** every non-MTProto test file (`PassportIdentityIntakeTest`, `PassportSessionBindingTest`, `PassportProvenanceTest`, `PassportRequireVerifiedTest`, `PassportAnonymousLoginServiceTest`, `PassportNonceConformanceTest`) is Bot-API-only. That is correct — they use `passport_data`, which only the Bot API emits — but it means the MTProto end-to-end login has exactly **one** chain: `MtprotoPassportClaimsTest`. There is no MTProto equivalent of `test_full_chain_login_draws_a_login_result_and_binds` (`PassportLoginServiceTest.php:170`) exercising account binding via a `BindingWriter`, and no MTProto case for the anonymous chain's full login. If you want the fix locked in as broadly as the defect was, that is the gap to close.
- I could not determine whether other modules outside `tests/Passport/` build passport frames; the audit scope was `tests/Passport/` as specified.
