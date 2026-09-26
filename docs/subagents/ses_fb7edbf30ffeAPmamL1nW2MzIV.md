# Subagent report `ses_fb7edbf30ffeAPmamL1nW2MzIV`

- agent: `general`
- model: `{"id":"zai/glm-5.3","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_fbb5c792effe20mIAA0Be0SP8b`
- title: T2: registry rewire (@general subagent)
- started: 2026-08-28T11:12:30Z
- messages: 37
- tokens in/out/reasoning: 47824/23831/0

---

**Status:** COMPLETE — not committed, as instructed.

**Gates:** phpunit 122/122 (121 pre-existing unmodified — tests diff is 10 insertions/0 deletions) · phpstan `[OK] No errors` · e2e 5/5 (copied `.env` from main root) · zero `preg_` left in the three files.

**Deviations:**
1. Degraded wrapper entries carry today's **full effective field list** (e.g. initConnection's 11 fields incl. `query:!X`), not empty fields — `TLCodecTest` L129–180 encodes/decodes both wrapper lines through the codecs, so empty fields would have changed wire bytes and broken unmodifiable tests. Verified equivalent via a side-by-side harness: **0/714 line mismatches** (ids + field-walk, old regex code vs new structs, all SCHEMA + 628 generated + test lines).
2. `register()` rethrows parser failures wrapped with the full line text ("must throw loudly with the line's name"); parser file itself untouched.

**Concerns:** none — crc-id rule, error message texts, and `fieldsOf` BC output (incl. `Vector t`→`Vector<t>`, conditional re-rendering) all verified byte-identical.

**Report:** `.superpowers/sdd/2026-08-28-zero-regex-hardening/task-2-report.md`
