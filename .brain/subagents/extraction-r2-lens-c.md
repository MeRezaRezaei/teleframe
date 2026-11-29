# Lens C — Standing-condition sweep (extraction round 2)

Verdict: **NO OTHER GOAL**

## Artifacts read

- `.github/workflows/` — all 8 workflow files: `db-tracks.yml`, `fidelity-audit.yml`, `host-install.yml`, `opencode-agents.yml`, `pr-review-agent.yml`, `regen-gates.yml`, `security.yml`, `verify-php.yml`.
- `.gitlab-ci.yml` (full, 64 070 B).
- `docs/schema/fidelity-audit.md` — Headline + Authority coverage + machine block.
- `ci/shard-budgets.json`, `ci/shard-timings-raw.tsv`, `ci/phpunit-shards.json`.
- `bin/audit-fidelity.php` — read only (header + exit-code contract + check list); not executed.
- `.brain/verbatim-goals.md` — grep for every finding keyword + last ~400 lines reviewed.
- `.brain/evidence/` — ls + read `2026-10-22-public-history-leak-incident.md`, `2026-10-22-web-proxy-finalize.md`, `2026-10-22-goal-plugin-config-hook-absence.md`, `2026-10-17-host-install-coverage-audit.md`, `2026-10-17-mutation-entityparser-final-triage.md`; raw `summary.tsv`/`summary2.tsv`.
- `.brain/test-reports/` — both senior-inspection files (grep for FAIL/RED/escaped/skipped).
- `.credential-guard-baseline`.
- Ran (fast, safe, bounded): `php bin/scan-credentials.php` (exit 0, 3 receipted), `php bin/standalone-smoke.php` (exit 0), `php bin/check-public-surface.php` (exit 1 on private tree by design; CI runs it on the exported tree, exit 0), `php bin/check-identity-invariants.php` (exit 0), `php bin/verify-shard-partition.php` (exit 0), `php bin/friction-gate.php --list` (uncovered 0), `php bin/friction-gate.php` fast tier (10/10 green).

## Findings enumerated (standing conditions)

1. **Fidelity audit** (`docs/schema/fidelity-audit.md` Headline) — engine `mysql`; `COPYING-GAP 0`, `UNEXPLAINED 0`, `STORAGE-TRANSLATION 27` (each with a recorded reason in the report), `DELIBERATE 10` (each cited to a test/migration). Gate `fidelity-audit.yml` (mysql:8.4) is green on these. Authority-coverage counts published: `mirror tables with no catalog entry and no resolver provenance: 27` (:127), `mirror tables with no catalog entry: 217` (:128), `columns no TL field could be attributed to: 385` (:129), `faithful: 0` (machine block). These are coverage measurements, not gate failures: the fidelity gate fails only on `UNEXPLAINED > 0` or a stale committed report, both of which are zero/current. No CI gate is red on them.
2. **Credential guard** — `php bin/scan-credentials.php` exit 0 with 3 receipted exposures (2 Telegram session blobs in `docs/verbatim/2026-09-14-…md`, 1 synthetic 300-char MySQL truncation probe in `tests/MySql/…`). All three are receipted in `.credential-guard-baseline` and are the SEC-3 exposure.
3. **Standalone smoke** — exit 0 (116 modules).
4. **Identity invariants** — 5/5 held, 0 violated.
5. **Shard partition** — OK, every collected test run by exactly one shard.
6. **Friction gate** — 30 distinct identities, 22 claims, 0 uncovered, 0 orphaned; fast tier 10/10 green.
7. **Test wall-clock budget** — `ci/shard-budgets.json` carries 9 `floor`-kind areas (Bus, Console, Handler, Ingest, Laravel, Mirror, New, Pg, Schema) and 3 measured-but-over-target areas (Backup 74.2 s, Core 68.0 s, Credentials 110.5 s); `Support` falsely claims `no-suite`. Published finding.
8. **ci/shard-timings-raw.tsv** — corrupted runs (exit 1/2) for Bus, Console, Handler, Ingest, Laravel, Mirror, New, Pg, Schema (lower bounds on broken runs, another lane owned the machine). Published finding.
9. **Public surface** — CI runs on the exported tree and passes (0 outside manifest, 0 on strip set). On the private tree the script reports 729 outside-manifest by design (private paths), which is expected and not a gate failure.
10. **Host-install gate** — proves install/boot + refusal-by-name for all six capabilities; does not enter any capability. Published finding (evidence 2026-10-17-host-install-coverage-audit.md).
11. **Publish baseline** — hardcoded 50-commit window resolves at candidate #56; mirror can stall. Published finding (verbatim-goals.md 9277+).
12. **Mutation testing** — `src/Bot`, `src/Laravel`, `src/Teleframe` (601 classes, 23 namespaces) have no scope; `src/Teleframe/Ingest` and `src/Schema` scoped but too large; 172 Bus + 1 633 Schema skipped mutants unattributed. Published finding.

## Exclusions (why none becomes a new mission)

- **Schema mutation slice** ("Make every Schema mutation slice measurable") — explicitly in flight in a parallel lane (ruled out by task). `verbatim-goals.md:12118`.
- **SEC-3** (purge the 2 receipted SEC-1 blobs from pushed history) — owner-gated and destructive (`git filter-repo` + live session revocation); two owner-only decisions. `verbatim-goals.md:982`.
- **Browser E2E for `/tg`** — owner-gated ("you cant validate it without me it needs interaction"). `verbatim-goals.md:548`.
- **Revoking a live Telegram session** — owner-gated. Same as SEC-3.
- **Anything already `[x]`** in the index — excluded.
- **Wall-clock budget reconciliation** (9 `floor` → `operator-gated`, `Support` false `no-suite`, wire `composer test-budget` into `verify-php.yml`, friction-gate `declared-but-dead`, two false AGENTS.md claims) — already an open goal. `verbatim-goals.md:9845-9857`.
- **Publish-baseline wedge** (declared-first resolution, 50→unbounded window) — already an open goal. `verbatim-goals.md:9184-9208`, `:9352-9367`.
- **Host-install capability entry** (V1.1–V1.6 enter the capability, not just the refusal) — already an open goal. `verbatim-goals.md:10251-10264`.
- **Mutation scoping** (601 classes no scope; Ingest/Schema slicing; CI job) — already open goals (46.71 and the follow-up chain). `verbatim-goals.md:8271`, `:8320-8325`.
- **Fidelity authority-coverage counts** (27 mirror tables with no catalog entry and no resolver provenance; 217 mirror tables with no catalog entry; 385 unattributed columns) — these are coverage measurements published by an audit whose gate is green (`COPYING-GAP 0`, `UNEXPLAINED 0`, committed report current against mysql:8.4). No standing-condition gate fails on them, and closing them is a catalog/TL-coverage design decision (which tables are engine-owned vs. mirror-owned) that belongs to the fidelity-gate owner, not a self-contained agent mission; they are recorded here as measured, not as defects.
- **Goal-plugin `config`-hook absence / dead verifier model** — host-tooling defect, already diagnosed and patched in the brain repo (`scripts/goal-plugin-verifier-patch.py`, commit `39b232d`); needs a process restart, not a repo change. `evidence/2026-10-22-goal-plugin-config-hook-absence.md`.
- **Public-history leak repair** (Cycle 30) — check-marked `[x]`. `verbatim-goals.md` Cycle 30.

## Conclusion

Every finding the standing conditions publish is either already carried as an open goal in `.brain/verbatim-goals.md`, owner-gated (SEC-3, browser E2E, live session revocation), in flight in a parallel lane (Schema mutation slices), or a coverage measurement over which no gate is red. No candidate mission remains for lens C.

NO OTHER GOAL
EOF
echo written