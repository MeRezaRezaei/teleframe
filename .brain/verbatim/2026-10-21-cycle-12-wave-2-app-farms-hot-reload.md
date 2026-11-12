WORK AREA: Cycle 12 Wave 2 — App farms + hot-reload (in-plan follow-up, NOT a new goal)

CONTEXT: From .brain/verbatim-goals.md Cycle 12, waves 2-3 are in-plan under Cycle 12 (bot/user app framework). Wave 1 (app definition surface, respond path, scheduled calls seam, TelegramApp facade) is DONE at commit 723b367c. Wave 2 scope: farms + hot-reload for apps. Wave 3: TemporalAppScheduler + AppAiBridge.

REPOSITORY: /home/codeh/Documents/projects/teleframe (main worktree, branch main, HEAD 3ce42c22)

EXISTING FOUNDATION (already shipped in Cycle 12 wave 1):
- src/Teleframe/App/ — AppMode, AppTrigger, AppCall, AppDefinition, AppException, AppRegistry, AppResponder, AppSupport, AppCallSpec, AppTransportResolver, AppRuntime
- src/Laravel/Facades/TelegramApp.php + Teleframe::app() facade
- src/Laravel/AppServiceProvider.php + config/app.php
- src/Laravel/Console/AppCommand.php (register|list|calls|run)
- Tests: tests/Teleframe/App/ (7 files, 42 tests/140 assertions)
- Composer auto-discovery for AppServiceProvider

TASK: Implement Cycle 12 Wave 2 — App farms + hot-reload
1. App farm: a way to run multiple app instances (same definition, different config/credentials) — likely AppRegistry::farm() or similar
2. Hot-reload for apps: when app definition changes (triggers/calls added/removed), the running farm should pick up changes without restart — reuse the Redis-2 hot-reload substrate (tg:bus:reload, RoutingEventGateway, RoutingSettingsObserver from Cycle 4)

SPECIFIC DELIVERABLES:
- AppFarm class (manages multiple AppRuntime instances per definition)
- Hot-reload integration: AppRegistry watches tg:bus:reload for app-definition changes, re-seats AppRuntime instances
- Tests in tests/Teleframe/App/ for farm + hot-reload
- Gates: composer verify (phpunit + phpstan L5), standalone-smoke, php -l clean

PARALLEL CONSTRAINT: This subagent owns src/Teleframe/App/ (new files only) and tests/Teleframe/App/. Do NOT touch: TeleframeServiceProvider.php, config/teleframe.php, relay/vault WIP files (never-commit list).

WORK DIRECTORY: /home/codeh/Documents/projects/teleframe

Implemented AppFarm + hot-reload aliases; phpstan L5 and standalone-smoke pass; 182 App tests pass.
