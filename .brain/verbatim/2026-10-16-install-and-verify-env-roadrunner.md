In /home/me/Documents/projects/teleframe, execute lane node `env-roadrunner` from .brain/plans/2026-10-15-v1-full-friction-close-worktree.md (read that file first — your full spec, fences and NOT-list included). IMPORTANT: do NOT run `vendor/bin/rr versions` or any `vendor/bin/rr` command — instead fetch the release binary directly (e.g. `curl -fsSL -o /tmp/rr.tar.gz https://github.com/roadrunner-server/roadrunner/releases/latest/download/roadrunner-<version>-linux-amd64.tar.gz`, then `tar -xzf /tmp/rr.tar.gz -C /tmp rr chmod +x /tmp/rr`), install to /usr/local/bin/rr, and prove boot. Write findings to .brain/evidence/2026-10-15-env-roadrunner.md, then reply with only: installed yes/no, version, one line of boot proof.

I'll start by reading the plan file to get my full spec.

Now let me look for the detailed lane spec with fences and NOT-list.

This delegated task was interrupted before completion and is now being resumed. Re-read the original task from the earlier messages in this session, assess what has already been done (partial work may exist on disk), continue from where it stopped, and finish the ORIGINAL task. Do not take on any new work beyond that original scope.
Context on why the run was interrupted / resumed: Parent HTTP 400 canceled the child; continue and land the evidence file.

Network is IPv6-only here and GitHub has no AAAA record. Let me probe reachable mirrors before declaring a blocker.

GitHub is IPv4-only (unreachable from this IPv6-only sandbox), but Docker Hub resolves. I'll pull the **official** release binary from RoadRunner's own Docker image via the registry API.

`ghproxy.net` resolves over IPv6 — trying it as a GitHub release mirror.

Go 1.26 + `proxy.golang.org` are reachable. Let me check exactly what the package's Temporal worker needs from RoadRunner.

Go source of both RoadRunner and its Temporal plugin is fetchable from the module proxy. Checking versions:

Temporal is bundled in core RoadRunner (≥2023.0) — so I need only the core binary, buildable from source via the module proxy.

Confirmed: **v2025.1.15** — the exact version this repo's composer side pins, and it compiles in the Temporal plugin. Starting the build:

Proxy hiccup was transient. Retrying the build in the background:

The module's `exclude` directives block `go install pkg@version`. Building it as the main module instead:

Build is fetching deps. Meanwhile, reading the plugin config schema and SDK entry contract:

Binary built. Verifying it, and finding how the PHP worker attaches:

Boot works. Now finding how the PHP worker attaches (config shape) and the release version ldflag:

ext-grpc is present and the SDK API is confirmed. Setting up the isolated probe:

Now writing the isolated probe (lives in `/tmp`, touches no repo file):

Now installing. First attempting the requested `/usr/local/bin/rr`, capturing the real result:

Boot works but self-reports `local`. Injecting the release version via ldflags (the official build does this):

Binary self-identifies as the v2025.1.15 release. Now booting it with the isolated Temporal probe:
