# Requirements Inventory — Authentication, Sessions and Multi-DC Movement

**Lane:** auth / session / multi-DC only. **Method:** read-only synthesis over 26 already-captured
files. **Nothing was re-scraped.** No file other than this one was modified; nothing was committed.

---

## 0. Provenance

### 0.1 What was on disk, and what I read

`/home/codeh/Documents/projects/teleframe/.firecrawl/authsess/` holds **37 files**: 35 `.md` captures
+ 2 `.json` Firecrawl search-result envelopes. Plus `/home/codeh/Documents/projects/teleframe/.firecrawl/s01-dc-migration.json`.

| | Count |
| --- | --- |
| Files in `authsess/` | **37** (35 `.md`, 2 `.json`) |
| **404 / empty stubs — EXCLUDED** | **9** |
| **Substantive captures READ** | **26** |
| Search-result envelopes read (not captures) | 2 (`q-privacy.json`, `q-string.json`) |
| Additional on-disk file read | 1 (`s01-dc-migration.json`) |

**The 9 excluded stubs** — every one is either Telegram's site-wide nav+footer chrome with a 404 body
(the eight Telegram ones have an *identical* 1105-character footer-only body) or a bare 404 string.
None contributed a single fact:

| File | Bytes | Body after nav | Verdict |
| --- | --- | --- | --- |
| `api-methods.md` | 1537 | 1105 chars, footer only | 404 stub |
| `api-srp2.md` | 1537 | 1105 chars, footer only | 404 stub (dup of `api-srp.md`) |
| `api-users.md` | 1537 | 1105 chars, footer only | 404 stub |
| `auth_password.md` | 1537 | 1105 chars, footer only | 404 stub |
| `bots-pprivacy.md` | 1490 | 1105 chars, footer only | 404 stub (deep-link anchor) |
| `bots-privacy-legacy.md` | 1490 | 1105 chars, footer only | 404 stub (legacy anchor) |
| `core-api-2fa.md` | 1537 | 1105 chars, footer only | **404 stub — this is a real gap, see §13** |
| `mtproto-pfs.md` | 1553 | 1105 chars, footer only | **404 stub — this is a real gap, see §13** |
| `pyrogram-sessions.md` | **19** | `404 page not found` | empty |

### 0.2 The 26 captures read, with their source URLs

| Capture | Source URL | Class |
| --- | --- | --- |
| `core-api-auth.md` | https://core.telegram.org/api/auth | **[G]** |
| `core-api-errors.md` | https://core.telegram.org/api/errors | **[G]** |
| `core-api-offsets.md` | https://core.telegram.org/api/offsets | **[G]** |
| `core-api-business.md` | https://core.telegram.org/api/business | **[G]** |
| `core-mtproto.md` | https://core.telegram.org/mtproto | **[G]** |
| `api-srp.md` | https://core.telegram.org/api/srp | **[G]** |
| `api-datacenter.md` | https://core.telegram.org/api/datacenter | **[G]** |
| `api-config.md` | https://core.telegram.org/api/config | **[G]** |
| `api-updates.md` / `api-updates2.md` | https://core.telegram.org/api/updates | **[G]** |
| `mtproto-auth_key.md` | https://core.telegram.org/mtproto/auth_key | **[G]** |
| `mtproto-samples-auth_key.md` | https://core.telegram.org/mtproto/samples-auth_key | **[G]** |
| `mtproto-transports.md` | https://core.telegram.org/mtproto/transports | **[G]** |
| `botsapi.md` | https://core.telegram.org/bots/api | **[G]** |
| `bots-main.md` | https://core.telegram.org/bots | **[G]** |
| `bots-features.md` | https://core.telegram.org/bots/features | **[G]** |
| `bots-faq.md` | https://core.telegram.org/bots/faq | **[G]** |
| `bots-api-page.md` | https://core.telegram.org/api/bots | **[G]** |
| `api-connected-business-bots.md` | https://core.telegram.org/api/bots/connected-business-bots | **[G]** |
| `tg-faq.md` | https://telegram.org/faq | **[G]** (end-user FAQ) |
| `telethon-sessions.md` | https://docs.telethon.dev/en/stable/concepts/sessions.html | **[C]** |
| `telethon-sessions-mod.md` | https://docs.telethon.dev/en/stable/modules/sessions.html | **[C]** |
| `telethon-signing-in.md` | https://docs.telethon.dev/en/stable/basic/signing-in.html | **[C]** |
| `telethon-errors.md` | https://docs.telethon.dev/en/stable/concepts/errors.html | **[C]** |
| `telethon-network.md` | https://docs.telethon.dev/en/stable/modules/network.html | **[C]** |
| `telethon-botapi-vs-mtproto.md` | https://docs.telethon.dev/en/stable/concepts/botapi-vs-mtproto.html | **[C]** |

Label convention used throughout, as instructed:
**[G]** = a guarantee stated in Telegram's own documentation.
**[C]** = community / framework documentation — real, but not a Telegram guarantee.
**[U]** = **UNSOURCED** — asserted by me from reasoning across the captures, not stated by any of them.

### 0.3 Sibling documents read first, and what this document deliberately does NOT repeat

Read before writing, to avoid duplicating: `2026-10-17-research-delivery.md`,
`2026-10-17-research-limits-bans.md`, `2026-10-17-research-content-media.md`,
`2026-10-17-research-framework-lessons.md` and `-round2.md`, `2026-10-17-research-gap-repair.md`.

Overlap that already exists, and how this document stays out of it:

- **L5 / L6 / L10 / L13** in `framework-lessons.md` already state the *lessons* on credential-as-bearer,
  the credential singleton, session-persistence conflation, and DC migration. This document does **not**
  restate those lessons. It converts them into numbered requirements with **what / why-this-failure /
  correct behaviour / source**, and adds the material those lessons did not carry: the SRP handshake
  rules, the future-auth-token database, the `SentCodeType` union, the four *distinct* meanings of
  `MIGRATE_X`, the confirmation/autoconfirm protocol, business-connection rights as a revocable grant,
  and the machine-readable `user_only` / `bot_only` capability lists.
- `pts` / `seq` / `qts` / `getDifference` arithmetic belongs to the **delivery** and **gap-repair**
  documents. Here it appears only where it is load-bearing for auth (R-14).
- Content, entity and media fidelity belongs to `research-content-media.md`, including **its** §7
  Bot-API-vs-MTProto surface split. **§10 below is the auth/session-scoped surface statement** and
  cross-references rather than repeats it.
- `api-updates.md` and `core-api-offsets.md` were read and confirmed to sit in the sibling delivery
  lane (`api-updates.md` and `api-updates2.md` are **byte-identical**, md5 `1f9e0ab0…`). They
  contributed nothing here except R-14's one sentence.

---

## 1. The MTProto credential — what it actually is

### R-01 — Authorization is a property of the key, not of the connection, and it is passed by *omission* **[G]**

**What.** *"Authorization is associated with a client's encryption key identifier: `auth_key_id`.
No additional parameters need to be passed into methods following authorization."*

**Why this failure is prevented.** The obvious design — carry a session token or a user id on every
call — does not exist. A caller who adds an authorization parameter is designing against a protocol
that has no such field, and every "identity" they thread through their own code is a local cache that
can be wrong.

**Correct behaviour.** After authorization the identity is implicit in the `auth_key_id` on the wire.
The client stores the user id locally *"in a binding with the key"* — Telegram's own instruction —
and that binding is a cache, not an authority.

**Source.** `core-api-auth.md` — https://core.telegram.org/api/auth#we-are-authorized

---

### R-02 — A session is attached to the *client device*, not to a socket; a response may not come back the way it went **[G]**

**What.** *"The session is attached to the client device … rather than a specific WebSocket/http/https/tcp
connection."* And: *"a response to a query is not necessarily returned through the same connection that
carried the original query … however, in no case can a message be returned through a connection
belonging to a different session."*

**Why this failure is prevented.** The naive client pools one TCP connection per request and expects
request/response pairing. Under MTProto a response can arrive on a *different* connection of the same
session, and a message can never cross a session boundary. A client that assumes pairing loses
responses; a client that assumes any-connection-is-any-session corrupts the protocol.

**Correct behaviour.** Bind responses to `(session_id, msg_id)`, never to the socket. Pool connections
*within* one session.

**Source.** `core-mtproto.md` — https://core.telegram.org/mtproto#high-level-component-rpc-query-language-api

---

### R-03 — One session object holding four different things is a defect; a package must expose four stores **[G]+[C]**

**What.** Telegram's own pages show that a working MTProto client must persist four *kinds* of state
that have different lifetimes:

1. **Credential** — the auth key. Secret. Replaceable only by re-login.
2. **Endpoint** — `dc_id` / `ip` / `port`. Disposable; *"ip and port may change frequently."*
3. **Access-hash cache** — *"Telegram will not send their `access_hash` required to retrieve more
   information about them, if it thinks you have already seen them."* Disposable only at the cost of
   extra RPCs.
4. **Update state** — `UpdateState` per entity, the delivery cursor.

Telethon's `Session` ABC requires all four (`auth_key`, `dc_id`, `server_address`, `port`,
`get_update_state`/`set_update_state`, `get_input_entity`, `cache_file`/`get_file`) in **one** object,
backed by one SQLite file. **[C]**

**Why this failure is prevented.** When they are one blob, the durability and invalidation rules
collide. You cannot rotate the endpoint without touching the credential; you cannot declare the cache
disposable because it shares a transaction with the credential; and a corrupt cache entry takes the
credential down with it.

**Correct behaviour.** Four distinct abstractions with distinct rules — credential store (secret,
immutable, never mutated in place), endpoint store (refetched from `help.getConfig`), cache store
(must be **safe to lose**, and must **fail fast** on corruption rather than hang), cursor store
(per-account, monotonic, written transactionally with the effect).

**Source.** `api-datacenter.md` (endpoint volatility) + `core-api-auth.md` (access-hash policy) —
https://core.telegram.org/api/datacenter, https://core.telegram.org/api/auth; `telethon-sessions-mod.md`
— https://docs.telethon.dev/en/stable/modules/sessions.html

---

### R-04 — A session string is a bearer credential equal to the account, and it is *easier* to leak than a file **[C]**

**What.** Telethon, verbatim: *"Think of this as a way to export your authorization key (what's needed
to login into your account). **Warning: Keep this string safe!** Anyone with this string can use it to
login into your account and do anything they want… **it is easier to leak a string than it is to leak a
file.**"* And on the file form: *"This session contains the required information to login into your
Telegram account. NEVER give the saved session file to anyone, since they would gain instant access to
all your messages and contacts. If you think the session has been compromised, close all the sessions
through an official Telegram client to revoke the authorization."*

**Why this failure is prevented.** A string is the credential *type that escapes*: it lands in env
vars, CI logs, exception traces, chat pastes, backups and shell history. A file at least has a path
and a permission bit.

**Correct behaviour.** Handle the portable string with password-grade hygiene — never logged, never
in a deploy artifact, never in an exception message, redacted by default in any dump. And the two
docs agree on the remedy: **revoke remotely** rather than rotate locally.

**Source.** `telethon-sessions.md` and `telethon-sessions-mod.md` — https://docs.telethon.dev/en/stable/concepts/sessions.html

---

### R-05 — The default credential store must not write into the working directory **[C]**

**What.** *"if you create a `TelegramClient('anon')` instance and connect, an `anon.session` file will
be created in the working directory"* — and *"if you pass a string it will be a file in the current
working directory."*

**Why this failure is prevented.** This is the credential in the deploy artifact **by default**, with
no misconfiguration required. It breaks first on serverless and ephemeral filesystems.

**Correct behaviour.** Pluggable credential store with a non-filesystem default; a portable string as
the primary interchange form so Redis / Postgres / a vault are *the same code path*, not a fork.

**Source.** `telethon-sessions.md` — https://docs.telethon.dev/en/stable/concepts/sessions.html

---

## 2. What invalidates a session — five distinct terminal states, not one

The single most common defect in this area is collapsing these into a boolean `is_authorized`. They are
five different events with five different correct responses.

### R-06 — `AUTH_KEY_DUPLICATED` (406) is a hard credential kill with no grace period **[G]**

**What.** *"If the client receives an `AUTH_KEY_DUPLICATED` error, the session was already invalidated
by the server and the user must generate a new auth key and login again."*

**Why this failure is prevented.** "Already invalidated" is the whole point: by the time you see it, the
credential is dead. A client that retries, reconnects, or re-dials is *destroying the user's other
sessions* on every attempt, and will do so indefinitely.

**Correct behaviour.** Terminal, named, unrecoverable. Halt that account. Surface it as an operator
action (re-login required), never as a retryable error. Never let it fall through to generic reconnect
logic.

**Source.** `core-api-errors.md` — https://core.telegram.org/api/errors#406-not-acceptable

---

### R-07 — `SESSION_REVOKED` ≠ `SESSION_EXPIRED` ≠ `AUTH_KEY_UNREGISTERED` ≠ `AUTH_KEY_INVALID` **[G]**

**What.** All four are 401 `UNAUTHORIZED`, with four different official descriptions:

| Error | Official description |
| --- | --- |
| `AUTH_KEY_UNREGISTERED` | "The key is not registered in the system" |
| `AUTH_KEY_INVALID` | "The key is invalid" |
| `SESSION_REVOKED` | "The authorization has been invalidated, **because of the user terminating all sessions**" |
| `SESSION_EXPIRED` | "The authorization has expired" |
| `AUTH_KEY_PERM_EMPTY` | "The method is unavailable for **temporary** authorization key, not bound to permanent" |

**Why this failure is prevented.** They are the *observable trace of the user's own action*. `SESSION_REVOKED`
means someone in the account's Settings → Devices terminated it. Presenting that as a network fault
sends the operator hunting a bug that does not exist, and re-logging-in silently reverses a decision
the user made on purpose.

**Correct behaviour.** Distinguish them, and say which one happened. `AUTH_KEY_PERM_EMPTY` is a
*different class of bug entirely* — it means PFS is on and the permanent key was used where a bound
temporary key was required (see R-13).

**Source.** `core-api-errors.md` — https://core.telegram.org/api/errors#401-unauthorized

---

### R-08 — The server tells you in advance when the credential will need renewing **[G]**

**What.** `auth.authorization` carries `otherwise_relogin_days:flags.1?int` alongside
`setup_password_required` and `tmp_sessions`.

**Why this failure is prevented.** Session-expiry crashes are scheduled events, not surprises. A
client that reads this field can warn the operator, re-auth on a quiet window, and never be surprised
by a mid-traffic 401.

**Correct behaviour.** Persist `otherwise_relogin_days` at authorization time and treat it as a
**scheduled credential-refresh deadline**, with a margin, not as an error to be discovered.

**Limit on this requirement.** ⚠️ The field is present in the constructor in every capture, but **no
captured page contains prose explaining its semantics.** That the number is a *day count* is inferred
from the field name and the `int` type, not documented in these captures. See §13.

**Source.** `api-datacenter.md`, `core-api-auth.md` — https://core.telegram.org/api/datacenter#authorization-transfer

---

### R-09 — Remote revocation is a first-class event the package must be able to react to **[G]**

**What.** The whole `authorization` machinery exists and is documented:

- `account.getAuthorizations` → `account.authorizations{authorization_ttl_days, authorizations}` —
  the live list of logged-in sessions, each an `authorization` record with `hash`, `device_model`,
  `platform`, `system_version`, `api_id`, `app_name`, `app_version`, `date_created`, `date_active`,
  **`ip`**, `country`, `region`.
- `account.resetAuthorization{hash}` → *"logging out the specified session"*.
- `account.changeAuthorizationSettings{confirmed, hash, encrypted_requests_disabled, call_requests_disabled}`.
- Bot API equivalent: `logOut` — *"Use this method to log out from the cloud Bot API server before
  launching the bot locally."*

**Why this failure is prevented.** "Session revoked from another device" is not an error message, it
is the account's own security model working. A package that cannot *enumerate* its own live sessions
cannot show an operator which device is holding the credential, and cannot offer the one-click remedy.

**Correct behaviour.** Expose session enumeration and per-session termination as first-class
operations, keyed on `hash`. Never treat a locally-held credential as exclusive — it is not.

**Source.** `core-api-auth.md` — https://core.telegram.org/api/auth#confirming-login;
`botsapi.md` — https://core.telegram.org/bots/api#logout

---

### R-10 — New logins must be *confirmed*, and silence auto-confirms after 7 days **[G]**

**What.** *"When logging in, other logged-in sessions will receive an `updateNewAuthorization` update.
If the `unconfirmed` flag is set, clients should display a notification, asking the user if they
recognize the session."* The two answers are `account.changeAuthorizationSettings` (Yes) and
`account.resetAuthorization` (No). *"If no action is taken by the user, the session will be
automatically confirmed `authorization_autoconfirm_period` seconds after login."*

`api-config.md` gives the number precisely — inside `help.getAppConfig`'s **defaults table**, under the
rule *"If any of the configuration keys are not available at runtime, a default value must be used"*:

> `"authorization_autoconfirm_period": 604800,`

**Why this failure is prevented.** This is the mechanism by which a stolen session is *reported*. A
client that swallows `updateNewAuthorization`, or that has no session-enumeration UI (R-09), removes
the user's only detection path. Note also the echo of the same fact in Telegram's own end-user FAQ:
*"Go to Settings > Devices (or Privacy & Security > Active Sessions) and terminate your Telegram
session on the old device."* — the feature exists for the human.

**Correct behaviour.** On `updateNewAuthorization` with `unconfirmed`, surface an alert and offer both
answers, routing to R-09's methods. Use the **server-advertised** `authorization_autoconfirm_period`;
`604800` (7 days) is the *default to use when the key is unavailable*, not the value to hardcode.

**Source.** `core-api-auth.md` — https://core.telegram.org/api/auth#confirming-login;
`api-config.md` — https://core.telegram.org/api/config#authorization-autoconfirm-period;
`tg-faq.md` — https://telegram.org/faq

---

### R-11 — A 406 is *usually* not for you to display; `AUTH_KEY_DUPLICATED` is the exception **[G]**

**What.** For 406 `NOT_ACCEPTABLE`: *"Do not display any visible error to the user when receiving the
`rpc_error` constructor: instead, wait for an `updateServiceNotification` update … a `popup` update will
be emitted … immediately after emission of a 406 … the update will contain the actual localized error
message."* And then, verbatim: *"**An exception to this is the `AUTH_KEY_DUPLICATED` error.**"*

**Why this failure is prevented.** A package with a generic "RPC failed → toast" path will show a
blank toast for every 406, and will show the *wrong thing* for the one 406 that means "your credential
is dead and the human needs to act."

**Correct behaviour.** 406 is a *deferred-display* class with an `updateServiceNotification` partner
update. `AUTH_KEY_DUPLICATED` is carved out and handled as terminal (R-06).

**Source.** `core-api-errors.md` — https://core.telegram.org/api/errors#406-not-acceptable

---

## 3. The credential-singleton constraint — stated as a falsifiable requirement

This is the hardest constraint in the domain, and the one most often stated wrongly. Here it is as a
requirement with **two independent sources**, one of them Telegram's own.

> ### ⭐ R-12 — THE REQUIREMENT
>
> **Given** one MTProto `auth_key` (one authorization) to a **non-media** DC, the client **must not**
> have more than one **main (RPC) session** open — i.e. more concurrent `session_id`s over that key, or
> more TCP connections to the main DC — **unless** the server has explicitly advertised
> `tmp_sessions > 1`.
> **When** the client exceeds that bound, **then** the server terminates the sessions with
> `AUTH_KEY_DUPLICATED`, **and that also invalidates the authorization key, forcing the user to log in
> again.**
> **Therefore:** exceeding the bound is a **credential-destroying event, not a degraded mode.**
>
> **Falsifiable:** a test that opens two main sessions with `tmp_sessions` absent (`≤ 1`) and asserts a
> subsequent 406 `AUTH_KEY_DUPLICATED` will confirm or refute this. Nothing in this requirement depends
> on framework behaviour, retry policy, or "degraded mode" language.

**Why this failure is prevented.** It is the failure that reads as a *network* bug and is actually a
*protocol* bug. Because the server-side check is *"sending requests in parallel from two separate TCP
connections, **from the same or different IP addresses**"*, it fires in exactly the two situations a
developer believes are safe: running dev and prod against the same account from two hosts, and running
a rolling deploy where old and new overlap. The observable damage is not a failed request; it is
**every other session of that account being logged out.**

### Source A — Telegram's own documentation **[G]**

Three separate statements in one page, each independently sufficient:

1. *"The client **must not** open more concurrent sessions towards the home DC than the number
   specified in **`tmp_sessions`** (which defaults to `1` if the flag is absent), otherwise the server
   will terminate all sessions an `AUTH_KEY_DUPLICATED` error, **which will also invalidate the
   authorization key, forcing the user to log in again**."*
2. *"In other words, the **main** connection to a non-media DC normally permits only a **single** MTProto
   session: opening additional parallel main sessions (i.e. multiple `session_id`s over the same
   authorization key, or multiple TCP connections to the main DC) is what triggers this error."*
3. *"An exception to this is the `AUTH_KEY_DUPLICATED` error, which is only emitted if any of the
   non-media DC detects that an authorized session is **sending requests in parallel from two separate
   TCP connections, from the same or different IP addresses**."*

— https://core.telegram.org/api/datacenter#parallel-sessions and
https://core.telegram.org/api/errors#406-not-acceptable

### Source B — Telethon's documentation, independently **[C]**

The framework states the same bound from the client's side and makes the credential shape explicit:
*"A single authorization key may be used by multiple independent MTProto sessions at the same time …
Opening an additional session therefore requires **no** re-authorization: the client simply generates a
new `session_id` over the existing authorization key"* — **while** *"when the field is absent or `≤ 1`,
a single main session must be used."* The two statements sit on the same page, which is precisely why
this is easy to get wrong: the permissive sentence is the memorable one and the binding one is the
parenthetical.

And the error class it lands in, from the framework's error taxonomy: `InvalidDCError` (303) is *"the
request must be repeated on another DC"* — the framework confirms 303 is a **redirect**, not a failure.

— https://docs.telethon.dev/en/stable/concepts/errors.html

---

### R-13 — `tmp_sessions` is the *only* license, and it arrives on two constructors **[G]**

**What.** *"The number of parallel sessions a client may open to the **main connection** of its home DC
is advertised by the server through the **`tmp_sessions`** field of the `config` and
`auth.authorization` constructors."* The field is `flags.0?int` on **both** — it is a conditional field
on `config` (`config#cc1a241e flags:… tmp_sessions:flags.0?int`) and on
`auth.authorization` (`auth.authorization#2ea2c0d4 flags:… tmp_sessions:flags.0?int`).

**Why this failure is prevented.** Absent field ≠ `0` ≠ unlimited. A client reading a defaulted `0` and
clamping to "at most one" is correct; a client reading `null` and treating it as "no limit" destroys
the credential.

**Correct behaviour.** Absent **or** `≤ 1` ⇒ exactly one main session. Persist the advertised value
alongside the credential, because it is authorization metadata, not a runtime limit you re-read per call.

**Source.** `api-datacenter.md`, `api-config.md` — https://core.telegram.org/api/datacenter#parallel-sessions

---

### R-14 — If `tmp_sessions > 1`, PFS is **mandatory**, and updates cannot be sharded **[G]**

**What.** Two sentences that must be read together:

1. *"Please note that if `tmp_sessions` is greater than `1`, the client **must** enable Perfect Forward
   Secrecy for all of its sessions: each session binds its own temporary authorization key to the
   permanent key and never uses the permanent key directly."*
2. *"Unlike file transfer sessions, every main session shares the account's full authorization and
   **may receive updates**, all sharing the same `pts`/`seq`/`qts` sequence: **each update will be
   delivered via only one of the currently active sessions, chosen randomly.**"*

**Why this failure is prevented.** (1) is the source of the otherwise-baffling `AUTH_KEY_PERM_EMPTY`
(R-07): a client that scales out main sessions without PFS sends over the permanent key where a bound
temporary key is required. (2) is the reason **horizontal scale-out of one account is impossible by
adding workers** — the assignment is *chosen randomly*, so no worker can be given a deterministic slice
and no two workers can agree on who owns an update. This is the auth-layer reason the delivery
document's per-account cursor must be a single shared store rather than a per-worker cache.

**Correct behaviour.** Scale-out = **more accounts**, not more processes per account. Parallel *media*
sessions (below) are the only sanctioned parallelism.

**Source.** `api-datacenter.md` — https://core.telegram.org/api/datacenter#parallel-sessions
(`pts`/`seq`/`qts` arithmetic itself: https://core.telegram.org/api/updates — see the delivery lane.)

---

### R-15 — Media-DC sessions are exempt, and parallel media is *recommended* **[G]**

**What.** *"Respecting `tmp_sessions` … is therefore mandatory; **only file transfer sessions on media
DCs may always be opened in parallel, regardless of the value of `tmp_sessions`**."* Media sessions
"never carry updates" and are established towards DCs flagged `media_only`, and *"parallel connections
are still allowed and actually recommended for media DCs"* (406 page).

**Why this failure is prevented.** The over-correction. A team that learns "one session only" and
enforces it globally throttles every upload and download through one connection, and — because the docs
say media sessions must be on *separate connections* "in which no other methods are executed, so that
bulk transfers do not interfere with getting updates" — it also puts bulk transfer traffic on the
update path.

**Correct behaviour.** Two connection classes, with different rules: **main** (one, unless `tmp_sessions`)
and **media** (many, on media-only DCs, never carrying updates, never carrying other methods).

**Source.** `api-datacenter.md`, `core-api-errors.md` — https://core.telegram.org/api/datacenter#parallel-sessions

---

### R-16 — The Bot API has the same shape under a different name, and Telegram does **not** document it **[G]-absence + [C]**

**What.** MTProto's singleton is `AUTH_KEY_DUPLICATED`. The Bot API's equivalent operational fact is
the 409 on `getUpdates` (*"terminated by other getUpdates request"*), which the sibling documents
source from framework trackers (`python-telegram-bot#4499`, `telegraf#2084`).

⚠️ **I grepped `botsapi.md` (762 KB, https://core.telegram.org/bots/api) for `409`,
"simultaneous", "another request", "terminated by other getUpdates" and "only one". The only hits for
`409` are the substring `1-4096 characters`.** **The Bot API reference documents no single-consumer
constraint on `getUpdates`.** So the constraint is real and load-bearing, and it is **not** a documented
Bot API guarantee — it is community knowledge. A package must state it as such.

**Why this failure is prevented.** Same failure, same blast radius: it is discovered as *"my bot stopped
receiving messages after a redeploy"*, which reads like a webhook/polling bug rather than a
credential-ownership violation.

**Correct behaviour.** One writer per token per update surface, enforced by a lease, on both halves of
the stack. Label the Bot API half as **[C]**-sourced; do not present it as a Telegram guarantee.

**Source.** `botsapi.md` (negative finding, grepped); sibling lanes for the issue-tracker citations.

---

## 4. Multi-DC movement — what "migrate to DC N" actually means

### R-17 — `303 SEE_OTHER` is a *class*, and the target DC is data inside the error string **[G]**

**What.** *"The request must be repeated, but directed to a different data center."* Four named
variants, all code 303:

| Error | Official meaning |
| --- | --- |
| `FILE_MIGRATE_X` | "the file to be accessed is currently stored in a different data center" |
| `PHONE_MIGRATE_X` | "the phone number a user is trying to use for authorization is associated with a different data center" |
| `NETWORK_MIGRATE_X` | "the source IP address is associated with a different data center (**for registration**)" |
| `USER_MIGRATE_X` | "the user whose identity is being used to execute queries is associated with a different data center (**for registration**)" |

And the rule: *"In all these cases, the error description's string literal contains the number of the
data center (instead of the X) to which the repeated query must be sent."*

**Why this failure is prevented.** This is the `DcMigrationException` class of problem in one sentence:
the target is **not a field on the error object**, it is a **placeholder in a string literal** that must
be parsed out. A generic `catch (RPCError)` either drops the request or retries it at the same DC,
which returns the same 303 forever.

**Correct behaviour.** The error taxonomy must expose the target DC as a **typed integer field**, parsed
from the literal, at the transport layer — above the caller's line of sight. The retry must be
**automatic and transparent**, and it must be idempotent (see R-21).

**Source.** `core-api-errors.md` — https://core.telegram.org/api/errors#303-see-other;
`[C]` corroboration of the parse: `telethon-errors.md` exposes `FileMigrateError.new_dc`,
`NetworkMigrateError.new_dc`, `PhoneMigrateError.new_dc`, `UserMigrateError.new_dc` —
https://docs.telethon.dev/en/stable/concepts/errors.html

---

### R-18 — The four migrate errors mean four *different* things and imply four different actions **[G]**

This is the requirement most often collapsed into "reconnect to DC N", which is wrong three times out of four.

| Error | The actual move | Required action | Reconnecting sufficient? |
| --- | --- | --- | --- |
| `FILE_MIGRATE_X` | The **file's storage** moved. *"A file saved by a user with `upload.saveFilePart` will be available for direct download only from the DC where the query was executed."* | Re-dial `dc_id` from the object's own `dc_id` field and call `upload.getFile` there | **Yes** — media session, no authorization needed there |
| `PHONE_MIGRATE_X` | The **account's phone** lives in another DC | Re-issue `auth.sendCode` from the new DC. *"95% of all redirection cases to a different DC will occur when invoking this method."* | Yes, and then **restart the login flow** |
| `NETWORK_MIGRATE_X` | The **client's egress IP** maps to another DC, *at registration* | Pick the DC by IP, not by user | Yes — and it is a **registration-time** event |
| `USER_MIGRATE_X` | **The server moved the user**, involuntarily | Establish a new connection to the new DC **and transfer authorization** | **No** — see R-19 |

**Why this failure is prevented.** All four arrive as 303 with a number in the name, so a single
`DcMigrationException(targetDc)` handler looks correct and is wrong for three of them. Treated as
`PHONE_MIGRATE_X`, a file download loops forever. Treated as `USER_MIGRATE_X`, a login corrupts.

**Correct behaviour.** Parse the prefix too, not just the number, and branch. The prefix is the
discriminator; the number is only the address.

**Source.** `core-api-errors.md` — https://core.telegram.org/api/errors#303-see-other;
`api-datacenter.md` — https://core.telegram.org/api/datacenter#file-access,
https://core.telegram.org/api/datacenter#registration-authorization

---

### R-19 — "Migrate to DC N" means: full handshake from scratch **plus an authorization transfer** **[G]**

**What.** *"Please note that **encryption keys are not copied between DCs**; therefore, the process of
establishing an encrypted connection is **started from the very beginning for each new DC**. An issued
auth_key can be associated with the current authorized user by using an authorization transfer."*
And the transfer itself: *"`auth.exportAuthorization` must be executed in the current DC … passing in
`dc_id` as the value for the new DC. The method should return the user identifier and a long string of
random data. An import operation can be performed at the new DC by sending it what was received.
**Queries requiring authorization can then be successfully executed in the new DC.**"*

**Why this failure is prevented.** "Reconnect to DC 4" is not an operation MTProto offers. Three
distinct sub-operations are involved — a **complete re-handshake** (R-23), an **export** from the old
DC, and an **import** at the new one — and skipping the transfer leaves you connected but
`401 UNAUTHORIZED` at the new DC, which looks exactly like a credential problem (R-07).

**Correct behaviour.** Model DC migration as a three-step state machine at the scope/connection layer,
with the export blob carried between steps and **not persisted** (it is a live credential: R-04's
hygiene applies to it too).

**Source.** `api-datacenter.md` — https://core.telegram.org/api/datacenter#authorization-transfer

---

### R-20 — `USER_MIGRATE_X` is **involuntary**, so a network-path change is a credential event **[G]**

**What.** *"During the process of working with the API, user information is accumulated in the DC with
which the user is associated. **This is the reason a user cannot be associated with a different DC by
means of the client.** However, in the future, during prolonged communication from an unusual
location, **we may decide that the user's data must be moved to a different DC.** After some time, the
data will be copied and the association will be updated. Once this happens, when executing any query
transmitted to the old DC, the API will return the `USER_MIGRATE_X` error."*

**Why this failure is prevented.** Nothing the operator did caused it. A VPN toggles, an egress NAT
rotates, a container is rescheduled to a different region, a proxy pool fails over — and the account
is migrated. The team debugs their own deploy. Telegram explicitly denies the operator agency here,
which means no amount of correct client behaviour prevents it.

**Correct behaviour.** DC migration is **normal operation**, not an exception path. Handled entirely
below the caller's line of sight, with the target DC as a typed field and the transfer automatic.

**Source.** `api-datacenter.md` — https://core.telegram.org/api/datacenter#user-migration

---

### R-21 — The migrated retry must be idempotent, or the 303 handler creates duplicates **[G]**

**What.** Two facts combine. Telegram resends unacknowledged messages: *"if the acknowledgment fails to
arrive on time, **the message can be resent** (possibly, in a different container). The parties must
autonomously be ready for this and must store the identifiers of the most recent messages received
(and ignore such duplicates rather than repeat actions)."* And the 303 rule is *"the request **must be
repeated**."*

**Why this failure is prevented.** A 303 handler that re-issues the RPC is a **replay** of a
side-effecting call. `messages.sendMessage` returning 303 and being retried at the new DC can deliver
twice — the client's idempotency obligation (delivery lane, R-22/R-23) is what makes the 303 retry
safe, and that obligation is not optional merely because the error was handled.

**Correct behaviour.** Every automatic 303 retry must reuse the **same `random_id`** (Bot API) / same
`msg_id` space (MTProto) as the original attempt, and be counted as one logical operation.

**Source.** `mtproto-transports.md` — https://core.telegram.org/mtproto/transports#http

---

### R-22 — Never hardcode a DC endpoint, and honour four `dcOption`/`config` flags that change how you dial **[G]**

**What.** *"**ip** and **port** may change frequently, based on proxy server load and the user's
current location. Typically, each DC has at least one IPv4 and one IPv6 endpoint available."* The
`dcOption` constructor: `flags:# ipv6:media_only:tcpo_only:cdn:static:this_port_only: id:int
ip_address:string port:int secret:flags.10?bytes`. Plus, from the transports page:

- `this_port_only` — *"clients must use only the specified port, without trying any other port."*
- `force_try_ipv6` (on `config`) — *"clients must prioritize IPv6 over IPv4 for all MTProto transports,
  **even if an IPv4 connection is available**."*
- Test servers — *"`10000` has to be added to the DC ID when connecting to the test servers; it has to be
  made negative if the DC we're connecting to is a media (not CDN) DC."*
- Default TCP ports 80/443/5222, *"or other (a different port number may be returned by `help.getConfig`)."*
- HTTP/WebSocket URI format encodes DC identity in the hostname: `pluto`=1, `venus`=2, `aurora`=3,
  `vesta`=4, `flora`=5; `-1` raises the simultaneous-request limit; `_test` selects test DCs.

**Why this failure is prevented.** A hardcoded `149.154.175.50:443` is a latent outage that resolves
itself into a different outage. `this_port_only` and `force_try_ipv6` are the sharp ones: a client that
"falls back to another port" or "prefers IPv4 because it works locally" is violating a server
instruction while appearing to work.

**Correct behaviour.** Refetch the endpoint table from `help.getConfig`, honour all four flags, and treat
`dc_id` as the only durable identity — never the address. `dc_id` is also the field on `document`,
`photo`, `encryptedFile`, `userProfilePhoto` and `chatPhoto`, which is how R-18's `FILE_MIGRATE_X`
target is obtained without parsing anything.

**Source.** `api-datacenter.md` — https://core.telegram.org/api/datacenter;
`mtproto-transports.md` — https://core.telegram.org/mtproto/transports#tcp, `#uri-format;
`mtproto-auth_key.md` — https://core.telegram.org/mtproto/auth_key#dh-exchange-initiation

---

### R-23 — A `-404` **poisons the whole handshake**, so the retry must restart the handshake, not the request **[G]**

**What.** *"If the query is incorrect, the server returns a `-404` error and **the handshake must be
restarted (any subsequent request also returns `-404`, even if it is correct)**."* A `-444` may also be
returned *"if a test DC ID is passed in `p_q_inner_data_(_temp)dc` when handshaking with a production DC,
and vice versa."*

**Why this failure is prevented.** This is the most counter-intuitive rule in the protocol and it
inverts the default reflex. A client that retries the *failing request* — the standard resilient-client
move — is guaranteed to fail again, forever, because the poisoned state is the handshake, not the
request. A client that keeps a `while True: retry` loop around the request never recovers and never
reports anything.

**Correct behaviour.** On `-404`, discard **all** handshake state (`nonce`, `server_nonce`,
`new_nonce`, derived AES key/IV) and restart from `req_pq_multi`. On `dh_gen_retry`, generate a **new
`b`** and set `retry_id` to the **previous attempt's `auth_key_aux_hash`** — and note the explicit
warning: *"`auth_key_aux_hash` … is the 64 **higher-order** bits of SHA1(auth_key). **It must not be
confused with `auth_key_hash`.**"*

**Source.** `mtproto-auth_key.md` — https://core.telegram.org/mtproto/auth_key#dh-exchange-initiation;
`[C]` corroboration of the retry-in-handshake behaviour: `telethon-errors.md` /
https://docs.telethon.dev/en/stable/concepts/errors.html

---

### R-24 — Validate the server's DH prime and generator, or you have no server **[G]**

**What.** *"The client is expected to check whether **p** is a safe 2048-bit prime (meaning that both
**p** and **(p-1)/2** are prime, and that `2^2047 < p < 2^2048`), and that **g** generates a cyclic
subgroup of prime order **(p-1)/2**, i.e. is a quadratic residue **mod p**."* With the closed-form
conditions (`g` ∈ {2,3,4,5,6,7}): `g=2` ⇒ `p mod 8 = 7`; `g=3` ⇒ `p mod 3 = 2`; `g=4` ⇒ no extra
condition; `g=5` ⇒ `p mod 5 ∈ {1,4}`; `g=6` ⇒ `p mod 24 ∈ {19,23}`; `g=7` ⇒ `p mod 7 ∈ {3,5,6}`.
Plus: *"both sides are to check that `g`, `g_a` and `g_b` are greater than `1` and less than
`dh_prime - 1`. We recommend checking that `g_a` and `g_b` are between `2^2048-64` and
`dh_prime - 2^2048-64` as well."* Telegram publishes the current `dh_prime` as a literal and suggests
*"a small table with some known 'good' couples (g,p)"* generated at build time.

**Why this failure is prevented.** A MITM with a chosen `(p, g)` for which `p` is not prime, or `g` is
not a generator, defeats the exchange while every other check passes. The failure mode is silent —
messages simply decrypt to garbage, or the exchange is solved by the attacker. This is also the one
requirement here whose cost is paid *once* and cached: *"it makes sense to cache the result"*.

**Correct behaviour.** Verify before use; cache the verdict keyed by `(g, p)`; fall back to the
documented *"15 Miller–Rabin iterations … with error probability not exceeding one billion"* only on
slow hardware, doing the full check in the background.

**Source.** `mtproto-auth_key.md` — https://core.telegram.org/mtproto/auth_key#dh-exchange-initiation

---

### R-25 — An `auth_key_hash` collision is **legal at handshake** and must not be treated as an error **[G]**

**What.** *"The server checks whether there already is another key with the same `auth_key_hash` and
responds in one of the following ways"* — `dh_gen_ok` / `dh_gen_retry` / `dh_gen_fail`, where
`new_nonce_hash1/2/3` differ *"to prevent an intruder from changing server response `dh_gen_ok` into
`dh_gen_retry`."* Separately, the DC layer's `AUTH_KEY_DUPLICATED` is about **parallel sessions**, and
its own text says so: *"by session we mean a logged-in session identified by an `authorization`
constructor … not an MTProto session."*

**Why this failure is prevented.** Two different "duplicate" concepts exist in this protocol at two
different layers. A client that maps handshake-level `dh_gen_fail` onto credential-level
`AUTH_KEY_DUPLICATED` will tell the user to re-login when the actual situation is a key-hash collision
at the *pre-authorization* layer — before any user is involved.

**Correct behaviour.** Three distinct handshake outcomes handled as three distinct things. Credential
invalidation is diagnosed only by 406 `AUTH_KEY_DUPLICATED` on an *authorized* connection.

**Source.** `mtproto-auth_key.md` — https://core.telegram.org/mtproto/auth_key#dh-key-exchange-complete;
`core-api-errors.md` — https://core.telegram.org/api/errors#406-not-acceptable

---

### R-26 — During the handshake, resend byte-identically; the server remembers responses for 10 minutes **[G]**

**What.** *"If the client fails to receive any response to its query from the server within a certain
time interval, it may simply re-send the query. If the server has already sent a response to this query
(**exactly** the same request and not just similar: **all the parameters during the repeat request
must take on the same values**) but it did not get to the client, the server will simply re-send the
same response. The server remembers the response **for up to 10 minutes** after having received the
query … If the server has already forgotten the response or the requisite temporary data, **the client
will have to start from the beginning.**"*

**Why this failure is prevented.** Two requirements that look identical and are not. Re-sending must
reuse the **same `nonce`** — not merely a structurally similar request — or the server treats it as a
new temporary session and the client can never complete the exchange. And the 10-minute window is a
**deadline**, after which recovery means restarting, not retrying.

**Correct behaviour.** Buffer the exact bytes of each in-flight handshake request; on timeout resend
those bytes; track elapsed time and escalate to a full restart past 10 minutes. Never regenerate a
nonce for a retry.

**Source.** `mtproto-auth_key.md` — https://core.telegram.org/mtproto/auth_key#error-handling-lost-queries-and-responses

---

### R-27 — Clock skew is silently fatal; a neglected correction costs you a new session **[G]**

**What.** *"If client time diverges widely from server time, a server may start ignoring client
messages, or vice versa, because of an invalid message identifier (which is closely related to
creation time)."* The server sends the correct time plus a 128-bit salt; the client *"first performs a
time synchronization (in effect, simply storing the difference between the server's time and its own)."*
And: *"**Where a correction has been neglected, the client will have to generate a new session to
assure the monotonicity of message identifiers.**"* At handshake, likewise: *"If required, the client
stores the difference between `server_time` received in 5) and its local time, to be able always to have
a good approximation of server time."*

**Why this failure is prevented.** "The server may start ignoring client messages" — no error, no
connection drop, just a client whose requests are not being processed. And a missed correction
escalates from a one-line fix to **losing the session**, which on a credential-bound protocol means the
user logs in again.

**Correct behaviour.** Persist the time offset as session state, apply it before generating every
`msg_id`, and treat a `bad_msg_notification` time correction (delivery lane, R-11) as **credential-
adjacent**, not merely cosmetic.

**Source.** `core-mtproto.md` — https://core.telegram.org/mtproto#time-synchronization;
`mtproto-auth_key.md` — https://core.telegram.org/mtproto/auth_key#dh-key-exchange-complete

---

### R-28 — An auth key "normally … almost never changes" — so **do not rotate it on a timer** **[G]**

**What.** *"The first thing a client application must do is create an authorization key which is
**normally generated when it is first run and almost never changes**."*

**Why this failure is prevented.** Combined with R-06, a well-intentioned "credential rotation" policy
is actively dangerous: rotating means re-authorization, and if the old and new sessions overlap even
briefly, the overlap is exactly what `AUTH_KEY_DUPLICATED` detects. A scheduled rotation job is a
scheduled credential-destruction job.

**Correct behaviour.** Rotate on *events* (revocation, suspected compromise, R-08's relogin deadline),
never on a calendar. Never hold two authorized sessions to the same account at once.

**Source.** `core-mtproto.md` — https://core.telegram.org/mtproto#authorization-and-encryption

---

## 5. User vs bot vs business — three account kinds, three credentials, three capability sets

### R-29 — A bot is a *different authorization*, not a user with a flag **[G]**

**What.** *"To log in as a bot, follow these instructions"*, and the MTProto bot login is
`auth.importBotAuthorization#67a3ff2c flags:int api_id:int api_hash:string bot_auth_token:string =
auth.Authorization`. *"In order to log in as a bot, instead of using the standard login code flow,
simply provide the bot token generated by `@botfather`. **You must still provide your API ID**, as per
user logins. **After successful authorization, you will be able to use most MTProto API methods**, just
as any normal user. Methods that can be called by bots will have a **Both users and bots can use this
method** or **Only bots can use this method** notice."*

**Why this failure is prevented.** "Most" is doing a lot of work in that sentence. A package that
presents one uniform `Client` and a uniform method table lets a caller write `readContacts()` against a
bot and discover the problem as a runtime error, at 3am, in production.

**Correct behaviour.** The account kind is part of the client's type, and the capability set is derived
from it (R-30), not discovered by exception.

**Source.** `bots-api-page.md` — https://core.telegram.org/api/bots#login;
`core-api-auth.md` — https://core.telegram.org/api/auth

---

### R-30 — Which methods a bot **cannot** reach is a published, machine-readable list — read it, don't guess **[G]**

**What.** `core-api-errors.md` documents the fields of the official error database
(https://core.telegram.org/api/errors.json) precisely:

> * `user_only` — The full list of methods that can only be used by users, **not** bots.
> * `bot_only` — The full list of methods that can only be used by bots, **not** users.
> * `business_supported` — The full list of methods that can be used by bots over a business connection with `invokeWithBusinessConnection`.
> * `unauthed_allowed` — The full list of methods that can be used by not yet logged in connections.

with the worked example: `"user_only": ["account.deleteAccount"]`, `"bot_only":
["messages.setInlineBotResults"]`, `"business_supported": ["messages.sendMessage"]`, `"unauthed_allowed":
["auth.sendCode"]`.

**Why this failure is prevented.** Telegram has already done the enumeration. Reconstructing it by
trial and error produces a capability table that is wrong at the edges, silently incomplete, and
stale — because methods gain and lose bot-access with layers. A package that hardcodes a bot-can /
user-cannot list is shipping a claim it cannot keep.

**Correct behaviour.** Consume `user_only` / `bot_only` / `business_supported` / `unauthed_allowed` from
the generated error database (this repo already generates from committed schema) and derive the
capability check from them. Where a method is absent from all three lists, say so explicitly rather
than assuming.

**Source.** `core-api-errors.md` — https://core.telegram.org/api/errors#error-database;
database at https://core.telegram.org/api/errors.json

---

### R-31 — A bot cannot open a conversation; a human must open it first **[G]**

**What.** *"**Bots can't start conversations with users.** A user must either add them to a group or
send them a message first. People can search for your bot's username or start a chat via its unique
`t.me/bot_username` link."*

**Why this failure is prevented.** This is the single most common "my bot is broken" report that is not
a bug. The send succeeds as a request and fails at delivery; the consuming app sees no error until it
tries. Code that assumes "I have the chat id, therefore I can message this user" is wrong for every
user who has never interacted with the bot.

**Correct behaviour.** Treat "has the user ever started the bot" as **required state** the app tracks
per user, and gate outbound sends on it. On first contact, there is no chat id — the id arrives *with*
the user's message.

**Source.** `bots-main.md` — https://core.telegram.org/bots#how-are-bots-different-from-users

---

### R-32 — A bot's numeric id is the stable key and `@username` is not **[G]+[C]**

**What.** `getMe` returns the bot as a `User`. Bot usernames: *"Bot usernames normally require a 'bot'
suffix, but some bots don't have them – such as `@stickers`, `@gif`, `@wiki` or `@bing`"* and *"Anyone
can **assign collectible usernames** to bots, including those without the 'bot' suffix."* Telethon:
`Session.get_input_entity` exists because *"the user only provided its ID or wishes to use a cached
username to avoid extra RPC"* — i.e. usernames are a cache key that can go stale. **[C]**

**Why this failure is prevented.** Using `@username` as the persisted identity of a bot or a user
produces a foreign key that breaks when the username changes, is reassigned, or was never unique to
begin with. The framework makes the resolution explicit rather than implicit for a reason.

**Correct behaviour.** Persist the **numeric id**. Resolve usernames through a cache with a miss-path
to `getMe`/entity resolution, never as the primary key.

**Limit.** ⚠️ No captured Telegram page states the numeric-id-preferred rule in these words. The
*evidence* is the existence of `collectible usernames` + the framework's explicit id-or-username
resolution layer. See §13.

**Source.** `bots-main.md` — https://core.telegram.org/bots#bot-links; `telethon-sessions-mod.md` —
https://docs.telethon.dev/en/stable/modules/sessions.html

---

### R-33 — A bot token is a bearer credential with **full control**, and revocation is a BotFather action **[G]**

**What.** *"Your **bot token** is its unique identifier – store it in a **secure place**, and only share
it with people who need direct access to the bot. **Everyone who has your token will have full control
over your bot.**"* Revocation: *"If your existing token is **compromised** or **you lost it** for some
reason, use the `/token` command to generate a new one."* For managed bots the cycle is API-level:
`getManagedBotToken`, and *"You can use `replaceManagedBotToken` to revoke the current token and
generate a new one when needed."*

**Why this failure is prevented.** There is no server-side "rotate" call for an ordinary bot token — the
remedy is a **human in a BotFather chat**. A package that offers no revocation workflow is offering no
remedy at all for the most likely credential incident. The webhook-auth advice in `bots-faq.md`
concedes the same asymmetry in the other direction: *"we recommend using a secret path in the URL you
give us … Since nobody else knows your bot's token"* — the token *is* the only shared secret.

**Correct behaviour.** Token handling equals password handling (R-04). Provide an operator-facing
"rotate this bot's token" runbook, not just storage.

**Source.** `bots-main.md` — https://core.telegram.org/bots#how-do-i-create-a-bot;
`bots-features.md` — https://core.telegram.org/bots/features#generating-an-authentication-token and
`#sharing-your-management-bot`; `bots-faq.md` — https://core.telegram.org/bots/faq

---

### R-34 — Bot API `logOut` is a **one-way, 10-minute** door **[G]**

**What.** *"Use this method to log out from the cloud Bot API server before launching the bot locally.
You **must** log out the bot before running it locally, otherwise there is no guarantee that the bot
will receive updates. After a successful call, **you can immediately log in on a local server, but will
not be able to log in back to the cloud Bot API server for 10 minutes.**"*

**Why this failure is prevented.** It is the only documented, timed, irreversible credential transition
on the Bot API. A package that treats `logOut` as a symmetric "switch backend" call will strand a
production bot in local-server mode for 10 minutes with no update delivery.

**Correct behaviour.** `logOut` is a terminal-ish transition with a **mandatory 10-minute exclusion
window** on the cloud endpoint, and it must be modelled as such in any deployment tooling.

**Source.** `botsapi.md` — https://core.telegram.org/bots/api#logout

---

### R-35 — A business connection is a **revocable rights grant**, not a session **[G]**

**What.** The `BusinessConnection` object: `id`, `user`, `user_chat_id`, `date`, `rights`, `is_enabled`
— *"`True`, if the connection is active"*. The rights are enumerated (`BusinessBotRights`): `can_reply`
— *"`True`, if the bot can send and edit messages in the private chats that had **incoming messages in
the last 24 hours**"* — plus `can_read_messages`, `can_delete_sent_messages`, `can_delete_all_messages`,
`can_edit_name`, `can_edit_bio`, `can_edit_profile_photo`, `can_edit_username`,
`can_change_gift_settings`, `can_view_gifts_and_stars`, `can_convert_gifts_to_stars`,
`can_transfer_and_upgrade_gifts`, `can_transfer_stars`, `can_manage_stories`. The operational
instruction: *"Handle incoming `BusinessConnection` updates, signaling that a user has **established**,
**edited** or **ended** a Business Connection with your bot"* and *"**Check your bot's permissions in the
`rights` field of the latest BusinessConnection update**"*. And the boundary: *"Some actions are limited
to eligible private chats with recent incoming messages and require a `business_connection_id`."*

**Why this failure is prevented.** Three independent volatilities: the grant is **revocable** at any
time (`is_enabled`), the **rights can be edited down** mid-session, and the reply window is **24 hours**
and sliding. A bot that caches `can_reply: true` at connect time will attempt sends the user has since
withdrawn rights for. And the failure is silent — Telegram's own words for the delete case: *"The bot
may not have access to the chat or the corresponding user."*

**Correct behaviour.** Read rights from the **latest** `BusinessConnection` update on every action, not
from connect time. Treat `is_enabled: false` as revoking the grant immediately. Enforce the 24-hour
incoming-message window locally rather than discovering it as a failure.

**Source.** `bots-features.md` — https://core.telegram.org/bots/features#business-bots;
`botsapi.md` — https://core.telegram.org/bots/api#businessbotrights, `#businessconnection

---

### R-36 — Frozen accounts are **read-only**, and the two frozen errors mean different things **[G]**

**What.** *"Frozen accounts are in read-only mode, and invoking many methods will emit one of the
following errors: `FROZEN_METHOD_INVALID` (420): the specified method cannot be used at all by frozen
accounts. `FROZEN_PARTICIPANT_MISSING` (400): even if the specified method can be used by frozen
accounts, the specified peer cannot be accessed by frozen accounts."* Plus a documented discovery
procedure: on `FROZEN_METHOD_INVALID`, *"clients should invoke `help.getAppConfig` to obtain the
following newly populated fields"* — `freeze_since_date`, `freeze_until_date`, `freeze_appeal_url`.
*"Frozen accounts are deleted after a specific amount of time, unless an appeal is submitted and
accepted."*

**Why this failure is prevented.** This is the one place in the domain where Telegram tells the client
to make an extra call to understand an error — so a package with a static error table cannot offer the
appeal path at all. `FROZEN_PARTICIPANT_MISSING` is the more deceptive of the two: the method is
legal, the *peer* is not, and a client that maps it onto a generic "bad request" tells the user to fix
their input when their account is frozen.

**Correct behaviour.** Both errors → account-level terminal-ish state, not request-level. Fetch the
freeze metadata on `FROZEN_METHOD_INVALID` and surface `freeze_appeal_url` to the user.

**Source.** `core-api-auth.md` — https://core.telegram.org/api/auth#frozen-accounts

---

## 6. 2FA / SRP — the requirements a package must not get wrong

### R-37 — `SESSION_PASSWORD_NEEDED` is a protocol state, not a prompt to guess at **[G]**

**What.** *"When trying to sign in using `auth.signIn`, an error **400 `SESSION_PASSWORD_NEEDED`** may be
returned, if the user has two-factor authentication enabled. In this case, instructions for
SRP 2FA authentication must be followed."* Invalid password → *"`PASSWORD_HASH_INVALID` RPC error."*

**Why this failure is prevented.** The sign-in flow appears to have succeeded and has not produced a
session. A client that treats the 400 as a failed sign-in throws away the `phone_code_hash` and starts
over, and a client that retries `auth.signIn` with the same code hits the code-expiry path instead.

**Correct behaviour.** A distinct, named login state. The `phone_code_hash` is retained; the flow
branches to SRP and returns to authorized state on success.

**Source.** `core-api-auth.md` — https://core.telegram.org/api/auth#2fa

---

### R-38 — The password is never sent. `M1` is, and it must be computed exactly **[G]**

**What.** The full SRP construction is specified: `x := PH2(password, salt1, salt2)` where
`PH1(password, salt1, salt2) := SH(SH(password, salt1), salt2)`, `SH(data, salt) := H(salt | data | salt)`,
`H := sha256`, and `PH2` applies *"PBKDF2 with 100000 iterations using sha512"* to `PH1`, re-salted with
`salt2`. Client computes `v := pow(g, x) mod p`, server already holds `v`. Session keys:
`s_a := pow(t, a + u*x) mod p` with `t := (g_b - k_v) mod p`, `k_a := H(s_a)`. The proof:
`M1 := H(H(p) xor H(g) | H(salt1) | H(salt2) | g_a | g_b | k_a)`, sent with `g_a` and `srp_id`. Server
computes `M2` with `k_b`; *"If everything was done correctly, `M1 === M2`."*

⚠️ Note the deliberate deviation from RFC 2945: *"PBKDF2 is used to additionally rehash the `x`
parameter, obtained using a method similar to the one described in RFC 2945 (`H(s | H(I | password | I) | s)`
instead of `H(s | H(I | ":" | password)`)"* — and `I`→`salt1`, `s`→`salt2`. *"In all cases where
concatenation of numbers passed to hashing functions is done, the numbers must be used in **big-endian
form, padded to 2048 bits**; all math is modulo `p`."*

**Why this failure is prevented.** The deviation is invisible and fatal. An implementation that follows
RFC 2945 faithfully produces a wrong `M1` and gets `PASSWORD_HASH_INVALID` for a **correct password** —
which the natural (and completely wrong) response is to tell the user their password is wrong. This is
the single highest-risk off-by-a-concatenation in this document.

**Correct behaviour.** Implement the algorithm as written, byte for byte, including the two substitutions.
Treat `PASSWORD_HASH_INVALID` as *"my implementation or the password is wrong"*, never as a
user-facing "incorrect password" claim without having verified the first.

**Source.** `api-srp.md` — https://core.telegram.org/api/srp#checking-the-password-with-srp

---

### R-39 — Validate the SRP prime too — the same safe-prime rule, the same failure **[G]**

**What.** *"The client is expected to check whether **p** is a safe 2048-bit prime … and that **g**
generates a cyclic subgroup of prime order (p-1)/2."* Telegram adds: *"**After `g` and `p` have been
checked by the client, it makes sense to cache the result** … **This cache might be shared with one used
for Authorization Key generation.**"* And on entropy: *"If the client has an inadequate random number
generator, it makes sense to use the **`secure_random` of `account.password`** as additional seed."*

**Why this failure is prevented.** Identical to R-24, in a different handshake, and — critically —
**the same cache can serve both**. A package that validates `dh_prime` but not the SRP `p` has closed
half the hole. It also tells you the correct factoring of the work: one prime-validation routine, two
call sites.

**Correct behaviour.** One shared, cached safe-prime validator used by both the auth-key handshake and
the SRP flow. Seed randomness from `secure_random` when the local RNG is not trusted.

**Source.** `api-srp.md` — https://core.telegram.org/api/srp#checking-the-password-with-srp

---

### R-40 — Probe with an *empty* password first, and branch on the error. This is the documented flow **[G]**

**What.** *"The usual flow for invoking such methods is to first invoke the method passing an
`inputCheckPasswordEmpty` (as if no password is configured, even if one is actually configured); then,
according to the returned RPC error, proceed to: `PASSWORD_HASH_INVALID` — The 2FA password insertion
flow, the re-invoke the method with the user-provided password; `PASSWORD_MISSING` — The 2FA password
setup flow, then re-invoke the method with the newly provided password; All other RPC errors — Show an
error message."* Telegram's stated reason: *"This flow is useful to **avoid race conditions with other
currently logged-in sessions that may change the password.**"*

**Why this failure is prevented.** Two separate reasons, both non-obvious. (a) It is a **race-avoidance
protocol**: if a user's other session changes the password between your probe and your use, the probe
already told you which world you are in. (b) A client that prompts for a password *unconditionally*
pays the whole SRP cost — 100 000 PBKDF2 iterations — on every protected method call for users who have
no 2FA at all.

**Correct behaviour.** Implement the probe literally. `inputCheckPasswordEmpty` is a *deliberate lie to
the server*, and it is the documented way to learn which branch applies.

**Source.** `api-srp.md` — https://core.telegram.org/api/srp#using-the-2fa-password

---

### R-41 — `PASSWORD_TOO_FRESH` and `SESSION_TOO_FRESH` are 24-hour clocks, not FloodWaits **[G]**

**What.** Four errors for password verification *after login*:

- `PASSWORD_MISSING` — no 2FA password configured but one is **required**.
- `PASSWORD_TOO_FRESH_%d` — *"The 2FA password was modified less than 24 hours ago, try again in `%d` seconds."*
- `SESSION_TOO_FRESH_%d` — *"This session was created less than 24 hours ago, try again in `%d` seconds."*
- `PASSWORD_HASH_INVALID` — invalid password, or an empty input where one was required.

**Why this failure is prevented.** `PASSWORD_TOO_FRESH` carries a `%d` and looks exactly like a
FloodWait to a client that dispatches on shape. Routing it into the FloodWait machinery is not merely
suboptimal: `SESSION_TOO_FRESH` can be **structurally unsatisfiable** by retry, because the thing that
must age 24 hours is *this session's own creation*, and a client that reacts by reconnecting to get a
fresher session gets a fresher session that is, by definition, also too fresh. The retry loop is
guaranteed not to terminate.

**Correct behaviour.** Distinct error class from FloodWait. Honour the `%d` as a one-shot scheduled
retry. **Do not reconnect to obtain a fresh session** when the error is `SESSION_TOO_FRESH`.

**Source.** `api-srp.md` — https://core.telegram.org/api/srp#using-the-2fa-password
(`SESSION_TOO_FRESH`'s unsatisfiability-by-reconnect is **[U]**, an inference from the quoted text.)

---

### R-42 — Setting, changing and **removing** a 2FA password are three different operations **[G]**

**What.** *"If a password is already set, generate an `InputCheckPasswordSRP` object as per checking
passwords with SRP, and insert it in the `password` field … **To remove the current password, pass an
empty `new_password_hash`** … To set a new password, use the SRP parameters and the KDF algorithm
obtained using `account.getPassword` … **just append 32 sufficiently random bytes to the `salt1`,
first.** Proceed as for checking passwords with SRP, **just stop at the generation of the `v` parameter,
and use it as `new_password_hash`: `v := pow(g, x) mod p`. As usual in big endian form, padded to 2048
bits."* And: *"if the user already knows their 2FA password and simply wants to disable 2FA, **the same
process used to enable the password must also be used to disable it**."*

**Why this failure is prevented.** `v` is a **verifier**, not a password — and it is derived with a
*different salt1* than the SRP login path uses. Reusing the login `salt1` produces a `new_password_hash`
that is not the value the server expects. Removal is an **empty string**, not a null and not an
omitted field, and removing requires the current password *first*.

**Correct behaviour.** Three named operations with three distinct payload shapes. Store the 2FA password
as a secret (it is a credential — R-04's hygiene); store `v` as a verifier that must never be treated
as reversible.

**Source.** `api-srp.md` — https://core.telegram.org/api/srp#setting-a-new-2fa-password

---

### R-43 — Recovery has three paths with three different preconditions, and only one is instant **[G]**

**What.** *"If the user has forgotten their 2FA password, the following recovery options are
available: **Logged-in sessions only: password reset**; **Loggedged-in and not logged-in sessions: email
recovery**; **Not logged-in sessions: account deletion**."*

- **Password reset** — `account.resetPassword` only *"can be requested from logged-in sessions only."*
  It *"will initially return a `account.resetPasswordRequestedWait` constructor and **start a 7-day
  server-side timer**, during which the user can abort the reset process … using `account.declinePasswordReset`."*
  When the time comes it *"is invoked once more, returning a `account.resetPasswordOk`"*. If a reset was
  recently cancelled, *"`account.resetPasswordFailedWait` will be returned by the initial
  `account.resetPassword` call, and they must wait until the specified date before requesting another."*
- **Email recovery** — *"can be requested from logged in sessions, **and from non-logged in sessions if
  the user has successfully provided the login code**"*, and *"the account must have an associated
  **recovery email**."* Three methods: `auth.requestPasswordRecovery` → `auth.checkRecoveryPassword` →
  `auth.recoverPassword` (which *"delete[s] the current 2FA password"*).
- **Account deletion** — *"If the user has successfully provided the login code, but they forgot their 2FA
  password and they don't have access to any other logged-in session, the account can be deleted."*

**Why this failure is prevented.** The 7-day timer is the detail that breaks naive implementations. A
client that calls `resetPassword`, sees a non-`Ok` constructor, and reports "recovery failed" has
started a process that **cannot be cancelled for a week** and is invisible to the user. And `resetPassword`
is a **destructive-adjacent** operation with a decline path that must be surfaced.

**Correct behaviour.** Three named recovery paths with their preconditions stated up front. The reset
timer is a first-class pending state with a visible deadline and a decline action. Deletion is never
offered as a recovery *option* without stating that it is deletion.

**Source.** `api-srp.md` — https://core.telegram.org/api/srp#password-recovery

---

## 7. Login-code delivery — why "text me the code" is the wrong requirement

### R-44 — `auth.SentCodeType` is a 12-way union and the client must branch on it **[G]**

**What.** Telegram: *"The system will automatically choose how to send the authorization code; there are
**multiple possible ways** the code can arrive, signaled to the client via the `type` field."* The
members: `sentCodeTypeApp`, `sentCodeTypeSms`, `sentCodeTypeCall`, `sentCodeTypeFlashCall`,
`sentCodeTypeMissedCall`, `sentCodeTypeEmailCode`, `sentCodeTypeSetUpEmailRequired`,
`sentCodeTypeFragmentSms`, `sentCodeTypeFirebaseSms`, `sentCodeTypeSmsWord`, `sentCodeTypeSmsPhrase` —
plus the distinct top-level `auth.sentCodeSuccess` and `auth.sentCodePaymentRequired`.

The word-shaped ones carry *partial* secrets: `sentCodeTypeSmsWord` — *"the code was sent via SMS
containing a single word, which is the SMS code to use. The `beginning` flag, if set, contains the first
letter of the secret word"*; `sentCodeTypeSmsPhrase` likewise with *"the first word of the secret
phrase"*. `sentCodeTypeFlashCall` — *"the phone code will then be **the phone number itself**, just make
sure that the phone number matches the specified pattern"*. `sentCodeTypeMissedCall` — *"The last digits
of the phone number that calls are the code"*.

**Why this failure is prevented.** A package whose login form is "enter the code we texted you" cannot
render five of these states at all, and the two word/phrase types change the *shape of the expected
input* — the user is entering a **word or phrase**, not five digits. `sentCodeTypeSuccess` means there
is **no code to enter at all** and the session is already authorized (R-45).

**Correct behaviour.** The login UI is a state machine over `SentCodeType`, not a form. Each variant
renders its own input affordance and its own validation rule.

**Source.** `core-api-auth.md` — https://core.telegram.org/api/auth#code-types

---

### R-45 — `future_auth_token` is a **logged-out-session login bypass**, and it is a bounded local database **[G]**

**What.** *"When invoking `auth.logOut` on a previously authorized session, the server may return a
`future_auth_token`, which **should be stored in the local database**. A `future_auth_token` is also
contained in the `auth.authorization` returned when logging in. **At all times, the future auth token
database should contain at most 20 tokens: evict older tokens as new tokens are added to stay below
this limit.** When invoking `auth.sendCode`, **all future auth tokens present in the database should be
provided to `codeSettings.logout_tokens`.**"*

And then the consequence: *"If any of the future auth tokens matches the account we're trying to login
into and the token hasn't expired: If 2FA is **not** enabled, `auth.sendCode` will directly return an
`auth.sentCodeSuccess` constructor with session info, **indicating the session is authorized**. If 2FA is
**enabled**, `auth.sendCode` will return a `SESSION_PASSWORD_NEEDED` RPC error, **asking the user to
enter the 2FA password, without sending any authorization code.**"*

**Why this failure is prevented.** This is a **silent login**: the client never receives a code, and
never asks the human for one. A client that treats "no `phone_code_hash`" as an error loops; a client
that prompts for a code anyway shows a form the user cannot fill. And it does not bypass 2FA — it
*bypasses to the 2FA prompt*, which is a different and easy-to-miss distinction.

**Correct behaviour.** Store future auth tokens on logout (they are credentials — R-04's hygiene, and
they are bounded to 20 with oldest-first eviction). Send **all** of them, not the matching one. Handle
`sentCodeSuccess` and `SESSION_PASSWORD_NEEDED`-with-no-code as normal success-adjacent states.

**Source.** `core-api-auth.md` — https://core.telegram.org/api/auth#future-auth-tokens

---

### R-46 — The resend ladder is a queue, not a retry **[G]**

**What.** `auth.SentCode` carries `next_type` (*"Phone code type that will be sent next, if the phone
code is not received within `timeout` seconds: to send it use `auth.resendCode`"*) and `timeout`. And:
*"If the same happens again, you can use `auth.resendCode` with the `next_type` returned by the previous
call."* To cancel: `auth.cancelCode`.

**Why this failure is prevented.** The delivery ladder is a **queue of alternative channels**, ordered
by the server. A client that retries the same channel, or that offers a single "resend" button
unconditionally, both mis-handle it: the ladder's order exists because some channels are slower or
unavailable in some regions.

**Correct behaviour.** Drive the ladder from `next_type`. One resend per `timeout`, escalating per the
server's instruction, with `cancelCode` as the terminal state. Preserve `phone_code_hash` across the
whole ladder — *"to be stored and reused in later method calls"*.

**Source.** `core-api-auth.md` — https://core.telegram.org/api/auth#code-types

---

### R-47 — Invalidating a leaked login code is the client's **security duty** **[G]**

**What.** *"Telegram's servers will automatically invalidate login codes if they are sent by the user to
another Telegram chat … however, **clients should also manually and immediately invalidate login codes**
if the user attempts to screenshot or forward a message sent by the login notification service user
(**ID `777000`**) containing login codes."* The detection predicate is fully specified: a message that is
sent by user `777000` **AND** is a text message (not media) **AND** contains *"one or more login codes,
defined as a sequence of **5 to 7 decimal digits**, optionally interleaved with or followed by any number
of `-` characters"* **AND** is *"either captured in a screenshot by the user OR forwarded by the user to
any chat"* — must trigger `account.invalidateSignInCodes` *"passing the extracted login `codes`
(excluding any `-` characters)."*

**Why this failure is prevented.** This is a **specified obligation with an exact predicate and a named
method**, and it is the one place where a client is asked to act on a *user action* rather than on a
server response. A package that does not implement it leaves account takeover open for any user who
screenshots their login code — the most ordinary accident in the world.

**Correct behaviour.** Implement the four-part predicate exactly (including the digit-count range and
the `-` exclusion) and call `account.invalidateSignInCodes` immediately on a match.

**Source.** `core-api-auth.md` — https://core.telegram.org/api/auth#invalidating-login-codes

---

### R-48 — There is a per-phone daily login-attempt cap, and test numbers exist to avoid hitting it **[G]**

**What.** *"Each phone number is limited to only a certain number of login attempts per day (e.g. **5**,
but this is subject to change), after which the API will return a FLOOD error until the next day. **This
might not be enough for testing the implementation of User Authorization flows** in client
applications."* The escape hatch: *"There are several reserved phone number prefixes for testing …
specify the phone number as **`99966XYYYY`** … A user like this would always get **XXXXX** as the login
confirmation code (the DC number, repeated five times). Note that the value of X must be in the range of
**1-3** because there are only **3 Test DCs**. When the flood limit is reached for any particular test
number, just choose another number (changing the YYYY random part)."*

And two warnings: *"**Do not store any important or private information in the messages of such test
accounts; anyone can make use of the simplified authorization mechanism – and we periodically wipe all
information stored there.**"* and *"Proceed with User Authorization flows in **Production DCs** only
after you make sure everything works correctly on **Test DCs** first to avoid reaching flood limits."*
Plus a free tier: *"logins with the same phone number with which the `api_id` was registered have more
generous flood limits."*

**Why this failure is prevented.** Testing a login flow against real numbers **burns real users' daily
allowance**. And the number is explicitly non-contractual — *"e.g. 5, but this is subject to change"* — so
hardcoding it produces a client that is wrong on the day it ships.

**Correct behaviour.** Test auth flows against test DCs and `99966XYYYY` numbers, and treat test-account
content as public. Never hardcode the attempt cap.

**Source.** `core-api-auth.md` — https://core.telegram.org/api/auth#test-accounts;
`api-datacenter.md` — https://core.telegram.org/api/datacenter#testing-redirects

---

### R-49 — Two login paths are **official-apps-only**, and one costs money **[G]**

**What.** Firebase: *"**Currently, only mobile official apps can make use of Firebase SMS
authentication**: this means that in some conditions, **only the official applications can receive a
login/signup code via SMS/call.**"* Paid: `auth.sentCodePaymentRequired` — *"this constructor indicates
that due to the high cost of SMS verification codes for the user's country/provider, the user must
purchase a Telegram Premium subscription in order to proceed with the login/signup, **using a flow only
usable by official clients**."* And `auth.reportMissingCode` is marked *"Official apps only"*.

**Why this failure is prevented.** A third-party client in an affected region can reach a state it
cannot exit. *"the `next_type` authentication method must also be used"* is a requirement the client
cannot satisfy, and the resulting condition is not a FloodWait — it is a dead end that looks like one.

**Correct behaviour.** Detect these constructors and report them as terminal-with-explanation, naming
the restriction, rather than entering the resend ladder (R-46) that cannot help.

**Source.** `core-api-auth.md` — https://core.telegram.org/api/auth#code-types and `#paid-auth`

---

### R-50 — Only a **small, enumerated** set of methods work before authorization **[G]**

**What.** Telegram enumerates every method callable on an unauthenticated connection —
`auth.sendCode`, `auth.signIn`, `auth.signUp`, `auth.checkPassword`, `auth.exportLoginToken`,
`auth.importLoginToken`, `auth.importAuthorization`, `auth.importBotAuthorization`, `help.getConfig`,
`help.getAppConfig`, `help.getCountriesList`, `initConnection`, `invokeWithLayer`, and others — and
then: *"**Other methods will result in an error: `401 UNAUTHORIZED`.**"* And: *"As a result of
authorization, the client key, `auth_key_id`, becomes associated with the user, and each subsequent API
call with this key will be executed with that user's identity. **It is best to immediately store the
User ID locally in a binding with the key.**"*

**Why this failure is prevented.** The `401 UNAUTHORIZED` is overloaded — it is both "you have no
credential" (expected, pre-login) and "your credential is dead" (R-07). A single `isAuthorized` flag
cannot distinguish them, and the unauthorized-method list is the difference.

**Correct behaviour.** A pre-authorization call surface is a distinct, bounded phase with its own method
allow-list; the 401 family is interpreted **relative to it**.

**Source.** `core-api-auth.md` — https://core.telegram.org/api/auth#we-are-authorized;
the full list is also machine-readable as `unauthed_allowed` (R-30).

---

## 8. Privacy scope — what a consuming app must do about messages it never sees

*(Sister requirements live in `research-content-media.md` §5 R45–R48; this section states the
**application-level obligation**, which that document does not cover.)*

### R-51 — Privacy mode is a **filter on the delivered stream**, not a fetch-time option **[G]**

**What.** *"By default, **all bots** added to groups run in Privacy Mode and only see relevant messages
and commands: Commands explicitly meant for them (e.g. `/command@this_bot`). General commands (e.g.
/start) **if the bot was the last bot to send a message to the group.** Inline messages sent via the bot.
Replies to any messages implicitly or explicitly meant for this bot."* And unconditionally: *"All bots
will also receive, **regardless of privacy mode**: All service messages. All messages from private
chats. All messages from channels where they are a member."*

Privacy mode is *"**enabled by default** for all bots, except bots that were added to a group as admins
(bot admins always receive all messages). **It can be disabled so that the bot receives all messages
like an ordinary user (the bot will need to be re-added to the group for this change to take effect).**"*
Telegram's own recommendation: *"We only recommend doing this in cases where it is **absolutely
necessary** … In most cases, using the force reply option for the bot's messages should be more than
enough."*

**Why this failure is prevented.** Three separate traps. (a) The filter is applied by the server before
delivery, so no amount of client-side configuration, `getUpdates` parameter, or `allowed_updates` value
recovers a filtered message — **the data does not exist on the wire**. (b) The default is *on*, so
absence is the expected case. (c) Disabling it **requires re-adding the bot**, so the configuration
change is not instantaneous, which means "I disabled it and it still doesn't work" is a *correct
observation of a correct change*.

**Correct behaviour.** The application must be able to state, per chat, whether it is operating under
privacy mode, and must never infer "no such message" from "no update arrived."

**Source.** `bots-features.md` — https://core.telegram.org/bots/features#privacy-mode;
`bots-main.md` — https://core.telegram.org/bots#how-are-bots-different-from-users

---

### R-52 — Each message reaches **at most one** privacy-enabled bot, and replies win **[G]**

**What.** *"Note that each particular message can only be available to **one** privacy-enabled bot at a
time, i.e., a reply to bot A containing an explicit command for bot B or sent via bot C will only be
available to bot A. **Replies have the highest priority.**"*

**Why this failure is prevented.** With two bots in one group, a message that "should" reach bot B
(replies have the highest priority for A) does not. The bot that owns the group sees a command
addressed to a *different* bot and never receives it, and vice versa. Neither bot is malfunctioning and
neither can see the other's stream — so the failure is invisible from inside either process.

**Correct behaviour.** In a multi-bot group, absence is **ambiguous by construction**. Any shared state
must be sourced from a channel that does not depend on a bot receiving the message.

**Source.** `bots-faq.md` — https://core.telegram.org/bots/faq#what-messages-will-my-bot-get

---

### R-53 — Bot-to-bot visibility is off **by default on every mode**, and has three narrow, opt-in exceptions **[G]**

**What.** *"Bots talking to each other could potentially get stuck in unwelcome loops. To avoid this, we
decided that **bots will not be able to see messages from other bots regardless of mode.**"* And: *"On
Telegram, bots generally **cannot see** messages from other bots. However, in specific contexts,
Bot-to-bot communication **is allowed**"* — the three contexts being: `/command@OtherBot` or a direct
reply in a group; private messages between bots by `@username` (requires the mode on **both** bots);
and business-account-mediated messages (requires it on the sender). *"Regardless of context, you should
make sure _Bot-to-Bot Communication Mode_ is enabled for your bot in @BotFather."*

Plus a loop requirement: *"Bot-to-bot communication can easily result in **infinite interaction
loops**. When enabling this feature, you must implement safeguards to ensure interactions terminate."*
Telegram names them — deduplicate, rate-limit, bound depth and timeout — and warns: *"**Your bot must
remain stable even if another bot intentionally responds instantly and continuously.** Failure to handle
loops properly may lead to degraded performance or **platform restrictions**."*

**Why this failure is prevented.** The stated reason is loops, and the guarantee is symmetric: *neither*
bot can see the other's messages, so an agent-to-agent pipeline cannot be built on either side alone
unless the opt-in is made. And the opt-in is not free — enabling it creates an adversarial input
surface, and Telegram explicitly states the platform may restrict a bot that handles it badly.

**Correct behaviour.** Bot-to-bot is **off by default and the default is a guarantee**, not a heuristic.
Enabling it is a decision that obliges loop safeguards; the package must supply them (dedup + rate limit
+ bounded depth) rather than documenting the obligation and moving on.

**Source.** `bots-faq.md` — https://core.telegram.org/bots/faq#why-doesnt-my-bot-see-messages-from-other-bots;
`bots-features.md` — https://core.telegram.org/bots/features#bot-to-bot-communication and
`#loop-prevention-requirements`

---

### R-54 — Guest mode grants **no history and no participant list**, and one reply only **[G]**

**What.** *"When a user mentions a guest bot … or replies to one of its messages, the bot receives a
dedicated update and is able to **issue one reply**. This allows the bot to: **Receive Context** from a
dedicated update … **Respond Directly** with a message back to the chat where the interaction
occurred, **even without being a participant**."* And the limits: *"Guest mode **does not** grant access
to a chat's message history or participant list. Similarly, **the guest bot won't receive updates about
future messages in the chat unless it is mentioned again or directly replied to.**"* Plus: *"You can
mention up to **3** guest bots in your message at the same time."*

**Why this failure is prevented.** A stateless bot looks like a fully-joined bot to the consuming app: it
can post in a chat it is not in. If the app models that as membership, it will then expect history and
future updates — which are contractually absent.

**Correct behaviour.** Guest participation is a distinct, one-shot, context-carrying interaction. The app
must not build state on it.

**Source.** `bots-features.md` — https://core.telegram.org/bots/features#guest-bots

---

### R-55 — Command **scope is not authorization**, and the Bot API tells you so explicitly **[G]**

**What.** *"Keep in mind that Bot API updates **will not contain any information** about the scope of a
command sent by the user – in fact, **they may contain commands that don't exist at all in your bot**.
Your backend should **always** verify that received commands are valid and **that the user was
authorized to use them regardless of scope.**"*

**Why this failure is prevented.** A command's *existence* is a UI affordance, not a server-enforced
permission. Code that registers handlers per `BotCommandScope` and treats dispatch as authorization is
wrong for three independent reasons — the scope is not in the update, unknown commands arrive, and scope
itself is client-side presentation.

**Correct behaviour.** Dispatch by intent; authorize separately; treat `setMyCommands` as presentation
only.

**Source.** `bots-features.md` — https://core.telegram.org/bots/features#command-scopes

---

## 9. Multi-account

### R-56 — An account is the unit of credential, quota **and** single-writer — and multi-account is not multi-session **[G]**

**What.** Combined from R-06/R-12/R-15: the auth key is the credential; `tmp_sessions` bounds parallel
*main* sessions over that credential; media sessions are exempt but never carry updates and never
carry other methods.

**Why this failure is prevented.** The natural multi-account design — "N workers, each taking an account
from a pool" — is correct. The natural scale-out design — "N workers, each taking a *share* of one
account" — is **not expressible in this protocol**, because update assignment across main sessions is
*"chosen randomly"* (R-14). A team that reaches for it gets either duplicate suppression problems (the
delivery lane's R-19/R-22) or `AUTH_KEY_DUPLICATED`.

**Correct behaviour.** Fan out across accounts. Serialize per account. Parallelize media per account.
Each of the three is a **separate, independently-configurable** limit.

**Source.** `api-datacenter.md` — https://core.telegram.org/api/datacenter#parallel-sessions

---

### R-57 — One writer per credential, enforced by a lease the credential can hold across a restart **[U]**

**Why this failure is prevented.** R-12 gives the constraint and R-16 gives its name on the other
surface, but **no captured Telegram page specifies a remedy.** This requirement is the design conclusion,
and it is marked **[U]** accordingly: the *constraint* is documented (R-12, R-16), the *mechanism* is not.

The design consequence of R-12's precise wording — *"from the same or different IP addresses"* — is that
the guard cannot be an in-process lock, a pidfile on local disk, or anything scoped to one host. It has
to be held in storage that all possible dialers can see, and it has to survive a crash, because a crash
is precisely the moment a stale holder and a fresh holder overlap.

**Correct behaviour.** A single-writer lease per account, in shared storage, with a fencing token, taken
before the first `send` and released on shutdown. On losing the lease, **stand down** — do not reconnect
and do not retry.

**Source.** Constraint: `api-datacenter.md`, `core-api-errors.md` (R-12/R-16). Mechanism: **[U]** — no
capture specifies one.

---

## 10. "Bot API reaches X that MTProto does not / and MTProto reaches X that the Bot API does not"

This is the requirement that a package claiming to "cover the Telegram side of an app" must state
explicitly. **Scope note:** `research-content-media.md` §7 covers the *content and media* surface
split. This section covers the **auth, session and identity** surface — a different axis — and both are
needed, because a package can be correct about one and wrong about the other.

### 10a. What the **Bot API** reaches that an **MTProto user session** does not

| # | Capability | Source |
| --- | --- | --- |
| B1 | **No login flow at all.** A token replaces one: *"simply provide the bot token"*. No phone number, no code, no 2FA, no `api_id`/`api_hash` — and for a pure Bot API client, not even an auth key. | `bots-api-page.md` — /api/bots#login |
| B2 | **Local Bot API server.** A self-hosted `tdlib/telegram-bot-api`, and a documented migration dance between it and the cloud (`logOut`, then a 10-minute exclusion — R-34). The cloud client cannot be moved to local and back inside 10 minutes. | `botsapi.md` — /bots/api#logout; `bots-features.md` — #local-bot-api |
| B3 | **An `api_id`/`api_hash` pair the package never has to hold.** MTProto bots need both *"as per user logins"*; the Bot API does not. | `bots-api-page.md` — /api/bots#login |
| B4 | **Bot-to-bot and guest-mode surfaces**, with their own BotFather modes. MTProto user sessions have no such modes because the restriction does not apply to them. | `bots-features.md` — #bot-to-bot-communication, #guest-bots |
| B5 | **Command scopes** as a first-class object type (`BotCommandScope`), with a documented warning that they are not authorization (R-55). | `bots-features.md` — #command-scopes |
| B6 | **`BusinessBotRights` as a typed, enumerated rights object** with 13 named booleans, delivered on every `BusinessConnection` update. An MTProto user session has no equivalent — it simply *is* the account. | `botsapi.md` — /bots/api#businessbotrights |

### 10b. What an **MTProto session** reaches that the **Bot API** does not

| # | Capability | Source |
| --- | --- | --- |
| M1 | **The full user API.** *"`user_only` — The full list of methods that can only be used by users, not bots"*, published machine-readably (R-30). The Bot API exposes no user-session methods at all. A user-session MTProto client reaches all of them; a bot cannot. | `core-api-errors.md` — /api/errors#error-database |
| M2 | **2FA, phone-code delivery, future auth tokens, QR and passkey login, login-email verification, test-DC numbers** — an entire credential lifecycle the Bot API has no representation of. Telegram's own pointer: bots log in *"instead of using the standard login code flow"*. | `core-api-auth.md`, `api-srp.md` |
| M3 | **DC topology as a first-class concept**: `help.getConfig`, `dcOption`, `this_dc`, media-only and CDN DCs, the 303 redirect family, `auth.exportAuthorization`/`importAuthorization`. The Bot API is HTTP-to-one-endpoint and has none of it — *"no HTTP connection, no 'polling' or 'web hooks'"*. | `api-datacenter.md`; `[C]` `telethon-botapi-vs-mtproto.md` |
| M4 | **Multi-DC file addressing.** Every `document` / `photo` / `encryptedFile` / `userProfilePhoto` / `chatPhoto` carries `dc_id`, and *"A file saved by a user with `upload.saveFilePart` will be available for direct download only from the DC where the query was executed."* The Bot API's `file_id` carries no DC. | `api-datacenter.md` — #file-access |
| M5 | **PFS and temporary auth keys** — `p_q_inner_data_temp_dc`, `auth.bindTempAuthKey`, `tmp_auth_key` in the session store. No Bot API analogue. | `mtproto-auth_key.md`; `telethon-sessions-mod.md` (`tmp_auth_key`) |
| M6 | **The wire itself.** *"The protocol used between you and the server is much more compact than HTTP requests with responses in wasteful JSON"*, and — the operational point — *"even if their Bot API endpoint is down, you can still have connection to Telegram directly."* | `[C]` `telethon-botapi-vs-mtproto.md` |
| M7 | **Method-level capability control from the server** (`business_supported`, `user_only`, `bot_only`) so that one client can serve all three account kinds coherently. | `core-api-errors.md` — /api/errors#error-database |

### 10c. The honest one-line framing

**The Bot API is an HTTP surface in front of a bot backend, with a token as the only credential and no
DC topology. MTProto is the wire, with an auth key as the credential and DC topology as part of the
protocol.** The Bot API is not a subset reached over HTTP — it is a different deployment with different
guarantees, which is why *"it works on the Bot API"* and *"it works on MTProto"* are not the same claim
and a package must not imply that they are.

*(`[C]`-sourced framing: Telethon's own "HTTP Bot API vs MTProto" page describes the Bot API as
*"simply an HTTP endpoint which translates your requests to it into MTProto calls through tdlib"*, and
MTProto clients as reaching *"full control of what your bot can do"* — the framework that sells MTProto
is the honest source for the difference, and it is a vendor claim.)*

---

## 11. What a package must therefore guarantee to a consuming developer

**Falsifiable promises only.** Each is a statement a developer can test, and a test can refute.

### Credential

1. **A session string or session file is never written to a path the caller did not name**, is never
   logged, and is redacted by default in every diagnostic surface. *(R-04, R-05)*
2. **`AUTH_KEY_DUPLICATED` halts the account and never triggers a reconnect.** It is surfaced as a
   named, terminal state requiring re-login. *(R-06)*
3. **`SESSION_REVOKED`, `SESSION_EXPIRED`, `AUTH_KEY_UNREGISTERED`, `AUTH_KEY_INVALID` and
   `AUTH_KEY_PERM_EMPTY` are five distinct, separately-typed outcomes**, and the package's error type
   distinguishes all five. *(R-07)*
4. **The package can enumerate the account's live sessions and terminate a chosen one by `hash`.**
   *(R-09)*
5. **`updateNewAuthorization` with `unconfirmed` is surfaced to the operator with both answers wired
   to `account.changeAuthorizationSettings` and `account.resetAuthorization`.** *(R-10)*
6. **`otherwise_relogin_days` is persisted at authorization time and exposed as a scheduled
   re-authorization deadline.** *(R-08)*
7. **No code path rotates an auth key on a timer.** *(R-28)*
8. **The 2FA password is never transmitted** — only `M1` — and is held with password-grade hygiene.
   *(R-38)*

### The singleton

9. **At most `tmp_sessions` main sessions, defaulting to exactly one when the field is absent, is
   enforced by the package itself** — not left to the caller. Absent or `≤ 1` ⇒ one. *(R-12, R-13)*
10. **Media sessions are a separate connection class**: multiple allowed, on media-only DCs, never
    carrying updates, never carrying other methods. *(R-15)*
11. **When `tmp_sessions > 1`, every session binds a temporary key via `auth.bindTempAuthKey`** and never
    uses the permanent key directly. *(R-14)*
12. **The package takes a single-writer lease per credential from shared storage, with a fencing
    token, before its first `send`; on losing the lease it stands down without reconnecting.**
    *(R-57 — mechanism **[U]**, constraint documented)*
13. **The package never advertises that one account's updates can be sharded across processes.** It
    either does not offer the operation, or it says explicitly that assignment is random and the
    package provides no sharding. *(R-14)*

### Multi-DC

14. **Every 303 is handled transparently at the connection/scope layer, and the package's error type
    exposes the target DC as a typed integer, never a string literal the caller must parse.** *(R-17)*
15. **The four migrate errors are distinguished by prefix and handled differently** — `FILE_MIGRATE_X`
    re-dials the object's `dc_id` for a media call; `PHONE_MIGRATE_X` restarts the login flow;
    `NETWORK_MIGRATE_X` selects by egress IP at registration; `USER_MIGRATE_X` performs a handshake
    plus authorization transfer. *(R-18, R-19, R-20)*
16. **DC endpoints are never hardcoded**; the package honours `this_port_only`, `force_try_ipv6`,
    `media_only` and the `+10000` / negative test-DC rules when dialling. *(R-22)*
17. **A `-404` during the handshake restarts the handshake** — all state discarded, from `req_pq_multi` —
    never just the failing request. A `dh_gen_retry` regenerates `b` and sets `retry_id` to the previous
    `auth_key_aux_hash`. *(R-23)*
18. **Handshake retransmission resends the identical bytes including the same `nonce`**, and escalates
    to a full restart past the server's 10-minute response window. *(R-26)*
19. **`(g, p)` is validated as a safe 2048-bit prime with a generator of prime order `(p-1)/2` before
    use, and the verdict is cached by one routine shared with the SRP prime check.** *(R-24, R-39)*
20. **A 303-driven retry of a side-effecting call reuses the original idempotency key**, so automatic
    migration cannot duplicate a send. *(R-21)*
21. **The server-time offset is persisted and applied before every `msg_id`**, and a missed correction is
    treated as session-loss rather than a cosmetic warning. *(R-27)*

### Account kind and capability

22. **The package states which surface it speaks** — Bot API, MTProto, or both — and if both, which
    account kinds each surface supports. *(§10)*
23. **Whether an operation is available is checked from the generated
    `user_only`/`bot_only`/`business_supported`/`unauthed_allowed` lists, not from a hardcoded table**,
    and an unavailable operation fails at the call boundary rather than as a runtime `RPCError`.
    *(R-30)*
24. **"Has this user ever started the bot" is tracked as state**, and outbound sends are gated on it.
    *(R-31)*
25. **Business rights are re-read from the latest `BusinessConnection` update on every action**;
    `is_enabled: false` revokes immediately; the 24-hour incoming-message window is enforced locally.
    *(R-35)*
26. **Business connections and sessions are separate objects.** Ending a business connection does not
    revoke a user session, and the package's types do not permit conflating them. *(R-35)*
27. **`FROZEN_METHOD_INVALID` triggers a `help.getAppConfig` fetch** so the package can surface
    `freeze_since_date`, `freeze_until_date` and `freeze_appeal_url`; `FROZEN_PARTICIPANT_MISSING` is
    not reported as user input error. *(R-36)*

### 2FA

28. **`SESSION_PASSWORD_NEEDED` is a distinct login state that retains `phone_code_hash`**, not a failed
    sign-in. *(R-37)*
29. **`PASSWORD_HASH_INVALID` is never presented to a user as "wrong password"** without the package
    having verified its own SRP implementation against the documented byte layout — the RFC-2945
    deviation and the big-endian-2048-bit padding are both load-bearing. *(R-38)*
30. **Protected methods use the documented probe-then-branch flow**: `inputCheckPasswordEmpty` first,
    then branch on `PASSWORD_HASH_INVALID` / `PASSWORD_MISSING` / other. *(R-40)*
31. **`PASSWORD_TOO_FRESH` and `SESSION_TOO_FRESH` are a distinct class from FloodWait**, and the
    package never reconnects to obtain a fresh session in response to `SESSION_TOO_FRESH`. *(R-41)*
32. **Setting, changing and removing a 2FA password are three named operations**, with removal being an
    empty `new_password_hash` and the new hash derived from a `salt1` extended by 32 random bytes.
    *(R-42)*
33. **Recovery exposes three paths with their preconditions stated**, and the 7-day reset timer is a
    visible pending state with a working decline action. *(R-43)*

### Login

34. **The login UI is a state machine over `auth.SentCodeType`**, including the word-shaped variants
    that change the expected input, and `auth.sentCodeSuccess` which has no input at all. *(R-44)*
35. **Future auth tokens are stored on logout, capped at 20 with oldest-first eviction, and *all* of
    them are sent in `codeSettings.logout_tokens` on every `auth.sendCode`.** *(R-45)*
36. **The resend ladder is driven from `next_type`/`timeout`**, and `phone_code_hash` survives every
    step. *(R-46)*
37. **`account.invalidateSignInCodes` is implemented with Telegram's exact four-part predicate**
    (sender `777000`, text message, 5–7 digits possibly interleaved with `-`, and a
    screenshot-or-forward event). *(R-47)*
38. **No login-attempt cap is hardcoded**, and auth flows are testable against test DCs and `99966XYYYY`
    numbers. *(R-48)*
39. **Official-apps-only paths (`sentCodeTypeFirebaseSms`, `sentCodeTypeSetUpEmailRequired`'s paid path)
    are detected and reported as terminal-with-explanation**, not fed into the resend ladder. *(R-49)*
40. **The pre-authorization method surface is a distinct bounded phase**; the `401` family is
    interpreted relative to it. *(R-50)*

### Privacy and visibility

41. **The package never infers "no such message" from "no update arrived."** Privacy mode is a
    server-side stream filter (R-51), the single-privacy-bot rule makes absence ambiguous in a
    multi-bot group (R-52), and bot-to-bot visibility is off in every mode by default (R-53).
42. **The package can report, per chat, why a message was not delivered** — privacy mode state, single
    privacy-enabled bot, or bot-to-bot restriction — from configuration, not from the update stream.
43. **Guest-mode participation is modelled as a one-shot, stateless interaction** and never as
    membership. *(R-54)*
44. **Command scope is never treated as authorization**, and unknown commands are handled rather than
    assumed away. *(R-55)*
45. **Enabling bot-to-bot communication is refused unless loop safeguards are supplied with it** —
    dedup, per-peer rate limit, bounded depth and timeout — and the package does not assume the peer
    will stop. *(R-53)*

### Errors

46. **406 is a deferred-display class** paired with `updateServiceNotification`, with
    `AUTH_KEY_DUPLICATED` explicitly carved out. *(R-11)*
47. **Every error the package surfaces has a description from the official error database**, not a
    guessed human string, and client-side pre-checks are advisory only — the server's error is still
    handled if the local check was stale. *(`core-api-errors.md` — "Quality of life checks")*

---

## 12. Cross-references — what a reader should NOT take from this document

- `2026-10-17-research-delivery.md` — update ordering, `getDifference`, deduplication keys, webhook vs
  polling. Owns `update_id`, `pts`/`qts`/`seq` arithmetic, at-least-once.
- `2026-10-17-research-gap-repair.md` — the `getDifference` protocol end to end.
- `2026-10-17-research-limits-bans.md` — FloodWait, quotas, bans, `tmp_sessions`-adjacent limits, and the
  `AUTH_KEY_DUPLICATED` **rate-limit** angle (R34/R35/R36 there).
- `2026-10-17-research-content-media.md` — UTF-16 entity offsets, media identity, file references, and the
  **content-surface** Bot-API-vs-MTProto split (its §7). This document's §10 is the **auth/session** split.
- `2026-10-17-research-framework-lessons.md` L5/L6/L10/L13 and `-round2.md` — the architectural lessons;
  this document is their requirement-level expansion and adds SRP, future-auth-tokens, `SentCodeType`,
  migrate-error differentiation, and the `user_only`/`bot_only` lists.

---

## 13. What I could NOT verify from these captures

Stated plainly, because an inventory that hides its gaps is worse than useless.

### 13.1 Captures that are missing, not merely unconsulted

- **Perfect Forward Secrecy has no primary capture.** `mtproto-pfs.md` is a **404 stub**. The only PFS
  material in this set is three sentences quoted inline by other pages: the `p_q_inner_data_temp_dc`
  / `auth.bindTempAuthKey` paragraph in `mtproto-auth_key.md`, the `tmp_sessions > 1` sentence in
  `api-datacenter.md`, and the `tmp_auth_key` property in `telethon-sessions-mod.md`. **The PFS
  lifecycle — temp key expiry, rebinding schedule, `expires_in` semantics — is not in these captures.**
  R-14's PFS obligation is therefore sourced to `api-datacenter.md`, not to the PFS page.
- **`core-api-2fa.md` is a 404 stub.** 2FA is covered — but only because `api-srp.md` is a complete
  capture of https://core.telegram.org/api/srp. If `api-srp.md` had also failed, this lane would have
  had **no** primary 2FA source. `api-srp2.md` (also a stub) was evidently a retry against the same URL.
- **`auth_password.md` is a 404 stub** — there is no such page; the content is at `/api/srp`.
- **Pyrogram's session documentation does not exist in this set.** `pyrogram-sessions.md` is 19 bytes
  (`404 page not found`). No Pyrogram primary source was read for this document. Every Pyrogram-shaped
  statement is therefore **absent**, not asserted.
- **`api-methods.md` and `api-users.md` are 404 stubs.** The `/api/methods` listing — which is where the
  per-method **"Both users and bots can use this method" / "Only bots can use this method"** annotations
  live — **was not captured.** I have the *machine-readable* equivalent (`user_only` / `bot_only` in
  https://core.telegram.org/api/errors.json, per R-30) but **not** the annotated method list. The
  human-facing capability source is unverified from this set.
- **`bots-pprivacy.md` and `bots-privacy-legacy.md` are 404 stubs** (deep-link and legacy anchors of the
  privacy-mode page). The content was recovered from `bots-features.md` (`#privacy-mode`) and
  `bots-faq.md` (`#what-messages-will-my-bot-get`) instead, which agree — but the two anchor variants
  themselves are unverified.

### 13.2 Claims I have marked and am flagging again here

- **`otherwise_relogin_days` semantics are inferred, not documented.** The field appears on
  `auth.authorization` in three captures. **No captured page explains it.** R-08's reading ("a day count,
  a refresh deadline") is from the field name and type. Treat as **[U]** on the semantics, **[G]** on the
  field's existence.
- **The Bot API's single-consumer constraint is not documented anywhere in `botsapi.md`.** I grepped
  762 KB for `409`, "simultaneous", "another request", "terminated by other getUpdates", "only one" —
  the only `409` matches are the substring `1-4096 characters`. R-16 is real and load-bearing but is
  **[C]**-sourced, resting on the sibling lanes' framework-tracker citations, not on Telegram.
- **`SESSION_TOO_FRESH` is unsatisfiable by reconnect** is **[U]** — an inference from Telegram's quoted
  text (*"This session was created less than 24 hours ago"*), not a Telegram statement.
- **The single-writer lease mechanism (R-57) is entirely [U].** The constraint is documented; the remedy
  is a design conclusion and is labelled as such.
- **"Prefer the numeric id over `@username` as a persisted identity" (R-32)** is **[U]** as a *rule*. Its
  two supporting facts are documented (collectible usernames exist; the framework has an explicit
  id-or-username resolution layer), but no captured Telegram page states the preference.
- **The §10 framing sentence** is partly **[C]** — the Bot API-as-tdlib-translator description is
  Telethon's, and Telethon is a vendor of MTProto.

### 13.3 Duplicates and out-of-scope reads

- **`api-updates.md` and `api-updates2.md` are byte-identical** (md5 `1f9e0ab06300a44c8dd822bc6e422a64`,
  61086 bytes). One redundant capture. Both are the **delivery** lane's source; this document used them
  only for R-14's single sentence about random update assignment across main sessions.
- **`core-api-offsets.md`** is the pagination/hash-generation page — delivery-adjacent, no auth content.
  Read and confirmed to contribute nothing here.
- **`telethon-network.md`** is an API reference for the connection-mode classes (Full / Abridged /
  Intermediate / Randomized Intermediate / Obfuscated / HTTP / HTTPS). It contains **no DC table and no
  test-server addresses** — the "Test Servers" page it links
  (`docs.telethon.dev/en/stable/developing/test-servers.html`) **is not in this capture set.** The
  `pluto`/`venus`/`aurora`/`vesta`/`flora` DC→hostname mapping I used is from `mtproto-transports.md`,
  not from Telethon.
- **`core-api-business.md` is a partial capture.** Its body starts at the `#opening-hours` anchor; the
  page's **introduction and its "connecting a business bot" narrative are absent**. Every business claim
  here is sourced from `bots-features.md` (`#business-bots`) and `botsapi.md`
  (`#businessbotrights`, `#businessconnection`) instead. `api-connected-business-bots.md` is a **single
  short section** (the stars-transfer flow) and contributed nothing.

### 13.4 Nothing was verified empirically

No credential was created, no login flow was executed, no `auth_key` was generated, no DC was contacted,
and no error was observed in the field. Every statement above is documentation or inference. The two
requirements whose real-world consequences are largest — R-12 (the singleton) and R-06
(`AUTH_KEY_DUPLICATED`) — rest on Telegram's prose and have **not** been reproduced against a live
server from this evidence set.
