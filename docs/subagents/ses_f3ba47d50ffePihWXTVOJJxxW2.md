# Subagent report `ses_f3ba47d50ffePihWXTVOJJxxW2`

- agent: `general`
- model: `{"id":"opencode/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3c95c0ddffe1crgBtwHsSmH1e`
- title: Audit GitHub production risk surface (@general subagent)
- started: 2026-09-21T14:25:26Z
- messages: 12
- tokens in/out/reasoning: 72182/11652/0

---

Report written to `docs/safety-audit.md` (verified), with `COMPLETE: safety-audit - Mon Sep 21 2026` appended.

**Hazards: 3 HIGH / 3 MEDIUM / 3 LOW**

Top 3:
1. **HIGH** — `origin` = LeonardoDaFrenze/Marzban with a classic PAT embedded in the URL; `master` tracks it, so every push authenticates with that static credential.
2. **HIGH** — `git push origin <v* tag>` fires `build.yml:3-6` which publishes `gozargah/marzban:latest` to Docker Hub/GHCR (`build.yml:51-61`); same for `dev` (`build-dev.yml`).
3. **HIGH** — `install_service.sh:17` runs this code from `/opt/Marzban`, whose origin is this repo's local path; commit `87e2b18` proves the merge loop, and `.brain` docs include `systemctl restart marzban.service` — live deploy is one push + reload away.

Key context: no git hooks installed; `gh` logged in as MeRezaRezaei with `delete_repo` scope; live apps (pubg-sell.ir, loopboard.ir) are MeRezaRezaei-owned. No secrets printed.
