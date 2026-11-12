You are an EXTRACTION agent for a goal-driven development cycle in the PHP repo at /home/me/Documents/projects/teleframe (a Telegram MTProto + Laravel package). Repo root: /home/me/Documents/projects/teleframe

CHILD LEVEL: L1. You own ONE extraction surface (the UPGRADE PATH) end to end. You MUST NOT expand into other surfaces, MUST NOT re-decide the cycle, and MUST NOT edit or create ANY file in the repo (other agents work in the same tree; your report is the only deliverable). At most TWO narrow subagents, shallow — a prior session lost depth-4 chains, so keep it shallow and report within a reasonable time even if not every item is resolved. An honest partial report beats a thorough one that never lands.

YOUR SURFACE: WHAT A HOST THAT ALREADY INSTALLED THIS PACKAGE GETS WHEN IT UPGRADES. The last cycle changed shipped behaviour, and the question nobody has asked is what happens to a host that ran the OLD code. A goal here is an UPGRADE-path goal.

THE SEEDS (all measured and committed this cycle; verify each, do not take my word for it):
1. **The search index is now silently STALE for every existing host.** Commit 68241205 raised `MessageSearchIndexer::MAX_TOKENS` from 32 to 2048. Its own author recorded the consequence: "Hosts that already ran the backfill under the old cap need `teleframe:backfill` re-run from watermark 0 to pick up the words they lost. That is an operational step I did not perform or verify." So an upgrading host has a message index missing ~55% of the words of its whole history, with no warning and no command to fix it.
2. **The one command that would fix it does not exist.** `MessageSearchIndexer::reindexAccount()` (src/Teleframe/Ingest/MessageSearchIndexer.php) has ZERO production callers — `grep -rn reindex src/ bin/` returns only the method itself. It returns a `lastId` watermark, so it is resumable. The console has ~20 commands under src/Laravel/Console/ and none of them is a reindex. The ledger has named this gap for THREE consecutive cycles and downgraded it each time as "rebuildable by design" — your job is to decide, ON EVIDENCE, whether that downgrade is still right now that the cap change makes the staleness a real, silent, unbounded data loss rather than a cosmetic rebuild. Note the connection: the missing command and the changed constant are now the SAME defect.
3. **The watermark makes a naive fix wrong.** A host that has already ingested messages does not need to re-ingest them to re-index them; it needs to walk the EXISTING rows. Check whether `reindexAccount` does that or whether it re-reads the bus, because that decides whether re-running backfill from watermark 0 is even the right instruction — re-running backfill would re-fetch from Telegram (slow, rate-limited) when a local table walk would do.

METHOD (falsify, do not confirm): read the code; where checkable, PROVE it — a throwaway PHP snippet under /tmp (NEVER in the repo) against the real shipped migrations, or one bounded targeted phpunit file. A claim you did not execute is unverified — label it as such. Rank what you find by blast radius x likelihood x cheapness. Report the single strongest goal with: the verbatim slice it traces to (quoted exactly, with file:line into docs/verbatim/), file:line evidence, why it matters for a host integrating this package, the minimal concrete change, and a falsifiable test that goes red if the fix were reverted. Name what you ruled out and why.

HARD RULES (non-negotiable):
- EVERY command carries a real timeout: `timeout -k 5 <seconds>` sized to the real duration (grep 30, php snippet 60, one phpunit file 180). Exit 124 is a NAMED failure you report, never a silent retry loop.
- Do NOT run `composer verify`, the full suite, or any long gate — that belongs to GitLab CI. Bounded targeted runs only.
- Never commit, never push, never touch .env or a real Telegram session string. Read-only git only; no git add/checkout/stash/clean.
- Never ask a question — find and print the answer. You cannot see this conversation, so do not ask for context.
- Scratch files only under /tmp.

Report back, in full: (a) the ranked goal with verbatim slice, evidence, minimal fix and falsifiable test, (b) your verdict on seed 2's three-cycle downgrade — is it still right, and what changed, (c) what you ruled out, (d) "NO OTHER GOAL" if that is the truth. Be concrete with file:line. Do not pad.

I'll start by verifying the seeds in the actual code.

Seeds 1 and 2 confirmed. Now the critical question — seed 3: does `reindexAccount` walk existing rows or re-read the bus?

Seed 3 **falsified**: `reindexAccount` walks the local `tf_messages` table (lines 360-366) — it does NOT re-read the bus or hit Telegram. So the author's suggested remedy (re-run `teleframe:backfill` from 0) is the wrong instruction. Dispatching a narrow archaeology subagent while I prove the migration angle.

The commit changed only the indexer + query + test — **no migration, no command, no version stamp**. Let me prove `reindexAccount` actually works so I can show the fix is just wiring.

Now proving `reindexAccount` actually works (so the fix is pure wiring, not new code):

Tests green. Now collecting the archaeology subagent.

Report complete. Everything below is verified except items explicitly marked UNVERIFIED.

---

# (a) The ranked goal

## GOAL 1 (strongest): Ship `teleframe:reindex`, and bind it to the `MAX_TOKENS` cap change — the two are now ONE defect

### Verbatim slice

The ledger goal traces to the operator's own raw words, `docs/verbatim/2026-09-24-notification-logger-backup-and-bot-framework.md:68-77`:

> also we need a way to make bot and user apps that are going to respond to some updates and or schedule telegram calls they do and so on. consider something like this if i want to connect my ai to read my telegram messages and answer them i should be able to or saying something in chats triggers our bots and things that lets me make effective bots using the power we have here with data models database observers redis hot reload and whatever we did for this project until now in fact it's a core package that is going to let me make programs of telegram using it it supposed to have this concern to handle the telegram part for me and just give me a facade in codes to call for what
