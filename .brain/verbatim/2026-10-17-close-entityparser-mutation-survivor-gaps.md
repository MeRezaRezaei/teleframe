KILL the HTML-tag and offset mutation-survivor gaps in EntityParser. Repo: /home/codeh/Documents/projects/teleframe

WHY: Infection measured `src/Core/Entities/EntityParser.php` at **65.35% covered MSI** — 404 mutants, 264 killed, 137 escaped. You own the second-biggest family (**11 `MatchArmRemoval` survivors** — dropped tag match-arms) plus several specific named holes. A surviving mutant is a demonstrated hole: the tool changed the code and the whole suite passed.

CONFIRMED ROOT CAUSE for the 11: dropping `'strong'`, `'em'`, `'ins'`, `'s'`/`'del'`, `'pre'`, `'tg-spoiler'`, `'tg-emoji'`, or `default => null` changes nothing observable, because **no test feeds an alias or deprecated HTML tag, no `<pre>` in HTML at all, and no unmapped element (`<div>`) to hold the `default` arm down.** `<pre>` is the exact entity type of a real shipped defect this repo fixed, so this is not a cosmetic gap.

ALSO YOURS — these specific survivors were each named individually:
- `(int) $emojiId` → `$emojiId` survives ⇒ **`document_id` is never asserted as an int** on either the markdown path or the `<tg-emoji>` path. It is an int64 on the wire.
- `$utf16Offset += getUtf16Length($blockContent)` → `=` survives ⇒ **no markdown pre-block followed by a second entity** — the exact offset-advance half of the offset rule.
- `$tagName === 'a' || hasAttribute('href')` survives ⇒ `<a>` WITHOUT `href`, and any non-`a` element carrying `href`, are both unobserved.
- `ProtectedVisibility` ×2 survive while `PublicVisibility` was killed 3/3 ⇒ something enforces "must be public", **nothing enforces "must be protected"**.

METHOD, per item:
1. Read `src/Core/Entities/EntityParser.php`. Confirm each site as `file:line`. These are real Telegram message formats (`messageEntityBold`/`Italic`/`Underline`/`Strike`/`Code`/`Pre`/`Spoiler`/`CustomEmoji` arrive from clients as HTML in some paths), so the behaviour is genuinely specified — a test pinning it is legitimate, NOT gaming the score.
2. Write the smallest test per gap, asserting OBSERVABLE output (entity type, offset, length, utf16 length, document_id type+value, ordering).
3. **PROVE EACH: plant the specific mutation, run, paste RED, restore, paste GREEN.** A test never observed red is not a fix.
4. For `ProtectedVisibility`: determine whether the 2 mutants are genuinely reachable. If the method is called from outside the class, changing `protected`→`private` is not observable and the mutant is UNKILLABLE — say so and prove it rather than inventing a reflection test to manufacture a kill.
5. Re-run Infection on the same scope and report NEW covered MSI + how many died.

SCOPE GOTCHAS from the measuring lane: the config key is `phpUnit.configDir` (NOT `phpUnitConfig`) and `source.directories` must be ABSOLUTE (they resolve against the config file's dir). Keep configs in `/tmp`, not the repo. Covering files: `tests/Core/EntityParserTest.php`, `tests/Core/EntityIndependentOraclePropertyTest.php`, `tests/Core/EntityLengthExcludesTrailingWhitespaceTest.php`, `tests/Message/EntityParserW17Test.php`, `tests/Message/MarkdownEntityParserTest.php`. ALWAYS `--with-timeouts`, or the 3 infinite-loop timeouts get scored as kills and the number lies.

HARD RULES: `preg_*()` banned in src/**; do not introduce it into tests. No `@generated` edits. The editor formatter rewrites whole files on save (snake_case, strips `new X()` parens) — surgical script patches only, re-read your diff. Never the full suite; targeted only; every command `timeout -k 5`.

DELIVERABLE: `.brain/evidence/2026-10-17-mutation-html-tags-and-offsets.md` — per survivor: `file:line`, the test, red, green, killed-or-unkillable-with-proof. Then NEW covered MSI, old vs new.

DO NOT commit. DO NOT weaken an assertion to make something pass.

I'll start by setting the goal, then read the target file.

Root cause confirmed. Now probing actual parser behaviour so my assertions are measured, not guessed.

Everything measured. Now writing the HTML-side test file.

Both green. Now the mandatory step: prove each mutation RED. Writing a surgical plant/restore harness.

All 17 targetable survivors proven RED and byte-identically restored. Now the ProtectedVisibility reachability proof.

Unkillability fully proven. Now regenerating coverage and re-running Infection for the new MSI.

All gates pass. Capturing the final GREEN evidence and writing the deliverable.

Done. All 11 `MatchArmRemoval` survivors and all 4 named holes are dead; 2 proven unkillable.

**Covered MSI 63% → 78%** (258→317 killed, 137→79 escaped, 0 newly escaped, same 404 mutants).

Two new test files, no `src` change (`git diff -- src/Core/` empty):
- `tests/Core/EntityParserHtmlTagMappingTest.php` — 10 data rows pinning each alias arm, plus `<pre>` geometry, `default=>null` via `<div>`, both halves of the `&&` at `:488`, and `document_id` int.
- `tests/Core/EntityParserMarkdownOffsetTest.php` — `document_id` int, and one pre-block document that pins three distinct bugs at once (length rtrimmed=5, offset advance untrimmed=15, accumulate-not-assign).

Every mutation was planted byte-exactly, observed RED with its own message, and restored sha256-identical. Notable: `default=>null` surfaces as `UnhandledMatchError`, not a failed assertion.

**Two findings worth your attention:**

1. **The stated root cause was wrong in mechanism.** The property corpus *did* already feed `<u> <s> <pre> <a href> <tg-emoji> <blockquote> <tg-spoiler>`. Those arms survived because its property is rtrim-stability *of the entities that came back* — a reduced output satisfies it more easily — plus a type-coverage list the markdown corpus also satisfies. It cannot see a *missing* entity. That's why every new test asserts the entity **exists**; the correction is in the new class docblock so the next agent doesn't rebuild a property test here and call it coverage.

2. **`ProtectedVisibility` ×2 are genuinely unkillable, and I did not manufacture a kill.** Both planted at once → whole covering set green (55/306). Only 3 call sites, all `self::`; no subclass anywhere. Yet a subclass probe shows `protected`→`'messageEntityBold'` and `private`→fatal, so the mutation is a *real* change to a live subclass API that nothing in this repo sits outside of to observe. Flipping them to `private` would lift the number again with zero behavioural content — reported as a judgement call, not taken.

Evidence: `.brain/evidence/2026-10-17-mutation-html-tags-and-offsets.md`. Nothing committed.
