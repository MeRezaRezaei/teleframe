In /home/me/Documents/projects/teleframe, execute lane node `s1-bus-inversion` from .brain/plans/2026-10-15-v1-full-friction-close-worktree.md (read it first — full spec, fences, NOT-list). Write findings to .brain/evidence/2026-10-15-s1-bus-inversion.md, then reply with only: gates run with exit codes, files changed.

I'll start by reading the plan file to get the full spec for this lane.

The path differs (`/home/me` vs actual `/home/codeh`); I'll work in the real repo. Reading the plan:

This lane was dispatched before (2026-10-15). Let me read the full S1 spec and check what already landed.

No code from the earlier attempt landed — only step 7 (docs). Reading the rest of the decisions:

Step 0 already landed on 2026-10-13 (D-045). Remaining: steps 1,2,3,4,5,6. Let me set up tracking and read the code.

The RED tests define the contract. Let me run them to get the authoritative failure list.

Step 1 appears already landed. Reading the poller:

Now the step 6 test:

**Baseline captured: tests/Bus = 126 tests, 11 failures — all 11 are exactly the S1 RED tests.** Everything else green.

Now implementing. Step 3 first — the v2 codec:

Now the committed-row sink contract and the sink itself:

Now the committer accessor and the `processUpdate` change:

Now removing the debug instrumentation:

The ordering test passes. Now removing debug lines cleanly:

Clean. Now step 4 — the consumer. First the route match by constructor:

Now rewriting the consumer's entry handling:

Now the imports, the dead-letter writer, the replay writer, and `retryable`:

Now the DL replay writer (step 6, `:407`):

Now removing the superseded `entryVersion()` and its constants:

Now updating the class docblock to describe the v2 consumer honestly:

The remaining failure is a self-contradictory assertion. Let me verify the contradiction precisely before amending it:

Contradiction confirmed from three independent sources. Amending the assertion (not deleting it):

3 of 4 pass. The DL-replay case needs legacy-DL migration. Implementing:

The remaining error is the test's own fixture using the v2 codec to build a v1 entry. Its two sibling tests use `json_encode` for v1 fixtures — making it consistent:

`decode()` correctly refuses v1, so the legacy reader needs its own door. Adding one:

All four pass-through-writer cases green. Now the full tests/Bus sweep against the 11-failure baseline:
