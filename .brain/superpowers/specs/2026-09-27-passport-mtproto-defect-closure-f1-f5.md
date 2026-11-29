# Passport MTProto defects F1–F5 — closure spec

**Date:** 2026-09-27
**Slice:** `src/Teleframe/Passport/`, `tests/Passport/`
**Origin:** an independent audit of commit `068a8829` ("the MTProto SecureValue
traversal, so Passport login is not Bot-API-only"), which reported five
verified defects. This spec records what each one actually was, what was
changed, what was decided rather than "fixed", and what the change does NOT
claim.

Standing rules this slice obeys (AGENTS.md): zero `preg_*` in `src/`; generated
artifacts read, never edited; one test class per file; session strings are
credentials; a field-mode login on a shape that yields no claim is refused
loudly, never downgraded.

---

## F1 (HIGH) — the docblock claimed a login that could not happen

### What the audit said, and what is true

**AGREE, on the substance.** The chain read the sender at
`PassportLoginService::resolveSenderTgId()` from `$update['message']['from']['id']`
and threw at `$tgId <= 0`. The two docblocks
(`EncryptedCredentials`, `PassportVerifiedClaims:36-56`) claimed a field-mode
login on an MTProto-shaped response "resolves exactly as it does on a Bot API
one". It could not: **a real `updateNewMessage` has no `message.from` field at
all.** Verified against the vendored TL (`src/Schema/schema/sources/api_full.tl`):

```
api.tl:121  message#7600b9d3      … from_id:flags.8?Peer …
api.tl:122  messageService#7a800e0a … from_id:flags.8?Peer peer_id:Peer … action:MessageAction
api.tl:167  messageActionSecureValuesSentMe#1b287353 values:Vector<SecureValue> credentials:SecureCredentialsEncrypted
```

`from` is the Bot API `Message.from` (`User`). The MTProto sender is
`from_id`, a `Peer`, and **only `peerUser#59511722 user_id:long` names a user
at all** — `peerChat` is a chat (the MTProto spelling of the `sender_chat` this
module refuses) and `peerChannel` is a broadcast. The generated DTOs agree
(`MessageData::$fromId`, `MessageServiceData::$fromId`, both
`?TlPeerAbstractData`; `PeerUserData::$userId`).

So every genuine MTProto-shaped login was refused at the sender, and the
traversal commit's own end-to-end test was green only because
`MtprotoPassportClaimsTest::update()` manufactured `'message' => ['from' =>
['id' => 1724372757]]` — the Bot API spelling bolted onto an MTProto frame, a
shape no Telegram client can produce. The audit's description of the mechanism
is right; the coordinate list is the one verified here.

**Correction to the audit's mechanism note.** The audit wrote that a node whose
`_` is "neither a known class nor a `*Data` class" yields
`constructorOf() === null`. For the ARRAY spelling that is not quite it — an
array with a bogus `_` string still returns that string, so the gate fired and
the claim was refused. The genuine fail-open (F2) is a type node with **no**
`_` at all, or one that is not a TL box. See F2.

### The change

1. **New `SenderUserId`** (`src/Teleframe/Passport/SenderUserId.php`) — one
   static reader, `resolve(array $update): int`, called by BOTH login chains.
   Two copies of a security predicate is the drift failure this module keeps
   paying for, so the reader is single-sourced and each chain's private method
   is a one-line delegate.
   * Bot API `message.from.id` first (unchanged, still the shipped coordinate).
   * Then `message.from_id` / `messageService.from_id` /
     `message_service.from_id`, each read as a `Peer` **by its constructor**:
     `peerUser` → `user_id`; `peerChat` / `peerChannel` / a Peer with no
     constructor → 0. The generated DTO spelling (`PeerUserData` → `peerUser`)
     goes through the same rule.
   * An id is an int or a digit string; 0, negative, floats, `"12abc"` and
     booleans are all 0. Coordinates are tried in a stated order, so the answer
     does not depend on which key a host populated last.
2. **The action coordinate is read from `message.action` as well** — the one
   place a real `updateNewMessage` puts it, because `message` is a `Message`
   VARIANT and `action:MessageAction` belongs to its `messageService` member.
   Without this the sender fix would be reachable only from a host-adapted
   frame, and the "pure MTProto update" claim would still be false.
   **This is a scope judgment, stated here so a reviewer can reverse it:** the
   audit flagged the *sender* edge, not the action edge. The arm is gated
   exactly as the other three (constructor must be
   `messageActionSecureValuesSentMe`, `credentials` must be an object), and it
   changes no route around the session refusal — every accepted shape still
   lands on the 5cbbde5b check.
3. **The test fixture stopped manufacturing the Bot API sender.** Its `message`
   is now a real `messageService`: `_`, `id`, `from_id` as a generated
   `PeerUserData`, `peer_id`, `date`, `action`. The positive control asserts
   `LoginResult::$tgUserId === SENDER_TG_ID`, so the sender demonstrably came
   from the MTProto coordinate.
4. **Both docblocks now state what is true**, including what is still not
   claimed (only four action coordinates; only an action that names itself).

### The falsification

`tests/Passport/SenderUserIdTest.php` (9 tests) and four new tests in
`MtprotoPassportClaimsTest`. Probe: 2 accepted spellings, 4 refused
(`peerChat`, `peerChannel`, no constructor, a bare string), plus the Bot API
path and the documented order. A `peerChat` sender is refused LOUDLY through
the real chain on both the authenticated and the anonymous side.

---

## F2 (MEDIUM) — the §7 type gate was FAIL-OPEN

**AGREE.** `$allowed = $typeName === null || …` treated "this class cannot name
this node" as PERMISSION, and `visit()` only requires a non-null `type` FIELD.
A node whose `type` carried no constructor — or was not a `SecureValueType` box
at all — skipped the gate and had its `plain_data` read. The Bot API side has
no equivalent hole because `$element['type']` IS a string: there "unreadable"
and "not a claim type" are the same test. Here they are two tests, and only the
second is a refusal.

**The change:** `$typeName` must be positively one of
`secureValueTypeEmail` / `secureValueTypePhone`. The leaf's own constructor is
now checked too: a leaf naming a THIRD constructor is not read (this is
stricter than before and already true in effect for `secureData`).

**The falsification, and what it caught.** 6 hostile shapes produce 0 claims:
bogus constructor name, no constructor, bare string, int, empty constructor
string, and the §7 document-type case. The control (a real
`secureValueTypeEmail`) still yields its claim. The walk is unchanged
otherwise: an unnamed-type value is still counted and its `plain_data` branch
still recorded as visited, so a test can tell "refused the claim" from "never
reached the branch".

**It caught a real fixture bug.** `MtprotoAction::valueToWire()` wrote
`type` as a BARE STRING (`'type' => 'secureValueTypeEmail'`), which is not how
Telegram writes a `SecureValueType` — it is a boxed TL type. The fail-open gate
had been accepting it. By the repo's polarity rule (where the spec and the
implementation disagree, the FIXTURE is right) the fixture was corrected to
`['_' => 'secureValueTypeEmail']`, not the gate loosened.

---

## F3 (MEDIUM) — the constructor-less fallback covered email only

**AGREE.** `if ($leaf === null || $leaf === 'securePlainEmail') { … return; }`
returned early, so a constructor-less leaf carrying a `phone` was dropped while
one carrying an `email` was read — a shape-dependent claim, the opposite of a
rule, and a contradiction of the method's own docblock.

**The change:** both §6 fields are read under the same condition
(`$leaf === null || $leaf === securePlainEmail` for the email, and
`|| $leaf === securePlainPhone` for the phone). A constructor-less leaf carrying
both yields both — into two lists with two independent agreement rules, exactly
as two elements of the Bot API list would, never merged into one value.

**The falsification:** 2 of 2 constructor-less leaves read (email and phone),
1 leaf naming a third constructor refused.

---

## F4 (MEDIUM) — `agreeing()` was byte-exact, and that is a decision

**AGREE on the surface; the fix is a DELIBERATE DECISION, recorded here.**

The surface: two emails differing only in domain case or a trailing dot killed
the claim, and both the field-mode chain and the anonymous login were then
refused. Byte-exact is not merely strict here, it is **denial-enabling**:
anyone able to append a second `SecureValue` could make a victim unloginable by
respelling the domain, without touching the identity at all.

### Decision: NORMALISE the comparison; return the first RAW value.

| part | rule | why |
| --- | --- | --- |
| domain (after the LAST `@`) | `strtolower` | a domain is case-insensitive by DNS (RFC 4343): `Example.TEST` and `example.test` are one domain and one mailbox |
| domain | ONE trailing dot stripped | `example.test.` is the same name written rooted (FQDN), not a different name |
| local part | byte-exact, NEVER case-folded | the local part is case-SENSITIVE (RFC 5321 §2.4); `Ada@` and `ada@` are two strings the standard does not license calling one mailbox |
| a value with no `@` | byte-exact | a malformed address cannot normalise itself into agreement |
| phones | byte-exact, no normalisation at all | `+1 555 123 4567` is a different string and is refused |

**Why this is not a loosening of a security comparison.** The rule `agreeing()`
exists to enforce is that a second `SecureValue` must not CHOOSE the identity a
login resolves. On agreement the **first raw value is returned unchanged**, so an
appended leaf can never change which mailbox a login resolves to — the
appender gains nothing. On disagreement the claim is still dropped and the login
still refused, so the append-to-deny attack is still refused. The change
therefore removes a denial surface without opening an impersonation surface.

**Residual risk, stated rather than hidden.** The decision assumes the folded
spellings really are one mailbox — a fact about DNS and RFC 5321, not a guess
about a provider. If a deployment ever needs provider-specific case rules (some
mail systems treat the local part as case-insensitive), the place to add them is
`SecureValueTraversal::comparable()`, deliberately, keeping "first value wins,
never merged" — never inside the identity resolver, which must keep comparing
what Telegram actually sent.

**The falsification, both directions.** 4 same-mailbox spellings agree, and in
every case the returned value is the FIRST RAW value byte for byte. 7
genuinely-different pairs are refused: different domain, different local part,
local-part case difference, two trailing dots, a different TLD, a no-`@` value
differing in case, and a dot in the middle of the domain. **Over-merge count:
0 of 7.** The attack is re-pinned against the new comparison: an appended leaf
that normalises the same way does not get to choose (`victim@example.test` is
returned), and one that does not still kills the claim. Two identical phones
still agree; a phone is never normalised.

---

## F5 (MEDIUM) — the security predicate was incomplete in BOTH directions

**AGREE on both.** The predicate behind the 5cbbde5b refusal
(`updateCarriesCredentials()`, asked by `handleUpdate()` before the unbound
session check) was:

* **(a) FAIL-OPEN** — an action with no constructor but with `credentials` +
  `values` keys was accepted on key presence alone. That is the module's own
  "a coordinate that looks right and is not" defect sitting inside the
  predicate that guards the takeover fix. `peerUser` is the standing proof that
  a bag of keys can be a channel, a chat or a bot.
* **(b) FAIL-CLOSED ON THE WRONG THING** — an update whose action carried
  `credentials` but no `values` KEY was not recognised at all:
  `updateCarriesCredentials()` returned false, `handleUpdate()` returned null,
  and the unbound-session refusal never fired. A silent path around the fix.

**The change.** An action counts only when `_ === messageActionSecureValuesSentMe`;
no constructor → no action, on all three coordinates. The `values` key is no
longer required, and its absence is the §6 rule rather than a malformed shape:
`fromUpdate()` hands on `PassportVerifiedClaims::none()`, so the claim-based
login is refused loudly. The returned action is re-shaped to the two documented
fields. A credential-bearing update therefore ALWAYS meets the refusal below it,
whatever shape it arrived in.

**The falsification.** A constructor-less action carries nothing and yields no
credentials, on both `$update['messageService']['action']` and
`$update['action']`. A `values`-less credential action IS recognised, yields
credentials, and carries `types() === []`; end to end, `handleUpdate()` with no
bound session throws the "no session is bound" refusal, and with a bound
session the chain throws "no Telegram-verified field" having consulted no users
table. A foreign `MessageAction` with the same two keys is still refused, and a
non-object `credentials` is quiet rather than a throw.

### Non-negotiables, re-checked

* **The 5cbbde5b fix still holds.** `handleUpdate($update, ?int $sessionUserId)`
  refuses a null session id BEFORE `login()`, and `login()` is non-nullable, so
  a comparison that can be absent cannot be reached. The new `message.action`
  coordinate and the new `values`-less arm both land on that same refusal — a
  test asserts the refusal fires for the values-less action, and the pre-existing
  "another session's nonce is refused" test is unchanged and green.
* **A field-mode login on a shape that yields no claim is still refused
  loudly** — no claim → `require_verified` refusal, no users-table lookup.
  Asserted for the claimless MTProto shape and for the values-less shape.
* **No credential value is logged or echoed.** `SenderUserId` reads an
  identifier, not personal data; the traversal and the intake are unchanged in
  that respect, and the new tests assert refusal messages do not contain the
  address.

---

## Not closed / not claimed

* **`docs/` prose and `CHANGELOG.md` are another agent's slice** (they are dirty
  in this worktree). The docblock changes above are the in-code half of the
  truth-statement F1 asked for; `docs/usage/passport.md` and
  `docs/reference/telegram-passport-official.md` may still describe the old
  "resolves exactly as a Bot API one" claim and should be reconciled by whoever
  owns those files.
* **`bin/standalone-smoke.php` was not extended** for `SenderUserId` (not this
  slice). The class is plain-PHP constructible by construction — a private
  constructor, one static method, no container, config or filesystem — and the
  gate still exits 0.
* **The intake does not read every spelling a host might invent.** Only
  `message.action`, `messageService.action`, `message_service.action` and
  `action`, and only an action that names itself. That is a stated boundary, not
  coverage.
