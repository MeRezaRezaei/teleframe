# Subagent report `ses_f5c7daeb4ffe8hdMJaNS24khY2`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f644f15b1ffej1LL5ug8M4YGeW`
- title: Find+install reverse-engineering skills (@general subagent)
- started: 2026-09-15T05:20:21Z
- messages: 41
- tokens in/out/reasoning: 184054/32281/0

---

## Discovery complete — 3 skills installed

**Result: installed 3 skills. None pre-existing under a different name (verified no collisions).**

### Installed skills

| # | Skill | Install path | One-liner | Source |
|---|-------|-------------|-----------|--------|
| 1 | `protocol-reverse-engineering` | `/home/me/.agents/skills/protocol-reverse-engineering/SKILL.md` | Protocol/wire-format RE: packet capture→identification→binary/TLV parsing→entropy/encryption analysis→custom protocol spec docs + Wireshark Lua dissectors + boofuzz fuzzing — the direct playbook for MTProto wire and TL-format dissection | GitHub `wshobson/agents` (11.1K installs) |
| 2 | `ghidra-headless` | `/home/me/.agents/skills/ghidra-headless/SKILL.md` | Headless Ghidra `analyzeHeadless` decompile + export functions/strings/symbols/call-graphs on binaries/firmware (scripts included) | GitHub `trailofbits/skills-curated` (Trail of Bits) |
| 3 | `performing-sqlite-database-forensics` | `/home/me/.agents/skills/performing-sqlite-database-forensics/SKILL.md` | SQLite on-disk RE: B-tree page structure, `sqlite_master` DDL/schema extraction, freelist+WAL recovery, encoded-timestamp decoding (ships `agent.py`/`process.py`) — directly serves schema-from-database reverse engineering | GitHub `mukul975/anthropic-cybersecurity-skills` (Anthropic cybersec collection) |

### Verification (verbatim `ls`)

```
-rw-r--r-- 1 me me  6954 Sep 15 07:33 /home/me/.agents/skills/ghidra-headless/SKILL.md
-rw-r--r-- 1 me me 14344 Sep 15 07:33 /home/me/.agents/skills/performing-sqlite-database-forensics/SKILL.md
-rw-r--r-- 1 me me 12626 Sep 15 07:33 /home/me/.agents/skills/protocol-reverse-engineering/SKILL.md
```
Plus bundled assets confirmed: `ghidra-headless/scripts/{ghidra-analyze.sh,find-ghidra.sh,ghidra_scripts/}` and sqlite `scripts/agent.py,process.py` (both pass `py_compile`). A trailing `npx skills list` grep shows no registry entry — expected, since install was a direct copy into the existing skill dir layout rather than via a package manager.

### Search + selection justification
- **skills.sh (npx skills)** was the productive surface: 4 query batches (reverse-engineering, mtproto/telegram/TL, ghidra/frida/binary, sqlite/db). Top scored: wshobson `protocol-reverse-engineering` (11.1K installs, TrustHub+Snyk pass, Socket-warn = benign doc URLs only), Trail-of-Bits `ghidra-headless` (all Pass), Anthropic-collection sqlite skill (all Pass). Rejected: `zhaoxuya520/reverse-skill` (TrustHub audit **FAIL**), `cyberkaida/deep-analysis` (ReVa GDB-plugin-specific, not standalone), `sickn33` (fork of wshobson's same content), `nottelabs/reverse-api-engineer` (a Python lib, not a SKILL.md skill), `masriyan` (121 installs, shallow).
- **oo catalog**: zero genuine RE skills — all hits were tool connectors (`oo-reversecontact`) or image-prompt "reverse" gimmicks. Dead end.
- **omni-github-skills MCP**: server is in **error state** (`MCP initialize failed … legacy SSE server`, 32K retries) and requires auth; the surface was unreachable from here — that's why installs were done via the skills.sh/GitHub route per the fallback path.

No teleframe repo files or git state were touched; all work happened in `/home/me/.agents/skills/` and `/tmp/opencode/`.
