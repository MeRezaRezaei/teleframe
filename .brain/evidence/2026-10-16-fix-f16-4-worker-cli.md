# F16-4 RESIDUAL — the worker CLI never carried the declare-time refusal

**Date:** 2026-10-16
**Closes:** the F16-4 residual recorded in the fan-in: *"the declare-time refusal does not reach
`bin/teleframe-worker --app='my app'`"*.

## The defect

The F16-4 lane made `AppDefinition::define()` refuse a name carrying the wire separator, so a declared
pair can always be recovered from its workflow type. That refusal is **correct** and it is **incomplete**.

A worker is never handed app definitions. It is handed raw `(app, call)` pairs, and on this repository
those come straight off the command line:

```
$ php bin/teleframe-worker --app='my app' --call=health
Teleframe worker: polling task queue 'default' ...
```

The name was **accepted**. Nothing on that path calls `define()`, so nothing on it carried the refusal.
The worker then registered a workflow type it could never serve, and — the failure the class exists to
prevent — would go on to report the schedule NOT SERVED by a worker it had already registered.

## The fix

1. **`AppDefinition::assertPairRepresentable()`** — a public entry to the existing private
   `refuseUnrepresentableName()`. Exposed rather than duplicated so that "representable" has **one**
   definition: a name accepted here and a name accepted by `define()` can never disagree.
2. **`TemporalWorker::__construct()`** — validates every pair **at construction**. Early on purpose: a
   lazy check would open the Roadrunner connection and register types before telling the operator the
   name was unusable.
3. **`bin/teleframe-worker`** — catches the `InvalidArgumentException` and prints the message on stderr,
   exit 2. An uncaught throw buried the rename suggestion under a stack trace, which is how a one-line
   fix ends up looking like a deep bug.

```
$ php bin/teleframe-worker --app='my app' --call=health
Teleframe worker refused to start: app [my app] name [my app] may not contain a space: … Rename it (e.g. [my-app]).
EXIT=2
```

## A deliberate asymmetry, pinned rather than hidden

`define()` refuses a spaced **app** name only once the app declares a call, and deliberately tolerates it
otherwise — no call means no wire type is ever built, so the name is only a registry key, an `app:{name}`
tag prefix and a CLI row label, where a space is harmless. Refusing there would take down a working
declaration "from provider `boot()`, for every process".

A worker is different: it is always handed a pair and always serves that call, so the app name always
reaches the wire and is always refused.

**Asymmetry is correct. Disagreement would not be.** `WorkerPairRepresentabilityTest` pins both halves —
that the two paths agree on a pair that gets served, and that `define()`'s tolerance survives so it
cannot silently become stricter than its stated reason.

## Proof

| check | result |
|---|---|
| `tests/App/WorkerPairRepresentabilityTest.php` | OK (8 tests, 13 assertions) |
| `tests/App` (no regression) | OK (168 tests, 1760 assertions) |
| `phpstan --level=5 src/Teleframe/Store/Schedules/Worker src/Teleframe/App` | `[OK] No errors` |
| `php bin/standalone-smoke.php` | exit 0 |
| `--app='my app'` before | accepted, proceeded to a Roadrunner failure |
| `--app='my app'` after | refused, exit 2, rename suggested |
| `--app=echo` after | unaffected, still serves `telegram.app.run-call echo health` |

Two mistakes of my own, caught by running rather than reading: I first asserted the served type was
`telegram.app.run-call.echo.health` when it is **space-delimited** (`telegram.app.run-call echo health`)
— the very format under discussion; and I wrote `AppMode::RunCall`, which does not exist.