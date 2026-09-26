# Subagent report `ses_f2e0f5083ffezXYNE8U7vkvEMd`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f2e106848ffehs8U2hy1QinbR8`
- title: Scan OSS-facing repo surface (@explore subagent)
- started: 2026-09-24T05:43:26Z
- messages: 8
- tokens in/out/reasoning: 66748/2767/0

---

OPEN SOURCE SURFACE INVENTORY — /home/me/Documents/projects/ui2api

ROOT FILES
- LICENSE exists: MIT, "Copyright (c) 2026 UI2API contributors" (LICENSE:1-3)
- SECURITY.md exists: trust-model security policy (SECURITY.md:1-8)
- CHANGELOG.md exists: Keep-a-Changelog/SemVer, "Unreleased" + 0.2.0 entries (CHANGELOG.md:1-7)
- CONTRIBUTING.md exists: setup, verify gates, conventions, no CoC text (CONTRIBUTING.md:1-51)
- MISSING: CODE_OF_CONDUCT.md, FUNDING.yml (checked .github/ too), .npmignore not present, .gitattributes not present

.GITHUB TREE
- Only 3 files: ISSUE_TEMPLATE/bug_report.md, ISSUE_TEMPLATE/feature_request.md, workflows/ci.yml (find)
- ci.yml: single job "build"; ubuntu-latest; node 24 via setup-node@v4 with npm cache; steps: checkout@v4, setup-node@v4, npm ci, npx playwright install --with-deps chromium, npm run build, npm test, npm run test:unit; triggers push/PR on main; concurrency group ci-${{ github.ref }} cancel-in-progress; timeout-minutes 30 (ci.yml:1-27)
- No PR template, no CODEOWNERS, no npm-publish/docs/stale/dependabot workflows

README.md (449 lines)
- Has 2 badges: CI action badge + MIT shields.io license badge (README.md:3-4)
- No npm-version badge; no badges section
- npm install section: "Published on npm — ui2api@0.2.0 live", npm install -g ui2api (README.md:83-89)
- Contributing: only "Docs & links"; no dedicated Contributing section (contributing lives in CONTRIBUTING.md) (README.md:414-420)
- Verified-sites matrix: names duckduckgo full-surface, deepseek, kimi, gemini, tencent-aistudio, gmail (DOM-unverified), youtube posting login-bound, google-ai-search attach/plan gated via docs/UNLOCK.md (README.md:176-206)
- Docs & links section exists: docs/, UNLOCK.md, TROUBLESHOOTING.md, MIT (README.md:414-420)

package.json
- version 0.2.0; description present; homepage+repository github.com/MeRezaRezaei/ui2api; keywords mcp/acp/ai-agents/browser/playwright; license MIT (package.json:2-48)
- bin: ui2api -> dist/cli.js; files: dist,src,capabilities,scripts,README,LICENSE,SECURITY.md,CHANGELOG.md; engines node >=22.13.0 (package.json:6-21)
- scripts: build,start,analyse,generate,serve,remap,prompt,promptd,proof,test (tsx test/integration.ts), test:unit (37 files list), prepublishOnly: npm run build (package.json:34-47)
- NO lint script; NO pretty script

LINT/FORMAT
- prepublishOnly present (package.json:46)
- No .eslintrc*, no prettierrc*, no biome.json, no eslint.config.*, no prettier.config.* at root (ls all absent)
