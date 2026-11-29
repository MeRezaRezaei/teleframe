# THE HOST-INSTALL GATE PROVES INSTALL AND BOOT — NOT THAT THE SIX CAPABILITIES WORK

**Date:** 2026-10-17
**Method:** independent audit of `bin/prove-host-install.php` against the operator's own six clauses,
after §8 (V1.4) was found to have had no section at all.

Spot-verified by me against the file before accepting any of it:
`transport-log` → `mustThrow(…, 'no target chat')` at `:616-619`; `transport-login` →
`mustThrow(…, 'passport login not enabled')` at `:630`; `put()` → `mustThrow(…,
'teleframe.tstore.account_id')` at `:597-603`.

## The finding

**Every capability section stops at its first refusal.** Each proves *"this resolves from a host and
refuses by name when unconfigured"* — which is real and worth having — and then stops, so the
capability the operator actually asked for is never entered.

| capability | the section proves | the operator's clause it never touches | closable without credentials? |
|---|---|---|---|
| **V1.1** Notify | facade resolves; `log()` refuses `'no target chat'` | **topic-per-log-level** — the level→topic→`thread_id` mapping is never entered; nor the file+context split, nor browser-rendered HTML, nor the premium limit check | **yes** |
| **V1.2** TStore | alias resolves; `put()` refuses `'teleframe.tstore.account_id'` | **4-GiB chunking + passphrase + metadata-as-message-context** — the refusal fires *before* any chunk plan, so none of it runs | **yes** (`ChunkPlanner::planChunks()` is a pure static) |
| **V1.3** StoreBackup | service resolves; `backup()` refuses `'no database driver configured'` | **that a dump happens at all** | only with a stub dumper + recording store; a real dump needs a pg/mysql container — a *service*, not a credential |
| **V1.5** Passport | support resolves; nonce issued; `login()` refuses `'passport login not enabled'` | **that a Laravel user can log in** — no decrypt, no credential binding, no `Auth` | **yes** (`MemoryPassportWire` ships and binds at `PassportSupport::WIRE_KEY`) |
| **V1.6** App framework | `define()` returns a name; `transport()` refuses | **that an app responds to an update** — no update is dispatched, so no trigger fires and no schedule installs | **yes** (`UpdateDispatcher` is a container singleton; `AppSupport::SCHEDULES_KEY` is a rebindable seam) |

**4 of the 5 are closable in the stock host with no credentials.**

## Why this matters more than the numbers do

The operator's definition of done is that **the package installs and boots in a real host app**
(`2026-09-25-notes.md:7794`), and the archive records that readiness judged from inside the repo is
*"currently UNANSWERABLE"* for exactly that reason. This gate exists to answer it, and it does answer
**half** of it: install-and-boot is genuinely proven. But a reader could easily mistake
"§3 Notify: PASS" for "notifications work in a host", and they do not — the section proves the
opposite half of the same fact: that Notify **refuses** when unconfigured.

That is a claim-strength problem, and this repository has been bitten by it repeatedly: the V1.3 score
was marked **down** for replacing a loud refusal with a **silent green**, and `verbatim-goals.md`
records three of six scores falling precisely because *"the recorded blocker was the wrong one."* A
section that passes while proving only the refusal is not a lie — but it is a gate whose name
overstates its reach, which is how the next agent decides the work is done.

## Three clauses that are BUILD gaps, not gate gaps

Distinguishing these matters, because closing them is a different kind of work entirely:
1. the **ftp/rsync/s3** external tier for V1.2,
2. the **Bot-API passport document** surface (`getFile`, `setPassportDataErrors`) for V1.5,
3. Telegram's own **limit and premium** answers for V1.1 — only a live run supplies those.

And the honest wall that remains even after 4 of 5 are closed: a real V1.3 dump needs a database
service, V1.6's Redis hot reload needs a broker, and no gate can substitute for a live Telegram run.