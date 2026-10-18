#!/bin/sh
#
# THE MUTATION GATE, IN THE ORDER THAT MAKES IT TRUSTWORTHY.
#
# WHY A SHELL SCRIPT AND NOT A COMPOSER SCRIPT (2026-10-18)
#
# Composer's `@php a && @php b && infection c` does not work: composer splits the script
# on its own terms and does not honour shell chaining across the segments. Measured:
#
#     Script @php bin/infection-preflight.php && infection … handling the mutants:gate
#     event returned with error code 127
#
# Infection had already SUCCEEDED at that point (416 killed, 23 escaped, 91% MSI) — the
# 127 was composer failing to parse its own script string. So the gate reported an
# infrastructure error on a perfectly good run, and worse, a real failure further down
# the chain could be masked by the same 127. One shell script, one exit code.
#
# THE THREE STAGES, and what each is for:
#
#   1. bin/infection-preflight.php     GUARDS THE INPUTS.
#      Refuses to start on: exhausted inodes, low bytes, concurrent test load.
#      Measured 2026-10-18: an exhausted tmpfs made test subprocesses DIE, and Infection
#      books a dead subprocess as a KILL — 299 / 234 / 231 killed across three runs on
#      unchanged code, all in the score-FAVOURING direction. A gate that reports a
#      better number when the machine is broken is worse than no gate.
#
#   2. infection                       THE MEASUREMENT.
#      --with-timeouts, because without it a hang is invisible to the report. Measured:
#      src/Teleframe/Bus reads 77% without the flag and 60% with it.
#
#   3. bin/infection-result-assert.php GUARDS THE OUTPUT.
#      Asserts accounting closes, nothing errored, Skipped is not a large share of the
#      scope, and Killed has not fallen below the committed baseline. Measured:
#      src/Schema skipped 1,633 of 1,963 mutants and still reported 71%.
#
#   1 and 3 are the point. Without them this is an MSI print with an exit code.
#
# USAGE
#   bin/run-mutation-gate.sh        # no ratchet — measures and asserts
#   bin/run-mutation-gate.sh 80     # CI ratchet: fails below 80% Covered MSI
#
# The ratchet is deliberately NOT in infection.json5: a local measurement that fails
# because a developer is mid-refactor is a gate people disable, and a disabled gate is
# worse than no gate. The ratchet belongs to CI.

set -eu

MIN_MSI="${1:-0}"
ROOT="$(CDPATH= cd -- "$(dirname -- "$0")/.." && pwd)"
cd "$ROOT"

echo "== mutation gate: preflight =="
php bin/infection-preflight.php

echo "== mutation gate: measuring (min Covered MSI ${MIN_MSI}) =="
# shellcheck disable=SC2086
vendor/bin/infection \
    -c infection.json5 \
    -j4 \
    --with-timeouts \
    --min-msi=0 \
    --min-covered-msi="$MIN_MSI" \
    --no-progress \
    src/Core/Entities

echo "== mutation gate: asserting the result =="
php bin/infection-result-assert.php infection-summary.json entity

echo "== mutation gate: PASSED =="
