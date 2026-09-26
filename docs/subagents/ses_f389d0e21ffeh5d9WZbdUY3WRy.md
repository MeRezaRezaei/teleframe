# Subagent report `ses_f389d0e21ffeh5d9WZbdUY3WRy`

- agent: `general`
- model: `{"id":"oc/big-pickle","providerID":"opencode-omniroute","variant":"default"}`
- parent session: `ses_f3b4d1c18ffeN5yFgkCibRaG1i`
- title: Fix Capitalized feature bug (@general subagent)
- started: 2026-09-22T04:32:25Z
- messages: 7
- tokens in/out/reasoning: 56789/4751/0

---

New condition (replaces the `$isDifferent` gate):

```php
} elseif ($isTokenUpper && $length === 1 && mb_strtolower($sanitizedToken, 'UTF-8') !== $sanitizedToken) {
    // e.g. 'I', 'M' — single uppercase letter is Capitalized.
    $features[] = $this->featureCache['Capitalized'];
}
```

Files changed: `app/Services/Core/CanonicalBuilder.php` only (report at `/tmp/codeg-acp/4102878-ac784301/opencode/wave2b-report.md`).
Final tests: **19 passed / 0 failed / 70 assertions**. `I`/`M` now get `Capitalized`; `Hello`, lowercase words, digits and `تَرم` behavior unchanged. (LSP errors shown are pre-existing Intelephense union-type warnings in files I didn't touch.)
