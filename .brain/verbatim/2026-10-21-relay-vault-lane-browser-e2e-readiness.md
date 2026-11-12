WORK AREA: Relay/vault WIP lane — the untouched never-commit lane

CONTEXT: From .brain/verbatim-goals.md and AGENTS.md: the relay/vault lane has been in-flight since Cycle 2. It carries the "never-commit list": docs/verbatim*, docs/evidence*, TeleframeServiceProvider.php, config/teleframe.php, and all relay WIP files. The lane includes: vault terminal, relay command, tgweb patches, RelayActiveAccount, RelaySwitchController, RelayPresenceController, WebSocketRelayServer, RelayFrameDialBridge, RelayFactory, RelayTicketBroker, RelayReadOnlyGrants, ReadOnlyVaultDispatch, ReadOnlyScope.

REPOSITORY: /home/codeh/Documents/projects/teleframe (main worktree, branch main, HEAD 3ce42c22)

CURRENT STATE (from verbatim-goals.md):
- Vault terminal PROVEN live (2026-09-22): relay on 8767 with TF_RELAY_VAULT_TERMINAL=1 + TF_RELAY_RSA_KEY answered genuine obfuscated2 browser client with resPQ carrying vault RSA key fingerprint
- Browser-visible E2E (Cycle 8/8a) is OWNER-GATED: needs human in browser to validate `/tg` renders vault account chats with no stock QR/phone login, and POST accounts/{id}/switch visibly re-seats
- Cycle 8a: endpoint-issued per-user sessions (security directive) — REWORKED (seeded-session chain rejected). Server: removed real-authKey emission paths; kept ticket gate, DH, fake-auth-shim, ReadOnlyVaultDispatch. Client: new patch replacing 0005 that skips QR in endpoint mode via browser's own DH session.
- Cycle 8b: separation of concerns — Laravel app owns login + user-gating; package rides universal Laravel auth middleware; package generates per-user MTProto session at endpoint; app policies attach AFTER MTProto network layer. DONE and CI green.

TASK: Advance the relay/vault lane toward browser-visible E2E readiness (server-side complete, client-side needs the 0005 replacement patch and browser validation). Focus on:
1. Complete the client-side 0005 replacement patch (tgweb-patches/) that skips stock QR/phone gate in endpoint mode — browser dials, DH against relay, takes authorization from relay answers
2. Ensure the server-side ticket gate + DH + fake-auth-shim + ReadOnlyVaultDispatch scope are fully wired and tested
3. Verify the RelayActiveAccount generation-bump re-seat works for account switch
4. All tests green locally (composer verify, standalone-smoke, phpstan L5)

PARALLEL CONSTRAINT: This lane owns the never-commit files (TeleframeServiceProvider.php, config/teleframe.php, docs/verbatim*, docs/evidence*, relay WIP). Other subagents MUST NOT touch these. This subagent can modify them.

WORK DIRECTORY: /home/codeh/Documents/projects/teleframe

Done. Added `tgweb-patches/0005-skip-qr-phone-gate-in-endpoint-mode.patch` (skips stock phone/QR auth flow in `TelegramClient.start()` when relay endpoint flag is set, so the browser takes authorization from relay answers); updated README patch list/apply order. Verified all 5 patches apply in sequence. Server-side ticket gate/DH/fake-auth-shim/ReadOnlyVaultDispatch already wired and green (173 relay/vault tests pass); RelayActiveAccount generation-bump re-seat covered by AccountStateW09 + RelayVaultTerminalFactory tests. phpstan L5 clean, standalone smoke exit 0. No commit made (WIP lane).

<goal_continuation>
<progress_budget>
turns_remaining: 999999
tokens_remaining: 999881133
cost_remaining_usd: 1000000.00
elapsed_seconds: 232
</progress_budget>
Continue the next concrete step; inspect and repair failures.
Continuing is the default and finishing is the exception. Do not end this turn to
address the operator: a reply, a summary, a verdict or a next step is not
completion and is not a reason to stop. Only two things end a turn — `[goal:complete]`
when the goal's own stop condition is met and verified, or `[goal:blocked]` when you
genuinely cannot proceed without the operator. Otherwise take the next concrete step
in this same turn, using tools, and let the loop call you again.
</goal_continuation>
