You are an EXTRACTION agent for a goal-driven development cycle in the PHP repo at /home/me/Documents/projects/teleframe (a Telegram MTProto + Laravel package). Repo root: /home/me/Documents/projects/teleframe

CHILD LEVEL: L1. You own ONE extraction surface (the ingest write path's EXCEPTION behaviour) end to end. You MUST NOT expand into other surfaces, MUST NOT re-decide the cycle, and MUST NOT edit or create ANY file in the repo (other agents work in the same tree; your report is the only deliverable). At most TWO narrow subagents, shallow — keep nesting shallow and report within a reasonable time even if not everything is resolved.

YOUR SURFACE: WHICH REAL TELEGRAM PAYLOADS THROW ON THE WRITE PATH. This is the class of defect this repo cares about most: a path that looks wired and raises on data a real account produces. The last cycle found one instance by accident; your job is to find the rest of them systematically, and your method is the point.

THE SEED (found while doing the previous cycle's Goal B, verified to fail IDENTICALLY on pre-fix code, so NOT a regression and NOT yet fixed):
  `tf_messages_service` raises `no column named message`. The parent `$fill` writes a `message` key into a table that has NO `message` column — even though the guard three lines above it already acknowledges that table has no `message` column. The new child walk is never reached. This is recorded in docs/verbatim-goals.md under "Cycle 38 — Not started".

SYSTEMATIC METHOD — this is what makes your round worth more than the last one:
1. Start from the two real write paths: `src/Teleframe/Ingest/UpdateIngestor.php` (the curated/live path) and `src/Schema/Mirror/MirrorFactWriter.php` (the decomposer path). Note the docblock contract in MirrorFactWriter: it deliberately RETHROWS every violation except three arms (FK, NOT NULL, unknown-column) and the re-delivery collision. So a raise here is BY DESIGN for a bad value — the question is which raises are for a value Telegram legitimately sends.
2. For every table the write path can target, compare the columns the writer FILLS against the columns the shipped DDL actually HAS. The shipped migration set is src/Laravel/Migrations/ (32 files). Build the comparison by reading code — do not assume a mapping you have not checked.
3. Then, for each mismatch, ask the only question that matters: **can a real Telegram message produce that field?** Use the schema catalog (src/Schema/schema/sources/*.tl and mirror-catalog.json) and the .tl definitions to decide whether the field is real, and therefore whether the raise is reachable in production. A mismatch on a field Telegram never sends is not a goal. A mismatch on `messageService` IS, because the operator's account has service messages in its history.
4. Rank by blast radius x likelihood x cheapness. Report the single strongest goal with the verbatim slice it traces to (quoted exactly, with file:line), file:line evidence, why it matters for a first release, the minimal concrete change, and a falsifiable test. If you find several, list them ranked, and be explicit about which one you would do first and why.

WHERE TO LOOK FOR THE SCHEMA SHAPE: `MirrorFactWriter::getColumnListing`-style DDL introspection is used deliberately (its docblock says asking the DDL beats pattern-matching driver error text, because SQLSTATE cannot do the job on SQLite) — reuse that approach rather than hand-maintaining a table list. The shipped-DDL test seam is `ShippedStoreSchema::capsuleFor()`, which earlier agents used to build real proofs; read it and use it for any proof you run.

HARD RULES (non-negotiable):
- EVERY command carries a real timeout: `timeout -k 5 <seconds>` sized to the real duration (grep 30, php snippet 60, one phpunit file 180). Exit 124 is a NAMED failure you report, never a silent retry loop.
- Do NOT run `composer verify`, the full suite, or any long gate — that belongs to GitLab CI. Bounded targeted runs only.
- Zero regex in src/ outside src/Laravel, src/Schema, src/Bot — flag violations you find.
- Never commit, never push, never touch .env or a real Telegram session string. Read-only git only.
- Never ask a question — find and print the answer. You cannot see this conversation, so do not ask for context.
- Scratch files only under /tmp.

Report back, in full: (a) the ranked list with evidence, (b) the single goal you recommend first with its verbatim slice, minimal fix and falsifiable test, (c) the mismatches you found that are NOT goals and why (unreachable field, or Telegram never sends it), (d) the exact commands and exit codes, (e) "NO OTHER GOAL" if that is the truth. Be concrete with file:line. Do not pad.

I'll start by reading the two write paths and the DDL introspection seam.

Graph is not focused enough; reading the actual writer code.

The decomposer path filters unmodelled columns — so the seed bug must be in the curated live path. Reading `UpdateIngestor`.

Seed confirmed at `UpdateIngestor.php:353` vs the guard at `:361-364`. Now building the systematic comparison. Let me find the test seam and the DDL.

Now building the systematic comparison with the real shipped DDL.

268 tables of real shipped DDL. Now the mechanical comparison against every column the write path fills.

Prefix artifact (`main.`) from the capsule. Stripping it and re-running the comparison.

Exactly one mismatch across all 20 curated-path tables. Now verifying reachability and checking for other unfiltered write paths.

Confirmed: 13 columns, no `message`. Let me dispatch a subagent for the remaining write sites while I build the proof and verbatim trace.

Now building the falsifiable proof while that runs.

Now let me get the verbatim slice the goal traces to.

I have the verbatim. Now building the falsifiable proof reproduction.

The migrations already create `telegram_accounts`. Dropping that line.

Reproduced exactly. Now collecting the subagent's sweep of the remaining write sites.

While that runs, let me verify the reachability claim — that a real account's history contains `messageService`.

`messageService` has **no** `message` field on the wire — so the raise fires for *every* service message, unconditionally. Let me collect the subagent.
