i noticed the brain skills is not installed and porballbly other skills i need you to install them use my gh command and find brain-skill and install it for this user of linux

I'll start by checking what skill roots exist and whether brain is actually installed, then look up the repo.

Note: the loaded skill list points at `/home/me/.agents/skills/` but I'm running as `codeh`. Let me check whether that path exists.

Key finding: brain skills **are** installed, but under `/home/me` — not this user's (`codeh`) home. Let me inspect both.

Now I understand the layout. Let me read the repo's own install instructions and check freshness.

Diagnosis is clear. Let me verify the clone's freshness and run the repo's own skills check before installing.

Clone is current (0 behind origin) and all 14 skills enumerate clean. Now installing into this user's home.

Now wiring the new root into this user's opencode config (keeping the existing `/home/me` path so the third-party skills stay reachable).

Now the verification gate — every link must resolve to a real `SKILL.md` (using `test -f`, never `find -type d`), plus JSON validity.

Installed and verified. One correction to the premise first:

**The brain skills were never uninstalled.** They live under `/home/me`, and your `codeh` opencode config already pointed `skills.paths` at `/home/me/.agents/skills` — which is why they're in my skill list right now. What was missing was a **codeh-owned install**.

**Repo found via `gh`:** `MeRezaRezaei/brain-skill` — and it was *already cloned* at `/home/codeh/Documents/projects/brain` (yours, `codeh`, 0 commits behind `origin/main`, 3 ahead). No clone needed.

**What I did**
1. `mkdir -p /home/codeh/.agents/skills`, then symlinked all 14 skill dirs from your own clone (`brain`, `brain-doctrine`, `brain-orient`, `brain-verbatim`, `brain-ladder`, `brain-agents`, `brain-recovery`, `brain-verify`, `brain-gates`, `brain-friction`, `brain-private-state`, `brain-report`, `brain-debug`, `brain-audit`).
2. Added `/home/codeh/.agents/skills` to `skills.paths` in `/home/codeh/.config/opencode/opencode.json:110`, keeping `/home/me/.agents/skills` so the third-party skills stay reachable.

**Evidence**
- `test -f` on all 14 links → `pass=14 fail=0` (used `test -f`, not `find -type d`, which silently misses symlinks).
- `python3 scripts/brain-query.py verify` → `== PASS — 0 failure(s)`, exit 0.
- `opencode.json` parses; `skills.paths = ['/home/codeh/.agents/skills', '/home/me/.agents/skills']`.

**Two things worth knowing**
- The new path takes effect on your **next opencode start**; nothing is lost meanwhile since `/home/me` still serves them.
- The **15 third-party skills** (parallel-agents, no-polling-agents, systematic-debugging, …) that brain's routing table depends on are *not* vendored — they exist only in `/home/me`. Your config reads them from there, so they're available now, but they'd vanish if that home disappears. Say the word and I'll copy them into `/home/codeh/.agents/skills` to make this user fully self-contained.

one sentance

Installed: the 14 brain skills are now symlinked into `/home/codeh/.agents/skills` from your existing clone at `/home/codeh/Documents/projects/brain`, that path is wired into your `opencode.json` skills search path, and all 14 verify as resolvable with `brain-query.py verify` passing clean.
