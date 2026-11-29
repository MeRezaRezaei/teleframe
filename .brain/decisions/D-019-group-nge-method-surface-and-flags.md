# Decision — Group NGE exposes `letters()` + `payloads()` + `fixtures()`, with ONE `nge`-prefixed helper

Date: 2026-10-05 · Lane F-NGE · Level L1 · Parent teleframe-L0

## The conflict

Same conflict sibling lane F-BAI recorded in
`2026-10-05-group-fixture-method-surface.md`, confirmed independently here:

- My dispatch brief specifies `public static function fixtures(): array` plus
  `nge`-prefixed private helpers.
- `tests/Ingest/Concerns/EndpointFixtures/Loader.php` — the published
  aggregator contract from lane FIX-AGGREGATOR — specifies TWO methods,
  `letters(): array` (UPPERCASE, non-empty) and `payloads(): array`, and its
  docblock states it "VERIFIES it rather than trusting it".

Code wins over a prose brief (repo `AGENTS.md`: when docs and code disagree,
code wins).

## Decision

Expose all three; none decorative:

- `letters(): array` → `['E', 'G', 'N']`. The ownership key is the character at
  **index 6** (first after `update`), per Loader's own documented rule. My 23:
  10 `updateN*` → N, 7 `updateG*` → G, 6 `updateE*` → E. The LETTER rule is
  derived; only the payload KEYS are transcribed, because payload values cannot
  be derived from anywhere.
- `payloads(): array` → the real body. The aggregator calls this.
- `fixtures(): array` → `return self::payloads();`. Thin alias so the surface
  named in my brief also resolves.

### The one helper

Sibling F-BAI chose ZERO helpers. I keep ONE, `ngeMessagePayload()`, because I
have a genuine reason F-BAI did not: **five** of my 23 constructors wrap the
same `message#7600b9d3` node —

```
updateNewMessage  updateNewChannelMessage  updateNewScheduledMessage
updateEditMessage  updateEditChannelMessage
```

Inlining that ~25-line dense node five times would be five independent places
for the flag arithmetic to drift out of agreement with the fields actually
present, which is precisely the failure the gate hunts. One helper, `$id` and a
variant flag as parameters, keeps the `flags` int and the gated keys in a
single definition.

The `nge` prefix is mandatory, not stylistic: every group file is loaded into
ONE process by the aggregator, so a duplicate method name across files is a
fatal "Cannot redeclare". Note `messagePayload()` is defined BOTH in the
`HasEndpointFixtures` trait and in a sibling `GroupCore.php`, so that exact
name is doubly unavailable.

## The zero-flags trap

`message#7600b9d3` has ~70 declared fields under heavy `flags:#` / `flags2:#`
gating. A `flags = 0` message payload would decode, would satisfy every naive
assertion, and would exercise **none** of the optional surface — which is where
every interesting nested write happens. This repo has an explicit gate about
exactly that convenience shape. So every message node I emit carries a
non-zero `flags` int whose set bits are computed from the gated keys actually
present, written as `(1 << N) | (1 << M)` with a naming comment, never as a bare
literal.

## Alternatives considered

1. **Only `fixtures()`** — rejected: Loader's shape check rejects the class
   outright; the aggregator reports the whole group malformed.
2. **Only `payloads()` + `letters()`** — rejected: the brief's stated file shape
   would not exist and any caller written against `fixtures()` fatals.
3. **Zero helpers, fully inline (F-BAI's choice)** — rejected for my slice only,
   for the five-fold duplication reason above. Reasonable for lanes without a
   repeated dense node.
4. **Reusing `HasEndpointFixtures::messagePayload()`** — rejected: it is a
   `protected static` on a *trait* my `final class` does not `use`, and its shape
   carries only `flags.9` (media), so it cannot satisfy the multi-feature
   requirement. My brief already forbids depending on its name for collision
   reasons.

## What would make this wrong

If the aggregator later switches to calling `fixtures()` only, `payloads()`
becomes dead but harmless. If ownership is ever re-derived per constructor
rather than per letter, `letters()` becomes insufficient — but Loader's docblock
is explicit that per-letter is the rule, and the measured letter counts in its
table (N=10, G=7, E=6 → exactly 23) match my assigned set exactly, which
independently confirms the partition.