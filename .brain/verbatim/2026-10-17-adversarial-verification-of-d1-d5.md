TARGETED ROUND-2 RESEARCH — ADVERSARIAL VERIFICATION. Your job is to try to REFUTE round 1's findings, not confirm them. Write ONE file and stop.

TOOL CONSTRAINT — READ CAREFULLY. On this host:
- `firecrawl scrape "<url>" -o .firecrawl/<name>.md` WORKS. Your only reliable tool.
- `firecrawl search` returns "No results found" (empty JSON). `firecrawl developer` returns 404. BOTH BROKEN. DO NOT WASTE TURNS ON THEM.
Scrape only the exact URLs given. If a URL 404s, that is itself a finding — report it.

WHY YOU EXIST: round 1 produced 175 requirements across 4 evidence files written by separate agents, and our own gap analysis turned 5 of them into claims about OUR code. Unverified agent output that gets promoted into a defect report is how a team ships a fix for a bug that was never real. Your job is the falsification pass.

THE FIVE CLAIMS TO ATTACK (read these first — they are in
`/home/codeh/Documents/projects/teleframe/docs/decisions/telegram-side-gap-analysis.md`, section 2):
  D1 UpdateIngestor keys frameless updates on a content hash, so two identical messages overwrite each other.
  D2 src/Teleframe/Bus/UpdateDedup.php is referenced by nothing in src/.
  D3 ReplayDedup is wired into no pipeline, has a 60s TTL against a 24h retention wall, and its config key teleframe.handler.dedup_ttl does not exist.
  D4 CapabilityCheck measures with mb_strlen (codepoints) while the cap is UTF-16 code units.
  D5 The payload content hash is reused as the bus-path forward dedup key in UpdateDispatcher.

FOR EACH, FIND THE STRONGEST CASE THAT IT IS WRONG OR MISLEADING. Specifically hunt for:
- Is the code path actually REACHABLE in production, or is it dead/disabled/unused-by-default? A defect in unreachable code is not a defect in the operator's app.
- Is there a guard ELSEWHERE that already prevents the bad outcome? e.g. a middleware, a facade-level check, a DB constraint, an upsert that is not actually destructive. D1's severity depends on whether tf_updates rows really collide.
- Is the premise itself wrong? Specifically for D4: does Telegram count the 4096 message limit in UTF-16 code units, in characters, or in UTF-8 bytes? Find the authoritative wording. If the limit is actually in CHARACTERS, then mb_strlen is CORRECT and D4 is a false finding — that would be a very important outcome, so test it hard. Note the sibling evidence claims entity offset/length are UTF-16 code units; that is a DIFFERENT field from a message-length cap and must not be conflated.
- Does the docs claim in D3 (that a Laravel coordinator reads the key) describe an INTENTIONAL extension point rather than a broken promise?

METHOD: run the actual commands. Do not reason about the code from its name.
  cd /home/codeh/Documents/projects/teleframe
  grep -rn "UpdateDedup" src/ ; grep -rn "ReplayDedup" src/ ; grep -rn "dedup_ttl" src/ docs/ tests/
  grep -rn "checkText\|checkCaption" src/
  grep -rn "contentIdentity" src/
Read the actual call sites, not just declarations. Also inspect the DB layer for constraints that would make a colliding upsert safe.
SCRAPE for the D4 premise (authoritative wording on the length cap):
  https://core.telegram.org/bots/api
  https://core.telegram.org/api/entities

DELIVERABLE — `/home/codeh/Documents/projects/teleframe/.brain/evidence/2026-10-17-research-adversarial-verification.md`:
For each of D1..D5: VERDICT = UPHELD / WEAKENED / REFUTED, then the evidence that produced it (paste the command and its real output), then what the corrected statement should be. Be specific about severity: a real-but-unreachable bug is not the same as one an operator hits.

Then:
- Any NEW defect the adversarial pass found that round 1 missed.
- An explicit list of round-1 requirements you could NOT verify, so the gap is recorded rather than silently trusted.

RULES: paste real command output, never paraphrase it. If a claim survives your attack, say UPHELD — do not manufacture a refutation to look thorough. But DO report REFUTED if the evidence warrants it; a false finding we caught is worth as much as a true one. Write ONLY your one file; do not touch `.firecrawl/`, do not edit the gap-analysis or sibling evidence files, do not commit.

Reply with only: the verdict for each of D1..D5 on one line, plus any NEW defect you found.

I'll start by reading the gap analysis claims, then attack each one with real commands.

Now let me read the actual code for D1.

Big signal already on D3 (line 108 constructs ReplayDedup). Let me dig into reachability for D1 and read the dispatchers.

Now reading the dispatchers and ingest entry points.

Now checking `updateId()`, the dispatch terminal, and the Laravel wiring for D3/D5.

Now the decisive question for D5: what array does the bus path actually carry?

**Decisive finding on D5.** The bus path hands `['_'] => ctor` with `ts = null`. Let me prove the consequence by execution.

**D4's premise is refuted by the docs.** Let me confirm the caption wording and fix the D5 proof.

Now proving the starvation survives ReplayDedup's 60s TTL, and checking D1/D4 reachability.

Two final verifications before writing: the tautology claim, and the exact bus-entry shape.

Evidence gathered. Writing the deliverable.

Only my one file written; nothing committed; `.firecrawl/`, the gap analysis, and the sibling evidence files untouched.

**D1 — WEAKENED** (reachable, but "two identical messages" isn't byte-identical payloads; proven no collision for distinct messages; replaced a strictly worse constant key; pinned by 6 passing tests)
**D2 — WEAKENED** (grep true, but already adjudicated "DELETE" — and wiring it is judged *harmful* per `.brain/verbatim-goals.md:3502`)
**D3 — SPLIT** ("unwired" **REFUTED**: wired unconditionally at `UpdateDispatcher.php:108`; config key absent **UPHELD** —60s is the real shipped default; TTL argument true of the default only)
**D4 — REFUTED** (false premise: Bot API says "1-4096 **characters**"; the UTF-16 rule is scoped to entity offset/length only. Root cause is round 1's own R42)
**D5 — UPHELD and badly understated** (not "identical messages suppressed" — **500 bus dispatches → handler ran1 time**, via two independent constant-key mechanisms)

**NEW defects:**
- **NEW-1 CRITICAL** — bus-path handler mass-drop: `IngestConsumer.php:583` hands `['_'] => ctor` and `HandlerSink.php:24` drops `$ts`, so `updateId()` is a per-(account, constructor) constant. Measured 499/500 dropped by ReplayDedup, and **still** 499/500 with ReplayDedup neutralised, so `forwardKey()` is an independent second dropper. No guard exists on the bus branch (the escape hatch is `source === 'event'` only). This is larger than any of the five claims.
- **NEW-2** — `ReplayDedupTest`/`FakeDispatcher` feed a full payload + `ts`, a shape production never produces; that disagreement is what hid NEW-1 behind a green suite.
- **NEW-3** — `contentIdentity()`'s docblock claims the frameless path is reachable only via a producer that "can re-deliver" — false, `Teleframe::ingest()`/`Teleclient::ingest()` are public and frame-less.
- **NEW-4** — round 1's §0 table sums to 158, not the175 it claims, and omits two untriaged files from the corpus.
- **NEW-5** — same-constructor hash collision remains an unguarded documented residual.

Withdraw the §6 recommendation: D4 is not the first repair, NEW-1 is.
