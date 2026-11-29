# PLAN LOG — CONSIDERATIONS: Requirements 4 & 5

**Plan:** `.brain/plans/2026-10-13-fk-integration-and-hard-failure.md`
**Companion logs:** `…-summary.md` · `…-changelog.md` · `…-risks.md`

Kept separate from the risks file because these are the **judgements and judgement calls**
behind the plan — the things a reader must be able to disagree with — not the failure modes.

---

## C-1 — The plan refuses its own headline task

Obligation 4 reads *"the database is fully FK-integrated"*, and the natural plan is nine
families of new migrations. The plan contains **none**. All twelve family migrations are on
disk, `unconstrained` is `0`, and `soft` is `0`.

**The judgement:** a plan that does the work its brief describes is not the same as a plan
that does the work that is needed. Dispatching nine families would duplicate shipped
migrations, and each duplicate would be a migration that claims to add constraints that
already exist — which is a **false integrity claim**, the one failure mode D-020 names as
worse than a recorded gap.

**How to disagree with this:** run the two commands in Task 0 Step 1 and the MEASUREMENT
lane's `MirrorRelationPlan` bootstrap. If `unconstrained` is not `0`, this plan is wrong and
the nine families are real work.

---

## C-2 — Task 2 writes no migration, on purpose

The eight polymorphic and one sibling relations are *named*, not *constrained*.

**The judgement:** the operator's rule says to **flag every such case** where a key change
would be required. A plan that pre-decides "these eight are fine to constrain" is making a
design decision the operator explicitly reserved, and doing it from a plan rather than from
the executed schema.

There is also a hard technical reason. D-021 rejected the `tf_peers` registry — the obvious
mechanism for polymorphic references — because a registry that is never populated converts
every legitimate join into an FK violation. **The database stops accepting real Telegram
data.** That is the precise opposite of what the operator asked for.

**The cost of this choice, stated plainly:** obligation 4 is not *finished* after this plan.
It is finished as far as it can be without a decision that is not the agent's to make.

---

## C-3 — The 1452 assertion is on `errorInfo[1]`, and that is not pedantry

SQLSTATE for a MySQL foreign-key violation is the generic `HY000` / `23000`. Asserting it
proves *an error happened*, not *the constraint fired*. The operator's requirement —
*"if a foreign key fails it hits things all"* — is a claim about **which** constraint fired.

The plan therefore quotes the assertion verbatim from
`tests/MySql/ForeignKeysAreEnforcedOnMysqlTest.php:90-95` rather than paraphrasing it, and
pairs it with the control half that must be quoted too.

---

## C-4 — The control half is not optional, and this is the judgement most likely to be got wrong

Every refusal assertion in this repo is paired with a proof that the same insert **succeeds**
when the constraint is switched off. Without it, a passing test cannot distinguish
*"the constraint fired"* from *"something else raised first"* — including a missing table, a
wrong column name, or a connection that died.

The plan quotes the control verbatim **including the `finally`**. That block is not
ceremony: without the restore, a raise in the enforced half leaves
`foreign_key_checks = 0` for **every later assertion in the process**, so one failing test
poisons the rest of the run and the real failure is never read.

---

## C-5 — MySQL proofs go to CI, because the machine cannot run them

Both `TELEFRAME_MYSQL` and `TELEFRAME_MYSQL_DATABASE` are unset here. Every class in
`tests/MySql` skips at `setUp()`. So the four new proofs are **written locally and proven in
CI or not at all**, and the plan says so in three places rather than once.

This is consistent with `AGENTS.md` and D-036, which put the full suite in CI for the same
class of reason: not "CI is better" but "this machine cannot do it, and pretending
otherwise produces a green run that proves nothing."

**The judgement worth stating:** the four families without a MySQL half are a *smaller* gap
than they look, because `mysql-tests` last ran **success** on real 8.4 — meaning the seven
families that do have gates all passed against a live engine. The gap is four uncovered
families, not four broken ones.

---

## C-6 — Both dial pins move together, or the gate means nothing

`MySqlDialPortabilityTest` asserts **exactly** 60; `ShipDialGoldenTest` asserts a **ceiling**
of 61. The measured tree has 61 files. So the exact pin is red and the ceiling is green —
two gates disagreeing about the same fact.

**The judgement:** the fix is one number in each file, **in the same commit**, with the reason
written into **both** comments. The exact-pin file's own comment already states the rule:
*"if and when it is committed, this constant goes to 61 in that same commit."* Two pins that
can drift apart are worse than one pin, because a disagreement between them is a red build
that looks like a code failure.

---

## C-7 — D-012 makes Task 1 a precondition, not a step

*"A generated file regenerated in a DIRTY tree encodes uncommitted work."* D-012 was written
after a near-miss in which a concurrent lane's untracked migration leaked into a committed
generated file, where it is invisible to review because generated files are not read.

**The judgement:** `git status --short` is Task 1's first command and a hard stop, not a
formality. And Task 1 says to run **alone** — parking another lane's work with `git stash`
is still a race, which is why risk R-2 exists.

---

## C-8 — What the executing agent should do with the four residue paths

The earlier brief listed 12 uncommitted paths inherited from a dead lane and said
*"UNVERIFIED — do not trust, do not commit as-is."*

**Measured today: all twelve are committed**, absorbed by `f7ad8572`, which was itself the
corrective pass over that residue. The tree at HEAD is clean. **The plan therefore contains
no Task for them, and says so explicitly** — because a plan that re-audits settled work is a
plan whose length stops being a measure of its value.

Two of the twelve paths were also listed at the wrong location in the old brief:
`MirrorFactWriter.php` and `MirrorTableResolver.php` live under `src/Schema/Mirror/`, not
`src/Teleframe/Mirror/`. An agent looking for them where the brief says will conclude they
were deleted.

---

## C-9 — The honest summary of what this plan delivers

**Closed:** two red gates (the pin, the stale stamp), a lying citation, and the *labelling*
of every residual relation.

**Added:** four MySQL proofs that do not yet exist.

**Not closed, and deliberately so:** whether any polymorphic relation can be constrained
without a key change. That is a design question with an operator-reserved answer, and the
plan's job is to arrive at it with the schema in hand — not to guess it in advance.

**The gap between "fully FK-integrated" and "done" is exactly the 8 + 1 + 1 named
relations, plus whatever the operator decides they are worth.**