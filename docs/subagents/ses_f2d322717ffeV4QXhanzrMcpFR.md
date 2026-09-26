# Subagent report `ses_f2d322717ffeV4QXhanzrMcpFR`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f2d34ca39ffeuUXhsivElsrTXs`
- title: Diff public assets legacy vs main (@general subagent)
- started: 2026-09-24T09:45:00Z
- messages: 14
- tokens in/out/reasoning: 196189/7348/74

---

## Public asset surface diff: legacy vs origin/main

Missing files = **2630** (legacy 2833 vs main 224). Grouped verdict:

| Bundle (files) | Verdict | Evidence |
|---|---|---|
| `fonts/` eot/ttf/woff/woff2 (164) | **LIVE** | main `css/fonts.css` loads `../fonts/eot|woff2|woff|ttf/*` every page; only fontcomposer.css tracked — font files missing from repo |
| `webfonts/` FA5+duotone (29) | **LIVE** | main `allfonticon/allfontawv6/duotone.min.css` reference `webfonts/fa-*.woff2`; dir not in tree |
| `revolution/` + `revolution-addons/` (1787) | **LIVE** | 6 main slider blades call `.revolution({jsFileLocation:"/revolution/js/",…})`; `warning.js`→`../../revolution/fonts/…`; untracked in repo |
| `19MW3D7n…/` old PHP shop (138) | dead | main `.htaccess:12` explicitly 403-blocks php under it ("legacy public_html entry points") |
| `telapibot`+`telapibot2` (62) | dead | telegram shop bot; `.htaccess` blocks; unreferenced in blades/resources |
| `phpqrcode/` (386) | dead | blocked by `.htaccess`; no main refs |
| `css/headernew.css`, `footernew.css` | renamed | header/footer JS (headernew.js/jsnewsite.js) tracked; CSS not loaded by head.blade → folded into pubgsell*new.css |
| `createsitemap.xml` (6.9M), `favicon.ico`(0B) | dead | sitemap dump/empty stub; no refs |
| `madelinesessions/`, `python/`, `cgirun/`, `shoptest/`, `web-3dmodel-threejs/`, `slick/fonts` | dead | MadelineProto creds, bruteforce.py, test shop, demo — none referenced |
| video uploader JS | already-missioned | `videoupload2026.js`/`photoupload2026.js`/`video.min.js` tracked in main (G71) |
| `tour/` | even | present in both trees; not in missing set |

**Verdict: y** — `fonts/`, `webfonts/`, `revolution/` are LIVE, runtime-referenced by main, yet absent from the tracked tree (deploy would 404 Persian fonts, FA icons, slider).
