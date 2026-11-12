Autonomous slice in the PHP repo /home/me/Documents/projects/teleframe (branch `main`; other agents work in the SAME worktree concurrently). Read AGENTS.md first and obey it: zero `preg_*` in `src/`, never hand-edit GENERATED artifacts, one test class per file.

## YOUR SLICE: close five verified defects in the Passport MTProto work (commit 068a8829)

You own EXACTLY: `src/Teleframe/Passport/`, `tests/Passport/` (existing files there ARE yours to edit now), and ONE new date-prefixed spec in `docs/superpowers/specs/`.
DO NOT touch `src/Laravel/`, `src/Teleframe/Store/`, `src/Teleframe/Notify/`, `src/Teleframe/App/`, `CHANGELOG.md`, `docs/`, `bin/`. DO NOT `git add -A`. DO NOT commit. DO NOT push. DO NOT run the full `composer verify` (the gate runs on GitLab).

An independent audit produced these findings. Each is quoted from the audit; VERIFY each against the code yourself before changing anything, and if you disagree with a finding, say so with evidence rather than implementing it blindly.

**F1 (HIGH). `src/Teleframe/Passport/EncryptedCredentials.php` class docblock and `PassportVerifiedClaims.php:36-56` claim an MTProto-shaped login "resolves exactly as it does on a Bot API one". It cannot.** The chain reads the sender at `PassportLoginService.php:428-441` via `$update['message']['from']['id']`, and throws on `$tgId <= 0` at `:284-289`. A real `updateNewMessage` carries `message.from_id` or a `from` OBJECT, never `message.from.id`, so the chain always refuses. The test helper manufactures the Bot-API sender onto an MTProto frame and admits it (`tests/Passport/MtprotoPassportClaimsTest.php:436-439`). Fix: make the docblocks state what is true (the CLAIM channel is read; the login chain's sender edge is still Bot-API-shaped), and add the real coordinate(s) a pure MTProto update carries — check the generated schema for the correct field (`grep -r "from_id" src/Schema/Generated | head`) and support it if it is unambiguous, refusing loudly if it is not.

**F2 (MEDIUM). `SecureValueTraversal::visitPlainData()` — the §7 type gate is FAIL-OPEN.** `$allowed = $typeName === null || ...`, while `visit()` only requires a non-null `type` FIELD. A node whose `_` is neither a known class nor a `*Data` class yields `constructorOf() === null`, the gate is skipped, and a `plain_data` is read off a value the docblock says must not become an identity. The Bot API side has no such hole because `$element['type']` is a plain string. Fix: fail CLOSED — an unrecognised type must not produce a claim.

**F3 (MEDIUM). Same method — the constructor-less fallback covers email only.** `if ($leaf === null || $leaf === 'securePlainEmail')` returns early, so a phone-only constructor-less leaf is dropped, contradicting the method's own docblock. Fix so the fallback is symmetric, and pin it with a test.

**F4 (MEDIUM). `agreeing()` is byte-exact and accumulates across the WHOLE `values` vector.** Two emails differing only in case or a trailing dot kill the claim, and both the field-mode chain and the anonymous login are then refused. The append-a-second-leaf attack it blocks is real and correctly mirrored from the Bot API side. Decide deliberately: normalise (case-fold the domain, strip a trailing dot — the standard normalisation, and say why it is safe) or keep byte-exact. Either way, add a test that probes the false-negative surface, and record the decision and its risk in the docblock. Do not silently loosen a security comparison to raise availability.

**F5 (MEDIUM). `EncryptedCredentials::sentValuesAction()` / `updateCarriesCredentials()` — the security predicate is incomplete in BOTH directions.** (a) A constructor-less action carrying `credentials` + `values` is accepted purely on key presence — reintroducing the class's own "A COORDINATE THAT LOOKS RIGHT AND IS NOT" warning inside the predicate that guards the 5cbbde5b refusal. (b) An MTProto-shaped update carrying `credentials` but no `values` key is not recognised at all, so `handleUpdate()` returns null and the loud session refusal never fires. Fix (a) to require the constructor; fix (b) so a credential-bearing update still reaches the refusal. The docblock's claim that "the three documented coordinates cannot exist twice and drift" is then about a list that actually covers the cases.

## Non-negotiables
- The account-takeover fix from `5cbbde5b` must still hold: a nullable session id must NEVER skip the nonce/session comparison. The new MTProto coordinate must route THROUGH that refusal, not around it.
- A field-mode login on a shape that yields NO claim must still be REFUSED loudly, never silently downgraded.
- Never log or echo a credential value.

## Definition of done (run these, report the output)
1. `php -l` clean on everything you touch.
2. `vendor/bin/phpunit tests/Passport/` green.
3. `vendor/bin/phpstan analyse --level=5 src/Teleframe/Passport/` → `[OK] No errors`.
4. `grep -rn 'preg_' src/Teleframe/Passport/` → no NEW hits.
5. `php bin/standalone-smoke.php` still exits 0.
6. **Falsify each fix**: for F2, feed a node with a bogus `_` and confirm no claim comes out; for F3, confirm the phone-only leaf is now read; for F4, confirm your chosen normalisation does not let a genuinely different address through; for F5, confirm a constructor-less credential action is now REFUSED and a `values`-less credential update still reaches the session refusal. Report the counts.
7. For every docblock you change, quote the before/after in your report.

Report concisely: per-finding verdict (AGREE/DISAGREE + why), the change made, the falsification counts, test output, and any finding you could not close and exactly why.

I'll start by reading AGENTS.md and understanding the Passport code.

Now let me verify each finding empirically before changing anything.

Now F2, F3, F4 in `SecureValueTraversal`:

Now F4 — the `agreeing()` normalisation decision:

Now F5 — `sentValuesAction`:

Now the `fromUpdate` comment and the class docblock (F1 + F5(b) doc accuracy):

Now F1 — a single-sourced sender resolver plus the two call sites:

Now wire both call sites to it:

Now the tests for F2, F3, F4:

Now the F5 tests in `EncryptedCredentialsTest`:

Now F1 — the intake's action coordinate and the test fixture:

Now the test fixture — removing the manufactured Bot-API sender:

The F2 fix exposed an invalid wire spelling in the existing fixture (`type` written as a bare string, not a TL box). Fixing the fixture per the polarity rule:

Now the full Passport suite plus the whole test suite to check for cross-suite breakage:

The one failure is my probe's own bad case — it changed the local part's case, which my documented decision refuses. Correcting the probe:

Now the spec:

All five closed. Nothing committed, nothing pushed, no `git add`.

## Per-finding verdicts

**F1 — AGREE, with one mechanism correction.** Verified against `api_full.tl:121/122`: a real `Message`/`messageService` has `from_id:flags.8?Peer` and **no `from` field at all** — `from` is the Bot API `User`. The chain read only `message.from.id`, so every genuine MTProto login died at `$tgId <= 0`, and the 068a8829 test was green only because its fixture had `'message' => ['from' => ['id' => …]]` manufactured onto an MTProto frame. *Correction to the audit:* for the **array** spelling a bogus `_` still returns a name, so that was not the fail-open — a type node with **no** `_`, or one that is not a TL box, was (that's F2). Change: new `src/Teleframe/Passport/SenderUserId.php` reads `message.from_id` / `messageService.from_id` **by the `peerUser` constructor** (`peerChat`/`peerChannel`/unnamed → 0, i.e. the MTProto spelling of the existing `sender_chat` refusal), single-sourced for both chains (each private method is now a one-line delegate). Scope judgment flagged in the spec: I also made the intake read `message.action`, because that is the only place a real `updateNewMessage` puts the action — without it the sender fix is unreachable from a pure frame. Gated exactly like the other three arms.

**F2 — AGREE.** `$typeName === null` was permission. Now the type must be positively one of the two §7 types, and the leaf's own constructor must be one of the two §6 leaves. This **caught a fixture bug**: `MtprotoAction::valueToWire()` wrote `type` as a bare string (not a TL box) and the fail-open gate had been accepting it; per the polarity rule I fixed the fixture, not the gate.

**F3 — AGREE.** The early `return` on the email branch dropped a phone-only constructor-less leaf. Both §6 fields are now read under the same condition; a leaf carrying both goes to two lists with two agreement rules, never merged.

**F4 — AGREE; the fix is a deliberate decision, not a tightening-by-accident.** Byte-exact was not just strict, it was **denial-enabling**: anyone appending a second `SecureValue` could unlogin a victim by respelling the domain. Decision: normalise the **comparison** (domain `strtolower` per RFC 4343, one trailing dot stripped), return the **first raw value byte-for-byte**; local part byte-exact (case-sensitive, RFC 5321 §2.4); phones never normalised. Not a loosening: on agreement the first value wins unchanged (an appended leaf can never *choose*), on disagreement the claim is still dropped (can never *deny*). Residual risk (provider-specific local-part case rules) and where to add them (`comparable()`, never the resolver) are in the docblock.

**F5 — AGREE on both directions.** (a) constructor-less action accepted on key presence → now requires `_ === messageActionSecureValuesSentMe` on all three coordinates. (b) `values`-less credential action unrecognised → `handleUpdate()` returned null and the 5cbbde5b refusal never fired; the `values` key is no longer required, and its absence now means *no claim* (loud `require_verified` refusal), not *no credentials*. Both new coordinates land on the same unbound-session refusal — asserted.

## Falsification counts (`probe/falsify.php`: **39 passed, 0 failed**)

- **F2** — 6 hostile shapes → **0 leaked claims** (bogus name, no constructor, bare string, int, empty ctor, document type); control still claims.
- **F3** — 2/2 constructor-less leaves read (email *and* phone); 1 third-constructor leaf refused.
- **F4** — 4 same-mailbox spellings agree (first raw returned in all 4); 7 genuinely-different pairs refused → **over-merge 0/7**; appended leaf can neither choose nor deny; 1/1 identical phones agree, 1/1 differing phone refused.
- **F5** — 2/2 constructor-less actions refused (both coordinates); values-less action recognised with `types() === []`; end-to-end it throws *"no session is bound"* unbound, and *"no Telegram-verified field"* bound with **zero** users-table lookups; foreign action and non-object credentials still refused/quiet.
- **F1** — 2 accepted spellings (wire + DTO `peerUser`) + Bot API path; **4 refused** (`peerChat`, `peerChannel`, no constructor, bare string); `peerChat` refused loudly through the real chain on both the authenticated and anonymous side.

## Gates

`php -l` clean on all 10 files touched · `vendor/bin/phpunit tests/Passport/` → **OK (366 tests, 1597 assertions)** · `phpstan --level=5 src/Teleframe/Passport/` → **[OK] No errors** · `grep -rn 'preg_' src/Teleframe/Passport/` → **no hits** · `php bin/standalone-smoke.php` → **exit 0**. Full suite: 2818 tests, 3 failures — all in `tests/Store`/`StoreVaultDaemonCoverageTest` temporal-schedule suites (another agent's dirty `src/Laravel/config/*`), none in Passport.

## Docblock before/after (quote)

1. `EncryptedCredentials` class doc — **before**: "So the intake reads them from there and the field-mode login on an MTProto-shaped response resolves exactly as it does on a Bot API one." → **after**: new section `══ WHAT "THE SAME CLAIM, THE SAME LOGIN" ACTUALLY MEANS ══` naming both sender spellings, stating the old sentence "was not true", and narrowing the remaining claim to the four action coordinates.
2. `PassportVerifiedClaims:36-56` — **before**: "a field-mode login on an MTProto-shaped response resolves exactly as it does on a Bot API one, and the rest of the module is unchanged" → **after**: "resolves through the same claim-based path a Bot API one does … What the claim alone does NOT deliver …: the login chain has a SECOND edge, the sender's telegram user id … `message.from.id` … `message.from_id` as a `peerUser` Peer".
3. `SecureValueTraversal` header — **before** `══ THE TWO RULES THAT ARE REFUSALS, NOT FALLBACKS ══` + the type bullet ending "…must not become an identity" → **after** three rules, adding "The gate FAILS CLOSED: a type this class cannot NAME is refused, never treated as permission" and the normalisation clause.
4. `agreeing()` — **before** a 6-line `!==` loop with "The single agreed value, or null. Two that DISAGREE name no value at all" → **after** a decision table (domain folded / one dot stripped / local part byte-exact / no-`@` byte-exact / phones untouched), "WHY THIS DOES NOT WEAKEN THE CHECK IT GUARDS", and the RESIDUAL RISK paragraph.
5. `visitPlainData()` — **before** `$allowed = $typeName === null || $typeName === …` → **after** "FAIL CLOSED, in both directions, and deliberately", with both failure directions and the symmetry rule named.
6. `sentValuesAction()` — **before** "accepted only when it is THIS constructor (by `_`), or when it carries no constructor at all and has both documented fields" → **after** "accepted ONLY when it IS this constructor … key presence was standing in for identity", plus "a credential-bearing update must always REACH that refusal".
7. `updateCarriesCredentials()` — **before** (no completeness note) → **after** "The predicate is INCOMPLETE-BY-CONSTRUCTION unless every arm is complete, and both directions of that were wrong in the first revision".

Spec: `docs/superpowers/specs/2026-09-27-passport-mtproto-defect-closure-f1-f5.md`.

**Not closed:** `docs/usage/passport.md` and `docs/reference/telegram-passport-official.md` are dirty in this worktree and outside my slice — they may still carry the old "resolves exactly as a Bot API one" prose and need reconciling by their owner. `bin/standalone-smoke.php` was not extended for `SenderUserId` (not mine); the class is plain-PHP constructible by construction.
