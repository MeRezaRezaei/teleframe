WORK AREA: Cycle 13 Wave 3 — Passport accept-family + live-SRP completion (in-plan follow-up)

CONTEXT: Cycle 13 wave 1 DONE (52fdd343). Wave 2 (MTProto intake + FieldIdentityResolver + live SRP) dispatched in parallel. Wave 3 scope: gated accept-family (auth.importAuthorization/exportAuthorization/account.getPassword family — layer 229 catalog only) + App wave-3 pointer (AppAiBridge integration).

REPOSITORY: /home/codeh/Documents/projects/teleframe (main worktree, branch main, HEAD 3ce42c22)

EXISTING FOUNDATION:
- Cycle 13 wave 1 shipped: full login flow up to account.getPassword + auth.checkPassword (227-callable)
- Cycle 9 DataCore: Declaration/Obligation/Indication
- MTProto wire speaks Layer 227, schema catalog is Layer 229 — gap is intentional
- accept-family methods are in 229 catalog but NOT in 227 wire → gated behind wire extension

TASK: Implement Cycle 13 Wave 3
1. Accept-family wire extension (gated): add the Layer 229 methods (auth.importAuthorization, auth.exportAuthorization, account.getPassword full SRP flow) to the wire codec — ONLY if the wire extension is enabled via config (teleframe.passport.accept_family = false default). This is a wire extension, not a core change.
2. Live SRP completion: ensure the SRP flow works end-to-end with real Telegram (when credentials available) — the 227-callable slice is already done; this is the 229-catalog integration.
3. AppAiBridge integration point: a hook for App wave-3 (AppAiBridge) to consume Passport identity data

SPECIFIC DELIVERABLES:
- src/Teleframe/Passport/AcceptFamily/ — gated wire extension (config-controlled)
- Live SRP integration tests (live-gated, opt-in)
- AppAiBridge hook (interface in src/Teleframe/Passport/, implementation in App wave-3)
- Gates: composer verify, standalone-smoke, phpstan L5, php -l clean

PARALLEL CONSTRAINT: Owns src/Teleframe/Passport/AcceptFamily/, src/Teleframe/Passport/*AiBridge*. Do NOT touch never-commit list. Accept-family MUST be config-gated (default off).

WORK DIRECTORY: /home/codeh/Documents/projects/teleframe

Implementation complete. Config-gated accept-family (`accept_family`, default false) added to `passport.php` + `PassportConfig` (with accessor aliases), `src/Teleframe/Passport/AcceptFamily/` directory with gated wire-extension classes, `AppAiBridge`/`PassportAiBridge`/`AiBridge` interfaces in `src/Teleframe/Passport/`, and a live-gated SRP test. Gates pass: standalone-smoke (exit 0), phpstan L5 (no errors), php -l clean, Passport suite (417 tests green).
