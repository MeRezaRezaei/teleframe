
---

## D-034 — `main` tracks `origin/main` (GitHub); GitLab is the private/public split

**What was decided.** `main`'s upstream is `origin/main` — `https://github.com/MeRezaRezaei/teleframe.git`
— so a bare `git push` reaches GitHub. `gitlab` (`https://gitlab.pubg-sell.ir/…`) remains the
second remote and receives the same history.

**Why this had to be recorded rather than just fixed.** The branch was tracking `gitlab/main`, so
16 commits of this session pushed to GitLab without complaint while GitHub sat 226 commits behind at
`f8b0e869`. Nothing errors: `git push` succeeds, the reflog is clean, and the gap is invisible until
someone opens the other host. `AGENTS.md` already states the convention — *"CI runs on GitHub
Actions. GitLab is used only to separate the private repository from this public one; it is not a
gate"* — so the rule was written down and the tracking simply did not match it. Upstream tracking is
the thing that makes the convention operative, which is why it is a decision and not a nit.

**Privacy, checked before pushing rather than after.** `.brain/` is TRACKED here and is deliberately
NOT gitignored (`.gitignore:57`: *"` .brain/` IS NOT IGNORED, and that is deliberate"*). Pushing it to
a **public** remote would be a breach of the operator's private methodology.

> **SUPERSEDED IN PART — re-verified 2026-10-13.** This record originally read
> `gh repo view MeRezaRezaei/teleframe --json isPrivate` → `true`. That is now **`false`**: the
> GitHub repo is PUBLIC. The conclusion drawn from it therefore no longer holds, and the remote
> layout has changed with it. What is actually true today, measured:
>
> | remote | host | push URL |
> | --- | --- | --- |
> | `origin` (upstream of `main`) | `gitlab.pubg-sell.ir` | enabled |
> | `public` | `github.com/MeRezaRezaei/teleframe` (**public repo**) | `DISABLED://no-direct-push-to-public` |
> | `gitlab` | `gitlab.pubg-sell.ir` | enabled |
> | `storage` | `github.com/MeRezaRezaei/teleframe-private` | enabled |
>
> So: `main`'s upstream is GitLab, not GitHub, and the GitHub push URL is **deliberately disabled**
> — which is the mechanism that keeps tracked `.brain/` out of a public remote. That mechanism is
> load-bearing and must not be removed. `.brain/` is safe to track *because* GitHub cannot be pushed
> to, not because the repo was private. **A bare `git push origin main` reaches GitLab only; do not
> re-point `origin` at GitHub.**
>
> Corrected rule: run `gh repo view … --json isPrivate` before any push whose target could be
> public, and treat a `false` there as a stop, not a formality.

**What would make this wrong.** If GitLab becomes the primary for code review or releases, the
upstream should move back and this record should be superseded rather than ignored — the invariant to
preserve is that the *primary* remote is the one upstream tracking names, whichever host that is.

---

## D-035 — a lane that pins an already-fixed defect is deleted, not kept as "extra coverage"

**What was decided.** `tests/Schema/ForeignKeyWiringRollsBackOnSqliteTest.php` (356 lines, 5 tests)
was deleted rather than kept. It was written by a lane assigned to an unrelated defect (the
mirror-catalog table count) and asserted that `2026_09_14_299999_create_tf_foreign_keys`'s `down()`
raises on SQLite when dropping foreign keys by name. That defect was already fixed and already
pinned by commit `6603387e` ("fix(migrations): five `down()` paths that could not roll back, with the
tests that pin them"), whose own stated principle is *"THE TESTS ARE THE POINT"* — the fix lands with
its tests, in one commit, so a second test for the same fixed defect is a duplicate by construction.

**The alternatives considered.** (a) Keep it as belt-and-braces coverage. (b) Keep only its
`test_the_constraint_reader_can_see_a_constraint_and_then_not_see_it` control, which is the one
non-obvious assertion. (c) Delete it whole. Chose (c) after measuring: the file cost **48 seconds of
wall time** because it boots the full shipped migration dial **five times** — one boot per test method
— on SQLite, and SQLite is explicitly *not* this repo's integrity gate engine (`AGENTS.md`: *"MySQL is
the integrity gate engine (SQLite cannot prove type-width claims)"*). The reader-control assertion
already exists in the committed suite and is green. Paying 48s of every suite run to re-prove a fixed
defect is a cost with no coverage gain, and a slow gate is a gate that gets skipped.

**Why this is a decision and not a cleanup.** The lane's *in-scope* edit in the same area was correct
and cheap and was kept: `MirrorCatalogShipsInMigrationsTest::catalogTables()` now reads names through
`MirrorCatalog::load()` instead of off the raw JSON keys, because `MirrorCtorSplitter` synthesises
`tf_messages_service` (measured: resolver 40 names, raw JSON 39 keys) and the raw read meant the gate
was silently never asking about the highest-consequence table in the file. That edit costs **0.045s**.
So the rule the lane actually violated is narrow and worth stating: *correctness of an edit does not
excuse a second, out-of-scope artefact attached to it.* Both halves had to be judged separately,
because one of them was right.

**What would make this wrong.** If `2026_09_14_299999_create_tf_foreign_keys`'s `down()` ever regresses
back to the name-only form, this deleted file would have caught it — but `6603387e`'s committed tests
would catch it too, and the regression is also visible to the existing relation-constraint suite, which
is green against the current array-form implementation. The falsifier is concrete: if removing this
file lets a *name-only* `dropForeign()` reintroduce into that migration and no committed test goes
red, this decision was wrong and the file should come back.

---

## D-036 — the full suite is CI's job; an agent verifies its own change and nothing wider

**What was decided.** No agent runs the full automated test suite locally. Not
`composer verify`, not a bare `vendor/bin/phpunit`, and not a whole heavy test
directory. The verification budget for any change is: the narrowest test file
that covers it, phpstan scoped to the package that changed, and the two
whole-tree gates that are genuinely cheap (`bin/standalone-smoke.php`,
`bin/scan-credentials.php`). Full-suite runs belong to GitHub Actions.

**Why this had to be recorded rather than just said.** It was said, and it was
still done. In one session three separate lanes were dispatched to verify work
and each independently decided the responsible thing was to run the whole
suite: a gate lane queued `phpunit tests/Schema`, another queued a bare
`phpunit --do-not-cache-result`, and a final gate lane queued
`phpunit tests/Schema` again. All three ran concurrently, all three sat for
10+ minutes, and none produced a verdict inside the window. The cost was not
just wall time — they held the machine, which is what made the lanes that
*could* have finished look hung. An agent asked to prove a change will reach
for the biggest available command when it has no stated ceiling, because the
bigger command looks more rigorous and the slow one looks identical to the
dead one. The ceiling has to be written down, not assumed.

**The alternatives considered.** (a) "Run tests in CI" as a general principle —
tried, and three lanes ignored it, because a principle without a named command
does not constrain a choice at the moment the choice is made. (b) A time budget
alone ("nothing over 5 minutes") — insufficient on its own, because the fastest
possible full-suite run is still the wrong thing to be running when four lanes
share a machine; the unit of restriction has to be *what you changed*, not *how
long it takes*. (c) Named allowed/denied command shapes, which is what landed in
`AGENTS.md`.

**Why it is a decision and not a preference.** The rule is written into
`AGENTS.md` rather than left in a chat, because `AGENTS.md` is the one file
every agent in this repo loads before touching anything — a rule delivered only
in conversation is a rule the next lane cannot find. It sits at the top of
`## Gates` because that is where an agent looks when deciding what to run, and
it names the specific directories that are not fast (`tests/Ingest`,
`tests/MySql`, `tests/Pg`, `tests/Schema`) so the judgement is not left to a
guess. The cost of getting it wrong is measured: a single 356-line test that
booted the full migration dial once per method added ~48s to every future run of
the suite it lived in, which is what D-035 deleted.

**What would make this wrong.** If the local machine is ever provisioned with
enough resources that the full suite completes inside a couple of minutes
without starving concurrent work, the restriction should be relaxed to "one
full-suite run, never concurrently". If CI turns out to be unreliable enough
that changes can merge unverified for days, then a targeted local full-suite run
becomes worth its cost — and the change to make is in the workflow's reliability,
not in the ban. The invariant worth preserving either way: an agent's
verification cost is proportional to what it changed, and the full suite is
paid for once per change by the machine built to pay for it.

---

## D-037 — GitLab is the upstream; the mirror publishes to GitHub, and `gh` reads the result

**What was decided.** `main`'s upstream is the self-hosted GitLab
(`origin` → `gitlab.pubg-sell.ir`), which holds the private, full-history tree.
GitLab's `publish-public` job exports a sanitised tree, re-gates it against
`bin/public-manifest.txt`, and pushes that to the PUBLIC GitHub repo. GitHub
Actions then runs the full suite there. `storage`
(`github.com/MeRezaRezaei/teleframe-private`) is a third copy — the private
backup — pushed explicitly, not by the pipeline.

The consequence written into `AGENTS.md`: an agent pushes to GitLab and **does
not push to GitHub**, because the `public` remote's push URL is deliberately
`DISABLED://no-direct-push-to-public`. Once the mirror job has succeeded, `gh`
is the tool for following CI. The alternative — an agent pushing to GitHub
itself — was rejected outright, not for policy but for a measured reason: a
direct push ships tracked `.brain/`, and the mirror is the only component that
knows which paths are public.

**Why it is a decision.** The topology is not discoverable from the remotes. All
four remotes look like ordinary push targets, the GitHub one fails with a
`DISABLED://` scheme that reads like a misconfiguration rather than a design, and
nothing in a `git push` result tells the agent which host it just wrote to. So
the topology had to be written down in the file every agent loads, with the
ordering — *push GitLab, wait for the mirror, then `gh`* — because getting the
order wrong produces a **false negative**: `gh` pointed at GitHub before the
mirror finishes reports a red build that has nothing to do with the change under
review. An agent that trusts it will "fix" working code.

**The trap this record exists to close: a failed mirror looks like silence.**
`publish-public` failed on every push of this cycle (pipelines 2090, 2092) with a
named reason — `TF_PUBLIC_REPO_URL is not set` — *after* successfully exporting
5112 files and passing `public surface OK: 5112 tracked files, 0 outside the
manifest`. GitHub sat 40 commits behind with no run, and "no run" reads exactly
like "nothing to do". `TF_PUBLIC_REPO_URL` and `TF_PUBLIC_PUSH_TOKEN` are both
absent from the project's CI/CD variables; `TF_PUBLIC_PUSH_TOKEN` additionally
requires a fine-grained GitHub PAT with `contents:write`, which is the operator's
to mint. **Until both exist, nothing in this repository is verified by CI**, and
the honest report of a push is "pushed; mirror failed; no CI ran" — not "pushed".

**What would make this wrong.** If the public mirror is ever retired and GitHub
becomes the primary remote, `origin` must be re-pointed and the `DISABLED://`
push URL removed in the same commit — never one without the other, since a
`DISABLED://` URL on a *primary* remote silently swallows every push. The
invariant to preserve: **the component that publishes to a public remote is the
one that filters it**, and an agent never becomes that component.

---

## D-038 — the drift gate compares against the commit the public copy is a publish of, not `HEAD`

**What was decided.** `publish-public` compared the public branch's tip against private `HEAD` and
refused on any published path whose blob differed. It now resolves *the private commit the public
branch is a publish of* — newest-first over 50 candidates, using `ls-tree` calls only — and compares
against that commit's tree. Everything else about the job is unchanged.

**The defect, measured rather than inferred.** The job reported 79 drifted paths and refused. All 77
paths checkable through the GitHub contents API matched private commit `a0c34b9e` **exactly**; the
next-newest private commit matched only 75, and `HEAD` matched zero. Nothing on the public branch had
been edited out of band — it had gone *stale*.

The cause is structural, not a typo. A successful publish advances the public branch to the private
tree at that moment, so every private commit afterwards changes a published file and the *next* run's
`HEAD` comparison goes red. **The gate could never pass twice in succession on a repository that
changes a published file between publishes** — which is every repository, including this one.
Measured cost: pipelines 2090/2091/2092/2098 all failed this way while GitHub sat 40 commits behind
with *no run at all*, which reads exactly like "nothing to do".

**Why content addressing is the discriminator.** The public copy is built out of blobs copied out of
this repository, so every published blob on it must exist in private history, at the one commit that
last published it. That property separates the two cases a `HEAD` comparison cannot: *stale* and
*tampered* produce byte-identical evidence.

**The property this gate exists to enforce is untouched.** A blob private has never produced resolves
no baseline, so the job falls back to the original `HEAD` comparison and refuses exactly as before.
Both directions were tested against the real public tree before shipping: an unedited stale branch
resolves baseline `a0c34b9e` and publishes; flipping one blob to a synthetic sha resolves nothing and
still fatals. **The change removes a false positive; it does not weaken the true one.**

**A silent failure found on the way, recorded because it looked like a correct one.** The first run
of this fix used `git log "$CI_COMMIT_BRANCH"`, and GitLab checks out a **detached HEAD** — the local
branch ref does not exist, so the baseline loop iterated zero candidates and fell through to the old
comparison. The job then reported `NO BASELINE FOUND` and failed, which reads as "correctly refused"
rather than "never ran". Two further blockers surfaced in sequence and are now fixed: `TF_PUBLIC_PUSH_TOKEN`
/ `TF_PUBLIC_REPO_URL` were never set, and the askpass username defaulted to `x-access-token`, which is
the GitHub-Actions token convention and is **not** valid for an OAuth token — it only appeared to work
earlier because the public repository clones anonymously, so auth was not exercised until the push.

**The companion change, and its honest cost.** GitHub `main` required 1 approving PR review with
`enforce_admins: true`, which the mirror's fast-forward push cannot satisfy (`GH006`). Chosen: let
the publisher through. On a **personal** repository GitHub rejects user/team bypass lists outright
(*"Only organization repositories can have users and team restrictions"*), so the only available form
of it is `enforce_admins: false`. PR review is still required for every non-admin; the owner may
push directly. **The cost, stated plainly: the token that publishes is the owner's own account token,
so anything holding it could push unsanitised content to a public repository.** That is why the local
`public` remote stays `DISABLED://no-direct-push-to-public` and why the token lives only in GitLab CI
variables — neither is a formality, and neither may be relaxed.

**What would make this wrong.** If the mirror is ever retired, `enforce_admins: false` becomes a
liability with no offsetting benefit: an owner token with direct push and no review gate. If the
public repository ever moves to an organisation, the correct replacement is an `apps` restriction
list granting the publisher alone a bypass — which is strictly stronger than what shipped here. The
invariant: **the component that publishes to a public remote is the one that filters it**, and an
agent never becomes that component.

---

## D-039 — the update bus carries `(account_id, seq, position)`, and S1 inverts the data flow rather than swapping the entry shape

**Date:** 2026-10-13 · **Stage:** S1 Phase 0, measured before any code

**What was decided.** The bus id is the **existing composite key** `(account_id, seq, position)`,
carried as a three-part id. The payload form is removed from the entry schema.

**AND — the correction that matters more than the id.** The plan wrote S1 as a payload→id swap on
the stream entry. **That is not implementable, and the measurement proved it before any code was
written.** `UpdatePollerService::processUpdate()` (`src/Laravel/Services/UpdatePollerService.php:723`)
calls `$this->sink->handle($update, $source)` on the raw update as it leaves the wire;
`RedisStreamSink::handle()` (`src/Teleframe/Bus/RedisStreamSink.php:39-54`) `xadd`s immediately and
returns. **No database is touched anywhere on that path.** The row is created later, by the consumer
that would read the id.

> *"The row the new entry would have to reference does not exist at the moment the entry is written —
> it is created by the very consumer that would read the id."*

So S1 is **not** a schema change. It is an **inversion of the direction of data flow**: the ingest
moves into the producer path, the commit happens there, and the bus entry is published *after*
commit carrying the id. That is exactly what the operator wrote, and it is the reason the verbatim
said *"first comes to database and then its number of update plus other things gets passes to other
places"* (`.brain/verbatim/2026-10-01-nf5-integrity-first-and-v1-v2-boundary.md:23-28`).

**Why the composite key and not a surrogate.** `tf_updates` has **no surrogate primary key** —
`2026_09_14_200030_create_tf_updates_tables.php:40-46` declares `$table->primary(['account_id',
'seq', 'position'])` and there is no `id()` column, on that table or on any of its ~20 children.
`TfUpdate::$primaryKey = 'account_id'` (`src/Teleframe/Mirror/Models/TfUpdate.php:32`) is a
**documented stand-in**, and `UpdateDispatcher.php:446-455` already records it as actively
dangerous — a constant `(account_id, 0, 0)` "identifies the SLOT and not the update". Adding a
surrogate would mean a migration across the parent and all 20 children, and would lose the
re-ingest stability the deterministic derivation currently buys.

**Alternatives considered.** (a) Surrogate PK — rejected above. (b) Content-derived id —
`UpdateIngestor::contentIdentity()` (`:1028`) already exists but the bus path deliberately
**overrides** it with the frame id (`IngestConsumer.php:547`) so two byte-identical payloads stay two
rows; promoting it reintroduces the fold this repo fixed earlier this cycle, and it has no column
and no index, so every consumer read is a full scan. (c) Composite key — chosen.

**What would make this wrong (the falsifier), three concrete ways.**
1. **`position` overflow or reuse.** It is a `smallInteger` masked to `[0, 32767]`
   (`UpdateIngestor.php:1267`). If a container ever carries more than 32767 updates, or `position`
   repeats within one `seq`, the key stops discriminating.
2. **Container-seq reuse.** If Telegram redelivers a *different* container under a `seq` already
   seen for that account — `updatesTooLong` → `getDifference` replay, or a `seq=0` short dial
   colliding with a real `seq=0` container — then `(account_id, seq, position)` folds two distinct
   updates into one row. That is the `(0,0)` defect at a different site.
3. **A consumer needs a scalar.** If presence, the relay terminal or Centrifugo must address one
   update in a URL, a PSR-16 key or a Redis field, a 3-tuple is unusable and this decision has
   already lost.

**The measurement that would settle 1 and 2:** on production-shaped data,
`SELECT account_id, seq, COUNT(*) c, COUNT(DISTINCT constructor) FROM tf_updates GROUP BY account_id, seq`
plus max observed `position` per group. Both clean ⇒ settled. Either fails ⇒ this decision needs a
surrogate column and is superseded.

**One more fact recorded because it will bite the migration.** Three of the four real writers are
**raw pass-through** and never call `StreamSchema::encode()`: the DL replay (`IngestConsumer.php:407`),
the routed-forward copy (`:496`) and the DL publish (`:658`) all do `xadd(..., $fields, ...)`
verbatim. A change that touches only `RedisStreamSink` leaves those three emitting whatever shape
they received, so the dead-letter and routed-target streams become **mixed-version by
construction**. They must migrate in the same slice.

**How to disagree.** The plan's S1 said *"replace the payload form"*. If the operator's intent was
only that handlers receive an id and the producer may keep publishing payloads for the mirror's own
benefit, then this inversion is more than asked — and the answer is that a payload on the bus and
a DB-first flow are mutually exclusive, because the row must exist before anything references it.

---

## D-040 — `UpdateIngestor` is the producer path's truth writer; the mirror seam is retired from the bus path only

**Date:** 2026-10-13 · **Stage:** S1 Phase 0 design · **Precondition:** D-039

**The measurement that forced it.** The plan assumed the ingest to move upstream was
`IngestConsumer::handleEntry:549` → `$this->client->ingest(...)`. **That is the BC fallback, not the
shipped production path.**

- `TeleframeServiceProvider.php:362` binds `DaemonCommand::MIRROR_INGESTER_KEY` **unconditionally in
  every Laravel host**; `DaemonCommand.php:301` and `:970` both read it, so `$this->mirrorIngester`
  is **non-null in production**.
- `IngestConsumer.php:520` therefore takes the mirror branch and `:549` is reached **only when the
  mirror seam is unbound**.
- The mirror branch **writes no `tf_updates` row at all**. The repo's own gate proves it:
  `tests/Ingest/MirrorAndBackfillAvoidTheUpdateKeyspaceTest.php:12-50` — *"MEASURED against real
  SQLite with the shipped migrations: neither call site reaches `UpdateIngestor` at all"* — and
  `:44-49` — the catalog declares `tf_updates` but *"a seq-less update payload carries neither
  column, so the row cannot cover its primary key and the writer SKIPS it."*

**Consequence.** In a default install there is **no committed row carrying
`(account_id, seq, position)` to publish**. D-039's design object does not exist on the live path.
Any blueprint that moves `:549` to the producer and leaves the mirror where it is yields a producer
that ingests nothing publishable and a bus that cannot go id-only.

**Decision.** `UpdateIngestor` becomes the daemon's truth writer. The `mirrorIngester` seam is
retired from the **bus path only** — it still serves backfill and RPC-response paths
(`MirrorIngesterFactory.php:217-300`), so the provider binding stays.

**Rejected.** Teaching `MirrorFactWriter` to accept an injected `(seq, position)` — larger change
into a class whose *refusing to invent a key* is a pinned, deliberate property. Running both
writers in one transaction — double-writes into the same tables, which is the contamination the
migration exists to prevent.

**What would make this wrong.** A live account showing fact rows the mirror produced that
`UpdateIngestor` does not. **That is a live measurement, not a test** — and it is the reason Step 0
is called out below as the highest-risk item rather than a formality.

## D-041 — the producer mints its own frame: `producer:<accountId>:<fromPts>:<ordinal>`

**Date:** 2026-10-13 · **Precondition:** D-039, D-040

**The problem.** `UpdateIngestor::withinFrame()` (`UpdateIngestor.php:398-407`) is fed the **Redis
stream entry id** (`IngestConsumer.php:547`), and `frameKey()` (`:1259-1279`) hashes that frame into
a negative `seq`. Under the inversion **no entry id exists when the key must be derived**, so the
producer must mint its own frame — which re-opens the idempotency property D-039 was chosen to
protect.

**Decision.** Mint `producer:<accountId>:<fromPts>:<ordinal>`, threaded from `fetchUserDifference`
(`UpdatePollerService.php:462`) → `streamUserPayload` (`:571`) → `processUpdate` (`:716`).

**Why it is safe.** It is **deterministic across a crash-restart** because the cursor
`{pts,date,qts,seq}` is persisted only after `run()` ends (`AccountWorker.php:127`, `:137`). A crash
mid-window re-fetches the same window from the same `pts`, Telegram returns the same vector in the
same order, so the same ordinals re-derive the same frames and **upsert rather than append**. It
also preserves D-039's "two byte-identical payloads are two rows", which `contentIdentity()`
(`UpdateIngestor.php:1089`) would fold away.

**Rejected.** The Redis entry id — it does not exist yet. `contentIdentity()` — D-039 already
rejected it at `:280-283`.

**What would make this wrong.** Duplicate `tf_updates` rows for one Telegram update across a
`differenceTooLong` → `getDifference` re-dial (`UpdatePollerService.php:526-548`), which mints a
second frame from a different `fromPts`. That is **over-recording, not loss** — the recoverable
direction, matching `UpdateDispatcher.php:462-465` (*"Over-forwarding is the recoverable
direction"*). If a live measurement shows the duplicates, the producer must fall back to
`contentIdentity()`.

**State this in the implementing change:** the published `seq` is a **hashed negative number**, not
Telegram's `seq` (`frameKey` `:1266`). **No consumer may read it as a Telegram sequence number.**

## D-042 — the v2 entry carries `constructor` even when no row was stored

**Date:** 2026-10-13 · **Precondition:** D-039, D-040

**Entry shape:** `{v, account_id, seq, position, constructor, ts}`.

**The edge case this exists for.** Some ctors store **nothing at all** — `RPC_RESULT_CTORS`
(`UpdateIngestor.php:704-709`) and ctors with no curated surface (`:719-724`). They still need
routing to work, because `IngestConsumer.php:493` routes today by
`RouteTable::matchIn()` which reads `$update['_']`. The constructor **is** what
`RouteTable::matchIn()` actually reads (`RouteTable.php:72-83`) and **is** stored verbatim on the
row (`2026_09_14_200030:41`).

**Decision.** The producer mints and publishes `constructor` even when it stored nothing, with
`seq`/`position` as `-1/-1` sentinels. Without this, a routed `updates.*` container is silently
lost — a regression against `IngestConsumer.php:493`.

**Rejected.** Routing via a DB read per entry — cost on the hot path, and
`IngestConsumer.php:301-303` already proves the snapshot discipline.

**What would make this wrong.** A non-storing ctor that a host had routed stops being routed.

## D-043 — the dead-letter entry does NOT retain the payload

**Date:** 2026-10-13 · **Precondition:** D-039

A v2 DL entry carries identity and no payload. **Replay is therefore a re-notification, not a
re-ingest** — the row is already committed, which is the entire point of the inversion. It is fully
meaningful: the entry is re-routed and re-fans into the handler pipeline.

`OpsReadModel.php:200-206` reads only `reason`/`error`/`account_id`/`ts`, so the ops page keeps
working. `deadLetter()` (`:645-659`) gains a `reason` tag naming the **composite key**, so a DL entry
is traceable to its row by query.

**Rejected.** Retain the payload — that is the inversion being undone; the payload would live on
Redis as the system of record again.

**What would make this wrong, and it is a real cost.** An operator investigating a bad update can no
longer reconstruct its bytes from the DL, because today an undecodable payload is preserved
byte-for-byte for forensics (`IngestConsumer.php:479-489`) and `retryable()` (`:637`) exists precisely
to test it. **Under v2 there is nothing to preserve and `retryable()` becomes a shape check.** Name
this reduction in forensic power in the PR; do not let it be discovered later.

## D-044 — `AccountUpdateStream`'s reader returns a committed key, not a decoded array

**Date:** 2026-10-13 · **Precondition:** D-039

Its reader is typed `Closure(): (array<string,mixed>|null)` (`AccountUpdateStream.php:21`, `:41`) and
the array is handed straight into `new RelayMessage(INBOUND, 'update', $payload, raw: null)` at
`:100-105`. **Verified unwired** — `grep -rn "AccountUpdateStream" src/` returns only its own
definition and two docblock references; every construction is in tests. So it is safe today and a
**silent breaker the moment someone wires it**.

**Decision.** The reader returns the identity of a committed row. `next()` resolves it to a payload
**by whatever means the caller wires** — the ctor gains one optional `Closure(array $key): ?Model $hydrate`.
The relay consumes the identity row, not the payload. A host needing payload fields waits for
**S2's horizontal relations**, which is the honest answer: `tf_updates` stores **zero JSON**
(`2026_09_14_200030:16-18` — *"Optional flag-gated fields become 1:1 child tables (zero nullable,
zero JSON)"*), so the raw array is not reconstructible from the row.

**Note the tell.** `raw:` is already `null` today (`:104`), which is the evidence the class was
designed for a non-payload leg.

**What would make this wrong.** A wired relay genuinely needs fields only the raw payload carries.
Then this slice must decide between (a) the relay consumes decomposed facts — S2, which does not
exist yet — and (b) a payload-retention store. **The type change is still correct either way**: it
turns a silent empty relay into a loud error at the host's seam, which is the whole point.

---

## D-045 — three lanes landed S1 step 0, S5 and S6; the contradictions they found are recorded, not smoothed

**Date:** 2026-10-13 · **Stage:** EXECUTION rung 5

### D-045.1 — the mirror's FACT rows stop being written by the bus path, and that is unmeasured

Retiring `mirrorIngester` from the daemon bus path (`DaemonCommand.php:301`, `:326`, `:982`,
`:1008`) means the bus no longer writes the mirror's **fact** rows (`tf_messages` and its ~14 typed
child tables). `UpdateIngestor` writes a **different tree**. Only the bus path wrote the fact rows.

**This is D-040's falsifier and it is unchecked.** *"A live account showing fact rows the mirror
produced and `UpdateIngestor` does not."* That is a live measurement on a funded account, which no
agent can take. `tests/Ingest/MirrorIngesterSeamTest` cannot answer it because the seam still works.

**Honest status: step 0 lands with its own stated falsifier unverified.** If a host is found to
lose fact rows, the mirror must regain the bus path with an injected key.

### D-045.2 — a committed RED test and step 0 are in direct conflict, and step 0 wins for now

`tests/Bus/StreamEntryCarriesCommittedKeyTest.php:177` demands a v1-shaped entry be **REFUSED** by
`StreamSchema::decode()`. Step 0's hard constraint demands v1 entries stay **drainable** through
the mirror seam. **Both cannot hold.**

Step 0's requirement wins for now, because draining already-published entries is the recoverable
direction and refusing them is the lossy one. `entryVersion()` (`IngestConsumer.php:643`) treats an
absent or non-integer `v` as `ENTRY_V1` precisely so pre-migration entries remain readable.
**The test stays red, and step 3 is what closes the window.** The window is real: steps 2+3+4+6
ship as ONE release.

### D-045.3 — the version gate is proven by test, not by traffic

With both `DaemonCommand` sites passing `null`, `entryVersion()` only bites a host that binds the
seam itself — supported and documented at `TeleframeServiceProvider.php:362` (*"Hosts override by
rebinding `teleclient.ingest.mirror-ingester`"*). So the gate is **green and has no production
caller today**. That is the shape the plan warns about, and it is a deliberate trade, not an
oversight. It stops being vacuous the moment a host rebinds.

### D-045.4 — D-040's inventory was incomplete: there were THREE bus paths, not two

`IngestCommand.php:36` container-resolves `IngestConsumer`, and there is **no explicit binding
anywhere in `src/`**, so the `?callable $mirrorIngester = null` default already won —
**`teleframe:ingest` was ALREADY on `UpdateIngestor` before this change.** All three bus paths are
now enumerated and correct: `buildBusDrain()` and `runIngestLoop()` (fixed here), and
`teleframe:ingest` (already correct). Harmless, but the inventory a decision rests on should be
complete before the decision, not after.

### D-045.5 — S6 could not prove its double-fire risk, and said so instead of guessing

The package now registers the DB dump itself (`StoreBackupServiceProvider.php:730-759`,
`teleframe:tstore backup` → `dailyAt($at)->withoutOverlapping()->onOneServer()`), so a host runs
`php artisan schedule:run` and **deletes its cron line**.

It ships **default-off**, because the two triggers cannot observe each other: the shipped posture
*is* a crontab line, cron is invisible to the Laravel scheduler, and no config key can report it.
**The package cannot know.** What it could mitigate it did — `withoutOverlapping()` and
`onOneServer()` mean a second scheduler or a second app server cannot double-fire it — and the
cron-vs-scheduler collision is left as an explicit operator instruction, gated.

### D-045.6 — the watchdog's durable record is a local file, and the order is the contract

`NoShowWatchdog::emit()` (`:251-305`) now runs: **durable record first, unconditional, before any
queue or network call** → PSR-3 → Telegram `{topic}.missing` enqueue as an *enhancement* allowed to
fail. `FileWatchAlertSink` is deliberately the dumbest durable thing available — a local file, no
cache, no queue, no database, no network, no container — **because its failure domain cannot be the
queue failure being reported.**

The mirror decision matters as much: a failing **sink** is logged and swallowed, never rethrown.
Rethrowing would skip step 3 and turn a full disk into *"no alert at all"* — strictly worse than
what this fix prevents. The existing loudness contract is kept: a failing **enqueue** still logs and
rethrows, so the operator loses the retry, never the evidence.

## D-046 — the package schedule default stays OFF, and the reason is stronger than double-fire

**What was decided.** `teleframe.store.backup.schedule.package_schedule.enabled` keeps its shipped
default of **`false`**. D-045.5 recorded the double-fire reason; this entry records that F13-1 left
the *default posture* undecided on purpose, and that the question is now closed.

**Why the double-fire reason alone was not enough to settle it.** D-045.5 argues from a host that
*has* configured a trigger: a crontab line is invisible to the Laravel scheduler, so the package
cannot prove a default-on trigger would not collide. That reason is real and stands. But it leaves
the common case — the stock install — decided by judgement rather than by fact, which is what let the
open question sit.

**The decisive fact, measured.** A stock install ships `database.driver = ''`
(`src/Laravel/config/store-backup.php:306`), so `StoreBackupServiceProvider::registerDumper()`
(`:140-164`) binds a dumper that **throws at `dump()` time, naming the key**. Therefore, on an
unconfigured host, arming the package trigger does not start any backup. And because F13-1 made the
trigger *the evidence the watchdog waits for*, arming it also arms the `backup` no-show expectation.
The combination is a heartbeat that **structurally cannot arrive**.

**The direction of the risk, stated precisely because it is easy to get backwards.** Default-on does
**not** fill a host's disk. The refusal happens before a byte is spooled — the gate asserts zero
`tfbk-*` files exist afterwards. The real cost of default-on is a permanently red scheduled job plus a
guaranteed false `backup.missing`, shipped **by the package's own default** to every host that
installed it. That is worse than silence, and it is why this is a decision rather than a preference.

**Falsified, not asserted.** Giving `database.driver` a real default of `'mysql'` turns the gate red
on two tests and — the detail that makes the argument concrete — the dumper actually forks
`mysqldump` and returns `1045 Access denied … 'codeh'@'localhost'`, i.e. a default-on trigger on a
stock host reaches for the *live* database. Restored byte-identical afterwards.
Gate: `tests/Store/Backup/StockInstallDumpTriggerDefaultPostureTest.php`.

**What the operator's words actually ask for.** The verbatim for this module
(`.brain/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md:49-51`) says *"the
default behaviour is it will be installed in a laravel so it can simply dump the laravel database and
make a backup from it in schedules"*. Read as written, the modal is **"can"** — a capability the
package must provide once installed, not an unconditional armed schedule it must impose on every
host. Those readings differ, and the repo does not settle which was meant: the earlier
"dump disabled" instruction cited by the prior lane is **not** operator text — it appears in
`.brain/verbatim/2026-09-27-notes.md:1885` inside an agent **dispatch prompt** addressed to a
subagent, not in any operator utterance. So no operator instruction exists that overrides OFF, and
none requires ON. Under "the operator's own words outrank any doc," the honest reading is that the
verbatim asks for the capability, which is exactly what ships.

**The one question that would flip this.** If the operator confirms they meant *"a default install
arms the dump and the no-show alarm with it"* — an unconditional daily dump on install — then this
decision is wrong and `package_schedule.enabled` should ship `true`. That is a disk- and
ops-consequence choice for the host, which is why it is recorded here rather than inferred from the
word "default" in a capability sentence.
