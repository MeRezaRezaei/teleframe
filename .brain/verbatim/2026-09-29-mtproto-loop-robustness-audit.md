You are a read-only robustness auditor. Work in /home/me/Documents/projects/teleframe (branch `main`).

CHILD LEVEL: L2. You own ONE narrow surface: loop termination, resource lifetime, and exception paths in the MTProto read/serve loops. You OWNE producing a verified findings report for exactly that surface. You MUST NOT re-plan, widen into adjacent surfaces (framing/crypto internals, proxy tunnelling, TLS cert policy are other agents' surfaces — do not audit them), and MUST NOT spawn further subagents unless you must nest further within your own surface (depth cap 5, inherited level L3+).

HARD CONSTRAINTS (absolute):
- READ-ONLY. No file edits of any kind. No `git add`/`commit`/`push`/`checkout`/`stash`. Do not touch `AGENTS.md` or `docs/verbatim-goals.md` (other agents own those).
- Every command MUST have a real timeout: `timeout -k 5 <secs> <cmd>`, sized to the real expected duration. Exit 124 is a NAMED FAILURE you report, never a silent retry loop.
- Start with `graphify query "<your question>"` for each scoped question (graphify-out/ exists), THEN read the code. Do not rely on grep alone.
- NEVER open or dial a socket, never contact Telegram DCs, never start a server or background process, never run the full test suite, never run `composer verify`.
- The ONLY test you may run: `timeout -k 5 120 vendor/bin/phpunit <single-file>`. Prefer not to run any test at all — static reading with proof is enough.
- `src/Core/**` is STRICTLY ZERO-REGEX (`preg_*()` is banned, phpstan-enforced). NEVER propose a regex fix in `src/Core/**`.
- Never read `.env`. Never print or echo session strings, `access_hash`, `auth_key`, or key material — refer to them by field name only.
- Never hand-edit or propose editing `@generated` files.
- NEVER ask a question. If something is unclear, decide, state your assumption in one line, and continue.

YOUR SURFACE, the two known sites plus their siblings:
- `src/Core/MTProto/**/MtprotoServerSession.php` around line 273 (a `while(true)` read loop)
- `src/Core/MTProto/**/VaultMtprotoAnswerer.php` around line 172 (a second `while(true)` read loop)
- and every OTHER `while (true)` / `for (;;)` / `do {} while` in `src/Core/MTProto/**` — find them all and list them, so the set is provably complete.

SPECIFIC THINGS TO PROVE (each needs file:line + a short quoted code snippet + a concrete triggering scenario):
1. Termination: for each loop, what is the ONLY exit condition? Is there an idle timeout, a read deadline, a max-iterations or max-bytes cap, a stop flag, or a cancellation hook? Quote the loop header and the break/return statements. If termination depends solely on the peer or on a thrown exception, say so explicitly.
2. Trap: a peer that connects and then sends nothing (or one byte at a time) — how long does that loop hold the socket, a worker slot, and any in-memory buffer? Is the loop `finally`-guarded, or can an exception between read and dispatch leak the socket/file handle, a lock, a PSR-16 registry entry, or a database transaction? Prove the absence or presence with lines.
3. Exception paths: what happens on a malformed frame, a decrypt failure, a truncated read, a closed peer, or a thrown handler? Is the exception caught per-iteration (loop continues) or does it terminate the session? Is partial state left behind? Quote the catch blocks.
4. Backpressure: is there an unbounded queue/buffer/array that grows per update (a memory-exhaustion vector from one peer)? Give file:line and the exact growth site.
5. Any other genuine defect in this surface: fd exhaustion, missing `close()`/`fclose`, a leaked `stream_context`, a lock held across a network read, a `finally` that rethrows and masks the original error, a `while(true)` that ignores a shutdown signal.

WHAT "VERIFIED" MEANS: a finding without a `file:line` AND a quoted snippet AND a concrete triggering scenario is NOT a finding. Say "not verified" for anything you could not prove. Do not speculate about files you did not read.

RETURN FORMAT (terse, no praise, no narrative):
- `CRITICAL` — bullets, each: `file:line` — what — quoted proof — triggering scenario — blast radius — likelihood.
- `HIGH` — same shape.
- `SELF-TESTED-ONLY` — bullets with file:line: tests that exercise the loop but assert nothing about termination, cleanup, or the cap (name the missing assertion).
- `FALSE POSITIVES AVOIDED` — things that LOOK like bugs here but are actually correct/safe, with file:line proving it.
- `NUGGETS` — exactly three one-line facts worth keeping (one of them should be the complete inventory of `while(true)` sites with line numbers).
If a section is empty, write `none`. No summary paragraph, no plan, no offer of further work.

I'll start with graphify queries, then read the code.

Key finding emerging. Let me check the remaining loops and the frame-codec bounds.

Verification complete. Full inventory confirmed by two independent methods (graphify BFS + exhaustive grep across all 28 files in `src/Core/MTProto/`).

---

## `CRITICAL`

- **`src/Core/MTProto/Transport/VaultMtprotoAnswerer.php:475-489` (fed by `:172`)** — the answerer's read/serve loop has **no idle timeout, no read deadline, no max-iterations, no stop flag, and no cancellation hook**. Termination depends *solely* on the peer (EOF/close frame) or a thrown `RuntimeException`.
  ```php
  private function nextFrame(WebSocketObfuscated2Link $link, string &$buffer): ?string
  {
      for (; ;) {
          $payload = $this->parseFrame($buffer);
          if ($payload !== null) { return $payload; }
          $chunk = $link->readPlain(self::READ_TIMEOUT_S);   // 5s SELECT tick
          if ($chunk === null) { return null; }
          if ($chunk === '') { continue; }                   // ← alive-but-idle = forever
          $buffer .= $chunk;
      }
  }
  ```
  `readPlain` documents `''` as *alive*, not *over*:
  ```php
  // src/Core/MTProto/Transport/WebSocketObfuscated2Link.php:112-116
  if ($chunk === '') {
      // Read window expired with no complete frame yet — the
      // connection is alive; the caller keeps polling.
      return '';
  }
  ```
  and `readWire` returns `''` on expiry (`:206-209`, `if ($ready === false || $ready === 0) { return ''; }`).
  - **Triggering scenario:** a peer completes the WS upgrade + obfuscated2 header + ticket gate, sends one partial abridged byte, then goes silent forever. `nextFrame` returns `''` every 5s, the `continue` re-enters, forever. Same for a peer that sends **zero** bytes after the handshake.
  - **Blast radius:** `WebSocketRelayServer::serveOnce` calls the answerer **synchronously and inline** (`:231  ($this->answerer)($client, $cipher, $lead, $dcId, $parsed['protocol'], $grant);`), and `serveOnce` is driven **serially, one client at a time**, by `RelayListener::runPass` (`:63  $this->relay->serveOnce(...)`) from `run()`'s `while` (`:79`). **One idle peer permanently wedges the entire relay** — no second client is ever accepted, for any account.
  - **Likelihood:** high and trivially reachable by any holder of a valid one-shot relay ticket (a normal authenticated browser). The `README_TIMEOUT_S = 5` is a *read* timeout, not an *idle* timeout; nothing counts consecutive empty reads.

- **`src/Core/MTProto/Transport/WebSocketObfuscated2Link.php:161-192`** — `drain()` accumulates every complete data frame into `$out` with **no size cap**, so a single peer can drive unbounded memory growth inside one call.
  ```php
  private function drain(): ?string
  {
      $out = '';
      for (; ;) {
          $frame = WebSocketFrameCodec::parseFrame($this->carry);
          if ($frame === null) { return $this->cipher->xcrypt($out, true); }
          ...
          if ($opcode === OPCODE_BINARY || $opcode === OPCODE_CONTINUATION) {
              $out .= $frame['payload'];   // ← unbounded growth site
              continue;
          }
      }
  }
  ```
  `MAX_FRAME_LENGTH = 16777216` (`WebSocketFrameCodec.php:56`) bounds **one frame**, not the loop total.
  - **Triggering scenario:** a peer streams N back-to-back 16 MiB `BINARY` frames. `$out` reaches N×16 MiB before `parseFrame` returns null. A 16 MiB-per-frame peer can exhaust the PHP heap from a single socket; no cap, no per-call byte ceiling, no exception.
  - **Blast radius:** memory exhaustion of the relay worker process; OOM-kill takes down the whole listener, not just one session. (Pair with the CRITICAL above: the loop is serial, so this is also a single-connection DoS.)
  - **Likelihood:** medium — requires a sustained 16 MiB/s-class write, but no privilege beyond the ticket gate.
  - **Identical site:** `src/Core/MTProto/Transport/WebSocketRelayServer.php:379-410` `drainFrames()`, same `$out .= $frame['payload']` at `:401`, same absence of a total cap.

## `HIGH`

- **`src/Core/MTProto/Connection/MtprotoServerSession.php:83` + `:292`** — `$pendingPings` is an unbounded map that grows per unique `msg_id` and is **never evicted or capped** for the life of the session.
  ```php
  /** @var array<int, int> msg_id of the last ping request => its ping_id (for encodePong) */
  private array $pendingPings = [];
  ...
  if ($method === 'ping' || $method === 'ping_delay_disconnect') {
      $this->pendingPings[$msgId] = (int) ($decoded['ping_id'] ?? 0);   // :292
  }
  ```
  Read once at `:237  $pingId = $this->pendingPings[$msgId] ?? 0;` and **never `unset`**.
  - **Trigger:** a peer sends N `ping` RPCs with N distinct `msg_id`s; each adds a permanent array entry (~80+ bytes amortised).
  - **Blast radius:** linear memory growth per session; combined with the CRITICAL above (sessions never time out) this is unbounded for the process lifetime.
  - **Likelihood:** medium — each ping is a cheap, valid, acked request; nothing rate-limits or prunes it.

- **`src/Core/MTProto/Transport/WebSocketRelayServer.php:272-287`** — `readHandshakeRequest` has a **size cap but no time cap**: a client that opens a TCP connection and sends the request one byte at a time holds the single serial worker indefinitely.
  ```php
  $buffer = '';
  while (! str_contains($buffer, "\r\n\r\n")) {
      $chunk = @fread($client, 8192);
      if ($chunk === false || $chunk === '') { throw new RuntimeException(...); }
      $buffer .= $chunk;
      if (strlen($buffer) > 16 * 1024) { throw new RuntimeException(...); }   // bytes only
  }
  ```
  There is no `stream_select`/`stream_set_timeout` anywhere in this method. Note the same pattern at `:206-212` (`while (strlen($stream) < Obfuscated2Codec::HEADER_SIZE) { $chunk = $this->readClientPump($client, $carry); ... }`).
  - **Trigger:** `nc host port`, send 16 KiB minus one byte, no `\r\n\r\n`. Server blocks in `fread` on the serial accept path.
  - **Blast radius:** same serial wedge as the CRITICAL — the whole relay stops accepting. This is reachable **before** the ticket gate, i.e. by an unauthenticated peer.
  - **Likelihood:** high; no credential required.

- **`src/Core/MTProto/Transport/RelayServer.php:159-198`** — the plain-TCP relay's `serveOnce` has the same shape: `stream_socket_accept` (`:161`) then `self::readExact($client, Obfuscated2Codec::HEADER_SIZE)` (`:179`) with no read deadline. An accepted client that never sends 64 bytes holds the single serial worker (`RelayListener::runPass:63`) forever. Same blast radius and severity as the `WebSocketRelayServer` case; requires the accept secret to be configured, otherwise the connection is dropped at the token read (`:173-176`).

## `SELF-TESTED-ONLY`

- **`tests/Core/MTProto/Transport/VaultMtprotoAnswererTest.php:106`** `test_answerer_dispatches_the_first_vault_rpc_and_replies_rpc_result` — drives `__invoke` through a complete happy-path exchange using an in-memory socket pair. **Missing assertion:** that `__invoke` returns when the peer stops sending. Nothing asserts the loop has *any* termination condition other than EOF.
- **`tests/Core/MTProto/Transport/VaultMtprotoAnswererTest.php:220`** `test_dispatch_generation_bump_reseats_onto_account_b_without_changing_the_browser_key` — asserts account re-seating only. **Missing assertion:** idle-peer eviction.
- **`tests/Core/MTProto/Transport/VaultMtprotoAnswererTest.php:376`** `test_local_auth_table_manufactures_already_authorized_answers` — asserts the answer table's payloads. **Missing assertion:** any bound on `$pendingPings` growth, or on total buffered bytes.
- **`tests/Core/MTProto/Connection/MtprotoServerSessionTest.php:131` / `:150` / `:192`** — exercise the `:273` loop and the ping path (`:292`). **Missing assertion:** that `pendingPings` is bounded/evicted after a ping is answered; the tests assert the pong *value* but never the map's size.
- No test file exists for `WebSocketRelayServer::readHandshakeRequest` (`:272`) or its header-accumulation loop (`:206`). **Missing assertion:** a handshake that never terminates.

## `FALSE POSITIVES AVOIDED`

- **`src/Core/MTProto/Connection/MtprotoServerSession.php:273-283`** — the `while (true)` at the site named in the brief is **not a read loop** and is **not** a termination defect. It is a pure in-memory wrapper-unwrap over already-decoded bytes:
  ```php
  while (true) {
      $name = (string) ($decoded['_'] ?? '');
      if ($name !== 'invokeWithLayer' && $name !== 'initConnection') { break; }
      $query = $decoded['query'] ?? null;
      if (! is_array($query)) { throw new RuntimeException(...); }
      $decoded = $query;
  }
  ```
  Each iteration strictly *shrinks* the decoded structure (it descends into a nested field), so it is bounded by nesting depth and always terminates on the `break` or the `throw`. It holds no socket and no buffer. The same is true of the sibling loop at `:318-322` (`peelInvokeAfterMsg`), which consumes 12 bytes per iteration (`$body = substr($body, 12)`) and is bounded by `strlen($body) >= 4`.
- **`src/Core/MTProto/Connection/EncryptedConnection.php:780-846`** (`receiveDecodedResponse`) — looks like the same unbounded read loop but is **correctly capped on all three skip paths**: `MAX_TRANSIENT_MESSAGES = 3` (`:47`, enforced `:790-792`), `MAX_STRAY_RESULTS = 8` (`:65`, enforced `:861-868`), `MAX_OUT_OF_BAND_UPDATES = 10_000` (`:55`, enforced `:877`). This is the exact discipline the `VaultMtprotoAnswerer` loop lacks — the fix pattern already exists in the codebase.
- **`src/Core/MTProto/Transport/VaultMtprotoAnswerer.php:202-203`** — the loop **is** `finally`-guarded against socket leak: `} finally { $link->close(); }`, and `WebSocketObfuscated2Link::close()` (`:142-151`) is idempotent and calls `fclose($this->client)`. An exception between read and dispatch does **not** leak the file handle. The problem is that the loop never *reaches* the `finally` — not that it mishandles the exit.
- **`src/Core/MTProto/Transport/VaultMtprotoAnswerer.php:516`** — frame length **is** bounded: `if ($len < 1 || $len > self::MAX_FRAME) { throw new RuntimeException(...); }` with `MAX_FRAME = 2 * 1024 * 1024` (`:82`). The abridged buffer cannot exceed ~2 MiB + one read chunk. The unbounded growth is in the *WebSocket* layer above it, not here.
- **`src/Core/MTProto/Transport/VaultMtprotoAnswerer.php:159-166`** — the DH loop `while ($handshake->state() !== 'seated')` has no iteration cap but **is** bounded: `ServerDhHandshake` transitions strictly one-way (`AWAITING_DH_PARAMS` → `AWAITING_CLIENT_DH` → `SEATED`, `:138`, `:276`) and `throw`s `RuntimeException` on any out-of-order request (`:127`, `:172`, `:247`), which the `catch` at `:196` absorbs. It cannot be spun.
- **`src/Core/MTProto/Transport/RelayServer.php:250-275` and `WebSocketRelayServer.php:461+`** (`pump`) — these are **not** unbounded: both are `while ($clientAlive || $upstreamAlive)` with a `stream_select` 1-second tick (`:269`, `if ($ready === 0) { continue; }` at `:273-275`) and explicit EOF handling at `:289-290` that flips the liveness flag. They terminate on EOF. (They do still lack an *idle* cap against a live-but-silent upstream — noted, but strictly weaker than the CRITICALs above since the upstream is a real DC.)
- **`src/Core/MTProto/Transport/WebSocketRelayServer.php:242-251`** and **`RelayServer.php:199-208`** — both `serveOnce` bodies close **both** sockets in a `finally` with `is_resource()` guards. No fd leak on the exception path.
- **`src/Laravel/Console/RelayCommand.php:274-282`** and **`src/Teleframe/Daemon/RelayListener.php:56-74`** — the outer accept loops *do* honour a shutdown signal: `pcntl_signal(SIGINT/SIGTERM, $stop)` (`:269-270`) sets `$shouldStop`, and `runPass` returns `false` on it (`:58-60`). The outer loops are not the leak; the inner per-connection loops are.

## `NUGGETS`

1. **Complete inventory of infinite-loop sites in `src/Core/MTProto/**` (8 files, all 28 files checked):** `Transport/VaultMtprotoAnswerer.php:172` (`while (true)`, session serve), `:159` (DH, bounded by state machine), `:475` (`for (; ;)`, nextFrame — **the defect**); `Transport/WebSocketObfuscated2Link.php:96` (`readPlain`, bounded by read timeout), `:164` (`drain`, **unbounded `$out`**), `:240` (`writeAll`, bounded by byte count); `Transport/WebSocketRelayServer.php:259` (`acceptLoop`, `finally fclose`), `:275` (`readHandshakeRequest`, **no time cap**), `:382` (`drainFrames`, **unbounded `$out`**), `:461` (`pump`, EOF-terminated), `:525` (`writeAll`); `Transport/RelayServer.php:216` (`acceptLoop`), `:258` (`pump`, EOF-terminated), `:320` (`writeAll`); `Connection/MtprotoServerSession.php:273` (**in-memory unwrap, not a read loop**), `:318` (`peelInvokeAfterMsg`); `Connection/EncryptedConnection.php:780` (`receiveDecodedResponse`, **fully capped**).
2. **The exact fix pattern already exists in-tree:** `EncryptedConnection.php:790/861/877` (three poison counters) is the discipline `VaultMtprotoAnswerer::nextFrame` lacks; `WebSocketObfuscated2Link::readPlain`'s `''`-means-alive contract is the single decision that makes the answerer loop immortal.
3. **The relay is single-threaded and serial by design** (`RelayListener::runPass` → one `serveOnce` → the answerer invoked inline at `WebSocketRelayServer.php:231`), which converts every per-connection missing-timeout into a **whole-service** stall rather than a single-session one — and the two unauthenticated `WebSocketRelayServer` stalls happen *before* the ticket gate.
