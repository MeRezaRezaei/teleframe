# Subagent report `ses_f36d7c856ffen8tTOnqahQAZRr`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3d1e5e69ffekgIe38cV8yijB3`
- title: add-all tests + temp hygiene assertion (@general subagent)
- started: 2026-09-22T12:47:31Z
- messages: 14
- tokens in/out/reasoning: 83860/14653/0

---

Both green. Not wired into package.json (contract #3 — left to orchestrator) and siblings `profile-scan.test.ts` / `xhost-capture.test.ts` don't test scan/import temp behavior, so I left them untouched.

**Summary (~150 tokens):**

Created `test/profile-add-all.test.ts` (7 tests, 2-space node:test, `strict as assert`), exercising exported functions directly — no CLI spawn (no sibling tsx-spawns `src/cli.ts`; OS-wide scan can't target a fixture).

- **Temp hygiene (criterion 3):** before/after `readdirSync(tmpdir())` filtering `u2a-*`. Assertions: `scanProfilesForSites` success = zero residue; `withCopyCookiesForReading` zero residue when the read `fn` throws (finally-style); zero residue when the cookie **copy** stage throws (`Cookies` as directory → `ERR_FS_EISDIR` post-`mkdtemp`); `importSiteSnapshot` zero residue incl. cross-module `u2a-ingest-` sweep.
- **Add-all mechanics:** `importSiteSnapshot` + `listAccounts` + `loadAccountSnapshot` with a would-be `addAllVerdict` mirroring `cmdProfileAddAll`'s branch → slug/account listed, snapshot cookies present, verdict `imported`; deterministically-undecryptable v10 cookie → `decrypt-limited (portal v20)`; zero-match host → `skipped-no-auth`.

Pass lines:
- `npx tsc --noEmit` → exit 0
- `node --import tsx --test test/profile-add-all.test.ts` → tests 7, pass 7, fail 0
