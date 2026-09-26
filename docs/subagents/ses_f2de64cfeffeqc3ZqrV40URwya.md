# Subagent report `ses_f2de64cfeffeqc3ZqrV40URwya`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f2de72c5bffex2zsxRqTfVYmN7`
- title: Inventory registry layout (@explore subagent)
- started: 2026-09-24T06:28:14Z
- messages: 6
- tokens in/out/reasoning: 62971/1853/0

---

## Inventory: `/tmp/ui2api-registry` (public ui2api registry)

**1. Branch + HEAD**
- Default branch: `master` (local and `origin/HEAD -> origin/master`)
- HEAD: `57649a977d3342380b04eb776efe66c794e55b9e`

**2. Master root (via `git ls-tree`, not working tree)**
```
.github  CONTRIBUTING.md  NORMALIZED.md  README.md  index.json  packages  scripts
```
`packages/` holds per-site dirs (28 sites); `scripts/` has `migrate-local.mts` + `validate-registry.mjs`; `.github/workflows/validate.yml`.

**3. `index.json` (verbatim, at root)** — a flat per-site registry map: `{siteId: {name, url, site, version, trust, publishedAt}}`. Key entries: `deepseek` v0.3.0 trust=reviewed, `gemini` v1.0.0 reviewed, `kimi` v0.2.0 reviewed, `tencent-aistudio` v0.2.0 reviewed, `duckduckgo` v0.3.0 2026-09-22, `youtube` v0.3.0. 26 sites `trust:"unreviewed"`, `tinycms` has `"url": null` (DEAD END). Format example:
```json
"deepseek": { "name": "DeepSeek Chat (chat.deepseek.com)", "url": "https://chat.deepseek.com", "site": "chat.deepseek.com", "version": "0.3.0", "trust": "reviewed", "publishedAt": "2026-09-19" }
```

**4. Sample package: `packages/duckduckgo/`** (11 files)
```
CAPABILITIES.md  manifest.json  metadata.json  profile.json  session.lock.json
recipes/{duckduckgo_chat,duckduckgo_chat_history,duckduckgo_file_upload,
        duckduckgo_model_picker,duckduckgo_reasoning,duckduckgo_web_search}.json
```
- `metadata.json`: `siteId:"duckduckgo", site:"duck.ai", url:"https://duck.ai/chat", version:"0.3.0", status:"active"`, `verified.since:"2026-09-23"` with proof text (all-six live-verified, anonymous session), `trust:"unreviewed"`, `publishedAt:"2026-09-22"`.
- `manifest.json`: `id:"duckduckgo", name, url, siteVersion`, `capabilities[]` each with `id/name/description/method/implementation/recipe` — six caps: `duckduckgo_chat` (SSE `POST /duckchat/v1/chat`, VQD token flow), `web_search`, `model_picker`, `file_upload`, `reasoning`, `chat_history`. Each carries live-verified notes inline.

**5. `action-map.json` occurrences**: **0** (none anywhere in tree; packages use `recipes/*.json` per capability).

**6. Branches**: only `master` (local + remote). **No** `gh-pages` or any other branch exists.

**Recent commits (`git log --oneline -5`)**
```
57649a9 GOAL 16: sync GOAL 13+15 verified records — duckduckgo 0.3.0 all-six, kimi_long_context, tencent list+open + 8 measured blockers
02cc80a sync fold-#8 verified contract + add youtube/araprat packages
c8483a1 verify deepseek/kimi/tencent-aistudio live (2026-09-19): reviewed trust, verified DOM maps, capability bumps
3ab8043 validator: exempt site+url for dead-end packages (no live host)
950d344 import 30 site capability packages (v2 layout) + v2 validator, index, docs
```

No files written, no state modified.
