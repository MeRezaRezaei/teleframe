# Subagent report `ses_fb51b5245ffeK0SeWQnd10UO4g`

- agent: `general`
- model: `{"id":"zai/glm-5.3","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_fbb5c792effe20mIAA0Be0SP8b`
- title: W2-T3: live bench + docs (@general subagent)
- started: 2026-08-29T00:21:35Z
- messages: 41
- tokens in/out/reasoning: 74350/27756/0

---

**W2-T3 live gate GREEN.** Report: `.superpowers/night/w2-3.md`

- Run 1 exposed a real encode bug: DC4 rejected the container envelope with `bad_msg_notification code 34` — container seqno must be EVEN (non-content, counter not consumed; T1 had guessed odd). Fixed via `nextContainerSeqNo()` + corrected offline assertion.
- Timings (DC4, warm, 3 RPCs): singles 58–81ms total vs `callMany` 21–33ms → **2.3–2.7×**, bar `0.6×singles` cleared 4/4 runs (final: 24.8ms vs 66.6ms, 2.7x, `this_dc=4`, `user id=501558149`, `pts=204162`, exit 0).
- Docs flipped: `docs/scaling.md` batching-shipped section (+measured table), CHANGELOG Unreleased, README bullets; multi-process/Octane kept.
- Gates: `composer test` 241/2558 OK, `composer analyse` [OK], `php examples/batch-bench.php` PASS. Nothing committed; T1+T2 intact in tree.
