READ-ONLY INVESTIGATION — unblocking the Passport element-hash Critical in /home/me/Documents/projects/teleframe on branch main.

⚠️ SHARED TREE, ~20 agents. **YOU MUST NOT EDIT, CREATE, OR DELETE ANY FILE IN THE REPO.** No commits, no staging, no `git add`, no edits of any kind. Your ONLY writable output is `/tmp/`. This is a read-only investigation.
Bound EVERY command `timeout -k 5 <secs> <cmd>` (10-180s); exit 124 is a named failure.
⚠️ AN UPSTREAM FAILURE MAY KILL YOU MID-RUN. That is not a reason to stop early — write your findings to `/tmp/passport-hash-finding.md` INCREMENTALLY as you establish them, so partial work survives.

=== WHY THIS EXISTS ===
Telegram Passport is a BOT API feature. The module at `src/Teleframe/Passport/` **never verifies the per-element `hash`** Telegram specifies. The consequence: an attacker who knows a real bot's PUBLIC key — which `requestPassport` publishes BY DESIGN in the handshake — can forge a `PassportData` claim naming an existing user and log in as them. That is a live Critical.

Commit `91d0b45e` added the cheap floor: anonymous login is refused unless `bot_id != 0` and `bot_username` is non-empty. But the commit message is explicit that this is a **reduction in exposure, NOT a fix**, because a configured bot satisfies that gate without authenticating the claim.

=== WHY IT WAS PARKED, AND WHAT YOU ARE RESOLVING ===
The blocker was recorded as: *"the vendored `botapi-spec.json` documents `EncryptedPassportElement.hash` only as 'Base64-encoded element hash for using in PassportElementErrorUnspecified', and the shipped spec carries NO per-element `secret`, so the byte layout needed to re-derive the hash cannot be read from this repo."*

That conclusion was drawn from THIS repo alone. It is exactly the kind of question that has an answer online, and answering it is the whole task.

=== YOUR TASK ===
Establish, with CITED PRIMARY SOURCES, the exact byte layout Telegram uses for `EncryptedPassportElement.hash`, and determine whether this repo can compute it.

INVESTIGATE, in this order:
1. **Telegram's own API documentation** for Passport (`core.telegram.org/api/passport`). The `EncryptedPassportElement` fields and the documented `data_check` / element `hash` construction. Fetch the page.
2. **Official client source**, which is where the algorithm actually lives:
   - `tdlib` / `telegram-bot-api` (both are Telegram's, both public on GitHub) — look for the Passport element hash / `data_check` computation.
   - Telethon and/or GramJS (both reimplement it faithfully and are widely read).
3. **Cross-check at least TWO independent implementations** against each other. If they agree on the byte layout, say so and cite both. If they DISAGREE, that is a critical finding — say so and show both.

ANSWER THESE SPECIFIC QUESTIONS:
- What exactly is hashed? The concatenation of `bot_id`, `type`, `value`, `bot_token` — in WHAT ORDER, with WHAT separators, and in WHAT character encoding (UTF-8? raw bytes?).
- What is the output encoding of `hash` — hex, base64, base64url? With padding? Which of these matters for byte-exact comparison.
- Is the hash computed over the PLAINTEXT `value`, or over the BASE64-DECODED value? This is the single most common implementation error and the repo's `EncryptedPassportElement` carries values as strings — say precisely which one is correct.
- Is `bot_id` stringified as decimal, and is `bot_token` the raw token string?
- Does Telegram include any field this repo's `EncryptedPassportElement` does not carry — i.e. is there a field the hash needs which the repo has no home for? If so, name it.

=== CONSTRAINTS
- Do NOT guess. If you cannot establish a field from at least two independent sources, mark it UNDETERMINED and say what would settle it. An invented precise-looking recipe would corrupt a security control, which is far worse than an honest gap.
- Quote the source lines you rely on, with URLs and, for source code, file:line.
- Explicitly state whether the repo CAN compute the hash with its CURRENT data, or whether it needs a new input plumbed in.

=== OUTPUT ===
Write `/tmp/passport-hash-finding.md` containing:
- A byte-exact construction recipe, or an explicit statement of which parts are UNDETERMINED.
- The cited primary sources with URLs and file:line.
- The cross-implementation agreement/disagreement finding.
- Your answer to each specific question above.
- The verdict: can this repo compute it today, yes or no, and if no, exactly what is missing.
Then report that same content.

Do NOT commit. Do NOT edit the repo.

I'll start by reading the local repo state and the vendored spec, then hit the primary sources.

Vendored spec confirmed to lack any per-element `secret`/`data_check`. Now to primary sources.

Key doc retrieved. Writing findings incrementally before going further.

`gh` is authenticated. Now to the actual source code — GitHub code search across Telegram's own clients and two independent implementations.

Code search works. Now hunting the actual hash construction across implementations.

TDLib is user-side (encrypts, doesn't mint the bot-facing hash). Let me check the TL scheme and find the actual doc page.

Rate-limited on code search; I'll fetch primary docs and clone the official repos to read locally instead.

Important: `help.getPassportElementHashes` does **not** exist in current tdlib layer. Let me check the Bot API dump for the Passport section and find the manual's current URL.

Found the real manual at `/passport`. Now the validation section — the core question.

The `/passport` manual covers decryption but contains **no** `data_check`. Let me check the archived version that did, plus implementations.

Let me check the Telegram Passport SDKs and third-party implementations — the most likely home of the `data_check` recipe.

Two well-known reference implementations in that list: `staugur/passportd` and `TelegramWebApp`. Let me read both.

Note: most of those hits are the Telegram **Login Widget** (`data_check_string`), a different feature. `Dave93/managers` has an actual Passport module.

`help.getPassportElementHashes` returns **zero** hits on GitHub — strong evidence it doesn't exist. Let me save progress and pursue the two candidate constructions.

Noise. Let me target the actual known reference implementations by name.

`ProtocolLive/TelegramBotLibrary` is a serious reference (protocol-level, used by real Telegram clients). Let me read it.

`data_check_key` has **zero** occurrences in all of GitHub. That kills the premise in the brief. Let me confirm via a second independent channel and find what real Passport validators actually verify.

This is decisive. Let me read the exact code that produces the `hash` field.

Now the key question: where does `hash` come from on the *received* element? Let me find it in the JSON writer.

Decisive finding in the official Bot API server. Let me confirm the provenance of `hash_` in tdlib and retrieve the legacy manual.

Critical: `hash` is passed through from the server (`value.hash` ← MTProto `secureValue.hash`), base64-encoded. Let me verify against independent implementations.

Let me verify the distinction between the credentials-blob `data_check` and the element `hash`.

All `data_check` hits are Mini-App initData / Login Widget — a different feature. Let me confirm with a search for the Passport-specific element-hash verification libraries.

The evidence is now conclusive. Let me write the final finding.

Now let me verify the repo's actual code paths — does it have the bot_token and what it uses `hash` for.

Those modifications are from other agents in the shared tree — I made no repo writes. Report below.

## Verdict: the premise is falsified. There is no element-hash recipe, and nothing to plumb in.

**`EncryptedPassportElement.hash` is not computed by anyone — it is an opaque, server-minted handle.** Telegram's own production Bot API server passes it straight through and uses it only as an identifier for error reporting. The `bot_id + type + value + bot_token` construction in the task brief does not exist.

### The decisive evidence (Telegram's own Bot API server, `tdlib/telegram-bot-api`)

The **only** line in the entire server that produces this field — `telegram-bot-api/Client.cpp:3680`:
```cpp
object("hash", td::base64_encode(element_->hash_));
```
A base64 passthrough. No HMAC, no SHA-256, no concatenation.

Its sole consumer is error reporting — `Client.cpp:11754-11759`:
```cpp
td::Result<td::string> Client::get_passport_element_hash(td::Slice encoded_hash) {
  if (!td::is_base64(encoded_hash)) { return td::Status::Error(400, "hash isn't a valid base64-encoded string"); }
  return td::base64_decode(encoded_hash).move_as_ok();
}
```
That "understanding" of the hash is literally *it's base64, decode it, echo it back so Telegram can find the element*. `Client.cpp:11761-11769` wraps it in `inputPassportElementErrorSourceUnspecified` for `setPassportDataErrors`.

The value's origin: tdlib `td/telegram/SecureValue.cpp:584-593` copies `value.hash` verbatim into `encryptedPassportElement` — it's the MTProto `secureValue.hash` = "Data hash", delivered by Telegram's datacenter.

### Your questions

- **What's hashed / order / separators / encoding** — UNDETERMINED *and the premise is falsified*. The literal token `data_check_key` returns **zero hits across all of GitHub**. The ~750 `data_check` hits are a **different feature** (Mini-App initData / Login Widget) — verified by reading `telegram-bot-sdk/src/Api.php:64-71` and `passportd/.../__init__.py:64-68`. Do not let those leak into a security control here.
- **Output encoding** — standard base64, with `=` padding (`td::base64_encode`; reverse path enforces `td::is_base64`). Not base64url, not hex.
- **Plaintext or base64-decoded value?** — **Neither; the question doesn't apply.** No source hashes over either form.
- **`bot_id` decimal / `bot_token` raw?** — Not applicable. Both appear only as *routing* fields and deep-link URI params, never as hash input.
- **A field the hash needs that the repo lacks?** — The answer inverts the question: **there is no missing input.** The quantity is not a function of bot-side data.

### Cross-implementation agreement

Three independent sources agree it is carried, not derived: the official Bot API server (passthrough), official tdlib (verbatim copy), the official docs (no recipe — only decryption derivations), plus independent third party ProtocolLive/TelegramBotLibrary, which verifies hashes against payload bytes (`TgPassport.php:173,183-184`) and never recomputes one from bot_id/type/value/token. **No disagreement — because nobody computes it.**

### Your vendored spec is correct, not deficient

`botapi-spec.json:28941` — "Base64-encoded element hash for using in `PassportElementErrorUnspecified`" — is precisely right. The blocker read "no `secret` ⇒ hash unverifiable" as a missing-input problem. It's really a missing-*purpose* problem: the hash was never a credential, it's an error-reporting handle.

### What to build instead

The real, documented, bot-computable check is on the **credentials blob**, and it's in the manual I fetched (`core.telegram.org/passport` — note: `bots/passport` 404s; the live page is `/passport`):

> "make sure that the credentials hash is equal to SHA256(credentials_data)"
> "all hashes represent as raw binary data, not hexits"

Plus per-element `SHA256(data) == data_hash` and `SHA256(file_content) == file_hash` from the decrypted `DataCredentials`/`FileCredentials`. Byte-exact, computable, independent of `bot_token`.

One caution I'd flag rather than let you discover later: that credentials check is a **transport-integrity** check. It authenticates the blob, *not* the identity claim. Only Telegram can do that — via the `updateBotPassportData` sender edge plus the one-time-nonce binding the module already has.

Full write-up with all quotes, URLs and file:line citations: `/tmp/passport-hash-finding.md`. No repo files touched; all clones went to `/tmp`.
