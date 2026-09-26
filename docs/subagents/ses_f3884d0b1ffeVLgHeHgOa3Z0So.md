# Subagent report `ses_f3884d0b1ffeVLgHeHgOa3Z0So`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3b4d1c18ffeN5yFgkCibRaG1i`
- title: Build vocab+SRS services (@general subagent)
- started: 2026-09-22T04:58:54Z
- messages: 76
- tokens in/out/reasoning: 42679/49952/0

---

Done. Report at `/tmp/codeg-acp/4102878-ac784301/opencode/wave5b-report.md`.

**Files**: `app/Services/Vocabulary/VocabService.php`, `app/Services/Vocabulary/SrsService.php`, `database/factories/SrsEntryFactory.php`, `tests/Feature/Services/VocabServiceTest.php`, `tests/Feature/Services/SrsServiceTest.php`.

**API**: exactly per contract — `add(userId, learnableType, learnableId, ?sentenceId)`, `vocabularyFor(userId)`, `due(userId, limit=20)`, `review(userId, srsEntryId, grade)`. Learnable validated to Word|MeaningfulUnit; duplicate-guarded; DB-transactional; cross-user review → `AuthorizationException`.

**Schedule**: fail g0→+10min, g1→+30min (interval 0, status `learning`); success `calc=max(min, ceil(prev·mult))` with mult 2→1.0, 3→1.5, 4→2.0, 5→3.0, cap 60d; `new→learning` on first pass, `learning→review` at interval ≥2d, g5 fast-tracks to `review`.

**Tests**: baseline 52 → now **79 passed**, 3 failed. My 20 tests green (67 asserts). The 3 failures are the parallel agent's `PlayerViewerTest` (binds `FakeVocabService`, never runs my code; their in-flight component/view missing a flash + leftover `fwrite` debug). Service logic itself verified 27/27 against the real framework + migrations.

**Remaining**: full-suite green is blocked by the parallel agent's `PlayerViewerTest` (their ownership). Note: `add()` requires the learnable to have a sentence association (schema `sentence_id` NOT NULL), or callers pass the 4th `$sentenceId` arg.
