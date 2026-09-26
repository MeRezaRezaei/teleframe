# Subagent report `ses_f2df0e393ffe4Lqb8PntpQLrR2`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f2df16418ffeCWcYR81zlmf52Q`
- title: Audit docs coherence + release checks (@explore subagent)
- started: 2026-09-24T06:16:40Z
- messages: 11
- tokens in/out/reasoning: 33819/8528/0

---

Audit complete. All claims verified against files below.

## Q1 — AGENTS.md ↔ CONTRIBUTING/PR template
**Gap.** AGENTS.md does NOT mention CONTRIBUTING.md, the PR template, or any release docs (rg over AGENTS.md: 0 matches). "When adding a site" (AGENTS.md, "Conventions & red lines") stops at "update `capabilities/README.md` inventory + this file + README site list" — no CONTRIBUTING cross-ref. But `CONTRIBUTING.md` exists (299 lines) and links back: `CONTRIBUTING.md:8-9` "The complete, authoritative 'how to add a site' checklist lives in [`AGENTS.md`](AGENTS.md)". It does NOT reference docs/VISION.md/ENGINE.md. `.github/PULL_REQUEST_TEMPLATE.md` exists (62 lines), opens "Start from AGENTS.md → CONTRIBUTING.md". Only `README.md:422,427-428,436` and the template link CONTRIBUTING.

## Q2 — cross-link graph (new contributor path)
Directed: AGENTS → VISION/ENGINE/STEALTH/AUDIT/TROUBLESHOOTING/ONBOARDING (AGENTS.md:18-20) but NOT CONTRIBUTING. CONTRIBUTING → AGENTS, README, template (`CONTRIBUTING.md:239`), TROUBLESHOOTING, UNLOCK. README → CONTRIBUTING, VISION, ENGINE, UNLOCK, TROUBLESHOOTING, ONBOARDING. ONBOARDING → AUDIT, capabilities/README, UNLOCK (`ONBOARDING.md:8,243`). ENGINE → AUDIT, VISION. UNLOCK → ONBOARDING. VISION/STEALTH/AUDIT/TROUBLESHOOTING: zero outbound links (dead-ends). **No doc says "CONTRIBUTING first, then AGENTS"** — template says AGENTS→CONTRIBUTING, README says CONTRIBUTING-first without AGENTS. ONBOARDING (the doc a newcomer is pointed to) never mentions CONTRIBUTING or AGENTS.

## Q3 — release checklist
**None exists.** No docs/RELEASE.md, no release workflow (`.github/workflows/ci.yml` = build+test only, no publish), no release script in scripts/. CHANGELOG.md exists with Keep-a-Changelog/SemVer header (`CHANGELOG.md:3-5`); tags v0.1.0/v0.1.1/v0.2.0. Automation = `prepublishOnly: npm run build` (`package.json:46`) + CI tests; version bump, changelog, tag, and `npm publish` all manual (historical E403/2FA note in `docs/verbatim-goals.md:51-52,151`).

## Q4 — npm-page completeness
Quickstart exists (`README.md:82-118`: `npm install -g ui2api` + `npx playwright install chromium`) but the "MVP" section (`README.md:129,132,137`) uses `npx tsx src/cli.ts` — source-clone only, broken for external npm users. **Missing:** Node requirement (engines `>=22.13.0` only in `package.json:20`/ONBOARDING, never in README), any prerequisites section, and SECURITY.md — README links LICENSE (`README.md:5,440`) but never links SECURITY.md or a reporting path (`SECURITY.md:37-39`). Stealth/honesty: README covers authorization/responsibility (`README.md:23-25,253-254,409-413`) but never says "no fabricated traffic" or "stealth"; the red lines live only in CONTRIBUTING/template, off the npm page.

**Bottom line:** contributor-path docs are coherent at README↔CONTRIBUTING↔AGENTS, but AGENTS→CONTRIBUTING is a one-way gap, docs/ never link CONTRIBUTING, and release + npm-page essentials (Node floor, SECURITY link, works-out-of-box MVP) are absent.
