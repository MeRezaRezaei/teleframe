You are auditing requirement V1.4 of a Telegram/Laravel package repository. Your job is a READ-ONLY falsifying audit with per-sub-claim verdicts backed by real `file:line` evidence.

## Level contract
You are an L1 agent owning exactly ONE slice (V1.4). Other agents own V1.2, V1.3, V1.5 — do not expand. Do not re-decide what the requirement means; it is quoted below.

## Repository / constraints
- Working directory: `/home/me/Documents/projects/teleframe` (use as cwd).
- STRICTLY READ-ONLY. No create/edit/delete in the repo. No commits, no pushes, no `git add`. Scratch in `/tmp` only if unavoidable.
- Do NOT read or print `.env` or any real Telegram session string / credential.
- EVERY command wrapped: `timeout -k 5 <secs> <cmd>`. Greps/finds 30s, `php -l` 20s, one PHPUnit file 180s, long PHP scripts 120s. Exit 124 is a NAMED FAILURE to report, never a silent retry.
- DO NOT run `composer verify`. DO NOT run full PHPUnit. Targeted single-file tests, `php -l`, greps, counts only.
- Never ask the user anything. Investigate and print findings.
- Do NOT dump `src/Schema/schema/methods-mtproto.json` or other huge generated JSON in full. Use `php -r` / `jq`-style counts with timeouts, and targeted greps. Never dump `graphify-out/` cache AST.

## The verbatim requirement you are auditing
From `docs/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md`, lines 62-63 (V1.4). Read that file yourself to confirm exact wording, then audit against it.

Sub-claims to verify or falsify, one verdict each:
1. There exists an explicit enumeration/classification of MTProto methods that CANNOT be dialled (not constructible/sendable as a request) or cannot be serialised, and the classification is real (derived from code) rather than a hand-written list in prose.
2. The surrounding prose/assertions state SPECIFIC COUNTS of those methods, and those counts MATCH what the code actually produces.
3. A drift guard exists that FAILS when the real classification diverges from the stated counts/prose — i.e. a test or gate that would actually fail, not a comment.

## What to do
1. Locate the mechanism: `src/Schema/`, `src/Core/Methods/`, `bin/` scripts (e.g. a generator, an audit, a count tool), `src/Core/Schema/SchemaDiffer.php`, and any artisan command like `teleframe:schema-audit` / `teleframe:schema-update` / `teleframe:regenerate`.
2. Find the actual implementation of the dialable/serialisable classification. Read it. Then INDEPENDENTLY RE-DERIVE the count with your own bounded `php -r` one-liner over the schema, and compare. Report BOTH numbers side by side.
3. For sub-claim 2, find EVERY place the count appears in prose: `docs/`, `docs/verbatim/` (do NOT modify these), `AGENTS.md`, `README*`, `src/Schema/skills/**`, generated doc comments, test names/assertions, phpstan baseline. Quote each with `file:line`. Then check each quoted number against the independently re-derived number and report agreement/disagreement per site.
4. For sub-claim 3, locate the drift guard (a PHPUnit test asserting the count, or a gate). PROVE it can actually fail: read the assertion, and if feasible prove it by reasoning about what value it compares against (do NOT edit the repo to make it fail). If there is NO guard, that is an ABSENT verdict and a strong finding.
5. Report the real numbers: how many methods total, how many non-dialable, how many non-serialisable, and how those decompose (e.g. type-only constructors, `!X` flags, server-return-only types).
6. Run, with timeouts, targeted checks and report real output: `php -l` on the classification code; the single drift-guard PHPUnit FILE (180s) if it needs no credentials; the audit command `php artisan teleframe:schema-audit` (120s) if it boots without credentials — if it cannot boot, say exactly what blocked it and do not fake output.
7. Actively hunt for the STRONGEST defect in this slice: something that LOOKS shipped (e.g. a guard that exists but is skipped, or a count that is stale by one, or a classification that is hardcoded) but is dead or wrong in day-one use. Rank by blast radius × likelihood × cheapness to explain. For your best candidate give: the verbatim claim it contradicts (quote it), the day-one third-party impact, the minimal change that would fix it, and a falsifiable test that would prove it wrong today.

## What to return (compact and factual)
- A table: sub-claim → verdict → `file:line` evidence (or negative grep).
- The independent re-derivation: the exact `php -r` command, its output, and the classification method's own output, side by side.
- A list of every prose site stating a count: `file:line`, quoted sentence, and whether the number AGREES or DISAGREES with the re-derived number.
- The drift-guard verdict and your proof that it can (or cannot) fail.
- Exact commands run, exit codes, key output lines.
- Your single strongest defect candidate with the 4 required attributes.
- 2-3 ruled-out alternatives with proofs.
- Anything unverifiable and exactly why.

I'll start by confirming the verbatim requirement text.

## V1.4 audit — verdicts

Verbatim confirmed at `docs/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md:62-63`:
> "the final is this app must be able to do whatever telegram activity needed / using mtproto call both for user and bot"

| # | Sub-claim | Verdict | Evidence |
|---|---|---|---|
| 1 | Explicit enumeration/classification of non-dialable / non-serialisable methods, code-derived not prose | **CONFIRMED** | `src/Schema/WireSchemaCoverage.php:174` (`classify()`), `:214` (`reason()`), `:277` (`isEncodable()`); index built by parsing `.tl` at `:336-449`; aggregation `src/Core/Schema/MethodRegistry.php:157-176`. Guard also re-derives independently: `tests/Schema/CatalogueBoundaryIsEnforcedTest.php:228` + `tests/Schema/Support/EncodableBoundary.php` |
| 2 | Prose states specific counts AND they match code | **CONFIRMED (counts all agree)** | sites table below; re-derived 823/787/36/34/11/23/2/9/8/3/3 |
| 3 | Drift guard that would actually fail | **CONFIRMED, and empirically proven able to fail** | ran the file: OK (11 tests, 110 assertions), exit 0; probe below shows offenders produce non-empty `$offenders` → `assertSame([], $offenders)` fails |

## Independent re-derivation vs the classifier

My own parser (string funcs only, `src/Schema/schema/sources/*.tl`, applying the same admissibility rules — `---functions---` only, skip `//`, skip `---`, skip id-less and `{`-bearing lines in mirrors):

```
catalogue=823 mirror_index=2442 callable=787 unsupported=36 {"envelope":11,"not-in-wire-mirror":23,"service":2}
by ns: {"auth":3,"communities":9,"destroy_auth_key":1,"ephemeral":8, …11 envelopes…, "messages":3,"req_pq":1}
service: req_pq,destroy_auth_key
```

Production classifier (`MethodRegistry::unsupportedMethods()` + `WireSchemaCoverage::classify()`):
```
unsupported=36
not-in-wire-mirror=23: auth.finishFirebasePnvLogin, auth.firebasePnvSignUp, auth.initFirebasePnvLogin, communities.create, communities.getJoinedCommunities, communities.getParticipantJoinedChats, communities.getPeerLinkRequests, communities.toggleAllPeerLinkRequestApproval, communities.toggleCommunityCollapsedInDialogs, communities.toggleParticipantBanned, communities.togglePeerLink, communities.togglePeerLinkRequestApproval, ephemeral.deleteAllWelcomeMessages, ephemeral.deleteMessage, ephemeral.deleteWelcomeMessage, ephemeral.editMessage, ephemeral.getCallbackAnswer, ephemeral.getWelcomeMessages, ephemeral.reportMessage, ephemeral.sendMessage, messages.composeRichMessageWithAI, messages.requestChatJoinWebView, messages.translateRichMessage
service=2: destroy_auth_key, req_pq
envelope=11: initConnection, invokeAfterMsg, invokeAfterMsgs, invokeWithApnsSecret, invokeWithBusinessConnection, invokeWithGooglePlayIntegrity, invokeWithLayer, invokeWithMessagesRange, invokeWithReCaptcha, invokeWithTakeout, invokeWithoutUpdates
total catalogue=1008   (823 mtproto + 185 botapi)
dial-unsupported=36 not-serialisable=34 serialisable-despite=2: initConnection(registered), invokeWithLayer(registered)
callable-but-unserialisable=0
```

**Side by side: 823 / 787 / 36 / 34 / 11 / 23 / 2 / 9 / 8 / 3 / 3 — exact agreement, name-for-name.**

Decomposition:
- Total catalogue **823** mtproto + **185** Bot API = 1008 names.
- Not dial-by-name: **36** = 11 `{X:Type}` envelopes + 23 layer-229-only (`communities.*` 9, `ephemeral.*` 8, `auth.*FirebasePnv*` 3, `messages.*` 3) + 2 handshake service (`req_pq`, `destroy_auth_key`).
- Not serialisable: **34** (36 minus the two client-built envelopes `invokeWithLayer`, `initConnection`, which really are registered).
- `!X` bound variables: the sole reason the 11 envelopes are undialable (`sources/api.tl:2278-2287`).
- No type-only constructors leak in: `catalogueIndex()` reads only `---functions---` (`:409-432`).

## Every prose site stating a count (re-derived = 823/787/36/34/11/23/2/9/8/3/3)

| file:line | quote | verdict |
|---|---|---|
| `docs/user-client.md:128` | "dialable by a host** (787 mtproto + 185 bot-http)" | AGREES |
| `docs/user-client.md:130` | "`823 − 34`, the *encodable* question" | AGREES |
| `docs/user-client.md:212` | "**36 of the 823 catalogued mtproto methods are not callable by a host" | AGREES |
| `docs/user-client.md:224-225` | "**36 cannot be dialled by name**, **34 cannot be serialised at all**" | AGREES |
| `docs/user-client.md:227` | "**1. `not-in-wire-mirror` — 23 methods.**" | AGREES |
| `docs/user-client.md:238` | "**2. `envelope` — 11 methods.**" | AGREES |
| `docs/user-client.md:250` | "**3. `service` — 2 methods.**" | AGREES |
| `README.md:146` | "**823 MTProto** and **185 Bot API** methods" | AGREES |
| `AGENTS.md` | no boundary count (grep negative) | n/a |
| `src/Schema/WireSchemaCoverage.php:72` | "the two agree on all 823 methods" | AGREES |
| `src/Core/Methods/Methods.php:194-202` | "23 … 11 … 2 … 34 methods that cannot be SERIALISED" | AGREES |
| `src/Core/Methods/Methods.php:122-128` | "34 … Those 34 are the 23 layer-gap methods (9 `communities.*`, 8 `ephemeral.*`…" | AGREES |
| `src/Core/MTProto/Client.php:206` | "the 34 mtproto entries with no signature" | AGREES |
| `src/Schema/schema/methods-mtproto.json` `wire` block | `callable_count:787, unsupported_count:36, envelope_count:11, mirror_layer:227` | AGREES |
| `src/Core/Schema/MethodRegistry.php:42` | "what let 34 methods be advertised" | AGREES |
| `docs/superpowers/plans/2026-08-28-…:5` | "carries **823 methods, 0 skipped**" | AGREES |
| phpstan baseline | none (`phpstan.neon.dist`, no counts) | n/a |

## Drift-guard verdict + proof it can fail

`tests/Schema/CatalogueBoundaryIsEnforcedTest.php` — three independent layers: independent re-derivation vs production (`:228`), exact counts + family sizes + frozen names (`:259,:296,:327,:546-573`), and a **prose sweep** over `PROSE_SOURCES` (`:191-198`) asserting every integer on a claim line is in the supported set (`:456`).

Proof it can fail — I reflected the private `supportedNumbers()`/`boundaryLines()`/`numbersIn()` and fed them throwaway lines in `/tmp` (repo untouched):
```
supportedNumbers = [1, 2, 3, 8, 9, 11, 23, 34, 36, 185, 227, 229, 823, 972, 1008]
baseline 36 (current truth)      offenders=[]     -> passes
drift 37 (total off by one)       offenders=[37]   -> WOULD FAIL
drift in family 24 vs 11         offenders=[24]   -> WOULD FAIL
```
No exemptions: `KNOWN_PROSE_DISAGREEMENTS = []` (`:180`) and its emptiness is itself asserted (`:498-512`).

## Strongest defect candidate

**`CLAIM_MARKERS` (`:201-210`) is too narrow, so 25 count-bearing prose lines are silently outside the number sweep — including the two sentences that carry the entire 36-vs-34 distinction.**

- Contradicted claim — the guard's own doc: `:178` "boundary sentence in PROSE_SOURCES is now checked, with no exemptions", and `:303-305` failure text "sweep every sentence listed in PROSE_SOURCES". Markers are `'cannot be called'`, `'not callable'`, `'envelope'`, `'wire mirror'`, `'catalogued'` — US spellings and narrow phrases. The prose actually uses British forms: `docs/user-client.md:224` "**36 cannot be dialled by name**, **34 cannot be serialised at all**" contains **no marker** → not scanned. Empirically confirmed by scanning the real files:
  ```
  == AGENTS.md: 0 scanned lines
  == README.md: 0 scanned lines
     NOT-SCANNED README.md:146
 NOT-SCANNED docs/user-client.md:128,130,213,219,224,225,267,271
     NOT-SCANNED src/Schema/WireSchemaCoverage.php:72
     NOT-SCANNED src/Core/Methods/Methods.php:122,124,128,131,132,138,195,196,197,199,202,209
     NOT-SCANNED src/Core/Schema/MethodRegistry.php:42
  ```
- Aggravating: the anchor test pins `'src/Core/Methods/Methods.php' => ['36 catalogued methods have none']` (`:475`) — but that string is the **historical falsehood being corrected** at `Methods.php:194` (`once said "36 catalogued methods have none" — which is false`). So the one substring anchor guarding Methods.php pins a quote of the wrong claim, and the live 34/36 sentences (`:196-202`) are unprotected.
- Day-one impact: `composer verify` runs green while `docs/user-client.md:224` and `Methods.php:196-202` — the only prose a host reads to learn that36 ≠ 34 — rot on the next `teleframe:schema-update`. That is the exact "prose quietly disagrees with code" failure this test file says it prevents.
- Minimal fix: add `'dialed'`, `'dial'`, `'dialled'`, `'serialis'`, `'serializ'`, `'encodable'`, `'reachab'` to `CLAIM_MARKERS`, and change the `Methods.php` anchor to a live sentence (e.g. `'34 methods that cannot be SERIALISED'`).
- Falsifiable test proving it wrong today: add `test_every_boundary_number_in_prose_is_on_a_scanned_line` that greps `PROSE_SOURCES` for `\b(823|787|185|36|34|23|11)\b` and asserts `in_array($lineNo, $scannedNos)`. It fails today on the 25 lines listed above. (I reproduced exactly this with the reflection probe; `/tmp/v14scan.php` output.)

## Ruled out1. **"The classification is a hand-written prose list."** Falsified: every verdict is read out of committed `.tl` files (`WireSchemaCoverage.php:336-449`); the test re-derives the three families by an independent implementation (`EncodableBoundary`) and diffs by name (`:228-251`); `MethodRegistry::unsupportedMap()` (`:157-176`) only consumes `reason()`. No literal list feeds production.
2. **"The guard is skipped / disabled / exempted."** Falsified: `vendor/bin/phpunit tests/Schema/CatalogueBoundaryIsEnforcedTest.php` → `OK (11 tests, 110 assertions)`, exit 0, no skip markers; `KNOWN_PROSE_DISAGREEMENTS` empty and asserted empty; the /tmp probe shows the prose scanner produces a non-empty offender list → `assertSame([], …)` would fail.
3. **"The counts are stale by one / wrong."** Falsified: my independent parse reproduces 823 catalogue, 787 callable, 36 unsupported, 34 unserialisable, 11/23/2 families and the 9/8/3/3 namespace split exactly, name-for-name against `MethodRegistry::unsupportedMethods()`.
4. **"Runtime doesn't use the classification."** Falsified: `Client::assertEncodable()` (`src/Core/MTProto/Client.php:212`) asks `MethodRegistry::unsupportedReason()` first (`:230`) before falling back to the packaging message, and is called at `:275` and `:366`.

## Commands run (all bounded)

| command | exit | key output |
|---|---|---|
| `timeout -k 5 180 vendor/bin/phpunit tests/Schema/CatalogueBoundaryIsEncodableTest.php` → actually `CatalogueBoundaryIsEnforcedTest.php` | 0 | `OK (11 tests, 110 assertions)` |
| `timeout -k 5 180 vendor/bin/phpunit tests/Schema/SchemaAuditCoverageTest.php` | 0 | `OK (6 tests, 23 assertions)` |
| `timeout -k 5 120 php artisan teleframe:schema-audit` | 1 | **`Could not open input file: artisan`** — no output fabricated |
| `timeout -k 5 20 php -l src/Schema/WireSchemaCoverage.php` / `Client.php` | 0 | no syntax errors |
| `timeout -k 5 120 php -r '<independent .tl parse>'` | 0 | `catalogue=823 … unsupported=36 {"envelope":11,"not-in-wire-mirror":23,"service":2}` |
| `timeout -k 5 120 php /tmp/v14guard.php` (reflection probe) | 0 | `drift 37 … offenders=[37] -> WOULD FAIL` |
| `timeout -k 5 120 php /tmp/v14scan.php` (marker-coverage scan) | 0 | 25 NOT-SCANNED lines |

Read-only confirmed: `git status --short` shows only pre-existing modifications from other agents (AGENTS.md, VaultMtprotoAnswerer, UpdateDispatcher, UpdateIngestor, DispatcherTest + 2 untracked tests); I wrote nothing in the repo, scratch confined to `/tmp`. No `.env` or session string read.

## Unverifiable

- **`teleframe:schema-audit` real output** — blocked: this repo is a package, no `artisan` binary at root, so the console command cannot be booted here. Its coverage is instead verified indirectly by `SchemaAuditCoverageTest` (6 tests / 23 assertions, exit 0), which exercises the command and asserts the three family labels appear in its output (`tests/Schema/SchemaAuditCoverageTest.php:47-49,63-65,125,139`).
- **Whether a future `teleframe:schema-update` regenerates the `.tl` sources** — out of scope; the guards read whatever is committed.
- **Minor latent gap (not counted as the defect):** the generator writes `wire.envelope_count` (`bin/generate-method-schema.php:195`) and it is correct today (11), but no test asserts it — only `callable_count` and `unsupported_count` are pinned (`CatalogueBoundaryIsEnforcedTest.php:282-283`).
