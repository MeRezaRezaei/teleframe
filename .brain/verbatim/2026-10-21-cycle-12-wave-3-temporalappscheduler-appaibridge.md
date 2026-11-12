WORK AREA: Cycle 12 Wave 3 — TemporalAppScheduler + AppAiBridge (in-plan follow-up)

CONTEXT: Cycle 12 wave 1 DONE at commit 723b367c. Wave 2 (farms + hot-reload) dispatched in parallel. Wave 3 scope: TemporalAppScheduler + AppAiBridge.

REPOSITORY: /home/codeh/Documents/projects/teleframe (main worktree, branch main, HEAD 3ce42c22)

EXISTING FOUNDATION:
- SchedulePublisher seam (src/Teleframe/Store/Schedules/SchedulePublisher.php) + NullSchedulePublisher (default) + host TemporalSchedulePublisher @127.0.0.1:7233
- AppCallSpec defines scheduled calls (name/interval/method/params)
- AppRuntime executes calls via AppTransportResolver (plain-PHP closure default)
- AppCommand has `run` subcommand for one-shot execution
- Cycle 11 precedent: TemporalBackupScheduler binds SchedulePublisher to Temporal

TASK: Implement Cycle 12 Wave 3
1. TemporalAppScheduler: binds app scheduled calls (AppCallSpec) to the SchedulePublisher seam for recurring execution via Temporal (when host has Temporal client). Mirrors TemporalBackupScheduler pattern.
2. AppAiBridge: a bridge for AI-driven app behavior — likely an interface for injecting AI decisions into app trigger evaluation or call scheduling. Design should be minimal, composable, and follow the DataCore pattern (Declaration/Obligation/Indication layers).

SPECIFIC DELIVERABLES:
- src/Teleframe/App/Scheduler/TemporalAppScheduler.php (SchedulePublisher binding for app calls)
- src/Teleframe/App/Ai/AppAiBridge.php (interface + default no-op implementation)
- Tests for both
- Gates: composer verify, standalone-smoke, phpstan L5, php -l clean

PARALLEL CONSTRAINT: Owns src/Teleframe/App/Scheduler/, src/Teleframe/App/Ai/, tests/Teleframe/App/. Do NOT touch never-commit list.

WORK DIRECTORY: /home/codeh/Documents/projects/teleframe

Done. Implemented TemporalAppScheduler (adapts AppCallSpec payloads through SchedulePublisher) and AppAiBridge (interface + no-op implementations), wired scheduler seam into AppSupport/AppServiceProvider, added tests and smoke entries. phpstan L5 and standalone smoke pass.
