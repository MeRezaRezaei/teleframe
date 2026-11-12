You are an L1 FRICTION-AUDIT agent in the PHP package /home/me/Documents/projects/teleframe. Surface: the **raw MTProto wire layer** — `src/Core/MTProto/**`. Depth <= 5. **You MUST spawn your own L2 subagents** to audit these sub-surfaces in parallel — the operator explicitly demands full multi-level nesting and will penalise serial work: (1) IV rotation + obfuscated framing, (2) the `while(true)` read loops, (3) proxy tunnelling CONNECT/SOCKS5, (4) TLS + crypto. Orchestrate them, wait for all, consolidate. Do not execute fixes yourself.

READ-ONLY. Do NOT write/edit any file. Do not `git add`/`commit`/`push`/`checkout`/`stash`. Other agents are active. Do not touch `AGENTS.md`.

**FIRST STEP:** `git log --oneline -6`. Do not re-report what those messages describe.

**THE LEAD THAT MATTERS MOST — a gap, not a bug:** `grep -n 'msg_key\|inner_data' src/Core/MTProto/**/PacketCodec.php` returns **0 hits**. For a 2f-obfuscated MTProto transport, `msg_key` and `msg_id`/`seq_no` validation are how a replayed or corrupted frame is detected. If they are genuinely absent from the codec, that is a high-severity finding: report it precisely, with the file:line showing what validation the codec DOES perform on inbound frames, and what a peer can therefore get away with.

**ALSO AUDIT:**
- Is the 16-byte IV rotated per message, and does the READ side rotate identically? An asymmetry desyncs silently.
- Is the declared message length bounded BEFORE allocating? A hostile length is a memory DoS.
- `while(true)` at `src/Core/MTProto/.../MtprotoServerSession.php:273` and `.../VaultMtprotoAnswerer.php:172`: what is the real termination condition, and can a peer hold either open indefinitely? Is the cap per-connection or global, and is it reached on the exception path?
- `StreamSocket` SOCKS5 + HTTP CONNECT: is the response status PARSED or is 200 assumed? A `407` or redirect would feed HTML into the MTProto stream. A proxy entry missing host/port falls back to DIRECT — silent or loud?
- TLS: which sockets get it, is verification ON, is SNI/peer name set?
- Is anything compared with `==` instead of `hash_equals`? Any key/nonce in a log or an exception message?
- `SELF-TESTED-ONLY`: tests proving the codec via `encode(decode(x))==x` pass even when BOTH sides are wrong. file:line.

**METHOD:** `graphify query "<question>"` for a scoped subgraph, then read the code. PROVE every finding by quoting the line and giving the concrete triggering input. If a suspected bug does NOT exist once you read the call site, SAY SO — a false positive avoided is a result.

**HARD CONSTRAINTS (absolute):** **`src/Core/**` is STRICTLY ZERO-REGEX** (`preg_*()` banned, phpstan-enforced) — never propose regex there; violating it IS a finding. Session strings, `access_hash`, `auth_key`, key material are SECRETS — never print a real value, never read `.env`. Do NOT run the full suite or `composer verify`. **Never open a socket, never dial a real Telegram DC, never start a server or any background process.** One focused test only, `timeout -k 5 120 vendor/bin/phpunit <single-file>`. **NEVER propose editing an `@generated` file** — the fix belongs in the generator. EVERY command gets a real timeout. Never ask a question.

**REPORT (terse):** `CRITICAL` (memory DoS, frame desync, spin-forever, replay-acceptance, proxy bypass: `file:line`, mechanism, concrete input, minimal fix) / `HIGH` / `SELF-TESTED-ONLY` / `FALSE POSITIVES AVOIDED` / `NUGGETS` (3 one-liners). Rank by blast radius × likelihood. No praise, no narrative.

I'll start with the required git log, then fan out my L2 subagents.

## Objective
- Conduct a read-only L1 friction audit of `/home/me/Documents/projects/teleframe` raw MTProto wire layer in `src/Core/MTProto/**`, using four parallel L2 subagents and consolidating without applying fixes.
- Prove findings with `file:line`, quoted behavior, and concrete triggering input; rank by blast radius × likelihood.

## Important Details
- Must spawn L2 subagents for: (1) IV rotation + obfuscated framing, (2) `while(true)` read loops, (3) proxy CONNECT/SOCKS5 tunnelling, (4) TLS + crypto.
- Lead gap: `grep -n 'msg_key\|inner_data' src/Core/MTProto/**/PacketCodec.php` reportedly returns 0 hits. Verify whether inbound `msg_key` and `msg_id`/`seq_no` validation are absent; quote what `PacketCodec.php` does validate and what malformed/replayed frames it accepts.
- Verify IV is 16 bytes and rotated per message identically for encode/decode.
- Check declared message length is bounded before allocation.
- Analyze termination at `src/Core/MTProto/.../MtprotoServerSession.php:273` and `src/Core/MTProto/.../VaultMtprotoAnswerer.php:172`, including indefinite peer holding, cap scope, and exception paths.
- Check `StreamSocket` SOCKS5/HTTP CONNECT response parsing versus assuming 200; determine whether `407`/redirect HTML enters MTProto, and whether missing proxy host/port silently falls back to DIRECT.
- Check TLS socket coverage, certificate verification, and SNI/peer name.
- Search for `==` comparisons involving secrets where timing-safe `hash_equals` is required, and secret/key/nonce exposure in logs or exceptions.
- Identify self-tested-only codec validation such as `encode(decode(x))==x`, with `file:line`.
- Use `graphify query "<question>"` for scoped subgraphs, then read code.
- Strictly read-only: no file edits, fixes, `git add`/`commit`/`push`/`checkout`/`stash`; do not touch `AGENTS.md`.
- `src/Core/**` is strictly zero-regex: `preg_*()` is banned and phpstan-enforced; never propose regex there.
- Never expose session strings, `access_hash`, `auth_key`, or key material; never read `.env`.
- Never open/dial sockets, contact Telegram DCs, start servers/background processes, run the full suite, or run `composer verify`.
- Only permitted test: `timeout -k 5 120 vendor/bin/phpunit <single-file>`.
- Every command must have a real timeout; never ask questions.
- Never propose editing `@generated` files; fixes belong in generators.
- Final report headings only: `CRITICAL`, `HIGH`, `SELF-TESTED-ONLY`, `FALSE POSITIVES AVOIDED`, `NUGGETS` (exactly three one-liners). Include minimal fixes for real issues, no praise or narrative.

## Work State
### Completed
- Ran required `timeout -k 5 30 git log --oneline -6`; do not re-report commit-message content.
- Checked worktree: branch `main`; pre-existing modifications are `AGENTS.md` and `docs/verbatim-goals.md`.
- No files changed.

### Active
- Parallel L2 subagent fan-out has not yet been performed.
- No source inspection, `graphify query`, focused test, finding verification, or consolidation has occurred.

### Blocked
- (none)

## Next Move
1. Spawn the four required L2 audit subagents in parallel, preserving all read-only/proving constraints, and wait for all results.
2. Run scoped `graphify query` calls and inspect the cited MTProto files/call sites; consolidate verified findings into the exact terse report format.

## Relevant Files
- `src/Core/MTProto/**/PacketCodec.php`: primary framing/authentication-validation and encode/decode self-test audit target.
- `src/Core/MTProto/.../MtprotoServerSession.php:273`: `while(true)` read-loop termination/cap audit.
- `src/Core/MTProto/.../VaultMtprotoAnswerer.php:172`: second `while(true)` read-loop termination/cap audit.
- `src/Core/MTProto/**`: IV rotation, obfuscation, inbound validation, length allocation, TLS/crypto, and secret-comparison scope.
- `StreamSocket`: SOCKS5 and HTTP CONNECT implementation; exact path not yet identified.
- `AGENTS.md`: pre-existing modified file; do not read, touch, or report as project work.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Conduct a read-only L1 audit of `/home/me/Documents/projects/teleframe` raw MTProto wire layer in `src/Core/MTProto/**`, consolidate four parallel L2 audits, and apply no fixes.
- Report only proven findings with `file:line`, quoted code, concrete triggers, impact, and likelihood.

## Important Details
- Four L2 surfaces: framing/IV rotation, read-loop termination, proxy tunnelling, and TLS/crypto/secret handling.
- Lead gap: `grep -n 'msg_key\|inner_data' src/Core/MTProto/**/PacketCodec.php` reportedly returns 0 hits; verify absent inbound `msg_key`, `msg_id`, `seq_no`, replay, and length validation.
- Verify 16-byte per-message IV rotation symmetry and declared-length bounds before allocation.
- Inspect all `while (true)` / `for (;;)` / `do {} while` sites, especially `MtprotoServerSession.php:273` and `VaultMtprotoAnswerer.php:172`.
- Verify HTTP CONNECT and SOCKS5 response parsing, proxy failure handling, handshake buffering/timeouts, and silent DIRECT fallback.
- Verify TLS `verify_peer`, `verify_peer_name`, SNI, hop ordering, secret comparisons, and secret exposure in logs/exceptions.
- Start scoped questions with `graphify query "<question>"`, then inspect source; grep alone is insufficient.
- Strictly read-only: no edits or `git add`/`commit`/`push`/`checkout`/`stash`; do not touch pre-existing modified `AGENTS.md` or `docs/verbatim-goals.md`.
- Every command must use a real timeout; only permitted test is `timeout -k 5 120 vendor/bin/phpunit <single-file>`.
- Never open/dial sockets, contact Telegram or proxies, start servers/background processes, run the full suite, or run `composer verify`.
- `src/Core/**` is zero-regex; never propose `preg_*()` fixes or edits to `@generated` files.
- Never read `.env`; never expose session strings, `access_hash`, `auth_key`, nonces, credentials, or key material.
- Final format must contain only `CRITICAL`, `HIGH`, `SELF-TESTED-ONLY`, `FALSE POSITIVES AVOIDED`, and exactly three one-line `NUGGETS`; include minimal fixes for verified issues without applying them.

## Work State
### Completed
- Confirmed branch `main` using `timeout -k 5 30 git log --oneline -6`; commit-message content must not be re-reported.
- Confirmed pre-existing modifications only in `AGENTS.md` and `docs/verbatim-goals.md`; no files changed.
- Successfully dispatched four parallel read-only L2 agents:
  - Framing/IV: `dd7303cb-91de-4ad8-8b90-146d2369a703`
  - Loops/resources: `83be47a5-2b86-4c4f-bedf-ff1f98a601ef`
  - Proxy tunnelling: `4637d238-732d-45bc-a609-0afda9165df2`
  - TLS/crypto/secrets: `f3c3ae04-f56c-4391-9218-0bbd6b295eec`

### Active
- Awaiting collection of all four delegated audit results.
- Source evidence, graph queries, test inspection, finding verification, and final consolidation remain incomplete.

### Blocked
- (none)

## Next Move
1. Poll the four task IDs with `get_delegation_status` until each is terminal, then collect every result.
2. Independently verify each cited `file:line` and quoted snippet with scoped `graphify query`/source inspection, deduplicate findings, and consolidate the exact final report without applying fixes.

## Relevant Files
- `src/Core/MTProto/**/PacketCodec.php`: inbound authentication, `msg_id`/`seq_no`, IV rotation, length validation, and round-trip self-test audit.
- `src/Core/MTProto/Transport/Obfuscated2Codec.php`: probable obfuscation and IV-rotation target; exact path to confirm.
- `src/Core/MTProto/**/FrameCodec.php`: probable frame pump/codec target; exact path to confirm.
- `src/Core/MTProto/**/MtprotoServerSession.php:273`: known `while(true)` read-loop target.
- `src/Core/MTProto/**/VaultMtprotoAnswerer.php:172`: second known `while(true)` read-loop target.
- `src/Core/MTProto/Transport/`: `StreamSocket`, HTTP CONNECT, SOCKS5, buffering, timeout, and resource-safety audit; exact `StreamSocket.php` path remains to identify.
- `src/Core/MTProto/**`: TLS, crypto primitive, constant-time comparison, and secret-exposure audit scope.
- `AGENTS.md`: pre-existing modified file; do not read, touch, or report as project work.
- `docs/verbatim-goals.md`: pre-existing modified file; do not touch.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

Picking up the audit: the four L2 auditors were dispatched, so the next step is to collect them and then verify findings. Polling now.

## Objective
- Conduct a read-only L1 audit of `/home/me/Documents/projects/teleframe` raw MTProto wire layer in `src/Core/MTProto/**`, consolidate four parallel L2 audits, and apply no fixes.
- Report only proven findings with `file:line`, quoted code, triggers, impact, likelihood, and minimal fixes.

## Important Details
- Four L2 surfaces: framing/IV rotation, read-loop termination, proxy tunnelling, and TLS/crypto/secret handling.
- Lead gap: `grep -n 'msg_key\|inner_data' src/Core/MTProto/**/PacketCodec.php` reportedly returns 0 hits; verify absent inbound `msg_key`, `msg_id`, `seq_no`, replay, and length validation.
- Verify 16-byte per-message IV rotation symmetry and declared-length bounds before allocation.
- Inspect all `while (true)` / `for (;;)` / `do {} while` sites, especially `MtprotoServerSession.php:273` and `VaultMtprotoAnswerer.php:172`.
- Verify HTTP CONNECT and SOCKS5 response parsing, proxy failure handling, handshake buffering/timeouts, and silent DIRECT fallback.
- Verify TLS `verify_peer`, `verify_peer_name`, SNI, hop ordering, secret comparisons, and secret exposure in logs/exceptions.
- Start scoped questions with `graphify query "<question>"`, then inspect source; grep alone is insufficient.
- Strictly read-only: no edits or `git add`/`commit`/`push`/`checkout`/`stash`; do not touch pre-existing modified `AGENTS.md` or `docs/verbatim-goals.md`.
- Every command must use a real timeout; only permitted test is `timeout -k 5 120 vendor/bin/phpunit <single-file>`.
- Never open/dial sockets, contact Telegram or proxies, start servers/background processes, run the full suite, or run `composer verify`.
- `src/Core/**` is zero-regex; never propose `preg_*()` fixes or edits to `@generated` files.
- Never read `.env`; never expose session strings, `access_hash`, `auth_key`, nonces, credentials, or key material.
- Eventual final format must contain only `CRITICAL`, `HIGH`, `SELF-TESTED-ONLY`, `FALSE POSITIVES AVOIDED`, and exactly three one-line `NUGGETS`.

## Work State
### Completed
- Confirmed branch `main` using `timeout -k 5 30 git log --oneline -6`; commit-message content must not be re-reported.
- Confirmed pre-existing modifications only in `AGENTS.md` and `docs/verbatim-goals.md`; no files changed.
- Dispatched four parallel read-only L2 agents:
  - Framing/IV: `dd7303cb-91de-4ad8-8b90-146d2369a703`
  - Loops/resources: `83be47a5-2b86-4c4f-bedf-ff1f98a601ef`
  - Proxy tunnelling: `4637d238-732d-45bc-a609-0afda9165df2`
  - TLS/crypto/secrets: `f3c3ae04-f56c-4391-9218-0bbd6b295eec`
- Polled framing/IV and loops/resources tasks; both remain running:
  - `dd7303cb-91de-4ad8-8b90-146d2369a703`: latest reply `Let me try.`
  - `83be47a5-2b86-4c4f-bedf-ff1f98a601ef`: preliminarily identified that `''` from `readWire`/`readPlain` means “alive, no data this window,” not “closed”; this requires source verification.

### Active
- Awaiting terminal results from all four delegated audits.
- Independently verifying cited `file:line` evidence, graph queries, tests, and findings remains incomplete.
- Loops/resources agent is examining whether empty reads are incorrectly treated as closed connections.

### Blocked
- (none)

## Next Move
1. Poll all four task IDs with `get_delegation_status`, one or two at a time, until each is terminal; collect every result.
2. Independently verify each cited `file:line` and quoted snippet using scoped `graphify query` and source inspection, deduplicate findings, and produce the exact final report without applying fixes.

## Relevant Files
- `src/Core/MTProto/**/PacketCodec.php`: inbound authentication, `msg_id`/`seq_no`, IV rotation, length validation, and round-trip self-test audit.
- `src/Core/MTProto/Transport/Obfuscated2Codec.php`: probable obfuscation and IV-rotation target; exact path to confirm.
- `src/Core/MTProto/**/FrameCodec.php`: probable frame pump/codec target; exact path to confirm.
- `src/Core/MTProto/**/MtprotoServerSession.php:273`: known `while(true)` read-loop target.
- `src/Core/MTProto/**/VaultMtprotoAnswerer.php:172`: second known `while(true)` read-loop target.
- `src/Core/MTProto/Transport/`: `StreamSocket`, HTTP CONNECT, SOCKS5, buffering, timeout, empty-read semantics, and resource-safety audit; exact `StreamSocket.php` path remains to identify.
- `src/Core/MTProto/**`: TLS, crypto primitive, constant-time comparison, and secret-exposure audit scope.
- `AGENTS.md`: pre-existing modified file; do not read, touch, or report as project work.
- `docs/verbatim-goals.md`: pre-existing modified file; do not touch.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

I'll poll the two running tasks and continue collecting.

## Objective
- Conduct a read-only L1 audit of `/home/me/Documents/projects/teleframe`’s raw MTProto wire layer in `src/Core/MTProto/**`, consolidate four parallel L2 audits, and apply no fixes.
- Produce only verified findings with `file:line`, quoted code, trigger, impact, likelihood, and minimal fix.

## Important Details
- Audit surfaces: framing/IV rotation, read-loop termination, proxy tunnelling, and TLS/crypto/secret handling.
- Lead gap: `grep -n 'msg_key\|inner_data' src/Core/MTProto/**/PacketCodec.php` reportedly returned 0 hits; verify missing inbound authentication, `message_id`, `seq_no`, replay, and length validation.
- Verify 16-byte per-message IV-rotation symmetry and declared-length bounds before allocation.
- Inspect all `while (true)`, `for (;;)`, and `do {} while` sites, especially `src/Core/MTProto/Connection/MtprotoServerSession.php:273` and `src/Core/MTProto/**/VaultMtprotoAnswerer.php:172`.
- Verify HTTP CONNECT/SOCKS5 parsing, proxy failure handling, buffering/timeouts, empty-read semantics, and silent DIRECT fallback.
- Verify TLS `verify_peer`, `verify_peer_name`, SNI, hop ordering, constant-time secret comparisons, and secret exposure in logs/exceptions.
- Start scoped questions with `graphify query "<question>"`; grep alone is insufficient.
- Strictly read-only: no edits, `git add`, `commit`, `push`, `checkout`, `stash`, or changes to pre-existing modified `AGENTS.md` or `docs/verbatim-goals.md`.
- Use real timeouts for every command. Only permitted test command: `timeout -k 5 120 vendor/bin/phpunit <single-file>`.
- Do not open/dial sockets, contact Telegram/proxies, start servers/background processes, run the full suite, or run `composer verify`.
- `src/Core/**` is zero-regex; do not propose `preg_*()` fixes or edit `@generated` files.
- Never read `.env` or expose session strings, `access_hash`, `auth_key`, nonces, credentials, or key material.
- Final report must contain only `CRITICAL`, `HIGH`, `SELF-TESTED-ONLY`, `FALSE POSITIVES AVOIDED`, and exactly three one-line `NUGGETS`.

## Work State
### Completed
- Confirmed branch `main` with `timeout -k 5 30 git log --oneline -6`; no files were changed.
- Confirmed pre-existing modifications only in `AGENTS.md` and `docs/verbatim-goals.md`.
- Dispatched four read-only audits:
  - Framing/IV: `dd7303cb-91de-4ad8-8b90-146d2369a703`
  - Loops/resources: `83be47a5-2b86-4c4f-bedf-ff1f98a601ef`
  - Proxy tunnelling: `4637d238-732d-45bc-a609-0afda9165df2`
  - TLS/crypto/secrets: `f3c3ae04-f56c-4391-9218-0bbd6b295eec`
- Framing/IV task `dd7303cb-91de-4ad8-8b90-146d2369a703` completed (`child_conversation_id: 3207`) and confirmed these reported `CRITICAL` candidates:
  - `src/Core/MTProto/Crypto/PacketCodec.php:135`: `$seqNo = unpack('V', substr($decrypted, 24, 4))[1];` is returned at `:176` without parity, ordering, or uniqueness validation.
  - `src/Core/MTProto/Crypto/PacketCodec.php:148-158`: `message_id` checks only `> 0` and not more than 300 seconds in the future; no lower bound, monotonicity, replay window, `≡0/≡1 mod 4` parity check, or deduplication.
  - `src/Core/MTProto/Connection/MtprotoServerSession.php:194`: `$requests[] = $this->decodeOne($payload, $message['message_id'], $message['seq_no']);` forwards unvalidated values; `VaultMtprotoAnswerer::serveEncrypted` (`:231`) reportedly answers every decode and can re-execute non-idempotent RPCs.
- The framing report’s visible excerpt is truncated; its remaining findings still need collection.

### Active
- Obtain terminal/full results for `83be47a5-2b86-4c4f-bedf-ff1f98a601ef`, `4637d238-732d-45bc-a609-0afda9165df2`, and `f3c3ae04-f56c-4391-9218-0bbd6b295eec`.
- Independently verify every cited line and quoted snippet with scoped graph queries and source inspection.
- Verify whether `''` from `readWire`/`readPlain` means “alive, no data this window,” not “closed.”
- Deduplicate confirmed findings and determine final severity/fix guidance without editing files.

### Blocked
- (none)

## Next Move
1. Re-poll the three outstanding task IDs and collect the complete framing report.
2. Verify candidates and transport/loop/TLS behavior, run only an allowed single-file timeout test if needed, then assemble the exact final report.

## Relevant Files
- `src/Core/MTProto/Crypto/PacketCodec.php:135,148-158,176`: inbound authentication, `seq_no`, `message_id`, IV rotation, and length validation.
- `src/Core/MTProto/Connection/MtprotoServerSession.php:194,273`: request forwarding and read-loop termination.
- `src/Core/MTProto/**/VaultMtprotoAnswerer.php:172,231`: answerer loop and request re-execution path.
- `src/Core/MTProto/Transport/Obfuscated2Codec.php`: obfuscation and IV-rotation audit.
- `src/Core/MTProto/**/FrameCodec.php`: frame pump/codec audit.
- `src/Core/MTProto/Transport/`: `StreamSocket`, HTTP CONNECT, SOCKS5, buffering, timeout, and empty-read behavior.
- `AGENTS.md`: pre-existing modified file; do not read, touch, or report as project work.
- `docs/verbatim-goals.md`: pre-existing modified file; do not touch.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

Continuing: collecting the outstanding audit results.

## Objective
- Conduct a read-only L1 audit of `/home/me/Documents/projects/teleframe`’s raw MTProto wire layer in `src/Core/MTProto/**`, consolidate four parallel L2 audits, and apply no fixes.
- Produce only verified findings with `file:line`, quoted code, trigger, impact, likelihood, and minimal fix.

## Important Details
- Audit surfaces: framing/IV rotation, read-loop termination, proxy tunnelling, and TLS/crypto/secret handling.
- Lead gap: `grep -n 'msg_key\|inner_data' src/Core/MTProto/**/PacketCodec.php` reportedly returned 0 hits; verify missing inbound authentication, `message_id`, `seq_no`, replay, and length validation.
- Verify 16-byte per-message IV-rotation symmetry and declared-length bounds before allocation.
- Inspect all `while (true)`, `for (;;)`, and `do {} while` sites, especially `src/Core/MTProto/Connection/MtprotoServerSession.php:273` and `src/Core/MTProto/**/VaultMtprotoAnswerer.php:172`.
- Verify HTTP CONNECT/SOCKS5 parsing, proxy failure handling, buffering/timeouts, empty-read semantics, and silent DIRECT fallback.
- Verify TLS `verify_peer`, `verify_peer_name`, SNI, hop ordering, constant-time secret comparisons, and secret exposure in logs/exceptions.
- Start scoped questions with `graphify query "<question>"`; grep alone is insufficient.
- Strictly read-only: no edits, `git add`, `commit`, `push`, `checkout`, `stash`, or changes to pre-existing modified `AGENTS.md` or `docs/verbatim-goals.md`.
- Use real timeouts for every command. Only permitted test command: `timeout -k 5 120 vendor/bin/phpunit <single-file>`.
- Do not open/dial sockets, contact Telegram/proxies, start servers/background processes, run the full suite, or run `composer verify`.
- `src/Core/**` is zero-regex; do not propose `preg_*()` fixes or edit `@generated` files.
- Never read `.env` or expose session strings, `access_hash`, `auth_key`, nonces, credentials, or key material.
- Final report must contain only `CRITICAL`, `HIGH`, `SELF-TESTED-ONLY`, `FALSE POSITIVES AVOIDED`, and exactly three one-line `NUGGETS`.

## Work State
### Completed
- Confirmed branch `main` with `timeout -k 5 30 git log --oneline -6`; no files were changed.
- Confirmed pre-existing modifications only in `AGENTS.md` and `docs/verbatim-goals.md`.
- Dispatched four read-only audits:
  - Framing/IV: `dd7303cb-91de-4ad8-8b90-146d2369a703`
  - Loops/resources: `83be47a5-2b86-4c4f-bedf-ff1f98a601ef`
  - Proxy tunnelling: `4637d238-732d-45bc-a609-0afda9165df2`
  - TLS/crypto/secrets: `f3c3ae04-f56c-4391-9218-0bbd6b295eec`
- Framing/IV task `dd7303cb-91de-4ad8-8b90-146d2369a703` completed (`child_conversation_id: 3207`) and reported preliminary `CRITICAL` candidates:
  - `src/Core/MTProto/Crypto/PacketCodec.php:135`: `$seqNo = unpack('V', substr($decrypted, 24, 4))[1];` is returned at `:176` without parity, ordering, or uniqueness validation.
  - `src/Core/MTProto/Crypto/PacketCodec.php:148-158`: `message_id` checks only `> 0` and not more than 300 seconds in the future; no lower bound, monotonicity, replay window, `≡0/≡1 mod 4` parity check, or deduplication.
  - `src/Core/MTProto/Connection/MtprotoServerSession.php:194`: `$requests[] = $this->decodeOne($payload, $message['message_id'], $message['seq_no']);` forwards unvalidated values; `VaultMtprotoAnswerer::serveEncrypted` at `:231` reportedly answers every decode and can re-execute non-idempotent RPCs.
- Last status poll showed:
  - Loops/resources `83be47a5-2b86-4c4f-bedf-ff1f98a601ef` still running (`child_conversation_id: 3209`); latest finding says `''` from `readWire`/`readPlain` means “alive, no data this window,” not “closed.”
  - Proxy `4637d238-732d-45bc-a609-0afda9165df2` still running (`child_conversation_id: 3212`); verifying exact line numbers for the write-failure path.

### Active
- Re-poll loops/resources, proxy, and TLS/crypto/secrets tasks and collect their terminal/full reports.
- Collect the complete framing/IV report; its available excerpt is truncated.
- Independently verify every cited line and quoted snippet with scoped graph queries and source inspection.
- Verify the reported empty-read interpretation and proxy write-failure behavior.
- Deduplicate confirmed findings and determine final severity/fix guidance without editing files.

### Blocked
- (none)

## Next Move
1. Re-poll `83be47a5-2b86-4c4f-bedf-ff1f98a601ef`, `4637d238-732d-45bc-a609-0afda9165df2`, and `f3c3ae04-f56c-4391-9218-0bbd6b295eec`; retrieve the full framing result.
2. Verify all findings against source, run only an allowed single-file timeout test if needed, then assemble the exact final report.

## Relevant Files
- `src/Core/MTProto/Crypto/PacketCodec.php:135,148-158,176`: inbound authentication, `seq_no`, `message_id`, IV rotation, and length validation.
- `src/Core/MTProto/Connection/MtprotoServerSession.php:194,273`: request forwarding and read-loop termination.
- `src/Core/MTProto/**/VaultMtprotoAnswerer.php:172,231`: answerer loop and request re-execution path.
- `src/Core/MTProto/Transport/Obfuscated2Codec.php`: obfuscation and IV-rotation audit.
- `src/Core/MTProto/**/FrameCodec.php`: frame pump/codec audit.
- `src/Core/MTProto/Transport/`: `StreamSocket`, HTTP CONNECT, SOCKS5, buffering, timeout, and empty-read behavior.
- `AGENTS.md`: pre-existing modified file; do not read, touch, or report as project work.
- `docs/verbatim-goals.md`: pre-existing modified file; do not touch.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

## Objective
- Conduct a read-only L1 audit of `/home/me/Documents/projects/teleframe`’s raw MTProto wire layer in `src/Core/MTProto/**`, consolidate four parallel L2 audits, and apply no fixes.
- Produce only verified findings with `file:line`, quoted code, trigger, impact, likelihood, and minimal fix.

## Important Details
- Audit surfaces: framing/IV rotation, read-loop termination, proxy tunnelling, and TLS/crypto/secret handling.
- Lead gap: `grep -n 'msg_key\|inner_data' src/Core/MTProto/**/PacketCodec.php` returned 0 hits; verify missing inbound authentication, `message_id`, `seq_no`, replay, and length validation.
- Verify 16-byte per-message IV-rotation symmetry and declared-length bounds before allocation.
- Inspect all `while (true)`, `for (;;)`, and `do {} while` sites, especially `src/Core/MTProto/Connection/MtprotoServerSession.php:273` and `src/Core/MTProto/**/VaultMtprotoAnswerer.php:172`.
- Verify HTTP CONNECT/SOCKS5 parsing, proxy failure handling, buffering/timeouts, empty-read semantics, and silent DIRECT fallback.
- Verify TLS `verify_peer`, `verify_peer_name`, SNI, hop ordering, constant-time secret comparisons, and secret exposure in logs/exceptions.
- Start scoped questions with `graphify query "<question>"`; grep alone is insufficient.
- Strictly read-only: no edits, `git add`, `commit`, `push`, `checkout`, `stash`, or changes to pre-existing modified `AGENTS.md` or `docs/verbatim-goals.md`.
- Use real timeouts for every command. Only permitted test command: `timeout -k 5 120 vendor/bin/phpunit <single-file>`.
- Do not open/dial sockets, contact Telegram/proxies, start servers/background processes, run the full suite, or run `composer verify`.
- `src/Core/**` is zero-regex; do not propose `preg_*()` fixes or edit `@generated` files.
- Never read `.env` or expose session strings, `access_hash`, `auth_key`, nonces, credentials, or key material.
- Final report must contain only `CRITICAL`, `HIGH`, `SELF-TESTED-ONLY`, `FALSE POSITIVES AVOIDED`, and exactly three one-line `NUGGETS`.

## Work State
### Completed
- Confirmed branch `main` with `timeout -k 5 30 git log --oneline -6`; no files were changed.
- Confirmed pre-existing modifications only in `AGENTS.md` and `docs/verbatim-goals.md`.
- Dispatched four read-only audits:
  - Framing/IV: `dd7303cb-91de-4ad8-8b90-146d2369a703`
  - Loops/resources: `83be47a5-2b86-4c4f-bedf-ff1f98a601ef`
  - Proxy tunnelling: `4637d238-732d-45bc-a609-0afda9165df2`
  - TLS/crypto/secrets: `f3c3ae04-f56c-4391-9218-0bbd6b295eec`
- Framing/IV task `dd7303cb-91de-4ad8-8b90-146d2369a703` completed (`child_conversation_id: 3207`) with preliminary `CRITICAL` candidates:
  - `src/Core/MTProto/Crypto/PacketCodec.php:135`: `$seqNo = unpack('V', substr($decrypted, 24, 4))[1];` is returned at `:176` without parity, ordering, or uniqueness validation.
  - `src/Core/MTProto/Crypto/PacketCodec.php:148-158`: `message_id` checks only `> 0` and not more than 300 seconds in the future; no lower bound, monotonicity, replay window, `≡0/≡1 mod 4` parity check, or deduplication.
  - `src/Core/MTProto/Connection/MtprotoServerSession.php:194`: `$requests[] = $this->decodeOne($payload, $message['message_id'], $message['seq_no']);` forwards unvalidated values; `VaultMtprotoAnswerer::serveEncrypted` at `:231` reportedly answers every decode and can re-execute non-idempotent RPCs.
- Re-polled loops/resources and proxy with `wait_ms: 55000`; both remain running:
  - Loops/resources `83be47a5-2b86-4c4f-bedf-ff1f98a601ef` (`child_conversation_id: 3209`): latest finding says `''` from `readWire`/`readPlain` means “alive, no data this window,” not “closed.”
  - Proxy `4637d238-732d-45bc-a609-0afda9165df2` (`child_conversation_id: 3212`): verifying exact line numbers for the write-failure path.

### Active
- Re-poll loops/resources, proxy, and TLS/crypto/secrets tasks and collect their terminal/full reports.
- Retrieve the complete framing/IV report; the available result is truncated.
- Independently verify every cited line and quoted snippet with scoped graph queries and source inspection.
- Verify the empty-read interpretation and proxy write-failure behavior.
- Deduplicate confirmed findings and determine final severity/fix guidance without editing files.

### Blocked
- (none)

## Next Move
1. Re-poll `83be47a5-2b86-4c4f-bedf-ff1f98a601ef`, `4637d238-732d-45bc-a609-0afda9165df2`, and `f3c3ae04-f56c-4391-9218-0bbd6b295eec`; retrieve the full framing result from `dd7303cb-91de-4ad8-8b90-146d2369a703`.
2. Verify all findings against source, run only an allowed single-file timeout test if needed, then assemble the exact final report.

## Relevant Files
- `src/Core/MTProto/Crypto/PacketCodec.php:135,148-158,176`: inbound authentication, `seq_no`, `message_id`, IV rotation, and length validation.
- `src/Core/MTProto/Connection/MtprotoServerSession.php:194,273`: request forwarding and read-loop termination.
- `src/Core/MTProto/**/VaultMtprotoAnswerer.php:172,231`: answerer loop and request re-execution path.
- `src/Core/MTProto/Transport/Obfuscated2Codec.php`: obfuscation and IV-rotation audit.
- `src/Core/MTProto/**/FrameCodec.php`: frame pump/codec audit.
- `src/Core/MTProto/Transport/`: `StreamSocket`, HTTP CONNECT, SOCKS5, buffering, timeout, and empty-read behavior.
- `AGENTS.md`: pre-existing modified file; do not read, touch, or report as project work.
- `docs/verbatim-goals.md`: pre-existing modified file; do not touch.

Continue if you have next steps, or stop and ask for clarification if you are unsure how to proceed.

Continuing. First, re-poll the delegated audits and independently verify the confirmed framing findings against source.
