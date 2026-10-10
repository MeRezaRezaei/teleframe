# Cycle-8 WS teardown evidence — 2026-09-23

Root-cause investigation of the relay teardown observed in the Cycle-8 browser
runs: after the browser's obfuscated2→WS dial seats a fresh DH session, the
worker logs `[WARN] Invalid encrypted packet`, the WS dies with code **1006**
(clean: false), and every subsequent HTTP fallback attempt fails
(`Failed to fetch`), leaving the login screen's auth flow dead.

Companion to `docs/evidence/2026-09-23-cycle8-browser-e2e.md`.

## Verdict: RELAY-BUG-FIXED

The relay's **opening server message violated the MTProto msg_seqno contract
as enforced by the seeded telegram-tt client**, so the client rejected the
first encrypted packet as a security failure and abandoned the socket. The
defect was in the server-direction encoder, not the transport (the WS link,
idle handling, and byte path are all sound — proven below).

## Repro

`/tmp/cycle8-ws-teardown-probe.php` — a standalone probe that dials the real
`WebSocketRelayServer` + `VaultMtprotoAnswerer` terminal exactly like the
browser (RFC6455 handshake → obfuscated2 header → full client DH
req_pq_multi/resPQ·req_DH_params/server_DH_params_ok·set_client_DH_params/
dh_gen_ok → first encrypted `invokeWithLayer(227)/initConnection(help.getConfig)`
envelope, salt 0) and then replays **GramJS `MTProtoState.validateIncomingMessages`
security rules** over every server frame. Pre-fix it reproduces the browser
failure; post-fix it passes, plus a 6 s idle hold across the answerer's
`READ_TIMEOUT_S = 5` read window proves the relay never tears the WS down.

Pre-fix (reproduced, exit 1):

```
[0.32s] FAIL new_session_created msg_id=7688734076717175809 (odd=yes) seq_no=0 (service)
        NewSessionCreated must be content-related (ODD seq_no), got EVEN 0
[0.36s] OK   rpc_result         msg_id=... (odd=yes) seq_no=1 (content)
[0.36s] OK   msgs_ack           msg_id=... (odd=yes) seq_no=2 (service)
```

Post-fix (exit 0):

```
[0.48s] OK   new_session_created msg_id=... (odd=yes) seq_no=1 (content)
[0.52s] OK   rpc_result          msg_id=... (odd=yes) seq_no=3 (content)
[0.52s] OK   msgs_ack            msg_id=... (odd=yes) seq_no=4 (service)
...
IDLE HOLD PASS: the relay kept the WS open for 6.0s (no server close frame, no EOF)
POST-IDLE PONG PASS: the server loop survived the 5s read window with no teardown
```

## Root cause

Client-side source of truth (seeded `tgweb/`):

- `tgweb/src/lib/gramjs/network/MTProtoState.ts:677-686` —
  `isMessageSequenceInvalid` returns invalid (`SecurityError`) for a
  `new_session_created` that is **not** content-related.

```ts
if (message.obj.CONSTRUCTOR_ID === Api.NewSessionCreated.CONSTRUCTOR_ID) {
    return !message.isContentRelated;   // must be ODD seq_no
}
```

- `tgweb/src/lib/gramjs/tl/core/TLMessage.ts:18-20` — content-related means
  `(seqNo & 1) === 1`.
- The failure is observed through the bundle's `handleSecurityError()` →
  `[WARN] Invalid encrypted packet` → `_shouldUseFallbackOnReconnect = true` →
  `reconnect()` → old WS abandoned (code 1006, clean: false) → endless HTTP
  fallback (`HTTP connection failed attempt: N`) — all lines present in
  `/tmp/cycle8-console.log:2-76`.

Relay-side defect:

- `src/Core/MTProto/Connection/MtprotoServerSession.php` `serverSessionCreated()`
  encoded the opening `new_session_created` with `content: false`
  (`encodeOutbound(... content: false ...)`), giving the EVEN seq_no `0`
  using `nextServiceSeqNo()` — the same slot as `pong`/`msgs_ack`. Per the MTProto
  spec and GramJS, `new_session_created` is the one service notification that is
  **content-related**: its seq_no must be ODD.
- The "even seq" convention was also stamped into the class docblock and locked
  by `tests/Core/MTProto/Connection/MtprotoServerSessionTest.php:87`
  (`assertSame(0, $message['seq_no'] & 1, 'new_session_created is a service message with EVEN seq_no')`),
  which is why the defect survived the existing suite (the suite decodes the frame
  but never replays the client's parity/sequence validation).

Not the cause (eliminated):

- Relay idle teardown — `WebSocketObfuscated2Link::readPlain()` returns `''` on a
  read-window timeout and the answerer loop `continue`s; the probe's 6 s idle
  hold (crossing `READ_TIMEOUT_S = 5`) shows zero server-side close frames/EOF,
  and the session still serves a pong afterwards.
- Wire/byte path — DH seats identically on both legs; pre-fix the probe's
  every-other envelope (rpc_result, msgs_ack, pong) validates clean.
- msg_id parity — all server envelopes were already ODD (`SERVER_MSG_ID_PARITY = 1n`).

## Fix

`src/Core/MTProto/Connection/MtprotoServerSession.php`:

- `serverSessionCreated()` now calls `encodeOutbound($body, content: true, ...)`,
  so the opening frame takes the first content slot: seq_no `1` (ODD), and the
  shared counter makes the following `rpc_result` `3`, `msgs_ack`/`pong` EVEN on
  the same counter — the strictly-increasing 1,3,4 / 1,2,3,4 patterns GramJS's
  adjacency check requires.
- Docblock updated (class-level "wire conventions" note + method) to state that
  `new_session_created` is content-related, `pong`/`msgs_ack` stay EVEN.

Regression coverage added/updated in
`tests/Core/MTProto/Connection/MtprotoServerSessionTest.php`:

- `test_server_session_created_frames_a_valid_new_session` asserts ODD seq_no
  for `new_session_created`.
- New `test_server_frames_obey_gramjs_sequence_rules` replays GramJS's rules
  (odd strictly-increasing msg_id; ODD content for nsc/rpc_result, EVEN for
  pong/msgs_ack; strictly-increasing seq_no across adjacent msg_id-ordered
  frames) over the terminal's exact `nsc → [pong|rpc_result]* → msgs_ack` write
  pattern.

## Verification

```
vendor/bin/phpunit --do-not-cache-result tests/Control tests/Core/MTProto/Transport tests/Laravel/Console tests/Core/MTProto/Connection
  Tests: 111, Assertions: 681, Skipped: 1        OK
php /tmp/cycle8-ws-teardown-probe.php 6          VERDICT: PASS
composer verify                                  exit 0
  Tests: 1777, Assertions: 29593, Skipped: 10    OK   (pre-existing skips)
  [OK] No errors                                 (phpstan level 5, src only)
  standalone-smoke: every module plain-PHP-constructible
php -l src/Core/MTProto/Connection/MtprotoServerSession.php
php -l tests/Core/MTProto/Connection/MtprotoServerSessionTest.php
```

## Blast radius

Only the server-direction opening frame's seq_no slot changed; no wire-key,
binding, or schema artifact touched. The engine's client-direction encoder
(`EncryptedConnection::nextContainerSeqNo` EVEN container convention) is
unaffected — that leg is the client role and remains EVEN for containers, as
before.