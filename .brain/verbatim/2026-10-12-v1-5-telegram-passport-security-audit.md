You are a READ-ONLY audit lane in the PHP/Laravel package repo at /home/me/Documents/projects/teleframe (teleframe: an MTProto/Telegram mirror library for Laravel). This is a re-scoring audit of ONE Version-One capability against the CURRENT code. Do NOT modify, create, or delete ANY file. Do NOT git add/commit/push/stash/checkout. Instrument ONLY in /tmp.

## Context
The operator's Version One = SIX capabilities (V1.1-V1.6), recorded in `.brain/verbatim-goals.md` around line 1332-1450. The last scoring was 2026-09-27. Since then 386 commits landed, so the scores are STALE. Your job: determine V1.5's CURRENT honest score.

## Your capability: V1.5 — Telegram Passport
Operator's words: "it must be able to let laravel users login using it when one configures them".
Ledger claim (scored 70 -> 82 on 2026-09-27; the 70 is SUPERSEDED/replaced):
- The claim channel shipped in `068a8829` and was then found UNREACHABLE: a real `Message` has `from_id:flags.8?Peer` and NO `from` field at all — `from` is the Bot API `User` — so every genuine MTProto login died at `$tgId <= 0`, and the tests were green only because their fixture MANUFACTURED a Bot API sender onto an MTProto frame, a shape Telegram never sends. `2aecbc80` adds `SenderUserId`.
- The agreement check was DENIAL-ENABLING: byte-exact comparison across the whole `values` vector let anyone who could append a second `SecureValue` unlogin a victim by respelling their domain. It now normalises the COMPARISON while returning the first raw value byte-for-byte. The type gate §7 also failed OPEN and now fails CLOSED.
- Residual: no live run has EVER existed in any mode, with no opt-in flag that would fund one — every fixture is spec-derived or generated. And the DOCUMENT surface is NOT implemented at all: the traversal REACHES and COUNTS `front_side`/`reverse_side`/`selfie`/`translation`/`files` but does NOT download them with `getFile`, does NOT decrypt `SecureData.data`, and there is no `setPassportDataErrors`. Survivable for a login claim; misleading to a host reading "end-to-end KYC", and the docs are supposed to say so.

Relevant code: `src/Teleframe/Passport/` — `SecureValueTraversal.php` (its own header at ~:33 states "It does NOT decrypt anything"), the login/claim path, `SenderUserId`, the agreement/type gates, `src/Laravel/Console/` passport commands, `tests/Passport/`.

## What to do
1. VERIFY each ledger claim above against CURRENT code. State VERIFIED-STILL-CLOSED / REGRESSED / CHANGED with file:line evidence.
2. HUNT for NEW defects, in particular:
   - SECURITY-FIRST. Passport is an authentication surface. Look hard for: a comparison that fails OPEN (accepts when it should reject), a type gate that fails open, a hash compared non-constant-time where it should be, a value returned that is attacker-influenceable, an order-dependent agreement check that lets an appended leaf choose or deny.
   - Is the denial-enabling bug REALLY closed, or narrowed? Trace the agreement check's normalisation and confirm an appended second `SecureValue` can neither choose nor deny. This is the highest-value thing to verify — prove it or refute it.
   - Does the claim path work for a REAL MTProto `Message` (from_id, no `from`)? Is `SenderUserId` actually used on the login path, or only defined?
   - Do the TESTS still manufacture a Bot API sender onto an MTProto frame (the shape Telegram never sends)? If so the test proves nothing — say so loudly.
   - Type gate §7: does it now fail CLOSED? Construct the failing case if you can, in /tmp.
   - Document surface: confirm getFile / SecureData decryption / setPassportDataErrors are still absent. Is the DOC honest about that (a host must not read "end-to-end KYC" and believe it)? Quote the doc line that discloses it, or report its absence.
   - Anonymous-login gate: a recent commit `91d0b45e` "refuse anonymous login when no bot is behind it" — verify it and check for a bypass.
3. For each defect: severity (security / silent-wrong / unreachable / cosmetic), file:line, the falsifiable claim, and the MINIMAL concrete change that closes it.
4. Score V1.5 CURRENTLY 0-100 with reasoning. If lower than 82, say so and why.

## Hard rules
- ZERO regex — `preg_*()` is banned in `src/Teleframe/*` and `src/Core/*`.
- Never hand-edit generated artifacts (`src/Schema/Generated/**`, `src/{Core,Bot}/Methods/Generated/*`, `src/Schema/schema/*.json`).
- A claim you did not verify by reading code is NOT a finding. Distinguish VERIFIED from UNVERIFIED.
- Do NOT run the full test suite (~75 min). Narrow targeted tests only, always `timeout -k 5 <secs>`.

## Return
(1) Table: each ledger claim -> VERIFIED/REGRESSED/CHANGED + evidence; (2) SECURITY findings first, with severity + file:line + minimal fix; (3) CURRENT score out of 100 with reasoning; (4) anything UNDETERMINED. Quote real code, never invent a line number.

I'll start by orienting in the repo and finding the relevant code.

Let me read the core login/claim surface and the security-critical components.

Now the login/claim path and trust model — this is where the security question lives.

Now let me read the anonymous-login gate and dispatch parallel read-only investigations on the doc surface and test-fixture shapes while I trace the security core myself.

Now the highest-value item: proving or refuting the agreement-check fix. Let me build a /tmp harness.

Now let me empirically probe the agreement check in /tmp — the decisive test.

Critical results. Now let me trace downstream consequences of what I found.

The traversal is wired via `EncryptedCredentials:205`. Let me verify that intake path and collect my subagents.

Two solid leads. Let me check whether claim types actually pass the host allow-list, and the email+phone case.

Let me probe whether the host's `allowed_types` gate actually constrains MTProto claim types.

Found a real allow-list bypass. Let me confirm its blast radius across both shapes.

Confirmed: the allow-list gate never sees claim types, on either shape. Let me collect the last subagent.

While that runs, let me verify the docs myself for the honesty question.

Note `SecureValueTraversal:36` names `PassportDecryptor::decryptDataCredentials` — let me check that method exists.

The decryption primitive exists but is test-only. Let me check the doc honesty directly.

The doc is honest and explicit. Let me collect the last subagent.

Let me verify a few load-bearing subagent claims before relying on them.

Audit complete. I changed nothing in the repo — all instrumentation was in `/tmp/v15-audit/`.

---

# V1.5 — Telegram Passport: CURRENT audit

## 1. Ledger claims → verdict

| # | Ledger claim | Verdict | Evidence |
|---|---|---|---|
| 1 | Claim channel was UNREACHABLE; `from_id:flags.8?Peer` with no `from`; **now fixed by `SenderUserId`** | **VERIFIED-STILL-CLOSED** | `SenderUserId.php:90-94` reads `from_id`/`fromId` from `message`, `messageService`, `message_service`; `peerUserId()` at `:113` requires `constructorOf($peer) === 'peerUser'`. Wired into both chains: `PassportLoginService.php:433` and `PassportAnonymousLoginService.php:549`. **Not just defined — used on both login paths.** |
| 2 | Tests manufactured a Bot API sender onto an MTProto frame | **VERIFIED-STILL-CLOSED** | `tests/Passport/MtprotoPassportClaimsTest.php:626-637` builds the message with `from_id => new PeerUserData(1724372757)` and **zero `from` key**, then asserts end-to-end through the real service at `:354-372`: `'the sender came from the MTProto from_id peerUser — the update carries no message.from.id'`. Refusals for peerChat (`:448`), peerChannel, and constructor-less peer (`:427`) are all asserted. PHPUnit: `OK (24 tests, 136 assertions)`. **The shape is genuinely covered — this test now proves something.** |
| 3 | Agreement check was DENIAL-ENABLING; normalisation "removes a DENIAL surface without opening an IMPERSONATION one" | **NARROWED, NOT CLOSED** | See Finding S-2. |
| 4 | Type gate §7 failed OPEN, now fails CLOSED | **VERIFIED-STILL-CLOSED** | `SecureValueTraversal.php:352` — `if ($typeName !== PLAIN_EMAIL_TYPE && $typeName !== PLAIN_PHONE_TYPE) return;`. I constructed all four failing cases in `/tmp`: no-constructor type, unknown `secureValueTypeBogus`, `secureValueTypePassport`, and bare-string type. **All four yield `email=NULL`.** Fails closed. |
| 5 | Document surface absent (getFile / SecureData decrypt / setPassportDataErrors) | **VERIFIED-STILL-TRUE — and now honestly disclosed** | `visitSecureData()` (`SecureValueTraversal.php:269-277`) is null-check + increment + branch-name append; the node is never descended. `PassportWireContract.php:33-46` is a closed method set with no `getFile`. `setPassportDataErrors` → zero hits in `src/`. Disclosed at `docs/usage/passport.md:31-46`. |
| 6 | No live run has EVER existed, no opt-in flag | **VERIFIED-STILL-TRUE** | `getenv\|putenv\|TELEFRAME_\|markTestSkipped` over `tests/Passport/` → **no matches at all**. `SpecCredentialFactory.php:17` — "derived from `docs/reference/telegram-passport-official.md`". No recorded capture anywhere. |
| 7 | Anonymous-login gate `91d0b45e` | **VERIFIED-STILL-CLOSED, no bypass found** | `PassportAnonymousLoginService.php:292-310` requires `botId() !== 0` AND non-blank `botUsername()`, before the pending marker is consumed. Both chains then keep the unconditional session binding. |

---

## 2. Security findings

### S-1 — NEW: the host's `allowed_types` gate never sees claim types. The login claim channel is ungated by host policy.
**Severity: security (silent-wrong).** `PassportValueValidator.php:54` iterates **only** `verifiedSecureDataTypes()`:

```php
foreach ($payload->verifiedSecureDataTypes() as $type) {
```

§6 claim types (`email`/`phone`) are merged in only by the *separate* `verifiedFieldTypes()` (`PassportPayload.php:212-217`) — which the validator never calls. I proved the bypass both ways in `/tmp`: an **MTProto** `securePlainEmail` claim and a **Bot API** `email`-typed `PassportData` element each sail through `validate($payload, [])` — an allow-list that permits **nothing** — while `personal_details` in the same run is correctly refused. The anonymous chain is the sharp end: `verifiedIdentityField()` (`:464-481`) reads `plainEmail()`/`plainPhone()` and does the user lookup with **no type gate at all**. A host that sets `allowed_types` to exclude `email` and expects anonymous login to refuse email-based logins gets exactly the opposite.

**Minimal fix:** in `PassportValueValidator::validate()`, add a second loop over `$payload->claims()->types()` that throws when a claim type is absent from `$allowedTypes` — mirroring the existing `in_array($type, $allowedTypes, true)` refusal at `:67`.

### S-2 — The denial-enabling agreement bug is NARROWED, not closed. The ledger's framing overstates it.
**Severity: security (denial-of-service), narrowed.** `agreeing()` (`SecureValueTraversal.php:522-539`) normalises the *comparison* and returns `$values[0]` raw. I confirmed empirically:

| appended second leaf | result |
|---|---|
| `victim@example.test` → `victim@Example.TEST` | **agrees** ✅ |
| `victim@example.test` → `victim@example.test.` | **agrees** ✅ |
| `victim@example.test` → `attacker@evil.test` | **REFUSED** ❌ |
| `Ada@example.test` → `ada@example.test` | **REFUSED** ❌ |

So the *choose* half of the invariant genuinely holds — no appended leaf can change which mailbox a login resolves, and putting the attacker's leaf first yields `email=NULL`, not their address. But the *deny* half is unchanged: **append any second value and the claim is dropped and the login refused.** Normalisation only removed the respelling sub-case, which was the weakest form of the attack — anyone able to append a `SecureValue` would simply append a different address. **This is a `verifiably-correct change to a comparison that was never the load-bearing defense**, and the ledger claim "an appended second SecureValue can neither choose nor deny" is **false as written**. The residual is only non-exploitable because `values` is authenticated Telegram output, not attacker input — a property of the transport, not of this check.

**Minimal fix (doc only, no behaviour change):** correct `SecureValueTraversal.php:496-505` to claim only that normalisation removes a *spelling* denial vector, not denial itself. Do **not** "fix" it by picking a winner — that would genuinely open impersonation.

### S-3 — NEW: `comparable()` is applied to phones too, contradicting the docblock's byte-exact promise.
**Severity: cosmetic / doc-vs-code.** `SecureValueTraversal.php:516-518` states *"PHONES are NOT normalised at all… a phone stays byte-exact on both sides."* False: `claims()` (`:183-184`) routes both lists through the same `agreeing()`, which calls `comparable()`. My probe: two phones `+1555@A.test` and `+1555@a.test` **agree**, returning `+1555@A.test`. Not exploitable (Telegram never sends an `@` in a phone), but a stated invariant that is not true.
**Minimal fix:** either give `agreeing()` a `$normalize` flag and pass `false` for phones, or correct the docblock.

### S-4 — Doc overclaim on the pages a host actually lands on.
**Severity: cosmetic-to-misleading.** `docs/usage/passport.md:26-46` is exemplary and honest — *"This is **identity-fields-only** Telegram Passport. It is not full Passport, and nothing below should be read as a claim that it is."* But upstream of it: `README.md:14` "Passport KYC", `docs/index.md:24` "End-to-end encrypted KYC", `docs/telegram-passport.md:3` naming *"Passports, Driver's Licenses, ID Cards"* with zero scoping — and `composer.json` `archive.exclude` drops `/docs`, so a `composer require` consumer gets the overclaim with **no** disclosure. `AGENTS.md` §"Known gaps / limitations" has **no passport entry at all** (verified by grep).
**Minimal fix:** add one scoping sentence to `README.md:14` and `docs/telegram-passport.md:3`, and a `AGENTS.md` known-gaps bullet.

### Verified clean (no defect)
- **Constant-time:** `PassportDecryptor.php:263` and `SessionFingerprint.php:77` both `hash_equals`. No bare `===` on secrets anywhere.
- **`SessionFingerprint::matches()` refuses blanks first** (`:73-75`) — closes the `hash_equals('','')===true` hole.
- **Zero regex:** `grep -F 'preg_'` over `src/Teleframe/Passport/` → exit 1, zero hits; phpstan scoped run `[OK]` with a verified working negative control.
- **Unconditional session binding** on both chains; `login()`'s `int $sessionUserId` is non-nullable.

---

## 3. Score: **74 / 100** (down from 82)

**What earned the points** — and these are real, not narrative: the MTProto claim channel is genuinely fixed *and* genuinely tested against the true wire shape; the type gate demonstrably fails closed under four constructed attacks; the crypto path is constant-time; the session binding is unconditional and unskippable by signature; the document-surface gap is now disclosed honestly and precisely; zero-regex holds mechanically.

**Why it fell 8 points.** The 82 rested on the ledger's assertion that the agreement check was fixed and on the doc surface being merely undocumented. Both are weaker than stated. The agreement fix is **cosmetic against the actual threat** (S-2) — it removes a respelling vector while leaving append-and-deny fully intact, so the invariant the ledger credits as closed is only half-closed. S-1 is a **new** finding not in the ledger at all: the host's own allow-list policy does not govern the claim channel, which is the one channel that can select a user on the anonymous path. And the honest disclosure, while genuinely present, is unreachable by anyone who read the README or installed via Composer.

This remains a defensible "identity-fields-only" claim. It is not, as the README invites a reader to believe, end-to-end KYC.

---

## 4. Undetermined

- Whether a real Telegram capture ever existed **outside** this repo — I did not search git history (read-only, and `git log -S` was out of scope).
- Whether a hostile `values` vector is reachable at all in deployment (depends on transport authenticity, which is outside `src/Teleframe/Passport/`).
- The `docs/…333/334 tests` doc figure — not verified; I ran only 2 test files.
- I did not read the four largest test files individually for fixture provenance; grep found no contradicting signal.
- **Unrelated observation:** the shared worktree changed under me mid-audit (`BackupCommand.php`, `TelegramVault.php` etc. dirty at start, a different set dirty at end). That is other lanes, not this audit — but a multi-lane tree is not a clean measurement surface. Also, untracked `a.txt`/`f.txt` (278KB/270KB TL dumps, containing `setSecureValueErrors`) sit at the repo root and would be a credential-scan/`archive.exclude` concern if ever committed. I did not touch them.
