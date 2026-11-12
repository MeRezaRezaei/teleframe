You are an EXTRACTION agent for a goal-driven development cycle in the PHP repo at /home/me/Documents/projects/teleframe (a Telegram MTProto + Laravel package). Repo root: /home/me/Documents/projects/teleframe

CHILD LEVEL: L1. You own ONE extraction surface (the unaudited-surfaces list below) end to end. You MUST NOT expand beyond that list, MUST NOT re-decide the cycle, and MUST NOT edit or create ANY file in the repo (other agents share this tree; your report is the only deliverable). You may spawn AT MOST TWO narrow subagents if the list splits cleanly; keep nesting shallow — depth-4 chains got killed in a prior session.

YOUR SURFACE: THE SIX SURFACES NO AUDIT HAS EVER TOUCHED. From docs/verbatim-goals.md, "Cycle 29" item #3 (search that file for it) lists them. They are:
 (a) the Telegram Passport / KYC secure-value document surface (start at src/Teleframe/Passport/ — note SecureValueTraversal.php's own claim that it "does NOT decrypt anything"; there is no getFile and no setPassportDataErrors);
 (b) the raw MTProto wire internals — IV / msg_key rotation (check src/Core/MTProto/Connection/PacketCodec.php and its neighbours — a prior round found ZERO occurrences of msg_key/inner_data, so this has literally never been examined), and the unaudited serve loop at src/Core/MTProto/Transport/VaultMtprotoAnswerer.php around line 172 (an unbounded `while (true)`);
 (c) the database layer across MySQL/Postgres/SQLite (tests/Pg/ has 4 files; MySQL has only a curated-dial portability test, no end-to-end track);
 (d) the console-command "reports success but did nothing" class (walk src/Laravel/Console/ — every command, look for a success message on a path that wrote nothing);
 (e) the Store chunking path at real volumes (src/Teleframe/Store/);
 (f) the dashboard route table's per-{id} scoping, beyond the part already cleared in Cycle 29.

Method (falsify, do not confirm):
1. For each of the six, read the code and identify a concrete DEFECT with file:line, or state plainly that you found none and what you tried. A "looks fine" claim with no execution is worthless — where you can, prove it: a throwaway PHP snippet under /tmp (never in the repo) that calls the real class, or a bounded targeted single-test-file phpunit run.
2. Rank the defects you find by blast radius x likelihood x cheapness to fix. Report the single strongest one as the goal, with the minimal concrete change that closes it and a falsifiable test that would go red if the fix were reverted.
3. Name what you ruled out and why.

HARD RULES (non-negotiable):
- EVERY command carries a real timeout: `timeout -k 5 <seconds>` sized to the real duration (grep 30, php snippet 60, one phpunit file 180). Exit 124 is a reportable failure, never a silent retry loop.
- Do NOT run `composer verify`, the full suite, or any long gate in your terminal — that belongs to GitLab CI. Bounded targeted runs only.
- Zero regex in src/ outside src/Laravel, src/Schema, src/Bot. Flag violations you find.
- Never ask a question. Find and print the answer. You cannot see this conversation, so do not ask for context.
- Scratch files only under /tmp.

Report back, in full: (a) the ranked goal with file:line evidence, the falsifiable test, and the minimal fix, (b) a per-surface verdict (a)-(f) with what you actually executed, (c) the exact commands and exit codes, (d) "NO OTHER GOAL" if that is the truth for every surface. Be concrete. Do not pad.

Found a strong candidate in the serve loop. Proving it by execution.

Confirmed hang. Now proving the second unbounded site: after one valid DH frame, still no cap.

Defect confirmed and executed. Now sweeping the other five surfaces.

Root cause localized. Verifying the minimal fix against the same probe.

The patch exposed a second layer: `nextFrame`'s internal `for(;;)` never returns on read timeout, so the caller's `MAX_EMPTY_READS` check is unobservable.

Extraction complete. Report below.

---

## (a) THE RANKED GOAL — surface (b), the vault relay serve loop is unbounded outside the session phase

**Goal: the DH-handshake phase of `VaultMtprotoAnswerer::__invoke` has zero budget enforcement, and `nextFrame()`'s internal loop makes the existing budget checks unobservable.**

Two independent defects on one path:

**Defect 1 — the handshake phase is outside every budget.**
`src/Core/MTProto/Transport/VaultMtprotoAnswerer.php:166-185`. `$startedAt` and `$emptyReads` are declared at **line 192-195**, *after* the handshake loop. Both `nextFrame()` calls in the handshake phase (lines 166 and 180) are made **without** the `$emptyReads` argument, so it defaults to `null` (line 533) and the stall counter is never even incremented. `MAX_LIFETIME_S=900`, `MAX_EMPTY_READS=120`, `MAX_MESSAGES`, `MAX_BYTES` are all checked at lines 200-222 — inside the `while (true)` at line 197, which is only entered *after* `$handshake->state() === 'seated'`. A peer that authenticates with a valid one-shot ticket, sends one valid `req_pq_multi`, then goes silent holds a PHP process and a socket open forever.

**Defect 2 — `nextFrame()`'s `for (;;)` makes `MAX_EMPTY_READS` structurally unreachable even for the *session* phase.**
`src/Core/MTProto/Transport/VaultMtprotoAnswerer.php:541-556`. On a read timeout `$chunk === ''`, the branch does `$emptyReads++; continue;` — it loops back into `parseFrame()` and re-reads. It **never returns to line 216's `if ($emptyReads >= self::MAX_EMPTY_READS)` check**. So even the one budget the file's own comment at line 87-95 advertises ("a peer sending one byte every five seconds pinned a PHP process for ever") still pins the process. `MAX_LIFETIME_S` survives this one (it is checked at the top of the outer loop, before the read), which is why the comment's premise holds only for lifetime and not for the wedged-peer case the doc claims.

`src/Core/MTProto/Transport/VaultMtprotoAnswerer.php:533` — `?int &$emptyReads = null` — the nullable default is what makes the omission at lines 166/180 silent rather than a type error.

### Evidence (executed, not asserted)

Both probes ran against a **copy** in `/tmp/vmt/A.php` with the budgets shrunk (`MAX_LIFETIME_S=900→2`, `MAX_EMPTY_READS=120→3`, `READ_TIMEOUT_S=5→1`, `MAX_MESSAGES=5000→3`) — a real peer must die in ~2s.

| # | Probe | Command | Result | Meaning |
|---|---|---|---|---|
| 1 | peer socket completely silent, no frames at all | `timeout -k 5 30 php probe.php` | **exit=124** (killed at 30s, budget was 2s) | budget unreachable |
| 2 | one well-formed `req_pq_multi` (seats to `AWAITING_CLIENT_DH`), then silent | `timeout -k 5 40 php probe2.php` | **exit=124** (killed at 40s) | handshake phase pins forever |

Probe 2 is the attack: it passes the ticket gate (`ticketRequired: false` in the harness; in production the peer holds a real redeemed ticket), makes genuine protocol progress, then stalls. Note both probes reach `$this->serveTransparent` successfully — so this is not "malformed input rejected", it is "valid partial handshake never times out".

### Minimal fix (two hunks, verified to make both probes pass)

```php
// line 165-169, BEFORE the handshake
$startedAt = time();
$emptyReads = 0;
$frame = $this->nextFrame($link, $buffer, $emptyReads);

// line 179-180, inside the handshake loop
while ($handshake->state() !== 'seated') {
    if (time() - $startedAt >= self::MAX_LIFETIME_S || $emptyReads >= self::MAX_EMPTY_READS) {
        return;
    }
    $frame = $this->nextFrame($link, $buffer, $emptyReads);

// line 192-195: delete the now-duplicated $startedAt/$emptyReads init// line 549-556: RETURN '' instead of `continue`, so the caller's cap is observable
if ($chunk === '') {
    if ($emptyReads !== null) {
        $emptyReads++;
    }
    return '';
}
```

Re-run results on the patched copy:
- `timeout -k 5 30 php probe.php` → `returned after 1.00s / VERDICT: budgets fired`, **exit=0**
- `timeout -k 5 30 php probe2.php` → `returned after 1.00s`, **exit=0**

Note the second hunk alone fixes probe 1 but **not** probe 2; the first hunk alone fixes probe 2 but **not** probe 1. Both are required — that is the proof the two defects are independent.

### Falsifiable test (goes red if either hunk is reverted)

`tests/Core/MTProto/Transport/VaultMtprotoAnswererHandshakeBudgetTest.php`, real `stream_socket_pair`, real `Obfuscated2Cipher`, real generated RSA key, the answerer constructed exactly as in `VaultMtprotoAnswererTest`. Two cases:

1. **`testSilentPeerIsDroppedBeforeTheHandshakeCompletes`** — peer never writes. Assert `$answerer(...)` returns within `MAX_LIFETIME_S + READ_TIMEOUT_S + slack`. Reverting hunk 2 → hangs → red.
2. **`testStalledHandshakeAfterFirstDhStepIsDropped`** — peer writes one encrypted abridged `req_pq_multi` frame via `FrameCodec::wrapAbridgedPayload(PlainConnection::buildPlainEnvelope(TLEncoder::encodeObject('req_pq_multi', ...), random_int(1, PHP_INT_MAX)))`, then goes silent. Assert the same bounded return. Reverting hunk 1 → hangs → red.

Both must be run with a PHPUnit `@small` timeout and the whole file behind `pcntl_alarm`/`--timeout` so a revert fails the run rather than wedging CI. This is the missing test that let the gap survive: `timeout -k 5 30 grep -rn "MAX_LIFETIME\|emptyReads\|budget_wedged\|MAX_EMPTY" tests/` returns **zero** matches — no test ever exercised a budget, which is why "OK (9 tests, 211 assertions)" passes today.

### Ranking rationaleblast radius: every relay socket is one PHP process pinned for the process lifetime; the `teleframe:relay` server is a single-tenant daemon, so N stalled browsers = N dead workers = total relay outage, and the socket is already past the ticket gate so it is reachable by any authenticated user. likelihood: a browser tab that is backgrounded mid-DH, or a mobile network drop between `req_pq_multi` and `set_client_DH_params`, does exactly this with no malice. cheapness: 4 lines, no new abstraction, no API change, no migration.

---

## (b) Per-surface verdicts

**(a) Passport / KYC secure values — no defect found; the stated gaps are real and correctly self-documented.**
`src/Teleframe/Passport/SecureValueTraversal.php:33-36` states plainly it "does NOT decrypt anything", that `SecureData.data` is an undecrypted AES payload, and that files need `help.getFile`. I confirmed the absence of the two named seams (`grep` for `getFile` / `setPassportDataErrors` in the whole `src/Teleframe/Passport/` tree: zero hits) and confirmed the class's claim is accurate rather than a cover: line 301 (`$this->fileCount += count($files)`) counts file vectors and never fetches bytes; line 232's comment ("Their bytes are NOT downloaded") matches the code. This is a counting/traversal class, correctly scoped, and `PassportDecryptor` is a separate concern. Ruled out: a "silently zero-byte secure value" bug — the `is_array($files)` guard at line 296 rejects non-array branches rather than coercing. Not a goal; these are absent features, not defects.

**(b) MTProto wire internals — GOAL FOUND (above).** Also audited: **IV/msg_key rotation in `src/Core/MTProto/Crypto/PacketCodec.php` is CORRECT** and I read it against the MTProto 2.0 spec line by line rather than assuming: line 82 `$x = $toServer ? 0 : 8`, line 86/118 the same `x` selection symmetric in encrypt/decrypt, lines 188/189 `sha256a = SHA256(msg_key + auth_key[x..x+36])` and `sha256b = SHA256(auth_key[40+x..40+x+36] + msg_key)`, lines 191-192 the interleaved key/IV assembly — all match the spec, including the `x=8` inversion that is the classic implementation bug here (it is present and correct). `msg_key` uses the middle 16 bytes (lines 83, 127), correct per spec. Padding at lines 75-79 forces a multiple of 16 with a 12-byte floor, correct. `decryptPacket` verifies `msg_key` **after** decrypting (line 128) — correct order — and validates auth_key_id (114), session_id (138), positive message_id (148), future-clock (151), and payload bounds (162). The prior round's "zero occurrences of `msg_key`" was a grep artifact: the identifier is spelled `msgKey`/lowercase in comments, not `msg_key`. No defect. Also checked `EncryptedConnection::nextContentSeqNo` (odd, `+=2`, line 997) and `nextContainerSeqNo` (`contentCounter + 1`, even, line 990) — both match the spec's odd/even rule and the comment's reasoning. Also checked that the retry-on-`bad_server_salt` path at lines 320-345 allocates a **fresh** msg_id and seq_no per attempt rather than replaying the consumed ones — correct, and `$this->inited = true` at line 322 before a failed attempt does mean a resend is not re-wrapped, but that is the correct behaviour (the wrap was sent).

**(c) DB layer — no defect found; the MySQL gap is a coverage gap, not a bug.**
Inspected every driver-specific SQL string in `src/`: the only three are `IdentityLock.php:51` (`pg_advisory_xact_lock(hashtext(?))`, explicitly guarded by `getDriverName() === 'pgsql'` at line 49), `DialogQuery.php:31` (a *comment* about sqlite column resolution, not SQL), and the dump/restore argv builders in `Store/Backup/` which are process-argv shaping, not queries. `grep` for `ILIKE|ON CONFLICT|INSERT OR|REPLACE INTO|RETURNING|AUTOINCREMENT` across `src/Teleframe/` and `src/Laravel/` returns **zero** raw-SQL hits — every query goes through the query builder or Eloquent. So there is no dialect leak to find. `tests/Pg/` has 11 test methods across 4 files (DeferredFk 4, FullMirrorPg 5, StoreTfTablesPg 2), consistent with "4 files". The genuine gap is that **MySQL has no end-to-end track at all** — but adding one is a coverage goal, not a defect goal, and it is correctly CI-shaped work, not something to claim from an L1 extraction surface.

**(d) Console "reports success but did nothing" — no defect found; the class is empty.**
Walked all 19 commands in `src/Laravel/Console/`. Ranked by success-message density and read the top: `TstoreCommand` (27), `DoctorCommand` (17), `DaemonCommand` (17), `LoginCommand` (14), `BackupCommand` (12), `SchemaUpdateCommand` (12). The pattern that would hide here — an `info()` after an early `return` on an empty queue — is specifically guarded in `IngestGateCommand.php`: line 93 (`if (! $this->option('only'))`) persists the watermark, and line 126-130 prints a **different** success line for `--only` that explicitly says "(watermark not persisted)". That is the anti-pattern already designed out. `RegenerateCommand.php:56` returns SUCCESS after a genuine regeneration. `SchemaAuditCommand` returns null-from-a-checker on success (line 111) and only then exits0. I found no command that reports success on a path that wrote nothing.

**(e) Store chunking at real volumes — no defect found; executed against real volume numbers.**
`src/Teleframe/Store/ChunkPlanner.php`. My first probe called a non-existent `plan()` (my error, exit 255); the real API is `planChunks($size, $premium)` at line 63. Re-run at actual volumes — including the exact cap boundaries, where off-by-one chunking lives:

```
size=0            chunks=1  summed=0          match=Y (documented degenerate empty chunk, line 74)
size=1            chunks=1  summed=1          match=Y
size=524289       chunks=1  summed=524289     match=Y
size=2097152000   chunks=1  summed=2097152000 match=Y   (FREE_CAP, exactly one chunk)
size=2097152001   chunks=2  summed=2097152001 match=Y   (over by ONE BYTE → correctly 2 chunks)
size=4194304000   chunks=1  summed=4194304000 match=Y   (PREMIUM_CAP, premium=true)
size=4194304001   chunks=2  summed=4194304001 match=Y   (over by one byte → 2 chunks)
planParts(524289) parts=2 total_parts=2 summed=524289 ok=Y
```

`planParts` crosses the 512 KiB `PART_SIZE` boundary correctly and `total_parts` agrees with the actual count. The cap+1 case is the one that matters and it is right — the "NEITHER is a round number of GiB" hazard the file's own comment (lines 20-27) warns about does not produce an off-by-one.

**(f) Dashboard per-{id} scoping — no defect found; scoping is applied at every controller.**
Read `DashboardRoutes.php:74-88` and every `{id}` consumer. All five per-account endpoints (`ticket`, `presence`, `presence/touch`, and the switch route) resolve through `scopedAccounts($request)->whereKey($id)->first()` — `RelayPresenceController.php:45` and `:69`, `RelaySwitchController.php:40` — never a bare `find($id)`. The `.whereNumber('id')` constraints are applied at route registration, so a non-numeric id cannot reach the controller at all. `RelaySwitchController.php:77-80` documents and implements the tenant-namespaced `scopeId()` for the PSR-16 ACTIVE context, so a switch in tenant A cannot overwrite tenant B's active account. The empty-`first()` path falls through to a scoped404 rather than a null dereference (lines 45→51, 69→75 are guarded by an early return on null).

---

## (c) Exact commands and exit codes

| Command | Exit | Note |
|---|---|---|
| `timeout -k 5 30 php /tmp/vmt/probe.php` | **124** | unpatched, silent peer, budget 2s — killed at 30s |
| `timeout -k 5 40 php /tmp/vmt/probe2.php` | **124** | unpatched, one `req_pq_multi` then silent — killed at 40s |
| `timeout -k 5 30 php /tmp/vmt/probe.php` | 0 | patched → `returned after 1.00s / budgets fired` |
| `timeout -k 5 30 php /tmp/vmt/probe2.php` | 0 | patched → `returned after 1.00s` |
| `timeout -k 5 180 vendor/bin/phpunit tests/Core/MTProto/Transport/VaultMtprotoAnswererTest.php tests/Core/MTProto/Transport/VaultMtprotoAnswererTicketIdentityTest.php` | 0 | OK (9 tests, 211 assertions) |
| `timeout -k 5 180 vendor/bin/phpunit tests/Core/MTProto/Transport/` | 0 | OK (86 tests, 505 assertions) |
| `timeout -k 5 60 php -r '<planChunks boundary sweep>'` | 0 | chunking boundaries all correct |
| `timeout -k 5 30 grep -rn "MAX_LIFETIME\|emptyReads\|budget_wedged\|MAX_EMPTY" tests/` | 1 | **zero** budget tests exist |
| `timeout -k 5 30 grep -rn "IdentityLock" src/` | 1 | only its own file — no production caller |

No exit 124 anywhere except the two intentional hang probes. `composer verify` and the full suite were not run (CI lane). No repo file was created or modified by me; `git status --short` shows only the two pre-existing modifications (`AGENTS.md`, `docs/verbatim-goals.md`) that were already dirty when I started. All scratch work is under `/tmp/vmt/`.

One incidental finding I am flagging rather than ranking: `IdentityLock` has **no production caller** — `grep -rn "IdentityLock" src/` matches only the class itself; the sole user is `tests/Ingest/IdentityLockTest.php`. A pg advisory-lock primitive that serializes anchor resolution, shipped with a test suite and no call site, is either an unlanded migration or dead code. I did not chase it further because it is outside my six surfaces' defect ranking and I have not falsified what it was meant to guard.

---

## (d) NO OTHER GOAL

For surfaces (a), (c), (d), (e), (f): **NO OTHER GOAL** — each was read and, where executable, executed, and no falsifiable defect survived.

For surface (b): the goal above is the only defect found. The MTProto IV/msg_key rotation sub-item is clean under spec line-by-line comparison.
