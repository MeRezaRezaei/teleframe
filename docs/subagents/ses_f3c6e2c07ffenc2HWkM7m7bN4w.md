# Subagent report `ses_f3c6e2c07ffenc2HWkM7m7bN4w`

- agent: `general`
- model: `{"id":"opencode-zen/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3d2341a4ffed4K5LS3DRIShR9`
- title: Map LawSource adapter contract (@general subagent)
- started: 2026-09-21T10:45:09Z
- messages: 13
- tokens in/out/reasoning: 29040/3971/0

---

Contract: `App\Domain\Law\Sources\LawSource` — `supports(string): bool` + `fetch(string, ?int $limit): LawDocumentData`. Entry: `php artisan law:ingest {slug} [--index --flush --limit --retry]`. Gotchas: `chunks.content_hash` (sha256 of canonical text, unique dedupe key), `laws.slug` unique, `chunks.law_id/article_id/seq` NOT NULL; register in `config/lawsearch.php` `sources` (chain order = priority), no provider alias.

File: `docs/ops/agent-outputs/g3-adapter-contract.md` (status appended).
