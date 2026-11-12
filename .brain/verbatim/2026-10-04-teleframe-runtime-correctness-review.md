You are an **IMPLEMENTATION-CORRECTNESS** reviewer for /home/me/Documents/projects/teleframe. Two prior review axes already ran and covered (1) coding standards/conventions and (2) spec fidelity. **Neither axis checked whether the code actually does what it claims at runtime.** That is your job, and only yours.

Diff under review: `git diff 85b2682c...HEAD` (76 files, +12486). HEAD is `ebb479e2`. Baseline suite is green (4037 tests / 44549 assertions / 0 failures; phpstan level 5 clean), so you are looking for defects that a green suite does NOT catch.

## Four specific correctness risks to investigate

**1. The peer-pair transposition hazard (highest priority).** Telegram peer scope travels as two adjacent nullable ints through several sibling APIs in the same package, and the argument ORDER is inconsistent between them:
- `src/Teleframe/Ingest/SafeDelete.php:180` — `deleteMessages(int $accountId, array $messageIds, ?int $peerId = null, ?int $peerType = null)` — **id-then-type**
- `src/Teleframe/Ingest/Queries/MessageSearchQuery.php:109` — `search(int $accountId, string $query, ?int $peerId = null, ?int $peerType = null, int $limit = 50)` — **id-then-type**
- `src/Teleframe/Ingest/MessageSearchIndexer.php:381` — `forgetMany(int $accountId, array $messageIds, ?int $peerType = null, ?int $peerId = null)` — **type-then-id**
- `src/Teleframe/Ingest/Queries/MessageQuery.php:37` — `forPeer(int $peerId, ?int $peerType = null)` — id-then-type

Both known production call sites currently pass positionally and correctly (`SafeDelete.php:238`, `UpdateIngestor.php:716`). I have already checked that the null case WIDENS deliberately and is documented. **So do not re-report the null-widening design as a bug.**

What I want you to determine: is there ANY path — including tests, the bus, the daemon, the backfill, `IngestConsumer`, the `Events/MessagesDeleted` consumer, or an event listener — where a peer pair is passed in the wrong order, or where the two are derived from different sources and could disagree? Specifically check whether `SafeDelete.php:238`'s `$peerType, $peerId` and `UpdateIngestor.php:716`'s `$peerId, $peerType` are both genuinely correct against their callees' parameter order, and whether any *new* call site added in this diff gets it wrong. A swap of two non-null ints would silently narrow a delete to the WRONG peer (under-delete of the intended peer plus deletion of another peer's rows) — the class of defect this whole branch exists to remove. Say clearly whether a live bug exists.

**2. Unverified figures propagated as fact.** The figures `165,312,562`, `80.98%`, `136 dialogs`, `38,826,515`, `38,826,516` and `204,138,975` appear in ~9 locations added by this diff, including the binding spec `docs/superpowers/specs/2026-09-11-telegram-mirror-schema-nf5-design.md:150`, which heads them *"Why peer-scoped, measured not assumed"*. I have confirmed the arithmetic is internally inconsistent: 204,138,975 − 38,826,515 = 165,312,460, not 165,312,562; and `BackfillCommand.php:52-53` states 38,826,516 where the spec states 38,826,515. The project ledger records that these figures **have no artifact in the tree** — they were inherited from the plan brief.
Determine: is there ANY reproducible derivation in the repo (a query, a script, a fixture) that produces these numbers? If not, say so plainly and list every site that states them, distinguishing sites that label them measured from sites that do not. Do NOT try to recompute them from Telegram — that is not possible offline, and the honest finding is that they are unverifiable provenance, not that they are wrong.

**3. A ledger error that changes a completion claim.** The ledger at `.superpowers/sdd/2026-10-02-nf5-mirror-correctness/progress.md:457` lists Phase C group 5 (`tf_bot_infos` + children) as an UNFINISHED deferral, on the reasoning that the flagged `user_id` is "derivable" and therefore not a blocker. A prior reviewer asserts the catalog already carries `key: ['id'], keyFrom: {'id': 'user_id'}` for it, making it delivered. **Verify against `src/Schema/schema/mirror-catalog.json` and the shipped migrations which is true**, then state the consequence: is the ledger wrong, and does the code deliver criterion B ("every table's primary key is Telegram's real identity") for that table or not?

**4. Bucket-enumeration asymmetry — a dropped-clue risk.** The branch's central defect was four clue buckets being computed then discarded. Two sites enumerate them:
- `mergeClueReports()` iterates `TfIngestClue::buckets()` (so a new bucket cannot be forgotten)
- `ingestNestedSources()` in `src/Laravel/MirrorIngesterFactory.php` still names the buckets LITERALLY
Determine whether a bucket added to `TfIngestClue::buckets()` in future would be silently dropped by the second site — i.e. whether the "cannot forget a bucket" guarantee is real or only partial. If it is partial, say exactly which bucket names are duplicated and where the single source of truth should live.

## Rules

- Verify by READING and by RUNNING things. You may run tests, write scratch probes in `/tmp`, and boot the shipped migrations in-memory (see `tests/Store/ShippedStoreSchema.php` for the pattern). You may NOT edit any tracked file.
- **Do not re-report style, conventions, or spec-intent questions** — two other axes own those. Stay on: does the code do what it says, with the values it claims?
- Every finding must cite `file:line` and state whether it is a LIVE BUG or a LATENT HAZARD. Do not inflate a latent hazard into a live bug; that distinction is the most valuable thing you can report.
- If something is fine, say so in one line. Do not manufacture findings.

**Under 500 words.** Report the four items in order, then a one-line verdict: LIVE BUGS FOUND: n.

I'll start by reading the key files for each risk.

Now let me read the exact signatures and call sites.

Now let me find every call site of these four methods across src/ and tests/.

Let me run a runtime probe proving the full delete chain narrows to the correct peer.

Now the empirical swap probe against the shipped schema:

# Implementation-Correctness Review — `85b2682c...HEAD`

## 1. Peer-pair transposition — **NO LIVE BUG**; the hazard is real and silent

All three production call sites verified correct by signature **and** by execution:

| Site | Callee order | Passed | Verdict |
|---|---|---|---|
| `UpdateIngestor.php:716` | `deleteMessages(…, ?peerId, ?peerType)` | `$peerId, $peerType` | correct |
| `SafeDelete.php:238` | `forgetMany(…, ?peerType, ?peerId)` | `$peerType, $peerId` | correct |
| `UpdateIngestor.php:423` | `index(…, int $peerType, int $peerId)` | `$peerType, $peerId` | correct |
| `MessageSearchIndexer.php:474` | internal `$afterPeerType, $afterPeerId` | same | correct |

No other production caller exists: `MessageSearchQuery::search`, `MessageQuery::forPeer`, `MessagesUnion::forPeer` and `MessageSearchIndexer::forget` have **zero** `src/` callers (tests only), and every test passes `peerId:`/`peerType:` by name (`MessageSearchQueryTest.php:94,98`).

I proved the failure mode empirically against the shipped migrations (`tests/Store/ShippedStoreSchema` pattern), seeding user `(2,3)` + channel `(3,2)` with the same message id:

- correct `(id=3,type=2)` → deletes the user row, channel survives
- transposed `(id=2,type=3)` → **
