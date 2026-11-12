WORK AREA: Mutation Testing - Schema Scope Slicing

CONTEXT: The Schema mutation scope is too large (135 test files, 9+ minutes initial test phase). The infection/schema/phpunit.xml documents this: "9 minutes 20 seconds for the INITIAL TEST PHASE ALONE... a measurement over this scope is days rather than hours."

REPOSITORY: /home/codeh/Documents/projects/teleframe

TASK: Slice the Schema mutation scope into 4-5 smaller, measurable scopes based on the directories that contribute the most coverage:
1. Ingest slice - tests/Ingest/* + tests/Schema/Mirror/* that test Ingest
2. Mirror slice - tests/Mirror/* + tests/Schema/Mirror/* that test Mirror
3. Core/Schema slice - tests/Schema/ (core schema tests) + tests/Core/Schema/*
4. Handler slice - tests/Handler/* + tests/Schema/Handler* tests
5. Maybe a "generator" slice - tests/Schema/*Generator* tests

Each slice needs:
- infection/<slice>.json5 config with proper source directory and phpUnit.configDir
- infection/<slice>/phpunit.xml with only the relevant test files
- Baseline entry in infection-baseline.json

SPECIFIC DELIVERABLES:
- infection/schema-ingest.json5 + infection/schema-ingest/phpunit.xml
- infection/schema-mirror.json5 + infection/schema-mirror/phpunit.xml
- infection/schema-core.json5 + infection/schema-core/phpunit.xml
- infection/schema-handler.json5 + infection/schema-handler/phpunit.xml
- Updated infection-baseline.json with baselines for each slice
- Each slice's initial test phase should complete in <60 seconds
- Gates: run mutation gate for each slice with min-covered-msi=80

PARALLEL CONSTRAINT: Owns infection/ directory. Do NOT touch never-commit list.

WORK DIRECTORY: /home/codeh/Documents/projects/teleframe
