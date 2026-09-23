# Verbatim Goals Index — teleframe INSPECTION worktree (read-only senior test)

Dynamic goal chain per the multi-parallel-nested-subagent-goal-driven-development
skill. This worktree (`teleframe-inspect`, branch
`inspection/2026-09-22-senior-test`, based on HEAD `6de04a7e`) is the READ-ONLY
inspection sandbox — it MUST never touch the main worktree
(`/home/me/Documents/projects/teleframe`, where another agent is mid-cycle on
relay/vault WIP). The goal PLUGIN holds ONE static infinite goal (anti-stop
guard); THIS file tracks the dynamic goals.

Source of truth for the verbatim: `docs/verbatim.md` in THIS worktree.

---

## Cycle I — Full read-only senior inspection + test report

- [x] **Run a full read-only inspection test of the teleframe project and
      store a complete senior test report in the project.**
      Evidence (2026-09-22): report at
      `docs/test-reports/2026-09-22-senior-inspection.md` (329 lines, 8
      sections, 43 findings: 1 CRITICAL / 6 HIGH / 16 MEDIUM / 20 LOW).
      Wave 1: 6 parallel inspectors (gates, hardrules, sec, arch, tests, wip)
      all COMPLETE. Gates: composer verify PASS (1364 tests, phpstan OK),
      standalone-smoke PASS 45/45, Pg track PASS (11 tests), regen
      idempotence PASS (run-2 byte-identical), php -l lint FAIL (11 invalid
      generated files — CRITICAL W-01). Wave 2 senior tester spot-verified
      a–e claims. Wave 3 goal-verify: report valid + complete; all 4 top
      claims confirmed against reality; read-only proof PASS (main tree
      never written by us — baseline-status.txt vs final-status.txt;
      `git worktree list` shows both trees; other agent's own concurrent
      edits observed but not caused by inspection).
      Verbatim slice: *"i need another agent to do double check test things a
      read only way that does not make the other one intrupted but since this
      project is big we need a senior tester agent to make a full test report
      and stores it in project and just make yourself a new git work tree and
      store this verbatim there and start the full inspection test to find out
      wakness of the porject"*
      - Objective: from a separate git worktree (this one), run the full
        verification gates read-only against the other agent's workspace
        (`composer verify`, `php bin/standalone-smoke.php`, Pg track if
        available, regeneration idempotence, zero-regex / hard-rules audit,
        session-string-credential audit, Redis wire-key / bind-key stability,
        MTProto crypto+transport security review, architecture-vs-AGENTS.md
        consistency, test-coverage audit, and a read-only review of the
        main worktree's uncommitted WIP snapshot) without mutating or
        interrupting the main worktree; a senior tester agent synthesizes a
        FULL TEST REPORT (weaknesses, evidence, severity, recommendations)
        and stores it at `docs/test-reports/2026-09-22-senior-inspection.md`.
      - Success criteria: report file exists with per-domain findings backed
        by actual command output; every gate either passed (with evidence) or
        is recorded as failed/not-run with a reason; main worktree untouched
        (git status in the main tree byte-identical before/after, no writes);
        weakness list is concrete (file:line + evidence), not hand-wavy;
        report is checked against reality by a verifying pass before the goal
        is check marked.
      - Reality it faces: project is a single-package MTProto engine
        (`src/Core/MTProto`, Layer 227 wire vs Layer 229 schema — intentional
        gap) + Laravel glue + consumer modules (`src/Teleframe/*`, relay/control
        chain). Main worktree is mid-cycle (dirty: hot-reload listen/react,
        account lifecycle, tgweb patches — see `git diff HEAD` + untracked
        files in the main worktree). Vendor is symlinked into this worktree so
        gates run. Live credentials are NOT available; live gates are opt-in
        and must be marked not-run.
## Cycle II — Fix all 43 findings (W-01..W-43)

- [x] **Fix every weakness from the senior inspection report.**
      Evidence (2026-09-23): all 7 fix agents (fa..fg) COMPLETE — fix-fa.md
      (W-01/W-04/W-43: generator template fixed, 11 broken DTOs regenerated
      parse-clean, ship-purge guarded + --prune opt-in, botapi layer 229
      stamped), fix-fb.md (W-02/W-08/W-10/W-11: /apiws ticket gate, RSA>=2048,
      TCP secret+loopback guard, atomic GETDEL redeem), fix-fc.md
      (W-24/W-25/W-26: TLS verify_peer on w/ TF_INSECURE_TLS opt-out, WS frame
      cap 1009, vault AEAD-sealed manifests + 0700 restore + symlink reject),
      fix-fe.md (W-09 scoped switch, W-17 MarkdownEntityParser rename,
      W-12 in-place int-scope normalize + in-place OR WIP patch), fix-ff.md
      (W-16/W-27..W-32/W-42 AGENTS.md+config+Daemon), fix-fg.md (9 WIP-only
      patches in inspection-snapshot/fixes-for-main/). Wave 2: v1-gates PASS
      against worktree-first bootstrap (autoload proof: SchemaRegenerator +
      Teleframe resolve to worktree src; php -l 61 files 0 fail; phpunit
      1637→1644 tests / 24570→24590 assert, 0 fail; composer verify exit 0,
      phpstan OK; standalone-smoke exit 0; regen --ship run1==run2 idempotent;
      TELEFRAME_PG=1 11 tests/144 assert PASS), v2-audit wrote Fix Status
      appendix (docs/test-reports/2026-09-22-senior-inspection.md line 333+):
      FIXED-verified 27 · FIXED-nodirect(docs+config) 10 · WIP-PATCH 10 ·
      NOT-DONE 6 (W-05 blocked on WIP lane, W-19/20/21/22/35 need
      src-touch/TTY/subprocess — all documented with reasons). Main tree never
      written (read-only proof preserved).
      Verbatim slice: *"very good now just use the verbatim you just made and
      fix them all"* (+ the report itself, docs/test-reports/2026-09-22-senior-inspection.md).
      - Objective: implement fixes for all 43 findings in the teleframe-inspect
        worktree: W-01 CRITICAL (generator emits invalid PHP — fix generator,
        regenerate, php -l green), W-02..W-07 HIGH (unauthenticated /apiws,
        suite-less tests + VaultCommandTest, migration purge guard,
        tgweb/dist CI-red test skip, RelayPipeline tests,
        orphaned-Control-tests), 16 MEDIUM, 20 LOW. Findings on WIP-only code
        (absent from HEAD) become patch files in
        inspection-snapshot/fixes-for-main/. Never touch the main tree.
      - Success criteria: every finding is either fixed-and-verified in the
        worktree (tests/checks passing, evidence quoted) or explicitly marked
        deferred-with-reason in the report's fix-status appendix; gates
        re-run in the worktree: composer verify PASS, standalone-smoke PASS,
        Pg PASS (if available), regen idempotence PASS, php -l PASS on
        src/; the report gains a Fix Status appendix (W-01..W-43 →
        fixed/deferred + evidence); main tree untouched.
      - Reality it faces: baseline HEAD 6de04a7e; the 43 findings are
        documented with file:line + evidence in
        docs/test-reports/2026-09-22-senior-inspection.md and .ledger/*.md;
        the worktree already has run-1/run-2 regen output from the gates
        wave (expected, re-derived by the generator fix); vendor symlinked
        (do not delete); main tree occupied by the other agent (read-only
        for us); WIP-only code lives only in inspection-snapshot/wip/.
