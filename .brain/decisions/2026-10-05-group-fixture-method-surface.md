# Decision — a Group*.php fixture file exposes BOTH `payloads()` and `fixtures()`

Date: 2026-10-05 · Lane F-BAI · Level L1 · Parent teleframe-L0

## The conflict

Two sources disagree about the method a group fixture file must expose:

- My dispatch brief specifies `public static function fixtures(): array` plus `bai`-prefixed private helpers.
- `tests/Ingest/Concerns/EndpointFixtures/Loader.php` — the published aggregator contract, written by lane FIX-AGGREGATOR — specifies TWO methods: `letters(): array` (UPPERCASE, non-empty) and `payloads(): array`, and its docblock states the aggregator "VERIFIES it rather than trusting it".

## Decision

Expose all three, none of them decorative:

- `letters(): array` → `['A', 'B', 'I']`. The ownership key is the character at index 6 (first after `update`), per Loader. My 25 ctors: 21 `updateB*` → B, 3 `updateA*` → A, 1 `updateI*` → I. Hand-writing constructor names into `payloads()` is unavoidable (values cannot be derived), but the LETTER rule is derived, not transcribed.
- `payloads(): array` → the real body. The aggregator calls this.
- `fixtures(): array` → `return self::payloads();`. A thin alias so the surface named in my brief also resolves.

No helper methods at all. Nested constructor nodes are inline `'_' => ...` arrays, which removes the duplicate-method-name hazard entirely instead of mitigating it with a prefix.

## Alternatives considered

1. **Only `fixtures()`** — rejected: the Loader's shape check would reject the class outright, and the aggregator would report the whole group as malformed.
2. **Only `payloads()` + `letters()`** — rejected: the brief's stated file shape would not exist, and any other caller written against `fixtures()` would fatal.
3. **Helpers with a `bai` prefix** — rejected in favour of inline nesting: a prefixed name can still collide with a sibling lane that picks the same prefix, and every helper is one more thing the aggregator's PSR-4 load has to compile.

## What would make this wrong

If the aggregator is later changed to call `fixtures()` only, `payloads()` becomes dead but harmless. If ownership is ever re-derived per constructor instead of per letter, `letters()` becomes insufficient — but Loader's docblock is explicit that per-letter is the rule.
