In /home/me/Documents/projects/teleframe, fix a false positive in bin/friction-gate.php that you built. A gate that cries wolf is worse than no gate, so this matters more than adding features.

THE FALSE POSITIVE, with the evidence — I verified all of it myself:
  `php bin/friction-gate.php` reports `ORPHANED — run here, by no CI job or composer script (reported, not a failure): shard-partition`
but shard-partition IS reached by CI, one hop away:
  - `.github/workflows/verify-php.yml:602` runs `php bin/run-phpunit-shard.php "${{ matrix.shard }}"`
  - `bin/run-phpunit-shard.php:91` reads `$proof = [PHP_BINARY, $root.'/bin/verify-shard-partition.php', '--quiet'];`
So the coverage exists; your resolver just does not follow indirection.

THE FIX: when deciding whether a catalogue gate is covered by CI or by a composer script, resolve the reference transitively rather than one level deep. If a CI command or composer script names another repo script, read that script and collect the repo commands IT names, and keep following. Guard against cycles and cap the depth (depth 3 is plenty). The only mention of verify-shard-partition in CI today is a comment at verify-php.yml:23, which must NOT count as coverage — comment text is not an invocation, and treating a comment as coverage is precisely the silent-green failure this repo has already been bitten by (see the header of bin/ci-definitions.php).

Keep the current useful behaviour: an uncovered gate is reported as ORPHANED and does not fail the run; keep exit codes and the fast tier as they are.

ALSO FIX, same principle — verify before you touch it: an earlier version of this gate reported `shard-partition STALE-CLAIM claims "bin/verify-shard-partition.php", which this repository no longer names` and the same for `vendor/bin/phpstan`. Both were false: the files exist and both checks pass. Find the staleness logic that produced that, and confirm on the current tree that it no longer fires. If the same class of bug is still latent there, fix it the same way: verify against the FILESYSTEM (does the path exist and is it readable), not against whether some text happens to name it.

PROOF, pasted: run `php bin/friction-gate.php` and show the ORPHANED line for shard-partition is GONE while the six fast-tier checks still all exit 0. Then prove the resolver can still detect a genuinely orphaned gate — add a temporary catalogue entry naming a command nothing invokes, show it reported orphaned, then remove it and paste the clean run. Both directions, pasted. A resolver nobody saw catch something is not evidence.

Own ONLY bin/friction-gate.php. Do not commit. Do not change the six checks themselves.

Write .brain/evidence/2026-10-15-friction-gate-resolver-fix.md and reply with only: is shard-partition still reported orphaned (yes/no), the fast tier wall clock, the fast tier exit code, and one line proving the resolver still detects a real orphan.

I'll start by reading the gate and its dependencies.
