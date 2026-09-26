# Subagent report `ses_f2e0f3e70ffejPvBLvfzHvnc2V`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f2e106848ffehs8U2hy1QinbR8`
- title: Verify GOAL 20/21 leftovers (@explore subagent)
- started: 2026-09-24T05:43:31Z
- messages: 6
- tokens in/out/reasoning: 20455/5273/0

---

Findings (all paths under /home/me/Documents/projects/ui2api):

1. ONBOARDING node row: ONBOARDING.md:23 reads `| Node >=22.13.0 |` (GOAL 21 fixed the old "Node 20+"). ONBOARDING §8 (heading at :227) contains the UNLOCK pointer at :240-245 — blockquote: "copy-paste attach playbook is **`docs/UNLOCK.md`**".

2. README stale strings: ZERO hits for "not published to npm", "install from source", "340+", "30 hermetic", "Node 20", ">=18.19", ">=20.0". Only UNLOCK-string hits: README.md:198 (verified-matrix prose) and :417 (Docs & links) — so README references docs/UNLOCK.md (:417 is the link row).

3. package-lock.json top: `"version": "0.2.0"` (line 3); root package block version 0.2.0, `"engines": {"node": ">=22.13.0"}` (lines 35-37). Aligned with package.json, no stale 0.1.0/18.19.

4. Per-site CAPABILITIES.md: grep for "UNLOCK" (and case-insensitive "unlock") in capabilities/{gmail,youtube,google-ai-search,gemini}/CAPABILITIES.md — NONE found (exit 1). No one-directional pointer to docs/UNLOCK.md in any of the four; GOAL 21 ruling (verbatim-goals.md:309#3) recorded "back-edits NOT made — UNLOCK.md links INTO per-site files", so the back-link direction is genuinely absent.

5. README gmail: README.md:191-195 lists gmail in the capability-only (not chat) prose section — status "all **DOM-unverified** because mail.google.com is 100% auth-walled statically (GOAL 19 measured 2026-09-23); drive it via the user's own real Chrome attached". No table row exists (README has no pipe tables); site list updated per GOAL 19, honest not-verified.

6. contribut grep (docs/ + README + AGENTS.md, plus CONTRIBUTING): README.md:104 "From a source clone (contributors / development)"; docs/verbatim-coverage.md:18 "people can contribute site maps" (historical); docs/verbatim/ledger.md:294 "documented in README + CONTRIBUTING" (historical). AGENTS.md: no "contribut" hit, but its "When adding a site:" bullet (red-line workflow) is the real how-to — not linked from CONTRIBUTING.md. CONTRIBUTING.md exists (51 lines, root) but covers setup/verify/layout/conventions only — no add-a-site steps, no UNLOCK/verification-matrix mention; grep missed it purely because it never contains lowercase "contribut" or "CONTRIBUTING".

Drift verdict: GOAL 20/21 flags closed — ONBOARDING row, README banner/counts, package-lock engines all current; only genuine left-open: (a) per-site CAPABILITIES.md files lack any UNLOCK.md back-pointer despite UNLOCK.md linking into them (documented, intentional), and (b) no contributing pathway describes the package/recipe add-a-site flow (AGENTS.md's workflow is the only, undiscoverable-from-CONTRIBUTING, guide). Remaining open GOAL 22 is the attach-seam proof, not docs.
