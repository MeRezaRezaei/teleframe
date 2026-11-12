You are the **STANDARDS** axis of a two-axis code review in /home/me/Documents/projects/teleframe. Your axis is deliberately isolated from the Spec axis — do NOT review whether the code implements the right thing. Judge only whether it conforms to how THIS repo says code must be written.

## The diff under review

```
git diff 85b2682c...HEAD          # 76 files, +12486 / -574
git log 85b2682c..HEAD --oneline  # 30 commits
```
Run them yourself. Read the diff in sections — 12.5k insertions is too much for one pass. Prioritise `src/**` over `tests/**` and `docs/**`.

## Documented standards sources for this repo

Read these before reviewing:
- `/home/me/Documents/projects/teleframe/AGENTS.md` — the primary standard. Its red lines, the zero-regex rule, the session-string/credential rule, the dial-ratchet rule, generated-artifact rule, comment-density requirement, and the "Gates" section.
- `/home/me/Documents/projects/teleframe/CONTRIBUTING.md`
- `/home/me/Documents/projects/teleframe/phpstan.neon.dist` — notably `disallowedFunctionCalls` (the zero-regex enforcement) and the analysed paths/level.
- `/home/me/Documents/projects/teleframe/composer.json` — the `verify` script chain and `extra`.

**A documented repo standard always OVERRIDES the smell baseline below.** Where AGENTS.md endorses something the baseline would flag, suppress that smell. **Skip anything tooling already enforces** — phpstan level 5, the credential guard (`php bin/scan-credentials.php`), and standalone-smoke are gates, not review findings; do not report violations those tools already catch or already accept as receipted baseline entries.

## The smell baseline (Fowler, _Refactoring_ ch.3) — applies even where the repo documents nothing

Each is a labelled heuristic ("possible Feature Envy"), never a hard violation:

- **Mysterious Name**: a function, variable, or type whose name doesn't reveal what it does or holds. → rename it; if no honest name comes, the design's murky.
- **Duplicated Code**: the same logic shape appears in more than one hunk or file in the change. → extract the shared shape, call it from both.
- **Feature Envy**: a method that reaches into another object's data more than its own. → move the method onto the data it envies.
- **Data Clumps**: the same few fields or params keep travelling together (a type wanting to be born). → bundle them into one type, pass that.
- **Primitive Obsession**: a primitive or string standing in for a domain concept that deserves its own type. → give the concept its own small type.
- **Repeated Switches**: the same `switch`/`if`-cascade on the same type recurs across the change. → replace with polymorphism, or one map both sites share.
- **Shotgun Surgery**: one logical change forces scattered edits across many files in the diff. → gather what changes together into one module.
- **Divergent Change**: one file or module is edited for several unrelated reasons. → split so each module changes for one reason.
- **Speculative Generality**: abstraction, parameters, or hooks added for needs the spec doesn't have. → delete it; inline back until a real need shows.
- **Message Chains**: long `a.b().c().d()` navigation the caller shouldn't depend on. → hide the walk behind one method on the first object.
- **Middle Man**: a class or function that mostly just delegates onward. → cut it, call the real target direct.
- **Refused Bequest**: a subclass or implementer that ignores or overrides most of what it inherits. → drop the inheritance, use composition.

## Your brief

Report, per file/hunk where relevant:
(a) every place the diff violates a documented standard — cite the standard (file + the rule); and
(b) any baseline smell you spot — name it and quote the hunk.

Distinguish **hard violations** from **judgement calls**: documented-standard breaches can be hard; baseline smells are always judgement calls, and a documented repo standard overrides the baseline.

Pay specific attention to the standards this repo is most unusual about, since they are the ones a generic reviewer misses:
- zero regex in `src/` outside `src/Laravel/`, `src/Schema/`, `src/Bot/` — `src/Core/**` and `src/Teleframe/**` are strictly zero-regex;
- comment density with a CORRECT measurement (this repo treats a comment carrying a wrong number as a defect, not a style nit);
- never weaken an assertion; correct the FIXTURE and keep or raise assertion strength;
- both dial pins move together, never deleted;
- generated artifacts never hand-edited.

YOU MUST NOT DISPATCH ANY SUBAGENT and you must NOT fix anything. You review; you do not edit.

**Under 400 words.** No praise padding. If the diff is clean on an axis, say so in one line rather than manufacturing findings.

I'll start by reading the standards sources and the diff.

## STANDARDS review — `85b2682c...HEAD`

**Clean on the repo's unusual rules:** zero regex in `src/Core`/`src/Teleframe` (the one `preg_match` string is a comment explaining its absence); both dial pins untouched (227 wire / 229 catalog, only a TL source citation added); no session strings; no assertion weakening in `tests/` — the one removed `assertNotNull` pair was replaced by a stricter `assertNull` plus a stronger message. No hand-edited `@generated` artifact.

### Hard violation

**`src/Teleframe/Ingest/MessageSearchIndexer.php:262-283` — a comment that is false about its own signature.** The docblock section is titled *"WHY IT IS A DEFAULTED ARGUMENT RATHER THAN A CHANGE"* and states *"`$peerType`/`$peerId` default to 0 ONLY so an existing caller cannot break"*. The signature 30 lines down is `index(int $accountId, int $id, string $text, int $peerType, int $peerId)` — **no defaults** — and the same docblock's next section says *"NO DEFAULT FOR THE PEER PAIR, deliberately."* AGENTS.md:4 makes code win over prose; here the prose disagrees with itself and with the code.

**Judgement call needing a ruling:** AGENTS.md:123 lists `src/Laravel/Migrations/` under "Generated artifacts — never hand-edit", and the diff hand-edits 9 migrations. No `@generated` marker is present and `SchemaRegenerator::shipMigrations()` copies them byte-identically, so they read as *authored* curated dial rather than emitted output — but the documented rule says otherwise.

### Baseline smells (judgement)

- **Duplicated Code** — `ResolvesMessagePeerScope`: `pinPeerScopeBelongsTo()` and `pinMessagePeerScopeBelongsTo()` are byte-identical bodies but for `$this->peer_*` vs `$this->message_peer_*`. The docblock rejects a *boolean* flag correctly; the honest alternative is passing the two attribute names.
- **Duplicated Code** — `forget()`, `forgetMany()`, and `SafeDelete`'s `else` branch each build the same `tf_message_search` delete. `forget()` should delegate.
- **Data Clumps / Primitive Obsession** — `(accountId, peerType, peerId, id)` travels as loose ints through five signatures; `TfMessage::MESSAGE_KEY` names the *columns* but no value type exists. Worse, `deleteMessages(int, array, ?int $peerId, ?int $peerType)` orders the pair **id-then-type** while every other signature is type-then-id — a silent-swap hazard at the call site.
- **Speculative Generality (minor)** — `reindexAccount()`'s two new optional trailing args default to 0 purely for an old caller, while `index()` was deliberately tightened; the docblock admits the peer pair "starts at the beginning either way".
- **Middle Man (partial)** — `mergeClueReports()` iterates `TfIngestClue::buckets()`, but `ingestNestedSources()` 40 lines above still names all five buckets literally, so the "cannot forget a bucket" guarantee applies to only one of the two sites.
