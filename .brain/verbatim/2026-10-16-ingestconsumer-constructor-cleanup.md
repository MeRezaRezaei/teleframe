In /home/me/Documents/projects/teleframe, own one turn and finish the IngestConsumer constructor cleanup.

Current state: `timeout -k 5 180 vendor/bin/phpstan analyse --level=5 --no-progress src/Teleframe/Bus` reports exactly one error — line 175, `constructor.unusedParameter` for the `Teleclient $client` parameter of `MeRezaRezaei\Teleframe\Bus\IngestConsumer`. A previous lane removed the now-dead `$client` property but kept the parameter, because the five hooks that follow it are bound POSITIONALLY at every call site and deleting the parameter alone would shift each one and wire the wrong seam.

Your job: remove the `Teleclient $client` parameter properly — delete it from the constructor AND update every call site so the remaining hooks land correctly. Find the call sites with `timeout -k 5 30 grep -rn "new IngestConsumer" src/ tests/` and fix each. Then remove the now-unused `Teleclient` import if nothing else in the file needs it, and update the docblock above the constructor so it no longer claims the parameter must stay.

Do NOT use a phpstan ignore, an underscore-prefixed parameter name, or any suppression — a clean gate is the point. Do not commit.

You own: src/Teleframe/Bus/IngestConsumer.php, plus any call-site files you must update. Do not change the bus entry contract (decisions D-039..D-044 stand) and do not touch the Redis keys.

Verify with these exact commands, pasting results:
  timeout -k 5 180 vendor/bin/phpstan analyse --level=5 --no-progress src/Teleframe/Bus
  timeout -k 5 600 vendor/bin/phpunit tests/Bus
  timeout -k 5 300 php bin/standalone-smoke.php

Append a short section to .brain/evidence/2026-10-15-s1-bus-inversion.md naming every call site you changed, then reply with only: the three exit codes and the number of call sites updated.

I'll start by examining the current state of the file and finding all call sites.

Let me look at the constructor and its docblock.

Confirmed: `Teleclient` appears only 3× (import, docblock, param). Let me make the constructor edit.

Now the unused import:

Constructor done. Now let me examine each call site, starting with production code.

Both DaemonCommand sites have the same shape. Let me check whether `$client` is used elsewhere in those scopes.

Both locals exist solely to feed the deleted parameter. Let me update both DaemonCommand sites.

Now verify the `Teleclient` import in DaemonCommand is dead:

Production code done. Now the test call sites — let me read them all.

Clear patterns. Let me enumerate the exact forms of every `Teleclient` argument line:

Two distinct shapes: 14 bare arg lines (delete) and 6 single-line constructors. Genuine `Teleclient` uses (`$direct =`, `$client =`, TeleclientTest) must stay. Let me check the one risky case first:

Line 423 is a genuine assertion use (`$client->user(...)`) — correctly excluded by pattern. Now the 14 bare arg lines:

14 bare-arg lines deleted. Now the 6 single-line constructors:

All remaining refs are genuine uses. Now check for imports that went unused:

Five files have only the import left. Let me remove them:

Now let me review the shifted call sites to confirm the hooks landed correctly. Let me spot-check a multi-arg one:

All hooks landed in correct slots. Now the verification gates:

phpstan is clean. Now the test suites:

All three gates pass. But I edited three files outside `tests/Bus` — a silent hook-shift there is exactly the failure mode this change risks, so let me verify them too:

Failures. I must determine whether these are mine or pre-existing. Let me see the full output first:

The error is `UnmappedEntityPeer::getTable()` — unrelated territory. I need a clean baseline. Let me check my changes are all tracked, then stash to compare:

Critical: the baseline shows those 4 SeqLess tests **pass** at HEAD. But my stash also reverted other lanes' in-flight work, so that comparison is confounded. Let me restore my work first:

Work restored. Now let me investigate the SeqLess helper and failing tests:

This delegated task was interrupted before completion and is now being resumed. Re-read the original task from the earlier messages in this session, assess what has already been done (partial work may exist on disk), continue from where it stopped, and finish the ORIGINAL task. Do not take on any new work beyond that original scope.
Context on why the run was interrupted / resumed: Parent HTTP 400 canceled the child mid-verification; the refactor was already applied. Re-run the three gates and report.

Resumed. My helper edits in that file are semantically correct (`redis, onStored` and `redis` only). The baseline comparison was confounded — stashing reverted *other lanes'* in-flight bus work too. Let me isolate properly by reverting only the two files I touched in this test:

`/tmp/opencode` is owned by a different uid. Using `/tmp` directly:

`IngestTestCase` base — PG-backed. Now the isolation experiment: revert only my 2 files to HEAD, holding all other lanes' work constant:

Decisive: the same 4 failures occur **with my change reverted** — so they're pre-existing from another lane's in-flight bus work, not mine. Let me restore my versions and confirm the failure set is identical:

Identical 4 failures with and without my change — confirmed pre-existing (another lane's in-flight `RedisStreamSink`/`StreamSchema`/`CommittedRowSink` work), not from this refactor. Now re-running the three gates:

All three gates green. Let me confirm the final state and the call-site count before writing evidence:

Now the evidence file:

The diff is large because the file carried other lanes' uncommitted S1 work when I inherited it. Let me confirm my change is clean and didn't clobber that work:

`grep -c` returned 0 and broke the `&&` chain. Let me check where `CommittedRowSink` actually lives and re-inspect my diff:

`CommittedRowSink` lives in `RedisStreamSink`/`UpdatePollerService`, not `IngestConsumer` — nothing clobbered. The `private readonly Teleclient $client` line in the diff is the *previous* lane's property removal (already dirty when I inherited it). Final consistency check:

Done.

**Exit codes:** phpstan `0` · phpunit tests/Bus `0` · standalone-smoke `0`
**Call sites updated:** 22

The parameter is gone from the constructor, all 22 call sites were shifted in the same change, and no ignore/underscore/suppression was used. One thing worth flagging: `tests/Ingest/SeqLessFrameKeyedUpdateTest.php` fails 4 of 6, but I verified by experiment (reverting only my two files to HEAD, holding other lanes' work constant) that the identical 4 tests fail with and without this change — it's pre-existing breakage from in-flight bus work, recorded as such in §13.4 of the evidence file rather than absorbed or silently fixed. Nothing committed.
