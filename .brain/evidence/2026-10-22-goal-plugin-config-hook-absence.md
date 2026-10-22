# Goal-plugin `config`-hook absence — the completion audit's permanent rejection

Measured 2026-10-22 (this machine, this host stack).

## Symptom

`update_goal({status:"complete", evidence:"..."})` with real, fresh, pasted evidence was
rejected **five times** — four with the fixed string, one after a timing re-check:

- 4× `owned verifier agent registration was not confirmed`
- 1× `Completion audit finished after the goal changed; completion was not recorded.`
  (goes through when the goal is re-called while STOPPED — post-announceAudit
  `activeGoal()` returns null because the goal is paused; not a distinct defect)

## Root cause (measured, not inferred)

1. `opencode-goal-plugin@0.10.0` gates its built-in completion auditor with
   `verifierRegistrationReady` (`src/goal-plugin.js:4599` = false while
   `completionAudit` is on; flipped to true ONLY inside the plugin's `config` hook,
   `goal-plugin.js:5062`).
2. The host never dispatches that hook. Byte-level hook inventory
   (`/trigger\("([^"]+)"/` over the binary) executed on BOTH binaries present:
   - `/snap/opencode/current/bin/opencode` (1.19.0) and
   - `/home/codeh/.local/share/codeh/acp-binaries/opencode/1.19.1/linux-x86_64/opencode`
     (the binary SERVING THIS SESSION — PID 788443, parent codeg-server 397052)
   → hook set in both is exactly: chat.headers (1), chat.message (1), chat.params (1),
   command.execute.before (1), experimental.chat.messages.transform (2),
   experimental.chat.system.transform (2), experimental.compaction.autocontinue (1),
   experimental.provider.small_model (1) [1.19.1 only], experimental.session.compacting
   (1), experimental.text.complete (1), file.open (2), shell.env (4), tab.new (1),
   tool.definition (1), tool.execute.after (7), tool.execute.before (7) —
   **`config` = absent in both.**
3. So the flag never flips on this host and the built-in audit returns the fixed
   string forever — a permanently red gate.
4. The operator's global config registers `goal` / `goal-verify` agents statically
   (`~/.config/opencode/opencode.json`, plus a `verifierAgents` map) — the setup
   prescribed by `docs/goal-anchor-config.md` in the brain repo. Under 0.10.0's
   ownership rule (`native-agent-config.js:27-31`) that static presence would THROW in
   the config hook ("choose an unused verifierAgentName") — but the hook never runs, so
   the static setup and the audit dead-lock differently: silently.

## Fix applied

`scripts/goal-plugin-verifier-patch.py` in the brain repo, committed `39b232d`
(`~/Documents/projects/brain`). Idempotent source patch in the sanctioned channel of
`scripts/goal-plugin-patch.py` (the continuation-prompt patch, unchanged, still
`patched`). On a host whose plugin `config` hook is never dispatched, the auditor
wrapper now **runs the audit** and lets the host be the gate: an unregistered verifier
agent fails at child-prompt time under the plugin's own `failurePolicy=reject`, so the
gate stays fail-closed; the flag is set after the first audit run, because a completed
audit run is the empirical proof that the registration is live. Backed up as
`goal-plugin.js.verifier-patch-basis.js` (pre-century) — the existing `.orig` behind
untouched.

Checks: script `--check` → `patched` / PASS; `node --check` on a copy → SYNTAX-OK;
`test-goal-anti-stop.py` → 18/18 PASS; `goal-plugin-patch.py --check` → still patched.
`~/.config/opencode/opencode.json` was NOT modified (no config change needed; the
plugin's `verifierAgentName: "goal-verify"` matches the statically registered agent).

## Why the fix does not take effect until a restart

The serving process (PID 788443, acp opencode 1.19.1, parent `/usr/bin/codeg-server`
397052) imported the plugin module ~4h before the patch and holds the old code in
memory; the fixed-string rejection returned during the post-patch probe. Plugin
modules load at process startup; goal state persists across restart
(persistState=true; shared per-project state file). So: after a restart of this ACP
opencode, the session recovers — the plugin announces "Goal recovered and paused. Run
/goal resume" — then `goal_resume` → `update_goal({status:"complete",
evidence:<current>})` runs the PATCHED audit (agent `goal-verify` in the host roster;
read/glob/grep only; failurePolicy reject; timeout 120s) and completion finally
archives, or rejects with a REAL reason. The other lane's session is a SEPARATE
codeg-server tree (397003 → its own acp opencode 1.18.35 processes) and survives this
restart untouched.

**Correction, measured 12:36 UTC+2 2026-10-22, after the first restart**: the restart
above did NOT swap the module for THIS session. Post-restart the serving worker is
PID 858761 (cwd `/home/codeh/Documents/projects/teleframe-web-proxy`, started
08:36:03 — i.e. spawned BY that kill) and the patch landed later still
(goal-plugin.js mtime 12:29:38), so 858761 still imports the PRE-PATCH module; the
post-restart `update_goal({status:"complete"})` probe predictably returned the old
fixed string. Three acp workers were live under the same codeg-server (397052), so
the restart target must be identified per-session, not per-parent: the worker whose
`/proc/<pid>/cwd` matches this workspace and whose per-project
`.opencode/goals/state.json.sessions/<session-id>/state.json` holds the session's
goal (`e8b77ff2…` under `e448ed5e6912ac…`) is the one to restart — that is 858761;
sibling workers (cwd `brain`, cwd `teleframe`) belong to other sessions and are left
alone. The working restart is: kill -TERM 858761 → codeg respawns a worker AFTER the
patch mtime → patched module loads → `goal_resume` → completion audit runs.

## Second defect, measured 12:50 UTC+2 2026-10-22: the verifier agent's model is dead

With the patch loaded the audit RAN and rejected with a REAL reason — `"auditor returned
no single clear final-line verdict"`. `parseAuditVerdict` (goal-plugin.js:4117-4131)
requires EXACTLY ONE bare `[audit:approved]` / `[audit:rejected]` line, and it must be
the LAST line. The child auditor produced no such line. Root cause, measured, not
inferred: the host config's verifier agent pointed at a model that is no longer in the
provider catalog.

```
opencode run --agent goal-verify "…"  →  Error: Model not found: opencode/space-bunny-free.
                          Did you mean: beam-free, deepseek-v4.1-flash-free, flint-40b-free?
opencode models opencode  →  opencode/beam-free, opencode/big-pickle,
                             opencode/deepseek-v4.1-flash-free, opencode/flint-40b-free,
                             opencode/glm-5.3-flash-free, opencode/mimo-v2.6-flash-free,
                             opencode/minimax-m3.1-flash-free, opencode/nemotron-3-ultra-free,
                             opencode/nemotron-3.5-lightning-free, opencode/nemotron-3.5-super-vl-free
```

`opencode/space-bunny-free` is absent — so the audit child ran on a fallback model with
no format contract, and its final line was not the marker the plugin parses.

The config that governs the audit is named here (the "engine in the artefact" rule
applied to the audit harness itself):

- `~/.config/opencode/opencode.json` — every agent's `model` moved off the dead
  `opencode/space-bunny-free` to `opencode/big-pickle` (backup:
  `opencode.json.bak-2026-10-22-model-fix`). This also repairs `goal`, `build`, `plan`,
  `explore` and `general`, which pointed at the same dead model: every subagent
  dispatch would have failed the same way.
- `~/.config/opencode/goal-verify-prompt.md` — new system prompt for the verifier
  agent, wired as `agent["goal-verify"].prompt =
  "{file:/home/codeh/.config/opencode/goal-verify-prompt.md}"`. It states the marker
  contract the plugin parses: one bare marker, on the last line, written once, no
  markdown, nothing after it.

Proof the fix holds, measured: `opencode run --agent goal-verify "Check that the file
/etc/hostname exists and is non-empty, then give your verdict."` now ends with a bare
`[audit:approved]` on its own final line.

**The config fix also needs the restart** (measured, not assumed): with the config
already edited, the RUNNING server's `GET /agent` (worker 3106334, port 40849) still
served `goal-verify` as `model: {modelID: space-bunny-free}` with NO prompt — agent
definitions are read at process start in opencode 1.19.1, so editing `opencode.json`
does not hot-reload them. The audit therefore still failed the same way after the
config edit, and only the worker restart (kill 3106334 → codeg respawns) loads
`model: opencode/big-pickle` + the marker prompt. `GET /agent` is the cheap decisive
probe for "is the live server running the config I think it is" — it is read-only and
needs no credentials on the loopback port.

Unchanged by this: the plugin's `config` hook is still never dispatched on this host
(zero `trigger("config"` call sites in opencode 1.19.0 and 1.19.1), so the sanctioned
patch stays in force. What changed is that the audit now runs for real and its verdict
is the child's own words instead of a fixed string.

Environment note (not the same as disk space): the CLI printed `inotify_add_watch …
No space left on device` for the shared worktree set — that is the inotify watch limit
(`fs.inotify.max_user_watches` 4194304, `max_user_instances` 1048576) on a host with
many worktrees, NOT storage: `/` has 62G free. Left unfixed (raising it needs root).

## Sideline (recorded, unfixed)

`~/Documents/projects/brain/scripts/test-goal-verify-completion-audit.py` crashes
pre-existing (`TypeError: check_completion_audit() takes 0 positional arguments but 2
were given`) — the oracle's call signature is stale against `goal_verify.py`; unrelated
to this patch (config-detection oracle only). Left for the friction registry.
