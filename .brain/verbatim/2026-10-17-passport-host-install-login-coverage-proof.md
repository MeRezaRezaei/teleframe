In /home/codeh/Documents/projects/teleframe, close a host-install coverage gap that is FULLY closable without any credentials.

THE FINDING (audited and spot-verified). `bin/prove-host-install.php` proves, for each V1 capability, that it "resolves from a host and refuses by name when unconfigured" — and then stops, so the capability itself is never entered. For **V1.5 (Passport)** that means the whole login chain sits behind `enabled=false`:
```
'transport-login' => mustThrow(static fn () => $pp::login(['_' => 'probe'], 1), 'passport login not enabled'),
```
So no decrypt, no credential binding, no `Auth` — while the operator's words (verbatim
`.brain/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md:65-66`) are:
  "next is telegram passport it must be able to let laravel users login using it when one configures them"

YOUR TASK: prove, from a real host install and with NO real credentials, that **when Passport IS enabled, a Laravel user can actually log in** — i.e. enter the chain rather than stopping at the gate.

Guidance:
- The audit found `MemoryPassportWire` SHIPS and binds at `PassportSupport::WIRE_KEY`. That is the seam that makes this closable — a host may supply an in-memory wire and the real chain runs. Find how it is meant to be bound and REBIND it in the probe, rather than inventing a new path.
- Keep the existing `enabled=false` refusal assertion. ADD to it; do not replace. The refusal is correct and worth keeping.
- Enable Passport for the new checks through configuration the way a HOST would (a host "configures them"), not by reaching into privates or by disabling a guard.
- Prove as much of the chain as is reachable without a real Telegram server, and STOP at the first genuinely credentialed boundary — then PRINT that boundary in the gate's own NOT REACHED block, the way §8 does. A check that claims more than it proved is the exact defect this repo keeps hitting.
- Concretely worth proving if reachable: the nonce is issued, the wire decrypts the credentials envelope through the real decryptor, the credential check binds to a Laravel user / authenticates, and `Auth` reflects the login. Do NOT fake any of these.
- Follow the file's EXISTING conventions exactly — read neighbouring sections first and copy their shape ($out[...] structure, mustReturn/mustThrow/aliasesExist, the new mustBeTrue() if a predicate needs judging). A section that looks different reads as bolted-on.

PROOF, pasted:
- before → the V1.5 section as quoted above;
- after → the new checks with their per-check output, and the gate still exiting 0;
- PROVE IT CAN FAIL: plant a check that must fail, paste the red WITH ITS NAME and exit 1, remove it, paste green. A gate nobody saw fail is not evidence.
- paste the final NOT REACHED block showing exactly where the credential wall begins.

IF IT TURNS OUT A LARGE PART OF THE CHAIN IS UNREACHABLE WITHOUT CREDENTIALS, say so precisely — name each step you could not enter and the exact guard that stopped you. That is a genuinely valuable finding and more useful than a check that proves nothing.

CONSTRAINTS: every command carries `timeout -k 5 <secs>`. NEVER dial Telegram, never read or write `.env`, never put a real API id/hash/token/bot token anywhere. Never widen `src/Teleframe/Warm/LiveEndpointPolicy.php`. Do not commit. Run `php bin/scan-credentials.php` before you finish and paste the exit code.

Note: the machine's global composer currently has a packagist mirror set, and the gate's network preflight is proxy-aware — that is pre-existing, leave it alone.

Own ONLY bin/prove-host-install.php and .brain/evidence/2026-10-17-host-install-v15.md.

Reply with only: which chain steps you proved, which you could not and the exact guard for each, the green line, and the planted-red line.

I'll start by reading the probe file and understanding the existing conventions.

Now let me explore the Passport module in depth.

Baseline is green and left a host to iterate against. Now let me build the chain probe.

Now the second iteration — the MTProto document leg through the host's wire:

This delegated task was interrupted before completion and is now being resumed. Re-read the original task from the earlier messages in this session, assess what has already been done (partial work may exist on disk), continue from where it stopped, and finish the ORIGINAL task. Do not take on any new work beyond that original scope.
Context on why the run was interrupted / resumed: Parent session hit an upstream 400 and canceled the child mid-task. Resume with all prior context intact.

Resuming. The scratch host already has the probe user from the first iteration run, so the insert collided on `users.email`. Making the fixture idempotent:

`MemoryPassportWire`'s script is constructor-only (readonly), so the wire must be built after the file is sealed:

Login B works: the host's `MemoryPassportWire` dispatched `upload.getFile` with a real `inputSecureFileLocation` and the `passport.front_side` row came back as a **decrypted `File` document**. Every step of the chain is reachable. Now let me write it into the gate.

Now the edits. First, extract the assertion kit so both probes judge identically:

Now close the kit nowdoc and reopen the first probe:

Now the parent-side wiring and the second probe:

Two fixes needed — the parent can't reference a package class, and the wire binding belongs in the probe where it can seal with the configured key:

Now register the check and update the NOT REACHED block:

Now the header docblock:

All three extracted sources lint. Now run the gate against the kept host:

The gate caught a real bug in my own probe: I sealed the file **twice** — the wire returned seal #1's bytes while the `secureFile` carried seal #2's hash/secret, so §4 decryption correctly refused. One seal, reused:

Transient mirror 522 — unrelated to the change. Retrying:

Green, exit 0. Now let me capture the per-check output the gate judged, by re-running the probe in the kept host:

All 15 verdicts `ok: true`. Now **prove the section can fail** — planting two red checks (one per failure shape):

Planted red fires on both failure shapes, exit 1. Removing it and taking the final green:

A concurrent session added `tests/Standalone/ClaimDriftPathClaimTest.php` mid-run — the gate correctly refused to call that a pass (exit 4). Checking whether that lane has settled:

Now the credential guard:
