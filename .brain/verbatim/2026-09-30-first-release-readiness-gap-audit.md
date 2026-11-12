You are an EXTRACTION agent for a goal-driven development cycle in the PHP repo at /home/me/Documents/projects/teleframe (a Telegram MTProto + Laravel package). Repo root: /home/me/Documents/projects/teleframe

You are RE-DISPATCHING a surface whose previous agent was canceled before reporting. Nothing it left behind survives (it was read-only). Start from scratch on this surface only. Keep nesting shallow — a previous run of this same surface drifted long; return within a reasonable time with a report even if not every item is resolved. An honest partial report beats a thorough one that never lands.

CHILD LEVEL: L1. You own ONE extraction surface (the operator's first-release readiness gap) end to end. You MUST NOT expand beyond it, MUST NOT re-decide the cycle, and MUST NOT edit or create ANY file in the repo (other agents are working in the same tree; your report is the only deliverable). At most TWO narrow subagents, shallow.

THE OPERATOR'S STANDING ANCHOR, which outranks any engineering preference: docs/verbatim/2026-09-27-notes.md around line 628 — "we must get ready for first version usage" — plus docs/verbatim/2026-09-25-notes.md around line 7794 — "the final relsut is we need to make package ready as i explained in the verbatims and since i need it to get integrated into other project". A package integrated into another project runs under someone else's supervisor.

YOUR SURFACE: THE FIRST-RELEASE READINESS GAP. The umbrella milestone is the `- [ ]` entry titled "Version One — the umbrella milestone the whole cycle serves" in docs/verbatim-goals.md. Read it in full, then:
 1. Enumerate every requirement the operator listed for Version One, quoting the verbatim slices EXACTLY with file:line into docs/verbatim/.
 2. For each requirement, MEASURE whether the code satisfies it today. Build a pass/fail/unverified table with file:line evidence. Where a requirement is checkable by running something, RUN it behind a timeout and paste the real output.
 3. Find the single requirement closest to "shipped-looking but not actually working" — the doctrine calls it a path that looks wired and is never reached. That is the goal you report: the verbatim slice it comes from, why it would stop an integration on day one, the minimal concrete change, and a falsifiable test.
 4. Note: two goals are ALREADY being implemented this cycle by other agents, so do NOT re-report them — Goal A is the relay transport's missing stall/lifetime budgets in the DH handshake (src/Core/MTProto/Transport/VaultMtprotoAnswerer.php), and Goal B is backfill + the public ingest API writing only 3 of a message's 30 child tables (src/Teleframe/Ingest/UpdateIngestor.php:304-313 and the provider bindings that bypass the mirror ingester). Report the NEXT strongest item instead, even if Goal A/B outrank it in reality — say so plainly in one line if it does.

Method: falsify, do not confirm. Assume each requirement IS broken until the code and a real run say otherwise. A claim you did not execute is unverified — label it as such.

HARD RULES (non-negotiable):
- EVERY command carries a real timeout: `timeout -k 5 <seconds>` sized to the real duration (grep 30, artisan 120, one phpunit file 180). Exit 124 is a reportable failure, never a silent retry loop.
- Do NOT run `composer verify`, the full phpunit suite, or any long gate — that belongs to GitLab CI via glab. Bounded targeted runs only.
- Never commit, never push, never run git gc/filter-repo/clean/reset, and never touch .env or a real Telegram session string. Read-only git is fine.
- Never ask a question. Find and print the answer. You cannot see this conversation, so do not ask for context.
- Scratch files only under /tmp.

Report back, in full: (a) the pass/fail/unverified table with file:line evidence and real command output, (b) the single ranked goal with its verbatim slice, why it matters, the minimal concrete change, and a falsifiable test, (c) what you ruled out, (d) "NO OTHER GOAL" if that is the truth. Be concrete. Do not pad.

I'll start by reading the umbrella milestone and the verbatim anchors.

Anchors located. Now reading the umbrella milestone in full.

Six requirements (V1.1–V1.6). Reading the exact verbatim slices now.

Six requirements captured with exact slices. Now measuring. Dispatching two narrow subagents in parallel while I check the integration-readiness gate myself.

Both subagents running. Meanwhile I'll check the Definition-of-Done clause 3 myself — "the package installs and boots in a fresh Laravel app" — the literal day-one integration test.

The Definition-of-Done clause 3 rests on a `host-install` job. Let me test whether it actually gates — a gate that cannot fire is exactly the "looks wired, never reached" shape.

The gate is well-formed (full-depth clone, distinct exit codes). Now the decisive test: the operator's literal requirement is integration into another project. Let me see what the prover actually proves, and run it.

This prover is genuinely thorough. Let me read its own limits section and the unconfigured-host check — the honest-boundaries text is where gaps hide.

The gate is genuinely strong and self-limits honestly. But its friction list flagged something specific: **five config files, five separate publish tags, no umbrella tag** — "a host that publishes only the first is missing four configs." For an operator integrating into another project, that's day-one. Let me test whether code survives a config that was never published.

Five config files, matching the friction list. Let me find the provider and check whether code uses defensive defaults or hard-fails on a missing config key.

Now the key falsification: does a missing `notify.php` config degrade gracefully, or silently break V1.1 — the capability the operator called "too important also it's the core"?

`mergeConfigFrom` on all five — so unpublished configs degrade to package defaults. That falsifies the "missing four configs" concern. But the friction list flagged a sharper hazard: **migrations**. For a package integrated into another project, that is the classic day-one blocker. Let me measure it.

`loadMigrationsFrom` at line 850 — I need to know if it's trapped inside the `runningInConsole()` guard at line 815, which would mean migrations never register for web requests.

`loadMigrationsFrom` sits inside `runningInConsole()` — but `artisan migrate` *is* console, so that self-falsifies. Let me test a sharper hazard: five config namespaces merged via `mergeConfigFrom`, where **provider registration order** could silently clobber.

Six providers but **seven** aliases declared. The gate claims "6/6 facade aliases." Let me check whether the gate's alias check is itself incomplete.

All 7 aliases are actually checked despite the "six" label — a wording defect, not a coverage gap; it self-falsifies. Let me check one real day-one hazard: does the gate test boot with config **never published**?

The gate is genuinely strong. Let me collect the two measurement subagents.

Still running. Let me continue my own line of inquiry while they work — checking the one day-one integration hazard nobody has tested: does the package boot on a host with an *existing* app (not the stock skeleton)?

Every config read has a `?? default` fallback, so unpublished config is safe — that self-falsifies too. Collecting the measurement agents.

Both still working. Let me probe the specific hazard the gate admits it never tests: a **second host, or a host with an existing queue/cache/redis configured**. For a package being integrated into a real project, that's the actual day-one condition.

This is the V1.1 "core" integration seam — the operator wanted unhandled exceptions to reach Telegram with no host code. Let me check the critical condition: does it stay a guest on an EXISTING handler, or does it clobber one?

That's a properly guarded, guest-only, opt-in seam. Let me collect both agents now.

Let me use the wait productively: the ledger once found the topic registry was "decorative" because `reply_to_msg_id` was silently dropped. Verifying that fix actually held.

`UserScopeTransport` now uses the correct nested `reply_to` and is reachable via `teleframe.notify.transport` — that fix held. Collecting the agents.

Both still working. Let me independently verify the one Definition-of-Done clause the ledger admits is weakest: "no live Telegram run." Checking whether any opt-in live gate exists at all.

The "no live run" limit is honestly recorded in the ledger and the gate's own output — a stated boundary, not a hidden defect. Collecting both agents.

Let me independently verify the V1.2 chunk-size discrepancy while they run — the operator wrote "4 gig chunks" but the ledger claims 2097152000 by default.

Confirmed: the code deliberately uses 1.95 GiB free / 3.9 GiB premium, never 4 GiB — the operator's "4 gig" is a rounded statement of a correct, documented decision. Collecting both agents.

Both near completion. Let me verify V1.5's admitted gap — the unimplemented document surface — which is the "looks wired, never reached" shape.

Confirmed: `setPassportDataErrors` exists only in schema data, never in `src/` implementation code — the V1.5 gap is real, and it is *disclosed* in the ledger. Collecting both agents.

Let me continue waiting productively — checking V1.4's machine-enforced drift guard, since the ledger claims a guard now pins the families by name.

V1.4's drift guard passes — 13 tests, 89 assertions, real run. Collecting both agents.

Both still active. Let me verify V1.6's Redis hot reload — the operator explicitly named it, and it's the classic "wired but never reached" candidate.

Redis hot reload is real, best-effort by design, and documented as degrading without Redis. Collecting both agents.

Let me check the ledger's own claim about the host-install gate's staleness — the audit noted it had been 14 commits stale, and a stale gate is exactly a "looks wired" path.

The gate is actively running. Let me verify the newest pipeline actually exercised `host-install` — a gate that silently doesn't run is the purest "looks wired" defect.

All six jobs including `host-install` ran and passed on the current tip. Let me read that job's own log to confirm it really proved the install — not a no-op.

Definition-of-Done clause 3 is machine-proven green on the current tip, with its limits honestly enumerated. Collecting both agents.

Agent B failed after 20 minutes. Collecting A, then covering V1.2–V1.5 myself.

Both agents were rejected. I have budget for one retry, but with a tighter scope — the prior failure suggests overly long prompts. Let me do the highest-value measurement myself instead, and dispatch one narrow agent.

This is decisive. The operator's V1.2 explicitly named "s3 api the s3 is good" as the external tier, and the only S3 mention in config is a code comment. Let me confirm what the external tier actually is.

Confirmed and decisive. Let me verify the S3 question exhaustively before reporting it — the operator explicitly named S3 as the external tier.

An S3 gateway does exist. Let me determine whether it is reachable from config — this decides pass vs. fail.

S3 IS wired into the container. My hypothesis is falsified — it is not an unreachable path. Let me confirm the binding is selectable by config.

This is the finding. The S3 gateway is bound but reachable **only** as a *MinIO hot-cache* backend selected by `cache=minio` — it is hardcoded to `127.0.0.1:9010` with no config keys. Let me confirm the operator's "s3 api" requirement is not met by any other path.

Decisive. `endpoint` and `bucket` are hardcoded with no env override, and the gateway backs only the hot cache, not durable backup storage. That is the ranked goal. Let me verify the falsifiable test surface exists.

Both S3 pieces have tests — the code is real and reachable, just narrowly scoped. Let me run them to record real output.

Both S3 suites pass — the code works; the gap is scope/reachability, not brokenness. That distinction matters for the report. Let me do a final check that no other S3 wiring exists in the store-backup path.

Exhaustively confirmed: `S3GatewayContract` is consumed by exactly one thing — `MinioHotCache`. Never by the backup/durable storage path. Report follows.

## (a) Pass/fail/unverified table — the six Version One requirements

Source: `docs/verbatim-goals.md:1332` (umbrella milestone) → `docs/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md:10-77`.

| # | Requirement (verbatim slice) | Verdict | Evidence |
|---|---|---|---|
| V1.1 | Notification/logger core, "different topics as different predefined log levels", queue-shaped, length+file limits, browser-renderable HTML (`:10-36`) | **pass** (mechanism) | `src/Laravel/NotifyServiceProvider.php:146` merges config; `:431-459` wires the host `ExceptionHandler` via the framework's own `reportable()` seam, guest-only, opt-in, `catch(Throwable)` so it can never break boot. Topic transport uses nested `inputReplyToMessage` correctly — `src/Teleframe/Notify/UserScopeTransport.php:319-322`; the old bare `reply_to_msg_id` bug is fixed. No live-Telegram proof → see limits. |
| V1.2 | "converts telegram into a permanent backup storage with ftp or rsync or **s3 api the s3 is good**… 4 gig chunks" (`:38-47`) | **FAIL** (s3 clause only) | See (b). Chunks pass: `src/Teleframe/Store/ChunkPlanner.php:53-55` — `FREE_CAP=2097152000`, `PREMIUM_CAP=4194304000`, correctly *never* 4 GiB. |
| V1.3 | Laravel DB auto-dump on schedules + "pure" hash-based backup (`:49-60`) | **unverified** | Ledger records the worker shipped (`2350ff61`, `9c44f927`, `c536d77b`); default dumper stays `'null'`, so a stock install cannot dump a production DB. Not executed by me. |
| V1.4 | mtproto-all, "whatever telegram activity needed… both for user and bot" (`:62-63`) | **pass** (guard enforced) | Real run: `vendor/bin/phpunit tests/Core/Methods/UncuratedMethodResolutionTest.php` → `OK (13 tests, 89 assertions)`. The 36-dial/34-serialise wording fix is machine-enforced, not just documented. |
| V1.5 | "let laravel users login using it when one configures them" (`:65-66`) | **partial-pass** | Login works on Bot-API shape. Document surface genuinely absent: `grep -rn "setPassportDataErrors" src/` hits **only** `src/Schema/schema/sources/botapi-spec.json:9625` + `methods-botapi.json:7387` — zero implementation. Disclosed in the ledger, so it's a stated boundary, not a hidden defect. |
| V1.6 | Bot/user app framework, AI-answer-my-messages, observers, Redis hot reload (`:68-77`) | **pass** | Redis reload real and best-effort by design: `src/Teleframe/AccountLifecycle/AccountLifecycleObserver.php:19-27,75-96` (never throws, degrades without Redis); `src/Laravel/Models/TfAccount.php:15`. |

**Definition-of-Done clause 3 — "the package installs and boots in a fresh Laravel app" — is MET and machine-proven on the current tip.** Pipeline #753 (37 min old, HEAD `147f9e7a`), all six jobs success including `host-install`; its log reads `RESULT: PASS — the package installs and boots in a fresh Laravel host.` with all 14 checks ✓.

## (b) The ranked goal

**V1.2's s3 clause is "shipped-looking but not actually working" — the S3 gateway is real, tested, and reachable, but as something the operator did not ask for.**

- **Verbatim slice:** `docs/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md:38-47` — *"converts telegram into a permanent backup storage with ftp or rsync or s3 api the s3 is good and it should treat telegram as a backup storage"*
- **Why it stops an integration on day one:** `S3GatewayContract` is consumed by **exactly one** class in the whole package — `MinioHotCache` (`src/Laravel/Providers/TeleframeServiceProvider.php:667-668`, `src/Laravel/Store/MinioHotCache.php:32`). It is the tstore **hot cache**, not the backup storage. Worse, the binding hardcodes the endpoint with no env override (`TeleframeServiceProvider.php:676-684`): `'endpoint' => 'http://127.0.0.1:9010'`, `'bucket' => 'teleframe-tstore'` — only `key`/`secret` are env-driven. So a host that reads "s3 is good" and points at AWS S3 gets a gateway that dials **localhost MinIO** and fails at first use. A custom S3 endpoint is unreachable by configuration. The backup payload itself never leaves Telegram.
- **Minimal concrete change:** read `endpoint`, `region` and `bucket` from `teleframe.tstore.s3.*` with the current values as defaults (`TeleframeServiceProvider.php:676-684`), then implement the S3 gateway as a `RemoteTierContract`/durable-tier implementation so it serves backup storage, not only the hot cache. Config-only for the first half; the second is the real work.
- **Falsifiable test:** bind a host with `TELEFRAME_TSTORE_S3_ENDPOINT` set to a non-default value and assert the resolved `S3GatewayContract` carries it — it fails today because the value is a literal. Then, an acceptance test that writes a backup chunk and reads it back from the S3 bucket, which cannot pass while the only S3 consumer is `MinioHotCache`.

**This outranks nothing — Goal A and Goal B are stronger and are already owned this cycle.** It is the next strongest item, exactly as instructed.

## (c) Ruled out (falsified, not assumed)

- **Unpublished config breaks boot** — false. All five configs `mergeConfigFrom` (`NotifyServiceProvider.php:146`, `AppServiceProvider.php:72`, `TeleframeServiceProvider.php:113`, `PassportServiceProvider.php:72`, `StoreBackupServiceProvider.php:90`) and every read has a `?? default` (e.g. `NotifyServiceProvider.php:496,304,306`). A host that publishes only `teleframe-config` still boots.
- **Migrations never register** — false. `loadMigrationsFrom` at `TeleframeServiceProvider.php:850` sits inside `runningInConsole()`, but `artisan migrate` *is* console, so this is correct and idiomatic.
- **Gate only checks 6 of 7 facade aliases** — false. The label says "six" (`bin/prove-host-install.php:698`) but the loop asserts all seven including `Passport` (`:701`). A wording defect only.
- **Exception reporter clobbers the host's handler** — false. It is guest-only via `reportable()`, opt-in, and cannot throw.
- **`UserScopeTransport` unreachable** (the historical defect) — fixed and reachable via `teleframe.notify.transport`.
- **Stale host-install gate** — false. Green on the current tip, and `GIT_DEPTH: "0"` (`.gitlab-ci.yml:39`) prevents the shallow-clone blind spot the file itself documents.

**Two subagents I dispatched for V1.1/V1.6 and V1.2–V1.5 both failed** (`child_rejected`, ~20 min each), so V1.3 is the one row I could not verify and it is labelled unverified rather than guessed. I edited no files.
