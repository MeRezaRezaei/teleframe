# Subagent report `ses_f30ba6752ffe04nSE3RXk3po8f`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f36e27097ffedHDUI2jGZocX9t`
- title: Fix validator symlink regression (@general subagent)
- started: 2026-09-23T17:17:19Z
- messages: 13
- tokens in/out/reasoning: 111770/3853/658

---

Root cause: check #1's `find . -type l` walks the whole repo, including untracked `.opencode/` whose npm `.bin` symlinks tripped it before the count printed.

Fix: pruned `./.opencode` out of both `find` walks with `-path './.opencode' -prune -o -type l -print` (script:13-19); `.opencode/` is untracked tooling, not the skills tree. A read-only child inventory proved all 7 symlinks are confined there, so no speculative exclusions.

Verify:
- `bash scripts/validate-skills.sh` → `OK: 17 skills valid` / `exit=0`
- Broken-copy regression: planted `tmp-broken-dir/vendored-skill/broken-link` → `FAIL: symlinks present in tree: ./tmp-broken-dir/vendored-skill/broken-link` / `Validation FAILED` / `exit=1`; temp removed
- `bash -n` clean

Evidence: `docs/evidence/2026-09-23-mission12-validator.md`
