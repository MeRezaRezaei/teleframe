# Subagent report `ses_f3b3ebcc3ffevb36HUUfz90sPW`

- agent: `explore`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3b4d1c18ffeN5yFgkCibRaG1i`
- title: Extract backend behavior (@explore subagent)
- started: 2026-09-21T16:16:35Z
- messages: 33
- tokens in/out/reasoning: 156661/16222/0

---

Extraction written. Here is the structured summary.

---

## WAVE 1 — BACKEND BEHAVIOR (language-learning-player)

### (a) Endpoints
- `GET /` → welcome; `GET /dashboard`, `GET /profile` → Breeze pages
- `GET /pipeline` → db-viewer Volt page: create/list MediaItems (movie/TV), create Seasons+Episodes, stats grid
- `GET /import/pipeline/{episode}` → Livewire PipelineManager: 6-step wizard per episode
- `POST /livewire/upload-file` → custom Livewire upload bypass
- Auth Volt routes (register/login/password reset/verify/confirm) + signed verify link

### (b) Implemented features (1 line each)
- SRT ingestion: hash-dedup, gzcompress binary satellite, encoding→UTF-8, cue parsing with dialogue/HI classification
- Layer-2 dictionary atomization: words/punctuations (`[LB]` line-break atom)/sound-events/diacritics
- Per-word language detection (polyglot files; language on atom, not file)
- L1 canonical text truth: LexoRank-ordered dialogues, sha256 core-word hash, atom-recipe composition
- Diacritic-based Core/Subsidiary model: core word + positioned diacritic atoms, lossless reconstruction (`reconstructFullText` with case features + spacing rules)
- Dialogue typing by atoms: `♪`→singing; sound tokens→sound_event
- L2 timing truth: reference-file timing events relative to first cue
- Cue alignment by content hash (exact word-sequence match)
- Gap analysis (missing/censored dialogues per file)
- Per-file timing offset (avg of ≤5 samples); preset math `t′ = t·factor + offset`
- Playable track: episode_lines (offset-applied) + sentences (1/line) → dual-language synced SRT download
- LLM sentence correlation (mocked) → sentence_translations
- Admin user seeding; 4 approved languages (en/fa/de/es)

### (c) Top 3 business-logic details
1. Core/Subsidiary design: `ترم` vs `تَرم` share one lexical core; diacritics stored as position-ordered atoms for perfect reconstruction (CanonicalBuilder.php:150-176).
2. Cross-file identity = sha256 of stripped/lowercased core words; identical hashing in builder and aligner is what enables exact alignment (CueAligner.php:83-133).
3. Two distinct "truths" — text (LexoRank-indexed) and time (relative-event master) — linked by dialogue ID; any file gets one global offset so export merges any 2 languages onto one rhythm (ExportService.php:71-89).

### (d) Unfinished
- SRS/vocabulary/grammar/idiom = schema + Eloquent only, zero behavior
- LLM correlation mocked; exception table never created
- Model "repository" methods are all stubs
- Reset track drift (`calculateAndStoreDrift`) is `return true`
- `pages/import` + ImportSrtService/SentenceConsistencyService dead (use nonexistent `raw_text` columns)
- GapAnalyzer has dead conflicted logic; binary column uses 65KB BLOB
- No player UI/JS exists — only timing data + preset transform

Full detail: `/tmp/codeg-acp/4102878-ac784301/opencode/wave1-backend.md`
