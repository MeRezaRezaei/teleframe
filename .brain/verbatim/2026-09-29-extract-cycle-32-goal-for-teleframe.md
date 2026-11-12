You are an extraction agent for the Teleframe repo at /home/me/Documents/projects/teleframe. Your job is READ-ONLY ANALYSIS plus writing ONE new file. You are L2.

CONTEXT: this project runs a verbatim goal-driven cycle. The operator's own raw words are stored byte-for-byte in `docs/verbatim.md` and `docs/verbatim/*.md`. Extracted goals are indexed in `docs/verbatim-goals.md`, newest cycle at the BOTTOM. The last indexed cycle is "Cycle 31". The cycle loop requires that after each completed goal, a subagent extracts the NEXT goal from (the verbatim + the reality of the code so far) and appends it to the index.

YOUR JOB: find the next goal AFTER Cycle 31. That is, a real, concrete, actionable piece of work in this repository that the operator's own words ask for (or that the code demonstrably contradicts) and that is NOT already indexed and NOT already closed in the index.

HARD RULE: every shell command you run MUST be wrapped in `timeout -k 5 <seconds> <cmd>`. Exit 124 is a real reportable failure — name it, never loop on it.

METHOD:
1. Read the Cycle 31 section of `docs/verbatim-goals.md` (read the last ~150 lines) so you know exactly what is already indexed and what Cycle 31 left open. `docs/verbatim-goals.md` also has an "Index-coverage notes" section — some items are marked as NEVER re-extractable. Respect it.
2. Read the operator's most recent notes verbatim: `docs/verbatim/2026-09-29-notes.md` and `docs/verbatim/2026-09-27-notes.md`. Then scan the rest of `docs/verbatim/*.md` for any directive that the index does NOT yet cover.
3. Check the reality against the words. For each un-covered directive you find, verify it in the code before you claim it. A directive whose work already landed is NOT a goal — mark it covered and move on. Read the code; do not trust the index or a doc comment as proof.
4. `docs/verbatim/2026-09-29-session-crashes.md` records session crashes. If a crash left real damage in the working tree or a latent defect (a half-written migration, a test that hangs the suite, an unstaged change, a boot-time fatal), that IS a legitimate goal.

WRITE ONE FILE ONLY: `docs/verbatim-goals.md` — APPEND a new section at the very end titled:
  ## Cycle 32 — <short title> (extraction round, 2026-09-29)
The section must be written in the same voice and format as the existing cycles: a title, then prose explaining WHAT the finding is and WHY it is the top friction (not a list of tasks), then any sub-findings as prose subsections with `###` headings, then a short "### Not started, named so it is not lost" list if there is real leftover work. Cite concrete evidence: file paths, line numbers, method names, actual test or command output. A goal that cannot be checked by reading the code is not a goal.

DO NOT:
- Do not edit any other file. Not src/, not tests/, not AGENTS.md, not the rest of docs/verbatim-goals.md. Append only.
- Do not commit, do not push, do not `git add`.
- Do not touch `docs/verbatim.md` or `docs/verbatim/*.md` — the archive is byte-for-byte and is never edited. It is `-whitespace` in .gitattributes; never reflow or "fix" it.
- Do not re-extract anything already indexed. Before writing, grep the index for the topic you are about to write and confirm it is genuinely absent.

REPORT BACK:
1. The verbatim file and the operator's words (quote them, exactly) that the goal is anchored to. If your goal is a code-reality finding with no verbatim anchor, say so and name the closest directive.
2. The one-line goal statement.
3. The concrete evidence from the code (file:line, method names, actual output you saw).
4. What you ruled OUT and why (one line each) — the near-misses you checked and found already covered.
5. The exact section you appended (paste it).

I'll start by reading the index tail and the verbatim notes.

Now appending the section.

Append-only, 94 insertions, one file. Report:

**1. Verbatim anchor.** `docs/verbatim/2026-09-27-notes.md:628` (and `:877`), the operator's own words:
> we must get ready for first version usage

Supported by `docs/verbatim/2026-09-29-notes.md`:
> set super goal activate it do the full speed the brain skill is demanding to do my verbatims we are out of time i need most fastest thing possible

No verbatim names this defect — it is a code-reality finding against the operator's "first version usage" readiness directive.

**2. Goal.** The ingest hot path issues one full `HGETALL` of `tg:bus:routes` **per consumed update** instead of per batch, on the innermost loop of the daemon's main cycle — and `RouteTable::set()` never publishes the hot-reload announcement its own docblock promises.

**3. Evidence.**
- `src/Teleframe/Bus/IngestConsumer.php:287-291` — nested `foreach` over batches × entries, each calling `handleEntry()`.
- `src/Teleframe/Bus/IngestConsumer.php:426` — `$target = (new RouteTable($this->redis))->match($entry['update']);` — inside the per-entry body.
- `src/Teleframe/Bus/RouteTable.php:31` — `all()` is a bare `hgetall(StreamSchema::ROUTES_KEY)`; `match()` at `:39-49` calls it every time. No memo field, no per-cycle snapshot.
- `src/Teleframe/Bus/RouteTable.php:6-7` — docblock says "read hot by every consumer **batch**"; the call site is per **entry**.
- `src/Teleframe/Bus/StreamSchema.php:30` — `ROUTES_KEY = 'tg:bus:routes'` (frozen, not renamed).
- `grep -rn RELOAD_CHANNEL src/` → no publisher on the `RouteTable` path; `src/Teleframe/Teleframe.php:220-224` `route()` calls `set()` and returns. `RouteTable.php:34-36` claims "publishers announce the change on StreamSchema::RELOAD_CHANNEL" — that publisher does not exist.
- Index coverage: `grep -c RouteTable docs/verbatim-goals.md` → **0**; `hgetall` → **0**; `hot path` → **0**.
- CI is green (`glab ci status` → pipeline 534, success), so this is not an already-flagged failure.

**4. Ruled out.**
- `Client::assertEncodable()` / inert envelopes (Cycle 29 goal #2) — fixed: `src/Core/MTProto/Client.php:230` now consults `MethodRegistry::unsupportedReason()`.
- `BotClient` empty-body false success (Cycle 29 goal #1) — already fixed, named as such in the 2026-09-29 security brief.
- Model/migration `$fillable` drift (DB audit Q4) — swept mechanically across `src/Laravel/Models/*`; the only hit was `UpdateRoutingRule`, and it is a false positive of my own regex (`unsignedTinyInteger` columns are real, see the migration `:14,:22`).
- `PacketCodec.php` msg_key/IV-rotation audit question — the file no longer exists; the wire was refactored, question stale.
- `AGENTS.md` dirty in `git status` — the uncommitted RED-LINES doctrine block, operator-side, not work.
- `OpsReadModel` `HGETALL(STRIKES_KEY)` at volume — strikes hash is already TTL-bounded (Cycle 23 fix), acknowledged upstream.
- `MessageSearchQuery` leading-wildcard `LIKE` — already named as deferred leftover by Cycle 31, so not re-extracted as the goal.
- `TfStore{Media,Bucket,Object}` missing `$primaryKey` — confirmed still present, but already named by Cycle 30 and carried into Cycle 31; listed as leftover so it is not extracted a third time.

**5. Appended section** — see `docs/verbatim-goals.md:2437-2530`, titled `## Cycle 32 — the ingest hot path pays a Redis round trip per field, per update (extraction round, 2026-09-29)`, with subsections on the per-entry `HGETALL`, the missing reload-channel publisher, and a "Not started, named so it is not lost" list.
