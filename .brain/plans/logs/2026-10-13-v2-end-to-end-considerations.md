# PLAN LOG — CONSIDERATIONS: Version Two end to end

**Plan:** `.brain/plans/2026-10-13-v2-end-to-end.md`
**Companion logs:** `…-summary.md` · `…-changelog.md` · `…-risks.md`

Kept separate from the risks file because these are the **judgements a reader must be able to
disagree with**, not the failure modes.

---

## C-1 — The plan refuses its own headline task

The brief said v2 needs new capability. Measured, **V1.1 is 6 of 6 and V1.4 is 96.4% covered**, and
`prove-host-install.php` **passes**. A plan built on the brief would have started by building
capability that already exists.

**The judgement:** "release v2" means the six capabilities *completed*, and most are completed in
code and uncompleted in **evidence**. So the first three slices are not features — they are a
correctness fix (S1), a missing axis (S2), and the gate that makes the other four claimable (S3).

**How to disagree:** read the seven lane reports. If V1.1's six obligations are not actually
satisfied, this plan is wrong about where the work is.

---

## C-2 — S1 removes a wire format rather than adding a flag

**The judgement, stated plainly because it is the plan's biggest call:** the payload form is
**removed** from `StreamSchema`, not deprecated behind a flag.

A flag leaves both paths live, and the id path would be provable only by setting it — which means
the shape the operator actually asked for is the one nobody runs. The frozen thing is the **key and
consumer group** (`AGENTS.md`), not the entry shape.

**The cost, stated plainly:** it breaks every live consumer at once. That is why R-2 requires the
consumer enumeration *before* the change and a version discriminator so a stale consumer is refused
loudly rather than mis-parsed.

**How to disagree:** if a host is mid-deployment and cannot take a wire break, the honest answer is
a **separate major version**, not a flag — because the operator said *"the web is not v3"*, so a v2
that carries both shapes is exactly the third version he ruled out.

---

## C-3 — One clause the verbatim does not settle, and it must be decided before coding

The operator says the update *"first comes to database and then its number of update plus other
things gets passes to other places"*. So the bus carries an id — but **an id to what**?

Three coherent options: the `tf_updates` surrogate key, a content-derived id, or the
`(account_id, seq)` key the mirror already uses for seq-less updates (the keyspace this repo fixed
earlier this cycle). They have different lifetime, uniqueness and lookup costs.

**The judgement:** do not pick silently. Write it into `.brain/decisions.md` with the alternatives
and the falsifier **before** S1's first commit. A wire format chosen without a recorded reason is a
wire format nobody can change later — which is the same lesson as D-038's drift-gate and the graph
stamp: **the artifact is the decision.**

---

## C-4 — "Queryable using all relations" is an entity claim, not an FK claim

The FK work is done: soft links **0**, `unconstrained` **0**, the anti-rot gate green, and
`EveryFkableRelationHasAConstraintTest` passing. The operator's consumption clause is nevertheless
unmet, because *"not one [FK] joins two different entities"*.

**The judgement:** these are different axes and conflating them is how the FK work came to be
reported as "done" against a promise it does not cover. S2 is a new axis, and its deliverable is
**traversal**, not constraint.

**The trap, named:** a `belongsTo` whose leg does not exist returns an empty relation, which is
indistinguishable from "no rows". Confidently-wrong is worse than absent — R-3 exists for this.

---

## C-5 — The absence detector must not be able to die with what it watches

`NoShowWatchdog` alerts through the same queue and transport as the heartbeat. The operator's own
words supply the scenario: *"if a database backup did not come it means something is breaking"*.

**The judgement:** a watchdog whose alert rides the failing channel is a comment, not a watchdog. It
needs a transport that cannot itself be the cause of the silence — a local append-only file plus a
PSR-3 line, and the Telegram alert as an *enhancement* of that, not its only path.

**Why this is in the plan at all when V1.1 scored 6 of 6:** because a capability can be complete
against a checklist and still fail in the one scenario it exists for. The checklist said "notify";
the operator meant "notify **when the notifier is what broke**".

---

## C-6 — What completing S1–S7 does and does not mean

**Closed:** the flow runs the right way round, the bus carries an id, the graph can be traversed
horizontally, the live gate exists and refuses to skip, Passport's document half exists or refuses
by name, the docs stop prescribing a config value that throws, the dump has a package-owned trigger,
and the watchdog cannot die with its subject.

**Not closed, and deliberately:** whether Telegram accepts any of it. S3's and S4's live halves are
owner-gated — a funded account and a dedicated bot. **The honest sentence after this plan is
"the package is correct and gated", not "v2 is released."** The operator's bar was *"it must work
flawlessly"* in *"a lot of my apps"*, and no amount of offline evidence substitutes for that.

**The one judgement still open for the operator:** `ReferencePolicy` defaults to `retain-local`, so
the package frees nothing out of the box. Flipping it frees Laravel storage as he described — and
starts deleting local files in every existing host. That is a product decision, and R-7 says why it
must not be taken as a drive-by.