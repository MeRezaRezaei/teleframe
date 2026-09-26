# Subagent report `ses_f2d0cdbf1ffe3wbhNkq19VPHuG`

- agent: `explore`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f2d10a852ffeAQ3xNJgSalvJSh`
- title: Unexpected-dir ruling spot-check (@explore subagent)
- started: 2026-09-24T10:25:44Z
- messages: 4
- tokens in/out/reasoning: 22812/2822/0

---

**Grep:** `git grep -n -i -E "botstrap|cgirun|telapibot|phpqrcode|typa_root|revolution-addons" origin/main -- routes app resources/views config database composer.json`

**Scoped matches (3):**
- `app/Services/Bot/BotInviteService.php:10` — comment only (legacy pointer, not capability)
- `resources/views/inc/head.blade.php:1` — `<script src="/botstrap/jquery.js?id=120">`
- `resources/views/inc/head.blade.php:166` — `<link href="/css/editorbotstrap.css">` (css/, not botstrap dir)

Full-tree matches for phpqrcode/cgirun/typa_root/revolution-addons/telapibot = only `.gitignore`/`.dockerignore`/nginx+htaccess **deny rules** and docs — defensive quarantine, zero capabilities.

**Key finding:** `public/botstrap/jquery.js` **is tracked in origin/main** and referenced by the main head view — a real product dependency, not dead.

**Verdict: ruling FAILS — 1 genuine product reference** (`head.blade.php:1` → `/botstrap/jquery.js`, tracked). Remaining 7 dirs confirm as dead/quarantined.
