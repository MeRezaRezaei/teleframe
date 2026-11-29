# PLAN LOG — RISKS: Version Two end to end

**Plan:** `.brain/plans/2026-10-13-v2-end-to-end.md`
**Companion logs:** `…-summary.md` · `…-changelog.md` · `…-considerations.md`

Risks live here so a risk buried in a paragraph of achievement is still findable.

---

## R-1 — The host app is the production system of record until S1 lands

**Severity: CRITICAL · Likelihood: ALREADY TRUE**

Because `RedisStreamSink.php:43` publishes before the DB write, a crash between the two loses the
update **with no trace in Postgres**. `tf_updates` is described everywhere as "the system of
record"; today it is a downstream consumer.

**Consequence:** the package can pass every gate and still lose data in production, because nothing
in the suite models a crash between publish and commit.

**Mitigation:** S1, and S1's negative test — kill the process between the two and assert nothing was
published.

**Residual:** until S1 ships, any host running this package is exposed. **Say so plainly to the
operator rather than letting a green CI imply otherwise.**

---

## R-2 — S1 breaks every live consumer, and there are live streams

**Severity: HIGH · Likelihood: CERTAIN**

The stream key `tg:stream:updates` and consumer group `teleclient` are **frozen** — renaming them
breaks live streams (`AGENTS.md`). Changing the **entry shape** from `{account_id, update, ts}` to
an id is a breaking change to every `xreadgroup` consumer, and `IngestConsumer` is one of them.

**Consequence:** a half-migrated fleet, or a producer writing ids while a consumer still expects a
payload, silently drops every update. Both halves look healthy.

**Mitigation:** enumerate consumers **before** changing the schema, land them in the same slice, and
give the entry a version discriminator so a stale consumer is *refused loudly* rather than
mis-parsed. Verify with the consumer list quoted in the commit message.

---

## R-3 — "Vertical graph" could be fixed by adding relations that lie

**Severity: HIGH · Likelihood: MODERATE**

The temptation in S2 is to add `hasMany`/`belongsTo` declarations to make the numbers look like the
operator's promise. A relation whose foreign key does not exist returns an **empty relation**, which
looks identical to "genuinely no rows".

**Consequence:** the host writes `$message->author->name`, gets null, and concludes the data is
missing from Telegram rather than from the mapping. That is worse than having no relation at all,
because it is confidently wrong.

**Mitigation:** every new relation ships a gate that **distinguishes empty from unmapped** — assert
against the executed schema that the leg exists, not merely that the method returns a collection.
This is the same discipline `EveryFkableRelationHasAConstraintTest` already models.

---

## R-4 — The live gate is built and then never run, so it rots

**Severity: HIGH · Likelihood: HIGH**

S3's gate requires the operator's funded account. A gate nobody can run is a gate nobody reads, and
this repository already has two dead ones.

**Consequence:** the honest outcome "built, not yet proven" becomes indistinguishable from
"working" within a month, and v2 stays gated on evidence that does not exist.

**Mitigation:** the gate must **refuse to skip** under its force flag (the
`RunsMysqlMigrations::mysqlTrackEnabled()` precedent: return `true` before opening a socket). And its
absence must be visible — report `CI running — watcher pending`, never green.

**Residual:** this is a coordination risk, not a technical one. It needs the operator.

---

## R-5 — Passport's "silent login with no document" survives a green suite

**Severity: HIGH · Likelihood: HIGH**

385 test methods, zero real bot. A login for any `allowed_types` beyond
`personal_details`/`email`/`phone` currently yields **no document and no error**.

**Consequence:** the operator installs Passport in another app, a real user presents a document
credential, and the app records an identity with no document — **silently**. This is the exact
failure class this project exists to prevent, and it is invisible to 385 passing tests.

**Mitigation:** S4's rule — every `allowed_types` value produces a document **or a named refusal**.
Never a silent absence. Same discipline as the endpoint coverage gate.

---

## R-6 — Removing the ftp/rsync claim reads as dropping a feature

**Severity: MEDIUM · Likelihood: CERTAIN**

P-3 removes the advertisement rather than implementing two transports.

**Consequence:** read as a regression rather than as honesty. The operator said *"with ftp or rsync
or s3 api the s3 is good"* — **he named S3 as the good one.** Removing the two that never existed is
aligned with his words, not a subtraction from his intent. Say that explicitly when it is reported.

**Mitigation:** the changelog log already quotes his sentence. Cite it rather than arguing.

---

## R-7 — `ReferencePolicy` default changes storage behaviour for existing hosts

**Severity: MEDIUM · Likelihood: UNKNOWN — depends on hosts**

`ReferencePolicy.php:41-58` defaults to `retain-local`, so **nothing is freed out of the box**;
`cold-remote-authoritative` is opt-in. If S6 or a later slice flips that default, every existing
host starts **deleting local files** it previously kept.

**Consequence:** data loss in someone else's app, from a package update.

**Mitigation:** changing that default is a **breaking change** and needs its own decision entry and
its own opt-in, not a drive-by fix inside another slice.

---

## R-8 — Seven lanes is not a complete sweep

**Severity: MEDIUM · Likelihood: CERTAIN**

D-010 applies to this plan as it applies to any sweep. Every capability was measured by **one** lane
against **one** set of obligations I wrote from the verbatim.

**Consequence:** a requirement I did not write an obligation for is unmeasured, and it will look
covered.

**Mitigation:** the VERIFY stage of the ladder is an **independent** agent, not the measurer. Its job
is to compare this plan against the verbatims directly and report what it did not check.