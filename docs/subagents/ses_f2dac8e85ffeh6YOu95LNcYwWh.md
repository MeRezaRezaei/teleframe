# Subagent report `ses_f2dac8e85ffeh6YOu95LNcYwWh`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3d1e5e69ffekgIe38cV8yijB3`
- title: Extract next goal from verbatim (@general subagent)
- started: 2026-09-24T07:31:19Z
- messages: 18
- tokens in/out/reasoning: 268206/29730/919

---

NEXT GOAL: Cold-start-AI docs truth pass across BOTH repos — sync the three legacy architecture docs (VISION.md, ENGINE.md, STEALTH.md) to the shipped reality (ChatDriver + capability runners, vault/multi-account, install loop, attach seam) and scrub the last remaining phantom command (`ui2api profile capture … --login`, silently swallowed by cli.ts) from every landing surface, so "the rest of ai working on this will know it too."

Verbatim slice (docs/verbatim.md:534): "storing my vision docs updated to make sure rest of ai working on this will know it too" — reinforced at :1604 "updated the repo and docs and skils for ai to let them know what is this and how it works". The user names the **vision docs themselves**; VISION.md is the one file with exactly that name and it is the most stale artifact in the repo.

Why not covered by GOALs 1-25:
- GOALs 10-12 synced the fresh-AI surfaces AGENTS.md / README / ONBOARDING / per-site CAPABILITIES.md / verbatim-coverage ledger — but VISION.md was only GREPPED in GOAL 10's reality-check then dropped from every success criterion. Measured: VISION.md mtime 2026-09-02 (pre-rebuild), still opens "Status: live … Read it before touching analyze, generate, serve, or the hub" and teaches a wigolo-daemon architecture with `analyse --login` as "The single requirement" — with ZERO mention of prompt/promptd, capability runners, vault/multi-account, add-all, install, registry, npm, or the attach seam (grep hits for install/vault/registry/etc = 1). ENGINE.md (2026-09-21) over-weights a legacy `WIGOLO_*` env tier; STEALTH.md (2026-09-15) predates folds #17f/GOALs 8-9. A fresh AI following the project's own "read this first" doc is misdirected to the wrong architecture.
- GOAL 25's grep-proof was scoped to registry README.md + CONTRIBUTING.md only (proves no `hub pull`/`ui2api registry`/`…30`). It never covered UNLOCK.md, capabilities/README.md, or per-site CAPABILITIES.md where the phantom flag lives: `ui2api profile capture … --login` is parsed into `flags.login` (cli.ts:72) but `cmdProfileCapture` (cli.ts:442) never reads it — only `cmdAnalyse` (M7, cli.ts:138) does. Occurrences across BOTH repos: UNLOCK.md:49/89, capabilities/README.md:124, registry adapta:51, araprat:75/93/103, gmail:87, youtube:138. Thread (b) run-the-docs coherence — checked, this is the remaining phantom.

Success criteria (in the verbatim's terms):
1. "storing my vision docs updated" — VISION.md rewritten from the wigolo/`analyse --login`-single-requirement contract to the shipped model (two execution models, launchBrowser() single seam, snapshot-injected vault sessions, /prompt + /capability + /v1 surfaces, install loop, UNLOCK.md attach seam, honest per-site matrix); ENGINE.md + STEALTH.md re-synced where fold-17-25 reality supersedes them; grep proof no superseded instruction remains (no "single requirement: analyse --login" framing, no wigolo-daemon-only engine story).
2. "rest of ai working on this will know it too" + run-the-docs coherence — every backticked `ui2api …` command in BOTH repos' landing surfaces is REAL against cli.ts: the phantom `profile capture … --login` is either wired into cmdProfileCapture (honest flag) or scrubbed from all 4+ doc sites (UNLOCK.md:49/89, capabilities/README.md:124, registry adapta/araprat/gmail/youtube CAPABILITIES.md); a repo-wide grep over both clones reports zero phantoms; registry-side fixes committed + pushed to the registry repo too (both-repo push per :1688).
3. "a fresh AI knows it" — a cold-start AI opening AGENTS.md → ONBOARDING → UNLOCK → VISION.md → the registry landing reaches the correct current architecture and correct commands with zero contradiction; gates green (npx tsc --noEmit 0, npm run build 0, npm run test:unit 598+1 skip=599), one green GitHub Actions run on origin/main (GOALs 20-25 pattern, not box-local), committed + pushed to both repos; docs-only plus at most the minimal cli wiring for `--login`, zero overclaim, nothing declared changed without the grep + CI proof.

OmniRoute (:1952) still user-paused (zero omni mentions after it — no pause-lift signal), GOAL 22 stays parked, and GOALs 1-25 are not re-extracted.
