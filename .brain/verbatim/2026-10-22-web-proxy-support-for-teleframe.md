[Implementing WEB proxy support for Teleframe](codeg://session/4050)  /brain-verbatim-workflow /brain-verbatim-goal-anchoring /brain-testing /brain-database /brain read the session and continue its work

Session 4050 read: the proxy work ran through full implementation and gates, was committed per the transcript, and the session ended mid-verification. Loading the operator-named skills and probing reality (git state + skill stack) now.

Reality check: **the working tree is clean and the proxy work is committed** — `3c372175 feat: add WEB proxy support (outbound + inbound) + sponsor channel` on `feature/proxy-support`. Local brain stack is absent (application repo); global roots are live, which is where the router sends me. Now running the resume boundary: startup gate + brain-state listing.

Startup gate first per the anchoring protocol — then the operative verbatim, coverage ledger, and the committed change's shape.

Startup gate resolved: `.brain/master-goal.md` holds the never-reworded static infinite goal. Re-asserting it in the plugin now (it currently holds my session-derived goal — the anchoring skill says the plugin holds ONE static goal, dynamic goals live in the index), then re-measuring the gates on the committed tree, because session 4050 was cut off mid-verification.

All proxy-area gates pass on the committed tree, PHPStan clean, credential guard clean. Static infinite goal re-asserted in the plugin. Now checking the remaining verbatim scope: "telegram supported proxies" — what outbound types exist vs what the verbatim implies, plus push/CI state.

Verbatim-vs-reality comparison now has a concrete shape. Outbound supports `http, https, socks5, web`; **no outbound MTProto proxy type**. Checking whether `mtproto` is routed anywhere and how the branch relates to main:

Two real findings against reality:

1. **`teleframe.php` defaults `proxy.default` to `'mtproto'`**, `Client::setProxy` accepts `mtproto` as valid — but `StreamSocket` only implements `http, https, socks5, web` and throws for `mtproto`. If the factory passes the config default through, every default-config outbound dial throws.
2. **Branch topology**: `feature/proxy-support` (1 commit) diverged from the same base `3ce42c22`; `main` is 4 commits ahead on the other worktree — merge/push still pending.

Verifying the mtproto flow through the factory before concluding:

The wiring confirms a live-path defect: config defaults `TELEFRAME_PROXY_TYPE` to `'mtproto'`, Client validates `mtproto` as supported, factories pass the default through — but `StreamSocket::connectViaProxy` throws `unsupported proxy type "mtproto"`. The verbatim promises "telegram supported proxies" and MTProto-proxy outbound is one. That's the highest-blast-radius remaining chunk. Reading the reuse surface before planning:

The vf documents MTProto proxy as "supported" (`Client.php:144` per the architecture doc) — but the transport layer throws for it. That's an over-claimed capability: the exact defect class `brain-audit` warns about. Before implementing the outbound MTProto-proxy tunnel, I need the in-tree evidence of the wire algorithm — the relay answerer already implements the ACCEPT side, so its client-mirror is derivable from code, not guesses.

The README carries no wire spec. Getting the exact client-handshake algorithm from primary source code via the developer index:

## Objective
- Continue the work of session #4050 "Implementing WEB proxy support for Teleframe" (codeg://session/4050) using the brain skill methodology — re-read its transcript, re-derive the operator's requested objective from verbatims, and finish the remaining WEB-proxy work "full and solve all frictions."
- Active OpenCode goal (persisted, edited, preserve verbatim): "read verbatims and tell me what i asked for version one which is using this package indie another app of mine? just do them full and slove all their frictions using brain methodology" — success criteria: Session 4050's stated objectives satisfied with committed evidence (clean git status for touched files, targeted verification gates pasted).

## Important Details
- Session #4050 (open_code): status `pending_review`, branch `feature/proxy-support`, model `nemotron-3-ultra-free`, workspace `/home/codeh/Documents/projects/teleframe-web-proxy`, 416 messages, ~105M tokens.
- Goal set via OpenCode goal tool with sentinel budgets (maxTurns/maxTokens/maxDurationMs/maxCostUsd = 9007199254740991); goal lifecycle record shows one objective edit (see verbatim above).
- AGENTS.md hard rules: never run the full test suite locally; verify only the changed area; zero regex outside allow-list; goal resumed-not-restarted; collect every dispatched subagent; git status clean before completion.
- Skills requested by user: `/brain` (loaded — router), `/brain-verbatim-workflow`, `/brain-verbatim-goal-anchoring`, `/brain-testing`, `/brain-database` (requested; only brain's load result visible so far).
- Brain router probe rule: run `timeout -k 5 30 bash -c 'test -f brain-doctrine/SKILL.md && echo "LOCAL: stack present" || echo "LOCAL: absent"; ...'`; if absent, load skills by absolute global path from `~/.config/opencode/skills/<name>/SKILL.md`, `~/.agents/skills/`, or `~/.claude/skills/`.
- Session 4050 end-state from recent messages: all 109 tests pass (1 skipped); PHPStan clean on entire `src/`; full credential guard clean; standalone smoke passes; todo marked complete. Covered: `WebProxyStream::openStream()` (OPEN frame), `writeStream()` (DATA frames with chunking), `closeStream()` (CLOSE), `ping()` (PING), `isClosed()`, unknown/closed-stream/closed-connection errors, WebSocket wrapping (FIN + mask bits), sponsor channel getter, EOF via `readStreamExact`.

## Work State
### Completed
- Goal set (and later edited per lifecycle record to the verbatim above).
- Session 4050 header + most recent ~26 of 416 messages read; implementation there reads as complete (tests/PHPStan/credential guard/smoke all passing).
- `/brain` router skill loaded.

### Active
- Re-deriving the operator's actual verbatim objective from session 4050 ("version one ... using this package inside another app of mine; do them full and solve all their frictions").
- Loading remaining requested skills: brain-verbatim-workflow, brain-verbatim-goal-anchoring, brain-testing, brain-database (not yet confirmed loaded).

### Blocked
- `nowledge_mem_search` failed: `Connection refused (os error 111)` at `http://127.0.0.1:14242` — Nowledge Mem server not running; retry later or use fallback (`nowledge_mem_working_memory`).
- Older turns of session 4050 (416 total messages) not yet read — verbatims not yet recovered.

## Next Move
1. Load remaining skills (brain-verbatim-workflow, brain-verbatim-goal-anchoring, brain-testing, brain-database) and run the brain router stack probe; read older portions of session 4050 (416 messages) to recover the operator's verbatim asks for "version one."
2. Call `nowledge_mem_context_bundle` for identity/scope/rules once the mem server is back; then re-derive the concrete objective (web proxy support in Teleframe consumed by another app) and finish remaining frictions/work per brain methodology with targeted verification gates.

## Relevant Files
- `/home/codeh/Documents/projects/teleframe-web-proxy`: session 4050 workspace, branch `feature/proxy-support`.
- `codeg://session/4050`: full 416-message transcript to re-read for verbatims.
- `AGENTS.md` (repo root): hard rules governing verification and completion.
- `brain-doctrine/SKILL.md` (local) or `~/.config/opencode/skills/<name>/SKILL.md`, `~/.agents/skills/`, `~/.claude/skills/` (global): brain skill stack locations.

<goal_continuation>
<progress_budget>
turns_remaining: 9007199254740990
tokens_remaining: 9007199254740991
cost_remaining_usd: 9007199254740991.00
elapsed_seconds: 413
</progress_budget>
Continue the next concrete step; inspect and repair failures.
Continuing is the default and finishing is the exception. Do not end this turn to
address the operator: a reply, a summary, a verdict or a next step is not
completion and is not a reason to stop. Only two things end a turn — `[goal:complete]`
when the goal's own stop condition is met and verified, or `[goal:blocked]` when you
genuinely cannot proceed without the operator. Otherwise take the next concrete step
in this same turn, using tools, and let the loop call you again.
</goal_continuation>

## Objective
- Continue open_code session #4050 "Implementing WEB proxy support for Teleframe" (codeg://session/4050, `pending_review`, ws `/home/codeh/Documents/projects/teleframe-web-proxy`): finish remaining proxy work "full and solve all frictions" per brain methodology.
- Active OpenCode goal (verbatim, never reworded): "read verbatims and tell me what i asked for version one which is using this package indie another app of mine? just do them full and slove all their frictions using brain methodology" — success: Session 4050's objectives satisfied with committed evidence (clean git status for touched files, targeted verification gates pasted).

## Important Details
- Operative verbatim (`.brain/verbatim/2026-10-21-proxy-support.md`): "the fact is we want to add proxy support to teleframe so any app that installs it has support for telegram supported proxies".
- Master goal (`.brain/master-goal.md`): "Version One, fully friction-closed"; stop condition = (a) three consecutive parallel fan-out extraction rounds each returning "no other goal" AND (b) every capability verbatim-vs-reality verified with live/host-install evidence. Boundary: Telegram Web view is V2 (`TELEGRAM_WEB_ENABLED`); Layer 229-schema vs 227-wire gap intentional; never widen `src/Teleframe/Warm/LiveEndpointPolicy.php`.
- AGENTS.md hard rules: never run full test suite locally; verify only changed area; zero regex outside allow-list; goal resumed-not-restarted; collect every dispatched subagent; git clean before completion; push to origin (GitLab) only, never GitHub directly.
- Gates re-measured on committed tree — ALL green: WebProxyStreamTest 15 tests/49 assertions (1 skipped), WebSocketFrameTest 9/16, WebProxyBridgeTest 12/24, SponsorChannelTest 6/8, ClientOfflineContractTest 30/101; PHPStan level 5 on `src/Core/MTProto src/Laravel/Console`: No errors; standalone-smoke green; scan-credentials exit 0 clean (5929 files).
- DEFECT (highest blast radius): config `src/Laravel/config/teleframe.php` ('proxy' section ~line 311-330) defaults `'default' => env('TELEFRAME_PROXY_TYPE', 'mtproto')`; `Client::setProxy` (Client.php:151) validates `['socks5','http','https','mtproto','web']` but `StreamSocket::connectViaProxy` (StreamSocket.php:331-333) throws `"StreamSocket: unsupported proxy type \"mtproto\" (supported: http, https, socks5, web)"` — outbound MTProto proxy unimplemented yet default-config'd + doc-over-claimed in `docs/proxy-sources/TELEFRAME_PROXY_ARCHITECTURE.md` ("MTProto | Client.php:144").
- Factory wiring: `src/Laravel/Services/TeleframeClient.php` passes `$proxyConfig ?? $this->defaultProxyConfig` → `$mtproto->setProxy(...)` in user()/botMtproto(); bot() → BotClient (Guzzle proxy). No `TeleframeServiceProvider.php` exists (providers: AppServiceProvider, PassportServiceProvider, SupervisorServiceProvider, StoreBackupServiceProvider, NotifyServiceProvider) — binding location unresolved.
- Branch topology: merge-base(main, feature/proxy-support)=`3ce42c22`; feature = 1 commit ahead (`3c372175 feat: add WEB proxy support (outbound + inbound) + sponsor channel`, NO upstream); main = 4 commits ahead (`75088507` TfUpdate/TfUser relation legs; `7a75a49d` IngestConsumerTest; `7c3db72e` Cycle 17/18 mutation fixes — touched config/teleframe.php, BotClient.php, AppServiceProvider.php, infection json5s, bin scripts, docs; +1 unlisted); main `[origin/main: ahead 13]`. Worktrees: `/home/codeh/Documents/projects/teleframe` [main], `/home/codeh/Documents/projects/teleframe-web-proxy` [feature/proxy-support] — merge must run `git -C` at main worktree.
- In-tree obfuscated2 assets: `Obfuscated2Codec.php` (server ACCEPT mode; 64-byte header; tags 0xEFEFEFEF abridged / 0xEEEEEEEE intermediate / 0xDDDDDDDD secure), `Obfuscated2Cipher.php` (stateful AES-256-CTR pair, `xcrypt($data, fromClient: bool)`, payload continues at keystream offset 64), `WebSocketObfuscated2Link.php`, `Obfuscated2Exception.php`, `RelayServer.php`, `WebSocketRelayServer.php`, `VaultMtprotoAnswerer.php` (709 lines, WS /apiws DH answerer — NOT MTProxy-secret), `Connection/MtprotoServerSession.php` (440). `FrameCodec::writeInit` sends `"\xef"`; RelayCommand.php:302-308 mirrors it upstream after terminating client obfuscation.
- Outbound MTProto proxy architecture decision: tunnel = TCP to proxy + 64-byte obfuscated2 header with secret-derived keys (incl. faked-TLS dd/e0/e1 detection), then abridged traffic flows under CTR in both directions — needs stateful cipher wrap (PHP userland stream wrapper via `stream_wrapper_register` OR dedicated connection object mirroring `WebProxyConnection`/EncryptedConnection surface). Subtlety: post-header bytes (incl. `writeInit`) must pass through the client cipher.
- Spec-source research: mtg raw docs 404 twice; firecrawl_developer_search → `401 Unauthorized: Invalid token` (terminal, fell back to webfetch); mtg repo tree via `api.github.com/repos/9seconds/mtg/git/trees/HEAD?recursive=1` saved at `/home/codeh/.local/share/codeh-opencode/opencode/tool-output/tool_1625003de001qVoTsFcoxVKT2q` — key files: `mtglib/obfuscation/handshake_frame.go`, `handshake_frame_test.go`, `handshake_frame_fuzz_test.go`, testdata snapshots `client-handshake-snapshot-4529d55776e2d427.json` / `-585c944d672f60a2.json`; seriyps/mtproto_proxy README fetched (dd 'secure' secrets, 'ee' fake-TLS base64 secrets, domain fronting).
- Nowledge Mem down (`Connection refused (os error 111)` at `http://127.0.0.1:14242`) — repo `.brain/` files are the fallback authority.

## Work State
### Completed
- All four operator-named skills loaded: brain-verbatim-workflow, brain-verbatim-goal-anchoring, brain-testing, brain-database; router probe done (LOCAL absent; GLOBAL roots: `~/.config/opencode/skills`, `~/.agents/skills`, `~/.claude/skills`).
- Session 4050 resume verified: tree clean, proxy commit `3c372175` landed on `feature/proxy-support`.
- Startup gate: goal plugin re-asserted to the static master-goal text verbatim (objective updated once, lifecycle shows auto-continue 1 used).
- `.brain/` inventory + master-goal + operative verbatim + coverage ledger + verbatim-goals tail read; verbatim-vs-reality gap analysis complete (outbound matrix: http/https/socks5/web + Bot API Guzzle yes; outbound mtproto NO; inbound: MTProto obfuscated2 relay, WebSocket relay, WEB proxy server yes).
- All five targeted proxy-area tests re-run green on committed tree; PHPStan clean; smoke + credential guard green.
- MTProxy primary-source target located (mtg obfuscation handshake files + snapshot test vectors).

### Active
- Fetching `mtglib/obfuscation/handshake_frame.go` (+ tests/snapshots) to extract the exact client-handshake algorithm (secret XOR/SHA256 derivation, faked-TLS dd/e0/e1) — no guessing allowed.
- Designing outbound MTProto proxy implementation: `mtprotoTunnel` in StreamSocket + `type='mtproto'` routing in `Client::connectEncrypted`, reusing `Obfuscated2Cipher`.
- Pending fixes chained to that work: config default `'mtproto'` (throws), TELEFRAME_PROXY_ARCHITECTURE.md over-claim, tests, commit.

### Blocked
- nowledge_mem_* unreachable (connection refused, 127.0.0.1:14242) — retry once later, then rely on `.brain/` files.
- main is checked out in the sibling worktree — cannot check out main here; merge via `git -C /home/codeh/Documents/projects/teleframe`.

## Next Move
1. webfetch `https://raw.githubusercontent.com/9seconds/mtg/master/mtglib/obfuscation/handshake_frame.go` (+ `handshake_frame_test.go`, snapshot JSONs) and pin the client-side MTProxy handshake algorithm as the implementation contract.
2. Read `StreamSocket.php` regions (`createConnection`, `webProxyConnect` ~310-420+) and `Connection/WebProxyConnection.php` surface; choose stream-wrapper vs connection-object; implement outbound `mtproto` tunnel + routing; fix config default + doc over-claim; add tests (reuse handshake snapshots as vectors); run targeted gates (same 5 test files + phpstan on changed packages + scan-credentials + standalone-smoke); commit.
3. Merge `feature/proxy-support` into main at the teleframe worktree (conflict risk: `7c3db72e` touched `config/teleframe.php`, `BotClient.php`), push both to origin (GitLab); publish-public runs on default-branch pushes → then GitHub CI via `gh`; update `.brain/verbatim-goals.md` + `.brain/verbatim-coverage.md` evidence; then continue ladder toward master-goal stop condition.

## Relevant Files
- `/home/codeh/Documents/projects/teleframe-web-proxy` — worktree, `feature/proxy-support` @ `3c372175` (clean).
- `/home/codeh/Documents/projects/teleframe` — worktree, `main` @ `75088507`, ahead 13 of origin/main.
- `src/Core/MTProto/Client.php` — `setProxy()` :149, `connectEncrypted()` :692-740 (web vs socket routing).
- `src/Core/MTProto/Transport/StreamSocket.php` — `connectViaProxy()` :319-333 (throw for mtproto; web → `webProxyConnect`), 1100 lines.
- `src/Core/MTProto/Transport/Obfuscated2Cipher.php` / `Obfuscated2Codec.php` / `Obfuscated2Exception.php` / `WebSocketObfuscated2Link.php` — obfuscated2 building blocks.
- `src/Core/MTProto/Connection/MtprotoServerSession.php`, `src/Core/MTProto/Transport/VaultMtprotoAnswerer.php` — inbound MTProto session machinery.
- `src/Laravel/Services/TeleframeClient.php` — factory proxy wiring (`defaultProxyConfig`).
- `src/Laravel/config/teleframe.php` — `'proxy'` section, faulty default `'mtproto'`.
- `src/Laravel/Console/RelayCommand.php` (:302-308), `src/Core/MTProto/Transport/FrameCodec.php` (`writeInit` `"\xef"`).
- `docs/proxy-sources/TELEFRAME_PROXY_ARCHITECTURE.md` (over-claim), `OFFICIAL_SOURCES.md`, `THIRD_PARTY_SOURCES.md`.
- `.brain/master-goal.md`, `.brain/verbatim/2026-10-21-proxy-support.md`, `.brain/verbatim-goals.md` (12074 lines; tail holds friction-hunt status), `.brain/verbatim-coverage.md` (519 lines).
- `tests/Core/MTProto/Transport/{WebProxyStreamTest,WebSocketFrameTest,WebProxyBridgeTest,SponsorChannelTest}.php`, `tests/Core/MTProto/ClientOfflineContractTest.php` — passing gates.
- `/home/codeh/.local/share/codeh-opencode/opencode/tool-output/tool_1625003de001qVoTsFcoxVKT2q` — saved mtg GitHub tree JSON.
- URLs: `https://raw.githubusercontent.com/9seconds/mtg/master/mtglib/obfuscation/handshake_frame.go`, `https://raw.githubusercontent.com/seriyps/mtproto_proxy/HEAD/README.md`, `https://api.github.com/repos/9seconds/mtg/git/trees/HEAD?recursive=1`.
- `codeg://session/4050` — 416-message transcript for re-reads.
