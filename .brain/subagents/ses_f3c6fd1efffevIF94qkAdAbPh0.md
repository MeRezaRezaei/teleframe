# Subagent report `ses_f3c6fd1efffevIF94qkAdAbPh0`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3cab5949ffekI0UNi8hsGVg15`
- title: tgweb dist integrity (@general subagent)
- started: 2026-09-21T10:43:21Z
- messages: 12
- tokens in/out/reasoning: 12024/8518/0

---

Evidence written to `/tmp/orch-waveA/dist.md`; status appended.

- **index.html**: present, 5890 B, `<title>Telegram</title>`, entry `<script src="./assets/index-DrltBYKl.js">`.
- **Referenced assets**: 30/30 js/css present + non-empty (787,892 B total; min 175 B `Loading-CzX-7jrR.css`, max 224,459 B `InputText-BTC5tOd2.js`); all 10 root payload/favicon files present too.
- **Timestamp**: index.html + two largest assets mtime **2026-09-18 16:54:53 +0200**; flag: `build-stats.json` `builtAt` field decodes to 2026-06-01 (v5.105.4) — disk mtimes authoritative.
- **Git**: single commit `9cb10b2 [Build]`; 66 ` D` (old-tracked bundles physically replaced by rebuild) + 66 `??` (new untracked output) + 3 ` M`. **None** of the deleted tracked files are referenced by index.html.
- **Broken references**: none.
- **VERDICT: PASS** — serves-ready.
