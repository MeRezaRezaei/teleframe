# Subagent report `ses_f3711fd82ffeOSsQiFjLuFvANr`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3d1e5e69ffekgIe38cV8yijB3`
- title: Extract next goal from verbatim (@general subagent)
- started: 2026-09-22T11:43:56Z
- messages: 7
- tokens in/out/reasoning: 106715/5989/30

---

**NEXT GOAL**

- **title:** One-command bulk import of the current OS Chrome profiles' site sessions into the vault, verified usable + temp-clean ("add my current os chrome profiles sites ... a mother fucking command")

- **verbatim:** `docs/verbatim.md:1495` — "our tool simply can scan the linux of our user and find out any site that its info is exists among any profile of chrome that can be found in the os so its only a matter of check box for indexing and inserting whatever our user wants to store"; `:1510` "add my curernt os chrome porfiles sites to the tool and making sure they are all inserted corerctly and getting in used correctly"; `:1582` "it shoupsed to be a mother fucking command"; `:1960` "be careful about resources your temp files filled the storage clear them"

- **intent:** One command should turn the sites sitting in all of the user's Linux Chrome profiles into vault accounts — discovery → checkbox/bulk pick → import → verify each account is actually usable — so login is one step, not a manual per-host loop.

- **reality gap:** `profile scan` + `profile import <host>` exist (`src/runtime/profile-scan.ts`, `src/cli.ts:509/538`) but are two separate manual per-host steps: no bulk "add all" in one command, no interactive checkbox pick, no post-import read-back that proves each snapshot was "inserted correctly and used correctly". The scan path also leaks temp DB copies (`copyCookiesForReading` `mkdtempSync("u2a-scan-read-")` at profile-scan.ts:125 — never `rmSync`'d), the exact "temp files filled the storage" instance in the verbatim.

- **success criteria:**
  - A new single command (e.g. `ui2api profile add-all [--interactive|--known]`) scans all profiles, lets the user pick hosts (checkbox-style, including an all-KNOWN bulk path), imports each into the identity-keyed vault, and prints a per-account result table.
  - Verification pass: every imported snapshot is read back from the vault (snapshot exists, identity slug keyed, cookies/localStorage present, account resolves via `GET /accounts?site=` / `profile list`) — honest per-host "usable / decrypt-limited (portal v20)" verdicts, never a fabricated ok.
  - Temp hygiene: `u2a-scan-read-`/`u2a-ingest-`/`u2a-ls-` dirs cleaned up after each scan/import; test asserts a fixture-profile scan+import leaves zero residue in tmpdir.
  - Gates: `tsc --noEmit`, `build`, `npm run test:unit` green; committed + pushed.
