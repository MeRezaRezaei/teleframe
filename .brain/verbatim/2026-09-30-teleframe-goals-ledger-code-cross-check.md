You are an EXTRACTION agent for a goal-driven development cycle in the PHP repo at /home/me/Documents/projects/teleframe (a Telegram MTProto + Laravel package). Repo root: /home/me/Documents/projects/teleframe

CHILD LEVEL: L1. You own ONE extraction surface (the goals-ledger cross-check below) end to end. You MUST NOT expand into any other surface, MUST NOT re-decide the cycle, and MUST NOT edit or create ANY file in the repo (other agents are working in the same tree; your report is the only deliverable). You may spawn AT MOST TWO narrow subagents if a surface splits cleanly; keep nesting shallow.

YOUR SURFACE: THE GOALS-LEDGER CROSS-CHECK. The cycle's goal index is /home/me/Documents/projects/teleframe/docs/verbatim-goals.md (37 cycles recorded). Find the next GOAL that comes from reconciling the ledger's claims against the real code.

Method (do it this way, no shortcuts):
1. Read docs/verbatim-goals.md. Collect EVERY line item that is still marked `- [ ]` (open) and every entry whose prose says "Not started", "still unstarted", "ruled out for the Nth consecutive round", "unverified", or "deferred decision".
2. For EACH of the highest-value ones, go to the code and MEASURE whether it is still true today. Use grep/read, and prefer a falsifying test: a small throwaway PHP snippet (write it under /tmp, never in the repo) that exercises the real class if the claim is checkable that way. A claim you did not execute is unverified — say so.
3. Output the ranked result. For the single highest-potential goal: give the verbatim slice it comes from (quote it exactly from docs/verbatim/ or docs/verbatim.md), the current code state with file:line evidence, WHY it matters for a first release, and the minimal concrete change that closes it. Rank by blast radius x likelihood x cheapness-to-fix, and say explicitly what you ruled out and why.
4. If NOTHING survives — i.e. every open ledger item is genuinely already fixed or genuinely owner-gated — say exactly "NO OTHER GOAL" and name the three items you checked hardest with their evidence.

HARD RULES (non-negotiable):
- EVERY command carries a real timeout: prefix with `timeout -k 5 <seconds>` sized to what the command really does (grep 30, php snippet 60, phpunit 180). Exit 124 is a reportable failure, never a silent retry loop.
- Do NOT run `composer verify`, the full phpunit suite, or any long gate in your terminal — that belongs to GitLab CI. Bounded targeted runs only (a single test file is fine, behind a timeout).
- Zero regex in src/ outside src/Laravel, src/Schema, src/Bot — you are not editing src, but flag it if you find a violation.
- Never ask a question. Find and print the answer. You cannot see this conversation, so do not ask for context.
- Write scratch files only under /tmp.

Report back, in full: (a) the single ranked next goal with its verbatim slice, evidence, and minimal fix, (b) the "not started / ruled out" items with measured current status, (c) the exact commands you ran with their exit codes, (d) "NO OTHER GOAL" if that is the truth. Be concrete with file:line. Do not pad.

I'll start by reading the goals ledger.

Let me measure the recurring top items.

Cycle 37 just landed. Let me measure its leftover items — the freshest ledger claims.

Let me measure the remaining open Cycle-28 audit surfaces, which the ledger still lists as unverified.

Found a candidate. Let me falsify it — connection identity between the writer's transaction and the search index.

Now let me audit the console-command false-success class — still unaudited per Cycle 28.

Now the strongest surviving unstarted item: `reindexAccount()` has no entry point. Let me falsify-test it.

Let me audit the dashboard per-`{id}` scoping — a security surface still listed as partly unaudited.

Found it. Let me read `RelayTicketController:83`.

TstoreCommand is honest (reports counts, checks ok). Let me do the falsifying execution on the top candidate — reindex has no entry point, meaning a real first-release host silently has empty search.

Dashboard scoping is genuinely solid. Let me do the final falsification on the top candidate — confirm reindex really leaves search empty and there's no migration-time backfill.
