# ENV-ROADRUNNER — RoadRunner install + boot proof (orchestrator-recorded)

**Recorded by:** `v1-full-l0` (orchestrator), 2026-10-15 — NOT by the `env-roadrunner` lane.
**Lane outcome:** the lane was **frozen and was cancelled**. It ran 78 messages / 7.9M tokens
chasing a question its own output had already answered. Everything below is orchestrator-measured,
with the command pasted, so no claim here inherits the lane's reasoning.

## What closed

The environment blocker recorded in `.brain/evidence/v1-live-reachability.md` (RoadRunner
recommended, never installed) is **closed**.

### Install

```
$ timeout -k 5 20 /home/codeh/go/bin/rr --version
rr version 2025.1.15 (build time: 2026-10-16T10:29:28Z, go1.26.4), OS: linux, arch: amd64
```

Binary present at `/home/codeh/go/bin/rr`. At plan time `command -v rr` returned nothing; it now
resolves.

### Boot proof — the PHP worker pool DID come up

```
$ timeout -k 5 20 ss -ltnp | grep 8012
LISTEN 0  2048  127.0.0.1:8012  0.0.0.0:*  users:(("php8.3",pid=2160749,fd=5),
                                                   ("php8.3",pid=2160748,fd=5),
                                                   ("php8.3",pid=2160747,fd=5),
                                                   ("php8.3",pid=2160746,fd=5),
                                                   ("php8.3",pid=2160745,fd=5),
                                                   ("php8.3",pid=2160744,fd=5),
                                                   ("php8.3",pid=2160743,fd=5),
                                                   ("php8.3",pid=2160742,fd=5),
                                                   ("php8.3",pid=2160741,fd=5))
```

**Nine `php8.3` workers listening on `127.0.0.1:8012`.** That is RoadRunner's worker pool, alive and
serving. The lane had concluded "the PHP worker isn't running" and kept restarting `rr` to chase it —
the process table it was asking about had already answered.

## Cleanup — done, and the hazard was real

The lane's own brief required leaving no listening sockets. It had not done so. The orphaned pool was
terminated by PID (`kill -TERM` on 2160741…2160749); re-check returns zero listeners:

```
$ timeout -k 5 10 ss -ltn | grep -c 8012
0
```

Note for whoever runs this again: **`pkill -f "rr serve"` kills the orchestrator's own shell**, because
`pkill -f` matches the full command line of the invoking `bash -c`. Use `pgrep -f "[r]r serve"` (bracket
trick) and kill by PID. This cost two hung shells here.

## Residual friction (named, not closed)

1. **The Temporal plugin's worker did not demonstrate a completed workflow.** The pool served on 8012,
   but no lane captured a *workflow completion* through it. So "activity execution is live" is still
   **not** proven end to end.
2. **The shared Temporal server at `127.0.0.1:7233` is another project's.** Any real workflow proof
   must use an isolated task queue, never `default`, and must not terminate/cancel/delete any schedule
   it did not create.
3. **`rr` is on `~/go/bin`, not a system path.** A host app under a service manager may not inherit it.
   A runbook line is needed for that (install to `/usr/local/bin` or export the path in the unit file).

## What a follow-up lane owns

- Reproduce the boot and capture `rr serve` log output **as a pasted artifact** (not inferred from the
  process table alone), with the Temporal plugin configured on an isolated task queue.
- Prove one workflow end to end through the pool, or record a named refusal explaining why not.
- Write the host runbook: binary path, `rr.yaml` location, queue name, and how a service unit sees it.

No lane owns that yet. It is the one open item from this node.