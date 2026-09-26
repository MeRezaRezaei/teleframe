# Subagent report `ses_fb5430839ffetQlfetZ20k8j3D`

- agent: `general`
- model: `{"id":"zai/glm-5.3","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_fbb5c792effe20mIAA0Be0SP8b`
- title: W1-4: teleproto hardening (@general subagent)
- started: 2026-08-28T23:38:13Z
- messages: 27
- tokens in/out/reasoning: 41606/26199/0

---

W1-4 done @ 1e0fb5a. All three minors fixed via TDD (5 new tests, each watched RED first):

1. **TLRegistry**: wrapper routing now name-based (`constructorNameOf()` + `invokeWithLayer`/`initConnection` check, substring-before-# with string fns); `X:Type` kept as secondary assertion; `strpos===false` guard throws `InvalidArgumentException("degraded wrapper line missing '='")` (was silent garbage→TypeError).
2. **RpcExceptionResolver**: new `tailIsDigits()` (strspn) gates flood+migrate loops before sscanf — `FLOOD_WAIT_-5`/`FLOOD_WAIT_ 5`/`USER_MIGRATE_ 4` no longer match; legit messages byte-identical.
3. **Tests**: 3 in TLRegistryTest, 2 in RpcExceptionResolverTest (fall-through → generic RpcErrorException, raw message preserved).

Gates: `composer test` 226/226 · `composer analyse` [OK] · `test-e2e` 5/5. Report: `.superpowers/night/w1-4.md` (gitignored, untracked).
