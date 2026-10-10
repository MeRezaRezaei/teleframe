# 2026-09-27 — The MTProto `SecureValue` claim traversal (goal V1.5)

**Status:** implemented. **Slice owner:** the `src/Teleframe/Passport/` claim
channel. **Not:** a live Telegram run — see *Honest limits* at the end.

## The gap this closes

`PassportVerifiedClaims` read exactly ONE of the two places Telegram puts a
verified identity, and documented the other as an absent traversal:

> **The Bot API `EncryptedPassportElement` plaintext, and only that.** … The
> MTProto `plain_data` values live on a `values: Vector<SecureValue>` sibling
> of the `SecureCredentialsEncrypted`, i.e. they are part of the full
> `SecureValue` traversal (`front_side`, `reverse_side`, `selfie`,
> `translation`, `files`, nested `SecureData.data`) that this package documents
> as ABSENT. … the MTProto shape is handled HONESTLY — it yields no claim, so a
> field-mode login on an MTProto-shaped update is REFUSED loudly rather than
> resolved from a value nobody vouched for. **When the `SecureValue` surface is
> implemented, this class gains a second named constructor; nothing else has to
> change.**

The docblock also named the refusal it would accept instead: *"a code path no
fixture exercises, which is how the current defect shipped green."* So the work
is not only the traversal — it is a traversal with a fixture that can fail.

## The coordinate, pinned from the schema (not from prose)

`src/Schema/schema/sources/api.tl:1190` (and `:167`):

```
secureValue#187fa0ca flags:# type:SecureValueType
    data:flags.0?SecureData front_side:flags.1?SecureFile reverse_side:flags.2?SecureFile
    selfie:flags.3?SecureFile translation:flags.6?Vector<SecureFile>
    files:flags.4?Vector<SecureFile> plain_data:flags.5?SecurePlainData hash:bytes = SecureValue;
securePlainEmail#21ec5a5f  email:string = SecurePlainData;
securePlainPhone#7d6099dd  phone:string = SecurePlainData;
messageActionSecureValuesSentMe#1b287353 values:Vector<SecureValue>
    credentials:SecureCredentialsEncrypted = MessageAction;
```

§1 of the vendored reference says the MTProto result arrives as `updateNewMessage`
→ `messageService` → `messageActionSecureValuesSentMe`. That is the only
coordinate read, and the fixture is a real
`Schema\Generated\Data\Types\MessageActionSecureValuesSentMeData`.

## The traversal, in three lines

1. `SecureValueTraversal::fromValues($values)` walks every `SecureValue`: the
   unconditional `type`, the nested `data` (`SecureData`, counted, never
   decrypted), the three single-file branches `front_side` / `reverse_side` /
   `selfie`, the two file vectors `translation` / `files`, and `plain_data` —
   recording each branch it reaches in `branchesVisited()`.
2. A `plain_data` leaf yields a claim only when the value's `type` is
   `secureValueTypeEmail` / `secureValueTypePhone` (§7's table) and the leaf is
   a `securePlainEmail` / `securePlainPhone`; two leaves that disagree yield
   NO claim, exactly as on the Bot API element list.
3. `PassportVerifiedClaims::fromSecureValues()` hands the result to the SAME
   value object `fromPassportData()` produces, so `PassportPayload`, the
   resolvers and the provenance recorder cannot tell the two shapes apart.

Both spellings are read by one rule: the raw wire arrays (`plain_data`,
`front_side`, the constructor in `_`) and the generated DTOs
(`SecureValueData::$plainData`, `SecurePlainEmailData::$email`, …, the
constructor recovered from the class name). The generated artifacts are read,
never edited.

## What was wired

| Change | Why |
| --- | --- |
| `EncryptedCredentials::fromUpdate()` reads the action's `values` sibling | the intake is the one class whose job is "what did this update carry" |
| `EncryptedCredentials::updateCarriesCredentials()` (new) | one coordinate list, so `PassportLoginService::handleUpdate()` can no longer answer "not my update" for a credential-bearing MTProto update and skip its no-session refusal |
| `PassportLoginService::handleUpdate()` uses it | see the security note below |
| `PassportVerifiedClaims::fromSecureValues()` / `fromClaimValues()` | the "second named constructor" the old docblock promised |

## The two properties that did not move

**A nullable session id never skips the comparison.** `handleUpdate()` is the
entry point that decides whether an update with credentials and no bound
session is refused loudly or quietly ignored. Its coordinate list only knew the
Bot API and root shapes, so an MTProto-shaped update — a NEW way to carry
credentials into this module — would have returned `null` and never reached the
refusal. The list now comes from the intake, so the new claim channel cannot
become a new way to skip the check.

**A shape with no claim is still refused, never downgraded.** A document-only
`values` list yields `none()`; `require_verified` refuses, and with it off the
claim resolver resolves nothing and the chain refuses. Nothing falls back onto
another coordinate.

## Falsification (each mutant reverted; suite restored green after each)

| Mutant | Result |
| --- | --- |
| the traversal collects no claim | 1 error, 6 failures |
| `plain_data` on ANY type is read (§7 permission dropped) | 1 failure |
| two disagreeing leaves pick a winner | 1 failure |
| the file branches are not visited | 1 failure |
| a node with no `type` counts as a value | 1 failure |
| `handleUpdate`'s null-session refusal removed | 4 errors |
| BOTH the null-session refusal and the comparison's null-skip removed | 4 errors |

One mutant survived: making the comparison `if ($sessionUserId !== null && …)`
on its own. It is an **equivalent mutant** — `login()` takes a non-nullable
`int`, so null is unreachable there, and the boundary refusal (row 6) plus the
comparison (row 7) each independently fail the suite. Only removing both kills
it, and the suite fails.

## Honest limits

- **The fixtures are spec-derived, which defends against OUR misreading, not
  against Telegram's.** Every payload is built from `docs/reference/
  telegram-passport-official.md` and the committed `api.tl` / generated schema
  types. That is the strongest guarantee available without credentials, and it
  is strictly a guard against a re-plumb repeating the coordinate mistake of
  f174e833 — it is NOT evidence that Telegram sends what we believe it sends.
- **No live run exists.** Nothing here has been executed against real Telegram
  data. A live gate (`teleframe:login` against a real bot) has never been run
  for this path and remains opt-in.
- **The traversal COUNTS, it does not decrypt.** `SecureData.data` is still an
  opaque AES payload and files are still ciphertext; `getFile` download and
  `PersonalDetails` / `IdDocumentData` / `ResidentialAddress` modelling remain
  absent. What changed is that the tree is walked, and its `plain_data` leaves
  are read — nothing more.
- **The login chain is still Bot-API-shaped at the edges.** The sender telegram
  id is read from `message.from.id`, which a pure MTProto update does not have,
  so the chain tests here carry that field explicitly. Reading the id off the
  MTProto peer is a separate piece of work and is not in this slice.
- The reference's own checklist entry for the MTProto claim channel is still
  marked unimplemented; this spec does not edit
  `docs/reference/telegram-passport-official.md` (not in this slice), so it now
  understates what the code does.
